/* Page-title information popovers with keyboard and focus management. */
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
        if (restoreFocus) trigger.focus();
      }

      function fitToViewport() {
        panel.style.left = '0px';
        var rect = panel.getBoundingClientRect();
        var shift = Math.min(0, window.innerWidth - 8 - rect.right);
        if (rect.left + shift < 8) shift += 8 - (rect.left + shift);
        panel.style.left = shift + 'px';
      }

      trigger.addEventListener('click', function (event) {
        event.stopPropagation();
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
    });
  }

  document.addEventListener('click', function (event) {
    document.querySelectorAll('[data-info-panel]:not([hidden])').forEach(function (panel) {
      if (event.target.closest('[data-info-popover]') !== panel.closest('[data-info-popover]')) {
        panel.hidden = true;
        var trigger = panel.closest('[data-info-popover]')?.querySelector('[data-info-trigger]');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
      }
    });
  });

  init(document);
  window.UIMInfoPopover = { init: init };
})();
