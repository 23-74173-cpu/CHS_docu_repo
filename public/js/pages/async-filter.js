/* Async list filtering (requests, committee submissions).
 * Loaded via dynamic import() only on pages that render
 * [data-async-filter] forms. Same pattern as document-filter.js, driven
 * entirely by attributes on the form so each list keeps its own
 * fragment name, region, and labels without duplicating this module:
 *
 *   <form method="GET" action="…" aria-controls="requestResults"
 *     data-async-filter data-fragment="request-results"
 *     data-results="[data-request-results]" data-label="Requests">
 *
 * Without fetch/DOMParser (or on any failure) the plain GET form, sort
 * links, and pagination keep working as full-page navigation.
 */
(function () {
  'use strict';

  // A results region inside .results-panel is display:contents (its toolbar joins
  // the search row) and cannot take focus; land on its result count instead.
  function focusRegion(region) {
    var target = region;
    if (window.getComputedStyle(region).display === 'contents') {
      target = region.querySelector('.list-count') || region;
      if (target !== region && !target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
    }
    target.focus({ preventScroll: true });
  }

  function initForm(form) {
    var regionId = form.getAttribute('aria-controls');
    var region = regionId ? document.getElementById(regionId) : null;
    if (!region || !window.fetch || !window.DOMParser) return;
    if (form.dataset.asyncReady) return;
    form.dataset.asyncReady = '1';

    var fragment = form.dataset.fragment;
    var resultsSelector = form.dataset.results;
    var label = form.dataset.label || 'Results';
    var errorClass = form.dataset.errorClass || 'request-results-error';
    if (!fragment || !resultsSelector) return;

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
        if (!control.name) return;
        // Hidden query controls (q, tab, overdue) must follow the URL too.
        // Only framework/proof controls are preserved.
        if (control.type === 'hidden' && (control.name.charAt(0) === '_' || control.hasAttribute('data-preserve'))) return;
        var value = params.get(control.name) || '';
        if (control.type === 'checkbox' || control.type === 'radio') {
          control.checked = params.getAll(control.name).includes(control.value);
        } else {
          control.value = value;
        }
      });
    }

    function clearError() {
      var error = region.querySelector('[data-async-error]');
      if (error) error.remove();
    }

    function showError(url) {
      clearError();
      var error = document.createElement('div');
      error.className = errorClass;
      error.setAttribute('data-async-error', '');
      error.setAttribute('role', 'alert');

      var message = document.createElement('span');
      message.textContent = label + ' could not be updated. Check your connection and try again.';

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
        window.notify.error(label + ' could not be updated', {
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
          'X-UIM-Fragment': fragment,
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
          // A portal swap or filter teardown may have detached this form and
          // its region while the request was in flight. Never push a stale URL.
          if (!form.isConnected || !region.isConnected || !document.contains(region)) return;
          try {
            if (new URL(form.action, window.location.href).pathname !== new URL(window.location.href).pathname) return;
          } catch (err) {
            return;
          }
          var parsed = new DOMParser().parseFromString(html, 'text/html');
          var nextRegion = parsed.getElementById(region.id);
          if (!nextRegion) throw new Error('Missing results fragment');

          nextRegion.setAttribute('aria-busy', 'false');
          region.replaceWith(nextRegion);
          region = nextRegion;
          renderedUrl = url;
          syncForm(url);

          if (options.history === 'push' && url !== normalizedUrl(window.location.href)) {
            window.history.pushState({ uimAsyncFilter: true }, '', url);
          } else if (options.history === 'replace') {
            window.history.replaceState({ uimAsyncFilter: true }, '', url);
          }

          document.dispatchEvent(new CustomEvent('uim:results-updated', { detail: { region: region, fragment: fragment } }));
          if (options.focus) focusRegion(region);
        })
        .catch(function (error) {
          if (error.name === 'AbortError' || sequence !== requestSequence || error.message === 'Redirected') return;
          showError(url);
        })
        .finally(function () {
          settleRequest(sequence);
        });
    }

    var onSubmit = function (event) {
      event.preventDefault();
      window.clearTimeout(debounceTimer);
      requestResults(urlFromForm(), { history: 'push', focus: false });
    };
    form.addEventListener('submit', onSubmit);

    var onChange = function (event) {
      if (!event.target.matches('select, input[type="date"], input[type="checkbox"]')) return;
      window.clearTimeout(debounceTimer);
      requestResults(urlFromForm(), { history: 'push', focus: false });
    };
    form.addEventListener('change', onChange);

    if (search) {
      var onSearchInput = function () {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(function () {
          requestResults(urlFromForm(), { history: 'push', focus: false });
        }, 320);
      };
      search.addEventListener('input', onSearchInput);
    }

    var onDocumentClick = function (event) {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var link = event.target.closest('[data-async-reset], ' + resultsSelector + ' a[href]');
      if (!link || !form.isConnected) return;

      var url = new URL(link.href, window.location.href);
      var action = new URL(form.action, window.location.href);
      if (url.origin !== action.origin || url.pathname !== action.pathname) return;

      event.preventDefault();
      window.clearTimeout(debounceTimer);
      requestResults(url.href, { history: 'push', focus: region.contains(link) });
    };
    document.addEventListener('click', onDocumentClick);

    var onPopState = function () {
      if (!form.isConnected) return;
      window.clearTimeout(debounceTimer);
      syncForm(window.location.href);
      requestResults(window.location.href, { history: 'none', focus: false, force: true });
    };
    window.addEventListener('popstate', onPopState);

    var instance = {
      form: form,
      region: function () { return region; },
      cleanup: function () {
        window.clearTimeout(debounceTimer);
        if (activeController) activeController.abort();
        form.removeEventListener('submit', onSubmit);
        form.removeEventListener('change', onChange);
        if (search && onSearchInput) search.removeEventListener('input', onSearchInput);
        document.removeEventListener('click', onDocumentClick);
        window.removeEventListener('popstate', onPopState);
        delete form.dataset.asyncReady;
        delete form.__uimAsyncFilterReady;
      },
    };
    form.__uimAsyncFilterReady = instance;
    instances.push(instance);
  }

  var instances = [];

  function init(scope) {
    (scope || document).querySelectorAll('[data-async-filter]').forEach(initForm);
  }

  function destroy(scope) {
    instances = instances.filter(function (instance) {
      var region = instance.region();
      if (scope !== instance.form && !scope.contains(instance.form) && !(region && scope.contains(region))) return true;
      instance.cleanup();
      return false;
    });
  }

  init(document);
  window.UIMAsyncFilter = { init: init, destroy: destroy };
})();
