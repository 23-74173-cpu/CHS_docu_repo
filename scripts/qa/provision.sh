#!/usr/bin/env bash
set -euo pipefail

fail() { printf 'Refusing UIM QA provisioning: %s\n' "$1" >&2; exit 2; }
repo="$(cd "$(dirname "$0")/../.." && pwd)"
[[ "${UIM_QA_ALLOW_PROVISION:-}" == 1 ]] || fail 'UIM_QA_ALLOW_PROVISION=1 is required'
[[ "${UIM_QA_CONTAINER:-}" =~ ^uim-mysql-[a-z0-9-]+$ ]] || fail 'explicit container name required'
[[ "${UIM_QA_VOLUME:-}" =~ ^uim-mysql-[a-z0-9-]+-data$ ]] || fail 'explicit volume name required'
[[ "${UIM_QA_PORT:-}" =~ ^[0-9]+$ ]] || fail 'explicit host port required'
[[ "${UIM_QA_PHPUNIT_DB:-}" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'invalid PHPUnit schema'
[[ "${UIM_QA_BROWSER_DB:-}" =~ ^test_uim_[a-z0-9_]{1,48}$ ]] || fail 'invalid browser schema'
[[ "$UIM_QA_PHPUNIT_DB" != "$UIM_QA_BROWSER_DB" ]] || fail 'schemas must be distinct'
[[ "$UIM_QA_PHPUNIT_DB" != chs_uim && "$UIM_QA_PHPUNIT_DB" != chs_uim_test && "$UIM_QA_BROWSER_DB" != chs_uim && "$UIM_QA_BROWSER_DB" != chs_uim_test ]] || fail 'protected schema rejected'
[[ "${UIM_QA_SECRET_DIR:-}" = /* ]] || fail 'absolute private secret directory required'
[[ "${UIM_QA_SECRET_DIR}" != "$repo"* ]] || fail 'secret directory must be outside repository'
command -v docker >/dev/null || fail 'docker is required'
command -v openssl >/dev/null || fail 'openssl is required'

docker volume inspect "$UIM_QA_VOLUME" >/dev/null 2>&1 && fail 'volume already exists'
docker ps -a --format '{{.Names}}' | grep -Fxq "$UIM_QA_CONTAINER" && fail 'container already exists'
docker ps --format '{{.Ports}}' | grep -Fq "127.0.0.1:${UIM_QA_PORT}->" && fail 'host port is already in use'

mkdir -p "$UIM_QA_SECRET_DIR"
chmod 700 "$UIM_QA_SECRET_DIR"
secret_file="$UIM_QA_SECRET_DIR/mysql-root-password"
handoff_file="$UIM_QA_SECRET_DIR/credentials.env"
[[ ! -e "$secret_file" && ! -e "$handoff_file" ]] || fail 'private credential paths already exist'
umask 077
root_entropy="$(openssl rand -hex 32)"
phpunit_entropy="$(openssl rand -hex 32)"
browser_entropy="$(openssl rand -hex 32)"
root_password="${root_entropy:0:40}"
phpunit_password="${phpunit_entropy:0:32}"
browser_password="${browser_entropy:0:32}"
printf '%s\n' "$root_password" > "$secret_file"
chmod 600 "$secret_file"
cleanup() { rm -f "$UIM_QA_SECRET_DIR/provision.sql"; }
trap cleanup EXIT

docker volume create "$UIM_QA_VOLUME" >/dev/null
docker run -d --name "$UIM_QA_CONTAINER" \
  -p "127.0.0.1:${UIM_QA_PORT}:3306" \
  -v "$UIM_QA_VOLUME:/var/lib/mysql" \
  -v "$secret_file:/run/secrets/mysql_root_password:ro" \
  -e MYSQL_ROOT_PASSWORD_FILE=/run/secrets/mysql_root_password \
  mysql:8.0.45 >/dev/null

ready=0
for _ in $(seq 1 60); do
    if docker exec -e MYSQL_PWD="$root_password" "$UIM_QA_CONTAINER" mysqladmin ping -uroot --silent >/dev/null 2>&1; then
        ready=1
        break
    fi
    sleep 2
done
[[ "$ready" == 1 ]] || fail 'MySQL did not become ready'

cat > "$UIM_QA_SECRET_DIR/provision.sql" <<SQL
CREATE DATABASE \`$UIM_QA_PHPUNIT_DB\`;
CREATE DATABASE \`$UIM_QA_BROWSER_DB\`;
CREATE USER 'uim_qa_phpunit'@'%' IDENTIFIED BY '$phpunit_password';
CREATE USER 'uim_qa_browser'@'%' IDENTIFIED BY '$browser_password';
GRANT ALL PRIVILEGES ON \`$UIM_QA_PHPUNIT_DB\`.* TO 'uim_qa_phpunit'@'%';
GRANT ALL PRIVILEGES ON \`$UIM_QA_BROWSER_DB\`.* TO 'uim_qa_browser'@'%';
FLUSH PRIVILEGES;
SQL
chmod 600 "$UIM_QA_SECRET_DIR/provision.sql"
docker exec -i -e MYSQL_PWD="$root_password" "$UIM_QA_CONTAINER" mysql -uroot < "$UIM_QA_SECRET_DIR/provision.sql" >/dev/null
rm -f "$UIM_QA_SECRET_DIR/provision.sql"

uuid="$(docker exec -e MYSQL_PWD="$root_password" "$UIM_QA_CONTAINER" mysql -N -B -uroot -e 'SELECT @@server_uuid')"
version="$(docker exec -e MYSQL_PWD="$root_password" "$UIM_QA_CONTAINER" mysql -N -B -uroot -e 'SELECT VERSION()')"
cat > "$handoff_file" <<EOF
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=$UIM_QA_PORT
UIM_QA_EXPECTED_PORT=$UIM_QA_PORT
UIM_QA_CONTAINER=$UIM_QA_CONTAINER
UIM_QA_VOLUME=$UIM_QA_VOLUME
UIM_QA_SERVER_UUID=$uuid
UIM_QA_MYSQL_VERSION=$version
UIM_QA_PHPUNIT_DB=$UIM_QA_PHPUNIT_DB
UIM_QA_BROWSER_DB=$UIM_QA_BROWSER_DB
UIM_QA_PHPUNIT_USERNAME=uim_qa_phpunit
UIM_QA_BROWSER_USERNAME=uim_qa_browser
UIM_QA_PHPUNIT_PASSWORD=$phpunit_password
UIM_QA_BROWSER_PASSWORD=$browser_password
EOF
chmod 600 "$handoff_file"

printf 'Provisioned UIM QA resources: container=%s volume=%s port=127.0.0.1:%s schemas=%s,%s credentials=%s\n' \
  "$UIM_QA_CONTAINER" "$UIM_QA_VOLUME" "$UIM_QA_PORT" "$UIM_QA_PHPUNIT_DB" "$UIM_QA_BROWSER_DB" "$handoff_file"
