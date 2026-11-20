<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Offline only: pure checks. No database, Docker, application boot or Batch D test execution. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316BatchDTest extends TestCase
{
    private const USAGE = 'GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`';

    private const ALL = 'SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES';

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d.php';
    }

    private function refuses(callable $check): bool
    {
        try {
            $check();
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }

    private static function caseGrant(string $schema, string $privileges = self::ALL): string
    {
        return 'GRANT '.$privileges.' ON `'.str_replace('_', '\\_', $schema).'`.* TO `uim_qa3316_batchd`@`%`';
    }

    public function test_inventory_keeps_27_methods_and_51_cases_in_option_b_order_with_3316_names(): void
    {
        $cases = \Qa3316BatchD::cases();
        $prepared = \LocalQaBatchD::cases();
        $this->assertCount(51, $cases);
        $this->assertCount(27, array_unique(array_column($cases, 'method')));
        $this->assertSame(array_column($prepared, 'method'), array_column($cases, 'method'));
        $this->assertSame(array_column($prepared, 'dataset'), array_column($cases, 'dataset'));
        $this->assertSame('test_uim_qa3316_batchd_c01', $cases[0]['schema']);
        $this->assertSame('test_uim_qa3316_batchd_c51', $cases[50]['schema']);
        foreach ($cases as $offset => $case) {
            $this->assertSame($offset + 1, $case['case']);
            $this->assertMatchesRegularExpression('/\Atest_uim_qa3316_batchd_c[0-9]{2}\z/', $case['schema']);
            $this->assertStringNotContainsString('b4d', $case['schema']);
        }
        $this->assertCount(51, array_unique(array_column($cases, 'schema')));
        // Datasets: 3 rejected proofs, 22 protected routes, 2 archive families.
        $this->assertSame(['missing', 'wrong', 'target-not-actor'], array_slice(array_column($cases, 'dataset'), 0, 3));
        $this->assertCount(27, array_filter(array_column($cases, 'dataset'), fn ($dataset) => $dataset !== null));
    }

    public function test_case_and_retry_schema_names_are_bounded(): void
    {
        $this->assertSame('test_uim_qa3316_batchd_c07', \Qa3316BatchD::schemaFor(7));
        $this->assertSame('test_uim_qa3316_batchd_c07r1', \Qa3316BatchD::schemaFor(7, 1));
        $this->assertSame('test_uim_qa3316_batchd_c51r9', \Qa3316BatchD::schemaFor(51, 9));
        foreach ([[0, 0], [52, 0], [-1, 0], [1, -1], [1, 10]] as [$case, $attempt]) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::schemaFor($case, $attempt)), "$case/$attempt");
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::casePlan(0)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::casePlan(52)));
    }

    public function test_selector_is_anchored_and_selection_admits_exactly_one_case(): void
    {
        $this->assertSame('/\ATests\\\\Feature\\\\BatchDProtectedActionsTest\:\:test_assignment_removal_rejects_invalid_actor_proof_without_mutation with data set "missing"\z/', \Qa3316BatchD::selector(1));
        \Qa3316BatchD::assertSelection(['tests/Feature/BatchDProtectedActionsTest.php', '--filter', \Qa3316BatchD::selector(4)], 4);
        $selector = \Qa3316BatchD::selector(4);
        foreach ([
            [],
            ['tests/Feature/BatchDProtectedActionsTest.php'],
            ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', \Qa3316BatchD::selector(5)],
            ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', 'test_remove_all'],
            ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', '/.*/'],
            ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', $selector, '--filter', \Qa3316BatchD::selector(5)],
            ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', $selector, '--group', 'default'],
            ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', $selector, '--repeat', '2'],
            ['tests/Feature', '--filter', $selector],
            ['tests/Feature/SecurityAuditTest.php', '--filter', $selector],
            ['--filter', $selector, 'tests/Feature/BatchDProtectedActionsTest.php'],
        ] as $arguments) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertSelection($arguments, 4)), json_encode($arguments));
        }
    }

    public function test_selectors_match_exactly_one_listed_test_without_running_any(): void
    {
        $root = dirname(__DIR__, 2);
        // --list-tests enumerates names only: no setUp, no createApplication, no test body.
        foreach ([1, 4, 33, 39, 51] as $case) {
            $output = [];
            exec('cd '.escapeshellarg($root).' && env -i PATH=/usr/bin:/bin '.escapeshellarg(PHP_BINARY).' vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --list-tests --filter '.escapeshellarg(\Qa3316BatchD::selector($case)).' tests/Feature/BatchDProtectedActionsTest.php 2>&1', $output, $code);
            $listed = array_values(array_filter($output, fn ($line) => str_starts_with($line, ' - ')));
            $this->assertSame(0, $code, implode("\n", $output));
            $this->assertCount(1, $listed, "case $case: ".implode("\n", $output));
            $this->assertStringContainsString(\Qa3316BatchD::casePlan($case)['method'], $listed[0]);
        }
    }

    public function test_target_refuses_protected_reset_browser_audit_and_option_b_schemas(): void
    {
        \Qa3316BatchD::assertTarget('127.0.0.1', '3316', 'test_uim_qa3316_batchd_c07', 'uim_qa3316_batchd', 7, 0);
        foreach ([...\Qa3316BatchD::REFUSED_SCHEMAS, 'test_uim_local_b4d_20261106', 'test_uim_local_b4d_20261106_c07'] as $schema) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertTarget('127.0.0.1', '3316', $schema, 'uim_qa3316_batchd', 7, 0)), $schema);
        }
        foreach ([
            ['127.0.0.1', '3315', 'test_uim_qa3316_batchd_c07', 'uim_qa3316_batchd', 7, 0],
            ['localhost', '3316', 'test_uim_qa3316_batchd_c07', 'uim_qa3316_batchd', 7, 0],
            ['127.0.0.1', '3316', 'test_uim_qa3316_batchd_c08', 'uim_qa3316_batchd', 7, 0],
            ['127.0.0.1', '3316', 'test_uim_qa3316_batchd_c07', 'uim_qa3316_batchd', 7, 1],
            ['127.0.0.1', '3316', 'test_uim_qa3316_batchd_c07', 'uim_local_b4d', 7, 0],
            ['127.0.0.1', '3316', 'test_uim_qa3316_batchd_c07', 'uim_qa3316_batchd_ro', 7, 0],
        ] as $target) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertTarget(...$target)), implode('|', $target));
        }
    }

    public function test_runner_holds_exactly_one_case_grant_and_nothing_cumulative(): void
    {
        $schema = 'test_uim_qa3316_batchd_c07';
        \Qa3316BatchD::assertRunnerGrants([self::USAGE, self::caseGrant($schema)], $schema);
        \Qa3316BatchD::assertVisibleSchemas([$schema], $schema);
        foreach ([
            'cumulative previous case' => [self::USAGE, self::caseGrant('test_uim_qa3316_batchd_c06'), self::caseGrant($schema)],
            'pattern grant' => [self::USAGE, 'GRANT '.self::ALL.' ON `test\_uim\_qa3316\_batchd\_c%`.* TO `uim_qa3316_batchd`@`%`'],
            'unescaped' => [self::USAGE, 'GRANT '.self::ALL.' ON `'.$schema.'`.* TO `uim_qa3316_batchd`@`%`'],
            'wrong case' => [self::USAGE, self::caseGrant('test_uim_qa3316_batchd_c08')],
            'missing drop' => [self::USAGE, self::caseGrant($schema, 'SELECT, INSERT, UPDATE, DELETE, CREATE, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES')],
            'extra trigger' => [self::USAGE, self::caseGrant($schema, self::ALL.', TRIGGER')],
            'all privileges' => [self::USAGE, self::caseGrant($schema, 'ALL PRIVILEGES')],
            'grant option' => [self::USAGE, self::caseGrant($schema).' WITH GRANT OPTION'],
            'global' => ['GRANT SELECT ON *.* TO `uim_qa3316_batchd`@`%`', self::caseGrant($schema)],
            'usage only' => [self::USAGE],
        ] as $label => $grants) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertRunnerGrants($grants, $schema)), $label);
        }
        foreach ([[], ['test_uim_qa3316_batchd_c06', $schema], ['test_uim_qa3316_phpunit']] as $schemas) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertVisibleSchemas($schemas, $schema)));
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertRunnerGrants([self::USAGE, self::caseGrant('test_uim_qa3316_phpunit')], 'test_uim_qa3316_phpunit')));
    }

    public function test_revocation_must_leave_usage_only(): void
    {
        \Qa3316BatchD::assertRevoked([self::USAGE]);
        foreach ([[], [self::USAGE, self::caseGrant('test_uim_qa3316_batchd_c07')], [self::USAGE, self::USAGE], ['GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`localhost`']] as $grants) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertRevoked($grants)));
        }
    }

    public function test_approval_window_and_source_digest_fail_closed(): void
    {
        $now = 1_800_000_000;
        $soon = gmdate('Y-m-d\TH:i:s\Z', $now + 1800);
        \Qa3316BatchD::assertApproval('owner-D3-case07', $soon, $now);
        foreach ([
            ['', $soon], ['short', $soon], ['bad id!', $soon], [str_repeat('a', 81), $soon],
            ['owner-D3-case07', ''], ['owner-D3-case07', gmdate('Y-m-d\TH:i:s\Z', $now)], ['owner-D3-case07', gmdate('Y-m-d\TH:i:s\Z', $now - 1)],
            ['owner-D3-case07', gmdate('Y-m-d\TH:i:s\Z', $now + 3601)], ['owner-D3-case07', gmdate('Y-m-d H:i:s', $now + 60)], ['owner-D3-case07', '2027-02-30T00:00:00Z'],
        ] as [$id, $expiry]) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertApproval($id, $expiry, $now)), "$id|$expiry");
        }
        $digest = hash('sha256', 'reviewed source');
        \Qa3316BatchD::assertSourceDigest($digest, $digest);
        foreach ([['', $digest], [strtoupper($digest), $digest], [$digest, hash('sha256', 'changed')], ['0', '0']] as [$approved, $actual]) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertSourceDigest($approved, $actual)));
        }
    }

    public function test_lifecycle_progresses_only_after_confirmed_revocation(): void
    {
        $usage = [self::USAGE];
        \Qa3316BatchD::assertCanStart([], 1, 0, null, $usage);
        $ledger = [];
        foreach (['created', 'granted', 'running', 'ran', 'witnessed', 'revoked'] as $state) {
            $ledger = \Qa3316BatchD::transition($ledger, 'test_uim_qa3316_batchd_c01', $state);
        }
        \Qa3316BatchD::assertCanStart($ledger, 2, 0, null, $usage);

        foreach (['created', 'granted', 'running', 'ran', 'witnessed', 'failed'] as $interrupted) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart([['schema' => 'test_uim_qa3316_batchd_c01', 'state' => $interrupted]], 2, 0, null, $usage)), $interrupted);
        }
        foreach (['created', 'granted', 'running', 'ran', 'witnessed', 'failed'] as $interrupted) {
            // A stale interrupted attempt beside an earlier passed case still stops progression.
            $stale = [['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'failed-revoked'], ['schema' => 'test_uim_qa3316_batchd_c01r1', 'state' => 'revoked'], ['schema' => 'test_uim_qa3316_batchd_c01r2', 'state' => $interrupted]];
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($stale, 2, 0, null, $usage)), "stale $interrupted");
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 2, 0, null, [self::USAGE, self::caseGrant('test_uim_qa3316_batchd_c01')])), 'unrevoked grant');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 1, 0, null, $usage)), 'schema reuse');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 3, 0, null, $usage)), 'skipped case 2');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart([], 2, 0, null, $usage)), 'case 1 missing');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart([['schema' => 'test_uim_qa3316_batchd_c03', 'state' => 'revoked'], ...$ledger], 2, 0, null, $usage)), 'later case in ledger');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart([['schema' => 'test_uim_qa3316_phpunit', 'state' => 'revoked']], 1, 0, null, $usage)), 'foreign schema');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart([...$ledger, ...$ledger], 2, 0, null, $usage)), 'duplicate entry');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart([['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'passed']], 2, 0, null, $usage)), 'unknown state');
    }

    public function test_failed_case_recovers_only_through_a_new_separately_approved_schema(): void
    {
        $usage = [self::USAGE];
        $ledger = [];
        foreach (['created', 'granted', 'running', 'failed', 'failed-revoked'] as $state) {
            $ledger = \Qa3316BatchD::transition($ledger, 'test_uim_qa3316_batchd_c01', $state);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 2, 0, null, $usage)), 'no progression past a failed case');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 1, 0, null, $usage)), 'no reuse of the failed schema');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 1, 1, null, $usage)), 'retry needs separate approval');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 1, 1, 'test_uim_qa3316_batchd_c01', $usage)), 'approval must name the new schema');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::assertCanStart($ledger, 1, 2, 'test_uim_qa3316_batchd_c01r2', $usage)), 'no skipped attempt');
        \Qa3316BatchD::assertCanStart($ledger, 1, 1, 'test_uim_qa3316_batchd_c01r1', $usage);
        foreach (['created', 'granted', 'running', 'ran', 'witnessed', 'revoked'] as $state) {
            $ledger = \Qa3316BatchD::transition($ledger, 'test_uim_qa3316_batchd_c01r1', $state);
        }
        \Qa3316BatchD::assertCanStart($ledger, 2, 0, null, $usage);
    }

    public function test_illegal_transitions_refuse(): void
    {
        $ledger = \Qa3316BatchD::transition([], 'test_uim_qa3316_batchd_c01', 'created');
        foreach (['running', 'revoked', 'failed-revoked', 'created', 'unknown'] as $to) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::transition($ledger, 'test_uim_qa3316_batchd_c01', $to)), $to);
        }
        $done = $ledger;
        foreach (['granted', 'running', 'ran', 'witnessed', 'revoked'] as $state) {
            $done = \Qa3316BatchD::transition($done, 'test_uim_qa3316_batchd_c01', $state);
        }
        foreach (['running', 'failed', 'granted'] as $to) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::transition($done, 'test_uim_qa3316_batchd_c01', $to)), "revoked->$to");
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::transition($ledger, 'test_uim_qa3316_batchd_c02', 'granted')), 'unknown schema');
    }

    public function test_review_sql_is_per_case_escaped_and_credential_free(): void
    {
        $grant = \Qa3316BatchD::grantSql(7);
        $this->assertStringContainsString('CREATE DATABASE `test_uim_qa3316_batchd_c07` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;', $grant);
        $this->assertSame(2, substr_count($grant, 'ON `test\_uim\_qa3316\_batchd\_c07`.* TO'));
        $this->assertDoesNotMatchRegularExpression('/\*\.\*|%`|ALL PRIVILEGES|GRANT OPTION|c06|c08/', $grant);
        $this->assertSame("REVOKE ALL PRIVILEGES ON `test\\_uim\\_qa3316\\_batchd\\_c07r1`.* FROM 'uim_qa3316_batchd'@'%';", \Qa3316BatchD::revokeSql(7, 1));
        $this->assertDoesNotMatchRegularExpression("/IDENTIFIED BY '/", \Qa3316BatchD::accountSql());
    }

    public function test_case_configuration_targets_3316_with_a_private_runtime_and_never_option_b(): void
    {
        $password = hash('sha256', 'synthetic-not-a-credential');
        $key = 'base64:'.base64_encode(random_bytes(32));
        $config = \Qa3316BatchD::configurationForCase(7, 1, $password, $key, '/tmp/opencode/batch-d-qa-fixture');
        $mysql = $config['database']['connections']['mysql'];
        $this->assertSame(['127.0.0.1', '3316', 'test_uim_qa3316_batchd_c07r1', 'uim_qa3316_batchd'], [$mysql['host'], $mysql['port'], $mysql['database'], $mysql['username']]);
        $this->assertSame(['array', 'array', 'sync', []], [$config['session']['driver'], $config['mail']['default'], $config['queue']['default'], $config['services']]);
        $this->assertSame('/tmp/opencode/batch-d-qa-fixture/documents', $config['filesystems']['disks']['documents']['root']);
        $this->assertFalse($config['committees']['allow_demo']);
        foreach ([
            [$password, $key, dirname(__DIR__, 2).'/storage/batch-d'], [$password, $key, '/tmp/other'], [$password, $key, '/tmp/opencode/batch-d-qa-x/../y'],
            [$password, 'base64:'.base64_encode('short'), '/tmp/opencode/batch-d-qa-x'], ['weak', $key, '/tmp/opencode/batch-d-qa-x'],
        ] as [$secret, $appKey, $runtime]) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::configurationForCase(7, 0, $secret, $appKey, $runtime)), $runtime);
        }
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d.php');
        $this->assertStringNotContainsString('LocalQaDatabase::configuration(', $source);
        $this->assertDoesNotMatchRegularExpression('/new PDO|->statement\(|Artisan|migrate:fresh|getenv\(/', $source);
    }

    public function test_every_arming_path_still_refuses_by_default(): void
    {
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::application()));
        $this->assertTrue($this->refuses(fn () => \LocalQaBatchD::application()));
        $feature = file_get_contents(dirname(__DIR__, 2).'/tests/Feature/BatchDProtectedActionsTest.php');
        $this->assertMatchesRegularExpression('/public function createApplication\(\): Application\s*\{[\s\S]*?return \\\\Qa3316BatchDArming::application\(\);/', $feature);
        $this->assertDoesNotMatchRegularExpression('/parent::createApplication|getenv|env\(/', $feature);
        $arming = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php');
        $this->assertStringContainsString('Qa3316BatchDHeadCustody::assertApprovedHead', $arming);
        $this->assertStringContainsString("self::assertHeldLock(self::descriptor('UIM_QA_INSTANCE_LOCK_FD')", $arming);
        $this->assertStringContainsString('Qa3316BatchD::assertApproval', $arming);
        $this->assertStringContainsString('Qa3316BatchD::assertSourceDigest', $arming);
        // Option B stays pinned and untouched.
        $this->assertSame('test_uim_local_b4d_20261106', \LocalQaDatabase::DATABASE);
        $this->assertSame('uim_local_b4d', \LocalQaDatabase::USERNAME);
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d.php').' 2>&1', $output, $code);
        $this->assertSame(2, $code);
    }
}
