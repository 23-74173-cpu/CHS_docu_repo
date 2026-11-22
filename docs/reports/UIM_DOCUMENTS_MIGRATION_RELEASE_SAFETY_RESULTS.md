# UIM — Migration Release-Safety Review Results

**Assessment date:** 2026-10-30
**Scope:** Pre-Workspace-redesign migration release-safety review: determine whether real development
data exists, inspect the actual development database (read-only), compare it with the synthetic
rehearsal from `UIM_DOCUMENTS_FOLDER_INTEGRITY_FINAL_RESULTS.md`, root-cause and correct the
`2026_10_30_000832` rollback defect (MySQL error 1553), and verify every proposed correction only on
separately confirmed disposable databases. No migration, reset, or write was executed against the
development database. No commits, pushes, deployments, or Workspace-redesign work occurred.

---

## R0 — Repository, Method, and Environments

- Repo `/home/joed/docu_repo`, branch `main`, HEAD `a6260474b660dd3948809b3047f61b2c24732f91` (unchanged).
  Worktree grew only by the new correction migration and this review's notes; all pre-existing changes preserved.
- All development-database inspection ran through the Laravel-Boost MCP `database-query` interface
  **after verifying its identity and read-only enforcement** (R1). All migration execution ran in
  dedicated disposable databases (R5/R6):
  - **New disposable container** `uim-mariadb-release-safety` (image `mariadb:13.0.2` — exact dev
    version, `13.0.2-MariaDB-ubu2604`), loopback-only `127.0.0.1:3312`, private volume,
    credentials in the private `/tmp/opencode/uim-mysql-verification/` store. Schemas:
    `test_uim_release_safety_mariadb` (first full-chain engine proof),
    `test_uim_release_safety_devreplica` (dev-fidelity replica + conversion + battery),
    `test_uim_release_safety_mariadb_final` (final-file two-way matrix).
  - **Existing container** `uim-mysql-personal-folder-fresh` (MySQL 8.0.45, `127.0.0.1:3311`),
    new disposable schemas `test_uim_release_safety_20261030` (1553 repro, left in its
    half-rolled-back state as evidence) and `test_uim_release_safety_fix_20261030` (fixed-file matrix).
  - Prior evidence schemas (`uim_folder_legacy_pre_20261030`, `uim_folder_acceptance_20261030`,
    `test_uim_folder_integrity_20261030`, `test_uim_personal_folder_fresh`, and the port-3310
    diagnostic container) untouched.

## R1 — Inspection Interface Verification (trust, then use)

Before any dev query, the Boost interface was probed with statements whose effect is provably zero:

| Probe | Result |
|---|---|
| `SELECT 1` | Accepted ✓ |
| `UPDATE folders … WHERE id = -999999` (zero-row no-op) | **Rejected pre-protocol:** "Only read-only queries are allowed (SELECT, SHOW, EXPLAIN, DESCRIBE, DESC, WITH … SELECT)" |
| `DO 1` | Rejected ✓ |
| `SET @probe_var = 42` | Rejected ✓ |
| `EXPLAIN UPDATE …` | Rejected — write-shaped payload sniffing (stricter than its own docs) |
| `SELECT @probe_var` (next call) | Returned `NULL` — no persistent pooled session/state leaks |

Connection identity confirmed each run: `DATABASE()=chs_uim`, `CURRENT_USER()=chs_app@localhost`,
port 3306 — a **MariaDB 13.0.2** server (reported version string `13.0.2-MariaDB`), despite
`application-info` claiming `database_engine: mysql`. The engine-flavor divergence became a primary
finding (R4). `SELECT @@sql_mode` on dev: `ONLY_FULL_GROUP_BY, STRICT_TRANS_TABLES, …` (strict —
relevant to R4's error-1906 proof).

## R2 — Real Development Data Exists (and is Healthy)

Dev `chs_uim` is a genuinely populated development database, last active within the review window:

- **Users:** 19 (13 members, 6 admins), 12 active committee assignments.
- **Documents:** 9 (7 approved, 1 pending_review, 1 draft) with 9 versions, 3 shares, 39 activities,
  16 status histories; 2 committee requests; 4 guest requests.
- **Folders:** 11 rows, all active roots: `cfim`, `chear`, `cads` + **7 `demo-*` committee rows**
  (demo-labeled names) + 1 Council Shared root. Every row: `owner_id NULL`, `root_owner_key = 0`,
  `parent_id NULL`, none archived. **No personal-scope rows, no children, no placements, no grants,
  no folder activity.**
- **Referential health:** zero orphan `documents.folder_id` pointers, zero orphan document versions,
  FK delete rules: parent→CASCADE, owner→CASCADE (post-`000832` shape), created_by/archived_by→SET NULL.
- **Session:** `sessions` table empty.

Answer to review question 1: **yes — real development data exists and must be preserved.** Nothing in
this review or its corrections touches it.

## R3 — Dev Migration History vs the Pending Chain

- `migrations`: 49 rows, max batch 20. **`2026_10_30_000832_add_personal_ownership…` APPLIED (batch 20).**
  **`2026_10_30_001000_enforce_folder_sibling_uniqueness` NOT applied.**
- Pending migrations on dev: `2026_10_30_000900_normalize_root_owner_key_column` (new, R6) and
  `2026_10_30_001000` — timestamp order enforces `000900 → 001000`.
- **Collision probe** (exact `001000` key expression, dev data): SHA-256 over
  `(scope, COALESCE(committee_key,''), COALESCE(root_owner_key,0), COALESCE(parent_id,0), name_normalized)`
  among active rows → **0 colliding groups / 0 affected rows** (and also 0 on the full non-partial
  table). The pending uniqueness migration **will apply cleanly to dev's data**.

## R4 — Fidelity Findings: the Dev Database is Not What the Repo Assumes

`SHOW CREATE TABLE folders` (dev) vs the worktree's untracked `000832` file revealed a **two-variant
applied-vs-repo divergence**:

- **Applied on dev (batch 20):** `root_owner_key bigint(20) unsigned GENERATED ALWAYS AS
  (coalesce(parent_id, owner_id, 0)) STORED` — committee/shared roots resolve 0, personal keys resolve
  `owner_id`, children resolve `parent_id`.
- **Worktree `000832` (untracked, run by all my disposables):** plain nullable
  `unsignedBigInteger('root_owner_key')` + one-time backfill to 0 — deliberately reworked after the
  MySQL 8.0.45 errno-1215 finding (stored generated column + self-referencing `folders_parent_id_foreign`).
  The file's own comment documents that motivation.

Verified consequences of that divergence:

1. **RISK-1 (hard, exists on dev today): inserts fail.** `Folder::create()` always writes
   `root_owner_key` explicitly (personal provisioning `FolderService.php:55`, create
   `:96`, provisioner `FolderProvisioner.php:49,72`). Under dev's strict `sql_mode` on a STORED
   GENERATED column this rejects with **error 1906** ("The value specified for generated column
   'root_owner_key' has been ignored"), surfaced as `QueryException`. Empirically proven on the
   dev-shaped replica: `FolderService::personalRootFor($user)` → `QueryException HY000 1906`.
   **Every folder write path is broken against the applied dev shape.** (In non-strict mode MariaDB
   would silently *ignore* the supplied value — still a correctness trap; dev is strict.)
2. **RISK-2 (proven non-issue): pending 001000 over the applied shape.** A byte-shape-matched replica
   (R5 environment) reproduced dev's `SHOW CREATE TABLE folders` exactly and ran the full 50-migration
   chain including 001000 — the virtual `sibling_key` references the STORED `root_owner_key`
   successfully on MariaDB 13.0.2. Roll-forward compatibility is engine-proven, not just assumed.
3. **RISK-3 (known, pending-fix):** the NULL-discriminating composite
   `folders_sibling_owner_unique` is still live on dev (verified index present), so all previously
   reproduced NULL-bypass vectors are exploitable until 001000 deploys. My rebuild collision probe
   showed none of them are currently exploited by existing rows.

Comparison with the rehearsal: the synthetic rehearsal covered strictly superset row shapes
(children, depth 3, archived rows, personal trees, soft-deleted/archived documents, active+expired
shares, status history); dev's current rows are a subset (roots only) and every dev invariant the
rehearsal checked is already satisfied. No rehearsal-covered scenario is contradicted by dev data;
the delta is the write-path blocker (RISK-1), which no fixture rehearsal could have caught because
it appears only on the applied 000832 variant.

## R5 — `000832` `down()` Defect (Error 1553): Root Cause, Fix, Proof

**Root cause (reproduced verbatim):** `down()` drops
`folders_owner_scope_archive_index (owner_id, scope, archived_at)` while
`folders_owner_id_foreign` still exists, and no other index reaches `owner_id`:
`SQLSTATE[HY000]: General error: 1553 Cannot drop index 'folders_owner_scope_archive_index': needed in
a foreign key constraint` (reproduced on MySQL 8.0.45 disposable `test_uim_release_safety_20261030`;
the schema is preserved mid-rollback as evidence).

**Smallest correction (down() only; up() byte-identical — diff-verified):** drop the constrained
owner column (`dropConstrainedForeignId('owner_id')` — FK + column together) **before** the index
drop; then the composite/index/column drops and the parent-FK restrict restore + `folders_sibling_unique`
reconstruction run unchanged. The file is untracked and never committed; dev's recorded batch row and
roll-forward behavior are unaffected; the applied-migration immutability rule is respected
(no up() change, demonstrated compatibility, no history falsification).

**Corrective migration `2026_10_30_000900_normalize_root_owner_key_column.php` (R6 dependency).**
Verification matrix (all on disposable DBs; exact dev engine version for the flavor-critical runs):

| Scenario | Engine | Result |
|---|---|---|
| Full chain forward + rollback `--step=3` + forward (fixed files) | MySQL 8.0.45 `test_uim_release_safety_fix_20261030` | All three migrations down cleanly (001000, 000900 no-op, **000832: 1553 GONE**), forward re-applies; final shape plain `owner_id` / plain `root_owner_key` / VIRTUAL `sibling_key` ✓ |
| Same matrix | MariaDB 13.0.2 `test_uim_release_safety_mariadb_final` | Same ✓ |
| Dev-replica build: swapped-applied 000832 chain incl. 001000 | MariaDB 13.0.2 `test_uim_release_safety_devreplica` | Full chain success; `SHOW CREATE` byte-matches dev (STORED root_owner_key + VIRTUAL sibling_key referencing it) ✓ (RISK-2) |
| Service insert probe on applied shape (pre-fix) | MariaDB 13.0.2 replica | `QueryException 1906` — reproduced (RISK-1) |
| 000900 conversion on dev replica → probe re-run | MariaDB 13.0.2 | Probe **created** personal root ✓ |
| PersonalFolderTest + FolderDmsTest on converted dev replica | MariaDB 13.0.2 | **43/43 tests, 294 assertions passed** ✓ |
| PersonalFolderTest + FolderDmsTest on final-files MySQL schema | MySQL 8.0.45 | **43/43 tests, 294 assertions passed** ✓ |
| 000900 `down()` fidelity (`rollback --step=2`: 001000 then 000900) | MariaDB 13.0.2 | Restores `root_owner_key` as **STORED GENERATED** (EXTRA re-verified), consumes marker; forward re-migration re-converts ✓ |
| Backfill sanity on converted replica | MariaDB 13.0.2 | All 11 rows `root_owner_key = 0` (committee/shared semantics) ✓ |

## R6 — Correction Design Summary

Three files constitute the corrected, verified chain (all untracked; no history conflicts):

1. `database/migrations/2026_10_30_000832_…php` — up() untouched; **down() reorder fix** (eliminates 1553).
2. `database/migrations/2026_10_30_000900_normalize_root_owner_key_column.php` (new) — detects
   `root_owner_key` EXTRA in `information_schema`; generated (dev-style) → drop composite unique →
   drop generated column → add plain column → backfill by tree-root inheritance
   (`COALESCE(owner_id, 0)` at the root, inherited downward — exactly the runtime contract the
   services write) → recreate composite; plain environment → no-op. Creates a tiny empty marker
   table (`migration_000900_root_owner_key_conversion`) **only** when a conversion happened, so
   `down()` faithfully re-creates the stored-generated column only where one existed, and no-ops
   elsewhere. Guarded both directions: refuses to run while `sibling_key` exists (ordering
   precondition; timestamps enforce 000900 < 001000 anyway).
3. `database/migrations/2026_10_30_001000_…php` — unchanged from the verified acceptance work.

Deployment effect on dev (when authorized): `000900` converts the applied column in ~ms and
backfills (all 11 current rows → 0, values identical to their stored-generated values), then
`001000` installs the active-only sibling key over the converted shape. Collision-free (R3), engine-verified (R5),
runtime-verified (R5 battery), fully reversible (the new pair), rollback-safe including the previously broken
000832 step.

## R7 — Security, Storage, and Preservation

- **Zero writes to dev:** after the full review, dev `migrations` still 49 rows / batch 20 and
  `folders` still 11 rows — re-verified via Boost. Only SELECT/SHOW/EXPLAIN probes ever reached it,
  and the enforcement probes proved the tool layer blocks write-shaped statements pre-protocol.
- FK set and delete rules unchanged on dev; all four FKs + the (pre-001000) composite index
  verified present. No policy/authorization code change; the corrections are schema/DDL-only and
  preserve every existing row, hash, stored_path, grant, share, version, and history (fixtures were
  never involved here — corrections were validated on empty replica data and runtime tests built new data).
- Synthetic rehearsal artifact set and prior evidence schemas preserved untouched.
- The temporary file swap used to build the dev replica (`000832` applied-variant reconstruction)
  was restored byte-exact to the worktree content (hash recorded at `/tmp/opencode/uim-mariadb-replica/`);
  the diff vs backup shows the only change is the documented down() reorder.
- `UatAuthorizationTest` remains unverified by design (guarded `chs_uim_test` on the shared server;
  zero bypass attempts); must run inside the UAT harness before release.

## R8 — Remaining Risks / Client Decisions

1. **Deploy authorization:** applying the corrected chain (000900 → 001000 + fixed 000832 file) to
   the dev database requires explicit authorization. Until then,dev's folder write path stays
   blocked (error 1906) — harmless to data, but blocks any folder feature testing on dev.
2. **Version-control reconciliation:** the applied variant's exact file text predates the worktree
   (untracked file, no history). The corrected file set should be committed as the canonical chain;
   stale local clones/other checkouts that still hold only the original stored-variant file must
   catch up before migrating fresh environments.
3. **Engine-flavor records:** dev/test server (port 3306) is **MariaDB 13.0.2**, while AGENTS/project
   docs say "MySQL" and prior engine-limit findings (1215/3102) were MySQL-8-verified. Recommend the
   docs, and future verification containers, state the actual dialect; MySQL-only verification
   cannot catch MariaDB-only failure classes (and vice versa).
4. **Unchanged product gates** (from the prior report and `OPEN_DECISIONS.md`): personal-placement
   feature acceptance, archived-personal-folder restore policy, workspace navigation, retention,
   Council Shared governance, etc. None blocked migration work; all gate release readiness.
5. The 7 `demo-*` folder rows on dev are demo-labeled and config-gated; no migration impact, no
   action required by this review.

## R9 — Verdict

**GO — continuation of Documents Workspace development is safe and unblocked by database work.**

Basis: real dev data exists and is healthy/orphan-free (R2); the pending uniqueness migration
applies cleanly to dev's data and its exact engine variant (R3–R5); the catastrophic-looking
write-path failures on dev are fully root-caused (1906 on the applied variant; 1553 in down()) and
corrected in the working tree with a complete verification matrix on exact-version disposable
replicas (R5); the corrections are additive, data-preserving, fully reversible, and untouched
authorization surface. **Conditions:** the dev-DB deployment of the corrections still requires
explicit client authorization (R8.1) — until it happens, do not roll back or migrate dev manually
—and release readiness remains gated by the standing product decisions and `UatAuthorizationTest`
verification.

## R10 — Recommended Next Steps

1. Present R5/R6 (correction + evidence) to the decision owner for deploy approval. On approval,
   on dev: `php artisan migrate --force` (applies 000900, then 001000 — order enforced), then
   `php artisan migrate:status` + a folder-create smoke test, plus a post-deploy `SHOW CREATE TABLE
   folders` capture to lock the expected fingerprint.
2. Commit the corrected chain files together with this report (repo currently carries them untracked).
3. Fold the "MariaDB 13.0.2 dialect" fact into AGENTS/docs verification guidance (R8.3).
4. Continue Workspace design work; keep the standing conditions from
   `UIM_DOCUMENTS_FOLDER_INTEGRITY_FINAL_RESULTS.md` (R8/R10) in force.
