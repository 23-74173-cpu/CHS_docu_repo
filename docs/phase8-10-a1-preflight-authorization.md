# CHS SC · UIM — Phase 8.10 Batch A step A-1: read-only preflight and authorization request

| | |
|---|---|
| Date | 13 November 2026 |
| Prepared by | The coding agent |
| Source commit | `a983615` |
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

**Intended actions.** Only the read-only commands in §3: host and Docker inspection, one
guarded identity check and one `SELECT` as the existing `uim_qa_phpunit` account, and nine
fixed `SELECT`/`SHOW` statements as the server's root account from inside the container.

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
4. The operator runs every command from `/home/joed/docu_repo_main` in **bash**, started with
   `bash --noprofile --norc`, with `set +x`. The login shell on this host is zsh, where
   `mapfile` and the output redirection in §3.1 do not work.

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
  `Qa3316AccountCheck::measurementSql()`, one statement per connection, no interactive
  session, and each statement passed `Qa3316AuditWitness::assertReadOnly()` offline.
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

Every command only reads. None contains `CREATE`, `ALTER`, `DROP`, `GRANT`, `REVOKE`, `SET
GLOBAL`, `KILL`, `FLUSH`, `docker start`, `docker stop`, `docker run` or a write to the
checkout. The one write is the operator's own private evidence file.

### 3.1 Setup (host only; no Docker, no MySQL)

```bash
bash --noprofile --norc      # then paste the rest into that bash session
set +x; set -u; umask 077
cd /home/joed/docu_repo_main
C=uim-mysql-qa-3316-20261111
EV="$HOME/.local/share/uim-qa/a1-$(date -u +%Y%m%dT%H%M%SZ)"; mkdir "$EV"
exec > >(tee "$EV/a1.txt") 2>&1

git rev-parse --short HEAD; git status --short --untracked-files=no
ls -ld /tmp/opencode
pgrep -af 'test-phpunit\.sh|test-browser\.sh|prepare-browser|test-security-audit\.sh|test-batch-d\.sh|artisan serve|playwright' || echo 'no QA process'
ss -ltnH 'sport = :3316'
```

Safe behaviour: prints the commit, tracked changes (expected none), the runtime parent's mode,
running QA processes (expected none) and the listener on 3316 (expected one, `127.0.0.1:3316`).

### 3.2 Container identity (Docker, read-only inspection)

`--format` is always used, so `Config.Env` is never printed.

```bash
docker inspect --format '{{.Id}} running={{.State.Running}} started={{.State.StartedAt}} restart={{.HostConfig.RestartPolicy.Name}}' "$C"
docker inspect --format '{{.Config.Image}}' "$C"
docker inspect --format '{{range .Mounts}}{{.Destination}} name={{.Name}} source={{.Source}} rw={{.RW}}{{"\n"}}{{end}}' "$C"
docker inspect --format '{{.HostConfig.Memory}} {{.HostConfig.NanoCpus}} {{.HostConfig.PidsLimit}}' "$C"
docker port "$C" 3306/tcp
docker network inspect --format '{{range .IPAM.Config}}{{.Subnet}} {{.Gateway}}{{end}} members={{len .Containers}}' uim-mysql-qa-3316-20261111-net
docker volume inspect --format '{{.Name}} {{.CreatedAt}}' uim-mysql-qa-3316-20261111-data
```

Safe behaviour: reads Docker metadata only. **If `running=false`, stop here.**

### 3.3 V-1 as the existing unprivileged account

The existing guard `scripts/qa/preflight.sh` runs first. It refuses unless the session is
`uim_qa_phpunit@%` on the recorded server and sees only its own schema. It runs two `SELECT`s.
No test, migration or reset is started.

```bash
V1_SQL="$(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo Qa3316AccountCheck::measurementSql()["unprivileged-source"][0];')"
(
  set +x
  set -a; . "$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/credentials.env"; set +a
  export UIM_QA_ROLE=phpunit UIM_QA_PORT="$DB_PORT"
  export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
  export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
  scripts/qa/preflight.sh || exit 2
  V1_SQL="$V1_SQL" php -d zend.exception_ignore_args=1 -d display_errors=0 -r '
    try {
        $pdo = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
            getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        echo "V-1\t", implode("\t", $pdo->query(getenv("V1_SQL"))->fetch(PDO::FETCH_NUM)), "\n";
    } catch (Throwable $e) { fwrite(STDERR, "V-1 refused: ".get_class($e)."\n"); exit(2); }'
)
```

Statement sent: `SELECT USER() AS session_user, CURRENT_USER() AS matched_account,
@@GLOBAL.skip_name_resolve AS skip_name_resolve`.

Safe behaviour: the credential stays inside the subshell and is never echoed. On any error only
the exception class is printed.

### 3.4 V-2 … V-6 and server identity as root, read-only

The statements come from the reviewed generator, not from typing. The root secret is read
inside the container, as `provision.sh` already does.

```bash
mapfile -t ADMIN < <(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo implode("\n", Qa3316AccountCheck::measurementSql()["admin-read-only"]), "\n";')
[ "${#ADMIN[@]}" -eq 11 ] || { echo 'statement list changed; stop'; exit 2; }

admin_ro() {
  docker exec "$C" sh -ec 'test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot --connect-timeout=3 --init-command="SET SESSION TRANSACTION READ ONLY" -N -B -e "$1"' sh "$1" </dev/null
}

echo '== identity'; admin_ro 'SELECT @@server_uuid AS server_uuid, VERSION() AS version, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset'
echo '== V-2';      admin_ro "${ADMIN[0]}"
echo '== V-3';      for i in 1 2 3; do admin_ro "${ADMIN[$i]}"; done
echo '== V-4';      admin_ro "${ADMIN[8]}"
echo '== V-5';      admin_ro "${ADMIN[9]}"
echo '== V-6';      admin_ro "${ADMIN[10]}"
```

Statements sent, exactly:

| Check | Statement |
|---|---|
| Identity | `SELECT @@server_uuid AS server_uuid, VERSION() AS version, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset` |
| V-2 | `SELECT user, host, account_locked, password_expired, plugin FROM mysql.user WHERE user LIKE 'uim\_qa%' ORDER BY user, host` |
| V-3 | `SHOW GRANTS FOR 'uim_qa_phpunit'@'%'`, `… 'uim_qa_browser'@'%'`, `… 'uim_qa_browser_write'@'%'` |
| V-4 | `SELECT @@GLOBAL.partial_revokes AS partial_revokes, @@GLOBAL.skip_name_resolve AS skip_name_resolve, @@GLOBAL.local_infile AS local_infile, @@GLOBAL.event_scheduler AS event_scheduler` |
| V-5 | `SELECT USER, HOST, DB, COMMAND FROM information_schema.PROCESSLIST WHERE USER LIKE 'uim\_qa%' ORDER BY USER, HOST` |
| V-6 | `SELECT SCHEMA_NAME FROM information_schema.SCHEMATA ORDER BY SCHEMA_NAME` |

Notes on safety:
- All nine statements passed `Qa3316AuditWitness::assertReadOnly()` in an offline check on 12
  November, and the command blocks passed `bash -n`. Neither check ran a command. `ADMIN[4]` … `ADMIN[7]` (`SHOW GRANTS` for the four accounts that do not exist yet)
  are deliberately **not** sent; they would only return an error.
- `--init-command="SET SESSION TRANSACTION READ ONLY"` is the one non-`SELECT`/`SHOW` text. It
  affects only that client session, ends with it and changes no server setting. It is an
  extra guard and is not relied on; whether it also blocks account statements is not
  verified. The owner may strike it.
- V-2 names no password column. V-5 omits the `INFO` column, so no statement text is read.

## 4. Expected results and how to read them

| Check | Expected | If different |
|---|---|---|
| Commit, tree | `a983615` or the later documentation commit; no tracked change | Stop |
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
