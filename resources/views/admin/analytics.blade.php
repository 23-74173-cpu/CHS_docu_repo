@extends('layouts.admin')

@section('title', 'Analytics')

@section('content')
<x-page-header title="Analytics" subtitle="A focused view of committee requests, workload, and document activity." />

<div class="card">
  <form method="GET" class="filter-bar" aria-label="Analytics filters">
    <label>From<input type="date" name="from" value="{{ $from->toDateString() }}"></label>
    <label>To<input type="date" name="to" value="{{ $to->toDateString() }}"></label>
    <label>Committee<select name="committee"><option value="">All operational committees</option>@foreach($committeeOptions as $key => $label)<option value="{{ $key }}" @selected($committeeKey === $key)>{{ $label }}</option>@endforeach</select></label>
    <button class="btn btn-primary" type="submit">Apply filters</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Open work</span><h2>Pending committee requests</h2></div></div>
  <div class="table-scroll"><table><thead><tr><th>Request</th><th>Committee</th><th>Last updated</th></tr></thead><tbody>
    @forelse($pendingCommitteeRequests as $request)
      <tr><td>{{ $request->subject }}</td><td>{{ config('committees.operational.'.$request->committee_key.'.abbr', strtoupper($request->committee_key)) }}</td><td class="muted">{{ $request->updated_at->diffForHumans() }}</td></tr>
    @empty
      <tr><td colspan="3" class="muted">No pending requests match these filters.</td></tr>
    @endforelse
  </tbody></table></div>
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Documents</span><h2>Documents by committee</h2></div></div>
  <div class="table-scroll"><table><thead><tr><th>Committee</th><th>Documents</th></tr></thead><tbody>
    @forelse($documentsByCommittee as $key => $total)
      <tr><td>{{ config('committees.operational.'.$key.'.abbr', strtoupper($key)) }}</td><td>{{ $total }}</td></tr>
    @empty
      <tr><td colspan="2" class="muted">No documents match these filters.</td></tr>
    @endforelse
  </tbody></table></div>
</div>

<div class="stat-grid" aria-label="Filtered analytics totals">
  <div class="stat-tile"><strong>{{ $pendingRequests }}</strong><span>Pending requests</span></div>
  <div class="stat-tile"><strong>{{ $overdueRequests }}</strong><span>Overdue requests</span></div>
  <div class="stat-tile"><strong>{{ $completedRequests }}</strong><span>Completed in range</span></div>
  <div class="stat-tile"><strong>{{ $awaitingCompletionCount }}</strong><span>Approved awaiting completion</span></div>
  <div class="stat-tile"><strong>{{ $pendingDocuments }}</strong><span>Pending document requests</span></div>
  <div class="stat-tile"><strong>{{ \App\Services\DashboardMetrics::formatDuration($averageDecisionSeconds) }}</strong><span>Average decision time</span></div>
  <div class="stat-tile"><strong>{{ \App\Services\DashboardMetrics::formatDuration($averageCompletionSeconds) }}</strong><span>Average completion time</span></div>
</div>

<div class="dashboard-two-column analytics-panels">
  <div class="card">
    <div class="card-header"><div><span class="section-kicker">Trend</span><h2>Requests submitted</h2><p class="muted">Volume by month in the selected period.</p></div></div>
    @php($requestTrendMax = max(1, (int) $requestsByMonth->max('total')))
    @if($requestsByMonth->count())
      <div class="metric-bars" role="img" aria-label="Requests submitted by month">
        @foreach($requestsByMonth as $point)<div class="metric-bar-row"><span>{{ $point->period }}</span><div class="metric-bar-track"><span style="width:{{ ((int) $point->total / $requestTrendMax) * 100 }}%"></span></div><strong>{{ $point->total }}</strong></div>@endforeach
      </div>
    @else
      <div class="empty">No requests were submitted in this period.</div>
    @endif
  </div>
  <div class="card">
    <div class="card-header"><div><span class="section-kicker">Status</span><h2>Request distribution</h2></div></div>
    @if($requestStatusDistribution->count())
      <ul class="metric-list">@foreach($requestStatusDistribution as $status => $total)<li><span>{{ ucfirst($status) }}</span><strong>{{ $total }}</strong></li>@endforeach</ul>
    @else
      <div class="empty">No request status data for this period.</div>
    @endif
  </div>
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">By committee</span><h2>Workload and service levels</h2></div></div>
  <div class="table-scroll"><table>
    <thead><tr><th>Committee</th><th>Submitted</th><th>Pending</th><th>Overdue</th><th>Assigned</th><th>Awaiting completion</th><th>Completed</th><th>Avg. decision</th><th>Avg. completion</th></tr></thead>
    <tbody>
      @forelse($committeeWorkload as $row)
        <tr><td><strong>{{ $row['label'] }}</strong></td><td>{{ $row['submitted'] }}</td><td>{{ $row['pending'] }}</td><td>{{ $row['overdue'] }}</td><td>{{ $row['assigned'] }}</td><td>{{ $row['awaiting_completion'] }}</td><td>{{ $row['completed'] }}</td><td class="muted">{{ $row['average_decision_time'] }}</td><td class="muted">{{ $row['average_completion_time'] }}</td></tr>
      @empty
        <tr><td colspan="9" class="muted">No operational committee activity matches these filters.</td></tr>
      @endforelse
    </tbody>
  </table></div>
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Publishing and access</span><h2>Workspace signals</h2></div></div>
  <div class="table-scroll"><table>
    <thead><tr><th>Signal</th><th>Value</th></tr></thead>
    <tbody>
      <tr><td>Unpublished CMS sections</td><td>{{ $unpublishedCmsSections }}</td></tr>
      <tr><td>Share links expiring within 30 days</td><td>{{ $expiringShares }}</td></tr>
      <tr><td>Document activity in range</td><td>{{ $documentActivityCount }}</td></tr>
    </tbody>
  </table></div>
</div>

<div class="dashboard-two-column analytics-panels">
  <div class="card">
    <div class="card-header"><div><span class="section-kicker">Document trend</span><h2>Monthly uploads</h2></div></div>
    @php($uploadTrendMax = max(1, (int) $uploadsByMonth->max('total')))
    @if($uploadsByMonth->count())
      <div class="metric-bars" role="img" aria-label="Documents uploaded by month">
        @foreach($uploadsByMonth as $point)<div class="metric-bar-row"><span>{{ $point->period }}</span><div class="metric-bar-track"><span style="width:{{ ((int) $point->total / $uploadTrendMax) * 100 }}%"></span></div><strong>{{ $point->total }}</strong></div>@endforeach
      </div>
    @else
      <div class="empty">No documents were uploaded in this period.</div>
    @endif
  </div>
  <div class="card">
    <div class="card-header"><div><span class="section-kicker">Document types</span><h2>File distribution</h2></div></div>
    @if($documentsByType->count())
      <ul class="metric-list">@foreach($documentsByType as $type)<li><span>{{ strtoupper($type->extension ?: 'Unknown') }}</span><strong>{{ $type->total }}</strong></li>@endforeach</ul>
    @else
      <div class="empty">No document type data for this period.</div>
    @endif
  </div>
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Document requests</span><h2>Access-request outcomes</h2><p class="muted">Requests and decisions recorded in the selected period.</p></div></div>
  <div class="metric-summary"><span>{{ $documentRequestTotal }} total requests</span><span>{{ \App\Services\DashboardMetrics::formatDuration($averageDocumentRequestDecisionSeconds) }} average processing time</span><span>{{ $documentRequestShareCount }} resulted in a share</span></div>
  @if($documentRequestStatusDistribution->count())
    <ul class="metric-list metric-list-inline">@foreach($documentRequestStatusDistribution as $status => $total)<li><span>{{ ucfirst($status) }}</span><strong>{{ $total }}</strong></li>@endforeach</ul>
  @else
    <div class="empty">No document access requests match these filters.</div>
  @endif
</div>
@endsection
