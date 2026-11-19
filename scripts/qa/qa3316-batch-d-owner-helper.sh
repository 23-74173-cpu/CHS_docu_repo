#!/bin/bash -p
# Phase 8.10 E2: owner-side Batch D helper entry point.
#
# Invoke from a trusted root shell as:
#   /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status
#
# This wrapper only enforces the privileged-shell entry and a clean PATH. The Python helper
# performs every target, source, approval, lock, custody and state check; it never arms the
# runner, never retries and never writes the owner journal except through the reviewed CLIs.
set +x
set -euo pipefail

[[ "$-" == *p* ]] || { builtin printf '%s\n' 'Refusing: invoke /bin/bash -p from a trusted clean OS launcher.' >&2; exit 2; }
PATH=/usr/bin:/bin
export PATH

ROOT="$(builtin cd -- "${BASH_SOURCE[0]%/*}/../.." && builtin pwd -P)"
exec /usr/bin/python3 -I "$ROOT/scripts/qa/qa3316-batch-d-owner-helper.py" "$@"
