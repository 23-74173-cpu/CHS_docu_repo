/* Committee member tab editor. Loaded via dynamic import() only on pages
   that render [data-member-tabs] (committee edit screen, CMS leadership).
   One shared form holds every panel: switching tabs only hides/shows, so
   unsaved changes are never lost. Keyboard follows the tablist pattern
   (arrows/Home/End); tab labels track their panel's name field live.
   Add appends a panel + tab with a fresh hex member id and reindexes input
   names; Remove uses an inline two-click confirm and reindexes after. */
(function () {
  'use strict';

  function initRoot(tabsRoot) {
    if (!tabsRoot || tabsRoot.dataset.memberTabsReady) return;
    tabsRoot.dataset.memberTabsReady = '1';

    var list = document.getElementById(tabsRoot.getAttribute('aria-controls') || 'member-panels');
    var tpl = document.getElementById('member-template');
    var add = document.getElementById('add-member');
    if (!list) return;

  function tabs() {
    return Array.prototype.slice.call(tabsRoot.querySelectorAll('[data-member-tab]'));
  }

  function panels() {
    return Array.prototype.slice.call(list.querySelectorAll('[data-member-panel]'));
  }

  function panelFor(id) {
    return list.querySelector('[data-member-panel="' + id + '"]');
  }

  function shortName(input) {
    var value = input && input.value ? input.value.trim() : '';
    if (!value) return 'New member';
    // "De Ocampo, Alliah Jeanne, Espiritu" -> "De Ocampo".
    var surname = value.split(',')[0].trim();
    return (surname || value).split(/\s+/).slice(0, 2).join(' ');
  }

  function activate(id, focus) {
    var target = panelFor(id);
    if (!target) return;
    tabs().forEach(function (tab) {
      var active = tab.getAttribute('data-member-tab') === id;
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
      tab.tabIndex = active ? 0 : -1;
    });
    panels().forEach(function (panel) {
      panel.hidden = panel !== target;
    });
    if (window.UIMLazy) {
      target.querySelectorAll('[data-lazy-section]').forEach(function (sec) {
        window.UIMLazy.hydrate(sec);
      });
      if (window.UIMPage) window.UIMPage.init(target);
    }
    if (focus) {
      var tab = tabsRoot.querySelector('[data-member-tab="' + id + '"]');
      if (tab) tab.focus();
    }
  }

  function syncLabel(panel) {
    var id = panel.getAttribute('data-member-panel');
    var tab = tabsRoot.querySelector('[data-member-tab="' + id + '"]');
    var input = panel.querySelector('[data-sync-name], input[name$="[name]"]');
    if (tab && input) tab.querySelector('[data-tab-label]').textContent = shortName(input);
  }

  function reindex() {
    panels().forEach(function (panel, i) {
      panel.querySelectorAll('input, select, textarea').forEach(function (control) {
        var name = control.getAttribute('name');
        if (name) control.setAttribute('name', name.replace(/members\[\d+\]/, 'members[' + i + ']'));
      });
    });
  }

  function freshId() {
    var bytes = new Uint8Array(8);
    if (window.crypto && window.crypto.getRandomValues) {
      window.crypto.getRandomValues(bytes);
    } else {
      for (var i = 0; i < bytes.length; i++) bytes[i] = Math.floor(Math.random() * 256);
    }
    return Array.prototype.map.call(bytes, function (b) {
      return ('0' + b.toString(16)).slice(-2);
    }).join('');
  }

  tabsRoot.addEventListener('click', function (event) {
    var tab = event.target.closest('[data-member-tab]');
    if (tab) activate(tab.getAttribute('data-member-tab'), false);
  });

  tabsRoot.addEventListener('keydown', function (event) {
    var tab = event.target.closest('[data-member-tab]');
    if (!tab || ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) === -1) return;
    event.preventDefault();
    var all = tabs();
    var index = all.indexOf(tab);
    if (event.key === 'Home') index = 0;
    else if (event.key === 'End') index = all.length - 1;
    else if (event.key === 'ArrowRight') index = (index + 1) % all.length;
    else index = (index - 1 + all.length) % all.length;
    activate(all[index].getAttribute('data-member-tab'), true);
  });

  // Live tab labels as names are typed (unsaved changes stay put).
  list.addEventListener('input', function (event) {
    var panel = event.target.closest('[data-member-panel]');
    if (panel && event.target.matches('input[name$="[name]"]')) syncLabel(panel);
  });

  // Inline two-click removal confirm: first click arms, second removes.
  list.addEventListener('click', function (event) {
    var remove = event.target.closest('[data-remove-row]');
    if (remove) {
      if (!remove.hasAttribute('data-armed')) {
        remove.setAttribute('data-armed', '1');
        remove.classList.remove('btn-quiet');
        remove.classList.add('btn-danger');
        remove.textContent = 'Confirm remove?';
        return;
      }
      var panel = remove.closest('[data-member-panel]');
      var id = panel && panel.getAttribute('data-member-panel');
      if (panel) panel.remove();
      var tab = id && tabsRoot.querySelector('[data-member-tab="' + id + '"]');
      if (tab) tab.remove();
      reindex();
      var first = tabs()[0];
      if (first) activate(first.getAttribute('data-member-tab'), false);
      return;
    }
    // Any other click disarms a pending removal.
    list.querySelectorAll('[data-remove-row][data-armed]').forEach(function (armed) {
      armed.removeAttribute('data-armed');
      armed.classList.add('btn-quiet');
      armed.classList.remove('btn-danger');
      armed.textContent = 'Remove';
    });
  });

  list.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var armed = list.querySelector('[data-remove-row][data-armed]');
    if (armed) {
      armed.removeAttribute('data-armed');
      armed.classList.add('btn-quiet');
      armed.classList.remove('btn-danger');
      armed.textContent = 'Remove';
      armed.focus();
    }
  });

  if (add && tpl) {
    add.addEventListener('click', function () {
      var id = freshId();
      // Template holds the tab button + panel with __ID__ placeholders;
      // input names use members[0] and are fixed up by reindex().
      var frag = document.createRange().createContextualFragment(
        tpl.innerHTML.replace(/__ID__/g, id)
      );
      var tab = frag.querySelector('[data-member-tab]');
      var panel = frag.querySelector('[data-member-panel]');
      if (!tab || !panel) return;
      var idInput = panel.querySelector('input[name$="[member_id]"]');
      if (idInput) idInput.value = id;
      tabsRoot.appendChild(tab);
      list.appendChild(panel);
      reindex();
      if (window.UIMImagePicker) window.UIMImagePicker.init(panel);
      activate(id, true);
    });
  }

  // First panel active on load; labels reflect server-rendered names.
  panels().forEach(syncLabel);
  var initial = tabs()[0];
  if (initial) activate(initial.getAttribute('data-member-tab'), false);
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-member-tabs]').forEach(initRoot);
  }

  init(document);
  window.UIMMemberTabs = { init: init };
})();
