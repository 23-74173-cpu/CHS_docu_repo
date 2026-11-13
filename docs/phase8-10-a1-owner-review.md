# CHS SC · UIM — Phase 8.10 A-1 owner review package

| | |
|---|---|
| Date | 13 November 2026 |
| Prepared by | The coding agent. **Not independent review** |
| Source | [`phase8-10-a1-preflight-authorization.md`](phase8-10-a1-preflight-authorization.md) §3 revision 3 (findings A1-01 … A1-04), [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) |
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
is `8d2bae8c79d19cc0da0f7da4078d29aa94054d3e005fbfa091da8103f1d40365`. It is run as a file, once, after the owner signs §8:

```text
bash --noprofile --norc /path/outside/the/checkout/a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>
```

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

## 3. Corrections

### 3.1 Revision 3: findings A1-01 … A1-04 of the independent review

| Finding | What was wrong | Correction | Offline evidence |
|---|---|---|---|
| **A1-01** (HIGH) Schema verification conflict | A-1 expected three QA schemas while the shared `preflight.sh` requires one. At run time the two do not collide: `preflight.sh` runs as `uim_qa_phpunit`, which can see only the schema it holds a grant on, while V-6 runs as root, which sees all. But A-1 never said so, its V-6 check was an untested string comparison, and the account's view was confirmed only inside the shared guard | Two named, tested evaluators in `scripts/qa/qa3316-a1-check.php`. `assertRecordedSchemas()` is root's view: exactly the four system schemas plus the three recorded QA schemas, in any order. `assertAccountSchemaView()` is the V-1 account's view: exactly its own schema, confirmed by one added read-only statement in the same session (statement 10). `preflight.sh` is **unchanged** and still runs first; a test asserts its single-schema rule is intact | `Qa3316A1CheckTest`: expected set in two orders; each recorded schema missing; five unexpected names (including Batch A/D names and a case-variant); a duplicate; empty output; the one-schema ordinary-runner view refused as the root view; the account view refusing none, another, all three, or own-plus-another schema; the `preflight.sh` source rule unchanged |
| **A1-02** (MEDIUM) Docker context | Only `DOCKER_HOST` and `DOCKER_CONTEXT` were checked | Before any daemon is contacted: refuse if `DOCKER_HOST`, `DOCKER_CONTEXT`, `DOCKER_CONFIG`, `DOCKER_CERT_PATH`, `DOCKER_TLS` or `DOCKER_TLS_VERIFY` is set (names only, never values); the current context must be `default` with endpoint `unix:///var/run/docker.sock`, and that path must be a root-owned socket. First daemon contact (`docker info`) must report this host's name. Every later call uses `docker --context default`. No Docker configuration is changed | Evaluator tests for each variable, a non-default context, TCP, SSH and rootless endpoints, a non-root or non-socket path, and a daemon reporting another host. Source test: only local context reads precede the check, and every later call uses the pinned context |
| **A1-03** (MEDIUM) Git commit | The script checked for tracked changes but accepted any HEAD | The owner's full 40-hex commit is a required argument. Before any repository code is loaded, HEAD must equal it and no tracked file may differ. Then the script must be byte for byte the block in the A-1 document **at that commit** (`git show <commit>:…`), and it must be run from outside the checkout. HEAD is never approved by default | Mocked runs: a short or uppercase commit refuses `A1-03-commit-format`; an unapproved commit refuses `A1-03-commit-mismatch` with Docker never called and the refusal recorded in the evidence file. Evaluator tests: an edited script, a missing final newline, an extra line, no script block or two blocks all refuse |
| **A1-04** (LOW) Refusal reporting | Messages were free text; some failures (an unexpected command error) exited with their own status and no standard message | Every refusal prints `A-1 REFUSED [<code>]: <reason>` and exits 2. An `EXIT` trap converts any other non-zero exit into `A1-04-unexpected-failure` with exit 2. Evaluator refusals carry stable codes. Fail-fast is unchanged | Source test: 24 coded `refuse` calls, all codes in one pattern, no other exit status; mocked runs: usage, format, missing evidence folder and a missing `git` (exit 127, reported as `A1-04-unexpected-failure`) all exit 2 in the standard form |

Revision 3 also fixes one defect found while making these changes: inside a command
substitution, bash does not inherit `set -e`, so in the V-1 step a refusing `preflight.sh`
would not have stopped the V-1 query. The V-1 subshell now sets `set -euo pipefail` itself.

### 3.2 Revision 2 (earlier in this review)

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
| Setup | `set`, `umask`, `trap`, `readlink`, `mkdir -m 700` of a new evidence folder, `tee` | Creates one private evidence file under `$HOME/.local/share/uim-qa/` | No | Not printed |
| 1 Commit (A1-03) | `git rev-parse HEAD`, `git status --porcelain`, `git show <commit>:<A-1 doc>`, `cat` of the script, one evaluator | Reads the checkout and the script file | No | None |
| 2 Host | `ls -ld`, `pgrep -af` | Reads the process list | No | None |
| 3 Docker (A1-02) | `[[ -v NAME ]]` for six variables, `docker context show`, `docker context inspect --format`, `stat -L`, then `docker --context default info --format '{{.Name}}'`, `uname -n` | Local context files, then one read-only daemon query | No | Variable values are never read or printed |
| 4 Container | `docker --context default inspect --format …` (5), `docker port`, `docker network inspect --format`, `docker volume inspect --format`, `ss -ltnH` | Reads Docker metadata and the listener table. Fixed formats, so `Config.Env` is never printed | No. No `start`, `stop`, `run`, `exec`, `rm`, `create` or `update` in this step | The root-secret mount path is printed; its contents are not |
| 5 Statements | `/usr/bin/php -n -r` with the reviewed generator, `sha256sum`, the allowlist check | Builds and checks the statement text offline | No connection | None |
| 6–11 Root reads | `docker exec "$C" sh -ec '… exec mysql -uroot … -e "$1"' sh "<fixed statement>"` | One non-interactive client per statement over the container's own socket | `docker exec` starts a short-lived client process only. The statements are `SELECT`/`SHOW` only | The root password is read from the read-only secret mount **inside** the container into `MYSQL_PWD` of that one process; never printed or copied to the host |
| 12 V-1 | subshell: source the private handoff, `preflight.sh`, two PDO `SELECT`s (V-1 and the account's schema view) | Connects as `uim_qa_phpunit` to `127.0.0.1:3316` | No. `preflight.sh` runs only `SELECT`s and refuses unless the identity matches; no test, migration or reset | The password exists only in that subshell's environment; on error only the exception class is printed |

Statement check: all ten statements pass `Qa3316AuditWitness::assertReadOnly()` (checked
offline on 13 November; SHA-256 of the list `064ab663…eb99`). `SET SESSION TRANSACTION READ ONLY` fails it. The script's `bash -n`
syntax check passes. Neither check ran a command against Docker or MySQL.

Words checked absent from what the script sends to MySQL or Docker: `CREATE`, `ALTER`, `DROP`,
`GRANT` (as a statement), `REVOKE`, `INSERT`, `UPDATE`, `DELETE`, `TRUNCATE`, `SET`, `KILL`,
`FLUSH`, `RESET`, `docker start|stop|run|rm|restart|update`.

## 5. Preconditions and refusal conditions

**Preconditions.**
1. The owner signs the A-1 row in §9 with the full 40-hex commit, an approval id and an
   expiry.
2. The container is already running. A-1 never starts it.
3. No QA runner, browser harness, `artisan serve` or Playwright process is running.
4. HEAD is exactly the approved commit and no tracked file differs (A1-03).
5. The operator has the container id from the private provisioning record.
6. The script is saved outside the checkout and run as a file with `bash --noprofile --norc`.
7. No Docker endpoint, context, config or TLS variable is set; the current context is
   `default` (A1-02).

**Refusal conditions** (each is enforced by the script, in this order, and reported as
`A-1 REFUSED [<code>]: <reason>` with exit 2): wrong usage, commit or id format; script inside
the checkout; evidence folder cannot be created; HEAD is not the approved commit; tracked
changes; the script differs from the approved document; a QA process running; a Docker
override variable set; context not `default`; endpoint not the local socket; socket not
root-owned; daemon not this host; container
missing; container id differs; **not running**; restart policy changed; image differs; mounts
differ; limits differ; publication differs; container networks differ; network differs;
listener is not exactly `127.0.0.1:3316`; statement text hash differs; a statement fails the
allowlist; server UUID, version, engine or UTC offset differs; accounts differ from the three
recorded; existing grants differ or reach a planned schema; `partial_revokes` is not 0; a
`uim_qa%` session is open; root's schema view differs from the recorded one; the handoff does
not target `127.0.0.1:3316` as `uim_qa_phpunit`; `preflight.sh` or V-1 fails; the account's
schema view is not exactly its own schema.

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

If the container is stopped, the script refuses at step 4 with
`A-1 REFUSED [CONTAINER-stopped]`, after only `git`, `ps`, local Docker context reads,
`docker info` and `docker inspect`. No credential is used and nothing is started.
Starting the container is a separate Docker state change. It needs its own owner approval, and
A-1 must then be re-run in full (new evidence folder), because a restart can change the
container's state and the listener.

## 9. Owner approval (left blank: NOT AUTHORIZED)

| Step | What is authorized | Approved commit (full 40-hex) | Script SHA-256 | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|---|---|
| Start container | Start `uim-mysql-qa-3316-20261111` only, if found stopped | | n/a | | | | |
| A-1 | Run the §2 script once | | `8d2bae8c79d19cc0da0f7da4078d29aa94054d3e005fbfa091da8103f1d40365` | | | | |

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
