#!/usr/bin/env bash
# Fail-closed PHPUnit runner for the dedicated Phase 2 QA schema only.
set -euo pipefail

umask 077

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

fail() {
    printf 'Refusing Phase 2 Documents tests: %s\n' "$1" >&2
    exit 2
}

[[ "${UIM_ALLOW_PHASE2_QA:-}" == 1 ]] || fail 'UIM_ALLOW_PHASE2_QA=1 is required'
[[ "${APP_ENV:-}" == testing ]] || fail 'APP_ENV must be testing'
[[ "${DB_CONNECTION:-}" == mysql ]] || fail 'DB_CONNECTION must be mysql'
[[ "${DB_HOST:-}" == 127.0.0.1 ]] || fail 'DB_HOST must be 127.0.0.1'
[[ "${DB_PORT:-}" == 3312 ]] || fail 'DB_PORT must be 3312'
[[ "${UIM_TEST_DISPOSABLE_DB:-}" == test_uim_workspace_phase2_20261031 ]] || fail 'UIM_TEST_DISPOSABLE_DB must be the approved Phase 2 schema'
[[ "${DB_DATABASE:-}" == "$UIM_TEST_DISPOSABLE_DB" ]] || fail 'DB_DATABASE must exactly match the approved Phase 2 schema'
[[ "${DB_USERNAME:-}" == uim_phase2_qa ]] || fail 'DB_USERNAME must be the Phase 2-only account'
[[ -n "${DB_PASSWORD:-}" ]] || fail 'DB_PASSWORD is required'
[[ "${DB_URL+x}" == x && -z "${DB_URL}" && "${DB_SOCKET+x}" == x && -z "${DB_SOCKET}" ]] || fail 'DB_URL and DB_SOCKET must be explicitly empty'
[[ -z "${DATABASE_URL:-}" ]] || fail 'DATABASE_URL override is prohibited'
[[ -n "${UIM_PHASE2_SERVER_UUID:-}" ]] || fail 'UIM_PHASE2_SERVER_UUID is required'
if [[ -n "${APP_CONFIG_CACHE:-}" && "${APP_CONFIG_CACHE}" != "$ROOT/bootstrap/cache/config.php" ]]; then
    case "$APP_CONFIG_CACHE" in
        /tmp/uim-browser-*/config.php) [[ -d "$(dirname "$APP_CONFIG_CACHE")" ]] || fail 'browser config cache directory is missing';;
        *) fail 'APP_CONFIG_CACHE override is prohibited';;
    esac
fi
[[ "${UIM_QA_SEED_PASSWORD:-}" != *$'\n'* ]] || fail 'QA seed password must be one line'

# Export a per-run private application key without modifying repository files.
if [[ -z "${APP_KEY:-}" ]]; then
    APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')" || fail 'could not generate an ephemeral app key'
    export APP_KEY
fi
export APP_BASE_PATH="$ROOT"
if [[ -z "${APP_CONFIG_CACHE:-}" ]]; then
    export APP_CONFIG_CACHE="$ROOT/bootstrap/cache/config.php"
fi

MODE=tests
if [[ "${1:-}" == --preflight ]]; then
    MODE=preflight
    shift
    [[ $# -eq 0 ]] || fail 'preflight accepts no additional arguments'
fi

if [[ "$MODE" == tests && "${UIM_PHASE2_RUN_MIGRATIONS:-}" != 1 && "${UIM_PHASE2_RUN_SEEDER:-}" != 1 ]]; then
    fail 'the Phase 2 browser-fixture schema is not a PHPUnit target; use a separately authorized disposable PHPUnit schema'
fi

# phpunit.xml uses <env>, which does not override inherited process variables.
# Verify the process config before Laravel or Artisan can do database work.
php -r '
$expected = ["testing", "mysql", "127.0.0.1", "3312", "test_uim_workspace_phase2_20261031", "uim_phase2_qa"];
$actual = [getenv("APP_ENV"), getenv("DB_CONNECTION"), getenv("DB_HOST"), getenv("DB_PORT"), getenv("DB_DATABASE"), getenv("DB_USERNAME")];
if ($actual !== $expected || getenv("UIM_TEST_DISPOSABLE_DB") !== $expected[4] || getenv("UIM_ALLOW_PHASE2_QA") !== "1") { fwrite(STDERR, "Refusing mismatched process database environment.\n"); exit(2); }
try { $pdo = new PDO("mysql:host=127.0.0.1;port=3312;dbname=test_uim_workspace_phase2_20261031", "uim_phase2_qa", getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); }
catch (Throwable $e) { fwrite(STDERR, "Refusing unavailable Phase 2 database identity.\n"); exit(2); }
$identity = $pdo->query("SELECT DATABASE(), CURRENT_USER(), VERSION(), @@server_uuid")->fetch(PDO::FETCH_NUM);
if ($identity !== ["test_uim_workspace_phase2_20261031", "uim_phase2_qa@%", "8.0.45", getenv("UIM_PHASE2_SERVER_UUID")]) { fwrite(STDERR, "Refusing unexpected live MySQL identity.\n"); exit(2); }
$schemas = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME NOT IN (\"information_schema\",\"mysql\",\"performance_schema\",\"sys\")")->fetchAll(PDO::FETCH_COLUMN);
if ($schemas !== ["test_uim_workspace_phase2_20261031"]) { fwrite(STDERR, "Refusing non-exclusive Phase 2 MySQL instance.\n"); exit(2); }
exit(0);
' || fail 'live Phase 2 MySQL preflight did not pass'

# Refuse cached config rather than deleting or overriding it.
if [[ "$APP_CONFIG_CACHE" == "$ROOT/bootstrap/cache/config.php" ]]; then
    [[ ! -f bootstrap/cache/config.php ]] || fail 'cached Laravel configuration exists; refusing to use stale configuration'
else
    [[ ! -f "$APP_CONFIG_CACHE" ]] || fail 'cached browser Laravel configuration exists; refusing to use stale configuration'
fi

temp_config="$(mktemp -d "${TMPDIR:-/tmp}/uim-phase2-test-config.XXXXXX")"
cleanup() { rm -rf "$temp_config"; }
trap cleanup EXIT
cat > "$temp_config/preflight.php" <<'PHP'
<?php
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$config = $app['config'];
$c = $config->get('database.connections.mysql');
if (!$app->environment('testing') || $config->get('database.default') !== 'mysql'
    || $c['driver'] !== 'mysql' || $c['host'] !== '127.0.0.1'
    || (string) $c['port'] !== '3312' || $c['database'] !== 'test_uim_workspace_phase2_20261031'
    || $c['username'] !== 'uim_phase2_qa' || ($c['url'] ?? null) !== ''
    || $c['unix_socket'] !== '' || $c['password'] !== getenv('DB_PASSWORD')) {
    fwrite(STDERR, "Laravel resolved database configuration mismatch.\n"); exit(2);
}
try {
    $db = $app['db']->connection('mysql');
    $i = $db->selectOne('SELECT DATABASE() AS schema_name, CURRENT_USER() AS db_user, VERSION() AS version, @@server_uuid AS server_uuid');
    if ($db->getDatabaseName() !== 'test_uim_workspace_phase2_20261031'
        || $i->schema_name !== 'test_uim_workspace_phase2_20261031'
        || $i->db_user !== 'uim_phase2_qa@%' || $i->version !== '8.0.45'
    || $i->server_uuid !== getenv('UIM_PHASE2_SERVER_UUID')) {
        throw new RuntimeException('Live identity mismatch.');
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Laravel live database identity mismatch.\n"); exit(2);
}
PHP
export APP_ENV UIM_TEST_DISPOSABLE_DB DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD DB_URL DB_SOCKET
if ! php "$temp_config/preflight.php"; then
    fail 'Laravel resolved connection did not match approved Phase 2 identity'
fi

if [[ "$MODE" == preflight && "${UIM_PHASE2_RUN_MIGRATIONS:-}" != 1 && "${UIM_PHASE2_RUN_SEEDER:-}" != 1 ]]; then
    printf 'Phase 2 database preflight passed (secrets omitted).\n'
    exit 0
fi

if [[ "${UIM_PHASE2_RUN_MIGRATIONS:-}" == 1 ]]; then
    [[ "${UIM_ALLOW_PHASE2_MIGRATIONS:-}" == 1 ]] || fail 'migration authorization UIM_ALLOW_PHASE2_MIGRATIONS=1 is required'
    [[ "${UIM_ALLOW_PHASE2_BROWSER_RESET:-}" == 1 ]] || fail 'explicit Phase 2 reset authorization UIM_ALLOW_PHASE2_BROWSER_RESET=1 is required'
    if ! php "$temp_config/preflight.php"; then fail 'pre-migration Laravel identity verification failed'; fi
UIM_QA_SEED_PASSWORD="${UIM_QA_SEED_PASSWORD:-}" php artisan migrate:fresh --force --no-interaction
fi

if [[ "${UIM_PHASE2_RUN_SEEDER:-}" == 1 ]]; then
    [[ "${UIM_ALLOW_PHASE2_SEED:-}" == 1 ]] || fail 'seed authorization UIM_ALLOW_PHASE2_SEED=1 is required'
    [[ -n "${UIM_QA_SEED_PASSWORD:-}" ]] || fail 'UIM_QA_SEED_PASSWORD is required for dedicated synthetic fixtures'
    if ! php "$temp_config/preflight.php"; then fail 'pre-seed Laravel identity verification failed'; fi
    UIM_ALLOW_PHASE2_SEED=1 UIM_QA_SEED_PASSWORD="${UIM_QA_SEED_PASSWORD:-}" php artisan db:seed --class=Phase2WorkspaceQaSeeder --force --no-interaction
fi

if [[ $# -eq 0 && ( "${UIM_PHASE2_RUN_SEEDER:-}" == 1 || "${UIM_PHASE2_RUN_MIGRATIONS:-}" == 1 ) ]]; then
    exit 0
fi

if [[ $# -eq 0 ]]; then
    set -- tests/Feature/DocumentsWorkspaceShellTest.php tests/Feature/FrontendConventionsTest.php tests/Feature/PersonalFolderTest.php tests/Feature/FolderDmsTest.php tests/Feature/DocumentsTest.php tests/Feature/DocumentWorkflowTest.php tests/Feature/PhaseFourVersioningTest.php tests/Feature/PhaseFiveSearchTasksTest.php
fi
vendor/bin/phpunit "$@"
