<?php

namespace Tests\Unit;

use Illuminate\Database\ConnectionInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Offline only: definitions and mocked connections. No database, Docker or application boot. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316AuditProfileTest extends TestCase
{
    private const RUNNER_STAGE_ONE = [
        'GRANT USAGE ON *.* TO `uim_qa3316_audit`@`%`',
        'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit`@`%`',
    ];

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-audit-profile.php';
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

    public function test_only_the_dedicated_audit_schema_and_runner_on_3316_are_selectable(): void
    {
        \Qa3316AuditProfile::assertTarget('127.0.0.1', '3316', 'test_uim_qa3316_audit', 'uim_qa3316_audit');
        $this->assertSame('uim_qa3316_audit@%', \Qa3316AuditProfile::runnerAccount());

        foreach (\Qa3316AuditProfile::REFUSED_SCHEMAS as $schema) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertTarget('127.0.0.1', '3316', $schema, 'uim_qa3316_audit')), $schema);
        }
        foreach ([
            ['127.0.0.1', '3316', 'test_uim_qa3316_batchd_c01', 'uim_qa3316_audit'],
            ['127.0.0.1', '3316', 'test_uim_qa3316_auditx', 'uim_qa3316_audit'],
            ['127.0.0.1', '3316', 'test_uim_qa3316_audit ', 'uim_qa3316_audit'],
            ['127.0.0.1', '3316', 'TEST_UIM_QA3316_AUDIT', 'uim_qa3316_audit'],
            ['127.0.0.1', '3316', 'test_uim_qa3316_audit', 'uim_qa_phpunit'],
            ['127.0.0.1', '3316', 'test_uim_qa3316_audit', 'uim_qa3316_audit_ro'],
            ['127.0.0.1', '3315', 'test_uim_qa3316_audit', 'uim_qa3316_audit'],
            ['127.0.0.1', '3306', 'test_uim_qa3316_audit', 'uim_qa3316_audit'],
            ['localhost', '3316', 'test_uim_qa3316_audit', 'uim_qa3316_audit'],
            ['0.0.0.0', '3316', 'test_uim_qa3316_audit', 'uim_qa3316_audit'],
        ] as $target) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertTarget(...$target)), implode('|', $target));
        }
    }

    public function test_reset_and_browser_schemas_are_explicitly_refused(): void
    {
        foreach (['test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write', 'test_uim_local_b4d_20261106'] as $schema) {
            $this->assertContains($schema, \Qa3316AuditProfile::REFUSED_SCHEMAS);
        }
    }

    public function test_stage_one_grants_match_the_mysql_rendering_in_any_privilege_order(): void
    {
        \Qa3316AuditProfile::assertGrants(self::RUNNER_STAGE_ONE, 'uim_qa3316_audit', \Qa3316AuditProfile::STAGE_ONE_PRIVILEGES);
        \Qa3316AuditProfile::assertGrants([
            'GRANT USAGE ON *.* TO `uim_qa3316_audit`@`%`',
            'GRANT SELECT, INSERT, UPDATE, DELETE ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit`@`%`',
        ], 'uim_qa3316_audit', \Qa3316AuditProfile::STAGE_TWO_PRIVILEGES);
        \Qa3316AuditProfile::assertGrants([
            'GRANT USAGE ON *.* TO `uim_qa3316_audit_ro`@`%`',
            'GRANT SELECT, SHOW VIEW ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit_ro`@`%`',
        ], 'uim_qa3316_audit_ro', \Qa3316AuditProfile::WITNESS_PRIVILEGES);
        $this->addToAssertionCount(3);
    }

    public function test_unexpected_privileges_scopes_and_accounts_refuse(): void
    {
        $usage = self::RUNNER_STAGE_ONE[0];
        $scoped = fn (string $privileges, string $scope = '`test\_uim\_qa3316\_audit`', string $to = '`uim_qa3316_audit`@`%`') => 'GRANT '.$privileges.' ON '.$scope.'.* TO '.$to;
        $all = 'SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES';
        foreach ([
            'unescaped schema (wildcard)' => [$usage, $scoped($all, '`test_uim_qa3316_audit`')],
            'pattern grant' => [$usage, $scoped($all, '`test\_uim\_qa3316\_%`')],
            'other schema' => [$usage, $scoped($all, '`test\_uim\_qa3316\_phpunit`')],
            'cumulative second schema' => [...self::RUNNER_STAGE_ONE, $scoped('SELECT', '`test\_uim\_qa3316\_browser`')],
            'global privilege' => [$usage, ...array_slice(self::RUNNER_STAGE_ONE, 1), 'GRANT SELECT ON *.* TO `uim_qa3316_audit`@`%`'],
            'global usage replaced' => ['GRANT SELECT ON *.* TO `uim_qa3316_audit`@`%`', self::RUNNER_STAGE_ONE[1]],
            'all privileges' => [$usage, $scoped('ALL PRIVILEGES')],
            'missing privilege' => [$usage, $scoped('SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER')],
            'extra trigger' => [$usage, $scoped($all.', TRIGGER')],
            'duplicate privilege' => [$usage, $scoped($all.', SELECT')],
            'grant option' => [$usage, $scoped($all).' WITH GRANT OPTION'],
            'role grant' => [$usage, self::RUNNER_STAGE_ONE[1], 'GRANT `qa_role`@`%` TO `uim_qa3316_audit`@`%`'],
            'wrong host' => [$usage, $scoped($all, '`test\_uim\_qa3316\_audit`', '`uim_qa3316_audit`@`localhost`')],
            'missing usage' => [self::RUNNER_STAGE_ONE[1]],
            'empty' => [],
        ] as $label => $grants) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertGrants($grants, 'uim_qa3316_audit', \Qa3316AuditProfile::STAGE_ONE_PRIVILEGES)), $label);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertGrants(self::RUNNER_STAGE_ONE, 'uim_qa3316_audit', \Qa3316AuditProfile::STAGE_TWO_PRIVILEGES)), 'stage two must not keep DDL');
        $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertGrants(self::RUNNER_STAGE_ONE, 'uim_qa_phpunit', \Qa3316AuditProfile::STAGE_ONE_PRIVILEGES)), 'other account');
    }

    public function test_exactly_one_visible_schema_is_required(): void
    {
        \Qa3316AuditProfile::assertVisibleSchemas(['test_uim_qa3316_audit']);
        foreach ([[], ['test_uim_qa3316_phpunit'], ['test_uim_qa3316_audit', 'test_uim_qa3316_phpunit'], ['test_uim_qa3316_audit', 'test_uim_qa3316_audit']] as $schemas) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertVisibleSchemas($schemas)), json_encode($schemas));
        }
    }

    private function server(array $identity = [], array $schemas = ['test_uim_qa3316_audit'], array $grants = self::RUNNER_STAGE_ONE): ConnectionInterface
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->method('selectOne')->willReturn((object) ($identity + [
            'schema_name' => 'test_uim_qa3316_audit', 'account' => 'uim_qa3316_audit@%', 'role_name' => 'NONE',
            'version' => '8.0.45', 'uuid' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c', 'partial_revokes' => '0',
            'utc_offset' => '00:00:00', 'engine' => 'InnoDB',
        ]));
        $connection->method('select')->willReturnCallback(fn (string $sql) => str_starts_with($sql, 'SHOW GRANTS')
            ? array_map(fn ($grant) => (object) ['Grants for uim_qa3316_audit@%' => $grant], $grants)
            : array_map(fn ($schema) => (object) ['SCHEMA_NAME' => $schema], $schemas));
        $connection->expects($this->never())->method('statement');
        $connection->expects($this->never())->method('insert');

        return $connection;
    }

    public function test_server_identity_utc_partial_revokes_visibility_and_grants_are_checked(): void
    {
        \Qa3316AuditProfile::assertServer($this->server());
        foreach ([
            ['partial_revokes' => '1'], ['utc_offset' => '08:00:00'], ['role_name' => 'qa_role'], ['version' => '8.0.44'],
            ['uuid' => '00000000-0000-0000-0000-000000000000'], ['schema_name' => 'test_uim_qa3316_phpunit'],
            ['account' => 'uim_qa3316_audit@localhost'], ['engine' => 'MyISAM'],
        ] as $override) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertServer($this->server($override))), json_encode($override));
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertServer($this->server([], ['test_uim_qa3316_audit', 'test_uim_qa3316_phpunit']))));
        $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertServer($this->server([], ['test_uim_qa3316_audit'], [self::RUNNER_STAGE_ONE[0]]))));
    }

    public function test_empty_schema_check_queries_only_the_audit_schema(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->expects($this->exactly(4))->method('selectOne')
            ->willReturnCallback(function (string $sql, array $bindings, bool $read): object {
                $this->assertSame(['test_uim_qa3316_audit'], $bindings);
                $this->assertFalse($read);

                return (object) ['object_count' => 0];
            });
        \Qa3316AuditProfile::assertEmpty($connection);

        $nonEmpty = $this->createStub(ConnectionInterface::class);
        $nonEmpty->method('selectOne')->willReturn((object) ['object_count' => 1]);
        $this->assertTrue($this->refuses(fn () => \Qa3316AuditProfile::assertEmpty($nonEmpty)));
    }

    public function test_baseline_sources_are_the_frozen_52_paths_without_the_ledger(): void
    {
        $paths = \Qa3316AuditProfile::sources();
        $this->assertCount(52, $paths);
        $this->assertSame(\FreshQaBaseline::review(dirname(__DIR__, 2)), $paths);
        $this->assertNotContains(dirname(__DIR__, 2).'/database/migrations/'.\Qa3316AuditProfile::LEDGER, $paths);
        foreach ($paths as $path) {
            $this->assertNotContains($path, get_included_files());
        }
    }

    public function test_review_sql_is_scoped_escaped_and_carries_no_credentials(): void
    {
        $sql = \Qa3316AuditProfile::bootstrapSql();
        $this->assertStringContainsString('CREATE DATABASE `test_uim_qa3316_audit` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;', $sql);
        $this->assertSame(2, substr_count($sql, 'ON `test\_uim\_qa3316\_audit`.* TO'));
        $this->assertSame(1, preg_match_all('/\bSHOW VIEW\b/', $sql));
        $this->assertDoesNotMatchRegularExpression("/IDENTIFIED BY '/", $sql);
        $this->assertDoesNotMatchRegularExpression('/\*\.\*|ALL PRIVILEGES|GRANT OPTION|TRIGGER|EVENT|ROUTINE|DROP DATABASE|phpunit|browser|batchd/i', $sql);
        $this->assertSame("REVOKE CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\\_uim\\_qa3316\\_audit`.* FROM 'uim_qa3316_audit'@'%';", \Qa3316AuditProfile::stageTwoSql());
    }

    public function test_profile_has_no_entry_point_and_never_arms_batch_a(): void
    {
        $output = [];
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-audit-profile.php').' 2>&1', $output, $code);
        $this->assertSame(2, $code);
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-audit-profile.php');
        $this->assertDoesNotMatchRegularExpression('/->statement\(|->unprepared\(|new PDO|Artisan|migrate:fresh|db:wipe|getenv\(/', $source);
        $helper = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/security-audit-console.php');
        $this->assertStringContainsString("'/\\A(?:3306|3311|3312|3313|3314|3315|3316)\\z/D'", $helper);
    }
}
