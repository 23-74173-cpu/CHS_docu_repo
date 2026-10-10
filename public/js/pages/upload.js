/* Document upload dropzone. Loaded via dynamic import() only on pages
   that render #dropzone. (Extracted from the upload-modal inline script;
   no behavior change. XHR progress lands in Phase 3.) */
(function () {
  'use strict';
  var zone = document.getElementById('dropzone');
  var input = document.getElementById('up-file');
  var text = document.getElementById('dropzoneText');
  var hint = document.getElementById('fileHint');
  var submit = document.getElementById('uploadSubmit');
  if (!zone || !input) return;
  var MAX_KB = parseInt(zone.getAttribute('data-max-kb') || '0', 10);
  function describe() {
    if (!input.files.length) {
      text.textContent = 'Drag a file here or click to choose';
      hint.textContent = '';
      submit.disabled = false;
      return;
    }
    var f = input.files[0];
    var mb = (f.size / 1048576).toFixed(1);
    text.textContent = f.name + ' (' + mb + ' MB)';
    if (MAX_KB && f.size > MAX_KB * 1024) {
      hint.textContent = 'Too large: the limit is ' + Math.round(MAX_KB / 1024) + ' MB.';
      hint.style.color = 'var(--danger)';
      submit.disabled = true;
    } else {
      hint.textContent = 'Ready to upload.';
      hint.style.color = '';
      submit.disabled = false;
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
})();
