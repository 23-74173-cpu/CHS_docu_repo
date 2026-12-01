/* Shared tab engine: one implementation for every tab bar.
   - [data-editor-tabs]: JS panel tabs (CMS site content, committee editor,
     member profile). Panels stay in the DOM (hidden, not removed) so input
     survives switches. Active tab syncs to ?tab= (legacy #hash honored,
     with aliases); back/forward restores via popstate. Same-DOM tab switches
     never prompt because no edit is discarded; ui.js/portal-nav.js still guard
     real navigation away via dirty tracking.
     Edits mark their tab with a dot.
   - [data-doc-tabs]: modal panel tabs (document detail dialogs, including
     async-swapped copies observed via MutationObserver). No URL sync.
   - [data-link-tabs]: server-driven link tabs (requests, documents,
     submissions). Arrow keys move focus; Enter follows natively.
   Keyboard everywhere follows the tablist pattern (arrows/Home/End); the
   active tab scrolls into view and mobile gets an edge fade (see CSS).
   Loaded via dynamic import() only on pages that render one of the roots. */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var LEGACY_HASH = { site: 'hero' };

  function tabsOf(root) {
    var sel = root.hasAttribute('data-doc-tabs') ? '[data-doc-tab]' : '[data-editor-tab]';
    return Array.prototype.slice.call(root.querySelectorAll(sel));
  }

  function tabName(control) {
    return control.getAttribute('data-editor-tab') || control.getAttribute('data-doc-tab');
  }

  function panelsHostOf(root) {
    if (root.hasAttribute('data-doc-tabs')) return root;
    var host = document.getElementById(root.getAttribute('aria-controls') || '');
    return host || document;
  }

  function panelAttr(root) {
    return root.hasAttribute('data-doc-tabs') ? 'data-doc-panel' : 'data-editor-panel';
  }

  function reveal(tab) {
    try {
      tab.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
    } catch (err) { /* old engine: skip */ }
  }

  function activate(root, name, focus, remember) {
    var controls = tabsOf(root);
    var selected = null;
    controls.forEach(function (control) {
      var active = tabName(control) === name;
      control.setAttribute('aria-selected', active ? 'true' : 'false');
      control.classList.toggle('is-active', active);
      control.tabIndex = active ? 0 : -1;
      if (active) selected = control;
    });
    if (!selected) return false;
    var attr = panelAttr(root);
    var host = panelsHostOf(root);
    host.querySelectorAll('[' + attr + ']').forEach(function (panel) {
      var active = panel.getAttribute(attr) === name;
      panel.hidden = !active;
      panel.setAttribute('aria-hidden', active ? 'false' : 'true');
      if (active && root.hasAttribute('data-doc-tabs')) panel.scrollTop = 0;
      var tabControl = root.querySelector('[data-' + (root.hasAttribute('data-doc-tabs') ? 'doc-tab' : 'editor-tab') + '="' + panel.getAttribute(attr) + '"]');
      if (tabControl && panel.id) tabControl.setAttribute('aria-controls', panel.id);
      if (panel.id && tabControl && tabControl.id) panel.setAttribute('aria-labelledby', tabControl.id);
      if (active && window.UIMLazy) {
        panel.querySelectorAll('[data-lazy-section]').forEach(function (sec) {
          window.UIMLazy.hydrate(sec);
        });
        if (window.UIMPage) window.UIMPage.init(panel);
      }
    });
    if (remember && root.hasAttribute('data-editor-tabs')) {
      try {
        var url = new URL(window.location.href);
        var key = root.hasAttribute('data-view-tabs') ? 'view' : 'tab';
        url.searchParams.set(key, name);
        if (remember === 'push') history.pushState({ tab: name }, '', url.toString());
        else history.replaceState(null, '', url.toString());
        if (key === 'tab') {
          // Date filters and preset links are separate from the tab bar; keep
          // their submitted/served state aligned with the client-side tab.
          document.querySelectorAll('input[name="tab"]').forEach(function (input) {
            input.value = name;
          });
          document.querySelectorAll('a[data-tab-sync]').forEach(function (link) {
            try {
              var linkUrl = new URL(link.href, window.location.href);
              linkUrl.searchParams.set('tab', name);
              link.href = linkUrl.toString();
            } catch (err) { /* ignore malformed links */ }
          });
        }
      } catch (err) { /* file:// or old engine */ }
    }
    reveal(selected);
    if (focus) selected.focus();
    root.dispatchEvent(new CustomEvent('uim:tab-switch', { bubbles: true, detail: { name: name } }));
    return true;
  }

  function activeNameInDom(root) {
    var controls = tabsOf(root);
    for (var i = 0; i < controls.length; i++) {
      if (controls[i].getAttribute('aria-selected') === 'true') return tabName(controls[i]);
    }
    var attr = panelAttr(root);
    var visible = panelsHostOf(root).querySelector('[' + attr + ']:not([hidden])');
    if (visible) return visible.getAttribute(attr);
    return controls.length ? tabName(controls[0]) : null;
  }

  function initialName(root) {
    try {
      var key = root.hasAttribute('data-view-tabs') ? 'view' : 'tab';
      var tab = new URLSearchParams(window.location.search).get(key);
      if (tab && root.querySelector('[data-editor-tab="' + tab + '"]')) return tab;
      var hash = (window.location.hash || '').replace('#', '');
      if (hash) {
        if (LEGACY_HASH[hash]) hash = LEGACY_HASH[hash];
        if (root.querySelector('[data-editor-tab="' + hash + '"]')) return hash;
      }
    } catch (err) { /* invalid selector: fall through */ }
    return activeNameInDom(root);
  }

  function requestActivate(root, name, focus, invoker) {
    // Panels remain mounted: switching does not discard unsaved inputs.
    activate(root, name, focus, 'push');
  }

  document.addEventListener('click', function (event) {
    var jump = event.target.closest ? event.target.closest('[data-editor-tab-jump]') : null;
    if (!jump) return;
    var page = jump.closest('.admin-content') || document;
    var root = page.querySelector('[data-editor-tabs][data-warn-dirty]');
    var name = jump.getAttribute('data-editor-tab-jump');
    if (!root || !name || !root.querySelector('[data-editor-tab="' + name + '"]')) return;
    event.preventDefault();
    requestActivate(root, name, true, jump);
  });

  /* ---- root initializers ---- */

  function initPanelRoot(root, kind) {
    if (root.dataset.tabsReady) return;
    root.dataset.tabsReady = '1';

    function controls() {
      return tabsOf(root);
    }

    root.addEventListener('click', function (event) {
      var control = event.target.closest(kind === 'doc' ? '[data-doc-tab]' : '[data-editor-tab]');
      if (control) requestActivate(root, tabName(control), false, control);
    });

    root.addEventListener('keydown', function (event) {
      var control = event.target.closest(kind === 'doc' ? '[data-doc-tab]' : '[data-editor-tab]');
      if (!control || ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) === -1) return;
      event.preventDefault();
      var list = controls();
      var index = list.indexOf(control);
      if (event.key === 'Home') index = 0;
      else if (event.key === 'End') index = list.length - 1;
      else if (event.key === 'ArrowRight') index = (index + 1) % list.length;
      else index = (index - 1 + list.length) % list.length;
      requestActivate(root, tabName(list[index]), true, control);
    });

    if (kind === 'editor') {
      // Unsaved-changes dot: any edit inside a panel marks its tab. Panels
      // stay in the DOM (hidden, not removed) so input is never lost.
      var form = root.closest('form');
      (form || document).addEventListener('input', function (event) {
        markDirty(event.target);
      });
      (form || document).addEventListener('change', function (event) {
        markDirty(event.target);
      });
      var host = panelsHostOf(root);
      var attr = panelAttr(root);
      function markDirty(control) {
        var panel = control && control.closest ? control.closest('[' + attr + ']') : null;
        if (!panel || !host.contains(panel)) return;
        var tab = root.querySelector('[data-editor-tab="' + panel.getAttribute(attr) + '"]');
        if (tab) tab.classList.add('has-edits');
      }

      var first = initialName(root);
      if (first) activate(root, first, false, false);
      // Normalize snap URLs (?tab= missing) so refresh/back/shared links
      // always carry the visible tab. Replaces, never pushes.
      try {
        var key = stateKey();
        if (!new URLSearchParams(window.location.search).has(key) && first) {
          var clean = new URL(window.location.href);
          clean.searchParams.set(key, first);
          history.replaceState(null, '', clean.toString());
        }
      } catch (err) { /* file:// or old engine */ }

      if (!root.hasAttribute('data-view-tabs')) window.addEventListener('popstate', function () {
        var name = initialName(root);
        if (name) activate(root, name, false, false);
      });
    } else {
      var start = activeNameInDom(root) || (controls()[0] && tabName(controls()[0]));
      if (start) activate(root, start, false, false);
    }
  }

  function initLinkRoot(root) {
    if (root.dataset.tabsReady) return;
    root.dataset.tabsReady = '1';
    root.addEventListener('keydown', function (event) {
      var control = event.target.closest('a.ui-tabs__tab');
      if (!control || ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) === -1) return;
      event.preventDefault();
      var list = Array.prototype.slice.call(root.querySelectorAll('a.ui-tabs__tab'));
      var index = list.indexOf(control);
      if (event.key === 'Home') index = 0;
      else if (event.key === 'End') index = list.length - 1;
      else if (event.key === 'ArrowRight') index = (index + 1) % list.length;
      else index = (index - 1 + list.length) % list.length;
      if (list[index]) {
        list[index].focus();
        reveal(list[index]);
      }
    });
    var active = root.querySelector('a.ui-tabs__tab.is-active, a.ui-tabs__tab[aria-current="page"]');
    if (active) reveal(active);
  }

  // In-modal shortcuts (e.g. "Shared with" chips): activate the named
  // panel and move focus to its tab, following the roving-tabindex pattern.
  function revealDocumentSection(root, name) {
    if (!root || !root.classList.contains('document-modal-simple')) return false;
    var section = root.querySelector('[data-doc-section="' + name + '"]');
    if (!section) return false;
    if (name === 'details') {
      root.scrollTop = 0;
      section.focus({ preventScroll: true });
      return true;
    }
    if (section.tagName === 'DETAILS') section.open = true;
    section.style.scrollMarginTop = (root.querySelector('.document-modal-head')?.offsetHeight || 0) + 'px';
    section.scrollIntoView({ block: 'nearest', behavior: 'auto' });
    (section.querySelector('summary') || section).focus({ preventScroll: true });
    return true;
  }

  document.addEventListener('click', function (event) {
    var jump = event.target.closest ? event.target.closest('[data-doc-goto]') : null;
    if (jump) {
      var host = jump.closest('[data-doc-tabs]');
      var target = jump.getAttribute('data-doc-goto');
      if (revealDocumentSection(host, target)) return;
      var control = host && host.querySelector('[data-doc-tab="' + target + '"]');
      if (host && control) {
        requestActivate(host, target, false, control);
        control.focus();
      }
      return;
    }
    var opener = event.target.closest('[data-doc-open-tab][data-open-modal]');
    if (!opener) return;

    var modal = document.getElementById(opener.getAttribute('data-open-modal'));
    var root = modal && modal.querySelector('[data-doc-tabs]');
    var name = opener.getAttribute('data-doc-open-tab');
    if (!root || !name) return;
    if (revealDocumentSection(root, name)) return;
    if (!root.dataset.tabsReady) initPanelRoot(root, 'doc');
    activate(root, name, false);
  });

  function init(scope) {
    (scope || document).querySelectorAll('[data-editor-tabs]').forEach(function (root) {
      initPanelRoot(root, 'editor');
    });
    (scope || document).querySelectorAll('[data-doc-tabs]').forEach(function (root) {
      initPanelRoot(root, 'doc');
    });
    (scope || document).querySelectorAll('[data-link-tabs]').forEach(initLinkRoot);
    document.dispatchEvent(new CustomEvent('uim:tabs-ready'));
  }

  window.UIMEditorTabs = {
    init: init,
    revealField: function (field) {
      var panel = field.closest('[data-doc-panel], [data-editor-panel]');
      if (!panel) return;
      var root = panel.closest('[data-doc-tabs]');
      if (!root) {
        root = Array.from(document.querySelectorAll('[data-editor-tabs]')).find(function (candidate) {
          return panelsHostOf(candidate).contains(panel);
        });
      }
      if (!root) return;
      if (!root.dataset.tabsReady) initPanelRoot(root, root.hasAttribute('data-doc-tabs') ? 'doc' : 'editor');
      activate(root, panel.getAttribute(panelAttr(root)), false, false);
    },
  };
  init(document);

  // Async fragment swaps can land after this module loads; observe additions
  // so replacement dialogs and panels always get tab behavior.
  if ('MutationObserver' in window) {
    new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        mutation.addedNodes.forEach(function (node) {
          if (!node || node.nodeType !== 1) return;
          if (node.matches && (node.matches('[data-doc-tabs]') || node.matches('[data-editor-tabs]') || node.matches('[data-link-tabs]'))) init(node.parentNode || document);
          else init(node);
        });
      });
    }).observe(document.documentElement, { childList: true, subtree: true });
  }

  document.addEventListener('uim:documents-updated', function (event) {
    init(event.detail && event.detail.region ? event.detail.region : document);
  });

})();
