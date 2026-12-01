@extends('layouts.base')

@section('title', 'Choose a new password')

@section('body')
<div class="institutional-login-stage">
  <main id="main" class="institutional-login">
    <section class="institutional-form-side" aria-labelledby="reset-title">
      <div class="institutional-form">
        <a class="institutional-back" href="{{ route('login') }}"><span aria-hidden="true">←</span> Back to login</a>
        <a class="institutional-brand" href="{{ route('home') }}"><x-brand-logo size="lg" /><span>CHS SC · UIM</span></a>
        <h1 id="reset-title">Choose a new password.</h1>
        <p class="institutional-subtitle">Use at least 12 characters and avoid a password found in known breaches.</p>
        @if($errors->any())
          <div class="alert alert-err" role="alert"><ul class="errors">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('password.update', $token) }}">
          @csrf
          <div class="field">
            <label for="email">Email address</label>
            <div class="institutional-input"><span class="institutional-input-icon" aria-hidden="true"><x-icon name="mail" /></span><input id="email" type="email" name="email" value="{{ old('email', request()->query('email')) }}" required autocomplete="email" @if($errors->has('email')) aria-invalid="true" @endif /></div>
          </div>
          <div class="field">
            <label for="password">New password</label>
            <div class="institutional-input"><span class="institutional-input-icon" aria-hidden="true"><x-icon name="lock" /></span><input id="password" type="password" name="password" required autocomplete="new-password" @if($errors->has('password')) aria-invalid="true" @endif /></div>
          </div>
          <div class="field">
            <label for="password_confirmation">Confirm new password</label>
            <div class="institutional-input"><span class="institutional-input-icon" aria-hidden="true"><x-icon name="lock" /></span><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" /></div>
          </div>
          <button class="institutional-primary" type="submit">Reset password <span aria-hidden="true">→</span></button>
        </form>
        <p class="institutional-footnote">The link expires after 30 minutes and works once.</p>
      </div>
    </section>
    <aside class="institutional-visual" aria-label="Council workspace">
      <div class="institutional-visual-copy"><div class="institutional-kicker">One council · One workspace</div><h2>Your council, connected.</h2><p>After resetting, sign in again on your devices.</p></div>
    </aside>
  </main>
</div>
@endsection
