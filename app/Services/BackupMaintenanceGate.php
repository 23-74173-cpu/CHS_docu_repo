<?php

namespace App\Services;

use RuntimeException;

/**
 * Coordinates the HTTP admission marker with requests holding shared locks.
 * This does not stop or drain queue, scheduler, CLI, or external writers.
 */
class BackupMaintenanceGate
{
    public static function activate(string $markerPath, float $timeoutSeconds = 30): void
    {
        $lock = self::openLock($markerPath);

        try {
            self::acquireExclusive($lock, $timeoutSeconds);

            if (self::markerExists($markerPath)) {
                throw new RuntimeException('Backup maintenance gate is already active.');
            }

            $marker = @fopen($markerPath, 'x');

            if ($marker === false) {
                throw new RuntimeException('Unable to create backup maintenance marker.');
            }

            try {
                if (! @chmod($markerPath, 0600)) {
                    throw new RuntimeException('Unable to restrict backup maintenance marker permissions.');
                }
            } finally {
                fclose($marker);
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function deactivate(string $markerPath, float $timeoutSeconds = 30): void
    {
        $lock = self::openLock($markerPath);

        try {
            self::acquireExclusive($lock, $timeoutSeconds);

            if (! self::markerExists($markerPath)) {
                return;
            }

            if (is_link($markerPath) || ! is_file($markerPath)) {
                throw new RuntimeException('Refusing to remove a non-regular backup maintenance marker.');
            }

            if (! @unlink($markerPath)) {
                throw new RuntimeException('Unable to remove backup maintenance marker.');
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return resource */
    public static function acquireRequestLock(string $markerPath)
    {
        $lock = self::openLock($markerPath);

        if (! flock($lock, LOCK_SH)) {
            fclose($lock);
            throw new RuntimeException('Unable to acquire shared backup admission lock.');
        }

        return $lock;
    }

    private static function openLock(string $markerPath)
    {
        $lockPath = $markerPath.'.lock';

        if (is_link($lockPath)) {
            throw new RuntimeException('Refusing a symlinked backup admission lock.');
        }

        $lock = @fopen($lockPath, 'c');

        if ($lock === false || is_link($lockPath)) {
            if (is_resource($lock)) {
                fclose($lock);
            }

            throw new RuntimeException('Unable to open a safe backup admission lock.');
        }

        @chmod($lockPath, 0600);

        return $lock;
    }

    private static function acquireExclusive($lock, float $timeoutSeconds): void
    {
        $deadline = microtime(true) + max(0, $timeoutSeconds);

        do {
            if (flock($lock, LOCK_EX | LOCK_NB)) {
                return;
            }

            if (microtime(true) >= $deadline) {
                throw new RuntimeException('Timed out waiting for active HTTP requests to drain.');
            }

            usleep(10_000);
        } while (true);
    }

    private static function markerExists(string $markerPath): bool
    {
        return is_file($markerPath) || is_dir($markerPath) || is_link($markerPath);
    }
}
