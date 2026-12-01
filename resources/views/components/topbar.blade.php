@props([
  'profileUrl' => null,
  'liveSiteUrl' => null,
  'logoutAction' => '#',
  'notifications' => false,
  'sectionLabel' => null,
  'pageLabel' => 'Workspace',
  'workspace' => false,
  'brandUrl' => null,
])
{{--
  Account top bar: notification bell + user chip.
  - The bell renders ONLY where it is wired to real data (notifications=true,
    member and admin layouts, fed by the PortalIndicators view composer). It is
    deliberately hidden elsewhere: an unwired bell that always says
    "caught up" would be decoration, not information.
  - The user chip is always a <button> opening a keyboard-accessible menu:
    Profile (editable for members, read-only for admins), View published site
    (admin only), and Sign out
    (its own POST form with CSRF, guarded by the shared confirm modal).
    The chip shows a first name on desktop and an avatar on narrow screens.
--}}
@php
  $alerts = $shareAlerts ?? collect();
  $bellItems = isset($bellNotifications) && $bellNotifications instanceof \Illuminate\Support\Collection ? $bellNotifications : collect();
  $bellCount = $bellUnreadCount ?? $bellItems->count();
  $chipUser = auth()->user();
  $firstName = preg_split('/\s+/u', trim($chipUser->name ?? ''), 2)[0] ?: 'Account';
@endphp
<header class="topbar-main" aria-label="Application toolbar">
  <div class="topbar-left">
    @if($workspace)
    {{-- Documents keep the existing UIM navigation dialog as their global menu. --}}
    <x-ui.icon-button icon="menu" label="Open UIM navigation" data-open-modal="workspaceNavModal" aria-haspopup="dialog" />
    @else
    <x-ui.icon-button icon="menu" label="Collapse sidebar" id="sidebarToggle" aria-expanded="true" aria-controls="appSidebar" />
    @endif
    @if($brandUrl)
      <a class="topbar-brand" href="{{ $brandUrl }}" aria-label="CHS SC · UIM dashboard">
        @if($workspace)
          <x-brand-logo size="sm" />
        @else
          <span class="topbar-logo"><x-brand-logo size="sm" /></span>
        @endif
        <span>CHS SC · UIM</span>
      </a>
    @endif
  </div>
  <div class="topbar-right">
  <div class="topbar-contextual" role="group" data-topbar-contextual aria-label="Page controls"></div>
  @if(trim((string) $slot) !== '')
    <div class="topbar-workspace">{{ $slot }}</div>
  @endif
  @if($chipUser)
  @if($workspace)
    <button type="button" class="icon-btn" id="documentFilterTrigger" data-document-filter-trigger aria-label="Filters and view options" title="Filters and view options" aria-haspopup="dialog" aria-expanded="false" aria-controls="documentViewOptions" hidden><x-icon name="sliders" /></button>
  @endif
  @if($notifications)
  <div class="notif-wrap">
    <button type="button" class="icon-btn" id="notifBtn" aria-expanded="false" aria-controls="notifPanel" aria-label="Notifications{{ $bellCount ? ', '.$bellCount.' unread' : '' }}">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
      @if($bellCount)
        <span class="notif-dot" aria-hidden="true">{{ $bellCount > 5 ? '5+' : $bellCount }}</span>
      @endif
    </button>
    <div class="notif-panel" id="notifPanel" role="dialog" aria-modal="false" aria-labelledby="notifTitle" hidden>
       <strong id="notifTitle" class="notif-title">Notifications</strong>
      @if($bellItems->count())
        <ul class="notif-list">
          @foreach($bellItems as $item)
            <li>
              @php($notificationUrl = \App\Support\NotificationLinks::local($item->data['url'] ?? null))
              @if($notificationUrl)<a href="{{ $notificationUrl }}">@else<div class="notification-summary">@endif
                <strong>{{ $item->data['title'] ?? 'Notification' }}</strong>
                <span class="muted">{{ $item->data['body'] ?? '' }} · {{ $item->created_at->diffForHumans() }}</span>
              @if($notificationUrl)</a>@else</div>@endif
               <form method="POST" action="{{ route('notifications.read', $item) }}" class="notification-read-form">
                @csrf
                 <button type="submit" class="btn btn-ghost btn-small">Mark as read</button>
              </form>
            </li>
          @endforeach
        </ul>
        <form method="POST" action="{{ route('notifications.read-all') }}" style="margin-top:.6rem">
          @csrf
          <button type="submit" class="btn btn-small btn-quiet">Mark all as read</button>
        </form>
      @else
        <x-ui.empty-state icon="check-circle" title="You're all caught up — no new notifications." variant="modal" size="sm" />
      @endif
      <a class="notification-history-link" href="{{ route('notifications.index') }}">View all notifications<x-icon name="chevron-right" /></a>
    </div>
  </div>
  @endif
  <div class="notif-wrap{{ $workspace ? '' : ' topbar-profile' }}">
    {{-- The name comes from the visible first name plus hidden context (WCAG 2.5.3 label in name). --}}
    <button type="button" class="profile-chip" id="profileBtn" aria-expanded="false" aria-haspopup="menu" aria-controls="profileMenu">
      <x-avatar :user="$chipUser" size="sm" />
      <span class="who"><strong>{{ $firstName }}</strong></span><span class="visually-hidden">: account menu for {{ $chipUser->name }}</span>
    </button>
    <div class="notif-panel profile-menu" id="profileMenu" role="menu" aria-label="Account menu" hidden>
      @if($profileUrl)
        <a href="{{ $profileUrl }}" role="menuitem" class="menu-item"><x-icon name="profile" />Profile</a>
      @endif
      @if($liveSiteUrl)
        <a href="{{ $liveSiteUrl }}" role="menuitem" class="menu-item" target="_blank" rel="noopener"><x-icon name="live" />View published site</a>
      @endif
      <button type="button" role="menuitem" class="menu-item" data-open-modal="uimHelpCenter" aria-haspopup="dialog"><x-icon name="info" />Help center</button>
      <form method="POST" action="{{ $logoutAction }}"
        data-confirm
        data-confirm-title="Log out?"
        data-confirm-message="You will need to sign in again to continue."
        data-confirm-action="Log out"
        data-confirm-variant="default">
        @csrf
        <button type="submit" role="menuitem" class="menu-item" id="profileLogout"><x-icon name="logout" />Log out</button>
      </form>
    </div>
  </div>
  @endif
  </div>
</header>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(function () {
  function wire(btnId, panelId, onPick) {
    var btn = document.getElementById(btnId);
    var panel = document.getElementById(panelId);
    if (!btn || !panel) return null;
    function close(refocus) {
      panel.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
      if (refocus) btn.focus();
    }
    function items() {
      return Array.prototype.slice.call(panel.querySelectorAll('a[href], button'));
    }
    btn.addEventListener('click', function () {
      var willOpen = panel.hidden;
      close();
      if (willOpen) { panel.hidden = false; btn.setAttribute('aria-expanded', 'true'); }
    });
    // Menu-button keyboard contract (WAI-ARIA): Esc closes even when focus
    // is still on the button; ArrowDown/ArrowUp open the menu and land on
    // the first/last item. Arrow navigation inside the panel is wired below.
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        if (!panel.hidden) { e.preventDefault(); close(true); }
      } else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && document.activeElement === btn) {
        e.preventDefault();
        if (panel.hidden) btn.click();
        var list = items();
        if (list.length) (e.key === 'ArrowDown' ? list[0] : list[list.length - 1]).focus();
      }
    });
    document.addEventListener('click', function (e) {
      if (!panel.hidden && !e.target.closest('#' + panelId) && !e.target.closest('#' + btnId)) close();
    });
    panel.addEventListener('keydown', function (e) {
      var list = items();
      var i = list.indexOf(document.activeElement);
      if (e.key === 'Escape') { close(true); }
      else if (e.key === 'ArrowDown') { e.preventDefault(); (list[i + 1] || list[0]).focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); (list[i - 1] || list[list.length - 1]).focus(); }
    });
    if (onPick) panel.addEventListener('click', function (e) { if (e.target.closest('[data-pick]')) onPick(); });
    return { close: close };
  }
  wire('notifBtn', 'notifPanel');
  wire('profileBtn', 'profileMenu');
})();
</script>
