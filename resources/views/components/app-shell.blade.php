@props([
  'brand' => 'CHS SC · UIM',
  'navLabel' => 'Sections',
  'links' => [],
  'sections' => [],
  'logoutAction' => '#',
  'logoutFormId' => 'logoutForm',
  'profileUrl' => null,
  'profileDropdown' => false,
  'notifications' => false,
])
{{--
  Shared sidebar shell for the admin and member layouts.
  - Desktop (>=1024px): sidebar toggles between full width and an icon-only
    rail via the hamburger in x-topbar (see public/js/sidebar.js).
  - Mobile (<1024px): sidebar is an off-canvas drawer with a backdrop.
  Labels live in .side-label spans so the rail can hide them; every link
  also carries title + aria-label for tooltips and screen readers.
--}}
<div class="layout">
  <aside class="sidebar" id="appSidebar" aria-label="{{ $navLabel }}">
    <div class="brand"><span class="brand-full">{{ $brand }}</span><span class="brand-mark" aria-hidden="true"><span class="auth-mark">CHS</span></span></div>
    <nav class="side-links" aria-label="{{ $navLabel }} sections">
      @foreach($sections ?: [['label' => null, 'items' => $links]] as $section)
        @if(!empty($section['label']))
          <p class="nav-section-label">{{ $section['label'] }}</p>
        @endif
        @foreach($section['items'] ?? [] as $link)
        <a href="{{ $link['url'] }}" title="{{ $link['label'] }}" aria-label="{{ $link['label'] }}"
          class="side-link {{ !empty($link['active']) ? 'active' : '' }}"
          @if(!empty($link['blank'])) target="_blank" rel="noopener" @endif><x-icon :name="$link['icon']" /><span class="side-label">{{ $link['label'] }}</span>@if(!empty($link['badge']))<span class="nav-badge" aria-label="{{ $link['badge'] }} pending">{{ $link['badge'] > 99 ? '99+' : $link['badge'] }}</span>@endif</a>
        @endforeach
      @endforeach
    </nav>
    <div class="sidebar-bottom">
      <form id="{{ $logoutFormId }}" method="POST" action="{{ $logoutAction }}"
        data-confirm
        data-confirm-title="Log out?"
        data-confirm-message="You will need to sign in again to continue."
        data-confirm-action="Log out"
        data-confirm-variant="default">
        @csrf
        <button class="btn btn-quiet side-link" type="submit" title="Log out" aria-label="Log out" style="width:100%;justify-content:center"><x-icon name="logout" /><span class="side-label">Log out</span></button>
      </form>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>
  <div class="main">
    <x-topbar :profile-url="$profileUrl" :dropdown="$profileDropdown" :logout-form-id="$logoutFormId" :notifications="$notifications" />
    <div class="wrap{{ request()->routeIs('admin.documents*', 'member.documents*') ? ' wrap-wide' : '' }}">
      <x-toast />
      {{ $slot }}
    </div>
  </div>
</div>
