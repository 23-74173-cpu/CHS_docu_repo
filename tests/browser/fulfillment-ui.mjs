// Nondestructive rendered-fixture checks. Generate synthetic HTML with:
// UIM_TEST_EXISTING_SCHEMA=1 UIM_UI_SNAPSHOTS=1 php artisan test --compact tests/Feature/FulfillmentUiTest.php
// No live app, migrations, credentials or external requests are used here.
import { chromium } from 'playwright';
import fs from 'node:fs/promises';
import path from 'node:path';

const root = path.resolve('public');
const artifacts = '/tmp/opencode/uim-integration-ui';
const names = ['member', 'admin', 'guest', 'executive', 'cfim', 'cads', 'unassigned', 'multi',
  'documents-member', 'documents-admin', 'documents-adviser', 'committee', 'committee-admin', 'cms'];
await fs.mkdir(artifacts, { recursive: true });
const browser = await chromium.launch({ headless: true });
const findings = [];
let checks = 0;
function check(ok, name, width, issue) {
  checks++;
  if (!ok) findings.push({ name, width, issue });
}
try {
  for (const width of [360, 768, 1440]) {
    for (const name of names) {
      const html = await fs.readFile(`/tmp/opencode/uim-ui-${name}.html`, 'utf8');
      const page = await browser.newPage({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.hostname !== 'localhost' || route.request().method() !== 'GET') return route.abort();
        if (url.pathname === '/fixture') return route.fulfill({ contentType: 'text/html', body: html });
        const local = path.resolve(root, '.' + decodeURIComponent(url.pathname));
        if (!local.startsWith(root + '/')) return route.abort();
        const type = { '.js': 'text/javascript', '.css': 'text/css', '.woff2': 'font/woff2',
          '.woff': 'font/woff', '.png': 'image/png', '.svg': 'image/svg+xml' }[path.extname(local)];
        if (!type) return route.abort();
        try { return route.fulfill({ contentType: type, body: await fs.readFile(local) }); } catch { return route.abort(); }
      });
      await page.goto('http://localhost/fixture');
      await page.waitForFunction(() => Boolean(window.UIMModal));
      await page.locator('[data-lazy-section]').evaluateAll(elements => elements.forEach(el => window.UIMLazy?.hydrate(el)));
      check(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 2), name, width, 'page overflow');
      check(await page.locator('html').getAttribute('lang') === 'en', name, width, 'page language');
      check(await page.locator('button').evaluateAll(elements => elements.every(el => el.getAttribute('aria-label') || el.getAttribute('title') || el.textContent.trim())), name, width, 'unnamed button');
      if (name === 'cms') {
        await page.waitForFunction(() => Boolean(window.UIMEditorTabs));
        const first = page.locator('[data-editor-tab="hero"]');
        await first.focus();
        await page.keyboard.press('ArrowRight');
        check(await page.locator('[data-editor-tab="nav"]').getAttribute('aria-selected') === 'true', name, width, 'CMS keyboard tabs');
        check(await page.locator('[data-editor-panel]:visible').count() === 1, name, width, 'CMS single visible panel');
      }
      const opener = page.locator('.document-card [data-open-modal], .cr-card [data-open-modal]').first();
      if (await opener.count()) {
        await opener.click();
        const modal = page.locator('.uim-modal:not([hidden])').last();
        await modal.waitFor({ state: 'visible' });
        check(await modal.evaluate(el => el.contains(document.activeElement)), name, width, 'modal initial focus');
        check(await modal.evaluate(el => {
          const panel = el.querySelector('.uim-modal-panel');
          const body = el.querySelector('.uim-modal-body, .document-modal') || panel;
          const rect = panel.getBoundingClientRect();
          return rect.left >= -2 && rect.right <= innerWidth + 2 && body.scrollWidth <= body.clientWidth + 2;
        }), name, width, 'modal overflow');
        check(await modal.locator('.uim-modal-title, .document-modal-title').evaluate(el => el.scrollWidth <= el.clientWidth + 2), name, width, 'clipped modal title');
        const emptyRequired = modal.locator('input[required]:not([type="hidden"]), textarea[required]').first();
        if (await emptyRequired.count()) {
          await emptyRequired.fill('');
          check(await emptyRequired.evaluate(el => !el.checkValidity()), name, width, 'required validation');
        }
        for (let i = 0; i < 35; i++) await page.keyboard.press('Tab');
        check(await modal.evaluate(el => el.contains(document.activeElement)), name, width, 'modal focus trap');
        await page.screenshot({ path: `${artifacts}/${name}-${width}-modal.png`, fullPage: true });
        await page.keyboard.press('Escape');
        check(!(await modal.isVisible()), name, width, 'Escape closes modal');
        check(await opener.evaluate(el => document.activeElement === el), name, width, 'focus restoration');
      }
      await page.screenshot({ path: `${artifacts}/${name}-${width}.png`, fullPage: true });
      check(errors.length === 0, name, width, `JavaScript errors: ${errors.join(', ')}`);
      await page.close();
    }
  }
} finally {
  await browser.close();
}
console.log(JSON.stringify({ pages: names.length, widths: [360, 768, 1440], checks, findings, artifacts }));
if (findings.length) process.exitCode = 1;
