# UIM — Personal Folder Migration Remediation Results

**Date:** 2026-10-30  
**Scope:** Diagnose and remediate the personal-folder migration failure, then verify the migration and folder regressions on isolated MySQL 8.0.45. No Documents Workspace redesign, commits, pushes, deployments, production/staging access, or shared database resets.

## R0 — Baseline and Environment

- Repository `/home/joed/docu_repo`, branch `main`, baseline HEAD `a6260474b660dd3948809b3047f61b2c24732f91`.
- Existing worktree had 53 entries before this task; it already included broad application, UI, migration, model, and test changes. Those were preserved. Current status has 56 entries, including this report and task research notes; no reset, stash, checkout, commit, or push occurred.
- Original diagnostic container `uim-mysql-verification` (ID `540f5caa649071b6a64c81649f338b5695adb1690927888c89d2c2b0d0397f8e`) remains running on loopback `127.0.0.1:3310`; its schema remains partially migrated and was not reset. The scoped app user could not run `SHOW ENGINE INNODB STATUS` due to missing `PROCESS`; instance root could, but no latest FK error detail was retained after failure.
- Fresh verification container `uim-mysql-personal-folder-fresh` (ID `dc17d3d1c1d4cce77ba44c413a27307891bc0330bc04e43388bf78d45dec474b`), image MySQL 8.0.45, mapped only to `127.0.0.1:3311`, restart disabled, separate anonymous volume and schema `test_uim_personal_folder_fresh`. Container server UUID: `f3ffb8c5-d44e-11f1-85ee-1e3e9c99e301`. Credentials remain private under `/tmp/opencode/uim-mysql-verification/`; none are recorded here.
- No shared, EHR-owned, production, or staging database was accessed.

## R1 — Root Cause

- `php artisan migrate --pretend --path=database/migrations/2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php --env=testing` showed the migration adds/replaces the self-FK, adds `owner_id` and its user FK, then attempts to add stored generated `root_owner_key = COALESCE(parent_id, owner_id, 0)`.
- On MySQL 8.0.45, the combination of a stored generated column and a self-referencing FK in the same table reproducibly fails with error 1215 in this case. Experiments on the isolated original schema and scratch tables confirmed generated columns work without that self-FK and the self-FK works without a generated column; both together fail when establishing the self-FK. `SHOW ENGINE INNODB STATUS` returned no retained latest-FK diagnostic after these failed DDL attempts. The retained partial schema is not treated as a clean test target.
- Root cause: this schema combination is incompatible with the target MySQL 8.0.45 behavior; the exception surfaced inside the migration’s multi-operation `Schema::table` call. It was not a foreign-key integer-width mismatch.

## R2 — Changes Made

- `database/migrations/2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php`: changed `root_owner_key` from generated to a normal nullable unsigned bigint and backfilled existing committee/shared folder records to sentinel `0`. The self-FK and owner-aware unique index remain. `down()` remains as it was; account-deletion and rollback retention semantics were not intentionally changed.
- `app/Models/Folder.php`: made the materialized key fillable.
- `app/Services/FolderService.php`: sets the personal root key to its owner ID and copies the key when creating descendants.
- `app/Services/FolderProvisioner.php`: sets committee/shared roots to sentinel `0`.
- `tests/Feature/PersonalFolderTest.php`: asserts schema availability and personal root/child key values; existing direct-created personal folders specify the key.
- `tests/Feature/PhaseFiveSearchTasksTest.php`: fixtures specify the committee-root sentinel.
- `docs_dev/task_plan.md` and `docs_dev/findings.md` are task tracking notes. The original disposable setup report was not rewritten.
- User authorized retaining the FK and replacing the generated key with a service-maintained materialized key. No authorization/security policy was weakened.

## R3 — Migration Verification

- A new separate loopback-only MySQL 8.0.45 container/schema was created; the original partial schema was preserved.
- **Command:** process-level DB overrides to port 3311/schema `test_uim_personal_folder_fresh`, then `php artisan migrate --force --no-interaction --env=testing`.
- **Result:** all migrations completed, including the formerly failing personal-folder migration (35 tables present).
- Metadata inspection confirmed `folders.root_owner_key` is `BIGINT UNSIGNED`, nullable, not generated; `folders_parent_id_foreign` still references `folders.id`; `folders_owner_id_foreign` references `users.id`; the owner/scope/archive index and `folders_sibling_owner_unique(scope, committee_key, root_owner_key, parent_id, name_normalized)` exist. Existing legacy provisioned rows: 11 total, all 11 have `root_owner_key=0`, none are null.
- A true pre-migration legacy-row data reconciliation was not performed: the fresh migration’s own legacy roots were provisioned in earlier migration steps. This limits proof for arbitrary pre-existing customized folder trees.

## R4 — Personal Folder Tests

- **Command:** `UIM_TEST_DISPOSABLE_DB=test_uim_personal_folder_fresh`, process-level MySQL overrides to port 3311, `php artisan test --compact tests/Feature/PersonalFolderTest.php`.
- **Result:** 11 tests passed, 70 assertions; 0 failures, errors, or skips.

## R5 — Folder DMS Regression

- **Command:** same isolated target, `php artisan test --compact tests/Feature/FolderDmsTest.php`.
- **Result:** 24 tests passed, 208 assertions; 0 failures, errors, or skips.
- `tests/Feature/PhaseFiveSearchTasksTest.php` also passed independently: 4 tests, 36 assertions; 0 failures, errors, or skips.
- **Combined post-format verification:** `PersonalFolderTest.php`, `FolderDmsTest.php`, and `PhaseFiveSearchTasksTest.php`: 39 tests, 314 assertions; all passed, 0 failures/errors/skips.
- These cover owner scoping and negative routes, folder hierarchy/create/move/archive behaviors, same-scope constraints, and folder/document integrity contracts. `UatAuthorizationTest` was attempted but its guard rejected this non-`chs_uim_test` schema (7 setup errors; no bypass attempted); no UAT authorization result is claimed from that suite.

## R6 — Remaining Risks

- The materialized `root_owner_key` is application-maintained. Current production folder creation/provisioning paths populate it and focused regressions pass, but direct database writes or future creation paths must also set it correctly. The column remains nullable and the composite unique index alone does not reject null keys.
- The legacy backfill assigns `0` to all rows present when the migration runs, relying on the pre-personal schema containing only committee/shared folders and no personal ownership. Fresh migration evidence has 11 such roots. A production snapshot reconciliation was intentionally not performed.
- Personal-account deletion and migration rollback data-retention semantics remain unresolved as previously documented; this change does not claim client approval or change the deletion/rollback policy.
- `UatAuthorizationTest` remains protected to `chs_uim_test`, and browser/UAT verification was not performed. Do not bypass its guard.
- Both local MySQL containers and private credential files remain present. The fresh test schema is populated by the focused tests and should be retained until its evidence is no longer needed; no cleanup was performed.

## R7 — Final Verdict

**PARTIAL — migration blocker resolved and focused technical verification passed; not yet acceptance-ready.** The fresh MySQL 8.0.45 migration completes and the 39 focused folder/personal/search tests pass. Remaining limits are the materialized-key maintenance contract, lack of a custom legacy-tree snapshot reconciliation, guarded UAT suite, and unresolved retention decisions. No broader Phase 4–6 or document-sharing acceptance run is claimed.

## R8 — Next Action

Review the materialized-key maintenance and legacy backfill against a representative approved pre-personal-folder database snapshot, and obtain the outstanding account-deletion/rollback retention decisions before acceptance. Then run the safe focused follow-up suites on the fresh isolated target (without invoking the UAT-only fixture suite):

```sh
export MYSQL_PASSWORD="$(cat /tmp/opencode/uim-mysql-verification/fresh-app-password)"
export UIM_TEST_DISPOSABLE_DB=test_uim_personal_folder_fresh
export DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3311
export DB_DATABASE=test_uim_personal_folder_fresh DB_USERNAME=uim_verify DB_PASSWORD="$MYSQL_PASSWORD" DB_URL=''
php artisan test --compact tests/Feature/PersonalFolderTest.php tests/Feature/FolderDmsTest.php tests/Feature/PhaseFiveSearchTasksTest.php
```

Do not start the Documents Workspace redesign or touch the protected `chs_uim_test`/production/staging databases as part of this follow-up.
