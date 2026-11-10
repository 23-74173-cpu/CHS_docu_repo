// Page-scoped quick-action dial on member Requests / Committee Requests (owner
// request, 11 November). Real components/quick-actions markup, quick-actions.js,
// uim-confirm.js and the portal stylesheet stack; zero app/HTTP/DB.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

// Source: shell stays FAB-free; only these two pages mount the dial, items gated.
assert.doesNotMatch(read('resources/views/components/app-shell.blade.php'), /<x-quick-actions\b/, 'no global dial');
const mounts = ['member/requests', 'member/committee-requests'];
for (const view of mounts) assert.match(read(`resources/views/${view}.blade.php`), /<x-quick-actions \/>/, `${view} mounts the dial`);
assert.match(read('resources/views/layouts/member.blade.php'), /routeIs\('member\.dashboard', 'member\.requests\*', 'member\.committee-requests\*'\)/, 'layout item does not leak onto the dial pages');

const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const styles = ['ui', 'v26', 'sidebar', 'selected-reworks', 'workspace-reference', 'modal-reference', 'mobile-bottom-sheets'].map(n => read(`public/css/${n}.css`)).join('\n');
const svg = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 5v14M5 12h14"/></svg>';
// Mirrors components/quick-actions.blade.php with member/requests' gated items.
const dial = `<aside class="qa-root" aria-label="Quick actions" data-qa-root hidden><div class="qa-dial" id="qa-dial" data-qa-dial></div><button type="button" class="qa-main" data-qa-main aria-label="Quick actions" title="Quick actions" aria-expanded="false" aria-controls="qa-dial"><span class="qa-main-icon" aria-hidden="true">${svg}</span></button></aside><div data-qa-source hidden><button type="button" class="qa-item" data-open-modal="newRequestModal">${svg}<span>New request</span></button><a class="qa-item" href="#offline-documents">${svg}<span>New offer</span></a></div>`;
const modal = '<div class="uim-modal" id="newRequestModal" role="dialog" aria-modal="true" aria-labelledby="nr-title" hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel"><h2 id="nr-title">New request</h2><button type="button" data-close-modal>Cancel</button></div></div>';
const cards = Array.from({ length: 6 }, (_, i) => `<article class="card" style="height:160px">Request ${i + 1}</article>`).join('');

const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><div class="main"><main class="wrap"><div class="stack ui-stack" id="list">${cards}</div></main></div></div>${dial}${modal}<script>${read('public/js/uim-confirm.js')}</script><script>${read('public/js/pages/quick-actions.js')}</script></body></html>`);
  await page.waitForFunction(() => !document.querySelector('[data-qa-root]').hidden);
  for (const width of [320, 375, 390, 430, 768, 1280]) {
    await page.setViewportSize({ width, height:812 });
    await page.evaluate(() => { window.scrollTo(0, document.documentElement.scrollHeight); return new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))); });
    const m = await page.evaluate(() => {
      const fab = document.querySelector('.qa-main').getBoundingClientRect(), last = [...document.querySelectorAll('#list .card')].pop().getBoundingClientRect();
      return { fabSize: Math.round(fab.width), inView: fab.right <= innerWidth && fab.bottom <= innerHeight && fab.left >= 0, clearsLastCard: fab.top >= last.bottom - 0.5 || fab.right <= last.left, edge: Math.round(innerWidth - fab.right), overflowX: document.documentElement.scrollWidth > innerWidth, lane: document.documentElement.classList.contains('qa-on') };
    });
    assert.equal(m.overflowX, false, `${width}: no horizontal overflow`);
    assert.equal(m.inView && m.lane, true, `${width}: dial visible with its lane reserved`);
    assert.ok(m.fabSize >= 44, `${width}: 44px+ main button (${m.fabSize})`);
    assert.ok(m.edge >= 12, `${width}: clear of the screen edge (${m.edge}px)`);
    assert.equal(m.clearsLastCard, true, `${width}: scrolled to the end, the button never covers the last card`);
  }
  // Open → labelled items → New request opens its dialog.
  await page.setViewportSize({ width:390, height:812 });
  await page.click('[data-qa-main]');
  const items = await page.evaluate(() => [...document.querySelectorAll('#qa-dial .qa-item')].filter(i => !i.hidden && i.offsetParent).map(i => i.textContent.trim()));
  assert.ok(items.includes('New request') && items.includes('New offer'), `labelled items: ${items}`);
  assert.equal(await page.getAttribute('[data-qa-main]', 'aria-expanded'), 'true');
  await page.screenshot({ path:'/tmp/opencode/quick-actions-dial-390.png' }).catch(() => {});
  await page.locator('#qa-dial .qa-item', { hasText:'New request' }).click();
  await page.waitForFunction(() => !document.getElementById('newRequestModal').hidden);
  assert.equal(await page.evaluate(() => document.querySelector('[data-qa-root]').hidden), true, 'dial hides while a dialog is open');
  await page.keyboard.press('Escape');
  await page.waitForFunction(() => document.getElementById('newRequestModal').hidden && !document.querySelector('[data-qa-root]').hidden);
  // Sheets hide the dial.
  await page.evaluate(() => document.documentElement.classList.add('uim-filter-sheet-open'));
  assert.equal(await page.evaluate(() => getComputedStyle(document.querySelector('.qa-root')).display), 'none', 'hidden under the filter sheet');
  await page.evaluate(() => document.documentElement.classList.replace('uim-filter-sheet-open', 'uim-info-sheet-open'));
  assert.equal(await page.evaluate(() => getComputedStyle(document.querySelector('.qa-root')).display), 'none', 'hidden under the help sheet');
  assert.equal(requests, 0);
  console.log('PASS: page-scoped dial on Requests/Committee Requests — 44px+, clear of edges, never covers the last card at 320–1280, labelled New request/New offer, opens the real dialog, hides under dialogs and sheets; no global dial; zero app/DB/HTTP.');
} finally { await browser.close(); }
