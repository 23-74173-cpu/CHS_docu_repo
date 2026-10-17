#!/usr/bin/env bash
#
# Run the full PHPUnit suite against a throwaway, allowlisted MySQL schema.
#
# The intentionally destructive classes (migration down()/up() exercises and
# committed row-lock contention) are only ever safe when the schema they touch
# can be reset freely. This wrapper creates an isolated `test_uim_*` schema,
# migrates it, runs the suite with `UIM_TEST_DISPOSABLE_DB` set (see
# tests/TestCase.php for the enforcement), and drops the schema on exit.
#
# It never connects to chs_uim or the shared chs_uim_test database: the name is
# validated against ^test_uim_[a-z0-9_]{1,48}$ and the protected names are
# rejected outright, in this script and again inside tests/TestCase.php.
#
# Usage:
#   scripts/test-disposable.sh [db_name] [-- extra php artisan test args]
#
# Example:
#   scripts/test-disposable.sh test_uim_full
#   scripts/test-disposable.sh test_uim_one tests/Feature/Phase3BConcurrencyTest.php
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

DB_NAME="${1:-test_uim_disposable_$$}"
if [[ $# -gt 0 ]]; then
    shift
fi

if [[ ! "$DB_NAME" =~ ^test_uim_[a-z0-9_]{1,48}$ ]]; then
    echo "Refusing '$DB_NAME': name must match ^test_uim_[a-z0-9_]{1,48}$." >&2
    exit 2
fi

case "$DB_NAME" in
    chs_uim | chs_uim_test)
        echo "Refusing protected database '$DB_NAME'." >&2
        exit 2
        ;;
esac

# Create/drop run against the configured testing schema (chs_uim_test), which
# always exists; only migrate/tests are pointed at the disposable schema.
drop_schema() {
    php artisan tinker --env=testing --execute="DB::statement('DROP DATABASE IF EXISTS \`$DB_NAME\`');" >/dev/null 2>&1 || true
}
trap drop_schema EXIT

php artisan tinker --env=testing --execute="DB::statement('CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');" >/dev/null

echo "Disposable schema: $DB_NAME"
DB_DATABASE="$DB_NAME" php artisan migrate --force --no-interaction --env=testing

UIM_TEST_DISPOSABLE_DB="$DB_NAME" DB_DATABASE="$DB_NAME" php artisan test --compact "$@"
