/* Static-preview behavior for the Vercel landing export.
 * Backend-dependent actions (sign-in, request forms, contact messaging)
 * are disabled and clearly marked as preview-only. Capture-phase listeners
 * run before the page's own bubble handlers, so no fake success is ever
 * shown. Browsing, search, carousel, and the contact dialog itself keep
 * working as pure frontend interactions. */
(function () {
  'use strict';

  function toast(message) {
    var existing = document.querySelector('[data-preview-toast]');
    if (existing) existing.remove();
    var note = document.createElement('div');
    note.setAttribute('data-preview-toast', '');
    note.setAttribute('role', 'status');
    note.textContent = message;
    document.body.appendChild(note);
    window.setTimeout(function () {
      if (note.isConnected) note.remove();
    }, 4200);
  }

  // Sign-in links and authenticated request buttons: intercept in the
  // capture phase so the page handlers never navigate away.
  document.addEventListener(
    'click',
    function (event) {
      var target = event.target.closest
        ? event.target.closest('a[href*="/login"], [data-open-request]')
        : null;
      if (!target) return;
      event.preventDefault();
      event.stopPropagation();
      toast('Static preview — sign-in and requests need the live backend.');
    },
    true
  );

  // Contact + request forms: never submit anywhere. The contact dialog
  // still opens; only sending is disabled, with an honest inline message.
  document.addEventListener(
    'submit',
    function (event) {
      var form = event.target;
      if (!form || (form.id !== 'contactForm' && form.id !== 'requestForm')) return;
      event.preventDefault();
      event.stopPropagation();
      if (form.id === 'contactForm') {
        var error = document.getElementById('contactError');
        if (error) {
          error.textContent = 'Static preview: messages can’t be sent from here.';
          error.hidden = false;
          return;
        }
      }
      toast('Static preview — submitting is disabled here.');
    },
    true
  );

  // Preview banner dismissal.
  document.addEventListener('click', function (event) {
    if (event.target && event.target.id === 'previewBannerDismiss') {
      var banner = document.getElementById('previewBanner');
      if (banner) banner.remove();
    }
  });
})();
