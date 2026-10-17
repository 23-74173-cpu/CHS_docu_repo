<?php

namespace App\Support;

/**
 * Gate for the browser-check-only routes in `routes/web.php` (currently the
 * deterministic `/_test/boom` 500 hook).
 *
 * The hook must never be reachable in production. Environment alone is not
 * enough: a mis-set `APP_ENV` would re-open it. So registration also requires
 * an explicit opt-in (`app.browser_check_routes`, from
 * `UIM_BROWSER_CHECK_ROUTES`) that only the test/browser harnesses set. A
 * production deploy carries neither half of the gate.
 */
class BrowserCheckRoutes
{
    public static function enabled(): bool
    {
        return app()->environment('testing') && (bool) config('app.browser_check_routes');
    }
}
