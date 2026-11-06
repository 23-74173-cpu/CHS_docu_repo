/* Navigation link rows (CMS Site content panel).
   Label + section target rows size to content without clipping. The section
   select exposes existing public anchors; Custom URL reveals its text field.
   Drag and Move up / Move down update the stored array order. Add appends a
   cleared row; Remove keeps at least one, per validation min:1. */
(function () {
  'use strict';

  function initRoot(host) {
    if (!host || host.dataset.navGridReady) return;
    host.dataset.navGridReady = '1';

    var scope = host.closest('[data-editor-panel]') || host.parentElement || document;
    var add = scope.querySelector('[data-nav-add]');
    if (!add) {
      var fallback = document.querySelector('[data-nav-add]');
      if (fallback) add = fallback;
    }

    function rows() {
      return Array.prototype.slice.call(host.querySelectorAll('[data-nav-row]'));
    }

    function markDirty() {
      var form = host.closest('form[data-track-dirty]');
      if (form) form.dispatchEvent(new Event('uim:dirty', { bubbles: true }));
    }

    function announce(row) {
      var live = scope.querySelector('[data-nav-order-live]');
      var position = rows().indexOf(row) + 1;
      var label = row.querySelector('input[name$="[label]"]');
      if (live) live.textContent = 'Moved ' + (label && label.value ? label.value : 'navigation link') + ' to position ' + position + ' of ' + rows().length + '.';
    }

    function syncOrder() {
      var current = rows();
      current.forEach(function (row, index) {
        var position = row.querySelector('[data-nav-order-position]');
        var moveUp = row.querySelector('[data-nav-move-up]');
        var moveDown = row.querySelector('[data-nav-move-down]');
        var labelInput = row.querySelector('input[name$="[label]"]');
        var label = labelInput && labelInput.value.trim() ? labelInput.value.trim() : 'navigation link';
        if (position) position.textContent = 'Order ' + (index + 1);
        if (moveUp) {
          moveUp.disabled = index === 0;
          moveUp.setAttribute('aria-label', 'Move ' + label + ' up');
        }
        if (moveDown) {
          moveDown.disabled = index === current.length - 1;
          moveDown.setAttribute('aria-label', 'Move ' + label + ' down');
        }
        var dragHandle = row.querySelector('[data-nav-drag-handle]');
        if (dragHandle) dragHandle.setAttribute('aria-label', 'Drag to reorder ' + label + '. Move up and Move down are also available.');
      });
    }

    function syncTarget(row, moveFocus) {
      var select = row.querySelector('[data-nav-target-select]');
      var custom = row.querySelector('[data-nav-custom-url]');
      if (!select || !custom) return;

      var customMode = select.value === '__custom__';
      if (customMode) {
        select.removeAttribute('name');
        custom.setAttribute('name', custom.getAttribute('data-name'));
        custom.disabled = false;
        custom.required = true;
        custom.hidden = false;
        select.required = false;
        if (moveFocus) custom.focus();
      } else {
        select.setAttribute('name', select.getAttribute('data-name'));
        custom.removeAttribute('name');
        custom.disabled = true;
        custom.required = false;
        custom.hidden = true;
        select.required = true;
      }
    }

    function reindex() {
      rows().forEach(function (row, i) {
        var targetSelect = row.querySelector('[data-nav-target-select]');
        if (targetSelect) targetSelect.setAttribute('aria-label', 'Link target for navigation link ' + (i + 1));
        row.querySelectorAll('input, select').forEach(function (control) {
          var dataName = control.getAttribute('data-name');
          if (dataName) control.setAttribute('data-name', dataName.replace(/navigation\[\d+\]/, 'navigation[' + i + ']'));
          var name = control.getAttribute('name');
          if (name) control.setAttribute('name', name.replace(/navigation\[\d+\]/, 'navigation[' + i + ']'));
          var id = control.getAttribute('id');
          if (id) {
            var base = id.replace(/-\d+$/, '');
            control.setAttribute('id', base + '-' + i);
          }
        });
        row.querySelectorAll('label').forEach(function (label) {
          var htmlFor = label.getAttribute('for');
          if (htmlFor) {
            var base = htmlFor.replace(/-\d+$/, '');
            label.setAttribute('for', base + '-' + i);
          }
        });
      });
      rows().forEach(function (row) { syncTarget(row, false); });
      syncOrder();
    }

    host.addEventListener('click', function (event) {
      var moveUp = event.target.closest('[data-nav-move-up]');
      var moveDown = event.target.closest('[data-nav-move-down]');
      if (moveUp || moveDown) {
        var movingRow = (moveUp || moveDown).closest('[data-nav-row]');
        var currentRows = rows();
        var index = currentRows.indexOf(movingRow);
        if (moveUp && index > 0) host.insertBefore(movingRow, currentRows[index - 1]);
        else if (moveDown && index >= 0 && index < currentRows.length - 1) host.insertBefore(movingRow, currentRows[index + 1].nextSibling);
        reindex();
        markDirty();
        announce(movingRow);
        (moveUp || moveDown).focus();
        return;
      }
      var remove = event.target.closest('[data-nav-remove]');
      if (!remove) return;
      var current = rows();
      if (current.length <= 1) return;
      var row = remove.closest('[data-nav-row]');
      if (row) {
        var next = row.nextSibling;
        var label = row.querySelector('input[name$="[label]"]');
        var undo = document.createElement('button');
        undo.type = 'button';
        undo.className = 'btn btn-small btn-outline';
        undo.textContent = 'Undo removal of ' + (label && label.value.trim() ? label.value.trim() : 'navigation link');
        undo.setAttribute('aria-label', undo.textContent);
        row.remove();
        host.insertBefore(undo, next);
        undo.addEventListener('click', function () {
          undo.replaceWith(row);
          reindex();
          markDirty();
          var restoreControl = row.querySelector('[data-nav-remove]');
          if (restoreControl) restoreControl.focus();
        }, { once: true });
      }
      reindex();
      markDirty();
      if (window.notify) window.notify.info('Link removal pending — save draft to apply.', { message: 'The navigation link is removed from this unsaved draft. Undo restores the unsaved row.' });
    });

    var dragRow = null;
    var dragStartIndex = -1;
    function finishDrag() {
      if (!dragRow) return;
      var row = dragRow;
      var moved = rows().indexOf(row) !== dragStartIndex;
      dragRow = null;
      row.classList.remove('is-dragging');
      if (moved) {
        reindex();
        markDirty();
        announce(row);
      }
    }

    host.addEventListener('dragstart', function (event) {
      var handle = event.target.closest('[data-nav-drag-handle]');
      if (!handle) {
        event.preventDefault();
        return;
      }
      dragRow = handle.closest('[data-nav-row]');
      dragStartIndex = rows().indexOf(dragRow);
      if (!dragRow) return;
      dragRow.classList.add('is-dragging');
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', 'navigation-link');
      }
    });

    host.addEventListener('dragover', function (event) {
      if (!dragRow) return;
      event.preventDefault();
      var target = event.target.closest('[data-nav-row]');
      if (!target || target === dragRow) return;
      var bounds = target.getBoundingClientRect();
      var after = event.clientY > bounds.top + bounds.height / 2;
      host.insertBefore(dragRow, after ? target.nextSibling : target);
    });

    host.addEventListener('drop', function (event) {
      if (!dragRow) return;
      event.preventDefault();
      finishDrag();
    });

    host.addEventListener('dragend', finishDrag);

    host.addEventListener('change', function (event) {
      var select = event.target.closest('[data-nav-target-select]');
      if (select) syncTarget(select.closest('[data-nav-row]'), select.value === '__custom__');
    });

    host.addEventListener('input', function (event) {
      if (event.target.matches('input[name$="[label]"]')) syncOrder();
    });

    rows().forEach(function (row) { syncTarget(row, false); });

    if (add) {
      add.addEventListener('click', function () {
        var current = rows();
        if (!current.length) return;
        if (current.length >= 12) return;
        var last = current[current.length - 1];
        var clone = last.cloneNode(true);
        clone.querySelectorAll('input').forEach(function (input) {
          input.value = '';
        });
        var targetSelect = clone.querySelector('[data-nav-target-select]');
        if (targetSelect) targetSelect.value = '';
        host.appendChild(clone);
        reindex();
        markDirty();
        if (window.notify) window.notify.info('Link added to unsaved draft', { message: 'Save draft to apply this change.' });
        var first = clone.querySelector('input');
        if (first) first.focus();
        announce(clone);
      });
    }
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-nav-grid]').forEach(initRoot);
  }

  init(document);
  window.UIMNavRows = { init: init };
})();
