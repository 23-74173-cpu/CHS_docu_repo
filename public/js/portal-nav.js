/*
 * Partial-page navigation for the authenticated portals.
 * ---------------------------------------------------------------------------
 * Same-origin GET anchor clicks swap only `.main .wrap` (sidebar + topbar
 * stay mounted) instead of reloading the whole document. Everything else
 * falls back to normal browser navigation:
 *
 * - modified clicks, new tabs/windows, downloads, hash links, external URLs
 * - redirects (login/session expiry), non-HTML responses (downloads),
 *   error statuses (403/404/419/500 render as full pages)
 * - responses without the portal shell (login page, draft preview)
 * - forms, logout, OAuth: never intercepted (anchors only)
 * - dirty tracked forms: shared confirm modal first, full navigation after
 *
 * Per-content JavaScript is rebuilt through window.UIMPage.init() (see
 * public/js/ui.js); delegated handlers (confirm modal, submit guard,
 * sidebar) survive the swap untouched.
 */
(function () {
  'use strict';

  var CONTENT_SELECTOR = '.main .wrap';
  var sequence = 0;
  var activeController = null;
  var pendingUrl = null;
  var lastUrl = window.location.href;
  var SCROLL_STATE_KEY = 'uimPortalScroll';

  function contentRoot() {
    return document.querySelector(CONTENT_SELECTOR);
  }

  function normalizedUrl(value) {
    var url = new URL(value, window.location.href);
    url.hash = '';
    return url.href;
  }

  // The server marks which persistent shell composes the page
  // (layouts/base.blade.php). Documents workspace pages render without the
  // sidebar, so crossing a shell boundary must be a full document load.
  function shellOf(doc) {
    return doc.documentElement.getAttribute('data-uim-shell') || 'portal';
  }

  function sameDocument(url) {
    return normalizedUrl(url) === normalizedUrl(window.location.href);
  }

  function interceptable(link) {
    if (!link || !link.href) return false;
    if (link.target && link.target !== '_self') return false;
    if (link.hasAttribute('download')) return false;
    if (link.hasAttribute('data-no-portal-nav')) return false;
    var href = link.getAttribute('href');
    if (!href || href.charAt(0) === '#') return false;
    // Region-filtered lists and confirmed actions keep their own handlers:
    // async fragments update in place, confirmations must run first.
    if (link.hasAttribute('data-confirm')) return false;
    if (link.hasAttribute('data-async-reset') || link.hasAttribute('data-document-reset')) return false;
    // Folder navigation is owned by document-filter.js so it can swap only
    // the workspace content and keep the current scroll position.
    if (link.closest('[data-folder-workspace]')) return false;
    if (link.closest('[data-document-results], [data-async-results], [data-request-results], [data-committee-request-results]')) return false;
    try {
      var url = new URL(link.href, window.location.href);
      if (url.origin !== window.location.origin) return false;
      // Hash-only movement on the same page stays native.
      if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;
    } catch (err) {
      return false;
    }
    return true;
  }

  function dirtyForm() {
    return document.querySelector('form[data-track-dirty][data-dirty]');
  }

  function saveScrollState() {
    try {
      var state = Object.assign({}, window.history.state || {});
      state[SCROLL_STATE_KEY] = { x: window.scrollX || 0, y: window.scrollY || 0 };
      window.history.replaceState(state, '', window.location.href);
    } catch (err) { /* history can be unavailable in constrained documents */ }
  }

  function savedScrollState() {
    var value = window.history.state && window.history.state[SCROLL_STATE_KEY];
    if (!value || !Number.isFinite(value.x) || !Number.isFinite(value.y)) return null;
    return { x: Math.max(0, value.x), y: Math.max(0, value.y) };
  }

  /* Route a dirty-form abandon through the shared confirm modal: the proxy
     link carries data-confirm, so uim-confirm.js asks first and navigates
     normally on approval. Returns true when the modal took over. */
  function confirmDiscard(link) {
    if (!dirtyForm()) return false;
    var proxy = document.createElement('a');
    proxy.href = link.href;
    proxy.setAttribute('data-confirm', '');
    proxy.setAttribute('data-confirm-title', 'Discard unsaved changes?');
    proxy.setAttribute('data-confirm-message', 'Edits on this page are lost. Saved drafts are kept.');
    proxy.setAttribute('data-confirm-action', 'Discard changes');
    proxy.setAttribute('data-confirm-variant', 'danger');
    document.body.appendChild(proxy);
    proxy.click();
    proxy.remove();
    return true;
  }

  function closeDrawer() {
    if (document.documentElement.classList.contains('sidebar-open')) {
      var close = document.getElementById('sidebarClose');
      if (close) close.click();
    }
  }

  function setActiveLink(url) {
    var path = new URL(url, window.location.href).pathname;
    var best = null;
    var bestLength = -1;
    Array.prototype.forEach.call(document.querySelectorAll('#appSidebar .side-link[href]'), function (link) {
      var linkPath;
      try {
        linkPath = new URL(link.href, window.location.href).pathname;
      } catch (err) {
        return;
      }
      var match = linkPath !== '/' && (path === linkPath || path.indexOf(linkPath + '/') === 0);
      link.classList.remove('active');
      link.removeAttribute('aria-current');
      if (match && linkPath.length > bestLength) {
        best = link;
        bestLength = linkPath.length;
      }
    });
    if (best) {
      best.classList.add('active');
      best.setAttribute('aria-current', 'page');
    }
  }

  function swapContent(url, options) {
    options = options || {};
    var current = contentRoot();
    if (!current || !window.fetch || !window.DOMParser) {
      window.location.assign(url);
      return;
    }
    if (!options.force && (url === pendingUrl || sameDocument(url))) return;

    if (activeController) activeController.abort();
    activeController = new AbortController();
    var mySequence = ++sequence;
    pendingUrl = url;
    current.setAttribute('aria-busy', 'true');
    current.classList.add('is-swapping');

    fetch(url, {
      credentials: 'same-origin',
      headers: {
        Accept: 'text/html',
        'X-Requested-With': 'XMLHttpRequest',
        'X-Portal-Nav': 'content',
      },
      signal: activeController.signal,
    })
      .then(function (response) {
        if (mySequence !== sequence || !current.isConnected) return null;
        // Auth redirects, session expiry, downloads, and error pages all
        // render correctly as full navigations — never injected.
        if (response.redirected) {
          window.location.assign(response.url);
          throw new Error('Redirected');
        }
        if (!response.ok) {
          window.location.assign(url);
          throw new Error('HTTP');
        }
        var contentType = response.headers.get('content-type') || '';
        if (contentType.indexOf('text/html') === -1) {
          window.location.assign(url);
          throw new Error('Non-HTML');
        }
        return response.text();
      })
      .then(function (html) {
        if (html === null || mySequence !== sequence) return;
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        var next = parsed.querySelector(CONTENT_SELECTOR);
        if (!next) {
          window.location.assign(url);
          throw new Error('No portal shell');
        }
        if (shellOf(parsed) !== shellOf(document)) {
          // Back/forward already sits on the target URL (reload restores it);
          // the click path still points at the previous document.
          if (options.history === 'none') window.location.reload();
          else window.location.assign(url);
          throw new Error('Shell boundary');
        }
        var live = contentRoot();
        if (!live) {
          window.location.assign(url);
          return;
        }
        next.setAttribute('aria-busy', 'false');
        if (window.UIMPage && window.UIMPage.destroy) window.UIMPage.destroy(live);
        live.replaceWith(next);
        document.dispatchEvent(new CustomEvent('uim:results-updated', { detail: { region: next } }));

        var title = parsed.querySelector('title');
        if (title) document.title = title.textContent;
        var section = parsed.querySelector('.topbar-section');
        var page = parsed.querySelector('.topbar-title');
        var liveSection = document.querySelector('.topbar-section');
        var livePage = document.querySelector('.topbar-title');
        if (liveSection && !section) liveSection.remove();
        else if (section && liveSection) liveSection.textContent = section.textContent;
        else if (section && livePage) livePage.before(section.cloneNode(true));
        if (page && livePage) livePage.textContent = page.textContent;
        // Refresh persistent account indicators from the authorized response.
        // Keep the existing buttons/panels so their menu handlers stay attached.
        ['notifBtn', 'notifPanel', 'profileBtn', 'profileMenu'].forEach(function (id) {
          var source = parsed.getElementById(id);
          var target = document.getElementById(id);
          if (!source || !target) return;
          target.innerHTML = source.innerHTML;
          if (source.hasAttribute('aria-label')) target.setAttribute('aria-label', source.getAttribute('aria-label'));
          if (target.hasAttribute('aria-expanded')) target.setAttribute('aria-expanded', 'false');
          if (id === 'notifPanel' || id === 'profileMenu') target.hidden = true;
        });
        setActiveLink(url);

        if (options.history === 'push' && normalizedUrl(url) !== normalizedUrl(window.location.href)) {
          window.history.pushState({ uimPortalNav: true }, '', url);
        }
        lastUrl = normalizedUrl(window.location.href);

        closeDrawer();
        if (window.UIMPage) window.UIMPage.init(next);
        if (window.UIMLazy) window.UIMLazy.paintImages(next);

        // ?modal=<id> deep links keep working after a swap.
        try {
          var want = new URL(url, window.location.href).searchParams.get('modal');
          if (want && window.UIMModal) window.UIMModal.open(want);
        } catch (err) { /* ignore */ }

        var scroll = options.restoreScroll ? savedScrollState() : null;
        window.scrollTo(scroll ? scroll.x : 0, scroll ? scroll.y : 0);
        if (!next.hasAttribute('tabindex')) next.setAttribute('tabindex', '-1');
        if (next.focus && !next.contains(document.activeElement)) next.focus({ preventScroll: true });
        pendingUrl = null;
      })
      .catch(function (error) {
        if (error.name === 'AbortError' || mySequence !== sequence) return;
        if (error.message === 'Redirected' || error.message === 'HTTP' || error.message === 'No portal shell' || error.message === 'Non-HTML' || error.message === 'Shell boundary') return;
        // Offline or failed fetch: full navigation retries (and shows the
        // error page when appropriate) instead of stranding the user.
        window.location.assign(url);
      })
      .finally(function () {
        if (mySequence !== sequence) return;
        pendingUrl = null;
        var live = contentRoot();
        if (live) {
          live.setAttribute('aria-busy', 'false');
          live.classList.remove('is-swapping');
        }
      });
  }

  document.addEventListener('click', function (event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    var link = event.target.closest ? event.target.closest('a[href]') : null;
    if (!link || !interceptable(link)) return;
    // An open dialog owns the interaction: swapping its markup out from
    // under it would strand scroll-lock and focus. Full navigation instead.
    if (document.querySelector('.uim-modal.is-open')) return;
    if (sameDocument(link.href)) {
      event.preventDefault();
      return;
    }
    event.preventDefault();
    if (confirmDiscard(link)) return;
    saveScrollState();
    swapContent(link.href, { history: 'push' });
  });

  window.addEventListener('popstate', function () {
    var state = window.history.state || {};
    if (state.uimFolder || state.uimDocuments) return;
    if (dirtyForm()) {
      // The history entry already moved. Restore the committed URL while the
      // shared confirmation asks; approval performs a full navigation to the
      // intended entry and discards the edits.
      var target = window.location.href;
      try {
        window.history.pushState({ uimPortalNav: true }, '', lastUrl);
      } catch (err) { /* history can be unavailable in constrained documents */ }
      confirmDiscard({ href: target });
      return;
    }
    swapContent(window.location.href, { history: 'none', force: true, restoreScroll: true });
  });
})();
