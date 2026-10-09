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
<div class="auth-page">
  <div class="auth-card">
    <span class="auth-brand"><span class="auth-mark" aria-hidden="true">CHS</span> CHS SC · UIM</span>
    <h1>{{ $portalHeading }}</h1>
    <p class="muted">{{ $portalSub }}</p>
    @if($errors->any())
      <div class="alert alert-err" role="alert">
        <ul class="errors">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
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
      <div class="actions">
        <button class="btn btn-primary" type="submit">Log in</button>
        <a class="btn btn-quiet" href="/">Back to site</a>
      </div>
    </form>
  </div>
</div>
@endsection
