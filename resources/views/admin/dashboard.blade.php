@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="admin-dashboard admin-redesign ui-stack">
<x-page-header plain title="Admin workspace" subtitle="Keep the public site, committee records, and shared documents moving in one place." />

@unless(auth()->user()->isExecutiveAdmin())
<div class="dashboard-summary-strip" aria-label="Workspace totals">
  <span><strong>{{ number_format($documentCount) }}</strong> documents</span>
  <span><strong>{{ number_format($memberCount) }}</strong> member accounts</span>
  <span><strong>{{ number_format($committeeCount) }}</strong> committees</span>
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

<x-ui.card title="Needs your action" subtitle="Current work that may need your next step." id="pending-work">
  <div class="admin-pending-grid">
    @if(auth()->user()->isExecutiveAdmin())
      <x-ui.stat-card :href="route('admin.committee-requests')" :value="$assignedRequestCount" label="Assigned to you" icon="profile" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$pendingCommitteeRequestCount" label="Pending committee requests" icon="inbox" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.committee-requests', ['overdue' => 1])" :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" :soft="true" />
    @else
      <x-ui.stat-card :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$unassignedCommitteeRequestCount" label="Unassigned requests" icon="user-x" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.committee-requests', ['status' => 'pending'])" :value="$pendingCommitteeRequestCount" label="Pending committee requests" icon="inbox" tone="pending" :soft="true" />
      @can('manageMembers', \App\Models\User::class)
      <x-ui.stat-card :href="route('admin.requests', ['status' => 'pending'])" :value="$pendingDocumentRequestCount" label="Pending document access" icon="lock" tone="pending" :soft="true" />
      @endcan
      <x-ui.stat-card :href="route('admin.committee-requests', ['overdue' => 1])" :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" :soft="true" />
      @can('manageMembers', \App\Models\User::class)
      <x-ui.stat-card :href="route('admin.documents')" :value="$upcomingShareCount" label="Shares expiring soon" icon="timer" tone="pending" :soft="true" />
      @endcan
    @endif
  </div>
  <p class="muted">Live counts, not limited by date.</p>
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
  @elseif(auth()->user()->can('manageMembers', \App\Models\User::class))
    <x-ui.empty-state icon="inbox" title="No pending document requests." description="New cross-committee access requests will appear here." />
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

<x-ui.card title="Committee workload" subtitle="Open workload now. Assigned and overdue counts can also be included in pending.">
  <x-slot:actions><a class="btn btn-outline" href="{{ route('admin.analytics') }}">Open analytics</a></x-slot:actions>
  <p class="muted">Live counts, not limited by date.</p>
  <div class="dashboard-workload-legend" aria-label="Workload states">
    @foreach($workloadStates as [$label, $key])<span><i class="is-{{ $key }}" aria-hidden="true"></i>{{ $label }}</span>@endforeach
  </div>
  @if($activeWorkloadRows->isNotEmpty())
    <div class="dashboard-workload-bars" aria-label="Open workload by committee">
      @include('admin._workload-bars', ['rows' => $activeWorkloadRows, 'states' => $workloadStates])
    </div>
  @else
    <x-ui.empty-state icon="committees" title="No open committee work." description="Active work appears here when a request is pending or awaiting completion." />
  @endif
  @if($inactiveWorkloadRows->isNotEmpty())
    <details class="dashboard-workload-disclosure">
      <summary>Show all committees</summary>
      <div class="dashboard-workload-bars">
        @include('admin._workload-bars', ['rows' => $inactiveWorkloadRows, 'states' => $workloadStates])
      </div>
    </details>
  @endif
  <details class="dashboard-workload-disclosure dashboard-workload-table">
    <summary>View as table</summary>
    <div class="table-scroll">
      <table>
        <thead><tr><th scope="col">Committee</th><th scope="col">Pending</th><th scope="col">Overdue</th><th scope="col">Assigned</th><th scope="col">Awaiting completion</th></tr></thead>
        <tbody>
          @foreach($allWorkloadRows as $row)
            <tr>
              <td data-label="Committee">{{ $row['label'] }}</td>
              <td data-label="Pending" class="{{ (int) $row['pending'] === 0 ? 'muted-zero' : '' }}">{{ $row['pending'] }}</td>
              <td data-label="Overdue" class="{{ (int) $row['overdue'] === 0 ? 'muted-zero' : '' }}">{{ $row['overdue'] }}</td>
              <td data-label="Assigned" class="{{ (int) $row['assigned'] === 0 ? 'muted-zero' : '' }}">{{ $row['assigned'] }}</td>
              <td data-label="Awaiting completion" class="{{ (int) $row['awaiting_completion'] === 0 ? 'muted-zero' : '' }}">{{ $row['awaiting_completion'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </details>
</x-ui.card>

<div class="dashboard-two-column">
  <x-ui.card title="Recent activity">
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
  @unless(auth()->user()->isExecutiveAdmin())
    @can('manageMembers', \App\Models\User::class)
    @if($upcomingShares->count())
      <x-ui.card title="Expiring share links">
        <ul class="dashboard-queue">
          @foreach($upcomingShares as $share)<li><div><strong>{{ $share->document?->title ?? 'Document' }}</strong><span class="muted">{{ $share->committee_key }}</span></div><time>{{ $share->expires_at->diffForHumans() }}</time></li>@endforeach
        </ul>
      </x-ui.card>
    @else
      <p class="dashboard-expiring-empty">No share links expire in the next seven days.</p>
    @endif
    @endcan
  @endunless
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
