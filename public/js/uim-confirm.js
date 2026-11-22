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

  var motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
  var reduceMotion = motionPreference.matches;
  if (motionPreference.addEventListener) motionPreference.addEventListener('change', function (event) { reduceMotion = event.matches; });
  var pending = null;       // action awaiting confirmation
  var confirmAsyncPending = false;
  var nativePending = null;
  var modalStack = [];
  var inertedElements = [];
  var compensatedElements = [];
  var pageLockActive = false;
  var TRANSITION_MS = 180;
  var dirtyModals = new WeakSet();
  var lastFocusedByModal = new WeakMap();

  function prepareSheet(root) {
    // Navigation drawers keep their existing owners and geometry.
    if (root.id === 'workspaceNavModal' || root.id === 'folderLocations') return;
    var panel = root.querySelector('.uim-modal-panel');
    if (!panel) return;
    root.setAttribute('data-mobile-sheet', '');
    var grabber = panel.querySelector('[data-uim-sheet-grabber]');
    if (!grabber) {
      grabber = document.createElement('button');
      grabber.type = 'button';
      grabber.className = 'uim-sheet-grabber';
      grabber.setAttribute('data-uim-sheet-grabber', '');
      grabber.setAttribute('aria-label', 'Close dialog');
      grabber.setAttribute('aria-controls', root.id);
      panel.insertBefore(grabber, panel.firstChild);
      bindSheetGrabber(root, panel, grabber);
    }
    sizeSheet(root);
  }

  function bindSheetGrabber(root, panel, grabber) {
    var drag = null;
    var suppressClick = false;

    function resetPanel() {
      panel.style.removeProperty('transition');
      panel.style.transform = 'translateY(0px)';
      window.requestAnimationFrame(function () { panel.style.removeProperty('transform'); });
    }

    grabber.addEventListener('pointerdown', function (event) {
      if (!event.isPrimary || event.button !== 0) return;
      drag = { id:event.pointerId, x:event.clientX, y:event.clientY, at:performance.now(), moved:false };
      panel.style.transition = 'none';
      try { grabber.setPointerCapture(event.pointerId); } catch (err) { /* capture may be unavailable */ }
      event.preventDefault();
    });

    grabber.addEventListener('pointermove', function (event) {
      if (!drag || drag.id !== event.pointerId) return;
      var dx = event.clientX - drag.x;
      var dy = event.clientY - drag.y;
      if (Math.abs(dx) > 6 || Math.abs(dy) > 6) drag.moved = true;
      if (Math.abs(dx) > Math.abs(dy)) return;
      panel.style.transform = 'translateY(' + Math.max(0, dy) + 'px)';
    });

    function finish(event, cancelled) {
      if (!drag || drag.id !== event.pointerId) return;
      var distance = event.clientY - drag.y;
      var elapsed = Math.max(1, performance.now() - drag.at);
      var dismiss = !cancelled && distance > 0 && (distance >= 96 || (distance >= 36 && distance / elapsed >= 0.65));
      suppressClick = drag.moved;
      drag = null;
      if (dismiss) {
        panel.style.removeProperty('transition');
        panel.style.removeProperty('transform');
        requestModalClose(root, grabber);
      } else {
        resetPanel();
      }
      if (suppressClick) window.setTimeout(function () { suppressClick = false; }, 0);
    }

    grabber.addEventListener('pointerup', function (event) { finish(event, false); });
    grabber.addEventListener('pointercancel', function (event) { finish(event, true); });
    grabber.addEventListener('click', function (event) {
      if (suppressClick) {
        event.preventDefault();
        event.stopImmediatePropagation();
        suppressClick = false;
        return;
      }
      event.preventDefault();
      requestModalClose(root, grabber);
    });
  }

  function sizeSheet(root) {
    if (!root.hasAttribute('data-mobile-sheet')) return;
    var viewport = window.visualViewport;
    var viewportHeight = Math.max(1, viewport ? viewport.height : window.innerHeight);
    var height = Math.max(1, Math.min(window.innerHeight * 0.9, viewportHeight));
    var viewportTop = Math.max(0, viewport ? viewport.offsetTop : 0);
    var top = viewportTop + viewportHeight - height;
    root.style.setProperty('--uim-sheet-height', height + 'px');
    root.style.setProperty('--uim-sheet-top', top + 'px');
  }

  function sizeOpenSheets() {
    modalStack.forEach(function (entry) { sizeSheet(entry.root); });
  }

  window.addEventListener('resize', sizeOpenSheets);
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', sizeOpenSheets);
    window.visualViewport.addEventListener('scroll', sizeOpenSheets);
  }

  function markModalDirty(event) {
    var control = event.target;
    var form = control && control.form;
    var root = form && form.closest('.uim-modal[data-mobile-sheet]');
    if (!root || root.hidden || form.method.toLowerCase() === 'get') return;
    // Track only the fact of an edit. Never snapshot passwords, files or values.
    if (control.type !== 'hidden' && control.type !== 'submit' && control.type !== 'button') dirtyModals.add(root);
  }

  document.addEventListener('input', markModalDirty);
  document.addEventListener('change', markModalDirty);
  document.addEventListener('focusin', function (event) {
    var root = event.target.closest && event.target.closest('.uim-modal[data-mobile-sheet]');
    if (root && !root.hidden) lastFocusedByModal.set(root, event.target);
  });
  document.addEventListener('uim:dirty', function (event) {
    var root = event.target.closest && event.target.closest('.uim-modal[data-mobile-sheet]');
    if (root && !root.hidden) dirtyModals.add(root);
  });
  // A page module that itself clears a dialog's only editable form (for example when it swaps
  // the dialog to another record) leaves no unsaved edit behind; new typing marks it again.
  document.addEventListener('uim:clean', function (event) {
    var root = event.target.closest && event.target.closest('.uim-modal[data-mobile-sheet]');
    if (root) dirtyModals.delete(root);
  });

  function modalDismissalTrigger(root, trigger) {
    if (trigger && root.contains(trigger) && trigger !== root && !trigger.closest('.uim-modal-backdrop')) return trigger;
    var active = document.activeElement;
    if (active && root.contains(active) && !active.closest('.uim-modal-backdrop')) return active;
    var lastFocused = lastFocusedByModal.get(root);
    if (lastFocused && root.contains(lastFocused)) return lastFocused;
    return focusables(root)[0] || null;
  }

  function requestModalClose(root, trigger) {
    if (!root || root.id === 'uimConfirmModal' || !root.hasAttribute('data-mobile-sheet')
      || (!dirtyModals.has(root) && !root.querySelector('form[data-track-dirty][data-dirty]'))) {
      closeModal(root);
      return;
    }
    // If confirmation is unavailable, leave the edited form open rather than lose it.
    var owner = modalStack.find(function (entry) { return entry.root === root; });
    openCustom(modalDismissalTrigger(root, trigger), {
      title: 'Close without saving?',
      message: 'You have unsaved changes. Close this form without saving them?',
      action: 'Close without saving', cancel: 'Keep editing', risk: 'high', variant: 'warning',
    }, function () {
      // Cancel returns inside the form; confirmed dismissal returns to its opener.
      var confirmation = modalStack.find(function (entry) { return entry.root === confirmRoot; });
      if (confirmation && owner) confirmation.trigger = owner.trigger;
      dirtyModals.delete(root);
      closeModal(root);
    });
  }

  function modalEl(id) {
    return document.getElementById(id);
  }

  function focusables(panel) {
    return Array.prototype.slice.call(
      panel.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), summary, [tabindex]:not([tabindex="-1"])'
      )
    ).filter(function (el) {
      return el.tabIndex >= 0 && !el.matches(':disabled') && el.offsetParent !== null
        && (!el.checkVisibility || el.checkVisibility());
    });
  }

  function restoreBackground() {
    inertedElements.forEach(function (entry) {
      entry.element.inert = entry.inert;
    });
    inertedElements = [];
  }

  function focusBackground(root) {
    restoreBackground();

    var protectedElement = root;
    var targets = [];

    // Keep every ancestor between the modal and body interactive so a modal
    // nested inside the app shell is not made inert with its own container.
    while (protectedElement && protectedElement !== document.body) {
      var parent = protectedElement.parentElement;
      if (!parent) break;

      Array.prototype.slice.call(parent.children).forEach(function (element) {
        if (element === protectedElement || element.classList.contains('notify-root') || targets.indexOf(element) !== -1) return;
        targets.push(element);
      });

      protectedElement = parent;
    }

    inertedElements = targets.map(function (element) {
      return { element: element, inert: element.inert };
    });
    inertedElements.forEach(function (entry) {
      entry.element.inert = true;
    });
  }

  function lockPage() {
    if (pageLockActive) return;
    pageLockActive = true;
    var html = document.documentElement;
    var body = document.body;
    var measured = Math.max(0, window.innerWidth - html.clientWidth);

    html.classList.add('uim-modal-open');
    body.classList.add('uim-locked');
    var stableGutter = window.getComputedStyle(html).scrollbarGutter.indexOf('stable') !== -1;

    // The open-state gutter must not reserve an uncovered viewport strip.
    // Compensate only the inline space actually released by the scroll lock.
    var afterLock = Math.max(0, window.innerWidth - html.clientWidth);
    var compensation = stableGutter ? 0 : Math.max(0, measured - afterLock);
    body.style.setProperty('--uim-scrollbar-width', compensation + 'px');
    if (compensation > 0) {
      compensatePadding(body, compensation);
      Array.prototype.slice.call(document.querySelectorAll('header, .topbar-main, [data-uim-fixed], [data-uim-sticky]'))
        .filter(function (element) {
          var position = window.getComputedStyle(element).position;
          return position === 'fixed' || position === 'sticky';
        })
        .forEach(function (element) {
          compensatePadding(element, compensation);
        });
    }
  }

  function compensatePadding(element, amount) {
    var current = parseFloat(window.getComputedStyle(element).paddingRight) || 0;
    compensatedElements.push({ element: element, inline: element.style.paddingRight });
    element.style.paddingRight = (current + amount) + 'px';
  }

  function unlockPage() {
    if (!pageLockActive) return;
    pageLockActive = false;
    document.documentElement.classList.remove('uim-modal-open');
    document.body.classList.remove('uim-locked');
    document.body.style.removeProperty('--uim-scrollbar-width');
    compensatedElements.forEach(function (entry) {
      entry.element.style.paddingRight = entry.inline;
    });
    compensatedElements = [];
  }

  function openModal(id, options) {
    var root = typeof id === 'string' ? modalEl(id) : id;
    if (!root || !root.classList.contains('uim-modal')) return;
    var trigger = options && options.trigger ? options.trigger : document.activeElement;
    var existing = modalStack.find(function (entry) { return entry.root === root; });
    if (existing) existing.trigger = trigger;
    else modalStack.push({ root: root, trigger: trigger });
    if (root._uimCloseTimer) {
      window.clearTimeout(root._uimCloseTimer);
      root._uimCloseTimer = null;
    }
    root._uimFinishClose = null;
    prepareSheet(root);
    root.hidden = false;
    root.setAttribute('aria-hidden', 'false');
    focusBackground(root);
    lockPage();
    // Force reflow so the enter transition runs.
    void root.offsetWidth;
    root.classList.add('is-open');
    var target = null;
    var hasExplicitFocus = false;
    if (options && options.focus) {
      target = root.querySelector(options.focus);
      hasExplicitFocus = !!target;
      if (target) {
        window.setTimeout(function () {
          target.focus();
        }, reduceMotion ? 0 : 30);
      }
    } else {
      var list = focusables(root);
      target = list[0] || null;
    }
    if (target && !hasExplicitFocus) {
      window.setTimeout(function () {
        var top = modalStack[modalStack.length - 1];
        if (!top || top.root !== root) return;
        if (root.contains(document.activeElement)) return;
        target.focus();
      }, reduceMotion ? 0 : 30);
    }
    root.dispatchEvent(new CustomEvent('uim:modal-open', { bubbles: true }));
  }

  function closeModal(id, options) {
    var root = typeof id === 'string' ? modalEl(id) : id;
    if (!root || !root.classList.contains('uim-modal')) return;
    if (root.id === 'uimConfirmModal' && confirmAsyncPending) return;
    if (options && options.immediate && root._uimFinishClose) {
      window.clearTimeout(root._uimCloseTimer);
      root._uimCloseTimer = null;
      root._uimFinishClose();
      return;
    }
    var stackIndex = modalStack.findIndex(function (entry) { return entry.root === root; });
    if (stackIndex === -1) return;
    var entry = modalStack[stackIndex];
    modalStack.splice(stackIndex, 1);
    // A dialog opened via ?modal=<id> leaves that query in the address bar
    // after close, so a refresh would resurrect it. Strip the modal state
    // (and its companion edit id) without touching other query keys
    // (search, filters, pagination) and without adding history entries.
    // Only the matching dialog strips: stacked dialogs (e.g. the confirm
    // prompt) never equal the ?modal= id. Validation-error redirects still
    // reopen the modal because that full-page load carries a fresh query.
    try {
      if (root.id && new URLSearchParams(window.location.search).get('modal') === root.id) {
        var url = new URL(window.location.href);
        url.searchParams.delete('modal');
        url.searchParams.delete('edit');
        window.history.replaceState(null, '', url.toString());
      }
    } catch (err) { /* ignore */ }
    // If the confirm dialog is cancelled, the pending action dies with it.
    if (root.id === 'uimConfirmModal') pending = null;
    root.classList.remove('is-open');
    root.setAttribute('aria-hidden', 'true');
    var hide = function () {
      root._uimFinishClose = null;
      root.hidden = true;
      dirtyModals.delete(root);
      restoreBackground();
      var next = modalStack[modalStack.length - 1];
      if (next) {
        focusBackground(next.root);
      } else {
        unlockPage();
      }
      if (entry.trigger && document.contains(entry.trigger) && (!next || next.root.contains(entry.trigger))) {
        entry.trigger.focus();
        // Pointer dismissal may have closed the menu that contained the opener.
        // Return to its visible controller rather than leaving focus on body.
        var hiddenOwner = entry.trigger.closest('[hidden]');
        if (document.activeElement !== entry.trigger && hiddenOwner && hiddenOwner.id) {
          var controller = Array.from(document.querySelectorAll('[aria-controls]')).find(function (element) {
            return element.getAttribute('aria-controls').split(/\s+/).includes(hiddenOwner.id)
              && element.getClientRects().length && !element.matches(':disabled')
              && (!next || next.root.contains(element));
          });
          if (controller) controller.focus();
        }
        // Owners hidden only while a dialog is open (the quick-actions dial) reappear from a
        // MutationObserver after this close; retry once then, unless focus has moved on.
        var opener = entry.trigger;
        if (document.activeElement !== opener && hiddenOwner) {
          window.setTimeout(function () {
            var active = document.activeElement;
            if ((!active || active === document.body) && opener.isConnected && opener.getClientRects().length) opener.focus();
          }, 0);
        }
      }
    };
    root._uimFinishClose = hide;
    if (reduceMotion || !root.isConnected || (options && options.immediate)) hide();
    else root._uimCloseTimer = window.setTimeout(function () {
      root._uimCloseTimer = null;
      hide();
    }, TRANSITION_MS);
    root.dispatchEvent(new CustomEvent('uim:modal-close', { bubbles: true }));
  }

  // Externally styled sheets share this stack's inert snapshots and page lock.
  // Their owners keep geometry, visibility, semantics and dismissal state.
  function adoptOverlay(root, options) {
    if (!root || modalStack.some(function (entry) { return entry.root === root; })) return;
    var entry = { root: root, trigger: options.trigger || document.activeElement, external: true, dismiss: options.onDismiss };
    var childIndex = modalStack.findIndex(function (item) { return root.contains(item.root) || (item.trigger && root.contains(item.trigger)); });
    if (childIndex === -1) modalStack.push(entry);
    else modalStack.splice(childIndex, 0, entry);
    focusBackground(modalStack[modalStack.length - 1].root);
    lockPage();
  }

  function releaseOverlay(root, options) {
    var index = modalStack.findIndex(function (entry) { return entry.root === root && entry.external; });
    if (index === -1) return;
    var wasTop = index === modalStack.length - 1;
    var entry = modalStack[index];
    modalStack.splice(index, 1);
    restoreBackground();
    var next = modalStack[modalStack.length - 1];
    if (next) focusBackground(next.root);
    else unlockPage();
    if (wasTop && (!options || options.restoreFocus !== false)) {
      if (entry.trigger && entry.trigger.isConnected && (!next || next.root.contains(entry.trigger))) entry.trigger.focus();
      else if (next) (focusables(next.root)[0] || next.root).focus();
    }
  }

  window.UIMModal = {
    open: openModal, close: closeModal, adopt: adoptOverlay, release: releaseOverlay,
    has: function (root) { return modalStack.some(function (entry) { return entry.root === root; }); },
    isTop: function (root) { return !!modalStack.length && modalStack[modalStack.length - 1].root === root; },
  };

  /* Item modals (ids ending in -<number>: committee, document, guest and access
     request details, document details) post ordinary forms that redirect back.
     Remember the modal and its active tab for that one round trip so a save does
     not drop the user out of the record. Create/rename/move dialogs never reopen,
     XHR/async submits (defaultPrevented) are ignored, and the entry is single-use,
     same-path and short-lived. */
  var REOPEN_KEY = 'uim:reopen-modal';
  var ITEM_MODAL = /-\d+$/;
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (event.defaultPrevented || !form || (form.getAttribute('method') || '').toLowerCase() !== 'post' || form.target) return;
    var submitter = event.submitter || null;
    var root = (submitter && submitter.closest('.uim-modal[id]')) || form.closest('.uim-modal[id]');
    if (!root || root.id === 'uimConfirmModal' || !ITEM_MODAL.test(root.id) || root.hidden) return;
    var tab = root.querySelector('[data-doc-tab][aria-selected="true"]');
    var entry = { id: root.id, path: window.location.pathname, tab: tab ? tab.getAttribute('data-doc-tab') : null, at: Date.now() };
    try { window.sessionStorage.setItem(REOPEN_KEY, JSON.stringify(entry)); } catch (err) { return; }
    // A later listener may still cancel this submit (async or XHR handling).
    window.setTimeout(function () {
      if (event.defaultPrevented) { try { window.sessionStorage.removeItem(REOPEN_KEY); } catch (err) { /* ignore */ } }
    }, 0);
  });
  function reopenAfterRoundTrip() {
    var entry = null;
    try {
      entry = JSON.parse(window.sessionStorage.getItem(REOPEN_KEY) || 'null');
      window.sessionStorage.removeItem(REOPEN_KEY);
    } catch (err) { return; }
    if (!entry || entry.path !== window.location.pathname || Date.now() - entry.at > 120000) return;
    var root = modalEl(entry.id);
    if (!root || modalStack.length) return;
    openModal(entry.id);
    if (entry.tab) {
      var tab = root.querySelector('[data-doc-tab="' + entry.tab.replace(/["\\]/g, '') + '"]');
      if (tab && tab.getAttribute('aria-selected') !== 'true') tab.click();
    }
  }

  // Async filtering can replace a region containing a dialog. Release its
  // focus/inert/scroll ownership even when the old backdrop is detached.
  document.addEventListener('uim:results-updated', function () {
    modalStack.slice().reverse().forEach(function (entry) {
      if (!entry.root.isConnected || (entry.trigger && !entry.trigger.isConnected)) {
        if (entry.external) {
          releaseOverlay(entry.root, { restoreFocus: false });
          entry.dismiss();
        } else closeModal(entry.root);
      }
    });
  });

  /* ---- confirm dialog wiring ---------------------------------------- */

  var confirmRoot, confirmTitle, confirmMessage, confirmGo, confirmGoLabel, confirmGoArrow;
  var confirmCancel, confirmContext, confirmEyebrow, confirmIcons;

  function textsFrom(el) {
    var ds = el.dataset;
    var words = (ds.confirmTitle || '') + ' ' + (ds.confirmAction || '');
    var icon = /sign out|log out/i.test(words) ? 'logout'
      : /restore/i.test(words) ? 'restore'
      : /archive/i.test(words) ? 'archive'
      : /delete|remove/i.test(words) ? 'delete'
      : /revoke|cancel/i.test(words) ? 'warning' : null;
    return {
      title: ds.confirmTitle || 'Are you sure?',
      message: ds.confirmMessage || ds.confirm || 'This action cannot be undone.',
      action: ds.confirmAction || 'Confirm',
      variant: ds.confirmVariant === 'danger' || ds.confirmVariant === 'warning' ? ds.confirmVariant : 'default',
      icon: icon,
      risk: ds.confirmRisk,
      pendingLabel: ds.confirmPending,
    };
  }

  // Presentation snapshots only. Authority, deltas and proof remain server-owned.
  function formReview(form, submitter) {
    var owner = form.closest('[data-confirm-review]') || form;
    var kind = form.dataset.confirmReview || owner.dataset.confirmReview;
    var state = textsFrom(form);
    var record = form.dataset.confirmRecord || owner.dataset.confirmRecord || '';
    // _uim_form_context is form-errors.js's recovery note, appended by its own submit listener
    // after this review opens; it repeats field names and hidden values reviewed here.
    var fields = Array.from(form.elements).filter(function (field) {
      return field.name && !field.disabled && field.name !== '_uim_form_context'
        && !/password|token|secret|proof|credential/i.test(field.name)
        && !['submit', 'button', 'reset'].includes(field.type);
    });
    function value(name) {
      if (submitter && submitter.name === name) return submitter.value;
      var field = fields.find(function (item) { return item.name === name; });
      return field ? (field.type === 'checkbox' ? (field.checked ? field.value : '') : field.value) : '';
    }
    function selection(name) {
      if (submitter && submitter.name === name) return [submitter.textContent.trim() || submitter.value];
      return fields.filter(function (field) { return field.name === name; }).flatMap(function (field) {
        if (field.tagName === 'SELECT') return Array.from(field.selectedOptions).filter(function (option) { return option.value !== ''; }).map(function (option) { return option.textContent.trim(); });
        if (field.type === 'checkbox' && !field.checked) return [];
        return [(field.labels && field.labels[0] ? field.labels[0].textContent.trim() : field.value)];
      });
    }
    var lines = [];
    state.requiresConfirm = true;
    state.risk = form.dataset.confirmRisk;
    if (kind === 'scope') {
      var roles = ['admin_role', 'admin_position'].map(function (name) { return form.querySelector('[name="' + name + '"]'); });
      var original = roles.map(function (field) { return Array.from(field.options).find(function (option) { return option.defaultSelected; }) || field.options[0]; });
      var same = value('admin_role') === original[0].value && (value('admin_role') !== 'executive' || value('admin_position') === original[1].value);
      state.title = same ? 'Revoke this account’s session?' : 'Change administrator scope?';
      state.action = same ? 'Save and revoke session' : 'Save scope';
      state.message = same ? 'Scope is unchanged. Saving still revokes ' + record + '’s current session.' : 'Set ' + record + '’s scope from ' + original.map(function (option) { return option.textContent.trim(); }).join(' / ') + ' to ' + selection('admin_role').concat(value('admin_role') === 'executive' ? selection('admin_position') : []).join(' / ') + '. This account’s current session will be revoked and it must sign in again.';
      state.risk = 'high';
      state.variant = 'warning';
    } else if (kind === 'grant') {
      var revoke = value('action') === 'revoke';
      state.title = revoke ? 'Revoke document access?' : 'Change access expiry?';
      state.action = revoke ? 'Revoke access' : 'Update expiry';
      state.variant = revoke ? 'danger' : 'warning';
      state.message = revoke ? 'Revoke this request-sourced grant. The file, history and any independently authorized access remain unchanged.' : 'Extend this grant by ' + value('days') + ' days from server processing time (UTC). The exact expiry is shown after saving; other access rules do not change.';
    } else if (kind === 'decision') {
      var decline = ['declined', 'rejected', 'reject'].includes(value('status') || value('action'));
      var override = Boolean(form.querySelector('[name="confirmed"], [name="override"]'));
      state.title = override ? 'Record emergency override?' : (decline ? 'Decline committee request?' : 'Approve committee request?');
      state.action = override ? 'Record override' : (decline ? 'Decline request' : 'Approve request');
      state.variant = decline || override ? 'danger' : 'default';
      state.message = override ? 'Record the selected exceptional decision outside the normal sequence. Your required reason and exceptional confirmation remain part of this operation.' : (decline ? 'Record this request as declined and notify the requester with your note. This does not mark the work completed.' : 'Record approval and notify the requester. Work remains open until separately marked completed.');
    } else if (kind === 'authorities') {
      state.title = 'Change workflow authorities?'; state.action = 'Save authorities'; state.variant = 'warning';
      state.message = 'Change the configured review and approval authority sets. Eligibility is checked again; this does not automatically reassign every pending request.';
      ['reviewer_ids[]', 'approver_ids[]'].forEach(function (name) {
        var select = form.elements.namedItem(name);
        var options = Array.from(select.options);
        var added = options.filter(function (option) { return option.selected && !option.defaultSelected; });
        var removed = options.filter(function (option) { return !option.selected && option.defaultSelected; });
        lines.push((name === 'reviewer_ids[]' ? 'Review' : 'Approval') + ': ' + select.selectedOptions.length + ' selected. Added: ' + (added.map(function (option) { return option.textContent.trim(); }).join(', ') || 'none') + '. Removed: ' + (removed.map(function (option) { return option.textContent.trim(); }).join(', ') || 'none') + '.');
      });
    } else if (kind === 'member') {
      var list = form.querySelector('[data-confirm-original]');
      var originalRows = JSON.parse(list.dataset.confirmOriginal);
      var rows = Array.from(list.querySelectorAll('[data-assignment-row]')).filter(function (row) { return row.dataset.assignmentRemoved !== 'true'; }).map(function (row) {
        var committee = row.querySelector('select[id*="-committee"]');
        var preset = row.querySelector('[data-position-preset]');
        return { committee_key: committee.value, position: preset.value === 'Other' ? row.querySelector('[data-position-other] input').value : preset.value };
      }).filter(function (row) { return row.committee_key; });
      var tuple = function (row) { return row.committee_key + '|' + String(row.position || '').trim().toLowerCase(); };
      var added = rows.filter(function (row) { return !originalRows.some(function (old) { return tuple(old) === tuple(row); }); });
      var removed = originalRows.filter(function (row) { return !rows.some(function (next) { return tuple(next) === tuple(row); }); });
      var password = Boolean(form.querySelector('[name="password"]')?.value);
      var photo = Boolean(form.querySelector('[name="photo"]')?.files.length || form.querySelector('[name="remove_photo"]')?.checked);
      var email = value('email') !== form.dataset.confirmEmail;
      state.requiresConfirm = Boolean(added.length || removed.length || password || photo || email);
      state.title = 'Save member access changes?'; state.action = 'Save changes'; state.variant = 'warning';
      state.message = 'Apply the reviewed changes. Assignment removals take effect only after this save succeeds. The server rechecks persisted assignments and required proof.';
      var labels = function (items) { return items.map(function (row) { return row.committee_key + ' / ' + row.position; }).join(', ') || 'none'; };
      lines.push('Assignments added: ' + labels(added) + '. Assignments removed: ' + labels(removed) + '.');
      if (email) lines.push('Sign-in email: ' + form.dataset.confirmEmail + ' → ' + value('email') + '.');
      if (password) lines.push('The member password will change. Its value is not shown.');
      if (photo) lines.push('The managed photo will change. Cleanup happens only after a successful save.');
    } else if (kind === 'email') {
      state.requiresConfirm = value('email') !== form.dataset.confirmEmail;
      state.title = 'Change sign-in email?'; state.action = 'Save email'; state.variant = 'warning';
      state.message = 'Change your UIM sign-in email from ' + form.dataset.confirmEmail + ' to ' + value('email') + '. This does not update your Google account.';
    } else if (kind === 'restriction') {
      var restricted = form.querySelector('[name="restricted"][type="checkbox"]');
      state.requiresConfirm = Boolean(restricted) && restricted.checked !== restricted.defaultChecked;
      state.title = 'Change document restrictions?'; state.action = 'Change restrictions'; state.variant = 'warning';
      state.message = 'Set this document to ' + (restricted.checked ? 'restricted' : 'not restricted') + '. This changes who may send it; it does not create or revoke a share by itself. Other entered metadata is saved with this form.';
    } else if (kind === 'roster') {
      var existingActive = Array.from(document.querySelectorAll('[data-roster-entry]')).some(function (entry) {
        return entry.dataset.rosterEmail.toLowerCase() === value('email').trim().toLowerCase() && entry.dataset.rosterCommittee === value('committee_key') && entry.dataset.rosterActive === '1';
      });
      state.title = value('active') === '0' ? (existingActive ? 'Deactivate roster entry?' : 'Save inactive roster entry?') : 'Add or update roster entry?';
      state.action = value('active') === '0' ? (existingActive ? 'Deactivate entry' : 'Save inactive entry') : 'Save entry';
      state.variant = value('active') === '0' ? 'warning' : 'default';
      state.message = 'Save the roster entry for ' + value('name') + ' (' + value('email') + ') in ' + selection('committee_key').join(', ') + '. ' + (value('active') === '0' ? 'A matching active entry will be deactivated. This affects roster-based eligibility checks; it does not delete the UIM account.' : 'A matching email and committee updates the existing entry. This does not grant administrative privileges.');
    }
    var labels = { name: 'Name', email: 'Email', status: 'Decision', action: 'Action', to_status: 'Target state', decision: 'Decision', assigned_to: 'Responsible officer', approval_assignee_id: 'Final approver', parent_id: 'Destination', folder_id: 'Destination', to_committee_key: 'Committee', committee_key: 'Committee', subject: 'Recipient', document_id: 'Document', tracking_number: 'Tracking number', stage: 'Stage', user_id: 'Officer' };
    Object.keys(labels).forEach(function (name) {
      if (value(name)) lines.push(labels[name] + ': ' + selection(name).join(', ') + '.');
    });
    var recipients = ['committees[]', 'users[]', 'document_ids[]'].flatMap(selection).filter(Boolean);
    if (recipients.length) lines.push(recipients.length + ' selected: ' + recipients.join(', ') + '.');
    else if (form.querySelector('[name="committees[]"], [name="users[]"], [name="document_ids[]"]')) {
      state.hidePrimary = true;
      lines.push('0 selected. Select at least one permitted item before continuing.');
    }
    if (form.querySelector('[name="can_manage"]')) lines.push('Council Shared permission: ' + (value('can_manage') ? 'can manage' : 'can view') + '. Independent folder grants and document access are unchanged. Existing grants may be updated; the server compares the current persisted grant.');
    if (form.hasAttribute('data-member-editor') && kind !== 'member') {
      var assignments = Array.from(form.querySelectorAll('[data-assignment-row]')).filter(function (row) { return row.dataset.assignmentRemoved !== 'true' && row.querySelector('select').value; });
      lines.push(assignments.length + ' selected committee assignments: ' + assignments.map(function (row) {
        var committee = row.querySelector('select').selectedOptions[0].textContent.trim();
        var preset = row.querySelector('[data-position-preset]');
        return committee + ' / ' + (preset.value === 'Other' ? row.querySelector('[data-position-other] input').value : preset.value);
      }).join(', ') + '.');
    }
    if (form.querySelector('[name="expires_at"], [name="no_expiry"]')) lines.push('Expiry: ' + (value('no_expiry') ? 'until revoked' : value('expires_at') ? value('expires_at') + ' 00:00 UTC' : (form.dataset.confirmDefaultExpiry || 'server-configured default from processing time; exact expiry is shown after saving')) + '.');
    if (record && !state.message.includes(record)) state.message = 'For “' + record + '”: ' + state.message;
    if (lines.length) state.message += '\n\n' + lines.join('\n');
    state.pendingLabel = form.dataset.confirmPending || state.action + '…';
    state.fingerprint = JSON.stringify([form.getAttribute('action'), form.method, submitter?.name, submitter?.value, fields.map(function (field) { return [field.name, field.type === 'file' ? Array.from(field.files).map(function (file) { return file.name; }) : field.value, field.checked, field.tagName === 'SELECT' ? Array.from(field.selectedOptions).map(function (option) { return option.value; }) : null]; }), state.message]);
    return state;
  }

  function askFormConfirmation(form, trigger, submitter, state) {
    if (!openCustom(trigger, state, function () { return submitConfirmedForm(form, { submitter: submitter }); })) return;
    if (!pending) return;
    var snapshot = state.fingerprint;
    pending.review = function () {
      if (!form.isConnected || (submitter && (submitter.form !== form || submitter.disabled))) throw new Error('Review unavailable');
      var next = formReview(form, submitter);
      if (next.fingerprint === snapshot) return null;
      snapshot = next.fingerprint;
      next.message = 'Selections changed. Review them before continuing.\n\n' + next.message;
      return next;
    };
  }

  function setConfirmState(state) {
    confirmRoot.dataset.variant = state.variant || 'default';
    confirmRoot.dataset.presentation = state.icon === 'logout' ? 'focused-logout' : 'default';
    // Keep keyboard order consistent with the logout's primary-first stack;
    // restore the existing order for all other confirmation designs.
    if (state.icon === 'logout') confirmCancel.parentNode.insertBefore(confirmGo, confirmCancel);
    else confirmGo.parentNode.insertBefore(confirmCancel, confirmGo);
    confirmEyebrow.textContent = state.eyebrow || 'Confirmation';
    confirmTitle.textContent = state.title || 'Are you sure?';
    confirmMessage.textContent = state.message || 'This action cannot be undone.';
    confirmGoLabel.textContent = state.action || 'Confirm';
    confirmGo.disabled = false;
    confirmGo.hidden = Boolean(state.hidePrimary);
    confirmGo.removeAttribute('aria-busy');
    confirmGo.classList.remove('btn-primary', 'btn-danger-solid', 'is-loading');
    confirmGo.classList.add(state.variant === 'danger' ? 'btn-danger-solid' : 'btn-primary');
    confirmGoArrow.hidden = !state.arrow;
    confirmCancel.textContent = state.cancel || 'Cancel';
    confirmContext.textContent = state.context || confirmRoot.dataset.context || '';
    confirmContext.hidden = !confirmContext.textContent;
    confirmIcons.forEach(function (icon) {
      icon.hidden = icon.getAttribute('data-confirm-icon') !== (state.icon || state.variant || 'default');
    });
    if (state.hidePrimary) {
      confirmCancel.focus();
    }
  }

  function askConfirmation(trigger, texts, onConfirm) {
    openCustom(trigger, {
      title: texts.title,
      message: texts.message,
      action: texts.action,
      variant: texts.variant,
      icon: texts.icon || texts.variant,
      risk: texts.risk,
      pendingLabel: texts.pendingLabel,
      cancel: texts.cancel,
    }, onConfirm);
  }

  function loginUrl(redirect) {
    var url = new URL(confirmRoot.dataset.loginUrl || '/login', window.location.origin);
    if (redirect) url.searchParams.set('redirect', redirect);
    return url.toString();
  }

  function openPreset(name, options) {
    options = options || {};
    if (!confirmRoot || confirmAsyncPending) return;

    var presets = {
      'login-required': {
        eyebrow: 'Committee request',
        title: 'Log in to submit a request',
        message: 'Sign in with an authorized CHS Student Council account to continue.',
        action: 'Log in to continue',
        cancel: 'Not now',
        variant: 'default',
        icon: 'login',
        arrow: true,
        run: function () { window.location.assign(loginUrl(options.redirect)); },
      },
      'session-expired': {
        eyebrow: 'Committee request',
        title: 'Your session expired',
        message: 'Log in again to submit your request. Your entries were not saved; re-enter them and re-attach any files after signing in.',
        action: 'Log in to continue',
        cancel: 'Not now',
        variant: 'default',
        icon: 'login',
        arrow: true,
        run: function () { window.location.assign(loginUrl(options.redirect)); },
      },
      'not-authorized': {
        eyebrow: 'Committee request',
        title: 'Account not authorized',
        message: "This account can't submit committee requests. Contact your council adviser.",
        cancel: 'Close',
        variant: 'default',
        icon: 'danger',
        hidePrimary: true,
      },
    };
    var preset = presets[name];
    if (!preset) return;
    setConfirmState({
      eyebrow: preset.eyebrow,
      title: preset.title,
      message: preset.message,
      action: preset.action,
      cancel: preset.cancel,
      variant: preset.variant,
      icon: preset.icon,
      arrow: preset.arrow,
      hidePrimary: preset.hidePrimary,
      context: options.context,
    });
    pending = preset.run ? { run: preset.run, label: preset.action } : null;
    openModal(confirmRoot, {
      trigger: options.trigger || document.activeElement,
      focus: preset.hidePrimary ? '#uimConfirmCancel' : '#uimConfirmGo',
    });
  }

  function openCustom(trigger, state, onConfirm) {
    if (!confirmRoot || confirmAsyncPending) return;
    state = state || {};
    setConfirmState(state);
    pending = typeof onConfirm === 'function' && !state.hidePrimary
      ? { run: onConfirm, label: state.action || 'Confirm', pendingLabel: state.pendingLabel }
      : null;
    openModal(confirmRoot, {
      trigger: trigger,
      focus: state.hidePrimary || state.risk === 'high' ? '#uimConfirmCancel' : '#uimConfirmGo',
    });
    return true;
  }

  window.UIMConfirm = { open: openCustom, openPreset: openPreset };

  function runPending() {
    if (!pending) return;
    var revised;
    try { revised = pending.review && pending.review(); }
    catch (error) {
      pending = null;
      setConfirmState({ title: 'Review unavailable', message: 'Reload the current item and review it before submitting.', hidePrimary: true, cancel: 'Close' });
      return;
    }
    if (revised) {
      setConfirmState(revised);
      pending.label = revised.action;
      pending.pendingLabel = revised.pendingLabel;
      return;
    }
    var job = pending;
    pending = null;
    // Loading state + double-submit guard.
    confirmGo.disabled = true;
    confirmGo.setAttribute('aria-busy', 'true');
    confirmGo.classList.add('is-loading');
    confirmGoLabel.textContent = job.pendingLabel || 'Working…';
    var result;
    try {
      result = job.run();
    } catch (err) {
      confirmGoLabel.textContent = 'Result unknown';
      confirmMessage.textContent = 'The result is unknown. Check the current state before trying again.';
      confirmGo.removeAttribute('aria-busy');
      confirmGo.classList.remove('is-loading');
      confirmCancel.textContent = 'Close';
      confirmCancel.focus();
      return;
    }
    if (result === 'native-pending') {
      confirmAsyncPending = true;
      confirmMessage.textContent = 'Submitting. The result is not yet known.';
    } else if (result === 'invalid' || result === 'local-complete') {
      closeModal(confirmRoot);
    } else if (result && typeof result.then === 'function') {
      confirmAsyncPending = true;
      Promise.resolve(result).then(function (outcome) {
        confirmAsyncPending = false;
        if (outcome === 'unknown') {
          confirmGo.removeAttribute('aria-busy');
          confirmGo.classList.remove('is-loading');
          confirmGoLabel.textContent = 'Result unknown';
          confirmMessage.textContent = 'The result is unknown. Check the current state before trying again.';
          confirmCancel.textContent = 'Close';
          confirmCancel.focus();
          return;
        }
        closeModal(confirmRoot);
      }, function () {
        confirmAsyncPending = false;
        confirmGo.removeAttribute('aria-busy');
        confirmGo.classList.remove('is-loading');
        confirmGoLabel.textContent = 'Result unknown';
        confirmMessage.textContent = 'The result is unknown. Check the current state before trying again.';
        confirmCancel.textContent = 'Close';
        confirmCancel.focus();
      });
    } else {
      // Normal posts navigate away; for AJAX flows the caller re-enables
      // the button itself. Restore the label in case we stay on the page.
      window.setTimeout(function () {
        confirmGo.disabled = false;
        confirmGo.removeAttribute('aria-busy');
        confirmGo.classList.remove('is-loading');
        confirmGoLabel.textContent = job.label;
        closeModal(confirmRoot);
      }, reduceMotion ? 0 : 250);
    }
  }

  function submitConfirmedForm(form, e) {
      var attempt = {};
      form._uimDispatchAttempt = attempt;
      form._uimNativePending = attempt;
      nativePending = { form: form, attempt: attempt };
      var invalid = false;
      function onInvalid() { invalid = true; }
      form.addEventListener('invalid', onInvalid, true);
      form.dataset.confirmed = '1';
      try {
        if (e.submitter && typeof form.requestSubmit === 'function') {
          form.requestSubmit(e.submitter);
        } else if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      } finally {
        // requestSubmit can fail constraint validation without a submit event.
        delete form.dataset.confirmed;
        delete form._uimDispatchAttempt;
        form.removeEventListener('invalid', onInvalid, true);
      }
      if (invalid || attempt.settled) {
        delete form._uimUploadOperation;
        if (form._uimNativePending === attempt) delete form._uimNativePending;
        if (nativePending && nativePending.attempt === attempt) nativePending = null;
        return 'invalid';
      }
      var operation = form._uimUploadOperation;
      delete form._uimUploadOperation;
      if (operation) {
        delete form._uimNativePending;
        nativePending = null;
        return operation;
      }
      return 'native-pending';
  }

  // Forms: hold submit until confirmed, and guard referenced forms too.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.hasAttribute) return;
    if (form.dataset.confirmed === '1') {
      delete form.dataset.confirmed;
      return;
    }
    if (form._uimNativePending) {
      e.preventDefault();
      e.stopPropagation();
      return;
    }
    var reviewOwner = form.closest('[data-confirm-review]');
    var review;
    try { review = reviewOwner ? formReview(form, e.submitter) : null; }
    catch (error) {
      e.preventDefault(); e.stopPropagation();
      openCustom(e.submitter || form, { title: 'Review unavailable', message: 'Reload the current item and review it before submitting.', hidePrimary: true, cancel: 'Close' }, null);
      return;
    }
    if (!form.hasAttribute('data-confirm') && !(form.hasAttribute('data-confirm-if-changed') && review && review.requiresConfirm)) return;
    e.preventDefault();
    e.stopPropagation();
    var trigger = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]') || form;
    if (review) { askFormConfirmation(form, trigger, e.submitter, review); return; }
    askConfirmation(trigger, textsFrom(form), function () {
      return submitConfirmedForm(form, e);
    });
  }, true);

  document.addEventListener('uim:submit-safe-to-retry', function (event) {
    var attempt = event.detail && event.detail.attempt;
    if (!attempt || !event.target || event.target._uimNativePending !== attempt) return;
    attempt.settled = true;
    delete event.target._uimNativePending;
    if (!nativePending || event.target !== nativePending.form || attempt !== nativePending.attempt) return;
    nativePending = null;
    if (confirmAsyncPending) {
      confirmAsyncPending = false;
      closeModal(confirmRoot);
    }
  });

  window.addEventListener('pageshow', function (event) {
    if (!event.persisted || !nativePending || nativePending.returned) return;
    nativePending.returned = true;
    confirmAsyncPending = false;
    confirmGo.removeAttribute('aria-busy');
    confirmGo.classList.remove('is-loading');
    confirmGoLabel.textContent = 'Result unknown';
    confirmMessage.textContent = 'The result is unknown. Check the current state before trying again.';
    confirmCancel.textContent = 'Close';
    confirmCancel.focus();
  });

  // Non-form controls: links navigate / referenced forms submit after confirm.
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open-modal]');
    if (opener) {
      e.preventDefault();
      openModal(opener.getAttribute('data-open-modal'));
      return;
    }
    var modal = e.target.closest('.uim-modal');
    if (modal && (e.target === modal || e.target.classList.contains('uim-modal-backdrop'))) {
      e.preventDefault();
      requestModalClose(modal, e.target);
      return;
    }
    var closer = e.target.closest('[data-close-modal]');
    if (closer) {
      var host = closer.closest('.uim-modal');
      if (host) {
        e.preventDefault();
        requestModalClose(host, closer);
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
        if (!f || f.tagName !== 'FORM' || f._uimNativePending) return 'invalid';
        var submitter = el.form === f && (el.type === 'submit' || el.type === 'image') ? el : null;
        return submitConfirmedForm(f, { submitter: submitter });
      }
      var href = el.getAttribute('href');
      if (href) window.location.href = href;
    });
  });

  // Delegated dismissal also covers validation summaries returned by navigation.
  document.addEventListener('click', function (event) {
    var button = event.target.closest && event.target.closest('[data-toast-close]');
    var toast = button && button.closest('[data-toast]');
    if (toast) { event.preventDefault(); toast.remove(); }
  });

  // Toasts: only nonpersistent success messages auto-dismiss.
  document.addEventListener('DOMContentLoaded', function () {
    confirmRoot = modalEl('uimConfirmModal');
    if (!confirmRoot) return;
    confirmTitle = document.getElementById('uimConfirmTitle');
    confirmMessage = document.getElementById('uimConfirmMessage');
    confirmGo = document.getElementById('uimConfirmGo');
    confirmGoLabel = document.getElementById('uimConfirmGoLabel');
    confirmGoArrow = document.getElementById('uimConfirmGoArrow');
    confirmCancel = document.getElementById('uimConfirmCancel');
    confirmContext = document.getElementById('uimConfirmContext');
    confirmEyebrow = document.getElementById('uimConfirmEyebrow');
    confirmIcons = Array.prototype.slice.call(confirmRoot.querySelectorAll('[data-confirm-icon]'));
    confirmGo.addEventListener('click', runPending);

    // Auto-open helper: ?modal=<id> (used by GET create/edit redirects).
    // A refresh is a request for the underlying page, not the transient
    // dialog: skip the auto-open on reload navigations and drop the modal
    // state so the dialog stays shut (and stays shut on further refreshes).
    // Validation-error redirects arrive as fresh navigations and still
    // reopen with their errors; back/forward restores preserved DOM as-is.
    try {
      var want = new URLSearchParams(window.location.search).get('modal');
      if (want && modalEl(want)) {
        var navType = null;
        try {
          var nav = window.performance && window.performance.getEntriesByType
            ? window.performance.getEntriesByType('navigation')[0]
            : null;
          navType = nav && nav.type ? nav.type : null;
        } catch (navErr) { navType = null; }
        if (navType === 'reload') {
          var cleanUrl = new URL(window.location.href);
          cleanUrl.searchParams.delete('modal');
          cleanUrl.searchParams.delete('edit');
          window.history.replaceState(null, '', cleanUrl.toString());
        } else {
          openModal(want);
        }
      }
    } catch (err) { /* ignore */ }

    var requestModal = document.querySelector('[data-open-request-modal]');
    if (requestModal) {
      var requestModalId = requestModal.getAttribute('data-open-request-modal');
      if (requestModalId && modalEl(requestModalId)) openModal(requestModalId);
    }
    reopenAfterRoundTrip();

    // Toasts: auto-dismiss after 6s; manual close buttons.
    Array.prototype.forEach.call(document.querySelectorAll('[data-toast]'), function (toast) {
      var gone = false;
      var dismiss = function () {
        if (gone) return;
        gone = true;
        toast.remove();
      };
      if (!toast.classList.contains('toast-err') && !toast.hasAttribute('data-toast-persistent')) window.setTimeout(dismiss, 6000);
    });
  });

  // Keyboard: Esc closes the top dialog; Tab is trapped inside it.
  document.addEventListener('keydown', function (e) {
    if (!modalStack.length || e.defaultPrevented) return;
    var entry = modalStack[modalStack.length - 1];
    var top = entry.root;
    if (e.key === 'Escape') {
      e.preventDefault();
      if (entry.external) entry.dismiss();
      else requestModalClose(top, document.activeElement);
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
    if (entry.external && !top.contains(document.activeElement)) {
      e.preventDefault();
      (e.shiftKey ? last : first).focus();
    } else if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  });
})();
