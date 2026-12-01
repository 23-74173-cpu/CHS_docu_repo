import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php');
const baseStyles = Array.from(base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g), match => match[1]).join('\n');
const row = (abbr, name) => `<tr><td data-label="Logo"><span class="committee-logo-fallback" aria-label="${abbr} logo">${abbr}</span></td><td data-label="Abbreviation"><strong>${abbr}</strong></td><td data-label="Full name"><span class="committee-table-name">${name}</span><span class="committee-table-description">A long committee description that should wrap naturally without disturbing the action column.</span></td><td data-label="Status"><span class="committee-type-badge committee-status-operational">Operational</span></td><td data-label="People">8 people</td><td data-label="Request form">Google form</td><td data-label="Action"><button class="btn btn-small btn-outline">Edit</button></td></tr>`;
const html = `<div class="layout"><main class="main"><div class="wrap admin-wrap"><div class="admin-committees"><section class="card"><div class="committee-directory-heading"><div><span class="committee-directory-kicker">Directory</span><h2>Committee directory</h2><p>Operational and directory-only committees available to the council.</p></div><span class="committee-directory-count">3 committees</span></div><div class="committee-table-scroll"><table class="committee-table"><thead><tr><th scope="col">Logo</th><th scope="col">Abbreviation</th><th scope="col">Full name</th><th scope="col">Status</th><th scope="col">People</th><th scope="col">Request form</th><th scope="col">Action</th></tr></thead><tbody>${row('CFIM', 'Committee for Financial and Internal Matters')}${row('CHEAR', 'Committee for Higher Education Assistance and Records')}${row('CADS', 'Committee for Academic Documents and Student Services')}</tbody></table></div></section></div></div></main></div>`;

const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.setContent(`<html data-uim-shell="portal" lang="en"><head><style>*{box-sizing:border-box}body{margin:0}${baseStyles}${read('public/css/workspace-reference.css')}</style></head><body>${html}</body></html>`);
  for (const width of [320, 390, 768, 1024, 1280, 1440, 1920]) {
    await page.setViewportSize({ width, height: 900 });
    const geometry = await page.locator('.committee-table').evaluate(table => ({
      overflow: table.scrollWidth > table.clientWidth + 1,
      display: getComputedStyle(table).display,
      cardWidth: table.closest('.card').getBoundingClientRect().width,
      tableWidth: table.getBoundingClientRect().width,
      logo: table.querySelector('.committee-logo-fallback').getBoundingClientRect().width,
    }));
    assert.equal(geometry.overflow, false, `${width}: committee directory has no horizontal overflow`);
    if (width <= 1023) assert.equal(geometry.display, 'block', `${width}: committee directory uses stacked rows`);
    else assert.ok(geometry.tableWidth >= geometry.cardWidth * .9, `${width}: desktop table uses the available card width`);
    assert.ok(geometry.logo >= 40, `${width}: committee logo remains readable`);
    const axe = await new AxeBuilder({ page }).include('.admin-committees').analyze();
    assert.equal(axe.violations.length, 0, `${width}: committee directory accessibility violations`);
  }
  console.log('PASS committee directory fixture: seven widths, full desktop use, stacked mobile rows, logo sizing, overflow and axe');
} finally {
  await browser.close();
}
