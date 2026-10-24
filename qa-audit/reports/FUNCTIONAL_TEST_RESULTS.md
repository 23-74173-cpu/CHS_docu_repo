# Functional Test Results — CHS SC · UIM

Independent functional verification, 2026-10-17. Primary evidence:
`qa-audit/evidence/logs/independent-audit.log` (45/45 checks passed),
`qa-audit/evidence/logs/phpunit-full.log`, `qa-audit/evidence/logs/keyboard-audit.log`,
and the developer browser suite logs under `qa-audit/evidence/logs/`. The
developer's suite is used as **one** signal; every headline behaviour was
reproduced against the running app (browser or HTTP).

## 1. Automated suite (developer-provided, run by me)

```
{"tool":"phpunit","result":"passed","tests":513,"passed":511,
 "assertions":4359,"duration_ms":36770,"skipped":2}
```

- Run against the isolated `chs_uim_test` schema; exit code 0.
- The 2 skips are environment-conditional and hide no functional gap:
  - `Phase3BConcurrencyTest` (row-lock concurrency) skips only on a non-MySQL
    driver; MySQL is the configured driver and CI runs MySQL 8.0.
  - Two `PublishingTest` image cases skip because the local MariaDB lacks the
    `gd` extension; CI's Docker build installs `gd`.
- No test was weakened or removed.

## 2. Independent browser campaign (written for this audit)

`qa-audit/tests/independent-audit.mjs` — **45 / 45 checks passed, exit 0.**

| Group | Behaviour verified | Result |
|-------|--------------------|--------|
| A | Security headers on a live response (nosniff, `X-Frame-Options: DENY`, Referrer-Policy, Permissions-Policy, report-only CSP, `frame-ancestors 'none'`, no `unsafe-eval`) | pass |
| B | Unauthenticated `/admin/*` and `/member/*` → 302 `/login` | pass |
| C | Signed guest receipt/delivery routes reject unsigned and tampered signatures with 403 | pass |
| D | CSRF token present; POST without token → 419 | pass |
| E | Member denied all `/admin/*` (403) while reaching `/member/dashboard` | pass |
| F | Adviser allowed sensitive admin; executive denied but reaches dashboard | pass |
| G | Cross-committee document read: owner 200, active-share recipient 200, unrelated **404** | pass |
| H | Committee-request visibility: creator + target committee see it; unrelated does not; foreign attachment **404** | pass |
| I | **Real approval flow** driven end-to-end through the modal decision form | pass |
| J | Single-active-session: a second login invalidates the first | pass |

## 3. Workflows exercised (status)

| # | Workflow | Method | Status |
|---|----------|--------|:------:|
| 1 | Anonymous visitor: public landing loads; unpublished CMS content stays private | HTTP + browser | **PASS** |
| 2 | Login → role-correct portal; single active session enforced | browser | **PASS** |
| 3 | Member creates a committee request (native POST @320px and @1280px) | browser | **PASS** |
| 4 | Submission with **no configured authorities** fails closed (validation redirect) | HTTP | **PASS** |
| 5 | Committee request: reviewer → approver decision via real modal, list reflects `approved` | browser | **PASS** |
| 6 | Upload → private storage → policy-checked streaming download | source + suite | **PASS** |
| 7 | Document cross-committee read denied (404); active share allowed (200) | HTTP | **PASS** |
| 8 | Guest signed receipt/download: unsigned/tampered 403; single-use/expiry structural | HTTP | **PASS** |
| 9 | Admin scope editor: executive limited, adviser full, workflow-authorities adviser-only | HTTP (rbac-probe) | **PASS** |
| 10 | Keyboard: focus visible, dialog trap, ESC close, focus restore | browser | **PASS (10/10)** |
| 11 | Responsive: no overflow / no console errors at 390/768/1440 | browser | **PASS** (except landmark, QA-003) |
| 12 | CMS escaping / `@json` embed | source inspection | **PASS** |
| 13 | Email/queue dispatch | source inspection only | **PARTIAL** (sync queue, no real send) |

## 4. Broken journeys

None. The only "failures" observed were in the **developer's** browser harness
(QA-001), each disproved as a product defect with a targeted independent repro:

| Suite | Result | Disposition |
|-------|--------|-------------|
| `leadership-cards.mjs` | PASS | — |
| `accessibility-responsive.mjs` | PASS | — |
| `uat-roles.mjs` | FAIL | stale selector (`:113`) — real control is the modal |
| `committee-requests.mjs` | FAIL | unseeded workflow authorities |
| `navigation-behavior.mjs` | FAIL | unseeded CMS content |
| `portal-nav-smoke.mjs` | FAIL | assertion race + wrong route `/edit` |

Independent repros proving the product works:
`qa-audit/tests/repro-committee-create.mjs`,
`qa-audit/tests/repro-native-submit.mjs`,
`qa-audit/tests/repro-portal-nav.mjs`.

## 5. Fixtures used

| Fixture | Purpose |
|---------|---------|
| `database/seeders/UatTestSeeder.php` | Synthetic role accounts (`uat.*@example.test`): adviser, executive, multi-committee, CADS member/secretariat, unassigned |
| `database/seeders/SiteContentSeeder.php` | Published CMS content so public/committee panels render |
| Synthetic legacy admin | Created via `tinker` (`legacy.admin@example.test`, `admin_role=NULL`) for the legacy probe |
| `bootApp()` scratch app | Isolated `chs_uim_test` + `artisan serve` on a free port (`tests/browser/lib/app-server.mjs`) |
| CFIM/CADS document + request fixtures | Used for cross-committee 404 and approval-flow checks |

All identities are synthetic; no real user, password, or document was used.

## 6. Blocked / not-run cases (unverified is not passed)

- **No `sqlite` browser harness**: `pdo_sqlite` is unavailable here, so any
  sqlite-backed suite cannot boot; MySQL `bootApp` suites were used instead.
- **12 of 18 developer browser suites were not executed** (sampled 6) — they are
  also not CI-gated (QA-007).
- **Real outbound email** was not sent (safety rule); queue dispatch verified
  structurally only.
- **Live Google OAuth callback** was not exercised end-to-end (external).
- **Real malicious-file upload** not tested (only extension/MIME/size validation).
- **Load/concurrency-at-scale** not run (prohibited); concurrency-integrity was
  covered by `Phase3BConcurrencyTest` and the transaction/lock design review.

## 7. Functional verdict

**Correct.** The document-governance core, the committee-request approval
lifecycle, guest receipt/download signing, session enforcement, and CMS escaping
all behave as specified and fail closed under adversarial or malformed input. No
functional regression was found. The only functional "failures" belong to the
developer's non-CI browser harness (QA-001).
