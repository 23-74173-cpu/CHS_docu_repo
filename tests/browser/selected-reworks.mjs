// Opt-in local UI audit. No bootApp, resets, seeds, credentials or content writes.
import assert from 'node:assert/strict';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { chromium } from 'playwright';

assert.equal(process.env.UIM_SELECTED_BROWSER_APPROVED, '1', 'Approve existing local demo session writes before this audit.');
const base = process.env.UIM_SELECTED_BASE_URL || 'http://127.0.0.1:8000';
assert.equal(new URL(base).hostname, '127.0.0.1', 'Local-only audit.');
const output = mkdtempSync('/tmp/opencode/selected-reworks-');
const browser = await chromium.launch({ executablePath: '/usr/bin/chromium', headless: true });
const errors = [], measurements = [], views = [];
const widths = [390, 768, 1024, 1440];
async function compare(label, actual, reference, keys) {
    const inspect = (node, properties) => Object.fromEntries(properties.map(key => [key, getComputedStyle(node)[key]]));
    const a = await actual.evaluate(inspect, keys), r = await reference.evaluate(inspect, keys);
    for (const key of keys) {
        measurements.push({ label, key, actual: a[key], reference: r[key] });
        assert.equal(a[key], r[key], `${label}: ${key}`);
    }
}
async function bounded(page, element) {
    assert.ok(await element.evaluate(node => {
        const r = node.getBoundingClientRect();
        return r.left >= 0 && r.top >= 0 && r.right <= innerWidth && r.bottom <= innerHeight;
    }));
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
}
try {
    const reference = await browser.newPage({ reducedMotion: 'reduce' });
    await reference.goto(new URL('../../uim-selected-three-reworks.html', import.meta.url).href);
    const context = await browser.newContext({ reducedMotion: 'reduce' });
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(`${base}/login`);
    assert.equal(await page.locator('.institutional-form form').count(), 1, 'One real credential form');
    assert.equal(await page.locator('[data-qa-root]').count(), 0);
    assert.equal(await page.locator('.institutional-form input[name="_token"]').count(), 1);
    for (const form of await page.locator('.institutional-test-accounts form').all()) {
        assert.equal(await form.getAttribute('method'), 'POST');
        assert.equal(await form.getAttribute('action'), `${base}/demo-login`);
        assert.equal(await form.locator('input[name="_token"]').count(), 1);
    }
    assert.equal(await page.locator('.institutional-google').getAttribute('href'), `${base}/auth/google/redirect`);
    for (const width of widths) {
        await page.setViewportSize({ width, height: 900 });
        await reference.setViewportSize({ width, height: 900 });
        await reference.locator('[data-tab="login"]').click();
        await compare(`login/${width}/title`, page.locator('#login-title'), reference.locator('.form-shell h2'), ['fontFamily', 'fontSize', 'fontWeight', 'letterSpacing', 'lineHeight']);
        await compare(`login/${width}/panel`, page.locator('.institutional-visual'), reference.locator('.visual-side'), ['backgroundImage', 'padding', 'minHeight']);
        await compare(`login/${width}/submit`, page.locator('.institutional-primary'), reference.locator('.primary'), ['fontSize', 'fontWeight', 'lineHeight', 'padding', 'borderRadius', 'backgroundColor', 'color']);
        await compare(`login/${width}/google`, page.locator('.institutional-google'), reference.locator('.google'), ['fontSize', 'fontWeight', 'lineHeight', 'padding', 'borderRadius', 'color']);
        const columns = await page.locator('.institutional-login').evaluate(node => getComputedStyle(node).gridTemplateColumns.split(' ').length);
        assert.equal(columns, width <= 800 ? 1 : 2);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        await page.locator('#password').fill('visibility-check-only');
        await page.getByRole('button', { name: 'Show password', exact: true }).click();
        assert.equal(await page.locator('#password').getAttribute('type'), 'text');
        assert.equal(await page.locator('#toggle-password').getAttribute('aria-pressed'), 'true');
        await page.getByRole('button', { name: 'Hide password', exact: true }).click();
        await page.locator('#password').fill('');
        await page.screenshot({ path: `${output}/login-${width}.png`, fullPage: true });
        await reference.locator('.login-stage').screenshot({ path: `${output}/reference-login-${width}.png` });
        views.push(`login/${width}`);
    }
    // Validation-only request: empty required fields never reach authentication.
    let token = await page.locator('.institutional-form input[name="_token"]').inputValue();
    const invalid = await context.request.post(`${base}/login`, { form: { _token: token, email: '', password: '' } });
    assert.equal(invalid.status(), 200);
    await page.goto(`${base}/login`);
    // The request client follows the redirect, consuming flash data; check its HTML.
    assert.match(await invalid.text(), /role="alert"/);

    for (const [role, email, paths] of [
        ['admin', 'demo.adviser@example.test', ['/admin/dashboard', '/admin/analytics', '/admin/members']],
        ['member', 'demo.cfim.member@example.test', ['/member/dashboard', '/member/my-requests', '/member/profile']],
    ]) {
        const roleContext = await browser.newContext({ reducedMotion: 'reduce' });
        const rolePage = await roleContext.newPage();
        rolePage.on('pageerror', error => errors.push(error.message));
        await rolePage.goto(`${base}/login`);
        token = await rolePage.locator('.institutional-form input[name="_token"]').inputValue();
        // Existing local-only endpoint for previously approved test sessions;
        // it is NOT rendered or integrated into the production UI.
        const login = await roleContext.request.post(`${base}/demo-login`, { form: { _token: token, email } });
        assert.equal(login.status(), 200, 'Existing local test account must be available; do not seed.');
        for (const width of widths) {
            await rolePage.setViewportSize({ width, height: 900 });
            await reference.setViewportSize({ width, height: 900 });
            for (const path of paths) {
                assert.equal((await rolePage.goto(base + path)).status(), 200);
                await rolePage.waitForTimeout(250);
                const header = rolePage.locator('.page-head-editorial');
                assert.equal(await header.count(), 1);
                await reference.locator('[data-tab="header"]').click();
                // Client simplification supersedes the reference's breadcrumb,
                // decorative icon and fixed-height stack; retain its card chrome.
                await compare(`${path}/${width}/header`, header, reference.locator('.header'), ['padding', 'borderRadius', 'borderWidth', 'backgroundColor', 'boxShadow']);
                assert.equal(await header.locator('.editorial-crumbs,.editorial-header-icon').count(), 0);
                assert.equal(await header.evaluate(node => getComputedStyle(node).minHeight), '0px');
                await compare(`${path}/${width}/title`, header.locator('h1'), reference.locator('.header h2'), ['fontFamily', 'fontSize', 'fontWeight', 'letterSpacing', 'lineHeight']);
                await bounded(rolePage, header);
                const help = header.locator('[data-info-trigger]');
                await help.focus(); await rolePage.keyboard.press('Enter');
                assert.equal(await header.locator('[data-info-panel]').isVisible(), true);
                await bounded(rolePage, header.locator('[data-info-panel]'));
                await rolePage.keyboard.press('Escape');
                assert.equal(await help.evaluate(node => document.activeElement === node), true);
                assert.equal(await header.locator('[data-filter-toggle], [data-topbar-control]').count(), 0);
                assert.equal(await rolePage.locator('main [data-filter-toggle],[data-qa-root]').count(), 0);
                const filter = rolePage.locator('[data-topbar-contextual] [data-filter-toggle]');
                if (await filter.count()) {
                    await filter.click();
                    await bounded(rolePage, rolePage.locator('[data-filter-body]'));
                    await rolePage.keyboard.press('Escape');
                }
                if (path.endsWith('dashboard')) {
                    await rolePage.screenshot({ path: `${output}/${role}-header-${width}.png` });
                    await reference.locator('.header').screenshot({ path: `${output}/reference-header-${width}.png` });
                }
                views.push(`${path}/${width}`);
            }
            // Confirm the REAL form would submit the REAL route; intercept the
            // final POST so this visual audit does not terminate any session.
            let logoutPosts = 0;
            const logoutPath = `/${role}/logout`;
            await rolePage.route(`**${logoutPath}`, async route => {
                assert.equal(route.request().method(), 'POST');
                assert.ok(new URLSearchParams(route.request().postData()).get('_token'));
                logoutPosts++;
                await route.fulfill({ status: 204 });
            });
            const openLogout = async () => {
                await rolePage.locator('#profileBtn').click();
                await rolePage.locator('#profileLogout').click();
                await rolePage.locator('#uimConfirmGo').waitFor({ state: 'visible' });
                await rolePage.waitForTimeout(50);
            };
            await openLogout();
            const modal = rolePage.locator('#uimConfirmModal');
            assert.equal(await modal.getAttribute('data-presentation'), 'focused-logout');
            assert.equal(await modal.locator('.uim-modal-backdrop').evaluate(node => getComputedStyle(node).backgroundColor), 'rgba(24, 24, 24, 0.65)');
            await bounded(rolePage, modal.locator('.uim-confirm-panel'));
            await reference.locator('[data-tab="modal"]').click();
            await reference.locator('#openModal').click();
            await compare(`logout/${width}`, modal.locator('.uim-confirm-panel'), reference.locator('.dialog'), ['padding', 'borderRadius', 'backgroundColor', 'boxShadow']);
            await reference.locator('.dialog').screenshot({ path: `${output}/reference-logout-${width}.png` });
            await reference.locator('#cancelLogout').click();
            assert.equal(await rolePage.locator('#uimConfirmGo').evaluate(node => node.nextElementSibling.id), 'uimConfirmCancel');
            assert.equal(await rolePage.locator('#uimConfirmGo').evaluate(node => document.activeElement === node), true);
            await rolePage.keyboard.press('Tab');
            assert.equal(await rolePage.locator('#uimConfirmCancel').evaluate(node => document.activeElement === node), true);
            await rolePage.keyboard.press('Tab');
            assert.equal(await modal.locator('.uim-confirm-close').evaluate(node => document.activeElement === node), true);
            await rolePage.screenshot({ path: `${output}/${role}-logout-${width}.png` });
            await rolePage.keyboard.press('Escape');
            assert.equal(await modal.isVisible(), false);
            assert.equal(logoutPosts, 0);
            assert.ok(await rolePage.evaluate(() => ['profileLogout', 'profileBtn'].includes(document.activeElement.id)));
            await rolePage.locator('#profileBtn').click();
            // Start the next cycle from a closed account menu.
            await rolePage.keyboard.press('Escape');
            await openLogout();
            await rolePage.locator('#uimConfirmCancel').click();
            assert.equal(logoutPosts, 0, 'Cancel never submits');
            // Use native sidebar form as well, without opening a drawer.
            await rolePage.evaluate(() => document.querySelector('form[data-confirm][id]').requestSubmit());
            await rolePage.locator('#uimConfirmGo').click();
            await rolePage.waitForTimeout(150);
            assert.equal(logoutPosts, 1, 'Only explicit confirmation produces the logout POST');
            await rolePage.unroute(`**${logoutPath}`);
            // A different confirmation must not inherit the logout design/order.
            await rolePage.evaluate(() => window.UIMConfirm.open(document.querySelector('#profileBtn'), { title: 'Delete?', action: 'Delete', icon: 'delete', variant: 'danger' }));
            assert.equal(await modal.getAttribute('data-presentation'), 'default');
            assert.equal(await rolePage.locator('#uimConfirmCancel').evaluate(node => node.nextElementSibling.id), 'uimConfirmGo');
            await rolePage.keyboard.press('Escape');
        }
        await roleContext.close();
    }
    assert.deepEqual(errors, []);
    writeFileSync(`${output}/report.json`, JSON.stringify({ views, measurements, errors }, null, 2));
    console.log(JSON.stringify({ output, views: views.length, measuredProperties: measurements.length, errors }, null, 2));
} finally {
    await browser.close();
}
