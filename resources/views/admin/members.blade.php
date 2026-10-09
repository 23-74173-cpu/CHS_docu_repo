@extends('layouts.admin')

@section('title', 'Member accounts')

@section('content')
<div class="topbar">
  <div>
    <h1>Member accounts</h1>
    <p class="muted">Committee logins. There is no public self-registration.</p>
  </div>
  <div class="actions" style="margin-top:0">
    <a class="btn btn-primary" href="{{ route('admin.members.create') }}">New member</a>
  </div>
</div>

<div class="card">
  <table>
    <thead>
      <tr><th>Name</th><th>Email</th><th>Committee</th><th>Position</th><th></th></tr>
    </thead>
    <tbody>
      @forelse($members as $m)
        <tr>
          <td><strong>{{ $m->name }}</strong></td>
          <td class="muted">{{ $m->email }}</td>
          <td class="muted">{{ $m->committee_key ?? 'Unassigned' }}</td>
          <td class="muted">{{ $m->position ?? 'Member' }}</td>
          <td><a href="{{ route('admin.members.edit', $m) }}">Edit</a></td>
        </tr>
      @empty
        <tr><td colspan="5" class="muted">No member accounts yet.</td></tr>
      @endforelse
    </tbody>
  </table>
  <div style="margin-top:1rem">{{ $members->links() }}</div>
</div>
@endsection
