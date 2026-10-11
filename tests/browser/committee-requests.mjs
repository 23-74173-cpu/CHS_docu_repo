import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: [
    { name: 'CFIM Browser Member', email: 'browser.cfim@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Auditor' }, { committee_key: 'chear', position: 'Member' }] },
    { name: 'CADS Browser Member', email: 'browser.cads@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cads' },
    { name: 'Admin Browser User', email: 'browser.admin@g.batstate-u.edu.ph', password: 'pw123456', role: 'admin' },
  ],
});
const browser = await launchBrowser(chromium);

async function login(page, email, portal = 'member') {
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

try {
  const guest = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await guest.goto(`${base}/member/committee-requests/cads/create`);
  ok(new URL(guest.url()).pathname === '/login', 'guest request action redirects to login');
  await guest.close();

  for (const width of [320, 375, 430, 768, 1024, 1280, 1440, 1920]) {
    const submitter = await browser.newPage({ viewport: { width, height: 900 } });
    await login(submitter, 'browser.cfim@g.batstate-u.edu.ph');
    await submitter.goto(`${base}/member/committee-requests/cads/create`);
    if (width === 1280) {
      ok(await submitter.locator('#active-committee').count() === 1, '[1280px] multi-committee selector is visible');
      ok(await submitter.locator('#active-committee option').count() === 2, '[1280px] selector contains only assigned committees');
      await submitter.selectOption('#active-committee', 'chear');
      ok(await submitter.locator('#active-committee').inputValue() === 'chear', '[1280px] active committee switches securely');
    }
    await submitter.fill('#document-type', 'Project proposal');
    await submitter.fill('#document-link', 'https://example.test/proposal.pdf');
    await submitter.fill('#project-title', `Browser request ${width}`);
    await submitter.fill('#position-category', 'Student organization');
    await submitter.fill('#specified-position', 'Project officer');
    await submitter.fill('#finalization-status', 'Final');
    await submitter.check('#consent');
    await submitter.locator('form[action*="/member/committee-requests/cads"]').evaluate((form) => { form.removeAttribute('data-confirm'); form.submit(); });
    await submitter.waitForURL((url) => url.pathname === '/member/committee-requests');
    ok((await submitter.locator('body').textContent()).includes('CADS'), `[${width}px] submitted request appears in member workspace`);
    await submitter.close();
  }

  const target = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await login(target, 'browser.cads@g.batstate-u.edu.ph');
  await target.goto(`${base}/member/committee-requests`);
  await target.getByRole('button', { name: 'Approve' }).first().click();
  await target.waitForLoadState('networkidle');
  ok((await target.locator('body').textContent()).includes('Approved'), 'target committee can approve the request');
  await target.close();

  const admin = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(admin, 'browser.admin@g.batstate-u.edu.ph', 'admin');
  await admin.goto(`${base}/admin/members?modal=memberModal`);
  await admin.fill('#mm-name', 'Managed Multi Assignment');
  await admin.fill('#mm-email', 'managed.multi@g.batstate-u.edu.ph');
  await admin.fill('#mm-password', 'pw123456');
  await admin.fill('#mm-password-confirmation', 'pw123456');
  await admin.selectOption('#assignment-0-committee', 'cfim');
  await admin.fill('#assignment-0-position', 'Auditor');
  await admin.click('#addMemberAssignment');
  await admin.selectOption('#assignment-1-committee', 'chear');
  await admin.fill('#assignment-1-position', 'Member');
  await admin.locator('#memberModalForm').evaluate((form) => { form.removeAttribute('data-confirm'); form.submit(); });
  await admin.waitForURL((url) => url.pathname === '/admin/members');
  ok((await admin.locator('body').textContent()).includes('Managed Multi Assignment'), '[1280px] admin can create one account with multiple assignments');
  await admin.close();
} finally {
  await browser.close();
  await stop();
}

finish('COMMITTEE REQUEST BROWSER');
