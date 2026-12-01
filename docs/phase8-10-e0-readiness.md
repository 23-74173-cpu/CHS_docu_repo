# Phase 8.10 E0 readiness — Batch D offline preparation

## Subsequent functional-lane result — 30 November 2026

The separately approved narrow `scripts/qa/test-phpunit.sh` functional lane has since
run once: **51 tests / 334 assertions, zero failures/errors, one PHPUnit notice**.
This is application-functional acceptance; it did not execute the retired E2 schedule,
per-case grant revocation, witness/custody acceptance, or establish
`deployment_append_only`. The notice was reported in the output summary without its
diagnostic detail; its cause remains **unverified**. Do not rerun Batch D to diagnose
it. See `PROJECT_STATUS.md` for the authoritative result and approval boundary.

## Subsequent owner-approved event-contract amendment — 29 November 2026

The owner approved contracts for the 30 previously uncovered cases. The original 21 contracts
and all 51 test selections remain intact. Closed empty event lists verify zero events; cases 46
and 51 carry exact counts, outcomes and allowlisted reason codes. The read-only witness now
records reason codes in evidence format v3. Focused offline witness/manifest checks pass.
Fresh fingerprint `d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9` was
measured with the documented source-fingerprint command; independent review and owner acceptance
are still required before arming the legacy E1–E3 runner. The separate functional lane passed,
but external witness/custody acceptance remains open.

The owner later approved a narrower 51-case functional lane through the existing locked
PHPUnit runner. Its test-specific mode preserves all case/event assertions but does not
perform per-case grant revocation, witness custody or `deployment_append_only` acceptance.
The original preparation record said it had not been executed; the subsequent one-time
result is recorded above. This lane does not arm the legacy runner.

| | |
|---|---|
| Date | 18–19 November 2026 (PHT); event-contract amendment 29 November |
| Status | **Narrow functional lane PASS; legacy E1–E3 runner remains unarmed; event-contract amendment review/fingerprint acceptance pending** |
| Batch D | Functional selection **51 tests / 334 assertions PASS**; legacy runner remains **BLOCKED**, `ARMED = false`; witness/custody and `deployment_append_only` are not accepted |
| Live authorization | One-time functional-lane authorization consumed; no legacy E1–E3, Docker, A-8 disposal, production, push or deployment authorization |
| Current unarmed source fingerprint | `d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9` (latest amendment; independent review/owner acceptance pending) |
| Prior pre-amendment fingerprint | `dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6` — superseded |
| Accepted A-6/A-7 source | `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` — unchanged, not reopened |
| `deployment_append_only` | **NOT VERIFIED** |

This report consolidates E0. It is the author's preparation record and now includes the final
independent review result in §2.6; it is not a live approval. The six owner decisions are
recorded in §3 and in [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) §1.1.
The owner custody account/directory in §4 remains a root host action. The latest
source changes and fingerprint require independent review before any arming.

## 1. What E0 established

- The retargeted Batch D profile, 51-case manifest, per-case isolation, grant lifecycle,
  retry rules and runner/witness separation were re-read and checked offline.
- The Q-9 instance-lock patch is **applied** to `prepare-browser-persistent.sh`,
  `prepare-browser-write.sh`, `test-browser.sh`, `test-phpunit.sh` and `provision.sh`; the
  `test-security-audit.sh` hunk was already present. Targeted lock tests and shell syntax
  checks pass.
- The unapplied arming patch still applies cleanly and changes only the arming constant plus
  the tests that assert the armed gate. Option B and the Feature pre-boot refusal are
  unchanged.
- The 51-case manifest is exact and is recorded in
  [`phase8-10-batch-d-case-manifest.tsv`](phase8-10-batch-d-case-manifest.tsv).
- R-E0-1 is addressed offline by the 52-path
  [`baseline manifest`](phase8-10-batch-d-baseline-manifest.tsv) and the owner checklist in
  [`baseline acceptance`](phase8-10-batch-d-baseline-acceptance.md); the owner must still
  verify the live 53-migration receipt.
- R-E0-2 is prepared: `Qa3316BatchDWitness::pdoQuery(PDO)` accepts a caller-supplied
  read-only connection, and [`the witness window`](phase8-10-batch-d-witness-window.md)
  records the owner context, private handoff, exact private command template and stop
  conditions. `connect()` still refuses and no live window is authorized.
- R-E0-4 is prepared: [`preserve-batch-d-witness.sh`](../scripts/qa/preserve-batch-d-witness.sh)
  copies the known witness documents into owner-only custody, writes `SHA256SUMS` and
  `manifest.json`, refuses overwrite and never deletes the source. The custody helper now
  also creates the owner-only witness-evidence and private-handoff directories.
- Q-15 is prepared: [`qa3316-batch-d-event-contracts.json`](../scripts/qa/qa3316-batch-d-event-contracts.json)
  and [`qa3316-batch-d-contract.php`](../scripts/qa/qa3316-batch-d-contract.php) cover the 21
  cases whose tests require positive audit events. The other 30 cases are explicitly
  **NOT VERIFIED** for event completeness.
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
boot. The final independent review passed the patch as written (finding R-E0-6 corrected the
event contracts, not the patch). Applying the patch changes the source fingerprint, so E2 must
measure and have the owner accept the **post-arming** fingerprint before the first case. E0
deliberately does not apply the patch or pre-compute that fingerprint. The Q-9 lock patch is a
separate, already-applied source change; its effect is included in the pre-arming fingerprint
in §8.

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
- durable preservation is prepared in `scripts/qa/preserve-batch-d-witness.sh`. The owner
  copies the known documents to `/var/lib/uim-qa/batch-d-witness-evidence` as write-once
  `0600` files with `SHA256SUMS` and `manifest.json`. The helper is dry-run first and
  `--apply` requires root; it has not been applied. The runner-owned
  `$HOME/.local/share/uim-qa/batch-d-evidence` directory remains only a staging location.

### 2.5 Review observations

| ID | Observation | Consequence |
|---|---|---|
| R-E0-1 | The baseline receipt contract checks `migrations > 0`, not exactly 53. | Addressed offline: the owner checklist in [`baseline acceptance`](phase8-10-batch-d-baseline-acceptance.md) requires the 52 frozen paths plus the ledger migration (53), the reviewed manifest SHA, the five required tables and zero audit rows. Live D-3 sign-off remains pending. |
| R-E0-2 | Witness `connect()` is disabled. | Prepared: `pdoQuery(PDO)` adapter and the private window procedure in [`witness window`](phase8-10-batch-d-witness-window.md). `connect()` still refuses; the owner must approve a separate credential/window before any collection. |
| R-E0-3 | The owner custody account/directory does not exist. | Still open. No armed run can pass `assertApprovedHead()` or the wrapper. This is the remaining root host action in §4. |
| R-E0-4 | Durable witness-document preservation is procedural only. | Prepared: owner-only preservation helper and custody directories. It is dry-run first, `--apply` requires root and it has not been applied; E3 must not claim evidence acceptance until the owner's durable copies and digests exist. |
| R-E0-5 | Event completeness has no contract for most cases. | Prepared for the 21 cases whose tests require positive audit events; cases 7, 8, 14, 16–37, 46 and 48–51 remain **NOT VERIFIED**. Contracts are owner-approved before witness collection and are never inferred from a test name alone. |
| R-E0-6 | The final independent review found two incomplete prepared contracts: case 12 omitted its committed `effect.completed`, and case 42 omitted three pre-proof controller validation denials and its committed `effect.completed`. Case 43 was also examined but its first invalid request is rejected by `CommitteeWorkflowAuthorityRequest` before `protect`, so its existing `denied=1` contract is correct. | Corrected offline in the manifest and guarded by exact case 12/42/43 assertions in `batch-d-event-contracts-source.test.mjs`. The 9 event-contract tests pass; the source fingerprint was re-measured after correction. This was a blocking preparation defect, now closed; it does not approve any contract or authorize a run. |

These are preparation findings. None is fixed by weakening a guard, and none authorizes a run.

### 2.6 Final independent review

The final independent review covered the remaining E0 acceptance gates: the unapplied arming
patch, owner custody helper, witness preservation, runner/witness separation, restricted
witness credential/window, all 21 prepared event contracts and the 30 explicit **NOT VERIFIED**
cases, baseline acceptance, the E1–E3 authorization package and instance-lock enforcement.
Result: **PASS after R-E0-6 correction**. No other blocking offline defect was found. The
review did not arm Batch D, open a database, use Docker, dispose of A-8, push or deploy.

## 3. Owner decisions — recorded 18 November 2026

The six decisions were accepted by the owner on 18 November 2026 and are recorded in
[`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) §1.1. The rationale below is
retained for review; the recommendation text is no longer pending. A decision is not a live
approval; each live step still needs the E1–E3 authorization in §6.

| ID | Recorded decision |
|---|---|
| Q-6 | One runner account with escaped, isolated per-case grants. |
| Q-9 | Apply the reviewed instance-lock patch; **applied 18 November**. |
| Q-10 | Separate `uimqahead` UID and `/var/lib/uim-qa/batch-d-heads` custody. |
| Q-12 | Never automatically terminate a lingering runner session; stop and preserve. |
| Q-14 | Documented restricted witness grants, excluding `mysql.user`. |
| Q-15 | Event contracts where completeness is an acceptance criterion; otherwise **NOT VERIFIED**. |

### 3.1 Q-6 — Batch D account model

**Decision:** one reused runner account with one escaped per-case grant, or one account per
case.

**Owner decision:** ACCEPTED 18 November 2026 — one runner account,
`uim_qa3316_batchd@%`, holding `USAGE` plus exactly one escaped `cNN` grant at a time,
revoked after each case.

**Practical implications:**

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

**Owner decision:** ACCEPTED 18 November 2026. The reviewed
`docs/patches/phase8-10-instance-lock-runners.patch` is **applied** to the ordinary runners
and `provision.sh`; the `test-security-audit.sh` hunk was already present.

**Practical implications:**

- provisioning cannot overlap a Batch A/Batch D window or an ordinary reset/browser runner;
- the lock file is persistent and never removed;
- E1 records the lock identity and the exclusive-mode verification;
- the Batch D case wrapper already takes the exclusive instance lock natively, so the patch
  closes the remaining provisioning/ordinary-runner gap;
- the applied patch changes the source fingerprint; the final pre-arming value in §8
  includes it, and E1 must verify and the owner must accept that value before provisioning.

**If rejected:** E1 account/schema-adjacent provisioning could overlap another QA process;
the owner would have to rely on manual process inspection. That is weaker than the prepared
lock and is not recommended.

### 3.3 Q-10 — Ledger-head custody

**Decision:** where the owner keeps the approved Batch D ledger heads.

**Owner decision:** ACCEPTED 18 November 2026 — a separate non-root owner account
(`uimqahead`) and `/var/lib/uim-qa/batch-d-heads`, with `heads.jsonl`; the owner also keeps
`/var/lib/uim-qa/batch-d-accepted-digests` for the independent `line_digest` copy. The same
helper creates owner-only witness-evidence and private-handoff directories.

**Practical implications:**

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

**Owner decision:** ACCEPTED 18 November 2026 — never automatically. Stop, preserve
evidence and return to the owner.

**Practical implications:**

- the witness evidence must show zero runner sessions and the admin re-checks;
- if a session remains, the case is not revoked and no next case starts;
- the owner decides any exceptional action in a separate incident process;
- a killed session would alter the evidence and could leave a transaction in an unknown state.

**If rejected:** a per-incident kill approval would be needed. It is not recommended because
the revoke does not reach an open session and the evidence is no longer a clean observation.

### 3.5 Q-14 — Witness observation grants

**Decision:** are the Batch D witness grants acceptable?

**Owner decision:** ACCEPTED 18 November 2026 — the least-privilege set: `PROCESS` on
`*.*`, `SELECT` on the seven `mysql` privilege tables (`db`, `tables_priv`,
`columns_priv`, `procs_priv`, `global_grants`, `role_edges`, `default_roles`), plus the
per-case `SELECT, SHOW VIEW` grant. `mysql.user` is excluded.

**Practical implications:**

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

**Owner decision:** ACCEPTED 18 November 2026 — require an owner-approved contract
wherever audit-event completeness is an acceptance criterion; otherwise record completeness
**NOT VERIFIED**. Contracts are prepared for the 21 cases whose tests require positive audit
events; the other 30 cases remain **NOT VERIFIED**.

**Practical implications:**

- the owner writes/approves the exact event set for those cases before witness collection;
- `event_completeness` can be claimed only against that contract;
- all other cases retain `NOT VERIFIED` for event completeness, generated-row integrity and
  immutable storage;
- a missing event is detectable only where a contract exists.

**If rejected:** no case may claim event completeness. The witness still records consistency,
baseline integrity and the ledger rows it can see, but completeness remains **NOT VERIFIED**.

### 3.7 Recorded decision block

The owner returned this block on 18 November 2026; it is recorded in
[`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) §1.1:

```text
Q-6  ACCEPT one runner account with one escaped per-case grant; revoke after each case.
Q-9  ACCEPT exclusive provisioning lock; reviewed instance-lock patch applied 18 November.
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
- creates `batch-d-witness-evidence` owner-only `0700`; the runner cannot read or write it;
- creates `private` owner-only `0700` for the witness handoff; the runner cannot read or
  write it;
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
  witness=/var/lib/uim-qa/batch-d-witness-evidence
  private=/var/lib/uim-qa/private
  journal=/var/lib/uim-qa/batch-d-heads/heads.jsonl
  groupadd --system uimqahead
  useradd --system --gid uimqahead --home-dir /var/lib/uim-qa --no-create-home --shell /usr/sbin/nologin uimqahead
  install -d -o root -g root -m 0755 /var/lib/uim-qa
  install -d -o uimqahead -g uimqahead -m 0755 /var/lib/uim-qa/batch-d-heads
  install -d -o uimqahead -g uimqahead -m 0700 /var/lib/uim-qa/batch-d-accepted-digests
  install -d -o uimqahead -g uimqahead -m 0700 /var/lib/uim-qa/batch-d-witness-evidence
  install -d -o uimqahead -g uimqahead -m 0700 /var/lib/uim-qa/private
  install -o uimqahead -g uimqahead -m 0644 /dev/null /var/lib/uim-qa/batch-d-heads/heads.jsonl
Dry run only. Re-run with --apply as root after the owner approves Q-10.
```

**Owner command after Q-10 is accepted:**

```bash
/bin/bash -p scripts/qa/prepare-batch-d-custody.sh --dry-run   # review
sudo /bin/bash -p scripts/qa/prepare-batch-d-custody.sh --apply
```

The apply step must be run by the owner/root from a trusted clean shell. It prints
`UIM_QA_BATCHD_HEAD_OWNER_UID`, the head directory, the accepted-digest directory, the
witness-evidence directory and the private-handoff directory. The journal remains empty
until the owner appends the first approved head line. This is the one E0 action that could
not be completed here because root is unavailable; it is **not** a completed custody setup.

## 5. Manifest, isolation, grants, retries and evidence validation

| Area | Validated contract | Result |
|---|---|---|
| Manifest | 51 cases / 27 methods / exact datasets / unique schemas | PASS |
| Isolation | fresh physical schema per case; one case grant; no reset/truncate/reuse | PASS by source contract |
| Target | 3316 only; Option B 3315 and protected schemas refused | PASS |
| Runner grants | `USAGE` plus one escaped `cNN` grant with the ten listed privileges | PASS by source contract |
| Witness grants | per-case `SELECT, SHOW VIEW`; Q-14 observer set recorded | PASS by source contract |
| Revocation | post-revoke `USAGE` only; probe and observation required | PASS by source contract |
| Retry | new `cNNrK` schema only; earlier attempt `failed-revoked`; separately approved | PASS |
| Witness | clean case needs complete evidence; failed case needs probe + observation | PASS; adapter prepared, `connect()` disabled |
| Baseline | 52 frozen paths plus ledger migration; manifest SHA | PASS offline; live D-3 sign-off pending |
| Events | 51 owner-approved contracts, including explicit no-event and reason-coded cases | Definitions prepared/offline-tested; runtime completeness remains **NOT VERIFIED** |
| Evidence | write-once `0600` runtime files; owner preservation helper | Prepared; not applied |

The 51-case manifest is exact. Case isolation is physical and one-way: a schema is created,
baselined, used by exactly one case and retained read-only. A retry is a new `cNNrK` schema,
not a reset. The runner cannot create/drop schemas, grant/revoke or select a second test.
The owner must still independently record the 53-migration baseline (R-E0-1).

## 6. Consolidated E1–E3 execution plan

The owner-facing package is
[`phase8-10-e1-e3-authorization-package.md`](phase8-10-e1-e3-authorization-package.md);
this section is the supporting detail.

### 6.1 Authorization shape

Request **one consolidated live authorization** for E1 + E2 + E3, with E4 separate. The
authorization should name:

- the current contract-amended source fingerprint
  `d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9`; it requires independent
  review and owner acceptance before any arming or provisioning;
- the Q-9 source gate: the reviewed instance-lock patch is already applied; E1 must verify
  the measured fingerprint and the owner must accept it before provisioning;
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

Q-9 is recorded and the reviewed instance-lock patch is applied. E1 must verify the current
contract-amended fingerprint and the owner must accept it before provisioning. A-8 is **not**
part of E1; it is deferred to E4.

### 6.3 E2 — per-case execution

Preconditions: E1 accepted; arming patch applied after independent review; post-arming
fingerprint measured and accepted; Q-14/Q-15 recorded; witness adapter and private window
approved; all 51 owner-approved event contracts generated; owner custody journal ready;
preservation helper applied; state ledger initialized; per-case approvals available.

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
   confirms no runner session and no runner privilege row. Preserve the documents with the
owner helper before recording the terminal state.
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
After independent review, authorize E1 + E2 + E3 for the isolated 3316 Batch D target. The
contract-amended source fingerprint is
d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9; E1 must independently
verify it and obtain owner acceptance before provisioning. E2 requires the separately reviewed
arming patch and a newly measured/accepted post-arming fingerprint.

E1: one 90-minute provisioning/verification window; no case schema or baseline.
E2: pilot cases 01-03, then blocks 04-09, 10-15, 16-21, 22-27, 28-33, 34-39, 40-45, 46-51;
    each block at most 3 hours; each case a single-use approval expiring within 1 hour.
E3: one 120-minute rendered-portal and evidence-review window.

Conditions: Q-6, Q-9, Q-10, Q-12, Q-14 and Q-15 recorded; owner custody account/directories
created; witness adapter/private window separately approved; all 51 event contracts match the
reviewed source; owner preservation helper applied; stop on the first unexpected result; no
automatic retry; never kill a lingering runner; never reuse a schema; never replay a committed/
pending effect. Event completeness remains NOT VERIFIED until case-specific witness acceptance.

Excluded: A-8 disposal, E4 disposal, production/staging, push, deployment, any reset of the
3316 instance, and any change to A-6/A-7 evidence.
```

This is a recommendation, not an approval. The owner may narrow the case range or windows.

## 8. Source fingerprint and checks

| Item | Value |
|---|---|
| Current contract-amended source fingerprint | `d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9` — measured, independent review/owner acceptance pending |
| Prior pre-amendment fingerprint | `dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6` — superseded |
| Basis | `SecurityAuditRuntime::fingerprint()` over the source-v3 roots (`app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `scripts/qa`, `tests`, `vendor`) |
| Prior fingerprint | `084d81aab80d34024701153912ef1d53bd3214e81e03761ffcca97ad9150254c`; superseded by the 19 November custody/preservation apply-mode dispatcher correction. It had superseded `6e8e702a5d27cca2a11d1f22f698e2066bb40ad699138cbc68f21e7a6300069d` after the R-E0-6 event-contract manifest and guard correction. Earlier `c0218d8f3002056b1c26ca0adc1a947ee45e746ee81994335a0d4f92b97a4638` remains historical |
| A-6/A-7 source-v5 | `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4`; unchanged, not a retroactive replacement |
| Q-9 patched fingerprint | Included in the prior pre-amendment fingerprint; verify and accept the current fingerprint before provisioning |
| Prior post-arming fingerprint | `ff1a1ed214d37ebbe4ba178144c535c7fdca1d352f5410182ac790a0023188ce`; historical and superseded by the contract amendment |

Recompute with:

```bash
/usr/bin/php -n -d zend.exception_ignore_args=1 -d sys_temp_dir=/tmp/opencode \
  -r 'require "scripts/qa/security-audit-bootstrap.php"; echo SecurityAuditRuntime::fingerprint(getcwd()), "\n";'
```

Current focused offline checks for the contract amendment:

| Check | Result |
|---|---|
| `git apply --check docs/patches/phase8-10-batch-d-arming.patch` | PASS (patch not applied) |
| `node --test tests/browser/batch-d-event-contracts-source.test.mjs tests/browser/batch-d-preparation-source.test.mjs` | PASS; 16 tests |
| `tests/Unit/Qa3316BatchDWitnessTest.php` | PASS; 13 tests / 326 assertions |
| PHP syntax and scoped Pint | PASS |
| Database, Docker, runner, witness, arming, push or deployment | NOT RUN |

No full suite, build, browser run, database, Docker, A-8, arming, push or deployment was
performed. `deployment_append_only` remains **NOT VERIFIED**.

## 9. E0 completion statement

The original E0 preparation review is **PASS after R-E0-6 correction**. The contract amendment
has focused offline checks but still needs independent source review. Remaining gates:

1. run the custody preparation script as root and record the owner UID/directories;
2. independently review and accept current fingerprint
   `d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9`;
3. prepare/approve the separate witness window and private handoff;
4. issue the E1–E3 authorization in §6/§7.

Until those are recorded, Batch D remains **BLOCKED**, unarmed and unauthorized. A-8 is
deferred to E4. No live operation is authorized by this report.
