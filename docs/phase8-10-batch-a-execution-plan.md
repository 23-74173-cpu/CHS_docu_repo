# CHS SC · UIM — Phase 8.10 Batch A execution plan (A-3 … A-8)

| | |
|---|---|
| Date | 17 November 2026 |
| Source | A-5 accepted source-v3 `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3` (11,063 paths). A-6 `-02` accepted source-v3 `4492606ef9e7d17746be958757c56c1a1cc50100647c4b21bd4c47cc83881c15`; CHECK-parser correction source-v3 `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` — **ACCEPTED by the owner on 17 November 2026** |
| Status | **A-3 COMPLETE** (17 Nov, `UIM-QA-A3-20261117-02`, one run). **A-4 COMPLETE** (17 Nov, owner handoff). **F-1 corrected** (Q-8 ordering). **A-5 COMPLETE** (17 Nov, `UIM-QA-A5-20261117-03`; baseline fingerprint approved). **A-6 `-01` REFUSED** before baseline; **A-6 `-02` REFUSED** after baseline and ledger migration at CHECK validation; no tests. **A-6 `-03` PREPARATION BLOCKED** — source accepted, but no run: the `-02` ledger is present and `apply-and-test` refuses it; destructive reset/A-8 is not authorized. A-7 not authorized; Batch D unarmed |
| A-3 detail | [A-3 readiness §7–§8](phase8-10-a3-execution-readiness.md) is the checklist and the execution record |
| A-4 detail | [A-4 handoff procedure](phase8-10-a4-handoff-procedure.md) |
| A-5/A-7 source | [A-5 review package](phase8-10-a5-review-package.md) |

## 0. One-time activation (before A-5; owner step, no database)

1. An **independent** review of `1c35e14 … 72bcc36` **and** the Q-8 patch (package §8) records PASS.
   *Waived by the owner on 17 November 2026 (package §8.5); the agent review §8.4 is the
   review of record.*
2. Apply, in one local commit, `docs/patches/phase8-10-a5-arming.patch` and the
   `test-security-audit.sh` section (at least) of `docs/patches/phase8-10-instance-lock-runners.patch`
   (Q-8). Without the latter, the A-6/A-7 runner checks **no** instance window.
   Optional: `phase8-10-batch-a-evidence-vault.patch` (durable runner evidence for Q-13).
3. Re-run `Qa3316A5BaselineTest`, `a5-baseline-source`, `qa-instance-lock(-coverage)` and
   `security-audit-qa-source`. Re-measure source-v3 and have the owner accept **that** value
   once. It is the `UIM_QA_APPROVED_SOURCE_SHA256` for A-5 … A-7.

A-3 and A-4 need no activation: A-3 is operator SQL checked by the pure `Qa3316A3Provision`
contracts, and A-4 is file preparation.

## 1. Steps

Every live step runs inside `qa-instance-lock.py acquire exclusive 3316 -- <shell>`, under its
own approval id with an expiry of at most 60 minutes, with evidence in the owner's durable
private directory (Q-11/Q-13: retained at least 90 days or until sign-off). Any refusal or
mismatch means: stop, preserve everything, no cleanup, no replay, owner review.

| Step | Prerequisites | Source / activation | Postconditions | Evidence | Owner decision / authorization |
|---|---|---|---|---|---|
| **A-3** provision | Accepted source; evidence directory; two private secret files; empty target (no schema or account collision, no `uim_qa%` session) | None (contracts only) | `test_uim_qa3316_audit` empty; `uim_qa3316_audit@%` with the ten stage-1 privileges; `uim_qa3316_audit_ro@%` with `SELECT, SHOW VIEW`; no sessions | Preflight, stage-one SQL text (placeholders), post-state, receipt (`assertReceipt`) | **CONSUMED: `UIM-QA-A3-20261117-02`** |
| **A-4** handoffs | A-3 receipt | None | `UIM_QA_SECRET_DIR/credentials.env` (the 14 A-6 fields; runner password = the A-3 runner secret) and `UIM_QA_WITNESS_SECRET_DIR/witness.env` (exactly `UIM_QA_WITNESS_USERNAME` and `UIM_QA_WITNESS_PASSWORD`); each `0600` in `0700`, outside the checkout | SHA-256 digests only (`UIM_QA_APPROVED_HANDOFF_SHA256`, `UIM_QA_APPROVED_WITNESS_HANDOFF_SHA256`) | Owner prepares the files (no agent) |
| **A-5** baseline + pre-run witness | A-3, A-4; activation §0 | Armed A-5; accepted post-activation source | 52 frozen migrations applied, no ledger, 0 users, 4 council contacts, 4 folders | `a5-baseline-receipt.json` (or `…-failure.json`), `a5-witness-pre-run.json`; reviewer runs `qa3316-witness-recompute.py` | **COMPLETE: `UIM-QA-A5-20261117-03`**; fingerprint `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4` approved as `UIM_QA_APPROVED_BASELINE_SHA256` for A-6 |
| **A-6** ledger + security tests | Approved pre-run baseline digest; the A-4 handoff | Q-8 runner section applied; generated-cache normalization correction; CHECK-parser correction | Ledger migrated in this schema only; exactly 22 tests, 0 failures/errors/skips; `deployment_append_only: NOT VERIFIED` | Runner `launch/baseline/testing/result.json` and `junit.xml` (private runtime; vault if applied) | **REFUSED: `UIM-QA-A6-20261117-01`** (before baseline) and **`UIM-QA-A6-20261117-02`** (baseline + ledger committed, refused at CHECK validation, no tests). **`UIM-QA-A6-20261117-03` PREPARATION BLOCKED** — source accepted; no run because the `-02` ledger is present and `apply-and-test` refuses it. Recovery requires separately approved A-8 disposal/reset or a reviewed resume mode; neither is authorized |
| **A-7** grant reduction + verification | A-6 PASS | Same as A-6 | Runner reduced to `SELECT, INSERT, UPDATE, DELETE` (`stageTwoSql()`); `verify-existing` PASS; earlier ledger rows unchanged | Root `SHOW GRANTS` after the REVOKE; `a7-witness-post-run.json` (exactly the pre-run schema plus the ledger); runner result; `a7-witness-post-verify.json` (prefix-unchanged, growth only) | **Live authorization: A-7**; owner approves the post-run digest separately, for `verify-existing` (C-1/F-05) |
| **A-8** disposal | Evidence reviewed; Phase 8.10 sign-off; Q-13 retention satisfied | `disposalSql()` review text; `assertDisposalAuthorized()` refuses unconditionally | Accounts and schema dropped; private directories handled under retention | Disposal record | **Deferred**: separate owner decision and a source change to permit it |

## 2. Order inside the A-5 window

```text
acquire exclusive 3316 → launch.sh baseline → launch.sh witness-pre-run → exit the holder
(offline) recompute.py a5-witness-pre-run.json → owner approves the baseline digest
```

## 3. Order inside the A-7 window(s)

```text
acquire exclusive 3316 → root: stageTwoSql() → root: SHOW GRANTS → launch.sh witness-post-run
(offline) recompute.py a7-witness-post-run.json → owner approves the post-run digest
acquire exclusive 3316 → test-security-audit.sh verify-existing → launch.sh witness-post-verify → exit
(offline) recompute.py a7-witness-post-verify.json --previous a7-witness-post-run.json
```

The post-run digest must be approved before `verify-existing`. That approval is an owner step
between the two windows, so A-7 uses two windows (or one window held across the approval).

## 4. Current remaining actions after A-5 (17 November 2026)

A-3, A-4 and A-5 are complete. Everything below is owner-gated.

1. **A-5 COMPLETE** — `UIM-QA-A5-20261117-03`, one baseline + pre-run witness. The
   runner-independent recomputation is
   `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`, matching the witness
   field and the owner's value. The owner approved it as
   `UIM_QA_APPROVED_BASELINE_SHA256` for A-6.
2. **A-6 first attempt refused** — `UIM-QA-A6-20261117-01` exited 2 before `baseline.json`.
   Laravel generated the runtime `packages.php`/`services.php` as `0700` under the runner's
   `0077` umask; `assertGeneratedData()` requires `0600`. No ledger migration and no tests ran.
   The correction normalizes only those generated caches to `0600` before the included-file
   check. Retry requires owner acceptance of source-v3
   `4492606ef9e7d17746be958757c56c1a1cc50100647c4b21bd4c47cc83881c15` and a fresh approval
   id/window (proposed: `UIM-QA-A6-20261117-02`). The agent may invoke the approved runner;
   the runner consumes the private A-4 handoff internally.
2b. **A-6 third approval blocked** — `UIM-QA-A6-20261117-03` was issued after the owner
   accepted source-v3 `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5`.
   No run was attempted: the `-02` attempt committed the sole ledger migration, and
   `baseline()` refuses `apply-and-test` whenever `security_audit_events` exists. The runner
   has no resume mode; recovery is review followed by the separately approved A-7 path, or
   A-8 disposal/reset. Neither is authorized here. Evidence is in
   `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-03`.
3. **A-7 prerequisites** — after A-6 PASS: stage-2 REVOKE, root `SHOW GRANTS`,
   `launch.sh witness-post-run`, offline recompute, separate owner approval of the post-run
   fingerprint, then `verify-existing` with `UIM_QA_ALLOW_MIGRATIONS=0`,
   `witness-post-verify`, and the `--previous` prefix proof. A-7 needs its own live approvals.
4. **A-8** stays deferred until retention and Phase 8.10 sign-off. Batch D remains unarmed.

## 5. A-6 refusal and correction (17 November 2026)

- **Actual result:** `UIM-QA-A6-20261117-01` exited `2`. Evidence is preserved at
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-01`: `a6-result.json` is empty,
  `a6-runner.stderr` contains only the two refusal lines, and the runtime is
  `/tmp/opencode/security-audit-qa-6nglea5y`.
- **Root cause:** the runtime `packages.php` and `services.php` were generated by Laravel
  with mode `0700` (`0777 - 0077` umask). `SecurityAuditRuntime::assertGeneratedData()`
  requires owner-only `0600`. `SecurityAuditQa::application()` reached
  `verifyIncluded()` after `Kernel::bootstrap()` and refused; the shutdown guard repeated
  the same check and printed the second line.
- **Database state:** no `baseline.json`, `testing.json`, `result.json` or `junit.xml` was
  written. In `run()`, the ledger migration and PHPUnit dispatch occur only after the
  baseline write. The ledger migration was therefore not applied and no test executed.
  The A-5 baseline was not modified by this attempt; a direct live DB read was not
  performed because it would require credential access. The A-5 witness remains the
  authoritative pre-run evidence.
- **Correction:** `SecurityAuditQa::normalizeGeneratedData()` chmods only the two known
  generated caches to `0600` and revalidates their literal-array content. `application()`
  calls it after `Kernel::bootstrap()` and before `verifyIncluded()`, with a best-effort
  call on bootstrap failure so the shutdown check does not mask the original error.
- **Coverage:** `tests/Unit/SecurityAuditGeneratedDataTest.php` (1 test / 6 assertions)
  reproduces Laravel's `Filesystem::replace()` mode under `umask(0077)`, proves the
  unnormalized guard refuses, then proves normalization yields `0600`. The Node source
  guard asserts normalization precedes included-file verification. A one-off offline
  `application()` boot (synthetic runtime/lock, dummy DB password, no connection) also
  returned `environment=testing` with both caches at `0600`.
- **Source:** new source-v3
  `4492606ef9e7d17746be958757c56c1a1cc50100647c4b21bd4c47cc83881c15`, **accepted by the
  owner for `UIM-QA-A6-20261117-02`**. The old `UIM-QA-A6-20261117-01` approval is consumed;
  do not reuse it.

## 5.1 A-6 second attempt and CHECK comparator correction (17 November 2026)

- **Actual result:** `UIM-QA-A6-20261117-02` exited `2`. Evidence is preserved at
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-02`: `baseline.json` exists and matches the
  approved baseline fingerprint; `a6-result.json` is empty; `a6-runner.stderr` contains only
  `Isolated QA bootstrap refused; no retry or cleanup attempted.`; no `testing.json`,
  `result.json`, `tests.out`, `tests.err` or `junit.xml` exists. The runtime is
  `/tmp/opencode/security-audit-qa-zm23qcf_`.
- **Root cause:** the baseline and the sole ledger migration succeeded. The isolated
  `test_uim_qa3316_audit.security_audit_events` table exists. `ledgerSchema()` then refused at
  `assertChecks()` because MySQL 8.0.45 renders the approved clauses with redundant
  parentheses and `_latin1\\'…\\'` escaped literals, and rewrites `NOT (A AND B)` as
  `A <> … OR B <> …`. A disposable MySQL 8.0.45 reproduction confirmed the table's 24 columns,
  9 indexes, 15 `ENFORCED` checks and zero foreign keys matched the migration; only the
  comparator failed. PHPUnit did not run.
- **Correction:** `normalizeCheck()` now tokenizes and parses the limited expression grammar,
  discards redundant parentheses, accepts only `_latin1` escaped literals (one or two
  backslashes), and normalizes De Morgan/comparison negation. Unsupported introducers,
  unknown functions/subqueries, comments, escapes, changed literals/operators and meaningful
  regrouping still fail closed.
- **Coverage:** `tests/browser/security-audit-live-checks.json` captures the exact MySQL
  8.0.45 clauses. `security-audit-qa-source` passes 101/101, including a tampered live-literal
  rejection; `SecurityAuditGeneratedDataTest` passes 1/1 (6 assertions); `php -l` and Pint
  pass.
- **Source:** correction source-v3
  `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` was **accepted by the
  owner on 17 November 2026**. The `-02` approval is consumed; no retry, cleanup, A-7
  execution or Batch D activation occurred. `deployment_append_only` remains **NOT VERIFIED**.

## 5.2 A-6 third approval: no run because the ledger exists (17 November 2026)

- **Approval:** `UIM-QA-A6-20261117-03`; source-v3
  `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` verified against the
  checkout at commit `6e96a3f`.
- **Blocker:** `SecurityAuditQa::baseline()` requires `security_audit_events` to be absent for
  `apply-and-test` (`security-audit-console.php` `baseline()`), and the `-02` attempt already
  committed the sole ledger migration. The runner has no resume mode. A fresh
  `apply-and-test` would refuse at the baseline assertion before any test; re-running the
  migration is neither needed nor supported.
- **No destructive action:** the isolated container remains exited; its volume and all prior
  evidence were preserved. No database reset, ledger drop, migration replay, test execution,
  A-7 execution, Batch D arming, push or deployment occurred.
- **Evidence:** `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-03` records the verified
  source, baseline fingerprint `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`,
  target identity and the blocker. `UIM-QA-A6-20261117-01`/`-02` checksums still verify.
- **Recovery:** review, then either the separately approved A-7 `verify-existing` path (after
  owner approval of a post-run fingerprint) or the separately approved A-8 controlled
  disposal/reset followed by A-3/A-4/A-5 and a new A-6. No resume or reset is authorized by
  this record.
