(() => {
  const body = document.body;
  const menuToggle = document.querySelector('[data-nav-toggle]');
  const menuBackdrop = document.querySelector('[data-nav-backdrop]');
  const navDrawer = document.querySelector('.sidebar');

  function closeNavigation(restoreFocus = false) {
    body.classList.remove('nav-open');
    menuToggle?.setAttribute('aria-expanded', 'false');
    if (menuBackdrop) menuBackdrop.hidden = true;
    navDrawer?.setAttribute('aria-modal', 'false');
    if (restoreFocus) menuToggle?.focus();
  }

  menuToggle?.addEventListener('click', () => {
    const willOpen = !body.classList.contains('nav-open');
    body.classList.toggle('nav-open', willOpen);
    menuToggle.setAttribute('aria-expanded', String(willOpen));
    if (menuBackdrop) menuBackdrop.hidden = !willOpen;
    navDrawer?.setAttribute('aria-modal', String(willOpen));
    if (willOpen) navDrawer?.querySelector('a[href]')?.focus();
  });
  menuBackdrop?.addEventListener('click', () => closeNavigation(true));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && body.classList.contains('nav-open')) closeNavigation(true);
    if (event.key === 'Tab' && body.classList.contains('nav-open') && navDrawer) {
      const focusable = [...navDrawer.querySelectorAll('a[href], button:not([disabled])')];
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last?.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first?.focus();
      }
    }
  });
  navDrawer?.querySelectorAll('a[href]').forEach((link) => {
    link.addEventListener('click', () => closeNavigation(false));
  });

  const pageViews = [...document.querySelectorAll('[data-view]')];
  const viewLinks = [...document.querySelectorAll('[data-view-link]')];
  function setView(view, updateHistory = true) {
    if (!pageViews.some((panel) => panel.dataset.view === view)) return;
    pageViews.forEach((panel) => { panel.hidden = panel.dataset.view !== view; });
    viewLinks.forEach((link) => {
      if (link.dataset.viewLink === view) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
    if (updateHistory && location.hash !== `#${view}`) history.replaceState(null, '', `#${view}`);
  }
  viewLinks.forEach((link) => link.addEventListener('click', (event) => {
    event.preventDefault();
    const view = link.dataset.viewLink;
    setView(view);
    document.querySelector(`[data-view="${view}"] h1, [data-view="${view}"] h2`)?.focus?.();
  }));
  if (pageViews.length) setView(location.hash === '#create' ? 'create' : 'queue', false);

  const statusDialog = document.querySelector('#request-details');
  const confirmDialog = document.querySelector('#confirm-action');
  const dialogOpeners = new WeakMap();
  let confirmCallback = null;

  function openDialog(dialog, opener) {
    if (!dialog || dialog.open) return;
    dialogOpeners.set(dialog, opener ?? document.activeElement);
    dialog.showModal();
  }

  function closeDialog(dialog, restore = true) {
    if (!dialog?.open) return;
    const opener = dialogOpeners.get(dialog);
    dialog.close();
    if (restore && opener instanceof HTMLElement) {
      requestAnimationFrame(() => {
        if (opener.isConnected && !opener.hasAttribute('hidden')) opener.focus();
      });
    }
  }

  document.querySelectorAll('[data-open-details]').forEach((button) => {
    button.addEventListener('click', () => {
      if (!statusDialog) return;
      renderDetails(button);
      openDialog(statusDialog, button);
    });
  });

  document.querySelectorAll('[data-close-dialog]').forEach((button) => {
    button.addEventListener('click', () => closeDialog(button.closest('dialog')));
  });
  [statusDialog, confirmDialog].filter(Boolean).forEach((dialog) => {
    dialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      closeDialog(dialog);
    });
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) closeDialog(dialog);
    });
  });

  function recordSummary(button) {
    const row = button.closest('[data-request-row]');
    return row ? {
      id: row.dataset.id,
      subject: row.dataset.subject,
      committee: row.dataset.committee,
      kind: row.dataset.kind,
      status: row.dataset.status,
      stage: row.dataset.stage,
      due: row.dataset.due,
      requester: row.dataset.requester,
      ref: row.dataset.ref,
      record: row,
    } : null;
  }

  let activeRecord = null;
  function renderDetails(button) {
    activeRecord = recordSummary(button);
    if (!activeRecord) return;
    const title = document.querySelector('#detail-title');
    const reference = document.querySelector('#detail-reference');
    const kind = document.querySelector('#detail-kind');
    const status = document.querySelector('#detail-status');
    const due = document.querySelector('#detail-due');
    const reviewer = document.querySelector('#detail-reviewer');
    const workflow = document.querySelector('#detail-workflow');
    const approval = document.querySelector('#detail-approval');
    if (title) title.textContent = activeRecord.subject;
    if (reference) reference.textContent = `${activeRecord.ref} · ${activeRecord.committee}`;
    if (kind) kind.textContent = `${activeRecord.committee} · ${activeRecord.kind}`;
    if (due) due.textContent = activeRecord.due || 'No deadline';
    if (reviewer) reviewer.textContent = activeRecord.reviewedBy || 'Configured Project Head';
    if (status) setStatus(status, activeRecord.status, activeRecord.stage);
    if (workflow) renderWorkflow(workflow, activeRecord);
    if (approval) {
      approval.textContent = activeRecord.stage === 'approval'
        ? 'Assigned Facilitating Officer · Awaiting final decision'
        : activeRecord.status === 'approved'
          ? 'Decision recorded · Completion remains separate'
          : activeRecord.status === 'declined'
            ? 'Final decision recorded'
            : 'Final approver is assigned when review is handed off';
    }
    renderReviewAction(activeRecord);
  }

  function setStatus(element, status, stage) {
    const label = status === 'pending'
      ? ({ submitted: 'Submitted', review: 'In review', approval: 'Awaiting approval' }[stage] || 'Pending')
      : status === 'approved' ? 'Approved'
        : status === 'declined' ? 'Declined'
          : status === 'cancelled' ? 'Cancelled' : status;
    const style = status === 'pending'
      ? (stage === 'submitted' ? 'status-submitted' : stage === 'approval' ? 'status-pending' : 'status-review')
      : status === 'approved' ? 'status-approved'
        : status === 'declined' || status === 'cancelled' ? 'status-declined' : 'status-submitted';
    element.className = `status-label ${style}`;
    element.textContent = label;
  }

  function syncRecordRow(record) {
    if (!record?.record) return;
    const stage = record.record.querySelector('.stage-text');
    const badge = record.record.querySelector('.request-status');
    if (stage) stage.textContent = record.stage === 'submitted'
      ? 'Project Head review'
      : record.stage === 'review'
        ? 'Project Head review · In progress'
        : record.stage === 'approval'
          ? 'Facilitating Officer decision'
          : 'Final decision recorded';
    if (badge) setStatus(badge, record.status, record.stage);
  }

  function renderWorkflow(list, record) {
    const stages = ['submitted', 'review', 'approval'];
    const terminal = ['approved', 'declined', 'cancelled'].includes(record.status);
    const current = stages.indexOf(record.stage);
    const labels = ['Request submitted', 'Project Head review', 'Facilitating Officer decision'];
    list.innerHTML = '';
    labels.forEach((label, index) => {
      const item = document.createElement('li');
      const state = terminal
        ? (index === 0 || index < current ? 'done' : 'pending')
        : index < current ? 'done' : index === current ? 'current' : 'pending';
      item.className = 'workflow-item';
      item.dataset.state = state;
      const stateLabel = state === 'done'
        ? 'Recorded'
        : state === 'current'
          ? (record.stage === 'submitted' ? 'Awaiting review' : record.stage === 'review' ? 'In progress' : 'Awaiting decision')
          : 'Pending';
      item.innerHTML = `<span class="workflow-marker" aria-hidden="true">${index + 1}</span><div><strong>${labels[index]}</strong><p>${index === 0 ? 'Synthetic UAT requester' : index === 1 ? (record.reviewedBy || 'Assigned Project Head reviewer') : (record.approver || 'Facilitating Officer not yet assigned')}</p></div><span class="workflow-state">${stateLabel}</span>`;
      list.append(item);
    });
  }

  function renderReviewAction(record) {
    const panel = document.querySelector('#review-action-panel');
    const claimButton = document.querySelector('#claim-review');
    const handoffForm = document.querySelector('#handoff-form');
    const actionNote = document.querySelector('#review-action-note');
    if (!panel || !claimButton || !handoffForm || !actionNote) return;
    panel.hidden = false;
    handoffForm.hidden = true;
    claimButton.hidden = true;

    if (record.status === 'pending' && record.stage === 'submitted') {
      actionNote.textContent = 'Preview role: Project Head reviewer. Claiming starts review; it does not approve the request.';
      claimButton.hidden = false;
      claimButton.textContent = record.reviewedBy ? 'Review started' : 'Claim and start review';
      claimButton.setAttribute('aria-disabled', String(Boolean(record.reviewedBy)));
      claimButton.onclick = () => {
        if (record.reviewedBy) return;
        askConfirmation(claimButton, {
          title: 'Start Project Head review?',
          message: 'This assigns the review to you. It does not approve the request.',
          action: 'Start review',
          run: () => {
            record.stage = 'review';
            record.reviewedBy = 'You · Project Head';
            if (record.record) record.record.dataset.stage = 'review';
            syncRecordRow(record);
            renderDetailsFromActive();
            requestAnimationFrame(() => claimButton.focus());
          },
        });
      };
    } else if (record.status === 'pending' && record.stage === 'review') {
      claimButton.hidden = false;
      claimButton.textContent = 'Review started';
      claimButton.setAttribute('aria-disabled', 'true');
      claimButton.onclick = (event) => event.preventDefault();
      if (record.handoffSent) {
        actionNote.textContent = 'Review handoff recorded in this local preview. No request was sent.';
        handoffForm.hidden = false;
        handoffForm.querySelectorAll('input, select, textarea').forEach((field) => { field.disabled = true; });
        const submit = handoffForm.querySelector('[type="submit"]');
        if (submit) {
          submit.textContent = 'Handoff recorded in preview';
          submit.setAttribute('aria-disabled', 'true');
          submit.disabled = false;
          submit.onclick = (event) => event.preventDefault();
        }
      } else {
        actionNote.textContent = 'Preview role: Project Head reviewer. Select a Facilitating Officer and record a handoff note for the final decision.';
        handoffForm.hidden = false;
        handoffForm.querySelectorAll('input, select, textarea, button').forEach((field) => { field.disabled = false; });
        const submit = handoffForm.querySelector('[type="submit"]');
        if (submit) submit.textContent = 'Complete review';
      }
    } else if (record.status === 'pending' && record.stage === 'approval') {
      if (record.handoffSent) {
        actionNote.textContent = 'Review handoff recorded in this local preview. No request was sent; the assigned Facilitating Officer records the final decision.';
        handoffForm.hidden = false;
        handoffForm.querySelectorAll('input, select, textarea').forEach((field) => { field.disabled = true; });
        const submit = handoffForm.querySelector('[type="submit"]');
        if (submit) {
          submit.textContent = 'Handoff recorded in preview';
          submit.setAttribute('aria-disabled', 'true');
          submit.disabled = false;
          submit.onclick = (event) => event.preventDefault();
        }
      } else {
        actionNote.textContent = 'The review is complete. The assigned Facilitating Officer records the final decision; this Project Head preview has no decision action.';
      }
    } else {
      actionNote.textContent = 'This request has a recorded status. Review its details and history; no further action is shown in this prototype state.';
    }
  }

  function renderDetailsFromActive() {
    if (!activeRecord) return;
    const title = document.querySelector('#detail-title');
    const status = document.querySelector('#detail-status');
    const workflow = document.querySelector('#detail-workflow');
    const approval = document.querySelector('#detail-approval');
    const reviewer = document.querySelector('#detail-reviewer');
    if (title) title.textContent = activeRecord.subject;
    if (status) setStatus(status, activeRecord.status, activeRecord.stage);
    if (reviewer) reviewer.textContent = activeRecord.reviewedBy || 'Configured Project Head';
    if (workflow) renderWorkflow(workflow, activeRecord);
    if (approval) {
      approval.textContent = activeRecord.stage === 'approval'
        ? 'Assigned Facilitating Officer · Awaiting final decision'
        : activeRecord.status === 'approved'
          ? 'Decision recorded · Completion remains separate'
          : 'Final approver is assigned when review is handed off';
    }
    renderReviewAction(activeRecord);
  }

  function askConfirmation(opener, { title, message, action, run }) {
    if (!confirmDialog) return;
    document.querySelector('#confirm-title').textContent = title;
    document.querySelector('#confirm-message').textContent = message;
    document.querySelector('#confirm-accept').textContent = action;
    confirmCallback = run;
    openDialog(confirmDialog, opener);
  }

  document.querySelector('#confirm-accept')?.addEventListener('click', () => {
    const action = confirmCallback;
    confirmCallback = null;
    closeDialog(confirmDialog);
    if (action) requestAnimationFrame(action);
  });
  document.querySelector('#confirm-cancel')?.addEventListener('click', () => {
    confirmCallback = null;
    closeDialog(confirmDialog);
  });

  const handoffForm = document.querySelector('#handoff-form');
  handoffForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!handoffForm.reportValidity() || !activeRecord || activeRecord.handoffSent) return;
    const submitter = handoffForm.querySelector('[type="submit"]');
    askConfirmation(submitter, {
      title: 'Complete Project Head review?',
      message: 'The selected Facilitating Officer will receive this request for the final decision.',
      action: 'Complete review',
      run: () => {
        const reviewerNote = handoffForm.querySelector('[name="review_note"]');
        const approver = handoffForm.querySelector('[name="approval_assignee_id"]');
        activeRecord.reviewedBy = activeRecord.reviewedBy || 'You · Project Head';
        activeRecord.reviewNote = reviewerNote?.value || '';
        activeRecord.approver = approver?.selectedOptions?.[0]?.textContent?.trim() || 'Selected Facilitating Officer';
        activeRecord.stage = 'approval';
        activeRecord.handoffSent = true;
        if (activeRecord.record) activeRecord.record.dataset.stage = 'approval';
        syncRecordRow(activeRecord);
        handoffForm.querySelectorAll('input, select, textarea').forEach((field) => { field.disabled = true; });
        const button = handoffForm.querySelector('[type="submit"]');
        if (button) {
          button.textContent = 'Handoff recorded in preview';
          button.setAttribute('aria-disabled', 'true');
          button.disabled = false;
          button.onclick = (nextEvent) => nextEvent.preventDefault();
        }
        const live = document.querySelector('#prototype-status');
        if (live) live.textContent = 'Review handoff recorded locally. No request was sent.';
        renderDetailsFromActive();
        requestAnimationFrame(() => button?.focus());
      },
    });
  });

  const searchInput = document.querySelector('#request-search');
  const committeeFilter = document.querySelector('#committee-filter');
  const statusFilter = document.querySelector('#status-filter');
  const overdueFilter = document.querySelector('#overdue-filter');
  const resultCount = document.querySelector('#result-count');
  const empty = document.querySelector('#request-empty');
  function applyFilters() {
    const rows = [...document.querySelectorAll('[data-request-row]')];
    if (!rows.length) return;
    const query = (searchInput?.value || '').trim().toLowerCase();
    const committee = committeeFilter?.value || '';
    const status = statusFilter?.value || '';
    const overdue = Boolean(overdueFilter?.checked);
    let visible = 0;
    rows.forEach((row) => {
      const matches = (!query || row.dataset.search?.toLowerCase().includes(query))
        && (!committee || row.dataset.committee === committee)
        && (!status || row.dataset.status === status)
        && (!overdue || row.dataset.overdue === 'true');
      row.hidden = !matches;
      if (matches) visible += 1;
    });
    if (resultCount) resultCount.textContent = `${visible} ${visible === 1 ? 'request' : 'requests'}`;
    if (empty) empty.hidden = visible !== 0;
  }
  document.querySelector('#request-filters')?.addEventListener('submit', (event) => event.preventDefault());
  [searchInput, committeeFilter, statusFilter, overdueFilter].filter(Boolean).forEach((control) => {
    control.addEventListener('input', applyFilters);
    control.addEventListener('change', applyFilters);
  });
  function resetFilters() {
    if (searchInput) searchInput.value = '';
    if (committeeFilter) committeeFilter.value = '';
    if (statusFilter) statusFilter.value = '';
    if (overdueFilter) overdueFilter.checked = false;
    applyFilters();
    searchInput?.focus();
  }
  document.querySelectorAll('[data-reset-filters]').forEach((button) => button.addEventListener('click', resetFilters));
  applyFilters();

  const form = document.querySelector('#request-create-form');
  function clearFormError(control) {
    const error = form?.querySelector(`[data-error-for="${control.id}"]`);
    error?.remove();
    control.removeAttribute('aria-invalid');
    const descriptions = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean).filter((id) => id !== `${control.id}-error`);
    if (descriptions.length) control.setAttribute('aria-describedby', descriptions.join(' '));
    else control.removeAttribute('aria-describedby');
  }
  form?.querySelectorAll('input, select, textarea').forEach((control) => {
    control.addEventListener('input', () => { if (control.validity.valid) clearFormError(control); });
    control.addEventListener('change', () => { if (control.validity.valid) clearFormError(control); });
  });
  form?.addEventListener('submit', (event) => {
    event.preventDefault();
    const summary = document.querySelector('#submission-preview');
    const live = document.querySelector('#create-status');
    if (!form.checkValidity()) {
      const invalid = form.querySelector(':invalid');
      if (invalid) {
        clearFormError(invalid);
        const label = invalid.labels?.[0]?.textContent?.replace('*', '').trim() || 'This field';
        const error = document.createElement('p');
        error.className = 'inline-error';
        const errorId = `${invalid.id || invalid.name}-error`;
        error.id = errorId;
        error.dataset.errorFor = invalid.id;
        error.setAttribute('role', 'alert');
        error.textContent = invalid.type === 'checkbox' ? 'Consent is required to continue.' : `Complete ${label.toLowerCase()} before previewing the request.`;
        invalid.closest('.field, .consent-label')?.insertAdjacentElement('afterend', error);
        invalid.setAttribute('aria-invalid', 'true');
        const descriptions = (invalid.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        invalid.setAttribute('aria-describedby', [...descriptions, errorId].join(' '));
        invalid.focus({ preventScroll: true });
        invalid.scrollIntoView({ block: 'center', behavior: 'auto' });
        if (live) live.textContent = `Check the form. ${error.textContent}`;
      }
      return;
    }
    const subject = form.querySelector('[name="request_type"]')?.value || 'Fund request';
    const organization = form.querySelector('[name="org"]')?.value || 'Your organization';
    if (summary) {
      summary.hidden = false;
      summary.querySelector('[data-preview-title]').textContent = `${subject} · ${organization}`;
      summary.querySelector('[data-preview-copy]').textContent = 'Form checks passed. This local preview has not created or sent a request.';
    }
    if (live) live.textContent = 'Preview ready. No request was submitted.';
    summary?.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });

  if (location.hash.startsWith('#request-')) {
    const trigger = document.querySelector(`[data-request-row][data-id="${CSS.escape(location.hash.slice(1).replace('request-', ''))}"] [data-open-details]`);
    if (trigger) {
      renderDetails(trigger);
      openDialog(statusDialog, trigger);
    }
  }
})();
