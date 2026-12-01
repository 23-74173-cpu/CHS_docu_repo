// Finish the authorized browser-write run: the rejection document is already at
// pending_approval; the Facilitating Officer rejects it and the final state is
// captured. No fixtures are written and no /admin route is opened.
import { mkdirSync, existsSync } from 'node:fs';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';
import { confirmVisible } from './lib/confirm-dialog.mjs';
import { finalDeliveryAccounts } from './lib/final-delivery-fixtures.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/home/joed/chs-uim-qa-screenshots';
const workflowDir = path.join(output, '03-committee-workflows');
mkdirSync(workflowDir, { recursive: true, mode: 0o700 });
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff.');
const legacyTag = 'f95c865a75ce';
const accounts = finalDeliveryAccounts(legacyTag);
const chromium = await importPlaywright();
const { base, stop } = await bootApp({ uatPassword: password });
const browser = await launchBrowser(chromium);
const captures = [];

async function shot(page, directory, name, suffix, width) {
  await page.setViewportSize({ width, height: 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(150);
  const file = path.join(directory, `${name}-${suffix}-${width}.png`);
  if (existsSync(file)) throw new Error(`Refusing to overwrite existing evidence: ${file}`);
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
  if ((await entry.count()) !== 1) throw new Error(`Document entry not found: ${title}`);
  const opener = entry.locator('[data-explorer-open-details]');
  const modalId = await opener.getAttribute('data-open-modal');
  if (!modalId) throw new Error('Document detail opener has no modal identity');
  const summary = entry.locator('summary').first();
  if ((await summary.count()) === 1) await summary.click();
  await opener.click();
  await page.locator(`#${modalId}.is-open`).waitFor();
  return page.locator(`#${modalId}`);
}

try {
  const fo = await browser.newPage();
  await login(fo, accounts.cfimOfficer);
  await fo.goto(`${base}/member/documents?tab=pending_approval`, { waitUntil: 'networkidle' });
  const pendingEntry = fo.locator('[data-explorer-item]', { hasText: 'Final rejection workflow' }).first();
  if ((await pendingEntry.count()) !== 1) throw new Error('Pending rejection document not found');
  const pendingText = await pendingEntry.innerText();
  const matched = pendingText.match(/Final rejection workflow ([0-9a-f]{12})/);
  if (!matched) throw new Error('Pending rejection document tag not readable');
  const rejectionTag = matched[1];

  const decisionDoc = await openDocument(fo, 'Final rejection workflow');
  const reason = decisionDoc.locator('textarea[id^="rej-"]');
  if ((await reason.count()) !== 1) throw new Error('Reject reason control missing or ambiguous');
  await reason.fill('Synthetic rejection: superseded scope.');
  const rejectButton = decisionDoc.locator('form[data-confirm-title="Reject document?"] button[type="submit"]');
  if ((await rejectButton.count()) !== 1) throw new Error('Reject control missing');
  await rejectButton.click();
  await confirmAndShot(fo, workflowDir, 'final-reject-fo-reject-confirmation', rejectionTag, 1440);

  await fo.goto(`${base}/member/documents?tab=rejected`, { waitUntil: 'networkidle' });
  await openDocument(fo, 'Final rejection workflow');
  await shot(fo, workflowDir, 'final-reject-fo-rejected', rejectionTag, 1440);
  await fo.close();

  console.log(JSON.stringify({ captured: captures.length, rejectionTag, files: captures }));
} finally {
  await browser.close();
  await stop();
}
