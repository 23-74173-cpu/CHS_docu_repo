/* Bounded scroll guidance. Modal/submission/focus ownership stays in UIMModal.
   Custom regions opt in with [data-scroll-discovery] + [data-scroll-region]. */
(function () {
  'use strict';
  if (window.UIMScrollDiscovery) return;
  var records = new Map();
  var sequence = 0;
  var roots = '.uim-modal:not(#uimConfirmModal):not(#workspaceNavModal):not(#folderLocations),[data-scroll-discovery]';
  var regions = '.uim-modal-body,[data-doc-panel],.document-modal-panel-content,.folder-info-modal-content,.document-info-disclosure,[data-scroll-region]';
  var motion = window.matchMedia('(prefers-reduced-motion: reduce)');

  function mount(root) {
    if (root.closest('[hidden]')) return;
    if (records.has(root)) { records.get(root).start(); return; }
    var host = root.matches('.uim-modal') ? root.querySelector('.uim-modal-panel:not(.workspace-nav-panel)') : root;
    if (!host) return;
    var rail = document.createElement('div');
    rail.className = 'ui-scroll-discovery';
    rail.hidden = true;
    var button = document.createElement('button');
    button.type = 'button';
    button.dataset.scrollMore = '';
    var label = root.getAttribute('data-scroll-label') || 'More below';
    button.setAttribute('aria-label', label + ': scroll down to see more content');
    button.innerHTML = '<span>More below</span><svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>';
    button.querySelector('span').textContent = label;
    rail.appendChild(button);
    var body = host.querySelector(':scope > .uim-modal-body');
    if (body) body.after(rail);
    else host.appendChild(rail);
    var frame = 0, active = false, target = null, announced = false;
    var modified = new Map();
    var observed = new Set();
    var resize = new ResizeObserver(schedule);
    var mutations = new MutationObserver(function (changes) {
      if (changes.some(function (change) { return !rail.contains(change.target); })) schedule();
    });

    function schedule() {
      if (active && !frame) frame = requestAnimationFrame(measure);
    }
    function visible(node) {
      return node.clientHeight > 0 && node.getClientRects().length && !node.closest('[hidden],[inert]');
    }
    function remember(node) {
      if (!modified.has(node)) modified.set(node, { id: node.getAttribute('id'), tabindex: node.getAttribute('tabindex') });
    }
    function measure() {
      frame = 0;
      if (!root.isConnected || root.closest('[hidden]')) { stop(); return; }
      var candidates = Array.from(host.querySelectorAll(regions)).filter(function (node) {
        return node.closest(roots) === root && visible(node) && /auto|scroll/.test(getComputedStyle(node).overflowY);
      });
      // Subtract our reserved row when deciding whether content naturally overflows.
      // Once at the bottom keep that row, but hide its button: no scroll/focus jump.
      var reservesSpace = root.matches('.uim-modal') || root.hasAttribute('data-scroll-reserves-space');
      var allowance = !reservesSpace || rail.hidden ? 0 : rail.offsetHeight;
      var overflowing = candidates.filter(function (node) {
        return node.clientHeight >= 80 && node.scrollHeight - node.clientHeight - allowance > 24;
      });
      var remaining = overflowing.filter(function (node) { return node.scrollHeight - node.clientHeight - node.scrollTop > 24; });
      target = remaining.find(function (node) {
        return !remaining.some(function (other) { return other !== node && node.contains(other); });
      }) || null;
      if (!target && document.activeElement === button) {
        var destination = overflowing[0] || candidates[0];
        if (destination) {
          remember(destination);
          if (!destination.hasAttribute('tabindex')) destination.tabIndex = -1;
          destination.focus({ preventScroll: true });
        }
      }
      rail.hidden = overflowing.length === 0;
      button.hidden = !target;
      if (target) {
        remember(target);
        if (!target.id) target.id = 'uim-scroll-region-' + (++sequence);
        button.setAttribute('aria-controls', target.id);
        if (!announced) { rail.classList.add('is-discovered'); announced = true; }
      } else button.removeAttribute('aria-controls');
      var nextObserved = new Set([host]);
      candidates.forEach(function (node) {
        nextObserved.add(node);
        Array.from(node.children).forEach(function (child) { nextObserved.add(child); });
      });
      observed.forEach(function (node) { if (!nextObserved.has(node)) resize.unobserve(node); });
      nextObserved.forEach(function (node) { if (!observed.has(node)) resize.observe(node); });
      observed = nextObserved;
    }
    function scrollMore() {
      if (!target) return;
      target.scrollBy({ top: Math.max(80, target.clientHeight * 0.7), behavior: motion.matches ? 'instant' : 'smooth' });
    }
    function start() {
      if (active) { schedule(); return; }
      active = true;
      mutations.observe(root, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['hidden', 'inert', 'class', 'style', 'aria-selected'] });
      root.addEventListener('scroll', schedule, true);
      root.addEventListener('load', schedule, true);
      resize.observe(host);
      observed.add(host);
      schedule();
    }
    function stop() {
      active = false;
      cancelAnimationFrame(frame);
      frame = 0;
      resize.disconnect();
      observed.clear();
      mutations.disconnect();
      root.removeEventListener('scroll', schedule, true);
      root.removeEventListener('load', schedule, true);
      rail.hidden = true;
      rail.classList.remove('is-discovered');
      announced = false;
      target = null;
    }
    function destroy() {
      stop();
      button.removeEventListener('click', scrollMore);
      rail.remove();
      modified.forEach(function (attrs, node) {
        ['id', 'tabindex'].forEach(function (name) {
          if (attrs[name] === null) node.removeAttribute(name);
          else node.setAttribute(name, attrs[name]);
        });
      });
      records.delete(root);
    }
    button.addEventListener('click', scrollMore);
    records.set(root, { start: start, stop: stop, schedule: schedule, destroy: destroy });
    if (!root.hidden) start();
  }
  function init(scope) {
    scope = scope || document;
    records.forEach(function (record, root) { if (!root.isConnected) record.destroy(); });
    if (scope.matches && scope.matches(roots)) mount(scope);
    scope.querySelectorAll(roots).forEach(mount);
  }
  function destroy(scope) {
    records.forEach(function (record, root) { if (scope === root || scope.contains(root)) record.destroy(); });
  }
  document.addEventListener('uim:modal-open', function (event) {
    init(event.target);
    var record = records.get(event.target);
    if (record) record.start();
  });
  document.addEventListener('uim:modal-close', function (event) {
    var record = records.get(event.target);
    if (record) record.stop();
  });
  ['uim:tab-switch', 'uim:results-updated'].forEach(function (name) {
    document.addEventListener(name, function (event) {
      init(event.target);
      records.forEach(function (record) { record.schedule(); });
    });
  });
  window.addEventListener('resize', function () { records.forEach(function (record) { record.schedule(); }); });
  window.addEventListener('pagehide', function () { records.forEach(function (record) { record.stop(); }); });
  window.addEventListener('pageshow', function () {
    records.forEach(function (record, root) { if (!root.hidden) record.start(); });
  });
  window.UIMScrollDiscovery = { init: init, destroy: destroy };
  init(document);
})();
