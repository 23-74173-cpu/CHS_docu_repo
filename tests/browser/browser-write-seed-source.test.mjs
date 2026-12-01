// Offline guard for the optional browser-write UAT seeding path. The real script is copied into
// a temporary tree with a fake preflight.sh and a fake php that only record calls, so nothing
// here can reach MySQL, run artisan or read real credentials. All values are synthetic.
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { chmodSync, copyFileSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, statSync, symlinkSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { after, test } from 'node:test';
import { REPO } from './lib/app-server.mjs';

const source = (file) => readFileSync(path.join(REPO, file), 'utf8');
const work = mkdtempSync(path.join(tmpdir(), 'uim-bw-seed-contract-'));
after(() => rmSync(work, { recursive: true, force: true }));

const SYNTH_PASSWORD = 'synthetic-uat-password-not-real-0001';

function sandbox() {
  const root = mkdtempSync(path.join(work, 'tree-'));
  mkdirSync(path.join(root, 'scripts/qa'), { recursive: true });
  mkdirSync(path.join(root, 'bin'));
  copyFileSync(path.join(REPO, 'scripts/qa/prepare-browser-write.sh'), path.join(root, 'scripts/qa/prepare-browser-write.sh'));
  // Exercise the real acquire/re-exec/inherited-descriptor verification, on a
  // synthetic port only. Never set a fake lock FD or replace the lock verifier.
  copyFileSync(path.join(REPO, 'scripts/qa/qa-instance-lock.py'), path.join(root, 'scripts/qa/qa-instance-lock.py'));
  const log = path.join(root, 'calls.log');
  writeFileSync(path.join(root, 'scripts/qa/preflight.sh'), `#!/bin/bash\necho preflight >> "${log}"\n`, { mode: 0o700 });
  // Records argv and only non-secret facts about the seeding environment.
  writeFileSync(path.join(root, 'bin/php'), `#!/bin/bash
if [[ "$1" == -r ]]; then
  if [[ "$2" == *base64_encode* ]]; then echo "synthetic-app-key"; else echo "php -r verify" >> "${log}"; fi
  exit 0
fi
echo "php $*" >> "${log}"
if [[ "$1" == artisan && "$2" == db:seed ]]; then
  echo "seed-env role=$UIM_QA_ROLE db=$DB_DATABASE storage_matches=$([[ "$UIM_QA_UAT_STORAGE_PATH" == "$LARAVEL_STORAGE_PATH" ]] && echo yes || echo no) storage=$LARAVEL_STORAGE_PATH disk=$DOCUMENTS_DISK cache=$CACHE_STORE fixtures=$UIM_QA_ALLOW_BROWSER_FIXTURES uat_len_ok=$([[ \${#UAT_PASSWORD} -ge 16 ]] && echo yes || echo no) origin_set=$([[ -n "$SECURITY_AUDIT_ORIGIN_UUID" ]] && echo yes || echo no)" >> "${log}"
fi
`, { mode: 0o700 });
  const secret = path.join(root, 'private');
  mkdirSync(secret, { mode: 0o700 });
  chmodSync(secret, 0o700);
  return { root, log, secret };
}

function env(box, overrides = {}) {
  const base = {
    PATH: `${path.join(box.root, 'bin')}:/usr/bin:/bin`,
    UIM_QA_ROLE: 'browser-write', UIM_QA_ALLOW_BROWSER_FIXTURES: '1', UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION: '1', UIM_UNIFIED_QA: '1',
    UIM_QA_BROWSER_WRITE_DB: 'test_uim_contract_bw', UIM_QA_BROWSER_DB: 'test_uim_contract_browser', UIM_QA_PHPUNIT_DB: 'test_uim_contract_phpunit',
    UIM_QA_BROWSER_WRITE_USERNAME: 'uim_qa_browser_write',
    BROWSER_DB_DATABASE: 'test_uim_contract_bw', BROWSER_DB_USERNAME: 'uim_qa_browser_write', BROWSER_DB_PASSWORD: 'synthetic-db', BROWSER_DB_HOST: '127.0.0.1',
    DB_DATABASE: 'test_uim_contract_bw', DB_USERNAME: 'uim_qa_browser_write', DB_PASSWORD: 'synthetic-db', DB_HOST: '127.0.0.1', DB_PORT: '43160', UIM_QA_EXPECTED_PORT: '43160',
    UIM_TEST_DISPOSABLE_DB: 'test_uim_contract_bw',
    APP_CONFIG_CACHE: path.join(box.root, 'no-config-cache.php'),
  };
  const merged = { ...base, ...overrides };
  for (const [key, value] of Object.entries(merged)) if (value === undefined) delete merged[key];
  return merged;
}

const seedEnv = (box, overrides = {}) => env(box, {
  UIM_QA_ALLOW_BROWSER_WRITE_SEED: '1', UIM_QA_ALLOW_BROWSER_WRITE_RESET: '1',
  UAT_PASSWORD: SYNTH_PASSWORD, UIM_QA_SEED_PASSWORD: SYNTH_PASSWORD, UIM_QA_SECRET_DIR: box.secret, ...overrides,
});

function run(box, environment) {
  const fakePhp = spawnSync('/bin/bash', ['-c', 'command -v php'], { env: environment, encoding: 'utf8' }).stdout.trim();
  assert.equal(fakePhp, path.join(box.root, 'bin/php'), 'fake php must shadow the real one');
  const result = spawnSync('/bin/bash', [path.join(box.root, 'scripts/qa/prepare-browser-write.sh')], { env: environment, encoding: 'utf8' });
  const calls = existsSync(box.log) ? readFileSync(box.log, 'utf8').trim().split('\n').filter(Boolean) : [];
  return { status: result.status, stderr: result.stderr, stdout: result.stdout, calls };
}

test('default and reset-only preparation are unchanged and never seed', () => {
  let box = sandbox();
  let r = run(box, env(box));
  assert.equal(r.status, 0, r.stderr);
  assert.deepEqual(r.calls, ['preflight', 'php artisan migrate --force --no-interaction']);
  box = sandbox();
  r = run(box, env(box, { UIM_QA_ALLOW_BROWSER_WRITE_RESET: '1', UAT_PASSWORD: SYNTH_PASSWORD }));
  assert.equal(r.status, 0, r.stderr);
  assert.deepEqual(r.calls, ['preflight', 'php artisan migrate:fresh --force --no-interaction'], 'reset alone never seeds');
  assert.equal(existsSync(path.join(box.secret, 'browser-write-storage')), false);
});

test('authorized seeding resets, then seeds UatTestSeeder into the private browser-write storage and verifies', () => {
  const box = sandbox();
  const r = run(box, seedEnv(box));
  assert.equal(r.status, 0, r.stderr);
  const storage = path.join(box.secret, 'browser-write-storage');
  assert.deepEqual(r.calls, [
    'preflight',
    'php artisan migrate:fresh --force --no-interaction',
    'php artisan db:seed --class=UatTestSeeder --no-interaction',
    `seed-env role=browser-write db=test_uim_contract_bw storage_matches=yes storage=${storage} disk=local cache=file fixtures=1 uat_len_ok=yes origin_set=yes`,
    'php -r verify',
  ]);
  for (const directory of ['', 'framework/cache/data', 'framework/cache/locks', 'framework/views', 'app/private/documents']) {
    assert.equal(statSync(path.join(storage, directory)).mode & 0o777, 0o700, directory || 'storage root');
  }
  assert.doesNotMatch(r.stdout + r.stderr, new RegExp(SYNTH_PASSWORD), 'password never echoed');
});

test('a forged inherited lock descriptor refuses before preflight or fake PHP', () => {
  const box = sandbox();
  const r = run(box, env(box, { UIM_QA_INSTANCE_LOCK_FD: '9999' }));
  assert.equal(r.status, 2);
  assert.match(r.stderr, /instance-wide QA lock/);
  assert.deepEqual(r.calls, []);
});

test('an exclusive sandbox window cannot be downgraded to browser preparation', () => {
  const box = sandbox();
  const r = spawnSync('/usr/bin/python3', ['-I', path.join(box.root, 'scripts/qa/qa-instance-lock.py'),
    'acquire', 'exclusive', '43160', '--', '/bin/bash', path.join(box.root, 'scripts/qa/prepare-browser-write.sh')],
  { env: env(box), encoding: 'utf8' });
  assert.equal(r.status, 2);
  assert.match(r.stderr, /instance-wide QA lock/);
  assert.equal(existsSync(box.log), false, 'no preflight or fake PHP dispatch inside an exclusive window');
});

test('failed sandbox preflight stops before fake migrations or seeding', () => {
  const box = sandbox();
  writeFileSync(path.join(box.root, 'scripts/qa/preflight.sh'), '#!/bin/bash\nexit 2\n', { mode: 0o700 });
  const r = run(box, seedEnv(box));
  assert.equal(r.status, 2);
  assert.deepEqual(r.calls, []);
});

test('seeding refuses before preflight when any prerequisite is missing or unsafe', () => {
  const cases = {
    'without reset': [{ UIM_QA_ALLOW_BROWSER_WRITE_RESET: undefined }, 'requires UIM_QA_ALLOW_BROWSER_WRITE_RESET=1'],
    'without UAT password': [{ UAT_PASSWORD: undefined }, 'UAT_PASSWORD'],
    'short UAT password': [{ UAT_PASSWORD: 'short', UIM_QA_SEED_PASSWORD: 'short' }, 'UAT_PASSWORD'],
    'mismatched seed password': [{ UIM_QA_SEED_PASSWORD: SYNTH_PASSWORD + 'x' }, 'UAT_PASSWORD'],
    'persistent-browser target': [{ UIM_QA_BROWSER_DB: 'test_uim_contract_bw' }, 'persistent-browser or PHPUnit'],
    'PHPUnit target': [{ UIM_QA_PHPUNIT_DB: 'test_uim_contract_bw' }, 'persistent-browser or PHPUnit'],
    'disposable target not explicit': [{ UIM_TEST_DISPOSABLE_DB: 'test_uim_other' }, 'explicit browser-write seeding target'],
    'no private directory': [{ UIM_QA_SECRET_DIR: undefined }, 'private QA directory'],
    'relative private directory': [{ UIM_QA_SECRET_DIR: 'private' }, 'private QA directory'],
  };
  for (const [label, [overrides, message]] of Object.entries(cases)) {
    const box = sandbox();
    const r = run(box, seedEnv(box, overrides));
    assert.equal(r.status, 2, `${label}: ${r.stderr}`);
    assert.match(r.stderr, new RegExp(message.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')), label);
    assert.deepEqual(r.calls, [], `${label}: refused before preflight, migration or seeding`);
  }
  for (const target of ['chs_uim_test', 'chs_uim']) {
    const box = sandbox();
    const protectedEnv = seedEnv(box, { UIM_QA_BROWSER_WRITE_DB: target, BROWSER_DB_DATABASE: target, DB_DATABASE: target, UIM_TEST_DISPOSABLE_DB: target });
    const r = run(box, protectedEnv);
    assert.equal(r.status, 2, target);
    assert.deepEqual(r.calls, [], `${target} refused before any call`);
  }
  let box = sandbox();
  chmodSync(box.secret, 0o755);
  let r = run(box, seedEnv(box));
  assert.equal(r.status, 2); assert.match(r.stderr, /owner\/mode mismatch/); assert.deepEqual(r.calls, []);
  box = sandbox();
  mkdirSync(path.join(box.secret, 'browser-write-storage'), { mode: 0o755 });
  chmodSync(path.join(box.secret, 'browser-write-storage'), 0o755);
  r = run(box, seedEnv(box));
  assert.equal(r.status, 2); assert.match(r.stderr, /seed storage is unsafe/); assert.deepEqual(r.calls, []);
  box = sandbox();
  symlinkSync(box.secret, path.join(box.root, 'linked-private'));
  r = run(box, seedEnv(box, { UIM_QA_SECRET_DIR: path.join(box.root, 'linked-private') }));
  assert.equal(r.status, 2); assert.deepEqual(r.calls, []);
});

test('existing browser-write role, fixture, migration and endpoint guards still apply', () => {
  for (const [label, overrides] of Object.entries({
    role: { UIM_QA_ROLE: 'browser' },
    fixtures: { UIM_QA_ALLOW_BROWSER_FIXTURES: undefined },
    migration: { UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION: undefined },
    unified: { UIM_UNIFIED_QA: undefined },
    schema: { BROWSER_DB_DATABASE: 'test_uim_other' },
    host: { BROWSER_DB_HOST: '0.0.0.0' },
    port: { DB_PORT: '3306' },
  })) {
    const box = sandbox();
    const r = run(box, seedEnv(box, overrides));
    assert.equal(r.status, 2, label);
    assert.deepEqual(r.calls, [], `${label}: refused before any call`);
  }
});

test('only the existing UatTestSeeder is used, and ordinary browser runs never seed', () => {
  const script = source('scripts/qa/prepare-browser-write.sh');
  assert.equal(script.match(/db:seed/g).length, 1);
  assert.match(script, /php artisan db:seed --class=UatTestSeeder --no-interaction/);
  const seeder = source('database/seeders/UatTestSeeder.php');
  assert.match(seeder, /env\('UIM_QA_ROLE'\) === 'browser-write'[\s\S]*?env\('UIM_QA_ALLOW_BROWSER_FIXTURES'\) === '1'/);
  assert.match(seeder, /'browser-write-storage'/);
  assert.doesNotMatch(source('scripts/qa/test-browser.sh'), /db:seed|Seeder/);
  const harness = source('tests/browser/lib/app-server.mjs');
  assert.doesNotMatch(harness, /SiteContentSeeder/, 'the legacy unconditional seed call is gone');
  assert.doesNotMatch(harness, /artisan\(\['db:seed'/);
  assert.match(harness, /Refusing legacy browser harness setup/);
  assert.match(harness, /Unified persistent browser fixtures are read-only/);
  assert.match(source('tests/browser/uat-roles.mjs'), /if \(process\.env\.UIM_UNIFIED_QA !== '1'\) \{\n\s+artisan\(\['db:seed', '--class=UatTestSeeder'/);
});

test('uat-roles screenshots go to a private per-run directory without changing assertions', () => {
  const roles = source('tests/browser/uat-roles.mjs');
  assert.doesNotMatch(roles, /'\/tmp\/uim-uat'/);
  assert.match(roles, /const screenshotDir = fs\.mkdtempSync\(path\.join\(tmpdir\(\), 'uim-uat-'\)\);/);
  assert.equal(roles.match(/path\.join\(screenshotDir, /g).length, 3, 'all screenshots use the per-run directory');
  assert.equal(roles.match(/ok\(/g).length, 24, 'assertion count: 15 originals, 7 CADS card/dialog/form/decision checks, 2 seeded-download checks');
  const directory = mkdtempSync(path.join(tmpdir(), 'uim-uat-'));
  try {
    assert.equal(statSync(directory).mode & 0o777, 0o700, 'mkdtemp directories are private');
  } finally {
    rmSync(directory, { recursive: true, force: true });
  }
});
