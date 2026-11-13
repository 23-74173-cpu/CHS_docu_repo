# CHS SC · UIM — Phase 8.10 A-1 owner review package

| | |
|---|---|
| Date | 13 November 2026 |
| Prepared by | The coding agent. **Not independent review** |
| Source | [`phase8-10-a1-preflight-authorization.md`](phase8-10-a1-preflight-authorization.md) revision 2 (§3), [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) |
| Status | **A-1: NOT APPROVED, NOT EXECUTED.** No Docker or MySQL connection was made to prepare this package |

Phase 8.10 is **PENDING**. Batch A and Batch D are **disabled**. Phase 9 has not begun.

## 1. Environment status: NOT LIVE VERIFIED

| Item | Recorded value | Live status |
|---|---|---|
| Container | `uim-mysql-qa-3316-20261111`, image `mysql:8.0.45@sha256:4af1f881…c2ff`, no restart policy | **NOT LIVE VERIFIED** |
| Volume, network | `uim-mysql-qa-3316-20261111-data`; `uim-mysql-qa-3316-20261111-net` (`172.19.0.0/16`, gateway `172.19.0.1`, sole member) | **NOT LIVE VERIFIED** |
| Publication | `127.0.0.1:3316 → 3306/tcp` only | **NOT LIVE VERIFIED** |
| Server | MySQL `8.0.45`, UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` | **NOT LIVE VERIFIED** |
| Schemas, accounts | three `test_uim_qa3316_*` schemas; `uim_qa_phpunit`, `uim_qa_browser`, `uim_qa_browser_write` @ `%` | **NOT LIVE VERIFIED** |
| Running state | — | **Unknown, probably stopped.** Not observed. The host rebooted at 18:38 and 21:03 on 12 November and at 18:10 on 13 November (recorded from host boot time, not Docker), and the container has no restart policy |

The values above come from the 11 November provisioning record (`docs/QA_UNIFIED_ENVIRONMENT.md`)
and earlier read-only `docker inspect` notes. None has been re-read since the reboots.

## 2. The A-1 command (exact copy)

A-1 is one script. It is copied byte for byte from §3 of the A-1 document; SHA-256 of the block
is `f3852ea6af487cee0740cc209bf34b312f6758837845227586b792ecbb85f823`. It is run as a file, once, after the owner signs §8:

```text
bash --noprofile --norc /path/outside/the/checkout/a1-preflight.sh <expected 64-hex container id from the private record>
```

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

## 3. Corrections made in this review (A-1 document revision 2)

Revision 1 of the A-1 document had these defects. All are corrected in its §3.

| # | Defect in revision 1 | Consequence | Correction |
|---|---|---|---|
| 1 | Blocks used `set -u` without `set -e`; the refusal conditions were prose only | A failed check did not stop the next command | `set -euo pipefail`, and every refusal condition is an explicit `refuse` before the next step |
| 2 | V-1 ran even if the container was stopped or not the recorded one | The `uim_qa_phpunit` password could be sent to **another** MySQL server listening on `127.0.0.1:3316`; `preflight.sh` checks the server UUID only after connecting | V-1 runs last, only after the container id, running state, image, mounts, limits, publication, network, the single loopback listener and the root-confirmed server UUID all match |
| 3 | Designed to be pasted into an interactive shell | A pasted `exit` would close the inner bash, and later pasted lines (including root `docker exec`) would run in the parent zsh | One file, run with `bash --noprofile --norc`; refuses without the expected container id |
| 4 | `--init-command="SET SESSION TRANSACTION READ ONLY"` on the root connection | Fails the strict allowlist; does not stop account or grant statements, so it suggested a protection that does not exist | Removed. The control is the fixed statement text, pinned by SHA-256 and checked against the allowlist at run time |
| 5 | Root output used `-B` without `--raw` | Batch mode escapes backslashes, so escaped grant scopes would reach the V-3 evaluator altered | `--raw` added |
| 6 | Container id was printed but not compared | Any container with the same name would pass | The id is a required argument and must match |
| 7 | V-2, V-3, V-5, V-6 results were printed for later reading | A conflict would not stop the procedure | Each is compared with the recorded state; V-3 is evaluated by `Qa3316AccountCheck::assertNoExistingExposure()` |
| 8 | `DOCKER_HOST` / `DOCKER_CONTEXT` not checked | The Docker CLI could inspect a different daemon | Refuses if either is set |

No other command was changed in meaning: the statements, the guard (`preflight.sh`) and the
credential handling are those of revision 1.

## 4. Command-by-command safety assessment

| Step | Commands | Effect | Can it change Docker or the database? | Secrets |
|---|---|---|---|---|
| Setup | `set`, `umask`, `cd`, `mkdir -m 700` of a new evidence folder, `tee` | Creates one private evidence file under `$HOME/.local/share/uim-qa/` | No | Not printed |
| 1 Host | `git rev-parse`, `git status`, `ls -ld`, `pgrep -af` | Reads the checkout and process list | No | None |
| 2 Container | `docker inspect --format …` (5), `docker port`, `docker network inspect --format`, `docker volume inspect --format`, `ss -ltnH` | Reads Docker metadata and the listener table. Fixed formats, so `Config.Env` is never printed | No. No `start`, `stop`, `run`, `exec`, `rm`, `create` or `update` in this step | The root-secret mount path is printed; its contents are not |
| 3 Statements | `/usr/bin/php -n -r` with the reviewed generator, `sha256sum`, the allowlist check | Builds and checks the statement text offline | No connection | None |
| 4–9 Root reads | `docker exec "$C" sh -ec '… exec mysql -uroot … -e "$1"' sh "<fixed statement>"` | One non-interactive client per statement over the container's own socket | `docker exec` starts a short-lived client process only. The statements are `SELECT`/`SHOW` only | The root password is read from the read-only secret mount **inside** the container into `MYSQL_PWD` of that one process; never printed or copied to the host |
| 10 V-1 | subshell: source the private handoff, `preflight.sh`, one PDO `SELECT` | Connects as `uim_qa_phpunit` to `127.0.0.1:3316` | No. `preflight.sh` runs only `SELECT`s and refuses unless the identity matches; no test, migration or reset | The password exists only in that subshell's environment; on error only the exception class is printed |

Statement check: all nine statements pass `Qa3316AuditWitness::assertReadOnly()` (checked
offline on 13 November). `SET SESSION TRANSACTION READ ONLY` fails it. The script's `bash -n`
syntax check passes. Neither check ran a command against Docker or MySQL.

Words checked absent from what the script sends to MySQL or Docker: `CREATE`, `ALTER`, `DROP`,
`GRANT` (as a statement), `REVOKE`, `INSERT`, `UPDATE`, `DELETE`, `TRUNCATE`, `SET`, `KILL`,
`FLUSH`, `RESET`, `docker start|stop|run|rm|restart|update`.

## 5. Preconditions and refusal conditions

**Preconditions.**
1. The owner signs the A-1 row in §8 with an approval id and an expiry.
2. The container is already running. A-1 never starts it.
3. No QA runner, browser harness, `artisan serve` or Playwright process is running.
4. No tracked change in the checkout; the approval names the commit.
5. The operator has the container id from the private provisioning record.
6. The script is saved outside the checkout and run as a file with `bash --noprofile --norc`.

**Refusal conditions** (each is enforced by the script, in this order): wrong usage or id
format; `DOCKER_HOST`/`DOCKER_CONTEXT` set; tracked changes; a QA process running; container
missing; container id differs; **not running**; restart policy changed; image differs; mounts
differ; limits differ; publication differs; container networks differ; network differs;
listener is not exactly `127.0.0.1:3316`; statement text hash differs; a statement fails the
allowlist; server UUID, version, engine or UTC offset differs; accounts differ from the three
recorded; existing grants differ or reach a planned schema; `partial_revokes` is not 0; a
`uim_qa%` session is open; schemas differ; the handoff does not target `127.0.0.1:3316`;
`preflight.sh` or V-1 fails.

## 6. Evidence and its preservation

- One file, `$HOME/.local/share/uim-qa/a1-<UTC timestamp>/a1.txt`, folder `0700`, file `0600`
  (umask 077), outside the checkout and outside tmpfs.
- Contents: commit, process check, container state, image, mounts, limits, publication, network,
  volume, listener, statement hash result, server identity, V-2 rows (no password column), V-3
  grants, V-4 settings, V-5 sessions (no statement text), V-6 schemas, V-1 row, and the final
  line or the refusal reason.
- Never in it: passwords, `authentication_string`, handoff contents, `Config.Env`.
- After the run, the owner records the file's SHA-256 and the approval id in the execution log.
  The file is not edited, re-run over or deleted; a re-run needs a new approval and makes a new
  folder.

## 7. Root privilege risks and mitigations

| Risk | Mitigation | Residual |
|---|---|---|
| Root can run any statement | Fixed text from the reviewed generator; SHA-256 pinned; allowlist checked at run time; one statement per non-interactive connection; no shell input | Relies on the reviewed script not being edited between review and run. Compare the saved file's SHA-256 with §2 before running |
| The root password is read | Read inside the container from the read-only secret mount, as `provision.sh` already does; only in the client process's environment | A process in the container could observe it; the container is single-purpose |
| Statements reach the wrong server | Root uses the container's own socket, so it reaches only that container's server; its UUID is checked before the TCP step | — |
| V-1 credential sent to the wrong listener | V-1 runs only after the container, listener and UUID checks; `preflight.sh` checks again | A process able to bind `127.0.0.1:3316` between the check and the connection; requires local compromise |
| `PROCESSLIST` exposes other sessions | `INFO` is not selected | Host names and user names of `uim_qa%` sessions are recorded |

## 8. Stopped-container handling

If the container is stopped, the script refuses at step 2 with "container is not running", after
only `git`, `ps` and `docker inspect` reads. No credential is used and nothing is started.
Starting the container is a separate Docker state change. It needs its own owner approval, and
A-1 must then be re-run in full (new evidence folder), because a restart can change the
container's state and the listener.

## 9. Owner approval (left blank: NOT AUTHORIZED)

| Step | What is authorized | Commit | Script SHA-256 | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|---|---|
| Start container | Start `uim-mysql-qa-3316-20261111` only, if found stopped | | n/a | | | | |
| A-1 | Run the §2 script once | | `f3852ea6af487cee0740cc209bf34b312f6758837845227586b792ecbb85f823` | | | | |

**NOT AUTHORIZED** (not requested by this package): A-2 port patch; A-3 schema and accounts; A-4
handoff; A-5 baseline; A-6 `apply-and-test`; A-7 revoke and `verify-existing`; A-8 disposal;
D-0 account model; D-1 arming patch; D-2 accounts; D-3 case windows; D-4 disposal; applying any
patch; changing `ARMED = false`.

## 10. Owner decisions Q-1 … Q-15 (summary)

The **recommendation** column is the author's. The **approved decision** column is the owner's
and is empty for every row. Full text: [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md).

| ID | Recommendation (author) | Needs A-1? | Approved decision (owner) |
|---|---|---|---|
| Q-1 | Pin `172.19.0.1` only if V-1 and V-4 support it; otherwise `%` | **Yes** (V-1, V-4) | PENDING |
| Q-2 | Keep named denials plus the exact Batch A target pin | No | PENDING |
| Q-3 | Keep exact digest equality; confirm live image | **Yes** (step 2) | PENDING |
| Q-4 | Run Batch A with `deployment_append_only` NOT VERIFIED | No | PENDING |
| Q-5 | Existing `Qa3316AuditProfile::baseline()`; launcher needed before A-5 | No | PENDING |
| Q-6 | One runner account, one per-case grant at a time | No | PENDING |
| Q-7 | Existing witness and recompute tools | No | PENDING |
| Q-8 | Review and apply the instance-lock patch before A-3 | No | PENDING |
| Q-9 | Provisioning takes the instance lock exclusively | No | PENDING |
| Q-10 | Separate owner account for ledger-head custody | No | PENDING |
| Q-11 | Durable private Batch D state folder | No | PENDING |
| Q-12 | Never kill a lingering runner session | No | PENDING |
| Q-13 | Durable private Batch A evidence folder, stated retention | No | PENDING |
| Q-14 | Least-privilege witness grants plus runner self-probe | No | PENDING |
| Q-15 | Event contracts wherever completeness is an acceptance criterion | No | PENDING |

*A-1: NOT APPROVED, NOT EXECUTED. Phase 8.10: PENDING. Batch A and Batch D: disabled.*
