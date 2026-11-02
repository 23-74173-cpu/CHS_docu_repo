/* Committee member card grid (committee edit screen, Members panel).
   One shared form holds every card: all cards stay visible, so unsaved
   changes are never lost and no tab state exists to maintain. Portraits stay
   bound to the stable member id (see UimContent::memberPhotoSlot), so Add /
   Remove / reindex never moves a photo. Add appends a card with a fresh hex
   member id, assigns Display Order = max(existing) + 1, and reindexes input
   names; Remove uses an inline two-click confirm and reindexes after.
   Duplicate Display Order values surface a warning without rewriting data. */
(function () {
  'use strict';

  function initRoot(grid) {
    if (!grid || grid.dataset.memberGridReady) return;
    grid.dataset.memberGridReady = '1';

    var tpl = document.getElementById('member-template');
    var scope = grid.closest('[data-editor-panel]') || document;
    var add = scope.querySelector('#add-member');
    if (!tpl) return;

    function cards() {
      return Array.prototype.slice.call(grid.querySelectorAll('[data-member-card="member"]'));
    }

    function reindex() {
      cards().forEach(function (card, i) {
        card.querySelectorAll('input, select, textarea').forEach(function (control) {
          var name = control.getAttribute('name');
          if (name) control.setAttribute('name', name.replace(/members\[\d+\]/, 'members[' + i + ']'));
        });
      });
      checkDuplicates();
    }

    function rankInputs() {
      return Array.prototype.slice.call(grid.querySelectorAll('input[name$="[rank]"]'));
    }

    function maxRank() {
      var max = 0;
      rankInputs().forEach(function (input) {
        var v = parseInt(input.value, 10);
        if (!isNaN(v) && v > max) max = v;
      });
      return max;
    }

    var hadDup = false;
    function checkDuplicates() {
      var seen = {};
      var dup = false;
      rankInputs().forEach(function (input) {
        var v = String(input.value).trim();
        if (v === '') return;
        if (seen[v]) dup = true;
        seen[v] = true;
      });
      var warn = scope.querySelector('[data-rank-warning]');
      if (warn) warn.hidden = !dup;
      if (dup && !hadDup && window.notify) {
        window.notify.warning('Duplicate Display Order', { message: 'Two members share the same order number. Use unique sequential values (1, 2, 3…).' });
      }
      hadDup = dup;
      return dup;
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

    function disarm(card) {
      var armed = (card || grid).querySelectorAll
        ? (card || grid).querySelectorAll('[data-remove-row][data-armed]')
        : grid.querySelectorAll('[data-remove-row][data-armed]');
      Array.prototype.forEach.call(armed, function (btn) {
        btn.removeAttribute('data-armed');
        btn.classList.add('btn-ghost', 'btn-danger-text');
        btn.classList.remove('btn-danger');
        btn.textContent = 'Remove member';
      });
    }

    // Inline two-click removal confirm: first click arms, second removes.
    grid.addEventListener('click', function (event) {
      var remove = event.target.closest('[data-remove-row]');
      if (remove) {
        if (!remove.hasAttribute('data-armed')) {
          disarm();
          remove.setAttribute('data-armed', '1');
          remove.classList.remove('btn-ghost', 'btn-danger-text');
          remove.classList.add('btn-danger');
          remove.textContent = 'Confirm remove?';
          return;
        }
        var card = remove.closest('[data-member-card]');
        if (card) card.remove();
        reindex();
        var emptyState = grid.querySelector('[data-member-empty-state]');
        if (emptyState) emptyState.hidden = grid.querySelector('[data-member-card="member"]') !== null;
        if (window.notify) window.notify.info('Member removed', { message: 'Save the draft to keep this change.' });
        return;
      }
      // Any other click disarms a pending removal.
      disarm();
    });

    grid.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      var armed = grid.querySelector('[data-remove-row][data-armed]');
      if (armed) {
        disarm();
        armed.focus();
      }
    });

    grid.addEventListener('input', function (event) {
      if (event.target && event.target.matches && event.target.matches('input[name$="[rank]"]')) {
        checkDuplicates();
      }
    });
    grid.addEventListener('change', function (event) {
      if (event.target && event.target.matches && event.target.matches('input[name$="[rank]"]')) {
        checkDuplicates();
      }
    });

    if (add && tpl) {
      add.addEventListener('click', function () {
        var id = freshId();
        var nextRank = Math.min(99, maxRank() + 1 || 1);
        // Template holds one card with __ID__ placeholders; input names use
        // members[0] and are fixed up by reindex(). Rank defaults to
        // max(existing) + 1 so new members get unique sequential order.
        var frag = document.createRange().createContextualFragment(
          tpl.innerHTML.replace(/__ID__/g, id)
        );
        var card = frag.querySelector('[data-member-card]');
        if (!card) return;
        var idInput = card.querySelector('input[name$="[member_id]"]');
        if (idInput) idInput.value = id;
        var rankInput = card.querySelector('input[name$="[rank]"]');
        if (rankInput) rankInput.value = String(nextRank);
        grid.appendChild(card);
        var emptyState = grid.querySelector('[data-member-empty-state]');
        if (emptyState) emptyState.hidden = true;
        reindex();
        if (window.notify) window.notify.success('Member added', { message: 'Save the draft to keep the new member.' });
        if (window.UIMImagePicker) window.UIMImagePicker.init(card);
        var firstField = card.querySelector('input[type="text"], select');
        if (firstField) firstField.focus();
      });
    }

    checkDuplicates();
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-member-grid]').forEach(initRoot);
  }

  init(document);
  window.UIMMemberGrid = { init: init };
  // Backwards compatibility for callers referencing the previous tab-based API.
  window.UIMMemberTabs = { init: init };
})();
