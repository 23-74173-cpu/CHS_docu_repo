@extends('layouts.base')

@section('title', 'Admin login')

@section('body')
<div class="auth-page">
  <div class="auth-card">
    <span class="auth-brand"><span class="auth-mark" aria-hidden="true">CHS</span> CHS SC · UIM</span>
    <h1>Administrator login</h1>
    <p class="muted">Manage landing-page content, committees, and member accounts.</p>
    @if($errors->any())
      <div class="alert alert-err" role="alert">
        <ul class="errors">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif
    <form method="POST" action="{{ route('admin.login.store') }}" class="card" style="text-align:left">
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
    <p class="muted auth-foot">Members and administrators can also use the <a href="{{ route('login') }}">unified login</a>.</p>
  </div>
</div>
@endsection
