#!/bin/sh
set -eu

port="${PORT:-8080}"
case "$port" in
    ''|*[!0-9]*)
        printf '%s\n' 'PORT must be a numeric TCP port.' >&2
        exit 1
        ;;
esac

php artisan storage:link --force
php artisan optimize
exec frankenphp php-server -r public/ --listen="0.0.0.0:${port}"
