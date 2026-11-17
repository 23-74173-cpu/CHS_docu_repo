// Phase 8.10 R3-04: offline coverage inventory for the smallest safe instance-lock integration.
// Reads text only; never acquires a lock, starts a runner, opens a database or runs Docker.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const source = (path) => readFileSync(`${root}${path}`, 'utf8');
const patch = source('docs/patches/phase8-10-instance-lock-runners.patch');
const wrapper = source('scripts/qa/test-batch-d.sh');
const arming = source('scripts/qa/qa3316-batch-d-arming.php');
const tool = source('scripts/qa/qa-instance-lock.py');

const sections = new Map();
for (const match of patch.matchAll(/^diff -ruN a\/(\S+) b\/\S+$/gm)) {
    const start = match.index;
    const next = patch.indexOf('\ndiff -ruN a/', start + 1);
    sections.set(match[1], patch.slice(start, next === -1 ? undefined : next));
}
const section = (file) => {
    const body = sections.get(file);
    assert.ok(body, `patch section for ${file}`);
    return body;
};
const added = (body) => body.split('\n').filter((line) => line.startsWith('+') && !line.startsWith('+++'));

test('R3-04: every entry point has exactly one declared lock mode', () => {
    assert.deepEqual([...sections.keys()].sort(), [
        'scripts/qa/prepare-browser-persistent.sh',
        'scripts/qa/prepare-browser-write.sh',
        'scripts/qa/provision.sh',
        'scripts/qa/test-browser.sh',
        'scripts/qa/test-phpunit.sh',
        'scripts/qa/test-security-audit.sh',
    ]);
    for (const file of ['scripts/qa/prepare-browser-persistent.sh', 'scripts/qa/prepare-browser-write.sh', 'scripts/qa/test-browser.sh', 'scripts/qa/test-phpunit.sh']) {
        const lines = added(section(file)).join('\n');
        assert.match(lines, /qa-instance-lock\.py" acquire shared "\$DB_PORT"/, file);
        assert.match(lines, /qa-instance-lock\.py" verify shared "\$DB_PORT"/, file);
        assert.equal(lines.includes('acquire exclusive'), false, file);
        assert.equal(lines.includes('verify exclusive'), false, file);
    }
    const audit = added(section('scripts/qa/test-security-audit.sh')).join('\n');
    assert.match(audit, /qa-instance-lock\.py'\), 'verify', 'exclusive', inherited\['UIM_QA_EXPECTED_PORT'\]/);
    assert.equal(audit.includes("'acquire'"), false, 'the security window must not acquire inside the child');
    const provision = added(section('scripts/qa/provision.sh')).join('\n');
    assert.match(provision, /qa-instance-lock\.py" acquire exclusive "\$UIM_QA_PORT"/);
    assert.match(provision, /qa-instance-lock\.py" verify exclusive "\$UIM_QA_PORT"/);
});

test('R3-04: the instance lock is acquired before the runner work and verified after re-exec', () => {
    for (const file of ['scripts/qa/prepare-browser-persistent.sh', 'scripts/qa/prepare-browser-write.sh', 'scripts/qa/test-browser.sh', 'scripts/qa/test-phpunit.sh', 'scripts/qa/provision.sh']) {
        const lines = added(section(file));
        const acquire = lines.findIndex((line) => line.includes('acquire'));
        const verify = lines.findIndex((line) => line.includes('verify'));
        assert.ok(acquire >= 0 && verify > acquire, file);
        // The exec guard keeps a single window per process tree and never converts the mode.
        assert.match(lines.join('\n'), /if \[\[ -z "\$\{UIM_QA_INSTANCE_LOCK_FD:-\}" \]\]; then/, file);
        assert.match(lines.join('\n'), /exec \/usr\/bin\/python3 -I/, file);
    }
    const batchD = wrapper.indexOf("lock('@instance')");
    const caseLock = wrapper.indexOf('lock(schema)');
    assert.ok(batchD > 0 && caseLock > batchD, 'instance window before case lock');
    assert.ok(wrapper.includes("fcntl.LOCK_EX | fcntl.LOCK_NB"));
    assert.equal(wrapper.includes('acquire shared'), false, 'the Batch D window must never be shared');
    // The only LOCK_SH use is the read-only contention probe, never a held mode.
    assert.equal(wrapper.match(/flock\(([^,]+), fcntl\.LOCK_SH/g)?.every((line) => line.includes('probe')), true);
    assert.ok(arming.includes("self::lockPath('@instance')"));
    assert.ok(arming.includes("self::lockPath(\$plan['schema'])"));
});

test('R3-04: ordinary runners keep their per-schema lock and only add the instance window', () => {
    const phpunit = source('scripts/qa/test-phpunit.sh');
    assert.ok(phpunit.includes('flock --exclusive --nonblock "$UIM_QA_LOCK_FD"'));
    assert.ok(phpunit.includes("identity = '\\n'.join(('mysql', '127.0.0.1', os.environ['DB_PORT'], os.environ['DB_DATABASE']))"));
    assert.equal(phpunit.includes('LOCK_SH'), false);
    // The patch adds lines only; existing per-schema locking and its refusal text are intact.
    assert.equal(section('scripts/qa/test-phpunit.sh').split('\n').filter((line) => line.startsWith('-') && !line.startsWith('---')).length, 0);
});

test('R3-04: the lock namespace is one formula across the tool, runners and the Batch D wrapper', () => {
    assert.ok(tool.includes("identity = '\\n'.join(('mysql', '127.0.0.1', port, '@instance'))"));
    assert.ok(tool.includes("hashlib.sha256(identity.encode('ascii')).hexdigest() + '.lock'"));
    assert.ok(wrapper.includes("hashlib.sha256(('mysql\\n127.0.0.1\\n3316\\n' + subject)"));
    assert.ok(arming.includes("hash('sha256', implode(\"\\n\", ['mysql', Qa3316BatchD::HOST, Qa3316BatchD::PORT, $subject]))"));
    for (const text of [tool, wrapper, arming, patch]) {
        assert.equal(/unlink\(|os\.remove\(|\.unlink\(/.test(text), false, 'lock files are never removed');
    }
    assert.ok(tool.includes("MODES = {'shared': fcntl.LOCK_SH, 'exclusive': fcntl.LOCK_EX}"));
    assert.ok(tool.includes('UIM_QA_INSTANCE_LOCK_FD'));
});

test('R3-04: the disabled witness has no standalone entry and only runs inside the exclusive window', () => {
    const witness = source('scripts/qa/qa3316-audit-witness.php');
    assert.match(witness, /has no entry point: collection is disabled/);
    assert.equal(witness.includes('connect('), true); // the disabled connect() throws
    assert.match(witness, /throw new RuntimeException/);
    const recompute = source('scripts/qa/qa3316-witness-recompute.py');
    assert.equal(recompute.includes('qa-instance-lock'), false, 'recompute is read-only and never locks');
    assert.match(added(section('scripts/qa/test-security-audit.sh')).join('\n'), /whole security window holds the instance lock exclusively/);
});

test('R3-04: the Batch D runner documents the provisioning and witness gap instead of claiming coverage', () => {
    assert.match(patch, /provisioning takes it exclusively/);
    assert.match(patch, /witness collector\nonly ever runs inside the Batch A exclusive window/);
    assert.ok(wrapper.includes('never creates or drops a schema, never grants or revokes'));
    assert.ok(arming.includes("UIM_QA_BATCHD_HEAD_DIR"));
    assert.match(source('scripts/qa/qa3316-batch-d-baseline.php'), /cannot be generated by the runner/);
});
