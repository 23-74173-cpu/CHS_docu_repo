<?php

use App\Support\IsolatedQaContactProvider;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;

require_once __DIR__.'/fresh-qa-baseline.php';

/**
 * Phase 8.10 Batch A target profile for the isolated 3316 instance. PREPARATION ONLY.
 *
 * Definitions and pure checks for independent review. There is no CLI entry point, it never
 * boots the application or opens a connection, and nothing here can arm Batch A: the helper
 * port allowlist still refuses 3316 until a separately reviewed, owner-approved change.
 */
final class Qa3316AuditProfile
{
    public const HOST = '127.0.0.1';

    public const PORT = '3316';

    public const SCHEMA = 'test_uim_qa3316_audit';

    public const RUNNER = 'uim_qa3316_audit';

    public const WITNESS = 'uim_qa3316_audit_ro';

    /** Matches the existing 3316 accounts; see the review package (F-07) before changing. */
    public const ACCOUNT_HOST = '%';

    public const CONTAINER = 'uim-mysql-qa-3316-20261111';

    public const SERVER_UUID = 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c';

    public const MYSQL_VERSION = '8.0.45';

    /** Docker Config.Image of the container; the owner approves this whole reference. */
    public const IMAGE = 'mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff';

    public const LEDGER = '2026_11_05_230000_create_security_audit_events_table.php';

    public const LEDGER_SHA256 = 'bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e';

    /** Stage 1: baseline and the sole ledger migration. */
    public const STAGE_ONE_PRIVILEGES = ['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'ALTER', 'DROP', 'INDEX', 'REFERENCES', 'CREATE TEMPORARY TABLES'];

    /** Stage 2: after apply-and-test, before verify-existing. The runner's minimum. */
    public const STAGE_TWO_PRIVILEGES = ['SELECT', 'INSERT', 'UPDATE', 'DELETE'];

    public const WITNESS_PRIVILEGES = ['SELECT', 'SHOW VIEW'];

    /** Never selectable, whatever a handoff or environment says. */
    public const REFUSED_SCHEMAS = [
        'chs_uim', 'chs_uim_test',
        'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write',
        'test_uim_qa_browser', 'test_uim_qa_browser_write',
        'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031',
        'test_uim_local_b4d_20261106', 'test_uim_b4a_fresh_20261105',
    ];

    /** Exactly the dedicated audit target: no other port, schema or account is accepted. */
    public static function assertTarget(string $host, string $port, string $schema, string $username): void
    {
        self::require($host === self::HOST && $port === self::PORT);
        self::require(preg_match('/\Atest_uim_[a-z0-9_]{1,48}\z/D', $schema) === 1);
        self::require(! in_array($schema, self::REFUSED_SCHEMAS, true) && ! str_starts_with($schema, 'test_uim_qa3316_batchd'));
        self::require($schema === self::SCHEMA && $username === self::RUNNER);
    }

    public static function runnerAccount(): string
    {
        return self::RUNNER.'@'.self::ACCOUNT_HOST;
    }

    /**
     * Exact SHOW GRANTS shape: USAGE plus one escaped schema-level grant with exactly the
     * expected privileges. Anything else (other schemas, wildcards, globals, roles, GRANT
     * OPTION, missing or extra privileges) refuses.
     *
     * @param  list<string>  $grants
     * @param  list<string>  $privileges
     */
    public static function assertGrants(array $grants, string $username, array $privileges): void
    {
        self::require(in_array($username, [self::RUNNER, self::WITNESS], true));
        $account = '`'.$username.'`@`'.self::ACCOUNT_HOST.'`';
        $usage = 'GRANT USAGE ON *.* TO '.$account;
        self::require(count($grants) === 2 && count(array_filter($grants, fn ($grant) => $grant === $usage)) === 1);
        $grant = array_values(array_filter($grants, fn ($grant) => $grant !== $usage))[0];
        self::require(is_string($grant));
        $suffix = ' ON `'.str_replace('_', '\\_', self::SCHEMA).'`.* TO '.$account;
        self::require(str_starts_with($grant, 'GRANT ') && str_ends_with($grant, $suffix));
        $actual = explode(', ', substr($grant, 6, -strlen($suffix)));
        $expected = $privileges;
        sort($actual, SORT_STRING);
        sort($expected, SORT_STRING);
        self::require(count(array_unique($actual)) === count($actual) && $actual === $expected);
    }

    /** @param  list<string>  $schemas  non-system schemas visible to the connection */
    public static function assertVisibleSchemas(array $schemas): void
    {
        self::require($schemas === [self::SCHEMA]);
    }

    /** Runner session identity on its own connection, before any baseline or evidence. */
    public static function assertServer(ConnectionInterface $connection): void
    {
        $row = $connection->selectOne('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, CURRENT_ROLE() AS role_name, VERSION() AS version, @@server_uuid AS uuid, @@GLOBAL.partial_revokes AS partial_revokes, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset, @@default_storage_engine AS engine', [], false);
        self::require(is_object($row));
        foreach (['schema_name' => self::SCHEMA, 'account' => self::runnerAccount(), 'role_name' => 'NONE', 'version' => self::MYSQL_VERSION, 'uuid' => self::SERVER_UUID, 'utc_offset' => '00:00:00', 'engine' => 'InnoDB'] as $key => $expected) {
            self::require(($row->{$key} ?? null) === $expected);
        }
        // Escaped literal grants are only exact with partial_revokes OFF.
        self::require(in_array($row->partial_revokes ?? null, [0, '0'], true));
        $schemas = array_map(fn ($schema) => (string) ($schema->SCHEMA_NAME ?? ''), $connection->select("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME", [], false));
        self::assertVisibleSchemas($schemas);
        self::assertGrants(array_map(fn ($grant) => (string) array_values((array) $grant)[0], $connection->select('SHOW GRANTS FOR CURRENT_USER()', [], false)), self::RUNNER, self::STAGE_ONE_PRIVILEGES);
    }

    public static function assertEmpty(ConnectionInterface $connection): void
    {
        foreach (['TABLES' => 'TABLE_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $table => $column) {
            $row = $connection->selectOne('SELECT COUNT(*) AS object_count FROM information_schema.'.$table.' WHERE '.$column.' = ?', [self::SCHEMA], false);
            self::require(is_object($row) && in_array($row->object_count ?? null, [0, '0'], true));
        }
    }

    /** @return list<string> the frozen 52 non-ledger migration paths */
    public static function sources(): array
    {
        $paths = FreshQaBaseline::review(dirname(__DIR__, 2));
        self::require(count($paths) === 52);
        self::require(hash_file('sha256', dirname(__DIR__, 2).'/database/migrations/'.self::LEDGER) === self::LEDGER_SHA256);

        return $paths;
    }

    /**
     * Reviewed baseline loader (A-5). Never called from this file: it only runs from a
     * separately reviewed, owner-approved launcher that has verified the target, the lock and
     * assertServer() first. The ledger is never applied here. The caller must not approve the
     * resulting fingerprint itself; the owner approves it from witness evidence.
     */
    public static function baseline(Container $container, DatabaseManager $resolver): void
    {
        $paths = self::sources();
        $connection = $resolver->connection('mysql');
        self::require($connection->getDatabaseName() === self::SCHEMA);
        FreshQaBaseline::assertSession($connection);
        self::assertServer($connection);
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
        self::require(! $connection->getSchemaBuilder()->hasTable('security_audit_events'));
    }

    /**
     * Review text for the bootstrap admin (A-3). Placeholders are deliberately invalid SQL,
     * so the text cannot be pasted and run without generating real credentials privately.
     */
    public static function bootstrapSql(): string
    {
        $schema = '`'.str_replace('_', '\\_', self::SCHEMA).'`';

        return implode("\n", [
            'CREATE DATABASE `'.self::SCHEMA.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
            "CREATE USER '".self::RUNNER."'@'".self::ACCOUNT_HOST."' IDENTIFIED BY <RUNNER_SECRET_FROM_PRIVATE_HANDOFF> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;",
            "CREATE USER '".self::WITNESS."'@'".self::ACCOUNT_HOST."' IDENTIFIED BY <WITNESS_SECRET_FROM_PRIVATE_FILE> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;",
            'GRANT '.implode(', ', self::STAGE_ONE_PRIVILEGES).' ON '.$schema.".* TO '".self::RUNNER."'@'".self::ACCOUNT_HOST."';",
            'GRANT '.implode(', ', self::WITNESS_PRIVILEGES).' ON '.$schema.".* TO '".self::WITNESS."'@'".self::ACCOUNT_HOST."';",
        ]);
    }

    /** Review text for the stage-2 reduction (A-7). */
    public static function stageTwoSql(): string
    {
        $revoke = array_values(array_diff(self::STAGE_ONE_PRIVILEGES, self::STAGE_TWO_PRIVILEGES));

        return 'REVOKE '.implode(', ', $revoke).' ON `'.str_replace('_', '\\_', self::SCHEMA).'`.* FROM \''.self::RUNNER."'@'".self::ACCOUNT_HOST."';";
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch A 3316 profile guard refused. Preserve partial state.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch A 3316 profile has no entry point: preparation only, pending independent review and owner approval.\n");
    exit(2);
}
