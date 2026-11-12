<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Phase 8.10: offline review of the prepared Batch D witness evidence and revocation
 * observation. Every "database" answer comes from a synthetic in-process query function; no
 * MySQL, Docker, application boot, ledger write, grant, revoke or case execution occurs.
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

    /** @var array<string, mixed> synthetic server state the fake query function answers from */
    private array $server;

    private int $ledgerReads = 0;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-witness.php';
        $this->server = ['account' => 'uim_qa3316_batchd_ro@%', 'grants' => \Qa3316BatchDWitness::expectedGrants(self::SCHEMA),
            'sessions' => 0, 'tables' => \Qa3316BatchDBaseline::REQUIRED_TABLES, 'migrations' => 45,
            'ledger' => [[1, str_repeat('1', 64)], [2, str_repeat('2', 64)]], 'ledger_after' => null,
            'privileges' => array_fill_keys(array_keys(\Qa3316BatchDWitness::PRIVILEGE_TABLES), 0), 'fail' => null];
        $this->ledgerReads = 0;
    }

    protected function tearDown(): void
    {
        foreach (['UIM_QA_LOCK_FD', 'UIM_QA_BATCHD_APPROVAL_ID', 'DB_USERNAME'] as $key) {
            putenv($key);
        }
    }

    public function test_complete_evidence_is_bound_to_the_result_and_allows_only_witnessed(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $this->assertSame('complete', $evidence['status']);
        $this->assertSame([], $evidence['findings']);
        $this->assertSame(\Qa3316BatchDWitness::EVIDENCE_KEYS, array_keys($evidence));
        $this->assertSame(self::AFTER, $evidence['ledger_head']);
        $this->assertSame($sha, $evidence['result_sha256']);
        $this->assertSame(hash('sha256', \Qa3316BatchDLifecycle::encode($handoff)), $evidence['handoff_sha256']);
        $this->assertSame(2, $evidence['ledger']['count']);
        $this->assertSame('witnessed', \Qa3316BatchDWitness::witnessedState($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60));
        $this->assertSame($evidence, json_decode(\Qa3316BatchDWitness::encode($evidence), true, 16, JSON_THROW_ON_ERROR));
    }

    public function test_tampered_evidence_and_foreign_bindings_refuse(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $verify = fn (array $e, ?array $r = null, ?string $s = null, ?array $h = null, ?array $b = null) => \Qa3316BatchDWitness::assertEvidence($e, $r ?? $result, $s ?? $sha, $h ?? $handoff, $b ?? $baseline, self::NOW + 60);

        $forged = array_replace($evidence['ledger'], ['digest' => str_repeat('e', 64)]);
        foreach ([
            'format' => ['format' => 'uim-qa3316-batchd-witness-evidence-v0'],
            'schema' => ['schema' => 'test_uim_qa3316_batchd_c02'],
            'run uuid' => ['run_uuid' => '22222222-2222-4222-8222-222222222222'],
            'source' => ['source_sha256' => str_repeat('b', 64)],
            'ledger head' => ['ledger_head' => self::BEFORE],
            'result hash' => ['result_sha256' => str_repeat('e', 64)],
            'handoff hash' => ['handoff_sha256' => str_repeat('e', 64)],
            'collected before handoff' => ['collected_at' => $this->utc(self::NOW - 60)],
            'collected in the future' => ['collected_at' => $this->utc(self::NOW + 3600)],
            'runner identity' => ['identity' => array_replace($evidence['identity'], ['account' => 'uim_qa3316_batchd@%'])],
            'missing PROCESS grant' => ['identity' => array_replace($evidence['identity'], ['grants' => array_values(array_filter($evidence['identity']['grants'], fn ($g) => ! str_contains($g, 'PROCESS')))])],
            'foreign server' => ['identity' => array_replace($evidence['identity'], ['server_uuid' => '00000000-0000-0000-0000-000000000000'])],
            'forged ledger digest' => ['ledger' => $forged, 'ledger_recheck' => $forged],
            'relabelled open session' => ['runner_sessions' => 1],
            'relabelled table change' => ['tables' => ['users']],
            'relabelled ledger move' => ['ledger_recheck' => array_replace($evidence['ledger'], ['count' => 1, 'max_id' => 1, 'row_digests' => [[1, str_repeat('1', 64)]], 'digest' => \Qa3316BatchDWitness::ledgerDigest([[1, str_repeat('1', 64)]])])],
            'status incomplete' => ['status' => 'incomplete', 'failed_step' => 'ledger'],
            'extra key' => ['approved' => true],
        ] as $label => $change) {
            $this->assertTrue($this->refuses(fn () => $verify(array_replace($evidence, $change))), $label);
        }

        // The evidence binds to exactly this result, handoff and baseline.
        $other = array_replace($result, ['exit_status' => 0, 'finished_at' => $this->utc(self::NOW - 1)]);
        $this->assertTrue($this->refuses(fn () => $verify($evidence, $other, hash('sha256', \Qa3316BatchDLifecycle::encode($other)))));
        $this->assertTrue($this->refuses(fn () => $verify($evidence, b: array_replace($baseline, ['audit_rows' => 1]))));
        $this->assertTrue($this->refuses(fn () => $verify($evidence, b: array_replace($baseline, ['schema' => 'test_uim_qa3316_batchd_c02']))));
        $this->assertTrue($this->refuses(fn () => $verify($evidence, h: array_replace($handoff, ['created_at' => $this->utc(self::NOW + 1)]))));

        // Collection refuses a failed result or a foreign baseline before reading anything.
        $reads = $this->ledgerReads;
        $failed = array_replace($result, ['exit_status' => 1]);
        $failedSha = hash('sha256', \Qa3316BatchDLifecycle::encode($failed));
        $this->assertTrue($this->refuses(fn () => $this->collect($failed, $failedSha, \Qa3316BatchDLifecycle::witnessHandoff($failed, $failedSha, $this->utc(self::NOW)), $baseline)));
        $this->assertTrue($this->refuses(fn () => $this->collect($result, $sha, $handoff, array_replace($baseline, ['source_sha256' => str_repeat('b', 64)]))));
        $this->assertSame($reads, $this->ledgerReads);
    }

    public function test_mismatched_and_incomplete_collections_are_preserved_and_never_verify(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        foreach ([
            'runner-session-open' => ['sessions' => 1],
            'tables-changed-since-baseline' => ['tables' => [...\Qa3316BatchDBaseline::REQUIRED_TABLES, 'unexpected_table']],
            'migrations-changed-since-baseline' => ['migrations' => 46],
            'ledger-changed-during-collection' => ['ledger_after' => [[1, str_repeat('1', 64)], [2, str_repeat('2', 64)], [3, str_repeat('3', 64)]]],
        ] as $finding => $state) {
            $this->setUp();
            $this->server = array_replace($this->server, $state);
            $evidence = $this->collect($result, $sha, $handoff, $baseline);
            $this->assertSame('mismatch', $evidence['status'], $finding);
            $this->assertSame([$finding], $evidence['findings'], $finding);
            $this->assertNotNull($evidence['ledger'], 'the collected data is kept with the finding');
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60)), $finding);
            // Relabelling the preserved document does not make it verify.
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence(array_replace($evidence, ['status' => 'complete', 'findings' => []]), $result, $sha, $handoff, $baseline, self::NOW + 60)), $finding.' relabelled');
        }

        foreach (['identity' => 'SELECT DATABASE()', 'runner_sessions' => 'PROCESSLIST', 'ledger' => 'SHA2(', 'tables' => 'information_schema.TABLES'] as $step => $needle) {
            $this->setUp();
            $this->server['fail'] = $needle;
            $evidence = $this->collect($result, $sha, $handoff, $baseline);
            $this->assertSame('incomplete', $evidence['status'], $step);
            $this->assertSame($step, $evidence['failed_step'], $step);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertEvidence($evidence, $result, $sha, $handoff, $baseline, self::NOW + 60)), $step);
        }
        // A wrong account or grant set is an incomplete identity step, not evidence.
        $this->setUp();
        $this->server['account'] = 'uim_qa3316_batchd@%';
        $this->assertSame('identity', $this->collect($result, $sha, $handoff, $baseline)['failed_step']);
        $this->setUp();
        $this->server['grants'] = [...\Qa3316BatchDWitness::expectedGrants(self::SCHEMA), 'GRANT INSERT ON `mysql`.`db` TO `uim_qa3316_batchd_ro`@`%`'];
        $this->assertSame('identity', $this->collect($result, $sha, $handoff, $baseline)['failed_step']);
    }

    public function test_the_witness_never_runs_in_the_runner_context_and_stays_read_only(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        foreach (['UIM_QA_LOCK_FD=4', 'UIM_QA_BATCHD_APPROVAL_ID=batchd-approval-01', 'DB_USERNAME=uim_qa3316_batchd'] as $assignment) {
            putenv($assignment);
            $this->assertTrue($this->refuses(fn () => $this->collect($result, $sha, $handoff, $baseline)), $assignment);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::observe($this->query(), $result, $sha, $handoff, null, $this->utc(self::NOW + 30))), $assignment);
            putenv(explode('=', $assignment)[0]);
        }

        foreach (['UPDATE security_audit_events SET actor_id = 1', 'KILL 12', 'SELECT 1; KILL 12', 'SELECT id INTO OUTFILE \'/x\' FROM users',
            'SELECT authentication_string FROM mysql.user', 'SET GLOBAL read_only = 1', 'SELECT GET_LOCK(\'x\', 1)', 'SHOW GRANTS FOR \'root\'@\'%\'',
            'SELECT 1 -- x', 'SELECT * FROM users FOR UPDATE', 'DELETE FROM mysql.db'] as $sql) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertReadOnly($sql)), $sql);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::connect()));

        $source = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-witness.php');
        foreach (['new PDO', 'mysqli', 'proc_open', 'shell_exec', 'file_put_contents', 'fopen(', "'KILL ", '"KILL ', 'REVOKE ', 'DROP ', 'CREATE '] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        // Review text only: read grants, no write privilege, no runner account.
        $sql = \Qa3316BatchDWitness::observerGrantSql();
        $this->assertMatchesRegularExpression('/\A(?:GRANT (?:PROCESS ON \*\.\*|SELECT ON `mysql`\.`[a-z_]+`) TO \'uim_qa3316_batchd_ro\'@\'%\';\n?)+\z/', $sql);
    }

    public function test_revocation_needs_an_independent_post_revoke_observation(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $evidenceSha = hash('sha256', \Qa3316BatchDWitness::encode($evidence));
        $receipt = $this->receipt($result, $sha, $handoff);
        $observation = \Qa3316BatchDWitness::observe($this->query(), $result, $sha, $handoff, $evidenceSha, $this->utc(self::NOW + 30));
        $this->assertSame('complete', $observation['status']);
        \Qa3316BatchDWitness::assertObservation($observation, $result, $sha, $handoff, $evidence, $receipt, self::NOW + 60);

        foreach ([
            'observed before the revoke' => ['observed_at' => $this->utc(self::NOW + 10)],
            'other evidence' => ['evidence_sha256' => str_repeat('e', 64)],
            'no evidence for a clean run' => ['evidence_sha256' => null],
            'other run' => ['run_uuid' => '22222222-2222-4222-8222-222222222222'],
            'relabelled open session' => ['runner_sessions' => 1],
            'relabelled remaining grant' => ['runner_privilege_rows' => array_replace($observation['runner_privilege_rows'], ['db' => 1])],
            'runner identity' => ['identity' => array_replace($observation['identity'], ['account' => 'uim_qa3316_batchd@%'])],
            'incomplete' => ['status' => 'incomplete', 'failed_step' => 'runner_sessions'],
        ] as $label => $change) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertObservation(array_replace($observation, $change), $result, $sha, $handoff, $evidence, $receipt, self::NOW + 60)), $label);
        }

        foreach (['runner-session-open' => ['sessions' => 1], 'runner-privilege-remains:db' => ['privileges' => array_replace($this->server['privileges'], ['db' => 1])],
            'runner-privilege-remains:role_edges' => ['privileges' => array_replace($this->server['privileges'], ['role_edges' => 1])]] as $finding => $state) {
            $saved = $this->server;
            $this->server = array_replace($this->server, $state);
            $mismatch = \Qa3316BatchDWitness::observe($this->query(), $result, $sha, $handoff, $evidenceSha, $this->utc(self::NOW + 30));
            $this->server = $saved;
            $this->assertSame('mismatch', $mismatch['status'], $finding);
            $this->assertSame([$finding], $mismatch['findings'], $finding);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDWitness::assertObservation($mismatch, $result, $sha, $handoff, $evidence, $receipt, self::NOW + 60)), $finding);
        }
        $this->server['fail'] = 'mysql`.`procs_priv';
        $incomplete = \Qa3316BatchDWitness::observe($this->query(), $result, $sha, $handoff, $evidenceSha, $this->utc(self::NOW + 30));
        $this->assertSame(['incomplete', 'runner_privilege_rows'], [$incomplete['status'], $incomplete['failed_step']]);
    }

    public function test_a_clean_run_reaches_revoked_only_with_verified_evidence_and_observation(): void
    {
        [$result, $sha, $handoff, $baseline] = $this->clean();
        $evidence = $this->collect($result, $sha, $handoff, $baseline);
        $receipt = $this->receipt($result, $sha, $handoff);
        $observation = \Qa3316BatchDWitness::observe($this->query(), $result, $sha, $handoff, hash('sha256', \Qa3316BatchDWitness::encode($evidence)), $this->utc(self::NOW + 30));
        $now = self::NOW + 60;
        $this->assertSame('revoked', \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation, $evidence, $baseline));
        $this->assertContains('witnessed', \Qa3316BatchD::TRANSITIONS['ran']);
        $this->assertContains('revoked', \Qa3316BatchD::TRANSITIONS['witnessed']);

        // Without evidence, without an observation, or with a mismatched one: refused.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, null, $evidence, $baseline)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, array_replace($observation, ['runner_sessions' => 1]), $evidence, $baseline)));
        $mismatch = array_replace($evidence, ['status' => 'mismatch', 'findings' => ['runner-session-open'], 'runner_sessions' => 1]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $result, $sha, $handoff, $now, $observation, $mismatch, $baseline)));
        // The owner receipt's own checks still apply: a leftover grant refuses even when observed clean.
        $leftover = array_replace($receipt, ['grants' => [self::USAGE, 'GRANT SELECT ON `test\\_uim\\_qa3316\\_batchd\\_c01`.* TO `uim_qa3316_batchd`@`%`']]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($leftover, $result, $sha, $handoff, $now, $observation, $evidence, $baseline)));
    }

    public function test_a_failed_case_still_ends_failed_revoked_without_evidence_but_with_an_observation(): void
    {
        [$result] = $this->clean();
        $failed = array_replace($result, ['exit_status' => 1]);
        $sha = hash('sha256', \Qa3316BatchDLifecycle::encode($failed));
        $handoff = \Qa3316BatchDLifecycle::witnessHandoff($failed, $sha, $this->utc(self::NOW));
        $receipt = $this->receipt($failed, $sha, $handoff);
        $observation = \Qa3316BatchDWitness::observe($this->query(), $failed, $sha, $handoff, null, $this->utc(self::NOW + 30));
        $now = self::NOW + 60;
        $this->assertSame('failed-revoked', \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $sha, $handoff, $now, $observation));
        $this->assertContains('failed-revoked', \Qa3316BatchD::TRANSITIONS['failed']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $sha, $handoff, $now)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $sha, $handoff, $now, array_replace($observation, ['evidence_sha256' => str_repeat('e', 64)]))));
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

    /** @param array<string, mixed> $result @param array<string, mixed> $handoff @return array<string, mixed> */
    private function receipt(array $result, string $sha, array $handoff): array
    {
        return \Qa3316BatchDLifecycle::revocation($result, $sha, hash('sha256', \Qa3316BatchDLifecycle::encode($handoff)), [self::USAGE], $this->utc(self::NOW + 20));
    }

    /** @return array<string, mixed> */
    private function collect(array $result, string $sha, array $handoff, array $baseline): array
    {
        return \Qa3316BatchDWitness::collect($this->query(), $result, $sha, $handoff, $baseline, $this->utc(self::NOW + 10));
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
                return array_map(fn ($i) => ['COLUMN_NAME' => $i === 0 ? 'id' : 'column_'.$i], range(0, 23));
            }
            if (str_contains($sql, 'SHA2(')) {
                $this->ledgerReads++;
                $rows = $this->ledgerReads > 1 && $state['ledger_after'] !== null ? $state['ledger_after'] : $state['ledger'];

                return array_map(fn ($r) => ['id' => (string) $r[0], 'row_digest' => $r[1]], $rows);
            }
            if (preg_match('/FROM `mysql`\.`([a-z_]+)`/', $sql, $match) === 1) {
                return [['row_count' => (string) $state['privileges'][$match[1]]]];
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
