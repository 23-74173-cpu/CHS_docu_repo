// Real Documents filter module + synthetic fetch; no application/network writes.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.route('http://uim.test/fixture', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><title>Offline fixture</title>' }));
  await page.goto('http://uim.test/fixture');
  await page.setContent(`<form data-document-filter action="/member/documents" aria-controls="results"><input name="q" value="sample"></form>
    <section id="results" data-document-results><div data-explorer-items>Previous document</div></section>`);
  await page.evaluate(() => {
    window.fakeStatus = 404;
    window.fetch = async () => ({ ok: window.fakeStatus === 200, status: window.fakeStatus,
      text: async () => window.fakeBody || '<p>Missing results fragment</p>' });
  });
  await page.addScriptTag({ content: readFileSync(new URL('../../public/js/pages/document-filter.js', import.meta.url), 'utf8') });
  for (const [status, text] of [[404, /location is unavailable/], [403, /no longer have access/], [429, /Too many requests/], [503, /Documents are unavailable/], [200, /Documents are unavailable/]]) {
    await page.evaluate(status => {
      window.fakeStatus = status;
      document.querySelector('[data-document-filter]').__uimRequestResults('http://uim.test/member/documents?q=sample', { force: true, history: 'none' });
    }, status);
    await page.waitForFunction(() => document.querySelector('[data-document-results]').getAttribute('aria-busy') === 'false');
    assert.equal(await page.locator('[data-explorer-items]').textContent(), 'Previous document');
    assert.match(await page.locator('[data-document-error]').textContent(), text);
    assert.equal(await page.locator('[data-document-error]').count(), 1);
    assert.equal(await page.locator('body').textContent().then(text => text.includes('This folder is empty')), false);
  }
  await page.evaluate(() => {
    window.fakeStatus = 200;
    window.fakeBody = '<section data-document-results><div data-explorer-items>Confirmed new results</div></section>';
    document.querySelector('[data-document-filter]').__uimRequestResults('http://uim.test/member/documents?q=sample', { force: true, history: 'none' });
  });
  await page.waitForFunction(() => document.querySelector('[data-explorer-items]').textContent === 'Confirmed new results');
  assert.equal(await page.locator('[data-document-error]').count(), 0);
  assert.equal(requests, 0);
  console.log('PASS: 403/404/429/503 and missing fragments retain stale results with one unavailable alert; valid fragments replace them; zero application network');
} finally { await browser.close(); }
