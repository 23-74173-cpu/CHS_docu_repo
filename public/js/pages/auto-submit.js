/* Filter auto-submit. Loaded via dynamic import() only on pages that
   render [data-auto-submit] controls. (Extracted from inline page scripts;
   no behavior change.) */
(function () {
  'use strict';
  document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.requestSubmit(); });
  });
})();
