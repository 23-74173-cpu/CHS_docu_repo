/* Keep page-header search and advanced filters in sync for list screens. */
(function () {
  'use strict';

  function init(scope) {
    (scope || document).querySelectorAll('[data-header-search]').forEach(function (form) {
      if (form.dataset.headerSearchReady) return;
      var target = form.dataset.syncTarget;
      var peer = target ? document.querySelector(target) : null;
      var input = form.querySelector('input[type="search"]');
      var peerInput = peer && peer.querySelector('input[name="q"]');
      if (!input || !peer || !peerInput) return;
      form.dataset.headerSearchReady = '1';
      if (!peerInput.value && input.value) peerInput.value = input.value;

      var supplemental = Array.prototype.filter.call(form.elements, function (control) {
        return control.name && control.type === 'hidden' && control.name !== 'q';
      });
      supplemental.forEach(function (control) {
        var existing = Array.prototype.some.call(peer.elements, function (peerControl) {
          return peerControl.name === control.name && peerControl.value === control.value;
        });
        if (!existing) peer.appendChild(control.cloneNode(true));
      });

      function syncValue() {
        peerInput.value = input.value;
      }

      input.addEventListener('input', syncValue);
      input.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        syncValue();
        if (typeof peer.requestSubmit === 'function') {
          var submitter = peer.querySelector('button[type="submit"]');
          if (submitter) peer.requestSubmit(submitter);
          else peer.requestSubmit();
        }
        else peer.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
      });
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        syncValue();
        if (typeof peer.requestSubmit === 'function') {
          var submitter = peer.querySelector('button[type="submit"]');
          if (submitter) peer.requestSubmit(submitter);
          else peer.requestSubmit();
        }
        else peer.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
      });

      // Keep the header term in step when filters/reset/back change the URL.
      document.addEventListener('uim:results-updated', function () {
        try {
          if (new URL(peer.action, window.location.href).pathname !== new URL(window.location.href).pathname) return;
        } catch (err) {
          return;
        }
        input.value = peerInput.value;
      });
    });
  }

  init(document);
  window.UIMHeaderSearch = { init: init };
})();
