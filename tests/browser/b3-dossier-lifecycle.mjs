// Page-owned Committee Request attachment preview lifecycle with controlled reads and real blob URLs.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  await page.route('**/*', route => route.abort());
  await page.setContent(`<main class="cr-workspace"><section data-request-viewer><div role="tablist"><button id="A" role="tab" data-request-file-tab data-file-url="/file-a" data-file-mime="image/png" data-file-name="A">A</button><button id="B" role="tab" data-request-file-tab data-file-url="/file-b" data-file-mime="image/png" data-file-name="B">B</button></div><p data-file-caption></p><div data-file-scroll><div role="tabpanel"><p data-file-message></p><div data-file-content></div></div></div></section></main>`);
  await page.evaluate(() => {
    window.pending = []; window.created = []; window.revoked = [];
    const create = URL.createObjectURL.bind(URL); const revoke = URL.revokeObjectURL.bind(URL);
    URL.createObjectURL = blob => { const url = create(blob); window.created.push(url); return url; };
    URL.revokeObjectURL = url => { window.revoked.push(url); revoke(url); };
    window.fetch = (url, options) => new Promise(resolve => window.pending.push({ url, signal: options.signal, resolve }));
  });
  await page.addScriptTag({ content: source('public/js/pages/committee-request-details.js') });
  const reply = index => page.evaluate(index => window.pending[index].resolve({ ok: true, headers: { get: () => 'image/png' }, blob: async () => new Blob([Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='), c => c.charCodeAt(0))], { type: 'image/png' }) }), index);

  await page.click('#A');
  await page.evaluate(() => window.dispatchEvent(new Event('pagehide')));
  assert.equal(await page.evaluate(() => window.pending[0].signal.aborted), true);
  await reply(0);
  assert.equal(await page.evaluate(() => window.created.length), 0, 'page exit aborts before blob allocation');

  await page.click('#A'); await reply(1);
  await page.waitForFunction(() => !!document.querySelector('[data-file-content] img'));
  assert.equal(await page.evaluate(() => window.created.length), 1);
  await page.click('#B');
  assert.deepEqual(await page.evaluate(() => window.revoked), await page.evaluate(() => window.created), 'switching revokes the previous preview exactly once');
  await page.evaluate(() => document.querySelector('[data-request-viewer]').remove());
  await page.waitForFunction(() => window.pending[2].signal.aborted, null, { timeout: 1000 });
  await reply(2);
  await page.evaluate(() => document.dispatchEvent(new CustomEvent('uim:results-updated')));
  assert.equal(await page.evaluate(() => window.created.length), 1, 'detached viewer never allocates a late blob');
  assert.deepEqual(await page.evaluate(() => window.revoked), await page.evaluate(() => window.created));
  console.log('PASS: workspace attachment reads abort on page exit/detach, stale blobs revoke once; zero app requests.');
} finally {
  await browser.close();
}
