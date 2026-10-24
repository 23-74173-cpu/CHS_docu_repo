# Test and evidence log

**Date:** 24 October 2026. **Revision:** `d01c4da4c5de0abe8f82420017e62731b2d67afa`; dirty worktree with numerous pre-existing untracked files. No application code or developer tests were edited. New reports/evidence were added only under this directory; existing `qa-audit/` artifacts were preserved.

## Environment and safety

- **UAT isolation:** `php scripts/uat.php check` → `UAT verified: testing / chs_uim_test; database sessions; isolated cookie, file cache and storage; credential configured.` Seed ran through `php scripts/uat.php seed` against the guarded test schema (reconfirmed during final verification). No `.env` contents, password, real private document, or real account data was included in evidence.
- **Runtime:** UAT server started at `http://127.0.0.1:8001`; `/login` returned HTTP 200 and 133,950 bytes. Server remained reachable during final Playwright check; background shell reports process completion/timeout after serving requests. Only the approved UAT URL was used for direct runtime checks.
- **Browser safety:** `RESPONSIVE_TEST_SERVER=1 node tests/browser/accessibility-responsive.mjs` initially refused to run because no guarded UAT password was exported. A second attempt using a PHP one-liner failed before invoking the browser because the autoloader was not included. Final guarded run included `require "vendor/autoload.php"`, read `.env.uat` in-process without printing its contents, validated password length, and invoked only the browser script against the UAT server. No credential was passed into report output.
- **Independent browser probe refusal:** `node qa-audit/tests/rbac-probe.mjs` without required browser DB settings exited 1 before boot, explicitly refusing destructive setup because the isolated test DB identity/account was not configured in process. Safe refusal; not a product failure. Do not run its `migrate:fresh` helper without the explicit guarded DB environment.
- **Tool limits:** The foreground UAT serve invocation had a 120-second timeout; a background start was attempted and timed out after serving requests. The exact 320/390/768/1440 all-role-page matrix requested in the brief was not completed. No live Google Forms, OAuth, external mail, production database, or real private document was touched.

## Commands and outcomes

| Command / probe | Outcome | Interpretation / evidence |
|---|---|---|
| `php scripts/uat.php check` | PASS | Confirmed isolated testing environment and `chs_uim_test`; no values disclosed. |
| `php scripts/uat.php seed` | PASS | Guarded fictional UAT fixture seed. |
| `curl -sS -o /tmp/opencode/uat-login.html -w '%{http_code} %{size_download}\n' http://127.0.0.1:8001/login` | PASS while server reachable: `200 133950` | Login rendered. A later invocation failed to connect after server termination; noted as runtime limitation, not app failure. |
| `RESPONSIVE_TEST_SERVER=1 node tests/browser/accessibility-responsive.mjs` | REFUSED / setup error | `UAT_PASSWORD must be provided through the guarded UAT server environment.` |
| `php -r '... Dotenv\Dotenv::parse(...) ...'` without autoload | FAIL before test | PHP fatal `Class "Dotenv\\Dotenv" not found`; no application mutation. |
| Guarded PHP one-liner with `require "vendor/autoload.php"`, parse `.env.uat` in memory, validate length, set UAT env, run `node tests/browser/accessibility-responsive.mjs` | PASS | Output: `All accessibility/responsive checks passed.` Bounded custom checks, selected axe rules, keyboard/reduced motion. Sanitized output is copied to `evidence/logs/current-accessibility-responsive.log`; no credentials are printed. |
| `php artisan test --compact tests/Feature/OperationalCommitteeTest.php tests/Feature/CommitteeRequestsTest.php tests/Feature/CommitteeRequestDetailsTest.php tests/Feature/DocumentWorkflowTest.php tests/Feature/RequestsTest.php tests/Feature/MemberAccountsTest.php tests/Feature/GuestDeliveryTest.php tests/Feature/GuestReviewTest.php tests/Feature/Phase3BWorkflowTest.php` | PASS, rerun during final verification | 150 tests, 150 passed, 1,154 assertions, 24.764s. This is the reliable focused PHP result. |
| Earlier targeted test command included nonexistent `tests/Feature/CommitteeWorkflowAuthoritiesTest.php` | NOT RUN | Exited 2 before tests; file absent. Corrected test selection above. |
| `php artisan test --compact tests/Feature/PublishingTest.php tests/Feature/MemberDashboardTest.php tests/Feature/AdminAnalyticsTest.php tests/Feature/AdministratorSafeguardsTest.php tests/Feature/UatAuthorizationTest.php tests/Feature/FrontendConventionsTest.php` | INDETERMINATE | Tool output was truncated to generated CSS/HTML and did not show a trustworthy terminal summary; do not count as pass. |
| Prior preserved `../evidence/logs/independent-audit.log` | PASS, historical synthetic probe | 45 labeled assertions passed at the time recorded; includes IDOR/CSRF/guest signed URL/role/session checks. Not rerun in this audit because guarded runner env was not available to that custom script. |
| Prior preserved `../evidence/logs/rbac-probe.log` | Historical role × route matrix | Includes guest, unassigned, multi-committee, adviser, executive and legacy states. Do not represent as newly run in this audit. |
| Prior preserved `../evidence/logs/phpunit-full.log` | Historical full-suite log | 513 tests; 511 passed, 2 skipped. Not run fresh in this audit. |

## Browser observations (bounded)

- Current direct Playwright login smoke: title “Log in — CHS SC · UIM”, one `main`, H1 “Log in”, no horizontal overflow at 320 or 390, no captured browser console/runtime errors. A screenshot was created at `evidence/screenshots/login-320.png`.
- Guarded `accessibility-responsive.mjs` passed. The script source uses 390, 360, 768 and 1440 viewports—not 320—plus public/admin/member routes and selected keyboard/reduced-motion checks. The pass is not whole-site WCAG conformance.
- The previous `responsive-audit.log` records a failed main-landmark assertion on login/portal pages. Current quick login check now observed a main landmark; portal-wide rerun on the exact same script/version is not established in this report. Treat the older failure as a historical finding that needs reconciliation before calling it fixed, not as a current confirmed defect or confirmed remediation.

## Reproducibility and omitted checks

Do not run full tests/builds just to increase apparent coverage. Before any destructive/helper-driven browser test, require successful `php scripts/uat.php check` or the documented isolated DB environment and verify the test schema identity. No complete feature tests were run for folders because folders are absent. No load test, production query, deployment restore, external integration or real-device/screen-reader test was performed.
