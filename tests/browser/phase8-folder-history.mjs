// Reproduce file-manager path navigation and browser back/forward on the
// disposable browser-write schema. The guarded harness seeds this probe's
// member; the test creates/reuses its own folder. It never resets or migrates.
import fs from 'node:fs';
import path from 'node:path';
import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

if (process.env.UIM_QA_ROLE !== 'browser-write' || process.env.UIM_QA_ALLOW_BROWSER_FIXTURES !== '1') {
  throw new Error('Folder-history acceptance requires the authorized browser-write role.');
}

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const memberEmail = 'browser.phase8.history@example.test';
const memberPassword = 'pw123456';
const folderName = 'Phase 8 History Probe';
const runId = new Date().toISOString().replace(/[^0-9TZ]/g, '-');
const { base, stop } = await bootApp({
  seeds: [{
    name: 'Phase 8 History Member',
    email: memberEmail,
    password: memberPassword,
    role: 'member',
    committee: 'cfim',
    assignments: [{ committee_key: 'cfim', position: 'Member' }],
  }],
});
const browser = await launchBrowser(chromium);
const evidenceDir = process.env.UIM_QA_EVIDENCE_DIR || '';

if (evidenceDir) fs.mkdirSync(evidenceDir, { recursive: true, mode: 0o700 });

async function login(page) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.locator('#email').fill(memberEmail);
  await page.locator('#password').fill(memberPassword);
  await page.locator('button[type="submit"]').click();
  await page.waitForURL((url) => url.pathname.startsWith('/member/'));
}

async function openLocations(page) {
  // Narrow screens keep the Files sidebar in the modal Locations drawer.
  const opener = page.getByRole('button', { name: 'Open folder locations', exact: true });
  if (await opener.isVisible().catch(() => false) && await page.locator('#folderLocations.is-open').count() === 0) {
    await opener.click();
    await page.locator('#folderLocations.is-open').waitFor();
  }
}

async function createFolderIfMissing(page) {
  const folder = page.locator('.docs-card--folder', { has: page.locator('.docs-card-name', { hasText: /^Phase 8 History Probe$/ }) }).first();
  if (await folder.count() > 0) return folder;

  const actions = page.locator('.explorer-actions-menu');
  if (!(await actions.evaluate((element) => element.open))) {
    await actions.locator(':scope > summary').click();
  }
  await actions.getByRole('menuitem', { name: 'New folder', exact: true }).click();
  await page.locator('#folderCreateModal.is-open').waitFor();
  await page.locator('#folder-name').fill(folderName);
  // Folder creation is unconfirmed in the redesigned file manager (non-destructive).
  await page.locator('#folderCreateModal button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
  await folder.waitFor();

  return folder;
}

try {
  const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
  const pageErrors = [];
  page.on('pageerror', (error) => pageErrors.push(error.message));
  await login(page);
  const initial = await page.goto(`${base}/member/documents?folder=home&view=grid`, { waitUntil: 'networkidle' });
  ok(initial?.status() === 200, 'member Documents workspace returns HTTP 200');
  // The Locations disclosure is a mobile control; on desktop its summary is hidden and the list shows.
  if (await page.locator('.folder-locations > summary').isVisible() && !(await page.locator('.folder-locations').evaluate((element) => element.open))) {
    await page.locator('.folder-locations > summary').click();
  }
  const roots = await page.locator('.folder-nav .folder-root-link').allTextContents();
  console.log(`folder roots discovered: ${roots.map((name) => name.trim()).filter(Boolean).join(' | ')}`);
  const cfimRoot = page.locator('.folder-nav .folder-root-link').filter({ hasText: 'CFIM' }).first();
  ok(await cfimRoot.count() === 1, 'member can see the assigned CFIM root');
  await openLocations(page);
  await cfimRoot.click();
  await page.waitForLoadState('networkidle');
  const rootId = new URL(page.url()).searchParams.get('folder');
  const historyFolder = await createFolderIfMissing(page);
  await historyFolder.locator('.docs-folder-link').click();
  await page.waitForLoadState('networkidle');
  const boardId = new URL(page.url()).searchParams.get('folder');
  await page.evaluate(() => window.scrollTo(0, 160));
  const homeLink = page.locator('.folder-nav a', { hasText: 'Home' }).first();
  const beforeHomePath = new URL(page.url()).pathname+new URL(page.url()).search;
  const beforeHomeHistoryLength = await page.evaluate(() => history.length);
  const beforeHomeUrl = page.url();
  ok(Boolean(rootId && boardId && boardId !== rootId), 'nested folder navigation reaches the probe-owned folder');

  await openLocations(page);
  await homeLink.focus();
  ok(await homeLink.evaluate((element) => document.activeElement === element), 'keyboard focuses the Home link');
  await page.keyboard.press('Enter');
  await page.waitForURL((url) => url.searchParams.get('folder') === 'home', { waitUntil: 'commit' });
  const homeHistoryLength = await page.evaluate(() => history.length);
  const homeUrl = page.url();
  const storedBoardScroll = await page.evaluate((key) => sessionStorage.getItem(key), `uim-document-scroll:${beforeHomePath}`);
  if (evidenceDir) {
    const file = path.join(evidenceDir, `folder-history-home-390-${runId}.png`);
    await page.screenshot({ path: file, fullPage: true });
    fs.chmodSync(file, 0o600);
  }
  ok(homeHistoryLength > beforeHomeHistoryLength, 'Home navigation adds a browser history entry');

  const backResponse = await page.goBack({ waitUntil: 'commit' });
  const afterBackUrl = page.url();
  const afterBackFolder = new URL(afterBackUrl).searchParams.get('folder');
  const afterBackHistoryLength = await page.evaluate(() => history.length);
  const afterBackScroll = await page.evaluate(() => window.scrollY);
  const afterBackState = await page.evaluate(() => history.state);
  console.log(`browser-history evidence: before=${JSON.stringify({ url: beforeHomeUrl, length: beforeHomeHistoryLength })} home=${JSON.stringify({ url: homeUrl, length: homeHistoryLength, storedBoardScroll })} back=${JSON.stringify({ response: backResponse?.status() ?? 'null', url: afterBackUrl, folder: afterBackFolder ?? 'none', length: afterBackHistoryLength, scroll: afterBackScroll, state: afterBackState })}`);
  ok(afterBackFolder === boardId, 'browser Back returns to the previously visited nested folder');
  if (afterBackFolder === boardId) {
    await page.waitForLoadState('networkidle');
    ok(await page.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: folderName }).count() === 1, 'Back restores the active breadcrumb');
    if (evidenceDir) {
      const file = path.join(evidenceDir, `folder-history-back-390-${runId}.png`);
      await page.screenshot({ path: file, fullPage: true });
      fs.chmodSync(file, 0o600);
    }
    const forwardResponse = await page.goForward({ waitUntil: 'commit' });
    const forwardFolder = new URL(page.url()).searchParams.get('folder');
    console.log(`browser-forward evidence: response=${forwardResponse?.status() ?? 'null'} folder=${forwardFolder ?? 'none'}`);
    ok(forwardFolder === 'home', 'browser Forward returns to Home');
  }
  ok(pageErrors.length === 0, `folder history produces no JavaScript errors${pageErrors.length ? `: ${pageErrors.join(' | ')}` : ''}`);
  await page.close();
} finally {
  await browser.close();
  await stop();
}

finish('PHASE 8 FOLDER HISTORY');
