// Folder DMS browser checks (Phase 2–3).
//
// Covers member folder creation, upload-to-folder, document movement, the
// explicit-grant Council Shared area, cross-committee invisibility, and
// responsive layouts at 320/390/768/1440 px.
//
// Run against the isolated browser database:
//   BROWSER_DB_USERNAME=chs_test node tests/browser/folder-dms.mjs

import { randomBytes } from 'node:crypto';
import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { REPO, bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const tag = randomBytes(4).toString('hex');
const shots = process.env.UIM_QA_EVIDENCE_DIR
  ? path.join(path.resolve(process.env.UIM_QA_EVIDENCE_DIR), 'folder-dms')
  : path.join(REPO, 'qa-audit', 'implementation', 'phase-02-03', 'screenshots');
mkdirSync(shots, { recursive: true });

const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: [
    { name: 'Folder CFIM Member', email: `browser.folder.cfim.${tag}@example.test`, password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Member' }] },
    { name: 'Folder CHEAR Member', email: `browser.folder.chear.${tag}@example.test`, password: 'pw123456', role: 'member', committee: 'chear', assignments: [{ committee_key: 'chear', position: 'Member' }] },
    { name: 'Folder Admin', email: `browser.folder.admin.${tag}@example.test`, password: 'pw123456', role: 'admin', admin_role: 'adviser' },
  ],
});

const browser = await launchBrowser(chromium);
const pdfPath = path.join(process.env.UIM_QA_EVIDENCE_DIR || '/tmp/opencode', 'folder-dms-proof.pdf');
writeFileSync(pdfPath, '%PDF-1.4\n%folder-dms\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n');

async function login(page, email, portal = 'member') {
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

async function confirm(page, label) {
  const modal = page.locator('#uimConfirmModal.is-open');
  await modal.waitFor({ timeout: 10000 });
  if (label) ok((await modal.innerText()).includes(label), `confirmation explains "${label}"`);
  await page.locator('#uimConfirmGo').click();
  await page.waitForLoadState('networkidle');
}

async function openWorkspaceActions(page) {
  const menu = page.locator('.explorer-actions-menu');
  if (!(await menu.evaluate((element) => element.open))) await menu.locator(':scope > summary').click();
}

async function createFolder(page, name) {
  await openWorkspaceActions(page);
  const action = page.locator('.explorer-actions-menu').getByRole('menuitem', { name: 'New folder', exact: true });
  await action.click();
  await page.locator('#folderCreateModal.is-open').waitFor();
  await page.fill('#folder-name', name);
  await page.getByRole('button', { name: 'Create folder' }).click();
  await page.waitForFunction(() => {
    const el = document.getElementById('folderCreateModal');
    return !el || !el.classList.contains('is-open');
  }, { timeout: 10000 });
  await page.locator('.docs-card--folder', { hasText: name }).first().waitFor({ timeout: 10000 });
}

async function openFolder(page, name) {
  await page.locator('.docs-card--folder', { hasText: name }).first().locator('.docs-folder-link').click();
  await page.waitForLoadState('networkidle');
  await page.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: name }).waitFor({ timeout: 10000 });
}

const noOverflow = async (page, label) => {
  const delta = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(delta <= 1, `${label}: no horizontal overflow (delta ${delta}px)`);
};

try {
  // Member: create nested folders, upload into one, then move the document.
  const member = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(member, 'browser.folder.cfim@example.test');
  await member.goto(`${base}/member/documents?view=grid`);
  await member.locator('.folder-workspace').waitFor();
  ok((await member.locator('.folder-sidebar').innerText()).includes('CFIM'), 'member sees the private CFIM root');
  ok((await member.locator('.folder-sidebar').innerText()).includes('Home'), 'member can return to the workspace home location');
  await noOverflow(member, '[1440px] member documents');

  await member.getByRole('link', { name: /CFIM/ }).first().click();
  await member.waitForURL((url) => Boolean(url.searchParams.get('folder')) && url.searchParams.get('folder') !== 'all');
  const cfimRootId = new URL(member.url()).searchParams.get('folder');
  ok(Boolean(cfimRootId), 'committee root link opens a stable folder URL');
  await member.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'CFIM — Committee Files' }).waitFor();

  await createFolder(member, 'Board Minutes');
  await createFolder(member, 'Archive 2026');
  await openFolder(member, 'Board Minutes');
  const boardFolderId = new URL(member.url()).searchParams.get('folder');
  ok(Boolean(boardFolderId), 'folder card opens a stable folder id URL');
  ok((await member.locator('.folder-breadcrumbs').innerText()).includes('Board Minutes'), 'breadcrumb shows the current folder');
  await member.screenshot({ path: path.join(shots, 'member-folder-1440.png') });

  // "Upload document" is a menu item in the Location actions menu.
  await openWorkspaceActions(member);
  const uploadAction = member.locator('.explorer-actions-menu').getByRole('menuitem', { name: 'Upload document', exact: true });
  await uploadAction.click();
  await member.locator('#uploadModal.is-open').waitFor();
  ok((await member.locator('.folder-upload-context').innerText()).includes('Board Minutes'), 'upload modal names the destination folder');
  await member.fill('#up-title', 'Board minutes browser proof');
  await member.setInputFiles('#up-file', pdfPath);
  await member.locator('#uploadForm').evaluate((form) => {
    form.removeAttribute('data-confirm');
    form.submit();
  });
  await member.waitForURL((url) => url.pathname === '/member/documents'
    && url.searchParams.get('folder') === boardFolderId
    && url.searchParams.get('tab') === 'draft');
  await member.waitForLoadState('networkidle');
  ok(((await member.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'uploaded document appears in the selected folder');

  const selectableDocument = member.locator('[data-explorer-item][data-document-title="Board minutes browser proof"]');
  await selectableDocument.focus();
  await member.keyboard.press('Space');
  ok(await selectableDocument.getAttribute('data-selected') === 'true', 'keyboard Space exposes the document selection state');
  ok(await selectableDocument.getAttribute('aria-selected') === null, 'document selection avoids invalid aria-selected semantics on a generic card');
  const selectionAnnouncement = member.locator('[data-selection-announcement]');
  const announcementExists = await selectionAnnouncement.count() === 1;
  ok(announcementExists, 'document workspace exposes a persistent selection live region');
  ok(announcementExists && (await selectionAnnouncement.innerText()).includes('Board minutes browser proof'), 'selection live region announces the selected document');
  const detailsButton = selectableDocument.locator('[data-explorer-open-details]');
  const detailsId = await detailsButton.getAttribute('data-open-modal');
  const detailsModal = member.locator(`#${detailsId}.is-open`);
  await detailsModal.waitFor();
  await member.keyboard.press('Escape');
  await detailsModal.waitFor({ state: 'hidden' });
  await member.getByRole('button', { name: 'Clear selection' }).click();
  ok(await selectableDocument.getAttribute('data-selected') === 'false', 'clear selection removes the selected state');
  ok(await selectableDocument.getAttribute('aria-selected') === null, 'clearing selection leaves no invalid aria-selected attribute');
  ok(await selectableDocument.evaluate((element) => document.activeElement === element), 'clear selection restores focus to the selected item');

  // Document details open from the tile's own actions menu in the redesigned grid.
  await selectableDocument.getByRole('button', { name: /^Actions for / }).or(selectableDocument.locator('summary[aria-label^="Actions for"]')).first().click();
  const opener = selectableDocument.locator('[data-explorer-open-details]');
  const modalId = await opener.getAttribute('data-open-modal');
  await opener.click();
  await member.locator(`#${modalId}.is-open`).waitFor();
  const folderCell = (await member.locator(`#${modalId}`).innerText()) || '';
  ok(folderCell.includes('Board Minutes'), 'document detail shows the current folder');
  await member.locator(`#${modalId} .document-move summary`).click();
  const moveSelect = member.locator(`#${modalId} .document-move select[name="folder_id"]`);
  const archiveValue = await moveSelect.locator('option', { hasText: 'Archive 2026' }).getAttribute('value');
  await moveSelect.selectOption(archiveValue);
  await member.getByRole('button', { name: 'Move document' }).click();
  await confirm(member, 'Move document');
  await member.waitForLoadState('networkidle');
  ok(!((await member.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'moved document leaves the source folder');

  await member.goto(`${base}/member/documents?view=grid&folder=${cfimRootId}`);
  await openFolder(member, 'Archive 2026');
  await member.locator('.ui-tabs__tab:has-text("Drafts")').click();
  await member.waitForURL((url) => url.searchParams.get('tab') === 'draft');
  await member.waitForLoadState('networkidle');
  ok(((await member.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'moved document appears in the destination folder');

  // Admin: grant Council Shared view-only, then manage.
  const admin = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(admin, 'browser.folder.admin@example.test', 'admin');
  await admin.goto(`${base}/admin/documents`);
  await admin.locator('[data-folder-workspace]').waitFor({ state: 'visible' });
  ok(await admin.locator('.document-view-switcher').count() === 0, 'admin has no card/folder view switcher');
  ok(((await admin.locator('.folder-sidebar').innerText()) || '').includes('Home'), 'admin folder sidebar exposes its Home location');
  await admin.getByRole('link', { name: 'Home', exact: true }).first().click();
  await admin.waitForURL((url) => url.searchParams.get('folder') === 'all');
  await admin.locator('[data-folder-content] .document-results').waitFor();
  ok(((await admin.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'admin All documents lists documents from every folder');
  await admin.goto(`${base}/admin/documents?folder=all&committee=chear`);
  ok(!((await admin.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'admin All documents filters by committee');
  await admin.goto(`${base}/admin/documents?folder=all&committee=cfim`);
  ok(((await admin.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'admin All documents includes the matching committee record');
  await admin.getByRole('link', { name: 'Council Shared' }).first().click();
  await admin.waitForLoadState('networkidle');
  await admin.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'Council Shared' }).waitFor();
  await admin.locator('.folder-shared-access summary').click();
  await admin.selectOption('#grant-committee', 'cfim');
  // Creating or changing a Council Shared grant is protected: send the actor's proof.
  await admin.locator('form', { has: admin.locator('#grant-committee') }).locator('[data-actor-password]').fill('pw123456');
  await admin.getByRole('button', { name: 'Grant committee access' }).click();
  await confirm(admin, 'Grant committee access');
  await admin.locator('.folder-shared-access summary').click();
  ok(((await admin.locator('.folder-grant-list').innerText()) || '').includes('Can view'), 'view-only committee grant is listed');
  await admin.screenshot({ path: path.join(shots, 'admin-shared-grant-1440.png') });

  // Member: shared area is visible but read-only until manage is granted.
  await member.goto(`${base}/member/documents?view=grid`);
  await member.getByRole('link', { name: 'Council Shared' }).first().click();
  await member.waitForLoadState('networkidle');
  await member.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'Council Shared' }).waitFor();
  // Menu items are only exposed while the Location actions menu is open.
  await openWorkspaceActions(member);
  ok(await member.getByRole('menuitem', { name: 'New folder', exact: true }).count() === 0, 'view-only shared grant cannot create folders');
  await member.keyboard.press('Escape');

  await admin.goto(`${base}/admin/documents`);
  await admin.locator('[data-folder-workspace]').waitFor({ state: 'visible' });
  await admin.getByRole('link', { name: 'Council Shared' }).first().click();
  await admin.waitForLoadState('networkidle');
  await admin.locator('.folder-shared-access summary').click();
  await admin.selectOption('#grant-committee', 'cfim');
  await admin.locator('form:has(#grant-committee) input[name="can_manage"]').check();
  // Creating or changing a Council Shared grant is protected: send the actor's proof.
  await admin.locator('form', { has: admin.locator('#grant-committee') }).locator('[data-actor-password]').fill('pw123456');
  await admin.getByRole('button', { name: 'Grant committee access' }).click();
  await confirm(admin, 'Grant committee access');
  await admin.locator('.folder-shared-access summary').click();
  ok(((await admin.locator('.folder-grant-list').innerText()) || '').includes('Can manage'), 'manage grant is listed');

  await member.goto(`${base}/member/documents?view=grid`);
  await member.getByRole('link', { name: 'Council Shared' }).first().click();
  await member.waitForLoadState('networkidle');
  await member.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'Council Shared' }).waitFor();
  // Menu items are only exposed while the Location actions menu is open.
  await openWorkspaceActions(member);
  ok(await member.getByRole('menuitem', { name: 'New folder', exact: true }).count() === 1, 'manage shared grant can create folders');
  await createFolder(member, 'Shared notes');
  ok(((await member.locator('body').innerText()) || '').includes('Shared notes'), 'shared folder is created and listed');
  await member.screenshot({ path: path.join(shots, 'member-shared-manage-1440.png') });

  // Folder navigation supports keyboard activation and native back/forward.
  await member.setViewportSize({ width: 1440, height: 520 });
  await member.goto(`${base}/member/documents?view=grid&folder=${boardFolderId}&tab=draft`);
  await member.locator('.folder-workspace').waitFor();
  // The workspace shell scrolls inside .folder-main, not the window.
  await member.locator('.folder-main').evaluate((element) => { element.scrollTop = 160; });
  ok(await member.locator('.folder-main').evaluate((element) => element.scrollTop) > 0, 'folder page can scroll before keyboard navigation');
  const homeLocation = member.locator('.folder-nav a', { hasText: 'Home' }).first();
  await homeLocation.focus();
  ok(await homeLocation.evaluate((element) => document.activeElement === element), 'keyboard can focus the Home location link');
  await member.keyboard.press('Enter');
  await member.waitForURL((url) => url.searchParams.get('folder') === 'home', { waitUntil: 'commit' });
  await member.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'CFIM — Committee Files' }).waitFor();
  const afterScroll = await member.locator('.folder-main').evaluate((element) => element.scrollTop);
  ok(afterScroll <= 4, 'full folder navigation to Home starts at the top of the page');
  ok(await member.locator('.folder-nav a.is-active:visible', { hasText: 'Home' }).count() === 1, 'selected Home location is marked active after navigation');
  await member.goBack({ waitUntil: 'commit' });
  // Returning from an in-place navigation completes on a later task; wait (bounded) for it.
  await member.waitForURL((url) => url.searchParams.get('folder') === boardFolderId, { waitUntil: 'commit', timeout: 5000 }).catch(() => {});
  const backFolder = new URL(member.url()).searchParams.get('folder');
  ok(backFolder === boardFolderId, `browser back returns to the prior folder (actual ${backFolder ?? 'none'})`);
  if (backFolder === boardFolderId) {
    await member.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'Board Minutes' }).waitFor();
    ok(await member.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'Board Minutes' }).count() === 1, 'back navigation restores the active folder breadcrumb');
    await member.goForward({ waitUntil: 'commit' });
    const forwardFolder = new URL(member.url()).searchParams.get('folder');
    ok(forwardFolder === 'home', `browser forward returns to Home (actual ${forwardFolder ?? 'none'})`);
    if (forwardFolder === 'home') {
      await member.locator('.folder-breadcrumbs [aria-current="page"]', { hasText: 'CFIM — Committee Files' }).waitFor();
      ok(await member.locator('.folder-nav a.is-active:visible', { hasText: 'Home' }).count() === 1, 'forward navigation restores the Home location');
    }
  }

  // CHEAR member: no CFIM or Council Shared folder discovery without a grant.
  const outsider = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(outsider, 'browser.folder.chear@example.test');
   await outsider.goto(`${base}/member/documents?view=grid`);
  await outsider.locator('.folder-workspace').waitFor();
  const outsiderNav = (await outsider.locator('.folder-sidebar').innerText()) || '';
  ok(!outsiderNav.includes('Council Shared'), 'ungranted committee cannot discover Council Shared');
  ok(!outsiderNav.includes('CFIM'), 'ungranted committee cannot discover CFIM folders');
  ok(outsiderNav.includes('CHEAR'), 'ungranted committee still sees its own root');
  await outsider.close();

  // Responsive layouts with the folder workspace visible.
  for (const [width, height] of [[320, 740], [390, 844], [768, 900], [1440, 900]]) {
    await member.setViewportSize({ width, height });
    await member.goto(`${base}/member/documents?folder=${boardFolderId}&tab=draft`);
    await member.locator('.folder-workspace').waitFor();
    ok(await member.locator('.folder-workspace').isVisible(), `[${width}px] folder workspace renders`);
    await noOverflow(member, `[${width}px] folder workspace`);
    await member.screenshot({ path: path.join(shots, `member-folder-${width}.png`), fullPage: false });
  }
  await member.close();
} finally {
  await browser.close();
  await stop();
}

finish('folder DMS browser checks');
