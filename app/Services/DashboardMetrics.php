<?php

namespace App\Services;

use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\GuestRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;

class DashboardMetrics
{
    /** Page the existing operational activity feeds, not the security audit ledger. */
    public static function paginatedActivity(User $user): Paginator
    {
        if (! $user->isAdmin()) {
            throw new AuthorizationException;
        }

        $requests = CommitteeRequestActivity::query()->select(['id', 'created_at'])->selectRaw("'request' as source");
        if ($user->isExecutiveAdmin()) {
            $requests->whereHas('request', fn (Builder $request) => $request->where(function (Builder $scope) use ($user): void {
                $scope->where('assigned_to', $user->id)->orWhere('created_by', $user->id)->orWhere('decided_by', $user->id);
            }));
        } else {
            $requests->whereIn('committee_request_id', CommitteeRequest::query()->whereIn('committee_key', CommitteeRegistry::keys())->select('id'));
        }

        $events = (clone $requests)->toBase();
        if (! $user->isExecutiveAdmin()) {
            $events->unionAll(DocumentActivity::query()->select(['id', 'created_at'])->selectRaw("'document' as source")->toBase());
        }
        $page = $requests->getQuery()->newQuery()->fromSub($events, 'dashboard_activity')
            ->orderByDesc('created_at')->orderByDesc('source')->orderByDesc('id')
            ->simplePaginate(6, ['*'], 'activity_page')->withQueryString()->fragment('dashboard-audit-trail');

        $requestIds = $page->getCollection()->where('source', 'request')->pluck('id');
        $documentIds = $page->getCollection()->where('source', 'document')->pluck('id');
        $requestModels = $requestIds->isEmpty() ? collect() : (clone $requests)
            ->select('committee_request_activities.*')->with(['request', 'user'])->whereIn('id', $requestIds)->get()->keyBy('id');
        $documentModels = $documentIds->isEmpty() ? collect() : DocumentActivity::query()
            ->with(['document', 'user'])->whereIn('id', $documentIds)->get()->keyBy('id');
        $page->setCollection($page->getCollection()->map(fn (object $row) => $row->source === 'request'
            ? $requestModels->get($row->id) : $documentModels->get($row->id))->filter()->values());

        return $page;
    }

    /** @return array<string, mixed> */
    public static function executive(User $user): array
    {
        $metrics = self::admin();
        $assignedQuery = CommitteeRequest::visibleTo($user)
            ->where('assigned_to', $user->id)
            ->where(function (Builder $query): void {
                $query->where('status', CommitteeRequest::STATUS_PENDING)
                    ->orWhere(fn (Builder $approved) => $approved->where('status', CommitteeRequest::STATUS_APPROVED)->whereNull('completed_at'));
            });
        $assignedRequestCount = (clone $assignedQuery)->count();
        $assignedRequests = (clone $assignedQuery)
            ->with(['creator', 'assignee'])
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();
        $personalActivity = CommitteeRequestActivity::query()
            ->with(['request', 'user'])
            ->whereHas('request', fn (Builder $request) => $request->where(function (Builder $scope) use ($user): void {
                $scope->where('assigned_to', $user->id)->orWhere('created_by', $user->id)->orWhere('decided_by', $user->id);
            }))
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        return array_replace($metrics, [
            'assignedRequests' => $assignedRequests,
            'assignedRequestCount' => $assignedRequestCount,
            'attentionRequests' => $assignedRequests,
            'pendingDocumentRequests' => collect(),
            'pendingCommitteeRequests' => collect(),
            'recentUploads' => Document::visibleTo($user)->with('uploader')->latest()->limit(6)->get(),
            'upcomingShares' => collect(),
            'recentDocumentActivity' => collect(),
            'recentRequestActivity' => $personalActivity,
        ]);
    }

    /** @return array<string, string> */
    public static function operationalCommitteeOptions(): array
    {
        return collect(CommitteeRegistry::all())
            ->mapWithKeys(fn (array $committee, string $key): array => [$key => $committee['name'] ?? $committee['abbr'] ?? strtoupper($key)])
            ->all();
    }

    /** @return array<string, mixed> */
    public static function member(User $user, ?string $committeeKey): array
    {
        $empty = [
            'ownedCount' => 0,
            'sharedCount' => 0,
            'myUploads' => 0,
            'pendingAssignedCount' => 0,
            'pendingCommitteeCount' => 0,
            'overdueCount' => 0,
            'upcomingDeadlineCount' => 0,
            'recentDocuments' => collect(),
            'sharedDocuments' => collect(),
            'attentionRequests' => collect(),
            'recentRequestActivity' => collect(),
            'recentDocumentActivity' => collect(),
        ];

        if ($committeeKey === null) {
            return $empty;
        }

        $ownedQuery = Document::visibleTo($user)->where('committee_key', $committeeKey);
        $sharedQuery = Document::visibleTo($user)
            ->where('committee_key', '!=', $committeeKey)
            ->whereHas('shares', fn (Builder $shares) => $shares->active()->where('committee_key', $committeeKey));
        $recentQuery = Document::visibleTo($user)
            ->where(function (Builder $query) use ($committeeKey): void {
                $query->where('committee_key', $committeeKey)
                    ->orWhereHas('shares', fn (Builder $shares) => $shares->active()->where('committee_key', $committeeKey));
            });

        $now = now();
        $upcomingEnd = $now->copy()->addDays(7);
        $committeeRequests = CommitteeRequest::visibleTo($user)->where('committee_key', $committeeKey);
        $attentionRequests = (clone $committeeRequests)
            ->with(['creator', 'assignee'])
            ->where(function (Builder $query) use ($user, $now, $upcomingEnd): void {
                $query->where(fn (Builder $assigned) => $assigned->where('assigned_to', $user->id)->where('status', CommitteeRequest::STATUS_PENDING))
                    ->orWhere(fn (Builder $created) => $created->where('created_by', $user->id)->where('status', CommitteeRequest::STATUS_PENDING))
                    ->orWhere(fn (Builder $clarification) => $clarification->where('status', CommitteeRequest::STATUS_PENDING)->whereHas('activities', fn (Builder $activity) => $activity->where('action', CommitteeRequestActivity::ACTION_CLARIFICATION_REQUESTED)))
                    ->orWhere(fn (Builder $overdue) => $overdue->where('status', CommitteeRequest::STATUS_PENDING)->whereNotNull('due_at')->where('due_at', '<', $now))
                    ->orWhere(fn (Builder $upcoming) => $upcoming->where('status', CommitteeRequest::STATUS_PENDING)->whereBetween('due_at', [$now, $upcomingEnd]));
            })
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        return [
            'ownedCount' => (clone $ownedQuery)->count(),
            'sharedCount' => (clone $sharedQuery)->count(),
            'myUploads' => (clone $ownedQuery)->where('uploaded_by', $user->id)->count(),
            'pendingAssignedCount' => (clone $committeeRequests)->where('status', CommitteeRequest::STATUS_PENDING)->where('assigned_to', $user->id)->count(),
            'pendingCommitteeCount' => (clone $committeeRequests)->where('status', CommitteeRequest::STATUS_PENDING)->count(),
            'overdueCount' => (clone $committeeRequests)->overdue()->count(),
            'upcomingDeadlineCount' => (clone $committeeRequests)->where('status', CommitteeRequest::STATUS_PENDING)->whereBetween('due_at', [$now, $upcomingEnd])->count(),
            'recentDocuments' => (clone $recentQuery)->with('uploader')->orderByDesc('created_at')->limit(6)->get(),
            'sharedDocuments' => (clone $sharedQuery)->with('uploader')->orderByDesc('created_at')->limit(5)->get(),
            'attentionRequests' => $attentionRequests,
            'recentRequestActivity' => CommitteeRequestActivity::query()
                ->with(['request', 'user'])
                ->whereHas('request', fn (Builder $request) => $request->where('committee_key', $committeeKey)->where(fn (Builder $visible) => $visible->where('created_by', $user->id)->orWhereIn('committee_key', $user->committeeKeys())))
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'recentDocumentActivity' => DocumentActivity::query()
                ->with(['document', 'user'])
                ->whereHas('document', function (Builder $document) use ($committeeKey): void {
                    $document->where('committee_key', $committeeKey)
                        ->orWhereHas('shares', fn (Builder $shares) => $shares->active()->where('committee_key', $committeeKey));
                })
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
        ];
    }

    /** @return array<string, mixed> */
    public static function admin(?Carbon $from = null, ?Carbon $to = null, ?string $committeeKey = null): array
    {
        $keys = CommitteeRegistry::keys();
        $now = now();
        $nextWeek = $now->copy()->addDays(7);

        $committeeWorkload = [];
        foreach ($keys as $key) {
            $requests = CommitteeRequest::query()->where('committee_key', $key);
            $decisionSeconds = (clone $requests)->whereNotNull('decided_at')->selectRaw('AVG(TIMESTAMPDIFF(SECOND, created_at, decided_at)) as average_seconds')->value('average_seconds');
            $completionSeconds = (clone $requests)->whereNotNull('decided_at')->whereNotNull('completed_at')->selectRaw('AVG(TIMESTAMPDIFF(SECOND, decided_at, completed_at)) as average_seconds')->value('average_seconds');
            $committeeWorkload[$key] = [
                'label' => config('committees.operational.'.$key.'.abbr', strtoupper($key)),
                'documents' => Document::where('committee_key', $key)->count(),
                'pending' => (clone $requests)->where('status', CommitteeRequest::STATUS_PENDING)->count(),
                'assigned' => (clone $requests)->where('status', CommitteeRequest::STATUS_PENDING)->whereNotNull('assigned_to')->count(),
                'overdue' => (clone $requests)->overdue()->count(),
                'completed' => (clone $requests)->whereNotNull('completed_at')->count(),
                'awaiting_completion' => (clone $requests)->where('status', CommitteeRequest::STATUS_APPROVED)->whereNull('completed_at')->count(),
                'average_decision_seconds' => $decisionSeconds !== null ? (float) $decisionSeconds : null,
                'average_completion_seconds' => $completionSeconds !== null ? (float) $completionSeconds : null,
            ];
        }

        $metrics = [
            'operationalCommitteeCount' => count($keys),
            'memberCount' => User::where('role', User::ROLE_MEMBER)->count(),
            'documentCount' => Document::count(),
            'pendingDocumentRequestCount' => DocumentRequest::pending()->count(),
            'pendingCommitteeRequestCount' => CommitteeRequest::query()->whereIn('committee_key', $keys)->where('status', CommitteeRequest::STATUS_PENDING)->count(),
            'overdueCommitteeRequestCount' => CommitteeRequest::query()->whereIn('committee_key', $keys)->overdue()->count(),
            'upcomingShareCount' => DocumentShare::whereNotNull('expires_at')->whereBetween('expires_at', [$now, $nextWeek])->count(),
            'unassignedCommitteeRequestCount' => CommitteeRequest::query()->whereIn('committee_key', $keys)->where('status', CommitteeRequest::STATUS_PENDING)->whereNull('assigned_to')->count(),
            'committeeWorkload' => $committeeWorkload,
            'pendingDocumentRequests' => DocumentRequest::query()->with(['creator', 'decider'])->pending()->orderByDesc('created_at')->limit(5)->get(),
            'pendingCommitteeRequests' => CommitteeRequest::query()->with(['creator', 'assignee'])->whereIn('committee_key', $keys)->where('status', CommitteeRequest::STATUS_PENDING)->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')->orderBy('due_at')->limit(8)->get(),
            'recentUploads' => Document::query()->with('uploader')->orderByDesc('created_at')->limit(6)->get(),
            'upcomingShares' => DocumentShare::query()->with('document')->whereNotNull('expires_at')->whereBetween('expires_at', [$now, $nextWeek])->orderBy('expires_at')->limit(6)->get(),
            'recentDocumentActivity' => DocumentActivity::query()->with(['document', 'user'])->orderByDesc('created_at')->limit(6)->get(),
            'recentRequestActivity' => CommitteeRequestActivity::query()->with(['request', 'user'])->whereIn('committee_request_id', CommitteeRequest::query()->whereIn('committee_key', $keys)->select('id'))->orderByDesc('created_at')->limit(6)->get(),
        ];

        foreach ($metrics['committeeWorkload'] as $key => &$row) {
            $row['average_decision_time'] = self::formatDuration($row['average_decision_seconds']);
            $row['average_completion_time'] = self::formatDuration($row['average_completion_seconds']);
        }
        unset($row);

        if ($from !== null && $to !== null) {
            $analytics = self::analytics($from, $to, $committeeKey);
            $metrics = array_replace($metrics, $analytics, [
                'committeeWorkload' => $analytics['requestWorkloadByCommittee'],
                'pendingRequests' => (int) ($analytics['requestStatusDistribution'][CommitteeRequest::STATUS_PENDING] ?? 0),
                'overdueRequests' => $analytics['currentOverdueCount'],
                'completedRequests' => $analytics['completedCount'],
                'pendingDocuments' => (int) ($analytics['documentRequestStatusDistribution'][DocumentRequest::STATUS_PENDING] ?? 0),
                'documentActivityCount' => $analytics['documentActivityCount'],
                'expiringShares' => DocumentShare::query()->whereNotNull('expires_at')->whereBetween('expires_at', [$now, $now->copy()->addDays(30)])->whereHas('document', fn (Builder $document) => $document->whereIn('committee_key', $committeeKey ? [$committeeKey] : $keys))->count(),
                'unpublishedCmsSections' => 0,
                'pendingCommitteeRequests' => CommitteeRequest::query()
                    ->whereIn('committee_key', $committeeKey ? [$committeeKey] : $keys)
                    ->where('status', CommitteeRequest::STATUS_PENDING)
                    ->whereBetween('created_at', [$from, $to])
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get(),
            ]);
        } else {
            $metrics += [
                'pendingRequests' => $metrics['pendingCommitteeRequestCount'],
                'overdueRequests' => $metrics['overdueCommitteeRequestCount'],
                'completedRequests' => 0,
                'pendingDocuments' => $metrics['pendingDocumentRequestCount'],
                'documentActivityCount' => $metrics['documentCount'],
                'expiringShares' => $metrics['upcomingShareCount'],
                'unpublishedCmsSections' => 0,
            ];
        }

        return $metrics;
    }

    /** @return array<string, mixed> */
    public static function adminAnalytics(Carbon $from, Carbon $to, ?string $committeeKey = null): array
    {
        $metrics = self::analytics($from, $to, $committeeKey, includeRecentActivity: false);
        $keys = CommitteeRegistry::keys();
        $now = now();
        $pendingRequests = (int) ($metrics['requestStatusDistribution'][CommitteeRequest::STATUS_PENDING] ?? 0);
        $overdueRequests = $metrics['currentOverdueCount'];
        $completedRequests = $metrics['completedCount'];
        $pendingDocuments = (int) ($metrics['documentRequestStatusDistribution'][DocumentRequest::STATUS_PENDING] ?? 0);
        $viewKeys = [
            'documentTotal', 'documentsByCommittee', 'documentsByType', 'uploadsByMonth',
            'requestStatusDistribution', 'requestSourceDistribution', 'requestsByMonth', 'requestWorkloadByCommittee',
            'documentActivityCount', 'awaitingCompletionCount', 'documentRequestStatusDistribution', 'documentRequestsByMonth',
            'averageDocumentRequestDecisionSeconds', 'documentRequestShareCount', 'documentRequestTotal', 'guest',
        ];
        $metrics = array_intersect_key($metrics, array_flip($viewKeys));
        $metrics['requestWorkloadByCommittee'] = collect($metrics['requestWorkloadByCommittee'])
            ->map(fn (array $row): array => array_intersect_key($row, array_flip([
                'label', 'submitted', 'pending', 'overdue', 'assigned', 'awaiting_completion', 'completed',
            ])))
            ->all();
        $metrics['guest'] = array_intersect_key($metrics['guest'], array_flip([
            'total', 'byStatus', 'delivered', 'fulfilled', 'awaitingReceipt', 'trackingAssigned', 'rejected', 'receiptRate',
        ]));

        return array_replace($metrics, [
            'pendingRequests' => $pendingRequests,
            'overdueRequests' => $overdueRequests,
            'completedRequests' => $completedRequests,
            'pendingDocuments' => $pendingDocuments,
            'expiringShares' => DocumentShare::query()
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [$now, $now->copy()->addDays(30)])
                ->whereHas('document', fn (Builder $document) => $document->whereIn('committee_key', $committeeKey ? [$committeeKey] : $keys))
                ->count(),
        ]);
    }

    /**
     * Analytics definitions: request totals use created_at, completion uses completed_at,
     * decision time ends at decided_at, and completion time starts at decided_at.
     * Missing timestamps are excluded from averages; soft-deleted documents remain out
     * of current document totals but their recorded activity can still be counted.
     *
     * @return array<string, mixed>
     */
    public static function analytics(Carbon $from, Carbon $to, ?string $committeeKey = null, bool $includeRecentActivity = true): array
    {
        $keys = CommitteeRegistry::keys();
        $documentQuery = Document::query()->whereIn('committee_key', $keys)->whereBetween('created_at', [$from, $to]);
        $requestQuery = CommitteeRequest::query()->whereIn('committee_key', $keys)->whereBetween('created_at', [$from, $to]);
        $documentRequestQuery = DocumentRequest::query()->whereBetween('created_at', [$from, $to]);
        if ($committeeKey !== null) {
            $documentQuery->where('committee_key', $committeeKey);
            $requestQuery->where('committee_key', $committeeKey);
            $documentRequestQuery->where(function (Builder $query) use ($committeeKey): void {
                $query->where('from_committee_key', $committeeKey)->orWhere('to_committee_key', $committeeKey);
            });
        }

        $decisionSeconds = (clone $requestQuery)->whereNotNull('decided_at')->selectRaw('AVG(TIMESTAMPDIFF(SECOND, created_at, decided_at)) as average_seconds')->value('average_seconds');
        $completionSeconds = (clone $requestQuery)->whereNotNull('decided_at')->whereNotNull('completed_at')->selectRaw('AVG(TIMESTAMPDIFF(SECOND, decided_at, completed_at)) as average_seconds')->value('average_seconds');

        $workloadRows = (clone $requestQuery)
            ->select('committee_key')
            ->selectRaw('COUNT(*) as submitted')
            ->selectRaw("SUM(status = 'pending') as pending")
            ->selectRaw("SUM(status = 'pending' AND due_at IS NOT NULL AND due_at < ?) as overdue", [now()])
            ->selectRaw("SUM(status = 'pending' AND assigned_to IS NOT NULL) as assigned")
            ->selectRaw("SUM(status = 'approved' AND completed_at IS NULL) as awaiting_completion")
            ->selectRaw('SUM(completed_at IS NOT NULL) as completed')
            ->selectRaw('AVG(CASE WHEN decided_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, created_at, decided_at) END) as average_decision_seconds')
            ->selectRaw('AVG(CASE WHEN decided_at IS NOT NULL AND completed_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, decided_at, completed_at) END) as average_completion_seconds')
            ->groupBy('committee_key')
            ->get()
            ->keyBy('committee_key');

        $requestWorkload = [];
        foreach ($keys as $key) {
            $row = $workloadRows->get($key);
            $requestWorkload[$key] = [
                'label' => config('committees.operational.'.$key.'.abbr', strtoupper($key)),
                'submitted' => (int) ($row?->submitted ?? 0),
                'pending' => (int) ($row?->pending ?? 0),
                'overdue' => (int) ($row?->overdue ?? 0),
                'assigned' => (int) ($row?->assigned ?? 0),
                'awaiting_completion' => (int) ($row?->awaiting_completion ?? 0),
                'completed' => (int) ($row?->completed ?? 0),
                'average_decision_seconds' => $row?->average_decision_seconds !== null ? (float) $row->average_decision_seconds : null,
                'average_completion_seconds' => $row?->average_completion_seconds !== null ? (float) $row->average_completion_seconds : null,
                'average_decision_time' => self::formatDuration($row?->average_decision_seconds !== null ? (float) $row->average_decision_seconds : null),
                'average_completion_time' => self::formatDuration($row?->average_completion_seconds !== null ? (float) $row->average_completion_seconds : null),
            ];
        }

        $documentRequestDecisionSeconds = (clone $documentRequestQuery)->whereNotNull('decided_at')->selectRaw('AVG(TIMESTAMPDIFF(SECOND, created_at, decided_at)) as average_seconds')->value('average_seconds');

        $metrics = [
            'documentTotal' => (clone $documentQuery)->count(),
            'documentsByCommittee' => (clone $documentQuery)->select('committee_key')->selectRaw('COUNT(*) as total')->groupBy('committee_key')->pluck('total', 'committee_key'),
            'documentsByType' => (clone $documentQuery)->selectRaw("LOWER(SUBSTRING_INDEX(original_name, '.', -1)) as extension, COUNT(*) as total")->groupBy('extension')->orderByDesc('total')->get(),
            'uploadsByMonth' => (clone $documentQuery)->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as period, COUNT(*) as total")->groupBy('period')->orderBy('period')->get(),
            'requestTotal' => (clone $requestQuery)->count(),
            'requestStatusDistribution' => (clone $requestQuery)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'requestSourceDistribution' => (clone $requestQuery)->select('source')->selectRaw('COUNT(*) as total')->groupBy('source')->pluck('total', 'source'),
            'requestsByCommittee' => (clone $requestQuery)->select('committee_key')->selectRaw('COUNT(*) as total')->groupBy('committee_key')->pluck('total', 'committee_key'),
            'requestsByMonth' => (clone $requestQuery)->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as period, COUNT(*) as total")->groupBy('period')->orderBy('period')->get(),
            'averageDecisionSeconds' => $decisionSeconds !== null ? (float) $decisionSeconds : null,
            'averageCompletionSeconds' => $completionSeconds !== null ? (float) $completionSeconds : null,
            'currentOverdueCount' => (clone $requestQuery)->overdue()->count(),
            'completedCount' => (clone $requestQuery)->whereNotNull('completed_at')->count(),
            'awaitingCompletionCount' => (clone $requestQuery)->where('status', CommitteeRequest::STATUS_APPROVED)->whereNull('completed_at')->count(),
            'shareActivityCount' => DocumentActivity::query()->where('action', DocumentActivity::SHARED)->whereBetween('created_at', [$from, $to])->whereHas('document', fn (Builder $document) => $document->withTrashed()->whereIn('committee_key', $committeeKey ? [$committeeKey] : $keys))->count(),
            'documentActivityCount' => DocumentActivity::query()->whereBetween('created_at', [$from, $to])->whereHas('document', fn (Builder $document) => $document->withTrashed()->whereIn('committee_key', $committeeKey ? [$committeeKey] : $keys))->count(),
            'requestWorkloadByCommittee' => $requestWorkload,
            'documentRequestTotal' => (clone $documentRequestQuery)->count(),
            'documentRequestStatusDistribution' => (clone $documentRequestQuery)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'documentRequestsByMonth' => (clone $documentRequestQuery)->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as period, COUNT(*) as total")->groupBy('period')->orderBy('period')->get(),
            'averageDocumentRequestDecisionSeconds' => $documentRequestDecisionSeconds !== null ? (float) $documentRequestDecisionSeconds : null,
            'documentRequestShareCount' => (clone $documentRequestQuery)->whereHas('shares')->count(),
            'guest' => self::guestAnalytics($from, $to, $committeeKey),
        ];

        if ($includeRecentActivity) {
            $metrics['recentActivity'] = CommitteeRequestActivity::query()
                ->with(['request', 'user'])
                ->whereHas('request', fn (Builder $request) => $request->whereIn('committee_key', $committeeKey ? [$committeeKey] : $keys))
                ->whereBetween('created_at', [$from, $to])
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        }

        return $metrics;
    }

    /**
     * Aggregate guest/CADS queue metrics for the analytics page.
     *
     * Counts only — no requester name, email, reference, or tracking number is
     * exposed — so this is safe to render for every role that can already see
     * the guest queue (the analytics page itself is admin-only). Scoped to the
     * operational committees, or to a single committee when the filter is set.
     *
     * @return array<string, mixed>
     */
    private static function guestAnalytics(Carbon $from, Carbon $to, ?string $committeeKey): array
    {
        $keys = CommitteeRegistry::keys();
        $base = GuestRequest::query()
            ->whereIn('committee_key', $committeeKey ? [$committeeKey] : $keys)
            ->whereBetween('submitted_at', [$from, $to]);

        $delivered = (clone $base)->whereNotNull('delivered_at')->count();
        $fulfilled = (clone $base)->whereNotNull('fulfilled_at')->count();

        return [
            'total' => (clone $base)->count(),
            'byStatus' => (clone $base)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'byCommittee' => (clone $base)->select('committee_key')->selectRaw('COUNT(*) as total')->groupBy('committee_key')->pluck('total', 'committee_key'),
            'delivered' => $delivered,
            'fulfilled' => $fulfilled,
            'awaitingReceipt' => (clone $base)->whereNotNull('delivered_at')->whereNull('fulfilled_at')->count(),
            'trackingAssigned' => (clone $base)->where('committee_key', 'cads')->whereNotNull('tracking_number')->count(),
            'rejected' => (clone $base)->where('status', GuestRequest::REJECTED)->count(),
            'receiptRate' => $delivered > 0 ? round($fulfilled / $delivered * 100, 1) : null,
        ];
    }

    public static function formatDuration(?float $seconds): string
    {
        if ($seconds === null) {
            return 'Not enough data';
        }

        $hours = $seconds / 3600;
        if ($hours < 24) {
            return number_format($hours, 1).' hours';
        }

        return number_format($hours / 24, 1).' days';
    }
}
