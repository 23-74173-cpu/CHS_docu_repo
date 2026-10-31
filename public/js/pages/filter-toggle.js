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

  function resetHref(panel) {
    var link = panel.querySelector('.filter-actions a[href], [data-async-reset], [data-document-reset]');
    return link ? link.getAttribute('href') : null;
  }

  function paintToggle(panel) {
    var toggle = panel.querySelector('[data-filter-toggle]');
    if (!toggle) return;
    var expanded = toggle.getAttribute('aria-expanded') === 'true';
    var open = toggle.querySelector('[data-eye-open]');
    var closed = toggle.querySelector('[data-eye-closed]');
    if (open) open.hidden = !expanded;
    if (closed) closed.hidden = expanded;
    var active = countActive(panel.querySelector('form'));
    var label = expanded ? 'Hide filters' : 'Show filters';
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

  function sync(panel) {
    var badge = panel.querySelector('[data-filter-count]');
    var shortcut = panel.querySelector('[data-filter-reset-shortcut]');
    var form = panel.querySelector('form');
    if (!badge && !shortcut) return;
    var active = countActive(form);
    if (badge) {
      badge.hidden = active === 0;
      badge.textContent = active > 0 ? String(active > 99 ? '99+' : active) : '';
    }
    if (shortcut) {
      var href = resetHref(panel);
      if (active > 0 && href) {
        shortcut.hidden = false;
        shortcut.setAttribute('href', href);
      } else {
        shortcut.hidden = true;
        shortcut.removeAttribute('href');
      }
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
      setExpanded(panel, toggle.getAttribute('aria-expanded') !== 'true');
    });

    var form = panel.querySelector('form');
    if (form) {
      form.addEventListener('input', function () { sync(panel); });
      form.addEventListener('change', function () { sync(panel); });
    }
    sync(panel);
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-filter-panel]').forEach(initPanel);
  }

  if (window.matchMedia) {
    var mq = window.matchMedia(MOBILE);
    var onChange = function () {
      document.querySelectorAll('[data-filter-panel]').forEach(function (panel) {
        if (panel.hasAttribute('data-user-toggled')) return;
        setExpanded(panel, !mq.matches);
      });
    };
    if (mq.addEventListener) mq.addEventListener('change', onChange);
    else if (mq.addListener) mq.addListener(onChange);
  }

  init(document);
  window.UIMFilterToggle = { init: init, sync: sync };
})();
