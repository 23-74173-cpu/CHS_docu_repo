@extends('layouts.base')

@section('body')
<div class="layout">
  <aside class="sidebar" aria-label="Admin navigation">
    <div class="brand">CHS SC · UIM admin</div>
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
    <a href="{{ route('admin.content') }}" class="{{ request()->routeIs('admin.content') ? 'active' : '' }}">Site content</a>
    <a href="{{ route('admin.committees') }}" class="{{ request()->routeIs('admin.committees*') ? 'active' : '' }}">Committees</a>
    <a href="{{ route('admin.members') }}" class="{{ request()->routeIs('admin.members*') ? 'active' : '' }}">Members</a>
    <a href="{{ route('admin.preview') }}" target="_blank" rel="noopener">Preview draft</a>
    <a href="/" target="_blank" rel="noopener">View live site</a>
    <form method="POST" action="{{ route('admin.logout') }}" style="margin-top:.5rem"
      data-confirm
      data-confirm-title="Log out?"
      data-confirm-message="You will need to sign in again to continue."
      data-confirm-action="Log out"
      data-confirm-variant="default">
      @csrf
      <button class="btn btn-quiet" type="submit" style="width:100%;justify-content:center">Log out ({{ auth()->user()->name }})</button>
    </form>
  </aside>
  <div class="main">
    <div class="wrap">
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
  </div>
</div>
@endsection
