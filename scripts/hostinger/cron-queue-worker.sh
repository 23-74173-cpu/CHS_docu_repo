#!/bin/sh
# Hostinger cron queue worker — bounded, nonblocking, PCNTL-free.
# Usage: cron-queue-worker.sh [--once] [--timeout SECONDS]
# Env: PHP_EXECUTABLE (default: php), QUEUE_CONNECTION (default: database), QUEUE_NAME (default: notifications,default)

set -eu

PHP_EXECUTABLE="${PHP_EXECUTABLE:-php}"
QUEUE_CONNECTION="${QUEUE_CONNECTION:-database}"
QUEUE_NAME="${QUEUE_NAME:-notifications,default}"
WORKER_TIMEOUT="${WORKER_TIMEOUT:-120}"
# Retry-after must exceed worker timeout + buffer (defined in config/queue.php DB_QUEUE_RETRY_AFTER=180)

ONCE_FLAG=""
if [ "${1:-}" = "--once" ]; then
    ONCE_FLAG="--once"
    shift
fi
if [ "${1:-}" = "--timeout" ] && [ -n "${2:-}" ]; then
    WORKER_TIMEOUT="$2"
    shift 2
fi

LOCK_DIR="${TMPDIR:-/tmp}/chs_uim_locks"
mkdir -p "$LOCK_DIR"
LOCK_FILE="$LOCK_DIR/queue-worker.lock"

# Nonblocking flock: if another worker is running, exit silently
exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    exit 0
fi

# Use system timeout for bounded execution (PCNTL-free)
# timeout: --foreground (preserves signal), --kill-after=5 (grace period)
cd "${LARAVEL_ROOT:-/var/www/html}" || exit 1

exec timeout --foreground --kill-after=5 "$WORKER_TIMEOUT" \
    "$PHP_EXECUTABLE" artisan queue:work "$QUEUE_CONNECTION" \
    --queue="$QUEUE_NAME" \
    --sleep=1 --tries=3 --backoff=5,30,120 \
    --timeout="$WORKER_TIMEOUT" --memory=128 $ONCE_FLAG