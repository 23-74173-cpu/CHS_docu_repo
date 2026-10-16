# UIM Pending Tasks Audit (read-only)

> Date: 2026-10-15 · Auditor: read-only session (no app code changed, nothing committed)
> Method: route → middleware/policy → controller/service → model/migration → view → side effects, traced per workflow. Every CONFIRMED item cites file:line, command output, or a test name. Anything without evidence is in Open Questions.

## 1. Executive summary and verdict

CHS SC · UIM is a Laravel 13.35.0 app (composer.json requires `php ^8.3`, `laravel/framework ^13.17`; runtime PHP 8.5.8) with sound authorization architecture: 98 routes all carry `auth`/`role`/`active.session`/HMAC where required, six policies enforce committee scoping with fail-closed defaults, uploads validate extension + server-detected MIME, private files stream only through policy-checked controllers, and share duplicate prevention exists at BOTH the DB (unique pairs) and app (active-share check + transaction lock) layers.
The headline Analytics lead is a CONFIRMED BUG: `DashboardMetrics::admin()` counts `expires_at` inside the selected (default: past-30-days) range while the card is labeled "expiring within 30 days", so any future expiry (e.g. the CADS share expiring Oct 21, 2026) can never be counted — it is a wrong-direction window, not a scope/filter effect (committee filter can additionally zero it).
The test suite is healthy but the harness is fragile: excluding `Phase3B*`, 362/365 pass with only the known pre-existing `PublishingTest` panel failure; `Phase3BWorkflowTest` (11/11) and `Phase3BConcurrencyTest` (2/2) pass in isolation, yet a single full-process run collapses to 293 passed / 80 errors because `Phase3BConcurrencyTest` uses `DatabaseMigrations`, whose rollback drops every table (single-batch test DB), while `RefreshDatabase` migrates only once per process.
Guest workflow (redirect, unavailable state, HMAC import, idempotency, roster eligibility, review, queued delivery mail, signed expiring download links, audit trail) is fully implemented and unit-tested with simulated fixtures; no real Google call was ever exercised, all form URLs/secrets are unconfigured, and no browser pass was possible in this session.
Railway deployment shape is correct on paper (web/worker/scheduler scripts, `/up` healthcheck, volume-or-S3 storage, manual `migrate --force`), but production mail, queue-worker liveness, single-scheduler enforcement, and all Google-side settings remain runtime-unverified.
Verdict: NOT YET production-ready. Fix the Analytics window, repair the test harness isolation, add `GUEST_*` to the env checklists, confirm the Railway runtime items, then ship. No data-loss or auth-bypass hole was found in application code.

## 2. Scope, environment, and LIMITATIONS

Framework (confirmed from composer.json + installed packages):

- `composer.json:9-10` requires `php ^8.3`, `laravel/framework ^13.17`. Installed: PHP 8.5.8, Laravel 13.35.0 (`composer show --direct`), Socialite 5.31.0, PHPUnit 12.5.38, Pint 1.32.1, Playwright 1.61.1 (binary + Chromium present in `~/.cache/ms-playwright`).
- `package.json`: Vite `^8.0.0`, Tailwind `^4.0.0`, `playwright 1.61.1`.
- Drivers (code defaults; env overrides): DB default `mysql` (`config/database.php:default env DB_CONNECTION mysql`); queue default `sync` (`config/queue.php:17`, `.env.example:42` + `deploy/railway.env.example:28` set `database`); mail default `log` (`config/mail.php:17`); filesystem default `local`; `documents` disk local-private or S3 (`config/filesystems.php:55-76`, `serve=false`, no URL); session/cache database-backed in both env examples.
- Test runner: PHPUnit via `php artisan test`; `phpunit.xml:26-29` pins testing to MySQL `127.0.0.1` / `chs_uim_test` (clearly local/test — all runs targeted it). No PHPStan/Larastan installed (`vendor/bin` holds only pint/phpunit/helpers). No secrets read: `.env`/credentials never opened; `migrate:status`/`db` reads only.

Guest-workflow doc cross-check (`docs/GUEST_REQUEST_WORKFLOW.md`): its "Implemented" claims for redirect/unavailable/HMAC import/idempotency/roster/review/delivery/audit were each re-traced to code in this audit and hold, with two deltas: (a) it reports "64 tests, 389 assertions" for guest suites — this run counts 68 guest tests (redirect 25 + schema 20 + import 8 + eligibility 2 + review 3 + delivery 6 = 64, plus data-set expansion to 68 observed); (b) its full-suite count (368) is now 378.

LIMITATIONS (static analysis only where noted):

- L1: No browser verification. Playwright + Chromium exist, but exercising login → submit → review → share → revoke and the guest paths requires serving the app on seeded data; the shared `chs_uim_test` DB was in active parallel use (another suite ran mid-session) and UAT seeding needs the private `UAT_PASSWORD`, which this audit must not handle. Affected workflows are labeled Implemented but unverified at browser level; PHP feature tests cover them.
- L2: No real Google Forms/Apps Script integration exercised anywhere (by design: URLs/secrets unconfigured). Signed-fixture import tests are simulated.
- L3: Full-suite single-process result is polluted by the Phase3B harness defect (see TEST-01); clean numbers come from split runs.
- L4: Railway runtime (env values, worker liveness, scheduler count, volume/S3, mail delivery, Google console) cannot be seen from the repo — those items are under "Needs your input", not findings.
- L5: Worktree was dirty throughout (in-progress UI session per AGENTS.md §15); failures were triaged against that baseline, and the only failing assertion (PublishingTest panel count) predates it.

## 3. Status table by module

| Module | Status | One-line justification |
|---|---|---|
| Roles and admin permissions | Completed and verified | `User.php:36-65,152-173` helpers + `EnsureRole` 403 + policies; 73/73 guest+login tests incl. fail-closed cases pass |
| Internal document flow (Member → PH → FO) | Completed and verified | `DocumentWorkflow::TRANSITIONS` (`DocumentWorkflow.php:29-36`) + row-locked transactions + history/notify; `DocumentWorkflowTest` in 102/102 core pass |
| Document sharing (dup prevention, revoke, expiry) | Completed and verified | DB unique pairs + app active-share checks + `scopeActive`; revoke deletes grants; expiry derived at request time + `shares:expire` daily |
| Incoming/Outgoing document requests | Completed and verified | `DocumentRequests` transactional approve/decline/offer + `DocumentRequestPolicy`; `RequestsTest` in 102/102 pass |
| Committee requests (CFIM/CHEAR/CADS, review, approval, emergency override) | Completed and verified | Authority-gated claim/review/decision + Super-Admin override with reason+confirm; `CommitteeRequestsTest` + `OperationalCommitteeTest` + `Phase3BWorkflowTest` 11/11 pass |
| CMS draft/preview/publish, leadership, branding | Completed and verified | Public reads `published` only (`LandingController:33-41` → `UimContent::publishedPayload`); drafts + preview admin-only; emails stripped; no unescaped HTML output in public blade |
| Notifications and document delivery | Implemented but unverified | Queued DB notifications with backoff + `SendGuestDelivery` (tries=1, one-time retry) + recipient-safe mails; queue-worker runtime not observed live |
| Guest request workflow | Implemented but unverified | All states verified in code + 68 simulated-fixture tests pass; real Google calls, live mail, and browser never exercised |
| Analytics (incl. expiry lead) | Broken or blocked | `DashboardMetrics.php:196` counts past-range expiries under a future-tense label — CONFIRMED BUG, not a filter effect |
| Test harness | Partially implemented | App tests pass split up; single-process full run collapses (TEST-01) |
| Railway deployment config | Partially implemented | Scripts/healthcheck/volume-or-S3/migrate order documented; env checklist missing `GUEST_*`; runtime unverified |

## 4. Prioritized checklist

### Critical bugs and security

- [ ] ANL-01 (High): fix Analytics "expiring within 30 days" to count `[now(), now()+30d]` or relabel; unify with dashboard 7-day and modal 1-day thresholds.
- [ ] TEST-01 (High): stop `Phase3BConcurrencyTest` (`DatabaseMigrations`) from nuking `chs_uim_test` for the other 33 `RefreshDatabase` suites (convert trait or isolate DB/batch strategy).
- [ ] SEC-01 (Medium): add HTTP security headers (none found; only per-download `X-Content-Type-Options`) — verify with a headers check on staging.
- [ ] SEC-02 (Medium): `ContactController::store` uses synchronous `Mail::send` on a public throttled route — queue it or prove the mailer can't 500 the public page.
- [ ] SEC-03 (Low): confirm `trustProxies(at: '*')` (`bootstrap/app.php:28`) is safe behind Railway (no IP-based decisions depend on it — none found).

### Core workflow completion

- [ ] GUEST-01 (High): configure real CFIM/CADS/CHEAR form URLs + IDs + per-form HMAC secrets + verified-email flags; deploy Apps Script per `docs/integrations/google-forms/README.md`. Progress (2026-10-16): the CFIM (CBRRS) URL was supplied and saved in the local CMS draft + published; `/request/cfim` verified redirecting (302). Still open: CADS/CHEAR URLs, form IDs + secrets + verified-email flags, Apps Script deployment, and the production CFIM URL.
- [ ] GUEST-02 (High): verify end-to-end live import → roster eligibility → review → delivery email → signed download against real forms (staging first).
- [ ] CMS-01 (Medium): decide whether rich text is ever needed — today all CMS validation is plain-string (`UpdateContentRequest:17-31`) and output is escaped; if HTML is added later, add server-side sanitization then.
- [ ] DOC-01 (Low): audit remaining `overflow-wrap:anywhere` overrides in `layouts/base.blade.php` (keep only for MIME/filename tokens) — visual only.

### Testing and integration

- [ ] TEST-02 (High): re-run full suite in one process after TEST-01 and record clean 378-count.
- [ ] TEST-03 (Medium): run `vendor/bin/pint --test` clean (currently 7 files drifted) — style only, no behavior.
- [ ] TEST-04 (Medium): Playwright pass for login-per-role, document submit → review → share → revoke, guest redirect + unavailable state, guest review (needs isolated DB + seeded fixtures; screenshots to `/tmp`).
- [ ] TEST-05 (Low): consider PHPStan/Larastan adoption (not installed; no static analysis beyond Pint today).

### Railway deployment

- [ ] DEP-01 (High): add missing `GUEST_*` (+ `GUEST_DELIVERY_MINUTES`, `GUEST_DOWNLOAD_LIMIT`) to `.env.example` and `deploy/railway.env.example` checklists.
- [ ] DEP-02 (High): confirm exactly one scheduler replica, worker processing `notifications,default`, `/up` 200, `APP_DEBUG=false`, MySQL-backed sessions/cache/queues tables present.
- [ ] DEP-03 (High): choose and verify private storage for production: `/app/storage` Volume (`LARAVEL_STORAGE_PATH`) for single-replica, or `DOCUMENTS_DISK=s3` before scaling/worker file access.
- [ ] DEP-04 (High): set a real mail driver + sender identity and prove delivery of contact, guest status, and guest delivery mails (default `log` delivers nothing).
- [ ] DEP-05 (Medium): run additive `php artisan migrate --force` on deploy (startup scripts intentionally do not migrate — `docker/start-web.sh` only links storage + optimizes).

### Future enhancements

- [ ] FEAT-01 (Medium): Analytics guest-request volume/outcome cards (`DashboardMetrics::analytics()` queries committee/document requests only).
- [ ] FEAT-02 (Medium): guest queue reference search (today exact `reference` match, `GuestRequestController:26-28`) + visible grant expiry/download/revocation state.
- [ ] FEAT-03 (Low): confirm whether executive admins need guest-queue triage visibility (today 403 by policy design — scope decision, not bug).
- [ ] FEAT-04 (Low): resolve `docs/OPERATIONS.md` (Redis topology) vs `docs/RAILWAY_DEPLOYMENT.md` (no Redis) target topology.

### UI/UX (tracked separately — short list only)

- Wrong Analytics expiry number (ANL-01, live wrong number — fix first); unifying expiry thresholds; guest grant visibility; roster email search; `anywhere` wrap audit; dashboard label twins; floating "+" is intentional (keep).

## 5. Findings

### ANL-01 — Analytics "expiring within 30 days" counts the wrong direction (CONFIRMED BUG)

- Module: Analytics. Status: Broken or blocked. Type: CONFIRMED BUG. Priority: High. Complexity: S. Dependencies: none.
- Description: the "Workspace signals" card labeled "Share links expiring within 30 days" counts shares whose `expires_at` falls inside the selected analytics window, which defaults to the PAST 30 days ending now. Any share expiring in the future (e.g. the CADS share on "Test document" expiring Oct 21, 2026) can never be counted, so the card reads 0. Sibling metrics disagree: dashboard `upcomingShareCount` uses a future 7-day window, the document modal uses 1 day.
- Evidence: `resources/views/admin/analytics.blade.php:100` label + `$expiringShares`; `app/Services/DashboardMetrics.php:196` `whereBetween('expires_at', [$from, $to])`; `app/Http/Controllers/Admin/AnalyticsController.php:23-28` default `$from = now()->subDays(30)`, `$to = now()`; contrast `DashboardMetrics.php:170,176` future `[$now, $nextWeek]`. Committee filter (`DashboardMetrics.php:196` `whereHas document committee_key`) can additionally zero the count, but the date direction alone guarantees 0 for future expiries under the default range — hence bug, not scope effect.
- Recommended fix: count `expires_at` in `[now(), now()->addDays(30)]` (keep committee filter) OR relabel the card to what it counts; unify on one expiring-soon threshold across Analytics/dashboard/modal and announce the definition change.

### TEST-01 — `Phase3BConcurrencyTest` destroys the shared test schema mid-suite (CONFIRMED BUG, test harness)

- Module: Testing. Status: Partially implemented. Type: CONFIRMED BUG. Priority: High. Complexity: S. Dependencies: none (test-only).
- Description: the only suite using `DatabaseMigrations` (`tests/Feature/Phase3BConcurrencyTest.php:17`) runs `migrate:rollback` after each test; with the test DB migrated as a single batch, rollback drops ALL tables. The 33 `RefreshDatabase` suites migrate once per process, so every class running after it cascades into DDL errors. A parallel full-Feature run observed mid-session also raced the same DB, compounding the damage.
- Evidence: full `php artisan test --compact` → 378 tests, 293 passed, 3 failed, 2 skipped, 80 errors; errors spread across later-alphabetical files (RequestsTest 29, PublishingTest 15, Phase3BWorkflowTest 11, …) with e.g. `Can't create temporary table for ALTER TABLE chs_uim_test.guest_requests (errno 150)` and `Unknown column 'active_session_id'`; `Phase3BConcurrencyTest.php` alone passes 2/2 then leaves `migrate:status` showing later migrations Pending; after restore, filtered run (excluding `Phase3B*`) → 365 tests, 362 passed, 1 failed (known PublishingTest panel), 2 skipped; `Phase3BWorkflowTest` 11/11 and `Phase3BConcurrencyTest` 2/2 pass in isolation (375/375 + the 1 known failure = full coverage). Test DB restored to 34/34 Ran after verification.
- Recommended fix: convert the concurrency test to `RefreshDatabase` (or a dedicated database / explicit migrate-before + migrate-after within the class), and document that `chs_uim_test` must not be shared by concurrent runs.

### SEC-01 — No HTTP security headers (RISK)

- Module: Platform hardening. Status: Partially implemented. Type: RISK. Priority: Medium. Complexity: S.
- Description: no middleware sets `Strict-Transport-Security`, `X-Frame-Options`/`frame-ancestors`, `Referrer-Policy`, or `Content-Security-Policy`. Only per-download `X-Content-Type-Options: nosniff` exists (`Member/DocumentController.php:325-327`, `GuestDownloadController.php:27`, guest attachment `GuestRequestController.php:59`). All 98 routes were enumerated; error pages are safe (generic, `bootstrap/app.php:46-158`).
- Evidence: `grep` for `Strict-Transport| X-Frame|Content-Security` across `app/ bootstrap/ config/` → no hits; `trustProxies(at: '*')` at `bootstrap/app.php:28`; `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `same_site=lax` in `deploy/railway.env.example:23-26`.
- Recommended fix: add a minimal header middleware (HSTS on HTTPS, frame DENY/SAMEORIGIN, nosniff, restrictive referrer) and verify with a staging headers check; confirm `trustProxies('*')` remains safe (no IP-based auth decisions found).

### SEC-02 — Public contact form sends mail synchronously (RISK)

- Module: Notifications. Status: Implemented but unverified. Type: RISK. Priority: Medium. Complexity: S.
- Description: `ContactController::store` (`app/Http/Controllers/ContactController.php:22`) calls `Mail::to(...)->send(...)` synchronously on the public, throttled (`throttle:5,10`, `routes/web.php:48`) contact endpoint after `ContactMessageRequest` validation and a contactable check. With the default `log` mailer this is harmless, but with a real mailer a slow/down provider turns a public request into a timeout/500.
- Evidence: file:lines above; `config/mail.php:17` default `log`; `deploy/railway.env.example:34` `MAIL_MAILER=log`.
- Recommended fix: `Mail::queue()` the contact mail (worker already listens on `notifications,default`) with a logged failure path, or prove sync send meets the public latency budget.

### DEP-01 — `GUEST_*` variables missing from both env checklists (MISSING FEATURE, docs/config)

- Module: Railway deployment. Status: Partially implemented. Type: MISSING FEATURE. Priority: High. Complexity: S.
- Description: `config/guest_forms.php:7-24` reads `GUEST_DELIVERY_MINUTES`, `GUEST_DOWNLOAD_LIMIT`, and per-committee `GUEST_{CFIM,CHEAR,CADS}_{FORM_ID,FORM_SECRET,VERIFIED_EMAIL}`, but neither `.env.example` nor `deploy/railway.env.example` mentions any of them, so a deployer following the checklist will silently run with empty form IDs/secrets (import HMAC then fails closed with 401 — safe, but the guest channel is dead on arrival).
- Evidence: `grep GUEST` hits only `config/guest_forms.php`, browser-test env setup, and docs; both example files contain `GOOGLE_*`/`DOCUMENTS_*` but zero `GUEST_*` lines.
- Recommended fix: add the 11 variables (with empty defaults + comments pointing at `docs/integrations/google-forms/README.md`); never commit real values.

### OPS-01 — Pint style drift in 7 files (RECOMMENDATION)

- Module: Code health. Status: Completed and verified (behavior unaffected). Type: RECOMMENDATION. Priority: Low. Complexity: S.
- Description: `vendor/bin/pint --test` (Pint 1.32.1) fails on `app/Models/SiteContent.php`, `app/Services/PortraitCrop.php`, `app/Console/Commands/ImagesOptimize.php`, `tests/Feature/FrontendConventionsTest.php`, `tests/Feature/UnifiedLoginTest.php`, `tests/Feature/Phase3BConcurrencyTest.php`, `frontend-preview/export.php`. Style only; no behavior change. No auto-fix applied (read-only audit).

### ACL-01 — Authorization coverage verified, no bypass found (CONFIRMED, no action)

- Module: Roles/permissions. Status: Completed and verified. Type: RECOMMENDATION (keep as-is). Priority: Low.
- Description: every state-changing route carries `auth` (+ `role:member`/`role:admin` except the deliberate dual-portal committee-request and guest-request groups, where policies decide per-assignment); controllers scope with `visibleTo()->findOrFail()` (404-not-403, e.g. `Member/DocumentController.php:277,285,295`) then `$this->authorize(...)`; `DocumentPolicy`/`DocumentRequestPolicy`/`CommitteeRequestPolicy`/`GuestRequestPolicy`/`UserPolicy`/`SiteContentPolicy` fail closed on unknown keys and unassigned users; executive admins are intentionally narrow (own uploads + direct grants; guest queue 403 by design — see FEAT-03). Guest download enforces signature + token hash + expiry + download limit + revocation + eligibility + approval + committee match (`GuestDownloadController.php:15-23`) despite no `signed` middleware in `route:list` (checked manually, not via middleware). Import HMAC covers timestamp window, trusted-form binding, replay receipts, throttle 30/min, 8 MB cap (`AuthenticateGoogleFormImport.php:17-45`).
- Evidence: full `route:list -v` (98 routes); policy files listed above; `GuestReviewTest::test_cross_committee_unassigned_executive_and_regular_member_cannot_decide`, `RequestsTest::test_strangers_see_nothing_anywhere`, `RequestsTest::test_only_target_committee_or_admin_can_decide` all pass within the 362.

### DATA-01 — Schema constraints verified (CONFIRMED, no action)

- Module: Persistence. Status: Completed and verified. Type: RECOMMENDATION (keep). Priority: Low.
- Description: share duplicate prevention is two-layered: DB `unique(document_id, committee_key)` (`000004:20`) and `unique(document_id, recipient_user_id)` (`232220:18`) plus app active-share checks under row locks (`DocumentRequests.php:306-343,369-379`, "MySQL has no partial unique indexes, so the application lock plus this check is the guard"); guest import idempotency is two-layered: DB `unique(form_id, google_response_id)` + `unique(signature_hash)` (`103641:51,81`) plus app pre-check, receipt replay rejection (409), and `QueryException 23000` rescue (`GuestImports.php:22-27,71-91`); committee requests carry `unique(submission_key)`; FKs/indexes present on sampled `committee_requests`/`document_requests`/guest tables. Expiry is enforced at request time (`DocumentShare::scopeActive`, `isActive`) AND by the registered daily job (`routes/console.php:11` → `ExpireShares`, reminders 24h + idempotent expiry activities). Revocation deletes the grant row, so expired/revoked shares grant nothing including via historical request views (covered by `RequestsTest` lapsed/revoked tests).
- Recommended fix: none. Keep both layers on any future share/grant table.

### CMS-01 — No unpublished leak, no rich-text XSS surface today (CONFIRMED, watch item)

- Module: CMS. Status: Completed and verified. Type: RECOMMENDATION. Priority: Medium if HTML is ever added, else none.
- Description: the landing page reads `published` only with a null-safe fallback (`LandingController.php:33-41`); drafts/preview/publish are `SiteContentPolicy`-gated to sensitive admins; member emails are stripped from the public payload (`UimContent::publishedPayload`, `stripEmails`); `uim-alternative.blade.php` contains no unescaped `{!!` output and client rendering escapes via `esc()`; CMS validation accepts plain strings only. Google Form URLs validate to Google hosts + control-char rejection (`GoogleFormUrl.php:16-34`, trim-exempt field at `bootstrap/app.php:27` so validation sees controls).
- Recommended fix: none now; require a sanitizer (and tests) before accepting any HTML field.

## 6. Test results

Test DB for every run below: MySQL `127.0.0.1` / `chs_uim_test` (from committed `phpunit.xml:26-29`; never touched dev/prod data; no secrets read).

| Command | Result |
|---|---|
| `php artisan test --compact` (single process, 378 tests) | 293 passed, 3 failed, 2 skipped, 80 errors — cascade from TEST-01, NOT app regressions (error concentration in post-`Phase3BConcurrencyTest` files; e.g. `Table chs_uim_test.migrations doesn't exist`, `errno: 150` on `guest_requests`, `Unknown column 'active_session_id'`) |
| Same, excluding `Phase3B*` (365 tests) | 362 passed, 1 failed, 2 skipped — the single failure is the known pre-existing `PublishingTest::test_content_page_renders_one_visible_panel_and_no_nested_forms` (`Failed asserting that 4 is identical to 3`, `tests/Feature/PublishingTest.php:382`), unrelated to this session's scope |
| `Phase3BWorkflowTest.php` alone | 11/11 pass (58 assertions) |
| `Phase3BConcurrencyTest.php` alone | 2/2 pass (spawns subprocesses; leaves test DB rolled back — restored after) |
| Guest 6 files + `UnifiedLoginTest` | 73/73 pass (425 assertions) — proves the full-run `UnifiedLoginTest` 500s were cascade artifacts |
| `UatEnvironmentTest` check test (`--filter test_check_accepts_only…`) | 1/1 pass — full-run exit-1 was cascade artifact |
| Core trio+ (`Documents`, `Requests`, `DocumentWorkflow`, `CommitteeRequests`, `AdminAnalytics`, `OperationalCommittee`) | 102/102 pass (658 assertions) |
| `vendor/bin/pint --test` | FAIL — 7 files need formatting (OPS-01); no fixes applied |
| Static analysis (PHPStan/Larastan) | Not installed / not configured — not run |
| Playwright (`tests/browser/*`, incl. `guest-requests.mjs` 15/15 historically) | Not run this session (L1). Binary 1.61.1 + Chromium present. Prior `docs/GUEST_REQUEST_WORKFLOW.md` verification recorded 15/15 with screenshots in `artifacts/` |
| Google Forms / Apps Script live integration | Not exercised (no URLs/secrets configured; simulated-fixture tests only) |
| Post-run state | `migrate:status` on testing shows 34/34 Ran; no app code modified; nothing committed |

Untested areas: live mail delivery, live queue-worker processing, live scheduler firing, real Google import round-trip, browser rendering/responsive (prior UI session covered responsive separately), production storage failover.

## 7. Recommended implementation order and next milestone

Order (each item independently shippable, tests first):

1. ANL-01 Analytics window fix + threshold unification (live wrong number; S; targeted test asserting a future expiry is counted).
2. TEST-01 harness isolation (unblocks trustworthy single-process runs; S, test-only).
3. Full suite green in one process (TEST-02) + Pint clean (TEST-03).
4. DEP-01 env checklists, then staging deploy verification (DEP-02…DEP-05: scheduler count, worker, `/up`, storage, real mailer).
5. GUEST-01/GUEST-02 live Google loop on staging with real URLs/secrets (never in repo/chat).
6. SEC-01 headers + SEC-02 contact mail queue; Playwright pass (TEST-04); CMS/grant follow-ups (FEAT-01/02).

Next milestone — "Staging-trustworthy": definition of done = (a) one-process `php artisan test --compact` passes 378 with zero failures/errors except explicitly triaged skips; (b) Pint clean; (c) Analytics card counts a fixture share expiring in 30 days (regression test); (d) staging shows `/up` 200, `APP_DEBUG=false`, exactly one scheduler, worker draining `notifications,default`, a queued notification delivered, and mail received from contact + guest flows; (e) `GUEST_*` documented and staging import round-trip succeeds with simulated-then-real fixtures. Production data import only after explicit approval (per `docs/RAILWAY_DEPLOYMENT.md` steps).

## 8. Needs your input

Real values stay out of the repo/chat — provide via Railway variables / Script Properties only:

- CFIM (CBRRS) Google Form URL: supplied and saved in the local CMS draft + published (2026-10-16); production CMS still needs it. CADS and CHEAR URLs remain empty → guests see the unavailable page (`GuestFormRedirectController.php:21-23`).
- Trusted Google Form ID + owning Google account/Workspace per form; each form's verified-email collection setting + field mapping.
- Per-form HMAC secrets (≥32 chars; `AuthenticateGoogleFormImport.php:33`) in UIM env AND Apps Script Properties.
- Google account installing each form-bound submit trigger + Drive access for attachments.
- Railway public import endpoint/base URL for the script config.
- Council roster data + maintainer (`council-roster.*` routes, sensitive admins only).
- Production mail driver/provider + sender identity (today `log`).
- Production private storage choice (Volume at `/app/storage` vs `DOCUMENTS_DISK=s3` + credentials/bucket/endpoint).
- Railway worker connection/queues + proof the worker runs; confirm exactly one scheduler replica.
- Target topology call: Redis (`docs/OPERATIONS.md`) vs database-backed (`docs/RAILWAY_DEPLOYMENT.md`).
- Whether executive admins need guest-queue visibility (policy says 403 today).
- Confirm `DOCUMENTS_MAX_KB`/`DOCUMENTS_SHARE_EXPIRY_DAYS`/`GUEST_DELIVERY_MINUTES`/`GUEST_DOWNLOAD_LIMIT` production values.

## 9. Open Questions

- OQ-1: Does the Oct 21, 2026 CADS share in the modal carry a committee filter that would ALSO zero it under "All committees"? Unverified against live data — but the past-range window alone fully explains 0, so ANL-01 stands regardless.
- OQ-2: Intended `risky` count (107 in the filtered run — likely assertion-less tests) — triage whether they need assertions; no evidence of harm.
- OQ-3: `UatEnvironmentTest` full-run failure mode vs isolated pass — attributed to cascade with evidence; re-confirm after TEST-01.
- OQ-4: `SESSION_DRIVER`/`CACHE_STORE` production defaults beyond the env examples — needs runtime confirmation (repo cannot prove it).
- OQ-5: Panel-count mismatch root cause (3 vs 4 visible panels) — pre-existing, unrelated; needs owner triage of which panel is extra.
- OQ-6: Whether `/_test/boom` testing-only route (`routes/web.php:171-175`) is acceptable to keep long-term — environment-gated, carries no data, but flag for review.
- OQ-7: `TODO: confirm web-font license` (`uim.blade.php:22,41`, `uim-alternative.blade.php:30`) — non-functional, needs owner confirmation.
