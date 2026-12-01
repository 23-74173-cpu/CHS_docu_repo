@props(['account', 'button' => true, 'modal' => true])
@if($account->email_verified_at === null)
  @php($recoveryModalId = 'accountRecoveryModal-'.$account->id)
  @if($button)<button type="button" class="btn btn-small btn-outline" data-open-modal="{{ $recoveryModalId }}" aria-haspopup="dialog" aria-label="Assist password recovery for {{ $account->name }}">Assist recovery</button>@endif
  @if($modal)
  <x-modal :id="$recoveryModalId" title="Administrator-assisted recovery" size="small" panel-class="admin-scope-modal" body-class="admin-scope-modal-body">
    <p>{{ $account->name }} ({{ $account->email }}) does not have a verified email address. Set a temporary password only after confirming the account holder’s identity.</p>
    <p class="muted">This revokes the account’s current session and records an audit event. Share the temporary password through an approved channel, never UIM email; ask the account holder to change it after sign-in.</p>
    <form id="account-recovery-form-{{ $account->id }}" method="POST" action="{{ route('admin.accounts.password.reset', $account) }}" data-confirm data-confirm-risk="high" data-confirm-record="{{ $account->name }}" data-confirm-pending="Resetting password…">
      @csrf
      @method('PUT')
      <div class="field"><label for="recovery-password-{{ $account->id }}">Temporary password</label><input id="recovery-password-{{ $account->id }}" type="password" name="password" required autocomplete="new-password" data-account-recovery-secret /></div>
      <div class="field"><label for="recovery-password-confirmation-{{ $account->id }}">Confirm temporary password</label><input id="recovery-password-confirmation-{{ $account->id }}" type="password" name="password_confirmation" required autocomplete="new-password" data-account-recovery-secret /></div>
      <x-actor-password />
    </form>
    <x-slot:footer><button type="button" class="btn btn-quiet" data-close-modal>Cancel</button><button type="submit" class="btn btn-primary" form="account-recovery-form-{{ $account->id }}">Reset password</button></x-slot:footer>
  </x-modal>
  @once
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
      (() => {
        const clearSecrets = () => document.querySelectorAll('[data-account-recovery-secret]').forEach(input => { input.value = ''; });
        document.addEventListener('uim:modal-close', clearSecrets);
        window.addEventListener('pageshow', clearSecrets);
      })();
    </script>
  @endonce
  @endif
@endif
