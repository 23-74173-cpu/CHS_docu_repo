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
// This script boots a scratch app (temp sqlite DB + seeded member + artisan
// serve), then loads the real member dashboard in fresh browser contexts:
//   - widths 1023/1024/1025, 5 runs each: mode must be identical every run.
//   - 1023 must always be drawer; 1280 (control) must always be desktop.
//     (1024/1025 are stability-only: overlay-scrollbar platforms resolve
//     them to desktop, classic-scrollbar platforms with the stable gutter
//     to drawer. Both are deterministic per machine.)
//   - matchMedia('(min-width: 1024px)') must always agree with the mode.
//   - the gutter token must be present (it is what makes this deterministic).
//   - mode at first paint must equal mode after settle (no flash).
//   - one collapsed-rail run at 1280 must measure exactly 72px.
//
// Prerequisites: PHP 8.5 with pdo_sqlite, node 18+, and a resolvable
// `playwright` package plus installed chromium browsers:
//   npm i --no-save playwright && npx playwright install chromium
// Run: npm run test:browser  (or: node tests/browser/sidebar-breakpoint.mjs)

import { spawn, spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const REPO = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const WIDTHS = [1023, 1024, 1025];
const REPEATS = 5;
const CONTROL_WIDTH = 1280;
const failures = [];
const ok = (cond, msg) => {
  if (!cond) {
    failures.push(msg);
    console.error(`FAIL: ${msg}`);
  } else {
    console.log(`ok: ${msg}`);
  }
};

function artisan(args, env, capture = false) {
  const res = spawnSync('php', ['artisan', ...args], {
    cwd: REPO,
    env: { ...process.env, ...env },
    encoding: 'utf8',
  });
  if (res.status !== 0) {
    throw new Error(`php artisan ${args.join(' ')} failed:\n${res.stderr || res.stdout}`);
  }
  return capture ? res.stdout : '';
}

function freePort() {
  return new Promise((resolve, reject) => {
    import('node:net').then(({ default: net }) => {
      const srv = net.createServer();
      srv.on('error', reject);
      srv.listen(0, '127.0.0.1', () => {
        const port = srv.address().port;
        srv.close(() => resolve(port));
      });
    });
  });
}

async function waitForServer(base, timeoutMs = 30000) {
  const start = Date.now();
  for (;;) {
    try {
      const res = await fetch(`${base}/member/login`);
      if (res.ok) return;
    } catch {
      // not up yet
    }
    if (Date.now() - start > timeoutMs) throw new Error(`server did not start at ${base}`);
    await new Promise((r) => setTimeout(r, 250));
  }
}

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

const scratch = mkdtempSync(path.join(tmpdir(), 'uim-breakpoint-'));
const dbFile = path.join(scratch, 'check.sqlite');
let server = null;

process.on('exit', () => {
  try {
    server?.kill('SIGTERM');
  } catch {
    /* ignore */
  }
  try {
    rmSync(scratch, { recursive: true, force: true });
  } catch {
    /* ignore */
  }
});

const appKey = artisan(['key:generate', '--show'], {}, true).trim();
const serveEnv = {
  APP_ENV: 'testing',
  APP_DEBUG: 'false',
  APP_KEY: appKey,
  APP_URL: 'placeholder', // replaced once the port is known
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: dbFile,
  DB_URL: '',
  // Cookie sessions keep auth state client-side (plain `serve` runs one
  // request per PHP execution, so in-memory array sessions cannot survive
  // across requests). The array cache only costs recomputation on misses.
  // No storage directories or extra services are needed either way.
  SESSION_DRIVER: 'cookie',
  CACHE_STORE: 'array',
  QUEUE_CONNECTION: 'sync',
};

artisan(['migrate', '--force'], serveEnv);
artisan(
  [
    'tinker',
    '--execute',
    `$u=new App\\Models\\User;$u->name='Break Member';$u->email='break.member@g.batstate-u.edu.ph';$u->password='check-pass-1';$u->role='member';$u->committee_key='cfim';$u->save();echo "seeded:".$u->id;`,
  ],
  serveEnv,
  true,
);

const port = await freePort();
serveEnv.APP_URL = `http://127.0.0.1:${port}`;
// --no-reload matters: without it, `serve` strips every env var except a
// small whitelist before spawning the server whenever a .env file exists,
// silently dropping DB_*/SESSION_*/APP_KEY overrides (and watching files).
server = spawn('php', ['artisan', 'serve', `--host=127.0.0.1`, `--port=${port}`, '--no-reload'], {
  cwd: REPO,
  env: { ...process.env, ...serveEnv },
  stdio: 'ignore',
});
const base = `http://127.0.0.1:${port}`;
await waitForServer(base);

// ----------------------------------------------------------------- checks ---

const { chromium } = await import('playwright').catch(() => {
  console.error(
    'The `playwright` package is not resolvable. Install it first:\n' +
      '  npm i --no-save playwright && npx playwright install chromium',
  );
  process.exit(2);
});
const browser = await chromium.launch();

async function loginContext(width) {
  const context = await browser.newContext({ viewport: { width, height: 900 } });
  const page = await context.newPage();
  await page.goto(`${base}/member/login`);
  await page.fill('input[name="email"]', 'break.member@g.batstate-u.edu.ph');
  await page.fill('input[name="password"]', 'check-pass-1');
  await Promise.all([
    page.waitForURL('**/member/dashboard'),
    page.click('button[type="submit"]'),
  ]);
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
      const sb = document.getElementById('appSidebar').getBoundingClientRect();
      const main = document.querySelector('.main').getBoundingClientRect();
      return { railW: Math.round(sb.width), mainX: Math.round(main.x) };
    });
    ok(geom.railW === 240 && geom.mainX === 240, `[1280px] rail 240px, main starts at 240`);
    await context.close();
  }
  ok(seen.has('desktop') && seen.size === 1, '[1280px] always desktop');
}

// Collapsed rail still collapses to exactly 72px (deterministic pref path).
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
  await page.goto(`${base}/member/login`);
  await page.fill('input[name="email"]', 'break.member@g.batstate-u.edu.ph');
  await page.fill('input[name="password"]', 'check-pass-1');
  await Promise.all([page.waitForURL('**/member/dashboard'), page.click('button[type="submit"]')]);
  await page.waitForTimeout(400);
  const collapsed = await page.evaluate(() => ({
    onHtml: document.documentElement.classList.contains('sidebar-collapsed'),
    railW: Math.round(document.getElementById('appSidebar').getBoundingClientRect().width),
  }));
  ok(collapsed.onHtml, '[1280px] collapsed pref applied before first paint');
  ok(collapsed.railW === 72, `[1280px] collapsed rail exactly 72px (got ${collapsed.railW})`);
  await context.close();
}

await browser.close();

// Stop the server explicitly: the spawned child keeps the event loop alive,
// so merely reaching the end would hang (the exit handler below is only a
// safety net for failures/interrupts).
await new Promise((resolve) => {
  server.once('exit', resolve);
  server.kill('SIGTERM');
  setTimeout(() => {
    try {
      server.kill('SIGKILL');
    } catch {
      /* already gone */
    }
    resolve();
  }, 15000);
});
try {
  rmSync(scratch, { recursive: true, force: true });
} catch {
  /* exit handler retries */
}

if (failures.length) {
  console.error(`\n${failures.length} FAILURE(S)`);
  process.exit(1);
}
console.log('\nALL BREAKPOINT CHECKS PASSED');
