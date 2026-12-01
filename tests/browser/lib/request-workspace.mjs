// A1 page navigation only. No app boot, fixture writes or browser launch on import.
import assert from 'node:assert/strict';

export async function openRequestWorkspace(page, base, subject, portal = 'member') {
  assert.ok(['member', 'admin'].includes(portal), 'known portal required');
  const listUrl = new URL(`/${portal}/committee-requests`, base);
  listUrl.searchParams.set('q', subject);
  const listed = await page.goto(listUrl.href, { waitUntil: 'networkidle' });
  assert.equal(listed?.status(), 200, 'authorized request list GET');
  const card = page.getByRole('article', { name: subject, exact: true });
  assert.equal(await card.count(), 1, 'exactly one owned synthetic request; no first-match fallback');
  const identity = await card.getAttribute('data-request-card');
  const match = new RegExp(`^committee-request-${portal}-(\\d+)$`).exec(identity ?? '');
  assert.ok(match, 'card must identify a request in this portal');
  const requestId = match[1];
  const listText = await card.innerText();
  const isApproved = await card.locator('.request-row-state .status-badge.is-approved').count() === 1;
  const link = card.getByRole('link', { name: /^View details for / });
  assert.equal(await link.count(), 1, 'one authorized details link');
  const href = await link.getAttribute('href');
  assert.ok(href, 'details link has a destination');
  const detailUrl = new URL(href, base);
  const detailPath = `/${portal}/committee-requests/${requestId}`;
  assert.equal(detailUrl.origin, new URL(base).origin, 'same-origin details only');
  assert.equal(detailUrl.pathname, detailPath, 'details belong to the selected request');
  assert.equal(detailUrl.searchParams.get('q'), subject, 'list query survives detail navigation');
  await Promise.all([page.waitForURL(detailUrl.href), link.click()]);
  const workspace = page.locator('.cr-workspace');
  assert.equal(await workspace.count(), 1, 'one continuous request workspace');
  await workspace.waitFor({ state: 'visible' });
  assert.equal(await workspace.locator('[role="tablist"]').count(), 0, 'A1 request sections are not tabbed');
  return { workspace, listText, isApproved, requestId, detailPath, listUrl: listUrl.href };
}
