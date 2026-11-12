// Non-destructive accessibility + responsive audit for representative portal
// and guest surfaces.
//
// Uses the already-running, guarded UAT server on 127.0.0.1:8001; never boots
// the shared-helper scratch app (which runs migrate:fresh). The UAT database
// and fictional role accounts are prepared through scripts/uat.php.
//
//   - horizontal overflow (hard failure when scrollWidth exceeds the viewport)
//   - interactive elements with no accessible name (hard failure)
//   - <img> without an alt attribute (hard failure)
//   - keyboard reachability + visible focus on the landing and login pages
//   - prefers-reduced-motion honoured on the landing page
//
// Screen-reader/AT, 400%-zoom, and real-device results are NOT produced here;
// see docs/QA_ACCESSIBILITY.md for the manual checklist.
//
// Usage (against the isolated container):
//   RESPONSiVE_TEST_SERVER=1 BROWSER_DB_HOST=127.0.0.1 BROWSER_DB_PORT=3406 \
//   BROWSER_DB_DATABASE=chs_uim_test BROWSER_DB_USERNAME=chs_test \
//   BROWSER_DB_PASSWORD=chs_test UAT_PASSWORD=<guarded-process-env> \
//   node tests/browser/accessibility-responsive.mjs
//
// UAT_PASSWORD is supplied privately by the guarded UAT environment.

import { importPlaywright, launchBrowser } from './lib/app-server.mjs';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';

const VIEWPORTS = [
  { name: 'mobile-320', width: 320, height: 700 },
  { name: 'mobile-390', width: 390, height: 844 },
  { name: 'mobile-360', width: 360, height: 800 },
  { name: 'reflow-200', width: 640, height: 900 },
  { name: 'tablet-768', width: 768, height: 1024 },
  { name: 'tablet-1024', width: 1024, height: 900 },
  { name: 'desktop-1280', width: 1280, height: 900 },
  { name: 'desktop-1440', width: 1440, height: 900 },
];
const ACTIVE_VIEWPORTS = process.env.RESPONSIVE_TEST_WIDTHS
  ? VIEWPORTS.filter((viewport) => process.env.RESPONSIVE_TEST_WIDTHS.split(',').map(Number).includes(viewport.width))
  : VIEWPORTS;
if (ACTIVE_VIEWPORTS.length === 0) throw new Error('RESPONSIVE_TEST_WIDTHS did not match a supported viewport.');

// Pages reachable as the UAT adviser/super-admin and active CADS member.
const ADMIN_PAGES = ['/admin/dashboard', '/admin/analytics', '/admin/documents', '/admin/requests', '/admin/committee-requests', '/admin/members', '/admin/council-roster', '/admin/content'];
const MEMBER_PAGES = ['/member/dashboard', '/member/documents', '/member/requests', '/member/committee-requests', '/member/guest-requests'];
const PUBLIC_PAGES = ['/', '/login'];
const LOGIN_PASSWORD = process.env.UAT_PASSWORD;
if (!LOGIN_PASSWORD) throw new Error('UAT_PASSWORD must be provided through the guarded UAT server environment.');
if (process.env.RESPONSIVE_TEST_SERVER !== '1') throw new Error('Set RESPONSIVE_TEST_SERVER=1 to use the guarded UAT server only.');
const failures = [];
const check = (condition, message) => {
  if (!condition) failures.push(message);
};
const ok = check;

const login = async (page, base, email, password) => {
  await page.goto(`${base}/login`, { waitUntil: 'domcontentloaded' });
  await page.fill('#email', email);
  await page.fill('#password', password);
  await Promise.all([
    page.waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 15000 }),
    page.click('button[type="submit"]'),
  ]);
};

// Simplified accessible-name computation (subset of the accname algorithm).
const ACCESSIBLE_NAME_FN = `(el) => {
  const trim = (s) => (s || '').replace(/\\s+/g, ' ').trim();
  const aria = trim(el.getAttribute('aria-label'));
  if (aria) return aria;
  const ids = trim(el.getAttribute('aria-labelledby'));
  if (ids) {
    const joined = ids.split(' ').map((id) => { const n = document.getElementById(id); return n ? trim(n.textContent) : ''; }).join(' ').trim();
    if (joined) return joined;
  }
  const tag = el.tagName;
  if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
    if (el.id) { const l = document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(el.id) : el.id) + '"]'); if (l && trim(l.textContent)) return trim(l.textContent); }
    const wrap = el.closest('label'); if (wrap && trim(wrap.textContent)) return trim(wrap.textContent);
    const title = trim(el.getAttribute('title')); if (title) return title;
    if (tag === 'INPUT' && ['submit','button','reset'].includes((el.type||'').toLowerCase()) && trim(el.value)) return trim(el.value);
    if (trim(el.getAttribute('placeholder'))) return trim(el.getAttribute('placeholder'));
  }
  const text = trim(el.textContent); if (text) return text;
  const img = el.querySelector('img[alt]'); if (img && trim(img.alt)) return trim(img.alt);
  const svgTitle = el.querySelector('svg > title'); if (svgTitle && trim(svgTitle.textContent)) return trim(svgTitle.textContent);
  const title = trim(el.getAttribute('title')); if (title) return title;
  return '';
}`;

const auditPage = async (page) => page.evaluate((nameFnSrc) => {
  const accessibleName = eval(`(${nameFnSrc})`); // eslint-disable-line no-eval
  const doc = document.documentElement;
  const overflow = doc.scrollWidth - window.innerWidth;
  const bodyOverflow = document.body ? document.body.scrollWidth - window.innerWidth : 0;

  const interactive = Array.from(
    document.querySelectorAll('a[href], button, input:not([type="hidden"]), select, textarea, [role="button"]'),
  ).filter((el) => el.offsetParent !== null || el.getClientRects().length > 0);
  const unnamed = [];
  for (const el of interactive) {
    if (!accessibleName(el)) {
      unnamed.push(`${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''}${el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : ''}`);
    }
  }

  const imgsMissingAlt = Array.from(document.querySelectorAll('img')).filter((img) => !img.hasAttribute('alt')).length;
  const xOverflowContainers = Array.from(document.querySelectorAll('.table-scroll,.ui-connected__tabs,.document-modal-tabs,.cr-file-tabs'))
    .filter((el) => el.scrollWidth > el.clientWidth + 1)
    .map((el) => ({ cls: el.className, overflowY: getComputedStyle(el).overscrollBehaviorY }));

  return {
    path: location.pathname,
    width: window.innerWidth,
    overflow,
    bodyOverflow,
    interactiveCount: interactive.length,
    unnamed: unnamed.slice(0, 12),
    unnamedCount: unnamed.length,
    imgsMissingAlt,
    xOverflowContainers,
    mainLandmarks: document.querySelectorAll('main,[role="main"]').length,
    reducedMotionQuery: matchMedia('(prefers-reduced-motion: reduce)').matches,
    cspViolations: window.__cspViolations || [],
    cspHeader: document.querySelector('meta[http-equiv="Content-Security-Policy"]')?.content || null,
    nonceScripts: Array.from(document.scripts).filter((script) => !script.src).every((script) => !!script.nonce),
  };
}, ACCESSIBLE_NAME_FN);

async function watchCsp(context) {
  await context.addInitScript(() => {
    window.__cspViolations = [];
    document.addEventListener('securitypolicyviolation', (event) => {
      window.__cspViolations.push(`${event.effectiveDirective}: ${event.blockedURI}`);
    });
  });
}

async function run() {
  const chromium = await launchBrowser(await importPlaywright());
  const base = process.env.RESPONSIVE_TEST_BASE_URL || 'http://127.0.0.1:8001';
  const target = new URL(base);
  // Persistent-browser target, or the disposable browser-write app hosted by with-app.mjs.
  if (process.env.UIM_UNIFIED_QA === '1'
    && (!['browser', 'browser-write'].includes(process.env.UIM_QA_ROLE)
      || target.hostname !== '127.0.0.1'
      || target.port !== (process.env.UIM_QA_APP_PORT || '8002'))) {
    throw new Error('Unified QA responsive audit requires the verified loopback persistent-browser target.');
  }
  if (!await fetch(`${base}/up`).then(response => response.ok).catch(() => false)) {
    throw new Error('Guarded UAT server is not responding on port 8001.');
  }
  const password = LOGIN_PASSWORD;
  const admin = { email: 'uat.adviser@example.test', password };
  const member = { email: 'uat.cads.member@example.test', password };
  const adminState = process.env.UIM_QA_ADMIN_STATE || '';
  const memberState = process.env.UIM_QA_MEMBER_STATE || '';
  const evidenceDir = process.env.UIM_QA_EVIDENCE_DIR || '';
  if (process.env.UIM_UNIFIED_QA === '1'
    && (!adminState || !memberState || !evidenceDir
      || !fs.existsSync(adminState) || !fs.existsSync(memberState))) {
    throw new Error('Unified QA accessibility audit requires validated private role states and evidence directory.');
  }
  const screenshotsDir = evidenceDir ? path.join(evidenceDir, 'responsive') : '';
  if (screenshotsDir) fs.mkdirSync(screenshotsDir, { recursive: true, mode: 0o700 });
  const capture = async (page, audience, viewport, route, state = 'page') => {
    if (!screenshotsDir) return;
    const routeKey = route.replace(/^\//, '').replace(/[^a-z0-9]+/gi, '-') || 'home';
    const file = path.join(screenshotsDir, `${audience}-${viewport}-${routeKey}-${state}.png`);
    await page.screenshot({ path: file, fullPage: true, animations: 'disabled' });
    fs.chmodSync(file, 0o600);
  };
  const report = [];

  try {
    for (const vp of ACTIVE_VIEWPORTS) {
      // Public pages.
      let ctx = await chromium.newContext({ viewport: { width: vp.width, height: vp.height } });
      await watchCsp(ctx);
      let page = await ctx.newPage();
      for (const path of PUBLIC_PAGES) {
        const response = await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        check(response?.status() === 200, `[${vp.name}] public ${path} returns HTTP 200 (actual ${response?.status()})`);
        const row = { ...(await auditPage(page)), httpStatus: response?.status() ?? 0, viewport: vp.name, audience: 'public' };
        if (vp.name === 'desktop-1440') {
          const fullAxe = await new AxeBuilder({ page }).analyze();
          row.fullAxeViolations = fullAxe.violations.map((violation) => ({
            id: violation.id,
            impact: violation.impact,
            help: violation.help,
            nodes: violation.nodes.map((node) => ({ target: node.target, summary: node.failureSummary })),
          }));
        }
        report.push(row);
        await capture(page, 'public', vp.name, path);
        if (vp.name === 'desktop-1440') {
          const axe = await new AxeBuilder({ page })
            .withRules(['document-title', 'html-has-lang', 'landmark-one-main', 'page-has-heading-one'])
            .analyze();
          report.push({ viewport: vp.name, audience: 'axe', path, axeViolations: axe.violations.map((violation) => violation.id) });
        }
      }
      await ctx.close();

      // Admin pages.
      ctx = await chromium.newContext({
        viewport: { width: vp.width, height: vp.height },
        ...(adminState ? { storageState: adminState } : {}),
      });
      await watchCsp(ctx);
      page = await ctx.newPage();
      if (!adminState) await login(page, base, admin.email, admin.password);
      for (let index = 0; index < ADMIN_PAGES.length; index++) {
        const path = ADMIN_PAGES[index];
        const response = await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        check(response?.status() === 200, `[${vp.name}] adviser ${path} returns HTTP 200 (actual ${response?.status()})`);
        const row = { ...(await auditPage(page)), httpStatus: response?.status() ?? 0, viewport: vp.name, audience: 'admin' };
        if (vp.name === 'desktop-1440' && ['/admin/dashboard', '/admin/documents', '/admin/requests', '/admin/members'].includes(path)) {
          const fullAxe = await new AxeBuilder({ page }).analyze();
          row.fullAxeViolations = fullAxe.violations.map((violation) => ({
            id: violation.id,
            impact: violation.impact,
            help: violation.help,
            nodes: violation.nodes.map((node) => ({ target: node.target, summary: node.failureSummary })),
          }));
        }
        report.push(row);
        await capture(page, 'adviser', vp.name, path);
        if (path === '/admin/council-roster') {
          const hasRows = await page.locator('.roster-table tbody tr').count() > 0;
          // Either authorized empty state: unfiltered ("No roster entries yet") or filtered.
          const emptyState = await page.getByText(/^(No roster entries yet|No council roster entries match these filters\.)$/).count() > 0;
          check(hasRows || emptyState, `[${vp.name}] Council Roster renders rows or its authorized empty state`);
        }
        if (path === '/admin/documents') {
          const locations = page.locator('.folder-locations');
          const locationsSummary = page.locator('.folder-locations > summary');
          if (await locationsSummary.isVisible() && !(await locations.evaluate(el => el.open))) {
            await locationsSummary.click();
            check(await locations.evaluate(el => el.open), `[${vp.name}] file Locations disclosure opens`);
          }
          // The redesigned Files sidebar reveals location search with "Search files and folders";
          // on narrow screens that sidebar opens from "Open folder locations".
          const searchToggle = page.getByRole('button', { name: /^(Search files and folders|Search this location)$/ }).first();
          const locationsOpener = page.getByRole('button', { name: 'Open folder locations', exact: true });
          if (await searchToggle.count() === 0 && await locationsOpener.count() > 0) {
            await locationsOpener.click();
            await searchToggle.waitFor({ state: 'visible' });
          }
          if (await searchToggle.count() > 0) await searchToggle.click();
          const locationSearch = page.locator('#explorer-document-search');
          await locationSearch.waitFor({ state: 'visible' });
          if (vp.width === 390) {
            await locationSearch.focus();
            const focus = await page.locator('.explorer-path-bar').evaluate((el) => {
              const style = getComputedStyle(el);
              return { borderColor: style.borderColor, boxShadow: style.boxShadow };
            });
            check(focus.borderColor === 'rgb(30, 78, 60)' || focus.boxShadow !== 'none', '[390px] admin file-manager search has a visible parent focus ring');
          }
          await locationSearch.fill('UAT');
          await locationSearch.press('Enter');
          // The redesigned search updates results in place (history.pushState), with no load event.
          await page.waitForFunction(() => new URL(window.location.href).searchParams.get('q') === 'UAT', null, { timeout: 15000 });
          check(await page.locator('#explorer-document-search').inputValue() === 'UAT', `[${vp.name}] file-manager search submits through location-scoped filters`);
        }
        if (path === '/admin/dashboard') {
          check(await page.getByText('Shortcuts', { exact: true }).count() === 0, `[${vp.name}] dashboard shortcuts card absent`);
          for (const label of ['Site content', 'Committees', 'Members']) {
            check(await page.locator(`#appSidebar a[title="${label}"]`).count() === 1, `[${vp.name}] sidebar retains ${label}`);
          }
        }
        if (path === '/admin/committee-requests' || path === '/admin/requests') {
          const header = page.locator('.header-search');
          const targetForm = page.locator(await header.getAttribute('data-sync-target'));
          const targetAction = await targetForm.getAttribute('action');
          await header.locator('input[type="search"]').fill('UAT');
          await header.locator('input[type="search"]').press('Enter');
          await page.waitForFunction(() => document.querySelector('[data-async-filter]')?.getAttribute('aria-busy') !== 'true');
          check(new URL(page.url()).pathname === new URL(targetAction, base).pathname, `[${vp.name}] header search remains on the scoped route on ${path}`);
          check(await targetForm.locator('input[name="q"]').inputValue() === 'UAT', `[${vp.name}] header query syncs into scoped filters on ${path}`);
        }
        if (vp.name === 'mobile-390' && ['/admin/requests', '/admin/committee-requests'].includes(path)) {
          const search = page.locator('.header-search input[type="search"]').first();
          await search.focus();
          const active = await page.evaluate(() => ({ tag: document.activeElement?.tagName, focus: getComputedStyle(document.activeElement).outlineStyle }));
          check(active.tag === 'INPUT' && active.focus !== 'none', '[mobile-390] header search is keyboard focusable with visible outline');
        }
        if (path === '/admin/documents') {
          const beforeShell = await page.evaluate(() => ({ client: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar')?.getBoundingClientRect().width, topbar: document.querySelector('.topbar-main')?.getBoundingClientRect().width, main: document.querySelector('.main')?.getBoundingClientRect().width }));
          const opener = page.locator('.page-head-actions [data-open-modal="uploadModal"]').first();
          if (await opener.count()) {
            await opener.click();
            await page.locator('#uploadModal.is-open').waitFor();
            if (vp.name === 'mobile-390') await capture(page, 'adviser', vp.name, path, 'upload-modal');
            const afterShell = await page.evaluate(() => ({ client: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar')?.getBoundingClientRect().width, topbar: document.querySelector('.topbar-main')?.getBoundingClientRect().width, main: document.querySelector('.main')?.getBoundingClientRect().width }));
            check(Math.abs(beforeShell.client-afterShell.client)<=1 && Math.abs(beforeShell.sidebar-afterShell.sidebar)<=1 && Math.abs(beforeShell.topbar-afterShell.topbar)<=1 && Math.abs(beforeShell.main-afterShell.main)<=1, `[${vp.name}] upload modal does not shift shell geometry`);
            await page.waitForFunction(() => document.querySelector('#uploadModal')?.contains(document.activeElement) === true);
            const initialFocus = await page.evaluate(() => Boolean(document.activeElement?.closest('[role="dialog"],.uim-modal')));
            check(initialFocus, `[${vp.name}] upload modal receives initial focus`);
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => document.querySelector('#uploadModal')?.hidden === true);
            check(await opener.evaluate(el => document.activeElement === el), `[${vp.name}] upload modal restores focus to opener`);
          }
        }
        if (path === '/admin/documents') {
          for (const pill of await page.locator('#documentResults .status-badge').all()) {
            const geometry = await pill.evaluate(el => ({ width: el.getBoundingClientRect().width, scroll: el.scrollWidth, text: el.textContent.trim(), visible: el.getClientRects().length > 0 }));
            if (geometry.visible) check(geometry.width > 0 && geometry.scroll <= geometry.width + 1, `[${vp.name}] visible document status pill is not clipped: ${geometry.text}`);
          }
        }
        if (vp.name === 'desktop-1440' && path === '/admin/dashboard') {
          const axe = await new AxeBuilder({ page })
            .withRules(['document-title', 'html-has-lang', 'landmark-one-main', 'page-has-heading-one'])
            .analyze();
          report.push({ viewport: vp.name, audience: 'axe', path, axeViolations: axe.violations.map((violation) => violation.id) });
        }
      }
      await ctx.close();

      // Member pages.
      ctx = await chromium.newContext({
        viewport: { width: vp.width, height: vp.height },
        ...(memberState ? { storageState: memberState } : {}),
      });
      await watchCsp(ctx);
      page = await ctx.newPage();
      if (!memberState) await login(page, base, member.email, member.password);
      for (const path of MEMBER_PAGES) {
        const response = await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        check(response?.status() === 200, `[${vp.name}] CADS member ${path} returns HTTP 200 (actual ${response?.status()})`);
        const row = { ...(await auditPage(page)), httpStatus: response?.status() ?? 0, viewport: vp.name, audience: 'member' };
        if (vp.name === 'desktop-1440' && ['/member/dashboard', '/member/documents', '/member/requests', '/member/committee-requests'].includes(path)) {
          const fullAxe = await new AxeBuilder({ page }).analyze();
          row.fullAxeViolations = fullAxe.violations.map((violation) => ({
            id: violation.id,
            impact: violation.impact,
            help: violation.help,
            nodes: violation.nodes.map((node) => ({ target: node.target, summary: node.failureSummary })),
          }));
        }
        report.push(row);
        await capture(page, 'cads-member', vp.name, path);
        if (path === '/member/requests' || path === '/member/committee-requests') {
          const searchInput = page.locator('.header-search input[type="search"]').first();
          const header = page.locator('.header-search');
          const targetForm = page.locator(await header.getAttribute('data-sync-target'));
          const targetAction = await targetForm.getAttribute('action');
          await searchInput.fill('UAT');
          await searchInput.press('Enter');
          await page.waitForFunction(() => document.querySelector('[data-async-filter]')?.getAttribute('aria-busy') !== 'true');
          check(new URL(page.url()).pathname === new URL(targetAction, base).pathname, `[${vp.name}] member search remains on scoped route`);
          check(await targetForm.locator('input[name="q"]').inputValue() === 'UAT', `[${vp.name}] member query syncs into section filters`);
        }
        if (path === '/member/guest-requests') {
          const opener = page.locator('[data-guest-request-grid] [data-open-modal]').first();
          if (await opener.count()) {
            const before = await page.evaluate(() => ({ client: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar').getBoundingClientRect().width, topbar: document.querySelector('.topbar-main').getBoundingClientRect().width, main: document.querySelector('.main').getBoundingClientRect().width }));
            await opener.click();
            const dialog = page.locator('.guest-request-modal');
            await dialog.waitFor();
            if (vp.name === 'mobile-390') await capture(page, 'cads-member', vp.name, path, 'guest-dialog');
            const bounds = await dialog.evaluate(el => ({ height: el.clientHeight, max: getComputedStyle(el).maxHeight, viewport: innerHeight }));
            check(bounds.height <= bounds.viewport && bounds.max !== 'none', `[${vp.name}] guest dialog bounded to viewport`);
            const after = await page.evaluate(() => ({ client: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar').getBoundingClientRect().width, topbar: document.querySelector('.topbar-main').getBoundingClientRect().width, main: document.querySelector('.main').getBoundingClientRect().width }));
            check(Math.abs(before.client-after.client)<=1 && Math.abs(before.sidebar-after.sidebar)<=1 && Math.abs(before.topbar-after.topbar)<=1 && Math.abs(before.main-after.main)<=1, `[${vp.name}] guest dialog does not shift shell`);
            await page.waitForFunction(() => document.querySelector('.guest-request-modal')?.contains(document.activeElement) === true);
            check(await page.locator('.guest-request-modal').evaluate(el => el.contains(document.activeElement)), `[${vp.name}] guest dialog receives initial focus`);
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => document.querySelector('.guest-request-modal')?.hidden === true || document.querySelector('.guest-request-modal')?.getAttribute('aria-hidden') === 'true');
            check(await page.locator('.guest-request-modal').isHidden(), `[${vp.name}] Escape closes guest dialog`);
            await page.waitForFunction(() => document.activeElement?.matches('[data-guest-request-grid] [data-open-modal]'));
            check(await opener.evaluate(el => document.activeElement === el), `[${vp.name}] guest dialog restores opener focus`);
          }
        }
        if (path === '/member/documents') {
          for (const pill of await page.locator('#documentResults .status-badge').all()) {
            const geometry = await pill.evaluate(el => ({ width: el.getBoundingClientRect().width, scroll: el.scrollWidth, text: el.textContent.trim(), visible: el.getClientRects().length > 0 }));
            if (geometry.visible) check(geometry.width > 0 && geometry.scroll <= geometry.width + 1, `[${vp.name}] visible member status pill is not clipped: ${geometry.text}`);
          }
        }
        if (path === '/member/documents') {
          const locations = page.locator('.folder-locations');
          const locationsSummary = page.locator('.folder-locations > summary');
          if (await locationsSummary.isVisible() && !(await locations.evaluate(el => el.open))) {
            await locationsSummary.click();
            check(await locations.evaluate(el => el.open), `[${vp.name}] member file Locations disclosure opens`);
          }
          // The redesigned Files sidebar reveals location search with "Search files and folders";
          // on narrow screens that sidebar opens from "Open folder locations".
          const searchToggle = page.getByRole('button', { name: /^(Search files and folders|Search this location)$/ }).first();
          const locationsOpener = page.getByRole('button', { name: 'Open folder locations', exact: true });
          if (await searchToggle.count() === 0 && await locationsOpener.count() > 0) {
            await locationsOpener.click();
            await searchToggle.waitFor({ state: 'visible' });
          }
          if (await searchToggle.count() > 0) await searchToggle.click();
          const search = page.locator('#explorer-document-search');
          await search.waitFor({ state: 'visible' });
          const targetForm = search.locator('xpath=ancestor::form');
          const targetAction = await targetForm.getAttribute('action');
          if (vp.width === 390) {
            await search.focus();
            const focus = await page.locator('.explorer-path-bar').evaluate((el) => {
              const style = getComputedStyle(el);
              return { borderColor: style.borderColor, boxShadow: style.boxShadow };
            });
            check(focus.borderColor === 'rgb(30, 78, 60)' || focus.boxShadow !== 'none', '[390px] member file-manager search has a visible parent focus ring');
          }
          await search.fill('UAT');
          await search.press('Enter');
          // The redesigned search updates results in place (history.pushState), with no load event.
          await page.waitForFunction(() => new URL(window.location.href).searchParams.get('q') === 'UAT', null, { timeout: 15000 });
          check(new URL(page.url()).pathname === new URL(targetAction, base).pathname, `[${vp.name}] member document search stays scoped`);
          check(await targetForm.locator('input[name="q"]').inputValue() === 'UAT', `[${vp.name}] member document search syncs into filters`);
        }
        if (path === '/member/guest-requests') {
          check(await page.locator('#guest-request-search').count() === 1, `[${vp.name}] guest search remains in page header`);
          const modalOpener = page.locator('[data-guest-request-grid] [data-open-modal]').first();
          if (await modalOpener.count()) {
            const beforeShell = await page.evaluate(() => ({ client: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar')?.getBoundingClientRect().width, topbar: document.querySelector('.topbar-main')?.getBoundingClientRect().width, main: document.querySelector('.main')?.getBoundingClientRect().width }));
            await modalOpener.click();
            const dialog = page.locator('.guest-request-modal');
            await dialog.waitFor();
            check(await dialog.evaluate(el => el.clientHeight <= innerHeight && getComputedStyle(el).maxHeight !== 'none'), `[${vp.name}] guest modal is viewport bounded`);
            const afterShell = await page.evaluate(() => ({ client: document.documentElement.clientWidth, sidebar: document.querySelector('.sidebar')?.getBoundingClientRect().width, topbar: document.querySelector('.topbar-main')?.getBoundingClientRect().width, main: document.querySelector('.main')?.getBoundingClientRect().width }));
            check(Math.abs(beforeShell.client-afterShell.client)<=1 && Math.abs(beforeShell.sidebar-afterShell.sidebar)<=1 && Math.abs(beforeShell.topbar-afterShell.topbar)<=1 && Math.abs(beforeShell.main-afterShell.main)<=1, `[${vp.name}] guest modal does not shift shell geometry`);
            await page.waitForFunction(() => document.querySelector('.guest-request-modal')?.contains(document.activeElement) === true);
            check(await dialog.evaluate(el => el.contains(document.activeElement)), `[${vp.name}] guest modal receives initial focus`);
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => document.querySelector('.guest-request-modal')?.hidden === true || document.querySelector('.guest-request-modal')?.getAttribute('aria-hidden') === 'true');
            check(await modalOpener.evaluate(el => document.activeElement === el), `[${vp.name}] guest modal restores opener focus`);
          }
        }
        if (vp.name === 'mobile-390' && ['/member/requests', '/member/committee-requests', '/member/guest-requests'].includes(path)) {
          const search = page.locator('.header-search input[type="search"]').first();
          await search.focus();
          await page.waitForFunction(() => document.activeElement?.matches('.header-search input[type="search"]'));
          const active = await page.evaluate(() => ({ tag: document.activeElement?.tagName, focus: getComputedStyle(document.activeElement).outlineStyle }));
          check(active.tag === 'INPUT' && active.focus !== 'none', '[mobile-390] member header search has keyboard focus');
        }
        if (vp.name === 'desktop-1440' && path === '/member/dashboard') {
          const axe = await new AxeBuilder({ page })
            .withRules(['document-title', 'html-has-lang', 'landmark-one-main', 'page-has-heading-one'])
            .analyze();
          report.push({ viewport: vp.name, audience: 'axe', path, axeViolations: axe.violations.map((violation) => violation.id) });
        }
      }
      await ctx.close();
    }

    // Keyboard reachability + visible focus (landing and login, desktop).
    const kbCtx = await chromium.newContext({ viewport: { width: 1440, height: 900 } });
    await watchCsp(kbCtx);
    const kbPage = await kbCtx.newPage();
    for (const path of ['/', '/login']) {
      await kbPage.goto(`${base}${path}`, { waitUntil: 'networkidle' });
      await kbPage.keyboard.press('Tab');
      const sequence = [];
      for (let i = 0; i < 12; i++) {
        await kbPage.keyboard.press('Tab');
        sequence.push(await kbPage.evaluate(() => {
          const el = document.activeElement;
          if (!el || el === document.body) return null;
          const cs = getComputedStyle(el);
          return {
            tag: el.tagName.toLowerCase(),
            focusVisible: (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) || (cs.boxShadow && cs.boxShadow !== 'none'),
          };
        }));
      }
      const reached = sequence.filter(Boolean);
      report.push({ viewport: 'desktop-1440', audience: 'keyboard', path, keyboardReached: reached.length, focusVisible: reached.filter((r) => r.focusVisible).length });
    }
    await kbCtx.close();

    // Reduced motion on the landing page.
    const rmCtx = await chromium.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    await watchCsp(rmCtx);
    const rmPage = await rmCtx.newPage();
    await rmPage.goto(`${base}/`, { waitUntil: 'networkidle' });
    await rmPage.waitForTimeout(300);
    const rm = await rmPage.evaluate(() => ({
      mediaMatches: matchMedia('(prefers-reduced-motion: reduce)').matches,
      runningAnimations: document.getAnimations().filter((a) => a.playState === 'running').length,
    }));
    report.push({ viewport: 'desktop-1440', audience: 'reduced-motion', path: '/', ...rm });
    await capture(rmPage, 'public', 'desktop-1440', '/', 'reduced-motion');
    await rmCtx.close();

    console.log('\nAUDIT REPORT');
    console.log(JSON.stringify(report, null, 2));
    if (evidenceDir) {
      const reportPath = path.join(evidenceDir, 'responsive-accessibility-report.json');
      fs.writeFileSync(reportPath, JSON.stringify(report, null, 2), { mode: 0o600 });
      fs.chmodSync(reportPath, 0o600);
    }

    // Hard invariants only for genuinely determined facts.
    const overflows = report.filter((r) => typeof r.overflow === 'number' && (r.overflow > 1 || r.bodyOverflow > 1));
    ok(overflows.length === 0, `no horizontal overflow at all seven target widths (${overflows.map((r) => `${r.audience}${r.path}@${r.viewport}=${r.overflow}`).join(', ') || 'none'})`);

    const unnamed = report.filter((r) => (r.unnamedCount || 0) > 0);
    ok(unnamed.length === 0, `every visible interactive element has an accessible name (${unnamed.map((r) => `${r.audience}${r.path}@${r.viewport}: ${r.unnamed.join('|')}`).join('; ') || 'none unnamed'})`);

    const missingAlt = report.filter((r) => (r.imgsMissingAlt || 0) > 0);
    ok(missingAlt.length === 0, `every <img> declares an alt attribute (${missingAlt.map((r) => `${r.audience}${r.path}@${r.viewport}=${r.imgsMissingAlt}`).join(', ') || 'none missing'})`);

    const missingMain = report.filter((r) => ['public', 'admin', 'member'].includes(r.audience) && r.mainLandmarks !== 1);
    ok(missingMain.length === 0, `every audited page exposes exactly one main landmark (${missingMain.map((r) => `${r.audience}${r.path}@${r.viewport}=${r.mainLandmarks}`).join(', ') || 'all pages'})`);

    const axeViolations = report.filter((r) => r.audience === 'axe' && r.axeViolations.length > 0);
    ok(axeViolations.length === 0, `focused axe smoke has no document or landmark violations (${axeViolations.map((r) => `${r.path}: ${r.axeViolations.join('|')}`).join('; ') || 'none'})`);

    const seriousAxe = report.flatMap((row) => (row.fullAxeViolations || [])
      .filter((violation) => ['critical', 'serious'].includes(violation.impact))
      .map((violation) => `${row.audience}${row.path}:${violation.impact}:${violation.id}`));
    ok(seriousAxe.length === 0, `full axe scans have no critical/serious violations (${seriousAxe.join('; ') || 'none'})`);

    const cspViolations = report.filter((r) => (r.cspViolations || []).length > 0);
    ok(cspViolations.length === 0, `no browser CSP violations on audited pages (${cspViolations.map((r) => `${r.audience}${r.path}: ${r.cspViolations.join('|')}`).join('; ') || 'none'})`);

    const trappedScroll = report.flatMap((r) => (r.xOverflowContainers || [])
      .filter((container) => container.overflowY !== 'auto')
      .map((container) => `${r.audience}${r.path}@${r.viewport}:${container.cls} y=${container.overflowY}`));
    ok(trappedScroll.length === 0, `horizontal overflow regions allow vertical overscroll (${trappedScroll.join('; ') || 'all detected scrollers'})`);

    const missingNonces = report.filter((r) => ['public', 'admin', 'member'].includes(r.audience) && r.nonceScripts === false);
    ok(missingNonces.length === 0, `all inline scripts carry request nonces (${missingNonces.map((r) => `${r.audience}${r.path}`).join(', ') || 'all pages'})`);

    const rmRow = report.find((r) => r.audience === 'reduced-motion');
    ok(rmRow && rmRow.mediaMatches, 'prefers-reduced-motion: reduce is reported by the browser');
    ok(rmRow && rmRow.runningAnimations === 0, `no running animations under reduced motion (running=${rmRow ? rmRow.runningAnimations : 'n/a'})`);
  } finally {
    await chromium.close().catch(() => {});
  }
    if (failures.length) {
      console.error(`\n${failures.length} accessibility/responsive check(s) failed`);
      failures.forEach((failure) => console.error(`- ${failure}`));
      process.exitCode = 1;
    } else {
      console.log('\nAll accessibility/responsive checks passed.');
    }
}

run().catch((err) => {
  console.error(err);
  process.exit(2);
});
