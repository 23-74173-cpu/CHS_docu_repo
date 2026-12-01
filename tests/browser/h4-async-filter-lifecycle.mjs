import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const source = readFileSync(new URL('../../public/js/pages/async-filter.js', import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.setContent(`<html lang="en"><head><base href="http://test.local/"></head><body><form id="filter" method="GET" action="/requests" aria-controls="results" data-async-filter data-fragment="request-results" data-results="#results"><input type="search" name="q"><button type="submit">Search</button></form><section id="results" aria-busy="false"><p class="list-count" tabindex="-1">1 result</p></section></body></html>`);
  await page.evaluate(() => {
    window.fetchCalls = 0;
    window.fetch = () => { window.fetchCalls += 1; return Promise.resolve({ ok: true, redirected: false, text: async () => '<section id="results" aria-busy="false"><p class="list-count" tabindex="-1">1 result</p></section>' }); };
  });
  await page.addScriptTag({ content: source });
  await page.evaluate(() => window.UIMAsyncFilter.destroy(document));
  await page.evaluate(() => document.getElementById('filter').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })));
  assert.equal(await page.evaluate(() => window.fetchCalls), 0, 'destroy removes async filter listeners');
  await page.evaluate(() => window.UIMAsyncFilter.init(document));
  await page.locator('#filter input').fill('changed');
  const dispatched = await page.evaluate(() => document.getElementById('filter').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })));
  await page.waitForTimeout(20);
  assert.equal(await page.evaluate(() => window.fetchCalls), 1, `re-init attaches one async filter owner (defaultPrevented=${!dispatched})`);
  console.log('PASS async-filter lifecycle fixture: destroy/re-init prevents duplicate listeners');
} finally {
  await browser.close();
}
