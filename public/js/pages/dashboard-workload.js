(function () {
  'use strict';

  function initRoot(root) {
  if (root.dataset.dashboardWorkloadReady) return;
  var rows = Array.prototype.slice.call(root.querySelectorAll('[data-workload-entry]'));
  var bars = root.querySelector('[data-workload-view-panel="bars"]');
  // The shell moves topbar controls out of .wrap. Find the moved disclosure
  // globally, then resolve its form from the disclosure itself.
  var menu = document.querySelector('[data-workload-menu]');
  var menuButton = menu && menu.querySelector('summary');
  var rangeForm = menu && menu.querySelector('[data-workload-range]');
  if (!bars || !menu) return;
  root.dataset.dashboardWorkloadReady = '1';
  var listeners = new AbortController();
  var listenerOptions = { signal: listeners.signal };
  root.__uimDestroyWorkload = function () {
    listeners.abort();
    delete root.dataset.dashboardWorkloadReady;
    delete root.__uimDestroyWorkload;
  };

  // Ignore historical table/hidden-committee preferences: every scoped row is visible.
  root.dataset.workloadView = 'bars';
  bars.hidden = false;
  rows.forEach(function (row) { row.hidden = false; });

  function closeMenu(returnFocus) {
    if (!menu || !menu.open) return;
    menu.open = false;
    menuButton.setAttribute('aria-expanded', 'false');
    if (returnFocus) menuButton.focus();
  }

  menu.addEventListener('toggle', function () {
    menuButton.setAttribute('aria-expanded', menu.open ? 'true' : 'false');
    if (menu.open) positionMenu();
  }, listenerOptions);

  function positionMenu() {
    var panel = menu.querySelector('.dashboard-workload-popover');
    var anchor = menuButton.getBoundingClientRect();
    var width = Math.min(360, window.innerWidth - 24);
    var top = Math.max(12, anchor.bottom + 8);
    panel.style.width = width + 'px';
    panel.style.left = Math.max(12, Math.min(anchor.right - width, window.innerWidth - width - 12)) + 'px';
    panel.style.top = top + 'px';
    var referenceHeight = window.innerWidth <= 600 ? window.innerHeight * 0.75 : Math.min(window.innerHeight * 0.72, 650);
    panel.style.maxHeight = Math.max(0, Math.min(window.innerHeight - top - 12, referenceHeight)) + 'px';
  }

  menu.querySelector('[data-workload-close]')?.addEventListener('click', function () { closeMenu(true); }, listenerOptions);
  window.addEventListener('resize', function () { if (menu.isConnected && menu.open) positionMenu(); }, listenerOptions);

  if (rangeForm) {
    rangeForm.addEventListener('change', function (event) {
      if (!event.target.matches('input[type="date"]')) return;
      if (typeof rangeForm.requestSubmit === 'function') rangeForm.requestSubmit();
      else rangeForm.submit();
    }, listenerOptions);
  }

  document.addEventListener('click', function (event) {
    if (menu.open && !menu.contains(event.target)) closeMenu(false);
  }, listenerOptions);

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && menu.open) {
      event.preventDefault();
      closeMenu(true);
    }
  }, listenerOptions);

  }

  function roots(scope) {
    return [...(scope?.matches?.('[data-dashboard-workload]') ? [scope] : []), ...(scope || document).querySelectorAll('[data-dashboard-workload]')];
  }
  function init(scope) { roots(scope).forEach(initRoot); }
  function destroy(scope) { roots(scope).forEach(function (root) { root.__uimDestroyWorkload?.(); }); }
  window.UIMDashboardWorkload = { init: init, destroy: destroy };
  init(document);
})();
