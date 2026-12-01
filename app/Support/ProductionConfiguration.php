<?php

namespace App\Support;

use App\Services\SecurityAuditContext;

/**
 * Production-only configuration contract for the audited Hostinger target.
 *
 * Pure validation: no container, database or filesystem access, so it can be
 * unit-tested without booting the application. `App\Providers\ProductionConfigurationGuard`
 * refuses to boot a production environment that violates these rules, and
 * `tests/Unit/ProductionConfigurationTest.php` pins the shipped example files
 * to the same contract.
 */
final class ProductionConfiguration
{
    /**
     * The audited Hostinger plan is MariaDB-only: the MySQL ledger migration
     * throws when it sees a MariaDB server, so a production deployment pinned
     * to the `mysql` driver cannot migrate the target database (audit C-2).
     * A genuine MySQL 8 production would require a deliberate code change.
     */
    public const PRODUCTION_DATABASE_DRIVER = 'mariadb';

    /**
     * @param  array{db_connection?: mixed, origin_uuid?: mixed, secure_cookie?: mixed, trusted_proxies?: mixed, debug?: mixed}  $values
     * @return list<string> Human-readable violations; an empty list means the contract holds.
     */
    public static function violations(array $values): array
    {
        $violations = [];

        if (($values['db_connection'] ?? null) !== self::PRODUCTION_DATABASE_DRIVER) {
            $violations[] = 'DB_CONNECTION must be "'.self::PRODUCTION_DATABASE_DRIVER.'" for the Hostinger MariaDB target (C-2).';
        }

        if (($values['debug'] ?? null) !== false) {
            $violations[] = 'APP_DEBUG must resolve to false in production.';
        }

        if (! SecurityAuditContext::isUuid($values['origin_uuid'] ?? null)) {
            $violations[] = 'SECURITY_AUDIT_ORIGIN_UUID must be a fixed UUID value (C-3).';
        }

        if (($values['secure_cookie'] ?? null) !== true) {
            $violations[] = 'SESSION_SECURE_COOKIE must resolve to true (M-1).';
        }

        $proxies = self::parseTrustedProxies($values['trusted_proxies'] ?? null);
        if ($proxies === null || ! self::validTrustedProxies($proxies)) {
            $violations[] = 'TRUSTED_PROXIES must list the platform edge IPs/CIDRs and must not be unset or "*" (H-2).';
        }

        return $violations;
    }

    /**
     * Parse the comma-separated proxy list. Unset/blank/null returns null so the
     * caller can distinguish "not configured" from an explicit empty list.
     *
     * @return list<string>|null
     */
    public static function parseTrustedProxies(mixed $value): ?array
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $entries = array_values(array_filter(
            array_map(trim(...), explode(',', $value)),
            static fn (string $entry): bool => $entry !== '',
        ));

        return $entries === [] ? null : $entries;
    }

    /**
     * A usable production list is non-empty, contains no wildcard, and every
     * entry is an IPv4/IPv6 address or CIDR range.
     *
     * @param  list<string>  $proxies
     */
    public static function validTrustedProxies(array $proxies): bool
    {
        if ($proxies === []) {
            return false;
        }

        foreach ($proxies as $proxy) {
            if (! self::isIpOrCidr($proxy)) {
                return false;
            }
        }

        return true;
    }

    public static function isIpOrCidr(string $value): bool
    {
        $value = trim($value);
        if ($value === '' || $value === '*') {
            return false;
        }

        $parts = explode('/', $value);
        if (count($parts) > 2) {
            return false;
        }

        $address = $parts[0];
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (count($parts) === 1) {
            return true;
        }

        $prefix = $parts[1];
        if ($prefix === '' || ! ctype_digit($prefix)) {
            return false;
        }

        $maximum = str_contains($address, ':') ? 128 : 32;
        $prefix = (int) $prefix;

        // /0 trusts every address, which is equivalent to the refused "*".
        return $prefix >= 1 && $prefix <= $maximum && (string) $prefix === $parts[1];
    }
}
