@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="admin-dashboard admin-redesign ui-stack">
<x-page-header plain title="Admin workspace" subtitle="An overview of your council's work and priorities">
  <x-slot:titleAside>
    <x-ui.info-popover label="About this dashboard" id="dashboard-workload-help" scroll-discovery>
      @unless(auth()->user()->isExecutiveAdmin())
        <p><strong>Council at a glance:</strong> Documents, member accounts and committees are current totals, not limited by workload dates.</p>
      @endunless
      @if(auth()->user()->isExecutiveAdmin())
        <p><strong>Assigned to you:</strong> Current requests assigned to your account. <strong>Pending committee requests:</strong> Pending requests in your dashboard scope. Both are live counts, not limited by workload dates.</p>
      @else
        <p><strong>Unassigned requests:</strong> Pending requests without a reviewer. <strong>Pending committee requests:</strong> Current pending committee requests. Both are live counts, not limited by workload dates.</p>
        @can('manageMembers', \App\Models\User::class)
          <p><strong>Pending document access:</strong> Pending document requests and offers. <strong>Shares expiring soon:</strong> Grants expiring in the next seven days. These counts are not limited by workload dates.</p>
        @endcan
      @endif
      <p><strong>Overdue requests:</strong> Overdue count reported by the dashboard. Workload date selection may affect this signal.</p>
      <p><strong>Committee workload:</strong> Requests submitted in the selected period are counted by their current workflow stage. Signals overlap and must not be summed. Open requests combines pending and approved-but-incomplete requests.</p>
      <p>Selected period: {{ $dashboardFrom->format('M j, Y') }} through {{ $dashboardTo->format('M j, Y') }}. All committees in your dashboard scope are shown, including those with no open work. Use Dashboard filters to change the period.</p>
      <p><strong>Audit trail:</strong> Operational request and document activity in your existing access scope, six entries per page. This is not the security audit ledger. Workload dates do not filter this feed; use Previous and Next to browse older or newer entries.</p>
    </x-ui.info-popover>
  </x-slot:titleAside>
</x-page-header>

<details class="explorer-view-menu dashboard-workload-menu dashboard-workload-topbar-filter" data-topbar-control data-workload-menu>
  <summary class="explorer-toolbar-button filter-eye" aria-label="Workload filters" title="Workload filters" aria-expanded="false" aria-controls="workload-committee-menu">
    <x-icon name="sliders-horizontal" />
  </summary>
  <div class="explorer-menu-popover explorer-view-popover dashboard-workload-popover" id="workload-committee-menu" aria-label="Workload filters">
    <div class="filter-panel-heading"><strong>Dashboard filters</strong><x-ui.icon-button icon="x" label="Close filters" data-workload-close /></div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="dashboard-workload-range-form" data-workload-range>
      <div class="dashboard-workload-date-range">
        <div class="field"><label for="dashboard-from">From</label><input id="dashboard-from" type="date" name="from" value="{{ $dashboardFrom->toDateString() }}" /></div>
        <div class="field"><label for="dashboard-to">To</label><input id="dashboard-to" type="date" name="to" value="{{ $dashboardTo->toDateString() }}" /></div>
      </div>
      <nav class="dashboard-workload-presets" aria-label="Date range presets">
        <span>Quick range</span>
        <a href="{{ route('admin.dashboard', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}">Last 7 days</a>
        <a href="{{ route('admin.dashboard', ['from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString()]) }}">Last 30 days</a>
        <a href="{{ route('admin.dashboard', ['from' => now()->subDays(89)->toDateString(), 'to' => now()->toDateString()]) }}">Last 90 days</a>
      </nav>
    </form>
  </div>
</details>

@unless(auth()->user()->isExecutiveAdmin())
<div class="v26-dashboard-overview">
<span class="section-kicker">Council at a glance</span>
<x-ui.stat-grid label="Workspace totals">
  <x-ui.stat-card :show-info="false" :value="$documentCount" label="Documents" icon="documents" tone="blue" description="Current document total, not limited by workload dates." />
  <x-ui.stat-card :show-info="false" :value="$memberCount" label="Member accounts" icon="committees" description="Current member account total, not limited by workload dates." />
  <x-ui.stat-card :show-info="false" :value="$committeeCount" label="Committees" icon="grid" description="Committee total reported by the dashboard, not limited by workload dates." />
</x-ui.stat-grid>
</div>
@endunless

@if(auth()->user()->isExecutiveAdmin())
<x-ui.card title="Authorized documents" subtitle="Your uploads and documents shared directly with you." id="authorized-docs">
  @if($recentUploads->count())
    <ul class="dashboard-queue">
      @foreach($recentUploads as $document)
        <li><div><strong>{{ $document->title }}</strong><span class="muted">{{ $document->original_name }}</span></div><a href="{{ route('admin.documents.download', $document) }}">Download</a></li>
      @endforeach
    </ul>
  @else
    <x-ui.empty-state icon="file" title="No documents are currently authorized for your account." description="Your uploads and documents shared directly with you appear here." />
  @endif
</x-ui.card>
@endif

<x-ui.card kicker="Attention" title="Needs your action" subtitle="Prioritized work across requests and access" id="pending-work">
  <x-ui.stat-grid label="Needs your action">
    @if(auth()->user()->isExecutiveAdmin())
      <x-ui.stat-card :show-info="false" :href="route('admin.committee-requests', ['assigned' => 'me'])" :value="$assignedRequestCount" label="Assigned to you" icon="profile" tone="pending" description="Current requests assigned to your account. Live count, not limited by workload dates." />
      <x-ui.stat-card :show-info="false" :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$pendingCommitteeRequestCount" label="Pending committee requests" icon="inbox" tone="pending" description="Current pending committee requests in your dashboard scope. Live count, not limited by workload dates." />
      <x-ui.stat-card :show-info="false" :href="route('admin.committee-requests', ['overdue' => 1])" :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" description="Overdue count reported by the dashboard. Workload date selection may affect this signal." />
    @else
      <x-ui.stat-card :show-info="false" :href="route('admin.committee-requests', ['assigned' => 'none'])" :value="$unassignedCommitteeRequestCount" label="Unassigned requests" icon="user-x" tone="pending" description="Current pending requests without a reviewer assignment. Not limited by workload dates." />
      <x-ui.stat-card :show-info="false" :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$pendingCommitteeRequestCount" label="Pending committee requests" icon="inbox" tone="pending" description="Current pending committee requests. Not limited by workload dates." />
      @can('manageMembers', \App\Models\User::class)
      <x-ui.stat-card :show-info="false" :href="route('admin.requests', ['status' => 'pending'])" :value="$pendingDocumentRequestCount" label="Pending document access" icon="lock" tone="pending" description="Current pending document requests and offers. Not limited by workload dates." />
      @endcan
      <x-ui.stat-card :show-info="false" :href="route('admin.committee-requests', ['overdue' => 1])" :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" description="Overdue count reported by the dashboard. Workload date selection may affect this signal." />
      @can('manageMembers', \App\Models\User::class)
      <x-ui.stat-card :show-info="false" :href="route('admin.documents', ['expiring' => 1])" :value="$upcomingShareCount" label="Shares expiring soon" icon="timer" tone="pending" description="Share grants expiring in the next seven days. Not limited by workload dates." />
      @endcan
    @endif
  </x-ui.stat-grid>
  @if(auth()->user()->isExecutiveAdmin())
    @if($assignedRequests->count())
      <ul class="dashboard-queue admin-queue">@foreach($assignedRequests as $request)<li><div><strong>{{ $request->subject }}</strong><span class="muted">Assigned to you · {{ $request->updated_at->diffForHumans() }}</span></div><a class="muted" href="{{ route('admin.committee-requests', ['assigned' => 'me']) }}">Open</a></li>@endforeach</ul>
    @else
      <x-ui.empty-state icon="inbox" title="No requests are assigned to you." description="Requests routed to you appear here." />
    @endif
  @elseif(auth()->user()->can('manageMembers', \App\Models\User::class) && $pendingDocumentRequests->count())
    <ul class="dashboard-queue admin-queue">
      @foreach($pendingDocumentRequests as $request)
        <li><div><strong>{{ $request->subject }}</strong><span class="muted">Document request · {{ $request->creator?->name ?? 'Former member' }}</span></div><a class="muted" href="{{ route('admin.requests', ['status' => 'pending']) }}">Review</a></li>
      @endforeach
    </ul>
  @endif
</x-ui.card>

@php
  $workloadStates = [
      'pending' => ['Pending', 'pending'],
      'overdue' => ['Overdue', 'overdue'],
      'assigned' => ['Assigned', 'assigned'],
      'awaiting_completion' => ['Awaiting completion', 'awaiting_completion'],
  ];
  $allWorkloadRows = collect($committeeWorkload);
  $hasOpenWork = fn (array $row): bool => collect(array_keys($workloadStates))->sum(fn (string $key): int => (int) ($row[$key] ?? 0)) > 0;
  $activeWorkloadRows = $allWorkloadRows->filter($hasOpenWork);

  $activityVerbs = [
      'submitted' => 'submitted',
      'status_changed' => 'updated the status of',
      'remarks_updated' => 'updated remarks on',
      'assigned' => 'assigned',
      'deadline_updated' => 'updated the deadline for',
      'comment_added' => 'commented on',
      'clarification_requested' => 'requested clarification on',
      'review_started' => 'started review of',
      'review_completed' => 'completed review of',
      'approval_assigned' => 'assigned approval for',
      'approval_reassigned' => 'reassigned approval for',
      'approval_override' => 'recorded an emergency decision on',
      'completed' => 'completed',
      'uploaded' => 'uploaded',
      'revision_uploaded' => 'uploaded a revision of',
      'shared' => 'shared',
      'unshared' => 'removed sharing for',
      'approved' => 'approved',
      'declined' => 'declined',
      'deleted' => 'deleted',
      'restored' => 'restored',
      'archived' => 'archived',
      'moved' => 'moved',
  ];
  $activityItems = $recentRequestActivity->map(fn ($activity) => [
      'actor' => $activity->user?->name ?? 'Former member',
      'action' => $activity->action,
      'verb' => $activityVerbs[$activity->action] ?? 'updated',
      'item' => $activity->request?->subject ?? 'a committee request',
      'created_at' => $activity->created_at,
      'kind' => in_array($activity->action, ['status_changed', 'approved', 'declined', 'completed', 'review_completed', 'approval_override'], true) ? 'decision' : 'request',
  ])->concat($recentDocumentActivity->map(fn ($activity) => [
      'actor' => $activity->user?->name ?? 'Former member',
      'action' => $activity->action,
      'verb' => $activityVerbs[$activity->action] ?? 'updated',
      'item' => $activity->document?->title ?? 'a document',
      'created_at' => $activity->created_at,
      'kind' => in_array($activity->action, ['uploaded', 'revision_uploaded'], true) ? 'upload' : (in_array($activity->action, ['shared', 'unshared'], true) ? 'access' : 'document'),
  ]))->sortByDesc('created_at')->values();
  $manilaToday = now()->timezone('Asia/Manila')->startOfDay();
  $manilaYesterday = $manilaToday->copy()->subDay();
  $manilaWeekStart = $manilaToday->copy()->startOfWeek();
  $activityGroups = $activityItems->groupBy(function (array $item) use ($manilaToday, $manilaYesterday, $manilaWeekStart): string {
      $date = $item['created_at']->copy()->timezone('Asia/Manila');
      if ($date->isSameDay($manilaToday)) return 'Today';
      if ($date->isSameDay($manilaYesterday)) return 'Yesterday';
      if ($date->greaterThanOrEqualTo($manilaWeekStart)) return 'This week';
      return 'Earlier';
  });
@endphp

<div class="v26-dashboard-columns">
<x-ui.card kicker="Operations" title="Committee workload" data-dashboard-workload data-workload-view="bars">
  <div class="dashboard-workload-summary" role="group" aria-label="Workload summary for the selected period">
    <div><strong>{{ number_format($allWorkloadRows->sum(fn (array $row): int => (int) $row['pending'] + (int) $row['awaiting_completion'])) }}</strong><span>Open requests</span></div>
    <div><strong>{{ number_format($activeWorkloadRows->count()) }}</strong><span>{{ \Illuminate\Support\Str::plural('Active committee', $activeWorkloadRows->count()) }}</span></div>
    <div><strong>{{ number_format($allWorkloadRows->sum('overdue')) }}</strong><span>Overdue</span></div>
  </div>
  <div class="dashboard-workload-legend" aria-label="Workload states">
    @foreach(['pending', 'assigned', 'awaiting_completion', 'overdue'] as $key)<span><i class="is-{{ $workloadStates[$key][1] }}" aria-hidden="true"></i>{{ $workloadStates[$key][0] }}</span>@endforeach
  </div>
  <p class="muted dashboard-workload-empty" data-workload-no-open @if($activeWorkloadRows->isNotEmpty()) hidden @endif>No open work in this period.</p>
  <div class="dashboard-workload-view-panel" data-workload-view-panel="bars" aria-label="Open workload by committee">
    @include('admin._workload-bars', ['rows' => $allWorkloadRows, 'states' => $workloadStates])
  </div>
</x-ui.card>

@php
  $showExpiringShares = !auth()->user()->isExecutiveAdmin()
      && auth()->user()->can('manageMembers', \App\Models\User::class)
      && $upcomingShares->count();
@endphp
<div class="dashboard-two-column{{ $showExpiringShares ? '' : ' is-single' }}">
  <x-ui.card kicker="Audit trail" title="Recent activity" id="dashboard-audit-trail">
    @if($activityItems->isNotEmpty())
      <div class="dashboard-activity-groups">
        @foreach(['Today', 'Yesterday', 'This week', 'Earlier'] as $groupLabel)
          @if($activityGroups->has($groupLabel))
            <section class="dashboard-activity-group" aria-label="{{ $groupLabel }}">
              <h3>{{ $groupLabel }}</h3>
              <ul class="dashboard-activity">
                @foreach($activityGroups[$groupLabel] as $item)
                  <li>
                    <span class="dashboard-activity-dot is-{{ $item['kind'] }}" aria-hidden="true"></span>
                    <p><strong>{{ $item['actor'] }}</strong> {{ $item['verb'] }} <span>{{ $item['item'] }}</span></p>
                    <time datetime="{{ $item['created_at']->toIso8601String() }}">{{ $item['created_at']->copy()->timezone('Asia/Manila')->format('g:i A') }} PHT</time>
                  </li>
                @endforeach
              </ul>
            </section>
          @endif
        @endforeach
      </div>
    @else
      <x-ui.empty-state icon="content" title="No recent operational activity." description="Committee and document changes appear here as they happen." />
    @endif
    <div class="dashboard-activity-pagination">{{ $activityPagination->links() }}</div>
  </x-ui.card>
  @if($showExpiringShares)
    <x-ui.card title="Expiring share links" class="dashboard-expiring-shares">
      <ul class="dashboard-queue">
        @foreach($upcomingShares as $share)
          @php
            $shareTitle = $share->document?->title;
            $shareUrl = route('admin.documents', array_filter(['expiring' => 1, 'q' => $shareTitle]));
          @endphp
          <li><div><a href="{{ $shareUrl }}"><strong>{{ $shareTitle ?? 'Document' }}</strong></a><span class="muted">{{ $share->committee_key }}</span></div><time>{{ $share->expires_at->diffForHumans() }}</time></li>
        @endforeach
      </ul>
    </x-ui.card>
  @endif
</div>
</div>

@push('quick-actions')
  <a class="qa-item" href="{{ route('admin.analytics') }}"><x-icon name="chart" /><span>Open analytics</span></a>
  @if(isset($assignedRequests))
    <button type="button" class="qa-item" data-qa-scroll="#pending-work"><x-icon name="profile" /><span>Open assigned items</span></button>
  @else
    <button type="button" class="qa-item" data-qa-scroll="#pending-work"><x-icon name="inbox" /><span>Go to Pending work</span></button>
  @endif
  @can('manageMembers', \App\Models\User::class)
    <a class="qa-item" href="{{ route('admin.requests') }}"><x-icon name="inbox" /><span>Open requests</span></a>
  @endcan
  @if(isset($recentUploads))
    <button type="button" class="qa-item" data-qa-scroll="#authorized-docs"><x-icon name="documents" /><span>Open my documents</span></button>
  @endif
@endpush
  </div>
@endsection
