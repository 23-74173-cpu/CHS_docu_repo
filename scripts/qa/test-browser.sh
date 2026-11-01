#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"
fail() { printf 'Refusing UIM browser operation: %s\n' "$1" >&2; exit 2; }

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
"$ROOT/scripts/qa/preflight.sh"

if [[ $# -eq 0 ]]; then
    exec npm run test:browser
fi

case "$1" in
    tests/browser/*.mjs) exec node "$@";;
    *) fail 'browser runner accepts only repository tests/browser/*.mjs paths';;
esac
