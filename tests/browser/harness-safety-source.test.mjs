// Offline negative regression tests for the browser harness destructive-operation guards.
//
// No Laravel boot, database, migration, server, browser or network is involved. A fake
// `php` executable is placed first on PATH and records every invocation, so each refusal
// test proves the guarded command never reached a process. The fake always exits 0; the
// positive tests only prove that an authorized disposable target is still dispatched.
import assert from 'node:assert/strict';
import childProcess from 'node:child_process';
import { syncBuiltinESMExports } from 'node:module';
import { chmodSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { after, before, beforeEach, describe, test } from 'node:test';
import { artisan, bootApp, REPO } from './lib/app-server.mjs';

const HARNESS_ENV_KEYS = [
  'APP_ENV', 'DB_CONNECTION', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'DB_HOST', 'DB_PORT',
  'DB_URL', 'DB_SOCKET', 'DATABASE_URL',
  'BROWSER_DB_DATABASE', 'BROWSER_DB_USERNAME', 'BROWSER_DB_PASSWORD', 'BROWSER_DB_HOST', 'BROWSER_DB_PORT',
  'UIM_ALLOW_BROWSER_DB_RESET',
  'UIM_PHASE2_BROWSER', 'UIM_PHASE2_QA', 'UIM_ALLOW_PHASE2_QA', 'UIM_ALLOW_PHASE2_BROWSER_RESET',
  'UIM_ALLOW_PHASE2_SEED', 'UIM_PHASE2_SEED', 'UIM_PHASE2_SERVER_UUID',
  'UIM_UNIFIED_QA', 'UIM_QA_ROLE', 'UIM_QA_ALLOW_BROWSER_RESET', 'UIM_QA_ALLOW_BROWSER_FIXTURES',
  'UIM_QA_PORT', 'UIM_QA_SERVER_UUID', 'UIM_QA_EXPECTED_CURRENT_USER', 'UIM_TEST_DISPOSABLE_DB',
  'UIM_QA_SECRET_DIR', 'UAT_PASSWORD', 'UIM_QA_SEED_PASSWORD',
];

const BASELINE_ENV = { ...process.env };
const syntheticPassword = 'synthetic-not-a-real-credential';
const source = readFileSync(path.join(REPO, 'tests/browser/lib/app-server.mjs'), 'utf8');

let sandbox;
let fakeBin;
let fakePath;
let marker;

function clearHarnessEnv() {
  for (const key of Object.keys(process.env)) {
    if (!(key in BASELINE_ENV)) delete process.env[key];
  }
  for (const key of HARNESS_ENV_KEYS) delete process.env[key];
  Object.assign(process.env, BASELINE_ENV);
  for (const key of HARNESS_ENV_KEYS) delete process.env[key];
  if (fakePath) process.env.PATH = fakePath;
}

function setEnv(env) {
  for (const [key, value] of Object.entries(env)) {
    if (value === undefined) delete process.env[key];
    else process.env[key] = value;
  }
}

const legacyIdentity = () => ({
  APP_ENV: 'testing',
  DB_CONNECTION: 'mysql',
  DB_DATABASE: 'chs_uim_test',
  DB_USERNAME: 'chs_test',
  DB_PASSWORD: syntheticPassword,
  DB_HOST: '127.0.0.1',
  DB_PORT: '3306',
  BROWSER_DB_DATABASE: 'chs_uim_test',
  BROWSER_DB_USERNAME: 'chs_test',
  BROWSER_DB_PASSWORD: syntheticPassword,
  BROWSER_DB_HOST: '127.0.0.1',
  BROWSER_DB_PORT: '3306',
  UIM_ALLOW_BROWSER_DB_RESET: '1',
  UIM_UNIFIED_QA: undefined,
  UIM_PHASE2_BROWSER: undefined,
});

const unifiedFlags = (database = 'test_uim_qa3316_browser') => ({
  UIM_UNIFIED_QA: '1',
  UIM_QA_ROLE: 'browser',
  UIM_QA_ALLOW_BROWSER_RESET: '1',
  UIM_QA_PORT: '3316',
  UIM_QA_SERVER_UUID: 'synthetic-server-uuid',
  UIM_QA_EXPECTED_CURRENT_USER: 'uim_qa_browser@%',
  UIM_TEST_DISPOSABLE_DB: database,
  BROWSER_DB_DATABASE: database,
  BROWSER_DB_HOST: '127.0.0.1',
  BROWSER_DB_PORT: '3316',
  BROWSER_DB_USERNAME: 'uim_qa_browser',
  BROWSER_DB_PASSWORD: syntheticPassword,
  DB_CONNECTION: 'mysql',
  DB_DATABASE: database,
  DB_HOST: '127.0.0.1',
  DB_PORT: '3316',
});

function phpWasSpawned() {
  return existsSync(marker);
}

function expectRefusal(args, env = {}, pattern = /Refusing destructive browser setup/) {
  assert.throws(() => artisan(args, env), pattern);
  assert.equal(phpWasSpawned(), false, 'refusal must happen before any php command is spawned');
}

before(() => {
  sandbox = mkdtempSync(path.join(tmpdir(), 'uim-harness-safety-'));
  fakeBin = path.join(sandbox, 'bin');
  mkdirSync(fakeBin, { recursive: true, mode: 0o700 });
  marker = path.join(sandbox, 'php-calls.txt');
  const fakePhp = path.join(fakeBin, 'php');
  writeFileSync(fakePhp, `#!/bin/sh\nprintf '%s\\n' "$@" >> '${marker}'\nexit 0\n`);
  chmodSync(fakePhp, 0o755);
  fakePath = `${fakeBin}${path.delimiter}${process.env.PATH}`;
  process.env.PATH = fakePath;
});

beforeEach(() => {
  clearHarnessEnv();
  rmSync(marker, { force: true });
});

after(() => {
  Object.assign(process.env, BASELINE_ENV);
  for (const key of Object.keys(process.env)) {
    if (!(key in BASELINE_ENV)) delete process.env[key];
  }
  rmSync(sandbox, { recursive: true, force: true });
});

describe('legacy chs_uim_test destructive setup is permanently refused', () => {
  test('refuses migrate:fresh even with the exact legacy identity, credentials and reset flag', () => {
    setEnv(legacyIdentity());
    expectRefusal(['migrate:fresh', '--force', '--no-interaction'], {});
  });

  test('refuses db:wipe and every schema-mutating migrate command with the legacy identity', () => {
    setEnv(legacyIdentity());
    for (const command of ['db:wipe', 'migrate', 'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'migrate:install']) {
      expectRefusal([command], {});
    }
  });

  test('refuses when the legacy identity and reset flag are supplied only through the env argument', () => {
    expectRefusal(['migrate:fresh', '--force'], legacyIdentity());
  });

  test('refuses when BROWSER_DB_* credentials are supplied instead of DB_* credentials', () => {
    setEnv({
      APP_ENV: 'testing',
      BROWSER_DB_DATABASE: 'chs_uim_test',
      BROWSER_DB_USERNAME: 'chs_test',
      BROWSER_DB_PASSWORD: syntheticPassword,
      BROWSER_DB_HOST: '127.0.0.1',
      BROWSER_DB_PORT: '3306',
      UIM_ALLOW_BROWSER_DB_RESET: '1',
    });
    expectRefusal(['migrate:fresh', '--force']);
  });

  test('refuses when the process environment still contains a database name', () => {
    setEnv({ ...legacyIdentity(), DB_DATABASE: 'chs_uim_test' });
    expectRefusal(['migrate:fresh', '--force'], { DB_DATABASE: 'chs_uim_test' });
  });
});

describe('protected and non-disposable schemas are refused under every flag combination', () => {
  test('all reset flags and manually supplied credentials cannot bypass protected targets', () => {
    for (const database of ['chs_uim_test', 'chs_uim', 'production_db']) {
      for (const mode of [{}, { UIM_UNIFIED_QA: '1' }, { UIM_PHASE2_BROWSER: '1' }, { UIM_UNIFIED_QA: '1', UIM_PHASE2_BROWSER: '1' }]) {
        expectRefusal(['migrate:fresh', '--force'], {
          ...legacyIdentity(), ...unifiedFlags(database), ...mode,
          UIM_ALLOW_PHASE2_QA: '1', UIM_ALLOW_PHASE2_BROWSER_RESET: '1',
        });
      }
    }
  });

  test('an explicitly cleared target does not inherit the process target', () => {
    setEnv(unifiedFlags());
    expectRefusal(['migrate:fresh'], { DB_DATABASE: '' });
  });
  test('refuses chs_uim_test even when every Unified QA flag and role is supplied', () => {
    setEnv({
      ...unifiedFlags('chs_uim_test'),
      UIM_TEST_DISPOSABLE_DB: 'chs_uim_test',
      UIM_ALLOW_BROWSER_DB_RESET: '1',
    });
    expectRefusal(['migrate:fresh', '--force']);
  });

  test('refuses the production chs_uim schema', () => {
    setEnv({ ...unifiedFlags('chs_uim'), UIM_TEST_DISPOSABLE_DB: 'chs_uim' });
    expectRefusal(['db:wipe']);
  });

  test('refuses an arbitrary production-looking schema', () => {
    setEnv({ ...unifiedFlags('production_db'), UIM_TEST_DISPOSABLE_DB: 'production_db' });
    expectRefusal(['migrate:fresh', '--force']);
  });

  test('refuses an unset schema', () => {
    setEnv({ ...unifiedFlags('') });
    expectRefusal(['migrate:fresh', '--force']);
  });
});

describe('Unified QA authorization is required and strict', () => {
  test('refuses a disposable test_uim_* target without UIM_QA_ALLOW_BROWSER_RESET=1', () => {
    setEnv({ ...unifiedFlags(), UIM_QA_ALLOW_BROWSER_RESET: '0' });
    expectRefusal(['migrate:fresh', '--force']);
  });

  test('refuses a disposable test_uim_* target with the wrong role', () => {
    setEnv({ ...unifiedFlags(), UIM_QA_ROLE: 'phpunit' });
    expectRefusal(['migrate:fresh', '--force']);
  });

  test('refuses a disposable test_uim_* target on a non-loopback host', () => {
    setEnv({ ...unifiedFlags(), BROWSER_DB_HOST: '192.0.2.10', DB_HOST: '192.0.2.10' });
    expectRefusal(['migrate:fresh', '--force']);
  });

  test('refuses a disposable test_uim_* target whose port differs from UIM_QA_PORT', () => {
    setEnv({ ...unifiedFlags(), UIM_QA_PORT: '3317' });
    expectRefusal(['migrate:fresh', '--force']);
  });

  test('refuses a disposable test_uim_* target without a server UUID', () => {
    setEnv({ ...unifiedFlags(), UIM_QA_SERVER_UUID: undefined });
    expectRefusal(['migrate:fresh', '--force']);
  });
});

describe('legitimate paths remain available', () => {
  test('Phase 2 dispatch follows successful preflight and stops on failed preflight (mocked)', () => {
    const original = childProcess.spawnSync;
    const calls = [];
    let status = 0;
    childProcess.spawnSync = (command, args) => {
      calls.push([command, args]);
      return { status: command === 'bash' ? status : 0, stdout: '', stderr: '' };
    };
    syncBuiltinESMExports();
    const env = {
      APP_ENV: 'testing', DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1', DB_PORT: '3312',
      DB_DATABASE: 'test_uim_workspace_phase2_20261031', DB_USERNAME: 'uim_phase2_qa',
      DB_PASSWORD: syntheticPassword, DB_URL: '', DATABASE_URL: '', DB_SOCKET: '',
      UIM_PHASE2_BROWSER: '1', UIM_ALLOW_PHASE2_QA: '1', UIM_ALLOW_PHASE2_BROWSER_RESET: '1',
      UIM_TEST_DISPOSABLE_DB: 'test_uim_workspace_phase2_20261031', UIM_PHASE2_SERVER_UUID: 'synthetic-uuid',
    };
    try {
      artisan(['migrate:fresh', '--force'], env);
      assert.deepEqual(calls.map(([command]) => command), ['bash', 'php']);
      calls.length = 0;
      status = 2;
      assert.throws(() => artisan(['migrate:fresh'], env), /preflight failed/);
      assert.deepEqual(calls.map(([command]) => command), ['bash']);
    } finally {
      childProcess.spawnSync = original;
      syncBuiltinESMExports();
    }
  });
  test('non-destructive commands still run against the legacy identity', () => {
    setEnv(legacyIdentity());
    assert.doesNotThrow(() => artisan(['key:generate', '--show'], {}, true));
    assert.equal(phpWasSpawned(), true);
  });

  test('Unified QA flags cannot authorize a direct reset, even on a disposable target', () => {
    setEnv(unifiedFlags());
    expectRefusal(['migrate:fresh', '--force', '--no-interaction']);
  });

  test('the Phase 2 destructive branch is preserved in source with its exact target and reset gate', () => {
    assert.match(source, /if \(!phase2\) throw new Error/);
    assert.match(source, /database === 'test_uim_workspace_phase2_20261031'/);
    assert.match(source, /UIM_ALLOW_PHASE2_BROWSER_RESET/);
    assert.match(source, /scripts\/test-documents-phase2-disposable\.sh/);
  });
});

describe('bootApp refuses legacy and unsafe targets before any command', () => {
  test('refuses a legacy boot with the exact legacy identity and reset flag', async () => {
    setEnv(legacyIdentity());
    await assert.rejects(
      bootApp({}),
      /Refusing legacy browser harness setup/,
    );
    assert.equal(phpWasSpawned(), false);
  });

  test('refuses a bare legacy boot with no QA flags', async () => {
    setEnv({ BROWSER_DB_DATABASE: 'chs_uim_test' });
    await assert.rejects(bootApp({}), /Refusing legacy browser harness setup/);
    assert.equal(phpWasSpawned(), false);
  });

  test('changing the legacy database name cannot enable boot', async () => {
    setEnv({ BROWSER_DB_DATABASE: 'test_uim_manually_supplied', UIM_ALLOW_BROWSER_DB_RESET: '1' });
    await assert.rejects(bootApp({}), /Refusing legacy browser harness setup/);
    assert.equal(phpWasSpawned(), false);
  });

  test('refuses Unified QA pointed at the protected chs_uim_test schema', async () => {
    setEnv({ ...unifiedFlags('chs_uim_test'), UIM_TEST_DISPOSABLE_DB: 'chs_uim_test' });
    await assert.rejects(
      bootApp({}),
      /Unified UIM QA browser target missing or inconsistent/,
    );
    assert.equal(phpWasSpawned(), false);
  });

  test('refuses Unified QA with a non-loopback host', async () => {
    setEnv({ ...unifiedFlags(), BROWSER_DB_HOST: '192.0.2.10' });
    await assert.rejects(
      bootApp({}),
      /Unified UIM QA browser target missing or inconsistent/,
    );
    assert.equal(phpWasSpawned(), false);
  });

  test('refuses Phase 2 with an inconsistent target', async () => {
    setEnv({
      UIM_PHASE2_BROWSER: '1',
      BROWSER_DB_DATABASE: 'chs_uim_test',
      UIM_TEST_DISPOSABLE_DB: '',
      UIM_ALLOW_PHASE2_QA: '',
      UIM_ALLOW_PHASE2_BROWSER_RESET: '',
      BROWSER_DB_HOST: '127.0.0.1',
      BROWSER_DB_PORT: '3312',
      BROWSER_DB_USERNAME: 'uim_phase2_qa',
      BROWSER_DB_PASSWORD: syntheticPassword,
      UIM_PHASE2_SERVER_UUID: '',
    });
    await assert.rejects(
      bootApp({}),
      /Phase 2 browser target missing or inconsistent/,
    );
    assert.equal(phpWasSpawned(), false);
  });
});

describe('source contracts', () => {
  test('the legacy authorization branch and destructive boot call are gone', () => {
    assert.doesNotMatch(source, /isLegacyAuthorized/);
    assert.doesNotMatch(source, /(?:process\.env|env)\.UIM_ALLOW_BROWSER_DB_RESET/);
    assert.doesNotMatch(source, /artisan\(\['migrate:fresh'/);
    assert.match(source, /Refusing legacy browser harness setup/);
    assert.match(source, /PROTECTED_SCHEMAS = new Set\(\['chs_uim', 'chs_uim_test'\]\)/);
    assert.match(source, /DISPOSABLE_BROWSER_SCHEMA = \/\^test_uim_\[a-z0-9_\]\{1,48\}\$\//);
  });
});
