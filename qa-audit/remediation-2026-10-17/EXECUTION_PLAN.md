# P1/P2 Remediation Execution Record

## Scope
- [x] P1.1 Browser-suite determinism and CI gate — 18/18 suites passed on final recorded runs.
- [x] P1.2 Main landmarks and accessibility regression guard — main landmarks, axe smoke, responsive and 10/10 keyboard verified.
- [x] P2.1 Enforcing CSP without inline script execution — enforcement verified; Boost inline logger excluded only in the testing server.
- [x] P2.2 Password policy hardening and MFA decision — password rule verified; MFA explicitly deferred.
- [x] P2.3 Larastan/PHPStan gate and CI enforcement — level 5 passes with an explicit 195-diagnostic baseline and fail-proof.
- [x] Independent regression and staging-readiness record — reports written; normal DB migration/cache recovery separately backed up and verified.

## Baseline
- Date: 2026-10-17
- Branch: main
- HEAD: c9697fca5307e0e7ebf3c4b62c780bca22cc2117
- Worktree: already dirty before remediation; pre-existing changes are preserved.
- Database rule: only the testing `chs_uim_test` schema is used; full PHPUnit runs use `UIM_TEST_EXISTING_SCHEMA=1` where destructive schema operations are not permitted.

## Decisions
| Decision | Rationale |
|---|---|
| Keep original `qa-audit/reports/` immutable | Historical audit evidence must remain distinct from post-remediation evidence. |
| Use request nonces plus external modules for CSP | Allows enforce-mode CSP without `unsafe-inline` or `unsafe-eval`. |
| Defer MFA unless complete recovery/enrollment is safely deliverable | Strong passwords alone are not MFA; a partial implementation would increase risk. |
