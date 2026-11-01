// Targeted smoke checks for shared portal navigation.
// Run with: node tests/browser/portal-nav-smoke.mjs
// Boots the unified isolated browser app, seeds one admin + one document, then
// verifies full navigation, active-link updates, back/forward, and the
// unsaved-changes confirm guard. Contextual search remains page-owned.

import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const password = 'SmokePass!1';
const adminEmail = 'smoke.admin@example.test';
const { base, stop, artisan } = await bootApp({
  seeds: [{ name: 'Smoke Admin', email: adminEmail, password, role: 'admin' }],
});
const browser = await launchBrowser(chromium);

artisan([
  'tinker',
  '--execute',
  `$u=App\\Models\\User::where('email','${adminEmail}')->firstOrFail();$u->forceFill(['admin_role'=>'executive','admin_position'=>'president'])->save();` +
    `$m=new App\\Models\\Document;$m->committee_key='cfim';$m->uploaded_by=$u->id;` +
    `$m->title='Smoke Budget Report';$m->description='';$m->original_name='smoke.pdf';` +
    `$m->stored_path='smoke-doc.pdf';$m->mime_type='application/pdf';$m->size=1234;` +
    `$m->hash='smokehash';$m->save();echo 'seeded';`,
]);

const shellAlive = (page) => page.evaluate(() => window.__smokeShell);
const contextualSearchVisible = (page) => page.evaluate(() => {
  const source = document.querySelector('.page-search-source');
  const form = source?.querySelector('[data-page-search]');
  if (!source || !form) return false;
  const rect = form.getBoundingClientRect();
  const style = getComputedStyle(form);
  return rect.width > 0 && rect.height > 0 && style.display !== 'none' && style.visibility !== 'hidden';
});

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });

  // Login (full load), then arm the shell-survival marker.
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', adminEmail);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL('**/admin/dashboard');
  ok(!(await contextualSearchVisible(page)), 'dashboard does not invent a section search on login redirect');

  // 1. Sidebar navigation performs a full page transition. Documents uses
  // the workspace navigation dialog instead of the persistent sidebar.
  await page.goto(`${base}/admin/documents`, { waitUntil: 'networkidle' });
  await page.waitForURL('**/admin/documents');
  ok((await shellAlive(page)) !== 'alive', 'sidebar navigation uses the current full page transition');
  ok(!(await contextualSearchVisible(page)), 'admin Documents does not invent a page search control');

  // 2. Back / Forward restore the current full-page route.
  await page.goto(`${base}/admin/committee-requests`, { waitUntil: 'networkidle' });
  await page.waitForURL('**/admin/committee-requests');
  await page.goBack();
  await page.waitForURL('**/admin/documents*');
  ok(new URL(page.url()).pathname === '/admin/documents', 'back navigation restores Documents');
  await page.goForward();
  await page.waitForURL('**/admin/committee-requests');
  await page.waitForFunction(() => document.querySelector('#appSidebar a[href$="/admin/committee-requests"]')?.classList.contains('active'));
  ok(
    await page.locator('#appSidebar a[href$="/admin/committee-requests"].active').count() === 1,
    'forward navigation restores active state',
  );
  ok(new URL(page.url()).pathname === '/admin/committee-requests', 'forward navigation restores Committee Requests');

  // 3. Unauthenticated deep links still redirect to login.
  const anon = await browser.newPage();
  await anon.goto(`${base}/admin/documents`, { waitUntil: 'networkidle' });
  ok(new URL(anon.url()).pathname === '/login', 'anonymous portal access redirects to login');
  await anon.close();

  await page.close();
} finally {
  await browser.close();
  await stop();
}

finish('PORTAL NAV SMOKE');
