// QA-8.10-11 regression: a dialog opened from a quick-actions dial item returns keyboard focus
// to that item on Escape. Real uim-confirm.js and quick-actions.js on static markup; offline.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { importPlaywright, launchBrowser } from './lib/app-server.mjs';

const read = (file) => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const shell = `<div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`;
// Same structure as components/quick-actions.blade.php and member/committee-requests.blade.php.
const fixture = `<style>.qa-root[hidden]{display:none}</style><main><h1>Committee requests</h1>
<div id="picker" class="uim-modal" hidden><div class="uim-modal-panel"><button data-close-modal>Close</button><a href="#cfim">CFIM</a></div></div></main>
<aside class="qa-root" aria-label="Quick actions" data-qa-root hidden><div class="qa-dial" id="qa-dial" data-qa-dial></div>
<button type="button" class="qa-main" data-qa-main aria-label="Quick actions" aria-expanded="false" aria-controls="qa-dial">+</button></aside>
<div data-qa-source hidden><button type="button" class="qa-item" data-open-modal="picker" aria-haspopup="dialog"><span>Start a request</span></button></div>${shell}`;

let browser;
test.before(async () => { browser = await launchBrowser(await importPlaywright()); });
test.after(async () => { await browser?.close(); });

async function open(page) {
  await page.route('**/*', (route) => route.abort());
  await page.setContent(fixture);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.addScriptTag({ content: read('public/js/pages/quick-actions.js') });
  const trigger = page.getByRole('button', { name: 'Start a request', exact: true });
  await trigger.waitFor({ state: 'attached' });
  return trigger;
}

test('Escape returns focus to the dial item that opened the dialog', async () => {
  const page = await browser.newPage({ viewport: { width: 320, height: 800 } });
  const trigger = await open(page);
  await trigger.focus();
  await page.keyboard.press('Enter');
  await page.locator('#picker.is-open').waitFor();
  assert.equal(await page.locator('[data-qa-root]').evaluate((root) => root.hidden), true, 'the dial hides while the dialog is open');
  await page.keyboard.press('Escape');
  await page.waitForFunction(() => document.activeElement?.matches('.qa-item[data-open-modal="picker"]'), null, { timeout: 3000 });
  assert.equal(await page.locator('#picker.is-open').count(), 0);
  await page.close();
});

