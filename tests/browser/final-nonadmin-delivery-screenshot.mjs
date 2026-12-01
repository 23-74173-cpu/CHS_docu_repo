// Final authorized non-admin receipt/download diagnostic capture. Never opens /admin.
import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/home/joed/chs-uim-qa-screenshots';
const memberDir = path.join(output, '02-member-portal');
const publicDir = path.join(output, '01-public-and-guest');
mkdirSync(memberDir, { recursive: true, mode: 0o700 });
mkdirSync(publicDir, { recursive: true, mode: 0o700 });
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff.');
const accounts = {
  cfim: 'uat.cfim.member@example.test',
  chear: 'uat.chear.member@example.test',
  cads: 'uat.cads.member@example.test',
};
const requestId = process.env.UIM_REQUEST_ID || JSON.parse(readFileSync(process.env.UIM_REQUEST_MANIFEST || path.join(output, 'remaining-request.json'), 'utf8')).requestId;
const chromium = await importPlaywright();
// Supplying the private handoff password makes bootApp create its isolated
// per-run storage and copy the approved seeded document bytes into it.
const { base, stop } = await bootApp({ uatPassword: password });
const browser = await launchBrowser(chromium);
const captures = [];
async function shot(page, directory, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(150);
  const file = path.join(directory, `final-${name}-${width}.png`);
  await page.screenshot({ path: file, fullPage: true, animations: 'disabled' });
  captures.push(file);
}
async function login(page, email) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.locator('#email').fill(email);
  await page.locator('#password').fill(password);
  await page.getByRole('button', { name: /sign in|log in/i }).click();
  await page.waitForURL(url => url.pathname.startsWith('/member/'));
}
async function confirm(page) {
  const modal = page.locator('#uimConfirmModal.is-open').last();
  await modal.waitFor();
  const button = modal.locator('#uimConfirmGo:visible');
  if (await button.count() !== 1) throw new Error('Receipt confirmation primary control is unavailable');
  await button.click();
  await page.waitForLoadState('networkidle');
}
try {
  const chear = await browser.newPage();
  await login(chear, accounts.chear);
  await chear.goto(`${base}/member/requests/${requestId}`, { waitUntil: 'networkidle' });
  const requestWorkspace = chear.locator('.request-workspace-page');
  if (await requestWorkspace.count() !== 1 || !(await requestWorkspace.innerText()).includes(`DR-${requestId}`)) throw new Error(`CHEAR request workspace DR-${requestId} was not found`);
  await shot(chear, memberDir, 'chear-access-request-approved-history', 1440);
  const receipt = chear.getByRole('button', { name: /Confirm receipt/i });
  if (await receipt.count() === 1) {
    await receipt.click();
    await confirm(chear);
    await shot(chear, memberDir, `chear-request-${requestId}-receipt-confirmed`, 390);
  }
  await chear.goto(`${base}/member/documents?tab=shared`, { waitUntil: 'networkidle' });
  await shot(chear, memberDir, 'chear-shared-documents-authorized', 390);
  const doc = chear.locator('[data-explorer-item]', { hasText: 'UAT CFIM Budget Document' }).first();
  if (await doc.count() === 1) {
    const menu = doc.locator('summary[aria-label^="Actions for"], button[aria-label^="Actions for"]');
    if (await menu.count()) await menu.first().click();
    const download = doc.locator('a[href$="/download"]').first();
    if (await download.count() === 1) {
      const response = await chear.request.get(new URL(await download.getAttribute('href'), base).href, { maxRedirects: 0 });
      if (response.status() !== 200) throw new Error(`Authorized download returned ${response.status()}`);
      await shot(chear, memberDir, 'chear-authorized-private-download', 390);
      const cads = await browser.newPage();
      await login(cads, accounts.cads);
      const denied = await cads.goto(new URL(await download.getAttribute('href'), base).href, { waitUntil: 'networkidle' });
      if (![403, 404].includes(denied?.status())) throw new Error(`Unauthorized download returned ${denied?.status()}`);
      await shot(cads, memberDir, 'cads-unauthorized-download-denied', 390);
      await cads.close();
    }
  }
  await chear.close();
  const guest = await browser.newPage();
  await guest.goto(`${base}/guest-receipt/1`, { waitUntil: 'networkidle' });
  await shot(guest, publicDir, 'guest-receipt-final-state', 390);
  await guest.close();
  console.log(JSON.stringify({ captured: captures.length, requestId, scope: 'non-admin receipt/download capture' }));
} finally {
  await browser.close();
  await stop();
}
