import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: [
    { name: 'Navigation Member', email: 'navigation.member@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim' },
    { name: 'Navigation Admin', email: 'navigation.admin@g.batstate-u.edu.ph', password: 'pw123456', role: 'admin' },
    { name: 'Navigation Unassigned', email: 'navigation.unassigned@g.batstate-u.edu.ph', password: 'pw123456', role: 'member' },
  ],
});
const browser = await launchBrowser(chromium);

async function login(page, email, portal) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', email);
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

try {
  for (const width of [320, 375, 430, 768, 1024, 1280, 1440, 1920]) {
    const page = await browser.newPage({ viewport: { width, height: 900 } });
    const errors = [];
    page.on('console', (message) => {
      if (message.type() === 'error' && !message.text().includes('Failed to load resource')) errors.push(message.text());
    });
    page.on('pageerror', (error) => errors.push(error.message));

    await login(page, 'navigation.member@g.batstate-u.edu.ph', 'member');
    await page.goto(`${base}/member/dashboard`, { waitUntil: 'networkidle' });
    const brand = await page.locator('.sidebar .brand').evaluate((node) => {
      const image = node.querySelector('img');
      const role = node.querySelector('.brand-role');
      return { width: image?.getBoundingClientRect().width || 0, role: role?.textContent || '' };
    });
    ok(brand.width >= 32, `[${width}px] sidebar seal remains visible`);
    ok(brand.role === '', `[${width}px] member branding has no awkward role suffix`);

    if (width < 1024) await page.locator('#sidebarToggle').click();
    const navigationCount = await page.evaluate(() => performance.getEntriesByType('navigation').length);
    await page.locator('.side-link.active').click();
    await page.waitForTimeout(100);
    ok(new URL(page.url()).pathname === '/member/dashboard', `[${width}px] active navigation keeps the current path`);
    ok(await page.evaluate(() => performance.getEntriesByType('navigation').length) === navigationCount, `[${width}px] active navigation does not reload`);

    if (width < 1024) await page.locator('#sidebarToggle').click();
    await page.locator('.side-link[href$="/member/documents"]').click();
    await page.waitForURL((url) => url.pathname === '/member/documents');
    ok(await page.locator('.side-link.active').getAttribute('href') === `${base}/member/documents`, `[${width}px] different navigation still works`);
    ok(await page.locator('#appSidebar .side-links').evaluate((node) => getComputedStyle(node).overflowY === 'auto'), `[${width}px] sidebar navigation exposes independent scrolling`);
    await page.close();
  }

  const landing = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await landing.goto(base, { waitUntil: 'networkidle' });
  await landing.locator('#contact').scrollIntoViewIfNeeded();
  await landing.evaluate(() => {
    const section = document.querySelector('#contact [data-lazy-section]');
    if (!section) return;
    section.querySelector('.ui-lazy-body').hidden = false;
    section.querySelector('.ui-lazy-skel').hidden = true;
    section.classList.add('is-ready');
  });
  await landing.locator('#mainPanels [data-committee="cfim"]').waitFor();
  await landing.locator('#mainPanels [data-committee="cfim"]').click();
  ok(await landing.locator('#requestModal.open').count() === 1, 'public request action opens the login-gated modal');
  const loginHref = await landing.locator('#requestModal a[href*="/login"]').getAttribute('href');
  ok(loginHref !== null, 'request modal exposes a login destination');
  await landing.goto(new URL(loginHref, base).toString(), { waitUntil: 'networkidle' });
  ok(new URL(landing.url()).pathname === '/login', 'request modal login destination opens the login page');
  await landing.fill('#email', 'navigation.admin@g.batstate-u.edu.ph');
  await landing.fill('#password', 'pw123456');
  await Promise.all([
    landing.waitForURL((url) => url.pathname.startsWith('/admin/')),
    landing.locator('button[type=submit]').click(),
  ]);
  await landing.goto(`${base}/member/committee-requests/cfim/create`, { waitUntil: 'networkidle' });
  ok(await landing.getByRole('heading', { name: 'CFIM request' }).count() === 1, 'admin intended request page renders successfully');
  ok(await landing.locator('.brand-role').textContent() === 'Admin', 'admin branding uses a separate role label');
  await landing.close();

  const unauthorized = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(unauthorized, 'navigation.unassigned@g.batstate-u.edu.ph', 'member');
  await unauthorized.goto(`${base}/member/committee-requests/cfim/create`, { waitUntil: 'networkidle' });
  ok((await unauthorized.locator('body').textContent()).includes('Not allowed here'), 'unassigned member receives a proper 403 page');
  await unauthorized.close();
} finally {
  await browser.close();
  await stop();
}

finish('NAVIGATION AND REQUEST FLOW');
