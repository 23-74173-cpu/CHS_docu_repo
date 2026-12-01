<?php

namespace App\Providers;

use App\Support\ProductionConfiguration;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;
use LogicException;

/**
 * Fails closed before a production environment serves a request with an unsafe
 * configuration contract (audit P0-1: C-2, C-3, M-1, H-2).
 *
 * Non-production environments are untouched: local/testing keep their existing
 * conveniences and the QA harness env values.
 */
final class ProductionConfigurationGuard extends ServiceProvider
{
    public function boot(): void
    {
        $proxies = ProductionConfiguration::parseTrustedProxies(config('app.trusted_proxies'));

        // Apply an explicit list in every environment. The middleware is
        // resolved after providers boot, so this survives a cached config and
        // a .env-file value that is not present at middleware-config time.
        if ($proxies !== null) {
            TrustProxies::at($proxies);
        } elseif (! $this->app->environment('production')) {
            // Preserve the pre-existing non-production default (trust the
            // direct connection); production is refused below when unset.
            TrustProxies::at('*');
        }

        if (! $this->app->environment('production')) {
            return;
        }

        $violations = ProductionConfiguration::violations([
            'db_connection' => config('database.default'),
            'origin_uuid' => config('security-audit.origin_uuid'),
            'secure_cookie' => config('session.secure'),
            'trusted_proxies' => config('app.trusted_proxies'),
            'debug' => config('app.debug'),
        ]);

        if ($violations !== []) {
            throw new LogicException(
                'Unsafe production configuration. '.implode(' ', $violations)
                .' Correct the environment; if bootstrap/cache/config.php itself holds unsafe values, remove that file (artisan cannot boot to clear it).'
            );
        }
    }
}
