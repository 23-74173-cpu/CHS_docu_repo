// INDEPENDENT RBAC PROBE: log in as each role and record the HTTP status of
// every /admin and /member route family. Covers adviser, executive, legacy
// admin, member, unassigned member, multi-committee member, and guest.
//
// Run alone: node qa-audit/tests/rbac-probe.mjs

import { randomBytes } from 'node:crypto';
import { bootApp, importPlaywright, launchBrowser } from '../../tests/browser/lib/app-server.mjs';

const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
artisan(['db:seed', '--class=SiteContentSeeder', '--no-interaction']);

// One legacy admin (role=admin, admin_role=NULL) — the transitional state.
artisan([
  'tinker',
  '--execute',
  `App\\Models\\User::updateOrCreate(['email'=>'legacy.admin@example.test'],['name'=>'Legacy Admin','password'=>'${password}','role'=>'admin','admin_role'=>null,'admin_position'=>null]);echo 'ok';`,
]);

const ROLES = [
  { name: 'guest(anon)', email: null, portal: null },
  { name: 'unassigned member', email: 'uat.unassigned@example.test', portal: 'member' },
  { name: 'multi-committee member', email: 'uat.multi.committee@example.test', portal: 'member' },
  { name: 'adviser(super)', email: 'uat.adviser@example.test', portal: 'admin' },
  { name: 'executive', email: 'uat.vp.internal@example.test', portal: 'admin' },
  { name: 'legacy(null)', email: 'legacy.admin@example.test', portal: 'admin' },
  { name: 'member(cads)', email: 'uat.cads.member@example.test', portal: 'member' },
];

const ADMIN_URLS = [
  '/admin/dashboard', '/admin/analytics', '/admin/content', '/admin/committees',
  '/admin/members', '/admin/administrators', '/admin/committee-workflow-authorities',
  '/admin/documents', '/admin/requests', '/admin/committee-requests', '/admin/council-roster',
];
const MEMBER_URLS = ['/member/dashboard', '/member/documents', '/member/committee-requests', '/member/guest-requests'];
const URLS = [...ADMIN_URLS, ...MEMBER_URLS];

const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);

for (const role of ROLES) {
  const context = await browser.newContext();
  const page = await context.newPage();

  if (role.email) {
    await page.goto(`${base}/login`);
    await page.fill('#email', role.email);
    await page.fill('#password', password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL((u) => u.pathname.startsWith(`/${role.portal}/`), { timeout: 20000 });
  }

  const row = [];
  for (const url of URLS) {
    let status = 0;
    let landed = url;
    try {
      const res = await page.goto(`${base}${url}`, { waitUntil: 'domcontentloaded' });
      status = res ? res.status() : 0;
      landed = new URL(page.url()).pathname;
    } catch { status = 'ERR'; }
    // A 200 that actually landed on /login is an auth redirect, not access.
    const note = landed !== url && landed.startsWith('/login') ? ' (REDIR->/login)' : '';
    row.push(`${url}=${status}${note}`);
  }
  console.log(`\n### ${role.name}`);
  console.log(row.join('\n'));
  await context.close();
}

// Guest: no session at all.
{
  const context = await browser.newContext();
  const page = await context.newPage();
  const row = [];
  for (const url of URLS) {
    let status = 0;
    let landed = url;
    try {
      const res = await page.goto(`${base}${url}`, { waitUntil: 'domcontentloaded' });
      status = res ? res.status() : 0;
      landed = new URL(page.url()).pathname;
    } catch { status = 'ERR'; }
    const note = landed !== url && landed.startsWith('/login') ? ' (REDIR->/login)' : '';
    row.push(`${url}=${status}${note}`);
  }
  console.log('\n### guest(no session, after all logins)');
  console.log(row.join('\n'));
  await context.close();
}

await browser.close();
await stop();
process.exit(0);
