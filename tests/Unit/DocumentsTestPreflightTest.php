<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class DocumentsTestPreflightTest extends TestCase
{
    public function test_missing_disposable_target_is_rejected_before_phpunit_starts(): void
    {
        $result = $this->runPreflight([
            'UIM_TEST_DISPOSABLE_DB' => null,
            'DB_DATABASE' => null,
            'DB_HOST' => null,
            'DB_PORT' => null,
            'DB_USERNAME' => null,
            'DB_PASSWORD' => null,
        ]);

        self::assertSame(2, $result['exitCode']);
        self::assertStringContainsString('required environment variable UIM_TEST_DISPOSABLE_DB is missing', $result['output']);
        self::assertFileDoesNotExist($result['marker']);
    }

    public function test_protected_database_is_rejected_before_phpunit_starts(): void
    {
        $result = $this->runPreflight([
            'UIM_TEST_DISPOSABLE_DB' => 'chs_uim_test',
            'DB_DATABASE' => 'chs_uim_test',
        ]);

        self::assertSame(2, $result['exitCode']);
        self::assertStringContainsString('disposable schema name is not allowlisted', $result['output']);
        self::assertFileDoesNotExist($result['marker']);
    }

    /** @param array<string, string|null> $overrides @return array{exitCode:int, output:string, marker:string} */
    private function runPreflight(array $overrides): array
    {
        $directory = sys_get_temp_dir().'/uim-preflight-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700, true);
        $marker = $directory.'/phpunit-started';
        $bin = $directory.'/bin';
        mkdir($bin, 0700);
        $fakePhpUnit = $bin.'/phpunit';
        file_put_contents($fakePhpUnit, "#!/bin/sh\ntouch ".escapeshellarg($marker)."\nexit 99\n");
        chmod($fakePhpUnit, 0700);

        $environment = array_merge($_SERVER, $_ENV, [
            'PATH' => $bin.':'.(getenv('PATH') ?: ''),
            'UIM_TEST_DISPOSABLE_DB' => 'test_uim_workspace_phase1_20261030',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3311',
            'DB_DATABASE' => 'test_uim_workspace_phase1_20261030',
            'DB_USERNAME' => 'uim_verify',
            'DB_PASSWORD' => 'not-a-real-secret',
            'DB_URL' => '',
            'DB_SOCKET' => '',
        ]);
        unset($environment['UIM_TEST_DISPOSABLE_DB'], $environment['DB_DATABASE'], $environment['DB_HOST'], $environment['DB_PORT'], $environment['DB_USERNAME'], $environment['DB_PASSWORD']);
        foreach (['UIM_TEST_DISPOSABLE_DB', 'DB_DATABASE', 'DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
            if (! array_key_exists($key, $overrides)) {
                $default = [
                    'UIM_TEST_DISPOSABLE_DB' => 'test_uim_workspace_phase1_20261030',
                    'DB_DATABASE' => 'test_uim_workspace_phase1_20261030',
                    'DB_HOST' => '127.0.0.1',
                    'DB_PORT' => '3311',
                    'DB_USERNAME' => 'uim_verify',
                    'DB_PASSWORD' => 'not-a-real-secret',
                ][$key];
                $environment[$key] = $default;
            } elseif ($overrides[$key] !== null) {
                $environment[$key] = $overrides[$key];
            }
        }
        foreach ($overrides as $key => $value) {
            $environment[$key] = $value === null ? false : $value;
        }

        $root = dirname(__DIR__, 2);
        $process = new Process(['bash', $root.'/scripts/test-documents-disposable.sh', 'tests/Unit/ExampleTest.php'], $root, $environment);
        $process->run();
        $output = $process->getOutput().$process->getErrorOutput();

        return ['exitCode' => $process->getExitCode() ?? 255, 'output' => $output, 'marker' => $marker];
    }
}
