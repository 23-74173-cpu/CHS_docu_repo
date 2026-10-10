@props(['profileUrl' => null])
{{--
  Account top bar: notification bell (empty-state panel; no notification
  backend exists yet, so it honestly reports "caught up") + profile chip.
--}}
<header class="topbar-main" aria-label="Account">
  <div class="notif-wrap">
    <button type="button" class="icon-btn" id="notifBtn" aria-expanded="false" aria-controls="notifPanel" aria-label="Notifications">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
    </button>
    <div class="notif-panel" id="notifPanel" role="region" aria-label="Notifications" hidden>
      <strong style="font-size:.9rem">Notifications</strong>
      <div class="empty" style="margin-top:.6rem">You're all caught up — no new notifications.</div>
    </div>
  </div>
  @if($profileUrl)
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
</header>

<script>
(function () {
  var btn = document.getElementById('notifBtn');
  var panel = document.getElementById('notifPanel');
  if (!btn || !panel) return;
  function close() { panel.hidden = true; btn.setAttribute('aria-expanded', 'false'); }
  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    var willOpen = panel.hidden;
    if (willOpen) { panel.hidden = false; btn.setAttribute('aria-expanded', 'true'); }
    else { close(); }
  });
  document.addEventListener('click', function (e) {
    if (!panel.hidden && !e.target.closest('#notifPanel') && !e.target.closest('#notifBtn')) close();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden) { close(); btn.focus(); }
  });
})();
</script>
