<?php

use App\Support\IsolatedQaContactProvider;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;

/**
 * No supported issuer until a separately reviewed target/lock/approval launcher exists.
 * Private construction is an API convention, not a security boundary: reflection or
 * arbitrary PHP can construct this token. External authorization, independently
 * verified source/runtime integrity and target isolation are the execution controls.
 */
final class FreshQaBaselineAuthorization
{
    private function __construct() {}
}

final class FreshQaBaseline
{
    private const MANIFEST_SHA256 = '2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4';

    private const LEDGER = '2026_11_05_230000_create_security_audit_events_table.php';

    // Installed Laravel MySqlConnector::getSqlMode(), strict=true on MySQL 8.0.45.
    private const SESSION_MODES = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

    /** @return list<string> */
    public static function review(string $root): array
    {
        self::require(realpath($root) === $root && is_dir($root));
        foreach (['database', 'database/migrations'] as $directory) {
            self::require(is_dir($root.'/'.$directory) && ! is_link($root.'/'.$directory));
        }
        self::assertSchemaDirectory($root.'/database/schema');
        self::assertNoSchemaLoading();
        foreach (['withoutMigrations' => [], 'requiredPathCache' => [], 'connectionResolverCallback' => null] as $property => $expected) {
            self::require((new ReflectionProperty(Migrator::class, $property))->getValue() === $expected);
        }
        $manifest = self::manifest();
        $expected = array_map(basename(...), array_keys($manifest));
        $actual = scandir($root.'/database/migrations');
        self::require($actual !== false);
        $actual = array_values(array_diff($actual, ['.', '..', self::LEDGER]));
        self::require($actual === $expected);
        $files = [];
        foreach ($manifest as $relative => $digest) {
            $path = $root.'/'.$relative;
            self::require(is_file($path) && ! is_link($path) && realpath($path) === $path);
            self::require(hash_file('sha256', $path) === $digest);
            self::require(! in_array($path, get_included_files(), true));
            $files[] = $path;
        }

        return $files;
    }

    /** @param list<string> $paths */
    public static function assertSelection(array $paths): void
    {
        self::require($paths === self::review(dirname(__DIR__, 2)));
    }

    public static function assertSchemaDirectory(string $path): void
    {
        clearstatcache(true);
        self::require(! is_link($path));
        if (file_exists($path)) {
            self::require(is_dir($path) && scandir($path) === ['.', '..']);
        }
    }

    public static function assertNoSchemaLoading(): void
    {
        // No autoload here: merely inspecting these names must not load a command.
        foreach ([
            'Illuminate\\Database\\Console\\Migrations\\MigrateCommand',
            'Illuminate\\Database\\Schema\\SchemaState',
            'Illuminate\\Database\\Events\\SchemaLoaded',
        ] as $class) {
            self::require(! class_exists($class, false));
        }
        foreach (get_included_files() as $path) {
            self::require(! str_contains($path, '/Database/Console/Migrations/'));
            self::require(! preg_match('~/Database/Schema/[^/]*SchemaState\.php\z~D', $path));
        }
    }

    public static function assertWiring(Container $container, ConnectionResolverInterface $resolver): void
    {
        self::require($container::class === Container::class && Container::getInstance() === $container);
        self::require($resolver::class === DatabaseManager::class);
        self::require($container->bound('db') && $container->get('db') === $resolver);
        self::require(Facade::getFacadeApplication() === $container);
        self::require(DB::getFacadeRoot() === $resolver);
        self::require(Model::getConnectionResolver() === $resolver);
        self::require(Model::getEventDispatcher() === null);
        $cache = Cache::getFacadeRoot();
        self::require($cache instanceof Repository && $cache->getStore() instanceof ArrayStore);
        $config = $container->get('config');
        self::require($config instanceof Illuminate\Config\Repository);
        self::require($config->get('database.default') === 'mysql');
        self::require(array_keys($config->get('database.connections', [])) === ['mysql']);
        foreach ([
            'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '3315',
            'database' => 'test_uim_b4a_fresh_20261105', 'username' => 'uim_b4a_fresh',
            'strict' => true, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'timezone' => '+00:00',
        ] as $key => $expected) {
            self::require($config->get('database.connections.mysql.'.$key) === $expected);
        }
        foreach (['url', 'unix_socket', 'read', 'write', 'options'] as $key) {
            self::require(in_array($config->get('database.connections.mysql.'.$key), [null, '', []], true));
        }
        self::require(! array_key_exists('modes', $config->get('database.connections.mysql')));
        self::require(in_array($config->get('database.connections.mysql.version'), [null, '8.0.45'], true));
        self::require($resolver->getConnections() === []);
    }

    /** Only called on the owning connection inside separately authorized initialization. */
    public static function assertSession(ConnectionInterface $connection): void
    {
        $row = $connection->selectOne('SELECT @@SESSION.sql_mode AS sql_mode, @@SESSION.time_zone AS time_zone', [], false);
        self::require(is_object($row) && is_string($row->sql_mode ?? null) && ($row->time_zone ?? null) === '+00:00');
        $modes = explode(',', $row->sql_mode);
        $expected = explode(',', self::SESSION_MODES);
        sort($modes, SORT_STRING);
        sort($expected, SORT_STRING);
        self::require($modes === $expected);
    }

    /** Defense in depth, not a substitute for independent visibility/isolation and lock evidence. */
    public static function assertEmptySchema(ConnectionInterface $connection): void
    {
        foreach (['TABLES' => 'TABLE_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $table => $column) {
            $row = $connection->selectOne(
                'SELECT COUNT(*) AS object_count FROM information_schema.'.$table.' WHERE '.$column.' = ?',
                ['test_uim_b4a_fresh_20261105'],
                false,
            );
            self::require(is_object($row) && in_array($row->object_count ?? null, [0, '0'], true));
        }
    }

    /**
     * Source contract only: authorization has no supported issuer in this revision.
     * A future launcher must independently attest startup/source/target/grants/empty
     * schema/config and hold the exclusive shared lock BEFORE issuing authorization.
     * No callback, environment flag or self-generated digest can issue it here.
     */
    public static function initialize(
        FreshQaBaselineAuthorization $authorization,
        Container $container,
        ConnectionResolverInterface $resolver,
    ): void {
        self::assertWiring($container, $resolver);
        $paths = self::review(dirname(__DIR__, 2));
        IsolatedQaContactProvider::scope($container, function () use ($paths, $resolver): void {
            $connection = $resolver->connection('mysql');
            self::assertSession($connection);
            self::assertEmptySchema($connection);
            $repository = new DatabaseMigrationRepository($resolver, 'migrations');
            // No MigrateCommand, Artisan kernel, schema-state import or production
            // event dispatcher. Repository and all 52 migrations run normally.
            $migrator = new Migrator($repository, $resolver, new Filesystem);
            self::require($migrator->getMigrationFiles($paths) === self::migrationMap($paths));
            self::require(! $repository->repositoryExists());
            self::assertSelection($paths);
            $repository->createRepository();
            self::assertSelection($paths);
            $ran = $migrator->run($paths, ['step' => false, 'pretend' => false]);
            self::require($ran === $paths);
            self::require($repository->getRan() === array_keys(self::migrationMap($paths)));
        });
    }

    /** @param list<string> $paths
     * @return array<string, string>
     */
    private static function migrationMap(array $paths): array
    {
        $map = [];
        foreach ($paths as $path) {
            $map[basename($path, '.php')] = $path;
        }

        return $map;
    }

    /** @return array<string, string> */
    private static function manifest(): array
    {
        $path = __DIR__.'/fresh-qa-baseline-manifest.json';
        self::require(is_file($path) && ! is_link($path));
        $manifest = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        self::require(is_array($manifest) && count($manifest) === 52);
        $sorted = $manifest;
        ksort($sorted, SORT_STRING);
        self::require($sorted === $manifest);
        $hash = hash_init('sha256');
        hash_update($hash, "uim-b4a-baseline-manifest-v1\n");
        foreach ($manifest as $relative => $digest) {
            self::require(is_string($relative) && preg_match('~\Adatabase/migrations/[a-z0-9_]+\.php\z~D', $relative) === 1);
            self::require(is_string($digest) && preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1);
            hash_update($hash, $relative."\0".$digest."\n");
        }
        self::require(hash_final($hash) === self::MANIFEST_SHA256);

        return $manifest;
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Fresh QA baseline source/selection/schema loading refused.');
        }
    }
}
