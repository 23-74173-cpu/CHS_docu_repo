#!/usr/bin/env bash
set -euo pipefail

printf '%s\n' \
  'Deprecated: this script created/dropped a database schema and could select a live mailer.' \
  'Use ContactTest and MemberEmailWorkflowTest through composer test and the guarded PHPUnit runner.' >&2
exit 2
