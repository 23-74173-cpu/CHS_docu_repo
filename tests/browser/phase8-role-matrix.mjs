// Read-only, authenticated route/role acceptance for the persistent synthetic
// browser schema. Login may refresh each fixture user's active session; all
// subsequent requests are GET-only. State and screenshots must stay private.
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const base = process.env.RESPONSIVE_TEST_BASE_URL || 'http://127.0.0.1:8002';
const password = process.env.UAT_PASSWORD;
const authDir = process.env.UIM_QA_AUTH_DIR;
const evidenceDir = process.env.UIM_QA_EVIDENCE_DIR;

if (process.env.UIM_UNIFIED_QA !== '1'
  || process.env.UIM_QA_ROLE !== 'browser'
  || new URL(base).hostname !== '127.0.0.1'
  || new URL(base).port !== (process.env.UIM_QA_APP_PORT || '8002')
  || !password
  || !authDir
  || !evidenceDir
  || !fs.statSync(authDir).isDirectory()
  || !fs.statSync(evidenceDir).isDirectory()) {
  throw new Error('Phase 8 role matrix requires the verified persistent-browser target and private evidence paths.');
}

const accounts = [
  { key: 'cfim-member', email: 'uat.cfim.member@example.test', portal: 'member', committees: ['cfim'], committeeRequests: true, cfimDocument: true },
  { key: 'chear-member', email: 'uat.chear.member@example.test', portal: 'member', committees: ['chear'], committeeRequests: false, cfimShared: true },
  { key: 'cads-facilitating-officer', email: 'uat.cads.member@example.test', portal: 'member', committees: ['cads'], committeeRequests: true },
  { key: 'multi-committee-member', email: 'uat.multi.committee@example.test', portal: 'member', committees: ['cfim', 'chear', 'cads'], committeeRequests: true },
  { key: 'cads-secretariat', email: 'uat.cads.secretariat@example.test', portal: 'member', committees: ['cads'], committeeRequests: true },
  { key: 'unassigned-member', email: 'uat.unassigned@example.test', portal: 'member', committees: [], committeeRequests: false },
  { key: 'president', email: 'uat.higher.executive@example.test', portal: 'admin', executive: true, cfimDocument: true },
  { key: 'vp-internal', email: 'uat.vp.internal@example.test', portal: 'admin', executive: true, cfimDocument: false },
  { key: 'vp-external', email: 'uat.vp.external@example.test', portal: 'admin', executive: true, cfimDocument: false },
  { key: 'adviser', email: 'uat.adviser@example.test', portal: 'admin', adviser: true },
];

const results = [];
const browserErrors = [];
const browser = await chromium.launch({ headless: true });

async function checkRoute(page, account, route, expectedStatus) {
  const response = await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
  const status = response?.status() ?? 0;
  const pathname = new URL(page.url()).pathname;
  const expectedPath = new URL(route, base).pathname;
  const content = (await page.locator('body').innerText()).replace(/\s+/g, ' ').trim();
  const statusOkay = status === expectedStatus;
  const pathOkay = pathname === expectedPath;
  const stateOkay = expectedStatus === 403
    ? await page.getByRole('heading', { name: 'Not allowed here', exact: true }).count() === 1
    : await page.locator('main').count() === 1;
  results.push({ role: account.key, route, expectedStatus, actualStatus: status, pathnameOkay: pathOkay, contentOkay: stateOkay, status: statusOkay && pathOkay && stateOkay ? 'PASS' : 'FAIL' });
  if (!statusOkay || !pathOkay || !stateOkay) {
    throw new Error(`${account.key} ${route}: expected ${expectedStatus}, got ${status}; path/content mismatch`);
  }

  return content;
}

try {
  for (const account of accounts) {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    page.on('pageerror', (error) => browserErrors.push({ role: account.key, type: 'pageerror', message: error.message }));
    page.on('requestfailed', (request) => browserErrors.push({ role: account.key, type: 'requestfailed', url: new URL(request.url()).pathname, error: request.failure()?.errorText ?? 'unknown' }));

    const loginResponse = await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
    if (loginResponse?.status() !== 200) throw new Error(`${account.key}: login page did not return HTTP 200`);
    if (await page.locator('#email').getAttribute('autocomplete') !== 'email'
      || await page.locator('#password').getAttribute('autocomplete') !== 'current-password') {
      throw new Error(`${account.key}: login fields are missing expected autocomplete semantics`);
    }
    await page.locator('#email').fill(account.email);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: /sign in|log in/i }).click();
    await page.waitForURL((url) => url.pathname.startsWith(`/${account.portal}/`), { timeout: 15000 });
    await page.waitForLoadState('networkidle');

    const dashboardPath = `/${account.portal}/dashboard`;
    const dashboardContent = await checkRoute(page, account, dashboardPath, 200);
    const dashboardImage = path.join(evidenceDir, `role-${account.key}-dashboard-1440.png`);
    await page.screenshot({ path: dashboardImage, fullPage: true, animations: 'disabled' });
    fs.chmodSync(dashboardImage, 0o600);

    const statePath = path.join(authDir, `${account.key}.json`);
    await context.storageState({ path: statePath });
    fs.chmodSync(statePath, 0o600);

    if (account.portal === 'member') {
      for (const route of ['/member/profile', '/member/documents', '/member/search', '/member/tasks', '/member/requests']) {
        await checkRoute(page, account, route, 200);
      }
      await checkRoute(page, account, '/member/committee-requests', account.committees.length > 0 ? 200 : 403);
      await checkRoute(page, account, '/member/guest-requests', account.committees.length > 0 ? 200 : 403);
      const documents = await checkRoute(page, account, '/member/documents', 200);
      if (typeof account.cfimDocument === 'boolean'
        && documents.includes('UAT CFIM Budget Document') !== account.cfimDocument) {
        throw new Error(`${account.key}: document visibility does not match its committee assignment`);
      }
      if (account.key === 'multi-committee-member') {
        const selector = page.locator('#active-committee');
        if (await selector.count() !== 1 || await selector.locator('option').count() !== 3) {
          throw new Error('Multi-committee selector does not expose exactly the three assigned contexts');
        }
      }
      if (account.cfimShared) {
        const shared = await checkRoute(page, account, '/member/documents?tab=shared', 200);
        if (!shared.includes('UAT CFIM Budget Document')) throw new Error('CHEAR member did not see the explicitly shared CFIM document');
      }
      if (account.key === 'unassigned-member' && documents.includes('UAT CFIM Budget Document')) {
        throw new Error('Unassigned member can see a committee document');
      }
      await checkRoute(page, account, '/admin/dashboard', 403);
      await checkRoute(page, account, '/admin/documents', 403);
      const requestContent = await page.goto(`${base}/member/committee-requests`, { waitUntil: 'networkidle' }).then(async (response) => ({
        status: response?.status() ?? 0,
        text: (await page.locator('body').innerText()).replace(/\s+/g, ' ').trim(),
      }));
      if (requestContent.status === 200
        && requestContent.text.includes('UAT document tracking request') !== Boolean(account.committeeRequests)) {
        throw new Error(`${account.key}: committee-request visibility crossed its assignment scope`);
      }
      if (account.key === 'cfim-member' || account.key === 'unassigned-member') {
        await page.goto(`${base}/member/documents`, { waitUntil: 'networkidle' });
        const screenshot = path.join(evidenceDir, `role-${account.key}-documents-1440.png`);
        await page.screenshot({ path: screenshot, fullPage: true, animations: 'disabled' });
        fs.chmodSync(screenshot, 0o600);
      }
    } else {
      await checkRoute(page, account, '/admin/analytics', 200);
      await checkRoute(page, account, '/admin/requests', 200);
      await checkRoute(page, account, '/admin/committee-requests', 200);
      await checkRoute(page, account, '/member/dashboard', 403);

      const sensitive = [
        '/admin/documents',
        '/admin/members',
        '/admin/content',
        '/admin/committees',
        '/admin/administrators',
        '/admin/committee-workflow-authorities',
        '/admin/council-roster',
      ];
      for (const route of sensitive) await checkRoute(page, account, route, account.adviser ? 200 : 403);

      if (typeof account.cfimDocument === 'boolean'
        && dashboardContent.includes('UAT CFIM Budget Document') !== account.cfimDocument) {
        throw new Error(`${account.key}: dashboard document visibility does not match its admin scope`);
      }
      if (account.executive) {
        await page.goto(`${base}/admin/requests`, { waitUntil: 'networkidle' });
        const requestBody = await page.locator('body').innerText();
        const directDocumentLinks = await page.locator('a[href*="/admin/documents/"][href*="/download"]').count();
        if (requestBody.includes('UAT CFIM Budget Document') || directDocumentLinks > 0) {
          throw new Error(`${account.key}: executive request view exposed document-level content`);
        }
      }
      if (account.key === 'adviser') {
        await page.goto(`${base}/admin/documents`, { waitUntil: 'networkidle' });
        const screenshot = path.join(evidenceDir, 'role-adviser-documents-1440.png');
        await page.screenshot({ path: screenshot, fullPage: true, animations: 'disabled' });
        fs.chmodSync(screenshot, 0o600);
      }
    }

    await context.close();
  }
} finally {
  await browser.close();
}

const output = {
  target: new URL(base).origin,
  mode: 'normal synthetic login; GET-only after authentication',
  roles: accounts.map(({ key }) => key),
  routeChecks: results.length,
  passed: results.filter((result) => result.status === 'PASS').length,
  failed: results.filter((result) => result.status === 'FAIL').length,
  browserErrors,
  results,
};
const reportPath = path.join(evidenceDir, 'role-route-matrix.json');
fs.writeFileSync(reportPath, JSON.stringify(output, null, 2), { mode: 0o600 });
console.log(JSON.stringify({ roles: output.roles.length, routeChecks: output.routeChecks, passed: output.passed, failed: output.failed, browserErrors: browserErrors.length, evidence: path.basename(reportPath) }, null, 2));
if (output.failed > 0 || browserErrors.some((error) => error.type === 'pageerror')) process.exitCode = 1;
