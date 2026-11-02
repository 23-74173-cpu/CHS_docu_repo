#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
WORK="$(mktemp -d /tmp/opencode/uim-provision-contract.XXXXXXXX)"
trap 'rm -rf -- "$WORK"' EXIT
mkdir -m 700 "$WORK/bin" "$WORK/private"

cat > "$WORK/bin/docker" <<'FAKE_DOCKER'
#!/usr/bin/env bash
set -Eeuo pipefail
printf '%s %s\n' "${1:-}" "${2:-}" >> "$PROVISION_TEST_DOCKER_CALLS"

case "${1:-}" in
  volume)
    case "${2:-}" in
      inspect)
        if [[ "${PROVISION_TEST_MODE:-create}" == resume ]]; then
          exit 0
        fi
        exit 1
        ;;
      create) exit 0 ;;
    esac
    ;;
  ps)
    exit 0
    ;;
  run)
    printf '%s\n' "$@" > "$PROVISION_TEST_DOCKER_RUN"
    printf '%s\n' 'synthetic-container-id'
    exit 0
    ;;
  logs)
    polls=0
    if test -f "$PROVISION_TEST_LOG_POLLS"; then
      polls="$(cat "$PROVISION_TEST_LOG_POLLS")"
    fi
    polls=$((polls + 1))
    printf '%s\n' "$polls" > "$PROVISION_TEST_LOG_POLLS"
    if (( polls == 1 )); then
      printf '%s\n' 'mysqld: ready for connections'
    else
      printf '%s\n' 'MySQL init process done' >> "$PROVISION_TEST_DOCKER_CALLS"
      printf '%s\n' 'MySQL init process done; ready for start up'
    fi
    exit 0
    ;;
  inspect)
    case "${3:-}" in
      '{{.Id}}') printf '%s\n' 'synthetic-container-id' ;;
      '{{.Config.Image}}') printf '%s\n' 'mysql:8.0.45' ;;
      '{{.State.Running}}') printf '%s\n' 'true' ;;
      '{{.HostConfig.Memory}}') printf '%s\n' '805306368' ;;
      '{{.HostConfig.NanoCpus}}') printf '%s\n' '1000000000' ;;
      '{{.HostConfig.PidsLimit}}') printf '%s\n' '256' ;;
      *'/var/lib/mysql'*) printf '%s\n' 'uim-mysql-test-contract-nov2026-v2-data' ;;
      *'/run/secrets/mysql_root_password'*) printf '%s\n' "$PROVISION_TEST_SECRET_FILE:false" ;;
      *) printf '%s\n' 'Unexpected fake inspect template' >&2; exit 92 ;;
    esac
    exit 0
    ;;
  port)
    printf '%s\n' '127.0.0.1:43134'
    exit 0
    ;;
  exec)
    if [[ " $* " == *' mysqladmin ping '* ]]; then
      printf '%s\n' 'mysqladmin-ping' >> "$PROVISION_TEST_DOCKER_CALLS"
      exit 0
    fi
    if [[ " $* " == *' SELECT 1 '* ]]; then
      attempts=0
      if test -f "$PROVISION_TEST_AUTH_ATTEMPTS"; then
        attempts="$(cat "$PROVISION_TEST_AUTH_ATTEMPTS")"
      fi
      attempts=$((attempts + 1))
      printf '%s\n' "$attempts" > "$PROVISION_TEST_AUTH_ATTEMPTS"
      if grep -Fxq 'MySQL init process done' "$PROVISION_TEST_DOCKER_CALLS"; then
        printf '%s\n' 'authenticated-after-init' >> "$PROVISION_TEST_DOCKER_CALLS"
      else
        printf '%s\n' 'authenticated-before-init' >> "$PROVISION_TEST_DOCKER_CALLS"
      fi
      exit 0
    fi
    if [[ " $* " == *' SELECT @@server_uuid '* ]]; then
      printf '%s\n' 'synthetic-server-uuid'
      exit 0
    fi
    if [[ " $* " == *' SELECT VERSION() '* ]]; then
      printf '%s\n' '8.0.45'
      exit 0
    fi
    if [[ " $* " == *' SELECT VERSION(), @@server_uuid,'* ]]; then
      printf '8.0.45 11111111-2222-4333-8444-555555555555 %s %s\n' \
        "${PROVISION_TEST_EXISTING_SCHEMA_COUNT:-0}" \
        "${PROVISION_TEST_EXISTING_ACCOUNT_COUNT:-0}"
      printf '%s\n' 'root-identity-query' >> "$PROVISION_TEST_DOCKER_CALLS"
      exit 0
    fi
    if [[ "${2:-}" == '-i' ]]; then
      if ! grep -Fxq 'MySQL init process done' "$PROVISION_TEST_DOCKER_CALLS" \
        || { [[ "${PROVISION_TEST_MODE:-create}" == resume ]] \
          && ! grep -Fxq 'root-identity-query' "$PROVISION_TEST_DOCKER_CALLS"; } \
        || { [[ "${PROVISION_TEST_MODE:-create}" != resume ]] \
          && ! grep -Fxq 'authenticated-after-init' "$PROVISION_TEST_DOCKER_CALLS"; }; then
        printf '%s\n' 'Provisioner attempted SQL before authenticated readiness' >&2
        exit 91
      fi
      printf '%s\n' 'apply-sql' >> "$PROVISION_TEST_DOCKER_CALLS"
      cat > "$PROVISION_TEST_SQL_CAPTURE"
      exit 0
    fi
    ;;
esac

printf '%s\n' 'Unexpected fake Docker invocation' >&2
exit 91
FAKE_DOCKER
chmod 700 "$WORK/bin/docker"

export PROVISION_TEST_DOCKER_RUN="$WORK/docker-run-args"
export PROVISION_TEST_SQL_CAPTURE="$WORK/provision.sql"
export PROVISION_TEST_DOCKER_CALLS="$WORK/docker-calls"
export PROVISION_TEST_AUTH_ATTEMPTS="$WORK/auth-attempts"
export PROVISION_TEST_SECRET_FILE="$WORK/resume-private/mysql-root-password"
export PROVISION_TEST_LOG_POLLS="$WORK/log-polls"

UIM_QA_ALLOW_PROVISION=1 \
UIM_QA_CONTAINER=uim-mysql-test-contract-nov2026-v2 \
UIM_QA_VOLUME=uim-mysql-test-contract-nov2026-v2-data \
UIM_QA_PORT=43134 \
UIM_QA_PHPUNIT_DB=test_uim_contract_nov2026_v2_phpunit \
UIM_QA_BROWSER_DB=test_uim_contract_nov2026_v2_browser \
UIM_QA_BROWSER_WRITE_DB=test_uim_contract_nov2026_v2_browser_write \
UIM_QA_SECRET_DIR="$WORK/private" \
PATH="$WORK/bin:$PATH" \
bash "$ROOT/scripts/qa/provision.sh" > "$WORK/provision.log"

for database in \
  test_uim_contract_nov2026_v2_phpunit \
  test_uim_contract_nov2026_v2_browser \
  test_uim_contract_nov2026_v2_browser_write; do
  grep -Fq "CREATE DATABASE \`$database\`;" "$PROVISION_TEST_SQL_CAPTURE" \
    || { echo "FAIL: missing schema declaration" >&2; exit 1; }
done

init_line="$(grep -nFx 'MySQL init process done' "$PROVISION_TEST_DOCKER_CALLS" | head -1 | cut -d: -f1)"
auth_line="$(grep -nFx 'authenticated-after-init' "$PROVISION_TEST_DOCKER_CALLS" | head -1 | cut -d: -f1)"
sql_line="$(grep -nFx 'apply-sql' "$PROVISION_TEST_DOCKER_CALLS" | head -1 | cut -d: -f1)"
test -n "$init_line" && test -n "$auth_line" && test -n "$sql_line" \
  && (( init_line < auth_line )) && (( auth_line < sql_line ))
test "$(cat "$PROVISION_TEST_LOG_POLLS")" = 2
test "$(cat "$PROVISION_TEST_AUTH_ATTEMPTS")" = 1
if grep -Fxq 'mysqladmin-ping' "$PROVISION_TEST_DOCKER_CALLS"; then
  echo 'FAIL: unauthenticated mysqladmin ping was used as readiness evidence' >&2
  exit 1
fi

grep -Fq "CREATE USER 'uim_qa_browser_write'@'%'" "$PROVISION_TEST_SQL_CAPTURE" \
  || { echo 'FAIL: missing browser-write account' >&2; exit 1; }
grep -Fq "GRANT ALL PRIVILEGES ON \`test_uim_contract_nov2026_v2_browser_write\`.* TO 'uim_qa_browser_write'@'%'" "$PROVISION_TEST_SQL_CAPTURE" \
  || { echo 'FAIL: browser-write grant is not schema-scoped' >&2; exit 1; }
grep -Fq 'UIM_QA_BROWSER_WRITE_DB=test_uim_contract_nov2026_v2_browser_write' "$WORK/private/credentials.env" \
  || { echo 'FAIL: browser-write schema missing from private handoff' >&2; exit 1; }
grep -Fq 'UIM_QA_BROWSER_WRITE_USERNAME=uim_qa_browser_write' "$WORK/private/credentials.env" \
  || { echo 'FAIL: browser-write account missing from private handoff' >&2; exit 1; }
if grep -Eq 'PASSWORD=' "$WORK/provision.log"; then
  echo 'FAIL: provisioning output exposed credential material' >&2
  exit 1
fi

for expected in '--memory=768m' '--memory-swap=768m' '--cpus=1' '--pids-limit=256' '127.0.0.1:43134:3306'; do
  grep -Fxq -- "$expected" "$PROVISION_TEST_DOCKER_RUN" \
    || { echo "FAIL: missing resource/network setting: $expected" >&2; exit 1; }
done

test "$(stat -c %a "$WORK/private")" = 700
test "$(stat -c %a "$WORK/private/credentials.env")" = 600
test "$(stat -c %a "$WORK/private/mysql-root-password")" = 600

expect_rejected_before_docker() {
  local label="$1"
  local schema="$2"
  local secret_dir="$WORK/$label-private"
  : > "$PROVISION_TEST_DOCKER_CALLS"

  if UIM_QA_ALLOW_PROVISION=1 \
    UIM_QA_CONTAINER=uim-mysql-test-contract-nov2026-v2 \
    UIM_QA_VOLUME=uim-mysql-test-contract-nov2026-v2-data \
    UIM_QA_PORT=43134 \
    UIM_QA_PHPUNIT_DB=test_uim_contract_nov2026_v2_phpunit \
    UIM_QA_BROWSER_DB=test_uim_contract_nov2026_v2_browser \
    UIM_QA_BROWSER_WRITE_DB="$schema" \
    UIM_QA_SECRET_DIR="$secret_dir" \
    PATH="$WORK/bin:$PATH" \
    bash "$ROOT/scripts/qa/provision.sh" > "$WORK/$label.log" 2>&1; then
    echo "FAIL: $label schema was accepted" >&2
    exit 1
  fi

  test ! -s "$PROVISION_TEST_DOCKER_CALLS"
  test ! -e "$secret_dir"
}

expect_rejected_before_docker duplicate test_uim_contract_nov2026_v2_phpunit
expect_rejected_before_docker protected chs_uim_test

mkdir -m 700 "$WORK/resume-private"
printf '%s\n' 'synthetic-only-root-secret' > "$PROVISION_TEST_SECRET_FILE"
chmod 600 "$PROVISION_TEST_SECRET_FILE"
: > "$PROVISION_TEST_DOCKER_CALLS"
PROVISION_TEST_MODE=resume \
UIM_QA_ALLOW_PROVISION=1 \
UIM_QA_ALLOW_RESUME=1 \
UIM_QA_EXPECTED_CONTAINER_ID=synthetic-container-id \
UIM_QA_CONTAINER=uim-mysql-test-contract-nov2026-v2 \
UIM_QA_VOLUME=uim-mysql-test-contract-nov2026-v2-data \
UIM_QA_PORT=43134 \
UIM_QA_PHPUNIT_DB=test_uim_contract_nov2026_v2_phpunit \
UIM_QA_BROWSER_DB=test_uim_contract_nov2026_v2_browser \
UIM_QA_BROWSER_WRITE_DB=test_uim_contract_nov2026_v2_browser_write \
UIM_QA_SECRET_DIR="$WORK/resume-private" \
PROVISION_TEST_DOCKER_RUN="$WORK/resume-docker-run-args" \
PATH="$WORK/bin:$PATH" \
bash "$ROOT/scripts/qa/provision.sh" --resume > "$WORK/resume.log"

grep -Fq "CREATE DATABASE \`test_uim_contract_nov2026_v2_browser_write\`;" "$PROVISION_TEST_SQL_CAPTURE" \
  || { echo 'FAIL: recovery did not create the browser-write schema' >&2; exit 1; }
if grep -Eq '^(run |volume create$)' "$PROVISION_TEST_DOCKER_CALLS"; then
  echo 'FAIL: recovery attempted to create a container or volume' >&2
  exit 1
fi
test "$(stat -c %a "$WORK/resume-private/credentials.env")" = 600

handoff_digest="$(sha256sum "$WORK/resume-private/credentials.env" | cut -d' ' -f1)"
: > "$PROVISION_TEST_DOCKER_CALLS"
PROVISION_TEST_MODE=resume \
UIM_QA_ALLOW_PROVISION=1 \
UIM_QA_ALLOW_RESUME=1 \
UIM_QA_EXPECTED_CONTAINER_ID=synthetic-container-id \
UIM_QA_CONTAINER=uim-mysql-test-contract-nov2026-v2 \
UIM_QA_VOLUME=uim-mysql-test-contract-nov2026-v2-data \
UIM_QA_PORT=43134 \
UIM_QA_PHPUNIT_DB=test_uim_contract_nov2026_v2_phpunit \
UIM_QA_BROWSER_DB=test_uim_contract_nov2026_v2_browser \
UIM_QA_BROWSER_WRITE_DB=test_uim_contract_nov2026_v2_browser_write \
UIM_QA_SECRET_DIR="$WORK/resume-private" \
PROVISION_TEST_DOCKER_RUN="$WORK/resume-docker-run-args" \
PATH="$WORK/bin:$PATH" \
bash "$ROOT/scripts/qa/provision.sh" --resume > "$WORK/resume-idempotent.log"
test "$handoff_digest" = "$(sha256sum "$WORK/resume-private/credentials.env" | cut -d' ' -f1)"
if grep -Eq '^exec ' "$PROVISION_TEST_DOCKER_CALLS"; then
  echo 'FAIL: idempotent resume attempted database access' >&2
  exit 1
fi

mkdir -m 700 "$WORK/unexpected-private"
printf '%s\n' 'synthetic-only-root-secret' > "$WORK/unexpected-private/mysql-root-password"
chmod 600 "$WORK/unexpected-private/mysql-root-password"
: > "$PROVISION_TEST_DOCKER_CALLS"
if PROVISION_TEST_MODE=resume \
  PROVISION_TEST_EXISTING_SCHEMA_COUNT=1 \
  UIM_QA_ALLOW_PROVISION=1 \
  UIM_QA_ALLOW_RESUME=1 \
  UIM_QA_EXPECTED_CONTAINER_ID=synthetic-container-id \
  UIM_QA_CONTAINER=uim-mysql-test-contract-nov2026-v2 \
  UIM_QA_VOLUME=uim-mysql-test-contract-nov2026-v2-data \
  UIM_QA_PORT=43134 \
  UIM_QA_PHPUNIT_DB=test_uim_contract_nov2026_v2_phpunit \
  UIM_QA_BROWSER_DB=test_uim_contract_nov2026_v2_browser \
  UIM_QA_BROWSER_WRITE_DB=test_uim_contract_nov2026_v2_browser_write \
  UIM_QA_SECRET_DIR="$WORK/unexpected-private" \
  PATH="$WORK/bin:$PATH" \
  bash "$ROOT/scripts/qa/provision.sh" --resume > "$WORK/unexpected.log" 2>&1; then
  echo 'FAIL: recovery accepted unexpected schema state' >&2
  exit 1
fi
if grep -Fxq 'apply-sql' "$PROVISION_TEST_DOCKER_CALLS"; then
  echo 'FAIL: recovery altered unexpected schema state' >&2
  exit 1
fi

echo 'PASS: isolated create/recovery/idempotence contract, conflict guards, resource limits and secret-file modes'
