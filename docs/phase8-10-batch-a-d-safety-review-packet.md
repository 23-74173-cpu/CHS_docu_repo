# Phase 8.10 — Batch A / Batch D safety review packet

Prepared 12 November 2026. **Nothing here authorizes or executes anything.** Batch A and Batch D
stay **BLOCKED** until the owner's separate approval of each step.

| Stage | Status |
|---|---|
| Author pre-review (by the plans' author, the coding agent) | DONE. Findings and corrections below |
| First independent document review | Received: findings F-01 … F-08 |
| Author corrections for F-01 … F-08 (revision 2) | DONE by the coding agent; see §0. **Not independently reviewed** |
| Review findings on revision 2 | Relayed by the owner: F2-01 … F2-06 |
| Author corrections for F2-01 … F2-06 (revision 3) | DONE by the coding agent; see review package §0A. **Not independently reviewed** |
| Independent safety review of revision 3 | **NOT STARTED** |
| Owner authorization of each step | **NOT GIVEN** |

The author pre-review is **not** the independent review the plans require. It only checks the
plans against the source so the reviewer starts from verified facts.

## 0. Revision 2: disposition of the independent review findings

The full disposition, evidence and residual risks are in the review package, §0
([`phase8-10-independent-security-review-package.md`](phase8-10-independent-security-review-package.md)). "Corrected by author" is not "reviewed".

| Finding | Correction (local commit) | Evidence | Remaining risk | Status |
|---|---|---|---|---|
| F-01 ledger immutability (HIGH) | Capability boundary documented; `deployment_append_only` stays NOT VERIFIED; database-level probe described as future work only | `security-audit-console.php:629`; query boundary `:255-288` | No database-enforced immutability | OPEN (documented). Pending review |
| F-02 reset-schema exclusion (HIGH) | Named deny of the 3316 reset and browser schemas in both guards (`c8d9dc9`); audit-only target profile (`7f7f412`) | `security-audit-3316-guards.test.mjs` 7/7 (mutation-checked); `Qa3316AuditProfileTest` 10/10 | The name list must be kept current | Corrected by author. Pending review |
| F-03 Batch D grant lifecycle (HIGH) | Fail-closed lifecycle, grant, revoke and visibility checks (`162e360`) | `Qa3316BatchDTest` 14/14 (mutation-checked) | No runner or ledger persistence yet; live revoke timing unverified | Partially addressed. Pending review |
| F-04 Batch D arming and isolation (HIGH) | Additive unarmed 3316 profile (`162e360`); arming patch prepared, not applied | Same; both existing refusals intact | Arming patch not compiled; runner not written | Partially addressed. Pending review |
| F-05 fingerprint approvals (MEDIUM) | Separate pre-run (A-5) and post-run (A-7) owner approvals, recomputed from witness evidence | Package §3.7 | Witness tool not written | Documented. Pending review |
| F-06 image identity (MEDIUM) | Narrow digest predicate; exact `Config.Image` equality kept (`c8d9dc9`) | 2 accepted / 19 refused cases | Owner verifies the digest at the registry | Corrected by author. Pending review |
| F-07 account host (MEDIUM) | Analysis: `'%'` versus the measured gateway `172.19.0.1`; no change | Docker network metadata | `USER()` not measured live | OPEN: decision Q-1 |
| F-08 cross-schema concurrency (MEDIUM) | Instance-lock design (exclusive for security batches, shared for ordinary runners); not applied | Only `test-phpunit.sh` takes any lock | Operator attestation until applied | OPEN: design, pending review |

Additional checklist items for revision 2, **all NOT REVIEWED**: RA-13 … RA-16 and RD-11 …
RD-15, plus questions Q-7 (witness tool) and Q-8 (instance lock). They are listed in the
package §8. The 22 items in §4 below remain NOT REVIEWED.

Plans under review:
- Batch A: [`phase8-10-batch-a-3316-preparation.md`](phase8-10-batch-a-3316-preparation.md)
- Batch D: [`phase8-10-batch-d-retarget-plan.md`](phase8-10-batch-d-retarget-plan.md)
- Request: [`phase8-10-batch-a-d-authorization-request.md`](phase8-10-batch-a-d-authorization-request.md)

## 1. Author pre-review: claims checked against source (read-only)

| # | Claim in the plans | Source evidence | Result |
|---|---|---|---|
| P-1 | The Batch A runner rejects 3316 today | `security-audit-console.php:112` (literal port set without 3316); `security-audit-qa-source.test.mjs:621-633` asserts that refusal | Confirmed |
| P-2 | The runner would also reject the 3316 image | `test-security-audit.sh:162` requires `mysql:<version>`; console `:568` compares it with `Config.Image`, which is `mysql:8.0.45@sha256:4af1…c2ff` (`docker inspect`, selected fields only) | Confirmed. A second source change is needed |
| P-3 | The container passes the resource and publication checks | `validateContainer()`; inspect: 805306368 / 1000000000 / 256; `3306/tcp → 127.0.0.1:3316`; `33060/tcp` unbound | Confirmed |
| P-4 | Grants must be literal, escaped, schema-level | `grantCapabilities()` `:204-237`: the regex accepts only `ON <schema>.*`; with partial_revokes OFF the scope must be `` `test\_uim\_…` `` | Confirmed. Table-level grants would be refused |
| P-5 | The runner needs SELECT/INSERT/UPDATE/DELETE always and CREATE only for `apply-and-test` | `identity()` `:467`; `:578` | Confirmed. So the stage-2 DDL revoke is compatible with `verify-existing` |
| P-6 | The runner must see exactly one schema | `identity()` `:461`; `preflight.sh:62-64` (ordinary runners) | Confirmed. **Led to the Batch D correction (§2)** |
| P-7 | Other 3316 runners are unaffected by new schemas | `preflight.sh:62-64` runs per account. The existing grants (`provision.sh:168-170`) are unescaped, and none of their `_`-wildcard patterns matches `…_audit` or `…_batchd_cNN` | Confirmed by pattern reading. **Live `SHOW GRANTS` and preflight re-run still needed** |
| P-8 | The lock does not exclude other QA runners on the same instance | `test-security-audit.sh:196`; console `:137`: the key is (port, schema) | Confirmed. `NO_COMPETING_WRITERS` relies on an operator check |
| P-9 | The ledger digest still equals the pinned value | `sha256sum`: `bb7c4216…68c2e` = `LocalQaDatabase::LEDGER_SHA256` | Confirmed |
| P-10 | The Batch A tests are compatible with non-reset mode | `validateTestClass()` `:160-164` refuses reset traits; `SecurityAuditTest` / `SecurityAuditPolicyTest` use none | Confirmed |
| P-11 | The migration fixes engine and collation independently of schema defaults | Ledger migration `:91-92` (`ENGINE=InnoDB ROW_FORMAT=DYNAMIC … utf8mb4_unicode_ci`); `ledgerSchema()` `:519` | Confirmed |
| P-12 | The runtime parent is acceptable | `test-security-audit.sh:213-216`; `/tmp/opencode` is `drwxr-xr-x joed` | Confirmed (re-check at run time) |
| P-13 | The handoff needs exactly 14 fields and 15 expected values | `test-security-audit.sh:78-84`, `:130-138` | Confirmed |
| P-14 | No 3316 baseline driver exists | The only reviewed driver is `LocalQaDatabase::baseline()`, bound to 3315 and `uim_local_b4d@172.30.90.1` | Confirmed. Blocker |
| P-15 | Option B files stay unchanged by the plans | Both plans are additive; no edit to `local-qa-database.php`, `local-qa-batch-d.php`, `BatchDProtectedActionsTest.php` or `LocalQaDatabaseTest.php` | Confirmed (`git diff` empty for them) |

Not checkable without credentials, so left for the reviewer and operator: the server's
`partial_revokes`, `event_scheduler`, `local_infile`, `time_zone` and session `TIMEDIFF`; the
exact `SHOW GRANTS` rendering; and `CURRENT_USER()` for a `'%'` account over loopback.

## 2. Corrections made in this pass

1. **Batch D grant model.** The "51 grants up front" and "pattern grant" options would make
   the runner see more than one schema from case 2 onward, which P-6 refuses. They are
   **withdrawn**. They are replaced by a single-case grant window: grant on `cNN`, run, collect
   witness evidence, revoke, and confirm the runner is back to `USAGE` only before the next
   case. A per-case account remains the alternative.
2. **Batch A pre-checks** gained the `/tmp/opencode` and UTC `TIMEDIFF` checks.
3. **Witness credential** moved to its own private directory, so the runner's selector
   directory holds only the digest-bound handoff.

## 3. Questions for the independent reviewer

1. Is `'%'` acceptable as the account host? It matches how the existing 3316 accounts were
   provisioned, the port is loopback-only and the container is alone on its bridge. Otherwise,
   measure and pin a host first.
2. Should the 5a change also add an explicit deny of `test_uim_qa3316_phpunit` in both the
   shell guard (`:155`) and the console (`:106`)? The plan says yes.
3. Is the regex in 5b narrow enough: an optional exact `@sha256:<64 lowercase hex>`, with
   exact equality to `Config.Image` kept?
4. Is the append-only evidence adequate without database-enforced UPDATE/DELETE denial on the
   ledger table? That denial would need a runner grant-parser change, which is **not**
   proposed.
5. Should the 3316 baseline driver be a new profile beside `LocalQaDatabase`, reusing
   `FreshQaBaseline` and `IsolatedQaContactProvider`, or a parameterisation of it? The plans
   assume a new profile, so the Option B source stays byte-identical.
6. Batch D: is reusing one account across cases, with grants revoked between cases,
   acceptable, or is one account per case required?

## 4. Independent reviewer checklist

Mark each item PASS / FAIL / N/A with the reviewer's initials. **All items are NOT REVIEWED.**

**Batch A**

| # | Item | Status |
|---|---|---|
| RA-1 | The §3 pre-check SQL is read-only, and its stop conditions are complete | NOT REVIEWED |
| RA-2 | The stage-1 SQL grants only on the escaped audit schema; no global, role, GRANT OPTION, trigger, event or routine rights | NOT REVIEWED |
| RA-3 | The witness is SELECT/SHOW VIEW only, on the audit schema only | NOT REVIEWED |
| RA-4 | The stage-2 REVOKE leaves exactly SELECT, INSERT, UPDATE, DELETE | NOT REVIEWED |
| RA-5 | The 5a port diff keeps the anchors and the exact-equality checks, and adds the reset-schema deny | NOT REVIEWED |
| RA-6 | The 5b image diff accepts only an exact digest suffix; `validateContainer()` equality is unchanged | NOT REVIEWED |
| RA-7 | The source-test updates assert both acceptance and the refusal of non-canonical forms | NOT REVIEWED |
| RA-8 | The baseline driver design applies only the 52 frozen non-ledger paths; no seed, `.env` or `FolderProvisioner`; it never self-approves the baseline digest | NOT REVIEWED |
| RA-9 | The procedure keeps the window ≤ 1 h, makes exactly one invocation per mode and never retries automatically | NOT REVIEWED |
| RA-10 | The isolation checks cover the existing three accounts and schemas before and after | NOT REVIEWED |
| RA-11 | Disposal and rollback touch only the audit schema and its two accounts | NOT REVIEWED |
| RA-12 | No step reads or prints secrets; logs are redacted | NOT REVIEWED |

**Batch D**

| # | Item | Status |
|---|---|---|
| RD-1 | Option B files are byte-identical, and both existing refusals remain | NOT REVIEWED |
| RD-2 | The case names derive from the existing 27/51 inventory; any count change refuses | NOT REVIEWED |
| RD-3 | The per-case GRANT/REVOKE template is fully escaped and yields exactly one visible schema per case | NOT REVIEWED |
| RD-4 | The runner has no global CREATE; schemas are created only by the bootstrap admin | NOT REVIEWED |
| RD-5 | Arming needs a reviewed source path plus an exact case index; no environment flag alone arms it | NOT REVIEWED |
| RD-6 | The per-case runtime (key, storage, cache, session, mail, queue) is outside the checkout | NOT REVIEWED |
| RD-7 | The destructive-operation table is complete, with nothing outside the current `cNN` | NOT REVIEWED |
| RD-8 | A re-run uses a new `rN` schema; retained schemas are never reset | NOT REVIEWED |
| RD-9 | Stop-on-first-unexpected and evidence preservation are explicit | NOT REVIEWED |
| RD-10 | The offline safety unit tests cover each refusal listed in plan §5.5 | NOT REVIEWED |

Reviewer: ____________ Date: ____________ Outcome: NOT REVIEWED

## 5. Authorization forms (owner; blank = not authorized)

Each row is a separate, single-use approval. An approval for one step does not cover the next.

**Batch A (A1)**

| Step | What is authorized | Approval id | Expires (UTC, ≤ 1 h where applicable) | Owner | Date |
|---|---|---|---|---|---|
| A-0 | Target choice: A1 (3316) or A2 (3313/3314) | | n/a | | |
| A-1 | Read-only pre-checks (prep §6 step 1) | | | | |
| A-2 | Land the reviewed 5a + 5b source changes and re-measure the source digest | | n/a | | |
| A-3 | Bootstrap SQL stage 1 (schema + two accounts) | | | | |
| A-4 | Write the private handoff and witness files; record the handoff digest | | | | |
| A-5 | Land the reviewed 3316 baseline driver; run the baseline; approve the baseline digest | | | | |
| A-6 | One `apply-and-test` invocation | | | | |
| A-7 | Stage-2 REVOKE, then one `verify-existing` invocation | | | | |
| A-8 | Controlled disposal (later, after the evidence review) | | | | |

**Batch D (D1)**

| Step | What is authorized | Approval id | Expires | Owner | Date |
|---|---|---|---|---|---|
| D-0 | Target and account model choice | | n/a | | |
| D-1 | Land the reviewed 3316 Batch D profile, arming path and runner | | n/a | | |
| D-2 | Bootstrap: create the two accounts (USAGE only) | | | | |
| D-3 | Case window(s): cases __ to __ (grant, run, witness, revoke per case) | | | | |
| D-4 | Controlled disposal of the retained case schemas and accounts | | | | |

Phase 8.10 stays **PENDING** until these runtime security items are evidenced or explicitly
waived by the owner.
