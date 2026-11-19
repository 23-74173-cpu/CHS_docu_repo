#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"
fail() { printf 'Refusing persistent browser preparation: %s\n' "$1" >&2; exit 2; }

[[ "${UIM_UNIFIED_QA:-}" == 1 ]] || fail 'UIM_UNIFIED_QA=1 is required'
[[ "${UIM_QA_ROLE:-}" == browser ]] || fail 'UIM_QA_ROLE=browser is required'
[[ "${UIM_QA_ALLOW_BROWSER_MIGRATION:-}" == 1 ]] || fail 'explicit persistent-browser migration authorization is required'
[[ "${UIM_QA_ALLOW_BROWSER_FIXTURES:-}" == 1 ]] || fail 'explicit synthetic-browser fixture authorization is required'
[[ "${BROWSER_DB_DATABASE:-}" == "${UIM_QA_BROWSER_DB:-}" ]] || fail 'persistent browser schema mismatch'
[[ "${BROWSER_DB_USERNAME:-}" == "${UIM_QA_BROWSER_USERNAME:-}" ]] || fail 'persistent browser account mismatch'
[[ "${DB_DATABASE:-}" == "$BROWSER_DB_DATABASE" && "${DB_USERNAME:-}" == "$BROWSER_DB_USERNAME" ]] || fail 'database target/account mismatch'
[[ "${UIM_TEST_DISPOSABLE_DB:-}" == "$BROWSER_DB_DATABASE" ]] || fail 'explicit persistent-browser target is required'
[[ "${DB_HOST:-}" == 127.0.0.1 && "${BROWSER_DB_HOST:-}" == 127.0.0.1 ]] || fail 'browser database must be loopback-only'
[[ "${DB_PORT:-}" == "${UIM_QA_EXPECTED_PORT:-}" && "${BROWSER_DB_PORT:-}" == "$DB_PORT" ]] || fail 'database port mismatch'
[[ -n "${UIM_QA_SERVER_UUID:-}" && -n "${UIM_QA_EXPECTED_CURRENT_USER:-}" && -n "${UIM_QA_MYSQL_VERSION:-}" ]] || fail 'QA identity values are required'
[[ -n "${DB_USERNAME:-}" && -n "${DB_PASSWORD:-}" && -n "${UAT_PASSWORD:-}" ]] || fail 'private browser fixture credentials are required'
[[ "${DATABASE_URL:-}" == '' && "${DB_URL:-}" == '' && "${DB_SOCKET:-}" == '' ]] || fail 'URL/socket overrides are prohibited'
[[ -n "${UIM_QA_SECRET_DIR:-}" && "$UIM_QA_SECRET_DIR" == /* ]] || fail 'owner-controlled private QA directory is required'
[[ ! -L "$UIM_QA_SECRET_DIR" && -d "$UIM_QA_SECRET_DIR" ]] || fail 'private QA directory must be a real directory'
[[ "$(stat -c %a "$UIM_QA_SECRET_DIR")" == 700 && "$(stat -c %u "$UIM_QA_SECRET_DIR")" == "$(id -u)" ]] || fail 'private QA directory owner/mode mismatch'

storage="$UIM_QA_SECRET_DIR/browser-storage"
[[ ! -e "$storage" && ! -L "$storage" ]] || fail 'private browser storage already exists; refusing to overwrite it'

export APP_CONFIG_CACHE="$storage/framework/config.php"
[[ ! -e "$APP_CONFIG_CACHE" ]] || fail 'cached Laravel configuration exists'

# Instance-wide coordination (F2-03): hold this MySQL instance's lock shared for the whole
# run, so an exclusive security window refuses this run and this run refuses it. The
# existing checks above run again after the re-exec; the lock file is never removed.
if [[ -z "${UIM_QA_INSTANCE_LOCK_FD:-}" ]]; then
    exec /usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" acquire shared "$DB_PORT" -- /bin/bash "$ROOT/scripts/qa/prepare-browser-persistent.sh" "$@"
fi
/usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" verify shared "$DB_PORT" || fail 'instance-wide QA lock is not held in shared mode'

"$ROOT/scripts/qa/preflight.sh"

# Never migrate or seed persistent browser data if this is not a fresh schema.
php -r '
try {
    $pdo = new PDO(
        "mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
        getenv("DB_USERNAME"),
        getenv("DB_PASSWORD"),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $tables = (int) $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE()"
    )->fetchColumn();
    if ($tables !== 0) {
        throw new RuntimeException("Persistent browser schema is not empty; refusing migration or reseed.");
    }
    echo "Persistent browser schema is empty (secrets omitted).\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Refusing persistent browser preparation: ".$exception->getMessage()."\n");
    exit(2);
}
'

umask 077
mkdir -m 700 "$storage"
for directory in \
    framework/cache/data \
    framework/cache/locks \
    framework/sessions \
    framework/views \
    logs \
    app/private/documents \
    app/public; do
    mkdir -m 700 -p "$storage/$directory"
done

export UIM_QA_UAT_STORAGE_PATH="$storage"
export LARAVEL_STORAGE_PATH="$storage"
export VIEW_COMPILED_PATH="$storage/framework/views"
export APP_ROUTES_CACHE="$storage/framework/routes.php"
export APP_EVENTS_CACHE="$storage/framework/events.php"
export APP_SERVICES_CACHE="$storage/framework/services.php"
export APP_PACKAGES_CACHE="$storage/framework/packages.php"
export DOCUMENTS_DISK=local
export SESSION_DRIVER=cookie
# ActorStepUp needs a durable, lock-capable store; the file cache lives in this private storage.
export CACHE_STORE=file
# Same fixed synthetic QA dataset origin as tests/browser/lib/app-server.mjs (never production).
export SECURITY_AUDIT_ORIGIN_UUID=019a52bc-0000-7000-8000-000000000001
export QUEUE_CONNECTION=sync
export MAIL_MAILER=array
export UIM_ALLOW_DEMO_COMMITTEES=true
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"

php artisan migrate --force --no-interaction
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
    $users = (int) $statement->fetchColumn();
    if ($users !== 10) {
        throw new RuntimeException("Expected 10 synthetic UAT accounts.");
    }
    echo "PASS: persistent browser fixtures prepared (10 synthetic accounts).\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Persistent browser fixture verification failed: ".$exception->getMessage()."\n");
    exit(2);
}
'
