<?php

namespace Tests\Unit;

use App\Support\DatabaseCompatibility;
use Illuminate\Config\Repository;
use PHPUnit\Framework\TestCase;

final class DatabaseCompatibilityTest extends TestCase
{
    private Repository $config;

    protected function setUp(): void
    {
        $this->config = new Repository(['security-audit' => ['origin_uuid' => '019a4567-1234-7123-8123-123456789abc']]);
    }

    public function test_is_transactional_driver_accepts_mysql(): void
    {
        $this->assertTrue(DatabaseCompatibility::isTransactionalDriver('mysql'));
    }

    public function test_is_transactional_driver_accepts_mariadb(): void
    {
        $this->assertTrue(DatabaseCompatibility::isTransactionalDriver('mariadb'));
    }

    public function test_is_transactional_driver_rejects_pgsql(): void
    {
        $this->assertFalse(DatabaseCompatibility::isTransactionalDriver('pgsql'));
    }

    public function test_is_transactional_driver_rejects_sqlsrv(): void
    {
        $this->assertFalse(DatabaseCompatibility::isTransactionalDriver('sqlsrv'));
    }

    public function test_is_valid_engine_mysql_strict_mode(): void
    {
        $this->assertTrue(DatabaseCompatibility::isValidEngine('mysql', '8.0.16'));
        $this->assertTrue(DatabaseCompatibility::isValidEngine('mysql', '8.4.0'));
        $this->assertFalse(DatabaseCompatibility::isValidEngine('mysql', '8.0.15'));
    }

    public function test_is_valid_engine_mariadb_strict_mode(): void
    {
        $this->assertTrue(DatabaseCompatibility::isValidEngine('mariadb', '10.6'));
        $this->assertTrue(DatabaseCompatibility::isValidEngine('mariadb', '10.11'));
        $this->assertFalse(DatabaseCompatibility::isValidEngine('mariadb', '10.5'));
    }

    public function test_mysql_driver_is_rejected_when_the_server_reports_mariadb(): void
    {
        $this->assertTrue(DatabaseCompatibility::driverMatchesServer('mariadb', '10.11.6-MariaDB-ubu24.04'));
        $this->assertFalse(DatabaseCompatibility::driverMatchesServer('mysql', '10.11.6-MariaDB-ubu24.04'));
        $this->assertFalse(DatabaseCompatibility::isValidEngine('mysql', '10.11.6-MariaDB-ubu24.04'));
        // MariaDB releases that omit the suffix are handled by the version floor.
        $this->assertTrue(DatabaseCompatibility::driverMatchesServer('mariadb', '10.11.6'));
        $this->assertTrue(DatabaseCompatibility::driverMatchesServer('mysql', '8.0.36'));
    }

    public function test_json_size_function_mysql(): void
    {
        $this->assertSame('JSON_STORAGE_SIZE', DatabaseCompatibility::jsonSizeFunction('mysql'));
    }

    public function test_json_size_function_mariadb(): void
    {
        $this->assertSame('OCTET_LENGTH', DatabaseCompatibility::jsonSizeFunction('mariadb'));
    }

    public function test_is_my_sql_only_function_json_storage_size(): void
    {
        $this->assertTrue(DatabaseCompatibility::isMySQLOnlyFunction('JSON_STORAGE_SIZE'));
    }

    public function test_is_my_sql_only_function_octet_length(): void
    {
        $this->assertFalse(DatabaseCompatibility::isMySQLOnlyFunction('OCTET_LENGTH'));
    }
}
