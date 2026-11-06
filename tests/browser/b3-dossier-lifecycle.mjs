// Actual dossier/modal runtimes with controlled read promises and real blob URLs.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  await page.route('**/*', route => route.abort());
  await page.setContent(`<button id="opener" data-open-modal="request">Open</button><div id="request" class="uim-modal" data-request-details-modal hidden><div class="uim-modal-panel cr-modal-body"><button data-close-modal>Close</button><div data-doc-panel="attachments"><div data-request-viewer><div role="tablist"><button id="A" role="tab" data-request-file-tab data-file-url="/A" data-file-mime="image/png" data-file-name="A">A</button><button id="B" role="tab" data-request-file-tab data-file-url="/B" data-file-mime="image/png" data-file-name="B">B</button></div><p data-file-caption></p><a data-file-open>Open file</a><a data-file-download>Download</a><div data-file-scroll><div role="tabpanel"><p data-file-message></p><div data-file-content></div></div></div><button data-file-zoom="out">Out</button><input data-file-zoom-label><button data-file-zoom="in">In</button><button data-file-zoom="reset">Reset</button></div></div></div></div>`);
  await page.evaluate(() => {
    window.pending = []; window.created = []; window.revoked = [];
    const create = URL.createObjectURL.bind(URL); const revoke = URL.revokeObjectURL.bind(URL);
    URL.createObjectURL = blob => { const url = create(blob); window.created.push(url); return url; };
    URL.revokeObjectURL = url => { window.revoked.push(url); revoke(url); };
    window.fetch = (url, options) => new Promise(resolve => window.pending.push({ url, signal: options.signal, resolve }));
  });
  await page.addScriptTag({ content: source('public/js/uim-confirm.js') });
  await page.addScriptTag({ content: source('public/js/pages/committee-request-details.js') });
  const reply = index => page.evaluate(index => window.pending[index].resolve({ ok: true, headers: { get: () => 'image/png' }, blob: async () => new Blob([Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='), c => c.charCodeAt(0))], { type: 'image/png' }) }), index);
  await page.click('#opener');
  await page.click('[data-close-modal]');
  assert.equal(await page.evaluate(() => window.pending[0].signal.aborted), true);
  await reply(0);
  assert.equal(await page.evaluate(() => window.created.length), 0, 'closed read allocates no blob');
  await page.waitForFunction(() => document.querySelector('#request').hidden);
  assert.equal(await page.locator('#opener').evaluate(el => el === document.activeElement), true, 'modal owner returns focus');
  await page.click('#opener'); await reply(1);
  await page.waitForFunction(() => !!document.querySelector('[data-file-content] img'));
  assert.equal(await page.evaluate(() => window.created.length), 1);
  await page.click('#B');
  assert.deepEqual(await page.evaluate(() => window.revoked), await page.evaluate(() => window.created), 'switching revokes the old blob exactly once');
  await page.evaluate(() => document.querySelector('#request').remove());
  await page.waitForFunction(() => window.pending[2].signal.aborted, null, { timeout: 1000 });
  await reply(2);
  await page.evaluate(() => document.dispatchEvent(new CustomEvent('uim:results-updated')));
  assert.equal(await page.evaluate(() => window.created.length), 1, 'detached read never allocates a blob');
  assert.deepEqual(await page.evaluate(() => window.revoked), await page.evaluate(() => window.created));
  assert.equal(await page.locator('#opener').evaluate(el => el === document.activeElement), true);
  console.log('PASS: dossier close/switch/detach abort reads, revoke blobs exactly once and retain modal-owned focus; zero app requests');
} finally { await browser.close(); }
