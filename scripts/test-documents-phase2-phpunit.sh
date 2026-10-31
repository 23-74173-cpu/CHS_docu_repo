#!/usr/bin/env bash
# Fail-closed PHPUnit runner for the separate Phase 2 disposable schema.
set -euo pipefail

umask 077

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

fail() {
    printf 'Refusing Phase 2 PHPUnit tests: %s\n' "$1" >&2
    exit 2
}

[[ "${UIM_ALLOW_PHASE2_PHPUNIT:-}" == 1 ]] || fail 'UIM_ALLOW_PHASE2_PHPUNIT=1 is required'
[[ "${APP_ENV:-}" == testing ]] || fail 'APP_ENV must be testing'
[[ "${DB_CONNECTION:-}" == mysql ]] || fail 'DB_CONNECTION must be mysql'
[[ "${DB_HOST:-}" == 127.0.0.1 ]] || fail 'DB_HOST must be 127.0.0.1'
[[ "${DB_PORT:-}" == 3312 ]] || fail 'DB_PORT must be 3312'
[[ "${UIM_TEST_DISPOSABLE_DB:-}" == test_uim_workspace_phase2_phpunit_20261031 ]] || fail 'UIM_TEST_DISPOSABLE_DB must be the separate Phase 2 PHPUnit schema'
[[ "${DB_DATABASE:-}" == "$UIM_TEST_DISPOSABLE_DB" ]] || fail 'DB_DATABASE must match the separate Phase 2 PHPUnit schema'
[[ "$DB_DATABASE" != test_uim_workspace_phase2_20261031 ]] || fail 'Playwright fixture schema is prohibited'
[[ "$DB_DATABASE" != chs_uim && "$DB_DATABASE" != chs_uim_test && "$DB_DATABASE" != test_uim_workspace_phase1_20261030 ]] || fail 'protected or retained schema is prohibited'
[[ "${DB_USERNAME:-}" == uim_phase2_phpunit ]] || fail 'DB_USERNAME must be the separate Phase 2 PHPUnit account'
[[ -n "${DB_PASSWORD:-}" ]] || fail 'DB_PASSWORD is required'
[[ "${DB_URL+x}" == x && -z "${DB_URL}" && "${DB_SOCKET+x}" == x && -z "${DB_SOCKET}" ]] || fail 'DB_URL and DB_SOCKET must be explicitly empty'
[[ -z "${DATABASE_URL:-}" ]] || fail 'DATABASE_URL override is prohibited'
[[ -n "${UIM_PHASE2_PHPUNIT_SERVER_UUID:-}" ]] || fail 'UIM_PHASE2_PHPUNIT_SERVER_UUID is required'
[[ "${UIM_PHASE2_PHPUNIT_RUN_MIGRATIONS:-}" == 1 ]] || fail 'migration authorization is required'

MODE=tests
if [[ "${1:-}" == --preflight ]]; then
    MODE=preflight
    shift
    [[ $# -eq 0 ]] || fail 'preflight accepts no additional arguments'
fi

php -r '
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3312;dbname=test_uim_workspace_phase2_phpunit_20261031", "uim_phase2_phpunit", getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $identity = $pdo->query("SELECT DATABASE(), CURRENT_USER(), VERSION(), @@server_uuid")->fetch(PDO::FETCH_NUM);
    $expectedIdentity = ["test_uim_workspace_phase2_phpunit_20261031", "uim_phase2_phpunit@%", "8.0.45", getenv("UIM_PHASE2_PHPUNIT_SERVER_UUID")];
    foreach ($expectedIdentity as $index => $expected) {
        if (($identity[$index] ?? null) !== $expected) {
            throw new RuntimeException("identity mismatch at field {$index}");
        }
    }
    $schemas = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME NOT IN (\"information_schema\",\"mysql\",\"performance_schema\",\"sys\")")->fetchAll(PDO::FETCH_COLUMN);
    if ($schemas !== ["test_uim_workspace_phase2_phpunit_20261031"]) { throw new RuntimeException("unexpected disposable PHPUnit schemas"); }
} catch (Throwable $e) {
    fwrite(STDERR, "Refusing unexpected disposable PHPUnit identity: {$e->getMessage()}\n");
    exit(2);
}
'

export APP_BASE_PATH="$ROOT"
export APP_CONFIG_CACHE="${APP_CONFIG_CACHE:-$ROOT/bootstrap/cache/config.php}"
[[ ! -f "$APP_CONFIG_CACHE" ]] || fail 'cached Laravel configuration exists; refusing stale configuration'

php artisan migrate:fresh --force --no-interaction

if [[ "$MODE" == preflight ]]; then
    printf 'Phase 2 PHPUnit database preflight passed (secrets omitted).\n'
    exit 0
fi

if [[ $# -eq 0 ]]; then
    set -- tests/Feature/DocumentsWorkspaceShellTest.php tests/Feature/FrontendConventionsTest.php tests/Feature/PersonalFolderTest.php tests/Feature/FolderDmsTest.php tests/Feature/DocumentsTest.php tests/Feature/DocumentWorkflowTest.php tests/Feature/PhaseFourVersioningTest.php tests/Feature/PhaseFiveSearchTasksTest.php
fi

vendor/bin/phpunit "$@"
