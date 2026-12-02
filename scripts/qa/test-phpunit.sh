#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"
fail() { printf 'Refusing UIM PHPUnit operation: %s\n' "$1" >&2; exit 2; }

[[ "${UIM_QA_ROLE:-}" == phpunit ]] || fail 'UIM_QA_ROLE=phpunit is required'
[[ "${UIM_QA_ALLOW_MIGRATIONS:-}" == 1 ]] || fail 'UIM_QA_ALLOW_MIGRATIONS=1 is required'
[[ "${UIM_QA_ALLOW_TESTS:-}" == 1 ]] || fail 'UIM_QA_ALLOW_TESTS=1 is required'
[[ -z "${UIM_QA_BATCHD_FUNCTIONAL:-}" ]] || fail 'Batch D functional mode is issued only by the locked exact-file selection'
[[ -z "${UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC:-}" || ( "${UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC}" == 1 && $# -eq 1 && "$1" == tests/Unit/BatchDFunctionalAcceptanceContextTest.php ) ]] || fail 'Batch D context diagnostic accepts only its exact offline test selection'
[[ -n "${UIM_QA_PHPUNIT_DB:-}" && "${DB_DATABASE:-}" == "$UIM_QA_PHPUNIT_DB" ]] || fail 'DB_DATABASE must match the approved PHPUnit schema'
[[ -n "${UIM_QA_PHPUNIT_USERNAME:-}" && "${DB_USERNAME:-}" == "$UIM_QA_PHPUNIT_USERNAME" ]] || fail 'DB_USERNAME must match the approved PHPUnit account'
[[ "${UIM_TEST_DISPOSABLE_DB:-}" == "$UIM_QA_PHPUNIT_DB" ]] || fail 'UIM_TEST_DISPOSABLE_DB must match the approved PHPUnit schema'
[[ "${UIM_QA_PORT:-}" == "${UIM_QA_EXPECTED_PORT:-}" && "${DB_PORT:-}" == "${UIM_QA_EXPECTED_PORT:-}" ]] || fail 'database port does not match the provisioned QA port'
if [[ "${UIM_QA_PHASE10B_CHUNKED:-}" == 1 ]]; then
    expected_output_directory="${HOME:?}/.local/share/uim-qa/uim-mysql-qa-3316-20261111"
    [[ "$DB_DATABASE" == test_uim_qa3316_phpunit && "$DB_PORT" == 3316 ]] || fail 'Phase 10B chunk mode requires the exact PHPUnit target'
    [[ "${UIM_QA_PHASE10B_CHUNK_SIZE:-}" == 25 ]] || fail 'Phase 10B chunk size must be 25'
    [[ "${UIM_QA_EXPECTED_SOURCE_IDENTITY:-}" =~ ^[a-fA-F0-9]{64}$ ]] || fail 'Phase 10B requires the approved source identity'
    [[ "${UIM_QA_PHASE10B_MIN_AVAILABLE_MB:-}" =~ ^[0-9]{4}$ ]] \
        && (( 10#$UIM_QA_PHASE10B_MIN_AVAILABLE_MB >= 3072 && 10#$UIM_QA_PHASE10B_MIN_AVAILABLE_MB <= 6144 )) \
        || fail 'Phase 10B memory threshold must be between 3072 and 6144 MiB'
    [[ "${UIM_QA_PHASE10B_OUTPUT_DIR:-}" == "$expected_output_directory" \
        && "$UIM_QA_PHASE10B_OUTPUT_DIR" == "$(realpath -e -- "$UIM_QA_PHASE10B_OUTPUT_DIR" 2>/dev/null)" ]] || fail 'Phase 10B output directory is not the exact canonical private QA directory'
    [[ "$(stat -c '%a:%u' -- "$UIM_QA_PHASE10B_OUTPUT_DIR" 2>/dev/null)" == "700:$(id -u)" ]] || fail 'Phase 10B output directory ownership or mode is invalid'
    [[ "${UIM_QA_PHASE10B_PREFIX:-}" =~ ^phase10b-broad(-single-[A-Za-z0-9]+)?$ ]] || fail 'Phase 10B output prefix is invalid'
elif [[ -n "${UIM_QA_PHASE10B_CHUNK_SIZE:-}${UIM_QA_PHASE10B_OUTPUT_DIR:-}${UIM_QA_PHASE10B_PREFIX:-}" ]]; then
    fail 'Phase 10B chunk settings require UIM_QA_PHASE10B_CHUNKED=1'
fi
export APP_CONFIG_CACHE="${APP_CONFIG_CACHE:-$ROOT/storage/qa/phpunit-config.php}"
[[ ! -e "$APP_CONFIG_CACHE" ]] || fail 'cached Laravel configuration exists'

[[ "${DB_CONNECTION:-}" == mysql && "${DB_HOST:-}" == 127.0.0.1 ]] || fail 'a loopback MySQL endpoint is required'
[[ "${DB_PORT:-}" =~ ^[1-9][0-9]{0,4}$ ]] || fail 'invalid database port'
(( DB_PORT <= 65535 )) || fail 'invalid database port'
[[ "$DB_DATABASE" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'invalid disposable schema identifier'
[[ -z "${DATABASE_URL:-}" && -z "${DB_URL:-}" && -z "${DB_SOCKET:-}" ]] || fail 'URL/socket overrides are prohibited'
command -v flock >/dev/null || fail 'flock is required'
command -v python3 >/dev/null || fail 'python3 is required for safe lock storage'
# Instance-wide coordination (F2-03): hold this MySQL instance's lock shared for the whole
# run, so an exclusive security window refuses this run and this run refuses it. The
# existing checks above run again after the re-exec; the lock file is never removed.
if [[ -z "${UIM_QA_INSTANCE_LOCK_FD:-}" ]]; then
    exec /usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" acquire shared "$DB_PORT" -- /bin/bash "$ROOT/scripts/qa/test-phpunit.sh" "$@"
fi
/usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" verify shared "$DB_PORT" || fail 'instance-wide QA lock is not held in shared mode'

# The inherited descriptor keeps the lock alive even if a writing child survives
# its shell. Never close it explicitly or unlink the persistent lock file.
run_locked() {
set -euo pipefail
cd "$ROOT"
fail() { printf 'Refusing UIM PHPUnit operation: %s\n' "$1" >&2; exit 2; }
flock --exclusive --nonblock "$UIM_QA_LOCK_FD" || fail 'QA schema is locked or lock acquisition failed'

phase10b_verify_source() {
    [[ "${UIM_QA_PHASE10B_CHUNKED:-}" == 1 ]] || return 0
    /usr/bin/python3 -I "$ROOT/scripts/qa/phase10a-source-identity.py" \
        verify "$ROOT" "$UIM_QA_EXPECTED_SOURCE_IDENTITY" \
        || fail 'Phase 10B source identity changed at the protected wrapper boundary'
}

phase10b_check_memory() {
    [[ "${UIM_QA_PHASE10B_CHUNKED:-}" == 1 ]] || return 0
    local available_kb available_mb
    available_kb="$(awk '
        $1 == "MemAvailable:" {
            count++
            if (NF != 3 || $2 !~ /^[0-9]+$/ || $3 != "kB") exit 2
            value = $2
        }
        END {
            if (count != 1) exit 2
            print value
        }
    ' /proc/meminfo 2>/dev/null)" || fail 'cannot read a valid MemAvailable value from /proc/meminfo'
    [[ "$available_kb" =~ ^[0-9]+$ ]] || fail 'MemAvailable reading is malformed'
    available_mb=$((available_kb / 1024))
    (( available_mb >= UIM_QA_PHASE10B_MIN_AVAILABLE_MB )) \
        || fail "available memory is below the required ${UIM_QA_PHASE10B_MIN_AVAILABLE_MB} MiB"
}

phase10b_verify_source
phase10b_check_memory
"$ROOT/scripts/qa/preflight.sh"

if [[ "${UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC:-}" == 1 ]]; then
    vendor/bin/phpunit tests/Unit/BatchDFunctionalAcceptanceContextTest.php
    exit $?
fi

export UIM_QA_ALLOW_UAT_FIXTURES=1
export UIM_QA_ALLOW_DEMO_FIXTURES=1
export UIM_QA_UAT_STORAGE_PATH="$(mktemp -d /tmp/uim-qa-uat.XXXXXXXXXX)"
# Refuse before the cleanup trap exists, so rm -rf can only ever target this mktemp dir.
[[ "$UIM_QA_UAT_STORAGE_PATH" == /tmp/uim-qa-uat.* && -d "$UIM_QA_UAT_STORAGE_PATH" && ! -L "$UIM_QA_UAT_STORAGE_PATH" ]] || fail 'temporary QA storage is not an isolated /tmp directory'
trap 'rm -rf -- "$UIM_QA_UAT_STORAGE_PATH"' EXIT
chmod 700 "$UIM_QA_UAT_STORAGE_PATH"
mkdir -p "$UIM_QA_UAT_STORAGE_PATH/app/private/documents"
mkdir -p "$UIM_QA_UAT_STORAGE_PATH/framework"
chmod 700 \
    "$UIM_QA_UAT_STORAGE_PATH/app" \
    "$UIM_QA_UAT_STORAGE_PATH/app/private" \
    "$UIM_QA_UAT_STORAGE_PATH/app/private/documents" \
    "$UIM_QA_UAT_STORAGE_PATH/framework"
# Laravel relocates storage_path() only through LARAVEL_STORAGE_PATH (bootstrap/app.php).
# Without it, logs, compiled views, file sessions/cache and the local/public disks would
# still use the checkout's storage/. Same tree as prepare-browser-persistent.sh; exported
# before the first artisan/phpunit process boots Laravel.
for directory in app/public framework/cache/data framework/cache/locks framework/sessions framework/views logs; do
    mkdir -m 700 -p "$UIM_QA_UAT_STORAGE_PATH/$directory"
done
export LARAVEL_STORAGE_PATH="$UIM_QA_UAT_STORAGE_PATH"
export VIEW_COMPILED_PATH="$UIM_QA_UAT_STORAGE_PATH/framework/views"

phase10b_verify_source
phase10b_check_memory
php artisan migrate:fresh --force --no-interaction
phase10b_verify_source
phase10b_check_memory
php artisan tinker --execute='App\Services\FolderProvisioner::ensureAll();' >/dev/null

if [[ "${UIM_QA_PHASE10B_CHUNKED:-}" == 1 ]]; then
    phase10b_verify_source
    phase10b_check_memory
    if /usr/bin/python3 -I "$ROOT/scripts/qa/phase10b-run-chunks.py" \
        "$UIM_QA_PHASE10B_OUTPUT_DIR" \
        "$UIM_QA_PHASE10B_PREFIX" \
        "$UIM_QA_PHASE10B_CHUNK_SIZE" \
        "$@"; then
        exit 0
    else
        phase10b_status=$?
        exit "$phase10b_status"
    fi
fi

if [[ $# -eq 0 ]]; then
    set -- tests/Feature
fi
if [[ $# -eq 1 && "$1" == tests/Feature/BatchDProtectedActionsTest.php ]]; then
    # Issued only after the existing instance/schema locks, identity preflight and
    # disposable-only migrate:fresh; the test class still validates its exact target.
    export UIM_QA_BATCHD_FUNCTIONAL=1
    # phpunit.xml writes its generic DB_PORT/DB_DATABASE/DB_USERNAME values into
    # $_SERVER even when runner-provided getenv() values exist. Laravel's immutable
    # Env repository prefers $_SERVER, so this exact QA file must not load that config.
    # Preserve its non-database test session/cache settings explicitly.
    export SESSION_DRIVER=array CACHE_STORE=array
    vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php "$@"
elif [[ $# -eq 3 && "$1" == tests/Feature/BatchDProtectedActionsTest.php && "$2" == --filter \
    && "$3" == '/(test_revoked_session_does_not_resume_when_a_stale_cached_session_id_exists|test_personal_folder_deletion_is_policy_checked_password_checked_and_audited)/' ]]; then
    # Fixed two-test session diagnostic selection; caller cannot widen it or issue the marker.
    export UIM_QA_BATCHD_FUNCTIONAL=1
    export SESSION_DRIVER=array CACHE_STORE=array
    vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php "$@"
else
    vendor/bin/phpunit "$@"
fi
}

# Do not accept a caller-selected directory, filename, or descriptor. Open via
# directory descriptors with O_NOFOLLOW before entering the protected shell.
export ROOT
python3 - "$(declare -f run_locked)" "$@" <<'PY'
import hashlib
import os
import stat
import sys

def check(fd, mode, directory=False):
    info = os.fstat(fd)
    kind = stat.S_ISDIR if directory else stat.S_ISREG
    if (not kind(info.st_mode) or info.st_uid != os.getuid()
            or stat.S_IMODE(info.st_mode) != mode
            or (not directory and info.st_nlink != 1)):
        raise ValueError('unsafe lock storage')

try:
    os.umask(0o077)
    parent = os.open('/tmp', os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    info = os.fstat(parent)
    if info.st_uid != 0 or not info.st_mode & stat.S_ISVTX:
        raise ValueError('unsafe lock parent')
    directory = 'uim-qa-phpunit-locks-' + str(os.getuid())
    try:
        os.mkdir(directory, 0o700, dir_fd=parent)
    except FileExistsError:
        pass
    storage = os.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=parent)
    check(storage, 0o700, directory=True)
    identity = '\n'.join(('mysql', '127.0.0.1', os.environ['DB_PORT'], os.environ['DB_DATABASE']))
    filename = hashlib.sha256(identity.encode('ascii')).hexdigest() + '.lock'
    fd = os.open(filename, os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o600, dir_fd=storage)
    check(fd, 0o600)
    os.set_inheritable(fd, True)
    os.environ['UIM_QA_LOCK_FD'] = str(fd)
    os.close(storage)
    os.close(parent)
    os.execv('/bin/bash', ['bash', '-c', sys.argv[1] + '\nrun_locked "$@"',
                          'uim-qa-locked', *sys.argv[2:]])
except (OSError, ValueError, KeyError):
    print('Refusing UIM PHPUnit operation: unsafe or unavailable lock storage', file=sys.stderr)
    sys.exit(2)
PY
