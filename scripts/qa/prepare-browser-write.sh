#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"
fail() { printf 'Refusing UIM browser-write preparation: %s\n' "$1" >&2; exit 2; }

[[ "${UIM_QA_ROLE:-}" == browser-write ]] || fail 'UIM_QA_ROLE=browser-write is required'
[[ "${UIM_QA_ALLOW_BROWSER_FIXTURES:-}" == 1 ]] || fail 'explicit fixture authorization is required'
[[ "${UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION:-}" == 1 ]] || fail 'explicit browser-write migration authorization is required'
[[ "${UIM_UNIFIED_QA:-}" == 1 ]] || fail 'UIM_UNIFIED_QA=1 is required'
[[ "${BROWSER_DB_DATABASE:-}" == "${UIM_QA_BROWSER_WRITE_DB:-}" ]] || fail 'browser-write schema mismatch'
[[ "${BROWSER_DB_USERNAME:-}" == "${UIM_QA_BROWSER_WRITE_USERNAME:-}" ]] || fail 'browser-write account mismatch'
[[ "${DB_DATABASE:-}" == "${BROWSER_DB_DATABASE}" ]] || fail 'DB_DATABASE must match browser-write schema'
[[ "${DB_USERNAME:-}" == "${BROWSER_DB_USERNAME}" ]] || fail 'DB username mismatch'
[[ "${DB_PASSWORD:-}" == "${BROWSER_DB_PASSWORD}" ]] || fail 'DB password mismatch'
[[ "${BROWSER_DB_HOST:-}" == 127.0.0.1 ]] || fail 'browser-write host must be loopback'
[[ "${DB_HOST:-}" == 127.0.0.1 && "${DB_PORT:-}" == "${UIM_QA_EXPECTED_PORT:-}" ]] || fail 'database endpoint mismatch'

"$ROOT/scripts/qa/preflight.sh"

export APP_CONFIG_CACHE="${APP_CONFIG_CACHE:-$ROOT/storage/qa/nonexistent-browser-write.php}"
[[ ! -e "$APP_CONFIG_CACHE" ]] || fail 'cached Laravel configuration exists'

if [[ "${UIM_QA_ALLOW_BROWSER_WRITE_RESET:-}" == 1 ]]; then
    php artisan migrate:fresh --force --no-interaction
else
    php artisan migrate --force --no-interaction
fi
printf 'Prepared disposable browser-write schema: %s\n' "$DB_DATABASE"
