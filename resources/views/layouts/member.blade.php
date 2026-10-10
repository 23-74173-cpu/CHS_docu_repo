@extends('layouts.base')

@section('body')
<div class="layout">
  <aside class="sidebar" aria-label="Member navigation">
    <div class="brand">CHS SC · UIM</div>
    <nav class="side-links" aria-label="Member sections">
      <a href="{{ route('member.dashboard') }}" title="Dashboard" class="side-link {{ request()->routeIs('member.dashboard') ? 'active' : '' }}"><x-icon name="dashboard" />Dashboard</a>
      @if(Route::has('member.documents'))
        <a href="{{ route('member.documents') }}" title="Documents" class="side-link {{ request()->routeIs('member.documents*') ? 'active' : '' }}"><x-icon name="documents" />Documents</a>
      @endif
      <a href="{{ route('member.profile') }}" title="Profile" class="side-link {{ request()->routeIs('member.profile*') ? 'active' : '' }}"><x-icon name="profile" />Profile</a>
      <a href="/" title="View public site" class="side-link" target="_blank" rel="noopener"><x-icon name="live" />View public site</a>
    </nav>
    <div class="sidebar-bottom">
      <form id="logoutForm" method="POST" action="{{ route('member.logout') }}"
        data-confirm
        data-confirm-title="Log out?"
        data-confirm-message="You will need to sign in again to continue."
        data-confirm-action="Log out"
        data-confirm-variant="default">
        @csrf
        <button class="btn btn-quiet side-link" type="submit" title="Log out" style="width:100%;justify-content:center"><x-icon name="logout" />Log out</button>
      </form>
    </div>
  </aside>
  <div class="main">
    <x-topbar :profile-url="route('member.profile')" dropdown="true" logout-form-id="logoutForm" />
    <div class="wrap">
      <x-toast />
      @yield('content')
    </div>
  </div>
</div>
@endsection
