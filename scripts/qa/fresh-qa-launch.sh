#!/bin/bash -p
set +x
set -euo pipefail
[[ "$-" == *p* ]] || exit 2
[[ $# == 1 && ( "$1" == source-check || "$1" == apply-baseline ) ]] || exit 2
PATH=/usr/bin:/bin
export PATH
ROOT="$(builtin cd -- "${BASH_SOURCE[0]%/*}/../.." && builtin pwd -P)"
exec /usr/bin/python3 -I -B "$ROOT/scripts/qa/fresh-qa-launcher.py" "$1"
