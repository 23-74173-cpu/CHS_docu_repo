@extends('layouts.admin')

@section('title', 'Analytics')

@section('content')
<div class="admin-analytics admin-redesign ui-stack">
<x-page-header plain title="Analytics" subtitle="A focused view of committee requests, workload, and document activity." />

<x-ui.filter-card label="Filters" label-id="analyticsFiltersLabel" data-topbar-control>
  <form method="GET" class="filter-grid" role="search" aria-labelledby="analyticsFiltersLabel">
    <div class="field">
      <label for="analytics-from">From</label>
      <input id="analytics-from" type="date" name="from" value="{{ $from->toDateString() }}">
    </div>
    <div class="field">
      <label for="analytics-to">To</label>
      <input id="analytics-to" type="date" name="to" value="{{ $to->toDateString() }}">
    </div>
    <div class="field">
      <label for="analytics-committee">Committee</label>
      <select id="analytics-committee" name="committee"><option value="">All committees</option>@foreach($committeeOptions as $key => $label)<option value="{{ $key }}" @selected($committeeKey === $key)>{{ $label }}</option>@endforeach</select>
    </div>
    <div class="filter-actions">
      <a class="btn btn-quiet" href="{{ route('admin.analytics') }}">Reset</a>
      <button class="btn btn-primary" type="submit">Apply filters</button>
    </div>
  </form>
</x-ui.filter-card>

<x-ui.card kicker="Key metrics" title="Performance at a glance" subtitle="Filtered totals for the selected period.">
  <x-ui.stat-grid label="Filtered analytics totals">
    <x-ui.stat-card :value="$pendingRequests" label="Pending requests" icon="clock" tone="pending" />
    <x-ui.stat-card :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" />
    <x-ui.stat-card :value="$completedRequests" label="Completed in range" icon="check-circle" />
    <x-ui.stat-card :value="$awaitingCompletionCount" label="Approved awaiting completion" icon="timer" tone="pending" />
    <x-ui.stat-card :value="$pendingDocuments" label="Pending document requests" icon="lock" tone="pending" />
  </x-ui.stat-grid>
</x-ui.card>

<div class="analytics-overview-grid">
<x-ui.table-card kicker="Open work" title="Pending committee requests">
  <div class="table-scroll"><table><thead><tr><th>Request</th><th>Committee</th><th>Last updated</th></tr></thead><tbody>
    @forelse($pendingCommitteeRequests as $request)
      <tr><td>{{ $request->subject }}</td><td>{{ config('committees.operational.'.$request->committee_key.'.abbr', strtoupper($request->committee_key)) }}</td><td class="muted">{{ $request->updated_at->diffForHumans() }}</td></tr>
    @empty
      <tr><td colspan="3"><x-ui.empty-state icon="inbox" title="No pending requests match these filters." variant="table" /></td></tr>
    @endforelse
  </tbody></table></div>
</x-ui.table-card>

<x-ui.table-card title="Documents by committee">
  <div class="table-scroll"><table><thead><tr><th>Committee</th><th>Documents</th></tr></thead><tbody>
    @forelse($documentsByCommittee as $key => $total)
      <tr><td>{{ config('committees.operational.'.$key.'.abbr', strtoupper($key)) }}</td><td class="{{ (int) $total === 0 ? 'muted-zero' : '' }}">{{ $total }}</td></tr>
    @empty
      <tr><td colspan="2"><x-ui.empty-state icon="documents" title="No documents match these filters." variant="table" /></td></tr>
    @endforelse
  </tbody></table></div>
</x-ui.table-card>
</div>

<div class="dashboard-two-column analytics-panels">
  <x-ui.card kicker="Trend" title="Requests submitted" subtitle="Volume by month in the selected period.">
    @php($requestTrendMax = max(1, (int) $requestsByMonth->max('total')))
    @if($requestsByMonth->count())
      <div class="metric-bars" role="img" aria-label="Requests submitted by month">
        @foreach($requestsByMonth as $point)<div class="metric-bar-row"><span>{{ $point->period }}</span><div class="metric-bar-track"><span style="width:{{ ((int) $point->total / $requestTrendMax) * 100 }}%"></span></div><strong>{{ $point->total }}</strong></div>@endforeach
      </div>
    @else
      <x-ui.empty-state icon="chart" title="No requests were submitted in this period." description="Adjust the date range or committee filter to widen the view." />
    @endif
  </x-ui.card>
  <x-ui.card kicker="Status" title="Request distribution">
    @if($requestStatusDistribution->count())
      <ul class="metric-list">@foreach($requestStatusDistribution as $status => $total)<li><span>{{ ucfirst($status) }}</span><strong>{{ $total }}</strong></li>@endforeach</ul>
      <div class="metric-summary"><span>{{ $requestSourceDistribution[\App\Models\CommitteeRequest::SOURCE_INTERNAL] ?? 0 }} internal submissions</span><span>{{ $requestSourceDistribution[\App\Models\CommitteeRequest::SOURCE_IMPORTED] ?? 0 }} imported submissions</span></div>
    @else
      <x-ui.empty-state icon="content" title="No request status data for this period." description="Status totals appear once requests are submitted in range." />
    @endif
  </x-ui.card>
</div>

<x-ui.table-card kicker="By committee" title="Workload and service levels">
  <div class="table-scroll"><table>
    <thead><tr><th>Committee</th><th>Submitted</th><th>Pending</th><th>Overdue</th><th>Assigned</th><th>Awaiting completion</th><th>Completed</th></tr></thead>
    <tbody>
      @forelse($committeeWorkload as $row)
        <tr><td><strong>{{ $row['label'] }}</strong></td><td data-label="Submitted" class="{{ (int) $row['submitted'] === 0 ? 'muted-zero' : '' }}">{{ $row['submitted'] }}</td><td data-label="Pending" class="{{ (int) $row['pending'] === 0 ? 'muted-zero' : '' }}">{{ $row['pending'] }}</td><td data-label="Overdue" class="{{ (int) $row['overdue'] === 0 ? 'muted-zero' : '' }}">{{ $row['overdue'] }}</td><td data-label="Assigned" class="{{ (int) $row['assigned'] === 0 ? 'muted-zero' : '' }}">{{ $row['assigned'] }}</td><td data-label="Awaiting completion" class="{{ (int) $row['awaiting_completion'] === 0 ? 'muted-zero' : '' }}">{{ $row['awaiting_completion'] }}</td><td data-label="Completed" class="{{ (int) $row['completed'] === 0 ? 'muted-zero' : '' }}">{{ $row['completed'] }}</td></tr>
      @empty
        <tr><td colspan="7"><x-ui.empty-state icon="committees" title="No operational committee activity matches these filters." variant="table" /></td></tr>
      @endforelse
    </tbody>
  </table></div>
</x-ui.table-card>

<x-ui.table-card title="Guest and CADS requests" subtitle="Google Forms / Guest and CADS tracking requests submitted in the selected period. Counts only — no requester identity.">
  <x-ui.stat-grid label="Guest and CADS queue totals">
    <x-ui.stat-card :value="$guest['total']" label="Guest requests" icon="inbox" />
    <x-ui.stat-card :value="$guest['delivered']" label="Receipts sent" icon="timer" />
    <x-ui.stat-card :value="$guest['fulfilled']" label="Confirmed fulfilled" icon="check-circle" />
    <x-ui.stat-card :value="$guest['awaitingReceipt']" label="Awaiting receipt" icon="clock" tone="pending" />
    <x-ui.stat-card :value="$guest['trackingAssigned']" label="CADS tracking assigned" icon="lock" />
  </x-ui.stat-grid>
  <div class="metric-summary">
    <span>{{ $guest['receiptRate'] === null ? 'No receipts sent in range' : $guest['receiptRate'].'% receipt confirmation rate' }}</span>
    <span>{{ $guest['rejected'] }} rejected</span>
  </div>
  <div class="table-scroll"><table>
    <thead><tr><th>Status</th><th>Requests</th></tr></thead>
    <tbody>
      @forelse($guest['byStatus'] as $status => $total)
        <tr><td>{{ ucfirst(str_replace('_', ' ', $status)) }}</td><td class="{{ (int) $total === 0 ? 'muted-zero' : '' }}">{{ $total }}</td></tr>
      @empty
        <tr><td colspan="2"><x-ui.empty-state icon="inbox" title="No guest requests match these filters." variant="table" /></td></tr>
      @endforelse
    </tbody>
  </table></div>
</x-ui.table-card>

<x-ui.table-card kicker="Publishing and access" title="Workspace signals">
  <div class="table-scroll"><table>
    <thead><tr><th>Signal</th><th>Value</th></tr></thead>
    <tbody>
      <tr><td>Unpublished CMS sections</td><td class="{{ (int) $unpublishedCmsSections === 0 ? 'muted-zero' : '' }}">{{ $unpublishedCmsSections }}</td></tr>
      <tr><td>Share links expiring within 30 days</td><td class="{{ (int) $expiringShares === 0 ? 'muted-zero' : '' }}">{{ $expiringShares }}</td></tr>
      <tr><td>Document activity in range</td><td class="{{ (int) $documentActivityCount === 0 ? 'muted-zero' : '' }}">{{ $documentActivityCount }}</td></tr>
    </tbody>
  </table></div>
</x-ui.table-card>

<div class="dashboard-two-column analytics-panels">
  <x-ui.card title="Monthly uploads">
    @php($uploadTrendMax = max(1, (int) $uploadsByMonth->max('total')))
    @if($uploadsByMonth->count())
      <div class="metric-bars" role="img" aria-label="Documents uploaded by month">
        @foreach($uploadsByMonth as $point)<div class="metric-bar-row"><span>{{ $point->period }}</span><div class="metric-bar-track"><span style="width:{{ ((int) $point->total / $uploadTrendMax) * 100 }}%"></span></div><strong>{{ $point->total }}</strong></div>@endforeach
      </div>
    @else
      <x-ui.empty-state icon="upload" title="No documents were uploaded in this period." description="Adjust the date range to see upload volume." />
    @endif
  </x-ui.card>
  <x-ui.card title="File distribution">
    @if($documentsByType->count())
      <ul class="metric-list">@foreach($documentsByType as $type)<li><span>{{ strtoupper($type->extension ?: 'Unknown') }}</span><strong>{{ $type->total }}</strong></li>@endforeach</ul>
    @else
      <x-ui.empty-state icon="documents" title="No document type data for this period." description="File type totals appear once documents are uploaded in range." />
    @endif
  </x-ui.card>
</div>

<x-ui.card title="Access-request outcomes" subtitle="Requests and decisions recorded in the selected period.">
  <div class="metric-summary"><span>{{ $documentRequestTotal }} total requests</span><span>{{ \App\Services\DashboardMetrics::formatDuration($averageDocumentRequestDecisionSeconds) }} average processing time</span><span>{{ $documentRequestShareCount }} resulted in a share</span></div>
  @if($documentRequestStatusDistribution->count())
    <ul class="metric-list metric-list-inline">@foreach($documentRequestStatusDistribution as $status => $total)<li><span>{{ ucfirst($status) }}</span><strong>{{ $total }}</strong></li>@endforeach</ul>
  @else
    <x-ui.empty-state icon="lock" title="No document access requests match these filters." description="Adjust the date range or committee filter to widen the view." />
  @endif
</x-ui.card>
@push('quick-actions')
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Toggle filters</span></button>
  <a class="qa-item" href="{{ route('admin.analytics') }}"><x-icon name="x" /><span>Reset filters</span></a>
@endpush
 </div>
@endsection
