# Phase 8.9 — conditional read-only QA evidence approval request

## Historical target packet superseded — do not execute

The owner selected [fresh isolated QA preparation](phase8-b4-fresh-qa-environment-plan.md)
on 5 November 2026. Preserve this 3313 recovery packet as evidence only; its update/
start/connection requests are no longer the selected workflow and were never approved.
Do not reuse historical selectors, credentials, volumes or IDs. Future fresh-instance
read-only collection needs an explicitly rebound and independently reviewed SQL/
identity/collector packet; this document does not authorize textual target substitution.

5 November 2026. **PROPOSED ONLY. Nothing below is execution authorization.**
No collector implementation exists under this plan. It is a bounded approval packet,
not a runnable script, preflight bypass or migration/test approval. Unfilled facts and
private handoff validation block an unconditional request to connect.

## 1. Decision and prerequisites

- Source-v3 independent review: PASS within the documented trusted OS/runtime/source
  boundary. Do not repeat it unless implementation changes.
- Protected handoff metadata verification: **BLOCKED in this pass**. Only presence
  checks were made: UIM_QA_SECRET_DIR and UIM_QA_APPROVED_HANDOFF_SHA256 are absent.
  No private path was searched, selected, statted or opened. Earlier mount-derived
  metadata is historical evidence, not operator authorization.
- Handoff schema compatibility: **UNKNOWN**. Documented template incompatibility is
  known, but actual keys/missing fields were never inspected.
- Resource compatibility: **CHANGES REQUIRED**, based on recorded exact-container
  metadata, not fresh service inspection in this pass.
- Read-only collector: **BLOCKED pending operator facts and review of the exact
  implementation**. The operation list below is ready for conditional operator
  consideration; it must not be described as a ready-to-run approved collector.

No new secret/handoff, DB account, environment, runner alteration or grant change is
proposed as an automatic recovery action. The 3314 environment is excluded entirely.

## 2. Exact identity envelope

These identifiers come from [the recorded recovery evidence](phase8-b4-existing-qa-environment-recovery.md),
not a new discovery pass. Revalidate equality before any approved operational step.

| Field | Recorded candidate / required independent value |
|---|---|
| Container | `uim-mysql-unified-qa` |
| Exact container ID | `09cd26b629372803018bedb3d8788d574464fcba69e3e795618c0b256151eba7` |
| Data volume | `uim-mysql-unified-qa-data` |
| Image tag | `mysql:8.0.45` |
| Image ID | `sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff` |
| Endpoint/schema | `127.0.0.1:3313` / `test_uim_qa_phpunit` — intended target, live state unverified |
| Private selector | `UIM_QA_SECRET_DIR=<OPERATOR_SELECTED_EXISTING_PRIVATE_DIRECTORY>`; never paste actual location in repo/chat |
| Fixed handoff basename | credentials.env, relative to that selector; no caller-selected alternate file |
| Expected server UUID | `<INDEPENDENT_EXPECTED_SERVER_UUID>` |
| Expected server version | `<INDEPENDENT_EXPECTED_MYSQL_VERSION>`; historical candidate 8.0.45 |
| Authorized collection account | `<OPERATOR_APPROVED_EXISTING_QA_USERNAME>`; historical candidate uim_qa_phpunit, not yet authorized/verified |
| Exact account identity | `<INDEPENDENT_EXPECTED_CURRENT_USER_WITH_HOST>`; do not infer a host suffix |
| Secret authority | `<PRIVATE_CREDENTIAL_USE_AUTHORIZATION_REFERENCE>`; no password values in approval text |
| Handoff provenance/digest | `<TRUSTED_OPERATOR_PROVENANCE_REFERENCE>` / `<INDEPENDENT_APPROVED_HANDOFF_SHA256>` |
| Runtime/collector | `<TRUSTED_CLEAN_LAUNCHER_REFERENCE>` / `<REVIEWED_COLLECTOR_PATH_AND_DIGEST>` |
| Expected baseline | `<HISTORICAL_SYNTHETIC_BASELINE_REFERENCE_OR_EXPLICIT_UNKNOWN_DISPOSITION>`; collector observations are not self-approval |
| Approval window | `<APPROVAL_ID>`, `<UTC_START>`, `<UTC_EXPIRY>`, `<OPERATOR>`; one exact attempt, no automatic retry |
| Private evidence | `<OPERATOR_APPROVED_OUTSIDE_REPOSITORY_EVIDENCE_DIRECTORY>`; location withheld |

There is **no verified SELECT-only DB account**. Historical provisioning gives the
PHPUnit owner schema ALL. If the operator elects that existing account for collection,
approve its use explicitly with a fixed-query collector/read-only transaction, and
record that it remains a write-capable credential. Transaction mode is defense in
depth, not removal of grants or permission for other code to run. If a true SELECT-only
account is required but unavailable, stop for separate credential/grant authorization;
do not silently use root, browser credentials or create a replacement account.

## 3. Non-database compatibility comparison and minimum correction

| Item | Historical evidence | Batch A requirement | Security impact | Minimum safe correction / owner |
|---|---|---|---|---|
| Memory | 0/unlimited | 805306368 bytes (768 MiB) | QA can exhaust host resources; new runner refuses | Separately approved existing-container configuration update; no runner change |
| CPU | NanoCpus 0/unlimited | 1000000000 (1 CPU) | Unbounded compute contention; runner refuses | Existing-container --cpus 1, operator approval |
| Pids | null/no explicit limit | 256 | Process exhaustion; runner refuses | Existing-container --pids-limit 256, operator approval |
| Swap | Not established by recorded discovery | Provisioning profile uses memory-swap=768m; runner directly checks memory/CPU/pids only | Host memory/swap risk; must not assume observed | Explicitly include same 768m total memory+swap ceiling in proposed resource update and inspect result; fail if unsupported |
| Selector | Unset in this process; prior private mount-derived handoff exists | Explicit approved UIM_QA_SECRET_DIR outside repo | Wrong handoff/target if inferred | Operator supplies existing selector privately; no file/code change |
| Ownership/modes/path | Earlier final directory/file owner/700/600/single-link checks passed | Current uid, safe no-follow ancestors, exact file, no partial files | Link/race/unauthorized-file risk | New authorized metadata validation after selector; do not chmod/chown automatically |
| Provenance/integrity | No independent digest/reference available here | Independently approved SHA-256 and trusted provenance | Hashing an unknown file alone does not authenticate it | Operator supplies original approved record; approved verifier compares without disclosing bytes/digest |
| Handoff required fields | Actual contents uninspected | Exact 14 required field names in recovery report; four browser fields tolerated/ignored | Missing/unknown keys safely reject | Private field-name/shape attestation; actual missing fields UNKNOWN, never fabricate |
| Resume-template extra keys | provision.sh may emit UAT_PASSWORD and UIM_QA_SEED_PASSWORD | Batch A does not accept either | Broader secret bundle rejected intentionally | If confirmed present: separately approve a narrow reviewed parser disposition or protected role-specific export design; no edits/copies/filtering now, no blanket ignore |
| Grant escaping | Provision source grants on unescaped schema underscores | Actual partial_revokes OFF requires all schema underscores escaped; ON permits exact literal | OFF pattern can grant access to future matching schemas | Read-only grant/mode evidence first; if broad, separately approve exact literal-scope grant correction by DBA; no change proposed for execution here |
| Account/capabilities | uim_qa_phpunit with schema ALL is historical source intent | Exact approved CURRENT_USER, role NONE, only target visible; CRUD, CREATE for future apply | Historical intent is not effective privilege proof | Operator identity attestation plus approved fixed reads; never weaken grant parser |
| Baseline | Historical reset-based test successes | Existing approved synthetic schema/migrations/count fingerprint, no partial ledger state | Reset/import would destroy preserved evidence | Recover provenance, collect reviewed metadata; discrepancies stop, no automatic baseline approval/setup |

Code remediation is **not presently established as necessary**: source review passed.
Only if actual private handoff shape proves incompatible may a separate narrowly
scoped source/protected-configuration proposal be considered. Do not turn an unknown
handoff into a confirmed missing-field claim.

## 4. Approval A — private metadata/provenance and shape validation only

Operator action required now: privately provide the existing UIM_QA_SECRET_DIR for
the exact 3313 container and trusted provenance/digest record, and explicitly authorize
the following validation. Do not publish the selector or credentials.

1. No-follow metadata walk from / through the selected absolute directory: owned by
   root/current uid, no unsafe writable ancestors except the permitted root sticky
   convention; final directory current-owner mode 700. Exact credentials.env must
   be regular, no symlink, mode 600, current-owner, one link, bounded size <=65536;
   reject credentials.env.pending/provision.sql or unstable metadata. No root-secret
   read, unrelated search, pending-file removal, mode repair or alternate selector.
2. Provenance: compare against the **pre-existing independent** operator record.
   File-content digest/shape validation is distinct from metadata and requires
   explicit private credential-handling approval. Current agent guide prohibits
   reading credentials; an operator-owned verifier may provide a signed/redacted
   attestation, or obtain a narrowly scoped policy authorization before agent access.
   This plan alone grants no credential-file read and implements no verifier.
3. Proposed attestation: field-name sets and presence/duplicate/malformed booleans,
   unknown-key names only, target-tuple equality booleans, approved-digest match and
   provenance-reference match. No values/passwords/lengths/hashes/private paths.
   Parse data, not shell; never source/eval or reconstruct missing credentials.
4. If a required field is absent or an unsupported UAT key is present, stop for a
   separate reviewed disposition. Do not edit the handoff or credentials to fit.

Approval A authorizes neither Docker mutation/start nor DB authentication.

## 5. Approval B — exact existing-container limits and start (separate opt-ins)

**Proposed only; NOT run or authorized.** Prior source approval is not service approval.
The operator must separately approve both the resource change and service start;
approving collection alone does not approve these writes.

Revalidate exact ID/name/image/data-volume/loopback binding using selected Docker
inspect fields only. No Config.Env/full inspect/secret-mount output/container logs.
Confirm stopped state, no port conflict and exclusive operational ownership; fail
on any mismatch. Never select by port alone or use a similarly named container.

Exact proposed configuration correction on the existing full ID:

```sh
docker update --memory 768m --memory-swap 768m --cpus 1 --pids-limit 256 \
  09cd26b629372803018bedb3d8788d574464fcba69e3e795618c0b256151eba7
```

Inspect selected resource fields and confirm exact limits, unchanged volume/image/
binding/ID. If host/daemon rejects a limit, STOP; no recreation, weaker fallback or
automated rollback. Exact proposed service start after those conditions pass:

```sh
docker start 09cd26b629372803018bedb3d8788d574464fcba69e3e795618c0b256151eba7
```

No docker run, compose up, provision create/--resume, restart loop, volume operation,
exec or root authentication. Starting MySQL may perform engine recovery/log writes;
it is **not a read-only operation**. Never auto-stop it on failure/completion; stop
would need explicit authority too. Verify running state and bound listener through
selected Docker/OS metadata; no SQL readiness polling or repeated credential attempts.
Service running alone is not DB identity/grant/baseline acceptance.

## 6. Approval C — exact read-only evidence collection

### Collector implementation gate

Approve `<REVIEWED_COLLECTOR_PATH_AND_DIGEST>` only after an isolated standalone
implementation is separately supplied/reviewed. No existing QA runner/preflight/helper
entry point or Laravel/Artisan/PHPUnit boot is a substitute. Use trusted no-ini PHP or
an equivalently reviewed client with explicit connection settings, no .env/default
fallbacks and credential use only from the approved private mechanism. No passwords
in arguments/history/process output. No mysql client history, init commands, automatic
reconnect or credentials retries. Native prepares; no multi-statements/dynamic SQL.

Hold the existing shared uid/mysql/127.0.0.1/3313/test_uim_qa_phpunit exclusive
nonblocking no-follow lock through collection/evidence; create only its conventional
owned directory/file if explicitly included in Approval C, never unlink it. Match
the existing namespace and inherited-FD/independent contender checks. Operator must
exclude uncooperative writers as well. This is an OS lock operation, not a grant to
run the QA runner. No lock operation is performed by this document.

After A/B and completed identity envelope, authorize one connection attempt to
127.0.0.1:3313/test_uim_qa_phpunit as the explicitly selected existing QA account.
Connection timeout 3 seconds; total collector budget 60 seconds, abort without retry
or alternate endpoint/account. A failure must retain only redacted code/stage evidence.

### Session controls and fixed SQL allowlist

The following are **proposed SQL**, not executed. Session controls and transaction
begin/rollback are explicitly requested here; they change session state, not schema
or data. No claim that SELECT alone prevents server connection/log bookkeeping.

```sql
SET SESSION max_execution_time = 5000;
SET SESSION lock_wait_timeout = 3;
START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY;
SELECT DATABASE(), CURRENT_USER(), VERSION(), @@server_uuid, CURRENT_ROLE(),
       @@SESSION.sql_mode, @@SESSION.time_zone,
       TIMEDIFF(NOW(), UTC_TIMESTAMP()), @@GLOBAL.partial_revokes;
```

Compare identity with independent expected values **before all remaining reads**.
Unknown role, UUID/version/schema/account/UTC/strict-mode mismatch stops. Record
partial_revokes as observed evidence; never change it to make a grant acceptable.
If READ ONLY/session controls are unsupported, stop, never retry read-write.

```sql
SHOW GRANTS FOR CURRENT_USER();
SELECT SCHEMA_NAME FROM information_schema.SCHEMATA
 WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')
 ORDER BY SCHEMA_NAME;
SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION, ROW_FORMAT
 FROM information_schema.TABLES
 WHERE TABLE_SCHEMA = 'test_uim_qa_phpunit' ORDER BY TABLE_NAME;
SELECT COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE,
       COLLATION_NAME, COLUMN_DEFAULT, EXTRA, TABLE_NAME
 FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = 'test_uim_qa_phpunit' ORDER BY TABLE_NAME, ORDINAL_POSITION;
SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, NON_UNIQUE,
       INDEX_TYPE, SUB_PART, IS_VISIBLE
 FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = 'test_uim_qa_phpunit'
 ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE, ENFORCED
 FROM information_schema.TABLE_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = 'test_uim_qa_phpunit'
 ORDER BY TABLE_NAME, CONSTRAINT_NAME;
SELECT t.TABLE_NAME, t.CONSTRAINT_NAME, c.CHECK_CLAUSE, t.ENFORCED
 FROM information_schema.TABLE_CONSTRAINTS t
 JOIN information_schema.CHECK_CONSTRAINTS c
   ON c.CONSTRAINT_SCHEMA=t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME=t.CONSTRAINT_NAME
 WHERE t.CONSTRAINT_SCHEMA='test_uim_qa_phpunit' AND t.CONSTRAINT_TYPE='CHECK'
 ORDER BY t.TABLE_NAME, t.CONSTRAINT_NAME;
SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME,
       UNIQUE_CONSTRAINT_NAME, UPDATE_RULE, DELETE_RULE
 FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA='test_uim_qa_phpunit' ORDER BY TABLE_NAME, CONSTRAINT_NAME;
SELECT COUNT(*) FROM information_schema.TRIGGERS
 WHERE TRIGGER_SCHEMA='test_uim_qa_phpunit';
SELECT COUNT(*) FROM information_schema.EVENTS
 WHERE EVENT_SCHEMA='test_uim_qa_phpunit';
```

Require only the approved non-system schema visible; reject views/non-InnoDB tables,
triggers/events or >200 tables. Metadata absence can also mean insufficient visibility;
never infer a stronger privilege conclusion than the account proves. Unresolved broad/
role-derived grants stop collection before application-table reads. No grant repair.

Only after `migrations` is confirmed a base InnoDB table with expected columns:

```sql
SELECT id, migration, batch FROM `test_uim_qa_phpunit`.`migrations` ORDER BY id;
```

For each **validated and independently approved** base-table identifier from the
bounded table inventory, these are the only allowed query templates:

```sql
SHOW CREATE TABLE `test_uim_qa_phpunit`.`<APPROVED_BASE_TABLE>`;
SELECT COUNT(*) FROM `test_uim_qa_phpunit`.`<APPROVED_BASE_TABLE>`;
ROLLBACK;
```

`<APPROVED_BASE_TABLE>` is a non-runnable placeholder: fixed schema, identifier regex
`\A[a-z][a-z0-9_]{0,63}\z`, membership in the approved inventory and <=200 entries
are mandatory before construction. Never accept arbitrary CLI identifiers or a view.
The final ROLLBACK occurs once after collection or on failure and closes only this
read-only transaction; no schema rollback is authorized. Timeout on any count stops
without widening budgets/privileges or running ANALYZE/EXPLAIN against user data.

This collects the baseline's definition/count/migration inputs and ledger table/marker
state/CHECK rendering. No user/document/audit row contents, passwords or hashes may
be selected. No SELECT *, routines, stored-function calls, OUTFILE/DUMPFILE, file
reads, lock functions, DDL, DML, admin commands or test statements. If ledger table
and marker disagree, report partial state and stop; never repair, DROP or fake a marker.
No baseline is approved simply because the collector can compute its digest.

### Non-SQL metadata allowlist

Selected Docker fields only: exact ID/name/tag/image ID/running state/data-volume
name/binding/memory/MemorySwap/NanoCpus/PidsLimit. Selected volume name/driver/scope;
OS listener metadata for port 3313; protected selector ancestor/file metadata under
Approval A; source/collector/migration digest matches from approved independent
records; shared lock ownership/modes/contention evidence. No Docker environment,
secret mount sources, private storage, logs, dumps or process environments.
Laravel resolved-config bootstrap is **excluded**: report that acceptance still needs
a separately approved isolated configuration-verification method, not Artisan boot.

## 7. Evidence, redaction, failure and approval text

Private evidence: operator-approved outside-repo directory 700, files 600, no symlinks;
bounded output <=4 MiB per stream, <=200 tables, timestamp/approval/collector-digest
attribution. Persist only nonsecret schema/migration/count/mode/identity and parsed
capability evidence. Inspect CREATE/default/CHECK text in memory for sensitive material
and redact or refuse persistence if ambiguous. No credentials, full environment,
private selector/path, password hashes, raw driver messages/bindings or account secrets.
Grant rows may be parsed in memory; publish only scope/capability verdicts and counts,
not raw grants. Evidence paths/references stay private; chat/repo receives only stage,
match booleans, counts, blockers and approval reference. No screenshots or dumps.

If any independent input is missing, no authentication or service action. One failure
ends authority; no retries, cleanup, replacement, alternate service or credential use.
Do not auto-stop/update a service to undo an outcome. Retain authorized redacted
evidence and seek separate recovery authority.

Operator request (fill placeholders privately; approve stages individually):

> I confirm the existing exact container/volume and 3313/schema identity envelope in
> §2. I provide the approved existing private selector, provenance and independent
> values privately. I approve [A: exact metadata/attestation scope] / [B1: exact
> resource update] / [B2: exact service start] / [C: reviewed collector digest,
> one existing-account connection, §6 fixed SQL/metadata and shared-lock/evidence
> scope] for `<UTC_START>` to `<UTC_EXPIRY>` under `<APPROVAL_ID>`. Unchecked stages
> are not authorized. All placeholders must be resolved before their dependent stage.
> No runner/preflight, migration/reset/seed/test, handoff modification, credential/
> grant change, root/browser account, 3314 target, new environment, commit/push or
> deployment is authorized. These approvals do not authorize guarded Batch A execution.

**Current request remains conditional/BLOCKED** until the operator supplies the
private facts/authority and a concrete collector/verifier implementation is reviewed.
Nothing was started, connected, executed or corrected while preparing this plan.
