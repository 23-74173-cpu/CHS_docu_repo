// Opt-in, read-only UI checks against an existing LOCAL app. No bootApp/reset/seed.
// UIM_LOCAL_UI_CHECKS=1 UIM_CHROMIUM_PATH=/usr/bin/chromium node tests/browser/documents-style-audit.mjs
// Member checks additionally require a fresh read-only personal-root preflight and
// UIM_AUDIT_MEMBER_ROOT_CONFIRMED=1; member GETs can otherwise provision that root.
import assert from 'node:assert/strict';
import { mkdtemp, writeFile, readFile } from 'node:fs/promises';
import path from 'node:path';
import { chromium } from 'playwright';

assert.equal(process.env.UIM_LOCAL_UI_CHECKS, '1', 'Explicit local authentication/UI approval required.');
const base = new URL(process.env.UIM_BASE_URL || 'http://127.0.0.1:8000');
assert.ok(['localhost', '127.0.0.1'].includes(base.hostname), 'Local target only.');
const evidence = await mkdtemp(path.join(process.env.UIM_QA_EVIDENCE_DIR || '/tmp/opencode', 'documents-live-style-'));
const browser = await chromium.launch({ executablePath: process.env.UIM_CHROMIUM_PATH || undefined, headless: true });
const widths = [320, 390, 768, 900, 901, 1024, 1440, 2048];
const roles = [['Demo Legacy Admin, Legacy Admin', 'admin']];
if (process.env.UIM_AUDIT_MEMBER_ROOT_CONFIRMED === '1') roles.push(['Demo CFIM Member, Member', 'member']);
const report = [];

async function noOverflow(page, label) {
  assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, label);
}
async function fitted(page, selector) {
  await page.waitForFunction(selector => {
    const panel = document.querySelector(selector);
    if (!panel || !panel.getClientRects().length) return false;
    const r = panel.getBoundingClientRect();
    return panel.style.left && r.left >= 0 && r.right <= innerWidth && r.top >= 0 && r.bottom <= innerHeight;
  }, selector);
}

async function ellipsisStates(page, selector) {
  const trigger = page.locator(selector).first();
  if (!await trigger.count()) return;
  const background = color => page.waitForFunction(({ selector, color }) => getComputedStyle(document.querySelector(selector)).backgroundColor === color, { selector, color });
  await trigger.hover();
  await background(selector === '[data-actions-menu]>summary' ? 'rgba(0, 0, 0, 0)' : 'rgb(234, 242, 236)');
  await page.mouse.down();
  await background('rgb(234, 242, 236)');
  await page.mouse.up();
  await page.waitForFunction(selector => document.querySelector(selector).parentElement.open, selector);
  await page.mouse.move(0, 0);
  await background('rgb(234, 242, 236)');
  await page.keyboard.press('Escape');
  await background('rgba(0, 0, 0, 0)');
  await trigger.focus();
  await page.keyboard.press('ArrowDown');
  await page.keyboard.press('Escape');
  assert.equal(await trigger.evaluate(el => getComputedStyle(el).outlineStyle), 'solid');
}

try {
  for (const [name, family] of roles) {
    const context = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1440, height: 1000 } });
    const errors = [], blocked = [];
    await context.route('**/*', route => {
      const request = route.request(), url = new URL(request.url());
      // Render the exact root reference locally without a second server.
      if (url.origin === base.origin && url.pathname === '/__documents-reference') {
        return readFile(new URL('../../uim-documents-workspace-only.html', import.meta.url), 'utf8')
          .then(body => route.fulfill({ contentType: 'text/html', body }));
      }
      if (url.origin !== base.origin) return route.abort();
      if (['GET', 'HEAD'].includes(request.method()) || url.pathname === '/demo-login') return route.continue();
      blocked.push(`${request.method()} ${url.pathname}`);
      return route.abort();
    });
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(new URL('/login', base).href);
    await page.getByRole('button', { name: `Sign in as ${name}`, exact: true }).click();
    await page.waitForURL(`**/${family}/dashboard`);
    const entry = { role: family, views: [], crossFolder: [], portal: [], errors, blocked };

    for (const width of widths) {
      await page.setViewportSize({ width, height: 1000 });
      for (const view of ['grid', 'list']) {
        const response = await page.goto(new URL(`/${family}/documents?view=${view}`, base).href);
        assert.equal(response.status(), 200);
        await page.waitForFunction(() => document.querySelector('[data-folder-workspace]')?.dataset.explorerReady === '1');
        await noOverflow(page, `${family} ${view} ${width}`);
        assert.deepEqual(await page.locator('[data-docs-place]').evaluateAll(items => items.map(item => item.dataset.docsPlace)), ['home', 'recent', 'starred', 'shared', 'trash']);
        for (const place of ['recent', 'starred']) {
          const unavailable = page.locator(`[data-docs-place="${place}"]`);
          assert.equal(await unavailable.getAttribute('aria-disabled'), 'true');
          assert.equal(await unavailable.getAttribute('href'), null);
          assert.match(await unavailable.innerText(), /Unavailable/);
          if (width === 1440) {
            await unavailable.hover();
            assert.equal(await unavailable.evaluate(el => getComputedStyle(el).backgroundColor), 'rgba(0, 0, 0, 0)', 'Unavailable navigation has no actionable hover');
          }
        }
        assert.equal(await page.locator('[data-docs-place="home"]').getAttribute('aria-current'), 'page');
        assert.equal(await page.locator('.topbar-brand img').isVisible(), true, 'Brand seal remains visible on mobile');
        assert.equal(await page.locator('.layout--workspace .workspace-wrap').count(), 1);
        assert.equal(await page.locator('.docs-grid,.docs-list').count(), 1, 'One server-selected representation');
        assert.equal(await page.locator('.docs-card.document-card,.docs-card.folder-card').count(), 0);
        assert.equal(await page.locator('.docs-content').evaluate(el => getComputedStyle(el).overflow), 'visible');
        const geometry = await page.locator('.docs-card').evaluateAll(cards => cards.map(el => {
          const r = el.getBoundingClientRect(), s = getComputedStyle(el);
          return { folder: el.matches('.docs-card--folder'), width: r.width, height: r.height, display: s.display, inheritedGridRows: s.gridTemplateRows };
        }));
        for (const card of geometry) {
          assert.ok(card.width >= 188, 'Sensible minimum width');
          assert.ok(card.height >= (card.folder ? 118 : 172), 'Compact minimum, with room for real metadata');
          assert.equal(card.inheritedGridRows, 'none', 'No legacy 5rem icon grid rows');
        }
        if (view === 'grid') {
          const titles = await page.locator('.docs-card-name').evaluateAll(nodes => nodes.map(el => {
            const s = getComputedStyle(el); return { clamp: s.webkitLineClamp, wrap: s.overflowWrap };
          }));
          assert.ok(titles.every(t => t.clamp === '2' && t.wrap === 'normal'));
          const content = await page.locator('.docs-content').boundingBox();
          assert.ok(content.width <= 1396);
          assert.ok(await page.locator('.docs-card-badges .status-badge').count() >= await page.locator('.docs-card--file').count());
          assert.equal(await page.locator('.docs-card-badges').evaluateAll(nodes => nodes.every(el => el.getBoundingClientRect().bottom <= el.closest('.docs-card').getBoundingClientRect().bottom - 10)), true, 'Metadata remains inside compact cards');
        }
        if (width < 900) {
          await page.locator('[data-open-folder-locations]').click();
          assert.equal(await page.locator('#folderLocations').getAttribute('role'), 'dialog');
          for (const place of ['home', 'recent', 'starred', 'shared', 'trash']) assert.equal(await page.locator(`[data-docs-place="${place}"]`).isVisible(), true);
          if (width === 390 && view === 'grid') await page.screenshot({ path: `${evidence}/${family}-sidebar-mobile.png` });
          await page.keyboard.press('Escape');
          assert.equal(await page.locator('[data-open-folder-locations]').evaluate(el => el === document.activeElement), true);
        }
        const actions = page.locator('[data-actions-menu]>summary');
        await actions.focus();
        await page.keyboard.press('ArrowDown');
        await fitted(page, '[data-actions-menu]>.explorer-menu-popover');
        await page.keyboard.press('Escape');
        assert.equal(await actions.evaluate(el => el === document.activeElement), true);
        await page.locator('[data-document-filter-trigger]').click();
        assert.equal(await page.locator('[data-document-filter-trigger]').innerText(), '');
        assert.equal(await page.locator('[data-view-menu]>summary').isVisible(), false);
        const filterBox = await page.locator('[data-document-filter-trigger]').boundingBox();
        const bellBox = await page.locator('#notifBtn').boundingBox();
        assert.ok(filterBox.x < bellBox.x && Math.abs(filterBox.y - bellBox.y) < 4, 'Icon-only filter sits immediately before the bell');
        await fitted(page, '[data-view-menu]>.explorer-menu-popover');
        assert.ok(await page.locator('[data-document-filter]').count() > 0);
        await page.keyboard.press('Escape');
        await page.locator('[data-document-filter-trigger]').focus();
        await page.keyboard.press('ArrowDown');
        await fitted(page, '[data-view-menu]>.explorer-menu-popover');
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('[data-document-filter-trigger]').evaluate(el => el === document.activeElement), true);
        if (width === 1440) {
          for (const selector of ['.docs-card--folder .document-item-menu>summary', '.docs-card--file .document-item-menu>summary', '.docs-list__row .document-item-menu>summary', '[data-actions-menu]>summary']) {
            await ellipsisStates(page, selector);
          }
        }
        if ([390, 768, 1024, 1440, 2048].includes(width)) await page.screenshot({ path: `${evidence}/${family}-${view}-${width}.png` });
        entry.views.push({ width, view, geometry });
      }
    }

    // The browser clicks the actual view controls and follows the resulting GETs.
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto(new URL(`/${family}/documents?view=grid`, base).href);
    await page.locator('button[data-document-view="list"]').click();
    await page.waitForURL('**/*view=list*');
    await page.locator('.docs-list').waitFor();
    await page.locator('button[data-document-view="grid"]').click();
    await page.waitForURL('**/*view=grid*');
    await page.locator('.docs-grid').waitFor();
    await page.waitForFunction(() => document.querySelector('[data-folder-workspace]')?.dataset.explorerReady === '1');
    await page.locator('[data-document-filter-trigger]').click();
    const typeSelect = page.locator('[data-document-filter] select[name="type"]');
    const type = await typeSelect.locator('option').evaluateAll(options => options.find(option => option.value)?.value);
    if (type) {
      const [response] = await Promise.all([
        page.waitForResponse(response => {
          const url = new URL(response.url());
          return url.pathname === `/${family}/documents` && url.searchParams.get('type') === type;
        }),
        typeSelect.selectOption(type),
      ]);
      assert.equal(response.status(), 200);
      await page.waitForURL(url => url.searchParams.get('type') === type);
    }
    await page.goto(new URL(`/${family}/documents?view=grid`, base).href);
    await page.locator('[data-actions-menu]>summary').click();
    await page.locator('[data-select-all]').click();
    assert.ok(await page.locator('[data-selection-count]').isVisible());
    for (const width of [390, 768, 1024, 1440]) {
      await page.setViewportSize({ width, height: 1000 });
      assert.equal(await page.locator('[data-explorer-selection]').evaluate(bar => {
        const bounds = bar.getBoundingClientRect();
        return [...bar.children].every(child => {
          const box = child.getBoundingClientRect();
          return box.top >= bounds.top && box.bottom <= bounds.bottom && box.left >= bounds.left && box.right <= bounds.right;
        });
      }), true, 'Selection count/actions stay inside the non-shrinking bar');
      await noOverflow(page, `Selection bar ${width}`);
      await page.screenshot({ path: `${evidence}/${family}-selection-${width}.png` });
    }
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.locator('[data-selection-clear]').click();

    const folder = page.locator('.docs-folder-link').first();
    if (await folder.count()) {
      await page.locator('.docs-card--folder .document-item-menu>summary').first().click();
      const [folderResponse] = await Promise.all([
        page.waitForResponse(response => new URL(response.url()).pathname.endsWith('/info')),
        page.locator('.docs-card--folder [data-folder-info="true"]').first().click(),
      ]);
      assert.equal(folderResponse.status(), 200);
      await page.locator('#folderInfoModal.is-open').waitFor();
      await page.locator('[data-folder-info-details] dd').first().waitFor();
      await page.screenshot({ path: `${evidence}/${family}-folder-information.png` });
      await page.keyboard.press('Escape');
      await folder.click();
      await page.waitForURL('**/*folder=*');
      await page.locator('.folder-breadcrumbs-list [aria-current="page"]').waitFor();
    }
    await page.goto(new URL(`/${family}/documents?view=grid`, base).href);
    const file = page.locator('[data-explorer-item]').first();
    if (await file.count()) {
      await file.focus(); await page.keyboard.press('Enter');
      await page.locator('.document-modal-panel').filter({ visible: true }).waitFor();
      await page.screenshot({ path: `${evidence}/${family}-document-information.png` });
      await page.keyboard.press('Escape');
    }
    // Search is a read-only GET; confirm an empty result and search close recovery.
    await page.locator('[data-open-document-search]').click();
    await page.locator('[data-document-search] input[type="search"]').fill('no-such-document-uim-style-audit');
    await page.waitForFunction(() => document.querySelector('[data-document-results]')?.dataset.filtered === 'true');
    await noOverflow(page, 'Search result');

    // Primary navigation uses existing permission-scoped GET destinations only.
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto(new URL(`/${family}/documents?view=grid`, base).href);
    const sharedLink = page.locator('a[data-docs-place="shared"]');
    if (await sharedLink.count()) {
      const sharedUrl = await sharedLink.getAttribute('href');
      const previousUrl = page.url();
      await sharedLink.click();
      await page.waitForURL(sharedUrl);
      assert.equal(await page.locator('[data-docs-place="shared"]').getAttribute('aria-current'), 'page');
      assert.equal(await page.locator('[data-docs-place][aria-current="page"]').count(), 1);
      assert.ok(await page.locator('.docs-nav-caption', { hasText: 'Committee folders' }).count());
      await page.screenshot({ path: `${evidence}/${family}-shared-navigation.png` });
      await page.goBack();
      await page.waitForURL(previousUrl);
      assert.equal(await page.locator('[data-docs-place="home"]').getAttribute('aria-current'), 'page');
      await page.goForward();
      await page.waitForURL(sharedUrl);
      assert.equal(await page.locator('[data-docs-place="shared"]').getAttribute('aria-current'), 'page');
      await page.locator('[data-docs-place="home"]').click();
      await page.waitForFunction(() => document.querySelector('[data-docs-place="home"]')?.getAttribute('aria-current') === 'page');
      assert.equal(new URL(page.url()).searchParams.has('archived'), false);
      assert.equal(new URL(page.url()).searchParams.has('tab'), false);
    }
    if (family === 'admin') {
      await page.locator('[data-docs-place="trash"]').click();
      await page.waitForURL(url => url.searchParams.get('archived') === '1');
      assert.equal(await page.locator('[data-docs-place="trash"]').getAttribute('aria-current'), 'page');
      assert.equal(await page.locator('[data-docs-place][aria-current="page"]').count(), 1);
      await page.screenshot({ path: `${evidence}/admin-trash-navigation.png` });
      await page.locator('[data-docs-place="home"]').click();
      await page.waitForFunction(() => document.querySelector('[data-docs-place="home"]')?.getAttribute('aria-current') === 'page');
      assert.equal(new URL(page.url()).searchParams.has('archived'), false);
    } else {
      assert.equal(await page.locator('[data-docs-place="trash"]').getAttribute('aria-disabled'), 'true');
    }

    if (family === 'member') {
      for (const tab of ['shared', 'queue']) {
        for (const width of [390, 1440]) {
          await page.setViewportSize({ width, height: 1000 });
          const response = await page.goto(new URL(`/member/documents?tab=${tab}&view=grid`, base).href);
          assert.equal(response.status(), 200);
          await noOverflow(page, `${tab} ${width}`);
          await page.waitForFunction(() => Boolean(window.UIMDocumentFilter));
          const summary = page.locator('.document-item-menu>summary').first();
          if (await summary.count()) {
            await summary.focus(); await page.keyboard.press('ArrowDown');
            await fitted(page, '.document-item-menu[open]>.document-item-menu-popover');
            await page.keyboard.press('Escape');
            assert.equal(await summary.evaluate(el => el === document.activeElement), true);
          }
          await page.screenshot({ path: `${evidence}/member-${tab}-${width}.png` });
          entry.crossFolder.push({ tab, width, menus: await summary.count() });
        }
      }
    }
    if (family === 'admin') {
      for (const section of ['dashboard', 'analytics', 'requests', 'members']) {
        for (const width of [390, 1440]) {
          await page.setViewportSize({ width, height: 1000 });
          const response = await page.goto(new URL(`/admin/${section}`, base).href);
          assert.equal(response.status(), 200);
          await noOverflow(page, `${section} ${width}`);
          assert.equal(await page.locator('.layout--workspace').count(), 0);
          assert.equal(await page.locator('main.admin-wrap').count(), 1);
          assert.equal(await page.locator('link[href*="documents-workspace-v2.css"]').count(), 0);
          await page.screenshot({ path: `${evidence}/portal-${section}-${width}.png` });
          entry.portal.push({ section, width });
        }
      }
    }
    for (const width of [390, 768, 1440, 2048]) {
      await page.setViewportSize({ width, height: 1000 });
      await page.goto(new URL('/__documents-reference', base).href);
      await page.screenshot({ path: `${evidence}/reference-${width}.png` });
    }
    assert.deepEqual(errors, []);
    assert.deepEqual(blocked, []);
    report.push(entry);
    await context.close();
  }
  await writeFile(`${evidence}/results.json`, JSON.stringify(report, null, 2));
  console.log(JSON.stringify({ passed: true, roles: report.length, views: report.reduce((n, r) => n + r.views.length, 0), evidence }));
} finally { await browser.close(); }
