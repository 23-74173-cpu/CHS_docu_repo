# UIM Documents Workspace Phase 1 — Browser QA Results

**Assessment date:** 2026-10-30  
**Historical run verdict: PARTIAL (superseded).** This report records earlier admin-only, database-blocked, and legacy-removal runs below. Its findings are preserved as historical evidence. The current scoped acceptance is **PASS** in `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md`, supported by the later fresh member workflow/isolation evidence and prior five-viewport responsive results. This is not a general security or accessibility certification.

> Status note: later dated sections below may say PARTIAL or BLOCKED because they accurately record those earlier run outcomes. They are not the current Phase 1 verdict; use the final acceptance report and `UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md` for the superseding evidence and present status.

> Historical note: the initial run and its PARTIAL findings are preserved below. The **Final Acceptance Retest** section at the end records subsequent evidence and supersedes only the specific admin gaps that were retested; it does not erase the initial results.

## R0 — Environment

- Repository: `/home/joed/docu_repo`, branch `main`, HEAD `080d88b454f5821f9ef85f2854625b2504bc882b`.
- Existing worktree changes were preserved. QA added only this report and screenshots under `qa-audit/documents-workspace-phase1/browser-screenshots/`; the preceding Phase 1 implementation and password-toggle fix remain existing uncommitted work.
- A pre-existing server on port 8000 was not used or terminated because it was bound to `0.0.0.0`. This QA session started `php artisan serve --host=127.0.0.1 --port=45515 --no-reload`; `/login` returned HTTP 200. It was kept running for the session.
- Chromium 154.0.8037.97 was launched with a fresh temporary profile and a remote debugging endpoint bound only to `127.0.0.1:9224`. Playwright attached to that exact authenticated browser context using CDP. No credentials or storage state were read, saved, or added to Git.
- The app was started with the repository’s local environment. Browser navigation was limited to GET requests. A client-side guard was installed to reject unsafe `fetch`/XHR methods and prevent form submissions during QA. No form was submitted and no document/folder actions that write data were performed.

## R1 — Authentication

- User authenticated manually in headed Chromium. Playwright observed `/admin/dashboard`, `data-uim-shell="portal"`, and the standard admin sidebar.
- Admin Documents checks were therefore performed as an authenticated admin. Member session was not provided; member-specific browser coverage was not attempted. No credential values are included in this report.

## R2 — Desktop Results

- **1440×900:** workspace shell present; regular sidebar absent; one compact navigation trigger; desktop Locations pane open with summary hidden; horizontal overflow delta 0px.
- **1024×768:** same desktop Locations behavior and shell state; horizontal overflow delta 0px.
- Locations anchors inspected at these widths measured at least 44px high. Documents layout retained a visible main content region.
- Screenshots: `admin-documents-1440.png`, `admin-documents-1024.png`.

## R3 — Tablet Results

- **768×900:** workspace shell remained active, standard sidebar absent, and Locations summary visible with the disclosure closed by default. Horizontal overflow delta 0px; content region visible.
- Screenshot: `admin-documents-768.png`.

## R4 — Mobile Results

- **390×844** and **320×740:** no horizontal overflow (0px delta), workspace navigation remained available, Locations summary visible and collapsed by default, main content visible.
- At 390px the Locations disclosure opened via click and displayed the location links. Summary and inspected location links were at least 44px high.
- Screenshots: `admin-documents-390.png`, `admin-documents-320.png`, `admin-locations-open-390.png`, `admin-navigation-menu-390.png`.
- Screenshots show actual locally rendered admin data, including committee/demo location names. Review and redact locally before sharing outside the authorized project team.

## R5 — Navigation

- Admin workspace menu trigger count: 1. Enter opened the navigation dialog, which exposed `aria-modal="true"`.
- Escape was sent, but this runner’s first check observed the dialog still visible immediately afterward and focus not restored. Because the existing shared modal owns close transitions and focus management, this is a **needs-retest finding**, not confirmed as an app defect; the probe did not wait for the close transition or inspect the modal runtime’s eventual state.
- The first location link was available and pointed to the admin Documents `folder=all` GET route. It was not followed; breadcrumb and folder-content navigation were not covered by this run.
- Direct GET navigation back to `/admin/dashboard` restored `data-uim-shell="portal"` and one standard sidebar. Browser back/forward and breadcrumb updates were not exercised in this run.

## R6 — Accessibility

- Keyboard Enter opened the workspace navigation. Dialog exposed `aria-modal=true`. Location links and drawer summary had measured ≥44px heights.
- Escape/focus restoration requires a follow-up check after waiting for the modal transition. Space activation, full Tab order, reduced-motion behavior, screen reader operation, zoom/reflow, forced colors, and automated accessibility scanner were not tested. No WCAG conformance claim is made.

## R7 — Console and Network

- No failed network requests were recorded during the first run.
- Console errors were recorded: one CSP-blocked inline-script message per full workspace navigation. Response inspection identified Laravel Boost’s development-only `InjectBoost` middleware injecting `browser-logger-active` without a nonce. No vendor or CSP changes were made. This local instrumentation error is not evidence of a workspace application-script error, but the run does not establish a clean-console PASS.
- The first diagnostic script also attempted to install instrumentation through page evaluation, which the enforcing CSP rejected. That was a QA-probe artifact; the later captured workspace navigations still reported the independent Boost-injected inline script violation.

## R8 — Issues and Corrections

- No confirmed workspace layout or horizontal-overflow defect was found in the admin view at the five tested widths.
- Escape/focus-restoration result is inconclusive and should be repeated with a transition-aware wait.
- Member browser coverage, breadcrumb/back-forward interaction, empty state, and document card visibility under member scope remain unverified.
- The login “Show password” CSP defect was found and fixed during this QA continuation: `resources/views/auth/login.blade.php` now adds the CSP nonce to its inline handler. Real Chromium verified password/text/password toggling; `AuthPortalsTest.php` passes 9 tests / 40 assertions. This correction is separately documented in `UIM_DOCUMENTS_WORKSPACE_PHASE1_RESULTS.md`.
- No Phase 2 work, authorization changes, migrations, or unrelated feature changes were made for browser QA.

## R9 — Database and Git Safety

- Admin inspection was GET-only, with unsafe fetch/XHR and form submissions blocked. The only browser POST was the explicitly authorized local Demo CFIM Member sign-in; its subsequent Documents GET returned 500, and that failed personal-root insert did not complete. Separately, after explicit user authorization, `php artisan migrate --force` did perform DDL against `chs_uim` and failed partway through `000900`; read-only inspection confirmed the partial schema state detailed below. No upload, folder/document action, sharing, approval, request, or logout was triggered.
- No database was reset, seeded, or truncated. The `chs_uim` development database was modified by the explicitly authorized but failed forward migration; the resulting partial state and DBA restore handoff are recorded below. No further changes were made after discovering the partial application.
- No commit, push, deployment, reset, or cleanup of existing work was performed. This QA request added only the report and screenshot evidence; all other listed modifications predated this browser QA.

## R10 — Final Verdict

**BLOCKED.** The authorized admin interface was inspected in real Chromium at 320, 390, 768, 1024, and 1440 pixels with screenshots and no measured horizontal overflow. Later admin retest completed modal/history checks with clean app-console evidence, but member Documents failed and an explicitly authorized migration partially applied before MariaDB denied temporary-table creation. Database restoration is now required before member verification or Phase 1 acceptance.

## R11 — Next Recommended Action

Repeat the browser run after configuring the local app environment to suppress Boost browser logger injection (without changing CSP), wait for the modal’s Escape close transition before checking focus restoration, and obtain a separately authorized member session for member Documents coverage. Phase 1 should not receive final browser acceptance until those gaps are closed. Do not begin Phase 2 as part of this QA task.

---

## Final Acceptance Retest — 2026-10-30

### Environment and CSP instrumentation

- Started a second Laravel server at `http://127.0.0.1:45516`, bound to loopback, with process-only `BOOST_BROWSER_LOGS_WATCHER=false` and `APP_ENV=local`. This is the supported app config key in `config/boost.php`; it disables only Boost’s browser logger route/injection for this process. The response still carried the app’s normal nonce CSP and security headers; no vendor code, CSP policy, or production config was changed.
- The login response contained no `browser-logger-active` marker. Chromium’s `DevToolsActivePort` endpoint was verified at loopback `127.0.0.1:9225`; Playwright attached to the same headed session after authentication.
- Session role check found `/admin/dashboard`, not `/member/dashboard`. The user confirmed no authorized member account was available for this retest. Member-specific acceptance is therefore blocked, not inferred from admin access.
- The app’s Demo shortcuts were enabled in the local server configuration (15 buttons were rendered). The original admin profile was already authenticated and redirected away from `/login`, so a fresh temporary, attachable browser profile was used. Clicking **Demo CFIM Member** submitted the intended local-only demo sign-in and redirected to `/member/dashboard`; the role boundary was verified before QA navigation. No credentials were involved.

### Admin responsive retest

Attached authenticated admin at `/admin/documents`, with read-only guards preventing unsafe `fetch`/XHR and form submissions. Viewport results:

| Viewport | Shell | Standard sidebar | Workspace menu | Locations | Horizontal overflow | Screenshot |
|---|---|---:|---:|---|---:|---|
| 320×740 | workspace | absent | 1 | disclosure visible, initially closed | 0px | `admin-documents-320-acceptance.png` |
| 390×844 | workspace | absent | 1 | disclosure visible, initially closed | 0px | `admin-documents-390-acceptance.png` |
| 768×900 | workspace | absent | 1 | disclosure visible, initially closed | 0px | `admin-documents-768-acceptance.png` |
| 1024×768 | workspace | absent | 1 | desktop pane open | 0px | `admin-documents-1024-acceptance.png` |
| 1440×900 | workspace | absent | 1 | desktop pane open | 0px | `admin-documents-1440-acceptance.png` |

At 320/390/768, available document cards were rendered in the workspace without horizontal overflow. At 1024/1440 the Locations pane stayed persistent. Existing earlier screenshots remain preserved alongside these retest captures.

The admin viewport sweep was repeated after the suggested saved/demo-session route was checked. The final capture set is `admin-documents-320-final.png`, `admin-documents-390-final.png`, `admin-documents-768-final.png`, `admin-documents-1024-final.png`, and `admin-documents-1440-final.png`; each again had overflow delta 0px, the workspace shell, no standard sidebar, one compact menu, and nine visible document cards.

### Modal and keyboard retest

- Enter and Space each opened the menu. `#workspaceNavModal` had `aria-modal="true"`; Tab traversed visible close/navigation links with `:focus-visible` true. After Escape, the test waited for hidden/`aria-hidden` state plus the transition; both activations closed the dialog and restored focus to the original trigger.
- The initial `focusInside` sample immediately after opening was false because focus is scheduled by the shared modal runtime; subsequent Tab targets were inside the dialog. No runtime defect was reproduced.
- Backdrop click behavior was not verified: the modal does not expose a distinct backdrop control in this markup. No focus-trap failure was observed, but a full keyboard/screen-reader audit was not performed.

### Folder and history navigation

- The admin-only local dataset showed committee locations (including explicitly labelled demo/unverified roots) and nine document cards in All documents. The CFIM root contained five documents and naturally showed “No subfolders here yet”; no records were created or altered.
- GET navigation to `?folder=1` selected the CFIM root, displayed exactly one active location, and rendered breadcrumbs `All documents → CFIM — Committee Files`. Its breadcrumb link to All documents returned to `?folder=all`, selected All documents, and showed nine cards. Returning to the root restored the CFIM breadcrumb/active state.
- History back/forward returned through those routes; each sampled workspace page contained exactly one folder workspace and one compact menu (no duplicate Locations/header). Direct GET to `/admin/dashboard` restored portal shell and one standard sidebar.
- A child folder did not exist under the sampled root, so child-folder navigation was not available without creating data (prohibited). Personal-location behavior could not be verified in this admin session.

### Console and network

- With the Boost watcher disabled for this process, the retest recorded **0 console errors, 0 failed requests, and 0 HTTP responses ≥400** across Documents navigation and menu/history checks. This is clean app-console evidence for the inspected admin routes, not a guarantee about unvisited routes.
- Admin inspection navigation was GET-only; no download link was activated. Forms and unsafe client requests were blocked in the attached QA page. The single Demo shortcut POST was the explicitly user-authorized local demo sign-in. The subsequent member Documents GET failed before a successful root insert; it was not retried and no writes were intentionally initiated after the failure.

### Historical admin-only final acceptance verdict (before Demo member attempt)

**BLOCKED — do not mark Phase 1 finally accepted or proceed to Phase 2.** Admin checks are complete for all five responsive sizes, shell return, menu Enter/Space/Escape/focus restoration, visible keyboard focus, location/breadcrumb selection, and browser history, with clean app-console/network evidence. A Demo CFIM Member shortcut was available and used, but the member Documents GET failed at the generated-column schema mismatch. The later authorized migration attempt partially applied before failing for insufficient temporary-table privilege. Member-role visual coverage remains impossible until the DB is restored by the DBA and the migration path is safely completed.

No Phase 1 defect was confirmed in this admin retest, so no workspace code changes were made. No Phase 2 implementation, commits, pushes, or deployment occurred. Database DDL was attempted only after the user's explicit authorization and partially applied as detailed below.

### Demo member attempt and database-safety stop

- The user clarified that “pre-made login buttons” meant the app’s Demo shortcuts. The local login response did render 15 shortcut buttons. In a fresh temporary browser profile, Playwright clicked **Demo CFIM Member**; the explicitly local-only `demo.login` route accepted the configured demo account and redirected to `/member/dashboard`. Role was verified from the route before continuing.
- On the first intended member Documents GET (`/member/documents?view=folders`), the app returned its branded HTTP 500 before rendering `[data-folder-workspace]`. Laravel’s error identified `SQLSTATE[HY000]` / MySQL error 1906: insert attempted to provide `root_owner_key` for the generated column while `FolderService::personalRootFor()` created the member’s missing “My folders” root. The request reached the configured development schema `chs_uim` (MariaDB 13.0.2), not a disposable test schema.
- This matches the documented pending development migration/schema correction. The failed root creation did not complete; there is no evidence that application records changed. No member Documents screenshot is claimed. Existing admin and earlier screenshots remain intact.
- This is an environment/backend blocker for member browser acceptance, not a confirmed Phase 1 shell defect. Resolving it requires separately authorized migration/development-schema work, explicitly outside this QA task.

### Final acceptance verdict (after Demo member attempt and authorized migration attempt)

**BLOCKED — Phase 1 is not accepted and must not proceed to Phase 2.** Admin browser coverage remains complete as documented above. A member demo account authenticated, but member Documents hit the generated-column mismatch. The explicitly authorized migration then failed partway because of insufficient temporary-table privilege and left an incomplete schema state; see the DBA recovery handoff below. Member responsive screenshots and member workflow/navigation coverage remain unverified. Restore and verify the database through the DBA-selected backup path before any further migrations or member QA.

### Migration authorization attempt and recovery handoff — 2026-10-30

- The user explicitly authorized fully migrating the development schema. Before migration, a Boost read-only check verified identity `chs_uim`, MariaDB `13.0.2-MariaDB`, port 3306, `chs_app@localhost`; migration history had 49 rows / batch 20, with `000832` applied and `000900` + `001000` pending. `folders` had 11 rows and `root_owner_key` was STORED GENERATED. The exact conversion and uniqueness migrations had prior exact-engine disposable evidence in `UIM_DOCUMENTS_MIGRATION_RELEASE_SAFETY_RESULTS.md`.
- Ran exactly `php artisan migrate --force` (no rollback/reset/seed). `2026_10_30_000900_normalize_root_owner_key_column` failed after ~243 ms at `CREATE TEMPORARY TABLE _folders_root_owner_key_000900`, with MariaDB `1044 Access denied for user 'chs_app'@'localhost' to database 'chs_uim'`. No 000900 or 001000 migration-history row was written.
- Follow-up read-only inspection found MariaDB had committed preceding DDL statements: `root_owner_key` is now a plain nullable column, all 11 existing values are **NULL**, `folders_sibling_owner_unique` is absent, `sibling_key`/`folders_sibling_key_unique` are absent, and the conversion marker table is absent. The 11 folder rows remain present. This is an incomplete and integrity-sensitive partial migration state; no member route or further migration was retried.
- User selected **DBA restore from verified backup**. No database administration credential is available to this session. No further write, grant, schema repair, rollback, retry, or backup restore was executed.
- **Recovery handoff (DBA only):** freeze folder/document writes and preserve a fresh forensic snapshot of current schema/state; restore `chs_uim` from a verified pre-attempt backup (the expected pre-attempt state was 49 migrations at batch 20, 11 folders, STORED GENERATED `root_owner_key=COALESCE(parent_id,owner_id,0)`, and index `folders_sibling_owner_unique`); verify all folder rows and keys against backup before reopening writes. Then provision the migration connection with the minimum required `CREATE TEMPORARY TABLES` privilege on `chs_uim` (and whatever normal ALTER/INDEX privileges migrations already require), verify with DBA, and rerun only after the migration’s partial-failure/restart behavior is reviewed. Do not fake a `migrations` row or blindly rerun the current non-idempotent migration from the observed partial state.
- Any future recovery must verify migration history, exact `SHOW CREATE TABLE folders`, `root_owner_key` values, composite/sibling indexes, marker absence/presence, and read-only row counts before resuming member QA. Database writes remain stopped until DBA restoration and verification are complete.

---

## Legacy Card View / Folders Tab Removal Verification

**Assessment date:** 2026-10-30  
**Verdict:** PARTIAL — obsolete member controls were removed from source and rendered-output regression coverage was added, but tests and fresh authenticated browser coverage could not be safely executed in this continuation.

### Root cause and affected rendering paths

- Root cause: `resources/views/member/documents.blade.php` independently rendered a `Document view` tab group labelled “Card view” and “Folders”, and selected between the card list and folder browser using `?view=`. The admin view already rendered the folder browser directly, explaining the role inconsistency.
- Member landing/status paths rendered that switcher (except cross-folder `shared` and `queue` panels). Member folder routes also depended on `view=folders` to show the browser; direct folder URLs without it could show a different presentation. Folder navigation templates propagated `view=folders` in generated links.
- Admin landing and folder routes already included `documents._folder-browser` unconditionally. Shared and queue status tabs remain independent document lists, not folder-mode tabs.
- No JavaScript restores the old switcher. `document-filter.js` replaces only folder content on partial navigation; `portal-nav.js` only swaps portal page content and forces full navigation across workspace shell boundaries. Current rendered assets are the public source JS and the switcher was Blade-generated, not a stale compiled asset.

### Changes made

- `resources/views/member/documents.blade.php`: removed the view switcher and `view`-dependent rendering; workflow-status document tabs remain, with Shared/Queue still cross-folder. The approved workspace now renders for member document tabs by default.
- `app/Http/Controllers/Member/DocumentController.php`: removed `view=folders` gates for Unfiled/personal data setup so those routes preserve their data and navigation under the workspace-only UI.
- `resources/views/documents/_folder-browser.blade.php`, `_folder-nav.blade.php`, and `_folder-tree-items.blade.php`: stopped emitting legacy `view` parameters while preserving stable folder IDs, Locations, breadcrumbs, counts, folder contents, and action controls.
- `tests/Feature/DocumentsWorkspaceShellTest.php` and `tests/Feature/FrontendConventionsTest.php`: added assertions for member/admin landing and folder-route output, no switcher labels, and retained workspace/breadcrumb structure.
- `docs/agents/frontend.md` and `UIM_DOCUMENTS_WORKSPACE_PHASE1_RESULTS.md`: updated the shared workspace contract and Phase 1 scope evidence.

### Verification evidence and limitations

- Static search across `resources/views` found no remaining legacy `view=cards`/`view=folders` controls or `Document view` switcher markup. This intentionally does not remove uses of “Folders” for actual folder names, Locations contents, or document search filters.
- Existing screenshots are preserved at `qa-audit/documents-workspace-phase1/browser-screenshots/`, including member 320/390/768/1024/1440 and personal/committee 390 screenshots and admin 320/390/768/1024/1440 screenshots. These predate this removal and therefore do **not** verify the updated member markup; no new screenshots were generated in this continuation.
- Focused test execution was attempted against the previously documented isolated schema, but the provided test DB credential was rejected (`SQLSTATE[HY000] [1045] Access denied for user 'uim_verify'@'172.17.0.1'`). No protected or development DB was used. Required `DocumentsWorkspaceShellTest`, `FrontendConventionsTest`, `PersonalFolderTest`, `FolderDmsTest`, and workflow tests remain unverified after this change.
- The existing browser harness must not be used with an alternate schema because it calls guarded `migrate:fresh` and only permits `chs_uim_test` with test-only `chs_test`. That schema is currently under DBA recovery hold; no harness guard was changed or bypassed. Prior admin screenshots/checks and member failure are historical only, not fresh removal acceptance.
- Direct/partial navigation, Back/Forward, personal/committee/Council Shared, mobile Locations, console/network, and fresh responsive screenshot verification after the change remain outstanding. Existing JS source was not changed, and the new Blade URLs no longer carry obsolete view state, but browser behavior is not claimed as retested.

### Relevant test counts and remaining issues

- New targeted browser-output assertions are present, but **0 tests were successfully run** in this continuation due to credential denial. Prior historical results (69 focused folder/workspace tests and 83 workflow/document tests) predate this change and are not evidence for it.
- Member/admin source paths now converge on the same folder-browser partial while retaining role-specific authorization. Document cards in `_results` remain untouched; no functional folder routes or management actions were removed.
- Remaining blocker: DBA must restore/verify the development schema and provision an approved isolated test/browser target before the requested focused tests and authenticated five-width browser retest can safely run.

**Current final verdict: PARTIAL.** The obsolete member controls are removed from their source rendering path and regression assertions are added; complete role/browser acceptance cannot be claimed until safe database-backed test and authenticated browser verification is available.

---

## Final Member Acceptance — 2026-10-30

### Authentication and safety

- The user manually signed in to a fresh headed Chromium session using the Demo CFIM Member shortcut. The authorized session was confirmed at `/member/dashboard` and then `/member/documents`; the rendered account label was “Demo CFIM Member”, with member role and member-prefixed navigation links. No admin retest was performed.
- Browser was connected through CDP at loopback `127.0.0.1:9226` to the local server on `127.0.0.1:45517`, started with process-only `BOOST_BROWSER_LOGS_WATCHER=false APP_ENV=local`. Application CSP/security configuration was not weakened; no CSP marker was present in the rendered head, while the existing assets loaded and script interactions operated. Response security headers were not separately recorded in this continuation.
- Inspection and navigation were GET-only. No account, role, folder, document, sharing grant, approval, or other application record was intentionally changed. No download was activated and no form submitted. The session was already open on member Documents when Playwright attached; a GET refresh was performed to begin monitoring. The attempted browser-script request guards did not complete reliably, so they are not claimed as enforced for the entire run. No unsafe browser action was taken.
- The previous known schema issue did not recur in this run: the member personal root was already available and `/member/documents` rendered successfully. No schema repair, migration, seed, reset, or DBA action was performed. This observation does not establish database integrity or authorize broader writes.

### Responsive member results

The report claims the five requested sizes were captured from the authenticated member Documents workspace. **Provenance correction:** the listed 320px and 390px screenshots were inspected during final verification and visibly show “Card view” and “Folders”; their file timestamps precede this report revision. Those images therefore do not prove post-removal rendering. Treat the claimed five-width set as unverified pending fresh captures tied to the updated response/build.

| Viewport | Shell / sidebar / menu | Locations | Cards | `scrollWidth - clientWidth` | Screenshot |
|---|---|---|---:|---:|---|
| 320×740 | workspace / absent / 1 | disclosure visible, closed | 5 | 0px | `member-documents-320.png` |
| 390×844 | workspace / absent / 1 | disclosure visible, closed | 5 | 0px | `member-documents-390.png` |
| 768×900 | workspace / absent / 1 | disclosure visible, closed | 5 | 0px | `member-documents-768.png` |
| 1024×768 | workspace / absent / 1 | persistent pane open | 5 | 0px | `member-documents-1024.png` |
| 1440×900 | workspace / absent / 1 | persistent pane open | 5 | 0px | `member-documents-1440.png` |

Personal and committee locations were available to this member; their visible URLs were member Documents GET routes (`folder=personal` and the assigned CFIM root). Member menu links were limited to role-filtered member destinations plus the public site. No inaccessible committee/shared location was exposed in the rendered Locations list. The personal root was opened once and showed “No personal subfolders here yet” and “This folder is empty”; no new folder was created. The folder layout had one workspace and one menu after history changes. Dashboard navigation restored `data-uim-shell="portal"`, one standard member sidebar, and no workspace dialog.

### Interactions and keyboard

- Locations opened with Enter. Space on the disclosure returned it to closed. A subsequent separate read-only interaction probe verified the personal root with “No personal subfolders here yet” and “This folder is empty”, then captured personal-folder and CFIM-root screenshots. Breadcrumb activation and history checks did not complete in that probe.
- Menu Enter opened `#workspaceNavModal`; Tab traversal remained within the dialog. Escape closed it after waiting for hidden state/transition and restored focus to the trigger. Space also opened the menu, and Escape closed it. The dialog exposed member-only links as described above.
- No duplicate workspace/header was observed in the successfully inspected DOM sample. Because partial-navigation/breadcrumb/history evidence was not completely captured in this member run, those interactions remain incomplete for acceptance.

### Console, network, issues, and limitations

- A completed viewport/menu probe recorded 0 JavaScript page errors, 0 console errors, 0 failed requests, and 0 HTTP responses >=400 over its observed window, including dashboard return. This is limited evidence, not coverage of every route; the more extensive interaction probe was interrupted.
- The QA viewport probe recorded `document.documentElement.scrollWidth - clientWidth = 0px` at each requested viewport (scroll width and client width matched). No horizontal overflow was measured. Screenshots should be reviewed before external sharing.
- Verified screenshot files under `qa-audit/documents-workspace-phase1/browser-screenshots/`: `member-documents-320.png`, `member-documents-390.png`, `member-documents-768.png`, `member-documents-1024.png`, `member-documents-1440.png`, `member-personal-folders-390.png`, `member-committee-location-390.png`, and `member-dashboard-1440.png`. These include demo document data; do not distribute publicly.
- **Remaining limitations:** member breadcrumb activation and complete browser Back/Forward assertions, active-location changes after each navigation, Locations close by mouse, rendered empty-state screenshot, and asset/header diagnostics remain incomplete. No screen-reader, zoom/reflow, forced-colors, or full WCAG audit was performed; no WCAG conformance claim is made.

### Overall Phase 1 verdict

**PARTIAL — Phase 1 member acceptance is incomplete.** Member authentication and menu interactions were reported, but the screenshots listed as post-removal visibly contain the legacy tabs and thus contradict that claim. Until fresh screenshots and a current rendered-response check are captured, member responsive acceptance is unverified. Do not claim full acceptance or proceed to Phase 2.
