# CHS SC · UIM — Phase 8.10 Batch A / Batch D independent security review package (revision 4)

| | |
|---|---|
| Revision | 4, 12 November 2026, with §13 (source-review corrections SR-01 … SR-05) and §14 (bundle-v2 review findings V2-01 … V2-03) and §15 (bundle-v3 review findings V3-01, V3-02), 12 November 2026. It records the R3-01 … R3-05 preparation work (§12) and does not replace revision 3's F2 evidence (§0A). Revision 3 answered F2-01 … F2-06; revision 2 answered F-01 … F-08 (§0) |
| Prepared by | The coding agent that wrote the plans **and** the corrections. Nothing here is independently reviewed |
| Repository state | Branch `dev/continue`. Revision 3 code evidence is at commit `f450012` (§0A, §11). Revision 4 work is on top of `3201f31`; local commits only, nothing pushed. **§5 line references stay pinned to `162e360`.** Commit `e308617` inserted lines into `security-audit-console.php` after line 117 and into `test-security-audit.sh` after line 167, so read the §5 references in those two files at `162e360` |
| Phase 8.9 | **COMPLETE** (owner decision, 11 November 2026) |
| Phase 8.10 | **PENDING** |
| Independent review of revision 3 / revision 4 | **NOT STARTED** |
| Owner authorization to execute anything | **NONE GIVEN** |

> **Preparing this package authorizes nothing.** No Batch A or Batch D step and no database
> administration may run until the owner signs the specific single-use approval in §9. Author
> corrections are **not** independent review. Offline tests show only what they test; they do
> not establish runtime safety.

> **Post-revision-4 status (18 November 2026):** this document remains the revision-4 review
> snapshot. The Q-9 instance-lock patch has since been applied to the ordinary runners and
> `provision.sh`; Q-6/Q-9/Q-10/Q-12/Q-14/Q-15 are owner accepted; the final pre-arming source
> fingerprint is `6e8e702a…069d`; witness collection has a prepared `pdoQuery(PDO)` adapter
> but `connect()` still refuses; and witness preservation/event contracts are prepared. See
> [`phase8-10-e0-readiness.md`](phase8-10-e0-readiness.md) and
> [`phase8-10-e1-e3-authorization-package.md`](phase8-10-e1-e3-authorization-package.md).
> The R3-04 "unapplied" label below is historical, not the current source state.

Labels:
- **[EXISTING]**: repository source as read at the commit above.
- **[APPLIED]**: changed in this round, committed locally, offline-tested, and **not**
  independently reviewed.
- **[PREPARED-UNAPPLIED]**: a reviewable patch or design that is not in the source.
- **[UNRESOLVED]**: a decision for the reviewer or owner.
- **[OBSERVED]**: a read-only host observation (Docker metadata, sockets, file hashes). No
  database connection was opened and no credential file was read.

No secrets appear here. Passwords are placeholders. Only credential *field names* are listed.

Revision 3's rows below describe the revision-3 state. Where §12 changes what exists (the
Batch D runner, baseline contract, head custody, evidence vault, provisioner lock), §12 is
authoritative and the older row is marked superseded rather than rewritten.

---

## 0A. Findings disposition (revision 3: F2-01 … F2-06)

"Corrected by author" means the coding agent made the change and tested it offline. It is
**not** independent review. Nothing was executed against any database; no account, grant, Docker
resource or lock was changed. Every test count was observed in this session. "Mutations" means
that the guard was weakened, the suite was confirmed to fail, and the file was restored and
checked byte-identical with `cmp`.

| Finding ID | Correction | Test evidence | Remaining risk | Independent-review status | Owner authorization required |
|---|---|---|---|---|---|
| **F2-01** Batch A execution-path target restriction | **[APPLIED] `e308617`, `f450012`.** Both active guards pin 3316 to the exact target: launcher block `test-security-audit.sh:168-183` and helper `SecurityAuditQa::assertInstanceTarget()` (`security-audit-console.php:174-191`, called unconditionally at `:118`). On 3316 they accept only `test_uim_qa3316_audit`, `uim_qa3316_audit`, `CURRENT_USER()` `uim_qa3316_audit@%`, the pinned container, server UUID, version and digest image, and the two 3316 browser names. On any other port they refuse every `test_uim_qa3316_*` schema and `uim_qa3316_*` account. Other ports keep their rules. The port allowlist (`:113`) **still refuses 3316**; the A-2 patch is unapplied and now also covers the new test | `security-audit-3316-target.test.mjs` 8/8: reset/browser schemas, 9 unexpected disposable names, 5 wrong accounts, 5 wrong `CURRENT_USER()` values, wrong container/UUID/version/image, inconsistent browser names, 10 missing fields, 3316 names on all 6 other ports, non-canonical port spellings, key shape, a profile cross-check, and an in-memory simulation of A-2. 7 mutations detected. Existing contracts: 99/99, 7/7, 5/5, 3/3, 4/4. A-2 trial in a throwaway worktree: 8/8 and 7/7; the source contract is 97/99 there both with and without the patch, because the worktree's vendor symlink is refused | The pins are literals in three places (launcher, helper, profile), kept equal by a test. If Q-1 picks a pinned host, all three change together | NOT REVIEWED | A-2 (port patch), after review |
| **F2-02** Batch D persistent recovery state | **[APPLIED] `c2a83ec`, `7cc1dd5`.** `scripts/qa/qa3316-batch-d-state.php` (`Qa3316BatchDState`). A hash-chained JSON ledger in a private `0700` directory outside the checkout, with `0600` single-link files. Writes are atomic: `O_EXCL` temp file, `fsync`, `rename`, directory `fsync`. An exclusive non-blocking lock is held for the object's lifetime. Every load verifies the digest and canonical bytes and must match the owner-recorded head (`ledger_id:generation:digest`). Initialization needs an empty directory and an approval id, and is never implicit. Entries are never removed, so a used schema is never reselected. An interrupted write needs the owner to approve the exact SHA-256 of the leftover file, which is kept as `interrupted-<gen>-<sha>.json`. An interrupted case needs a single-use recovery approval and can only end `failed-revoked`. Terminal states need USAGE-only grants. `assertDurableLocation()` refuses `/tmp`, `/var/tmp`, `/dev/shm`, `/run`, `/proc` and `/sys` | `Qa3316BatchDStateTest` 13/13 (107 assertions): missing, unsafe storage, durable policy, 8 corruptions, 11 forged self-consistent documents, stale rollback and stale head, silent re-initialization, lock contention, out-of-band change, release with the lock file kept, interrupted write, interrupted case. 12 mutations detected | A same-uid process can rewrite the ledger with a valid self-digest. Only the owner-recorded head detects that, so the head must be kept outside the operator account's reach (Q-10). Not wired to any runner | NOT REVIEWED | D-1 (with the runner); the owner records the head after every write |
| **F2-03** Instance-wide coordination | **[APPLIED, inert] `8b31567`:** `scripts/qa/qa-instance-lock.py`. `acquire shared\|exclusive PORT -- CMD` takes a non-blocking flock on `sha256("mysql\n127.0.0.1\nPORT\n@instance").lock` in the existing namespace and execs the command holding it. `verify` confirms that the inherited descriptor is this lock (same device and inode), in the stated mode, and never downgrades a window or upgrades a shared run. Contention refuses; the lock is never removed. **[PREPARED-UNAPPLIED]** `docs/patches/phase8-10-instance-lock-runners.patch` (adds lines only): `test-phpunit.sh`, `test-browser.sh`, `prepare-browser-write.sh` and `prepare-browser-persistent.sh` take the lock shared after their existing guards and before preflight; the Batch A launcher verifies an inherited exclusive window before its schema lock. `prepare-browser-persistent.sh` was missing from revision 2's list of three | `qa-instance-lock.test.mjs` 11/11 on fictitious ports 65530-65534: shared coexistence, exclusive refusal both ways, other ports unaffected, normal release, SIGKILL release with the inode unchanged, verify, no downgrade or upgrade, nested and forged descriptors, 15 malformed invocations, symlink refusal. On a patched scratch copy: only additions, all original lines kept in order, `bash -n`, contention refusal before preflight, existing guards still refusing first, uncontended run reaches the unchanged preflight. Mutations detected after removing two redundant checks | Covers cooperating processes of the same uid only (manual clients are not covered). `provision.sh` (bootstrap admin) is not patched (Q-9). An empty lock file for fictitious port `0` was left by a mutation run; per the never-remove rule it was not deleted, and it clears at reboot | NOT REVIEWED | **Q-8**: apply the runner patch (changes everyday QA) |
| **F2-04** Batch A witness evidence | **[APPLIED, disabled] `d8ccf42`:** `scripts/qa/qa3316-audit-witness.php`. `collect()` runs as the separate witness: exact identity `uim_qa3316_audit_ro@%`, role NONE, UUID, version, UTC, `partial_revokes` 0, one visible schema, exactly `SELECT, SHOW VIEW`. It gathers only the runner's snapshot inputs plus post-run per-row ledger SHA-256 digests; no row values, credentials or personal data. Every statement passes a read-only allowlist. Evidence is labelled `pre-run` (for `apply-and-test`, A-5) or `post-run` (for `verify-existing`, A-7) and always `NOT APPROVED`. It refuses inside an approval-bearing runner context. `connect()` refuses unconditionally. `scripts/qa/qa3316-witness-recompute.py` (`python3 -I`, files only) is a second, byte-compatible encoder: it recomputes the fingerprint and ledger digest, verifies canonical bytes, and with `--previous` proves earlier ledger rows unchanged. It approves nothing | `Qa3316AuditWitnessTest` 8/8 (116 assertions): runner-format snapshot and equality with `baselineFingerprint()`, PHP/Python parity on non-ASCII and escaped DDL, distinct pre- and post-run fingerprints, the prefix proof, refusal of 3 earlier-row changes, 9 tamper forms, phase rules, 15 identity and grant refusals, 23 refused statements, disabled collection, and the runner never loading the witness. 16 mutations detected | Live typing (whether PDO returns ints for `migrations.id` and `batch` under the runner's options) is not observed; a mismatch would fail closed at A-5 (V-8). The owner must recompute independently, not trust the collector's own field | NOT REVIEWED | A-5 and A-7 collection windows, after review |
| **F2-05** Batch D arming patch | **[APPLIED, unarmed] `7cc1dd5`:** `scripts/qa/qa3316-batch-d-arming.php` (`Qa3316BatchDArming`, `ARMED = false`; `application()` refuses before reading anything). `authorize()` requires: the exact launch shape; a bounded case index and its exact schema, with a retry only under its approved schema; an approval window of at most 1 h; the exact source digest; one PHPUnit selection; a private runtime; and a durable, verified, **held** ledger whose active `running` case is this run. `application()` then requires the inherited exclusive instance lock and case schema lock, refuses reset traits, builds the 3316 configuration, checks the runner session (identity, one visible schema, exactly the case grant) and installs a statement boundary. **[PREPARED-UNAPPLIED]** `docs/patches/phase8-10-batch-d-arming.patch`: sets `ARMED` and delegates `createApplication()`. The three existing refusals are unchanged | `Qa3316BatchDArmingTest` 13/13 (147 assertions), including the positive path and every refusal through `authorize()`, the lock-order source check, held-lock semantics against another process, 13 session refusals, 6 allowed and 28 refused statements, reset traits. 21 mutations detected after removing one unreachable check. Patch trial in a throwaway worktree: 5/5 and 13/13, then the worktree was removed; the main checkout stayed `ARMED = false` | No runner (`test-batch-d.sh`), baseline step or launch writer exists. The statement boundary is untested against real Feature-test SQL. The runner's environment must also satisfy `Tests\TestCase` | NOT REVIEWED | D-1 (patch plus runner, source digest), D-3 per case |
| **F2-06** Account host and privilege verification | **[APPLIED, review text and pure checks] `693aff1`:** `scripts/qa/qa3316-account-check.php`, plus the procedure in `docs/phase8-10-account-host-verification.md`. 14 read-only statements cover the connection source, accounts, effective grants, settings, sessions, schemas and post-revoke state. Evaluators: `connectionSource()` (gateway only; a pinned host needs `skip_name_resolve` ON); `wildcardExposure()` / `assertNoExistingExposure()` (MySQL pattern semantics); `assertRevokeEffective()` (no open runner session, plus USAGE on a new connection). Decision record for `%` versus a pinned host | `Qa3316AccountCheckTest` 6/6 (50 assertions). **Offline result:** the existing unescaped grants, as `provision.sh` writes them, reach none of the 511 planned schemas. The MySQL 8.0 manual confirms that a schema-level REVOKE reaches an open session only at its next `USE`. 8 mutations detected | Every measurement is still live and unperformed: V-1 … V-7. R-7 now requires a session check before a revoke counts | NOT REVIEWED | A-1 (admin read-only plus the source measurement); Q-1 decision |

---

## 0. Findings disposition (revision 2)

"Corrected by author" means the coding agent made a change and tested it offline. It does
**not** mean reviewed or approved.

| Finding | Correction | Evidence | Remaining risk | Status |
|---|---|---|---|---|
| **F-01** Ledger immutability (HIGH) | No source change, by design. The capability boundary is documented in §3.6. `'deployment_append_only' => 'NOT VERIFIED'` stays hard-coded in the runner. The proposed extra evidence is a stage-2 DDL revoke plus independent witness digests. Database-enforced immutability is described as separate future work (§3.6), not part of Batch A | E-29 (`security-audit-console.php:629`); E-24 query boundary | The runner account keeps schema-wide UPDATE/DELETE, so the ledger is protected only by the application-connection query boundary. No database-level proof | **OPEN: documented, not resolved.** Pending independent review |
| **F-02** Reset-schema exclusion (HIGH) | **[APPLIED] `c8d9dc9`.** Both Batch A guards refuse `test_uim_qa3316_phpunit`, `test_uim_qa3316_browser` and `test_uim_qa3316_browser_write` by exact name. **[APPLIED] `7f7f412`:** `Qa3316AuditProfile::assertTarget()` accepts only `test_uim_qa3316_audit` on 3316 | E-9, E-17, E-44; `security-audit-3316-guards.test.mjs` (7/7, mutation-checked); `Qa3316AuditProfileTest` (10/10) | A name-based deny list must be kept current if new schemas appear on 3316 | Corrected by author. **Pending independent review** |
| **F-03** Batch D grant lifecycle and crash recovery (HIGH) | **[APPLIED] `162e360`.** The `Qa3316BatchD` checks: exactly one escaped grant on the current case schema; USAGE only after revocation; one visible schema; a per-case ledger that refuses progression while any case is unrevoked or interrupted, refuses schema reuse, and allows recovery only through a new, separately approved `cNNrK` schema. Review-only SQL generators | E-45 … E-48; `Qa3316BatchDTest` (14/14, mutation-checked) | Not wired into any runner. Ledger persistence and tamper resistance are design only. Revoke timing against open sessions is not verified live | **Partially addressed** (checks only). Pending independent review |
| **F-04** Batch D arming and isolation (HIGH) | **[APPLIED] `162e360`:** an additive, unarmed `Qa3316BatchD` profile. It has an anchored single-case selector, exact argument-list check, approval window, source-digest check, refusal of reset, browser, browser-write, audit and Option B schemas, and a 3316-only configuration. **[PREPARED-UNAPPLIED]:** the arming patch (§6.6), because arming would remove an unconditional refusal | E-41, E-42, E-49; `Qa3316BatchDTest` | The arming patch is not compiled or tested; the runner is not written | **Partially addressed.** Integration deliberately disabled. Pending independent review |
| **F-05** Fingerprint approvals (MEDIUM) | Documented two **separate** owner approvals: the pre-run baseline digest (A-5) and the post-run digest for `verify-existing` (A-7). Both are recomputed from witness evidence; the runner never approves its own fingerprint (§3.7). The source, migration, handoff and baseline digest checks are unchanged | E-5, E-20, E-27 | The read-only witness evidence tool is not written | Documented. Pending independent review |
| **F-06** Container-image identity (MEDIUM) | **[APPLIED] `c8d9dc9`.** The launcher accepts `mysql:<version>`, or that exact tag plus `@sha256:<64 lowercase hex>`. `validateContainer()` still requires `Config.Image` to equal the whole owner-approved reference | E-10, E-23; 2 acceptances and 19 refusals tested; mutation-checked | The owner must verify the digest against the registry independently | Corrected by author. Pending independent review |
| **F-07** Account host and network isolation (MEDIUM) | Analysis only (§3.1). The narrower candidate is the bridge gateway `172.19.0.1` [OBSERVED]. No account or network change | §2.1 observations | `'%'` is broader than necessary. A pinned gateway is unmeasured live (`USER()` not observed) | **OPEN: owner/reviewer decision Q-1** |
| **F-08** Cross-schema concurrency (MEDIUM) | Analysis plus a design (§3.9) for an instance-wide lock: exclusive for Batch A/D and bootstrap SQL, shared for ordinary runners, refusal on contention, never removed. **[PREPARED-UNAPPLIED]**, because it changes three ordinary runners | E-12; source inspection: only `test-phpunit.sh` takes any lock | Until applied, `UIM_QA_NO_COMPETING_WRITERS=1` remains an operator attestation | **OPEN: design.** Pending independent review |

---

## 1. Executive summary

**Status.** Phase 8.10 is PENDING; Phase 8.9 is COMPLETE. Batch A and Batch D remain
**blocked** and **disabled**.

**Batch A** proves the audit ledger under the non-reset procedure: apply only
`2026_11_05_230000_create_security_audit_events_table` to an approved baseline, then run
exactly `SecurityAuditTest` and `SecurityAuditPolicyTest` (22 cases). It does **not** prove
deployment-grade append-only enforcement, and the runner says so itself (F-01).

**Batch D** produces protected-action HTTP evidence: `BatchDProtectedActionsTest`, 27 methods /
51 cases, one fresh physical schema per case, with real commits.

**What changed in this round** (offline only; local commits `c8d9dc9`, `7f7f412`, `162e360`
and the documentation commit):
- the Batch A guards deny the 3316 reset and browser schemas by name (F-02);
- digest-pinned image support, narrowly scoped (F-06);
- an unarmed Batch A 3316 profile with the reviewed baseline loader (F-02, A-5);
- an unarmed additive Batch D 3316 profile with fail-closed lifecycle checks (F-03, F-04);
- an unapplied port-allowlist patch, verified by a trial apply and reversal;
- design patches for Batch D arming and instance-wide locking.

**What still blocks execution:**
1. Batch A is blocked by:
   - the helper port allowlist, which **still refuses 3316**;
   - no Batch A schema or accounts exist;
   - no witness evidence tool;
   - no approvals.
2. Batch D is blocked by:
   - both pre-boot refusals still in place, plus the new profile's own refusal;
   - no runner, arming integration or accounts;
   - no approvals.
3. Independent review of revision 2 has not started.

---

## 2. Verified environment

### 2.1 The isolated MySQL instance on 3316 [OBSERVED / EXISTING]

| Item | Value | Source |
|---|---|---|
| Container | `uim-mysql-qa-3316-20261111`, running | `docker inspect` (selected fields, no environment) |
| `Config.Image` | `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff` | `docker inspect` |
| Limits | Memory 805306368, NanoCpus 1000000000, PidsLimit 256 | `docker inspect` |
| Publication | `3306/tcp → 127.0.0.1:3316` only; `33060/tcp` unbound; a docker-proxy process serves 3316 | `docker inspect`; process list |
| Network | `uim-mysql-qa-3316-20261111-net`: bridge, not internal, subnet `172.19.0.0/16`, gateway `172.19.0.1`, one member; container IP `172.19.0.2` | `docker network inspect` |
| Server UUID (provisioning record) | `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` | `docs/QA_UNIFIED_ENVIRONMENT.md` |
| Existing schemas | `test_uim_qa3316_phpunit` (reset PHPUnit), `test_uim_qa3316_browser` (persistent), `test_uim_qa3316_browser_write` | `docs/QA_UNIFIED_ENVIRONMENT.md` |
| Existing accounts | `uim_qa_phpunit@%`, `uim_qa_browser@%`, `uim_qa_browser_write@%`, each with `ALL PRIVILEGES` on its own schema, with **unescaped** names | `scripts/qa/provision.sh:165-170` (E-30) |

Other host ports [OBSERVED]:

| Port | Container |
|---|---|
| 3310 | `uim-mysql-verification` |
| 3311 | `uim-mysql-personal-folder-fresh` |
| 3312 | `uim-mysql-phase2-qa` and `uim-mariadb-release-safety` |
| 3313 | `uim-mysql-unified-qa` |
| 3314 | `uim-mysql-qa-nov2026-v2` |
| 3315 | `uim-mysql-local-b4d-20261106` (Option B) |

All of these are stopped. A host MySQL listens on `0.0.0.0:3306` / `[::]:3306`. **Every
port on the Batch A allowlist is therefore occupied** (C-2).

### 2.2 Proposed schemas and accounts [PREPARED-UNAPPLIED; pinned in the new profiles]

| Batch | Schema(s) | Runner | Witness |
|---|---|---|---|
| A | `test_uim_qa3316_audit` | `uim_qa3316_audit@%` | `uim_qa3316_audit_ro@%` (SELECT, SHOW VIEW) |
| D | `test_uim_qa3316_batchd_c01` … `_c51`, retries `cNNr1` … `r9` | `uim_qa3316_batchd@%`, one case schema at a time | `uim_qa3316_batchd_ro@%` |

### 2.3 Isolation requirements [EXISTING]

- **One visible non-system schema per account:**
  - `scripts/qa/preflight.sh:62-64`;
  - `security-audit-console.php:462-463`;
  - [APPLIED] `Qa3316AuditProfile::assertVisibleSchemas()` and
    `Qa3316BatchD::assertVisibleSchemas()`.
- **Disposable name pattern** `test_uim_[a-z0-9_]{1,48}`:
  - `tests/TestCase.php:41`;
  - `preflight.sh:13`;
  - `test-security-audit.sh:152-153`;
  - `security-audit-console.php:105`.
- **Grants only on the disposable schema or USAGE:** `tests/TestCase.php:105-123`. Batch A
  additionally needs literal, escaped, schema-level grants (`security-audit-console.php:205-238`).
- **Lock** on (`mysql`, `127.0.0.1`, port, schema): `test-security-audit.sh:201-202`;
  `security-audit-console.php:138`. It is per schema only (F-08).

### 2.4 Owner mandates (unchanged)

- No protected or non-disposable database mutation, unguarded reset or seed, or real-user data.
- No weakening of QA isolation, authorization or audit safeguards.
- No Docker, account or grant change without approval.
- No Batch A / Batch D gate bypass; Option B is not resumed.
- No secrets in logs or commits; no pushing; no inferred acceptance.

---

## 3. Batch A security review

### 3.1 Schema, accounts and host (F-07)

- **Schema** `test_uim_qa3316_audit`, never the reset schema. `test-phpunit.sh` runs
  `migrate:fresh` on its own schema each time.
- **[APPLIED]** `Qa3316AuditProfile::assertTarget()` (`scripts/qa/qa3316-audit-profile.php:66-72`):
  - requires `127.0.0.1:3316`, schema `test_uim_qa3316_audit` and username `uim_qa3316_audit`;
  - refuses the 11 named schemas in `REFUSED_SCHEMAS` (`:57-63`) and any
    `test_uim_qa3316_batchd*` name.
- **F-07, host analysis [UNRESOLVED, Q-1]:**
  - `'%'` matches the existing 3316 accounts. Exposure is already limited by:
    - publication on `127.0.0.1:3316` only;
    - the container being the sole member of its bridge;
    - Docker's default isolation between bridges.

    The identity checks additionally pin `CURRENT_USER()` to the exact account string
    (`console:458-459`; profile `assertServer()`).
  - Clients on the host reach MySQL through the docker-proxy, so MySQL should see them as
    coming from the gateway **`172.19.0.1`**. That is inferred from the topology and **not
    measured**: `USER()` was not observed.
  - **Narrower option:** create the accounts as `'…'@'172.19.0.1'`.
    - Benefit: it excludes connections from inside the container's own network namespace, such
      as a client run through `docker exec`.
    - Cost: it fails closed if Docker recreates the network with another subnet.
    - Requirements: the bootstrap admin first measures `SELECT USER()` over the published port
      (read-only, with a temporary measurement approval). Then change `ACCOUNT_HOST` in both
      profiles, and the expected `CURRENT_USER()` values, together with their tests.
  - Neither option protects against a malicious process running as the operator's user on the
    host; that process could also read the private handoff.
  - **Author's recommendation:** pin the measured gateway, if the owner accepts the extra
    measurement step.

### 3.2 Grants [PREPARED-UNAPPLIED SQL; APPLIED checks]

- **Stage 1** (baseline plus `apply-and-test`): `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER,
  DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES` on `` `test\_uim\_qa3316\_audit`.* ``.
- **Stage 2** (before `verify-existing`): REVOKE the six DDL privileges, leaving
  SELECT, INSERT, UPDATE, DELETE.
- **Witness:** SELECT, SHOW VIEW.
- **[EXISTING]** The runner needs SELECT/INSERT/UPDATE/DELETE always (`console:468`) and CREATE
  for apply (`console:579`). The parser's privilege allowlist is at `console:229`.
- **[APPLIED]** `Qa3316AuditProfile::assertGrants()` (`:87-102`) requires exactly
  `USAGE` plus one escaped grant with exactly the expected set, in any order.
  - It refuses: unescaped or pattern scopes, other or cumulative schemas, global privileges,
    `ALL PRIVILEGES`, GRANT OPTION, roles, the wrong host, and missing, extra or duplicate
    privileges. There are 17 refusal cases in `Qa3316AuditProfileTest`.
- **[EXISTING]** With `partial_revokes` OFF, unescaped `_` is a wildcard. The parser requires
  `` `test\_uim\_…` `` in that mode (`console:219-224`). The profile's `assertServer()`
  (`:111-123`) refuses `partial_revokes` ≠ 0.

### 3.3 Port and image identity (F-06)

- **[EXISTING, unchanged]** Port: `console:113` accepts only `3306|3311|3312|3313|3314|3315`,
  **so 3316 is refused**. `console:114` requires port = expected = `UIM_QA_PORT`.
- **[PREPARED-UNAPPLIED]** `docs/patches/phase8-10-batch-a-3316-port-allowlist.patch`:
  - adds `3316` to `console:113`;
  - updates `security-audit-qa-source.test.mjs` to admit 3316 while still refusing `03316`,
    `33160`, `3316\n`, `' 3316'` and `'3316 '`;
  - flips the guard test "Batch A stays disabled for 3316".

  Trial-applied on 12 November: 99/99 and 7/7 tests passed; after reversal the files were
  byte-identical. **Applying it is owner step A-2.**
- **[APPLIED] `c8d9dc9`:** image predicate at `test-security-audit.sh:163-167`. It accepts
  `mysql:<version>`, or that exact tag followed by `@sha256:` and exactly 64 lowercase hex
  characters. It refuses 19 tested variants: other versions, short, long or uppercase digests,
  other algorithms, a missing tag, a registry prefix, whitespace or newlines, another image
  name, and empty.
- **[EXISTING, unchanged]** `validateContainer()` (`console:241-252`) still requires
  `Config.Image` to equal the whole expected value. The owner-approved value is
  `UIM_QA_EXPECTED_IMAGE`, the complete digest reference.

### 3.4 UTC and runtime directory [EXISTING; APPLIED profile checks]

- **UTC:** `identity()` requires `TIMEDIFF(NOW(), UTC_TIMESTAMP())` = `00:00:00`
  (`console:458-459`). The profile's `assertServer()` checks the same.
  `FreshQaBaseline::assertSession()` requires a `+00:00` session time zone. The server value is
  **not yet measured**; this is a read-only pre-check.
- **Runtime:**
  - `/tmp/opencode` must be owned by the operator and not group- or world-writable
    (`test-security-audit.sh:218-221`); [OBSERVED] `drwxr-xr-x joed`.
  - A `0700` `mkdtemp` runtime is created under it (`:222`).
  - No `.env` is allowed in it (`console:134`).
  - Cache paths are pinned under it (`console:125-133`).

### 3.5 Baseline loader (owner step A-5) [APPLIED, unarmed]

- **[EXISTING]** Frozen manifest: `scripts/qa/fresh-qa-baseline-manifest.json`, 52 entries,
  digest `2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4`
  (`fresh-qa-baseline.php:31, 39-66, 200-219`). [OBSERVED] It was recomputed read-only on
  12 November: sorted, digest equal, no content or inventory drift.
- **[APPLIED] `7f7f412`:** `Qa3316AuditProfile::baseline()` (`:149-174`), in order:
  1. checks the connection schema;
  2. checks `FreshQaBaseline::assertSession()`, then `assertServer()` (identity, UTC,
     `partial_revokes`, one visible schema, the exact stage-1 grants);
  3. checks the schema is empty;
  4. creates the migrations repository;
  5. applies **exactly** the 52 frozen paths inside `IsolatedQaContactProvider::scope()`;
  6. checks `users` = 0, `site_contents` = 0, the four synthetic council contacts, four
     folders, and **no ledger table**.

  `sources()` (`:134-141`) also re-checks the ledger file digest `bb7c4216…68c2e`.
- **Not reused:** `FreshQaBaseline::initialize()`, `assertWiring()` and `assertEmptySchema()`,
  because they are hard-bound to the older 3315 target `test_uim_b4a_fresh_20261105`
  (`fresh-qa-baseline.php:99-158`).
- **Unarmed:** the file has no entry point (`:209-212` exits 2 when run directly) and is not
  wired to any launcher. Calling `baseline()` needs a separately reviewed launcher holding the
  lock (Q-5). It never approves its own fingerprint.

### 3.6 What Batch A can and cannot establish (F-01)

**[EXISTING] Enforced by the runner:**
- **Query boundary** on the test connection (`console:255-288`, installed at `:290-298`).
  It allows only:
  - SELECT, SHOW and EXPLAIN;
  - INSERT into `users` or `security_audit_events`, where fixture users need
    `audit-<run>-…@example.invalid`;
  - UPDATE/DELETE of registered fixture `users` rows by id.

  Everything else is refused, including any UPDATE, DELETE or DDL on the ledger.
- **Ledger shape** (`console:517-552`): 24 columns, 9 indexes, 15 enforced CHECK constraints,
  no foreign keys.
- **Removal refused:** `down()` throws (migration `:96-99`).
- **Post-test invariants** (`console:614-620`): the schema and migration rows are unchanged;
  only `users` and ledger counts may change; the ledger count may not decrease.
- **Result:** exactly 22 tests, 0 failures, errors or skips (`console:630-631`). The result
  records `'deployment_append_only' => 'NOT VERIFIED'` (`console:629`).

**Not established:**
- Database-enforced immutability: the runner account holds schema-wide UPDATE/DELETE.
- Protection against a process using the runner credential outside the query boundary.
- Deployment grant posture.

`deployment_append_only` must stay `NOT VERIFIED` for any Batch A result.

**Proposed additional evidence (does not change that label):**
- the stage-2 DDL revoke;
- independent witness aggregate digests showing that rows with `id <= max_before` are
  unchanged and the count only grew.

**Future work, not part of Batch A and not proposed for any current window.** Genuine
database-level evidence would need a separate, reviewed probe:
- an account with **table-level** grants (`INSERT, SELECT ON security_audit_events`, nothing
  else on that table);
- an attempted UPDATE and DELETE, each expected to fail with MySQL error 1142;
- run against a disposable copy.

This needs:
- a grant-parser change, because `grantCapabilities()` accepts only `ON <schema>.*`
  (`console:219`);
- its own approval.

Triggers are not an option: `snapshot()` refuses them (`console:487`).

### 3.7 Procedure, evidence and fingerprint approvals (F-05) [PREPARED-UNAPPLIED]

1. **Read-only pre-checks:**
   - container id, digest, volume, limits and sole loopback binding;
   - `/tmp/opencode` mode;
   - as root, read-only: `@@server_uuid`, `VERSION()`, `@@GLOBAL.partial_revokes` (must be 0),
     `@@GLOBAL.event_scheduler`, `@@GLOBAL.local_infile`, `@@GLOBAL.time_zone`,
     `@@default_storage_engine`, `TIMEDIFF(NOW(), UTC_TIMESTAMP())` (must be `00:00:00`);
   - no audit schema or accounts exist;
   - no other QA runner (§3.9);
   - clean `git status` for the source-manifest paths.
2. **A-2:** apply the reviewed port patch, re-run the offline tests, and measure
   `UIM_QA_APPROVED_SOURCE_SHA256` (the console's `sourceFingerprint()`). The owner approves the
   value.
3. **A-3:** stage-1 SQL (§6.1). Record the exact `SHOW GRANTS` for both accounts.
4. **A-4:** a new private handoff (`0700` directory, `0600` `credentials.env`) with the 14
   allowed fields (`test-security-audit.sh:130-138`). Record only its SHA-256. The witness
   credential goes in a separate private directory.
5. **A-5, pre-run fingerprint:**
   - The reviewed launcher calls `Qa3316AuditProfile::baseline()`.
   - The witness (SELECT only) collects the snapshot inputs: `SHOW CREATE TABLE` without
     `AUTO_INCREMENT`, row counts, and the `migrations` rows.
   - A reviewer recomputes the fingerprint with the `baselineFingerprint()` algorithm
     (`console:497-500`). The owner approves it as `UIM_QA_APPROVED_BASELINE_SHA256` for
     `apply-and-test`.
   - **Neither the loader nor the runner approves its own value.**
6. **A-6:** in one `bash --noprofile --norc` subshell with no `DB_*` or URL variables, export:
   - the 15 expected values (`test-security-audit.sh:77-84`), including
     `UIM_QA_EXPECTED_IMAGE` (the full digest reference) and
     `UIM_QA_APPROVED_MIGRATION_SHA256` = `bb7c4216…68c2e` (`console:156`);
   - `UIM_QA_APPROVAL_ID` (`[A-Za-z0-9_-]{8,80}`) and `UIM_QA_APPROVAL_EXPIRES_AT`
     (≤ now + 3600 s; `console:118-121`);
   - `UIM_QA_BASELINE_SYNTHETIC_ONLY=1`, `UIM_QA_NO_COMPETING_WRITERS=1`,
     `UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1`, `UIM_QA_ALLOW_TESTS=1` and
     `UIM_QA_ALLOW_MIGRATIONS=1`.

   Then run once: `/bin/bash -p scripts/qa/test-security-audit.sh apply-and-test`.
7. **Witness evidence:**
   - `SHOW GRANTS`;
   - the inventory and `SHOW CREATE TABLE security_audit_events`;
   - CHECK metadata;
   - ledger count, min/max id and an aggregate digest.

   No row dumps.
8. **A-7, post-run fingerprint:**
   - Stage-2 REVOKE.
   - The witness collects the **post-run** snapshot inputs. It now includes the ledger table and
     its row count, and the changed `users` count. A reviewer recomputes the fingerprint and the
     owner approves it **separately** as `UIM_QA_APPROVED_BASELINE_SHA256` for `verify-existing`.
     `baseline()` fingerprints the whole snapshot and requires the ledger present in this mode
     (`console:503-515`), so the A-5 value cannot be reused (C-1).
   - Run `verify-existing` once with `UIM_QA_ALLOW_MIGRATIONS=0`.
   - The witness re-checks the earlier-row digest.

**Runner evidence [EXISTING]:** `launch.json`, `baseline.json`, `testing.json`, `result.json`
and `junit.xml` in the private runtime (`console:563`, `:576`, `:610`, `:641`). The runtime is
never removed by the runner.

**Not yet built:** the read-only witness evidence tool and the fingerprint recomputation
procedure (Q-7).

### 3.8 Cleanup and failure recovery

- **[EXISTING]**
  - Fail closed with details withheld (`test-security-audit.sh:242-244`).
  - The lock is released at process exit and never deleted (`:190`).
  - A runtime cannot be reused (`console:563`).
  - Once the ledger exists, `apply-and-test` is refused (`console:512-513`). Recovery is review,
    then the separately approved A-7 path.
- **[PREPARED-UNAPPLIED]** Disposal only under A-8: `DROP USER` for both accounts,
  `DROP DATABASE test_uim_qa3316_audit`, then remove the private directories. There is no
  in-place ledger rollback.
- **Source rollback:** a normal reviewed revert, then re-measurement of the source digest.

### 3.9 Cross-schema concurrency (F-08) [PREPARED-UNAPPLIED design]

**[EXISTING] Findings:**
- The Batch A lock (`test-security-audit.sh:201-209`) and `test-phpunit.sh` (`:28-32`,
  `:92-100`) share a per-uid namespace, but key it on the schema.
- `test-browser.sh` and `prepare-browser-write.sh` take **no lock**.

So nothing excludes an ordinary 3316 run during a security window, except the
`UIM_QA_NO_COMPETING_WRITERS=1` attestation. Schema-scoped grants prevent cross-schema
*writes*, but not load or timing interference, or a bootstrap-admin statement racing a run.

**Operations that need instance-wide exclusivity:**
- the Batch A/D bootstrap SQL (A-3, A-7 revoke, D-2, every D-3 grant and revoke);
- the A-5 baseline;
- the A-6 and A-7 runs;
- each Batch D case;
- the witness evidence collection between them;
- disposal (A-8, D-4).

**Proposed coordination:**
1. **Instance lock file** in the existing namespace, keyed on
   `/tmp/uim-qa-phpunit-locks-<uid>/<sha256("mysql\n127.0.0.1\n3316\n@instance")>.lock`.
   `@` cannot appear in a schema name, so it never collides with a schema lock. It uses the
   same `O_NOFOLLOW`, `0600` and single-link checks as the existing lock.
2. **Security batches, bootstrap SQL and witness steps:** `flock` exclusive and non-blocking,
   held by an inherited descriptor for the whole window (A-3 … A-7, or a whole D-3 case
   window). **Contention means refusal.**
3. **Ordinary runners** (`test-phpunit.sh`, `test-browser.sh`, `prepare-browser-write.sh`):
   `flock` **shared** and non-blocking on the same file for their whole duration, refusing if
   a security batch holds it. They still take their per-schema lock as today.
4. **Never** remove or truncate a lock file to resolve contention. The operator waits or stops
   the other run.
5. **Residual:** the lock covers only cooperating processes of the same uid. Manual `mysql`
   clients, other users and other tools are not covered. Keep the operator process check and
   the attestation.

This changes three ordinary runners, so it is left unapplied for review (§6.7).

---

## 4. Batch D security review

### 4.1 Cases and naming [EXISTING inventory; APPLIED mapping]

- **[EXISTING]** `LocalQaBatchD::cases()` (`scripts/qa/local-qa-batch-d.php:30-56`):
  - exactly 27 methods (`:33`), with only three providers allowed (`:40`);
  - exactly 51 cases (`:51-52`): 24 single methods + 3 `rejectedProofs` + 22
    `protectedRoutes` + 2 `archiveFamilies`.
- **[APPLIED]** `Qa3316BatchD::cases()` (`scripts/qa/qa3316-batch-d.php:69-83`):
  - reuses only that inventory;
  - checks each Option B name before replacing it;
  - yields `test_uim_qa3316_batchd_c01` … `_c51` in the same order.

  `schemaFor()` (`:92-100`) bounds the case to 1–51 and the retry to 0–9.
- [OBSERVED] `phpunit --list-tests` (which enumerates names only and runs no test) lists 51
  cases.

| Cases | Method (source order) | Dataset |
|---|---|---|
| c01–c03 | `test_assignment_removal_rejects_invalid_actor_proof_without_mutation` | missing, wrong, target-not-actor |
| c04 | `test_remove_all_commits_a_single_attributed_membership_audit_and_repeat_reverifies` | — |
| c05 | `test_google_only_actor_can_save_name_only_but_cannot_change_sign_in_email` | — |
| c06 | `test_policy_denial_is_null_target_and_correct_password_cannot_override_it` | — |
| c07 | `test_missing_csrf_rejects_before_a_protected_account_mutation` | — |
| c08 | `test_required_audit_failure_rolls_back_member_and_preserves_both_prior_access_and_photo` | — |
| c09 | `test_successful_photo_replacement_commits_pointer_before_cleanup_and_records_causation` | — |
| c10 | `test_password_change_uses_current_actor_credential_and_never_flashes_it` | — |
| c11 | `test_old_photo_cleanup_failure_keeps_committed_replacement_and_records_failed_effect` | — |
| c12 | `test_account_deletion_retains_stable_attribution_without_live_user_foreign_key` | — |
| c13 | `test_existing_roster_deactivation_requires_proof_but_name_edit_does_not` | — |
| c14 | `test_revoked_session_does_not_resume_when_a_stale_cached_session_id_exists` | — |
| c15 | `test_personal_folder_deletion_is_policy_checked_password_checked_and_audited` | — |
| c16–c37 | `test_guest_submission_cannot_enter_any_protected_handler` | the 22 `protectedRoutes` entries |
| c38 | `test_council_shared_grant_create_modify_no_op_and_revoke_obey_persisted_deltas` | — |
| c39–c40 | `test_document_archive_retains_private_bytes_versions_and_history` | member archive, admin archive |
| c41 | `test_existing_document_share_expiry_and_revocation_require_proof_without_changing_binary` | — |
| c42 | `test_administrator_scope_enforces_last_adviser_and_position_uniqueness_before_proof` | — |
| c43 | `test_workflow_authority_eligibility_and_persisted_delta_require_fresh_proof` | — |
| c44 | `test_existing_direct_share_revocation_is_bound_to_the_document_and_requires_proof` | — |
| c45 | `test_request_grant_management_is_bound_to_its_request_and_requires_proof` | — |
| c46 | `test_request_grant_extend_refuses_missing_approved_binary_without_mutation` | — |
| c47 | `test_guest_delivery_grant_revocation_is_bound_to_its_request_and_requires_eligible_authority` | — |
| c48 | `test_cross_committee_member_cannot_observe_or_mutate_other_committee_resources` | — |
| c49 | `test_nested_owning_transaction_is_refused_before_any_scope_mutation` | — |
| c50 | `test_workflow_authority_change_rolls_back_when_the_audit_sink_is_unavailable` | — |
| c51 | `test_actor_failure_history_is_shared_across_protected_routes_and_survives_rollbacks` | — |

`Qa3316BatchDTest` confirms the method and dataset order equals the Option B inventory, and
that the first three datasets are `missing`, `wrong`, `target-not-actor`.

### 4.2 One-schema visibility [EXISTING + APPLIED]

The preflight (`preflight.sh:62-64`) and the Batch A identity check (`console:462-463`) refuse
multi-schema accounts. **[APPLIED]** `Qa3316BatchD::assertVisibleSchemas()` (`:152-155`)
requires exactly `[current case schema]`. Up-front 51-schema grants and pattern grants are
withdrawn.

### 4.3 Grant lifecycle and crash recovery (F-03) [APPLIED checks; PREPARED-UNAPPLIED runner]

Per case NN (attempt K):
1. **Pre-check:** `assertCanStart(ledger, NN, K, approvedRetry, SHOW GRANTS)` (`:180-209`)
   refuses unless all of these hold:
   - the runner holds **USAGE only** (`assertRevoked()`, `:146-149`);
   - every ledger entry is a profile case name, for this case or earlier, and in a terminal
     state (`revoked` or `failed-revoked`);
   - every earlier case has exactly one `revoked` attempt;
   - every earlier attempt of this case is `failed-revoked`;
   - this schema was never used;
   - a retry (K ≥ 1) is approved by its exact schema name.
2. **Admin:** `grantSql(NN, K)` (`:245-255`): create the case schema; grant the runner the
   ten privileges on it; grant the witness SELECT and SHOW VIEW.
3. **The runner checks** `assertRunnerGrants()` (`:129-144`; exactly one escaped grant on this
   schema) and `assertVisibleSchemas()`, then baselines, applies the ledger, and runs the
   single selected case.
4. **The witness** collects evidence.
5. **After the runner exits:** `revokeSql(NN, K)` (`:258-261`), then confirm `assertRevoked()`
   before the ledger records `revoked`.

The state machine is `TRANSITIONS` (`:57-66`), applied by `transition()` (`:212-233`):

`created → granted → running → ran → witnessed → revoked`; any non-terminal state →
`failed` → `failed-revoked`.

Terminal states are final.

**Recovery:**
- An interruption or crash leaves a non-terminal entry, or a live grant, and **everything
  stops**.
- The admin revokes after review and records `failed-revoked`.
- A re-run needs a separately approved new schema `cNNrK`. A used schema is never reused, and
  failed-case schemas are retained as evidence.

**Not built:** ledger persistence (proposed: a private `0600` JSON ledger in a `0700` directory
under `/tmp/opencode`, written atomically, plus a digest copy held by the operator), and the
runner itself.

### 4.4 Alternative: one account per case [UNRESOLVED, Q-6]

Accounts `uim_qa3316_bd_cNN`, each locked or dropped after its case. This is not implemented;
the profile would need a per-case account constant.

### 4.5 Expected database mutations [PREPARED-UNAPPLIED]

All of these happen only inside the current `cNN` / `cNNrK` schema:
- admin `CREATE DATABASE`;
- runner baseline and ledger DDL;
- case fixtures and the protected action;
- ledger inserts;
- rollbacks;
- file effects in the per-case runtime.

Never: `migrate:fresh`, `db:wipe`, reset traits, ledger TRUNCATE, or writes to the reset,
browser, browser-write or audit schemas.

### 4.6 Arming and isolation (F-04)

- **[EXISTING, unchanged]**
  - `BatchDProtectedActionsTest::createApplication()` throws before boot
    (`tests/Feature/BatchDProtectedActionsTest.php:53-56`).
  - `LocalQaBatchD::application()` throws (`local-qa-batch-d.php:102-104`).
- **[APPLIED]** `Qa3316BatchD`:
  - `application()` throws unconditionally (`:304-307`), and the file has no entry point
    (`:317-320`).
  - `selector()` (`:102-108`) is an anchored `\A…\z` regex for exactly one PHPUnit name.
    `--list-tests --filter` returns exactly one test for cases 1, 4, 33, 39 and 51.
  - `assertSelection()` (`:111-114`) requires the argument list to be exactly
    `[tests/Feature/BatchDProtectedActionsTest.php, --filter, <selector>]`. It refuses other
    files, directories, broad filters, extra filters, `--group`, `--repeat` and reordering.
  - `assertTarget()` (`:116-127`) requires `127.0.0.1:3316`, the runner account and the exact
    case or retry schema. It refuses the 11 named schemas and any `test_uim_local_b4d_*` name.
  - `assertApproval()` (`:158-164`) applies the same window rule as Batch A.
  - `assertSourceDigest()` (`:166-169`) requires 64 lowercase hex characters plus `hash_equals`.
  - `configurationForCase()` (`:269-302`) builds the 3316 connection itself:
    - a runtime under `/tmp/opencode/batch-d-qa-*`, outside the checkout;
    - a new 32-byte key;
    - file cache, array session and mail, sync queue, no services, private disks.

    It never derives from the Option B configuration (asserted by source check).
- **[PREPARED-UNAPPLIED]** The arming patch (§6.6), the runner `scripts/qa/test-batch-d.sh`,
  and the instance lock (§3.9).

### 4.7 Separation from Option B [EXISTING]

Option B stays **SUPERSEDED — NOT VERIFIED**:
- its constants are unchanged (`local-qa-database.php:21-27`), and still asserted by
  `tests/Unit/LocalQaDatabaseTest.php` (10/10);
- this round edited none of `local-qa-database.php`, `local-qa-batch-d.php`,
  `BatchDProtectedActionsTest.php` or `LocalQaDatabaseTest.php`.

---

## 5. Exact source evidence (commit `162e360`)

Excerpts are verbatim; long lines are shortened with `…`.

| ID | Path:lines | Excerpt | What it proves |
|---|---|---|---|
| E-1 | `scripts/qa/test-security-audit.sh:1-4` | `#!/bin/bash -p` … `[[ "$-" == *p* ]] \|\| { … exit 2; }` | Privileged-mode startup only |
| E-2 | `test-security-audit.sh:9-12` | `[[ $# == 1 && ( "$1" == apply-and-test \|\| "$1" == verify-existing ) ]]` | Exactly one of two modes |
| E-3 | `test-security-audit.sh:63-64` | `require(not any(k.startswith(('PHP', 'PYTHON', 'LD_', 'DYLD_')) or k in ('BASH_ENV', 'ENV', …` | Loader and interpreter injection refused |
| E-4 | `test-security-audit.sh:67-75` | `require(inherited.get('UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET') == '1')` … `require(not inherited.get(key))` | Explicit flags; URL, socket and fixture overrides refused |
| E-5 | `test-security-audit.sh:77-89` | `expected_keys = ( 'UIM_QA_EXPECTED_CONTAINER_ID', … 'UIM_QA_APPROVAL_EXPIRES_AT', )` … `NO_COMPETING_WRITERS') == '1'` | 15 expected values; attestations; 64-hex digests |
| E-6 | `test-security-audit.sh:93-98` | `subprocess.run(['/bin/bash', '-p', … 'integrity'], …` | Integrity gate before handoff access |
| E-7 | `test-security-audit.sh:44-57, 101-117` | `def private_directory(path):` … `is_relative_to(root)` … `== inherited['UIM_QA_APPROVED_HANDOFF_SHA256']` | Private, digest-bound handoff outside the checkout; partial handoff refused (`:103-108`) |
| E-8 | `test-security-audit.sh:130-140` | `allowed = ( 'APP_ENV', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', …)` | 14 allowed fields; testing, mysql and loopback |
| E-9 | `test-security-audit.sh:152-160` | `require(fields['UIM_QA_PHPUNIT_DB'] not in ( … 'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write'))` … `!= 'root'` | **[APPLIED F-02]** Named refusal of the 3316 reset and browser schemas, plus the existing checks |
| E-10 | `test-security-audit.sh:163-167` | `image_tag = 'mysql:' + fields['UIM_QA_MYSQL_VERSION']` `require(inherited['UIM_QA_EXPECTED_IMAGE'] == image_tag or re.fullmatch(re.escape(image_tag) + r'@sha256:[a-f0-9]{64}', …) is not None)` | **[APPLIED F-06]** Narrow digest support |
| E-11 | `test-security-audit.sh:186-188` | `if key in inherited and key not in expected_keys … : require(inherited[key] == value)` | Inherited environment cannot contradict derived values |
| E-12 | `test-security-audit.sh:201-209` | `identity = '\n'.join(('mysql', '127.0.0.1', env['DB_PORT'], env['DB_DATABASE']))` … `'lock contention probe unexpectedly succeeded'` | Per-(port, schema) exclusive lock (F-08) |
| E-13 | `test-security-audit.sh:218-222` | `runtime_parent = Path('/tmp/opencode')` … `not parent_info.st_mode & 0o022` … `mkdtemp(prefix='security-audit-qa-', …)` | Runtime parent rules |
| E-14 | `test-security-audit.sh:242-244` | `'Refusing audit QA: … (details withheld).'` | Fails closed |
| E-15 | `scripts/qa/security-audit-php.sh:4, 10-13, 17` | `'integrity'\|'helper apply-and-test'\|'helper verify-existing'\|'preflight'\|'tests') ;;` … `exec /usr/bin/php -n` | Fixed helper verbs; no ini file |
| E-16 | `security-audit-console.php:14-18` | `MIGRATION = '2026_11_05_230000_create_security_audit_events_table'`; `TEST_FILES = [… SecurityAuditTest.php, … SecurityAuditPolicyTest.php]` | Fixed scope |
| E-17 | `security-audit-console.php:105-114` | `// Named refusals: never the reset PHPUnit schema or the persistent browser schemas.` `! in_array($schema, [… 'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write'], true)` … `'/\A(?:3306\|3311\|3312\|3313\|3314\|3315)\z/D'` | **[APPLIED F-02]** Named refusal; **the port allowlist still excludes 3316** |
| E-18 | `security-audit-console.php:117-121` | `preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', self::env('UIM_QA_APPROVAL_ID'))` … `<= time() + 3600` | Approval window ≤ 1 h |
| E-19 | `security-audit-console.php:134-148` | `! file_exists(self::runtime().'/.env')` … `realpath('/proc/self/fd/'.$fd) === $lock` … `self::require(! $acquired);` | No `.env`; the inherited lock is held |
| E-20 | `security-audit-console.php:155-156` | `hash_equals(self::env('UIM_QA_APPROVED_SOURCE_SHA256'), self::sourceFingerprint())` / `…APPROVED_MIGRATION_SHA256…` | Source and migration digests bound |
| E-21 | `security-audit-console.php:160-165` | `in_array($class, self::TEST_CLASSES, true)` … `['RefreshDatabase', … 'DatabaseTruncation', 'DatabaseTransactions', …]` | Two classes only; no reset traits |
| E-22 | `security-audit-console.php:205-238` | `'/\AGRANT USAGE ON \*\.\* TO '.$subject.'\z/D'` … `'/\AGRANT ([A-Z ,]+) ON (…)\.\* TO '.$subject.'\z/D'` … `str_replace('_', '\\_', $schema)` | Literal, escaped, schema-level grants only |
| E-23 | `security-audit-console.php:241-252` | `… === 805306368 && … === 1000000000 && … === 256` `… === [['HostIp' => '127.0.0.1', 'HostPort' => $expected['port']]]` | Exact image, limits and sole loopback binding |
| E-24 | `security-audit-console.php:255-288` | `'/\A(select\|show\|explain)\s/'` … `'/\Ainsert into (users\|security_audit_events) …'` … `self::refuse();` | Query boundary: no ledger UPDATE/DELETE/DDL through the app connection |
| E-25 | `security-audit-console.php:456-471` | `SELECT DATABASE(), CURRENT_USER(), VERSION(), @@server_uuid, CURRENT_ROLE(), TIMEDIFF(NOW(), UTC_TIMESTAMP())` … `$schemas === [self::env('DB_DATABASE')]` … `$caps['select'] && $caps['insert'] && $caps['update'] && $caps['delete']` | Identity, UTC, no role, one schema, minimum DML |
| E-26 | `security-audit-console.php:474-495` | `$type === 'BASE TABLE' && $engine === 'InnoDB'` … `TRIGGERS … == 0` … `EVENTS … == 0` | Snapshot constraints |
| E-27 | `security-audit-console.php:503-515` | `array_diff($expected, [self::MIGRATION])` … `isset($snapshot['schema']['security_audit_events']) === ($mode === 'verify-existing')` … `hash_equals(self::env('UIM_QA_APPROVED_BASELINE_SHA256'), self::baselineFingerprint($snapshot))` | Whole-snapshot fingerprint; the ledger must be absent for apply and present for verify (F-05, C-1) |
| E-28 | `security-audit-console.php:578-588` | `self::require($caps['create']);` … `'--path' => [… self::MIGRATION.'.php']` | Only the ledger is migrated |
| E-29 | `security-audit-console.php:614-631` | `$ready['schema'] === $after['schema']` … `'deployment_append_only' => 'NOT VERIFIED'` … `$result['tests'] === 22` | Post-test invariants; the runner disclaims deployment append-only (F-01) |
| E-30 | `scripts/qa/provision.sh:165-170` | `CREATE USER 'uim_qa_phpunit'@'%' IDENTIFIED BY '<redacted>';` … `` GRANT ALL PRIVILEGES ON \`$UIM_QA_PHPUNIT_DB\`.* TO 'uim_qa_phpunit'@'%'; `` | Existing 3316 accounts: `'%'`, unescaped names (secrets redacted) |
| E-31 | `scripts/qa/preflight.sh:41-45, 62-64` | `if [[ "${UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET:-}" == 1 ]]; then … preflight` … `if ($schemas !== [getenv("DB_DATABASE")])` | Helper preflight for Batch A; one-schema rule for ordinary runners |
| E-32 | `tests/TestCase.php:34, 41` | `APPROVED_TEST_PORTS = ['3306', '3311', '3312', '3313', '3314', '3315', '3316'];` | TestCase admits 3316, separately from the Batch A helper |
| E-33 | `tests/TestCase.php:53-62` | `\SecurityAuditQa::assertTestContext(static::class);` | Non-reset mode boots only through the helper |
| E-34 | `tests/TestCase.php:105-123` | `'MySQL test account has grants outside the disposable schema.'` | Grant-scope refusal at test boot |
| E-35 | `database/migrations/2026_11_05_230000_create_security_audit_events_table.php:96-99` | `throw new LogicException('Security audit removal requires separately approved controlled disposal.');` | `down()` refuses |
| E-36 | same migration `:91-92` | `) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` | Engine and collation fixed |
| E-37 | `scripts/qa/fresh-qa-baseline.php:31, 39-66, 200-219` | `MANIFEST_SHA256 = '2ec866c7…f7f4'` … `count($manifest) === 52` | Frozen 52-path manifest |
| E-38 | `scripts/qa/local-qa-database.php:21-27, 44-46, 89-101, 104-125` | `DATABASE = 'test_uim_local_b4d_20261106'` … `'port' => '3315'` … `$expected = ['SELECT', … 'CREATE TEMPORARY TABLES'];` | Option B profile and its loader (unchanged) |
| E-39 | `scripts/qa/local-qa-batch-d.php:33, 40, 48, 51-52` | `!== 27` … `LocalQaDatabase::DATABASE.'_c'.sprintf('%02d', …)` … `!== 51` | 27/51 inventory (reused read-only) |
| E-40 | `scripts/qa/local-qa-batch-d.php:79-97, 102-104` | `$config = LocalQaDatabase::configuration($password);` … `'No environment flag can arm it.'` | Option B binding; refusal (unchanged) |
| E-41 | `tests/Feature/BatchDProtectedActionsTest.php:53-56` | `throw new RuntimeException('Batch D Feature execution is unarmed: …');` | Pre-boot refusal (unchanged) |
| E-42 | `tests/Unit/LocalQaDatabaseTest.php:36-39, 82-83, 93-96` | `assertSame('3315', $mysql['port'])` … `assertSame(51, $plan['cases'])` | Option B under test (10/10) |
| E-43 | `tests/browser/security-audit-qa-source.test.mjs:608-633` | `const approvedQaPorts = ['3306', '3311', '3312', '3313', '3314', '3315'];` … `'Batch A helper must not accept the fresh port'` | Source contract still asserts the 3316 refusal (99/99) |
| E-44 | `scripts/qa/qa3316-audit-profile.php:57-72, 87-123, 149-174, 209-212` | `REFUSED_SCHEMAS = [ 'chs_uim', … 'test_uim_qa3316_phpunit', …]` … `self::require($schema === self::SCHEMA && $username === self::RUNNER);` … `in_array($row->partial_revokes ?? null, [0, '0'], true)` … `! …->hasTable('security_audit_events')` … `exit(2);` | **[APPLIED]** Batch A target, grants, server and baseline checks; no entry point |
| E-45 | `scripts/qa/qa3316-batch-d.php:129-155` | `count($grants) === 2` … `str_replace('_', '\\_', $schema)` … `$grants === ['GRANT USAGE ON *.* TO `…`@`%`']` … `$schemas === [$schema]` | **[APPLIED F-03]** One case grant; USAGE after revoke; one schema |
| E-46 | `scripts/qa/qa3316-batch-d.php:180-209` | `self::assertRevoked($runnerGrants);` … `in_array($entry['state'], ['revoked', 'failed-revoked'], true)` … `! isset($states[$schema])` … `$approvedRetrySchema === $schema` | **[APPLIED F-03]** Fail-closed progression and no reuse |
| E-47 | `scripts/qa/qa3316-batch-d.php:57-66, 212-233` | `'witnessed' => ['revoked', 'failed'], 'failed' => ['failed-revoked'], 'revoked' => [], …` | **[APPLIED F-03]** Terminal states are final |
| E-48 | `scripts/qa/qa3316-batch-d.php:245-261` | `CREATE DATABASE `…_cNN`` … `REVOKE ALL PRIVILEGES ON `test\_uim\_qa3316\_batchd\_cNN`.* FROM …` | **[APPLIED]** Review-only per-case SQL text |
| E-49 | `scripts/qa/qa3316-batch-d.php:102-127, 304-307, 317-320` | `'/\A'.preg_quote($name, '/').'\z/'` … `$arguments === [self::SELECTION, '--filter', self::selector($case)]` … `'3316 Batch D harness is unarmed …'` | **[APPLIED F-04]** Single-case selection; unconditional refusal; no entry point |

---

## 6. SQL and patches

### 6.1 Batch A SQL [PREPARED-UNAPPLIED]

The text is also generated by `Qa3316AuditProfile::bootstrapSql()` / `stageTwoSql()`. Their
placeholders are deliberately invalid SQL.

```sql
-- read-only pre-check (root)
SELECT @@server_uuid, VERSION(), @@GLOBAL.partial_revokes, @@GLOBAL.event_scheduler,
       @@GLOBAL.local_infile, @@GLOBAL.time_zone, @@default_storage_engine,
       TIMEDIFF(NOW(), UTC_TIMESTAMP());
SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE 'test\_uim\_qa3316\_%';
SELECT User, Host FROM mysql.user WHERE User IN ('uim_qa3316_audit', 'uim_qa3316_audit_ro');

-- A-3 stage 1
CREATE DATABASE `test_uim_qa3316_audit` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'uim_qa3316_audit'@'%' IDENTIFIED BY <RUNNER_SECRET_FROM_PRIVATE_HANDOFF> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
CREATE USER 'uim_qa3316_audit_ro'@'%' IDENTIFIED BY <WITNESS_SECRET_FROM_PRIVATE_FILE> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_audit`.* TO 'uim_qa3316_audit'@'%';
GRANT SELECT, SHOW VIEW ON `test\_uim\_qa3316\_audit`.* TO 'uim_qa3316_audit_ro'@'%';

-- A-7 stage 2
REVOKE CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_audit`.* FROM 'uim_qa3316_audit'@'%';

-- A-8 disposal (separate approval)
DROP USER 'uim_qa3316_audit'@'%', 'uim_qa3316_audit_ro'@'%';
DROP DATABASE `test_uim_qa3316_audit`;
```

If F-07 is decided for the gateway, replace `'%'` with the **measured** host everywhere, and
update `ACCOUNT_HOST` plus the tests.

### 6.2 Batch A guard changes [APPLIED `c8d9dc9`]

```diff
--- scripts/qa/test-security-audit.sh (before)
+++ scripts/qa/test-security-audit.sh (c8d9dc9)
     require(fields['UIM_QA_PHPUNIT_DB'] not in (
         'test_uim_qa_browser', 'test_uim_qa_browser_write',
-        'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031'))
+        'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031',
+        'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write'))
 …
-    require(inherited['UIM_QA_EXPECTED_IMAGE'] == 'mysql:' + fields['UIM_QA_MYSQL_VERSION'])
+    # The exact version tag, optionally pinned to one owner-approved registry digest. The helper
+    # still requires Docker's Config.Image to equal this whole value (validateContainer).
+    image_tag = 'mysql:' + fields['UIM_QA_MYSQL_VERSION']
+    require(inherited['UIM_QA_EXPECTED_IMAGE'] == image_tag
+            or re.fullmatch(re.escape(image_tag) + r'@sha256:[a-f0-9]{64}', inherited['UIM_QA_EXPECTED_IMAGE']) is not None)
--- scripts/qa/security-audit-console.php (before)
+++ scripts/qa/security-audit-console.php (c8d9dc9)
-        self::require(! in_array($schema, ['test_uim_qa_browser', 'test_uim_qa_browser_write', 'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031'], true));
+        // Named refusals: never the reset PHPUnit schema or the persistent browser schemas.
+        self::require(! in_array($schema, ['test_uim_qa_browser', 'test_uim_qa_browser_write', 'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031', 'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write'], true));
```

Both edits change the source fingerprint. Any future `UIM_QA_APPROVED_SOURCE_SHA256` must be
measured after review (A-2).

### 6.3 Batch A port allowlist [PREPARED-UNAPPLIED]

`docs/patches/phase8-10-batch-a-3316-port-allowlist.patch` (3 files, +10/−10):

```diff
-        self::require(preg_match('/\A(?:3306|3311|3312|3313|3314|3315)\z/D', self::env('DB_PORT')) === 1);
+        self::require(preg_match('/\A(?:3306|3311|3312|3313|3314|3315|3316)\z/D', self::env('DB_PORT')) === 1);
```

It also updates the source contract (admit 3316; refuse `03316`, `33160`, `3316\n`, `' 3316'`
and `'3316 '`) and flips the "disabled for 3316" guard test. Applying it **enables the Batch A
port gate for 3316**, and is A-2.

### 6.4 Batch A baseline loader [APPLIED, unarmed]

`Qa3316AuditProfile::baseline()`; see §3.5 and E-44. A launcher to call it is **not written**
[UNRESOLVED, Q-5].

### 6.5 Batch D SQL [PREPARED-UNAPPLIED]

The text is generated by `Qa3316BatchD::accountSql()`, `grantSql()` and `revokeSql()`:

```sql
-- D-2, once
CREATE USER 'uim_qa3316_batchd'@'%' IDENTIFIED BY <RUNNER_SECRET_FROM_PRIVATE_HANDOFF> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
CREATE USER 'uim_qa3316_batchd_ro'@'%' IDENTIFIED BY <WITNESS_SECRET_FROM_PRIVATE_FILE> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
-- D-3, per case NN (attempt K → cNNrK), after assertCanStart()
CREATE DATABASE `test_uim_qa3316_batchd_cNN` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_batchd\_cNN`.* TO 'uim_qa3316_batchd'@'%';
GRANT SELECT, SHOW VIEW ON `test\_uim\_qa3316\_batchd\_cNN`.* TO 'uim_qa3316_batchd_ro'@'%';
-- D-3, after the runner exited and the evidence is preserved; then confirm USAGE only
REVOKE ALL PRIVILEGES ON `test\_uim\_qa3316\_batchd\_cNN`.* FROM 'uim_qa3316_batchd'@'%';
```

### 6.6 Batch D arming [PREPARED-UNAPPLIED, not compiled or tested]

Arming requires removing an unconditional refusal, so it is left disabled. The proposed diffs
are design text for review:

```diff
--- tests/Feature/BatchDProtectedActionsTest.php
+++ tests/Feature/BatchDProtectedActionsTest.php
     public function createApplication(): Application
     {
-        throw new RuntimeException('Batch D Feature execution is unarmed: …');
+        // Delegates to the reviewed 3316 profile, which still refuses unless the reviewed
+        // runner supplied exactly one approved case through its private launch state.
+        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d.php';
+
+        return \Qa3316BatchD::application();
     }
--- scripts/qa/qa3316-batch-d.php
+++ scripts/qa/qa3316-batch-d.php
     public static function application(): Application
     {
-        throw new RuntimeException('3316 Batch D harness is unarmed: …');
+        // 1. Read launch.json (0600, single link, owner uid) from the runner's 0700 runtime under
+        //    /tmp/opencode/batch-d-qa-*: exact keys {case, attempt, schema, approval_id,
+        //    expires_at, source_sha256, run_uuid}; the process must hold the instance lock (§3.9)
+        //    and the per-case lock by inherited descriptor.
+        // 2. assertApproval(); assertSourceDigest(approved, sourceFingerprint());
+        //    assertCanStart(private ledger, case, attempt, approved retry, SHOW GRANTS).
+        // 3. Build the app from configurationForCase(); connect; check identity (schema, account,
+        //    role NONE, version, UUID, UTC, partial_revokes 0), assertVisibleSchemas(),
+        //    assertRunnerGrants(); assertSelection($argv).
+        // 4. Install a query boundary refusing DDL outside baseline/ledger setup and any
+        //    statement naming another schema.
     }
```

The runner `scripts/qa/test-batch-d.sh` would follow the `test-security-audit.sh` pattern:
- `/bin/bash -p` with isolated Python;
- a private digest-bound handoff;
- the instance lock, plus a per-case lock;
- a new runtime and key;
- a GD check;
- exactly one PHPUnit invocation with `assertSelection()` arguments;
- no reset, UAT or demo flags.

**Not written.**

### 6.7 Instance lock [PREPARED-UNAPPLIED, not compiled or tested]

Sketch for `test-phpunit.sh`. The same pattern applies to `test-browser.sh` and
`prepare-browser-write.sh`; the security runners take `LOCK_EX`.

```diff
+    instance = hashlib.sha256('\n'.join(('mysql', '127.0.0.1', env_port, '@instance')).encode('ascii')).hexdigest() + '.lock'
+    ifd = os.open(instance, os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o600, dir_fd=storage)
+    checked(ifd, 0o600)                      # same uid/mode/single-link checks
+    fcntl.flock(ifd, fcntl.LOCK_SH | fcntl.LOCK_NB)   # refuse if a security batch holds LOCK_EX
+    os.set_inheritable(ifd, True)            # held for the run; never unlinked
```

---

## 7. Risk assessment (revision 2)

None of these is treated as resolved. "Changed" means only that an author correction exists.

| ID | Risk | Existing controls | Changed this round | Residual / status |
|---|---|---|---|---|
| R-1 | Protected schema access | Pattern, deny lists and equality checks (E-9, E-17); one-schema rules (E-25, E-31); grant scope (E-22, E-34); `preflight.sh:15` | Named 3316 reset and browser refusals in both guards; profile target pinning (E-44, E-49) | **OPEN.** Pending review; the deny list is name-based |
| R-2 | Overprivileged accounts | Parser allowlist; no roles | Exact-grant checks in both profiles; stage-2 revoke SQL | **OPEN.** Schema-wide UPDATE/DELETE remains (F-01) |
| R-3 | Wildcard grants | Escaped-literal parser (E-22) | Profiles refuse unescaped and pattern grants; `partial_revokes` must be 0 | **OPEN** until a live `SHOW GRANTS` shows that the existing unescaped 3316 grants don't cover new names |
| R-4 | Accidental destruction | `down()` throws; ledger-only migrate; reset traits refused | Profiles have no entry points; review SQL contains invalid placeholders | **OPEN.** Stage-1 DROP within the schema; disposal SQL exists as text |
| R-5 | Audit evidence integrity | Query boundary; post-test invariants; digests; private runtime | — | **OPEN.** No database-enforced immutability; `deployment_append_only: NOT VERIFIED` |
| R-6 | Races and competing writers | Per-schema lock; attestation | Instance lock **designed** (§3.9) | **OPEN.** Not applied; same-uid scope only |
| R-7 | Incomplete revocation | One-schema checks | USAGE-only and progression checks (E-45, E-46) | **OPEN.** Live revoke timing for open sessions unverified; the runner must exit before revoke |
| R-8 | Crash recovery | Runtime reuse refused; apply refused once the ledger exists | Terminal-state ledger; new retry schemas only | **OPEN.** Ledger persistence and integrity are not built |
| R-9 | Option B reuse | Option B refusals and constants under test | Additive profile; source check that it never uses the Option B configuration | **OPEN.** The arming patch is unreviewed |
| R-10 | Target availability (A2) | Port allowlists | — | **OPEN.** No free allowlisted port; A2 needs a container or allowlist change (C-2) |
| R-11 | Credential exposure | Digest-bound private handoff; withheld errors | Separate witness directory; credential-free SQL text with invalid placeholders | **OPEN** until a procedure is executed and reviewed |
| R-12 | Image substitution | Exact `Config.Image` equality | Narrow digest predicate with 19 refusal cases | **OPEN.** The owner must verify the digest at the registry |

---

## 8. Independent review checklist

**Everything remains NOT REVIEWED.** Items RA-13 … RA-16 and RD-11 … RD-15 are new in revision
2 and cover the author corrections.

### 8.1 Questions

| ID | Question | Status |
|---|---|---|
| Q-1 | Is `'%'` acceptable, or pin the measured gateway `172.19.0.1` (F-07)? | NOT REVIEWED |
| Q-2 | Is the named reset and browser schema deny adequate, or is a positive allowlist of one audit schema per instance required in the shared guards as well (F-02)? | NOT REVIEWED |
| Q-3 | Is the digest predicate narrow enough, with `Config.Image` equality kept (F-06)? | NOT REVIEWED |
| Q-4 | Is Batch A acceptable with `deployment_append_only` NOT VERIFIED, or must the table-level grant probe of §3.6 be built first (F-01)? | NOT REVIEWED |
| Q-5 | Is `Qa3316AuditProfile::baseline()` the right loader, and what launcher should call it? | NOT REVIEWED |
| Q-6 | Batch D: one reused account with per-case grants, or one account per case? | NOT REVIEWED |
| Q-7 | What read-only witness tool and fingerprint recomputation procedure should be used (F-05)? | NOT REVIEWED |
| Q-8 | Should the instance lock (§3.9, §6.7) be applied to the ordinary runners before any window (F-08)? | NOT REVIEWED |

### 8.2 Batch A

| # | Item | Status |
|---|---|---|
| RA-1 | The pre-check SQL is read-only, and its stop conditions are complete | NOT REVIEWED |
| RA-2 | Stage-1 SQL grants only on the escaped audit schema; no global, role, GRANT OPTION, trigger, event or routine rights | NOT REVIEWED |
| RA-3 | The witness is SELECT/SHOW VIEW only, on the audit schema only | NOT REVIEWED |
| RA-4 | The stage-2 REVOKE leaves exactly SELECT, INSERT, UPDATE, DELETE | NOT REVIEWED |
| RA-5 | The port patch keeps the anchors and exact-equality checks; the reset-schema deny is present | NOT REVIEWED |
| RA-6 | The image predicate accepts only an exact digest suffix; `validateContainer()` equality is unchanged | NOT REVIEWED |
| RA-7 | Source tests assert acceptance and the refusal of non-canonical forms | NOT REVIEWED |
| RA-8 | The baseline loader applies only the 52 frozen paths; no seed, `.env` or `FolderProvisioner`; never self-approves | NOT REVIEWED |
| RA-9 | The window is ≤ 1 h, one invocation per mode, no automatic retry | NOT REVIEWED |
| RA-10 | Isolation checks cover the existing three accounts and schemas before and after | NOT REVIEWED |
| RA-11 | Disposal and rollback touch only the audit schema and its two accounts | NOT REVIEWED |
| RA-12 | No step reads or prints secrets; logs are redacted | NOT REVIEWED |
| RA-13 | Commit `c8d9dc9`: the named denials and digest predicate are correct and cannot be bypassed by spelling | NOT REVIEWED |
| RA-14 | `Qa3316AuditProfile` checks (target, grants, server, empty schema) are complete and correct | NOT REVIEWED |
| RA-15 | The pre-run and post-run fingerprint approvals are separate and independently recomputed (F-05) | NOT REVIEWED |
| RA-16 | The F-01 capability statement is accurate and `deployment_append_only` stays NOT VERIFIED | NOT REVIEWED |

### 8.3 Batch D

| # | Item | Status |
|---|---|---|
| RD-1 | Option B files are byte-identical; both existing refusals remain | NOT REVIEWED |
| RD-2 | Case names derive from the 27/51 inventory; any count change refuses | NOT REVIEWED |
| RD-3 | The per-case GRANT/REVOKE template is fully escaped; one visible schema per case | NOT REVIEWED |
| RD-4 | The runner has no global CREATE; schemas are created only by the bootstrap admin | NOT REVIEWED |
| RD-5 | Arming needs a reviewed source path plus an exact case index; no environment flag alone arms it | NOT REVIEWED |
| RD-6 | The per-case runtime is outside the checkout | NOT REVIEWED |
| RD-7 | The destructive-operation list is complete; nothing outside the current schema | NOT REVIEWED |
| RD-8 | Re-runs use new `rK` schemas; retained schemas are never reset | NOT REVIEWED |
| RD-9 | Stop-on-first-unexpected and evidence preservation are explicit | NOT REVIEWED |
| RD-10 | Offline safety tests cover each refusal | NOT REVIEWED |
| RD-11 | `assertCanStart()` and `transition()` cannot be satisfied by any interrupted, unrevoked, out-of-order or reused state | NOT REVIEWED |
| RD-12 | `selector()` and `assertSelection()` admit exactly one case and nothing else | NOT REVIEWED |
| RD-13 | `configurationForCase()` cannot reach 3315, the Option B names or a checkout path | NOT REVIEWED |
| RD-14 | The arming patch design (§6.6) is safe to implement, and what it still needs | NOT REVIEWED |
| RD-15 | The ledger persistence design is adequate against tampering and partial writes | NOT REVIEWED |

Reviewer: ____________ Role: ____________ Date: ____________ Outcome: **NOT REVIEWED**

---

## 9. Owner authorization requirements

**This document is not an approval.** Each row is a separate, single-use approval. A blank row
means not authorized.

### 9.1 Batch A

| Step | What is authorized | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|
| A-0 | Target choice: A1 (3316 dedicated schema). A2 is not available without a container or allowlist change (C-2) | | n/a | | |
| A-1 | Read-only pre-checks (§3.7 step 1), including the F-07 `USER()` measurement if Q-1 chooses the gateway | | | | |
| A-2 | Apply the reviewed port patch; re-measure and approve the source digest | | n/a | | |
| A-3 | Stage-1 SQL: schema and two accounts | | | | |
| A-4 | Private handoff and witness files; record the handoff digest | | | | |
| A-5 | Reviewed launcher runs `Qa3316AuditProfile::baseline()`; **pre-run fingerprint** approved from witness evidence | | | | |
| A-6 | One `apply-and-test` invocation | | | | |
| A-7 | Stage-2 REVOKE; **post-run fingerprint** approved separately from witness evidence; one `verify-existing` invocation | | | | |
| A-8 | Controlled disposal, after the evidence review | | | | |

### 9.2 Batch D

| Step | What is authorized | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|
| D-0 | Target and account model (Q-6) | | n/a | | |
| D-1 | Land the reviewed arming patch, runner and ledger persistence; approve the source digest | | n/a | | |
| D-2 | Create the two accounts (USAGE only) | | | | |
| D-3 | Case window(s): cases __ to __ (pre-check, grant, run, witness, revoke, confirm USAGE per case); any retry `cNNrK` named explicitly | | | | |
| D-4 | Controlled disposal of the retained case schemas and accounts | | | | |

Prerequisite for every database step: the instance lock decision (Q-8). Until it is applied,
the operator must confirm that no other QA process is running.

---

## 10. Contradictions, open decisions and reviewer findings

### 10.1 Corrections since revision 1

| ID | Finding | Status in revision 2 |
|---|---|---|
| C-1 | `verify-existing` needs a separately approved post-run baseline digest | Incorporated: §3.7 step 8, A-7, F-05. The Batch A preparation document is corrected |
| C-2 | A2 "3313 or 3314" is out of date; no allowlisted port is free | Incorporated: §2.1, A-0. The authorization request is corrected |
| C-3 | `UIM_QA_APPROVED_MIGRATION_SHA256` was missing from the procedure | Incorporated: §3.7 step 6 |
| C-4 | The checklist count | Now 16 Batch A + 15 Batch D = 31 items (the revision 1 count was 22) |
| C-5 | "54 migrations" in a historical record versus 53 files | Historical only; not material |
| C-6 | Revision 1 line numbers in the Batch A guards shifted after `c8d9dc9` | All references in §5 are re-verified at `162e360` |

### 10.2 Open decisions

Q-1 … Q-8; the witness tool; the launcher for the baseline loader; the Batch D runner and
ledger persistence; applying the instance lock; and the live checks for R-3 and R-7.

### 10.3 Reviewer findings (to be completed by the independent reviewer)

The owner relayed findings F2-01 … F2-06 on revision 2 in the mandate of 12 November 2026.
The author recorded the finding and required-correction columns from that mandate. The mandate
gave no severities, so that column stays blank. The author's response is §0A. The reviewer
completes the remaining columns, and only the owner fills the last one.

| Finding ID | Finding (as relayed) | Severity | Required correction (as relayed) | Evidence | Recommendation | Owner decision |
|---|---|---|---|---|---|---|
| F2-01 | The unarmed 3316 profile requires `test_uim_qa3316_audit`, but once 3316 is enabled the shared runner may accept other eligible schema names | | The active Batch A path accepts only the exact approved 3316 audit target; other ports keep their restrictions; negative offline tests | §0A | | |
| F2-02 | Batch D has no persistent recovery state | | Fail-closed, private, outside the repo, restrictive modes, atomic, integrity-verified, no silent reset, no schema reuse, explicit recovery approval | §0A | | |
| F2-03 | No instance-wide coordination | | Exclusive for security batches; ordinary runners respect it and keep their schema locks; not activated before review and approval | §0A | | |
| F2-04 | No witness evidence for Batch A | | Read-only collector with a separate identity, minimal secret-free metadata, reproducible, pre- and post-run fingerprints distinguished, never self-approving; collection disabled | §0A | | |
| F2-05 | The Batch D arming patch is design text only | | A complete implementation for review, with the existing refusals still effective, all listed preconditions and offline refusal tests; not armed | §0A | | |
| F2-06 | Account host and privileges are unverified | | Read-only procedures for the connection source, `USER()` / `CURRENT_USER()`, account host, effective grants, wildcard exposure and revocation on new connections; a `%` versus pinned decision record | §0A | | |

---

## 11. Revision 3 additions

### 11.1 New and changed risks

| ID | Risk | Status |
|---|---|---|
| R-6 | Races and competing writers | **OPEN.** Tool written and tested; runner integration unapplied (Q-8) |
| R-7 | Incomplete revocation | **OPEN, now sharper.** The MySQL 8.0 manual confirms that a schema-level REVOKE reaches an open session only at its next `USE`. The per-case order in `docs/phase8-10-account-host-verification.md` §3 requires zero runner sessions before a revoke counts |
| R-8 | Crash recovery | **OPEN.** The ledger exists (F2-02); the runner does not. Same-uid tampering is detectable only through the owner-recorded head |
| R-3 | Wildcard grants | **OPEN, narrowed.** Offline, the provisioned unescaped grants reach no planned schema; the live `SHOW GRANTS` (V-3) is still required |
| **R-13** | **Evidence on tmpfs** — **[SUPERSEDED BY §12.2, R3-01]** [OBSERVED 12 Nov 2026: the host rebooted at 18:38 and `/tmp/opencode` was gone; the author re-created it as an empty directory with the recorded mode, `drwxr-xr-x`, so the offline tests could run] | **OPEN.** Batch A's runtime evidence (`launch.json`, `baseline.json`, `testing.json`, `result.json`, `junit.xml`) lives in `/tmp/opencode/security-audit-qa-*`, so a reboot deletes it. The procedure must copy it to durable private storage, and record its digest, before any reboot. The Batch D ledger refuses tmpfs through `assertDurableLocation()` |
| **R-14** | Arming boundary untested against real SQL — **[SUPERSEDED BY §12.2, R3-03]** | **OPEN.** `assertCaseQuery()` is tested against synthetic statements only |

### 11.2 Checklist additions (all NOT REVIEWED)

| # | Item | Status |
|---|---|---|
| RA-17 | F2-01: launcher and helper accept only the exact 3316 target and refuse 3316 names elsewhere; other ports unchanged | NOT REVIEWED |
| RA-18 | F2-04: the witness collects only the listed metadata and cannot write; the recompute tool is an independent, byte-compatible implementation | NOT REVIEWED |
| RA-19 | F2-03: the instance-lock tool and the runner patch keep every existing runner check and refuse on contention | NOT REVIEWED |
| RD-16 | F2-02: the ledger cannot be reset, rolled back or reused without detection by the recorded head | NOT REVIEWED |
| RD-17 | F2-05: `authorize()` and `application()` enforce every listed precondition before boot; `ARMED` and the three refusals are effective | NOT REVIEWED |
| RD-18 | F2-06: the statements are read-only; the evaluators are correct; the R-7 order is complete | NOT REVIEWED |

### 11.3 New questions

| ID | Question | Status |
|---|---|---|
| Q-9 | Should `provision.sh` (bootstrap admin) also take the instance lock exclusively? | NOT REVIEWED |
| Q-10 | Where does the owner keep the recorded ledger heads (outside the operator account)? | NOT REVIEWED |
| Q-11 | Where is the durable Batch D state directory (not tmpfs, outside the checkout, `0700`)? | NOT REVIEWED |
| Q-12 | May the admin `KILL` a lingering runner session before a revoke, or must the operator wait? | NOT REVIEWED |
| Q-14 | Are the witness observation grants acceptable (`PROCESS` globally; `SELECT` on `mysql`.`db`, `tables_priv`, `columns_priv`, `procs_priv`, `global_grants`, `role_edges`, `default_roles`; never `mysql`.`user`)? Added in §14 | NOT REVIEWED |
| Q-15 | Are owner-approved per-case event contracts required for Batch D acceptance, and who authors and approves them? None exists; without one, event completeness for that case is recorded NOT VERIFIED. Added in §15 | NOT REVIEWED |

### 11.4 Still not built

**SUPERSEDED: see §12.3 for the current list.** The Batch D runner (`test-batch-d.sh`) and its
per-case baseline step; the launcher that calls `Qa3316AuditProfile::baseline()` (Q-5); the
witness collection entry point; the durable copy of Batch A runtime evidence (R-13). Every
database step (A-1 … A-8, D-1 … D-4) remains unauthorized.

### 11.5 Re-verification at the revision-3 checkpoint (12 November 2026)

A second author session re-ran the W-SEC.2 offline evidence at commit `2751294` without changing
any source. Every suite reproduced its recorded count — `security-audit-3316-target` 8/8,
`qa-instance-lock` 11/11, `security-audit-3316-guards` 7/7, `security-audit-qa-source` 99/99,
`security-audit-source` 5/5, `batch-d-preparation-source` 5/5, `qa-runner-storage-source` 3/3,
`local-qa-source` 4/4, `Qa3316BatchDStateTest` 13/13 (107 assertions),
`Qa3316AuditWitnessTest` 8/8 (116), `Qa3316BatchDArmingTest` 13/13 (147),
`Qa3316AccountCheckTest` 6/6 (50), `Qa3316AuditProfileTest` 10/10 (145),
`Qa3316BatchDTest` 14/14 (306), `FreshQaBaselineSourceTest` 33/33, `QaStoragePathTest` 2/2,
`DisposableDatabaseGuardTest` 4/4, `LocalQaDatabaseTest` 10/10. The three patches still pass
`git apply --check` and remain unapplied; the helper allowlist still refuses 3316 and
`ARMED` is still `false`. This re-verification is **not** independent review and approves
nothing. Details: execution log W-SEC.3.

---

---

## 12. Revision 4 additions (R3-01 … R3-05, 12 November 2026)

This section is **preparation only**. It adds offline-tested source, one unapplied patch and
documentation. It does not review revision 3, does not arm anything and does not authorize a
database, Docker or runner step.

### 12.1 Status vocabulary used below

- **[IMPLEMENTED + OFFLINE-TESTED]** source exists in the working tree and its offline tests
  pass; nothing live was run.
- **[DISABLED]** present but refuses before doing anything (`ARMED = false`, throwing
  `connect()`, refusing witness entry point).
- **[PREPARED-UNAPPLIED]** reviewable patch text; `git apply --check` passes; not applied.
- **[PREPARED-UNREACHABLE]** source exists but its only entry point refuses while disabled.
- **[NOT IMPLEMENTED]** deliberately absent.
- **[PENDING REVIEW]** / **[PENDING OWNER AUTHORIZATION]** no independent reviewer or owner
  decision has occurred.

### 12.2 Findings

| Finding ID | Correction | Test evidence | Remaining risk | Independent-review status | Owner authorization required |
|---|---|---|---|---|---|
| **R3-01** Durable private Batch A evidence, checkpoint persistence, corruption/partial-write detection, atomic and restrictive writes, never overwrite or reconstruct, fail-closed recovery | **[IMPLEMENTED + OFFLINE-TESTED]** `scripts/qa/qa-audit-evidence-vault.php` (`Qa3316AuditEvidenceVault`) and the file-only CLI `scripts/qa/qa-audit-evidence.php` (`verify`, `preserve`; refuses in a runner context). One durable directory per `run_uuid` outside `/tmp`, the checkout and disposable storage; hash-chained manifest; atomic `O_EXCL` temp + `fsync` + `rename` + directory `fsync`; `0600` files / `0700` directory; five ordered artifacts (launch → baseline → testing → junit → result); incomplete or interrupted runs are preserved, never repaired, never overwritten; secret-shaped content (password keys, `DB_PASSWORD`, `APP_KEY`, `UIM_QA_*PASSWORD`, XML doctype/entity) is refused. **[PREPARED-UNAPPLIED]** `docs/patches/phase8-10-batch-a-evidence-vault.patch` adds the vault calls to the safety-critical Batch A runner (2 files, additions only); the existing runner is unchanged | `QaAuditEvidenceVaultTest` 16/16, 137 assertions (durable-location policy, ordering, checkpoint replay, partial write, corruption, digest chain, secret refusal, preserve-only CLI). `tests/browser/audit-evidence-vault-source.test.mjs` 9/9 (source contract, runner unchanged, patch applies) | A same-uid process can still read the durable directory; encryption and off-host retention are not implemented. The durable location is an owner choice (`Q-13`). The runner integration is unapplied, so live Batch A evidence is still written only under `/tmp` | **[PENDING REVIEW]** | A-5/A-7 (runner integration after review); `Q-13` |
| **R3-02** Separate runner-writable ledger from a trusted owner head; exact head on every load; detect rollback, rewrite, missing file and conflict; explicit per-transition approval; runner cannot self-approve | **[IMPLEMENTED + OFFLINE-TESTED]** `scripts/qa/qa3316-batch-d-head-custody.php`: read-only validation of an owner-maintained `heads.jsonl` in a directory separate from the ledger; canonical JSON, SHA-256 chain, contiguous sequence, one ledger id, no repeated generation, no reused approval, UTC window; refuses symlinks, permissive modes, volatile locations, missing/corrupt/rolled-back/self-consistent-replacement journals. `Qa3316BatchDArming::authorize()` now requires `assertApprovedHead()` (exact head and run UUID) before ledger inspection; `application()` supplies `UIM_QA_BATCHD_HEAD_DIR`. The class has no write API; `renderLine()` is a pure owner generator | `Qa3316BatchDHeadCustodyTest` 10/10, 80 assertions (chain, rollback, rewrite, reuse, foreign ledger, modes, symlink, no-write-source, determinism). `Qa3316BatchDArmingTest` 14/14, 154 assertions (new custody refusal). Procedure: `docs/phase8-10-batch-d-head-custody.md` | Same-uid `chmod` + append remains possible; true separation needs a separate OS account or removable medium (`Q-10`, **not implemented**). The arming path is still unarmed, so custody is not exercised by any runner | **[PENDING REVIEW]** | `Q-10` (custody medium); D-1 |
| **R3-03** Batch D runner and per-case baseline orchestration: one case, exact 3316 target, locks, trusted head, fresh runtime, witness/rollback evidence, no auto-retry, no schema reuse, statement-boundary review of the 51 cases | **[PREPARED-UNREACHABLE]** `scripts/qa/test-batch-d.sh` (bash `-p` guard, unconditional `ARMED` probe, exact env/source/target/window, exclusive instance lock then case lock, single PHPUnit selection) and `scripts/qa/qa3316-batch-d-run.php` (refuses first, then authorize → inherited locks → owner baseline receipt → one `proc_open` with no retry). `scripts/qa/qa3316-batch-d-baseline.php` validates the owner's D-3 receipt (exact schema/attempt/source/approval/account/server, migrations > 0, audit rows = 0, required tables) because the runner grant cannot create schemas. **[IMPLEMENTED]** statement-boundary review against the shapes the 51 cases reach; known out-of-scope raw SQL (`GET_LOCK` in `FolderService`, `Schema::` in `UatEnvironment`) is documented as unreachable and refused if reached | `Qa3316BatchDBaselineTest` 5/5, 39 assertions; `Qa3316BatchDStatementBoundaryTest` 7/7, 173 assertions (40 allowed real statements, 32 refusals, imported-class inventory, fixed known-exception list, 51 unique cases/selectors); `tests/browser/batch-d-runner-source.test.mjs` 8/8 (unarmed refusals before args/env, lock order, single selection, no retry/provisioning/shell path) | The runner and baseline have never been executed; the receipt is trusted as the owner's signed statement. Witness collection is still disabled, and the runner cannot perform D-4 revocation, so rollback evidence is the owner's separate procedure. Witness/rollback capture is therefore **not demonstrated** | **[PENDING REVIEW]** | D-1 (arming), D-2 (runner), D-3 (baseline), D-4 (revocation); `Q-11` |
| **R3-04** Smallest safe instance-lock integration: security windows exclusive, ordinary runners shared, no upgrade/downgrade/bypass, lock files never deleted | **[IMPLEMENTED]** Batch D wrapper takes the exclusive instance lock then the case lock. **[PREPARED-UNAPPLIED]** `docs/patches/phase8-10-instance-lock-runners.patch` now also makes `provision.sh` take the instance lock exclusively (it creates databases, schemas and accounts); the four ordinary runners stay shared; the Batch A launcher only verifies an inherited exclusive window. The witness recompute stays read-only inside that window | `tests/browser/qa-instance-lock-coverage.test.mjs` 6/6 (six patched entry points and their modes, acquire-before-work, adds-only hunk, one namespace formula, no unlink, disabled witness, documented gaps). Existing `qa-instance-lock.test.mjs` 11/11 remains unchanged | Same-uid cooperative processes only; manual clients and `docker` are not covered. `provision.sh`'s new hunk is unapplied. No live lock behavior was observed | **[PENDING REVIEW]** | `Q-8` (Q-9 answered as "yes" in the patch, but unapplied) |
| **R3-05** Reconcile documents; label implemented/disabled/prepared/not-implemented/pending; supersede stale text; no new large review package | **[IMPLEMENTED]** This section plus `docs/phase8-10-batch-d-head-custody.md`, the execution log entry W-SEC.4 and the consolidated tracker row. Revision 3 text stays where it is correct; superseded cells are labelled, not deleted | Documentation review only; no test | The package is still author-written. Mixed revision-3/revision-4 text increases reading effort but preserves the audit trail | **[PENDING REVIEW]** | None (documentation) |

### 12.3 Still not built (revision 4)

- Witness collection entry point and any live witness/rollback evidence capture.
- The owner's baseline receipt writer for D-3 and the launch writer that produces
  `launch.json` for the Batch D runner.
- Durable Batch A evidence integration into the live runner (R3-01 patch, unapplied).
- Separate-account or removable-medium head custody (`Q-10`).
- `Q-13`: the owner-selected durable Batch A evidence location and retention rule.
- Encryption, off-host replication or disposal policy for durable evidence.
- Any measurement: V-1 … V-8, A-1 … A-8, D-0 … D-4.

### 12.4 What revision 4 does not establish

No runner, database, Docker resource, account, grant, lock or baseline was exercised. The
Batch D runner is unreachable while `ARMED = false`, the Batch A runner is unchanged, and the
two integration patches are unapplied. Offline counts above are author-observed only. They are
not independent review, not runtime acceptance and not owner authorization.

## 13. Source-review corrections (SR-01 … SR-05, 12 November 2026)

Preparation only, on top of `befd395`. Status vocabulary as §12.1. Nothing was armed,
executed, connected or applied. Counts are author-observed offline runs
(`php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php <file>`,
`node --test <file>`).

| Finding ID | Correction | Test evidence | Remaining risk | Independent-review status | Owner authorization required |
|---|---|---|---|---|---|
| **SR-01** Batch D SQL boundary misses schema-qualified and complex ledger mutations | **[IMPLEMENTED + OFFLINE-TESTED]** `Qa3316BatchDArming::assertCaseQuery()` refuses any statement that names `security_audit_events` together with a mutation verb (`update`, `delete`, `replace`, `alter`, `truncate`, `rename`, `drop`, `create`, `lock`, `grant`, `revoke`), however qualified, joined, wrapped in a CTE or written as an upsert. `prepare`, `execute`, `deallocate` and `call` are refused outright. Reads and plain appends stay allowed. The refusal is deliberately conservative: a false refusal stops a case, never a write | `Qa3316BatchDStatementBoundaryTest` 8/8, 188 assertions (4 allowed ledger reads/appends, 14 new refusals: qualified, foreign-schema, upsert, CTE, multi-table `UPDATE`/`DELETE`, `RENAME`, `LOCK`, `PREPARE`/`EXECUTE`/`CALL`) | Still a lexical check against inventoried shapes, not live PDO output from the 51 cases (`R-14` narrowed, not closed). Database-enforced immutability of the ledger is not implemented | **[PENDING REVIEW]** | D-1 |
| **SR-02** Batch D runner lifecycle, state transitions, handoffs and revocation verification incomplete | **[PREPARED-UNREACHABLE]** The runner now holds the state-ledger lock (`Qa3316BatchDState::open()`) before `authorize()`, refuses before PHPUnit if `result.json`, `witness-handoff.json`, `revocation.json` or their temp files already exist, advances only `running` → `ran`/`failed`, and writes `result.json` and then `witness-handoff.json` once, `0600`, never overwritten. **[IMPLEMENTED + OFFLINE-TESTED]** `scripts/qa/qa3316-batch-d-lifecycle.php` validates the result (exact case, attempt, schema, run, source, **launch head**, exactly one generation), a witness handoff bound to the exact result bytes that cannot claim evidence, and the owner's D-4 receipt. The receipt re-verifies the witness handoff, so it never vouches for a bare hash. `terminalState()` returns `failed-revoked` for a failed case and refuses a clean run, which needs `witnessed` and therefore the disabled collector. `Qa3316BatchDBaseline::renderReceipt()` is the owner-side D-3 renderer, rechecked by `assertReceipt()` | `Qa3316BatchDLifecycleTest` 5/5, 54 assertions; `Qa3316BatchDBaselineTest` 6/6, 44; `Qa3316BatchDStateTest` 13/13, 107 and `Qa3316BatchDArmingTest` 14/14, 154 unchanged; `batch-d-runner-source.test.mjs` 9/9 (new SR-02 ordering test: lock → authorize → handoff refusal → PHPUnit → advance → result → witness; no terminal transition; lifecycle has no I/O) | Never executed. The witness collector stays disabled, so no clean case can reach `revoked`. Owner D-3/D-4 steps remain manual and trusted as the owner's statement | **[PENDING REVIEW]** | D-1 … D-4 |
| **SR-03** Review bundle omits `FolderService.php` and `UatEnvironment.php`, which the statement-boundary test reads | **[IMPLEMENTED]** Bundle v2 includes `app/Services/FolderService.php` and `app/Console/Commands/UatEnvironment.php`, plus the new lifecycle source and test. A dependency sweep over every bundled script and test checks each repository path it reads or requires against the bundle | Bundle `evidence/DEPENDENCY_CHECK.md`: no unresolved reference | Only direct read/require references are swept; Laravel container resolution is not | **[PENDING REVIEW]** | None (packaging) |
| **SR-04** Owner-controlled ledger-head custody requirements not final | **[IMPLEMENTED]** (documentation) `docs/phase8-10-batch-d-head-custody.md` "Owner custody requirements (SR-04, final)", C-1 … C-8: a separate owner account the runner cannot write, an independent digest copy, owner-only appends, the runner's single transition, head acceptance from `result.json`, and closure only via `terminalState()`. **[NOT IMPLEMENTED]** No host account, group, ACL or medium was created or changed | Documentation review only. C-5 and C-7 are bound to the runner source test and `Qa3316BatchDLifecycleTest` | Until C-1 exists, custody detects but does not prevent same-uid tampering (`Q-10`) | **[PENDING REVIEW]** | `Q-10`; D-1 |
| **SR-05** Bundle README expands CHS SC · UIM incorrectly | **[IMPLEMENTED]** The bundle v2 README uses **College of Health Sciences Student Council (CHS SC)** and **Unified Internal Mechanism (UIM)**. The incorrect expansion existed only in the v1 bundle README, not in tracked files | Text check during packaging | None | **[PENDING REVIEW]** | None |

*End of §13. Independent review: NOT STARTED. Execution: NOT AUTHORIZED. Phase 8.10: PENDING.*

## 14. Bundle-v2 review findings (V2-01 … V2-03, 12 November 2026)

The independent source review of `uim-security-review-bundle-v2-9a1848e.zip` raised the three
findings below. They are numbered V2-01 … V2-03 here for reference. Preparation only, on top of
`9a1848e`; status vocabulary as §12.1. Nothing was armed, executed, connected or applied, and
no host account, ownership or permission was changed.

| Finding ID | Correction | Test evidence | Remaining risk | Independent-review status | Owner authorization required |
|---|---|---|---|---|---|
| **V2-01** Custody C-1 requires a separate OS owner, but the validator and wrapper required the runner's own UID | **[IMPLEMENTED + OFFLINE-TESTED]** `Qa3316BatchDHeadCustodyPolicy`: an explicitly configured owner UID (`UIM_QA_BATCHD_HEAD_OWNER_UID`), non-root and different from the runner, or refusal. `assertApprovedHead()` and `inspect()` now require: journal and directory owned by that UID; no group/world write or set-id bits; not writable by the runner (`access(2)`, so ACLs count); ancestors owned by root or the owner, never the runner; a regular single-link journal; the opened file matching the checked inode/device. `authorize()` takes the policy; the runner and `application()` build it with `live()` only. `test-batch-d.sh` applies the same rules before starting the runner. The same-UID rule is withdrawn. Exact head, generation, run UUID, chain and per-transition approval checks are unchanged; the source digest is still checked by `authorize()` | `Qa3316BatchDHeadCustodyTest` 13/13, 137 assertions (synthetic ownership metadata: separate-owner acceptance; same-UID/root/unconfigured, runner-owned, foreign-owned, ancestor-owned, writable, ACL-writable, symlinked, hard-linked, swapped and unapproved-head refusals); `Qa3316BatchDArmingTest` 14/14, 156; `batch-d-runner-source.test.mjs` 11/11 (wrapper custody contract) | The owner account and directory do not exist; until they do, no armed run can pass custody. Root can still alter the journal; detection relies on the owner's independent digest copy (C-3) | **[PENDING REVIEW]** | `Q-10`; D-1 |
| **V2-02** No successful-case witness collection and verification; a clean case could never be closed | **[PREPARED-DISABLED]** `scripts/qa/qa3316-batch-d-witness.php` (`Qa3316BatchDWitness`). `collect()`: a separate read-only witness session, refused in the runner context, bound to the exact result, witness handoff (by bytes), source digest, ledger head and D-3 baseline receipt. It records witness identity and exact grants, open runner sessions, tables, migrations and per-row ledger digests read twice. `observe()`: after the admin's revoke, no runner session and no runner row in seven privilege tables. Every collection returns a document: `incomplete` (named failed step) and `mismatch` (findings) are preserved and never verify, and relabelling is caught because findings are recomputed from the data. `witnessedState()` allows `ran` → `witnessed` only on verified evidence. `terminalState()` now needs an observation for **every** terminal state, and for a clean run verified evidence as well; the receipt alone closes nothing. A failed case still ends `failed-revoked` without evidence, and interrupted-case recovery is unchanged. Read-only allowlist refuses `KILL`, `SET`, `INTO`, locks and `authentication_string`. `connect()` refuses; no entry point | `Qa3316BatchDWitnessTest` 7/7, 131 assertions (synthetic query function; no database); `Qa3316BatchDLifecycleTest` 5/5, 54 (a receipt alone now refuses for a failed case too); `batch-d-runner-source.test.mjs` (the runner never collects or claims evidence; witness entry point exits 2) | Never run against MySQL; privilege-table and `PROCESSLIST` semantics are from documentation, not measurement. Static global privileges in `mysql.user` are not observed (deliberately, to avoid password hashes); the owner receipt's `SHOW GRANTS` covers them. Durable write-once preservation of the documents is **not implemented**. `PROCESS` and the `mysql` table grants are new privileges (Q-14) | **[PENDING REVIEW]** | `Q-14`; D-3, D-4 and a separate witness window |
| **V2-03** Batch D execution documentation outdated | **[IMPLEMENTED]** `docs/phase8-10-batch-d-retarget-plan.md` revision 3 §0 is now authoritative: responsibilities (owner, bootstrap admin, D-3 bootstrap, runner, witness), a nine-step per-case sequence, and status of each piece. §3's "witness keeps SELECT on every schema", §4's runner-baseline rows, §5 "not written yet" and §7 steps 5.2/5.4 are labelled superseded. Also updated: the custody procedure (revision 2: ownership, modes, owner-account append), and the authorization request (corrected prerequisites) | Documentation review only | The witness grant on each case schema is now revoked after the terminal state (plan §0.2 step 8); evidence review relies on preserved documents | **[PENDING REVIEW]** | None (documentation) |

The `failed-revoked` path now requires an independent observation. That makes the failed-case
revocation stricter than it was at `9a1848e`. Recovery and the transition table are unchanged.

*End of §14. Independent review: NOT STARTED. Execution: NOT AUTHORIZED. Phase 8.10: PENDING.
Phase 9: NOT STARTED.*

## 15. Bundle-v3 review findings (V3-01, V3-02, 12 November 2026)

The independent source review of `uim-security-review-bundle-v3-8fdd080.zip` raised two
actionable findings. Preparation only, on top of `8fdd080`; status vocabulary as §12.1. Nothing
was armed, executed, connected or applied. **No live observation exists; every "verified"
below describes what the contract checks on synthetic input, not a measurement of MySQL.**

| Finding ID | Correction | Test evidence | Remaining risk | Independent-review status | Owner authorization required |
|---|---|---|---|---|---|
| **V3-01** The witness's seven privilege tables do not cover every source of effective privilege (global, proxy) | **[PREPARED-DISABLED]** The contract no longer treats the seven tables as sufficient, and the witness is granted **no** additional system-table access. `Qa3316BatchDWitness::PRIVILEGE_SOURCES` lists every privilege source for the runner on MySQL 8.0 and what observes it. The authoritative evidence is `probeRunner()`: one new connection as the runner account after the revoke (the existing V-7 / F2-06 procedure), where the server reports the account's own state. `SHOW GRANTS FOR CURRENT_USER()` must be exactly `USAGE`, so any global static, dynamic, schema, table, column, routine, role or proxy grant refuses; `CURRENT_ROLE()` must be `NONE`; `@@proxy_user` null; `@@GLOBAL.mandatory_roles` empty; `partial_revokes` 0; no non-system schema visible. A probe that is not the runner account on the pinned server, or whose statements fail, is `incomplete` and never verifies (fail-closed). `observe()` binds the probe by hash and must come after it, so the zero session count also shows the probe session ended. `terminalState()` requires receipt + probe + observation for both `revoked` and `failed-revoked`. Two sources are declared `NOT OBSERVED` and copied into every observation's `not_verified`: runner-named accounts on other hosts, and accounts allowed to proxy as the runner. No session is ever killed | `Qa3316BatchDWitnessTest` 11/11, 316 assertions: 9 kinds of remaining grant (global static, dynamic, schema, table, routine, role, proxy, grant option), active role, mandatory role, proxied session, partial revokes and visible schema each refuse and cannot be relabelled; wrong account/host/server/version, failed statements and empty `SHOW GRANTS` are incomplete; a pre-revoke probe, a missing probe, and a clean seven-table observation bound to a dirty probe all refuse. `batch-d-runner-source.test.mjs` 11/11 (no wider `mysql` access; runner never probes) | **NOT VERIFIED live.** What `SHOW GRANTS` prints for mandatory roles and after a schema revoke on 8.0.45 is from documentation, not measurement. The claim is scoped to the matched account `uim_qa3316_batchd@%`; other-host accounts and inbound proxy rely on the admin's V-2/V-3 listing. The probe needs the runner credential, so it is an owner act | **[PENDING REVIEW]** | Each D-3 window (the probe is a runner-account login); V-2, V-3, V-7 |
| **V3-02** Two matching snapshots show consistency during collection only; they prove neither pre-collection integrity nor completeness | **[PREPARED-DISABLED]** Evidence format v2 is bound to the exact case, attempt, schema, run UUID, source digest, ledger head, result, handoff, **baseline receipt (by hash)** and event contract (by hash). It records three separate claims, recomputed on verification so a label cannot be upgraded. (1) `collection_consistency`: two reads identical. (2) `baseline_integrity`: `ledgerExtension()` requires the trusted baseline rows to be present, unaltered and in order, with every other row after them; a Batch D baseline is audit-empty by contract (`audit_rows = 0`), so every post-run row is classed as generated by the case. (3) `event_completeness`: `VERIFIED AGAINST CONTRACT` only when an owner-approved event contract bound to the case, attempt, schema and source digest matches the generated rows' `(action, outcome)` counts exactly (`closed` forbids other pairs); otherwise **`NOT VERIFIED`**. `generated_row_integrity` and `immutable_storage` are always `NOT VERIFIED`. The witness now reads each row's `action`, `outcome` and `phase` alongside its digest, and nothing else from the row | Same suite: valid append-only extensions; altered, missing, truncated, inserted, swapped and re-keyed baseline rows; missing, excess and unexpected events; contracts for another case, attempt, schema or source; a contract withheld, swapped or added after collection; claims that cannot be relabelled; a deleted generated row passes without a contract (`NOT VERIFIED`) and refuses with one | Rows the case wrote can be altered or removed before collection without detection unless a contract exists; the statement boundary and the ended runner session reduce, but do not close, this. **No event contract exists for any of the 51 cases** (Q-15). The baseline is the owner's D-3 statement, not an independent pre-run snapshot. Storage is not immutable | **[PENDING REVIEW]** | `Q-15`; D-3 |

**Naming correction.** "D-4 receipt" in the lifecycle source, the custody procedure and the
retarget plan means the per-case revocation receipt inside a D-3 case window. The §9 form's
D-4 (controlled disposal) is a different step. The plan now says so.

**Step-5 check.** No other concrete defect was demonstrated in the affected code by source,
tests or documents. Offline preparation for an independently reviewable Batch A/D workflow is
complete; what remains is review, owner decisions, live verification and manual UAT (§15.1).

### 15.1 What remains, by kind

- **Independent review:** §12 … §15 and the 31 checklist items.
- **Owner decisions:** Q-1 … Q-15 (§8.1).
- **Live verification, never performed (authorization blockers, not implementation gaps):**
  - Batch A: A-1 read-only pre-checks with V-1 … V-6; A-2 … A-8 in order, including the
    witness/runner fingerprint parity check at A-5 (V-8).
  - Batch D: D-0, D-1, D-2; per case in D-3: V-5/V-6 pre-check, grant, baseline receipt,
    one case, witness `collect()`, session check, revoke, runner probe (V-7), witness
    `observe()`; then D-4 disposal.
  - First-use measurements: how MySQL 8.0.45 prints `SHOW GRANTS` after the revoke and with
    mandatory roles; whether the witness's `PROCESS` and table grants return the expected
    rows; revoke timing on open sessions (R-7).
- **Manual UAT:** the manual accessibility checklist, all items NOT VERIFIED.

*End of §15. Independent review: NOT STARTED. Execution: NOT AUTHORIZED. Phase 8.10: PENDING.
Phase 9: NOT STARTED.*

*End of revision 4. Independent review: NOT STARTED. Execution: NOT AUTHORIZED. Phase 8.10:
PENDING. Phase 8.9: COMPLETE.*
