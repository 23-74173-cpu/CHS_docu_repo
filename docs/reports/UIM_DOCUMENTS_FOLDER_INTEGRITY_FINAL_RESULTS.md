# UIM — Documents Folder Integrity and Legacy Migration Final Results

**Assessment date:** 2026-10-30
**Scope:** Verify and (minimally) correct database-level folder uniqueness, reconcile legacy
personal-folder migration evidence on a representative isolated rehearsal, and run the focused
regression battery. No Documents Workspace redesign, commits, pushes, deployments,
shared/production database access, policy changes, or UAT guard bypass was performed.

---

## R0 — Repository and Environment

- Repository `/home/joed/docu_repo`, branch `main`, HEAD `a6260474b660dd3948809b3047f61b2c24732f91` (unchanged all session).
- Session-start worktree carried **73** modified/untracked entries; every pre-existing edit was preserved (baseline list saved outside the repo at `/tmp/opencode/uim-folder-integrity-git-baseline.txt`). Final count **77** entries, the delta being this session's files: new migration `2026_10_30_001000_enforce_folder_sibling_uniqueness.php`, this report, and `docs_dev/task_plan.md`/`findings.md`/`progress.md` updates plus two maintenance-doc bullets (`AGENTS.md`, `docs/agents/security-and-gotchas.md`). No reset, stash, checkout, commit, or push.
- Isolated MySQL for all verification: container `uim-mysql-personal-folder-fresh`
  (ID `dc17d3d1c1d4cce77ba44c413a27307891bc0330bc04e43388bf78d45dec474b`, image `mysql:8.0`,
  MySQL server `8.0.45`, loopback-only `127.0.0.1:3311`, dedicated volume). Credentials live in
  the private `/tmp/opencode/uim-mysql-verification/` area only.
  - `test_uim_personal_folder_fresh` — prior-session evidence; untouched today.
  - `uim_legacy_rehearsal_20261030` — prior-session smoke schema; untouched today.
  - `uim_folder_legacy_pre_20261030` — **representative rehearsal schema** (this session; details R4).
  - `test_uim_folder_integrity_20261030` — name-allowlisted disposable schema for the test battery (R5/R6).
  - `uim_folder_acceptance_20261030` — probe/scratch schema; **reset mid-session** to a deterministic
    post-migration state (50 recorded migrations, 11 provisioned roots, single sibling index) after
    generated-column experiments contaminated it. The reset touched only this session-owned,
    migration-generated schema; no user data existed in it.
- The earlier diagnostic container on `127.0.0.1:3310` remains untouched. No shared, production, or staging database was accessed.

## R1 — Unique-Index Root Cause

Pre-correction `folders` schema (verified via `SHOW CREATE TABLE` on the isolated instance):

```
UNIQUE KEY folders_sibling_owner_unique
  (scope, committee_key, root_owner_key, parent_id, name_normalized)
```

`committee_key`, `root_owner_key`, and `parent_id` are all nullable. MySQL treats NULL as distinct in
unique indexes, so **any row containing at least one NULL in the tuple escapes enforcement**. All four
bypass vectors were reproduced before the fix (the pre-fix tests asserted duplicate counts of 2):

| Reproduced bypass | NULL components |
|---|---|
| Duplicate **personal roots** for one owner | `committee_key`, `parent_id` |
| Duplicate **personal children** under one parent | `committee_key` |
| Duplicate rows with a **null root owner key** | `root_owner_key` |
| Duplicate **committee / shared roots** | `parent_id` (also `committee_key` for shared) |

Failed constructions (each verified on MySQL 8.0.45 before abandoning):

1. Simply making `root_owner_key` NOT NULL — leaves the other three vectors open.
2. A **stored** generated column on `folders` alongside the self-referencing
   `folders_parent_id_foreign` → `ERROR 1215` (engine restriction, reproduced repeatedly).
3. Functional/generated index expression embedding `archived_at` **and** other indexed parts →
   `ERROR 3102` (functional-index limitation).

## R2 — Enforcement Design

Alternatives considered:

| Option | Verdict | Reason |
|---|---|---|
| Composite non-null sentinel columns (materialize `IFNULL(...)` values) | Rejected | Requires NOT NULL restructure / duplicate state; heavier, riskier than the defect itself |
| Two scope-specific unique indexes (roots vs children) | Rejected | Cannot express "root" inside a plain index without an extra column; collapses back into the generated-column problem |
| Stored generated key + unique index | Rejected | Error 1215 with the existing self-referencing FK |
| Triggers maintaining a key | Rejected | Invisible schema drift, update-order pitfalls, harder to prove/test |
| **Virtual generated `sibling_key` + unique index** | **Selected** | Works with the self-FK on 8.0.45; keeps FKs unchanged; covers all four vectors; smallest additive change |

Selected design (migration `2026_10_30_001000_enforce_folder_sibling_uniqueness.php`):

- Virtual generated column `sibling_key CHAR(64) ascii_bin NULL` =
  `SHA2(CONCAT_WS(CHAR(31), scope, COALESCE(committee_key,''), COALESCE(root_owner_key,0),
  COALESCE(parent_id,0), name_normalized), 256)` when `archived_at IS NULL`, otherwise `NULL`.
- `UNIQUE KEY folders_sibling_key_unique (sibling_key)`; drops the broken nullable composite.
- Active rows only: archived folders are exempt (NULL key) by design — archived names may be reused,
  which is the behavior the product rules (move/archive/restore) already assume; two **live**
  same-name siblings remain impossible everywhere (roots, committee children, shared children,
  personal trees).
- Disclosed trade-off: SHA-256 collision is theoretically possible (~2⁻²⁵⁶; negligible at any
  realistic folder count) — unlike a plain composite key, which is exact. The virtual-only approach is
  a hard MySQL engine constraint on this table, not a styling choice.

## R3 — Migration Changes

Exact forward changes (server-rehearsed on three isolated schemas):

1. Add virtual `sibling_key` (expression above) and unique index `folders_sibling_key_unique`.
2. Drop `folders_sibling_owner_unique` (the nullable composite).
- No other index, FK, or table change; `folders_parent_id_foreign` (self-referencing, CASCADE) and
  `folders_owner_id_foreign` are untouched and verified present post-migration.
- `down()` honestly reverses: drop the new unique index and column, recreate the old composite key
  (verified by an actual rollback → forward round-trip on `test_uim_folder_integrity_20261030`).
- Applied-migration immutability respected: the earlier `2026_10_30_000832` migration file was **not**
  edited. A pre-existing defect in **its** `down()` was encountered on the isolated acceptance schema —
  `ERROR 1553 ... Cannot drop index 'folders_owner_scope_archive_index': needed in a foreign key
  constraint` — and is recorded here; it affects rollback only, not forward migration. The schema
  where this surfaced was later reset (R0) for a clean deterministic state; the defect stands as an
  input to release planning (forward-only rollout; do not roll back `000832`).
- **Compatibility for existing rows:** legacy committee/shared rows carry `root_owner_key = 0`
  (backfilled by `000832`); the rehearsal fixture exercised exactly that path and completed cleanly.
- **Service alignment (small, justified changes in `app/Services/FolderService.php`):**
  - `assertUniqueSibling()` now considers active siblings only (`whereNull('archived_at')`), matching
    the DB contract — previously the pre-check counted archived rows and contradicted the
    archived-name-reuse behavior the product depends on.
  - `restore()` pre-checks for an active same-name sibling and raises `ValidationException` ("Another
    active folder with the same name must be renamed first.") instead of letting the update hit the
    raw 1062. Clean restores are unaffected (`FolderDmsTest` archive/restore suite passes).

## R4 — Legacy Fixture Reconciliation

Previous reports correctly claimed **no representative reconciliation** had been done; the earlier
`legacy-rehearsal.php` was a narrow smoke script (manual `up()` calls, not Laravel-recorded, minimal
fixtures). This session performed the real rehearsal:

- Schema `uim_folder_legacy_pre_20261030`: all **48 pre-personal migrations** applied and recorded by
  Laravel via explicit ordered `--path` groups (no manual `up()`).
- **Synthetic representative fixtures** inserted at the pre-personal boundary (ids and rows below;
  full snapshots at `/tmp/opencode/uim-folder-integrity/pre-migration-snapshot.tsv` and
  `post-migration-snapshot.tsv`):
  - Users 9 (cfim member), 10 (chear member), with 2 active `user_committee_assignments`.
  - Folders: committee root → "Legacy Year" (28) → "Legacy Minutes" (29) (3 levels), Council Shared
    child "Legacy Council Policies" (30), archived "Legacy Archived" (31) + 11 provisioned roots.
  - Documents 13 (cfim, folder 29), 14 (cfim, folder 31, soft-deleted/archived with
    `archive_reason`), 15 (chear, folder 2) — all `approved`.
  - Versions 7/8/9 (one per document, approved, with `stored_path`, sizes, SHA-256).
  - Shares: active (expires future) and expired (expires past), `source='admin'`, version-linked.
  - Status history + activity rows for document 13.
- Then `2026_10_30_000832` and `2026_10_30_001000` were applied **forward through Laravel's normal
  migrator** (recorded in `migrations`).
- **Before/after:** identical counts (2 users, 15 folders incl. the 4 legacy rows, 3 documents, 3
  versions, 2 shares, 1 history, 1 activity, 2 assignments), identical folder IDs/parents/depths/
  archived metadata, identical `documents.folder_id` pointers, identical ownership scopes,
  approval/status, hashes (`9ce33481…`, `bc1fee86…`, `811ea997…`), `stored_path`s, share expiry and
  version links. `root_owner_key` correctly 0 for all legacy rows; `folder_placements` created.
- **Binary-bytes limitation (explicit):** the rehearsal uses synthetic payloads whose SHA-256 are
  recorded at `/tmp/opencode/uim-folder-integrity/legacy-fixture-bytes/`, but database migrations
  read/write no file storage. Byte-level equality is verified only as far as unchanged
  `stored_path`/`hash`/`size` metadata proves; no on-disk byte comparison exists or is claimed.

## R5 — Folder Integrity Tests

- **Model/service level (`PersonalFolderTest`, 19 tests / 86 assertions, 19/19 passing):**
  duplicate personal roots REJECTED by DB despite null committee/parent; duplicate personal children
  REJECTED despite null committee; duplicate committee root, committee child, and shared child
  REJECTED; same name ACROSS personal trees, committee root, and shared root ALLOWED; archived
  sibling allows same-name creation (active rows only); restoring from an equivalent un-archive state
  against an active same-name sibling REJECTED; service restore validates the conflict
  (`ValidationException`); missing parent FK rejection; depth limits; owner-scoped routes;
  placement lifecycle and account-deletion cascades (unchanged).
- **Raw-SQL probes on the representative rehearsal schema** (all transactional, all rolled back;
  fixture counts verified unchanged afterward: 15 folders / 3 docs / 3 versions / 2 shares):
  1. Duplicate personal root → `1062 ... Duplicate entry '4364849c…' for key 'folders.folders_sibling_key_unique'`
  2. Duplicate personal child → `1062 '77f070c3…'`
  3. Verbatim copy of provisioned cfim root (id 1) → `1062 '39b73e8d…'` (matches that root's exact key)
  4. Duplicate committee child → `1062 'ca045691…'`
  5. Duplicate shared child under Council Shared → `1062 'c076de67…'`
  6. Un-archive of a folder while an active same-name sibling exists → `1062 'e6b2e82f…'`
  Positives: two personal trees sharing the root name inserted cleanly; same normalized label as a
  committee child, a shared child, and in two personal trees simultaneously (15 → 19 rows inside the
  transaction → exactly 15 after rollback).
- **Concurrency (genuine two-process race, disposable schema):** two parallel PHP processes called
  `FolderService::create(...)` with the identical name under one committee parent. Worker A created
  the folder; worker B was rejected with `ValidationException` ("A folder with that name already
  exists here."). Final invariant: exactly **1** active row. Mechanism verified: parent-row
  `lockForUpdate()` serializes the contenders, the sibling pre-check re-evaluates after the lock
  releases, and the DB unique index is the backstop; `personalRootFor()` additionally holds a named
  `GET_LOCK`. (Race artifact files under `/tmp/opencode/uim-folder-integrity/`; a disposable test row
  remains in that schema only.)
- **Moves/archives/permissions:** covered by the unmodified `FolderDmsTest` contract suite (R6), plus
  the archive/restore tests above.

## R6 — Full Focused Regression

Environment: disposable allowlisted schema `test_uim_folder_integrity_20261030` (pattern-guarded
`UIM_TEST_DISPOSABLE_DB`), MySQL 8.0.45 instance above.

```
php artisan test --env=testing tests/Feature/PersonalFolderTest.php \
  tests/Feature/FolderDmsTest.php tests/Feature/PhaseFourVersioningTest.php \
  tests/Feature/PhaseFiveSearchTasksTest.php tests/Feature/PhaseSixExportTest.php \
  tests/Feature/DocumentFulfillmentTest.php tests/Feature/CommitteeRequestsTest.php \
  tests/Feature/RequestsTest.php tests/Feature/DocumentWorkflowTest.php
```

Command verified repeated with env `UIM_TEST_DISPOSABLE_DB=DB SCHEMA`, `DB_HOST=127.0.0.1,
DB_PORT=3311`. Result:

- **154 tests, 154 passed, 0 failed, 0 errors, 0 skipped, 1155 assertions** (~58 s).
- `PersonalFolderTest` re-verified **19/19 (86 assertions)** immediately after a `down()`/forward
  round-trip of the new migration (proves the `down()` honesty and post-rollback enforcement).
- `php -l` clean on `FolderService.php`, `PersonalFolderTest.php`, and the new migration;
  `vendor/bin/pint --dirty` re-formatted the three changed PHP files into project style;
  `git diff --check` clean.
- `UatAuthorizationTest` remains **unverified** (its guard requires the `chs_uim_test` harness; 0
  bypass attempted, per policy). It must be rerun inside the UAT harness before release.

## R7 — Security and Storage Preservation

- Foreign keys preserved and re-verified post-migration: `folders_parent_id_foreign` (self-ref,
  CASCADE, unchanged shape), `folders_owner_id_foreign` (users, CASCADE),
  `folders_created_by_foreign` / `folders_archived_by_foreign` (SET NULL).
- No RBAC/authorization change: `FolderPolicy` and `FolderAccess` are untouched this session;
  policy gates still run **before** any write in create/rename/move/archive/restore; the only
  behavioral corrections are the active-only sibling pre-check (create/rename/move paths) and the
  new restore-conflict validation — both fail closed.
- Documents data path untouched: no `documents`, `document_versions`, `document_shares`,
  `folder_grants`, or `folder_placements` schema change; rehearsal proved shares (active/expired),
  versions, hashes, approval metadata, `documents.folder_id` pointers and activity rows survive the
  migration unchanged; private `documents` storage and policy-checked streaming are untouched code.
- Retention/account-deletion semantics unchanged (placements cascade with the owner's personal tree;
  canonical documents always survive owner deletion — covered by unchanged tests).
- **Credential-hygiene incident (disclosed):** one failed multi-word shell variable expansion echoed
  the disposable container's app-user password into session logs. The value lives only in a private
  `/tmp` store and never entered the repo, configs, or this report. Recommendation: rotate/discard the
  disposable container credential before any further reuse of that container for credentials-bearing
  work.

## R8 — Remaining Client Decisions

Prerequisites unchanged from `qa-audit/document-workspace-readiness/OPEN_DECISIONS.md`
(personal-placement feature acceptance; workspace sidebar suppression; "My Documents" label
semantics; pins/favorites; Properties visibility of historical shares; individual sharing outside the
executive-admin flow; bulk actions; Council Shared governance; navigation same-tab behavior; retention
semantics for archive/delete; account-placement retention). New decisions this session adds:

1. **Archived personal folders cannot currently be restored** — `FolderAccess::canManage()` denies
   management of archived personal folders, so `FolderService::restore()/HTTP restore 404s for the
   owner. Decide: may owners restore their own archived personal folders (recommended: yes, via an
   owner-only restore allowance) or should archived personal trees be terminal until delete?
2. **Confirm the active-name contract:** same-name creation while a sibling is archived is allowed;
   restoring against a live same-name sibling returns a validation message (copy approved?
   "Another active folder with the same name must be renamed first.").
3. **Accept the virtual SHA-256 `sibling_key` mechanism** for production rollout (virtual generated
   column is a hard engine requirement with the existing self-FK on MySQL 8.0.45; hash collision
   theoretically possible, assessed negligible).
4. **Acknowledge the pre-existing `000832` `down()` rollback defect** (forward-only deployment;
   attempted rollback of that single migration fails with 1553 and must not be retried).

## R9 — Final Verdict

**CONDITIONAL GO — technical folder/database prerequisites are verified.**

- Database-level folder uniqueness is enforced and proven against every previously exploitable NULL
  vector (model-level tests + raw-SQL 1062 probes + a real concurrency race).
- Representative legacy migration compatibility is verified on synthetic fixtures spanning archived
  folders/documents, approved versions, active/expired grants, committee/personal/shared scoping; all
  record-level invariants preserved (hashes/paths/status/expiry), with the explicitly disclosed
  limitation that binary bytes cannot be verified by a schema migration.
- Focused regression: 154/154 passing (1155 assertions), plus 19/19 post-rollback re-check; no skips
  beyond the two by-design GD-image skips observed in the prior full-suite history (not part of these
  suites; 0 skips in this battery).
- Conditions: the R8 decisions (especially the archived-personal-restore policy) must be obtained
  before release readiness; product/release no-go gates from the prior acceptance report remain until
  the broader product decisions are made.

## R10 — Next Recommended Milestone

**Proceed to the Documents Workspace design implementation.** Backend folder/database integrity,
which previously blocked that milestone, is now verified. Recommended rollback-free path:

1. Land `2026_10_30_001000` in the next deploy; do not roll back `000832` (1553 defect) — treat the
   chain as forward-only.
2. Obtain the four R8 decisions before finalizing workspace interactions that surface archive/restore
   and Properties.
3. After any further folder-scoped change, rerun `PersonalFolderTest` + `FolderDmsTest` (and the other
   seven suites at release); rerun `UatAuthorizationTest` inside the UAT harness (no bypass) before
   release sign-off.
