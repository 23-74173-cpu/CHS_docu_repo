// INDEPENDENT BOUNDED PERFORMANCE SMOKE — a tiny, safe latency sample on
// loopback against the isolated chs_uim_test app. Not a load test; a few
// sequential requests to report latency and stability, marked with conditions.
//
// Run alone: node qa-audit/tests/perf-smoke.mjs

import { randomBytes } from 'node:crypto';
import { bootApp, importPlaywright, launchBrowser } from '../../tests/browser/lib/app-server.mjs';

const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
artisan(['db:seed', '--class=SiteContentSeeder', '--no-interaction']);

const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);

async function sample(label, url, { login = null } = {}) {
  const context = await browser.newContext();
  const page = await context.newPage();
  if (login) {
    await page.goto(`${base}/login`);
    await page.fill('#email', login);
    await page.fill('#password', password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20000 });
  }
  const times = [];
  for (let i = 0; i < 6; i++) {
    const t0 = Date.now();
    await page.goto(`${base}${url}`, { waitUntil: 'load' });
    times.push(Date.now() - t0);
  }
  times.sort((a, b) => a - b);
  const median = times[Math.floor(times.length / 2)];
  console.log(`${label.padEnd(34)} url=${url.padEnd(28)} median=${median}ms  min=${times[0]}ms  max=${times[times.length - 1]}ms`);
  await context.close();
  return median;
}

console.log('Bounded latency smoke (6 sequential loads each; conditions: single');
console.log('local artisan serve, MariaDB on same host, no cache warmup).\n');

await sample('public landing', '/');
await sample('login page', '/login');
await sample('member dashboard', '/member/dashboard', { login: 'uat.cads.member@example.test' });
await sample('member committee-requests', '/member/committee-requests', { login: 'uat.cads.member@example.test' });
await sample('admin dashboard', '/admin/dashboard', { login: 'uat.adviser@example.test' });
await sample('admin committee-requests', '/admin/committee-requests', { login: 'uat.adviser@example.test' });

await browser.close();
await stop();
process.exit(0);
