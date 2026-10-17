#!/bin/sh
set -eu

php artisan optimize
# --timeout=120 must stay below the DB_QUEUE_RETRY_AFTER default (180) so an
# alive worker is never treated as lost and its job re-released.
exec php artisan queue:work database \
    --queue=notifications,default \
    --sleep=1 --tries=3 --backoff=5,30,120 --timeout=120 \
    --memory=128 --max-time=3600
