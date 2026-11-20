/* Page filters keep their real forms inside the single navbar Options panel.
   Non-navbar consumers retain the expanded desktop/no-JS fallback. */
(function () {
  'use strict';

  var MOBILE = '(max-width: 767px)';
  // Below this width the navbar panel renders as the shared bottom sheet
  // (public/css/mobile-bottom-sheets.css); the popover geometry is CSS-owned.
  var SHEET = '(max-width: 639px)';
  var SHEET_CLASS = 'uim-filter-sheet-open';
  var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

  function sheetControls(panel) {
    var body = panel.querySelector('[data-filter-body]');
    return body ? Array.from(body.querySelectorAll(FOCUSABLE)).filter(function (node) {
      return node.getClientRects().length && !node.closest('[hidden],[inert]');
    }) : [];
  }

  function isMobile() {
    return window.matchMedia && window.matchMedia(MOBILE).matches;
  }

  function isSheet(panel) {
    return !!panel.closest('[data-topbar-contextual]') && window.matchMedia && window.matchMedia(SHEET).matches;
  }

  function syncSheetLock() {
    document.querySelectorAll('[data-filter-panel]').forEach(syncSheetOverlay);
    var open = Array.prototype.some.call(document.querySelectorAll('[data-filter-panel]:not([data-collapsed])'), isSheet);
    document.documentElement.classList.toggle(SHEET_CLASS, open);
  }

  function covered(panel) {
    var body = panel.querySelector('[data-filter-body]');
    return window.UIMModal?.has?.(body) && !window.UIMModal.isTop(body);
  }

  function syncSheetOverlay(panel) {
    var body = panel.querySelector('[data-filter-body]');
    var modal = window.UIMModal;
    if (!body || !modal || !modal.adopt) return;
    if (!panel.hasAttribute('data-collapsed') && isSheet(panel)) {
      if (modal.has(body)) return;
      panel.__uimFilterSemantics = ['role', 'aria-modal', 'aria-label'].map(function (name) { return [name, body.getAttribute(name)]; });
      body.setAttribute('role', 'dialog');
      body.setAttribute('aria-modal', 'true');
      body.setAttribute('aria-label', panel.querySelector('.filters-label')?.textContent || 'Filters');
      modal.adopt(body, { trigger: panel.querySelector('[data-filter-toggle]'), onDismiss: function () {
        setExpanded(panel, false);
        panel.querySelector('[data-filter-toggle]')?.focus();
      } });
    } else if (panel.__uimFilterSemantics) {
      modal.release(body, { restoreFocus: false });
      panel.__uimFilterSemantics.forEach(function (attribute) {
        if (attribute[1] === null) body.removeAttribute(attribute[0]);
        else body.setAttribute(attribute[0], attribute[1]);
      });
      delete panel.__uimFilterSemantics;
    }
  }

  function countActive(form) {
    if (!form) return 0;
    var n = 0;
    Array.prototype.forEach.call(form.querySelectorAll('input, select, textarea'), function (el) {
      if (el.type === 'hidden') return;
      if (['sort', 'dir', 'view'].indexOf(el.name) !== -1 || el.hasAttribute('data-topbar-sort')) return;
      if (el.type === 'checkbox' || el.type === 'radio') {
        if (el.checked) n++;
        return;
      }
      if (el.type === 'submit' || el.type === 'button') return;
      if (typeof el.value === 'string' && el.value.trim() !== '') n++;
    });
    return n;
  }

  function paintToggle(panel) {
    var toggle = panel.querySelector('[data-filter-toggle]');
    if (!toggle) return;
    var expanded = toggle.getAttribute('aria-expanded') === 'true';
    var active = countActive(panel.querySelector('form'));
    var label = expanded ? 'Hide options' : 'Show options';
    if (active > 0) label += ', ' + active + ' active';
    toggle.setAttribute('aria-label', label);
  }

  function setExpanded(panel, expanded) {
    var toggle = panel.querySelector('[data-filter-toggle]');
    if (!toggle) return;
    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    if (expanded) panel.removeAttribute('data-collapsed');
    else panel.setAttribute('data-collapsed', '');
    var body = panel.querySelector('[data-filter-body]');
    if (body) body.inert = !expanded;
    if (expanded) positionPanel(panel);
    syncSheetLock();
    paintToggle(panel);
    if (expanded && isSheet(panel) && !covered(panel)) {
      var first = sheetControls(panel)[0];
      if (first) first.focus({ preventScroll: true });
    }
  }

  function positionPanel(panel) {
    if (!panel.closest('[data-topbar-contextual]')) return;
    var toggle = panel.querySelector('[data-filter-toggle]');
    var body = panel.querySelector('[data-filter-body]');
    if (!toggle || !body) return;
    if (isSheet(panel)) {
      body.style.width = '';
      body.style.left = '';
      body.style.top = '';
      body.style.maxHeight = '';
      return;
    }
    var anchor = toggle.getBoundingClientRect();
    var width = Math.min(360, window.innerWidth - 24);
    var top = Math.max(12, anchor.bottom + 8);
    body.style.width = width + 'px';
    body.style.left = Math.max(12, Math.min(anchor.right - width, window.innerWidth - width - 12)) + 'px';
    body.style.top = top + 'px';
    var referenceHeight = window.innerWidth <= 600 ? window.innerHeight * 0.75 : Math.min(window.innerHeight * 0.72, 650);
    body.style.maxHeight = Math.max(0, Math.min(window.innerHeight - top - 12, referenceHeight)) + 'px';
  }

  function closeOtherPopovers(current) {
    document.querySelectorAll('[data-filter-panel]').forEach(function (panel) {
      if (panel !== current) setExpanded(panel, false);
    });
  }

  function sync(panel) {
    var badge = panel.querySelector('[data-filter-count]');
    var form = panel.querySelector('form');
    if (!badge) return;
    var active = countActive(form);
    if (badge) {
      badge.hidden = active === 0;
      badge.textContent = active > 0 ? active + ' active filter' + (active === 1 ? '' : 's') : '';
    }
    paintToggle(panel);
  }

  function initPanel(panel) {
    if (!panel || panel.dataset.filterReady) return;
    panel.dataset.filterReady = '1';
    var toggle = panel.querySelector('[data-filter-toggle]');
    var body = panel.querySelector('[data-filter-body]');
    if (!toggle || !body) return;

    setExpanded(panel, !isMobile() && !panel.closest('[data-topbar-contextual]'));

    toggle.addEventListener('click', function () {
      panel.setAttribute('data-user-toggled', '1');
      var expanded = toggle.getAttribute('aria-expanded') !== 'true';
      if (expanded) closeOtherPopovers(panel);
      setExpanded(panel, expanded);
    });

    panel.querySelector('[data-filter-close]')?.addEventListener('click', function () {
      setExpanded(panel, false);
      toggle.focus();
    });

    // The sheet backdrop is the panel's own ::before, so its clicks target the
    // panel element itself; values stay in the form, nothing is reset.
    panel.addEventListener('click', function (event) {
      if (event.target !== panel || !isSheet(panel)) return;
      setExpanded(panel, false);
      toggle.focus();
    });

    panel.querySelector('[data-filter-apply]')?.addEventListener('click', function () {
      var form = panel.querySelector('form');
      if (!form) return;
      if (typeof form.requestSubmit === 'function') form.requestSubmit();
      else form.submit();
    });

    var form = panel.querySelector('form');
    if (form) {
      form.addEventListener('input', function () { sync(panel); });
      form.addEventListener('change', function (event) {
        sync(panel);
        // In the mobile sheet, non-async forms wait for Apply so several filters can be chosen.
        if (!form.hasAttribute('data-async-filter') && !isSheet(panel) && event.target.matches('select, input[type="date"], input[type="checkbox"]')) {
          if (typeof form.requestSubmit === 'function') form.requestSubmit();
          else form.submit();
        }
      });
    }
    sync(panel);
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-filter-panel]').forEach(initPanel);
  }

  document.addEventListener('click', function (event) {
    document.querySelectorAll('[data-filter-panel]:not([data-collapsed])').forEach(function (panel) {
      if (!panel.contains(event.target) && !covered(panel)) setExpanded(panel, false);
    });
  }, true);

  document.addEventListener('keydown', function (event) {
    if (event.defaultPrevented) return;
    var panel = document.querySelector('[data-filter-panel]:not([data-collapsed])');
    if (panel && covered(panel)) return;
    // When available, the shared owner handles Tab/Escape for the mobile sheet.
    if (panel && window.UIMModal?.has?.(panel.querySelector('[data-filter-body]'))) return;
    if (event.key === 'Tab' && panel && isSheet(panel)) {
      var controls = sheetControls(panel);
      if (!controls.length) return;
      var first = controls[0], last = controls[controls.length - 1];
      if (!controls.includes(document.activeElement) || (event.shiftKey && document.activeElement === first)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
      return;
    }
    if (event.key !== 'Escape') return;
    if (panel) {
      event.preventDefault();
      setExpanded(panel, false);
      panel.querySelector('[data-filter-toggle]')?.focus();
      return;
    }
  });

  document.addEventListener('change', function (event) {
    var sort = event.target.closest('[data-topbar-sort]');
    if (sort && sort.value) window.location.assign(sort.value);
  });

  window.addEventListener('resize', function () {
    document.querySelectorAll('[data-filter-panel]:not([data-collapsed])').forEach(positionPanel);
    syncSheetLock();
  });

  if (window.matchMedia) {
    var mq = window.matchMedia(MOBILE);
    var onChange = function () {
      document.querySelectorAll('[data-filter-panel]').forEach(function (panel) {
        if (panel.hasAttribute('data-user-toggled')) return;
        setExpanded(panel, !panel.closest('[data-topbar-contextual]') && !mq.matches);
      });
    };
    if (mq.addEventListener) mq.addEventListener('change', onChange);
    else if (mq.addListener) mq.addListener(onChange);
  }

  init(document);
  window.UIMFilterToggle = {
    init: init, sync: sync,
    close: function (panel) { if (!covered(panel)) setExpanded(panel, false); },
    destroy: function (scope) {
      document.querySelectorAll('[data-filter-panel]').forEach(function (panel) {
        if (scope.contains(panel) || (scope.dataset?.topbarRootId && panel.dataset.topbarOwner === scope.dataset.topbarRootId)) setExpanded(panel, false);
      });
    },
  };
})();
