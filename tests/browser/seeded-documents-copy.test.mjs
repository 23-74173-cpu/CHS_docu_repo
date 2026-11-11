// copySeededDocuments() on synthetic temp trees: copies the private seeded documents only,
// and refuses unsafe storage. No server, database or real QA directory.
import test from 'node:test';
import assert from 'node:assert/strict';
import { chmodSync, mkdirSync, mkdtempSync, readFileSync, rmSync, statSync, symlinkSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { copySeededDocuments } from './lib/app-server.mjs';

const BYTES = 'Fictional UAT CFIM budget document. No real council data.\n';

function fixture() {
  const root = mkdtempSync(path.join(tmpdir(), 'uim-seed-copy-'));
  const secret = path.join(root, 'secret');
  const documents = path.join(secret, 'browser-write-storage', 'app', 'private', 'documents');
  mkdirSync(path.join(documents, 'uat'), { recursive: true, mode: 0o700 });
  for (let dir = path.join(documents, 'uat'); dir !== root; dir = path.dirname(dir)) chmodSync(dir, 0o700);
  writeFileSync(path.join(documents, 'uat', 'uat-cfim-budget.txt'), BYTES, { mode: 0o600 });
  const runtime = path.join(root, 'run');
  mkdirSync(path.join(runtime, 'app', 'private', 'documents'), { recursive: true, mode: 0o700 });
  return { root, secret, documents, runtime, copied: path.join(runtime, 'app', 'private', 'documents', 'uat', 'uat-cfim-budget.txt') };
}

test('copies the seeded document bytes into the run storage, owner-only', () => {
  const f = fixture();
  try {
    assert.equal(copySeededDocuments(f.secret, f.runtime), 1);
    assert.equal(readFileSync(f.copied, 'utf8'), BYTES);
    assert.equal(statSync(f.copied).mode & 0o777, 0o600);
    assert.equal(statSync(path.dirname(f.copied)).mode & 0o777, 0o700);
    assert.equal(readFileSync(path.join(f.documents, 'uat', 'uat-cfim-budget.txt'), 'utf8'), BYTES, 'the seed copy is left unchanged');
  } finally {
    rmSync(f.root, { recursive: true, force: true });
  }
});

test('refuses a group- or world-accessible seed directory', () => {
  const f = fixture();
  try {
    chmodSync(path.join(f.documents, 'uat'), 0o755);
    assert.throws(() => copySeededDocuments(f.secret, f.runtime), /private owner-only directory/);
    chmodSync(path.join(f.documents, 'uat'), 0o700);
    chmodSync(f.secret, 0o750);
    assert.throws(() => copySeededDocuments(f.secret, f.runtime), /private owner-only directory/);
  } finally {
    rmSync(f.root, { recursive: true, force: true });
  }
});

test('refuses symlinks in or above the seeded documents', () => {
  const f = fixture();
  try {
    writeFileSync(path.join(f.root, 'outside.txt'), 'not a fixture', { mode: 0o600 });
    symlinkSync(path.join(f.root, 'outside.txt'), path.join(f.documents, 'uat', 'link.txt'));
    assert.throws(() => copySeededDocuments(f.secret, f.runtime), /non-regular entry/);
    rmSync(path.join(f.documents, 'uat', 'link.txt'));
    const linked = path.join(f.root, 'linked-secret');
    symlinkSync(f.secret, linked);
    assert.throws(() => copySeededDocuments(linked, f.runtime), /private owner-only directory/);
  } finally {
    rmSync(f.root, { recursive: true, force: true });
  }
});

test('bootApp copies seeded documents only for browser-write fixture runs with UAT logins', () => {
  const source = readFileSync(new URL('./lib/app-server.mjs', import.meta.url), 'utf8');
  assert.match(source, /if \(unifiedFixtureWrites && uatPassword !== null && process\.env\.UIM_QA_SECRET_DIR\) \{\n\s+copySeededDocuments\(process\.env\.UIM_QA_SECRET_DIR, runtime\.root\);/);
  assert.equal(source.match(/copySeededDocuments\(/g).length, 2, 'one definition, one guarded call');
});
