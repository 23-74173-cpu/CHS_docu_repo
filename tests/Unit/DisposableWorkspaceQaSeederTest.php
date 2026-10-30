<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class DisposableWorkspaceQaSeederTest extends TestCase
{
    public function test_seed_guard_rejects_missing_authorization_before_database_access(): void
    {
        $result = $this->runSeeder(['UIM_ALLOW_DISPOSABLE_QA_SEED' => null]);
        self::assertSame(1, $result['exitCode']);
        self::assertStringContainsString('explicit disposable QA seed authorization', $result['output']);
    }

    public function test_seed_guard_rejects_protected_schema_before_database_access(): void
    {
        $result = $this->runSeeder(['UIM_TEST_DISPOSABLE_DB' => 'chs_uim_test', 'DB_DATABASE' => 'chs_uim_test']);
        self::assertSame(1, $result['exitCode']);
        self::assertStringContainsString('permitted disposable schema', $result['output']);
    }

    public function test_seed_guard_rejects_mismatched_database_before_live_query(): void
    {
        $result = $this->runSeeder(['DB_DATABASE' => 'chs_uim_test']);
        self::assertSame(1, $result['exitCode']);
        self::assertStringContainsString('exact approved disposable schema', $result['output']);
    }

    /** @param array<string, string|null> $overrides @return array{exitCode:int, output:string} */
    private function runSeeder(array $overrides): array
    {
        $root = dirname(__DIR__, 2);
        $environment = [
            'PATH' => getenv('PATH') ?: '',
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3311',
            'DB_DATABASE' => 'test_uim_workspace_phase1_20261030',
            'DB_USERNAME' => 'uim_verify',
            'DB_PASSWORD' => 'invalid',
            'DB_URL' => '',
            'UIM_TEST_DISPOSABLE_DB' => 'test_uim_workspace_phase1_20261030',
            'UIM_ALLOW_DISPOSABLE_QA_SEED' => '1',
            'UIM_QA_SEED_PASSWORD' => 'not-a-real-seed-password-123456',
        ];
        foreach ($overrides as $key => $value) {
            $environment[$key] = $value ?? false;
        }
        $process = new Process([
            'php', 'artisan', 'db:seed', '--class=Database\\Seeders\\DisposableWorkspaceQaSeeder',
            '--env=testing', '--no-interaction',
        ], $root, $environment);
        $process->run();

        return ['exitCode' => $process->getExitCode() ?? 255, 'output' => $process->getOutput().$process->getErrorOutput()];
    }
}
