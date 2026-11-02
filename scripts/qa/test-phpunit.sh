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

"$ROOT/scripts/qa/preflight.sh"

export UIM_QA_ALLOW_UAT_FIXTURES=1
export UIM_QA_ALLOW_DEMO_FIXTURES=1
export UIM_QA_UAT_STORAGE_PATH="$(mktemp -d /tmp/uim-qa-uat.XXXXXXXXXX)"
trap 'rm -rf -- "$UIM_QA_UAT_STORAGE_PATH"' EXIT
chmod 700 "$UIM_QA_UAT_STORAGE_PATH"
mkdir -p "$UIM_QA_UAT_STORAGE_PATH/app/private/documents"
mkdir -p "$UIM_QA_UAT_STORAGE_PATH/framework"
chmod 700 \
    "$UIM_QA_UAT_STORAGE_PATH/app" \
    "$UIM_QA_UAT_STORAGE_PATH/app/private" \
    "$UIM_QA_UAT_STORAGE_PATH/app/private/documents" \
    "$UIM_QA_UAT_STORAGE_PATH/framework"

php artisan migrate:fresh --force --no-interaction
php artisan tinker --execute='App\Services\FolderProvisioner::ensureAll();' >/dev/null

if [[ $# -eq 0 ]]; then
    set -- tests/Feature
fi
vendor/bin/phpunit "$@"
