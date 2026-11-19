import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const script = readFileSync('scripts/qa/prepare-batch-d-custody.sh', 'utf8');

test('custody preparation is an offline owner host action with a dry-run default', () => {
  assert.match(script, /^#!\/bin\/bash -p/m);
  assert.match(script, /APPLY=0/);
  assert.match(script, /--apply/);
  assert.match(script, /--dry-run/);
  assert.match(script, /--apply requires root/);
  assert.doesNotMatch(script, /\bsudo\b|\bmysql\b|\bdocker\b|DB_PASSWORD|APP_KEY|curl|wget/);
});

test('custody preparation creates a separate non-root owner, never the runner', () => {
  assert.match(script, /RUNNER_UID=.*uid_of/);
  assert.match(script, /groupadd --system/);
  assert.match(script, /useradd --system --gid .* --home-dir .* --no-create-home --shell \/usr\/sbin\/nologin/);
  assert.match(script, /owner .* must be non-root and different/);
  assert.match(script, /owner account was not created safely/);
});

test('custody paths are outside the checkout and tmpfs, with documented modes', () => {
  assert.match(script, /BASE_DIR=.*\/var\/lib\/uim-qa/);
  assert.match(script, /HEAD_DIR=.*batch-d-heads/);
  assert.match(script, /DIGEST_DIR=.*batch-d-accepted-digests/);
  assert.match(script, /WITNESS_DIR=.*batch-d-witness-evidence/);
  assert.match(script, /PRIVATE_DIR=.*\/private/);
  assert.match(script, /JOURNAL=.*heads\.jsonl/);
  assert.match(script, /volatile path refused/);
  assert.match(script, /install -d -o root -g root -m 0755/);
  assert.match(script, /install -d -o .* -g .* -m 0755/);
  assert.match(script, /install -d -o .* -g .* -m 0700/);
  assert.match(script, /install -o .* -g .* -m 0644 \/dev\/null/);
  assert.match(script, /witness evidence directory must be owner-only 0700/);
  assert.match(script, /private handoff directory must be owner-only 0700/);
  assert.match(script, /UIM_QA_BATCHD_WITNESS_EVIDENCE_DIR/);
  assert.match(script, /UIM_QA_BATCHD_PRIVATE_DIR/);
});

test('custody preparation never writes a head and proves runner read-only access', () => {
  assert.doesNotMatch(script, /renderLine|heads\.jsonl.*>>|>>.*heads\.jsonl|truncate|rm -f/);
  assert.match(script, /runuser -u .* -- test -r/);
  assert.match(script, /runuser -u .* -- test ! -w/);
  assert.match(script, /runuser -u .* -- test ! -r "\$WITNESS_DIR"/);
  assert.match(script, /journal is intentionally empty/);
});
