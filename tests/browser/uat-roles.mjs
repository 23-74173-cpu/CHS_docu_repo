// Full local UAT smoke checks against the guarded unified browser database.
// Separately authorized runs only: scripts/qa/test-browser.sh tests/browser/uat-roles.mjs

import fs from 'node:fs';
import { randomBytes } from 'node:crypto';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';
import { memberDecideEndpoint } from './lib/request-dialog.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const password = process.env.UIM_UNIFIED_QA === '1'
  ? process.env.UAT_PASSWORD
  : randomBytes(24).toString('hex');
if (!password) throw new Error('UAT_PASSWORD is required for unified browser QA.');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
const browser = await launchBrowser(chromium);
// Private (0700) per-run evidence directory; kept after the run and reported below.
const screenshotDir = fs.mkdtempSync(path.join(tmpdir(), 'uim-uat-'));
console.log(`UAT screenshots: ${screenshotDir}`);

if (process.env.UIM_UNIFIED_QA !== '1') {
  artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
}

const roles = [
  { key: 'cfim', email: 'uat.cfim.member@example.test', width: 320, height: 700 },
  { key: 'chear', email: 'uat.chear.member@example.test', width: 768, height: 900 },
  { key: 'cads', email: 'uat.cads.member@example.test', width: 1024, height: 768 },
  { key: 'multi', email: 'uat.multi.committee@example.test', width: 1280, height: 900 },
  { key: 'secretariat', email: 'uat.cads.secretariat@example.test', width: 1280, height: 900 },
  { key: 'executive', email: 'uat.higher.executive@example.test', width: 1440, height: 900, portal: 'admin' },
  { key: 'vp_internal', email: 'uat.vp.internal@example.test', width: 1280, height: 900, portal: 'admin' },
  { key: 'vp_external', email: 'uat.vp.external@example.test', width: 1440, height: 900, portal: 'admin' },
  { key: 'adviser', email: 'uat.adviser@example.test', width: 1920, height: 1080, portal: 'admin' },
  { key: 'unassigned', email: 'uat.unassigned@example.test', width: 390, height: 844 },
];

async function login(page, account) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', account.email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${account.portal || 'member'}/`));
}

async function checkRoute(page, account, route, status, heading = null) {
  const response = await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
  ok(response?.status() === status, `${account.key} receives HTTP ${status} for ${route} (actual: ${response?.status()})`);
  ok(new URL(page.url()).pathname === new URL(route, base).pathname, `${account.key} stays on ${route}`);
  const expectedHeading = status === 403 ? 'Not allowed here' : heading;
  const hasPageContent = expectedHeading
    ? await page.getByRole('heading', { level: 1, name: expectedHeading, exact: true }).count() === 1
    : await page.locator('main').isVisible();
  ok(hasPageContent, `${account.key} sees ${status === 403 ? 'denial' : 'page'} content for ${route}`);
  return page.locator('body').textContent();
}

async function checkNoBrowserErrors(page, key) {
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  page.on('console', (message) => {
    if (message.type() === 'error' && !message.text().includes('Failed to load resource')) errors.push(message.text());
  });
  await page.waitForTimeout(250);
  ok(errors.length === 0, `${key} has no browser console/runtime errors${errors.length ? `: ${errors.join(' | ')}` : ''}`);
}

// Bytes UatTestSeeder writes for the CFIM document; the guarded harness copies them into this
// run's private storage. Downloads go through the normal member route and authorization.
const SEEDED_DOCUMENT = 'Fictional UAT CFIM budget document. No real council data.\n';
let seededDownload = null;

async function checkSeededDownload(page, account) {
  if (account.key === 'cfim') {
    const paths = new Set();
    for (const link of await page.locator('a[href$="/download"]').all()) {
      const pathname = new URL(await link.getAttribute('href'), base).pathname;
      if (/^\/member\/documents\/\d+\/download$/.test(pathname)) paths.add(pathname);
    }
    ok(paths.size === 1, `cfim documents list links exactly one seeded document download (actual: ${paths.size})`);
    seededDownload = [...paths][0] ?? null;
  }
  // CFIM owns it and CHEAR holds a committee share; CADS has neither and must see a concealed 404.
  const expected = account.key === 'cads' ? 404 : 200;
  const response = seededDownload ? await page.request.get(`${base}${seededDownload}`, { maxRedirects: 0 }) : null;
  const body = response ? await response.text() : '';
  ok(response?.status() === expected && (expected === 200 ? body === SEEDED_DOCUMENT : !body.includes('No real council data')),
    `${account.key} ${expected === 200 ? 'downloads the exact seeded document bytes' : 'is refused the seeded document with a concealed 404'} (actual: ${response?.status() ?? 'no download link'})`);
}

try {
  for (const account of roles) {
    const page = await browser.newPage({ viewport: { width: account.width, height: account.height } });
    await login(page, account);
    const dashboard = await checkRoute(page, account, `/${account.portal || 'member'}/dashboard`, 200,
      account.portal === 'admin' ? 'Admin workspace' : 'Member workspace');
    if (account.portal === 'admin' && account.key !== 'adviser') {
      ok(dashboard.includes('UAT CFIM Budget Document') === (account.key === 'executive'), `${account.key} dashboard respects direct document access`);
    }
    await checkNoBrowserErrors(page, account.key);
    await page.screenshot({ path: path.join(screenshotDir, `${account.key}-dashboard.png`), fullPage: true });

    if (account.portal === 'admin') {
      for (const [route, heading] of [['/admin/members', 'Member accounts'], ['/admin/content', 'Site content'], ['/admin/documents', null]]) {
        await checkRoute(page, account, route, account.key === 'adviser' ? 200 : 403, heading);
      }
      const requests = await checkRoute(page, account, '/admin/committee-requests', 200, 'Committee requests');
      ok(requests.includes('UAT document tracking request') === ['executive', 'adviser'].includes(account.key), `${account.key} sees only authorized committee requests`);
    } else {
      if (account.key === 'multi') {
        ok(await page.locator('#active-committee').count() === 1, 'multi-committee account exposes its active committee selector');
        await page.selectOption('#active-committee', 'cfim');
        await page.waitForLoadState('networkidle');
        ok(await page.locator('#active-committee').inputValue() === 'cfim', 'multi-committee account activates CFIM before document checks');
        await page.getByText('UAT CFIM Budget Document', { exact: true }).waitFor({ state: 'visible' });
      }
      const documents = await checkRoute(page, account, '/member/documents', 200);
      ok(documents.includes('UAT CFIM Budget Document') === ['cfim', 'multi'].includes(account.key), `${account.key} sees only its committee's owned documents`);
      if (account.key === 'chear') {
        const shared = await checkRoute(page, account, '/member/documents?tab=shared', 200);
        ok(shared.includes('UAT CFIM Budget Document'), 'CHEAR sees the document shared with its committee');
      }
      if (['cfim', 'chear', 'cads'].includes(account.key)) await checkSeededDownload(page, account);
      await checkRoute(page, account, '/member/requests', 200, 'Requests');
      const requests = await checkRoute(page, account, '/member/committee-requests', account.key === 'unassigned' ? 403 : 200, 'Committee requests');
      ok(requests.includes('UAT document tracking request') === ['cfim', 'cads', 'multi', 'secretariat'].includes(account.key), `${account.key} sees only authorized committee requests`);
      for (const route of ['/admin/dashboard', '/admin/members', '/admin/content', '/admin/documents', '/admin/committee-requests']) {
        await checkRoute(page, account, route, 403);
      }
    }

    await page.close();
  }

  const multi = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(multi, roles.find((account) => account.key === 'multi'));
  ok(await multi.locator('#active-committee').count() === 1, 'multi-committee account has an active committee selector');
  ok(await multi.locator('#active-committee option').count() === 3, 'multi-committee selector exposes only assigned committees');
  await multi.selectOption('#active-committee', 'cads');
  ok(await multi.locator('#active-committee').inputValue() === 'cads', 'multi-committee account switches to an assigned committee');
  await multi.screenshot({ path: path.join(screenshotDir, 'multi-committee-switch.png'), fullPage: false });
  await multi.close();

  const cads = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(cads, roles.find((account) => account.key === 'cads'));
  await cads.goto(`${base}/member/committee-requests`, { waitUntil: 'networkidle' });
  // Follow only the seeded card's own authorized A1 detail-page link.
  const seededCard = cads.getByRole('article', { name: 'UAT document tracking request', exact: true });
  ok(await seededCard.count() === 1, 'CADS member sees exactly one seeded CADS request card');
  const openDetails = seededCard.getByRole('link', { name: /^View details for / });
  const detailDialog = await seededCard.getAttribute('data-request-card');
  const expectedDecidePath = memberDecideEndpoint(detailDialog);
  const detailUrl = new URL(await openDetails.getAttribute('href'), base);
  if (!expectedDecidePath || detailUrl.origin !== new URL(base).origin
    || detailUrl.pathname !== expectedDecidePath.replace(/\/decide$/, '')) {
    throw new Error('Seeded CADS detail link does not match its request identity.');
  }
  await openDetails.click();
  await cads.waitForURL(detailUrl.href);
  const workspace = cads.locator('.cr-workspace');
  ok(await workspace.count() === 1 && await workspace.isVisible(), 'seeded request opens its continuous A1 workspace');
  const decision = workspace.locator(`[id="${detailDialog}-decision"]`);
  const decisionForm = decision.locator('xpath=ancestor::form[1]');
  await decision.waitFor({ state: 'visible' });
  ok(await workspace.locator(`label[for="${detailDialog}-decision"]`).textContent() === 'Final decision', 'seeded request workspace exposes its Final decision control');
  ok(await decisionForm.count() === 1, 'seeded request decision field has exactly one containing form');
  const decidePath = new URL(await decisionForm.getAttribute('action'), base).pathname;
  ok(decidePath === memberDecideEndpoint(detailDialog), `seeded request decision form posts to its own decide endpoint (${decidePath})`);
  await decision.selectOption('approved');
  // Success is only ever read from the server's response to this request's own decide POST.
  const decided = cads.waitForResponse((response) => response.request().method() === 'POST'
    && new URL(response.url()).pathname === decidePath).catch(() => null);
  await decisionForm.getByRole('button', { name: 'Record final decision' }).click();
  const confirmDialog = cads.locator('#uimConfirmModal.is-open');
  await confirmDialog.waitFor();
  await confirmDialog.locator('#uimConfirmGo').click();
  // QA-8.10-01 acceptance: form-errors.js appends _uim_form_context after uim-confirm.js has
  // fingerprinted this recovery-scoped form. One confirmation must submit the unchanged
  // decision; a "Selections changed" review fails here and is never confirmed a second time.
  const firstOutcome = await Promise.race([
    decided.then((response) => (response ? 'submitted' : null)),
    confirmDialog.getByText('Selections changed. Review them before continuing.', { exact: false })
      .waitFor({ timeout: 15000 }).then(() => 'review', () => null),
  ]);
  ok(firstOutcome === 'submitted', `one confirmation submits the seeded decision without a "Selections changed" review (actual: ${firstOutcome ?? 'neither'})`);
  const decideResponse = await decided;
  ok(decideResponse?.status() === 302, `seeded CADS decision POST is accepted (actual: ${decideResponse?.status() ?? 'no response'})`);
  await cads.waitForLoadState('networkidle');
  // The POST returns back to the detail page. Read the saved list badge only after
  // that response and a fresh list GET; static workspace prose is never success evidence.
  await cads.goto(`${base}/member/committee-requests`, { waitUntil: 'networkidle' });
  const decidedBadge = cads.getByRole('article', { name: 'UAT document tracking request', exact: true })
    .locator('.request-row-state .status-badge.is-approved');
  ok(await decidedBadge.count() === 1 && (await decidedBadge.textContent()).trim() === 'Approved', 'CADS member can record the seeded CADS final decision');
  await cads.screenshot({ path: path.join(screenshotDir, 'cads-approved-request.png'), fullPage: true });
  await cads.close();
} finally {
  await browser.close();
  await stop();
}

finish('UAT ROLE BROWSER');
