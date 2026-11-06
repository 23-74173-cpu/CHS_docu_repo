<?php

namespace Tests\Unit;

use Illuminate\Database\ConnectionInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class LocalQaDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        $this->assertFileExists(dirname(__DIR__, 2).'/scripts/qa/local-qa-database.php');
        require_once dirname(__DIR__, 2).'/scripts/qa/local-qa-database.php';
    }

    public function test_baseline_reuses_the_exact_reviewed_manifest_without_requiring_migrations(): void
    {
        $paths = \LocalQaDatabase::sources();
        $this->assertCount(52, $paths);
        $this->assertSame(\FreshQaBaseline::review(dirname(__DIR__, 2)), $paths);
        foreach ($paths as $path) {
            $this->assertNotContains($path, get_included_files());
        }
    }

    public function test_fixed_configuration_has_no_production_or_external_connection(): void
    {
        $config = \LocalQaDatabase::configuration('0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef');
        $this->assertSame(['mysql'], array_keys($config['database']['connections']));
        $mysql = $config['database']['connections']['mysql'];
        $this->assertSame('test_uim_local_b4d_20261106', $mysql['database']);
        $this->assertSame('127.0.0.1', $mysql['host']);
        $this->assertSame('3315', $mysql['port']);
        $this->assertSame('uim_local_b4d', $mysql['username']);
        $this->assertTrue($mysql['strict']);
        $this->assertArrayNotHasKey('modes', $mysql);
        $this->assertSame('+00:00', $mysql['timezone']);
        $this->assertSame('array', $config['cache']['default']);
        $this->assertFalse($config['committees']['allow_demo']);
    }

    public function test_empty_schema_query_uses_only_the_option_b_schema_and_write_connection(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->expects($this->exactly(4))->method('selectOne')
            ->willReturnCallback(function (string $sql, array $bindings, bool $read): object {
                $this->assertStringStartsWith('SELECT COUNT(*) AS object_count FROM information_schema.', $sql);
                $this->assertSame(['test_uim_local_b4d_20261106'], $bindings);
                $this->assertFalse($read);

                return (object) ['object_count' => 0];
            });
        $connection->expects($this->never())->method('statement');
        \LocalQaDatabase::assertEmpty($connection);
    }

    public function test_nonempty_or_missing_schema_observations_refuse(): void
    {
        foreach ([null, (object) [], (object) ['object_count' => 1], (object) ['object_count' => false]] as $row) {
            $connection = $this->createMock(ConnectionInterface::class);
            $connection->method('selectOne')->willReturn($row);
            $refused = false;
            try {
                \LocalQaDatabase::assertEmpty($connection);
            } catch (RuntimeException) {
                $refused = true;
            }
            $this->assertTrue($refused);
        }
    }

    public function test_batch_d_preparation_never_arms_the_existing_feature_gate(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/local-qa-batch-d.php';
        $plan = \LocalQaBatchD::plan();
        $this->assertSame('tests/Feature/BatchDProtectedActionsTest.php', $plan['selection']);
        $this->assertSame(27, $plan['methods']);
        $this->assertSame(51, $plan['cases']);
        $this->assertSame('fresh-physical-schema-per-case', $plan['isolation']);
        $this->expectException(RuntimeException::class);
        \LocalQaBatchD::application();
    }

    public function test_batch_d_case_plan_is_finite_disjoint_and_does_not_load_the_feature(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/local-qa-batch-d.php';
        $cases = \LocalQaBatchD::cases();
        $this->assertCount(51, $cases);
        $this->assertCount(51, array_unique(array_column($cases, 'schema')));
        $this->assertSame('test_uim_local_b4d_20261106_c01', $cases[0]['schema']);
        $this->assertSame('test_uim_local_b4d_20261106_c51', $cases[50]['schema']);
        $this->assertNotContains(dirname(__DIR__, 2).'/tests/Feature/BatchDProtectedActionsTest.php', get_included_files());
        $this->expectException(RuntimeException::class);
        \LocalQaBatchD::casePlan(51);
    }

    public function test_prepared_case_configuration_is_local_private_and_has_no_cloud_credentials(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/local-qa-batch-d.php';
        $config = \LocalQaBatchD::configurationForCase(0, str_repeat('0123456789abcdef', 4), 'base64:'.base64_encode(str_repeat('x', 32)), '/synthetic/local-qa-case');
        $this->assertSame('test_uim_local_b4d_20261106_c01', $config['database']['connections']['mysql']['database']);
        $this->assertSame('file', $config['cache']['default']);
        $this->assertSame('/synthetic/local-qa-case/cache', $config['cache']['stores']['file']['path']);
        $this->assertSame('array', $config['mail']['default']);
        $this->assertSame('array', $config['session']['driver']);
        $this->assertSame('local', $config['filesystems']['disks']['documents']['driver']);
        $this->assertSame('private', $config['filesystems']['disks']['documents']['visibility']);
        $this->assertSame([], $config['services']);
        $this->expectException(RuntimeException::class);
        \LocalQaBatchD::configurationForCase(0, str_repeat('0123456789abcdef', 4), '', '/synthetic/local-qa-case');
    }

    public function test_grants_reject_wildcards_other_schemas_root_roles_and_grant_option(): void
    {
        $usage = 'GRANT USAGE ON *.* TO `uim_local_b4d`@`172.30.90.1`';
        $scope = str_replace('_', '\\_', 'test_uim_local_b4d_20261106');
        $grant = 'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `'.$scope.'`.* TO `uim_local_b4d`@`172.30.90.1`';
        \LocalQaDatabase::assertGrants([$grant, $usage]);
        foreach ([$grant.' WITH GRANT OPTION', str_replace('\\_', '_', $grant), str_replace($scope, 'chs_uim', $grant), str_replace('uim_local_b4d', 'root', $grant), str_replace('SELECT,', 'SELECT, SELECT,', $grant), 'GRANT role_x TO `uim_local_b4d`@`172.30.90.1`'] as $invalid) {
            $refused = false;
            try {
                \LocalQaDatabase::assertGrants([$usage, $invalid]);
            } catch (RuntimeException) {
                $refused = true;
            }
            $this->assertTrue($refused);
        }
    }

    public function test_database_observations_cover_server_schema_objects_and_grants_without_a_connection(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->expects($this->exactly(6))->method('selectOne')->willReturnOnConsecutiveCalls(
            (object) ['sql_mode' => 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', 'time_zone' => '+00:00'],
            (object) ['schema_name' => 'test_uim_local_b4d_20261106', 'account' => 'uim_local_b4d@172.30.90.1', 'role_name' => 'NONE', 'version' => '8.0.45', 'uuid' => 'synthetic-uuid', 'partial_revokes' => 0, 'scheduler' => 'OFF', 'local_infile' => 0, 'time_zone' => '+00:00', 'engine' => 'InnoDB'],
            (object) ['charset_name' => 'utf8mb4', 'collation_name' => 'utf8mb4_unicode_ci'],
            (object) ['object_count' => 0], (object) ['object_count' => 0], (object) ['object_count' => 0],
        );
        $scope = str_replace('_', '\\_', 'test_uim_local_b4d_20261106');
        $connection->expects($this->exactly(2))->method('select')->willReturnOnConsecutiveCalls([
            (object) ['grant' => 'GRANT USAGE ON *.* TO `uim_local_b4d`@`172.30.90.1`'],
            (object) ['grant' => 'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `'.$scope.'`.* TO `uim_local_b4d`@`172.30.90.1`'],
        ], [(object) ['TABLE_TYPE' => 'BASE TABLE', 'ENGINE' => 'InnoDB']]);
        $connection->expects($this->never())->method('statement');
        \LocalQaDatabase::assertServer($connection, ['server_uuid' => 'synthetic-uuid']);
    }

    public function test_wrong_or_missing_effective_server_identity_and_settings_refuse(): void
    {
        $valid = ['schema_name' => 'test_uim_local_b4d_20261106', 'account' => 'uim_local_b4d@172.30.90.1', 'role_name' => 'NONE', 'version' => '8.0.45', 'uuid' => 'synthetic-uuid', 'partial_revokes' => 0, 'scheduler' => 'OFF', 'local_infile' => 0, 'time_zone' => '+00:00', 'engine' => 'InnoDB'];
        $changes = [['schema_name', 'chs_uim'], ['account', 'root@localhost'], ['role_name', 'role'], ['version', '8.0.46'], ['uuid', 'other'], ['partial_revokes', 1], ['scheduler', 'ON'], ['scheduler', 'DISABLED'], ['local_infile', 1], ['time_zone', 'SYSTEM'], ['engine', 'MyISAM']];
        foreach (array_keys($valid) as $key) {
            $changes[] = [$key, null];
        }
        foreach ($changes as [$key, $value]) {
            $connection = $this->createMock(ConnectionInterface::class);
            $connection->expects($this->exactly(2))->method('selectOne')->willReturnOnConsecutiveCalls(
                (object) ['sql_mode' => 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', 'time_zone' => '+00:00'],
                (object) array_replace($valid, [$key => $value]),
            );
            $refused = false;
            try {
                \LocalQaDatabase::assertServer($connection, ['server_uuid' => 'synthetic-uuid']);
            } catch (RuntimeException) {
                $refused = true;
            }
            $this->assertTrue($refused, $key);
        }
    }
}
