// Folder DMS browser checks (Phase 2–3).
//
// Covers member folder creation, upload-to-folder, document movement, the
// explicit-grant Council Shared area, cross-committee invisibility, and
// responsive layouts at 320/390/768/1440 px.
//
// Run against the isolated browser database:
//   BROWSER_DB_USERNAME=chs_test node tests/browser/folder-dms.mjs

import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { REPO, bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const shots = path.join(REPO, 'qa-audit', 'implementation', 'phase-02-03', 'screenshots');
mkdirSync(shots, { recursive: true });

const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: [
    { name: 'Folder CFIM Member', email: 'browser.folder.cfim@example.test', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Member' }] },
    { name: 'Folder CHEAR Member', email: 'browser.folder.chear@example.test', password: 'pw123456', role: 'member', committee: 'chear', assignments: [{ committee_key: 'chear', position: 'Member' }] },
    { name: 'Folder Admin', email: 'browser.folder.admin@example.test', password: 'pw123456', role: 'admin', admin_role: 'adviser' },
  ],
});

const browser = await launchBrowser(chromium);
const pdfPath = '/tmp/opencode/folder-dms-proof.pdf';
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

async function createFolder(page, name) {
  await page.getByRole('button', { name: 'New folder' }).first().click();
  await page.locator('#folderCreateModal.is-open').waitFor();
  await page.fill('#folder-name', name);
  await page.getByRole('button', { name: 'Create folder' }).click();
  await confirm(page, 'Create folder');
  await page.locator('.folder-card', { hasText: name }).first().waitFor({ timeout: 10000 });
}

async function openFolder(page, name) {
  await page.locator('.folder-card', { hasText: name }).first().click();
  await page.waitForLoadState('networkidle');
  await page.locator('.folder-heading h2', { hasText: name }).waitFor({ timeout: 10000 });
}

const noOverflow = async (page, label) => {
  const delta = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(delta <= 1, `${label}: no horizontal overflow (delta ${delta}px)`);
};

try {
  // Member: create nested folders, upload into one, then move the document.
  const member = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(member, 'browser.folder.cfim@example.test');
  await member.goto(`${base}/member/documents?view=folders`);
  await member.locator('.folder-workspace').waitFor();
  ok((await member.locator('.folder-sidebar').innerText()).includes('CFIM'), 'member sees the private CFIM root');
  ok((await member.locator('.folder-sidebar').innerText()).includes('All folders'), 'member can switch to all folders');
  await noOverflow(member, '[1440px] member documents');

  await member.getByRole('link', { name: /CFIM/ }).first().click();
  await member.waitForURL((url) => Boolean(url.searchParams.get('folder')) && url.searchParams.get('folder') !== 'all');
  const cfimRootId = new URL(member.url()).searchParams.get('folder');
  ok(Boolean(cfimRootId), 'committee root link opens a stable folder URL');
  await member.locator('.folder-heading h2', { hasText: 'CFIM — Committee Files' }).waitFor();

  await createFolder(member, 'Board Minutes');
  await createFolder(member, 'Archive 2026');
  await openFolder(member, 'Board Minutes');
  const boardFolderId = new URL(member.url()).searchParams.get('folder');
  ok(Boolean(boardFolderId), 'folder card opens a stable folder id URL');
  ok((await member.locator('.folder-breadcrumbs').innerText()).includes('Board Minutes'), 'breadcrumb shows the current folder');
  await member.screenshot({ path: path.join(shots, 'member-folder-1440.png') });

  await member.getByRole('button', { name: 'Upload document' }).first().click();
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

  const opener = member.locator('[data-open-modal^="docModal-"]').first();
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

  await member.goto(`${base}/member/documents?view=folders&folder=${cfimRootId}`);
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
  ok(((await admin.locator('.folder-sidebar').innerText()) || '').includes('All documents'), 'admin folder sidebar offers All documents');
  await admin.getByRole('link', { name: 'All documents' }).first().click();
  await admin.waitForURL((url) => url.searchParams.get('folder') === 'all');
  await admin.locator('[data-folder-content] .document-results').waitFor();
  ok(((await admin.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'admin All documents lists documents from every folder');
  await admin.goto(`${base}/admin/documents?folder=all&committee=chear`);
  ok(!((await admin.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'admin All documents filters by committee');
  await admin.goto(`${base}/admin/documents?folder=all&committee=cfim`);
  ok(((await admin.locator('body').innerText()) || '').includes('Board minutes browser proof'), 'admin All documents includes the matching committee record');
  await admin.getByRole('link', { name: 'Council Shared' }).first().click();
  await admin.waitForLoadState('networkidle');
  await admin.locator('.folder-heading h2', { hasText: 'Council Shared' }).waitFor();
  await admin.locator('.folder-shared-access summary').click();
  await admin.selectOption('#grant-committee', 'cfim');
  await admin.getByRole('button', { name: 'Grant committee access' }).click();
  await confirm(admin, 'Grant committee access');
  await admin.locator('.folder-shared-access summary').click();
  ok(((await admin.locator('.folder-grant-list').innerText()) || '').includes('Can view'), 'view-only committee grant is listed');
  await admin.screenshot({ path: path.join(shots, 'admin-shared-grant-1440.png') });

  // Member: shared area is visible but read-only until manage is granted.
  await member.goto(`${base}/member/documents?view=folders`);
  await member.getByRole('link', { name: 'Council Shared' }).first().click();
  await member.waitForLoadState('networkidle');
  await member.locator('.folder-heading h2', { hasText: 'Council Shared' }).waitFor();
  ok(await member.getByRole('button', { name: 'New folder' }).count() === 0, 'view-only shared grant cannot create folders');

  await admin.goto(`${base}/admin/documents`);
  await admin.locator('[data-folder-workspace]').waitFor({ state: 'visible' });
  await admin.getByRole('link', { name: 'Council Shared' }).first().click();
  await admin.waitForLoadState('networkidle');
  await admin.locator('.folder-shared-access summary').click();
  await admin.selectOption('#grant-committee', 'cfim');
  await admin.locator('form:has(#grant-committee) input[name="can_manage"]').check();
  await admin.getByRole('button', { name: 'Grant committee access' }).click();
  await confirm(admin, 'Grant committee access');
  await admin.locator('.folder-shared-access summary').click();
  ok(((await admin.locator('.folder-grant-list').innerText()) || '').includes('Can manage'), 'manage grant is listed');

  await member.goto(`${base}/member/documents?view=folders`);
  await member.getByRole('link', { name: 'Council Shared' }).first().click();
  await member.waitForLoadState('networkidle');
  await member.locator('.folder-heading h2', { hasText: 'Council Shared' }).waitFor();
  ok(await member.getByRole('button', { name: 'New folder' }).count() === 1, 'manage shared grant can create folders');
  await createFolder(member, 'Shared notes');
  ok(((await member.locator('body').innerText()) || '').includes('Shared notes'), 'shared folder is created and listed');
  await member.screenshot({ path: path.join(shots, 'member-shared-manage-1440.png') });

  // Folder navigation keeps the scroll position and supports back/forward.
  await member.setViewportSize({ width: 1440, height: 520 });
  await member.goto(`${base}/member/documents?view=folders&folder=${boardFolderId}&tab=draft`);
  await member.locator('.folder-workspace').waitFor();
  await member.evaluate(() => window.scrollTo(0, 160));
  const beforeScroll = await member.evaluate(() => window.scrollY);
  ok(beforeScroll > 0, 'folder page is tall enough to verify scroll restoration');
  await member.getByRole('link', { name: 'All folders' }).first().click();
  await member.waitForURL((url) => url.searchParams.get('folder') === 'all');
  await member.locator('.folder-eyebrow', { hasText: 'All folders' }).waitFor();
  const afterScroll = await member.evaluate(() => window.scrollY);
  ok(Math.abs(afterScroll - beforeScroll) <= 4, 'folder navigation preserves the scroll position');
  ok(await member.locator('.folder-nav a[aria-current="page"]', { hasText: 'All folders' }).count() === 1, 'selected folder is marked active after navigation');
  await member.goBack();
  await member.locator('.folder-heading h2', { hasText: 'Board Minutes' }).waitFor();
  await member.waitForTimeout(300);
  const backScroll = await member.evaluate(() => window.scrollY);
  ok(Math.abs(backScroll - beforeScroll) <= 4, 'back navigation restores the previous scroll position');
  ok(await member.locator('.folder-nav a[aria-current="page"]', { hasText: 'Board Minutes' }).count() === 1, 'back navigation restores the active folder');

  // CHEAR member: no CFIM or Council Shared folder discovery without a grant.
  const outsider = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(outsider, 'browser.folder.chear@example.test');
  await outsider.goto(`${base}/member/documents?view=folders`);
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
