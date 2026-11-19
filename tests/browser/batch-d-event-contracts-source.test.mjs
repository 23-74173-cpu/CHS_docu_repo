// Phase 8.10 E0: offline contract for the prepared Batch D event-contract manifest and
// generator. Reads text and runs the generator against synthetic bindings; never a database,
// Docker, witness collection or case.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const root = new URL('../../', import.meta.url).pathname;
const manifestPath = `${root}scripts/qa/qa3316-batch-d-event-contracts.json`;
const generatorPath = `${root}scripts/qa/qa3316-batch-d-contract.php`;
const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
const generator = readFileSync(generatorPath, 'utf8');
const clean = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };
const source = 'a'.repeat(64);
const approval = 'UIM-QA-E0-TEST-01';

const generate = (args) => execFileSync('/usr/bin/php', ['-n', generatorPath, ...args], {
    cwd: root, encoding: 'utf8', env: clean, stdio: 'pipe',
});

const expectedCases = [1, 2, 3, 4, 5, 6, 9, 10, 11, 12, 13, 15, 38, 39, 40, 41, 42, 43, 44, 45, 47];

test('the manifest covers exactly the cases with positive audit-event acceptance assertions', () => {
    assert.equal(manifest.format, 'uim-qa3316-batchd-event-contract-manifest-v1');
    assert.deepEqual(Object.keys(manifest.cases).map(Number).sort((a, b) => a - b), expectedCases);
    for (const [caseNumber, entry] of Object.entries(manifest.cases)) {
        assert.deepEqual(Object.keys(entry), ['method', 'closed', 'basis', 'events'], caseNumber);
        assert.equal(typeof entry.method, 'string', caseNumber);
        assert.equal(typeof entry.closed, 'boolean', caseNumber);
        assert.equal(typeof entry.basis, 'string', caseNumber);
        assert.ok(entry.events.length > 0, caseNumber);
        const pairs = new Set();
        for (const event of entry.events) {
            assert.deepEqual(Object.keys(event), ['action', 'outcome', 'count'], caseNumber);
            assert.match(event.action, /^[a-z][a-z0-9_.]{0,63}$/);
            assert.ok(['success', 'denied', 'failure'].includes(event.outcome), caseNumber);
            assert.ok(Number.isInteger(event.count) && event.count >= 0 && event.count <= 1000, caseNumber);
            const pair = `${event.action} ${event.outcome}`;
            assert.ok(!pairs.has(pair), `${caseNumber}: duplicate ${pair}`);
            pairs.add(pair);
        }
    }
    const noContract = [];
    for (let i = 1; i <= 51; i++) if (!manifest.cases[String(i)]) noContract.push(i);
    assert.deepEqual(noContract, [7, 8, 14, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 46, 48, 49, 50, 51]);
});

test('the generator binds the exact case, attempt, schema, source and approval', () => {
    assert.match(generator, /Qa3316BatchDWitness::assertContract/);
    assert.match(generator, /test_uim_qa3316_batchd_c/);
    assert.match(generator, /preg_match\('\/\\A\[a-f0-9\]\{64\}\\z\/D'/);
    assert.match(generator, /fopen\(\$values\['out'\], 'x'\)/);
    assert.match(generator, /Refusing to overwrite an existing contract file/);
    assert.doesNotMatch(generator, /\bPDO\b|mysqli|DB_PASSWORD|APP_KEY|curl|wget|\bmysql\b|\bdocker\b/);
});

test('case 1 emits a closed one-denial contract', () => {
    const contract = JSON.parse(generate([
        '--case=1', '--attempt=c01', '--schema=test_uim_qa3316_batchd_c01',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.deepEqual(Object.keys(contract), ['format', 'case', 'attempt', 'schema', 'source_sha256', 'approval_id', 'closed', 'events']);
    assert.equal(contract.format, 'uim-qa3316-batchd-event-contract-v1');
    assert.equal(contract.case, 1);
    assert.equal(contract.closed, true);
    assert.deepEqual(contract.events, [{ action: 'membership.changed', outcome: 'denied', count: 1 }]);
});

test('case 45 emits the two-actor change and revoke contract', () => {
    const contract = JSON.parse(generate([
        '--case=45', '--attempt=c45', '--schema=test_uim_qa3316_batchd_c45',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.equal(contract.closed, true);
    assert.deepEqual(contract.events, [
        { action: 'document_grant.changed', outcome: 'denied', count: 2 },
        { action: 'document_grant.changed', outcome: 'success', count: 2 },
        { action: 'document_grant.revoked', outcome: 'success', count: 1 },
    ]);
});

test('case 12 and case 42 include their committed effects and every denied attempt', () => {
    const case12 = JSON.parse(generate([
        '--case=12', '--attempt=c12', '--schema=test_uim_qa3316_batchd_c12',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.deepEqual(case12.events, [
        { action: 'account.deleted', outcome: 'success', count: 1 },
        { action: 'effect.completed', outcome: 'success', count: 1 },
    ]);

    const case42 = JSON.parse(generate([
        '--case=42', '--attempt=c42', '--schema=test_uim_qa3316_batchd_c42',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.deepEqual(case42.events, [
        { action: 'administrator.scope_changed', outcome: 'denied', count: 5 },
        { action: 'administrator.scope_changed', outcome: 'success', count: 1 },
        { action: 'effect.completed', outcome: 'success', count: 1 },
    ]);
});

test('case 43 keeps its pre-proof FormRequest denial and three committed changes', () => {
    const case43 = JSON.parse(generate([
        '--case=43', '--attempt=c43', '--schema=test_uim_qa3316_batchd_c43',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.deepEqual(case43.events, [
        { action: 'workflow_authority.changed', outcome: 'denied', count: 1 },
        { action: 'workflow_authority.changed', outcome: 'success', count: 3 },
    ]);
});

test('a case without a prepared contract refuses and names NOT VERIFIED', () => {
    assert.throws(() => generate([
        '--case=7', '--attempt=c07', '--schema=test_uim_qa3316_batchd_c07',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]), (error) => error.status === 2 && /NOT VERIFIED/.test(`${error.stdout}${error.stderr}`));
});

test('a foreign schema or attempt refuses before writing', () => {
    for (const args of [
        ['--case=1', '--attempt=c01', '--schema=test_uim_qa3316_batchd_c02', `--source-sha256=${source}`, `--approval-id=${approval}`],
        ['--case=1', '--attempt=c02', '--schema=test_uim_qa3316_batchd_c01', `--source-sha256=${source}`, `--approval-id=${approval}`],
        ['--case=1', '--attempt=c01', '--schema=test_uim_qa3316_batchd_c01', '--source-sha256=short', `--approval-id=${approval}`],
    ]) {
        assert.throws(() => generate(args), (error) => error.status === 2);
    }
});

test('the generator is syntactically valid PHP', () => {
    execFileSync('/usr/bin/php', ['-l', generatorPath], { env: clean, stdio: 'pipe' });
});
