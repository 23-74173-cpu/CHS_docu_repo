// Authorized member-only remaining document capture. Never opens /admin.
import { randomBytes } from 'node:crypto';
import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/home/joed/chs-uim-qa-screenshots';
const memberDir = path.join(output, '02-member-portal');
const workflowDir = path.join(output, '03-committee-workflows');
mkdirSync(memberDir, { recursive: true, mode: 0o700 });
mkdirSync(workflowDir, { recursive: true, mode: 0o700 });
const tag = randomBytes(6).toString('hex');
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff.');
const accounts = {
  cfim: { name: `DMS Screenshot CFIM ${tag}`, email: `qa.dms.cfim.${tag}@example.test`, position: 'Member' },
  chear: { name: `DMS Screenshot CHEAR ${tag}`, email: `qa.dms.chear.${tag}@example.test`, position: 'Member' },
};
const pdfPath = path.join('/tmp/opencode', `dms-screenshot-${tag}.pdf`);
mkdirSync('/tmp/opencode', { recursive: true, mode: 0o700 });
writeFileSync(pdfPath, '%PDF-1.4\n%dms-screenshot\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n');
const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: Object.entries(accounts).map(([committee, account]) => ({ name: account.name, email: account.email, password, role: 'member', assignments: [{ committee_key: committee, position: account.position }] })),
});
const browser = await launchBrowser(chromium);
const captures = [];

async function shot(page, directory, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(160);
  const file = path.join(directory, `dms-${name}-${tag}-${width}.png`);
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

async function openActions(page) {
  const menu = page.locator('.explorer-actions-menu');
  if (await menu.count() !== 1) throw new Error('Explorer actions menu missing');
  if (!(await menu.evaluate(element => element.open))) await menu.locator(':scope > summary').click();
}

async function createFolder(page, name) {
  await openActions(page);
  await page.locator('.explorer-actions-menu').getByRole('menuitem', { name: 'New folder', exact: true }).click();
  await page.locator('#folderCreateModal.is-open').waitFor();
  await page.locator('#folder-name').fill(name);
  await page.getByRole('button', { name: 'Create folder', exact: true }).click();
  await page.locator('.docs-card--folder', { hasText: name }).waitFor();
}

try {
  const member = await browser.newPage();
  await login(member, accounts.cfim);
  await member.goto(`${base}/member/documents?view=grid`, { waitUntil: 'networkidle' });
  await shot(member, memberDir, 'cfim-library-before-folder', 1440);
  const root = member.getByRole('link', { name: /CFIM/ }).first();
  await root.click();
  await member.waitForLoadState('networkidle');
  await createFolder(member, `Screenshot folder ${tag}`);
  await shot(member, memberDir, 'cfim-folder-created', 1440);
  const folder = member.locator('.docs-card--folder', { hasText: `Screenshot folder ${tag}` }).first();
  await folder.locator('.docs-folder-link').click();
  await member.waitForLoadState('networkidle');
  await shot(member, memberDir, 'cfim-folder-mobile', 390);
  await openActions(member);
  await member.locator('.explorer-actions-menu').getByRole('menuitem', { name: 'Upload document', exact: true }).click();
  await member.locator('#uploadModal.is-open').waitFor();
  await member.locator('#up-title').fill(`Folder document ${tag}`);
  await member.locator('#up-file').setInputFiles(pdfPath);
  await member.getByRole('button', { name: /^Upload$/i }).click();
  const confirm = member.locator('#uimConfirmModal.is-open');
  await confirm.waitFor();
  await shot(member, workflowDir, 'folder-upload-confirmation', 390);
  await confirm.locator('#uimConfirmGo').click();
  await member.waitForLoadState('networkidle');
  await shot(member, workflowDir, 'folder-document-uploaded-draft', 1440);
  const downloaded = member.locator('[data-explorer-item]', { hasText: `Folder document ${tag}` });
  if (await downloaded.count() !== 1) throw new Error('Uploaded folder document was not rendered');
  const documentActions = downloaded.locator('summary[aria-label^="Actions for"], button[aria-label^="Actions for"]');
  if (await documentActions.count() > 0) await documentActions.first().click();
  await downloaded.locator('[data-explorer-open-details]').click();
  await member.locator('.uim-modal.is-open').waitFor();
  await shot(member, workflowDir, 'folder-document-detail', 390);

  // Member-to-member access and sharing are policy-scoped; capture the second
  // committee's isolated empty/library state without attempting unauthorized sharing.
  const other = await browser.newPage();
  await login(other, accounts.chear);
  await other.goto(`${base}/member/documents?view=grid`, { waitUntil: 'networkidle' });
  await shot(other, memberDir, 'chear-private-library-isolation', 390);
  await other.close();
  await member.close();
} finally {
  await browser.close();
  await stop();
}

console.log(JSON.stringify({ captured: captures.length, scope: 'non-admin folders and member document management' }));
