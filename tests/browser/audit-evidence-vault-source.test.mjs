// Phase 8.10 R3-01: offline contract for the durable Batch A evidence vault and its
// prepared, unapplied integration patch. Reads text only; never runs the runner, the
// helper, Docker, MySQL or the owner CLI.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const source = (path) => readFileSync(`${root}${path}`, 'utf8');
const patch = source('docs/patches/phase8-10-batch-a-evidence-vault.patch');
const vault = source('scripts/qa/qa-audit-evidence-vault.php');
const cli = source('scripts/qa/qa-audit-evidence.php');
const console = source('scripts/qa/security-audit-console.php');
const launcher = source('scripts/qa/test-security-audit.sh');

const addedLines = (file) => patch.split('\n').filter((line) => line.startsWith('+') && !line.startsWith('+++'));
const removedLines = (file) => patch.split('\n').filter((line) => line.startsWith('-') && !line.startsWith('---'));

test('R3-01: the integration patch is additive and touches only the two runner files', () => {
    const files = [...patch.matchAll(/^\+\+\+ b\/(.+)$/gm)].map((match) => match[1]);
    assert.deepEqual(files, ['scripts/qa/security-audit-console.php', 'scripts/qa/test-security-audit.sh']);
    assert.deepEqual(removedLines(), [], 'the prepared integration must not delete or rewrite existing lines');
});

test('R3-01: checkpoints are defined, ordered and wired after each artifact is written', () => {
    const added = addedLines().join('\n');
    for (const checkpoint of [
        "checkpoint('launch', $mode, self::runtime().'/launch.json')",
        "checkpoint('baseline', $mode, self::runtime().'/baseline.json')",
        "checkpoint('testing', $mode, self::runtime().'/testing.json')",
        "checkpoint('junit', $mode, $junit)",
        "checkpoint('result', $mode, self::runtime().'/result.json')",
    ]) {
        assert.ok(added.includes(checkpoint), `missing checkpoint: ${checkpoint}`);
    }
    const order = [
        "readState('launch')",
        "$vault->checkpoint('launch'",
        "writeState('baseline', $before);",
        "$vault->checkpoint('baseline'",
        "writeState('testing',",
        "$vault->checkpoint('testing'",
        "$vault->checkpoint('junit'",
        "writeState('result', $result);",
        "$vault->checkpoint('result'",
    ];
    const positions = order.map((needle) => patch.indexOf(needle));
    assert.ok(positions.every((position) => position > 0), `checkpoint ordering not found: ${positions}`);
    for (let index = 1; index < positions.length; index += 1) {
        assert.ok(positions[index] > positions[index - 1], 'checkpoints must follow the artifact writes');
    }
});

test('R3-01: the run initializes a fresh directory or opens the owner-recorded head only', () => {
    const added = addedLines().join('\n');
    assert.match(added, /QaAuditEvidenceVault::initialize\(\$directory, self::env\('UIM_QA_RUN_UUID'\), self::env\('UIM_QA_APPROVAL_ID'\)\)/);
    assert.match(added, /QaAuditEvidenceVault::open\(\$directory, \$head\)/);
    assert.match(added, /getenv\('UIM_QA_AUDIT_EVIDENCE_HEAD'\)/);
    assert.match(added, /private_directory\(evidence\)/);
    assert.match(added, /is_relative_to\(root\)/);
    assert.match(added, /'\/tmp', '\/var\/tmp', '\/dev\/shm', '\/run', '\/proc', '\/sys'/);
    assert.ok(added.includes("env['UIM_QA_AUDIT_EVIDENCE_HEAD'] = head"));
});

test('R3-01: the patch is not applied, so the safety-critical runner is unchanged today', () => {
    assert.ok(!console.includes('UIM_QA_AUDIT_EVIDENCE_DIR'), 'the runner must not reference evidence storage until the patch is reviewed');
    assert.ok(!console.includes('QaAuditEvidenceVault'), 'the runner must not load the vault before review');
    assert.ok(!launcher.includes('UIM_QA_AUDIT_EVIDENCE_DIR'));
    // Existing gates stay exactly as reviewed.
    assert.ok(console.includes("preg_match('/\\A(?:3306|3311|3312|3313|3314|3315|3316)\\z/D', self::env('DB_PORT')) === 1"));
});

test('R3-01: vault refuses volatile, checkout and non-private locations and never overwrites artifacts', () => {
    for (const needle of ['/tmp/', '/var/tmp/', '/dev/shm/', '/run/', '/proc/', '/sys/']) {
        assert.ok(vault.includes(`'${needle}'`), needle);
    }
    assert.ok(vault.includes('$root = dirname(__DIR__, 2);'));
    assert.ok(vault.includes("require($directory !== $root && ! str_starts_with($directory, $root.'/'));"));
    assert.ok(vault.includes("($stat['mode'] & 0777) === 0700"));
    assert.ok(vault.includes("require(! file_exists($target) && ! is_link($target));"));
    assert.ok(vault.includes("fopen($path, 'x')"));
    assert.ok(vault.includes('fsync($stream)') && vault.includes('fsync($handle)'));
    assert.ok(vault.includes("rename($path, $target)"));
});

test('R3-01: artifacts are hashed, ordered, shape-checked and never reconstructed', () => {
    assert.match(vault, /public const ARTIFACTS = \['launch', 'baseline', 'testing', 'junit', 'result'\];/);
    assert.ok(vault.includes('$index === count($document[\'checkpoints\'])'));
    assert.ok(vault.includes("hash('sha256', $bytes)"));
    assert.ok(vault.includes("hash_equals($entry['sha256'], hash('sha256', $bytes))"));
    assert.ok(vault.includes("'incomplete'") && vault.includes("'interrupted'") && vault.includes("'inconsistent'"));
    assert.ok(vault.includes("$verified['state'] === 'complete'"));
    assert.ok(vault.includes('str_starts_with($name, \'interrupted-\')'));
});

test('R3-01: secrets, credentials and handoff material are refused', () => {
    for (const pattern of ['BEGIN [A-Z ]*PRIVATE KEY', 'DB_PASSWORD', 'MYSQL_PWD', 'APP_KEY', 'UIM_QA_[A-Z0-9_]*(?:PASSWORD|SECRET|KEY)']) {
        assert.ok(vault.includes(pattern), pattern);
    }
    assert.ok(vault.includes("'launch' => ['approval_id', 'mode', 'phase', 'run_uuid']"));
    assert.ok(vault.includes("<!DOCTYPE") && vault.includes("<!ENTITY"));
    assert.match(cli, /UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET/);
});

test('R3-01: the helper is file-only and has no database, Docker or network path', () => {
    for (const file of [vault, cli]) {
        for (const needle of ['new PDO', 'mysqli', 'curl_', 'fsockopen', 'stream_socket_client', 'docker inspect']) {
            assert.ok(!file.includes(needle), `${needle} must not appear`);
        }
    }
    assert.ok(!vault.includes('$_SERVER'));
    assert.ok(cli.includes("require_once __DIR__.'/qa-audit-evidence-vault.php'"));
});

test('R3-01: the vault and its tests parse offline', () => {
    const php = ['-n', '-d', 'auto_prepend_file=', '-d', 'auto_append_file=', '-d', 'display_errors=1'];
    for (const file of ['scripts/qa/qa-audit-evidence-vault.php', 'scripts/qa/qa-audit-evidence.php', 'tests/Unit/QaAuditEvidenceVaultTest.php']) {
        assert.doesNotThrow(() => execFileSync('/usr/bin/php', [...php, '-l', `${root}${file}`], { cwd: root, encoding: 'utf8', env: { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' } }));
    }
});
