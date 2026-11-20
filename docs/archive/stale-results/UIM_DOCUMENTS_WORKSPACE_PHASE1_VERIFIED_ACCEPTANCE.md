# UIM Documents Workspace Phase 1 — Verified Acceptance

**Assessment date:** 2026-10-30  
**Historical verdict: PARTIAL (superseded).** This report predates the final authenticated browser follow-up. Current scoped Phase 1 status is PASS in `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md`; the 162-test results remain documented in `UIM_DOCUMENTS_PHASE1_TEST_ISOLATION_RECOVERY_RESULTS.md`. No general security/accessibility certification is implied. Do not begin Phase 2 without separate authorization.

## R0 — Environment and Git Safety

- Repository: `/home/joed/docu_repo`; branch `main`; HEAD `080d88b454f5821f9ef85f2854625b2504bc882b`.
- Existing worktree changes preserved; no commits, pushes, deployments, resets, or cleanups.
- No connection or write to `chs_uim` occurred. An unintended test connection to `chs_uim_test` occurred during the follow-up invocation (details in R3); no migration/seed/reset was run, and the affected feature tests use transaction-based `RefreshDatabase` rollback. No deliberate persistent data changes were made. This invocation should not have been run without confirming the process overrides.
- `uim-mysql-personal-folder-fresh` is healthy MySQL 8.0.45 on loopback port 3311; it contains `test_uim_workspace_phase1_20261030`. A read-only in-container query authenticated as `uim_verify@%`, showed grants to the disposable schema, and confirmed `chs_uim`/`chs_uim_test` are not present in that instance.
- `uim-mysql-verification` is healthy MySQL 8.0.45 on loopback port 3310, but host authentication also failed with 1045.
- The browser endpoint on port 8001 is not running. Port 45517 responds on loopback with `APP_ENV=local`, normal CSP headers, and no Boost browser-logger marker, but its DB target cannot be established from process overrides. It was not used to authenticate or navigate Documents.

## R1 — Legacy Tabs

- The client manually checked the member Documents section and confirmed the legacy Card View/Folders tabs are no longer visible. This is **client-observed manual verification**, not automated browser evidence.
- Inspected current `resources/views/member/documents.blade.php`, `resources/views/admin/documents.blade.php`, shared folder browser/nav/tree/results/card partials, document controllers, and `document-filter.js` / `portal-nav.js`.
- Source searches in `resources/views` and `public/js` find no `Card view`, `Card View`, `Document view` switcher, `document-view-switcher`, `view=cards`, `view=folders`, or `request('view')` rendering logic.
- Member status tabs remain. Shared/Queue remain independent cross-folder lists. Admin and member use the shared folder workspace for normal Documents browsing. Locations, breadcrumbs, folder content/actions, and document `_card` presentation are retained in source.
- Existing response-output assertions were added in `DocumentsWorkspaceShellTest.php` and `FrontendConventionsTest.php`, but neither test file ran successfully in this verification due to DB access.
- Historical screenshots are not used as current proof. In particular, the prior 320/390 member screenshots visibly show old tabs despite later report text claiming they were post-removal; see the QA report’s provenance correction.

## R2 — Database Access

- Test connection target: host `127.0.0.1:3311`, schema `test_uim_workspace_phase1_20261030`, user `uim_verify`. Host PHP receives `SQLSTATE[HY000] [1045] Access denied for user 'uim_verify'@'172.17.0.1'`.
- The schema exists, container is healthy, and the user authenticates from inside its MySQL container with privileges scoped to disposable `test_uim_*` schemas. `skip_name_resolve=ON`; the account row is `uim_verify@%`. Protected schemas are absent from this instance.
- This confirms the current failure is at host-to-container authentication/password negotiation, not missing schema grants. Root cause is not proven beyond that boundary; no password, account, plugin, network, or grant changes were authorized or made.
- Running the suite inside the DB container is not available without an app runtime image. A trial `docker run` found no existing `docu-repo-browser` image; building an image or installing packages would change environment/dependencies, so it was not done.
- `tests/TestCase.php` retains its protections: protected schema names include `chs_uim` and `chs_uim_test`; disposable mode is allowlisted by `/^test_uim_[a-z0-9_]{1,48}$/`; existing-schema mode blocks migrations and schema DDL. No guard was bypassed.

## R3 — Automated Tests (Historical Attempt; Superseded by Recovery Report)

- Before discovering the override was missing, a focused command was issued with no effective `UIM_TEST_DISPOSABLE_DB` override and unexpectedly ran against `chs_uim_test`: **72 tests, 70 passed, 527 assertions, 2 errors**. The two errors were in folder URL fixtures missing required `name_normalized`. These were corrected and safely verified on the approved disposable schema; see the recovery report.
- An isolated rerun of one folder test again targeted `chs_uim_test` and failed with the same missing `name_normalized` error. A filtered sharing-modal test also ran against `chs_uim_test` and failed as expected because the assertion requires obsolete `data-open-modal="send-1"`; actual rendered markup contains `data-open-modal="docModal-1" data-doc-open-tab="sharing"`. Both operations used `RefreshDatabase` transactions. No migrations were run.
- These accidental shared-test-schema runs are not accepted as disposable evidence. The affected suites have since been rerun through the fail-closed runner on the approved schema; see the recovery report for exact counts.
- `DocumentsTest::test_admin_document_cards_open_the_sharing_panel` has a confirmed obsolete selector at line 189: it expects `data-open-modal="send-{id}"`; current `_card.blade.php` uses `data-open-modal="docModal-{id}" data-doc-open-tab="sharing"` for the authorized Share button.
- The selector was updated to assert the current `docModal-{id}` + sharing-tab contract while retaining the POST/share behavior assertions. The test passed in the safe regression run. Application behavior was not changed.

## R4 — Member Browser QA

- Client manual check: **Card View/Folders tabs absent**. Accepted as client-observed evidence only.
- No fresh automated/authenticated browser test or screenshot was captured in this pass. An existing browser page/session is not assumed authenticated; no cookies were read or reused.
- Therefore responsive checks at 320/390/768/1024/1440, Locations interaction, breadcrumbs/history, active location, document-card visibility, and console/network checks are not newly verified.

## R5 — Admin Browser QA

- No fresh authenticated admin browser session was available, and no admin screenshot was captured in this pass.
- Preserve previous admin QA evidence in `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_QA_RESULTS.md` as historical verification: earlier admin tests covered all five sizes, navigation/menu behavior, breadcrumbs/history, and recorded zero console errors/network failures for that run. Those results predate legacy-tab removal and are not fresh post-change proof.

## R6 — Accessibility and Console

- No new keyboard, focus restoration, Locations disclosure, horizontal-overflow, browser history, console, or network measurements were collected in this pass.
- Historical admin/member observations remain in the browser QA report with their limitations; do not represent them as fresh verification.
- No CSP/security policy was changed. The candidate local server had Boost browser logging disabled process-only and normal enforcing CSP, but was not used because its DB target was unverified.

## R7 — Changes Made

- Created this verified acceptance report.
- Updated `UIM_DOCUMENTS_WORKSPACE_PHASE1_RESULTS.md` and `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_QA_RESULTS.md` to distinguish client manual confirmation and correct the stale screenshot claim.
- No application, test, auth, DB, or browser automation code was changed in this pass.

## R8 — Remaining Risks

- Use `scripts/test-documents-disposable.sh` for further Documents regression runs. It rejects absent/unsafe connection identity before PHPUnit.
- Obtain an authorized member and admin browser session against a positively identified safe application DB. Capture new screenshots and test all five widths, Locations, breadcrumbs, Back/Forward, document cards, menu keyboard/focus, console/network.
- No DB-authentication blocker remains for the approved test instance; browser session/authentication and current screenshots remain outstanding.
- Previously recorded client decisions (Council Shared governance, archived personal-folder restoration, and Phase 2 scope) remain separate and unresolved.

## R9 — Final Verdict

**PARTIAL.** Client-observed manual confirmation supports the member tab removal; source checks and 162 passing regressions on the approved disposable schema support the implementation. Fresh authenticated browser screenshots and responsive/member-admin QA are still required. Phase 1 is not formally accepted.

## R10 — Next Milestone

Do not begin Phase 2. Complete fresh authenticated member/admin browser QA at the requested widths and update acceptance from current screenshots. Keep prior browser QA evidence clearly marked as historical.
