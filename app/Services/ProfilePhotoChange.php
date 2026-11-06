<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use LogicException;
use RuntimeException;
use Throwable;

/** One staged public profile upload; never a transaction across DB and storage. */
final class ProfilePhotoChange
{
    private ?string $candidate = null;

    private ?bool $oldExists = null;

    private bool $committed = false;

    private bool $rolledBack = false;

    private ?string $old;

    public function __construct(private FilesystemAdapter $disk, ?string $original)
    {
        $this->old = self::managedPath($original, $disk->url(''));
    }

    public static function managedPath(?string $url, string $publicBase): ?string
    {
        if ($url === null) {
            return null;
        }
        foreach (array_unique([rtrim($publicBase, '/').'/', '/storage/']) as $prefix) {
            if (str_starts_with($url, $prefix)) {
                $relative = substr($url, strlen($prefix));
                if (preg_match('~\Auim/(?:profiles/)?[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)\z~D', $relative) === 1) {
                    return $relative;
                }
            }
        }

        return null;
    }

    public function requiresVerification(): bool
    {
        return $this->oldExists ??= $this->old !== null && $this->disk->exists($this->old);
    }

    public function stage(UploadedFile $file): string
    {
        if ($this->candidate !== null || $this->committed || $this->rolledBack) {
            throw new LogicException('Photo change has already been staged or completed.');
        }
        $path = 'uim/profiles/'.$file->hashName();
        if (self::managedPath('/storage/'.$path, '/storage') !== $path || $this->disk->exists($path)) {
            throw new RuntimeException('Profile upload destination refused.');
        }
        // Remember our unique candidate before writing so even partial failures can
        // be cleaned after a confirmed database rollback, never by deleting the old.
        $this->candidate = $path;
        if ($this->disk->putFileAs('uim/profiles', $file, basename($path)) !== $path || ! $this->disk->exists($path)) {
            throw new RuntimeException('Profile upload failed.');
        }

        return $this->disk->url($path);
    }

    /** Call only after the owning database transaction returned successfully. */
    public function commit(): bool
    {
        if ($this->rolledBack || $this->oldExists === null) {
            throw new LogicException('Photo cleanup requires inspected state and a successful owning commit.');
        }
        $this->committed = true;

        return ! $this->requiresVerification() || $this->remove($this->old);
    }

    /** Call only after confirmed rollback; never after an ambiguous commit result. */
    public function rollback(): bool
    {
        if ($this->committed) {
            throw new LogicException('Committed photo cannot be rolled back.');
        }
        $this->rolledBack = true;

        return $this->candidate === null || $this->remove($this->candidate);
    }

    private function remove(string $path): bool
    {
        try {
            if (! $this->disk->exists($path)) {
                return true;
            }

            return $this->disk->delete($path) && ! $this->disk->exists($path);
        } catch (Throwable) {
            return false;
        }
    }
}
