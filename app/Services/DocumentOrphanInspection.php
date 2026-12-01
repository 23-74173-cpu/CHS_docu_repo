<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Filesystem\FilesystemAdapter;
use RuntimeException;
use Throwable;

/** Read-only inventory. Visible references alone cannot certify another writer has committed. */
final class DocumentOrphanInspection
{
    public function __construct(private Connection $connection) {}

    /** @return array{candidates: int, referenced: int, unreferenced: int, unknown_age: int} */
    public function inspect(FilesystemAdapter $disk, int $olderThanSeconds, int $chunkSize): array
    {
        if ($this->connection->transactionLevel() !== 0) {
            throw new RuntimeException('Storage inspection requires an independent reference read.');
        }
        $result = ['candidates' => 0, 'referenced' => 0, 'unreferenced' => 0, 'unknown_age' => 0];
        $threshold = time() - max(0, $olderThanSeconds);
        $chunkSize = min(5000, max(1, $chunkSize));
        $batch = [];
        try {
            $listing = $disk->getDriver()->listContents('', true);
        } catch (Throwable) {
            $listing = null;
        }

        // A lazy listing failure aborts the whole report; never resume a partial listing.
        $entries = $listing ?? $disk->allFiles();
        foreach ($entries as $entry) {
            if ($listing !== null && ! $entry->isFile()) {
                continue;
            }
            $path = $listing !== null ? $entry->path() : $entry;
            self::assertPath($path);
            try {
                $modified = $listing !== null ? $entry->lastModified() : $disk->lastModified($path);
            } catch (Throwable) {
                $modified = null;
            }
            if (! is_int($modified) || $modified <= 0) {
                $result['unknown_age']++;

                continue;
            }
            if ($modified > $threshold) {
                continue;
            }
            $batch[$path] = true;
            if (count($batch) >= $chunkSize) {
                $this->countBatch(array_keys($batch), $result);
                $batch = [];
            }
        }
        if ($batch !== []) {
            $this->countBatch(array_keys($batch), $result);
        }

        return $result;
    }

    /**
     * No Eloquent scope/status/expiry filter: even archived or multiply-referenced bytes belong to history.
     *
     * @param  array<int, string>  $paths
     * @param  array{candidates: int, referenced: int, unreferenced: int, unknown_age: int}  $result
     */
    private function countBatch(array $paths, array &$result): void
    {
        $known = [];
        foreach (['documents', 'document_versions', 'guest_request_attachments'] as $table) {
            foreach ($this->connection->table($table)->whereIn('stored_path', $paths)->pluck('stored_path') as $path) {
                self::assertPath($path);
                $known[$path] = true;
            }
        }
        $candidates = array_fill_keys($paths, true);
        foreach ($this->connection->table('committee_requests')->select(['payload'])->cursor() as $row) {
            $payload = $row->payload === null ? [] : json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($payload)) {
                throw new RuntimeException('Request attachment references are incomplete.');
            }
            $files = $payload['attachments'] ?? [];
            if (! is_array($files)) {
                throw new RuntimeException('Request attachment references are incomplete.');
            }
            if (isset($payload['attachment'])) {
                $files[] = $payload['attachment'];
            }
            foreach ($files as $file) {
                if (! is_array($file)) {
                    throw new RuntimeException('Request attachment references are incomplete.');
                }
                if (! array_key_exists('path', $file)) {
                    if (($file['status'] ?? null) !== 'unavailable') {
                        throw new RuntimeException('Request attachment path is incomplete.');
                    }

                    continue;
                }
                self::assertPath($file['path']);
                if (isset($candidates[$file['path']])) {
                    $known[$file['path']] = true;
                }
            }
        }
        $referenced = count(array_intersect_key($candidates, $known));
        $result['candidates'] += count($paths);
        $result['referenced'] += $referenced;
        $result['unreferenced'] += count($paths) - $referenced;
    }

    private static function assertPath(mixed $path): void
    {
        if (! is_string($path) || $path === '' || str_contains($path, "\0") || str_contains($path, '\\')
            || str_starts_with($path, '/') || preg_match('~(?:^|/)\.{1,2}(?:/|$)|//|^[A-Za-z]:~', $path)) {
            throw new RuntimeException('Storage reference path cannot be inspected safely.');
        }
    }
}
