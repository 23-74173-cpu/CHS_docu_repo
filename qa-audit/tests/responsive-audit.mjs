// INDEPENDENT UI / RESPONSIVE / CONSOLE AUDIT (Phase 6)
// Written by the external assessor. NOT part of the developer's suite.
//
// Logs in as representative roles and checks, at mobile / tablet / desktop
// widths: no horizontal overflow, a real <main> landmark, and no console
// errors or uncaught page errors on the public site and both portals.
// Screenshots are written to /tmp/uim-qa-audit/responsive/.
//
// Run: node qa-audit/tests/responsive-audit.mjs   (run alone: it seeds chs_uim_test)

import fs from 'node:fs';
import { randomBytes } from 'node:crypto';
import {
  bootApp,
  checkCollector,
  importPlaywright,
  launchBrowser,
} from '../../tests/browser/lib/app-server.mjs';

const { ok, finish } = checkCollector();
const chromium = await importPlaywright();
const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
artisan(['db:seed', '--class=SiteContentSeeder', '--no-interaction']);

const shots = '/tmp/uim-qa-audit/responsive';
fs.mkdirSync(shots, { recursive: true });

const VIEWPORTS = [
  { name: 'mobile', width: 390, height: 844 },
  { name: 'tablet', width: 768, height: 1024 },
  { name: 'desktop', width: 1440, height: 900 },
];

const browser = await launchBrowser(chromium);

async function loginContext(email) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.click('button[type="submit"]');
  await page.waitForURL(/\/(member|admin)\/dashboard/, { timeout: 20000 });
  return { context, page };
}

const anon = await browser.newContext();
const cads = await loginContext('uat.cads.member@example.test');
const adviser = await loginContext('uat.adviser@example.test');

const SURFACES = [
  { label: 'public landing', context: anon, path: '/' },
  { label: 'login', context: anon, path: '/login' },
  { label: 'member dashboard', context: cads.context, path: '/member/dashboard' },
  { label: 'member documents', context: cads.context, path: '/member/documents' },
  { label: 'member committee-requests', context: cads.context, path: '/member/committee-requests' },
  { label: 'member guest-requests', context: cads.context, path: '/member/guest-requests' },
  { label: 'admin dashboard', context: adviser.context, path: '/admin/dashboard' },
  { label: 'admin members', context: adviser.context, path: '/admin/members' },
  { label: 'admin documents', context: adviser.context, path: '/admin/documents' },
  { label: 'admin content', context: adviser.context, path: '/admin/content' },
];

for (const surface of SURFACES) {
  const page = await surface.context.newPage();
  const consoleErrors = [];
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text().slice(0, 160));
  });
  page.on('pageerror', (err) => consoleErrors.push(`pageerror: ${String(err).slice(0, 160)}`));

  for (const vp of VIEWPORTS) {
    await page.setViewportSize({ width: vp.width, height: vp.height });
    const res = await page.goto(`${base}${surface.path}`, { waitUntil: 'load' });
    const status = res ? res.status() : 0;
    ok(status === 200, `${surface.label} @${vp.name} loads 200 (got ${status})`);

    const overflow = await page.evaluate(() => {
      const de = document.documentElement;
      return de.scrollWidth - de.clientWidth;
    });
    ok(overflow <= 1,
      `${surface.label} @${vp.name} has no horizontal overflow (overflow=${overflow}px)`);

    const hasMain = await page.locator('main, [role="main"]').count();
    ok(hasMain >= 1, `${surface.label} @${vp.name} exposes a main landmark (${hasMain})`);
  }

  ok(consoleErrors.length === 0,
    `${surface.label} produced no console errors (${consoleErrors.length}${consoleErrors[0] ? ': ' + consoleErrors[0] : ''})`);

  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(`${base}${surface.path}`, { waitUntil: 'load' });
  await page.screenshot({ path: `${shots}/${surface.label.replace(/\W+/g, '-')}-390.png`, fullPage: false });
  await page.close();
}

console.log(`# responsive screenshots in ${shots}`);
await browser.close();
await stop();
finish('INDEPENDENT UI/RESPONSIVE AUDIT');
process.exit(0);
