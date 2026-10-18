@props([
  'brand' => 'CHS SC · UIM',
  'brandRole' => null,
  'navLabel' => 'Sections',
  'links' => [],
  'sections' => [],
  'logoutAction' => '#',
  'logoutFormId' => 'logoutForm',
  'profileUrl' => null,
  'liveSiteUrl' => null,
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
    <div class="sidebar-head">
      <div class="brand"><x-brand-logo size="md" /><span class="brand-copy"><span class="brand-full">{{ $brand }}</span>@if($brandRole)<span class="brand-role">{{ $brandRole }}</span>@endif</span></div>
      <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close navigation"><x-icon name="x" /></button>
    </div>
    <nav class="side-links" aria-label="{{ $navLabel }} sections">
      @foreach($sections ?: [['label' => null, 'items' => $links]] as $section)
        @if(!empty($section['label']))
          <p class="nav-section-label">{{ $section['label'] }}</p>
        @endif
        @foreach($section['items'] ?? [] as $link)
        <a href="{{ $link['url'] }}" title="{{ $link['label'] }}" aria-label="{{ $link['label'] }}"
          class="side-link {{ !empty($link['active']) ? 'active' : '' }}"
          @if(!empty($link['active'])) aria-current="page" @endif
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
        <button class="btn btn-quiet side-link" type="submit" title="Log out" aria-label="Log out"><x-icon name="logout" /><span class="side-label">Log out</span></button>
      </form>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>
  <div class="main">
    @php
      $activeSection = collect($sections)->first(fn (array $section): bool => collect($section['items'] ?? [])->contains(fn (array $link): bool => !empty($link['active'])));
      $activeLink = collect($activeSection['items'] ?? [])->first(fn (array $link): bool => !empty($link['active']));
    @endphp
    <x-topbar
      :profile-url="$profileUrl"
      :live-site-url="$liveSiteUrl"
      :logout-action="$logoutAction"
      :notifications="$notifications"
      :section-label="$activeSection['label'] ?? null"
      :page-label="$activeLink['label'] ?? 'Workspace'"
    >
      {{ $topbarContext ?? '' }}
    </x-topbar>
    <main id="main" class="wrap{{ (request()->routeIs('admin.*', 'council-roster.*') || (request()->routeIs('guest-requests.*') && auth()->user()?->isAdmin())) ? ' admin-wrap' : (request()->routeIs('admin.documents*', 'member.documents*') ? ' wrap-wide' : '') }}">
      <x-toast />
      {{ $slot }}
    </main>
  </div>
  <x-quick-actions />
</div>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(function () {
  var pending = false;

  function mountSectionSearch() {
    pending = false;
    var mount = document.querySelector('.topbar-search-slot');
    var search = document.querySelector('.main .wrap [data-page-search]');
    if (!mount || !search) return;
    if (search.parentElement !== mount) mount.replaceChildren(search);
    var source = search.closest('[data-page-search-source]');
    if (source) source.remove();
    search.dataset.pageSearchMounted = 'true';
  }

  function scheduleMount() {
    if (pending) return;
    pending = true;
    window.requestAnimationFrame(mountSectionSearch);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountSectionSearch, { once: true });
  } else {
    mountSectionSearch();
  }
  window.addEventListener('pageshow', scheduleMount);

  if ('MutationObserver' in window) {
    var observer = new MutationObserver(scheduleMount);
    var shell = document.querySelector('.main');
    if (shell) observer.observe(shell, { childList: true, subtree: true });
  }
})();
</script>
