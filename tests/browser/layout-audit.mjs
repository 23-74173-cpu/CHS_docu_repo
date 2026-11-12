// Authenticated layout audit for the member/admin shells.
// Run with: node tests/browser/layout-audit.mjs

import fs from 'node:fs';
import { randomBytes } from 'node:crypto';
import path from 'node:path';
import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
// Unified QA logs in to the guarded fixtures; legacy runs seed accounts with a throwaway password.
const password = process.env.UIM_UNIFIED_QA === '1'
  ? process.env.UAT_PASSWORD
  : randomBytes(24).toString('hex');
if (!password) throw new Error('UAT_PASSWORD is required for unified browser QA.');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
const browser = await launchBrowser(chromium);
const screenshotDir = '/tmp/uim-layout-audit';
const viewports = [
  ['320', 320, 568],
  ['375', 375, 667],
  ['430', 430, 932],
  ['768', 768, 1024],
  ['1024', 1024, 768],
  ['1280', 1280, 800],
  ['1440', 1440, 900],
  ['1920', 1920, 1080],
];
const routes = [
  ['member-dashboard', '/member/dashboard', 'uat.multi.committee@example.test', 'member'],
  ['cfim-form', '/member/committee-requests/cfim/create', 'uat.cfim.member@example.test', 'member'],
  ['chear-form', '/member/committee-requests/chear/create', 'uat.chear.member@example.test', 'member'],
  ['cads-form', '/member/committee-requests/cads/create', 'uat.cads.member@example.test', 'member'],
  ['admin-dashboard', '/admin/dashboard', 'uat.adviser@example.test', 'admin'],
  ['admin-documents', '/admin/documents', 'uat.adviser@example.test', 'admin'],
  ['admin-requests', '/admin/requests', 'uat.adviser@example.test', 'admin'],
  ['committee-edit', '/admin/committees/cfim', 'uat.adviser@example.test', 'admin'],
];

fs.mkdirSync(screenshotDir, { recursive: true });
// Unified QA fixtures come from the guarded browser-write preparation; only legacy runs seed here.
if (process.env.UIM_UNIFIED_QA !== '1') artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);

async function login(page, email, portal) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

// One login per account, reused for every viewport and route: a fresh login per page would
// (correctly) trip the login throttle (throttle:10,1).
const authStates = new Map();
async function authenticatedPage(width, height, email, portal) {
  if (!authStates.has(email)) {
    const context = await browser.newContext();
    await login(await context.newPage(), email, portal);
    authStates.set(email, await context.storageState());
    await context.close();
  }
  const context = await browser.newContext({ viewport: { width, height }, storageState: authStates.get(email) });
  return context.newPage();
}

try {
  for (const [viewportName, width, height] of viewports) {
    for (const [routeName, route, email, portal] of routes) {
      const page = await authenticatedPage(width, height, email, portal);
      const consoleErrors = [];
      const runtimeErrors = [];
      page.on('console', (message) => {
        if (message.type() === 'error' && !message.text().includes('Failed to load resource')) consoleErrors.push(message.text());
      });
      page.on('pageerror', (error) => runtimeErrors.push(error.message));

      await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
      await page.screenshot({ path: path.join(screenshotDir, `${viewportName}-${routeName}.png`), fullPage: true });

      const geometry = await page.evaluate(() => {
        const sidebar = document.querySelector('#appSidebar');
        const main = document.querySelector('.main');
        const viewport = document.documentElement.clientWidth;
        const sidebarRect = sidebar?.getBoundingClientRect();
        return {
          scrollWidth: document.documentElement.scrollWidth,
          clientWidth: viewport,
          sidebarPosition: sidebar ? getComputedStyle(sidebar).position : null,
          sidebarHeight: sidebarRect?.height || 0,
          viewportHeight: window.innerHeight,
          sidebarTop: sidebarRect?.top || 0,
          mainMinHeight: main ? getComputedStyle(main).minHeight : null,
        };
      });

      ok(geometry.scrollWidth <= geometry.clientWidth + 1, `[${viewportName}] ${routeName} has no horizontal overflow`);
      ok(consoleErrors.length === 0 && runtimeErrors.length === 0, `[${viewportName}] ${routeName} has no browser errors${[...consoleErrors, ...runtimeErrors].length ? `: ${[...consoleErrors, ...runtimeErrors].join(' | ')}` : ''}`);

      const workspaceShell = await page.locator('html[data-uim-shell="workspace"]').count() === 1;
      if (width >= 1024 && workspaceShell) {
        // The isolated Documents shell has no portal sidebar; its Files sidebar is the persistent
        // desktop navigation (a modal drawer only below 900px).
        ok(await page.locator('#folderLocations .folder-sidebar').isVisible(), `[${viewportName}] ${routeName} shows the persistent Files sidebar`);
        ok(await page.locator('#folderLocations.uim-modal').count() === 0, `[${viewportName}] ${routeName} Files sidebar is not a modal drawer on desktop`);
      } else if (width >= 1024) {
        ok(geometry.sidebarPosition === 'sticky', `[${viewportName}] ${routeName} uses a sticky desktop sidebar`);
        ok(geometry.sidebarHeight >= geometry.viewportHeight - 1, `[${viewportName}] ${routeName} sidebar fills the viewport`);
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
        const sidebarAfterScroll = await page.locator('#appSidebar').boundingBox();
        ok((sidebarAfterScroll?.y || 0) <= 1, `[${viewportName}] ${routeName} sidebar remains accessible after page scroll`);
      } else if (await page.locator('html[data-uim-shell="workspace"]').count() === 1) {
        // The isolated Documents shell uses its UIM navigation dialog as the mobile menu.
        await page.getByRole('button', { name: 'Open UIM navigation' }).click();
        const navDialog = page.locator('#workspaceNavModal.is-open');
        await navDialog.waitFor();
        ok(await navDialog.count() === 1, `[${viewportName}] ${routeName} mobile navigation dialog opens`);
        await page.keyboard.press('Escape');
        await navDialog.waitFor({ state: 'detached' }).catch(() => {});
        ok(await page.locator('#workspaceNavModal.is-open').count() === 0, `[${viewportName}] ${routeName} mobile navigation dialog closes with Escape`);
      } else {
        await page.locator('#sidebarToggle').click();
        ok(await page.locator('html.sidebar-open').count() === 1, `[${viewportName}] ${routeName} mobile sidebar opens`);
        await page.keyboard.press('Escape');
        ok(await page.locator('html.sidebar-open').count() === 0, `[${viewportName}] ${routeName} mobile sidebar closes with Escape`);
      }

      await page.context().close();
    }
  }
} finally {
  await browser.close();
  await stop();
}

finish('AUTHENTICATED LAYOUT AUDIT');
