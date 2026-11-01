import { randomBytes, randomUUID } from 'node:crypto';
import { bootApp, checkCollector } from './lib/app-server.mjs';

const { ok, finish } = checkCollector();
const { chromium } = await import('playwright');
const runId = randomUUID();
const password = randomBytes(24).toString('hex');
const member = { email: `phase7.acceptance.member.${runId}@example.test`, portal: 'member' };
const admin = { email: `phase7.acceptance.admin.${runId}@example.test`, portal: 'admin' };
const viewports = [320, 390, 768, 1024, 1440];
const routes = {
  member: ['/member/dashboard', '/member/documents', '/member/search?q=Phase+7+acceptance'],
  admin: ['/admin/dashboard', '/admin/documents'],
};

const cleanupCode = String.raw`$emails=['${member.email}','${admin.email}'];`
  + `$ids=DB::table('users')->whereIn('email',$emails)->pluck('id')->all();`
  + `DB::table('document_activities')->whereIn('user_id',$ids)->delete();`
  + `DB::table('notifications')->whereIn('notifiable_id',$ids)->delete();`
  + `DB::table('user_committee_assignments')->whereIn('user_id',$ids)->delete();`
  + `DB::table('users')->whereIn('id',$ids)->delete();`
  + `if(DB::table('users')->whereIn('email',$emails)->exists()){throw new RuntimeException('Phase 7 browser fixture cleanup incomplete.');}`
  + `echo 'PHASE7_ACCEPTANCE_CLEANUP';`;

async function login(page, account, base) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', account.email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${account.portal}/`));
}

async function assertNoHorizontalOverflow(page, label) {
  const overflow = await page.evaluate(() => Math.max(
    document.documentElement.scrollWidth,
    document.body.scrollWidth,
  ) - window.innerWidth);
  ok(overflow <= 1, `${label} has no horizontal overflow (${overflow}px)`);
}

const browser = await chromium.launch();
let app;

try {
  app = await bootApp({
    seeds: [
      {
        name: 'Phase 7 Acceptance Member',
        email: member.email,
        password,
        role: 'member',
        committee: 'cfim',
      },
      {
        name: 'Phase 7 Acceptance Adviser',
        email: admin.email,
        password,
        role: 'admin',
        admin_role: 'adviser',
      },
    ],
  });

  for (const width of viewports) {
    const memberPage = await browser.newPage({ viewport: { width, height: 900 } });
    const memberErrors = [];
    memberPage.on('pageerror', (error) => memberErrors.push(error.message));
    await login(memberPage, member, app.base);

    for (const path of routes.member) {
      const response = await memberPage.goto(`${app.base}${path}`, { waitUntil: 'networkidle' });
      ok(response?.status() === 200, `${width}px member ${path} returns HTTP 200`);
      ok(await memberPage.locator('main').isVisible(), `${width}px member ${path} renders main content`);
      await assertNoHorizontalOverflow(memberPage, `${width}px member ${path}`);

      if (path === '/member/dashboard') {
        const toggle = memberPage.locator('#sidebarToggle');
        await toggle.focus();
        const expandedBefore = await toggle.getAttribute('aria-expanded');
        await memberPage.keyboard.press('Enter');
        await memberPage.waitForFunction((before) =>
          document.getElementById('sidebarToggle')?.getAttribute('aria-expanded') !== before,
        expandedBefore);
        const expandedAfter = await toggle.getAttribute('aria-expanded');
        ok(expandedAfter !== expandedBefore, `${width}px member sidebar toggle works by keyboard`);
        await memberPage.keyboard.press('Enter');
      }

      if (path === '/member/documents') {
        const navigation = memberPage.getByRole('button', { name: 'Open UIM navigation' });
        await navigation.focus();
        await memberPage.keyboard.press('Enter');
        const dialog = memberPage.locator('#workspaceNavModal');
        await dialog.waitFor({ state: 'visible' });
        ok(await dialog.getAttribute('aria-modal') === 'true', `${width}px workspace navigation opens as a modal dialog`);
        await memberPage.keyboard.press('Escape');
        await dialog.waitFor({ state: 'hidden' });
        ok(await navigation.evaluate((element) => document.activeElement === element),
          `${width}px keyboard focus returns to the navigation trigger`);
      }
    }

    ok(memberErrors.length === 0, `${width}px member routes have no uncaught browser errors`);
    await memberPage.close();

    const adminPage = await browser.newPage({ viewport: { width, height: 900 } });
    const adminErrors = [];
    adminPage.on('pageerror', (error) => adminErrors.push(error.message));
    await login(adminPage, admin, app.base);

    for (const path of routes.admin) {
      const response = await adminPage.goto(`${app.base}${path}`, { waitUntil: 'networkidle' });
      ok(response?.status() === 200, `${width}px admin ${path} returns HTTP 200`);
      ok(await adminPage.locator('main').isVisible(), `${width}px admin ${path} renders main content`);
      await assertNoHorizontalOverflow(adminPage, `${width}px admin ${path}`);
    }

    ok(adminErrors.length === 0, `${width}px admin routes have no uncaught browser errors`);
    await adminPage.close();
  }

  finish('Phase 7 responsive and keyboard acceptance');
} finally {
  try {
    app?.artisan(['tinker', '--execute', cleanupCode]);
  } finally {
    await browser.close();
    await app?.stop();
  }
}
