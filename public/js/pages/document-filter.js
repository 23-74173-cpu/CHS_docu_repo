(function () {
  'use strict';

  function initForm(form) {
    if (!form || form.dataset.filterReady || !window.fetch || !window.DOMParser) return;
    var regionId = form.getAttribute('aria-controls');
    var region = regionId ? document.getElementById(regionId) : document.querySelector('[data-document-results]');
    if (!region) return;
    form.dataset.filterReady = '1';

  var search = form.querySelector('input[type="search"]');
  var debounceTimer = null;
  var activeController = null;
  var requestSequence = 0;
  var pendingUrl = null;
  var renderedUrl = normalizedUrl(window.location.href);

  function normalizedUrl(value) {
    var url = new URL(value, window.location.href);
    url.hash = '';
    return url.href;
  }

  function urlFromForm() {
    var url = new URL(form.action, window.location.href);
    new FormData(form).forEach(function (value, name) {
      var text = String(value).trim();
      if (text) url.searchParams.append(name, text);
    });
    url.searchParams.delete('page');
    return url.href;
  }

  function syncForm(url) {
    var params = new URL(url, window.location.href).searchParams;
    Array.prototype.forEach.call(form.elements, function (control) {
      if (!control.name || control.type === 'hidden') return;
      var value = params.get(control.name) || '';
      if (control.type === 'checkbox' || control.type === 'radio') {
        control.checked = params.getAll(control.name).includes(control.value);
      } else {
        control.value = value;
      }
    });
  }

  function clearError() {
    var error = region.querySelector('[data-document-error]');
    if (error) error.remove();
  }

  function showError(url) {
    clearError();
    var error = document.createElement('div');
    error.className = 'document-results-error';
    error.setAttribute('data-document-error', '');
    error.setAttribute('role', 'alert');

    var message = document.createElement('span');
    message.textContent = 'Documents could not be updated. Check your connection and try again.';

    var retry = document.createElement('button');
    retry.type = 'button';
    retry.className = 'btn btn-small btn-outline';
    retry.textContent = 'Retry';
    retry.addEventListener('click', function () {
      requestResults(url, { history: 'none', focus: false, force: true });
    });

    error.appendChild(message);
    error.appendChild(retry);
    region.insertBefore(error, region.firstChild.nextSibling);
    if (window.notify) {
      window.notify.error('Documents could not be updated', {
        message: 'Check your connection and try again.',
        action: { label: 'Retry', onClick: function () { retry.click(); } }
      });
    }
  }

  function settleRequest(sequence) {
    if (sequence !== requestSequence) return;
    pendingUrl = null;
    region.setAttribute('aria-busy', 'false');
  }

  function requestResults(value, options) {
    var url = normalizedUrl(value);
    options = options || {};

    if (!options.force && (url === pendingUrl || url === renderedUrl)) return;

    if (activeController) activeController.abort();
    activeController = new AbortController();
    var sequence = ++requestSequence;
    pendingUrl = url;
    clearError();
    region.setAttribute('aria-busy', 'true');

    fetch(url, {
      credentials: 'same-origin',
      headers: {
        Accept: 'text/html',
        'X-Requested-With': 'XMLHttpRequest',
        'X-UIM-Fragment': 'document-results',
      },
      signal: activeController.signal,
    })
      .then(function (response) {
        if (response.redirected) {
          window.location.assign(response.url);
          throw new Error('Redirected');
        }
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.text();
      })
      .then(function (html) {
        if (sequence !== requestSequence) return;
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        var nextRegion = parsed.querySelector('[data-document-results]');
        if (!nextRegion) throw new Error('Missing document results fragment');

        nextRegion.setAttribute('aria-busy', 'false');
        region.replaceWith(nextRegion);
        region = nextRegion;
        renderedUrl = url;
        syncForm(url);

        if (options.history === 'push' && url !== normalizedUrl(window.location.href)) {
          window.history.pushState({ uimDocuments: true }, '', url);
        } else if (options.history === 'replace') {
          window.history.replaceState({ uimDocuments: true }, '', url);
        }

        document.dispatchEvent(new CustomEvent('uim:documents-updated', { detail: { region: region } }));
        if (options.focus) region.focus({ preventScroll: true });
      })
      .catch(function (error) {
        if (error.name === 'AbortError' || sequence !== requestSequence || error.message === 'Redirected') return;
        showError(url);
      })
      .finally(function () {
        settleRequest(sequence);
      });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    window.clearTimeout(debounceTimer);
    requestResults(urlFromForm(), { history: 'push', focus: false });
  });

  form.addEventListener('change', function (event) {
    if (!event.target.matches('select')) return;
    window.clearTimeout(debounceTimer);
    requestResults(urlFromForm(), { history: 'push', focus: false });
  });

  if (search) {
    search.addEventListener('input', function () {
      window.clearTimeout(debounceTimer);
      debounceTimer = window.setTimeout(function () {
        requestResults(urlFromForm(), { history: 'push', focus: false });
      }, 320);
    });
  }

  document.addEventListener('click', function (event) {
    if (!form.isConnected) return;
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    var link = event.target.closest('[data-document-reset], [data-document-results] a[href]');
    if (!link || !region.contains(link)) return;

    var url = new URL(link.href, window.location.href);
    var action = new URL(form.action, window.location.href);
    if (url.origin !== action.origin || url.pathname !== action.pathname) return;

    event.preventDefault();
    window.clearTimeout(debounceTimer);
    requestResults(url.href, { history: 'push', focus: region.contains(link) });
  });

  window.addEventListener('popstate', function () {
    if (!form.isConnected) return;
    window.clearTimeout(debounceTimer);
    syncForm(window.location.href);
    requestResults(window.location.href, { history: 'none', focus: false, force: true });
  });
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-document-filter]').forEach(initForm);
  }

  init(document);
  window.UIMDocumentFilter = { init: init };
})();
