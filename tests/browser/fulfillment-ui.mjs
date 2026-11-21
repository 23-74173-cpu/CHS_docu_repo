// Nondestructive rendered-fixture checks. Generate synthetic HTML with:
// UIM_TEST_EXISTING_SCHEMA=1 UIM_UI_SNAPSHOTS=1 php artisan test --compact tests/Feature/FulfillmentUiTest.php
// No live app, migrations, credentials or external requests are used here.
import { chromium } from 'playwright';
import fs from 'node:fs/promises';
import path from 'node:path';

const root = path.resolve('public');
const artifacts = '/tmp/opencode/uim-integration-ui';
const names = ['member', 'admin', 'guest', 'guest-review', 'guest-delivery', 'executive', 'cfim', 'cads', 'unassigned', 'multi',
  'documents-member', 'documents-admin', 'documents-adviser', 'committee', 'committee-admin', 'cms', 'roster', 'requests-member'];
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
      const horizontalScroller = page.locator('.table-scroll, .ui-connected__tabs, .document-modal-tabs, .cr-file-tabs').first();
      if (await horizontalScroller.count()) {
        const selector = await horizontalScroller.evaluate(el => el.classList.contains('table-scroll') ? '.table-scroll' : el.classList.contains('ui-connected__tabs') ? '.ui-connected__tabs' : el.classList.contains('document-modal-tabs') ? '.document-modal-tabs' : '.cr-file-tabs');
        const scrollResult = await page.evaluate(async (selector) => {
          const scroller = document.querySelector(selector);
          if (!scroller) return null;
          const before = window.scrollY;
          scroller.dispatchEvent(new WheelEvent('wheel', { deltaY: 120, bubbles: true, cancelable: true }));
          await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
          const after = window.scrollY;
          return { overflowY: getComputedStyle(scroller).overscrollBehaviorY, before, after, documentHeight: document.documentElement.scrollHeight, viewportHeight: innerHeight };
        }, selector);
        check(scrollResult?.overflowY === 'auto', name, width, 'horizontal scroller permits vertical overscroll chaining');
        if (scrollResult && scrollResult.documentHeight > scrollResult.viewportHeight + 10) {
          await page.mouse.move(width / 2, 350);
          await page.mouse.wheel(0, 160);
          await page.waitForTimeout(120);
          check(await page.evaluate(() => window.scrollY > 0), name, width, 'vertical wheel continues scrolling page over content');
        }
      }
      if (name === 'cms') {
        await page.waitForFunction(() => Boolean(window.UIMEditorTabs));
        const first = page.locator('[data-editor-tab="hero"]');
        await first.focus();
        await page.keyboard.press('ArrowRight');
        check(await page.locator('[data-editor-tab="nav"]').getAttribute('aria-selected') === 'true', name, width, 'CMS keyboard tabs');
        check(await page.locator('[data-editor-panel]:visible').count() === 1, name, width, 'CMS single visible panel');
      }
      const headerSearch = page.locator('[data-header-search]').first();
      if (await headerSearch.count()) {
        const target = headerSearch.locator('input[type="search"]');
        check(await target.getAttribute('placeholder') !== null, name, width, 'header search placeholder');
        const syncSelector = await headerSearch.getAttribute('data-sync-target');
        const peerExists = syncSelector ? await page.locator(syncSelector).count() > 0 : false;
        if (syncSelector) check(peerExists, name, width, 'header search peer form');
        if (peerExists) {
          const filter = page.locator(syncSelector);
          await filter.evaluate(form => form.addEventListener('submit', event => event.preventDefault(), { once: true }));
          await target.fill('header-scope-probe');
          await target.press('Enter');
          check(await filter.locator('input[name="q"]').inputValue() === 'header-scope-probe', name, width, 'header search syncs into scoped list filter');
          const location = await page.evaluate(() => ({ query: location.search, hash: location.hash }));
          check(!location.query.includes('header-scope-probe') && !location.hash, name, width, 'header search does not navigate outside the scoped filter');
        }
      }
      const opener = page.locator('.document-card [data-open-modal], .cr-card [data-open-modal], [data-guest-request-grid] [data-open-modal]').first();
      if (await opener.count()) {
        const before = await page.evaluate(() => ({ width: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar')?.getBoundingClientRect().width, topbar: document.querySelector('.topbar-main')?.getBoundingClientRect().width, main: document.querySelector('.main')?.getBoundingClientRect().width }));
        await opener.click();
        const modal = page.locator('.uim-modal:not([hidden])').last();
        await modal.waitFor({ state: 'visible' });
        const after = await page.evaluate(() => ({ width: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar')?.getBoundingClientRect().width, topbar: document.querySelector('.topbar-main')?.getBoundingClientRect().width, main: document.querySelector('.main')?.getBoundingClientRect().width }));
        check(Math.abs(before.width - after.width) <= 1 && Math.abs((before.sidebar || 0) - (after.sidebar || 0)) <= 1 && Math.abs((before.topbar || 0) - (after.topbar || 0)) <= 1 && Math.abs((before.main || 0) - (after.main || 0)) <= 1, name, width, 'modal open leaves shell geometry stable');
        check(await modal.evaluate(el => el.contains(document.activeElement)), name, width, 'modal initial focus');
        check(await modal.evaluate(el => {
          const panel = el.querySelector('.uim-modal-panel');
          const body = el.querySelector('.uim-modal-body, .document-modal') || panel;
          const rect = panel.getBoundingClientRect();
          return rect.left >= -2 && rect.right <= innerWidth + 2 && body.scrollWidth <= body.clientWidth + 2;
        }), name, width, 'modal overflow');
        check(await modal.locator('.uim-modal-title, .document-modal-title').evaluate(el => el.scrollWidth <= el.clientWidth + 2), name, width, 'clipped modal title');
        if (name === 'guest-review' || name === 'guest-delivery') {
          const labels = name === 'guest-review'
            ? ['Request summary', 'Imported request information', 'Review and approval', 'Verification and recipient confirmation', 'Activity and history']
            : ['Request summary', 'Imported request information', 'Fulfillment and delivery', 'Activity and history'];
          for (const label of labels) {
            check(await modal.getByText(label, { exact: true }).count() > 0, name, width, `guest modal section ${label}`);
          }
          // A tab must never open empty: the review tab exists only when the
          // signed-in officer has something to act on, the delivery tab only for
          // the authorized approver. Assert the whole set, not just presence.
          const tabSet = await modal.locator('.guest-request-modal-tabs [data-doc-tab]').evaluateAll(els => els.map(el => el.dataset.docTab));
          const coreTabs = ['summary', 'request', 'files', 'activity'];
          check(coreTabs.every(tab => tabSet.includes(tab)), name, width, 'guest modal always shows its core tabs');
          check(tabSet.includes('review') === (name === 'guest-review'), name, width, 'review tab appears only when a review action exists');
          check(tabSet.includes('delivery') === (name === 'guest-delivery'), name, width, 'delivery tab appears only for the authorized approver');
          check(await modal.locator('.guest-request-modal-panel[hidden]').count() === tabSet.length - 1, name, width, 'guest modal keeps exactly one panel visible');
          check(await modal.locator('.guest-summary-grid').count() === 1, name, width, 'guest summary grid');
          if (name === 'guest-delivery') {
            // The delivery controls live in a tab panel; select the tab the way
            // an approver would, then assert the authorized control is exposed.
            await page.waitForFunction(() => Boolean(window.UIMEditorTabs), null, { timeout: 5000 }).catch(() => {});
            const deliveryTab = modal.getByRole('tab', { name: 'Fulfillment & delivery', exact: true });
            check(await deliveryTab.count() === 1, name, width, 'guest delivery tab present');
            if (await deliveryTab.count()) await deliveryTab.click();
            check(await modal.getByRole('button', { name: 'Queue delivery', exact: true }).count() === 1, name, width, 'approved verified request exposes authorized delivery control');
            check(await modal.locator('select[name="document_id"] option').count() > 1, name, width, 'approved document choices populated');
          }
          const panel = modal.locator('.guest-request-modal');
          const measured = await panel.evaluate(el => ({ max: getComputedStyle(el).maxHeight, height: el.clientHeight, scroll: el.scrollHeight }));
          check(measured.max !== 'none' && measured.height <= 1000, name, width, 'guest modal bounded to viewport');
          const visiblePanel = modal.locator('.guest-request-modal-panel:not([hidden])').first();
          const panelBox = await visiblePanel.evaluate(el => ({ x: getComputedStyle(el).overflowX, y: getComputedStyle(el).overflowY, scrollW: el.scrollWidth, clientW: el.clientWidth }));
          check(panelBox.y === 'auto' && panelBox.x === 'hidden', name, width, 'guest panel is the vertical-only scroller');
          check(panelBox.scrollW <= panelBox.clientW + 2, name, width, 'guest panel has no horizontal scrollbar');
          if (measured.scroll > measured.height + 1) {
            await panel.evaluate(el => { el.scrollTop = el.scrollHeight; });
            check(await panel.evaluate(el => el.scrollTop > 0), name, width, 'guest modal internal scroll');
          }
        }
        // Tabbed dialogs (guest, document) keep inactive panels [hidden] and
        // browser visibility actions cannot reach them, so clear the value
        // directly before checking constraint validation — same control, same
        // assertion, independent of which tab is active.
        const emptyRequired = modal.locator('input[required]:not([type="hidden"]), textarea[required]').first();
        if (await emptyRequired.count()) {
          await emptyRequired.evaluate(el => { el.value = ''; });
          check(await emptyRequired.evaluate(el => !el.checkValidity()), name, width, 'required validation');
        }
        for (let i = 0; i < 35; i++) await page.keyboard.press('Tab');
        check(await modal.evaluate(el => el.contains(document.activeElement)), name, width, 'modal focus trap');
        await page.screenshot({ path: `${artifacts}/${name}-${width}-modal.png`, fullPage: true });
        await page.keyboard.press('Escape');
        check(!(await modal.isVisible()), name, width, 'Escape closes modal');
        check(await opener.evaluate(el => document.activeElement === el), name, width, 'focus restoration');
      }
      if (name === 'roster') {
        check(await page.locator('.roster-directory-card').count() > 0, name, width, 'roster directory card rendered');
        check(await page.getByText('Fictional roster member').count() === 1, name, width, 'roster member identity');
        const card = page.locator('.roster-directory-card').first();
        if (width < 768) {
          check(await card.locator('.roster-card-email').isVisible(), name, width, 'roster email visible');
          check(await card.locator('.roster-directory-committee .person-card-field-label').isVisible(), name, width, 'roster committee label visible');
          check(await card.locator('.roster-state').isVisible(), name, width, 'roster status visible');
        }
      }
      if (name === 'admin' || name === 'admin-search') {
        check(await page.getByText('Shortcuts', { exact: true }).count() === 0, name, width, 'dashboard shortcuts card removed');
        for (const destination of ['Site content', 'Committees', 'Members']) {
          check(await page.locator(`#appSidebar a[title="${destination}"]`).count() === 1, name, width, `sidebar destination remains: ${destination}`);
        }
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
