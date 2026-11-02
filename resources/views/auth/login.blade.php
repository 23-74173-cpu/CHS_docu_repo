@extends('layouts.base')

@php
  $portalHeading = ($portal ?? null) === 'admin'
      ? 'Administrator login'
      : ((($portal ?? null) === 'member') ? 'Committee member login' : 'Log in');
@endphp

@section('title', $portalHeading)

@section('body')
<div class="auth-wrap">
  <header class="auth-back-header"><a class="auth-back" href="/">← Back to site</a></header>
  <main id="main" class="auth-page">
  <div class="auth-card">
    <a class="auth-brand-link" href="/"><span class="auth-brand"><x-brand-logo size="xl" :priority="true" /><span class="auth-brand-text">CHS SC · UIM</span></span></a>
    <h1>{{ $portalHeading }}</h1>
    <p class="auth-context">For authorized CHS Student Council members only.</p>
    @if($errors->any())
      @if(str_contains($errors->first('email') ?? '', 'another device'))
        <div class="alert alert-notice" role="alert">
          <x-icon name="info" />
          <div><strong>Signed out on another device</strong><p>{{ $errors->first('email') }}</p></div>
        </div>
      @else
        <div class="alert alert-err" role="alert">
          <ul class="errors">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif
    @endif
    <form method="POST" action="{{ $action ?? route('login.store') }}">
      @csrf
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" />
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="auth-password-control">
          <input id="password" type="password" name="password" required autocomplete="current-password" />
          <button id="toggle-password" class="auth-password-toggle" type="button" aria-controls="password" aria-pressed="false">Show password</button>
        </div>
      </div>
      <div class="auth-stack">
        <button class="btn btn-primary" type="submit">Log in</button>
      </div>
    </form>
    <div class="auth-divider" aria-hidden="true">or</div>
    <div class="auth-stack">
      <a class="btn btn-outline" href="{{ route('google.redirect') }}">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.9-.1-1.5-.3-2.3H12v4.5h6.5c-.1 1.1-.8 2.7-2.4 3.8l-.1.1 3.5 2.7.2.1c2.2-2 3.6-5 3.6-8.9z"/><path fill="#34A853" d="M12 24c3.2 0 5.9-1.1 7.9-2.9l-3.8-2.9c-1 .7-2.4 1.2-4.1 1.2-3.1 0-5.8-2.1-6.8-5l-.1.1-3.6 2.8v.1C3.5 21.3 7.4 24 12 24z"/><path fill="#FBBC05" d="M5.2 14.4c-.2-.7-.4-1.5-.4-2.4s.1-1.7.4-2.4l-.1-.1-3.6-2.8-.1.1C.5 8.7 0 10.2 0 12s.5 3.3 1.4 4.7l3.8-2.3z"/><path fill="#EA4335" d="M12 4.7c1.8 0 3 .8 3.7 1.4l3.3-3.2C17.9 1.1 15.2 0 12 0 7.4 0 3.5 2.7 1.4 6.8l3.8 2.9c1-2.9 3.7-5 6.8-5z"/></svg>
        Continue with Google
      </a>
    </div>
    @if(in_array(app()->environment(), ['local', 'testing'], true) && config('demo.shortcuts') === true)
      <div class="auth-divider" aria-hidden="true">demo shortcuts</div>
      <div class="demo-login" aria-label="One-click demo sign-in">
        <p class="demo-login-note">Local demonstration only. Pick an account to sign in instantly — no password needed here and none is shown.</p>
        @foreach(config('demo.shortcut_accounts', []) as $group => $accounts)
          <p class="demo-login-group">{{ $group }}</p>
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
        @endforeach
      </div>
    @endif
  </main>
  </div>
</div>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
  document.getElementById('toggle-password')?.addEventListener('click', (event) => {
    const button = event.currentTarget;
    const password = document.getElementById(button.getAttribute('aria-controls'));
    const isVisible = password.type === 'text';

    password.type = isVisible ? 'password' : 'text';
    button.setAttribute('aria-pressed', String(!isVisible));
    button.textContent = isVisible ? 'Show password' : 'Hide password';
  });
</script>
@endsection
