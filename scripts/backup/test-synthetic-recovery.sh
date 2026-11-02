#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

echo "=== UIM C2i: REUSABLE SYNTHETIC RECOVERY ==="

for cmd in docker restic openssl python3 diff; do
  command -v "$cmd" >/dev/null ||
    { echo "BLOCKED: Missing $cmd"; exit 1; }
done

docker info >/dev/null 2>&1 ||
  { echo "BLOCKED: Docker unavailable"; exit 1; }

docker image inspect mysql:8.0 >/dev/null 2>&1 ||
  { echo "BLOCKED: Local MySQL image missing"; exit 1; }

WORK="$(mktemp -d -t uim-c2i-XXXXXXXX)"
ID="$(openssl rand -hex 12)"
PASSWORD="$(openssl rand -hex 24)"
SOURCE="uim-c2i-src-$ID"
TARGET="uim-c2i-dst-$ID"
SOURCE_CID=""
TARGET_CID=""

cleanup() {
  local result=$?
  local cid actual_name actual_token expected_name

  trap - EXIT

  for cid in "$SOURCE_CID" "$TARGET_CID"; do
    [[ -n "$cid" ]] || continue

    if ! docker container inspect "$cid" >/dev/null 2>&1; then
      continue
    fi

    if [[ "$cid" == "$SOURCE_CID" ]]; then
      expected_name="/$SOURCE"
    else
      expected_name="/$TARGET"
    fi

    actual_name="$(docker inspect -f '{{.Name}}' "$cid")" || {
      echo "FAIL: Cannot verify container name" >&2
      result=1
      continue
    }

    actual_token="$(docker inspect -f '{{index .Config.Labels "uim.c2i.id"}}' "$cid")" || {
      echo "FAIL: Cannot verify container label" >&2
      result=1
      continue
    }

    if [[ "$actual_name" != "$expected_name" ||
          "$actual_token" != "$ID" ]]; then
      echo "FAIL: Container identity mismatch; refusing removal" >&2
      result=1
      continue
    fi

    if ! docker rm -fv "$cid" >/dev/null; then
      echo "FAIL: Disposable container removal failed" >&2
      result=1
    fi
  done

  if [[ -d "$WORK" &&
        "$WORK" == /tmp/uim-c2i-* ]]; then
    if ! rm -rf -- "$WORK"; then
      echo "FAIL: Temporary directory cleanup failed" >&2
      result=1
    fi
  fi

  exit "$result"
}
trap cleanup EXIT

mkdir -p \
  "$WORK/payload/database" \
  "$WORK/payload/storage/app/private/documents" \
  "$WORK/payload/storage/app/public" \
  "$WORK/restore"

export RESTIC_REPOSITORY="$WORK/repository"
export RESTIC_PASSWORD_FILE="$WORK/password"
openssl rand -hex 32 > "$RESTIC_PASSWORD_FILE"

start_mysql() {
  local name="$1"
  local cid
  cid="$(docker create \
    --name "$name" \
    --network none \
    --tmpfs /var/lib/mysql:rw,size=768m \
    --memory 1024m \
    --pids-limit 128 \
    --security-opt no-new-privileges \
    --label "uim.c2i.id=$ID" \
    -e MYSQL_ROOT_PASSWORD="$PASSWORD" \
    mysql:8.0 --skip-log-bin)"

  if [[ "$name" == "$SOURCE" ]]; then
    SOURCE_CID="$cid"
  else
    TARGET_CID="$cid"
  fi

  python3 - "$cid" "$ID" <<'PY'
import json, subprocess, sys

cid, token = sys.argv[1:]
data = json.loads(subprocess.check_output(
    ["docker", "inspect", cid], text=True
))[0]

host = data["HostConfig"]
assert data["Id"] == cid
assert data["Config"]["Labels"]["uim.c2i.id"] == token
assert host["NetworkMode"] == "none"
assert not host.get("Binds")
assert not host.get("PortBindings")
assert host["Tmpfs"].get("/var/lib/mysql")
assert not data["Mounts"], "Unexpected persistent mounts"
print("PASS: Disposable container isolation verified")
PY

  docker start "$cid" >/dev/null

  for i in $(seq 1 90); do
    if docker exec -e MYSQL_PWD="$PASSWORD" \
      "$cid" mysql -uroot -Nse "SELECT 1" \
      >/dev/null 2>&1; then
      return 0
    fi
    sleep 2
  done

  echo "FAIL: MySQL startup timeout" >&2
  return 1
}

echo "[1/7] Create isolated source"
start_mysql "$SOURCE"

docker exec -i -e MYSQL_PWD="$PASSWORD" \
  "$SOURCE_CID" mysql -uroot <<'SQL'
CREATE DATABASE uim_c2i_fixture;
USE uim_c2i_fixture;
CREATE TABLE documents (
  id INT PRIMARY KEY,
  committee VARCHAR(30) NOT NULL,
  stored_path VARCHAR(100) NOT NULL
) ENGINE=InnoDB;
INSERT INTO documents VALUES
(1,'CFIM','fictional.txt');
SQL

printf 'Synthetic committee content\n' \
  > "$WORK/payload/storage/app/private/documents/fictional.txt"
printf 'Synthetic public content\n' \
  > "$WORK/payload/storage/app/public/example.txt"

echo "[2/7] Export synthetic database"

docker exec -e MYSQL_PWD="$PASSWORD" \
  "$SOURCE_CID" mysqldump -uroot \
  --single-transaction --quick \
  --no-tablespaces --set-gtid-purged=OFF \
  --databases uim_c2i_fixture \
  > "$WORK/payload/database/backup.sql"

test -s "$WORK/payload/database/backup.sql"

MANIFEST_TOOL="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)/scripts/backup/backup-manifest.py"
python3 "$MANIFEST_TOOL" create "$WORK/payload" "$WORK/manifest.json"
python3 "$MANIFEST_TOOL" verify "$WORK/payload" "$WORK/manifest.json"

echo "[3/7] Create encrypted snapshot"
restic init --quiet
restic backup --quiet "$WORK/payload" "$WORK/manifest.json"

echo "[4/7] Verify backup data"
restic check --read-data

echo "[5/7] Restore files"
restic restore latest --target "$WORK/restore" --quiet

mapfile -d '' SQL_FILES < <(
  find "$WORK/restore" -type f -name backup.sql -print0
)

[[ "${#SQL_FILES[@]}" -eq 1 ]] ||
  { echo "FAIL: Unexpected restore layout"; exit 1; }

RESTORED="$(dirname "$(dirname "${SQL_FILES[0]}")")"
diff -qr "$WORK/payload" "$RESTORED"
echo "PASS: Restored files identical"

echo "=== C2w: Verify restored encrypted manifest ==="
mapfile -d '' MANIFEST_FILES < <(
  find "$WORK/restore" -type f -name manifest.json -print0
)
[[ "${#MANIFEST_FILES[@]}" -eq 1 ]] || {
  echo "FAIL: Restored manifest missing or ambiguous"
  exit 1
}
cmp "$WORK/manifest.json" "${MANIFEST_FILES[0]}"
python3 "$MANIFEST_TOOL" verify "$RESTORED" "${MANIFEST_FILES[0]}"
echo "PASS: Restored manifest and payload verified"

echo "[6/7] Restore independent database"

docker rm -fv "$SOURCE_CID" >/dev/null
SOURCE_CID=""

start_mysql "$TARGET"

docker exec -i -e MYSQL_PWD="$PASSWORD" \
  "$TARGET_CID" mysql -uroot \
  < "$RESTORED/database/backup.sql"

echo "[7/7] Verify database and document"

RESULT="$(docker exec -e MYSQL_PWD="$PASSWORD" \
  "$TARGET_CID" mysql -uroot -Nse \
  'SELECT CONCAT(id,":",committee,":",stored_path)
   FROM uim_c2i_fixture.documents')"

[[ "$RESULT" == "1:CFIM:fictional.txt" ]] ||
  { echo "FAIL: Database records mismatch"; exit 1; }

test -f \
  "$RESTORED/storage/app/private/documents/fictional.txt"

echo ""
echo "========================================"
echo "PASS: C2i SYNTHETIC RECOVERY"
echo "PASS: Isolated database export and restore"
echo "PASS: Encrypted Restic snapshot verified"
echo "PASS: Filesystem contents verified"
echo "PASS: Database document reference verified"
echo "========================================"
echo "Disposable resources cleaned on exit."
