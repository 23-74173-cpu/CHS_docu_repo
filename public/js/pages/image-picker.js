/* Themed file picker with live preview and client-side validation.
   Loaded via dynamic import() only on pages that render [data-image-picker].
   Progressive enhancement: without JS the native file input stays visible
   and fully usable; with JS the raw input is hidden behind a styled Browse
   control that shows filename/size, previews the selection, validates type
   and size, and enables the submit only for a valid file. Server-side
   validation always applies. Object URLs are revoked on clear, replace,
   submit, and pagehide. */
(function () {
  'use strict';

  var EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

  function formatSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1048576) return (bytes / 1024).toFixed(0) + ' KB';
    return (bytes / 1048576).toFixed(1) + ' MB';
  }

  function extensionOf(name) {
    var parts = String(name).split('.');
    return parts.length > 1 ? parts.pop().toLowerCase() : '';
  }

  function initPicker(root) {
    if (root.dataset.pickerReady) return;
    root.dataset.pickerReady = '1';

    var input = root.querySelector('input[type="file"]');
     var form = root.querySelector('.picker-form');
    var status = root.querySelector('[data-picker-status]');
    var feedback = root.querySelector('[data-picker-feedback]');
    var clearBtn = root.querySelector('[data-picker-clear]');
    var submitBtn = root.querySelector('[data-picker-submit]');
    var previewWrap = root.querySelector('[data-picker-preview-wrap]');
     if (!input) return;

    var previewImg = previewWrap ? previewWrap.querySelector('[data-picker-preview]') : null;
    var currentUrl = null;
    var maxKb = parseInt(root.getAttribute('data-max-kb') || '0', 10);

    root.classList.add('is-enhanced');

    function revoke() {
      if (currentUrl) {
        try { URL.revokeObjectURL(currentUrl); } catch (err) { /* ignore */ }
        currentUrl = null;
      }
    }

    function setStatus(text) {
      if (status) status.textContent = text;
    }

    function setFeedback(text, isError) {
      if (!feedback) return;
      if (!text) {
        feedback.hidden = true;
        feedback.textContent = '';
        feedback.classList.remove('is-error');
        return;
      }
      feedback.hidden = false;
      feedback.textContent = text;
      feedback.classList.toggle('is-error', !!isError);
    }

    function setSubmitEnabled(on) {
      if (submitBtn) submitBtn.disabled = !on;
      if (clearBtn) clearBtn.hidden = !hasSelection();
    }

    function hasSelection() {
      return !!(input.files && input.files.length);
    }

    function showPreview(file) {
      if (!previewImg || !previewWrap) return;
      revoke();
      currentUrl = URL.createObjectURL(file);
      var empty = previewWrap.querySelector('[data-picker-empty]');
      if (empty) empty.hidden = true;
      var current = previewWrap.querySelector('.picker-current');
      if (current) current.hidden = true;
      previewImg.hidden = false;
      previewImg.src = currentUrl;
    }

    function hidePreview() {
      if (!previewImg || !previewWrap) return;
      revoke();
      previewImg.hidden = true;
      previewImg.removeAttribute('src');
      var empty = previewWrap.querySelector('[data-picker-empty]');
      if (empty) empty.hidden = false;
      var current = previewWrap.querySelector('.picker-current');
      if (current) current.hidden = false;
    }

    function describe() {
      if (!hasSelection()) {
        setStatus('No file selected.');
        setFeedback('');
        hidePreview();
        setSubmitEnabled(false);
        return;
      }
      var file = input.files[0];
      var ext = extensionOf(file.name);
      if (EXTENSIONS.indexOf(ext) === -1) {
        setStatus(file.name + ' (' + formatSize(file.size) + ')');
        setFeedback('Unsupported format. Use JPG, PNG, or WebP.', true);
        hidePreview();
        setSubmitEnabled(false);
        return;
      }
      if (maxKb && file.size > maxKb * 1024) {
        setStatus(file.name + ' (' + formatSize(file.size) + ')');
        setFeedback('Too large: the limit is ' + Math.round(maxKb / 1024) + ' MB.', true);
        hidePreview();
        setSubmitEnabled(false);
        return;
      }
      setStatus(file.name + ' (' + formatSize(file.size) + ')');
      setFeedback('Ready to upload.', false);
      showPreview(file);
      setSubmitEnabled(true);
    }

    function clear(reason) {
      input.value = '';
      hidePreview();
      setStatus(reason === 'cleared' ? 'Selection cleared. No file selected.' : 'No file selected.');
      setFeedback('');
      setSubmitEnabled(false);
      input.focus();
    }

    input.addEventListener('change', describe);
    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        clear('cleared');
      });
    }
     if (form) form.addEventListener('submit', revoke);
    window.addEventListener('pagehide', revoke);

    // Start with submit disabled until a valid file is chosen.
    setSubmitEnabled(false);
    if (clearBtn) clearBtn.hidden = true;
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-image-picker]').forEach(initPicker);
  }

  init(document);

  // Dynamically added pickers (new member tabs, swapped content) opt in.
  window.UIMImagePicker = { init: init };
})();
