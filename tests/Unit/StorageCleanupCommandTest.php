<?php

namespace Tests\Unit;

use App\Console\Commands\PruneDocumentOrphans;
use App\Console\Commands\StorageHousekeeping;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Synthetic IO only; no Artisan or application boot. */
final class StorageCleanupCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        parent::tearDown();
    }

    public function test_scheduled_apply_refuses_before_any_database_or_storage_access(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        foreach ([PruneDocumentOrphans::class, StorageHousekeeping::class] as $type) {
            $command = $this->getMockBuilder($type)->onlyMethods(['option', 'error'])->getMock();
            $command->expects($this->once())->method('option')->with('dry-run')->willReturn(false);
            $command->expects($this->once())->method('error')->with($this->stringContains('writer coordination'));
            $this->assertSame(1, $command->handle());
        }
    }

    public function test_failed_inspection_is_generic_and_never_reports_success(): void
    {
        Facade::setFacadeApplication(new Container);
        DB::swap(new class
        {
            public function connection(): never
            {
                throw new RuntimeException('Synthetic internal detail must not be printed.');
            }
        });
        foreach ([PruneDocumentOrphans::class, StorageHousekeeping::class] as $type) {
            $command = $this->getMockBuilder($type)->onlyMethods(['option', 'error', 'info'])->getMock();
            $command->method('option')->willReturn(true);
            $message = $type === StorageHousekeeping::class
                ? 'Reference inspection incomplete; no files or logs changed. Check database and storage availability.'
                : 'Reference inspection incomplete; no files changed. Check database and storage availability.';
            $command->expects($this->once())->method('error')->with($message);
            $command->expects($this->never())->method('info');
            $this->assertSame(1, $command->handle());
        }
    }
}
