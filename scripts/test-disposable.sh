#!/usr/bin/env bash
set -euo pipefail

printf '%s\n' \
  'Deprecated: this script created and dropped schemas outside the guarded QA workflow.' \
  'Use composer test (scripts/qa/test-phpunit.sh) with an approved disposable target.' >&2
exit 2
