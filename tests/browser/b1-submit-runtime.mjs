// Native form semantics in a synthetic page; no application or network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const source = readFileSync(new URL('../../public/js/ui.js', import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<form id="f"><input name="_token" value="synthetic"><input required name="title" value="ok">
    <button id="approve" type="submit" name="decision" value="approve" data-pending-label="Approving…"><span data-submit-label>Approve</span></button>
    <button id="reject" type="submit" name="decision" value="reject">Reject</button></form>
    <button id="external" type="submit" form="f" name="decision" value="external">External</button>`);
  await page.addScriptTag({ type: 'module', content: source });
  await page.waitForFunction(() => !!window.UIMPage);
  await page.evaluate(() => {
    window.results = [];
    document.querySelector('#f').addEventListener('submit', event => {
      if (event.defaultPrevented) return;
      window.results.push(Object.fromEntries(new FormData(event.target, event.submitter)));
      event.preventDefault();
    });
  });
  await page.click('#approve');
  const result = await page.evaluate(() => window.results);
  assert.equal(result.length, 1);
  assert.equal(result[0].decision, 'approve');
  assert.equal(result[0]._token, 'synthetic');
  assert.equal(await page.textContent('#approve [data-submit-label]'), 'Approving…', 'selected action gets an accurate pending label');
  await page.evaluate(() => document.querySelector('#f').requestSubmit(document.querySelector('#external')));
  assert.equal(await page.evaluate(() => window.results.length), 1);
  await page.evaluate(() => {
    const form = document.querySelector('#f');
    form.dispatchEvent(new CustomEvent('uim:submit-safe-to-retry', { bubbles: true, detail: { attempt: form._uimSubmitAttempt } }));
  });
  assert.equal(await page.textContent('#approve [data-submit-label]'), 'Approve', 'owner-declared safe retry restores the original label');
  async function reset() {
    await page.evaluate(() => {
      delete document.querySelector('#f').dataset.uiBusy;
      for (const button of document.querySelectorAll('button[type=submit]')) button.disabled = false;
    });
  }
  await reset();
  await page.click('#external');
  assert.equal((await page.evaluate(() => window.results))[1].decision, 'external');
  await reset();
  await page.fill('input[name=title]', '');
  await page.click('#reject');
  assert.equal(await page.evaluate(() => window.results.length), 2, 'invalid form must not submit');
  assert.equal(await page.getAttribute('#f', 'data-ui-busy'), null);
  await page.fill('input[name=title]', 'ok');
  await page.locator('input[name=title]').press('Enter');
  assert.equal((await page.evaluate(() => window.results))[2].decision, 'approve');
  assert.equal(requests, 0);
  console.log('PASS: internal/external submitter, CSRF field, duplicate, native validation and Enter; zero network');
} finally {
  await browser.close();
}
