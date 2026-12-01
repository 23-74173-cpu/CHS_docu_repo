import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const source = readFileSync(new URL('./private-download-verification.mjs', import.meta.url), 'utf8');

test('download verification boots with private handoff storage and a stable document ID', () => {
  assert.match(source, /bootApp\(\{ uatPassword: password \}\)/);
  assert.match(source, /UIM_DOCUMENT_ID/);
  assert.match(source, /data-explorer-item\]\[data-document-id=/);
  assert.doesNotMatch(source, /\.first\(\)\s*;?\s*$/m);
  assert.doesNotMatch(source, /Remaining access request screenshot/);
});

test('download verification compares approved bytes without printing them', () => {
  assert.match(source, /UIM_DOCUMENT_HASH/);
  assert.match(source, /UIM_DOCUMENT_SIZE/);
  assert.match(source, /hashMatchesSeededVersion/);
  assert.match(source, /sizeMatchesSeededVersion/);
  assert.doesNotMatch(source, /console\.log\([^)]*body/);
  assert.doesNotMatch(source, /console\.log\([^)]*password/i);
});

test('download verification asserts authorized success and policy denial', () => {
  assert.match(source, /authorized\.status\(\) !== 200/);
  assert.match(source, /\[403, 404\]\.includes\(denied\.status\(\)\)/);
  assert.match(source, /runtimeMatchesSeed: true/);
  assert.match(source, /download-verification\.json/);
});
