// Phase 8.10 F2-03: instance-wide QA lock. Offline only: fictitious ports 65530-65534 that no QA
// instance uses, in the real per-uid lock namespace (lock files there are never removed). The
// unapplied runner patch is exercised only on a scratch copy, where every path stops before
// any database connection. Never touches MySQL, Docker or a real QA port.
import assert from 'node:assert/strict';
import { cpSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, statSync, symlinkSync, unlinkSync, writeFileSync } from 'node:fs';
import { execFileSync, spawn, spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { tmpdir } from 'node:os';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const tool = `${root}scripts/qa/qa-instance-lock.py`;
const patch = `${root}docs/patches/phase8-10-instance-lock-runners.patch`;
const cleanEnvironment = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };
const lockPath = (port) => `/tmp/uim-qa-phpunit-locks-${process.getuid()}/${createHash('sha256').update(`mysql\n127.0.0.1\n${port}\n@instance`).digest('hex')}.lock`;
const run = (args, env = cleanEnvironment) => spawnSync('/usr/bin/python3', ['-I', tool, ...args], { env, encoding: 'utf8' });
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** Starts a holder that execs `sleep` while holding the lock; resolves once it holds it. */
const hold = async (mode, port) => {
    const child = spawn('/usr/bin/python3', ['-I', tool, 'acquire', mode, port, '--', '/usr/bin/sleep', '30'], { env: cleanEnvironment, stdio: 'ignore' });
    for (let i = 0; i < 200; i++) {
        try {
            if (readFileSync(`/proc/${child.pid}/comm`, 'utf8').trim() === 'sleep') return child;
        } catch { /* not started yet */ }
        if (child.exitCode !== null) return child;
        await sleep(10);
    }
    throw new Error('holder did not start');
};
const stop = (child, signal = 'SIGTERM') => new Promise((resolve) => {
    if (child.exitCode !== null || child.signalCode !== null) return resolve();
    child.once('exit', () => resolve());
    child.kill(signal);
});
const acquireStatus = (mode, port) => run(['acquire', mode, port, '--', '/usr/bin/true']).status;

test('shared holders coexist; an exclusive request refuses while any shared holder runs', async () => {
    const first = await hold('shared', '65534');
    const second = await hold('shared', '65534');
    try {
        assert.equal(first.exitCode, null);
        assert.equal(second.exitCode, null);
        assert.equal(acquireStatus('shared', '65534'), 0);
        const refused = run(['acquire', 'exclusive', '65534', '--', '/usr/bin/true']);
        assert.equal(refused.status, 2);
        assert.match(refused.stderr, /instance-wide QA lock is held by another run/);
        assert.match(refused.stderr, /never remove the lock/);
    } finally {
        await stop(first);
        await stop(second);
    }
});

test('an exclusive window refuses every other shared or exclusive request, and other ports are unaffected', async () => {
    const window = await hold('exclusive', '65533');
    try {
        assert.equal(acquireStatus('shared', '65533'), 2);
        assert.equal(acquireStatus('exclusive', '65533'), 2);
        assert.equal(acquireStatus('shared', '65532'), 0);
    } finally {
        await stop(window);
    }
});

test('normal exit releases the lock and the lock file is kept', async () => {
    assert.equal(acquireStatus('exclusive', '65533'), 0);
    const inode = statSync(lockPath('65533')).ino;
    const short = spawnSync('/usr/bin/python3', ['-I', tool, 'acquire', 'exclusive', '65533', '--', '/usr/bin/sleep', '0.2'], { env: cleanEnvironment });
    assert.equal(short.status, 0);
    assert.equal(acquireStatus('exclusive', '65533'), 0);
    assert.equal(statSync(lockPath('65533')).ino, inode);
    const mode = statSync(lockPath('65533')).mode;
    assert.equal(mode & 0o777, 0o600);
    assert.equal(statSync(lockPath('65533').replace(/\/[^/]+$/, '')).mode & 0o777, 0o700);
});

test('an interrupted (SIGKILLed) holder releases the lock without anyone removing the file', async () => {
    const window = await hold('exclusive', '65531');
    const inode = statSync(lockPath('65531')).ino;
    assert.equal(acquireStatus('shared', '65531'), 2);
    await stop(window, 'SIGKILL');
    assert.equal(window.signalCode, 'SIGKILL');
    assert.equal(acquireStatus('shared', '65531'), 0);
    assert.equal(statSync(lockPath('65531')).ino, inode);
});

const insideWindow = (mode, port, script) => execFileSync('/usr/bin/python3', ['-I', tool, 'acquire', mode, port, '--', '/bin/bash', '-c', script], { env: cleanEnvironment, encoding: 'utf8' });
const check = (name, command) => `${command} >/dev/null 2>&1; echo ${name}=$?;`;

test('verify confirms the inherited lock in its mode and never downgrades an exclusive window', () => {
    const v = `/usr/bin/python3 -I ${tool} verify`;
    const output = insideWindow('exclusive', '65530', [
        check('exclusive', `${v} exclusive 65530`),
        check('downgrade', `${v} shared 65530`),
        check('still_exclusive', `env -u UIM_QA_INSTANCE_LOCK_FD /usr/bin/python3 -I ${tool} acquire shared 65530 -- /usr/bin/true`),
        check('wrong_port', `${v} exclusive 65529`),
        check('wrong_fd', `exec 9</dev/null; UIM_QA_INSTANCE_LOCK_FD=9 ${v} exclusive 65530`),
        check('stdin_fd', `UIM_QA_INSTANCE_LOCK_FD=0 ${v} exclusive 65530`),
        check('missing_fd', `env -u UIM_QA_INSTANCE_LOCK_FD ${v} exclusive 65530`),
        check('nested_acquire', `/usr/bin/python3 -I ${tool} acquire shared 65530 -- /usr/bin/true`),
        check('exclusive_again', `${v} exclusive 65530`),
    ].join(' '));
    assert.deepEqual(Object.fromEntries(output.trim().split('\n').map((line) => line.split('='))), {
        exclusive: '0', downgrade: '2', still_exclusive: '2', wrong_port: '2',
        wrong_fd: '2', stdin_fd: '2', missing_fd: '2', nested_acquire: '2', exclusive_again: '0',
    });
    // Inside a shared run: never upgraded into a window, and no nested second holder.
    const shared = insideWindow('shared', '65530', [
        check('shared', `${v} shared 65530`),
        check('upgrade', `${v} exclusive 65530`),
        check('nested_shared', `/usr/bin/python3 -I ${tool} acquire shared 65530 -- /usr/bin/true`),
        check('other_file', `exec 8<${lockPath('65533')}; UIM_QA_INSTANCE_LOCK_FD=8 ${v} shared 65530`),
        check('shared_again', `${v} shared 65530`),
    ].join(' '));
    assert.equal(shared.trim(), 'shared=0\nupgrade=2\nnested_shared=2\nother_file=2\nshared_again=0');
});

test('malformed modes, ports and commands refuse before any lock is taken', () => {
    for (const args of [
        [], ['acquire'], ['acquire', 'shared'], ['acquire', 'read', '65530', '--', '/usr/bin/true'],
        ...['0', '03316', '65536', '3316 ', ' 3316', '+3316', '33a', ''].map((port) => ['acquire', 'shared', port, '--', '/usr/bin/true']),
        ['acquire', 'shared', '65530', '/usr/bin/true'], ['acquire', 'shared', '65530', '--'],
        ['acquire', 'shared', '65530', '--', 'true'], ['acquire', 'shared', '65530', '--', '/nonexistent/command'],
        ['verify', 'shared', '65530', 'extra'], ['release', 'shared', '65530'],
    ]) assert.equal(run(args).status, 2, JSON.stringify(args));
});

test('a symlink in place of the lock file refuses', () => {
    const path = lockPath('65528');
    mkdirSync(path.replace(/\/[^/]+$/, ''), { recursive: true, mode: 0o700 });
    assert.ok(!existsSync(path));
    symlinkSync('/dev/null', path);
    try {
        assert.equal(acquireStatus('shared', '65528'), 2);
    } finally {
        unlinkSync(path); // the test's own symlink, never a lock file
    }
});

// The reviewed lock patch, on a scratch copy only. The source now has the patch applied, so
// reverse it first, snapshot the unpatched bytes, then apply it forward. This exercises the
// same forward delta without touching the checkout.
const patched = () => {
    const directory = mkdtempSync(`${tmpdir()}/uim-qa-instance-lock-patch-`);
    mkdirSync(`${directory}/scripts/qa`, { recursive: true });
    for (const name of ['test-phpunit.sh', 'test-browser.sh', 'prepare-browser-write.sh', 'prepare-browser-persistent.sh', 'test-security-audit.sh', 'provision.sh', 'preflight.sh', 'qa-instance-lock.py']) {
        cpSync(`${root}scripts/qa/${name}`, `${directory}/scripts/qa/${name}`);
    }
    execFileSync('/usr/bin/patch', ['-R', '-s', '-p1', '-d', directory, '-i', patch], { env: cleanEnvironment });
    const before = new Map();
    for (const name of ['test-phpunit.sh', 'test-browser.sh', 'prepare-browser-write.sh', 'prepare-browser-persistent.sh', 'test-security-audit.sh', 'provision.sh']) {
        before.set(name, readFileSync(`${directory}/scripts/qa/${name}`, 'utf8'));
    }
    execFileSync('/usr/bin/patch', ['-s', '-p1', '-d', directory, '-i', patch], { env: cleanEnvironment });
    return { directory, before };
};

// The historical shared-runner contract still owns the default path. The new
// bounded A1 branch has its own exclusive acquisition/verification and exec exit;
// it must not be mistaken for a conversion of that default path.
const ordinaryRunnerSource = (text, name) => {
    if (name !== 'prepare-browser-write.sh') return text;
    const start = text.indexOf('# Bounded A1 reconciliation');
    const end = text.indexOf('# Optional synthetic UAT seeding');
    assert.ok(start >= 0 && end > start);
    const bounded = text.slice(start, end);
    assert.match(bounded, /"\$\{1:-\}" == --a1-noop-migration/);
    assert.match(bounded, /qa-instance-lock\.py" acquire exclusive "\$DB_PORT"/);
    assert.match(bounded, /qa-instance-lock\.py" verify exclusive "\$DB_PORT"/);
    assert.match(bounded, /exec php "\$ROOT\/scripts\/qa\/a1-noop-migration\.php"/);
    assert.doesNotMatch(bounded, /acquire shared|verify shared|migrate:fresh|db:seed/);
    return text.slice(0, start) + text.slice(end);
};

test('the runner patch only adds lines: every existing runner check is preserved in order', () => {
    const { directory, before: originals } = patched();
    try {
        assert.doesNotMatch(readFileSync(patch, 'utf8'), /^-(?!--)/m);
        for (const name of ['test-phpunit.sh', 'test-browser.sh', 'prepare-browser-write.sh', 'prepare-browser-persistent.sh', 'test-security-audit.sh', 'provision.sh']) {
            const before = originals.get(name).split('\n');
            const after = readFileSync(`${directory}/scripts/qa/${name}`, 'utf8').split('\n');
            let index = 0;
            for (const line of after) if (line === before[index]) index++;
            assert.equal(index, before.length, `${name}: original lines must survive as an ordered subsequence`);
            execFileSync('/bin/bash', ['-n', `${directory}/scripts/qa/${name}`]);
        }
        // Ordinary runners take the lock shared, after their existing guards and before preflight / any database step.
        for (const name of ['test-phpunit.sh', 'test-browser.sh', 'prepare-browser-write.sh', 'prepare-browser-persistent.sh']) {
            const text = ordinaryRunnerSource(readFileSync(`${directory}/scripts/qa/${name}`, 'utf8'), name);
            const lock = text.indexOf('qa-instance-lock.py" acquire shared "$DB_PORT" -- /bin/bash "$ROOT/scripts/qa/' + name + '"');
            assert.ok(lock > 0, name);
            assert.ok(text.indexOf('qa-instance-lock.py" verify shared "$DB_PORT"') > lock, name);
            assert.ok(lock < text.indexOf('preflight.sh'), name);
            assert.ok(lock > text.lastIndexOf("fail '", lock) && text.lastIndexOf("fail '", lock) > 0, name);
            assert.doesNotMatch(text, /acquire exclusive/, name);
        }
        // Provisioning creates the database, schemas and accounts, so it holds the same window exclusively.
        const provision = readFileSync(`${directory}/scripts/qa/provision.sh`, 'utf8');
        const provisionLock = provision.indexOf('qa-instance-lock.py" acquire exclusive "$UIM_QA_PORT" -- /bin/bash "$repo/scripts/qa/provision.sh"');
        assert.ok(provisionLock > provision.indexOf("openssl is required"));
        assert.ok(provision.indexOf('qa-instance-lock.py" verify exclusive "$UIM_QA_PORT"') > provisionLock);
        assert.ok(provisionLock < provision.indexOf('docker ps -aq'), 'lock before any Docker or database step');

        // The Batch A launcher only verifies an inherited exclusive window, before its schema lock.
        const launcher = readFileSync(`${directory}/scripts/qa/test-security-audit.sh`, 'utf8');
        const verify = launcher.indexOf("'verify', 'exclusive', inherited['UIM_QA_EXPECTED_PORT']");
        assert.ok(verify > launcher.indexOf("'integrity'"), 'verify after the integrity gate');
        assert.ok(verify < launcher.indexOf("selector = inherited['UIM_QA_SECRET_DIR']"), 'verify before the handoff selector');
        assert.ok(verify < launcher.indexOf("require(fields['UIM_QA_PHPUNIT_DB'] not in ("), 'verify before the handoff read');
        assert.ok(verify < launcher.indexOf('# F2-01:'));
        assert.ok(verify < launcher.indexOf('fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)'));
        assert.ok(verify < launcher.indexOf('os.execve('));
        assert.match(launcher, /pass_fds=\(instance_fd,\)/);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('patched runners refuse on contention before preflight, and existing guards still refuse first', async () => {
    const { directory } = patched();
    const window = await hold('exclusive', '65532');
    try {
        const browser = { ...cleenv(), UIM_QA_ROLE: 'browser', UIM_QA_ALLOW_BROWSER_RESET: '1', UIM_UNIFIED_QA: '1', BROWSER_DB_HOST: '127.0.0.1', BROWSER_DB_PORT: '65532', BROWSER_DB_DATABASE: 'test_uim_lock_probe', DB_HOST: '127.0.0.1', DB_PORT: '65532', DB_DATABASE: 'test_uim_lock_probe' };
        const contended = spawnSync('/bin/bash', [`${directory}/scripts/qa/test-browser.sh`, 'tests/browser/uat-roles.mjs'], { env: browser, encoding: 'utf8' });
        assert.equal(contended.status, 2);
        assert.match(contended.stderr, /instance-wide QA lock is held by another run/);
        assert.doesNotMatch(contended.stderr, /Refusing UIM QA operation: (?!the instance-wide)/);
        // An existing guard still refuses first, without touching the lock.
        const unguarded = spawnSync('/bin/bash', [`${directory}/scripts/qa/test-browser.sh`, 'tests/browser/uat-roles.mjs'], { env: { ...browser, UIM_UNIFIED_QA: '' }, encoding: 'utf8' });
        assert.equal(unguarded.status, 2);
        assert.match(unguarded.stderr, /UIM_UNIFIED_QA=1 is required/);
        const phpunit = { ...cleenv(), UIM_QA_ROLE: 'phpunit', UIM_QA_ALLOW_MIGRATIONS: '1', UIM_QA_ALLOW_TESTS: '1', UIM_QA_PHPUNIT_DB: 'test_uim_lock_probe', DB_DATABASE: 'test_uim_lock_probe', UIM_QA_PHPUNIT_USERNAME: 'probe', DB_USERNAME: 'probe', UIM_TEST_DISPOSABLE_DB: 'test_uim_lock_probe', UIM_QA_PORT: '65532', UIM_QA_EXPECTED_PORT: '65532', DB_PORT: '65532', DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1' };
        const blocked = spawnSync('/bin/bash', [`${directory}/scripts/qa/test-phpunit.sh`], { env: phpunit, encoding: 'utf8' });
        assert.equal(blocked.status, 2);
        assert.match(blocked.stderr, /instance-wide QA lock is held by another run/);
        const noRole = spawnSync('/bin/bash', [`${directory}/scripts/qa/test-phpunit.sh`], { env: { ...phpunit, UIM_QA_ROLE: '' }, encoding: 'utf8' });
        assert.equal(noRole.status, 2);
        assert.match(noRole.stderr, /UIM_QA_ROLE=phpunit is required/);
    } finally {
        await stop(window);
        rmSync(directory, { recursive: true, force: true });
    }
});

test('without contention a patched runner holds the lock shared and continues to its unchanged preflight guards', () => {
    const { directory } = patched();
    try {
        // preflight.sh refuses on its first environment check (no DB_CONNECTION), before any PHP or MySQL.
        const env = { ...cleenv(), UIM_QA_ROLE: 'browser', UIM_QA_ALLOW_BROWSER_RESET: '1', UIM_UNIFIED_QA: '1', BROWSER_DB_HOST: '127.0.0.1', BROWSER_DB_PORT: '65532', BROWSER_DB_DATABASE: 'test_uim_lock_probe', DB_HOST: '127.0.0.1', DB_PORT: '65532', DB_DATABASE: 'test_uim_lock_probe' };
        const result = spawnSync('/bin/bash', [`${directory}/scripts/qa/test-browser.sh`, 'tests/browser/uat-roles.mjs'], { env, encoding: 'utf8' });
        assert.equal(result.status, 2);
        assert.match(result.stderr, /Refusing UIM QA operation: DB_CONNECTION must be mysql/);
        assert.doesNotMatch(result.stderr, /instance-wide QA lock/);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('the reviewed Q-9 shared lock patch remains on default paths; bounded A1 is exclusively isolated', () => {
    for (const name of ['test-phpunit.sh', 'test-browser.sh', 'prepare-browser-write.sh', 'prepare-browser-persistent.sh']) {
        const text = ordinaryRunnerSource(readFileSync(`${root}scripts/qa/${name}`, 'utf8'), name);
        assert.match(text, /qa-instance-lock\.py" acquire shared "\$DB_PORT"/, name);
        assert.match(text, /qa-instance-lock\.py" verify shared "\$DB_PORT"/, name);
        assert.doesNotMatch(text, /acquire exclusive/, name);
    }
    const audit = readFileSync(`${root}scripts/qa/test-security-audit.sh`, 'utf8');
    assert.match(audit, /'verify', 'exclusive', inherited\['UIM_QA_EXPECTED_PORT'\]/);
    assert.doesNotMatch(audit, /qa-instance-lock\.py" acquire exclusive/);
    const provision = readFileSync(`${root}scripts/qa/provision.sh`, 'utf8');
    assert.match(provision, /qa-instance-lock\.py" acquire exclusive "\$UIM_QA_PORT"/);
    assert.match(provision, /qa-instance-lock\.py" verify exclusive "\$UIM_QA_PORT"/);
    // preflight is a library, not a runner; it must not take a lock of its own.
    assert.doesNotMatch(readFileSync(`${root}scripts/qa/preflight.sh`, 'utf8'), /qa-instance-lock|UIM_QA_INSTANCE_LOCK/);
    const tool_ = readFileSync(tool, 'utf8');
    // Only the short-lived probe descriptor is ever unlocked; the held descriptor never is.
    assert.doesNotMatch(tool_, /os\.(unlink|remove|truncate|ftruncate|rename|replace)\(|flock\(fd, fcntl\.LOCK_UN\)|shutil/);
    assert.equal(tool_.split('fcntl.LOCK_UN').length, 2);
    assert.match(tool_, /fcntl\.flock\(probe, fcntl\.LOCK_UN\)/);
    // The reviewed Q-9 patch is historical. Current runners may add later
    // fail-closed selection checks in the same hunk, so assert its lock-only
    // additions remain present instead of requiring the old patch to apply in reverse.
    const lockPatch = readFileSync(patch, 'utf8');
    for (const [start, end] of [
        ['diff -ruN a/scripts/qa/prepare-browser-persistent.sh', 'diff -ruN a/scripts/qa/prepare-browser-write.sh'],
        ['diff -ruN a/scripts/qa/prepare-browser-write.sh', 'diff -ruN a/scripts/qa/test-browser.sh'],
        ['diff -ruN a/scripts/qa/test-browser.sh', 'diff -ruN a/scripts/qa/test-phpunit.sh'],
        ['diff -ruN a/scripts/qa/test-phpunit.sh', 'diff -ruN a/scripts/qa/test-security-audit.sh'],
        ['diff -ruN a/scripts/qa/test-security-audit.sh', 'diff -ruN a/scripts/qa/provision.sh'],
        ['diff -ruN a/scripts/qa/provision.sh', null],
    ]) {
        const section = lockPatch.slice(lockPatch.indexOf(start), end === null ? undefined : lockPatch.indexOf(end));
        const file = start.match(/^diff -ruN a\/(\S+)/)?.[1];
        assert.ok(file, start);
        const current = readFileSync(`${root}${file}`, 'utf8');
        const lines = section.split('\n');
        const added = lines.filter((line) => line.startsWith('+') && !line.startsWith('+++')).map((line) => line.slice(1));
        const removed = lines.filter((line) => line.startsWith('-') && !line.startsWith('---'));
        assert.equal(removed.length, 0, `${file}: the reviewed patch remains additions-only`);
        for (const line of added) assert.ok(current.includes(line), `${file}: reviewed lock addition missing: ${line}`);
    }
});

function cleenv() {
    return { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8', HOME: tmpdir() };
}
