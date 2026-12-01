#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"
fail() { printf 'Refusing UIM browser operation: %s\n' "$1" >&2; exit 2; }
[[ $# -gt 0 ]] || fail 'select one live tests/browser/*.mjs suite; use npm run test:browser for offline browser/source checks'

[[ "${UIM_QA_ROLE:-}" == browser || "${UIM_QA_ROLE:-}" == browser-write ]] || fail 'UIM_QA_ROLE must be browser or browser-write'
[[ "${UIM_QA_ALLOW_BROWSER_RESET:-}" == 1 ]] || fail 'UIM_QA_ALLOW_BROWSER_RESET=1 is required'
[[ "${UIM_UNIFIED_QA:-}" == 1 ]] || fail 'UIM_UNIFIED_QA=1 is required'
[[ "${BROWSER_DB_HOST:-}" == 127.0.0.1 ]] || fail 'BROWSER_DB_HOST must be 127.0.0.1'
[[ -n "${BROWSER_DB_PORT:-}" && -n "${BROWSER_DB_DATABASE:-}" ]] || fail 'browser database settings are required'
[[ "${DB_HOST:-}" == "${BROWSER_DB_HOST}" && "${DB_PORT:-}" == "${BROWSER_DB_PORT}" ]] || fail 'DB and browser endpoints must match'
[[ "${DB_DATABASE:-}" == "${BROWSER_DB_DATABASE}" ]] || fail 'DB_DATABASE must match browser schema'
[[ "${DB_USERNAME:-}" == "${BROWSER_DB_USERNAME:-}" ]] || fail 'DB username mismatch'
[[ "${DB_PASSWORD:-}" == "${BROWSER_DB_PASSWORD:-}" ]] || fail 'DB password mismatch'
export UIM_TEST_DISPOSABLE_DB="$BROWSER_DB_DATABASE"
# Instance-wide coordination (F2-03): hold this MySQL instance's lock shared for the whole
# run, so an exclusive security window refuses this run and this run refuses it. The
# existing checks above run again after the re-exec; the lock file is never removed.
if [[ -z "${UIM_QA_INSTANCE_LOCK_FD:-}" ]]; then
    exec /usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" acquire shared "$DB_PORT" -- /bin/bash "$ROOT/scripts/qa/test-browser.sh" "$@"
fi
/usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" verify shared "$DB_PORT" || fail 'instance-wide QA lock is not held in shared mode'
"$ROOT/scripts/qa/preflight.sh"

case "$1" in
    tests/browser/*.mjs) exec node "$@";;
    *) fail 'browser runner accepts only repository tests/browser/*.mjs paths';;
esac
