/* Document upload dropzone + XHR upload with real progress. Loaded via
   dynamic import() only on pages that render #dropzone. Never automatically
   replay an upload whose server outcome might be unknown. */
(function () {
  'use strict';
  function initZone(zone) {
    if (!zone || zone.dataset.uploadReady) return;
    var scope = zone.ownerDocument;
    function byId(id) {
      // Ids are unique per rendered page; scope to the zone's subtree first.
      return zone.querySelector('#' + id) || scope.getElementById(id);
    }
    var input = byId('up-file');
    var text = byId('dropzoneText');
    var hint = byId('fileHint');
    var submit = byId('uploadSubmit');
    var track = byId('uploadTrack');
    var fill = byId('uploadFill');
    if (!input) return;
    zone.dataset.uploadReady = '1';
  var MAX_KB = parseInt(zone.getAttribute('data-max-kb') || '0', 10);
  var form = zone.closest('form');
  var uploading = false;
  var outcomeUnknown = false;

  function setButtonsEnabled(on) {
    if (submit) {
      if (on && (uploading || outcomeUnknown)) return;
      submit.disabled = !on;
      if (on) {
        submit.removeAttribute('aria-busy');
        submit.classList.remove('is-loading');
      }
    }
  }

  function describe() {
    if (!input.files.length) {
      text.textContent = 'Drag a file here or click to choose';
      hint.textContent = '';
      setButtonsEnabled(true);
      return;
    }
    var f = input.files[0];
    var mb = (f.size / 1048576).toFixed(1);
    text.textContent = input.files.length + (input.files.length === 1 ? ' file selected: ' : ' files selected; choose one file. First file: ') + f.name + ' (' + mb + ' MB)';
    if (input.files.length > 1) {
      hint.textContent = 'This form accepts one file. Choose one file before uploading.';
      hint.style.color = 'var(--danger)';
      setButtonsEnabled(false);
      return;
    }
    if (MAX_KB && f.size > MAX_KB * 1024) {
      hint.textContent = 'Too large: the limit is ' + Math.round(MAX_KB / 1024) + ' MB.';
      hint.style.color = 'var(--danger)';
      setButtonsEnabled(false);
    } else {
      hint.textContent = 'Ready to upload.';
      hint.style.color = '';
      setButtonsEnabled(true);
    }
  }
  input.addEventListener('change', describe);
  ['dragenter', 'dragover'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('dragover'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('dragover'); });
  });
  zone.addEventListener('drop', function (e) {
    if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; describe(); }
  });
  zone.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
  });

  /* ---- XHR submit with progress -----------------------------------------
     Runs on the confirmed pass only: the shared confirm modal holds the
     first submit (defaultPrevented), then re-fires it after confirmation. */
  function finishUpload(message, safeToRetry, attempt) {
    uploading = false;
    if (safeToRetry) {
      if (typeof form.dispatchEvent === 'function') form.dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: attempt } }));
    }
    setButtonsEnabled(true);
    if (track) track.hidden = true;
    hint.textContent = message;
    hint.style.color = 'var(--danger)';
  }

  if (form && 'XMLHttpRequest' in window && 'FormData' in window) {
    form.addEventListener('submit', function (e) {
      // Let the confirm modal hold the first pass; no file = browser blocks.
      if (e.defaultPrevented || !input.files.length) return;
      e.preventDefault();
      if (uploading || outcomeUnknown) return;
      uploading = true;
      var attempt = form._uimSubmitAttempt;
      var settle;
      form._uimUploadOperation = new Promise(function (resolve) { settle = resolve; });
      var xhr;
      var data;
      try {
        data = new FormData(form);
        xhr = new XMLHttpRequest();
        xhr.open('POST', form.action, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      } catch (err) {
        finishUpload('The upload could not start. Check your file and try again.', true, attempt);
        settle('failed');
        return;
      }
      setButtonsEnabled(false);
      hint.textContent = 'Uploading…';
      xhr.upload.addEventListener('progress', function (ev) {
        if (!ev.lengthComputable) return;
        var pct = Math.round((ev.loaded / ev.total) * 100);
        hint.textContent = 'Uploading… ' + pct + '%';
        hint.style.color = '';
        if (track && fill) {
          track.hidden = false;
          track.setAttribute('aria-valuenow', String(pct));
          fill.style.width = pct + '%';
        }
      });
      xhr.upload.addEventListener('load', function () {
        hint.textContent = 'Upload transferred. Waiting for the server…';
      });
      xhr.addEventListener('load', function () {
        if (xhr.status >= 200 && xhr.status < 300) {
          hint.textContent = 'Upload complete.';
          settle('success');
          window.location.href = xhr.responseURL || window.location.href;
          return;
        }
        unknownOutcome();
      });
      function unknownOutcome() {
        outcomeUnknown = true;
        finishUpload('The upload result is unknown. Check Documents before trying again.');
        settle('unknown');
      }
      xhr.addEventListener('error', unknownOutcome);
      xhr.addEventListener('timeout', unknownOutcome);
      xhr.addEventListener('abort', unknownOutcome);
      try {
        xhr.send(data);
      } catch (err) {
        unknownOutcome();
      }
    });
  }
  }

  function init(scope) {
    (scope || document).querySelectorAll('#dropzone').forEach(initZone);
  }

  init(document);
  window.UIMUpload = { init: init };
})();
