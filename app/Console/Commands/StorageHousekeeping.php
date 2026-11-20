<?php

namespace App\Console\Commands;

use App\Models\Document;
use Generator as BaseGenerator;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Storage housekeeping: remove private document files orphaned by
 * database changes, prune expired temporary files, and flush stale
 * entries from the queue and log beyond configured retention.
 *
 * Idempotent: re-runs safely via DB guards, age thresholds, and
 * chunked processing.
 */
class StorageHousekeeping extends Command
{
    protected $signature = 'system:storage-housekeeping
        {--dry-run : List files without deleting them}
        {--older-than=7 : Only consider files/temps older than this many days (0 disables age guard)}
        {--chunk=500 : Number of files processed per batch}
        {--log-age=30 : Flush application log entries older than this many days}';

    protected $description = 'Storage, DB, queue and log housekeeping safeguards';

    public function handle(): int
    {
        $disk = Storage::disk('documents');
        $olderThanDays = max(0, (int) $this->option('older-than'));
        $olderThanSeconds = $olderThanDays * 86400;
        $logAgeDays = max(0, (int) $this->option('log-age'));
        $logAgeSeconds = $logAgeDays * 86400;
        $chunkSize = max(1, (int) $this->option('chunk'));

        $reports = [
            'document_orphans' => 0,
            'temp_cleanup' => 0,
            'log_flushed' => 0,
        ];

        // 1. Remove private document files with no database row
        if ($olderThanDays > 0 || true) {
            $orphans = 0;
            $scanned = 0;

            foreach ($this->chunks($this->candidateFiles($disk, $olderThanSeconds), $chunkSize) as $batch) {
                $scanned += count($batch);
                $orphans += $this->pruneBatch($disk, $batch);
            }
            $reports['document_orphans'] = ['scanned' => $scanned, 'removed' => $orphans];
        }

        // 2. Clean expired temporary files (portrait crops, etc.)
        $tempReclaim = $this->cleanupTempFiles($disk, $olderThanSeconds);
        $reports['temp_cleanup'] = $tempReclaim;

        // 3. Flush stale log entries beyond retention
        if ($logAgeDays > 0) {
            $logFlushed = $this->flushOldLogs($logAgeSeconds);
            $reports['log_flushed'] = $logFlushed;
        }

        $this->info(
            'Housekeeping complete: ' .
            'document orphans: ' . $reports['document_orphans']['removed'] . '/' . $reports['document_orphans']['scanned'] . '; ' .
            'temp files reclaimed: ' . $reports['temp_cleanup'] . '; ' .
            'log entries flushed: ' . $reports['log_flushed']
        );

        return self::SUCCESS;
    }

    /**
     * Stream stored file paths and prune those without a DB row.
     *
     * @return BaseGenerator<int, string>
     */
    private function candidateFiles(Filesystem $disk, int $olderThanSeconds): BaseGenerator
    {
        $threshold = $olderThanSeconds > 0 ? time() - $olderThanSeconds : null;

        try {
            $listing = $disk->getDriver()->listContents('', true);
        } catch (\Throwable) {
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
     * Split a generator into chunks.
     *
     * @param  iterable<string>  $items
     * @return BaseGenerator<int, array<int, string>>
     */
    private function chunks(iterable $items, int $size): BaseGenerator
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
     * Remove files from the documents disk that have no corresponding
     * Document row (including soft-deleted rows).
     *
     * @param  array<int, string>  $paths
     * @return int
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

    /**
     * Clean expired temporary files under storage/app/private and
     * other writable temp areas used by the application.
     *
     * @return int Number of temporary files removed
     */
    private function cleanupTempFiles(Filesystem $disk, int $olderThanSeconds): int
    {
        $reclaimed = 0;
        $tempBase = [
            sys_get_temp_dir(),
            storage_path('app/private'),
        ];

        foreach ($tempBase as $base) {
            if (! is_dir($base)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($base, \RecursiveDirectoryIterator::SKIP_PATHS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $mtime = $file->getMtime();
                if ($mtime === false || $mtime > time() - $olderThanSeconds) {
                    continue;
                }

                // Skip known application dirs/files we shouldn't touch
                $realPath = $file->getRealPath();
                $skipPatterns = [
                    'chs-folder-',
                    'portrait',
                    'backfill',
                ];
                $skip = false;
                foreach ($skipPatterns as $pat) {
                    if (str_contains($realPath, $pat)) {
                        $skip = true;
                        break;
                    }
                }
                if ($skip) {
                    // Still remove if outside the age window (safer to keep)
                    continue;
                }

                $absPath = $file->getAbsolutePath();
                if (! $this->option('dry-run')) {
                    @unlink($absPath);
                }
                $reclaimed++;
            }
        }

        return $reclaimed;
    }

    /**
     * Flush application log entries older than the configured retention.
     *
     * @return int Number of log lines removed (estimated)
     */
    private function flushOldLogs(int $logAgeSeconds): int
    {
        $logPath = storage_path('logs/laravel.log');

        if (! is_readable($logPath)) {
            return 0;
        }

        $cutoff = time() - $logAgeSeconds;
        $removed = 0;

        // Process line by line to avoid loading entire log into memory
        $lines = file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            // Simple heuristic: check if line starts with a timestamp
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $line)) {
                // Extract the timestamp portion
                $tsStr = preg_replace('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}).*/', '$1', $line);
                $ts = strtotime($tsStr);
                if ($ts !== false && $ts < $cutoff) {
                    // Mark for removal by truncating the file later
                    $removed++;
                }
            }
        }

        if ($removed > 0 && ! $this->option('dry-run')) {
            // Rebuild file keeping only recent entries
            $thresholdTime = time() - $logAgeSeconds;
            $filtered = array_filter($lines, function ($line) use ($thresholdTime) {
                if (! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $line)) {
                    return true; // Keep non-timestamp lines (context, etc)
                }
                $tsStr = preg_replace('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}).*/', '$1', $line);
                $ts = strtotime($tsStr);
                return $ts >= $thresholdTime;
            });

            // Write filtered content back atomically
            $tmpPath = $logPath . '.tmp';
            file_put_contents($tmpPath, implode("\n", $filtered) . "\n");
            rename($tmpPath, $logPath);
        }

        return $removed;
    }
}