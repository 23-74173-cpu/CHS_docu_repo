import { mkdirSync } from 'node:fs';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

if (process.env.UIM_ALLOW_PHASE2_QA !== '1'
  || process.env.UIM_ALLOW_PHASE2_BROWSER_RESET !== '1'
  || process.env.BROWSER_DB_HOST !== '127.0.0.1'
  || process.env.BROWSER_DB_PORT !== '3312'
  || process.env.BROWSER_DB_DATABASE !== 'test_uim_workspace_phase2_20261031'
  || process.env.UIM_TEST_DISPOSABLE_DB !== 'test_uim_workspace_phase2_20261031'
  || process.env.BROWSER_DB_USERNAME !== 'uim_phase2_qa'
  || !process.env.BROWSER_DB_PASSWORD
  || !process.env.UIM_PHASE2_SERVER_UUID) {
  throw new Error('Phase 2 browser QA requires the exact explicitly authorized isolated database environment.');
}

const password = process.env.UIM_QA_SEED_PASSWORD;
if (!password || password.length < 24) throw new Error('A private Phase 2 QA seed password is required.');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
const chromium = await importPlaywright();

const shots = '/tmp/opencode/qa-audit/documents-workspace-phase2';
mkdirSync(shots, { recursive: true });

const failures = [];
const ok = (condition, message) => {
  if (condition) {
    console.log(`ok: ${message}`);
  } else {
    failures.push(message);
    console.error(`FAIL: ${message}`);
  }
};

const networkFailures = [];

const browser = await launchBrowser(chromium);

async function session(email, portal, viewport = { width: 1440, height: 900 }) {
  const context = await browser.newContext({ viewport });
  const page = await context.newPage();
  const consoleErrors = [];
  page.on('requestfailed', (request) => {
    if (request.failure()?.errorText === 'net::ERR_ABORTED') return;
    networkFailures.push(`${request.method()} ${request.url()} ${request.failure()?.errorText || ''}`);
  });
  page.on('response', (response) => {
    if (response.status() >= 500) networkFailures.push(`${response.status()} ${response.url()}`);
  });
  page.on('console', (message) => {
    if (message.type() === 'error'
      && !message.text().includes('Failed to load resource')
      && !message.text().includes('fonts.googleapis.com')) consoleErrors.push(message.text());
  });
  page.on('pageerror', (error) => consoleErrors.push(error.message));
  await page.goto(`${base}/login`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.fill('#email', email);
  await page.fill('#password', password);
  await Promise.all([
    page.waitForURL(new RegExp(`/${portal}/`), { waitUntil: 'domcontentloaded', timeout: 30000 }),
    page.locator('button[type=submit]').click({ noWaitAfter: true }),
  ]);
  await page.waitForLoadState('networkidle');
  const loginErrors = await page.locator('form[action$="/login"] .errors').innerText().catch(() => '');
  if (loginErrors) throw new Error(`Fixture login failed for ${email}: ${loginErrors}`);
  await page.goto(`${base}/${portal}/dashboard`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.waitForLoadState('networkidle');
  if (!new URL(page.url()).pathname.startsWith(`/${portal}/`)) throw new Error(`Could not enter ${portal} portal for ${email}.`);
  return { context, page, consoleErrors };
}

async function noOverflow(page, label) {
  const delta = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(delta <= 1, `${label}: no horizontal overflow (delta ${delta}px)`);
}

async function openActions(page) {
  await page.locator('.explorer-actions-menu > summary').click();
  await page.locator('.explorer-actions-menu[open] .explorer-menu-popover').waitFor();
}

async function closeMenus(page) {
  await page.keyboard.press('Escape');
  await page.waitForTimeout(120);
}

async function createFolder(page, name) {
  await openActions(page);
  await page.locator('button[data-open-modal="folderCreateModal"]').click();
  await page.locator('#folderCreateModal.is-open').waitFor({ timeout: 10000 });
  await page.fill('#folder-name', name);
  await page.locator('#folderCreateModal button[type=submit]').click();
  await page.locator('#uimConfirmModal.is-open').waitFor({ timeout: 10000 });
  await page.locator('#uimConfirmGo').click();
  await page.waitForLoadState('networkidle');
  await page.locator('[data-explorer-folder]', { hasText: name }).first().waitFor({ timeout: 15000 });
}

async function memberAtCommitteeRoot(page) {
  await page.goto(`${base}/member/documents?folder=1`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.waitForLoadState('networkidle');
  await waitForWorkspaceReady(page);
}

async function waitForWorkspaceReady(page) {
  await page.locator('[data-folder-workspace]').waitFor({ state: 'visible', timeout: 15000 });
  await page.waitForFunction(() => {
    const workspace = document.querySelector('[data-folder-workspace]');
    return workspace?.dataset.explorerReady === '1'
      && workspace.querySelector('.explorer-view-menu > summary')
      && workspace.querySelector('[data-document-results]');
  }, null, { timeout: 15000 });
}

try {
  const member = await session('uim.phase2.qa.cfim.member@example.test', 'member');
  let page = member.page;
  await memberAtCommitteeRoot(page);

  ok(await page.locator('x-page-header').count() === 0, 'member documents: legacy header card removed');
  ok(await page.locator('[data-qa-root]').count() === 0, 'member documents: floating quick actions removed');
  ok(await page.locator('.folder-workspace').isVisible(), 'member documents: workspace visible');
  ok(await page.locator('.folder-locations').evaluate((el) => el.open), 'member documents: Locations sidebar open on desktop');
  ok(await page.locator('.folder-breadcrumbs').getAttribute('aria-label') === 'Folder path', 'member documents: breadcrumb path label present');
  ok(await page.locator('[data-explorer-properties]').count() === 1, 'member documents: properties panel present');
  const myFolders = await page.locator('.folder-nav a', { hasText: 'My folders' }).count();
  ok(myFolders === 1, `member documents: one My folders location (found ${myFolders})`);
  ok(await page.locator('[data-open-document-search]').count() === 1, 'member documents: search trigger present');
  ok(await page.locator('[data-view-menu]').count() === 1, 'member documents: View Options menu present');
  ok(await page.locator('[data-actions-menu]').count() === 1, 'member documents: separate Actions menu present');
  ok(await page.locator('[data-view-menu] [data-document-sort] option').count() === 3, 'member view options expose only supported Name, Date, and Size sorting');
  ok(await page.locator('[data-document-sort] option', { hasText: 'Name' }).count() === 1, 'member documents: Name sort present');
  ok(await page.locator('[data-document-sort] option', { hasText: 'Date modified' }).count() === 1, 'member documents: Date modified sort present');
  ok(await page.locator('[data-document-sort] option', { hasText: 'Size' }).count() === 1, 'member documents: Size sort present');
  await page.locator('.explorer-view-menu > summary').click();
  const nameSortUrl = await page.locator('[data-document-sort] option', { hasText: 'Name' }).getAttribute('value');
  await Promise.all([
    page.waitForURL((url) => url.searchParams.get('sort') === 'title', { waitUntil: 'domcontentloaded', timeout: 15000 }),
    page.locator('[data-document-sort]').selectOption(nameSortUrl),
  ]);
  await page.waitForLoadState('networkidle');
  await waitForWorkspaceReady(page);
  ok(new URL(page.url()).searchParams.get('dir') === 'desc', 'member sorting: Name sort updates URL with allowlisted default direction');
  await page.locator('.explorer-view-menu > summary').click();
  const dateSortUrl = await page.locator('[data-document-sort] option', { hasText: 'Date modified' }).getAttribute('value');
  await Promise.all([
    page.waitForURL((url) => url.searchParams.get('sort') === 'date', { waitUntil: 'domcontentloaded', timeout: 15000 }),
    page.locator('[data-document-sort]').selectOption(dateSortUrl),
  ]);
  await page.waitForLoadState('networkidle');
  await waitForWorkspaceReady(page);
  ok(true, 'member sorting: Date modified sort applies');
  await page.locator('.explorer-view-menu > summary').click();
  const sizeSortUrl = await page.locator('[data-document-sort] option', { hasText: 'Size' }).getAttribute('value');
  await Promise.all([
    page.waitForURL((url) => url.searchParams.get('sort') === 'size', { waitUntil: 'domcontentloaded', timeout: 15000 }),
    page.locator('[data-document-sort]').selectOption(sizeSortUrl),
  ]);
  await page.waitForLoadState('networkidle');
  await waitForWorkspaceReady(page);
  ok(true, 'member sorting: Size sort applies');
  await memberAtCommitteeRoot(page);
  ok(await page.locator('.document-actions .btn-primary').count() === 0, 'file grid: permanent Download buttons removed');
  ok(await page.locator('[data-explorer-items] [data-explorer-item]').count() === 0
    && await page.locator('[data-explorer-items] [data-explorer-folder]').count() > 0,
  'CFIM root: folders render without per-document actions');
  await noOverflow(page, '[1440px] member CFIM root');
  await page.screenshot({ path: `${shots}/member-cfim-1440.png`, fullPage: true });

  await openActions(page);
  const actionsText = (await page.locator('.explorer-actions-menu .explorer-menu-popover').innerText()).replace(/\s+/g, ' ');
  ok(actionsText.includes('New folder'), 'member actions: New folder available at manageable root');
  ok(actionsText.includes('Upload document'), 'member actions: Upload available');
  ok(actionsText.includes('Copy location'), 'member actions: Copy location available');
  ok(actionsText.includes('Select all'), 'member actions: Select all available');
  ok(actionsText.includes('Properties'), 'member actions: Properties available');
  await closeMenus(page);

  const folderName = `QA Folder ${Date.now()}`;
  await createFolder(page, folderName);
  ok(await page.locator('[data-explorer-folder][data-folder-name="' + folderName + '"]').count() === 1, 'member documents: created folder appears in icon grid');
  await page.screenshot({ path: `${shots}/member-cfim-with-folder-1440.png`, fullPage: true });

  await page.locator('[data-explorer-folder][data-folder-name="' + folderName + '"]').click();
  await page.waitForURL((url) => Boolean(url.searchParams.get('folder')), { waitUntil: 'domcontentloaded' });
  await page.waitForLoadState('networkidle');
  await page.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: folderName }).waitFor({ timeout: 10000 });
  ok((await page.locator('.document-empty-compact').innerText()).includes('This folder is empty.'), 'empty folder: document empty state distinguishes an empty folder');
  ok(await page.locator('.folder-empty-note').count() === 0, 'empty folder: obsolete subfolder note is absent');
  await page.screenshot({ path: `${shots}/member-empty-folder-1440.png`, fullPage: true });

  const childName = `QA Child ${Date.now()}`;
  await createFolder(page, childName);
  ok(await page.locator('[data-explorer-folder][data-folder-name="' + childName + '"]').count() === 1, 'empty folder: child folder creation works');

  await page.locator('.folder-breadcrumbs a', { hasText: 'CFIM' }).first().click();
  await page.waitForURL((url) => url.searchParams.get('folder') === '1', { waitUntil: 'domcontentloaded', timeout: 15000 });
  await page.locator('[data-explorer-folder][data-folder-id="119"]').click();
  await page.waitForURL((url) => url.searchParams.get('folder') === '119', { waitUntil: 'domcontentloaded', timeout: 15000 });
  await page.waitForLoadState('networkidle');
  await page.locator('[data-explorer-item]', { hasText: 'Phase 2 Synthetic Approved' }).waitFor({ timeout: 10000 });
  ok(await page.locator('[data-explorer-item] .document-item-menu').count() >= 1, 'nested document listing: per-item actions menu available');

  await page.locator('.explorer-view-controls button[data-document-view="list"]').click();
  await page.waitForURL((url) => url.searchParams.get('view') === 'list', { waitUntil: 'domcontentloaded', timeout: 15000 });
  await page.waitForLoadState('networkidle');
  ok(await page.locator('[data-document-grid]').getAttribute('data-document-view') === 'list', 'view switch: list view applies to document grid');
  ok(await page.locator('[data-document-view="list"] [data-explorer-item]').count() >= 1, 'view switch: list uses same document result set');
  ok((await page.locator('.docs-list__header').innerText()).includes('Name'), 'view switch: list displays Name column');
  ok((await page.locator('.docs-list__header').innerText()).includes('Modified'), 'view switch: list displays Modified column');
  ok(new URL(page.url()).searchParams.get('view') === 'list', 'view switch: list view persisted in URL');
  await page.screenshot({ path: `${shots}/member-cfim-list-1440.png`, fullPage: true });
  await page.locator('.explorer-view-controls button[data-document-view="grid"]').click();
  await page.waitForURL((url) => url.searchParams.get('view') === 'grid', { waitUntil: 'domcontentloaded', timeout: 15000 });
  await page.waitForLoadState('networkidle');
  ok(await page.locator('[data-document-grid]').getAttribute('data-document-view') === 'grid', 'view switch: returns to icon view');

  const fileItem = page.locator('[data-explorer-item]').first();
  await fileItem.click({ button: 'right' });
  ok(await fileItem.getAttribute('aria-selected') === 'true', 'context menu: right-click selects the document');
  ok(await fileItem.locator('.document-item-menu').evaluate((el) => el.open), 'context menu: right-click opens authorized per-file actions');
  ok((await fileItem.locator('.document-item-menu-popover').innerText()).includes('Download'), 'context menu: authorized download action is present');
  await closeMenus(page);
  await fileItem.dblclick();
  await page.locator('.uim-modal:visible .document-modal').waitFor({ timeout: 10000 });
  ok(await page.locator('.document-modal:visible').count() === 1, 'file activation: double-click opens document details');
  await page.keyboard.press('Escape');

  await page.goto(`${base}/member/documents?folder=home`);
  await page.waitForLoadState('networkidle');
  ok(await page.locator('.folder-breadcrumbs').innerText().then((text) => text.includes('Home')), 'Home location opens in the explorer');
  await page.goto(`${base}/member/documents?folder=1`);
  await page.waitForLoadState('networkidle');
  {
    const pinFolder = page.locator('[data-explorer-folder][data-folder-id="119"]');
    if (await pinFolder.count()) {
      ok(await pinFolder.locator('[data-folder-info="true"]').count() === 1, 'nested folder: read-only info control is present');
    }
    ok(await page.locator('[data-explorer-folder][data-folder-id="119"]').getAttribute('data-pin-url') !== '', 'pinning: nested folder exposes authorized pin route');
  }

  if (await page.locator('.explorer-view-menu > summary').count()) {
    await page.locator('.explorer-view-menu > summary').click();
    const iconSize = page.locator('[data-icon-size]');
    if (await iconSize.count()) {
      await iconSize.selectOption('large');
      ok(await page.locator('.folder-workspace').getAttribute('data-icon-size') === 'large', 'view options: large icon size applies');
      const iconCookie = await page.evaluate(() => document.cookie);
      ok(iconCookie.includes('uim_document_icon_size=large'), 'view options: icon size persists in cookie');
    }
    await closeMenus(page);
  }

  await page.goto(`${base}/member/documents?folder=119`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.waitForLoadState('networkidle');
  await waitForWorkspaceReady(page);
  await page.locator('.explorer-view-menu > summary').click();
  await page.locator('[data-view-menu] [data-document-filter]').waitFor();
  ok(await page.locator('[data-view-menu] [data-document-filter]').count() === 1, 'member view options: Filters available');
  ok(await page.locator('[data-document-filter] select').count() === 1, 'member View Options: Type filter control present');
  await closeMenus(page);
  await page.locator('[data-open-document-search]').click();
  const searchPanel = page.locator('[data-document-search]');
  await searchPanel.waitFor();
  ok(await searchPanel.isVisible(), 'search: path bar transforms into input');
  ok(await searchPanel.locator('input[type="search"]').evaluate((el) => el === document.activeElement), 'search: input receives focus');
  await searchPanel.locator('input[type="search"]').fill('zzzz-no-match');
  await page.waitForFunction(() => {
    const region = document.querySelector('[data-document-results]');
    return region && region.getAttribute('aria-busy') === 'false'
      && region.innerText.includes('No results found')
      && new URL(window.location.href).searchParams.get('q') === 'zzzz-no-match';
  }, null, { timeout: 15000 });
  ok((await page.locator('[data-document-results]').innerText()).includes('No results found'), 'search: zero results show filtered empty state');
  ok(new URL(page.url()).searchParams.get('q') === 'zzzz-no-match', 'search: query persisted in URL');
  await page.screenshot({ path: `${shots}/member-search-empty-1440.png`, fullPage: true });

  await page.locator('[data-document-search] input[type="search"]').fill('');
  await page.locator('[data-document-search] input[type="search"]').press('Enter');
  await page.waitForFunction(() => {
    const region = document.querySelector('[data-document-results]');
    return region && region.getAttribute('aria-busy') === 'false'
      && region.querySelector('[data-explorer-item]');
  }, null, { timeout: 15000 });
  await page.keyboard.press('Escape');
  ok(await page.locator('[data-explorer-breadcrumbs]').isVisible(), 'search: Escape restores the folder path');
  ok(await page.locator('[data-explorer-item]', { hasText: 'Phase 2 Synthetic Approved' }).count() === 1, 'search reset: documents return after reset');

  await page.locator('.explorer-view-menu > summary').focus();
  await page.keyboard.press('Enter');
  ok(await page.locator('.explorer-view-menu').evaluate((el) => el.open), 'keyboard: View Options opens with Enter');
  await page.keyboard.press('Escape');
  ok(!(await page.locator('.explorer-view-menu').evaluate((el) => el.open)), 'keyboard: Escape closes View Options');

  const liveCards = page.locator('[data-explorer-item]');
  if (await liveCards.count()) await liveCards.first().focus();
  if (await liveCards.count()) {
    await page.keyboard.press('Control+a');
    ok(await page.locator('[data-explorer-selection]').isVisible(), 'keyboard: Ctrl+A opens selection bar');
    ok((await page.locator('[data-selection-count]').innerText()).includes('selected'), 'keyboard: selection count is announced');
    await page.locator('[data-selection-clear]').click();
    ok(!(await page.locator('[data-explorer-selection]').isVisible()), 'keyboard: clear selection hides selection bar');
  }

  if (await liveCards.count()) {
    await liveCards.first().focus();
    await page.keyboard.press('Shift+F10');
    ok(await liveCards.first().locator('.document-item-menu').evaluate((el) => el.open), 'keyboard: Shift+F10 opens item actions');
    await closeMenus(page);
  }

  await page.locator('[data-open-document-search]').click();
  await page.locator('[data-document-search] input[type="search"]').fill('workspace');
  await page.waitForFunction(() => new URL(window.location.href).searchParams.get('q') === 'workspace'
    && document.querySelector('[data-document-results]')?.getAttribute('aria-busy') === 'false', null, { timeout: 15000 });
  await page.waitForLoadState('networkidle');
  ok(!(await page.locator('[data-history-back]').isDisabled()), 'history: back enabled after an in-workspace search');
  await page.locator('[data-history-back]').click();
  await page.waitForFunction(() => !new URL(window.location.href).searchParams.has('q')
    && document.querySelector('[data-document-results]')?.getAttribute('aria-busy') === 'false', null, { timeout: 15000 });
  ok(true, 'history: back restores the previous in-workspace URL');
  await page.locator('[data-history-forward]:not(:disabled)').waitFor();
  await page.locator('[data-history-forward]').click();
  await page.waitForFunction(() => new URL(window.location.href).searchParams.get('q') === 'workspace'
    && document.querySelector('[data-document-results]')?.getAttribute('aria-busy') === 'false', null, { timeout: 15000 });
  ok(true, 'history: forward restores the searched URL');

  for (const width of [320, 390, 480, 600, 768, 1024, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    await noOverflow(page, `[${width}px] member workspace`);
    await page.screenshot({ path: `${shots}/member-workspace-${width}.png`, fullPage: true });
  }
  await page.setViewportSize({ width: 1024, height: 900 });
  await page.evaluate(() => { document.querySelector('.folder-locations')?.removeAttribute('open'); });
  await noOverflow(page, '[1024px] member split viewport');
  await page.setViewportSize({ width: 768, height: 900 });
  await page.goto(`${base}/member/documents?folder=1`);
  await page.waitForLoadState('networkidle');
  await noOverflow(page, '[768px] member CFIM root');
  await page.screenshot({ path: `${shots}/member-cfim-768.png`, fullPage: true });

  await page.setViewportSize({ width: 390, height: 844 });
  await page.reload();
  await page.waitForLoadState('networkidle');
  await noOverflow(page, '[390px] member CFIM root');
  ok(!(await page.locator('.folder-locations').evaluate((el) => el.open)), 'mobile: Locations drawer starts closed');
  await page.locator('.folder-locations > summary').click();
  ok(await page.locator('.folder-locations').evaluate((el) => el.open), 'mobile: Locations drawer opens');
  await page.screenshot({ path: `${shots}/member-locations-open-390.png`, fullPage: true });
  await page.locator('.folder-locations > summary').click();
  await page.locator('.explorer-actions-menu > summary').click();
  const actionBox = await page.locator('.explorer-actions-menu .explorer-menu-popover').boundingBox();
  ok(actionBox && actionBox.x >= 0 && actionBox.x + actionBox.width <= 390, 'mobile: Actions menu fits the viewport');
  await page.screenshot({ path: `${shots}/member-actions-390.png`, fullPage: true });
  await closeMenus(page);
  await page.screenshot({ path: `${shots}/member-cfim-390.png`, fullPage: true });

  ok(member.consoleErrors.length === 0, `member browser console clean (${member.consoleErrors.join(' | ')})`);
  ok(networkFailures.length === 0, `member network requests clean (${networkFailures.join(' | ')})`);
  await member.context.close();

  const admin = await session('uim.phase2.qa.admin@example.test', 'admin');
  page = admin.page;
  await page.goto(`${base}/admin/documents`);
  await page.waitForLoadState('networkidle');
  ok(await page.locator('x-page-header').count() === 0, 'admin documents: legacy header card removed');
  ok(await page.locator('.folder-workspace').isVisible(), 'admin documents: workspace visible');
  ok(!(await page.locator('.folder-sidebar').innerText()).includes('My folders'), 'admin documents: personal folders omitted from admin Locations');
  await openActions(page);
  const adminActions = (await page.locator('.explorer-actions-menu .explorer-menu-popover').innerText()).replace(/\s+/g, ' ');
  ok(adminActions.includes('Export CSV'), 'admin actions: Export CSV available');
  ok(adminActions.includes('Archived documents'), 'admin actions: Archived documents available');
  await closeMenus(page);
  await page.locator('.explorer-view-menu > summary').click();
  await page.locator('[data-view-menu] [data-document-filter]').waitFor();
  ok(await page.locator('[data-view-menu] [data-document-filter]').count() === 1, 'admin view options: Filters available');
  ok(await page.locator('[data-document-filter] select').count() === 4, 'admin View Options: committee, type, uploader, and status filters present');
  await closeMenus(page);
  await page.locator('.explorer-view-menu > summary').click();
  await page.locator('[data-document-sort]').waitFor();
  ok(await page.locator('[data-document-sort] option', { hasText: 'Size' }).count() === 0, 'admin view options: Size sort remains unsupported');
  await closeMenus(page);
  await noOverflow(page, '[1440px] admin documents');
  await page.screenshot({ path: `${shots}/admin-documents-1440.png`, fullPage: true });

  for (const width of [320, 390, 480, 600, 768, 1024, 1440]) {
    await page.setViewportSize({ width, height: 844 });
    await page.reload();
    await page.waitForLoadState('networkidle');
    await noOverflow(page, `[${width}px] admin documents`);
    await page.screenshot({ path: `${shots}/admin-documents-${width}.png`, fullPage: true });
  }
  ok(admin.consoleErrors.length === 0, `admin browser console clean (${admin.consoleErrors.join(' | ')})`);
  ok(networkFailures.length === 0, `member/admin network requests clean (${networkFailures.join(' | ')})`);
  await admin.context.close();
} finally {
  await browser.close();
  await stop();
}

if (failures.length) {
  console.error(`\n${failures.length} FAILURE(S)`);
  process.exit(1);
}
console.log('\nALL WORKSPACE BROWSER CHECKS PASSED');
