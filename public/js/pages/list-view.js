/* Card/table view switch for portal lists.
 * Each list renders both representations; the root carries data-list-view,
 * data-list-view-key, and data-list-view-default. The choice is remembered
 * per list in localStorage. Optional controls marked data-list-view-control
 * may live outside the list (for example, beside a page search field); one
 * delegated listener resolves the matching root so fragment swaps do not
 * stack handlers. Async filter fragments dispatch uim:results-updated so the
 * rebuilt region is re-initialized. */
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

  function externalControl(root) {
    var key = root.dataset.listViewKey;
    return key ? document.querySelector('[data-list-view-control="' + key + '"]') : null;
  }

  function buttons(root) {
    var list = Array.prototype.slice.call(root.querySelectorAll('[data-list-view-button]'));
    var external = externalControl(root);
    if (external) list = list.concat(Array.prototype.slice.call(external.querySelectorAll('[data-list-view-button]')));
    return list;
  }

  function apply(root, view) {
    var table = view === 'table';
    root.classList.toggle('is-table-view', table);
    root.classList.toggle('is-card-view', !table);
    buttons(root).forEach(function (button) {
      var active = button.dataset.listViewButton === view;
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
      button.classList.toggle('is-active', active);
    });
  }

  function select(button) {
    return button.dataset.listViewButton === 'table' ? 'table' : 'cards';
  }

  function choose(root, button) {
    var view = select(button);
    apply(root, view);
    try { window.localStorage.setItem(storageKey(root), view); } catch (error) { /* private mode */ }
  }

  function bindExternal(root) {
    var external = externalControl(root);
    if (!external || external.dataset.listViewBound) return;
    external.dataset.listViewBound = '1';
    external.addEventListener('click', function (event) {
      var button = event.target.closest('[data-list-view-button]');
      if (!button || !external.contains(button)) return;
      var target = document.querySelector('[data-list-view-key="' + external.dataset.listViewControl + '"]');
      if (target) choose(target, button);
    });
  }

  function init(root) {
    if (!root || root.dataset.listViewReady) return;
    root.dataset.listViewReady = '1';

    var stored = null;
    try { stored = window.localStorage.getItem(storageKey(root)); } catch (error) { /* private mode */ }
    apply(root, stored === 'table' || stored === 'cards' ? stored : defaultView(root));

    root.querySelectorAll('[data-list-view-button]').forEach(function (button) {
      button.addEventListener('click', function () { choose(root, button); });
    });
    bindExternal(root);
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
