(function () {
  'use strict';

  /* Locations drawer (`folderLocations` in _folder-browser): desktop keeps the
     pane permanently visible; below 900px it collapses behind its summary.
     Keep this state here so a partial folder refresh cannot reopen a drawer
     the user just closed. Without JS, the server-rendered `open` attribute
     keeps all locations available. */
  var locationsMq = typeof window.matchMedia === 'function' ? window.matchMedia('(max-width:899px)') : null;
  var documentHistoryIndex = null;
  var documentHistoryMax = 0;
  var documentHistoryUrls = [];
  var documentViewStorageKey = 'documents-view';

  function validDocumentView(value) {
    return value === 'grid' || value === 'list' ? value : null;
  }

  function savedDocumentView() {
    var urlView = validDocumentView(new URL(window.location.href).searchParams.get('view'));
    if (urlView) return urlView;
    try {
      return validDocumentView(window.localStorage.getItem(documentViewStorageKey)) || 'grid';
    } catch (error) {
      return 'grid';
    }
  }

  function syncFolderLocations() {
    var box = document.getElementById('folderLocations');
    if (!box) return;
    if (!locationsMq) return;
    if (!locationsMq.matches) {
      if (box.classList.contains('uim-modal') && window.UIMModal) window.UIMModal.close(box, { immediate: true });
      box.classList.remove('uim-modal');
      box.querySelector('.folder-sidebar')?.classList.remove('uim-modal-panel');
      box.hidden = false;
      box.removeAttribute('role');
      box.removeAttribute('aria-modal');
      box.removeAttribute('aria-hidden');
      box.open = true;
      delete box.dataset.uimLocationsExpanded;
      return;
    }
    if (!window.UIMModal) return;
    box.classList.add('uim-modal');
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', 'Folder locations');
    box.querySelector('.folder-sidebar')?.classList.add('uim-modal-panel');
    if (!box.classList.contains('is-open')) {
      box.open = false;
      box.hidden = true;
      box.setAttribute('aria-hidden', 'true');
    }
  }

  document.addEventListener('click', function (event) {
    var opener = event.target.closest('[data-open-folder-locations]');
    if (!opener || !locationsMq || !locationsMq.matches || !window.UIMModal) return;
    var box = document.getElementById('folderLocations');
    if (!box) return;
    box.open = true;
    window.UIMModal.open(box, { trigger: opener, focus: '.folder-drawer-close' });
  });

  document.addEventListener('uim:modal-close', function (event) {
    if (event.target.id !== 'folderLocations') return;
    event.target.open = false;
    delete event.target.dataset.uimLocationsExpanded;
  });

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

  document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : null;
    document.querySelectorAll('.explorer-menu[open], .explorer-view-menu[open]').forEach(function (menu) {
      if (menu.matches('[data-view-menu]') && target?.closest('[data-document-filter-trigger]')) return;
      if (!target || !menu.contains(target)) menu.open = false;
    });
  });

  function positionFileMenu(menu) {
    if (!menu.open) return;
    var panel = menu.querySelector('.document-item-menu-popover, .explorer-menu-popover');
    var summary = menu.matches('[data-view-menu]') ? document.querySelector('[data-document-filter-trigger]:not([hidden])') || menu.querySelector('summary') : menu.querySelector('summary');
    if (!panel || !summary) return;
    var anchor = summary.getBoundingClientRect();
    var bounds = panel.getBoundingClientRect();
    var width = document.documentElement.clientWidth;
    var height = window.innerHeight;
    panel.style.right = 'auto';
    panel.style.left = Math.max(8, Math.min(anchor.right - bounds.width, width - bounds.width - 8)) + 'px';
    panel.style.top = Math.max(8, Math.min(anchor.bottom + 8, height - bounds.height - 8)) + 'px';
  }

  document.addEventListener('toggle', function (event) {
    var menu = event.target;
    if (!(menu instanceof Element) || !menu.matches('.layout--workspace .document-item-menu, .docs-workspace-v2 .explorer-menu, .docs-workspace-v2 .explorer-view-menu')) return;
    if (menu.open) {
      (menu.closest('.folder-workspace') || menu.closest('.layout--workspace')).querySelectorAll('.document-item-menu[open], .explorer-menu[open], .explorer-view-menu[open]').forEach(function (other) {
        if (other !== menu) other.open = false;
      });
    }
    var trigger = menu.querySelector('summary');
    if (trigger) {
      trigger.setAttribute('aria-expanded', menu.open ? 'true' : 'false');
      trigger.setAttribute('aria-haspopup', menu.matches('.explorer-view-menu') ? 'dialog' : 'menu');
    }
    if (menu.matches('[data-view-menu]')) document.querySelector('[data-document-filter-trigger]')?.setAttribute('aria-expanded', menu.open ? 'true' : 'false');
    positionFileMenu(menu);
  }, true);
  window.addEventListener('resize', function () {
    document.querySelectorAll('.layout--workspace .document-item-menu[open], .docs-workspace-v2 .explorer-menu[open], .docs-workspace-v2 .explorer-view-menu[open]').forEach(positionFileMenu);
  });
  document.addEventListener('scroll', function (event) {
    document.querySelectorAll('.layout--workspace .document-item-menu[open], .docs-workspace-v2 .explorer-menu[open], .docs-workspace-v2 .explorer-view-menu[open]').forEach(function (menu) {
      if (event.target instanceof Element && !menu.contains(event.target)) menu.open = false;
    });
  }, true);

  // Shared/Queue results live outside the folder pane, but use the same item menu.
  document.addEventListener('keydown', function (event) {
    var menu = event.target instanceof Element ? event.target.closest('.layout--workspace .document-item-menu') : null;
    if (!menu || menu.closest('[data-folder-workspace]')) return;
    if (event.key === 'Escape' && menu.open) {
      event.preventDefault();
      menu.open = false;
      menu.querySelector('summary')?.focus();
      return;
    }
    if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
    if (!menu.open && !event.target.closest('summary')) return;
    event.preventDefault();
    menu.open = true;
    positionFileMenu(menu);
    var actions = Array.from(menu.querySelectorAll('[role="menuitem"]')).filter(function (action) { return !action.disabled && action.getClientRects().length; });
    if (!actions.length) return;
    var index = actions.indexOf(document.activeElement);
    if (event.key === 'Home') index = 0;
    else if (event.key === 'End' || (index < 0 && event.key === 'ArrowUp')) index = actions.length - 1;
    else index = (index + (event.key === 'ArrowDown' ? 1 : -1) + actions.length) % actions.length;
    actions[index].focus();
  });

  function initExplorer(workspace) {
    if (!workspace || workspace.dataset.explorerReady) return;
    workspace.dataset.explorerReady = '1';
    var initialView = savedDocumentView();
    try {
      window.localStorage.setItem(documentViewStorageKey, initialView);
    } catch (error) {
      // Storage is optional; the URL remains authoritative.
    }
    var propertiesPanel = workspace.querySelector('[data-explorer-properties]');
    var propertiesFields = propertiesPanel && propertiesPanel.querySelector('[data-properties-fields]');
    var propertiesTitle = propertiesPanel && propertiesPanel.querySelector('[data-properties-title]');
    var propertiesClose = propertiesPanel && propertiesPanel.querySelector('[data-close-properties]');
    var selectionBar = workspace.querySelector('[data-explorer-selection]');
    var selectionAnnouncement = workspace.querySelector('[data-selection-announcement]');
    var selectedItems = new Set();
    var lastSelection = null;
    var historyBack = workspace.querySelector('[data-history-back]');
    var historyForward = workspace.querySelector('[data-history-forward]');
    var searchToggle = workspace.querySelector('[data-open-document-search]');
    var searchForm = workspace.querySelector('[data-document-search]');
    var searchInput = searchForm && searchForm.querySelector('input[type="search"]');
    var folderInfoRequest = null;
    var folderInfoSequence = 0;
    var folderInfoObserver = null;
    var folderInfoModal = document.querySelector('[data-folder-info-modal]');
    var folderInfoRoot = folderInfoModal && folderInfoModal.closest('.uim-modal');
    var breadcrumbs = workspace.querySelector('[data-explorer-breadcrumbs]');
    var pathBar = workspace.querySelector('[data-explorer-path-bar]');
    var sort = workspace.querySelector('[data-document-sort]');
    var filterMenu = workspace.querySelector('[data-view-menu]');
    var filterTrigger = document.querySelector('[data-document-filter-trigger]');
    if (filterMenu && filterTrigger) {
      filterTrigger.hidden = false;
      filterMenu.querySelector('summary').hidden = true;
      filterTrigger.onclick = function () { filterMenu.open = !filterMenu.open; };
      filterTrigger.onkeydown = function (event) {
        if (event.key === 'Escape') {
          event.preventDefault();
          filterMenu.open = false;
        } else if (event.key === 'ArrowDown') {
          event.preventDefault();
          filterMenu.open = true;
          filterMenu.querySelector('select, input, button, a[href]')?.focus();
        }
      };
    }
    var historyState = window.history.state || {};
    if (!historyState.uimDocuments || typeof historyState.uimDocumentsIndex !== 'number') {
      historyState = Object.assign({}, historyState, { uimDocuments: true, uimDocumentsIndex: 0 });
      window.history.replaceState(historyState, '', window.location.href);
    }
    if (documentHistoryIndex === null) {
      documentHistoryIndex = historyState.uimDocumentsIndex;
      documentHistoryMax = documentHistoryIndex;
    }
    documentHistoryUrls[documentHistoryIndex] = window.location.href;
    function syncHistoryButtons() {
      var state = window.history.state || {};
      if (typeof state.uimDocumentsIndex === 'number') {
        documentHistoryIndex = state.uimDocumentsIndex;
        documentHistoryMax = Math.max(documentHistoryMax, documentHistoryIndex);
      }
      if (historyBack) historyBack.disabled = documentHistoryIndex <= 0;
      if (historyForward) historyForward.disabled = documentHistoryIndex >= documentHistoryMax;
    }
    workspace.__uimSyncHistoryButtons = syncHistoryButtons;
    function syncExplorerView(view) {
      workspace.querySelectorAll('[data-document-view]').forEach(function (button) {
        var active = button.dataset.documentView === view;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      workspace.querySelectorAll('[data-document-grid]').forEach(function (grid) {
        grid.dataset.documentView = view;
      });
      workspace.querySelectorAll('[data-view-input]').forEach(function (input) { input.value = view; });
      workspace.querySelectorAll('[data-document-reset]').forEach(function (link) {
        var resetUrl = new URL(link.href, window.location.href);
        resetUrl.searchParams.set('view', view);
        link.href = resetUrl.href;
      });
    }
    workspace.__uimSyncView = syncExplorerView;
    function formatDate(value) {
      if (!value) return '';
      var date = new Date(value);
      if (isNaN(date.getTime())) return value;
      return date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
    }
    function showProperties(item, focusPanel) {
      if (!propertiesPanel || !propertiesFields || !item) return;
      var detailsButton = item.matches('[data-explorer-item]') && item.querySelector('[data-explorer-open-details]');
      if (detailsButton) {
        detailsButton.click();
        if (focusPanel) {
          var modal = document.getElementById(detailsButton.dataset.openModal || '');
          var detailsTab = modal && modal.querySelector('[data-doc-tab="details"]');
          if (detailsTab) detailsTab.focus({ preventScroll: true });
        }
        return;
      }
      if (!propertiesTitle) return;
      var folder = item.matches('[data-explorer-folder]');
      var fields = folder
        ? [['Type', item.dataset.folderType], ['Location', item.dataset.folderLocation], ['Scope', item.dataset.folderScope], ['Documents', item.dataset.folderCount], ['Created', formatDate(item.dataset.folderCreated)]]
        : [['Type', item.dataset.documentType], ['Size', item.dataset.documentSize], ['Committee', item.dataset.documentCommittee], ['Owner', item.dataset.documentOwner], ['Status', item.dataset.documentStatus], ['Version', item.dataset.documentVersion], ['Location', item.dataset.documentLocation], ['Created', formatDate(item.dataset.documentCreated)]];
      propertiesTitle.textContent = folder ? item.dataset.folderName : item.dataset.documentTitle;
      propertiesFields.replaceChildren();
      fields.forEach(function (field) {
        if (!field[1]) return;
        var row = document.createElement('div');
        var label = document.createElement('dt');
        var value = document.createElement('dd');
        label.textContent = field[0];
        value.textContent = field[1];
        row.append(label, value);
        propertiesFields.appendChild(row);
      });
      propertiesPanel.hidden = false;
      if (focusPanel) propertiesPanel.focus({ preventScroll: true });
    }

    function closeProperties() {
      if (!propertiesPanel) return;
      propertiesPanel.hidden = true;
      if (lastSelection && lastSelection.isConnected) lastSelection.focus();
    }

    function resetFolderInfo(title) {
      if (!folderInfoModal) return;
      folderInfoModal.querySelector('[data-folder-info-name]').textContent = title || 'Folder information';
      folderInfoModal.querySelector('[data-folder-info-path]').textContent = '';
      ['details', 'activity', 'actions', 'copy-status'].forEach(function (part) {
        folderInfoModal.querySelector('[data-folder-info-' + part + ']')?.replaceChildren();
      });
      var form = folderInfoModal.querySelector('[data-folder-info-delete]');
      if (form) {
        form.hidden = true;
        form.removeAttribute('action');
        delete form.dataset.confirmRecord;
        form.querySelector('fieldset').disabled = true;
        form.querySelectorAll('[data-actor-password]').forEach(function (input) { input.value = ''; });
        form.dispatchEvent(new Event('uim:clean', { bubbles: true }));
      }
      var retry = folderInfoModal.querySelector('[data-folder-info-retry]');
      if (retry) { retry.hidden = true; retry.onclick = null; }
      folderInfoModal.removeAttribute('aria-busy');
    }

    function cancelFolderInfo() {
      folderInfoSequence++;
      if (folderInfoRequest) folderInfoRequest.abort();
      folderInfoRequest = null;
      if (folderInfoObserver) folderInfoObserver.disconnect();
      folderInfoObserver = null;
    }
    function closeFolderInfo() { cancelFolderInfo(); resetFolderInfo(); }
    if (folderInfoRoot) folderInfoRoot.addEventListener('uim:modal-close', closeFolderInfo);
    workspace.__uimDisposeFolderInfo = function () {
      closeFolderInfo();
      folderInfoRoot?.removeEventListener('uim:modal-close', closeFolderInfo);
    };

    function renderFolderInfo(data, sequence) {
      if (!folderInfoModal) return;
      var name = folderInfoModal.querySelector('[data-folder-info-name]');
      var path = folderInfoModal.querySelector('[data-folder-info-path]');
      var details = folderInfoModal.querySelector('[data-folder-info-details]');
      var activity = folderInfoModal.querySelector('[data-folder-info-activity]');
      var actions = folderInfoModal.querySelector('[data-folder-info-actions]');
      if (name) name.textContent = data.name || 'Folder information';
      if (path) path.textContent = data.path || '—';
      if (details) {
        details.replaceChildren();
        [['Name', data.name], ['Location', data.location], ['Owner', data.owner], ['Access', data.access], ['Created', data.created], ['Last modified', data.modified], ['Items', (data.folders || 0) + ' folders, ' + (data.files || 0) + ' files'], ['Total size', data.size]].forEach(function (field) {
          var row = document.createElement('div');
          var label = document.createElement('dt');
          var value = document.createElement('dd');
          label.textContent = field[0];
          value.textContent = field[1] || '—';
          row.append(label, value);
          details.appendChild(row);
        });
      }
      if (activity) {
        activity.replaceChildren();
        if (!data.activity || !data.activity.length) {
          var empty = document.createElement('p');
          empty.className = 'muted';
          empty.textContent = 'No recent activity';
          activity.appendChild(empty);
        } else {
          var list = document.createElement('ol');
          list.className = 'ui-history';
          data.activity.forEach(function (event) {
            var item = document.createElement('li');
            item.innerHTML = '<strong></strong><span></span><time></time>';
            item.querySelector('strong').textContent = event.action || 'Activity';
            item.querySelector('span').textContent = (event.target || 'Folder') + ' · ' + (event.actor || 'Former member');
            item.querySelector('time').textContent = event.time || '—';
            list.appendChild(item);
          });
          activity.appendChild(list);
        }
      }
      if (actions) {
        actions.replaceChildren();
        var open = document.createElement('a');
        open.className = 'btn btn-small btn-primary';
        open.href = data.actions.open;
        open.textContent = 'Open';
        actions.appendChild(open);
        var copy = document.createElement('button');
        copy.type = 'button';
        copy.className = 'btn btn-small btn-outline';
        copy.textContent = 'Copy link';
        copy.addEventListener('click', async function () {
          var message;
          try {
            if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
            await navigator.clipboard.writeText(new URL(data.actions.open, window.location.href).href);
            message = 'Link copied.';
          } catch (error) {
            message = 'The link could not be copied. Use Open and copy the address from your browser.';
          }
          if (sequence === folderInfoSequence && folderInfoRoot.classList.contains('is-open')) {
            folderInfoModal.querySelector('[data-folder-info-copy-status]').textContent = message;
          }
        });
        actions.appendChild(copy);
        if (data.actions.share) {
          var share = document.createElement('a');
          share.className = 'btn btn-small btn-outline';
          share.href = data.actions.share;
          share.textContent = 'Manage access';
          actions.appendChild(share);
        }
        var form = folderInfoModal.querySelector('[data-folder-info-delete]');
        if (form && data.actions.delete) {
          form.action = data.actions.delete;
          form.dataset.confirmRecord = data.name;
          form.dataset.confirmMessage = data.personal
            ? 'Delete this folder and remove its personal document placements. The document files and other people’s access remain unchanged. This organization cannot be restored.'
            : 'Delete this folder permanently. It must have no child folders or documents, including archived documents. This cannot be undone.';
          form.querySelector('fieldset').disabled = false;
          form.hidden = false;
        }
      }
    }

    function openFolderInfo(button) {
      if (!folderInfoRoot || !button.dataset.infoUrl || !button.isConnected) return;
      cancelFolderInfo();
      folderInfoRequest = new AbortController();
      var sequence = folderInfoSequence;
      var signal = folderInfoRequest.signal;
      function current() {
        return sequence === folderInfoSequence && !signal.aborted && workspace.isConnected
          && button.isConnected && folderInfoRoot.isConnected && folderInfoRoot.classList.contains('is-open');
      }
      resetFolderInfo('Loading folder information…');
      folderInfoModal.setAttribute('aria-busy', 'true');
      var activity = folderInfoModal.querySelector('[data-folder-info-activity]');
      var retry = folderInfoModal.querySelector('[data-folder-info-retry]');
      if (activity) activity.textContent = 'Loading folder information…';
      if (retry) retry.hidden = true;
      window.UIMModal.open(folderInfoRoot.id, { trigger: button });
      folderInfoObserver = new MutationObserver(function () {
        if (!workspace.isConnected || !button.isConnected || !folderInfoRoot.isConnected) closeFolderInfo();
      });
      folderInfoObserver.observe(document.documentElement, { childList: true, subtree: true });
      fetch(button.dataset.infoUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: signal })
        .then(function (response) {
          if (!current()) return null;
          if (!response.ok || response.redirected) throw new Error('Folder information failed.');
          return response.json();
        })
        .then(function (data) {
          if (!current() || !data) return;
          renderFolderInfo(data, sequence);
          folderInfoModal.removeAttribute('aria-busy');
        })
        .catch(function (error) {
          if (error.name === 'AbortError' || !current()) return;
          resetFolderInfo();
          if (activity) activity.textContent = 'Folder information couldn’t be loaded. Retry.';
          if (retry) {
            retry.hidden = false;
            retry.onclick = function () { openFolderInfo(button); };
          }
        });
    }

    function setSelectedState(item, selected) {
      item.classList.toggle('is-selected', selected);
      item.dataset.selected = selected ? 'true' : 'false';
    }

    function selectionName(item) {
      return item.dataset.folderName
        || item.dataset.documentTitle
        || item.querySelector('.docList__name')?.textContent.trim()
        || '';
    }

    function syncSelection() {
      var count = selectedItems.size;
      if (!selectionBar) return;
      selectionBar.hidden = count === 0;
      var propertiesButton = selectionBar.querySelector('[data-selection-properties]');
      if (propertiesButton) propertiesButton.disabled = count !== 1;
      var propertiesAction = workspace.querySelector('[data-open-properties]');
      if (propertiesAction) propertiesAction.disabled = count !== 1;
      var label = selectionBar.querySelector('[data-selection-count]');
      if (label) label.textContent = count + (count === 1 ? ' item selected' : ' items selected');
      workspace.querySelectorAll('[data-explorer-item], [data-explorer-folder]').forEach(function (item) {
        var selected = selectedItems.has(item);
        setSelectedState(item, selected);
      });
      if (selectionAnnouncement && count > 0) {
        var names = Array.from(selectedItems).map(selectionName).filter(Boolean);
        var preview = names.slice(0, 3).join(', ');
        var more = Math.max(0, count - names.slice(0, 3).length);
        selectionAnnouncement.textContent = count+' '+(count === 1 ? 'item' : 'items')+' selected'
          +(preview ? ': '+preview : '')+(more ? ', and '+more+' more' : '')+'.';
        selectionAnnouncement.dataset.hasSelection = 'true';
      } else if (selectionAnnouncement && selectionAnnouncement.dataset.hasSelection === 'true') {
        selectionAnnouncement.textContent = 'Selection cleared.';
        delete selectionAnnouncement.dataset.hasSelection;
      }
    }

    function selectItem(item, additive) {
      if (!item) return;
      if (!additive) {
        selectedItems.forEach(function (selected) {
          setSelectedState(selected, false);
        });
        selectedItems.clear();
      }
      setSelectedState(item, true);
      selectedItems.add(item);
      lastSelection = item;
      syncSelection();
    }

    function bindItem(item) {
      if (item.dataset.explorerItemReady) return;
      item.dataset.explorerItemReady = '1';
      var isFolder = item.matches('[data-explorer-folder]');
      item.addEventListener('click', function (event) {
        if (!(event.target instanceof Element) || event.target.closest('button,form,input,select,textarea,summary,a[href]')) return;
        if (isFolder && !event.metaKey && !event.ctrlKey) {
          if (item.dataset.folderUrl) window.location.href = item.dataset.folderUrl;
          return;
        }
        if (event.metaKey || event.ctrlKey) {
          event.preventDefault();
          if (selectedItems.has(item)) {
            selectedItems.delete(item);
            setSelectedState(item, false);
            if (lastSelection === item) lastSelection = selectedItems.size ? Array.from(selectedItems).pop() : null;
          } else {
            selectItem(item, true);
          }
          lastSelection = item;
          syncSelection();
          return;
        }
        selectItem(item);
      });
      item.addEventListener('focus', function () {
        if (!selectedItems.has(item)) return;
        item.classList.add('is-selected');
      });
      item.addEventListener('keydown', function (event) {
        if (event.target !== item && event.target.closest('a, button, summary, input, select, textarea')) return;
        if (event.key === ' ') {
          event.preventDefault();
          selectItem(item);
          showProperties(item, true);
          return;
        }
        if (event.key === 'Enter') {
          event.preventDefault();
          if (isFolder) {
            var folderLink = item.matches('a[href]') ? item : item.querySelector('a[href]');
            if (folderLink) folderLink.click();
          } else {
            var detailButton = item.querySelector('[data-explorer-open-details]');
            if (detailButton) detailButton.click();
          }
        }
      });
      item.addEventListener('dblclick', function (event) {
        if (isFolder) return;
        event.preventDefault();
        var detailButton = item.querySelector('[data-explorer-open-details]');
        if (detailButton) detailButton.click();
      });
      item.addEventListener('contextmenu', function (event) {
        event.preventDefault();
        selectItem(item);
        var menu = item.querySelector('.document-item-menu');
        if (menu) {
          workspace.querySelectorAll('.document-item-menu[open]').forEach(function (openMenu) { openMenu.open = false; });
          menu.open = true;
          var summary = menu.querySelector('summary');
          if (summary) summary.focus({ preventScroll: true });
        } else {
          showProperties(item, true);
        }
      });
    }

    function bindExplorerItems(root) {
      var itemsRoot = root.matches && root.matches('[data-explorer-items]') ? root : root.querySelector('[data-explorer-items]');
      if (!itemsRoot) return;
      if (itemsRoot.matches('[data-explorer-item], [data-explorer-folder]')) bindItem(itemsRoot);
      itemsRoot.querySelectorAll('[data-explorer-item], [data-explorer-folder]').forEach(bindItem);
    }

    function setSearchOpen(open) {
      if (!searchForm || !breadcrumbs || !pathBar) return;
      var actionsMenu = pathBar.querySelector('[data-actions-menu]');
      if (open) {
        if (breadcrumbs.isConnected) breadcrumbs.remove();
        if (!searchForm.isConnected) pathBar.insertBefore(searchForm, actionsMenu);
        searchForm.hidden = false;
        if (searchInput) searchInput.focus();
        return;
      }

      if (searchForm.isConnected) searchForm.remove();
      searchForm.hidden = true;
      if (!breadcrumbs.isConnected) pathBar.insertBefore(breadcrumbs, actionsMenu);
      if (searchInput) searchInput.value = '';
      if (searchToggle) searchToggle.focus();
      if (window.location.search.indexOf('q=') !== -1) {
        requestResults(searchUrlFromForm(), { history: 'push', focus: false });
      }
    }

    function postForm(url, values) {
      var form = document.createElement('form');
      form.method = 'POST';
      form.action = url;
      var token = workspace.dataset.workspaceCsrf;
      if (token) values._token = token;
      Object.keys(values).forEach(function (name) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = values[name] == null ? '' : String(values[name]);
        form.appendChild(input);
      });
      document.body.appendChild(form);
      form.submit();
      form.remove();
    }

    function syncItemCount() {
      var countElement = workspace.querySelector('[data-explorer-status-count]');
      if (!countElement) return;
      if (!countElement.dataset.totalCount) {
        countElement.dataset.totalCount = String(workspace.querySelectorAll('[data-document-grid] [data-explorer-entry]').length);
      }
      var count = Number(countElement.dataset.totalCount || 0);
      countElement.textContent = count + (count === 1 ? ' item' : ' items');
    }
    workspace.__uimSyncItemCount = syncItemCount;

    workspace.addEventListener('dragstart', function (event) {
      var item = event.target instanceof Element ? event.target.closest('[data-explorer-entry][draggable="true"]') : null;
      if (!item || !event.dataTransfer) return;
      if (item.dataset.entryKind === 'document') {
        event.dataTransfer.setData('application/x-uim-document', item.dataset.documentId);
        event.dataTransfer.setData('application/x-uim-document-url', item.dataset.documentMoveUrl);
        event.dataTransfer.setData('application/x-uim-from-folder', item.dataset.fromFolderId || '');
      } else if (item.dataset.entryKind === 'folder') {
        event.dataTransfer.setData('application/x-uim-folder', item.dataset.folderId);
        event.dataTransfer.setData('application/x-uim-pin-url', item.dataset.pinUrl || '');
      }
      event.dataTransfer.effectAllowed = 'move';
    });

    workspace.addEventListener('dragover', function (event) {
      var target = event.target instanceof Element ? event.target.closest('[data-drop-target], [data-pinned-folders]') : null;
      if (!target || (target.matches('[data-drop-target]') && !target.dataset.dropTarget)) return;
      event.preventDefault();
      target.classList.add('is-drop-target');
    });

    workspace.addEventListener('dragleave', function (event) {
      var target = event.target instanceof Element ? event.target.closest('.is-drop-target') : null;
      if (target && !target.contains(event.relatedTarget)) target.classList.remove('is-drop-target');
    });

    workspace.addEventListener('drop', function (event) {
      var target = event.target instanceof Element ? event.target.closest('[data-drop-target], [data-pinned-folders]') : null;
      if (!target || !event.dataTransfer) return;
      event.preventDefault();
      target.classList.remove('is-drop-target');
      var folderId = event.dataTransfer.getData('application/x-uim-folder');
      if (target.matches('[data-pinned-folders]')) {
        var pinUrl = event.dataTransfer.getData('application/x-uim-pin-url');
        if (folderId && pinUrl) postForm(pinUrl, { return_folder: new URL(window.location.href).searchParams.get('folder') || '', tab: new URL(window.location.href).searchParams.get('tab') || '', view: new URL(window.location.href).searchParams.get('view') || 'grid' });
        return;
      }
      var destinationId = target.dataset.dropTarget;
      var documentId = event.dataTransfer.getData('application/x-uim-document');
      var documentUrl = event.dataTransfer.getData('application/x-uim-document-url');
      var fromFolderId = event.dataTransfer.getData('application/x-uim-from-folder');
      var targetFolder = destinationId && workspace.querySelector('[data-folder-id="' + CSS.escape(destinationId) + '"]');
      if (documentId && documentUrl) {
        var draggedDocument = workspace.querySelector('[data-document-id="' + CSS.escape(documentId) + '"]');
        if (!draggedDocument || !targetFolder || draggedDocument.dataset.documentDropAllowed !== 'true') {
          if (window.notify) window.notify.error('This document cannot be moved to that folder.');
          return;
        }
        postForm(documentUrl, { folder_id: destinationId, from_folder_id: fromFolderId, tab: new URL(window.location.href).searchParams.get('tab') || '', view: new URL(window.location.href).searchParams.get('view') || 'grid' });
        return;
      }
      if (folderId) {
        var draggedFolder = workspace.querySelector('[data-folder-id="' + CSS.escape(folderId) + '"]');
        var moveUrl = draggedFolder && draggedFolder.dataset.folderMoveUrl;
        var targetId = target.dataset.dropTarget;
        if (moveUrl && targetId) {
          postForm(moveUrl, { parent_id: targetId, updated_at: draggedFolder.dataset.folderUpdatedAt || '', tab: new URL(window.location.href).searchParams.get('tab') || '', view: new URL(window.location.href).searchParams.get('view') || 'grid' });
        } else if (window.notify) {
          window.notify.error('This folder cannot be moved to that location.');
        }
      }
    });

    workspace.addEventListener('keydown', function (event) {
      if ((event.key !== 'm' && event.key !== 'M') || event.altKey || event.ctrlKey || event.metaKey) return;
      var selected = Array.from(selectedItems);
      if (selected.length !== 1) return;
      var folder = selected[0];
      if (!folder.matches('[data-explorer-folder][data-folder-move-url]') || !folder.dataset.folderMoveUrl) return;
      var moveButton = workspace.querySelector('[data-open-modal="folderMoveModal"]');
      if (!moveButton) return;
      event.preventDefault();
      moveButton.click();
    });

    if (searchForm && searchInput) {
      if (pathBar) {
        pathBar.addEventListener('click', function (event) {
          var target = event.target instanceof Element ? event.target : null;
          if (target && target.closest('a,button,input,details')) return;
          setSearchOpen(true);
        });
      }
      searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          event.preventDefault();
          setSearchOpen(false);
        }
      });
    }

    function syncSelectAll() {
      var action = workspace.querySelector('[data-select-all]');
      if (action) action.disabled = !workspace.querySelector('[data-explorer-items] [data-explorer-item], [data-explorer-items] [data-explorer-folder]');
    }

    function closeMenu(menu) {
      if (!menu) return;
      var hadFocus = menu.contains(document.activeElement);
      menu.open = false;
      var summary = menu.matches('[data-view-menu]') && filterTrigger ? filterTrigger : menu.querySelector('summary');
      if (hadFocus && summary) summary.focus();
    }

    workspace.querySelectorAll('.explorer-actions-menu').forEach(function (menu) {
      var panel = menu.querySelector('.explorer-menu-popover');
      if (!panel) return;
      panel.setAttribute('role', 'menu');
      panel.setAttribute('aria-label', 'Location actions');
      panel.querySelectorAll('button, a[href]').forEach(function (action) { action.setAttribute('role', 'menuitem'); });
      menu.querySelector('summary')?.setAttribute('aria-haspopup', 'menu');
    });
    var viewPanel = workspace.querySelector('[data-view-menu] .explorer-menu-popover');
    if (viewPanel) {
      viewPanel.setAttribute('role', 'dialog');
      viewPanel.setAttribute('aria-label', 'View options and filters');
    }

    workspace.addEventListener('click', function (event) {
      var target = event.target instanceof Element ? event.target : null;
      workspace.querySelectorAll('.document-item-menu[open]').forEach(function (menu) {
        if (target && menu.contains(target)) return;
        menu.open = false;
      });
    });

    if (propertiesClose && !propertiesClose.dataset.ready) {
      propertiesClose.dataset.ready = '1';
      propertiesClose.addEventListener('click', closeProperties);
    }

    if (propertiesPanel && !propertiesPanel.dataset.ready) {
      propertiesPanel.dataset.ready = '1';
      propertiesPanel.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeProperties();
      });
    }

    bindExplorerItems(workspace);
    syncItemCount();
    function afterResultsRefresh(refreshedRegion) {
      bindExplorerItems(refreshedRegion);
      syncItemCount();
      selectedItems.forEach(function (item) {
        if (!item.isConnected) selectedItems.delete(item);
      });
      if (lastSelection && !lastSelection.isConnected) lastSelection = selectedItems.size ? Array.from(selectedItems).pop() : null;
      syncSelection();
      syncSelectAll();
    }
    workspace.__uimAfterResultsRefresh = afterResultsRefresh;
    syncSelectAll();

    if (workspace && typeof workspace.__uimSyncHistoryButtons === 'function') {
      workspace.__uimSyncHistoryButtons();
    }

    function bindSort(control) {
      if (!control || control.dataset.sortReady) return;
      control.dataset.sortReady = '1';
      control.addEventListener('change', function () {
        if (!control.value) return;
        var selected = new URL(control.value, window.location.href);
        var current = new URL(window.location.href);
        ['folder', 'tab', 'q', 'type', 'committee', 'uploader', 'status', 'archived'].forEach(function (key) {
          if (current.searchParams.has(key)) selected.searchParams.set(key, current.searchParams.get(key));
          else selected.searchParams.delete(key);
        });
        selected.searchParams.delete('page');
        var activeGrid = workspace.querySelector('[data-document-grid]');
        if (activeGrid) selected.searchParams.set('view', activeGrid.dataset.documentView || 'grid');
        window.location.assign(selected.href);
      });
    }
    bindSort(sort);

    if (!workspace.dataset.controlsReady) {
      workspace.dataset.controlsReady = '1';
      workspace.addEventListener('click', function (event) {
        var target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        if (target.closest('[data-open-modal]')) {
          closeMenu(target.closest('details'));
        }

        if (target.closest('.document-item-menu summary, .explorer-actions-menu summary')) {
          var itemMenu = target.closest('details');
          window.setTimeout(function () {
            if (!itemMenu.open) return;
            var firstAction = Array.from(itemMenu.querySelectorAll('[role="menuitem"]')).find(function (action) { return !action.disabled && action.getClientRects().length; });
            if (firstAction) firstAction.focus();
          }, 0);
        }

        if (target.closest('[data-select-all]')) {
          workspace.querySelectorAll('[data-explorer-items] [data-explorer-item], [data-explorer-items] [data-explorer-folder]').forEach(function (item) {
            setSelectedState(item, true);
            selectedItems.add(item);
            lastSelection = item;
          });
          closeMenu(workspace.querySelector('.explorer-actions-menu'));
          syncSelection();
          syncSelectAll();
          return;
        }

        var infoButton = target.closest('[data-folder-info]');
        if (infoButton) {
          event.preventDefault();
          event.stopPropagation();
          if (infoButton.dataset.folderInfo === 'true') openFolderInfo(infoButton);
          else if (infoButton.dataset.infoModal && window.UIMModal) window.UIMModal.open(infoButton.dataset.infoModal, { trigger: infoButton });
          return;
        }

        if (target.closest('[data-history-back]')) {
          if (documentHistoryIndex > 0) {
            var backIndex = documentHistoryIndex - 1;
            var backUrl = documentHistoryUrls[backIndex];
            if (backUrl) {
              documentHistoryIndex = backIndex;
              window.history.replaceState(Object.assign({}, window.history.state || {}, {
                uimDocuments: true,
                uimDocumentsIndex: backIndex,
              }), '', backUrl);
              var backForm = workspace.querySelector('[data-document-filter]');
              if (backForm && typeof backForm.__uimRequestResults === 'function') {
                backForm.__uimRequestResults(backUrl, { history: 'replace', focus: true, force: true });
              }
            } else {
              window.history.back();
            }
          }
          return;
        }
        if (target.closest('[data-history-forward]')) {
          if (documentHistoryIndex < documentHistoryMax) {
            var forwardIndex = documentHistoryIndex + 1;
            var forwardUrl = documentHistoryUrls[forwardIndex];
            if (forwardUrl) {
              documentHistoryIndex = forwardIndex;
              window.history.replaceState(Object.assign({}, window.history.state || {}, {
                uimDocuments: true,
                uimDocumentsIndex: forwardIndex,
              }), '', forwardUrl);
              var forwardForm = workspace.querySelector('[data-document-filter]');
              if (forwardForm && typeof forwardForm.__uimRequestResults === 'function') {
                forwardForm.__uimRequestResults(forwardUrl, { history: 'replace', focus: true, force: true });
              }
            } else {
              window.history.forward();
            }
          }
          return;
        }

        var viewButton = target.closest('button[data-document-view]');
        if (viewButton) {
          var view = viewButton.dataset.documentView;
          if (view !== 'grid' && view !== 'list') return;
          var currentView = workspace.querySelector('[data-document-grid]')?.dataset.documentView || initialView;
          if (view === currentView) {
            closeMenu(viewButton.closest('details'));
            return;
          }
          var nextUrl = new URL(window.location.href);
          nextUrl.searchParams.set('view', view);
          nextUrl.searchParams.delete('page');
          try {
            window.localStorage.setItem(documentViewStorageKey, view);
          } catch (error) {
            // Storage is optional; the URL remains authoritative.
          }
          closeMenu(viewButton.closest('details'));
          window.location.assign(nextUrl.href);
          return;
        }

        if (target.closest('[data-open-document-filters]')) {
          var filterPanel = workspace.querySelector('[data-document-filter-panel]');
          if (filterPanel) {
            var openingFilters = filterPanel.hidden;
            filterPanel.hidden = !openingFilters;
            var searchPopover = workspace.querySelector('[data-document-search-panel]');
            if (openingFilters && searchPopover) searchPopover.hidden = true;
            if (openingFilters) {
              var firstFilter = filterPanel.querySelector('select, input');
              if (firstFilter) firstFilter.focus();
            }
          }
          closeMenu(target.closest('.explorer-menu'));
        } else if (target.closest('[data-close-document-filters]')) {
          var filters = workspace.querySelector('[data-document-filter-panel]');
          if (filters) filters.hidden = true;
          var filterTrigger = workspace.querySelector('[data-open-document-filters]');
          if (filterTrigger) filterTrigger.focus();
        } else if (target.closest('[data-open-document-search]')) {
          searchToggle = target.closest('[data-open-document-search]');
          var opening = !(searchForm && searchForm.isConnected && !searchForm.hidden);
          // On narrow screens the toggle sits in the modal Locations drawer while the search field
          // opens in the path bar behind it; close the drawer first so the field is usable.
          var drawer = searchToggle.closest('#folderLocations.uim-modal.is-open');
          if (opening && drawer && window.UIMModal) window.UIMModal.close(drawer, { immediate: true });
          setSearchOpen(opening);
          var filterPopover = workspace.querySelector('[data-document-filter-panel]');
          if (filterPopover) filterPopover.hidden = true;
          closeMenu(workspace.querySelector('.explorer-actions-menu'));
        } else if (target.closest('[data-close-document-search]')) {
          setSearchOpen(false);
        } else if (target.closest('[data-workspace-refresh]')) {
          closeMenu(target.closest('details'));
          var refreshForm = workspace.querySelector('[data-document-filter]');
          var refreshRequest = refreshForm && refreshForm.__uimRequestResults;
          if (refreshRequest) refreshRequest(window.location.href, { history: 'none', focus: false, force: true });
          else window.location.reload();
        } else if (target.closest('[data-copy-location]')) {
          closeMenu(target.closest('details'));
          var location = window.location.href;
          var crumbs = workspace.querySelectorAll('.folder-breadcrumbs li');
          if (crumbs.length) {
            location = Array.prototype.map.call(crumbs, function (crumb) {
              return crumb.textContent.trim();
            }).filter(Boolean).join(' / ');
          }
          if (!navigator.clipboard || !navigator.clipboard.writeText) {
            if (window.notify) window.notify.error('Clipboard access is unavailable');
            return;
          }
          navigator.clipboard.writeText(location).then(function () {
            if (window.notify) window.notify.success('Location copied');
          }).catch(function () {
            if (window.notify) window.notify.error('Location could not be copied');
          });
        } else if (target.closest('[data-open-properties]')) {
          closeMenu(workspace.querySelector('.explorer-actions-menu'));
          if (selectedItems.size === 1) showProperties(lastSelection, true);
          else if (window.notify) window.notify.info('Select one item to view its properties');
        } else if (target.closest('[data-selection-properties]')) {
          if (selectedItems.size === 1) showProperties(lastSelection, true);
          if (selectedItems.size !== 1 && window.notify) window.notify.info('Select one item to view its properties');
          closeMenu(workspace.querySelector('.explorer-actions-menu'));
        } else if (target.closest('[data-selection-clear]')) {
          var returnFocus = lastSelection;
          selectedItems.forEach(function (item) {
            setSelectedState(item, false);
          });
          selectedItems.clear();
          lastSelection = null;
          syncSelection();
          syncSelectAll();
          if (returnFocus && returnFocus.isConnected) returnFocus.focus();
        }
      });

      workspace.addEventListener('change', function (event) {
        var target = event.target;
        if (!(target instanceof Element) || !target.matches('[data-icon-size]')) return;
        var iconSize = target.value;
        if (!['small', 'normal', 'large'].includes(iconSize)) return;
        workspace.dataset.iconSize = iconSize;
        document.cookie = 'uim_document_icon_size=' + encodeURIComponent(iconSize) + ';path=/;max-age=31536000;samesite=lax';
      });

      workspace.addEventListener('keydown', function (event) {
        if (event.key === 'ContextMenu' || (event.shiftKey && event.key === 'F10')) {
          var focusedItem = event.target instanceof Element ? event.target.closest('[data-explorer-item], [data-explorer-folder]') : null;
          if (focusedItem) {
            event.preventDefault();
            focusedItem.dispatchEvent(new MouseEvent('contextmenu', { bubbles: true, cancelable: true, view: window }));
          }
        }
        if (!event.ctrlKey && !event.metaKey) return;
        if (event.key.toLowerCase() !== 'a' || (event.target instanceof Element && event.target.matches('input,textarea,select,[contenteditable=true],button,[role=button]'))) return;
        event.preventDefault();
        workspace.querySelectorAll('[data-explorer-items] [data-explorer-item], [data-explorer-items] [data-explorer-folder]').forEach(function (item) {
          setSelectedState(item, true);
          selectedItems.add(item);
          lastSelection = item;
        });
        syncSelection();
        syncSelectAll();
      });

      workspace.addEventListener('keydown', function (event) {
        var activeMenu = event.target instanceof Element ? event.target.closest('.document-item-menu, .explorer-actions-menu') : null;
        if (activeMenu && event.target.closest('summary') && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
          event.preventDefault();
          activeMenu.open = true;
          positionFileMenu(activeMenu);
          var choices = Array.from(activeMenu.querySelectorAll('[role="menuitem"]')).filter(function (action) { return !action.disabled && action.getClientRects().length; });
          if (choices.length) choices[event.key === 'ArrowUp' ? choices.length - 1 : 0].focus();
          return;
        }
        if (activeMenu && !activeMenu.open) activeMenu = null;
        if (activeMenu && ['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
          var actions = Array.from(activeMenu.querySelectorAll('[role="menuitem"]')).filter(function (action) { return !action.disabled && action.getClientRects().length; });
          var index = actions.indexOf(document.activeElement);
          if (actions.length) {
            event.preventDefault();
            if (event.key === 'Home') index = 0;
            else if (event.key === 'End') index = actions.length - 1;
            else index = (index + (event.key === 'ArrowDown' ? 1 : -1) + actions.length) % actions.length;
            actions[index].focus();
          }
        }
        if (event.key === 'Escape') {
          workspace.querySelectorAll('.document-item-menu[open]').forEach(closeMenu);
        }
        if (event.key !== 'Escape') return;
        workspace.querySelectorAll('.explorer-menu[open], .explorer-view-menu[open]').forEach(function (menu) {
          closeMenu(menu);
        });
        workspace.querySelectorAll('[data-document-filter-panel], [data-document-search-panel]').forEach(function (panel) {
          panel.hidden = true;
        });
        if (searchForm && !searchForm.hidden) setSearchOpen(false);
        workspace.querySelectorAll('.explorer-menu[open], .explorer-view-menu[open]').forEach(function (menu) { menu.open = false; });
      });
    }
  }

  function initForm(form) {
    if (!form || form.dataset.filterReady || !window.fetch || !window.DOMParser) return;
    var regionId = form.getAttribute('aria-controls');
    var workspace = form.closest('[data-folder-workspace]');
    var region = workspace
      ? workspace.querySelector('[data-document-results]')
      : (regionId ? document.getElementById(regionId) : document.querySelector('[data-document-results]'));
    if (!region && regionId) region = document.getElementById(regionId);
    if (workspace && (!region || !workspace.contains(region))) return;
    if (!region) return;
    form.dataset.filterReady = '1';
    var searchForm = workspace && workspace.querySelector('[data-document-search]');
    var searchInput = searchForm && searchForm.querySelector('input[type="search"]');
    var searchTimer = null;
    var debounceTimer = null;
    var activeController = null;
    var requestSequence = 0;
    var pendingUrl = null;
    var renderedUrl = normalizedUrl(window.location.href);
    if (workspace && workspace.querySelector('[data-document-grid]')) {
      var initialUrl = new URL(window.location.href);
      initialUrl.searchParams.set('view', workspace.querySelector('[data-document-grid]').dataset.documentView || 'grid');
      renderedUrl = normalizedUrl(initialUrl.href);
    }
    var progressTimer = null;

    function normalizedUrl(value) {
      var url = new URL(value, window.location.href);
      url.hash = '';
      return url.href;
    }

    function urlFromForm() {
      var url = new URL(form.action, window.location.href);
      var currentUrl = new URL(window.location.href);
      var formKeys = new Set();
      Array.prototype.forEach.call(form.elements, function (control) {
        if (control.name) formKeys.add(control.name);
      });
      new FormData(form).forEach(function (value, name) {
        var text = String(value).trim();
        if (!text) return;
        if (name === 'view') url.searchParams.set(name, text);
        else url.searchParams.append(name, text);
      });
      var activeFileView = form.closest('[data-folder-workspace]')?.querySelector('[data-document-grid]');
      if (activeFileView) url.searchParams.set('view', activeFileView.dataset.documentView || 'grid');
      ['folder', 'tab', 'view', 'sort', 'dir', 'archived', 'committee', 'uploader', 'status', 'type'].forEach(function (key) {
        if (formKeys.has(key) || url.searchParams.has(key) || !currentUrl.searchParams.has(key)) return;
        url.searchParams.set(key, currentUrl.searchParams.get(key));
      });
      if (searchInput) {
        var typed = searchInput.value.trim();
        if (typed) url.searchParams.set('q', typed);
        else url.searchParams.delete('q');
      }
      url.searchParams.delete('page');
      return url.href;
    }

    function syncForm(url) {
      var params = new URL(url, window.location.href).searchParams;
      Array.prototype.forEach.call(form.elements, function (control) {
        if (!control.name) return;
        var value = params.get(control.name) || '';
        if (control.type === 'hidden') {
          control.value = value;
          return;
        }
        if (control.type === 'checkbox' || control.type === 'radio') {
          control.checked = params.getAll(control.name).includes(control.value);
        } else {
          control.value = value;
        }
      });
      if (searchForm) {
        searchForm.querySelectorAll('input[type="hidden"]').forEach(function (control) {
          control.value = params.get(control.name) || '';
        });
      }
      if (searchInput && document.activeElement !== searchInput) searchInput.value = params.get('q') || '';
    }

    function clearError() {
      var error = region.querySelector('[data-document-error]');
      if (error) error.remove();
    }

    function showError(url, status) {
      clearError();
      var error = document.createElement('div');
      error.className = 'document-results-error';
      error.setAttribute('data-document-error', '');
      error.setAttribute('role', 'alert');

      var message = document.createElement('span');
      var messages = {
        401: 'Sign in again to view this location.',
        403: 'You no longer have access to this location.',
        404: 'This location is unavailable. It has not been shown as an empty folder.',
        409: 'This location changed. Reload it before continuing.',
        413: 'This request exceeds the server limit. Reduce the search or filters.',
        419: 'Your session expired. Sign in again to continue.',
        429: 'Too many requests. Wait before reloading this view.',
      };
      message.textContent = (messages[status] || 'Documents are unavailable. Check your connection or reload later.')
        + ' The previous results have not been refreshed.';

      var retry = document.createElement('button');
      retry.type = 'button';
      retry.className = 'btn btn-small btn-outline';
      retry.textContent = 'Reload view';
      retry.addEventListener('click', function () {
        requestResults(url, { history: 'none', focus: false, force: true });
      });

      error.appendChild(message);
      error.appendChild(retry);
      region.insertBefore(error, region.firstChild ? region.firstChild.nextSibling : null);
    }

    function syncWorkspaceLinks(nextUrl) {
      if (!workspace) return;
      var current = new URL(nextUrl, window.location.href);
      var currentFolder = current.searchParams.get('folder');
      var currentTab = current.searchParams.get('tab');
      var nextGrid = workspace.querySelector('[data-document-results] [data-document-grid]');
      var view = nextGrid
        ? nextGrid.dataset.documentView || 'grid'
        : (current.searchParams.get('view') === 'list' ? 'list' : 'grid');
      workspace.querySelectorAll('.folder-nav a[href], .folder-tree a[href], .folder-breadcrumbs a[href]').forEach(function (link) {
        if (link.closest('.folder-nav')) return;
        var linkUrl = new URL(link.href, window.location.href);
        if (linkUrl.origin !== current.origin || linkUrl.pathname !== current.pathname) return;
        var targetFolder = linkUrl.searchParams.get('folder');
        var active = (targetFolder || 'all') === (currentFolder || 'all');
        link.classList.toggle('is-active', active);
        if (active) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
        if (currentTab) linkUrl.searchParams.set('tab', currentTab);
        linkUrl.searchParams.set('view', view);
        link.href = linkUrl.href;
      });
      if (typeof workspace.__uimSyncView === 'function') workspace.__uimSyncView(view);
      workspace.querySelectorAll('[data-document-filter] input[name="folder"], [data-page-search] input[name="folder"]').forEach(function (input) {
        if (currentFolder) input.value = currentFolder;
        else if (input.closest('[data-folder-workspace]')) input.remove();
        else input.value = '';
      });
    }

    function bindResultLinks() {
      if (!workspace || workspace.dataset.resultLinksReady) return;
      workspace.dataset.resultLinksReady = '1';
      workspace.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var target = event.target instanceof Element ? event.target : null;
        var link = target && target.closest('[data-document-reset], [data-document-results] a[href]');
        if (!link || !link.isConnected || link.target || link.hasAttribute('download')) return;
        var destination = new URL(link.href, window.location.href);
        if (destination.origin !== window.location.origin) return;
        if (workspace && workspace.querySelector('[data-explorer-folder-chrome]')) return;
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        requestResults(destination.href, { history: 'push', focus: link.closest('[data-document-results]') === region });
      });
    }

    function settleRequest(sequence) {
      if (sequence !== requestSequence) return;
      pendingUrl = null;
      region.setAttribute('aria-busy', 'false');
      region.classList.remove('is-loading');
      if (progressTimer) window.clearTimeout(progressTimer);
      progressTimer = null;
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
      if (progressTimer) window.clearTimeout(progressTimer);
      progressTimer = window.setTimeout(function () {
        if (sequence === requestSequence) {
          region.classList.add('is-loading');
        }
      }, 160);
      var requestRegion = region;
      var requestHeaders = {
        Accept: 'text/html',
        'X-Requested-With': 'XMLHttpRequest',
      };
      var folderWorkspaceRequest = Boolean(workspace && workspace.querySelector('[data-explorer-folder-chrome]'));
      if (!folderWorkspaceRequest) requestHeaders['X-UIM-Fragment'] = 'document-results';

      fetch(url, {
        credentials: 'same-origin',
        headers: requestHeaders,
        signal: activeController.signal,
      })
      .then(function (response) {
        if (response.redirected) {
          window.location.assign(response.url);
          return { redirected: true };
        }
        if (!response.ok) {
          var failure = new Error('Documents response unavailable');
          failure.status = response.status;
          throw failure;
        }
        return response.text();
      })
      .then(function (html) {
        if (html && html.redirected) return;
        if (sequence !== requestSequence) return;
        var parsed = new DOMParser().parseFromString(html || '', 'text/html');
        var nextRegion = parsed.querySelector('[data-document-results]');
        if (!nextRegion) throw new Error('Documents response unavailable');

        nextRegion.setAttribute('aria-busy', 'false');
        requestRegion.replaceWith(nextRegion);
        region = nextRegion;
        if (workspace && typeof workspace.__uimAfterResultsRefresh === 'function') workspace.__uimAfterResultsRefresh(region);
        if (workspace && typeof workspace.__uimSyncItemCount === 'function') {
          var countElement = workspace.querySelector('[data-explorer-status-count]');
          if (countElement) {
            var nextCount = nextRegion.querySelector('[data-explorer-status-count]');
            if (nextCount) countElement.dataset.totalCount = nextCount.dataset.totalCount || '0';
          }
          workspace.__uimSyncItemCount();
        }
        region.classList.remove('is-loading');
        renderedUrl = url;
        syncForm(url);
        syncWorkspaceLinks(url);

        if (options.history === 'push' && url !== normalizedUrl(window.location.href)) {
          if (documentHistoryIndex === null) documentHistoryIndex = 0;
          documentHistoryIndex += 1;
          documentHistoryMax = documentHistoryIndex;
          documentHistoryUrls[documentHistoryIndex] = url;
          window.history.pushState(Object.assign({}, window.history.state || {}, {
            uimDocuments: true,
            uimDocumentsIndex: documentHistoryIndex,
          }), '', url);
        } else if (options.history === 'replace') {
          window.history.replaceState(Object.assign({}, window.history.state || {}, { uimDocuments: true }), '', url);
        }
        if (workspace && typeof workspace.__uimSyncHistoryButtons === 'function') {
          workspace.__uimSyncHistoryButtons();
        }

        if (options.focus) region.focus({ preventScroll: true });
      })
      .catch(function (error) {
        if (error.name === 'AbortError' || sequence !== requestSequence) return;
        showError(url, error.status);
      })
      .finally(function () {
        settleRequest(sequence);
      });
    }
    form.__uimRequestResults = requestResults;
    bindResultLinks();

      form.addEventListener('submit', function (event) {
      event.preventDefault();
      window.clearTimeout(debounceTimer);
      var submitUrl = new URL(urlFromForm());
      var activeGrid = workspace && workspace.querySelector('[data-document-grid]');
      if (activeGrid) submitUrl.searchParams.set('view', activeGrid.dataset.documentView || 'grid');
      requestResults(submitUrl.href, { history: 'push', focus: false });
    });

    form.addEventListener('change', function (event) {
      if (!event.target.matches('select')) return;
      window.clearTimeout(debounceTimer);
      var changeUrl = new URL(urlFromForm());
      var activeGrid = workspace && workspace.querySelector('[data-document-grid]');
      if (activeGrid) changeUrl.searchParams.set('view', activeGrid.dataset.documentView || 'grid');
      requestResults(changeUrl.href, { history: 'push', focus: false });
    });

    function searchUrlFromForm() {
      var url = new URL(searchForm.action, window.location.href);
      var current = new URL(window.location.href);
      ['folder', 'tab', 'view', 'sort', 'dir', 'archived', 'committee', 'uploader', 'status', 'type'].forEach(function (key) {
        if (current.searchParams.has(key)) url.searchParams.set(key, current.searchParams.get(key));
        else url.searchParams.delete(key);
      });
      var value = searchInput ? searchInput.value.trim() : '';
      if (value) url.searchParams.set('q', value);
      else url.searchParams.delete('q');
      var activeGrid = workspace && workspace.querySelector('[data-document-grid]');
      if (activeGrid) url.searchParams.set('view', activeGrid.dataset.documentView || 'grid');
      url.searchParams.delete('page');
      return url.href;
    }

    function submitSearch() {
      if (!searchForm) return;
      window.clearTimeout(searchTimer);
      requestResults(searchUrlFromForm(), { history: 'push', focus: false });
    }

    if (searchForm && !searchForm.dataset.searchReady) {
      searchForm.dataset.searchReady = '1';
      if (searchInput) {
        searchInput.addEventListener('input', function () {
          window.clearTimeout(searchTimer);
          searchTimer = window.setTimeout(submitSearch, 320);
        });
      }
      searchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        submitSearch();
      });
    }

    if (workspace && !workspace.dataset.folderNavigationReady) {
      workspace.dataset.folderNavigationReady = '1';
      workspace.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var target = event.target instanceof Element ? event.target : null;
        var link = target && target.closest('.folder-nav a[href], .folder-tree a[href], .folder-breadcrumbs a[href], .folder-grid a[href]');
        if (!link || link.target || link.hasAttribute('download')) return;
        var destination = new URL(link.href, window.location.href);
        if (destination.origin !== window.location.origin) return;
        event.preventDefault();
        var activeGrid = workspace.querySelector('[data-document-grid]');
        if (activeGrid) destination.searchParams.set('view', activeGrid.dataset.documentView || 'grid');
        var current = new URL(window.location.href);
        // Sidebar destinations already declare their scope and retained filters.
        // Do not carry Shared/Trash state into Home or committee locations.
        if (!link.closest('.folder-nav')) {
          ['tab', 'q', 'type', 'committee', 'uploader', 'status', 'archived', 'sort', 'dir'].forEach(function (key) {
            if (!destination.searchParams.has(key) && current.searchParams.has(key)) {
              destination.searchParams.set(key, current.searchParams.get(key));
            }
          });
        }
        destination.searchParams.delete('page');
        window.location.assign(destination.href);
      });
    }

  }

  function init(scope) {
    syncFolderLocations();
    var explorerScope = scope || document;
    if (explorerScope.matches && explorerScope.matches('[data-folder-workspace]')) initExplorer(explorerScope);
    explorerScope.querySelectorAll('[data-folder-workspace]').forEach(initExplorer);
    explorerScope.querySelectorAll('[data-document-filter]').forEach(initForm);
    explorerScope.querySelectorAll('[data-folder-workspace]').forEach(function (workspace) {
      if (!workspace.dataset.iconSize) {
        var iconSize = document.cookie.split('; ').find(function (cookie) { return cookie.indexOf('uim_document_icon_size=') === 0; });
        iconSize = iconSize ? decodeURIComponent(iconSize.split('=').slice(1).join('=')) : '';
        if (['small', 'normal', 'large'].includes(iconSize)) workspace.dataset.iconSize = iconSize;
        var sizeSelect = workspace.querySelector('[data-icon-size]');
        if (sizeSelect && ['small', 'normal', 'large'].includes(iconSize)) sizeSelect.value = iconSize;
      }
    });
    var existingWorkspace = explorerScope.matches && explorerScope.matches('[data-folder-workspace]')
      ? explorerScope
      : explorerScope.querySelector('[data-folder-workspace]');
    var sharedOrQueue = existingWorkspace && existingWorkspace.querySelector('.document-filter-popover [data-document-filter]');
    if (sharedOrQueue && !sharedOrQueue.dataset.filterReady) initForm(sharedOrQueue);
  }

  init(document);
  window.addEventListener('popstate', function () {
    var state = window.history.state || {};
    if (typeof state.uimDocumentsIndex === 'number') {
      documentHistoryIndex = state.uimDocumentsIndex;
      documentHistoryMax = Math.max(documentHistoryMax, documentHistoryIndex);
    } else {
      documentHistoryIndex = 0;
    }
    documentHistoryMax = Math.max(documentHistoryMax, documentHistoryIndex);
    document.querySelectorAll('[data-folder-workspace]').forEach(function (workspace) {
      if (typeof workspace.__uimSyncHistoryButtons === 'function') workspace.__uimSyncHistoryButtons();
      var filter = workspace.querySelector('[data-document-filter]');
      var request = filter && filter.__uimRequestResults;
      if (!request) return;
      var targetUrl = new URL(window.location.href);
      targetUrl.hash = '';
      if (filter.querySelector('input[name="q"]')) filter.querySelector('input[name="q"]').value = targetUrl.searchParams.get('q') || '';
      filter.querySelectorAll('select[name]').forEach(function (select) {
        select.value = targetUrl.searchParams.get(select.name) || '';
      });
      if (typeof workspace.__uimSyncView === 'function') {
        workspace.__uimSyncView(targetUrl.searchParams.get('view') === 'list' ? 'list' : 'grid');
      }
      request(targetUrl.href, { history: 'none', focus: false, force: true });
    });
  });
  function destroy(scope) {
    if (scope.matches?.('[data-folder-workspace]')) scope.__uimDisposeFolderInfo?.();
    scope.querySelectorAll('[data-folder-workspace]').forEach(function (workspace) { workspace.__uimDisposeFolderInfo?.(); });
  }
  window.UIMDocumentFilter = { init: init, destroy: destroy, syncFolderLocations: syncFolderLocations };
})();
