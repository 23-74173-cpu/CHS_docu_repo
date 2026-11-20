<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * Explicit entry point for the client presentation fixture set.
 *
 * This delegates to the existing synthetic workflow fixture implementation,
 * but only after checking the exact disposable target and local-only services.
 * It is intentionally not called by DatabaseSeeder.
 */
class ClientDemoSeeder extends Seeder
{
    private const DATABASE = 'uim_client_demo_disposable';

    public function run(): void
    {
        $this->assertIsolatedTarget();

        config(['demo.client_entry_validated' => true]);
        $this->call(DemoDataSeeder::class);
    }

    private function assertIsolatedTarget(): void
    {
        $database = (string) DB::connection()->getDatabaseName();
        $documentRoot = storage_path('app/private/client-demo-documents');

        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || DB::connection()->getDriverName() !== 'mysql'
            || config('database.connections.mysql.database') !== self::DATABASE
            || $database !== self::DATABASE
            || DB::selectOne('SELECT DATABASE() AS name')->name !== self::DATABASE
            || config('queue.default') !== 'sync'
            || config('session.driver') !== 'array'
            || config('cache.default') !== 'array'
            || config('mail.default') !== 'log'
            || config('filesystems.disks.documents.driver') !== 'local'
            || rtrim((string) config('filesystems.disks.documents.root'), DIRECTORY_SEPARATOR) !== $documentRoot
            || rtrim(Storage::disk('documents')->path(''), DIRECTORY_SEPARATOR) !== $documentRoot
            || (string) config('demo.manifest_path') !== storage_path('app/private/client-demo-manifest.json')) {
            throw new LogicException('Client demo fixtures require the exact disposable database and isolated local services documented in the client demo guide.');
        }
    }
}
