@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')
@section('title', 'Guest Requests')
@section('content')
<div class="stack ui-stack admin-redesign">
<x-page-header title="Guest Requests" subtitle="Google Forms / Guest · Private committee queue. Unverified requester email must be confirmed before document delivery.">
  <x-slot:info>
    <x-request-workflow-help />
    <p>Review and approve the request first. For eligible non-CADS requests, confirm the recipient email before queuing delivery; the guest confirms receipt separately. CADS tracking remains separate from document delivery.</p>
  </x-slot:info>
</x-page-header>
<div class="page-search-source" data-page-search-source data-topbar-control>
    <form method="GET" action="{{ route('guest-requests.index') }}" class="header-search" role="search" aria-label="Search guest requests" data-page-search data-header-search data-sync-target="[data-guest-filters]">
      @if(request()->filled('status'))<input type="hidden" name="status" value="{{ request('status') }}" />@endif
      <label class="visually-hidden" for="guest-request-search">Search guest requests</label>
      <span class="search-wrap"><x-icon name="search" /><input id="guest-request-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search guest requests" /></span>
    </form>
</div>
<x-ui.filter-card label="Guest request filters" label-id="guest-filter-label" data-topbar-control>
<form method="GET" action="{{ route('guest-requests.index') }}" class="filter-grid" aria-labelledby="guest-filter-label" data-guest-filters>
<input type="hidden" name="q" value="{{ request('q') }}" />
<div class="field"><label for="guest-status">Status</label><select id="guest-status" name="status"><option value="">All statuses</option>@foreach(['pending_review','pending_approval','approved','corrections_requested','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></div>
<div class="filter-actions">
<a class="btn btn-quiet" href="{{ route('guest-requests.index') }}">Reset</a>
<button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
</div>
</form>
</x-ui.filter-card>
@include('guest-requests._results', [
  'requests' => $requests,
  'approvers' => $approvers,
  'documents' => $documents,
  'committeeAbbr' => $committeeAbbr,
])
</div>
@endsection
