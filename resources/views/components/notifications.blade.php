{{--
  Shared notification provider: one fixed top-right toast stack for the whole
  app (see public/js/pages/notifications.js for the notify API + behavior).
  Server-rendered flash messages stay in the HTML as a no-JS fallback and
  for tests; the runtime migrates them into toasts on load.
--}}
<div class="notify-root" data-notify-root aria-live="polite"></div>
