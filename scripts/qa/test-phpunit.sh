#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"
fail() { printf 'Refusing UIM PHPUnit operation: %s\n' "$1" >&2; exit 2; }

[[ "${UIM_QA_ROLE:-}" == phpunit ]] || fail 'UIM_QA_ROLE=phpunit is required'
[[ "${UIM_QA_ALLOW_MIGRATIONS:-}" == 1 ]] || fail 'UIM_QA_ALLOW_MIGRATIONS=1 is required'
[[ "${UIM_QA_ALLOW_TESTS:-}" == 1 ]] || fail 'UIM_QA_ALLOW_TESTS=1 is required'
[[ -n "${UIM_QA_PHPUNIT_DB:-}" && "${DB_DATABASE:-}" == "$UIM_QA_PHPUNIT_DB" ]] || fail 'DB_DATABASE must match the approved PHPUnit schema'
[[ -n "${UIM_QA_PHPUNIT_USERNAME:-}" && "${DB_USERNAME:-}" == "$UIM_QA_PHPUNIT_USERNAME" ]] || fail 'DB_USERNAME must match the approved PHPUnit account'
[[ "${UIM_TEST_DISPOSABLE_DB:-}" == "$UIM_QA_PHPUNIT_DB" ]] || fail 'UIM_TEST_DISPOSABLE_DB must match the approved PHPUnit schema'
[[ "${UIM_QA_PORT:-}" == "${UIM_QA_EXPECTED_PORT:-}" && "${DB_PORT:-}" == "${UIM_QA_EXPECTED_PORT:-}" ]] || fail 'database port does not match the provisioned QA port'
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

"$ROOT/scripts/qa/preflight.sh"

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

php artisan migrate:fresh --force --no-interaction
php artisan tinker --execute='App\Services\FolderProvisioner::ensureAll();' >/dev/null

if [[ $# -eq 0 ]]; then
    set -- tests/Feature
fi
vendor/bin/phpunit "$@"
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
