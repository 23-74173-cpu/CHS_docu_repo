// Authorized non-admin access-request/download/guest surface capture.
import { mkdirSync, writeFileSync } from 'node:fs';
import { randomBytes } from 'node:crypto';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';
import { confirmVisible } from './lib/confirm-dialog.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/home/joed/chs-uim-qa-screenshots';
const memberDir = path.join(output, '02-member-portal');
const publicDir = path.join(output, '01-public-and-guest');
mkdirSync(memberDir, { recursive: true, mode: 0o700 });
mkdirSync(publicDir, { recursive: true, mode: 0o700 });
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff.');
const accounts = {
  cfim: { email: 'uat.cfim.member@example.test', committee: 'cfim' },
  chear: { email: 'uat.chear.member@example.test', committee: 'chear' },
};
const tag = randomBytes(6).toString('hex');
const requestSubject = `Remaining access request screenshot ${tag}`;
const chromium = await importPlaywright();
const { base, stop } = await bootApp();
const browser = await launchBrowser(chromium);
const captures = [];
async function shot(page, directory, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(150);
  const file = path.join(directory, `remaining-${name}-${width}.png`);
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
async function confirm(page) {
  try {
    await confirmVisible(page, 'document-request confirmation');
  } catch (error) {
    await shot(page, memberDir, 'access-request-confirmation-diagnostic', 390);
    throw error;
  }
  await page.waitForLoadState('networkidle');
}
try {
  const requester = await browser.newPage();
  await login(requester, accounts.chear);
  await requester.goto(`${base}/member/requests`, { waitUntil: 'networkidle' });
  await shot(requester, memberDir, 'chear-requests-before-access-request', 390);
  await requester.locator('[data-open-modal="newRequestModal"]').click();
  await requester.locator('#newRequestModal.is-open').waitFor();
  await requester.locator('#nr-to').selectOption('cfim');
  await requester.locator('#nr-subject').fill(requestSubject);
  await requester.locator('#nr-purpose').fill('Synthetic request for non-admin access workflow evidence.');
  await requester.getByRole('button', { name: 'Send request', exact: true }).click();
  await confirm(requester);
  await requester.goto(`${base}/member/requests?tab=outgoing`, { waitUntil: 'networkidle' });
  await shot(requester, memberDir, 'chear-outgoing-access-request', 1440);
  const requestLink = requester.locator('[data-request-card]').filter({ hasText: requestSubject }).getByRole('link', { name: /^View details for / });
  if (await requestLink.count() !== 1) throw new Error('Unique access request detail link was not rendered');
  const requestHref = await requestLink.getAttribute('href');
  if (!requestHref) throw new Error('Access request detail link missing');
  const requestId = new URL(requestHref, base).pathname.split('/').pop();
  writeFileSync(path.join(output, `remaining-request-${tag}.json`), JSON.stringify({ requestId, subject: requestSubject, from: 'chear', to: 'cfim', kind: 'document_access' }), { mode: 0o600 });
  await requester.close();

  const target = await browser.newPage();
  await login(target, accounts.cfim);
  await target.goto(`${base}/member/requests?tab=incoming`, { waitUntil: 'networkidle' });
  await shot(target, memberDir, 'cfim-incoming-access-request', 1440);
  await target.goto(`${base}${new URL(requestHref, base).pathname}`, { waitUntil: 'networkidle' });
  await shot(target, memberDir, 'cfim-access-request-decision', 390);
  const approve = target.locator('form input[name="decision"][value="approve"]');
  if (await approve.count() === 1) {
    const form = approve.locator('xpath=ancestor::form[1]');
    const documents = form.locator('input[name="document_ids[]"]');
    if (await documents.count() < 1) throw new Error('No eligible approved documents were offered for the access request.');
    await documents.first().check();
    await shot(target, memberDir, 'cfim-access-request-approved-document-selected', 390);
    await form.locator('button[type="submit"]').click();
    await confirm(target);
    await shot(target, memberDir, 'cfim-access-request-approved-history', 1440);
  }
  await target.close();

  const denied = await browser.newPage();
  await login(denied, accounts.chear);
  await denied.goto(`${base}/member/documents?tab=shared`, { waitUntil: 'networkidle' });
  await shot(denied, memberDir, 'chear-shared-documents-after-request', 390);
  await denied.close();

  const guest = await browser.newPage();
  await guest.goto(`${base}/guest-receipt/1`, { waitUntil: 'networkidle' });
  await shot(guest, publicDir, 'guest-receipt-tracking-state', 390);
  await guest.close();
} finally {
  await browser.close();
  await stop();
}
console.log(JSON.stringify({ captured: captures.length, scope: 'non-admin access request and guest surfaces' }));
