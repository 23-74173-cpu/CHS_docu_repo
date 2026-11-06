(function () {
  'use strict';

  function initRoot(root) {
  if (root.dataset.dashboardWorkloadReady) return;
  var scope = root.closest('.wrap') || document;

  var storageKey = 'uim-dashboard-workload';
  var rows = Array.prototype.slice.call(root.querySelectorAll('[data-workload-entry]'));
  var bars = root.querySelector('[data-workload-view-panel="bars"]');
  var table = root.querySelector('[data-workload-view-panel="table"]');
  var viewButtons = root.querySelectorAll('[data-workload-view-button]');
  var allButton = root.querySelector('[data-workload-all-toggle]');
  var menu = scope.querySelector('[data-workload-menu]');
  var menuButton = menu && menu.querySelector('summary');
  var rangeForm = scope.querySelector('[data-workload-range]');
  var filters = Array.prototype.slice.call(scope.querySelectorAll('[data-workload-filter]'));
  var hiddenCount = scope.querySelector('[data-workload-hidden-count]');
  var hiddenNote = root.querySelector('[data-workload-hidden-note]');
  var noOpenNote = root.querySelector('[data-workload-no-open]');
  var noSelectedNote = root.querySelector('[data-workload-no-selected]');
  var committeeKeys = filters.map(function (input) { return input.value; });
  var settings = { view: 'bars', showAll: false, hidden: [] };
  if (!bars || !table || !allButton || !menu || !hiddenCount) return;
  root.dataset.dashboardWorkloadReady = '1';
  var listeners = new AbortController();
  var listenerOptions = { signal: listeners.signal };
  root.__uimDestroyWorkload = function () {
    listeners.abort();
    delete root.dataset.dashboardWorkloadReady;
    delete root.__uimDestroyWorkload;
  };

  try {
    var stored = window.localStorage.getItem(storageKey);
    if (stored) {
      var parsed = JSON.parse(stored);
      if (parsed && (parsed.view === 'bars' || parsed.view === 'table')) settings.view = parsed.view;
      if (parsed && typeof parsed.showAll === 'boolean') settings.showAll = parsed.showAll;
      if (parsed && Array.isArray(parsed.hidden)) {
        settings.hidden = parsed.hidden.filter(function (key) { return committeeKeys.indexOf(key) !== -1; });
      }
    }
  } catch (error) {
    settings = { view: 'bars', showAll: false, hidden: [] };
  }

  function save() {
    try {
      window.localStorage.setItem(storageKey, JSON.stringify(settings));
    } catch (error) {
      // The controls remain usable when browser storage is unavailable.
    }
  }

  function closeMenu(returnFocus) {
    if (!menu || !menu.open) return;
    menu.open = false;
    menuButton.setAttribute('aria-expanded', 'false');
    if (returnFocus) menuButton.focus();
  }

  function render() {
    var hiddenSet = new Set(settings.hidden);
    var openCount = rows.filter(function (row) { return row.dataset.workloadOpen === 'true'; }).length;
    var visibleCount = 0;

    rows.forEach(function (row) {
      var committeeHidden = hiddenSet.has(row.dataset.workloadCommittee);
      var isOpen = row.dataset.workloadOpen === 'true';
      var visible = !committeeHidden && (settings.showAll || isOpen);
      if (bars && row.closest('[data-workload-view-panel="bars"]') && openCount === 0) visible = false;
      row.hidden = !visible;
      if (visible) visibleCount += 1;
    });

    bars.hidden = settings.view !== 'bars';
    table.hidden = settings.view !== 'table';
    viewButtons.forEach(function (button) {
      button.setAttribute('aria-pressed', button.dataset.workloadViewButton === settings.view ? 'true' : 'false');
    });
    allButton.setAttribute('aria-pressed', settings.showAll ? 'true' : 'false');
    filters.forEach(function (input) { input.checked = !hiddenSet.has(input.value); });

    var hidden = settings.hidden.length;
    hiddenCount.textContent = hidden + ' ' + (hidden === 1 ? 'committee' : 'committees') + ' hidden';
    hiddenCount.setAttribute('aria-label', hidden + ' ' + (hidden === 1 ? 'committee' : 'committees') + ' hidden');
    hiddenNote.hidden = hidden === 0;
    hiddenNote.textContent = hidden + ' ' + (hidden === 1 ? 'committee' : 'committees') + ' hidden. Counts in Needs your action are not affected.';
    noOpenNote.hidden = openCount > 0;
    noSelectedNote.hidden = openCount === 0 || visibleCount > 0;
  }

  viewButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      settings.view = button.dataset.workloadViewButton;
      save();
      render();
    }, listenerOptions);
  });

  allButton.addEventListener('click', function () {
    settings.showAll = !settings.showAll;
    save();
    render();
  }, listenerOptions);

  menu.addEventListener('toggle', function () {
    menuButton.setAttribute('aria-expanded', menu.open ? 'true' : 'false');
    if (menu.open) positionMenu();
  }, listenerOptions);

  function positionMenu() {
    var panel = menu.querySelector('.dashboard-workload-popover');
    var anchor = menuButton.getBoundingClientRect();
    var width = Math.min(380, window.innerWidth - 24);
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

  filters.forEach(function (input) {
    input.addEventListener('change', function () {
      settings.hidden = filters.filter(function (filter) { return !filter.checked; }).map(function (filter) { return filter.value; });
      save();
      render();
    }, listenerOptions);
  });

  document.addEventListener('click', function (event) {
    if (menu.open && !menu.contains(event.target)) closeMenu(false);
  }, listenerOptions);

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && menu.open) {
      event.preventDefault();
      closeMenu(true);
    }
  }, listenerOptions);

  render();
  }

  function roots(scope) {
    return [...(scope?.matches?.('[data-dashboard-workload]') ? [scope] : []), ...(scope || document).querySelectorAll('[data-dashboard-workload]')];
  }
  function init(scope) { roots(scope).forEach(initRoot); }
  function destroy(scope) { roots(scope).forEach(function (root) { root.__uimDestroyWorkload?.(); }); }
  window.UIMDashboardWorkload = { init: init, destroy: destroy };
  init(document);
})();
