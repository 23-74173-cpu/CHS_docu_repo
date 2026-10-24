# Remediation Plan — CHS SC · UIM

Prioritized follow-ups from the independent audit of 2026-10-17.
**Verdict is ACCEPT with 0 Critical / 0 High / 0 Medium**, so **P0 is empty** —
nothing blocks launch. The items below are ordered by value-for-effort.

Effort is **relative complexity**: **S** ≤ 1 day · **M** ≤ 1 week · **L** > 1 week.

---

## P0 — Launch blockers
**None.** No critical/high/medium authorization, private-document-exposure, data
integrity, or broken-workflow issue exists. The application may ship now.

---

## P1 — Fix immediately after delivery (recommended before formal sign-off)

These are quick and materially raise release confidence. Acceptance does **not**
depend on them, but they should be the first hardening sprint.

### P1.1 — Restore and wire up the browser suites (QA-001, Low, Effort M)
- **Actions**
  1. Seed `SiteContentSeeder` + one committee workflow authority in
     `tests/browser/lib/app-server.mjs` `bootApp()`.
  2. Fix stale targets: `uat-roles.mjs:113` (use the `_details.blade.php` modal →
     select `approved` → *Record final decision*); `portal-nav-smoke.mjs:73,78`
     (`/admin/committees/cfim`, no `/edit`).
  3. De-race `portal-nav-smoke.mjs`'s nav-active check with `waitForFunction`.
  4. Add a `test:browser` npm script and run green suites in CI.
- **Acceptance criteria:** all seeded browser suites exit 0; a CI job runs them;
  no product code changed to make them pass.
- **Verification:** `node tests/browser/<suite>.mjs` → exit 0 for each.

### P1.2 — Add the `main` landmark (QA-003, Low, Effort S)
- **Actions:** render the app-shell content region as `<main id="main">`
  (`resources/views/components/app-shell.blade.php:53`) and wrap the login card
  in `<main>` (`resources/views/auth/login.blade.php:14`).
- **Acceptance criteria:** every page exposes a `main` landmark.
- **Verification:** `node qa-audit/tests/responsive-audit.mjs` → 100/100; add a
  landmark assertion to `accessibility-responsive.mjs`.

---

## P2 — Fix soon after acceptance

### P2.1 — Move toward an enforcing CSP (QA-002, Low, Effort M)
- **Actions:** nonce/hash the inline bootstraps; drop `'unsafe-inline'` from
  `script-src`; run report-only briefly in production; review violations; then
  enforce (`SecurityHeaders.php:18,46-48,72`).
- **Acceptance criteria:** enforcing `Content-Security-Policy` present with no
  `unsafe-inline`/`unsafe-eval` in `script-src`; no new console CSP errors on
  audited pages.
- **Verification:** independent header assertion + manual page walk.

### P2.2 — Strengthen credential policy (QA-004, Low, Effort S)
- **Actions:** `Password::min(12)->uncompromised()` (or equivalent) in
  `UpdateProfileRequest.php:20` / `ProfileController.php:83`; consider TOTP MFA
  for `role=admin`.
- **Acceptance criteria:** known-breached/short passwords rejected; MFA available
  for admins (if pursued).
- **Verification:** feature test rejecting a breached password.

### P2.3 — Add static analysis to CI (QA-007, Info, Effort S)
- **Actions:** add Larastan (PHPStan level 5+) as a CI step; optionally install
  `gd` locally so the two `PublishingTest` cases run.
- **Acceptance criteria:** CI fails on an intentional type error.
- **Verification:** introduce a type error on a scratch branch; CI job goes red.

---

## P3 — Optional / when the deployment grows

### P3.1 — Retire the null-role legacy admin (QA-005, Info, Effort S)
- **Actions:** confirm production
  `SELECT COUNT(*) FROM users WHERE role='admin' AND admin_role IS NULL` = **0**;
  add a guard so new null assignments are refused
  (`AdministratorController.php:37,45-46`); backfill to explicit adviser/executive;
  drop the null option.
- **Acceptance criteria:** production count is 0 and a null assignment is
  rejected by validation.
- **Verification:** the SQL count + a negative test.

### P3.2 — Plan the scale-out path (QA-006, Info, Effort L)
- **Actions (only when multi-host is needed):** move the `documents` disk to
  S3/R2 (the `Storage` abstraction already allows it); set
  `QUEUE_CONNECTION=database|redis` and run a worker. Until then, ensure backups
  include `storage/app/private`.
- **Acceptance criteria:** documents served from shared storage across ≥2 web
  nodes; background notifications processed by a worker.
- **Verification:** deploy to two nodes; upload on one, download on the other.

---

## Suggested sequencing

| Sprint | Items |
|--------|-------|
| 1 (quick wins) | P1.1, P1.2, P2.3 |
| 2 (hardening) | P2.1, P2.2 |
| 3 (governance/ops) | P3.1, P3.2 |

## Re-audit trigger

Re-run `qa-audit/tests/*.mjs` plus the full PHPUnit suite after P1–P2 land.
Expected: responsive audit 100/100, keyboard audit 10/10, browser suites green,
CSP enforcing. No re-architecture required.

---

## Client-facing questions for the developer

1. **Browser suites:** four of your Playwright suites fail outside CI (stale
   selectors, unseeded content, a race). Were these ever green, and why are they
   not run in CI? *(QA-001)*
2. **CSP:** the policy ships report-only with `'unsafe-inline'`. What is the plan
   and date to switch to an enforcing policy? *(QA-002)*
3. **Accessibility:** portal and login pages have no `main` landmark — was an
   automated WCAG scan ever run? *(QA-003)*
4. **Passwords:** `min(8)` with no breach check and no admin MFA. Is there a
   reason, and can it be raised? *(QA-004)*
5. **Legacy admin:** can you confirm production has **zero** `admin_role IS NULL`
   administrators, and when will that state be removed? *(QA-005)*
6. **Storage/backups:** does your backup procedure include
   `storage/app/private/documents`, and is a restore ever rehearsed? *(QA-006)*
7. **CI parity:** CI uses MySQL 8.0 but developers run MariaDB. Are the two
   `PublishingTest` image cases that skip locally actually passing in CI?
   *(QA-007)*
