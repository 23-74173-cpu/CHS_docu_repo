#!/bin/bash -p
set +x
set -euo pipefail
[[ "$-" == *p* && $# == 2 ]] || exit 2
PATH=/usr/bin:/bin
export PATH
ROOT="$(builtin cd -- "${BASH_SOURCE[0]%/*}/../.." && builtin pwd -P)"
exec /usr/bin/python3 -I -B "$ROOT/scripts/qa/local-qa.py" "$@"
