/* Card/table view switch for portal lists.
 * Each list renders both representations; the root carries data-list-view,
 * data-list-view-key, and data-list-view-default. The choice is remembered
 * per list in localStorage. Async filter fragments dispatch
 * uim:results-updated so the rebuilt region is re-initialized. */
(function () {
  'use strict';

  var STORAGE_PREFIX = 'uim-list-view:';

  function storageKey(root) {
    return STORAGE_PREFIX + (root.dataset.listViewKey || window.location.pathname);
  }

  function defaultView(root) {
    var fallback = root.dataset.listViewDefault === 'table' ? 'table' : 'cards';
    if (window.matchMedia && window.matchMedia('(max-width: 767px)').matches) return 'cards';
    return fallback;
  }

  function apply(root, view) {
    var table = view === 'table';
    root.classList.toggle('is-table-view', table);
    root.classList.toggle('is-card-view', !table);
    root.querySelectorAll('[data-list-view-button]').forEach(function (button) {
      var active = button.dataset.listViewButton === view;
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
      button.classList.toggle('is-active', active);
    });
  }

  function init(root) {
    if (!root || root.dataset.listViewReady) return;
    root.dataset.listViewReady = '1';

    var stored = null;
    try { stored = window.localStorage.getItem(storageKey(root)); } catch (error) { /* private mode */ }
    apply(root, stored === 'table' || stored === 'cards' ? stored : defaultView(root));

    root.querySelectorAll('[data-list-view-button]').forEach(function (button) {
      button.addEventListener('click', function () {
        var view = button.dataset.listViewButton === 'table' ? 'table' : 'cards';
        apply(root, view);
        try { window.localStorage.setItem(storageKey(root), view); } catch (error) { /* private mode */ }
      });
    });
  }

  function initAll(scope) {
    (scope || document).querySelectorAll('[data-list-view]').forEach(init);
  }

  document.addEventListener('uim:results-updated', function (event) {
    if (event.detail && event.detail.region) init(event.detail.region);
  });

  initAll();
  window.UIMListView = { init: initAll };
})();
