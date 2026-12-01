<?php

namespace App\Services;

use App\Http\Requests\CommitteeRequest\StoreCommitteeRequest;
use App\Http\Requests\CommitteeRequest\UpdateCommitteeRequestDraft;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\CommitteeRequestUpdated;
use App\Support\CommittedEffect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CommitteeRequests
{
    public static function draftRevision(CommitteeRequest $draft): string
    {
        $fields = array_intersect_key($draft->payload ?? [], array_flip(StoreCommitteeRequest::payloadFields($draft->kind)));

        return hash('sha256', json_encode([
            $draft->id, $draft->committee_key, $draft->kind, $draft->subject,
            $draft->getRawOriginal('updated_at'), $fields,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Pure validated delta; attachment, consent and requester metadata are never rebuilt.
     *
     * @param  array<string, mixed>  $input
     * @return array{subject: string, payload: array<string, mixed>, changed_fields: list<string>}
     */
    public static function draftChanges(CommitteeRequest $draft, array $input): array
    {
        if (! $draft->isEditableDraft()) {
            throw new ConflictHttpException('This request is no longer an editable draft. Reload the request.');
        }
        $data = Validator::make($input, UpdateCommitteeRequestDraft::rulesFor($draft))->validate();
        if (! hash_equals(self::draftRevision($draft), $data['draft_revision'])) {
            throw new ConflictHttpException('This draft changed after you opened it. Reload before editing again.');
        }
        $payload = $draft->payload ?? [];
        $changed = [];
        foreach (StoreCommitteeRequest::payloadFields($draft->kind) as $key) {
            $value = $data[$key] ?? null;
            if (($payload[$key] ?? null) !== $value) {
                $changed[] = $key;
            }
            $payload[$key] = $value;
        }
        $subject = self::subject($data);
        if ($subject !== $draft->subject) {
            $changed[] = 'subject';
        }

        return ['subject' => $subject, 'payload' => $payload, 'changed_fields' => $changed];
    }

    /** @param array<string, mixed> $input */
    public static function updateDraft(CommitteeRequest $draft, User $actor, array $input): CommitteeRequest
    {
        return $draft->getConnection()->transaction(function () use ($draft, $actor, $input): CommitteeRequest {
            $actor = (new User)->setConnection($draft->getConnectionName())->newQuery()
                ->lockForUpdate()->findOrFail($actor->id);
            $locked = $draft->newQuery()->lockForUpdate()->findOrFail($draft->id);
            if (! $locked->isEditableDraft()) {
                throw new ConflictHttpException('This request is no longer an editable draft. Reload the request.');
            }
            Gate::forUser($actor)->authorize('editDraft', $locked);
            $changes = self::draftChanges($locked, $input);
            if ($changes['changed_fields'] === []) {
                return $locked;
            }
            $locked->update(['subject' => $changes['subject'], 'payload' => $changes['payload']]);
            $locked->activities()->create([
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_DRAFT_UPDATED,
                'meta' => ['changed_fields' => $changes['changed_fields'], 'workflow_stage' => CommitteeRequest::STAGE_DRAFT],
            ]);

            return $locked;
        });
    }

    public static function linkDocumentFulfillment(CommitteeRequest $request, User $actor, ?int $documentRequestId): void
    {
        DB::transaction(function () use ($request, $actor, $documentRequestId): void {
            $actor = $actor->fresh();
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('linkFulfillment', $request);
            if ($documentRequestId !== null) {
                $fulfillment = DocumentRequest::visibleTo($actor)->lockForUpdate()->findOrFail($documentRequestId);
                abort_unless(! $fulfillment->isOffer() && in_array($request->committee_key, [$fulfillment->from_committee_key, $fulfillment->to_committee_key], true), 422, 'Choose a document request involving this committee.');
            }
            if ($request->document_request_id === $documentRequestId) {
                return;
            }
            $previous = $request->document_request_id;
            $request->update(['document_request_id' => $documentRequestId]);
            $request->activities()->create(['user_id' => $actor->id, 'action' => 'fulfillment_linked', 'meta' => ['previous_request_id' => $previous, 'document_request_id' => $documentRequestId]]);
        });
    }

    public static function create(User $user, StoreCommitteeRequest $request): CommitteeRequest
    {
        $validated = $request->validated();
        $attachment = $request->file('attachment');
        $committee = (string) $request->route('committee');

        self::assertSubmissionAvailable($committee);

        $storedPath = null;

        try {
            return DB::transaction(function () use ($user, $validated, $attachment, $committee, &$storedPath): CommitteeRequest {
                self::assertSubmissionAvailable($committee);
                $existing = CommitteeRequest::query()
                    ->where('submission_key', $validated['submission_key'])
                    ->first();

                if ($existing) {
                    abort_unless((int) $existing->created_by === (int) $user->id, 409, 'This submission key belongs to another account.');

                    return $existing;
                }

                $payload = self::payload($user, $validated);
                if ($attachment instanceof UploadedFile) {
                    $path = $attachment->store('committee-requests', 'documents');
                    $storedPath = $path;
                    $payload['attachment'] = [
                        'path' => $path,
                        'name' => $attachment->getClientOriginalName(),
                        'mime' => $attachment->getMimeType(),
                        'size' => $attachment->getSize(),
                    ];
                }

                $committeeRequest = CommitteeRequest::create([
                    'committee_key' => $committee,
                    'kind' => $validated['kind'],
                    'submission_key' => $validated['submission_key'],
                    'created_by' => $user->id,
                    'subject' => self::subject($validated),
                    'payload' => $payload,
                    'status' => CommitteeRequest::STATUS_PENDING,
                    'workflow_stage' => $user->canBypassCommitteeScope()
                        ? CommitteeRequest::STAGE_SUBMITTED
                        : CommitteeRequest::STAGE_DRAFT,
                ]);

                CommitteeRequestActivity::create([
                    'committee_request_id' => $committeeRequest->id,
                    'user_id' => $user->id,
                    'action' => $user->canBypassCommitteeScope()
                        ? CommitteeRequestActivity::ACTION_SUBMITTED
                        : CommitteeRequestActivity::ACTION_DRAFT_CREATED,
                    'meta' => [
                        'committee_key' => $committeeRequest->committee_key,
                        'kind' => $committeeRequest->kind,
                        'workflow_stage' => $committeeRequest->workflow_stage,
                    ],
                ]);

                return $committeeRequest;
            });
        } catch (QueryException $exception) {
            if ($storedPath !== null) {
                Storage::disk('documents')->delete($storedPath);
            }

            $existing = CommitteeRequest::query()->where('submission_key', $validated['submission_key'])->first();
            if ($existing !== null) {
                abort_unless((int) $existing->created_by === (int) $user->id, 409, 'This submission key belongs to another account.');

                return $existing;
            }

            throw $exception;
        }
    }

    /** @return array<string, mixed> */
    private static function payload(User $user, array $validated): array
    {
        $keys = StoreCommitteeRequest::payloadFields($validated['kind']);

        $payload = ['requesting_officer' => $user->name];
        foreach ($keys as $key) {
            if (array_key_exists($key, $validated)) {
                $payload[$key] = $validated[$key];
            }
        }

        return $payload;
    }

    private static function subject(array $validated): string
    {
        return match ($validated['kind']) {
            CommitteeRequest::KIND_FUNDS => (string) ($validated['request_type'] ?? 'Financial request'),
            CommitteeRequest::KIND_ASSISTANCE => (string) ($validated['assistance_type'] ?? 'Assistance request'),
            CommitteeRequest::KIND_TRACKING => (string) ($validated['project_title'] ?? 'Document submission'),
        };
    }

    public static function assertSubmissionAvailable(string $committeeKey): void
    {
        abort_unless(CommitteeRegistry::isKnown($committeeKey), 404);

        if (! CommitteeRegistry::submissionEnabled($committeeKey)) {
            throw ValidationException::withMessages([
                'committee' => 'This committee is not accepting new submissions in this environment.',
            ]);
        }

        if (! CommitteeWorkflowAuthorities::hasConfiguredAuthorities($committeeKey)) {
            throw ValidationException::withMessages([
                'committee' => 'This committee is not accepting new submissions because its Project Head submitter and Facilitating Officer approver are not fully configured.',
            ]);
        }

        if (! CommitteeWorkflowAuthorities::hasEligibleCommitteeMember($committeeKey)) {
            throw ValidationException::withMessages([
                'committee' => 'This committee is not accepting new submissions because it has no active Committee Member available to review them.',
            ]);
        }
    }

    public static function recordStatusChange(CommitteeRequest $request, User $user, string $status, ?string $note = null): CommitteeRequest
    {
        if (in_array($status, [CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STATUS_DECLINED], true)) {
            return self::recordFinalDecision($request, $user, $status, $note);
        }

        return self::cancel($request, $user, $note);
    }

    public static function submitForReview(CommitteeRequest $request, User $actor, int $reviewerId): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $reviewerId): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isInStage(CommitteeRequest::STAGE_DRAFT), 409, 'Only an internal draft can be submitted for Committee Member review.');
            abort_unless($request->source === CommitteeRequest::SOURCE_INTERNAL, 403, 'Imported requests keep their existing workflow.');
            abort_unless($actor->isMember() && CommitteeWorkflowAuthorities::isEligibleReviewer($actor, $request->committee_key), 403, 'Only an authorized Project Head can submit this request.');

            $reviewer = User::query()->findOrFail($reviewerId);
            abort_unless(CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($reviewer, $request->committee_key), 422, 'Choose an active Committee Member from this committee.');
            abort_if(in_array((int) $reviewer->id, [(int) $actor->id, (int) $request->created_by], true), 422, 'The submitter and requester cannot review this request.');
            abort_unless(CommitteeWorkflowAuthorities::hasEligibleApproverOutside(
                $request->committee_key,
                [$actor->id, $reviewer->id, $request->created_by],
            ), 422, 'An eligible Facilitating Officer distinct from the requester, submitter, and reviewer is required.');

            $request->update([
                'assigned_to' => $reviewer->id,
                'workflow_stage' => CommitteeRequest::STAGE_COMMITTEE_REVIEW,
            ]);

            $activity = CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_PROJECT_HEAD_SUBMITTED,
                'meta' => [
                    'from_stage' => CommitteeRequest::STAGE_DRAFT,
                    'to_stage' => CommitteeRequest::STAGE_COMMITTEE_REVIEW,
                    'assigned_reviewer_id' => $reviewer->id,
                ],
            ]);

            self::notifyUsers($request, $actor, [$request->created_by, $reviewer->id], new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'review_assigned',
                'The assigned Committee Member review is next.',
            ));
            self::emailMembers([$request->created_by, $reviewer->id], $actor,
                "committee-request:{$request->id}:submitted:{$activity->id}", 'Committee request submitted',
                'A committee request was submitted for review.', route('member.committee-requests.show', $request->id));

            return $request->fresh(['assignee']);
        }, attempts: 3);
    }

    public static function claimReview(CommitteeRequest $request, User $actor): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isInStage(CommitteeRequest::STAGE_SUBMITTED), 409, 'This submission is no longer awaiting review.');
            abort_if((int) $request->created_by === (int) $actor->id, 403, 'You cannot review your own submission.');
            abort_unless($request->assigned_to === null, 409, 'This submission has already been claimed.');
            abort_unless(CommitteeWorkflowAuthorities::isEligibleReviewer($actor, $request->committee_key), 403, 'You are not an authorized Project Head reviewer for this committee.');

            $request->update([
                'assigned_to' => $actor->id,
                'workflow_stage' => CommitteeRequest::STAGE_REVIEW,
            ]);

            $activity = CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_REVIEW_STARTED,
                'meta' => ['from_stage' => CommitteeRequest::STAGE_SUBMITTED, 'to_stage' => CommitteeRequest::STAGE_REVIEW],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'review_started',
                'A Project Head reviewer claimed this submission.',
            ));
            self::emailMembers([$request->created_by, $request->assigned_to], $actor,
                "committee-request:{$request->id}:review-started:{$activity->id}", 'Committee request review started',
                'A reviewer started working on a committee request.', route('member.committee-requests.show', $request->id));

            return $request->fresh();
        }, attempts: 3);
    }

    public static function completeReview(CommitteeRequest $request, User $actor, int $approverId, ?string $reviewNote, ?string $recommendation): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $approverId, $reviewNote, $recommendation): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            $stage = $request->workflow_stage;
            $isCommitteeMemberReview = $request->isInStage(CommitteeRequest::STAGE_COMMITTEE_REVIEW);
            abort_unless($isCommitteeMemberReview || $request->isInStage(CommitteeRequest::STAGE_REVIEW), 409, 'This submission is not in review.');
            abort_unless((int) $request->assigned_to === (int) $actor->id, 403, 'Only the assigned reviewer can complete this review.');
            abort_if((int) $request->created_by === (int) $actor->id, 403, 'You cannot review your own submission.');
            $projectHeadSubmitterId = $isCommitteeMemberReview ? $request->projectHeadSubmitterId() : null;
            abort_if($projectHeadSubmitterId === (int) $actor->id, 403, 'The Project Head submitter cannot also review this request.');
            if ($isCommitteeMemberReview) {
                abort_unless(CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($actor, $request->committee_key), 403, 'You are no longer an active Committee Member reviewer for this committee.');
            } else {
                abort_unless(CommitteeWorkflowAuthorities::isEligibleReviewer($actor, $request->committee_key), 403, 'You are not an authorized Project Head reviewer for this committee.');
            }

            $approver = User::query()->findOrFail($approverId);
            abort_if((int) $approver->id === (int) $request->created_by, 422, 'The submitter cannot be the final approver.');
            abort_if($projectHeadSubmitterId !== null && (int) $approver->id === $projectHeadSubmitterId, 422, 'The Project Head submitter cannot be the final approver.');
            abort_if((int) $approver->id === (int) $actor->id, 422, 'The reviewer cannot also be the final approver.');
            abort_unless(CommitteeWorkflowAuthorities::isEligibleApprover($approver, $request->committee_key), 422, 'Choose an active configured Facilitating Officer for the destination committee.');
            $assignment = $approver->activeCommitteeAssignments()
                ->where('committee_key', $request->committee_key)
                ->whereRaw('LOWER(TRIM(position)) = ?', ['facilitating officer'])
                ->firstOrFail();

            $request->update([
                'workflow_stage' => CommitteeRequest::STAGE_APPROVAL,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_note' => self::reviewNote($reviewNote, $recommendation),
                'approval_assignee_id' => $approver->id,
                'approval_assignment_id' => $assignment->id,
                'approval_position_snapshot' => trim((string) $assignment->position),
                'approval_assigned_at' => now(),
            ]);

            $activity = CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_REVIEW_COMPLETED,
                'meta' => [
                    'from_stage' => $stage,
                    'to_stage' => CommitteeRequest::STAGE_APPROVAL,
                    'approval_assignee_id' => $approver->id,
                    'approval_assignment_id' => $assignment->id,
                    'recommendation' => $recommendation,
                ],
            ]);

            self::notifyUsers($request, $actor, [$request->created_by, $approver->id], new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'approval_assigned',
                'Your submission is awaiting final approval.',
            ));
            self::emailMembers([$request->created_by, $approver->id], $actor,
                "committee-request:{$request->id}:review-completed:{$activity->id}", 'Committee request review completed',
                'The review is complete and the request is awaiting a decision.', route('member.committee-requests.show', $request->id));

            return $request->fresh();
        }, attempts: 3);
    }

    public static function recordFinalDecision(CommitteeRequest $request, User $actor, string $status, ?string $note = null): CommitteeRequest
    {
        abort_unless(in_array($status, [CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STATUS_DECLINED], true), 422);
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $status, $note): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isInStage(CommitteeRequest::STAGE_APPROVAL), 409, 'This submission is not awaiting final approval.');
            abort_if((int) $request->created_by === (int) $actor->id, 403, 'The submitter cannot make the final decision.');
            abort_if((int) $request->reviewed_by === (int) $actor->id, 403, 'The reviewer cannot make the final decision.');
            abort_if($request->projectHeadSubmitterId() === (int) $actor->id, 403, 'The Project Head submitter cannot make the final decision.');
            abort_unless((int) $request->approval_assignee_id === (int) $actor->id, 403, 'You are not the assigned final approver.');
            abort_unless(CommitteeWorkflowAuthorities::isEligibleApproverForAssignment($actor, $request->committee_key, $request->approval_assignment_id), 403, 'You are no longer an eligible Facilitating Officer approver.');

            $request->update([
                'status' => $status,
                'workflow_stage' => null,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            $activity = CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_STATUS_CHANGED,
                'meta' => ['status' => $status, 'note' => $note, 'authority_source' => 'configured'],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'decision',
                ucfirst($status).'.',
            ));
            self::emailMembers([$request->created_by, $request->assigned_to], $actor,
                "committee-request:{$request->id}:{$status}:{$activity->id}",
                $status === CommitteeRequest::STATUS_APPROVED ? 'Committee request approved' : 'Committee request rejected',
                $status === CommitteeRequest::STATUS_APPROVED ? 'A committee request was approved.' : 'A committee request was rejected.',
                route('member.committee-requests.show', $request->id));

            return $request->fresh();
        }, attempts: 3);
    }

    public static function reassignApprovalAuthority(CommitteeRequest $request, User $actor, int $approverId, string $reason): CommitteeRequest
    {
        abort_unless($actor->isSuperAdmin(), 403);
        abort_unless(trim($reason) !== '', 422, 'A reassignment reason is required.');
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $approverId, $reason): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isInStage(CommitteeRequest::STAGE_APPROVAL), 409, 'Only approval-stage submissions can be reassigned.');
            $approver = User::query()->findOrFail($approverId);
            abort_if((int) $approver->id === (int) $request->created_by, 422, 'The submitter cannot be the final approver.');
            abort_if($request->reviewed_by !== null && (int) $approver->id === (int) $request->reviewed_by, 422, 'The reviewer cannot also be the final approver.');
            abort_if($request->projectHeadSubmitterId() === (int) $approver->id, 422, 'The Project Head submitter cannot also be the final approver.');
            abort_unless(CommitteeWorkflowAuthorities::isEligibleApprover($approver, $request->committee_key), 422, 'Choose an active configured Facilitating Officer for the destination committee.');
            $assignment = $approver->activeCommitteeAssignments()
                ->where('committee_key', $request->committee_key)
                ->whereRaw('LOWER(TRIM(position)) = ?', ['facilitating officer'])
                ->firstOrFail();

            $previousApproverId = $request->approval_assignee_id;
            $request->update([
                'approval_assignee_id' => $approver->id,
                'approval_assignment_id' => $assignment->id,
                'approval_position_snapshot' => trim((string) $assignment->position),
                'approval_assigned_at' => now(),
                'approval_reassigned_by' => $actor->id,
                'approval_reassignment_reason' => $reason,
            ]);
            $activity = CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_APPROVAL_REASSIGNED,
                'meta' => [
                    'from_user_id' => $previousApproverId,
                    'to_user_id' => $approver->id,
                    'reason' => $reason,
                ],
            ]);
            self::notifyUsers($request, $actor, [$previousApproverId, $approver->id], new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'approval_assigned',
                'The final approver assignment changed.',
            ));

            return $request->fresh();
        }, attempts: 3);
    }

    public static function emergencyOverride(CommitteeRequest $request, User $actor, string $status, string $reason, bool $confirmed): CommitteeRequest
    {
        abort_unless($actor->isSuperAdmin(), 403);
        abort_unless($confirmed, 422, 'Confirm the emergency override before continuing.');
        abort_unless(trim($reason) !== '', 422, 'An emergency override reason is required.');
        abort_unless(in_array($status, [CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STATUS_DECLINED], true), 422);
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $status, $reason): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending(), 409, 'Only pending submissions can receive an emergency override.');
            $previousStage = $request->workflow_stage;
            $request->update([
                'status' => $status,
                'workflow_stage' => null,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'response_note' => $reason,
            ]);
            $activity = CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_APPROVAL_OVERRIDE,
                'meta' => [
                    'from_stage' => $previousStage,
                    'status' => $status,
                    'reason' => $reason,
                    'authority_source' => 'override',
                ],
            ]);
            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'decision',
                ucfirst($status).'.',
            ));
            self::emailMembers([$request->created_by, $request->assigned_to], $actor,
                "committee-request:{$request->id}:override-{$status}:{$activity->id}",
                $status === CommitteeRequest::STATUS_APPROVED ? 'Committee request approved' : 'Committee request rejected',
                $status === CommitteeRequest::STATUS_APPROVED ? 'A committee request was approved.' : 'A committee request was rejected.',
                route('member.committee-requests.show', $request->id));

            return $request->fresh();
        }, attempts: 3);
    }

    public static function cancel(CommitteeRequest $request, User $actor, ?string $note = null): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $note): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending(), 409, 'This submission is no longer pending.');
            abort_unless((int) $request->created_by === (int) $actor->id || $actor->isSuperAdmin(), 403);
            $request->update([
                'status' => CommitteeRequest::STATUS_CANCELLED,
                'workflow_stage' => null,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);
            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_STATUS_CHANGED,
                'meta' => ['status' => CommitteeRequest::STATUS_CANCELLED, 'note' => $note],
            ]);

            return $request->fresh();
        }, attempts: 3);
    }

    private static function reviewNote(?string $reviewNote, ?string $recommendation): ?string
    {
        $recommendationText = $recommendation === null ? null : 'Recommendation: '.ucfirst($recommendation).'.';
        $parts = array_filter([$reviewNote, $recommendationText], fn (?string $part): bool => $part !== null && trim($part) !== '');

        return $parts === [] ? null : implode("\n\n", $parts);
    }

    public static function updateSecretariatRemarks(CommitteeRequest $request, User $user, ?string $remarks): CommitteeRequest
    {
        $request->update(['secretariat_remarks' => $remarks]);
        CommitteeRequestActivity::create([
            'committee_request_id' => $request->id,
            'user_id' => $user->id,
            'action' => CommitteeRequestActivity::ACTION_REMARKS_UPDATED,
        ]);

        return $request->fresh();
    }

    /** @return array<string, array<int, array{id: int, name: string, position: ?string}>> */
    public static function eligibleAssigneesByCommittee(array $committeeKeys): array
    {
        $committeeKeys = array_values(array_unique(array_filter($committeeKeys)));
        $options = [];
        foreach ($committeeKeys as $key) {
            $options[$key] = CommitteeWorkflowAuthorities::activeAuthorities($key, CommitteeWorkflowAuthority::STAGE_REVIEW)
                ->filter(fn (CommitteeWorkflowAuthority $authority): bool => $authority->user !== null
                    && $authority->user->isMember()
                    && $authority->user->activeCommitteeAssignments->contains(fn (UserCommitteeAssignment $assignment): bool => $assignment->committee_key === $key
                        && $assignment->active
                        && strcasecmp(trim((string) $assignment->position), 'Project Head') === 0))
                ->map(fn (CommitteeWorkflowAuthority $authority): array => [
                    'id' => (int) $authority->user_id,
                    'name' => (string) $authority->user->name,
                    'position' => 'Project Head',
                ])
                ->values()
                ->all();
        }

        return $options;
    }

    /** @return array<string, array<int, array{id: int, name: string, position: string}>> */
    public static function eligibleApproversByCommittee(array $committeeKeys): array
    {
        $options = [];
        foreach (array_values(array_unique(array_filter($committeeKeys))) as $key) {
            $options[$key] = CommitteeWorkflowAuthorities::activeAuthorities($key, CommitteeWorkflowAuthority::STAGE_APPROVAL)
                ->filter(fn (CommitteeWorkflowAuthority $authority): bool => $authority->user !== null
                    && $authority->user->isMember()
                    && $authority->user->activeCommitteeAssignments->contains(fn (UserCommitteeAssignment $assignment): bool => $assignment->committee_key === $key
                        && $assignment->active
                        && strcasecmp(trim((string) $assignment->position), 'Facilitating Officer') === 0))
                ->map(fn (CommitteeWorkflowAuthority $authority): array => [
                    'id' => (int) $authority->user_id,
                    'name' => (string) $authority->user->name,
                    'position' => 'Facilitating Officer',
                ])
                ->values()
                ->all();
        }

        return $options;
    }

    /** @return array<string, array<int, array{id: int, name: string, position: string}>> */
    public static function eligibleCommitteeMemberReviewersByCommittee(array $committeeKeys): array
    {
        $options = [];
        foreach (array_values(array_unique(array_filter($committeeKeys))) as $key) {
            $options[$key] = CommitteeWorkflowAuthorities::eligibleUsers($key, 'Member')
                ->map(fn (User $user): array => [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'position' => 'Committee Member',
                ])
                ->values()
                ->all();
        }

        return $options;
    }

    public static function assign(CommitteeRequest $request, User $actor, ?int $assigneeId): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $assigneeId): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isOpenForWorkflow(), 409, 'This request is no longer open for workflow updates.');
            abort_if($request->isInStage(CommitteeRequest::STAGE_APPROVAL), 409, 'A request awaiting final approval keeps its recorded reviewer; use the final-approver reassignment action instead.');
            abort_if($request->isInStage(CommitteeRequest::STAGE_REVIEW) && $assigneeId === null, 422, 'A request under review must keep an assigned reviewer.');

            $assignee = null;
            if ($request->isInStage(CommitteeRequest::STAGE_COMMITTEE_REVIEW)) {
                abort_unless($actor->isSuperAdmin(), 403, 'Only an Adviser may reassign a Committee Member reviewer.');
                abort_unless($assigneeId !== null, 422, 'A Committee Member reviewer is required while this request is in review.');
                $assignee = User::query()->findOrFail($assigneeId);
                abort_unless(CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($assignee, $request->committee_key), 422, 'Choose an active Committee Member from the destination committee.');
                abort_if(in_array((int) $assignee->id, [(int) $request->created_by, (int) $request->projectHeadSubmitterId()], true), 422, 'The requester and Project Head submitter cannot review this request.');
                abort_unless(CommitteeWorkflowAuthorities::hasEligibleApproverOutside(
                    $request->committee_key,
                    [$request->created_by, $request->projectHeadSubmitterId(), $assignee->id],
                ), 422, 'An eligible Facilitating Officer distinct from the requester, submitter, and reviewer is required.');
            } elseif ($assigneeId !== null) {
                $assignee = self::eligibleAssignee($request->committee_key, $assigneeId);
                abort_unless($assignee !== null, 422, 'Choose an active configured Project Head reviewer for the destination committee.');
            }

            $oldAssigneeId = $request->assigned_to;
            if ((int) $oldAssigneeId === (int) $assigneeId) {
                return $request->fresh(['assignee']);
            }

            $request->update(['assigned_to' => $assigneeId]);
            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_ASSIGNED,
                'meta' => [
                    'from_user_id' => $oldAssigneeId,
                    'to_user_id' => $assigneeId,
                    'to_name' => $assignee?->name,
                ],
            ]);

            self::notifyUsers($request, $actor, [$request->created_by, $oldAssigneeId, $assigneeId], new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'assigned',
                $assignee ? 'Assigned to '.$assignee->name.'.' : 'The request is no longer assigned.',
            ));

            return $request->fresh(['assignee']);
        });
    }

    public static function updateDeadline(CommitteeRequest $request, User $actor, ?Carbon $dueAt): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $dueAt): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isOpenForWorkflow(), 409, 'This request is no longer open for workflow updates.');

            $oldDueAt = $request->due_at?->toIso8601String();
            $newDueAt = $dueAt?->toIso8601String();
            if ($oldDueAt === $newDueAt) {
                return $request->fresh(['assignee']);
            }

            $request->update(['due_at' => $dueAt]);
            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_DEADLINE_UPDATED,
                'meta' => ['from' => $oldDueAt, 'to' => $newDueAt],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'deadline',
                $dueAt ? 'Due '.$dueAt->timezone(config('app.timezone'))->format('M j, Y g:i A').'.' : 'The due date was cleared.',
            ));

            return $request->fresh(['assignee']);
        });
    }

    public static function addComment(CommitteeRequest $request, User $actor, string $body, string $kind): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $body, $kind): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            $action = $kind === 'clarification'
                ? CommitteeRequestActivity::ACTION_CLARIFICATION_REQUESTED
                : CommitteeRequestActivity::ACTION_COMMENT_ADDED;
            abort_unless($request->isOpenForWorkflow(), 409, 'This request is no longer open for discussion.');

            if ($kind === 'clarification' && $request->isInStage(CommitteeRequest::STAGE_APPROVAL)) {
                $nextStage = $request->source === CommitteeRequest::SOURCE_INTERNAL
                    && $request->projectHeadSubmitterId() !== null
                    ? CommitteeRequest::STAGE_COMMITTEE_REVIEW
                    : CommitteeRequest::STAGE_REVIEW;
                $request->update([
                    'workflow_stage' => $nextStage,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_note' => null,
                    'approval_assignee_id' => null,
                    'approval_assignment_id' => null,
                    'approval_position_snapshot' => null,
                    'approval_assigned_at' => null,
                ]);
            }

            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => $action,
                'meta' => [
                    'kind' => $kind,
                    'body' => $body,
                    'to_stage' => $request->workflow_stage,
                ],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                $kind === 'clarification' ? 'clarification' : 'comment',
            ));

            return $request->fresh(['assignee']);
        });
    }

    public static function complete(CommitteeRequest $request, User $actor, ?string $resolutionNotes): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $resolutionNotes): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->status === CommitteeRequest::STATUS_APPROVED && $request->completed_at === null, 409, 'Only approved, incomplete requests can be completed.');

            $request->update([
                'completed_at' => now(),
                'resolution_notes' => $resolutionNotes,
            ]);
            $activity = CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_COMPLETED,
                'meta' => ['resolution_notes' => $resolutionNotes],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'completed',
            ));
            self::emailMembers([$request->created_by, $request->assigned_to], $actor,
                "committee-request:{$request->id}:completed:{$activity->id}", 'Committee request completed',
                'A committee request was marked complete.', route('member.committee-requests.show', $request->id));

            return $request->fresh(['assignee']);
        });
    }

    private static function eligibleAssignee(string $committeeKey, int $userId): ?User
    {
        $user = User::query()->find($userId);

        return $user !== null && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committeeKey)
            ? $user
            : null;
    }

    private static function notifyParticipants(CommitteeRequest $request, User $actor, Notification $notification): void
    {
        self::notifyUsers($request, $actor, [$request->created_by, $request->assigned_to], $notification);
    }

    /** Email only the same explicit member participants selected for the workflow. */
    private static function emailMembers(array $userIds, User $actor, string $event, string $title, string $description, string $url): void
    {
        User::query()->whereIn('id', collect($userIds)->filter()->unique()->reject(fn ($id): bool => (int) $id === (int) $actor->id))
            ->where('role', User::ROLE_MEMBER)->get()
            ->each(fn (User $member) => MemberEmails::queue($member, $event, $title, [$description], $url, 'Open request'));
    }

    /** @param array<int|string|null> $userIds */
    private static function notifyUsers(CommitteeRequest $request, User $actor, array $userIds, Notification $notification): void
    {
        CommittedEffect::defer(DB::connection(), function () use ($request, $actor, $userIds, $notification): void {
            self::notifyUsersNow($request, $actor, $userIds, $notification);
        });
    }

    /** @param array<int|string|null> $userIds */
    private static function notifyUsersNow(CommitteeRequest $request, User $actor, array $userIds, Notification $notification): void
    {
        $ids = collect($userIds)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === (int) $actor->id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            self::notifyCommittee($request->committee_key, $notification, [$actor->id]);

            return;
        }

        User::whereIn('id', $ids)->get()->each(fn (User $user) => $user->notify(clone $notification));
    }

    /** @param array<int> $exceptUserIds */
    private static function notifyCommittee(string $committeeKey, Notification $notification, array $exceptUserIds = []): void
    {
        User::query()
            ->where('role', User::ROLE_MEMBER)
            ->where(function (Builder $query) use ($committeeKey): void {
                $query->whereHas('activeCommitteeAssignments', fn (Builder $assignments) => $assignments->where('committee_key', $committeeKey))
                    ->orWhere(function (Builder $legacy) use ($committeeKey): void {
                        $legacy->whereDoesntHave('committeeAssignments')
                            ->where('committee_key', $committeeKey);
                    });
            })
            ->when($exceptUserIds !== [], fn (Builder $query) => $query->whereNotIn('id', $exceptUserIds))
            ->chunkById(100, function ($members) use ($notification): void {
                foreach ($members as $member) {
                    $member->notify(clone $notification);
                }
            });
    }
}
