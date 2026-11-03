@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')

@section('title', 'Committee requests')

@section('content')
@php
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('member.committee-requests', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(request('status')), 'url' => $baseQuery('status')];
   if (request()->boolean('overdue')) $chips[] = ['label' => 'Overdue', 'url' => $baseQuery('overdue')];
   if (request()->filled('date_from') || request()->filled('date_to')) $chips[] = ['label' => trim((request('date_from') ?? '…').' – '.(request('date_to') ?? '…')), 'url' => route('member.committee-requests', collect(request()->query())->except(['date_from', 'date_to'])->all())];
  $hasFilters = $chips !== [];
@endphp
<div class="stack ui-stack">
  <x-page-header title="Committee requests" subtitle="Operational submissions routed to all configured committees. Demo / unverified slots are labelled and are not official council identities.">
    <x-slot:info><x-request-workflow-help /></x-slot:info>
  </x-page-header>
      <div class="page-search-source" data-page-search-source data-topbar-control>
      <form method="GET" action="{{ route('member.committee-requests') }}" class="header-search" role="search" aria-label="Search committee requests" data-page-search data-header-search data-sync-target="[data-async-filter]">
        @if(request()->boolean('overdue'))<input type="hidden" name="overdue" value="1" />@endif
        <label class="visually-hidden" for="member-committee-request-search">Search committee requests</label>
        <span class="search-wrap"><x-icon name="search" /><input id="member-committee-request-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search committee requests" /></span>
      </form>
      </div>
  @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
  <x-ui.card kicker="New submission" title="Start a request" id="start-request">
    <x-ui.toolbar label="New committee requests">
      <button type="button" class="btn btn-primary" data-open-modal="committeePickerModal" aria-haspopup="dialog">Start a request</button>
    </x-ui.toolbar>
  </x-ui.card>

  <x-modal id="committeePickerModal" title="Choose a committee">
    <p class="muted">Select which committee should receive your request. You will continue to that committee's request form.</p>
    <div class="committee-picker">
      @foreach($committeeOptions as $committeeKey => $committee)
        <a class="btn {{ $loop->first ? 'btn-primary' : 'btn-outline' }}" href="{{ route('member.committee-requests.create', $committeeKey) }}">
          {{ $committee['label'] }}
          @if(($committee['demo'] ?? false) === true)<span class="document-status">DEMO / UNVERIFIED</span>@endif
        </a>
      @endforeach
    </div>
    <x-slot:footer>
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
    </x-slot:footer>
  </x-modal>

  <x-ui.filter-card label="Filters" label-id="memberCrFiltersLabel" data-topbar-control>
    <form method="GET" action="{{ route('member.committee-requests') }}" class="filter-grid filter-grid-3" aria-labelledby="memberCrFiltersLabel" aria-controls="committeeRequestResults" data-async-filter data-fragment="committee-request-results" data-results="[data-committee-request-results]" data-label="Committee requests">
      @if(request()->boolean('overdue'))<input type="hidden" name="overdue" value="1" />@endif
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
      <div class="field"><label for="date_from">Submitted from</label><input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" /></div>
      <div class="field"><label for="date_to">Submitted to</label><input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" /></div>
      <div class="filter-actions">
        <a class="btn btn-quiet" href="{{ route('member.committee-requests') }}" data-async-reset>Reset</a>
        <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
      </div>
    </form>
  </x-ui.filter-card>

  @fragment('committee-request-results')
    @include('committee-requests._results', [
      'prefix' => 'member',
      'resetUrl' => route('member.committee-requests'),
    ])
  @endfragment
@push('quick-actions')
  @can('create', \App\Models\CommitteeRequest::class)
    <button type="button" class="qa-item" data-qa-scroll="#start-request"><x-icon name="plus" /><span>New submission</span></button>
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Filters</span></button>
  @endcan
@endpush
</div>
@endsection
