// Opt-in acceptance against an existing loopback app. No boot/reset/seed helpers.
// UIM_LOCAL_UI_CHECKS=1 node tests/browser/phase8-completion.mjs
import { chromium } from 'playwright';
import { mkdtemp, writeFile } from 'node:fs/promises';
import assert from 'node:assert/strict';

assert.equal(process.env.UIM_LOCAL_UI_CHECKS, '1');
const base = new URL(process.env.UIM_BASE_URL || 'http://127.0.0.1:8000');
assert.ok(['127.0.0.1', 'localhost'].includes(base.hostname));
const output = await mkdtemp('/tmp/opencode/phase8-private-');
const browser = await chromium.launch({ executablePath: process.env.UIM_CHROMIUM_PATH || '/usr/bin/chromium', headless: true });
const roles = [
  ['Demo Legacy Admin', 'admin', ['dashboard', 'analytics', 'requests', 'committee-requests', 'members', 'council-roster', 'administrators', 'committee-workflow-authorities', 'profile']],
  ['Demo Adviser', 'admin', ['dashboard', 'analytics', 'requests', 'committee-requests', 'members', 'council-roster', 'administrators', 'profile']],
  ['Demo President', 'admin', ['dashboard', 'analytics', 'requests', 'committee-requests', 'profile']],
  ['Demo CFIM Member', 'member', ['dashboard', 'requests', 'committee-requests', 'my-requests', 'profile', 'tasks']],
  ['Demo CFIM Facilitating Officer', 'member', ['dashboard', 'requests', 'committee-requests', 'my-requests', 'profile']],
];
const rows = [], errors = [], deniedWrites = [], auth = [];
const widths = [1440, 1024, 768, 390];
function check(row, name, result) { row.checks[name] = result; }
async function bounded(locator) {
  return locator.evaluate(el => { const r = el.getBoundingClientRect(); return r.left >= 0 && r.right <= innerWidth && r.top >= 0 && r.bottom <= innerHeight; });
}
try {
  for (const [name, family, sections] of roles) {
    if (process.env.UIM_PHASE8_ROLE && process.env.UIM_PHASE8_ROLE !== name) continue;
    const context = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1440, height: 1000 } });
    await context.route('**/*', route => {
      const request = route.request(), url = new URL(request.url());
      if (url.origin !== base.origin || url.pathname === '/') return route.abort();
      if (['GET', 'HEAD'].includes(request.method()) || (request.method() === 'POST' && url.pathname === '/demo-login')) return route.continue();
      deniedWrites.push({ role: name, method: request.method(), path: url.pathname });
      return route.abort();
    });
    const page = await context.newPage();
    page.on('pageerror', error => errors.push({ role: name, path: new URL(page.url()).pathname, message: error.message }));
    await page.goto(new URL('/login', base).href);
    if (family === 'admin' && name === 'Demo Legacy Admin') {
      for (const width of widths) {
        await page.setViewportSize({ width, height: 1000 });
        auth.push({ width, form: await page.locator('.institutional-form form').count(), csrf: await page.locator('.institutional-form input[name="_token"]').count(), columns: await page.locator('.institutional-login').evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length), overflow: await page.evaluate(() => document.documentElement.scrollWidth > innerWidth) });
        await page.screenshot({ path: `${output}/login-${width}.png` });
      }
    }
    const login = page.getByRole('button', { name: new RegExp(`^Sign in as ${name},`) });
    assert.equal(await login.count(), 1, `Existing demo account required: ${name}`);
    await login.click();
    await page.waitForURL(`**/${family}/dashboard`);
    const paths = sections.map(section => `/${family}/${section}`);
    paths.push('/notifications');
    if (name === 'Demo Legacy Admin') paths.push('/member/guest-requests');
    for (const width of widths) {
      await page.setViewportSize({ width, height: 1000 });
      for (const path of paths) {
        if (process.env.UIM_PHASE8_PATH && process.env.UIM_PHASE8_PATH !== path) continue;
        const row = { role: name, path, width, checks: {} };
        rows.push(row);
        try {
          const response = await page.goto(new URL(path, base).href);
          row.http = response.status();
          row.finalPath = new URL(page.url()).pathname;
          if (name === 'Demo Legacy Admin' && path === '/admin/committee-workflow-authorities') {
            check(row, 'superAdminOnly', row.http === 403);
            row.status = row.checks.superAdminOnly ? 'expected-denial' : 'fail';
            continue;
          }
          if (row.http !== 200 || row.finalPath !== path) { row.status = 'fail'; check(row, 'expectedPageResponse', false); continue; }
          await page.waitForTimeout(120);
          check(row, 'noPageOverflow', await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
          // Owner decision (11 November): only member Requests and Committee Requests carry a
          // page-scoped quick-action dial for their create actions; every other page stays FAB-free.
          if (!['/member/requests', '/member/committee-requests'].includes(path)) check(row, 'noQuickActions', await page.locator('[data-qa-root],.v25-fab').count() === 0);
          check(row, 'oneHeader', await page.locator('.page-head-editorial').count() === 1);
          check(row, 'noDecorativeBreadcrumbs', await page.locator('.editorial-crumbs,.editorial-header-icon').count() === 0);
          const filters = page.locator('[data-topbar-contextual] [data-filter-toggle]');
          row.filterCount = await filters.count();
          check(row, 'singleNavbarFilter', row.filterCount <= 1 && await page.locator('main [data-filter-toggle]').count() === 0);
          if (row.filterCount === 1) {
            await filters.click();
            const panel = page.locator('[data-filter-body]:visible');
            check(row, 'filterVisibleAndBounded', await panel.count() === 1 && await bounded(panel));
            await page.keyboard.press('Escape');
            check(row, 'filterEscapeFocus', await filters.evaluate(el => el === document.activeElement));
          }
          const help = page.locator('.page-head-editorial [data-info-trigger]');
          if (await help.count()) {
            await help.focus(); await page.keyboard.press('Enter');
            const panel = page.locator('.page-head-editorial [data-info-panel]:visible');
            check(row, 'headerHelpBounded', await panel.count() === 1 && await bounded(panel));
            await page.keyboard.press('Escape');
            check(row, 'headerHelpEscapeFocus', await help.evaluate(el => el === document.activeElement));
          }
          row.listToggles = await page.locator('[data-list-view-button]').count();
          for (const list of await page.locator('[data-list-view]').all()) {
            const buttons = list.locator('[data-list-view-button]');
            for (const button of await buttons.all()) {
              await button.click();
              const view = await button.getAttribute('data-list-view-button');
              check(row, `listView-${view}`, await button.getAttribute('aria-pressed') === 'true' && await list.locator('[data-list-view-button][aria-pressed="true"]').count() === 1);
            }
          }
          if (path === '/admin/analytics') {
            const tabs = page.locator('[data-editor-tab]');
            row.analyticsTabs = await tabs.count();
            for (const tab of await tabs.all()) {
              await tab.click();
              check(row, `analyticsPanel-${await tab.getAttribute('data-editor-tab')}`, await page.locator('[data-editor-panel]:visible').count() === 1);
            }
            await tabs.first().click();
            const table = page.locator('.metric-chart-table:visible').first();
            if (await table.count()) {
              await table.locator('summary').click();
              check(row, 'chartTableExclusive', await table.evaluate(el => [...el.parentElement.children].filter(child => child !== el).every(child => !child.getClientRects().length)));
              if ([390, 1440].includes(width)) await page.screenshot({ path: `${output}/${name.replaceAll(' ', '-')}-analytics-table-${width}.png` });
              await table.locator('summary').click();
              check(row, 'chartVisualRestored', await table.evaluate(el => [...el.parentElement.children].filter(child => child !== el).some(child => child.getClientRects().length)));
            }
          }
          const opener = page.locator('button[data-open-modal]:visible').first();
          if (await opener.count()) {
            const modalId = await opener.getAttribute('data-open-modal');
            row.modalId = modalId;
            await opener.click();
            const opened = page.locator(`[id="${modalId}"]`);
            await opened.waitFor({ state: 'visible', timeout: 3000 });
            check(row, 'availableModalOpens', await opened.isVisible());
            await page.keyboard.press('Tab');
            check(row, 'modalFocusContained', await opened.evaluate(el => el.contains(document.activeElement)));
            await page.keyboard.press('Escape');
            check(row, 'modalEscapeFocus', await opener.evaluate(el => el === document.activeElement));
          }
          const bell = page.locator('#notifBtn');
          if (await bell.count()) {
            await bell.click(); check(row, 'bellAvailable', await page.locator('#notifPanel').isVisible());
            await page.keyboard.press('Escape');
          }
          if (width === 390) {
            const toggle = page.locator('#sidebarToggle');
            if (await toggle.count()) {
              await toggle.click();
              check(row, 'mobileSidebarAvailable', await page.locator('#appSidebar').evaluate(el => el.getBoundingClientRect().left >= -1));
              await page.keyboard.press('Escape');
            }
          }
          const profile = page.locator('#profileBtn');
          await profile.click();
          const logout = page.locator('#profileLogout');
          await logout.click();
          const modal = page.locator('#uimConfirmModal.is-open');
          await modal.waitFor();
          check(row, 'focusedLogout', await modal.getAttribute('data-presentation') === 'focused-logout');
          await page.keyboard.press('Escape');
          check(row, 'logoutCancelled', await page.locator('#uimConfirmModal.is-open').count() === 0);
          if (name === 'Demo Legacy Admin' && path === '/admin/members') {
            await page.goto(new URL('/admin/members?q=Demo+CFIM+Member', base).href);
            const edit = page.locator('a[href*="/admin/members/"][href$="/edit"]:visible').first();
            assert.ok(await edit.count(), 'Existing member required for local-only assignment UI checks');
            await edit.click();
            const editor = page.locator('#memberModal');
            await editor.waitFor({ state: 'visible' });
            const list = editor.locator('#memberAssignments');
            const persisted = list.locator('[data-assignment-persisted="true"]').first();
            assert.ok(await persisted.count(), 'Existing assignment required for undo check');
            const remove = persisted.locator('[data-remove-assignment]');
            await remove.click();
            check(row, 'assignmentPendingVisible', await persisted.locator('[role="status"]').isVisible());
            check(row, 'assignmentExcludedWhilePending', await persisted.locator('select,input').evaluateAll(controls => controls.every(control => control.disabled)));
            await remove.click();
            check(row, 'assignmentUndo', await persisted.locator('select').first().isEnabled() && !await persisted.locator('[role="status"]').isVisible());
            const add = editor.locator('#addMemberAssignment');
            await add.click();
            const firstIndex = Number(await list.locator('[data-assignment-row]').last().getAttribute('data-assignment-index'));
            await list.locator('[data-assignment-row]').last().locator('[data-remove-assignment]').click();
            await add.click();
            check(row, 'assignmentMonotonicIndex', Number(await list.locator('[data-assignment-row]').last().getAttribute('data-assignment-index')) > firstIndex);
            await list.locator('[data-assignment-persisted="false"] [data-remove-assignment]').last().click();
            for (const button of await list.locator('[data-assignment-persisted="true"] [data-remove-assignment]').all()) await button.click();
            check(row, 'assignmentRemoveAllLocal', await list.locator('select:enabled').count() === 0);
            if ([390, 1440].includes(width)) await page.screenshot({ path: `${output}/assignment-pending-${width}.png` });
            await page.keyboard.press('Escape');
          }
          if ([390, 1440].includes(width)) await page.screenshot({ path: `${output}/${name.replaceAll(' ', '-')}-${path.replaceAll('/', '_')}-${width}.png` });
          row.status = Object.values(row.checks).every(Boolean) ? 'pass' : 'fail';
        } catch (error) { row.status = 'error'; row.error = error.message.split('\n')[0]; }
      }
    }
    await context.close();
  }
} finally {
  await writeFile(`${output}/results.json`, JSON.stringify({ rows, auth, errors, deniedWrites }, null, 2));
  await browser.close();
}
const failures = rows.filter(row => ['fail', 'error'].includes(row.status));
console.log(JSON.stringify({ output, rows: rows.length, failures: failures.map(row => ({ role: row.role, path: row.path, width: row.width, checks: Object.entries(row.checks).filter(([,value]) => !value).map(([name]) => name), error: row.error })), accessReview: rows.filter(row => row.status === 'role-access-review').map(row => ({role:row.role,path:row.path,http:row.http})), pageErrors: errors, deniedWrites }));
process.exitCode = failures.length || errors.length || deniedWrites.length ? 1 : 0;
