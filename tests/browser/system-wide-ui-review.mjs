import fs from 'node:fs';
import path from 'node:path';
import { randomBytes } from 'node:crypto';
import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
// Unified QA logs in to the guarded fixtures; legacy runs seed accounts with a throwaway password.
const password = process.env.UIM_UNIFIED_QA === '1'
  ? process.env.UAT_PASSWORD
  : randomBytes(24).toString('hex');
if (!password) throw new Error('UAT_PASSWORD is required for unified browser QA.');
// Unified QA runs write only to their private evidence directory; recreating the tracked
// artifacts/ui-ux-review tree (removed below) is reserved for deliberate legacy refreshes.
if (process.env.UIM_UNIFIED_QA === '1' && !process.env.UIM_QA_EVIDENCE_DIR) {
  throw new Error('Unified QA UI review requires a private UIM_QA_EVIDENCE_DIR.');
}
const outputDir = process.env.UIM_UNIFIED_QA === '1'
  ? path.join(process.env.UIM_QA_EVIDENCE_DIR, 'ui-ux-review')
  : path.resolve('artifacts/ui-ux-review');
const viewports = [
  ['desktop', 1440, 900],
  ['tablet', 768, 1024],
  ['mobile', 375, 812],
];

const accounts = [
  { key: 'adviser', email: 'uat.adviser@example.test', portal: 'admin', routes: adminRoutes(true) },
  { key: 'president', email: 'uat.higher.executive@example.test', portal: 'admin', routes: adminRoutes(false) },
  { key: 'vp-internal', email: 'uat.vp.internal@example.test', portal: 'admin', routes: adminRoutes(false) },
  { key: 'vp-external', email: 'uat.vp.external@example.test', portal: 'admin', routes: adminRoutes(false) },
  { key: 'legacy-admin', email: 'uat.legacy.admin@example.test', portal: 'admin', routes: adminRoutes(true).filter((route) => route !== '/admin/committee-workflow-authorities') },
  { key: 'cfim', email: 'uat.cfim.member@example.test', portal: 'member', routes: memberRoutes('cfim') },
  { key: 'chear', email: 'uat.chear.member@example.test', portal: 'member', routes: memberRoutes('chear') },
  { key: 'cads', email: 'uat.cads.member@example.test', portal: 'member', routes: memberRoutes('cads') },
];

function adminRoutes(adviser) {
  if (!adviser) {
    return ['/admin/dashboard', '/admin/analytics', '/admin/committee-requests'];
  }

  return [
    '/admin/dashboard',
    '/admin/analytics',
    '/admin/committee-requests',
    '/admin/requests',
    '/admin/documents',
    '/admin/content',
    '/admin/committees',
    '/admin/committees/cfim',
    '/admin/members',
    '/admin/administrators',
    '/admin/committee-workflow-authorities',
  ];
}

function memberRoutes(committee) {
  return [
    '/member/dashboard',
    '/member/documents?tab=owned',
    '/member/documents?tab=shared',
    '/member/requests?tab=incoming',
    '/member/requests?tab=outgoing',
    '/member/requests?tab=offers',
    '/member/committee-requests',
    `/member/committee-requests/${committee}/create`,
    '/member/profile',
  ];
}

function screenshotName(account, viewport, route, state = 'page') {
  const routeKey = route.replace(/^\//, '').replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '');
  return `${account}-${viewport}-${routeKey}-${state}.png`;
}

async function login(page, base, account) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', account.email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${account.portal}/`));
}

async function capture(page, base, account, viewportKey, route, index) {
  const consoleErrors = [];
  const runtimeErrors = [];
  const listener = (message) => {
    if (message.type() === 'error' && !message.text().includes('Failed to load resource')) consoleErrors.push(message.text());
  };
  page.on('console', listener);
  page.on('pageerror', (error) => runtimeErrors.push(error.message));

  const response = await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
  await page.waitForTimeout(100);
  const status = response?.status() ?? 0;
  const pathname = new URL(page.url()).pathname;
  const geometry = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    clientWidth: document.documentElement.clientWidth,
    title: document.title,
  }));
  const file = screenshotName(account.key, viewportKey, route);
  await page.screenshot({ path: path.join(outputDir, file), fullPage: true });
  const componentAudit = await page.evaluate(() => {
    const cards = [...document.querySelectorAll('.card, .section-card, .ui-card, .ui-filter-card, .ui-table-card, .document-list-shell')].filter((el) => el.offsetParent !== null);
    const radii = cards.map((el) => getComputedStyle(el).borderTopLeftRadius);
    const distinctRadii = [...new Set(radii)];
    const rects = cards.map((el) => { const r = el.getBoundingClientRect(); return { top: r.top + window.scrollY, bottom: r.bottom + window.scrollY, left: r.left, right: r.right }; });
    let minGap = Infinity;
    let overlap = false;
    const sorted = [...rects].sort((a, b) => a.top - b.top);
    const isNested = (a, b) => (a.top <= b.top && a.bottom >= b.bottom && a.left <= b.left && a.right >= b.right)
      || (b.top <= a.top && b.bottom >= a.bottom && b.left <= a.left && b.right >= a.right);
    for (let i = 1; i < sorted.length; i += 1) {
      const a = sorted[i - 1]; const b = sorted[i];
      // Only vertically-stacked pairs with substantial horizontal overlap
      // count toward spacing: side-by-side grid columns share a row and
      // must not be read as negative gaps.
      const stackOverlap = Math.min(a.right, b.right) - Math.max(a.left, b.left);
      const stacked = stackOverlap > 100 && b.top >= a.top - 1;
      if (stacked && !isNested(a, b)) {
        const gap = b.top - a.bottom;
        if (gap < minGap) minGap = gap;
      }
      const verticalOverlap = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
      const horizontalOverlap = Math.min(a.right, b.right) - Math.max(a.left, b.left);
      if (verticalOverlap > 1 && horizontalOverlap > 1) {
        const nested = (a.top <= b.top && a.bottom >= b.bottom && a.left <= b.left && a.right >= b.right)
          || (b.top <= a.top && b.bottom >= a.bottom && b.left <= a.left && b.right >= a.right);
        if (!nested) overlap = true;
      }
    }
    const tables = [...document.querySelectorAll('.table-scroll')];
    const tablesContained = tables.map((el) => {
      const style = getComputedStyle(el);
      return style.overflowX === 'auto' || style.overflowX === 'scroll' || el.scrollWidth <= el.clientWidth + 1;
    });
    const statTiles = [...document.querySelectorAll('.stat-tile, .ui-stat, .stat-card')].filter((el) => el.offsetParent !== null);
    const statRadii = [...new Set(statTiles.map((el) => getComputedStyle(el).borderTopLeftRadius))];
    return {
      cardCount: cards.length,
      distinctRadii,
      minGap: minGap === Infinity ? null : Math.round(minGap * 10) / 10,
      overlap,
      tablesContained: tablesContained.every(Boolean),
      tableCount: tables.length,
      statCount: statTiles.length,
      statRadii,
    };
  });
  index.push({ account: account.key, viewport: viewportKey, route, status, pathname, file, ...geometry, ...componentAudit, consoleErrors, runtimeErrors });
  ok(status === 200, `${account.key} can render ${route} (HTTP ${status})`);
  ok(geometry.scrollWidth <= geometry.clientWidth + 1, `${account.key} ${route} has no horizontal overflow at ${viewportKey}`);
  ok(consoleErrors.length === 0 && runtimeErrors.length === 0, `${account.key} ${route} has no browser errors`);
  ok(componentAudit.cardCount > 0, `${account.key} ${route} renders card containers at ${viewportKey}`);
  ok(componentAudit.distinctRadii.length <= 2 && componentAudit.distinctRadii.every((r) => r === '12px'), `${account.key} ${route} uses consistent 12px card radius at ${viewportKey} (${componentAudit.distinctRadii.join(', ') || 'none'})`);
  ok(componentAudit.minGap === null || componentAudit.minGap >= 12, `${account.key} ${route} keeps card spacing at ${viewportKey} (min gap ${componentAudit.minGap ?? 'n/a'}px)`);
  ok(!componentAudit.overlap, `${account.key} ${route} has no overlapping cards at ${viewportKey}`);
  ok(componentAudit.tablesContained, `${account.key} ${route} keeps tables contained at ${viewportKey}`);
  if (componentAudit.statCount > 0) {
    ok(componentAudit.statRadii.length === 1 && componentAudit.statRadii[0] === '12px', `${account.key} ${route} uses consistent stat-card radius at ${viewportKey}`);
  }

  if (status === 200) {
    await captureModal(page, account, viewportKey, route, 'profile-menu', '#profileBtn', index);
    if (route.startsWith('/member/documents') || route === '/admin/documents') {
      await captureModal(page, account, viewportKey, route, 'upload-modal', '[data-open-modal="uploadModal"]', index);
      await captureModal(page, account, viewportKey, route, 'document-details', '[data-open-modal^="docModal-"]', index);
    }
    if (route.startsWith('/member/requests')) {
      await captureModal(page, account, viewportKey, route, 'new-request-modal', '[data-open-modal="newRequestModal"]', index);
    }
  }

  page.removeListener('console', listener);
}

async function captureModal(page, account, viewportKey, route, state, trigger, index) {
  const button = page.locator(trigger).first();
  if (!(await button.count())) return;
  await button.click();
  const panel = page.locator('.uim-modal.is-open, #profileMenu:not([hidden])').first();
  if (!(await panel.count())) return;
  const file = screenshotName(account.key, viewportKey, route, state);
  await page.screenshot({ path: path.join(outputDir, file), fullPage: false });
  index.push({ account: account.key, viewport: viewportKey, route, status: 200, state, file, scrollWidth: await page.evaluate(() => document.documentElement.scrollWidth), clientWidth: await page.evaluate(() => document.documentElement.clientWidth), consoleErrors: [], runtimeErrors: [] });
  await page.keyboard.press('Escape');
}

fs.rmSync(outputDir, { recursive: true, force: true });
fs.mkdirSync(outputDir, { recursive: true });
const { base, stop, artisan } = await bootApp({ uatPassword: password });
const browser = await launchBrowser(chromium);
const index = [];

try {
  // Unified QA fixtures come from the guarded browser-write preparation; only legacy runs seed here.
  if (process.env.UIM_UNIFIED_QA !== '1') artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
  // The password is read from the child's environment, never passed as a command-line argument.
  artisan([
    'tinker', '--execute',
    `App\\Models\\User::updateOrCreate(['email'=>'uat.legacy.admin@example.test'],['name'=>'UAT Legacy Admin','password'=>getenv('UAT_PASSWORD'),'role'=>'admin','admin_role'=>null]);echo 'seeded';`,
  ]);

  for (const [viewportKey, width, height] of viewports) {
    for (const account of accounts) {
      const page = await browser.newPage({ viewport: { width, height } });
      await login(page, base, account);
      for (const route of account.routes) await capture(page, base, account, viewportKey, route, index);
      await page.close();
    }
  }
} finally {
  await browser.close();
  await stop();
}

const readable = index.map((item) => `| ${item.account} | ${item.viewport} | \`${item.route}\` | ${item.state || 'page'} | ${item.status} | ${item.scrollWidth <= item.clientWidth + 1 ? 'No' : 'Yes'} | ${item.cardCount ?? '—'} | ${(item.distinctRadii || []).join(', ') || '—'} | ${item.minGap ?? '—'} | ${item.overlap === undefined ? '—' : (item.overlap ? 'Yes' : 'No')} | ${item.file} |`).join('\n');
fs.writeFileSync(path.join(outputDir, 'screenshot-index.md'), `# System-wide UI review screenshots\n\nGenerated from isolated \`chs_uim_test\` fixtures at 1440px, 768px, and 375px viewports.\n\nCard audit columns use Playwright computed styles: card count, distinct card radii, minimum vertical card gap (px), and card overlap.\n\n| Account | Viewport | Route | State | HTTP | Horizontal overflow | Cards | Card radii | Min gap (px) | Overlap | File |\n|---|---|---|---|---:|---|---|---|---|---|---|\n${readable}\n`);
fs.writeFileSync(path.join(outputDir, 'README.md'), `# CHS SC · UIM UI review artifacts\n\nThese screenshots were captured from the isolated UAT database by \`tests/browser/system-wide-ui-review.mjs\`.\n\n- Accounts: Adviser, President, VP Internal, VP External, Legacy Admin, CFIM, CHEAR, CADS\n- Viewports: 1440px desktop, 768px tablet, 375px mobile\n- Includes reachable page states and available profile, upload, document-detail, and request modals.\n- Use \`screenshot-index.md\` as the complete manifest.\n`);

finish('SYSTEM-WIDE UI REVIEW');
