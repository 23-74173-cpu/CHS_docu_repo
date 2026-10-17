#!/usr/bin/env bash
#
# Async-mail/queue smoke test against a throwaway, allowlisted MySQL schema.
#
# Proves the enqueue -> worker -> completion path with the real queued mailable
# (`App\Mail\ContactMessage`) and a real `queue:work` process, without touching
# chs_uim or chs_uim_test. The schema is created, migrated, exercised, and
# dropped in one run:
#
#   1. create a `test_uim_*` schema and migrate it
#   2. enqueue the mailable (QUEUE_CONNECTION=database)
#   3. run `queue:work --once --stop-when-empty`
#   4. assert no pending or failed jobs remained
#
# MAIL_MAILER defaults to `log` so the mechanism is proven locally. Point it at
# a staging SMTP sandbox (or run the probe directly against staging) to observe
# real delivery — see docs/STAGING_VERIFICATION_RUNBOOK.md.
#
# Usage:
#   scripts/smoke/async-mail.sh
#   MAIL_MAILER=smtp MAIL_HOST=... MAIL_PORT=... scripts/smoke/async-mail.sh
#
# It never connects to chs_uim or the shared chs_uim_test database.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

DB_NAME="${UIM_SMOKE_DB:-test_uim_asynclog_$$}"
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

export APP_ENV=testing
export QUEUE_CONNECTION=database
export CACHE_STORE=array
export SESSION_DRIVER=array
export MAIL_MAILER="${MAIL_MAILER:-log}"
export UIM_SMOKE_ROOT="$ROOT"
# Create/drop run against the configured testing schema (chs_uim_test), which
# always exists; only migrate/probe/worker point at the disposable schema.
run_on_smoke_db() { DB_DATABASE="$DB_NAME" "$@"; }

drop_schema() {
    php artisan tinker --env=testing --execute="DB::statement('DROP DATABASE IF EXISTS \`$DB_NAME\`');" >/dev/null 2>&1 || true
}
trap drop_schema EXIT

php artisan tinker --env=testing --execute="DB::statement('CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');" >/dev/null

echo "Disposable schema: $DB_NAME"
run_on_smoke_db php artisan migrate --force --no-interaction --env=testing >/dev/null

echo "==> enqueue (QUEUE_CONNECTION=$QUEUE_CONNECTION, MAIL_MAILER=$MAIL_MAILER)"
run_on_smoke_db php scripts/smoke/async-mail.php enqueue

echo "==> worker: queue:work database --once --stop-when-empty"
run_on_smoke_db php artisan queue:work database --queue=notifications,default --once --stop-when-empty --tries=1 --timeout=60 --no-interaction --env=testing

echo "==> assert"
run_on_smoke_db php scripts/smoke/async-mail.php assert

echo
echo "PASS: queued mail enqueued and processed by a real worker with no failed jobs."
