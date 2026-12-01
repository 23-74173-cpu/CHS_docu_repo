import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const source = readFileSync(new URL('../../scripts/qa/recover-browser-write.sh', import.meta.url), 'utf8');

test('recovery is pinned to the exact browser-write target and port', () => {
  for (const value of ['uim-mysql-qa-3316-20261111', 'test_uim_qa3316_browser_write', 'uim_qa_browser_write', '127.0.0.1', '3316', 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c']) {
    assert.ok(source.includes(value), value);
  }
  assert.match(source, /UIM_QA_ALLOW_BROWSER_WRITE_RECOVERY/);
  assert.match(source, /UIM_QA_ROLE.*browser-write/);
  assert.match(source, /UIM_QA_INSTANCE_LOCK_FD/);
});

test('recovery preserves existing handoff, uses private backup/temp files, and atomically replaces it', () => {
  assert.match(source, /ln -- "\$HANDOFF" "\$backup"/);
  assert.match(source, /cp --preserve=mode,ownership "\$HANDOFF" "\$tmp"/);
  assert.match(source, /chmod 600 "\$tmp"/);
  assert.match(source, /mv -f -- "\$tmp" "\$HANDOFF"/);
  assert.match(source, /trap cleanup EXIT/);
});

test('recovery changes only the browser-write account and refuses unexpected grants', () => {
  assert.match(source, /ALTER USER 'uim_qa_browser_write'@'%'/);
  assert.match(source, /CREATE USER 'uim_qa_browser_write'@'%'/);
  assert.doesNotMatch(source, /DROP USER|REVOKE/);
  assert.match(source, /GRANT USAGE ON \*\.\* TO/);
  assert.match(source, /GRANT ALL PRIVILEGES ON `test_uim_qa3316_browser_write`\.\* TO/);
  assert.match(source, /grep -Fc 'GRANT '/);
});

test('failure paths refuse before unsafe work or restore the previous handoff', () => {
  for (const guard of ['private handoff is missing or symlinked', 'existing DB_HOST must be loopback', 'QA container identity mismatch', 'schema query failed', 'account query failed', 'grant query failed']) {
    assert.ok(source.includes(guard), guard);
  }
  assert.match(source, /mv -f -- "\$backup" "\$HANDOFF"/);
  assert.match(source, /account rotation failed; previous handoff restored/);
});

test('recovery does not migrate, reset, seed, start Playwright, or print secrets', () => {
  assert.doesNotMatch(source, /migrate(:|\.php)|migrate:fresh|db:seed|playwright|chromium/);
  assert.doesNotMatch(source, /echo .*password|printf .*password/);
  assert.match(source, /secrets omitted/);
});
