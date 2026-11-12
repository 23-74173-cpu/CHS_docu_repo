<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Offline only: pure plan/receipt/grant contracts for the prepared 3316 Batch D baseline.
 * No database, Docker, application boot, ledger or case execution.
 */
final class Qa3316BatchDBaselineTest extends TestCase
{
    private const APPROVAL = 'batchd-d3-case01';

    private const RETRY = 'batchd-d3-case01r1';

    private const NOW = 1_800_000_000;

    private const SOURCE = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private string $expires;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-baseline.php';
        $this->expires = gmdate('Y-m-d\TH:i:s\Z', self::NOW + 1800);
    }

    public function test_plan_names_exactly_one_schema_and_requires_a_separate_retry_approval(): void
    {
        $plan = \Qa3316BatchDBaseline::plan(1, 0, self::APPROVAL, $this->expires, self::NOW);
        $this->assertSame(['case' => 1, 'attempt' => 0, 'schema' => 'test_uim_qa3316_batchd_c01', 'approval_id' => self::APPROVAL], $plan);
        $this->assertSame('test_uim_qa3316_batchd_c01r2', \Qa3316BatchDBaseline::plan(1, 2, self::APPROVAL, $this->expires, self::NOW, self::RETRY)['schema']);

        foreach ([
            'no retry approval' => fn () => \Qa3316BatchDBaseline::plan(1, 1, self::APPROVAL, $this->expires, self::NOW),
            'reused approval' => fn () => \Qa3316BatchDBaseline::plan(1, 1, self::APPROVAL, $this->expires, self::NOW, self::APPROVAL),
            'retry on first attempt' => fn () => \Qa3316BatchDBaseline::plan(1, 0, self::APPROVAL, $this->expires, self::NOW, self::RETRY),
            'attempt too high' => fn () => \Qa3316BatchDBaseline::plan(1, 10, self::APPROVAL, $this->expires, self::NOW, self::RETRY),
            'case 0' => fn () => \Qa3316BatchDBaseline::plan(0, 0, self::APPROVAL, $this->expires, self::NOW),
            'case 52' => fn () => \Qa3316BatchDBaseline::plan(52, 0, self::APPROVAL, $this->expires, self::NOW),
            'short approval' => fn () => \Qa3316BatchDBaseline::plan(1, 0, 'short', $this->expires, self::NOW),
            'expired' => fn () => \Qa3316BatchDBaseline::plan(1, 0, self::APPROVAL, gmdate('Y-m-d\TH:i:s\Z', self::NOW), self::NOW),
            'too far ahead' => fn () => \Qa3316BatchDBaseline::plan(1, 0, self::APPROVAL, gmdate('Y-m-d\TH:i:s\Z', self::NOW + 4000), self::NOW),
            'local time' => fn () => \Qa3316BatchDBaseline::plan(1, 0, self::APPROVAL, gmdate('Y-m-d\TH:i:s', self::NOW + 1800), self::NOW),
        ] as $label => $call) {
            $this->assertTrue($this->refuses($call), $label);
        }
    }

    public function test_a_complete_receipt_is_accepted_and_every_field_must_match(): void
    {
        $plan = \Qa3316BatchDBaseline::plan(1, 0, self::APPROVAL, $this->expires, self::NOW);
        $receipt = $this->receipt();
        \Qa3316BatchDBaseline::assertReceipt($receipt, $plan, self::SOURCE, self::NOW);
        $changes = [
            'schema' => ['schema' => 'test_uim_qa3316_batchd_c02'],
            'attempt' => ['attempt' => 1],
            'approval' => ['approval_id' => 'batchd-d3-case02'],
            'source' => ['source_sha256' => str_repeat('b', 64)],
            'account' => ['runner_account' => 'uim_qa3316_batchd_ro@%'],
            'server' => ['server_uuid' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897d'],
            'migrations' => ['migrations' => 0],
            'audit rows' => ['audit_rows' => 1],
            'table missing' => ['tables' => ['users', 'migrations', 'documents', 'folders']],
            'future receipt' => ['created_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 3600)],
            'local time' => ['created_at' => gmdate('Y-m-d\TH:i:s', self::NOW)],
            'extra key' => ['note' => 'ok'],
        ];
        foreach ($changes as $label => $change) {
            $tampered = $receipt;
            foreach ($change as $key => $value) {
                $tampered[$key] = $value;
            }
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertReceipt($tampered, $plan, self::SOURCE, self::NOW)), $label);
        }
        unset($receipt['server_uuid']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertReceipt($receipt, $plan, self::SOURCE, self::NOW)));
    }

    public function test_the_owner_can_render_the_d3_receipt_and_every_measurement_is_rechecked(): void
    {
        $plan = \Qa3316BatchDBaseline::plan(1, 0, self::APPROVAL, $this->expires, self::NOW);
        $created = gmdate('Y-m-d\TH:i:s\Z', self::NOW - 60);
        $receipt = \Qa3316BatchDBaseline::renderReceipt($plan, self::SOURCE, 45, \Qa3316BatchDBaseline::REQUIRED_TABLES, 0, $created, self::NOW);
        $this->assertSame(\Qa3316BatchDBaseline::RECEIPT_KEYS, array_keys($receipt));
        \Qa3316BatchDBaseline::assertReceipt($receipt, $plan, self::SOURCE, self::NOW);

        foreach ([
            'no migrations' => fn () => \Qa3316BatchDBaseline::renderReceipt($plan, self::SOURCE, 0, \Qa3316BatchDBaseline::REQUIRED_TABLES, 0, $created, self::NOW),
            'pre-seeded audit' => fn () => \Qa3316BatchDBaseline::renderReceipt($plan, self::SOURCE, 45, \Qa3316BatchDBaseline::REQUIRED_TABLES, 1, $created, self::NOW),
            'missing table' => fn () => \Qa3316BatchDBaseline::renderReceipt($plan, self::SOURCE, 45, ['users', 'migrations'], 0, $created, self::NOW),
            'future receipt' => fn () => \Qa3316BatchDBaseline::renderReceipt($plan, self::SOURCE, 45, \Qa3316BatchDBaseline::REQUIRED_TABLES, 0, gmdate('Y-m-d\TH:i:s\Z', self::NOW + 3600), self::NOW),
        ] as $label => $call) {
            $this->assertTrue($this->refuses($call), $label);
        }
    }

    public function test_freshness_and_migration_invariants_refuse_pre_seeded_state(): void
    {
        \Qa3316BatchDBaseline::assertFresh(['mysql', 'test_uim_qa3316_batchd_c00'], 'test_uim_qa3316_batchd_c01');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertFresh(['test_uim_qa3316_batchd_c01'], 'test_uim_qa3316_batchd_c01')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertFresh([], 'test_uim_local_b4d_c01')));
        \Qa3316BatchDBaseline::assertMigrated(45, \Qa3316BatchDBaseline::REQUIRED_TABLES, 0);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertMigrated(0, \Qa3316BatchDBaseline::REQUIRED_TABLES, 0)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertMigrated(45, \Qa3316BatchDBaseline::REQUIRED_TABLES, 1)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertMigrated(45, ['users', 'migrations'], 0)));
    }

    public function test_grants_must_be_exactly_usage_plus_the_escaped_case_grant(): void
    {
        $schema = 'test_uim_qa3316_batchd_c01';
        $usage = 'GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`';
        $grant = 'GRANT '.implode(', ', \Qa3316BatchD::RUNNER_PRIVILEGES).' ON `test\_uim\_qa3316\_batchd\_c01`.* TO `uim_qa3316_batchd`@`%`';
        \Qa3316BatchDBaseline::assertProvisioned($schema, [$usage, $grant]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertProvisioned($schema, [$usage])));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertProvisioned($schema, [$usage, $grant, 'GRANT ALL ON *.* TO `uim_qa3316_batchd`@`%`'])));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertProvisioned($schema, [$usage, str_replace('SELECT, ', '', $grant)])));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertProvisioned($schema, [$usage, str_replace('DROP, ', '', $grant)])));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertProvisioned($schema, [$usage, str_replace('c01', 'c02', $grant)])));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertProvisioned($schema, [$usage, str_replace('`%`', '`localhost`', $grant)])));
    }

    public function test_revocation_requires_a_closed_session_before_usage_only(): void
    {
        $usage = ['GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`'];
        \Qa3316BatchDBaseline::assertRevoked(true, $usage);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertRevoked(false, $usage)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertRevoked(true, [])));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDBaseline::assertRevoked(true, [...$usage, 'GRANT SELECT ON `x`.* TO `uim_qa3316_batchd`@`%`'])));
    }

    /** @return array<string, mixed> */
    private function receipt(): array
    {
        return ['schema' => 'test_uim_qa3316_batchd_c01', 'attempt' => 0, 'source_sha256' => self::SOURCE,
            'approval_id' => self::APPROVAL, 'migrations' => 45, 'tables' => \Qa3316BatchDBaseline::REQUIRED_TABLES,
            'audit_rows' => 0, 'runner_account' => 'uim_qa3316_batchd@%',
            'server_uuid' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c',
            'created_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW - 60)];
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
