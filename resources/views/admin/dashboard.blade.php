@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="admin-dashboard admin-redesign ui-stack">
<x-page-header plain title="Admin workspace" subtitle="An overview of your council's work and priorities" />

<details class="explorer-view-menu dashboard-workload-menu dashboard-workload-topbar-filter" data-topbar-control data-workload-menu>
  <summary class="explorer-toolbar-button dashboard-workload-icon-button" aria-label="Workload filters" title="Workload filters" aria-expanded="false" aria-controls="workload-committee-menu">
    <x-icon name="sliders-horizontal" />
  </summary>
  <div class="explorer-menu-popover explorer-view-popover dashboard-workload-popover" id="workload-committee-menu" aria-label="Workload filters">
    <div class="filter-panel-heading"><strong>Dashboard filters</strong><x-ui.icon-button icon="x" label="Close filters" data-workload-close /></div>
    <span class="muted" data-workload-hidden-count aria-label="0 committees hidden">0 committees hidden</span>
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
    <fieldset>
      <legend>Visible committees</legend>
      @foreach($committeeWorkload as $committeeKey => $row)
        <label><input type="checkbox" value="{{ $committeeKey }}" data-workload-filter checked />{{ $row['label'] }}</label>
      @endforeach
    </fieldset>
  </div>
</details>

@unless(auth()->user()->isExecutiveAdmin())
<div class="v26-dashboard-overview">
<span class="section-kicker">Council at a glance</span>
<x-ui.stat-grid label="Workspace totals">
  <x-ui.stat-card :value="$documentCount" label="Documents" icon="documents" tone="blue" description="Current document total, not limited by workload dates." />
  <x-ui.stat-card :value="$memberCount" label="Member accounts" icon="committees" description="Current member account total, not limited by workload dates." />
  <x-ui.stat-card :value="$committeeCount" label="Committees" icon="grid" description="Committee total reported by the dashboard, not limited by workload dates." />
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
      <x-ui.stat-card :href="route('admin.committee-requests')" :value="$assignedRequestCount" label="Assigned to you" icon="profile" tone="pending" description="Current requests assigned to your account. Live count, not limited by workload dates." />
      <x-ui.stat-card :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$pendingCommitteeRequestCount" label="Pending committee requests" icon="inbox" tone="pending" description="Current pending committee requests in your dashboard scope. Live count, not limited by workload dates." />
      <x-ui.stat-card :href="route('admin.committee-requests', ['overdue' => 1])" :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" description="Overdue count reported by the dashboard. Workload date selection may affect this signal." />
    @else
      <x-ui.stat-card :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$unassignedCommitteeRequestCount" label="Unassigned requests" icon="user-x" tone="pending" description="Current pending requests without a reviewer assignment. Not limited by workload dates." />
      <x-ui.stat-card :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$pendingCommitteeRequestCount" label="Pending committee requests" icon="inbox" tone="pending" description="Current pending committee requests. Not limited by workload dates." />
      @can('manageMembers', \App\Models\User::class)
      <x-ui.stat-card :href="route('admin.requests', ['status' => 'pending'])" :value="$pendingDocumentRequestCount" label="Pending document access" icon="lock" tone="pending" description="Current pending document requests and offers. Not limited by workload dates." />
      @endcan
      <x-ui.stat-card :href="route('admin.committee-requests', ['overdue' => 1])" :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" description="Overdue count reported by the dashboard. Workload date selection may affect this signal." />
      @can('manageMembers', \App\Models\User::class)
      <x-ui.stat-card :href="route('admin.documents')" :value="$upcomingShareCount" label="Shares expiring soon" icon="timer" tone="pending" description="Share grants expiring in the next seven days. Not limited by workload dates." />
      @endcan
    @endif
  </x-ui.stat-grid>
  @if(auth()->user()->isExecutiveAdmin())
    @if($assignedRequests->count())
      <ul class="dashboard-queue admin-queue">@foreach($assignedRequests as $request)<li><div><strong>{{ $request->subject }}</strong><span class="muted">Assigned to you · {{ $request->updated_at->diffForHumans() }}</span></div><a class="muted" href="{{ route('admin.committee-requests') }}">Open</a></li>@endforeach</ul>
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
  $inactiveWorkloadRows = $allWorkloadRows->reject($hasOpenWork);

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
<x-ui.card kicker="Operations" title="Committee workload" subtitle="Requests by workflow stage, rather than one undifferentiated bar" info="Requests submitted in the selected period; status counts reflect their current state. Signals overlap and must not be summed. Open requests combines pending and approved-but-incomplete requests, which are disjoint statuses." data-dashboard-workload data-workload-view="bars">
  <x-slot:help><p>Selected period: {{ $dashboardFrom->format('M j, Y') }} through {{ $dashboardTo->format('M j, Y') }}. Use the workload controls to choose visible committees or switch to the data table.</p></x-slot:help>
  <x-slot:actions>
    <div class="dashboard-workload-controls" aria-label="Workload controls">
      <div class="dashboard-workload-view-toggle" role="group" aria-label="Workload view">
        <button type="button" data-workload-view-button="bars" aria-label="Show bars view" title="Bars" aria-pressed="true"><x-icon name="chart" /></button>
        <button type="button" data-workload-view-button="table" aria-label="Show table view" title="Table" aria-pressed="false"><x-icon name="list" /></button>
      </div>
      <button type="button" class="dashboard-workload-icon-button" data-workload-all-toggle aria-label="Show all committees" title="Show all committees" aria-pressed="false"><x-icon name="committees" /></button>
    </div>
  </x-slot:actions>
  <div class="dashboard-workload-summary" role="group" aria-label="Workload summary for the selected period">
    <div><strong>{{ number_format($allWorkloadRows->sum(fn (array $row): int => (int) $row['pending'] + (int) $row['awaiting_completion'])) }}</strong><span>Open requests</span></div>
    <div><strong>{{ number_format($activeWorkloadRows->count()) }}</strong><span>{{ \Illuminate\Support\Str::plural('Active committee', $activeWorkloadRows->count()) }}</span></div>
    <div><strong>{{ number_format($allWorkloadRows->sum('overdue')) }}</strong><span>Overdue</span></div>
  </div>
  <p class="muted dashboard-workload-hidden-note" data-workload-hidden-note aria-live="polite" hidden></p>
  <div class="dashboard-workload-legend" aria-label="Workload states">
    @foreach(['pending', 'assigned', 'awaiting_completion', 'overdue'] as $key)<span><i class="is-{{ $workloadStates[$key][1] }}" aria-hidden="true"></i>{{ $workloadStates[$key][0] }}</span>@endforeach
  </div>
  <p class="muted dashboard-workload-empty" data-workload-no-open @if($activeWorkloadRows->isNotEmpty()) hidden @endif>No open work in this period.</p>
  <p class="muted dashboard-workload-empty" data-workload-no-selected hidden>No committees selected.</p>
  <div class="dashboard-workload-view-panel" data-workload-view-panel="bars" aria-label="Open workload by committee">
    @include('admin._workload-bars', ['rows' => $allWorkloadRows, 'states' => $workloadStates])
  </div>
  <div class="dashboard-workload-view-panel" data-workload-view-panel="table" hidden>
    <div class="table-scroll">
      <table aria-label="Committee workload by status">
        <caption class="visually-hidden">Live committee workload counts. Use the workload controls to choose visible committees.</caption>
        <thead><tr><th scope="col">Committee</th><th scope="col">Pending</th><th scope="col">Overdue</th><th scope="col">Assigned</th><th scope="col">Awaiting completion</th></tr></thead>
        <tbody>
          @foreach($allWorkloadRows as $committeeKey => $row)
            @php
              $hasOpenWork = (int) $row['pending'] + (int) $row['overdue'] + (int) $row['assigned'] + (int) $row['awaiting_completion'] > 0;
            @endphp
            <tr data-workload-entry data-workload-row="{{ $row['label'] }}" data-workload-committee="{{ $committeeKey }}" data-workload-open="{{ $hasOpenWork ? 'true' : 'false' }}" @unless($hasOpenWork) hidden @endunless>
              <th scope="row" data-label="Committee">{{ $row['label'] }}</th>
              <td data-workload-state="pending" data-workload-value="{{ $row['pending'] }}" data-label="Pending" class="{{ (int) $row['pending'] === 0 ? 'muted-zero' : '' }}">{{ $row['pending'] }}</td>
              <td data-workload-state="overdue" data-workload-value="{{ $row['overdue'] }}" data-label="Overdue" class="{{ (int) $row['overdue'] === 0 ? 'muted-zero' : '' }}">{{ $row['overdue'] }}</td>
              <td data-workload-state="assigned" data-workload-value="{{ $row['assigned'] }}" data-label="Assigned" class="{{ (int) $row['assigned'] === 0 ? 'muted-zero' : '' }}">{{ $row['assigned'] }}</td>
              <td data-workload-state="awaiting_completion" data-workload-value="{{ $row['awaiting_completion'] }}" data-label="Awaiting completion" class="{{ (int) $row['awaiting_completion'] === 0 ? 'muted-zero' : '' }}">{{ $row['awaiting_completion'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</x-ui.card>

@php
  $showExpiringShares = !auth()->user()->isExecutiveAdmin()
      && auth()->user()->can('manageMembers', \App\Models\User::class)
      && $upcomingShares->count();
@endphp
<div class="dashboard-two-column{{ $showExpiringShares ? '' : ' is-single' }}">
  <x-ui.card kicker="Audit trail" title="Recent activity">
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
  </x-ui.card>
  @if($showExpiringShares)
    <x-ui.card title="Expiring share links">
      <ul class="dashboard-queue">
        @foreach($upcomingShares as $share)<li><div><strong>{{ $share->document?->title ?? 'Document' }}</strong><span class="muted">{{ $share->committee_key }}</span></div><time>{{ $share->expires_at->diffForHumans() }}</time></li>@endforeach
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
<script src="{{ asset('js/pages/dashboard-workload.js') }}" defer></script>
@endsection
