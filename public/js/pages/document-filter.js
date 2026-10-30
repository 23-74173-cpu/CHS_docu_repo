(function () {
  'use strict';

  /* Locations drawer (`folderLocations` in _folder-browser): desktop keeps the
     pane permanently visible; below 900px it collapses behind its summary.
     Keep this state here so a partial folder refresh cannot reopen a drawer
     the user just closed. Without JS, the server-rendered `open` attribute
     keeps all locations available. */
  var locationsMq = typeof window.matchMedia === 'function' ? window.matchMedia('(max-width:899px)') : null;

  function syncFolderLocations() {
    var box = document.getElementById('folderLocations');
    if (!box) return;
    if (!locationsMq) return;
    if (!locationsMq.matches) {
      box.open = true;
      delete box.dataset.uimLocationsExpanded;
      return;
    }
    box.open = box.dataset.uimLocationsExpanded === '1';
  }

  if (locationsMq) {
    if (typeof locationsMq.addEventListener === 'function') {
      locationsMq.addEventListener('change', syncFolderLocations);
    } else if (typeof locationsMq.addListener === 'function') {
      locationsMq.addListener(syncFolderLocations);
    }
  }

  document.addEventListener('toggle', function (event) {
    if (!event.target || event.target.id !== 'folderLocations' || !locationsMq || !locationsMq.matches) return;
    if (event.target.open) event.target.dataset.uimLocationsExpanded = '1';
    else delete event.target.dataset.uimLocationsExpanded;
  }, true);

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
  var folderScrollKey = 'uim-folder-scroll:' + window.location.pathname;

  function normalizedUrl(value) {
    var url = new URL(value, window.location.href);
    url.hash = '';
    return url.href;
  }

  function setActiveFolder(target) {
    var links = document.querySelectorAll('[data-folder-workspace] .folder-nav a, [data-folder-workspace] .folder-tree a');
    links.forEach(function (item) {
      var href = new URL(item.href, window.location.href);
      var folder = href.searchParams.get('folder') || 'all';
      var active = folder === target;
      item.classList.toggle('is-active', active);
      if (active) item.setAttribute('aria-current', 'page');
      else item.removeAttribute('aria-current');
    });
  }

  function syncFolderLocation(value) {
    var folder = new URL(value, window.location.href).searchParams.get('folder') || 'all';
    document.querySelectorAll('[data-document-filter] input[name="folder"], [data-page-search] input[name="folder"]').forEach(function (input) {
      input.value = folder;
    });
    document.querySelectorAll('[data-link-tabs] a[href], [data-document-filter] a[data-document-reset]').forEach(function (link) {
      var url = new URL(link.href, window.location.href);
      if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) return;
      url.searchParams.set('folder', folder);
      link.href = url.href;
    });
  }

  function replaceModalFromResponse(parsed, id) {
    var current = document.getElementById(id);
    var next = parsed.getElementById(id);
    if (!current && !next) return;
    var replacement = next ? document.importNode(next, true) : null;
    if (current && replacement) current.replaceWith(replacement);
    else if (current) current.remove();
    else document.body.appendChild(replacement);
  }

  function refreshFolderModals(parsed) {
    ['uploadModal', 'folderCreateModal', 'folderRenameModal', 'folderMoveModal'].forEach(function (id) {
      replaceModalFromResponse(parsed, id);
    });
  }

  function urlFromForm() {
    var url = new URL(form.action, window.location.href);
    new FormData(form).forEach(function (value, name) {
      var text = String(value).trim();
      if (text) url.searchParams.append(name, text);
    });
    var activeViewTab = document.querySelector('[data-view-tabs] [data-editor-tab][aria-selected="true"]');
    if (activeViewTab) url.searchParams.set('view', activeViewTab.getAttribute('data-editor-tab'));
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
    if (!link) {
      link = event.target.closest('[data-folder-workspace] a[href]');
      var folderWorkspace = document.querySelector('[data-folder-workspace]');
      if (!link || !folderWorkspace || !folderWorkspace.contains(link)) return;
      if (!link.closest('.folder-nav, .folder-tree, .folder-breadcrumbs, .folder-grid')) return;
      if (link.target || link.hasAttribute('download')) return;

      var folderUrl = new URL(link.href, window.location.href);
      if (folderUrl.origin !== window.location.origin || folderUrl.pathname !== window.location.pathname) return;

      event.preventDefault();
      // Files-app behavior: choosing a location from the collapsed mobile
      // drawer hides it so the chosen content owns the viewport (the server
      // renders the new folder into [data-folder-content] below).
      var drawer = link.closest('#folderLocations');
      if (drawer && drawer.open && locationsMq && locationsMq.matches) drawer.open = false;
      var folderContent = folderWorkspace.querySelector('[data-folder-content]');
      var target = folderUrl.searchParams.get('folder') || 'all';
      var currentUrl = window.location.href;
      var currentTarget = new URL(currentUrl).searchParams.get('folder') || 'all';
      var state = { uimFolder: true, url: folderUrl.href, target: target, scrollY: window.scrollY };
      window.history.replaceState(Object.assign({}, window.history.state || {}, {
        uimFolder: true,
        url: currentUrl,
        target: currentTarget,
        scrollY: window.scrollY,
      }), '', currentUrl);
      folderUrl.searchParams.delete('_folder_scroll');
      folderUrl.searchParams.delete('_folder_partial');
      if (folderContent) folderContent.setAttribute('aria-busy', 'true');
      fetch(folderUrl.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (response) {
          if (!response.ok) throw new Error('HTTP ' + response.status);
          return response.text();
        })
        .then(function (html) {
          var parsed = new DOMParser().parseFromString(html, 'text/html');
          var nextWorkspace = parsed.querySelector('[data-folder-workspace]');
          var nextContent = nextWorkspace && nextWorkspace.querySelector('[data-folder-content]');
          if (!nextWorkspace || !nextContent || !folderContent || !folderContent.isConnected) throw new Error('Missing folder content');
          folderContent.replaceWith(nextContent);
          folderContent = nextContent;
          // The fetched page has `open` for no-JS fallback. Reapply the
          // breakpoint default after each partial folder navigation.
          syncFolderLocations();
          refreshFolderModals(parsed);
          window.history.pushState(state, '', folderUrl.href);
          setActiveFolder(target);
          syncFolderLocation(folderUrl.href);
          document.dispatchEvent(new CustomEvent('uim:documents-updated', { detail: { region: nextContent } }));
        })
        .catch(function () {
          folderUrl.searchParams.delete('_folder_partial');
          folderUrl.searchParams.set('_folder_scroll', '1');
          try { sessionStorage.setItem(folderScrollKey, String(window.scrollY)); } catch (error) {}
          window.location.assign(folderUrl.href);
        })
        .finally(function () {
          if (folderContent && folderContent.isConnected) folderContent.removeAttribute('aria-busy');
        });
      return;
    }
    if (!link || !region.contains(link)) return;
    if (link.closest('.folder-workspace')) return;

    var url = new URL(link.href, window.location.href);
    var action = new URL(form.action, window.location.href);
    if (url.origin !== action.origin || url.pathname !== action.pathname) return;

    event.preventDefault();
    window.clearTimeout(debounceTimer);
    requestResults(url.href, { history: 'push', focus: region.contains(link) });
  });

  window.addEventListener('popstate', function () {
    if (window.history.state && window.history.state.uimFolder) {
      var targetUrl = window.history.state.url || window.location.href;
      var targetId = window.history.state.target || new URL(targetUrl, window.location.href).searchParams.get('folder') || 'all';
      fetch(targetUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (response) { if (!response.ok) throw new Error('HTTP ' + response.status); return response.text(); })
        .then(function (html) {
          var parsed = new DOMParser().parseFromString(html, 'text/html');
          var nextContent = parsed.querySelector('[data-folder-content]');
          var currentContent = document.querySelector('[data-folder-content]');
          if (!nextContent || !currentContent) return;
          currentContent.replaceWith(nextContent);
          refreshFolderModals(parsed);
          syncFolderLocations();
          document.dispatchEvent(new CustomEvent('uim:documents-updated', { detail: { region: nextContent } }));
          setActiveFolder(targetId);
          syncFolderLocation(targetUrl);
          window.scrollTo(0, Number(window.history.state.scrollY) || 0);
        });
      return;
    }
    if (!form.isConnected) return;
    window.clearTimeout(debounceTimer);
    syncForm(window.location.href);
    requestResults(window.location.href, { history: 'none', focus: false, force: true });
  });

  window.addEventListener('pageshow', function () {
    var url = new URL(window.location.href);
    if (url.searchParams.get('_folder_scroll') !== '1') return;
    url.searchParams.delete('_folder_scroll');
    window.history.replaceState(window.history.state, '', url.href);
    var savedScroll = null;
    try {
      savedScroll = sessionStorage.getItem(folderScrollKey);
      sessionStorage.removeItem(folderScrollKey);
    } catch (error) {}
    if (savedScroll !== null) window.scrollTo(0, Number(savedScroll) || 0);
  });
  }

  function init(scope) {
    syncFolderLocations();
    (scope || document).querySelectorAll('[data-document-filter]').forEach(initForm);
  }

  init(document);
  window.UIMDocumentFilter = { init: init, syncFolderLocations: syncFolderLocations };
})();
