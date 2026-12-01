// Synthetic DOM + authored CSS/runtime only. No Laravel, login, DB or HTTP.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const css = ['ui', 'v26', 'selected-reworks', 'workspace-reference', 'modal-reference', 'mobile-bottom-sheets'].map(name => read(`public/css/${name}.css`)).join('\n');
const markup = prefix => {
  const id = `committee-request-${prefix}-12`;
  return `<article data-request-card="${id}" aria-labelledby="${id}-card-title"><h2 id="${id}-card-title"><button type="button" class="cr-overview-trigger" data-open-modal="${id}" aria-haspopup="dialog">Synthetic request</button></h2><p data-card-surface>Click for a quick overview</p><footer><a href="#${prefix}-workspace" class="request-card-detail">View details</a><a href="#${prefix}-edit">Edit draft</a><form data-confirm data-confirm-title="Withdraw request?" data-confirm-message="The record is retained." data-confirm-action="Withdraw request"><input type="hidden" name="status" value="cancelled"><button type="submit">Withdraw request</button></form></footer></article>
  <div class="uim-modal" id="${id}" role="dialog" aria-modal="true" aria-labelledby="${id}-title" data-request-overview-modal hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel uim-modal-size-default request-overview-modal"><header class="uim-modal-head"><div class="request-overview-heading"><p class="request-overview-eyebrow">Committee request · CR-12</p><h2 class="uim-modal-title" id="${id}-title">Synthetic request</h2><span class="status-badge">Draft</span></div><button type="button" class="uim-modal-close request-overview-close" data-close-modal aria-label="Close request overview">×</button></header><div class="uim-modal-body"><dl class="request-overview-facts"><div><dt>Status</dt><dd>Draft</dd></div><div><dt>Committee</dt><dd>CFIM · Funds</dd></div><div><dt>Requester</dt><dd>Synthetic creator</dd></div><div><dt>Draft saved</dt><dd>23 November 2026</dd></div></dl><p class="request-overview-summary">Short escaped summary &lt;script&gt;not executable&lt;/script&gt;.</p></div><footer class="uim-modal-foot"><button type="button" data-close-modal class="btn btn-outline">Close</button><a href="#${prefix}-workspace" class="btn btn-primary">View full details</a></footer></div></div>`;
};
let confirm = read('resources/views/components/confirm-modal.blade.php');
confirm = confirm.slice(confirm.indexOf('<div\n')).replace(/\{\{[^}]*\}\}/g, '').replace(/<x-icon[^>]*\/>/g, '<span aria-hidden="true">!</span>');
const browser = await chromium.launch({ headless:true });
let networks = 0;
try {
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route => { networks++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><style>${legacy}${css}body{margin:0}article{padding:16px}article footer{display:flex;gap:12px;flex-wrap:wrap}article form{margin:0}</style><body><main>${markup('member')}${markup('admin')}</main>${confirm}</body></html>`);
  await page.addScriptTag({ content:read('public/js/uim-confirm.js') });
  await page.addScriptTag({ content:read('public/js/pages/request-overview.js') });
  await page.evaluate(() => {
    document.dispatchEvent(new Event('DOMContentLoaded'));
    window.overviewOpens = 0;
    document.addEventListener('uim:modal-open', event => {
      if (event.target.hasAttribute('data-request-overview-modal')) window.overviewOpens++;
    });
    document.addEventListener('submit', event => { event.preventDefault(); throw new Error('No submission is authorized by this fixture'); });
  });
  for (const width of [320, 375, 390, 768, 1024, 1440]) {
    await page.setViewportSize({ width, height:900 });
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    for (const prefix of ['member', 'admin']) {
      const id = `committee-request-${prefix}-12`;
      const card = page.locator(`[data-request-card="${id}"]`);
      const modal = page.locator(`#${id}`);
      await card.locator('[data-card-surface]').click();
      await modal.waitFor({ state:'visible' });
      assert.equal(await modal.locator('form,[role="tablist"],iframe,[data-request-viewer]').count(), 0);
      assert.equal(await page.evaluate(() => document.documentElement.classList.contains('uim-modal-open')), true);
      const geometry = await modal.locator('.uim-modal-panel').evaluate(panel => {
        const box = panel.getBoundingClientRect();
        return { left:box.left, right:box.right, width:box.width, height:box.height, scrollWidth:panel.scrollWidth, clientWidth:panel.clientWidth, artwork:getComputedStyle(panel).backgroundImage };
      });
      assert.ok(geometry.left >= 0 && geometry.right <= width + 1 && geometry.width <= 600 && geometry.height < 900);
      assert.ok(geometry.scrollWidth <= geometry.clientWidth + 1);
      assert.equal(geometry.artwork, 'none');
      await modal.locator('a').focus();
      await page.keyboard.press('Tab');
      if (width < 640) assert.equal(await page.evaluate(() => document.activeElement.hasAttribute('data-uim-sheet-grabber')), true);
       else assert.equal(await page.evaluate(() => document.activeElement.classList.contains('request-overview-close')), true);
      await page.keyboard.press('Escape');
      await page.waitForFunction(id => document.getElementById(id).hidden, id);
       assert.equal(await page.evaluate(() => document.activeElement.classList.contains('cr-overview-trigger')), true);

      const before = await page.evaluate(() => window.overviewOpens);
      await card.locator('.request-card-detail').click();
      assert.equal(new URL(page.url()).hash, `#${prefix}-workspace`);
      assert.equal(await modal.evaluate(node => node.hidden), true);
      await card.locator(`a[href="#${prefix}-edit"]`).click();
      assert.equal(await page.evaluate(() => window.overviewOpens), before, 'nested links never open overview');

      await card.locator('button[data-open-modal]').focus();
      await page.keyboard.press('Enter');
      await modal.waitFor({ state:'visible' });
      await modal.getByRole('button', { name:'Close', exact:true }).click();
      await page.waitForFunction(id => document.getElementById(id).hidden, id);
      await card.locator('form button').click();
      await page.locator('#uimConfirmModal').waitFor({ state:'visible' });
      assert.equal(await modal.evaluate(node => node.hidden), true, 'withdraw invokes confirmation, never overview');
      await page.locator('#uimConfirmCancel').click();
      await page.waitForFunction(() => document.getElementById('uimConfirmModal').hidden);
    }
  }
  assert.equal(networks, 0);
  assert.deepEqual(errors, []);
  console.log('PASS: Member/Admin card vs nested links, keyboard opening/trap/Escape/Close, withdrawal confirmation only, compact overview at 320/375/390/768/1024/1440; zero app/DB/network/submissions.');
} finally { await browser.close(); }
