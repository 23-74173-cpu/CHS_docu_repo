import { mkdirSync } from 'node:fs';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const password = 'workspace-phase2-browser-password';
const { base, stop, artisan } = await bootApp({
  uatPassword: password,
  seeds: [
    { name: 'Workspace CFIM Member', email: 'workspace.cfim.member@example.test', password, role: 'member', committee: 'cfim', position: 'Member' },
    { name: 'Workspace Admin', email: 'workspace.admin@example.test', password, role: 'admin', admin_role: 'adviser' },
  ],
});
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
const chromium = await importPlaywright();

const shots = '/tmp/opencode/documents-workspace-phase2/browser-screenshots';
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

const browser = await launchBrowser(chromium);

async function session(email, portal, viewport = { width: 1440, height: 900 }) {
  const context = await browser.newContext({ viewport });
  const page = await context.newPage();
  const consoleErrors = [];
  page.on('console', (message) => {
    if (message.type() === 'error'
      && !message.text().includes('Failed to load resource')
      && !message.text().includes('fonts.googleapis.com')) consoleErrors.push(message.text());
  });
  page.on('pageerror', (error) => consoleErrors.push(error.message));
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForLoadState('networkidle');
  const loginErrors = await page.locator('form[action$="/login"] .errors').innerText().catch(() => '');
  if (loginErrors) throw new Error(`Fixture login failed for ${email}: ${loginErrors}`);
  await page.goto(`${base}/${portal}/dashboard`);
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
  await page.locator('.folder-card', { hasText: name }).first().waitFor({ timeout: 15000 });
}

async function memberAtCommitteeRoot(page) {
  await page.goto(`${base}/member/documents?folder=all`);
  await page.waitForLoadState('networkidle');
  await page.locator('.folder-nav a', { hasText: 'CFIM' }).first().click();
  await page.waitForURL((url) => Boolean(url.searchParams.get('folder')));
  await page.waitForLoadState('networkidle');
  await page.locator('.folder-workspace').waitFor();
}

try {
  const member = await session('workspace.cfim.member@example.test', 'member');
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
  ok(await page.locator('.document-actions .btn-primary').count() === 0, 'file grid: permanent Download buttons removed');
  ok(await page.locator('.document-item-menu').count() >= 1, 'file grid: per-item actions menu available');
  await noOverflow(page, '[1440px] member CFIM root');
  await page.screenshot({ path: `${shots}/member-cfim-1440.png`, fullPage: true });

  await openActions(page);
  const actionsText = (await page.locator('.explorer-actions-menu .explorer-menu-popover').innerText()).replace(/\s+/g, ' ');
  ok(actionsText.includes('New folder'), 'member actions: New folder available at manageable root');
  ok(actionsText.includes('Upload document'), 'member actions: Upload available');
  ok(actionsText.includes('Filters'), 'member actions: Filters available');
  ok(actionsText.includes('Copy location'), 'member actions: Copy location available');
  ok(actionsText.includes('Select all'), 'member actions: Select all available');
  ok(actionsText.includes('Properties'), 'member actions: Properties available');
  await closeMenus(page);

  const folderName = `QA Folder ${Date.now()}`;
  await createFolder(page, folderName);
  ok(await page.locator('.folder-card', { hasText: folderName }).count() === 1, 'member documents: created folder appears in icon grid');
  await page.screenshot({ path: `${shots}/member-cfim-with-folder-1440.png`, fullPage: true });

  await page.locator('.folder-card', { hasText: folderName }).first().click();
  await page.waitForURL((url) => Boolean(url.searchParams.get('folder')));
  await page.waitForLoadState('networkidle');
  await page.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: folderName }).waitFor({ timeout: 10000 });
  ok((await page.locator('.document-empty-compact').innerText()).includes('This folder is empty.'), 'empty folder: document empty state distinguishes an empty folder');
  ok(await page.locator('.folder-empty-note').count() === 0, 'empty folder: obsolete subfolder note is absent');
  await page.screenshot({ path: `${shots}/member-empty-folder-1440.png`, fullPage: true });

  const childName = `QA Child ${Date.now()}`;
  await createFolder(page, childName);
  ok(await page.locator('.folder-card', { hasText: childName }).count() === 1, 'empty folder: child folder creation works');

  await page.locator('.folder-breadcrumbs a', { hasText: 'CFIM' }).first().click();
  await page.waitForFunction(() => new URL(window.location.href).searchParams.get('folder') === '1', null, { timeout: 15000 });
  await page.locator('.document-card', { hasText: 'UAT CFIM Budget Document' }).waitFor({ timeout: 10000 });

  await page.locator('.explorer-view-controls button[data-document-view="list"]').click();
  ok(await page.locator('[data-document-grid]').getAttribute('data-document-view') === 'list', 'view switch: list view applies to document grid');
  ok(await page.locator('.document-card').count() === 1, 'view switch: list uses same document result set');
  ok((await page.locator('.document-list-columns').innerText()).includes('Name'), 'view switch: list displays Name column');
  ok((await page.locator('.document-list-columns').innerText()).includes('Modified'), 'view switch: list displays Modified column');
  ok(new URL(page.url()).searchParams.get('view') === 'list', 'view switch: list view persisted in URL');
  await page.screenshot({ path: `${shots}/member-cfim-list-1440.png`, fullPage: true });
  await page.locator('.explorer-view-controls button[data-document-view="grid"]').click();
  ok(await page.locator('[data-document-grid]').getAttribute('data-document-view') === 'grid', 'view switch: returns to icon view');

  const fileItem = page.locator('.document-card').first();
  await fileItem.click({ button: 'right' });
  ok(await fileItem.getAttribute('aria-selected') === 'true', 'context menu: right-click selects the document');
  ok(await fileItem.locator('.document-item-menu').evaluate((el) => el.open), 'context menu: right-click opens authorized per-file actions');
  ok((await fileItem.locator('.document-item-menu-popover').innerText()).includes('Download'), 'context menu: authorized download action is present');
  await closeMenus(page);
  await fileItem.dblclick();
  await page.locator('.uim-modal:visible .document-modal').waitFor({ timeout: 10000 });
  ok(await page.locator('.document-modal:visible').count() === 1, 'file activation: double-click opens document details');
  await page.keyboard.press('Escape');

  await page.locator('[data-view-menu] > summary').click();
  await page.locator('[data-icon-size]').selectOption('large');
  ok(await page.locator('.folder-workspace').getAttribute('data-icon-size') === 'large', 'view options: large icon size applies');
  const iconCookie = await page.evaluate(() => document.cookie);
  ok(iconCookie.includes('uim_document_icon_size=large'), 'view options: icon size persists in cookie');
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
      && region.dataset.filtered === 'true'
      && new URL(window.location.href).searchParams.get('q') === 'zzzz-no-match';
  }, null, { timeout: 15000 });
  ok((await page.locator('[data-document-results]').innerText()).includes('No documents match'), 'search: zero results show filtered empty state');
  ok(new URL(page.url()).searchParams.get('q') === 'zzzz-no-match', 'search: query persisted in URL');
  await page.screenshot({ path: `${shots}/member-search-empty-1440.png`, fullPage: true });

  await page.locator('[data-clear-document-search]').click();
  await page.keyboard.press('Escape');
  ok(await page.locator('[data-explorer-breadcrumbs]').isVisible(), 'search: Escape restores the folder path');
  await page.locator('[data-open-document-search]').click();
  await page.locator('[data-document-search] input[type="search"]').fill('');
  await page.locator('[data-document-search] input[type="search"]').press('Enter');
  await page.waitForFunction(() => !new URL(window.location.href).searchParams.has('q'), { timeout: 15000 });
  await page.waitForLoadState('networkidle');
  ok(await page.locator('.document-card', { hasText: 'UAT CFIM Budget Document' }).count() === 1, 'search reset: documents return after reset');

  await page.locator('[data-view-menu] > summary').focus();
  await page.keyboard.press('Enter');
  ok(await page.locator('[data-view-menu]').evaluate((el) => el.open), 'keyboard: View Options opens with Enter');
  await page.keyboard.press('Escape');
  ok(!(await page.locator('[data-view-menu]').evaluate((el) => el.open)), 'keyboard: Escape closes View Options');

  await page.locator('.document-card').first().focus();
  await page.keyboard.press('Control+a');
  ok(await page.locator('[data-explorer-selection]').isVisible(), 'keyboard: Ctrl+A opens selection bar');
  ok((await page.locator('[data-selection-count]').innerText()).includes('selected'), 'keyboard: selection count is announced');
  await page.locator('[data-selection-clear]').click();
  ok(!(await page.locator('[data-explorer-selection]').isVisible()), 'keyboard: clear selection hides selection bar');

  await page.locator('.document-card').first().focus();
  await page.keyboard.press('Shift+F10');
  ok(await page.locator('.document-card').first().locator('.document-item-menu').evaluate((el) => el.open), 'keyboard: Shift+F10 opens item actions');
  await closeMenus(page);

  await page.locator('[data-open-document-search]').click();
  await page.locator('[data-document-search] input[type="search"]').fill('workspace');
  await page.waitForFunction(() => new URL(window.location.href).searchParams.get('q') === 'workspace', { timeout: 15000 });
  await page.waitForLoadState('networkidle');
  ok(!(await page.locator('[data-history-back]').isDisabled()), 'history: back enabled after an in-workspace search');
  await page.locator('[data-history-back]').click();
  await page.waitForFunction(() => !new URL(window.location.href).searchParams.has('q'), { timeout: 15000 });
  ok(!(await page.locator('[data-history-forward]').isDisabled()), 'history: forward enabled after going back');
  await page.locator('[data-history-forward]').click();
  await page.waitForFunction(() => new URL(window.location.href).searchParams.get('q') === 'workspace', { timeout: 15000 });
  ok(true, 'history: forward restores the searched URL');

  for (const width of [320, 768, 1024]) {
    await page.setViewportSize({ width, height: 900 });
    await noOverflow(page, `[${width}px] member workspace`);
  }
  await page.setViewportSize({ width: 768, height: 900 });
  await page.goto(`${base}/member/documents?folder=all`);
  await page.waitForLoadState('networkidle');
  await page.locator('.folder-nav a', { hasText: 'CFIM' }).first().click();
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
  await member.context.close();

  const admin = await session('workspace.admin@example.test', 'admin');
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
  ok(adminActions.includes('Filters'), 'admin actions: Filters available');
  await closeMenus(page);
  await page.locator('.explorer-view-menu > summary').click();
  ok(await page.locator('[data-document-sort] option', { hasText: 'Size' }).count() === 0, 'admin view options: Size sort remains unsupported');
  await closeMenus(page);
  await noOverflow(page, '[1440px] admin documents');
  await page.screenshot({ path: `${shots}/admin-documents-1440.png`, fullPage: true });

  await page.setViewportSize({ width: 390, height: 844 });
  await page.reload();
  await page.waitForLoadState('networkidle');
  await noOverflow(page, '[390px] admin documents');
  await page.screenshot({ path: `${shots}/admin-documents-390.png`, fullPage: true });
  ok(admin.consoleErrors.length === 0, `admin browser console clean (${admin.consoleErrors.join(' | ')})`);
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
