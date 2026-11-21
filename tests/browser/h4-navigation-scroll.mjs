// Portal Back/Forward restores the scroll position stored on the matching
// history entry. Synthetic same-origin pages; no app, DB or network access.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const portalNav = readFileSync(new URL('../../public/js/portal-nav.js', import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });

function pageHtml(name) {
  return `<!doctype html><html data-uim-shell="portal"><head><title>${name}</title><style>html,body{margin:0}.main .wrap{height:2400px;padding:16px}a{display:block;margin:8px 0}</style></head><body><nav><a href="/start" data-nav="start">Start</a><a href="/editor" data-nav="editor">Editor</a></nav><main class="main"><div class="wrap"><h1>${name}</h1><p>Long synthetic portal content.</p></div></main></body></html>`;
}

try {
  const page = await browser.newPage({ viewport: { width: 768, height: 700 } });
  await page.route('http://uim.test/**', async route => {
    const path = new URL(route.request().url()).pathname.slice(1) || 'start';
    await route.fulfill({ contentType: 'text/html', body: pageHtml(path) });
  });
  await page.goto('http://uim.test/start');
  await page.addScriptTag({ content: portalNav });

  await page.evaluate(() => window.scrollTo(0, 620));
  await page.evaluate(() => document.querySelector('[data-nav="editor"]').click());
  await page.waitForFunction(() => document.title === 'editor' && window.scrollY === 0);

  await page.evaluate(() => window.scrollTo(0, 440));
  await page.evaluate(() => document.querySelector('[data-nav="start"]').click());
  await page.waitForFunction(() => document.title === 'start' && window.scrollY === 0);

  await page.goBack();
  await page.waitForFunction(() => document.title === 'editor' && Math.abs(window.scrollY - 440) <= 1);
  await page.goBack();
  await page.waitForFunction(() => document.title === 'start' && Math.abs(window.scrollY - 620) <= 1);

  await page.goForward();
  await page.waitForFunction(() => document.title === 'editor' && Math.abs(window.scrollY - 440) <= 1);
  assert.equal(await page.locator('.main .wrap').count(), 1, 'restored portal entry has one live content root');
  console.log('PASS H4 navigation scroll: push navigation resets intentionally; Back/Forward restores matching entry positions');
} finally {
  await browser.close();
}
