// Portal-local route helper and locator for a single Committee Request workspace.

export function requestWorkspaceLocators(page, requestId) {
  const workspace = page.locator(`.cr-workspace[data-request-id="${requestId}"]`);
  const decision = workspace.locator(`[id="committee-request-member-${requestId}-decision"]`);
  const decisionForm = decision.locator('xpath=ancestor::form[1]');
  return { workspace, decision, decisionForm };
}

// Member-portal dialog ids are `committee-request-member-{id}` (committee-requests/_card.blade.php).
export function memberDecideEndpoint(dialogId) {
  const match = /^committee-request-member-(\d+)$/.exec(dialogId ?? '');
  return match ? `/member/committee-requests/${match[1]}/decide` : null;
}
