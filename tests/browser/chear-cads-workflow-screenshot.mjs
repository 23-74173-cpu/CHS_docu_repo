// Authorized CHEAR/CADS-only workflow screenshot capture. Never opens /admin.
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
const committees = [
  { key: 'chear', label: 'CHEAR', kind: 'assistance' },
  { key: 'cads', label: 'CADS', kind: 'tracking' },
];
const accounts = {};
const seeds = [];
const authorities = [];
for (const committee of committees) {
  for (const [role, position] of [['ph', 'Project Head'], ['cm', 'Member'], ['fo', 'Facilitating Officer']]) {
    const key = `${committee.key}.${role}`;
    const email = `qa.screenshot.${committee.key}.${role}.${tag}@example.test`;
    accounts[key] = { name: `Screenshot ${committee.label} ${role.toUpperCase()} ${tag}`, email, password, committee: committee.key };
    seeds.push({ name: accounts[key].name, email, password, role: 'member', assignments: [{ committee_key: committee.key, position }] });
    if (role === 'ph') authorities.push({ committee_key: committee.key, stage: 'review', email });
    if (role === 'fo') authorities.push({ committee_key: committee.key, stage: 'approval', email });
  }
}

const chromium = await importPlaywright();
const { base, stop } = await bootApp({ seeds, workflowAuthorities: authorities });
const browser = await launchBrowser(chromium);
const captured = [];

async function shot(page, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(180);
  const file = path.join(workflowDir, `${name}-${tag}-${width}.png`);
  await page.screenshot({ path: file, fullPage: true, animations: 'disabled' });
  captured.push(file);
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

async function openRequest(page, requestId, label) {
  await page.goto(`${base}/member/committee-requests/${requestId}`, { waitUntil: 'networkidle' });
  if (await page.locator(`.cr-workspace[data-request-id="${requestId}"]`).count() !== 1) throw new Error(`${label}: workspace ${requestId} missing`);
}

async function createDraft(page, committee, subject) {
  await page.goto(`${base}/member/committee-requests/${committee.key}/create`, { waitUntil: 'networkidle' });
  await page.locator('#consent').check();
  if (committee.kind === 'assistance') {
    await page.locator('#org').fill('Synthetic Council Organization');
    await page.locator('#assistance-type').fill(subject);
    await page.locator('#event-date').fill('December 10, 2026');
    await page.locator('#details').fill(subject);
  } else {
    for (const [id, value] of [['document-type', 'Synthetic report'], ['document-link', 'https://example.test/synthetic-report'], ['project-title', subject], ['position-category', 'Student organization'], ['specified-position', 'Records officer'], ['finalization-status', 'Final']]) await page.locator(`#${id}`).fill(value);
  }
  await page.getByRole('button', { name: 'Save request draft', exact: true }).click();
  await confirm(page, `${committee.key}-save-draft`);
  await page.waitForURL(url => url.pathname === '/member/committee-requests');
  const cards = page.locator('[data-request-card]').filter({ hasText: subject });
  if (await cards.count() !== 1) throw new Error(`${committee.label}: expected one uniquely identified saved request card for ${subject}, found ${await cards.count()}`);
  const identity = await cards.first().getAttribute('data-request-card');
  const match = /^committee-request-member-(\d+)$/.exec(identity ?? '');
  if (!match) throw new Error(`${committee.label}: saved draft did not expose a request ID`);
  return match[1];
}

async function workflow(committee, decision = 'approved') {
  const subject = `Screenshot ${committee.label} workflow ${tag}`;
  const ph = accounts[`${committee.key}.ph`];
  const cm = accounts[`${committee.key}.cm`];
  const fo = accounts[`${committee.key}.fo`];
  let page = await browser.newPage();
  await login(page, ph);
  const requestId = await createDraft(page, committee, subject);
  await openRequest(page, requestId, `${committee.label} draft`);
  await shot(page, `${committee.key}-project-head-draft`, 1440);
  await shot(page, `${committee.key}-project-head-draft`, 390);
  const reviewer = page.locator('select[name="assigned_reviewer_id"]');
  if (await reviewer.count() !== 1) throw new Error(`${committee.label}: Project Head submission control missing`);
  const reviewerOptions = await reviewer.locator('option').allTextContents();
  const reviewerOption = reviewer.locator('option', { hasText: cm.name });
  if (await reviewerOption.count() !== 1) {
    throw new Error(`${committee.label}: Committee Member option missing; rendered options=${JSON.stringify(reviewerOptions)}`);
  }
  const reviewerValue = await reviewerOption.getAttribute('value');
  if (!reviewerValue) throw new Error(`${committee.label}: Committee Member option has no value`);
  await reviewer.selectOption(reviewerValue);
  await page.getByRole('button', { name: 'Submit request for review', exact: true }).click();
  await confirm(page, `${committee.key}-project-head-submit`);
  await page.close();

  page = await browser.newPage();
  await login(page, cm);
  await openRequest(page, requestId, `${committee.label} review`);
  await shot(page, `${committee.key}-committee-member-review`, 768);
  await shot(page, `${committee.key}-committee-member-review`, 390);
  const approver = page.locator('select[name="approval_assignee_id"]');
  const approverLabel = `${fo.name} · Facilitating Officer`;
  const approverOption = approver.locator('option', { hasText: approverLabel });
  if (await approver.count() !== 1 || await approverOption.count() !== 1) throw new Error(`${committee.label}: Facilitating Officer option missing`);
  const approverValue = await approverOption.getAttribute('value');
  if (!approverValue) throw new Error(`${committee.label}: Facilitating Officer option has no value`);
  await approver.selectOption(approverValue);
  await page.locator('textarea[name="review_note"]').fill(`${committee.label} synthetic review completed for screenshot QA.`);
  await page.getByRole('button', { name: 'Complete review', exact: true }).click();
  await confirm(page, `${committee.key}-committee-member-review-complete`);
  await page.close();

  page = await browser.newPage();
  await login(page, fo);
  await openRequest(page, requestId, `${committee.label} decision`);
  await shot(page, `${committee.key}-facilitating-officer-pending`, 1440);
  await shot(page, `${committee.key}-facilitating-officer-pending`, 390);
  await page.locator('select[name="status"]').selectOption({ label: decision === 'approved' ? 'Approve' : 'Decline' });
  await page.locator('textarea[name="response_note"]').fill(`${committee.label} synthetic ${decision} decision for screenshot QA.`);
  await page.getByRole('button', { name: 'Record final decision', exact: true }).click();
  await confirm(page, `${committee.key}-facilitating-officer-${decision}`);
  await openRequest(page, requestId, `${committee.label} final state`);
  await shot(page, `${committee.key}-${decision}-history`, 1440);
  await shot(page, `${committee.key}-${decision}-history`, 390);
  if (decision === 'approved') {
    const complete = page.getByRole('button', { name: 'Mark completed', exact: true });
    if (await complete.count() === 1) {
      await page.locator('textarea[name="resolution_notes"]').fill(`${committee.label} synthetic completion for screenshot QA.`);
      await complete.click();
      await confirm(page, `${committee.key}-completion`);
      await openRequest(page, requestId, `${committee.label} completed`);
      await shot(page, `${committee.key}-completed-history`, 390);
    }
  }
  await page.close();
  return { committee: committee.label, requestId, decision };
}

try {
  const results = [];
  for (const committee of committees) results.push(await workflow(committee));
  console.log(JSON.stringify({ captured: captured.length, results, scope: 'non-admin CHEAR/CADS workflow capture' }));
} finally {
  await browser.close();
  await stop();
}
