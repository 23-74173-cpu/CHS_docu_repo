# Test Execution Log — CHS SC · UIM

Chronological record of every command run during the audit, with outcomes and
artifact paths. All execution used the isolated `chs_uim_test` schema; the real
`chs_uim` database was never touched and no `.env`/credential file was read.

## 1. Environment & isolation proof (no secrets)

| Item | Value |
|------|-------|
| PHP | 8.5.11 (NTS) |
| Laravel | 13.35.0 |
| PHPUnit | 12.5.38 |
| Node | v25.2.1 |
| Playwright | 1.61.1 |
| DB driver / server | `mysql` / `13.0.2-MariaDB` |
| Test schema | `chs_uim_test` (30 InnoDB tables) |
| Test DB user | `chs_test` (granted only on `chs_uim_test`) |
| Worktree | dirty, HEAD `c9697fc` (user + parallel-agent changes preserved) |

**How isolation is guaranteed (not assumed):**

1. `phpunit.xml:21,26-30` pins `APP_ENV=testing`, `DB_CONNECTION=mysql`,
   `DB_HOST=127.0.0.1`, `DB_DATABASE=chs_uim_test`, `DB_USERNAME=chs_test`. It
   also sets `MAIL_MAILER=array` (no real email) and `SESSION_DRIVER=array`.
2. `tests/browser/lib/app-server.mjs:24` **hard-refuses** `migrate:fresh`,
   `migrate:refresh`, `migrate:reset`, `db:wipe` unless
   `DB_DATABASE === 'chs_uim_test'`. Every audit browser script boots through
   `bootApp()`, so destructive setup can only hit the test schema.
3. Read-only inspection used `APP_ENV=testing php artisan db:show` and
   `tinker` `SELECT`/`SHOW` only; both reported database `chs_uim_test`.
4. No `.env`, `.env.uat`, credential, or UAT password was read or printed.
   Secrets are masked throughout the reports and logs.

## 2. Static analysis & supply chain

| Command | Result |
|---------|--------|
| `vendor/bin/pint --test --format agent` | pass (no violations) |
| `composer validate` | valid |
| `composer audit` | 0 advisories |
| `npm audit --include=dev` | 0 vulnerabilities |
| tracked-secret scan | clean (only `.env.example` tracked) |

## 3. Full PHPUnit suite

```
php artisan test --compact > qa-audit/evidence/logs/phpunit-full.log 2>&1   EXIT=0
{"tool":"phpunit","result":"passed","tests":513,"passed":511,"assertions":4359,"duration_ms":36770,"skipped":2}
```

Artifacts: `qa-audit/evidence/logs/phpunit-full.log` (+ `.exit`).

Skips and why they are benign:

- `Phase3BConcurrencyTest` — row-lock concurrency test; the guard skips only on a
  non-MySQL driver. MySQL is the configured driver and CI runs MySQL 8.0 → runs.
- Two `PublishingTest` image cases — skip because the local MariaDB lacks the
  `gd` extension; CI's Docker build installs `gd` → runs.

No test was weakened or deleted.

## 4. Independent browser campaigns (author: this audit)

| Script | Result | Artifact |
|--------|--------|----------|
| `qa-audit/tests/independent-audit.mjs` | **45/45 checks passed, exit 0** | `evidence/logs/independent-audit.log` |
| `qa-audit/tests/rbac-probe.mjs` | exit 0 — status matrix, 7 identities × 15 routes | `evidence/logs/rbac-probe.log` |
| `qa-audit/tests/keyboard-audit.mjs` | **10/10 passed, exit 0** | `evidence/logs/keyboard-audit.log` |
| `qa-audit/tests/responsive-audit.mjs` | 73 pass / 27 fail (all: missing `main` landmark), exit 1 | `evidence/logs/responsive-audit.log` |
| `qa-audit/tests/perf-smoke.mjs` | exit 0 — medians 31–72 ms | `evidence/logs/perf-smoke.log` |
| `qa-audit/tests/repro-committee-create.mjs` | create flow OK when authorities seeded | console |
| `qa-audit/tests/repro-native-submit.mjs` | native submit OK at 320 px and 1280 px | console |
| `qa-audit/tests/repro-portal-nav.mjs` | correct route 200; forward-active restored in ~100 ms | console |

Screenshots: `qa-audit/evidence/screenshots/*.png` (10 files, 390 px).

## 5. Developer browser suites (run for comparison)

| Suite | Result | Log |
|-------|--------|-----|
| `tests/browser/uat-roles.mjs` | FAIL (stale selector `:113`) | `browser-uat-roles.log` |
| `tests/browser/accessibility-responsive.mjs` | PASS | `browser-accessibility-responsive.log` |
| `tests/browser/committee-requests.mjs` | FAIL (unseeded authorities) | `browser-committee-requests.log` (+ rerun) |
| `tests/browser/navigation-behavior.mjs` | FAIL (unseeded CMS content) | `browser-navigation-behavior.log` |
| `tests/browser/portal-nav-smoke.mjs` | FAIL (assertion race + wrong route) | `browser-portal-nav-smoke.log` |
| `tests/browser/leadership-cards.mjs` | PASS | `browser-leadership-cards.log` |

Each failure was root-caused to the harness and disproved as a product defect via
the repro scripts above. Full analysis: `FINDINGS.md` QA-001.

## 6. Reference inspection (read-only)

- Routes: `php artisan route:list` (115 routes).
- Schema: `APP_ENV=testing php artisan db:show` + read-only queries against
  `chs_uim_test` (30 InnoDB tables; composite indexes on hot paths).
- Policies: `DocumentPolicy`, `CommitteeRequestPolicy`, `DocumentRequestPolicy`,
  `GuestRequestPolicy`, `UserPolicy`, `SiteContentPolicy`.
- Middleware: `EnsureRole`, `EnsureActiveSession`, `SecurityHeaders`,
  `AuthenticateGoogleFormImport`.
- Core services: `DocumentWorkflow`, `CommitteeRequests`,
  `CommitteeWorkflowAuthorities`, `GuestDeliveries`, `GuestRequests`.
- Selected Blade: `components/app-shell.blade.php`, `auth/login.blade.php`,
  `committee-requests/_details.blade.php`, `member/committee-request-form.blade.php`,
  `uim-alternative.blade.php`.

## 7. Tool limitations & skipped cases

| Limitation | Consequence |
|------------|-------------|
| `pdo_sqlite` unavailable | Any sqlite-backed browser harness cannot boot; MySQL `bootApp` suites used instead |
| Local MariaDB lacks `gd` | Two `PublishingTest` image cases skip locally (pass in CI) |
| `scripts/test-disposable.sh` needs `test_uim_*` CREATE privilege | Not runnable here; the standard suite against `chs_uim_test` was the viable path |
| No automated WCAG engine (axe) | a11y checked via hand-rolled assertions + manual keyboard, not certification |
| Audit safety rules forbid load/DoS | No load test; only the bounded latency smoke (6 sequential loads) |
| External Google OAuth | No live callback; SSO assessed by source inspection |
| No real email/queue worker | `sync` queue; dispatch verified structurally |
| FrankenPHP/Docker | Not booted locally; CI Docker build + PHP-limits config inspected |

## 8. Cleanup / safety

- All browser scripts ran against `chs_uim_test` (which they `migrate:fresh`).
- No `git reset --hard`, `git checkout --`, or destructive cleanup was run.
- Orphaned `php -S` test servers left by killed runners were reaped.
- Only `/tmp` received screenshots; the repo received only `qa-audit/` artifacts.
