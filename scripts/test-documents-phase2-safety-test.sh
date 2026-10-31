#!/usr/bin/env bash
# Negative preflight tests: all unsafe configurations must fail before Artisan.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
runner="$ROOT/scripts/test-documents-phase2-disposable.sh"
for scenario in missing-auth missing-target protected-schema phase1-schema wrong-host wrong-port wrong-account database-mismatch db-url database-url db-socket wrong-server cached-config; do
    tmp="$(mktemp -d "${TMPDIR:-/tmp}/uim-phase2-negative.XXXXXX")"
    cleanup() { rm -rf "$tmp"; }
    trap cleanup EXIT
    envfile="$tmp/env"
    cat > "$envfile" <<'ENV'
UIM_ALLOW_PHASE2_QA=1
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3312
UIM_TEST_DISPOSABLE_DB=test_uim_workspace_phase2_20261031
DB_DATABASE=test_uim_workspace_phase2_20261031
DB_USERNAME=uim_phase2_qa
DB_PASSWORD=synthetic-not-a-real-secret
DB_URL=
DB_SOCKET=
DATABASE_URL=
UIM_PHASE2_SERVER_UUID=d3a361cc-d514-11f1-a6fb-ca58c11b70b6
ENV
    case "$scenario" in
      missing-auth) sed -i '/UIM_ALLOW_PHASE2_QA=/d' "$envfile" ;;
      missing-target) sed -i '/UIM_TEST_DISPOSABLE_DB=/d' "$envfile" ;;
      protected-schema) sed -i 's/test_uim_workspace_phase2_20261031/chs_uim_test/g' "$envfile" ;;
      phase1-schema) sed -i 's/test_uim_workspace_phase2_20261031/test_uim_workspace_phase1_20261030/g' "$envfile" ;;
      wrong-host) sed -i 's/DB_HOST=127.0.0.1/DB_HOST=localhost/' "$envfile" ;;
      wrong-port) sed -i 's/DB_PORT=3312/DB_PORT=3311/' "$envfile" ;;
      wrong-account) sed -i 's/DB_USERNAME=uim_phase2_qa/DB_USERNAME=uim_verify/' "$envfile" ;;
      database-mismatch) sed -i 's/DB_DATABASE=test_uim_workspace_phase2_20261031/DB_DATABASE=chs_uim/' "$envfile" ;;
      db-url) sed -i 's/^DB_URL=$/DB_URL=mysql:\/\/unsafe/' "$envfile" ;;
      database-url) sed -i 's/^DATABASE_URL=$/DATABASE_URL=mysql:\/\/unsafe/' "$envfile" ;;
      db-socket) sed -i 's/^DB_SOCKET=$/DB_SOCKET=\/tmp\/mysql.sock/' "$envfile" ;;
      wrong-server) sed -i 's/d3a361cc-d514-11f1-a6fb-ca58c11b70b6/00000000-0000-0000-0000-000000000000/' "$envfile" ;;
      cached-config) mkdir -p "$tmp/bootstrap/cache"; touch "$tmp/bootstrap/cache/config.php" ;;
    esac
    if (cd "$tmp" && set -a && source "$envfile" && set +a && "$runner" --preflight) >"$tmp/out" 2>&1; then
        printf 'FAIL: unsafe scenario was accepted: %s\n' "$scenario" >&2
        exit 1
    fi
    if grep -Eq 'artisan|phpunit|migration|seed' "$tmp/out"; then
        printf 'FAIL: destructive/testing command appeared in rejected scenario: %s\n' "$scenario" >&2
        cat "$tmp/out" >&2
        exit 1
    fi
    printf 'ok: rejected before Artisan: %s\n' "$scenario"
    rm -rf "$tmp"
    trap - EXIT
done
