// ONE-OFF CLASSIFICATION: is "forward navigation restores active state" a real
// bug or a race in the developer's assertion? Seeds full content + UAT fixtures,
// then re-checks after waiting up to 6s for the async swap to settle.
//
// Run alone: node qa-audit/tests/repro-portal-nav.mjs

import { randomBytes } from 'node:crypto';
import { bootApp, importPlaywright, launchBrowser } from '../../tests/browser/lib/app-server.mjs';

const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({ uatPassword: password });
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
artisan(['db:seed', '--class=SiteContentSeeder', '--no-interaction']);

artisan([
  'tinker',
  '--execute',
  `$u=App\\Models\\User::where('email','uat.adviser@example.test')->firstOrFail();` +
    `$m=new App\\Models\\Document;$m->committee_key='cfim';$m->uploaded_by=$u->id;` +
    `$m->title='Smoke Budget Report';$m->description='';$m->original_name='smoke.pdf';` +
    `$m->stored_path='smoke-doc.pdf';$m->mime_type='application/pdf';$m->size=1234;` +
    `$m->hash='smokehash';$m->save();echo 'seeded:'.\$m->id;`,
]);

const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);
const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
page.on('pageerror', (e) => console.log('PAGEERR', String(e).slice(0, 160)));

await page.goto(`${base}/login`);
await page.fill('#email', 'uat.adviser@example.test');
await page.fill('#password', password);
await page.locator('button[type=submit]').click();
await page.waitForURL((u) => u.pathname.startsWith('/admin/'), { timeout: 20000 });

const edit = await page.goto(`${base}/admin/committees/cfim`, { waitUntil: 'domcontentloaded' });
console.log('committee edit status:', edit.status(), 'has #name:', await page.locator('#name').count());

await page.goto(`${base}/admin/documents`, { waitUntil: 'domcontentloaded' });
await page.waitForFunction(() => document.body.textContent.includes('Smoke Budget Report'), { timeout: 15000 });
console.log('documents list shows seeded doc');

await page.locator('#appSidebar a[href$="/admin/requests"]').click();
await page.waitForURL('**/admin/requests');
await page.waitForFunction(() => window.__navAlive === undefined || true, { timeout: 2000 }).catch(() => {});
await page.waitForTimeout(600);

await page.goBack();
await page.waitForURL('**/admin/documents*');
await page.waitForFunction(() => document.body.textContent.includes('Smoke Budget Report'), { timeout: 15000 });
await page.waitForTimeout(600);

await page.goForward();
await page.waitForURL('**/admin/requests');

let elapsed = 0;
let active = false;
for (let i = 0; i < 60; i++) {
  active = await page.locator('#appSidebar a[href$="/admin/requests"].active').count() === 1;
  if (active) break;
  await page.waitForTimeout(100);
  elapsed += 100;
}
const ariaCurrent = await page.locator('#appSidebar a[href$="/admin/requests"]').getAttribute('aria-current');
console.log(`forward active-after-wait: active=${active} elapsedMs=${elapsed} aria-current=${ariaCurrent}`);

await browser.close();
await stop();
process.exit(0);
