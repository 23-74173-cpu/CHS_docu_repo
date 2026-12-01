import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('Option B is a separate interactive entry, not a strict-launcher fallback', () => {
    const shell = source('scripts/qa/local-qa.sh');
    assert.ok(shell.startsWith('#!/bin/bash -p\n'));
    assert.match(shell, /\/usr\/bin\/python3 -I -B/);
    assert.doesNotMatch(shell, /fresh-qa-launch|test-security-audit|provision.sh/);
    const python = source('scripts/qa/local-qa.py');
    assert.match(python, /\/dev\/tty/);
    assert.doesNotMatch(python, /shell=True|--force|--yes|input\(.*password|os\.environ\[/);
    assert.match(source('scripts/qa/fresh-qa-launcher.py'), /def require_external_authorization\(\):[\s\S]*?raise Refused\(\)/);
});

test('Option B uses reviewed source guards and synthetic scope before baseline writes', () => {
    const php = source('scripts/qa/local-qa-database.php');
    assert.match(php, /FreshQaBaseline::review/);
    assert.match(php, /FreshQaBaseline::assertSelection/);
    assert.match(php, /IsolatedQaContactProvider::scope/);
    assert.match(php, /FreshQaBaseline::assertSession/);
    assert.doesNotMatch(php, /FreshQaBaseline::initialize|FreshQaBaselineAuthorization|Artisan::|MigrateCommand|migrate:fresh|db:wipe|Dotenv|bootstrap\/app/);
    const baseline = php.slice(php.indexOf('public static function baseline('), php.indexOf('public static function ledger('));
    assert.ok(baseline.indexOf('self::assertEmpty($connection)') >= 0);
    assert.ok(baseline.indexOf('self::assertEmpty($connection)') < baseline.indexOf('$repository->createRepository()'));
    assert.ok(baseline.indexOf('FreshQaBaseline::assertSelection($paths)') < baseline.indexOf('$migrator->run('));
    const entry = php.slice(php.indexOf("if (PHP_SAPI === 'cli'"));
    assert.ok(entry.indexOf('posix_isatty(STDERR)') >= 0);
    assert.ok(entry.indexOf('posix_isatty(STDERR)') < entry.indexOf('stream_get_contents(STDIN'));
});

test('Batch D stays behind its locked fixed functional runner; the legacy arming lane remains unarmed', () => {
    const feature = source('tests/Feature/BatchDProtectedActionsTest.php');
    assert.match(feature, /\$functional = getenv\('UIM_QA_BATCHD_FUNCTIONAL'\)/);
    assert.match(feature, /\$this->assertFunctionalAcceptanceRunner\(\)/);
    assert.match(feature, /Qa3316BatchDArming::application\(\)/);
    assert.match(feature, /public function createApplication\(\): Application/);
    assert.doesNotMatch(feature, /LocalQa|LOCAL_QA|OPTION_B/);
    const harness = source('scripts/qa/local-qa-batch-d.php');
    assert.match(harness, /fresh-physical-schema-per-case/);
    assert.match(harness, /function application\(\): Application\s*\{\s*throw new RuntimeException/);
    assert.doesNotMatch(harness, /DB::|PDO\(|getenv|env\(|RefreshDatabase|DatabaseTransactions|truncate\(|DELETE FROM|DROP DATABASE/);
});

test('relay transport is a separate fixed observation, never native-publication or environment fallback', () => {
    const python = source('scripts/qa/local-qa.py');
    assert.match(python, /RELAY_UNIT = 'uim-option-b-3315\.service'/);
    assert.match(python, /'ports'\) == \{'3306\/tcp': None, '33060\/tcp': None\}/);
    assert.match(python, /'KillMode': 'control-group'/);
    assert.match(python, /'SendSIGKILL': 'yes'/);
    assert.match(python, /minimum_remaining_us=330_000_000/);
    assert.match(python, /def database\([\s\S]*?inspect_relay\(state\)[\s\S]*?run\(command[\s\S]*?inspect_relay\(state, minimum_remaining_us=0\)/);
    assert.match(python, /def inspect_resources\([\s\S]*?validate_resources\([\s\S]*?inspect_relay\(state\)/);
    assert.doesNotMatch(python, /systemd-run|socket\.socket|socket\.create_connection|import socket/);
});
