<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Exceptions\DocumentTransitionException;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentStatusHistory;
use App\Models\Folder;
use App\Models\User;
use App\Notifications\DocumentWorkflowUpdated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Single source of truth for the internal document approval state machine.
 *
 * Statuses: draft, pending_review, pending_approval, revision_required,
 * approved, rejected. Every transition runs in a transaction with a row lock
 * and re-checks the current status so double clicks and concurrent actions
 * cannot apply twice. Each transition writes a status-history row, an activity
 * log entry, and notifies the next actor or the uploader.
 *
 * ASSUMPTION: when the Facilitating Officer returns a document it goes back
 * to the Project Head stage (pending_review), not directly to the member.
 */
class DocumentWorkflow
{
    public static function uploadDraft(User $actor, string $committee, UploadedFile $file, array $data, ?Folder $folder = null, ?Document $copySource = null): Document
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $stored = null;
        $callbackFailure = null;
        try {
            return $connection->transaction(function () use ($actor, $committee, $file, $data, $folder, $copySource, $connection, &$stored, &$callbackFailure): Document {
                try {
                    $actor = $actor->fresh();
                    Gate::forUser($actor)->authorize('upload', [Document::class, $committee]);

                    $copiedFrom = null;
                    if ($copySource !== null) {
                        // Lock and recheck before any file or draft write.
                        $source = Document::visibleTo($actor)->lockForUpdate()->findOrFail($copySource->getKey());
                        Gate::forUser($actor)->authorize('copyFromRejected', $source);
                        abort_unless($source->committee_key === $committee, 422, 'Copies stay in the same committee.');
                        $copiedFrom = $source;
                    }

                    if ($folder !== null) {
                        // Re-read under a row lock so a concurrent archive cannot
                        // turn a previously resolved destination into a hidden one.
                        $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
                        Gate::forUser($actor)->authorize('acceptDocument', $folder);
                        if ($folder->isCommittee() && $folder->committee_key !== $committee) {
                            abort(422, 'The destination folder belongs to another committee.');
                        }
                    }
                    $request = null;
                    if (! empty($data['fulfillment_request_id'])) {
                        $request = DocumentRequest::visibleTo($actor)->lockForUpdate()->findOrFail($data['fulfillment_request_id']);
                        Gate::forUser($actor)->authorize('prepare', $request);
                        abort_if($request->fulfillment_document_id !== null, 409, 'A document is already being prepared for this request.');
                    }
                    // Remember the candidate even if storage writes partially and throws.
                    $stored = (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
                    if ($file->storeAs('', $stored, 'documents') !== $stored) {
                        throw new \RuntimeException('The document upload could not be stored.');
                    }
                    $doc = Document::create(['committee_key' => $committee, 'folder_id' => $folder?->id, 'uploaded_by' => $actor->id,
                        'title' => $data['title'], 'description' => $data['description'] ?? null,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'stored_path' => $stored,
                        'mime_type' => (string) $file->getMimeType(), 'size' => $file->getSize(), 'hash' => hash_file('sha256', $file->getRealPath())]);
                    $request?->update(['fulfillment_document_id' => $doc->id]);
                    DocumentVersions::createInitial($doc, $actor);
                    DocumentActivity::create(['document_id' => $doc->id, 'user_id' => $actor->id, 'action' => DocumentActivity::UPLOADED,
                        'meta' => array_filter(['title' => $doc->title, 'size' => $doc->size, 'request_id' => $request?->id])]);

                    if ($copiedFrom !== null) {
                        self::writeCopyAudit($actor, $doc, $copiedFrom);
                        $connection->afterCommit(static function () use ($doc): void {
                            try {
                                $doc->uploader?->notify(new DocumentWorkflowUpdated($doc->id, $doc->title, 'copied'));
                            } catch (\Throwable $e) {
                                try {
                                    report($e);
                                } catch (\Throwable) {
                                    // Reporting failure cannot undo a committed upload.
                                }
                            }
                        });
                    }

                    return $doc;
                } catch (\Throwable $e) {
                    $callbackFailure = $e;
                    throw $e;
                }
            }, 1);
        } catch (\Throwable $e) {
            if ($stored !== null) {
                $rolledBack = false;
                try {
                    $rolledBack = $callbackFailure === $e
                        && $connection->transactionLevel() === 0
                        && $connection->getRawPdo() === $pdo
                        && ! $pdo->inTransaction();
                } catch (\Throwable) {
                    // Unknown DB outcome: preserve bytes for reconciliation.
                }
                if ($rolledBack) {
                    try {
                        if (! Storage::disk('documents')->delete($stored)) {
                            throw new \RuntimeException('Candidate cleanup failed.');
                        }
                    } catch (\Throwable) {
                        throw new ServiceUnavailableHttpException(null, 'Upload cleanup needs attention. Reload Documents before trying again.');
                    }
                }
            }
            throw $e;
        }
    }

    /** @var array<string, array<int, string>> from => allowed to-states (non-override) */
    public const TRANSITIONS = [
        'draft' => ['pending_review'],
        'pending_review' => ['pending_approval', 'revision_required'],
        'pending_approval' => ['approved', 'pending_review', 'rejected'],
        'revision_required' => ['pending_review'],
        'approved' => [],
        'rejected' => [],
    ];

    public static function allowedTargets(DocumentStatus $from): array
    {
        return self::TRANSITIONS[$from->value] ?? [];
    }

    public static function submit(User $user, Document $document): Document
    {
        return self::transition($user, $document, DocumentStatus::PendingReview, null, false);
    }

    public static function resubmit(User $user, Document $document): Document
    {
        return self::transition($user, $document, DocumentStatus::PendingReview, null, false);
    }

    public static function forwardToApproval(User $user, Document $document, ?string $feedback = null): Document
    {
        return self::transition($user, $document, DocumentStatus::PendingApproval, $feedback, false);
    }

    public static function returnForRevision(User $user, Document $document, string $feedback): Document
    {
        return self::transition($user, $document, DocumentStatus::RevisionRequired, $feedback, false);
    }

    public static function approve(User $user, Document $document, ?string $feedback = null): Document
    {
        return self::transition($user, $document, DocumentStatus::Approved, $feedback, false);
    }

    public static function sendBackToReview(User $user, Document $document, string $feedback): Document
    {
        return self::transition($user, $document, DocumentStatus::PendingReview, $feedback, false);
    }

    public static function reject(User $user, Document $document, string $reason): Document
    {
        return self::transition($user, $document, DocumentStatus::Rejected, $reason, false);
    }

    public static function override(User $user, Document $document, DocumentStatus $target, string $reason): Document
    {
        if (trim($reason) === '') {
            throw new DocumentTransitionException('An override reason is required.');
        }

        return self::transition($user, $document, $target, $reason, true);
    }

    /**
     * Write the "new draft from rejected" audit link inside the upload
     * transaction. The new draft itself uses fresh file bytes; this only
     * records provenance so the approval on the changed file is never silent.
     */
    private static function writeCopyAudit(User $user, Document $newDraft, Document $original): void
    {
        DocumentActivity::create([
            'document_id' => $newDraft->id,
            'user_id' => $user->id,
            'action' => DocumentActivity::COPIED,
            'meta' => ['copied_from' => $original->id, 'copied_from_title' => $original->title],
        ]);
        DocumentStatusHistory::create([
            'document_id' => $newDraft->id,
            'from_status' => null,
            'to_status' => DocumentStatus::Draft->value,
            'actor_id' => $user->id,
            'feedback' => null,
            'is_override' => false,
            'meta' => ['copied_from' => $original->id],
        ]);
    }

    public static function transition(User $actor, Document $document, DocumentStatus $to, ?string $feedback, bool $isOverride): Document
    {
        $documentId = $document->getKey();
        $feedback = $feedback !== null && trim($feedback) !== '' ? trim($feedback) : null;

        return DB::transaction(function () use ($actor, $documentId, $to, $feedback, $isOverride): Document {
            /** @var Document $doc */
            $doc = Document::query()->lockForUpdate()->findOrFail($documentId);
            $from = $doc->statusEnum();

            if ($from->value === $to->value) {
                throw new DocumentTransitionException('This document is already in that state.');
            }

            if ($isOverride) {
                self::assertOverrideAllowed($actor, $doc, $from, $to, $feedback);
            } else {
                self::assertTransitionAllowed($actor, $doc, $from, $to, $feedback);
            }

            // Ownership is immutable: workflow never changes committee or uploader.
            $doc->update(['status' => $to->value]);

            DocumentStatusHistory::create([
                'document_id' => $doc->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_id' => $actor->id,
                'feedback' => $feedback,
                'is_override' => $isOverride,
                'meta' => $isOverride ? ['override' => true, 'previous' => $from->value] : null,
            ]);

            DocumentActivity::create([
                'document_id' => $doc->id,
                'user_id' => $actor->id,
                'action' => self::activityFor($from, $to, $isOverride),
                'meta' => array_filter([
                    'from' => $from->value,
                    'to' => $to->value,
                    'feedback' => $feedback,
                    'override' => $isOverride ?: null,
                ]),
            ]);

            self::notifyForTransition($doc->fresh(), $actor, $from, $to, $feedback, $isOverride);
            if ($to === DocumentStatus::Approved) {
                DocumentVersions::markCurrentApproved($doc, $actor);
                DocumentRequests::deliverPreparedDocument($actor, $doc);
            }

            return $doc->fresh();
        }, attempts: 3);
    }

    private static function assertTransitionAllowed(User $actor, Document $doc, DocumentStatus $from, DocumentStatus $to, ?string $feedback): void
    {
        if (! in_array($to->value, self::allowedTargets($from), true)) {
            throw new DocumentTransitionException('This document cannot move from '.$from->label().' to '.$to->label().'.');
        }

        $needsFeedback = $to === DocumentStatus::RevisionRequired
            || $to === DocumentStatus::Rejected
            || ($from === DocumentStatus::PendingApproval && $to === DocumentStatus::PendingReview);

        if ($needsFeedback && ($feedback === null || trim($feedback) === '')) {
            throw new DocumentTransitionException('Feedback is required for this decision.');
        }

        $isUploader = (int) $doc->uploaded_by === (int) $actor->id;

        match (true) {
            // Member/uploader: draft -> pending_review, revision_required -> pending_review.
            $to === DocumentStatus::PendingReview && ($from === DocumentStatus::Draft || $from === DocumentStatus::RevisionRequired) => self::assertCanSubmit($actor, $doc),
            // Project Head: pending_review -> pending_approval | revision_required.
            $from === DocumentStatus::PendingReview && in_array($to->value, [DocumentStatus::PendingApproval->value, DocumentStatus::RevisionRequired->value], true) => self::assertCanReview($actor, $doc),
            // Facilitating Officer: pending_approval -> approved | pending_review | rejected.
            $from === DocumentStatus::PendingApproval && in_array($to->value, [DocumentStatus::Approved->value, DocumentStatus::PendingReview->value, DocumentStatus::Rejected->value], true) => self::assertCanDecide($actor, $doc),
            default => throw new DocumentTransitionException('You cannot perform this transition.'),
        };

        // Separation of duties: nobody reviews or approves a document they uploaded.
        if (! $isUploader) {
            return;
        }

        $stageAction = $from === DocumentStatus::Draft || $from === DocumentStatus::RevisionRequired
            ? 'submit own document'
            : 'review or approve own document';

        if ($from === DocumentStatus::Draft || $from === DocumentStatus::RevisionRequired) {
            // Uploaders may always submit their own drafts; reviewers/approvers
            // are checked on later stages.
            return;
        }

        throw new DocumentTransitionException('You cannot '.$stageAction.'; separation of duties applies.');
    }

    private static function assertOverrideAllowed(User $actor, Document $doc, DocumentStatus $from, DocumentStatus $to, ?string $feedback): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new DocumentTransitionException('Only the Adviser can override this workflow.');
        }

        if ($from->isTerminal()) {
            throw new DocumentTransitionException('Terminal documents cannot be overridden; create a new draft instead.');
        }

        if ($feedback === null || trim($feedback) === '') {
            throw new DocumentTransitionException('An override reason is required.');
        }

        if ($from->value === $to->value) {
            throw new DocumentTransitionException('This document is already in that state.');
        }
    }

    private static function assertCanSubmit(User $actor, Document $doc): void
    {
        if ($actor->canBypassCommitteeScope()) {
            return;
        }

        if (! $actor->isMember() || ! $actor->belongsToCommittee($doc->committee_key)) {
            throw new DocumentTransitionException('Only a member of the owning committee can submit this document.');
        }

        if ((int) $doc->uploaded_by !== (int) $actor->id) {
            throw new DocumentTransitionException('Only the uploader can submit this document.');
        }
    }

    private static function assertCanReview(User $actor, Document $doc): void
    {
        if ($actor->canBypassCommitteeScope()) {
            return;
        }

        if (! CommitteeWorkflowAuthorities::isEligibleReviewer($actor, $doc->committee_key)) {
            throw new DocumentTransitionException('You are not an authorized Project Head reviewer for this committee.');
        }
    }

    private static function assertCanDecide(User $actor, Document $doc): void
    {
        if ($actor->canBypassCommitteeScope()) {
            return;
        }

        if (! CommitteeWorkflowAuthorities::isEligibleApprover($actor, $doc->committee_key)) {
            throw new DocumentTransitionException('You are not an authorized Facilitating Officer approver for this committee.');
        }
    }

    private static function activityFor(DocumentStatus $from, DocumentStatus $to, bool $isOverride): string
    {
        if ($isOverride) {
            return DocumentActivity::OVERRIDE;
        }

        return match (true) {
            $from === DocumentStatus::Draft && $to === DocumentStatus::PendingReview => DocumentActivity::SUBMITTED,
            $from === DocumentStatus::RevisionRequired && $to === DocumentStatus::PendingReview => DocumentActivity::RESUBMITTED,
            $from === DocumentStatus::PendingReview && $to === DocumentStatus::PendingApproval => DocumentActivity::REVIEW_FORWARDED,
            $from === DocumentStatus::PendingReview && $to === DocumentStatus::RevisionRequired => DocumentActivity::REVIEW_RETURNED,
            $from === DocumentStatus::PendingApproval && $to === DocumentStatus::Approved => DocumentActivity::APPROVED,
            $from === DocumentStatus::PendingApproval && $to === DocumentStatus::PendingReview => DocumentActivity::APPROVAL_RETURNED,
            $from === DocumentStatus::PendingApproval && $to === DocumentStatus::Rejected => DocumentActivity::REJECTED,
            default => DocumentActivity::SUBMITTED,
        };
    }

    private static function notifyForTransition(Document $doc, User $actor, DocumentStatus $from, DocumentStatus $to, ?string $feedback, bool $isOverride): void
    {
        $event = $isOverride ? 'override' : match (true) {
            $from === DocumentStatus::Draft && $to === DocumentStatus::PendingReview => 'submitted',
            $from === DocumentStatus::RevisionRequired && $to === DocumentStatus::PendingReview => 'resubmitted',
            $from === DocumentStatus::PendingReview && $to === DocumentStatus::PendingApproval => 'review_forwarded',
            $from === DocumentStatus::PendingReview && $to === DocumentStatus::RevisionRequired => 'review_returned',
            $from === DocumentStatus::PendingApproval && $to === DocumentStatus::Approved => 'approved',
            $from === DocumentStatus::PendingApproval && $to === DocumentStatus::PendingReview => 'approval_returned',
            $from === DocumentStatus::PendingApproval && $to === DocumentStatus::Rejected => 'rejected',
            default => 'submitted',
        };

        $notification = new DocumentWorkflowUpdated($doc->id, $doc->title, $event, $feedback);

        $recipients = match ($event) {
            'submitted', 'resubmitted' => self::reviewerRecipients($doc, $actor),
            'review_forwarded' => self::approverRecipients($doc, $actor),
            'approval_returned' => self::reviewerRecipients($doc, $actor),
            'override' => self::uploaderAndCommittee($doc, $actor),
            default => self::uploaderRecipients($doc, $actor),
        };

        foreach ($recipients as $recipient) {
            $recipient->notify(clone $notification);
        }

        // Separation-of-duties routing: if the uploader is the only holder of
        // the next stage, route to the Adviser and log it (status unchanged).
        if (in_array($event, ['submitted', 'resubmitted', 'review_forwarded'], true)) {
            self::routeToAdviserWhenSoleHolder($doc, $actor, $event);
        }
    }

    /** @return array<int, User> */
    private static function reviewerRecipients(Document $doc, User $actor): array
    {
        // The uploader is excluded alongside the actor: separation of duties
        // bars self-review, so notifying them would route work nowhere.
        $reviewers = CommitteeWorkflowAuthorities::eligibleUsers($doc->committee_key, 'Project Head')
            ->reject(fn (User $user): bool => (int) $user->id === (int) $actor->id || (int) $user->id === (int) $doc->uploaded_by)
            ->values();

        if ($reviewers->isNotEmpty()) {
            return $reviewers->all();
        }

        return self::advisers($actor);
    }

    /** @return array<int, User> */
    private static function approverRecipients(Document $doc, User $actor): array
    {
        // The uploader is excluded alongside the actor: separation of duties
        // bars self-approval, so notifying them would route work nowhere.
        $approvers = CommitteeWorkflowAuthorities::eligibleUsers($doc->committee_key, 'Facilitating Officer')
            ->reject(fn (User $user): bool => (int) $user->id === (int) $actor->id || (int) $user->id === (int) $doc->uploaded_by)
            ->values();

        if ($approvers->isNotEmpty()) {
            return $approvers->all();
        }

        return self::advisers($actor);
    }

    /** @return array<int, User> */
    private static function uploaderRecipients(Document $doc, User $actor): array
    {
        $uploader = $doc->uploader;

        if ($uploader && (int) $uploader->id !== (int) $actor->id) {
            return [$uploader];
        }

        return [];
    }

    /** @return array<int, User> */
    private static function uploaderAndCommittee(Document $doc, User $actor): array
    {
        return self::uploaderRecipients($doc, $actor);
    }

    /** @return array<int, User> */
    private static function advisers(User $actor): array
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('admin_role', User::ADMIN_ROLE_ADVISER)
            ->whereKeyNot($actor->id)
            ->get()
            ->all();
    }

    private static function routeToAdviserWhenSoleHolder(Document $doc, User $actor, string $event): void
    {
        $nextStageHolders = $event === 'review_forwarded'
            ? CommitteeWorkflowAuthorities::eligibleUsers($doc->committee_key, 'Facilitating Officer')
            : CommitteeWorkflowAuthorities::eligibleUsers($doc->committee_key, 'Project Head');

        $others = $nextStageHolders->reject(fn (User $user): bool => (int) $user->id === (int) $doc->uploaded_by);
        if ($others->isNotEmpty()) {
            return;
        }

        // The uploader is the only holder of the next stage: keep the status,
        // log the routing, and notify advisers (already notified above).
        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $actor->id,
            'action' => DocumentActivity::ROUTED_TO_ADVISER,
            'meta' => ['event' => $event, 'reason' => 'Uploader holds the only stage authority; separation of duties applies.'],
        ]);
    }
}
