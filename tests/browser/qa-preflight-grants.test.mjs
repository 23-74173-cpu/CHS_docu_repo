// Offline guard: the shared QA preflight must inspect its own grants before a
// destructive PHPUnit runner can reset the disposable schema.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const preflight = readFileSync(new URL('../../scripts/qa/preflight.sh', import.meta.url), 'utf8');
const grants = readFileSync(new URL('../../scripts/qa/preflight-grants.php', import.meta.url), 'utf8');
const composer = JSON.parse(readFileSync(new URL('../../composer.json', import.meta.url), 'utf8'));
const packageJson = JSON.parse(readFileSync(new URL('../../package.json', import.meta.url), 'utf8'));
const phpunitRunner = readFileSync(new URL('../../scripts/qa/test-phpunit.sh', import.meta.url), 'utf8');
const browserRunner = readFileSync(new URL('../../scripts/qa/test-browser.sh', import.meta.url), 'utf8');
const disposableRunner = readFileSync(new URL('../../scripts/test-disposable.sh', import.meta.url), 'utf8');
const mailSmoke = readFileSync(new URL('../../scripts/smoke/async-mail.sh', import.meta.url), 'utf8');
const mailSmokePhp = readFileSync(new URL('../../scripts/smoke/async-mail.php', import.meta.url), 'utf8');
const workflow = readFileSync(new URL('../../.github/workflows/tests.yml', import.meta.url), 'utf8');
const contactTests = readFileSync(new URL('../../tests/Feature/ContactTest.php', import.meta.url), 'utf8');

test('QA preflight verifies only USAGE plus ALL PRIVILEGES on its exact schema before success', () => {
  assert.match(preflight, /SHOW GRANTS FOR CURRENT_USER\(\)/);
  assert.match(preflight, /uimQaPreflightGrantsMatch\(\$grantRows/);
  assert.match(grants, /grant usage on \*\.\*/i);
  assert.match(grants, /grant all privileges on/);
  assert.match(grants, /return \$actual === \$expected/);
  assert.ok(preflight.indexOf('SHOW GRANTS FOR CURRENT_USER()') < preflight.indexOf('UIM QA preflight passed'));
});

test('Composer and CI database suites use the guarded PHPUnit runner', () => {
  const testCommand = Array.isArray(composer.scripts.test) ? composer.scripts.test.join(' ') : composer.scripts.test;
  assert.match(testCommand, /scripts\/qa\/test-phpunit\.sh/);
  assert.match(testCommand, /tests\/Unit/);
  assert.match(testCommand, /tests\/Feature/);
  assert.match(testCommand, /exclude-group=batch-d-prepared/);
  assert.doesNotMatch(testCommand, /artisan test|config:clear/);
  assert.match(workflow, /\n\s+composer test\n/);
  assert.doesNotMatch(workflow, /run: php artisan test/);
});

test('the default npm browser command is offline and live browser suites use the guarded wrapper', () => {
  assert.match(packageJson.scripts['test:browser'], /node --test(?: --test-concurrency=\d+)? tests\/browser\/\*\.test\.mjs/);
  assert.match(packageJson.scripts['test:browser'], /--test-concurrency=1/);
  assert.doesNotMatch(packageJson.scripts['test:browser:full'] || '', /node tests\/browser\//);
  assert.match(browserRunner, /scripts\/qa\/test-browser\.sh/);
  assert.match(browserRunner, /tests\/browser\/\*\.mjs/);
  assert.match(browserRunner, /\[\[ \$# -gt 0 \]\]/);
  assert.match(browserRunner, /select one .*browser.*suite|pass one .*browser.*script/i);
  assert.doesNotMatch(JSON.stringify(packageJson.scripts), /node tests\/browser\/[^" ]+\.mjs/);
  assert.match(workflow, /run: npm run test:browser$/m);
  assert.doesNotMatch(workflow, /npm run test:browser:smoke/);
});

test('legacy schema-creating runners refuse before any database command', () => {
  for (const [name, source] of [['test-disposable.sh', disposableRunner], ['async-mail.sh', mailSmoke]]) {
    assert.match(source, /Deprecated|deprecated/iu, `${name} should explain its retirement`);
    assert.doesNotMatch(source, /CREATE DATABASE|DROP DATABASE|migrate:fresh|queue:work/iu, `${name} must not retain a second DB runner`);
  }
  assert.match(mailSmokePhp, /deprecated/i);
  assert.doesNotMatch(mailSmokePhp, /bootstrap\/app\.php|DB::table|Mail::to/);
  assert.match(contactTests, /function test_contact_mail_is_processed_by_the_database_worker_with_array_transport/);
  assert.match(contactTests, /queue:work/);
  assert.match(contactTests, /ArrayTransport/);
  assert.match(phpunitRunner, /scripts\/qa\/preflight\.sh/);
  assert.match(phpunitRunner, /flock --exclusive --nonblock/);
});
