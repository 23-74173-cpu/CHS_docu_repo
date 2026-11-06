<?php

use App\Support\IsolatedQaContactProvider;
use Illuminate\Cache\ArrayStore;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;

require_once __DIR__.'/fresh-qa-baseline.php';

/** Owner-local definitions only unless invoked as this exact CLI file. No application boot. */
final class LocalQaDatabase
{
    public const DATABASE = 'test_uim_local_b4d_20261106';

    public const USERNAME = 'uim_local_b4d';

    private const LEDGER = '2026_11_05_230000_create_security_audit_events_table.php';

    private const LEDGER_SHA256 = 'bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e';

    /** @return list<string> */
    public static function sources(): array
    {
        return FreshQaBaseline::review(dirname(__DIR__, 2));
    }

    /** @return array<string, mixed> */
    public static function configuration(#[SensitiveParameter] string $password): array
    {
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $password) === 1 && count(array_unique(str_split($password))) >= 8);
        $committees = require dirname(__DIR__, 2).'/config/committees.php';
        $committees['allow_demo'] = false;

        return [
            'app' => ['env' => 'testing', 'timezone' => 'UTC', 'debug' => false],
            'database' => ['default' => 'mysql', 'connections' => ['mysql' => [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '3315',
                'database' => self::DATABASE, 'username' => self::USERNAME, 'password' => $password,
                'strict' => true, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
                'timezone' => '+00:00', 'prefix' => '', 'prefix_indexes' => true,
            ]]],
            'cache' => ['default' => 'array'],
            'committees' => $committees,
        ];
    }

    public static function assertEmpty(ConnectionInterface $connection): void
    {
        foreach (['TABLES' => 'TABLE_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $table => $column) {
            $row = $connection->selectOne('SELECT COUNT(*) AS object_count FROM information_schema.'.$table.' WHERE '.$column.' = ?', [self::DATABASE], false);
            self::require(is_object($row) && in_array($row->object_count ?? null, [0, '0'], true));
        }
    }

    /** @param array<string, mixed> $state */
    public static function assertServer(ConnectionInterface $connection, #[SensitiveParameter] array $state): void
    {
        FreshQaBaseline::assertSession($connection);
        $row = $connection->selectOne('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, CURRENT_ROLE() AS role_name, VERSION() AS version, @@server_uuid AS uuid, @@GLOBAL.partial_revokes AS partial_revokes, @@GLOBAL.event_scheduler AS scheduler, @@GLOBAL.local_infile AS local_infile, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine', [], false);
        self::require(is_object($row));
        foreach (['schema_name' => self::DATABASE, 'account' => self::USERNAME.'@172.30.90.1', 'role_name' => 'NONE', 'version' => '8.0.45', 'uuid' => $state['server_uuid'], 'scheduler' => 'OFF', 'time_zone' => '+00:00', 'engine' => 'InnoDB'] as $key => $expected) {
            self::require(($row->{$key} ?? null) === $expected);
        }
        foreach (['partial_revokes', 'local_infile'] as $key) {
            self::require(in_array($row->{$key} ?? null, [0, '0'], true));
        }
        $schema = $connection->selectOne('SELECT DEFAULT_CHARACTER_SET_NAME AS charset_name, DEFAULT_COLLATION_NAME AS collation_name FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [self::DATABASE], false);
        self::require(is_object($schema) && ($schema->charset_name ?? null) === 'utf8mb4' && ($schema->collation_name ?? null) === 'utf8mb4_unicode_ci');
        $grants = array_map(fn ($row): string => (string) array_values((array) $row)[0], $connection->select('SHOW GRANTS FOR CURRENT_USER()', [], false));
        self::assertGrants($grants);
        foreach (['ROUTINES' => 'ROUTINE_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $table => $column) {
            $count = $connection->selectOne('SELECT COUNT(*) AS object_count FROM information_schema.'.$table.' WHERE '.$column.' = ?', [self::DATABASE], false);
            self::require(is_object($count) && in_array($count->object_count ?? null, [0, '0'], true));
        }
        foreach ($connection->select('SELECT TABLE_TYPE, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?', [self::DATABASE], false) as $table) {
            self::require(($table->TABLE_TYPE ?? null) === 'BASE TABLE' && ($table->ENGINE ?? null) === 'InnoDB');
        }
    }

    /** @param list<string> $grants */
    public static function assertGrants(array $grants): void
    {
        $account = '`'.self::USERNAME.'`@`172.30.90.1`';
        $usage = 'GRANT USAGE ON *.* TO '.$account;
        self::require(count($grants) === 2 && count(array_filter($grants, fn ($grant) => $grant === $usage)) === 1);
        $grant = array_values(array_filter($grants, fn ($grant) => $grant !== $usage))[0];
        $suffix = ' ON `'.str_replace('_', '\\_', self::DATABASE).'`.* TO '.$account;
        self::require(str_starts_with($grant, 'GRANT ') && str_ends_with($grant, $suffix));
        $actual = explode(', ', substr($grant, 6, -strlen($suffix)));
        $expected = ['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'ALTER', 'DROP', 'INDEX', 'REFERENCES', 'CREATE TEMPORARY TABLES'];
        sort($actual, SORT_STRING);
        sort($expected, SORT_STRING);
        self::require($actual === $expected);
    }

    public static function baseline(Container $container, DatabaseManager $resolver): void
    {
        $paths = self::sources();
        $connection = $resolver->connection('mysql');
        self::assertEmpty($connection);
        $repository = new DatabaseMigrationRepository($resolver, 'migrations');
        self::require(! $repository->repositoryExists());
        $migrator = new Migrator($repository, $resolver, new Filesystem);
        self::require(array_values($migrator->getMigrationFiles($paths)) === $paths);
        FreshQaBaseline::assertSelection($paths);
        $repository->createRepository();
        IsolatedQaContactProvider::scope($container, function () use ($migrator, $paths, $repository): void {
            FreshQaBaseline::assertSelection($paths);
            self::require($migrator->run($paths, ['step' => false, 'pretend' => false]) === $paths);
            self::require($repository->getRan() === array_map(fn ($path) => basename($path, '.php'), $paths));
        });
        self::require($connection->table('users')->count() === 0 && $connection->table('site_contents')->count() === 0);
        self::require($connection->table('council_contacts')->orderBy('key')->pluck('email')->all() === [
            'qa-council@example.invalid', 'qa-cads@example.invalid', 'qa-cfim@example.invalid', 'qa-chear@example.invalid',
        ]);
        self::require($connection->table('folders')->count() === 4);
    }

    public static function ledger(DatabaseManager $resolver): void
    {
        $baseline = self::sources();
        $repository = new DatabaseMigrationRepository($resolver, 'migrations');
        self::require($repository->repositoryExists());
        self::require($repository->getRan() === array_map(fn ($path) => basename($path, '.php'), $baseline));
        $path = dirname(__DIR__, 2).'/database/migrations/'.self::LEDGER;
        self::require(is_file($path) && ! is_link($path) && realpath($path) === $path && ! in_array($path, get_included_files(), true));
        self::require(hash_file('sha256', $path) === self::LEDGER_SHA256);
        self::require(! $resolver->connection('mysql')->getSchemaBuilder()->hasTable('security_audit_events'));
        $migrator = new Migrator($repository, $resolver, new Filesystem);
        FreshQaBaseline::assertSelection($baseline);
        self::require($migrator->run([$path], ['step' => false, 'pretend' => false]) === [$path]);
        self::require($repository->getRan() === [...array_map(fn ($file) => basename($file, '.php'), $baseline), basename($path, '.php')]);
    }

    /** @param array<string, mixed> $request */
    public static function execute(#[SensitiveParameter] array $request): void
    {
        self::require(array_keys($request) === ['operation', 'state', 'lock_fd']);
        self::require(in_array($request['operation'], ['inspect', 'baseline', 'ledger'], true));
        self::require(is_int($request['lock_fd']) && $request['lock_fd'] > 2);
        $lock = fopen('php://fd/'.$request['lock_fd'], 'r+');
        self::require(is_resource($lock));
        $identity = hash('sha256', "mysql\n127.0.0.1\n3315\n".self::DATABASE);
        $path = '/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/'.$identity.'.lock';
        $info = fstat($lock);
        $named = lstat($path);
        self::require($info !== false && $named !== false && $info['ino'] === $named['ino'] && $info['dev'] === $named['dev'] && $info['uid'] === posix_getuid() && ($info['mode'] & 0777) === 0600 && $info['nlink'] === 1);
        self::require(flock($lock, LOCK_EX | LOCK_NB));
        $state = $request['state'];
        foreach (['host' => '127.0.0.1', 'port' => '3315', 'database' => self::DATABASE, 'username' => self::USERNAME, 'purpose' => 'owner-local-option-b-only', 'account_host' => '172.30.90.1'] as $key => $value) {
            self::require(($state[$key] ?? null) === $value);
        }
        self::require(is_string($state['server_uuid'] ?? null) && preg_match('/\A[0-9a-f-]{36}\z/D', $state['server_uuid']) === 1);
        self::sources(); // Before any connection; no schema dumps/extra migrations.
        date_default_timezone_set('UTC');
        $container = new Container;
        Container::setInstance($container);
        $container->instance('env', 'testing');
        $container->instance('config', new Repository(self::configuration($state['password'])));
        $resolver = new DatabaseManager($container, new ConnectionFactory($container));
        $container->instance('db', $resolver);
        $container->bind('db.schema', fn () => $resolver->connection('mysql')->getSchemaBuilder());
        $container->instance('cache', new Illuminate\Cache\Repository(new ArrayStore));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        Model::setConnectionResolver($resolver);
        Model::unsetEventDispatcher();
        self::assertServer($resolver->connection('mysql'), $state);
        if ($request['operation'] === 'baseline') {
            self::baseline($container, $resolver);
        } elseif ($request['operation'] === 'ledger') {
            self::ledger($resolver);
        }
        echo json_encode(['local_qa' => $request['operation'], 'verified' => true], JSON_THROW_ON_ERROR);
        // PHP closes its duplicate; Python retains the shared lock through child exit.
        fclose($lock);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Owner-local QA database guard refused. Preserve partial state.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        // Direct unattended helper invocation is not an alternate consent path.
        if (! posix_isatty(STDERR)) {
            throw new RuntimeException('Local QA requires an interactive owner terminal.');
        }
        require dirname(__DIR__, 2).'/vendor/autoload.php';
        $raw = stream_get_contents(STDIN, 16385);
        if (! is_string($raw) || strlen($raw) > 16384) {
            throw new RuntimeException('Invalid local QA input.');
        }
        $request = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        $operation = $request['operation'] ?? '';
        $container = $request['state']['container_id'] ?? '';
        if (! in_array($operation, ['inspect', 'baseline', 'ledger'], true) || ! is_string($container) || preg_match('/\A[a-f0-9]{64}\z/D', $container) !== 1) {
            throw new RuntimeException('Invalid local QA operation.');
        }
        $terminal = fopen('/dev/tty', 'r+');
        if (! is_resource($terminal) || ! posix_isatty($terminal)) {
            throw new RuntimeException('No owner terminal.');
        }
        $expected = 'DATABASE '.$operation.' '.$container.' 127.0.0.1:3315/'.LocalQaDatabase::DATABASE.' '.LocalQaDatabase::USERNAME;
        fwrite($terminal, 'Confirm the exact database operation (owner consent, not external authorization):'.PHP_EOL.$expected.PHP_EOL.'> ');
        fflush($terminal);
        if (fgets($terminal, 2048) !== $expected."\n") {
            throw new RuntimeException('Owner did not confirm database operation.');
        }
        fclose($terminal);
        LocalQaDatabase::execute($request);
        exit(0);
    } catch (Throwable) {
        fwrite(STDERR, "Local QA database operation stopped; preserve partial state, do not retry blindly.\n");
        exit(2);
    }
}
