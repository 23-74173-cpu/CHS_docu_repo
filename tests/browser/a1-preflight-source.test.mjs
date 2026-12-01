// Phase 8.10 A-1: offline contract for the A-1 preflight script held in the A-1 document.
// Static checks, `bash -n`, and mocked runs that refuse before any Docker or MySQL call: a fake
// `docker` on PATH records any call, and the approved commit is never HEAD.
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { execFileSync, spawnSync } from 'node:child_process';
import { chmodSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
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
    const dir = mkdtempSync(join('/tmp/opencode', 'a1-contract-'));
    const home = join(dir, 'home');
    mkdirSync(withEvidenceParent ? join(home, '.local/share/uim-qa') : home, { recursive: true });
    if (withEvidenceParent) chmodSync(join(home, '.local/share/uim-qa'), 0o700);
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
    assert.equal(calls.length, 22, 'evidence failures and the stage-2 guard own their coded refusals in isolated Python');
    for (const code of calls) {
        assert.match(code, /^(A1-0[1-5]|V-[1-6]|HOST|CONTAINER|SQL|SERVER)-[a-z0-9-]+$/, code);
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
    for (const [args, code] of [[[], 'A1-04-usage'], [['abc', ID], 'A1-03-commit-format'], [[ZERO, 'xyz'], 'A1-04-usage'], [[ZERO.toUpperCase().replace(/0/g, 'A'), ID], 'A1-03-commit-format']]) {
        const box = sandbox();
        try {
            const result = run(box, args);
            assert.equal(result.status, 2, args.join(' '));
            assert.match(result.stderr, new RegExp(`^A-1 REFUSED \\[${code}\\]: `, 'm'), args.join(' '));
            assert.equal(existsSync(box.marker), false, 'docker was never called');
        } finally {
            rmSync(box.dir, { recursive: true, force: true });
        }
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
        assert.match(result.stderr, /A-1 REFUSED \[A1-05-evidence-incomplete\]/);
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

test('A1-05: the foreground recorder exclusively owns success after checked finalization', () => {
    assert.equal(script.includes('exec > >(tee'), false);
    assert.ok(script.includes('exec /usr/bin/python3 -I - "$0" "$@"'));
    assert.ok(script.includes('shopt -s execfail'));
    assert.ok(script.includes('A1-05-recorder-startup'));
    const python = script.split("<<'A1_RECORDER_PY'")[1].split('\n').slice(1).join('\n').split('\nA1_RECORDER_PY')[0];
    assert.ok(python.indexOf('verify_log(log,') < python.indexOf("finish(directory, 'checks-passed'"));
    assert.ok(python.indexOf("finish(directory, 'checks-passed'") < python.indexOf("print('A-1 READ-ONLY CHECKS COMPLETE"));
    assert.equal(script.split('\n# A1_BODY\n')[1].includes('READ-ONLY CHECKS COMPLETE'), false);
    assert.ok(python.includes('os.O_EXCL | os.O_NOFOLLOW'));
    assert.ok(python.includes('child.wait(timeout=5)'));
    const owner = readFileSync(`${root}docs/phase8-10-a1-owner-review.md`, 'utf8');
    assert.equal([...owner.matchAll(/```bash\n([\s\S]*?)```/g)][0][1], script);
    const digest = execFileSync('/usr/bin/sha256sum', { input: script, encoding: 'utf8' }).split(' ')[0];
    assert.ok(owner.includes(`is \`${digest}\``), 'owner review pins the current full script digest');
});

test('historical A-1/A-2 snapshots stay pinned; current arming retains the reviewed gated boot', () => {
    // Later authorized A-5/D-1 changes must not be mistaken for changes to the
    // original accepted snapshots. Inspect Git objects, never rerun those steps.
    const snapshot = (commit, path) => execFileSync('git', ['show', `${commit}:${path}`], { cwd: root, encoding: 'utf8', env: { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' } });
    const source = path => snapshot('9edae4cb2f632648c7da0ea615beb41d5871df2d', path);
    assert.ok(doc.includes('| A-1 | The §3 script, once | | | | | |'));
    const owner = source('docs/phase8-10-a1-owner-review.md');
    assert.match(owner, /\| A-1 \| Run the §2 script once \| \| `[0-9a-f]{64}` \| \| \| \| \|/);
    assert.ok(owner.includes('| Start container | Start `uim-mysql-qa-3316-20261111` only, if found stopped | | n/a | | | | |'));
    assert.ok(source('scripts/qa/qa3316-batch-d-arming.php').includes('public const ARMED = false;'));
    assert.match(source('tests/Feature/BatchDProtectedActionsTest.php'), /public function createApplication\(\): Application\s*\{\s*throw new/);
    // Source-state assertions only; this does not authorize A-2 or any runner.
    const sha256 = (bytes) => createHash('sha256').update(bytes).digest('hex');
    assert.equal(sha256(readFileSync(`${root}docs/patches/phase8-10-batch-a-3316-port-allowlist.patch`)), '48093c416c0c02efb15f70e7257ada3efd17e12f4d13969751890fbcd83614cd', 'A-2 artifact must match the reviewed patch');
    const a2ExpectedPostState = {
        'scripts/qa/security-audit-console.php': '744de18bb67b2992b4a559af46e6a754807892512e1fa8cede9d1be0ecc73d08',
        'tests/browser/security-audit-3316-guards.test.mjs': '5b4c4831ea1d88e7e8f3fa81df6d93b218699e636660f7189977a0e4a326c285',
        'tests/browser/security-audit-qa-source.test.mjs': '40cb099be04c12fdbe1e3c897cc149e87137649284a166f3422302f21c21b11c',
        'tests/browser/security-audit-3316-target.test.mjs': 'f53017c3b4bcda2f856d641ae58e3e87e393e2cfb31bcf7f7078b6d5540f496c',
        'tests/Unit/Qa3316AuditProfileTest.php': '0e19703a6b0bc8a11010eb8337c755ee5632e8428756ff91466c17866c7794b9',
        'tests/browser/audit-evidence-vault-source.test.mjs': '89e2731bcce90fd80fb680f6ec7f28cf257a2dd0f3f9e99787a8a8668f1ce8cc',
    };
    for (const [path, digest] of Object.entries(a2ExpectedPostState)) {
        assert.equal(sha256(snapshot('996980701f3c6ce6cff8cc1383ae9cc9ee57f63e', path)), digest, `exact historical A-2 post-state required: ${path}`);
    }
    for (const name of ['batch-a-evidence-vault', 'batch-d-arming', 'instance-lock-runners']) {
        const patch = source(`docs/patches/phase8-10-${name}.patch`);
        let file = null;
        let before = [];
        let active = false;
        const check = () => {
            if (active && before.length) assert.ok(source(file).includes(before.join('\n') + '\n'), `${name}: original hunk still present in ${file}`);
        };
        for (const line of patch.split('\n')) {
            if (line.startsWith('--- a/')) {
                check(); active = false; before = []; file = line.slice(6);
            } else if (line.startsWith('@@ ')) {
                check(); active = true; before = [];
            } else if (active && (line.startsWith(' ') || line.startsWith('-'))) {
                before.push(line.slice(1));
            } else if (line.startsWith('diff ') || line.startsWith('index ')) {
                check(); active = false; before = [];
            }
        }
        check();
    }
    const currentArming = readFileSync(`${root}scripts/qa/qa3316-batch-d-arming.php`, 'utf8');
    const currentFeature = readFileSync(`${root}tests/Feature/BatchDProtectedActionsTest.php`, 'utf8');
    assert.match(currentArming, /public const ARMED = true;/);
    assert.match(currentFeature, /return \\Qa3316BatchDArming::application\(\);/);
    assert.match(currentArming, /Qa3316BatchD::assertApproval/);
    assert.match(currentArming, /Qa3316BatchD::assertSourceDigest/);
    assert.match(currentArming, /Qa3316BatchDHeadCustody::assertApprovedHead/);
    assert.match(currentArming, /self::assertHeldLock\(self::descriptor\('UIM_QA_INSTANCE_LOCK_FD'\)/);
    const createApplication = currentFeature.slice(
        currentFeature.indexOf('public function createApplication()'),
        currentFeature.indexOf('private function assertFunctionalAcceptanceRunner()'),
    );
    assert.match(createApplication, /\$functional = getenv\('UIM_QA_BATCHD_FUNCTIONAL'\)/);
    assert.ok(createApplication.indexOf('$this->assertFunctionalAcceptanceRunner()') < createApplication.indexOf('parent::createApplication()'));
    assert.match(createApplication, /return \\Qa3316BatchDArming::application\(\)/);
});

test('A1-05: interpreter startup failure is a standardized exit-2 refusal without body execution', () => {
    const bootstrap = script.split('\n# A1_BODY\n')[0].replace('exec /usr/bin/python3', 'exec /nonexistent/a1-recorder-python');
    const result = spawnSync('/bin/bash', ['--noprofile', '--norc'], { input: bootstrap + '\necho BODY-MUST-NOT-RUN\n', encoding: 'utf8' });
    assert.equal(result.status, 2);
    assert.match(result.stderr, /A-1 REFUSED \[A1-05-recorder-startup\]: /);
    assert.equal((result.stdout + result.stderr).includes('BODY-MUST-NOT-RUN'), false);
});

test('V-1: a refusing preflight stops the query even in the caller OR-list', () => {
    const start = script.indexOf('V1_OUT="$(');
    const end = script.indexOf('printf \'%s\\n\' "$V1_OUT"', start);
    let fragment = script.slice(start, end);
    assert.ok(fragment.includes('scripts/qa/preflight.sh >&2 || exit 3'));
    // Replace just the credential source and the preflight with harmless fixture commands.
    fragment = fragment.replace('set -a; . "$SECRETS/credentials.env" || exit 3; set +a', 'DB_HOST=127.0.0.1 DB_PORT=3316 UIM_QA_PHPUNIT_DB=test_uim_qa3316_phpunit UIM_QA_PHPUNIT_USERNAME=uim_qa_phpunit UIM_QA_PHPUNIT_PASSWORD=synthetic-fixture-value');
    fragment = fragment.replace('scripts/qa/preflight.sh >&2 || exit 3', '(echo fixture-preflight-refused >&2; exit 17) || exit 3');
    fragment = fragment.replace(/V1_SQL="\$V1_SQL" VIEW_SQL="\$VIEW_SQL" \/usr\/bin\/php[\s\S]*?exit\(4\); }'/, 'echo QUERY-MUST-NOT-RUN');
    const result = spawnSync('/bin/bash', ['--noprofile', '--norc', '-c', `set -euo pipefail\nrefuse() { echo "A-1 REFUSED [$1]: fixture" >&2; exit 2; }\n${fragment}`], { encoding: 'utf8' });
    assert.equal(result.status, 2);
    assert.match(result.stderr, /fixture-preflight-refused/);
    assert.match(result.stderr, /A-1 REFUSED \[V-1-connection\]/);
    assert.equal((result.stdout + result.stderr).includes('QUERY-MUST-NOT-RUN'), false);
});
