@extends('layouts.admin')

@section('title', 'Member accounts')

@section('content')
@php
  $leadershipPositions = ['Project Head', 'Facilitating Officer', 'Secretariat'];
  $selectedPosition = in_array(request('position'), $leadershipPositions, true) ? request('position') : null;
  $memberFilters = collect([
      'Search' => request('q'),
      'Committee' => request('committee') ? (request('committee') === 'unassigned' ? 'Unassigned' : ($committees[request('committee')] ?? strtoupper((string) request('committee')))) : null,
      'Position' => $selectedPosition,
  ])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
@endphp
<div class="stack admin-members admin-redesign ui-stack">
<x-page-header plain title="Member accounts" subtitle="Manage accounts and committee assignments">
  <x-slot:titleAside>
    <div class="page-title-actions">
      @can('manageMembers', \App\Models\User::class)
        <button class="btn btn-primary" type="button" data-open-modal="memberModal"><x-icon name="plus" />Add member</button>
      @endcan
    </div>
  </x-slot:titleAside>
</x-page-header>
<div class="results-panel">
<div class="page-search-source" data-page-search-source>
    <form method="GET" action="{{ route('admin.members') }}" class="header-search" role="search" aria-label="Search members" data-page-search data-header-search data-sync-target="[data-member-filters]">
      @if(request()->filled('committee'))<input type="hidden" name="committee" value="{{ request('committee') }}" />@endif
      @if($selectedPosition)<input type="hidden" name="position" value="{{ $selectedPosition }}" />@endif
      <label class="visually-hidden" for="admin-member-search">Search members</label>
      <span class="search-wrap"><x-icon name="search" /><input id="admin-member-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search members" /></span>
    </form>
</div>

<x-ui.filter-card label="Filters" label-id="memberFiltersLabel" data-topbar-control>
  <form method="GET" action="{{ route('admin.members') }}" class="filter-grid filter-grid-3" aria-labelledby="memberFiltersLabel" data-member-filters>
    <input type="hidden" name="q" value="{{ request('q') }}" />
    <div class="field">
      <label for="committee">Committee</label>
      <select id="committee" name="committee">
        <option value="">All committees</option>
        <option value="unassigned" {{ request('committee') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="member-position">Position</label>
      <select id="member-position" name="position">
        <option value="">All positions</option>
        @foreach($leadershipPositions as $position)
          <option value="{{ $position }}" @selected($selectedPosition === $position)>{{ $position }} ({{ number_format($positionFilterCounts[$position] ?? 0) }})</option>
        @endforeach
      </select>
    </div>
  </form>
</x-ui.filter-card>

<x-ui.card>
  <div class="document-list-head">
    <p class="list-count" role="status" style="margin-top:0">{{ $members->total() }} {{ \Illuminate\Support\Str::plural('member', $members->total()) }}</p>
    @if($members->count())
      <x-ui.list-view-toggle label="Member view" controls="admin-members" />
    @endif
  </div>
  <x-ui.list-context :filters="$memberFilters" sort="Name · A–Z" />
  @if($members->count())
    <div data-list-view data-list-view-key="admin-members" data-list-view-default="cards" class="is-card-view">
      <div class="member-directory">
        @foreach($members as $m)
          @php($assignments = $m->activeCommitteeAssignments->values())
          <article class="document-card person-card member-directory-card" aria-labelledby="member-card-{{ $m->id }}-name">
            <div class="person-card-identity">
              <x-avatar :user="$m" size="md" />
              <div class="member-card-body">
                <h2 class="member-card-name" id="member-card-{{ $m->id }}-name" title="{{ $m->name }}">{{ $m->name }}</h2>
                <span class="member-card-email" title="{{ $m->email }}">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($m->email)) !!}</span>
              </div>
            </div>
            <footer class="person-card-footer">
              <x-member-assignment-list part="card" :assignments="$assignments" :committee-abbr="$committeeAbbr" :leadership-positions="$leadershipPositions" />
              <a class="btn btn-outline member-card-action" href="{{ route('admin.members.edit', $m) }}" aria-label="Edit {{ $m->name }}"><x-icon name="edit" />Edit</a>
              <x-admin.account-recovery :account="$m" :modal="false" />
            </footer>
          </article>
        @endforeach
      </div>

      <div class="list-table-wrap table-scroll member-table-wrap" role="region" aria-label="Member account assignments" tabindex="0">
        <table class="member-table">
          <caption class="visually-hidden">Member accounts and active committee assignments</caption>
          <thead>
            <tr><th scope="col">Member</th><th scope="col">Committees</th><th scope="col">Roles</th><th scope="col">Actions</th></tr>
          </thead>
          <tbody>
            @foreach($members as $m)
              @php($assignments = $m->activeCommitteeAssignments->values())
              <tr>
                <th scope="row" data-label="Member">
                  <div class="member-table-identity">
                    <x-avatar :user="$m" size="sm" />
                    <span><strong class="member-table-name">{{ $m->name }}</strong><span class="member-table-email">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($m->email)) !!}</span></span>
                  </div>
                </th>
                <td data-label="Committees"><x-member-assignment-list part="committees" :assignments="$assignments" :committee-abbr="$committeeAbbr" :leadership-positions="$leadershipPositions" /></td>
                <td data-label="Roles"><x-member-assignment-list part="roles" :assignments="$assignments" :committee-abbr="$committeeAbbr" :leadership-positions="$leadershipPositions" /></td>
                <td data-label="Actions" class="member-table-actions">
                  <a class="btn btn-small btn-outline member-table-edit" href="{{ route('admin.members.edit', $m) }}" aria-label="Edit {{ $m->name }}">Edit</a>
                  <x-admin.account-recovery :account="$m" :modal="false" />
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @foreach($members as $m)
      <x-admin.account-recovery :account="$m" :button="false" />
    @endforeach
    <div class="document-pagination">{{ $members->links() }}</div>
  @else
    @if(request()->filled('q') || request()->filled('committee') || request()->filled('position'))
      <x-ui.empty-state icon="search" title="No member accounts match your filters." description="Adjust the search or committee filter above to see more members." size="sm">
        <x-slot:action><a class="btn btn-outline" href="{{ route('admin.members') }}">Clear filters</a></x-slot:action>
      </x-ui.empty-state>
    @else
      <x-ui.empty-state icon="members" title="No member accounts yet" description="Member accounts appear here once they are added." size="sm" />
    @endif
  @endif
</x-ui.card>
</div>
</div>

@include('admin.member-modal', ['modalMember' => $modalMember, 'committees' => $committees, 'modalMode' => $modalMode])
@push('quick-actions')
  @can('manageMembers', \App\Models\User::class)
  <a class="qa-item" href="{{ route('admin.members.create') }}"><x-icon name="plus" /><span>Add member</span></a>
  @endcan
@endpush
@endsection
