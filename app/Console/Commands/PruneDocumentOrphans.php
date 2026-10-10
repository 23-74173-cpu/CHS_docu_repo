<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneDocumentOrphans extends Command
{
    protected $signature = 'documents:prune-orphans {--dry-run : List orphaned files without deleting them}';

    protected $description = 'Remove private document files that no longer have a database row';

    public function handle(): int
    {
        $known = Document::withTrashed()->pluck('stored_path')->flip();
        $disk = Storage::disk('documents');
        $removed = 0;

        foreach ($disk->allFiles() as $path) {
            if ($known->has($path)) {
                continue;
            }

            $removed++;
            if (! $this->option('dry-run')) {
                $disk->delete($path);
            }
        }

        $this->info(($this->option('dry-run') ? 'Found ' : 'Removed ').$removed.' orphaned document file(s).');

        return self::SUCCESS;
    }
}
