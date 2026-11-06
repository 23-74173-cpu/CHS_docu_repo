// Synthetic page: execute the real notification runtimes without network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.clock.install();
  const message = 'Validation detail '.repeat(30);
  await page.setContent(`<div data-notify-root></div><div data-toast class="toast toast-err" role="alert"><ul><li>${message}</li><li>Another error</li></ul><button data-toast-close>Close</button></div>
    <div data-toast data-toast-persistent class="toast toast-warning" role="status"><strong>Saved — cleanup needs attention. Do not repeat this change.</strong><p>Profile photo updated; cleanup pending.</p><button data-toast-close>Close</button></div>
    <div id="uimConfirmModal" class="uim-modal" hidden><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><button id="uimConfirmGo">Confirm</button><button id="uimConfirmCancel">Cancel</button></div>`);
  await page.addScriptTag({ content: source('public/js/uim-confirm.js') });
  await page.addScriptTag({ content: source('public/js/pages/notifications.js') });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.clock.fastForward(12000);
  assert.equal(await page.locator('.toast-err').count(), 1, 'server error summary remains present');
  assert.match(await page.locator('.toast-err').textContent(), /Another error/);
  assert.ok((await page.locator('.toast-err').textContent()).includes(message.trim()));
  assert.equal(await page.locator('.toast-warning').count(), 1, 'committed-pending warning persists');
  assert.equal(await page.locator('.notify-toast').count(), 0, 'no duplicate or generic Saved toast');
  await page.locator('.toast-warning [data-toast-close]').click();
  assert.equal(await page.locator('.toast-warning').count(), 0, 'explicit warning dismissal still works');
  assert.equal(requests, 0);
  console.log('PASS: complete server error summary persists; zero network');
} finally { await browser.close(); }
