#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
MANIFEST="$ROOT/scripts/backup/backup-manifest.py"

for tool in restic python3 openssl cmp; do
  command -v "$tool" >/dev/null ||
    { echo "BLOCKED: Missing $tool" >&2; exit 2; }
done

test -f "$MANIFEST" ||
  { echo "BLOCKED: Missing manifest tool" >&2; exit 2; }

WORK="$(mktemp -d -t uim-763-evidence-XXXXXXXX)"
trap 'rm -rf -- "$WORK"' EXIT

export RESTIC_REPOSITORY="$WORK/repository"
export RESTIC_PASSWORD
RESTIC_PASSWORD="$(openssl rand -hex 32)"

mkdir -p \
  "$WORK/payload/database" \
  "$WORK/payload/storage/app/private/documents" \
  "$WORK/payload/storage/app/public" \
  "$WORK/restore"

echo "[1/6] Create disposable backup payload"

cat > "$WORK/payload/database/backup.sql" <<'SQL'
-- SYNTHETIC DATA ONLY
CREATE TABLE fictional_documents (
  id INTEGER PRIMARY KEY,
  filename VARCHAR(255)
);
INSERT INTO fictional_documents VALUES
(1, 'sample-document.txt');
SQL

printf 'Synthetic council document\n' \
  > "$WORK/payload/storage/app/private/documents/sample-document.txt"

printf 'Synthetic public asset\n' \
  > "$WORK/payload/storage/app/public/sample.txt"

python3 "$MANIFEST" create \
  "$WORK/payload" "$WORK/manifest.json"

python3 "$MANIFEST" verify \
  "$WORK/payload" "$WORK/manifest.json"

echo "PASS: Original payload and SHA-256 manifest verified"

echo "[2/6] Create encrypted local Restic backup"

restic init --quiet

(
  cd "$WORK"
  restic backup --quiet payload manifest.json
)

echo "PASS: Encrypted snapshot created"

echo "[3/6] Verify Restic repository integrity"

restic check --read-data

echo "PASS: Snapshot data integrity verified"

echo "[4/6] Restore actual encrypted backup"

restic restore latest --target "$WORK/restore" --quiet

test -f "$WORK/restore/payload/database/backup.sql"
test -f "$WORK/restore/manifest.json"

python3 "$MANIFEST" verify \
  "$WORK/restore/payload" \
  "$WORK/restore/manifest.json"

cmp "$WORK/payload/database/backup.sql" \
    "$WORK/restore/payload/database/backup.sql"

cmp "$WORK/manifest.json" \
    "$WORK/restore/manifest.json"

echo "PASS: Restored database export and manifest match"

echo "[5/6] Validate document restoration"

cmp \
  "$WORK/payload/storage/app/private/documents/sample-document.txt" \
  "$WORK/restore/payload/storage/app/private/documents/sample-document.txt"

cmp \
  "$WORK/payload/storage/app/public/sample.txt" \
  "$WORK/restore/payload/storage/app/public/sample.txt"

echo "PASS: Private documents and public assets restored"

echo "[6/6] Verify tampering detection"

printf 'UNAUTHORIZED CHANGE\n' >> \
  "$WORK/restore/payload/storage/app/private/documents/sample-document.txt"

if python3 "$MANIFEST" verify \
  "$WORK/restore/payload" \
  "$WORK/restore/manifest.json" \
  >"$WORK/tamper-result.log" 2>&1; then
  echo "FAIL: Corrupted backup payload was accepted" >&2
  exit 1
fi

echo "PASS: Corrupted restored document rejected"

echo ""
echo "========================================"
echo "PASS: EVIDENCE-BACKED SYNTHETIC BACKUP"
echo "PASS: Real encrypted Restic snapshot"
echo "PASS: Real restore and manifest verification"
echo "PASS: Tamper detection"
echo "No MySQL, Laravel, or Docker services accessed."
echo "========================================"
