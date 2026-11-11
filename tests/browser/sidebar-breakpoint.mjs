// Sidebar/drawer breakpoint determinism checks.
//
// The layout mode (off-canvas drawer vs static rail/expanded sidebar) is
// decided by exactly ONE breakpoint token: the `min-width:1024px` media
// query in resources/views/layouts/base.blade.php, which sidebar.js reads
// back through matchMedia. `html{scrollbar-gutter:stable}` keeps the layout
// viewport width independent of content height, so a page sitting near the
// boundary can never flip modes as fonts/images load (and scrollbars
// appear/disappear), and there is no layout flash on load (the visual state
// is pure render-blocking CSS; JS only syncs hamburger ARIA).
//
// This script boots the guarded MySQL browser fixture and then loads the real
// member dashboard in fresh browser contexts:
//   - widths 1023/1024/1025, 5 runs each: mode must be identical every run.
//   - 1023 must always be drawer; 1280 (control) must always be desktop.
//     (1024/1025 are stability-only: overlay-scrollbar platforms resolve
//     them to desktop, classic-scrollbar platforms with the stable gutter
//     to drawer. Both are deterministic per machine.)
//   - matchMedia('(min-width: 1024px)') must always agree with the mode.
//   - the gutter token must be present (it is what makes this deterministic).
//   - mode at first paint must equal mode after settle (no flash).
//   - one collapsed-rail run at 1280 must match the declared collapsed-width
//     design token.
//
// Prerequisites: PHP 8.5 with pdo_sqlite, node 18+, and a resolvable
// `playwright` package plus installed chromium browsers:
//   npm install && npx playwright install chromium
// Run: npm run test:browser  (or: node tests/browser/sidebar-breakpoint.mjs)

import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const WIDTHS = [1023, 1024, 1025];
const REPEATS = 5;
const CONTROL_WIDTH = 1280;
const { ok, finish } = checkCollector();

async function readMode(page) {
  return page.evaluate(() => {
    const sidebar = document.getElementById('appSidebar');
    return {
      mode: getComputedStyle(sidebar).position === 'fixed' ? 'drawer' : 'desktop',
      gutter: getComputedStyle(document.documentElement).scrollbarGutter,
      mqDesktop: window.matchMedia('(min-width: 1024px)').matches,
      drawerX: Math.round(sidebar.getBoundingClientRect().x),
    };
  });
}

// ---------------------------------------------------------------- setup ---

const { base, stop } = await bootApp({
  seeds: [
    { name: 'Break Member', email: 'break.member@g.batstate-u.edu.ph', password: 'check-pass-1', role: 'member', committee: 'cfim' },
  ],
});

// ----------------------------------------------------------------- checks ---

const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);

// Log in once and open every later run from that authenticated state: 15 fresh logins a
// minute would (correctly) trip the login throttle (throttle:10,1). Each run still gets a new
// context and a fresh first paint of the dashboard.
let authState = null;
async function loginContext(width) {
  const context = await browser.newContext({ viewport: { width, height: 900 }, ...(authState ? { storageState: authState } : {}) });
  const page = await context.newPage();
  if (authState) {
    await page.goto(`${base}/member/dashboard`);
    await page.waitForURL('**/member/dashboard');
    return { context, page };
  }
  await page.goto(`${base}/login`);
  await page.fill('input[name="email"]', 'break.member@g.batstate-u.edu.ph');
  await page.fill('input[name="password"]', 'check-pass-1');
  await Promise.all([
    page.waitForURL('**/member/dashboard'),
    page.click('button[type="submit"]'),
  ]);
  authState = await context.storageState();
  return { context, page };
}

for (const width of WIDTHS) {
  const seen = new Set();
  for (let i = 0; i < REPEATS; i++) {
    const { context, page } = await loginContext(width);
    const firstPaint = await readMode(page);
    await page.waitForTimeout(900); // let fonts/images settle
    const settled = await readMode(page);
    seen.add(settled.mode);
    ok(
      firstPaint.mode === settled.mode,
      `[${width}px run ${i}] no flash: first paint ${firstPaint.mode}, settled ${settled.mode}`,
    );
    ok(
      settled.mqDesktop === (settled.mode === 'desktop'),
      `[${width}px run ${i}] matchMedia agrees with mode (${settled.mode})`,
    );
    ok(
      settled.gutter === 'stable',
      `[${width}px run ${i}] scrollbar-gutter token present`,
    );
    if (settled.mode === 'drawer') {
      ok(settled.drawerX < 0, `[${width}px run ${i}] drawer parked off-canvas`);
    }
    await context.close();
  }
  ok(seen.size === 1, `[${width}px] identical layout across ${REPEATS} runs (${[...seen].join(',')})`);
  if (width === 1023) {
    ok(seen.has('drawer'), '[1023px] always drawer (below the breakpoint on every platform)');
  }
}

// Control: far above the breakpoint the desktop rail must win everywhere.
{
  const seen = new Set();
  for (let i = 0; i < 2; i++) {
    const { context, page } = await loginContext(CONTROL_WIDTH);
    await page.waitForTimeout(500);
    const s = await readMode(page);
    seen.add(s.mode);
    const geom = await page.evaluate(() => {
       const root = getComputedStyle(document.documentElement);
       const expectedRailW = parseFloat(root.getPropertyValue('--sidebar-width')) * parseFloat(root.fontSize);
       const sb = document.getElementById('appSidebar').getBoundingClientRect();
       const main = document.querySelector('.main').getBoundingClientRect();
       return { railW: Math.round(sb.width), mainX: Math.round(main.x), expectedRailW: Math.round(expectedRailW) };
     });
    ok(geom.railW === geom.expectedRailW && geom.mainX === geom.expectedRailW, `[1280px] rail and main start match the declared width token (${geom.expectedRailW}px)`);
    await context.close();
  }
  ok(seen.has('desktop') && seen.size === 1, '[1280px] always desktop');
}

// Collapsed rail still matches its declared token (deterministic pref path).
{
  const context = await browser.newContext({ viewport: { width: CONTROL_WIDTH, height: 900 } });
  context.addInitScript(() => {
    try {
      localStorage.setItem('sidebar-collapsed', '1');
    } catch {
      /* ignore */
    }
  });
  const page = await context.newPage();
  await page.goto(`${base}/login`);
  await page.fill('input[name="email"]', 'break.member@g.batstate-u.edu.ph');
  await page.fill('input[name="password"]', 'check-pass-1');
  await Promise.all([page.waitForURL('**/member/dashboard'), page.click('button[type="submit"]')]);
  await page.waitForTimeout(400);
  const collapsed = await page.evaluate(() => {
    const root = getComputedStyle(document.documentElement);

    return {
      onHtml: document.documentElement.classList.contains('sidebar-collapsed'),
      railW: Math.round(document.getElementById('appSidebar').getBoundingClientRect().width),
      expectedRailW: Math.round(parseFloat(root.getPropertyValue('--sidebar-collapsed-width')) * parseFloat(root.fontSize)),
    };
  });
  ok(collapsed.onHtml, '[1280px] collapsed pref applied before first paint');
  ok(collapsed.railW === collapsed.expectedRailW, `[1280px] collapsed rail matches the declared width token (${collapsed.expectedRailW}px; got ${collapsed.railW})`);
  await context.close();
}

await browser.close();
await stop();
finish('BREAKPOINT');
