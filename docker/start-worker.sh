#!/bin/sh
set -eu

php artisan optimize
exec php artisan queue:work database \
    --queue=notifications,default \
    --sleep=1 --tries=3 --backoff=5,30,120 --timeout=120 \
    --memory=128 --max-time=3600
