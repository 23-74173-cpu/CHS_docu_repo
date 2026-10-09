@extends('layouts.admin')

@section('title', 'Member accounts')

@section('content')
<x-page-header title="Member accounts" subtitle="Committee logins. There is no public self-registration.">
  <x-slot:actions>
    <a class="btn btn-primary" href="{{ route('admin.members.create') }}"><x-icon name="plus" />New member</a>
  </x-slot:actions>
</x-page-header>

<form method="GET" action="{{ route('admin.members') }}" class="toolbar" role="search" aria-label="Search members">
  <div class="field">
    <label for="q">Search by name or email</label>
    <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Name or email" />
  </div>
  <div class="field field-fixed">
    <label for="committee">Committee</label>
    <select id="committee" name="committee">
      <option value="">All committees</option>
      <option value="unassigned" {{ request('committee') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
      @foreach($committees as $id => $label)
        <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
  </div>
  <div class="field-fixed actions" style="margin-top:0">
    <button class="btn btn-outline" type="submit"><x-icon name="search" />Filter</button>
    @if(request('q') || request('committee'))
      <a class="btn btn-quiet" href="{{ route('admin.members') }}">Clear</a>
    @endif
  </div>
</form>

<div class="card">
  <table>
    <thead>
      <tr><th>Name</th><th>Email</th><th>Committee</th><th>Position</th><th><span class="visually-hidden" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Actions</span></th></tr>
    </thead>
    <tbody>
      @forelse($members as $m)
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
            <a class="btn btn-quiet btn-small btn" href="{{ route('admin.members.edit', $m) }}">Edit</a>
          </td>
        </tr>
      @empty
        <tr><td colspan="5"><div class="empty">No member accounts match. Try clearing the search or filters.</div></td></tr>
      @endforelse
    </tbody>
  </table>
  <div style="margin-top:1rem">{{ $members->links() }}</div>
</div>

@include('admin.member-modal', ['modalMember' => $modalMember, 'committees' => $committees, 'modalMode' => $modalMode])
@endsection
