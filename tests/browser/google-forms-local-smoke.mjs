// Non-destructive public smoke checks. No bootApp(), migrations, seeding or Google POSTs.
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { chromium } from 'playwright';
import { freePort, waitForServer } from './lib/app-server.mjs';

const port = await freePort();
const base = `http://127.0.0.1:${port}`;
const testForm = 'https://forms.gle/sfyLVzK8tvCYisCF9';
const server = spawn('php', ['artisan', 'serve', '--no-reload', '--host=127.0.0.1', `--port=${port}`], {
  env: {
    ...process.env, APP_ENV: 'testing', APP_DEBUG: 'false', APP_URL: base,
    APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
    DB_CONNECTION: 'mysql', DB_DATABASE: 'chs_uim_test', DB_USERNAME: 'chs_test', DB_URL: '',
    SESSION_DRIVER: 'array', CACHE_STORE: 'array', MAIL_MAILER: 'array', QUEUE_CONNECTION: 'sync',
    GUEST_CFIM_FORM_URL_OVERRIDE: testForm, GUEST_CFIM_FORM_ID: '', GUEST_CFIM_FORM_SECRET: '',
    GUEST_CHEAR_FORM_ID: '', GUEST_CHEAR_FORM_SECRET: '', GUEST_CADS_FORM_ID: '', GUEST_CADS_FORM_SECRET: '',
  },
  stdio: 'ignore',
});
let browser;
let checks = 0;
const check = (condition, label) => { assert.ok(condition, label); checks++; console.log(`ok: ${label}`); };
try {
  await waitForServer(base);
  check((await fetch(`${base}/up`)).status === 200, 'existing Laravel health endpoint responds');
  const unsigned = await fetch(`${base}/api/integrations/google-forms/import`, {
    method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: '{}',
  });
  check(unsigned.status === 401, 'unsigned import is rejected without creating a request');
  for (const path of ['/member/committee-requests', '/admin/committee-requests']) {
    const response = await fetch(base + path, { redirect: 'manual' });
    check(response.status === 302 && response.headers.get('location') === `${base}/login`, `${path} remains login-gated`);
  }
  const redirect = await fetch(`${base}/request/cfim`, { redirect: 'manual' });
  check(redirect.status === 302 && redirect.headers.get('location') === testForm, 'CFIM override selects only the supplied test form');

   browser = await chromium.launch();
   for (const width of [1280, 375]) {
     const context = await browser.newContext({ viewport: { width, height: 900 } });
     const page = await context.newPage();
     const errors = [];
     page.on('pageerror', error => errors.push(error.message));
     page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
     // Stop at the external navigation boundary. This is NOT a real Google test.
     await context.route(`${base}/request/cfim`, async route => {
       const response = await route.fetch({ maxRedirects: 0 });
       assert.equal(response.status(), 302);
       assert.equal(response.headers().location, testForm);
      await route.fulfill({ status: 200, contentType: 'text/html', body: `<p>Intercepted destination: ${testForm}</p>` });
    });
    await page.goto(base, { waitUntil: 'networkidle' });
    const link = page.locator('a[href="/request/cfim"]').first();
    check(await link.count() === 1, `${width}px landing exposes the public CFIM link`);
    check(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `${width}px landing has no horizontal overflow`);
    check(errors.length === 0, `${width}px landing has no console errors or uncaught exceptions`);
    const target = await link.getAttribute('target');
    const navigation = target === '_blank' ? page.waitForEvent('popup') : Promise.resolve(page);
    await link.click();
    const destination = await navigation;
    await destination.waitForURL(`${base}/request/cfim`, { waitUntil: 'domcontentloaded', timeout: 10000 }).catch(() => {
      throw new Error(`Unexpected request navigation: ${destination.url()}; browser errors: ${JSON.stringify(errors)}`);
    });
     check((await destination.locator('body').textContent()).includes(`Intercepted destination: ${testForm}`), `${width}px request action reaches the verified redirect boundary without UIM login`);
     if (destination !== page) await destination.close();
     await context.close();
   }
  console.log(`${checks} non-destructive Google Forms public smoke checks passed.`);
} finally {
  if (browser) await browser.close();
  server.kill('SIGTERM');
}
