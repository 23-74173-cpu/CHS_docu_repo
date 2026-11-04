// Read-only UI regression against an already-running local application.
// Explicit opt-in permits demo authentication/session writes only. No fixture
// bootstrap, reset, seed, server startup or content-changing submission.
//   UIM_LOCAL_UI_CHECKS=1 UIM_BASE_URL=http://127.0.0.1:8000 \
//   UIM_CHROMIUM_PATH=/usr/bin/chromium node tests/browser/metrics-popovers.mjs
import assert from 'node:assert/strict';
import { mkdtemp, writeFile } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { chromium } from 'playwright';

assert.equal(process.env.UIM_LOCAL_UI_CHECKS, '1', 'Set UIM_LOCAL_UI_CHECKS=1 only with local demo-login approval.');
const base = (process.env.UIM_BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const widths = [390, 768, 899, 900, 901, 1024, 1440];
const roles = [
    ['Demo CFIM Member, Member', true, 'demo.cfim.member@example.test'],
    ['Demo CFIM Facilitating Officer, Facilitating Officer', true, 'demo.cfim.officer@example.test'],
    ['Demo President, President', false, 'demo.president@example.test'],
    ['Demo Adviser, Adviser', true, 'demo.adviser@example.test'],
    ['Demo Legacy Admin, Legacy Admin', true, 'demo.legacy@example.test'],
    ['Demo CFIM Project Head, Project Head', false, 'demo.cfim.head@example.test'],
    ['Demo CHEAR Project Head, Project Head', false, 'demo.chear.head@example.test'],
    ['Demo CADS Project Head, Project Head', false, 'demo.cads.head@example.test'],
    ['Demo Cross-Committee Member, CFIM + CHEAR', false, 'demo.cross@example.test'],
    ['Demo VP Internal, VP Internal', false, 'demo.vp.internal@example.test'],
    ['Demo VP External, VP External', false, 'demo.vp.external@example.test'],
];
const evidence = await mkdtemp(path.join(process.env.UIM_QA_EVIDENCE_DIR || os.tmpdir(), 'uim-metrics-popovers-'));
const browser = await chromium.launch({ executablePath: process.env.UIM_CHROMIUM_PATH || undefined, headless: true });
const results = [];

async function openCount(page) {
    return page.evaluate(() => document.querySelectorAll(
        '[data-filter-panel]:not([data-collapsed]), [data-info-panel]:not([hidden]), #notifPanel:not([hidden]), #profileMenu:not([hidden]), details.explorer-menu[open], details.explorer-view-menu[open], details.document-item-menu[open], [data-qa-root].is-open',
    ).length);
}

async function clickOutside(page) {
    // A real coordinate can land inside a tall mobile filter panel. Dispatch
    // the same bubbling click on an inert page container instead.
    await page.evaluate(() => {
        const target = document.querySelector('.main .wrap') || document.body;
        target.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, view: window }));
    });
}

async function checkDropdowns(page) {
    const selectors = [
        '[data-filter-toggle]', '[data-workload-menu] > summary',
        '.explorer-view-menu > summary', '.explorer-actions-menu > summary',
        '.document-item-menu > summary', '[data-qa-main]',
    ];
    let checked = 0;
    for (const selector of selectors) {
        const control = page.locator(selector).filter({ visible: true }).first();
        if (!await control.count()) continue;
        await clickOutside(page);
        await control.focus();
        await page.keyboard.press('Enter');
        await page.waitForFunction(() => document.querySelector(
            '[data-filter-panel]:not([data-collapsed]), details.explorer-menu[open], details.explorer-view-menu[open], details.document-item-menu[open], [data-qa-root].is-open',
        ));
        await page.locator('#notifBtn').click();
        assert.equal(await openCount(page), 1, `Notification must close ${selector}`);
        assert.equal(await page.locator('#notifPanel').isVisible(), true);
        await page.locator('#profileBtn').focus();
        await page.keyboard.press('ArrowDown');
        assert.equal(await openCount(page), 1, 'Keyboard account opening must close notification');
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('#profileBtn').evaluate(el => el === document.activeElement), true);
        await control.click();
        await clickOutside(page);
        assert.equal(await openCount(page), 0, `Outside click must close ${selector}`);
        checked++;
    }
    return checked;
}

try {
    for (const [role, visitDocuments, email] of roles) {
        const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        // Prevent accidental content writes even if an interaction regresses.
        await context.route('**/*', route => {
            const request = route.request();
            if (['GET', 'HEAD'].includes(request.method()) || (request.url() === `${base}/demo-login` && request.method() === 'POST')) return route.continue();
            errors.push(`Blocked unexpected ${request.method()} ${new URL(request.url()).pathname}`);
            return route.abort();
        });
        await page.goto(`${base}/login`);
        const token = await page.locator('.institutional-form input[name="_token"]').inputValue();
        const login = await context.request.post(`${base}/demo-login`, { form: { _token: token, email } });
        assert.equal(login.status(), 200, `Existing local account required: ${role}; do not seed.`);
        await page.goto(login.url());
        await page.waitForLoadState('networkidle');
        assert.ok(!page.url().endsWith('/login'), `Demo login failed for ${role}`);
        const dashboard = page.url();
        const admin = dashboard.includes('/admin/');
        const links = await page.locator('.side-links a:not([target])').evaluateAll(nodes => nodes.map(node => node.href));
        const pages = [...new Set([dashboard, ...links])].filter(url => {
            const path = new URL(url).pathname;
            return !path.endsWith('/documents') || visitDocuments;
        });
        const report = { role, pages: [], errors };
        for (const url of pages) {
            const response = await page.goto(url);
            assert.equal(response.status(), 200, `${role}: ${url}`);
            await page.waitForLoadState('load');
            let kpis = 0;
            for (const width of widths) {
                await page.setViewportSize({ width, height: 900 });
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `Page overflow: ${url} at ${width}`);
                for (const row of await page.locator('[data-kpi-row]').filter({ visible: true }).all()) {
                    const cards = row.locator('.stat-card');
                    kpis = Math.max(kpis, await cards.count());
                    const positions = await cards.evaluateAll(nodes => nodes.map(node => Math.round(node.getBoundingClientRect().top)));
                    const columns = await row.evaluate(node => getComputedStyle(node).gridTemplateColumns.split(' ').length);
                    assert.equal(new Set(positions).size, Math.ceil(await cards.count() / columns), `Connected KPI rows: ${url} at ${width}`);
                    if (width === 390) assert.equal(columns, Math.min(2, await cards.count()), 'V26 mobile KPI columns');
                    assert.equal(await cards.locator('[data-info-trigger]').count(), await cards.count());
                    if (width === 390) assert.equal(await cards.first().locator('.stat-card-icon').isVisible(), true);
                    const info = cards.last().locator('[data-info-trigger]');
                    await info.click();
                    const panel = page.locator('[data-info-panel]:visible');
                    assert.equal(await panel.count(), 1);
                    const bounds = await panel.boundingBox();
                    assert.ok(bounds.x >= 0 && bounds.x + bounds.width <= width && bounds.y >= 0 && bounds.y + bounds.height <= 900, 'Clipped KPI help');
                    await page.keyboard.press('Escape');
                    assert.equal(await info.evaluate(el => el === document.activeElement), true);
                    await info.click();
                    await page.locator('#notifBtn').click();
                    assert.equal(await page.locator('[data-info-panel]:visible').count(), 0);
                    await page.keyboard.press('Escape');
                }
            }
            await page.setViewportSize({ width: 390, height: 900 });
            const mobileMenus = await checkDropdowns(page);
            await page.setViewportSize({ width: 1440, height: 900 });
            const desktopMenus = await checkDropdowns(page);
            report.pages.push({ path: new URL(url).pathname, kpis, mobileMenus, desktopMenus });
            if (url === dashboard) await page.screenshot({ path: `${evidence}/dashboard-${results.length}.png` });
        }
        if (admin) {
            await page.goto(`${base}/admin/analytics`);
            await page.waitForLoadState('load');
            for (const tab of ['overview', 'requests', 'documents', 'guest-cads', 'access']) {
                await page.locator(`[data-editor-tab="${tab}"]`).click();
                const panel = page.locator(`[data-editor-panel="${tab}"]`);
                await panel.waitFor({ state: 'visible' });
                for (const chart of await panel.locator('.metric-chart').all()) {
                    assert.equal(await chart.locator('xpath=ancestor::section[contains(@class,"ui-card")][1]').locator(':scope > .card-header [data-info-trigger]').count(), 1, 'Chart help missing');
                    assert.equal(await chart.locator('.metric-chart-table').count(), 1, 'Accessible chart table lost');
                }
                for (const row of await panel.locator('[data-kpi-row]').all()) {
                    await page.setViewportSize({ width: 390, height: 900 });
                    const tops = await row.locator('.stat-card').evaluateAll(nodes => nodes.map(node => Math.round(node.getBoundingClientRect().top)));
                    assert.equal(new Set(tops).size, tops.length, `V26 phone analytics KPI rows: ${tab}`);
                    assert.equal(await row.locator('.stat-card-icon').first().isVisible(), true, 'V26 analytics icons stay visible');
                }
            }
            // Exercise the real persistent-shell swap, not just full loads.
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(dashboard);
            const marker = await page.evaluate(() => { window.__uiCheckMarker = Math.random(); return window.__uiCheckMarker; });
            await page.locator('.side-link[href$="/admin/analytics"]').click();
            await page.waitForURL(`${base}/admin/analytics`);
            await page.waitForFunction(() => document.querySelector('[data-filter-toggle]')?.closest('[data-filter-panel]')?.dataset.filterReady);
            assert.equal(await page.evaluate(() => window.__uiCheckMarker), marker, 'Expected same-shell partial navigation');
            await checkDropdowns(page);
        }
        assert.deepEqual(errors, [], `Page errors for ${role}`);
        results.push(report);
        await context.close();
    }
    await writeFile(`${evidence}/results.json`, JSON.stringify(results, null, 2));
    console.log(JSON.stringify({ passed: true, roles: results.length, pages: results.reduce((n, role) => n + role.pages.length, 0), widths, evidence }));
} finally {
    await browser.close();
}
