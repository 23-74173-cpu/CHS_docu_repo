/* The existing assignment editor, scoped to each server-rendered form. */
(() => {
  'use strict';
  function initForm(form) {
    if (form.dataset.memberEditorReady) return;
    const list = form.querySelector('#memberAssignments');
    const add = form.querySelector('#addMemberAssignment');
    if (!list || !add) return;
    form.dataset.memberEditorReady = '1';
    let nextAssignmentIndex = Math.max(0, ...Array.from(list.querySelectorAll('[data-assignment-row]'), row => Number(row.dataset.assignmentIndex) + 1).filter(Number.isFinite));
    const syncPosition = (row) => {
      const select = row.querySelector('[data-position-preset]');
      const other = row.querySelector('[data-position-other]');
      const input = other?.querySelector('input');
      if (!select || !other) return;
      const isOther = select.value === 'Other';
      other.hidden = !isOther;
      if (input) input.disabled = row.dataset.assignmentRemoved === 'true' || !isOther;
    };
    const syncCommitteeTitle = (row) => {
      const select = row.querySelector('select[id*="-committee"]');
      const option = select?.selectedOptions[0];
      if (select && option) select.title = option.textContent.trim();
    };
    const syncRow = (row) => { syncPosition(row); syncCommitteeTitle(row); };
    list.querySelectorAll('[data-assignment-row]').forEach(syncRow);
    add.addEventListener('click', () => {
      const index = nextAssignmentIndex++;
      const template = atob(list.dataset.assignmentTemplate).replaceAll('__INDEX__', String(index));
      list.insertAdjacentHTML('beforeend', template);
      const row = list.querySelector('[data-assignment-row]:last-child');
      syncRow(row);
      row.querySelector('select')?.focus();
    });
    form.addEventListener('submit', () => {
      list.querySelectorAll('[data-assignment-row]').forEach((row) => {
        if (!row.querySelector('select')?.value) row.remove();
      });
    });
    list.addEventListener('change', (event) => {
      const row = event.target.closest('[data-assignment-row]');
      if (!row) return;
      if (event.target.closest('[data-position-preset]')) syncPosition(row);
      syncCommitteeTitle(row);
    });
    list.addEventListener('click', (event) => {
      const button = event.target.closest('[data-remove-assignment]');
      if (!button) return;
      const row = button.closest('[data-assignment-row]');
      if (!row) return;
      if (row.dataset.assignmentPersisted === 'true') {
        const removed = row.dataset.assignmentRemoved !== 'true';
        row.dataset.assignmentRemoved = String(removed);
        row.querySelectorAll('select,input').forEach(control => { control.disabled = removed; });
        const status = row.querySelector('[data-assignment-removal-status]');
        status.hidden = false;
        status.textContent = removed ? 'Pending removal — save changes to apply. Choose Undo removal to keep it.' : 'Removal undone. No account change has been saved.';
        button.textContent = removed ? 'Undo removal' : 'Remove';
        button.setAttribute('aria-pressed', String(removed));
        if (!removed) syncRow(row);
      } else {
        const focus = row.nextElementSibling?.querySelector('[data-remove-assignment]') || row.previousElementSibling?.querySelector('[data-remove-assignment]') || add;
        row.remove();
        focus.focus();
      }
    });
  }
  function init(scope) {
    if (scope?.matches?.('[data-member-editor]')) initForm(scope);
    (scope || document).querySelectorAll('[data-member-editor]').forEach(initForm);
  }
  window.UIMMemberEditor = { init };
  init(document);
})();
