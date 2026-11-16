// Phase 8.10 F-02 / F-06 regressions for the Batch A guards. Offline only: evaluates the
// exact guard predicates extracted from source. Never invokes the runner, a helper entry
// point, Docker or MySQL.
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
const pure = (body) => JSON.parse(execFileSync('/usr/bin/php', [...phpArguments, '-r', `require 'vendor/autoload.php'; require 'scripts/qa/security-audit-console.php'; ${body}`], { cwd: root, encoding: 'utf8', env: cleanEnvironment }));
const python = (program, input) => JSON.parse(execFileSync('/usr/bin/python3', ['-I', '-c', program], { encoding: 'utf8', env: cleanEnvironment, input: JSON.stringify(input) }));

const protectedNames = ['test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write',
    'test_uim_qa_browser', 'test_uim_qa_browser_write', 'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031'];
const allowedNames = ['test_uim_qa3316_audit', 'test_uim_qa3316_phpunitx', 'test_uim_qa3316_browse'];

const consoleDenyList = () => {
    const helper = source('scripts/qa/security-audit-console.php');
    const match = helper.match(/self::require\(! in_array\(\$schema, (\[[^\]]+\]), true\)\);/);
    assert.ok(match, 'helper must keep an explicit named-schema refusal');
    return match[1];
};

test('F-02: helper refuses the 3316 reset and browser schemas by exact name', () => {
    const list = consoleDenyList();
    const names = Buffer.from(JSON.stringify([...protectedNames, ...allowedNames])).toString('base64');
    const result = pure(`echo json_encode(array_map(fn ($s) => in_array($s, ${list}, true), json_decode(base64_decode('${names}'), true)));`);
    assert.deepEqual(result, [...protectedNames.map(() => true), ...allowedNames.map(() => false)]);
});

test('F-02: launcher refuses the 3316 reset and browser schemas before the lock and helper launch', () => {
    const runner = source('scripts/qa/test-security-audit.sh');
    const match = runner.match(/require\(fields\['UIM_QA_PHPUNIT_DB'\] not in \(([\s\S]*?)\)\)\n/);
    assert.ok(match, 'launcher must keep an explicit named-schema refusal');
    const result = python(`import json,sys\nnames=(${match[1]})\nprint(json.dumps([n in names for n in json.load(sys.stdin)]))`, [...protectedNames, ...allowedNames]);
    assert.deepEqual(result, [...protectedNames.map(() => true), ...allowedNames.map(() => false)]);
    // The refusal sits with the other schema-shape checks, before the lock and the helper exec.
    assert.ok(runner.indexOf("'test_uim_qa3316_phpunit'") < runner.indexOf('fcntl.flock(fd'));
    assert.ok(runner.indexOf("'test_uim_qa3316_phpunit'") < runner.indexOf('os.execve('));
});

test('F-02: the generic schema pattern still refuses protected and malformed names', () => {
    const helper = source('scripts/qa/security-audit-console.php');
    assert.match(helper, /preg_match\('\/\\Atest_uim_\[a-z0-9_\]\{1,48\}\\z\/D', \$schema\) === 1/);
    assert.match(helper, /\$schema === self::env\('UIM_QA_PHPUNIT_DB'\) && \$schema === self::env\('UIM_QA_EXPECTED_PHPUNIT_DB'\)/);
    assert.match(helper, /\$schema !== self::env\('UIM_QA_BROWSER_DB'\) && \$schema !== self::env\('UIM_QA_BROWSER_WRITE_DB'\)/);
});

const imagePredicate = () => {
    const runner = source('scripts/qa/test-security-audit.sh');
    const match = runner.match(/\n(    image_tag = [^\n]+\n    require\(inherited\['UIM_QA_EXPECTED_IMAGE'\] == image_tag\n[^\n]+\n)/);
    assert.ok(match, 'launcher image predicate must stay in its reviewed form');
    return match[1].split('\n').map((line) => line.replace(/^    /, '')).join('\n');
};
const imageAccepted = (version, image) => python(
    `import json,re,sys\ndef require(c):\n    if not c: raise ValueError('guard')\nout=[]\nfor version,image in json.load(sys.stdin):\n    fields={'UIM_QA_MYSQL_VERSION':version}; inherited={'UIM_QA_EXPECTED_IMAGE':image}\n    try:\n${imagePredicate().split('\n').map((l) => `        ${l}`).join('\n')}\n        out.append(True)\n    except ValueError:\n        out.append(False)\nprint(json.dumps(out))`,
    [[version, image]])[0];

const digest = '4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff';

test('F-06: launcher accepts the exact tag or that tag pinned to one full lowercase digest', () => {
    assert.equal(imageAccepted('8.0.45', 'mysql:8.0.45'), true);
    assert.equal(imageAccepted('8.0.45', `mysql:8.0.45@sha256:${digest}`), true);
});

test('F-06: launcher refuses other versions, malformed digests and unexpected references', () => {
    for (const image of [
        `mysql:8.0.44@sha256:${digest}`, `mysql:8.0.4@sha256:${digest}`, `mysql:8.0.450@sha256:${digest}`,
        `mysql:8.0.45@sha256:${digest.slice(1)}`, `mysql:8.0.45@sha256:${digest}0`, `mysql:8.0.45@sha256:${digest.toUpperCase()}`,
        `mysql:8.0.45@sha512:${digest}${digest}`, `mysql:8.0.45@${digest}`, `mysql@sha256:${digest}`, `mysql:8.0.45@sha256:`,
        `docker.io/library/mysql:8.0.45@sha256:${digest}`, `mysql:latest`, `mysql:8.0.45 `, ` mysql:8.0.45`,
        `mysql:8.0.45\n@sha256:${digest}`, `mysql:8.0.45@sha256:${digest}\n`, `mariadb:8.0.45@sha256:${digest}`, `mysql:8x0x45@sha256:${digest}`, '',
    ]) assert.equal(imageAccepted('8.0.45', image), false, JSON.stringify(image));
});

test('F-06: the helper still requires Config.Image to equal the whole approved reference', () => {
    const result = pure(`
        $pinned = 'mysql:8.0.45@sha256:${digest}';
        $expected = ['id' => 'fixture-id', 'image' => $pinned, 'volume' => 'fixture-volume', 'port' => '3311'];
        $actual = $expected + ['running' => true, 'memory' => 805306368, 'cpus' => 1000000000, 'pids' => 256, 'ports' => ['3306/tcp' => [['HostIp' => '127.0.0.1', 'HostPort' => '3311']], '33060/tcp' => null]];
        SecurityAuditQa::validateContainer($actual, $expected);
        $denied = 0;
        foreach (['mysql:8.0.45', 'mysql:8.0.45@sha256:${'0'.repeat(64)}', $pinned.' '] as $image) {
            try { SecurityAuditQa::validateContainer(array_replace($actual, ['image' => $image]), $expected); } catch (RuntimeException) { $denied++; }
        }
        echo json_encode(['denied' => $denied]);
    `);
    assert.equal(result.denied, 3);
});

test('after owner approval A-2 the helper admits 3316, but only in canonical form', () => {
    const condition = source('scripts/qa/security-audit-console.php').match(/preg_match\(('.*?'), self::env\('DB_PORT'\)\) === 1/);
    assert.ok(condition);
    const ports = ['3316', '03316', '33160', '3316\n', ' 3316', '3317'];
    const data = Buffer.from(JSON.stringify(ports)).toString('base64');
    assert.deepEqual(pure(`echo json_encode(array_map(fn ($p) => preg_match(${condition[1]}, $p) === 1, json_decode(base64_decode('${data}'), true)));`), [true, false, false, false, false, false]);
});
