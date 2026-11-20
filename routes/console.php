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
// ever started. Both rely on the scheduler cache store (separate from default).
Schedule::command('shares:expire')->daily()->withoutOverlapping()->onOneServer();
Schedule::command('guest-deliveries:expire')->hourly()->withoutOverlapping()->onOneServer();

// Scheduler mutex uses dedicated cache store for isolation from app cache.
Schedule::useCache('scheduler');

// Storage housekeeping safeguards (storage, database, queue, log housekeeping).
Schedule::command('system:storage-housekeeping')->daily()->withoutOverlapping()->onOneServer();

// Document orphan pruning (idempotent, chunked, age-guarded).
Schedule::command('documents:prune-orphans')->daily()->withoutOverlapping()->onOneServer();
