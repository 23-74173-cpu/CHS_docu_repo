// Focused non-destructive browser acceptance for Phase 4-6 route boundaries.
// Uses the persistent unified UAT fixtures; it never migrates or seeds.

import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD is required through the private QA handoff.');

const { base, stop } = await bootApp({ uatPassword: password });
const browser = await launchBrowser(chromium);

async function login(page, email, portal = 'member') {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

async function status(page, route) {
  const response = await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
  return response?.status();
}

try {
  const memberContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const member = await memberContext.newPage();
  await login(member, 'uat.cfim.member@example.test');

  ok(await status(member, '/member/search') === 200, 'Phase 5 member unified search is reachable');
  ok(await member.getByRole('heading', { level: 1, name: /Search/i }).count() === 1,
    'Phase 5 search page renders its heading');
  ok(await status(member, '/member/tasks') === 200, 'Phase 5 My tasks is reachable');
  ok(await member.getByText('Open actions', { exact: true }).count() === 1,
    'Phase 5 My tasks renders the open-actions count');

  const forbiddenExport = await status(member, '/admin/documents/export');
  ok(forbiddenExport === 403, 'Phase 6 member is denied the admin CSV export');

  await member.close();
  await memberContext.close();

  const adminContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const admin = await adminContext.newPage();
  await login(admin, 'uat.adviser@example.test', 'admin');

  const exportResponse = await admin.context().request.get(`${base}/admin/documents/export`);
  ok(exportResponse.status() === 200, 'Phase 6 authorized admin CSV export responds successfully');
  ok((exportResponse.headers()['content-type'] || '').includes('text/csv'),
    'Phase 6 export responds with CSV content type');
  const csv = await exportResponse.text();
  ok(csv.includes('Title') || csv.includes('title'), 'Phase 6 CSV includes a title column');
  ok(!csv.includes('=') || !csv.split('\n').some((row) => row.includes('=HYPERLINK')),
    'Phase 6 CSV does not emit a raw formula hyperlink');

  // A version id that cannot exist; document 1 may be a real seeded, downloadable fixture.
  const versionDownload = await admin.context().request.get(`${base}/admin/documents/1/versions/999999999/download`, { maxRedirects: 0 });
  ok([403, 404].includes(versionDownload.status()),
    'Phase 4 nonexistent or unauthorized version download is denied safely');

  await admin.close();
  await adminContext.close();
} finally {
  await browser.close();
  await stop();
}

finish('PHASE 4-6 BROWSER ACCEPTANCE');
