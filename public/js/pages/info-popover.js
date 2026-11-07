/* Shared page, KPI and chart information with keyboard/focus management. */
(function () {
  'use strict';

  function init(scope) {
    (scope || document).querySelectorAll('[data-info-popover]').forEach(function (popover) {
      if (popover.dataset.infoReady) return;
      var trigger = popover.querySelector('[data-info-trigger]');
      var panel = popover.querySelector('[data-info-panel]');
      if (!trigger || !panel) return;
      popover.dataset.infoReady = '1';

      function close(restoreFocus) {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        panel.style.left = '';
        panel.style.top = '';
        if (restoreFocus) trigger.focus();
      }

      function fitToViewport() {
        var anchor = trigger.getBoundingClientRect();
        var rect = panel.getBoundingClientRect();
        var width = document.documentElement.clientWidth;
        var left = Math.max(8, Math.min(anchor.right - rect.width, width - rect.width - 8));
        var top = anchor.bottom + 8;
        if (top + rect.height > window.innerHeight - 8) top = Math.max(8, anchor.top - rect.height - 8);
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
      }

      trigger.addEventListener('click', function (event) {
        var open = panel.hidden;
        document.querySelectorAll('[data-info-panel]:not([hidden])').forEach(function (other) {
          other.hidden = true;
          var otherTrigger = other.closest('[data-info-popover]')?.querySelector('[data-info-trigger]');
          if (otherTrigger) otherTrigger.setAttribute('aria-expanded', 'false');
        });
        panel.hidden = !open;
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
          fitToViewport();
          panel.focus();
        }
      });

      trigger.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !panel.hidden) {
          event.preventDefault();
          close(true);
        }
      });

      panel.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          event.preventDefault();
          close(true);
        }
      });
      popover.__uimClosePopover = close;
      popover.__uimFitPopover = fitToViewport;
    });
  }

  document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : event.target?.parentElement;
    document.querySelectorAll('[data-info-panel]:not([hidden])').forEach(function (panel) {
      if (target?.closest('[data-info-popover]') !== panel.closest('[data-info-popover]')) {
        panel.hidden = true;
        var trigger = panel.closest('[data-info-popover]')?.querySelector('[data-info-trigger]');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
      }
    });
  }, true);

  function refitOpenPanels(event) {
    document.querySelectorAll('[data-info-popover]').forEach(function (popover) {
      var panel = popover.querySelector('[data-info-panel]');
      if (!panel || panel.hidden || !popover.__uimFitPopover || (event.target instanceof Element && panel.contains(event.target))) return;
      var trigger = popover.querySelector('[data-info-trigger]');
      var rect = trigger.getBoundingClientRect();
      var row = trigger.closest('[data-kpi-row]');
      var rowRect = row && row.getBoundingClientRect();
      if (rect.right < 0 || rect.left > innerWidth || rect.bottom < 0 || rect.top > innerHeight || (rowRect && (rect.right < rowRect.left || rect.left > rowRect.right))) popover.__uimClosePopover(false);
      else popover.__uimFitPopover();
    });
  }
  window.addEventListener('resize', refitOpenPanels);
  document.addEventListener('scroll', refitOpenPanels, true);

  init(document);
  window.UIMInfoPopover = { init: init };
})();
