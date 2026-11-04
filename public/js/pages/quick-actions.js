/* Floating quick-action button (speed dial, <x-quick-actions />).
   Pages declare .qa-item links/buttons via @push('quick-actions'); this
   module collects them into the dial (max 4, else top 3 + More), appends
   the universal Scroll-to-top item, and wires: expand/collapse with
   stagger, outside-click/Escape close, arrow-key navigation, focus return,
   programmatic clicks (data-qa-click), section scrolls (data-qa-scroll),
   reload (data-qa-reload), per-tab visibility (data-qa-show-on-tab),
   save-bar lift, modal/drawer hiding, and idle fade. Vanilla JS. */
(function () {
  'use strict';

  var IDLE_MS = 3000;
  var TOP_Y = 300;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function normalize(item) {
    var icon = item.querySelector('svg.icon, .icon');
    if (icon && !icon.closest('.qa-ic')) {
      var wrap = document.createElement('span');
      wrap.className = 'qa-ic';
      wrap.setAttribute('aria-hidden', 'true');
      icon.parentNode.insertBefore(wrap, icon);
      wrap.appendChild(icon);
    }
    var label = item.querySelector('.qa-label');
    if (!label) {
      label = document.createElement('span');
      label.className = 'qa-label';
      var texts = [];
      Array.prototype.slice.call(item.childNodes).forEach(function (node) {
        if (node === label) return;
        if (node.nodeType === 3 && node.textContent.trim() !== '') texts.push(node);
        else if (node.nodeType === 1 && !node.classList.contains('qa-ic')) texts.push(node);
      });
      texts.forEach(function (node) { label.appendChild(node); });
      item.appendChild(label);
    }
    return item;
  }

  function visibleItems(dial) {
    return Array.prototype.filter.call(dial.querySelectorAll('.qa-item'), function (el) {
      return !el.hidden && el.offsetParent !== null;
    });
  }

  function initRoot(root) {
    if (!root || root.dataset.qaReady) return;
    if (document.querySelector('[data-folder-workspace]')) {
      root.remove();
      return;
    }
    var source = document.querySelector('[data-qa-source]');
    var declared = source
      ? Array.prototype.slice.call(source.querySelectorAll('.qa-item'))
      : [];
    if (!declared.length) return; // No actions: stay hidden entirely.
    root.dataset.qaReady = '1';

    var dial = root.querySelector('[data-qa-dial]');
    var main = root.querySelector('[data-qa-main]');
    if (!dial || !main) return;

    declared.forEach(function (item) { dial.appendChild(normalize(item)); });

    // Drop scroll actions whose target section is not rendered at all (e.g. a
    // role-gated card). Tab-scoped items are exempt: hidden panels stay in
    // the DOM, so their targets resolve once the tab activates.
    Array.prototype.forEach.call(dial.querySelectorAll('[data-qa-scroll]'), function (item) {
      if (!item.hasAttribute('data-qa-show-on-tab') && !document.querySelector(item.getAttribute('data-qa-scroll'))) {
        item.hidden = true;
        item.setAttribute('data-qa-dead', '');
      }
    });
    // A dial left with nothing actionable stays hidden entirely.
    if (!Array.prototype.some.call(dial.querySelectorAll('.qa-item'), function (item) {
      return !item.hidden && !item.hasAttribute('data-qa-dead') && !item.hasAttribute('data-qa-show-on-tab');
    }) && !dial.querySelector('[data-qa-show-on-tab]')) return;

    // Cap: top 3 + More toggle when more than 4 are declared.
    var items = Array.prototype.slice.call(dial.querySelectorAll('.qa-item'));
    var moreBtn = null;
    if (items.length > 4) {
      items.slice(3).forEach(function (item) { item.hidden = true; });
      moreBtn = document.createElement('button');
      moreBtn.type = 'button';
      moreBtn.className = 'qa-item';
      moreBtn.setAttribute('data-qa-more', '');
      moreBtn.innerHTML = '<span class="qa-ic" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></span><span class="qa-label"></span>';
      moreBtn.querySelector('.qa-label').textContent = 'More (' + (items.length - 3) + ')';
      dial.appendChild(moreBtn);
      moreBtn.addEventListener('click', function () {
        var open = root.classList.toggle('qa-more-open');
        items.slice(3).forEach(function (item) { item.hidden = !open; });
        moreBtn.querySelector('.qa-label').textContent = open ? 'Less' : 'More (' + (items.length - 3) + ')';
      });
    }

    // Universal Scroll-to-top (revealed after 300px of scroll).
    var topBtn = document.createElement('button');
    topBtn.type = 'button';
    topBtn.className = 'qa-item';
    topBtn.setAttribute('data-qa-top', '');
    topBtn.setAttribute('aria-label', 'Scroll to top');
    topBtn.hidden = true;
    topBtn.innerHTML = '<span class="qa-ic" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg></span><span class="qa-label">Scroll to top</span>';
    dial.appendChild(topBtn);

    var idleTimer = null;
    function poke() {
      root.classList.remove('qa-idle', 'qa-scrolling');
      if (idleTimer) window.clearTimeout(idleTimer);
      idleTimer = window.setTimeout(function () {
        if (!root.classList.contains('is-open') && !root.contains(document.activeElement)) {
          root.classList.add('qa-idle');
        }
      }, IDLE_MS);
    }

    function isOpen() {
      return root.classList.contains('is-open');
    }

    function open() {
      root.classList.add('is-open');
      main.setAttribute('aria-expanded', 'true');
      poke();
    }

    function close(returnFocus) {
      if (!isOpen()) return;
      root.classList.remove('is-open', 'qa-more-open');
      main.setAttribute('aria-expanded', 'false');
      if (moreBtn) {
        items.slice(3).forEach(function (item) { item.hidden = true; });
        moreBtn.querySelector('.qa-label').textContent = 'More (' + (items.length - 3) + ')';
      }
      poke();
      if (returnFocus) main.focus();
    }
    root.__uimClosePopover = close;

    main.addEventListener('click', function () {
      if (isOpen()) close(false);
      else open();
    });

    // Outside click closes (without stealing focus); Escape closes anywhere.
    document.addEventListener('pointerdown', function (event) {
      if (isOpen() && !root.contains(event.target)) close(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && isOpen() && !root.contains(document.activeElement)) close(false);
    });

    // Escape closes and returns focus; arrows move between mini-actions.
    root.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        event.preventDefault();
        close(true);
        return;
      }
      if (['ArrowDown', 'ArrowUp', 'ArrowRight', 'ArrowLeft', 'Home', 'End'].indexOf(event.key) === -1) return;
      var list = visibleItems(dial);
      var current = list.indexOf(document.activeElement);
      event.preventDefault();
      var next = 0;
      if (event.key === 'Home') next = 0;
      else if (event.key === 'End') next = list.length - 1;
      else if (event.key === 'ArrowDown' || event.key === 'ArrowRight') next = (current + 1) % list.length;
      else next = (current - 1 + list.length) % list.length;
      if (list[next]) list[next].focus();
    });

    // Mini-action triggers.
    dial.addEventListener('click', function (event) {
      var item = event.target.closest('.qa-item');
      if (!item || item === moreBtn) return;
      if (item.hasAttribute('data-qa-top')) {
        event.preventDefault();
        close(false);
        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        return;
      }
      if (item.hasAttribute('data-qa-reload')) {
        event.preventDefault();
        // Browsers restore the scroll position on reload; opt out so a
        // refresh always lands back at the top of the page.
        try {
          if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        } catch (err) { /* old engine: ignore */ }
        window.scrollTo(0, 0);
        window.location.reload();
        return;
      }
      var scrollSel = item.getAttribute('data-qa-scroll');
      if (scrollSel) {
        event.preventDefault();
        var target = document.querySelector(scrollSel);
        close(false);
        if (target) {
          if (target.hasAttribute('hidden')) {
            if (window.notify) window.notify.info('Section unavailable', { message: 'That section is on another tab.' });
            return;
          }
          target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
        }
        return;
      }
      var clickSel = item.getAttribute('data-qa-click');
      if (clickSel) {
        event.preventDefault();
        var control = document.querySelector(clickSel);
        close(false);
        if (control) control.click();
        else if (window.notify) window.notify.error('Action unavailable', { message: 'The related control is not on this page.' });
        return;
      }
      // Plain links navigate natively; just collapse the dial.
      close(false);
    });

    // Per-tab visibility for editor actions (data-qa-show-on-tab="nav").
    function syncTabScope() {
      var active = document.querySelector('[data-editor-panel]:not([hidden])');
      var name = active ? active.getAttribute('data-editor-panel') : null;
      Array.prototype.forEach.call(dial.querySelectorAll('[data-qa-show-on-tab]'), function (item) {
        item.hidden = name !== item.getAttribute('data-qa-show-on-tab');
      });
    }
    if (document.querySelector('[data-editor-tabs]')) {
      // The tabs engine fires uim:tab-switch synchronously on every switch
      // (click, keyboard, back button), so scoping never races the panels.
      document.addEventListener('uim:tab-switch', syncTabScope);
      syncTabScope();
    }

    // Scroll: reveal Scroll-to-top past 300px; sit at ~0.6 while scrolling.
    var scrollTick = false;
    function onScroll() {
      if (scrollTick) return;
      scrollTick = true;
      window.requestAnimationFrame(function () {
        scrollTick = false;
        topBtn.hidden = window.scrollY < TOP_Y;
        root.classList.add('qa-scrolling');
        poke();
      });
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    topBtn.hidden = window.scrollY < TOP_Y;

    // Idle fade restores on any interaction with the FAB.
    ['pointerenter', 'pointerdown', 'touchstart', 'focusin'].forEach(function (name) {
      root.addEventListener(name, poke, { passive: true });
    });

    // Lift above the sticky save bar when it is stuck at the viewport bottom.
    var liftTick = false;
    function syncLift() {
      if (liftTick) return;
      liftTick = true;
      window.requestAnimationFrame(function () {
        liftTick = false;
        var bar = document.querySelector('.editor-savebar');
        var lift = 0;
        if (bar) {
          var rect = bar.getBoundingClientRect();
          if (rect.top < window.innerHeight && rect.bottom > 0) {
            lift = Math.max(0, window.innerHeight - rect.top + 16);
          }
        }
        root.style.setProperty('--qa-lift', lift + 'px');
      });
    }
    window.addEventListener('scroll', syncLift, { passive: true });
    window.addEventListener('resize', syncLift);
    syncLift();

    // Hide while a modal, drawer, or mobile nav is open.
    function overlaysOpen() {
      return !!document.querySelector('.uim-modal.is-open')
        || document.documentElement.classList.contains('sidebar-open')
        || document.body.classList.contains('drawer-locked')
        || document.body.classList.contains('uim-locked');
    }
    function syncOverlay() {
      var hide = overlaysOpen();
      if (hide && isOpen()) close(false);
      root.hidden = hide;
      document.documentElement.classList.toggle('qa-on', !hide);
    }
    if ('MutationObserver' in window) {
      new MutationObserver(syncOverlay).observe(document.documentElement, {
        attributes: true, attributeFilter: ['class'], subtree: true
      });
    }
    syncOverlay();
    if (!root.hidden) document.documentElement.classList.add('qa-on');
    poke();
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-qa-root]').forEach(initRoot);
  }

  init(document);
  window.UIMQuickActions = { init: init };
})();
