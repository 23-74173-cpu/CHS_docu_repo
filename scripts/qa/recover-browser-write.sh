#!/usr/bin/env bash
set -euo pipefail
umask 077

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
fail() { printf 'Refusing browser-write credential recovery: %s\n' "$1" >&2; exit 2; }

[[ $# -eq 0 ]] || fail 'no positional arguments are supported'
[[ "${UIM_QA_ALLOW_BROWSER_WRITE_RECOVERY:-}" == 1 ]] || fail 'explicit recovery authorization is required'
[[ "${UIM_UNIFIED_QA:-}" == 1 ]] || fail 'UIM_UNIFIED_QA=1 is required'
[[ "${UIM_QA_ROLE:-}" == browser-write ]] || fail 'browser-write role is required'
[[ "${UIM_QA_CONTAINER:-}" == uim-mysql-qa-3316-20261111 ]] || fail 'unexpected QA container'
[[ "${UIM_QA_SECRET_DIR:-}" == "$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111" ]] || fail 'unexpected private QA directory'
[[ -d "$UIM_QA_SECRET_DIR" && ! -L "$UIM_QA_SECRET_DIR" ]] || fail 'private QA directory is missing or symlinked'
[[ "$(stat -c %a "$UIM_QA_SECRET_DIR")" == 700 && "$(stat -c %u "$UIM_QA_SECRET_DIR")" == "$(id -u)" ]] || fail 'private QA directory ownership/mode mismatch'

HANDOFF="$UIM_QA_SECRET_DIR/credentials.env"
[[ -f "$HANDOFF" && ! -L "$HANDOFF" ]] || fail 'private handoff is missing or symlinked'
[[ "$(stat -c %a "$HANDOFF")" == 600 && "$(stat -c %u "$HANDOFF")" == "$(id -u)" ]] || fail 'private handoff ownership/mode mismatch'

set -a
. "$HANDOFF"
set +a
[[ "${DB_HOST:-}" == 127.0.0.1 ]] || fail 'existing DB_HOST must be loopback'
[[ "${DB_PORT:-}" == 3316 ]] || fail 'existing DB_PORT must be 3316'
[[ "${UIM_QA_EXPECTED_PORT:-}" == 3316 ]] || fail 'existing expected QA port must be 3316'
[[ -z "${UIM_QA_PORT:-}" || "${UIM_QA_PORT}" == 3316 ]] || fail 'existing configured QA port conflicts with 3316'
UIM_QA_PORT=3316
UIM_QA_BROWSER_WRITE_DB=test_uim_qa3316_browser_write
BROWSER_DB_HOST=127.0.0.1
BROWSER_DB_PORT=3316
BROWSER_DB_DATABASE="$UIM_QA_BROWSER_WRITE_DB"
BROWSER_DB_USERNAME=uim_qa_browser_write

if [[ -z "${UIM_QA_INSTANCE_LOCK_FD:-}" ]]; then
    exec /usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" acquire exclusive 3316 -- /bin/bash "$ROOT/scripts/qa/recover-browser-write.sh"
fi
/usr/bin/python3 -I "$ROOT/scripts/qa/qa-instance-lock.py" verify exclusive 3316 || fail 'exclusive QA instance lock is required'

container_id="$(docker inspect --format '{{.Id}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'QA container not found'
[[ "$container_id" == 812961ac3191b18beda66f991d1f1089275daf7cb32d800927d97c6514595981 ]] || fail 'QA container identity mismatch'
[[ "$(docker inspect --format '{{.State.Status}}' "$UIM_QA_CONTAINER")" == running ]] || fail 'QA container is not running'
[[ "$(docker inspect --format '{{.Config.Image}}' "$UIM_QA_CONTAINER")" == 'mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff' ]] || fail 'QA image identity mismatch'
[[ "$(docker port "$UIM_QA_CONTAINER" 3306/tcp)" == '127.0.0.1:3316' ]] || fail 'QA loopback publication mismatch'
[[ "$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{.Name}}{{end}}{{end}}' "$UIM_QA_CONTAINER")" == uim-mysql-qa-3316-20261111-data ]] || fail 'QA volume identity mismatch'

network_id="$(docker network inspect --format '{{.Id}}' uim-mysql-qa-3316-20261111-net 2>/dev/null)" || fail 'QA network missing'
attached="$(docker inspect --format '{{range $name, $net := .NetworkSettings.Networks}}{{$name}}={{$net.NetworkID}} {{end}}' "$UIM_QA_CONTAINER")"
[[ "$attached" == "uim-mysql-qa-3316-20261111-net=$network_id " ]] || fail 'QA container network attachment mismatch'
members="$(docker network inspect --format '{{range $id, $member := .Containers}}{{$id}} {{end}}' uim-mysql-qa-3316-20261111-net)"
[[ "$members" == "$container_id " ]] || fail 'QA network has unexpected members'

root_query() {
    docker exec "$UIM_QA_CONTAINER" sh -ec 'test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot --connect-timeout=3 --batch --raw --skip-column-names -e "$1"' sh "$1"
}

identity="$(root_query "SELECT VERSION(), @@server_uuid;")" || fail 'root identity query failed'
[[ "$identity" == $'8.0.45\tce0ac410-ddaf-11f1-b0a3-d6b545af897c' ]] || fail 'QA server identity mismatch'
schema_count="$(root_query "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='${UIM_QA_BROWSER_WRITE_DB}';")" || fail 'schema query failed'
[[ "$schema_count" == 1 ]] || fail 'browser-write schema missing'
account_count="$(root_query "SELECT COUNT(*) FROM mysql.user WHERE User='uim_qa_browser_write' AND Host='%';")" || fail 'account query failed'
new_password="$(openssl rand -hex 32)" || fail 'secure password generation failed'
if [[ "$account_count" == 1 ]]; then
    grants="$(root_query "SHOW GRANTS FOR 'uim_qa_browser_write'@'%';")" || fail 'grant query failed'
    grep -Fq 'GRANT USAGE ON *.* TO' <<< "$grants" || fail 'browser-write USAGE grant missing'
    grep -Fq 'GRANT ALL PRIVILEGES ON `test_uim_qa3316_browser_write`.* TO' <<< "$grants" || fail 'browser-write schema grant missing'
    [[ "$(grep -Fc 'GRANT ' <<< "$grants")" == 2 ]] || fail 'browser-write account has unexpected grants'
elif [[ "$account_count" == 0 ]]; then
    account_state=missing
else
    fail 'duplicate browser-write account rows detected'
fi

backup="$UIM_QA_SECRET_DIR/credentials.env.recovery-backup-$(date +%Y%m%d%H%M%S)-$$"
[[ ! -e "$backup" && ! -L "$backup" ]] || fail 'recovery backup destination already exists'
ln -- "$HANDOFF" "$backup" || fail 'could not preserve handoff backup'
chmod 600 "$backup"

tmp="$(mktemp "$UIM_QA_SECRET_DIR/.credentials.env.recovery.XXXXXX")" || fail 'could not create private temporary handoff'
cleanup() { rm -f -- "$tmp"; }
trap cleanup EXIT
cp --preserve=mode,ownership "$HANDOFF" "$tmp" || fail 'could not stage handoff atomically'
cat >> "$tmp" <<EOF

# Browser-write recovery overlay; generated by recover-browser-write.sh.
BROWSER_DB_HOST=127.0.0.1
BROWSER_DB_PORT=3316
BROWSER_DB_DATABASE=test_uim_qa3316_browser_write
BROWSER_DB_USERNAME=uim_qa_browser_write
BROWSER_DB_PASSWORD=$new_password
UIM_QA_BROWSER_WRITE_DB=test_uim_qa3316_browser_write
UIM_QA_BROWSER_WRITE_USERNAME=uim_qa_browser_write
UIM_QA_BROWSER_WRITE_PASSWORD=$new_password
UIM_QA_PORT=3316
EOF
chmod 600 "$tmp"
mv -f -- "$tmp" "$HANDOFF" || fail 'atomic handoff replacement failed'
trap - EXIT

if [[ "${account_state:-existing}" == missing ]]; then
    root_query "CREATE USER 'uim_qa_browser_write'@'%' IDENTIFIED BY '$new_password'; GRANT USAGE ON *.* TO 'uim_qa_browser_write'@'%'; GRANT ALL PRIVILEGES ON \`test_uim_qa3316_browser_write\`.* TO 'uim_qa_browser_write'@'%';" >/dev/null
else
    root_query "ALTER USER 'uim_qa_browser_write'@'%' IDENTIFIED BY '$new_password';" >/dev/null
fi || {
    mv -f -- "$backup" "$HANDOFF"
    chmod 600 "$HANDOFF"
    fail 'account rotation failed; previous handoff restored'
}

export UIM_QA_PORT=3316
export UIM_QA_BROWSER_WRITE_DB=test_uim_qa3316_browser_write
export BROWSER_DB_HOST=127.0.0.1 BROWSER_DB_PORT=3316
export BROWSER_DB_DATABASE=test_uim_qa3316_browser_write BROWSER_DB_USERNAME=uim_qa_browser_write BROWSER_DB_PASSWORD="$new_password"
export DB_HOST=127.0.0.1 DB_PORT=3316
export DB_DATABASE=test_uim_qa3316_browser_write DB_USERNAME=uim_qa_browser_write DB_PASSWORD="$new_password"
export UIM_QA_EXPECTED_CURRENT_USER='uim_qa_browser_write@%'
export UIM_TEST_DISPOSABLE_DB="$BROWSER_DB_DATABASE"
# preflight's browser-write role gate is also used by fixture preparation; this
# recovery performs no seed/reset and sets the flag only for the identity check.
export UIM_QA_ALLOW_BROWSER_FIXTURES=1
scripts/qa/preflight.sh
printf '%s\n' 'PASS: browser-write credential recovery and preflight completed; secrets omitted.'
