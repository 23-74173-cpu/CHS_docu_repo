#!/usr/bin/env bash
set -euo pipefail

fail() { printf 'Refusing UIM QA provisioning: %s\n' "$1" >&2; exit 2; }
repo="$(cd "$(dirname "$0")/../.." && pwd)"
mode="${1:-create}"
[[ "$mode" == create || "$mode" == --resume ]] || fail 'supported modes are create and --resume'
[[ "${UIM_QA_ALLOW_PROVISION:-}" == 1 ]] || fail 'UIM_QA_ALLOW_PROVISION=1 is required'
[[ "${UIM_QA_CONTAINER:-}" =~ ^uim-mysql-[a-z0-9-]+$ ]] || fail 'explicit container name required'
[[ "${UIM_QA_VOLUME:-}" =~ ^uim-mysql-[a-z0-9-]+-data$ ]] || fail 'explicit volume name required'
[[ "${UIM_QA_NETWORK:-}" =~ ^uim-mysql-[a-z0-9-]+-net$ ]] || fail 'explicit dedicated network name required'
# The digest must be independently verified by the owner; none is assumed here.
[[ "${UIM_QA_IMAGE:-}" =~ ^mysql:8\.0\.45@sha256:[0-9a-f]{64}$ ]] || fail 'explicit digest-pinned mysql:8.0.45 image required'
[[ "${UIM_QA_PORT:-}" =~ ^[1-9][0-9]{0,4}$ ]] && (( UIM_QA_PORT <= 65535 )) || fail 'explicit host port required'
[[ "${UIM_QA_PHPUNIT_DB:-}" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'invalid PHPUnit schema'
[[ "${UIM_QA_BROWSER_DB:-}" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'invalid browser schema'
[[ "${UIM_QA_BROWSER_WRITE_DB:-}" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'invalid browser-write schema'
[[ "$UIM_QA_PHPUNIT_DB" != "$UIM_QA_BROWSER_DB" \
    && "$UIM_QA_PHPUNIT_DB" != "$UIM_QA_BROWSER_WRITE_DB" \
    && "$UIM_QA_BROWSER_DB" != "$UIM_QA_BROWSER_WRITE_DB" ]] || fail 'schemas must be distinct'
for schema in "$UIM_QA_PHPUNIT_DB" "$UIM_QA_BROWSER_DB" "$UIM_QA_BROWSER_WRITE_DB"; do
  [[ "$schema" != chs_uim && "$schema" != chs_uim_test ]] || fail 'protected schema rejected'
done
[[ "${UIM_QA_SECRET_DIR:-}" = /* ]] || fail 'absolute private secret directory required'
[[ "${UIM_QA_SECRET_DIR}" != "$repo"* ]] || fail 'secret directory must be outside repository'
command -v docker >/dev/null || fail 'docker is required'
command -v openssl >/dev/null || fail 'openssl is required'

# Instance-wide coordination (F2-03/R3-04): provisioning creates the database, schemas and
# accounts, so it holds the target instance's lock exclusively for the whole window. A
# conflicting runner or another provisioning step refuses; the lock file is never removed
# and no shared holder may exist while this runs.
if [[ -z "${UIM_QA_INSTANCE_LOCK_FD:-}" ]]; then
    exec /usr/bin/python3 -I "$repo/scripts/qa/qa-instance-lock.py" acquire exclusive "$UIM_QA_PORT" -- /bin/bash "$repo/scripts/qa/provision.sh" "$@"
fi
/usr/bin/python3 -I "$repo/scripts/qa/qa-instance-lock.py" verify exclusive "$UIM_QA_PORT" || fail 'instance-wide QA lock is not held in exclusive mode'

secret_file="$UIM_QA_SECRET_DIR/mysql-root-password"
handoff_file="$UIM_QA_SECRET_DIR/credentials.env"
pending_file="$UIM_QA_SECRET_DIR/credentials.env.pending"
provision_sql="$UIM_QA_SECRET_DIR/provision.sql"

# Root access reads the mounted secret inside the container, so the password never
# appears in host argv or in the Docker exec configuration. Same pattern as --resume.
root_sh='test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot "$@"'

# Any existing container (running or stopped) reserving the host port on any address,
# or any host TCP listener on it, refuses. Unanswerable checks refuse too.
refuse_port_conflicts() {
  local ids_text id bindings listeners status=0
  local -a ids=()
  ids_text="$(docker ps -aq --no-trunc)" || fail 'unable to list containers for the port-conflict check'
  if [[ -n "$ids_text" ]]; then
    mapfile -t ids <<< "$ids_text"
    for id in "${ids[@]}"; do
      [[ "$id" =~ ^[0-9a-f]{64}$ ]] || fail 'unexpected container listing during the port-conflict check'
    done
    bindings="$(docker inspect --format '{{json .HostConfig.PortBindings}} {{json .NetworkSettings.Ports}}' "${ids[@]}")" \
      || fail 'unable to inspect existing port reservations'
    [[ "$bindings" != *"\"HostPort\":\"$UIM_QA_PORT\""* ]] || fail 'host port is reserved by an existing container'
  fi
  listeners="$(ss -Hltn)" || fail 'unable to list host TCP listeners'
  awk -v suffix=":$UIM_QA_PORT" 'substr($4, length($4) - length(suffix) + 1) == suffix { found = 1 } END { exit !found }' \
    <<< "$listeners" || status=$?
  (( status != 0 )) || fail 'host port already has a listener'
  (( status == 1 )) || fail 'unable to evaluate host TCP listeners'
}

# The container must be attached only to the dedicated local bridge, and be its sole member.
verify_network() {
  local container_id="$1" network_id attached properties members
  network_id="$(docker network inspect --format '{{.Id}}' "$UIM_QA_NETWORK" 2>/dev/null)" || fail 'dedicated QA network not found'
  [[ "$network_id" =~ ^[0-9a-f]{64}$ ]] || fail 'dedicated QA network identity is malformed'
  properties="$(docker network inspect --format '{{.Driver}} {{.Internal}} {{.Scope}}' "$UIM_QA_NETWORK" 2>/dev/null)" \
    || fail 'unable to verify dedicated QA network properties'
  [[ "$properties" == 'bridge false local' ]] || fail 'dedicated QA network is not a local bridge'
  attached="$(docker inspect --format '{{range $name, $net := .NetworkSettings.Networks}}{{$name}}={{$net.NetworkID}} {{end}}' "$UIM_QA_CONTAINER" 2>/dev/null)" \
    || fail 'unable to verify QA network attachment'
  [[ "$attached" == "$UIM_QA_NETWORK=$network_id " ]] || fail 'QA container is not attached solely to its dedicated network'
  members="$(docker network inspect --format '{{range $id, $member := .Containers}}{{$id}} {{end}}' "$UIM_QA_NETWORK" 2>/dev/null)" \
    || fail 'unable to verify dedicated QA network members'
  [[ "$members" == "$container_id " ]] || fail 'dedicated QA network has unexpected members'
}

resume_partial_provision() {
  [[ "${UIM_QA_ALLOW_RESUME:-}" == 1 ]] || fail 'UIM_QA_ALLOW_RESUME=1 is required for --resume'
  [[ -n "${UIM_QA_EXPECTED_CONTAINER_ID:-}" ]] || fail 'exact expected container ID is required for --resume'
  [[ -d "$UIM_QA_SECRET_DIR" && ! -L "$UIM_QA_SECRET_DIR" ]] || fail 'private secret directory missing or unsafe'
  [[ "$(stat -c %a "$UIM_QA_SECRET_DIR")" == 700 && "$(stat -c %u "$UIM_QA_SECRET_DIR")" == "$(id -u)" ]] || fail 'private secret directory ownership/mode mismatch'
  [[ -f "$secret_file" && ! -L "$secret_file" ]] || fail 'private root-password file missing or unsafe'
  [[ "$(stat -c %a "$secret_file")" == 600 && "$(stat -c %u "$secret_file")" == "$(id -u)" ]] || fail 'private root-password file ownership/mode mismatch'
  [[ ! -e "$pending_file" && ! -L "$pending_file" ]] || fail 'pending credential handoff exists; refusing to overwrite partial recovery state'
  [[ ! -e "$provision_sql" && ! -L "$provision_sql" ]] || fail 'pending SQL file exists; refusing to overwrite partial recovery state'

  local actual_id actual_image running actual_volume secret_mount actual_memory actual_cpus actual_pids port_binding root_query identity version server_uuid existing_schemas existing_users
  actual_id="$(docker inspect --format '{{.Id}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'authorized new QA container not found'
  [[ "$actual_id" == "$UIM_QA_EXPECTED_CONTAINER_ID" ]] || fail 'new QA container identity mismatch'
  actual_image="$(docker inspect --format '{{.Config.Image}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'unable to verify new QA image'
  [[ "$actual_image" == "$UIM_QA_IMAGE" ]] || fail 'new QA image mismatch'
  running="$(docker inspect --format '{{.State.Running}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'unable to verify new QA container state'
  [[ "$running" == true ]] || fail 'new QA container is not running'
  verify_network "$actual_id"
  actual_volume="$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{.Name}}{{end}}{{end}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'unable to verify new QA data volume'
  [[ "$actual_volume" == "$UIM_QA_VOLUME" ]] || fail 'new QA data volume identity mismatch'
  secret_mount="$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/run/secrets/mysql_root_password"}}{{.Source}}:{{.RW}}{{end}}{{end}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'unable to verify root-secret mount'
  [[ "$secret_mount" == "$secret_file:false" ]] || fail 'new QA root-secret mount mismatch'
  docker volume inspect "$UIM_QA_VOLUME" >/dev/null 2>&1 || fail 'new QA volume not found'
  port_binding="$(docker port "$UIM_QA_CONTAINER" 3306/tcp 2>/dev/null)" || fail 'unable to verify new QA port binding'
  [[ "$port_binding" == "127.0.0.1:$UIM_QA_PORT" ]] || fail 'new QA port is not bound exclusively to the approved loopback port'
  actual_memory="$(docker inspect --format '{{.HostConfig.Memory}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'unable to verify new QA memory limit'
  actual_cpus="$(docker inspect --format '{{.HostConfig.NanoCpus}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'unable to verify new QA CPU limit'
  actual_pids="$(docker inspect --format '{{.HostConfig.PidsLimit}}' "$UIM_QA_CONTAINER" 2>/dev/null)" || fail 'unable to verify new QA process limit'
  [[ "$actual_memory" == 805306368 && "$actual_cpus" == 1000000000 && "$actual_pids" == 256 ]] || fail 'new QA resource limits mismatch'

  if [[ -e "$handoff_file" || -L "$handoff_file" ]]; then
    [[ -f "$handoff_file" && ! -L "$handoff_file" \
        && "$(stat -c %a "$handoff_file")" == 600 \
        && "$(stat -c %u "$handoff_file")" == "$(id -u)" ]] || fail 'existing handoff is unsafe'
    printf '%s\n' 'Existing private handoff found; no changes made. Run guarded preflight.'
    return 0
  fi

  # Do not attempt credentials until the official MySQL initializer is done.
  docker logs "$UIM_QA_CONTAINER" 2>&1 | grep -Fq 'MySQL init process done' || fail 'MySQL initialization completion marker missing'

  root_query="SELECT VERSION(), @@server_uuid, (SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name NOT IN ('information_schema','mysql','performance_schema','sys')), (SELECT COUNT(*) FROM mysql.user WHERE User NOT IN ('root','mysql.infoschema','mysql.session','mysql.sys'))"
  identity="$(docker exec "$UIM_QA_CONTAINER" sh -ec 'test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot --connect-timeout=3 -Nse "$1"' sh "$root_query" 2>/dev/null)" \
    || fail 'Single authenticated root identity check failed; no schema/account SQL was attempted'
  read -r version server_uuid existing_schemas existing_users <<< "$identity"
  [[ "$version" == '8.0.45' && "$server_uuid" =~ ^[0-9a-fA-F-]{36}$ ]] || fail 'new QA MySQL identity/version mismatch'
  [[ "$existing_schemas" == 0 && "$existing_users" == 0 ]] || fail 'unexpected schema/account state; refusing to alter it'

  umask 077
  local phpunit_entropy browser_entropy browser_write_entropy uat_entropy
  local phpunit_password browser_password browser_write_password uat_password
  phpunit_entropy="$(openssl rand -hex 32)"
  browser_entropy="$(openssl rand -hex 32)"
  browser_write_entropy="$(openssl rand -hex 32)"
  uat_entropy="$(openssl rand -hex 32)"
  phpunit_password="${phpunit_entropy:0:32}"
  browser_password="${browser_entropy:0:32}"
  browser_write_password="${browser_write_entropy:0:32}"
  uat_password="${uat_entropy:0:32}"

  cat > "$pending_file" <<EOF
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=$UIM_QA_PORT
UIM_QA_EXPECTED_PORT=$UIM_QA_PORT
UIM_QA_CONTAINER=$UIM_QA_CONTAINER
UIM_QA_VOLUME=$UIM_QA_VOLUME
UIM_QA_NETWORK=$UIM_QA_NETWORK
UIM_QA_IMAGE=$UIM_QA_IMAGE
UIM_QA_SERVER_UUID=$server_uuid
UIM_QA_MYSQL_VERSION=$version
UIM_QA_PHPUNIT_DB=$UIM_QA_PHPUNIT_DB
UIM_QA_BROWSER_DB=$UIM_QA_BROWSER_DB
UIM_QA_BROWSER_WRITE_DB=$UIM_QA_BROWSER_WRITE_DB
UIM_QA_PHPUNIT_USERNAME=uim_qa_phpunit
UIM_QA_BROWSER_USERNAME=uim_qa_browser
UIM_QA_BROWSER_WRITE_USERNAME=uim_qa_browser_write
UIM_QA_PHPUNIT_PASSWORD=$phpunit_password
UIM_QA_BROWSER_PASSWORD=$browser_password
UIM_QA_BROWSER_WRITE_PASSWORD=$browser_write_password
UAT_PASSWORD=$uat_password
UIM_QA_SEED_PASSWORD=$uat_password
EOF
  chmod 600 "$pending_file"
  cat > "$provision_sql" <<SQL
CREATE DATABASE \`$UIM_QA_PHPUNIT_DB\`;
CREATE DATABASE \`$UIM_QA_BROWSER_DB\`;
CREATE DATABASE \`$UIM_QA_BROWSER_WRITE_DB\`;
CREATE USER 'uim_qa_phpunit'@'%' IDENTIFIED BY '$phpunit_password';
CREATE USER 'uim_qa_browser'@'%' IDENTIFIED BY '$browser_password';
CREATE USER 'uim_qa_browser_write'@'%' IDENTIFIED BY '$browser_write_password';
GRANT ALL PRIVILEGES ON \`$UIM_QA_PHPUNIT_DB\`.* TO 'uim_qa_phpunit'@'%';
GRANT ALL PRIVILEGES ON \`$UIM_QA_BROWSER_DB\`.* TO 'uim_qa_browser'@'%';
GRANT ALL PRIVILEGES ON \`$UIM_QA_BROWSER_WRITE_DB\`.* TO 'uim_qa_browser_write'@'%';
FLUSH PRIVILEGES;
SQL
  chmod 600 "$provision_sql"

  if ! docker exec -i "$UIM_QA_CONTAINER" sh -ec 'test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot' \
    < "$provision_sql" >/dev/null 2>&1; then
    rm -f -- "$provision_sql"
    fail 'SQL setup failed; private pending handoff retained; inspect state with QA-owner authorization before retry'
  fi
  rm -f -- "$provision_sql"
  ln -- "$pending_file" "$handoff_file" || fail 'private handoff appeared during provisioning; refusing overwrite'
  rm -f -- "$pending_file"
  chmod 600 "$handoff_file"
  printf '%s\n' 'Resumed the exact authorized QA container; private handoff created. Run preflight for each role.'
}

if [[ "$mode" == --resume ]]; then
  resume_partial_provision
  exit 0
fi

docker volume inspect "$UIM_QA_VOLUME" >/dev/null 2>&1 && fail 'volume already exists'
docker ps -a --format '{{.Names}}' | grep -Fxq "$UIM_QA_CONTAINER" && fail 'container already exists'
docker network inspect "$UIM_QA_NETWORK" >/dev/null 2>&1 && fail 'network already exists'
refuse_port_conflicts

mkdir -p "$UIM_QA_SECRET_DIR"
chmod 700 "$UIM_QA_SECRET_DIR"
[[ ! -e "$secret_file" && ! -e "$handoff_file" ]] || fail 'private credential paths already exist'
umask 077
root_entropy="$(openssl rand -hex 32)"
phpunit_entropy="$(openssl rand -hex 32)"
browser_entropy="$(openssl rand -hex 32)"
browser_write_entropy="$(openssl rand -hex 32)"
root_password="${root_entropy:0:40}"
phpunit_password="${phpunit_entropy:0:32}"
browser_password="${browser_entropy:0:32}"
browser_write_password="${browser_write_entropy:0:32}"
printf '%s\n' "$root_password" > "$secret_file"
chmod 600 "$secret_file"
cleanup() { rm -f "$UIM_QA_SECRET_DIR/provision.sql"; }
trap cleanup EXIT

docker volume create "$UIM_QA_VOLUME" >/dev/null
docker network create --driver bridge "$UIM_QA_NETWORK" >/dev/null
container_id="$(docker run -d --name "$UIM_QA_CONTAINER" \
  --network "$UIM_QA_NETWORK" \
  -p "127.0.0.1:${UIM_QA_PORT}:3306" \
  --memory=768m --memory-swap=768m --cpus=1 --pids-limit=256 \
  -v "$UIM_QA_VOLUME:/var/lib/mysql" \
  -v "$secret_file:/run/secrets/mysql_root_password:ro" \
  -e MYSQL_ROOT_PASSWORD_FILE=/run/secrets/mysql_root_password \
  "$UIM_QA_IMAGE")"
[[ "$container_id" =~ ^[0-9a-f]{64}$ ]] || fail 'unexpected container identity from docker run; inspect with QA-owner authorization, then use --resume'
[[ "$(docker port "$UIM_QA_CONTAINER" 3306/tcp 2>/dev/null)" == "127.0.0.1:$UIM_QA_PORT" ]] \
  || fail 'new QA port is not bound exclusively to the approved loopback port; use --resume only after QA-owner review'
verify_network "$container_id"

ready=0
for _ in $(seq 1 60); do
    # The temporary MySQL initializer can answer ping before its root account
    # is finalized. Wait for its completion marker without retrying credentials.
    if docker logs "$UIM_QA_CONTAINER" 2>&1 \
      | grep -Fq 'MySQL init process done'; then
        ready=1
        break
    fi
    sleep 2
done
[[ "$ready" == 1 ]] || fail 'MySQL did not become ready'

# Authenticate exactly once after initialization, before any application DDL.
docker exec "$UIM_QA_CONTAINER" sh -ec "$root_sh" sh --connect-timeout=2 -Nse 'SELECT 1' >/dev/null 2>&1 \
  || fail 'MySQL root authentication failed after initialization'

cat > "$UIM_QA_SECRET_DIR/provision.sql" <<SQL
CREATE DATABASE \`$UIM_QA_PHPUNIT_DB\`;
CREATE DATABASE \`$UIM_QA_BROWSER_DB\`;
CREATE DATABASE \`$UIM_QA_BROWSER_WRITE_DB\`;
CREATE USER 'uim_qa_phpunit'@'%' IDENTIFIED BY '$phpunit_password';
CREATE USER 'uim_qa_browser'@'%' IDENTIFIED BY '$browser_password';
CREATE USER 'uim_qa_browser_write'@'%' IDENTIFIED BY '$browser_write_password';
GRANT ALL PRIVILEGES ON \`$UIM_QA_PHPUNIT_DB\`.* TO 'uim_qa_phpunit'@'%';
GRANT ALL PRIVILEGES ON \`$UIM_QA_BROWSER_DB\`.* TO 'uim_qa_browser'@'%';
GRANT ALL PRIVILEGES ON \`$UIM_QA_BROWSER_WRITE_DB\`.* TO 'uim_qa_browser_write'@'%';
FLUSH PRIVILEGES;
SQL
chmod 600 "$UIM_QA_SECRET_DIR/provision.sql"
docker exec -i "$UIM_QA_CONTAINER" sh -ec "$root_sh" sh < "$UIM_QA_SECRET_DIR/provision.sql" >/dev/null
rm -f "$UIM_QA_SECRET_DIR/provision.sql"

uuid="$(docker exec "$UIM_QA_CONTAINER" sh -ec "$root_sh" sh -N -B -e 'SELECT @@server_uuid')"
version="$(docker exec "$UIM_QA_CONTAINER" sh -ec "$root_sh" sh -N -B -e 'SELECT VERSION()')"
[[ "$version" == '8.0.45' && "$uuid" =~ ^[0-9a-fA-F-]{36}$ ]] || fail 'new QA MySQL identity/version mismatch'
cat > "$handoff_file" <<EOF
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=$UIM_QA_PORT
UIM_QA_EXPECTED_PORT=$UIM_QA_PORT
UIM_QA_CONTAINER=$UIM_QA_CONTAINER
UIM_QA_VOLUME=$UIM_QA_VOLUME
UIM_QA_NETWORK=$UIM_QA_NETWORK
UIM_QA_IMAGE=$UIM_QA_IMAGE
UIM_QA_SERVER_UUID=$uuid
UIM_QA_MYSQL_VERSION=$version
UIM_QA_PHPUNIT_DB=$UIM_QA_PHPUNIT_DB
UIM_QA_BROWSER_DB=$UIM_QA_BROWSER_DB
UIM_QA_BROWSER_WRITE_DB=$UIM_QA_BROWSER_WRITE_DB
UIM_QA_PHPUNIT_USERNAME=uim_qa_phpunit
UIM_QA_BROWSER_USERNAME=uim_qa_browser
UIM_QA_BROWSER_WRITE_USERNAME=uim_qa_browser_write
UIM_QA_PHPUNIT_PASSWORD=$phpunit_password
UIM_QA_BROWSER_PASSWORD=$browser_password
UIM_QA_BROWSER_WRITE_PASSWORD=$browser_write_password
EOF
chmod 600 "$handoff_file"

printf 'Provisioned UIM QA resources: container=%s volume=%s network=%s port=127.0.0.1:%s schemas=%s,%s,%s credentials=%s\n' \
  "$UIM_QA_CONTAINER" "$UIM_QA_VOLUME" "$UIM_QA_NETWORK" "$UIM_QA_PORT" "$UIM_QA_PHPUNIT_DB" "$UIM_QA_BROWSER_DB" "$UIM_QA_BROWSER_WRITE_DB" "$handoff_file"
