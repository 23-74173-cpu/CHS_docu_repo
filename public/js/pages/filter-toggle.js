/* Shared collapsible filter panels (all filter-card instances).
   An eye-icon toggle in the card corner collapses/expands the panel on
   every viewport: expanded by default on desktop, collapsed by default
   below 768px. A badge counts active filters and a Reset shortcut appears
   when any are active. Real <button> with aria-expanded + aria-controls;
   height transition respects prefers-reduced-motion via CSS. Active =
   non-empty text/search/date/select or checked box, ignoring hidden inputs. */
(function () {
  'use strict';

  var MOBILE = '(max-width: 767px)';

  function isMobile() {
    return window.matchMedia && window.matchMedia(MOBILE).matches;
  }

  function countActive(form) {
    if (!form) return 0;
    var n = 0;
    Array.prototype.forEach.call(form.querySelectorAll('input, select, textarea'), function (el) {
      if (el.type === 'hidden') return;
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
    paintToggle(panel);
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
      badge.textContent = active > 0 ? String(active > 99 ? '99+' : active) : '';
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

    var form = panel.querySelector('form');
    if (form) {
      form.addEventListener('input', function () { sync(panel); });
      form.addEventListener('change', function (event) {
        sync(panel);
        if (!form.hasAttribute('data-async-filter') && event.target.matches('select, input[type="date"], input[type="checkbox"]')) {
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

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var panel = document.querySelector('[data-filter-panel]:not([data-collapsed])');
    if (panel) {
      setExpanded(panel, false);
      panel.querySelector('[data-filter-toggle]')?.focus();
      return;
    }
  });

  document.addEventListener('change', function (event) {
    var sort = event.target.closest('[data-topbar-sort]');
    if (sort && sort.value) window.location.assign(sort.value);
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
  window.UIMFilterToggle = { init: init, sync: sync };
})();
