// Offline Chromium fixture using the actual confirmation and busy-state scripts.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const src = name => readFileSync(new URL(`../../public/js/${name}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', r => { requests++; return r.abort(); });
  await page.setContent(`<form id="f"><input required name="title" value="ok"><button id="other" type="submit">Other</button></form>
  <button id="launch" form="f" type="submit" name="decision" value="yes" data-confirm data-confirm-form="f">Save</button>
  <div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`);
  await page.addScriptTag({ content: src('uim-confirm.js') });
  await page.addScriptTag({ type: 'module', content: src('ui.js') });
  await page.waitForFunction(() => !!window.UIMPage);
  await page.evaluate(() => {
    document.dispatchEvent(new Event('DOMContentLoaded'));
    window.events = [];
    document.querySelector('#f').addEventListener('submit', e => {
      window.events.push({ value: new FormData(e.target, e.submitter).get('decision'), attempt: e.target._uimSubmitAttempt });
      e.preventDefault();
    });
  });
  await page.click('#launch');
  await page.evaluate(() => { document.querySelector('[name=title]').value = ''; });
  await page.click('#uimConfirmGo');
  await page.waitForTimeout(230);
  assert.equal(await page.evaluate(() => window.events.length), 0, 'invalid referenced form does not dispatch');
  await page.fill('[name=title]', 'ok');
  await page.click('#launch');
  await page.click('#uimConfirmGo');
  await page.waitForTimeout(450);
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true, 'referenced form waits for owner');
  assert.equal(await page.evaluate(() => window.events[0].value), 'yes', 'external submitter is serialized');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true);
  await page.evaluate(() => document.querySelector('#f').requestSubmit(document.querySelector('#launch')));
  assert.equal(await page.evaluate(() => window.events.length), 1, 'duplicate blocked');
  await page.evaluate(() => document.querySelector('#f').dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: window.events[0].attempt } })));
  await page.waitForTimeout(230);
  assert.equal(await page.locator('#uimConfirmModal').isHidden(), true);
  assert.equal(await page.locator('#other').isEnabled(), true);
  await page.click('#launch');
  await page.click('#uimConfirmGo');
  await page.evaluate(() => document.querySelector('#f').dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: window.events[0].attempt } })));
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true, 'stale settlement cannot unlock a newer attempt');
  await page.evaluate(() => document.querySelector('#f').requestSubmit(document.querySelector('#launch')));
  assert.equal(await page.evaluate(() => window.events.length), 2);
  assert.equal(requests, 0);
  console.log('PASS: referenced form waits, serializes, blocks duplicates and settles; zero network');
} finally { await browser.close(); }
