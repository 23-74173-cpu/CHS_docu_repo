#!/usr/bin/env bash
#
# Cross-process private-documents storage smoke test.
#
# The application runs as more than one OS process in production (web, queue
# worker, scheduler). This script proves the `documents` disk contract those
# processes rely on: a file written by one process is readable by another
# process using the same configuration.
#
# It runs the bundled probe in three separate PHP processes:
#
#   1. write  - stands in for the web process storing an upload
#   2. read   - stands in for a worker/scheduler process reading it back
#   3. delete - cleans up the probe file
#
# When the processes share a filesystem path (single host, shared volume) or
# the same object-storage bucket (`DOCUMENTS_DISK=s3`) the read succeeds. When
# each service has its own private container filesystem the read fails, which
# is the failure mode the deployment notes describe for multi-replica Railway
# services. Use `DOCUMENTS_DISK=s3` before any second process needs the bytes.
#
# Usage:
#   scripts/smoke/documents-storage.sh
#   DOCUMENTS_DISK=s3 scripts/smoke/documents-storage.sh
#
# The probe refuses to run with APP_ENV=production.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

PHP_BIN="${PHP_BIN:-php}"
PROBE="$ROOT/scripts/smoke/documents-storage.php"

KEY="smoke/documents-storage-$(date +%s)-$$.txt"
PAYLOAD="uim-storage-smoke-$(date +%s)-$$"

export UIM_SMOKE_ROOT="$ROOT"
export UIM_SMOKE_KEY="$KEY"
export UIM_SMOKE_PAYLOAD="$PAYLOAD"

cleanup() {
    "$PHP_BIN" "$PROBE" delete >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "==> disk configuration"
"$PHP_BIN" "$PROBE" describe

echo "==> write (process 1: web-equivalent)"
"$PHP_BIN" "$PROBE" write

echo "==> read (process 2: worker/scheduler-equivalent)"
"$PHP_BIN" "$PROBE" read

echo
echo "PASS: the configured documents disk is readable across processes."
