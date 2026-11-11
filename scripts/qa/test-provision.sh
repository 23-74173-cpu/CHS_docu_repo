#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
WORK="$(mktemp -d /tmp/opencode/uim-provision-contract.XXXXXXXX)"
trap 'rm -rf -- "$WORK"' EXIT
mkdir -m 700 "$WORK/bin" "$WORK/private"

# Synthetic identities only; nothing here names or reaches a real Docker resource.
SYNTH_CONTAINER_ID="$(printf 'c%.0s' {1..64})"
SYNTH_NETWORK_ID="$(printf 'e%.0s' {1..64})"
OTHER_ID_A="$(printf 'a%.0s' {1..64})"
OTHER_ID_B="$(printf 'b%.0s' {1..64})"
SYNTH_IMAGE="mysql:8.0.45@sha256:$(printf 'd%.0s' {1..64})"
SYNTH_NETWORK=uim-mysql-test-contract-nov2026-v2-net
export SYNTH_CONTAINER_ID SYNTH_NETWORK_ID OTHER_ID_A OTHER_ID_B

cat > "$WORK/bin/docker" <<'FAKE_DOCKER'
#!/usr/bin/env bash
set -Eeuo pipefail
printf '%s %s\n' "${1:-}" "${2:-}" >> "$PROVISION_TEST_DOCKER_CALLS"
# Full argument vectors, so tests can prove no credential ever reaches Docker's argv.
printf '%s\n' "$@" >> "$PROVISION_TEST_DOCKER_ARGV"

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
  network)
    case "${2:-}" in
      create)
        printf '%s\n' "$@" > "$PROVISION_TEST_NETWORK_CREATE"
        exit 0
        ;;
      inspect)
        if [[ "${3:-}" != --format ]]; then
          [[ "${PROVISION_TEST_NETWORK_EXISTS:-0}" == 1 ]] && exit 0
          exit 1
        fi
        [[ "${PROVISION_TEST_NETWORK_MISSING:-0}" == 1 ]] && exit 1
        case "${4:-}" in
          '{{.Id}}') printf '%s\n' "$SYNTH_NETWORK_ID" ;;
          '{{.Driver}} {{.Internal}} {{.Scope}}') printf '%s\n' "${PROVISION_TEST_NETWORK_PROPS:-bridge false local}" ;;
          *'.Containers'*) printf '%s\n' "${PROVISION_TEST_NETWORK_MEMBERS:-$SYNTH_CONTAINER_ID }" ;;
          *) printf '%s\n' 'Unexpected fake network template' >&2; exit 92 ;;
        esac
        exit 0
        ;;
    esac
    ;;
  ps)
    if [[ " $* " == *' -aq '* ]]; then
      [[ "${PROVISION_TEST_PS_FAIL:-0}" == 1 ]] && exit 1
      printf '%s\n' "${PROVISION_TEST_CONTAINER_IDS-$OTHER_ID_A
$OTHER_ID_B}"
    fi
    exit 0
    ;;
  run)
    printf '%s\n' "$@" > "$PROVISION_TEST_DOCKER_RUN"
    printf '%s\n' "${PROVISION_TEST_RUN_ID:-$SYNTH_CONTAINER_ID}"
    exit 0
    ;;
  logs)
    polls=0
    if test -f "$PROVISION_TEST_LOG_POLLS"; then
      polls="$(cat "$PROVISION_TEST_LOG_POLLS")"
    fi
    polls=$((polls + 1))
    printf '%s\n' "$polls" > "$PROVISION_TEST_LOG_POLLS"
    # Resume targets an already-initialized container; create sees one early poll first.
    if (( polls == 1 )) && [[ "${PROVISION_TEST_MODE:-create}" != resume ]]; then
      printf '%s\n' 'mysqld: ready for connections'
    else
      printf '%s\n' 'MySQL init process done' >> "$PROVISION_TEST_DOCKER_CALLS"
      printf '%s\n' 'MySQL init process done; ready for start up'
    fi
    exit 0
    ;;
  inspect)
    case "${3:-}" in
      '{{.Id}}') printf '%s\n' "$SYNTH_CONTAINER_ID" ;;
      '{{.Config.Image}}') printf '%s\n' "${PROVISION_TEST_ACTUAL_IMAGE:-$UIM_QA_IMAGE}" ;;
      '{{.State.Running}}') printf '%s\n' 'true' ;;
      '{{.HostConfig.Memory}}') printf '%s\n' '805306368' ;;
      '{{.HostConfig.NanoCpus}}') printf '%s\n' '1000000000' ;;
      '{{.HostConfig.PidsLimit}}') printf '%s\n' '256' ;;
      *'HostConfig.PortBindings'*)
        [[ "${PROVISION_TEST_INSPECT_FAIL:-0}" == 1 ]] && exit 1
        # Unrelated reservations, including near-miss port numbers, must not refuse.
        printf '%s\n' '{"3306/tcp":[{"HostIp":"127.0.0.1","HostPort":"3315"}]} null'
        printf '%s\n' "${PROVISION_TEST_PORT_BINDINGS:-{\"3306/tcp\":[{\"HostIp\":\"127.0.0.1\",\"HostPort\":\"143134\"}]\} {\"3306/tcp\":[{\"HostIp\":\"127.0.0.1\",\"HostPort\":\"4313\"}]\}}"
        ;;
      *'NetworkSettings.Networks'*) printf '%s\n' "${PROVISION_TEST_ATTACHED:-$UIM_QA_NETWORK=$SYNTH_NETWORK_ID }" ;;
      *'/var/lib/mysql'*) printf '%s\n' 'uim-mysql-test-contract-nov2026-v2-data' ;;
      *'/run/secrets/mysql_root_password'*) printf '%s\n' "$PROVISION_TEST_SECRET_FILE:false" ;;
      *) printf '%s\n' 'Unexpected fake inspect template' >&2; exit 92 ;;
    esac
    exit 0
    ;;
  port)
    printf '%s\n' "${PROVISION_TEST_PORT_OUTPUT:-127.0.0.1:43134}"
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
      printf '%s\n' '11111111-2222-4333-8444-555555555555'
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

cat > "$WORK/bin/ss" <<'FAKE_SS'
#!/usr/bin/env bash
set -Eeuo pipefail
[[ "$*" == '-Hltn' ]] || exit 93
[[ "${PROVISION_TEST_SS_FAIL:-0}" == 1 ]] && exit 1
printf '%s\n' "${PROVISION_TEST_LISTENERS-LISTEN 0 4096 127.0.0.1:3315 0.0.0.0:*
LISTEN 0 128 0.0.0.0:143134 0.0.0.0:*
LISTEN 0 128 [::]:22 [::]:*}"
FAKE_SS
chmod 700 "$WORK/bin/ss"

export PROVISION_TEST_DOCKER_RUN="$WORK/docker-run-args"
export PROVISION_TEST_SQL_CAPTURE="$WORK/provision.sql"
export PROVISION_TEST_DOCKER_CALLS="$WORK/docker-calls"
export PROVISION_TEST_DOCKER_ARGV="$WORK/docker-argv"
export PROVISION_TEST_NETWORK_CREATE="$WORK/network-create-args"
export PROVISION_TEST_AUTH_ATTEMPTS="$WORK/auth-attempts"
export PROVISION_TEST_SECRET_FILE="$WORK/resume-private/mysql-root-password"
export PROVISION_TEST_LOG_POLLS="$WORK/log-polls"

BASE_ENV=(
  UIM_QA_ALLOW_PROVISION=1
  UIM_QA_CONTAINER=uim-mysql-test-contract-nov2026-v2
  UIM_QA_VOLUME=uim-mysql-test-contract-nov2026-v2-data
  "UIM_QA_NETWORK=$SYNTH_NETWORK"
  "UIM_QA_IMAGE=$SYNTH_IMAGE"
  UIM_QA_PORT=43134
  UIM_QA_PHPUNIT_DB=test_uim_contract_nov2026_v2_phpunit
  UIM_QA_BROWSER_DB=test_uim_contract_nov2026_v2_browser
  UIM_QA_BROWSER_WRITE_DB=test_uim_contract_nov2026_v2_browser_write
)

# run_provision LOG MODE [VAR=VALUE ...]: later assignments override BASE_ENV.
run_provision() {
  local log="$1" mode="$2" assignment
  shift 2
  for assignment in "$@"; do
    [[ "$assignment" != PATH=* ]] || { echo 'FAIL: test case may not override PATH (fake Docker must stay first)' >&2; exit 1; }
  done
  [[ "$(PATH="$WORK/bin:$PATH" command -v docker)" == "$WORK/bin/docker" && "$(PATH="$WORK/bin:$PATH" command -v ss)" == "$WORK/bin/ss" ]] \
    || { echo 'FAIL: fake docker/ss are not first on PATH' >&2; exit 1; }
  env "${BASE_ENV[@]}" PATH="$WORK/bin:$PATH" "$@" bash "$ROOT/scripts/qa/provision.sh" "$mode" > "$log" 2>&1
}

reset_fake_state() {
  : > "$PROVISION_TEST_DOCKER_CALLS"
  : > "$PROVISION_TEST_DOCKER_ARGV"
  rm -f -- "$PROVISION_TEST_DOCKER_RUN" "$PROVISION_TEST_NETWORK_CREATE" "$PROVISION_TEST_SQL_CAPTURE" \
    "$PROVISION_TEST_AUTH_ATTEMPTS" "$PROVISION_TEST_LOG_POLLS"
}

# --- create: success path
reset_fake_state
run_provision "$WORK/provision.log" create "UIM_QA_SECRET_DIR=$WORK/private"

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
grep -Fxq "UIM_QA_NETWORK=$SYNTH_NETWORK" "$WORK/private/credentials.env" \
  && grep -Fxq "UIM_QA_IMAGE=$SYNTH_IMAGE" "$WORK/private/credentials.env" \
  || { echo 'FAIL: network/image identity missing from private handoff' >&2; exit 1; }
if grep -Eq 'PASSWORD=' "$WORK/provision.log"; then
  echo 'FAIL: provisioning output exposed credential material' >&2
  exit 1
fi

for expected in '--memory=768m' '--memory-swap=768m' '--cpus=1' '--pids-limit=256' '127.0.0.1:43134:3306'; do
  grep -Fxq -- "$expected" "$PROVISION_TEST_DOCKER_RUN" \
    || { echo "FAIL: missing resource/network setting: $expected" >&2; exit 1; }
done
# Image pinning: the exact digest reference is the image argument (last), never a bare tag.
test "$(tail -n 1 "$PROVISION_TEST_DOCKER_RUN")" = "$SYNTH_IMAGE" \
  || { echo 'FAIL: docker run did not use the exact digest-pinned image' >&2; exit 1; }
if grep -Fxq 'mysql:8.0.45' "$PROVISION_TEST_DOCKER_RUN"; then
  echo 'FAIL: docker run used the unpinned tag' >&2
  exit 1
fi
# Network isolation: a dedicated bridge is created and is the container's network.
test "$(tr '\n' ' ' < "$PROVISION_TEST_NETWORK_CREATE")" = "network create --driver bridge $SYNTH_NETWORK " \
  || { echo 'FAIL: dedicated bridge network was not created exactly' >&2; exit 1; }
grep -Fx -A1 -- '--network' "$PROVISION_TEST_DOCKER_RUN" | tail -n 1 | grep -Fxq "$SYNTH_NETWORK" \
  || { echo 'FAIL: container is not attached to the dedicated network' >&2; exit 1; }
if grep -Eq '(^|[^0-9.])0\.0\.0\.0|^::|\[::\]' "$PROVISION_TEST_DOCKER_RUN"; then
  echo 'FAIL: non-loopback publication requested' >&2
  exit 1
fi
network_line="$(grep -nFx 'network create' "$PROVISION_TEST_DOCKER_CALLS" | head -1 | cut -d: -f1)"
run_line="$(grep -nFx 'run -d' "$PROVISION_TEST_DOCKER_CALLS" | head -1 | cut -d: -f1)"
port_check_line="$(grep -nFx 'ps -aq' "$PROVISION_TEST_DOCKER_CALLS" | head -1 | cut -d: -f1)"
volume_line="$(grep -nFx 'volume create' "$PROVISION_TEST_DOCKER_CALLS" | head -1 | cut -d: -f1)"
test -n "$port_check_line" && (( port_check_line < volume_line )) && (( network_line < run_line )) \
  || { echo 'FAIL: conflict checks did not precede resource creation' >&2; exit 1; }

# Secret handling: the generated root password never reaches any Docker argument,
# while root access demonstrably went through the mounted-secret reader.
root_secret="$(cat "$WORK/private/mysql-root-password")"
test "${#root_secret}" = 40
if grep -Fq -- "$root_secret" "$PROVISION_TEST_DOCKER_ARGV"; then
  echo 'FAIL: root password appeared in captured Docker arguments' >&2
  exit 1
fi
if grep -Eq '^MYSQL_PWD=' "$PROVISION_TEST_DOCKER_ARGV"; then
  echo 'FAIL: a MYSQL_PWD value was passed as a Docker argument' >&2
  exit 1
fi
test "$(grep -Fc 'MYSQL_PWD="$(cat /run/secrets/mysql_root_password)"' "$PROVISION_TEST_DOCKER_ARGV")" = 4 \
  || { echo 'FAIL: create-mode root access did not use the mounted secret for all four calls' >&2; exit 1; }
for credential in "$(grep '^UIM_QA_PHPUNIT_PASSWORD=' "$WORK/private/credentials.env" | cut -d= -f2-)" \
                  "$(grep '^UIM_QA_BROWSER_WRITE_PASSWORD=' "$WORK/private/credentials.env" | cut -d= -f2-)"; do
  test -n "$credential"
  if grep -Fq -- "$credential" "$PROVISION_TEST_DOCKER_ARGV"; then
    echo 'FAIL: an application credential appeared in captured Docker arguments' >&2
    exit 1
  fi
done

test "$(stat -c %a "$WORK/private")" = 700
test "$(stat -c %a "$WORK/private/credentials.env")" = 600
test "$(stat -c %a "$WORK/private/mysql-root-password")" = 600

# --- create: refusals before any Docker call (argument validation)
expect_rejected_before_docker() {
  local label="$1" message="$2"
  local secret_dir="$WORK/$label-private"
  shift 2
  reset_fake_state
  if run_provision "$WORK/$label.log" create "UIM_QA_SECRET_DIR=$secret_dir" "$@"; then
    echo "FAIL: $label was accepted" >&2
    exit 1
  fi
  grep -Fq -- "$message" "$WORK/$label.log" || { echo "FAIL: $label refused for the wrong reason" >&2; cat "$WORK/$label.log" >&2; exit 1; }
  test ! -s "$PROVISION_TEST_DOCKER_CALLS"
  test ! -e "$secret_dir"
}

digest="$(printf 'd%.0s' {1..64})"
expect_rejected_before_docker duplicate 'schemas must be distinct' UIM_QA_BROWSER_WRITE_DB=test_uim_contract_nov2026_v2_phpunit
expect_rejected_before_docker protected 'invalid browser-write schema' UIM_QA_BROWSER_WRITE_DB=chs_uim_test
expect_rejected_before_docker image-missing 'digest-pinned' UIM_QA_IMAGE=
expect_rejected_before_docker image-tag-only 'digest-pinned' UIM_QA_IMAGE=mysql:8.0.45
expect_rejected_before_docker image-other-version 'digest-pinned' "UIM_QA_IMAGE=mysql:8.0.44@sha256:$digest"
expect_rejected_before_docker image-latest 'digest-pinned' "UIM_QA_IMAGE=mysql:latest@sha256:$digest"
expect_rejected_before_docker image-registry-prefix 'digest-pinned' "UIM_QA_IMAGE=docker.io/library/mysql:8.0.45@sha256:$digest"
expect_rejected_before_docker image-uppercase 'digest-pinned' "UIM_QA_IMAGE=mysql:8.0.45@sha256:$(printf 'D%.0s' {1..64})"
expect_rejected_before_docker image-short 'digest-pinned' "UIM_QA_IMAGE=mysql:8.0.45@sha256:${digest:1}"
expect_rejected_before_docker image-newline 'digest-pinned' "UIM_QA_IMAGE=mysql:8.0.45@sha256:$digest"$'\n'
expect_rejected_before_docker image-digest-only 'digest-pinned' "UIM_QA_IMAGE=mysql@sha256:$digest"
expect_rejected_before_docker network-missing 'dedicated network name' UIM_QA_NETWORK=
expect_rejected_before_docker network-shared 'dedicated network name' UIM_QA_NETWORK=bridge
expect_rejected_before_docker network-suffix 'dedicated network name' UIM_QA_NETWORK=uim-mysql-test-contract
expect_rejected_before_docker network-uppercase 'dedicated network name' UIM_QA_NETWORK=uim-mysql-TEST-net
for port in 0 65536 03316 '3316 ' '' abc -1; do
  expect_rejected_before_docker "port-$(printf '%s' "$port" | tr -c 'a-z0-9' '_')" 'explicit host port required' "UIM_QA_PORT=$port"
done

# --- create: conflict checks refuse before any resource or secret is created
expect_refused_before_resources() {
  local label="$1" message="$2"
  local secret_dir="$WORK/$label-private"
  shift 2
  reset_fake_state
  if run_provision "$WORK/$label.log" create "UIM_QA_SECRET_DIR=$secret_dir" "$@"; then
    echo "FAIL: $label was accepted" >&2
    exit 1
  fi
  grep -Fq -- "$message" "$WORK/$label.log" || { echo "FAIL: $label refused for the wrong reason" >&2; cat "$WORK/$label.log" >&2; exit 1; }
  if grep -Eq '^(run |volume create$|network create$|exec )' "$PROVISION_TEST_DOCKER_CALLS"; then
    echo "FAIL: $label created resources before refusing" >&2
    exit 1
  fi
  test ! -e "$secret_dir"
}

expect_refused_before_resources network-exists 'network already exists' PROVISION_TEST_NETWORK_EXISTS=1
expect_refused_before_resources stopped-loopback 'reserved by an existing container' \
  'PROVISION_TEST_PORT_BINDINGS={"3306/tcp":[{"HostIp":"127.0.0.1","HostPort":"43134"}]} {}'
expect_refused_before_resources any-address 'reserved by an existing container' \
  'PROVISION_TEST_PORT_BINDINGS={"3306/tcp":[{"HostIp":"0.0.0.0","HostPort":"43134"}]} {}'
expect_refused_before_resources empty-host-ip 'reserved by an existing container' \
  'PROVISION_TEST_PORT_BINDINGS={"3306/tcp":[{"HostIp":"","HostPort":"43134"}]} {}'
expect_refused_before_resources ipv6 'reserved by an existing container' \
  'PROVISION_TEST_PORT_BINDINGS={"3306/tcp":[{"HostIp":"::","HostPort":"43134"}]} {}'
expect_refused_before_resources other-container-port 'reserved by an existing container' \
  'PROVISION_TEST_PORT_BINDINGS={"8080/tcp":[{"HostIp":"192.0.2.10","HostPort":"43134"}]} {}'
expect_refused_before_resources runtime-only 'reserved by an existing container' \
  'PROVISION_TEST_PORT_BINDINGS={} {"3306/tcp":[{"HostIp":"127.0.0.1","HostPort":"43134"}]}'
expect_refused_before_resources listener-loopback 'already has a listener' \
  'PROVISION_TEST_LISTENERS=LISTEN 0 128 127.0.0.1:43134 0.0.0.0:*'
expect_refused_before_resources listener-any 'already has a listener' \
  'PROVISION_TEST_LISTENERS=LISTEN 0 128 0.0.0.0:43134 0.0.0.0:*'
expect_refused_before_resources listener-ipv6 'already has a listener' \
  'PROVISION_TEST_LISTENERS=LISTEN 0 128 [::]:43134 [::]:*'
expect_refused_before_resources listener-scoped 'already has a listener' \
  'PROVISION_TEST_LISTENERS=LISTEN 0 128 [fe80::1]%eth0:43134 [::]:*'
expect_refused_before_resources ps-fails 'unable to list containers' PROVISION_TEST_PS_FAIL=1
expect_refused_before_resources inspect-fails 'unable to inspect existing port reservations' PROVISION_TEST_INSPECT_FAIL=1
expect_refused_before_resources ss-fails 'unable to list host TCP listeners' PROVISION_TEST_SS_FAIL=1
expect_refused_before_resources malformed-listing 'unexpected container listing' 'PROVISION_TEST_CONTAINER_IDS=not-a-container-id'

# No other containers and no listeners at all is not a refusal.
reset_fake_state
run_provision "$WORK/empty-host.log" create "UIM_QA_SECRET_DIR=$WORK/empty-host-private" \
  PROVISION_TEST_CONTAINER_IDS= PROVISION_TEST_LISTENERS=
grep -Fq 'Provisioned UIM QA resources' "$WORK/empty-host.log"

# --- create: post-run identity checks refuse before credentials are attempted
expect_refused_after_run() {
  local label="$1" message="$2"
  shift 2
  reset_fake_state
  if run_provision "$WORK/$label.log" create "UIM_QA_SECRET_DIR=$WORK/$label-private" "$@"; then
    echo "FAIL: $label was accepted" >&2
    exit 1
  fi
  grep -Fq -- "$message" "$WORK/$label.log" || { echo "FAIL: $label refused for the wrong reason" >&2; cat "$WORK/$label.log" >&2; exit 1; }
  if grep -Eq '^exec ' "$PROVISION_TEST_DOCKER_CALLS"; then
    echo "FAIL: $label attempted database access" >&2
    exit 1
  fi
  test ! -e "$WORK/$label-private/credentials.env"
}

expect_refused_after_run run-id 'unexpected container identity' PROVISION_TEST_RUN_ID=synthetic-container-id
expect_refused_after_run published-any 'not bound exclusively' PROVISION_TEST_PORT_OUTPUT=0.0.0.0:43134
expect_refused_after_run published-extra 'not bound exclusively' $'PROVISION_TEST_PORT_OUTPUT=127.0.0.1:43134\n[::]:43134'
expect_refused_after_run extra-network 'not attached solely' \
  "PROVISION_TEST_ATTACHED=bridge=$OTHER_ID_A $SYNTH_NETWORK=$SYNTH_NETWORK_ID "
expect_refused_after_run wrong-network-id 'not attached solely' "PROVISION_TEST_ATTACHED=$SYNTH_NETWORK=$OTHER_ID_B "
expect_refused_after_run extra-member 'unexpected members' "PROVISION_TEST_NETWORK_MEMBERS=$SYNTH_CONTAINER_ID $OTHER_ID_A "
expect_refused_after_run internal-network 'not a local bridge' 'PROVISION_TEST_NETWORK_PROPS=bridge true local'
expect_refused_after_run overlay-network 'not a local bridge' 'PROVISION_TEST_NETWORK_PROPS=overlay false swarm'

# --- resume
mkdir -m 700 "$WORK/resume-private"
printf '%s\n' 'synthetic-only-root-secret' > "$PROVISION_TEST_SECRET_FILE"
chmod 600 "$PROVISION_TEST_SECRET_FILE"
RESUME_ENV=(PROVISION_TEST_MODE=resume UIM_QA_ALLOW_RESUME=1 "UIM_QA_EXPECTED_CONTAINER_ID=$SYNTH_CONTAINER_ID"
            "PROVISION_TEST_DOCKER_RUN=$WORK/resume-docker-run-args")
reset_fake_state
run_provision "$WORK/resume.log" --resume "${RESUME_ENV[@]}" "UIM_QA_SECRET_DIR=$WORK/resume-private"

grep -Fq "CREATE DATABASE \`test_uim_contract_nov2026_v2_browser_write\`;" "$PROVISION_TEST_SQL_CAPTURE" \
  || { echo 'FAIL: recovery did not create the browser-write schema' >&2; exit 1; }
if grep -Eq '^(run |volume create$|network create$)' "$PROVISION_TEST_DOCKER_CALLS"; then
  echo 'FAIL: recovery attempted to create a container, volume or network' >&2
  exit 1
fi
if grep -Fq 'synthetic-only-root-secret' "$PROVISION_TEST_DOCKER_ARGV"; then
  echo 'FAIL: recovery passed the root secret as a Docker argument' >&2
  exit 1
fi
test "$(stat -c %a "$WORK/resume-private/credentials.env")" = 600
grep -Fxq "UIM_QA_IMAGE=$SYNTH_IMAGE" "$WORK/resume-private/credentials.env"

handoff_digest="$(sha256sum "$WORK/resume-private/credentials.env" | cut -d' ' -f1)"
reset_fake_state
run_provision "$WORK/resume-idempotent.log" --resume "${RESUME_ENV[@]}" "UIM_QA_SECRET_DIR=$WORK/resume-private"
test "$handoff_digest" = "$(sha256sum "$WORK/resume-private/credentials.env" | cut -d' ' -f1)"
if grep -Eq '^exec ' "$PROVISION_TEST_DOCKER_CALLS"; then
  echo 'FAIL: idempotent resume attempted database access' >&2
  exit 1
fi

expect_resume_refused() {
  local label="$1" message="$2"
  shift 2
  mkdir -m 700 "$WORK/$label-private"
  printf '%s\n' 'synthetic-only-root-secret' > "$WORK/$label-private/mysql-root-password"
  chmod 600 "$WORK/$label-private/mysql-root-password"
  reset_fake_state
  if run_provision "$WORK/$label.log" --resume "${RESUME_ENV[@]}" "UIM_QA_SECRET_DIR=$WORK/$label-private" \
    "PROVISION_TEST_SECRET_FILE=$WORK/$label-private/mysql-root-password" "$@"; then
    echo "FAIL: recovery accepted $label" >&2
    exit 1
  fi
  grep -Fq -- "$message" "$WORK/$label.log" || { echo "FAIL: $label refused for the wrong reason" >&2; cat "$WORK/$label.log" >&2; exit 1; }
  if grep -Fxq 'apply-sql' "$PROVISION_TEST_DOCKER_CALLS"; then
    echo "FAIL: recovery altered state for $label" >&2
    exit 1
  fi
}

expect_resume_refused unexpected-schema 'unexpected schema/account state' PROVISION_TEST_EXISTING_SCHEMA_COUNT=1
expect_resume_refused resume-tag-image 'new QA image mismatch' PROVISION_TEST_ACTUAL_IMAGE=mysql:8.0.45
expect_resume_refused resume-other-digest 'new QA image mismatch' "PROVISION_TEST_ACTUAL_IMAGE=mysql:8.0.45@sha256:$(printf 'f%.0s' {1..64})"
expect_resume_refused resume-network-missing 'dedicated QA network not found' PROVISION_TEST_NETWORK_MISSING=1
expect_resume_refused resume-default-bridge 'not attached solely' "PROVISION_TEST_ATTACHED=bridge=$OTHER_ID_A "
expect_resume_refused resume-extra-member 'unexpected members' "PROVISION_TEST_NETWORK_MEMBERS=$SYNTH_CONTAINER_ID $OTHER_ID_B "
reset_fake_state
if run_provision "$WORK/resume-network-order.log" --resume "${RESUME_ENV[@]}" \
  "UIM_QA_SECRET_DIR=$WORK/resume-extra-member-private" \
  "PROVISION_TEST_SECRET_FILE=$WORK/resume-extra-member-private/mysql-root-password" \
  "PROVISION_TEST_NETWORK_MEMBERS=$SYNTH_CONTAINER_ID $OTHER_ID_B "; then
  echo 'FAIL: recovery accepted an unexpected network member' >&2
  exit 1
fi
if grep -Eq '^exec ' "$PROVISION_TEST_DOCKER_CALLS"; then
  echo 'FAIL: recovery attempted database access before verifying network identity' >&2
  exit 1
fi

echo 'PASS: isolated create/recovery/idempotence contract, digest pinning, dedicated network, port-conflict and argv-secret guards, resource limits and secret-file modes'
