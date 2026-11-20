# UIM Documents Workspace Phase 1 — Final Acceptance

**Assessment date:** 2026-10-30  
**Historical verdict: BLOCKED (superseded).** This report preserves an earlier evidence review. Subsequent fail-closed regressions and fresh authenticated member workflow/isolation browser checks are recorded in `UIM_DOCUMENTS_PHASE1_TEST_ISOLATION_RECOVERY_RESULTS.md` and `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md`. The current scoped Phase 1 verdict is PASS; it is not general security or accessibility certification. Do not begin Phase 2 without separate authorization.

## R0 — Environment and Git Safety

- Repository: `/home/joed/docu_repo`; branch `main`; HEAD `080d88b454f5821f9ef85f2854625b2504bc882b` (`docs(reports): capture acceptance, stabilization, and release-safety evidence`).
- Existing changes preserved. Worktree already contained modified Phase 1 files and untracked Phase 1 reports/tests/screenshots before this acceptance task. No commit, push, checkout, reset, or cleanup occurred.
- Protected `chs_uim` was not queried or written in this task. Protected `chs_uim_test` was not used. No migrations, seeders, or DB-changing commands were run.
- Docker status: `uim-mysql-personal-folder-fresh` is healthy on host loopback port 3311 (MySQL 8.0.45); `uim-mysql-verification` is healthy on loopback port 3310 (MySQL 8.0.45). `test_uim_workspace_phase1_20261030` exists on the 3311 instance and `uim_verify@%` has schema-scoped grants there. The supplied known password did not authenticate from host PHP at 127.0.0.1:3311; no credential or grant changes were attempted.
- An existing loopback server at `127.0.0.1:45517` had `APP_ENV=local`, `BOOST_BROWSER_LOGS_WATCHER=false`, and returned HTTP 200 login with normal CSP and no `browser-logger-active` marker. Its DB target could not be certified as a disposable schema because process DB overrides were absent; it was not used for authenticated testing.
- Chromium CDP on 127.0.0.1:9226 had a page URL for member Documents, but a fresh GET to that route returned 302 to login. No cookies were inspected or reused.
- A later report revision added a “Final Member Acceptance” section claiming five-width results and screenshots; however, the listed `member-documents-320.png` and `member-documents-390.png` were visually inspected in this task and visibly contain the removed Card view/Folders tabs. Their filesystem timestamps are earlier than the report revision. Thus this screenshot set is stale or mislabeled, not evidence of the updated UI. A fresh GET to the current server redirected to login.

## R1 — Legacy Tabs

- Reviewed member/admin Documents views, shared folder browser/navigation/results/card partials, the member/admin document controllers, `document-filter.js`, and `portal-nav.js`.
- Root cause remains the confirmed member-only `Document view` group in `resources/views/member/documents.blade.php`; admin already used the folder browser directly.
- Source changes remove the Card view/Folders switcher and make the member folder browser independent of the old `view` query parameter. Folder links no longer emit `view=folders`. Workflow status tabs stay in the member view; Shared/Queue remain independent cross-folder lists.
- Static searches of `resources/views` and `public/js` found no `Card view`, `Card View`, `label="Document view"`, `document-view-switcher`, `view=cards`, `view=folders`, or `request('view')` rendering logic. “Folders” remains in actual folder headings/navigation and unrelated search filters.
- `documents._results` and `_card` were not removed or modified by this tab removal; the existing file cards and their download/details/share actions remain in the view path. Folder routes, Locations, breadcrumbs, personal/committee navigation, Council Shared authorization, and folder management actions remain.
- `DocumentsWorkspaceShellTest` and `FrontendConventionsTest` contain actual response-output assertions for member/admin landing and member/admin folder paths. They could not be run in this task due to the database access problem documented below. Consequently rendered-output absence is not freshly established by test evidence.
- No source evidence indicates JS restores the switcher: folder partial navigation updates `[data-folder-content]`, and portal partial navigation respects shell boundaries. This is code inspection, not a fresh browser test.

## R2 — Database Access

- Prior failing test target: host `127.0.0.1:3311`, database `test_uim_workspace_phase1_20261030`, user `uim_verify`; PDO failed with `SQLSTATE[HY000] [1045] Access denied for user 'uim_verify'@'172.17.0.1'`.
- Investigation verified 3311 is the healthy MySQL 8.0.45 `uim-mysql-personal-folder-fresh` container. The intended schema exists, and an in-container read-only query authenticated as `uim_verify@%` and showed schema-scoped grants including that schema. Host-side authentication with the prior password still failed. Thus the database is available inside its container, but the provided process credential is not valid for host-side use; the available facts do not prove whether password drift, client configuration, or host authentication negotiation is responsible.
- A separate healthy MySQL 8.0.45 instance at port 3310 had the same host-side 1045 pattern with its supplied `uim_verify` credential. Neither account or grant was altered.
- Diagnosis is narrower than “missing database grants”: in-container MySQL accepts each user and reports `uim_verify@%`, grants on the relevant disposable schemas, and `skip_name_resolve=ON` (3311). Host PHP arrives as `172.17.0.1` and receives 1045, so failure is at host-to-container authentication/password negotiation rather than the selected schema’s grant scope. Exact cause (credential mismatch versus authentication plugin/client negotiation) is not established; no account/password/grant changes were authorized.
- The prior schema access failure is not fixed. No new database was created, and destructive test/browser operations were not run. `tests/TestCase.php` protects `chs_uim` and `chs_uim_test`, and the browser harness requires `chs_uim_test`/`chs_test`; those constraints were not bypassed.
- The current development schema has a documented partial migration state requiring DBA restoration. No development endpoint was used for this task.

## R3 — Automated Tests

- Attempted command (process-only overrides; no migrations invoked):

  ```text
  DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3310 DB_DATABASE=test_uim_documents_verification DB_USERNAME=uim_verify DB_PASSWORD=[masked] php artisan test --env=testing tests/Feature/DocumentsWorkspaceShellTest.php tests/Feature/FrontendConventionsTest.php tests/Feature/PersonalFolderTest.php tests/Feature/FolderDmsTest.php
  ```

- Result: **72 tests attempted, 0 passed, 72 errors, 0 assertions**. All errors occurred at connection/authentication with `SQLSTATE[HY000] [1045] Access denied for user 'uim_verify'@'172.17.0.1'`; no test body reached assertions.
- `DocumentWorkflowTest`, `RequestsTest`, `DocumentFulfillmentTest`, versioning/search/export tests, and `DocumentsTest` were not run in this task because no host-accessible approved disposable test target was available.
- Stale sharing assertion: `DocumentsTest::test_admin_document_cards_open_the_sharing_panel` expects `data-open-modal="send-{id}"` at line 189. Current `resources/views/documents/_card.blade.php` renders the authorized Share button as `data-open-modal="docModal-{id}" data-doc-open-tab="sharing"` at lines 53–55. This is a stale test selector relative to current UI behavior; it should be updated to assert the current `docModal`/sharing trigger when the test suite is available. No application behavior was changed to satisfy the obsolete selector.
- No fresh test counts from earlier reports are treated as evidence for the latest post-removal changes.

## R4 — Member Browser QA

- **Unverified / blocked.** No fresh member login or browser navigation was performed. The pre-existing CDP page URL was not treated as authentication evidence; a clean GET returned 302 to login.
- Existing 320/390 member screenshots visibly show the legacy tabs and were captured before the report revision that claimed them as post-removal. They are not evidence for current markup. The other member screenshots are not independently validated here. No fresh member screenshots were generated in this verification.
- Member-specific mobile Locations, folder navigation, breadcrumb, history, cards, workflow, console/network, and focus behavior remain unverified.

## R5 — Admin Browser QA

- **Unverified after this change.** Historical admin browser results are in `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_QA_RESULTS.md`, but they predate the legacy-control removal. No fresh admin authenticated session was available and no new admin screenshots were generated.
- Admin responsive shell, Locations pane, breadcrumb/history, compact navigation, document cards, and error counts are not freshly reasserted here.

## R6 — Accessibility and Console

- No fresh keyboard/focus, reduced-motion, screen-reader, or responsive browser measurements were made. Historical modal evidence cannot be generalized to the current build without retesting.
- The candidate 45517 server had normal enforcing CSP headers and Boost browser logging disabled for that process. Its app database was not confirmed safe, so it was not used for page authentication or browser QA.
- No current browser console/network result is available. Historical 0-error admin results predate the latest removal and are not fresh acceptance evidence.

## R7 — Changes Made

- **No files were modified during this final-verification task.** Prior uncommitted implementation and QA artifacts were preserved.
- Diagnostic actions were read-only except for a focused PHPUnit invocation; it failed before DB access and performed no test operations or database writes.

## R8 — Remaining Risks

- The host-side disposable MySQL credentials cannot authenticate, so actual rendered-output tests and folder/workflow regression tests remain unverified. DBA/container owner must provide a verified host-accessible disposable target/credential or execute tests in a suitably isolated environment. Do not grant host privileges or rotate credentials without authorization.
- The member QA report contains a screenshot provenance contradiction: the listed 320/390 images show the old tabs, inconsistent with the claimed updated five-viewport run. Treat all screenshots in that set as historical until regenerated and matched to a verified response/build.
- Member and admin need fresh authenticated browser verification after removal at 320, 390, 768, 1024, and 1440px, including direct/partial navigation, Back/Forward, Locations, breadcrumbs, menu keyboard/focus behavior, and console/network checks.
- Fresh screenshots must be captured only after current member and admin pages are verified. Existing images are historical.
- Update the stale `DocumentsTest` sharing trigger assertion separately to match the current modal contract, then run it in a verified disposable target.
- Previously documented client decisions (including Council Shared governance and archived personal-folder restore) remain open and out of scope for Phase 1.

## R9 — Final Verdict

**BLOCKED.** The legacy switcher is removed in source and preservation paths remain present, but this latest implementation has neither a successful actual-rendered-output regression run nor fresh authenticated member/admin browser verification. Phase 1 cannot be formally accepted on the available evidence.

## R10 — Next Milestone

Do **not** begin Phase 2. First obtain a DBA-approved host-accessible disposable test target and authorized member/admin browser sessions; rerun the focused regression and refreshed responsive browser checks, capture current screenshots, and reconcile the stale sharing-modal assertion. Revisit Phase 2 only after those checks pass and remaining client decisions are resolved.
