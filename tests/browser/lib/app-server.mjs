// Shared boot helper for the Playwright browser checks.
//
// Boots a scratch app for one script run: isolated MySQL test database,
// seeded users, and `artisan serve` on a loopback port. Nothing touches the
// developer database or `.env`. Callers get { base, stop, artisan } and
// must call stop() (or rely on the exit fallback) when done.
//
//   import { bootApp, importPlaywright, checkCollector } from './lib/app-server.mjs';
//   const { ok, finishFailures } = checkCollector();
//   const { base, stop, artisan } = await bootApp({ seeds: [...] });
//   ...
//   await stop();

import { spawn, spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const REPO = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..', '..');

export function artisan(args, env, capture = false) {
  const database = env.DB_DATABASE || process.env.DB_DATABASE || '';
  const destructive = ['migrate:fresh', 'migrate:refresh', 'migrate:reset', 'db:wipe'];
  const appEnvironment = env.APP_ENV || process.env.APP_ENV || '';
  const username = env.DB_USERNAME || process.env.BROWSER_DB_USERNAME || process.env.DB_USERNAME || '';
  if (destructive.some((command) => args.includes(command))
    && (database !== 'chs_uim_test' || appEnvironment !== 'testing' || username !== 'chs_test')) {
    throw new Error('Refusing destructive browser setup unless APP_ENV=testing, DB_DATABASE=chs_uim_test, and the test-only chs_test account is configured.');
  }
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

export function freePort() {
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

export async function waitForServer(base, timeoutMs = 30000) {
  const start = Date.now();
  for (;;) {
    try {
      const res = await fetch(`${base}/login`);
      if (res.ok) return;
    } catch {
      // not up yet
    }
    if (Date.now() - start > timeoutMs) throw new Error(`server did not start at ${base}`);
    await new Promise((r) => setTimeout(r, 250));
  }
}

const PLAYWRIGHT_VERSION = '1.61.1';

function runNpm(args, what) {
  let res;
  try {
    res = spawnSync('npm', args, { cwd: REPO, encoding: 'utf8' });
  } catch {
    res = null;
  }
  if (!res || res.status !== 0) {
    console.error(`Automatic install failed while ${what}:\n${(res && (res.stderr || res.stdout)) || 'npm is not available'}`);
    console.error('Install it manually instead:\n  npm install && npx playwright install chromium');
    process.exit(2);
  }
}

export async function importPlaywright() {
  try {
    const { chromium } = await import('playwright');
    return chromium;
  } catch {
    // Fresh machine: fetch the package (never saved to package.json) and retry once.
    console.error('Playwright package missing — installing it now (one-time setup)...');
    runNpm(['i', '--no-save', `playwright@${PLAYWRIGHT_VERSION}`], 'installing the playwright package');
    try {
      const { chromium } = await import('playwright');
      return chromium;
    } catch {
      console.error('Playwright is still not resolvable after install. Aborting.');
      process.exit(2);
    }
  }
}

export async function launchBrowser(chromium) {
  try {
    return await chromium.launch();
  } catch (err) {
    if (!/executable doesn't exist/i.test(String((err && err.message) || err))) throw err;
    // Fresh machine: fetch the browsers, then retry once.
    console.error('Chromium binaries missing — installing them now (one-time setup)...');
    runNpm(['exec', '--yes', `playwright@${PLAYWRIGHT_VERSION}`, 'install', 'chromium'], 'installing chromium binaries');
    return chromium.launch();
  }
}

export function checkCollector() {
  const failures = [];
  const ok = (cond, msg) => {
    if (!cond) {
      failures.push(msg);
      console.error(`FAIL: ${msg}`);
    } else {
      console.log(`ok: ${msg}`);
    }
  };
  const finish = (label) => {
    if (failures.length) {
      console.error(`\n${failures.length} FAILURE(S) in ${label}`);
      process.exit(1);
    }
    console.log(`\nALL ${label} CHECKS PASSED`);
  };
  return { ok, failures, finish };
}

const phpSingleQuote = (s) => String(s).replace(/'/g, "\\'");

// seeds: [{ name, email, password, role, committee?, position?, assignments? }]
export async function bootApp({ seeds = [], workflowAuthorities = [], uatPassword = null } = {}) {
  const scratch = mkdtempSync(path.join(tmpdir(), 'uim-browser-'));
  const database = process.env.BROWSER_DB_DATABASE || 'chs_uim_test';
  if (database !== 'chs_uim_test') {
    throw new Error('BROWSER_DB_DATABASE must be chs_uim_test. Refusing browser test setup.');
  }
  let server = null;

  const killServer = () =>
    new Promise((resolve) => {
      if (!server) return resolve();
      server.once('exit', resolve);
      try {
        server.kill('SIGTERM');
      } catch {
        resolve();
      }
      setTimeout(() => {
        try {
          server.kill('SIGKILL');
        } catch {
          /* already gone */
        }
        resolve();
      }, 15000);
    });
  const scrub = () => {
    try {
      rmSync(scratch, { recursive: true, force: true });
    } catch {
      /* ignore */
    }
  };
  process.on('exit', () => {
    try {
      server?.kill('SIGTERM');
    } catch {
      /* ignore */
    }
    scrub();
  });

  const appKey = artisan(['key:generate', '--show'], {}, true).trim();
  const serveEnv = {
    APP_ENV: 'testing',
    APP_DEBUG: 'false',
    APP_KEY: appKey,
    APP_URL: 'placeholder', // replaced once the port is known
    DB_CONNECTION: 'mysql',
    DB_HOST: process.env.BROWSER_DB_HOST || process.env.DB_HOST || '127.0.0.1',
    DB_PORT: process.env.BROWSER_DB_PORT || process.env.DB_PORT || '3306',
    DB_DATABASE: database,
    DB_URL: '',
    // Cookie sessions keep auth state client-side (plain `serve` runs one
    // request per PHP execution, so in-memory array sessions cannot survive
    // across requests). The array cache only costs recomputation on misses.
    // No storage directories or extra services are needed either way.
    SESSION_DRIVER: 'cookie',
    CACHE_STORE: 'array',
    QUEUE_CONNECTION: 'sync',
    // Enables the harness-only /_test/boom route (see App\Support\BrowserCheckRoutes).
    UIM_BROWSER_CHECK_ROUTES: 'true',
  };
  if (process.env.BROWSER_DB_USERNAME) serveEnv.DB_USERNAME = process.env.BROWSER_DB_USERNAME;
  if (process.env.BROWSER_DB_PASSWORD) serveEnv.DB_PASSWORD = process.env.BROWSER_DB_PASSWORD;

  if (uatPassword !== null) {
    const storage = path.join(REPO, 'storage', 'uat');
    for (const directory of ['framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'app/private/documents']) {
      mkdirSync(path.join(storage, directory), { recursive: true, mode: 0o700 });
    }
    Object.assign(serveEnv, {
      UAT_PASSWORD: uatPassword,
      LARAVEL_STORAGE_PATH: storage,
      DOCUMENTS_DISK: 'local',
      VIEW_COMPILED_PATH: path.join(storage, 'framework/views'),
      APP_CONFIG_CACHE: path.join(scratch, 'config.php'),
      APP_ROUTES_CACHE: path.join(scratch, 'routes.php'),
      APP_EVENTS_CACHE: path.join(scratch, 'events.php'),
      APP_SERVICES_CACHE: path.join(scratch, 'services.php'),
      APP_PACKAGES_CACHE: path.join(scratch, 'packages.php'),
    });
  }

  artisan(['migrate:fresh', '--force'], serveEnv);
  artisan(['db:seed', '--class=SiteContentSeeder', '--no-interaction'], serveEnv);
  for (const s of seeds) {
    const seedAssignments = s.assignments || (s.committee ? [{ committee_key: s.committee, position: s.position || 'Member' }] : []);
    const assignments = seedAssignments.map((assignment) => `App\\Models\\UserCommitteeAssignment::create(['user_id'=>$u->id,'committee_key'=>'${phpSingleQuote(assignment.committee_key)}','position'=>'${phpSingleQuote(assignment.position)}','active'=>true]);`).join('');
    artisan(
      [
        'tinker',
        '--execute',
        `$u=new App\\Models\\User;$u->name='${phpSingleQuote(s.name)}';$u->email='${phpSingleQuote(s.email)}';$u->password='${phpSingleQuote(s.password)}';$u->role='${phpSingleQuote(s.role)}';$u->admin_role=${s.admin_role ? `'${phpSingleQuote(s.admin_role)}'` : 'null'};$u->committee_key=${s.committee ? `'${phpSingleQuote(s.committee)}'` : 'null'};$u->position=${s.position ? `'${phpSingleQuote(s.position)}'` : 'null'};$u->save();${assignments}echo "seeded:".$u->id;`,
      ],
      serveEnv,
      true,
    );
  }
  for (const authority of workflowAuthorities) {
    if (!/^(cfim|chear|cads|demo-[a-z]+)$/.test(authority.committee_key)
      || !['review', 'approval'].includes(authority.stage)
      || typeof authority.email !== 'string') {
      throw new Error('Invalid browser workflow-authority fixture.');
    }
    artisan([
      'tinker',
      '--execute',
      `$u=App\\Models\\User::where('email','${phpSingleQuote(authority.email)}')->firstOrFail();`+
        `$assignment=$u->activeCommitteeAssignments()->where('committee_key','${authority.committee_key}')->first();`+
        `if(!$assignment){throw new RuntimeException('Workflow authority needs an active committee assignment.');}`+
        `App\\Models\\CommitteeWorkflowAuthority::updateOrCreate(['committee_key'=>'${authority.committee_key}','stage'=>'${authority.stage}','user_id'=>$u->id],['active'=>true]);echo 'workflow authority seeded';`,
    ], serveEnv, true);
  }
  const port = await freePort();
  serveEnv.APP_URL = `http://127.0.0.1:${port}`;
  // --no-reload matters: without it, `serve` strips every env var except a
  // small whitelist before spawning the server whenever a .env file exists,
  // silently dropping DB_*/SESSION_*/APP_KEY overrides (and watching files).
  server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`, '--no-reload'], {
    cwd: REPO,
    env: { ...process.env, ...serveEnv },
    stdio: 'ignore',
  });
  const base = `http://127.0.0.1:${port}`;
  await waitForServer(base);

  const stop = async () => {
    await killServer();
    scrub();
  };
  const runArtisan = (args) => artisan(args, serveEnv);
  return { base, stop, artisan: runArtisan };
}
