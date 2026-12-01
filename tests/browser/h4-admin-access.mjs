import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php');
const baseStyles = Array.from(base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g), match => match[1]).join('\n');
const html = `<div class="layout"><main class="main"><div class="wrap admin-wrap"><table class="admin-identities-table"><thead><tr><th>Account</th><th>Current scope</th><th>Executive position</th><th>Change scope</th></tr></thead><tbody><tr><td data-label="Account"><strong>Long Administrator Name</strong><span>administrator.with.a.long.email@example.edu</span></td><td data-label="Current scope"><span class="scope-badge scope-executive">Executive Admin</span></td><td data-label="Executive position">Vice President for External Affairs</td><td data-label="Change scope"><button type="button" data-open-modal="adminScopeModal" aria-haspopup="dialog">Change scope</button></td></tr></tbody></table><button id="opener" data-open-modal="adminScopeModal">Open</button></div></main></div><div class="uim-modal" id="adminScopeModal" role="dialog" aria-modal="true" aria-labelledby="scope-title" hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel admin-scope-modal" role="document"><header class="uim-modal-head"><h2 id="scope-title">Change administrative scope</h2><button type="button" data-close-modal aria-label="Close dialog">×</button></header><div class="uim-modal-body admin-scope-modal-body"><div class="admin-scope-identity"><strong>Administrator</strong><span>administrator@example.edu</span></div><form id="scope-form" class="admin-scope-modal-form"><label for="role">Administrative scope</label><select id="role"><option>Executive Admin</option></select><label for="password">Your current UIM password</label><input id="password" type="password"></form></div><footer class="uim-modal-foot"><button type="button" data-close-modal>Cancel</button><button type="submit" form="scope-form">Save scope</button></footer></div></div>`;

const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.setContent(`<html data-uim-shell="portal" lang="en"><head><style>*{box-sizing:border-box}body{margin:0}${baseStyles}${read('public/css/workspace-reference.css')}${read('public/css/modal-reference.css')}</style></head><body>${html}</body></html>`);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  for (const width of [320, 390, 768, 1024, 1280, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    const table = await page.locator('.admin-identities-table').evaluate(node => ({ overflow: node.scrollWidth > node.clientWidth + 1, display: getComputedStyle(node).display }));
    assert.equal(table.overflow, false, `${width}: admin table has no horizontal overflow`);
    await page.locator('#opener').click();
    await page.waitForTimeout(60);
    assert.equal(await page.locator('#adminScopeModal').isVisible(), true, `${width}: scope modal opens`);
    const focused = await page.locator('#adminScopeModal').evaluate(modal => ({ inside: modal.contains(document.activeElement), html: document.activeElement?.outerHTML || '' }));
    assert.equal(focused.inside, true, `${width}: modal receives focus (${focused.html})`);
    const modal = await page.locator('#adminScopeModal .uim-modal-panel').evaluate(node => { const body = node.querySelector('.uim-modal-body'); return { width: node.getBoundingClientRect().width, overflow: body.scrollWidth > body.clientWidth + 1, scrollWidth: body.scrollWidth, clientWidth: body.clientWidth, children: Array.from(body.children, child => [child.className, child.scrollWidth, child.clientWidth]) }; });
    assert.ok(modal.width <= width, `${width}: scope modal fits viewport`);
    assert.equal(modal.overflow, false, `${width}: scope modal has no horizontal overflow`);
    const axe = await new AxeBuilder({ page }).include('#adminScopeModal').analyze();
    assert.equal(axe.violations.length, 0, `${width}: scope modal accessibility violations`);
    await page.locator('#adminScopeModal .uim-modal-head [data-close-modal]').click();
    await page.waitForTimeout(220);
    assert.equal(await page.locator('#adminScopeModal').isVisible(), false, `${width}: scope modal closes`);
  }
  console.log('PASS admin access fixture: table/modal layout, focus, close behavior and axe at six widths');
} finally {
  await browser.close();
}
