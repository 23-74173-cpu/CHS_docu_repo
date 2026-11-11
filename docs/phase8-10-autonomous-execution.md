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
| W-A | 22-route authorization inventory | W-01 fixture | PENDING |
| W-B | Fresh-proof UX | — | PENDING |
| W-C | B3 editor | — | PENDING |
| W-D | Accounts, scope, authorities, roster | — | PENDING |
| W-E | Documents and grants; fixture storage mismatch | — | IN PROGRESS (storage mismatch RESOLVED; download visibility PASS) |
| W-F | Media | — | PENDING |
| W-G | Responsive layout and accessibility | — | PENDING |
| W-H | Navigation and regressions | — | PENDING |
| W-I | Runtime security evidence (Batch A / Batch D) | restricted grant, armed gate | PENDING |
| W-J | Owner acceptance | all above | PENDING |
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

## 6. Test results and defects

| Finding | Status | Evidence |
|---|---|---|
| QA-8.10-01: a spurious "Selections changed" review on the first confirmation of recovery-scoped forms | **RESOLVED** (W-01.2) | Offline fixture fails before the fix and passes after it; live `uat-roles` 268/268 with `firstOutcome=submitted` and the approval saved |
| QA-8.10-02: seeded document bytes live in the seed storage, but browser runs serve from fresh per-run storage, so seeded downloads could not be exercised | **RESOLVED** (W-E.2) | Harness copy with guards; live downloads return the exact bytes (200), and the unauthorized member gets a concealed 404 |
| QA-8.10-04: the dirty-close guard kept a stale "unsaved changes" flag after a module reset the dialog's only form (folder-info proof cleared on folder switch), so close prompted spuriously and in-flight reads weren't cancelled | **RESOLVED** (W-H.2) | `b3-folder-info` PASS; `modal-dirty-close.test.mjs` 3/3, with its reset case failing on the old script |
| QA-8.10-05: the `b3-navigation-runtime` dashboard fixture placed the range form outside `[data-workload-menu]`, unlike the real Blade markup | **RESOLVED** (test fixture) | `b3-navigation-runtime` PASS |
| QA-8.10-07: the member dashboard returns HTTP 500 ("Undefined variable `$approverOptions`") when its attention list renders a request's actions | **RESOLVED** (W-K.4) | `DashboardController` passes the same eligible-people sets as the committee-requests page; the three `MemberDashboardTest` cases pass |
| QA-8.10-08: the shared `x-actor-password` proof field relied on an implicit `<label>` wrapper (valid HTML, but breaks the project's explicit-label convention) | **RESOLVED** (pending W-K.5 confirmation) | Explicit `for`/`id` with a unique id; compiled Blade lints; offline suites pass |
| QA-8.9-05: about 20 Feature files on protected routes use an outer transaction and no audit origin | **RESOLVED for the protected-action fixture defects** | All 88 audit 503s gone (W-K.4). Shared `ProtectedActionFixtures` trait (truncation, audit origin, durable cache, bound session). Real proof payloads for scope, authority, media, deletion and email changes. Remaining failures are QA-8.10-06 and QA-8.10-09 |
| QA-8.10-09: the Feature tests for the earlier two-stage Phase 3B request/document flow don't match the current three-stage draft → Committee Member review → Facilitating Officer flow (`9ce72ee`); 14 cases | **DEFERRED** (business-flow rewrite; owner/workflow-author decision) | W-K.6 |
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
- Minimum authorization:
  1. a reviewed bootstrap-admin SQL that creates one restricted runner account (and a
     SELECT-only witness) on `test_uim_qa3316_*`;
  2. a reviewed one-line allowlist change for 3316;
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

**Environment limits.**
- `b1-history-integration` is INCONCLUSIVE: headless Chromium restored by reload, not BFCache.
- `Phase7PerformanceEvidenceTest` is beyond the 128 MB CLI memory limit.
- Screen-reader, real-device and 400% zoom checks are manual
  (`docs/QA_ACCESSIBILITY.md`).

## 10. Acceptance assessment

PENDING.
