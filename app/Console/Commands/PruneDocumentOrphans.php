<?php

namespace App\Console\Commands;

use App\Services\DocumentOrphanInspection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PruneDocumentOrphans extends Command
{
    protected $signature = 'documents:prune-orphans
        {--dry-run : Report unreferenced candidates without deleting files}
        {--older-than=1 : Report files at least this many days old (0 reports all known ages)}
        {--chunk=1000 : Number of stored files checked per reference batch}';

    protected $description = 'Inspect private file references; destructive pruning is disabled pending writer coordination';

    public function handle(): int
    {
        // Age and absent committed rows cannot exclude pending/ambiguous writers.
        if (! $this->option('dry-run')) {
            $this->error('No files removed: safe pruning requires writer coordination. Use --dry-run for an inventory only.');

            return self::FAILURE;
        }
        try {
            $result = (new DocumentOrphanInspection(DB::connection()))->inspect(
                Storage::disk('documents'), max(0, (int) $this->option('older-than')) * 86400,
                max(1, (int) $this->option('chunk')),
            );
        } catch (Throwable) {
            $this->error('Reference inspection incomplete; no files changed. Check database and storage availability.');

            return self::FAILURE;
        }
        $this->info('Found '.$result['unreferenced'].' unreferenced candidate file(s) among '.$result['candidates'].' candidate file(s).');
        $this->line('Referenced: '.$result['referenced'].'; unknown age: '.$result['unknown_age'].'. Nothing deleted; candidates are not proof of safe disposal.');

        return self::SUCCESS;
    }
}
