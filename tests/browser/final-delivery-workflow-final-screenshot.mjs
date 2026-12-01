// Final continuation of the authorized browser-write run: capture the approved
// revision state (doc 16 was fully approved by the Facilitating Officer) and run
// the independent rejection lifecycle. Never opens /admin.
import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';
import { confirmVisible } from './lib/confirm-dialog.mjs';
import { finalDeliveryAccounts, finalDeliveryAuthorities, finalDeliverySeeds, makeFinalDeliveryTag } from './lib/final-delivery-fixtures.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/home/joed/chs-uim-qa-screenshots';
const memberDir = path.join(output, '02-member-portal');
const workflowDir = path.join(output, '03-committee-workflows');
mkdirSync(memberDir, { recursive: true, mode: 0o700 });
mkdirSync(workflowDir, { recursive: true, mode: 0o700 });
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff.');
const tag = makeFinalDeliveryTag();
const accounts = finalDeliveryAccounts(tag);
const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  uatPassword: password,
  seeds: finalDeliverySeeds(accounts, password),
  workflowAuthorities: finalDeliveryAuthorities(accounts),
});
const browser = await launchBrowser(chromium);
const captures = [];

async function shot(page, directory, name, suffix, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(150);
  const file = path.join(directory, `${name}-${suffix}-${width}.png`);
  await page.screenshot({ path: file, fullPage: true, animations: 'disabled' });
  captures.push(file);
}

async function login(page, account) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.locator('#email').fill(account.email);
  await page.locator('#password').fill(password);
  await page.getByRole('button', { name: /sign in|log in/i }).click();
  await page.waitForURL(url => url.pathname.startsWith('/member/'), { timeout: 60000 });
}

async function confirmAndShot(page, directory, name, suffix, width) {
  const modal = page.locator('#uimConfirmModal.is-open').last();
  await modal.waitFor({ state: 'visible' });
  await shot(page, directory, name, suffix, width);
  await confirmVisible(page, name);
  await page.waitForTimeout(1500);
}

async function openDocument(page, title) {
  const entry = page.locator('[data-explorer-item]', { hasText: title }).first();
  if (await entry.count() !== 1) throw new Error(`Document entry not found: ${title}`);
  const opener = entry.locator('[data-explorer-open-details]');
  const modalId = await opener.getAttribute('data-open-modal');
  if (!modalId) throw new Error('Document detail opener has no modal identity');
  await entry.locator('summary').click();
  await opener.click();
  await page.locator(`#${modalId}.is-open`).waitFor();
  return page.locator(`#${modalId}`);
}

const pdfPath = path.join('/tmp/opencode', `final-member-workflow-${tag}.pdf`);
mkdirSync('/tmp/opencode', { recursive: true, mode: 0o700 });
writeFileSync(pdfPath, '%PDF-1.4\n%final-member-workflow\n1 0 obj\n<< /Type /Catalog >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000104 00000 n \ntrailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n148\n%%EOF');

try {
  // ------------------------------------------------------------------
  // Part 1: capture the approved revision state from the completed run.
  // ------------------------------------------------------------------
  const foApproved = await browser.newPage();
  await login(foApproved, accounts.cfimOfficer);
  await foApproved.goto(`${base}/member/documents?tab=approved`, { waitUntil: 'networkidle' });
  const approvedEntry = foApproved.locator('[data-explorer-item]', { hasText: 'Final revision workflow' }).first();
  if (await approvedEntry.count() !== 1) throw new Error('Approved revision document not found');
  const approvedText = await approvedEntry.innerText();
  const matched = approvedText.match(/Final revision workflow ([0-9a-f]{12})/);
  const revisionTag = matched ? matched[1] : tag;
  await openDocument(foApproved, 'Final revision workflow');
  await shot(foApproved, workflowDir, 'final-revision-fo-approved', revisionTag, 1440);
  await foApproved.close();

  // ------------------------------------------------------------------
  // Part 2: independent rejection lifecycle on a new member document.
  // ------------------------------------------------------------------
  const rejTitle = `Final rejection workflow ${tag}`;
  const rejUploader = await browser.newPage();
  await login(rejUploader, accounts.cfimUploader);
  await rejUploader.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  const uploadControl = rejUploader.locator("[data-open-modal='uploadModal']");
  if ((await uploadControl.count()) !== 1) throw new Error('Member upload control missing');
  if (await uploadControl.isVisible() === false) {
    await rejUploader.locator('.explorer-actions-menu').locator(':scope > summary').click();
  }
  await uploadControl.click();
  await rejUploader.locator('#uploadModal.is-open').waitFor();
  await rejUploader.locator('#up-title').fill(rejTitle);
  await rejUploader.locator('#up-description').fill('Synthetic final rejection workflow fixture.');
  await rejUploader.locator('#up-file').setInputFiles(pdfPath);
  await rejUploader.locator('#uploadSubmit').click();
  await confirmAndShot(rejUploader, workflowDir, 'final-reject-upload-confirmation', tag, 1440);
  await rejUploader.waitForURL(url => url.pathname === '/member/documents');
  await rejUploader.close();

  const rejPh = await browser.newPage();
  await login(rejPh, accounts.cfimHead);
  await rejPh.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  const rejSubmitDoc = await openDocument(rejPh, rejTitle);
  const rejReviewerSelect = rejSubmitDoc.locator('select[name="assigned_reviewer_id"]');
  if ((await rejReviewerSelect.count()) !== 1) throw new Error('Rejection submit reviewer control missing');
  const rejOption = rejReviewerSelect.locator('option', { hasText: accounts.cfimReviewer.name });
  const rejValue = await rejOption.getAttribute('value');
  if (!rejValue) throw new Error('Rejection submit reviewer option has no value');
  await rejReviewerSelect.selectOption(rejValue);
  await rejSubmitDoc.getByRole('button', { name: /submit to committee member review/i }).click();
  await confirmAndShot(rejPh, workflowDir, 'final-reject-ph-submit-confirmation', tag, 1440);
  await rejPh.close();

  const rejCm = await browser.newPage();
  await login(rejCm, accounts.cfimReviewer);
  await rejCm.goto(`${base}/member/documents?tab=queue`, { waitUntil: 'networkidle' });
  const rejForwardDoc = await openDocument(rejCm, rejTitle);
  await rejForwardDoc.getByRole('button', { name: /Forward for FO approval/ }).click();
  await confirmAndShot(rejCm, workflowDir, 'final-reject-cm-forward-confirmation', tag, 1440);
  await rejCm.close();

  const rejFo = await browser.newPage();
  await login(rejFo, accounts.cfimOfficer);
  await rejFo.goto(`${base}/member/documents?tab=pending_approval`, { waitUntil: 'networkidle' });
  const rejDecisionDoc = await openDocument(rejFo, rejTitle);
  const rejFeedback = rejDecisionDoc.locator('textarea[name="feedback"]');
  if ((await rejFeedback.count()) !== 1) throw new Error('Reject feedback control missing');
  await rejFeedback.fill('Synthetic rejection: superseded scope.');
  await rejDecisionDoc.getByRole('button', { name: /Reject/ }).click();
  await confirmAndShot(rejFo, workflowDir, 'final-reject-fo-reject-confirmation', tag, 1440);
  await rejFo.goto(`${base}/member/documents?tab=rejected`, { waitUntil: 'networkidle' });
  await openDocument(rejFo, rejTitle);
  await shot(rejFo, workflowDir, 'final-reject-fo-rejected', tag, 1440);
  await rejFo.close();

  console.log(JSON.stringify({ captured: captures.length, rejectionTag: tag, revisionTag, scenarios: ['revision-approved-capture', 'document-rejection'] }));
} finally {
  await browser.close();
  await stop();
}
