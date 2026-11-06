@extends('layouts.admin')

@section('title', 'Administrator access')

@section('content')
<div class="admin-administrators admin-redesign ui-stack">
<x-page-header title="Administrator access" subtitle="Assign explicit administrative scope without changing public Leadership CMS records." />

<x-ui.card kicker="Notice" title="Transition-safe access">
  <div class="notice-banner" role="note" style="margin:0">
    <x-icon name="info" />
    <div><strong>Transition-safe access</strong><p>Existing admin accounts without an explicit scope remain legacy administrators until an Adviser is designated. New Adviser and executive assignments are explicit and revoke the account's current session.</p></div>
  </div>
</x-ui.card>

<x-ui.table-card kicker="Accounts" title="Administrative identities">
  <div class="table-scroll"><table>
    <thead><tr><th>Account</th><th>Current scope</th><th>Executive position</th><th>Change scope</th></tr></thead>
    <tbody>
      @foreach($administrators as $administrator)
        <tr>
           <td data-label="Account"><strong>{{ $administrator->name }}</strong><span class="muted">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($administrator->email)) !!}</span></td>
           <td data-label="Current scope"><span class="scope-badge scope-{{ $administrator->admin_role ?: 'legacy' }}">{{ $administrator->administrativeTitle() ?? 'Legacy administrator' }}</span></td>
           <td data-label="Executive position">{{ $administrator->isExecutiveAdmin() ? $administrator->administrativeTitle() : 'Not applicable' }}</td>
           <td data-label="Change scope">
            <details class="admin-access-details">
              <summary><x-icon name="info" /><span>Details<span class="visually-hidden"> for {{ $administrator->name }}</span></span></summary>
              <p class="muted">Changes revoke this account's current session.</p>
               <form method="POST" action="{{ route('admin.administrators.scope.update', $administrator) }}" class="admin-scope-form" data-confirm data-confirm-review="scope" data-confirm-record="{{ $administrator->name }}" data-confirm-risk="high" data-confirm-pending="Saving scope…">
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
               <x-actor-password :required="false" />
               <p class="muted">Required when the administrative scope changes.</p>
               <button class="btn btn-small btn-outline" type="submit">Save scope</button>
              </form>
            </details>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</x-ui.table-card>
 </div>
@endsection
