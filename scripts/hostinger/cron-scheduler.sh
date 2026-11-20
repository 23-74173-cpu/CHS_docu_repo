#!/bin/sh
# Hostinger cron scheduler — bounded, nonblocking, PCNTL-free.
# Usage: cron-scheduler.sh
# Env: PHP_EXECUTABLE (default: php)

set -eu

PHP_EXECUTABLE="${PHP_EXECUTABLE:-php}"

LOCK_DIR="${TMPDIR:-/tmp}/chs_uim_locks"
mkdir -p "$LOCK_DIR"
LOCK_FILE="$LOCK_DIR/scheduler.lock"

# Nonblocking flock: if another scheduler is running, exit silently
exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    exit 0
fi

cd "${LARAVEL_ROOT:-/var/www/html}" || exit 1

# Use system timeout for bounded execution (PCNTL-free)
# Scheduler runs once per cron tick; bound to ~60s to prevent overlap
exec timeout --foreground --kill-after=5 60 \
    "$PHP_EXECUTABLE" artisan schedule:run