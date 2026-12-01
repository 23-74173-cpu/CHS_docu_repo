<?php

namespace Tests\Unit;

use App\Support\ProductionConfiguration;
use PHPUnit\Framework\TestCase;

/**
 * Offline guard for audit P0-1: the shipped configuration contract, the
 * production boot guard and the real PHP floor from composer.lock.
 *
 * Pure vendor-autoload/--no-configuration test: no application boot, no
 * database, no filesystem writes.
 */
final class ProductionConfigurationTest extends TestCase
{
    private const ORIGIN = '019a4567-1234-7123-8123-123456789abc';

    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        $contents = file_get_contents($path);
        $this->assertIsString($contents, "{$relative} must exist and be readable.");

        return $contents;
    }

    private function safeValues(): array
    {
        return [
            'db_connection' => 'mariadb',
            'origin_uuid' => self::ORIGIN,
            'secure_cookie' => true,
            'trusted_proxies' => '203.0.113.0/24,198.51.100.10',
            'debug' => false,
        ];
    }

    public function test_safe_production_values_have_no_violations(): void
    {
        $this->assertSame([], ProductionConfiguration::violations($this->safeValues()));
    }

    public function test_database_driver_must_be_mariadb_for_the_target(): void
    {
        foreach ([null, '', 'mysql', 'pgsql', 'sqlite'] as $value) {
            $violations = ProductionConfiguration::violations(['db_connection' => $value] + $this->safeValues());
            $this->assertContains(
                'DB_CONNECTION must be "mariadb" for the Hostinger MariaDB target (C-2).',
                $violations,
                'Driver '.var_export($value, true).' must be refused.'
            );
        }
    }

    public function test_origin_uuid_must_be_present_and_well_formed(): void
    {
        foreach ([null, '', 'not-a-uuid', '019a4567-1234-7123-8123-123456789abz'] as $value) {
            $violations = ProductionConfiguration::violations(['origin_uuid' => $value] + $this->safeValues());
            $this->assertContains(
                'SECURITY_AUDIT_ORIGIN_UUID must be a fixed UUID value (C-3).',
                $violations,
                'Origin UUID '.var_export($value, true).' must be refused.'
            );
        }
    }

    public function test_secure_cookie_must_resolve_to_true(): void
    {
        foreach ([false, null, 'false', 0] as $value) {
            $violations = ProductionConfiguration::violations(['secure_cookie' => $value] + $this->safeValues());
            $this->assertContains('SESSION_SECURE_COOKIE must resolve to true (M-1).', $violations);
        }

        $this->assertSame([], ProductionConfiguration::violations(['secure_cookie' => true] + $this->safeValues()));
    }

    public function test_production_debug_must_be_disabled(): void
    {
        foreach ([true, 1, 'true', null] as $value) {
            $violations = ProductionConfiguration::violations(['debug' => $value] + $this->safeValues());
            $this->assertContains('APP_DEBUG must resolve to false in production.', $violations);
        }

        $this->assertSame([], ProductionConfiguration::violations(['debug' => false] + $this->safeValues()));
    }

    public function test_trusted_proxies_must_be_an_explicit_ip_or_cidr_list(): void
    {
        foreach ([null, '', '   ', '*', '203.0.113.0/24,*', 'proxy.example.com', '203.0.113.0/33', '2001:db8::/129', '0.0.0.0/0', '::/0'] as $value) {
            $violations = ProductionConfiguration::violations(['trusted_proxies' => $value] + $this->safeValues());
            $this->assertContains(
                'TRUSTED_PROXIES must list the platform edge IPs/CIDRs and must not be unset or "*" (H-2).',
                $violations,
                'Trusted proxies '.var_export($value, true).' must be refused.'
            );
        }

        foreach (['203.0.113.10', '203.0.113.0/24', '2001:db8::/32', '127.0.0.1,2001:db8::/32'] as $value) {
            $this->assertSame(
                [],
                ProductionConfiguration::violations(['trusted_proxies' => $value] + $this->safeValues()),
                "Trusted proxies {$value} must be accepted."
            );
        }
    }

    public function test_shipped_examples_pin_the_mariadb_and_audit_contract(): void
    {
        $env = $this->read('.env.example');
        $this->assertMatchesRegularExpression('/^DB_CONNECTION=mariadb$/m', $env, 'The target engine must ship as mariadb (C-2).');
        $this->assertDoesNotMatchRegularExpression('/^DB_CONNECTION=mysql$/m', $env);
        $this->assertMatchesRegularExpression('/^SECURITY_AUDIT_ORIGIN_UUID=$/m', $env, 'The key must be documented and left unset (C-3).');
        $this->assertMatchesRegularExpression('/^SESSION_SECURE_COOKIE=true$/m', $env);
        $this->assertDoesNotMatchRegularExpression('/^TRUSTED_PROXIES=\*$/m', $env);
        $this->assertStringContainsString('TRUSTED_PROXIES=203.0.113.0/24', $env);

        $railway = $this->read('deploy/railway.env.example');
        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $railway);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $railway);
        $this->assertMatchesRegularExpression('/^SECURITY_AUDIT_ORIGIN_UUID=/m', $railway);
        $this->assertMatchesRegularExpression('/^TRUSTED_PROXIES=/m', $railway);
        $this->assertDoesNotMatchRegularExpression('/^TRUSTED_PROXIES=\*$/m', $railway);
    }

    public function test_session_configuration_is_secure_by_default_in_production(): void
    {
        $session = $this->read('config/session.php');
        $this->assertMatchesRegularExpression(
            "/env\('SESSION_SECURE_COOKIE', env\('APP_ENV', 'production'\) === 'production'\)/",
            $session,
            'A production environment must not fall back to an insecure cookie (M-1).'
        );
    }

    public function test_trusted_proxies_are_read_from_cached_configuration(): void
    {
        $appConfig = $this->read('config/app.php');
        $this->assertStringContainsString("'trusted_proxies' => env('TRUSTED_PROXIES')", $appConfig);

        $guard = $this->read('app/Providers/ProductionConfigurationGuard.php');
        $this->assertStringContainsString("config('app.trusted_proxies')", $guard);
        $this->assertStringContainsString('TrustProxies::at(', $guard);
        $this->assertStringContainsString("TrustProxies::at('*')", $guard);
        $this->assertStringContainsString('ProductionConfiguration::parseTrustedProxies', $guard);
        $this->assertStringContainsString("config('database.default')", $guard);
        $this->assertStringContainsString("config('app.debug')", $guard);
    }

    public function test_production_guard_is_registered_and_fails_closed(): void
    {
        $providers = $this->read('bootstrap/providers.php');
        $this->assertStringContainsString('ProductionConfigurationGuard::class', $providers);

        $guard = $this->read('app/Providers/ProductionConfigurationGuard.php');
        $this->assertStringContainsString("environment('production')", $guard);
        $this->assertStringContainsString('LogicException', $guard);
        $this->assertStringContainsString("config('security-audit.origin_uuid')", $guard);
        $this->assertStringContainsString("config('session.secure')", $guard);
        $this->assertStringContainsString("config('app.trusted_proxies')", $guard);
    }

    public function test_declared_php_floor_covers_every_locked_package(): void
    {
        $composer = json_decode($this->read('composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $lock = json_decode($this->read('composer.lock'), true, flags: JSON_THROW_ON_ERROR);

        $floor = '0.0.0';
        foreach (array_merge($lock['packages'], $lock['packages-dev']) as $package) {
            $constraint = $package['require']['php'] ?? null;
            if (! is_string($constraint)) {
                continue;
            }
            if (preg_match_all('/>=\s*(\d+\.\d+\.\d+)/', $constraint, $matches) > 0) {
                foreach ($matches[1] as $version) {
                    if (version_compare($version, $floor, '>')) {
                        $floor = $version;
                    }
                }
            }
        }

        $this->assertSame('8.4.1', $floor, 'The locked Symfony floor changed; re-check the declared requirement.');

        $declared = $composer['require']['php'] ?? '';
        $this->assertMatchesRegularExpression('/\^(8\.4\.1|8\.5)$|^>=?8\.(4\.1|5)$/', $declared);
        $declaredFloor = preg_match('/(\d+\.\d+\.\d+)/', $declared, $minimum) === 1 ? $minimum[1] : '0.0.0';
        $this->assertTrue(
            version_compare($declaredFloor, $floor, '>='),
            "Declared PHP floor {$declaredFloor} must cover the locked requirement {$floor}."
        );

        $this->assertSame('8.5.0', $composer['config']['platform']['php'] ?? null, 'The target runtime must be pinned.');
    }
}
