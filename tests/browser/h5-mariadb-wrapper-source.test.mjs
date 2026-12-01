import assert from 'node:assert/strict';
import { chmodSync, existsSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import path from 'node:path';
import test from 'node:test';

const root = path.resolve(new URL('../..', import.meta.url).pathname);
const provision = path.join(root, 'scripts/qa/provision-h5-mariadb.sh');
const runner = path.join(root, 'scripts/qa/test-h5-mariadb.sh');
const python = path.join(root, 'scripts/qa/h5-mariadb.py');
const testCase = path.join(root, 'tests/TestCase.php');
const source = file => readFileSync(file, 'utf8');

function fixtureEnv() {
  const base = mkdtempSync(path.join(tmpdir(), 'uim-h5-mariadb-contract-'));
  const secrets = path.join(base, 'secrets');
  const evidence = path.join(base, 'evidence');
  mkdirSync(secrets, { mode: 0o700 });
  mkdirSync(evidence, { mode: 0o700 });
  writeFileSync(path.join(secrets, 'mariadb-root-password'), 'contract-only\n', { mode: 0o600 });
  writeFileSync(path.join(secrets, 'credentials.env'), 'contract-only\n', { mode: 0o600 });
  const revision = execFileSync('git', ['rev-parse', 'HEAD'], { cwd: root, encoding: 'utf8' }).trim();
  return {
    ...process.env,
    H5_MARIADB_APPROVAL_ID: 'offline-contract',
    H5_MARIADB_SOURCE_REVISION: revision,
    H5_MARIADB_IMAGE: 'mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d',
    H5_MARIADB_PLATFORM_MANIFEST: 'sha256:4817c4f8ac0c9141f6fe42337ec256b7a88dc9461e37be725528688066567e9d',
    H5_MARIADB_CONTAINER: 'uim-h5-mariadb-20261121',
    H5_MARIADB_VOLUME: 'uim-h5-mariadb-20261121-data',
    H5_MARIADB_NETWORK: 'uim-h5-mariadb-20261121-net',
    H5_MARIADB_PORT: '3317',
    H5_MARIADB_PHPUNIT_DB: 'test_uim_h5_mariadb_phpunit',
    H5_MARIADB_BROWSER_DB: 'test_uim_h5_mariadb_browser',
    H5_MARIADB_BROWSER_WRITE_DB: 'test_uim_h5_mariadb_browser_write',
    H5_MARIADB_SECRET_DIR: secrets,
    H5_MARIADB_EVIDENCE_DIR: evidence,
    H5_MARIADB_LOCK_FILE: path.join(base, 'instance.lock'),
    H5_MARIADB_OFFLINE: '1',
  };
}

function runValidate(env) {
  return execFileSync(provision, ['validate'], { cwd: root, env, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] });
}

function runStatus(env) {
  return execFileSync(provision, ['status'], { cwd: root, env, encoding: 'utf8' });
}

test('dedicated wrappers and common validator exist without changing MySQL runners', () => {
  assert.match(source(provision), /h5-mariadb\.py/);
  assert.match(source(runner), /h5-mariadb\.py/);
  assert.match(source(provision), /h5-mariadb\.py.*provision/);
  assert.match(source(runner), /h5-mariadb\.py.*test/);
  assert.match(source(python), /INDEX.*sha256:54f493/);
  assert.match(source(python), /MANIFEST.*sha256:4817c4f8/);
  assert.doesNotMatch(source(provision), /scripts\/qa\/provision\.sh/);
  assert.doesNotMatch(source(runner), /scripts\/qa\/test-phpunit\.sh/);
});

test('PHPUnit harness refuses MariaDB before boot and preserves the MySQL branch', () => {
  const harness = source(testCase);
  assert.match(harness, /UIM_H5_MARIADB/);
  assert.match(harness, /APPROVED_TEST_PORTS/);
  assert.match(harness, /database\.default.*mysql/);
});

test('status reports preparation only without Docker or database access', () => {
  const env = fixtureEnv();
  const fakeBin = mkdtempSync(path.join(tmpdir(), 'uim-h5-fake-docker-'));
  const marker = path.join(fakeBin, 'called');
  const fakeDocker = path.join(fakeBin, 'docker');
  writeFileSync(fakeDocker, `#!/bin/sh\ntouch ${marker}\nexit 99\n`, { mode: 0o700 });
  chmodSync(fakeDocker, 0o700);
  env.PATH = `${fakeBin}:${process.env.PATH}`;
  assert.match(runStatus(env), /Preparation only:/);
  assert.equal(existsSync(marker), false, 'offline validation must not invoke Docker');
});

test('unsupported validate refuses even with changed image, platform, port, schema or vendor', () => {
  for (const [key, value] of [
    ['H5_MARIADB_IMAGE', 'mariadb:13.0.2'],
    ['H5_MARIADB_PLATFORM_MANIFEST', 'sha256:bad'],
    ['H5_MARIADB_PORT', '3316'],
    ['H5_MARIADB_PHPUNIT_DB', 'chs_uim_test'],
    ['DB_CONNECTION', 'mysql'],
  ]) {
    const env = fixtureEnv();
    env[key] = value;
    assert.throws(() => runValidate(env), /Refusing H5 MariaDB operation/);
  }
});

test('unsupported validate refuses even with missing or unsafe path, revision or lock settings', () => {
  for (const mutate of [
    env => { env.H5_MARIADB_SECRET_DIR = path.join(root, 'storage'); },
    env => { env.H5_MARIADB_SOURCE_REVISION = '0'.repeat(40); },
    env => { delete env.H5_MARIADB_LOCK_FILE; },
    env => { env.H5_MARIADB_EVIDENCE_DIR = path.join(root, 'evidence'); },
  ]) {
    const env = fixtureEnv();
    mutate(env);
    assert.throws(() => runValidate(env), /Refusing H5 MariaDB operation/);
  }
});

test('execution paths require explicit approval and never accept unsupported fallback settings', () => {
  const env = fixtureEnv();
  const options = { cwd: root, env, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] };
  assert.throws(() => execFileSync(provision, ['create'], options), /Refusing H5 MariaDB operation/);
  assert.throws(() => execFileSync(runner, ['test', 'tests/Feature/SecurityAuditTest.php'], options), /Refusing H5 MariaDB operation/);
  env.H5_MARIADB_EXECUTE = '1';
  env.DB_CONNECTION = 'mysql';
  assert.throws(() => execFileSync(runner, ['validate'], options), /Refusing H5 MariaDB operation/);
});

test('H5 MariaDB source fails closed on scope, replay, private state and identity boundaries', () => {
  const pythonSource = source(python);
  const harnessSource = source(testCase);
  // Non-test scopes are strings; test scope binds the exact selection.
  assert.ok(pythonSource.includes("('create', 'initialize', 'migrate', ['test', *TESTS], 'finalize')"), 'canonical scope allowlist');
  // Consume must require independent custody before any approval use.
  assert.match(pythonSource, /require\(public_key is not None, 'no trusted issuer'\)/);
  // Replay and window validation must remain enforced after signature checks.
  assert.ok(pythonSource.includes('type(start) is type(end) is type(now) is int'), 'integer execution window');
  assert.ok(pythonSource.includes("type(claims['nonce']) is str and re.fullmatch('[0-9a-f]{32}', claims['nonce'])"), 'strict nonce format');
  // Private state must be private-directory scoped, not merely mode-checked.
  assert.match(pythonSource, /def private_directory\(path\)/);
  assert.match(pythonSource, /O_NOFOLLOW/);
  // Identity checks must compare pinned digests, not permissive equality.
  assert.match(pythonSource, /expected_digest/);
  // Harness must keep the H5 branch fail-closed before boot.
  assert.match(harnessSource, /H5 MariaDB execution is disabled before application boot/);
  assert.doesNotMatch(harnessSource, /H5_MARIADB_EXECUTE/);
});

test('offline coordinator is isolated from CLI and has no process or SQL adapter', () => {
  const text = source(python);
  const main = text.split('def main(args):')[1].split("if __name__")[0];
  assert.ok(!/\b(?:rehearse|consume|docker_identity|database_preflight)\s*\(|adapter\.\w+\s*\(/.test(main), 'CLI must never enter rehearsal or a live adapter');
  assert.ok(text.includes('type(adapter) is OfflineAdapter'), 'only fixed synthetic adapter');
  assert.ok(text.includes("'runtime_verified': False"), 'simulation is not acceptance');
  assert.ok(!/import (subprocess|socket|pymysql|mysql|docker)|os\.(system|exec|spawn|popen)/.test(text), 'no live execution primitives');
});

test('all operational wrapper commands stay disabled even with execution flags', () => {
  const env = { ...process.env, H5_MARIADB_EXECUTE: '1', H5_MARIADB_OFFLINE: '1', H5_APPROVAL_ID: 'synthetic' };
  for (const wrapper of [provision, runner]) {
    for (const command of ['create', 'preflight', 'initialize', 'migrate', 'test', 'finalize']) {
      assert.throws(() => execFileSync(wrapper, [command], {
        cwd: root, env, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'],
      }), /Refusing H5 MariaDB operation/);
    }
  }
});
