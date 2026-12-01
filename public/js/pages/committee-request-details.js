/* Request dossier enhancement. UIMModal alone owns dialog focus/lock/cleanup. */
(() => {
  'use strict';

  const states = new WeakMap();
  const activeViewers = new Set();
  const previewTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];

  function clearPreview(viewer) {
    const state = states.get(viewer);
    if (state) {
      state.controller.abort();
      if (state.blob) URL.revokeObjectURL(state.blob);
    }
    viewer.querySelector('[data-file-content]')?.replaceChildren();
    viewer.querySelector('[role="tabpanel"]')?.removeAttribute('aria-busy');
    states.delete(viewer);
    activeViewers.delete(viewer);
  }

  function zoom(viewer, value) {
    const state = states.get(viewer);
    const label = viewer.querySelector('[data-file-zoom-label]');
    if (!state || !label) return;
    state.zoom = Math.max(0.5, Math.min(3, value));
    const content = viewer.querySelector('[data-file-content]');
    content.style.width = `${state.zoom * 100}%`;
    content.style.setProperty('--preview-zoom', state.zoom);
    viewer.querySelector('[data-file-zoom-label]').value = `${Math.round(state.zoom * 100)}%`;
    viewer.querySelector('[data-file-zoom="out"]').disabled = !state.previewable || state.zoom <= 0.5;
    viewer.querySelector('[data-file-zoom="in"]').disabled = !state.previewable || state.zoom >= 3;
    viewer.querySelector('[data-file-zoom="reset"]').disabled = !state.previewable;
  }

  async function selectFile(tab) {
    if (!tab.isConnected) return;
    const viewer = tab.closest('[data-request-viewer]');
    clearPreview(viewer);
    const state = { controller: new AbortController(), zoom: 1, blob: null, previewable: false };
    states.set(viewer, state);
    activeViewers.add(viewer);
    const message = viewer.querySelector('[data-file-message]');
    const panel = viewer.querySelector('[role="tabpanel"]');
    const content = viewer.querySelector('[data-file-content]');
    viewer.querySelectorAll('[data-request-file-tab]').forEach(button => {
      button.setAttribute('aria-selected', String(button === tab));
      button.tabIndex = button === tab ? 0 : -1;
    });
    panel.setAttribute('aria-labelledby', tab.id);
    viewer.querySelector('[data-file-caption]').textContent = `${tab.dataset.fileName} · ${tab.dataset.fileSize}`;
    for (const [selector, url] of [['[data-file-open]', tab.dataset.fileUrl], ['[data-file-download]', tab.dataset.downloadUrl]]) {
      const link = viewer.querySelector(selector);
      if (!link) continue;
      link.hidden = !url;
      if (url) link.href = url;
      else link.removeAttribute('href');
    }
    viewer.querySelector('[data-file-scroll]').scrollTo(0, 0);
    message.hidden = false;
    message.textContent = 'Loading document…';
    zoom(viewer, 1);
    if (!tab.dataset.fileUrl) {
      message.textContent = `This file was unavailable during import. Ask the requester for a replacement.${tab.dataset.fileReference ? ' Supporting reference: ' + tab.dataset.fileReference : ''}`;
      return;
    }
    // Unsupported formats show a fallback without fetching file bytes.
    if (!previewTypes.includes(tab.dataset.fileMime)) {
      message.textContent = 'Preview is not available for this file type.';
      return;
    }
    panel.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(tab.dataset.fileUrl, { credentials: 'same-origin', signal: state.controller.signal, headers: { Accept: tab.dataset.fileMime } });
      if (states.get(viewer) !== state || !viewer.isConnected) return;
      if (!response.ok || response.redirected) throw new Error('File unavailable');
      const type = (response.headers.get('Content-Type') || '').split(';')[0];
      if (!previewTypes.includes(type)) throw new Error('Unsupported preview');
      const blob = await response.blob();
      if (states.get(viewer) !== state || !viewer.isConnected) return;
      state.blob = URL.createObjectURL(blob);
      const element = document.createElement(type === 'application/pdf' ? 'iframe' : 'img');
      if (element.tagName === 'IFRAME') {
        element.title = `Preview of ${tab.dataset.fileName}`;
        element.src = state.blob;
      } else {
        element.alt = `Preview of ${tab.dataset.fileName}`;
        element.src = state.blob;
        element.addEventListener('error', () => {
          if (states.get(viewer) !== state) return;
          content.replaceChildren();
          state.previewable = false;
          zoom(viewer, 1);
          message.textContent = 'The image could not be displayed. Try reopening the request.';
          message.hidden = false;
        }, { once: true });
      }
      content.append(element);
      message.hidden = true;
      state.previewable = true;
      zoom(viewer, 1);
    } catch (error) {
      if (error.name !== 'AbortError' && states.get(viewer) === state && viewer.isConnected) {
        message.textContent = 'This file could not be loaded. It may be missing, or your session or access may have changed. Try reopening the request.';
      }
    } finally {
      if (!viewer.isConnected) clearPreview(viewer);
      else if (states.get(viewer) === state) panel.removeAttribute('aria-busy');
    }
  }

  document.addEventListener('uim:modal-open', event => {
    if (!event.target.matches('[data-request-details-modal]')) return;
    event.target.querySelector('.cr-modal-body').scrollTop = 0;
    const viewer = event.target.querySelector('[data-request-viewer]');
    const first = viewer?.querySelector('[data-request-file-tab]');
    if (first && !viewer.closest('[data-doc-panel][hidden]')) selectFile(first);
  });
  document.addEventListener('uim:tab-switch', event => {
    if (event.detail?.name !== 'attachments') return;
    const modal = event.target.closest('[data-request-details-modal]');
    const viewer = modal?.querySelector('[data-request-viewer]');
    const first = viewer?.querySelector('[data-request-file-tab]');
    if (first && !states.has(viewer)) selectFile(first);
  });
  function init(scope) {
    activeViewers.forEach(viewer => { if (!viewer.isConnected) clearPreview(viewer); });
    const modals = [...(scope?.matches?.('[data-request-details-modal]') ? [scope] : []), ...(scope || document).querySelectorAll('[data-request-details-modal]')];
    modals.filter(modal => modal.classList.contains('is-open')).forEach(modal => {
      const viewer = modal.querySelector('[data-request-viewer]');
      const first = viewer?.querySelector('[data-request-file-tab]');
      if (first && !states.has(viewer) && !viewer.closest('[data-doc-panel][hidden]')) selectFile(first);
    });
  }
  function destroy(scope) {
    activeViewers.forEach(viewer => {
      if (!viewer.isConnected || scope === viewer || scope.contains(viewer)) clearPreview(viewer);
    });
  }
  document.addEventListener('uim:results-updated', () => init(document));
  new MutationObserver(mutations => {
    if (activeViewers.size && mutations.some(mutation => mutation.removedNodes.length)) {
      activeViewers.forEach(viewer => { if (!viewer.isConnected) clearPreview(viewer); });
    }
  }).observe(document.documentElement, { childList: true, subtree: true });
  document.addEventListener('uim:modal-close', event => {
    if (!event.target.matches('[data-request-details-modal]')) return;
    const viewer = event.target.querySelector('[data-request-viewer]');
    if (viewer) clearPreview(viewer);
  });
  document.addEventListener('click', event => {
    const tab = event.target.closest('[data-request-file-tab]');
    if (tab) { selectFile(tab); return; }
    const card = event.target.closest('[data-request-card]');
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (card && !event.target.closest('button, a, input, select, textarea, label, summary, form, [role="button"], [contenteditable]') && !window.getSelection()?.toString()) {
      const opener = card.querySelector('[data-open-modal]');
      window.UIMModal?.open(card.dataset.requestCard, { trigger: opener, focus: '[data-close-modal].cr-close' });
    }
  });
  document.addEventListener('keydown', event => {
    if (!event.target.matches('[data-request-file-tab]')) return;
    const tabs = [...event.target.closest('[role="tablist"]').querySelectorAll('[role="tab"]')];
    let index = tabs.indexOf(event.target);
    if (event.key === 'ArrowRight') index = (index + 1) % tabs.length;
    else if (event.key === 'ArrowLeft') index = (index - 1 + tabs.length) % tabs.length;
    else if (event.key === 'Home') index = 0;
    else if (event.key === 'End') index = tabs.length - 1;
    else return;
    event.preventDefault();
    tabs[index].focus();
    selectFile(tabs[index]);
  });
  window.addEventListener('pagehide', () => document.querySelectorAll('[data-request-viewer]').forEach(clearPreview));
  document.documentElement.dataset.requestDetailsReady = 'true';
  window.UIMCommitteeRequestDetails = { init, destroy };
  init(document);
})();
