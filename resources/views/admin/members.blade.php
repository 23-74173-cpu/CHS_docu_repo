@extends('layouts.admin')

@section('title', 'Member accounts')

@section('content')
<div class="stack admin-members admin-redesign ui-stack">
<x-page-header title="Member accounts" subtitle="Committee logins. There is no public self-registration.">
  <x-slot:actions>
    <a class="btn btn-primary" href="{{ route('admin.members.create') }}"><x-icon name="plus" />New member</a>
  </x-slot:actions>
</x-page-header>

<x-ui.filter-card label="Filters" label-id="memberFiltersLabel">
  <form method="GET" action="{{ route('admin.members') }}" class="filter-grid filter-grid-3" role="search" aria-labelledby="memberFiltersLabel">
    <div class="field span-2">
      <label for="q">Search by name or email</label>
      <span class="search-wrap"><x-icon name="search" /><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Name or email" /></span>
    </div>
    <div class="field">
      <label for="committee">Committee</label>
      <select id="committee" name="committee" data-auto-submit>
        <option value="">All committees</option>
        <option value="unassigned" {{ request('committee') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="filter-actions">
      <a class="btn btn-quiet" href="{{ route('admin.members') }}">Reset</a>
      <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
    </div>
  </form>
</x-ui.filter-card>

<x-ui.card kicker="Members" title="Member accounts">
  <p class="list-count" role="status" style="margin-top:0">{{ $members->total() }} {{ \Illuminate\Support\Str::plural('member', $members->total()) }}</p>
  @if($members->count())
      <div class="member-card-grid" style="margin-top:.75rem">
      @foreach($members as $m)
        <x-admin.member-card
          :user="$m"
          :assignments="$m->committeeAssignments->where('active', true)->values()"
          :committee-abbr="$committeeAbbr"
          :aria-labelledby="'member-'.$m->id.'-name'"
        />
      @endforeach
    </div>
    <div style="margin-top:1rem">{{ $members->links() }}</div>
  @else
    <x-ui.empty-state icon="members" title="No member accounts match your filters.">
      <p style="margin-top:.75rem"><a class="btn btn-quiet" href="{{ route('admin.members') }}">Reset filters</a></p>
    </x-ui.empty-state>
  @endif
</x-ui.card>
</div>

@include('admin.member-modal', ['modalMember' => $modalMember, 'committees' => $committees, 'modalMode' => $modalMode])
@push('quick-actions')
  @can('manageMembers', \App\Models\User::class)
    <a class="qa-item" href="{{ route('admin.members.create') }}"><x-icon name="plus" /><span>Add member</span></a>
  @endcan
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Toggle filters</span></button>
@endpush
@endsection
