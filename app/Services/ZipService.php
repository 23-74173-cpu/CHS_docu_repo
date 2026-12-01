<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Bounded, disk-backed ZIP generation with private temporary-file cleanup.
 *
 * Resolves each actor's exact download version before reading its bytes.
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
     * @param  iterable<Document>  $documents
     * @param  array{temp_dir?: string, max_files?: int, max_bytes?: int}|null  $options
     * @return string Path to the generated ZIP file
     *
     * @throws \RuntimeException if bounds exceeded or creation fails
     */
    public function create(iterable $documents, string $archiveName, User $actor, ?array $options = []): string
    {
        $tempDir = $options['temp_dir'] ?? sys_get_temp_dir();
        $maxFiles = $options['max_files'] ?? self::MAX_FILES;
        $maxBytes = $options['max_bytes'] ?? self::MAX_BYTES;
        if ($maxFiles < 1 || $maxBytes < 0) {
            throw new \InvalidArgumentException('Invalid ZIP limits.');
        }

        $temporaryPath = tempnam($tempDir, 'chs-folder-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Unable to create temporary ZIP file.');
        }

        $archive = new ZipArchive;
        $opened = $archive->open($temporaryPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            @unlink($temporaryPath);
            throw new \RuntimeException('Failed to open ZIP archive for writing.');
        }

        $fileCount = 0;
        $totalBytes = 0;
        $seen = [];
        $names = [];

        try {
            $disk = Storage::disk('documents');
            foreach ($documents as $document) {
                if (! $actor->can('download', $document) || $document->trashed()) {
                    continue;
                }
                if (isset($seen[$document->id])) {
                    continue;
                }
                $seen[$document->id] = true;
                $version = DocumentVersions::downloadVersionFor($document, $actor);
                if (! $version?->stored_path || ! $disk->exists($version->stored_path)) {
                    continue;
                }

                if ($fileCount >= $maxFiles) {
                    throw new \OverflowException("ZIP file limit exceeded: maximum {$maxFiles} files.");
                }

                $baseName = basename(str_replace('\\', '/', Str::ascii($version->original_name)));
                $baseName = trim(substr(preg_replace('/[\x00-\x1f\x7f:]/', '_', $baseName), 0, 180), ' .');
                $baseName = $baseName !== '' ? $baseName : 'document-'.$document->id;
                $name = $baseName;
                $suffix = 2;
                while (isset($names[strtolower($name)])) {
                    $name = $baseName.' ('.$suffix++.')';
                }
                $names[strtolower($name)] = true;
                $fileSize = $disk->size($version->stored_path);

                if ($totalBytes + $fileSize > $maxBytes) {
                    throw new \OverflowException('ZIP size limit exceeded: maximum '.self::formatBytes($maxBytes).'.');
                }

                $contents = $disk->get($version->stored_path);
                if (! is_string($contents)) {
                    throw new \RuntimeException('Unable to read ZIP entry.');
                }
                $fileSize = strlen($contents);
                if ($totalBytes + $fileSize > $maxBytes) {
                    throw new \OverflowException('ZIP size limit exceeded: maximum '.self::formatBytes($maxBytes).'.');
                }
                $added = $archive->addFromString($name, $contents);
                if (! $added) {
                    throw new \RuntimeException("Failed to add file '{$name}' to ZIP archive.");
                }

                $fileCount++;
                $totalBytes += $fileSize;
            }

            if ($fileCount === 0) {
                throw new \UnderflowException('No downloadable files are available in this folder.');
            }

            $closed = $archive->close();
            if ($closed !== true) {
                @unlink($temporaryPath);
                throw new \RuntimeException('Failed to close ZIP archive.');
            }

            return $temporaryPath;
        } catch (\Throwable $e) {
            try {
                $archive->close();
            } catch (\Throwable) {
                // The archive may already be closed; never mask the original failure.
            }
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

        return round($bytes, 2).' '.$units[$i];
    }
}
