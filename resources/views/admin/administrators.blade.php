@extends('layouts.admin')

@section('title', 'Administrator access')

@section('content')
<x-page-header title="Administrator access" subtitle="Assign explicit administrative scope without changing public Leadership CMS records." />

<div class="notice-banner" role="note">
  <x-icon name="info" />
  <div><strong>Transition-safe access</strong><p>Existing admin accounts without an explicit scope remain legacy administrators until an Adviser is designated. New Adviser and executive assignments are explicit and revoke the account's current session.</p></div>
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Accounts</span><h2>Administrative identities</h2></div></div>
  <div class="table-scroll"><table>
    <thead><tr><th>Account</th><th>Current scope</th><th>Executive position</th><th>Change scope</th></tr></thead>
    <tbody>
      @foreach($administrators as $administrator)
        <tr>
          <td><strong>{{ $administrator->name }}</strong><span class="muted">{{ $administrator->email }}</span></td>
          <td>{{ $administrator->administrativeTitle() ?? 'Legacy administrator' }}</td>
          <td>{{ $administrator->isExecutiveAdmin() ? $administrator->administrativeTitle() : 'Not applicable' }}</td>
          <td>
            <form method="POST" action="{{ route('admin.administrators.scope.update', $administrator) }}" class="admin-scope-form">
              @csrf
              @method('PUT')
              <select name="admin_role" aria-label="Administrative role for {{ $administrator->name }}">
                <option value="">Legacy administrator</option>
                <option value="adviser" @selected($administrator->admin_role === 'adviser')>Adviser — Super Admin</option>
                <option value="executive" @selected($administrator->admin_role === 'executive')>Executive Admin</option>
              </select>
              <select name="admin_position" aria-label="Executive position for {{ $administrator->name }}">
                <option value="">No executive position</option>
                @foreach($positions as $key => $label)<option value="{{ $key }}" @selected($administrator->admin_position === $key)>{{ $label }}</option>@endforeach
              </select>
              <button class="btn btn-small btn-outline" type="submit">Save scope</button>
            </form>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>
@endsection
