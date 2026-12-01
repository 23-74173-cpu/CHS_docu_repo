import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const preflight = readFileSync(new URL('../../scripts/qa/preflight.sh', import.meta.url), 'utf8');
const runner = readFileSync(new URL('../../scripts/qa/test-phpunit.sh', import.meta.url), 'utf8');
const protectedFixtures = readFileSync(new URL('../../tests/Concerns/ProtectedActionFixtures.php', import.meta.url), 'utf8');

test('current QA preflight verifies target identity and exact disposable-schema grants', () => {
  assert.match(preflight, /SHOW GRANTS FOR CURRENT_USER\(\)/);
  assert.match(preflight, /SELECT DATABASE\(\), CURRENT_USER\(\), VERSION\(\), @@server_uuid/);
  assert.match(preflight, /uimQaPreflightGrantsMatch\(\$grantRows/);
  assert.ok(preflight.indexOf('uimQaPreflightGrantsMatch($grantRows') < preflight.indexOf('UIM QA preflight passed'));
});

test('current PHPUnit runner locks, preflights, and resets only the disposable schema', () => {
  assert.match(runner, /UIM_QA_PHPUNIT_DB/);
  assert.match(runner, /flock --exclusive --nonblock/);
  assert.match(runner, /scripts\/qa\/preflight\.sh/);
  assert.match(runner, /migrate:fresh/);
  assert.match(runner, /DB_DATABASE.*\^test_uim_\[a-z0-9_\]/);
  assert.doesNotMatch(runner, /H0_CANDIDATE|run_candidate_php|UIM_QA_H0_RUN/);
});

test('protected-action fixture owns its synthetic origin and private lock-capable cache', () => {
  assert.match(protectedFixtures, /use DatabaseTruncation/);
  assert.match(protectedFixtures, /function setUpProtectedActionFixtures/);
  assert.match(protectedFixtures, /security-audit\.origin_uuid/);
  assert.match(protectedFixtures, /new FileStore/);
  assert.match(protectedFixtures, /beforeApplicationDestroyed/);
});
