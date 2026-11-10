@extends('layouts.admin')

@section('title', 'Council roster')

@section('content')
@php
  $rosterFilters = collect([
      'Search' => request('q'),
      'Committee' => request('committee') ? ($committees[request('committee')]['abbr'] ?? strtoupper((string) request('committee'))) : null,
      'Status' => request('status') ? ucfirst((string) request('status')) : null,
  ])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
@endphp
<div class="admin-roster admin-redesign ui-stack">
  <x-page-header title="Council roster" subtitle="Private email roster used to verify guest-request eligibility. Use the same email and committee to update an entry.">
    <x-slot:titleAside>
      <div class="page-title-actions">
      @can('manageMembers', \App\Models\User::class)
        <button type="button" class="btn btn-primary" data-open-modal="councilRosterModal"><x-icon name="plus" />Add or update roster entry</button>
      @endcan
      </div>
    </x-slot:titleAside>
  </x-page-header>
  <div class="results-panel">
  <div class="page-search-source" data-page-search-source>
    <form method="GET" action="{{ route('council-roster.index') }}" class="header-search" role="search" aria-label="Search council roster" data-page-search data-header-search data-sync-target="[data-roster-filters]">
      @if(request()->filled('committee'))<input type="hidden" name="committee" value="{{ request('committee') }}" />@endif
      @if(request()->filled('status'))<input type="hidden" name="status" value="{{ request('status') }}" />@endif
      <label class="visually-hidden" for="council-roster-search">Search council roster</label>
      <span class="search-wrap"><x-icon name="search" /><input id="council-roster-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search name or email" /></span>
    </form>
  </div>

  <x-ui.filter-card label="Filters" label-id="councilRosterFiltersLabel" data-topbar-control>
    <form method="GET" action="{{ route('council-roster.index') }}" class="filter-grid filter-grid-3" aria-labelledby="councilRosterFiltersLabel" data-roster-filters>
      <input type="hidden" name="q" value="{{ request('q') }}" />
      <div class="field">
        <label for="roster-committee">Committee</label>
        <select id="roster-committee" name="committee">
          <option value="">All committees</option>
          @foreach($committees as $key => $committee)
            <option value="{{ $key }}" @selected(request('committee') === $key)>{{ $committee['abbr'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="roster-status">Status</label>
        <select id="roster-status" name="status">
          <option value="">All statuses</option>
          <option value="active" @selected(request('status') === 'active')>Active</option>
          <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
      </div>
    </form>
  </x-ui.filter-card>

  <x-ui.table-card data-list-view data-list-view-key="council-roster" data-list-view-default="table">
    @if($entries->count())
      <div class="document-list-head">
        <p class="list-count" role="status" style="margin-top:0">{{ $entries->total() }} {{ \Illuminate\Support\Str::plural('entry', $entries->total()) }}</p>
        <div class="document-list-tools"><x-ui.list-view-toggle label="Roster view" /></div>
      </div>
      <x-ui.list-context :filters="$rosterFilters" sort="Name · A–Z" />
      <div class="roster-table-wrap">
        <table class="roster-table">
          <thead>
            <tr><th scope="col">Member</th><th scope="col">Email</th><th scope="col">Committee</th><th scope="col">Status</th></tr>
          </thead>
          <tbody>
            @foreach($entries as $entry)
              <tr data-roster-entry data-roster-email="{{ $entry->email }}" data-roster-committee="{{ $entry->committee_key }}" data-roster-active="{{ $entry->active ? '1' : '0' }}">
                <td data-label="Member"><strong>{{ $entry->name }}</strong></td>
                <td data-label="Email">{{ $entry->email }}</td>
                <td data-label="Committee">{{ strtoupper($entry->committee_key) }}</td>
                <td data-label="Status"><span class="roster-state {{ $entry->active ? 'is-active' : 'is-inactive' }}">{{ $entry->active ? 'Active' : 'Inactive' }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="roster-card-list">
        @foreach($entries as $entry)
          <article class="document-card roster-card person-card" aria-labelledby="roster-card-{{ $entry->id }}-name" data-roster-entry data-roster-email="{{ $entry->email }}" data-roster-committee="{{ $entry->committee_key }}" data-roster-active="{{ $entry->active ? '1' : '0' }}">
            <header class="person-card-header">
              <span class="section-kicker">Council roster</span>
              <span class="roster-state {{ $entry->active ? 'is-active' : 'is-inactive' }}">{{ $entry->active ? 'Active' : 'Inactive' }}</span>
            </header>
            <div class="person-card-identity">
              <x-avatar :name="$entry->name" size="md" />
              <div class="roster-card-body">
                <h2 class="roster-card-name" id="roster-card-{{ $entry->id }}-name">{{ $entry->name }}</h2>
                <span class="roster-card-email">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($entry->email)) !!}</span>
              </div>
            </div>
            <footer class="person-card-footer">
              <span class="person-card-field-label">Committee</span>
              <span class="document-committee">{{ strtoupper($entry->committee_key) }}</span>
            </footer>
          </article>
        @endforeach
      </div>
      {{ $entries->links() }}
    @else
      @if(request()->filled('q') || request()->filled('committee') || request()->filled('status'))
        <x-ui.empty-state icon="search" title="No council roster entries match these filters." description="Try another search or filter, or choose Add or update roster entry above." size="sm">
          <x-slot:action><a class="btn btn-outline" href="{{ route('council-roster.index') }}">Clear filters</a></x-slot:action>
        </x-ui.empty-state>
      @else
        <x-ui.empty-state icon="members" title="No roster entries yet" description="Roster entries used to verify guest requests appear here once added." size="sm" />
      @endif
    @endif
  </x-ui.table-card>
  </div>
</div>

<x-modal id="councilRosterModal" title="Add or update roster entry" size="default">
  <p class="muted">A matching email and committee updates the existing roster entry.</p>
  <form id="councilRosterEntryForm" method="POST" action="{{ route('council-roster.store', request()->only(['q', 'committee', 'status'])) }}"
    data-confirm data-confirm-review="roster"
    data-confirm-title="Save roster entry?"
    data-confirm-message="The roster entry will be added or updated for this committee."
    data-confirm-action="Save entry"
    data-confirm-variant="default">
    @csrf
    <div class="field">
      <label for="roster-name">Name</label>
      <input id="roster-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="roster-name-error" @enderror />
      @error('name')<p id="roster-name-error" class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
    </div>
    <div class="field">
      <label for="roster-email">Email</label>
      <input id="roster-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="roster-email-error" @enderror />
      @error('email')<p id="roster-email-error" class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
    </div>
    <div class="grid2">
      <div class="field">
        <label for="roster-entry-committee">Committee</label>
        <select id="roster-entry-committee" name="committee_key" required @error('committee_key') aria-invalid="true" aria-describedby="roster-committee-error" @enderror>
          @foreach($committees as $key => $committee)
            <option value="{{ $key }}" @selected(old('committee_key') === $key)>{{ $committee['abbr'] }}</option>
          @endforeach
        </select>
        @error('committee_key')<p id="roster-committee-error" class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      </div>
      <div class="field">
        <label for="roster-active">Status</label>
        <select id="roster-active" name="active" required @error('active') aria-invalid="true" aria-describedby="roster-active-error" @enderror>
          <option value="1" @selected((string) old('active', '1') === '1')>Active</option>
          <option value="0" @selected((string) old('active', '1') === '0')>Inactive</option>
        </select>
        @error('active')<p id="roster-active-error" class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      </div>
    </div>
    <x-actor-password :required="false" />
    <p class="muted">Required only when deactivating an existing active roster entry.</p>
  </form>
  <x-slot:footer>
    <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
    <button type="submit" class="btn btn-primary" form="councilRosterEntryForm">Save entry</button>
  </x-slot:footer>
</x-modal>

@push('quick-actions')
  @can('manageMembers', \App\Models\User::class)
    <a class="qa-item" href="{{ route('council-roster.index', array_merge(request()->only(['q', 'committee', 'status']), ['modal' => 'councilRosterModal'])) }}"><x-icon name="plus" /><span>Add roster entry</span></a>
  @endcan
@endpush
@endsection
