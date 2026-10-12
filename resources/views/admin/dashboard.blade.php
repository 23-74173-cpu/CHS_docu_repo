@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<x-page-header title="Admin workspace" subtitle="Keep the public site, committee records, and shared documents moving in one place." />

<div class="stat-grid" aria-label="Workspace totals">
  @unless(auth()->user()->isExecutiveAdmin())
  <a class="stat-tile" href="{{ route('admin.documents') }}"><strong>{{ $documentCount }}</strong><span>Documents managed</span></a>
  <a class="stat-tile" href="{{ route('admin.members') }}"><strong>{{ $memberCount }}</strong><span>Member accounts</span></a>
  <a class="stat-tile" href="{{ route('admin.committees') }}"><strong>{{ $committeeCount }}</strong><span>Committees</span></a>
  @endunless
  <a class="stat-tile" href="{{ route('admin.analytics') }}"><strong>{{ $pendingRequests }}</strong><span>Pending committee requests</span></a>
  <a class="stat-tile" href="{{ route('admin.analytics') }}"><strong>{{ $overdueRequests }}</strong><span>Overdue</span></a>
</div>

@if(auth()->user()->isExecutiveAdmin())
<div class="card">
  <div class="card-header"><div><span class="section-kicker">Your documents</span><h2>Authorized documents</h2><p class="muted">Your uploads and documents shared directly with you.</p></div></div>
  @if($recentUploads->count())
    <ul class="dashboard-queue">
      @foreach($recentUploads as $document)
        <li><div><strong>{{ $document->title }}</strong><span class="muted">{{ $document->original_name }}</span></div><a href="{{ route('admin.documents.download', $document) }}">Download</a></li>
      @endforeach
    </ul>
  @else
    <div class="empty">No documents are currently authorized for your account.</div>
  @endif
</div>
@endif

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Needs attention</span><h2>Pending work</h2><p class="muted">Items that may need an officer's next action.</p></div></div>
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
      <div class="empty" style="margin-top:1rem">No requests are assigned to you.</div>
    @endif
  @elseif($pendingDocumentRequests->count())
    <ul class="dashboard-queue admin-queue">
      @foreach($pendingDocumentRequests as $request)
        <li><div><strong>{{ $request->subject }}</strong><span class="muted">Document request · {{ $request->creator?->name ?? 'Former member' }}</span></div><a class="muted" href="{{ route('admin.requests') }}">Review</a></li>
      @endforeach
    </ul>
  @endif
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Operations</span><h2>Committee workload</h2><p class="muted">Requests and document activity from the last 30 days.</p></div><a class="btn btn-outline" href="{{ route('admin.analytics') }}">Open analytics</a></div>
  <div class="table-scroll"><table>
    <thead><tr><th>Committee</th><th>Pending</th><th>Overdue</th><th>Assigned</th><th>Awaiting completion</th><th>Completed</th></tr></thead>
    <tbody>
      @forelse($committeeWorkload as $row)
        <tr><td><strong>{{ $row['label'] }}</strong></td><td>{{ $row['pending'] }}</td><td>{{ $row['overdue'] }}</td><td>{{ $row['assigned'] }}</td><td>{{ $row['awaiting_completion'] }}</td><td>{{ $row['completed'] }}</td></tr>
      @empty
        <tr><td colspan="6" class="muted">No operational committee activity recorded.</td></tr>
      @endforelse
    </tbody>
  </table></div>
</div>

<div class="dashboard-two-column">
  <div class="card">
    <div class="card-header"><div><span class="section-kicker">Recent activity</span><h2>What changed</h2></div></div>
    @if($recentRequestActivity->count() || $recentDocumentActivity->count())
      <ul class="dashboard-activity">
        @foreach($recentRequestActivity as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->request?->subject ?? 'Committee request' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>@endforeach
        @foreach($recentDocumentActivity as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->document?->title ?? 'Document' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>@endforeach
      </ul>
    @else
      <div class="empty">No recent operational activity.</div>
    @endif
  </div>
  @unless(auth()->user()->isExecutiveAdmin())
  <div class="card">
    <div class="card-header"><div><span class="section-kicker">Expiring access</span><h2>Share links</h2></div></div>
    @if($upcomingShares->count())
      <ul class="dashboard-queue">
        @foreach($upcomingShares as $share)<li><div><strong>{{ $share->document?->title ?? 'Document' }}</strong><span class="muted">{{ $share->committee_key }}</span></div><time>{{ $share->expires_at->diffForHumans() }}</time></li>@endforeach
      </ul>
    @else
      <div class="empty">No share links expire in the next seven days.</div>
    @endif
  </div>
  @endunless
</div>

@unless(auth()->user()->isExecutiveAdmin())
<div class="card">
  <div class="card-header">
    <div><span class="section-kicker">Release desk</span><h2>Publishing</h2><p class="muted">Drafts stay private until you explicitly publish them.</p></div>
    <div class="form-actions" style="margin-top:0">
      <a class="btn btn-quiet" href="{{ route('admin.preview') }}">Preview draft</a>
      <form method="POST" action="{{ route('admin.publish') }}" class="inline-form"
        data-confirm
        data-confirm-title="Publish to the live site?"
        data-confirm-message="All draft changes become visible to everyone on the public site."
        data-confirm-action="Publish"
        data-confirm-variant="default">
        @csrf
        <button class="btn btn-primary" type="submit" {{ $changed === 0 ? 'disabled style=opacity:.5' : '' }}>Publish{{ $changed > 0 ? " ($changed)" : '' }}</button>
      </form>
    </div>
  </div>
  <div class="table-scroll"><table>
    <thead>
      <tr><th>Section</th><th>Status</th><th>Last edit</th><th>Last publish</th><th></th></tr>
    </thead>
    <tbody>
      @foreach($rows as $row)
        <tr>
          <td>{{ $row['label'] }}</td>
          <td>
            @if($row['status'] === 'published')
              <span class="pill pill-published">Published</span>
            @elseif($row['status'] === 'changed')
              <span class="pill pill-changed">Draft changes</span>
            @else
              <span class="pill">Not published yet</span>
            @endif
          </td>
          <td class="muted">{{ $row['updated_by'] ? $row['updated_by'].' · '.$row['updated_at']->diffForHumans() : 'None yet' }}</td>
          <td class="muted">{{ $row['published_by'] ? $row['published_by'].' · '.$row['published_at']->diffForHumans() : 'None yet' }}</td>
          <td>
            @if(in_array($row['key'], ['council', 'leaders', 'footer', 'navigation']))
              <a href="{{ route('admin.content') }}">Edit</a>
            @else
              <a href="{{ route('admin.committees') }}">Edit</a>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>
@endunless

@unless(auth()->user()->isExecutiveAdmin())
<div class="card">
  <div class="card-header"><div><span class="section-kicker">Shortcuts</span><h2>Manage</h2></div></div>
  <div class="form-actions">
    <a class="btn btn-outline" href="{{ route('admin.content') }}">Site content</a>
    <a class="btn btn-outline" href="{{ route('admin.committees') }}">Committees</a>
    <a class="btn btn-outline" href="{{ route('admin.members') }}">Member accounts</a>
  </div>
</div>
@endunless
@endsection
