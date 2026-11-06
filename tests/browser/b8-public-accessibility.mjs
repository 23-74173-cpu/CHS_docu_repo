// Anonymous, GET-only B8 regression for public mobile touch targets, contrast,
// and page-level horizontal overflow. Requires the already-running local app.
import assert from 'node:assert/strict';
import AxeBuilder from '@axe-core/playwright';
import { chromium } from 'playwright';

const base = process.env.BASE_URL || 'http://127.0.0.1:8000';
const origin = new URL(base);
assert.ok(['127.0.0.1', 'localhost'].includes(origin.hostname) && origin.protocol === 'http:');
assert.ok(!origin.username && !origin.password);

const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext();
  const page = await context.newPage();
  let writes = 0;
  let blockedExternalGets = 0;
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route => {
    const request = route.request();
    if (request.method() !== 'GET') {
      writes++;
      return route.abort();
    }
    if (new URL(request.url()).origin !== origin.origin) {
      blockedExternalGets++;
      return route.abort();
    }
    return route.continue();
  });

  for (const width of [320, 360, 390]) {
    await page.setViewportSize({ width, height: 844 });
    for (const path of ['/', '/login']) {
      const response = await page.goto(new URL(path, base).href, { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200, `${path} renders at ${width}px`);
      const pageOverflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      assert.ok(pageOverflow <= 1, `${path} has no page-level horizontal overflow at ${width}px (overflow ${pageOverflow}px)`);

      const contrast = await new AxeBuilder({ page }).withRules(['color-contrast']).analyze();
      assert.deepEqual(contrast.violations.map(violation => violation.nodes.map(node => node.target)), [], `${path} has no detected text contrast failures at ${width}px`);

      if (path === '/') {
        const targets = await page.evaluate(() => {
          const visible = element => {
            const style = getComputedStyle(element);
            const box = element.getBoundingClientRect();
            return style.visibility !== 'hidden' && box.width > 0 && box.height > 0
              && !element.closest('[hidden],[inert],[aria-hidden="true"]');
          };
          const dimensions = element => {
            const box = element.getBoundingClientRect();
            return { width: box.width, height: box.height };
          };
          return {
            interactive: Array.from(document.querySelectorAll('button, a[href], input:not([type="hidden"]), select, textarea, [role="button"]'))
              .filter(element => visible(element) && !element.matches('.skip-link'))
              .map(element => ({
                label: element.getAttribute('aria-label') || element.textContent.trim().replace(/\s+/g, ' ') || element.getAttribute('href'),
                ...dimensions(element),
              })),
            carousel: Array.from(document.querySelectorAll('.logo-dot')).filter(visible).map(dimensions),
            contacts: Array.from(document.querySelectorAll('.committee-contact')).filter(visible).map(dimensions),
            backToTop: dimensions(document.querySelector('.to-top')),
          };
        });
        for (const target of targets.interactive) {
          assert.ok(target.width >= 44 && target.height >= 44, `landing target "${target.label}" is at least 44×44px (${Math.round(target.width)}×${Math.round(target.height)})`);
        }
        assert.ok(targets.carousel.length > 0);
        for (const target of [...targets.carousel, ...targets.contacts, targets.backToTop]) {
          assert.ok(target.width >= 44 && target.height >= 44, `landing touch target is at least 44×44px (${Math.round(target.width)}×${Math.round(target.height)})`);
        }
        await page.locator('.skip-link').focus();
        const skipTarget = await page.locator('.skip-link').boundingBox();
        assert.ok(skipTarget.width >= 44 && skipTarget.height >= 44, 'focused skip link has a 44×44px target');

        await page.locator('#burger').click();
        await page.locator('#mobileMenu.open').waitFor();
        const drawerTargets = await page.locator('#mobileMenu a[href], #mobileMenu button').evaluateAll(elements => elements
          .filter(element => getComputedStyle(element).visibility !== 'hidden' && !element.closest('[hidden],[inert]'))
          .map(element => {
            const box = element.getBoundingClientRect();
            return { label: element.getAttribute('aria-label') || element.textContent.trim() || element.getAttribute('href'), width: box.width, height: box.height };
          }));
        for (const target of drawerTargets) {
          assert.ok(target.width >= 44 && target.height >= 44, `drawer target "${target.label}" is at least 44×44px (${Math.round(target.width)}×${Math.round(target.height)})`);
        }
        await page.keyboard.press('Escape');
      }
    }
  }

  assert.equal(writes, 0, 'the audit sends no non-GET requests');
  assert.deepEqual(errors, []);
  await context.close();
  console.log(`PASS: anonymous / and /login at 320/360/390px; landing touch targets, drawer, contrast, no page overflow, zero writes, ${blockedExternalGets} external GETs blocked, no JS errors.`);
} finally {
  await browser.close();
}
