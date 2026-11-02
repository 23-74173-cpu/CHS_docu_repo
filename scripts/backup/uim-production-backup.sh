#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
MODE="${1:-}"

fail() {
  echo "BLOCKED: $*" >&2
  exit 1
}

case "$MODE" in
  --dry-run) ;;
  *) fail "Only --dry-run is supported; no live execution" ;;
esac

cd "$ROOT"

# Dry-run coordination lock; not authorization for live backups.
LOCK_DIR="${HOME:?}/.local/state/chs-uim"
[[ ! -L "$LOCK_DIR" ]] || fail "Lock directory is a symlink"
mkdir -p -m 700 "$LOCK_DIR"
chmod 700 "$LOCK_DIR"

LOCK_FILE="$LOCK_DIR/backup-coordinator.lock"
[[ ! -L "$LOCK_FILE" ]] || fail "Lock file is a symlink"

exec 9>>"$LOCK_FILE"
flock -n 9 || fail "Another coordinator holds the lock"

echo "PASS: Exclusive coordinator lock acquired"

echo "=== UIM PRODUCTION BACKUP DRY RUN ==="

python3 "$ROOT/scripts/backup/maintenance-readiness.py"

test -f compose.production.yml ||
  fail "Production Compose template missing"

test -f config/filesystems.php ||
  fail "Laravel filesystem configuration missing"

test -f scripts/backup/test-synthetic-recovery.sh ||
  fail "Verified recovery rehearsal script missing"

test -f docs/hosting/UIM_BACKUP_COORDINATOR_SAFETY.md ||
  fail "Backup safety contract missing"

for tool in docker restic openssl python3; do
  command -v "$tool" >/dev/null 2>&1 ||
    fail "Required tool missing: $tool"
done

echo "PASS: Required tools and project files found"

python3 "$ROOT/scripts/backup/verify-compose-guard.py" "$ROOT/compose.production.yml"

echo ""
echo "=== C2p: Synthetic service-state recovery planning ==="

PLAN_DIR="$(mktemp -d -t uim-c2p-plan-XXXXXXXX)"
cleanup_plan() {
  rm -rf -- "$PLAN_DIR"
}
trap cleanup_plan EXIT

cat > "$PLAN_DIR/service-states.json" <<'JSON'
{
  "web": "running",
  "worker": "running",
  "scheduler": "exited",
  "mysql": "running"
}
JSON

python3 "$ROOT/scripts/backup/plan-service-recovery.py" \
  "$PLAN_DIR/service-states.json"

cleanup_plan
trap - EXIT

echo "PASS: Synthetic recovery plan integrated"

python3 - <<'PY'
from pathlib import Path

compose = Path("compose.production.yml").read_text()
filesystems = Path("config/filesystems.php").read_text()

required = {
    "web": "60s",
    "worker": "150s",
    "scheduler": "150s",
    "mysql": "120s",
}

for name, duration in required.items():
    marker = (
        f"  {name}:\n"
        f"    stop_grace_period: {duration}\n"
    )
    if marker not in compose:
        raise SystemExit(
            f"BLOCKED: {name} shutdown configuration differs"
        )
    print(f"PASS: {name} shutdown setting")

for marker in (
    "uim_storage:/app/storage",
    "uim_mysql:/var/lib/mysql",
    "DOCUMENTS_DISK: local",
):
    if marker not in compose:
        raise SystemExit(
            f"BLOCKED: Missing storage setting: {marker}"
        )

for marker in (
    "storage_path('app/private/documents')",
    "storage_path('app/public')",
):
    if marker not in filesystems:
        raise SystemExit(
            f"BLOCKED: Missing storage path: {marker}"
        )

print("PASS: Expected storage declarations found")
PY

echo ""
echo "=== PLANNED BACKUP WORKFLOW ==="

steps=(
  "Validate exact deployment and environment"
  "Acquire exclusive backup lock"
  "Verify backup destination and encryption credentials"
  "Record original application service states"
  "Block new writes at application entry point"
  "Drain active HTTP requests and background jobs"
  "Stop and verify all application writers"
  "Keep MySQL running"
  "Export consistent MySQL database dump"
  "Capture persistent document and public storage"
  "Verify database dump and filesystem inventory"
  "Create encrypted Restic snapshot"
  "Verify snapshot integrity and metadata"
  "Safely restore intended application availability"
  "Transfer verified backup to off-host storage"
  "Report success or failure and cleanup status"
)

for i in "${!steps[@]}"; do
  printf '%02d. %s\n' "$((i+1))" "${steps[$i]}"
done

echo ""
echo "=== BLOCKED OPERATIONS ==="
echo "BLOCKED: Production execution not implemented"
echo "BLOCKED: Service shutdown not implemented"
echo "BLOCKED: Live database export not implemented"
echo "BLOCKED: Real volume backup not implemented"
echo "BLOCKED: Off-host transfer not configured"
echo "BLOCKED: Automatic restore not implemented"

echo ""
echo "========================================"
echo "PASS: GUARDED COORDINATOR DRY RUN"
echo "No Docker operations performed."
echo "No services changed."
echo "No databases accessed."
echo "No backups created."
echo "========================================"
