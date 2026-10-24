// ONE-OFF: mirror the developer suite's exact submit method (removeAttribute +
// native form.submit()) at 320px and 1280px, to separate product bug from
// harness artifact.
//
// Run alone: node qa-audit/tests/repro-native-submit.mjs

import { randomBytes } from 'node:crypto';
import { bootApp, importPlaywright, launchBrowser } from '../../tests/browser/lib/app-server.mjs';

const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({
  uatPassword: password,
  seeds: [
    { name: 'CFIM Browser Member', email: 'browser.cfim@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Auditor' }, { committee_key: 'chear', position: 'Member' }] },
  ],
});
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);

const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);

for (const width of [320, 1280]) {
  const page = await browser.newPage({ viewport: { width, height: 900 } });
  page.on('pageerror', (e) => console.log(`[${width}] PAGEERR`, String(e).slice(0, 200)));
  await page.goto(`${base}/login`);
  await page.fill('#email', 'browser.cfim@g.batstate-u.edu.ph');
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((u) => u.pathname.startsWith('/member/'), { timeout: 20000 });

  await page.goto(`${base}/member/committee-requests/cads/create`);
  await page.fill('#document-type', 'Project proposal');
  await page.fill('#document-link', 'https://example.test/proposal.pdf');
  await page.fill('#project-title', `Native ${width}`);
  await page.fill('#position-category', 'Student organization');
  await page.fill('#specified-position', 'Project officer');
  await page.fill('#finalization-status', 'Final');
  await page.check('#consent');

  const n = await page.locator('form[action*="/member/committee-requests/cads"]').count();
  console.log(`[${width}] matching forms: ${n}`);

  await page.locator('form[action*="/member/committee-requests/cads"]').evaluate((form) => {
    form.removeAttribute('data-confirm');
    form.submit();
  });

  try {
    await page.waitForURL((u) => u.pathname === '/member/committee-requests', { timeout: 12000 });
    console.log(`[${width}] OK navigated to ${new URL(page.url()).pathname}`);
  } catch (e) {
    const body = await page.locator('body').textContent();
    const alert = await page.locator('.alert-danger').allTextContents().catch(() => []);
    console.log(`[${width}] FAILED waitForURL. url=${new URL(page.url()).pathname} alert=${JSON.stringify(alert)} err=${String(e).slice(0, 120)}`);
    console.log(`[${width}] body has 'Repro'?`, body.includes(`Native ${width}`));
  }
  await page.close();
}

await browser.close();
await stop();
process.exit(0);
