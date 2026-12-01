// Continuation of the authorized final-delivery browser-write run: document
// revision lifecycle (upload -> submit -> return for revision -> revise ->
// resubmit -> forward -> FO decision) and the independent rejection lifecycle
// (upload -> submit -> forward -> FO rejection). Phase A (approval/acknowledgement)
// of the reusable request was completed by final-delivery-workflow-screenshot.mjs.
import { randomBytes } from 'node:crypto';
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

async function shot(page, directory, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(150);
  const file = path.join(directory, `${name}-${tag}-${width}.png`);
  await page.screenshot({ path: file, fullPage: true, animations: 'disabled' });
  captures.push(file);
}

async function login(page, account) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.locator('#email').fill(account.email);
  await page.locator('#password').fill(password);
  const button = page.getByRole('button', { name: /sign in|log in/i });
  console.error(`LOGIN DEBUG ${account.email} buttons=${await button.count()}`);
  page.on('request', (request) => { if (request.method() === 'POST') console.error('LOGIN DEBUG POST', request.url()); });
  await button.click();
  await page.waitForTimeout(4000);
  console.error(`LOGIN DEBUG after click url=${page.url()}`);
  const errors = [];
  page.on('pageerror', (error) => errors.push(String(error)));
  page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });
  console.error(`LOGIN DEBUG errors=${JSON.stringify(errors)}`);
  await page.waitForURL(url => url.pathname.startsWith('/member/'), { timeout: 60000 });
}

async function confirmAndShot(page, directory, name, width) {
  const modal = page.locator('#uimConfirmModal.is-open').last();
  await modal.waitFor({ state: 'visible' });
  await shot(page, directory, name, width);
  return confirmVisible(page, name);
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

async function openUploadModal(page, directory, name, width, title, description, submitName = 'final-doc-upload') {
  const uploadControl = page.locator("[data-open-modal='uploadModal']");
  if ((await uploadControl.count()) !== 1) throw new Error('Member upload control missing');
  if (await uploadControl.isVisible() === false) {
    const menu = page.locator('.explorer-actions-menu');
    await menu.locator(':scope > summary').click();
  }
  await uploadControl.click();
  await page.locator('#uploadModal.is-open').waitFor();
  await page.locator('#up-title').fill(title);
  await page.locator('#up-description').fill(description);
  await page.locator('#up-file').setInputFiles(pdfPath);
  await page.locator('#uploadSubmit').click();
  await confirmAndShot(page, directory, name, width);
  await page.waitForURL(url => url.pathname === '/member/documents');
}

const pdfPath = path.join('/tmp/opencode', `final-member-workflow-${tag}.pdf`);
mkdirSync('/tmp/opencode', { recursive: true, mode: 0o700 });
writeFileSync(pdfPath, '%PDF-1.4\n%final-member-workflow\n1 0 obj\n<< /Type /Catalog >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000104 00000 n \ntrailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n148\n%%EOF');

try {
  // ------------------------------------------------------------------
  // Scenario 2 (authorized continuation): revision lifecycle.
  // ------------------------------------------------------------------
  const revTitle = `Final revision workflow ${tag}`;
  const uploader = await browser.newPage();
  await login(uploader, accounts.cfimUploader);
  await uploader.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  await openUploadModal(uploader, workflowDir, 'final-revision-upload-confirmation', 1440, revTitle, 'Synthetic final revision workflow fixture.');
  await uploader.locator('[data-explorer-item]', { hasText: revTitle }).first().waitFor();
  await uploader.close();

  const ph = await browser.newPage();
  await login(ph, accounts.cfimHead);
  await ph.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  const submitDoc = await openDocument(ph, revTitle);
  const reviewerSelect = submitDoc.locator('select[name="assigned_reviewer_id"]');
  if ((await reviewerSelect.count()) !== 1) throw new Error('Project Head reviewer control missing');
  const reviewerOption = reviewerSelect.locator('option', { hasText: accounts.cfimReviewer.name });
  const reviewerValue = await reviewerOption.getAttribute('value');
  if (!reviewerValue) throw new Error('Document reviewer option has no value');
  await reviewerSelect.selectOption(reviewerValue);
  await submitDoc.getByRole('button', { name: /Submit to Committee Member review/ }).click();
  await confirmAndShot(ph, workflowDir, 'final-revision-ph-submit-confirmation', 1440);
  await ph.close();

  const cm = await browser.newPage();
  await login(cm, accounts.cfimReviewer);
  await cm.goto(`${base}/member/documents?tab=queue`, { waitUntil: 'networkidle' });
  const reviewDoc = await openDocument(cm, revTitle);
  await shot(cm, workflowDir, 'final-revision-cm-review', 390);
  const feedback = reviewDoc.locator('textarea[name="feedback"]');
  if ((await feedback.count()) !== 1) throw new Error('Return-for-revision feedback control missing');
  await feedback.fill('Synthetic revision feedback: tighten the scope before resubmission.');
  await reviewDoc.getByRole('button', { name: /Return for revision/ }).click();
  await confirmAndShot(cm, workflowDir, 'final-revision-cm-return-confirmation', 1440);
  await cm.close();

  const uploaderRevision = await browser.newPage();
  await login(uploaderRevision, accounts.cfimUploader);
  await uploaderRevision.goto(`${base}/member/documents?tab=revision_required`, { waitUntil: 'networkidle' });
  const returnedDoc = await openDocument(uploaderRevision, revTitle);
  const versionsTab = returnedDoc.locator('[data-doc-tab="versions"]');
  if ((await versionsTab.count()) === 1) {
    await versionsTab.first().click();
  } else {
    const versionsSummary = returnedDoc.locator('details[data-doc-section="versions"] summary');
    if ((await versionsSummary.count()) === 0) throw new Error('Versions section missing');
    await versionsSummary.first().click();
  }
  const reviseFile = returnedDoc.locator('input[type="file"][name="file"]');
  if ((await reviseFile.count()) !== 1) throw new Error('Revision replacement file control missing');
  await reviseFile.setInputFiles(pdfPath);
  const reviseButton = returnedDoc.locator('button[type="submit"]', { hasText: 'Upload revision' });
  if ((await reviseButton.count()) !== 1) throw new Error('Upload revision control missing');
  await reviseButton.click();
  await confirmAndShot(uploaderRevision, workflowDir, 'final-revision-uploader-revise-confirmation', 1440);
  await uploaderRevision.waitForURL(url => url.pathname === '/member/documents');
  await uploaderRevision.close();

  const phResubmit = await browser.newPage();
  await login(phResubmit, accounts.cfimHead);
  await phResubmit.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  const resubmitDoc = await openDocument(phResubmit, revTitle);
  const resubmitReviewer = resubmitDoc.locator('select[name="assigned_reviewer_id"]');
  if ((await resubmitReviewer.count()) !== 1) throw new Error('Resubmit reviewer control missing');
  const resubmitOption = resubmitReviewer.locator('option', { hasText: accounts.cfimReviewer.name });
  const resubmitValue = await resubmitOption.getAttribute('value');
  if (!resubmitValue) throw new Error('Resubmit reviewer option has no value');
  await resubmitReviewer.selectOption(resubmitValue);
  await resubmitDoc.getByRole('button', { name: /submit to committee member review/i }).click();
  await confirmAndShot(phResubmit, workflowDir, 'final-revision-ph-resubmit-confirmation', 1440);
  await phResubmit.close();

  const cmForward = await browser.newPage();
  await login(cmForward, accounts.cfimReviewer);
  await cmForward.goto(`${base}/member/documents?tab=queue`, { waitUntil: 'networkidle' });
  const forwardDoc = await openDocument(cmForward, revTitle);
  await forwardDoc.getByRole('button', { name: /Forward for FO approval/ }).click();
  await confirmAndShot(cmForward, workflowDir, 'final-revision-cm-forward-confirmation', 1440);
  await cmForward.close();

  const fo = await browser.newPage();
  await login(fo, accounts.cfimOfficer);
  await fo.goto(`${base}/member/documents?tab=pending_approval`, { waitUntil: 'networkidle' });
  const decisionDoc = await openDocument(fo, revTitle);
  await decisionDoc.getByRole('button', { name: /^Approve$/ }).click();
  await confirmAndShot(fo, workflowDir, 'final-revision-fo-approve-confirmation', 1440);
  await fo.goto(`${base}/member/documents?tab=approved`, { waitUntil: 'networkidle' });
  const foApprovedDoc = await openDocument(fo, revTitle);
  await shot(fo, workflowDir, 'final-revision-fo-approved', 1440);
  await fo.close();

  // ------------------------------------------------------------------
  // Scenario 3 (authorized continuation): independent rejection lifecycle.
  // ------------------------------------------------------------------
  const rejTitle = `Final rejection workflow ${tag}`;
  const rejUploader = await browser.newPage();
  await login(rejUploader, accounts.cfimUploader);
  await rejUploader.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  await openUploadModal(rejUploader, workflowDir, 'final-reject-upload-confirmation', 1440, rejTitle, 'Synthetic final rejection workflow fixture.');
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
  await rejSubmitDoc.getByRole('button', { name: /Submit to Committee Member review/ }).click();
  await confirmAndShot(rejPh, workflowDir, 'final-reject-ph-submit-confirmation', 1440);
  await rejPh.close();

  const rejCm = await browser.newPage();
  await login(rejCm, accounts.cfimReviewer);
  await rejCm.goto(`${base}/member/documents?tab=queue`, { waitUntil: 'networkidle' });
  const rejForwardDoc = await openDocument(rejCm, rejTitle);
  await rejForwardDoc.getByRole('button', { name: /Forward for FO approval/ }).click();
  await confirmAndShot(rejCm, workflowDir, 'final-reject-cm-forward-confirmation', 1440);
  await rejCm.close();

  const rejFo = await browser.newPage();
  await login(rejFo, accounts.cfimOfficer);
  await rejFo.goto(`${base}/member/documents?tab=pending_approval`, { waitUntil: 'networkidle' });
  const rejDecisionDoc = await openDocument(rejFo, rejTitle);
  const rejFeedback = rejDecisionDoc.locator('textarea[name="feedback"]');
  if ((await rejFeedback.count()) !== 1) throw new Error('Reject feedback control missing');
  await rejFeedback.fill('Synthetic rejection: superseded scope.');
  await rejDecisionDoc.getByRole('button', { name: /Reject/ }).click();
  await confirmAndShot(rejFo, workflowDir, 'final-reject-fo-reject-confirmation', 1440);
  await rejFo.goto(`${base}/member/documents?tab=rejected`, { waitUntil: 'networkidle' });
  const rejRejectedDoc = await openDocument(rejFo, rejTitle);
  await shot(rejFo, workflowDir, 'final-reject-fo-rejected', 1440);
  await rejFo.close();

  console.log(JSON.stringify({ captured: captures.length, tag, scenarios: ['document-revision', 'document-rejection'], phase: 'authorization-continuation' }));
} finally {
  await browser.close();
  await stop();
}
