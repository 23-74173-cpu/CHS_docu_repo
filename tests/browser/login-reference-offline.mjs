// Production presentation with Blade's server-only branches replaced by inert fixtures.
// Never boots Laravel, reads configuration, or contacts authentication endpoints.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const view = read('resources/views/auth/login.blade.php');
let markup = view.slice(view.indexOf('<div class="institutional-login-stage">'), view.indexOf('  @if(in_array(app()->environment()'));
const errorStart = markup.indexOf('@if($errors->any())');
const formStart = markup.indexOf('<form method="POST"');
assert.ok(errorStart > 0 && formStart > errorStart);
markup = markup.slice(0, errorStart) + markup.slice(formStart);
markup = markup.replace(/@if\([^\n]*?@endif/g, '')
  .replaceAll("{{ route('home') }}", '/')
  .replaceAll("{{ $action ?? route('login.store') }}", '/login')
  .replaceAll("{{ route('google.redirect') }}", '/auth/google/redirect')
  .replaceAll("{{ old('email') }}", '')
  .replace('@csrf', '<input type="hidden" name="_token" value="offline-not-a-token">')
  .replace(/<x-brand-logo[^>]*\/>/, '<span class="ui-img"><img src="/assets/logos/chs-sc-logo.webp" alt="CHS Student Council" width="56" height="56" style="width:100%;height:100%;object-fit:contain"></span>')
  .replaceAll('<x-icon name="mail" />', '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg>')
  .replaceAll('<x-icon name="lock" />', '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="4" y="10" width="16" height="12" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/></svg>');
assert.doesNotMatch(markup, /@if|\{\{|<x-/);
const script = view.slice(view.indexOf("  document.getElementById('toggle-password')"), view.indexOf('</script>'));
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  const errors = [];
  let unexpectedRequests = 0;
  page.on('pageerror', error => errors.push(error.message));
  const assets = new Set(['login-waves.svg', 'login-campus.svg', 'logos/chs-sc-logo.webp']);
  await page.route('**/*', route => {
    const request = route.request();
    const url = new URL(request.url());
    const asset = url.pathname.replace(/^\/assets\//, '');
    if (request.method() === 'GET' && url.origin === 'http://login.test' && assets.has(asset)) {
      return route.fulfill({ body: readFileSync(new URL(`../../public/assets/${asset}`, import.meta.url)), contentType: asset.endsWith('.svg') ? 'image/svg+xml' : 'image/webp' });
    }
    unexpectedRequests++;
    return route.abort();
  });
  await page.setContent(`<base href="http://login.test/"><style>*{box-sizing:border-box}body{margin:0} ${read('public/css/ui.css')} ${read('public/css/selected-reworks.css')}</style>${markup}</div>`);
  await page.addScriptTag({ content: script });
  await page.evaluate(() => Promise.all(Array.from(document.images, image => image.decode())));
  for (const width of [1440, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: width > 800 ? 1000 : 900 });
    const metrics = await page.evaluate(() => {
      const card = document.querySelector('.institutional-login');
      return {
        overflow: document.documentElement.scrollWidth > innerWidth,
        columns: getComputedStyle(card).gridTemplateColumns.split(' ').length,
        aside: getComputedStyle(document.querySelector('.institutional-visual')).display,
        controls: Array.from(document.querySelectorAll('input:not([type=hidden]),button,.institutional-google'), node => ({ height: node.getBoundingClientRect().height, left: node.getBoundingClientRect().left, right: node.getBoundingClientRect().right })),
      };
    });
    assert.equal(metrics.overflow, false, `${width}: no horizontal overflow`);
    assert.equal(metrics.columns, width <= 800 ? 1 : 2);
    assert.equal(metrics.aside === 'none', width <= 800);
    assert.ok(metrics.controls.every(control => control.height >= 44 && control.left >= 0 && control.right <= width));
    await page.locator('#email').focus();
    await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'password');
    await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'toggle-password');
    await page.locator('#toggle-password').click();
    assert.equal(await page.getAttribute('#password', 'type'), 'text');
    assert.equal(await page.getAttribute('#toggle-password', 'aria-label'), 'Hide password');
    await page.locator('#toggle-password').click();
    assert.equal(await page.getAttribute('#password', 'type'), 'password');
    assert.equal(await page.locator('#password').evaluate(node => getComputedStyle(node).backgroundColor), 'rgb(255, 255, 255)');
    assert.equal(await page.locator('form').evaluate(form => form.checkValidity()), false);
    await page.evaluate(() => { document.activeElement.blur(); scrollTo(0, 0); });
    await page.screenshot({ path: `/tmp/opencode/login-redesign-${width}.png`, fullPage: true });
  }
  await page.emulateMedia({ reducedMotion: 'reduce' });
  assert.deepEqual(errors, []);
  assert.equal(unexpectedRequests, 0, 'no live requests, OAuth or submissions');
  console.log('PASS: ivory/campus login at 1440/1024/768/390/320px, 44px controls, keyboard order, password toggle, white inputs, invalid-empty form; no app, DB or live network.');
} finally {
  await browser.close();
}
