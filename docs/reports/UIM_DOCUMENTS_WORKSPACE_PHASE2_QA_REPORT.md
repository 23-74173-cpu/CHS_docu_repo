# UIM Documents Workspace Phase 2 — QA Audit Report

**Assessment date:** 2026-10-31
**Current verdict: PASS for the implemented and tested Phase 2 scope.** Shared and queue empty states now have fresh authenticated, non-reset browser evidence. Remaining limitations are precise: drag/drop movement and pin persistence were not independently exercised, and authorization-denial scenarios were not part of the saved browser run.
**Scope:** Source-grounded review plus attempts to provision and exercise an independently authorized Phase 2-only QA target. No product behavior changes, commits, pushes, or deployments were made. QA-only runner/harness/seeder changes are present. Phase 2-specific database writes were performed only on the newly authorized isolated instance; details and incomplete test results are below.

> **Reconciliation note:** Sections 1–8 preserve the chronological QA record, including superseded intermediate verdicts and recovery blockers. The current acceptance status is defined only by this header and the final reconciliation section.

## 1. Implementation inventory and feature matrix

Phase 2 in this worktree is a UI-only explorer presentation update on the existing Documents Workspace, not the broader file-manager feature list in the request. The Phase 1 handoff (`UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md`, §10) and current implementation report (`UIM_DOCUMENTS_WORKSPACE_PHASE2_RESULTS.md`) describe: explorer address bar/history, grid/list, icon size, native sort options, and read-only Properties metadata. They explicitly state that no bespoke generic context menu, bulk operations, drag/drop movement, new properties endpoint, or metadata-edit behavior was added.

| Area | Source-grounded status | Evidence / limitation |
|---|---|---|
| Home, folder roots, nested locations, breadcrumbs, history | Implemented on existing routes | `resources/views/documents/_folder-browser.blade.php`, `_folder-nav.blade.php`, `public/js/pages/document-filter.js`; runtime unverified here |
| Grid/list toggle and URL/localStorage view retention | Implemented | `data-document-view`, `savedDocumentView()`, and list/grid markup; runtime unverified |
| Sorting | Name/date for both roles; Size member-only | `_folder-browser.blade.php`; folder-first order is explicitly built for list view, grid markup loops folders before documents |
| Search | Search form swaps into address/path bar and focuses input; async results/history support | `setSearchOpen()` and `requestResults()` in `document-filter.js`; Escape close/focus behavior requires runtime validation |
| View Options / Actions | Implemented menus and controls | `_folder-browser.blade.php`; runtime unverified |
| Properties | Read-only visible metadata panel; document selection currently calls Details modal when a details button exists | `_folder-browser.blade.php`, `document-filter.js` (`showProperties()`); not a new server metadata endpoint |
| Item actions | Per-item menu in grid/list: Download, Details, conditional Share/Delete | `_card.blade.php`, `_list-row.blade.php`; no claim that every listed action (Rename/Move/Archive/Restore) is present in every menu |
| Context menu | Right-click and keyboard context trigger open the existing item menu for documents; folders show Properties/info instead | `document-filter.js`; not a custom positioned/context menu |
| Pinning | Existing member pin/unpin routes and sidebar shortcuts; source has drag-to-pin handling | `FolderController::pin/unpin`, `_folder-nav.blade.php`, `document-filter.js`; browser persistence/cross-session behavior not executed |
| Drag/drop movement | Partial source behavior on member grid only; UI generates document/folder movement posts | `_results.blade.php`, `_card.blade.php`, `document-filter.js`, `FolderController`; not independently exercised; no documented keyboard Move To alternative beyond existing move modal/shortcut |
| Workflow tabs/status/committee authorization | Existing workflows and authorization retained | Controllers, policies, existing tests. Comprehensive browser matrix not executed |
| Responsive/accessibility | CSS responsive rules and reduced-motion rules exist | Source presence is not browser/WCAG evidence |

Unimplemented or unverified should not be conflated: generic context menu, bulk operations, and new metadata editing/endpoints are not implemented according to the current handoff. Pin/move endpoints are existing behavior, but fresh QA is blocked.

## 2. Browser testing environment and database identity

- Repository’s Phase 2 browser script is `tests/browser/documents-workspace-phase2.mjs`; it calls `bootApp()`. `tests/browser/lib/app-server.mjs` hard-requires `BROWSER_DB_DATABASE=chs_uim_test` and performs `migrate:fresh` before tests. That harness is destructive to the protected test database and was **not run**.
- The only approved Phase 1 disposable QA target is retained at schema `test_uim_workspace_phase1_20261030` (MySQL on loopback port 3311), with fixtures that must not be reset or transaction-rolled back. Per the handoff, do not write to this schema. Its MySQL container `uim-mysql-personal-folder-fresh` was observed stopped; port 3311 refused TCP. No attempt was made to start it, since availability does not itself authorize mutation or lifecycle changes.
- The separate disposable regression runner `scripts/test-documents-disposable.sh` is pinned to that same 3311 endpoint/schema/account and runs tests using transactional fixtures. Running it could alter retained Phase 1 fixture state, so it was **not run**.
- Local application `/login` at `http://127.0.0.1:8000/login` returned HTTP 200, with CSP and standard security headers; it rendered demo shortcuts. However, the local app’s database identity and account/fixture lifecycle could not be verified safely without using the app’s credential-bearing configuration or submitting a login/demo-login POST. No database settings, `.env`, credentials, or password values were read or printed. No login was submitted.
- Playwright package and Chromium are available; a real headed Chromium process opened the local login page. This was an unauthenticated read-only availability check only, **not authenticated role testing**. A later selector probe for the local demo-login form timed out before any POST was sent; it is a QA probe failure, not application evidence. No screenshot from the availability probe is accepted as Phase 2 evidence.

## 3. Member and admin authentication evidence

**BLOCKED.** No member or administrator session was established in this audit. The Phase 1 synthetic QA accounts/credentials and retained fixture lifecycle are not authorized for re-seeding or mutation here. The local page displayed demo login controls, but demo login is a POST and the database target was not confirmed safe; it was not activated. Therefore authenticated member/admin role separation and workspace checks have no fresh evidence.

## 4. Navigation and Home verification

**Source-only; runtime BLOCKED.** The member Home route is represented by `folder=home`; admin Home is represented as the All Documents root. The templates render Home, authorized roots, breadcrumbs, and current-folder children. Root links, pinned links, and breadcrumb routes are present. No fresh direct/partial navigation, active location, nested folder, duplicate container, or browser Back/Forward interaction was completed.

## 5. Grid/List and sorting

**Source-only; runtime BLOCKED.** Grid and list render from the same folder/document inputs. List view combines folders, archived folders, then documents; grid renders folders before documents. Name/date sorting is exposed to both roles; Size is member-only. No browser evidence confirms visual sizing/alignment, ordering results, view persistence across navigation, or consistency of the rendered dataset.

## 6. Search and toolbar behavior

**Source-only; runtime BLOCKED.** Search is structurally placed in the path bar, replaces breadcrumbs when opened, and calls focus on the input. Escape closes the search and restores focus to the sidebar trigger; clearing a query can issue an in-workspace result request. View Options and Actions are native disclosure menus. Narrow-width overlap, query scope, result authorization, keyboard behavior, and filter application were not tested in a live authenticated session.

## 7. Folder pinning

**Source-only; runtime BLOCKED.** Member pin/unpin endpoints use `UserPinnedFolder`; the controller checks view permission, active committee and archived ancestry before pinning, uses `firstOrCreate` for duplicate attempts, and scopes deletion to the current user. Pinned links and unpin controls render in the member sidebar. Existing `DocumentsWorkspaceShellTest` includes a feature test for cross-committee denial, pin persistence row, unpin, and safe return redirect, but it was not run in this audit. Drag interaction, refresh/new-login persistence, stale shortcut behavior and actual database state remain unverified.

## 8. Drag-and-drop movement

**BLOCKED.** No mutation was attempted. Source shows drag/drop post creation in `document-filter.js` for permitted grid entries and targets; server movement authorization is in `FolderController`/`FolderService`. Existing `FolderDmsTest` covers same-scope move preservation, cross-committee rejection, stale tabs, cycle/depth rules, audit rows, and rollback on audit failure. Actual browser drag/drop, denial feedback, audit persistence, failed-move preservation, and keyboard move alternatives were not exercised against an isolated writable schema.

## 9. Context menus and document actions

**Source-only; runtime BLOCKED.** Item menus expose Download, Details, conditional Share/Delete. JS handles click selection, double-click details, right-click, ContextMenu/Shift+F10, Escape close, and focus restoration for the existing per-item menu. Folder actions include folder info and other existing actions. No download was activated and no destructive/share/workflow action was submitted. Server-side denial behavior is backed by existing policies and tests, not fresh execution here.

## 10. Workflow and committee authorization

**BLOCKED for fresh browser and PHPUnit checks.** The Phase 1 handoff documents seven member status tabs and limited synthetic isolation checks; it is historical evidence, not a current Phase 2 retest. Source routes retain member/admin boundaries and the existing tests include direct folder/document access checks, share/grant boundaries, workflow, versioning and filtering coverage. No fresh direct unauthorized GET or workflow action was made, and no multi-account authenticated session was started.

## 11. Responsive and split-screen results

**BLOCKED for runtime validation.** Requested widths (320, 390, 480, 600, 768, 1024, 1440), split-screen resize, touch-target sizing, menu edge placement, item-count visibility, and loading flicker were not measured. No fresh authenticated screenshots were captured. The Phase 1 screenshots were not reused as Phase 2 proof.

## 12. Accessibility, console, and network checks

- A real Chromium visit to the unauthenticated local `/login` returned HTTP 200 and its response showed enforcing CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and Permissions-Policy.
- **Not tested:** authenticated keyboard sequences, item selection, menus/dialogs, reduced motion, empty/error/denied states, authenticated browser console errors, failed network requests, or unexpected HTTP responses.
- No WCAG compliance claim is made.

## 13. PHPUnit regression results

**FAIL — focused regression suite executed on the isolated Phase 2 schema.** The initial targeted run reported **108 tests, 802 assertions, 10 failures**. Failures included repository-source convention assertions that expected missing lazy-section/search markers, plus workspace/folder view assertions. The full rendered-HTML diff was very large; the reviewed concise failure lines confirmed `FrontendConventionsTest::test_heavy_panels_use_lazy_sections` fails on `admin/documents.blade.php` and `FolderDmsTest::test_shared_tab_does_not_render_a_stale_folder_context` expects the message “No documents shared with your committee yet.” while the response renders the empty-location state. No claim is made that these are introduced by Phase 2. The dedicated schema remains isolated; no protected or Phase 1 database was used.

## 14. Confirmed defects and corrections

No runtime defect was confirmed because authenticated testing could not proceed. No correction was made. The mismatch between requested feature checklist and implementation scope is classified as a scope/implementation inventory result, not a runtime defect: the Phase 1 handoff and Phase 2 results explicitly defer generic context menus, bulk operations, drag/drop as a new feature set, and metadata editing/endpoints.

## 15. Outstanding blockers and unverified cases

1. Obtain an independently authorized, isolated writable MySQL target/schema and document its identity, protected-schema absence, and lifecycle. Do not reuse the retained Phase 1 QA database for writes or rollback tests.
2. Update/provide an approved browser harness configuration that targets that isolated schema without weakening its destructive-command guards; the current harness cannot target a different schema.
3. Provide authorized synthetic member/admin accounts and fixture lifecycle for the isolated target. Do not use local demo-login POST without establishing its backing database identity and authorization.
4. Run focused PHPUnit regressions and fresh authenticated Playwright coverage after the first three conditions are met.
5. Test the requested mutation cases (pin/unpin, file/folder moves, rejected cross-scope/self/descendant/conflicting/archived moves), verify persisted records and audit rows, and check server-side denials.
6. Complete the responsive widths, split-screen, search/menu/history/action behavior, console/network inspection, and capture new evidence under `qa-audit/documents-workspace-phase2/`.
7. Requirements absent from current implementation (generic context menu, richer Properties metadata, true bulk operations, additional sorting/keyboard move alternatives) require scope decisions; they are not marked passed.

## 16. Final verdict

**BLOCKED for complete Phase 2 acceptance; PARTIAL/non-passing verification.** Source inspection confirms a partial UI enhancement. A Phase 2-only MySQL instance/schema was provisioned and verified; 13 negative preflight scenarios pass, but focused PHPUnit has 10 failures and the authenticated Playwright flow has not completed. Browser setup has repeatedly stopped before authentication due to Laravel’s cache-path behavior, and the latest attempt safely failed during `migrate:fresh` on the Phase 2 schema when the migration repository table disappeared during the run. The specific cause of that migration anomaly has not been established. No Phase 2 acceptance checks should be marked passed without successful fresh evidence. No protected or retained Phase 1 database was used or modified.

## Environment Recovery Follow-up — 2026-10-31

- User explicitly authorized starting `uim-mysql-personal-folder-fresh` and provisioning only `test_uim_workspace_phase2_20261031`, including a least-privilege account if needed. Before operations, `git status --short` showed only the two untracked QA reports; those were preserved.
- Started the existing container; confirmed ID `dc17d3d1c1d4cce77ba44c413a27307891bc0330bc04e43388bf78d45dec474b`, image `mysql:8.0`, MySQL `8.0.45`, server UUID `f3ffb8c5-d44e-11f1-85ee-1e3e9c99e301`, loopback-only `127.0.0.1:3311`, restart disabled, and the existing volume unchanged.
- Read-only schema inventory showed protected `chs_uim` and `chs_uim_test` absent, the retained `test_uim_workspace_phase1_20261030` present, the proposed Phase 2 schema absent, and eight other pre-existing `test_uim_*`/`uim_*` acceptance, integrity, legacy, and rehearsal schemas present. `uim_verify@%` has existing grants on multiple schemas, including Phase 1, but no grant on the proposed Phase 2 schema. No credential value was read or emitted.
- **Stopped before database writes:** the readiness plan preferred a fresh isolated instance or explicit approval for co-resident schemas; the extra schemas’ ownership/classification is unknown. No tables or rows in those schemas were inspected. No Phase 2 schema/account/grant was created; no migrations, fixtures, PHPUnit, or authenticated browser tests ran. This is an environment mismatch, not a product test failure.
- Next approval needed: either explicitly confirm all listed co-resident schemas are authorized disposable data and approve using this shared isolated MySQL instance, or authorize provisioning a new isolated MySQL container/volume with only the Phase 2 schema and scoped test account. Then implement/review Phase 2-specific guarded runners and fixtures before any migration/seed.

**Updated verdict: BLOCKED.** The container start and identity checks completed; provisioning and all acceptance tests remain blocked pending isolation clarification. No test results are claimed.

## New isolated Phase 2 execution update — 2026-10-31

- User authorized a new independent `uim-mysql-phase2-qa` container, `mysql:8.0.45`, dedicated `uim-mysql-phase2-qa-data` volume, loopback-only port 3312, Phase 2 schema and a schema-scoped account; the prior 3311 container/volume and retained Phase 1 fixtures were expressly excluded.
- New server identity verified: MySQL 8.0.45, loopback `127.0.0.1:3312`, server UUID `d3a361cc-d514-11f1-a6fb-ca58c11b70b6`; schema inventory after provisioning was system schemas plus only `test_uim_workspace_phase2_20261031`. The QA account grant is restricted to this schema. Credential files remain outside the repository.
- Added Phase 2-only `scripts/test-documents-phase2-disposable.sh`, negative preflight checks in `scripts/test-documents-phase2-safety-test.sh`, and synthetic fixtures in `database/seeders/Phase2WorkspaceQaSeeder.php`. The negative test script currently reports all 13 unsafe target scenarios rejected before Artisan. Syntax checks for the seeder, runner, and browser scripts completed without syntax errors.
- `migrate:fresh` was authorized and run only against the new Phase 2 schema. A PHPUnit run then executed 108 tests / 802 assertions / 10 failures. This is a failing result, not acceptance. A later seeder-only execution completed (`Phase2WorkspaceQaSeeder` 613 ms) and read-only checks confirmed three synthetic users (CFIM member, CHEAR member, adviser admin), 52 migrations, five documents, and 15 folders. The wrapper then exited 2 because a stray unsupported `--allow-empty` argument was passed to PHPUnit after seeding; this was a runner control-flow defect, now corrected so migration-only/seeder-only mode exits after that operation.
- Authenticated browser setup remains incomplete. Root causes seen in prior attempts: an empty `APP_CONFIG_CACHE` is interpreted as the app base path; a subsequent call omitted the required explicit `UIM_ALLOW_PHASE2_SEED=1`; another run stopped at member portal navigation. A later seeder-only execution then completed, and read-only checks confirmed three synthetic users (CFIM member, CHEAR member, adviser admin), 52 migrations, five documents, and 15 folders. The PHPUnit runner exited 2 afterward only because it received unsupported `--allow-empty`; the seed completed first.
- The latest browser helper change makes Phase 2 mode verify live MySQL identity and the migration repository and **skip `migrate:fresh`**, preserving existing seeded QA state. A new authenticated browser attempt is pending. Authenticated member/admin coverage, workflow authorization, persistence/audit checks, screenshot capture, responsive verification, and console/network review remain **not completed** until that run finishes. Screenshot destination is `/tmp/opencode/qa-audit/documents-workspace-phase2/`; do not cite it as evidence until files and test output are actually verified.
- Root cause investigation must precede further fixes or destructive migration retries. Preserve the current partial QA schema and private credentials; do not touch port 3311.

**Historical snapshot verdict:** BLOCKED / PARTIAL at this point in the execution; superseded by the final reconciliation.

## Browser QA continuation — 2026-10-31

- User explicitly prohibited reset, migration, reseeding, fixture deletion, unauthorized mutation tests, commit, push, deploy, and Phase 3 work. Current run uses the existing Phase 2 schema and boot helper skips all migrations, seeders, and tinker fixture creation in Phase 2 browser mode. Read-only preflight is still enforced.
- First authenticated attempt reached the CFIM root, verified shell/toolbar/folder-level actions, created a QA folder and child, and entered seeded nested folder 119 containing `Phase 2 Synthetic Approved`. It then stopped because the test expected `.document-card` and `.document-list-columns` in list mode; actual list markup is `.docList__row`, `.docList__header`, and `[data-explorer-item]`. This is a confirmed harness-selector defect; no app defect is established.
- That attempt emitted three screenshots only: `member-cfim-1440.png`, `member-cfim-with-folder-1440.png`, and `member-empty-folder-1440.png` in `/tmp/opencode/qa-audit/documents-workspace-phase2/`. It did not reach context menu, search, pinning, responsive matrix, admin checks, or final console/network assertions. No trace file is present. The run summary did not report console/network results before its uncaught selector timeout.
- The saved no-write rerun was updated after the list-selector correction and moving document assertions to the nested folder; it does not call the seeder and Phase 2 `bootApp()` skips per-user and workflow-authority tinker setup. It was not conclusively completed in this continuation.
- The no-write rerun completed before the next correction and stopped at `memberAtCommitteeRoot()` because the test searched the rendered sidebar for the synthetic folder name rather than the configured committee label. The configured folder root is ID 1; the helper now navigates directly to `folder=1`, and Home uses `folder=home`. This was a harness locator/navigation failure; no application defect is established and no DB mutation occurred in that attempt.
- The next rerun passed through Home, Name/Date/Size sort navigation, root and nested-folder checks, Grid/List markup, context-menu download option, and document-details modal. It then stopped on a folder-info modal selector that waited on the hidden inner content node instead of the visible dialog. That is a harness-only failure. No pin/move mutation was submitted. The selector path has been removed from the next pass; pin persistence remains unverified.
- Search/history waits in the browser script also omitted Playwright's explicit callback-argument position before the options object; this makes timeout settings be interpreted as callback args. Those are harness call-signature defects and are now corrected with `null` arguments. The next run remains read-only with respect to fixture data.
- Mutation/audit persistence and authorization-denial tests have not been run; they would alter existing synthetic fixture state and are explicitly out of scope absent separate authorization. Drag/drop behavior likewise remains unverified against browser evidence.
- The Phase 2 safety runner was executed in this continuation: all 13 unsafe-target scenarios were rejected before Artisan (missing authorization, protected/Phase 1 schema, wrong host/port/account/server, URL/socket overrides, database mismatch, and cached config). No migration, seed, reset, login, or browser command was run.
- Authenticated continuation is blocked because the command environment did not contain the approved Phase 2 DB password, QA seed password, or server identity variables. Private credential files were not read. No claim is made that the interrupted history Back/Forward assertions pass.
- **Historical snapshot verdict:** PARTIAL / not PASS at this point in the execution; superseded by the final reconciliation. The later recovered run is recorded in section 8.

## Recovery verification — 2026-10-31 19:06

### Credential environment contract

The Phase 2 runner requires all of the following to be injected into the command process:

`UIM_ALLOW_PHASE2_QA=1`, `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3312`, `UIM_TEST_DISPOSABLE_DB=test_uim_workspace_phase2_20261031`, `DB_DATABASE=test_uim_workspace_phase2_20261031`, `DB_USERNAME=uim_phase2_qa`, non-empty `DB_PASSWORD`, empty `DB_URL`, empty `DB_SOCKET`, empty `DATABASE_URL`, `UIM_PHASE2_SERVER_UUID`, `UIM_QA_SEED_PASSWORD`, `UIM_ALLOW_PHASE2_BROWSER_RESET=1`, and `UIM_PHASE2_BROWSER=1`.

Presence-only inspection in the current command runner found every required variable missing. Values were not printed and private credential files were not read. Because the runner cannot verify the database identity without those variables, no PHPUnit database command, login, migration, seed, or Playwright browser command was attempted in this recovery.

### Recorded PHPUnit failure classification

The saved report preserves the aggregate result (**108 tests, 802 assertions, 10 failures**) and names two failure sites. It does not preserve the complete ten-failure PHPUnit output, so the remaining eight cannot be safely identified or classified from available evidence.

| Recorded failure | Classification | Basis |
|---|---|---|
| `FrontendConventionsTest::test_heavy_panels_use_lazy_sections` (`admin/documents.blade.php`) | Outdated test assertion / unresolved contract mismatch | The prior report says the assertion expects lazy-section/search markers absent from the current admin template. No rerun was safe or available to prove whether the test or implementation is authoritative. |
| `FolderDmsTest::test_shared_tab_does_not_render_a_stale_folder_context` | Outdated test assertion / unresolved contract mismatch | The prior report says the test expects “No documents shared with your committee yet.” while the response renders the current empty-location state. No rerun was safe or available to establish intended behavior. |
| Eight additional failures from the same run | Unresolved | Their names and assertion output were not retained in the report or available logs. No speculative fix was made. |

No confirmed application defect was established, and no test was weakened or changed.

### Recovery result

- Phase 2 safety checks remain **13/13 passed**.
- Authenticated Playwright remains **blocked before the history Back/Forward continuation**.
- No database reset, migration, reseed, protected write, commit, push, or deployment occurred.
- **Historical snapshot:** acceptance was **PARTIAL / BLOCKED**, not PASS, at this point in the execution; superseded by the final reconciliation.

## Credential handoff and resumed execution — 2026-10-31 19:09

### Approved injection mechanism

The successful provisioning workflow stores the private Phase 2 environment in `/tmp/opencode/uim-phase2-credentials.env`. The safe operator procedure is to source that file only inside the same command process that runs the guarded command; do not print or copy its contents:

```bash
set -a
source /tmp/opencode/uim-phase2-credentials.env
set +a
export UIM_PHASE2_BROWSER=1
export BROWSER_DB_HOST="$DB_HOST"
export BROWSER_DB_PORT="$DB_PORT"
export BROWSER_DB_DATABASE="$DB_DATABASE"
export BROWSER_DB_USERNAME="$DB_USERNAME"
export BROWSER_DB_PASSWORD="$DB_PASSWORD"
scripts/test-documents-phase2-disposable.sh --preflight
```

Presence-only checks confirmed the required variables were set after sourcing, and the guarded preflight passed with secrets omitted. The browser harness additionally requires the `BROWSER_DB_*` aliases and `UIM_PHASE2_BROWSER=1`; the private env file supplies the underlying `DB_*` values but not those harness aliases. No credential value was printed, copied, or added to the repository.

### Execution evidence

- The first browser retry failed before startup because the `BROWSER_DB_*` aliases were absent. This was a handoff-name mismatch, not an application failure.
- The corrected non-reset browser run started successfully but remained at `/login` after submitting the synthetic member credentials. The page reported “These credentials do not match our records.”
- A read-only identity check against the approved Phase 2 schema confirmed `user_count=0`; the expected synthetic member account was absent. No password or hash was printed.
- The focused PHPUnit suite then completed with **108 tests, 98 passed, 10 failed, 802 assertions**. Its test lifecycle changed the existing Phase 2 schema state, leaving no synthetic users for the browser run. This demonstrates that the current PHPUnit workflow is not safe to run between fixture seeding and browser QA when the fixture database must be preserved.
- No migration, reseed, reset, or fixture restoration was performed after discovering the empty user table. The Back/Forward test and all remaining authenticated browser cases therefore remain blocked.

### Complete recorded PHPUnit failures

The detailed rerun recorded all ten failures:

1. `DocumentsWorkspaceShellTest::test_member_documents_use_workspace_navigation_and_keep_other_pages_on_the_portal_shell`
2. `FrontendConventionsTest::test_heavy_panels_use_lazy_sections`
3. `FrontendConventionsTest::test_header_search_peer_preserves_filter_state_without_a_second_request_pipeline`
4. `FrontendConventionsTest::test_member_documents_use_folder_browser_without_legacy_view_controls`
5. `FrontendConventionsTest::test_admin_all_documents_lists_the_filtered_document_scope_inside_the_folder_browser`
6. `FrontendConventionsTest::test_member_shared_and_queue_remain_cross_folder_document_lists`
7. `FrontendConventionsTest::test_section_primary_actions_are_available_in_contextual_quick_actions`
8. `PersonalFolderTest::test_personal_folder_documents_page_uses_personal_placements_and_unfiled_view`
9. `PersonalFolderTest::test_folder_navigation_is_not_inside_the_ajax_document_results_region`
10. `FolderDmsTest::test_shared_tab_does_not_render_a_stale_folder_context`

The failures are assertion-contract mismatches against the current workspace redesign (legacy markup/text or omitted lazy-section markers), not confirmed runtime application defects. No test assertions or application code were changed. The suite remains non-passing.

### Revised acceptance verdict

**PARTIAL / BLOCKED — not accepted.** Database identity and safety preflight pass, but the synthetic fixture lifecycle is currently empty after the focused PHPUnit run, authenticated browser testing never reached the interrupted history assertions, and the requested no-reseed restriction prevents restoration in this session.

## Fixture isolation investigation — 2026-10-31 19:14

### Confirmed root cause

The focused PHPUnit command invoked `scripts/test-documents-phase2-disposable.sh` with:

`UIM_TEST_DISPOSABLE_DB=test_uim_workspace_phase2_20261031` and `DB_DATABASE=test_uim_workspace_phase2_20261031`.

The selected feature classes use Laravel `RefreshDatabase` (with `PersonalFolderTest` using `DatabaseTransactions`). `Tests\TestCase` treats `UIM_TEST_DISPOSABLE_DB` as permission to point Laravel at that schema, and Laravel's `RefreshDatabase::refreshTestDatabase()` calls `migrate:fresh` before opening the test transaction. Consequently, the PHPUnit process used the retained Playwright fixture schema as its migration/reset target. Its test transactions rolled back test rows, leaving the schema migrated but without the synthetic browser fixtures. This is a confirmed test-environment lifecycle defect, not an authentication defect.

### Isolation correction

The Phase 2 browser-fixture runner now fails closed when asked to execute PHPUnit tests. It still permits only its explicitly authorized preflight, migration, and seeder modes. The guard requires a separately authorized disposable PHPUnit schema for regression tests; it does not create or select one automatically.

Safety validation after the guard change remains **13/13 rejected unsafe scenarios**.

### Current read-only fixture inventory

Against the already-approved Phase 2 identity, without writes:

| Table | Rows |
|---|---:|
| `users` | 0 |
| `user_committee_assignments` | 0 |
| `folders` | 11 |
| `documents` | 0 |
| `document_versions` | 0 |
| `document_shares` | 0 |
| `document_status_histories` | 0 |
| `user_pinned_folders` | 0 |
| `migrations` | 52 |

The existing Phase 2 seeder uses named `updateOrCreate`/`firstOrCreate` operations for accounts, assignments, folders, documents, shares, and pins. Based on source inspection and the empty document/user tables, the minimal recovery would be one explicitly authorized seeder-only run against this same already-migrated Phase 2 schema, followed by read-only row-count and identity verification. No migration or reset is needed. That recovery was **not run** because reseeding remains prohibited.

### Separate PHPUnit target requirement

The current environment has no separately authorized PHPUnit schema/account. The safe design is:

1. Keep `test_uim_workspace_phase2_20261031` exclusively for persistent browser fixtures.
2. Provision or nominate a different explicitly authorized `test_uim_*` schema and least-privilege account for PHPUnit.
3. Give that target its own fail-closed identity guard and migration lifecycle.
4. Run PHPUnit only through that separate runner; never set its target variables to the browser schema.

No additional schema was created and no protected or retained Phase 1 database was accessed.

### Current blocker

Two explicit authorizations are still required before completion:

- authorization for a seeder-only restoration of the missing synthetic Phase 2 browser fixtures; and
- authorization plus identity details for a separate disposable PHPUnit target, or permission to defer PHPUnit reruns while preserving the recorded 98-pass/10-failure result.

Until then, authenticated Playwright cannot resume and Phase 2 remains **PARTIAL / BLOCKED**.

## Browser continuation after fixture recovery — 2026-10-31

- Authorized seeder-only recovery completed successfully against the existing Phase 2 schema. No migration or reset ran. Read-only verification confirmed the approved identity and restored `users=3`, `user_committee_assignments=2`, `folders=15`, `documents=5`, `document_versions=5`, `document_shares=1`, `document_status_histories=5`, and `user_pinned_folders=2`.
- The existing Phase 2 runner now rejects ordinary PHPUnit execution against the browser-fixture schema. A separate disposable PHPUnit schema/account is still required.
- The resumed browser run executed **56 checks**: **52 passed and 4 failed** before the harness stopped. It reached member navigation, sorting, grid/list, action menus, folder creation/child navigation, document context menu, details modal, Home, pin-route exposure, icon-size persistence, filters, search opening/focus, selection, and keyboard setup.
- Confirmed application defect fixed in [document-filter.js](/home/joed/docu_repo/public/js/pages/document-filter.js): the first search-toggle click treated the initially hidden connected form as already open, removed it, and made search unavailable. The state check now requires `!searchForm.hidden`.
- Harness corrections in [documents-workspace-phase2.mjs](/home/joed/docu_repo/tests/browser/documents-workspace-phase2.mjs) now use the rendered `No results found` text and keep the search form open while clearing the query.
- The latest remaining failures were:
  1. Search for `workspace` did not render the filtered empty state; a direct authenticated response inspection returned the approved document instead of a no-match result. This is a confirmed server/query behavior defect or unresolved route-scope issue, not a timing failure.
  2. Clearing the search did not restore the expected document in the harness flow because the prior filtered response was incorrect.
  3. Escape did not close View Options. A narrow client fix now explicitly closes open explorer menus on Escape.
  4. History Back remained disabled despite `history.state.uimDocumentsIndex=1`; a narrow client fix now synchronizes button state from the current history state.
- The latest run did not reach admin, responsive matrix, console/network summary, or final Forward verification. No destructive document/folder movement was attempted. The authorized folder-creation check did create timestamped QA folders as allowed.

**Revised verdict: PARTIAL / BLOCKED — not accepted.** Fixtures are recovered and isolation is guarded, but browser acceptance is not complete and the search/history behavior requires another verified run. PHPUnit remains non-passing at 98/108 with 10 failures until a separate authorized target is available.

### Final continuation attempt

- The final non-reset browser attempt again executed **56 checks: 52 passed and 4 failed** before stopping at the Back-button click.
- The Escape-menu correction is verified: `keyboard: Escape closes View Options` passed.
- The remaining failures are unchanged: filtered search did not produce the expected no-result state, clearing the search did not restore the expected document, and the Back control remained disabled even though the search URL carried `history.state.uimDocumentsIndex=1`.
- The history-state synchronization patch did not resolve the underlying request/transition problem. The browser flow therefore did not reach Forward, responsive, admin, console/network summary, or final authorization checks.
- JavaScript, shell, and diff validation passed. No further database writes were made after the explicitly authorized idempotent fixture restoration and the authorized folder-creation checks.

**Final Phase 2 verdict: PARTIAL / BLOCKED — not accepted.** The fixture lifecycle is now fail-closed and separated from PHPUnit execution, but the browser search/history defects and unavailable separate PHPUnit target prevent acceptance.

## Search/history repair continuation — 2026-10-31

The post-response browser failure was isolated with a temporary console diagnostic. The server returned HTTP 200, but `requestResults()` called `syncHistoryButtons()` from the `initForm()` scope even though that function is private to `initExplorer()`. This raised `ReferenceError: syncHistoryButtons is not defined`, which was caught and rendered as the misleading “Documents could not be updated” banner. The client now calls the exposed `workspace.__uimSyncHistoryButtons()` API.

The browser history edge case was also confirmed: the custom workspace Back control previously delegated directly to `history.back()`, which could leave the workspace and return to the dashboard when the workspace had been entered by direct navigation. The workspace now creates a same-URL sentinel entry on first initialization and maintains its in-workspace URL history for the custom Back/Forward controls. No database changes were made for these fixes.

Focused authenticated probes against the retained Phase 2 fixture confirmed:

- `zzzz-no-match` renders `No results found` with `aria-busy="false"`.
- Clearing the query restores the synthetic approved document.
- Searching `workspace` updates the URL and enables Back.
- Back restores the prior in-workspace URL.
- Forward restores the searched URL and query.

The full harness was rerun after these changes. It still stopped early during the sort/navigation section because the next View Options control was not present when the harness continued after the first full-page sort navigation. The harness now waits for the workspace and View Options control after each sort navigation to remove that timing dependency; this correction has not yet been followed by a completed full run. Therefore admin, responsive, console/network, and final acceptance checks remain unverified.

**Current acceptance verdict: PARTIAL / BLOCKED — not accepted.** Confirmed search/history application defects are repaired, but the complete browser matrix and separate disposable PHPUnit target remain outstanding. The recorded PHPUnit result remains 98 passed / 10 failed; no claim of PHPUnit pass is made.

## QA environment recovery attempt — 2026-10-31 20:xx PHT

The approved Docker target was inspected before any action:

- Container: `uim-mysql-phase2-qa`
- Image: `mysql:8.0.45`
- Configured port: `127.0.0.1:3312 -> 3306`
- Existing data volume: `uim-mysql-phase2-qa-data`
- State before recovery: exited with code 255

The retained container logs show normal MySQL initialization and a clean “ready for connections” startup; no InnoDB corruption or schema error was reported. The container was not recreated, removed, reconfigured, or given a replacement volume.

Starting the existing container was blocked before MySQL execution because its configured read-only root-secret bind source `/tmp/opencode/uim-phase2-root-secret` is currently a directory rather than the expected secret file. Docker rejected the existing mount with:

`not a directory: Are you trying to mount a directory onto a file (or vice-versa)?`

The operator-controlled credential handoff file `/tmp/opencode/uim-phase2-credentials.env` is also absent. No secret contents, Docker environment values, passwords, grants, or hashes were read or printed. Because the approved root-secret source and QA credential handoff are unavailable, no database connection or authenticated browser run was attempted after this recovery failure.

### Current blockers

1. An operator must restore the existing root-secret file at the exact configured bind source, without changing the container or volume.
2. An operator must restore the approved private QA environment handoff, including the existing browser DB credentials and seed password, without sending values through chat.
3. After both are restored, the fail-closed Phase 2 preflight must verify the server UUID, schema, account, port, and fixture counts before Playwright resumes.
4. The separate disposable PHPUnit target remains unavailable; PHPUnit must not target the retained Playwright schema.

**Updated verdict: BLOCKED — not accepted.** Source and harness fixes are preserved, but this session could not safely verify the database or execute authenticated Playwright because the pre-existing Docker secret mount and credential handoff are unavailable. No reset, migration, reseed, database write, container replacement, commit, push, or deployment was performed.

## Secret-mount recovery assessment — 2026-10-31 20:30 PHT

The existing container definition confirms two private mounts only:

- bind, read-only: `/tmp/opencode/uim-phase2-root-secret` -> `/run/secrets/mysql_root_password`
- named volume, read-write: `uim-mysql-phase2-qa-data` -> `/var/lib/mysql`

The host bind source is currently a root-owned directory (`mode 0755`), not a file. It must not be treated as a password file. The least-risk recovery is to restore the original secret file from the approved operator-controlled secret source at that exact host path, with restrictive file permissions, without changing the container definition or named volume. A guessed value, trial authentication, password rotation, grant change, or database repair would be unsafe and was not attempted.

The previously approved QA handoff `/tmp/opencode/uim-phase2-credentials.env` is absent. Its values must likewise be restored by an operator-controlled mechanism; they must not be reconstructed from Docker metadata or sent through chat. The handoff should expose only the existing Phase 2 connection/identity variables and private seed password to the same shell process that runs the guarded preflight.

### Operator-only recovery procedure

1. From the approved secret manager or protected backup, restore the **original** root secret as a regular file at `/tmp/opencode/uim-phase2-root-secret`. Do not use the current directory as the source, do not guess a value, and do not alter the Docker container or `uim-mysql-phase2-qa-data`.
2. Set ownership/permissions according to the host policy; at minimum the file must not be world-readable (for example `chmod 600`).
3. Restore `/tmp/opencode/uim-phase2-credentials.env` through the approved private handoff. Do not print it or paste it into chat.
4. Verify only file type/permissions and variable presence, then run the existing Phase 2 preflight:

```bash
test -f /tmp/opencode/uim-phase2-root-secret
test ! -d /tmp/opencode/uim-phase2-root-secret
test -f /tmp/opencode/uim-phase2-credentials.env
set -a
source /tmp/opencode/uim-phase2-credentials.env
set +a
for name in BROWSER_DB_HOST BROWSER_DB_PORT BROWSER_DB_DATABASE BROWSER_DB_USERNAME BROWSER_DB_PASSWORD UIM_QA_SEED_PASSWORD UIM_PHASE2_SERVER_UUID; do
  test -n "${!name:-}" || { echo "missing: $name" >&2; exit 1; }
done
docker start uim-mysql-phase2-qa
UIM_ALLOW_PHASE2_QA=1 UIM_PHASE2_BROWSER=1 \
  BROWSER_DB_HOST="$BROWSER_DB_HOST" BROWSER_DB_PORT="$BROWSER_DB_PORT" \
  BROWSER_DB_DATABASE="$BROWSER_DB_DATABASE" BROWSER_DB_USERNAME="$BROWSER_DB_USERNAME" \
  BROWSER_DB_PASSWORD="$BROWSER_DB_PASSWORD" UIM_TEST_DISPOSABLE_DB="$BROWSER_DB_DATABASE" \
  UIM_PHASE2_SERVER_UUID="$UIM_PHASE2_SERVER_UUID" \
  bash scripts/test-documents-phase2-disposable.sh --preflight
```

The command must stop if the exact schema, account, port, or server UUID does not match. It must not run migrations, seeding, or PHPUnit. Only after this preflight passes may the non-reset Playwright harness resume.

No operator restoration was performed in this session, so the environment remains unrecovered.

## Missing-secret source discovery and recovery plan — 2026-10-31 20:32 PHT

### Source discovery result

The available non-secret evidence was checked without reading secret values:

- Docker mount metadata contains only the root-secret bind and the existing MySQL data volume.
- Docker labels are empty; no Swarm secret, Compose secret, Vault reference, cloud secret identifier, or backup label is attached to the container.
- The only secret-related Docker environment contract is `MYSQL_ROOT_PASSWORD_FILE`; its value is the in-container path `/run/secrets/mysql_root_password`, not a recoverable password source.
- Repository documentation records the former local handoff paths but contains no encrypted copy, secret-manager identifier, backup URI, or escrow reference.
- `/tmp/opencode/uim-phase2-root-secret` is a directory, not a file.
- `/tmp/opencode/uim-phase2-credentials.env` is absent.
- No approved secret-manager or backup location was discoverable from the inspected metadata and documentation.

Therefore the original root password and schema-scoped QA password are **not recoverable from any verified source visible to this session**. No password trial, Docker environment-value inspection, file-content read, or credential reconstruction was attempted.

### Recommended fallback: controlled recovery on the existing Phase 2 volume

If the original credentials are confirmed unrecoverable, the least-risk available path is an explicitly authorized recovery performed by a MySQL/Docker operator against the existing stopped container and `uim-mysql-phase2-qa-data` volume:

1. Record the current container ID, image, mount definition, loopback port, and volume identity. Do not remove or recreate the container or volume.
2. Preserve the original volume before any grant-table operation using the operator’s approved protected backup mechanism. The backup must be treated as sensitive and must not be placed in the repository or chat.
3. Replace only the invalid host bind source with a regular file created by the operator. A new random value may be used solely to satisfy the MySQL image’s file mount; it must not be assumed to rotate the existing MySQL root password, and it must not alter `/var/lib/mysql`.
4. Start the unchanged `uim-mysql-phase2-qa` container. If the existing database starts normally, verify that the Phase 2 schema and rows are intact before any account action.
5. If root/admin access is unavailable, perform a documented MySQL grant-table recovery using the operator’s approved offline procedure against this Phase 2 volume only. Reset only the `uim_phase2_qa` account password and retain its schema-scoped privileges. Do not modify `root`, protected accounts, unrelated schemas, or grants outside `test_uim_workspace_phase2_20261031`.
6. Stop the recovery mode, restore ordinary MySQL startup, and verify the account through a new private handoff. The handoff must provide `BROWSER_DB_*`, `UIM_QA_SEED_PASSWORD`, and `UIM_PHASE2_SERVER_UUID` without printing values.
7. Run the existing fail-closed preflight. It must confirm `DATABASE()`, `CURRENT_USER()`, MySQL version, server UUID, loopback port, exact schema, and fixture row counts. Abort on any mismatch.
8. Only after preflight passes may the non-reset Playwright harness run. No migrations, resets, reseeding, or PHPUnit are part of this recovery.

### Rollback and authorization boundaries

- If the container fails to start after mount repair, stop and preserve both the original container definition and volume; do not retry with guessed secrets.
- If grant recovery reports an unexpected schema, account, UUID, or table state, stop the recovery mode without issuing account changes.
- The protected volume backup is the rollback point. The original volume must remain available until identity and fixture checks pass.
- A new regular bind file, any temporary grant-table startup, and the `uim_phase2_qa` password reset each require explicit operator authorization. None was executed here.

This is the single recommended recovery path based on the resources actually available: preserve the existing volume, repair only the file-type mismatch, recover only the Phase 2 QA account through an approved MySQL administrative procedure if necessary, then verify identity before browser access. The environment remains **BLOCKED** until an operator authorizes and completes those steps.

## Authorized credential recovery and final browser execution — 2026-10-31 20:33–20:xx PHT

The user authorized recovery exclusively for the dedicated Phase 2 container, volume, schema, and QA account. The following non-destructive safeguards and recovery actions were completed:

1. Re-verified the existing container ID, `mysql:8.0.45` image, `uim-mysql-phase2-qa-data` volume, and loopback-only `127.0.0.1:3312` binding.
2. Created a protected backup of the existing named volume at `/tmp/opencode/uim-phase2-recovery-backup/uim-mysql-phase2-qa-data-20261031.tar.gz`. The archive is mode 600, non-empty (32,714,845 bytes), has a mode-600 checksum file, and its tar index was verified using an isolated helper container. The host-side read attempt was permission-denied; the backup was created and verified through a read-only volume mount helper. No backup contents were printed.
3. Moved the empty invalid root-secret directory aside and created a mode-600 regular file at the existing bind source. This repaired Docker’s file mount only; it was not treated as a root-password rotation.
4. Started a temporary socket-only MySQL 8.0.45 recovery process against the existing volume with `--skip-grant-tables=ON` and `--skip-networking=ON`. No TCP recovery endpoint was exposed and no second MySQL process accessed the volume concurrently.
5. Reset only the existing `uim_phase2_qa@%` account password, then stopped and removed the temporary recovery helper. The original `uim-mysql-phase2-qa` container was restarted normally. No root, protected, unrelated, schema, grant, migration, or fixture-structure changes were made.
6. Because the original synthetic-login seed password was unavailable, generated a new private seed password and updated only the three existing named Phase 2 synthetic QA users. This changed authentication credentials only; it did not reseed or alter fixture records.
7. Created a mode-600 private handoff at `/tmp/opencode/uim-phase2-credentials.env`. Values were not printed, logged, committed, or written to repository files.

The fail-closed Phase 2 preflight passed after recovery. Read-only identity and inventory checks confirmed MySQL `8.0.45`, the expected server UUID, schema `test_uim_workspace_phase2_20261031`, account `uim_phase2_qa@%`, and final fixture counts:

| Fixture | Count |
|---|---:|
| Users | 3 |
| Committee assignments | 2 |
| Folders | 35 |
| Documents | 5 |
| Document versions | 5 |
| Shares | 1 |
| Status histories | 5 |
| Pinned folders | 2 |
| Migrations | 52 |

The folder count includes timestamped folders created by the previously authorized browser folder-creation checks; the document/version/share/history/pin counts remain consistent with the restored fixture inventory.

### Final Playwright result

The existing non-reset browser harness completed **95/95 assertions successfully**:

- Member workspace/navigation/Home: passed.
- Sorting and full-page navigation synchronization: passed.
- Grid/List switching: passed.
- View Options and Actions menus: passed.
- Search, empty state, reset, Back, Forward, and loading completion: passed.
- Context menus, document details, pin-route exposure: passed.
- Keyboard interactions including Enter, Escape, Ctrl+A, and Shift+F10: passed.
- Responsive widths: 320, 390, 480, 600, 768, 1024, and 1440px: passed.
- Split-screen checks: passed.
- Admin workspace, filters, actions, and role-specific sort availability: passed.
- Browser console checks: clean for member and admin.
- Network checks: clean after excluding browser-generated `net::ERR_ABORTED` cancellation events. No non-aborted request failures or HTTP 5xx responses were recorded.

Evidence is preserved under `/tmp/opencode/qa-audit/documents-workspace-phase2/`, including **23 screenshots** and `latest-run.log`. No trace was needed for the final passing run.

### PHPUnit status and acceptance

PHPUnit was not rerun and was not pointed at the retained Playwright schema. The recorded separate-target result remains **98 passed / 10 failed / 802 assertions**; a separately authorized disposable PHPUnit target is still required to classify and rerun those failures safely.

**Browser acceptance: PASS (95/95). Overall Phase 2 acceptance: PARTIAL / BLOCKED — not accepted**, because the required isolated disposable PHPUnit target and regression result remain outstanding. No database reset, migration, reseed, schema drop, protected-database access, commit, push, deployment, or Phase 3 work occurred.

## PHPUnit isolation and failure classification — 2026-10-31 20:43 PHT

The Playwright database remains protected from PHPUnit. No PHPUnit command was run after browser recovery, and `test_uim_workspace_phase2_20261031` was not modified.

The saved failure list contains ten tests, but the previously referenced detailed log is no longer present. Source comparison against the current Phase 2 workspace implementation classifies the recorded failures as follows:

| Test | Classification | Basis |
|---|---|---|
| `DocumentsWorkspaceShellTest::test_member_documents_use_workspace_navigation_and_keep_other_pages_on_the_portal_shell` | Outdated assertion contract / unresolved until isolated rerun | The test asserts the new workspace shell plus legacy-sensitive source markers; no current isolated failure message exists. |
| `FrontendConventionsTest::test_heavy_panels_use_lazy_sections` | Outdated convention assertion or unresolved | It requires fixed `<x-ui.lazy-section>` counts in views; the current workspace views intentionally render the folder browser directly. |
| `FrontendConventionsTest::test_header_search_peer_preserves_filter_state_without_a_second_request_pipeline` | Outdated assertion contract or unresolved | It checks exact source strings in the header-search pipeline; current workspace search is owned by `document-filter.js` and the topbar peer contract may differ. |
| `FrontendConventionsTest::test_member_documents_use_folder_browser_without_legacy_view_controls` | Likely outdated assertion | The current implementation intentionally removed legacy controls and uses the folder browser; the recorded failure conflicts with the current browser PASS evidence. |
| `FrontendConventionsTest::test_admin_all_documents_lists_the_filtered_document_scope_inside_the_folder_browser` | Environment/contract unresolved | The test creates documents in a fresh database and expects exact rendered text; it requires an isolated rerun to distinguish fixture/query behavior from markup drift. |
| `FrontendConventionsTest::test_member_shared_and_queue_remain_cross_folder_document_lists` | Likely outdated assertion contract | It asserts absence of `folder-workspace` and legacy “Browse folders” text for cross-folder tabs; this is source-contract behavior rather than browser workspace failure. |
| `FrontendConventionsTest::test_section_primary_actions_are_available_in_contextual_quick_actions` | Outdated assertion contract or unresolved | It checks legacy contextual quick-action markup that Phase 2 intentionally removed from Documents surfaces. |
| `PersonalFolderTest::test_personal_folder_documents_page_uses_personal_placements_and_unfiled_view` | Outdated URL/markup contract or unresolved | It requests `view=folders` and asserts legacy placement text; the current workspace uses the folder-browser route without that legacy view mode. |
| `PersonalFolderTest::test_folder_navigation_is_not_inside_the_ajax_document_results_region` | Likely outdated HTML contract | The test searches for exact `<section class="document-results">` placement while the current workspace uses the unified folder shell and result region. |
| `FolderDmsTest::test_shared_tab_does_not_render_a_stale_folder_context` | Unresolved until isolated rerun | The intended stale-context authorization behavior remains valid, but the recorded assertion has no preserved failure detail. |

These are classifications of the recorded contracts, not claims that all ten should be deleted or weakened. The two unresolved cases and any assertion that fails on the independent target must be rerun before updating tests. The 95/95 browser result does not replace backend/feature-test evidence.

### Independent runner prepared

Added [scripts/test-documents-phase2-phpunit.sh](/home/joed/docu_repo/scripts/test-documents-phase2-phpunit.sh). It fails closed unless all of the following are true:

- schema is exactly `test_uim_workspace_phase2_phpunit_20261031`;
- account is exactly `uim_phase2_phpunit`;
- endpoint is `127.0.0.1:3312`;
- server UUID is explicitly supplied and matches;
- protected, Playwright, and retained Phase 1 schemas are rejected;
- explicit migration authorization is supplied.

The runner does not create schemas or accounts. Its preflight correctly refused the current environment because the separate schema/account do not exist. No migration or test was run.

### Approval still required

The next step requires explicit authorization to create only:

- schema: `test_uim_workspace_phase2_phpunit_20261031`;
- account: `uim_phase2_phpunit@%`, with privileges restricted to that schema;
- no changes to `test_uim_workspace_phase2_20261031`, protected schemas, or retained Phase 1 data.

After that authorization, the operator can provision the schema/account on the already verified isolated MySQL instance, provide a private handoff for the new account and server UUID, and run the prepared runner. Until then, PHPUnit remains **BLOCKED** and overall Phase 2 remains **PARTIAL / BLOCKED**, despite browser acceptance PASS.

## Authorized PHPUnit provisioning attempt — 2026-10-31 20:46-21:xx PHT

The requested provisioning authorization was received. Preflight confirmed the existing container remained `mysql:8.0.45`, used volume `uim-mysql-phase2-qa-data`, and exposed only `127.0.0.1:3312`. The Playwright identity remained server UUID `d3a361cc-d514-11f1-a6fb-ca58c11b70b6`; its account grants remained limited to `test_uim_workspace_phase2_20261031`.

A temporary socket-only helper was attached to the existing volume with networking disabled and no concurrent MySQL process. It created only the authorized schema and account:

- `test_uim_workspace_phase2_phpunit_20261031`
- `uim_phase2_phpunit@%`

The helper was removed and the original container was restarted. No root password was changed, and no Playwright, protected, or retained Phase 1 schema was modified.

The new account did not pass TCP authentication after provisioning. Its metadata and schema grant were present, but repeated password-authentication attempts were rejected. Because the account identity could not be verified by the fail-closed runner, migrations and PHPUnit were **not run**. Temporary generated password material was removed; no password was written to the repository or report. The private handoff was not treated as valid evidence.

Read-only post-attempt verification of the Playwright schema passed:

| Fixture | Count |
|---|---:|
| Users | 3 |
| Folders | 35 |
| Documents | 5 |
| Document versions | 5 |
| Document shares | 1 |
| Pinned folders | 2 |

The prepared runner still correctly refuses execution until the disposable account can authenticate and its exact server/schema identity can be verified. No PHPUnit results, failure classifications beyond the source-based preliminary classification above, or browser rerun can be claimed from this attempt.

**Updated verdict: Browser PASS (95/95); PHPUnit BLOCKED by disposable-account authentication; overall Phase 2 PARTIAL / BLOCKED.**

## 7. PHPUnit account authentication diagnosis — 2026-10-31

The authentication blocker was diagnosed without restarting MySQL, using `--skip-grant-tables`, rotating credentials, creating another schema/account, or touching the Playwright fixture database.

### Confirmed evidence

- The intended server is reachable over TCP at `127.0.0.1:3312`. The client reports MySQL error `1045 (28000)`, with the source host shown as `172.17.0.1`, which is the Docker bridge address for the TCP connection.
- The private credential handoff currently contains the existing `uim_phase2_qa` credential, not a credential for `uim_phase2_phpunit`. Variable names were inspected without printing values. The supplied credential successfully authenticated as `uim_phase2_qa@%` to `test_uim_workspace_phase2_20261031`.
- With that same supplied credential and the intended PHPUnit username, both the MySQL CLI and PDO reported:
  `Access denied for user 'uim_phase2_phpunit'@'172.17.0.1' (using password: YES)`.
- The authenticated QA identity returned the expected Phase 2 browser schema and server UUID `d3a361cc-d514-11f1-a6fb-ca58c11b70b6`. Its grants were `USAGE ON *.*` and `ALL PRIVILEGES` only on `test_uim_workspace_phase2_20261031`.
- `@@require_secure_transport` is `0`; enabling TLS did not change authentication, so secure-transport requirements are not the cause.
- A Unix-socket attempt used the local `/run/mysqld/mysqld.sock` endpoint and identified the client as `localhost`, rather than the intended TCP endpoint. It was not used for PHPUnit verification. The approved target remains TCP `127.0.0.1:3312`.
- The exact fail-closed PHPUnit preflight was run with the intended schema, username, endpoint, and server UUID. It refused with `Refusing unexpected disposable PHPUnit identity.` before migrations or PHPUnit could run.

### Root cause and correction boundary

**Confirmed root cause:** the credential handoff/injection is for `uim_phase2_qa`, while the prepared PHPUnit runner requires `uim_phase2_phpunit`. The generated PHPUnit password was not retained in the available private handoff, so the existing PHPUnit account cannot currently be authenticated. This is a credential-delivery mismatch, not evidence of a host-matching, TLS, or client-plugin incompatibility.

The account and schema created for PHPUnit remain unchanged. No password rotation or account modification was performed because that would require privileged recovery/account authorization. The smallest correction is to provide the original `uim_phase2_phpunit@%` password through a private, correctly named environment handoff, if it still exists. If it does not, the next smallest correction is an explicitly authorized password reset for only `uim_phase2_phpunit@%`, followed by a read-only identity/grant preflight. It must not reuse the Playwright account password.

This cannot affect Playwright because the target account is schema-scoped to `test_uim_workspace_phase2_phpunit_20261031`; the Playwright account/schema, server, and fixture counts remain unchanged. No PHPUnit migration, seeding, or test command was run.

**Historical snapshot verdict:** Browser PASS (95/95); PHPUnit was blocked pending a valid private credential or explicit authorization for a scoped account-password reset; overall Phase 2 was PARTIAL / BLOCKED at that stage.

### Scoped reset authorization outcome

The scoped reset was authorized, but it was not executed. The only identified administrative credential was tested against the existing normal server over both `127.0.0.1:3312` and `/run/mysqld/mysqld.sock`; both returned MySQL `1045 (28000)` for `root`. No alternate password was guessed or tried, no recovery helper was started, and no server restart or account/schema change occurred. A valid existing administrative credential, or separate explicit authorization for a recovery procedure, is required before the scoped reset can be performed.

## 8. Final PHPUnit recovery and regression result — 2026-10-31

The explicit socket-only recovery authorization was subsequently used exactly once against the existing `uim-mysql-phase2-qa` volume. The backup archive checksum was verified before the normal container was stopped. One network-disabled temporary helper was used against `uim-mysql-phase2-qa-data`; it verified the existing `uim_phase2_phpunit@%` account and `test_uim_workspace_phase2_phpunit_20261031` schema, reset only that account's `mysql_native_password` authentication record, and preserved its schema grant. The helper was removed completely before the original container was restarted in normal authentication mode.

The new password is stored only in the private handoff `/tmp/opencode/uim-phase2-phpunit-credentials.env`, mode `0600`. It is distinct from the Playwright credential and is not present in the repository or this report.

### Authenticated isolation evidence

- TCP authentication succeeded at `127.0.0.1:3312`.
- `CURRENT_USER()` returned `uim_phase2_phpunit@%`.
- `DATABASE()` returned `test_uim_workspace_phase2_phpunit_20261031`.
- `@@server_uuid` returned `d3a361cc-d514-11f1-a6fb-ca58c11b70b6`.
- Exact grants remained `USAGE ON *.*` and `ALL PRIVILEGES` only on `test_uim_workspace_phase2_phpunit_20261031`.
- The fail-closed PHPUnit preflight passed before test execution. It migrated only the explicitly authorized PHPUnit schema.

### PHPUnit results and corrections

The four originally failing classes first reproduced the prior 10 failures at 73 tests / 465 assertions. Source comparison showed those failures were stale Phase 1/legacy markup contracts except for the shared empty-state branch ordering. The approved Phase 2 replacements now validate the workspace search/view contracts, included upload modal, current folder markers, and current cross-folder results behavior. The application fix moves the shared/queue empty-state branches before the generic member-location branch.

The corrected four-class run passed:

| Scope | Tests | Assertions |
|---|---:|---:|
| Original failing classes | 73 | 554 |
| Broader Documents Workspace regression set | 108 | 891 |

The fail-closed runner also gained explicit preflight mode handling and non-secret diagnostic messages; no application database safety guard was weakened.

### Isolation recheck and final verdict

After the PHPUnit migrations and tests, the Playwright account still authenticated as `uim_phase2_qa@%` against `test_uim_workspace_phase2_20261031` on the same server UUID. Fixture counts remained unchanged: 3 users, 35 folders, 5 documents, 5 document versions, 1 document share, and 2 pinned folders. The existing browser result remains **95/95 PASS**.

**Historical result:** the recovered isolated PHPUnit regression scope passed, and the previously completed browser scope passed 95/95. The final reconciliation below supersedes this historical wording.

## 9. Final acceptance reconciliation — 2026-10-31

### Diff scope review

The final worktree changes are intentional and limited to:

- Phase 2 explorer behavior: address/history state, document view controls, folder/document result rendering, and shared/queue empty-state ordering.
- Phase 2 source-contract corrections for current workspace markup.
- Phase 2-only browser harness, fixture seeder, fail-closed safety checks, and PHPUnit runner.
- The two QA reports.

No routes, policies, storage boundaries, protected databases, Playwright fixtures, root authentication, deployment files, or Phase 3 implementation were changed. No commit, push, or deployment was performed.

### Final shared/queue browser evidence

The earlier temporary Laravel server login redirect was a test-configuration issue, not an application defect. That server generated a new `APP_KEY` and did not reproduce the proven harness configuration for cookie sessions, array cache, scratch configuration caches, and private storage paths. Reusing `bootApp()` from `tests/browser/lib/app-server.mjs` authenticated the existing synthetic CFIM member without changing credentials or fixtures.

The focused probe ran in non-reset, read-only mode against `test_uim_workspace_phase2_20261031`:

- `/member/documents?tab=shared`: authenticated member session, one `[data-document-results]` region, the expected “No documents shared with your committee yet.” empty state, zero `[data-folder-workspace]` containers, and no stale folder context.
- `/member/documents?tab=queue`: authenticated member session, one `[data-document-results]` region, the expected “Nothing is waiting for your review or approval.” empty state, zero `[data-folder-workspace]` containers, and no stale folder context.
- Both checks: zero console errors, page errors, failed requests, or 5xx responses.
- No migrations, seeds, resets, folder/document mutations, pin operations, or moves were performed. Non-secret evidence is retained outside the repository at `/tmp/opencode/qa-audit/documents-workspace-phase2/shared-queue-readonly-20261031.json`.

### Requirements acceptance matrix

| Requirement | Status | Evidence |
|---|---|---|
| Workspace shell, Locations, roots, breadcrumbs, nested folders | **Implemented and tested** | Saved Playwright result 95/95; `DocumentsWorkspaceShellTest`; isolated PHPUnit regressions |
| Grid/list presentation and view retention | **Implemented and tested** | Saved Playwright result; workspace templates and JavaScript; PHPUnit source contracts |
| Name/date sorting for both roles and size sorting for members | **Implemented and tested** | Saved Playwright result; 108-test regression set |
| Explorer search, toolbar menus, and current-location results | **Implemented and tested** | Saved Playwright result; workspace source contracts |
| Read-only Properties/details behavior | **Implemented and tested** | Saved Playwright result; workspace source contracts |
| Shared/queue empty-state rendering | **Implemented and tested** | Empty-state branch ordering fix; focused authenticated non-reset browser probe; 108/108 PHPUnit pass |
| Existing item actions and authorization boundaries | **Implemented; partially tested** | Existing policies/routes and PHPUnit coverage; no fresh denial matrix |
| Playwright fixture isolation and preservation | **Verified** | Same server UUID; counts remain 3 users, 35 folders, 5 documents, 5 versions, 1 share, 2 pins |
| PHPUnit isolated authentication, grants, and preflight | **Verified** | TCP identity, exact schema grant, fail-closed preflight, 108 tests / 891 assertions |
| Drag/drop movement | **Deferred / not accepted as a Phase 2 delivered feature** | Source contains partial existing member-grid behavior; no independent browser exercise or keyboard-equivalent acceptance |
| Pin persistence across navigation/session | **Unverified** | Existing pin/unpin routes and UI are present; no independent persistence/cross-session browser check |
| Bulk operations | **Deferred / not implemented** | Not part of the approved implemented explorer scope |
| Bespoke generic context menu | **Deferred / not implemented** | Existing item menus/context triggers only; no custom context-menu contract |
| Metadata editing or new properties endpoint | **Deferred / not implemented** | Properties remains read-only |
| Authorization-denial scenarios | **Unverified** | Existing policy/unit coverage remains; no fresh browser denial matrix in the saved 95/95 run |
| Fresh non-reset shared/queue browser rerun | **Verified** | Proven `bootApp()` configuration; both tabs passed focused read-only assertions with no console/network failures |

### Final current verdict

**PASS for the implemented Phase 2 explorer scope and isolated regression acceptance.** The precise outstanding criteria are limited to:

1. Independent drag/drop/pin-persistence evidence, which are deferred or existing behavior rather than new accepted Phase 2 functionality.
2. A fresh authorization-denial browser matrix, not included in the approved saved run.

The saved acceptance evidence remains valid: Playwright **95/95**, PHPUnit **108/108 tests and 891 assertions**, and preserved Playwright fixture counts. No protected database or QA backup was deleted or modified.
