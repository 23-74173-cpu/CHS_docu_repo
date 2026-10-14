/* Navigation link rows (CMS Site content panel).
   Label + Link target share a full-width equal grid; rows size to content
   with no clipping. Add appends a cleared row and reindexes names/ids;
   Remove deletes a row (keeping at least one, per validation min:1) and
   reindexes after. */
(function () {
  'use strict';

  function initRoot(host) {
    if (!host || host.dataset.navGridReady) return;
    host.dataset.navGridReady = '1';

    var scope = host.closest('[data-editor-panel]') || host.parentElement || document;
    var add = scope.querySelector('[data-nav-add]');
    if (!add) {
      var fallback = document.querySelector('[data-nav-add]');
      if (fallback) add = fallback;
    }

    function rows() {
      return Array.prototype.slice.call(host.querySelectorAll('[data-nav-row]'));
    }

    function reindex() {
      rows().forEach(function (row, i) {
        row.querySelectorAll('input').forEach(function (input) {
          var name = input.getAttribute('name');
          if (name) input.setAttribute('name', name.replace(/navigation\[\d+\]/, 'navigation[' + i + ']'));
          var id = input.getAttribute('id');
          if (id) {
            var base = id.replace(/-\d+$/, '');
            input.setAttribute('id', base + '-' + i);
          }
        });
        row.querySelectorAll('label').forEach(function (label) {
          var htmlFor = label.getAttribute('for');
          if (htmlFor) {
            var base = htmlFor.replace(/-\d+$/, '');
            label.setAttribute('for', base + '-' + i);
          }
        });
      });
    }

    host.addEventListener('click', function (event) {
      var remove = event.target.closest('[data-nav-remove]');
      if (!remove) return;
      var current = rows();
      if (current.length <= 1) return;
      var row = remove.closest('[data-nav-row]');
      if (row) row.remove();
      reindex();
      if (window.notify) window.notify.info('Link removed', { message: 'Save the draft to keep this change.' });
    });

    if (add) {
      add.addEventListener('click', function () {
        var current = rows();
        if (!current.length) return;
        if (current.length >= 12) return;
        var last = current[current.length - 1];
        var clone = last.cloneNode(true);
        clone.querySelectorAll('input').forEach(function (input) {
          input.value = '';
        });
        host.appendChild(clone);
        reindex();
        if (window.notify) window.notify.success('Link added', { message: 'Save the draft to keep the new link.' });
        var first = clone.querySelector('input');
        if (first) first.focus();
      });
    }
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-nav-grid]').forEach(initRoot);
  }

  init(document);
  window.UIMNavRows = { init: init };
})();
