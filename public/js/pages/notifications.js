/* Shared notification toasts (one top-right stack for the whole app).
   API: notify.success/error/warning/info/loading(title, { message, action,
   duration }) + notify.dismiss(id) + notify.update(id, {...}).
   - Max 4 visible, rest queued; newest on top; 12px gap via CSS.
   - Auto-dismiss 4s success/info, 6s warning, 8s error (persistent with an
     action); thin progress bar; pause on hover/focus; dedupe resets timer.
   - Slide-in/fade enter/exit; siblings shift via FLIP; fade-only under
     prefers-reduced-motion (see CSS). Close on x + Escape.
   - Container aria-live="polite"; errors role="alert", others role="status".
   - Server flash ([data-toast], .alert.alert-success) migrates into toasts
     on load; the source nodes are removed after migration (they stay in the
     server HTML for tests + no-JS). */
(function () {
  'use strict';

  var DURATIONS = { success: 4000, info: 4000, warning: 6000, error: 8000, loading: 0 };
  var MAX_VISIBLE = 4;
  var seq = 0;

  var ICONS = {
    success: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M8.5 12.5l2.5 2.5 5-5.5"/></svg>',
    error: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M9 9l6 6M15 9l-6 6"/></svg>',
    warning: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
    info: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
    x: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>'
  };

  function root() {
    return document.querySelector('[data-notify-root]');
  }

  var visible = []; // toast records, newest first
  var queued = [];
  var byId = {};
  var byKey = {};

  function keyOf(variant, title, message) {
    return variant + '|' + (title || '') + '|' + (message || '');
  }

  function reduceMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function buildToast(rec) {
    var el = document.createElement('div');
    el.className = 'notify-toast';
    el.setAttribute('data-variant', rec.variant);
    el.setAttribute('role', rec.variant === 'error' ? 'alert' : 'status');
    el.setAttribute('data-entering', '');

    var badge = document.createElement('span');
    badge.className = 'notify-badge';
    badge.setAttribute('aria-hidden', 'true');
    if (rec.variant === 'loading') {
      var spin = document.createElement('span');
      spin.className = 'notify-spinner';
      badge.appendChild(spin);
    } else {
      badge.innerHTML = ICONS[rec.variant] || ICONS.info;
    }

    var body = document.createElement('div');
    body.className = 'notify-body';
    var title = document.createElement('p');
    title.className = 'notify-title';
    title.textContent = rec.title;
    body.appendChild(title);
    if (rec.message) {
      var msg = document.createElement('p');
      msg.className = 'notify-message';
      msg.textContent = rec.message;
      body.appendChild(msg);
    }
    if (rec.action && rec.action.label) {
      var act = document.createElement('button');
      act.type = 'button';
      act.className = 'notify-action';
      act.textContent = rec.action.label;
      act.addEventListener('click', function () {
        try {
          if (typeof rec.action.onClick === 'function') rec.action.onClick();
          else if (rec.action.href) window.location.href = rec.action.href;
        } finally {
          if (!rec.action.keepOpen) dismiss(rec.id);
        }
      });
      body.appendChild(act);
    }

    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'notify-close';
    close.setAttribute('aria-label', 'Dismiss notification');
    close.innerHTML = ICONS.x;
    close.addEventListener('click', function () { dismiss(rec.id); });

    el.appendChild(badge);
    el.appendChild(body);
    el.appendChild(close);

    if (rec.duration > 0) {
      var bar = document.createElement('span');
      bar.className = 'notify-progress';
      bar.setAttribute('aria-hidden', 'true');
      bar.style.transition = 'none';
      el.appendChild(bar);
      rec.bar = bar;
    }

    el.addEventListener('mouseenter', function () { pause(rec); });
    el.addEventListener('mouseleave', function () { resume(rec); });
    el.addEventListener('focusin', function () { pause(rec); });
    el.addEventListener('focusout', function () { resume(rec); });

    rec.el = el;
    return el;
  }

  function startTimer(rec) {
    stopTimer(rec);
    if (!rec.duration || rec.duration <= 0) return;
    rec.deadline = Date.now() + rec.remaining;
    rec.timer = window.setTimeout(function () { dismiss(rec.id); }, rec.remaining);
    if (rec.bar) {
      var bar = rec.bar;
      bar.style.transition = 'none';
      bar.style.transform = 'scaleX(' + (rec.remaining / rec.duration) + ')';
      void bar.offsetWidth;
      bar.style.transition = 'transform ' + rec.remaining + 'ms linear';
      bar.style.transform = 'scaleX(0)';
    }
  }

  function stopTimer(rec) {
    if (rec.timer) { window.clearTimeout(rec.timer); rec.timer = null; }
    if (rec.bar) {
      var computed = window.getComputedStyle(rec.bar).transform;
      rec.bar.style.transition = 'none';
      rec.bar.style.transform = computed && computed !== 'none' ? computed : rec.bar.style.transform;
    }
  }

  function pause(rec) {
    if (!rec.timer) return;
    rec.remaining = Math.max(0, rec.deadline - Date.now());
    stopTimer(rec);
  }

  function resume(rec) {
    if (rec.done || rec.timer || !rec.duration) return;
    startTimer(rec);
  }

  function snapshotTops() {
    var host = root();
    var map = {};
    if (!host) return map;
    Array.prototype.forEach.call(host.children, function (el) {
      if (el.dataset.nid) map[el.dataset.nid] = el.getBoundingClientRect().top;
    });
    return map;
  }

  function flipShift(before) {
    if (reduceMotion()) return;
    var host = root();
    if (!host) return;
    requestAnimationFrame(function () {
      Array.prototype.forEach.call(host.children, function (el) {
        var from = before[el.dataset.nid];
        if (from === undefined || el.hasAttribute('data-entering') || el.hasAttribute('data-leaving')) return;
        var to = el.getBoundingClientRect().top;
        var dy = from - to;
        if (dy) {
          el.style.transition = 'none';
          el.style.transform = 'translateY(' + dy + 'px)';
          void el.offsetHeight;
          el.style.transition = 'transform .18s ease';
          el.style.transform = '';
          window.setTimeout(function () { el.style.transition = ''; el.style.transform = ''; }, 220);
        }
      });
    });
  }

  function mount(rec) {
    var host = root();
    if (!host) { queued.push(rec); return; }
    var el = buildToast(rec);
    el.dataset.nid = rec.id;
    host.insertBefore(el, host.firstChild);
    window.setTimeout(function () { el.removeAttribute('data-entering'); }, 260);
    startTimer(rec);
  }

  function show(variant, title, opts) {
    opts = opts || {};
    var message = opts.message || '';
    var k = keyOf(variant, title, message);
    var existing = byKey[k];
    if (existing && !existing.done) {
      existing.remaining = existing.duration;
      startTimer(existing);
      return existing.id;
    }
    var rec = {
      id: opts.id || ('n' + (++seq) + '-' + Date.now().toString(36)),
      variant: variant,
      title: title,
      message: message,
      action: opts.action || null,
      duration: typeof opts.duration === 'number' ? opts.duration : (DURATIONS[variant] || 4000),
      remaining: 0,
      done: false
    };
    if (!rec.duration && variant !== 'loading' && !(rec.action && rec.action.label)) {
      rec.duration = DURATIONS[variant] || 4000;
    }
    if (rec.action && rec.action.label && !opts.duration && (variant === 'error')) {
      rec.duration = 0; // persistent when an error carries an action
    }
    rec.remaining = rec.duration;
    byId[rec.id] = rec;
    byKey[k] = rec;
    rec.key = k;
    if (visible.length >= MAX_VISIBLE) {
      queued.push(rec);
    } else {
      var before = snapshotTops();
      visible.unshift(rec);
      mount(rec);
      flipShift(before);
    }
    return rec.id;
  }

  function dismiss(id) {
    var rec = typeof id === 'string' ? byId[id] : id;
    if (!rec || rec.done) return;
    rec.done = true;
    stopTimer(rec);
    delete byId[rec.id];
    if (byKey[rec.key] === rec) delete byKey[rec.key];
    var vi = visible.indexOf(rec);
    if (vi !== -1) visible.splice(vi, 1);
    var qi = queued.indexOf(rec);
    if (qi !== -1) queued.splice(qi, 1);
    var before = snapshotTops();
    var el = rec.el;
    if (el && el.isConnected) {
      el.setAttribute('data-leaving', '');
      window.setTimeout(function () { el.remove(); flipShift(before); }, reduceMotion() ? 160 : 190);
    }
    while (visible.length < MAX_VISIBLE && queued.length) {
      var next = queued.shift();
      if (next.done) continue;
      visible.unshift(next);
      mount(next);
    }
    flipShift(before);
  }

  function update(id, patch) {
    var rec = byId[id];
    if (!rec || rec.done) return null;
    if (patch.title !== undefined) rec.title = patch.title;
    if (patch.message !== undefined) rec.message = patch.message;
    if (patch.variant) rec.variant = patch.variant;
    if (patch.action !== undefined) rec.action = patch.action;
    if (patch.duration !== undefined) { rec.duration = patch.duration; rec.remaining = patch.duration; }
    var idx = visible.indexOf(rec);
    if (rec.el && rec.el.isConnected) {
      var old = rec.el;
      var fresh = buildToast(rec);
      fresh.dataset.nid = rec.id;
      old.replaceWith(fresh);
      startTimer(rec);
    } else if (idx === -1) {
      // still queued: re-key only
      delete byKey[rec.key];
      rec.key = keyOf(rec.variant, rec.title, rec.message);
      byKey[rec.key] = rec;
    }
    return rec.id;
  }

  function migrateServerMessages() {
    var nodes = Array.prototype.slice.call(document.querySelectorAll('[data-toast]'));
    nodes.forEach(function (node) {
      // Keep the complete server validation summary available until dismissed.
      if (node.classList.contains('toast-err') || node.hasAttribute('data-toast-persistent')) return;
      var isErr = node.classList.contains('toast-err') || node.getAttribute('role') === 'alert';
      var text = (node.textContent || '').trim().replace(/\s+/g, ' ');
      if (!text) { node.remove(); return; }
      show(isErr ? 'error' : 'success', isErr ? 'Something needs attention' : 'Saved', { message: text.slice(0, 280) });
      node.remove();
    });
    Array.prototype.forEach.call(document.querySelectorAll('.alert.alert-success'), function (node) {
      if (node.closest('[data-notify-root]')) return;
      var text = (node.textContent || '').trim().replace(/\s+/g, ' ');
      if (!text) { node.remove(); return; }
      show('success', 'Saved', { message: text.slice(0, 280) });
      node.remove();
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var host = root();
    if (!host) return;
    var inside = e.target && e.target.closest ? e.target.closest('.notify-toast') : null;
    if (inside && inside.dataset.nid) { dismiss(inside.dataset.nid); return; }
    if (host.contains(document.activeElement) && visible.length) dismiss(visible[0].id);
  });

  function init() {
    migrateServerMessages();
  }

  window.notify = {
    success: function (t, o) { return show('success', t, o); },
    error: function (t, o) { return show('error', t, o); },
    warning: function (t, o) { return show('warning', t, o); },
    info: function (t, o) { return show('info', t, o); },
    loading: function (t, o) { return show('loading', t, o); },
    update: update,
    dismiss: dismiss
  };

  init();
  window.UIMNotify = { init: init };
})();
