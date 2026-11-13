# CHS SC · UIM — Phase 8.10 Batch A step A-1: read-only preflight and authorization request

| | |
|---|---|
| Date | 13 November 2026 |
| Prepared by | The coding agent |
| Source commit | §3 revision 3 follows `33e27f4`; the approval names the exact commit |
| Status | **PREPARED. NOT EXECUTED. NOT APPROVED.** No command below has been run. No Docker or MySQL connection was made to prepare this document |
| Scope | **A-1 only.** A-2 … A-8 and D-0 … D-4 are **not** requested and **not** authorized |
| Related | [Owner decisions Q-1 … Q-15](phase8-10-owner-decisions.md); [account-host verification](phase8-10-account-host-verification.md) (V-1 … V-7); review package §3.7 step 1 and §9.1 |

Phase 8.10 is **PENDING**. Batch A and Batch D are **disabled**. Phase 9 has not begun.

## 1. Authorization request (A-1 only)

**Target environment (exact).**

| Item | Recorded value |
|---|---|
| Container | `uim-mysql-qa-3316-20261111` |
| Image | `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff` |
| Volume | `uim-mysql-qa-3316-20261111-data` |
| Network | `uim-mysql-qa-3316-20261111-net`, subnet `172.19.0.0/16`, gateway `172.19.0.1`, container is the sole member |
| Publication | `127.0.0.1:3316 → 3306/tcp` only |
| Limits | memory `805306368`, CPUs `1000000000`, PIDs `256`, no restart policy |
| Server | MySQL `8.0.45`, UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` |
| Schemas | `test_uim_qa3316_phpunit`, `test_uim_qa3316_browser`, `test_uim_qa3316_browser_write` |
| Accounts | `uim_qa_phpunit`, `uim_qa_browser`, `uim_qa_browser_write`, each `@'%'` |

**Intended actions.** Only the script in §3, run once: host checks, read-only Docker
inspection, eight fixed `SELECT`/`SHOW` statements as root over the container's own socket,
then the existing `preflight.sh` guard and one `SELECT` as `uim_qa_phpunit` over
`127.0.0.1:3316`. The unprivileged credential is used only after the container, listener and
server identity have all been confirmed.

**Expected evidence.** The secret-free outputs listed in §4, recorded once in the execution
log with the approval id. No password, `authentication_string`, handoff content or
environment dump is recorded.

**Preconditions.**
1. The container is already running. **It probably is not:** it has no restart policy and the
   host rebooted at 18:38 and 21:03 on 12 November and at 18:10 on 13 November. A-1 does not
   start it. Starting it is a
   Docker state change that needs its own owner approval first.
2. No QA runner, browser harness or `artisan serve` process is running for this checkout.
3. The working tree is clean for tracked files at the approved commit.
4. The operator runs the §3 script as a file outside the checkout with
   `bash --noprofile --norc`, never pasted into a shell. The login shell on this host is zsh.
5. The operator has the container's 64-hex id from the private provisioning record.
6. The owner's approval names the full 40-hex source commit (A1-03).
7. No `DOCKER_HOST`, `DOCKER_CONTEXT`, `DOCKER_CONFIG`, `DOCKER_CERT_PATH`, `DOCKER_TLS` or
   `DOCKER_TLS_VERIFY` is set, and the current Docker context is `default` (A1-02).

**Refusal conditions.** The script enforces each one, reports `A-1 REFUSED [<code>]: <reason>` and
exits 2 (A1-04). Stop at the first one, change nothing, and report:
- HEAD is not the owner-approved commit, a tracked file differs from it, or the script differs
  from the §3 block at that commit (A1-03);
- a Docker endpoint, context, config or TLS variable is set, the context is not `default`, its
  endpoint is not the local root-owned socket, or the daemon is not this host (A1-02);
- the container is missing, not running, or its id, image, volume, network, port binding or
  limits differ from the record;
- the server UUID or version differs;
- `scripts/qa/preflight.sh` does not print its pass line;
- `partial_revokes` is not 0, the UTC offset is not `00:00:00`, or the engine is not InnoDB;
- root's schema view is not exactly the system schemas plus the three recorded QA schemas, or
  `uim_qa_phpunit` does not see exactly its own schema (A1-01);
- any schema or `uim_qa%` account exists beyond those recorded, in particular
  `test_uim_qa3316_audit`, any `test_uim_qa3316_batchd_*`, `uim_qa3316_audit`,
  `uim_qa3316_audit_ro`, `uim_qa3316_batchd` or `uim_qa3316_batchd_ro`;
- any `uim_qa%` session is open (V-5);
- an existing grant is not exactly `USAGE` plus `ALL PRIVILEGES` on that account's own schema;
- any command errors, prompts for input, or prints something that looks like a secret.

**Possible risks.**
- The admin statements run as root. Root can do anything, so safety rests on the statement
  text being fixed. Controls: the text is generated from the reviewed
  `Qa3316AccountCheck::measurementSql()`, pinned by SHA-256, checked against
  `Qa3316AuditWitness::assertReadOnly()` at run time, and sent one statement per
  non-interactive connection.
- `docker exec` starts a short client process in the container and reads the root secret
  there. The secret is never printed or copied to the host shell.
- The `uim_qa_phpunit` password is in the environment of one subshell for a few seconds.
- The outputs name accounts, schemas and the client address. They contain no credential.

**Recovery if a check fails.** Nothing was changed, so there is nothing to roll back. Stop,
keep the output, and report the refusing check to the owner. Do not repair, restart, re-create,
re-provision or retry on the operator's own decision.

**Not authorized by this request.** A-2 (port patch), A-3 (schema and accounts), A-4
(handoff), A-5 (baseline), A-6 (`apply-and-test`), A-7 (revoke and `verify-existing`), A-8
(disposal), D-0 … D-4, starting or changing the container, applying any patch, and changing
`ARMED = false`.

| Step | What is authorized | Approved commit (40-hex) | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|---|
| A-1 | The §3 script, once | | | | | |

A blank row means **not authorized**.

## 2. What A-1 verifies

| Check | Question | Used by |
|---|---|---|
| Container identity | Is this still the recorded container, image, volume, network, binding and limits after the reboots? | Q-3; A-0 |
| Server identity | Same server UUID and version, UTC clock, InnoDB default? | Batch A `assertServer()` |
| V-1 | From where does MySQL see a host client, and which account does it match? | Q-1 |
| V-2 | Which `uim_qa%` accounts exist; are any locked or expired? | Conflicts with Batch A/D names |
| V-3 | What do the three existing accounts hold (R-3 wildcard exposure)? | R-3 |
| V-4 | `partial_revokes`, `skip_name_resolve`, `local_infile`, `event_scheduler` | Q-1; exact grants |
| V-5 | Are any QA sessions open? | No competing writer |
| V-6 | Which schemas exist? | No planned name already exists |

## 3. Proposed commands (do not run without the A-1 approval)

**Revision 3 (13 November, findings A1-01 … A1-04 of the independent review).** Revision 2
replaced revision 1's paste-in blocks with this single script. Revision 3 adds: tested
evaluators for both schema views (A1-01); local Docker context and daemon checks before the
first daemon contact (A1-02); an explicit owner-approved commit argument and a check that this
script is byte for byte the one in the A-1 document at that commit (A1-03); one refusal format
and exit status (A1-04). The reasons are in
[`phase8-10-a1-owner-review.md`](phase8-10-a1-owner-review.md) §3.

**How to run (only after the A-1 row in §1 is signed).** Save the block below, byte for byte,
as `a1-preflight.sh` **outside** the checkout, then run it as a file. Never paste it into a
shell.

```text
bash --noprofile --norc /path/outside/the/checkout/a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>
```

- **Approved commit:** the full 40-hex commit the owner writes in the A-1 approval row. The
  script never approves HEAD by default: it refuses unless HEAD is exactly that commit, no
  tracked file differs from it, and the script file itself equals the block below at that
  commit.
- **Container id:** from the operator's private provisioning record, not from this repository.
- **Refusals:** every refusal prints `A-1 REFUSED [<code>]: <reason>` and exits 2 at the first
  failed check; nothing after it runs. Any other failure is reported in the same form with
  code `A1-04-unexpected-failure` and exit 2. Success exits 0.

```bash
#!/bin/bash
# Phase 8.10 A-1: read-only preflight of the isolated 3316 QA instance. NOT APPROVED.
# Run only after the owner signs the A-1 row, as a file outside the checkout (never pasted):
#   bash --noprofile --norc a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>
# Every refusal prints `A-1 REFUSED [<code>]: <reason>` and exits 2 before the next step.
# Nothing is started, created, altered, granted, revoked, killed, migrated, reset or seeded.
set -euo pipefail
set +x
umask 077
export LC_ALL=C

refuse() { printf 'A-1 REFUSED [%s]: %s\n' "$1" "$2" >&2; exit 2; }
# A1-04: any other failure is reported in the same form, with the same exit status.
trap 'rc=$?; if (( rc != 0 && rc != 2 )); then printf "A-1 REFUSED [A1-04-unexpected-failure]: a command failed (exit %s); nothing after it ran\n" "$rc" >&2; exit 2; fi' EXIT

[[ $# -eq 2 ]] || refuse A1-04-usage 'usage: a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>'
[[ "$1" =~ ^[0-9a-f]{40}$ ]] || refuse A1-03-commit-format 'the approved commit must be a full 40-hex SHA-1'
[[ "$2" =~ ^[0-9a-f]{64}$ ]] || refuse A1-04-usage 'the container id must be 64 lowercase hex characters'
APPROVED="$1"
EXPECTED_ID="$2"
REPO=/home/joed/docu_repo_main
DOC=docs/phase8-10-a1-preflight-authorization.md
C=uim-mysql-qa-3316-20261111
NETWORK=uim-mysql-qa-3316-20261111-net
VOLUME=uim-mysql-qa-3316-20261111-data
IMAGE='mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff'
SECRETS="$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111"
SQL_SHA256=064ab663070398e72f8d3a668f1020b8554859c7070cccc526693a6557ddeb99
SELF="$(readlink -f -- "$0")"
[[ -f "$SELF" && "$SELF" != "$REPO"/* ]] || refuse A1-03-script-location 'run this script as a file outside the checkout'

EV="$HOME/.local/share/uim-qa/a1-$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -m 700 "$EV" || refuse A1-04-evidence 'cannot create the private evidence folder'
exec > >(tee "$EV/a1.txt") 2>&1
echo "A-1 evidence: $EV/a1.txt"

echo '== 1 source commit (A1-03)'
cd "$REPO"
HEAD="$(git rev-parse HEAD)"
echo "approved=$APPROVED head=$HEAD"
[[ "$HEAD" == "$APPROVED" ]] || refuse A1-03-commit-mismatch 'HEAD is not the owner-approved commit'
[[ -z "$(git status --porcelain --untracked-files=no)" ]] || refuse A1-03-tracked-changes 'tracked files differ from the approved commit'

# From here on the repository is the approved commit, so its evaluators may be loaded.
check() {
    local out code reason
    out="$(/usr/bin/php -n -d display_errors=stderr -r '
        require "scripts/qa/qa3316-a1-check.php";
        try { echo Qa3316A1Check::evaluate($argv[1], array_slice($argv, 2)), "\n"; }
        catch (A1Refusal $e) { echo "REFUSE\t", $e->refusalCode, "\t", $e->getMessage(), "\n"; }
        catch (Throwable $e) { echo "REFUSE\tA1-04-evaluator-error\t", get_class($e), "\n"; }' "$@")" \
        || refuse A1-04-evaluator-error "the $1 evaluator did not run"
    if [[ "$out" == REFUSE$'\t'* ]]; then
        IFS=$'\t' read -r _ code reason <<<"$out"
        refuse "$code" "$reason"
    fi
    printf '%s\n' "$out"
}

DOC_TEXT="$(git show "$APPROVED:$DOC"; printf x)"; DOC_TEXT="${DOC_TEXT%x}"
SELF_TEXT="$(cat -- "$SELF"; printf x)"; SELF_TEXT="${SELF_TEXT%x}"
check script-binding "$DOC_TEXT" "$SELF_TEXT"

echo '== 2 host'
ls -ld /tmp/opencode 2>/dev/null || echo '/tmp/opencode absent (recorded only; needed from A-6)'
! pgrep -af 'test-phpunit\.sh|test-browser\.sh|prepare-browser|test-security-audit\.sh|test-batch-d\.sh|artisan serve|playwright' \
    || refuse HOST-qa-process 'a QA process is running'

echo '== 3 Docker daemon and context (A1-02)'
OVERRIDES=''
for name in DOCKER_HOST DOCKER_CONTEXT DOCKER_CONFIG DOCKER_CERT_PATH DOCKER_TLS DOCKER_TLS_VERIFY; do
    if [[ -v "$name" ]]; then OVERRIDES+="$name=set"$'\n'; fi
done
CONTEXT=''; ENDPOINT=''; SOCKET=''
if [[ -z "$OVERRIDES" ]]; then
    # Local files only; no daemon is contacted by these three reads.
    CONTEXT="$(docker context show)"
    ENDPOINT="$(docker context inspect --format '{{.Endpoints.docker.Host}}' default)"
    SOCKET="$(stat -L -c '%F %U' /var/run/docker.sock 2>/dev/null || true)"
fi
check docker-context "$OVERRIDES" "$CONTEXT" "$ENDPOINT" "$SOCKET"
DOCKER=(docker --context default)
check docker-daemon "$("${DOCKER[@]}" info --format '{{.Name}}')" "$(uname -n)"

echo '== 4 container (read-only inspection)'
STATE="$("${DOCKER[@]}" inspect --format '{{.Id}} {{.State.Running}} {{.State.StartedAt}} {{.HostConfig.RestartPolicy.Name}}' "$C" 2>/dev/null)" \
    || refuse CONTAINER-missing 'container not found'
echo "$STATE"
read -r ID RUNNING STARTED RESTART <<<"$STATE" || true
[[ "$ID" == "$EXPECTED_ID" ]] || refuse CONTAINER-id 'container id differs from the private record'
[[ "$RUNNING" == true ]] || refuse CONTAINER-stopped 'container is not running; A-1 never starts it (separate owner approval)'
[[ "${RESTART:-no}" == no ]] || refuse CONTAINER-restart-policy 'restart policy changed'
[[ "$("${DOCKER[@]}" inspect --format '{{.Config.Image}}' "$C")" == "$IMAGE" ]] || refuse CONTAINER-image 'image reference differs (Q-3)'
MOUNTS="$("${DOCKER[@]}" inspect --format '{{range .Mounts}}{{.Destination}}|{{.Name}}|{{.RW}};{{end}}' "$C")"
echo "$MOUNTS"
[[ "$(tr -cd ';' <<<"$MOUNTS")" == ';;' \
    && "$MOUNTS" == *"/var/lib/mysql|$VOLUME|true;"* \
    && "$MOUNTS" == *'/run/secrets/mysql_root_password||false;'* ]] || refuse CONTAINER-mounts 'mounts differ'
[[ "$("${DOCKER[@]}" inspect --format '{{.HostConfig.Memory}} {{.HostConfig.NanoCpus}} {{.HostConfig.PidsLimit}}' "$C")" == '805306368 1000000000 256' ]] \
    || refuse CONTAINER-limits 'resource limits differ'
[[ "$("${DOCKER[@]}" port "$C")" == '3306/tcp -> 127.0.0.1:3316' ]] || refuse CONTAINER-publication 'port publication differs'
[[ "$("${DOCKER[@]}" inspect --format '{{range $name, $net := .NetworkSettings.Networks}}{{$name}};{{end}}' "$C")" == "$NETWORK;" ]] \
    || refuse CONTAINER-networks 'container networks differ'
[[ "$("${DOCKER[@]}" network inspect --format '{{range .IPAM.Config}}{{.Subnet}} {{.Gateway}}{{end}} {{len .Containers}}' "$NETWORK")" == '172.19.0.0/16 172.19.0.1 1' ]] \
    || refuse CONTAINER-network 'network differs'
"${DOCKER[@]}" volume inspect --format '{{.Name}} {{.CreatedAt}}' "$VOLUME"
LISTEN="$(ss -ltnH 'sport = :3316' | awk '{print $4}')"
[[ "$LISTEN" == 127.0.0.1:3316 ]] || refuse HOST-listener "unexpected listener set on 3316: ${LISTEN:-none}"

echo '== 5 statements'
mapfile -t ADMIN < <(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo implode("\n", Qa3316AccountCheck::measurementSql()["admin-read-only"]), "\n";')
[[ ${#ADMIN[@]} -eq 11 ]] || refuse SQL-list 'statement list changed'
V1_SQL="$(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo Qa3316AccountCheck::measurementSql()["unprivileged-source"][0];')"
IDENTITY_SQL='SELECT @@server_uuid AS server_uuid, VERSION() AS version, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset'
VIEW_SQL="SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME"
SQL=("$IDENTITY_SQL" "${ADMIN[0]}" "${ADMIN[1]}" "${ADMIN[2]}" "${ADMIN[3]}" "${ADMIN[8]}" "${ADMIN[9]}" "${ADMIN[10]}" "$V1_SQL" "$VIEW_SQL")
# Exactly the reviewed text, and every statement passes the read-only allowlist, before any is sent.
[[ "$(printf '%s\n' "${SQL[@]}" | sha256sum | cut -d' ' -f1)" == "$SQL_SHA256" ]] || refuse SQL-text 'statement text differs from the reviewed text'
/usr/bin/php -n -r 'require "scripts/qa/qa3316-audit-witness.php"; foreach (array_slice($argv, 1) as $q) { Qa3316AuditWitness::assertReadOnly($q); } echo count($argv) - 1, " statements pass the read-only allowlist\n";' "${SQL[@]}" \
    || refuse SQL-allowlist 'a statement failed the read-only allowlist'

# One fixed statement per root connection, over the container's own local socket.
admin_ro() {
    "${DOCKER[@]}" exec "$C" sh -ec 'test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot --connect-timeout=3 -N -B --raw -e "$1"' sh "$1" </dev/null
}

echo '== 6 server identity (root, inside the container)'
ROW="$(admin_ro "$IDENTITY_SQL")"; printf '%s\n' "$ROW"
check server-identity "$ROW"

echo '== 7 V-2 accounts'
V2="$(admin_ro "${ADMIN[0]}")"; printf '%s\n' "$V2"
check accounts "$V2"

echo '== 8 V-3 existing grants'
G1="$(admin_ro "${ADMIN[1]}")"; G2="$(admin_ro "${ADMIN[2]}")"; G3="$(admin_ro "${ADMIN[3]}")"
printf '%s\n' "$G1" "$G2" "$G3"
check grants "$G1" "$G2" "$G3"

echo '== 9 V-4 settings'
V4="$(admin_ro "${ADMIN[8]}")"; printf '%s\n' "$V4"
check settings "$V4"

echo '== 10 V-5 sessions'
V5="$(admin_ro "${ADMIN[9]}")"; printf '%s\n' "${V5:-(none)}"
check sessions "$V5"

echo '== 11 V-6 schemas, root view (A1-01)'
V6="$(admin_ro "${ADMIN[10]}")"; printf '%s\n' "$V6"
check schemas "$V6"

echo '== 12 V-1 connection source and the account view (uim_qa_phpunit over 127.0.0.1:3316)'
V1_OUT="$(
    set -euo pipefail
    set -a; . "$SECRETS/credentials.env"; set +a
    export UIM_QA_ROLE=phpunit UIM_QA_PORT="$DB_PORT"
    export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
    export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
    [[ "$DB_HOST" == 127.0.0.1 && "$DB_PORT" == 3316 && "$DB_USERNAME" == uim_qa_phpunit ]] || exit 3
    # The shared single-schema guard for ordinary runners, unchanged (A1-01).
    scripts/qa/preflight.sh >&2
    V1_SQL="$V1_SQL" VIEW_SQL="$VIEW_SQL" /usr/bin/php -d zend.exception_ignore_args=1 -d display_errors=0 -r '
        try {
            $pdo = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
                getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            echo implode("\t", $pdo->query(getenv("V1_SQL"))->fetch(PDO::FETCH_NUM)), "\n";
            echo implode("\n", $pdo->query(getenv("VIEW_SQL"))->fetchAll(PDO::FETCH_COLUMN)), "\n";
        } catch (Throwable $e) { fwrite(STDERR, "V-1 refused: ".get_class($e)."\n"); exit(4); }'
)" || refuse V-1-connection 'the handoff target, preflight.sh or the V-1 query refused (reason above)'
printf '%s\n' "$V1_OUT"
check account-schemas uim_qa_phpunit "$(tail -n +2 <<<"$V1_OUT")"
echo "for Q-1: V-1=$(head -n 1 <<<"$V1_OUT")"

echo 'A-1 READ-ONLY CHECKS COMPLETE. This is evidence for the owner, not an approval of any later step.'
```

### 3.1 What the script sends

Ten fixed statements, in this order. The script refuses unless the SHA-256 of these lines
(one per line, `\n`-terminated) is `064ab663070398e72f8d3a668f1020b8554859c7070cccc526693a6557ddeb99`
and each passes `Qa3316AuditWitness::assertReadOnly()`.

| # | Check | Connection | Statement |
|---|---|---|---|
| 1 | Server identity | root, container socket | `SELECT @@server_uuid AS server_uuid, VERSION() AS version, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset` |
| 2 | V-2 | root, container socket | `SELECT user, host, account_locked, password_expired, plugin FROM mysql.user WHERE user LIKE 'uim\_qa%' ORDER BY user, host` |
| 3–5 | V-3 | root, container socket | `SHOW GRANTS FOR 'uim_qa_phpunit'@'%'`, `… 'uim_qa_browser'@'%'`, `… 'uim_qa_browser_write'@'%'` |
| 6 | V-4 | root, container socket | `SELECT @@GLOBAL.partial_revokes AS partial_revokes, @@GLOBAL.skip_name_resolve AS skip_name_resolve, @@GLOBAL.local_infile AS local_infile, @@GLOBAL.event_scheduler AS event_scheduler` |
| 7 | V-5 | root, container socket | `SELECT USER, HOST, DB, COMMAND FROM information_schema.PROCESSLIST WHERE USER LIKE 'uim\_qa%' ORDER BY USER, HOST` |
| 8 | V-6 | root, container socket | `SELECT SCHEMA_NAME FROM information_schema.SCHEMATA ORDER BY SCHEMA_NAME` |
| 9 | V-1 | `uim_qa_phpunit`, TCP `127.0.0.1:3316`, after `scripts/qa/preflight.sh` | `SELECT USER() AS session_user, CURRENT_USER() AS matched_account, @@GLOBAL.skip_name_resolve AS skip_name_resolve` |
| 10 | V-1 account view (A1-01) | same session | `SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME` |

**Two schema views (A1-01).** Root sees every schema, so V-6 (statement 8) must return exactly
the four system schemas plus the three recorded QA schemas (`Qa3316A1Check::assertRecordedSchemas()`).
`uim_qa_phpunit` sees only schemas it holds a grant on, so its view must be exactly
`test_uim_qa3316_phpunit`. That is the single-schema rule `scripts/qa/preflight.sh` already
enforces for ordinary runners; A-1 runs it unchanged and confirms the same view with statement
10 (`assertAccountSchemaView()`). The two checks do not conflict, and neither is relaxed.

`preflight.sh` itself sends one more fixed pair as `uim_qa_phpunit`: `SELECT DATABASE(),
CURRENT_USER(), VERSION(), @@server_uuid` and a `SCHEMATA` listing.

Notes:
- The generator's `SHOW GRANTS` lines for the four Batch A/D accounts (`ADMIN[4]` … `[7]`) are
  not sent; those accounts do not exist yet.
- Revision 1's `--init-command="SET SESSION TRANSACTION READ ONLY"` is **removed**. It fails the
  strict allowlist, and a read-only transaction does not stop account or grant statements, so
  it gave no real protection. The fixed, hashed statement text is the control.
- V-2 reads no password column. V-5 omits `INFO`, so no statement text of other sessions is
  read.
- `--raw` keeps `SHOW GRANTS` output unescaped, so the V-3 evaluator sees the server's exact
  text.

## 4. Expected results and how to read them

| Check | Expected | If different |
|---|---|---|
| Commit, tree | The commit named in the approval; no tracked change | Stop |
| `/tmp/opencode` | Exists, owned by the operator, not group- or world-writable | Record; needed only from A-6 |
| QA processes | None | Stop |
| Listener | One, on `127.0.0.1:3316` | Stop |
| Container | The privately recorded 64-hex id; `running=true`; `restart=no` | Stop. If stopped, the owner decides separately whether to start it |
| Image | The exact digest reference in §1 | Stop (Q-3) |
| Mounts | `/var/lib/mysql` = the recorded volume; `/run/secrets/mysql_root_password` read-only | Stop |
| Limits, port | `805306368 1000000000 256`; `127.0.0.1:3316` | Stop |
| Network | `172.19.0.0/16 172.19.0.1 members=1` | Stop |
| Preflight | `UIM QA preflight passed (secrets omitted).` | Stop |
| V-1 | `uim_qa_phpunit@172.19.0.1`, `uim_qa_phpunit@%`, and the `skip_name_resolve` value | Not a fault. Evaluate with `Qa3316AccountCheck::connectionSource()`; Q-1 returns to the owner, with `%` as the fallback |
| Identity | `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`, `8.0.45`, a time zone, `InnoDB`, `00:00:00` | Stop |
| V-2 | Exactly three rows: `uim_qa_browser`, `uim_qa_browser_write`, `uim_qa_phpunit`, host `%`, not locked, not expired | Stop |
| V-3 | Per account: `GRANT USAGE ON *.*` and `GRANT ALL PRIVILEGES` on its own schema. Evaluate with `Qa3316AccountCheck::assertNoExistingExposure()` | Stop (R-3) |
| V-4 | `partial_revokes` 0. The other three values are recorded | Stop if `partial_revokes` is not 0 |
| V-5 | No rows | Stop |
| V-6 | `information_schema`, `mysql`, `performance_schema`, `sys` and the three recorded schemas, nothing else | Stop |

A pass means only that the environment still matches its record and nothing conflicts with
the Batch A names. It does not authorize A-2.

## 5. What A-1 feeds

- **Q-1:** V-1 and V-4 give the measured client address and `skip_name_resolve`.
- **Q-3:** the live `Config.Image`.
- **R-3:** the live grants of the three existing accounts.
- **A-0:** the 3316 instance is still the recorded one after the reboots.

After A-1 the owner records the Q-1 and Q-3 decisions in
[`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md). Any later step needs its own
approval row in the review package §9.

*A-1: NOT APPROVED, NOT EXECUTED. Phase 8.10: PENDING.*
