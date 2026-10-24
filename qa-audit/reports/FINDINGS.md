# Findings Register — CHS SC · UIM

Independent audit, 2026-10-17 · revision `c9697fc` (dirty tree).
Severity scale: **Critical / High / Medium / Low / Info**.

**Headline: 0 Critical, 0 High, 0 Medium, 4 Low, 3 Info.** No finding blocks
release. Every finding below is either a hardening/governance item or a
maintainability gap in the *developer's own harness* — none is a defect in the
shipped product behaviour.

Evidence lives under `qa-audit/evidence/`. Reproduction commands are given per
finding; all run against the isolated `chs_uim_test` schema only.

---

## Severity summary

| ID | Severity | Area | One-line |
|----|:--------:|------|----------|
| QA-001 | Low | Maintainability / test quality | 4 of 6 sampled developer browser suites fail outside CI (test rot / seed gaps / races) |
| QA-002 | Low | Security | CSP ships **report-only** with `'unsafe-inline'` on `script-src` |
| QA-003 | Low | Accessibility | Portal + login pages have no `main` landmark |
| QA-004 | Low | Security | Password policy is `min(8)`, no breached-password check, no admin MFA |
| QA-005 | Info | Governance / identity | `admin_role = NULL` "legacy admin" is a full-privilege state and stays writable |
| QA-006 | Info | Operations | Documents on local disk; `sync` queue (single-node ceiling) |
| QA-007 | Info | Maintainability / CI | No static analysis; CI runs MySQL 8.0 while local dev is MariaDB; browser suites ungated |

---

## QA-001 — Developer browser suites fail outside CI (harness rot, not product)

- **Severity:** Low (maintainability / test quality)
- **Affected role/feature:** Developer & QA workflow; no end-user impact.
- **Proof:** `qa-audit/evidence/logs/browser-uat-roles.log`,
  `browser-committee-requests.log`, `browser-navigation-behavior.log`,
  `browser-portal-nav-smoke.log`. Contrast the two that pass:
  `browser-leadership-cards.log`, `browser-accessibility-responsive.log`.
- **File/line & route:**
  - `tests/browser/uat-roles.mjs:113` waits for a `button {name:'Approve'}` that
    does not exist (the real control is the modal in
    `resources/views/committee-requests/_details.blade.php`).
  - `tests/browser/portal-nav-smoke.mjs:73,78` navigates to
    `/admin/committees/cfim/edit`; the real route is `/admin/committees/{id}`
    (no `/edit`), so it 404s.
  - `tests/browser/portal-nav-smoke.mjs` also asserts "forward navigation
    restores active state" immediately, but the app restores it in ~100 ms
    (race).
  - `tests/browser/committee-requests.mjs` and `navigation-behavior.mjs` assume
    seeded workflow authorities and CMS content that `bootApp()`
    (`tests/browser/lib/app-server.mjs:135,219`) does not seed.
- **Reproduction:**
  ```bash
  node tests/browser/uat-roles.mjs            # FAIL @113
  node tests/browser/portal-nav-smoke.mjs     # FAIL (route + race)
  node tests/browser/committee-requests.mjs   # FAIL (unseeded authorities)
  node tests/browser/navigation-behavior.mjs  # FAIL (unseeded CMS content)
  node tests/browser/leadership-cards.mjs     # PASS
  node tests/browser/accessibility-responsive.mjs  # PASS
  ```
- **Observed:** the four suites fail. **Expected:** they pass, or are wired into
  CI so rot is caught immediately.
- **Impact:** the repository's own browser coverage gives false negatives
  (alarming) and is not a release gate, so real regressions could hide. It is
  *not* a product defect: I reproduced every underlying behaviour and it works
  (`qa-audit/tests/repro-*.mjs` all pass; independent approval flow passes in
  `independent-audit.mjs` group I).
- **Suggested fix:** seed `SiteContentSeeder` + a workflow authority in
  `bootApp()`; fix the two stale targets; `waitForFunction` for the nav-active
  restore; add a `test:browser` script and run green suites in CI.
- **Confidence:** High (failing selectors/routes are readable in source; the
  product paths were independently re-exercised).
- **Retest:** rerun the four suites after the harness fix; expect exit 0 and no
  product code change.

## QA-002 — Content-Security-Policy is report-only and allows inline script

- **Severity:** Low (security hardening)
- **Affected role/feature:** All browser sessions (defence-in-depth).
- **Proof:** independent header capture in
  `qa-audit/evidence/logs/independent-audit.log` (group A); source below.
- **File/line:** `app/Http/Middleware/SecurityHeaders.php:18,46-48` sets
  `Content-Security-Policy-Report-Only`; `:72` is
  `script-src 'self' 'unsafe-inline'`.
- **Reproduction:** `node qa-audit/tests/independent-audit.mjs` → asserts the CSP
  header, `frame-ancestors 'none'`, and absence of `unsafe-eval`.
- **Observed:** policy is present but **not enforcing**, and permits inline
  scripts. **Expected (target):** an enforcing `Content-Security-Policy` with no
  `'unsafe-inline'` on `script-src`.
- **Impact:** limited. Output encoding is independently correct (Blade escaping
  + `@json`), so this is not an exploitable XSS. It removes a second line of
  defence and leaves inline-script injection un-contained if a future template
  bug appears. The other directives (`object-src 'none'`, `base-uri 'self'`,
  `frame-ancestors 'none'`, `form-action 'self'`, no `unsafe-eval`) are already
  strong.
- **Suggested fix:** move inline bootstraps (e.g. the sidebar-collapsed snippet
  in `layouts/base.blade.php`) to external files or nonce them, remove
  `'unsafe-inline'`, run report-only briefly in production, then enforce.
- **Confidence:** High.
- **Retest:** header assertion that the enforcing (non-report-only) header is
  present and contains no `unsafe-inline`/`unsafe-eval` in `script-src`; zero new
  console CSP violations on audited pages.

## QA-003 — Portal and login pages have no `main` landmark

- **Severity:** Low (accessibility, WCAG 2.4.1 best-practice)
- **Affected role/feature:** Keyboard & screen-reader users of the member and
  admin portals and the login screen.
- **Proof:** `qa-audit/evidence/logs/responsive-audit.log` — 27 of 100 checks
  fail, all "no `main` landmark" on 9 pages; screenshots in
  `qa-audit/evidence/screenshots/`.
- **File/line:** `resources/views/components/app-shell.blade.php:53` renders
  `<div class="main">`; `resources/views/auth/login.blade.php:14` renders
  `<div class="auth-page">`. The public landing *does* render `<main id="main">`.
- **Reproduction:** `node qa-audit/tests/responsive-audit.mjs` (expects
  `document.querySelector('main,[role=main]')`).
- **Observed:** no `<main>` / `role="main"` on login + portal pages.
  **Expected:** a `main` landmark on every page.
- **Impact:** users lose the conventional "skip to main content" landmark; minor
  but real. Does not block WCAG AA.
- **Suggested fix:** change the app-shell content wrapper to `<main id="main">`
  and wrap the login card in `<main>`.
- **Confidence:** High.
- **Retest:** `responsive-audit.mjs` reaches 100/100; add a landmark assertion
  to `tests/browser/accessibility-responsive.mjs`.

## QA-004 — Password policy is `min(8)` with no MFA or breach check

- **Severity:** Low (security hardening)
- **Affected role/feature:** All local-password accounts, especially
  `role=admin`.
- **Proof:** source inspection (below). Not a runtime defect.
- **File/line:** `app/Http/Requests/Member/UpdateProfileRequest.php:20`,
  `app/Http/Controllers/Member/ProfileController.php:83` — both
  `Password::min(8)`. No `->uncompromised()`, no TOTP/2FA anywhere.
- **Reproduction:** inspect the two lines; attempt to set an 8-char password →
  accepted.
- **Observed:** `min(8)`, no breach-list check, no admin MFA.
  **Expected (hardening target):** `min(12)->uncompromised()` and optional MFA
  for `role=admin`.
- **Impact:** credential-stuffing resistance is weaker than a modern baseline.
  Mitigations already present: login `throttle:10,1`, single active session,
  Google SSO for council members.
- **Suggested fix:** raise the rule and add `uncompromised()`; consider TOTP for
  admin accounts.
- **Confidence:** High.
- **Retest:** a feature test asserting a known-breached password is rejected.

## QA-005 — `admin_role = NULL` "legacy admin" is a full-privilege state, still writable

- **Severity:** Info (governance/identity; intended behaviour, not a defect)
- **Affected role/feature:** Administrator administration.
- **Proof:** `qa-audit/evidence/logs/rbac-probe.log` — the `legacy(null)` role
  reaches every `/admin` route (200) except
  `/admin/committee-workflow-authorities` (403). Source confirms intent:
  `User::canManageSensitiveAdministration()` / `canBypassCommitteeScope()` are
  true for adviser **or** null; `tests/Feature/AdministratorSafeguardsTest.php`
  asserts this deliberately.
- **File/line:** `app/Http/Controllers/Admin/AdministratorController.php:37`
  (`'admin_role' => ['nullable', Rule::in([...])]`), `:45-46` (null accepted);
  `:53-63` guard the "only one Adviser" rule by counting explicit adviser rows
  only.
- **Reproduction:** `node qa-audit/tests/rbac-probe.mjs`; or set an admin's
  scope with a blank role and observe full access.
- **Observed:** null-role admins are maximally privileged and can be created
  through the admin scope editor. **Expected:** this is the *documented*
  transitional legacy state.
- **Impact:** only an already-privileged actor (Adviser) can create one, so it is
  **not a privilege-escalation vulnerability**. The governance risk is that a
  full-privilege state is easy to mint and the "one Adviser" guard does not count
  it.
- **Suggested fix:** confirm production has zero null-role admins; add a guard so
  new null-role assignments are refused; backfill leftovers to explicit
  adviser/executive; drop the null option after the transition.
- **Confidence:** High.
- **Retest:** `SELECT COUNT(*) FROM users WHERE role='admin' AND admin_role IS
  NULL` → 0; a test asserting null assignment is rejected.

## QA-006 — Local disk + `sync` queue is the single-node ceiling

- **Severity:** Info (operations / scalability)
- **Affected role/feature:** Documents, notifications, email at scale.
- **Proof:** `qa-audit/ARCHITECTURE_SCALABILITY.md`; source below.
- **File/line:** private `documents` disk under `storage/app/private`; queue
  connection `sync` (`config/queue.php` default); sessions in DB; no external
  cache/CDN.
- **Observed:** appropriate and secure for one host. **Expected for growth:** a
  shared/object storage disk and a real queue worker if the deployment ever
  scales horizontally or notification volume rises.
- **Impact:** none today; it is the architectural limit to plan for.
- **Suggested fix:** when needed, move `documents` to S3/R2 (the `Storage`
  abstraction already allows it) and set `QUEUE_CONNECTION=database|redis`.
  Ensure backups include `storage/app/private` in the meantime.
- **Confidence:** High.
- **Retest:** not a defect — reassess only if deployment grows past one host.

## QA-007 — CI has no static analysis; local vs CI DB engine difference

- **Severity:** Info (maintainability)
- **Affected role/feature:** Release engineering.
- **Proof:** `.github/workflows/tests.yml` = Pint (`--test`) + `php artisan test`
  + Docker build. No PHPStan/Larastan. CI uses MySQL 8.0 while local dev is
  MariaDB, which is why two `PublishingTest` image cases skip locally (no `gd`)
  and `Phase3BConcurrencyTest` skips only on non-MySQL.
- **Observed:** good baseline gate, but no static type analysis and no browser
  suites. **Expected (target):** add Larastan (level 5+) and gate the green
  browser suites.
- **Impact:** type/logic regressions can slip through; local "green" is not
  identical to CI "green".
- **Suggested fix:** add a Larastan CI step; optionally install `gd` locally.
- **Confidence:** High.
- **Retest:** CI job fails on an intentional type error.

---

## False positives investigated and dismissed

| Candidate | Verdict | Why |
|-----------|---------|-----|
| Unauthenticated `GET /admin/*` returns HTTP **200** | **Not a defect** | Playwright follows the 302 to `/login`, so the *final* status is the login page's 200. `rbac-probe.mjs` now records `(REDIR->/login)`; every guest request lands on `/login`. |
| Admins receive **403** on `/member/dashboard` and `/member/documents` | **Not a defect** | Those routes are intentionally `role:member`-only; admins use `/admin`. Admins *are* admitted to the shared `/member/committee-requests` and `/member/guest-requests` workspaces (200). |
| `executive` denied `/admin/content`, `/admin/members`, etc. | **Not a defect** | Deliberate limited-executive design enforced at the policy layer (403), not just hidden. |
| `legacy(null)` denied only `/admin/committee-workflow-authorities` | **Not a defect** | `manageWorkflowAuthorities` requires `isSuperAdmin()` (adviser only); legacy keeps everything else by design. |
| Developer browser suites failing | **Not a product defect** | Root-caused to test rot / seed gaps / races (QA-001). |

## Limitations / not tested (unverified is not passed)

- **No automated WCAG engine** (axe-core) was available; accessibility was
  checked with hand-rolled Playwright assertions + manual keyboard checks
  (`qa-audit/tests/keyboard-audit.mjs`, 10/10) — a strong subset, not a
  conformance certification.
- **No load/DoS testing** was performed (prohibited by the audit's safety
  rules); only the documentation's stated upload limits were inspected.
- **No live Google OAuth round-trip** — external provider interaction was not
  performed; SSO was assessed by source inspection (verified email, `hd` domain
  + allow-list, never creates accounts, never sets privileged fields).
- **No real email/queue delivery** — the queue is `sync` and no outbound mail was
  sent; notification *dispatch* was verified structurally.
- **Anti-virus/real malware upload** handling was not tested (only
  extension/MIME/size validation, per source).
- **FrankenPHP/Docker runtime** was not booted locally; the CI Docker *build*
  step and the PHP-limits config were inspected instead.
- 12 of the 18 developer browser suites were not executed (sampled 6); the
  un-sampled ones are not CI-gated either (QA-007).
