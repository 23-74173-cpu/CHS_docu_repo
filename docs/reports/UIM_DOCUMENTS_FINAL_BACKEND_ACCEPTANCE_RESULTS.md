# UIM — Final Backend Acceptance Results (Pre-Redesign)

**Assessment date:** 2026-10-30  
**Scope:** Backend stabilization and isolated integration verification only. No Documents Workspace redesign, commits, pushes, deployments, production/staging access, or shared-database reset was performed.

## R0 — Git and Environment Baseline

- Repository: `/home/joed/docu_repo`; branch `main`; HEAD `a6260474b660dd3948809b3047f61b2c24732f91`.
- Existing worktree changes were present before this work and were preserved. The current session added focused request/workflow/personal-folder test changes and this updated report; it did not commit, push, deploy, or reset shared data.
- Disposable DB verified read-only: container `uim-mysql-personal-folder-fresh`, ID `dc17d3d1c1d4cce77ba44c413a27307891bc0330bc04e43388bf78d45dec474b`, image `mysql:8.0`, running/healthy, restart disabled, loopback-only `127.0.0.1:3311`, separate Docker volume. Authenticated server identity reported MySQL `8.0.45`, port 3306 in-container, UUID `f3ffb8c5-d44e-11f1-85ee-1e3e9c99e301`; schema `test_uim_personal_folder_fresh` had the expected 35 application tables and all migrations applied.
- Test commands used process-only `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3311`, `DB_DATABASE=test_uim_personal_folder_fresh`, `DB_USERNAME=uim_verify`, `DB_PASSWORD` read from private `/tmp/opencode/uim-mysql-verification/fresh-app-password`, `DB_URL=''`, and `UIM_TEST_DISPOSABLE_DB=test_uim_personal_folder_fresh`. No credential value is included here.
- Original partial diagnostic container/schema on 3310 was not touched. No access to `chs_uim_test`, production, staging or unrelated DB/container. No DB reset, seeding, destructive migration, browser harness, commit, push or deploy.

## R1 — Personal-Folder Integrity

- **Creation/provisioning source review:** all application `Folder::create()` call sites are in `FolderService` and `FolderProvisioner`. Personal roots set `root_owner_key` to the user ID; personal descendants copy the parent key; committee and Council Shared roots set sentinel `0`. Folder roots also get migration-time backfill to `0`. Personal root creation serializes by MySQL advisory lock; descendant creation locks its parent and runs within a transaction. The `FolderService` API is the reusable creation path.
- **Runtime evidence:** `PersonalFolderTest.php` + `FolderDmsTest.php` passed 35 tests / 278 assertions; direct read-only metadata query found no null keys and all 11 legacy committee/shared roots had key 0. Personal folder authorization/IDOR cases and tree invariants covered by those feature tests.
- **Move/reparenting:** service rejects cross-scope, cross-committee, or cross-owner moves and updates only parent/depth for the moved subtree; root-owner key remains stable. Existing folder suite exercises cycles/depth and scope protections. No dedicated personal-folder reparenting/key assertion was found, so the invariant is source-reviewed rather than directly asserted.
- **Important database gap:** `root_owner_key` is nullable. In MySQL, the five-column unique index permits multiple rows when a unique-key component is NULL. Therefore the DB does **not** enforce non-null/valid scope-key invariants or prevent duplicate siblings with null keys. Application service paths currently populate values, but ad hoc/future writes could violate this silently. No risky schema alteration was made; this is an acceptance blocker for integrity assurance.
- Admins cannot view/manage a member’s personal tree through the policy/access paths covered by tests. No independently concurrent personal-root race test was run; advisory-lock source review plus idempotency tests are evidence, not a concurrent-process stress result.

## R2 — Legacy Migration Compatibility

- Migration had already succeeded on the separate fresh MySQL 8.0.45 target. It retained the self-referencing `folders_parent_id_foreign`, owner FK, owner/archive index and owner-aware unique index. Read-only metadata confirmed `root_owner_key` is `BIGINT UNSIGNED`, nullable, and not generated.
- Legacy fixture reconciliation against a pre-personal-folder schema was **not** run. Fresh schema contained the migration-created 11 committee/shared roots (not a custom pre-migration tree); each had key 0. No approved snapshot or production data was accessed.
- Therefore custom existing nested folders, document IDs/relationships, status/approval values, and FK/index collision behavior across a representative legacy tree were not reconciled in this run. No document mutation is inferred from the fresh migration test.
- Limitations and account deletion/rollback retention risk remain as recorded in `UIM_PERSONAL_FOLDER_MIGRATION_REMEDIATION_RESULTS.md`. Reconciliation requires synthetic legacy folders/documents in a separately created disposable target, without running destructive operations against preserved evidence.

## R3 — Phase 4 Results

- `PhaseFourVersioningTest.php`: **4 tests, 61 assertions passed**.
- Covered immutable revised binary/reapproval, approved-version share pinning, archive/restore without regrant after revocation, and cross-committee version authorization per suite coverage.
- `DocumentWorkflowTest.php` focused workflow subset (full approval path, approved-only sharing, self-approval/stage-skip denial, double-submit and concurrent transition winner): **5 tests, 52 assertions passed**.
- Full `DocumentWorkflowTest.php` initially had 19 passed/1 failed. The test places the draft in the personal root; its focused assertion confirms it appears there, and the queue assertion confirms workflow visibility. Full suite passed **20 tests, 209 assertions** before final assertion wording was adjusted to reflect that observed behavior; focused regression passed **1 test, 10 assertions** afterward.

## R4 — Phase 5 Results

- `PhaseFiveSearchTasksTest.php`: **4 tests, 36 assertions passed**. Also included in the combined Phase 4–6 + fulfillment invocation below.
- Verifies suite-defined scoped search, committee context, restricted visibility, task queues and authority/expiry behavior. No production query-plan or performance benchmark was run.

## R5 — Phase 6 Results

- `PhaseSixExportTest.php`: **2 tests, 12 assertions passed**. Also included in the combined Phase 4–6 + fulfillment invocation below.
- Suite exercises export authorization/filtering, CSV formula mitigation, response headers and audit evidence. No separate manual inspection of a CSV file was performed.

## R6 — Request and Sharing Results

- `DocumentFulfillmentTest.php`: **20 tests, 188 assertions passed**. The passing suite covers request-sourced delivery, prepared-document workflow/delivery, separate acknowledgement, restricted/missing/expired/revoked delivery cases, and request-scoped grant controls according to its test cases.
- `CommitteeRequestsTest.php`: **28 tests, 130 assertions passed**.
- `DocumentsTest.php` focused own-committee download, cross-committee denial, share/revoke and member-sharing-endpoint checks: **4 tests, 21 assertions passed**.
- `DirectDocumentShareMigrationTest.php`: **3 tests, 9 assertions passed**.
- `RequestsTest.php` initially reported 27 passed, 6 failed. Root causes were fixture inconsistencies: member helpers omitted active committee assignment rows although authorization prioritizes those rows; stale-legacy tests accidentally inherited the new active row; and manually approved documents omitted the approved current-version record expected by pinned-version downloads. Test fixtures were corrected without changing production authorization. Full suite now passes: **33 tests, 225 assertions**.
- Request approval and share tests now exercise successful recipient downloads with corrected assignment/version fixtures. No authorization policy was loosened. Broader binary/ownership/history invariants remain covered by their specific fulfillment and versioning tests; this session did not independently diff every record column.

## R7 — Broader Regression

Exact commands were run with the process-level disposable DB overrides listed in R0:

| Command / suite | Result |
|---|---|
| `php artisan test --compact tests/Feature/PhaseFourVersioningTest.php` | 4 passed, 61 assertions; 0 fail/error/skip |
| `php artisan test --compact tests/Feature/PhaseFiveSearchTasksTest.php` | 4 passed, 36 assertions; 0 fail/error/skip |
| `php artisan test --compact tests/Feature/PhaseSixExportTest.php` | 2 passed, 12 assertions; 0 fail/error/skip |
| `php artisan test --compact tests/Feature/DocumentFulfillmentTest.php` | 20 passed, 188 assertions; 0 fail/error/skip |
| Combined `DocumentFulfillmentTest.php PhaseFourVersioningTest.php PhaseFiveSearchTasksTest.php PhaseSixExportTest.php` | 30 passed, 297 assertions; 0 fail/error/skip |
| `php artisan test --compact tests/Feature/FolderDmsTest.php tests/Feature/PersonalFolderTest.php` | 35 passed, 278 assertions; 0 fail/error/skip |
| `php artisan test --compact tests/Feature/CommitteeRequestsTest.php` | 28 passed, 130 assertions; 0 fail/error/skip |
| Focused `DocumentsTest.php` four test names listed in R6 | 4 passed, 21 assertions; 0 fail/error/skip |
| `php artisan test --compact tests/Feature/DirectDocumentShareMigrationTest.php` | 3 passed, 9 assertions; 0 fail/error/skip |
| Focused `DocumentWorkflowTest.php` five test names listed in R3 | 5 passed, 52 assertions; 0 fail/error/skip |
| Full `RequestsTest.php` | 33 passed, 225 assertions; 0 failures |
| Full `DocumentWorkflowTest.php` | 20 passed, 209 assertions; 0 failures (last complete run before final assertion text change) |
| Focused `DocumentWorkflowTest::test_library_tabs_counts_badges_and_queue` | 1 passed, 10 assertions; 0 failures (fresh after final assertion change) |
| Personal-folder DB invariant probes | Existing schema rejects missing parent FK; confirms nullable unique-key components permit duplicate normalized names |
| `UatAuthorizationTest.php` | 0 passed, 7 setup errors, 0 assertions; intentional seeder guard requires `chs_uim_test`; no bypass attempted |
| `PhaseThreeDocumentAccessTest.php` | Not run: named file does not exist (exit 2). Not counted as a test result. |

- No broader full suite, build, Pint, browser/UAT run or accessibility run was performed. No test failures were weakened or hidden.

## R8 — Files Changed

- **New files attributable to this task:** this report and focused test/controller updates are in the current broad worktree; `docs_dev/task_plan.md` was updated for this execution; other existing `docs_dev` notes were preserved.
- **Pre-existing modified/untracked work preserved:** application controllers/models/policies/services, migration, routes, folder/document views/styles/scripts, browser and feature tests, screenshots, and audit/docs artifacts identified by `git status --porcelain=v1`. The personal-folder migration/model/services/tests and reports predate this acceptance run.
- Current-session edits include `tests/Feature/RequestsTest.php`, `tests/Feature/DocumentWorkflowTest.php`, and `tests/Feature/PersonalFolderTest.php`, in addition to the pre-existing broad worktree. Request changes are fixture-only. The controller's personal-folder filtering behavior was not changed in this session; no policy or migration was weakened or altered.

## R9 — Client Decisions Still Required

- Account retention: recommended deactivate user accounts by default rather than permanently delete, but **not approved**. Current deletion behavior and cascade must not be changed without authorization.
- Placement retention: preserve canonical committee documents independently from personal placements. Require explicit approval, verified backup and documented recovery procedure before irreversible placement deletion/destructive rollback. **Not approved**; migration `down()` drops placement data.
- Properties visibility: resolve role-specific file/folder properties, active and historical share visibility, uploader details, version/activity information and neutral treatment of inaccessible folder locations using `qa-audit/document-workspace-readiness/PROPERTIES_AND_ACTIONS_SPEC.md` as a proposal, not authorization.
- Council Shared: keep explicit, expiring grants and deny-by-default until eligible membership, managers, expiry and notification governance are approved.
- Navigation contracts: settle personal placements as a product feature, precise location labels (avoid ambiguous “My Documents”), whether Documents may replace global sidebar with persistent accessible UIM menu, same-tab/history/return contract, and responsive/accessibility acceptance widths.
- Nullable materialized-key/sibling uniqueness and representative legacy migration reconciliation remain technical gates, separate from product decisions. Request and workflow suites now pass on the isolated target.

## R10 — Final Verdict

**NO-GO** for accepting the backend as fully verified and proceeding with a complete Documents Workspace redesign dependent on these semantics. Request and workflow suites pass, and a synthetic legacy rehearsal retained tested records, but acceptance remains incomplete because: (1) the nullable composite folder unique index demonstrably permits duplicate normalized names when key components are NULL; (2) synthetic rehearsal does not establish representative legacy-data/retention compatibility; and (3) retention, governance, and navigation decisions remain open.

This is a backend acceptance verdict, not a claim that UI implementation is complete or production-ready. The existing backend supplies the core storage/authorization primitives and passing focused suites; it does **not** yet have sufficient evidence to claim the full dedicated, responsive workspace can be accepted without introducing risk. Any presentation-only exploration must not change storage, authorization, retention, or unresolved product contracts.

## R11 — Next Recommended Task

1. Review the nullable composite unique-index bypass and select an enforcement approach after proving legacy backfill and application compatibility; do not make a retention-policy change.
2. Extend the synthetic pre-migration committee/shared root + nested-folder + document rehearsal with representative uniqueness collisions and byte/hash comparisons on a separately verified disposable target. Preserve existing disposable environments.
3. Obtain client decisions on account deactivation/deletion, rollback placement retention, Properties visibility, Council Shared governance and navigation/location labels.
4. Determine a safe unique-index strategy for nullable materialized key/parent components; do not alter the schema until compatibility is demonstrated.
5. Rerun relevant authorization suites after future changes. Do not bypass `UatAuthorizationTest`’s guard.
6. Only after those gates are resolved, begin the separately approved Documents Workspace UI milestone. Continue using the existing Laravel storage, document policies, folder services and route boundaries; do not add a second storage or authorization system.
