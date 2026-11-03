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
    currently the member area, fed by the shareAlerts view composer). It is
    deliberately hidden elsewhere: an unwired bell that always says
    "caught up" would be decoration, not information.
  - The user chip is always a <button> opening a keyboard-accessible menu:
    Profile (member only), View published site (admin only), and Sign out
    (its own POST form with CSRF, guarded by the shared confirm modal).
    The role line hides when it duplicates the name (case-insensitive).
--}}
@php($alerts = $shareAlerts ?? collect())
@php($bellItems = isset($bellNotifications) && $bellNotifications instanceof \Illuminate\Support\Collection ? $bellNotifications : collect())
@php($bellCount = $bellUnreadCount ?? $bellItems->count())
@php($chipUser = auth()->user())
@php($chipRole = $chipUser->role ?? '')
@php($showChipRole = !str_ends_with(strtolower(trim($chipUser->name ?? '')), strtolower(trim($chipRole))))
<header class="topbar-main" aria-label="Application toolbar">
  <div class="topbar-left">
    @if($workspace)
    {{-- Workspace shell (Documents pages): no sidebar to collapse — the
         button is the entry point of the accessible UIM navigation dialog,
         and the compact brand links back to the portal dashboard. --}}
    <button type="button" class="icon-btn" data-open-modal="workspaceNavModal" aria-haspopup="dialog" aria-label="Open UIM navigation">
      <x-icon name="menu" />
    </button>
    @if($brandUrl)<a class="workspace-brand" href="{{ $brandUrl }}" aria-label="UIM home"><x-brand-logo size="sm" /></a>@endif
    @else
    <button type="button" class="icon-btn" id="sidebarToggle" aria-expanded="true" aria-controls="appSidebar" aria-label="Collapse sidebar">
      <x-icon name="menu" />
    </button>
    @endif
    <div class="topbar-context" role="group" aria-label="Current location">
      @if($sectionLabel)<span class="topbar-section">{{ $sectionLabel }}</span>@endif
      <strong class="topbar-title">{{ $pageLabel }}</strong>
    </div>
  </div>
  <div class="topbar-right">
  <div class="topbar-contextual" role="group" data-topbar-contextual aria-label="Page controls"></div>
  @if(trim((string) $slot) !== '')
    <div class="topbar-workspace">{{ $slot }}</div>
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
              <a href="{{ $item->data['url'] ?? '#' }}">
                <strong>{{ $item->data['title'] ?? 'Notification' }}</strong>
                <span class="muted">{{ $item->data['body'] ?? '' }} · {{ $item->created_at->diffForHumans() }}</span>
              </a>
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
    </div>
  </div>
  @endif
  <div class="notif-wrap{{ $workspace ? '' : ' topbar-profile' }}">
    <button type="button" class="profile-chip" id="profileBtn" aria-expanded="false" aria-haspopup="menu" aria-controls="profileMenu">
      <x-avatar :user="$chipUser" size="sm" />
      <span class="who"><strong>{{ $chipUser->name }}</strong>@if($showChipRole)<span>{{ ucfirst($chipRole) }}</span>@endif</span>
    </button>
    <div class="notif-panel profile-menu" id="profileMenu" role="menu" aria-label="Account menu" hidden>
      @if($profileUrl)
        <a href="{{ $profileUrl }}" role="menuitem" class="menu-item"><x-icon name="profile" />Profile</a>
      @endif
      @if($liveSiteUrl)
        <a href="{{ $liveSiteUrl }}" role="menuitem" class="menu-item" target="_blank" rel="noopener"><x-icon name="live" />View published site</a>
      @endif
      <form method="POST" action="{{ $logoutAction }}"
        data-confirm
        data-confirm-title="Sign out?"
        data-confirm-message="You will need to sign in again to continue."
        data-confirm-action="Sign out"
        data-confirm-variant="default">
        @csrf
        <button type="submit" role="menuitem" class="menu-item" id="profileLogout"><x-icon name="logout" />Sign out</button>
      </form>
    </div>
  </div>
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
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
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
        if (panel.hidden) { panel.hidden = false; btn.setAttribute('aria-expanded', 'true'); }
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
