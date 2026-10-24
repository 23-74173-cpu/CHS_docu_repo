<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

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
            'document_reviews' => self::emptyGroup('Document reviews', 'Review drafts submitted by your committee.', 'documents'),
            'document_approvals' => self::emptyGroup('Document approvals', 'Approve documents forwarded by a Project Head.', 'check'),
            'access_requests' => self::emptyGroup('Access decisions', 'Incoming document requests and offers for your committee.', 'inbox'),
            'committee_actions' => self::emptyGroup('Committee request actions', 'Review, approve, or progress assigned committee requests.', 'content'),
            'deadlines' => self::emptyGroup('Deadline watch', 'Items due in the next seven days or already overdue.', 'clock'),
        ];

        if ($activeCommittee === null) {
            return self::result($groups);
        }

        if (CommitteeWorkflowAuthorities::isEligibleReviewer($user, $activeCommittee)) {
            $groups['document_reviews'] = self::documentGroup(
                $user,
                $activeCommittee,
                DocumentStatus::PendingReview,
                'Document reviews',
                'Drafts waiting for your Project Head review.',
                'documents',
            );
        }

        if (CommitteeWorkflowAuthorities::isEligibleApprover($user, $activeCommittee)) {
            $groups['document_approvals'] = self::documentGroup(
                $user,
                $activeCommittee,
                DocumentStatus::PendingApproval,
                'Document approvals',
                'Documents forwarded for your Facilitating Officer decision.',
                'check',
            );
        }

        $groups['access_requests'] = self::accessRequests($user, $activeCommittee);
        $groups['committee_actions'] = self::committeeActions($user, $activeCommittee);
        $groups['deadlines'] = self::deadlines($user, $activeCommittee);

        return self::result($groups);
    }

    /** @return array<string, mixed> */
    private static function documentGroup(User $user, string $committee, DocumentStatus $status, string $label, string $description, string $icon): array
    {
        $query = Document::visibleTo($user)
            ->where('committee_key', $committee)
            ->where('status', $status->value)
            ->where('uploaded_by', '!=', $user->id);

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
                'description' => $doc->description ? \Illuminate\Support\Str::limit($doc->description, 120) : $doc->original_name,
                'url' => route('member.documents', ['tab' => 'queue', 'q' => $doc->title]),
                'status' => $doc->status,
                'due_at' => null,
                'is_overdue' => false,
                'action' => 'Open review queue',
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
                'description' => $request->purpose ? \Illuminate\Support\Str::limit($request->purpose, 120) : null,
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
        $reviewer = CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committee);

        $query = CommitteeRequest::visibleTo($user)
            ->where('committee_key', $committee)
            ->where('status', CommitteeRequest::STATUS_PENDING)
            ->where('created_by', '!=', $user->id)
            ->where(function (Builder $actions) use ($user, $reviewer): void {
                $actions->where('assigned_to', $user->id)
                    ->orWhere('approval_assignee_id', $user->id);

                if ($reviewer) {
                    $actions->orWhere(function (Builder $queue): void {
                        $queue->where('workflow_stage', CommitteeRequest::STAGE_SUBMITTED)
                            ->whereNull('assigned_to');
                    });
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
                    $request->assignee?->name ?? $request->approvalAssignee?->name,
                ])),
                'description' => $request->requester_name ? 'Requester: '.$request->requester_name : null,
                'url' => route('member.committee-requests', ['status' => CommitteeRequest::STATUS_PENDING, 'q' => $request->subject]),
                'status' => $request->status,
                'due_at' => $request->due_at,
                'is_overdue' => $request->isOverdue(),
                'action' => match (true) {
                    $request->workflow_stage === CommitteeRequest::STAGE_APPROVAL && (int) $request->approval_assignee_id === (int) $user->id => 'Decide approval',
                    $request->workflow_stage === CommitteeRequest::STAGE_REVIEW && (int) $request->assigned_to === (int) $user->id => 'Complete review',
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

        $committeeQuery = CommitteeRequest::visibleTo($user)
            ->where('committee_key', $committee)
            ->where('status', CommitteeRequest::STATUS_PENDING)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $until)
            ->where(function (Builder $personal) use ($user): void {
                $personal->where('assigned_to', $user->id)
                    ->orWhere('approval_assignee_id', $user->id)
                    ->orWhere('created_by', $user->id);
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
     *  @return array<string, mixed>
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

    /** @param  Collection<int, array<string, mixed>>  $items
     *  @return array<string, mixed>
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
