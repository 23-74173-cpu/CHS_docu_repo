<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('uat:check')]
#[Description('Verify isolated UAT configuration and actual database without exposing secrets')]
class UatEnvironment extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'chs_uim_test'
            || DB::connection()->getDatabaseName() !== 'chs_uim_test'
            || DB::selectOne('SELECT DATABASE() AS name')->name !== 'chs_uim_test') {
            $this->error('Refusing UAT: the actual database must be chs_uim_test in testing.');

            return self::FAILURE;
        }

        if (config('session.driver') !== 'database'
            || config('session.connection') !== 'mysql'
            || config('session.cookie') !== 'chs_uim_uat_session'
            || config('cache.default') !== 'file'
            || config('cache.prefix') !== 'chs_uim_uat_'
            || storage_path() !== base_path('storage/uat')
            || config('filesystems.disks.documents.driver') !== 'local'
            || config('filesystems.disks.documents.root') !== storage_path('app/private/documents')
            || ! is_string(config('uat.password')) || strlen(config('uat.password')) < 16) {
            $this->error('Refusing unsafe UAT configuration. Use php scripts/uat.php.');

            return self::FAILURE;
        }

        if (! Schema::hasTable('sessions') || ! Schema::hasColumn('document_shares', 'recipient_user_id')) {
            $this->error('UAT schema is not ready. Apply pending migrations to the verified test database only.');

            return self::FAILURE;
        }

        $this->info('UAT verified: testing / chs_uim_test; database sessions; isolated cookie, file cache and storage; credential configured.');

        return self::SUCCESS;
    }
}
