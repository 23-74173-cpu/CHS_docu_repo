// Source/offline guard: unified-QA browser runs must give proof-protected actions what
// ActorStepUp and SecurityAudit require (a private lock-capable file cache and a synthetic
// audit origin) without touching checkout storage or relaxing any target check.
// No Laravel boot, database, server or browser; PHP runs only with the Composer autoloader.
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { test } from 'node:test';
import { QA_SECURITY_AUDIT_ORIGIN, REPO, unifiedQaRuntime } from './lib/app-server.mjs';

const source = (file) => readFileSync(path.join(REPO, file), 'utf8');
const harness = source('tests/browser/lib/app-server.mjs');
const persistent = source('scripts/qa/prepare-browser-persistent.sh');

test('unified-QA runtime uses a file cache and a fixed synthetic audit origin', () => {
  const scratch = '/tmp/uim-browser-fixture';
  const runtime = unifiedQaRuntime({ scratch });
  assert.equal(runtime.env.CACHE_STORE, 'file');
  assert.notEqual(runtime.env.CACHE_STORE, 'array');
  assert.match(QA_SECURITY_AUDIT_ORIGIN, /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/);
  assert.equal(runtime.env.SECURITY_AUDIT_ORIGIN_UUID, QA_SECURITY_AUDIT_ORIGIN);
  assert.equal(unifiedQaRuntime({ scratch: '/tmp/other' }).env.SECURITY_AUDIT_ORIGIN_UUID, QA_SECURITY_AUDIT_ORIGIN, 'stable across runs');
  assert.match(source('config/security-audit.php'), /'origin_uuid' => env\('SECURITY_AUDIT_ORIGIN_UUID'\)/);
  // The persistent-fixture preparation uses the same cache kind and the same origin.
  assert.match(persistent, /^export CACHE_STORE=file$/m);
  assert.doesNotMatch(persistent, /^export CACHE_STORE=array$/m);
  assert.match(persistent, new RegExp(`^export SECURITY_AUDIT_ORIGIN_UUID=${QA_SECURITY_AUDIT_ORIGIN}$`, 'm'));
});

test('the selected cache satisfies ActorStepUp: allowed FileStore with exclusive locks', () => {
  const stepUp = source('app/Services/ActorStepUp.php');
  const allowed = stepUp.match(/in_array\(\$this->cache->getStore\(\)::class, \[([^\]]+)\], true\)/);
  assert.ok(allowed, 'ActorStepUp keeps its explicit store allowlist');
  assert.match(allowed[1], /\bFileStore::class\b/);
  assert.doesNotMatch(allowed[1], /ArrayStore/);
  assert.match(stepUp, /instanceof LockProvider/);
  // Laravel's file store follows storage_path(), so LARAVEL_STORAGE_PATH places it.
  const cache = source('config/cache.php');
  assert.match(cache, /'path' => storage_path\('framework\/cache\/data'\)/);
  assert.match(cache, /'lock_path' => storage_path\('framework\/cache\/locks'\)/);
  const directory = mkdtempSync(path.join(tmpdir(), 'uim-stepup-cache-'));
  try {
    const out = execFileSync('php', ['-r', `
      require 'vendor/autoload.php';
      use Illuminate\\Cache\\{ArrayStore, FileStore, MemcachedStore, RateLimiter, RedisStore, Repository};
      use Illuminate\\Contracts\\Cache\\LockProvider;
      use Illuminate\\Filesystem\\Filesystem;
      $accepts = fn ($c) => $c instanceof Repository && $c->getStore() instanceof LockProvider
          && in_array($c->getStore()::class, [FileStore::class, RedisStore::class, MemcachedStore::class], true);
      // Built like CacheManager::createFileDriver(): data path plus setLockDirectory(lock_path).
      $cache = new Repository((new FileStore(new Filesystem, $argv[1].'/data'))->setLockDirectory($argv[1].'/locks'));
      $held = $cache->getStore()->lock('k', 15); $held->get();
      $exclusive = ! $cache->getStore()->lock('k', 15)->get(); $held->release();
      $limiter = new RateLimiter($cache); $count = $limiter->hit('a', 60);
      echo json_encode([$accepts($cache), $accepts(new Repository(new ArrayStore)), $exclusive, $count === 1 && (int) $limiter->attempts('a') === 1]);
    `, directory], { cwd: REPO, encoding: 'utf8' });
    assert.deepEqual(JSON.parse(out), [true, false, true, true]);
  } finally {
    rmSync(directory, { recursive: true, force: true });
  }
});

test('unified-QA storage is QA-private and never the checkout storage', () => {
  const scratch = '/tmp/uim-browser-fixture';
  const perRun = unifiedQaRuntime({ scratch });
  assert.equal(perRun.root, path.join(scratch, 'storage'));
  assert.equal(perRun.env.LARAVEL_STORAGE_PATH, perRun.root);
  assert.equal(perRun.env.VIEW_COMPILED_PATH, path.join(perRun.root, 'framework/views'));
  for (const directory of ['framework/cache/data', 'framework/cache/locks', 'framework/sessions', 'framework/views', 'logs']) {
    assert.ok(perRun.directories.includes(directory), directory);
  }
  for (const unsafe of [REPO, path.join(REPO, 'storage'), path.join(REPO, 'storage') + '/', 'storage/uat']) {
    assert.throws(() => unifiedQaRuntime({ scratch, storage: unsafe }), /private QA tree/, unsafe);
  }
});

test('unified-QA UAT-login runs use fresh per-run storage inside the scratch directory', () => {
  // UAT logins in unified QA take the scratch runtime root, not the persistent storage/uat;
  // the runtime is then applied with that same root. Legacy and Phase 2 keep theirs.
  assert.match(harness, /: unifiedQa \? unifiedQaRuntime\(\{ scratch \}\)\.root : path\.join\(REPO, 'storage', 'uat'\);/);
  assert.match(harness, /\? '\/tmp\/opencode\/uim-documents-phase2-storage'/);
  assert.match(harness, /if \(unifiedQa\) \{\n\s+const runtime = unifiedQaRuntime\(\{ scratch \}\);/);
  assert.doesNotMatch(harness, /unifiedQaRuntime\(\{ scratch, storage:/, 'bootApp never passes a persistent storage root');
  assert.ok(harness.indexOf('LARAVEL_STORAGE_PATH: storage,') < harness.indexOf('const runtime = unifiedQaRuntime({ scratch });'));
  // Sessions are cookie-based (client-side), so logins within a run do not depend on server storage.
  assert.match(harness, /SESSION_DRIVER: 'cookie',/);
  // Scratch is a fresh mkdtemp per bootApp() call; stop() and the exit handler remove it whole.
  assert.match(harness, /const scratch = mkdtempSync\(path\.join\(tmpdir\(\), 'uim-browser-'\)\);/);
  assert.match(harness, /const stop = async \(\) => \{\n\s+await killServer\(\);\n\s+scrub\(\);/);
  assert.match(harness, /process\.on\('exit', \(\) => \{[\s\S]*?scrub\(\);/);
  assert.match(harness, /rmSync\(scratch, \{ recursive: true, force: true \}\)/);
  assert.match(harness, /mkdirSync\(path\.join\(runtime\.root, directory\), \{ recursive: true, mode: 0o700 \}\)/);
  // Behaviour on a real temporary tree: distinct per run, private, and fully removed by scrub.
  const runs = [mkdtempSync(path.join(tmpdir(), 'uim-browser-')), mkdtempSync(path.join(tmpdir(), 'uim-browser-'))];
  try {
    const roots = runs.map((scratch) => unifiedQaRuntime({ scratch }));
    assert.notEqual(roots[0].root, roots[1].root, 'each run gets its own storage');
    for (const [index, runtime] of roots.entries()) {
      assert.ok(runtime.root.startsWith(runs[index] + path.sep));
      for (const directory of runtime.directories) mkdirSync(path.join(runtime.root, directory), { recursive: true, mode: 0o700 });
      assert.equal(statSync(runtime.root).mode & 0o777, 0o700);
      assert.equal(statSync(path.join(runtime.root, 'framework/cache/locks')).mode & 0o777, 0o700);
      assert.equal(statSync(runs[index]).mode & 0o777, 0o700, 'mkdtemp scratch is private');
      rmSync(runs[index], { recursive: true, force: true });
      assert.equal(existsSync(runtime.root), false, 'scrub removes the per-run storage');
    }
  } finally {
    for (const scratch of runs) rmSync(scratch, { recursive: true, force: true });
  }
});

test('unified-QA target, role, loopback and UAT behaviour are unchanged', () => {
  for (const guard of [
    "database?.match(/^test_uim_[a-z0-9_]{1,48}$/)",
    "process.env.UIM_TEST_DISPOSABLE_DB !== database",
    "!['browser', 'browser-write'].includes(process.env.UIM_QA_ROLE)",
    "process.env.UIM_QA_ALLOW_BROWSER_RESET !== '1'",
    "process.env.BROWSER_DB_HOST !== '127.0.0.1'",
    "!process.env.UIM_QA_SERVER_UUID",
    "Unified persistent browser fixtures are read-only",
    "requires an already-migrated target; it will not reset the schema.",
    "'--host=127.0.0.1'",
    "UAT_PASSWORD: uatPassword,",
    "path.join(REPO, 'storage', 'uat')",
  ]) {
    assert.ok(harness.includes(guard), guard);
  }
  // Legacy and Phase 2 branches keep their array cache; only unified runs are overridden.
  assert.match(harness, /CACHE_STORE: 'array',/);
});
