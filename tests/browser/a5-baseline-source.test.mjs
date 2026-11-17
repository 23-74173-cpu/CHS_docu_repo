// Phase 8.10 A-5: offline source guards for the armed baseline launcher and its arming patch.
// Never acquires a lock, reads a credential, opens a database, boots the app or runs Docker.
// The arming patch is applied only to a scratch copy.
import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { cpSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const source = (path) => readFileSync(`${root}${path}`, 'utf8');
const launcher = source('scripts/qa/qa3316-a5-launch.sh');
const module = source('scripts/qa/qa3316-a5-baseline.php');
const arming = 'docs/patches/phase8-10-a5-arming.patch';
const patch = source(arming);
const clean = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };

test('the armed launcher refuses a missing approval environment before any credential or lock', () => {
    execFileSync('/bin/bash', ['-n', `${root}scripts/qa/qa3316-a5-launch.sh`]);
    const lines = launcher.split('\n').filter((line) => line !== '' && !line.startsWith('#'));
    assert.equal(launcher.split('\n')[0], '#!/bin/bash -p');
    assert.deepEqual(lines.slice(0, 4), ['set +x', 'set -euo pipefail', 'A5_LAUNCH_ARMED=1',
        `[[ "$A5_LAUNCH_ARMED" == 1 ]] || { builtin printf '%s\\n' 'Refusing A-5: the baseline launcher is unarmed pending independent review and owner approval.' >&2; exit 2; }`]);
    assert.equal((launcher.match(/A5_LAUNCH_ARMED/g) || []).length, 2, 'no second definition or environment override');
    for (const env of [clean, { ...clean, A5_LAUNCH_ARMED: '1', UIM_QA_SECRET_DIR: '/nonexistent', UIM_QA_INSTANCE_LOCK_FD: '9' }]) {
        for (const mode of ['baseline', 'witness-pre-run', 'witness-post-run', 'witness-post-verify']) {
            const run = spawnSync('/bin/bash', ['-p', `${root}scripts/qa/qa3316-a5-launch.sh`, mode], { env, encoding: 'utf8' });
            assert.equal(run.status, 2);
            assert.match(run.stderr, /Refusing A-5: missing, conflicting or unsafe/);
        }
    }
    assert.match(module, /public const ARMED = true;/);
});

test('the armed runner files carry exactly the reviewed a5 dispatch', () => {
    const bootstrap = source('scripts/qa/security-audit-bootstrap.php');
    assert.match(bootstrap, /Qa3316A5Baseline::dispatch/);
    assert.ok(bootstrap.indexOf('SecurityAuditRuntime::approveSources();') < bootstrap.indexOf("require __DIR__.'/qa3316-a5-baseline.php';"));
    assert.ok(bootstrap.indexOf("require __DIR__.'/qa3316-a5-baseline.php';") < bootstrap.indexOf('Qa3316A5Baseline::dispatch('));
    const wrapper = source('scripts/qa/security-audit-php.sh');
    assert.match(wrapper, /'a5 baseline'\) ;;/);
    assert.doesNotMatch(wrapper, /'a5 witness-/);
    assert.doesNotMatch(source('scripts/qa/test-security-audit.sh'), /a5|baseline\)/);
    assert.doesNotMatch(source('scripts/qa/security-audit-console.php'), /Qa3316A5Baseline/);
});

test('the launcher reuses the reviewed handoff helpers, lock namespace and pinned PHP options', () => {
    const reviewed = source('scripts/qa/test-security-audit.sh');
    const helpers = (text) => text.slice(text.indexOf('def checked('), text.indexOf('    return fd\n', text.indexOf('def private_directory(')) + 14);
    assert.equal(helpers(launcher), helpers(reviewed));
    for (const line of ["require(info.st_uid == 0 and info.st_mode & stat.S_ISVTX)", "directory = 'uim-qa-phpunit-locks-' + str(os.getuid())",
        'fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)', 'os.set_inheritable(fd, True)']) {
        assert.ok(reviewed.includes(line) && launcher.includes(line), line);
    }
    // Same exclusive-window verification as the instance-lock patch: verify only, never acquire.
    assert.match(launcher, /qa-instance-lock\.py'\), 'verify', 'exclusive', '3316'\]/);
    assert.doesNotMatch(launcher, /'acquire'|LOCK_UN|os\.(?:unlink|remove|rmdir)\(|shutil/);
    // The integrity gate runs before any handoff is read.
    assert.ok(launcher.indexOf("'integrity'") < launcher.indexOf('read_handoff(inherited['));
    // Witness options equal the runner wrapper's pinned PHP command, option for option.
    const wrapper = source('scripts/qa/security-audit-php.sh');
    const options = [...wrapper.matchAll(/-d (\S+)/g)].map((match) => match[1]);
    const witness = [...launcher.slice(launcher.lastIndexOf("os.execve('/usr/bin/php'")).matchAll(/'-d', '([^']+)'/g)].map((match) => match[1]);
    assert.deepEqual(witness, options);
});

test('each mode carries only its own identity', () => {
    const baseline = launcher.slice(launcher.indexOf("if mode == 'baseline':\n        # The A-4"), launcher.indexOf('    else:\n        # The separate witness'));
    const witness = launcher.slice(launcher.indexOf('    else:\n        # The separate witness'), launcher.indexOf('    os.set_inheritable(instance_fd, True)'));
    assert.match(baseline, /'credentials\.env', inherited\['UIM_QA_APPROVED_HANDOFF_SHA256'\]/);
    assert.match(baseline, /require\('UIM_QA_WITNESS_PASSWORD' not in fields\)/);
    assert.doesNotMatch(baseline, /witness\.env/);
    assert.match(witness, /'witness\.env', inherited\['UIM_QA_APPROVED_WITNESS_HANDOFF_SHA256'\]/);
    assert.match(witness, /set\(fields\) == \{'UIM_QA_WITNESS_USERNAME', 'UIM_QA_WITNESS_PASSWORD'\}/);
    assert.doesNotMatch(witness, /DB_PASSWORD|credentials\.env|UIM_QA_LOCK_FD|ALLOW_SECURITY_AUDIT_NON_RESET/);
    for (const key of ['UIM_QA_APPROVED_BASELINE_SHA256', 'UIM_QA_ALLOW_TESTS', 'UIM_QA_ALLOW_MIGRATIONS', 'DB_PASSWORD']) {
        assert.ok(launcher.indexOf(`'${key}'`) < launcher.indexOf('for key in (\'UIM_QA_APPROVAL_ID\''), `${key} refused first`);
    }
});

test('the arming patch is the only route: exactly three switches, additions otherwise, applies on a scratch copy', () => {
    const files = [...patch.matchAll(/^diff --git a\/(\S+) b\//gm)].map((match) => match[1]).sort();
    assert.deepEqual(files, ['scripts/qa/qa3316-a5-baseline.php', 'scripts/qa/qa3316-a5-launch.sh',
        'scripts/qa/security-audit-bootstrap.php', 'scripts/qa/security-audit-php.sh']);
    const removed = patch.split('\n').filter((line) => line.startsWith('-') && !line.startsWith('---'));
    assert.deepEqual(removed, ['-    public const ARMED = false;', '-A5_LAUNCH_ARMED=0']);
    assert.match(patch, /^\+    'a5 baseline'\) ;;$/m);
    assert.doesNotMatch(patch, /^\+.*'a5 witness-/m, 'no witness mode passes the runner wrapper gate');
    assert.match(patch, /\['baseline', 'witness-pre-run', 'witness-post-run', 'witness-post-verify'\], true\)\) \{$/m);
    const armed = /public const ARMED = true;/.test(module);
    execFileSync('/usr/bin/git', ['-C', root, 'apply', ...(armed ? ['--reverse'] : []), '--check', arming]);
    const directory = mkdtempSync(`${tmpdir()}/uim-a5-arming-`);
    try {
        mkdirSync(`${directory}/scripts/qa`, { recursive: true });
        for (const name of ['qa3316-a5-baseline.php', 'qa3316-a5-launch.sh', 'security-audit-bootstrap.php', 'security-audit-php.sh', 'test-security-audit.sh', 'test-phpunit.sh', 'test-browser.sh', 'prepare-browser-write.sh', 'prepare-browser-persistent.sh', 'provision.sh']) {
            cpSync(`${root}scripts/qa/${name}`, `${directory}/scripts/qa/${name}`);
        }
        if (armed) {
            // The checkout is activated: reconstruct the reviewed pre-activation copy.
            execFileSync('/usr/bin/git', ['-C', directory, 'apply', '--reverse', `${root}${arming}`]);
            const lockPatch = source('docs/patches/phase8-10-instance-lock-runners.patch');
            const auditSection = lockPatch.slice(lockPatch.indexOf('diff -ruN a/scripts/qa/test-security-audit.sh'),
                lockPatch.indexOf('diff -ruN a/scripts/qa/provision.sh'));
            writeFileSync(`${directory}/audit.patch`, auditSection);
            execFileSync('/usr/bin/patch', ['-R', '-s', '-p1', '-d', directory, '-i', `${directory}/audit.patch`]);
        }
        execFileSync('/usr/bin/git', ['-C', directory, 'apply', `${root}${arming}`]);
        // Independent of the reviewed instance-lock patch: both apply to the same copy.
        execFileSync('/usr/bin/patch', ['-s', '-p1', '-d', directory, '-i', `${root}docs/patches/phase8-10-instance-lock-runners.patch`]);
        execFileSync('/bin/bash', ['-n', `${directory}/scripts/qa/qa3316-a5-launch.sh`]);
        execFileSync('/bin/bash', ['-n', `${directory}/scripts/qa/security-audit-php.sh`]);
        execFileSync('/usr/bin/php', ['-l', `${directory}/scripts/qa/security-audit-bootstrap.php`], { stdio: 'ignore' });
        execFileSync('/usr/bin/php', ['-l', `${directory}/scripts/qa/qa3316-a5-baseline.php`], { stdio: 'ignore' });
        const bootstrap = readFileSync(`${directory}/scripts/qa/security-audit-bootstrap.php`, 'utf8');
        assert.ok(bootstrap.indexOf('SecurityAuditRuntime::approveSources();') < bootstrap.indexOf("require __DIR__.'/qa3316-a5-baseline.php';"));
        assert.ok(bootstrap.indexOf("require __DIR__.'/qa3316-a5-baseline.php';") < bootstrap.indexOf('Qa3316A5Baseline::dispatch('));
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('every protected Batch A entry verifies the same inherited exclusive 3316 window and never acquires one', () => {
    const lock = source('docs/patches/phase8-10-instance-lock-runners.patch');
    const runner = lock.slice(lock.indexOf('diff -ruN a/scripts/qa/test-security-audit.sh'), lock.indexOf('diff -ruN a/scripts/qa/provision.sh'));
    // A-6/A-7 runner (after Q-8) and the A-5/A-7 launcher: verify exclusive, inherited descriptor only.
    assert.match(runner, /qa-instance-lock\.py'\), 'verify', 'exclusive', inherited\['UIM_QA_EXPECTED_PORT'\]\]/);
    assert.match(launcher, /qa-instance-lock\.py'\), 'verify', 'exclusive', '3316'\]/);
    for (const text of [runner, launcher]) {
        const code = text.split('\n').filter((line) => !/^[+ ]?\s*#/.test(line)).join('\n');
        assert.doesNotMatch(code, /'acquire'|acquire (?:shared|exclusive)\b/);
        assert.match(text, /pass_fds=\(instance_fd,\)/);
    }
    // Q-8 applied: the A-6 runner verifies the inherited instance window (hard A-6 prerequisite).
    assert.match(source('scripts/qa/test-security-audit.sh'), /UIM_QA_INSTANCE_LOCK_FD/);
    // One lock identity everywhere: the tool, the A-3 contract and the A-5 module name the same file.
    const tool = source('scripts/qa/qa-instance-lock.py');
    assert.match(tool, /identity = '\\n'\.join\(\('mysql', '127\.0\.0\.1', port, '@instance'\)\)/);
    assert.match(source('scripts/qa/qa3316-a3-provision.php'), /implode\("\\n", \['mysql', '127\.0\.0\.1', self::LOCK_PORT, '@instance'\]\)/);
    assert.match(module, /implode\("\\n", \['mysql', Qa3316AuditProfile::HOST, Qa3316AuditProfile::PORT, \$subject\]\)/);
    // The only other lock A-5 takes is the audit schema lock the A-6 runner takes too.
    const schemaLock = "hashlib.sha256('\\n'.join(('mysql', '127.0.0.1', '3316', 'test_uim_qa3316_audit')).encode('ascii'))";
    assert.ok(launcher.includes(schemaLock));
    assert.equal((launcher.match(/fcntl\.flock\(/g) || []).length, 2, 'one schema lock plus its contention probe');
    assert.ok(launcher.indexOf(schemaLock) > launcher.indexOf("if mode == 'baseline':\n        # The A-4"), 'witness modes take no schema lock');
});

test('Q-8 verifies the exclusive instance window before credential selection and access', () => {
    const applied = /UIM_QA_INSTANCE_LOCK_FD/.test(source('scripts/qa/test-security-audit.sh'));
    const directory = applied ? null : mkdtempSync(`${tmpdir()}/uim-a5-q8-order-`);
    try {
        let runner;
        if (applied) {
            runner = source('scripts/qa/test-security-audit.sh');
        } else {
            mkdirSync(`${directory}/scripts/qa`, { recursive: true });
            for (const name of ['test-security-audit.sh', 'test-phpunit.sh', 'test-browser.sh',
                'prepare-browser-write.sh', 'prepare-browser-persistent.sh', 'provision.sh']) {
                cpSync(`${root}scripts/qa/${name}`, `${directory}/scripts/qa/${name}`);
            }
            execFileSync('/usr/bin/patch', ['-s', '-p1', '-d', directory, '-i', `${root}docs/patches/phase8-10-instance-lock-runners.patch`]);
            runner = readFileSync(`${directory}/scripts/qa/test-security-audit.sh`, 'utf8');
        }
        const ordered = (text) => {
            const gate = text.indexOf("'integrity'");
            const lock = text.indexOf("'verify', 'exclusive'");
            const selector = text.indexOf("selector = inherited['UIM_QA_SECRET_DIR']");
            const handoff = text.indexOf("os.open('credentials.env'");
            return gate > 0 && lock > gate && lock < selector && lock < handoff;
        };
        assert.equal(ordered(runner), true, 'verify before selector and credentials.env');
        assert.match(runner, /'verify', 'exclusive', inherited\['UIM_QA_EXPECTED_PORT'\]/);
        assert.doesNotMatch(runner, /'verify', 'exclusive', fields\['DB_PORT'\]/);
        assert.match(runner, /\('DB_PORT', 'UIM_QA_EXPECTED_PORT'\)/, 'DB_PORT equality check preserved');
        // Negative control: the original F-1 placement (after the handoff read) fails the same predicate.
        const block = runner.slice(runner.indexOf('    # F2-03:'), runner.indexOf('    selector = inherited'));
        assert.ok(block.length > 0, 'the instance-lock block is present');
        const defective = runner.replace(block, '').replace(
            '    # Exactly the same shared namespace/hash as test-phpunit.sh.',
            block + '    # Exactly the same shared namespace/hash as test-phpunit.sh.',
        );
        assert.equal(ordered(defective), false, 'original defective ordering is detected');
    } finally {
        if (directory) rmSync(directory, { recursive: true, force: true });
    }
});

test('witness modes bind to the A-5 run and refuse an expired window before any credential read', () => {
    const binding = launcher.indexOf("run_uuid = receipt.get('run_uuid')");
    assert.ok(binding > 0 && binding < launcher.indexOf('read_handoff(inherited['));
    assert.equal((launcher.match(/uuid\.uuid4\(\)/g) || []).length, 1);
    assert.ok(launcher.indexOf("if mode != 'baseline':") < binding);
    const expiry = launcher.indexOf('require(time.time() < deadline <= time.time() + 3600)');
    assert.ok(expiry > 0 && expiry < launcher.indexOf("'verify', 'exclusive'") && expiry < launcher.indexOf('read_handoff(inherited['));
});
