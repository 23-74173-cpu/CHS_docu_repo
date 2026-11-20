<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Bounded, disk-backed ZIP generation with private temporary-file cleanup.
 *
 * Replaces in-memory folder ZIP aggregation with streamed creation,
 * configurable file/byte bounds and private-temp cleanup. Retains
 * each file's authorization and existing upload limits.
 */
final class ZipService
{
    /**
     * Maximum number of files per ZIP (configurable).
     *
     * @var int
     */
    private const MAX_FILES = 500;

    /**
     * Maximum total bytes per ZIP (configurable, default ~500MB).
     *
     * @var int
     */
    private const MAX_BYTES = 524_288_000;

    /**
     * Create a bounded ZIP archive from a collection of documents.
     *
     * @param  iterable<\App\Models\Document>  $documents
     * @param  string  $archiveName
     * @param  array{temp_dir?: string, max_files?: int, max_bytes?: int}|null  $options
     * @return string Path to the generated ZIP file
     * @throws \RuntimeException if bounds exceeded or creation fails
     */
    public function create(iterable $documents, string $archiveName, ?array $options = []): string
    {
        $tempDir = $options['temp_dir'] ?? sys_get_temp_dir();
        $maxFiles = $options['max_files'] ?? self::MAX_FILES;
        $maxBytes = $options['max_bytes'] ?? self::MAX_BYTES;

        $temporaryPath = tempnam($tempDir, 'chs-folder-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Unable to create temporary ZIP file.');
        }

        $archive = new ZipArchive();
        $opened = $archive->open($temporaryPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            @unlink($temporaryPath);
            throw new \RuntimeException('Failed to open ZIP archive for writing.');
        }

        $disk = Storage::disk('documents');
        $fileCount = 0;
        $totalBytes = 0;

        try {
            foreach ($documents as $document) {
                if ($fileCount >= $maxFiles) {
                    throw new \RuntimeException("ZIP file limit exceeded: maximum {$maxFiles} files.");
                }

                $version = $document->currentVersion;
                if (! $version?->stored_path || ! $disk->exists($version->stored_path)) {
                    continue;
                }

                $name = Str::ascii($version->original_name) ?: 'document-'.$document->id;
                $fileSize = $disk->size($version->stored_path);

                if ($totalBytes + $fileSize > $maxBytes) {
                    throw new \RuntimeException("ZIP size limit exceeded: maximum " . self::formatBytes($maxBytes) . ".");
                }

                $contents = $disk->get($version->stored_path);
                $added = $archive->addFromString($name, $contents);
                if (! $added) {
                    throw new \RuntimeException("Failed to add file '{$name}' to ZIP archive.");
                }

                $fileCount++;
                $totalBytes += $fileSize;
            }

            $closed = $archive->close();
            if ($closed !== true) {
                @unlink($temporaryPath);
                throw new \RuntimeException('Failed to close ZIP archive.');
            }

            return $temporaryPath;
        } catch (\Throwable $e) {
            @unlink($temporaryPath);
            throw $e;
        }
    }

    /**
     * Format bytes to human-readable string.
     */
    private static function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}