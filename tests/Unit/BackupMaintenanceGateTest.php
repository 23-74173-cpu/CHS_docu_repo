<?php

namespace Tests\Unit;

use App\Http\Middleware\BackupWriteGuard;
use App\Services\BackupMaintenanceGate;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class BackupMaintenanceGateTest extends TestCase
{
    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marker = sys_get_temp_dir()
            .'/uim-backup-gate-'.bin2hex(random_bytes(12));
    }

    protected function tearDown(): void
    {
        foreach ([$this->marker, $this->marker.'.lock'] as $path) {
            if (is_file($path) || is_link($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_activation_blocks_http_and_deactivation_restores_it(): void
    {
        BackupMaintenanceGate::activate($this->marker);

        $blocked = (new BackupWriteGuard($this->marker))->handle(
            Request::create('/documents', 'GET'),
            fn (): Response => new Response('ALLOWED', 200)
        );

        $this->assertSame(503, $blocked->getStatusCode());

        BackupMaintenanceGate::deactivate($this->marker);

        $allowed = (new BackupWriteGuard($this->marker))->handle(
            Request::create('/documents', 'GET'),
            fn (): Response => new Response('ALLOWED', 200)
        );

        $this->assertSame(200, $allowed->getStatusCode());
    }

    public function test_activation_timeout_does_not_create_a_gate_marker(): void
    {
        $lock = fopen($this->marker.'.lock', 'c');
        $this->assertNotFalse($lock);
        $this->assertTrue(flock($lock, LOCK_SH));

        try {
            try {
                BackupMaintenanceGate::activate($this->marker, 0.01);
                $this->fail('Activation must time out while a request holds the shared lock.');
            } catch (RuntimeException $exception) {
                $this->assertSame(
                    'Timed out waiting for active HTTP requests to drain.',
                    $exception->getMessage()
                );
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        $this->assertFileDoesNotExist($this->marker);
    }

    public function test_duplicate_activation_preserves_the_existing_marker(): void
    {
        file_put_contents($this->marker, 'active');

        try {
            BackupMaintenanceGate::activate($this->marker, 0.01);
            $this->fail('An existing marker must not be overwritten.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Backup maintenance gate is already active.', $exception->getMessage());
        }

        $this->assertSame('active', file_get_contents($this->marker));
    }

    public function test_deactivation_refuses_to_remove_a_symlink_marker(): void
    {
        symlink($this->marker.'-target', $this->marker);

        try {
            BackupMaintenanceGate::deactivate($this->marker, 0.01);
            $this->fail('A symlink marker must be preserved for manual review.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Refusing to remove a non-regular backup maintenance marker.',
                $exception->getMessage()
            );
        }

        $this->assertTrue(is_link($this->marker));
    }
}
