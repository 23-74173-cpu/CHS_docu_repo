/* Accessible show/hide controls for local profile password fields. */
(function () {
  'use strict';

  function init(scope) {
    (scope || document).querySelectorAll('[data-password-toggle]').forEach(function (button) {
      if (button.dataset.passwordToggleReady) return;
      var input = document.getElementById(button.getAttribute('data-password-target') || '');
      if (!input) return;
      button.dataset.passwordToggleReady = '1';

      var label = button.getAttribute('data-password-label') || 'password';
      button.addEventListener('click', function () {
        var showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        button.setAttribute('aria-pressed', showing ? 'false' : 'true');
        button.setAttribute('aria-label', (showing ? 'Show ' : 'Hide ') + label);
        button.textContent = showing ? 'Show' : 'Hide';
      });
    });
  }

  init(document);
  window.UIMProfilePassword = { init: init };
})();
