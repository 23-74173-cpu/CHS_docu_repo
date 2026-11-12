# Phase 8.10 — Batch D retarget from Option B to 3316: plan (NOT EXECUTED)

Prepared 12 November 2026 for owner review. **No schema was created, the harness was not armed,
and Batch D was not run.** Option B stays **SUPERSEDED — NOT VERIFIED** and is not resumed or
edited by this plan.

**Revision 2 (12 November):** superseded in detail by [`phase8-10-independent-security-review-package.md`](phase8-10-independent-security-review-package.md), §4.
- **[APPLIED `162e360`]** The §5 profile exists as `scripts/qa/qa3316-batch-d.php`
  (`Qa3316BatchD`; the file name differs from the §5 proposal). It is additive and unarmed, and
  it provides:
  - the case and retry naming (`cNN`, `cNNrK`, K ≤ 9);
  - an anchored single-case selector, with exact argument and target checks;
  - per-case grant, revoke and visibility checks;
  - an approval window and source-digest check;
  - a fail-closed per-case ledger (`assertCanStart()`, `transition()`);
  - review-only SQL generators;
  - a 3316-only case configuration.

  `application()` refuses unconditionally.
- **Still prepared, unapplied:** the arming integration (package §6.6) and the runner
  `test-batch-d.sh`. Option B files are unchanged.

Status: **PREPARED — NOT EXECUTED — NOT VERIFIED.** Companion to
[`phase8-10-batch-a-d-authorization-request.md`](phase8-10-batch-a-d-authorization-request.md)
(option D1).

## 1. Current binding (read-only inspection)

| Source | Option B binding |
|---|---|
| `scripts/qa/local-qa-database.php` | It fixes these values: `DATABASE = test_uim_local_b4d_20261106`, `USERNAME = uim_local_b4d`, port `'3315'`, account `uim_local_b4d@172.30.90.1`, `LEDGER_SHA256 = bb7c4216…68c2e` (still equal to the ledger file). `assertServer()` requires partial_revokes = 0, event_scheduler OFF, local_infile 0, time_zone `+00:00`, CURRENT_ROLE NONE, InnoDB, utf8mb4_unicode_ci, and no routines, triggers or events. `assertGrants()` requires exactly USAGE plus one escaped schema grant of SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES and CREATE TEMPORARY TABLES. `baseline()` applies the frozen 52 paths inside `IsolatedQaContactProvider`. |
| `scripts/qa/local-qa-batch-d.php` | `plan()`: 27 methods, 51 cases, isolation `fresh-physical-schema-per-case`, `schema = LocalQaDatabase::DATABASE`. `cases()` derives `<DATABASE>_c01…_c51` from the Feature source. `configurationForCase()` builds the per-case runtime. `application()` refuses unconditionally. |
| `tests/Feature/BatchDProtectedActionsTest.php` | `createApplication()` refuses before boot. |
| `tests/Unit/LocalQaDatabaseTest.php` | Asserts the Option B constants, the 51-case inventory and both refusals. |

The retarget must leave all of the above **untouched**. It is additive: a new 3316 profile,
not an edit of Option B.

## 2. Case-schema naming and lifecycle

- **Base name:** `test_uim_qa3316_batchd`.
- **Case schemas:** `test_uim_qa3316_batchd_c01` … `test_uim_qa3316_batchd_c51`, in the order
  `LocalQaBatchD::cases()` already defines: methods in source order, each data-provider
  dataset expanded in provider order. All 51 names match
  `TestCase::DISPOSABLE_DATABASE_PATTERN`, and the longest is 26 characters, below the
  48-character limit.
- **No collision:** none of these names matches the existing unescaped 3316 grants
  (`test?uim?qa3316?phpunit`, `…?browser`, `…?browser?write`), or `test_uim_qa3316_audit`.
- **Lifecycle per case:** created empty, then baseline (the 52 frozen paths), then the ledger
  migration, then that case's fixtures and the single test case. After that the schema is
  **retained read-only**: no truncation and no reuse. A case schema is used by exactly one
  case run. A re-run uses a new, separately approved name (`…_c07r1`) and never resets the
  old one.
- **Disposal:** only after the evidence review, under a separate controlled-disposal approval.
  Drop all 51 schemas (plus any `rN`), the two accounts and the per-case runtimes.

## 3. Required schema-scoped permissions

Two dedicated accounts, created by one reviewed bootstrap-admin script. **Not executed.**

**Constraint found in the pre-review (12 November).** The shared preflight
(`scripts/qa/preflight.sh:62-64`) and the Batch A identity check
(`security-audit-console.php:457-461`) both require the account to see **exactly one**
non-system schema. Case schemas are retained, so an account granted on all 51 schemas would
fail that rule from case 2 onward. The original "51 grants up front" and "pattern grant"
options are therefore **withdrawn**.

**Recommended: one runner account, with a single-case grant window.**

```sql
-- once
CREATE USER 'uim_qa3316_batchd'@'%'    IDENTIFIED BY '<generated; private runner handoff only>'
  PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
CREATE USER 'uim_qa3316_batchd_ro'@'%' IDENTIFIED BY '<generated; separate private witness file>'
  PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;

-- per case NN, immediately before the case (bootstrap admin)
CREATE DATABASE `test_uim_qa3316_batchd_cNN` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES
  ON `test\_uim\_qa3316\_batchd\_cNN`.* TO 'uim_qa3316_batchd'@'%';
GRANT SELECT, SHOW VIEW ON `test\_uim\_qa3316\_batchd\_cNN`.* TO 'uim_qa3316_batchd_ro'@'%';

-- per case NN, after the case and its witness evidence (bootstrap admin)
REVOKE ALL PRIVILEGES ON `test\_uim\_qa3316\_batchd\_cNN`.* FROM 'uim_qa3316_batchd'@'%';
-- the witness keeps SELECT on every retained case schema for the evidence review
```

- During case `NN` the runner sees only `cNN`, so the one-schema rule holds. After the revoke,
  `SHOW GRANTS` for the runner is back to `USAGE` only. The next case checks this before its
  grant.
- `REVOKE` takes effect for new connections. The runner process must have exited (lock
  released) before the revoke, so no session keeps rights to a closed case.
- **Alternative: one account per case** (`uim_qa3316_bd_cNN`, 51 accounts, each dropped or
  locked after its case). Isolation is the same, at the cost of more credential handling. Use
  it only if the reviewer rejects grant reuse.
- **Schema creation:** the bootstrap admin creates each case schema. The runner gets **no**
  global CREATE, so it cannot create or drop schemas.
- **Excluded:** no GRANT OPTION, roles, global privileges, TRIGGER, EVENT or ROUTINE rights.
  `assertServer()` requires none to exist.
- **Grant check:** the new profile's `assertGrants(string $case)` requires exactly `USAGE` plus
  the one escaped `cNN` grant with the ten privileges above. Anything else is refused,
  including leftover grants on an earlier case.
- **No name collision with existing 3316 grants:** the reset and browser accounts have
  unescaped grants (`test_uim_qa3316_phpunit` etc., where `_` is a single-character wildcard).
  None of those patterns matches `test_uim_qa3316_batchd_cNN`, so they gain no access, and
  their preflight still sees only their own schema.

## 4. Expected destructive operations (all inside the current `cNN` only)

| Operation | Where | Why |
|---|---|---|
| CREATE DATABASE | bootstrap admin | One new empty schema per case. |
| CREATE/ALTER/DROP TABLE, CREATE INDEX, temporary tables | runner, case schema | The 52-path baseline (legacy backfills, folder-root inserts and temporary-table DDL found in the baseline review), then the ledger migration. |
| INSERT/UPDATE/DELETE on application tables | runner, case schema | The case fixtures and the protected action under test: archive, delete, grant change, revoke, media cleanup. |
| INSERT on `security_audit_events` | runner, case schema | Durable audit. Never UPDATE or DELETE. |
| Rollback of the protected-action transaction | runner, case schema | The required-audit outage cases must show no partial commit. |
| File writes and deletes | per-case runtime `documents`/`public` disks under `/tmp` | Media causal effects and the cleanup-failure case. Never `storage/` inside the checkout. |
| DROP DATABASE / DROP USER | bootstrap admin, separate approval | Disposal only, after review. |

**Never:** `migrate:fresh`, `db:wipe`, `RefreshDatabase`, `DatabaseTruncation`, TRUNCATE of any
ledger, or any write to `test_uim_qa3316_phpunit`, `_browser`, `_browser_write` or `_audit`.

## 5. Harness changes and safety checks (to be written for review; NOT written yet)

1. **New profile `scripts/qa/qa3316-batch-d-database.php`.** It mirrors `LocalQaDatabase`,
   with these constants:
   - `BASE = test_uim_qa3316_batchd`, `USERNAME = uim_qa3316_batchd`, port `'3316'`;
   - account `uim_qa3316_batchd@%`, as rendered by the measured `CURRENT_USER()`;
   - server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`, image digest
     `sha256:4af1f881…c2ff`, `LEDGER_SHA256` unchanged.

   It reuses `FreshQaBaseline::review()`, `FreshQaBaseline::assertSession()` and
   `IsolatedQaContactProvider` unchanged. `assertServer()` / `assertGrants()` take the case
   schema as an argument. It refuses any name not produced by the case plan.
2. **Case plan parameterised by profile.** Add `LocalQaBatchD::casesFor(string $base)`, and
   keep `cases()` returning the Option B names so the existing unit tests stay byte-identical.
   Alternatively, add a new `Qa3316BatchD` class that reuses the inventory parser. Either way
   the 27 / 51 inventory refusal stays.
3. **Arming.** Write a new reviewed `Qa3316BatchD::application(int $case)` that boots the app
   from `configurationForCase()`. It must check:
   - the case index is 1–51 and the schema equals `casesFor()[i]`;
   - an empty schema before the baseline;
   - the exact grants and server identity;
   - the approval id and ≤ 1 h expiry, as in Batch A.

   `BatchDProtectedActionsTest::createApplication()` changes from unconditional refusal to
   delegating to that method **only** when a reviewed runner passes the exact case index.
   With no index set, it still refuses. This is a source change under review, not an
   environment flag: `LocalQaBatchD::application()` (Option B) keeps refusing.
4. **Runner `scripts/qa/test-batch-d.sh`.** Same guard style as `test-security-audit.sh`:
   - `/bin/bash -p`, a private handoff digest and a source digest;
   - a per-case lock keyed on (3316, `cNN`), plus a global Batch D lock so cases never run in
     parallel;
   - a fresh runtime under `/tmp/opencode`, and a new APP_KEY per case;
   - exactly one `--filter` for that case's method and dataset;
   - GD present (`php -m` check).

   No reset flags, no `UIM_QA_ALLOW_UAT_FIXTURES` and no `DEMO` flags.
5. **Safety unit tests (offline):**
   - Option B constants and refusals are unchanged;
   - the 3316 profile refuses 3315, the Option B names, the reset, browser and audit schemas,
     and any `cNN` outside 01–51;
   - grant parsing refuses unescaped or broad grants;
   - `createApplication()` refuses without an index;
   - the inventory is still 27 / 51.

## 6. Review requirements

- An independent source review of the items in §5: constants, identity expectations, the grant
  parser, the ledger digest and the arming path. It must confirm Option B files are untouched
  (`git diff` empty for them).
- A review of the per-case GRANT/REVOKE template, generated from `casesFor()` as text, checking
  that every underscore is escaped.
- A re-review of the 52-path baseline manifest against the current migrations. The inventory
  is still 52 non-ledger plus 1 ledger = 53 files. Re-measure the manifest SHA. It was
  `2ec866c7…f7f4` at the Option B review, so re-measure rather than assume.
- Owner sign-off on the account model: the single-case grant window (recommended) or one
  account per case.

## 7. Proposed execution procedure (each step its own approval)

1. Read-only pre-checks: the same as Batch A §6 step 1, plus the server variables in §1
   (partial_revokes, event_scheduler, local_infile, time_zone). Stop on any mismatch; do not
   change server variables without a separate approval.
2. Land the reviewed harness, pass the offline tests, and measure the source digest.
3. Bootstrap admin: create the two accounts. Record `SHOW GRANTS` (USAGE only).
4. Write the private handoff in a new 0700 directory and record its digest.
5. Per case `NN` = 01 … 51, sequentially, inside an approved window (≤ 1 h per approval; the
   approvals may be batched):
   1. admin: confirm the runner has `USAGE` only, then `CREATE DATABASE …_cNN` and the
      `cNN` grants (§3);
   2. the runner baselines and migrates the ledger in that schema only;
   3. the runner executes exactly that case;
   4. the witness collects the inventory, the ledger count and digest, and the fixture deltas;
      then the admin revokes the runner's `cNN` grant;
   5. stop on the first unexpected result, preserve everything and report. Fixture defects
      are corrected by reviewed source changes that do not weaken assertions, then the case
      re-runs on a new `rN` name.
6. After all 51: an evidence review, then a separate disposal approval.

Batch D stays **BLOCKED** until steps 1–4 are approved and the harness review passes.
