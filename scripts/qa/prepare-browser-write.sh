#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"
fail() { printf 'Refusing UIM browser-write preparation: %s\n' "$1" >&2; exit 2; }

[[ $# -eq 0 || ( $# -eq 1 && "${1:-}" == --a1-noop-migration ) ]] || fail 'unknown preparation selection'
if [[ "${UIM_QA_ALLOW_A1_NOOP_MIGRATION:-0}" != 0 ]]; then
    [[ "${1:-}" == --a1-noop-migration ]] || fail 'A1 approval flag requires the bounded selection'
fi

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

# Bounded A1 reconciliation is a separate operation, not a lock conversion or a
# modifier to the legacy shared/reset/seed path. Its child inherits this same lock.
if [[ "${1:-}" == --a1-noop-migration ]]; then
    [[ "${UIM_QA_ALLOW_A1_NOOP_MIGRATION:-}" == 1 ]] || fail 'explicit A1 no-op migration approval flag is required'
    [[ "${UIM_QA_ALLOW_BROWSER_WRITE_RESET:-0}" == 0 && "${UIM_QA_ALLOW_BROWSER_WRITE_SEED:-0}" == 0 ]] || fail 'A1 no-op mode forbids reset and seeding'
    [[ "${UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET:-0}" == 0 ]] || fail 'A1 requires the standard preflight branch'
    [[ "${APP_ENV:-}" == testing && "${DB_CONNECTION:-}" == mysql ]] || fail 'A1 requires testing and the MySQL driver'
    [[ "$DB_PORT" == 3316 && "${BROWSER_DB_PORT:-}" == 3316 && "${UIM_QA_PORT:-}" == 3316 ]] || fail 'A1 requires exact port 3316'
    [[ "$DB_DATABASE" == test_uim_qa3316_browser_write && "${UIM_TEST_DISPOSABLE_DB:-}" == "$DB_DATABASE" ]] || fail 'A1 requires the exact disposable browser-write schema'
    [[ "$DB_USERNAME" == uim_qa_browser_write && -n "${DB_PASSWORD:-}" ]] || fail 'A1 requires the exact browser-write account'
    [[ "${UIM_QA_MYSQL_VERSION:-}" == 8.0.45 && "${UIM_QA_SERVER_UUID:-}" == ce0ac410-ddaf-11f1-b0a3-d6b545af897c ]] || fail 'A1 server identity settings mismatch'
    [[ "${UIM_QA_EXPECTED_CURRENT_USER:-}" == 'uim_qa_browser_write@%' ]] || fail 'A1 current-account expectation mismatch'
    [[ "${DB_URL+x}" == x && -z "$DB_URL" && "${DB_SOCKET+x}" == x && -z "$DB_SOCKET" && -z "${DATABASE_URL:-}" ]] || fail 'A1 URL/socket overrides must be empty'
    [[ ! -e "$ROOT/bootstrap/cache/config.php" && ! -e "${APP_CONFIG_CACHE:-$ROOT/bootstrap/cache/config.php}" ]] || fail 'cached Laravel configuration exists'
    if [[ -z "${UIM_QA_INSTANCE_LOCK_FD:-}" ]]; then
        exec /usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" acquire exclusive "$DB_PORT" -- /bin/bash "$ROOT/scripts/qa/prepare-browser-write.sh" "$@"
    fi
    /usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" verify exclusive "$DB_PORT" || fail 'A1 requires an already-exclusive instance lock'
    "$ROOT/scripts/qa/preflight.sh"
    exec php "$ROOT/scripts/qa/a1-noop-migration.php"
fi

# Optional synthetic UAT seeding (UatTestSeeder), off unless explicitly authorized. The seeder
# upserts its own rows but cannot remove state a browser run created, so seeding always starts
# from a fresh disposable schema: it requires the reset flag in the same invocation.
seed=0
if [[ "${UIM_QA_ALLOW_BROWSER_WRITE_SEED:-}" == 1 ]]; then
    seed=1
    [[ "${UIM_QA_ALLOW_BROWSER_WRITE_RESET:-}" == 1 ]] || fail 'seeding requires UIM_QA_ALLOW_BROWSER_WRITE_RESET=1 (fresh schema)'
    [[ "$DB_DATABASE" =~ ^test_uim_[a-z0-9_]{1,48}$ && "$DB_DATABASE" != chs_uim && "$DB_DATABASE" != chs_uim_test ]] || fail 'seeding target is not an allowlisted disposable schema'
    [[ "$DB_DATABASE" != "${UIM_QA_BROWSER_DB:-}" && "$DB_DATABASE" != "${UIM_QA_PHPUNIT_DB:-}" ]] || fail 'seeding target must not be the persistent-browser or PHPUnit schema'
    [[ "${UIM_TEST_DISPOSABLE_DB:-}" == "$DB_DATABASE" ]] || fail 'explicit browser-write seeding target is required'
    uat_password="${UAT_PASSWORD:-}"
    [[ ${#uat_password} -ge 16 && "${UIM_QA_SEED_PASSWORD:-}" == "$uat_password" ]] || fail 'private UAT_PASSWORD (>= 16 characters) and matching UIM_QA_SEED_PASSWORD are required'
    unset uat_password
    [[ -n "${UIM_QA_SECRET_DIR:-}" && "$UIM_QA_SECRET_DIR" == /* && ! -L "$UIM_QA_SECRET_DIR" && -d "$UIM_QA_SECRET_DIR" ]] || fail 'owner-controlled private QA directory is required'
    [[ "$(stat -c %a "$UIM_QA_SECRET_DIR")" == 700 && "$(stat -c %u "$UIM_QA_SECRET_DIR")" == "$(id -u)" ]] || fail 'private QA directory owner/mode mismatch'
    seed_storage="$UIM_QA_SECRET_DIR/browser-write-storage"
    if [[ -e "$seed_storage" || -L "$seed_storage" ]]; then
        [[ -d "$seed_storage" && ! -L "$seed_storage" && "$(stat -c %a "$seed_storage")" == 700 && "$(stat -c %u "$seed_storage")" == "$(id -u)" ]] || fail 'browser-write seed storage is unsafe'
    fi
fi

# Instance-wide coordination (F2-03): hold this MySQL instance's lock shared for the whole
# run, so an exclusive security window refuses this run and this run refuses it. The
# existing checks above run again after the re-exec; the lock file is never removed.
if [[ -z "${UIM_QA_INSTANCE_LOCK_FD:-}" ]]; then
    exec /usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" acquire shared "$DB_PORT" -- /bin/bash "$ROOT/scripts/qa/prepare-browser-write.sh" "$@"
fi
/usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" verify shared "$DB_PORT" || fail 'instance-wide QA lock is not held in shared mode'

"$ROOT/scripts/qa/preflight.sh"

export APP_CONFIG_CACHE="${APP_CONFIG_CACHE:-$ROOT/storage/qa/nonexistent-browser-write.php}"
[[ ! -e "$APP_CONFIG_CACHE" ]] || fail 'cached Laravel configuration exists'

if [[ "${UIM_QA_ALLOW_BROWSER_WRITE_RESET:-}" == 1 ]]; then
    php artisan migrate:fresh --force --no-interaction
else
    php artisan migrate --force --no-interaction
fi
printf 'Prepared disposable browser-write schema: %s\n' "$DB_DATABASE"

if [[ "$seed" == 1 ]]; then
    # Same private-storage contract UatTestSeeder enforces for browser-write fixtures.
    umask 077
    mkdir -p -m 700 "$seed_storage"
    for directory in framework/cache/data framework/cache/locks framework/sessions framework/views logs app/private/documents app/public; do
        mkdir -m 700 -p "$seed_storage/$directory"
    done
    export UIM_QA_UAT_STORAGE_PATH="$seed_storage"
    export LARAVEL_STORAGE_PATH="$seed_storage"
    export VIEW_COMPILED_PATH="$seed_storage/framework/views"
    export APP_ROUTES_CACHE="$seed_storage/framework/routes.php"
    export APP_EVENTS_CACHE="$seed_storage/framework/events.php"
    export APP_SERVICES_CACHE="$seed_storage/framework/services.php"
    export APP_PACKAGES_CACHE="$seed_storage/framework/packages.php"
    export DOCUMENTS_DISK=local
    export SESSION_DRIVER=cookie
    export CACHE_STORE=file
    export SECURITY_AUDIT_ORIGIN_UUID=019a52bc-0000-7000-8000-000000000001
    export QUEUE_CONNECTION=sync
    export MAIL_MAILER=array
    export UIM_ALLOW_DEMO_COMMITTEES=true
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"

    php artisan db:seed --class=UatTestSeeder --no-interaction

    php -r '
    try {
        $pdo = new PDO(
            "mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
            getenv("DB_USERNAME"),
            getenv("DB_PASSWORD"),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $statement = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email LIKE ?");
        $statement->execute(["uat.%@example.test"]);
        if ((int) $statement->fetchColumn() !== 10) {
            throw new RuntimeException("Expected 10 synthetic UAT accounts.");
        }
        echo "PASS: browser-write UAT fixtures seeded (10 synthetic accounts).\n";
    } catch (Throwable $exception) {
        fwrite(STDERR, "Browser-write UAT fixture verification failed: ".$exception->getMessage()."\n");
        exit(2);
    }
    '
fi
