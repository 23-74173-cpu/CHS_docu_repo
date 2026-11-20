// Phase 8.10 R3-03: offline contract for the prepared Batch D runner. Reads text and runs
// only missing-approval refusals; never a case, database, Docker, lock or PHPUnit.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const source = (path) => readFileSync(`${root}${path}`, 'utf8');
const wrapper = source('scripts/qa/test-batch-d.sh');
const runner = source('scripts/qa/qa3316-batch-d-run.php');
const arming = source('scripts/qa/qa3316-batch-d-arming.php');
const baseline = source('scripts/qa/qa3316-batch-d-baseline.php');
const clean = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };

const refusal = (command, args) => {
    try {
        execFileSync(command, args, { cwd: root, encoding: 'utf8', env: clean, stdio: 'pipe' });
    } catch (error) {
        return { status: error.status, output: `${error.stdout ?? ''}${error.stderr ?? ''}` };
    }
    return { status: 0, output: '' };
};

test('R3-03: the reviewed wrapper still refuses missing arguments or approval before locks', () => {
    const armed = wrapper.indexOf("echo \\Qa3316BatchDArming::ARMED");
    const firstArgumentCheck = wrapper.indexOf('[[ $# == 1');
    const firstEnvironmentRead = wrapper.indexOf("env('UIM_QA_BATCHD_APPROVAL_ID')");
    assert.ok(armed > 0 && firstArgumentCheck > armed, 'the arming probe must run before argument checks');
    assert.ok(firstEnvironmentRead > firstArgumentCheck, 'no environment value is read before refusal');
    assert.ok(wrapper.includes('the harness is unarmed (ARMED = false)'));

    const result = refusal('/bin/bash', ['-p', 'scripts/qa/test-batch-d.sh']);
    assert.equal(result.status, 2);
    assert.match(result.output, /exactly one case/);
    const missingApproval = refusal('/bin/bash', ['-p', 'scripts/qa/test-batch-d.sh', '1']);
    assert.equal(missingApproval.status, 1);
    assert.match(missingApproval.output, /ValueError: UIM_QA_BATCHD_APPROVAL_ID/);
    assert.ok(wrapper.indexOf("approval = env('UIM_QA_BATCHD_APPROVAL_ID')") < wrapper.indexOf("lock('@instance')"));
});

test('R3-03: the PHP runner refuses missing launch context with and without an argument', () => {
    for (const args of [[], ['1'], ['1', '--attempt', '2']]) {
        const result = refusal('/usr/bin/php', ['-n', 'scripts/qa/qa3316-batch-d-run.php', ...args]);
        assert.equal(result.status, 2, args.join(' '));
        assert.match(result.output, /refused or stopped: preserve the runtime, ledger and head journal; do not retry or reuse the schema/);
    }
    const main = runner.indexOf('public static function main');
    const guard = runner.indexOf('if (! Qa3316BatchDArming::ARMED)');
    const parse = runner.indexOf('self::parse($arguments)');
    assert.ok(main > 0 && guard > main && parse > guard, 'the ARMED check precedes parsing and environment access');
});

test('R3-03: the wrapper takes the exclusive instance lock before the case lock', () => {
    const instance = wrapper.indexOf("lock('@instance')");
    const caseLock = wrapper.indexOf('lock(schema)');
    assert.ok(instance > 0 && caseLock > instance);
    assert.ok(wrapper.includes("hashlib.sha256(('mysql\\n127.0.0.1\\n3316\\n' + subject)"));
    assert.ok(wrapper.includes("fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)"));
    assert.ok(wrapper.includes("environment['UIM_QA_INSTANCE_LOCK_FD'] = str(instance)"));
    assert.ok(wrapper.includes("environment['UIM_QA_LOCK_FD'] = str(case_lock)"));
    // Same namespace formula as the armed application's inherited-lock check.
    assert.ok(arming.includes("hash('sha256', implode(\"\\n\", ['mysql', Qa3316BatchD::HOST, Qa3316BatchD::PORT, $subject]))"));
    assert.equal(arming.includes('unlink('), false, 'lock files are never removed');
    assert.equal(wrapper.includes('unlink('), false, 'lock files are never removed');
});

test('R3-03: exactly one case and one anchored PHPUnit selection are possible', () => {
    assert.equal(wrapper.includes('--retry'), false);
    assert.equal(wrapper.includes('--repeat'), false);
    assert.equal(runner.includes('--retry'), false);
    assert.ok(!/for\s*\(/.test(runner.split('private static function phpunit')[0] ?? runner), 'no retry loop before the single execution');
    assert.ok(runner.includes("$selection = [Qa3316BatchD::SELECTION, '--filter', Qa3316BatchD::selector($case)]"));
    assert.ok(runner.includes('Qa3316BatchDArming::authorize('));
    assert.ok(runner.includes('Qa3316BatchDArming::assertHeldLock(self::descriptor(\'UIM_QA_INSTANCE_LOCK_FD\')'));
    assert.ok(runner.includes('Qa3316BatchDArming::assertHeldLock(self::descriptor(\'UIM_QA_LOCK_FD\')'));
    assert.equal((runner.match(/proc_open\(/g) ?? []).length, 1);
    assert.ok(runner.includes('$root.\'/vendor/bin/phpunit\', ...$selection'));
});

test('R3-03: the runner requires the verified owner baseline receipt before PHPUnit', () => {
    const receipt = runner.indexOf('Qa3316BatchDBaseline::assertReceipt');
    const phpunit = runner.indexOf('self::phpunit(');
    assert.ok(receipt > 0 && phpunit > receipt, 'the baseline receipt is verified before execution');
    assert.ok(runner.includes("$runtime.'/baseline.json'"));
    assert.ok(runner.includes("($stat['mode'] & 0777) === 0600"));
    assert.ok(baseline.includes('public const RECEIPT_KEYS'));
    for (const key of ['schema', 'attempt', 'source_sha256', 'approval_id', 'migrations', 'tables', 'audit_rows', 'runner_account', 'server_uuid', 'created_at']) {
        assert.ok(baseline.includes(`'${key}'`), key);
    }
    assert.ok(baseline.includes('$migrations > 0 && $auditRows === 0'));
});

test('R3-03: no provisioning, grant, revocation, shell or Docker path exists in the runner', () => {
    for (const needle of ['CREATE DATABASE', 'DROP DATABASE', 'GRANT ', 'REVOKE ', 'shell_exec', 'passthru', 'system(', '`mysql', 'docker']) {
        assert.equal(runner.includes(needle), false, needle);
    }
    assert.equal(wrapper.includes('docker'), false);
    assert.equal(wrapper.includes('/usr/bin/mysql'), false);
    assert.ok(runner.includes('do not retry or reuse the schema'));
    assert.ok(runner.includes('the witness collector remains disabled'));
});

test('SR-02: the runner holds the ledger, refuses stale handoffs before PHPUnit and never closes a case', () => {
    const open = runner.indexOf('Qa3316BatchDState::open($state, $launch[\'ledger_head\'])');
    const authorize = runner.indexOf('Qa3316BatchDArming::authorize(');
    const handoffs = runner.indexOf('self::assertNoHandoffs($runtime);');
    const phpunit = runner.indexOf('$status = self::phpunit(');
    const advance = runner.indexOf('$ledger->advance(');
    const result = runner.indexOf("self::writePrivateFile($runtime, 'result.json'");
    const witness = runner.indexOf("self::writePrivateFile($runtime, 'witness-handoff.json'");
    assert.ok(open > 0 && authorize > open, 'the state lock is held before authorize() inspects it');
    assert.ok(handoffs > authorize && phpunit > handoffs, 'stale handoffs refuse before the case runs');
    assert.ok(advance > phpunit && result > advance && witness > result, 'advance, then result, then witness handoff');
    assert.ok(runner.includes("$status === 0 ? 'ran' : 'failed'"));
    for (const terminal of ["'revoked'", "'failed-revoked'", "'witnessed'", 'revocation(', 'terminalState(']) {
        assert.equal(runner.includes(`advance($plan['schema'], ${terminal}`), false, terminal);
    }
    assert.equal(runner.includes('terminalState('), false, 'only the owner records a terminal state');
    assert.equal(runner.includes('Qa3316BatchDLifecycle::revocation('), false, 'the runner cannot write a D-4 receipt');
    const lifecycle = source('scripts/qa/qa3316-batch-d-lifecycle.php');
    for (const needle of ['fopen(', 'file_put_contents(', 'rename(', 'getenv(', 'PDO', 'mysqli', 'proc_open(']) {
        assert.equal(lifecycle.includes(needle), false, needle);
    }
});

test('custody: the wrapper requires a configured separate owner and a runner-unwritable journal', () => {
    assert.ok(wrapper.includes("head_owner = env('UIM_QA_BATCHD_HEAD_OWNER_UID')"));
    assert.ok(wrapper.includes("require(head_owner != os.getuid() and os.getuid() != 0, 'custody owner is the runner')"));
    assert.ok(wrapper.includes("info.st_uid in (0, head_owner), 'custody ancestor owner'"));
    assert.ok(wrapper.includes("info.st_uid == head_owner and stat.S_IMODE(info.st_mode) & 0o7022 == 0"));
    assert.ok(wrapper.includes("require(not os.access(heads, os.W_OK), 'custody directory writable by the runner')"));
    assert.ok(wrapper.includes("not os.access(journal, os.W_OK), 'custody journal writable by the runner'"));
    assert.ok(wrapper.includes("stat.S_ISREG(info.st_mode) and info.st_nlink == 1 and info.st_uid == head_owner"));
    // The earlier same-UID custody rule is gone: heads is no longer checked as a runner-owned 0500 directory.
    assert.equal(wrapper.includes('(heads, 0o500)'), false);
    const ownerCheck = wrapper.indexOf("'custody owner is the runner'");
    const execve = wrapper.indexOf('os.execve(');
    assert.ok(ownerCheck > 0 && execve > ownerCheck, 'custody is checked before the runner starts');
    for (const forbidden of ["open(journal, 'a", "open(journal, 'w", 'os.chmod(', 'os.chown(', 'os.mkdir(']) {
        assert.equal(wrapper.includes(forbidden), false, forbidden);
    }
});

test('witness: the runner never collects or claims evidence, and collection stays disabled', () => {
    const witness = source('scripts/qa/qa3316-batch-d-witness.php');
    for (const needle of ['Qa3316BatchDWitness', 'witnessedState(', 'observe(', 'probeRunner(', "'witnessed'"]) {
        assert.equal(runner.includes(needle), false, needle);
    }
    assert.ok(witness.includes('public static function connect(): never'));
    assert.ok(/public static function connect\(\): never\s*\{\s*throw new RuntimeException/.test(witness));
    assert.equal(witness.includes('new PDO'), false);
    assert.ok(witness.includes("fwrite(STDERR, \"Batch D witness has no entry point"));
    // V3-01: the witness is granted no wider system-table access; global and proxy privileges
    // come from the runner account's own SHOW GRANTS, and unobserved sources are declared.
    assert.equal(witness.includes('`mysql`.`user`'), false);
    assert.equal(witness.includes('proxies_priv'), false);
    assert.ok(witness.includes("'runner-accounts-on-other-hosts' => 'NOT OBSERVED'"));
    assert.ok(witness.includes("'generated_row_integrity' => 'NOT VERIFIED'"));
    assert.ok(witness.includes("'immutable_storage' => 'NOT VERIFIED'"));
    const refused = refusal('/usr/bin/php', ['-n', 'scripts/qa/qa3316-batch-d-witness.php']);
    assert.equal(refused.status, 2);
});

test('R3-03: reviewed arming is recorded but approval, custody and held locks still precede boot', () => {
    assert.ok(arming.includes('public const ARMED = true;'));
    assert.ok(!source('scripts/qa/qa3316-batch-d.php').includes('ARMED = true'));
    assert.ok(source('docs/patches/phase8-10-batch-d-arming.patch').includes('+    public const ARMED = true;'));
    assert.ok(arming.includes('self::ARMED'));
    const application = arming.slice(arming.indexOf('public static function application()'));
    const boot = application.indexOf("require $root.'/bootstrap/app.php'");
    assert.ok(boot > application.indexOf('self::authorize('));
    assert.ok(boot > application.indexOf("self::descriptor('UIM_QA_INSTANCE_LOCK_FD')"));
    assert.ok(boot > application.indexOf("self::descriptor('UIM_QA_LOCK_FD')"));
    assert.match(arming, /Qa3316BatchDHeadCustody::assertApprovedHead/);
    assert.doesNotMatch(arming, /getenv\(['"](?:ARMED|UIM_QA_ARMED|UIM_QA_BATCHD_ARMED)['"]\)/);
});

test('R3-03: the shell wrapper and PHP runner parse cleanly', () => {
    assert.doesNotThrow(() => execFileSync('/bin/bash', ['-n', `${root}scripts/qa/test-batch-d.sh`], { cwd: root, encoding: 'utf8', env: clean }));
    for (const file of ['scripts/qa/qa3316-batch-d-run.php', 'scripts/qa/qa3316-batch-d-baseline.php', 'scripts/qa/qa3316-batch-d-lifecycle.php', 'tests/Unit/Qa3316BatchDLifecycleTest.php', 'scripts/qa/qa3316-batch-d-witness.php', 'tests/Unit/Qa3316BatchDWitnessTest.php', 'scripts/qa/qa3316-batch-d-head-custody.php', 'tests/Unit/Qa3316BatchDBaselineTest.php', 'tests/Unit/Qa3316BatchDStatementBoundaryTest.php']) {
        assert.doesNotThrow(() => execFileSync('/usr/bin/php', ['-n', '-l', `${root}${file}`], { cwd: root, encoding: 'utf8', env: clean }));
    }
});
