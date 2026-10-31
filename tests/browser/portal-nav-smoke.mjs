// Targeted smoke checks for partial-page portal navigation (portal-nav.js).
// Run with: node tests/browser/portal-nav-smoke.mjs
// Boots the standard isolated app (chs_uim_test), seeds one admin + one
// document, then verifies: content-swap navigation (window survives),
// active-link updates, back/forward, async filtering after a swap, and the
// unsaved-changes confirm guard. No viewport suites, no screenshots.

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
  `$u=App\\Models\\User::where('email','${adminEmail}')->firstOrFail();` +
    `$m=new App\\Models\\Document;$m->committee_key='cfim';$m->uploaded_by=$u->id;` +
    `$m->title='Smoke Budget Report';$m->description='';$m->original_name='smoke.pdf';` +
    `$m->stored_path='smoke-doc.pdf';$m->mime_type='application/pdf';$m->size=1234;` +
    `$m->hash='smokehash';$m->save();echo 'seeded';`,
]);

const shellAlive = (page) => page.evaluate(() => window.__smokeShell);
const searchVisibleInPage = (page) => page.evaluate(() => {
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
  ok(!(await searchVisibleInPage(page)), 'dashboard does not invent a section search on login redirect');
  await page.evaluate(() => { window.__smokeShell = 'alive'; });

  // 1. Sidebar navigation swaps content without reloading the document.
  await page.locator('#appSidebar a[href$="/admin/documents"]').click();
  await page.waitForURL('**/admin/documents');
  await page.waitForFunction(() => document.title.includes('Documents'));
  ok((await shellAlive(page)) === 'alive', 'sidebar navigation keeps the document alive (partial swap)');
  ok(await searchVisibleInPage(page), 'cold sidebar section load keeps search in the page toolbar');
  ok(
    await page.locator('#appSidebar a[href$="/admin/documents"].active').count() === 1,
    'active sidebar link follows partial navigation',
  );

  // 2. Async document filtering still works after a content swap.
  await page.fill('#admin-document-search', 'Smoke');
  await page.locator('#admin-document-search').press('Enter');
  await page.waitForURL((url) => url.searchParams.get('q') === 'Smoke');
  await page.waitForFunction(() => document.body.textContent.includes('1 document'));
  ok((await shellAlive(page)) === 'alive', 'filtering after navigation stays partial (module re-initialized)');
  ok(await page.locator('.page-search-source [data-page-search] input[type="search"]').inputValue() === 'Smoke', 'search query remains scoped and visible after filtering');

  // 3. Back / Forward restore swapped content.
  await page.locator('#appSidebar a[href$="/admin/requests"]').click();
  await page.waitForURL('**/admin/requests');
  await page.goBack();
  await page.waitForURL('**/admin/documents*');
  await page.waitForFunction(() => document.body.textContent.includes('Smoke Budget Report'));
  ok((await shellAlive(page)) === 'alive', 'back navigation restores swapped content');
  ok(await searchVisibleInPage(page), 'back navigation restores visible section search');
  await page.goForward();
  await page.waitForURL('**/admin/requests');
  await page.waitForFunction(() => document.querySelector('#appSidebar a[href$="/admin/requests"]')?.classList.contains('active'));
  ok(
    await page.locator('#appSidebar a[href$="/admin/requests"].active').count() === 1,
    'forward navigation restores active state',
  );
  ok(await searchVisibleInPage(page), 'forward navigation keeps the section search visible');

  // 4. Unsaved edits trigger the shared confirm guard instead of swapping.
  await page.goto(`${base}/admin/committees/cfim`, { waitUntil: 'networkidle' });
  await page.evaluate(() => { window.__smokeShell = 'alive'; });
  await page.locator('#name').fill('CFIM Renamed Unsaved');
  await page.locator('#appSidebar a[href$="/admin/dashboard"]').click();
  await page.waitForSelector('#uimConfirmModal.is-open', { timeout: 5000 });
  ok(new URL(page.url()).pathname.endsWith('/admin/committees/cfim'), 'dirty form blocks the swap with a confirm dialog');
  await page.locator('#uimConfirmCancel').click();
  await page.waitForSelector('#uimConfirmModal:not(.is-open)');
  ok((await page.locator('#name').inputValue()) === 'CFIM Renamed Unsaved', 'cancelling keeps the unsaved edits in place');

  // 5. Unauthenticated deep links still redirect to login (full navigation).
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
