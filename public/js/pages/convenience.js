/* Presentation only: no persistence, submission ownership or request replay. */
(function () {
  'use strict';
  const records = new Map();
  const copying = new WeakSet();
  const passwordSelector = 'input[type="password"],[data-password-input],[data-actor-password],input[autocomplete="current-password"],input[autocomplete="new-password"]';
  let sequence = 0;
  let printRoot = null;
  const describe = (field, node) => {
    const original = field.getAttribute('aria-describedby');
    field.setAttribute('aria-describedby', [original, node.id].filter(Boolean).join(' '));
    return () => {
      const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id !== node.id);
      if (ids.length) field.setAttribute('aria-describedby', ids.join(' '));
      else field.removeAttribute('aria-describedby');
    };
  };
  function enhance(field) {
    if (records.has(field)) { records.get(field).refresh(); return; }
    const password = field.matches(passwordSelector);
    if (!password && /password|proof|secret|credential|token/i.test(field.name || '')) return;
    const cleanups = [];
    const on = (type, fn) => {
      field.addEventListener(type, fn);
      cleanups.push(() => field.removeEventListener(type, fn));
    };
    const hint = (kind, live = false) => {
      const node = document.createElement('p');
      node.className = 'convenience-hint';
      node.id = `${field.id || `field-${++sequence}`}-${kind}`;
      node.setAttribute(`data-generated-${kind}`, '');
      if (live) node.setAttribute('role', 'status');
      const anchor = password ? (field.closest('.institutional-input,.password-input-control,.password-wrap') || field) : field;
      anchor.insertAdjacentElement('afterend', node);
      cleanups.push(describe(field, node), () => node.remove());
      return node;
    };
    let refresh = () => {};
    if (field.matches('[maxlength]') && !password) {
      const node = hint('counter');
      // Match HTML maxlength's UTF-16 units; never alter/truncate the value.
      refresh = () => { node.textContent = `${field.value.length} / ${field.maxLength} characters`; };
      on('input', refresh);
      on('focus', refresh);
    } else if (field.matches('[data-file-summary]')) {
      const node = hint('file-summary', true);
      refresh = () => {
        const files = Array.from(field.files || []);
        node.textContent = files.length ? `${files.length} file${files.length === 1 ? '' : 's'} selected: ${files.map(file => `${file.name} (${Math.ceil(file.size / 1024)} KB)`).join('; ')}` : 'No file selected.';
      };
      on('change', refresh);
    } else if (password) {
      const node = hint('caps', true);
      node.hidden = true;
      const detect = event => {
        const active = typeof event.getModifierState === 'function' && event.getModifierState('CapsLock');
        node.hidden = !active;
        node.textContent = active ? 'Caps Lock is on.' : '';
      };
      on('keydown', detect);
      on('keyup', detect);
      on('blur', () => { node.hidden = true; node.textContent = ''; });
    }
    refresh();
    if (field.form) {
      const form = field.form;
      const reset = () => setTimeout(() => { if (field.isConnected) refresh(); }, 0);
      form.addEventListener('reset', reset);
      cleanups.push(() => form.removeEventListener('reset', reset));
    }
    records.set(field, { cleanup: () => cleanups.forEach(fn => fn()), refresh });
  }
  function clearPrint() {
    if (printRoot) printRoot.remove();
    printRoot = null;
    document.body.classList.remove('uim-printing');
  }
  window.addEventListener('afterprint', clearPrint);
  window.addEventListener('pagehide', clearPrint);
  document.addEventListener('uim:modal-open', event => {
    records.forEach((record, field) => { if (event.target.contains(field)) record.refresh(); });
  });
  document.addEventListener('click', async event => {
    const topic = event.target.closest('[data-help-topic]');
    if (topic) {
      const center = topic.closest('[data-help-center]');
      center?.querySelector('[data-help-directory]')?.setAttribute('hidden', '');
      center?.querySelectorAll('[data-help-panel]').forEach(panel => { panel.hidden = panel.dataset.helpPanel !== topic.dataset.helpTopic; });
      center?.querySelector(`[data-help-panel="${CSS.escape(topic.dataset.helpTopic)}"] [data-help-back]`)?.focus();
      return;
    }
    const back = event.target.closest('[data-help-back]');
    if (back) {
      const center = back.closest('[data-help-center]');
      center?.querySelector('[data-help-directory]')?.removeAttribute('hidden');
      center?.querySelectorAll('[data-help-panel]').forEach(panel => { panel.hidden = true; });
      center?.querySelector('[data-help-topic]')?.focus();
      return;
    }
    const copy = event.target.closest('[data-copy-text]');
    if (copy && !copy.disabled && !copying.has(copy)) {
      const status = copy.closest('[data-copy-control]')?.querySelector('[data-copy-status]');
      if (status) status.textContent = '';
      copying.add(copy);
      copy.setAttribute('aria-busy', 'true');
      try {
        if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
        await navigator.clipboard.writeText(copy.dataset.copyText);
        if (status) status.textContent = 'Copied.';
      } catch (_) {
        if (status) status.textContent = 'Could not copy. Select the visible reference and copy it manually.';
      } finally { copying.delete(copy); copy.removeAttribute('aria-busy'); }
    }
    const print = event.target.closest('[data-print-target]');
    if (!print) return;
    const target = document.getElementById(print.dataset.printTarget);
    if (!target) return;
    clearPrint();
    printRoot = document.createElement('section');
    printRoot.setAttribute('data-print-root', '');
    printRoot.append(target.cloneNode(true));
    printRoot.querySelectorAll('button,form,input,textarea,select,script,[data-no-print],[data-copy-status]').forEach(node => node.remove());
    printRoot.querySelectorAll('details').forEach(node => { node.open = true; });
    printRoot.querySelectorAll('[id]').forEach(node => node.removeAttribute('id'));
    document.body.append(printRoot);
    document.body.classList.add('uim-printing');
    try { window.print(); } catch (_) { clearPrint(); }
  });
  const selector = '[data-character-count][maxlength],[data-convenience-form] :is(input[type="text"],textarea)[maxlength],[data-file-summary],' + passwordSelector;
  window.UIMConvenience = {
    init(scope = document) {
      records.forEach((record, field) => { if (!field.isConnected) { record.cleanup(); records.delete(field); } });
      if (scope.matches?.(selector)) enhance(scope);
      scope.querySelectorAll(selector).forEach(enhance);
    },
    destroy(scope) {
      records.forEach((record, field) => {
        if (scope === field || scope.contains(field)) { record.cleanup(); records.delete(field); }
      });
      clearPrint();
    },
  };
  window.UIMConvenience.init();
})();
