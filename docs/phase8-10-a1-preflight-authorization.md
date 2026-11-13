# CHS SC · UIM — Phase 8.10 Batch A step A-1: read-only preflight and authorization request

| | |
|---|---|
| Date | 13 November 2026 |
| Prepared by | The coding agent |
| Source commit | `ba018c0` (revision 2 of §3 follows it) |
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
4. The operator runs the §3 script as a file with `bash --noprofile --norc`, never pasted
   into a shell. The login shell on this host is zsh.
5. The operator has the container's 64-hex id from the private provisioning record.

**Refusal conditions.** Stop at the first one, change nothing, and report:
- the container is missing, not running, or its id, image, volume, network, port binding or
  limits differ from the record;
- the server UUID or version differs;
- `scripts/qa/preflight.sh` does not print its pass line;
- `partial_revokes` is not 0, the UTC offset is not `00:00:00`, or the engine is not InnoDB;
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

| Step | What is authorized | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|
| A-1 | The read-only commands in §3, once | | | | |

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

**Revision 2 (13 November, owner-review preparation).** Revision 1 was a set of blocks to paste
into a shell, and its refusal conditions were prose. It is replaced by the single script below,
which enforces every refusal condition in order. The reasons are recorded in
[`phase8-10-a1-owner-review.md`](phase8-10-a1-owner-review.md) §3.

**How to run (only after the A-1 row in §1 is signed).** Save the block below, byte for byte,
as `a1-preflight.sh` **outside** the checkout, then run it as a file. Never paste it into a
shell.

```text
bash --noprofile --norc /path/outside/the/checkout/a1-preflight.sh <expected 64-hex container id from the private record>
```

The container id comes from the operator's private provisioning record, not from this
repository. The script refuses (exit 2) at the first failed check, and nothing after it runs.

```bash
#!/bin/bash
# Phase 8.10 A-1: read-only preflight of the isolated 3316 QA instance. NOT APPROVED.
# Run only after the owner signs the A-1 row, as a file (never pasted):
#   bash --noprofile --norc a1-preflight.sh <expected 64-hex container id from the private record>
# Every check refuses (exit 2) before the next step runs. Nothing is started, created,
# altered, granted, revoked, killed, migrated, reset or seeded.
set -euo pipefail
set +x
umask 077
export LC_ALL=C

refuse() { printf 'A-1 REFUSED: %s\n' "$1" >&2; exit 2; }

[[ $# -eq 1 && "$1" =~ ^[0-9a-f]{64}$ ]] || refuse 'usage: a1-preflight.sh <expected 64-hex container id>'
EXPECTED_ID="$1"
REPO=/home/joed/docu_repo_main
C=uim-mysql-qa-3316-20261111
NETWORK=uim-mysql-qa-3316-20261111-net
VOLUME=uim-mysql-qa-3316-20261111-data
IMAGE='mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff'
SERVER_UUID=ce0ac410-ddaf-11f1-b0a3-d6b545af897c
SECRETS="$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111"
SQL_SHA256=0fde7481b40d55e26ace0c5d87fa0a3b5b296a55d32f61abd669c290531328f4

# The Docker CLI must talk to the local daemon, not a remote or alternative context.
[[ -z "${DOCKER_HOST:-}" && -z "${DOCKER_CONTEXT:-}" ]] || refuse 'DOCKER_HOST or DOCKER_CONTEXT is set'
cd "$REPO"

EV="$HOME/.local/share/uim-qa/a1-$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -m 700 "$EV"
exec > >(tee "$EV/a1.txt") 2>&1
echo "A-1 evidence: $EV/a1.txt"

echo '== 1 host'
git rev-parse --short HEAD
[[ -z "$(git status --porcelain --untracked-files=no)" ]] || refuse 'tracked changes in the checkout'
ls -ld /tmp/opencode 2>/dev/null || echo '/tmp/opencode absent (recorded only; needed from A-6)'
! pgrep -af 'test-phpunit\.sh|test-browser\.sh|prepare-browser|test-security-audit\.sh|test-batch-d\.sh|artisan serve|playwright' \
    || refuse 'a QA process is running'

echo '== 2 container (read-only inspection)'
STATE="$(docker inspect --format '{{.Id}} {{.State.Running}} {{.State.StartedAt}} {{.HostConfig.RestartPolicy.Name}}' "$C" 2>/dev/null)" \
    || refuse 'container not found'
echo "$STATE"
read -r ID RUNNING STARTED RESTART <<<"$STATE" || true
[[ "$ID" == "$EXPECTED_ID" ]] || refuse 'container id differs from the private record'
[[ "$RUNNING" == true ]] || refuse 'container is not running; A-1 never starts it (separate owner approval)'
[[ "${RESTART:-no}" == no ]] || refuse 'restart policy changed'
[[ "$(docker inspect --format '{{.Config.Image}}' "$C")" == "$IMAGE" ]] || refuse 'image reference differs (Q-3)'
MOUNTS="$(docker inspect --format '{{range .Mounts}}{{.Destination}}|{{.Name}}|{{.RW}};{{end}}' "$C")"
echo "$MOUNTS"
[[ "$(tr -cd ';' <<<"$MOUNTS")" == ';;' \
    && "$MOUNTS" == *"/var/lib/mysql|$VOLUME|true;"* \
    && "$MOUNTS" == *'/run/secrets/mysql_root_password||false;'* ]] || refuse 'mounts differ'
[[ "$(docker inspect --format '{{.HostConfig.Memory}} {{.HostConfig.NanoCpus}} {{.HostConfig.PidsLimit}}' "$C")" == '805306368 1000000000 256' ]] \
    || refuse 'resource limits differ'
[[ "$(docker port "$C")" == '3306/tcp -> 127.0.0.1:3316' ]] || refuse 'port publication differs'
[[ "$(docker inspect --format '{{range $name, $net := .NetworkSettings.Networks}}{{$name}};{{end}}' "$C")" == "$NETWORK;" ]] \
    || refuse 'container networks differ'
[[ "$(docker network inspect --format '{{range .IPAM.Config}}{{.Subnet}} {{.Gateway}}{{end}} {{len .Containers}}' "$NETWORK")" == '172.19.0.0/16 172.19.0.1 1' ]] \
    || refuse 'network differs'
docker volume inspect --format '{{.Name}} {{.CreatedAt}}' "$VOLUME"
LISTEN="$(ss -ltnH 'sport = :3316' | awk '{print $4}')"
[[ "$LISTEN" == 127.0.0.1:3316 ]] || refuse "unexpected listener set on 3316: ${LISTEN:-none}"

echo '== 3 statements'
mapfile -t ADMIN < <(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo implode("\n", Qa3316AccountCheck::measurementSql()["admin-read-only"]), "\n";')
[[ ${#ADMIN[@]} -eq 11 ]] || refuse 'statement list changed'
V1_SQL="$(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo Qa3316AccountCheck::measurementSql()["unprivileged-source"][0];')"
IDENTITY_SQL='SELECT @@server_uuid AS server_uuid, VERSION() AS version, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset'
SQL=("$IDENTITY_SQL" "${ADMIN[0]}" "${ADMIN[1]}" "${ADMIN[2]}" "${ADMIN[3]}" "${ADMIN[8]}" "${ADMIN[9]}" "${ADMIN[10]}" "$V1_SQL")
# Exactly the reviewed text, and every statement passes the read-only allowlist, before any is sent.
[[ "$(printf '%s\n' "${SQL[@]}" | sha256sum | cut -d' ' -f1)" == "$SQL_SHA256" ]] || refuse 'statement text differs from the reviewed text'
/usr/bin/php -n -r 'require "scripts/qa/qa3316-audit-witness.php"; foreach (array_slice($argv, 1) as $q) { Qa3316AuditWitness::assertReadOnly($q); } echo count($argv) - 1, " statements pass the read-only allowlist\n";' "${SQL[@]}" \
    || refuse 'a statement failed the read-only allowlist'

# One fixed statement per root connection, over the container's own local socket.
admin_ro() {
    docker exec "$C" sh -ec 'test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot --connect-timeout=3 -N -B --raw -e "$1"' sh "$1" </dev/null
}

echo '== 4 server identity (root, inside the container)'
ROW="$(admin_ro "$IDENTITY_SQL")"; printf '%s\n' "$ROW"
read -r R_UUID R_VERSION R_TZ R_ENGINE R_OFFSET <<<"$ROW" || true
[[ "$R_UUID" == "$SERVER_UUID" && "$R_VERSION" == 8.0.45 && "$R_ENGINE" == InnoDB && "$R_OFFSET" == 00:00:00 ]] \
    || refuse 'server identity differs'

echo '== 5 V-2 accounts'
V2="$(admin_ro "${ADMIN[0]}")"; printf '%s\n' "$V2"
[[ "$(awk -F'\t' '{print $1, $2, $3, $4}' <<<"$V2")" == $'uim_qa_browser % N N\nuim_qa_browser_write % N N\nuim_qa_phpunit % N N' ]] \
    || refuse 'accounts differ from the three recorded ones'

echo '== 6 V-3 existing grants'
G1="$(admin_ro "${ADMIN[1]}")"; G2="$(admin_ro "${ADMIN[2]}")"; G3="$(admin_ro "${ADMIN[3]}")"
printf '%s\n' "$G1" "$G2" "$G3"
/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; $g = fn ($s) => explode("\n", $s);
    Qa3316AccountCheck::assertNoExistingExposure(["uim_qa_phpunit" => $g($argv[1]), "uim_qa_browser" => $g($argv[2]), "uim_qa_browser_write" => $g($argv[3])]);
    echo "V-3: no existing grant reaches a planned schema\n";' "$G1" "$G2" "$G3" \
    || refuse 'existing grants differ or reach a planned schema (R-3)'

echo '== 7 V-4 settings'
V4="$(admin_ro "${ADMIN[8]}")"; printf '%s\n' "$V4"
read -r PARTIAL SKIP_NAME LOCAL_INFILE EVENTS <<<"$V4" || true
[[ "$PARTIAL" == 0 ]] || refuse 'partial_revokes is not 0'

echo '== 8 V-5 sessions'
V5="$(admin_ro "${ADMIN[9]}")"; printf '%s\n' "${V5:-(none)}"
[[ -z "$V5" ]] || refuse 'a uim_qa% session is open'

echo '== 9 V-6 schemas'
V6="$(admin_ro "${ADMIN[10]}")"; printf '%s\n' "$V6"
[[ "$V6" == $'information_schema\nmysql\nperformance_schema\nsys\ntest_uim_qa3316_browser\ntest_uim_qa3316_browser_write\ntest_uim_qa3316_phpunit' ]] \
    || refuse 'schemas differ from the recorded ones'

echo '== 10 V-1 connection source (uim_qa_phpunit over 127.0.0.1:3316)'
(
    set +x
    set -a; . "$SECRETS/credentials.env"; set +a
    export UIM_QA_ROLE=phpunit UIM_QA_PORT="$DB_PORT"
    export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
    export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
    [[ "$DB_HOST" == 127.0.0.1 && "$DB_PORT" == 3316 ]] || { echo 'A-1 REFUSED: handoff target is not 127.0.0.1:3316' >&2; exit 2; }
    scripts/qa/preflight.sh
    V1_SQL="$V1_SQL" /usr/bin/php -d zend.exception_ignore_args=1 -d display_errors=0 -r '
        try {
            $pdo = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
                getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            echo "V-1\t", implode("\t", $pdo->query(getenv("V1_SQL"))->fetch(PDO::FETCH_NUM)), "\n";
        } catch (Throwable $e) { fwrite(STDERR, "V-1 refused: ".get_class($e)."\n"); exit(2); }'
) || refuse 'preflight or V-1 failed'
echo "V-4 for Q-1: skip_name_resolve=$SKIP_NAME local_infile=$LOCAL_INFILE event_scheduler=$EVENTS time_zone=$R_TZ"

echo 'A-1 READ-ONLY CHECKS COMPLETE. This is evidence for the owner, not an approval of any later step.'
```

### 3.1 What the script sends

Nine fixed statements, in this order. The script refuses unless the SHA-256 of these lines
(one per line, `\n`-terminated) is `0fde7481b40d55e26ace0c5d87fa0a3b5b296a55d32f61abd669c290531328f4`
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
