# Option B — owner-controlled local QA

> **Startup/testing approach SUPERSEDED — NOT VERIFIED (owner decision, 11 November 2026).**
> Phase 8.9 now uses the fresh disposable 3316 environment in
> [`QA_UNIFIED_ENVIRONMENT.md`](QA_UNIFIED_ENVIRONMENT.md). The container, volume, network,
> secrets and evidence below remain untouched. The Stage 2/3 startup steps were never
> authorized or completed; nothing here is a pass, and nothing here is authority to start
> or relay to that container. §4's Batch D and Phase 8.10 requirements are not changed by this
> decision. Whether they may use the 3316 environment is an open owner decision; see the
> 11 November entry in [`uim-remaining-work-progress.md`](uim-remaining-work-progress.md).

## Current transport amendment — source only, 6 November 2026

The historical pre-startup status below is superseded only by the actual evidence in
[the consolidated progress report](uim-remaining-work-progress.md). MySQL was separately
started and socket configuration verified; the second approved relay probe passed
process/listener/greeting/isolation/termination checks. No relay currently runs and no
application schema/account, migration, ledger or Feature acceptance is inferred.

The amended runner requires **native `3306/tcp` and `33060/tcp` mappings both null**,
with the original HostConfig request still exactly loopback 3315. It separately checks
the fixed transient user service `uim-option-b-3315.service`, not either probe unit:

- UID 1000 and all four Linux runtime UIDs, exact canonical `/usr/bin/socat1`, root-owned
  non-writable executable/ancestors, and privately pinned device/inode.
- Exact invocation, MainPID/start ticks, unit/cgroup and process argv; sole process in
  the service cgroup and sole 127.0.0.1:3315 listener owned by that PID. Any wildcard,
  IPv6, foreign or additional listener refuses. Idle observation validates the upstream
  **configuration**, not an actual live upstream connection; authenticated downstream
  identity remains a separately authorized check, not an implicit probe.
- Fixed upstream `172.30.90.2:3306`, source binding `172.30.90.1`, no arbitrary transport
  selector/native fallback; sole internal bridge/IP and exact DNS/mount/volume/resource
  expectations. Existing database schema/user/UUID/grant/TTY/source/shared-lock checks
  are unchanged.
- Ten-minute lifetime, no restart, control-group kill, five-second stop grace,
  NoNewPrivileges, TasksMax=8, null standard streams and umask 0077. Require **more than
  330 seconds** remaining before the existing 300-second PHP subprocess, including its
  owner prompt. Post-child observation requires the same live relay; failure is
  ambiguous and must preserve partial effects, not trigger rollback/replay.

Private `state.json` now additionally requires exactly this `relay` object (example
values are unresolved metadata placeholders, never permission to observe/create it):

```json
"relay": {
  "unit": "uim-option-b-3315.service",
  "invocation_id": "<APPROVED_32_HEX_INVOCATION>",
  "pid": "<APPROVED_INTEGER_PID>",
  "start_ticks": "<APPROVED_INTEGER_LINUX_START_TICKS>",
  "exe_path": "/usr/bin/socat1",
  "exe_device": "<APPROVED_INTEGER_DEVICE>",
  "exe_inode": "<APPROVED_INTEGER_INODE>"
}
```

The four integer placeholders must be JSON integers, not strings. Missing/extra keys,
old states and substitutions refuse. The runner never refreshes pins or starts/stops
a relay. A new independently approved invocation needs a separately approved state;
no environment flag or successful discovery silently redefines expected identities.
The trusted-local-OS/same-user/root/Docker-admin limitations remain. Snapshot checks
are not continuous monitoring, a guarantee of atomic service lifetime, or proof of
firewall/egress protection. Timer expiry/loss during operations remain live-acceptance
gates. Source review/results and the next exact activation/read-only-verification
packet are maintained only in the consolidated report. Do not run historical setup,
runner or disposal commands as authority from this document.

**6 November 2026: credentials and stopped resources provisioned under separate owner
approvals; startup NOT authorized. Nothing here grants a live-operation approval.**
The separate local runner implements `inspect`, `baseline`, `ledger`, and `dispose`.
Batch D and portal execution are **unarmed**, as detailed below. No MySQL startup,
database connection, migration, Feature execution or portal session has occurred.

### Latest — Stage 1 timestamp correction; Stage 2 approval boundary

The volume's observed `2026-11-06T10:23:57+08:00` represents the same instant as
`2026-11-06T02:23:57Z`. `local-qa.py` now parses explicit-offset RFC 3339 timestamps
and compares UTC instants, not raw spellings. Calendar errors, missing zones,
malformed offsets and unsupported leap-second spellings refuse. Fractional seconds
are preserved exactly (including nanoseconds); differing instants do not collapse
through datetime microsecond truncation. All other identity/isolation checks remain.

Focused verification: **13 offline local Python tests and 3 local Node source checks
PASS**, plus Python AST and whitespace checks. Regressions first reproduced offset
rejection, unequal formatting and acceptance of impossible calendar/clock values.
No app boot, secret reads, MySQL connections or guarded Feature tests were used.

Stage 2 metadata preflight **PASS** against the existing container (created 2026-11-06T02:23Z; Docker lifecycle metadata later shows one run, 2026-11-06T09:03Z to 2026-11-07T03:04Z, exit 0, restarts 0 — see the 11 November entry in the consolidated tracker; it is not "never-started"):

- Container ID: `264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd`.
- Network ID: `a4498be70c367c1dcd09f607d2721d63d45b246ff7044c56329525c1139ab4cf`.
- Dedicated volume: `uim-mysql-local-b4d-20261106-data`; creation instant as above.
- Image index and Linux/amd64 descriptors, labels, two mounts, internal subnet/static
  IP configuration, loopback publication, limits and restart policy are unchanged.
- Private-directory/file metadata remains UID 1000 / 0700 / 0600, no symlinks,
  one link per credential file; contents/hashes were not read.
- No competing 3315 listener/reservation observed. Runtime network reachability and
  MySQL settings are not established by this stopped-container metadata check.

**STOP before startup.** Proposed exact operation, requiring new owner approval:

```bash
/usr/bin/docker --host unix:///var/run/docker.sock start \
  '264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd'
```

Expected effects: entrypoint reads the existing root-secret mount, initializes MySQL
system files/accounts in the dedicated volume, then starts mysqld and activates the
configured networking. It does not create the application QA schema/account. These
writes are not transactionally reversible; preserve partial initialization on failure,
with no automatic restart, authentication retry, down(), deletion or recreation.

The Stage 2 approval scope should separately include a **bounded readiness wait
(maximum 120 seconds)** and read-only local-socket server verification. Do not run a
test or baseline runner to probe readiness. Inspect lifecycle/network metadata and
redacted readiness/error summaries only, never raw logs that could expose credentials.
After readiness, a single explicitly authorized local-root identity/settings query
using the mounted secret inside the new container may select:

```sql
SELECT VERSION() AS version, @@server_uuid AS server_uuid,
       CURRENT_USER() AS current_user, CURRENT_ROLE() AS current_role,
       @@GLOBAL.sql_mode AS global_sql_mode,
       @@SESSION.sql_mode AS session_sql_mode,
       @@GLOBAL.time_zone AS global_time_zone,
       @@SESSION.time_zone AS session_time_zone,
       @@default_storage_engine AS storage_engine,
       @@GLOBAL.partial_revokes AS partial_revokes,
       @@GLOBAL.event_scheduler AS event_scheduler,
       @@GLOBAL.local_infile AS local_infile;
```

Require 8.0.45, the reviewed six modes, literal +00:00, InnoDB, partial_revokes=0,
event_scheduler=OFF and local_infile=0; capture the new server UUID as an observation,
not inferred authorization. Verify active host publication remains sole loopback
3315, sole internal-network membership and unchanged volume/mounts/resources. Secret
bytes must never enter host argv, outputs, reports or hashes. That connection is NOT
approved yet. Schema/account/grant creation, migrations, ledger writes, Feature tests
and serving each retain their later distinct owner-approval boundary.

## 1. Trust and fixed target

This is a separate owner-local workflow, not an alternate invocation of the strict
launcher or Batch A runner. Their files/source-v3 gates remain unchanged; unauthorized
`apply-baseline` still refuses. New source files naturally invalidate old whole-tree
integrity approvals; Option B neither generates nor exports an execution approval.

Typed terminal confirmation records **owner consent**, not cryptographic authorization
or independent source/runtime attestation. The owner must trust the local OS, PHP,
Docker socket, checkout and terminal, exclude competing writers and newly generate
QA-only credentials. A matching password format cannot prove it was never reused.
Do not use this tool on an untrusted/shared host. A hostile same-user process, root,
Docker administrator or automated pseudo-terminal is outside this consent boundary.

| Item | Exact proposed value |
|---|---|
| Container | `uim-mysql-local-b4d-20261106` |
| Volume | `uim-mysql-local-b4d-20261106-data` |
| Network | `uim-mysql-local-b4d-20261106-net`, internal bridge, sole container |
| Network candidate | `172.30.90.0/28`, gateway `.1`, DB `.2`; check route conflicts first |
| Endpoint | `127.0.0.1:3315` only; no alternate-port fallback |
| Schema/account | `test_uim_local_b4d_20261106` / `uim_local_b4d@172.30.90.1` |
| Image | Official `mysql:8.0.45`, owner-verified platform/image bytes; `--pull=never` |
| Schema/session | utf8mb4 / utf8mb4_unicode_ci; strict=true, no modes override; UTC `+00:00` |
| Private files | New owner-selected directory outside checkout, `/tmp`, `/var/tmp`; 0700 directory/0600 single-link files, safe no-follow ancestors |
| Resources | 768 MiB memory/swap total, 1 CPU, 256 pids, restart=no |

Resources exist only as recorded above; listener checks do not reserve a port. Never reuse 3313/3314,
historical QA resources, strict-launcher resources, or production/staging inputs.

## 2. Proposed setup — live commands require separate owner approval

The setup commands below are historical procedure, not permission to rerun completed
credential/resource creation. Startup and database commands remain **NOT EXECUTED**.
Stop at a collision or
missing fact. `<PRIVATE>` and `<NEW_FULL_ID>` are owner-resolved values, not defaults.
Do not paste credentials, private paths, raw inspect/environment/log output or SQL
password bindings into chat/Git. Do not use ordinary project Artisan, provision.sh,
UAT seeders, phpunit.xml or the strict launcher to set this environment up.

### A. First live operation: metadata-only collision checks

The proposed **first live command requiring owner approval** is:

```bash
/usr/bin/docker --host unix:///var/run/docker.sock container ls --all \
  --filter name=uim-mysql-local-b4d-20261106 --format '{{.ID}} {{.Names}} {{.Ports}}'
```

Then separately check the exact volume/network names, all stopped/running port
reservations, `ss -ltn 'sport = :3315'`, host/VPN/Docker subnet routes and local image
platform/ID/official provenance. No output is assumed empty. The runner deliberately
supports only the local `/var/run/docker.sock`, not remote contexts or rootless sockets.
If 3315 is unavailable or the internal bridge/loopback/NAT behavior is unsuitable,
stop; changing the finite contract needs a source amendment, not an override.

### B. Private inputs and resource creation

After explicit owner approval, generate **two different new CSPRNG secrets**, each
32 random bytes encoded as 64 lowercase hex characters. Keep `mysql-root-password`
and `runner-password` as exclusive mode-600 files under the new mode-700 `<PRIVATE>`.
Use a trusted local secret tool; never passwords in shell arguments, history or
environment dumps. This source task supplies no permission to generate them.

With the verified official version tag already present and matching the chosen image ID:

```bash
/usr/bin/docker --host unix:///var/run/docker.sock network create \
  --driver bridge --internal --subnet 172.30.90.0/28 --gateway 172.30.90.1 \
  --label chs-uim.local-qa=option-b-20261106 uim-mysql-local-b4d-20261106-net
/usr/bin/docker --host unix:///var/run/docker.sock volume create \
  --label chs-uim.local-qa=option-b-20261106 uim-mysql-local-b4d-20261106-data
/usr/bin/docker --host unix:///var/run/docker.sock create \
  --name uim-mysql-local-b4d-20261106 --pull=never --restart=no \
  --label chs-uim.local-qa=option-b-20261106 \
  --network uim-mysql-local-b4d-20261106-net --ip 172.30.90.2 \
  --publish 127.0.0.1:3315:3306 \
  --memory 768m --memory-swap 768m --cpus 1 --pids-limit 256 \
  --mount type=volume,src=uim-mysql-local-b4d-20261106-data,dst=/var/lib/mysql \
  --mount 'type=bind,src=<PRIVATE>/mysql-root-password,dst=/run/secrets/mysql_root_password,readonly' \
  --env MYSQL_ROOT_PASSWORD_FILE=/run/secrets/mysql_root_password \
  mysql:8.0.45 mysqld \
  --default-time-zone=+00:00 --default-storage-engine=InnoDB \
  --sql-mode=ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION \
  --partial-revokes=OFF --event-scheduler=OFF --local-infile=OFF --mysqlx=OFF
```

Creation is not startup approval. After metadata comparison and separate startup consent:

```bash
/usr/bin/docker --host unix:///var/run/docker.sock start '<NEW_FULL_ID>'
```

Engine startup initializes the new volume's system tables. Do not inspect logs for
passwords, auto-restart, retry authentication or import old data.

### C. New-instance local bootstrap

This stage needs owner approval for a **local socket root connection to the new full
ID only**. Privately verify exact VERSION/UUID, global/session UTC, six modes,
partial_revokes=0, scheduler=OFF, local_infile=0, no other non-system schemas and no
non-system accounts. Root metadata visibility is necessary: a restricted account's
empty-looking metadata cannot prove global absence of objects/schemas.

Privately construct one reviewed mode-600 SQL file containing only:

```sql
CREATE DATABASE `test_uim_local_b4d_20261106`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'uim_local_b4d'@'172.30.90.1' IDENTIFIED BY '<NEW_PRIVATE_RUNNER_HEX>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
  CREATE TEMPORARY TABLES ON `test\_uim\_local\_b4d\_20261106`.*
  TO 'uim_local_b4d'@'172.30.90.1';
```

No IF NOT EXISTS, wildcard account host, roles, global authority or grant option.
Confirm the actual NAT host source is `.1` rather than broadening grants on failure.
The runner never receives root credentials. Proposed private-input invocation:

```bash
/usr/bin/docker --host unix:///var/run/docker.sock exec --interactive '<NEW_FULL_ID>' \
  /bin/sh -ec 'set +x; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)"; export MYSQL_PWD; exec mysql --protocol=SOCKET --user=root --batch --raw --skip-column-names' \
  < '<PRIVATE>/bootstrap.sql'
```

Use a separately approved private precheck input first; compare results before the
CREATE input. Password bindings/output stay private. No root/witness/production secret
is accepted in the runner state. Do not connect just to see whether an unknown target works.

### D. Private state and local runner

Create `<PRIVATE>/state.json` exclusively, mode 600, after observing identities. It
has **exactly** the following keys; all angle-bracket values must be resolved privately:

```json
{
  "host": "127.0.0.1", "port": "3315",
  "database": "test_uim_local_b4d_20261106", "username": "uim_local_b4d",
  "container": "uim-mysql-local-b4d-20261106",
  "volume": "uim-mysql-local-b4d-20261106-data",
  "network": "uim-mysql-local-b4d-20261106-net", "image": "mysql:8.0.45",
  "purpose": "owner-local-option-b-only",
  "container_id": "<FULL_64_HEX_ID>", "image_id": "sha256:<64_HEX>",
  "network_id": "<FULL_64_HEX_ID>", "server_uuid": "<NEW_UUID>",
  "volume_created_at": "<APPROVED_RFC3339_CREATION_INSTANT_WITH_TIMEZONE>",
  "account_host": "172.30.90.1", "password": "<NEW_PRIVATE_RUNNER_HEX>"
}
```

This is owner-selected local state, not a signed attestation. Do not use an old handoff
or let successful observations silently redefine expected identities. Future commands:

```bash
/bin/bash -p scripts/qa/local-qa.sh inspect '<PRIVATE>/state.json'
/bin/bash -p scripts/qa/local-qa.sh baseline '<PRIVATE>/state.json'
/bin/bash -p scripts/qa/local-qa.sh ledger '<PRIVATE>/state.json'
```

Each operation stops for owner approval; no `--yes`, pipes, env approval flags or
unattended mode. Python requires stdin/stdout/stderr TTY and reads `/dev/tty`. It prints
an exact operation/container full-ID/endpoint/schema/user/volume phrase. The PHP child
also asks for the exact DATABASE operation on the controlling terminal before connection.
EOF, mismatches and missing terminals refuse. Child input carries secrets through a
bounded private pipe, never argv/env; raw failures are not printed.

Checks include exact container/image/UUID/account, sole loopback publication (X unbound),
two exact mounts, labelled local volume/creation timestamp and no other volume users
(including stopped containers), sole internal network membership, resources and server
command. SQL checks exact 8.0.45, six effective session modes, literal UTC, schema
charset/collation, InnoDB base tables, no routines/triggers/events, CURRENT_ROLE=NONE,
partial_revokes=0, scheduler/local-infile OFF and the exact two grants. Docker metadata
and owner bootstrap observations remain distinct from SQL; none proves host trust.
Volume creation timestamps may use Z or an explicit numeric offset; equivalent UTC
instants compare equally without changing the separately required volume name,
labels, driver/options, container/network IDs, publication or ownership checks.

All operations hold the existing endpoint/schema-derived exclusive nonblocking lock
namespace; the PHP child validates the inherited descriptor/inode. No lock file is
unlinked. The owner must exclude writers that do not honor this cooperative lock.

## 3. Expected changes and migration compatibility

`inspect` opens the restricted connection and configures its session, but writes no
schema/rows. `baseline` requires **no tables/views/routines/triggers/events**, creates
normal Laravel migration bookkeeping and applies exactly the reviewed 52 non-ledger
paths. `ledger` separately requires that exact repository inventory, no ledger table,
and the pinned unchanged ledger source; it applies only the ledger migration. No
seeds, reset, arbitrary path/SQL option, schema import, workers or application boot.

All 52 up/down sources were inspected without requiring/executing migration PHP.
The existing manifest/hash/extra-file and schema-dump/loaded-schema guards are reused,
not copied or relaxed. The bare-container synthetic provider and array cache surround
the normal direct Migrator; no strict authorization token is created/forged. Special handling:

- `2026_10_11_035823`: real-directory sync must run inside the reviewed synthetic scope;
  assert four `example.invalid` contacts afterwards, never insert/delete real contacts.
- `040934`, `050444`, `123037`, `124459` on 11 October: CMS/cache/model backfills need
  array cache and empty CMS; no production provider/listener boot. No CMS seed is used.
- Assignment/status/folder/version/share backfills remain normal migrations, not skipped
  markers. Empty users/documents/requests/CMS are expected; roots/contact inserts are
  deliberate database changes, not "pure DDL".
- `2026_10_24_010000`: demo-off operational config creates three committee roots plus
  Council Shared. Baseline checks root count, empty users/CMS and synthetic contacts.
- `2026_10_30_000832` makes plain root_owner_key; `000900` should take its no-op branch
  on this fresh schema. Unexpected generated/marker state is a STOP, not repair consent.
  `001000` virtual SHA-256 uniqueness and self-FK/index ordering need runtime acceptance.
- All down methods are out of scope; several intentionally refuse. No rollback/reset
  on partial DDL. MySQL 8.0.45 compatibility with the exact six modes is **not proven
  by offline checks** and remains an explicit live acceptance requirement.

## 4. Batch D and Phase 8.10 — prepared, not runnable

`scripts/qa/local-qa-batch-d.php` inventories the exact **27 methods / 51 intended
cases** by reading source only; it never includes/discovers the Feature class. It
prepares disjoint case-schema names `_c01`…`_c51` and exact method/dataset selections.
Its data-only case configuration supplies the QA-only MySQL tuple, file failure
counter cache, array sessions/mail, local private disks and empty service credentials;
it does not load/install that configuration in an Application.
**Those names are NOT accepted by the current local runner or its single-schema grants.**
`application()` and runner `batch-d`/`portal` modes unconditionally refuse. The original
`BatchDProtectedActionsTest::createApplication()` remains byte-for-byte unchanged.

Before Feature execution, a separately reviewed source integration must provide:

1. Exact finite case-schema provisioning/grants and pristine 52+ledger initialization
   per case; retain each schema's append-only evidence. No overarching transaction,
   in-place resets, audit deletion, concurrent case reuse or arbitrary schema suffixes.
2. The isolated Laravel application, no project dotenv/cache/provider fallback,
   QA-only DB resolver, GD, deterministic synthetic fixtures, private file cache,
   sessions and disks, no external HTTP/mail/OAuth/cloud activity, and fresh process
   per method/dataset. Preserve all assertions; test fixtures may still expose defects.
3. Explicit reviewed replacement of the existing preboot refusal with that harness,
   not an environment bypass or a second copy of weakened tests. Then owner consent
   for exactly those cases. No Batch A/default-suite change is needed now.

There is deliberately **no executable Batch D command to recommend yet**. Do not run
the existing Feature file directly. This is a real remaining implementation/review
blocker, not an external cryptographic-issuer requirement or runtime acceptance claim.

Phase 8.10 likewise needs the isolated application and a separate synthetic portal
population, not test-case residue. Proposed server endpoint is `127.0.0.1:8002` only
after availability checks; private sessions/storage/logs/compiled views, new QA app
key, log/array-only mail and queue isolation, and blocked external services must be
reviewed before serving. No serve/seed command is armed. Use the existing Phase 8.10
checklist in `phase8-b4-implementation-results.md`: guest/member/admin routes, responsive
layouts, keyboard/focus/error states, fresh actor proof, private downloads, assignments,
photos/cleanup and authoritative revoked sessions. Record owner sign-off separately.

## 5. Failure recovery and disposal

Stop on any mismatch, partial DDL, failed assertion, lost connection or ambiguous
commit. Preserve the new resources and bounded redacted evidence; do not retry,
repair, reset, invoke down(), reconnect to historical QA or weaken identity/grants.
If startup failed or resources are already stopped/partially removed, the runner
refuses; obtain an exact owner-approved recovery command rather than guessing.

Normal disposal is a **separate destructive approval**, never an error handler:

```bash
/bin/bash -p scripts/qa/local-qa.sh dispose '<PRIVATE>/state.json'
```

It revalidates the running resource tuple under lock, asks a second explicit
`DESTROY LOCAL-QA <full-ID> <exact-volume> <network-ID>` confirmation, then stops only
that ID, removes that container, removes only the unshared named volume, then the
exact network ID. No force/prune/globs, database DROP/reset, migration down or private
file deletion. This intentionally destroys retained local QA evidence: export approved
redacted results first. Secret retention/removal needs its own owner decision.

## 6. Offline verification

Executed 6 November 2026, source/offline only:

- `php -d sys_temp_dir=/tmp/opencode vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --do-not-cache-result tests/Unit/LocalQaDatabaseTest.php tests/Unit/FreshQaBaselineSourceTest.php`: **43 tests / 516 assertions PASS** (10 new local / 33 preserved baseline). No app boot/real PDO or migration include.
- `python3 -I -B tests/Unit/local_qa_test.py` and `fresh_qa_launcher_test.py` in the same directory: **9 + 14 PASS**. Local temp fixtures only; no live lock/credential/Docker access. Expected refusal messages are intentional.
- `node --test tests/browser/local-qa-source.test.mjs tests/browser/security-audit-qa-source.test.mjs tests/browser/security-audit-source.test.mjs tests/browser/batch-d-preparation-source.test.mjs`: **112 PASS**.
- PHP syntax and scoped Pint/Pint `--test` on the three new PHP files; Python AST on the two new Python files; Bash/JS syntax: **PASS**.
- Vite frontend build: **PASS**, final output `/tmp/opencode/option-b-isolated-build-1iEsko/build`, with a fresh empty `envDir`, `configFile:false`, `publicDir:false`, normal application inputs/Tailwind/Laravel plugins and no remote-font plugin. The final build does not load project dotenv or copy the public directory; repository build output was not overwritten. Font fetching and rendered acceptance were not exercised.
- `git diff --check` and explicit no-index whitespace checks for new task files: **PASS**.

Negative regressions first failed before implementation. They cover missing/incorrect
confirmation, non-TTY/unknown operations, unsafe state/credentials, wrong target/port,
resource sharing/publication/mounts, grants/settings, nonempty schema, schema dumps/
unexpected migrations (preserved baseline tests), and unsafe disposal. Feature gate
and finite-case/configuration source checks do not execute the prepared Feature file.

Do not discover/run the guarded Feature class. These results are not container/network/
MySQL/Feature/portal acceptance or permission for the first live command. Remaining
implementation/review gates are §4; remaining runtime gates are §2–3 and owner consent.
