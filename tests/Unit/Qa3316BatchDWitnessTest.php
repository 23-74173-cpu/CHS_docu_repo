<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Phase 8.10: offline review of the prepared Batch D witness evidence, runner probe and
 * revocation observation. Every "database" answer comes from a synthetic in-process query
 * function; no MySQL, Docker, application boot, ledger write, grant, revoke or case execution
 * occurs, and nothing here is a live observation.
 */
final class Qa3316BatchDWitnessTest extends TestCase
{
    private const NOW = 1_800_000_000;

    private const SOURCE = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const RUN = '11111111-1111-4111-8111-111111111111';

    private const SCHEMA = 'test_uim_qa3316_batchd_c01';

    private const BEFORE = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb:0:cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc';

    private const AFTER = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb:1:dddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddd';

    private const USAGE = 'GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`';

    private const LEDGER_COLUMNS = ['id', 'event_uuid', 'origin_uuid', 'operation_uuid', 'event_ordinal', 'request_uuid', 'causation_event_uuid',
        'actor_kind', 'actor_key', 'actor_scope', 'action', 'resource_type', 'resource_key', 'outcome', 'phase', 'reason_code', 'verification',
        'verification_method', 'occurred_at', 'recorded_at', 'before_state', 'after_state', 'context', 'schema_version'];

    /** @var array<string, mixed> synthetic server state the fake query functions answer from */
    private array $server;

    private int $ledgerReads = 0;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-witness.php';
        $this->server = ['account' => 'uim_qa3316_batchd_ro@%', 'grants' => \Qa3316BatchDWitness::expectedGrants(self::SCHEMA),
            'sessions' => 0, 'tables' => \Qa3316BatchDBaseline::REQUIRED_TABLES, 'migrations' => 45,
            'ledger' => [$this->row(1, 'membership.changed', 'denied', 'admission'), $this->row(2, 'membership.changed', 'success')], 'ledger_after' => null,
            'privileges' => array_fill_keys(array_keys(\Qa3316BatchDWitness::PRIVILEGE_TABLES), 0), 'fail' => null,
            'runner' => ['login_user' => 'uim_qa3316_batchd@172.19.0.1', 'account' => 'uim_qa3316_batchd@%', 'role_name' => 'NONE', 'proxy_user' => null,
                'mandatory_roles' => '', 'partial_revokes' => '0', 'version' => '8.0.45', 'server_uuid' => \Qa3316BatchD::SERVER_UUID],
            'runner_grants' => [self::USAGE], 'runner_schemas' => []];
        $this->ledgerReads = 0;
    }

    protected function tearDown(): void
    {
        foreach (['UIM_QA_LOCK_FD', 'UIM_QA_BATCHD_APPROVAL_ID', 'DB_USERNAME'] as $key) {
            putenv($key);
        }
    }

    public function test_complete_evidence_is_bound_to_the_case_and_states_exactly_what_it_establishes(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $this->assertSame('complete', $evidence['status']);
        $this->assertSame([], $evidence['findings']);
        $this->assertSame(\Qa3316BatchDWitness::EVIDENCE_KEYS, array_keys($evidence));
        $this->assertSame([1, 0, self::SCHEMA, self::RUN, self::SOURCE, self::AFTER], [$evidence['case'], $evidence['attempt'], $evidence['schema'], $evidence['run_uuid'], $evidence['source_sha256'], $evidence['ledger_head']]);
        $this->assertSame($sha, $evidence['result_sha256']);
        $this->assertSame(hash('sha256', \Qa3316BatchDLifecycle::encode($handoff)), $evidence['handoff_sha256']);
        $this->assertSame(hash('sha256', \Qa3316BatchDWitness::encode($baseline)), $evidence['baseline_sha256']);
        $this->assertNull($evidence['event_contract_sha256']);
        $this->assertSame(2, $evidence['ledger']['count']);
        $this->assertSame([[1, 'membership.changed', 'denied', 'admission', null], [2, 'membership.changed', 'success', 'database_commit', null]], $evidence['ledger']['events']);
        // Three separate questions; without an event contract completeness is NOT VERIFIED,
        // and neither generated-row integrity nor immutable storage is ever claimed.
        $this->assertSame(['collection_consistency' => 'VERIFIED', 'baseline_integrity' => 'VERIFIED', 'generated_row_integrity' => 'NOT VERIFIED',
            'event_completeness' => 'NOT VERIFIED', 'immutable_storage' => 'NOT VERIFIED'], $evidence['claims']);
        $this->assertSame('witnessed', \Qa3316BatchDWitness::witnessedState($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60));
        $this->assertSame($evidence, json_decode(\Qa3316BatchDWitness::encode($evidence), true, 16, JSON_THROW_ON_ERROR));
    }

    public function test_tampered_evidence_and_foreign_bindings_refuse(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $verify = fn (array $e, ?array $r = null, ?string $s = null, ?array $h = null, ?array $b = null) => \Qa3316BatchDWitness::assertEvidence($e, $r ?? $result, $s ?? $sha, $h ?? $handoff, $b ?? $baseline, self::NOW + 60);
        $verify($evidence);

        $forged = array_replace($evidence['ledger'], ['digest' => str_repeat('e', 64)]);
        $shorter = $this->ledgerDocument([$this->row(1, 'membership.changed', 'denied', 'admission')]);
        $renamed = array_replace($evidence['ledger'], ['events' => [[1, 'membership.changed', 'denied', 'admission', null], [2, 'account.deleted', 'success', 'database_commit', null]]]);
        foreach ([
            'format' => ['format' => 'uim-qa3316-batchd-witness-evidence-v1'],
            'case' => ['case' => 2],
            'attempt' => ['attempt' => 1],
            'schema' => ['schema' => 'test_uim_qa3316_batchd_c02'],
            'run uuid' => ['run_uuid' => '22222222-2222-4222-8222-222222222222'],
            'source' => ['source_sha256' => str_repeat('b', 64)],
            'ledger head' => ['ledger_head' => self::BEFORE],
            'result hash' => ['result_sha256' => str_repeat('e', 64)],
            'handoff hash' => ['handoff_sha256' => str_repeat('e', 64)],
            'baseline hash' => ['baseline_sha256' => str_repeat('e', 64)],
            'contract hash without a contract' => ['event_contract_sha256' => str_repeat('e', 64)],
            'collected before handoff' => ['collected_at' => $this->utc(self::NOW - 60)],
            'collected in the future' => ['collected_at' => $this->utc(self::NOW + 3600)],
            'runner identity' => ['identity' => array_replace($evidence['identity'], ['account' => 'uim_qa3316_batchd@%'])],
            'missing PROCESS grant' => ['identity' => array_replace($evidence['identity'], ['grants' => array_values(array_filter($evidence['identity']['grants'], fn ($g) => ! str_contains($g, 'PROCESS')))])],
            'foreign server' => ['identity' => array_replace($evidence['identity'], ['server_uuid' => '00000000-0000-0000-0000-000000000000'])],
            'forged ledger digest' => ['ledger' => $forged, 'ledger_recheck' => $forged],
            'relabelled open session' => ['runner_sessions' => 1],
            'relabelled table change' => ['tables' => ['users']],
            'relabelled ledger move' => ['ledger_recheck' => $shorter],
            'event names differ between reads' => ['ledger_recheck' => $renamed],
            'completeness claimed without a contract' => ['claims' => array_replace($evidence['claims'], ['event_completeness' => 'VERIFIED AGAINST CONTRACT'])],
            'generated-row integrity claimed' => ['claims' => array_replace($evidence['claims'], ['generated_row_integrity' => 'VERIFIED'])],
            'immutable storage claimed' => ['claims' => array_replace($evidence['claims'], ['immutable_storage' => 'VERIFIED'])],
            'status incomplete' => ['status' => 'incomplete', 'failed_step' => 'ledger'],
            'extra key' => ['approved' => true],
        ] as $label => $change) {
            $this->assertTrue($this->refuses(fn () => $verify(array_replace($evidence, $change))), $label);
        }

        // The evidence binds to exactly this result, handoff and baseline receipt.
        $other = array_replace($result, ['exit_status' => 0, 'finished_at' => $this->utc(self::NOW - 1)]);
        $this->assertTrue($this->refuses(fn () => $verify($evidence, $other, hash('sha256', \Qa3316BatchDLifecycle::encode($other)))));
        $this->assertTrue($this->refuses(fn () => $verify($evidence, b: array_replace($baseline, ['audit_rows' => 1]))));
        $this->assertTrue($this->refuses(fn () => $verify($evidence, b: array_replace($baseline, ['schema' => 'test_uim_qa3316_batchd_c02']))));
        // A different receipt for the same schema (other approval) is not the bound baseline.
        $this->assertTrue($this->refuses(fn () => $verify($evidence, b: array_replace($baseline, ['approval_id' => 'batchd-approval-02']))));
        $this->assertTrue($this->refuses(fn () => $verify($evidence, h: array_replace($handoff, ['created_at' => $this->utc(self::NOW + 1)]))));

        // Collection refuses a failed result or a foreign baseline before reading anything.
        $failed = array_replace($result, ['exit_status' => 1]);
        $failedSha = hash('sha256', \Qa3316BatchDLifecycle::encode($failed));
        $this->assertTrue($this->refuses(fn () => $this->collect($failed, $failedSha, \Qa3316BatchDLifecycle::witnessHandoff($failed, $failedSha, $this->utc(self::NOW)), $baseline)));
        $this->assertTrue($this->refuses(fn () => $this->collect($result, $sha, $handoff, array_replace($baseline, ['source_sha256' => str_repeat('b', 64)]))));
        $this->assertSame(0, $this->ledgerReads, 'the helper resets the counter; nothing was read');
    }

    public function test_mismatched_and_incomplete_collections_are_preserved_and_never_verify(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        foreach ([
            'runner-session-open' => ['sessions' => 1],
            'tables-changed-since-baseline' => ['tables' => [...\Qa3316BatchDBaseline::REQUIRED_TABLES, 'unexpected_table']],
            'migrations-changed-since-baseline' => ['migrations' => 46],
            'ledger-changed-during-collection' => ['ledger_after' => [$this->row(1, 'membership.changed', 'denied', 'admission'), $this->row(2, 'membership.changed', 'success'), $this->row(3, 'account.deleted', 'success')]],
        ] as $finding => $state) {
            $this->setUp();
            $this->server = array_replace($this->server, $state);
            $evidence = $this->collect($result, $sha, $handoff, $baseline);
            $this->assertSame('mismatch', $evidence['status'], $finding);
            $this->assertSame([$finding], $evidence['findings'], $finding);
            $this->assertNotNull($evidence['ledger'], 'the collected data is kept with the finding');
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60)), $finding);
            // Relabelling the preserved document does not make it verify.
            $relabelled = array_replace($evidence, ['status' => 'complete', 'findings' => [], 'claims' => array_replace($evidence['claims'], ['collection_consistency' => 'VERIFIED'])]);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($relabelled, $result, $sha, $handoff, $baseline, self::NOW + 60)), $finding.' relabelled');
        }
        $this->assertSame('FAILED', $evidence['claims']['collection_consistency']);

        foreach (['identity' => 'SELECT DATABASE()', 'runner_sessions' => 'PROCESSLIST', 'ledger' => 'SHA2(', 'tables' => 'information_schema.TABLES'] as $step => $needle) {
            $this->setUp();
            $this->server['fail'] = $needle;
            $evidence = $this->collect($result, $sha, $handoff, $baseline);
            $this->assertSame('incomplete', $evidence['status'], $step);
            $this->assertSame($step, $evidence['failed_step'], $step);
            $this->assertSame(\Qa3316BatchDWitness::NO_CLAIMS, $evidence['claims'], $step);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60)), $step);
        }
        // A wrong account or grant set is an incomplete identity step, not evidence.
        $this->setUp();
        $this->server['account'] = 'uim_qa3316_batchd@%';
        $this->assertSame('identity', $this->collect($result, $sha, $handoff, $baseline)['failed_step']);
        $this->setUp();
        $this->server['grants'] = [...\Qa3316BatchDWitness::expectedGrants(self::SCHEMA), 'GRANT INSERT ON `mysql`.`db` TO `uim_qa3316_batchd_ro`@`%`'];
        $this->assertSame('identity', $this->collect($result, $sha, $handoff, $baseline)['failed_step']);
        // A malformed event row (unknown outcome) is an incomplete ledger step.
        $this->setUp();
        $this->server['ledger'] = [$this->row(1, 'membership.changed', 'maybe')];
        $this->assertSame('ledger', $this->collect($result, $sha, $handoff, $baseline)['failed_step']);
    }

    public function test_the_ledger_must_be_an_append_only_extension_of_the_trusted_baseline_rows(): void
    {
        $a = [3, str_repeat('3', 64)];
        $b = [5, str_repeat('5', 64)];
        $post = fn (array ...$rows) => $this->ledgerDocument(array_map(fn ($r) => [$r[0], $r[1], $r[2] ?? 'membership.changed', $r[3] ?? 'success', 'database_commit', $r[5] ?? null], $rows));

        // Valid: both baseline rows unchanged and in order, then rows generated by the case.
        $extension = \Qa3316BatchDWitness::ledgerExtension([$a, $b], $post($a, $b, [6, str_repeat('6', 64)], [9, str_repeat('9', 64), 'account.deleted']));
        $this->assertSame([], $extension['findings']);
        $this->assertSame(2, $extension['pre_existing']);
        $this->assertSame([[6, 'membership.changed', 'success', 'database_commit', null], [9, 'account.deleted', 'success', 'database_commit', null]], $extension['generated']);
        // Valid: nothing generated, and an empty baseline (the Batch D case).
        $this->assertSame([], \Qa3316BatchDWitness::ledgerExtension([$a, $b], $post($a, $b))['findings']);
        $this->assertSame(1, count(\Qa3316BatchDWitness::ledgerExtension([], $post($a))['generated']));

        foreach ([
            'altered row content' => $post($a, [5, str_repeat('f', 64)], [6, str_repeat('6', 64)]),
            'missing first row' => $post($b, [6, str_repeat('6', 64)]),
            'missing last baseline row' => $post($a, [6, str_repeat('6', 64)]),
            'baseline truncated' => $post($a),
            'baseline emptied' => $post(),
            'row inserted before the baseline' => $post([1, str_repeat('1', 64)], $a, $b),
            'row inserted inside the baseline' => $post($a, [4, str_repeat('4', 64)], $b),
            'content swapped between rows' => $post([3, str_repeat('5', 64)], [5, str_repeat('3', 64)]),
            'row re-keyed' => $post($a, [7, str_repeat('5', 64)]),
        ] as $label => $ledger) {
            $this->assertContains('baseline-ledger-prefix-changed', \Qa3316BatchDWitness::ledgerExtension([$a, $b], $ledger)['findings'], $label);
        }
        // A row at or below the baseline's last id cannot have been generated after it.
        $this->assertContains('ledger-row-not-after-baseline', \Qa3316BatchDWitness::ledgerExtension([$a, $b], $post([2, str_repeat('2', 64)], $a, $b))['findings']);

        // Malformed inputs refuse outright.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::ledgerExtension([$b, $a], $post($a, $b))), 'unordered baseline');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::ledgerExtension([[3, 'not-a-digest']], $post($a))), 'baseline digest');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::ledgerExtension([$a], array_replace($post($a), ['digest' => str_repeat('e', 64)]))), 'forged post digest');

        // In Batch D the baseline is audit-empty by contract; a receipt that says otherwise refuses.
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $this->assertTrue($this->refuses(fn () => $this->collect($result, $sha, $handoff, array_replace($baseline, ['audit_rows' => 2]))));
    }

    public function test_an_event_contract_verifies_completeness_and_missing_or_extra_events_refuse(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $contract = $this->contract([['action' => 'membership.changed', 'outcome' => 'success', 'count' => 1], ['action' => 'membership.changed', 'outcome' => 'denied', 'count' => 1]]);
        $evidence = $this->collect($result, $sha, $handoff, $baseline, $contract);
        $this->assertSame('complete', $evidence['status']);
        $this->assertSame('VERIFIED AGAINST CONTRACT', $evidence['claims']['event_completeness']);
        $this->assertSame('NOT VERIFIED', $evidence['claims']['generated_row_integrity']);
        $this->assertSame(hash('sha256', \Qa3316BatchDWitness::encode($contract)), $evidence['event_contract_sha256']);
        $this->assertSame('witnessed', \Qa3316BatchDWitness::witnessedState($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60, $contract));
        // Verification needs exactly the contract used at collection.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60)), 'contract withheld');
        $weaker = $this->contract([['action' => 'membership.changed', 'outcome' => 'success', 'count' => 1]]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60, $weaker)), 'contract swapped');
        // Evidence collected without a contract cannot be upgraded with one afterwards.
        $plain = $this->collect($result, $sha, $handoff, $baseline);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($plain, $result, $sha, $handoff, $baseline, self::NOW + 60, $contract)), 'contract added later');

        foreach ([
            'expected-event-missing:account.deleted:success' => [[['action' => 'account.deleted', 'outcome' => 'success', 'count' => 1]], false],
            'expected-event-missing:membership.changed:success' => [[['action' => 'membership.changed', 'outcome' => 'success', 'count' => 2]], false],
            'expected-event-count-exceeded:membership.changed:success' => [[['action' => 'membership.changed', 'outcome' => 'success', 'count' => 0]], false],
            'unexpected-event:membership.changed:denied' => [[['action' => 'membership.changed', 'outcome' => 'success', 'count' => 1]], true],
        ] as $finding => [$events, $closed]) {
            $failing = $this->contract($events, $closed);
            $mismatch = $this->collect($result, $sha, $handoff, $baseline, $failing);
            $this->assertSame('mismatch', $mismatch['status'], $finding);
            $this->assertSame([$finding], $mismatch['findings'], $finding);
            $this->assertSame('FAILED', $mismatch['claims']['event_completeness'], $finding);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($mismatch, $result, $sha, $handoff, $baseline, self::NOW + 60, $failing)), $finding);
        }
        // A deleted generated row shows up only through the contract: that is why completeness
        // without one stays NOT VERIFIED.
        $this->server['ledger'] = [$this->row(1, 'membership.changed', 'denied', 'admission')];
        $this->assertSame(['expected-event-missing:membership.changed:success'], $this->collect($result, $sha, $handoff, $baseline, $contract)['findings']);
        $this->assertSame('complete', $this->collect($result, $sha, $handoff, $baseline)['status']);

        foreach ([
            'other case' => ['case' => 2],
            'other attempt' => ['attempt' => 1],
            'other schema' => ['schema' => 'test_uim_qa3316_batchd_c02'],
            'other source' => ['source_sha256' => str_repeat('b', 64)],
            'no approval' => ['approval_id' => ''],
            'format' => ['format' => 'uim-qa3316-batchd-event-contract-v0'],
            'no events' => ['events' => []],
            'duplicate pair' => ['events' => [['action' => 'a.b', 'outcome' => 'success', 'count' => 1], ['action' => 'a.b', 'outcome' => 'success', 'count' => 2]]],
            'unknown outcome' => ['events' => [['action' => 'a.b', 'outcome' => 'ok', 'count' => 1]]],
            'unknown reason code' => ['events' => [['action' => 'a.b', 'outcome' => 'denied', 'count' => 1, 'reason_code' => 'raw-user-input']]],
            'negative count' => ['events' => [['action' => 'a.b', 'outcome' => 'success', 'count' => -1]]],
            'closed not boolean' => ['closed' => 'yes'],
            'extra key' => ['note' => 'x'],
        ] as $label => $change) {
            $this->assertTrue($this->refuses(fn () => $this->collect($result, $sha, $handoff, $baseline, array_replace($contract, $change))), $label);
        }
    }

    public function test_closed_empty_contract_verifies_no_events_and_refuses_an_unexpected_event(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $this->server['ledger'] = [];
        $contract = $this->contract([], true);
        $evidence = $this->collect($result, $sha, $handoff, $baseline, $contract);
        $this->assertSame('complete', $evidence['status']);
        $this->assertSame('VERIFIED AGAINST CONTRACT', $evidence['claims']['event_completeness']);

        $this->server['ledger'] = [$this->row(1, 'membership.changed', 'denied', 'admission', 'proof_invalid')];
        $mismatch = $this->collect($result, $sha, $handoff, $baseline, $contract);
        $this->assertSame(['unexpected-event:membership.changed:denied:proof_invalid'], $mismatch['findings']);
        $this->assertSame('FAILED', $mismatch['claims']['event_completeness']);
        $this->assertTrue($this->refuses(fn () => $this->collect($result, $sha, $handoff, $baseline, $this->contract([], false))),
            'an open empty event contract is invalid');
    }

    public function test_reason_specific_event_contract_counts_and_rejects_a_different_reason(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $contract = $this->contract([
            ['action' => 'identity.email_changed', 'outcome' => 'denied', 'count' => 2, 'reason_code' => 'proof_invalid'],
            ['action' => 'profile_media.changed', 'outcome' => 'denied', 'count' => 1, 'reason_code' => 'throttled'],
        ], true);
        $this->server['ledger'] = [
            $this->row(1, 'identity.email_changed', 'denied', 'admission', 'proof_invalid'),
            $this->row(2, 'identity.email_changed', 'denied', 'admission', 'proof_invalid'),
            $this->row(3, 'profile_media.changed', 'denied', 'admission', 'throttled'),
        ];
        $evidence = $this->collect($result, $sha, $handoff, $baseline, $contract);
        $this->assertSame('VERIFIED AGAINST CONTRACT', $evidence['claims']['event_completeness']);

        $this->server['ledger'][1] = $this->row(2, 'identity.email_changed', 'denied', 'admission', 'proof_missing');
        $mismatch = $this->collect($result, $sha, $handoff, $baseline, $contract);
        $this->assertSame([
            'expected-event-missing:identity.email_changed:denied:proof_invalid',
            'unexpected-event:identity.email_changed:denied:proof_missing',
        ], $mismatch['findings']);
    }

    public function test_the_collections_never_run_in_the_runner_window_and_stay_read_only(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        foreach (['UIM_QA_LOCK_FD=4', 'UIM_QA_BATCHD_APPROVAL_ID=batchd-approval-01', 'DB_USERNAME=uim_qa3316_batchd'] as $assignment) {
            putenv($assignment);
            $this->assertTrue($this->refuses(fn () => $this->collect($result, $sha, $handoff, $baseline)), $assignment);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::observe($this->query(), $result, $sha, $handoff, null, str_repeat('a', 64), $this->utc(self::NOW + 30))), $assignment);
            if ($assignment !== 'DB_USERNAME=uim_qa3316_batchd') {
                $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::probeRunner($this->runnerQuery(), $result, $sha, $handoff, $this->utc(self::NOW + 25))), $assignment);
            }
            putenv(explode('=', $assignment)[0]);
        }

        foreach (['UPDATE security_audit_events SET actor_id = 1', 'KILL 12', 'SELECT 1; KILL 12', 'SELECT id INTO OUTFILE \'/x\' FROM users',
            'SELECT authentication_string FROM mysql.user', 'SET GLOBAL read_only = 1', 'SELECT GET_LOCK(\'x\', 1)', 'SHOW GRANTS FOR \'root\'@\'%\'',
            'SELECT 1 -- x', 'SELECT * FROM users FOR UPDATE', 'DELETE FROM mysql.db', 'REVOKE ALL ON *.* FROM x'] as $sql) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertReadOnly($sql)), $sql);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::connect()));
        // The owner-authorized window uses a caller-supplied connection; the class never opens one.
        $this->assertTrue(method_exists(\Qa3316BatchDWitness::class, 'pdoQuery'));

        $source = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-witness.php');
        $this->assertStringContainsString('public static function pdoQuery(PDO $pdo): Closure', $source);
        foreach (['new PDO', 'mysqli', 'proc_open', 'shell_exec', 'file_put_contents', 'fopen(', "'KILL ", '"KILL ', 'REVOKE ', 'DROP ', 'CREATE '] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        // Review text only: read grants, no write privilege, no runner account, and no wider
        // system-table access than before (V3-01 added none).
        $sql = \Qa3316BatchDWitness::observerGrantSql();
        $this->assertMatchesRegularExpression('/\A(?:GRANT (?:PROCESS ON \*\.\*|SELECT ON `mysql`\.`[a-z_]+`) TO \'uim_qa3316_batchd_ro\'@\'%\';\n?)+\z/', $sql);
        $this->assertSame(8, substr_count($sql, 'GRANT '));
        foreach (['`mysql`.`user`', '`mysql`.`proxies_priv`', '`mysql`.*'] as $wider) {
            $this->assertStringNotContainsString($wider, $sql, $wider);
        }
    }

    public function test_the_runner_probe_reports_every_privilege_kind_the_account_still_holds(): void
    {
        [$result, $sha, $handoff] = $this->clean();
        $receipt = $this->receipt($result, $sha, $handoff);
        $probe = $this->probe($result, $sha, $handoff);
        $this->assertSame(\Qa3316BatchDWitness::PROBE_KEYS, array_keys($probe));
        $this->assertSame('complete', $probe['status']);
        $this->assertSame([self::USAGE], $probe['grants']);
        \Qa3316BatchDWitness::assertProbe($probe, $result, $sha, $handoff, $receipt, self::NOW + 60);

        $account = '`uim_qa3316_batchd`@`%`';
        foreach ([
            'global static privilege' => ['runner-grants-remain', ['runner_grants' => ['GRANT SELECT ON *.* TO '.$account]]],
            'global privilege with USAGE line' => ['runner-grants-remain', ['runner_grants' => [self::USAGE, 'GRANT FILE ON *.* TO '.$account]]],
            'dynamic privilege' => ['runner-grants-remain', ['runner_grants' => [self::USAGE, 'GRANT SYSTEM_VARIABLES_ADMIN ON *.* TO '.$account]]],
            'schema grant' => ['runner-grants-remain', ['runner_grants' => [self::USAGE, 'GRANT SELECT ON `test\\_uim\\_qa3316\\_batchd\\_c01`.* TO '.$account]]],
            'table grant' => ['runner-grants-remain', ['runner_grants' => [self::USAGE, 'GRANT SELECT ON `mysql`.`db` TO '.$account]]],
            'routine grant' => ['runner-grants-remain', ['runner_grants' => [self::USAGE, 'GRANT EXECUTE ON PROCEDURE `x`.`p` TO '.$account]]],
            'granted role' => ['runner-grants-remain', ['runner_grants' => [self::USAGE, 'GRANT `app_admin`@`%` TO '.$account]]],
            'proxy privilege' => ['runner-grants-remain', ['runner_grants' => [self::USAGE, "GRANT PROXY ON 'root'@'%' TO ".$account]]],
            'grant option' => ['runner-grants-remain', ['runner_grants' => ['GRANT USAGE ON *.* TO '.$account.' WITH GRANT OPTION']]],
            'active role' => ['runner-role-active', ['runner' => ['role_name' => '`app_admin`@`%`']]],
            'mandatory role' => ['mandatory-roles-configured', ['runner' => ['mandatory_roles' => '`app_admin`@`%`']]],
            'proxied session' => ['runner-session-proxied', ['runner' => ['proxy_user' => "'someone'@'%'"]]],
            'partial revokes' => ['partial-revokes-enabled', ['runner' => ['partial_revokes' => '1']]],
            'visible schema' => ['runner-sees-schemas', ['runner_schemas' => [self::SCHEMA]]],
        ] as $label => [$finding, $state]) {
            $this->setUp();
            foreach ($state as $key => $value) {
                $this->server[$key] = $key === 'runner' ? array_replace($this->server['runner'], $value) : $value;
            }
            $mismatch = $this->probe($result, $sha, $handoff);
            $this->assertSame('mismatch', $mismatch['status'], $label);
            $this->assertSame([$finding], $mismatch['findings'], $label);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertProbe($mismatch, $result, $sha, $handoff, $receipt, self::NOW + 60)), $label);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertProbe(array_replace($mismatch, ['status' => 'complete', 'findings' => []]), $result, $sha, $handoff, $receipt, self::NOW + 60)), $label.' relabelled');
        }

        // Fail closed: a session that is not the runner account on the pinned server, or a
        // statement that fails, is an incomplete probe and never verifies.
        foreach (['witness account' => ['account' => 'uim_qa3316_batchd_ro@%'], 'other host account' => ['account' => 'uim_qa3316_batchd@localhost'],
            'other login' => ['login_user' => 'root@172.19.0.1'], 'other server' => ['server_uuid' => '00000000-0000-0000-0000-000000000000'],
            'other version' => ['version' => '8.4.0']] as $label => $change) {
            $this->setUp();
            $this->server['runner'] = array_replace($this->server['runner'], $change);
            $incomplete = $this->probe($result, $sha, $handoff);
            $this->assertSame(['incomplete', 'session'], [$incomplete['status'], $incomplete['failed_step']], $label);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertProbe($incomplete, $result, $sha, $handoff, $receipt, self::NOW + 60)), $label);
        }
        foreach (['grants' => 'SHOW GRANTS', 'visible_schemas' => 'SCHEMATA'] as $step => $needle) {
            $this->setUp();
            $this->server['fail'] = $needle;
            $this->assertSame($step, $this->probe($result, $sha, $handoff)['failed_step']);
        }
        $this->setUp();
        $this->server['runner_grants'] = [];
        $this->assertSame('grants', $this->probe($result, $sha, $handoff)['failed_step'], 'an empty SHOW GRANTS is not evidence');

        // A probe from before the revoke, or for another run, says nothing about the revoke.
        $this->setUp();
        $early = \Qa3316BatchDWitness::probeRunner($this->runnerQuery(), $result, $sha, $handoff, $this->utc(self::NOW + 15));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertProbe($early, $result, $sha, $handoff, $receipt, self::NOW + 60)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertProbe(array_replace($probe, ['run_uuid' => '22222222-2222-4222-8222-222222222222']), $result, $sha, $handoff, $receipt, self::NOW + 60)));
    }

    public function test_revocation_needs_the_runner_probe_and_a_later_independent_observation(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $evidenceSha = hash('sha256', \Qa3316BatchDWitness::encode($evidence));
        $receipt = $this->receipt($result, $sha, $handoff);
        $probe = $this->probe($result, $sha, $handoff);
        $observation = $this->observe($result, $sha, $handoff, $evidenceSha, $probe);
        $this->assertSame('complete', $observation['status']);
        // The scope is stated in the document: these sources are outside the contract.
        $this->assertSame(['runner-accounts-on-other-hosts', 'accounts-that-may-proxy-as-the-runner'], $observation['not_verified']);
        $this->assertSame($observation['not_verified'], \Qa3316BatchDWitness::notObserved());
        \Qa3316BatchDWitness::assertObservation($observation, $result, $sha, $handoff, $evidence, $receipt, $probe, self::NOW + 60);

        foreach ([
            'observed before the revoke' => ['observed_at' => $this->utc(self::NOW + 10)],
            'observed before the probe' => ['observed_at' => $this->utc(self::NOW + 22)],
            'other evidence' => ['evidence_sha256' => str_repeat('e', 64)],
            'no evidence for a clean run' => ['evidence_sha256' => null],
            'other probe' => ['probe_sha256' => str_repeat('e', 64)],
            'other run' => ['run_uuid' => '22222222-2222-4222-8222-222222222222'],
            'relabelled open session' => ['runner_sessions' => 1],
            'relabelled remaining grant' => ['runner_privilege_rows' => array_replace($observation['runner_privilege_rows'], ['db' => 1])],
            'runner identity' => ['identity' => array_replace($observation['identity'], ['account' => 'uim_qa3316_batchd@%'])],
            'scope overstated' => ['not_verified' => []],
            'old format' => ['format' => 'uim-qa3316-batchd-revocation-observation-v1'],
            'incomplete' => ['status' => 'incomplete', 'failed_step' => 'runner_sessions'],
        ] as $label => $change) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertObservation(array_replace($observation, $change), $result, $sha, $handoff, $evidence, $receipt, $probe, self::NOW + 60)), $label);
        }
        // The seven witness tables alone never suffice: a clean observation with a probe that
        // found a remaining global privilege is refused.
        $this->server['runner_grants'] = ['GRANT SELECT ON *.* TO `uim_qa3316_batchd`@`%`'];
        $dirty = $this->probe($result, $sha, $handoff);
        $this->setUp();
        $bound = $this->observe($result, $sha, $handoff, $evidenceSha, $dirty);
        $this->assertSame('complete', $bound['status']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertObservation($bound, $result, $sha, $handoff, $evidence, $receipt, $dirty, self::NOW + 60)));

        foreach (['runner-session-open' => ['sessions' => 1], 'runner-privilege-remains:db' => ['privileges' => array_replace($this->server['privileges'], ['db' => 1])],
            'runner-privilege-remains:role_edges' => ['privileges' => array_replace($this->server['privileges'], ['role_edges' => 1])]] as $finding => $state) {
            $saved = $this->server;
            $this->server = array_replace($this->server, $state);
            $mismatch = $this->observe($result, $sha, $handoff, $evidenceSha, $probe);
            $this->server = $saved;
            $this->assertSame('mismatch', $mismatch['status'], $finding);
            $this->assertSame([$finding], $mismatch['findings'], $finding);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertObservation($mismatch, $result, $sha, $handoff, $evidence, $receipt, $probe, self::NOW + 60)), $finding);
        }
        $this->server['fail'] = 'mysql`.`procs_priv';
        $incomplete = $this->observe($result, $sha, $handoff, $evidenceSha, $probe);
        $this->assertSame(['incomplete', 'runner_privilege_rows'], [$incomplete['status'], $incomplete['failed_step']]);
    }

    public function test_every_privilege_source_is_either_observed_or_declared_not_observed(): void
    {
        $sources = \Qa3316BatchDWitness::PRIVILEGE_SOURCES;
        foreach (['global-static', 'global-dynamic', 'schema', 'table-and-column', 'routine', 'granted-roles', 'default-and-active-roles',
            'mandatory-roles', 'proxy-held-by-runner', 'partial-revokes', 'effective-session'] as $source) {
            $this->assertStringStartsWith('probe: ', $sources[$source], $source);
        }
        $this->assertSame(13, count($sources));
        $this->assertSame(['runner-accounts-on-other-hosts', 'accounts-that-may-proxy-as-the-runner'], \Qa3316BatchDWitness::notObserved());
        // Global static and proxy privileges, the V3-01 gap, come only from the probe.
        $this->assertStringNotContainsString('witness', $sources['global-static']);
        $this->assertStringNotContainsString('witness', $sources['proxy-held-by-runner']);
    }

    public function test_a_clean_run_reaches_revoked_only_with_verified_evidence_probe_and_observation(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $receipt = $this->receipt($result, $sha, $handoff);
        $probe = $this->probe($result, $sha, $handoff);
        $observation = $this->observe($result, $sha, $handoff, hash('sha256', \Qa3316BatchDWitness::encode($evidence)), $probe);
        $now = self::NOW + 60;
        $this->assertSame('revoked', \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation, $evidence, $baseline, $probe));
        $this->assertContains('witnessed', \Qa3316BatchD::TRANSITIONS['ran']);
        $this->assertContains('revoked', \Qa3316BatchD::TRANSITIONS['witnessed']);
        $this->assertNotContains('revoked', \Qa3316BatchD::TRANSITIONS['ran']);

        // Without evidence, probe or observation, or with a mismatched one: refused.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation, null, null, $probe)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation, $evidence, $baseline)), 'no probe');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, null, $evidence, $baseline, $probe)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, array_replace($observation, ['runner_sessions' => 1]), $evidence, $baseline, $probe)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation, $evidence, $baseline, array_replace($probe, ['grants' => [self::USAGE, 'GRANT FILE ON *.* TO `uim_qa3316_batchd`@`%`']]))));
        $mismatch = array_replace($evidence, ['status' => 'mismatch', 'findings' => ['runner-session-open'], 'runner_sessions' => 1]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation, $mismatch, $baseline, $probe)));
        // The owner receipt's own checks still apply: a leftover grant refuses even when observed clean.
        $leftover = array_replace($receipt, ['grants' => [self::USAGE, 'GRANT SELECT ON `test\\_uim\\_qa3316\\_batchd\\_c01`.* TO `uim_qa3316_batchd`@`%`']]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($leftover, $result, $sha, $handoff, $now, $observation, $evidence, $baseline, $probe)));

        // With a contract, the same contract must accompany the evidence to the end.
        $contract = $this->contract([['action' => 'membership.changed', 'outcome' => 'success', 'count' => 1]]);
        $bound = $this->collect($result, $sha, $handoff, $baseline, $contract);
        $boundObservation = $this->observe($result, $sha, $handoff, hash('sha256', \Qa3316BatchDWitness::encode($bound)), $probe);
        $this->assertSame('revoked', \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $boundObservation, $bound, $baseline, $probe, $contract));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $boundObservation, $bound, $baseline, $probe)));
    }

    public function test_a_failed_case_still_ends_failed_revoked_without_evidence_but_with_probe_and_observation(): void
    {
        [$result] = $this->clean();
        $failed = array_replace($result, ['exit_status' => 1]);
        $sha = hash('sha256', \Qa3316BatchDLifecycle::encode($failed));
        $handoff = \Qa3316BatchDLifecycle::witnessHandoff($failed, $sha, $this->utc(self::NOW));
        $receipt = $this->receipt($failed, $sha, $handoff);
        $probe = $this->probe($failed, $sha, $handoff);
        $observation = $this->observe($failed, $sha, $handoff, null, $probe);
        $now = self::NOW + 60;
        $this->assertSame('failed-revoked', \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $sha, $handoff, $now, $observation, null, null, $probe));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $sha, $handoff, $now)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $sha, $handoff, $now, $observation)), 'no probe');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $sha, $handoff, $now, array_replace($observation, ['evidence_sha256' => str_repeat('e', 64)]), null, null, $probe)));
        // Recovery of an interrupted case is unchanged: it can still only end failed-revoked.
        $this->assertSame(['failed-revoked'], \Qa3316BatchD::TRANSITIONS['failed']);
    }

    /** @return array{0: array<string, mixed>, 1: string, 2: array<string, mixed>, 3: array<string, mixed>} */
    private function clean(): array
    {
        $result = ['format' => \Qa3316BatchDLifecycle::RESULT_FORMAT, 'case' => 1, 'attempt' => 0, 'schema' => self::SCHEMA,
            'run_uuid' => self::RUN, 'source_sha256' => self::SOURCE, 'head_before' => self::BEFORE, 'head_after' => self::AFTER,
            'exit_status' => 0, 'finished_at' => $this->utc(self::NOW), 'witness' => \Qa3316BatchDLifecycle::WITNESS_PENDING];
        $sha = hash('sha256', \Qa3316BatchDLifecycle::encode($result));
        $handoff = \Qa3316BatchDLifecycle::witnessHandoff($result, $sha, $this->utc(self::NOW));
        $baseline = ['schema' => self::SCHEMA, 'attempt' => 0, 'source_sha256' => self::SOURCE, 'approval_id' => 'batchd-approval-01',
            'migrations' => 45, 'tables' => \Qa3316BatchDBaseline::REQUIRED_TABLES, 'audit_rows' => 0,
            'runner_account' => 'uim_qa3316_batchd@%', 'server_uuid' => \Qa3316BatchD::SERVER_UUID, 'created_at' => $this->utc(self::NOW - 600)];

        return [$result, $sha, $handoff, $baseline];
    }

    /** @param list<array{action: string, outcome: string, count: int, reason_code?: string}> $events @return array<string, mixed> */
    private function contract(array $events, bool $closed = false): array
    {
        return ['format' => \Qa3316BatchDWitness::CONTRACT_FORMAT, 'case' => 1, 'attempt' => 0, 'schema' => self::SCHEMA,
            'source_sha256' => self::SOURCE, 'approval_id' => 'batchd-events-0001', 'closed' => $closed, 'events' => $events];
    }

    /** @return array{0: int, 1: string, 2: string, 3: string, 4: string, 5: ?string} */
    private function row(int $id, string $action, string $outcome, string $phase = 'database_commit', ?string $reasonCode = null): array
    {
        return [$id, hash('sha256', $id.$action.$outcome.$phase.($reasonCode ?? '')), $action, $outcome, $phase, $reasonCode];
    }

    /** @param list<array{0: int, 1: string, 2: string, 3: string, 4: string, 5: ?string}> $rows @return array<string, mixed> */
    private function ledgerDocument(array $rows): array
    {
        $digests = array_map(fn ($r) => [$r[0], $r[1]], $rows);

        return ['count' => count($rows), 'max_id' => $rows === [] ? 0 : $rows[count($rows) - 1][0], 'row_digests' => $digests,
            'events' => array_map(fn ($r) => [$r[0], $r[2], $r[3], $r[4], $r[5]], $rows), 'digest' => \Qa3316BatchDWitness::ledgerDigest($digests)];
    }

    /** @param array<string, mixed> $result @param array<string, mixed> $handoff @return array<string, mixed> */
    private function receipt(array $result, string $sha, array $handoff): array
    {
        return \Qa3316BatchDLifecycle::revocation($result, $sha, hash('sha256', \Qa3316BatchDLifecycle::encode($handoff)), [self::USAGE], $this->utc(self::NOW + 20));
    }

    /** @return array<string, mixed> */
    private function collect(array $result, string $sha, array $handoff, array $baseline, ?array $contract = null): array
    {
        $this->ledgerReads = 0;

        return \Qa3316BatchDWitness::collect($this->query(), $result, $sha, $handoff, $baseline, $this->utc(self::NOW + 10), $contract);
    }

    /** @return array<string, mixed> */
    private function probe(array $result, string $sha, array $handoff): array
    {
        return \Qa3316BatchDWitness::probeRunner($this->runnerQuery(), $result, $sha, $handoff, $this->utc(self::NOW + 25));
    }

    /** @param array<string, mixed> $probe @return array<string, mixed> */
    private function observe(array $result, string $sha, array $handoff, ?string $evidenceSha, array $probe): array
    {
        return \Qa3316BatchDWitness::observe($this->query(), $result, $sha, $handoff, $evidenceSha, hash('sha256', \Qa3316BatchDWitness::encode($probe)), $this->utc(self::NOW + 30));
    }

    /** A synthetic witness session answering only the statements the workflow sends. */
    private function query(): \Closure
    {
        return function (string $sql): array {
            $state = $this->server;
            if ($state['fail'] !== null && str_contains($sql, $state['fail'])) {
                throw new RuntimeException('synthetic collection failure');
            }
            if (str_starts_with($sql, 'SELECT DATABASE()')) {
                return [['schema_name' => self::SCHEMA, 'account' => $state['account'], 'role_name' => 'NONE', 'version' => '8.0.45', 'server_uuid' => \Qa3316BatchD::SERVER_UUID]];
            }
            if ($sql === 'SHOW GRANTS FOR CURRENT_USER()') {
                return array_map(fn ($g) => ['Grants for uim_qa3316_batchd_ro@%' => $g], $state['grants']);
            }
            if (str_contains($sql, 'information_schema.PROCESSLIST')) {
                return [['session_count' => (string) $state['sessions']]];
            }
            if (str_contains($sql, 'information_schema.TABLES')) {
                return array_map(fn ($t) => ['TABLE_NAME' => $t, 'TABLE_TYPE' => 'BASE TABLE'], $state['tables']);
            }
            if (str_contains($sql, 'FROM `migrations`')) {
                return [['row_count' => (string) $state['migrations']]];
            }
            if (str_contains($sql, 'information_schema.COLUMNS')) {
                return array_map(fn ($c) => ['COLUMN_NAME' => $c], self::LEDGER_COLUMNS);
            }
            if (str_contains($sql, 'SHA2(')) {
                $this->ledgerReads++;
                $rows = $this->ledgerReads > 1 && $state['ledger_after'] !== null ? $state['ledger_after'] : $state['ledger'];

                return array_map(fn ($r) => ['id' => (string) $r[0], 'action' => $r[2], 'outcome' => $r[3], 'phase' => $r[4], 'reason_code' => $r[5], 'row_digest' => $r[1]], $rows);
            }
            if (preg_match('/FROM `mysql`\.`([a-z_]+)`/', $sql, $match) === 1) {
                return [['row_count' => (string) $state['privileges'][$match[1]]]];
            }
            throw new RuntimeException('unexpected synthetic statement: '.$sql);
        };
    }

    /** A synthetic NEW session of the runner account after the revoke. */
    private function runnerQuery(): \Closure
    {
        return function (string $sql): array {
            $state = $this->server;
            if ($state['fail'] !== null && str_contains($sql, $state['fail'])) {
                throw new RuntimeException('synthetic probe failure');
            }
            if (str_starts_with($sql, 'SELECT USER() AS login_user')) {
                return [$state['runner']];
            }
            if ($sql === 'SHOW GRANTS FOR CURRENT_USER()') {
                return array_map(fn ($g) => ['Grants for uim_qa3316_batchd@%' => $g], $state['runner_grants']);
            }
            if (str_contains($sql, 'information_schema.SCHEMATA')) {
                return array_map(fn ($s) => ['SCHEMA_NAME' => $s], $state['runner_schemas']);
            }
            throw new RuntimeException('unexpected synthetic statement: '.$sql);
        };
    }

    private function utc(int $timestamp): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $timestamp);
    }

    private function refuses(callable $callable): bool
    {
        try {
            $callable();
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }
}
