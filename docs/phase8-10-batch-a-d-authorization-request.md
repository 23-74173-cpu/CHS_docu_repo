# Phase 8.10 — consolidated Batch A / Batch D authorization request

Prepared 12 November 2026 for owner decision. **Nothing in this document has been executed.**

**Next step (13 November):** the owner decisions are consolidated in
[`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) (Q-1 … Q-15, all PENDING), and
the only step currently requested is A-1, in
[`phase8-10-a1-preflight-authorization.md`](phase8-10-a1-preflight-authorization.md). Nothing
else in this document is requested yet.

**Revision 3 (12 November):** the author corrections for review findings F2-01 … F2-06 are in
the review package (§0A, §11). New owner decisions: Q-8 (apply the instance-lock runner patch),
Q-9 … Q-12, and the Q-1 host decision with its read-only measurements
([`phase8-10-account-host-verification.md`](phase8-10-account-host-verification.md)). D-1 now
covers `docs/patches/phase8-10-batch-d-arming.patch` plus a runner that is not yet written.
Nothing is authorized or independently reviewed.

**Revision 2 (12 November):** the author corrections for the independent review findings
F-01 … F-08 are in [`phase8-10-independent-security-review-package.md`](phase8-10-independent-security-review-package.md), §0.
- Applied locally, unarmed and offline-tested, but **not independently reviewed**:
  - `c8d9dc9`: Batch A reset and browser schema denial, plus digest-pinned image support;
  - `7f7f412`: the Batch A 3316 profile and baseline loader;
  - `162e360`: the Batch D 3316 profile.
- Still unapplied: the port-allowlist patch (`docs/patches/phase8-10-batch-a-3316-port-allowlist.patch`,
  owner step A-2), the Batch D arming patch and the instance lock.
- **Fingerprint approvals (F-05):** the pre-run baseline digest (A-5) and the post-run digest
  for `verify-existing` (A-7) are separate owner approvals, recomputed from witness evidence.
  The runner never approves its own value.

Review status: author pre-review done; the independent review is **NOT STARTED**. See
[`phase8-10-batch-a-d-safety-review-packet.md`](phase8-10-batch-a-d-safety-review-packet.md)
for the checklist and the blank single-use authorization forms.

No account was provisioned, no grant changed, no allowlist edited, and Batch D was not armed.
Every gate below is quoted from the source, not inferred:
- `scripts/qa/test-security-audit.sh`
- `scripts/qa/security-audit-console.php`
- `tests/TestCase.php`
- `tests/Feature/BatchDProtectedActionsTest.php`
- `docs/phase8-b4-batch-d-operator-handoff.md`
- `docs/phase8-b4-fresh-qa-environment-plan.md`
- `docs/QA_UNIFIED_ENVIRONMENT.md`

## What each batch proves (and what is already covered)

| Batch | Purpose | Already covered without it |
|---|---|---|
| A | The audit ledger runs on a real MySQL target with the **non-reset**, append-only rules: the sole ledger migration, then the fixed two-file tests (`SecurityAuditTest`, `SecurityAuditPolicyTest`). Ledger `down()` refuses removal; DML rollback is checked separately from schema refusal. | Both files pass on the disposable 3316 PHPUnit schema under the ordinary reset runner. That proves the behaviour, but not the non-reset procedure or deployment-style append-only restrictions. |
| D | Protected-action HTTP evidence (`BatchDProtectedActionsTest`: 27 methods / 51 cases, one physical schema per case): the 22-route guest dataset, CSRF rejection, forged scope or parent IDs, stale-session revocation, required-audit outage with rollback, media causal effects and cleanup failure, grant deltas, shared actor-failure history. | Partly covered by adapted Feature suites (QA-8.9-05, QA-8.10-17, PasswordPolicyTest) and browser acceptance. It is not a substitute for the prepared Batch D cases or true parallel races. |

## Batch A — request

**Target (choose one; both need approval):**
- **A1:** reuse the 3316 instance (`uim-mysql-qa-3316-20261111`, MySQL 8.0.45, UUID
  `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`) with a **new** schema dedicated to Batch A, for
  example `test_uim_qa3316_audit`. It must never be shared with the reset PHPUnit schema,
  because the reset runner would wipe the ledger.
- **A2:** a separately provisioned instance on an allowlisted port. **Corrected 12 November
  (revision 2, C-2):** no allowlisted port is free.
  - 3311 to 3314 are bound by stopped containers (`uim-mysql-personal-folder-fresh`,
    `uim-mysql-phase2-qa` / `uim-mariadb-release-safety`, `uim-mysql-unified-qa`,
    `uim-mysql-qa-nov2026-v2`).
  - 3315 is superseded Option B, and 3306 is a host MySQL on all interfaces.

  A2 would therefore need a separately approved container removal or allowlist change. A1 is
  the only target available without that.

**Accounts and grants:**
1. A Batch A runner account (for example `uim_qa_audit@%`), granted **only on the Batch A
   schema**. `security-audit-console.php::grantCapabilities()` requires SELECT, INSERT, UPDATE
   and DELETE, and accepts only schema-level grants from its allowlist. No global grants
   besides USAGE, and no access to any other schema.
2. A SELECT-only witness account on the same schema, for read-only evidence (plan stage 5b).
   The runner's grants are confirmed through the bootstrap-admin attestation, never inferred
   from the witness.
3. Both are created by one reviewed bootstrap-admin SQL script. Credentials go only into the
   private handoff directory (0700, files 0600), never into a checkout.

**Source changes needed for A1 (separately reviewed; full text and safety review in
[`phase8-10-batch-a-3316-preparation.md`](phase8-10-batch-a-3316-preparation.md) §5):**
- `security-audit-console.php` line 112 allows ports `3306|3311|3312|3313|3314|3315`. Option
  A1 needs `3316` added, together with its source-contract test
  (`tests/browser/security-audit-qa-source.test.mjs` currently asserts that 3316 is *excluded*;
  it would assert inclusion for that schema only), plus an explicit deny of the 3316 reset
  schema `test_uim_qa3316_phpunit`.
- **Added 12 November after inspection:** `test-security-audit.sh:162` requires the expected
  image to be exactly `mysql:<version>`, and `validateContainer()` compares it with Docker's
  `Config.Image`. The 3316 container runs the digest-pinned
  `mysql:8.0.45@sha256:4af1f881…c2ff`, so A1 also needs a reviewed one-line change accepting
  an optional exact `@sha256:<64 hex>` suffix. With only the port change, the runner would
  refuse 3316.
- Both changes alter the source manifest, so `UIM_QA_APPROVED_SOURCE_SHA256` must be
  re-measured and approved.
- Under option A2 no source change is needed, as long as that instance is created from a
  tag-only image reference.

**Gates already enforced by the runner (unchanged):**
- `UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1`, `UIM_QA_ALLOW_TESTS=1`, `UIM_UNIFIED_QA=1`,
  role `phpunit`, `APP_ENV=testing`, loopback MySQL.
- The schema matches `test_uim_*`, is not any browser schema, and equals the declared PHPUnit,
  expected and disposable schema.
- The account matches the expected account and is not root. Port, MySQL version and server
  UUID equal their expected values.
- `UIM_QA_BASELINE_SYNTHETIC_ONLY=1` and `UIM_QA_NO_COMPETING_WRITERS=1`.
- `UIM_QA_APPROVAL_ID` (8–80 characters) and `UIM_QA_APPROVAL_EXPIRES_AT`, at most 1 hour ahead.
- No `DATABASE_URL`, `DB_URL`, `DB_SOCKET` or fixture flags. Private runtime caches; no `.env`
  in the runtime.
- The shared lock file descriptor must resolve to the expected per-target lock.

**Execution order (each step its own approval):**
1. Read-only pre-checks: container identity, port binding, no competing writers.
2. Bootstrap-admin SQL: create the Batch A schema, the runner account and the witness account.
3. Write the private handoff and verify it with redacted output.
4. (A1 only) commit the reviewed allowlist change and its source-test update.
5. Baseline: migrate the frozen non-ledger baseline into the empty Batch A schema; no seed and
   no reset. *Missing baseline means stop, not initialize.*
6. `test-security-audit.sh apply-and-test`, one invocation, within the approval window: the
   sole ledger migration, then the two fixed test files.
7. Read-only witness evidence: grants, schema inventory, ledger row counts and CHECK metadata.
   No row dumps.
8. Optionally, a later `verify-existing` run: no migration, tests only, against the retained
   ledger.

**Expected database mutations:**
- Steps 2 and 5: the new schema, its two accounts, and baseline tables.
- Step 6: the `security_audit_events` table plus the synthetic rows the two test files append.
- Nothing outside the Batch A schema. The PHPUnit, browser and browser-write schemas are
  untouched.

**Cleanup and rollback:**
- The ledger is append-only by design and `down()` refuses removal. There is no in-place
  rollback.
- Disposal means dropping the dedicated Batch A schema and its two accounts, under a separate
  controlled-disposal approval and after the evidence is preserved.
- On any unexpected result: stop, keep the schema and evidence, never retry automatically.

## Batch D — request

A full retarget design (case naming and lifecycle, grants, destructive operations, harness
changes, review and procedure) is in
[`phase8-10-batch-d-retarget-plan.md`](phase8-10-batch-d-retarget-plan.md). Nothing there is
executed.

**Existing prepared plan** (source only; never executed). Defined in
`scripts/qa/local-qa-batch-d.php` and asserted by `tests/Unit/LocalQaDatabaseTest.php`:
- **Selection:** `tests/Feature/BatchDProtectedActionsTest.php`, **27 test methods / 51 cases**.
  The data providers `rejectedProofs`, `archiveFamilies` and `protectedRoutes` expand the
  datasets; the plan refuses if the counts change.
- **Isolation:** `fresh-physical-schema-per-case`. **51 schemas, `<base>_c01` … `<base>_c51`**,
  one per case. Real commits are required (no enclosing rollback transaction). Each case's
  schema and ledger are retained, and audit evidence is never truncated.
- **Per-case runtime** (`configurationForCase`):
  - an isolated runtime outside the checkout, and a new 32-byte application key per case;
  - file cache and locks, array session, array mail, sync queue, no external services;
  - private `documents` and `public` disks under the runtime.
- **Gates that stay:**
  - `LocalQaBatchD::application()` refuses unconditionally ("No environment flag can arm it").
  - `BatchDProtectedActionsTest::createApplication()` also refuses before boot.

**Blocking fact: the plan is bound to Option B.** `scripts/qa/local-qa-database.php` fixes:
- port **3315**, base schema `test_uim_local_b4d_20261106`;
- account `uim_local_b4d@172.30.90.1`;
- MySQL 8.0.45, `CURRENT_ROLE()` = NONE, scheduler OFF, and a pinned ledger migration digest.

Option B is **SUPERSEDED — NOT VERIFIED** and must not be resumed. So Batch D cannot run as
written. Before any execution it needs a reviewed retarget.

**Target decision (owner):**
- **D1 (recommended):** a new reviewed profile for the 3316 instance (`uim-mysql-qa-3316-20261111`,
  UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`):
  - base schema `test_uim_qa3316_batchd`, so per-case schemas are
    `test_uim_qa3316_batchd_c01` … `_c51`, all matching the disposable `test_uim_*` pattern;
  - a dedicated runner account granted on **one case schema at a time**: an escaped `cNN` grant
    just before the case, revoked after its evidence. *(Revised 12 November: the earlier
    "single wildcard grant or 51 explicit grants" option is withdrawn, because the shared
    preflight requires the account to see exactly one schema; see the retarget plan §3.)*;
  - a SELECT-only witness.
- **D2:** a newly provisioned instance under the fresh-QA plan, isolated network, with the same
  per-case naming.

**Prerequisites (handoff §7), in order, each separately approved:**
1. Independent review of the retargeted profile (constants, identity expectations, grant check,
   ledger digest) and its unit tests. Keep the 27-method / 51-case inventory check.
2. Bootstrap-admin SQL (to be written for review, not executed): create the runner and witness
   accounts and their grants. The schemas are created per case by the reviewed harness, or up
   front by bootstrap, as the review decides.
3. Review and run the 52-migration baseline per case schema; no seed beyond the case fixtures.
4. **Review and arm a Batch D harness** that replaces both refusals in a reviewed change, not by
   deleting a guard or adding an environment flag. It supplies GD support, the exact target and
   the exact per-case selection.
5. An owner-authorized run window: 51 case runs. Stop on the first unexpected result and
   preserve evidence. Correct fixture defects without weakening assertions.

**[CORRECTED 12 November, review of bundle v2]** Prerequisite 2's "created per case by the
reviewed harness" and step 5's bare "51 case runs" are superseded by the retarget plan §0. The
bootstrap admin creates every schema and grant; the owner-approved D-3 bootstrap prepares and
verifies the baseline; the runner executes exactly one case and provisions nothing. The
witness then collects post-run evidence. The admin revokes only after confirming the runner
session has ended, never by killing it. An independent observation verifies the revocation
before the owner records the terminal state against an owner-approved head. A separate
custody owner account (C-1) and a decision on the witness observation grants (Q-14) are
additional prerequisites. None of these is authorized by this request.

**[ADDED 12 November, review of bundle v3]** Each D-3 case window also includes one read-only
login as the runner account after the revoke (the runner probe, V-7), so the approval must
name it. If the owner wants event completeness verified for a case, an owner-approved event
contract for that case must exist before its window (Q-15); without one, the witness evidence
records completeness as NOT VERIFIED.

**Expected mutations:** in each `_cNN` schema only: baseline tables, the case's synthetic
fixtures, the protected-action writes and the ledger rows. Media effects go only to that case's
private runtime storage. Nothing touches the PHPUnit, browser, browser-write or protected
schemas.

**Cleanup:** the schemas and ledgers are retained for evidence review. Disposing of the 51
schemas, the runtimes and the two accounts needs a separate controlled-disposal approval.
Never retry a committed-but-pending result automatically.

## Minimum authorization requested now

1. Choose target **A1** or **A2** for Batch A.
2. Approve the bootstrap-admin SQL that creates the Batch A schema, runner and witness. It is
   now written for review (preparation doc §3–§4, including the stage-2 DDL revoke) and not
   executed.
2a. Approve a reviewed 3316 baseline driver (preparation doc §6 step 5). The only reviewed
   driver today is Option B's `LocalQaDatabase::baseline()`, which is bound to 3315.
3. For A1, approve the port-allowlist line and the digest-pinned image line, plus their
   source-test updates, with an independent review.
4. Approve one Batch A `apply-and-test` window with an approval id and a ≤1 h expiry.
5. Choose Batch D target **D1** or **D2**, and approve the independent review of the retargeted
   Option-B-free profile plus the Batch D harness (no execution). Option B itself must not be
   resumed.

Phase 8.10 stays **PENDING** until these runtime security items are evidenced or explicitly
waived by the owner.
