// Authorized member-only document workflow capture. Never opens /admin.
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
  ph: { name: `Document Screenshot PH ${tag}`, email: `qa.document.ph.${tag}@example.test`, position: 'Project Head' },
  cm: { name: `Document Screenshot CM ${tag}`, email: `qa.document.cm.${tag}@example.test`, position: 'Member' },
  fo: { name: `Document Screenshot FO ${tag}`, email: `qa.document.fo.${tag}@example.test`, position: 'Facilitating Officer' },
  member: { name: `Document Screenshot Member ${tag}`, email: `qa.document.member.${tag}@example.test`, position: 'Member' },
};
const title = `Document screenshot ${tag}`;
const pdfPath = path.join('/tmp/opencode', `document-screenshot-${tag}.pdf`);
mkdirSync('/tmp/opencode', { recursive: true, mode: 0o700 });
writeFileSync(pdfPath, '%PDF-1.4\n%synthetic-document\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n');
const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: Object.values(accounts).map((account) => ({ name: account.name, email: account.email, password, role: 'member', assignments: [{ committee_key: 'cfim', position: account.position }] })),
  workflowAuthorities: [
    { committee_key: 'cfim', stage: 'review', email: accounts.ph.email },
    { committee_key: 'cfim', stage: 'approval', email: accounts.fo.email },
  ],
});
const browser = await launchBrowser(chromium);
const captures = [];

async function shot(page, directory, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(160);
  const file = path.join(directory, `document-${name}-${tag}-${width}.png`);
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

async function confirm(page, label) {
  const modal = page.locator('#uimConfirmModal.is-open');
  await modal.waitFor();
  await shot(page, workflowDir, `${label}-confirmation`, 390);
  await modal.locator('#uimConfirmGo').click();
  await page.waitForLoadState('networkidle');
}

async function openDocument(page, documentTitle) {
  const entry = page.locator('[data-explorer-item]', { hasText: documentTitle }).first();
  if (await entry.count() !== 1) throw new Error(`Document entry not found: ${documentTitle}`);
  const opener = entry.locator('[data-explorer-open-details]');
  const modalId = await opener.getAttribute('data-open-modal');
  if (!modalId) throw new Error('Document detail opener has no modal identity');
  await entry.locator('summary').click();
  await opener.click();
  await page.locator(`#${modalId}.is-open`).waitFor();
  return page.locator(`#${modalId}`);
}

try {
  const ph = await browser.newPage();
  await login(ph, accounts.ph);
  await ph.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  await shot(ph, memberDir, 'document-drafts-before-upload', 1440);
  const upload = ph.locator("[data-open-modal='uploadModal']");
  if (await upload.count() !== 1) throw new Error('Member upload control missing');
  if (await upload.isVisible() === false) {
    const menu = ph.locator('.explorer-actions-menu');
    await menu.locator(':scope > summary').click();
  }
  await upload.click();
  await ph.locator('#uploadModal.is-open').waitFor();
  await ph.locator('#up-title').fill(title);
  await ph.locator('#up-description').fill('Synthetic document workflow screenshot fixture.');
  await ph.locator('#up-file').setInputFiles(pdfPath);
  await ph.getByRole('button', { name: /^Upload$/i }).click();
  await confirm(ph, 'document-upload');
  await ph.waitForURL(url => url.pathname === '/member/documents' && url.searchParams.get('tab') === 'draft');
  await ph.locator('[data-explorer-item]', { hasText: title }).waitFor();
  await shot(ph, workflowDir, 'project-head-document-draft', 1440);
  await shot(ph, workflowDir, 'project-head-document-draft', 390);
  const detail = await openDocument(ph, title);
  await shot(ph, workflowDir, 'project-head-document-detail', 768);
  const reviewer = detail.locator('select[name="assigned_reviewer_id"]');
  if (await reviewer.count() !== 1) throw new Error('Project Head document review control missing');
  const reviewerOption = reviewer.locator('option', { hasText: accounts.cm.name });
  if (await reviewerOption.count() !== 1) throw new Error('Document reviewer option missing or ambiguous');
  const reviewerValue = await reviewerOption.getAttribute('value');
  if (!reviewerValue) throw new Error('Document reviewer option has no value');
  await reviewer.selectOption(reviewerValue);
  await detail.getByRole('button', { name: /Submit to Committee Member review/ }).click();
  await confirm(ph, 'document-submit-review');
  await ph.close();

  const cm = await browser.newPage();
  await login(cm, accounts.cm);
  await cm.goto(`${base}/member/documents?tab=queue`, { waitUntil: 'networkidle' });
  await shot(cm, memberDir, 'committee-member-document-queue', 768);
  const reviewDetail = await openDocument(cm, title);
  await shot(cm, workflowDir, 'committee-member-document-review', 390);
  await reviewDetail.getByRole('button', { name: /Forward for FO approval/ }).click();
  await confirm(cm, 'document-review-forward');
  await cm.close();

  const fo = await browser.newPage();
  await login(fo, accounts.fo);
  await fo.goto(`${base}/member/documents?tab=queue`, { waitUntil: 'networkidle' });
  await shot(fo, memberDir, 'facilitating-officer-document-queue', 1440);
  const approvalDetail = await openDocument(fo, title);
  await shot(fo, workflowDir, 'facilitating-officer-document-approval', 390);
  await approvalDetail.getByRole('button', { name: /^Approve$/ }).click();
  await confirm(fo, 'document-approval');
  await fo.close();

  const outsider = await browser.newPage();
  await login(outsider, accounts.member);
  const denied = await outsider.goto(`${base}/member/documents`, { waitUntil: 'networkidle' });
  await shot(outsider, memberDir, 'member-document-library-after-approval', 390);
  if (denied?.status() !== 200) throw new Error(`Member document library returned ${denied?.status()}`);
  await outsider.close();
} finally {
  await browser.close();
  await stop();
}

console.log(JSON.stringify({ captured: captures.length, document: title, scope: 'non-admin document workflow only' }));
