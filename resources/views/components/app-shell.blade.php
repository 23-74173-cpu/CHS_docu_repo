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
  'workspace' => false,
  'brandUrl' => null,
])
{{--
  Shared sidebar shell for the admin and member layouts.
  - Desktop (>=1024px): sidebar toggles between full width and an icon-only
    rail via the hamburger in x-topbar (see public/js/sidebar.js).
  - Mobile (<1024px): sidebar is an off-canvas drawer with a backdrop.
  Labels live in .side-label spans so the rail can hide them; every link
  also carries title + aria-label for tooltips and screen readers.

  Workspace mode (Documents pages only): the persistent sidebar is replaced
  by a compact topbar (menu button + section context) and an accessible
  UIM navigation dialog owned by the shared modal runtime. It reuses the
  exact same authorized $sections/$links payload, so the menu can never
  expose more than the sidebar does. Other UIM pages keep the sidebar.
--}}
<div class="layout">
@if(! $workspace)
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
      @php
        $shellUser = auth()->user();
      @endphp
      @if($shellUser)
        <div class="sidebar-profile" title="{{ $shellUser->name }}">
          <x-avatar :user="$shellUser" size="sm" />
          <span class="sidebar-profile-copy">
            <span class="sidebar-profile-name">{{ $shellUser->name }}</span>
            <span class="sidebar-profile-role">{{ $shellUser->isAdmin() ? 'Administrator' : 'Member' }}</span>
          </span>
          @if($profileUrl)
            <a class="sidebar-profile-link" href="{{ $profileUrl }}" title="Open profile" aria-label="Open profile"><x-icon name="profile" /></a>
          @elseif($liveSiteUrl)
            <a class="sidebar-profile-link" href="{{ $liveSiteUrl }}" target="_blank" rel="noopener" title="View published site" aria-label="View published site"><x-icon name="live" /></a>
          @endif
        </div>
      @endif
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
@endif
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
      :workspace="$workspace"
      :brand-url="$brandUrl"
    >
      {{ $topbarContext ?? '' }}
    </x-topbar>
    <main id="main" class="wrap{{ (request()->routeIs('admin.*', 'council-roster.*') || (request()->routeIs('guest-requests.*') && auth()->user()?->isAdmin())) ? ' admin-wrap' : (request()->routeIs('admin.documents*', 'member.documents*') ? ' wrap-wide' : '') }}">
      <x-toast />
      {{ $slot }}
    </main>
  </div>
  <script nonce="{{ request()->attributes->get('csp_nonce') }}">
  (function () {
    var pending = false;
    var rootSequence = 0;
    function mountTopbarControls() {
      pending = false;
      var target = document.querySelector('[data-topbar-contextual]');
      var root = document.querySelector('.main .wrap');
      if (!target || !root) return;
      var incomingControls = root.querySelectorAll('[data-topbar-control]');
      var rootId = root.getAttribute('data-topbar-root-id');
      if (!rootId) {
        rootId = 'topbar-root-' + (++rootSequence);
        root.setAttribute('data-topbar-root-id', rootId);
      }
      function controlKey(control) {
        if (control.matches('[data-page-search-source]')) return 'search';
        if (control.matches('[data-filter-panel]')) return 'filter';
        if (control.matches('.topbar-sort-menu')) return 'sort';
        return null;
      }
      target.querySelectorAll('[data-topbar-mounted]').forEach(function (control) {
        if (Array.prototype.indexOf.call(incomingControls, control) !== -1) return;
        var owner = control.getAttribute('data-topbar-owner');
        var key = controlKey(control);
        var hasIncomingReplacement = key && Array.prototype.some.call(incomingControls, function (incoming) {
          return controlKey(incoming) === key;
        });
        if (owner !== rootId || hasIncomingReplacement) control.remove();
      });
      Array.prototype.forEach.call(root.querySelectorAll('[data-topbar-control]'), function (control) {
        control.setAttribute('data-topbar-owner', rootId);
        if (control.parentElement !== target) target.appendChild(control);
        control.setAttribute('data-topbar-mounted', '');
        var searchInput = control.matches('[data-page-search-source]') ? control.querySelector('input[type="search"]') : null;
        if (searchInput && searchInput.value) control.setAttribute('data-search-open', '');
        if (control.matches('[data-filter-panel]')) {
          var toggle = control.querySelector('[data-filter-toggle]');
          if (toggle && !control.hasAttribute('data-topbar-ready')) {
            control.setAttribute('data-collapsed', '');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Show options');
            control.setAttribute('data-topbar-ready', '1');
          }
        }
      });
      target.querySelectorAll('.topbar-sort-menu').forEach(function (menu) {
        var slot = target.querySelector('[data-topbar-sort-slot]');
        if (slot && menu.parentElement !== slot) slot.appendChild(menu);
      });
      if (window.UIMFilterToggle) {
        window.UIMFilterToggle.init(target);
        target.querySelectorAll('[data-filter-panel]').forEach(window.UIMFilterToggle.sync);
      }
    }
    function scheduleMount() {
      if (pending) return;
      pending = true;
      window.requestAnimationFrame(mountTopbarControls);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountTopbarControls, { once: true });
    else mountTopbarControls();
    window.addEventListener('pageshow', scheduleMount);
    if ('MutationObserver' in window) {
      var shell = document.querySelector('.main');
      if (shell) new MutationObserver(scheduleMount).observe(shell, { childList: true, subtree: true });
    }
  })();
  </script>
  @if($workspace)
  <x-modal id="workspaceNavModal" title="UIM navigation" size="default" body-class="workspace-nav-body">
    <nav class="workspace-nav" aria-label="UIM sections">
      @foreach($sections ?: [['label' => null, 'items' => $links]] as $section)
        @if(!empty($section['label']))
          <p class="workspace-nav-label">{{ $section['label'] }}</p>
        @endif
        <ul class="workspace-nav-list">
          @foreach($section['items'] ?? [] as $link)
            <li>
              <a href="{{ $link['url'] }}"
                class="workspace-nav-link{{ !empty($link['active']) ? ' is-active' : '' }}"
                @if(!empty($link['active'])) aria-current="page" @endif
                @if(!empty($link['blank'])) target="_blank" rel="noopener" @endif>
                <x-icon :name="$link['icon']" /><span class="workspace-nav-text">{{ $link['label'] }}</span>@if(!empty($link['badge']))<span class="nav-badge" aria-label="{{ $link['badge'] }} pending">{{ $link['badge'] > 99 ? '99+' : $link['badge'] }}</span>@endif
              </a>
            </li>
          @endforeach
        </ul>
      @endforeach
    </nav>
  </x-modal>
  @endif
  @unless($workspace)
    <x-quick-actions />
  @endunless
</div>
