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
const witnessPath = `${root}scripts/qa/qa3316-batch-d-witness.php`;
const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
const generator = readFileSync(generatorPath, 'utf8');
const witness = readFileSync(witnessPath, 'utf8');
const clean = { PATH: '/usr/bin:/bin', LANG: 'C.UTF-8' };
const source = 'a'.repeat(64);
const approval = 'UIM-QA-E0-TEST-01';

const generate = (args) => execFileSync('/usr/bin/php', ['-n', generatorPath, ...args], {
    cwd: root, encoding: 'utf8', env: clean, stdio: 'pipe',
});

const expectedCases = Array.from({ length: 51 }, (_, index) => index + 1);

test('the manifest contains an explicit closed contract for every case', () => {
    assert.equal(manifest.format, 'uim-qa3316-batchd-event-contract-manifest-v1');
    assert.deepEqual(Object.keys(manifest.cases).map(Number).sort((a, b) => a - b), expectedCases);
    for (const [caseNumber, entry] of Object.entries(manifest.cases)) {
        assert.deepEqual(Object.keys(entry), ['method', 'closed', 'basis', 'events'], caseNumber);
        assert.equal(typeof entry.method, 'string', caseNumber);
        assert.equal(typeof entry.closed, 'boolean', caseNumber);
        assert.equal(typeof entry.basis, 'string', caseNumber);
        assert.ok(entry.events.length > 0 || entry.closed === true, caseNumber);
        const pairs = new Set();
        for (const event of entry.events) {
            assert.ok([
                ['action', 'outcome', 'count'],
                ['action', 'outcome', 'count', 'reason_code'],
            ].some((keys) => JSON.stringify(Object.keys(event)) === JSON.stringify(keys)), caseNumber);
            assert.match(event.action, /^[a-z][a-z0-9_.]{0,63}$/);
            assert.ok(['success', 'denied', 'failure'].includes(event.outcome), caseNumber);
            assert.ok(Number.isInteger(event.count) && event.count >= 0 && event.count <= 1000, caseNumber);
            if (event.reason_code !== undefined) {
                assert.ok(['result_unknown', 'proof_invalid', 'throttled'].includes(event.reason_code), caseNumber);
            }
            const pair = `${event.action} ${event.outcome} ${event.reason_code ?? '*'}`;
            assert.ok(!pairs.has(pair), `${caseNumber}: duplicate ${pair}`);
            pairs.add(pair);
        }
    }
    for (const caseNumber of [7, 8, 14, ...Array.from({ length: 22 }, (_, index) => index + 16), 48, 49, 50]) {
        assert.deepEqual(manifest.cases[String(caseNumber)].events, [], String(caseNumber));
    }
    assert.deepEqual(manifest.cases['46'].events, [
        { action: 'document_grant.changed', outcome: 'failure', count: 1, reason_code: 'result_unknown' },
    ]);
    assert.deepEqual(manifest.cases['51'].events, [
        { action: 'identity.email_changed', outcome: 'denied', count: 5, reason_code: 'proof_invalid' },
        { action: 'profile_media.changed', outcome: 'denied', count: 1, reason_code: 'throttled' },
    ]);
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

test('cases 46 and 51 generate the owner-approved reason-coded failure contracts', () => {
    const case46 = JSON.parse(generate([
        '--case=46', '--attempt=c46', '--schema=test_uim_qa3316_batchd_c46',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.deepEqual(case46.events, [
        { action: 'document_grant.changed', outcome: 'failure', count: 1, reason_code: 'result_unknown' },
    ]);

    const case51 = JSON.parse(generate([
        '--case=51', '--attempt=c51', '--schema=test_uim_qa3316_batchd_c51',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.deepEqual(case51.events, [
        { action: 'identity.email_changed', outcome: 'denied', count: 5, reason_code: 'proof_invalid' },
        { action: 'profile_media.changed', outcome: 'denied', count: 1, reason_code: 'throttled' },
    ]);
});

test('a case without a prepared contract refuses and names NOT VERIFIED', () => {
    assert.match(generator, /No event contract is prepared for case .* NOT VERIFIED/);
    assert.throws(() => generate([
        '--case=52', '--attempt=c52', '--schema=test_uim_qa3316_batchd_c52',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]), (error) => error.status === 2);
});

test('explicit empty event contracts are closed while missing entries remain refused', () => {
    const contract = JSON.parse(generate([
        '--case=7', '--attempt=c07', '--schema=test_uim_qa3316_batchd_c07',
        `--source-sha256=${source}`, `--approval-id=${approval}`,
    ]));
    assert.equal(contract.closed, true);
    assert.deepEqual(contract.events, []);
    assert.match(witness, /\$contract\['events'\] !== \[\] \|\| \$contract\['closed'\] === true/);
    assert.match(witness, /assertReasonCode/);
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
