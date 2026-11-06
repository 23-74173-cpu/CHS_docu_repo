// Synthetic browser DOM with fake XHR; no real requests or app boot.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<form id="uploadForm" data-confirm method="post" action="/upload">
    <input name="_token" value="synthetic"><div id="dropzone" data-max-kb="100"><input id="up-file" type="file" name="file"><span id="dropzoneText"></span><p id="fileHint"></p><div id="uploadTrack"><div id="uploadFill"></div></div></div><button id="uploadSubmit" type="submit">Upload</button></form>
    <button form="uploadForm" id="other" type="submit">Other</button><button form="uploadForm" id="originally-disabled" type="submit" disabled>Disabled</button>
    <div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`);
  await page.evaluate(() => {
    window.sent = 0;
    window.XMLHttpRequest = class extends EventTarget {
      constructor() { super(); this.upload = new EventTarget(); window.xhr = this; }
      open() { if (window.failSetup) throw new Error('synthetic setup failure'); } setRequestHeader() {} send() { window.sent++; }
    };
  });
  await page.addScriptTag({ content: source('public/js/uim-confirm.js') });
  await page.addScriptTag({ type: 'module', content: source('public/js/ui.js') });
  await page.addScriptTag({ content: source('public/js/pages/upload.js') });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.locator('#up-file').setInputFiles({ name: 'fixture.txt', mimeType: 'text/plain', buffer: Buffer.from('fixture') });
  await page.evaluate(() => { window.failSetup = true; });
  await page.click('#uploadSubmit');
  await page.click('#uimConfirmGo');
  await page.waitForTimeout(230);
  assert.equal(await page.evaluate(() => window.sent), 0, 'setup failure did not dispatch');
  assert.equal(await page.locator('#other').isEnabled(), true, 'safe failure restores external controls');
  assert.equal(await page.locator('#originally-disabled').isDisabled(), true, 'originally disabled stays disabled');
  await page.evaluate(() => { window.failSetup = false; });
  await page.click('#uploadSubmit');
  await page.click('#uimConfirmGo');
  await page.waitForTimeout(600);
  assert.equal(await page.evaluate(() => window.sent), 1);
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true, 'XHR owner has not reported a result');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('#uimConfirmModal').isVisible(), true);
  await page.evaluate(() => { window.xhr.status = 422; window.xhr.responseText = '{"message":"Invalid file"}'; window.xhr.dispatchEvent(new Event('load')); });
  await page.waitForFunction(() => document.querySelector('#uimConfirmMessage').textContent.includes('result is unknown'));
  assert.equal(await page.locator('#uimConfirmGo').isDisabled(), true);
  await page.click('#uimConfirmCancel');
  await page.waitForTimeout(230);
  assert.equal(await page.locator('#uploadSubmit').isDisabled(), true);
  await page.evaluate(() => document.querySelector('#uploadForm').requestSubmit());
  assert.equal(await page.evaluate(() => window.sent), 1, 'unknown outcome must not replay');
  assert.equal(requests, 0);
  console.log('PASS: setup failure recovers; 422 remains unknown and cannot replay; zero network');
} finally { await browser.close(); }
