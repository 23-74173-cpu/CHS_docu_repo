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
    } catch (err) {
      return;
    }
    progressShow();
  });
  window.addEventListener('pagehide', progressHide);

  /* ---- shared form-submit loading state ------------------------------------
     Capture phase (registered after uim-confirm.js, so the confirm modal's
     hold runs first): held submits are skipped via defaultPrevented and get
     marked on their confirmed re-fire; page-level interceptors such as the
     XHR uploader run later at the form and inherit the marked state. */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM' || e.defaultPrevented || form.hasAttribute('data-document-filter')) return;
    if (form.dataset.uiBusy) {
      e.preventDefault();
      return;
    }
    form.dataset.uiBusy = '1';
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.classList.add('is-loading');
    });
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

  function watch() {
    var sections = Array.prototype.slice.call(document.querySelectorAll('[data-lazy-section]'));
    if (!sections.length) return;
    if (!('IntersectionObserver' in window)) {
      sections.forEach(hydrate);
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          io.unobserve(entry.target);
          hydrate(entry.target);
        }
      });
    }, { rootMargin: '200px' });
    sections.forEach(function (s) { io.observe(s); });
  }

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
    if (document.querySelector('[data-auto-submit]')) loadModule('auto-submit.js');
    if (document.getElementById('dropzone')) loadModule('upload.js');
    if (document.getElementById('member-rows')) loadModule('committee-rows.js');
    if (document.querySelector('[data-document-filter]')) loadModule('document-filter.js');
    if (document.querySelector('[data-doc-tabs]')) loadModule('document-tabs.js');
  }

  paintImages(document);
  watch();
  hydrateForHash();
  loadModules();

  window.UIMLazy = { hydrate: hydrate, paintImages: paintImages };
})();
