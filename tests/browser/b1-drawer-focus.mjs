// Synthetic DOM only; no app, server, credentials or external network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const sidebar = readFileSync(new URL('../../public/js/sidebar.js', import.meta.url), 'utf8');
const modal = readFileSync(new URL('../../public/js/uim-confirm.js', import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage({ viewport: { width: 390, height: 800 } });
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<button id="sidebarToggle">Navigation</button>
    <aside id="appSidebar"><button id="sidebarClose">Close navigation</button>
    <button id="open" data-open-modal="dialog">Open dialog</button></aside>
    <div id="sidebarBackdrop" hidden></div>
    <div id="dialog" class="uim-modal" hidden aria-hidden="true"><div class="uim-modal-panel"><button id="close" data-close-modal>Close dialog</button></div></div>`);
  await page.addScriptTag({ content: modal });
  await page.addScriptTag({ content: sidebar });
  await page.click('#sidebarToggle');
  await page.click('#open');
  await page.keyboard.press('Escape');
  assert.equal(await page.evaluate(() => document.documentElement.classList.contains('sidebar-open')), true,
    'Escape must close only the top modal, not the drawer');
  await page.waitForTimeout(220);
  assert.equal(await page.locator('#dialog').isHidden(), true);
  assert.equal(await page.evaluate(() => document.activeElement.id), 'open');
  assert.equal(requests, 0);
  console.log('PASS: synthetic drawer retains focus ownership after top modal Escape; zero network');
} finally {
  await browser.close();
}
