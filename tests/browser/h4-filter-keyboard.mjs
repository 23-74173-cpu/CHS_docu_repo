// Mobile filter interaction regression; inert fixture, no app/HTTP/database.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage({ viewport: { width: 375, height: 812 } });
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<style>[data-collapsed] [data-filter-body]{display:none}</style><button id="before">Before</button><div data-topbar-contextual><section data-filter-panel><button data-filter-toggle aria-expanded="false" aria-controls="filters">Filters</button><div id="filters" data-filter-body><button data-filter-close>Close filters</button><form><label>Search<input name="q" value="Budget"></label></form><button data-filter-apply>Apply filters</button></div></section></div><button id="after">After</button>`);
  await page.addScriptTag({ content: read('public/js/pages/filter-toggle.js') });
  await page.locator('[data-filter-toggle]').click();
  assert.equal(await page.locator('[data-filter-close]').evaluate(el => el === document.activeElement), true, 'opening a sheet moves focus into its controls');
  await page.keyboard.press('Shift+Tab');
  assert.equal(await page.locator('[data-filter-apply]').evaluate(el => el === document.activeElement), true, 'reverse Tab stays in sheet');
  await page.keyboard.press('Tab');
  assert.equal(await page.locator('[data-filter-close]').evaluate(el => el === document.activeElement), true, 'Tab wraps to first control');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('[data-filter-toggle]').getAttribute('aria-expanded'), 'false');
  assert.equal(await page.locator('[data-filter-toggle]').evaluate(el => el === document.activeElement), true);
  assert.equal(await page.locator('input').inputValue(), 'Budget', 'closing retains draft filters');
  assert.equal(requests, 0);
  console.log('PASS H4 mobile filter keyboard: focus entry/wrap/Escape/return and value preservation; zero network');
} finally { await browser.close(); }
