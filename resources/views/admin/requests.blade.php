@extends('layouts.admin')

@section('title', 'Requests')

@section('content')
@php
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('admin.requests', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(request('status')), 'url' => $baseQuery('status')];
  if (request()->filled('kind')) $chips[] = ['label' => ucfirst(request('kind')), 'url' => $baseQuery('kind')];
  if (request()->filled('committee')) $chips[] = ['label' => explode(' — ', $committees[request('committee')] ?? request('committee'))[0], 'url' => $baseQuery('committee')];
  if (request()->filled('date_from') || request()->filled('date_to')) $chips[] = ['label' => trim((request('date_from') ?? '…').' – '.(request('date_to') ?? '…')), 'url' => route('admin.requests', collect(request()->query())->except(['date_from', 'date_to'])->all())];
  $hasFilters = $chips !== [];
@endphp
<div class="stack admin-requests admin-redesign ui-stack">
<x-page-header plain title="Document requests" subtitle="Cross-committee access requests and offers. Executive oversight is read-only; it does not grant file access.">
  <x-slot:info><x-request-workflow-help /></x-slot:info>
</x-page-header>
<div class="page-search-source" data-page-search-source data-topbar-control>
    <form method="GET" action="{{ route('admin.requests') }}" class="header-search" role="search" aria-label="Search document requests" data-page-search data-header-search data-sync-target="[data-async-filter]">
      @foreach(request()->query() as $key => $value)@if(!in_array($key, ['q', 'page', 'status', 'kind', 'committee', 'date_from', 'date_to', 'overdue'], true) && is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}" />@endif @endforeach
      <label class="visually-hidden" for="admin-request-search">Search document requests</label>
      <span class="search-wrap"><x-icon name="search" /><input id="admin-request-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search document requests" /></span>
    </form>
</div>

  <x-ui.filter-card label="Filters" label-id="adminReqFiltersLabel" data-topbar-control>
  <form method="GET" action="{{ route('admin.requests') }}" class="filter-grid" aria-labelledby="adminReqFiltersLabel" aria-controls="requestResults" data-async-filter data-fragment="request-results" data-results="[data-request-results]" data-label="Requests">
    <input type="hidden" name="q" value="{{ request('q') }}" />
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">All statuses</option>
        @foreach(['pending', 'approved', 'declined', 'cancelled'] as $s)
          <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="kind">Kind</label>
      <select id="kind" name="kind">
        <option value="">Requests + offers</option>
        <option value="request" {{ request('kind') === 'request' ? 'selected' : '' }}>Requests</option>
        <option value="offer" {{ request('kind') === 'offer' ? 'selected' : '' }}>Offers</option>
      </select>
    </div>
    <div class="field">
      <label for="committee">Committee</label>
      <select id="committee" name="committee">
        <option value="">All committees</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="date_from">From date</label>
      <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" />
    </div>
    <div class="field">
      <label for="date_to">To date</label>
      <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" />
    </div>
    <label class="filter-check"><input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue')) /> Overdue only</label>
    <div class="filter-actions">
      <a class="btn btn-quiet" href="{{ route('admin.requests') }}" data-async-reset>Reset</a>
      <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
    </div>
  </form>
</x-ui.filter-card>

<x-ui.lazy-section label="Request list" minHeight="12rem">
  @fragment('request-results')
    @include('requests._results', [
      'prefix' => 'admin',
      'tab' => null,
      'resetUrl' => route('admin.requests'),
      'committeeAbbr' => collect($committees)->mapWithKeys(fn ($label, $id) => [$id => explode(' — ', $label)[0]])->all(),
    ])
  @endfragment
</x-ui.lazy-section>
<x-ui.card>
  <h2>Active cross-committee shares</h2>
  <p class="muted">Grant metadata only. File access requires independent authorization.</p>
  @forelse($activeShares as $share)
    <div class="document-share-row"><span>{{ strtoupper($share->committee_key) }} · {{ $share->source }}</span><span>{{ $share->expires_at?->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT' ?: 'No expiry' }}</span></div>
  @empty
    <x-ui.empty-state icon="share" title="No active cross-committee shares." description="Active grant metadata appears here when available." />
  @endforelse
  {{ $activeShares->links() }}
</x-ui.card>
@push('quick-actions')
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Toggle filters</span></button>
  <a class="qa-item" href="{{ route('admin.requests') }}"><x-icon name="x" /><span>Reset filters</span></a>
  <button type="button" class="qa-item" data-qa-reload><x-icon name="refresh" /><span>Refresh</span></button>
@endpush
</div>

@endsection
