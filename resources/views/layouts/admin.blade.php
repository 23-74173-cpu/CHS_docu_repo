@extends('layouts.base')

@section('body')
@php
  // Sidebar visibility mirrors the page policies (no policy changes here):
  // entries whose pages 403 for the current user are hidden. Documents,
  // Requests, Members and Administrator access require manageMembers;
  // Site content and Committees require SiteContent manage; Committee Requests
  // requires CommitteeRequest viewAny (all admins).
  $adminSections = [
    ['label' => 'Overview', 'items' => [
      ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
      ['label' => 'Analytics', 'icon' => 'chart', 'url' => route('admin.analytics'), 'active' => request()->routeIs('admin.analytics')],
    ]],
    ['label' => 'Work', 'items' => [
      ['label' => 'Documents', 'icon' => 'documents', 'url' => route('admin.documents'), 'active' => request()->routeIs('admin.documents*'), 'can' => ['manageMembers', \App\Models\User::class]],
      ['label' => 'Document requests', 'icon' => 'inbox', 'url' => route('admin.requests'), 'active' => request()->routeIs('admin.requests*'), 'badge' => $pendingRequests ?? 0, 'can' => ['viewAny', \App\Models\DocumentRequest::class]],
      ['label' => 'Committee requests', 'icon' => 'content', 'url' => route('admin.committee-requests'), 'active' => request()->routeIs('admin.committee-requests*', 'member.committee-requests.create'), 'can' => ['viewAny', \App\Models\CommitteeRequest::class]],
    ]],
    ['label' => 'People', 'items' => [
      ['label' => 'Members', 'icon' => 'members', 'url' => route('admin.members'), 'active' => request()->routeIs('admin.members*'), 'can' => ['manageMembers', \App\Models\User::class]],
      ['label' => 'Council roster', 'icon' => 'members', 'url' => route('council-roster.index'), 'active' => request()->routeIs('council-roster.*'), 'can' => ['manageMembers', \App\Models\User::class]],
      ['label' => 'Administrator access', 'icon' => 'profile', 'url' => route('admin.administrators'), 'active' => request()->routeIs('admin.administrators*'), 'can' => ['manageMembers', \App\Models\User::class]],
    ]],
    ['label' => 'Public site', 'items' => [
      ['label' => 'Site content', 'icon' => 'content', 'url' => route('admin.content'), 'active' => request()->routeIs('admin.content'), 'can' => ['manage', \App\Models\SiteContent::class]],
      ['label' => 'Committees', 'icon' => 'committees', 'url' => route('admin.committees'), 'active' => request()->routeIs('admin.committees*'), 'can' => ['manage', \App\Models\SiteContent::class]],
    ]],
    ['label' => 'Historical work', 'items' => [
      ['label' => 'Legacy requests', 'icon' => 'inbox', 'url' => route('guest-requests.index'), 'active' => request()->routeIs('guest-requests.*'), 'can' => ['viewAny', \App\Models\GuestRequest::class]],
    ]],
  ];
  if (auth()->user()?->isSuperAdmin()) {
    $adminSections[2]['items'][] = ['label' => 'Workflow authorities', 'icon' => 'profile', 'url' => route('admin.committee-workflow-authorities'), 'active' => request()->routeIs('admin.committee-workflow-authorities*')];
  }
  $adminSections = collect($adminSections)->map(function ($section) {
    $section['items'] = collect($section['items'] ?? [])->filter(function ($link) {
      return ! isset($link['can']) || auth()->user()?->can($link['can'][0], $link['can'][1]);
    })->values()->all();
    return $section;
  })->filter(fn ($section) => count($section['items'] ?? []) > 0)->values()->all();
@endphp
<x-app-shell
  brand="CHS SC · UIM"
  brand-role="Admin"
  nav-label="Admin navigation"
  :sections="$adminSections"
  :workspace="request()->routeIs('admin.documents*', 'admin.folders*')"
  :brand-url="route('admin.dashboard')"
  :logout-action="route('admin.logout')"
  logout-form-id="adminLogoutForm"
  :live-site-url="url('/')"
  :profile-url="route('admin.profile')"
  notifications
>
  @yield('content')
</x-app-shell>
@endsection
