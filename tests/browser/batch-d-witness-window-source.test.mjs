// Phase 8.10 E0: offline contract for the prepared Batch D witness window (R-E0-2) and its
// owner-only preservation path (R-E0-4). Reads text and lints the private template; never
// opens a database, Docker, witness session or case.
import test from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const root = new URL('../../', import.meta.url).pathname;
const witness = readFileSync(`${root}scripts/qa/qa3316-batch-d-witness.php`, 'utf8');
const doc = readFileSync(`${root}docs/phase8-10-batch-d-witness-window.md`, 'utf8');
const custody = readFileSync(`${root}scripts/qa/prepare-batch-d-custody.sh`, 'utf8');
const clean = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };

const template = () => {
    const first = doc.indexOf('```php\n');
    const second = doc.indexOf('```php\n', first + 1);
    assert.ok(second > first, 'the private template block is present');
    const start = second + '```php\n'.length;
    const end = doc.indexOf('\n```', start);
    assert.ok(end > start, 'the private template block is closed');
    return doc.slice(start, end) + '\n';
};

test('the witness class exposes only the caller-supplied PDO adapter and still refuses connect()', () => {
    assert.match(witness, /public static function pdoQuery\(PDO \$pdo\): Closure/);
    assert.match(witness, /public static function connect\(\): never/);
    assert.match(witness, /Batch D witness collection is disabled/);
    assert.doesNotMatch(witness, /new PDO|mysqli|fopen\(|file_put_contents/);
});

test('the window procedure names the owner context, handoff, custody and stop conditions', () => {
    for (const needle of ['uimqahead', 'uim_qa3316_batchd_ro', '/var/lib/uim-qa/private',
        '/var/lib/uim-qa/batch-d-witness-evidence', 'R-E0-2', 'R-E0-4', 'Q-14', 'Q-15',
        'never overwrite', 'do not kill', 'NOT VERIFIED']) {
        assert.ok(doc.includes(needle), needle);
    }
    assert.match(doc, /connect\(\).*still refuses/);
    assert.match(doc, /sudo \/bin\/bash -p scripts\/qa\/prepare-batch-d-custody\.sh --apply/);
    assert.match(doc, /sudo \/bin\/bash -p scripts\/qa\/preserve-batch-d-witness\.sh/);
});

test('the private template is syntactically valid PHP and keeps its write-once output', () => {
    const directory = mkdtempSync(join(tmpdir(), 'uim-qa-witness-template-'));
    try {
        const path = join(directory, 'window.php');
        writeFileSync(path, template());
        execFileSync('/usr/bin/php', ['-l', path], { env: clean, stdio: 'pipe' });
        const source = readFileSync(path, 'utf8');
        assert.match(source, /Qa3316BatchDWitness::pdoQuery/);
        assert.match(source, /fopen\(\$handoff\['output_path'\], 'x'\)/);
        assert.match(source, /posix_geteuid\(\) === 0/);
        assert.match(source, /UIM_QA_RUNNER_USER/);
        assert.doesNotMatch(source, /curl|wget|shell_exec|proc_open|mysqli/);
    } finally {
        rmSync(directory, { recursive: true, force: true });
    }
});

test('custody preparation creates the private handoff and witness evidence directories', () => {
    assert.match(custody, /WITNESS_DIR=.*batch-d-witness-evidence/);
    assert.match(custody, /PRIVATE_DIR=.*\/private/);
    assert.match(custody, /witness evidence directory must be owner-only 0700/);
    assert.match(custody, /private handoff directory must be owner-only 0700/);
    assert.match(custody, /runuser -u .* -- test ! -r "\$WITNESS_DIR"/);
    assert.match(custody, /runuser -u .* -- test ! -r "\$PRIVATE_DIR"/);
});
