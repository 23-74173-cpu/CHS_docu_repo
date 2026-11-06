# Phase 8.9 — Batch A pre-execution review

5 November 2026. **BLOCKED. No database execution requested or performed.**

### Subsequent source-only comparator correction

The user separately authorized correcting the finding in §3. The current helper
now strictly matches the exact approved CHECK name/token sequences, preserving
literal values and every parenthesis; unsupported renderings fail closed. Added
regressions and existing offline guards pass 48 tests. See
[the current correction record](phase8-b4-implementation-results.md) for exact paths,
verification and remaining metadata-rendering limitations. The original finding
and decisions below remain the historical pre-correction review; no live evidence
was gathered or earlier independent review automatically granted to the new source.
Handoff/isolation/baseline/grants/lock/execution gates remain BLOCKED or unverified.
Next: independent source review, not a runner launch or execution approval.

This independent source/configuration-presence review supersedes the earlier
conditional runner-readiness statement for execution approval. Foundation source
remains implemented; neither source checks nor this review establish MySQL acceptance.
No Batch A source, handoff, privileges, migration or rollback policy was changed.

## 1. Decision

| Item | Decision | Evidence / limit |
|---|---|---|
| A. Protected QA handoff | **BLOCKED** | UIM_QA_SECRET_DIR and independent approval fields absent in the current process; no private-path search or credential-file read. |
| B. Disposable database isolation | **BLOCKED** | No approved endpoint/schema/account/UUID/container supplied; loopback and naming rules in source are not live isolation evidence. |
| C. Existing schema baseline | **BLOCKED** | No approved baseline digest/provenance or fresh schema/migration evidence; no DB connection authorized. |
| D. Runner safety | **BLOCKED** | Fixed scope and isolation guards inspected, but CHECK comparison is lossy; reproduction below. Shared-lock behavior has not been exercised end-to-end. |
| E. Migration scope | **VERIFIED — source only** | Only CREATE TABLE security_audit_events, with driver/version/strict-mode checks; down unconditionally throws before SQL. Actual baseline compatibility unverified. |
| F. Database grants | **BLOCKED** | Effective grants/current roles have not been queried; provisioning/design records are not evidence of actual permissions. |
| G. Exact execution command | **NOT READY** | Conditional command templates supplied below, but no verified target/approval record and runner blocker unresolved. |
| H. Database execution | **NOT PERFORMED** | No runner, preflight, PDO/app bootstrap, SQL, migration or Feature test launched. |
| I. Recommendation | **BLOCKED** | Resolve handoff/evidence and source-review blocker first; do not request migration/test execution approval now. |

## 2. Handoff and target evidence

A presence-only check of 25 required nonsecret selectors/identity/configuration
fields found **all 25 absent**. No values, passwords, tokens or private locations
were printed. Because UIM_QA_SECRET_DIR was absent, no directory/file metadata could
be verified and no machine-wide search was attempted. Absence in this process does
not prove a protected handoff exists nowhere on the machine.

Missing groups:

- UIM_QA_SECRET_DIR; UIM_QA_ROLE; UIM_TEST_DISPOSABLE_DB; DB_CONNECTION, DB_HOST,
  DB_PORT, DB_DATABASE, DB_USERNAME.
- UIM_QA_EXPECTED_CONTAINER_ID, IMAGE, VOLUME, CURRENT_USER, PORT, SERVER_UUID,
  MYSQL_VERSION, PHPUNIT_DB, PHPUNIT_USERNAME (each with UIM_QA_EXPECTED_ prefix).
- UIM_QA_APPROVED_HANDOFF_SHA256, BASELINE_SHA256, MIGRATION_SHA256, SOURCE_SHA256
  (each with UIM_QA_APPROVED_ prefix); UIM_QA_APPROVAL_ID and
  UIM_QA_APPROVAL_EXPIRES_AT.
- UIM_QA_BASELINE_SYNTHETIC_ONLY and UIM_QA_NO_COMPETING_WRITERS.

The loader derives role/disposable bindings after validating the protected handoff;
do not invent them to clear this report. Required handoff keys and independent
operator fields are specified in [implementation results](phase8-b4-implementation-results.md#required-protected-handoff-and-separate-execution-approval).
Directory/file ownership, 700/600 modes, no-symlink traversal, provenance, completed
handoff state and independently approved digest all remain unverified.

**Actual QA identity:** unavailable, not inferred from ordinary application defaults.
The intended contract is mysql/testing, 127.0.0.1, one approved port in
3306/3311/3312/3313/3314, an independently identified disposable test_uim_* PHPUnit
schema/account, exact CURRENT_USER/version/server UUID and dedicated container/volume.
Historical mysql:8.0.45/resource documentation is not current container evidence.
Development, retained/browser, staging and production isolation is NOT VERIFIED.

## 3. Independent runner review

Confirmed actual files:

- `scripts/qa/test-security-audit.sh` — only apply-and-test/verify-existing; no extra
  arguments. Rejects missing/conflicting handoff/approval settings and URL/socket/cache
  overrides. Parses raw key=value data, not shell source. Builds an allowlisted child
  environment and private runtime. No protected handoff was opened during this review.
- `scripts/qa/security-audit-console.php` — validates lock/context/digests, invokes
  selected-field Docker inspect, then unchanged preflight.sh (which **opens PDO**),
  isolated Laravel boot, identity/grants/baseline checks, sole migration if approved,
  fixed PHPUnit child, schema/count postflight and redacted summary.
- `scripts/qa/preflight.sh` — inspected only, not invoked. Live identity/schema
  visibility queries at lines 45–57 are database operations even though read-only.
- `scripts/qa/test-phpunit.sh` — reference only, not called by the new path. Its
  migrate:fresh/Tinker setup remains unsuitable for this no-reset scope and unchanged.
- `tests/TestCase.php` — preserves existing target/config/live-identity/grant checks.
  Isolated no-folder branch requires the exact two classes, validated inherited
  context and testing state; forbids destructive/cached-state/outer-transaction traits.
  Other tests retain parent boot and FolderProvisioner::ensureAll.

Shared locking uses the existing uid-owned mode-700 directory, SHA-256 of mysql,
loopback host, port and schema, no-follow directory-relative open, mode-600 single-link
file, exclusive nonblocking flock, inherited FD and fresh contender probe. No unlink.
Source protocol matches the old runner; **actual lock ownership/contention and child
inheritance are not verified**. No lock was acquired by this review.

Reviewed indirect application boot/provider/console scheduling, factory, writer and
both Feature files. Console boot registers schedules but does not run schedule:run.
No HTTP/browser/queue worker or seeder dispatch exists in the selected path.
The factory creates only new Users; writer uses their owning connection/transaction.
Feature setup does not clear tables. Test write hooks allow run-namespaced new Users,
tracked fixture updates/deletion and ledger INSERTs; unrelated writes/ledger edits/DDL
are rejected through that Laravel connection. Raw PDO and uncooperative external
writers remain outside this hook, as documented.

### Blocking source finding: CHECK comparison is not exact

`scripts/qa/security-audit-console.php:307–311` normalizes CHECK clauses by removing
`_[a-z0-9]+` before a quote and then removing all whitespace/backticks/parentheses
and lowercasing. This changes literal values and erases logical grouping, not just
MySQL's formatting/charset introducers. `ledgerSchema()` compares these normalized
strings at lines 473–478, so distinct constraints can compare equal.

Database-free reproduction included helper definitions only, then invoked the private
normalizer via ReflectionMethod with synthetic strings. Both collisions reproduced:

1. `phase IN ('database_commit')` versus `phase IN ('database_other')`.
2. `(a = 1 OR b = 1) AND c = 1` versus `a = 1 OR (b = 1 AND c = 1)`.

Each pair has different inputs but identical normalized output. Existing guards
count 15 CHECKs but do not test semantic normalization differences. A separately
approved source-only correction and positive/negative regression coverage must retain
literal contents and grouping before treating exact schema validation as verified.
An independent baseline digest is an additional gate, not justification to accept
a lossy exact-schema checker. **No fix or test-source change was made here.**

## 4. Migration and rollback contracts

Exact migration:
`database/migrations/2026_11_05_230000_create_security_audit_events_table.php`.

Source creates only the dedicated InnoDB ledger: 24 columns, nine indexes, 15 CHECKs,
no foreign keys, data clearing, unrelated DDL, seed, backfill or privilege change.
The migration uses its resolved MySQL connection; **it does not independently bind
the target to the approved disposable schema**. That binding belongs to the guarded
runner/configuration checks; never invoke it standalone.

Compatibility requires verified MySQL >=8.0.16 (not MariaDB), strict SQL mode,
compatible JSON/CHECK semantics and an existing reviewed application baseline with
all unrelated migrations already recorded. None was server-verified here.
Apply mode requires both ledger and its marker absent; existing mode requires both
present and matching. Any partial/mismatched state must stop for separate review.

- **DML rollback acceptance:** real commit/savepoint boundaries; mutation and required
  events must roll back together on domain/insert/payload failure. Independent denial
  observations commit only after rollback. Authored tests are not executed evidence.
- **Schema rollback acceptance:** direct migration-instance down must throw
  LogicException before SQL; compare ledger schema/count and migration bookkeeping.
  The current down source unconditionally refuses. Do not run global rollback/reset.
- **Recovery/disposal:** MySQL CREATE TABLE is not transactionally undone by DML
  rollback. A failed migration may leave table/marker disagreement; a failed test run
  may leave committed synthetic rows and auto-increment gaps. Preserve evidence and
  stop; no automatic retry, DROP, marker deletion, repair, cleanup or restore authority.

## 5. Proposed execution plan — NOT AUTHORIZED OR READY

### Stage 0: local review without a DB connection

Supply the existing protected selector and independently reviewed nonsecret operator
record, never credentials in chat/repository. Validate metadata/provenance privately;
resolve the source finding under separate source-only approval. Re-run scoped static
checks, review exact source/migration digests and all indirect calls. No new account,
schema, container or handoff may be substituted. Do not guess CURRENT_USER's host part.

### Stage 1: separately authorized read-only environment/baseline verification

**Not performed and not implicitly authorized by this report.** Need fresh evidence
from the exact independently supplied target/account: container identity/binding/volume,
server schema/account/version/UUID, strict mode/UTC, CURRENT_ROLE and effective grants;
existing table engines/definitions/indexes/FKs/triggers/events/counts, required Users
schema and full migration bookkeeping. No user-row dump or secret-field query.

The intended SQL scope includes SELECT DATABASE(), CURRENT_USER(), VERSION(),
@@server_uuid, CURRENT_ROLE(), TIMEDIFF(NOW(), UTC_TIMESTAMP()); SHOW GRANTS FOR
CURRENT_USER(); information_schema metadata; SELECT id,migration,batch FROM migrations
ORDER BY id; reviewed per-table counts and SHOW CREATE TABLE. These are **DB
operations**, not offline configuration checks, even when they cannot change rows.

The existing runner has **no read-only-only mode**: both modes eventually run writing
tests, and apply mode first runs DDL. Do not launch either mode or directly invoke the
helper/preflight to gather missing evidence. Obtain independently reviewed operator
evidence, or separately review/authorize an exact scoped read-only collection method
after the handoff exists. No runnable collector or target-complete read-only command
is approved here. Record the baseline digest in the helper's canonical format only
after independent review; do not trust an automatically accepted self-reported digest.

Grant acceptance: no global/cross-schema/role-derived privileges; source permits global
USAGE plus reviewed schema-scoped grants. QA needs SELECT/INSERT/UPDATE/DELETE and CREATE
for apply mode. Actual capabilities remain unknown. QA schema-owner ALL does not prove
deployment runtime ledger SELECT/INSERT-only; no GRANT/REVOKE is proposed.

### Stage 2: one future migration/test invocation, separately approved

After Stages 0–1 and all blockers resolve, bind exact target, source/migration/baseline
digests, no-competing-writer evidence, approval ID and <=1-hour UTC expiry privately.
Then obtain explicit approval for one invocation of the confirmed runner:

```sh
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 \
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
bash scripts/qa/test-security-audit.sh apply-and-test
```

If and only if the ledger is already applied and exact baseline approved, the separately
authorized alternative is:

```sh
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 UIM_QA_ALLOW_TESTS=1 \
bash scripts/qa/test-security-audit.sh verify-existing
```

**verify-existing is not read-only.** Both modes run exactly:

1. `tests/Feature/SecurityAuditTest.php` (14 cases).
2. `tests/Feature/SecurityAuditPolicyTest.php` (8 cases including provider expansion).

Helper selection: PHPUnit --no-configuration, vendor autoload bootstrap, no result
cache, no parallelization, private JUnit output; 22 cases expected with both classes.
Only apply mode dispatches migrate --database=mysql --realpath with the sole absolute
PHP migration path above and --no-interaction. No standalone Artisan authority.

Expected DB writes: one ledger table plus one migration marker in apply mode; new
run-namespaced synthetic Users, fixture-only field changes and one own-fixture deletion;
valid committed audit INSERTs; deliberate failed/rolled-back operations and possible ID
gaps. Both modes retain committed fixtures/audit evidence. No unrelated provisioning,
reset, seed, ledger deletion or post-run table cleanup. Local runtime/log/JUnit evidence
is private and retained; locks are not unlinked. Unknown commit outcomes require review,
not blind retries. A repeated run needs a new baseline and exact authorization.

## 6. Checks performed and stop boundary

- Required docs, actual runner/helper/preflight/reset source, migration, test setup,
  both foundation files and direct boot/factory/writer dependencies inspected.
- Existing Graphify queried explicitly; graph lacks newer Batch A relationships,
  so findings were established from current source; no regeneration.
- Current nonsecret environment-presence check: 25/25 selected fields absent.
- PHP -l: six source files passed. Bash -n: runner/reset/preflight passed.
  Embedded Python parsed with ast.parse only; no launcher body executed.
- `node --test tests/browser/security-audit-qa-source.test.mjs tests/browser/security-audit-source.test.mjs`:
  15 passed. These checks do not cover the demonstrated semantic-normalization defect.
- Reflection-only synthetic normalizer probe reproduced two collisions; no app boot,
  database, credential or handoff access. No Feature suite or pure PHPUnit rerun;
  earlier 59/310 results remain historical, not fresh execution in this review.

Final preservation check: all ten reviewed QA/test/migration/writer source files
remain byte-identical to the review-start hashes. Four changed review/status documents,
46 local link references, whitespace and git diff --check passed.
Only review/status documentation changed. No implementation, protected handoff,
database/grants, B/C, landing, commit/push, deployment or execution-approval change.

**STOP.** Supply the existing protected handoff/independent evidence and resolve the
source-review finding under separate authorization first. Do not request or grant
migration/test execution on the basis of this blocked report.
