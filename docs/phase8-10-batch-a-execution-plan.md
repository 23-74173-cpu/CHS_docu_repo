# CHS SC · UIM — Phase 8.10 Batch A execution plan (A-3 … A-8)

| | |
|---|---|
| Date | 18 November 2026 |
| Source | A-5 accepted source-v3 `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3`; A-6 `-02` accepted source-v5 `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at commit `75e3926` (Laravel 13 table-qualified update guard; offline 112/112). Historical source-v4 `714acf4c17c4a18ce8934ffcf4a47c32fbb3185379b8175aba8784ecb798a6a2` at `4adbdce` was used for A-6 `-01` and is superseded. |
| Status | **A-3 COMPLETE** (fresh `UIM-QA-A3-20261118-01` after `UIM-QA-A8-20261118-01`); **A-4 COMPLETE** (revalidated `UIM-QA-A4-20261118-01`); **A-5 COMPLETE** (`UIM-QA-A5-20261118-01`; baseline `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4` approved); **A-6 `-02` PASS** (`UIM-QA-A6-20261118-02`; 53 migrations, 15 CHECK constraints, 8 ledger rows, 20 fixture users, 22 tests / 115 assertions, 0 failures/errors/skips); **A-7 PASS** (`UIM-QA-A7-20261118-01`; stage-2 runner grants `SELECT, INSERT, UPDATE, DELETE`; post-run digest `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e` independently recomputed and approved; `verify-existing` 22 tests / 115 assertions, 0 failures/errors/skips; post-verify ledger prefix unchanged, growth only). The first A-7 attempt stopped at a preparation acceptance guard after the REVOKE and post-run witness succeeded; the recompute was valid and the continuation completed under the same window without retrying stage-2 or the post-run witness. Batch D unarmed; `deployment_append_only` **NOT VERIFIED**. |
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
| **A-3** provision | Accepted source; evidence directory; two private secret files; empty target (no schema or account collision, no `uim_qa%` session) | None (contracts only) | `test_uim_qa3316_audit` empty; `uim_qa3316_audit@%` with the ten stage-1 privileges; `uim_qa3316_audit_ro@%` with `SELECT, SHOW VIEW`; no sessions | Preflight, stage-one SQL text (placeholders), post-state, receipt (`assertReceipt`) | **CONSUMED: `UIM-QA-A3-20261117-02`**; fresh **`UIM-QA-A3-20261118-01`** after A-8 |
| **A-4** handoffs | A-3 receipt | None | `UIM_QA_SECRET_DIR/credentials.env` (the 14 A-6 fields; runner password = the A-3 runner secret) and `UIM_QA_WITNESS_SECRET_DIR/witness.env` (exactly `UIM_QA_WITNESS_USERNAME` and `UIM_QA_WITNESS_PASSWORD`); each `0600` in `0700`, outside the checkout | SHA-256 digests only (`UIM_QA_APPROVED_HANDOFF_SHA256`, `UIM_QA_APPROVED_WITNESS_HANDOFF_SHA256`) | Owner prepared; revalidated **`UIM-QA-A4-20261118-01`** |
| **A-5** baseline + pre-run witness | A-3, A-4; activation §0 | Armed A-5; accepted post-activation source | 52 frozen migrations applied, no ledger, 0 users, 4 council contacts, 4 folders | `a5-baseline-receipt.json` (or `…-failure.json`), `a5-witness-pre-run.json`; reviewer runs `qa3316-witness-recompute.py` | **COMPLETE: `UIM-QA-A5-20261117-03`**, fresh **`UIM-QA-A5-20261117-04`** after A-8, and fresh **`UIM-QA-A5-20261118-01`** after the 18 November A-8; fingerprint `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4` approved as `UIM_QA_APPROVED_BASELINE_SHA256` for A-6 |
| **A-6** ledger + security tests | Approved pre-run baseline digest; the A-4 handoff | Q-8 runner section applied; generated-cache normalization; CHECK-parser correction; Laravel 13 qualified-update guard | Ledger migrated in this schema only; exactly 22 tests, 0 failures/errors/skips; `deployment_append_only: NOT VERIFIED` | Runner `launch/baseline/testing/result.json` and `junit.xml` (private runtime; vault if applied) | **PASS: `UIM-QA-A6-20261118-02`** on source-v5 `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4`, fresh baseline `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`; 53 migrations, 15 CHECK constraints, 8 ledger rows, 20 fixture users, 22 tests / 115 assertions. Historical refusals `-01`, `-02`, `-03`, `-04` are preserved. A-7 later completed as `UIM-QA-A7-20261118-01` (§3b) |
| **A-7** grant reduction + verification | A-6 PASS | Same as A-6 | Runner reduced to `SELECT, INSERT, UPDATE, DELETE` (`stageTwoSql()`); `verify-existing` PASS; earlier ledger rows unchanged | Root `SHOW GRANTS` after the REVOKE; `a7-witness-post-run.json` (exactly the pre-run schema plus the ledger); runner result; `a7-witness-post-verify.json` (prefix-unchanged, growth only) | **PASS: `UIM-QA-A7-20261118-01`** on source-v5 `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4`; post-run digest `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e`; 22 tests / 115 assertions; post-verify 16 ledger rows with the earlier 8 unchanged; evidence `/home/joed/uim-qa-evidence/UIM-QA-A7-20261118-01`; `deployment_append_only: NOT VERIFIED`. First attempt stopped at a preparation guard after stage-2/witness-post-run succeeded; continuation did not retry them (§3b) |
| **A-8** disposal | Evidence reviewed; Phase 8.10 sign-off; Q-13 retention satisfied | `disposalSql()` review text; `assertDisposalAuthorized()` refuses unconditionally | Accounts and schema dropped; private directories handled under retention | Disposal record | **Owner-authorized recovery only**: `UIM-QA-A8-20261117-01` and fresh **`UIM-QA-A8-20261118-01`** logically dropped only `test_uim_qa3316_audit` and its two audit accounts; container, volume, network, image and browser/phpunit resources preserved. This is not a general reset mode or a reusable authorization |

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

## 3a. A-6 PASS after fresh recovery (18 November 2026)

The owner-authorized fresh A-8 → A-3 → A-4 → A-5 → A-6 sequence completed. No A-7,
Batch D, production database, push or deployment was touched.

| Item | Verified result |
|---|---|
| A-8 | `UIM-QA-A8-20261118-01`: logical disposal only; audit schema/accounts removed; container, volume, network, image and browser/phpunit resources preserved |
| A-3 | `UIM-QA-A3-20261118-01`: stage-1 schema/accounts restored; receipt `c7f2938f68c46f4125efc3a21c436d35dd1b30cdc1beccb5e1c0a8d4b8539f12`; receipt-order correction recorded; no SQL replay |
| A-4 | `UIM-QA-A4-20261118-01`: existing handoffs revalidated; runner `4de6d2751b0cf3ec52dfbef5c46e02b99cda15ff09aa44b22db16d3b809b4213`, witness `03ead99953a06ebf1e2354fc1637c95008605c5e0cf47c52b700ce29acbfc588`; no secret values recorded |
| A-5 | `UIM-QA-A5-20261118-01`: 52 migrations, no ledger; fresh pre-run witness; independent recomputation `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4` approved |
| A-6 | `UIM-QA-A6-20261118-02`: one `apply-and-test` run, exit 0; source-v5 `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at `75e3926`; migration digest `bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e` |
| Ledger | 53 migrations; `security_audit_events` present; 15 CHECK constraints; 8 rows; 20 fixture users; 37 tables |
| Tests | 22/22 passed, 115 assertions, 0 failures/errors/skips; JUnit and `result.json` agree |
| Post-state | No triggers, events, routines or foreign keys; no lingering `uim_qa%` sessions; audit schema/accounts present; container/volume/network/image unchanged |
| Evidence | `/home/joed/uim-qa-evidence/UIM-QA-A6-20261118-02`; `SHA256SUMS` verified; `deployment_append_only: NOT VERIFIED` |

A-7 was subsequently authorized and completed as `UIM-QA-A7-20261118-01` (§3b). Batch D
remains unarmed. A future disposal is a separate A-8 decision.

## 3b. A-7 PASS after corrected acceptance guard (18 November 2026)

Owner authorization `UIM-QA-A7-20261118-01` bound the A-7 sequence to source-v5
`8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at `75e3926`, pre-run
baseline `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`, migration
`bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e`, and the A-4 handoffs.
The documentation commit `c2950e8` is excluded from the measured source manifest, so the
fingerprint did not change. The approval window expires at `2026-11-18T07:09:35Z`; all live
steps ran before it.

| Item | Verified result |
|---|---|
| Stage-2 | `REVOKE CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON \`test\_uim\_qa3316\_audit\`.* FROM 'uim_qa3316_audit'@'%';`; runner final grants exactly `USAGE` plus `SELECT, INSERT, UPDATE, DELETE`; witness exactly `USAGE` plus `SELECT, SHOW VIEW` |
| First attempt | `UIM-QA-A7-20261118-01` applied stage-2, read root `SHOW GRANTS`, and collected `a7-witness-post-run.json` (8 rows, IDs 1,3,5,7,8,9,10,14; max 14). The offline recompute exited 0 and produced `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e`. The script's acceptance guard then incorrectly required `max_id=8` and exited 1. Stage-2 and witness-post-run were not retried |
| Continuation | Independently recomputed the post-run witness again, approved `7ac151…0e3e`, and ran `verify-existing` with `UIM_QA_ALLOW_MIGRATIONS=0` under the same window; then `witness-post-verify` and the `--previous` prefix proof |
| Verification | 22 tests / 115 assertions, 0 failures/errors/skips; capabilities `SELECT/INSERT/UPDATE/DELETE` true, `CREATE/ALTER/DROP` false; `deployment_append_only: NOT VERIFIED` |
| Post-verify | 16 ledger rows, max 28; the earlier 8 rows (max 14) unchanged; growth only; 37 tables, 53 migrations, 15 CHECK constraints, 40 users; no triggers, events, routines, foreign keys or lingering QA sessions |
| Target | Container, volume, network, image, server UUID and `127.0.0.1:3316` unchanged; no reset, disposal, A-6 rerun, production database, push or deployment |
| Evidence | `/home/joed/uim-qa-evidence/UIM-QA-A7-20261118-01`; `SHA256SUMS` verified; `a7-summary.json` records `acceptance: PASS` and the first-attempt interruption |

The first attempt's failure record is preserved as `a7-failure.txt`; the continuation record
is `a7-continuation.txt`. The post-run digest was approved only after two independent
recomputations; no stage-2 or witness-post-run replay occurred.

## 4. Historical remaining actions after A-5 (17 November 2026)

**Superseded by §3a. Retained as history; do not execute from this list.**

A-3, A-4 and A-5 are complete. Everything below is owner-gated.

1. **A-5 COMPLETE** — `UIM-QA-A5-20261117-03`, and fresh `UIM-QA-A5-20261117-04` after
   A-8. The fresh run produced 52 migrations/no ledger and a new witness; the
   runner-independent recomputation is
   `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`, matching the fresh
   witness field and the owner's value. The owner approved that fresh recomputation as
   `UIM_QA_APPROVED_BASELINE_SHA256` for A-6; it was not copied from `-03`.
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
2c. **A-8 recovery COMPLETE** — under the owner's bounded recovery authorization,
   `UIM-QA-A8-20261117-01` verified the exact container/volume/network/image/server UUID,
   then logically dropped only `test_uim_qa3316_audit` and its two audit accounts. The
   container, volume, network, image and browser/phpunit schemas/accounts were preserved.
   A-3 was recreated as `-05`; A-4 was revalidated as `-01`; A-5 was recomputed as `-04`.
   This is not a general reset mode and does not authorize a further disposal.
2d. **A-6 fourth attempt refused** — `UIM-QA-A6-20261117-04` used the accepted source-v3
   `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` and one
   `apply-and-test` run. It passed the fresh baseline and applied the ledger, then refused
   at `assertChecks()` because MySQL 8.0.45 rendered the approved literals as `_utf8mb4`
   introducers, not the `_latin1` form accepted by the source-v3 tokenizer. No tests ran.
   The ledger remained in place at that time. A future A-6 then needed a fresh A-8,
   A-3/A-4/A-5, a new approval id/window and an owner-accepted corrected source-v4.
3. **A-7 COMPLETE** — after A-6 PASS: stage-2 REVOKE, root `SHOW GRANTS`,
   `launch.sh witness-post-run`, offline recompute, separate owner approval of the post-run
   fingerprint, then `verify-existing` with `UIM_QA_ALLOW_MIGRATIONS=0`,
   `witness-post-verify`, and the `--previous` prefix proof. Completed as
   `UIM-QA-A7-20261118-01`; see §3b.
4. **A-8** remains a separate owner decision for any future disposal. Batch D remains unarmed.
   A-8 is **independent of Batch D**: Batch D uses the same isolated 3316 container but its own
   `test_uim_qa3316_batchd_cNN` schemas and accounts, and never reads the Batch A
   `test_uim_qa3316_audit` schema or ledger. No pending verification still needs the Batch A
   database after the captured A-7 evidence. A-8 can therefore be deferred and folded into the
   Batch D cleanup/disposal window instead of taking a separate live approval. See
   [`phase8-10-post-a7-consolidation.md`](phase8-10-post-a7-consolidation.md).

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
- **Correction (source-v3, historical):** `normalizeCheck()` tokenized and parsed the
  limited expression grammar, discarded redundant parentheses, accepted only `_latin1`
  escaped literals (one or two backslashes), and normalized De Morgan/comparison negation.
  Unsupported introducers, unknown functions/subqueries, comments, escapes, changed
  literals/operators and meaningful regrouping still failed closed. This was superseded by
  §5.4 after `-04`.
- **Coverage (historical):** the live fixture and `security-audit-qa-source` passed 101/101 at
  that time, including a tampered live-literal rejection; `SecurityAuditGeneratedDataTest`
  passed 1/1 (6 assertions); `php -l` and Pint passed.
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
  this record; the owner-authorized recovery is recorded in §5.3.

## 5.3 A-8 recovery and fresh A-5 baseline (17 November 2026)

- **Authorization:** the owner authorized the bounded A-8 → A-3 → A-4 → A-5 → A-6 recovery
  and autonomous continuation while the documented acceptance and safety checks pass.
- **A-8:** `UIM-QA-A8-20261117-01` verified the exact container
  `812961ac3191b18beda66f991d1f1089275daf7cb32d800927d97c6514595981`, volume
  `uim-mysql-qa-3316-20261111-data`, network `uim-mysql-qa-3316-20261111-net`, image
  `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`
  and server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`. It logically dropped only
  `test_uim_qa3316_audit` and its two audit accounts. The container, volume, network, image
  and the browser/phpunit schemas/accounts were preserved. No broad Docker prune occurred.
- **A-3:** `-03` refused at `lock-verify-refused` because the Python subprocess closed the
  inherited lock descriptor; `-04` refused after stage one because the post-state query
  returned `N` instead of `0` for `account_locked`/`password_expired`. Both partial
  schemas/accounts were disposed and recorded. `UIM-QA-A3-20261117-05` completed: 1,354-byte
  receipt, all A-3 contracts PASS, accounts recreated from the existing A-3 secrets.
- **A-4:** `UIM-QA-A4-20261117-01` revalidated the existing handoffs. The runner handoff
  SHA-256 is `4de6d2751b0cf3ec52dfbef5c46e02b99cda15ff09aa44b22db16d3b809b4213`; the
  witness handoff SHA-256 is `03ead99953a06ebf1e2354fc1637c95008605c5e0cf47c52b700ce29acbfc588`;
  the passwords match the A-3 secrets and the witness digest matches the A-3 record.
- **A-5:** `UIM-QA-A5-20261117-04` completed a fresh baseline + pre-run witness: 52
  migrations, ledger absent, run UUID `cb76cd62-0b31-4687-9d19-303325326738`. The fresh
  recomputation is `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`; the
  owner approved that fresh value. It was not copied from `-03`.
- **A-6:** `UIM-QA-A6-20261117-04` used the accepted source-v3 and one `apply-and-test` run;
  see §5.4. No A-7 execution, Batch D arming, push or deployment occurred.

## 5.4 A-6 fourth attempt refused at CHECK introducer; corrected source-v4 candidate (17 November 2026)

- **Actual result:** `UIM-QA-A6-20261117-04` exited `2`. Evidence is preserved at
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-04`: `launch.json`, `baseline.json`,
  `a6-runner.stderr`, `a6-ledger-schema.txt`, `a6-post-run-invariants.txt` and
  `a6-failure.json`. No `testing.json`, `result.json` or `junit.xml` exists; 0 tests ran.
- **Database state:** the fresh baseline passed and the sole ledger migration committed:
  53 migrations, 37 tables, `security_audit_events` present with 0 rows. No cleanup or
  destructive retry was attempted.
- **Root cause:** MySQL 8.0.45 `information_schema.CHECK_CLAUSE` renders the approved
  literals as `_utf8mb4\'…\'` (for example `_utf8mb4\'anonymous\'`). The accepted
  source-v3 `normalizeCheck()` tokenizer accepted only `_latin1\'…\'`; the source-v3 live
  fixture also used `_latin1`. The runner therefore refused at `assertChecks()` before
  writing `testing.json` or dispatching PHPUnit.
- **Offline correction:** `normalizeCheck()` now accepts only the explicitly observed
  `_latin1` and `_utf8mb4` introducers. Escaped literals require exactly one backslash;
  doubled escapes, bare escaped literals, mixed quoting and unsupported introducers fail
  closed. Literal values, operators and meaningful grouping remain strict.
- **Actual-evidence replay:** all 15 `CHECK_CLAUSE` rows were extracted verbatim from
  `a6-ledger-schema.txt` into `tests/browser/security-audit-a6-ledger-checks.txt`; the same
  `assertChecks()` comparator accepts 15/15 under `_utf8mb4` and the `_latin1`
  representation. The extracted fixture checksum is
  `3fffc35aa4bbf694779af7c144d7d46754171bd70dfa24283ac4389a8986cd6f`; the source evidence
  checksum is `27bcf09a781086cc8b892d4ba1e96425835a65d6a5471f4dc74669ab4f84719f`.
  Negative regressions cover changed literals/operators/grouping, unsupported introducers,
  doubled/bare/mixed/unbalanced quoting, and missing/additional constraints.
- **Post-assertChecks review:** JUnit summarization was hardened to count `testcase` nodes
  and verify published totals, so a nested or split report cannot be read as only the first
  suite. No other deterministic blocker was found offline. `security-audit-qa-source`
  passes 111/111; `php -l` and Pint pass.
- **Corrected source-v4 candidate:**
  `714acf4c17c4a18ce8934ffcf4a47c32fbb3185379b8175aba8784ecb798a6a2`, commit
  `4adbdce` — used for A-6 `-01`, which reached feature tests and failed at the Laravel 13
  qualified-update guard; superseded by source-v5 in §3a. It supersedes the unaccepted
  `257819df1200b356c47328a1776f6874d0a47f737b3f317749427ebb375007c9`/`9defa54` candidate.
  It was not an A-6 `-02` approval. The `-04` ledger was disposed by the fresh A-8; the
  successful A-6 `-02` is in §3a. `deployment_append_only` remains **NOT VERIFIED**.
