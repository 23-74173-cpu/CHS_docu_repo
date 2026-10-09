@extends('layouts.base')

@section('body')
<div class="wrap" style="max-width:56rem">
  <div class="topbar">
    <a href="/" style="font-weight:600;text-decoration:none">CHS SC · UIM</a>
    <nav aria-label="Member">
      <a href="{{ route('member.dashboard') }}" class="{{ request()->routeIs('member.dashboard') ? 'active' : '' }}">Dashboard</a>
      <a href="{{ route('member.profile') }}" class="{{ request()->routeIs('member.profile') ? 'active' : '' }}">Profile</a>
      <form method="POST" action="{{ route('member.logout') }}" class="inline-form"
        data-confirm
        data-confirm-title="Log out?"
        data-confirm-message="You will need to sign in again to continue."
        data-confirm-action="Log out"
        data-confirm-variant="default">
        @csrf
        <button type="submit" style="opacity:.8">Log out</button>
      </form>
    </nav>
  </div>
  @if(session('status'))
    <div class="alert alert-ok" role="status">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-err" role="alert">
      <ul class="errors">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif
  @yield('content')
</div>
@endsection
