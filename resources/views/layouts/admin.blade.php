@extends('layouts.base')

@section('body')
<x-app-shell
  brand="CHS SC · UIM admin"
  nav-label="Admin navigation"
  :links="[
    ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
    ['label' => 'Site content', 'icon' => 'content', 'url' => route('admin.content'), 'active' => request()->routeIs('admin.content')],
    ['label' => 'Committees', 'icon' => 'committees', 'url' => route('admin.committees'), 'active' => request()->routeIs('admin.committees*')],
    ['label' => 'Members', 'icon' => 'members', 'url' => route('admin.members'), 'active' => request()->routeIs('admin.members*')],
    ['label' => 'Documents', 'icon' => 'documents', 'url' => route('admin.documents'), 'active' => request()->routeIs('admin.documents*')],
    ['label' => 'Requests', 'icon' => 'inbox', 'url' => route('admin.requests'), 'active' => request()->routeIs('admin.requests*'), 'badge' => $pendingRequests ?? 0],
    ['label' => 'Preview draft', 'icon' => 'preview', 'url' => route('admin.preview'), 'active' => request()->routeIs('admin.preview')],
    ['label' => 'View live site', 'icon' => 'live', 'url' => url('/'), 'active' => false, 'blank' => true],
  ]"
  :logout-action="route('admin.logout')"
  logout-form-id="adminLogoutForm"
  profile-dropdown
>
  @yield('content')
</x-app-shell>
@endsection
