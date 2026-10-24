// ONE-OFF REPRO: is the committee-request create flow broken, or is the
// developer's browser test stale? Boots the app, logs in as an active CADS
// member, opens the create form, submits it exactly like the developer test,
// and dumps the resulting URL + any validation errors.
//
// Run alone (it seeds chs_uim_test): node qa-audit/tests/repro-committee-create.mjs

import { randomBytes } from 'node:crypto';
import { bootApp, importPlaywright, launchBrowser } from '../../tests/browser/lib/app-server.mjs';

const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);

const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);
const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

page.on('console', (m) => { if (m.type() === 'error') console.log('CONSOLE ERR:', m.text().slice(0, 200)); });
page.on('pageerror', (e) => console.log('PAGE ERR:', String(e).slice(0, 200)));

await page.goto(`${base}/login`);
await page.fill('#email', 'uat.cads.member@example.test');
await page.fill('#password', password);
await page.locator('button[type=submit]').click();
await page.waitForURL((u) => u.pathname.startsWith('/member/'), { timeout: 20000 });
console.log('logged in as CADS member ->', new URL(page.url()).pathname);

await page.goto(`${base}/member/committee-requests/cads/create`);
console.log('create form fields present:', await page.locator('#document-type').count(), await page.locator('#consent').count());

await page.fill('#document-type', 'Project proposal');
await page.fill('#document-link', 'https://example.test/proposal.pdf');
await page.fill('#project-title', 'Repro request');
await page.fill('#position-category', 'Student organization');
await page.fill('#specified-position', 'Project officer');
await page.fill('#finalization-status', 'Final');
await page.check('#consent');

const form = page.locator('form[action*="/member/committee-requests/cads"]');
console.log('matching forms:', await form.count());

const resp = await form.evaluate(async (f) => {
  f.removeAttribute('data-confirm');
  const fd = new FormData(f);
  const r = await fetch(f.action, { method: 'POST', body: fd, redirect: 'follow', credentials: 'same-origin' });
  const text = await r.text();
  return { status: r.status, url: r.url, len: text.length, snippet: text.replace(/\s+/g, ' ').slice(0, 400) };
});
console.log('POST result:', JSON.stringify(resp, null, 2));

await page.goto(`${base}/member/committee-requests`);
const body = await page.locator('body').textContent();
console.log('index contains "Repro request":', body.includes('Repro request'));

await browser.close();
await stop();
process.exit(0);
