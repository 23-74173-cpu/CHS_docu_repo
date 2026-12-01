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

<x-ui.card title="Administrative identities">
  @if($administrators->isNotEmpty())
    <div class="admin-identity-list">
      @foreach($administrators as $administrator)
        <article class="admin-identity-card" aria-labelledby="admin-identity-{{ $administrator->id }}-name">
          <div class="admin-identity-head">
            <h3 class="admin-identity-name" id="admin-identity-{{ $administrator->id }}-name">{{ $administrator->name }}</h3>
            <span class="admin-identity-email">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($administrator->email)) !!}</span>
          </div>
          <dl class="admin-identity-meta">
            <div class="admin-identity-meta-group">
              <dt>Current scope</dt>
              <dd><span class="scope-badge scope-{{ $administrator->admin_role ?: 'legacy' }}">{{ $administrator->administrativeTitle() ?? 'Legacy administrator' }}</span></dd>
            </div>
            <div class="admin-identity-meta-group">
              <dt>Executive position</dt>
              <dd>{{ $administrator->isExecutiveAdmin() ? $administrator->administrativeTitle() : 'Not applicable' }}</dd>
            </div>
          </dl>
          <div class="admin-identity-actions"><button type="button" class="btn btn-outline admin-identity-action" data-open-modal="adminScopeModal-{{ $administrator->id }}" aria-haspopup="dialog" aria-label="Change scope for {{ $administrator->name }}">Change scope</button><x-admin.account-recovery :account="$administrator" :modal="false" /></div>
        </article>
      @endforeach
    </div>
    <div class="admin-identities-table-wrap table-scroll">
      <table class="admin-identities-table">
        <thead><tr><th scope="col">Account</th><th scope="col">Current scope</th><th scope="col">Executive position</th><th scope="col" class="admin-identities-actions-heading">Change scope</th></tr></thead>
        <tbody>
          @foreach($administrators as $administrator)
            <tr>
               <td data-label="Account"><strong>{{ $administrator->name }}</strong><span class="muted">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($administrator->email)) !!}</span></td>
               <td data-label="Current scope"><span class="scope-badge scope-{{ $administrator->admin_role ?: 'legacy' }}">{{ $administrator->administrativeTitle() ?? 'Legacy administrator' }}</span></td>
               <td data-label="Executive position">{{ $administrator->isExecutiveAdmin() ? $administrator->administrativeTitle() : 'Not applicable' }}</td>
                <td data-label="Change scope" class="admin-identities-actions-cell"><div class="admin-identity-actions"><button type="button" class="btn btn-small btn-outline" data-open-modal="adminScopeModal-{{ $administrator->id }}" aria-haspopup="dialog" aria-label="Change scope for {{ $administrator->name }}">Change scope</button>@if($administrator->email_verified_at === null)<button type="button" class="btn btn-small btn-outline" data-open-modal="accountRecoveryModal-{{ $administrator->id }}" aria-haspopup="dialog" aria-label="Assist password recovery for {{ $administrator->name }}">Assist recovery</button>@endif</div></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <x-ui.empty-state icon="members" title="No administrative accounts" description="Administrative accounts appear here once an account is assigned an administrative role." size="sm" />
  @endif
</x-ui.card>
@foreach($administrators as $administrator)
  <x-modal id="adminScopeModal-{{ $administrator->id }}" title="Change administrative scope" size="small" panel-class="admin-scope-modal" body-class="admin-scope-modal-body" data-form-recovery-scope>
    <div class="admin-scope-identity">
      <span class="admin-scope-identity-icon" aria-hidden="true"><x-icon name="members" /></span>
      <div><strong>{{ $administrator->name }}</strong><span>{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($administrator->email)) !!}</span></div>
    </div>
    <p class="admin-scope-explanation">Current scope: <strong>{{ $administrator->administrativeTitle() ?? 'Legacy administrator' }}</strong>. Saving a change revokes this account's current session; the account must sign in again.</p>
    <form id="admin-scope-form-{{ $administrator->id }}" method="POST" action="{{ route('admin.administrators.scope.update', $administrator) }}" class="admin-scope-modal-form" data-confirm data-confirm-review="scope" data-confirm-record="{{ $administrator->name }}" data-confirm-risk="high" data-confirm-pending="Saving scope…">
      @csrf
      @method('PUT')
      <div class="field"><label for="admin-role-{{ $administrator->id }}">Administrative scope</label><select id="admin-role-{{ $administrator->id }}" name="admin_role">
        <option value="">Legacy administrator</option>
        <option value="adviser" @selected($administrator->admin_role === 'adviser')>Adviser — Super Admin</option>
        <option value="executive" @selected($administrator->admin_role === 'executive')>Executive Admin</option>
      </select></div>
      <div class="field"><label for="admin-position-{{ $administrator->id }}">Executive position</label><select id="admin-position-{{ $administrator->id }}" name="admin_position">
        <option value="">No executive position</option>
        @foreach($positions as $key => $label)<option value="{{ $key }}" @selected($administrator->admin_position === $key)>{{ $label }}</option>@endforeach
      </select></div>
      <x-actor-password :required="false" />
      <p class="muted">Current UIM password is required when the administrative scope changes.</p>
    </form>
    <x-slot:footer><button type="button" class="btn btn-quiet" data-close-modal>Cancel</button><button type="submit" class="btn btn-primary" form="admin-scope-form-{{ $administrator->id }}">Save scope</button></x-slot:footer>
  </x-modal>
  <x-admin.account-recovery :account="$administrator" :button="false" />
@endforeach
 </div>
@endsection
