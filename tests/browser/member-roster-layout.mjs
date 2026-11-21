import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php');
const styles = Array.from(base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g), match => match[1]).map(match => match[1]).join('\n') + read('public/css/selected-reworks.css') + read('public/css/workspace-reference.css');
const card = name => `<article class="document-card person-card member-directory-card"><div class="person-card-identity"><h2 class="member-card-name">${name}</h2><span class="member-card-email">${name.toLowerCase().replaceAll(' ', '.')}@example.edu</span></div><footer class="person-card-footer"><span class="member-table-assignments">CFIM · Project Head</span><a class="member-card-action" href="#edit" aria-label="Edit ${name}">Edit</a></footer></article>`;
const cards = [card('Alexandra Long Name'), card('Ben Long Name'), card('Cara Unassigned'), card('Dion Multiple Assignments')].join('');
const rosterCard = name => `<article class="document-card person-card roster-directory-card"><div class="person-card-identity"><h2 class="roster-card-name">${name}</h2><span class="roster-card-email">${name.toLowerCase().replaceAll(' ', '.')}@example.edu</span></div><footer class="person-card-footer roster-directory-footer"><span>CFIM</span><span class="roster-state is-active">Active</span></footer></article>`;
const rosterCards = [rosterCard('Alexandra Long Name'), rosterCard('Ben Long Name'), rosterCard('Cara Unassigned'), rosterCard('Dion Multiple Assignments')].join('');
const html = `<html data-uim-shell="portal" lang="en"><head><style>*{box-sizing:border-box}body{margin:0}${styles}</style></head><body><div class="layout"><main class="main"><div class="wrap"><div class="admin-members"><section class="ui-card"><div class="member-directory">${cards}</div></section></div><div class="roster-fixture"><section class="ui-card"><div class="roster-directory">${rosterCards}</div></section></div></div></main></div></body></html>`;

const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.setContent(html);
  for (const width of [320, 390, 768, 1024, 1280, 1440, 1920]) {
    await page.setViewportSize({ width, height: 900 });
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    const result = await page.evaluate(() => {
      const grid = document.querySelector('.member-directory');
      const parentStyle = getComputedStyle(grid.parentElement);
      return { innerWidth, gridWidth: grid.getBoundingClientRect().width, gridParent: grid.parentElement.clientWidth - parseFloat(parentStyle.paddingLeft) - parseFloat(parentStyle.paddingRight), columns: getComputedStyle(grid).gridTemplateColumns, colCount: new Set(Array.from(grid.children, card => Math.round(card.getBoundingClientRect().left))).size, overflow: grid.scrollWidth > grid.clientWidth + 1 };
    });
    assert.ok(result.gridWidth >= result.gridParent - 2, `${width}: member grid uses its parent width`);
    assert.equal(result.overflow, false, `${width}: no horizontal overflow`);
    if (width >= 1440) assert.equal(result.colCount, 4, `${width}: four wide desktop grid columns`);
    else if (width >= 1024) assert.equal(result.colCount, 3, `${width}: three desktop grid columns`);
    else if (width >= 640) assert.equal(result.colCount, 2, `${width}: two tablet grid columns`);
    else assert.equal(result.colCount, 1, `${width}: one mobile grid column`);
    const axe = await new AxeBuilder({ page }).include('.admin-members').analyze();
    assert.equal(axe.violations.length, 0, `${width}: member layout accessibility violations`);
  }
  console.log('PASS member/roster layout fixture: seven widths, measured full-width card grids, responsive columns, overflow and axe');
} finally {
  await browser.close();
}
