// Phase 8.10 F2-01 regressions: the Batch A execution path accepts only the exact approved
// 3316 audit target. Offline only: evaluates the guard code extracted from source. Never
// invokes the runner, a helper entry point, Docker or MySQL, and never applies the port patch.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const source = (path) => readFileSync(`${root}${path}`, 'utf8');
const phpArguments = ['-n', '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
    '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0', '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0',
    ...['bcmath', 'curl', 'iconv', 'intl', 'pdo_mysql'].flatMap((name) => ['-d', `extension=/usr/lib/php/modules/${name}.so`])];
const cleanEnvironment = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };
const php = (body) => JSON.parse(execFileSync('/usr/bin/php', [...phpArguments, '-r', `require 'vendor/autoload.php'; require 'scripts/qa/security-audit-console.php'; ${body}`], { cwd: root, encoding: 'utf8', env: cleanEnvironment }));
const encode = (value) => Buffer.from(JSON.stringify(value)).toString('base64');

const image = 'mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff';
const exact = {
    port: '3316', schema: 'test_uim_qa3316_audit', username: 'uim_qa3316_audit', current_user: 'uim_qa3316_audit@%',
    container: 'uim-mysql-qa-3316-20261111', server_uuid: 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c', version: '8.0.45',
    image, browser: 'test_uim_qa3316_browser', browser_write: 'test_uim_qa3316_browser_write',
};
const legacy = {
    port: '3311', schema: 'test_uim_personal_folder_fresh', username: 'uim_qa_phpunit', current_user: 'uim_qa_phpunit@%',
    container: 'uim-mysql-personal-folder-fresh', server_uuid: '00000000-0000-0000-0000-000000000000', version: '8.0.45',
    image: 'mysql:8.0.45', browser: 'test_uim_qa_browser', browser_write: 'test_uim_qa_browser_write',
};

// Each refusal changes exactly one aspect of an otherwise exact target.
const refusals = [
    ...['test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write'].map((schema) => ['reset/browser schema', { schema }]),
    ...['test_uim_qa3316_audit2', 'test_uim_qa3316_auditx', 'test_uim_qa3316_batchd_c01', 'test_uim_qa3316_batchd_c01r1',
        'test_uim_scratch', 'test_uim_b4a_fresh_20261105', 'test_uim_qa3316_audi', 'TEST_UIM_QA3316_AUDIT', 'test_uim_qa3316_audit '].map((schema) => ['unexpected disposable schema', { schema }]),
    ...['uim_qa3316_audit_ro', 'uim_qa_phpunit', 'uim_qa3316_batchd', 'root', 'uim_qa3316_auditx'].map((username) => ['wrong account', { username }]),
    ...['uim_qa3316_audit@172.19.0.1', 'uim_qa3316_audit@localhost', 'uim_qa3316_audit_ro@%', 'uim_qa3316_audit', 'root@%'].map((current_user) => ['wrong current user', { current_user }]),
    ['wrong container', { container: 'uim-mysql-qa-nov2026-v2' }],
    ['wrong server uuid', { server_uuid: 'ce0ac410-ddaf-11f1-b0a3-d6b545af897d' }],
    ['wrong version', { version: '8.0.44' }],
    ['bare image tag', { image: 'mysql:8.0.45' }],
    ['other digest', { image: `mysql:8.0.45@sha256:${'0'.repeat(64)}` }],
    ['inconsistent browser name', { browser: 'test_uim_qa_browser' }],
    ['inconsistent browser-write name', { browser_write: 'test_uim_qa3316_browser' }],
    ...Object.keys(exact).filter((key) => key !== 'port').map((key) => ['missing ' + key, { [key]: '' }]),
];
// 3316-family names on any other supported port are refused too.
const wrongPort = ['3306', '3311', '3312', '3313', '3314', '3315'].flatMap((port) => [
    ['3316 schema on ' + port, { ...legacy, port, schema: 'test_uim_qa3316_audit' }],
    ['3316 account on ' + port, { ...legacy, port, username: 'uim_qa3316_audit' }],
]);
const portSpellings = ['03316', '33160', '3316 ', ' 3316', '3316\n'].map((port) => ['port spelling ' + JSON.stringify(port), { port }]);

const helperResults = (targets) => php(`
    $out = [];
    foreach (json_decode(base64_decode('${encode(targets)}'), true) as $target) {
        try { SecurityAuditQa::assertInstanceTarget($target); $out[] = true; } catch (RuntimeException) { $out[] = false; }
    }
    echo json_encode($out);`);

test('F2-01 helper: the exact 3316 audit target is accepted and other ports keep their rules', () => {
    assert.deepEqual(helperResults([exact, legacy, { ...legacy, port: '3315', schema: 'test_uim_local_b4d_20261106' }]), [true, true, true]);
});

test('F2-01 helper: reset, browser and unexpected schemas, wrong accounts and missing identity refuse on 3316', () => {
    const targets = refusals.map(([, change]) => ({ ...exact, ...change }));
    assert.deepEqual(helperResults(targets), targets.map(() => false), refusals.map(([label]) => label).join(', '));
});

test('F2-01 helper: 3316-family names refuse on every other port, and non-canonical 3316 spellings never take the 3316 branch', () => {
    const portCases = [...wrongPort.map(([, target]) => target), ...portSpellings.map(([, change]) => ({ ...exact, ...change }))];
    assert.deepEqual(helperResults(portCases), portCases.map(() => false));
});

test('F2-01 helper: extra, missing or reordered target keys refuse', () => {
    const { image: _image, ...missing } = exact;
    const reordered = Object.fromEntries(Object.entries(exact).reverse());
    assert.deepEqual(helperResults([missing, { ...exact, extra: 'x' }, reordered]), [false, false, false]);
});

test('F2-01 helper: assertLockedContext applies the target check from the live environment before the lock and approvals', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const call = helper.indexOf('self::assertInstanceTarget([');
    assert.ok(call > 0);
    const body = helper.slice(helper.indexOf('public static function assertLockedContext'), helper.indexOf('public static function assertInstanceTarget'));
    // An unconditional statement directly after the attestation check, never guarded or wrapped.
    assert.match(body, /\n        self::require\(self::env\('UIM_QA_BASELINE_SYNTHETIC_ONLY'\) === '1' && self::env\('UIM_QA_NO_COMPETING_WRITERS'\) === '1'\);\n        self::assertInstanceTarget\(\[\n/);
    assert.equal(body.split('assertInstanceTarget(').length, 2, 'exactly one call inside assertLockedContext');
    for (const env of ['DB_PORT', 'DB_USERNAME', 'UIM_QA_EXPECTED_CURRENT_USER', 'UIM_QA_CONTAINER', 'UIM_QA_SERVER_UUID', 'UIM_QA_MYSQL_VERSION', 'UIM_QA_EXPECTED_IMAGE', 'UIM_QA_BROWSER_DB', 'UIM_QA_BROWSER_WRITE_DB']) {
        assert.ok(helper.slice(call, call + 700).includes(`self::env('${env}')`), env);
    }
    assert.ok(call < helper.indexOf("self::env('UIM_QA_APPROVAL_ID')"));
    assert.ok(call < helper.indexOf("self::env('UIM_QA_LOCK_FD')"));
});

// Launcher (isolated Python) mirror of the same rule, extracted verbatim.
const launcherBlock = () => {
    const runner = source('scripts/qa/test-security-audit.sh');
    const match = runner.match(/\n(    # F2-01:[\s\S]*?)\n\n    env = \{/);
    assert.ok(match, 'launcher must keep the F2-01 block before the child environment is built');
    assert.ok(runner.indexOf('# F2-01:') < runner.indexOf('fcntl.flock(fd'));
    assert.ok(runner.indexOf('# F2-01:') < runner.indexOf('os.execve('));
    return match[1].split('\n').map((line) => line.replace(/^    /, '')).join('\n');
};
const launcherResults = (targets) => JSON.parse(execFileSync('/usr/bin/python3', ['-I', '-c',
    `import json,sys\ndef require(c):\n    if not c: raise ValueError('guard')\nout=[]\nfor t in json.load(sys.stdin):\n    fields={'DB_PORT':t['port'],'UIM_QA_PHPUNIT_DB':t['schema'],'UIM_QA_PHPUNIT_USERNAME':t['username'],'UIM_QA_CONTAINER':t['container'],'UIM_QA_SERVER_UUID':t['server_uuid'],'UIM_QA_MYSQL_VERSION':t['version'],'UIM_QA_BROWSER_DB':t['browser'],'UIM_QA_BROWSER_WRITE_DB':t['browser_write']}\n    inherited={'UIM_QA_EXPECTED_CURRENT_USER':t['current_user'],'UIM_QA_EXPECTED_IMAGE':t['image']}\n    try:\n${launcherBlock().split('\n').map((l) => `        ${l}`).join('\n')}\n        out.append(True)\n    except ValueError:\n        out.append(False)\nprint(json.dumps(out))`],
{ encoding: 'utf8', env: cleanEnvironment, input: JSON.stringify(targets) }));

test('F2-01 launcher: same acceptance and refusals as the helper, before the lock and the helper launch', () => {
    const accepted = [exact, legacy];
    const refused = [...refusals.map(([, change]) => ({ ...exact, ...change })), ...wrongPort.map(([, target]) => target)];
    assert.deepEqual(launcherResults([...accepted, ...refused]), [...accepted.map(() => true), ...refused.map(() => false)]);
});

test('F2-01: the helper, launcher and Qa3316AuditProfile pin the same target and identity', () => {
    const profile = php(`require 'scripts/qa/qa3316-audit-profile.php'; echo json_encode([
        'schema' => Qa3316AuditProfile::SCHEMA, 'username' => Qa3316AuditProfile::RUNNER,
        'current_user' => Qa3316AuditProfile::runnerAccount(), 'container' => Qa3316AuditProfile::CONTAINER,
        'server_uuid' => Qa3316AuditProfile::SERVER_UUID, 'version' => Qa3316AuditProfile::MYSQL_VERSION,
        'image' => Qa3316AuditProfile::IMAGE, 'port' => Qa3316AuditProfile::PORT]);`);
    for (const [key, value] of Object.entries(profile)) {
        assert.equal(exact[key], value, key);
    }
    assert.deepEqual(helperResults([{ ...exact, ...profile }]), [true]);
    assert.deepEqual(launcherResults([{ ...exact, ...profile }]), [true]);
});

test('F2-01: with the unapplied A-2 port patch simulated in memory, the combined port and target gates admit only the exact target', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const condition = helper.match(/preg_match\(('.*?'), self::env\('DB_PORT'\)\) === 1/);
    assert.ok(condition);
    // The repository itself still refuses 3316 (asserted by security-audit-3316-guards); only this test widens it.
    assert.equal(php(`echo json_encode(preg_match(${condition[1]}, '3316') === 1);`), false);
    const widened = condition[1].replace('3315)', '3315|3316)');
    assert.notEqual(widened, condition[1]);
    const candidates = [exact, ...refusals.map(([, change]) => ({ ...exact, ...change }))];
    const result = php(`
        $out = [];
        foreach (json_decode(base64_decode('${encode(candidates)}'), true) as $target) {
            try {
                if (preg_match(${widened}, $target['port']) !== 1) { throw new RuntimeException('port'); }
                SecurityAuditQa::assertInstanceTarget($target);
                $out[] = true;
            } catch (RuntimeException) { $out[] = false; }
        }
        echo json_encode($out);`);
    assert.deepEqual(result, [true, ...refusals.map(() => false)]);
});
