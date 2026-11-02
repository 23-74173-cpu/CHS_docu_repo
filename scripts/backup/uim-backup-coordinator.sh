#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

MODE="${1:-}"

fail() {
  printf 'BLOCKED: %s\n' "$1" >&2
  exit 1
}

case "$MODE" in
  preflight)
    echo "=== UIM BACKUP COORDINATOR PREFLIGHT ==="
    ;;
  *)
    fail "Only preflight mode is implemented"
    ;;
esac

[[ "${UIM_BACKUP_TARGET:-}" == "synthetic" ]] ||
  fail "Synthetic target authorization required"

[[ "${UIM_BACKUP_DISPOSABLE:-}" == "YES" ]] ||
  fail "Disposable environment confirmation required"

for tool in bash docker restic openssl; do
  command -v "$tool" >/dev/null 2>&1 ||
    fail "Missing required tool: $tool"
done

docker info >/dev/null 2>&1 ||
  fail "Docker daemon unavailable"

echo "PASS: Explicit synthetic target"
echo "PASS: Disposable authorization"
echo "PASS: Required tools available"
echo "PASS: Docker daemon reachable"

echo ""
echo "SAFE PREFLIGHT COMPLETE"
echo "No containers started, stopped or modified."
echo "No databases or application files accessed."
