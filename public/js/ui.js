/*
 * UIM shared UI runtime (lazy images, lazy sections, page modules).
 * ---------------------------------------------------------------------------
 * Loaded deferred on every page that renders x-ui components. No dependencies.
 * - Image fade-in safety net: inline onload already marks .is-loaded; this
 *   covers cached/edge cases where the event was missed.
 * - Lazy sections ([data-lazy-section]): hydrate mode unhides pre-rendered
 *   HTML when the section nears the viewport (rootMargin 200px); fetch mode
 *   (data-lazy-src) loads same-origin HTML with an inline Retry state.
 *   Sections never steal focus. Anchor links to lazy content hydrate the
 *   target first so in-page navigation keeps working.
 * - Page modules (./pages/*.js) load via dynamic import() only when their
 *   marker exists on the page. Redundant with Vite: native import() is what
 *   Vite compiles to; this repo ships static assets with no build step.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* One outside-click boundary for transient menus on every portal section.
     Native content disclosures, table alternatives and modal drawers are not menus. */
  function closePopoversOutside(target) {
    document.querySelectorAll('[data-filter-panel]:not([data-collapsed])').forEach(function (panel) {
      if (!panel.contains(target) && window.UIMFilterToggle) window.UIMFilterToggle.close(panel);
    });
    document.querySelectorAll('[data-info-popover]').forEach(function (popover) {
      if (!popover.contains(target) && popover.__uimClosePopover) popover.__uimClosePopover(false);
    });
    ['notifPanel', 'profileMenu'].forEach(function (id) {
      var panel = document.getElementById(id);
      var trigger = document.getElementById(id === 'notifPanel' ? 'notifBtn' : 'profileBtn');
      if (panel && trigger && !panel.hidden && !panel.contains(target) && !trigger.contains(target)) {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
      }
    });
    document.querySelectorAll('details.explorer-menu[open], details.explorer-view-menu[open], details.document-item-menu[open]').forEach(function (menu) {
      if (menu.contains(target)) return;
      menu.open = false;
      var summary = menu.querySelector('summary');
      if (summary && summary.hasAttribute('aria-expanded')) summary.setAttribute('aria-expanded', 'false');
    });
    document.querySelectorAll('[data-qa-root].is-open').forEach(function (dial) {
      if (!dial.contains(target) && dial.__uimClosePopover) dial.__uimClosePopover(false);
    });
  }
  document.addEventListener('click', function (event) { closePopoversOutside(event.target); }, true);
  document.addEventListener('toggle', function (event) {
    var menu = event.target;
    if (menu instanceof Element && menu.matches('details.explorer-menu[open], details.explorer-view-menu[open], details.document-item-menu[open]')) closePopoversOutside(menu);
  }, true);
  window.UIMPopovers = { closeOutside: closePopoversOutside };

  /* ---- image fade safety net ---------------------------------------- */
  function paintImages(scope) {
    (scope || document).querySelectorAll('.ui-img img').forEach(function (img) {
      var box = img.closest('.ui-img');
      if (!box || box.classList.contains('is-loaded') || box.classList.contains('is-broken')) return;
      if (!img.complete) return;
      // Cached, already failed, or already done: settle the state even if
      // the inline handlers never fired.
      if (img.naturalWidth > 0) box.classList.add('is-loaded');
      else { box.classList.add('is-broken'); img.remove(); }
    });
  }

  /* ---- lazy sections -------------------------------------------------- */
  function statusOf(section, message) {
    var node = section.querySelector('.ui-lazy-status');
    if (node) node.textContent = message;
  }

  function finish(section) {
    var skel = section.querySelector('.ui-lazy-skel');
    if (skel) skel.remove();
    section.classList.add('is-ready');
    section.setAttribute('aria-busy', 'false');
    // If the current hash points inside, land on it now that layout exists.
    if (window.location.hash) {
      var target = document.querySelector(window.location.hash);
      if (target && section.contains(target) && target.scrollIntoView) {
        target.scrollIntoView(reduceMotion ? { behavior: 'auto' } : undefined);
      }
    }
  }

  function hydrate(section) {
    if (!section || section.dataset.lazyDone) return;
    section.dataset.lazyDone = '1';
    var body = section.querySelector('.ui-lazy-body');
    var src = section.getAttribute('data-lazy-src');
    if (src) {
      fetchSection(section, body, src);
      return;
    }
    if (body) body.hidden = false;
    statusOf(section, '');
    finish(section);
  }

  /* ---- global top progress bar ------------------------------------------- */
  var progressEl = null;
  var progressTimer = null;
  function progressShow() {
    if (!progressEl) {
      progressEl = document.createElement('div');
      progressEl.className = 'ui-progress';
      progressEl.setAttribute('aria-hidden', 'true');
      var bar = document.createElement('div');
      bar.className = 'ui-progress-bar';
      progressEl.appendChild(bar);
      document.body.appendChild(progressEl);
    }
    progressEl.hidden = false;
    if (progressTimer) clearTimeout(progressTimer);
    // Safety: never trap a stuck bar on the screen.
    progressTimer = setTimeout(progressHide, 10000);
  }
  function progressHide() {
    if (progressTimer) { clearTimeout(progressTimer); progressTimer = null; }
    if (progressEl) progressEl.hidden = true;
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || a.target === '_blank' || a.hasAttribute('download')) return;
    try {
      var url = new URL(a.href, window.location.href);
      if (url.origin !== window.location.origin) return;
      var documentFilter = document.querySelector('[data-document-filter]');
      if (documentFilter && (a.hasAttribute('data-document-reset') || a.closest('[data-document-results]'))) {
        var filterUrl = new URL(documentFilter.action, window.location.href);
        if (url.pathname === filterUrl.pathname) return;
      }
      var asyncFilter = document.querySelector('[data-async-filter]');
      if (asyncFilter && (a.hasAttribute('data-async-reset') || a.closest(asyncFilter.getAttribute('data-results') || '[data-async-results]'))) {
        var asyncUrl = new URL(asyncFilter.action, window.location.href);
        if (url.pathname === asyncUrl.pathname) return;
      }
    } catch (err) {
      return;
    }
    progressShow();
  });
  window.addEventListener('pagehide', progressHide);
  // A completed partial swap or async filter update ends the pending load;
  // without this the bar can linger after a successful in-page navigation.
  document.addEventListener('uim:results-updated', progressHide);

  /* ---- shared form-submit loading state ------------------------------------
     Capture phase (registered after uim-confirm.js, so the confirm modal's
     hold runs first): held submits are skipped via defaultPrevented and get
     marked on their confirmed re-fire; page-level interceptors such as the
     XHR uploader run later at the form and inherit the marked state. */
  /* ---- unsaved-changes tracking -------------------------------------------
     Forms with [data-track-dirty] mark themselves dirty on user input
     (resolved via control.form so inputs associated with form="…" count).
     portal-nav.js and the discard guard read the flag; beforeunload covers
     full-page exits. Submitted forms retain the marker until navigation so an
     unsuccessful/non-navigating response does not silently clear the warning. */
  function trackedFormOf(control) {
    if (!control || !control.form) return null;
    return control.form.hasAttribute('data-track-dirty') ? control.form : null;
  }
  function setDirty(form, on) {
    if (!form) return;
    if (on) form.dataset.dirty = '1';
    else delete form.dataset.dirty;
    document.querySelectorAll('[data-unsaved-indicator]').forEach(function (node) {
      node.hidden = !on;
    });
  }
  document.addEventListener('input', function (e) {
    setDirty(trackedFormOf(e.target), true);
  });
  document.addEventListener('change', function (e) {
    setDirty(trackedFormOf(e.target), true);
  });
  document.addEventListener('uim:dirty', function (e) {
    setDirty(e.target && e.target.matches && e.target.matches('form[data-track-dirty]') ? e.target : null, true);
  });
  document.addEventListener('submit', function (e) {
    if (!e.defaultPrevented && e.target && e.target.matches && e.target.matches('form[data-track-dirty]')) {
      e.target.dataset.dirtySubmitting = '1';
    }
  }, true);
  window.addEventListener('beforeunload', function (e) {
    if (document.querySelector('form[data-track-dirty][data-dirty]:not([data-dirty-submitting])')) {
      e.preventDefault();
    }
  });

  /* ---- discard guard ------------------------------------------------------
     Links with [data-discard-guard] leave the page without saving. When the
     associated form is dirty, route through the shared confirm modal via a
     one-shot proxy link (confirm navigates normally); otherwise follow
     the href untouched. */
  document.addEventListener('click', function (e) {
    var guard = e.target.closest ? e.target.closest('[data-discard-guard]') : null;
    if (!guard || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var formId = guard.getAttribute('data-discard-form');
    var form = formId ? document.getElementById(formId) : guard.closest('form');
    if (!form || !form.dataset.dirty) return;
    e.preventDefault();
    var proxy = document.createElement('a');
    proxy.href = guard.getAttribute('href') || window.location.href;
    proxy.setAttribute('data-confirm', '');
    ['Title', 'Message', 'Action', 'Variant'].forEach(function (part) {
      var value = guard.getAttribute('data-confirm-' + part.toLowerCase());
      if (value) proxy.setAttribute('data-confirm-' + part.toLowerCase(), value);
    });
    document.body.appendChild(proxy);
    proxy.click();
    proxy.remove();
  });

  /* ---- selection-gated submits --------------------------------------------
     Forms with [data-require-selection] keep their submitter disabled until
     at least one enabled checkbox/radio is checked (progressive enhancement:
     without JS the button stays enabled and the server validates). */
  function syncRequireSelection(form) {
    var boxes = form.querySelectorAll('input[type="checkbox"]:not([disabled]), input[type="radio"]:not([disabled])');
    if (!boxes.length) return;
    var checked = form.querySelector('input[type="checkbox"]:checked, input[type="radio"]:checked');
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
      btn.disabled = !checked;
    });
  }
  document.addEventListener('change', function (e) {
    var form = e.target.closest ? e.target.closest('form[data-require-selection]') : null;
    if (form) syncRequireSelection(form);
  });
  document.addEventListener('uim:modal-open', function (e) {
    if (!e.target.querySelectorAll) return;
    e.target.querySelectorAll('form[data-require-selection]').forEach(syncRequireSelection);
  });
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-require-selection]').forEach(syncRequireSelection);
  });

  var submitControls = new WeakMap();
  document.addEventListener('uim:submit-safe-to-retry', function (e) {
    var form = e.target;
    var record = submitControls.get(form);
    if (!record || !e.detail || e.detail.attempt !== record.attempt) return;
    record.controls.forEach(function (state) {
      state.element.disabled = state.disabled;
      if (state.labelTarget && state.labelText !== null) state.labelTarget.textContent = state.labelText;
      if (state.busy === null) state.element.removeAttribute('aria-busy');
      else state.element.setAttribute('aria-busy', state.busy);
      state.element.classList.toggle('is-loading', state.loading);
    });
    submitControls.delete(form);
    delete form.dataset.uiBusy;
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM' || e.defaultPrevented || form.hasAttribute('data-document-filter') || form.hasAttribute('data-async-filter')) return;
    if (form.dataset.uiBusy) {
      e.preventDefault();
      return;
    }
    form.dataset.uiBusy = '1';
    var attempt = form._uimDispatchAttempt || {};
    form._uimSubmitAttempt = attempt;
    var controls = [];
    Array.prototype.forEach.call(form.elements, function (btn) {
      if (!btn.matches || !btn.matches('button[type="submit"], button:not([type]), input[type="submit"], input[type="image"]') || btn.disabled) return;
      var labelTarget = btn.querySelector('[data-submit-label]');
      var pendingLabel = btn.getAttribute('data-pending-label');
      controls.push({ element: btn, disabled: btn.disabled, busy: btn.getAttribute('aria-busy'), loading: btn.classList.contains('is-loading'), labelTarget: labelTarget, labelText: labelTarget && pendingLabel ? labelTarget.textContent : null });
      // Native form serialization happens after submit listeners finish; disabling
      // the selected successful control here silently removes its name/value.
      if (btn !== e.submitter) btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.classList.add('is-loading');
      if (btn === e.submitter && labelTarget && pendingLabel) labelTarget.textContent = pendingLabel;
    });
    submitControls.set(form, { attempt: attempt, controls: controls });
  }, true);

  /* ---- offline / request-failed toast --------------------------------------- */
  var netToast = null;
  function netToastShow(message, retryFn) {
    if (!netToast) {
      netToast = document.createElement('div');
      netToast.className = 'ui-net-toast';
      netToast.setAttribute('role', 'status');
      var text = document.createElement('span');
      text.setAttribute('data-net-text', '');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.textContent = 'Retry';
      netToast.appendChild(text);
      netToast.appendChild(btn);
      document.body.appendChild(netToast);
    }
    netToast.querySelector('[data-net-text]').textContent = message;
    netToast.hidden = false;
    var retryBtn = netToast.querySelector('button');
    retryBtn.onclick = function () {
      netToast.hidden = true;
      if (retryFn) retryFn();
      else window.location.reload();
    };
  }
  function netToastHide() {
    if (netToast) netToast.hidden = true;
  }
  window.addEventListener('offline', function () {
    netToastShow("You're offline. Changes won't save until you reconnect.");
  });
  window.addEventListener('online', netToastHide);

  function fetchSection(section, body, src) {
    statusOf(section, 'Loading section…');
    progressShow();
    fetch(src, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.text();
      })
      .then(function (html) {
        body.innerHTML = html;
        body.hidden = false;
        paintImages(body);
        statusOf(section, '');
        finish(section);
        progressHide();
        document.dispatchEvent(new CustomEvent('uim:section-loaded', { detail: { id: section.id } }));
      })
      .catch(function () {
        progressHide();
        statusOf(section, 'Could not load this section.');
        showRetry(section, body, src);
        netToastShow("Couldn't load part of this page. Check your connection and retry.", function () {
          delete section.dataset.lazyDone;
          var stale = section.querySelector('[data-lazy-retry]');
          if (stale) stale.remove();
          hydrate(section);
        });
      });
  }

  function showRetry(section, body, src) {
    if (section.querySelector('[data-lazy-retry]')) return;
    var wrap = document.createElement('div');
    wrap.setAttribute('data-lazy-retry', '');
    var msg = document.createElement('p');
    msg.className = 'muted';
    msg.textContent = "Couldn't load this section.";
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-small btn-outline';
    btn.textContent = 'Retry';
    btn.addEventListener('click', function () {
      wrap.remove();
      delete section.dataset.lazyDone;
      hydrate(section);
    });
    wrap.appendChild(msg);
    wrap.appendChild(btn);
    body.hidden = false;
    body.appendChild(wrap);
    section.setAttribute('aria-busy', 'false');
    window.UIMLazyRetry = window.UIMLazyRetry || [];
    window.UIMLazyRetry.push(function () {
      if (wrap.isConnected) btn.click();
    });
  }

  var lazyObserver = null;
  function observeLazySections(scope) {
    var sections = Array.prototype.slice.call((scope || document).querySelectorAll('[data-lazy-section]'))
      .filter(function (s) { return !s.dataset.lazyObserved; });
    if (!sections.length) return;
    if (!('IntersectionObserver' in window)) {
      sections.forEach(hydrate);
      return;
    }
    if (!lazyObserver) {
      lazyObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            lazyObserver.unobserve(entry.target);
            hydrate(entry.target);
          }
        });
      }, { rootMargin: '200px' });
    }
    sections.forEach(function (s) {
      s.dataset.lazyObserved = '1';
      // A section laid out with display:contents (inside .results-panel) has no box,
      // so IntersectionObserver never reports it; its content is server-rendered,
      // so reveal it now instead of leaving the placeholder up forever.
      if (window.getComputedStyle(s).display === 'contents') { hydrate(s); return; }
      lazyObserver.observe(s);
    });
  }

  function watch() {
    observeLazySections(document);
  }

  /* ---- transient scrollbar reveal -----------------------------------------
     Scrollbars stay invisible at rest. A captured scroll event marks the
     element that actually moved (page root or an inner panel) so CSS can
     show its thumb briefly, then removes the marker after the gesture. */
  var scrollbarRevealTimers = new WeakMap();
  document.addEventListener('scroll', function (event) {
    var target = event.target === document ? document.documentElement : event.target;
    if (!target || target.nodeType !== 1) return;
    target.classList.add('is-scrolling');
    window.clearTimeout(scrollbarRevealTimers.get(target));
    scrollbarRevealTimers.set(target, window.setTimeout(function () {
      target.classList.remove('is-scrolling');
    }, 700));
  }, true);

  /* ---- content-swap re-initialization -------------------------------------
     portal-nav.js replaces .main .wrap on same-origin navigations. Everything
     delegated (confirm modal, submit guard, toasts, sidebar) keeps working,
     but per-content state must be rebuilt for the new nodes. Page modules
     expose init(scope) on window for exactly this; document-tabs observes
     the DOM itself. */
  var SCOPED_MODULES = [
    ['scroll-discovery.js', 'UIMScrollDiscovery', '.uim-modal,[data-scroll-discovery]'],
    ['auto-submit.js', 'UIMAutoSubmit', '[data-auto-submit]'],
    ['upload.js', 'UIMUpload', '#dropzone'],
    ['committee-rows.js', 'UIMMemberGrid', '[data-member-grid]'],
    ['navigation-rows.js', 'UIMNavRows', '[data-nav-grid]'],
    ['filter-toggle.js', 'UIMFilterToggle', '[data-filter-panel]'],
    ['list-view.js', 'UIMListView', '[data-list-view]'],
    ['notifications.js', 'UIMNotify', '[data-notify-root]'],
    ['editor-tabs.js', 'UIMEditorTabs', '[data-editor-tabs],[data-doc-tabs],[data-link-tabs]'],
    ['form-errors.js', 'UIMFormErrors', '[data-form-recovery-scope],[data-error-summary]'],
    ['member-editor.js', 'UIMMemberEditor', '[data-member-editor]'],
    ['dashboard-workload.js', 'UIMDashboardWorkload', '[data-dashboard-workload]'],
    ['analytics-workload.js', 'UIMAnalyticsWorkload', '[data-analytics-workload]'],
    ['request-overview.js', 'UIMRequestOverview', '[data-request-overview-modal],[data-request-card]'],
    ['committee-request-details.js', 'UIMCommitteeRequestDetails', '[data-request-details-modal],[data-request-viewer]'],
    ['quick-actions.js', 'UIMQuickActions', '[data-qa-root]'],
    ['document-filter.js', 'UIMDocumentFilter', '[data-document-filter], html[data-uim-shell="workspace"] [data-document-results]'],
    ['async-filter.js', 'UIMAsyncFilter', '[data-async-filter]'],
    ['header-search.js', 'UIMHeaderSearch', '[data-header-search]'],
    ['info-popover.js', 'UIMInfoPopover', '[data-info-popover]'],
    ['logo-carousel.js', 'UIMLogoCarousel', '[data-logo-carousel]'],
    ['image-picker.js', 'UIMImagePicker', '[data-image-picker]'],
    ['profile-password.js', 'UIMProfilePassword', '[data-password-toggle]'],
    ['convenience.js', 'UIMConvenience', '[data-convenience-form],input[type="password"],[data-character-count],[data-file-summary],[data-copy-text],[data-print-target]'],
  ];

  function bootScoped(entry, scope) {
    if (!(scope.matches && scope.matches(entry[2])) && !scope.querySelector(entry[2])) return;
    var api = window[entry[1]];
    if (api) {
      api.init(scope);
      return;
    }
    // Module not loaded yet (previous page never needed it): import on
    // demand, then initialize. Import is cached, so this runs at most once.
    if (!moduleBase) return;
    import(new URL(entry[0], moduleBase).href)
      .then(function () {
        if (scope.isConnected && window[entry[1]]) window[entry[1]].init(scope);
      })
      .catch(function () { /* optional enhancement */ });
  }

  window.UIMPage = {
    destroy: function (scope) {
      SCOPED_MODULES.forEach(function (entry) {
        var api = window[entry[1]];
        if (api && api.destroy) api.destroy(scope);
      });
    },
    init: function (scope) {
      scope = scope || document;
      paintImages(scope);
      observeLazySections(scope);
      SCOPED_MODULES.forEach(function (entry) {
        bootScoped(entry, scope);
      });
    },
  };

  /* ---- anchor links into lazy content ---------------------------------- */
  function hydrateForTarget(target) {
    if (!target || !target.closest) return;
    var section = target.closest('[data-lazy-section]');
    if (section) hydrate(section);
    // Section-level anchors (#committees): the landmark stays visible while
    // its inner lazy block hydrates, so hydrate descendants as well.
    if (target.querySelectorAll) {
      target.querySelectorAll('[data-lazy-section]').forEach(hydrate);
    }
  }

  function hydrateForHash() {
    var hash = window.location.hash;
    if (!hash) return;
    try {
      hydrateForTarget(document.querySelector(hash));
    } catch (err) { /* invalid selector: ignore */ }
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
    if (!a) return;
    var hash = a.getAttribute('href');
    if (hash.length < 2) return;
    try {
      hydrateForTarget(document.querySelector(hash));
    } catch (err) { /* invalid selector: ignore */ }
    // No preventDefault: hydration is synchronous, so the native jump
    // lands on laid-out content.
  });
  window.addEventListener('hashchange', hydrateForHash);

  /* ---- page modules, loaded only where needed --------------------------- */
  // Module URL base keeps dynamic imports working no matter which route
  // serves the page (ui.js itself loads as type="module", deferred).
  // NOTE: document.currentScript is unreliable here (null for deferred
  // module evaluation in some engines, and a path-only fallback would make
  // `new URL()` throw) — import.meta.url is the authoritative base.
  var moduleBase = null;
  try {
    if (typeof import.meta !== 'undefined' && import.meta.url) {
      moduleBase = new URL('./pages/', import.meta.url);
    }
  } catch (err) {
    moduleBase = null;
  }
  if (!moduleBase) {
    try {
      var sc = document.currentScript;
      if (sc && sc.src) moduleBase = new URL('./pages/', sc.src);
    } catch (err2) {
      moduleBase = null;
    }
  }
  function loadModule(name) {
    if (!moduleBase) return;
    import(new URL(name, moduleBase).href).catch(function () { /* optional enhancement */ });
  }
  function loadModules() {
    if (document.querySelector('[data-convenience-form],input[type="password"],[data-character-count],[data-file-summary],[data-copy-text],[data-print-target]')) loadModule('convenience.js');
    if (document.querySelector('.uim-modal,[data-scroll-discovery]')) loadModule('scroll-discovery.js');
    if (document.querySelector('[data-auto-submit]')) loadModule('auto-submit.js');
    if (document.getElementById('dropzone')) loadModule('upload.js');
     if (document.querySelector('[data-member-grid]')) loadModule('committee-rows.js');
    if (document.querySelector('[data-nav-grid]')) loadModule('navigation-rows.js');
    if (document.querySelector('[data-filter-panel]')) loadModule('filter-toggle.js');
    if (document.querySelector('[data-list-view]')) loadModule('list-view.js');
    if (document.querySelector('[data-notify-root]')) loadModule('notifications.js');
    if (document.querySelector('[data-qa-root]')) loadModule('quick-actions.js');
     if (document.querySelector('[data-editor-tabs],[data-doc-tabs],[data-link-tabs]')) loadModule('editor-tabs.js');
     if (document.querySelector('[data-form-recovery-scope],[data-error-summary]')) loadModule('form-errors.js');
     if (document.querySelector('[data-document-filter], html[data-uim-shell="workspace"] [data-document-results]')) loadModule('document-filter.js');
    if (document.querySelector('[data-async-filter]')) loadModule('async-filter.js');
    if (document.querySelector('[data-header-search]')) loadModule('header-search.js');
    if (document.querySelector('[data-info-popover]')) loadModule('info-popover.js');
    if (document.querySelector('[data-member-editor]')) loadModule('member-editor.js');
    if (document.querySelector('[data-dashboard-workload]')) loadModule('dashboard-workload.js');
     if (document.querySelector('[data-analytics-workload]')) loadModule('analytics-workload.js');
     if (document.querySelector('[data-request-overview-modal],[data-request-card]')) loadModule('request-overview.js');
     if (document.querySelector('[data-request-details-modal],[data-request-viewer]')) loadModule('committee-request-details.js');
    if (document.querySelector('[data-logo-carousel]')) loadModule('logo-carousel.js');
    if (document.querySelector('[data-image-picker]')) loadModule('image-picker.js');
    if (document.querySelector('[data-password-toggle]')) loadModule('profile-password.js');
  }

  paintImages(document);
  watch();
  hydrateForHash();
  loadModules();

  window.UIMLazy = { hydrate: hydrate, paintImages: paintImages };
})();
