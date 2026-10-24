# UI/UX Audit Findings

Audit date: 2026-10-18  
Branch: `ux-audit/2026-10-18`

## Assumptions

- The existing feature/browser suites, architecture references, and committed design conventions represent intended product behavior unless direct evidence shows otherwise.
- The active branch name already matched the requested `ux-audit/<date>` convention, so no branch switch was needed.
- Current worktree changes are not audit-owned. UserGuide files and route changes appeared before and during the audit; they have been preserved and not staged.
- Since the full suite fails on an existing dashboard contract mismatch before any audit changes, audit work will not modify that unrelated route/view/test contract without a clean baseline. A focused test reproduced the same mismatch.
- Only the safe non-destructive and already documented accessibility/browser coverage can support verification claims; no real production or external Google/Mail integration is assumed.
- Lighthouse scores, screenshots, and manual device/screen-reader results are marked unverified unless produced by this audit run. No screenshots were captured because the app's required isolated browser database was not provisioned/verified for this run.

## Findings

| ID | Severity | Surface | Persona | Description / reproduction | Expected vs actual | Evidence | Status |
|---|---|---|---|---|---|---|---|
| UX-001 | P0 (verification blocker) | Test/QA | Developer/QA | Run `php artisan test` at baseline, before audit changes. `MemberDashboardTest::test_dashboard_request_items_open_their_exact_authorized_detail_dialog` and `test_multi_committee_dashboard_follows_active_committee_context` assert the dashboard includes `data-open-modal="committee-request-member-{id}"`; current `resources/views/member/dashboard.blade.php` renders plain queue `<li>` items and no such action/dialog. | Expected: request row opens its exact authorized detail dialog. Actual: assertion fails; no exact detail affordance is rendered. | Baseline output saved by harness at `/home/joed/.local/share/opencode/shell/9eb5a0e79d6a02a2c1f116314799db6b90091cf3/sh_14e53d1200012NGa31dNcGbNa5.out`; targeted rerun reproduced it. | Deferred — pre-existing, separate worktree changes and test fails before audit edits; fix requires implementing detail dialog behavior and relevant testing, which is beyond safe attribution while baseline is red. |
| UX-002 | P1 (quality gate) | PHP style / repository | Developer/QA | Run `./vendor/bin/pint --test` at baseline. Pint initially reports `app/Http/Controllers/UserGuideController.php` and `app/Policies/UserGuidePolicy.php` need `no_unused_imports` and `blank_line_after_namespace`. A final run later passed after concurrent worktree activity changed those files. | Expected: baseline Pint passes. Actual: baseline fails; current final state passes. | Baseline and final Pint command results in session. | Fixed outside audit by concurrent worktree changes; no audit PHP edit or commit. Ownership/review of UserGuide work remains separate. |
| UX-004 | P2 (review provenance) | Repository / audit branch | Developer/QA | While the audit was running, existing worktree activity added a User Guide route, navigation, page, JS module, feature test, provider binding, and CSS to tracked/untracked files. These were absent from the initial `git status` except for some untracked controller/policy files; they are unrelated to this audit and were not staged. | Expected: audit changes remain attributable and reviewable. Actual: unrelated concurrent work is present in tracked and untracked files. | Initial and subsequent `git status --short`; `git diff` on `routes/web.php`, layouts, `public/js/ui.js`, provider, and CSS. | Deferred — preserved unchanged; review/commit by its owner. |
| UX-003 | P2 (verification coverage) | UI / accessibility | All personas | Audit prompt asks for exhaustive flow/persona/viewport checks, axe on key pages, screenshots at six viewports, Lighthouse, and manual keyboard/zoom coverage. Those checks were not executed during this audit because no verified isolated browser DB was available and destructive shared Playwright setup is prohibited. Existing repo documentation records only representative automated checks and explicitly unverified manual checks. | Expected: complete evidence for all requested routes/states and breakpoints. Actual: only route/view inventory and existing coverage map produced; audit-specific browser, axe, Lighthouse, screenshot, device, and manual flows remain unverified. | `docs/QA_ACCESSIBILITY.md`; `docs/agents/qa-and-commands.md`; no audit-run screenshots. | Deferred — requires an isolated Chromium/MySQL environment and human/device testing for some items. |

## Needs client decision

- No behavior was changed where business intent or policy could be ambiguous.
- Branding, terminology, and organization copy decisions were not inferred from an incomplete/failed browser review.

## Security and data integrity review

- No application behavior, business rules, document lifecycle, policy, database, or secret configuration was changed by this audit.
- Private document and guest receipt invariants were not modified. Their runtime behavior was not independently exercised in this audit run; see `03-test-report.md`.
- Pre-existing worktree changes remain untouched and unstaged.
