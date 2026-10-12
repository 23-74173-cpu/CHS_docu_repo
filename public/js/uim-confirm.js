/*
 * UIM shared modal + declarative confirmation.
 * ---------------------------------------------------------------------------
 * QUICK START (no JS needed in your view):
 *
 *   1. Any dialog:  <x-modal id="memberModal" title="New member">…</x-modal>
 *      Open it:     <button type="button" data-open-modal="memberModal">…</button>
 *      Close it:    any element with [data-close-modal] inside closes the dialog.
 *      Or in JS:    window.UIMModal.open('memberModal') / .close('memberModal')
 *                   window.UIMModal.open('memberModal', { focus: '#name' })
 *
 *   2. Confirmation for a state-changing <form> (submit is held until the
 *      user confirms in the shared <x-confirm-modal>):
 *
 *      <form method="POST" action="…"
 *        data-confirm
 *        data-confirm-title="Delete member?"
 *        data-confirm-message="This removes Dana's account. This cannot be undone."
 *        data-confirm-action="Delete member"
 *        data-confirm-variant="danger">
 *
 *      Attributes (all optional except data-confirm):
 *        data-confirm            present = ask first; value may hold the message
 *                                shorthand, e.g. data-confirm="Delete this?"
 *        data-confirm-title      dialog heading (default "Are you sure?")
 *        data-confirm-message    body text (default "This action cannot be undone.")
 *        data-confirm-action     confirm button label (default "Confirm")
 *        data-confirm-variant     "danger" (red button) or "default" (pine button)
 *
 *   3. Confirmation for a non-form control (link or button):
 *        <a href="/…" data-confirm data-confirm-title="…" …>…</a>
 *        <button type="button" data-confirm data-confirm-form="formId" …>…</button>
 *      Links navigate and referenced forms submit only after confirmation.
 *
 * RULES:
 * - Login / Google sign-in forms and read-only navigation MUST NOT use
 *   data-confirm (they are excluded by convention — just don't add it).
 * - Every destructive or state-changing action SHOULD use data-confirm
 *   with specific wording, never generic "Are you sure?" copy left as-is.
 * - No native confirm()/alert() anywhere; this module replaces them.
 *
 * ACCESSIBILITY: focus trap, Esc/backdrop close, focus restore, scroll lock,
 * role="dialog" + aria-modal in markup, prefers-reduced-motion respected.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var lastTrigger = null;   // element that opened the current dialog (focus restore)
  var pending = null;       // { type: 'form'|'link', form, submitter } awaiting confirmation
  var TRANSITION_MS = 180;

  function modalEl(id) {
    return document.getElementById(id);
  }

  function focusables(panel) {
    return Array.prototype.slice.call(
      panel.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )
    ).filter(function (el) {
      return el.offsetParent !== null;
    });
  }

  function openModal(id, options) {
    var root = typeof id === 'string' ? modalEl(id) : id;
    if (!root || !root.classList.contains('uim-modal')) return;
    lastTrigger = document.activeElement;
    root.hidden = false;
    // Force reflow so the enter transition runs.
    void root.offsetWidth;
    root.classList.add('is-open');
    document.body.classList.add('uim-locked');
    var target = null;
    if (options && options.focus) {
      target = root.querySelector(options.focus);
    }
    if (!target) {
      var list = focusables(root);
      target = list[0] || null;
    }
    if (target) window.setTimeout(function () { target.focus(); }, reduceMotion ? 0 : 30);
    root.dispatchEvent(new CustomEvent('uim:modal-open', { bubbles: true }));
  }

  function closeModal(id) {
    var root = typeof id === 'string' ? modalEl(id) : id;
    if (!root || !root.classList.contains('uim-modal')) return;
    // If the confirm dialog is cancelled, the pending action dies with it.
    if (root.id === 'uimConfirmModal') pending = null;
    root.classList.remove('is-open');
    var hide = function () {
      root.hidden = true;
      if (!document.querySelector('.uim-modal.is-open')) {
        document.body.classList.remove('uim-locked');
      }
      if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus();
      lastTrigger = null;
    };
    if (reduceMotion) hide();
    else window.setTimeout(hide, TRANSITION_MS);
    root.dispatchEvent(new CustomEvent('uim:modal-close', { bubbles: true }));
  }

  window.UIMModal = { open: openModal, close: closeModal };

  /* ---- confirm dialog wiring ---------------------------------------- */

  var confirmRoot, confirmTitle, confirmMessage, confirmGo;

  function textsFrom(el) {
    var ds = el.dataset;
    return {
      title: ds.confirmTitle || 'Are you sure?',
      message: ds.confirmMessage || ds.confirm || 'This action cannot be undone.',
      action: ds.confirmAction || 'Confirm',
      variant: ds.confirmVariant === 'danger' ? 'danger' : 'default',
    };
  }

  function askConfirmation(trigger, texts, onConfirm) {
    confirmTitle.textContent = texts.title;
    confirmMessage.textContent = texts.message;
    confirmGo.textContent = texts.action;
    confirmGo.disabled = false;
    confirmGo.removeAttribute('aria-busy');
    confirmGo.classList.remove('btn-primary', 'btn-danger', 'is-loading');
    confirmGo.classList.add(texts.variant === 'danger' ? 'btn-danger-solid' : 'btn-primary');
    pending = { run: onConfirm, label: texts.action };
    openModal(confirmRoot);
  }

  function runPending() {
    if (!pending) return;
    var job = pending;
    pending = null;
    // Loading state + double-submit guard.
    confirmGo.disabled = true;
    confirmGo.setAttribute('aria-busy', 'true');
    confirmGo.classList.add('is-loading');
    confirmGo.textContent = 'Working…';
    try {
      job.run();
    } finally {
      // Normal posts navigate away; for AJAX flows the caller re-enables
      // the button itself. Restore the label in case we stay on the page.
      window.setTimeout(function () {
        confirmGo.disabled = false;
        confirmGo.removeAttribute('aria-busy');
        confirmGo.classList.remove('is-loading');
        confirmGo.textContent = job.label;
        closeModal(confirmRoot);
      }, reduceMotion ? 0 : 250);
    }
  }

  // Forms: hold submit until confirmed.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.hasAttribute || !form.hasAttribute('data-confirm')) return;
    if (form.dataset.confirmed === '1') {
      delete form.dataset.confirmed; // one-shot pass, re-arm for next time
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    askConfirmation(form, textsFrom(form), function () {
      form.dataset.confirmed = '1';
      if (e.submitter && typeof form.requestSubmit === 'function') {
        form.requestSubmit(e.submitter);
      } else if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.submit();
      }
    });
  }, true);

  // Non-form controls: links navigate / referenced forms submit after confirm.
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open-modal]');
    if (opener) {
      e.preventDefault();
      openModal(opener.getAttribute('data-open-modal'));
      return;
    }
    var closer = e.target.closest('[data-close-modal]');
    if (closer) {
      var host = closer.closest('.uim-modal');
      if (host) {
        e.preventDefault();
        closeModal(host);
      }
      return;
    }
    var el = e.target.closest('[data-confirm]');
    if (!el || (el.tagName === 'FORM')) return; // forms handled above
    e.preventDefault();
    e.stopPropagation();
    askConfirmation(el, textsFrom(el), function () {
      var formId = el.getAttribute('data-confirm-form');
      if (formId) {
        var f = document.getElementById(formId);
        if (f) {
          f.dataset.confirmed = '1';
          if (typeof f.requestSubmit === 'function') f.requestSubmit();
          else f.submit();
        }
        return;
      }
      var href = el.getAttribute('href');
      if (href) window.location.href = href;
    });
  });

  // Toasts: auto-dismiss after 6s + manual close (x-toast component).
  document.addEventListener('DOMContentLoaded', function () {
    confirmRoot = modalEl('uimConfirmModal');
    if (!confirmRoot) return;
    confirmTitle = document.getElementById('uimConfirmTitle');
    confirmMessage = document.getElementById('uimConfirmMessage');
    confirmGo = document.getElementById('uimConfirmGo');
    confirmGo.addEventListener('click', runPending);

    // Auto-open helper: ?modal=<id> (used by GET create/edit redirects).
    try {
      var want = new URLSearchParams(window.location.search).get('modal');
      if (want && modalEl(want)) openModal(want);
    } catch (err) { /* ignore */ }

    var requestModal = document.querySelector('[data-open-request-modal]');
    if (requestModal) {
      var requestModalId = requestModal.getAttribute('data-open-request-modal');
      if (requestModalId && modalEl(requestModalId)) openModal(requestModalId);
    }

    // Toasts: auto-dismiss after 6s; manual close buttons.
    Array.prototype.forEach.call(document.querySelectorAll('[data-toast]'), function (toast) {
      var gone = false;
      var dismiss = function () {
        if (gone) return;
        gone = true;
        toast.remove();
      };
      window.setTimeout(dismiss, 6000);
      var x = toast.querySelector('[data-toast-close]');
      if (x) x.addEventListener('click', dismiss);
    });
  });

  // Keyboard: Esc closes the top dialog; Tab is trapped inside it.
  document.addEventListener('keydown', function (e) {
    var open = Array.prototype.slice.call(document.querySelectorAll('.uim-modal.is-open'));
    if (!open.length) return;
    var top = open[open.length - 1];
    if (e.key === 'Escape') {
      e.preventDefault();
      closeModal(top);
      return;
    }
    if (e.key !== 'Tab') return;
    var list = focusables(top);
    if (!list.length) {
      e.preventDefault();
      return;
    }
    var first = list[0];
    var last = list[list.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  });
})();
