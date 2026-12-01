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
  if (request('assigned') === 'me') $chips[] = ['label' => 'Assigned to me', 'url' => $baseQuery('assigned')];
  if (request('assigned') === 'none') $chips[] = ['label' => 'Unassigned', 'url' => $baseQuery('assigned')];
   if (request()->boolean('overdue')) $chips[] = ['label' => 'Overdue', 'url' => $baseQuery('overdue')];
   if (request()->filled('date_from') || request()->filled('date_to')) $chips[] = ['label' => trim((request('date_from') ?? '…').' – '.(request('date_to') ?? '…')), 'url' => route('member.committee-requests', collect(request()->query())->except(['date_from', 'date_to'])->all())];
  $hasFilters = $chips !== [];
@endphp
<div class="stack ui-stack">
  <x-page-header title="Committee requests" subtitle="Operational submissions routed to all configured committees. Demo / unverified slots are labelled and are not official council identities.">
    <x-slot:titleAside>
      <x-request-workflow-help />
    </x-slot:titleAside>
  </x-page-header>
  <x-modal id="committeePickerModal" title="Choose a committee" panel-class="cr-modal-panel">
    <p class="muted">Select which committee should receive your request. You will continue to that committee's request form.</p>

    @php
      $logoMap = [
          'cfim' => '/assets/logos/cfim-source.jpg',
          'chear' => '/assets/logos/chear-source.jpg',
          'cads' => '/assets/logos/cads-source.jpg',
      ];
      $operational = collect($committeeOptions)->filter(fn ($c) => !($c['demo'] ?? false));
      $demo = collect($committeeOptions)->filter(fn ($c) => ($c['demo'] ?? false));
    @endphp

    <div class="operational-committees" aria-label="Operational committees">
      <h3 class="section-kicker">Operational committees</h3>
      <p class="section-subtext">These committees are verified and can receive official requests.</p>
      <div class="committee-grid" role="grid" aria-roledescription="committee cards">
        @foreach($operational as $committeeKey => $committee)
          @php
            $logoPath = $logoMap[$committeeKey] ?? null;
            $createUrl = route('member.committee-requests.create', $committeeKey);
          @endphp
          <a
            class="committee-card"
            href="{{ $createUrl }}"
            data-committee-key="{{ $committeeKey }}"
            aria-label="{{ $committee['label'] }} committee"
            @if(Request::url() === $createUrl)
              aria-current="page"
            @endif
          >
            <div class="committee-logo">
              @if($logoPath)
                <x-ui.img :src="$logoPath" :alt="$committee['abbr'].' logo'" width="40" height="40" />
              @endif
              @if(!$logoPath)
                <span class="committee-logo-fallback" aria-hidden="true">{{ $committee['abbr'] }}</span>
              @endif
            </div>
            <div class="committee-info">
              <div class="committee-acronym">{{ $committee['abbr'] }}</div>
              <div class="committee-name">{{ Str::of($committee['name'])->words(3) }}</div>
            </div>
          </a>
        @endforeach
      </div>
    </div>

    @if($demo->count())
      <details class="demo-committees" open aria-labelledby="demo-committees-label">
        <summary id="demo-committees-label">Demo / Unverified committees</summary>
        <p class="section-subtext compact">Only visible when demo mode is enabled. These are placeholder entries and are not official council identities.</p>
        <div class="committee-grid" role="grid" aria-roledescription="committee cards">
          @foreach($demo as $committeeKey => $committee)
            @php
              $createUrl = route('member.committee-requests.create', $committeeKey);
            @endphp
            <a
              class="committee-card committee-card--demo"
              href="{{ $createUrl }}"
              data-committee-key="{{ $committeeKey }}"
              aria-label="{{ $committee['label'] }} committee"
            >
              <div class="committee-logo">
                <span class="committee-logo-fallback" aria-hidden="true">{{ $committee['abbr'] }}</span>
              </div>
              <div class="committee-info">
                <div class="committee-acronym">{{ $committee['abbr'] }}</div>
                <div class="committee-name compact">{{ Str::of($committee['name'])->words(2) }}</div>
              </div>
              <span class="demo-badge">DEMO / UNVERIFIED</span>
            </a>
          @endforeach
        </div>
      </details>
    @endif

    <x-slot:footer>
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
    </x-slot:footer>
  </x-modal>

<div class="results-panel">
      <div class="page-search-source" data-page-search-source>
      <form method="GET" action="{{ route('member.committee-requests') }}" class="header-search" role="search" aria-label="Search committee requests" data-page-search data-header-search data-sync-target="[data-async-filter]">
        @if(request()->boolean('overdue'))<input type="hidden" name="overdue" value="1" />@endif
        @if(in_array(request('assigned'), ['me', 'none'], true))<input type="hidden" name="assigned" value="{{ request('assigned') }}" />@endif
        <label class="visually-hidden" for="member-committee-request-search">Search committee requests</label>
        <span class="search-wrap"><x-icon name="search" /><input id="member-committee-request-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search committee requests" /></span>
      </form>
      <x-ui.list-view-toggle label="Submission view" controls="member-committee-requests" />
      </div>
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
    </form>
  </x-ui.filter-card>

  @fragment('committee-request-results')
    @include('committee-requests._results', [
      'prefix' => 'member',
      'resetUrl' => route('member.committee-requests'),
    ])
  @endfragment
</div>
@push('quick-actions')
  @can('create', \App\Models\CommitteeRequest::class)
    <button type="button" class="qa-item" data-open-modal="committeePickerModal" aria-haspopup="dialog"><x-icon name="plus" /><span>Start a request</span></button>
  @endcan
@endpush
</div>
<x-quick-actions />
@endsection
