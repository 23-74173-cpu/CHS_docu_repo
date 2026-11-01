# Phase 4–6 Test Results

**Assessment date:** 2026-11-01  
**Overall execution state:** Focused PHPUnit acceptance and repeatable browser
acceptance passed in isolated unified QA targets. The persistent browser schema
remains protected from reset; its ten synthetic accounts were authenticated
read-only. Formal council policy sign-off remains separate from technical
verification.

## Required focused suites

| Command | Result | Tests | Assertions | Failures | Errors | Skips |
|---|---|---:|---:|---:|---:|---:|
| `tests/Feature/PhaseFourVersioningTest.php` | PASS via `scripts/qa/test-phpunit.sh` | 4 | 61 | 0 | 0 | 0 |
| `tests/Feature/PhaseFiveSearchTasksTest.php` | PASS via `scripts/qa/test-phpunit.sh` | 4 | 36 | 0 | 0 | 0 |
| `tests/Feature/PhaseSixExportTest.php` | PASS via `scripts/qa/test-phpunit.sh` | 2 | 12 | 0 | 0 | 0 |

Combined PHPUnit result: **10 tests, 109 assertions, 0 failures, 0 errors,
0 skips**. The runner migrated only `disposable PHPUnit schema`.

Combined browser result: **318 checks, 0 failures** across the four repeatable
browser suites. The persistent synthetic login audit is recorded separately
and is not included in the 318-suite total.

The default `phpunit.xml` target remains protected; the approved runner
overrode it only after exact unified-QA preflight.

## Safe checks executed

- PHP syntax checks passed for:
  - `app/Services/DocumentVersions.php`
  - `app/Services/UnifiedSearch.php`
  - `app/Services/ActionCenter.php`
  - `app/Http/Controllers/Admin/DocumentController.php`
  - `app/Policies/DocumentPolicy.php`
- `git diff --check` passed.

## Browser and migration checks

- Persistent browser schema preparation passed: 52 migrations and controlled
  `UatTestSeeder` fixtures were applied to `persistent browser schema`.
- Persistent browser account authentication: **10/10 read-only logins passed**.
- Persistent account audit: all ten approved identities have the expected
  member/admin roles and committee assignments; no fixture reset or reseed was
  used.
- Disposable browser-write target:
  `disposable browser-write schema` / `scoped browser-write account`; 52 migrations and
  controlled UAT fixtures were prepared through the guarded runner.
- `uat-roles.mjs`: **261 checks passed, 0 failures**.
- `document-workflow.mjs`: **40 checks passed, 0 failures** after updating
  obsolete card/menu assumptions to the current Documents Workspace list
  entry and detail action contract.
- `portal-nav-smoke.mjs`: **7 checks passed, 0 failures** after removing the
  superseded partial-navigation/sidebar assumptions and using current full
  navigation boundaries.
- `phase46-acceptance.mjs`: **10 checks passed, 0 failures**, covering unified
  search, My Tasks, export authorization/content type/title column and formula
  protection, plus version-download denial.
- All write-heavy suites ran only against the disposable browser-write schema.
  The persistent browser schema was not reset, reseeded, or overwritten.

## Password repair evidence

- Ten exact `uat.*@example.test` synthetic accounts were verified.
- All ten pre-repair hashes differed from the private `UAT_PASSWORD`.
- A private mode-600 backup of affected user records was created outside the
  repository.
- Only `users.password` was updated using Laravel's configured `Hash` facade.
- User IDs and every non-password field matched the backup after repair.

## Resulting browser totals

| Suite | Target | Checks | Result |
|---|---|---:|---|
| `uat-roles.mjs` | `disposable browser-write schema` | 261 | PASS |
| `document-workflow.mjs` | `disposable browser-write schema` | 40 | PASS |
| `portal-nav-smoke.mjs` | `disposable browser-write schema` | 7 | PASS |
| `phase46-acceptance.mjs` | `disposable browser-write schema` | 10 | PASS |
| Persistent synthetic login audit | `persistent browser schema` | 10 | PASS |

## Historical evidence

Earlier repository reports contain historical focused-test totals, but they are not current execution evidence for this acceptance run and are not substituted for fresh verification.
