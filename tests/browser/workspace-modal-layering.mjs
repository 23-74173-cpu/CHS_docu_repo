// Nested page dialog + actual modal runtime and shell CSS. No app or HTTP.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const browser = await chromium.launch({ headless:true });
try {
  for (const shell of ['portal','workspace']) {
    const page = await browser.newPage();
    await page.route('**/*', route => route.abort());
    await page.emulateMedia({ reducedMotion:'reduce' });
    const styles = ['ui', ...(shell === 'portal' ? ['v26'] : []), 'sidebar','selected-reworks', ...(shell === 'workspace' ? ['documents-workspace-v2'] : []), 'workspace-reference','modal-reference'].map(name => read(`public/css/${name}.css`)).join('\n');
    await page.setContent(`<html data-uim-shell="${shell}"><head><style>${legacy}\n${styles}</style></head><body><div class="layout ${shell === 'workspace' ? 'layout--workspace' : ''}"><aside class="sidebar" id="appSidebar"><a href="#offline">Dashboard</a></aside><div class="main"><header class="topbar-main">Application toolbar</header><main class="wrap"><button type="button" id="opener" data-open-modal="layerModal">Open roster dialog</button><div class="uim-modal" id="layerModal" role="dialog" aria-modal="true" aria-labelledby="layerTitle" hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel uim-modal-size-default"><header class="uim-modal-head"><h2 id="layerTitle">Add or update roster entry</h2><button type="button" data-close-modal>Close dialog</button></header><div class="uim-modal-body"><label>Name<input name="name"></label><button type="button" data-close-modal>Cancel</button></div></div></div></main></div></div></body></html>`);
    await page.addScriptTag({ content:read('public/js/uim-confirm.js') });
    for (const width of [1440, 1224, 768, 390, 320]) {
      await page.setViewportSize({ width, height:1000 });
      await page.locator('#opener').click();
      const layers = await page.evaluate(() => {
        const root = document.querySelector('#layerModal');
        const bounds = root.getBoundingClientRect();
        const panel = root.querySelector('.uim-modal-panel').getBoundingClientRect();
        // Inert suppresses hit testing even for a wrongly painted sidebar. Briefly
        // remove it here so the probe detects visual layer order, not focus locking.
        const sidebar = document.querySelector('#appSidebar');
        const wasInert = sidebar.inert;
        sidebar.inert = false;
        const sidebarHit = document.elementFromPoint(20, 200);
        sidebar.inert = wasInert;
        return {
          coversSidebar:root.contains(sidebarHit),
          left:bounds.left, top:bounds.top, right:bounds.right, bottom:bounds.bottom,
          center:(panel.left + panel.right) / 2,
          fits:panel.left >= 0 && panel.right <= innerWidth && panel.top >= 0 && panel.bottom <= innerHeight,
          mainIsolation:getComputedStyle(document.querySelector('.main')).isolation,
        };
      });
      assert.equal(layers.coversSidebar, true, `${shell}/${width}: backdrop paints above the sidebar`);
      assert.equal(layers.left, 0);
      assert.equal(layers.top, 0);
      assert.equal(layers.right, width);
      assert.equal(layers.bottom, 1000);
      assert.ok(Math.abs(layers.center - width / 2) < 2, 'dialog centers on the entire viewport');
      assert.equal(layers.fits, true);
      assert.equal(layers.mainIsolation, 'auto', 'main pane cannot trap nested dialog layers');
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('#layerModal').evaluate(node => node.hidden), true);
      assert.equal(await page.evaluate(() => document.activeElement.id), 'opener');
    }
    await page.close();
  }
  console.log('PASS: nested dialog covers sidebar/full viewport, centers correctly, fits, closes on Escape and restores focus in both shells at five widths; no app/DB/HTTP.');
} finally { await browser.close(); }
