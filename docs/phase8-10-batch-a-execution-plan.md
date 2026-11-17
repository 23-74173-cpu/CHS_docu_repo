# CHS SC · UIM — Phase 8.10 Batch A execution plan (A-3 … A-8)

| | |
|---|---|
| Date | 17 November 2026 |
| Source | Corrected source-v3 `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3` (11,063 paths) — supersedes `7814ad…bdd8` after the A-5 runtime correction (package §8.6); owner acceptance pending |
| Status | **A-3 COMPLETE** (17 Nov, `UIM-QA-A3-20261117-02`, one run). **A-4 COMPLETE** (17 Nov, owner handoff). **F-1 corrected** (Q-8 ordering). **A-5 ARMED**; first attempt `UIM-QA-A5-20261117-01` refused inside PHP (provider/Application mismatch) and is consumed; source correction applied; fresh owner window required. A-6/A-7 not run; Batch D unarmed |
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
| **A-5** baseline + pre-run witness | A-3, A-4; activation §0 | Armed A-5; accepted post-activation source | 52 frozen migrations applied, no ledger, 0 users, 4 council contacts, 4 folders | `a5-baseline-receipt.json` (or `…-failure.json`), `a5-witness-pre-run.json`; reviewer runs `qa3316-witness-recompute.py` | **Live authorization: A-5**; then the owner approves `UIM_QA_APPROVED_BASELINE_SHA256` (apply-and-test) **only** from the recomputed value |
| **A-6** ledger + security tests | Approved pre-run baseline digest; the A-4 handoff | Q-8 runner section applied | Ledger migrated in this schema only; exactly 22 tests, 0 failures/errors/skips; `deployment_append_only: NOT VERIFIED` | Runner `launch/baseline/testing/result.json` and `junit.xml` (private runtime; vault if applied) | **Live authorization: one `apply-and-test`** (env per review package §3.7 step 6) |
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

## 4. Minimum remaining actions before A-5 (17 November 2026)

A-3 is done. Everything below is still owner-gated; none of it is implied by A-3.

1. **A-4 files** — **COMPLETE** (17 November, owner-executed); the two private handoffs and
   their digests are held by the owner ([procedure §8](phase8-10-a4-handoff-procedure.md)).
   No agent action.
2. **Independent A-5/A-7 review** — the first pass found F-1 (Q-8 checked the window after the
   handoff read); the correction is implemented and tested
   ([package §8.3](phase8-10-a5-review-package.md)). Agent review PASS is recorded (§8.4);
   the owner waived the independent gate and activation is recorded in §8.5.
3. **Activation commit** — the A-5 arming patch plus the Q-8 runner section (§0), then the
   focused offline tests and one re-measured source-v3 that the owner accepts once.
4. **A-5 runtime correction** — the first attempt (`UIM-QA-A5-20261117-01`) passed the hidden
   handoff check but refused because the baseline passed an Application to the bare-container
   provider and kept `allow_demo=true`. The corrected source is `e614510…800b3`; the owner
   must accept it and confirm whether the audit schema contains only the incomplete
   `migrations` artifact before a fresh window (package §8.6).
5. **A-5 live approval** — one exclusive 3316 window, `launch.sh baseline` then
   `launch.sh witness-pre-run`, offline recompute, then the owner's separate
   `UIM_QA_APPROVED_BASELINE_SHA256` approval for A-6.

A-6 additionally needs its own `apply-and-test` approval; A-7 needs two approvals (grant
reduction + `verify-existing`); A-8 stays deferred until retention and Phase 8.10 sign-off.
