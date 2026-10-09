@extends('layouts.base')

@section('title', 'Member login')

@section('body')
<div class="wrap" style="max-width:28rem">
  <p style="font-weight:600">CHS SC · UIM</p>
  <h1 style="margin-top:1rem">Committee member login</h1>
  <p class="muted">Sign in to your committee workspace.</p>
  @if($errors->any())
    <div class="alert alert-err" role="alert">
      <ul class="errors">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif
  <form method="POST" action="{{ route('member.login.store') }}" class="card">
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
  <p class="muted" style="margin-top:1rem">Administrator? Use the <a href="{{ route('admin.login') }}">admin login</a>.</p>
</div>
@endsection
