/* Shared page, KPI and chart information with keyboard/focus management. */
(function () {
  'use strict';

  // Below 640px an open panel is the shared bottom sheet (mobile-bottom-sheets.css).
  var SHEET = window.matchMedia ? window.matchMedia('(max-width: 639px)') : { matches: false };
  var SHEET_CLASS = 'uim-info-sheet-open';
  var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

  function syncSheetLock() {
    document.documentElement.classList.toggle(SHEET_CLASS, !!document.querySelector('[data-info-panel].is-sheet:not([hidden])'));
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-info-popover]').forEach(function (popover) {
      if (popover.dataset.infoReady) return;
      var trigger = popover.querySelector('[data-info-trigger]');
      var panel = popover.querySelector('[data-info-panel]');
      if (!trigger || !panel) return;
      popover.dataset.infoReady = '1';

      var backdrop = null;
      function sheetChrome() {
        if (!backdrop) {
          backdrop = document.createElement('div');
          backdrop.className = 'ui-info-sheet-backdrop';
          backdrop.hidden = true;
          backdrop.addEventListener('click', function () { close(true); });
          popover.appendChild(backdrop);
        }
        if (panel.querySelector('[data-info-sheet-head]')) return;
        var head = document.createElement('div');
        head.className = 'ui-info-sheet-head';
        head.setAttribute('data-info-sheet-head', '');
        var grip = document.createElement('span');
        grip.className = 'ui-info-sheet-grip';
        grip.setAttribute('aria-hidden', 'true');
        var title = document.createElement('strong');
        title.className = 'ui-info-sheet-title';
        title.id = (panel.id || 'info') + '-sheet-title';
        title.textContent = trigger.getAttribute('aria-label') || 'Information';
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'ui-info-sheet-close';
        button.setAttribute('aria-label', 'Close');
        button.textContent = '×';
        button.addEventListener('click', function () { close(true); });
        head.append(grip, title, button);
        panel.prepend(head);
      }

      function close(restoreFocus) {
        if (window.UIMModal?.has?.(panel)) window.UIMModal.release(panel, { restoreFocus: false });
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        panel.style.left = '';
        panel.style.top = '';
        panel.classList.remove('is-sheet');
        panel.removeAttribute('role');
        panel.removeAttribute('aria-modal');
        panel.removeAttribute('aria-labelledby');
        if (backdrop) backdrop.hidden = true;
        syncSheetLock();
        if (restoreFocus) trigger.focus();
      }

      function open() {
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        syncMode();
        panel.focus();
        window.UIMScrollDiscovery?.init(panel);
      }

      function syncMode() {
        if (SHEET.matches) {
          sheetChrome();
          panel.style.left = '';
          panel.style.top = '';
          panel.classList.add('is-sheet');
          panel.setAttribute('role', 'dialog');
          panel.setAttribute('aria-modal', 'true');
          panel.setAttribute('aria-labelledby', panel.querySelector('.ui-info-sheet-title').id);
          backdrop.hidden = false;
          syncSheetLock();
          window.UIMModal?.adopt?.(panel, { trigger: trigger, onDismiss: function () { close(true); } });
        } else {
          if (panel.classList.contains('is-sheet')) {
            if (window.UIMModal?.has?.(panel)) window.UIMModal.release(panel, { restoreFocus: false });
            panel.classList.remove('is-sheet');
            panel.removeAttribute('role');
            panel.removeAttribute('aria-modal');
            panel.removeAttribute('aria-labelledby');
            if (backdrop) backdrop.hidden = true;
            syncSheetLock();
          }
          fitToViewport();
        }
      }

      function fitToViewport() {
        if (panel.classList.contains('is-sheet')) return;
        var anchor = trigger.getBoundingClientRect();
        var rect = panel.getBoundingClientRect();
        var width = document.documentElement.clientWidth;
        var left = Math.max(8, Math.min(anchor.right - rect.width, width - rect.width - 8));
        var top = anchor.bottom + 8;
        if (top + rect.height > window.innerHeight - 8) top = Math.max(8, anchor.top - rect.height - 8);
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
      }

      trigger.addEventListener('click', function () {
        var opening = panel.hidden;
        document.querySelectorAll('[data-info-panel]:not([hidden])').forEach(function (other) {
          var owner = other.closest('[data-info-popover]');
          if (owner && owner.__uimClosePopover) owner.__uimClosePopover(false);
          else other.hidden = true;
        });
        if (opening) open();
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
          return;
        }
        if (event.key !== 'Tab' || !panel.classList.contains('is-sheet')) return;
        var items = Array.prototype.filter.call(panel.querySelectorAll(FOCUSABLE), function (el) { return el.offsetParent !== null; });
        if (!items.length) { event.preventDefault(); return; }
        var first = items[0], last = items[items.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement === panel)) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      });
      popover.__uimClosePopover = function (restoreFocus) {
        if (window.UIMModal?.has?.(panel) && !window.UIMModal.isTop(panel)) return;
        close(restoreFocus);
      };
      popover.__uimInfoPanel = panel;
      popover.__uimDestroyInfo = function () { close(false); };
      popover.__uimFitPopover = fitToViewport;
      popover.__uimSyncInfoMode = syncMode;
    });
  }

  document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : event.target?.parentElement;
    document.querySelectorAll('[data-info-panel]:not([hidden])').forEach(function (panel) {
      var owner = panel.closest('[data-info-popover]');
      if (target?.closest('[data-info-popover]') !== owner) {
        if (window.UIMModal?.has?.(panel) && !window.UIMModal.isTop(panel)) return;
        if (owner && owner.__uimClosePopover) owner.__uimClosePopover(false);
        else panel.hidden = true;
      }
    });
  }, true);

  function refitOpenPanels(event) {
    document.querySelectorAll('[data-info-popover]').forEach(function (popover) {
      var panel = popover.querySelector('[data-info-panel]');
      if (!panel || panel.hidden) return;
      if (event.type === 'resize') popover.__uimSyncInfoMode?.();
      if (panel.classList.contains('is-sheet') || !popover.__uimFitPopover || (event.target instanceof Element && panel.contains(event.target))) return;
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
  window.UIMInfoPopover = {
    init: init,
    destroy: function (scope) {
      document.querySelectorAll('[data-info-popover]').forEach(function (popover) {
        var mounted = popover.closest('[data-topbar-mounted]');
        if (scope.contains(popover) || (scope.dataset?.topbarRootId && mounted?.dataset.topbarOwner === scope.dataset.topbarRootId)) popover.__uimDestroyInfo?.();
      });
    },
  };
})();
