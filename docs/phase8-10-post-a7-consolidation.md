# Phase 8.10 — post-A-7 consolidation and next-batch plan

**Status: PREPARATION ONLY — NO LIVE RUN, DISPOSAL, RESET, ARMING, PUSH OR DEPLOYMENT.**
Prepared 18 November 2026 after A-7 acceptance. This document consolidates the remaining
Phase 8.10 work into practical batches, records the A-7 `max_id` finding, and answers the
Batch D / Batch A database dependency question. It does not authorize any database, Docker,
host, browser or Git publication step.

## 1. Preserved state

| Item | State |
|---|---|
| A-6 | **PASS** — `UIM-QA-A6-20261118-02`, 53 migrations, 15 CHECK constraints, 8 ledger rows, 20 fixture users, 22 tests / 115 assertions |
| A-7 | **PASS** — `UIM-QA-A7-20261118-01`, stage-2 runner grants `SELECT, INSERT, UPDATE, DELETE`, post-run digest `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e`, `verify-existing` 22 tests / 115 assertions, post-verify 16 ledger rows with the earlier 8 unchanged |
| A-7 evidence | `/home/joed/uim-qa-evidence/UIM-QA-A7-20261118-01`; `SHA256SUMS` verified; read-only for this preparation |
| A-6/A-7 source | Accepted source-v5 `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at `75e3926` |
| Batch D | **UNARMED**; no case, schema, account, container or Docker resource was touched |
| `deployment_append_only` | **NOT VERIFIED** — unchanged |

No A-6 or A-7 stage was rerun. The A-7 first-attempt failure record and continuation remain
preserved.

## 2. A-7 `max_id` finding and regression guard

The incorrect acceptance guard compared `ledger.max_id` with the number of ledger rows and
required `max_id=8`. The A-7 post-run witness had **8 rows with ids 1, 3, 5, 7, 8, 9, 10, 14**
(max id 14), so that guard refused valid evidence. The guard lived only in the ephemeral
`/tmp/opencode/a7-live.sh`; it is **not retained in executable repository code**.

Repository behaviour is correct:

- `scripts/qa/qa3316-audit-witness.php` computes `count` from the row count and `max_id` from
  the last observed id.
- `scripts/qa/qa3316-witness-recompute.py` checks `count == len(rows)` and
  `max_id == ids[-1]`; it never equates `max_id` with `count`.
- `scripts/qa/qa3316-a5-baseline.php` uses count and prefix checks, not a max-id/row-count
  equality.

Because the erroneous guard was not in repository code, no production source correction was
needed. An offline regression test was added so the valid non-contiguous shape cannot be
mistaken for corruption again:

- `tests/Unit/Qa3316AuditWitnessTest.php`
  `test_non_contiguous_ledger_ids_use_the_last_id_as_max_not_the_row_count`
- Fixture: ids `[1, 3, 5, 7, 8, 9, 10, 14]`; asserts `count=8`, `min_id=1`, `max_id=14`, and
  `max_id !== count`.
- It also forges `max_id = count` and asserts the recomputation still refuses it (`exit 2`).

Focused offline verification:

```text
php vendor/bin/phpunit --no-configuration --do-not-cache-result \
  --bootstrap vendor/autoload.php tests/Unit/Qa3316AuditWitnessTest.php
9 tests / 124 assertions / 0 failures
php -l tests/Unit/Qa3316AuditWitnessTest.php   # no syntax errors
vendor/bin/pint --test tests/Unit/Qa3316AuditWitnessTest.php   # passed
```

The test-only change is inside the source-v3 manifest root (`tests`), so the candidate source
fingerprint is now
`90d99da0a303bc0d9366d50eabd4e7e5ee3e48eb398ba34b64397bb6f36f3ab4`. This is a **candidate**
for the next batch, not a retroactive replacement for the accepted A-6/A-7 source-v5
`8ae88a…cbb4`. The owner/reviewer must accept the exact next-batch revision and digest before
any live use.

## 3. Does Batch D need the Batch A database before A-8?

**No.** Batch D and Batch A share only the existing isolated 3316 container/volume/network/
image and server UUID. They do not share a schema, account or ledger:

| Resource | Batch A | Batch D retarget |
|---|---|---|
| Schema | `test_uim_qa3316_audit` | `test_uim_qa3316_batchd_c01` … `_c51` (plus approved `rN` retries) |
| Accounts | Batch A runner/witness | `uim_qa3316_batchd`, `uim_qa3316_batchd_ro` |
| Ledger | Batch A `security_audit_events` | per-case `cNN` ledger |
| Container / UUID / image | `uim-mysql-qa-3316-20261111` / `ce0ac410-…` / `mysql:8.0.45@sha256:4af1…` | same, reused only as the isolated host |

The Batch D profile explicitly lists `test_uim_qa3316_audit` as a refused schema and requires
the runner to see only its current `cNN` schema. The runner has no grant on the Batch A audit
schema, so the audit schema's presence is invisible to the Batch D one-schema check. A-8
preserves the container, volume, network, image and the browser/phpunit schemas/accounts; it
drops only the audit schema and its two audit accounts.

Therefore:

- **A-8 is not a prerequisite for Batch D.**
- **Batch D is not a prerequisite for A-8.**
- No pending verification still reads the Batch A database. A-6/A-7 evidence is captured;
  the ledger is preserved evidence, not a live dependency. Any future re-verification would
  need a fresh A-5/A-6/A-7 sequence, not the current database.
- A-8 can be deferred and folded into the Batch D cleanup/disposal window, avoiding a
  separate live approval. If the owner prefers a clean instance first, A-8 can be the first
  step of the same live window; it does not change Batch D's schema/account plan.

`deployment_append_only` remains **NOT VERIFIED**; neither A-8 nor Batch D resolves the
database-enforced immutability limitation (F-01/Q-4). That is separate future work.

## 4. Offline preparation evidence

All checks below are source-only: no app boot, PDO, Docker, credentials or live target.

| Check | Result |
|---|---|
| Batch D unit suite (`Qa3316BatchDTest`, `…ArmingTest`, `…BaselineTest`, `…HeadCustodyTest`, `…LifecycleTest`, `…StatementBoundaryTest`, `…StateTest`, `…WitnessTest`) | **84 tests / 1,308 assertions PASS** |
| Batch D source guards (`batch-d-preparation-source.test.mjs`, `batch-d-runner-source.test.mjs`) | **16 tests PASS** |
| A-7 non-contiguous witness regression (`Qa3316AuditWitnessTest`) | **9 tests / 124 assertions PASS** |
| Candidate source fingerprint | `90d99da0a303bc0d9366d50eabd4e7e5ee3e48eb398ba34b64397bb6f36f3ab4` |

The Batch D guards confirm the prepared class refuses before application boot, the wrapper
refuses before arguments/environment/locks, the owner-custody journal is required, the runner
never collects witness evidence, and `ARMED` remains false.

## 5. Remaining work as practical batches

The batches below group work so the owner is not asked for a separate approval for every
intermediate operation. Destructive steps remain separately gated.

### E0 — Review, source acceptance and head custody (no live DB)

- Independent review of the retargeted 3316 Batch D profile, arming patch, head-custody
  validator/wrapper, runner/witness split and the exact Feature selection.
- Batch D owner decisions Q-6 (one per-case grant), Q-9 (provisioning lock), Q-10
  (separate owner UID and head directory), Q-12 (never kill a lingering runner), Q-14
  (witness observation grants) and Q-15 (event contract or `NOT VERIFIED`) are recorded as
  accepted on 18 November; Q-9 is applied.
- Create the separate owner OS account and custody directory/journal (owner host action; no
  database).
- Accept the exact next-batch source revision and fingerprint.
- **Live authorization: none.** This is the immediate next batch.

**E0 offline result (18 November 2026):** the author review, 51-case manifest, arming-patch
check, Q-9 lock patch, baseline manifest/checklist, witness adapter/window, preservation
helper, event contracts and E1–E3 plan are complete. Final pre-arming fingerprint
`6e8e702a…069d`. The root custody account/directories and independent fingerprint review
remain pending; no armed run can pass custody. See
[`phase8-10-e0-readiness.md`](phase8-10-e0-readiness.md) for the consolidated decision
package and exact authorization scope.

### E1 — Batch D provisioning (live, one approval)

- Verify the exact 3316 container/volume/network/image/UUID and loopback-only publication.
- Do **not** perform A-8 here. A-8 is independent and deferred to E4; no Batch D prerequisite
  requires earlier disposal.
- Create the Batch D runner and witness accounts with USAGE only; verify server variables,
  strict mode, `CURRENT_ROLE=NONE`, empty per-case state and the shared lock.
- Write the private handoff in a new `0700` directory outside the checkout and `/tmp`.
- **No case schema, baseline or test yet.**

### E2 — Batch D per-case execution (live, batched approval)

- For each approved case range, sequentially: create `cNN`, grant the runner exactly the
  current case schema, run the reviewed 52-migration baseline + ledger migration, execute
  exactly one selected case, collect witness evidence, confirm the runner session ended, then
  revoke. Never reuse a schema; retries use a new approved `cNNrK`.
- Stop on the first unexpected result and preserve evidence. Do not replay a
  committed/pending effect.
- Approve bounded case ranges or a bounded window rather than 51 separate approvals.
- The witness keeps SELECT on retained case schemas for the evidence review; the runner
  returns to USAGE only before the next case.

### E3 — Rendered-portal acceptance and evidence review (live browser)

- Run the Phase 8.10 rendered-portal checklist against the isolated synthetic population.
- Review the Batch D evidence, fixture corrections and any `NOT VERIFIED` completeness
  results.
- Obtain explicit owner sign-off. Until then Batch D is source-prepared, not runtime-accepted.

### E4 — Controlled disposal (live, separate destructive approval)

- After evidence review, drop all Batch D `cNN`/`rN` schemas, the two Batch D accounts and the
  per-case runtimes.
- Drop the Batch A audit schema `test_uim_qa3316_audit` and its two accounts here (A-8),
  unless the owner separately authorized A-8 earlier.
- Preserve evidence for the Q-13 retention period (≥ 90 days or until 8.10 sign-off,
  whichever is later). Never use migration `down()` or a broad Docker prune as disposal.

### Not a batch

- `deployment_append_only` remains **NOT VERIFIED**. Database-enforced ledger immutability
  (F-01/Q-4) is separate future work, not part of Batch A or Batch D.

## 6. Recommended next execution batch

**E0 offline preparation is complete.** The author review, 51-case manifest, arming-patch
check, Q-9 lock patch, baseline manifest/checklist, witness adapter/window, preservation
helper, event contracts and E1–E3 plan are recorded in
[`phase8-10-e0-readiness.md`](phase8-10-e0-readiness.md). E0 still needs independent review,
the root custody account/directories and source-fingerprint acceptance. Batch D cannot be
armed or provisioned before those owner gates pass.

After E0 sign-off, request **E1 + E2 + E3 as one consolidated live authorization** with
bounded case blocks and the exact target, then keep **E4** as a separate destructive disposal
approval. A-8 is deferred to E4; no concrete Batch D prerequisite requires earlier disposal.

## 7. Explicit non-actions in this preparation

- No A-7 rerun; A-7 evidence remains preserved.
- No A-8 disposal, database reset, schema/account drop or Docker operation.
- No Batch D arming, provisioning, baseline or case execution.
- No push, deployment or production database change.
- No change to the accepted A-6/A-7 source-v5 fingerprint; the new fingerprint is a candidate
  for the next batch only.
- `deployment_append_only` remains **NOT VERIFIED**.

## 8. References

- [`phase8-10-batch-a-execution-plan.md`](phase8-10-batch-a-execution-plan.md) — A-3 … A-8 and A-7 evidence.
- [`phase8-10-batch-d-retarget-plan.md`](phase8-10-batch-d-retarget-plan.md) — Batch D target, per-case lifecycle, grants.
- [`phase8-10-batch-d-head-custody.md`](phase8-10-batch-d-head-custody.md) — owner custody journal and UID rules.
- [`phase8-b4-batch-d-operator-handoff.md`](phase8-b4-batch-d-operator-handoff.md) — reviewer gates, recovery, coverage.
- [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) — Q-6/Q-9/Q-10/Q-12/Q-14/Q-15.
- [`uim-remaining-work-progress.md`](uim-remaining-work-progress.md) — consolidated progress.
