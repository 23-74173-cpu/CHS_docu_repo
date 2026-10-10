@extends('layouts.base')

@php
  $portalHeading = ($portal ?? null) === 'admin'
      ? 'Administrator login'
      : ((($portal ?? null) === 'member') ? 'Committee member login' : 'Log in');
  $portalSub = ($portal ?? null) === 'admin'
      ? 'Manage landing-page content, committees, and member accounts.'
      : ((($portal ?? null) === 'member') ? 'Sign in to your committee workspace.' : 'One login for committee members and administrators.');
@endphp

@section('title', $portalHeading)

@section('body')
<div class="auth-wrap">
  <a class="auth-back" href="/">← Back to site</a>
  <div class="auth-page">
  <div class="auth-card">
    <a class="auth-brand-link" href="/" aria-label="Back to the public site"><span class="auth-brand"><span class="auth-mark" aria-hidden="true">CHS</span> CHS SC · UIM</span></a>
    <h1>{{ $portalHeading }}</h1>
    <p class="muted">{{ $portalSub }}</p>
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
        <input id="password" type="password" name="password" required autocomplete="current-password" />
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
    <p class="muted" style="margin-top:.6rem">School accounts only ({{ implode(', ', config('auth-google.allowed_domains', [])) }}).</p>
  </div>
  </div>
</div>
@endsection
