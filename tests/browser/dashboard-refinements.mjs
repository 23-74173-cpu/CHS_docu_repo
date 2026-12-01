// Real styles and info-popover owner, synthetic dashboard; no app/DB/network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const styles = ['ui','v26','sidebar','selected-reworks','workspace-reference','modal-reference','mobile-bottom-sheets'].map(n => read(`public/css/${n}.css`)).join('\n');
const stat = label => `<div class="stat-card"><a href="#offline" class="stat-card-content"><span class="stat-card-icon" aria-hidden="true">▣</span><strong class="stat-card-number">12</strong><span class="stat-card-label">${label}</span></a></div>`;
const view = read('resources/views/admin/dashboard.blade.php');
const help = view.slice(view.indexOf('<x-ui.info-popover label="About this dashboard"'), view.indexOf('</x-ui.info-popover>', view.indexOf('<x-ui.info-popover label="About this dashboard"')))
  .replace(/<x-ui.info-popover[^>]*>/, '').replace(/\{\{[^}]*\}\}/g, 'Nov 21, 2026').replace(/^\s*@[^\n]+/gm,'');
assert.ok(help.includes('Selected period:') && help.includes('Audit trail:'), 'consolidated help retains workload and activity explanations');
const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}${styles}</style></head><body><div class="layout"><aside class="sidebar"></aside><div class="main"><main class="wrap"><div class="admin-dashboard ui-stack"><section id="pending-work" class="card ui-card"><div class="ui-stat-grid">${['Unassigned requests','Pending committee requests','Pending document access','Overdue requests','Shares expiring soon'].map(stat).join('')}</div></section><section class="card ui-card"><div class="card-header"><h2>Committee workload</h2><div class="ui-info-popover" data-info-popover><button class="ui-info-button" data-info-trigger aria-label="About committee workload" aria-expanded="false" aria-controls="workload-help">i</button><div id="workload-help" class="ui-info-panel" data-info-panel hidden tabindex="-1">${help}</div></div></div></section></div></main></div></div></body></html>`);
  await page.evaluate(() => {
    const header = document.createElement('header');
    header.className = 'page-head page-head-editorial';
    header.innerHTML = '<div class="editorial-header-copy"><div class="page-title-row"><h1 class="page-title">Admin workspace</h1></div><p class="page-subtitle">An overview of your council’s work and priorities</p></div>';
    const help = document.querySelector('[data-info-popover]');
    help.querySelector('button').setAttribute('aria-label','About this dashboard');
    header.querySelector('.page-title-row').append(help);
    document.querySelector('.admin-dashboard').prepend(header);
  });
  await page.addScriptTag({ content:read('public/js/pages/info-popover.js') });
  for (const width of [320,375,390,430,768,1024,1280,1440,1702]) {
    await page.setViewportSize({ width,height:900 });
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    const layout = await page.evaluate(() => {
      const cards = [...document.querySelectorAll('#pending-work .stat-card')];
      return { columns:getComputedStyle(cards[0].parentElement).gridTemplateColumns.split(' ').length, labels:cards.map(card => card.querySelector('.stat-card-label').getBoundingClientRect().width), overflow:document.documentElement.scrollWidth > innerWidth };
    });
    assert.equal(layout.overflow,false,`${width}: no horizontal overflow`);
    assert.ok(layout.labels.every(width => width >= 75),`${width}: labels retain readable width`);
    if (width === 1280) assert.equal(layout.columns,3,'sidebar-width desktop uses three tiles, not five cramped ones');
    assert.equal(await page.locator('#workload-help').isVisible(),false);
    await page.getByRole('button',{name:'About this dashboard'}).click();
    assert.equal(await page.locator('#workload-help').isVisible(),true);
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('#workload-help').isVisible(),false);
  }
  assert.equal(requests,0);
  console.log('PASS dashboard refinements: nine widths, readable KPI labels and consolidated dashboard help open/Escape; zero network');
} finally { await browser.close(); }
