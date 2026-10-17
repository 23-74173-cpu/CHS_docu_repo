<?php

declare(strict_types=1);

use App\Mail\ContactMessage;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/*
|------------------------------------------------------------------------------
| Async mail / queue probe
|------------------------------------------------------------------------------
|
| Enqueues the real queued mailable (`App\Mail\ContactMessage`) onto the
| configured queue connection, so an operator can prove the enqueue -> worker
| -> completion path on a staging (or isolated local) environment:
|
|   1. php scripts/smoke/async-mail.php enqueue
|   2. php artisan queue:work --once --stop-when-empty --tries=1
|   3. php scripts/smoke/async-mail.php assert
|
| `assert` fails if a job is still pending or landed in `failed_jobs`, so the
| worker must have run the job to completion. With `MAIL_MAILER=log` the mail is
| rendered into the log (mechanism proven); point `MAIL_MAILER` at a staging
| SMTP sandbox to also observe real delivery. It refuses APP_ENV=production.
|
| `scripts/smoke/async-mail.sh` wraps this against a throwaway schema so it can
| be run locally without touching chs_uim or chs_uim_test.
*/

$root = rtrim((string) (getenv('UIM_SMOKE_ROOT') ?: dirname(__DIR__, 2)), '/');
$action = $argv[1] ?? '';

if (! in_array($action, ['enqueue', 'state', 'assert'], true)) {
    fwrite(STDERR, "usage: php scripts/smoke/async-mail.php <enqueue|state|assert>\n");

    exit(2);
}

if (! is_file($root.'/vendor/autoload.php')) {
    fwrite(STDERR, "Composer dependencies are missing at {$root}/vendor. Run `composer install` first.\n");

    exit(2);
}

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($app->environment('production')) {
    fwrite(STDERR, "Refusing to run the async-mail smoke test with APP_ENV=production.\n");

    exit(2);
}

$connection = (string) config('queue.default');
$driver = (string) config("queue.connections.{$connection}.driver", 'unknown');
$table = config("queue.connections.{$connection}.table", 'jobs');
$failedTable = config("queue.connections.{$connection}.failed_table", 'failed_jobs');

/** Pending / failed counts for a database queue; null when it is not a database queue. */
$counts = static function () use ($driver, $table, $failedTable): ?array {
    if ($driver !== 'database') {
        return null;
    }

    return [
        'pending' => (int) DB::table($table)->count(),
        'failed' => (int) DB::table($failedTable)->count(),
    ];
};

try {
    switch ($action) {
        case 'enqueue':
            $recipient = (string) (getenv('UIM_SMOKE_MAIL_TO') ?: 'uim-async-mail-smoke@example.test');
            Mail::to($recipient)->queue(new ContactMessage(
                senderName: 'UIM Async Mail Smoke',
                senderEmail: 'uim-async-mail-smoke@example.test',
                subjectLine: 'UIM async mail smoke '.date('c'),
                messageBody: 'Queued by scripts/smoke/async-mail.php; no real recipient.',
                recipientName: 'UIM Smoke',
            ));
            $c = $counts();
            printf("enqueued recipient=%s connection=%s driver=%s\n", $recipient, $connection, $driver);
            echo $c === null ? "pending=n/a (non-database queue)\n" : "pending={$c['pending']}\n";

            break;

        case 'state':
        case 'assert':
            $c = $counts();
            if ($c === null) {
                echo "queue driver={$driver}; nothing to assert for a non-database queue.\n";

                break;
            }
            printf("connection=%s pending=%d failed=%d\n", $connection, $c['pending'], $c['failed']);
            if ($action === 'assert') {
                if ($c['pending'] !== 0) {
                    fwrite(STDERR, "Assertion failed: {$c['pending']} job(s) still pending; the worker did not drain the queue.\n");

                    exit(1);
                }
                if ($c['failed'] !== 0) {
                    fwrite(STDERR, "Assertion failed: {$c['failed']} failed job(s); inspect failed_jobs for the cause.\n");

                    exit(1);
                }
                echo "PASS: the queued mailable was processed with no pending or failed jobs.\n";
            }

            break;
    }
} catch (Throwable $e) {
    fwrite(STDERR, sprintf("Async-mail smoke action %s failed: %s\n", $action, $e->getMessage()));

    exit(1);
}
