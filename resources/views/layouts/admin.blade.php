@extends('layouts.base')

@section('body')
@php
  $adminSections = [
    ['label' => 'Workspace', 'items' => [
      ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
      ['label' => 'Analytics', 'icon' => 'dashboard', 'url' => route('admin.analytics'), 'active' => request()->routeIs('admin.analytics')],
      ['label' => 'Documents', 'icon' => 'documents', 'url' => route('admin.documents'), 'active' => request()->routeIs('admin.documents*')],
      ['label' => 'Requests', 'icon' => 'inbox', 'url' => route('admin.requests'), 'active' => request()->routeIs('admin.requests*'), 'badge' => $pendingRequests ?? 0],
      ['label' => 'Submissions', 'icon' => 'content', 'url' => route('admin.committee-requests'), 'active' => request()->routeIs('admin.committee-requests*', 'member.committee-requests.create')],
    ]],
    ['label' => 'Publishing', 'items' => [
      ['label' => 'Site content', 'icon' => 'content', 'url' => route('admin.content'), 'active' => request()->routeIs('admin.content')],
      ['label' => 'Committees', 'icon' => 'committees', 'url' => route('admin.committees'), 'active' => request()->routeIs('admin.committees*')],
      ['label' => 'Preview draft', 'icon' => 'preview', 'url' => route('admin.preview'), 'active' => request()->routeIs('admin.preview')],
    ]],
    ['label' => 'People', 'items' => [
      ['label' => 'Members', 'icon' => 'members', 'url' => route('admin.members'), 'active' => request()->routeIs('admin.members*')],
      ['label' => 'Administrator access', 'icon' => 'profile', 'url' => route('admin.administrators'), 'active' => request()->routeIs('admin.administrators*')],
    ]],
  ];
  if (auth()->user()?->isSuperAdmin()) {
    $adminSections[2]['items'][] = ['label' => 'Workflow authorities', 'icon' => 'profile', 'url' => route('admin.committee-workflow-authorities'), 'active' => request()->routeIs('admin.committee-workflow-authorities*')];
  }
@endphp
<x-app-shell
  brand="CHS SC · UIM"
  brand-role="Admin"
  nav-label="Admin navigation"
  :sections="$adminSections"
  :logout-action="route('admin.logout')"
  logout-form-id="adminLogoutForm"
  :live-site-url="url('/')"
>
  @php($hasDraft = \App\Services\UimContent::hasUnpublishedChanges())
  @php($hasPlaceholder = \App\Services\UimContent::hasPlaceholderContent())
  @if($hasDraft || $hasPlaceholder)
    <div class="portal-alert-stack">
      @if($hasDraft)
        <div class="notice-bar" role="status">
          <x-icon name="content" />
          <p class="notice-bar__text"><strong>Draft waiting.</strong> <span>Review, then publish when ready.</span></p>
          <div class="notice-bar__actions">
            <a class="btn btn-small btn-quiet" href="{{ route('admin.preview') }}">Preview</a>
            <form method="POST" action="{{ route('admin.publish') }}" class="inline-form"
              data-confirm
              data-confirm-title="Publish to the live site?"
              data-confirm-message="All draft changes become visible to everyone on the public site."
              data-confirm-action="Publish"
              data-confirm-variant="default">
              @csrf
              <button class="btn btn-small btn-primary" type="submit">Publish</button>
            </form>
          </div>
        </div>
      @endif
      @if($hasPlaceholder)
        <div class="notice-warning" role="alert">
          <x-icon name="info" />
          <div><strong>Check placeholders before publishing.</strong><p>Some names still look like placeholders.</p></div>
        </div>
      @endif
    </div>
  @endif
  @yield('content')
</x-app-shell>
@endsection
