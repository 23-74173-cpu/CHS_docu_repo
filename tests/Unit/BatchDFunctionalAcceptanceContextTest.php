<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Feature\BatchDProtectedActionsTest;

final class BatchDFunctionalAcceptanceContextTest extends TestCase
{
    public function test_live_locked_runner_context_diagnostic(): void
    {
        if (getenv('UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC') !== '1') {
            $this->assertTrue(true);

            return;
        }

        $keys = [
            'APP_ENV', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
            'DB_URL', 'DB_SOCKET', 'DATABASE_URL', 'UIM_QA_PHPUNIT_DB', 'UIM_QA_PHPUNIT_USERNAME',
            'UIM_TEST_DISPOSABLE_DB', 'UIM_QA_ROLE', 'UIM_QA_PORT', 'UIM_QA_EXPECTED_PORT',
            'UIM_QA_EXPECTED_CURRENT_USER', 'UIM_QA_ALLOW_MIGRATIONS', 'UIM_QA_ALLOW_TESTS',
            'UIM_QA_SERVER_UUID', 'UIM_QA_MYSQL_VERSION', 'UIM_QA_LOCK_FD', 'UIM_QA_INSTANCE_LOCK_FD',
            'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET', 'UIM_QA_BATCHD_FUNCTIONAL',
            'UIM_EMAIL_NOTIFICATIONS_ENABLED', 'MAIL_MAILER', 'UIM_TEST_EXISTING_SCHEMA',
            'SESSION_DRIVER', 'CACHE_STORE',
        ];
        $process = [];
        foreach ($keys as $key) {
            $value = getenv($key);
            $process[$key] = $value === false ? false : $value;
        }
        $descriptors = array_values(array_filter(array_map(
            static fn (string $path): int => (int) basename($path),
            glob('/proc/self/fd/[0-9]*') ?: [],
        ), static fn (int $fd): bool => $fd >= 3));
        $failures = BatchDProtectedActionsTest::functionalRunnerContextFailures(
            $process,
            array_intersect_key($_ENV, array_flip($keys)),
            array_intersect_key($_SERVER, array_flip($keys)),
            $descriptors,
            false,
            false,
        );

        $this->assertSame([], $failures, 'Context mismatch labels: '.implode(', ', $failures));
    }

    public function test_locked_runner_context_accepts_the_preflight_permitted_empty_non_reset_flag(): void
    {
        $process = $this->runnerEnvironment();
        $process['UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET'] = '';

        $this->assertSame([], BatchDProtectedActionsTest::functionalRunnerContextFailures(
            $process,
            $process,
            [],
            [41, 42],
        ));
    }

    public function test_functional_context_requires_the_original_array_session_driver(): void
    {
        $process = $this->runnerEnvironment();
        unset($process['SESSION_DRIVER']);

        $failures = BatchDProtectedActionsTest::functionalRunnerContextFailures($process, $process, [], [41, 42]);

        $this->assertContains('getenv:SESSION_DRIVER', $failures);
    }

    public function test_phpunit_xml_server_overrides_are_reported_by_name_before_app_boot(): void
    {
        $process = $this->runnerEnvironment();
        $server = [
            'DB_PORT' => '3306',
            'DB_DATABASE' => 'chs_uim_test',
            'DB_USERNAME' => 'chs_test',
        ];

        $failures = BatchDProtectedActionsTest::functionalRunnerContextFailures($process, $process, $server, [41, 42]);

        $this->assertSame(['$_SERVER.DB_PORT', '$_SERVER.DB_DATABASE', '$_SERVER.DB_USERNAME'], $failures);
        $this->assertStringNotContainsString($process['DB_PASSWORD'], implode(' ', $failures));
    }

    public function test_phpunit_env_and_missing_process_values_are_reported_by_name_only(): void
    {
        $process = $this->runnerEnvironment();
        $phpEnv = $process;
        $phpEnv['UIM_QA_ALLOW_TESTS'] = '0';
        unset($process['UIM_QA_ALLOW_TESTS']);

        $failures = BatchDProtectedActionsTest::functionalRunnerContextFailures($process, $phpEnv, [], [41, 42]);

        $this->assertContains('getenv:UIM_QA_ALLOW_TESTS', $failures);
        $this->assertContains('$_ENV.UIM_QA_ALLOW_TESTS', $failures);
        $this->assertStringNotContainsString('synthetic-not-a-secret', implode(' ', $failures));
    }

    public function test_missing_inherited_schema_lock_is_identified_without_values(): void
    {
        $process = $this->runnerEnvironment();
        $failures = BatchDProtectedActionsTest::functionalRunnerContextFailures($process, $process, [], [42]);

        $this->assertSame(['inherited-descriptor:UIM_QA_LOCK_FD'], $failures);
        $this->assertStringNotContainsString($process['DB_PASSWORD'], implode(' ', $failures));
    }

    /** @return array<string, string> */
    private function runnerEnvironment(): array
    {
        return [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3316',
            'DB_DATABASE' => 'test_uim_qa3316_phpunit',
            'UIM_QA_PHPUNIT_DB' => 'test_uim_qa3316_phpunit',
            'UIM_TEST_DISPOSABLE_DB' => 'test_uim_qa3316_phpunit',
            'UIM_QA_ROLE' => 'phpunit',
            'UIM_QA_PORT' => '3316',
            'UIM_QA_EXPECTED_PORT' => '3316',
            'UIM_QA_ALLOW_MIGRATIONS' => '1',
            'UIM_QA_ALLOW_TESTS' => '1',
            'UIM_QA_BATCHD_FUNCTIONAL' => '1',
            'UIM_QA_PHPUNIT_USERNAME' => 'uim_qa3316_phpunit',
            'DB_USERNAME' => 'uim_qa3316_phpunit',
            'UIM_QA_EXPECTED_CURRENT_USER' => 'uim_qa3316_phpunit@%',
            'DB_PASSWORD' => 'synthetic-not-a-secret',
            'UIM_QA_SERVER_UUID' => 'synthetic-server-uuid',
            'UIM_QA_MYSQL_VERSION' => '8.0.45',
            'UIM_QA_LOCK_FD' => '41',
            'UIM_QA_INSTANCE_LOCK_FD' => '42',
            'MAIL_MAILER' => 'array',
            'UIM_EMAIL_NOTIFICATIONS_ENABLED' => 'false',
            'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET' => false,
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
        ];
    }
}
