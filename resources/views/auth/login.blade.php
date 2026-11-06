@extends('layouts.base')

@php
  $portalHeading = ($portal ?? null) === 'admin'
      ? 'Administrator login'
      : ((($portal ?? null) === 'member') ? 'Committee member login' : 'Log in');
@endphp

@section('title', $portalHeading)

@section('body')
<div class="institutional-login-stage">
<main id="main" class="institutional-login">
  <section class="institutional-form-side" aria-labelledby="login-title">
  <div class="institutional-form">
    <a class="institutional-back" href="{{ route('home') }}"><span aria-hidden="true">←</span> Back to site</a>
    <a class="institutional-brand" href="{{ route('home') }}"><x-brand-logo size="lg" :priority="true" /><span>CHS SC · UIM</span></a>
    <h1 id="login-title">Welcome back.</h1>
    <p class="institutional-subtitle">Sign in to your Student Council workspace.</p>
    @if($errors->any())
      @if(str_contains($errors->first('email') ?? '', 'another device'))
        <div class="alert alert-notice" id="login-errors" role="alert">
          <x-icon name="info" />
          <div><strong>Signed out on another device</strong><p>{{ $errors->first('email') }}</p></div>
        </div>
      @else
        <div class="alert alert-err" id="login-errors" role="alert">
          <ul class="errors">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif
    @endif
    <form method="POST" action="{{ $action ?? route('login.store') }}" @if($errors->any()) aria-describedby="login-errors" @endif>
      @csrf
      <div class="field">
        <label for="email">Email address</label>
        <div class="institutional-input">
          <span class="institutional-input-icon" aria-hidden="true"><x-icon name="mail" /></span>
          <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@school.edu" required autocomplete="username" @if($errors->has('email')) aria-invalid="true" @endif />
        </div>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="institutional-input">
          <span class="institutional-input-icon" aria-hidden="true"><x-icon name="lock" /></span>
          <input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password" @if($errors->has('password')) aria-invalid="true" @endif />
          <button id="toggle-password" class="institutional-password-toggle" type="button" aria-controls="password" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
      </div>
      <button class="institutional-primary" type="submit">Log in <span aria-hidden="true">→</span></button>
    </form>
    <div class="institutional-divider" aria-hidden="true">or</div>
      <a class="institutional-google" href="{{ route('google.redirect') }}">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.9-.1-1.5-.3-2.3H12v4.5h6.5c-.1 1.1-.8 2.7-2.4 3.8l-.1.1 3.5 2.7.2.1c2.2-2 3.6-5 3.6-8.9z"/><path fill="#34A853" d="M12 24c3.2 0 5.9-1.1 7.9-2.9l-3.8-2.9c-1 .7-2.4 1.2-4.1 1.2-3.1 0-5.8-2.1-6.8-5l-.1.1-3.6 2.8v.1C3.5 21.3 7.4 24 12 24z"/><path fill="#FBBC05" d="M5.2 14.4c-.2-.7-.4-1.5-.4-2.4s.1-1.7.4-2.4l-.1-.1-3.6-2.8-.1.1C.5 8.7 0 10.2 0 12s.5 3.3 1.4 4.7l3.8-2.3z"/><path fill="#EA4335" d="M12 4.7c1.8 0 3 .8 3.7 1.4l3.3-3.2C17.9 1.1 15.2 0 12 0 7.4 0 3.5 2.7 1.4 6.8l3.8 2.9c1-2.9 3.7-5 6.8-5z"/></svg>
        Continue with Google
      </a>
    <p class="institutional-footnote">For authorized CHS Student Council members only.</p>
  </div>
  </section>
  <aside class="institutional-visual" aria-label="Council workspace">
    <div class="institutional-window" aria-hidden="true"><div class="institutional-window-bar"></div><div class="institutional-window-tile"></div><div class="institutional-window-tile"></div><div class="institutional-window-tile"></div></div>
    <div class="institutional-visual-copy">
      <div class="institutional-kicker">One council · One workspace</div>
      <h2>Your council, connected.</h2>
      <p>Organize documents, coordinate committees, and keep council work moving in one secure place.</p>
    </div>
  </aside>
</main>
  @if(in_array(app()->environment(), ['local', 'testing'], true) && config('demo.shortcuts') === true)
    <section class="institutional-test-accounts" aria-labelledby="test-accounts-title">
      <h2 id="test-accounts-title">Local test accounts</h2>
      <p class="demo-login-note">For local testing only. Choose an account to sign in.</p>
      <div class="demo-login" aria-label="One-click demo sign-in">
        @foreach(config('demo.shortcut_accounts', []) as $group => $accounts)
          <section>
            <h3 class="demo-login-group">{{ $group }}</h3>
            <ul class="demo-login-list">
              @foreach($accounts as $account)
                <li>
                  <form method="POST" action="{{ route('demo.login') }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ $account['email'] }}" />
                    <button class="demo-login-user" type="submit" aria-label="Sign in as {{ $account['name'] }}, {{ $account['role'] }}">
                      <span class="demo-login-avatar" aria-hidden="true">{{ $account['initials'] }}</span>
                      <span class="demo-login-identity"><strong>{{ $account['name'] }}</strong><span>{{ $account['role'] }}</span></span>
                    </button>
                  </form>
                </li>
              @endforeach
            </ul>
          </section>
        @endforeach
      </div>
    </section>
  @endif
</div>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
  document.getElementById('toggle-password')?.addEventListener('click', (event) => {
    const button = event.currentTarget;
    const password = document.getElementById(button.getAttribute('aria-controls'));
    const isVisible = password.type === 'text';

    password.type = isVisible ? 'password' : 'text';
    button.setAttribute('aria-pressed', String(!isVisible));
    button.textContent = isVisible ? 'Show' : 'Hide';
    button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
  });
</script>
@endsection
