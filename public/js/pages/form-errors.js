/* Session-backed, one-return recovery for opted-in server forms. Never retries
   a submission or restores proof, tokens, hidden state or file selections. */
(function () {
  'use strict';
  var discriminators = ['action', 'kind', 'to_status', 'request_id', 'parent_id', 'folder_id', 'from_folder_id', 'folder', 'copy_from', 'override', 'decision', 'fulfillment_request_id', 'document_id', 'retry_attempt_id'];

  function controls(form) {
    return Array.from(form.elements).filter(function (control) {
      return control.name && !['_token', '_method', '_uim_form_context'].includes(control.name)
        && !['submit', 'button', 'reset'].includes(control.type);
    });
  }

  function context(form) {
    var url = new URL(form.action, window.location.href);
    if (url.origin !== window.location.origin || form.method.toUpperCase() === 'GET') return null;
    var modal = form.closest('.uim-modal');
    var method = form.querySelector('[name="_method"]');
    var panel = form.closest('[data-doc-panel], [data-editor-panel]')
      || form.querySelector('[data-editor-panel]:not([hidden])');
    var identity = {};
    controls(form).forEach(function (control) {
      if (control.type === 'hidden' && discriminators.includes(control.name)) identity[control.name] = control.value;
    });
    return { path: url.pathname, method: (method ? method.value : form.method).toUpperCase(),
      id: form.id || '', dialog: modal ? modal.id : '',
      tab: panel ? (panel.getAttribute('data-doc-panel') || panel.getAttribute('data-editor-panel')) : '',
      fields: Array.from(new Set(controls(form).map(function (control) { return control.name; }))).sort(),
      discriminators: identity };
  }

  function key(value) {
    return JSON.stringify([value.path, value.method, value.id, value.dialog, value.fields,
      Object.keys(value.discriminators).sort().map(function (name) { return [name, value.discriminators[name]]; })]);
  }

  function forms() {
    return Array.from(document.forms).filter(function (form) { return form.closest('[data-form-recovery-scope]'); });
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches('form') || !form.closest('[data-form-recovery-scope]')) return;
    var value = context(form);
    if (!value) return;
    var input = form.querySelector('[name="_uim_form_context"]');
    if (!input) {
      input = document.createElement('input');
      input.type = 'hidden';
      input.name = '_uim_form_context';
      form.appendChild(input);
    }
    input.value = JSON.stringify(value);
  }, true);

  function reveal(field) {
    if (!window.UIMEditorTabs && field.closest('[data-doc-panel], [data-editor-panel]')) return false;
    if (window.UIMEditorTabs) window.UIMEditorTabs.revealField(field);
    for (var node = field.parentElement; node; node = node.parentElement) {
      if (node.tagName === 'DETAILS') node.open = true;
    }
    var modal = field.closest('.uim-modal');
    if (modal && window.UIMModal) window.UIMModal.open(modal.id);
    field.focus();
    return true;
  }

  function restore(payload) {
    if (payload.dataset.recoveryReady) return;
    var data;
    try { data = JSON.parse(payload.textContent); } catch (error) { return; }
    if (!data || !data.context || !data.values) return;
    var matches = forms().filter(function (form) {
      var value = context(form);
      return value && key(value) === key(data.context);
    });
    if (matches.length !== 1) return; // Missing/changed permission, record or operation: fail closed.
    var form = matches[0];
    var summary = payload.closest('[data-error-summary]');
    if (!summary || (!window.UIMEditorTabs && form.closest('[data-doc-panel], [data-editor-panel]'))) return;
    payload.dataset.recoveryReady = '1';
    var fields = controls(form);
    fields.forEach(function (field) {
      if (field.disabled || ['hidden', 'file', 'password'].includes(field.type)
        || /password|token|secret|proof|credential/i.test(field.name) || field.hasAttribute('data-actor-password')) return;
      var name = field.name.replace(/\[\]$/, '');
      var value = data.values[name];
      if (field.type === 'checkbox' || field.type === 'radio') {
        field.checked = (Array.isArray(value) ? value : [value]).includes(field.value);
      } else if (value !== undefined) {
        if (field.tagName === 'SELECT' && field.multiple) {
          Array.from(field.options).forEach(function (option) { option.selected = Array.isArray(value) && value.includes(option.value); });
        } else if (typeof value === 'string') field.value = value;
      }
    });
    // One complete summary, inside the restored form so it is not inert behind its dialog.
    form.insertBefore(summary, form.firstChild);
    if (data.context.tab && window.UIMEditorTabs) {
      var host = form.closest('[data-doc-tabs]') || form;
      var panel = Array.from(host.querySelectorAll('[data-doc-panel], [data-editor-panel]')).find(function (candidate) {
        return (candidate.getAttribute('data-doc-panel') || candidate.getAttribute('data-editor-panel')) === data.context.tab;
      });
      if (panel) window.UIMEditorTabs.revealField(panel);
    }
    summary.querySelectorAll('[data-error-field]').forEach(function (item, index) {
      var name = item.dataset.errorField;
      var targets = fields.filter(function (field) {
        return field.type !== 'hidden' && !field.disabled
          && (field.name === name || field.name.replace(/\[\]$/, '') === name.split('.')[0]);
      });
      if (!targets.length) return;
      item.id = item.id || 'uim-field-error-' + index;
      var message = document.createElement('p');
      message.id = item.id + '-message';
      message.className = 'field-error';
      message.textContent = item.textContent;
      (targets[0].closest('.field') || targets[0].parentElement).appendChild(message);
      targets.forEach(function (field, position) {
        field.id = field.id || item.id + '-control-' + position;
        field.setAttribute('aria-invalid', 'true');
        var described = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        if (!described.includes(message.id)) described.push(message.id);
        field.setAttribute('aria-describedby', described.join(' '));
      });
      var link = document.createElement('a');
      link.href = '#' + targets[0].id;
      link.textContent = item.textContent;
      item.replaceChildren(link);
      link.addEventListener('click', function (event) { event.preventDefault(); reveal(targets[0]); });
    });
    if (fields.some(function (field) { return field.type === 'file'; })) {
      var notice = document.createElement('p');
      notice.dataset.fileReselection = '';
      notice.textContent = 'Files are not restored. Choose the file again before submitting.';
      summary.appendChild(notice);
    }
    var first = fields.find(function (field) { return field.getAttribute('aria-invalid') === 'true'; });
    if (!first) { summary.tabIndex = -1; first = summary; }
    reveal(first);
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-form-recovery]').forEach(restore);
  }
  window.UIMFormErrors = { init: init };
  document.addEventListener('uim:tabs-ready', function () { init(document); });
  init(document);
})();
