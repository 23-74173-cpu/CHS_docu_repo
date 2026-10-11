/* Top-level editor tabs (committee edit screen). Loaded via dynamic
   import() only on pages that render [data-editor-tabs]. Display-only
   switching: every panel belongs to one shared form, so tab changes never
   touch input values and unsaved edits survive. Keyboard follows the
   tablist pattern (arrows/Home/End). */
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

    function activate(name, focus) {
      var controls = tabs();
      var selected = null;
      controls.forEach(function (control) {
        var active = control.getAttribute('data-editor-tab') === name;
        control.setAttribute('aria-selected', active ? 'true' : 'false');
        control.tabIndex = active ? 0 : -1;
        if (active) selected = control;
      });
      if (!selected) return;
      panelsHost.querySelectorAll('[data-editor-panel]').forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-editor-panel') !== name;
      });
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

    var first = tabs()[0];
    if (first) activate(first.getAttribute('data-editor-tab'), false);
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-editor-tabs]').forEach(initRoot);
  }

  init(document);
  window.UIMEditorTabs = { init: init };
})();
