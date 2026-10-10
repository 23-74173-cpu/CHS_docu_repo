@props(['profileUrl' => null, 'dropdown' => false, 'logoutFormId' => null, 'notifications' => false])
{{--
  Account top bar: notification bell + profile.
  - The bell renders ONLY where it is wired to real data (notifications=true,
    currently the member area, fed by the shareAlerts view composer). It is
    deliberately hidden elsewhere: an unwired bell that always says
    "caught up" would be decoration, not information.
  - With dropdown=true the profile chip becomes a keyboard-accessible menu.
    Admins get a logout-only menu (no profile page exists for them).
    Log out submits the sidebar form so the shared confirm modal guards it.
--}}
@php($alerts = $shareAlerts ?? collect())
@php($bellItems = $bellNotifications ?? collect())
@php($bellCount = $bellUnreadCount ?? $bellItems->count())
<header class="topbar-main" aria-label="Account">
  <div class="topbar-left">
    <button type="button" class="icon-btn" id="sidebarToggle" aria-expanded="true" aria-controls="appSidebar" aria-label="Collapse sidebar">
      <x-icon name="menu" />
    </button>
  </div>
  <div class="topbar-right">
  @if($notifications)
  <div class="notif-wrap">
    <button type="button" class="icon-btn" id="notifBtn" aria-expanded="false" aria-controls="notifPanel" aria-label="Notifications{{ $bellCount ? ', '.$bellCount.' unread' : '' }}">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
      @if($bellCount)
        <span class="notif-dot" aria-hidden="true">{{ $bellCount > 5 ? '5+' : $bellCount }}</span>
      @endif
    </button>
    <div class="notif-panel" id="notifPanel" role="dialog" aria-modal="false" aria-labelledby="notifTitle" hidden>
       <strong id="notifTitle" style="font-size:.9rem">Notifications</strong>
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
        <div class="empty" style="margin-top:.6rem">You're all caught up — no new notifications.</div>
      @endif
    </div>
  </div>
  @endif
  @if($dropdown && ($profileUrl || $logoutFormId))
    <div class="notif-wrap">
      <button type="button" class="profile-chip" id="profileBtn" aria-expanded="false" aria-haspopup="menu" aria-controls="profileMenu">
        <x-avatar :user="auth()->user()" size="sm" />
        <span class="who"><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->role }}</span></span>
      </button>
      <div class="notif-panel profile-menu" id="profileMenu" role="menu" aria-label="Account menu" hidden>
        @if($profileUrl)
          <a href="{{ $profileUrl }}" role="menuitem" class="menu-item"><x-icon name="profile" />Profile</a>
        @endif
        <button type="button" role="menuitem" class="menu-item" id="profileLogout"><x-icon name="logout" />Log out</button>
      </div>
    </div>
  @elseif($profileUrl)
    <a class="profile-chip" href="{{ $profileUrl }}" aria-label="View your profile">
      <x-avatar :user="auth()->user()" size="sm" />
      <span class="who"><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->role }}</span></span>
    </a>
  @else
    <span class="profile-chip" aria-label="Signed in as {{ auth()->user()->name }}">
      <x-avatar :user="auth()->user()" size="sm" />
      <span class="who"><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->role }}</span></span>
    </span>
  @endif
  </div>
</header>

<script>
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
  var out = document.getElementById('profileLogout');
  @if($dropdown && $logoutFormId)
  if (out) out.addEventListener('click', function () {
    var form = document.getElementById(@json($logoutFormId));
    if (form && typeof form.requestSubmit === 'function') form.requestSubmit();
  });
  @endif
})();
</script>
