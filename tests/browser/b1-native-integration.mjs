// Real shared scripts in an offline synthetic document; no HTTP writes.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<form id="f" data-confirm><input required name="title" value="ok"><button type="submit" id="inner">Save</button><button type="submit" id="disabled" disabled>Disabled</button></form><form id="unrelated"></form>
    <button id="external" form="f" type="submit" name="choice" value="external">External</button>
    <div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`);
  await page.addScriptTag({ content: source('public/js/uim-confirm.js') });
  await page.addScriptTag({ type: 'module', content: source('public/js/ui.js') });
  await page.waitForFunction(() => !!window.UIMPage);
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.evaluate(() => {
    window.submissions = [];
    document.querySelector('#f').addEventListener('submit', e => {
      window.submissions.push(Object.fromEntries(new FormData(e.target, e.submitter)));
      (window.attempts ??= []).push(e.target._uimSubmitAttempt);
      e.preventDefault(); // Unknown owner: not evidence of cancellation.
    });
  });
  await page.click('#external');
  await page.click('#uimConfirmCancel');
  await page.waitForTimeout(230);
  assert.equal(await page.evaluate(() => window.submissions.length), 0, 'cancel does not dispatch');
  await page.click('#external');
  await page.evaluate(() => { document.querySelector('input[name=title]').value = ''; });
  await page.click('#uimConfirmGo');
  await page.waitForTimeout(230);
  assert.equal(await page.evaluate(() => window.submissions.length), 0, 'invalid confirmed attempt does not dispatch');
  await page.fill('input[name=title]', 'ok');
  await page.click('#external');
  await page.click('#uimConfirmGo');
  await page.evaluate(() => document.querySelector('#f').dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: window.attempts[0] } })));
  await page.waitForTimeout(230);
  assert.equal(await page.locator('#uimConfirmModal').isHidden(), true, 'owner settlement closes pending confirmation');
  assert.equal(await page.getAttribute('#f', 'data-ui-busy'), null);
  assert.equal(await page.locator('#inner').isEnabled(), true);
  assert.equal(await page.locator('#disabled').isDisabled(), true);
  await page.click('#external');
  await page.click('#uimConfirmGo');
  await page.evaluate(() => document.querySelector('#unrelated').dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: window.attempts[1] } })));
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true, 'other form cannot settle this attempt');
  await page.evaluate(() => document.querySelector('#f').dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: window.attempts[0] } })));
  await page.waitForTimeout(450);
  assert.equal((await page.evaluate(() => window.submissions))[0].choice, 'external');
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true, 'unresolved native attempt cannot close on a timer');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true);
  await page.evaluate(() => document.querySelector('#f').requestSubmit(document.querySelector('#external')));
  assert.equal(await page.evaluate(() => window.submissions.length), 2);
  await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));
  assert.match(await page.locator('#uimConfirmMessage').textContent(), /unknown/i);
  assert.equal(await page.evaluate(() => window.submissions.length), 2);
  await page.evaluate(() => document.querySelector('#f').dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: window.attempts[1] } })));
  assert.equal(await page.getAttribute('#f', 'data-ui-busy'), null, 'matching owner can settle after BFCache');
  assert.equal(await page.evaluate(() => !!document.querySelector('#f')._uimNativePending), false);
  assert.equal(requests, 0);
  console.log('PASS: confirmed form guards unknown owner and BFCache without replay; zero network');
} finally { await browser.close(); }
