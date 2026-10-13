/* Top-level editor tabs (committee edit screen, CMS site content). Loaded
   via dynamic import() only on pages that render [data-editor-tabs].
   Display-only switching: every panel belongs to one shared form, so tab
   changes never touch input values and unsaved edits survive. Keyboard
   follows the tablist pattern (arrows/Home/End); the active tab is
   remembered in the URL hash and edits mark their tab with a dot. */
(function () {
  'use strict';

  function initRoot(root) {
    if (root.dataset.editorTabsReady) return;
    root.dataset.editorTabsReady = '1';

    var panelsHost = document.getElementById(root.getAttribute('aria-controls') || '');
    if (!panelsHost) return;

    function tabs() {
      return Array.prototype.slice.call(root.querySelectorAll('[data-editor-tab]'));
    }

    function activate(name, focus, remember) {
      var controls = tabs();
      var selected = null;
       controls.forEach(function (control) {
          var active = control.getAttribute('data-editor-tab') === name;
          control.setAttribute('aria-selected', active ? 'true' : 'false');
          control.classList.toggle('is-active', active);
          control.tabIndex = active ? 0 : -1;
        if (active) selected = control;
      });
      if (!selected) return;
       panelsHost.querySelectorAll('[data-editor-panel]').forEach(function (panel) {
          var active = panel.getAttribute('data-editor-panel') === name;
          panel.hidden = !active;
          panel.setAttribute('aria-hidden', active ? 'false' : 'true');
          if (active && window.UIMLazy) {
            panel.querySelectorAll('[data-lazy-section]').forEach(function (sec) {
              window.UIMLazy.hydrate(sec);
            });
            if (window.UIMPage) window.UIMPage.init(panel);
          }
        });
      if (remember !== false) {
        try { history.replaceState(null, '', '#' + name); } catch (err) { /* file:// or old engine */ }
      }
      if (focus) selected.focus();
    }

    root.addEventListener('click', function (event) {
      var control = event.target.closest('[data-editor-tab]');
      if (control) activate(control.getAttribute('data-editor-tab'), false);
    });

    root.addEventListener('keydown', function (event) {
      var control = event.target.closest('[data-editor-tab]');
      if (!control || ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) === -1) return;
      event.preventDefault();
      var controls = tabs();
      var index = controls.indexOf(control);
      if (event.key === 'Home') index = 0;
      else if (event.key === 'End') index = controls.length - 1;
      else if (event.key === 'ArrowRight') index = (index + 1) % controls.length;
      else index = (index - 1 + controls.length) % controls.length;
      activate(controls[index].getAttribute('data-editor-tab'), true);
    });

    // Unsaved-changes dot: any edit inside a panel marks its tab. Panels
    // stay in the DOM (hidden, not removed) so input is never lost.
    var form = root.closest('form');
    (form || document).addEventListener('input', function (event) {
      markDirty(event.target);
    });
    (form || document).addEventListener('change', function (event) {
      markDirty(event.target);
    });
    function markDirty(control) {
      var panel = control && control.closest ? control.closest('[data-editor-panel]') : null;
      if (!panel || !panelsHost.contains(panel)) return;
      var tab = root.querySelector('[data-editor-tab="' + panel.getAttribute('data-editor-panel') + '"]');
      if (tab) tab.classList.add('has-edits');
    }

    // Hash memory: #site, #leadership, #branding. Server renders the first
    // tab visible, so a valid hash only ever switches away from it.
    var initial = tabs()[0];
    try {
      var hash = (window.location.hash || '').replace('#', '');
      var match = hash && root.querySelector('[data-editor-tab="' + hash + '"]');
      if (match) initial = match;
    } catch (err) { /* invalid selector: keep default */ }
    if (initial) activate(initial.getAttribute('data-editor-tab'), false, false);
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-editor-tabs]').forEach(initRoot);
  }

  init(document);
  window.UIMEditorTabs = { init: init };
})();
