// Anonymous local login presentation only. Never authenticate, click demo/Google
// sign-in, or allow a non-GET request. Requires an already-running local app.
import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base = process.env.BASE_URL || 'http://127.0.0.1:8000';
const origin = new URL(base);
assert.ok(['127.0.0.1', 'localhost'].includes(origin.hostname) && origin.protocol === 'http:');
assert.ok(!origin.username && !origin.password);
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  const errors = [];
  let writes = 0;
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route => {
    const request = route.request();
    if (request.method() !== 'GET') { writes++; return route.abort(); }
    if (new URL(request.url()).origin !== origin.origin) return route.abort();
    return route.continue();
  });
  for (const width of [1448, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: width === 1448 ? 1086 : 900 });
    const response = await page.goto(new URL('/login', base).href, { waitUntil: 'networkidle' });
    assert.equal(response.status(), 200);
    const form = page.locator('.institutional-form form');
    assert.equal(await form.count(), 1);
    assert.equal(await form.getAttribute('method'), 'POST');
    assert.equal(await form.locator('[name="_token"]').count(), 1);
    assert.ok((await page.getAttribute('.institutional-google', 'href')).endsWith('/auth/google/redirect'));
    assert.equal(await page.evaluate(() => document.activeElement.id === 'email'), false, 'no forced autofocus');
    const geometry = await page.locator('.institutional-login').evaluate(node => {
      const box = node.getBoundingClientRect();
      return { left: box.left, right: box.right, width: box.width, columns: getComputedStyle(node).gridTemplateColumns.split(' ').length, overflow: document.documentElement.scrollWidth > innerWidth };
    });
    assert.equal(geometry.columns, width <= 800 ? 1 : 2);
    assert.ok(geometry.left >= 0 && geometry.right <= width && geometry.width <= 1300);
    assert.equal(geometry.overflow, false, 'no horizontal overflow at narrow widths');
    for (const selector of ['#email', '#password', '#toggle-password', '.institutional-primary', '.institutional-google']) {
      assert.ok((await page.locator(selector).boundingBox()).height >= 44, `${selector} must retain a 44px target`);
    }
    await page.screenshot({ path: `/tmp/opencode/login-reference-${width}.png`, fullPage: true });
    await page.locator('#email').focus();
    await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'password');
    await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'toggle-password');
    await page.fill('#password', 'visibility-check-only');
    await page.locator('#toggle-password').click();
    assert.equal(await page.getAttribute('#password', 'type'), 'text');
    assert.equal(await page.getAttribute('#toggle-password', 'aria-pressed'), 'true');
    assert.equal(await page.locator('#password').evaluate(node => getComputedStyle(node).backgroundColor), 'rgb(255, 255, 255)');
    await page.locator('#toggle-password').click();
    assert.equal(await page.getAttribute('#password', 'type'), 'password');
    assert.equal(await page.getAttribute('#toggle-password', 'aria-pressed'), 'false');
    await page.fill('#password', '');
    await page.locator('.institutional-primary').click();
    assert.equal(await form.evaluate(node => node.checkValidity()), false, 'empty credentials stay client-invalid');
    assert.equal(await form.getAttribute('data-ui-busy'), null, 'native validation must not leave a busy form');
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.evaluate(() => { document.activeElement.blur(); window.scrollTo(0, 0); });
    await page.screenshot({ path: `/tmp/opencode/login-reference-${width}-reduced.png`, fullPage: true });
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    console.log(`PASS: anonymous /login HTTP 200, ${width}px layout, keyboard order, password visibility and native validation.`);
  }
  assert.equal(writes, 0, 'no form or authentication request may reach the application');
  assert.deepEqual(errors, []);
  console.log('PASS: zero login submissions, no JavaScript errors; Google/demo/authentication acceptance remains gated.');
} finally {
  await browser.close();
}
