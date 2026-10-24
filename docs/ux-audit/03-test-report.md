# UI/UX Audit Test Report

Audit date: 2026-10-18

## Baseline and final checks

The user explicitly requested full tests and Pint before changes and again after fixes/end. Baseline commands were run before creating any audit deliverables. No application fix was made; full checks were repeated to establish whether the known baseline mismatch persisted.

| Check | Baseline (before audit files) | Final/current audit state | Notes |
|---|---|---|---|
| `php artisan test` | FAIL | FAIL (same reproduced assertion) | `MemberDashboardTest` expects a request detail dialog absent from the rendered dashboard. Output reports 2 skipped GD-dependent cases; total suite summary was truncated due the failure, so complete pass/fail/assertion totals are NOT VERIFIED. |
| `./vendor/bin/pint --test` | FAIL | PASS | Baseline run reported pre-existing untracked `UserGuideController.php` and `UserGuidePolicy.php` needing two formatting/import fixers. A later final run passed after concurrent worktree changes updated those files; this was not an audit code fix. |
| Focused `php artisan test --compact tests/Feature/MemberDashboardTest.php` | — | FAIL | Reproduces the detail-dialog mismatch in two dashboard tests. No tests were removed/changed. |
| `php artisan route:list --except-vendor` | PASS (command completed) | — | Reports 112 routes. The active worktree included untracked UserGuide-related routes/code. |
| `./vendor/bin/pint --test` final rerun | — | PASS | Run after audit documentation edits; concurrent User Guide changes were present and are not audit-owned. |
| `php artisan test --compact` final rerun | — | FAIL | Same dashboard detail-dialog mismatch remains; run after audit documentation edits. |
| Browser/axe | NOT RUN | NOT RUN | Shared Playwright helper may use destructive `migrate:fresh`; an isolated browser DB was not verified. |
| Lighthouse / Core Web Vitals | NOT RUN | NOT RUN | No audit-run Lighthouse capture; no before/after metrics. |

## GD-dependent skips

The full-suite attempt reports `skipped: 2`. README and repository docs identify two `PublishingTest` image cases as GD-dependent; the exact per-test report was not available in the truncated failure output, so attribution in this audit is **consistent with repository documentation, not verified from this run**.

## A11y, performance, and viewport coverage

| Required evidence | Status | Detail |
|---|---|---|
| 360×800 | NOT RUN in this audit | Existing `docs/QA_ACCESSIBILITY.md` records a previous representative run, not this audit's run. |
| 390×844 | NOT RUN | No audit browser session. |
| 768×1024 | NOT RUN in this audit | Prior representative run documented; not re-executed. |
| 1024×768 | NOT RUN | No audit browser session. |
| 1440×900 | NOT RUN in this audit | Prior representative run documented; not re-executed. |
| 1920×1080 | NOT RUN | No audit browser session. |
| Landscape phone / 200% zoom / 320px reflow | NOT VERIFIED | Requires browser/human review. |
| Axe on key routes | NOT RUN | Package and browser test infrastructure exist, but safe isolated DB setup was unavailable. |
| Screen readers / real mobile | NOT VERIFIED | Requires manual human/device testing; see `docs/QA_ACCESSIBILITY.md`. |
| Lighthouse LCP/CLS/INP/asset bytes | NOT RUN | No measurement captured by this audit. |

## Existing reference checks (not claimed as audit-run verification)

`docs/QA_ACCESSIBILITY.md` records a previous automated representative run at 360/768/1440: 33 page/viewport rows without horizontal overflow, 976 visible interactive elements with accessible names, all images carrying `alt`, reduced-motion behavior, and visible focus indicators on `/` and `/login`. Its manual screen-reader, keyboard, 400% zoom, forced-colors, and real-device checklist is explicitly not verified. `docs/FRONTEND-CONVENTIONS.md` contains historical performance measurements. These are context only and not before/after results from this audit.

## Security and regression scope

- No security-sensitive application files or tests were changed.
- No private-document streaming, authorization, guest receipt signature, or single-use behavior was changed.
- The application-level test suite is not green at baseline, so the audit cannot certify a no-regression full-suite result.
- Concurrent unrelated User Guide feature work modified tracked files during this audit. Those changes were neither made by this audit nor included in its findings as remediations; they remain unstaged.
- The User Guide feature changes also caused the final Pint result to differ from baseline; this audit cannot certify the provenance or full quality of that concurrent change.
- The prompt required rerunning both full checks at the end and committing logical steps. The full test was rerun and still failed; Pint was rerun and passed after concurrent worktree changes updated files. No audit commits were created because the worktree contains unowned concurrent changes. The missing commit requirement is an explicit incomplete requirement, not a pass.
