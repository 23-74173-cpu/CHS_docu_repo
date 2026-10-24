// INDEPENDENT KEYBOARD / FOCUS AUDIT — the manual keyboard checks the audit
// requires. Verifies: visible focus indicator on Tab, dialog focus movement,
// dialog focus trap, Escape-to-close, and focus restoration to the trigger.
//
// Run alone: node qa-audit/tests/keyboard-audit.mjs

import { randomBytes } from 'node:crypto';
import { bootApp, importPlaywright, launchBrowser } from '../../tests/browser/lib/app-server.mjs';

const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
artisan(['db:seed', '--class=SiteContentSeeder', '--no-interaction']);

let pass = 0;
let fail = 0;
const ok = (msg) => { pass++; console.log(`ok:   ${msg}`); };
const bad = (msg) => { fail++; console.log(`FAIL: ${msg}`); };

const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);
const context = await browser.newContext();
const page = await context.newPage();

const describe = (handle) => handle.evaluate((el) => {
  if (!el) return 'none';
  const tag = el.tagName.toLowerCase();
  const label = el.getAttribute('aria-label') || el.textContent?.trim().slice(0, 30) || '';
  return `${tag}${el.id ? '#' + el.id : ''}${label ? ' "' + label + '"' : ''}`;
});

const activeFocusVisible = () => page.evaluate(() => {
  const el = document.activeElement;
  if (!el) return { desc: 'none', visible: false };
  const cs = getComputedStyle(el);
  const visible =
    (cs.outlineStyle && cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) ||
    (cs.boxShadow && cs.boxShadow !== 'none');
  return { desc: `${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''}`, visible };
});

// --- Login as a member ---------------------------------------------------
await page.goto(`${base}/login`);
await page.fill('#email', 'uat.cads.member@example.test');
await page.fill('#password', password);
await page.locator('button[type=submit]').click();
await page.waitForURL((u) => u.pathname.startsWith('/member/'), { timeout: 20000 });
ok('logged in as CADS member');

// --- 1. Keyboard focus visible on Tab through a portal page --------------
await page.goto(`${base}/member/documents`);
await page.waitForLoadState('domcontentloaded');
await page.evaluate(() => document.body.focus());
const seen = [];
for (let i = 0; i < 12; i++) {
  await page.keyboard.press('Tab');
  const f = await activeFocusVisible();
  if (f.desc !== 'none') seen.push(f);
}
const visibleCount = seen.filter((s) => s.visible).length;
if (seen.length >= 5) ok(`Tab reaches interactive elements (${seen.length} stops sampled)`);
else bad(`Tab reached too few interactive elements (${seen.length})`);
if (visibleCount === seen.length) ok(`every Tab stop shows a visible focus indicator (${visibleCount}/${seen.length})`);
else bad(`focus indicator missing on ${seen.length - visibleCount}/${seen.length} Tab stops`);

// --- 2. Dialog opens, moves focus, traps, Esc closes, restores focus -----
const trigger = page.locator('[data-open-modal="uploadModal"]').first();
if (await trigger.count()) {
  await trigger.focus();
  await trigger.click();
  await page.waitForTimeout(250);

  const dlg = page.locator('#uploadModal');
  const visible = await dlg.isVisible();
  if (visible) ok('dialog opens on trigger click'); else bad('dialog did not open');

  const role = await dlg.getAttribute('role');
  const ariaModal = await dlg.getAttribute('aria-modal');
  if (role === 'dialog') ok('dialog has role="dialog"'); else bad(`dialog role is "${role}"`);
  if (ariaModal === 'true') ok('dialog has aria-modal="true"'); else bad(`dialog aria-modal is "${ariaModal}"`);

  const inside = await page.evaluate(() => {
    const d = document.getElementById('uploadModal');
    return d ? d.contains(document.activeElement) : false;
  });
  if (inside) ok('focus moves into the dialog on open'); else bad('focus did not move into the dialog');

  // Focus trap: Tab many times, focus must stay inside the dialog.
  let escaped = false;
  for (let i = 0; i < 25; i++) {
    await page.keyboard.press('Tab');
    const inDialog = await page.evaluate(() => document.getElementById('uploadModal').contains(document.activeElement));
    if (!inDialog) { escaped = true; break; }
  }
  if (!escaped) ok('focus stays trapped inside the dialog over 25 Tab presses');
  else bad('focus escaped the dialog while tabbing');

  // Escape closes.
  await page.keyboard.press('Escape');
  await page.waitForTimeout(300);
  const hiddenNow = await page.evaluate(() => document.getElementById('uploadModal').hidden);
  if (hiddenNow) ok('Escape closes the dialog'); else bad('Escape did not close the dialog');

  const restored = await page.evaluate(() => document.activeElement?.getAttribute('data-open-modal') === 'uploadModal');
  if (restored) ok('focus is restored to the opening trigger'); else bad('focus was not restored to the trigger');
} else {
  bad('no [data-open-modal] trigger found on /member/documents');
}

console.log(`\nRESULT: ${pass} passed, ${fail} failed`);
await context.close();
await browser.close();
await stop();
process.exit(fail === 0 ? 0 : 1);
