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
import { chmodSync, copyFileSync, lstatSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const REPO = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..', '..');

// Synthetic logical dataset identity for unified-QA audit rows (same constant as the
// protected-action Feature tests). Fixed, not per run, so a persistent QA dataset keeps one
// origin; never a production identity.
export const QA_SECURITY_AUDIT_ORIGIN = '019a52bc-0000-7000-8000-000000000001';

// True while any non-zombie process still belongs to this process group. Linux /proc is read
// directly so a reaped or zombie leader does not count; elsewhere fall back to signal 0.
export function processGroupAlive(pgid) {
  let entries;
  try {
    entries = readdirSync('/proc');
  } catch {
    try {
      process.kill(-pgid, 0);
      return true;
    } catch (error) {
      return error.code === 'EPERM';
    }
  }
  for (const entry of entries) {
    if (!/^\d+$/.test(entry)) continue;
    let stat;
    try {
      stat = readFileSync(`/proc/${entry}/stat`, 'utf8');
    } catch {
      continue; // exited while scanning
    }
    // Fields after the parenthesised command name: state ppid pgrp ...
    const [state, , pgrp] = stat.slice(stat.lastIndexOf(')') + 2).split(' ');
    if (Number(pgrp) === pgid && state !== 'Z' && state !== 'X') return true;
  }
  return false;
}

const pause = (ms) => Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, ms);

// `artisan serve` runs its `php -S` worker as a child process, so signalling only the artisan
// parent can orphan the worker. Start the command as the leader of a new process group and stop
// that whole group: it contains only processes descended from this spawn. Once the group has
// been seen empty it is never signalled again, so a reused group id cannot be hit. Idempotent.
export function startOwnedProcessGroup(command, args, options = {}) {
  const child = spawn(command, args, { ...options, detached: true });
  const pgid = child.pid;
  let gone = !Number.isInteger(pgid);
  const alive = () => {
    if (!gone && !processGroupAlive(pgid)) gone = true;
    return !gone;
  };
  const signal = (name) => {
    if (!alive()) return;
    try {
      process.kill(-pgid, name);
    } catch {
      /* group already gone */
    }
  };
  const stop = async ({ graceMs = 5000, killMs = 5000 } = {}) => {
    for (const [name, limit] of [['SIGTERM', graceMs], ['SIGKILL', killMs]]) {
      signal(name);
      for (const deadline = Date.now() + limit; alive() && Date.now() < deadline;) {
        await new Promise((resolve) => setTimeout(resolve, 50));
      }
      if (!alive()) return true;
    }
    return !alive();
  };
  // Synchronous variant for process 'exit' handlers, where no event loop is available.
  const stopSync = ({ graceMs = 3000, killMs = 2000 } = {}) => {
    for (const [name, limit] of [['SIGTERM', graceMs], ['SIGKILL', killMs]]) {
      signal(name);
      for (const deadline = Date.now() + limit; alive() && Date.now() < deadline;) pause(50);
      if (!alive()) return true;
    }
    return !alive();
  };
  return { child, pgid, alive, stop, stopSync };
}

// Unified-QA serving needs what ActorStepUp requires: a durable, lock-capable cache
// (FileStore), not the array store. The file store follows storage_path(), so storage must be
// QA-private. bootApp() always uses the per-run tree inside the scratch directory, so no
// cache, compiled view or log survives from an earlier run; stop() removes it.
export function unifiedQaRuntime({ scratch, storage = null }) {
  const root = storage ?? path.join(scratch, 'storage');
  if (!path.isAbsolute(root) || [REPO, path.join(REPO, 'storage')].includes(path.resolve(root))) {
    throw new Error('Unified UIM QA storage must be a private QA tree, never the checkout storage.');
  }
  return {
    root,
    directories: ['framework/cache/data', 'framework/cache/locks', 'framework/sessions', 'framework/views', 'logs', 'app/private/documents'],
    env: {
      CACHE_STORE: 'file',
      SECURITY_AUDIT_ORIGIN_UUID: QA_SECURITY_AUDIT_ORIGIN,
      LARAVEL_STORAGE_PATH: root,
      VIEW_COMPILED_PATH: path.join(root, 'framework/views'),
    },
  };
}

// Browser-write seeding (prepare-browser-write.sh) writes fictional document bytes to
// $UIM_QA_SECRET_DIR/browser-write-storage, while each run serves from fresh per-run storage.
// Copy only that private documents tree into the run: every directory on the path must be an
// owner-only (0700) real directory, and symlinks or other non-regular entries are refused.
// The seed copy is never served or modified, so download authorization is unchanged.
export function copySeededDocuments(secretDir, runtimeRoot) {
  const privateDirectory = (directory) => {
    const stat = lstatSync(directory);
    if (!path.isAbsolute(directory) || !stat.isDirectory() || stat.isSymbolicLink()
      || (stat.mode & 0o777) !== 0o700 || stat.uid !== process.getuid()) {
      throw new Error(`Seeded document storage is not a private owner-only directory: ${directory}`);
    }
  };
  const storage = path.join(secretDir, 'browser-write-storage');
  const source = path.join(storage, 'app', 'private', 'documents');
  for (const directory of [secretDir, storage, path.join(storage, 'app'), path.join(storage, 'app', 'private'), source]) {
    privateDirectory(directory);
  }
  const destination = path.join(runtimeRoot, 'app', 'private', 'documents');
  let files = 0;
  const copy = (from, to) => {
    for (const entry of readdirSync(from)) {
      const next = path.join(from, entry);
      const stat = lstatSync(next);
      if (stat.isDirectory()) {
        privateDirectory(next);
        mkdirSync(path.join(to, entry), { mode: 0o700 });
        copy(next, path.join(to, entry));
      } else if (stat.isFile()) {
        copyFileSync(next, path.join(to, entry));
        chmodSync(path.join(to, entry), 0o600);
        files++;
      } else {
        throw new Error(`Seeded document storage contains a non-regular entry: ${next}`);
      }
    }
  };
  copy(source, destination);
  return files;
}

// Destructive schema commands. They may only run against an explicitly authorized,
// disposable QA schema. The historical `chs_uim_test` browser path is permanently
// disabled, so supplying credentials or reset flags can never re-enable it.
const DESTRUCTIVE_COMMANDS = [
  'migrate', 'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'migrate:install', 'db:wipe',
];
// Only schemas in this namespace may be reset by the browser harness. `chs_uim`,
// `chs_uim_test`, and every other shared or production schema stay protected
// regardless of environment flags, ports, usernames or passwords.
const DISPOSABLE_BROWSER_SCHEMA = /^test_uim_[a-z0-9_]{1,48}$/;
const PROTECTED_SCHEMAS = new Set(['chs_uim', 'chs_uim_test']);

const isDestructive = (args) => DESTRUCTIVE_COMMANDS.some((command) => args.includes(command));

function assertDisposableDestructiveTarget(database) {
  if (!DISPOSABLE_BROWSER_SCHEMA.test(database) || PROTECTED_SCHEMAS.has(database)) {
    throw new Error(`Refusing destructive browser setup: ${database || '(unset)'} is not an allowlisted disposable test_uim_* schema.`);
  }
}

export function artisan(args, env, capture = false) {
  env = { ...process.env, ...env };
  const database = env.DB_DATABASE ?? '';
  const destructive = isDestructive(args);
  if (destructive) {
    assertDisposableDestructiveTarget(database);
    if (args.some((arg) => /^--?(database|env)(=|$)/.test(arg))) {
      throw new Error('Refusing destructive browser setup with command-line database or environment overrides.');
    }
    if (env.UIM_PHASE2_BROWSER !== '1') {
      throw new Error('Refusing destructive browser setup. Legacy resets are permanently disabled; Unified QA resets belong only to scripts/qa/prepare-browser-write.sh with its authorization, lock and preflight safeguards.');
    }
  }
  const appEnvironment = env.APP_ENV ?? '';
  const username = env.DB_USERNAME ?? '';
  if (env.UIM_PHASE2_BROWSER === '1' || process.env.UIM_PHASE2_BROWSER === '1') {
    const phase2 = (env.UIM_ALLOW_PHASE2_QA || process.env.UIM_ALLOW_PHASE2_QA) === '1'
      && (env.UIM_ALLOW_PHASE2_BROWSER_RESET || process.env.UIM_ALLOW_PHASE2_BROWSER_RESET) === '1'
      && database === 'test_uim_workspace_phase2_20261031'
      && (env.UIM_TEST_DISPOSABLE_DB || process.env.UIM_TEST_DISPOSABLE_DB) === database
      && appEnvironment === 'testing'
      && (env.DB_CONNECTION || process.env.DB_CONNECTION) === 'mysql'
      && env.DB_HOST === '127.0.0.1'
      && String(env.DB_PORT) === '3312'
      && username === 'uim_phase2_qa'
      && Boolean(env.DB_PASSWORD)
      && (env.DB_URL ?? process.env.DB_URL) === ''
      && (env.DB_SOCKET ?? process.env.DB_SOCKET) === ''
      && (env.DATABASE_URL ?? process.env.DATABASE_URL) === ''
      && Boolean(env.UIM_PHASE2_SERVER_UUID || process.env.UIM_PHASE2_SERVER_UUID);
    if (!phase2) throw new Error('Refusing Phase 2 browser artisan command without exact authorized database identity settings.');
    if (args.includes('Phase2WorkspaceQaSeeder')
      && (env.UIM_ALLOW_PHASE2_SEED || process.env.UIM_ALLOW_PHASE2_SEED) !== '1') {
      throw new Error('Refusing Phase 2 fixture seeding without UIM_ALLOW_PHASE2_SEED=1.');
    }
    const preflight = spawnSync('bash', ['scripts/test-documents-phase2-disposable.sh', '--preflight'], {
      cwd: REPO,
      env,
      encoding: 'utf8',
    });
    if (preflight.status !== 0) throw new Error(`Refusing Phase 2 browser artisan command: database preflight failed. ${preflight.stderr || preflight.stdout}`);
    if (destructive
      && (env.UIM_ALLOW_PHASE2_BROWSER_RESET || process.env.UIM_ALLOW_PHASE2_BROWSER_RESET) !== '1') {
      throw new Error('Refusing Phase 2 destructive browser command without explicit reset authorization.');
    }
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
  const phase2 = process.env.UIM_PHASE2_BROWSER === '1';
  const unifiedQa = process.env.UIM_UNIFIED_QA === '1';
  // The legacy path used to run `migrate:fresh` on chs_uim_test after identity checks
  // alone. It is permanently disabled: direct `node tests/browser/<script>.mjs`
  // execution fails here, before any scratch setup, artisan command or DB connection.
  if (!phase2 && !unifiedQa) {
    throw new Error('Refusing legacy browser harness setup: destructive database setup on chs_uim_test is permanently disabled. Use scripts/qa/test-browser.sh with UIM_UNIFIED_QA=1 and the verified browser or browser-write target, or the authorized Phase 2 target.');
  }
  const unifiedFixtureWrites = unifiedQa
    && process.env.UIM_QA_ROLE === 'browser-write'
    && process.env.UIM_QA_ALLOW_BROWSER_FIXTURES === '1';
  const database = process.env.BROWSER_DB_DATABASE;
  if (phase2 && (database !== 'test_uim_workspace_phase2_20261031'
    || process.env.UIM_TEST_DISPOSABLE_DB !== database
    || process.env.UIM_ALLOW_PHASE2_QA !== '1'
    || process.env.UIM_ALLOW_PHASE2_BROWSER_RESET !== '1'
    || process.env.BROWSER_DB_HOST !== '127.0.0.1'
    || process.env.BROWSER_DB_PORT !== '3312'
    || process.env.BROWSER_DB_USERNAME !== 'uim_phase2_qa'
    || !process.env.BROWSER_DB_PASSWORD
    || !process.env.UIM_PHASE2_SERVER_UUID)) {
    throw new Error('Phase 2 browser target missing or inconsistent; refusing setup.');
  }
  if (unifiedQa && (!database?.match(/^test_uim_[a-z0-9_]{1,48}$/)
    || process.env.UIM_TEST_DISPOSABLE_DB !== database
    || process.env.DB_DATABASE !== database
    || !['browser', 'browser-write'].includes(process.env.UIM_QA_ROLE)
    || process.env.UIM_QA_ALLOW_BROWSER_RESET !== '1'
    || process.env.BROWSER_DB_HOST !== '127.0.0.1'
    || !process.env.BROWSER_DB_PORT
    || !process.env.BROWSER_DB_USERNAME
    || !process.env.BROWSER_DB_PASSWORD
    || !process.env.UIM_QA_SERVER_UUID)) {
    throw new Error('Unified UIM QA browser target missing or inconsistent; refusing setup.');
  }
  if (unifiedQa && seeds.length > 0 && !unifiedFixtureWrites) {
    throw new Error('Unified persistent browser fixtures are read-only; use the explicit disposable browser-write target for fixture writes.');
  }
  const scratch = mkdtempSync(path.join(tmpdir(), 'uim-browser-'));
  let server = null;

  // Stops the whole owned server process group (artisan parent and its php -S worker).
  const killServer = async () => {
    if (server) await server.stop({ graceMs: 15000 });
  };
  const scrub = () => {
    try {
      rmSync(scratch, { recursive: true, force: true });
    } catch {
      /* ignore */
    }
  };
  // Storage is removed only after the owned server group has stopped (or been killed).
  process.on('exit', () => {
    server?.stopSync();
    scrub();
  });
  // With its own process group the server no longer receives terminal signals, so stop it here.
  for (const [name, code] of [['SIGINT', 130], ['SIGTERM', 143]]) {
    process.once(name, () => {
      server?.stopSync();
      scrub();
      process.exit(code);
    });
  }

  const appKey = artisan(['key:generate', '--show'], {}, true).trim();
  const serveEnv = {
    APP_ENV: 'testing',
    APP_DEBUG: 'false',
    APP_KEY: appKey,
    APP_URL: 'placeholder', // replaced once the port is known
    DB_CONNECTION: 'mysql',
    UIM_TEST_DISPOSABLE_DB: phase2 || unifiedQa ? database : '',
    UIM_PHASE2_BROWSER: phase2 ? '1' : '0',
    UIM_UNIFIED_QA: unifiedQa ? '1' : '0',
    DB_HOST: process.env.BROWSER_DB_HOST || process.env.DB_HOST || '127.0.0.1',
    DB_PORT: process.env.BROWSER_DB_PORT || process.env.DB_PORT || '3306',
    DB_DATABASE: database,
    DB_URL: '',
    DB_SOCKET: '',
    DATABASE_URL: '',
    // Cookie sessions keep auth state client-side (plain `serve` runs one
    // request per PHP execution, so in-memory array sessions cannot survive
    // across requests). The array cache only costs recomputation on misses;
    // unified-QA runs replace it with a private file cache (unifiedQaRuntime).
    SESSION_DRIVER: 'cookie',
    CACHE_STORE: 'array',
    QUEUE_CONNECTION: 'sync',
    // Enables the harness-only /_test/boom route (see App\Support\BrowserCheckRoutes).
    UIM_BROWSER_CHECK_ROUTES: 'true',
  };
  if (process.env.BROWSER_DB_USERNAME) serveEnv.DB_USERNAME = process.env.BROWSER_DB_USERNAME;
  if (process.env.BROWSER_DB_PASSWORD) serveEnv.DB_PASSWORD = process.env.BROWSER_DB_PASSWORD;

  if (uatPassword !== null) {
    // Unified-QA UAT logins get fresh per-run storage; legacy and Phase 2 keep theirs.
    const storage = phase2
      ? '/tmp/opencode/uim-documents-phase2-storage'
      : unifiedQa ? unifiedQaRuntime({ scratch }).root : path.join(REPO, 'storage', 'uat');
    for (const directory of ['framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'app/private/documents']) {
      mkdirSync(path.join(storage, directory), { recursive: true, mode: 0o700 });
    }
    Object.assign(serveEnv, {
      UAT_PASSWORD: uatPassword,
      UIM_QA_SEED_PASSWORD: uatPassword,
      UIM_ALLOW_PHASE2_QA: phase2 ? '1' : undefined,
      UIM_ALLOW_PHASE2_SEED: phase2 ? '1' : undefined,
      UIM_PHASE2_SERVER_UUID: phase2 ? process.env.UIM_PHASE2_SERVER_UUID : undefined,
      UIM_QA_SERVER_UUID: unifiedQa ? process.env.UIM_QA_SERVER_UUID : undefined,
      UIM_QA_EXPECTED_CURRENT_USER: phase2 ? 'uim_phase2_qa@%' : process.env.UIM_QA_EXPECTED_CURRENT_USER,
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

  mkdirSync(scratch, { recursive: true, mode: 0o700 });

  if (unifiedQa) {
    const runtime = unifiedQaRuntime({ scratch });
    for (const directory of runtime.directories) {
      mkdirSync(path.join(runtime.root, directory), { recursive: true, mode: 0o700 });
    }
    if (unifiedFixtureWrites && uatPassword !== null && process.env.UIM_QA_SECRET_DIR) {
      copySeededDocuments(process.env.UIM_QA_SECRET_DIR, runtime.root);
    }
    Object.assign(serveEnv, runtime.env);
  }

  // Both remaining boot modes require an already-migrated disposable target. The harness
  // never resets a schema itself; no legacy destructive branch exists.
  const migrationCheck = spawnSync('php', ['-r', `try {$pdo=new PDO('mysql:host='.getenv('BROWSER_DB_HOST').';port='.getenv('BROWSER_DB_PORT').';dbname='.getenv('BROWSER_DB_DATABASE'),getenv('BROWSER_DB_USERNAME'),getenv('BROWSER_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$id=$pdo->query("SELECT DATABASE(),CURRENT_USER(),VERSION(),@@server_uuid")->fetch(PDO::FETCH_NUM);$tables=$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='migrations'")->fetchColumn();if($id[0]!==getenv('BROWSER_DB_DATABASE') || $id[1]!==getenv('UIM_QA_EXPECTED_CURRENT_USER') || strpos($id[2],"8.0.")!==0 || $id[3]!==getenv('UIM_QA_SERVER_UUID') || (int)$tables!==1){exit(3);} echo 'ready';}catch(Throwable $e){exit(4);}`], {
    encoding: 'utf8',
    env: {
      ...process.env,
      UIM_QA_EXPECTED_CURRENT_USER: phase2 ? 'uim_phase2_qa@%' : process.env.UIM_QA_EXPECTED_CURRENT_USER,
      UIM_QA_SERVER_UUID: phase2 ? process.env.UIM_PHASE2_SERVER_UUID : process.env.UIM_QA_SERVER_UUID,
    },
  });
  if (migrationCheck.status !== 0 || migrationCheck.stdout.trim() !== 'ready') {
    throw new Error(`${phase2 ? 'Phase 2' : 'Unified UIM QA'} browser run requires an already-migrated target; it will not reset the schema.`);
  }
  for (const s of phase2 || (unifiedQa && !unifiedFixtureWrites) ? [] : seeds) {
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
  for (const authority of phase2 ? [] : workflowAuthorities) {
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
  server = startOwnedProcessGroup('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`, '--no-reload'], {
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
