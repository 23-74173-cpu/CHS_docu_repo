@extends('layouts.base')

@section('body')
<x-app-shell
  brand="CHS SC · UIM"
  nav-label="Member navigation"
  :sections="[
    ['label' => 'Workspace', 'items' => [
      ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => route('member.dashboard'), 'active' => request()->routeIs('member.dashboard')],
      ['label' => 'Documents', 'icon' => 'documents', 'url' => route('member.documents'), 'active' => request()->routeIs('member.documents*')],
      ['label' => 'Requests', 'icon' => 'inbox', 'url' => route('member.requests'), 'active' => request()->routeIs('member.requests*'), 'badge' => $pendingRequests ?? 0],
    ]],
    ['label' => 'Account', 'items' => [
      ['label' => 'Profile', 'icon' => 'profile', 'url' => route('member.profile'), 'active' => request()->routeIs('member.profile*')],
      ['label' => 'View public site', 'icon' => 'live', 'url' => url('/'), 'active' => false, 'blank' => true],
    ]],
  ]"
  :logout-action="route('member.logout')"
  logout-form-id="logoutForm"
  :profile-url="route('member.profile')"
  profile-dropdown
  notifications
>
  @yield('content')
</x-app-shell>
@endsection
