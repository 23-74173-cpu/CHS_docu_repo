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
    ok(await page.locator('#appSidebar .side-links').evaluate((node) => getComputedStyle(node).overflowY === 'auto'), `[${width}px] sidebar navigation exposes independent scrolling`);

    if (width < 1024) await page.locator('#sidebarToggle').click();
    await page.locator('.side-link[href$="/member/documents"]').click();
    await page.waitForURL((url) => url.pathname === '/member/documents');
    const workspaceTrigger = page.getByRole('button', { name: 'Open UIM navigation' });
    await workspaceTrigger.click();
    const workspaceNavigation = page.locator('#workspaceNavModal');
    await workspaceNavigation.waitFor({ state: 'visible' });
    ok(await workspaceNavigation.getAttribute('aria-modal') === 'true', `[${width}px] Documents shell exposes its navigation dialog`);
    ok(await workspaceNavigation.getByRole('link', { name: 'Documents' }).getAttribute('aria-current') === 'page', `[${width}px] workspace navigation marks Documents as current`);
    await page.keyboard.press('Escape');
    await workspaceNavigation.waitFor({ state: 'hidden' });
    ok(await workspaceTrigger.evaluate((element) => document.activeElement === element), `[${width}px] workspace navigation restores focus`);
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
  const cfimPanel = landing.locator('#mainPanels #committee-cfim');
  await cfimPanel.waitFor();
  const publicRequest = cfimPanel.locator('a[href="/request/cfim"]');
  ok(await publicRequest.count() === 1, 'public CFIM request action links to its configured form route');
  ok(await publicRequest.getAttribute('target') === '_blank', 'public form link opens separately from the landing page');
  ok(new URL(landing.url()).pathname === '/', 'public request form link does not force a member login');

  await landing.goto(`${base}/login`, { waitUntil: 'networkidle' });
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
