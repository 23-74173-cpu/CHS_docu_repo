#!/usr/bin/env bash
set -euo pipefail

fail() { printf 'Refusing UIM QA operation: %s\n' "$1" >&2; exit 2; }

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
[[ "${APP_ENV:-testing}" == testing ]] || fail 'APP_ENV must be testing'
[[ "${DB_CONNECTION:-}" == mysql ]] || fail 'DB_CONNECTION must be mysql'
[[ "${DB_HOST:-}" == 127.0.0.1 ]] || fail 'DB_HOST must be 127.0.0.1'
[[ "${UIM_QA_ROLE:-}" == phpunit || "${UIM_QA_ROLE:-}" == browser || "${UIM_QA_ROLE:-}" == browser-write ]] || fail 'UIM_QA_ROLE must be phpunit, browser, or browser-write'
[[ "${DB_PORT:-}" =~ ^[0-9]+$ ]] || fail 'DB_PORT must be numeric'
[[ "${UIM_QA_EXPECTED_PORT:-}" =~ ^[0-9]+$ && "${DB_PORT}" == "${UIM_QA_EXPECTED_PORT}" ]] || fail 'DB_PORT does not match the expected QA port'
[[ "${DB_DATABASE:-}" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'DB_DATABASE must be an allowlisted test_uim_* schema'
[[ "${UIM_TEST_DISPOSABLE_DB:-}" == "${DB_DATABASE}" ]] || fail 'UIM_TEST_DISPOSABLE_DB must match DB_DATABASE'
[[ "${DB_DATABASE}" != chs_uim && "${DB_DATABASE}" != chs_uim_test ]] || fail 'protected schema rejected'
[[ "${DB_DATABASE}" != "${UIM_QA_BROWSER_DB:-}" || "${UIM_QA_ROLE}" == browser ]] || fail 'persistent browser schema is not a disposable target'
[[ "${DB_DATABASE}" != "${UIM_QA_BROWSER_WRITE_DB:-}" || "${UIM_QA_ROLE}" == browser-write ]] || fail 'browser-write schema requires the browser-write role'
[[ "${UIM_QA_PORT:-}" == "${UIM_QA_EXPECTED_PORT}" ]] || fail 'configured QA port does not match the expected port'
case "${UIM_QA_ROLE}" in
    phpunit)
        [[ "${DB_DATABASE}" == "${UIM_QA_PHPUNIT_DB:-}" ]] || fail 'PHPUnit schema mismatch'
        [[ "${DB_USERNAME:-}" == "${UIM_QA_PHPUNIT_USERNAME:-}" ]] || fail 'PHPUnit account mismatch'
        ;;
    browser)
        [[ "${DB_DATABASE}" == "${UIM_QA_BROWSER_DB:-}" ]] || fail 'persistent browser schema mismatch'
        [[ "${DB_USERNAME:-}" == "${UIM_QA_BROWSER_USERNAME:-}" ]] || fail 'browser account mismatch'
        ;;
    browser-write)
        [[ "${UIM_QA_ALLOW_BROWSER_FIXTURES:-}" == 1 ]] || fail 'browser-write requires explicit fixture authorization'
        [[ "${DB_DATABASE}" == "${UIM_QA_BROWSER_WRITE_DB:-}" ]] || fail 'browser-write schema mismatch'
        [[ "${DB_USERNAME:-}" == "${UIM_QA_BROWSER_WRITE_USERNAME:-}" ]] || fail 'browser-write account mismatch'
        ;;
esac
[[ -n "${DB_USERNAME:-}" && -n "${DB_PASSWORD:-}" ]] || fail 'database credentials are required'
[[ -z "${DATABASE_URL:-}" && -z "${DB_URL:-}" && -z "${DB_SOCKET:-}" ]] || fail 'URL/socket overrides are prohibited'
[[ -n "${UIM_QA_SERVER_UUID:-}" ]] || fail 'UIM_QA_SERVER_UUID is required'
[[ -n "${UIM_QA_EXPECTED_CURRENT_USER:-}" ]] || fail 'UIM_QA_EXPECTED_CURRENT_USER is required'
[[ "${UIM_QA_MYSQL_VERSION:-}" =~ ^8\.0\.[0-9]+$ ]] || fail 'UIM_QA_MYSQL_VERSION must be an exact MySQL 8.0 version'
[[ ! -e "${APP_CONFIG_CACHE:-}" ]] || fail 'cached Laravel configuration exists'

# The Batch A path retains every shell guard above, then uses the same isolated
# PHP bootstrap/identity/grant verifier as its parent. Default runners are unchanged.
if [[ "${UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET:-}" == 1 ]]; then
    /bin/bash -p "$ROOT/scripts/qa/security-audit-php.sh" preflight
    exit $?
fi

export ROOT
DB_PASSWORD="$DB_PASSWORD" UIM_QA_SERVER_UUID="$UIM_QA_SERVER_UUID" \
php -r '
try {
    $pdo = new PDO(
        "mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
        getenv("DB_USERNAME"),
        getenv("DB_PASSWORD"),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $id = $pdo->query("SELECT DATABASE(), CURRENT_USER(), VERSION(), @@server_uuid")->fetch(PDO::FETCH_NUM);
    if ($id !== [getenv("DB_DATABASE"), getenv("UIM_QA_EXPECTED_CURRENT_USER"), getenv("UIM_QA_MYSQL_VERSION"), getenv("UIM_QA_SERVER_UUID")]) {
        throw new RuntimeException("identity mismatch");
    }
    $schemas = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME NOT IN (\"information_schema\",\"mysql\",\"performance_schema\",\"sys\")")->fetchAll(PDO::FETCH_COLUMN);
    if ($schemas !== [getenv("DB_DATABASE")]) {
        throw new RuntimeException("unexpected non-system schemas");
    }
    $root = getenv("ROOT");
    if (! is_string($root) || $root === "" || ! is_dir($root)) {
        throw new RuntimeException("QA repository root is unavailable");
    }
    $helper = $root."/scripts/qa/preflight-grants.php";
    if (! is_file($helper)) {
        throw new RuntimeException("QA grant helper is unavailable");
    }
    require $helper;
    $grantRows = array_map("strval", $pdo->query("SHOW GRANTS FOR CURRENT_USER()")->fetchAll(PDO::FETCH_COLUMN));
    if (! uimQaPreflightGrantsMatch($grantRows, getenv("DB_DATABASE"), getenv("UIM_QA_EXPECTED_CURRENT_USER"))) {
        throw new RuntimeException("grant scope mismatch");
    }
    echo "UIM QA preflight passed (secrets omitted).\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Refusing unexpected UIM QA identity: ".$e->getMessage()."\n");
    exit(2);
}
'
