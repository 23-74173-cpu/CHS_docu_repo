import assert from 'node:assert/strict';
import { existsSync, readFileSync, mkdtempSync, mkdirSync, writeFileSync, rmSync, symlinkSync, renameSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const root = fileURLToPath(new URL('../../', import.meta.url));
const source = (path) => readFileSync(`${root}${path}`, 'utf8');
// Includes definitions only. Never invokes the shell runner or PHP CLI entry point.
const phpArguments = ['-n', '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
    '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0', '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0',
    ...['bcmath', 'curl', 'iconv', 'intl', 'pdo_mysql'].flatMap((name) => ['-d', `extension=/usr/lib/php/modules/${name}.so`])];
const cleanEnvironment = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };
const pure = (body) => JSON.parse(execFileSync('/usr/bin/php', [...phpArguments, '-r', `require 'vendor/autoload.php'; require 'scripts/qa/security-audit-console.php'; ${body}`], { cwd: root, encoding: 'utf8', env: cleanEnvironment }));
const phpData = (value) => `json_decode(base64_decode('${Buffer.from(JSON.stringify(value)).toString('base64')}'), true, 64, JSON_THROW_ON_ERROR)`;
let approved;
const approvedChecks = () => structuredClone(approved ??= pure('echo json_encode(SecurityAuditQa::expectedChecks());'));
const capturedA6Checks = () => {
    const checks = {};
    for (const line of source('tests/browser/security-audit-a6-ledger-checks.txt').trimEnd().split('\n')) {
        const [name, clause, enforced] = line.split('\t');
        assert.equal(enforced, 'YES');
        assert.equal(checks[name], undefined);
        checks[name] = clause;
    }
    assert.equal(Object.keys(checks).length, 15);
    return checks;
};
const checksAccepted = (checks) => {
    const data = Buffer.from(JSON.stringify(checks)).toString('base64');
    return pure(`
        $checks = json_decode(base64_decode('${data}'), true, 64, JSON_THROW_ON_ERROR);
        try { SecurityAuditQa::assertChecks($checks); echo 'true'; }
        catch (RuntimeException) { echo 'false'; }
    `);
};

test('separate runner and helper exist', () => {
    assert.ok(existsSync(`${root}scripts/qa/test-security-audit.sh`));
    assert.ok(existsSync(`${root}scripts/qa/security-audit-console.php`));
});

test('new path contains no reset, wipe, seeding or global folder setup', () => {
    for (const path of ['scripts/qa/test-security-audit.sh', 'scripts/qa/security-audit-console.php', 'scripts/qa/security-audit-bootstrap.php', 'scripts/qa/security-audit-php.sh']) {
        assert.doesNotMatch(source(path), /migrate:fresh|db:wipe|db:seed|FolderProvisioner|shell_exec|passthru\(/);
    }
    const helper = source('scripts/qa/security-audit-console.php');
    assert.match(helper, /--no-configuration/);
    assert.match(helper, /tests\/Feature\/SecurityAuditTest\.php/);
    assert.match(helper, /tests\/Feature\/SecurityAuditPolicyTest\.php/);
    assert.match(helper, /--realpath/);
    assert.match(helper, /const MIGRATION = '2026_11_05_230000_create_security_audit_events_table'/);
    assert.match(helper, /self::MIGRATION\.'\.php'/);
});

test('launcher preserves the exact shared lock namespace and uses no-follow openat', () => {
    const runner = source('scripts/qa/test-security-audit.sh');
    assert.match(runner, /uim-qa-phpunit-locks-/);
    assert.match(runner, /sha256/);
    assert.match(runner, /O_NOFOLLOW/);
    assert.match(runner, /dir_fd=/);
    assert.match(runner, /LOCK_EX \| fcntl\.LOCK_NB/);
    assert.doesNotMatch(runner, /source |eval |docker exec|mysql-root-password/);
    assert.match(runner, /credentials\.env/);
});

test('exact allowed classes and forbidden traits are checked without booting Laravel', () => {
    const result = pure(`
        $allowed = SecurityAuditQa::TEST_CLASSES;
        $denied = 0;
        foreach ([['Tests\\\\Feature\\\\OtherTest', []], [$allowed[0], ['Illuminate\\\\Foundation\\\\Testing\\\\RefreshDatabase']], [$allowed[1], ['Illuminate\\\\Foundation\\\\Testing\\\\DatabaseTransactions']]] as [$class, $traits]) {
            try { SecurityAuditQa::validateTestClass($class, $traits); } catch (RuntimeException) { $denied++; }
        }
        foreach ($allowed as $class) { SecurityAuditQa::validateTestClass($class, []); }
        echo json_encode(['allowed' => count($allowed), 'denied' => $denied]);
    `);
    assert.deepEqual(result, { allowed: 2, denied: 3 });
});

test('schema-only grants are distinguished from runtime append-only grants', () => {
    const result = pure(`
        $scope = chr(96).str_replace('_', chr(92).'_', 'test_uim_fixture').chr(96);
        $caps = SecurityAuditQa::grantCapabilities(['GRANT USAGE ON *.* TO fixture', 'GRANT ALL PRIVILEGES ON '.$scope.'.* TO fixture'], 'test_uim_fixture');
        $denied = 0;
        foreach ([['GRANT ALL PRIVILEGES ON *.* TO x'], ['GRANT SELECT ON other.* TO x'], ['GRANT SELECT ON test_uim_fixture.* TO x WITH GRANT OPTION'], ['GRANT role_x TO x']] as $grants) {
            try { SecurityAuditQa::grantCapabilities($grants, 'test_uim_fixture'); } catch (RuntimeException) { $denied++; }
        }
        echo json_encode(['caps' => $caps, 'denied' => $denied]);
    `);
    assert.equal(result.denied, 4);
    assert.deepEqual(result.caps, { select: true, insert: true, update: true, delete: true, alter: true, drop: true, create: true });
});

test('query boundary refuses old-user writes and any ledger update/delete/DDL', () => {
    const result = pure(`
        $denied = 0;
        foreach ([['delete from users where id = ?', [1]], ['update security_audit_events set id = ?', [1]], ['delete from security_audit_events', []], ['truncate users', []], ['insert into folders (name) values (?)', ['fixture']]] as [$sql, $bindings]) {
            try { SecurityAuditQa::assertTestQuery($sql, $bindings, ['23'], 'fixture-run'); } catch (RuntimeException) { $denied++; }
        }
        SecurityAuditQa::assertTestQuery('update users set name = ?, updated_at = ? where id = ?', ['fixture', '2026-11-05', 23], ['23'], 'fixture-run');
        SecurityAuditQa::assertTestQuery('select * from users where id = ?', [23], [], 'fixture-run');
        echo json_encode(['denied' => $denied]);
    `);
    assert.equal(result.denied, 5);
});

test('query boundary accepts only users-qualified allowed update fields', () => {
    const result = pure(`
        $cases = [
            ['update users set name = ?, updated_at = ? where id = ?', ['fixture', '2026-11-05', 23], true],
            ['update users set users.updated_at = ?, name = ? where id = ?', ['2026-11-05', 'fixture', 23], true],
            ['update users set users.admin_role = ?, users.updated_at = ? where users.id = ?', [null, '2026-11-05', 23], true],
            ['update users set security_audit_events.updated_at = ?, name = ? where id = ?', ['2026-11-05', 'fixture', 23], false],
            ['update users set other.updated_at = ?, name = ? where id = ?', ['2026-11-05', 'fixture', 23], false],
            ['update users set users.password = ?, users.updated_at = ? where id = ?', ['fixture', '2026-11-05', 23], false],
            ['update users set users.id = ?, users.updated_at = ? where id = ?', [23, '2026-11-05', 23], false],
            ['update other set users.updated_at = ?, name = ? where id = ?', ['2026-11-05', 'fixture', 23], false],
            ['update security_audit_events set users.updated_at = ?, name = ? where id = ?', ['2026-11-05', 'fixture', 23], false],
            ['update users set users.updated_at = ?, name = ? where users.id = ? limit 1', ['2026-11-05', 'fixture', 23], false],
        ];
        $correct = 0;
        $incorrect = 0;
        foreach ($cases as [$sql, $bindings, $expected]) {
            $accepted = true;
            try {
                SecurityAuditQa::assertTestQuery($sql, $bindings, ['23'], 'fixture-run');
            } catch (RuntimeException) {
                $accepted = false;
            }
            if ($accepted === $expected) {
                $correct++;
            } else {
                $incorrect++;
            }
        }
        echo json_encode(['correct' => $correct, 'incorrect' => $incorrect]);
    `);
    assert.deepEqual(result, { correct: 10, incorrect: 0 });
});

test('approved migration check expressions are parsed without executing migration PHP', () => {
    const result = pure(`echo json_encode(['checks' => count(SecurityAuditQa::expectedChecks())]);`);
    assert.equal(result.checks, 15);
});

test('CHECK comparator preserves literal suffixes and meaningful grouping (original regressions)', () => {
    const result = pure(`
        $method = new ReflectionMethod(SecurityAuditQa::class, 'normalizeCheck');
        $pairs = [
            ["phase IN ('database_commit')", "phase IN ('database_other')"],
            ['(actor_key = 1 OR resource_key = 1) AND event_ordinal = 1', 'actor_key = 1 OR (resource_key = 1 AND event_ordinal = 1)'],
        ];
        echo json_encode(array_map(fn ($pair) => $method->invoke(null, $pair[0]) === $method->invoke(null, $pair[1]), $pairs));
    `);
    assert.deepEqual(result, [false, false]);
});

test('CHECK comparator accepts all 15 approved clauses in any map order', () => {
    const checks = approvedChecks();
    assert.equal(Object.keys(checks).length, 15);
    assert.equal(checksAccepted(checks), true);
    assert.equal(checksAccepted(Object.fromEntries(Object.entries(checks).reverse())), true);
});

test('CHECK comparator accepts only harmless token formatting without changing literals/grouping', () => {
    const checks = approvedChecks();
    for (const [name, expression] of Object.entries(checks)) {
        checks[name] = expression.split(/('[^']*')/).map((part, index) => index % 2 ? part : part
            .replaceAll('`', '')
            .replace(/\b(IN|AND|OR|IS|NULL|NOT|CHAR_LENGTH|JSON_TYPE|COALESCE|JSON_STORAGE_SIZE)\b/g, (word) => word.toLowerCase())
            .replace(/\s+/g, ' \n\t ')).join('');
    }
    assert.equal(checksAccepted(checks), true);
});

const rejectedCheckExpressions = [
    ['different string', 'sae_outcome_ck', "(outcome IN ('other', 'denied', 'failure'))"],
    ['literal suffix (original phase collision)', 'sae_phase_ck', "(phase IN ('database_other', 'admission', 'external_effect', 'observation', 'audit_access'))"],
    ['literal case', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = 'object')"],
    ['literal whitespace', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = 'OBJ ECT')"],
    ['numeric literal', 'sae_ordinal_ck', '(event_ordinal > 1)'],
    ['numeric bound', 'sae_json_size_ck', null, (value) => value.replace('16384', '16385')],
    ['comparison operator', 'sae_ordinal_ck', '(event_ordinal >= 0)'],
    ['different inequality', 'sae_denied_state_ck', null, (value) => value.replace('<>', '=')],
    ['unsupported operator spelling', 'sae_denied_state_ck', null, (value) => value.replace('<>', '!=')],
    ['AND/OR grouping (original synthetic collision)', 'sae_actor_key_ck', '(a = 1 OR b = 1) AND c = 1'],
    ['AND/OR regrouping (original synthetic collision)', 'sae_actor_key_ck', 'a = 1 OR (b = 1 AND c = 1)'],
    ['changed nested grouping', 'sae_protected_success_ck', "(NOT (outcome = 'success') AND phase = 'database_commit' OR (actor_kind = 'user' AND verification = 'passed' AND verification_method = 'local_password' AND resource_key IS NOT NULL))"],
    ['changed OR/AND precedence', 'sae_denied_state_ck', "((outcome <> 'denied' OR before_state IS NULL) AND after_state IS NULL)"],
    ['unknown function', 'sae_ordinal_ck', '(ABS(event_ordinal) > 0)'],
    ['subquery', 'sae_ordinal_ck', '(event_ordinal > (SELECT 0))'],
    ['literal case with charset introducer', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = _utf8mb4'object')"],
    ['unsupported charset introducer', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = _utf8mb3\\'OBJECT\\')"],
    ['unsupported binary introducer', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = _binary\\'OBJECT\\')"],
    ['malformed doubled introducer escape', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = _utf8mb4\\\\'OBJECT\\\\')"],
    ['bare escaped literal', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = \\'OBJECT\\')"],
    ['mixed escaped introducer literal', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = _utf8mb4\\'OBJECT')"],
    ['unbalanced introducer escape', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = _utf8mb4\\'OBJECT)"],
    ['introducer without literal', 'sae_context_object_ck', '(context IS NULL OR JSON_TYPE(context) = _utf8mb4)'],
    ['introducer followed by identifier', 'sae_context_object_ck', '(context IS NULL OR JSON_TYPE(context) = _utf8mb4 OBJECT)'],
    ['collation', 'sae_context_object_ck', "(context IS NULL OR JSON_TYPE(context) = 'OBJECT' COLLATE ascii_bin)"],
    ['comment', 'sae_ordinal_ck', '(event_ordinal /* ignore */ > 0)'],
    ['statement terminator', 'sae_ordinal_ck', '(event_ordinal > 0);'],
    ['unclosed literal', 'sae_outcome_ck', "(outcome IN ('success))"],
    ['unclosed parenthesis', 'sae_ordinal_ck', '(event_ordinal > 0'],
    ['unexpected closing parenthesis', 'sae_ordinal_ck', 'event_ordinal > 0)('],
    ['incomplete comparison', 'sae_ordinal_ck', '(event_ordinal >)'],
    ['empty expression', 'sae_ordinal_ck', ''],
    ['whitespace only', 'sae_ordinal_ck', ' \n\t '],
    ['split keyword', 'sae_context_object_ck', "(context I S NULL OR JSON_TYPE(context) = 'OBJECT')"],
    ['split number', 'sae_json_size_ck', null, (value) => value.replace('16384', '16 384')],
];
for (const [label, name, expression, mutate] of rejectedCheckExpressions) {
    test(`CHECK comparator rejects ${label}`, () => {
        const checks = approvedChecks();
        checks[name] = mutate ? mutate(checks[name]) : expression;
        assert.equal(checksAccepted(checks), false);
    });
}

test('CHECK comparator accepts redundant parentheses and only approved charset introducers', () => {
    const checks = approvedChecks();
    checks.sae_ordinal_ck = '((event_ordinal > 0))';
    assert.equal(checksAccepted(checks), true);
    for (const literal of ["_latin1\\'OBJECT\\'", "_utf8mb4\\'OBJECT\\'", "_latin1'OBJECT'", "_utf8mb4'OBJECT'"]) {
        checks.sae_context_object_ck = `(context IS NULL OR JSON_TYPE(context) = ${literal})`;
        assert.equal(checksAccepted(checks), true);
    }
});

test('captured A-6 fixture is the verbatim utf8mb4 evidence and matches the normalized fixture', () => {
    const raw = source('tests/browser/security-audit-a6-ledger-checks.txt');
    assert.equal(createHash('sha256').update(raw).digest('hex'), '3fffc35aa4bbf694779af7c144d7d46754171bd70dfa24283ac4389a8986cd6f');
    assert.deepEqual(JSON.parse(source('tests/browser/security-audit-live-checks.json')), capturedA6Checks());
});

test('CHECK comparator accepts all 15 actual captured A-6 clauses and their latin1 representation', () => {
    const captured = capturedA6Checks();
    assert.equal(checksAccepted(captured), true);
    const latin1 = Object.fromEntries(Object.entries(captured).map(([name, clause]) => [name, clause.replaceAll('_utf8mb4', '_latin1')]));
    assert.equal(checksAccepted(latin1), true);
    const tampered = structuredClone(captured);
    tampered.sae_outcome_ck = tampered.sae_outcome_ck.replace('success', 'other');
    assert.equal(checksAccepted(tampered), false);
});

test('CHECK comparator rejects missing, additional, renamed and non-string clauses', () => {
    const missing = approvedChecks();
    delete missing.sae_ordinal_ck;
    assert.equal(checksAccepted(missing), false);
    assert.equal(checksAccepted({ ...approvedChecks(), unexpected_ck: '(event_ordinal > 0)' }), false);
    assert.equal(checksAccepted({ ...missing, renamed_ck: '(event_ordinal > 0)' }), false);
    assert.equal(checksAccepted({ ...approvedChecks(), sae_ordinal_ck: null }), false);
});

test('post-run JUnit summary counts testcase nodes and rejects inconsistent totals', () => {
    const summary = (xml) => pure(`
        $path = tempnam(sys_get_temp_dir(), 'junit');
        file_put_contents($path, base64_decode('${Buffer.from(xml).toString('base64')}'));
        chmod($path, 0600);
        try { echo json_encode(['ok' => true] + SecurityAuditQa::summarizeJunit($path)); }
        catch (RuntimeException) { echo json_encode(['ok' => false]); }
        finally { unlink($path); }
    `);
    const caseNode = (name, className, extra = '', assertions = 1) => `<testcase name="${name}" class="${className}" assertions="${assertions}">${extra}</testcase>`;
    const nested = `<?xml version="1.0"?><testsuites><testsuite name="CLI Arguments" tests="3" assertions="3" failures="0" errors="0" skipped="0"><testsuite name="A" tests="1" assertions="1" failures="0" errors="0" skipped="0">${caseNode('test_a', 'Tests\\Feature\\A')}</testsuite><testsuite name="B" tests="2" assertions="2" failures="0" errors="0" skipped="0">${caseNode('test_b', 'Tests\\Feature\\B')}${caseNode('test_c', 'Tests\\Feature\\B')}</testsuite></testsuite></testsuites>`;
    assert.deepEqual(summary(nested), { ok: true, tests: 3, assertions: 3, failures: 0, errors: 0, skipped: 0, classes: ['Tests\\Feature\\A', 'Tests\\Feature\\B'] });
    const mixed = `<?xml version="1.0"?><testsuites tests="4" assertions="4" failures="1" errors="1" skipped="1">${caseNode('test_a', 'Tests\\Feature\\A')}${caseNode('test_b', 'Tests\\Feature\\A', '<failure/>')}${caseNode('test_c', 'Tests\\Feature\\B', '<error/>')}${caseNode('test_d', 'Tests\\Feature\\B', '<skipped/>')}</testsuites>`;
    assert.deepEqual(summary(mixed), { ok: true, tests: 4, assertions: 4, failures: 1, errors: 1, skipped: 1, classes: ['Tests\\Feature\\A', 'Tests\\Feature\\B'] });
    const split = `<?xml version="1.0"?><testsuites><testsuite name="A" tests="1">${caseNode('test_a', 'Tests\\Feature\\A')}</testsuite><testsuite name="B" tests="1">${caseNode('test_b', 'Tests\\Feature\\B')}</testsuite></testsuites>`;
    assert.deepEqual(summary(split), { ok: true, tests: 2, assertions: 2, failures: 0, errors: 0, skipped: 0, classes: ['Tests\\Feature\\A', 'Tests\\Feature\\B'] });
    assert.deepEqual(summary(`<?xml version="1.0"?><testsuites><testsuite name="A" tests="99">${caseNode('test_a', 'Tests\\Feature\\A')}</testsuite></testsuites>`), { ok: false });
    assert.deepEqual(summary(`<?xml version="1.0"?><testsuites>${caseNode('test_a', '')}</testsuites>`), { ok: false });
    assert.deepEqual(summary('not xml'), { ok: false });
});

test('live schema gate uses the same strict CHECK comparator after ENFORCED validation', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const schema = helper.slice(helper.indexOf('private static function ledgerSchema('), helper.indexOf('public static function run('));
    assert.match(schema, /\$row\['ENFORCED'\] === 'YES'/);
    assert.match(schema, /self::assertChecks\(\$checks\)/);
    assert.ok(schema.indexOf("$row['ENFORCED'] === 'YES'") < schema.indexOf('self::assertChecks($checks)'));
});

test('container identity, resources and loopback binding are exact', () => {
    const result = pure(`
        $expected = ['id' => 'fixture-id', 'image' => 'mysql:8.0.45', 'volume' => 'fixture-volume', 'port' => '3311'];
        $actual = $expected + ['running' => true, 'memory' => 805306368, 'cpus' => 1000000000, 'pids' => 256, 'ports' => ['3306/tcp' => [['HostIp' => '127.0.0.1', 'HostPort' => '3311']], '33060/tcp' => null]];
        SecurityAuditQa::validateContainer($actual, $expected);
        $denied = 0;
        foreach (['id' => 'other-id', 'image' => 'mysql:latest', 'running' => false, 'memory' => 0, 'ports' => ['3306/tcp' => [['HostIp' => '0.0.0.0', 'HostPort' => '3311']]]] as $key => $value) {
            try { SecurityAuditQa::validateContainer(array_replace($actual, [$key => $value]), $expected); } catch (RuntimeException) { $denied++; }
        }
        echo json_encode(['denied' => $denied]);
    `);
    assert.equal(result.denied, 5);
});

test('generated runtime caches are normalized before included-file verification', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const application = helper.slice(helper.indexOf('public static function application(): Application'), helper.indexOf('public static function grantCapabilities'));
    const boot = application.indexOf('$app->make(Kernel::class)->bootstrap()');
    const normalize = application.indexOf('self::normalizeGeneratedData(self::runtime())', boot);
    const verify = application.indexOf('SecurityAuditRuntime::verifyIncluded()', boot);
    assert.ok(boot >= 0 && normalize > boot && normalize < verify);
    assert.match(helper, /public static function normalizeGeneratedData\(string \$runtime\): void[\s\S]*chmod\(\$path, 0600\)[\s\S]*assertGeneratedData\(\$path\)/);
});

test('handoff and baseline guards precede sole migration and fixed test dispatch', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const run = helper.slice(helper.indexOf('public static function run('));
    assert.ok(run.indexOf('self::assertLockedContext()') < run.indexOf("'preflight'"));
    assert.ok(run.indexOf('self::baseline($before, $mode)') < run.indexOf("'command' => 'migrate'"));
    assert.ok(run.indexOf('self::ledgerSchema($pdo)') < run.indexOf("'/scripts/qa/security-audit-php.sh', 'tests'"));
    assert.match(helper, /function runTests\(\): void[\s\S]*self::assertLockedContext\(\)[\s\S]*require self::root\(\)\.'\/vendor\/bin\/phpunit'/);
    assert.match(helper, /useEnvironmentPath\(self::runtime\(\)\)/);
    assert.match(helper, /\$fd => \$lockStream/);
    assert.match(helper, /\$withoutLedger\['counts'\]\['migrations'\]--/);
    const runner = source('scripts/qa/test-security-audit.sh');
    assert.match(runner, /len\(raw\) == before\.st_size/);
    assert.match(runner, /hashlib\.sha256\(raw\)\.hexdigest\(\) == inherited/);
    assert.ok(runner.indexOf("handoff_fd = os.open") < runner.indexOf('fcntl.flock(fd'));
});

test('non-reset branch leaves default fixture setup and original safety checks in place', () => {
    const base = source('tests/TestCase.php');
    assert.match(base, /SecurityAuditQa::assertTestContext/);
    assert.match(base, /\$this->traitsUsedByTest = class_uses_recursive/);
    assert.match(base, /if \(! \$this->securityAuditNonReset\)[\s\S]*FolderProvisioner::ensureAll/);
    for (const guard of ['PROTECTED_DATABASES', 'NON_PHPUNIT_DATABASES', 'SHOW GRANTS FOR CURRENT_USER()', 'configurationIsCached()', 'UIM_TEST_DISPOSABLE_DB']) assert.ok(base.includes(guard));
    assert.match(source('database/migrations/2026_11_05_230000_create_security_audit_events_table.php'), /function down\(\): void\s*\{\s*throw new LogicException/);
});

test('startup rejects interpreter/loader environment controls without reading values', () => {
    const names = ['PHPRC', 'PHP_INI_SCAN_DIR', 'PHP_VALUE', 'PHP_ADMIN_VALUE', 'PHP_OPTIONS',
        'PYTHONPATH', 'PYTHONHOME', 'PYTHONSTARTUP', 'PYTHONUSERBASE', 'PYTHONINSPECT',
        'BASH_ENV', 'ENV', 'LD_PRELOAD', 'LD_LIBRARY_PATH', 'DYLD_INSERT_LIBRARIES',
        'GCONV_PATH', 'LOCPATH', 'GLIBC_TUNABLES'];
    const result = pure(`
        $denied = 0;
        foreach (${phpData(names)} as $key) {
            try { SecurityAuditRuntime::assertEnvironment([$key => 'synthetic-startup-control']); }
            catch (RuntimeException) { $denied++; }
        }
        SecurityAuditRuntime::assertEnvironment(['PATH' => '/usr/bin:/bin', 'UIM_QA_ROLE' => 'phpunit']);
        SecurityAuditRuntime::assertStartup();
        echo json_encode(['denied' => $denied]);
    `);
    assert.equal(result.denied, names.length);
});

test('PHP -n ignores injected ini/scan prepend/append/extension configuration (no runner)', () => {
    const directory = mkdtempSync('/tmp/opencode/qa-startup-regression-');
    try {
        const injection = join(directory, 'injection.php');
        writeFileSync(injection, '<?php echo "UNSAFE-STARTUP";');
        const ini = join(directory, 'php.ini');
        writeFileSync(ini, `auto_prepend_file=${injection}\nauto_append_file=${injection}\nextension=unknown_injected_module\n`);
        const probe = join(directory, 'probe.php');
        writeFileSync(probe, '<?php echo json_encode([php_ini_loaded_file(), php_ini_scanned_files(), ini_get("auto_prepend_file"), ini_get("auto_append_file"), extension_loaded("pdo_mysql")]);');
        const result = execFileSync('/usr/bin/php', [...phpArguments, probe], { encoding: 'utf8', env: { ...cleanEnvironment, PHPRC: ini, PHP_INI_SCAN_DIR: directory } });
        assert.deepEqual(JSON.parse(result), [false, false, '', '', true]);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('supported startup is privileged Bash, absolute isolated Python and fixed PHP options', () => {
    const runner = source('scripts/qa/test-security-audit.sh');
    const launcher = source('scripts/qa/security-audit-php.sh');
    const bootstrap = source('scripts/qa/security-audit-bootstrap.php');
    assert.ok(runner.startsWith('#!/bin/bash -p\n'));
    assert.match(runner, /\[\[ "\$-" == \*p\* \]\]/);
    assert.match(runner, /\/usr\/bin\/python3 -I -/);
    assert.doesNotMatch(runner, /\$\(dirname|^python3 /m);
    for (const option of phpArguments.filter((arg) => !['-d'].includes(arg))) assert.ok(launcher.includes(option));
    assert.match(launcher, /builtin compgen -e/);
    assert.match(launcher, /\*\) exit 2/);
    assert.ok(bootstrap.indexOf('SecurityAuditRuntime::assertStartup();') < bootstrap.indexOf("require dirname(__DIR__, 2).'/vendor/autoload.php'"));
    assert.ok(bootstrap.indexOf('SecurityAuditRuntime::approveSources();') < bootstrap.indexOf("require dirname(__DIR__, 2).'/vendor/autoload.php'"));
    const preflight = source('scripts/qa/preflight.sh');
    assert.ok(preflight.indexOf('cached Laravel configuration exists') < preflight.indexOf('security-audit-php.sh'));
    assert.match(preflight, /UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET/);
});

test('startup refuses an extra dynamically loaded extension', () => {
    const result = execFileSync('/usr/bin/php', [...phpArguments, '-d', 'extension=/usr/lib/php/modules/ffi.so', '-r', `
        require 'scripts/qa/security-audit-bootstrap.php';
        try { SecurityAuditRuntime::assertStartup(); echo 'false'; }
        catch (RuntimeException) { echo 'true'; }
    `], { cwd: root, encoding: 'utf8', env: cleanEnvironment });
    assert.equal(JSON.parse(result), true);
});

test('privileged Bash and isolated Python ignore startup injection (generic probes, no runner)', () => {
    const directory = mkdtempSync('/tmp/opencode/qa-interpreter-regression-');
    try {
        const bashStartup = join(directory, 'bash-startup');
        writeFileSync(bashStartup, 'echo UNSAFE-BASH-STARTUP\n');
        writeFileSync(join(directory, 'sitecustomize.py'), 'print("UNSAFE-PYTHON-STARTUP")\n');
        const bash = execFileSync('/bin/bash', ['-p', '-c', 'builtin printf SAFE'], { encoding: 'utf8', env: { ...cleanEnvironment, BASH_ENV: bashStartup } });
        assert.equal(bash, 'SAFE');
        const python = execFileSync('/usr/bin/python3', ['-I', '-c', 'import json,sys; print(json.dumps(sys.flags.isolated))'], { encoding: 'utf8', env: { ...cleanEnvironment, PYTHONPATH: directory } });
        assert.equal(JSON.parse(python), 1);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

const grantCases = [
    ['escaped quoted literal', 'GRANT ALL PRIVILEGES ON `test\\_uim\\_fixture`.* TO fixture', false, true],
    ['escaped account syntax', "GRANT SELECT, INSERT ON `test\\_uim\\_fixture`.* TO 'fixture'@'%'", false, true],
    ['backtick account syntax', 'GRANT SELECT ON `test\\_uim\\_fixture`.* TO `fixture`@`%`', false, true],
    ['partial-revokes literal', 'GRANT SELECT ON `test_uim_fixture`.* TO fixture', true, true],
    ['unquoted literal with partial-revokes', 'GRANT SELECT ON test_uim_fixture.* TO fixture', true, true],
    ['wildcard underscores', 'GRANT ALL PRIVILEGES ON `test_uim_fixture`.* TO fixture', false, false],
    ['unquoted wildcard', 'GRANT SELECT ON test_uim_fixture.* TO fixture', false, false],
    ['partial escape', 'GRANT SELECT ON `test\\_uim_fixture`.* TO fixture', false, false],
    ['percent wildcard', 'GRANT SELECT ON `test\\_uim\\_%`.* TO fixture', false, false],
    ['escaped percent (not this schema)', 'GRANT SELECT ON `test\\_uim\\_fixture\\%`.* TO fixture', false, false],
    ['wrong literal', 'GRANT SELECT ON `other\\_schema`.* TO fixture', false, false],
    ['ambiguous escape under partial-revokes', 'GRANT SELECT ON `test\\_uim\\_fixture`.* TO fixture', true, false],
    ['global privilege', 'GRANT SELECT ON *.* TO fixture', false, false],
    ['grant option', 'GRANT SELECT ON `test\\_uim\\_fixture`.* TO fixture WITH GRANT OPTION', false, false],
    ['doubled backtick', 'GRANT SELECT ON `test``uim_fixture`.* TO fixture', false, false],
    ['unknown privilege', 'GRANT FILE ON `test\\_uim\\_fixture`.* TO fixture', false, false],
    ['empty privilege', 'GRANT  ON `test\\_uim\\_fixture`.* TO fixture', false, false],
    ['malformed subject', 'GRANT SELECT ON `test\\_uim\\_fixture`.* TO fixture junk', false, false],
    ['terminator', 'GRANT SELECT ON `test\\_uim\\_fixture`.* TO fixture;', false, false],
];
for (const [label, grant, mode, accepted] of grantCases) {
    test(`grant pattern semantics: ${label}`, () => {
        const result = pure(`
            try { SecurityAuditQa::grantCapabilities([${phpData(grant)}], 'test_uim_fixture', ${mode ? 'true' : 'false'}); echo 'true'; }
            catch (RuntimeException) { echo 'false'; }
        `);
        assert.equal(result, accepted);
    });
}

test('live grant interpretation requires the actual partial_revokes mode', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    assert.match(helper, /SELECT @@GLOBAL\.partial_revokes/);
    assert.match(helper, /\$partialRevokes === '1'/);
    assert.doesNotMatch(helper, /str_replace\(\['\\\\_', '`'\]/);
});

test('grant mode and duplicate privilege representations fail closed', () => {
    const result = pure(`
        $denied = 0;
        $scope = chr(96).str_replace('_', chr(92).'_', 'test_uim_fixture').chr(96);
        foreach ([null, 0, 1, '0', '1', 'unknown'] as $mode) {
            try { SecurityAuditQa::grantCapabilities(['GRANT SELECT ON '.$scope.'.* TO fixture'], 'test_uim_fixture', $mode); }
            catch (RuntimeException) { $denied++; }
        }
        foreach (['SELECT, SELECT', 'ALL PRIVILEGES, SELECT'] as $permissions) {
            try { SecurityAuditQa::grantCapabilities(['GRANT '.$permissions.' ON '.$scope.'.* TO fixture'], 'test_uim_fixture'); }
            catch (RuntimeException) { $denied++; }
        }
        echo json_encode(['denied' => $denied]);
    `);
    assert.equal(result.denied, 8);
});

test('fingerprint covers boot/config/vendor, detects changed/missing/added dependencies', () => {
    const directory = mkdtempSync('/tmp/opencode/qa-source-regression-');
    try {
        const contract = pure('echo json_encode([SecurityAuditRuntime::ROOTS, SecurityAuditRuntime::REQUIRED]);');
        for (const name of contract[0]) mkdirSync(join(directory, name), { recursive: true });
        for (const name of contract[1]) {
            mkdirSync(dirname(join(directory, name)), { recursive: true });
            writeFileSync(join(directory, name), '<?php // inert synthetic source\n');
        }
        const fingerprint = () => pure(`echo json_encode(SecurityAuditRuntime::fingerprint(${phpData(directory)}));`);
        const original = fingerprint();
        assert.equal(fingerprint(), original);
        writeFileSync(join(directory, 'config/cache.php'), '<?php // changed synthetic boot source\n');
        assert.notEqual(fingerprint(), original);
        writeFileSync(join(directory, 'config/cache.php'), '<?php // inert synthetic source\n');
        assert.equal(fingerprint(), original);
        writeFileSync(join(directory, 'vendor/unexpected.php'), '<?php // unexpected dependency\n');
        assert.notEqual(fingerprint(), original);
        rmSync(join(directory, 'vendor/unexpected.php'));
        rmSync(join(directory, 'routes/console.php'));
        assert.equal(pure(`try { SecurityAuditRuntime::fingerprint(${phpData(directory)}); echo 'false'; } catch (RuntimeException) { echo 'true'; }`), true);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('included dependency monitor rejects external/unhashed/modified source', () => {
    const directory = mkdtempSync('/tmp/opencode/qa-included-regression-');
    try {
        const file = join(directory, 'approved.php');
        const extra = join(directory, 'unexpected.php');
        writeFileSync(file, '<?php // synthetic source\n');
        writeFileSync(extra, '<?php // outside manifest\n');
        const result = pure(`
            $root = ${phpData(directory)}; $file = $root.'/approved.php';
            $manifest = ['approved.php' => hash_file('sha256', $file)];
            SecurityAuditRuntime::assertIncluded($root, $manifest, [$file]);
            $denied = 0;
            foreach ([[$root.'/unexpected.php'], [__FILE__]] as $included) {
                try { SecurityAuditRuntime::assertIncluded($root, $manifest, $included); } catch (RuntimeException) { $denied++; }
            }
            file_put_contents($file, '<?php // changed synthetic source');
            try { SecurityAuditRuntime::assertIncluded($root, $manifest, [$file]); } catch (RuntimeException) { $denied++; }
            echo json_encode(['denied' => $denied]);
        `);
        assert.equal(result.denied, 3);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('complete current executable-source inventory is content-hashed without app boot', () => {
    const result = pure(`
        $root = SecurityAuditQa::root();
        $manifest = SecurityAuditRuntime::sourceManifest($root);
        SecurityAuditRuntime::assertIncluded($root, $manifest, get_included_files());
        echo json_encode(['count' => count($manifest), 'boot' => isset($manifest['routes/console.php'], $manifest['config/cache.php'], $manifest['config/logging.php'], $manifest['vendor/composer/autoload_files.php'])]);
    `);
    assert.ok(result.count > 100);
    assert.equal(result.boot, true);
});

test('generated runtime manifests allow only literal array data, never executable PHP', () => {
    const directory = mkdtempSync('/tmp/opencode/qa-generated-regression-');
    try {
        const file = join(directory, 'manifest.php');
        writeFileSync(file, "<?php return array ('providers' => array ('SyntheticProvider'), 'deferred' => false);", { mode: 0o600 });
        assert.equal(pure(`SecurityAuditRuntime::assertGeneratedData(${phpData(file)}); echo 'true';`), true);
        writeFileSync(file, "<?php return array ('providers' => system('synthetic-not-executed'));", { mode: 0o600 });
        assert.equal(pure(`try { SecurityAuditRuntime::assertGeneratedData(${phpData(file)}); echo 'false'; } catch (RuntimeException) { echo 'true'; }`), true);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

// Independently name the real entry: do not derive this closure only from REQUIRED.
const phpunitEntry = 'vendor/phpunit/phpunit/phpunit';
const executableFixture = (run) => {
    const directory = mkdtempSync('/tmp/opencode/qa-executable-regression-');
    try {
        const [roots, required] = pure('echo json_encode([SecurityAuditRuntime::ROOTS, SecurityAuditRuntime::REQUIRED]);');
        for (const name of roots) mkdirSync(join(directory, name), { recursive: true });
        for (const name of new Set([...required, phpunitEntry])) {
            mkdirSync(dirname(join(directory, name)), { recursive: true });
            writeFileSync(join(directory, name), '<?php // inert executable fixture\n');
        }
        run(directory);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
};
const fixtureFingerprint = (directory) => pure(`echo json_encode(SecurityAuditRuntime::fingerprint(${phpData(directory)}));`);
const fingerprintRefused = (directory) => pure(`
    try { SecurityAuditRuntime::fingerprint(${phpData(directory)}); echo 'false'; }
    catch (RuntimeException) { echo 'true'; }
`);

test('PHPUnit executable bytes affect the source fingerprint (F1 regression)', () => executableFixture((directory) => {
    const before = fixtureFingerprint(directory);
    writeFileSync(join(directory, phpunitEntry), '<?php // changed inert entry\n');
    assert.notEqual(fixtureFingerprint(directory), before);
}));

test('missing real PHPUnit executable refuses the entire source snapshot', () => executableFixture((directory) => {
    rmSync(join(directory, phpunitEntry));
    assert.equal(fingerprintRefused(directory), true);
}));

test('redirected PHPUnit executable path is not a replacement for the required entry', () => executableFixture((directory) => {
    renameSync(join(directory, phpunitEntry), join(directory, 'vendor/phpunit/phpunit/redirected'));
    assert.equal(fingerprintRefused(directory), true);
}));

test('symlink replacement of PHPUnit executable is refused even for identical bytes', () => executableFixture((directory) => {
    const target = join(directory, 'vendor/alternate-entry');
    writeFileSync(target, readFileSync(join(directory, phpunitEntry)));
    rmSync(join(directory, phpunitEntry));
    symlinkSync(target, join(directory, phpunitEntry));
    assert.equal(fingerprintRefused(directory), true);
}));

test('symlink redirection of a PHPUnit parent directory is refused', () => executableFixture((directory) => {
    const parent = join(directory, 'vendor/phpunit/phpunit');
    const target = join(directory, 'vendor/redirected-package');
    renameSync(parent, target);
    symlinkSync(target, parent);
    assert.equal(fingerprintRefused(directory), true);
}));

test('other extensionless and unfamiliar-extension dependencies are content-hashed', () => executableFixture((directory) => {
    for (const name of ['artisan', 'vendor/synthetic/tool', 'vendor/synthetic/code.unfamiliar']) {
        const file = join(directory, name);
        mkdirSync(dirname(file), { recursive: true });
        writeFileSync(file, 'inert original bytes');
        const before = fixtureFingerprint(directory);
        writeFileSync(file, 'inert modified bytes');
        assert.notEqual(fixtureFingerprint(directory), before, name);
    }
}));

test('approved snapshot rejects unexpected extensionless executable before a simulated effect', () => executableFixture((directory) => {
    const result = pure(`
        $root = ${phpData(directory)};
        $approved = SecurityAuditRuntime::sourceManifest($root);
        SecurityAuditRuntime::assertSourceSnapshot($root, $approved);
        file_put_contents($root.'/vendor/unexpected-tool', 'inert bytes');
        $effect = false; $refused = false;
        try { SecurityAuditRuntime::assertSourceSnapshot($root, $approved); $effect = true; }
        catch (RuntimeException) { $refused = true; }
        echo json_encode(['effect' => $effect, 'refused' => $refused]);
    `);
    assert.deepEqual(result, { effect: false, refused: true });
}));

test('modified executable is refused before a synthetic include can run', () => executableFixture((directory) => {
    const result = pure(`
        $root = ${phpData(directory)};
        $approved = SecurityAuditRuntime::sourceManifest($root);
        file_put_contents($root.'/${phpunitEntry}', '<?php $GLOBALS["unverified_entry_ran"] = true;');
        $refused = false;
        try { SecurityAuditRuntime::assertSourceSnapshot($root, $approved); require $root.'/${phpunitEntry}'; }
        catch (RuntimeException) { $refused = true; }
        echo json_encode(['refused' => $refused, 'ran' => $GLOBALS['unverified_entry_ran'] ?? false]);
    `);
    assert.deepEqual(result, { refused: true, ran: false });
}));

test('source fingerprint ordering is independent of file creation and map insertion order', () => executableFixture((directory) => {
    const names = ['vendor/z-tool', 'vendor/a-tool', 'vendor/m-tool'];
    for (const name of names) writeFileSync(join(directory, name), `inert ${name}`);
    const first = fixtureFingerprint(directory);
    for (const name of names) rmSync(join(directory, name));
    for (const name of [...names].reverse()) writeFileSync(join(directory, name), `inert ${name}`);
    assert.equal(fixtureFingerprint(directory), first);
    assert.equal(pure(`$m = SecurityAuditRuntime::sourceManifest(${phpData(directory)}); echo json_encode(SecurityAuditRuntime::manifestFingerprint($m) === SecurityAuditRuntime::manifestFingerprint(array_reverse($m, true)));`), true);
}));

test('real Composer proxy and extensionless PHPUnit entry belong to the approved include closure', () => {
    const result = pure(`
        $root = SecurityAuditQa::root(); $manifest = SecurityAuditRuntime::sourceManifest($root);
        SecurityAuditRuntime::assertIncluded($root, $manifest, [$root.'/vendor/bin/phpunit', $root.'/${phpunitEntry}']);
        echo json_encode(['entry_required' => in_array('${phpunitEntry}', SecurityAuditRuntime::REQUIRED, true), 'artisan' => isset($manifest['artisan'])]);
    `);
    assert.deepEqual(result, { entry_required: true, artisan: true });
    assert.match(source('vendor/bin/phpunit'), /return include __DIR__ \. '\/\.\.'\.\'\/phpunit\/phpunit\/phpunit\'/);
});

test('integrity-only gate precedes handoff without moving lock after live target checks', () => {
    const runner = source('scripts/qa/test-security-audit.sh');
    const bootstrap = source('scripts/qa/security-audit-bootstrap.php');
    const gate = runner.indexOf("'integrity']");
    assert.ok(gate > runner.indexOf("inherited[key]) is not None"));
    assert.ok(gate < runner.indexOf("selector = inherited['UIM_QA_SECRET_DIR']"));
    assert.ok(runner.indexOf('fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)') < runner.indexOf('os.execve'));
    assert.ok(bootstrap.indexOf('SecurityAuditRuntime::approveSources();') < bootstrap.indexOf("$arguments === ['integrity']"));
    assert.ok(bootstrap.indexOf("$arguments === ['integrity']") < bootstrap.indexOf("require dirname(__DIR__, 2).'/vendor/autoload.php'"));
});

test('full integrity revalidation precedes migration and fixed PHPUnit include', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const run = helper.slice(helper.indexOf('public static function run(array $args)'));
    const gate = run.indexOf('SecurityAuditRuntime::verifySources();');
    assert.ok(gate > run.indexOf('self::baseline($before, $mode)'));
    assert.ok(gate < run.indexOf("'command' => 'migrate'"));
    const tests = helper.slice(helper.indexOf('public static function runTests()'), helper.indexOf('private static function command('));
    assert.ok(tests.indexOf('SecurityAuditRuntime::verifySources();') >= 0);
    assert.ok(tests.indexOf('SecurityAuditRuntime::verifySources();') < tests.indexOf("require self::root().'/vendor/bin/phpunit'"));
});

test('other required extensionless entrypoints cannot silently disappear', () => {
    for (const name of ['artisan', 'vendor/bin/phpunit']) executableFixture((directory) => {
        rmSync(join(directory, name));
        assert.equal(fingerprintRefused(directory), true, name);
    });
});

test('unchanged snapshot is accepted regardless of approval-map insertion order', () => executableFixture((directory) => {
    assert.equal(pure(`
        $root = ${phpData(directory)};
        $manifest = SecurityAuditRuntime::sourceManifest($root);
        SecurityAuditRuntime::assertSourceSnapshot($root, array_reverse($manifest, true));
        echo 'true';
    `), true);
}));

test('unsupported special files are rejected rather than silently omitted or read', () => executableFixture((directory) => {
    assert.equal(pure(`
        $root = ${phpData(directory)};
        if (! posix_mkfifo($root.'/vendor/not-a-source-file', 0600)) { throw new RuntimeException('Fixture failed.'); }
        try { SecurityAuditRuntime::sourceManifest($root); echo 'false'; }
        catch (RuntimeException) { echo 'true'; }
    `), true);
}));

test('private-input names fail closed without hashing their contents', () => executableFixture((directory) => {
    // Empty synthetic sentinel only; no real credentials or environment file is used.
    writeFileSync(join(directory, 'vendor/.env'), '');
    assert.equal(fingerprintRefused(directory), true);
}));

test('changed ordinary PHP source still fails complete snapshot revalidation', () => executableFixture((directory) => {
    assert.equal(pure(`
        $root = ${phpData(directory)};
        $manifest = SecurityAuditRuntime::sourceManifest($root);
        file_put_contents($root.'/config/cache.php', '<?php // inert drift');
        try { SecurityAuditRuntime::assertSourceSnapshot($root, $manifest); echo 'false'; }
        catch (RuntimeException) { echo 'true'; }
    `), true);
}));

// Exercise the actual finite helper predicate and TestCase constant without booting either path.
const approvedQaPorts = ['3306', '3311', '3312', '3313', '3314', '3315', '3316'];
const helperPortResults = (ports) => {
    const condition = source('scripts/qa/security-audit-console.php').match(/preg_match\(('.*?'), self::env\('DB_PORT'\)\) === 1/);
    assert.ok(condition, 'helper must retain an explicit DB_PORT predicate');
    return pure(`echo json_encode(array_map(fn ($port) => preg_match(${condition[1]}, $port) === 1, ${phpData(ports)}));`);
};

test('3315 helper allowlist accepts exactly the existing ports plus the new QA port', () => {
    assert.deepEqual(helperPortResults(approvedQaPorts), approvedQaPorts.map(() => true));
});

// 3316 is admitted to the Batch A helper only for the dedicated audit schema; the
// reset and browser schemas on it stay refused by name (security-audit-3316-guards).

test('TestCase allowlist is exactly the helper set plus the fresh disposable port, without changing defaults', () => {
    const ports = pure(`require_once 'tests/TestCase.php'; echo json_encode((new ReflectionClass(Tests\\TestCase::class))->getConstant('APPROVED_TEST_PORTS'));`);
    assert.deepEqual(ports, approvedQaPorts);
    assert.match(source('phpunit.xml'), /<env name="DB_PORT" value="3306"\/>/);
    assert.match(source('phpunit.xml'), /<env name="DB_DATABASE" value="chs_uim_test"\/>/);
});

test('3315 amendment does not accept unapproved ports or noncanonical spellings', () => {
    const denied = ['0', '3307', '3310', '3317', '65535', '65536', '03315', '33150', '3315\n', ' 3315', '3315 ', '+3315', '3315.0', '03316', '33160', '3316\n', ' 3316', '3316 ', ''];
    assert.deepEqual(helperPortResults(denied), denied.map(() => false));
});

const freshContainerFixture = () => {
    const expected = { id: 'synthetic-new-id', image: 'mysql:8.0.45', volume: 'synthetic-new-volume', port: '3315' };
    return { expected, actual: { id: expected.id, image: expected.image, volume: expected.volume,
        running: true, memory: 805306368, cpus: 1000000000, pids: 256,
        ports: { '3306/tcp': [{ HostIp: '127.0.0.1', HostPort: '3315' }], '33060/tcp': null } } };
};
const containerAccepted = (actual, expected) => pure(`
    try { SecurityAuditQa::validateContainer(${phpData(actual)}, ${phpData(expected)}); echo 'true'; }
    catch (RuntimeException) { echo 'false'; }
`);

test('3315 requires exact loopback publication and expected port', () => {
    const { actual, expected } = freshContainerFixture();
    assert.equal(containerAccepted(actual, expected), true);
    for (const host of ['0.0.0.0', '::', '::1', 'localhost', '192.0.2.10']) {
        const changed = structuredClone(actual);
        changed.ports['3306/tcp'][0].HostIp = host;
        assert.equal(containerAccepted(changed, expected), false, host);
    }
    assert.equal(containerAccepted(actual, { ...expected, port: '3313' }), false);
    const duplicate = structuredClone(actual);
    duplicate.ports['3306/tcp'].push({ HostIp: '0.0.0.0', HostPort: '3315' });
    assert.equal(containerAccepted(duplicate, expected), false);
});

test('3315 rejects missing or mismatched container identity and required isolation', () => {
    const { actual, expected } = freshContainerFixture();
    for (const key of ['id', 'image', 'volume']) {
        const missing = { ...actual }; delete missing[key];
        assert.equal(containerAccepted(missing, expected), false, `missing ${key}`);
        assert.equal(containerAccepted({ ...actual, [key]: 'different' }, expected), false, `different ${key}`);
        const missingExpected = { ...expected }; delete missingExpected[key];
        assert.equal(containerAccepted(actual, missingExpected), false, `missing expected ${key}`);
    }
    assert.equal(containerAccepted({ ...actual, running: false }, expected), false);
    assert.equal(containerAccepted({ ...actual, memory: 0 }, expected), false);
});

test('3315 does not bypass independent endpoint, schema, account, UUID or handoff gates', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const context = helper.slice(helper.indexOf('public static function assertLockedContext()'), helper.indexOf('public static function validateTestClass('));
    for (const guard of [
        "self::env('DB_HOST') === '127.0.0.1'",
        "self::env('DB_PORT') === self::env('UIM_QA_EXPECTED_PORT')",
        "self::env('DB_PORT') === self::env('UIM_QA_PORT')",
        "$schema === self::env('UIM_QA_EXPECTED_PHPUNIT_DB')",
        "$schema === self::env('UIM_TEST_DISPOSABLE_DB')",
        "self::env('DB_USERNAME') === self::env('UIM_QA_EXPECTED_PHPUNIT_USERNAME')",
        "self::env('UIM_QA_SERVER_UUID') === self::env('UIM_QA_EXPECTED_SERVER_UUID')",
        "self::env('UIM_QA_APPROVED_SOURCE_SHA256')",
    ]) assert.ok(context.includes(guard), guard);
    const runner = source('scripts/qa/test-security-audit.sh');
    assert.ok(runner.indexOf("selector = inherited['UIM_QA_SECRET_DIR']") < runner.indexOf('fcntl.flock(fd'));
    assert.match(runner, /hashlib\.sha256\(raw\)\.hexdigest\(\) == inherited\['UIM_QA_APPROVED_HANDOFF_SHA256'\]/);
    assert.match(runner, /\('DB_PORT', 'UIM_QA_EXPECTED_PORT'\)/);
    assert.match(runner, /require\(fields\[field\] == inherited\[expected\]\)/);
    assert.doesNotMatch(runner, /if .*3315|3315.*(?:return|continue|pass)/);
    assert.match(helper, /SELECT DATABASE\(\), CURRENT_USER\(\), VERSION\(\), @@server_uuid, CURRENT_ROLE\(\)/);
});

test('fresh baseline session and empty-schema guards precede repository creation and migration execution', () => {
    const baseline = source('scripts/qa/fresh-qa-baseline.php');
    const initialize = baseline.slice(baseline.indexOf('public static function initialize('), baseline.indexOf('private static function migrationMap('));
    for (const guard of ['self::assertSession($connection)', 'self::assertEmptySchema($connection)']) {
        assert.ok(initialize.indexOf(guard) >= 0, guard);
        assert.ok(initialize.indexOf(guard) < initialize.indexOf('$repository->createRepository()'), guard);
        assert.ok(initialize.indexOf(guard) < initialize.indexOf('$migrator->run('), guard);
    }
    assert.match(initialize, /\$connection = \$resolver->connection\('mysql'\)/);
    assert.match(initialize, /self::assertSelection\(\$paths\)/);
    assert.match(baseline, /function assertEmptySchema[\s\S]*information_schema\./);
});

test('fresh launcher remains fail-closed before any evidence collection or initialization', () => {
    const launcher = source('scripts/qa/fresh-qa-launcher.py');
    assert.match(launcher, /def require_external_authorization\(\):[\s\S]*?raise Refused\(\)/);
    const main = launcher.slice(launcher.indexOf('def main('));
    assert.ok(main.indexOf('require_external_authorization()') < main.indexOf('source_check(environment)'));
    assert.doesNotMatch(main, /validate_observations|initialize|exclusive_lock|docker|connect\(/);
    assert.doesNotMatch(source('scripts/qa/fresh-qa-source-check.php'), /::initialize|PDO\(|->connection\(/);
});

test('fresh PHP, Python and proposed server command share the Laravel MySQL 8 mode contract', () => {
    const expected = ['ONLY_FULL_GROUP_BY', 'STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE', 'NO_ZERO_DATE', 'ERROR_FOR_DIVISION_BY_ZERO', 'NO_ENGINE_SUBSTITUTION'].sort();
    const php = source('scripts/qa/fresh-qa-baseline.php');
    const python = source('scripts/qa/fresh-qa-launcher.py');
    assert.deepEqual(php.match(/private const SESSION_MODES = '([^']+)'/)[1].split(',').sort(), expected);
    assert.deepEqual([...python.match(/SESSION_MODES = \{([^}]+)\}/)[1].matchAll(/'([^']+)'/g)].map(match => match[1]).sort(), expected);
    const proposal = source('docs/phase8-b4-fresh-qa-readiness-evidence.md');
    assert.deepEqual(proposal.match(/--sql-mode=([^\s]+)/)[1].split(',').sort(), expected);
    assert.match(php, /'strict' => true/);
    assert.match(php, /! array_key_exists\('modes'/);
});
