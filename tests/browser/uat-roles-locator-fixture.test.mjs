// Offline regression for the uat-roles CADS decision-form locator on the full workspace.
// No Laravel server or database.
import test from 'node:test';
import assert from 'node:assert/strict';
import { importPlaywright, launchBrowser } from './lib/app-server.mjs';
import { memberDecideEndpoint, requestWorkspaceLocators } from './lib/request-dialog.mjs';

const requestCard = (id, subject) => {
  const modalId = `committee-request-member-${id}`;
  return `
  <article data-request-card="${modalId}" aria-labelledby="${modalId}-card-title">
    <h2 id="${modalId}-card-title"><button type="button" data-open-modal="${modalId}">${subject}</button></h2>
    <a class="request-card-detail" href="/member/committee-requests/${id}">View details</a>
  </article>
  <div id="${modalId}" data-request-overview-modal role="dialog" hidden><p>Compact read-only overview</p><a href="/member/committee-requests/${id}">View full details</a></div>
  <main class="cr-workspace" data-request-id="${id}">
    <form method="POST" action="/member/committee-requests/${id}/decide" class="request-workflow-form" data-confirm data-confirm-review="decision">
      <label for="${modalId}-decision">Final decision</label>
      <select id="${modalId}-decision" name="status" required><option value="approved">Approve</option></select>
      <button type="submit">Record final decision</button>
    </form>
  </main>`;
};

const fixture = `<!doctype html><main>
  <form method="POST" action="/logout"><button>Log out</button></form>
  ${requestCard(1, 'UAT document tracking request')}
  ${requestCard(2, 'Unrelated request')}
</main>`;

test('seeded CADS decision field resolves to exactly its own decide form', async () => {
  const browser = await launchBrowser(await importPlaywright());
  try {
    const page = await browser.newPage();
    await page.setContent(fixture);
    const seededCard = page.getByRole('article', { name: 'UAT document tracking request', exact: true });
    assert.equal(await seededCard.count(), 1);
    const dialogId = await seededCard.getByRole('button', { name: 'UAT document tracking request' }).getAttribute('data-open-modal');
    assert.equal(dialogId, 'committee-request-member-1');

    const { workspace, decision, decisionForm } = requestWorkspaceLocators(page, 1);
    assert.equal(await workspace.getAttribute('data-request-id'), '1');
    assert.equal(await seededCard.getByRole('link', { name: 'View details' }).getAttribute('href'), '/member/committee-requests/1');
    assert.equal(await decision.count(), 1, 'seeded decision field resolves');
    assert.equal(await decisionForm.count(), 1, 'containing form resolves exactly once');
    assert.equal(await decisionForm.getAttribute('action'), memberDecideEndpoint(dialogId));
    assert.equal(await decisionForm.getAttribute('action'), '/member/committee-requests/1/decide');
    assert.equal(await decisionForm.getByRole('button', { name: 'Record final decision' }).count(), 1);
    assert.equal(await page.locator('#committee-request-member-1[data-request-overview-modal] form').count(), 0, 'overview remains read-only');
  } finally {
    await browser.close();
  }
});

test('an unrelated request card cannot satisfy the seeded decision-form locator', async () => {
  const browser = await launchBrowser(await importPlaywright());
  try {
    const page = await browser.newPage();
    await page.setContent(fixture);
    const seeded = requestWorkspaceLocators(page, 1);
    const other = requestWorkspaceLocators(page, 2);
    assert.equal(await other.decisionForm.getAttribute('action'), '/member/committee-requests/2/decide');
    assert.notEqual(await seeded.decisionForm.getAttribute('action'), await other.decisionForm.getAttribute('action'));
    // Without the seeded field nothing resolves: no global or neighbouring form is picked up.
    await page.locator('[id="committee-request-member-1-decision"]').evaluate((el) => el.remove());
    assert.equal(await seeded.decisionForm.count(), 0);
    assert.equal(await other.decisionForm.count(), 1);
  } finally {
    await browser.close();
  }
});
