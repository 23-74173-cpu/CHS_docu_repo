@extends('layouts.admin')

@section('title', 'Member accounts')

@section('content')
<div class="stack">
<x-page-header title="Member accounts" subtitle="Committee logins. There is no public self-registration.">
  <x-slot:actions>
    <a class="btn btn-primary" href="{{ route('admin.members.create') }}"><x-icon name="plus" />New member</a>
  </x-slot:actions>
</x-page-header>

<div class="card">
  <span class="filters-label" id="memberFiltersLabel">Filters</span>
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
      <a class="btn btn-ghost" href="{{ route('admin.members') }}">Reset</a>
      <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
    </div>
  </form>
</div>

<div class="card">
  <p class="list-count" role="status" style="margin-top:0">{{ $members->total() }} {{ \Illuminate\Support\Str::plural('member', $members->total()) }}</p>
  @if($members->count())
    <div class="table-scroll" style="margin-top:.75rem">
      <table class="docs-table">
        <thead>
          <tr><th>Name</th><th>Email</th><th>Committee</th><th>Position</th><th><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
          @foreach($members as $m)
            <tr>
              <td>
                <span style="display:inline-flex;gap:.6rem;align-items:center">
                  <x-avatar :user="$m" size="sm" />
                  <strong>{{ $m->name }}</strong>
                </span>
              </td>
              <td class="muted">{{ $m->email }}</td>
              <td>
                @if($m->committee_key)
                  <span class="badge">{{ $committeeAbbr[$m->committee_key] ?? $m->committee_key }}</span>
                @else
                  <span class="badge badge-muted">Unassigned</span>
                @endif
              </td>
              <td class="muted">{{ $m->position ?? 'Member' }}</td>
              <td style="white-space:nowrap">
                <a class="btn btn-quiet btn-small" href="{{ route('admin.members.edit', $m) }}">Edit</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="margin-top:1rem">{{ $members->links() }}</div>
  @else
    <div class="empty" style="text-align:center;margin-top:.75rem">
      <p><x-icon name="members" /></p>
      <p>No member accounts match your filters.</p>
      <p style="margin-top:.75rem"><a class="btn btn-quiet" href="{{ route('admin.members') }}">Reset filters</a></p>
    </div>
  @endif
</div>
</div>

<script>
document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
  el.addEventListener('change', function () { el.form.requestSubmit(); });
});
</script>

@include('admin.member-modal', ['modalMember' => $modalMember, 'committees' => $committees, 'modalMode' => $modalMode])
@endsection
