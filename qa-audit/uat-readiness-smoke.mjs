// Manual UAT readiness smoke check. Requires the guarded UAT app running on
// 127.0.0.1:8001 and .env.uat; never prints the shared UAT password.
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const password = readFileSync('.env.uat', 'utf8').match(/^UAT_PASSWORD=(.*)$/m)?.[1]?.trim();
if (!password) {
  console.error('UAT_PASSWORD is not configured in .env.uat');
  process.exit(1);
}

const base = 'http://127.0.0.1:8001';
const failures = [];
const ok = (condition, label) => {
  if (condition) {
    console.log(`ok: ${label}`);
  } else {
    failures.push(label);
    console.error(`FAIL: ${label}`);
  }
};

const browser = await chromium.launch({ headless: true });

async function login(page, email, portal) {
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

try {
  const admin = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const adminErrors = [];
  admin.on('pageerror', (error) => adminErrors.push(error.message));
  admin.on('console', (message) => {
    if (message.type() === 'error') adminErrors.push(message.text());
  });
  await login(admin, 'uat.adviser@example.test', 'admin');
  await admin.goto(`${base}/admin/committee-workflow-authorities`);
  const adminText = await admin.locator('body').innerText();
  for (const abbr of ['CFIM', 'CHEAR', 'CADS', 'CAMS', 'CARESS', 'CAST', 'CCAPE', 'CDRRM', 'CORE', 'CSDG']) {
    ok(adminText.includes(abbr), `UAT admin readiness lists ${abbr}`);
  }
  ok(adminText.includes('DEMO / UNVERIFIED'), 'UAT admin readiness labels demo slots');
  ok(await admin.locator('input[name="committee_key"][value^="demo-"]').count() === 7, 'UAT admin readiness exposes seven demo configuration forms');
  ok(await admin.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), 'UAT admin readiness has no horizontal overflow at 1280px');
  await admin.setViewportSize({ width: 375, height: 900 });
  ok(await admin.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), 'UAT admin readiness has no horizontal overflow at 375px');
  ok(adminErrors.length === 0, 'UAT admin readiness raises no browser console errors');
  await admin.close();

  const member = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(member, 'demo.cams.member@example.test', 'member');
  const dashboardText = await member.locator('body').innerText();
  ok(dashboardText.includes('CAMS'), 'UAT demo member dashboard names the active demo committee');
  ok(!dashboardText.includes('Unassigned'), 'UAT demo member dashboard does not report an assigned member as unassigned');
  await member.goto(`${base}/member/committee-requests`);
  await member.getByRole('button', { name: 'Start a request', exact: true }).click();
  const picker = member.locator('#committeePickerModal.is-open');
  await picker.waitFor();
  ok(await picker.getByRole('link').count() === 10, 'UAT member picker offers all ten committees');
  await picker.locator('a[href$="/member/committee-requests/demo-cams/create"]').click();
  await member.waitForURL((url) => url.pathname === '/member/committee-requests/demo-cams/create');
  ok((await member.locator('body').innerText()).includes('DEMO / UNVERIFIED'), 'UAT demo committee form shows the unverified warning');
  for (const width of [320, 390, 768, 1440]) {
    await member.setViewportSize({ width, height: 900 });
    await member.goto(`${base}/member/committee-requests/demo-cams/create`);
    ok(await member.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `[${width}px] demo request form has no horizontal overflow`);
    ok((await member.locator('body').innerText()).includes('DEMO / UNVERIFIED'), `[${width}px] demo request form keeps the unverified warning`);
  }
  await member.close();
} finally {
  await browser.close();
}

if (failures.length) {
  console.error(`\n${failures.length} UAT READINESS FAILURE(S)`);
  process.exit(1);
}
console.log('\nUAT READINESS SMOKE PASSED');
