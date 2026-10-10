@extends('layouts.base')

@section('body')
<div class="layout">
  <aside class="sidebar" aria-label="Admin navigation">
    <div class="brand">CHS SC · UIM admin</div>
    <nav class="side-links" aria-label="Admin sections">
      <a href="{{ route('admin.dashboard') }}" class="side-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><x-icon name="dashboard" />Dashboard</a>
      <a href="{{ route('admin.content') }}" class="side-link {{ request()->routeIs('admin.content') ? 'active' : '' }}"><x-icon name="content" />Site content</a>
      <a href="{{ route('admin.committees') }}" class="side-link {{ request()->routeIs('admin.committees*') ? 'active' : '' }}"><x-icon name="committees" />Committees</a>
      <a href="{{ route('admin.members') }}" class="side-link {{ request()->routeIs('admin.members*') ? 'active' : '' }}"><x-icon name="members" />Members</a>
      @if(Route::has('admin.documents'))
        <a href="{{ route('admin.documents') }}" class="side-link {{ request()->routeIs('admin.documents*') ? 'active' : '' }}"><x-icon name="documents" />Documents</a>
      @endif
      <a href="{{ route('admin.preview') }}" class="side-link" target="_blank" rel="noopener"><x-icon name="preview" />Preview draft</a>
      <a href="/" class="side-link" target="_blank" rel="noopener"><x-icon name="live" />View live site</a>
    </nav>
    <div class="sidebar-bottom">
      <form method="POST" action="{{ route('admin.logout') }}"
        data-confirm
        data-confirm-title="Log out?"
        data-confirm-message="You will need to sign in again to continue."
        data-confirm-action="Log out"
        data-confirm-variant="default">
        @csrf
        <button class="btn btn-quiet side-link" type="submit" style="width:100%;justify-content:center"><x-icon name="logout" />Log out</button>
      </form>
      <div class="sidebar-foot">
        <x-avatar :user="auth()->user()" size="sm" />
        <div class="who"><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->role }}</span></div>
      </div>
    </div>
  </aside>
  <div class="main">
    <x-topbar />
    <div class="wrap">
      <x-toast />
      @yield('content')
    </div>
  </div>
</div>
@endsection
