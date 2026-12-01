// Authorized CFIM-only workflow screenshot capture. Never opens /admin.
import { randomBytes } from 'node:crypto';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/home/joed/chs-uim-qa-screenshots';
const workflowDir = path.join(output, '03-committee-workflows');
mkdirSync(workflowDir, { recursive: true, mode: 0o700 });
const tag = randomBytes(6).toString('hex');
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff; refusing ephemeral account passwords.');
const actor = (role, position) => ({
  role,
  name: `CFIM Screenshot ${role.toUpperCase()} ${tag}`,
  email: `qa.screenshot.cfim.${role}.${tag}@example.test`,
  password,
  account: { committee_key: 'cfim', position },
});
const ph = actor('ph', 'Project Head');
const cm = actor('cm', 'Member');
const fo = actor('fo', 'Facilitating Officer');
const subject = `CFIM screenshot workflow ${tag}`;
const captures = [];

const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: [ph, cm, fo].map(({ name, email, password, account }) => ({ name, email, password, role: 'member', assignments: [account] })),
  workflowAuthorities: [
    { committee_key: 'cfim', stage: 'review', email: ph.email },
    { committee_key: 'cfim', stage: 'approval', email: fo.email },
  ],
});
const browser = await launchBrowser(chromium);

async function shot(page, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(180);
  const file = path.join(workflowDir, `cfim-${name}-${tag}-${width}.png`);
  await page.screenshot({ path: file, fullPage: true, animations: 'disabled' });
  captures.push(file);
}

async function login(page, account) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.locator('#email').fill(account.email);
  await page.locator('#password').fill(password);
  await page.getByRole('button', { name: /sign in|log in/i }).click();
  await page.waitForURL(url => url.pathname.startsWith('/member/'));
}

async function confirm(page, name) {
  const modal = page.locator('#uimConfirmModal.is-open');
  await modal.waitFor();
  await shot(page, `${name}-confirmation`, 390);
  const response = page.waitForResponse(r => r.request().method() === 'POST' && r.request().resourceType() === 'document');
  await modal.locator('#uimConfirmGo').click();
  const result = await response;
  if (result.status() !== 302) throw new Error(`${name}: expected 302, got ${result.status()}`);
  await page.waitForLoadState('networkidle');
}

async function openRequest(page, requestId, state) {
  await page.goto(`${base}/member/committee-requests/${requestId}`, { waitUntil: 'networkidle' });
  const workspace = page.locator(`.cr-workspace[data-request-id="${requestId}"]`);
  if (await workspace.count() !== 1) throw new Error(`${state}: request workspace ${requestId} not found`);
  return workspace;
}

try {
  const page = await browser.newPage();
  await login(page, ph);
  await page.goto(`${base}/member/committee-requests/cfim/create`, { waitUntil: 'networkidle' });
  await page.locator('#consent').check();
  await page.locator('#org').fill('Synthetic CFIM screenshot organization');
  await page.locator('#request-type').selectOption({ label: 'Fund request' });
  await page.locator('#amount').fill('2500');
  await page.locator('#description').fill(subject);
  await page.getByRole('button', { name: 'Save request draft', exact: true }).click();
  await confirm(page, 'project-head-save-draft');
  await page.waitForURL(url => url.pathname === '/member/committee-requests');
  const card = page.locator('[data-request-card]').first();
  const identity = await card.getAttribute('data-request-card');
  const match = /^committee-request-member-(\d+)$/.exec(identity ?? '');
  if (!match) throw new Error('saved CFIM draft did not expose a stable request ID');
  const requestId = match[1];
  await openRequest(page, requestId, 'project-head-draft');
  await shot(page, 'project-head-draft', 1440);
  await shot(page, 'project-head-draft', 390);

  const reviewer = page.locator('select[name="assigned_reviewer_id"]');
  if (await reviewer.count() !== 1) throw new Error('Project Head submission authority did not expose assigned_reviewer_id');
  const reviewerOption = await reviewer.locator('option', { hasText: cm.name }).first();
  if (await reviewerOption.count() !== 1) throw new Error('CFIM Committee Member option missing');
  await reviewer.selectOption({ label: cm.name });
  await page.getByRole('button', { name: 'Submit request for review', exact: true }).click();
  await confirm(page, 'project-head-submit');
  await page.close();

  const reviewPage = await browser.newPage();
  await login(reviewPage, cm);
  await openRequest(reviewPage, requestId, 'committee-member-review');
  await shot(reviewPage, 'committee-member-review', 768);
  await shot(reviewPage, 'committee-member-review', 390);
  const approver = reviewPage.locator('select[name="approval_assignee_id"]');
  if (await approver.count() !== 1) throw new Error('Committee Member review did not expose approval assignee');
  const approverLabel = `${fo.name} · Facilitating Officer`;
  if (await approver.locator('option', { hasText: approverLabel }).count() !== 1) throw new Error('CFIM Facilitating Officer option missing');
  await approver.selectOption({ label: approverLabel });
  await reviewPage.locator('textarea[name="review_note"]').fill('Synthetic CFIM review completed for screenshot QA.');
  await reviewPage.getByRole('button', { name: 'Complete review', exact: true }).click();
  await confirm(reviewPage, 'committee-member-complete-review');
  await reviewPage.close();

  const decisionPage = await browser.newPage();
  await login(decisionPage, fo);
  await openRequest(decisionPage, requestId, 'facilitating-officer-decision');
  await shot(decisionPage, 'facilitating-officer-pending-decision', 1440);
  await shot(decisionPage, 'facilitating-officer-pending-decision', 390);
  const decision = decisionPage.locator('select[name="status"]');
  if (await decision.count() !== 1) throw new Error('Facilitating Officer decision control missing');
  await decision.selectOption({ label: 'Approve' });
  await decisionPage.locator('textarea[name="response_note"]').fill('Synthetic CFIM approval recorded for screenshot QA.');
  await decisionPage.getByRole('button', { name: 'Record final decision', exact: true }).click();
  await confirm(decisionPage, 'facilitating-officer-approval');
  await openRequest(decisionPage, requestId, 'approved-request');
  await shot(decisionPage, 'approved-request-history', 1440);
  await shot(decisionPage, 'approved-request-history', 390);
  const complete = decisionPage.getByRole('button', { name: 'Mark completed', exact: true });
  if (await complete.count() === 1) {
    await decisionPage.locator('textarea[name="resolution_notes"]').fill('Synthetic CFIM request completion recorded for screenshot QA.');
    await complete.click();
    await confirm(decisionPage, 'request-completion');
    await openRequest(decisionPage, requestId, 'completed-request');
    await shot(decisionPage, 'completed-request-history', 390);
  }
  await decisionPage.close();
} finally {
  await browser.close();
  await stop();
}

console.log(JSON.stringify({ captured: captures.length, committee: 'cfim', scope: 'non-admin workflow only' }));
