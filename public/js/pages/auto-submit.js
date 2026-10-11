/* Filter auto-submit. Loaded via dynamic import() only on pages that
   render [data-auto-submit] controls. (Extracted from inline page scripts;
   no behavior change.) Re-initialized for swapped content through
   window.UIMAutoSubmit.init(scope) by ui.js / portal-nav.js. */
(function () {
  'use strict';
  function init(scope) {
    (scope || document).querySelectorAll('[data-auto-submit]').forEach(function (el) {
      if (el.dataset.autoSubmitReady) return;
      el.dataset.autoSubmitReady = '1';
      el.addEventListener('change', function () { el.form.requestSubmit(); });
    });
  }
  init(document);
  window.UIMAutoSubmit = { init: init };
})();
