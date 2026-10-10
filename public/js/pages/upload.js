/* Document upload dropzone + XHR upload with real progress. Loaded via
   dynamic import() only on pages that render #dropzone. Falls back to a
   normal form submit whenever XHR cannot complete (network error, 419, 5xx)
   so server-rendered errors and confirm flows behave exactly as before. */
(function () {
  'use strict';
  var zone = document.getElementById('dropzone');
  var input = document.getElementById('up-file');
  var text = document.getElementById('dropzoneText');
  var hint = document.getElementById('fileHint');
  var submit = document.getElementById('uploadSubmit');
  var track = document.getElementById('uploadTrack');
  var fill = document.getElementById('uploadFill');
  if (!zone || !input) return;
  var MAX_KB = parseInt(zone.getAttribute('data-max-kb') || '0', 10);
  var form = zone.closest('form');

  function setButtonsEnabled(on) {
    if (submit) {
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
    text.textContent = f.name + ' (' + mb + ' MB)';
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
  function fallbackSubmit() {
    if (!form) return;
    delete form.dataset.uiBusy;
    setButtonsEnabled(true);
    if (track) track.hidden = true;
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
  }

  function showValidationErrors(xhr) {
    var message = 'Upload failed. Check the file and try again.';
    try {
      var data = JSON.parse(xhr.responseText || '{}');
      var errors = data.errors || {};
      var first = Object.keys(errors)[0];
      if (first && errors[first] && errors[first][0]) message = errors[first][0];
      else if (data.message) message = data.message;
    } catch (err) { /* keep the generic message */ }
    hint.textContent = message;
    hint.style.color = 'var(--danger)';
    if (track) track.hidden = true;
    delete form.dataset.uiBusy;
    setButtonsEnabled(true);
  }

  if (form && 'XMLHttpRequest' in window && 'FormData' in window) {
    form.addEventListener('submit', function (e) {
      // Let the confirm modal hold the first pass; no file = browser blocks.
      if (e.defaultPrevented || !input.files.length) return;
      e.preventDefault();
      var xhr = new XMLHttpRequest();
      xhr.open('POST', form.action, true);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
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
      xhr.addEventListener('load', function () {
        if (xhr.status >= 200 && xhr.status < 300) {
          hint.textContent = 'Upload complete.';
          window.location.href = xhr.responseURL || window.location.href;
          return;
        }
        if (xhr.status === 422) {
          showValidationErrors(xhr);
          return;
        }
        fallbackSubmit();
      });
      xhr.addEventListener('error', fallbackSubmit);
      xhr.addEventListener('timeout', fallbackSubmit);
      xhr.send(new FormData(form));
    });
  }
})();
