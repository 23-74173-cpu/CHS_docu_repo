<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Offline only: review text and pure checks over captured output. No database, Docker or credentials. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316AccountCheckTest extends TestCase
{
    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/vendor/autoload.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-account-check.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-audit-witness.php';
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

    /** As provision.sh creates them: unescaped schema names, so `_` is a wildcard. @return array<string, list<string>> */
    private static function existingGrants(): array
    {
        $grants = [];
        foreach (\Qa3316AccountCheck::EXISTING as $account => $schema) {
            $grants[$account] = ['GRANT USAGE ON *.* TO `'.$account.'`@`%`', 'GRANT ALL PRIVILEGES ON `'.$schema.'`.* TO `'.$account.'`@`%`'];
        }

        return $grants;
    }

    public function test_every_prepared_statement_is_read_only_and_never_reads_secrets(): void
    {
        $groups = \Qa3316AccountCheck::measurementSql();
        $this->assertSame(['unprivileged-source', 'admin-read-only', 'post-revoke'], array_keys($groups));
        $all = array_merge(...array_values($groups));
        $this->assertCount(14, $all);
        foreach ($all as $sql) {
            \Qa3316AuditWitness::assertReadOnly($sql);
            $this->assertDoesNotMatchRegularExpression('/authentication_string|\bpassword\b|\bGRANT\s+(?!S)|\b(?:REVOKE|CREATE|DROP|ALTER|INSERT|UPDATE|DELETE|KILL|FLUSH)\b/i', str_replace('SHOW GRANTS', '', $sql));
        }
        $this->assertContains("SHOW GRANTS FOR 'uim_qa3316_batchd'@'%'", $groups['admin-read-only']);
        $this->assertContains("SHOW GRANTS FOR 'uim_qa_phpunit'@'%'", $groups['admin-read-only']);
    }

    public function test_connection_source_accepts_only_the_measured_gateway(): void
    {
        $this->assertSame('172.19.0.1', \Qa3316AccountCheck::connectionSource('uim_qa_phpunit@172.19.0.1', 'uim_qa_phpunit@%', 'uim_qa_phpunit', '%', '1'));
        $this->assertSame('172.19.0.1', \Qa3316AccountCheck::connectionSource('uim_qa3316_audit@172.19.0.1', 'uim_qa3316_audit@172.19.0.1', 'uim_qa3316_audit', '172.19.0.1', 1));
        foreach ([
            'other source' => ['uim_qa_phpunit@172.19.0.2', 'uim_qa_phpunit@%', 'uim_qa_phpunit', '%', '1'],
            'loopback source' => ['uim_qa_phpunit@127.0.0.1', 'uim_qa_phpunit@%', 'uim_qa_phpunit', '%', '1'],
            'socket' => ['uim_qa_phpunit@localhost', 'uim_qa_phpunit@localhost', 'uim_qa_phpunit', 'localhost', '1'],
            'other account matched' => ['uim_qa_phpunit@172.19.0.1', 'uim_qa_browser@%', 'uim_qa_phpunit', '%', '1'],
            'pin not matched' => ['uim_qa3316_audit@172.19.0.1', 'uim_qa3316_audit@%', 'uim_qa3316_audit', '172.19.0.1', '1'],
            'pin differs from source' => ['uim_qa3316_audit@172.19.0.1', 'uim_qa3316_audit@172.19.0.5', 'uim_qa3316_audit', '172.19.0.5', '1'],
            'pin without skip_name_resolve' => ['uim_qa3316_audit@172.19.0.1', 'uim_qa3316_audit@172.19.0.1', 'uim_qa3316_audit', '172.19.0.1', '0'],
            'resolved name' => ['uim_qa_phpunit@gateway.docker', 'uim_qa_phpunit@%', 'uim_qa_phpunit', '%', '0'],
            'other user' => ['root@172.19.0.1', 'root@%', 'uim_qa_phpunit', '%', '1'],
            'malformed ip' => ['uim_qa_phpunit@172.19.0.999', 'uim_qa_phpunit@%', 'uim_qa_phpunit', '%', '1'],
        ] as $label => $arguments) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::connectionSource(...$arguments)), $label);
        }
    }

    public function test_wildcard_semantics_follow_mysql_grant_patterns(): void
    {
        $candidates = ['test_uim_qa3316_phpunit', 'testXuimXqa3316Xphpunit', 'test_uim_qa3316_phpunit2', 'test_uim_qa3316_audit'];
        $this->assertSame([
            '`test_uim_qa3316_phpunit`' => ['test_uim_qa3316_phpunit', 'testXuimXqa3316Xphpunit'],
            '`test\_uim\_qa3316\_phpunit`' => ['test_uim_qa3316_phpunit'],
            '`test\_uim\_qa3316\_%`' => ['test_uim_qa3316_phpunit', 'test_uim_qa3316_phpunit2', 'test_uim_qa3316_audit'],
            '`test%`' => ['test_uim_qa3316_phpunit', 'testXuimXqa3316Xphpunit', 'test_uim_qa3316_phpunit2', 'test_uim_qa3316_audit'],
        ], \Qa3316AccountCheck::wildcardExposure(['`test_uim_qa3316_phpunit`', '`test\_uim\_qa3316\_phpunit`', '`test\_uim\_qa3316\_%`', '`test%`'], $candidates));
        foreach (['test_uim', '`a.b`', '`a\\b`', '`a\\`'] as $scope) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::wildcardExposure([$scope], $candidates)), $scope);
        }
    }

    public function test_existing_unescaped_grants_as_provisioned_reach_no_planned_schema(): void
    {
        $this->assertCount(1 + 51 * 10, \Qa3316AccountCheck::plannedSchemas());
        \Qa3316AccountCheck::assertNoExistingExposure(self::existingGrants());
        // A broader live grant than provision.sh created would refuse.
        foreach ([
            'pattern' => ['uim_qa_phpunit', 1, 'GRANT ALL PRIVILEGES ON `test\_uim\_qa3316\_%`.* TO `uim_qa_phpunit`@`%`'],
            'other schema' => ['uim_qa_browser', 1, 'GRANT ALL PRIVILEGES ON `test_uim_qa3316_audit`.* TO `uim_qa_browser`@`%`'],
            'global' => ['uim_qa_browser_write', 0, 'GRANT SELECT ON *.* TO `uim_qa_browser_write`@`%`'],
        ] as $label => [$account, $index, $grant]) {
            $grants = self::existingGrants();
            $grants[$account][$index] = $grant;
            $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::assertNoExistingExposure($grants)), $label);
        }
        $extra = self::existingGrants();
        $extra['uim_qa_phpunit'][] = 'GRANT SELECT ON `test\_uim\_qa3316\_audit`.* TO `uim_qa_phpunit`@`%`';
        $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::assertNoExistingExposure($extra)));
        $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::assertNoExistingExposure(array_slice(self::existingGrants(), 0, 2))));
    }

    public function test_a_revoke_counts_only_with_no_open_runner_session_and_usage_on_a_new_connection(): void
    {
        $usage = ['GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`'];
        \Qa3316AccountCheck::assertRevokeEffective($usage, '0');
        $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::assertRevokeEffective($usage, 1)));
        $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::assertRevokeEffective($usage, '2')));
        $this->assertTrue($this->refuses(fn () => \Qa3316AccountCheck::assertRevokeEffective([...$usage, 'GRANT SELECT ON `test\_uim\_qa3316\_batchd\_c01`.* TO `uim_qa3316_batchd`@`%`'], 0)));
    }

    public function test_file_has_no_entry_point_and_no_connection_code(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-account-check.php');
        foreach (['new PDO', 'mysqli', 'proc_open', 'exec(', 'getenv('] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-account-check.php').' 2>&1', $output, $status);
        $this->assertSame(2, $status);
    }
}
