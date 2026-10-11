// Full local UAT smoke checks against the guarded chs_uim_test database.
// Run with: node tests/browser/uat-roles.mjs

import fs from 'node:fs';
import path from 'node:path';
import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const { base, stop, artisan } = await bootApp();
const browser = await launchBrowser(chromium);
const screenshotDir = '/tmp/uim-uat';
const password = 'UatPass!2026';
fs.mkdirSync(screenshotDir, { recursive: true });

artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);

const roles = [
  { key: 'cfim', email: 'uat.cfim.member@example.test', width: 320, height: 700 },
  { key: 'chear', email: 'uat.chear.member@example.test', width: 768, height: 900 },
  { key: 'cads', email: 'uat.cads.member@example.test', width: 1024, height: 768 },
  { key: 'multi', email: 'uat.multi.committee@example.test', width: 1280, height: 900 },
  { key: 'secretariat', email: 'uat.cads.secretariat@example.test', width: 1280, height: 900 },
  { key: 'executive', email: 'uat.higher.executive@example.test', width: 1440, height: 900, portal: 'admin' },
  { key: 'adviser', email: 'uat.adviser@example.test', width: 1920, height: 1080, portal: 'admin' },
  { key: 'unassigned', email: 'uat.unassigned@example.test', width: 390, height: 844 },
];

async function login(page, account) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', account.email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${account.portal || 'member'}/`));
}

async function checkNoBrowserErrors(page, key) {
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  page.on('console', (message) => {
    if (message.type() === 'error' && !message.text().includes('Failed to load resource')) errors.push(message.text());
  });
  await page.waitForTimeout(250);
  ok(errors.length === 0, `${key} has no browser console/runtime errors${errors.length ? `: ${errors.join(' | ')}` : ''}`);
}

try {
  for (const account of roles) {
    const page = await browser.newPage({ viewport: { width: account.width, height: account.height } });
    await login(page, account);
    await checkNoBrowserErrors(page, account.key);
    await page.screenshot({ path: path.join(screenshotDir, `${account.key}-dashboard.png`), fullPage: true });

    if (account.portal === 'admin') {
      for (const route of ['/admin/members', '/admin/content', '/admin/documents', '/admin/committee-requests']) {
        await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
        ok(new URL(page.url()).pathname === route, `${account.key} can access ${route}`);
      }
    } else {
      for (const route of ['/member/documents', '/member/requests', '/member/committee-requests']) {
        await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
        const pathname = new URL(page.url()).pathname;
        ok(pathname === route || (account.key === 'unassigned' && pathname === '/member/committee-requests'), `${account.key} reaches ${route}`);
      }
      await page.goto(`${base}/admin/dashboard`, { waitUntil: 'networkidle' });
      ok((await page.locator('body').textContent()).includes('403'), `${account.key} is denied admin direct URL access`);
    }

    await page.close();
  }

  const multi = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(multi, roles.find((account) => account.key === 'multi'));
  ok(await multi.locator('#active-committee').count() === 1, 'multi-committee account has an active committee selector');
  ok(await multi.locator('#active-committee option').count() === 3, 'multi-committee selector exposes only assigned committees');
  await multi.selectOption('#active-committee', 'cads');
  ok(await multi.locator('#active-committee').inputValue() === 'cads', 'multi-committee account switches to an assigned committee');
  await multi.screenshot({ path: path.join(screenshotDir, 'multi-committee-switch.png'), fullPage: false });
  await multi.close();

  const cads = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(cads, roles.find((account) => account.key === 'cads'));
  await cads.goto(`${base}/member/committee-requests`, { waitUntil: 'networkidle' });
  await cads.getByRole('button', { name: 'Approve' }).first().click();
  await cads.waitForLoadState('networkidle');
  ok((await cads.locator('body').textContent()).includes('Approved'), 'CADS member can approve the seeded CADS request');
  await cads.screenshot({ path: path.join(screenshotDir, 'cads-approved-request.png'), fullPage: true });
  await cads.close();
} finally {
  await browser.close();
  await stop();
}

finish('UAT ROLE BROWSER');
