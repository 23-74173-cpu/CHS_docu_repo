// Read-only browser comparison. Explicit session-write approval is required.
import assert from 'node:assert/strict';
import { chromium } from 'playwright';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

assert.equal(process.env.UIM_V26_BROWSER_APPROVED, '1', 'Authorize local demo login/session writes before running this comparison.');
const base = process.env.UIM_V26_BASE_URL || 'http://127.0.0.1:8000';
assert.equal(new URL(base).hostname, '127.0.0.1', 'Local-only browser check.');
const output = mkdtempSync('/tmp/opencode/v26-parity-');
const browser = await chromium.launch({ executablePath: '/usr/bin/chromium', headless: true });
const context = await browser.newContext({ reducedMotion: 'reduce' });
const reference = await context.newPage();
const headerReference = await context.newPage();
const page = await context.newPage();
const failures = [], checks = [], errors = [];
page.on('pageerror', error => errors.push(error.message));

async function style(element, properties) {
    return element.evaluate((node, keys) => Object.fromEntries(keys.map(key => [key, getComputedStyle(node)[key]])), properties);
}
async function compare(label, actual, expected, properties) {
    const a = await style(actual, properties), e = await style(expected, properties);
    for (const key of properties) {
        checks.push({ label, property: key, actual: a[key], reference: e[key] });
        if (a[key] !== e[key]) failures.push({ label, property: key, actual: a[key], reference: e[key] });
    }
}
try {
    await reference.goto(new URL('../../uim-quiet-elevation-unified-v26.html', import.meta.url).href);
    await headerReference.goto(new URL('../../uim-selected-three-reworks.html', import.meta.url).href);
    await page.goto(`${base}/login`);
    const token = await page.locator('.institutional-form input[name="_token"]').inputValue();
    const login = await context.request.post(`${base}/demo-login`, { form: { _token: token, email: 'demo.adviser@example.test' } });
    assert.equal(login.status(), 200, 'Existing local test account required; do not seed.');
    await page.goto(`${base}/admin/dashboard`);
    for (const width of [390, 768, 899, 900, 901, 1024, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        await reference.setViewportSize({ width, height: 900 });
        await headerReference.setViewportSize({ width, height: 900 });
        for (const [section, path] of [['dashboard', 'dashboard'], ['analytics', 'analytics'], ['committee-requests', 'committee-requests']]) {
            await reference.locator(`.sidebar [data-page="${section}"]`).evaluate(node => node.click());
            await reference.waitForTimeout(100);
            await reference.evaluate(() => document.querySelectorAll('.u26-inline-filter,.v25-fab').forEach(node => node.style.display = 'none'));
            assert.equal((await page.goto(`${base}/admin/${path}`)).status(), 200);
            await page.waitForTimeout(350);
            const label = `${section}/${width}`;
            // Editorial Stack explicitly supersedes the original V26 heading.
            await compare(`${label}/title`, page.locator('.page-title'), headerReference.locator('.header h2'), ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing']);
            if (section === 'dashboard') {
                await compare(`${label}/KPI group`, page.locator('[data-kpi-row]').first(), reference.locator('#overviewmetrics'), ['display', 'gap', 'borderRadius', 'backgroundColor']);
                await compare(`${label}/KPI value`, page.locator('.stat-card-number').first(), reference.locator('#overviewmetrics .number').first(), ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing', 'color']);
                await compare(`${label}/KPI icon`, page.locator('.stat-card-icon').first(), reference.locator('#overviewmetrics .tile').first(), ['width', 'height', 'borderRadius', 'backgroundColor', 'color']);
                const positions = await page.locator('[data-kpi-row]').first().locator('.stat-card').evaluateAll(nodes => nodes.map(node => Math.round(node.getBoundingClientRect().top)));
                assert.equal(new Set(positions).size, width <= 900 ? 2 : 1, 'Dashboard KPI responsive rows');
                for (const group of await page.locator('[data-kpi-row]').all()) {
                    const count = await group.locator('.stat-card').count();
                    const tops = await group.locator('.stat-card').evaluateAll(nodes => new Set(nodes.map(node => Math.round(node.getBoundingClientRect().top))).size);
                    assert.equal(tops, width <= 900 ? Math.ceil(count / 2) : width <= 1250 && count === 5 ? 2 : 1, 'Every dashboard KPI group follows the reference breakpoints');
                }
                assert.equal(await page.locator('.stat-card').locator('[data-info-trigger]').count(), await page.locator('.stat-card').count());
                const metricHelp = page.locator('.stat-card [data-info-trigger]').last();
                await metricHelp.focus();
                await page.keyboard.press('Enter');
                assert.equal(await page.locator('[data-info-panel]:visible').count(), 1);
                assert.ok(await page.locator('[data-info-panel]:visible').evaluate(node => { const r = node.getBoundingClientRect(); return r.left >= 0 && r.right <= innerWidth && r.top >= 0 && r.bottom <= innerHeight; }));
                await page.keyboard.press('Escape');
                assert.equal(await metricHelp.evaluate(node => document.activeElement === node), true);
                await page.evaluate(() => scrollTo(0, 0));
            }
            if (section === 'analytics') {
                await compare(`${label}/tab strip`, page.locator('.ui-connected__tabs').first(), reference.locator('.analytics-folder-shell .tabs'), ['backgroundColor', 'padding', 'gap']);
                await compare(`${label}/tab`, page.locator('[data-editor-tab="overview"]'), reference.locator('.analytics-folder-shell .tab[data-tab="overview"]'), ['fontSize', 'fontWeight', 'padding', 'borderRadius', 'boxShadow', 'color']);
                for (const tab of ['overview', 'requests', 'documents', 'guest-cads', 'access']) {
                    await page.locator(`[data-editor-tab="${tab}"]`).click();
                    const panel = page.locator(`[data-editor-panel="${tab}"]`);
                    assert.equal(await panel.isVisible(), true);
                    assert.equal(await page.locator('[data-editor-panel]:visible').count(), 1, 'Only selected analytics panel is visible');
                    if (tab === 'guest-cads') {
                        const rows = await panel.locator('.stat-card').evaluateAll(nodes => new Set(nodes.map(node => Math.round(node.getBoundingClientRect().top))).size);
                        assert.equal(rows, width <= 720 ? 5 : width <= 900 ? 3 : 2, 'Guest & CADS connected KPI layout');
                    }
                }
                await page.locator('[data-editor-tab="overview"]').click();
            }
            if (section === 'committee-requests') {
                await compare(`${label}/request`, page.locator('.request-structured-card').first(), reference.locator('.original-request').first(), ['borderRadius', 'borderColor', 'backgroundColor', 'boxShadow']);
                await compare(`${label}/request heading`, page.locator('.request-card-header').first(), reference.locator('.original-request-head').first(), ['padding', 'backgroundColor', 'gap']);
                await compare(`${label}/request title`, page.locator('.cr-card-title').first(), reference.locator('.original-request-body h3').first(), ['fontSize', 'fontWeight', 'lineHeight']);
                for (const view of ['table', 'cards']) {
                    await page.locator(`[data-list-view-button="${view}"]`).click();
                    assert.equal(await page.locator(`[data-list-view-button="${view}"]`).getAttribute('aria-pressed'), 'true');
                    assert.equal(await page.locator('.request-structured-card').first().isVisible(), view === 'cards', 'Request representations are mutually exclusive');
                    assert.equal(await page.locator('.list-table-wrap').isVisible(), view === 'table');
                }
            }
            const filter = page.locator('[data-topbar-contextual] [data-filter-toggle]');
            if (await filter.count()) {
                await filter.click();
                const body = page.locator('[data-filter-body]');
                if (section === 'analytics') {
                    await reference.evaluate(() => {
                        const anchor = document.querySelector('#shell-menu') || document.querySelector('.topbar');
                        window.uim26.filter(anchor, 'analytics');
                    });
                    await compare(`${label}/filter panel`, body, reference.locator('.u26-pop'), ['padding', 'borderRadius', 'backgroundColor', 'boxShadow', 'color']);
                    await compare(`${label}/filter label`, body.locator('.field label').first(), reference.locator('.u26-pop label').first(), ['fontSize', 'fontWeight', 'color']);
                    await compare(`${label}/filter control`, body.locator('input[type="date"]').first(), reference.locator('.u26-pop input[type="date"]').first(), ['padding', 'borderRadius', 'color', 'fontSize', 'fontWeight']);
                    await reference.locator('.u26-pop [data-close]').click();
                }
                assert.ok(await body.evaluate(node => { const b = node.getBoundingClientRect(); return b.left >= 0 && b.right <= innerWidth && b.bottom <= innerHeight; }), 'Filter stays in viewport');
                assert.equal(await page.locator('main [data-filter-toggle]').count(), 0, 'No below-heading filter trigger');
                await page.keyboard.press('Escape');
                assert.equal(await filter.evaluate(node => document.activeElement === node), true);
            }
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `Overflow ${label}`);
            assert.equal(await page.locator('[data-qa-root]').count(), 0);
            if ([390, 1440].includes(width)) {
                await page.screenshot({ path: `${output}/app-${section}-${width}.png` });
                await reference.screenshot({ path: `${output}/reference-${section}-${width}.png` });
            }
            if (section === 'dashboard' && [390, 1440].includes(width)) {
                const toggle = page.locator('#sidebarToggle');
                await toggle.click();
                if (width === 390) {
                    assert.equal(await page.locator('html').evaluate(node => node.classList.contains('sidebar-open')), true);
                    await page.keyboard.press('Escape');
                    assert.equal(await toggle.evaluate(node => document.activeElement === node), true);
                } else {
                    const aside = await page.locator('#appSidebar').boundingBox();
                    const logo = await page.locator('#appSidebar .brand .ui-img').boundingBox();
                    assert.ok(logo.x >= aside.x && logo.x + logo.width <= aside.x + aside.width, 'Collapsed rail logo is not clipped');
                    await toggle.click();
                }
            }
        }
    }
    writeFileSync(`${output}/report.json`, JSON.stringify({ checks, failures, errors }, null, 2));
    console.log(JSON.stringify({ output, measuredProperties: checks.length, mismatches: failures.length, failures, errors }, null, 2));
    assert.deepEqual(errors, []);
    assert.deepEqual(failures, [], 'Rendered component properties must match the reference');
} finally {
    await browser.close();
}
