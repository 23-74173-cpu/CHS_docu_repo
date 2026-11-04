@extends('layouts.admin')

@section('title', 'Analytics')

@section('content')
@php
  $analyticsTabs = ['overview', 'requests', 'documents', 'guest-cads', 'access'];
  $requestedAnalyticsTab = request()->query('tab');
  $analyticsTab = is_string($requestedAnalyticsTab) && in_array($requestedAnalyticsTab, $analyticsTabs, true)
      ? $requestedAnalyticsTab
      : 'overview';
  $today = now()->startOfDay();
  $periodPresetUrl = fn (int $days): string => route('admin.analytics', array_filter([
      'from' => $today->copy()->subDays($days - 1)->toDateString(),
      'to' => $today->toDateString(),
      'committee' => $committeeKey,
      'tab' => $analyticsTab,
  ], fn ($value): bool => $value !== null));
  $selectedCommittee = $committeeKey ? ($committeeOptions[$committeeKey] ?? strtoupper($committeeKey)) : 'All committees';
  $requestTrendItems = collect($requestsByMonth)->map(fn ($point): array => ['label' => $point->period, 'value' => (int) $point->total])->all();
  $requestStatusItems = collect($requestStatusDistribution)->map(function ($total, $status): array {
      $class = match ($status) {
          'approved' => 'success',
          'declined', 'rejected' => 'danger',
          'cancelled', 'canceled' => 'neutral',
          default => 'pending',
      };
      return ['label' => ucfirst(str_replace('_', ' ', $status)), 'value' => (int) $total, 'class' => $class];
  })->values()->all();
  $requestWorkloadRows = collect($requestWorkloadByCommittee)->map(fn (array $row): array => [
      'label' => $row['label'],
      'segments' => [
          ['label' => 'Submitted', 'value' => (int) ($row['submitted'] ?? 0), 'class' => 'info'],
          ['label' => 'Pending', 'value' => (int) ($row['pending'] ?? 0), 'class' => 'pending'],
          ['label' => 'Overdue (current status)', 'value' => (int) ($row['overdue'] ?? 0), 'class' => 'danger'],
          ['label' => 'Assigned (current status)', 'value' => (int) ($row['assigned'] ?? 0), 'class' => 'info'],
          ['label' => 'Awaiting completion (current status)', 'value' => (int) ($row['awaiting_completion'] ?? 0), 'class' => 'success'],
          ['label' => 'Completed (requests created in this period)', 'value' => (int) ($row['completed'] ?? 0), 'class' => 'neutral'],
      ],
  ])->values()->all();
  $documentCommitteeItems = collect($documentsByCommittee)->map(fn ($total, $key): array => [
      'label' => config('committees.operational.'.$key.'.abbr', strtoupper($key)),
      'value' => (int) $total,
  ])->values()->all();
  $documentTypeItems = collect($documentsByType)->map(fn ($type): array => [
      'label' => strtoupper($type->extension ?: 'Unknown'),
      'value' => (int) $type->total,
      'percent' => $documentTotal > 0 ? ((int) $type->total / $documentTotal) * 100 : 0,
  ])->values()->all();
  $uploadItems = collect($uploadsByMonth)->map(fn ($point): array => ['label' => $point->period, 'value' => (int) $point->total])->all();
  $documentRequestMonthItems = collect($documentRequestsByMonth)->map(fn ($point): array => ['label' => $point->period, 'value' => (int) $point->total])->all();
  $guestStatusOrder = [
      \App\Models\GuestRequest::PENDING_REVIEW,
      \App\Models\GuestRequest::CORRECTIONS_REQUESTED,
      \App\Models\GuestRequest::PENDING_APPROVAL,
      \App\Models\GuestRequest::APPROVED,
      \App\Models\GuestRequest::REJECTED,
  ];
  $guestStatusItems = collect($guest['byStatus'])->sortBy(function ($total, $status) use ($guestStatusOrder): int {
      $position = array_search($status, $guestStatusOrder, true);
      return $position === false ? count($guestStatusOrder) : $position;
  })->map(function ($total, $status): array {
      $class = match ($status) {
          \App\Models\GuestRequest::APPROVED => 'success',
          \App\Models\GuestRequest::REJECTED => 'danger',
          default => 'pending',
      };
      return ['label' => ucfirst(str_replace('_', ' ', $status)), 'value' => (int) $total, 'class' => $class];
  })->values()->all();
  $documentRequestStatusItems = collect($documentRequestStatusDistribution)->map(function ($total, $status): array {
      $class = match ($status) {
          'approved' => 'success',
          'declined', 'rejected' => 'danger',
          'cancelled', 'canceled' => 'neutral',
          default => 'pending',
      };
      return ['label' => ucfirst(str_replace('_', ' ', $status)), 'value' => (int) $total, 'class' => $class];
  })->values()->all();
@endphp
<div class="admin-analytics admin-redesign ui-stack">
<x-page-header plain title="Analytics" subtitle="A focused view of committee requests, workload, and document activity." />
<div class="analytics-period-row">
  <p class="analytics-period">Selected period: <strong>{{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}</strong> · {{ $selectedCommittee }}</p>
  @if((int) $documentActivityCount > 0)
    <span class="analytics-alert-chip is-info"><x-icon name="documents" />{{ $documentActivityCount }} document activities in range</span>
  @endif
</div>

<x-ui.filter-card label="Analytics filters" label-id="analyticsFiltersLabel" class="analytics-topbar-filter" id="analytics-filters" data-topbar-control>
  <form method="GET" action="{{ route('admin.analytics') }}" class="filter-grid analytics-filter-form" role="search">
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
    <input type="hidden" name="tab" value="{{ $analyticsTab }}" />
  </form>
  <nav class="analytics-period-presets" aria-label="Date range presets">
    <span>Quick range</span>
    <a href="{{ $periodPresetUrl(7) }}">Last 7 days</a>
    <a href="{{ $periodPresetUrl(30) }}">Last 30 days</a>
      <a href="{{ $periodPresetUrl(90) }}">Last 90 days</a>
    </nav>
</x-ui.filter-card>

@if((int) $expiringShares > 0)
  <div class="analytics-alert-chips" role="group" aria-label="Workspace signals">
    <span class="analytics-alert-chip is-pending"><x-icon name="timer" />{{ $expiringShares }} Shares expiring in the next 30 days (not affected by the selected dates)</span>
  </div>
@endif

<x-ui.connected label="Analytics sections">
  <x-ui.tabs label="Analytics sections" role="tablist" data-editor-tabs aria-controls="analytics-panels">
    <x-ui.tab :active="$analyticsTab === 'overview'" id="analytics-tab-overview" role="tab" data-editor-tab="overview" aria-controls="analytics-panel-overview">Overview</x-ui.tab>
    <x-ui.tab :active="$analyticsTab === 'requests'" id="analytics-tab-requests" role="tab" data-editor-tab="requests" aria-controls="analytics-panel-requests">Requests</x-ui.tab>
    <x-ui.tab :active="$analyticsTab === 'documents'" id="analytics-tab-documents" role="tab" data-editor-tab="documents" aria-controls="analytics-panel-documents">Documents</x-ui.tab>
    <x-ui.tab :active="$analyticsTab === 'guest-cads'" id="analytics-tab-guest-cads" role="tab" data-editor-tab="guest-cads" aria-controls="analytics-panel-guest-cads">Guest &amp; CADS</x-ui.tab>
    <x-ui.tab :active="$analyticsTab === 'access'" id="analytics-tab-access" role="tab" data-editor-tab="access" aria-controls="analytics-panel-access">Access</x-ui.tab>
  </x-ui.tabs>
  <x-ui.tab-panels id="analytics-panels">
    <x-ui.tab-panel id="analytics-panel-overview" data-editor-panel="overview" aria-labelledby="analytics-tab-overview" :aria-hidden="$analyticsTab === 'overview' ? 'false' : 'true'" :hidden="$analyticsTab !== 'overview'">
      <x-ui.card kicker="Selected period" title="Performance at a glance" info="Counts cover requests created in the selected period, using their current status. Completed counts use recorded completion, not approval alone.">
        <x-ui.stat-grid label="Selected-period totals">
          <x-ui.stat-card :value="$pendingRequests" label="Pending requests" icon="clock" tone="pending" description="Committee requests created in the selected period whose current status is pending." />
          <x-ui.stat-card :value="$overdueRequests" label="Overdue requests" icon="alert" tone="danger" description="Committee requests created in the selected period that are currently overdue." />
          <x-ui.stat-card :value="$completedRequests" label="Completed requests" icon="check-circle" description="Requests created in the selected period with a recorded completion. Their completion date may be outside that period." />
          <x-ui.stat-card :value="$awaitingCompletionCount" label="Awaiting completion" icon="timer" tone="pending" description="Requests created in the selected period that are approved but have no completion recorded." />
          <x-ui.stat-card :value="$pendingDocuments" label="Pending document requests" icon="lock" tone="pending" description="Document requests created in the selected period whose current status is pending." />
        </x-ui.stat-grid>
      </x-ui.card>
      <div class="analytics-chart-grid">
        <x-ui.card title="Requests submitted by month" info="Committee requests grouped by creation month within the selected period and committee filter. The table contains the same counts.">
          <x-ui.metric-chart type="columns" label="Requests submitted by month" :items="$requestTrendItems" empty-title="No requests were submitted in this period." />
        </x-ui.card>
        <x-ui.card title="Monthly uploads" info="Documents created in each month of the selected period, within the selected committee scope. The table contains the same counts.">
          <x-ui.metric-chart type="columns" label="Documents uploaded by month" :items="$uploadItems" empty-title="No documents were uploaded in this period." />
        </x-ui.card>
      </div>
    </x-ui.tab-panel>

    <x-ui.tab-panel id="analytics-panel-requests" data-editor-panel="requests" aria-labelledby="analytics-tab-requests" :aria-hidden="$analyticsTab === 'requests' ? 'false' : 'true'" :hidden="$analyticsTab !== 'requests'">
      <div class="analytics-chart-grid">
        <x-ui.card title="Request status distribution" info="Current statuses of committee requests created in the selected period. Approval does not imply completion.">
          <x-slot:help><p>{{ $requestSourceDistribution[\App\Models\CommitteeRequest::SOURCE_INTERNAL] ?? 0 }} internal submissions · {{ $requestSourceDistribution[\App\Models\CommitteeRequest::SOURCE_IMPORTED] ?? 0 }} imported submissions.</p></x-slot:help>
          <x-ui.metric-chart type="stacked" label="Request status distribution" :items="$requestStatusItems" empty-title="No request status data for this period." />
        </x-ui.card>
      </div>
      <x-ui.card title="Workload by committee" info="Requests created in the selected period, grouped by committee. Submitted and completed are period-cohort totals; current-status signals can overlap and must not be summed. Use View as table for labeled counts.">
        <x-ui.metric-chart type="stacked-rows" compact-rows label="Workload by committee for the selected period" :rows="$requestWorkloadRows" empty-title="No operational committee activity matches these filters." />
      </x-ui.card>
    </x-ui.tab-panel>

    <x-ui.tab-panel id="analytics-panel-documents" data-editor-panel="documents" aria-labelledby="analytics-tab-documents" :aria-hidden="$analyticsTab === 'documents' ? 'false' : 'true'" :hidden="$analyticsTab !== 'documents'">
      <div class="analytics-chart-grid">
        <x-ui.card title="Documents by committee" info="Documents created in the selected period, grouped by their owning committee. Sharing does not change ownership.">
          <x-ui.metric-chart type="bars" label="Documents by committee" :items="$documentCommitteeItems" empty-title="No documents match these filters." />
        </x-ui.card>
        <x-ui.card title="Document types" info="File extensions and their share of documents uploaded in the selected period. Percentages use the selected-period upload total.">
          <x-ui.metric-chart type="bars" label="Document types and share of period uploads" :items="$documentTypeItems" empty-title="No document type data for this period." />
        </x-ui.card>
      </div>
    </x-ui.tab-panel>

    <x-ui.tab-panel id="analytics-panel-guest-cads" data-editor-panel="guest-cads" aria-labelledby="analytics-tab-guest-cads" :aria-hidden="$analyticsTab === 'guest-cads' ? 'false' : 'true'" :hidden="$analyticsTab !== 'guest-cads'">
      <x-ui.card title="Guest and CADS requests" info="Requests submitted in the selected period, within the selected committee scope. Only aggregate counts are shown; no requester identity is exposed.">
        <x-slot:help><p>{{ $guest['receiptRate'] === null ? 'No receipts sent in range' : $guest['receiptRate'].'% receipt confirmation rate' }} · {{ $guest['rejected'] }} rejected.</p></x-slot:help>
        <x-ui.stat-grid label="Guest and CADS queue totals for the selected period">
          <x-ui.stat-card :value="$guest['total']" label="Guest requests" icon="inbox" description="Guest and CADS requests submitted within the selected period and committee scope." />
          <x-ui.stat-card :value="$guest['delivered']" label="Receipts sent" icon="timer" description="Requests from the selected submission period with a recorded delivery. Delivery is not receipt confirmation." />
          <x-ui.stat-card :value="$guest['fulfilled']" label="Confirmed fulfilled" icon="check-circle" description="Requests from the selected submission period with recorded fulfillment. Sending a receipt alone does not count." />
          <x-ui.stat-card :value="$guest['awaitingReceipt']" label="Awaiting receipt" icon="clock" tone="pending" description="Requests from the selected submission period that were delivered but have no fulfillment confirmation recorded." />
          <x-ui.stat-card :value="$guest['trackingAssigned']" label="CADS tracking assigned" icon="lock" description="CADS requests from the selected submission period with a tracking number assigned." />
        </x-ui.stat-grid>
      </x-ui.card>
      <x-ui.card title="Guest queue by status" info="Current status counts for requests submitted in the selected period, ordered by the existing review workflow states. This is not a conversion funnel.">
        <x-ui.metric-chart type="steps" label="Guest queue by status for the selected period" :items="$guestStatusItems" empty-title="No guest requests match these filters." />
      </x-ui.card>
    </x-ui.tab-panel>

    <x-ui.tab-panel id="analytics-panel-access" data-editor-panel="access" aria-labelledby="analytics-tab-access" :aria-hidden="$analyticsTab === 'access' ? 'false' : 'true'" :hidden="$analyticsTab !== 'access'">
      <x-ui.card title="Document access outcomes" info="Current outcomes of document requests created in the selected period. Processing time is measured from creation to recorded decision, when available.">
        <x-slot:help><p>{{ $documentRequestTotal }} requests in period · {{ \App\Services\DashboardMetrics::formatDuration($averageDocumentRequestDecisionSeconds) }} average processing time · {{ $documentRequestShareCount }} resulted in a share.</p></x-slot:help>
        <x-ui.metric-chart type="stacked" label="Document access request outcomes" :items="$documentRequestStatusItems" empty-title="No document access requests match these filters." />
      </x-ui.card>
      <x-ui.card title="Document access requests by month" info="Document access requests grouped by creation month within the selected period and committee filter.">
        <x-ui.metric-chart type="columns" label="Document access requests by month" :items="$documentRequestMonthItems" empty-title="No document access requests were submitted in this period." />
      </x-ui.card>
    </x-ui.tab-panel>
  </x-ui.tab-panels>
</x-ui.connected>

@push('quick-actions')
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Show filters</span></button>
@endpush
  </div>
<script src="{{ asset('js/pages/analytics-workload.js') }}" defer></script>
@endsection
