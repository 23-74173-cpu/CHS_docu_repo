// Authorized non-admin screenshot capture. Uses only the guarded browser-write
// target, creates run-tagged synthetic members/requests, and never opens /admin.
import { randomBytes } from 'node:crypto';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/tmp/opencode/chs-uim-screenshot-capture-20261124';
const publicDir = path.join(output, '01-public-and-guest');
const memberDir = path.join(output, '02-member-portal');
const workflowDir = path.join(output, '03-committee-workflows');
for (const directory of [publicDir, memberDir, workflowDir]) mkdirSync(directory, { recursive: true, mode: 0o700 });

const tag = randomBytes(6).toString('hex');
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff; refusing ephemeral account passwords.');
const committees = [
  { key: 'cfim', kind: 'funds', label: 'CFIM' },
  { key: 'chear', kind: 'assistance', label: 'CHEAR' },
  { key: 'cads', kind: 'tracking', label: 'CADS' },
];
const accounts = {};
const seeds = [];
const authorities = [];
for (const committee of committees) {
  for (const [role, position] of [['ph', 'Project Head'], ['cm', 'Member'], ['fo', 'Facilitating Officer']]) {
    const key = `${committee.key}.${role}`;
    const email = `qa.screenshot.${committee.key}.${role}.${tag}@example.test`;
    accounts[key] = { key, email, name: `Screenshot ${committee.label} ${role.toUpperCase()} ${tag}`, committee: committee.key };
    seeds.push({
      name: accounts[key].name,
      email,
      password,
      role: 'member',
      committee: committee.key,
      assignments: [{ committee_key: committee.key, position }],
    });
    if (role === 'ph') authorities.push({ committee_key: committee.key, stage: 'review', email });
    if (role === 'fo') authorities.push({ committee_key: committee.key, stage: 'approval', email });
  }
}

const chromium = await importPlaywright();
const { base, stop } = await bootApp({ seeds, workflowAuthorities: authorities });
const browser = await launchBrowser(chromium);
const captured = [];

async function capture(page, directory, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(180);
  const file = path.join(directory, `${name}-${tag}-${width}.png`);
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

async function confirm(page) {
  const modal = page.locator('#uimConfirmModal.is-open');
  await modal.waitFor();
  const response = page.waitForResponse(r => r.request().method() === 'POST' && r.request().resourceType() === 'document');
  await modal.locator('#uimConfirmGo').click();
  const result = await response;
  if (result.status() !== 302) throw new Error(`Unexpected workflow response: ${result.status()}`);
  await page.waitForLoadState('networkidle');
}

async function openRequest(page, requestId, label) {
  await page.goto(`${base}/member/committee-requests/${requestId}`, { waitUntil: 'networkidle' });
  const workspace = page.locator(`.cr-workspace[data-request-id="${requestId}"]`);
  if (await workspace.count() !== 1) throw new Error(`Expected request workspace ${requestId} for ${label}, found ${await workspace.count()}`);
  if (await page.locator('[data-request-card]').count() > 1) throw new Error(`Unexpected list cards on request workspace ${requestId}`);
  await page.waitForLoadState('networkidle');
}

async function createDraft(page, committee, subject) {
  await page.goto(`${base}/member/committee-requests/${committee.key}/create`, { waitUntil: 'networkidle' });
  await page.locator('#consent').check();
  if (committee.kind === 'funds') {
    await page.locator('#org').fill('Synthetic Council Organization');
    await page.locator('#request-type').selectOption({ label: 'Fund request' });
    await page.locator('#amount').fill('2500');
    await page.locator('#description').fill(subject);
  } else if (committee.kind === 'assistance') {
    await page.locator('#org').fill('Synthetic Council Organization');
    await page.locator('#assistance-type').fill('Event support');
    await page.locator('#event-date').fill('December 10, 2026');
    await page.locator('#details').fill(subject);
  } else {
    for (const [id, value] of [['document-type', 'Synthetic report'], ['document-link', 'https://example.test/synthetic-report'], ['project-title', subject], ['position-category', 'Student organization'], ['specified-position', 'Records officer'], ['finalization-status', 'Final']]) await page.locator(`#${id}`).fill(value);
  }
  await page.getByRole('button', { name: 'Save request draft', exact: true }).click();
  await confirm(page);
  await page.waitForURL(url => url.pathname === '/member/committee-requests');
  const newestCard = page.locator('[data-request-card]').first();
  const identity = await newestCard.getAttribute('data-request-card');
  const match = /^committee-request-member-(\d+)$/.exec(identity ?? '');
  if (!match) throw new Error(`Saved ${committee.label} request did not expose a stable request ID.`);
  return match[1];
}

try {
  const publicPage = await browser.newPage();
  await publicPage.goto(base, { waitUntil: 'networkidle' });
  await capture(publicPage, publicDir, 'authenticated-run-public-landing', 1440);
  await capture(publicPage, publicDir, 'authenticated-run-public-landing', 390);
  await publicPage.close();

  for (const [index, account] of Object.values(accounts).filter(a => a.key.endsWith('.ph')).entries()) {
    const page = await browser.newPage();
    await login(page, account);
    for (const route of ['/member/dashboard', '/member/documents', '/member/requests', '/member/my-requests', '/member/committee-requests', '/member/guest-requests', '/member/profile', '/member/search', '/member/tasks']) {
      await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
      const safe = route.slice(1).replaceAll('/', '-').replaceAll('?', '-').replaceAll('=', '-');
      await capture(page, memberDir, `${account.committee}-${safe}`, index === 0 ? 1440 : 390);
    }
    await page.close();
  }

  for (const committee of committees) {
    const subject = `Screenshot ${committee.label} workflow ${tag}`;
    const ph = accounts[`${committee.key}.ph`];
    const cm = accounts[`${committee.key}.cm`];
    const fo = accounts[`${committee.key}.fo`];
    let page = await browser.newPage();
    await login(page, ph);
    const requestId = await createDraft(page, committee, subject);
    await openRequest(page, requestId, `${committee.label} Project Head draft`);
    await capture(page, workflowDir, `${committee.key}-project-head-draft`, 1440);
    await capture(page, workflowDir, `${committee.key}-project-head-draft`, 390);
    const reviewer = page.locator('select[name="assigned_reviewer_id"]');
    await reviewer.selectOption({ label: accounts[`${committee.key}.cm`].name });
    await page.getByRole('button', { name: 'Submit request for review', exact: true }).click();
    await confirm(page);
    await page.close();

    page = await browser.newPage();
    await login(page, cm);
    await openRequest(page, requestId, `${committee.label} Committee Member review`);
    await capture(page, workflowDir, `${committee.key}-committee-member-review`, 768);
    await capture(page, workflowDir, `${committee.key}-committee-member-review`, 390);
    await page.locator('select[name="approval_assignee_id"]').selectOption({ label: `${accounts[`${committee.key}.fo`].name} · Facilitating Officer` });
    await page.locator('textarea[name="review_note"]').fill('Synthetic committee review completed and handed off for decision.');
    await page.getByRole('button', { name: 'Complete review', exact: true }).click();
    await confirm(page);
    await page.close();

    page = await browser.newPage();
    await login(page, fo);
    await openRequest(page, requestId, `${committee.label} Facilitating Officer decision`);
    await capture(page, workflowDir, `${committee.key}-facilitating-officer-pending-decision`, 1440);
    await capture(page, workflowDir, `${committee.key}-facilitating-officer-pending-decision`, 390);
    await page.locator('select[name="status"]').selectOption('approved');
    await page.locator('textarea[name="response_note"]').fill('Synthetic approval recorded for screenshot QA.');
    await page.getByRole('button', { name: 'Record final decision', exact: true }).click();
    await confirm(page);
    await openRequest(page, requestId, `${committee.label} approved request`);
    await capture(page, workflowDir, `${committee.key}-approved-awaiting-completion`, 1440);
    const completion = page.getByRole('button', { name: 'Mark completed', exact: true });
    if (await completion.count()) {
      await page.locator('textarea[name="resolution_notes"]').fill('Synthetic completion recorded for screenshot QA.');
      await completion.click();
      await confirm(page);
      await openRequest(page, requestId, `${committee.label} completed request`);
      await capture(page, workflowDir, `${committee.key}-completed`, 390);
    }
    await page.close();
  }
} finally {
  await browser.close();
  await stop();
}

console.log(JSON.stringify({ captured: captured.length, committees: committees.map(c => c.key), scope: 'non-admin synthetic browser-write capture' }));
