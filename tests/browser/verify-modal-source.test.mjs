// Synthetic geometry/focus test for the shared read-only request overview.
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const __dirname = dirname(fileURLToPath(import.meta.url));
const projectRoot = resolve(__dirname, '../..');
const read = path => readFileSync(resolve(projectRoot, path), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const sheetCss = existsSync(resolve(projectRoot, 'public/css/mobile-bottom-sheets.css')) ? read('public/css/mobile-bottom-sheets.css') : '';
const styles = ['ui', 'v26', 'sidebar', 'selected-reworks', 'documents-workspace-v2', 'workspace-reference', 'modal-reference'].map(name => read(`public/css/${name}.css`)).join('\n') + sheetCss;
const iconPaths = new Map(Array.from(read('resources/views/components/icon.blade.php').matchAll(/'([^']+)'\s*=>\s*'([^']*)'/g), match => [match[1], match[2]]));
const icon = name => `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">${iconPaths.get(name) || iconPaths.get('info')}</svg>`;
const close = `<button type="button" class="uim-modal-close request-overview-close" data-close-modal aria-label="Close request overview">${icon('x')}</button>`;
const markup = `<button id="opener" type="button" data-open-modal="request-overview">Open overview</button>
<div class="uim-modal" id="request-overview" role="dialog" aria-modal="true" aria-labelledby="request-overview-title" data-request-overview-modal hidden>
  <div class="uim-modal-backdrop" data-close-modal></div>
  <div class="uim-modal-panel uim-modal-size-default request-overview-modal">
    <header class="uim-modal-head"><div class="request-overview-heading"><p class="request-overview-eyebrow">Document request · DR-42</p><h2 class="uim-modal-title" id="request-overview-title">A long request title that must wrap before reaching the close control</h2><span class="status-badge">Pending</span></div>${close}</header>
    <div class="uim-modal-body"><dl class="request-overview-facts"><div><dt>Requester</dt><dd>Synthetic requester</dd></div><div><dt>Submitted</dt><dd>Nov 23, 2026</dd></div><div><dt>Direction</dt><dd>CFIM → CHEAR</dd></div></dl><p class="request-overview-summary">A concise, escaped summary of the request.</p></div>
    <footer class="uim-modal-foot"><button type="button" class="btn btn-outline" data-close-modal>Close</button><a class="btn btn-primary" href="#request-detail">View full details</a></footer>
  </div>
</div>`;

const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  await page.route('**/*', route => route.abort());
  await page.setContent(`<html data-uim-shell="portal"><head><style>*{box-sizing:border-box}body{margin:0}${legacy}${styles}</style></head><body><main class="layout">${markup}</main></body></html>`);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });

  for (const width of [320, 390, 768, 1024, 1280, 1440]) {
    await page.setViewportSize({ width, height: 812 });
    await page.locator('#opener').click();
    const modal = page.locator('#request-overview');
    await modal.waitFor({ state: 'visible' });
    const header = await modal.locator('.uim-modal-head').evaluate(el => {
      const title = el.querySelector('h2').getBoundingClientRect();
      const closeButton = el.querySelector('.uim-modal-close').getBoundingClientRect();
      return { titleRight: title.right, closeLeft: closeButton.left, closeWidth: closeButton.width, closeHeight: closeButton.height };
    });
    assert.ok(header.closeWidth >= 44 && header.closeHeight >= 44, `${width}: close target stays touch-sized`);
    assert.ok(header.titleRight <= header.closeLeft + 1, `${width}: title and close control do not overlap`);
    assert.equal(await modal.locator('form,[role="tablist"],iframe,[data-request-viewer]').count(), 0, `${width}: overview remains read-only`);
    assert.equal(await modal.getByRole('link', { name: 'View full details' }).count(), 1);
    await page.keyboard.press('Escape');
    await page.waitForFunction(() => document.querySelector('#request-overview').hidden);
    assert.equal(await page.evaluate(() => document.activeElement.id), 'opener', `${width}: Escape restores focus`);
  }
  console.log('PASS: request overview geometry, non-overlap, read-only content and keyboard close across six widths.');
} finally {
  await browser.close();
}
