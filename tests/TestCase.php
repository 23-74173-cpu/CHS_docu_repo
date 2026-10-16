<?php

namespace Tests;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        if (getenv('UIM_TEST_EXISTING_SCHEMA') === '1') {
            $traits = class_uses_recursive(static::class);
            if (isset($traits[DatabaseMigrations::class]) || isset($traits[DatabaseTruncation::class])) {
                throw new \RuntimeException('Migration/truncation test traits are prohibited in existing-schema mode.');
            }
        }

        $app = parent::createApplication();

        if (getenv('UIM_TEST_EXISTING_SCHEMA') === '1') {
            if (! $app->environment('testing') || $app['config']->get('database.default') !== 'mysql'
                || $app['db']->connection()->getDatabaseName() !== 'chs_uim_test') {
                throw new \RuntimeException('Existing-schema tests require chs_uim_test in testing.');
            }

            // Opt-in transaction-only checks: never rebuild or wipe this schema.
            $app['events']->listen(CommandStarting::class, function (CommandStarting $event): void {
                if (str_starts_with($event->command ?? '', 'migrate') || $event->command === 'db:wipe') {
                    throw new \RuntimeException('Migration commands are disabled in existing-schema tests.');
                }
            });
            $app['db']->connection()->beforeExecuting(function (string $query): void {
                if (preg_match('/^\s*(?:create|alter|drop|truncate|rename)\b/i', $query)) {
                    throw new \RuntimeException('Schema-changing SQL is disabled in existing-schema tests.');
                }
            });
            RefreshDatabaseState::$migrated = true;
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'chs_uim_test') {
            throw new \RuntimeException('Tests require the isolated MySQL database chs_uim_test.');
        }
    }
}
