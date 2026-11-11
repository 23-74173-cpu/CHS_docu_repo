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
| W-K | QA-8.9-05 Feature files | — | PENDING |
| W-L | PasswordPolicyTest session-isolation gap | — | PENDING |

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

## 6. Test results and defects

| Finding | Status | Evidence |
|---|---|---|
| QA-8.10-01: a spurious "Selections changed" review on the first confirmation of recovery-scoped forms | **RESOLVED** (W-01.2) | Offline fixture fails before the fix and passes after it; live `uat-roles` 268/268 with `firstOutcome=submitted` and the approval saved |
| QA-8.10-02: seeded document bytes live in the seed storage, but browser runs serve from fresh per-run storage, so seeded downloads could not be exercised | **RESOLVED** (W-E.2) | Harness copy with guards; live downloads return the exact bytes (200), and the unauthorized member gets a concealed 404 |
| QA-8.10-04: the dirty-close guard kept a stale "unsaved changes" flag after a module reset the dialog's only form (folder-info proof cleared on folder switch), so close prompted spuriously and in-flight reads weren't cancelled | **RESOLVED** (W-H.2) | `b3-folder-info` PASS; `modal-dirty-close.test.mjs` 3/3, with its reset case failing on the old script |
| QA-8.10-05: the `b3-navigation-runtime` dashboard fixture placed the range form outside `[data-workload-menu]`, unlike the real Blade markup | **RESOLVED** (test fixture) | `b3-navigation-runtime` PASS |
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

## 10. Acceptance assessment

PENDING.
