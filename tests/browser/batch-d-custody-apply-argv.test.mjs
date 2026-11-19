// Phase 8.10 E0 correction: offline regression for the custody/preservation apply-mode
// command dispatcher. The defect was `run()` shifting the command name away before executing
// `"$@"`, so `run groupadd --system ...` executed `--system ...`. These tests exercise the
// real scripts in apply mode against mocked privileged commands; no host account, ownership,
// permission, database, Docker or real witness document is touched.
import test from 'node:test';
import assert from 'node:assert/strict';
import {
    chmodSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync,
} from 'node:fs';
import { execFileSync, spawnSync } from 'node:child_process';
import { homedir } from 'node:os';
import { join } from 'node:path';

const root = new URL('../../', import.meta.url).pathname;
const custodyScript = `${root}scripts/qa/prepare-batch-d-custody.sh`;
const preserveScript = `${root}scripts/qa/preserve-batch-d-witness.sh`;

const writeMock = (bin, name, body) => {
    const path = join(bin, name);
    writeFileSync(path, `#!/bin/bash\nset -euo pipefail\n${body}\n`);
    chmodSync(path, 0o755);
};

const makeHarness = ({ realInstall = false } = {}) => {
    const dir = mkdtempSync(join(homedir(), 'uim-custody-apply-'));
    const bin = join(dir, 'bin');
    const state = join(dir, 'state');
    mkdirSync(bin);
    mkdirSync(state);
    const log = join(dir, 'argv.log');
    writeFileSync(log, '');

    writeMock(bin, 'id', [
        'if [[ "${1:-}" == "-u" ]]; then echo 0; exit 0; fi',
        'exec /usr/bin/id "$@"',
    ].join('\n'));
    writeMock(bin, 'getent', [
        'if [[ "${1:-}" == "passwd" && "${2:-}" == "uimqahead" ]]; then',
        '  if [[ -e "$UIM_QA_TEST_STATE/user" ]]; then',
        "    printf '%s\\n' 'uimqahead:x:1500:1500::/var/lib/uim-qa:/usr/sbin/nologin'",
        '    exit 0',
        '  fi',
        '  exit 2',
        'fi',
        'if [[ "${1:-}" == "group" && "${2:-}" == "uimqahead" ]]; then',
        '  if [[ -e "$UIM_QA_TEST_STATE/group" ]]; then',
        "    printf '%s\\n' 'uimqahead:x:1500:'",
        '    exit 0',
        '  fi',
        '  exit 2',
        'fi',
        'exec /usr/bin/getent "$@"',
    ].join('\n'));
    writeMock(bin, 'groupadd', [
        "printf 'groupadd|%s\\n' \"$*\" >> \"$UIM_QA_TEST_LOG\"",
        ': > "$UIM_QA_TEST_STATE/group"',
    ].join('\n'));
    writeMock(bin, 'useradd', [
        "printf 'useradd|%s\\n' \"$*\" >> \"$UIM_QA_TEST_LOG\"",
        ': > "$UIM_QA_TEST_STATE/user"',
    ].join('\n'));
    writeMock(bin, 'install', [
        "printf 'install|%s\\n' \"$*\" >> \"$UIM_QA_TEST_LOG\"",
        ...(realInstall ? ['exec /usr/bin/install "$@"'] : []),
    ].join('\n'));
    writeMock(bin, 'runuser', "printf 'runuser|%s\\n' \"$*\" >> \"$UIM_QA_TEST_LOG\"");
    writeMock(bin, 'chown', "printf 'chown|%s\\n' \"$*\" >> \"$UIM_QA_TEST_LOG\"");
    writeMock(bin, 'chmod', "printf 'chmod|%s\\n' \"$*\" >> \"$UIM_QA_TEST_LOG\"");

    return { dir, bin, state, log };
};

// The scripts pin PATH to /usr/bin:/bin. The harness rewrites only that literal line so the
// mocks are found; every other byte, including all validation and ownership checks, is the
// real script under test.
const withMockPath = (source, harness) => {
    const text = readFileSync(source, 'utf8');
    const marker = 'PATH=/usr/bin:/bin';
    assert.equal(text.split(marker).length, 2, `exactly one PATH pin in ${source}`);
    const copy = join(harness.dir, 'script.sh');
    writeFileSync(copy, text.replace(marker, `PATH="${harness.bin}:/usr/bin:/bin"`));
    chmodSync(copy, 0o755);
    return copy;
};

const runApply = (script, harness, args) => spawnSync('/bin/bash', ['-p', script, '--apply', ...args], {
    cwd: root,
    encoding: 'utf8',
    env: {
        ...process.env,
        PATH: '/usr/bin:/bin',
        UIM_QA_TEST_LOG: harness.log,
        UIM_QA_TEST_STATE: harness.state,
    },
});

const logText = (harness) => readFileSync(harness.log, 'utf8');

test('both scripts dispatch the captured command, not the shifted argument list', () => {
    for (const source of [custodyScript, preserveScript]) {
        const text = readFileSync(source, 'utf8');
        const body = text.match(/run\(\) \{([\s\S]*?)\n\}/)?.[1];
        assert.ok(body, `run() found in ${source}`);
        assert.match(body, /local cmd="\$1"/, `${source} captures the command`);
        assert.match(body, /"\$cmd" "\$@"/, `${source} executes the captured command`);
        assert.doesNotMatch(body, /if \(\( APPLY \)\); then "\$@"; fi/, `${source} must not execute only the shifted args`);
        assert.doesNotMatch(body, /shift \|\| true/, `${source} must not discard the command name`);
    }
});

test('custody --apply passes real argv to groupadd, useradd, install and runuser', () => {
    const harness = makeHarness();
    try {
        const script = withMockPath(custodyScript, harness);
        const base = join('/var/lib', `uim-qa-apply-test-${process.pid}-${Date.now()}`);
        const result = runApply(script, harness, ['--base-dir', base]);
        assert.equal(result.status, 0, `${result.stdout}\n${result.stderr}`);
        assert.doesNotMatch(`${result.stdout}${result.stderr}`, /--system: command not found|-d: command not found/);

        const log = logText(harness);
        assert.match(log, /^groupadd\|--system uimqahead$/m);
        assert.match(log, /^useradd\|--system --gid uimqahead --home-dir \/var\/lib\/uim-qa-apply-test-[^ ]+ --no-create-home --shell \/usr\/sbin\/nologin uimqahead$/m);
        assert.match(log, /^install\|-d -o root -g root -m 0755 \/var\/lib\/uim-qa-apply-test-[^ ]+$/m);
        assert.match(log, /^install\|-d -o uimqahead -g uimqahead -m 0755 \/var\/lib\/uim-qa-apply-test-[^ ]+\/batch-d-heads$/m);
        assert.match(log, /^install\|-d -o uimqahead -g uimqahead -m 0700 \/var\/lib\/uim-qa-apply-test-[^ ]+\/batch-d-accepted-digests$/m);
        assert.match(log, /^install\|-d -o uimqahead -g uimqahead -m 0700 \/var\/lib\/uim-qa-apply-test-[^ ]+\/batch-d-witness-evidence$/m);
        assert.match(log, /^install\|-d -o uimqahead -g uimqahead -m 0700 \/var\/lib\/uim-qa-apply-test-[^ ]+\/private$/m);
        assert.match(log, /^install\|-o uimqahead -g uimqahead -m 0644 \/dev\/null \/var\/lib\/uim-qa-apply-test-[^ ]+\/batch-d-heads\/heads\.jsonl$/m);
        assert.match(log, /^runuser\|-u joed -- test -r \/var\/lib\/uim-qa-apply-test-[^ ]+\/batch-d-heads$/m);
        assert.match(log, /^runuser\|-u joed -- test ! -w \/var\/lib\/uim-qa-apply-test-[^ ]+\/batch-d-heads\/heads\.jsonl$/m);
        assert.match(result.stdout, /UIM_QA_BATCHD_HEAD_OWNER_UID=1500/);
    } finally {
        rmSync(harness.dir, { recursive: true, force: true });
    }
});

test('preservation --apply dispatches install with real argv and preserves documents', () => {
    const harness = makeHarness({ realInstall: true });
    try {
        const script = withMockPath(preserveScript, harness);
        const base = join(harness.dir, 'base');
        const source = join(harness.dir, 'source');
        const witness = join(base, 'batch-d-witness-evidence');
        mkdirSync(source, { recursive: true, mode: 0o700 });
        mkdirSync(witness, { recursive: true, mode: 0o700 });
        chmodSync(witness, 0o700);
        const runUuid = '11111111-1111-4111-8111-111111111111';
        writeFileSync(join(source, 'result.json'), JSON.stringify({
            format: 'uim-qa3316-batchd-result-v1', case: 1, attempt: 'c01',
            schema: 'test_uim_qa3316_batchd_c01', run_uuid: runUuid,
            source_sha256: 'a'.repeat(64), head_before: `${'b'.repeat(32)}:0:${'c'.repeat(64)}`,
            head_after: `${'b'.repeat(32)}:1:${'d'.repeat(64)}`, exit_status: 0,
            finished_at: '2026-11-18T00:00:00Z', witness: 'pending',
        }));
        writeFileSync(join(source, 'witness-handoff.json'), '{"format":"synthetic"}\n');

        const user = execFileSync('id', ['-un'], { encoding: 'utf8' }).trim();
        const group = execFileSync('id', ['-gn'], { encoding: 'utf8' }).trim();
        const result = runApply(script, harness, [
            '--source-dir', source, '--base-dir', base,
            '--owner-user', user, '--owner-group', group,
        ]);
        assert.equal(result.status, 0, `${result.stdout}\n${result.stderr}`);
        assert.doesNotMatch(`${result.stdout}${result.stderr}`, /-d: command not found/);

        const target = join(witness, `case-1-attempt-c01-${runUuid}`);
        assert.match(logText(harness), new RegExp(`^install\\|-d -o ${user} -g ${group} -m 0700 ${target.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`, 'm'));
        assert.ok(existsSync(join(target, 'result.json')));
        assert.ok(existsSync(join(target, 'manifest.json')));
    } finally {
        rmSync(harness.dir, { recursive: true, force: true });
    }
});
