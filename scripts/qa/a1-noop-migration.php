<?php

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;

// Definitions are safe to include in pure offline tests. Only the guarded CLI
// dispatch below loads vendor code or opens a connection. No application/.env boot.
final class A1NoopMigration
{
    public const MIGRATION = '2026_11_05_220000_create_security_audit_events_mariadb';

    public const SHA256 = '4bd8d1daca60a15a431d74055481a3ea2bd2275a380385c554ddc8e30487cf0f';

    public const DATABASE = 'test_uim_qa3316_browser_write';

    public const USERNAME = 'uim_qa_browser_write';

    public const UUID = 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c';

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('A1 no-op migration guard refused.');
        }
    }

    /** @param array<string, string> $env */
    public static function assertEnvironment(#[SensitiveParameter] array $env): void
    {
        $expected = [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1', 'BROWSER_DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3316', 'BROWSER_DB_PORT' => '3316', 'UIM_QA_PORT' => '3316', 'UIM_QA_EXPECTED_PORT' => '3316',
            'DB_DATABASE' => self::DATABASE, 'BROWSER_DB_DATABASE' => self::DATABASE,
            'UIM_QA_BROWSER_WRITE_DB' => self::DATABASE, 'UIM_TEST_DISPOSABLE_DB' => self::DATABASE,
            'DB_USERNAME' => self::USERNAME, 'BROWSER_DB_USERNAME' => self::USERNAME,
            'UIM_QA_BROWSER_WRITE_USERNAME' => self::USERNAME,
            'UIM_QA_ROLE' => 'browser-write', 'UIM_UNIFIED_QA' => '1',
            'UIM_QA_ALLOW_BROWSER_FIXTURES' => '1', 'UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION' => '1',
            'UIM_QA_ALLOW_A1_NOOP_MIGRATION' => '1',
            'UIM_QA_MYSQL_VERSION' => '8.0.45', 'UIM_QA_SERVER_UUID' => self::UUID,
            'UIM_QA_EXPECTED_CURRENT_USER' => self::USERNAME.'@%', 'DB_URL' => '', 'DB_SOCKET' => '',
        ];
        foreach ($expected as $key => $value) {
            self::require(($env[$key] ?? null) === $value);
        }
        foreach (['UIM_QA_ALLOW_BROWSER_WRITE_RESET', 'UIM_QA_ALLOW_BROWSER_WRITE_SEED', 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET'] as $key) {
            self::require(($env[$key] ?? '0') === '0');
        }
        self::require(($env['DATABASE_URL'] ?? '') === '');
        self::require(($env['DB_PASSWORD'] ?? '') !== '' && $env['DB_PASSWORD'] === ($env['BROWSER_DB_PASSWORD'] ?? null));
    }

    public static function assertSource(string $path): void
    {
        self::require(is_file($path) && ! is_link($path) && realpath($path) === $path);
        self::require(basename($path) === self::MIGRATION.'.php' && hash_file('sha256', $path) === self::SHA256);
    }

    /** @param list<string> $files @param list<array{id:int, migration:string, batch:int}> $history */
    public static function assertPending(array $files, array $history): void
    {
        $ran = array_column($history, 'migration');
        self::require($history !== [] && count($ran) === count(array_unique($ran)));
        self::require(count($files) === count(array_unique($files)));
        self::require(array_diff($ran, $files) === []);
        self::require(array_values(array_diff($files, $ran)) === [self::MIGRATION]);
    }

    /** @param list<string> $identity @param list<string> $grants @param array<string, mixed> $roles */
    public static function assertIdentity(array $identity, array $grants, array $roles): void
    {
        self::require($identity === [self::DATABASE, self::USERNAME.'@%', '8.0.45', self::UUID]);
        $expected = ['GRANT USAGE ON *.* TO `'.self::USERNAME.'`@`%`',
            'GRANT ALL PRIVILEGES ON `'.self::DATABASE.'`.* TO `'.self::USERNAME.'`@`%`'];
        sort($expected);
        sort($grants);
        self::require($grants === $expected && ($roles['active'] ?? null) === 'NONE'
            && ($roles['mandatory'] ?? null) === '' && (int) ($roles['partial_revokes'] ?? -1) === 0);
    }

    /** @param array{history:array, ddl:array, counts:array} $before @param array{history:array, ddl:array, counts:array} $after */
    public static function assertAfter(array $before, array $after): void
    {
        self::require(count($after['history']) === count($before['history']) + 1);
        self::require(array_slice($after['history'], 0, count($before['history'])) === $before['history']);
        $added = $after['history'][array_key_last($after['history'])];
        self::require($added['migration'] === self::MIGRATION
            && $added['id'] > max(array_column($before['history'], 'id'))
            && $added['batch'] === max(array_column($before['history'], 'batch')) + 1);
        self::require($before['ddl'] === $after['ddl']);
        $expectedCounts = $before['counts'];
        $expectedCounts['migrations']++;
        self::require($expectedCounts === $after['counts']);
    }

    // Reuse the existing verifier, explicitly passing its already-held descriptor.
    // Neither this check nor the shell branch acquires or converts an inherited lock.
    private static function verifyLock(string $root): void
    {
        $value = getenv('UIM_QA_INSTANCE_LOCK_FD');
        self::require(is_string($value) && preg_match('/\A[1-9][0-9]{0,3}\z/D', $value) === 1 && (int) $value >= 3);
        $stream = fopen('php://fd/'.$value, 'r+');
        self::require(is_resource($stream));
        $process = proc_open(['/usr/bin/python3', '-I', $root.'/scripts/qa/qa-instance-lock.py', 'verify', 'exclusive', '3316'], [
            0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w'], (int) $value => $stream,
        ], $pipes, $root, ['PATH' => '/usr/bin:/bin', 'UIM_QA_INSTANCE_LOCK_FD' => $value]);
        self::require(is_resource($process));
        $status = proc_close($process);
        fclose($stream);
        self::require($status === 0);
    }

    /** @return array{history:array, ddl:array, counts:array} */
    private static function snapshot(Connection $connection): array
    {
        $ddl = $counts = [];
        foreach ($connection->select('SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME') as $row) {
            self::require($row->TABLE_TYPE === 'BASE TABLE');
            $name = $row->TABLE_NAME;
            $quoted = '`'.str_replace('`', '``', $name).'`';
            $definition = (array) $connection->selectOne('SHOW CREATE TABLE '.$quoted);
            $sql = $definition['Create Table'];
            // Recording the approved migration may advance only this table's counter.
            $ddl[$name] = $name === 'migrations' ? preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql) : $sql;
            $counts[$name] = (int) $connection->selectOne('SELECT COUNT(*) AS n FROM '.$quoted)->n;
        }
        foreach (['migrations', 'users', 'user_committee_assignments', 'committee_requests', 'committee_request_activities', 'committee_workflow_authorities', 'documents', 'document_shares', 'security_audit_events'] as $name) {
            self::require(isset($ddl[$name]));
        }
        $history = array_map(fn ($row) => ['id' => (int) $row->id, 'migration' => $row->migration, 'batch' => (int) $row->batch],
            $connection->select('SELECT id, migration, batch FROM migrations ORDER BY id'));

        return ['history' => $history, 'ddl' => $ddl, 'counts' => $counts];
    }

    private static function assertConnection(Connection $connection): void
    {
        self::require($connection->getDriverName() === 'mysql');
        $id = $connection->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account, VERSION() AS version, @@server_uuid AS uuid');
        $grants = array_map(fn ($row) => array_values((array) $row)[0], $connection->select('SHOW GRANTS FOR CURRENT_USER'));
        $roles = (array) $connection->selectOne('SELECT CURRENT_ROLE() AS active, @@mandatory_roles AS mandatory, @@partial_revokes AS partial_revokes');
        self::assertIdentity([$id->db, $id->account, $id->version, $id->uuid], $grants, $roles);
        $schemas = array_map(fn ($row) => $row->SCHEMA_NAME, $connection->select('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN (\'information_schema\', \'mysql\', \'performance_schema\', \'sys\') ORDER BY SCHEMA_NAME'));
        self::require($schemas === [self::DATABASE]);
    }

    public static function main(): void
    {
        self::require(($_SERVER['argc'] ?? 0) === 1);
        $env = getenv();
        self::assertEnvironment($env);
        $root = dirname(__DIR__, 2);
        self::require(! file_exists($root.'/bootstrap/cache/config.php')
            && ! file_exists($env['APP_CONFIG_CACHE'] ?? $root.'/bootstrap/cache/config.php'));
        self::verifyLock($root);
        $path = $root.'/database/migrations/'.self::MIGRATION.'.php';
        self::assertSource($path);

        require $root.'/vendor/autoload.php';
        $container = new Container;
        Container::setInstance($container);
        $container->instance('config', new Repository(['database' => ['default' => 'mysql', 'connections' => ['mysql' => [
            'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '3316', 'database' => self::DATABASE,
            'username' => self::USERNAME, 'password' => $env['DB_PASSWORD'], 'url' => '', 'unix_socket' => '',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => true,
            'options' => [PDO::ATTR_TIMEOUT => 5],
        ]]]]));
        $manager = new DatabaseManager($container, new ConnectionFactory($container));
        $container->instance('db', $manager);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        $connection = $manager->connection('mysql');
        $connection->setReconnector(static function (): never {
            throw new RuntimeException('Connection loss refuses replay.');
        });
        self::assertConnection($connection);
        $repository = new DatabaseMigrationRepository($manager, 'migrations');
        self::require($repository->repositoryExists());
        $migrator = new Migrator($repository, $manager, new Filesystem);
        $files = array_keys($migrator->getMigrationFiles([$root.'/database/migrations']));
        $before = self::snapshot($connection);
        self::assertPending($files, $before['history']);
        self::verifyLock($root);
        self::assertSource($path);
        // Fixed selection, no events dispatcher, application providers, schema dumps,
        // repository installation, fresh/reset commands or seeder are involved.
        self::require($migrator->run([$path], ['step' => false, 'pretend' => false]) === [$path]);
        self::assertSource($path);
        self::assertAfter($before, self::snapshot($connection));
        self::assertConnection($connection);
        echo 'PASS: A1 no-op migration recorded once; schema definitions and non-migration row counts unchanged.', PHP_EOL;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        A1NoopMigration::main();
    } catch (Throwable $error) {
        fwrite(STDERR, 'A1 no-op preparation refused or verification failed; preserve state and do not retry. Details withheld.'.PHP_EOL);
        exit(2);
    }
}
