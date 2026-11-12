// Documents Workspace Phase 1 shell and responsive navigation checks.
// Uses bootApp's guarded chs_uim_test harness, never the development DB.

import path from 'node:path';
import { mkdirSync } from 'node:fs';
import { REPO, bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: [
    { name: 'Workspace Member', email: 'browser.workspace.member@example.test', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Member' }] },
    { name: 'Workspace Admin', email: 'browser.workspace.admin@example.test', password: 'pw123456', role: 'admin', admin_role: 'adviser' },
  ],
});
const browser = await launchBrowser(chromium);
// Unified QA runs keep screenshots in their private evidence directory, never the checkout.
const screenshots = process.env.UIM_QA_EVIDENCE_DIR
  ? path.join(process.env.UIM_QA_EVIDENCE_DIR, 'screenshots')
  : path.join(REPO, 'qa-audit', 'workspace-phase-1', 'screenshots');
mkdirSync(screenshots, { recursive: true });
const browserErrors = [];

async function login(page, email, portal) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', email);
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

async function noOverflow(page, label) {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(overflow <= 1, `${label}: horizontal overflow delta ${overflow}px`);
}

async function checkMenu(page, portal, dashboardPath) {
  const trigger = page.getByRole('button', { name: 'Open UIM navigation' });
  ok(await trigger.count() === 1, `${portal} has one UIM navigation trigger`);
  await trigger.focus();
  await page.keyboard.press('Enter');
  const dialog = page.getByRole('dialog', { name: 'UIM navigation' });
  await dialog.waitFor({ state: 'visible' });
  // The sidebar navigation is named "<portal> sections" (app-shell navLabel).
  ok(await dialog.getByRole('navigation', { name: / sections$/ }).count() === 1, `${portal} menu has named navigation`);
  // route() renders absolute URLs; compare the path.
  const dashboardHref = await dialog.getByRole('link', { name: 'Dashboard', exact: true }).getAttribute('href');
  ok(new URL(dashboardHref, page.url()).pathname === dashboardPath, `${portal} menu links to its dashboard`);
  ok(await page.locator('#appSidebar').count() === 0, `${portal} workspace has no portal sidebar`);
  ok(await page.locator('#sidebarToggle').count() === 0, `${portal} workspace has no dead sidebar toggle`);
  await page.keyboard.press('Escape');
  await dialog.waitFor({ state: 'hidden' });
  // Focus returns when the close transition finishes, just after the dialog stops being visible.
  const restored = await trigger.evaluate((button) => new Promise((resolve) => {
    const deadline = Date.now() + 2000;
    (function check() { if (button === document.activeElement || Date.now() > deadline) resolve(button === document.activeElement); else setTimeout(check, 25); })();
  }));
  ok(restored, `${portal} menu restores focus to its trigger`);
}

try {
  const member = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  member.on('pageerror', (error) => browserErrors.push(`member: ${error.message}`));
  member.on('console', (message) => {
    if (message.type() === 'error' && !message.text().includes('Failed to load resource')) browserErrors.push(`member: ${message.text()}`);
  });
  await login(member, 'browser.workspace.member@example.test', 'member');
  await member.goto(`${base}/member/documents?view=folders`, { waitUntil: 'networkidle' });
  await member.locator('[data-folder-workspace]').waitFor();
  await checkMenu(member, 'member', '/member/dashboard');
  ok(await member.locator('.folder-nav a[aria-current="page"]').count() === 1, 'member has exactly one active folder location');
  ok((await member.locator('.folder-sidebar').innerText()).includes('CFIM'), 'member can navigate the assigned committee location');

  const locations = member.locator('#folderLocations');
  const cfimLink = locations.getByRole('link', { name: /CFIM/ }).first();
  await cfimLink.click();
  await member.waitForURL((url) => Boolean(url.searchParams.get('folder')) && url.searchParams.get('folder') !== 'all');
  // The member folder view names its location in the breadcrumbs (no separate heading).
  await member.locator('.folder-breadcrumbs [aria-current="page"]').waitFor();
  ok(await member.locator('.folder-breadcrumbs a').count() >= 1, 'member folder view has a navigable breadcrumb');
  ok(await member.locator('.folder-nav a[aria-current="page"]').count() === 1, 'member folder navigation marks one active location');

  for (const [width, height] of [[320, 740], [390, 844], [768, 900], [1024, 768], [1440, 900]]) {
    await member.setViewportSize({ width, height });
    await member.waitForTimeout(100);
    await noOverflow(member, `member ${width}px`);
    ok(await member.locator('#folderLocations').evaluate((element) => element.open === (window.innerWidth > 899)), `member ${width}px locations open state matches breakpoint`);
    ok(await member.locator('.folder-main').isVisible(), `member ${width}px has one visible content column`);
    await member.screenshot({ path: path.join(screenshots, `member-${width}.png`), fullPage: false });
  }

  await member.setViewportSize({ width: 390, height: 844 });
  // Narrow screens open the Files sidebar as the modal "Open folder locations" drawer.
  const drawerOpener = member.getByRole('button', { name: 'Open folder locations', exact: true });
  const drawerOpen = () => member.locator('#folderLocations.is-open').count();
  const drawerClosed = () => member.waitForFunction(() => !document.querySelector('#folderLocations.is-open'), null, { timeout: 5000 }).then(() => true, () => false);
  await drawerOpener.click();
  await member.locator('#folderLocations.is-open').waitFor();
  ok(await drawerOpen() === 1, 'mobile Locations drawer opens on touch/click');
  await member.locator('#folderLocations .folder-nav .folder-root-link').filter({ hasText: 'CFIM' }).first().click();
  await member.waitForURL((url) => Boolean(url.searchParams.get('folder')) && !['all', 'home'].includes(url.searchParams.get('folder')));
  ok(await drawerClosed(), 'choosing a mobile folder closes the drawer');
  await drawerOpener.click();
  await member.locator('#folderLocations.is-open').waitFor();
  await member.locator('#folderLocations .folder-nav a', { hasText: 'Home' }).first().click();
  await member.waitForURL((url) => url.searchParams.get('folder') === 'home');
  ok(await drawerClosed(), 'choosing a mobile location closes the drawer');

  await member.goto(`${base}/member/dashboard`, { waitUntil: 'networkidle' });
  ok(await member.locator('#appSidebar').count() === 1, 'member dashboard keeps the existing portal sidebar');
  ok(await member.locator('#workspaceNavModal').count() === 0, 'member dashboard does not render workspace dialog');
  await member.close();

  const admin = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  admin.on('pageerror', (error) => browserErrors.push(`admin: ${error.message}`));
  admin.on('console', (message) => {
    if (message.type() === 'error' && !message.text().includes('Failed to load resource')) browserErrors.push(`admin: ${message.text()}`);
  });
  await login(admin, 'browser.workspace.admin@example.test', 'admin');
  await admin.goto(`${base}/admin/documents`, { waitUntil: 'networkidle' });
  await admin.locator('[data-folder-workspace]').waitFor();
  await checkMenu(admin, 'admin', '/admin/dashboard');
  ok(await admin.locator('.folder-nav a[aria-current="page"]').count() === 1, 'admin has exactly one active folder location');
  await admin.screenshot({ path: path.join(screenshots, 'admin-1440.png'), fullPage: false });
  await admin.goto(`${base}/admin/dashboard`, { waitUntil: 'networkidle' });
  ok(await admin.locator('#appSidebar').count() === 1, 'admin dashboard keeps the existing portal sidebar');
  ok(browserErrors.length === 0, `member and admin pages have no JS console errors${browserErrors.length ? `: ${browserErrors.join(' | ')}` : ''}`);
  await admin.close();
} finally {
  await browser.close();
  await stop();
}

finish('Documents Workspace Phase 1 browser checks');
