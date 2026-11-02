<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase as ApplicationTestCase;

require_once dirname(__DIR__).'/TestCase.php';

class DisposableDatabaseGuardTest extends TestCase
{
    private array $originalEnvironment = [];

    protected function tearDown(): void
    {
        foreach ($this->originalEnvironment as $key => $value) {
            if ($value === false) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv($key.'='.$value);
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        parent::tearDown();
    }

    public function test_persistent_browser_schema_is_rejected_as_a_phpunit_target(): void
    {
        $schema = 'test_uim_nov2026_v2_browser';
        $this->setEnvironment([
            'UIM_TEST_DISPOSABLE_DB' => $schema,
            'UIM_QA_BROWSER_DB' => $schema,
            'UIM_QA_BROWSER_WRITE_DB' => '',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must not be protected, retained, or reserved');

        $this->disposableDatabase();
    }

    public function test_browser_write_schema_is_rejected_as_a_phpunit_target(): void
    {
        $schema = 'test_uim_nov2026_v2_browser_write';
        $this->setEnvironment([
            'UIM_TEST_DISPOSABLE_DB' => $schema,
            'UIM_QA_BROWSER_DB' => 'test_uim_nov2026_v2_browser',
            'UIM_QA_BROWSER_WRITE_DB' => $schema,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must not be protected, retained, or reserved');

        $this->disposableDatabase();
    }

    public function test_distinct_phpunit_schema_remains_allowlisted(): void
    {
        $schema = 'test_uim_nov2026_v2_phpunit';
        $this->setEnvironment([
            'UIM_TEST_DISPOSABLE_DB' => $schema,
            'UIM_QA_BROWSER_DB' => 'test_uim_nov2026_v2_browser',
            'UIM_QA_BROWSER_WRITE_DB' => 'test_uim_nov2026_v2_browser_write',
        ]);

        $this->assertSame($schema, $this->disposableDatabase());
    }

    public function test_new_loopback_qa_port_is_in_the_phpunit_allowlist(): void
    {
        $reflection = new \ReflectionClass(ApplicationTestCase::class);

        $this->assertContains('3314', $reflection->getConstant('APPROVED_TEST_PORTS'));
    }

    private function disposableDatabase(): ?string
    {
        $method = new ReflectionMethod(ApplicationTestCase::class, 'disposableDatabase');

        return $method->invoke(null);
    }

    /** @param array<string, string> $variables */
    private function setEnvironment(array $variables): void
    {
        foreach (['UIM_TEST_DISPOSABLE_DB', 'UIM_QA_BROWSER_DB', 'UIM_QA_BROWSER_WRITE_DB'] as $key) {
            $this->originalEnvironment[$key] ??= getenv($key);
            $value = $variables[$key] ?? '';

            if ($value === '') {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);

                continue;
            }

            putenv($key.'='.$value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}
