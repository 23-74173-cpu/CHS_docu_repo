<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs a best-effort side effect (notification, audit inbox row) only after the
 * owning transaction commits. A failure here must not turn a saved business
 * operation into a failed response; the committed change stands.
 */
final class CommittedEffect
{
    public static function defer(Connection $connection, Closure $effect): void
    {
        $connection->afterCommit(static function () use ($effect): void {
            try {
                $effect();
            } catch (Throwable) {
                try {
                    Log::warning('Committed notification effect failed; do not replay the business operation.');
                } catch (Throwable) {
                    // Reporting must never undo a successful commit.
                }
            }
        });
    }
}
