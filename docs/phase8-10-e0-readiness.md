# Phase 8.10 E0 readiness — Batch D offline preparation

| | |
|---|---|
| Date | 18 November 2026 (PHT) |
| Status | **E0 OFFLINE PREPARATION COMPLETE — INDEPENDENT REVIEW AND OWNER DECISIONS PENDING** |
| Batch D | **BLOCKED**, `ARMED = false`; no case, schema, account or container touched |
| Live authorization | **None**; no database, Docker, A-8 disposal, production, push or deployment |
| Candidate source fingerprint | `c0218d8f3002056b1c26ca0adc1a947ee45e746ee81994335a0d4f92b97a4638` (unarmed; see §8) |
| Accepted A-6/A-7 source | `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` — unchanged, not reopened |
| `deployment_append_only` | **NOT VERIFIED** |

This report consolidates E0. It is the author's review and preparation record, not an
independent review, not an owner decision and not an approval. The owner decisions in §3
remain pending; the owner custody account/directory in §4 is still a root host action.

## 1. What E0 established

- The retargeted Batch D profile, 51-case manifest, per-case isolation, grant lifecycle,
  retry rules and runner/witness separation were re-read and checked offline.
- The unapplied arming patch applies cleanly and changes only the arming constant plus the
  tests that assert the armed gate. Option B and the Feature pre-boot refusal are unchanged.
- The 51-case manifest is exact and is recorded in
  [`phase8-10-batch-d-case-manifest.tsv`](phase8-10-batch-d-case-manifest.tsv).
- A safe, dry-run-first owner custody preparation script and a text-only guard were added.
- The runner state and evidence staging directories were created under
  `$HOME/.local/share/uim-qa/`; both are `0700` and on durable btrfs, not tmpfs.
- The owner UID/custody directory was **not** created: this host has no non-interactive root
  and no second non-root account. The exact owner command is in §4.
- No Batch D arming, case, baseline, grant, schema, container, database or Docker operation
  occurred. A-8 remains deferred to E4.

## 2. Review result

### 2.1 Retargeted profile and 51-case manifest

| Check | Result |
|---|---|
| Inventory | 51 cases, 27 methods, source order; case `16`–`37` is the 22-row guest matrix |
| Schemas | `test_uim_qa3316_batchd_c01` … `_c51`; 51 unique names; longest 26 characters |
| Pattern | Every name matches the bounded case pattern; no `test_uim_local_b4d_*` name |
| Collisions | No match with the existing unescaped 3316 grants or `test_uim_qa3316_audit` |
| Selection | Exactly one anchored PHPUnit name per case; no second test or dataset |
| Target | `127.0.0.1:3316`, runner `uim_qa3316_batchd@%`, witness `uim_qa3316_batchd_ro@%` |
| Identity | Server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`; MySQL `8.0.45`; pinned image |
| Option B | Untouched; `LocalQaBatchD::application()` still refuses |

The exact manifest is generated from `Qa3316BatchD::cases()`:

```text
case  method                                                       dataset          schema
01-03 test_assignment_removal_rejects_invalid_actor_proof...      missing/wrong/   _c01/_c02/_c03
                                                                 target-not-actor
04    test_remove_all_commits...                                  -                _c04
05    test_google_only_actor_can_save_name_only...                -                _c05
06    test_policy_denial_is_null_target...                        -                _c06
07    test_missing_csrf_rejects_before...                         -                _c07
08-15 member/photo/password/deletion/roster/session/folder cases  -                _c08…_c15
16-37 guest-submission matrix (22 existing protected routes)       -                _c16…_c37
38-51 share/grant/scope/workflow/transaction/failure-history      -                _c38…_c51
```

The 51 rows, methods, datasets and schemas are in the TSV. The offline check that produced
them passed: 51 cases, 27 methods, 51 unique bounded schemas, escaped per-case grants, retry
names `c07r1` and `c51r9`, `ARMED = false`, and a disabled witness `connect()`.

### 2.2 Arming patch

`docs/patches/phase8-10-batch-d-arming.patch`:

- `git apply --check` passes against the current revision; it was **not applied**.
- It sets `Qa3316BatchDArming::ARMED = true`.
- It changes `BatchDProtectedActionsTest::createApplication()` to delegate to
  `Qa3316BatchDArming::application()`.
- It keeps `Qa3316BatchD::application()` and `LocalQaBatchD::application()` refusing.
- It updates only the arming/source assertions that would otherwise assert `ARMED = false`.

Current repository state remains `ARMED = false`; the Feature gate throws before application
boot. Applying the patch changes the source fingerprint, so E2 must measure and have the owner
accept the **post-arming** fingerprint before the first case. E0 deliberately does not apply
the patch or pre-compute that fingerprint.

### 2.3 Head custody and runner/witness separation

The custody validator and wrapper already enforce the separate-owner model:

- owner UID is configured, non-root and different from the runner;
- the head directory is outside the checkout, not on tmpfs, owner-owned and runner-read-only;
- every ancestor is root- or owner-owned, with no group/world write unless root-sticky;
- `heads.jsonl` is a single-link regular file, owner-owned, not runner-writable;
- the journal chain, sequence, generation, approval reuse and last accepted head are checked;
- the runner opens the journal read-only and has no write/chmod/repair path.

The runner/witness split is also intact:

- the runner runs exactly one case and one anchored selection, holds the ledger, writes
  `result.json` and `witness-handoff.json`, and advances only `running → ran/failed`;
- the runner cannot collect evidence, revoke grants, record a terminal state or write a D-4
  receipt;
- the witness collector is prepared but `connect()` refuses. A clean case cannot reach
  `revoked` until witness collection is separately enabled and its evidence passes
  `assertEvidence()`. This is a hard E2 gate, not a routine offline step;
- the post-revoke runner probe is authoritative; the witness observation is independent
  corroboration. Both are required for a terminal state.

### 2.4 Evidence handling

The runtime contract is write-once `0600` files in the private per-case runtime:

- `result.json` binds the case, attempt, schema, run UUID, source digest, `head_before`,
  `head_after`, exit status and the disabled-collector handoff;
- `witness-handoff.json` binds the result digest and `head_after` and cannot claim evidence;
- witness evidence is preserved whatever its status; `incomplete`/`mismatch` is a stop
  condition, not a retry instruction;
- durable preservation of witness documents is **not implemented** in source. The owner must
  copy the preserved documents to an owner-controlled durable evidence location as write-once
  `0600` files and record their digests. The runner-owned
  `$HOME/.local/share/uim-qa/batch-d-evidence` directory is only a staging location.

### 2.5 Review observations

| ID | Observation | Consequence |
|---|---|---|
| R-E0-1 | The baseline receipt contract checks `migrations > 0`, not exactly 53. | The owner's D-3 checklist must independently require the 52 frozen paths plus the ledger migration (53), the reviewed manifest SHA and the required tables. Do not treat `> 0` as sufficient. |
| R-E0-2 | Witness `connect()` is disabled. | Clean cases cannot close until a separately reviewed witness enablement, credential and window exist; Q-14/Q-15 must be recorded first. |
| R-E0-3 | The owner custody account/directory does not exist. | No armed run can pass `assertApprovedHead()` or the wrapper. This is the remaining root host action in §4. |
| R-E0-4 | Durable witness-document preservation is procedural only. | E3 must not claim evidence acceptance until the owner's durable copies and digests exist. |

These are preparation findings. None is fixed by weakening a guard, and none authorizes a run.

## 3. Pending owner decisions — consolidated package

The six pending decisions are reproduced with practical implications and the recommended
option. Q-7, Q-8, Q-11 and Q-13 already carry owner planning directions and are not repeated
here. The owner can record the six by returning the exact decision text in §3.7. A decision
is not a live approval; each live step still needs the E1–E3 authorization in §6.

### 3.1 Q-6 — Batch D account model

**Decision:** one reused runner account with one escaped per-case grant, or one account per
case.

**Recommended:** one runner account, `uim_qa3316_batchd@%`, holding `USAGE` plus exactly one
escaped `cNN` grant at a time, revoked after each case.

**Practical implications if accepted:**

- one private runner credential and one private witness credential to protect;
- every case starts by proving `USAGE` only, then granting only the current `cNN`;
- the runner self-probe and witness observation verify the revoke per case;
- the one-visible-schema rule holds because retained schemas are not granted to the runner;
- a failed revoke stops the batch; no next case starts.

**If rejected:** 51 accounts and 51 credential lifecycles. The prepared harness, launch keys,
grant assertions, witness identity checks and E1 provisioning would need a reviewed redesign.
That is materially more work and more credential handling, not better isolation.

### 3.2 Q-9 — Provisioning lock

**Decision:** should provisioning take the instance lock exclusively?

**Recommended:** yes. Apply the reviewed
`docs/patches/phase8-10-instance-lock-runners.patch` before E1, or perform E1 under an
equivalent reviewed exclusive lock.

**Practical implications if accepted:**

- provisioning cannot overlap a Batch A/Batch D window or an ordinary reset/browser runner;
- the lock file is persistent and never removed;
- E1 records the lock identity and the exclusive-mode verification;
- the Batch D case wrapper already takes the exclusive instance lock natively, so the patch
  closes the remaining provisioning/ordinary-runner gap;
- applying the patch changes the source fingerprint; measure and accept the patched
  fingerprint before E1 provisioning, or use a reviewed equivalent exclusive lock without
  changing source.

**If rejected:** E1 account/schema-adjacent provisioning could overlap another QA process;
the owner would have to rely on manual process inspection. That is weaker than the prepared
lock and is not recommended.

### 3.3 Q-10 — Ledger-head custody

**Decision:** where the owner keeps the approved Batch D ledger heads.

**Recommended:** a separate non-root owner account (`uimqahead`) and
`/var/lib/uim-qa/batch-d-heads`, with `heads.jsonl`; the owner also keeps
`/var/lib/uim-qa/batch-d-accepted-digests` for the independent `line_digest` copy.

**Practical implications if accepted:**

- the runner (`joed`, UID 1000) can read but never write the head directory or journal;
- `/home/joed` is runner-owned and therefore **cannot** be an ancestor of the custody path;
- `/var/lib/uim-qa` must be root-owned; the custody directory is owner-owned `0755`; the
  journal is owner-owned `0644`; the digest directory is owner-only `0700`;
- the owner appends exactly one rendered line per ledger transition, starting with the
  `created` head and ending with the `running` head before a launch;
- the first journal line is not created by the runner or by the prep script.

**If rejected:** no armed run can pass custody. The validator and wrapper fail closed. A
removable medium is not designed or supported.

### 3.4 Q-12 — Lingering runner sessions

**Decision:** may an admin `KILL` a runner session that is still open before a revoke?

**Recommended:** never automatically. Stop, preserve evidence and return to the owner.

**Practical implications if accepted:**

- the witness evidence must show zero runner sessions and the admin re-checks;
- if a session remains, the case is not revoked and no next case starts;
- the owner decides any exceptional action in a separate incident process;
- a killed session would alter the evidence and could leave a transaction in an unknown state.

**If rejected:** a per-incident kill approval would be needed. It is not recommended because
the revoke does not reach an open session and the evidence is no longer a clean observation.

### 3.5 Q-14 — Witness observation grants

**Decision:** are the Batch D witness grants acceptable?

**Recommended:** accept the least-privilege set: `PROCESS` on `*.*`, `SELECT` on the seven
`mysql` privilege tables (`db`, `tables_priv`, `columns_priv`, `procs_priv`,
`global_grants`, `role_edges`, `default_roles`), plus the per-case `SELECT, SHOW VIEW` grant.

**Practical implications if accepted:**

- the witness can corroborate global, schema, table/column, routine and role privilege rows;
- the runner self-probe remains authoritative for the matched runner account;
- `PROCESS` exposes other sessions' statements on the isolated 3316 server; `mysql.user` is
  not readable, so no password hash is exposed;
- the witness account still cannot read application data outside its per-case grant;
- accounts on other hosts and proxy-capable accounts remain `NOT OBSERVED`.

**If rejected:** the witness cannot corroborate the global/table/routine/role sources. A clean
case may not be independently verifiable, and widening `mysql` access is not recommended.

### 3.6 Q-15 — Event contracts

**Decision:** are per-case event contracts required, and who writes and approves them?

**Recommended:** require an owner-approved contract wherever audit-event completeness is an
acceptance criterion; otherwise record completeness **NOT VERIFIED**. No contract exists for
any of the 51 cases today.

**Practical implications if accepted:**

- the owner writes/approves the exact event set for those cases before witness collection;
- `event_completeness` can be claimed only against that contract;
- all other cases retain `NOT VERIFIED` for event completeness, generated-row integrity and
  immutable storage;
- a missing event is detectable only where a contract exists.

**If rejected:** no case may claim event completeness. The witness still records consistency,
baseline integrity and the ledger rows it can see, but completeness remains **NOT VERIFIED**.

### 3.7 Proposed decision record

The owner can record the package by returning this block with any changes:

```text
Q-6  ACCEPT one runner account with one escaped per-case grant; revoke after each case.
Q-9  ACCEPT exclusive provisioning lock; apply the reviewed instance-lock patch before E1.
Q-10 ACCEPT owner UID uimqahead and /var/lib/uim-qa/batch-d-heads (+ accepted-digests).
Q-12 ACCEPT never kill a lingering runner session; stop, preserve and return to the owner.
Q-14 ACCEPT PROCESS + SELECT on the seven mysql privilege tables; runner probe authoritative.
Q-15 ACCEPT contracts only where completeness is an acceptance criterion; otherwise NOT VERIFIED.
```

## 4. Owner UID and custody directory preparation

### 4.1 Current host facts

- Runner: `joed`, UID `1000`; the only non-root human UID present.
- `sudo -n true` fails; root is not available non-interactively.
- `/var/lib/uim-qa` does not exist; `/var` and `/var/lib` are root-owned `0755`.
- `/home/joed` is runner-owned, so a custody directory under the home directory would fail
  the ancestor check.
- `/tmp/opencode` is tmpfs and is suitable only for the ephemeral per-case runtime, never for
  state or custody.
- The durable runner state and evidence staging directories were created:
  - `/home/joed/.local/share/uim-qa/batch-d-state` — `joed:joed 0700`, btrfs;
  - `/home/joed/.local/share/uim-qa/batch-d-evidence` — `joed:joed 0700`, btrfs.

### 4.2 Prepared host action

`scripts/qa/prepare-batch-d-custody.sh` is a dry-run-first owner script. It:

- refuses without `/bin/bash -p`;
- defaults to dry-run; `--apply` requires root;
- creates group/user `uimqahead` as a system account with no login shell and no home;
- creates `/var/lib/uim-qa` root-owned `0755`;
- creates `batch-d-heads` owner-owned `0755` and `batch-d-accepted-digests` owner-only `0700`;
- creates an empty `heads.jsonl` owner-owned `0644`;
- verifies the runner can read but cannot write the directory and journal using `access(2)`;
- never writes a journal line, never connects to a database/Docker, and never creates a
  credential.

Dry-run output (no host change):

```text
Batch D custody preparation (dry-run)
  runner=joed (uid=1000)
  owner=uimqahead (uid=<new> group=uimqahead)
  head=/var/lib/uim-qa/batch-d-heads
  digests=/var/lib/uim-qa/batch-d-accepted-digests
  journal=/var/lib/uim-qa/batch-d-heads/heads.jsonl
  groupadd --system uimqahead
  useradd --system --gid uimqahead --home-dir /var/lib/uim-qa --no-create-home --shell /usr/sbin/nologin uimqahead
  install -d -o root -g root -m 0755 /var/lib/uim-qa
  install -d -o uimqahead -g uimqahead -m 0755 /var/lib/uim-qa/batch-d-heads
  install -d -o uimqahead -g uimqahead -m 0700 /var/lib/uim-qa/batch-d-accepted-digests
  install -o uimqahead -g uimqahead -m 0644 /dev/null /var/lib/uim-qa/batch-d-heads/heads.jsonl
Dry run only. Re-run with --apply as root after the owner approves Q-10.
```

**Owner command after Q-10 is accepted:**

```bash
/bin/bash -p scripts/qa/prepare-batch-d-custody.sh --dry-run   # review
sudo /bin/bash -p scripts/qa/prepare-batch-d-custody.sh --apply
```

The apply step must be run by the owner/root from a trusted clean shell. It prints
`UIM_QA_BATCHD_HEAD_OWNER_UID`, the head directory and the accepted-digest directory. The
journal remains empty until the owner appends the first approved head line. This is the one
E0 action that could not be completed here because root is unavailable; it is **not** a
completed custody setup.

## 5. Manifest, isolation, grants, retries and evidence validation

| Area | Validated contract | Result |
|---|---|---|
| Manifest | 51 cases / 27 methods / exact datasets / unique schemas | PASS |
| Isolation | fresh physical schema per case; one case grant; no reset/truncate/reuse | PASS by source contract |
| Target | 3316 only; Option B 3315 and protected schemas refused | PASS |
| Runner grants | `USAGE` plus one escaped `cNN` grant with the ten listed privileges | PASS by source contract |
| Witness grants | per-case `SELECT, SHOW VIEW`; observer set pending Q-14 | PASS by source contract |
| Revocation | post-revoke `USAGE` only; probe and observation required | PASS by source contract |
| Retry | new `cNNrK` schema only; earlier attempt `failed-revoked`; separately approved | PASS |
| Witness | clean case needs complete evidence; failed case needs probe + observation | PASS; collector disabled |
| Evidence | write-once `0600` runtime files; owner durable copy pending | Partial; see R-E0-4 |

The 51-case manifest is exact. Case isolation is physical and one-way: a schema is created,
baselined, used by exactly one case and retained read-only. A retry is a new `cNNrK` schema,
not a reset. The runner cannot create/drop schemas, grant/revoke or select a second test.
The owner must still independently record the 53-migration baseline (R-E0-1).

## 6. Consolidated E1–E3 execution plan

### 6.1 Authorization shape

Request **one consolidated live authorization** for E1 + E2 + E3, with E4 separate. The
authorization should name:

- the E0 candidate pre-arming fingerprint
  `c0218d8f3002056b1c26ca0adc1a947ee45e746ee81994335a0d4f92b97a4638`;
- the Q-9 source gate: if Q-9 is implemented by applying the reviewed instance-lock patch,
  E1 must measure the patched fingerprint and the owner must accept it before provisioning;
  if Q-9 is implemented by a reviewed equivalent lock, E1 uses `c0218d8f…4638`;
- the reviewed arming patch, with a mandatory post-arming fingerprint acceptance gate before
  the first E2 case;
- the exact 3316 target, accounts, private handoff location and custody owner UID/path;
- the Q-6/Q-9/Q-10/Q-12/Q-14/Q-15 decisions;
- the case blocks and windows below;
- the witness enablement gate, evidence location and no-retry rule;
- explicit exclusion of A-8/E4 disposal, production, push and deployment.

### 6.2 E1 — provisioning and target verification

| Item | Bound |
|---|---|
| Window | 90 minutes |
| Scope | Verify the exact 3316 container/volume/network/image/UUID and loopback-only publication; take the exclusive instance lock; create only the runner and witness accounts with `USAGE` only; write the private handoff in a new `0700` directory outside the checkout and `/tmp`; verify server variables, strict mode, `CURRENT_ROLE=NONE`, empty case state and the shared lock |
| Not included | No case schema, baseline, ledger, case test, A-8 disposal or witness collection |
| Acceptance | Target identity and image/UUID match; only `127.0.0.1:3316`; accounts exist with `USAGE` only; no `test_uim_qa3316_batchd_c*` schema; handoff digest recorded; lock identity recorded; no credential in argv/env/report/git |
| Stop | Any target/UUID/image/version mismatch; any unexpected schema/account/grant; any extra publication; any credential exposure; any lock contention or identity mismatch |

Q-9 must be accepted before E1. If it is implemented by applying the reviewed instance-lock
patch, the patched source fingerprint must be measured and accepted before provisioning; if
it is implemented by a reviewed equivalent exclusive lock, E1 uses the E0 candidate
fingerprint. A-8 is **not** part of E1; it is deferred to E4.

### 6.3 E2 — per-case execution

Preconditions: E1 accepted; arming patch applied after independent review; post-arming
fingerprint measured and accepted; Q-14/Q-15 recorded; witness enablement approved; owner
custody journal ready; state ledger initialized; per-case approvals available.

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

Each case has its own single-use approval with an expiry of at most one hour. A block is a
bounded execution window, not a waiver of the per-case approval. The pilot is deliberately
small so harness/fixture defects are found before a full block.

Per case, in order:

1. Admin confirms the runner holds `USAGE` only, creates `cNN`, grants the runner the ten
   privileges on exactly `cNN`, grants the witness `SELECT, SHOW VIEW` (and applies the
   Q-14 observer set once, if not already applied).
2. Owner-approved bootstrap baselines the empty schema with the 52 frozen paths plus the
   ledger migration and renders the D-3 receipt; the owner verifies 53 migrations, the five
   required tables, zero audit rows, the source digest and the manifest SHA.
3. Owner records `created → granted → running`, appending one head-journal line per
   transition; the latest line names the run UUID and the `running` head.
4. Runner executes exactly one anchored selection, writes `result.json` and
   `witness-handoff.json`, and advances `running → ran/failed`.
5. Owner checks `head_after` against the ledger and appends it.
6. Clean run: witness `collect()` produces evidence; only `complete` + `assertEvidence()`
   permits `ran → witnessed`. Incomplete/mismatch stops.
7. Admin confirms zero runner sessions; if any remain, stop and wait (Q-12). Revoke the
   runner's `cNN` grant and record the D-4 receipt.
8. Owner opens a new runner connection and runs only `probeRunner()`; server must report
   `USAGE` only, no role, no proxy and no visible schema. Witness `observe()` independently
   confirms no runner session and no runner privilege row.
9. Owner records `witnessed → revoked` (clean) or `failed → failed-revoked` (failed) with the
   receipt, probe and observation; appends the terminal head; admin revokes the witness
   `cNN` grant. Only then does the next case start.

Per-case acceptance:

- target, schema, source digest, approval and run UUID all match;
- baseline has 53 migrations, required tables, zero audit rows and the reviewed manifest SHA;
- runner grants are exactly `USAGE` + one escaped `cNN` grant; witness grants are exact;
- exactly one test/dataset ran; no second selection or retry;
- `head_after` is exactly one generation after `head_before`;
- clean run has complete witness evidence and a verified probe/observation;
- failed run has a verified probe/observation and ends `failed-revoked`;
- no runner session remains; runner is `USAGE` only; witness grant is revoked;
- evidence is preserved write-once `0600` and copied to the owner's durable location;
- the case schema is retained read-only and never reused.

Retry rules:

- no automatic retry; a failed case is closed `failed-revoked` first;
- a retry uses a new `cNNrK` schema (`K = 1…9`) with a separate approval;
- the previous attempt must be `failed-revoked`; the old schema is never reset or reused;
- a fixture defect needs a reviewed source correction, not a weakened assertion;
- an interrupted case uses `recover()` with a single-use recovery approval and can only end
  `failed-revoked`.

Stop conditions (preserve everything, do not retry/repair/reconstruct):

- any target/UUID/image/version/port/publication mismatch;
- any unexpected schema, account, grant, role, proxy or server variable;
- any source digest, approval, expiry, run UUID or head mismatch;
- any baseline count/table/audit-row/manifest mismatch;
- any unexpected test result, pending/ambiguous effect or cleanup failure;
- any witness `incomplete`/`mismatch` or missing evidence;
- any lingering runner session (do not kill it);
- any revoke/probe/observation mismatch;
- any custody/journal/chain/sequence/approval-reuse failure;
- any evidence write failure or inability to preserve the runtime.

### 6.4 E3 — rendered portal and evidence review

| Item | Bound |
|---|---|
| Window | 120 minutes |
| Scope | Run the Phase 8.10 rendered-portal checklist against the isolated synthetic population; review Batch D evidence, fixture corrections, `NOT VERIFIED` completeness results and durable copies; obtain owner sign-off |
| Acceptance | Portal checklist recorded with its own evidence; every case has a terminal state and preserved evidence; `NOT VERIFIED` claims are explicit; no production data or route used |
| Stop | Any portal failure that is not a reviewed fixture defect; any missing evidence; any unsupported completeness claim; any request to treat source/offline checks as runtime acceptance |

E3 does not authorize E4 disposal. E4 remains a separate destructive approval after evidence
review. If A-8 was not performed earlier, it belongs in E4.

## 7. Recommended authorization scope for E1–E3

Recommended owner text:

```text
Authorize E1 + E2 + E3 for the isolated 3316 Batch D target. E0 candidate source is
c0218d8f3002056b1c26ca0adc1a947ee45e746ee81994335a0d4f92b97a4638. If Q-9 is implemented by
applying the reviewed instance-lock patch, E1 uses the measured Q-9-patched fingerprint after
owner acceptance; otherwise E1 uses the E0 candidate with a reviewed equivalent exclusive
lock. E2 uses the reviewed arming patch's measured post-arming fingerprint after owner
acceptance.

E1: one 90-minute provisioning/verification window; no case schema or baseline.
E2: pilot cases 01-03, then blocks 04-09, 10-15, 16-21, 22-27, 28-33, 34-39, 40-45, 46-51;
    each block at most 3 hours; each case a single-use approval expiring within 1 hour.
E3: one 120-minute rendered-portal and evidence-review window.

Conditions: Q-6, Q-9, Q-10, Q-12, Q-14 and Q-15 recorded; owner custody account/directory
created; witness enablement separately approved; Q-14 grants recorded; evidence location
named; stop on the first unexpected result; no automatic retry; never kill a lingering
runner; never reuse a schema; never replay a committed/pending effect.

Excluded: A-8 disposal, E4 disposal, production/staging, push, deployment, any reset of the
3316 instance, and any change to A-6/A-7 evidence.
```

This is a recommendation, not an approval. The owner may narrow the case range or windows.

## 8. Source fingerprint and checks

| Item | Value |
|---|---|
| Candidate pre-arming fingerprint | `c0218d8f3002056b1c26ca0adc1a947ee45e746ee81994335a0d4f92b97a4638` |
| Basis | `SecurityAuditRuntime::fingerprint()` over the source-v3 roots (`app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `scripts/qa`, `tests`, `vendor`) |
| Prior fingerprint | `90d99da0a303bc0d9366d50eabd4e7e5ee3e48eb398ba34b64397bb6f36f3ab4`; superseded by the new custody script/guard |
| A-6/A-7 source-v5 | `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4`; unchanged, not a retroactive replacement |
| Q-9 patched fingerprint | **Not computed**; if Q-9 is implemented by patch, E1 must measure and have the owner accept it before provisioning |
| Post-arming fingerprint | **Not computed**; applying the arming patch is prohibited in E0. E2 must measure and have the owner accept it before the first case. |

Recompute with:

```bash
/usr/bin/php -n -d zend.exception_ignore_args=1 -d sys_temp_dir=/tmp/opencode \
  -r 'require "scripts/qa/security-audit-bootstrap.php"; echo SecurityAuditRuntime::fingerprint(getcwd()), "\n";'
```

Checks run for this preparation:

| Check | Result |
|---|---|
| `git apply --check docs/patches/phase8-10-batch-d-arming.patch` | PASS (patch not applied) |
| Offline 51-case manifest/grant/retry/unarmed check | PASS |
| `node --test tests/browser/batch-d-custody-prep-source.test.mjs` | 4/4 PASS |
| `bash -n scripts/qa/prepare-batch-d-custody.sh` | PASS |
| Custody dry-run | PASS; no host change |
| Prior Batch D unit suite (84 tests / 1,308 assertions) | Reused; no Batch D source change |
| Prior Batch D Node source guards (16 tests) | Reused; no Batch D source change |

No full suite, build, browser run, database, Docker, A-8, arming, push or deployment was
performed. `deployment_append_only` remains **NOT VERIFIED**.

## 9. E0 completion statement

E0's offline preparation is complete. The remaining E0 gates are owner actions, not coding
tasks:

1. independent review of this report, the profile, arming patch, custody path and
   runner/witness split;
2. record Q-6, Q-9, Q-10, Q-12, Q-14 and Q-15;
3. run the custody preparation script as root and record the owner UID/path;
4. accept the E0 candidate fingerprint, the Q-9 source gate (patched or equivalent-lock) and
   the E2 post-arming fingerprint gate.

Until those are recorded, Batch D remains **BLOCKED**, unarmed and unauthorized. A-8 is
deferred to E4. No live operation is authorized by this report.
