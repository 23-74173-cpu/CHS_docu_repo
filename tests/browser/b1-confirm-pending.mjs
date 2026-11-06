// Offline synthetic DOM; tests the existing shared modal runtime without a server.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const script = readFileSync(new URL('../../public/js/uim-confirm.js', import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<button id="opener">Open</button>
    <form id="form" data-confirm><input id="required" name="title" required value="ready"><button id="submit" type="submit">Submit</button></form>
    <div id="uimConfirmModal" class="uim-modal" hidden data-context="">
      <div class="uim-modal-backdrop" data-close-modal></div>
      <div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span>
        <h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p>
        <span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button>
        <button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button>
      </div></div>`);
  await page.addScriptTag({ content: script });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.evaluate(() => {
    window.calls = 0;
    window.UIMConfirm.open(document.querySelector('#opener'), { title: 'Save?', action: 'Save' }, () => {
      window.calls++;
      return new Promise(resolve => { window.finishOperation = resolve; });
    });
  });
  await page.click('#uimConfirmGo');
  await page.waitForTimeout(400);
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true, 'pending operation must not close on a timer');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true, 'Escape must not dismiss a pending operation');
  assert.equal(await page.locator('#uimConfirmGo').isDisabled(), true);
  assert.equal(await page.evaluate(() => window.calls), 1);
  await page.evaluate(() => window.finishOperation());
  await page.waitForTimeout(230);
  assert.equal(await page.locator('#uimConfirmModal').isHidden(), true);
  await page.evaluate(() => {
    window.UIMConfirm.open(document.querySelector('#opener'), { title: 'Save?', action: 'Save' }, () =>
      new Promise((resolve, reject) => { window.rejectOperation = reject; }));
  });
  await page.click('#uimConfirmGo');
  await page.evaluate(() => window.rejectOperation(new Error('synthetic interruption')));
  await page.waitForFunction(() => document.querySelector('#uimConfirmMessage').textContent.includes('result is unknown'));
  assert.equal(await page.locator('#uimConfirmGo').isDisabled(), true, 'unknown outcome must not offer automatic retry');
  assert.equal(await page.locator('#uimConfirmCancel').textContent(), 'Close');
  await page.click('#uimConfirmCancel');
  await page.waitForTimeout(230);
  assert.equal(await page.locator('#uimConfirmModal').isHidden(), true);
  await page.click('#submit');
  await page.evaluate(() => { document.querySelector('#required').value = ''; });
  await page.click('#uimConfirmGo');
  assert.equal(await page.getAttribute('#form', 'data-confirmed'), null,
    'failed native revalidation must not leave a one-shot confirmation bypass');
  assert.equal(await page.locator('#uimConfirmModal').evaluate(el => el.classList.contains('is-open')), false,
    'native validation failure must close on the invalid event, not a timer');
  await page.waitForTimeout(230);
  await page.evaluate(() => window.UIMConfirm.open(document.querySelector('#opener'), { action: 'Switch' }, () => 'local-complete'));
  await page.click('#uimConfirmGo');
  assert.equal(await page.locator('#uimConfirmModal').evaluate(el => el.classList.contains('is-open')), false,
    'explicit synchronous local completion must not wait for a timer');
  assert.equal(requests, 0);
  console.log('PASS: asynchronous confirmation remains pending until completion; zero network');
} finally {
  await browser.close();
}
