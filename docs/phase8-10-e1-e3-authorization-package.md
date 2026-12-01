# Phase 8.10 E1–E3 authorization package — Batch D

## Current amendment status — 29 November 2026

The E2 Case 01 recovery/retirement state is closed as recorded in
`E2_HOSTINGER_TRANSITION_REPORT.md`. All 51 event contracts are now owner-approved at
source; the current source fingerprint is
`d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9`, pending independent
review and owner acceptance. Batch D remains unarmed; no E1–E3 execution authorization exists.
The 20 November status/fingerprints below are historical. The current consolidated request is
in `phase8-10-e0-readiness.md` §6–§7.

| | |
|---|---|
| Date | 18–19 November 2026 (PHT); E2 execution update 20 November |
| Status | **E2 PILOT 01 INTERRUPTED — RECOVERY PREPARED, NOT EXECUTED** |
| Batch D | **BLOCKED at Case 01 `created`**; schema empty; no baseline, runner, witness or terminal step; recovery approval pending |
| Final pre-arming fingerprint | `dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6` (19 November custody-dispatcher correction; historical) |
| Current helper fingerprint | `34bc5ecf45be87db57d7fc6bc6cd06f656af9c0c82a528376386e43f8ed5fb42` (measured 20 November; **pending owner acceptance**) |
| Superseded helper fingerprints | `8eb994f59c7fcc3017ca3e216e6491f47ddb9b6dd5c0e338df5718bd851d9daf` and `ff1a1ed214d37ebbe4ba178144c535c7fdca1d352f5410182ac790a0023188ce`; see the E2 report |
| Accepted A-6/A-7 source-v5 | `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` — unchanged |
| Owner decisions | Q-6/Q-9/Q-10/Q-12/Q-14/Q-15 accepted 18 November; see [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) §1.1 |
| `deployment_append_only` | **NOT VERIFIED** |

> **20 November 2026 execution update — E2 Pilot Case 01 interrupted.** E1 completed and
> `state-init` succeeded. Pilot Case 01 stopped after `created` at `validate-runner-granted`
> because `mysql -N -B` escaped the backslashes in `SHOW GRANTS`; no baseline, runner, witness,
> probe or terminal step ran. The live ledger is generation 1 and the custody journal agrees;
> `state-head.json` generation 0 is the initialization anchor, not the current head. Recovery is
> prepared but not executed. The next E2 action is fresh source acceptance followed by the
> `recover-case` sequence in
> [`phase8-10-e2-owner-helper-report.md`](phase8-10-e2-owner-helper-report.md) under
> `E2-RECOVERY-C01-20261119-01`; it closes Case 01 as `failed-revoked` and does not retry it. The
> current helper fingerprint is `34bc5ecf45be87db57d7fc6bc6cd06f656af9c0c82a528376386e43f8ed5fb42`,
> measured and pending owner acceptance. Do not rerun `state-init`, Pilot 01–03, E3, reset,
> dispose, push or deploy. `deployment_append_only` and the 30 event-completeness cases remain
> **NOT VERIFIED**.

This package is the owner-facing request. The detailed evidence, per-case sequence and
rationale remain in [`phase8-10-e0-readiness.md`](phase8-10-e0-readiness.md) §6–§8. This
document does not authorize a live step; it is a prepared scope for the owner to accept,
narrow or reject. The 20 November update records the interrupted execution; it does not
retroactively authorize recovery.

## 1. Preconditions

- [x] Independent review of E0, the retargeted profile, the arming patch, the Q-9 lock patch,
  the custody path, the witness window, the event contracts and the runner/witness split —
  **PASS 19 November 2026 after R-E0-6 correction**. Case 12 and case 42 contracts were
  completed; case 43 was verified unchanged because its first invalid request is rejected by
  `CommitteeWorkflowAuthorityRequest` before `protect`.
- [ ] Owner custody host action applied and recorded:
  ```bash
  sudo /bin/bash -p scripts/qa/prepare-batch-d-custody.sh --dry-run
  sudo /bin/bash -p scripts/qa/prepare-batch-d-custody.sh --apply
  ```
  This creates `uimqahead`, `/var/lib/uim-qa/batch-d-heads`,
  `/var/lib/uim-qa/batch-d-accepted-digests`, `/var/lib/uim-qa/batch-d-witness-evidence` and
  `/var/lib/uim-qa/private`. The helper writes no journal line.
- [ ] Owner accepts the final pre-arming fingerprint
  `dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6` and the E2 post-arming
  fingerprint gate. This value includes the 19 November custody/preservation apply-mode
  dispatcher correction; the earlier `084d81aa…254c` is superseded.
- [ ] Owner approves the separate witness credential and private window; `connect()` stays
  disabled until then.
- [ ] Owner approves the event contracts for cases 1–6, 9–13, 15, 38–45 and 47; the other 30
  cases are **NOT VERIFIED** for event completeness.
- [ ] Owner approves the preservation helper for use after each window:
  ```bash
  sudo /bin/bash -p scripts/qa/preserve-batch-d-witness.sh \
    --source-dir /home/joed/.local/share/uim-qa/batch-d-evidence/<case>-<attempt> --dry-run
  sudo /bin/bash -p scripts/qa/preserve-batch-d-witness.sh \
    --source-dir /home/joed/.local/share/uim-qa/batch-d-evidence/<case>-<attempt> --apply
  ```

## 2. E1 — provisioning and target verification

| Item | Bound |
|---|---|
| Window | 90 minutes |
| Scope | Verify the exact 3316 container/volume/network/image/UUID and loopback-only publication; take the exclusive instance lock; create only the runner and witness accounts with `USAGE` only; write the private handoff in the owner-only private directory; verify server variables, strict mode, `CURRENT_ROLE=NONE`, empty case state and the shared lock |
| Not included | No case schema, baseline, ledger, case test, A-8 disposal or witness collection |
| Acceptance | Target identity and image/UUID match; only `127.0.0.1:3316`; accounts exist with `USAGE` only; no `test_uim_qa3316_batchd_c*` schema; handoff digest recorded; lock identity recorded; no credential in argv/env/report/git |
| Stop | Any target/UUID/image/version mismatch; any unexpected schema/account/grant; any extra publication; any credential exposure; any lock contention or identity mismatch |

## 3. E2 — per-case execution

Preconditions: E1 accepted; arming patch applied after independent review; post-arming
fingerprint measured and accepted; witness window approved; contracts generated; custody
journal ready; preservation helper applied; state ledger initialized.

| Block | Cases | Window |
|---|---|---|
| Pilot | 01–03 | 90 minutes |
| B1 | 04–09 | 3 hours |
| B2 | 10–15 | 3 hours |
| B3 | 16–21 | 3 hours |
| B4 | 22–27 | 3 hours |
| B5 | 28–33 | 3 hours |
| B6 | 34–39 | 3 hours |
| B7 | 40–45 | 3 hours |
| B8 | 46–51 | 3 hours |

Each case has a single-use approval expiring within one hour. A block is a bounded window,
not a waiver of the per-case approval. The pilot is deliberately small.

Per case, in order:

1. Admin confirms `USAGE` only, creates `cNN`, grants the runner the ten privileges on exactly
   `cNN`, grants the witness `SELECT, SHOW VIEW`, and applies the Q-14 observer set once.
2. Owner-approved bootstrap baselines the empty schema with the 52 frozen paths plus the
   ledger migration; owner verifies 53 migrations, the five required tables, zero audit rows,
   the source digest and the manifest SHA using
   [`phase8-10-batch-d-baseline-acceptance.md`](phase8-10-batch-d-baseline-acceptance.md).
3. Owner records `created → granted → running`, one head-journal line per transition.
4. Runner executes exactly one anchored selection, writes `result.json` and
   `witness-handoff.json`, and advances `running → ran/failed`.
5. Owner checks `head_after` against the ledger and appends it.
6. Clean run: witness `collect()` through the approved private window; only `complete` +
   `assertEvidence()` permits `ran → witnessed`. Incomplete/mismatch stops.
7. Admin confirms zero runner sessions; if any remain, stop and wait (Q-12, never kill).
   Revoke the runner's `cNN` grant and record the D-4 receipt.
8. Owner opens a new runner connection and runs only `probeRunner()`; server must report
   `USAGE` only, no role, no proxy and no visible schema. Witness `observe()` independently
   confirms no runner session and no runner privilege row.
9. Owner preserves the documents with the helper, then records `witnessed → revoked` (clean)
   or `failed → failed-revoked` (failed), and appends the terminal head. Admin revokes the
   witness `cNN` grant. Only then does the next case start.

Per-case acceptance:

- target, schema, source digest, approval and run UUID match;
- baseline has 53 migrations, required tables, zero audit rows and the reviewed manifest SHA;
- runner grants are exactly `USAGE` + one escaped `cNN` grant; witness grants are exact;
- exactly one test/dataset ran; no second selection or retry;
- `head_after` is exactly one generation after `head_before`;
- clean run has complete witness evidence and a verified probe/observation;
- failed run has a verified probe/observation and ends `failed-revoked`;
- no runner session remains; runner is `USAGE` only; witness grant is revoked;
- evidence is preserved write-once `0600` under owner custody;
- the case schema is retained read-only and never reused.

Retry rules:

- no automatic retry; a failed case is closed `failed-revoked` first;
- a retry uses a new `cNNrK` schema (`K = 1…9`) with a separate approval;
- the previous attempt must be `failed-revoked`; the old schema is never reset or reused;
- a fixture defect needs a reviewed source correction, not a weakened assertion;
- an interrupted case uses `recover()` with a single-use recovery approval and can only end
  `failed-revoked`.

## 4. E3 — rendered portal and evidence review

| Item | Bound |
|---|---|
| Window | 120 minutes |
| Scope | Run the Phase 8.10 rendered-portal checklist against the isolated synthetic population; review Batch D evidence, fixture corrections, `NOT VERIFIED` completeness results and owner durable copies; obtain owner sign-off |
| Acceptance | Portal checklist recorded with its own evidence; every case has a terminal state and preserved evidence; `NOT VERIFIED` claims are explicit; no production data or route used |
| Stop | Any portal failure that is not a reviewed fixture defect; any missing evidence; any unsupported completeness claim; any request to treat source/offline checks as runtime acceptance |

E3 does not authorize E4 disposal. E4 remains a separate destructive approval after evidence
review. A-8 is deferred to E4; no concrete Batch D prerequisite requires earlier disposal.

## 5. Stop conditions

Stop and preserve everything; do not retry, repair, reconstruct, kill a session or replay a
committed/pending effect:

- any target/UUID/image/version/port/publication mismatch;
- any unexpected schema, account, grant, role, proxy or server variable;
- any source digest, approval, expiry, run UUID or head mismatch;
- any baseline count/table/audit-row/manifest mismatch;
- any unexpected test result, pending/ambiguous effect or cleanup failure;
- any witness `incomplete`/`mismatch` or missing evidence;
- any lingering runner session (Q-12);
- any revoke/probe/observation mismatch;
- any custody/journal/chain/sequence/approval-reuse failure;
- any evidence write failure, existing preservation target or inability to preserve the
  runtime;
- any command that would need a flag, environment variable or self-computed digest to bypass
  a guard.

## 6. Recommended owner authorization text

```text
Authorize E1 + E2 + E3 for the isolated 3316 Batch D target. The final pre-arming source is
dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6, measured after the applied
Q-9 instance-lock patch, the E0 preparation source changes, the R-E0-6 event-contract
correction and the 19 November custody/preservation dispatcher correction. E1 must verify
this value and the owner must accept it before provisioning. E2 uses the reviewed arming
patch's measured post-arming fingerprint after owner acceptance.

E1: one 90-minute provisioning/verification window; no case schema or baseline.
E2: pilot cases 01-03, then blocks 04-09, 10-15, 16-21, 22-27, 28-33, 34-39, 40-45, 46-51;
    each block at most 3 hours; each case a single-use approval expiring within 1 hour.
E3: one 120-minute rendered-portal and evidence-review window.

Conditions: Q-6, Q-9, Q-10, Q-12, Q-14 and Q-15 recorded; owner custody account/directories
created; witness adapter and private window separately approved; event contracts generated
for cases 1-6, 9-13, 15, 38-45 and 47; other event-completeness claims NOT VERIFIED; owner
preservation helper applied; stop on the first unexpected result; no automatic retry; never
kill a lingering runner; never reuse a schema; never replay a committed/pending effect.

Excluded: A-8 disposal, E4 disposal, production/staging, push, deployment, any reset of the
3316 instance, and any change to A-6/A-7 evidence.
```

This text is a recommendation, not an approval. The owner may narrow the case range, windows
or conditions. Until the owner issues it, Batch D remains **BLOCKED**, unarmed and
unauthorized; `deployment_append_only` remains **NOT VERIFIED**.
