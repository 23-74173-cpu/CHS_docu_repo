@extends('layouts.admin')

@section('title', 'Committee requests')

@section('content')
@php
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('admin.committee-requests', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(request('status')), 'url' => $baseQuery('status')];
  if (request()->boolean('overdue')) $chips[] = ['label' => 'Overdue', 'url' => $baseQuery('overdue')];
  if (request('assigned') === 'me') $chips[] = ['label' => 'Assigned to me', 'url' => $baseQuery('assigned')];
  if (request('assigned') === 'none') $chips[] = ['label' => 'Unassigned', 'url' => $baseQuery('assigned')];
   if (request()->filled('committee')) $chips[] = ['label' => $committeeAbbr[request('committee')] ?? strtoupper(request('committee')), 'url' => $baseQuery('committee')];
   if (request()->filled('date_from') || request()->filled('date_to')) $chips[] = ['label' => trim((request('date_from') ?? '…').' – '.(request('date_to') ?? '…')), 'url' => route('admin.committee-requests', collect(request()->query())->except(['date_from', 'date_to'])->all())];
  $hasFilters = $chips !== [];
@endphp
<div class="stack admin-submissions admin-redesign ui-stack">
  <x-page-header plain title="Committee requests" subtitle="Review CFIM, CHEAR, and CADS operational submissions.">
    <x-slot:titleAside><x-request-workflow-help /></x-slot:titleAside>
  </x-page-header>
<div class="results-panel">
      <div class="page-search-source" data-page-search-source>
      <form method="GET" action="{{ route('admin.committee-requests') }}" class="header-search" role="search" aria-label="Search committee requests" data-page-search data-header-search data-sync-target="[data-async-filter]">
        @if(request()->boolean('overdue'))<input type="hidden" name="overdue" value="1" />@endif
        @if(in_array(request('assigned'), ['me', 'none'], true))<input type="hidden" name="assigned" value="{{ request('assigned') }}" />@endif
        <label class="visually-hidden" for="admin-committee-request-search">Search committee requests</label>
        <span class="search-wrap"><x-icon name="search" /><input id="admin-committee-request-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search committee requests" /></span>
      </form>
      <x-ui.list-view-toggle label="Submission view" controls="admin-committee-requests" />
      </div>
  <x-ui.filter-card label="Filters" label-id="adminCrFiltersLabel" data-topbar-control>
    <form method="GET" action="{{ route('admin.committee-requests') }}" class="filter-grid filter-grid-3" aria-labelledby="adminCrFiltersLabel" aria-controls="committeeRequestResults" data-async-filter data-fragment="committee-request-results" data-results="[data-committee-request-results]" data-label="Committee requests">
      <input type="hidden" name="q" value="{{ request('q') }}" />
      <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="">All statuses</option>
          @foreach($statuses as $s)
            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="committee">Committee</label>
        <select id="committee" name="committee">
          <option value="">All committees</option>
          @foreach($committees as $id)
            <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $committeeAbbr[$id] ?? strtoupper($id) }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="assigned">Assignment</label>
        <select id="assigned" name="assigned">
          <option value="">Anyone</option>
          <option value="me" @selected(request('assigned') === 'me')>Assigned to me (open)</option>
          <option value="none" @selected(request('assigned') === 'none')>Unassigned</option>
        </select>
      </div>
      <div class="field"><label for="date_from">Submitted from</label><input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" /></div>
      <div class="field"><label for="date_to">Submitted to</label><input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" /></div>
      <label class="filter-check"><input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue')) /> Overdue only</label>
    </form>
  </x-ui.filter-card>

  @fragment('committee-request-results')
    @include('committee-requests._results', [
      'prefix' => 'admin',
      'resetUrl' => route('admin.committee-requests'),
    ])
  @endfragment
</div>
@push('quick-actions')
  <a class="qa-item" href="{{ route('admin.committee-requests', ['status' => 'pending']) }}"><x-icon name="clock" /><span>Open pending submissions</span></a>
@endpush
</div>
@endsection
