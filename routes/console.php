<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expiry jobs mutate rows and emit activities/notifications, so they must run
// exactly once per window. `withoutOverlapping()` prevents same-host pile-ups;
// `onOneServer()` prevents duplicate work if more than one scheduler replica is
// ever started. Both rely on the shared cache/lock store (CACHE_STORE=database).
Schedule::command('shares:expire')->daily()->withoutOverlapping()->onOneServer();
Schedule::command('guest-deliveries:expire')->hourly()->withoutOverlapping()->onOneServer();
