<?php

namespace App\Support;

/**
 * Validates persistent QA fixture storage under its owner-only secret directory.
 */
final class QaStoragePath
{
    public static function isPrivateChild(string $storagePath, string $privateRoot, string $childName): bool
    {
        if ($childName === '' || basename($childName) !== $childName
            || is_link($privateRoot) || ! is_dir($privateRoot)) {
            return false;
        }

        $root = realpath($privateRoot);
        $storage = realpath($storagePath);

        if ($root === false
            || $storage === false
            || (fileperms($root) & 0777) !== 0700
            || is_link($storagePath)
            || ! is_dir($storage)
            || $storage !== $root.DIRECTORY_SEPARATOR.$childName
            || (fileperms($storage) & 0777) !== 0700) {
            return false;
        }

        return true;
    }
}
