<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Offline only: reproduces Laravel's generated-cache mode under the QA umask.
 * No application boot, database, Docker, credential or lock access.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class SecurityAuditGeneratedDataTest extends TestCase
{
    private string $runtime;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/vendor/autoload.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/security-audit-console.php';
        $this->runtime = '/tmp/opencode/security-audit-qa-generated'.bin2hex(random_bytes(6));
        mkdir($this->runtime, 0700);
    }

    protected function tearDown(): void
    {
        foreach (['packages.php', 'services.php'] as $name) {
            @unlink($this->runtime.'/'.$name);
        }
        @rmdir($this->runtime);
    }

    public function test_laravel_generated_cache_mode_is_normalized_before_the_guard(): void
    {
        $files = new Filesystem;
        $previous = umask(0077);
        try {
            $files->replace($this->runtime.'/packages.php', "<?php return array ('providers' => array ());");
            $files->replace($this->runtime.'/services.php', "<?php return array ('providers' => array (), 'eager' => array (), 'deferred' => array ());");
        } finally {
            umask($previous);
        }

        foreach (['packages.php', 'services.php'] as $name) {
            $path = $this->runtime.'/'.$name;
            $this->assertSame(0700, fileperms($path) & 0777);
            $this->assertTrue($this->refuses(fn () => \SecurityAuditRuntime::assertGeneratedData($path)));
        }

        \SecurityAuditQa::normalizeGeneratedData($this->runtime);

        foreach (['packages.php', 'services.php'] as $name) {
            $path = $this->runtime.'/'.$name;
            $this->assertSame(0600, fileperms($path) & 0777);
            \SecurityAuditRuntime::assertGeneratedData($path);
        }
    }

    private function refuses(callable $check): bool
    {
        try {
            $check();
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }
}
