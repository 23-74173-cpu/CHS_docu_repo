@props(['required' => true])
@php($passwordId = 'actor-password-'.\Illuminate\Support\Str::uuid())
@php($passwordHelpId = $passwordId.'-help')
<div class="field">
  <label for="{{ $passwordId }}">Your current UIM password</label>
  <input type="password" id="{{ $passwordId }}" name="actor_password" autocomplete="current-password" data-actor-password @required($required) @if($errors->has('actor_password')) aria-invalid="true" aria-describedby="{{ $passwordHelpId }} {{ $passwordId }}-error" @else aria-describedby="{{ $passwordHelpId }}" @endif />
  <p class="muted" id="{{ $passwordHelpId }}">Required for protected changes. Accounts without a usable local password cannot perform protected changes.</p>
  @error('actor_password')<p class="muted" id="{{ $passwordId }}-error" role="alert">{{ $message }}</p>@enderror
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
