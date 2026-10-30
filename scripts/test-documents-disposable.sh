#!/usr/bin/env bash
# Fail-closed runner for Documents Workspace regression tests only.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

fail() {
    printf 'Refusing Documents regression run: %s\n' "$1" >&2
    exit 2
}

required=(UIM_TEST_DISPOSABLE_DB DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD)
for key in "${required[@]}"; do
    [[ -n "${!key:-}" ]] || fail "required environment variable $key is missing"
done

[[ "$UIM_TEST_DISPOSABLE_DB" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'disposable schema name is not allowlisted'
case "$UIM_TEST_DISPOSABLE_DB" in chs_uim|chs_uim_test) fail 'protected schema rejected';; esac
[[ "$DB_DATABASE" == "$UIM_TEST_DISPOSABLE_DB" ]] || fail 'DB_DATABASE must exactly match UIM_TEST_DISPOSABLE_DB'
[[ "$DB_CONNECTION" == mysql ]] || fail 'DB_CONNECTION must be mysql'
[[ "$DB_HOST" == 127.0.0.1 ]] || fail 'DB_HOST must be loopback 127.0.0.1'
[[ "$DB_PORT" =~ ^[0-9]{1,5}$ ]] && (( DB_PORT >= 1 && DB_PORT <= 65535 )) || fail 'DB_PORT is invalid'
[[ "$DB_USERNAME" == uim_verify ]] || fail 'DB_USERNAME is not the approved verification account'
[[ -z "${DB_URL:-}" ]] || fail 'DB_URL overrides explicit connection settings'
[[ -z "${DB_SOCKET:-}" ]] || fail 'DB_SOCKET conflicts with the required TCP target'

[[ ! -f bootstrap/cache/config.php ]] || fail 'cached Laravel configuration exists; uncached resolution is required'

# Verify server identity and credentials with a read-only SELECT before Laravel/PHPUnit.
DB_PASSWORD="$DB_PASSWORD" php -r '
try {
    $pdo = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE").";charset=utf8mb4", getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $identity = $pdo->query("SELECT DATABASE(), CURRENT_USER(), @@version")->fetch(PDO::FETCH_NUM);
    if (!$identity || $identity[0] !== getenv("UIM_TEST_DISPOSABLE_DB") || $identity[1] !== "uim_verify@%" || !str_starts_with($identity[2], "8.0.")) {
        fwrite(STDERR, "Refusing Documents regression run: MySQL identity did not match the approved disposable target.\n"); exit(2);
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Refusing Documents regression run: disposable MySQL preflight failed (credentials or connection unavailable).\n"); exit(2);
}' || fail 'disposable MySQL identity/credentials did not verify'

if [[ $# -eq 0 ]]; then
    set -- tests/Feature/DocumentsWorkspaceShellTest.php tests/Feature/FrontendConventionsTest.php tests/Feature/PersonalFolderTest.php tests/Feature/FolderDmsTest.php tests/Feature/DocumentsTest.php tests/Feature/DocumentWorkflowTest.php tests/Feature/RequestsTest.php tests/Feature/DocumentFulfillmentTest.php tests/Feature/PhaseFourVersioningTest.php tests/Feature/PhaseFiveSearchTasksTest.php tests/Feature/PhaseSixExportTest.php
fi

temp_config="$(mktemp -d "${TMPDIR:-/tmp}/uim-documents-test-config.XXXXXX")"
cleanup() {
    rm -rf "$temp_config"
}
trap cleanup EXIT
export APP_ENV=testing UIM_TEST_DISPOSABLE_DB DB_CONNECTION=mysql DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD
export DB_URL= DB_SOCKET=

cat >"$temp_config/preflight.php" <<'PHP'
<?php
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$config = $app['config'];
$connection = $config->get('database.connections.mysql');
if ($app->environment() !== 'testing'
    || $config->get('database.default') !== 'mysql'
    || $connection['driver'] !== 'mysql'
    || $connection['host'] !== '127.0.0.1'
    || (string) $connection['port'] !== getenv('DB_PORT')
    || $connection['database'] !== getenv('UIM_TEST_DISPOSABLE_DB')
    || $connection['username'] !== getenv('DB_USERNAME')
    || !empty($connection['url'])
    || !empty($connection['unix_socket'])
    || $connection['password'] !== getenv('DB_PASSWORD')) {
    fwrite(STDERR, "Refusing Documents regression run: Laravel's resolved MySQL connection does not match the approved explicit target.\n");
    exit(2);
}
try {
    $connection = $app['db']->connection('mysql');
    if ($connection->getDatabaseName() !== getenv('UIM_TEST_DISPOSABLE_DB')) {
        throw new RuntimeException('Resolved PDO schema mismatch.');
    }
    $identity = $connection->selectOne('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, VERSION() AS version');
    if ($identity->schema_name !== getenv('UIM_TEST_DISPOSABLE_DB')
        || $identity->account !== 'uim_verify@%'
        || !str_starts_with($identity->version, '8.0.')) {
        throw new RuntimeException('MySQL identity mismatch.');
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Refusing Documents regression run: Laravel could not verify the approved MySQL identity.\n");
    exit(2);
}
if (getenv('UIM_TEST_DISPOSABLE_DB') !== 'test_uim_workspace_phase1_20261030'
    || getenv('DB_PORT') !== '3311') {
    fwrite(STDERR, "Refusing Documents regression run: MySQL endpoint is not the approved isolated instance.\n");
    exit(2);
}
PHP

php "$temp_config/preflight.php" || exit $?
set +e
./vendor/bin/phpunit "$@"
status=$?
exit "$status"
