// The real uim-confirm.js dirty-close guard on a static sheet dialog: typed edits ask before
// closing; a page module's own reset (uim:clean) does not leave a stale prompt. Offline.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { importPlaywright, launchBrowser } from './lib/app-server.mjs';

const read = (file) => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const shell = `<div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`;
const fixture = `<button id="opener" data-open-modal="info">Info</button>
<div id="info" class="uim-modal" hidden><div class="uim-modal-panel"><button id="close" data-close-modal>Close</button>
<form id="del" method="post" action="/folders/1"><input type="password" name="actor_password" data-actor-password><button type="submit">Delete</button></form></div></div>${shell}`;

let browser;
test.before(async () => { browser = await launchBrowser(await importPlaywright()); });
test.after(async () => { await browser?.close(); });

async function openDialog() {
  const page = await browser.newPage();
  await page.route('**/*', (route) => route.abort());
  await page.setContent(fixture);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.click('#opener');
  await page.locator('#info.is-open').waitFor();
  return page;
}
const clean = (page) => page.evaluate(() => {
  const input = document.querySelector('[data-actor-password]');
  input.value = '';
  document.querySelector('#del').dispatchEvent(new Event('uim:clean', { bubbles: true }));
});

test('closing after typing asks before discarding, and Keep editing keeps the dialog', async () => {
  const page = await openDialog();
  assert.equal(await page.locator('#info').getAttribute('data-mobile-sheet'), '', 'the dialog is a tracked sheet');
  await page.fill('[data-actor-password]', 'synthetic proof');
  await page.click('#close');
  assert.equal(await page.locator('#uimConfirmTitle').textContent(), 'Close without saving?');
  await page.click('#uimConfirmCancel');
  assert.equal(await page.locator('#info').evaluate((root) => root.classList.contains('is-open')), true);
  await page.close();
});

test('a module reset of the only edited form closes without a stale prompt', async () => {
  const page = await openDialog();
  await page.fill('[data-actor-password]', 'synthetic proof');
  await clean(page);
  await page.click('#close');
  await page.locator('#info').waitFor({ state: 'hidden' });
  assert.equal(await page.locator('#uimConfirmModal.is-open').count(), 0);
  await page.close();
});

test('typing again after a reset is tracked as a new unsaved edit', async () => {
  const page = await openDialog();
  await page.fill('[data-actor-password]', 'synthetic proof');
  await clean(page);
  await page.fill('[data-actor-password]', 'typed again');
  await page.click('#close');
  assert.equal(await page.locator('#uimConfirmTitle').textContent(), 'Close without saving?');
  await page.close();
});
