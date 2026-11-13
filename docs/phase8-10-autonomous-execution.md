# Phase 8.10 — autonomous execution record

Started 12 November 2026 on `dev/continue`, from commit `1f8cd6a`. Phase 8.9 is **COMPLETE — QA
ENVIRONMENT READY**. Phase 8.10 is **PENDING**: this record collects technical evidence for owner
acceptance and never signs it off.

## 1. Mandate and safety boundaries

The owner authorized autonomous work through the approved Phase 8.10 scope (12 November 2026):
- investigate, make minimal corrections with regression tests, and rerun affected tests;
- run guarded PHPUnit on `test_uim_qa3316_phpunit` and guarded browser tests on
  `test_uim_qa3316_browser_write`;
- reset and reseed the browser-write schema, but only through `scripts/qa/prepare-browser-write.sh`;
- run narrowly scoped read-only checks with the approved QA role;
- make focused local commits. Nothing is pushed.

Not authorized:
- writes to development, production, protected or persistent (`test_uim_qa3316_browser`) schemas;
- grant or account changes, and Docker resource changes;
- weakening the preflight, identity or isolation guards;
- bypassing the Batch A restricted grant, or arming Batch D;
- real user data, external email, public servers, deployment, pushes;
- deleting QA evidence, or owner sign-off.

Option B stays **SUPERSEDED — NOT VERIFIED** and is not resumed. Credentials are read only
from the private 3316 handoff, inside temporary subshells. Logs are scanned for secrets and
redacted, and no secret is recorded here.

## 2. Starting baseline

| Item | Value |
|---|---|
| Repository / branch / HEAD | `/home/joed/docu_repo_main`, `dev/continue`, `1f8cd6a` |
| Uncommitted at start | QA-8.10-01 fix and tests: `public/js/uim-confirm.js`, `tests/browser/confirm-form-context.test.mjs` (new), `tests/browser/uat-roles.mjs`, `tests/browser/browser-server-lifecycle-source.test.mjs` |
| Untouched, unstaged | `scripts/qa/effective-config-collector.py`, `tests/Unit/effective_config_collector_test.py` |
| QA MySQL | `uim-mysql-qa-3316-20261111`, 127.0.0.1:3316, MySQL 8.0.45, server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` |
| Schemas | `test_uim_qa3316_phpunit` (disposable), `test_uim_qa3316_browser` (persistent, read-only for this mandate), `test_uim_qa3316_browser_write` (disposable) |
| Offline suite at start | 272/272 |

## 3. Acceptance requirements

The authority is the Phase 8.10 rendered-portal checklist in
[`phase8-b4-implementation-results.md`](phase8-b4-implementation-results.md) ("Phase 8.10
rendered-portal acceptance checklist"), together with the tracker and
[`QA_UNIFIED_ENVIRONMENT.md`](QA_UNIFIED_ENVIRONMENT.md). No replacement criteria are
invented here.

## 4. Work items

| ID | Item | Depends on | Status |
|---|---|---|---|
| W-01 | QA-8.10-01 live verification (one confirmation submits) | reset and seed | PASS (QA-8.10-01 RESOLVED) |
| W-A | 22-route authorization inventory | W-01 fixture | PARTIAL: uat-roles 75 route/role checks PASS; Feature authorization suites mostly PASS (W-K.6); the forged-ID, CSRF and stale-session HTTP cases in BatchDProtectedActionsTest are BLOCKED with Batch D |
| W-B | Fresh-proof UX | — | PARTIAL: PasswordPolicyTest 8/8; proof prompts, validation, cancel and restore covered offline (protected-actions-ui, b1/b2/b4, confirm-form-context, modal-dirty-close); explicit proof label (QA-8.10-08); 429/Retry-After and cross-route throttles are only in BatchD (BLOCKED); BFCache restore INCONCLUSIVE |
| W-C | B3 editor | — | PARTIAL: b3 offline runtime scripts PASS after QA-8.10-04/05; member-editor delta and remove-all covered offline (b4-confirm-review); committed sync and audit are in BatchD (BLOCKED) |
| W-D | Accounts, scope, authorities, roster | — | PARTIAL: AdministratorSafeguardsTest (last Adviser, uniqueness, scope proof, revocation marker) PASS; authority-configuration proof paths PASS; MemberAccounts store and update PASS |
| W-E | Documents and grants; fixture storage mismatch | — | PARTIAL: QA-8.10-02 RESOLVED; downloads and concealment PASS; phase46 PASS; QA-8.10-12 OPEN |
| W-F | Media | — | PARTIAL: ProfilePhotoTest — first upload without proof, removal refused without proof, removal with proof PASS; failure-injection and cleanup-semantics cases are in BatchD (BLOCKED) |
| W-G | Responsive layout and accessibility | — | PASS for the automated scope: axe audit all checks passed at 8 viewports (incl. 200% reflow); phase7-acceptance 100/100; QA-8.10-11, 15, 16 resolved. Screen reader, real devices and 400% zoom remain manual |
| W-H | Navigation and regressions | — | PARTIAL: portal-nav-smoke PASS, navigation-behavior 64/65 (public landing deferred), b3 regressions fixed (QA-8.10-04/05) |
| W-I | Runtime security evidence (Batch A / Batch D) | restricted grant, armed gate | BLOCKED (see §9) |
| W-J | Owner acceptance | all above | AWAITING OWNER ACCEPTANCE (not technically ready: see §10) |
| W-K | QA-8.9-05 Feature files | — | PASS for protected-action fixtures; QA-8.10-06 and QA-8.10-09 DEFERRED |
| W-L | PasswordPolicyTest session-isolation gap | — | PASS (`test_local_password_change_leaves_unrelated_sessions_unchanged`, W-K.4 G1) |

## 5. Execution log

(Chronological; times are UTC. Earlier entries are never rewritten.)

Earlier Phase 8.10 runs (11 November) are in the tracker and stay as recorded: runs 1–4 failed
or were a false positive; run 5 passed 268/268 but accepted the spurious QA-8.10-01 review.

**W-01.1 — 22:08:46–22:09:37, guarded reset and seed.**
- Tree: `1f8cd6a` plus the uncommitted QA-8.10-01 changes.
- Script: `scripts/qa/prepare-browser-write.sh`, with the FIXTURES, WRITE_MIGRATION,
  WRITE_RESET and WRITE_SEED flags set to 1.
- Target: `test_uim_qa3316_browser_write`. The pre-checks matched: container, identity,
  own-schema-only grant, no URL/socket overrides, no server or Chromium running.
- Result: exit 0, preflight PASS, one `migrate:fresh` (55 steps), `UatTestSeeder`,
  "PASS: … seeded (10 synthetic accounts)". Nothing needed redacting.
- Afterwards, read-only: request 1 is CADS, `pending`, at stage `approval`, undecided; 10 UAT
  accounts.

**W-01.2 — 22:09:53–22:11:04, guarded `test-browser.sh tests/browser/uat-roles.mjs`.**
- Same tree, same target.
- Result: exit 0, **268 passed, 0 failed**.
- The tightened acceptance check passed: `one confirmation submits the seeded decision without
  a "Selections changed" review (actual: submitted)`. The form posts to
  `/member/committee-requests/1/decide`; that POST returned **302**; the seeded card shows the
  rendered **Approved** badge.
- Read-only database check: request 1 `approved`, workflow stage null, `decided_at` 22:11:03,
  decided by `uat.cads.member@example.test`. Activities: `submitted` (22:09:37, CFIM member),
  then `status_changed` (22:11:03, CADS member).
- Cleanup: no PHP server or headless Chromium left; the same set of listening ports as before;
  scratch storage removed.
- Evidence: screenshots in `/tmp/uim-uat-Tl3N5Y` (0700, 12 files). Logs (secrets scanned):
  `prepare-browser-write-seed-3316-run2.log` and `uat-roles-3316-run6.log` in the session
  scratchpad.
- Concern: request 1 is approved again, so a further `uat-roles` run needs another reset and
  seed.

**W-K.1 — 22:14–22:15, guarded `test-phpunit.sh tests/Feature` (whole Feature suite).**
- Tree: `1cb383a`. Target: `test_uim_qa3316_phpunit`. Preflight PASS, `migrate:fresh` complete.
- Result: **aborted**, with no per-test result (the JUnit log is empty).
  `Phase7PerformanceEvidenceTest::test_synthetic_portal_and_large_export_performance_is_measured`
  ended with "Premature end of PHP process". The test inserts 5,000 synthetic documents and
  profiles every query under the CLI's 128 MB `memory_limit`. The two earlier Phase 7
  concurrency-evidence probes printed results before it.
- Disposition: Phase 7 performance evidence is not a Phase 8.10 criterion. It is **DEFERRED**
  (environment limit), and no limit was raised. The suite is rerun with only this test
  excluded (W-K.2).
- Log: `phpunit-3316-feature-full.log` in the session scratchpad.

**W-E.1 — 22:15:42–22:16:35, guarded reset and seed (`prepare-browser-write.sh`).**
- Result: exit 0, PASS, 10 accounts.

**W-E.2 — 22:16:35–22:17:49, guarded `uat-roles.mjs`.**
- Tree: `1cb383a` plus the W-E changes (below), with `UIM_QA_SECRET_DIR` exported to the
  harness.
- Result: exit 0, **272 passed, 0 failed**.
- New checks:
  - The CFIM documents list links exactly one seeded download.
  - CFIM (owning committee) and CHEAR (committee share) download the **exact** fictional bytes
    with HTTP 200.
  - The CADS member is refused with a **concealed 404**.
- QA-8.10-01 acceptance passed again (`submitted`).
- Cleanup: PASS.
- Evidence: screenshots in `/tmp/uim-uat-8q8ivV`; log `uat-roles-3316-run7.log`.

**W-H.1 — 22:19–22:30, offline runtime scripts** (real page scripts against static fixtures
in Chromium; no server, database or network).
- Tree: `a0f41c7`.
- 34 scripts. 31 passed, `b1-history-integration` reported INCONCLUSIVE, and 2 **failed**:
  - `b3-folder-info`: "close aborts read". The folder-info dialog is a mobile sheet. After the
    delete-proof password was typed, `uim-confirm.js` kept the dialog marked dirty, even after
    `document-filter.js` had cleared that password and hidden the form when switching folders.
    Closing therefore asked "Close without saving?" with nothing unsaved; in the fixture, which
    has no confirmation shell, the dialog stayed open and its read wasn't aborted. Introduced by
    the dirty-close guard in `9ce72ee` (11 November), after the test (`bc84b3e`).
    **App defect QA-8.10-04.**
  - `b3-navigation-runtime`: a workload date change never submitted the range form. Since
    `9ce72ee` the range form is resolved inside `[data-workload-menu]`, as in
    `admin/dashboard.blade.php`, but the fixture placed it outside. **Stale test fixture
    QA-8.10-05.**
- Both failures reproduce with the `1f8cd6a` scripts, so neither came from this session's
  QA-8.10-01 fix.
- `b1-history-integration` is INCONCLUSIVE because headless Chromium restored by reload, not
  BFCache. This is an environment limit: page-restore clearing needs a BFCache-capable or
  manual check.

**W-H.2 — after the corrections (fixes below).**
- `b3-folder-info` and `b3-navigation-runtime` PASS. Offline runtime scripts: 33 PASS,
  1 INCONCLUSIVE (unchanged). Offline source suite: 279/279.
- Mutation checks: with the committed `uim-confirm.js`, the new reset case fails; with the
  committed `document-filter.js`, `b3-folder-info` fails again with "close aborts read".
- Logs: `offline-runtime/` and `offline-runtime2/` in the session scratchpad.

**W-K.2 — 22:18:28–22:21:05, `tests/Feature` again, excluding `Phase7PerformanceEvidenceTest`.**
- Result: runner exit 2, **aborted again** ("Premature end of PHP process", now during
  `RequestsTest::test_strangers_see_nothing_anywhere`); the JUnit log is empty.
- The crash point moved and no test forks processes, so this is one long-lived suite process
  exhausting memory, not a defect in a particular test. The suite is therefore run in
  functional groups (W-K.3), as QA-8.9-05 asks.

**W-K.3 — 22:22:18–22:33, six functional groups, one guarded invocation each.**
- `BatchDProtectedActionsTest` (unarmed gate) and `Phase7PerformanceEvidenceTest` (deferred)
  are excluded.
- **Procedure deviation (agent error):** these invocations, like W-K.1 and W-K.2, left out the
  documented `export UIM_UNIFIED_QA=1` (`QA_UNIFIED_ENVIRONMENT.md`). The seeder guards
  correctly refused that context. No guard was bypassed and no other target was touched.
- Results (pass / fail / error):

  | Group | Pass | Fail | Error | Skipped |
  |---|---|---|---|---|
  | G1 auth and security | 114 | 14 | 7 | |
  | G2 accounts and media | 70 | 31 | 1 | |
  | G3 documents and grants | 73 | 37 | | |
  | G4 requests and guest | 203 | 24 | | |
  | G5 UI and portal | 104 | 14 | | |
  | G6 operations | 17 | 8 | 7 | 1 |

- Classification:
  1. **88: HTTP 503** "denied and security auditing is unavailable" across 19 files. This is
     the QA-8.9-01/02 pattern: an outer `RefreshDatabase`/`DatabaseTransactions` transaction
     and no synthetic audit origin. `AuditProtectedDenials` fails closed correctly; the
     fixtures are wrong.
  2. **3: HTTP 500** in `MemberDashboardTest`: "Undefined variable `$approverOptions`".
     **App defect QA-8.10-07.**
  3. **About 18: seeder or environment guards refusing** (UAT, Demo, DemoCommittee) — the
     deviation above. `BackupWriteGuardIntegrationTest` requires its own SQLite configuration
     by design.
  4. **About 30: UI copy/markup contract drift** after the deliberate 3–11 November redesign
     (tests last updated in October), for example "Sign out" (now "Log out") and the login
     `<h1>` (now "Welcome back."). **QA-8.10-06.**
- Logs and JUnit: `feature-groups/` in the session scratchpad.

**W-K.4 — 22:35–22:52, six groups again with the documented `UIM_UNIFIED_QA=1`.**
- Also new in this run:
  - the shared `tests/Concerns/ProtectedActionFixtures` trait (applied to the 19 files that
    returned 503);
  - the QA-8.10-07 dashboard fix;
  - the new PasswordPolicyTest session-isolation test (W-L).
- Several fixture edits made during the run (proof payloads) were picked up only by groups
  that started afterwards. The edited files are rerun together in W-K.5.
- Results:

  | Group | Pass | Fail | Error | Remaining causes |
  |---|---|---|---|---|
  | G1 | 132 | 4 | 0 | 3 scope changes without proof (fixture), 1 QA-8.10-06 |
  | G2 | 74 | 27 | 1 | authority, scope, media and deletion changes without proof or session binding; one stale member-update payload (`assignments_present`); QA-8.10-06 |
  | G3 | 74 | 35 | 1 | authority setup without proof, so later steps get 403; QA-8.10-06; proof field without an explicit label (QA-8.10-08) |
  | G4 | 202 | 15 | 10 | mostly authority setup without proof (pre-edit files); `ContactTest` 3 (see below); QA-8.10-06 |
  | G5 | 107 | 11 | 0 | all QA-8.10-06; the three QA-8.10-07 HTTP 500s now **pass** |
  | G6 | 27 | 0 | 5 | `BackupWriteGuardIntegrationTest` 3 (requires its own SQLite configuration by design); `DemoDataSeederTest` 2 (the seeder calls `DocumentWorkflow::submit()` with an outdated signature; demo-seeder work is deliberately deferred per `9ce72ee`) |

- **No HTTP 503 remains in any group.** `UatAuthorizationTest` passes 7/7.
  `UatEnvironmentTest` passes except one intentional skip.
- `ContactTest`: under unified QA, `IsolatedQaContactProvider` deliberately replaces the real
  council directory with synthetic contacts, so tests that assert real directory entries can
  only pass outside unified QA (they passed in W-K.3). This is a context dependency, not a
  defect.
- Logs: `feature-groups-run2/` in the session scratchpad.

**W-K.5 — 22:53–22:57, T1: the 17 Feature files edited in this batch, together.**
- Result: **202 passed, 26 failed.**
- New findings:
  - `active_session_id` after revocation is `revoked:<uuid>`, not null. That is the documented
    design (`AccountSession::revocationState()`: null means an untracked legacy session that
    `EnsureActiveSession` lets through). The old assertion expected the unsafe state and is
    corrected to require the marker.
  - The persistent bound-session cookie from `signInBound()` carried to later requests by
    other actors. The trait now drops the bound session when the test acts as anyone else.

**W-K.6 — 22:58–23:02, T2: the same files.**
- Result: **204 passed, 24 failed.** Every remaining failure is classified:
  - **10: QA-8.10-06 UI drift.** AllCommitteeActivation readiness indicator, MemberAccounts
    ×2, ProfilePhoto themed picker, DocumentWorkflow sharing tab ×2, CommitteeRequests detail,
    FulfillmentUi markup, MemberDashboard unassigned banner (and PhaseFiveSearchTasks in T1).
  - **14: QA-8.10-09 workflow-model drift.** These tests exercise the October two-stage Phase
    3B flow (a Project Head claims a newly submitted request). Since `9ce72ee` internal
    requests are saved as drafts, go to an assigned Committee Member, then to the Facilitating
    Officer. `startReview` therefore requires `STAGE_SUBMITTED` and returns 403 on drafts, and
    `CommitteeRequestsTest::test_member_request_is_saved_as_a_draft_and_is_idempotent` passes.
    Includes:
    - AllCommitteeActivation separated / revocation / expired ×3;
    - Phase3BWorkflow ×4;
    - PhaseFourVersioning ×3 (the old transition sequence);
    - DocumentsTest sharing;
    - DocumentWorkflow self-approval;
    - DocumentFulfillment ×2 ("Choose a different active Committee Member … as reviewer", and
      an extend that is now allowed);
    - two cases expecting 403 where the app now **conceals with 404** after the reviewer loses
      the assignment (DocumentWorkflow:415, Phase3BWorkflow:174).

    Correcting these means re-expressing the tests in the new business flow, so they are
    **DEFERRED** for owner or workflow-author confirmation. No production behavior changed to
    make them pass.
- Log: `feature-groups-run4/` in the session scratchpad.

**W-B.1 — 23:10–23:41, guarded server-backed browser scripts on `test_uim_qa3316_browser_write`.**
- Tree: `cc45c42` plus the test corrections below. Each script is its own `test-browser.sh`
  invocation.
- Reset and seed before each round: runs 4, 5, 6 and 7, all PASS.
- No secrets in any log. After every script: no PHP server and no headless Chromium left; the
  set of listening ports unchanged.

| Script (area) | First result | Cause | Final result |
|---|---|---|---|
| `uat-roles` (A, E) | **272/272 PASS** | — | PASS |
| `phase7-acceptance` (G: responsive and keyboard) | **100/100 PASS** | — | PASS |
| `portal-nav-smoke` (H) | **7/7 PASS** | — | PASS |
| `phase46-acceptance` (E) | stopped after 9 | It assumed document 1 / version 1 doesn't exist; QA-8.10-02 made it a real downloadable fixture. It now probes an impossible version id with a direct request | **10/10 PASS** |
| `all-committee-workflow` (A, H; full three-stage flow, 10 committees) | stopped after 44 | (1) Workflow tab not selected; (2) `option.nth(1)` picked UAT fixtures instead of the script's own reviewer and approver; (3) outdated copy ("awaiting approval" is now "Facilitating Officer decision"; "Record decision" is now "Approve request") | **136 passed, 0 failed**, then stopped at a responsive focus-return check (QA-8.10-11). A read-only database check confirmed every committee's request completed review and was **approved** |
| `committee-requests` (H) | stopped after 22 | Same tab and option causes | 25 passed; stops reopening the card after review completion (the request is correctly at the approval stage in the database). **Open for investigation** |
| `sidebar-breakpoint` (G) | stopped after 38 | 15 logins a minute against `POST /login` `throttle:10,1`. The limiter is working; the test now reuses one authenticated state | 57 passed, 2 failed (sidebar 232 px width token: QA-8.10-06 layout drift) |
| `layout-audit` (G) | refused at seeding | Seeded in unified mode (the seeder correctly refused); random password | 40 passed; stops at a Documents mobile menu (shell-specific branch added) |
| `system-wide-ui-review` (G) | refused at seeding | Same; also passed the shared UAT password as a `tinker` argument | 35 passed, 7 failed (card-radius design tokens: QA-8.10-06). **Its legacy output step deleted the tracked `artifacts/ui-ux-review` tree** (see §9) |
| `with-app.mjs` + `accessibility-responsive` (G, axe) | refused: no role states | The audit requires private pre-authenticated states | Public pages and both role logins pass; stops at the mobile Documents search input (hidden at that width). No axe report was produced, so this is **not verified** |
| `with-app.mjs` + `responsive-layout` (G) | stopped | Public landing request strip | DEFERRED (public landing is out of scope) |
| `navigation-behavior` (H) | 64 passed, 1 failed | The public landing now links to the internal request flow, not `/request/cfim` | DEFERRED (public landing) |
| `loading-errors` (H) | 16 passed | The hidden mobile copy of the landing `#leadership` link | DEFERRED (public landing) |
| `guest-requests` | 0 passed, 1 failed | Public landing request link | DEFERRED (public landing) |
| `document-workflow` (E) | 8 passed | Simple tab-free detail layout for plain members (`51d3de2`); now asserted | 14 passed; stops when the Project Head's helper expects the Documents explorer after login. **Open** |
| `workspace-phase1` (H) | 1 passed | Navigation label is now "<portal> sections"; ambiguous Dashboard link | 6 passed, 2 failed: dashboard link href and **focus return** (QA-8.10-11) |
| `folder-dms`, `phase8-folder-history` (E) | stopped after 4 / 1 | "New folder" not exposed as an accessible button to a CFIM member in the committee root, although `FolderAccess::canManage` permits it | **Open (QA-8.10-12)**, not yet diagnosed |
| `committee-request-details` | refused | Renders fixtures through PHPUnit, so it needs the PHPUnit role, not browser-write | Environment mismatch |

- Evidence: `browser-batch/`, `browser-batch2/`, `browser-batch3/`, `browser-batch4/` in the
  session scratchpad. Each script has a private (0700) `<script>-evidence` directory.

**Owner decisions (12 November 2026, recorded as given):**
- The November UI redesign is the accepted baseline. Outdated UI assertions are to be
  corrected without weakening functional or accessibility requirements.
- The approved committee-request workflow is: Project Head submission → assigned Committee
  Member review → Facilitating Officer approval.
- Priority: QA-8.10-11, QA-8.10-12, the two incomplete workflow scripts, then the remaining
  accessibility verification.
- The owner restored `artifacts/ui-ux-review/` (QA-8.10-13); HEAD `0d72678`.

**W-P.1 — 23:48–00:07, temporary diagnostic probes.** Three probes and a debug copy, each
deleted after use and never committed. They ran through the guarded runner with a guarded reset
and seed (run 8).
- **QA-8.10-11:**
  - Opening "Start a request" from the quick-actions dial moves focus into the picker (its sheet
    grabber). After Escape focus fell to `<body>`, although a manual `trigger.focus()` then
    worked.
  - Cause: `quick-actions.js` hides the dial (`root.hidden = true`) while any dialog is open and
    re-shows it only from a MutationObserver. `closeModal()` restores focus synchronously while
    the dial is still hidden, and its fallback needed an `id` on the hidden owner, which the
    dial root lacks.
  - The workspace navigation dialog restored focus correctly; that script's failure was timing.
- **QA-8.10-12:**
  - For both a UAT member and a script-seeded member in the CFIM root, the Location actions menu
    contains a visible "New folder".
  - The control has `role="menuitem"` inside `role="menu"`: the redesigned, correct ARIA menu
    pattern. The scripts queried `role=button`, so this is **test drift, not a defect**.
- **`committee-requests`:**
  - The request is listed for the reviewer after review completion.
  - The stop came from `confirm()` not waiting for the confirmed POST (a navigation race) and
    from 11 logins a minute against `throttle:10,1`.

**W-P.2 — corrections.**
- **App:** `public/js/uim-confirm.js` `closeModal()`. If focus did not reach an opener inside a
  hidden owner, it retries once on the next task, after that owner reappears, but only while
  focus is still on `<body>`. The existing controller fallback is kept.
- **New regression test:** `tests/browser/dial-focus-return.test.mjs`, using the real
  `uim-confirm.js` and `quick-actions.js`. It passes with the fix and fails against `0d72678`.
- **Tests, following the accepted redesign baseline:**
  - `committee-requests`: one shared submitter login; `confirm()` waits for its document POST.
  - `folder-dms`, `phase8-folder-history`: "New folder" queried as a menu item; the menu is
    opened before the view-only "cannot create" and manage "can create" checks, so neither
    passes trivially; the Locations summary is clicked only when visible (mobile).
  - `document-workflow`: the Project Head goes to the draft tab, as ActionCenter links do;
    name-based reviewer selection; a bounded wait for focus return after the confirmation
    closes.
  - `workspace-phase1`: path comparison for absolute route URLs; a bounded focus-return wait;
    the member folder view is identified by its breadcrumbs; screenshots go to the private
    evidence directory in unified runs.
  - `layout-audit`: one login per account, reused (login throttle).
  - `accessibility-responsive`: uses the current "Search files and folders" toggle.

**W-P.3 — 23:58–00:05 (run 9) and 00:11–00:15 (run 10), guarded runs after reset and seed.**

| Script | Result |
|---|---|
| `uat-roles` (rerun after the `uim-confirm.js` change) | **272/272 PASS** |
| `committee-requests` | **31/31 PASS** (was stopping after 25) |
| `all-committee-workflow` | **166/166 PASS**, including focus restore at 320/390/768/1440 px. **QA-8.10-11 verified live** |
| `document-workflow` | 33 passed (from 8); stops waiting for a confirmation the current flow no longer shows |
| `workspace-phase1` | 25 passed (from 1); stops at the mobile Locations disclosure at desktop width |
| `layout-audit` | 155 passed, 2 failed (the Documents workspace shell has no portal `#appSidebar` at 1024 px, so the sticky-sidebar checks don't apply to it) |
| `folder-dms` / `phase8-folder-history` | 4 / 2 passed; they now get past "New folder" but stop at a confirmation, or a click, that folder creation no longer uses |
| `accessibility-responsive` (axe, hosted) | Still stops: the location search input remains hidden at the mobile width after the toggle. **Not verified** |

- No secrets in any log. No server or Chromium left after any run. `artifacts/` untouched.
- `workspace-phase1` created an untracked `qa-audit/workspace-phase-1/` folder in the
  checkout (1 file) before its output path was fixed. It is left in place for the owner (not
  committed).
- Logs: `browser-probe/`, `browser-batch5/`, `browser-batch6/` in the session scratchpad.

**W-P.4 — 00:17–00:21, accessibility audit: search reachability.**
- Two read-only probes (deleted after use) on admin Documents:
  - At 1440 px, "Search files and folders" reveals the location search and focuses it.
  - At 390 and 768 px the route is "Open folder locations" (Files drawer), then "Search files
    and folders".
  - Location search is reachable at every width, so this is **not a defect**; the audit
    predated the drawer.
- `accessibility-responsive` now uses that route. Rerun through `with-app.mjs`:
  - public pages and adviser pages at 320 px audited;
  - the location search opens, is visible and accepts input;
  - it then stops expecting a full navigation to `?q=UAT` after Enter. The redesigned search
    likely updates in place; not yet confirmed.
- **The axe report remains NOT VERIFIED** (the audit doesn't reach its report step).
- A run restricted to 768–1440 px stopped at the same search step before this route existed.
- Evidence: `browser-batch7/`, `browser-batch8/`, `browser-probe/` in the session scratchpad.

**W-G.1 — 02:31–02:54, accessibility audit to completion (hosted `accessibility-responsive`, axe).**
- **QA-8.10-15 (app defect).** A probe showed that at 320 px, Enter in the location search did
  nothing (no request; the field disappeared), while at 1440 px it searched (`GET ?q=UAT`).
  - Cause: on narrow screens `#folderLocations` is a modal drawer (`aria-modal`). Its "Search
    files and folders" toggle opened the search field in the path bar, which is inert behind
    the drawer.
  - Fix: `document-filter.js` closes that drawer (`UIMModal.close`, immediate) before opening
    the search.
  - Regression: `drawer-search.test.mjs`, with the real scripts at 320 px. It fails on the old
    script ("the modal drawer closes") and passes after the fix.
- **The audit then completed its first full run.**
  - All 8 viewports: 320, 360, 390, 640 reflow (the 200% zoom equivalent), 768, 1024, 1280,
    1440.
  - 121 private screenshots and a JSON report.
  - 9 failures recorded as **QA-8.10-16**: serious WCAG findings plus a roster check.
- **Corrections:**
  - **WCAG 1.4.3 contrast.** The muted text tokens (`.list-count`, `.list-context`, card-header
    muted text, table headings, `.brand-role`, `.docs-nav-caption`, the assignment badge,
    request-meta labels) measured 2.9–4.4:1. They now use `#5f6e67` (≥ 4.72:1 on every portal
    background, computed). The unassigned badge uses `#8a5410` (5.58:1). Hue unchanged.
  - **WCAG 4.1.2.** The empty workload bar no longer carries a role-less `aria-label`; it is
    decorative, and its row's `role="group"` label already says "no open work". `.docs-grid`
    gains `role="region"`, so its `aria-labelledby` is valid.
  - **WCAG 2.5.3 label in name.** The profile button and the sidebar brand link take their
    names from their visible text, plus visually-hidden context (": account menu for <name>",
    " dashboard"). This replaces `aria-label` values that didn't contain the visible text.
  - **Audit test:** it accepts either authorized roster empty state ("No roster entries yet"
    when unfiltered); it waits for the in-place search URL (`history.pushState`).
- **Final result (run 14, on the final markup): `All accessibility/responsive checks passed`.**
  No critical or serious axe violations on the audited public, adviser and member pages at all
  8 viewports. Role-state files were removed after the run.
- Regression checks: offline suite 281/281; related offline runtime scripts pass.
- Guarded PHPUnit, UI files: 51 passed. The only failures are the same QA-8.10-06 drift as
  before. One new failure from the profile-chip change was fixed (the hidden text moved
  outside `.who`).
- Blade: `_workload-bars` lints after compiling. Component views can't be compiled standalone,
  so they were validated by the live render (HTTP 200 on every audited page).
- Evidence: `browser-batch10/` to `browser-batch14/` (report JSON in
  `browser-batch14/accessibility-responsive-evidence/`), `feature-groups-run5/`, `-run6/`.

**W-FM.1 — 02:58–03:13, file-manager browser acceptance (owner Priority 1).**
Guarded runs 11–15, each after `prepare-browser-write.sh` reset and seed. Two read-only probes
(deleted after use) settled behavior questions.

Corrections, all test-side; the redesign is the accepted baseline:
- **Folder tiles:** now `.docs-card--folder`, opened through `.docs-folder-link`.
- **Folder creation:** non-destructive and unconfirmed (no `data-confirm`; rename and move still
  confirm). The obsolete confirmation step is replaced by waiting for the new tile. The move
  and grant confirmations still run.
- **Location actions:** "New folder" and "Upload document" are `menuitem`s in the actions menu.
  Document details open from the tile's "Actions for …" menu (real user path, no programmatic
  click).
- **Protected actions now send real proof, which shows the security gates working:**
  - Revoking a document grant (the form requires `actor_password`; without it, native
    validation correctly blocked submission).
  - Creating a Council Shared grant: with no proof the server rejected the grant, so the
    view-only grant was correctly absent and the member had no Council Shared access.
- **Narrow screens:** the Files sidebar is the modal "Open folder locations" drawer.
  - `phase8-folder-history` opens it when needed.
  - `workspace-phase1` keeps its intent: the drawer opens, and choosing a folder or location
    navigates and closes it. It now uses the drawer's own links, since the grid behind a modal
    drawer is inert.
- **Documents workspace shell:** it has no portal `#appSidebar`. `layout-audit` asserts, at
  ≥1024 px, that the Files sidebar is visible and not a modal drawer.
- **Scrolling:** the workspace scrolls inside `.folder-main`; the document does not scroll
  (probe: 520/520 vs 551/408). The scroll and "starts at the top" checks use `.folder-main`,
  so they can fail again.
- **Back navigation:** works in the exact `folder-dms` sequence (probe: immediately back to the
  folder). The check now waits, bounded at 5 s, for the expected folder.
- **Login throttle:** `document-workflow` reuses each account's session (11 logins a minute
  hit `throttle:10,1`).

| Script | Before | After |
|---|---|---|
| `folder-dms` | 4 passed (stopped) | **50/50 PASS** |
| `phase8-folder-history` | 2 passed (stopped) | **9/9 PASS** (back/forward history evidence recorded) |
| `document-workflow` | 33 passed (stopped) | **45/45 PASS** |
| `workspace-phase1` | 25 passed (stopped) | **39/39 PASS** |
| `layout-audit` | 155 passed, 2 failed | **284/284 PASS** |

- No production defect found in this item.
- No secrets in logs; no leftover server or Chromium; `artifacts/` untouched.
- Evidence: `browser-batch15/` to `browser-batch19/`, `browser-probe/` in the session scratchpad.

**W-Q.1 — 03:15–03:52, QA-8.10-06 / QA-8.10-09 / QA-8.10-17 (owner Priorities 2 and 3).**
Guarded PHPUnit runs 7–12 on `test_uim_qa3316_phpunit`, focused on the affected files.

*QA-8.10-06 (UI drift; the November redesign is the accepted baseline).* Each assertion was
checked against the page it actually rendered (the HTML from its own failure message):
- **Copy:** "Log out" (confirmed) instead of "Sign out"; the login `<h1>` "Welcome back.";
  committee copy; the "Selected period:" dashboard scope; "Review details".
- **Structure:**
  - first-name chip; Profile in the admin account menu; the wired admin notification bell;
  - editorial page header; the Account sidebar with "View public site";
  - "Member navigation sections"; overflow assignments listed in a disclosure;
  - the Reset link on auto-applying filters; `page-header-help` notes;
  - the topbar filter card; the direct quick action; the shared `x-modal` close;
  - the consent-evidence `<details>` as the only disclosure;
  - folder-card component icons and `docs-list__header`; the browser-history folder
    navigation group;
  - the logo at 56 px; the login DOM order kept.
- **Contract changes:** `admin/dashboard` deliberately owns one topbar control (the workload
  filter, `9ce72ee`). It leaves the "control-free" list, and an assertion pins that exact
  control.
- **Overly broad assertion fixed:** "must not contain `page-head-card`" matched inline CSS; it
  now checks the class attribute.
- **One accessibility fix (app):** the CMS navigation link-target `<select>` gains a
  visually-hidden `<label for>` (same text as its `aria-label`).
- No application interface was changed to satisfy an obsolete test.

*QA-8.10-09 (approved flow: Project Head → Committee Member → Facilitating Officer).*
- `Phase3BWorkflowTest::routedRequest()`: the Project Head submits to an assigned Committee
  Member, who completes the review. It asserts the approval stage. All Facilitating Officer
  decision assertions are unchanged.
- `AllCommitteeActivationTest` separation, mid-flow revocation and expiry tests are
  re-expressed at the step where each rule applies. Every separation and denial property is
  kept, and new ones are added:
  - the creator can't be its own reviewer;
  - neither the creator nor the Project Head submitter can complete the review;
  - the hand-off can't go to the creator or the submitter;
  - a deactivated Project Head can't submit;
  - reassignment removes the original reviewer, and this is asserted;
  - the hand-off can't go to a deactivated or expired officer;
  - expiry hides the request with a concealed 404.
- `PhaseFourVersioningTest::approve()`, `DocumentsTest` and `DocumentFulfillmentTest` use the
  approved flow. The configured reviewer authority is the Project Head, and the assigned
  reviewer has an active assignment.
- Two cases now expect the app's **concealed 404** rather than 403 for a reviewer who lost
  their assignment. It is still a denial, matching "403 versus concealed 404".
- `DocumentWorkflowTest`: Project Head stage-skipping is refused outright (403); the
  status-unchanged assertion is kept.
- Protected grant, archive and revoke calls in these files now send the actor's real proof
  from a bound session. For a non-owning recipient, a correct password still yields 403.
- **Test-harness finding:** a later plain `actingAs()` for a user whose bound session was
  dropped is correctly signed out by the single-session middleware. Two places re-bind, and a
  reassignment step now asserts that it took effect; previously its weak `assertRedirect()`
  hid the sign-out.

*QA-8.10-17 (production defect).*
- Revoking, or changing the expiry of, a document share **without a pinned version** failed with
  503 ("The protected change could not be confirmed"), and the change rolled back. **Such access
  could never be revoked.**
- Diagnosis: a temporary stderr diagnostic in `ProtectedAction`, removed afterwards (`git diff`
  clean), showed `InvalidArgumentException: Invalid security audit event` from
  `SecurityAuditEventData::field()`.
- Cause: `ProtectedGrantState::document()` emitted `version_id = ''`, but the schema demanded a
  non-null id. `document_shares.document_version_id` is nullable (`nullOnDelete`), and the
  versioning migration backfills only shares whose document had an approved version, so
  unpinned shares legitimately exist.
- Fix: the state emits `null`, and `SecurityAuditAction` declares `version_id` as `?id`. The
  audit stays mandatory; `''` and non-ids are still rejected.
- Regression tests:
  - `ProtectedGrantStateTest::test_unpinned_share_projects_a_null_version_not_an_empty_id`;
  - `SecurityAuditEventDataTest::test_unpinned_document_grant_is_auditable_but_an_empty_version_is_not`
    (null accepted; `''` and `not-an-id` rejected; the revocation flag still required).
- Pure units: 63/63, 326 assertions. Against `HEAD`'s two production files they fail (2
  failures), then pass on restore. The HTTP revocation tests in `DocumentWorkflowTest` pass
  with real proof.

Targeted results:
- Drift group run 9: 228 passed, 7 failed (all QA-8.10-09, fixed next).
- Workflow group run 10: 165 passed, 4 failed (fixture issues above).
- Run 11: 37 passed, 2 failed. Run 12: **10/10**.
- Full regression: W-K.7.

**W-G.2 — accessibility evidence (owner Priority 4).**
- **Automated, verified** (W-G.1, run 14 on the final markup): the hosted `accessibility-responsive`
  audit (axe-core plus geometry and keyboard checks) passes at 320/360/390/640-reflow/768/1024/
  1280/1440 px. No critical or serious violations on the audited public, adviser and member
  pages.
- Also passing: `phase7-acceptance` (responsive and keyboard, 100/100), the focus-return
  regression (QA-8.10-11), the explicit-label conventions (QA-8.10-08 plus the CMS select) and
  33 offline UI runtime scripts.
- **Automated results don't establish full WCAG conformance.** axe covers a subset of success
  criteria on the pages it visits.
- **Pending (manual, no evidence claimed):**
  1. screen-reader testing (NVDA/JAWS/VoiceOver/TalkBack) of navigation, dialogs, proof
     prompts, status announcements and error association;
  2. real-device touch interaction (iOS/Android phones and tablets);
  3. 400% zoom / 320 CSS-px reflow on desktop browsers;
  4. owner-dependent checks: content readability and copy, colour-only cues on the redesigned
     tokens beyond the audited pages, and the deferred public landing (outside Phase 8.10).

**W-K.7 — 03:52–05:00, full Feature regression on `test_uim_qa3316_phpunit`.**
- Six functional groups, one guarded `test-phpunit.sh` invocation each, with documented
  `UIM_UNIFIED_QA=1`. `BatchDProtectedActionsTest` (unarmed) and `Phase7PerformanceEvidenceTest`
  (deferred) are excluded.
- Tree: `7700947` plus the uncommitted QA-8.10-06/09/17 work.
- Preflight passed for every group; no secrets in any log; no other schema touched.
- **Totals: 726 tests, 7,339 assertions: 705 passed, 12 failures, 8 errors, 1 skipped.**

| Group | Tests | Assertions | Fail | Error | Result |
|---|---|---|---|---|---|
| G1 auth and security | 136 | 797 | 0 | 0 | **PASS** |
| G2 accounts and media | 102 | 1,074 | 0 | 0 | **PASS** |
| G3 documents and grants | 110 | 2,593 | 7 | 1 | all `FolderDmsTest` (see below) |
| G4 requests and guest | 227 | 1,566 | 5 | 2 | `ContactTest` ×3, `RequestsTest` ×1, `GuestDeliveryTest` ×2, `GuestEligibilityTest` ×1 |
| G5 UI and portal | 118 | 1,213 | 0 | 0 | **PASS** (all QA-8.10-06 corrections) |
| G6 operations | 33 | 96 | 0 | 5 | `BackupWriteGuardIntegrationTest` ×3, `DemoDataSeederTest` ×2; 1 intended skip |

Classification of the 20 (none is a regression from this round; all failed identically in W-K.4):
- **Test fixtures, 12 (QA-8.9-05 residue in four files not yet adapted).** Protected folder
  archive, delete and grant calls, request-grant management, guest-delivery revocation and a
  roster write ran without proof or a bound session, so the app correctly refused or rolled
  back. Two `FolderDmsTest` checks read folder activity that now loads in the folder-info
  dialog (copy and structure drift).
- **Environment limits, 6 (by design):**
  - `ContactTest` ×3: unified QA swaps in synthetic contacts via `IsolatedQaContactProvider`.
    These pass outside unified QA (W-K.3).
  - `BackupWriteGuardIntegrationTest` ×3: requires its own isolated SQLite configuration.
- **Owner-deferred, 2:** `DemoDataSeederTest` (the demo seeder calls `DocumentWorkflow::submit()`
  with an outdated signature; demo-seeder work deferred per `9ce72ee`).
- **Application defects: 0.**

The four affected files were then corrected: bound sessions plus the actors' real proof;
folder activity asserted through `member.folders.info` JSON, including a no-leak check on the
other committee's document. They are re-run alone in W-K.8.

**Runtime note.** Files converted to `ProtectedActionFixtures` truncate all tables before each
test (`DatabaseTruncation`) and again in teardown (copied from PasswordPolicyTest). That makes
G4 about 35 minutes. The teardown truncation is redundant and could be removed in a separate,
verified change. *(Correction, 12 November, W-T.1: measured, it is **not** redundant. It
gives cross-class isolation for later `RefreshDatabase` classes, and removing it saves no
measurable time. It is kept.)*

**W-K.8 — 05:01–07:53, rerun of only the four corrected files.**
- **F1** (`FolderDmsTest`, `RequestsTest`, `GuestDeliveryTest`, `GuestEligibilityTest`):
  **76 passed, 3 failed.** The three:
  1. `FolderDmsTest:548`: the same harness pattern as W-K.5. A later plain `actingAs($admin)`
     was signed out (single session), so the explicit document share never happened.
  2. `RequestsTest:240`: a one-second clock race between the server's processing time and the
     expected expiry.
  3. `GuestEligibilityTest:37`: the roster dialog now opens from the page-header action. The
     quick-action link is pushed but not mounted on that page, matching the accepted "no
     duplicate actions" design verified offline by `search-actions-toolbar`.
- Fixes: re-bind the admin and assert no session errors; `freezeTime()` for the extend step
  (the expiry is still compared exactly); assert the header action.
- **F2** (those three methods, filtered): 2 passed, 1 failed. `GuestEligibilityTest:43` is a roster
  **deactivation**, a protected action; the app correctly required proof. Fix: a bound session
  plus the administrator's proof.
- **F3** (`GuestEligibilityTest`): **3/3 PASS.**

**Result:**
- From the full run's 705 plus the 12 corrected: **717 of 726 pass**.
- The remaining 9 are classified: 6 environment-limited by design, 2 owner-deferred, 1 intended
  skip.
- No application defect was found in this item.

**W-T.1 — 12 November, the protected-action fixture's teardown truncation (Task 1).**
- **Question:** `ProtectedActionFixtures::tearDownProtectedActionFixtures()` truncates every
  table after each test, although `DatabaseTruncation` already truncates before each test.
  Is the second truncation redundant?
- **Code reading** (`vendor/.../DatabaseTruncation.php`):
  - before-test truncation TRUNCATEs only tables that currently hold rows, so the work moves
    between setUp and teardown instead of doubling;
  - `RefreshDatabase` and `DatabaseTruncation` share `RefreshDatabaseState::$migrated`, so a
    later `RefreshDatabase` class does **not** re-migrate. It inherits whatever rows the
    previous class left behind.
- **Experiment:** the guarded runner (`test-phpunit.sh`, 3316, `test_uim_qa3316_phpunit`), the
  same pair in both runs: `GuestEligibilityTest` (fixture class, 3 tests), then
  `UatEnvironmentTest` (a `RefreshDatabase` class asserting `users` = 0).
  - **Run A, trait as committed:** 24 tests, 23 passed, 1 skipped (by design).
    - GuestEligibility: 379.5 s for the first test (the `migrate:fresh` by
      DatabaseTruncation), then 21.8 s and 31.2 s.
    - UatEnvironment: 132 s for 21 tests.
  - **Run B, teardown truncation temporarily removed:** 24 tests, 14 passed, **9 failed**,
    1 skipped.
    - Every failure was `Failed asserting that table [users] matches expected entries count
      of 0. Entries found: 3.` (`UatEnvironmentTest:88/120/156`): rows leaked from the last
      fixture test.
    - Timings: GuestEligibility 309.2 s (migration), then 36.0 s and 30.5 s; UatEnvironment
      about 3.5 s per test.
- **Timing comparison:** the comparable fixture tests (2 and 3) took 53.0 s with teardown and
  66.5 s without. That is within run-to-run noise on this instance, so there is no measurable
  saving. First-test and UatEnvironment differences come from migration and instance load,
  not from the teardown.
- **Decision:** the teardown is **not** redundant. It is the only cleanup between a fixture class
  and a following `RefreshDatabase` class, and it runs in `tearDown` even when a test fails.
  Per the mandate ("If the teardown is demonstrably redundant …"), nothing was removed.
- The trait was restored byte-for-byte from the pre-experiment copy:
  `git diff --quiet tests/Concerns/ProtectedActionFixtures.php` reports no diff. **No fixture
  change is committed.** Before-test isolation, protected actions, durable audit and bound
  sessions are unchanged (Run A all pass).
- A real optimisation would need a different design, for example ordering fixture classes
  last, or making every following class use `DatabaseTruncation`. That is out of scope and
  not proposed.

**W-PREP.1 — 12 November, Batch A / Batch D / manual-accessibility preparation (Tasks 2–4).
Documentation only; nothing executed.**
- **Batch A (A1, 3316 dedicated schema):**
  [`phase8-10-batch-a-3316-preparation.md`](phase8-10-batch-a-3316-preparation.md). It
  contains:
  - schema `test_uim_qa3316_audit`;
  - exact bootstrap SQL with escaped grants;
  - a runner account `uim_qa3316_audit@%`, with stage-1 DML+DDL, then a stage-2 revoke of
    DDL before `verify-existing`;
  - a SELECT-only witness;
  - the one-line port allowlist diff with its safety review and source-test update;
  - a one-hour procedure;
  - isolation, cleanup and rollback checks.

  Read-only inspection found **two new A1 blockers**:
  1. `test-security-audit.sh:162` and `validateContainer()` require the image `mysql:8.0.45`
     exactly, but the 3316 container runs the digest-pinned reference. A second reviewed
     one-line change is needed.
  2. No reviewed 3316 baseline driver exists; the only one, `LocalQaDatabase::baseline()`,
     is Option B / 3315.

  The runner also accepts only schema-level grants, so database-enforced UPDATE/DELETE denial
  on the ledger table alone is a residual gap. Append-only is evidenced by the query
  boundary, `down()` refusal, the DDL revoke and witness row digests.
- **Batch D retarget (D1):**
  [`phase8-10-batch-d-retarget-plan.md`](phase8-10-batch-d-retarget-plan.md). It covers:
  - the names `test_uim_qa3316_batchd_c01…c51` and their lifecycle (retain; re-runs use new
    `rN` names);
  - 51 explicit escaped grants, recommended over a pattern grant;
  - the destructive-operation table;
  - an additive 3316 profile and arming design that leaves the Option B files and refusals
    untouched;
  - review requirements and the procedure.
- **Manual accessibility:**
  [`phase8-10-manual-accessibility-checklist.md`](phase8-10-manual-accessibility-checklist.md).
  It has 53 checks across screen readers, real devices, 400% zoom and reflow, keyboard and
  focus, and content and colour, all **NOT VERIFIED**.
- The authorization request was updated with the A1 image finding and links to both plans.
- No accounts, grants, schemas, ports, allowlists or security gates were changed. The two
  untracked collector files were left untouched.

**W-O.1 — 12 November, QA-8.10-13 resolved with owner verification.**
- **Owner's statement:** `git status --short -- artifacts/ui-ux-review/` in
  `/home/joed/docu_repo_main` returned no output, and the owner's `git restore --
  artifacts/ui-ux-review/` completed without errors. The owner asked for QA-8.10-13 to be marked
  resolved.
- **Agent read-only confirmation:** the same `git status` returns nothing; 404 tracked files are
  under the path. The agent did not restore anything and did not run the UI review script.
- The script fix stands: unified runs write only to the private evidence directory. The
  owner's instruction is that the destructive legacy script is not to be re-run.

**W-PREP.2 — 12 November, Batch A / Batch D author pre-review and authorization packet.
Documentation only; nothing executed.**
- [`phase8-10-batch-a-d-safety-review-packet.md`](phase8-10-batch-a-d-safety-review-packet.md):
  - 15 plan claims checked against source (P-1 … P-15);
  - corrections;
  - 6 reviewer questions;
  - the independent reviewer checklist (22 items, all NOT REVIEWED);
  - blank single-use authorization forms for A-0 … A-8 and D-0 … D-4.
- **Correction, Batch D:** `preflight.sh:62-64` and the Batch A `identity()` require the account
  to see exactly one schema. So the "51 grants up front" and "pattern grant" options are
  withdrawn and replaced by a single-case grant window: grant `cNN`, run, witness, revoke, then
  confirm USAGE only.
- **Additions, Batch A:** the `/tmp/opencode` and UTC `TIMEDIFF` pre-checks; the witness
  credential moved to its own private directory.
- This is the **author's** pre-review, not the independent review the plans require. No
  account, grant, schema, port, allowlist or gate was changed. Batch A and Batch D remain
  BLOCKED pending separate owner approval.

**W-SEC.1 — 12 November, author corrections for the independent review findings F-01 … F-08.
Preparation only; no database, Docker, account, grant or batch execution.**
- **Commits (local, not pushed):**
  - `c8d9dc9`: Batch A guards deny `test_uim_qa3316_phpunit` and the two 3316 browser schemas by
    name (F-02); a narrow digest-pinned image predicate, with `Config.Image` equality kept
    (F-06);
  - `7f7f412`: `Qa3316AuditProfile`, the unarmed Batch A 3316 target profile and baseline loader
    (F-02, A-5);
  - `162e360`: `Qa3316BatchD`, the unarmed additive Batch D 3316 profile with fail-closed
    lifecycle, grant, visibility, selection and approval checks (F-03, F-04);
  - the documentation commit: review package revision 2, the disposition table, the
    unapplied port-allowlist patch, and updated plans.
- **Offline verification:**
  - `security-audit-qa-source.test.mjs`: 99/99 before and after the changes.
  - `security-audit-3316-guards.test.mjs`: 7/7. Mutation check: removing the reset-schema deny,
    or widening the digest to `[a-f0-9]+`, fails the matching test.
  - `Qa3316AuditProfileTest`: 10/10, 145 assertions.
  - `Qa3316BatchDTest`: 14/14, 306 assertions.
    - Mutation check: removing the terminal-state rule from `assertCanStart()` at first
      *survived*, because other checks covered the tested scenarios. A stale-retry scenario was
      added, and it now kills that mutant.
    - The selectors were checked with `phpunit --list-tests --filter`, which enumerates names
      only and runs no test.
  - `LocalQaDatabaseTest` (Option B): 10/10, with the same pre-existing PHPUnit notice as
    before (a mock without expectations).
  - Port-allowlist patch: trial-applied, 99/99 and 7/7 with it applied, then reversed;
    the files are byte-identical.
- **Not done (needs review and approval):**
  - applying the port patch (A-2);
  - the Batch D arming integration and runner;
  - the instance lock for ordinary runners (F-08);
  - the witness evidence tool (F-05);
  - the account host decision (F-07).
- **Status:** author corrections only; **not independently reviewed**. Batch A and Batch D stay
  BLOCKED and disabled. Phase 8.10 stays PENDING.

**W-SEC.2 — 12 November, author corrections for review findings F2-01 … F2-06 (owner mandate).
Preparation only; no database, Docker, account, grant, lock removal or batch execution.**
- **Environment observation:** the host rebooted at 18:38, which cleared tmpfs `/tmp`.
  `/tmp/opencode` was gone, so 19 tests in `security-audit-qa-source` failed with `ENOENT`
  (environmental only). The author re-created it as an empty directory with the recorded mode
  (`drwxr-xr-x`, operator-owned), and the suite then passed 99/99. This became risk R-13: Batch A
  runtime evidence under `/tmp/opencode` does not survive a reboot.
- **Commits (local, not pushed):**
  - `e308617` (F2-01): an exact 3316 target pin in the launcher and helper; 3316 names refused
    on other ports;
  - `c2a83ec` (F2-02): `Qa3316BatchDState`, a fail-closed hash-chained ledger;
  - `8b31567` (F2-03): `qa-instance-lock.py` (inert), plus the unapplied runner patch;
  - `d8ccf42` (F2-04): the read-only witness collector (disabled) and the Python recompute tool;
  - `7cc1dd5` (F2-05): `Qa3316BatchDArming` (`ARMED = false`), `Qa3316BatchDState::inspect()`,
    and the unapplied arming patch;
  - `693aff1` (F2-06): `Qa3316AccountCheck`, plus the procedure document;
  - `f450012`: the A-2 port patch now also flips the F2-01 "still refuses 3316" assertion;
  - the documentation commit: review package revision 3 (§0A, §10.3, §11), this entry, and the
    tracker.
- **Offline verification (all in this session):**

  | Suite | Result |
  |---|---|
  | `security-audit-3316-target` (new) | 8/8 |
  | `qa-instance-lock` (new) | 11/11 |
  | `Qa3316BatchDStateTest` (new) | 13/13, 107 assertions |
  | `Qa3316AuditWitnessTest` (new) | 8/8, 116 assertions |
  | `Qa3316BatchDArmingTest` (new) | 13/13, 147 assertions |
  | `Qa3316AccountCheckTest` (new) | 6/6, 50 assertions |
  | `security-audit-3316-guards` | 7/7 |
  | `security-audit-qa-source` | 99/99 |
  | `security-audit-source` | 5/5 |
  | `qa-runner-storage-source` | 3/3 |
  | `local-qa-source` | 4/4 |
  | `batch-d-preparation-source` | 5/5 |
  | `Qa3316AuditProfileTest` | 10/10 |
  | `Qa3316BatchDTest` | 14/14 |
  | `FreshQaBaselineSourceTest` | 33/33 |
  | `QaStoragePathTest` | 2/2 |
  | `DisposableDatabaseGuardTest` | 4/4 |
  | `LocalQaDatabaseTest` | 10/10 with the pre-existing notice |

  All three patches pass `git apply --check`.
- **Mutation checks:** every guard was weakened in turn, and the matching suite was confirmed to
  fail. Each file was restored from a scratchpad copy and checked with `cmp`. Survivors were
  handled honestly:
  - F2-01: a call wrapped in `if (false)` survived until the test pinned the unconditional
    statement.
  - F2-02: the count-check fixture was fixed, and a redundant approval loop was removed.
  - F2-03: a nested-acquire case was added; a redundant `/proc` path check, the mode variable
    and an unused probe parameter were removed.
  - F2-04: a redundant phase check was removed.
  - F2-05: the refusal tests were first vacuous, because the lock checks always refused.
    `authorize()` was restructured so its positive path is testable, the locks are checked in
    `application()` (order pinned by a source test), and an unreachable `assertTarget()` call
    was removed.
  - F2-06: a pin-mismatch case was added.
- **Patch trials, in throwaway detached worktrees only, each removed afterwards:**
  - The arming patch passed 5/5 and 13/13; the main checkout stayed `ARMED = false`.
  - The A-2 patch passed 8/8 and 7/7. The source contract was 97/99 both with and without the
    patch, because the worktree's vendor symlink is refused by the fingerprint.
- **Side effects outside the repository:**
  - Empty lock files for fictitious ports 65530-65534 in the per-uid lock namespace.
  - One lock file for port `0`, created while the loosened port-regex mutation was active. It
    was not removed (never-remove rule); tmpfs clears it.
  - A regenerable `scripts/qa/__pycache__` from a `py_compile` check was removed without first
    being inspected.
  - Scratch directories (under `/tmp` and `$HOME/.cache`) were removed by the tests.
- **Verified fact:** the MySQL 8.0 manual (*When Privilege Changes Take Effect*) says a
  schema-level REVOKE reaches an open session only at its next `USE`. R-7 now requires zero runner
  sessions before a revoke counts.
- **Not done (needs review and approval):**
  - A-2, D-1 and the instance-lock patch;
  - the Batch D runner;
  - the baseline launcher;
  - the witness entry point;
  - every live measurement (V-1 … V-8);
  - the Q-1 host decision.
- **Status:** author corrections only; **not independently reviewed**. Batch A and Batch D stay
  BLOCKED and disabled. Phase 8.10 stays PENDING.

**W-SEC.3 — 12 November, resume re-verification of W-SEC.2 at commit `2751294`. No change, no
execution.**
- **Trigger:** continuation of the same owner mandate from the revision-3 checkpoint. The tree
  was already at `2751294` (revision 3) with no tracked modifications, so this entry re-ran the
  offline evidence instead of repeating the 726-test Feature regression or the browser suites.
- **Integrity observations (read-only):** `git status` shows only the known intentionally
  untracked files (`.claude/handoffs/`, `qa-audit/workspace-phase-1/screenshots/`,
  `scripts/qa/effective-config-collector.py`,
  `tests/Unit/effective_config_collector_test.py`); none was touched. The gateway pins are still
  in place: the helper port allowlist still excludes `3316` (`security-audit-console.php:113`),
  `Qa3316BatchDArming::ARMED` is still `false` (`:27`), and
  `Qa3316AuditWitness::connect()` still throws unconditionally.
- **Offline re-run (this session, nothing else):**

  | Suite | Result |
  |---|---|
  | `security-audit-3316-target` | 8/8 |
  | `qa-instance-lock` | 11/11 |
  | `security-audit-3316-guards` | 7/7 |
  | `security-audit-qa-source` | 99/99 |
  | `security-audit-source` | 5/5 |
  | `batch-d-preparation-source` | 5/5 |
  | `qa-runner-storage-source` | 3/3 |
  | `local-qa-source` | 4/4 |
  | `Qa3316BatchDStateTest` | 13/13, 107 assertions |
  | `Qa3316AuditWitnessTest` | 8/8, 116 assertions |
  | `Qa3316BatchDArmingTest` | 13/13, 147 assertions |
  | `Qa3316AccountCheckTest` | 6/6, 50 assertions |
  | `Qa3316AuditProfileTest` | 10/10, 145 assertions |
  | `Qa3316BatchDTest` | 14/14, 306 assertions |
  | `FreshQaBaselineSourceTest` | 33/33 |
  | `QaStoragePathTest` | 2/2 |
  | `DisposableDatabaseGuardTest` | 4/4 |
  | `LocalQaDatabaseTest` | 10/10 with the pre-existing mock notice |

  Every count matches W-SEC.2. The three patches under `docs/patches/` still pass
  `git apply --check` and stay unapplied. PHPUnit was run as
  `php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php <file>`; Node
  suites were run directly with `node tests/browser/<name>.test.mjs`. No application boot,
  database connection, Docker command, account/grant change, lock removal or file write outside
  the repository occurred.
- **Source-gap checks performed:** F2-02's "outside the checkout" rule is enforced in
  `Qa3316BatchDState::assertPrivateDirectory()` (`$root = dirname(__DIR__, 2)`, refuses the root
  and everything beneath it), not only in `assertDurableLocation()`, so the §0A claim holds for
  every initialize/open/acquire path. F2-05's lock-order source check, F2-04's runner-context
  refusal and F2-01's cross-check between the launcher, helper and profile are present.
- **Status:** verification only; no new correction. Batch A and Batch D stay BLOCKED and
  disabled, nothing is independently reviewed, and Phase 8.10 stays PENDING.

**W-SEC.4 — 12 November, preparation for R3-01 … R3-05 (owner mandate continuation).** Offline
source, tests and documentation only. No application boot, database, Docker command,
account/grant change, migration, baseline or runner execution occurred; `ARMED` remains
`false` and every integration patch remains unapplied.

- **R3-01 durable evidence:** `scripts/qa/qa-audit-evidence-vault.php` implements a single
  durable directory per `run_uuid`, a hash-chained manifest, atomic `O_EXCL` + `fsync` +
  `rename` writes, restrictive modes, five ordered artifacts, preserve-only interrupted
  handling and secret refusal. `scripts/qa/qa-audit-evidence.php` is a file-only
  `verify`/`preserve` CLI that refuses in a runner context. The runner integration is
  `docs/patches/phase8-10-batch-a-evidence-vault.patch` (additions only, `git apply --check`
  passes, unapplied). `QaAuditEvidenceVaultTest` 16/16 (137 assertions);
  `audit-evidence-vault-source.test.mjs` 9/9.
- **R3-02 head custody:** `scripts/qa/qa3316-batch-d-head-custody.php` is a read-only owner
  journal validator with a pure `renderLine()` generator and no write API. `authorize()` now
  requires the exact owner-approved head and run UUID before inspecting the ledger;
  `application()` supplies `UIM_QA_BATCHD_HEAD_DIR`. `Qa3316BatchDHeadCustodyTest` 10/10 (80
  assertions); `Qa3316BatchDArmingTest` 14/14 (154). Procedure:
  `docs/phase8-10-batch-d-head-custody.md`.
- **R3-03 runner and baseline:** `scripts/qa/test-batch-d.sh` refuses at an unconditional
  `ARMED` probe before reading an argument, an environment value or a lock. Its armed branch
  validates the owner window/source/target, takes the exclusive instance lock and then the
  case lock, and execs `scripts/qa/qa3316-batch-d-run.php`, which refuses first, requires the
  owner's launch and baseline receipt, and runs exactly one anchored PHPUnit selection with no
  retry, provisioning or revocation. `Qa3316BatchDBaselineTest` 5/5 (39);
  `Qa3316BatchDStatementBoundaryTest` 7/7 (173); `batch-d-runner-source.test.mjs` 8/8.
  Known out-of-scope raw SQL (`GET_LOCK` in `FolderService`, `Schema::` in `UatEnvironment`)
  is documented as unreachable and refused if a future case reaches it; `R-14` is narrowed,
  not closed.
- **R3-04 instance lock:** the Batch D wrapper takes the exclusive instance lock natively; the
  existing unapplied runner patch now also covers `provision.sh` exclusively, leaving the four
  ordinary runners shared and the Batch A window verify-only.
  `qa-instance-lock-coverage.test.mjs` 6/6; the existing `qa-instance-lock.test.mjs`
  remains 11/11.
- **R3-05 documentation:** review package revision 4 (§12), custody procedure, this entry and
  the consolidated tracker. Revision-3 rows are labelled superseded where §12 changes what
  exists; nothing is rewritten to look better than the evidence.
- **D-1 patch maintenance:** `docs/patches/phase8-10-batch-d-arming.patch` was regenerated
  against the new `authorize()` signature/head-custody test and again passes `git apply
  --check`; it stays unapplied.
- **Status:** preparation only. Batch A and Batch D remain BLOCKED, Batch D is still
  unreachable, nothing is independently reviewed, no owner decision (Q-8, Q-10, Q-11, Q-12,
  Q-13) was made, and Phase 8.10 stays PENDING.

**W-SEC.5 — 12 November, source-review corrections SR-01 … SR-05.** This entry resumes an
interrupted session. Its uncommitted SR-01/SR-02 edits were traced to that session's own
record and kept. Offline source, tests and documentation only: no application boot,
database, Docker command, account/grant change, migration, baseline, runner execution or patch
application. `ARMED` remains `false`.

- **SR-01:** the ledger-mutation refusal in `assertCaseQuery()` now holds whatever the
  qualification or statement shape. `Qa3316BatchDStatementBoundaryTest` 8/8 (188).
- **SR-02:** lifecycle contracts (`qa3316-batch-d-lifecycle.php`), runner state lock, pre-run
  handoff refusal, single runner transition, private result/witness handoffs, owner D-3
  renderer and D-4 `terminalState()`. The resumed session added the missing `head_before`
  binding, the result-bytes binding of the witness handoff and the witness re-verification
  in the revocation check. `Qa3316BatchDLifecycleTest` 5/5 (54); `Qa3316BatchDBaselineTest`
  6/6 (44); `batch-d-runner-source.test.mjs` 9/9.
- **SR-03 / SR-05:** bundle v2 adds the two missing dependencies, adds a dependency sweep and
  corrects the README name expansion.
- **SR-04:** owner custody requirements C-1 … C-8 in `phase8-10-batch-d-head-custody.md`.
- **Guards re-checked:** `ARMED = false`; `BatchDProtectedActionsTest::createApplication()`,
  `LocalQaBatchD::application()` and `Qa3316BatchD::application()` throw; the runner, wrapper
  and lifecycle entry points exit 2; `security-audit-3316-guards.test.mjs` still shows the
  Batch A port allowlist refusing 3316; all four patches pass `git apply --check` and stay
  unapplied.
- **Status:** preparation only. Batch A and Batch D remain BLOCKED, nothing is independently
  reviewed, and Phase 8.10 stays PENDING.

**W-SEC.6 — 12 November, bundle-v2 review findings V2-01 … V2-03.** Offline source, tests and
documentation only. No MySQL connection, schema, account, grant, Docker, host-user, ownership,
runner execution or patch application. `ARMED` remains `false`.

- **Environment note:** the host rebooted at 21:03, after W-SEC.5, which cleared tmpfs `/tmp`.
  The arming tests require the parent `/tmp/opencode` to exist, so it was re-created as an
  empty `0755` directory, as recorded for R-13. Nothing else was re-created.
- **V2-01 custody:** separate-owner policy in the validator, `authorize()`, the runner and the
  wrapper. `Qa3316BatchDHeadCustodyTest` 13/13 (137); `Qa3316BatchDArmingTest` 14/14 (156).
- **V2-02 witness:** `Qa3316BatchDWitness` (collection, verification, observation;
  disabled); `terminalState()` needs an observation for every terminal state and verified
  evidence for a clean run. `Qa3316BatchDWitnessTest` 7/7 (131); `Qa3316BatchDLifecycleTest`
  5/5 (54).
- **V2-03 documentation:** retarget plan revision 3 §0, custody revision 2, authorization
  request correction, package §14 with new question Q-14.
- **Guards re-checked:** `ARMED = false`; the Feature, Option B and 3316 `application()`
  refusals throw; the runner, wrapper, lifecycle, Batch D witness and Batch A witness entry
  points exit 2; `security-audit-3316-guards.test.mjs` 7/7 (Batch A still refuses 3316); all
  four patches pass `git apply --check` and stay unapplied.
- **Status:** preparation only. Batch A and Batch D remain BLOCKED and disabled, nothing is
  independently reviewed, Phase 8.10 stays PENDING, and Phase 9 has not begun.

**W-SEC.7 — 12 November, bundle-v3 review findings V3-01 and V3-02.** Offline source, tests
and documentation only. No MySQL connection, grant, Docker, host or runner action; `ARMED`
remains `false`. No live observation was simulated as real.

- **V3-01:** revocation is accepted only with a post-revoke runner probe (the server's own
  `SHOW GRANTS FOR CURRENT_USER()`, role, proxy, mandatory roles, visible schemas) plus the
  later witness observation. The witness gets no wider system-table access. Unobserved
  sources are declared in every observation.
- **V3-02:** evidence v2 binds the case and the baseline receipt by hash and separates
  collection consistency, baseline integrity and event completeness. Completeness is
  NOT VERIFIED without an owner-approved event contract; none exists (Q-15).
- **Tests:** `Qa3316BatchDWitnessTest` 11/11 (316); with the ten other focused Batch A/D unit
  suites, 108/108 tests and 1,619 assertions; five node source suites, 37/37.
- **Guards re-checked:** `ARMED = false`; the three application refusals throw; six entry
  points exit 2; Batch A still refuses 3316; all four patches pass `git apply --check` and
  fail `git apply --check -R`, so none is applied.
- **Status:** offline preparation is complete. Batch A and Batch D remain BLOCKED and
  disabled, nothing is independently reviewed, Phase 8.10 stays PENDING, Phase 9 not begun.

**W-ACC.1 — 13 November, transition to controlled acceptance (documents only).** The owner
relayed that the independent review of bundle v4 accepted V3-01 and V3-02. No source, test,
patch, Docker or MySQL action; nothing was connected or executed.

- `phase8-10-owner-decisions.md`: Q-1 … Q-15 with alternatives, recommendation, security
  implications and whether a measurement is needed. Every final decision is PENDING.
- `phase8-10-a1-preflight-authorization.md`: the A-1 read-only preflight (container identity,
  V-1 … V-6) as exact commands with expected results and refusal conditions, and an
  authorization request for A-1 only. The row is blank: NOT APPROVED, NOT EXECUTED.
- The nine SQL statements were checked offline against the read-only allowlist and the
  command blocks with `bash -n`; no command was run.
- Observed on the host only: a third reboot (13 November 18:10). The 3316 container has no
  restart policy, so it is probably stopped; A-1 refuses in that case and does not start it.
- **Status:** Phase 8.10 PENDING; Batch A and Batch D disabled; Phase 9 not begun.

**W-ACC.2 — 13 November, A-1 owner review package (documents only).** No Docker or MySQL
connection; nothing executed. The A-1 commands were reviewed and revision 1 was found unsafe in
eight ways, the most serious being that V-1 could send the `uim_qa_phpunit` credential to a
different server on `127.0.0.1:3316` if the container was stopped. §3 of
`phase8-10-a1-preflight-authorization.md` is now one script that enforces every refusal in
order (revision 2), with `SET SESSION TRANSACTION READ ONLY` removed. The defects, the
command-by-command assessment and blank approval rows are in `phase8-10-a1-owner-review.md`.
Offline checks only: the nine statements pass the read-only allowlist, their SHA-256 is pinned,
the V-3 evaluator accepts the provisioned grant form and refuses a pattern grant, and
`bash -n` passes. A-1 remains NOT APPROVED and NOT EXECUTED; the container is NOT LIVE
VERIFIED.

**W-ACC.3 — 13 November, A-1 review findings A1-01 … A1-04.** Offline only; no Docker or
MySQL call, nothing executed. §3 of the A-1 document is now revision 3: tested evaluators for
root's and the V-1 account's schema views, with `preflight.sh` unchanged (A1-01); local Docker
context, socket and daemon checks before any other Docker call (A1-02); a required
owner-approved 40-hex commit, checked before repository code is loaded, and a byte-for-byte
binding of the script to the A-1 document at that commit (A1-03); one refusal format,
`A-1 REFUSED [<code>]`, with exit 2 for every failure (A1-04). Also fixed: the V-1 subshell
did not inherit `set -e`. `Qa3316A1CheckTest` 8/8 (113); `a1-preflight-source.test.mjs` 8/8,
including mocked runs that refuse before any Docker call. A-1 remains NOT APPROVED and NOT
EXECUTED.


## 6. Test results and defects

| Finding | Status | Evidence |
|---|---|---|
| QA-8.10-01: a spurious "Selections changed" review on the first confirmation of recovery-scoped forms | **RESOLVED** (W-01.2) | Offline fixture fails before the fix and passes after it; live `uat-roles` 268/268 with `firstOutcome=submitted` and the approval saved |
| QA-8.10-02: seeded document bytes live in the seed storage, but browser runs serve from fresh per-run storage, so seeded downloads could not be exercised | **RESOLVED** (W-E.2) | Harness copy with guards; live downloads return the exact bytes (200), and the unauthorized member gets a concealed 404 |
| QA-8.10-04: the dirty-close guard kept a stale "unsaved changes" flag after a module reset the dialog's only form (folder-info proof cleared on folder switch), so close prompted spuriously and in-flight reads weren't cancelled | **RESOLVED** (W-H.2) | `b3-folder-info` PASS; `modal-dirty-close.test.mjs` 3/3, with its reset case failing on the old script |
| QA-8.10-05: the `b3-navigation-runtime` dashboard fixture placed the range form outside `[data-workload-menu]`, unlike the real Blade markup | **RESOLVED** (test fixture) | `b3-navigation-runtime` PASS |
| QA-8.10-07: the member dashboard returns HTTP 500 ("Undefined variable `$approverOptions`") when its attention list renders a request's actions | **RESOLVED** (W-K.4) | `DashboardController` passes the same eligible-people sets as the committee-requests page; the three `MemberDashboardTest` cases pass |
| QA-8.10-08: the shared `x-actor-password` proof field relied on an implicit `<label>` wrapper (valid HTML, but breaks the project's explicit-label convention) | **RESOLVED** (pending W-K.5 confirmation) | Explicit `for`/`id` with a unique id; compiled Blade lints; offline suites pass |
| QA-8.9-05: about 20 Feature files on protected routes use an outer transaction and no audit origin | **RESOLVED** (W-K.4–W-K.8) | All 88 audit 503s gone (W-K.4). Shared `ProtectedActionFixtures` trait (truncation, audit origin, durable cache, bound session). Real proof payloads for scope, authority, media, deletion and email changes. Remaining failures are QA-8.10-06 and QA-8.10-09 |
| QA-8.10-09: the Feature tests for the earlier two-stage Phase 3B request/document flow don't match the current three-stage draft → Committee Member review → Facilitating Officer flow (`9ce72ee`); 14 cases | **RESOLVED** after the owner approved the three-stage flow (W-Q.1; G2/G3/G4 pass in W-K.7/W-K.8) | Authorization rules unchanged; separation properties extended |
| QA-8.10-10: `sidebar-breakpoint` logged in 15 times a minute, tripping the (correct) `throttle:10,1` login limit | **RESOLVED** (test: one login, reused state) | W-B.1 |
| QA-8.10-11: keyboard focus does not return to the trigger after Escape (committee picker opened from the quick-actions dial; the `workspace-phase1` case was test timing) | **RESOLVED** (W-P.2/W-P.3) | `dial-focus-return.test.mjs` fails before the fix and passes after; `all-committee-workflow` 166/166 live |
| QA-8.10-12: "New folder" not found by `folder-dms` / `phase8-folder-history` | **RESOLVED: test drift, not a defect** | The control is a visible `role="menuitem"` in the Location actions menu (correct ARIA menu pattern); the scripts are corrected (W-P.1/W-P.2) |
| QA-8.10-13: `system-wide-ui-review.mjs` deletes and recreates the tracked `artifacts/ui-ux-review` tree; in this run it deleted 394 tracked files and rewrote 10 | **RESOLVED — owner verified 12 November** (unified runs write only to the private evidence directory; the owner confirmed the tracked tree is clean) | §9, W-O.1 |
| QA-8.10-14: `system-wide-ui-review.mjs` passed the shared UAT password inside a `tinker --execute` argument (visible in the process list) | **RESOLVED** (read from the child's environment via `getenv`) | W-B.1 |
| QA-8.10-15: on narrow screens, location search opened from the modal Locations drawer was inert behind it (no search possible) | **RESOLVED** (W-G.1) | `drawer-search.test.mjs`; live audit search step passes at all widths |
| QA-8.10-16: serious axe findings (contrast, a prohibited ARIA attribute, label-in-name) on the portal pages | **RESOLVED** (W-G.1) | Hosted axe audit: all checks passed at 8 viewports |
| QA-8.10-17: revoking, or changing the expiry of, a document share without a pinned version failed with 503 and rolled back; the access could never be revoked | **RESOLVED** (`5f937cc`) | Unit tests fail on the previous code; HTTP revocation tests pass with proof |
| QA-8.10-06: UI copy/markup contract drift | **RESOLVED** (owner accepted the November redesign; G5 118/118 in W-K.7) | W-Q.1 |
| QA-8.10-03: the full Feature suite aborts inside `Phase7PerformanceEvidenceTest` (process ended prematurely; 5,000-document profiling under 128 MB) | **DEFERRED** (Phase 7 performance evidence; environment limit) | W-K.1 |

## 7. Fixes implemented

- **QA-8.10-01:** `public/js/uim-confirm.js` `formReview()` leaves `_uim_form_context` out of
  the confirmation fingerprint.
  - Why it happened: both scripts' capture submit listeners are on `document`. The
    `stopPropagation()` in `uim-confirm.js` doesn't stop the later `form-errors.js` listener,
    which appends the context after the fingerprint has been taken.
  - Why skipping it is safe: the field is only a recovery note for `RestoreFormContext`, which
    checks it against the request path, method and hidden values. It is built from field names
    and hidden values the fingerprint already covers. It still travels with the POST.
- **`tests/browser/uat-roles.mjs`:** the second-confirmation fallback is removed. One
  confirmation must submit.
- **QA-8.10-02:** new `copySeededDocuments()` in `tests/browser/lib/app-server.mjs`. When a
  browser-write fixture run has UAT logins and `UIM_QA_SECRET_DIR` is set, `bootApp()` copies
  only `browser-write-storage/app/private/documents` into the run's own storage.
  - Every directory on the path must be a real, owner-only (0700) directory, and symlinks or
    other non-regular entries are refused.
  - Copied files are 0600, and the seed copy is never served or modified.
  - Production download authorization (`visibleTo`, the policy, version selection) is
    unchanged.
- **QA-8.10-04:** `uim-confirm.js` accepts a `uim:clean` event, the counterpart of the
  existing `uim:dirty`, that clears a sheet dialog's dirty flag. `document-filter.js`
  `resetFolderInfo()` dispatches it after it clears the delete-proof password and hides the
  form. New typing marks the dialog dirty again, and the guard itself is unchanged.
- **QA-8.9-05:** new `tests/Concerns/ProtectedActionFixtures.php`, generalized from the
  reviewed PasswordPolicyTest setup:
  - `DatabaseTruncation` instead of an outer transaction, the synthetic audit origin, and a
    private per-test FileStore;
  - `signInBound()` binds the active session (QA-8.9-03), and acting as another user drops
    that binding.

  Applied to the 19 affected files. Protected calls send the actor's real fixture password as
  `actor_password`. `ProfilePhotoTest` now also checks that removal without proof is refused and
  keeps the photo. `MemberAccountsTest` sends the modal's `assignments_present` marker.
  `AdministratorSafeguardsTest` requires the revocation marker, not null. No production
  policy, middleware, ProtectedCommand, SecurityAudit or ActorStepUp code changed.
- **QA-8.10-07:** `Member\DashboardController` passes `assigneeOptions`,
  `committeeMemberReviewerOptions` and `approverOptions`, as the member committee-requests page
  does.
- **QA-8.10-08:** `components/actor-password.blade.php` uses an explicit `<label for>` and a
  unique input id. Compiled Blade lints.
- **W-L:** `PasswordPolicyTest::test_local_password_change_leaves_unrelated_sessions_unchanged`
  covers an unrelated member's session binding, remember token and password, which stay
  unchanged, and that member's session still authenticates (200). The changing session stays
  bound. Production session behavior is unchanged.
- `FulfillmentUiTest`: the label assertion now names the offending element (same assertion).
- **QA-8.10-05:** the `b3-navigation-runtime.mjs` fixture nests the range form inside the
  workload menu popover, as the real view does.
- **`uat-roles.mjs`:** new seeded-download checks: owner and shared committee get the exact
  bytes; the non-authorized committee gets a concealed 404.

## 8. Regression evidence

- `tests/browser/confirm-form-context.test.mjs` runs the real `uim-confirm.js` and
  `form-errors.js` offline. It passes 6/6 with the fix, and its first case fails against the
  pre-fix script. It also checks that these changes still trigger a review: the decision, a
  hidden request id, the form action, an added field. Cancel and focus restore, and proof never
  being displayed, are covered too.
- A scratch harness ran the exact new `uat-roles` confirmation block. With the pre-fix script it
  fails with "(actual: review)" and makes no POST, with one confirm click.
- Offline source suite: 272/272.
- `tests/browser/seeded-documents-copy.test.mjs` (4 tests) runs `copySeededDocuments()` on
  synthetic temp trees. It checks the exact bytes and modes and that the source is unchanged.
  It also checks refusals for group- or world-accessible directories, symlinked files and a
  symlinked secret directory, and that the call is guarded. Offline suite: 276/276.
- `tests/browser/modal-dirty-close.test.mjs` (3 tests) runs the real `uim-confirm.js`. Typed
  edits ask before closing, and "Keep editing" keeps the dialog open. A module reset closes
  without a prompt. Typing again after a reset prompts again.

## 9. Limitations and blockers

**BLOCKED — W-I Batch A append-only runtime evidence on 3316.**
- Needs: a restricted runner account on 3316 whose ledger grants forbid UPDATE and DELETE
  (`docs/phase8-b4-fresh-qa-environment-plan.md`, stages 5b–7).
- Also needs: the Batch A helper allowlist (`scripts/qa/security-audit-console.php`,
  referenced from `tests/TestCase.php`) to admit 3316. It excludes 3316 deliberately.
- Both are outside this mandate: no grant or account changes, and no change to Batch A port
  restrictions.
- Minimum authorization (prepared in detail in
  [`phase8-10-batch-a-3316-preparation.md`](phase8-10-batch-a-3316-preparation.md), W-PREP.1):
  1. a reviewed bootstrap-admin SQL that creates one restricted runner account (and a
     SELECT-only witness) on `test_uim_qa3316_audit`;
  2. a reviewed one-line allowlist change for 3316, **plus** a one-line digest-pinned image
     acceptance (found 12 November), plus a reviewed 3316 baseline driver;
  3. one approved "apply-and-test" window running the sole ledger migration, then the fixed
     two-file Batch A tests.

**BLOCKED — W-I Batch D.**
- `BatchDProtectedActionsTest` keeps its unconditional pre-boot refusal, and it was not armed.
- Needs (`docs/phase8-b4-batch-d-operator-handoff.md` §7):
  1. an independently reviewed, armed Batch D harness: attested app, exact isolated target,
     GD, file cache, session and storage fixtures, exact Feature selection;
  2. an owner-authorized run window.
- The remaining runtime security cases (true parallel proof/session/mutation races,
  lost-commit or provider outages, crash reconciliation) depend on that harness and on Batch A.
- Covered in the meantime by executed tests:
  - Phase3BConcurrencyTest: real MySQL row-lock contention, replayed approval, lock-timeout
    retry;
  - PasswordPolicyTest: protected-proof paths;
  - SecurityAuditTest and SecurityAuditPolicyTest: duplicate-ledger abort and policy
    persistence on the PHPUnit schema.

**DEFERRED — QA-8.10-06, UI copy/markup contract drift.**
- These Feature assertions predate the deliberate 3–11 November redesign, for example:
  - "Sign out" is now "Log out"; the login `<h1>` is now "Welcome back.";
  - `admin/dashboard` now has the topbar workload filter (`9ce72ee`);
  - `_details` now discloses import/consent evidence in `<details>`.
- Rewriting them would encode new UI conventions, which is a UI-owner decision, so they are
  listed, not changed. Per-test list: §6.

**RESOLVED — tracked artifacts deleted by a test run (QA-8.10-13), owner verified 12 November
(W-O.1).** The historical record follows.
- During W-B.1, `system-wide-ui-review.mjs` removed the tracked `artifacts/ui-ux-review/`
  directory before writing (its legacy design): 394 files deleted, 10 modified, all in the
  working tree only. Every file is committed, so nothing is lost. The directory had no
  uncommitted changes when this session started.
- The standing rules forbid `git checkout --` / `git restore` by the agent, so the owner should
  restore it: `git -C /home/joed/docu_repo_main restore -- artifacts/ui-ux-review`.
- None of it is staged or committed. The script now writes only to the private evidence
  directory in unified mode.

**Environment limits.**
- `b1-history-integration` is INCONCLUSIVE: headless Chromium restored by reload, not BFCache.
- `Phase7PerformanceEvidenceTest` is beyond the 128 MB CLI memory limit.
- Screen-reader, real-device and 400% zoom checks are manual
  (`docs/QA_ACCESSIBILITY.md`).

## 10. Acceptance assessment

**Phase 8.10 is NOT technically ready for owner acceptance; it stays PENDING.**

Verified with evidence:
- the rendered role/route matrix and request approval persistence (`uat-roles` 272/272);
- QA-8.10-01, 02, 04, 05, 07, 08, 10 and 14 fixed with regression tests;
- QA-8.9-05 protected-action fixtures (all audit 503s gone) and the W-L session isolation;
- responsive and keyboard acceptance (`phase7-acceptance` 100/100), the full three-stage
  workflow for all 10 committees (136 checks, approvals persisted), and 33 offline
  UI/accessibility runtime scripts.

Blocking acceptance:
- **Owner-only:** Batch A restricted grant and allowlist; the armed, reviewed Batch D harness.
  These carry the 22-route CSRF, forged-ID and stale-session cases, 429/Retry-After, media
  failure injection and true concurrency races.
- **Resolved since the first assessment:** QA-8.10-11 (focus return, verified live),
  QA-8.10-12 (test drift), `committee-requests` (31/31), `all-committee-workflow` (166/166).
- **File-manager browser acceptance:** all five scripts PASS (W-FM.1).
- **Accessibility (automated):** verified. The axe audit passes at all 8 viewports after the
  QA-8.10-15/16 fixes (W-G.1).
- **Owner/UI decisions:** QA-8.10-06 (UI copy and design-token drift), QA-8.10-09 (tests for
  the superseded two-stage workflow).
- **Manual:** screen reader, real devices, 200% and 400% zoom.
- ~~**Owner action:** restore `artifacts/ui-ux-review` (QA-8.10-13).~~ **Resolved, owner
  verified 12 November (W-O.1).**
