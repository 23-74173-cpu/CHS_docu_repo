<?php

namespace App\Console\Commands;

use App\Models\Document;
use Generator;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PruneDocumentOrphans extends Command
{
    protected $signature = 'documents:prune-orphans
        {--dry-run : List orphaned files without deleting them}
        {--older-than=1 : Only consider files last modified at least this many days ago (0 disables the age guard)}
        {--chunk=1000 : Number of stored files checked against the database per query}';

    protected $description = 'Remove private document files that no longer have a database row';

    public function handle(): int
    {
        $disk = Storage::disk('documents');
        $chunkSize = max(1, (int) $this->option('chunk'));
        $olderThanDays = max(0, (int) $this->option('older-than'));
        $olderThanSeconds = $olderThanDays * 86400;

        $orphans = 0;
        $scanned = 0;

        foreach ($this->chunks($this->candidateFiles($disk, $olderThanSeconds), $chunkSize) as $batch) {
            $scanned += count($batch);
            $orphans += $this->pruneBatch($disk, $batch);
        }

        $this->info(
            ($this->option('dry-run') ? 'Found ' : 'Removed ').$orphans
            .' orphaned document file(s) among '.$scanned.' candidate file(s).'
        );

        return self::SUCCESS;
    }

    /**
     * Stream stored file paths instead of materialising the whole listing.
     *
     * The Flysystem directory listing is lazily iterated for local and object
     * stores; the array-returning `allFiles()` is only a fallback for a driver
     * that cannot list through Flysystem. Files newer than the age guard are
     * skipped so a document can never be pruned inside the window between its
     * upload and the commit of its database row.
     *
     * @return Generator<int, string>
     */
    private function candidateFiles(Filesystem $disk, int $olderThanSeconds): Generator
    {
        $threshold = $olderThanSeconds > 0 ? time() - $olderThanSeconds : null;

        try {
            $listing = $disk->getDriver()->listContents('', true);
        } catch (Throwable) {
            foreach ($disk->allFiles() as $path) {
                yield $path;
            }

            return;
        }

        foreach ($listing as $item) {
            if (! $item->isFile()) {
                continue;
            }

            if ($threshold !== null) {
                $modified = $item->lastModified();
                if ($modified !== null && $modified > $threshold) {
                    continue;
                }
            }

            yield $item->path();
        }
    }

    /**
     * @param  iterable<string>  $items
     * @return Generator<int, array<int, string>>
     */
    private function chunks(iterable $items, int $size): Generator
    {
        $batch = [];

        foreach ($items as $item) {
            $batch[] = $item;

            if (count($batch) >= $size) {
                yield $batch;
                $batch = [];
            }
        }

        if ($batch !== []) {
            yield $batch;
        }
    }

    /**
     * Resolve one batch against the database and delete the unmatched files.
     *
     * @param  array<int, string>  $paths
     */
    private function pruneBatch(Filesystem $disk, array $paths): int
    {
        $known = Document::withTrashed()->whereIn('stored_path', $paths)->pluck('stored_path')->flip();
        $removed = 0;

        foreach ($paths as $path) {
            if ($known->has($path)) {
                continue;
            }

            $removed++;

            if (! $this->option('dry-run')) {
                $disk->delete($path);
            }
        }

        return $removed;
    }
}
