@props(['required' => true])
@php($passwordHelpId = 'actor-password-help-'.\Illuminate\Support\Str::uuid())
<div class="field">
  <label>
    Your current UIM password
    <input type="password" name="actor_password" autocomplete="current-password" data-actor-password @required($required) aria-describedby="{{ $passwordHelpId }}" />
  </label>
  <p class="muted" id="{{ $passwordHelpId }}">Required for protected changes. Accounts without a usable local password cannot perform protected changes.</p>
  @error('actor_password')<p class="muted" role="alert">{{ $message }}</p>@enderror
</div>
@once
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('uim:modal-close', () => {
  document.querySelectorAll('[data-actor-password]').forEach(input => { input.value = ''; });
});
window.addEventListener('pageshow', () => {
  document.querySelectorAll('[data-actor-password]').forEach(input => { input.value = ''; });
});
</script>
@endonce
