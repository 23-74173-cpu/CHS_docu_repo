// Real Blade body with stub roles; shared modal CSS/runtime. No app/DB/HTTP.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
const read = p => readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const css = legacy + ['ui','v26','sidebar','selected-reworks','workspace-reference','modal-reference','mobile-bottom-sheets','scroll-discovery','convenience'].map(n => read(`public/css/${n}.css`)).join('\n');
const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext({ reducedMotion: 'reduce' });
  const page = await context.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  for (const role of ['member','admin','executive']) {
    let html = execFileSync('php', ['tests/browser/h4-render-help.php', role], { encoding: 'utf8' });
    assert.equal(html.includes('Member getting started'), role === 'member');
    assert.equal(html.includes('Executive administrator getting started'), role === 'executive');
    html = html.replace(/<x-modal[^>]*>/, '<div class="uim-modal" id="uimHelpCenter" role="dialog" aria-modal="true" aria-labelledby="help-title" hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel uim-modal-size-large" role="document"><header class="uim-modal-head"><h2 id="help-title">Help center</h2><button type="button" class="uim-modal-close" data-close-modal aria-label="Close help">×</button></header><div class="uim-modal-body">').replace('</x-modal>', '</div></div></div>');
    await page.setContent(`<html lang="en" data-uim-shell="portal"><head><title>Help fixture</title><style>${css}</style></head><body><main><h1>Workspace</h1><button data-open-modal="uimHelpCenter">Help center</button></main>${html}</body></html>`);
    await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
    await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
    await page.addScriptTag({ content: read('public/js/pages/convenience.js') });
    await page.addScriptTag({ content: read('public/js/pages/scroll-discovery.js') });
    for (const width of [320,390,768,1440]) {
      await page.setViewportSize({ width, height: 900 });
      await page.getByRole('button', { name: 'Help center', exact: true }).focus();
      await page.keyboard.press('Enter');
      await page.waitForFunction(() => !document.getElementById('uimHelpCenter').hidden);
      assert.equal(await page.locator('main').evaluate(el => el.inert), true);
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      const bounds = await page.locator('.uim-modal-panel').boundingBox();
      assert.ok(bounds.x >= 0 && bounds.x + bounds.width <= width + 1, `${role}/${width}: bounded panel`);
      if (role === 'member' && [320,1440].includes(width)) {
        await page.locator('.uim-modal-body').evaluate(el => { el.scrollTop = 0; });
        await page.screenshot({ path: `/tmp/opencode/h4-ab-help-${width}.png` });
      }
      await page.locator('[data-help-topic="handover"]').click();
      assert.equal(await page.getByText('This is a preparation checklist', { exact: false }).isVisible(), true);
      await page.locator('[data-help-panel="handover"] [data-help-back]').click();
      assert.equal(await page.locator('[data-help-directory]').isVisible(), true);
      await page.locator('[data-print-target]').focus();
      await page.keyboard.press('Tab');
      assert.equal(await page.locator('#uimHelpCenter').evaluate(el => el.contains(document.activeElement)), true);
      if (width === 390) {
        const axe = await new AxeBuilder({ page }).include('#uimHelpCenter').withTags(['wcag2a','wcag2aa']).analyze();
        assert.deepEqual(axe.violations.map(v => v.id), []);
      }
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('#uimHelpCenter').isHidden(), true);
      assert.equal(await page.getByRole('button', { name: 'Help center', exact: true }).evaluate(el => el === document.activeElement), true);
    }
    await page.getByRole('button', { name: 'Help center', exact: true }).click();
    await page.evaluate(() => { window.print = () => {}; });
    await page.locator('[data-print-target]').click();
    assert.match(await page.locator('[data-print-root]').textContent(), /Officer handover and transition checklist/);
    assert.match(await page.locator('[data-print-root]').textContent(), /System terminology/);
    assert.equal(await page.locator('[data-print-root] details:not([open])').count(), 0);
    assert.equal(await page.locator('[data-print-root] button').count(), 0);
    await page.evaluate(() => dispatchEvent(new Event('afterprint')));
  }
  assert.equal(requests, 0);
  console.log('PASS help: three rendered stub roles × four widths, real modal keyboard/isolation/return, glossary/handover, printable guide, scoped axe; zero network');
} finally { await browser.close(); }
