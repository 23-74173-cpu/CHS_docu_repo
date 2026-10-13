(function () {
  'use strict';

  function tabs(root) {
    return Array.prototype.slice.call(root.querySelectorAll('[data-doc-tab]'));
  }

  function activate(root, name, focus) {
    var controls = tabs(root);
    var selected = controls.find(function (control) {
      return control.getAttribute('data-doc-tab') === name;
    }) || controls[0];
    if (!selected) return;

    controls.forEach(function (control) {
      var active = control === selected;
      control.setAttribute('aria-selected', active ? 'true' : 'false');
      control.tabIndex = active ? 0 : -1;
      control.classList.toggle('is-active', active);
    });

    root.querySelectorAll('[data-doc-panel]').forEach(function (panel) {
      var active = panel.getAttribute('data-doc-panel') === selected.getAttribute('data-doc-tab');
      panel.hidden = !active;
      if (active && window.UIMLazy) {
        panel.querySelectorAll('[data-lazy-section]').forEach(function (sec) {
          window.UIMLazy.hydrate(sec);
        });
      }
    });

    if (focus) selected.focus();
  }

  function initialize(scope) {
    (scope || document).querySelectorAll('[data-doc-tabs]').forEach(function (root) {
      if (root.dataset.docTabsReady) return;
      root.dataset.docTabsReady = '1';
      root.classList.add('is-tabbed');
      activate(root, 'details', false);

      root.addEventListener('click', function (event) {
        var control = event.target.closest('[data-doc-tab]');
        if (control) activate(root, control.getAttribute('data-doc-tab'), false);
      });

      root.addEventListener('keydown', function (event) {
        var control = event.target.closest('[data-doc-tab]');
        if (!control || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        var controls = tabs(root);
        var index = controls.indexOf(control);
        if (event.key === 'Home') index = 0;
        else if (event.key === 'End') index = controls.length - 1;
        else if (event.key === 'ArrowRight') index = (index + 1) % controls.length;
        else index = (index - 1 + controls.length) % controls.length;
        activate(root, controls[index].getAttribute('data-doc-tab'), true);
      });
    });
  }

  initialize(document);

  document.addEventListener('uim:documents-updated', function (event) {
    initialize(event.detail && event.detail.region ? event.detail.region : document);
  });

  // Async fragment swaps can land before or after this module loads; observe
  // additions so replacement modals always get tab behavior.
  if ('MutationObserver' in window) {
    new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        mutation.addedNodes.forEach(function (node) {
          if (node.nodeType !== 1) return;
          if (node.matches && node.matches('[data-doc-tabs]')) initialize(node.parentNode || document);
          else initialize(node);
        });
      });
    }).observe(document.documentElement, { childList: true, subtree: true });
  }

  document.addEventListener('click', function (event) {
    var opener = event.target.closest('[data-doc-open-tab][data-open-modal]');
    if (!opener) return;
    var modal = document.getElementById(opener.getAttribute('data-open-modal'));
    var root = modal && modal.querySelector('[data-doc-tabs]');
    if (root) activate(root, opener.getAttribute('data-doc-open-tab'), false);
  });
})();
