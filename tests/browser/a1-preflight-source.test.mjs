// Phase 8.10 A-1: offline contract for the A-1 preflight script held in the A-1 document.
// Static checks, `bash -n`, and mocked runs that refuse before any Docker or MySQL call: a fake
// `docker` on PATH records any call, and the approved commit is never HEAD.
import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const doc = readFileSync(`${root}docs/phase8-10-a1-preflight-authorization.md`, 'utf8');
const blocks = [...doc.matchAll(/```bash\n([\s\S]*?)```/g)].map((m) => m[1]);
const script = blocks[0] ?? '';
const at = (needle) => {
    const index = script.indexOf(needle);
    assert.ok(index >= 0, `missing: ${needle}`);
    return index;
};
const ZERO = '0'.repeat(40);
const ID = 'a'.repeat(64);

const sandbox = (withEvidenceParent = true) => {
    const dir = mkdtempSync(join(tmpdir(), 'a1-contract-'));
    const home = join(dir, 'home');
    mkdirSync(withEvidenceParent ? join(home, '.local/share/uim-qa') : home, { recursive: true });
    const bin = join(dir, 'bin');
    mkdirSync(bin);
    const marker = join(dir, 'docker-called');
    writeFileSync(join(bin, 'docker'), `#!/bin/sh\necho "$@" >> '${marker}'\nexit 99\n`, { mode: 0o755 });
    const file = join(dir, 'a1-preflight.sh');
    writeFileSync(file, script, { mode: 0o600 });
    return { dir, home, bin, marker, file };
};

const run = (box, args, path) => spawnSync('/bin/bash', ['--noprofile', '--norc', box.file, ...args], {
    encoding: 'utf8',
    env: { HOME: box.home, PATH: path ?? `${box.bin}:/usr/bin:/bin`, LANG: 'C.UTF-8' },
    timeout: 20000,
});

test('A-1: the document holds exactly one script and it parses', () => {
    assert.equal(blocks.length, 1);
    assert.doesNotThrow(() => execFileSync('/bin/bash', ['-n'], { input: script }));
    assert.ok(script.startsWith('#!/bin/bash\n'));
    assert.ok(script.includes('set -euo pipefail'));
});

test('A1-04: every refusal uses one format, a code and exit status 2', () => {
    assert.ok(script.includes(`refuse() { printf 'A-1 REFUSED [%s]: %s\\n' "$1" "$2" >&2; exit 2; }`));
    assert.ok(script.includes('A1-04-unexpected-failure'));
    const calls = [...script.matchAll(/refuse ("?)([^ "]+)\1 /g)].map((m) => m[2]).filter((c) => c !== '$code');
    assert.equal(calls.length, 24);
    for (const code of calls) {
        assert.match(code, /^(A1-0[1-4]|V-[1-6]|HOST|CONTAINER|SQL|SERVER)-[a-z0-9-]+$/, code);
    }
    // No other exit path in the main shell: only refuse, the trap, and the V-1 subshell's codes.
    const exits = [...script.matchAll(/(?:^|[^a-z_(])exit (\d)/gm)].map((m) => m[1]);
    assert.deepEqual([...new Set(exits)].sort(), ['2', '3']);
    assert.equal((script.match(/exit\(4\)/g) ?? []).length, 1, 'the V-1 PHP failure code, converted by the caller');
    assert.ok(script.includes(`|| refuse V-1-connection`));
});

test('A1-03: the commit is checked first, in bash, before any repository code or Docker call', () => {
    const mismatch = at('refuse A1-03-commit-mismatch');
    const tracked = at('refuse A1-03-tracked-changes');
    const firstPhp = at('/usr/bin/php');
    const binding = at('check script-binding');
    const firstDocker = at('docker context show');
    assert.ok(mismatch < firstPhp && tracked < firstPhp, 'no repository PHP before the commit check');
    assert.ok(tracked < binding && binding < firstDocker);
    assert.ok(script.includes('[[ "$HEAD" == "$APPROVED" ]]'));
    assert.ok(script.includes('git status --porcelain --untracked-files=no'));
    assert.ok(script.includes('git show "$APPROVED:$DOC"'));
    assert.equal(script.includes('git rev-parse HEAD)" ]] ||'), false);
    assert.equal(/APPROVED=.*HEAD/.test(script.split('\n').find((l) => l.startsWith('APPROVED=')) ?? ''), false, 'HEAD is never taken as the approval');
});

test('A1-02: the Docker context and daemon are verified before any other Docker call', () => {
    const context = at('check docker-context');
    const daemon = at('check docker-daemon');
    const inspect = at('"${DOCKER[@]}" inspect');
    assert.ok(context < daemon && daemon < inspect);
    const before = script.slice(0, context);
    assert.equal(/docker (info|inspect|exec|port|network|volume|ps)/.test(before), false, 'only local context reads before the check');
    for (const name of ['DOCKER_HOST', 'DOCKER_CONTEXT', 'DOCKER_CONFIG', 'DOCKER_CERT_PATH', 'DOCKER_TLS', 'DOCKER_TLS_VERIFY']) {
        assert.ok(script.includes(name), name);
    }
    assert.ok(script.includes('DOCKER=(docker --context default)'));
    const after = script.slice(context);
    assert.equal(/\n[^#\n]*(?<!\$\{DOCKER\[@\]\}" )(?<!context )\bdocker (info|inspect|exec|port|network|volume)/.test(after), false, 'every later call goes through the pinned context');
    for (const forbidden of ['docker start', 'docker stop', 'docker run', 'docker rm', 'docker restart', 'docker update', 'docker create', '" start', '" stop']) {
        assert.equal(script.includes(forbidden), false, forbidden);
    }
});

test('A1-01: both schema views are evaluated and the credential is used last', () => {
    const stopped = at('refuse CONTAINER-stopped');
    const listener = at('refuse HOST-listener');
    const firstRoot = at('ROW="$(admin_ro');
    const schemas = at('check schemas "$V6"');
    const credentials = at('. "$SECRETS/credentials.env"');
    const view = at('check account-schemas uim_qa_phpunit');
    assert.ok(stopped < firstRoot && listener < firstRoot);
    assert.ok(firstRoot < schemas && schemas < credentials && credentials < view);
    assert.ok(script.includes('scripts/qa/preflight.sh >&2'), 'the shared single-schema guard runs unchanged');
    assert.equal(script.includes('SET SESSION'), false);
    assert.ok(script.includes('--raw'));
});

test('mocked: usage and format refusals happen before anything else', () => {
    const box = sandbox();
    try {
        for (const [args, code] of [[[], 'A1-04-usage'], [['abc', ID], 'A1-03-commit-format'], [[ZERO, 'xyz'], 'A1-04-usage'], [[ZERO.toUpperCase().replace(/0/g, 'A'), ID], 'A1-03-commit-format']]) {
            const result = run(box, args);
            assert.equal(result.status, 2, args.join(' '));
            assert.match(result.stderr, new RegExp(`^A-1 REFUSED \\[${code}\\]: `, 'm'), args.join(' '));
        }
        assert.equal(existsSync(box.marker), false, 'docker was never called');
    } finally {
        rmSync(box.dir, { recursive: true, force: true });
    }
});

test('mocked: an unapproved commit refuses before Docker, and the refusal is in the evidence', () => {
    const box = sandbox();
    try {
        const result = run(box, [ZERO, ID]);
        assert.equal(result.status, 2);
        assert.match(result.stdout + result.stderr, /A-1 REFUSED \[A1-03-commit-mismatch\]: HEAD is not the owner-approved commit/);
        assert.equal(existsSync(box.marker), false, 'docker was never called');
        const evidence = execFileSync('/bin/sh', ['-c', `cat "${box.home}"/.local/share/uim-qa/a1-*/a1.txt`], { encoding: 'utf8' });
        assert.match(evidence, /A1-03-commit-mismatch/);
        assert.match(evidence, /approved=0{40} head=[0-9a-f]{40}/);
    } finally {
        rmSync(box.dir, { recursive: true, force: true });
    }
});

test('mocked: a missing evidence folder and an unexpected failure use the same format', () => {
    const noParent = sandbox(false);
    try {
        const result = run(noParent, [ZERO, ID]);
        assert.equal(result.status, 2);
        assert.match(result.stderr, /A-1 REFUSED \[A1-04-evidence\]/);
    } finally {
        rmSync(noParent.dir, { recursive: true, force: true });
    }
    // Without git on PATH, `git rev-parse` fails: reported as A1-04-unexpected-failure, exit 2.
    const box = sandbox();
    try {
        for (const tool of ['readlink', 'date', 'mkdir', 'tee', 'cat']) {
            symlinkSync(`/usr/bin/${tool}`, join(box.bin, tool));
        }
        const result = run(box, [ZERO, ID], box.bin);
        assert.equal(result.status, 2);
        assert.match(result.stdout + result.stderr, /A-1 REFUSED \[A1-04-unexpected-failure\]: a command failed \(exit 127\)/);
        assert.equal(existsSync(box.marker), false, 'docker was never called');
    } finally {
        rmSync(box.dir, { recursive: true, force: true });
    }
});
