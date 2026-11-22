# UIM Documents Phase 1 — Test Isolation Recovery Results

**Assessment date:** 2026-10-31
**Historical verdict: PARTIAL (superseded).** At this report's assessment point, fresh authenticated browser evidence remained outstanding. The final member workflow/isolation checks and scoped Phase 1 PASS are recorded in `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md`. The test results below remain the evidence for the 162-test regression run; use the browser acceptance report for current combined status. Do not infer general security/accessibility certification or begin Phase 2 without separate authorization.

## R0 — Repository Baseline

- Repository `/home/joed/docu_repo`, branch `main`, HEAD `080d88b454f5821f9ef85f2854625b2504bc882b`.
- Existing modifications and untracked Phase 1 artifacts were preserved. No commit, push, deployment, reset, or cleanup was performed.
- The safe regression run used only `test_uim_workspace_phase1_20261030` on the isolated 3311 MySQL container. No migration, seed, reset, or browser harness command ran.
- The earlier accidental `chs_uim_test` invocations are disclosed in `UIM_DOCUMENTS_WORKSPACE_PHASE1_VERIFIED_ACCEPTANCE.md`; this recovery did not intentionally access that schema.

## R1 — Accidental Target Root Cause

- `.env.testing` and `phpunit.xml` both define the shared legacy target: MySQL at `127.0.0.1:3306`, schema `chs_uim_test`, account `chs_test`; `DB_URL` in `phpunit.xml` is empty.
- `tests/TestCase.php` makes `UIM_TEST_DISPOSABLE_DB` optional. If absent, the expected database becomes `chs_uim_test`; consequently a direct `php artisan test --env=testing ...` can pass the guard against the legacy default. The previous invocation omitted the disposable override.
- `--env=testing` uses `.env.testing`; process variables override Dotenv values, while PHPUnit XML provides testing environment settings. No evidence established cached config as the cause.
- Feature classes using `RefreshDatabase`/`DatabaseTransactions`, and direct test invocations generally, can connect to the default target absent the optional override. Migration/truncation test traits have a separate existing-schema guard. Browser harness safety is independent. No tests were rerun on the protected target during this recovery.
- No read-only full inventory of the protected shared schema was performed, so its exact current state is not asserted here.

## R2 — Fail-Closed Test Preflight

- Added `scripts/test-documents-disposable.sh`, scoped to Documents/workspace regressions. It requires explicit `UIM_TEST_DISPOSABLE_DB`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`; checks the `test_uim_*` allowlist and exact schema equality; requires MySQL, loopback TCP, `uim_verify`; rejects `DB_URL`/`DB_SOCKET` overrides and Laravel cached config.
- Before PHPUnit, it verifies server/schema/account/version through read-only PDO, boots Laravel separately and checks the effective config, and verifies Laravel’s actual selected connection identity. It only accepts the approved disposable endpoint/schema on 3311; it never falls back to `.env.testing`/`phpunit.xml` defaults.
- Added `tests/Unit/DocumentsTestPreflightTest.php`: **2 tests, 2 passed, 6 assertions**. A fake PHPUnit executable records launch; missing disposable target and protected-schema inputs were both rejected with exit 2 and no marker, proving PHPUnit did not start.
- Separate probes rejected a non-empty `DB_URL` and invalid credentials before PHPUnit. No secret was printed.
- The generic `tests/TestCase.php`, `.env.testing`, `phpunit.xml`, and browser guard were not changed; this restriction applies only to the Documents verification command.

## R3 — Disposable MySQL Authentication

- `uim-mysql-personal-folder-fresh` is healthy MySQL 8.0.45 on `127.0.0.1:3311`; the allowlisted schema exists.
- Read-only account metadata inside the container: `uim_verify@%`, authentication plugin `caching_sha2_password`, unlocked; `skip_name_resolve=ON`. Protected schemas `chs_uim` and `chs_uim_test` were absent from this isolated instance.
- Root cause of the host 1045 was stale password input: the container’s configured `MYSQL_PASSWORD` value authenticated `uim_verify` from host PHP PDO. The verified connection returned schema `test_uim_workspace_phase1_20261030`, `uim_verify@%`, MySQL 8.0.45.
- No user, password, grant, plugin, or container configuration was modified. Credential values were not printed.

## R4 — Test Fixture Corrections

- `DocumentsWorkspaceShellTest.php` now supplies `name_normalized` for both folder fixtures using canonical `FolderProvisioner::normalizeName()`.
- `DocumentsTest::test_admin_document_cards_open_the_sharing_panel` now expects `data-open-modal="docModal-{id}" data-doc-open-tab="sharing"`. The approved-document setup, sharing POST, and persisted share-count assertion remain intact.
- No production behavior or schema constraint changed.

## R5 — Regression Results

- Exact safe invocation (password supplied via process environment from container metadata; secret omitted):

  ```text
  env UIM_TEST_DISPOSABLE_DB=test_uim_workspace_phase1_20261030 \
      DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3311 \
      DB_DATABASE=test_uim_workspace_phase1_20261030 DB_USERNAME=uim_verify \
      DB_PASSWORD=[injected, not logged] \
      bash scripts/test-documents-disposable.sh \
      tests/Feature/DocumentsWorkspaceShellTest.php \
      tests/Feature/FrontendConventionsTest.php \
      tests/Feature/PersonalFolderTest.php tests/Feature/FolderDmsTest.php \
      tests/Feature/DocumentsTest.php tests/Feature/DocumentWorkflowTest.php \
      tests/Feature/RequestsTest.php tests/Feature/DocumentFulfillmentTest.php \
      tests/Feature/PhaseFourVersioningTest.php tests/Feature/PhaseFiveSearchTasksTest.php \
      tests/Feature/PhaseSixExportTest.php
  ```

- Result: **162 tests, 162 passed, 1,301 assertions, 0 failures, 0 errors, 0 skipped**.
- Coverage includes member/admin Documents response rendering and legacy-switcher absence assertions, folder URL Locations/breadcrumb assertions, frontend conventions, personal folder/DMS behavior, document sharing and documents, workflows, requests, fulfillment, versioning, search, and export.
- Preflight negative tests: **2 tests, 2 passed, 6 assertions, no failures/errors/skips**.
- `bash -n scripts/test-documents-disposable.sh`, PHP lint on all changed test PHP files, and `git diff --check` passed. No migration/build ran.

## R6 — Protected Data Safety

- The successful runner verified and pinned its live DB connection to the disposable 3311 schema; read-only metadata showed neither protected schema exists in that container.
- Protected shared `chs_uim_test` was not intentionally queried, modified, migrated, seeded, or reset in this recovery. No independent checksum/row inventory of that external schema was collected; no claim beyond available evidence is made.
- No production or staging access occurred.

## R7 — Files Changed

- Added `scripts/test-documents-disposable.sh` — Documents-only fail-closed preflight and runner.
- Added `tests/Unit/DocumentsTestPreflightTest.php` — missing/protected target negative tests with fake PHPUnit launch marker.
- Modified `tests/Feature/DocumentsWorkspaceShellTest.php` — canonical normalized names in required folder fixtures.
- Modified `tests/Feature/DocumentsTest.php` — current sharing-modal trigger assertion, preserving action/authorization behavior.
- Added this recovery report. All prior Phase 1 work remains preserved.

## R8 — Remaining Blockers

- No browser-testing cycle was started. Fresh authenticated member/admin sessions against a positively identified safe application DB and fresh screenshots are still required. Historical screenshots remain historical and must not be used as post-removal proof.
- The launcher is intentionally restricted to the currently approved disposable instance/schema. Extending it to another target requires explicit identity-policy review.
- Previously documented client decisions remain outside this task.

## R9 — Final Verdict

**PARTIAL.** Fail-closed Documents test invocation is in place, negative guards pass, host authentication to the disposable DB is verified without changing credentials/grants, and the affected regression set passes. Formal Phase 1 acceptance remains incomplete pending fresh authenticated browser evidence. Do not begin Phase 2.

## R10 — Next Recommended Action

Obtain authorized member and admin sessions on a verified safe local/UAT application target. Capture new screenshots and verify 320/390/768/1024/1440px, Locations, breadcrumbs, browser history, keyboard/focus, console, and network behavior. Then update Phase 1 acceptance reports based only on that fresh evidence.
