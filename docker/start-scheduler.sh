#!/bin/sh
set -eu

php artisan optimize
exec php artisan schedule:work
