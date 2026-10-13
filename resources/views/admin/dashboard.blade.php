@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="admin-dashboard admin-redesign ui-stack">
<x-page-header title="Admin workspace" subtitle="Keep the public site, committee records, and shared documents moving in one place." />

<x-ui.stat-grid label="Workspace totals">
  @unless(auth()->user()->isExecutiveAdmin())
  <x-ui.stat :href="route('admin.documents')" :value="$documentCount" label="Documents managed" />
  <x-ui.stat :href="route('admin.members')" :value="$memberCount" label="Member accounts" />
  <x-ui.stat :href="route('admin.committees')" :value="$committeeCount" label="Committees" />
  @endunless
  <x-ui.stat :href="route('admin.analytics')" :value="$pendingRequests" label="Pending committee requests" />
  <x-ui.stat :href="route('admin.analytics')" :value="$overdueRequests" label="Overdue" />
</x-ui.stat-grid>

@if(auth()->user()->isExecutiveAdmin())
<x-ui.card kicker="Your documents" title="Authorized documents" subtitle="Your uploads and documents shared directly with you.">
  @if($recentUploads->count())
    <ul class="dashboard-queue">
      @foreach($recentUploads as $document)
        <li><div><strong>{{ $document->title }}</strong><span class="muted">{{ $document->original_name }}</span></div><a href="{{ route('admin.documents.download', $document) }}">Download</a></li>
      @endforeach
    </ul>
  @else
    <x-ui.empty-state title="No documents are currently authorized for your account." />
  @endif
</x-ui.card>
@endif

<x-ui.card kicker="Needs attention" title="Pending work" subtitle="Items that may need an officer's next action.">
  <div class="admin-pending-grid">
    @if(auth()->user()->isExecutiveAdmin())
      <a class="pending-tile" href="{{ route('admin.committee-requests') }}"><strong>{{ $pendingRequests }}</strong><span>Council-wide pending requests</span></a>
      <a class="pending-tile" href="{{ route('admin.committee-requests', ['overdue' => 1]) }}"><strong>{{ $overdueRequests }}</strong><span>Overdue requests</span></a>
      <a class="pending-tile" href="{{ route('admin.committee-requests') }}"><strong>{{ $assignedRequests->count() }}</strong><span>Assigned to you</span></a>
      <a class="pending-tile" href="{{ route('admin.analytics') }}"><strong>{{ $operationalCommitteeCount }}</strong><span>Operational committees</span></a>
    @else
      <a class="pending-tile" href="{{ route('admin.requests') }}"><strong>{{ $pendingDocumentRequestCount }}</strong><span>Pending document access</span></a>
      <a class="pending-tile" href="{{ route('admin.committee-requests') }}"><strong>{{ $pendingCommitteeRequestCount }}</strong><span>Committee requests</span></a>
      <a class="pending-tile" href="{{ route('admin.committee-requests') }}"><strong>{{ $unassignedCommitteeRequestCount }}</strong><span>Unassigned requests</span></a>
      <a class="pending-tile" href="{{ route('admin.documents') }}"><strong>{{ $upcomingShareCount }}</strong><span>Shares expiring soon</span></a>
    @endif
  </div>
  @if(auth()->user()->isExecutiveAdmin())
    @if($assignedRequests->count())
      <ul class="dashboard-queue admin-queue">@foreach($assignedRequests as $request)<li><div><strong>{{ $request->subject }}</strong><span class="muted">Assigned to you · {{ $request->updated_at->diffForHumans() }}</span></div><a class="muted" href="{{ route('admin.committee-requests') }}">Open</a></li>@endforeach</ul>
    @else
      <x-ui.empty-state title="No requests are assigned to you." />
    @endif
  @elseif($pendingDocumentRequests->count())
    <ul class="dashboard-queue admin-queue">
      @foreach($pendingDocumentRequests as $request)
        <li><div><strong>{{ $request->subject }}</strong><span class="muted">Document request · {{ $request->creator?->name ?? 'Former member' }}</span></div><a class="muted" href="{{ route('admin.requests') }}">Review</a></li>
      @endforeach
    </ul>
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
        <tr><td><strong>{{ $row['label'] }}</strong></td><td data-label="Pending">{{ $row['pending'] }}</td><td data-label="Overdue">{{ $row['overdue'] }}</td><td data-label="Assigned">{{ $row['assigned'] }}</td><td data-label="Awaiting completion">{{ $row['awaiting_completion'] }}</td><td data-label="Completed">{{ $row['completed'] }}</td></tr>
      @empty
        <tr><td colspan="6" class="muted">No operational committee activity recorded.</td></tr>
      @endforelse
    </tbody>
  </table></div>
</x-ui.table-card>

<div class="dashboard-two-column">
  <x-ui.card kicker="Recent activity" title="What changed">
    @if($recentRequestActivity->count() || $recentDocumentActivity->count())
      <ul class="dashboard-activity">
        @foreach($recentRequestActivity as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->request?->subject ?? 'Committee request' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>@endforeach
        @foreach($recentDocumentActivity as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->document?->title ?? 'Document' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>@endforeach
      </ul>
    @else
      <x-ui.empty-state title="No recent operational activity." />
    @endif
  </x-ui.card>
  @unless(auth()->user()->isExecutiveAdmin())
  <x-ui.card kicker="Expiring access" title="Share links">
    @if($upcomingShares->count())
      <ul class="dashboard-queue">
        @foreach($upcomingShares as $share)<li><div><strong>{{ $share->document?->title ?? 'Document' }}</strong><span class="muted">{{ $share->committee_key }}</span></div><time>{{ $share->expires_at->diffForHumans() }}</time></li>@endforeach
      </ul>
    @else
      <x-ui.empty-state title="No share links expire in the next seven days." />
    @endif
  </x-ui.card>
  @endunless
</div>

@unless(auth()->user()->isExecutiveAdmin())
<x-ui.card kicker="Shortcuts" title="Manage">
  <x-ui.toolbar label="Management shortcuts">
    <a class="btn btn-outline" href="{{ route('admin.content') }}">Site content</a>
    <a class="btn btn-outline" href="{{ route('admin.committees') }}">Committees</a>
    <a class="btn btn-outline" href="{{ route('admin.members') }}">Member accounts</a>
  </x-ui.toolbar>
</x-ui.card>
@endunless
 </div>
@endsection
