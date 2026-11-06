/*
 * Collapsible sidebar shell (desktop rail + mobile drawer).
 * ---------------------------------------------------------------------------
 * - Desktop (>=1024px): the hamburger toggles an icon-only rail. The choice
 *   persists in localStorage under "sidebar-collapsed" (see the pre-paint
 *   snippet in layouts/base.blade.php that applies it before first paint).
 * - Mobile (<1024px): the sidebar is an off-canvas drawer. It closes on
 *   backdrop click, Esc, and nav-link click; focus is trapped while open
 *   and restored to the hamburger on close; body scroll is locked.
 * - The collapsed-rail preference never affects the drawer: rail styles
 *   only exist inside the desktop media query, so the drawer always shows
 *   full labels.
 * - Log out keeps working in every state: it is a plain form submit, so
 *   the shared confirm modal (uim-confirm.js) intercepts it as usual.
 */
(function () {
  'use strict';

  var KEY = 'sidebar-collapsed';
  var btn = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('appSidebar');
  var backdrop = document.getElementById('sidebarBackdrop');
  var closeBtn = document.getElementById('sidebarClose');
  if (!btn || !sidebar) return;

  var desktop = window.matchMedia('(min-width: 1024px)');

  function read() {
    try {
      return localStorage.getItem(KEY) === '1';
    } catch (err) {
      return false;
    }
  }

  function write(collapsed) {
    try {
      localStorage.setItem(KEY, collapsed ? '1' : '0');
    } catch (err) { /* private mode etc: preference just won't persist */ }
  }

  function isDrawerOpen() {
    return document.documentElement.classList.contains('sidebar-open');
  }

  function syncButton() {
    if (!desktop.matches) {
      btn.setAttribute('aria-expanded', isDrawerOpen() ? 'true' : 'false');
      btn.setAttribute('aria-label', isDrawerOpen() ? 'Close navigation' : 'Open navigation');
      return;
    }
    var collapsed = document.documentElement.classList.contains('sidebar-collapsed');
    btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    btn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
  }

  function focusables() {
    return Array.prototype.slice.call(
      sidebar.querySelectorAll('a[href], button:not([disabled])')
    ).filter(function (el) {
      return el.offsetParent !== null;
    });
  }

  function onKey(e) {
    // The modal runtime owns keyboard input while any dialog is open or closing.
    // In particular, do not process the same Escape after the top modal closes.
    if (e.defaultPrevented || document.documentElement.classList.contains('uim-modal-open')) return;
    if (!isDrawerOpen() || desktop.matches) return;
    if (e.key === 'Escape') {
      e.preventDefault();
      closeDrawer(true);
      return;
    }
    if (e.key !== 'Tab') return;
    var list = focusables();
    if (!list.length) {
      e.preventDefault();
      return;
    }
    var first = list[0];
    var last = list[list.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }

  function openDrawer() {
    document.documentElement.classList.add('sidebar-open');
    if (backdrop) backdrop.hidden = false;
    document.body.classList.add('drawer-locked');
    syncButton();
    var first = focusables()[0];
    if (first) first.focus();
    document.addEventListener('keydown', onKey);
  }

  function closeDrawer(refocus) {
    document.documentElement.classList.remove('sidebar-open');
    if (backdrop) backdrop.hidden = true;
    document.body.classList.remove('drawer-locked');
    document.removeEventListener('keydown', onKey);
    syncButton();
    if (refocus) btn.focus();
  }

  btn.addEventListener('click', function () {
    if (desktop.matches) {
      var collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
      write(collapsed);
      syncButton();
    } else if (isDrawerOpen()) {
      closeDrawer(false);
    } else {
      openDrawer();
    }
  });

  if (backdrop) {
    backdrop.addEventListener('click', function () {
      closeDrawer(false);
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      closeDrawer(true);
    });
  }

  function isSameDestination(link) {
    try {
      var target = new URL(link.href, window.location.href);
      return target.origin === window.location.origin
        && target.pathname === window.location.pathname
        && target.search === window.location.search;
    } catch (err) {
      return false;
    }
  }

  // Avoid a full reload when the clicked link is already the current page.
  // Modified clicks, new-window links, query changes, and other destinations
  // retain normal browser navigation behavior.
  sidebar.addEventListener('click', function (e) {
    var link = e.target.closest && e.target.closest('a[href]');
    if (!link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (link.target && link.target !== '_self') return;

    if (isSameDestination(link)) {
      e.preventDefault();
    }

    if (!desktop.matches && isDrawerOpen()) {
      closeDrawer(false);
    }
  });

  // Keep ARIA in sync if the viewport crosses the breakpoint.
  if (typeof desktop.addEventListener === 'function') {
    desktop.addEventListener('change', function () {
      if (isDrawerOpen() && desktop.matches) closeDrawer(false);
      else syncButton();
    });
  }

  syncButton();
})();

/*
 * Icon-rail tooltips (collapsed desktop rail only).
 * ---------------------------------------------------------------------------
 * The rail uses overflow-x:hidden, which would clip CSS bubbles, so the tip
 * is a single fixed-position element (.rail-tip in layouts/base.blade.php)
 * that escapes the rail. Shown on hover and keyboard focus using the link's
 * aria-label; the native title is stashed while shown so tooltips never
 * double up. No-op unless the collapsed rail is active.
 */
(function () {
  'use strict';

  var tip = null;
  var current = null;

  function ensure() {
    if (tip) return tip;
    tip = document.createElement('div');
    tip.className = 'rail-tip';
    tip.setAttribute('role', 'tooltip');
    tip.hidden = true;
    document.body.appendChild(tip);
    return tip;
  }

  function railActive() {
    return window.matchMedia('(min-width: 1024px)').matches &&
      document.documentElement.classList.contains('sidebar-collapsed');
  }

  function linkOf(target) {
    return target && target.closest ? target.closest('#appSidebar .side-link') : null;
  }

  function show(link) {
    if (!railActive()) return;
    var label = link.getAttribute('aria-label');
    if (!label) return;
    var el = ensure();
    if (link.hasAttribute('title')) {
      link.setAttribute('data-rail-title', link.getAttribute('title'));
      link.removeAttribute('title');
    }
    el.textContent = label;
    el.hidden = false;
    var r = link.getBoundingClientRect();
    var top = Math.max(8, Math.min(r.top + r.height / 2 - el.offsetHeight / 2, window.innerHeight - el.offsetHeight - 8));
    el.style.top = top + 'px';
    el.style.left = (r.right + 10) + 'px';
  }

  function hide(link) {
    if (link && link.hasAttribute('data-rail-title')) {
      link.setAttribute('title', link.getAttribute('data-rail-title'));
      link.removeAttribute('data-rail-title');
    }
    if (tip) tip.hidden = true;
  }

  function track(link) {
    if (link === current) return;
    if (current) hide(current);
    current = link;
    if (link) show(link);
  }

  document.addEventListener('mouseover', function (e) { track(linkOf(e.target)); });
  document.addEventListener('mouseout', function (e) {
    var link = linkOf(e.target);
    if (link && link === current && !(e.relatedTarget && link.contains(e.relatedTarget))) {
      hide(link);
      current = null;
    }
  });
  document.addEventListener('focusin', function (e) { track(linkOf(e.target)); });
  document.addEventListener('focusout', function () {
    if (current) { hide(current); current = null; }
  });
  document.addEventListener('scroll', function () {
    if (current) { hide(current); current = null; }
  }, true);
  window.addEventListener('resize', function () {
    if (current) { hide(current); current = null; }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && current) { hide(current); current = null; }
  });
})();
