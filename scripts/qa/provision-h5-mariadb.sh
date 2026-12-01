#!/bin/bash -p
set -eu
case "$0" in */*) dir=${0%/*} ;; *) exit 2 ;; esac
exec /usr/bin/python3 -I -B "$dir/h5-mariadb.py" provision "$@"
