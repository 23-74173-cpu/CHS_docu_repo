/* Committee member card grid (committee edit screen, Members panel).
   One shared form holds every card: all cards stay visible, so unsaved
   changes are never lost and no tab state exists to maintain. Portraits stay
   bound to the stable member id (see UimContent::memberPhotoSlot), so Add /
   Remove / reorder never moves a photo. Dragging and keyboard Move up / Move
   down controls keep hidden ranks in visual order; the server normalizes ranks
   before saving. Remove keeps its inline two-click confirmation. */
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
      syncRanks();
    }

    function memberName(card) {
      var input = card.querySelector('input[name$="[name]"]');
      return input && input.value.trim() ? input.value.trim() : 'Member';
    }

    function markDirty() {
      var form = grid.closest('form[data-track-dirty]');
      if (!form) {
        // The editor form is intentionally empty and external; controls join it
        // through their form="" attribute, so an ancestor lookup misses it.
        var control = grid.querySelector('[form]');
        var formId = grid.getAttribute('form') || (control && control.getAttribute('form'));
        form = formId ? document.getElementById(formId) : null;
        if (form && !form.hasAttribute('data-track-dirty')) form = null;
      }
      if (form) form.dispatchEvent(new Event('uim:dirty', { bubbles: true }));
    }

    function announce(card) {
      var live = scope.querySelector('[data-member-order-live]');
      var position = cards().indexOf(card) + 1;
      if (live) live.textContent = 'Moved ' + memberName(card) + ' to position ' + position + ' of ' + cards().length + '.';
    }

    function syncRanks() {
      var current = cards();
      current.forEach(function (card, index) {
        var rank = card.querySelector('[data-member-rank]');
        var position = card.querySelector('[data-member-position]');
        var moveUp = card.querySelector('[data-member-move-up]');
        var moveDown = card.querySelector('[data-member-move-down]');
        if (rank) rank.value = String(index + 1);
        if (position) position.textContent = 'Order ' + (index + 1);
        if (moveUp) {
          moveUp.disabled = index === 0;
          moveUp.setAttribute('aria-label', 'Move ' + memberName(card) + ' up');
        }
        if (moveDown) {
          moveDown.disabled = index === current.length - 1;
          moveDown.setAttribute('aria-label', 'Move ' + memberName(card) + ' down');
        }
        var dragHandle = card.querySelector('[data-member-drag-handle]');
        if (dragHandle) dragHandle.setAttribute('aria-label', 'Drag to reorder ' + memberName(card) + '. Move up and Move down are also available.');
      });
    }

    function orderByRank() {
      var ordered = cards().map(function (card, position) {
        var input = card.querySelector('[data-member-rank]');
        var rank = input ? parseInt(input.value, 10) : NaN;
        return { card: card, position: position, rank: isNaN(rank) ? position + 1 : rank };
      }).sort(function (left, right) {
        return (left.rank - right.rank) || (left.position - right.position);
      });
      var emptyState = grid.querySelector('[data-member-empty-state]');
      ordered.forEach(function (item) { grid.insertBefore(item.card, emptyState || null); });
    }

    var dragCard = null;
    var dragStartIndex = -1;
    function finishDrag() {
      if (!dragCard) return;
      var card = dragCard;
      var moved = cards().indexOf(card) !== dragStartIndex;
      dragCard = null;
      card.classList.remove('is-dragging');
      if (moved) {
        reindex();
        markDirty();
        announce(card);
      }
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
      var moveUp = event.target.closest('[data-member-move-up]');
      var moveDown = event.target.closest('[data-member-move-down]');
      if (moveUp || moveDown) {
        disarm();
        var movingCard = (moveUp || moveDown).closest('[data-member-card="member"]');
        var orderedCards = cards();
        var index = orderedCards.indexOf(movingCard);
        if (moveUp && index > 0) {
          grid.insertBefore(movingCard, orderedCards[index - 1]);
        } else if (moveDown && index >= 0 && index < orderedCards.length - 1) {
          grid.insertBefore(movingCard, orderedCards[index + 1].nextSibling);
        }
        reindex();
        markDirty();
        announce(movingCard);
        (moveUp || moveDown).focus();
        return;
      }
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
        if (card) {
          var next = card.nextSibling;
          var undo = document.createElement('button');
          undo.type = 'button';
          undo.className = 'btn btn-small btn-outline';
          undo.textContent = 'Undo removal of ' + memberName(card);
          undo.setAttribute('aria-label', undo.textContent);
          card.remove();
          grid.insertBefore(undo, next);
          undo.addEventListener('click', function () {
            undo.replaceWith(card);
            reindex();
            markDirty();
            var empty = grid.querySelector('[data-member-empty-state]');
            if (empty) empty.hidden = true;
            var restoreControl = card.querySelector('[data-remove-row]');
            if (restoreControl) restoreControl.focus();
          }, { once: true });
        }
        reindex();
        markDirty();
        var emptyState = grid.querySelector('[data-member-empty-state]');
        if (emptyState) emptyState.hidden = grid.querySelector('[data-member-card="member"]') !== null;
        if (window.notify) window.notify.info('Member removed from unsaved draft', { message: 'Save draft to apply this change. Undo restores the unsaved row.' });
        return;
      }
      // Any other click disarms a pending removal.
      disarm();
    });

    grid.addEventListener('dragstart', function (event) {
      var handle = event.target.closest('[data-member-drag-handle]');
      if (!handle) {
        event.preventDefault();
        return;
      }
      disarm();
      dragCard = handle.closest('[data-member-card="member"]');
      dragStartIndex = cards().indexOf(dragCard);
      if (!dragCard) return;
      dragCard.classList.add('is-dragging');
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragCard.getAttribute('data-member-id') || 'member');
      }
    });

    grid.addEventListener('dragover', function (event) {
      if (!dragCard) return;
      event.preventDefault();
      var target = event.target.closest('[data-member-card="member"]');
      if (!target || target === dragCard) return;
      var bounds = target.getBoundingClientRect();
      var after = event.clientY > bounds.top + bounds.height / 2;
      grid.insertBefore(dragCard, after ? target.nextSibling : target);
    });

    grid.addEventListener('drop', function (event) {
      if (!dragCard) return;
      event.preventDefault();
      finishDrag();
    });

    grid.addEventListener('dragend', finishDrag);

    grid.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      var armed = grid.querySelector('[data-remove-row][data-armed]');
      if (armed) {
        disarm();
        armed.focus();
      }
    });

    if (add && tpl) {
      add.addEventListener('click', function () {
        var id = freshId();
        // Template holds one card with __ID__ placeholders; input names and
        // the hidden rank are fixed up from its visual position by reindex().
        var frag = document.createRange().createContextualFragment(
          tpl.innerHTML.replace(/__ID__/g, id)
        );
        var card = frag.querySelector('[data-member-card]');
        if (!card) return;
        var idInput = card.querySelector('input[name$="[member_id]"]');
        if (idInput) idInput.value = id;
        grid.appendChild(card);
        var emptyState = grid.querySelector('[data-member-empty-state]');
        if (emptyState) emptyState.hidden = true;
        reindex();
        markDirty();
        if (window.notify) window.notify.info('Member added to unsaved draft', { message: 'Save draft to apply this change.' });
        if (window.UIMImagePicker) window.UIMImagePicker.init(card);
        var firstField = card.querySelector('input[type="text"], select');
        if (firstField) firstField.focus();
      });
    }

    orderByRank();
    syncRanks();
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-member-grid]').forEach(initRoot);
  }

  init(document);
  window.UIMMemberGrid = { init: init };
  // Backwards compatibility for callers referencing the previous tab-based API.
  window.UIMMemberTabs = { init: init };
})();
