// Phase 8.10 E0: offline contract for owner-controlled Batch D witness preservation.
// Reads text and runs only a dry run against a synthetic staging directory; never a database,
// Docker, root action or real witness document.
import test from 'node:test';
import assert from 'node:assert/strict';
import { chmodSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { homedir } from 'node:os';
import { join } from 'node:path';

const root = new URL('../../', import.meta.url).pathname;
const script = readFileSync(`${root}scripts/qa/preserve-batch-d-witness.sh`, 'utf8');
const clean = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };

const fixture = () => {
    const directory = mkdtempSync(join(homedir(), 'uim-qa-preserve-test-'));
    const source = join(directory, 'source');
    const base = join(directory, 'base');
    mkdirSync(source, { recursive: true, mode: 0o700 });
    mkdirSync(join(base, 'batch-d-witness-evidence'), { recursive: true, mode: 0o700 });
    chmodSync(join(base, 'batch-d-witness-evidence'), 0o700);
    writeFileSync(join(source, 'result.json'), JSON.stringify({
        format: 'uim-qa3316-batchd-result-v1', case: 1, attempt: 'c01',
        schema: 'test_uim_qa3316_batchd_c01', run_uuid: '11111111-1111-4111-8111-111111111111',
        source_sha256: 'a'.repeat(64), head_before: 'b'.repeat(32) + ':0:' + 'c'.repeat(64),
        head_after: 'b'.repeat(32) + ':1:' + 'd'.repeat(64), exit_status: 0,
        finished_at: '2026-11-18T00:00:00Z', witness: 'pending',
    }));
    for (const name of ['witness-handoff.json', 'baseline.json', 'probe.json', 'observation.json']) {
        writeFileSync(join(source, name), '{"format":"synthetic"}\n');
    }
    return { directory, source, base };
};

const run = (args) => execFileSync('/bin/bash', ['-p', `${root}scripts/qa/preserve-batch-d-witness.sh`, ...args], {
    cwd: root, encoding: 'utf8', env: clean, stdio: 'pipe',
});

test('preservation is a bash -p, dry-run-first, root-only owner action', () => {
    assert.match(script, /^#!\/bin\/bash -p/m);
    assert.match(script, /APPLY=0/);
    assert.match(script, /--apply/);
    assert.match(script, /--dry-run/);
    assert.match(script, /--apply requires root/);
    assert.match(script, /set -C/);
    assert.match(script, /umask 077/);
    assert.match(script, /batch-d-witness-evidence/);
    assert.match(script, /sha256sum/);
    assert.match(script, /manifest\.json/);
    assert.match(script, /case-\$\{CASE\}-attempt-\$\{ATTEMPT\}-\$\{RUN_UUID\}/);
    assert.doesNotMatch(script, /\bmysql\b|\bdocker\b|DB_PASSWORD|APP_KEY|curl|wget|\brm\b|truncate/);
});

test('preservation validates the result binding and every source document', () => {
    assert.match(script, /invalid case/);
    assert.match(script, /invalid attempt/);
    assert.match(script, /invalid run_uuid/);
    assert.match(script, /invalid schema/);
    assert.match(script, /must be a single-link regular file/);
    assert.match(script, /larger than 16 MiB/);
    assert.match(script, /no witness documents are present/);
    assert.match(script, /destination already exists; accepted evidence is never overwritten/);
});

test('preservation dry run writes nothing and reports present and missing documents', () => {
    const { directory, source, base } = fixture();
    try {
        const output = run(['--source-dir', source, '--base-dir', base,
            '--owner-user', execFileSync('id', ['-un'], { encoding: 'utf8', env: clean }).trim(),
            '--owner-group', execFileSync('id', ['-gn'], { encoding: 'utf8', env: clean }).trim(), '--dry-run']);
        assert.match(output, /dry-run/);
        assert.match(output, /present=result\.json witness-handoff\.json baseline\.json probe\.json observation\.json/);
        assert.match(output, /missing=contract\.json evidence\.json/);
        assert.ok(!existsSync(join(base, 'batch-d-witness-evidence',
            'case-1-attempt-c01-11111111-1111-4111-8111-111111111111')));
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('preservation refuses --apply for a non-root caller', () => {
    if (process.getuid() === 0) return;
    const { directory, source, base } = fixture();
    try {
        assert.throws(() => run(['--source-dir', source, '--base-dir', base,
            '--owner-user', execFileSync('id', ['-un'], { encoding: 'utf8', env: clean }).trim(),
            '--owner-group', execFileSync('id', ['-gn'], { encoding: 'utf8', env: clean }).trim(), '--apply']),
        (error) => error.status === 2 && /--apply requires root/.test(`${error.stdout}${error.stderr}`));
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('the script is syntactically valid shell', () => {
    execFileSync('/bin/bash', ['-n', `${root}scripts/qa/preserve-batch-d-witness.sh`], { env: clean, stdio: 'pipe' });
});
