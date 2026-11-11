// Locators for one committee-request details dialog (resources/views/committee-requests/
// _details.blade.php), every one scoped to that dialog. Shared by uat-roles.mjs and its offline
// locator fixture so both exercise the same locator code.

export function requestDialogLocators(page, dialogId) {
  const dialog = page.locator(`[id="${dialogId}"]`);
  const workflowTab = dialog.locator(`[id="${dialogId}-tab-workflow"][role="tab"]`);
  const workflowPanel = dialog.locator(`[id="${dialogId}-workflow-panel"][role="tabpanel"]`);
  const decision = workflowPanel.locator(`[id="${dialogId}-decision"]`);
  // The closest form around this request's own decision field; a `has:` filter would resolve
  // the already-scoped field inside each candidate form and never match.
  const decisionForm = decision.locator('xpath=ancestor::form[1]');
  return { dialog, workflowTab, workflowPanel, decision, decisionForm };
}

// Member-portal dialog ids are `committee-request-member-{id}` (committee-requests/_card.blade.php).
export function memberDecideEndpoint(dialogId) {
  const match = /^committee-request-member-(\d+)$/.exec(dialogId ?? '');
  return match ? `/member/committee-requests/${match[1]}/decide` : null;
}
