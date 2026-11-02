<?php

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as FrameworkTestCase;
use Illuminate\Support\Facades\Route;
use RuntimeException;

/**
 * Database-free HTTP middleware integration tests.
 *
 * Intentionally separate from Tests\TestCase, whose disposable
 * MySQL requirements remain mandatory for database-backed tests.
 */
class BackupWriteGuardIntegrationTest extends FrameworkTestCase
{
    private string $marker;

    private string $testStoragePath;

    private string|false $previousStoragePath;

    public function createApplication(): Application
    {
        if (getenv('APP_ENV') !== 'testing'
            || getenv('DB_CONNECTION') !== 'sqlite'
            || getenv('DB_DATABASE') !== ':memory:') {
            throw new RuntimeException(
                'HTTP guard tests require isolated testing SQLite configuration.'
            );
        }

        $this->previousStoragePath = getenv('LARAVEL_STORAGE_PATH');
        $this->testStoragePath = sys_get_temp_dir()
            .'/uim-http-guard-storage-'.bin2hex(random_bytes(12));
        mkdir($this->testStoragePath.'/framework', 0700, true);
        putenv('LARAVEL_STORAGE_PATH='.$this->testStoragePath);
        $_ENV['LARAVEL_STORAGE_PATH'] = $this->testStoragePath;
        $_SERVER['LARAVEL_STORAGE_PATH'] = $this->testStoragePath;

        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(ConsoleKernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame($this->testStoragePath, $this->app->storagePath());
        $this->assertSame($this->testStoragePath, storage_path());

        $this->marker = $this->testStoragePath.'/framework/backup-write-gate';

        Route::get('/_uim_guard_check', fn () => response('READ_OK'));
        Route::post('/_uim_guard_check', fn () => response('WRITE_OK'));
        Route::post('/api/_uim_guard_check', fn () => response('API_OK'));
    }

    protected function tearDown(): void
    {
        if (isset($this->marker)) {
            foreach ([$this->marker, $this->marker.'.lock'] as $path) {
                if (is_file($path) || is_link($path)) {
                    unlink($path);
                }
            }
        }

        if (isset($this->testStoragePath)) {
            $lockPath = $this->testStoragePath.'/framework/backup-write-gate.lock';
            if (is_file($lockPath) || is_link($lockPath)) {
                unlink($lockPath);
            }
            @rmdir($this->testStoragePath.'/framework');
            @rmdir($this->testStoragePath);
        }

        if (isset($this->previousStoragePath) && $this->previousStoragePath !== false) {
            putenv('LARAVEL_STORAGE_PATH='.$this->previousStoragePath);
            $_ENV['LARAVEL_STORAGE_PATH'] = $this->previousStoragePath;
            $_SERVER['LARAVEL_STORAGE_PATH'] = $this->previousStoragePath;
        } else {
            putenv('LARAVEL_STORAGE_PATH');
            unset($_ENV['LARAVEL_STORAGE_PATH'], $_SERVER['LARAVEL_STORAGE_PATH']);
        }

        parent::tearDown();
    }

    public function test_inactive_guard_allows_web_and_api(): void
    {
        $this->get('/_uim_guard_check')
            ->assertOk()->assertSee('READ_OK');

        $this->post('/api/_uim_guard_check')
            ->assertOk()->assertSee('API_OK');

        $this->assertFileExists($this->marker.'.lock');
    }

    public function test_active_guard_blocks_web_and_api_writes(): void
    {
        file_put_contents($this->marker, 'synthetic-only');

        $this->post('/_uim_guard_check')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '120');

        $this->post('/api/_uim_guard_check')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '120');
    }

    public function test_active_guard_blocks_reads(): void
    {
        file_put_contents($this->marker, 'synthetic-only');

        $this->get('/_uim_guard_check')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '120');
    }
}
