@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="admin-dashboard admin-redesign ui-stack">
<x-page-header plain title="Admin workspace" subtitle="Keep the public site, committee records, and shared documents moving in one place." />

<x-ui.stat-grid label="Workspace totals">
  @unless(auth()->user()->isExecutiveAdmin())
  <x-ui.stat-card :href="route('admin.documents')" :value="$documentCount" label="Documents managed" icon="file" />
  <x-ui.stat-card :href="route('admin.members')" :value="$memberCount" label="Member accounts" icon="members" />
  <x-ui.stat-card :href="route('admin.committees')" :value="$committeeCount" label="Committees" icon="committees" />
  @endunless
  <x-ui.stat-card :href="route('admin.analytics')" :value="$pendingRequests" label="Pending committee requests" icon="clock" tone="pending" />
  <x-ui.stat-card :href="route('admin.analytics')" :value="$overdueRequests" label="Overdue" icon="alert" tone="danger" />
</x-ui.stat-grid>

@if(auth()->user()->isExecutiveAdmin())
<x-ui.card kicker="Your documents" title="Authorized documents" subtitle="Your uploads and documents shared directly with you." id="authorized-docs">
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

<x-ui.card kicker="Needs attention" title="Pending work" subtitle="Items that may need an officer's next action." id="pending-work">
  <div class="admin-pending-grid">
    @if(auth()->user()->isExecutiveAdmin())
      <x-ui.stat-card :href="route('admin.committee-requests')" :value="$pendingRequests" label="Council-wide pending requests" icon="inbox" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.committee-requests', ['overdue' => 1])" :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" :soft="true" />
      <x-ui.stat-card :href="route('admin.committee-requests')" :value="$assignedRequests->count()" label="Assigned to you" icon="profile" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.analytics')" :value="$operationalCommitteeCount" label="Operational committees" icon="committees" :soft="true" />
    @else
      <x-ui.stat-card :href="route('admin.requests')" :value="$pendingDocumentRequestCount" label="Pending document access" icon="lock" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.committee-requests')" :value="$pendingCommitteeRequestCount" label="Committee requests" icon="inbox" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.committee-requests')" :value="$unassignedCommitteeRequestCount" label="Unassigned requests" icon="user-x" tone="pending" :soft="true" />
      <x-ui.stat-card :href="route('admin.documents')" :value="$upcomingShareCount" label="Shares expiring soon" icon="timer" tone="pending" :soft="true" />
    @endif
  </div>
  @if(auth()->user()->isExecutiveAdmin())
    @if($assignedRequests->count())
      <ul class="dashboard-queue admin-queue">@foreach($assignedRequests as $request)<li><div><strong>{{ $request->subject }}</strong><span class="muted">Assigned to you · {{ $request->updated_at->diffForHumans() }}</span></div><a class="muted" href="{{ route('admin.committee-requests') }}">Open</a></li>@endforeach</ul>
    @else
      <x-ui.empty-state icon="inbox" title="No requests are assigned to you." description="Requests routed to you appear here." />
    @endif
  @elseif($pendingDocumentRequests->count())
    <ul class="dashboard-queue admin-queue">
      @foreach($pendingDocumentRequests as $request)
        <li><div><strong>{{ $request->subject }}</strong><span class="muted">Document request · {{ $request->creator?->name ?? 'Former member' }}</span></div><a class="muted" href="{{ route('admin.requests') }}">Review</a></li>
      @endforeach
    </ul>
  @else
    <x-ui.empty-state icon="inbox" title="No pending document requests." description="New cross-committee access requests will appear here." />
  @endif
</x-ui.card>

<x-ui.table-card kicker="Operations" title="Committee workload" subtitle="Requests and document activity from the last 30 days.">
  <x-slot:actions>
    <a class="btn btn-outline" href="{{ route('admin.analytics') }}">Open analytics</a>
  </x-slot:actions>
  <div class="table-scroll"><table>
    <thead><tr><th>Committee</th><th>Pending</th><th>Overdue</th><th>Assigned</th><th>Awaiting completion</th><th>Completed</th></tr></thead>
    <tbody>
      @forelse($committeeWorkload as $row)
        <tr><td><strong>{{ $row['label'] }}</strong></td><td data-label="Pending" class="{{ (int) $row['pending'] === 0 ? 'muted-zero' : '' }}">{{ $row['pending'] }}</td><td data-label="Overdue" class="{{ (int) $row['overdue'] === 0 ? 'muted-zero' : '' }}">{{ $row['overdue'] }}</td><td data-label="Assigned" class="{{ (int) $row['assigned'] === 0 ? 'muted-zero' : '' }}">{{ $row['assigned'] }}</td><td data-label="Awaiting completion" class="{{ (int) $row['awaiting_completion'] === 0 ? 'muted-zero' : '' }}">{{ $row['awaiting_completion'] }}</td><td data-label="Completed" class="{{ (int) $row['completed'] === 0 ? 'muted-zero' : '' }}">{{ $row['completed'] }}</td></tr>
      @empty
        <tr><td colspan="6"><x-ui.empty-state icon="committees" title="No operational committee activity recorded." variant="table" /></td></tr>
      @endforelse
    </tbody>
  </table></div>
</x-ui.table-card>

<div class="dashboard-two-column">
  <x-ui.card title="Recent activity">
    @if($recentRequestActivity->count() || $recentDocumentActivity->count())
      <ul class="dashboard-activity">
        @foreach($recentRequestActivity as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->request?->subject ?? 'Committee request' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>@endforeach
        @foreach($recentDocumentActivity as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->document?->title ?? 'Document' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>@endforeach
      </ul>
    @else
      <x-ui.empty-state icon="content" title="No recent operational activity." description="Committee and document changes appear here as they happen." />
    @endif
  </x-ui.card>
  @unless(auth()->user()->isExecutiveAdmin())
  <x-ui.card kicker="Expiring access" title="Share links">
    @if($upcomingShares->count())
      <ul class="dashboard-queue">
        @foreach($upcomingShares as $share)<li><div><strong>{{ $share->document?->title ?? 'Document' }}</strong><span class="muted">{{ $share->committee_key }}</span></div><time>{{ $share->expires_at->diffForHumans() }}</time></li>@endforeach
      </ul>
    @else
      <x-ui.empty-state icon="timer" title="No share links expire in the next seven days." description="Share links approaching expiry appear here." />
    @endif
  </x-ui.card>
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
