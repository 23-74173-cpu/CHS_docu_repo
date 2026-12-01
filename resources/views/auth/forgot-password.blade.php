@extends('layouts.base')

@section('title', 'Reset your password')

@section('body')
<div class="institutional-login-stage">
  <main id="main" class="institutional-login">
    <section class="institutional-form-side" aria-labelledby="recovery-title">
      <div class="institutional-form">
        <a class="institutional-back" href="{{ route('login') }}"><span aria-hidden="true">←</span> Back to login</a>
        <a class="institutional-brand" href="{{ route('home') }}"><x-brand-logo size="lg" /><span>CHS SC · UIM</span></a>
        <h1 id="recovery-title">Reset your password.</h1>
        <p class="institutional-subtitle">Enter your verified account email. If eligible, we’ll send a short-lived reset link.</p>
        @if(session('status'))<div class="alert alert-notice" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())
          <div class="alert alert-err" role="alert"><ul class="errors">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('password.email') }}">
          @csrf
          <div class="field">
            <label for="email">Email address</label>
            <div class="institutional-input">
              <span class="institutional-input-icon" aria-hidden="true"><x-icon name="mail" /></span>
              <input id="email" type="email" inputmode="email" name="email" value="{{ old('email') }}" required autocomplete="email" @if($errors->has('email')) aria-invalid="true" @endif />
            </div>
          </div>
          <button class="institutional-primary" type="submit">Send reset link <span aria-hidden="true">→</span></button>
        </form>
        <p class="institutional-footnote">Accounts without verified email should contact an administrator for assistance.</p>
      </div>
    </section>
    <aside class="institutional-visual" aria-label="Council workspace">
      <div class="institutional-visual-copy"><div class="institutional-kicker">One council · One workspace</div><h2>Your council, connected.</h2><p>Use a verified address to recover access to your council workspace.</p></div>
    </aside>
  </main>
</div>
@endsection
