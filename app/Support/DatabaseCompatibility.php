<?php

namespace App\Support;

/**
 * Narrow database-engine compatibility rule shared by ProtectedCommand,
 * ProtectedAction, MemberAccountChanges and SecurityAudit.
 *
 * Provides a single predicate that replaces MySQL-only driver checks so a
 * validated MariaDB/InnoDB connection is accepted without relaxing
 * transactional, row-lock or strict-mode safeguards. Published specifiers
 * and provider-confirmed capabilities are respected; account-specific
 * runtime behavior is deferred to H5/H6.
 */
final class DatabaseCompatibility
{
    /** Supported drivers for protected transactional workflows. */
    private static array $supported = ['mysql', 'mariadb'];

    /** Minimum InnoDB-supported server version per driver. */
    private static array $minimumVersion = [
        'mysql' => '8.0.16',
        'mariadb' => '10.6',
    ];

    /** Replace MySQL-only JSON-storage-size function. */
    private static array $jsonSizeFn = [
        'mysql' => 'JSON_STORAGE_SIZE',
        'mariadb' => 'OCTET_LENGTH',
    ];

    /** Whether the driver is one that supports protected transactional workflows. */
    public static function isTransactionalDriver(string $driver): bool
    {
        return in_array($driver, self::$supported, true);
    }

    /** Whether the connection driver meets minimum version/engine requirements. */
    public static function isValidEngine(string $driver, ?string $serverVersion = null): bool
    {
        if (! self::isTransactionalDriver($driver)) {
            return false;
        }
        if ($serverVersion === null) {
            return true;
        }
        $minimum = self::$minimumVersion[$driver] ?? '0.0.0';

        return version_compare($serverVersion, $minimum, '>=');
    }

    /** Name of the JSON-size check function for the given driver. */
    public static function jsonSizeFunction(string $driver): string
    {
        return self::$jsonSizeFn[$driver] ?? 'JSON_STORAGE_SIZE';
    }

    /** MySQL-only functions that must not be called on MariaDB. */
    public static function isMySQLOnlyFunction(string $function): bool
    {
        return $function === 'JSON_STORAGE_SIZE';
    }
}
