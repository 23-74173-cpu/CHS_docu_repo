<?php

use App\Support\IsolatedQaContactProvider;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;

require_once __DIR__.'/security-audit-bootstrap.php';
require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-arming.php';
require_once __DIR__.'/qa3316-batch-d-baseline.php';
require_once __DIR__.'/qa3316-batch-d-lifecycle.php';
require_once __DIR__.'/qa3316-batch-d-owner-token.php';
require_once __DIR__.'/fresh-qa-baseline.php';

/**
 * Phase 8.10 E2 D-3: the owner-approved per-case baseline loader.
 *
 * Runs as the runner under an inherited exclusive 3316 instance window and a schema lock it
 * takes itself. It requires an inherited owner-token descriptor, the exact case/schema/source,
 * a runner session with exactly the case grant, an empty schema, the frozen 52 migration
 * manifest plus the ledger migration, and exactly 53 migrations at the end. It writes the
 * write-once private baseline receipt. It never creates or drops the schema, never grants or
 * revokes, never boots the application and never cleans up a partial failure.
 */
final class Qa3316BatchDBootstrap
{
    /** @var list<resource> */
    private static array $locks = [];

    public static function main(array $arguments): int
    {
        try {
            $options = self::arguments($arguments);
            $ownerUid = self::ownerUid();
            self::require(posix_geteuid() !== 0 && posix_geteuid() !== $ownerUid);
            $case = (int) $options['case'];
            $attempt = (int) $options['attempt'];
            $schema = Qa3316BatchD::schemaFor($case, $attempt);
            $plan = Qa3316BatchDBaseline::plan($case, $attempt, $options['approval-id'], $options['expires-at'], time());
            self::require($plan['schema'] === $schema);
            Qa3316BatchDOwnerToken::read(
                (int) $options['token-fd'], $ownerUid, $options['approval-id'], $options['expires-at'],
                ['kind' => 'BASELINE', 'transition' => 'baseline', 'case' => $case, 'attempt' => $attempt,
                    'schema' => $schema, 'run_uuid' => $options['run-uuid'], 'source_sha256' => $options['source-sha256']],
                time(),
            );
            Qa3316BatchDArming::assertRuntime($options['runtime']);
            $instance = self::descriptor('UIM_QA_INSTANCE_LOCK_FD');
            Qa3316BatchDArming::assertHeldLock($instance, Qa3316BatchDArming::lockPath('@instance'));
            self::acquireSchemaLock($schema);
            $password = self::password();
            $container = self::isolatedContainer($password, $schema);
            $resolver = $container->get('db');
            self::require($resolver instanceof DatabaseManager);
            $connection = $resolver->connection('mysql');
            Qa3316BatchDArming::assertSession($connection, $schema);
            FreshQaBaseline::assertSession($connection);
            self::assertEmpty($connection, $schema);
            $root = dirname(__DIR__, 2);
            $paths = FreshQaBaseline::review($root);
            $ledgerPath = $root.'/database/migrations/'.Qa3316BatchDBaseline::LEDGER;
            self::require(is_file($ledgerPath) && ! is_link($ledgerPath)
                && hash_file('sha256', $ledgerPath) === Qa3316BatchDBaseline::LEDGER_SHA256);
            $paths[] = $ledgerPath;
            self::require(count($paths) === Qa3316BatchDBaseline::EXPECTED_MIGRATIONS);
            $repository = new DatabaseMigrationRepository($resolver, 'migrations');
            self::require(! $repository->repositoryExists());
            $migrator = new Migrator($repository, $resolver, new Filesystem);
            self::require(array_values($migrator->getMigrationFiles($paths)) === $paths);
            IsolatedQaContactProvider::scope($container, function () use ($migrator, $paths, $repository): void {
                $repository->createRepository();
                self::require($migrator->run($paths, ['step' => false, 'pretend' => false]) === $paths);
                self::require($repository->getRan() === array_map(static fn (string $path): string => basename($path, '.php'), $paths));
            });
            $migrations = self::integer($connection->selectOne('SELECT COUNT(*) AS row_count FROM `migrations`', [], false), 'row_count');
            Qa3316BatchDBaseline::assertAcceptedCount($migrations);
            $tables = array_map(static fn (object $row): string => (string) $row->TABLE_NAME,
                $connection->select('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME', [$schema], false));
            $auditRows = self::integer($connection->selectOne('SELECT COUNT(*) AS row_count FROM `security_audit_events`', [], false), 'row_count');
            Qa3316BatchDBaseline::assertMigrated($migrations, $tables, $auditRows);
            Qa3316BatchDBaseline::assertAcceptedCount($migrations);
            $now = time();
            $receipt = Qa3316BatchDBaseline::renderReceipt($plan, $options['source-sha256'], $migrations, $tables, $auditRows, gmdate('Y-m-d\TH:i:s\Z', $now), $now);
            self::writeReceipt($options['runtime'], $receipt);
            fwrite(STDOUT, Qa3316BatchDLifecycle::encode($receipt)."\n");

            return 0;
        } catch (Throwable) {
            fwrite(STDERR, "Batch D baseline refused: preserve the partial schema and stop. No retry, no drop.\n");

            return 2;
        }
    }

    /** @param list<string> $arguments @return array<string, string> */
    private static function arguments(array $arguments): array
    {
        $values = [];
        foreach ($arguments as $argument) {
            if (preg_match('/\A--(case|attempt|runtime|approval-id|expires-at|source-sha256|run-uuid|token-fd)=(.*)\z/D', $argument, $match) !== 1) {
                throw new InvalidArgumentException('Unknown baseline argument.');
            }
            if (isset($values[$match[1]])) {
                throw new InvalidArgumentException('Duplicate baseline argument.');
            }
            $values[$match[1]] = $match[2];
        }
        foreach (['case', 'attempt', 'runtime', 'approval-id', 'expires-at', 'source-sha256', 'run-uuid', 'token-fd'] as $key) {
            self::require(isset($values[$key]) && $values[$key] !== '');
        }
        self::require(preg_match('/\A[0-9]{1,2}\z/D', $values['case']) === 1 && (int) $values['case'] >= 1 && (int) $values['case'] <= 51);
        self::require(preg_match('/\A[0-9]\z/D', $values['attempt']) === 1);
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $values['source-sha256']) === 1);
        self::require(preg_match('/\A(?:[3-9]|[1-9][0-9]{1,5})\z/D', $values['token-fd']) === 1);
        self::require(str_starts_with($values['runtime'], '/tmp/opencode/batch-d-qa-') && ! str_contains($values['runtime'], "\0"));

        return $values;
    }

    private static function isolatedContainer(string $password, string $schema): Container
    {
        $committees = require dirname(__DIR__, 2).'/config/committees.php';
        self::require(is_array($committees));
        $committees['allow_demo'] = false;
        $config = new ConfigRepository([
            'app' => ['env' => 'testing', 'timezone' => 'UTC', 'debug' => false],
            'database' => ['default' => 'mysql', 'connections' => ['mysql' => [
                'driver' => 'mysql', 'host' => Qa3316BatchD::HOST, 'port' => Qa3316BatchD::PORT,
                'database' => $schema, 'username' => Qa3316BatchD::RUNNER, 'password' => $password,
                'strict' => true, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
                'timezone' => '+00:00', 'prefix' => '', 'prefix_indexes' => true,
            ]], 'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true]],
            'cache' => ['default' => 'array'],
            'committees' => $committees,
        ]);
        self::require($config->get('app.env') === 'testing');
        self::require($config->get('cache.default') === 'array');
        self::require($config->get('committees.allow_demo') === false);
        $container = new Container;
        Container::setInstance($container);
        $container->instance('env', 'testing');
        $container->instance('config', $config);
        $resolver = new DatabaseManager($container, new ConnectionFactory($container));
        $container->instance('db', $resolver);
        $container->bind('db.schema', fn () => $resolver->connection('mysql')->getSchemaBuilder());
        $container->instance('cache', new CacheRepository(new ArrayStore));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        Model::setConnectionResolver($resolver);
        Model::unsetEventDispatcher();

        return $container;
    }

    private static function assertEmpty(ConnectionInterface $connection, string $schema): void
    {
        foreach (['TABLES' => 'TABLE_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $table => $column) {
            $row = $connection->selectOne('SELECT COUNT(*) AS object_count FROM information_schema.'.$table.' WHERE '.$column.' = ?', [$schema], false);
            self::require(self::integer($row, 'object_count') === 0);
        }
    }

    private static function acquireSchemaLock(string $schema): void
    {
        $directory = '/tmp/uim-qa-phpunit-locks-'.posix_getuid();
        if (! is_dir($directory)) {
            self::require(mkdir($directory, 0700) && chmod($directory, 0700));
        }
        $stat = lstat($directory);
        self::require($stat !== false && ! is_link($directory) && is_dir($directory)
            && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0700);
        $path = Qa3316BatchDArming::lockPath($schema);
        $previous = umask(0077);
        try {
            $stream = fopen($path, 'c');
        } finally {
            umask($previous);
        }
        self::require($stream !== false);
        self::require(chmod($path, 0600));
        $opened = fstat($stream);
        $onDisk = lstat($path);
        self::require(is_array($opened) && is_array($onDisk) && $opened['dev'] === $onDisk['dev'] && $opened['ino'] === $onDisk['ino']);
        self::require($onDisk['uid'] === posix_getuid() && ($onDisk['mode'] & 0777) === 0600 && $onDisk['nlink'] === 1);
        self::require(flock($stream, LOCK_EX | LOCK_NB));
        $probe = fopen($path, 'r');
        self::require($probe !== false);
        try {
            self::require(! flock($probe, LOCK_SH | LOCK_NB));
        } finally {
            fclose($probe);
        }
        self::$locks[] = $stream;
    }

    /** @param array<string, mixed> $receipt */
    private static function writeReceipt(string $runtime, array $receipt): void
    {
        $path = $runtime.'/baseline.json';
        self::require(! file_exists($path) && ! is_link($path));
        $bytes = Qa3316BatchDLifecycle::encode($receipt);
        $previous = umask(0077);
        try {
            $stream = fopen($path, 'x');
        } finally {
            umask($previous);
        }
        self::require($stream !== false);
        try {
            self::require(chmod($path, 0600) && fwrite($stream, $bytes) === strlen($bytes) && fflush($stream) && fsync($stream));
        } finally {
            fclose($stream);
        }
        $handle = fopen($runtime, 'r');
        self::require($handle !== false);
        try {
            self::require(fsync($handle));
        } finally {
            fclose($handle);
        }
        $stat = lstat($path);
        self::require($stat !== false && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0600 && $stat['nlink'] === 1);
    }

    private static function integer(mixed $row, string $key): int
    {
        self::require(is_object($row));
        $value = $row->{$key} ?? null;
        self::require(is_int($value) || (is_string($value) && preg_match('/\A[0-9]{1,9}\z/D', $value) === 1));

        return (int) $value;
    }

    private static function password(): string
    {
        $value = getenv('DB_PASSWORD');
        self::require(is_string($value) && preg_match('/\A[a-f0-9]{64}\z/D', $value) === 1);

        return $value;
    }

    private static function ownerUid(): int
    {
        $value = getenv('UIM_QA_BATCHD_OWNER_UID');
        self::require(is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/D', $value) === 1);

        return (int) $value;
    }

    private static function descriptor(string $key): int
    {
        $value = getenv($key);
        self::require(is_string($value) && preg_match('/\A(?:[3-9]|[1-9][0-9]{1,5})\z/D', $value) === 1);

        return (int) $value;
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D baseline CLI refused.');
        }
    }
}

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    fwrite(STDERR, "Refusing: the Batch D baseline CLI is a CLI-only tool.\n");
    exit(2);
}

exit(Qa3316BatchDBootstrap::main(array_values(array_slice($argv, 1))));
