@extends('layouts.admin')

@section('title', 'Member accounts')

@section('content')
@php
  $leadershipPositions = ['Project Head', 'Facilitating Officer', 'Secretariat'];
  $selectedPosition = in_array(request('position'), $leadershipPositions, true) ? request('position') : null;
  $positionFilterUrl = fn (?string $position): string => route('admin.members', array_filter([
      'q' => request('q'),
      'committee' => request('committee'),
      'position' => $position,
  ], fn ($value): bool => $value !== null && $value !== ''));
  $memberFilters = collect([
      'Search' => request('q'),
      'Committee' => request('committee') ? (request('committee') === 'unassigned' ? 'Unassigned' : ($committees[request('committee')] ?? strtoupper((string) request('committee')))) : null,
      'Position' => $selectedPosition,
  ])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
@endphp
<div class="stack admin-members admin-redesign ui-stack">
<x-page-header plain title="Member accounts" subtitle="Committee login accounts. There is no public self-registration.">
  <x-slot:actions>
    @can('manageMembers', \App\Models\User::class)
      <button class="btn btn-primary" type="button" data-open-modal="memberModal"><x-icon name="plus" />Add member</button>
    @endcan
  </x-slot:actions>
</x-page-header>
<div class="page-search-source" data-page-search-source data-topbar-control>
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
    @if($selectedPosition)<input type="hidden" name="position" value="{{ $selectedPosition }}" />@endif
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
  </form>
</x-ui.filter-card>

@if($positionFilterCounts->isNotEmpty())
  <nav class="member-quick-filters" aria-label="Quick filters by role">
    <span class="member-quick-filters-label">Quick filters</span>
    @foreach($positionFilterCounts as $position => $accountCount)
      <a class="member-position-filter-chip {{ $selectedPosition === $position ? 'is-active' : '' }}" href="{{ $positionFilterUrl($selectedPosition === $position ? null : $position) }}" @if($selectedPosition === $position) aria-current="true" @endif>
        {{ $position }} <span>{{ number_format($accountCount) }}</span>
      </a>
    @endforeach
  </nav>
@endif

<x-ui.card data-list-view data-list-view-key="member-accounts" data-list-view-default="table">
  <div class="document-list-head">
    <p class="list-count" role="status" style="margin-top:0">{{ $members->total() }} {{ \Illuminate\Support\Str::plural('member', $members->total()) }}</p>
    <div class="document-list-tools"><x-ui.list-view-toggle label="Member view" /></div>
  </div>
  <x-ui.list-context :filters="$memberFilters" sort="Name · A–Z" />
  @if($members->count())
    <div class="member-table-wrap" style="margin-top:.75rem">
      <table class="member-table">
        <thead><tr><th scope="col">Member</th><th scope="col">Assignments</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
          @foreach($members as $m)
            @php($assignments = $m->activeCommitteeAssignments->values())
            <tr>
              <td data-label="Member">
                <span class="member-table-member">
                  <x-avatar :user="$m" size="md" />
                  <span class="member-table-identity">
                    <strong class="member-table-name" id="member-{{ $m->id }}-name" title="{{ $m->name }}">{{ $m->name }}</strong>
                    <span class="muted member-table-email" title="{{ $m->email }}">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($m->email)) !!}</span>
                  </span>
                </span>
              </td>
              <td data-label="Assignments">
                <span class="member-table-assignments">
                  @forelse($assignments->take(3) as $assignment)
                    @php($badgeTone = in_array($assignment->position, $leadershipPositions, true) ? 'is-leadership' : ($assignment->position === 'Member' ? 'is-member' : 'is-other'))
                    <span class="member-assignment"><span class="member-assignment-badge {{ $badgeTone }}">{{ $assignment->position }}</span><small>{{ $committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key }}</small></span>
                  @empty
                    <span class="member-unassigned-badge"><x-icon name="user-x" />Unassigned</span>
                  @endforelse
                  @if($assignments->count() > 3)
                    <span class="badge badge-muted" title="{{ $assignments->skip(3)->map(fn ($assignment) => ($committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key).' · '.$assignment->position)->join(', ') }}">+{{ $assignments->count() - 3 }}</span>
                  @endif
                </span>
              </td>
              <td data-label="Actions" class="member-table-actions">
                <a class="btn btn-ghost member-table-edit" href="{{ route('admin.members.edit', $m) }}" aria-label="Edit {{ $m->name }}"><x-icon name="edit" />Edit</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="member-card-list">
      @foreach($members as $m)
        @php($assignments = $m->activeCommitteeAssignments->values())
        <article class="document-card member-card">
          <x-avatar :user="$m" size="md" />
          <div class="member-card-body">
            <h2 class="member-card-name">{{ $m->name }}</h2>
            <span class="member-card-email">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($m->email)) !!}</span>
            <span class="member-table-assignments">
              @forelse($assignments->take(3) as $assignment)
                @php($badgeTone = in_array($assignment->position, $leadershipPositions, true) ? 'is-leadership' : ($assignment->position === 'Member' ? 'is-member' : 'is-other'))
                <span class="member-assignment"><span class="member-assignment-badge {{ $badgeTone }}">{{ $assignment->position }}</span><small>{{ $committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key }}</small></span>
              @empty
                <span class="member-unassigned-badge"><x-icon name="user-x" />Unassigned</span>
              @endforelse
              @if($assignments->count() > 3)
                <span class="badge badge-muted" title="{{ $assignments->skip(3)->map(fn ($assignment) => ($committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key).' · '.$assignment->position)->join(', ') }}">+{{ $assignments->count() - 3 }}</span>
              @endif
            </span>
          </div>
          <a class="btn btn-ghost member-card-action" href="{{ route('admin.members.edit', $m) }}" aria-label="Edit {{ $m->name }}"><x-icon name="edit" />Edit</a>
        </article>
      @endforeach
    </div>
    <div style="margin-top:1rem">{{ $members->links() }}</div>
  @else
    <x-ui.empty-state icon="members" title="No member accounts match your filters." description="Adjust the search or committee filter above to see more members.">
    </x-ui.empty-state>
  @endif
</x-ui.card>
</div>

@include('admin.member-modal', ['modalMember' => $modalMember, 'committees' => $committees, 'modalMode' => $modalMode])
@push('quick-actions')
  @can('manageMembers', \App\Models\User::class)
  <a class="qa-item" href="{{ route('admin.members.create') }}"><x-icon name="plus" /><span>Add member</span></a>
  @endcan
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Filters</span></button>
@endpush
@endsection
