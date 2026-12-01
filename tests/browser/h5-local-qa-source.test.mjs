import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import test from 'node:test';

const root = path.resolve(new URL('../..', import.meta.url).pathname);
const wrapper = path.join(root, 'scripts/qa/local-h5-qa.sh');
const python = path.join(root, 'scripts/qa/h5_local_qa.py');
const source = file => readFileSync(file, 'utf8');

function runWrapper(command) {
  return execFileSync('/bin/bash', [wrapper, command], {
    cwd: root,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  });
}

test('local QA wrapper forwards to the reduced-assurance runner', () => {
  const text = source(wrapper);
  assert.match(text, /^#!\/bin\/bash -p/m);
  assert.match(text, /^set -eu/m);
  assert.match(text, /h5_local_qa\.py/);
  assert.doesNotMatch(text, /h5-mariadb\.py/);
});

test('local QA runner is preparation only and never dispatches', () => {
  assert.match(runWrapper('status'), /Preparation only/);
  for (const command of ['create', 'preflight', 'initialize', 'migrate', 'test', 'finalize']) {
    let result;
    try {
      result = runWrapper(command);
    } catch (error) {
      assert.match(String(error.message), /Refusing local H5 MariaDB operation/);
      continue;
    }
    assert.fail(`operational command ${command} should refuse`);
  }
});

test('local QA runner refuses live adapters and has no live execution primitives', () => {
  const text = source(python);
  assert.ok(text.includes('type(adapter) is LocalOfflineAdapter'), 'must accept only the fixed offline adapter');
  assert.ok(text.includes("'runtime_verified': False"), 'offline simulation is not runtime acceptance');
  for (const primitive of ['import subprocess', 'import socket', 'import pymysql', 'import docker', 'os.system', 'os.exec', 'os.spawn', 'os.popen']) {
    assert.ok(!text.includes(primitive), `must not contain live execution primitive: ${primitive}`);
  }
});

test('local QA runner binds the exact reduced-assurance phase map', () => {
  const text = source(python);
  const phaseNames = ['create', 'initialize', 'migrate', 'test', 'finalize'];
  for (const phase of phaseNames) {
    assert.ok(text.includes(`'${phase}'`), `phase map must include ${phase}`);
  }
  assert.match(text, /ordered prefix/);
  assert.match(text, /must start with create/);
  assert.match(text, /owner approval and offline review required/);
});

test('local QA runner evidence sanitization reuses trust contracts', () => {
  const text = source(python);
  assert.ok(text.includes('sanitize_evidence'), 'must reuse trust evidence sanitizer');
  assert.ok(text.includes('STEP_REQUIRED'), 'must bind step-level trust evidence requirements');
  assert.ok(text.includes('TRUST'), 'must reuse the trust contracts module');
});
