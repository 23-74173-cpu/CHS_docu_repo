<?php

namespace App\Console\Commands;

use App\Services\DocumentOrphanInspection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StorageHousekeeping extends Command
{
    protected $signature = 'system:storage-housekeeping
        {--dry-run : Report private-file references without changing files or logs}
        {--older-than=7 : Report files at least this many days old (0 reports all known ages)}
        {--chunk=500 : Number of files checked per reference batch}
        {--log-age=30 : Retained compatibility option; log pruning is suspended}';

    protected $description = 'Report-only storage housekeeping pending safe writer coordination and owned-temp retention';

    public function handle(): int
    {
        if (! $this->option('dry-run')) {
            $this->error('No files or logs changed: safe housekeeping requires writer coordination and an owned temporary-file retention contract.');

            return self::FAILURE;
        }
        try {
            $result = (new DocumentOrphanInspection(DB::connection()))->inspect(
                Storage::disk('documents'), max(0, (int) $this->option('older-than')) * 86400,
                max(1, (int) $this->option('chunk')),
            );
        } catch (Throwable) {
            $this->error('Reference inspection incomplete; no files or logs changed. Check database and storage availability.');

            return self::FAILURE;
        }
        $this->info('Found '.$result['unreferenced'].' unreferenced candidate file(s) among '.$result['candidates'].' candidate file(s).');
        $this->line('Referenced: '.$result['referenced'].'; unknown age: '.$result['unknown_age'].'. No files or logs changed; disposal is not certified.');

        return self::SUCCESS;
    }
}
