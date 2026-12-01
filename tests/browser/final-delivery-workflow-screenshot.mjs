// Final authorized non-admin member workflow capture (single-use authorized run):
// receipt acknowledgement/fulfillment via the reusable request + document revision
// and rejection through new member-owned documents. Never opens /admin.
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
const REQUEST_ID = 2;
const DELIVERABLE_TITLE = 'UAT CFIM Budget Document';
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
  await page.waitForTimeout(6000);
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

const pdfPath = path.join('/tmp/opencode', `final-member-workflow-${tag}.pdf`);
mkdirSync('/tmp/opencode', { recursive: true, mode: 0o700 });
writeFileSync(pdfPath, '%PDF-1.4\n%final-member-workflow\n1 0 obj\n<< /Type /Catalog >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000104 00000 n \ntrailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n148\n%%EOF');

try {
  // ------------------------------------------------------------------
  // Scenario 1: CFIM member approval + delivery, then CHEAR receipt.
  // ------------------------------------------------------------------
  const decim = await browser.newPage();
  await login(decim, accounts.cfimRequestDecider);
  await decim.goto(`${base}/member/requests/${REQUEST_ID}`, { waitUntil: 'networkidle' });
  await shot(decim, memberDir, 'final-cfim-request-delivery-pending', 1440);
  const approveControl = decim.locator('label', { hasText: DELIVERABLE_TITLE }).locator('input[type="checkbox"]');
  console.error('APPROVE DEBUG checkbox-count', await approveControl.count());
  console.error('APPROVE DEBUG headings', await decim.getByRole('heading', { name: 'Approve and share' }).count());
  await shot(decim, memberDir, 'final-cfim-request-approval-debug', 1440);
  if ((await approveControl.count()) !== 1) {
    throw new Error('Approve document control unavailable; authorized run halted before action.');
  }
  await approveControl.check();
  await decim.getByRole('button', { name: 'Approve and share', exact: true }).click();
  await confirmAndShot(decim, memberDir, 'final-cfim-request-delivery-confirmation', 1440);
  await decim.waitForLoadState('networkidle');
  await shot(decim, memberDir, 'final-cfim-request-approved-delivered', 1440);
  await decim.close();

  const chear = await browser.newPage();
  await login(chear, accounts.chearReceiptActor);
  await chear.goto(`${base}/member/requests/${REQUEST_ID}`, { waitUntil: 'networkidle' });
  const receiptButton = chear.getByRole('button', { name: 'Confirm receipt', exact: true });
  if ((await receiptButton.count()) !== 1) {
    throw new Error('Confirm receipt control unavailable after delivery; authorized run halted before action.');
  }
  await receiptButton.click();
  await confirmAndShot(chear, memberDir, 'final-chear-request-receipt-confirmation', 390);
  await chear.waitForLoadState('networkidle');
  await shot(chear, memberDir, 'final-chear-request-receipt-confirmed', 390);
  await chear.close();

  // ------------------------------------------------------------------
  // Scenario 2: revision lifecycle on a new member-owned document.
  // ------------------------------------------------------------------
  const revTitle = `Final revision workflow ${tag}`;
  const uploader = await browser.newPage();
  await login(uploader, accounts.cfimUploader);
  await uploader.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  const uploadControl = uploader.locator("[data-open-modal='uploadModal']");
  if ((await uploadControl.count()) !== 1) throw new Error('Member upload control missing');
  await uploadControl.click();
  await uploader.locator('#uploadModal.is-open').waitFor();
  await uploader.locator('#up-title').fill(revTitle);
  await uploader.locator('#up-description').fill('Synthetic final revision workflow fixture.');
  await uploader.locator('#up-file').setInputFiles(pdfPath);
  await uploader.locator('#uploadSubmit').click();
  await confirmAndShot(uploader, workflowDir, 'final-revision-upload-confirmation', 1440);
  await uploader.waitForURL(url => url.pathname === '/member/documents');
  await uploader.locator('[data-explorer-item]', { hasText: revTitle }).first().waitFor();
  await uploader.close();

  const ph = await browser.newPage();
  await login(ph, accounts.cfimHead);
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
  await reviewDoc.getByRole('button', { name: /Return for revision/ }).click();
  const feedback = reviewDoc.locator('textarea[name="feedback"]');
  if ((await feedback.count()) !== 1) throw new Error('Return-for-revision feedback control missing');
  await feedback.fill('Synthetic revision feedback: tighten the scope before resubmission.');
  await confirmAndShot(cm, workflowDir, 'final-revision-cm-return-confirmation', 1440);
  await cm.close();

  const uploaderRevision = await browser.newPage();
  await login(uploaderRevision, accounts.cfimUploader);
  await uploaderRevision.goto(`${base}/member/documents?tab=revision_required`, { waitUntil: 'networkidle' });
  const returnedDoc = uploaderRevision.locator('[data-explorer-item]', { hasText: revTitle }).first();
  const returnedModal = await openDocument(uploaderRevision, revTitle);
  const newDraftLink = returnedModal.locator(`a[href*="copy_from"]`);
  if ((await newDraftLink.count()) !== 1) throw new Error('New draft from this control missing');
  await newDraftLink.first().click();
  await uploaderRevision.waitForURL(url => url.pathname === '/member/documents');
  const reviseModal = uploaderRevision.locator("#uploadModal.is-open");
  await reviseModal.waitFor();
  await uploaderRevision.locator('#up-file').setInputFiles(pdfPath);
  await uploaderRevision.locator('#uploadSubmit').click();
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
  await resubmitDoc.getByRole('button', { name: /Resubmit to Committee Member review/ }).click();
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
  await fo.close();

  // ------------------------------------------------------------------
  // Scenario 3: independent rejection lifecycle on a new member document.
  // ------------------------------------------------------------------
  const rejTitle = `Final rejection workflow ${tag}`;
  const rejUploader = await browser.newPage();
  await login(rejUploader, accounts.cfimUploader);
  await rejUploader.goto(`${base}/member/documents?tab=draft`, { waitUntil: 'networkidle' });
  const rejUploadControl = rejUploader.locator("[data-open-modal='uploadModal']");
  if ((await rejUploadControl.count()) !== 1) throw new Error('Member upload control missing');
  await rejUploadControl.click();
  await rejUploader.locator('#uploadModal.is-open').waitFor();
  await rejUploader.locator('#up-title').fill(rejTitle);
  await rejUploader.locator('#up-description').fill('Synthetic final rejection workflow fixture.');
  await rejUploader.locator('#up-file').setInputFiles(pdfPath);
  await rejUploader.locator('#uploadSubmit').click();
  await confirmAndShot(rejUploader, workflowDir, 'final-reject-upload-confirmation', 1440);
  await rejUploader.waitForURL(url => url.pathname === '/member/documents');
  await rejUploader.close();

  const rejPh = await browser.newPage();
  await login(rejPh, accounts.cfimHead);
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
  await rejForwardDoc.getByRole('button', { name: 'Forward for FO approval', exact: true }).click();
  await confirmAndShot(rejCm, workflowDir, 'final-reject-cm-forward-confirmation', 1440);
  await rejCm.close();

  const rejFo = await browser.newPage();
  await login(rejFo, accounts.cfimOfficer);
  await rejFo.goto(`${base}/member/documents?tab=pending_approval`, { waitUntil: 'networkidle' });
  const rejDecisionDoc = await openDocument(rejFo, rejTitle);
  await rejDecisionDoc.getByRole('button', { name: /^Reject/ }).click();
  const rejFeedback = rejDecisionDoc.locator('textarea[name="feedback"]');
  if ((await rejFeedback.count()) !== 1) throw new Error('Reject feedback control missing');
  await rejFeedback.fill('Synthetic rejection: superseded scope.');
  await confirmAndShot(rejFo, workflowDir, 'final-reject-fo-reject-confirmation', 1440);
  await rejFo.close();

  console.log(JSON.stringify({ captured: captures.length, tag, scenarios: ['receipt-acknowledgement', 'document-revision', 'document-rejection'], requestId: REQUEST_ID, deliverable: DELIVERABLE_TITLE, scope: 'non-admin member workflows' }));
} finally {
  await browser.close();
  await stop();
}
