<?php

namespace Tests;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Databases a test process must never reset, wipe, or migrate.
     */
    private const PROTECTED_DATABASES = ['chs_uim', 'chs_uim_test'];

    /**
     * Allowlisted disposable schema names. Only schemas matching this
     * pattern may be used for the intentionally destructive migration and
     * concurrency classes, so a reset can never reach a protected database.
     */
    private const DISPOSABLE_DATABASE_PATTERN = '/^test_uim_[a-z0-9_]{1,48}$/';

    public function createApplication(): Application
    {
        $disposable = self::disposableDatabase();
        $existingSchema = getenv('UIM_TEST_EXISTING_SCHEMA') === '1';

        if ($disposable === null && $existingSchema) {
            $traits = class_uses_recursive(static::class);
            if (isset($traits[DatabaseMigrations::class]) || isset($traits[DatabaseTruncation::class])) {
                throw new RuntimeException('Migration/truncation test traits are prohibited in existing-schema mode.');
            }
        }

        $app = parent::createApplication();

        // Disposable-schema mode is the only path that permits destructive
        // traits; every connection this process opens is pinned to the
        // allowlisted schema, regardless of the DB_DATABASE environment.
        if ($disposable !== null) {
            $app['config']->set('database.connections.mysql.database', $disposable);

            return $app;
        }

        if ($existingSchema) {
            if (! $app->environment('testing') || $app['config']->get('database.default') !== 'mysql'
                || $app['db']->connection()->getDatabaseName() !== 'chs_uim_test') {
                throw new RuntimeException('Existing-schema tests require chs_uim_test in testing.');
            }

            // Opt-in transaction-only checks: never rebuild or wipe this schema.
            $app['events']->listen(CommandStarting::class, function (CommandStarting $event): void {
                if (str_starts_with($event->command ?? '', 'migrate') || $event->command === 'db:wipe') {
                    throw new RuntimeException('Migration commands are disabled in existing-schema tests.');
                }
            });
            $app['db']->connection()->beforeExecuting(function (string $query): void {
                if (preg_match('/^\s*(?:create|alter|drop|truncate|rename)\b/i', $query)) {
                    throw new RuntimeException('Schema-changing SQL is disabled in existing-schema tests.');
                }
            });
            RefreshDatabaseState::$migrated = true;
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $expected = self::disposableDatabase() ?? 'chs_uim_test';

        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== $expected) {
            throw new RuntimeException('Tests require the isolated MySQL database '.$expected.'.');
        }
    }

    /**
     * Read and validate the opt-in disposable schema name. Returns null
     * when the process should use the shared chs_uim_test database.
     */
    private static function disposableDatabase(): ?string
    {
        $value = getenv('UIM_TEST_DISPOSABLE_DB');

        if ($value === false || $value === '') {
            return null;
        }

        if (! preg_match(self::DISPOSABLE_DATABASE_PATTERN, $value)
            || in_array($value, self::PROTECTED_DATABASES, true)) {
            throw new RuntimeException(
                'UIM_TEST_DISPOSABLE_DB must match '.self::DISPOSABLE_DATABASE_PATTERN
                .' and must not be a protected database; got '.$value.'.'
            );
        }

        return $value;
    }
}
