<?php

namespace Tests;

use App\Models\User;
use App\Services\FolderProvisioner;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private bool $securityAuditNonReset = false;

    /**
     * Databases a test process must never reset, wipe, or migrate.
     */
    private const PROTECTED_DATABASES = ['chs_uim', 'chs_uim_test'];

    /**
     * Persistent, retained, or browser-write-only schemas are not PHPUnit
     * targets, even though their names use the test_uim_ prefix.
     */
    private const NON_PHPUNIT_DATABASES = [
        'test_uim_qa_browser',
        'test_uim_qa_browser_write',
        'test_uim_workspace_phase1_20261030',
        'test_uim_workspace_phase2_20261031',
    ];

    // 3316: the fresh disposable MySQL QA instance. H5 port 3317 is not a MySQL target.
    private const APPROVED_TEST_PORTS = ['3306', '3311', '3312', '3313', '3314', '3315', '3316'];

    /**
     * Allowlisted disposable schema names. Only schemas matching this
     * pattern may be used for the intentionally destructive migration and
     * concurrency classes, so a reset can never reach a protected database.
     */
    private const DISPOSABLE_DATABASE_PATTERN = '/^test_uim_[a-z0-9_]{1,48}$/';

    public function createApplication(): Application
    {
        if (class_exists('SimpleMariaDbQa', false)) {
            $this->traitsUsedByTest = class_uses_recursive(static::class);

            return \SimpleMariaDbQa::application(static::class);
        }

        if (getenv('UIM_H5_MARIADB') !== false || getenv('DB_CONNECTION') === 'mariadb' || getenv('DB_PORT') === '3317') {
            throw new RuntimeException('H5 MariaDB execution is disabled before application boot.');
        }

        $disposable = self::disposableDatabase();

        if ($disposable === null) {
            throw new RuntimeException(
                'Tests require an explicit disposable MySQL schema through UIM_TEST_DISPOSABLE_DB.'
            );
        }

        $nonReset = getenv('UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET');
        if ($nonReset !== false && $nonReset !== '') {
            if ($nonReset !== '1') {
                throw new RuntimeException('Invalid audit QA mode.');
            }
            require_once dirname(__DIR__).'/scripts/qa/security-audit-console.php';
            \SecurityAuditQa::assertTestContext(static::class);
            $this->securityAuditNonReset = true;
            $this->traitsUsedByTest = class_uses_recursive(static::class);
            $app = \SecurityAuditQa::application();
        } else {
            $app = parent::createApplication();
        }

        // Disposable-schema mode is the only path that permits destructive
        // traits. Validate Laravel's resolved connection before RefreshDatabase
        // can migrate, and refuse a mismatch instead of silently retargeting it.
        if ($disposable !== null) {
            $connection = $app['config']->get('database.connections.mysql', []);
            $port = (string) ($connection['port'] ?? '');

            if ($app->configurationIsCached()
                || ! $app->environment('testing')
                || $app['config']->get('database.default') !== 'mysql'
                || ($connection['driver'] ?? null) !== 'mysql'
                || ($connection['host'] ?? null) !== '127.0.0.1'
                || ! in_array($port, self::APPROVED_TEST_PORTS, true)
                || ($connection['database'] ?? null) !== $disposable
                || ! is_string($connection['username'] ?? null)
                || $connection['username'] === ''
                || ! in_array($connection['url'] ?? null, [null, ''], true)
                || ! in_array($connection['unix_socket'] ?? null, [null, ''], true)
                || self::hasEnvironmentOverride('DATABASE_URL')
                || self::hasEnvironmentOverride('DB_URL')
                || self::hasEnvironmentOverride('DB_SOCKET')) {
                throw new RuntimeException(
                    'Tests require an uncached testing MySQL connection to the explicit disposable '
                    .'schema on an approved loopback QA port, with no URL or socket override.'
                );
            }

            $database = $app['db']->connection('mysql');
            $identity = $database->selectOne(
                'SELECT DATABASE() AS schema_name, CURRENT_USER() AS account'
            );

            if ($database->getDatabaseName() !== $disposable
                || $identity->schema_name !== $disposable
                || ! str_starts_with($identity->account, $connection['username'].'@')) {
                throw new RuntimeException('Live MySQL identity does not match the disposable test target.');
            }

            $hasSchemaGrant = false;
            foreach ($database->select('SHOW GRANTS FOR CURRENT_USER()') as $grantRow) {
                $grant = (string) array_values((array) $grantRow)[0];
                // MySQL SHOW GRANTS may escape underscores in schema names.
                $normalizedGrant = str_replace('\\_', '_', $grant);
                $schemaGrant = '/\\bON\\s+`?'
                    .preg_quote($disposable, '/')
                    .'`?\\.\\*/i';
                $usageGrant = '/\bGRANT\s+USAGE\s+ON\s+\*\.\*/i';

                if (preg_match($schemaGrant, $normalizedGrant)) {
                    $hasSchemaGrant = true;
                } elseif (! preg_match($usageGrant, $grant)) {
                    throw new RuntimeException('MySQL test account has grants outside the disposable schema.');
                }
            }

            if (! $hasSchemaGrant) {
                throw new RuntimeException('MySQL test account has no grant scoped to the disposable schema.');
            }

            if ($this->securityAuditNonReset) {
                \SecurityAuditQa::assertConnection($database);
                \SecurityAuditQa::installQueryBoundary($database);
            }

            return $app;
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (class_exists('SimpleMariaDbQa', false)) {
            \SimpleMariaDbQa::assertConnection($this->app['db']->connection());
            FolderProvisioner::ensureAll();

            return;
        }

        $expected = self::disposableDatabase();
        if ($expected === null) {
            throw new RuntimeException('Tests require an explicit disposable MySQL schema through UIM_TEST_DISPOSABLE_DB.');
        }

        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== $expected) {
            throw new RuntimeException('Tests require the isolated MySQL database '.$expected.'.');
        }

        if (! $this->securityAuditNonReset) {
            FolderProvisioner::ensureAll();
        }
    }

    /** @param array<string, mixed> $attributes */
    protected function auditUser(array $attributes = []): User
    {
        $run = $this->securityAuditNonReset ? (string) getenv('UIM_QA_RUN_UUID') : (string) Str::uuid();
        $user = User::factory()->create($attributes + ['email' => 'audit-'.$run.'-'.Str::uuid().'@example.invalid']);
        if ($this->securityAuditNonReset) {
            \SecurityAuditQa::registerFixture((string) $user->getKey());
        }

        return $user;
    }

    /**
     * Read and validate the required disposable schema name.
     */
    private static function disposableDatabase(): ?string
    {
        $value = getenv('UIM_TEST_DISPOSABLE_DB');

        if ($value === false || $value === '') {
            return null;
        }

        $browserDatabases = array_values(array_filter([
            getenv('UIM_QA_BROWSER_DB'),
            getenv('UIM_QA_BROWSER_WRITE_DB'),
        ], static fn (mixed $database): bool => is_string($database) && $database !== ''));

        if (! preg_match(self::DISPOSABLE_DATABASE_PATTERN, $value)
            || in_array($value, self::PROTECTED_DATABASES, true)
            || in_array($value, [...self::NON_PHPUNIT_DATABASES, ...$browserDatabases], true)) {
            throw new RuntimeException(
                'UIM_TEST_DISPOSABLE_DB must match '.self::DISPOSABLE_DATABASE_PATTERN
                .' and must not be protected, retained, or reserved for browser-write; got '.$value.'.'
            );
        }

        return $value;
    }

    private static function hasEnvironmentOverride(string $key): bool
    {
        $value = getenv($key);

        return $value !== false && $value !== '';
    }
}
