@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')
@section('title', 'Legacy Requests')
@section('content')
<div class="stack ui-stack admin-redesign">
<x-page-header title="Legacy Requests" subtitle="Google Forms / Guest · Private committee queue. Unverified requester email must be confirmed before document delivery.">
  <x-slot:titleAside><x-request-workflow-help /></x-slot:titleAside>
</x-page-header>
@push('quick-actions')
  <button type="button" class="qa-item" data-qa-info-title="Legacy request handling" data-qa-info-message="Review and approve first. For eligible non-CADS requests, confirm the recipient email before queuing delivery; the guest confirms receipt separately. CADS tracking remains separate from document delivery."><x-icon name="info" /><span>Legacy request handling</span></button>
@endpush
<div class="results-panel">
<div class="page-search-source" data-page-search-source>
    <form method="GET" action="{{ route('guest-requests.index') }}" class="header-search" role="search" aria-label="Search guest requests" data-page-search data-header-search data-sync-target="[data-guest-filters]">
      @foreach(['status', 'date_from', 'date_to'] as $filterKey)@if(request()->filled($filterKey))<input type="hidden" name="{{ $filterKey }}" value="{{ request($filterKey) }}" />@endif @endforeach
      <label class="visually-hidden" for="guest-request-search">Search guest requests</label>
      <span class="search-wrap"><x-icon name="search" /><input id="guest-request-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search guest requests" /></span>
    </form>
    <x-ui.list-view-toggle label="Legacy request view" controls="guest-requests" />
</div>
<x-ui.filter-card label="Legacy request filters" label-id="guest-filter-label" data-topbar-control>
<form method="GET" action="{{ route('guest-requests.index') }}" class="filter-grid" aria-labelledby="guest-filter-label" data-guest-filters>
<input type="hidden" name="q" value="{{ request('q') }}" />
<div class="field"><label for="guest-status">Status</label><select id="guest-status" name="status"><option value="">All statuses</option>@foreach(['pending_review','pending_approval','approved','corrections_requested','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></div>
<div class="field"><label for="guest-date-from">Submitted from</label><input id="guest-date-from" type="date" name="date_from" value="{{ request('date_from') }}" /></div>
<div class="field"><label for="guest-date-to">Submitted to</label><input id="guest-date-to" type="date" name="date_to" value="{{ request('date_to') }}" /></div>
</form>
</x-ui.filter-card>
@include('guest-requests._results', [
  'requests' => $requests,
  'approvers' => $approvers,
  'documents' => $documents,
  'committeeAbbr' => $committeeAbbr,
])
</div>
</div>
@endsection
