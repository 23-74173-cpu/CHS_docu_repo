<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Permission-aware My Tasks / Action Center.
 *
 * Every group is derived from an existing visibility scope and an explicit
 * eligibility check. Counts are computed after those checks, so a user cannot
 * infer another committee's queue from a badge. Deadline watch is separate
 * from the open-action total to avoid double-counting an item that is both
 * actionable and due soon.
 */
final class ActionCenter
{
    /** @return array<string, mixed> */
    public static function for(User $user, ?string $activeCommittee): array
    {
        $groups = [
            'document_reviews' => self::emptyGroup('Document workflow actions', 'Submit drafts or review documents assigned to you.', 'documents'),
            'document_approvals' => self::emptyGroup('Document approvals', 'Approve documents forwarded after committee review.', 'check'),
            'access_requests' => self::emptyGroup('Access decisions', 'Incoming document requests and offers for your committee.', 'inbox'),
            'committee_actions' => self::emptyGroup('Committee request actions', 'Review, approve, or progress assigned committee requests.', 'content'),
            'deadlines' => self::emptyGroup('Deadline watch', 'Items due in the next seven days or already overdue.', 'clock'),
        ];

        if ($activeCommittee === null) {
            return self::result($groups);
        }

        $groups['document_reviews'] = self::documentWorkflowActions($user, $activeCommittee);

        if (CommitteeWorkflowAuthorities::isEligibleApprover($user, $activeCommittee)) {
            $groups['document_approvals'] = self::documentGroup(
                $user,
                $activeCommittee,
                DocumentStatus::PendingApproval,
                'Document approvals',
                'Documents forwarded after review for your Facilitating Officer decision.',
                'check',
            );
        }

        $groups['access_requests'] = self::accessRequests($user, $activeCommittee);
        $groups['committee_actions'] = self::committeeActions($user, $activeCommittee);
        $groups['deadlines'] = self::deadlines($user, $activeCommittee);

        return self::result($groups);
    }

    /** @return array<string, mixed> */
    private static function documentWorkflowActions(User $user, string $committee): array
    {
        $canSubmit = CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committee);
        $canReviewLegacy = $canSubmit;
        $canReviewAssigned = CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($user, $committee);

        if (! $canSubmit && ! $canReviewLegacy && ! $canReviewAssigned) {
            return self::group('Document workflow actions', 'documents', 0, collect(), 'Submit drafts or review documents assigned to you.');
        }

        $query = Document::visibleTo($user)
            ->where('committee_key', $committee)
            ->where(function (Builder $actions) use ($user, $canSubmit, $canReviewLegacy, $canReviewAssigned): void {
                $matched = false;

                if ($canSubmit) {
                    $actions->whereIn('status', [DocumentStatus::Draft->value, DocumentStatus::RevisionRequired->value]);
                    $matched = true;
                }

                if ($canReviewLegacy) {
                    $legacy = fn (Builder $query) => $query
                        ->where('status', DocumentStatus::PendingReview->value)
                        ->where('uploaded_by', '!=', $user->id)
                        ->whereDoesntHave('statusHistories', fn (Builder $history) => $history
                            ->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW));

                    $matched ? $actions->orWhere($legacy) : $actions->where($legacy);
                    $matched = true;
                }

                if ($canReviewAssigned) {
                    $assigned = fn (Builder $query) => $query
                        ->where('status', DocumentStatus::PendingReview->value)
                        ->where('uploaded_by', '!=', $user->id)
                        ->whereHas('statusHistories', fn (Builder $history) => $history
                            ->where('to_status', DocumentStatus::PendingReview->value)
                            ->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW)
                            ->where('meta->assigned_reviewer_id', (int) $user->id));

                    $matched ? $actions->orWhere($assigned) : $actions->where($assigned);
                }
            });

        $count = (clone $query)->count();
        $items = $query->with(['uploader', 'folder', 'statusHistories'])
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (Document $doc): array => [
                'kind' => 'document',
                'icon' => 'documents',
                'title' => $doc->title,
                'meta' => implode(' · ', array_filter([
                    CommitteeRegistry::abbr($doc->committee_key),
                    $doc->uploaderName(),
                    $doc->formatted_size,
                ])),
                'description' => $doc->description ? Str::limit($doc->description, 120) : $doc->original_name,
                'url' => route('member.documents', [
                    'tab' => in_array($doc->statusEnum(), [DocumentStatus::Draft, DocumentStatus::RevisionRequired], true) ? 'draft' : 'queue',
                    'q' => $doc->title,
                ]),
                'status' => $doc->status,
                'due_at' => null,
                'is_overdue' => false,
                'action' => match ($doc->statusEnum()) {
                    DocumentStatus::Draft, DocumentStatus::RevisionRequired => 'Submit to Committee Member review',
                    DocumentStatus::PendingReview => (int) (DocumentWorkflow::workflowContext($doc)['assigned_reviewer_id'] ?? 0) === (int) $user->id
                        ? 'Review assigned document'
                        : 'Review legacy submission',
                    default => 'Open document workflow',
                },
            ]);

        return self::group('Document workflow actions', 'documents', $count, $items, 'Submit drafts or review documents assigned to you.');
    }

    /** @return array<string, mixed> */
    private static function documentGroup(
        User $user,
        string $committee,
        DocumentStatus $status,
        string $label,
        string $description,
        string $icon,
    ): array {
        $query = Document::visibleTo($user)
            ->where('committee_key', $committee)
            ->where('status', $status->value)
            ->where('uploaded_by', '!=', $user->id)
            ->whereDoesntHave('statusHistories', fn (Builder $history) => $history
                ->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW)
                ->where(function (Builder $actors) use ($user): void {
                    $actors->where('meta->submitted_by', (int) $user->id)
                        ->orWhere('meta->assigned_reviewer_id', (int) $user->id);
                }));

        $count = (clone $query)->count();
        $items = $query->with(['uploader', 'folder'])
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (Document $doc): array => [
                'kind' => 'document',
                'icon' => 'documents',
                'title' => $doc->title,
                'meta' => implode(' · ', array_filter([
                    CommitteeRegistry::abbr($doc->committee_key),
                    $doc->uploaderName(),
                    $doc->formatted_size,
                ])),
                'description' => $doc->description ? Str::limit($doc->description, 120) : $doc->original_name,
                'url' => route('member.documents', ['tab' => 'queue', 'q' => $doc->title]),
                'status' => $doc->status,
                'due_at' => null,
                'is_overdue' => false,
                'action' => 'Open approval queue',
            ]);

        return self::group($label, $icon, $count, $items, $description);
    }

    /** @return array<string, mixed> */
    private static function accessRequests(User $user, string $committee): array
    {
        $query = DocumentRequest::visibleTo($user)
            ->where('to_committee_key', $committee)
            ->where('status', DocumentRequest::STATUS_PENDING)
            ->where('created_by', '!=', $user->id)
            ->whereIn('kind', [DocumentRequest::KIND_REQUEST, DocumentRequest::KIND_OFFER]);

        $count = (clone $query)->count();
        $items = $query->with('creator')
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (DocumentRequest $request): array => [
                'kind' => 'document_request',
                'icon' => 'inbox',
                'title' => $request->subject ?: $request->requestedItemLabel(),
                'meta' => implode(' · ', array_filter([
                    $request->isOffer() ? 'Offer' : 'Request',
                    $request->reference_no,
                    CommitteeRegistry::abbr($request->from_committee_key).' → '.CommitteeRegistry::abbr($request->to_committee_key),
                    $request->creator?->name,
                ])),
                'description' => $request->purpose ? Str::limit($request->purpose, 120) : null,
                'url' => route('member.requests', [
                    'tab' => $request->isOffer() ? 'offers' : 'incoming',
                    'status' => DocumentRequest::STATUS_PENDING,
                    'q' => $request->subject,
                ]),
                'status' => $request->status,
                'due_at' => $request->due_at,
                'is_overdue' => $request->due_at?->isPast() === true,
                'action' => $request->isOffer() ? 'Review offer' : 'Decide request',
            ]);

        return self::group('Access decisions', 'inbox', $count, $items, 'Incoming document requests and offers for your committee.');
    }

    /** @return array<string, mixed> */
    private static function committeeActions(User $user, string $committee): array
    {
        $projectHead = CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committee);
        $committeeMemberReviewer = CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($user, $committee);
        $facilitatingOfficer = CommitteeWorkflowAuthorities::isEligibleApprover($user, $committee);

        $query = CommitteeRequest::visibleTo($user)
            ->where('committee_key', $committee)
            ->where('status', CommitteeRequest::STATUS_PENDING)
            ->where(function (Builder $actions) use ($user, $projectHead, $committeeMemberReviewer, $facilitatingOfficer): void {
                $matched = false;

                if ($projectHead) {
                    $actions->where(function (Builder $queue) use ($user): void {
                        $queue->where(function (Builder $drafts): void {
                            $drafts->where('workflow_stage', CommitteeRequest::STAGE_DRAFT)
                                ->where('source', CommitteeRequest::SOURCE_INTERNAL);
                        })->orWhere(function (Builder $legacyQueue) use ($user): void {
                            $legacyQueue->where('workflow_stage', CommitteeRequest::STAGE_SUBMITTED)
                                ->whereNull('assigned_to')
                                ->where('created_by', '!=', $user->id);
                        })->orWhere(function (Builder $legacyAssigned) use ($user): void {
                            $legacyAssigned->where('workflow_stage', CommitteeRequest::STAGE_REVIEW)
                                ->where('assigned_to', $user->id)
                                ->where('created_by', '!=', $user->id);
                        });
                    });
                    $matched = true;
                }

                if ($committeeMemberReviewer) {
                    $memberReview = fn (Builder $queue) => $queue
                        ->where('workflow_stage', CommitteeRequest::STAGE_COMMITTEE_REVIEW)
                        ->where('assigned_to', $user->id)
                        ->where('created_by', '!=', $user->id);
                    $matched ? $actions->orWhere($memberReview) : $actions->where($memberReview);
                    $matched = true;
                }

                if ($facilitatingOfficer) {
                    $approval = fn (Builder $queue) => $queue
                        ->where('workflow_stage', CommitteeRequest::STAGE_APPROVAL)
                        ->where('approval_assignee_id', $user->id)
                        ->where('created_by', '!=', $user->id)
                        ->where(fn (Builder $reviewed) => $reviewed
                            ->whereNull('reviewed_by')
                            ->orWhere('reviewed_by', '!=', $user->id))
                        ->whereDoesntHave('activities', fn (Builder $activity) => $activity
                            ->where('action', CommitteeRequestActivity::ACTION_PROJECT_HEAD_SUBMITTED)
                            ->where('user_id', $user->id));
                    $matched ? $actions->orWhere($approval) : $actions->where($approval);
                    $matched = true;
                }

                if (! $matched) {
                    $actions->whereRaw('1 = 0');
                }
            });

        $count = (clone $query)->count();
        $items = $query->with(['creator', 'assignee', 'approvalAssignee'])
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (CommitteeRequest $request): array => [
                'kind' => 'committee_request',
                'icon' => 'content',
                'title' => $request->subject,
                'meta' => implode(' · ', array_filter([
                    $request->reference(),
                    $request->stageLabel(),
                    CommitteeRegistry::abbr((string) $request->committee_key),
                    $request->assignee->name ?? $request->approvalAssignee?->name,
                ])),
                'description' => $request->requester_name ? 'Requester: '.$request->requester_name : null,
                'url' => route('member.committee-requests', ['status' => CommitteeRequest::STATUS_PENDING, 'q' => $request->subject]),
                'status' => $request->status,
                'due_at' => $request->due_at,
                'is_overdue' => $request->isOverdue(),
                'action' => match (true) {
                    $request->workflow_stage === CommitteeRequest::STAGE_APPROVAL && (int) $request->approval_assignee_id === (int) $user->id => 'Decide approval',
                    $request->workflow_stage === CommitteeRequest::STAGE_DRAFT => 'Submit for review',
                    $request->workflow_stage === CommitteeRequest::STAGE_COMMITTEE_REVIEW && (int) $request->assigned_to === (int) $user->id => 'Complete Committee Member review',
                    $request->workflow_stage === CommitteeRequest::STAGE_REVIEW && (int) $request->assigned_to === (int) $user->id => 'Complete Project Head review',
                    $request->workflow_stage === CommitteeRequest::STAGE_SUBMITTED => 'Claim review',
                    default => 'Open request',
                },
            ]);

        return self::group('Committee request actions', 'content', $count, $items, 'Review, approve, or progress assigned committee requests.');
    }

    /** @return array<string, mixed> */
    private static function deadlines(User $user, string $committee): array
    {
        $until = Carbon::now()->addDays(7);
        $projectHead = CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committee);
        $committeeMemberReviewer = CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($user, $committee);
        $facilitatingOfficer = CommitteeWorkflowAuthorities::isEligibleApprover($user, $committee);

        $committeeQuery = CommitteeRequest::visibleTo($user)
            ->where('committee_key', $committee)
            ->where('status', CommitteeRequest::STATUS_PENDING)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $until)
            ->where(function (Builder $personal) use ($user, $projectHead, $committeeMemberReviewer, $facilitatingOfficer): void {
                $personal->where('created_by', $user->id);

                if ($projectHead) {
                    $personal->orWhere(function (Builder $assigned) use ($user): void {
                        $assigned->whereIn('workflow_stage', [CommitteeRequest::STAGE_SUBMITTED, CommitteeRequest::STAGE_REVIEW])
                            ->where('created_by', '!=', $user->id)
                            ->where(function (Builder $claim) use ($user): void {
                                $claim->whereNull('assigned_to')->orWhere('assigned_to', $user->id);
                            });
                    });
                }

                if ($committeeMemberReviewer) {
                    $personal->orWhere(function (Builder $assigned) use ($user): void {
                        $assigned->where('workflow_stage', CommitteeRequest::STAGE_COMMITTEE_REVIEW)
                            ->where('assigned_to', $user->id)
                            ->where('created_by', '!=', $user->id);
                    });
                }

                if ($facilitatingOfficer) {
                    $personal->orWhere(function (Builder $assigned) use ($user): void {
                        $assigned->where('workflow_stage', CommitteeRequest::STAGE_APPROVAL)
                            ->where('approval_assignee_id', $user->id)
                            ->where('created_by', '!=', $user->id)
                            ->where(fn (Builder $reviewed) => $reviewed
                                ->whereNull('reviewed_by')
                                ->orWhere('reviewed_by', '!=', $user->id))
                            ->whereDoesntHave('activities', fn (Builder $activity) => $activity
                                ->where('action', CommitteeRequestActivity::ACTION_PROJECT_HEAD_SUBMITTED)
                                ->where('user_id', $user->id));
                    });
                }
            });

        $requestQuery = DocumentRequest::visibleTo($user)
            ->where('status', DocumentRequest::STATUS_PENDING)
            ->where('created_by', '!=', $user->id)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $until)
            ->where(function (Builder $scope) use ($committee): void {
                $scope->where('to_committee_key', $committee);
            });

        $committeeCount = (clone $committeeQuery)->count();
        $requestCount = (clone $requestQuery)->count();

        $committeeItems = $committeeQuery->orderBy('due_at')->limit(6)->get()->map(fn (CommitteeRequest $request): array => [
            'kind' => 'committee_request',
            'icon' => 'content',
            'title' => $request->subject,
            'meta' => $request->reference().' · '.$request->stageLabel(),
            'description' => null,
            'url' => route('member.committee-requests', ['status' => CommitteeRequest::STATUS_PENDING, 'q' => $request->subject]),
            'status' => $request->status,
            'due_at' => $request->due_at,
            'is_overdue' => $request->isOverdue(),
            'action' => 'Open request',
        ]);

        $requestItems = $requestQuery->orderBy('due_at')->limit(6)->get()->map(fn (DocumentRequest $request): array => [
            'kind' => 'document_request',
            'icon' => 'inbox',
            'title' => $request->subject ?: $request->requestedItemLabel(),
            'meta' => ($request->isOffer() ? 'Offer' : 'Request').' · '.($request->reference_no ?: CommitteeRegistry::abbr($request->from_committee_key).' → '.CommitteeRegistry::abbr($request->to_committee_key)),
            'description' => null,
            'url' => route('member.requests', [
                'tab' => $request->isOffer() ? 'offers' : ($request->from_committee_key === $committee ? 'outgoing' : 'incoming'),
                'status' => DocumentRequest::STATUS_PENDING,
                'q' => $request->subject,
            ]),
            'status' => $request->status,
            'due_at' => $request->due_at,
            'is_overdue' => $request->due_at?->isPast() === true,
            'action' => 'Open request',
        ]);

        $items = $committeeItems->concat($requestItems)->sortBy('due_at')->take(10)->values();

        return self::group(
            'Deadline watch',
            'clock',
            $committeeCount + $requestCount,
            $items,
            'Items due in the next seven days or already overdue.',
        );
    }

    /** @param  array<string, array<string, mixed>>  $groups
     * @return array<string, mixed>
     */
    private static function result(array $groups): array
    {
        $open = $groups['document_reviews']['count']
            + $groups['document_approvals']['count']
            + $groups['access_requests']['count']
            + $groups['committee_actions']['count'];

        return [
            'groups' => $groups,
            'counts' => [
                'reviews' => $groups['document_reviews']['count'],
                'approvals' => $groups['document_approvals']['count'],
                'access' => $groups['access_requests']['count'],
                'committee' => $groups['committee_actions']['count'],
                'deadlines' => $groups['deadlines']['count'],
                'open' => $open,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function emptyGroup(string $label, string $description, string $icon): array
    {
        return self::group($label, $icon, 0, collect(), $description);
    }

    /** @param  Collection<int, mixed>  $items
     * @return array<string, mixed>
     */
    private static function group(string $label, string $icon, int $count, Collection $items, string $description): array
    {
        return [
            'label' => $label,
            'icon' => $icon,
            'description' => $description,
            'count' => $count,
            'items' => $items,
        ];
    }
}
