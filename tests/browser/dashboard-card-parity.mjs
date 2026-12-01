// Authored CSS with synthetic data; no app/DB/network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url),'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g,'');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g,'0');
const styles = ['ui','v26','sidebar','selected-reworks','workspace-reference'].map(n => read(`public/css/${n}.css`)).join('\n');
const browser = await chromium.launch({headless:true});
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*',route => { requests++; return route.abort(); });
  for (const shares of [false,true]) {
    await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}${styles}</style></head><body><div class="layout"><aside class="sidebar"></aside><div class="main"><main class="wrap"><div class="admin-dashboard"><div class="v26-dashboard-columns"><section class="card ui-card" data-dashboard-workload><h2>Committee workload</h2><p>${'Scoped committee workload. '.repeat(12)}</p></section><div class="dashboard-two-column${shares ? '' : ' is-single'}"><section id="dashboard-audit-trail" class="card ui-card"><h2>Recent activity</h2><div class="dashboard-activity-groups">${'<p>Recent authorized activity with a long record title</p>'.repeat(12)}</div><div class="dashboard-activity-pagination"><nav aria-label="Pagination"><a href="#previous">Previous</a><a href="#next">Next</a></nav></div></section>${shares ? '<section class="card ui-card dashboard-expiring-shares"><h2>Expiring share links</h2></section>' : ''}</div></div></div></main></div></div></body></html>`);
    for (const width of [1280,1440,390]) {
      await page.setViewportSize({width,height:900});
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
      const boxes = await page.evaluate(() => {
        const a = document.querySelector('[data-dashboard-workload]').getBoundingClientRect();
        const b = document.querySelector('#dashboard-audit-trail').getBoundingClientRect();
        return {a:{width:a.width,height:a.height,bottom:a.bottom,top:a.top}, b:{width:b.width,height:b.height,bottom:b.bottom,top:b.top}, overflow:document.documentElement.scrollWidth>innerWidth};
      });
      assert.equal(boxes.overflow,false);
      if (width > 1100) {
        assert.ok(Math.abs(boxes.a.width-boxes.b.width)<1,'paired cards have equal widths');
        assert.ok(Math.abs(boxes.a.height-boxes.b.height)<1,'paired cards have equal heights');
        assert.ok(Math.abs(boxes.a.top-boxes.b.top)<1,'paired card tops align');
      } else assert.ok(boxes.b.top >= boxes.a.bottom,'mobile cards stack without overlap');
    }
  }
  assert.equal(requests,0);
  console.log('PASS dashboard parity: equal desktop card dimensions, optional shares and mobile stacking; zero network');
} finally {await browser.close();}
