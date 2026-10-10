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

  function fetchSection(section, body, src) {
    statusOf(section, 'Loading section…');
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
        document.dispatchEvent(new CustomEvent('uim:section-loaded', { detail: { id: section.id } }));
      })
      .catch(function () {
        statusOf(section, 'Could not load this section.');
        showRetry(section, body, src);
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
  var moduleBase = null;
  try {
    moduleBase = new URL('./pages/', document.currentScript && document.currentScript.src ? document.currentScript.src : '/js/ui.js');
  } catch (err) {
    moduleBase = null;
  }
  function loadModule(name) {
    if (!moduleBase) return;
    import(new URL(name, moduleBase).href).catch(function () { /* optional enhancement */ });
  }
  function loadModules() {
    if (document.querySelector('[data-auto-submit]')) loadModule('auto-submit.js');
    if (document.getElementById('dropzone')) loadModule('upload.js');
    if (document.getElementById('member-rows')) loadModule('committee-rows.js');
  }

  paintImages(document);
  watch();
  hydrateForHash();
  loadModules();

  window.UIMLazy = { hydrate: hydrate, paintImages: paintImages };
})();
