// Verify public leadership cards render when the optional directory is hidden.
// Run with: node tests/browser/leadership-cards.mjs

import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const { base, stop } = await bootApp();
const browser = await launchBrowser(chromium);

const leaders = [
  'Mr. Marwin Paul B. Balboa',
  'Pepino, Carl Steven, Tengco',
  'Villacrusis, JC Zylene, Castillo',
  'Falces, Robbie Andrei, Del Valle',
];

try {
  for (const viewport of [
    { name: 'desktop', width: 1440, height: 1000 },
    { name: 'tablet', width: 768, height: 1000 },
    { name: 'mobile', width: 375, height: 900 },
  ]) {
    const page = await browser.newPage({ viewport: { width: viewport.width, height: viewport.height } });
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));

    await page.goto(`${base}/`, { waitUntil: 'networkidle' });
    await page.locator('#leadership').scrollIntoViewIfNeeded();
    await page.waitForTimeout(250);

    ok(errors.length === 0, `${viewport.name} landing page has no JavaScript errors`);
    ok(await page.locator('#leadership .leader-card').count() === 4, `${viewport.name} renders four leadership cards`);
    const layout = await page.locator('#leadership .leader-card').evaluateAll((cards) => cards.map((card) => {
      const rect = card.getBoundingClientRect();
      return { width: rect.width, height: rect.height };
    }));
    ok(layout.every((card) => card.width > 0 && card.height > 0), `${viewport.name} leadership cards have visible dimensions`);
    ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), `${viewport.name} has no horizontal overflow`);
    const portraits = await page.locator('#leadership .leader-card img').evaluateAll((images) => images.map((image) => image.getAttribute('src')));
    ok(portraits.length === 4 && ['balboa.webp', 'pepino.webp', 'villacrusis.webp', 'falces.webp'].every((file) => portraits.some((src) => src?.includes(file))), `${viewport.name} preserves all four leadership portraits`);
    for (const leader of leaders) {
      ok((await page.locator('#leadership').textContent()).includes(leader), `${viewport.name} renders ${leader}`);
    }
    await page.close();
  }
} finally {
  await browser.close();
  await stop();
}

finish('LEADERSHIP CARDS');
