# Phase 7 Regression Remediation

## Latest guarded acceptance run

The final fully configured guarded PHPUnit regression passed **635 tests:
634 passed, 1 intentional skip, zero failures/errors, and 6,227 assertions**.
The latest affected focused suites passed **65 tests and 566 assertions**.
The authenticated responsive-browser acceptance passed **100 checks** across
member/admin dashboard, Documents Workspace and search at
320/390/768/1024/1440px; no browser-facing source changed in this closure.

The affected additions assert request/offer/comment/grant events and denial
state preservation; document upload/revision and workflow return/rejection
events; folder audit events; and existing committee-request replay/race
preservation. The changes are test-only; no application defect was confirmed
or fixed. An initial offer-event assertion used a null document ID although
the writer links it to the offered document; the assertion was corrected and
the focused rerun passed.

The first full-suite attempt omitted `UIM_UNIFIED_QA=1`; eight UAT seeder
data-provider cases failed at the seeder's outer QA environment guard. The
run was repeated with the documented unified-QA flag and passed. This was an
invocation configuration issue, not an application defect. Historical test
counts below remain separate and are not added to current counts.

The expanded test run exposed legacy seeders tied to `chs_uim_test` and UAT
fixture tests that expected the old persistent storage path. The guarded
PHPUnit runner now enables fixture seeders only after QA preflight and stores
UAT document fixtures in a mode-700 temporary directory removed on exit.
Seeder guards require the exact disposable PHPUnit schema and explicit runner
flags. Focused compatibility tests and the subsequent full suite passed.
This corrected test-environment compatibility; no application authorization
was weakened and no production or persistent UAT storage was used.

The earlier direct Artisan result (3 tests/12 assertions) remains
**unverified**; its target identity was not recorded. Historical test counts
below remain separate and are not added to current counts.

**Assessment date:** 1 November 2026
**Environment:** Unified QA disposable PHPUnit schema (`disposable PHPUnit schema`)
**Scope:** Final remediation of the previously reported full-suite failures

## PHPUnit evidence

The prior 622-test snapshot below is historical and has been superseded by the
current 631-test result above. That earlier guarded regression after adding
the Phase 7 performance measurement test completed with:

- **622 tests**
- **621 passed**
- **1 intentional skip**
- **0 failures**
- **0 errors**
- **6,059 assertions**

The expanded closure suite (8 tests/49 assertions) and performance test
(1 test/55 assertions) were included in that run. It used the guarded
disposable PHPUnit target; the persistent browser schema was not reset.

The preceding guarded regression snapshot completed with:

- **613 tests**
- **612 passed**
- **1 intentional skip**
- **0 failures**
- **0 errors**
- **5,955 assertions**

The focused remediation run covering `PersonalFolderTest` and
`FulfillmentUiTest` completed with 20 tests, 1,523 assertions, and no
failures or errors.

## Corrections

1. Personal-folder fixtures no longer assume that a canonical folder root has
   database ID `1`. They use the root returned by `FolderService`, preserving
   the foreign-key constraint and making the tests independent of auto-
   increment state.
2. The fulfillment UI contract test now targets the current Documents
   Workspace routes and labels. It does not broaden authorization or change
   application behavior.

The earlier confirmed portrait-upload type error, stale request empty-state
assertion, unified-QA fixture authorization, UAT schema assumptions, lazy
loading contract, debug-share fixture, and browser committee-switch timing
issues remain covered by the preceding remediation evidence.

## Phase 7 position

The full PHPUnit regression gate is green apart from one explicitly reported
skip. Phase 7 remains **PARTIAL / IN PROGRESS** because systematic denied-write
coverage across each applicable record/action, exhaustive route/action audit
contracts, and broad cross-user leakage cases remain incomplete, alongside
formal performance/severity/council decisions.
Current query-count, query-plan, concurrency, and browser timing evidence is
summarized in the current security/performance verification report. No
production or protected database was modified.
