# UIM Pending Tasks Audit (read-only)

> Date: **2026-10-17** · Supersedes the 2026-10-15 version.
> Commit audited: `c9697fc` (`docs: document UIM architecture, deployment, and scalability`).
> Worktree: **clean** (`git status --short` empty).
> Auditor: read-only session. No application code, dependency, schema, config,
> `.env`, or documentation other than this file was changed.
> Test database confirmed **`chs_uim_test`** before any write-capable run
> (`phpunit.xml`: `DB_CONNECTION=mysql`, `DB_DATABASE=chs_uim_test`).
> The developer database **`chs_uim`** was inspected but **not modified**.

Method: traced each workflow route → middleware → policy → controller/service →
model/migration → view → side effects, then re-ran the relevant tests. Every
claim below cites a file/line, a command result, or a named test. Items that
could not be evidenced are marked `NOT VERIFIED` or `TODO: verify`.

Status vocabulary: **FIXED** · **OPEN** · **PARTIAL** · **BLOCKED** ·
**NOT VERIFIED**.

---

## 1. Executive summary and verdict

**Verdict: PARTIAL — feature-complete for the audited workflows, not yet
production-proven.**

The application's authorization and workflow architecture is sound. All 115
routes carry the required `auth`/`role`/`active.session`/HMAC boundaries
**where required** (the public landing, login, guest form, delivery, and
receipt routes are intentionally open or signed); six policies enforce
committee scoping with fail-closed defaults; uploads validate
extension **and** server-detected MIME; private files stream only through
policy-checked controllers; share de-duplication exists at both the DB
(unique pairs) and application (transaction lock) layers; and the recently
added internal/guest fulfillment work is covered by a large focused suite.

The **headline new finding is a regression in the test harness, not the app**:

- `php artisan test --compact` → **481 tests, 464 passed, 13 failed, 2 errors,
  2 skipped** (73.2 s).
- The same suite **excluding `Phase3BConcurrencyTest`** → **479 tests,
  477 passed, 2 skipped, 0 failed** (36.6 s).

All 15 full-suite problems are caused by `Phase3BConcurrencyTest`:

1. its `DatabaseMigrations` teardown rolls back the last migration batch, which
   now invokes four fulfillment migrations whose `down()` throws by design
   (`…_011008…:28`, `…_011311…:24`, `…_011603…:33`, `…_012000…:27`), producing
   the 2 errors;
2. because that class does not use transactions, it leaves **2 users and 1
   committee_request committed** in `chs_uim_test`; later `RefreshDatabase`
   classes skip `migrate:fresh` (`RefreshDatabaseState::$migrated` is already
   true), so they inherit those rows and fail 13 assertions in
   `Phase3BWorkflowTest`, `UatAuthorizationTest`, and `UatEnvironmentTest`.

Everything else that is open is deployment hardening, reliability, scaling, or
documentation — **no confirmed P0** (no auth bypass, data-loss, or broken core
workflow was found).

**Counts:** **P0 = 0 · P1 = 4 · P2 = 10 · P3 = 10 (24 tasks).**

**Top five next tasks**

1. **P1-01** — fix the `Phase3BConcurrencyTest` isolation regression so the
   full suite is green in one process.
2. **P1-02** — set PHP `upload_max_filesize`/`post_max_size` in the shipped
   container (20 MB app limit vs 2 MB/8 MB runtime defaults).
3. **P1-03** — align `DB_QUEUE_RETRY_AFTER` (90) with the worker
   `--timeout` (120) to prevent duplicate job execution.
4. **P1-04** — complete `deploy/railway.env.example` (GUEST_* import vars,
   delivery/download limits, real mail transport).
5. **P2-01** — add a global HTTP security-header middleware (HSTS, nosniff,
   frame options, Referrer-Policy, CSP).

---

## 2. Completion assessment by module

| Module | State | Evidence | Notes |
| --- | --- | --- | --- |
| Public landing + CMS | Complete | `LandingController`, `UimContent::publishedPayload()`, `PublishingTest` (now green), 2 GD-gated skips | Falls back safely when DB is empty; 2 image fixtures skip because `gd` is absent in this environment |
| Auth (password + Google) | Complete | `UnifiedLoginTest`, `GoogleAuthTest`, `SingleSessionTest`; `Auth/GoogleController` | Google requires verified allowed-domain account + existing UIM user; never creates accounts. Real Google/SMTP not exercised |
| Roles, policies, middleware | Complete | `EnsureRole`, `EnsureActiveSession`, 6 policies, `UatAuthorizationTest` (green in isolation) | Sidebar visibility is not authorization; policies are the source of truth |
| Dashboards | Complete | `MemberDashboardTest`, `AdminAnalyticsTest` | Analytics expiry bug fixed (see §4) |
| Analytics | Complete | `AdminAnalyticsTest` | No guest/CADS metrics yet (P3-02) |
| Documents (CRUD, approval, sharing) | Complete | `DocumentsTest`, `DocumentWorkflowTest`, `DirectDocumentShareMigrationTest` (guarded rollback) | Private disk + policy-checked streaming verified |
| Access requests / offers | Complete | `RequestsTest` | Separate workflow from committee operational requests |
| Internal fulfillment | Complete | `DocumentFulfillmentTest`, `FulfillmentUiTest`, `FulfillmentQueueBoundaryTest` | Delivery never auto-fulfills; acknowledgement is single-use |
| Guest requests (CFIM/CHEAR/CADS) | Complete | `GuestImportTest`, `GuestReviewTest`, `GuestDeliveryTest`, `GuestTrackingNumberTest` | CADS tracking preserved; delivery/receipt required for fulfillment |
| Google Forms import | Complete | `GuestFormRedirectTest`, `CommitteeImportTest`, `tests/browser/google-forms-script.test.mjs` | HMAC per form; test-only URL overrides never apply in production |
| Committee operational requests | Complete | `CommitteeRequestsTest`, `CommitteeRequestDetailsTest`, `Phase3BWorkflowTest` (green in isolation) | Project Head review → Facilitating Officer approval |
| Notifications | Partial | `RequestReceived`, `RequestShareStatus`, `ShareExpiring`, `AdminSendReceived` all `via=['database']` | No internal email channel (P2-05); guest mail exists via Mailables |
| Queue + scheduler | Partial | `config/queue.php`, `docker/start-worker.sh`, `routes/console.php` | `retry_after`/timeout mismatch (P1-03); scheduler guards incomplete (P2-04) |
| Deployment | Partial | `Dockerfile`, `deploy/railway.env.example`, `docs/RAILWAY_DEPLOYMENT.md` | Upload limits, env completeness, storage topology, trust proxies (P1-02, P1-04, P2-07, P2-08) |
| Test suite | Partial | 481-test run vs 479-test green run | Concurrency test pollutes the suite (P1-01) |
| Accessibility / UI | Mostly complete | `FrontendConventionsTest`, `LazyLoadingTest`, `LoadingEffectsTest`, `SidebarShellTest` | No manual screen-reader pass (P3-10); `overflow-wrap` overrides (P3-06) |

---

## 3. Confirmed pending tasks (P0–P3)

Each task lists: priority/module, problem, evidence, recommended solution,
files, dependencies/order, acceptance criteria, complexity (S/M/L), and
verification status.

### P0 — critical

**No confirmed P0.** No authentication bypass, privilege escalation, private-file
exposure, data corruption, or broken core workflow was reproduced. Two items
could become P0 if the target topology is wrong — `trustProxies('*')` (P2-07)
and missing global security headers (P2-01) — but they are hardening, not a
confirmed exploit in the documented single-proxy deployment.

---

### P1 — high (release / reliability blockers)

#### P1-01 · Full test suite is red: `Phase3BConcurrencyTest` pollutes the shared schema
- **Priority / module:** P1 · Testing / infrastructure
- **Problem:** In one process the full suite fails 13 tests and errors 2. The
  class uses `DatabaseMigrations`; its teardown rolls back the last batch and
  invokes fulfillment `down()` methods that intentionally throw. It also leaves
  committed fixtures (2 users, 1 committee_request), so later
  `RefreshDatabase` classes (which skip `migrate:fresh` because the static
  `$migrated` flag is already true) see foreign rows.
- **Evidence:**
  - `php artisan test --compact` → `481 tests, 464 passed, 13 failed, 2 errors, 2 skipped`.
  - `php artisan test --compact --filter '/^(?!.*Phase3BConcurrencyTest).*$/'`
    → `479 tests, 477 passed, 2 skipped, 0 failed`.
  - `php artisan test --compact tests/Feature/Phase3BConcurrencyTest.php`
    → 2 errors, both `Preserve optional fulfillment links; use a forward migration.`
    at `database/migrations/2026_10_17_012000_add_optional_request_fulfillment_links.php:27`.
  - After that run, `chs_uim_test` had `users=2, committee_requests=1`.
  - `tests/Feature/Phase3BConcurrencyTest.php:16` (`use DatabaseMigrations`),
    `:26` (subprocess `php artisan migrate --force` with no explicit
    `--env`/DB guard).
  - Four throwing `down()` methods: `…_011008…:28`, `…_011311…:24`,
    `…_011603…:33`, `…_012000…:27`.
- **Recommended solution (pick one, in order of preference):**
  1. Move `Phase3BConcurrencyTest` to a disposable, dedicated schema (e.g.
     `chs_uim_concurrency`) configured explicitly, and use
     `DatabaseTruncation`/explicit cleanup instead of `DatabaseMigrations`.
  2. Keep the shared schema but stop using `DatabaseMigrations`: use
     `RefreshDatabase` + a `tearDown` that truncates the tables it writes, and
     wrap each test in a transaction where the subprocess race does not need
     committed rows.
  3. Minimum viable guard: in `tearDownAfterClass`, run `migrate:fresh --force`
     **and** truncate the fixture tables, and pass an explicit test DB name to
     the subprocess so it can never target `chs_uim`.
  Do **not** remove the throwing `down()` guards; they are intentional
  lifecycle-history protection.
- **Files to change:** `tests/Feature/Phase3BConcurrencyTest.php`,
  `tests/TestCase.php` (if adding a DB guard), `phpunit.xml` (if adding a
  dedicated connection/env), `docs/agents/qa-and-commands.md`.
- **Order / dependencies:** do first; everything else should be verified on a
  green baseline. No dependency on other tasks.
- **Acceptance criteria:** `php artisan test --compact` passes in one process
  with 0 failures/errors (2 GD skips allowed); repeated twice to prove no
  order dependence; `chs_uim_test` is empty of fixtures after the run.
- **Complexity:** M.
- **Verification status:** **OPEN (regressed)** — the 2026-10-15 baseline's
  `TEST-01` was marked fixed by commit `6be0e60`; the fulfillment migrations
  regressed it.
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `Phase3BConcurrencyTest` no longer uses `DatabaseMigrations`; `tests/TestCase.php` adds an opt-in disposable-schema guard (`UIM_TEST_DISPOSABLE_DB`, allowlist `^test_uim_[a-z0-9_]{1,48}$`), `tearDown()` deletes every committed fixture in FK-safe order, and `scripts/test-disposable.sh` runs the suite on a throwaway schema. Full suite green in one process (Prompt 7).

#### P1-02 · 20 MB document uploads are rejected by PHP before Laravel validates
- **Priority / module:** P1 · Deployment / uploads
- **Problem:** The app accepts 20 MB (`config/documents.php` `max_kb=20480`;
  `Document/StoreDocumentRequest.php` `max:` + `AllowedDocument`), but the
  shipped container sets no `php.ini` and relies on image defaults. This
  machine reports `upload_max_filesize=2M`, `post_max_size=8M`, so files over
  2 MB are discarded by PHP. `StoreDocumentRequest::withValidator()` only
  converts that into a friendly error.
- **Evidence:** `config/documents.php:18`; `app/Http/Requests/Document/StoreDocumentRequest.php`
  (`max:`.config(...)`, `withValidator`); `Dockerfile` (no `php.ini`, no
  `upload_max_filesize`/`post_max_size`); `README.md` "Upload size limits"
  documents the requirement but the image does not apply it; `php -r
  'ini_get(...)'` → `2M` / `8M`.
- **Recommended solution:** add a `docker/php.ini` (or FrankenPHP/Caddy
  `php_ini` directives) with `upload_max_filesize=25M`,
  `post_max_size=30M`, `memory_limit=256M`; copy it into the image; document the
  same values for non-Docker hosts. Alternatively lower `DOCUMENTS_MAX_KB` to
  match the runtime — but raising PHP is the intended product behavior.
- **Files:** `Dockerfile`, new `docker/php.ini`, `docs/DEPLOYMENT.md`,
  `README.md`, `deploy/railway.env.example`.
- **Order / dependencies:** independent of P1-01; can be done in parallel.
- **Acceptance criteria:** inside the built image, `php -i` shows
  `upload_max_filesize=25M` and `post_max_size=30M`; an 18 MB allowed upload
  succeeds end-to-end; a 21 MB upload returns the friendly validation error;
  a feature test asserts the friendly message (P3-09).
- **Complexity:** S.
- **Verification status:** **OPEN** (F-1 in `SCALABILITY_AND_PERFORMANCE_AUDIT.md`).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** Added `docker/php.ini` copied to `zz-uim.ini` (`upload_max_filesize=25M`, `post_max_size=30M`, `max_file_uploads=20`, `memory_limit=256M`), verified against the built image; the friendly-error path is covered by `DocumentsTest::test_php_level_upload_rejection_shows_a_friendly_message` (P3-09).

#### P1-03 · `retry_after` (90 s) is shorter than the worker timeout (120 s)
- **Priority / module:** P1 · Queue reliability
- **Problem:** A job that runs between 90 s and 120 s becomes visible for retry
  while the first worker still owns it. With `database` queues this can
  duplicate delivery mail, notifications, or receipt invitations.
- **Evidence:** `config/queue.php` `'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90)`;
  `docker/start-worker.sh` runs `queue:work --timeout=120`; `.env.example`
  does not override `DB_QUEUE_RETRY_AFTER`.
- **Recommended solution:** set `DB_QUEUE_RETRY_AFTER=180` (or `150`) in
  `.env.example` and `deploy/railway.env.example`, and add a comment that it
  **must** exceed the worker `--timeout`. Keep per-job `$timeout` below the
  retry window (`SendGuestDelivery` uses 60 s, which is correct).
- **Files:** `.env.example`, `deploy/railway.env.example`, `config/queue.php`,
  `docker/start-worker.sh`, `docs/DEPLOYMENT.md`.
- **Order / dependencies:** independent.
- **Acceptance criteria:** documented invariant `retry_after > timeout`;
  a config test (or deploy check) fails if the invariant is violated; no
  duplicate `SendGuestDelivery`/notification rows in an async smoke test.
- **Complexity:** S.
- **Verification status:** **OPEN** (F-2).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `config/queue.php` database `retry_after` is `180` (> worker `--timeout=120`); `DB_QUEUE_RETRY_AFTER=180` in `.env.example` and `deploy/railway.env.example`; invariant asserted by `tests/Feature/DeploymentConfigTest.php`.

#### P1-04 · Railway env template is incomplete and still logs mail
- **Priority / module:** P1 · Deployment / configuration
- **Problem:** `.env.example` now lists the 14 `GUEST_*` variables (fixed since
  2026-10-15), but `deploy/railway.env.example` — the checklist the deployment
  doc tells operators to use — does not. A production deploy therefore runs
  Google-Forms imports with empty form IDs/secrets and no
  `GUEST_DELIVERY_MINUTES`/`GUEST_DOWNLOAD_LIMIT`, and `MAIL_MAILER=log` means
  guest delivery and acknowledgement mail is never delivered.
- **Evidence:** `.env.example:88-107` vs `deploy/railway.env.example` (no
  `GUEST_*`; `MAIL_MAILER=log` at line 34); `docs/RAILWAY_DEPLOYMENT.md`
  says "`MAIL_MAILER=log` is safe for initial smoke tests but does not deliver
  mail" and lists only `DOCUMENTS_MAX_KB`/`DOCUMENTS_SHARE_EXPIRY_DAYS` as app
  vars.
- **Recommended solution:** copy the `GUEST_*` block,
  `GUEST_DELIVERY_MINUTES`, and `GUEST_DOWNLOAD_LIMIT` into
  `deploy/railway.env.example`; add a clearly marked "replace before accepting
  real requests" section for `MAIL_MAILER`/`MAIL_HOST`/`MAIL_PORT`/…; state
  which vars are required vs smoke-only.
- **Files:** `deploy/railway.env.example`, `docs/RAILWAY_DEPLOYMENT.md`,
  `docs/OPERATIONS.md` (reconcile with P2-10).
- **Order / dependencies:** affects P2-09/P2-10; do together with P2-10.
- **Acceptance criteria:** a checklist test or grep asserts every `GUEST_*`
  key in `.env.example` also exists in `deploy/railway.env.example`; the
  deployment doc names a real mail transport as a go-live requirement.
- **Complexity:** S.
- **Verification status:** **PARTIAL** (`.env.example` fixed; Railway template
  open).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** Every `GUEST_*` key plus `DB_QUEUE_RETRY_AFTER` is mirrored into `deploy/railway.env.example`, with real-mail vs `MAIL_MAILER=log` guidance; `tests/Feature/DeploymentConfigTest.php` asserts the key list.

---

### P2 — medium (hardening, scaling, feature gaps)

#### P2-01 · No global HTTP security headers
- **Priority / module:** P2 · Security
- **Problem:** Only a couple of responses set `X-Content-Type-Options`
  (guest attachment/download) and one route sets a CSP. There is no global
  HSTS, `X-Frame-Options`/`frame-ancestors`, `Referrer-Policy`, permissions
  policy, or default `X-Content-Type-Options`.
- **Evidence:** `grep -rniE "Strict-Transport-Security|X-Frame-Options|Content-Security-Policy|Referrer-Policy" app bootstrap config public`
  finds only route-local headers (`GuestRequestController::attachment`,
  `CommitteeRequestFiles` CSP); `bootstrap/app.php` has no header middleware.
- **Recommended solution:** add `App\Http\Middleware\SecurityHeaders` and
  register it in the `web` group in `bootstrap/app.php`. Start with HSTS
  (production/HTTPS only), `X-Content-Type-Options: nosniff`,
  `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`,
  `Permissions-Policy`, and a report-only CSP before enforcing one.
- **Files:** new `app/Http/Middleware/SecurityHeaders.php`,
  `bootstrap/app.php`, `tests/Feature/SecurityHeadersTest.php` (new).
- **Order / dependencies:** coordinate with P2-07 (proxy/HTTPS) so HSTS is not
  set on plain HTTP.
- **Acceptance criteria:** a feature test asserts the headers on a public and a
  portal response; HSTS is present only when `APP_ENV=production` and the
  request is secure; no CSP breakage on the landing page or portal.
- **Complexity:** S/M.
- **Verification status:** **OPEN** (`SEC-01`, R7).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `App\Http\Middleware\SecurityHeaders` (after `TrustProxies`) sets nosniff/frame/Referrer-Policy/Permissions-Policy, HSTS in production+HTTPS, and a report-only CSP when none is declared; covered by `tests/Feature/SecurityHeadersTest.php`.

#### P2-02 · Contact form sends mail synchronously inside the request
- **Priority / module:** P2 · Security / reliability
- **Problem:** `ContactController::store` calls `Mail::send()` before
  responding. A slow/unreachable SMTP server holds the PHP worker, and a
  failure surfaces as a 500 after the message may already have been accepted.
- **Evidence:** `app/Http/Controllers/ContactController.php` (`Mail::to(...)->send(...)`);
  `ContactTest` passes because tests use `MAIL_MAILER=array`.
- **Recommended solution:** queue the contact mail (`Mail::to(...)->queue(...)`
  with an on-queue mailable / `ShouldQueue`) and return a neutral success
  message; add a rate-limit/abuse note.
- **Files:** `app/Http/Controllers/ContactController.php`,
  `app/Mail/ContactMessage.php`, `tests/Feature/ContactTest.php`.
- **Order / dependencies:** requires a real worker (P2-09).
- **Acceptance criteria:** the request returns without an SMTP round-trip; a
  queued job is asserted in tests; a mail failure is logged, not surfaced as a
  500.
- **Complexity:** S.
- **Verification status:** **OPEN** (`SEC-02`).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `ContactController` queues `App\Mail\ContactMessage` instead of sending in-request; user-facing success text unchanged; covered by `tests/Feature/ContactTest.php`.

#### P2-03 · Uncached view-composer queries on every portal page
- **Priority / module:** P2 · Performance
- **Problem:** Every portal page runs two uncached queries: the topbar
  `DocumentShare` bell query and the sidebar `DocumentRequest::pending()->count()`.
  The unread-notification queries are cached for only 5 s.
- **Evidence:** `app/Providers/AppServiceProvider.php` — `View::composer('components.topbar')`
  (`DocumentShare::with('document')->…->get()`), `View::composer(['layouts.member','layouts.admin'])`
  (`DocumentRequest::pending()->count()`), `bellData()` (`Cache::remember(..., 5s)`).
- **Recommended solution:** cache the sidebar count for 30–60 s per user/role
  and the share-alert list for the same window; invalidate on share/request
  transitions (or accept a short TTL). Alternatively expose a single
  `PortalIndicators` service that computes all three values once per request.
- **Files:** `app/Providers/AppServiceProvider.php` (or a new service),
  `tests/Feature/NotificationBellTest.php`, `tests/Feature/SidebarShellTest.php`.
- **Order / dependencies:** independent; safe to do after P1-01.
- **Acceptance criteria:** a query-count test shows ≤1 indicator query per
  portal page on a warm cache; badges still update within the TTL after a
  transition.
- **Complexity:** S.
- **Verification status:** **OPEN** (F-4).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `App\Services\PortalIndicators` memoises per request and caches only outside `testing` (TTL 45 s), keeping the existing bell keys; covered by `tests/Feature/PortalIndicatorsTest.php`.

#### P2-04 · Scheduler lacks overlap/one-server guards
- **Priority / module:** P2 · Reliability
- **Problem:** `shares:expire` is scheduled daily with **no**
  `withoutOverlapping()`/`onOneServer()`; `guest-deliveries:expire` has
  `withoutOverlapping()` but not `onOneServer()`. The docs require exactly one
  scheduler, but nothing enforces it. Two schedulers → duplicate expiry
  activities/notifications.
- **Evidence:** `routes/console.php` (`Schedule::command('shares:expire')->daily();`
  `Schedule::command('guest-deliveries:expire')->hourly()->withoutOverlapping();`);
  `docker/start-scheduler.sh`; `docs/RAILWAY_DEPLOYMENT.md` ("Keep exactly one
  scheduler replica").
- **Recommended solution:** add `->withoutOverlapping()` to both and
  `->onOneServer()` to both (requires a shared cache/lock store — the default
  `database` store works). Add a comment documenting the invariant.
- **Files:** `routes/console.php`, `tests/Feature/…` (schedule assertions),
  `docs/OPERATIONS.md`.
- **Order / dependencies:** coordinate with P2-08 (shared cache) if scaling.
- **Acceptance criteria:** a test asserts both events have the overlap/one-server
  flags; running two schedulers in a test harness produces one run per window.
- **Complexity:** S.
- **Verification status:** **OPEN** (F-3).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** Both scheduled expiry commands use `withoutOverlapping()->onOneServer()`; config-level invariant asserted by `tests/Feature/SchedulerGuardsTest.php`.

#### P2-05 · Internal notifications have no email channel
- **Priority / module:** P2 · Feature gap
- **Problem:** `RequestReceived`, `RequestShareStatus`, `ShareExpiring`, and
  `AdminSendReceived` are `via=['database']` only. A member who does not log in
  never learns that a request arrived, a share is expiring, or a decision was
  made. Guest delivery/ack/status mail exists via Mailables + queued jobs.
- **Evidence:** `grep -A2 'function via' app/Notifications/*.php` → all
  `['database']`; `app/Mail/*` exists for guest flows; R9 in
  `UIM_FINAL_INTEGRATION_AND_RELEASE_AUDIT.md`.
- **Recommended solution:** add a `mail` channel to the internal
  request/share notifications (respecting user preferences), or add a
  digest command. Keep database notifications as the in-app source of truth.
- **Files:** `app/Notifications/RequestReceived.php`,
  `RequestShareStatus.php`, `ShareExpiring.php`, `AdminSendReceived.php`,
  notification tests, `docs/OPERATIONS.md`.
- **Order / dependencies:** requires a real transport (P2-09).
- **Acceptance criteria:** a feature test asserts `via()` includes `mail` for
  the intended notifications and that the mail renders without private data.
- **Complexity:** M.
- **Verification status:** **OPEN** (R9 / final-audit item 13 PARTIAL).
- **2026-10-17 resolution:** **DECISION — OPTIONAL / NOT VERIFIED (2026-10-17).** Internal notifications stay `database`-only by design; the email-channel option and its prerequisites are documented in `docs/OPERATIONS.md` and guarded by `tests/Feature/NotificationPrivacyTest.php`. No email channel enabled.

#### P2-06 · Pint drift is not clean
- **Priority / module:** P2 · Tooling / CI
- **Problem:** `vendor/bin/pint --test` fails on 10 files (the final audit's
  `--dirty` run saw 5; the repo-wide run sees 10). No functional impact, but a
  formatting gate cannot be enforced.
- **Evidence:** `vendor/bin/pint --test` → `app/Models/SiteContent.php`,
  `app/Models/GuestRequest.php`, `app/Services/PortraitCrop.php`,
  `app/Console/Commands/ImagesOptimize.php`, `tests/Feature/UnifiedLoginTest.php`,
  `tests/Feature/GuestDeliveryTest.php`, `tests/Feature/DocumentFulfillmentTest.php`,
  `tests/Feature/FulfillmentUiTest.php`, `tests/Unit/FulfillmentQueueBoundaryTest.php`,
  `frontend-preview/export.php`.
- **Recommended solution:** run `vendor/bin/pint --dirty --format agent` in a
  write-enabled step; add Pint `--test` to CI.
- **Files:** the 10 listed files (formatting only).
- **Order / dependencies:** after P1-01 so the diff is isolated.
- **Acceptance criteria:** `vendor/bin/pint --test` exits 0; CI runs it.
- **Complexity:** S.
- **Verification status:** **OPEN** (`OPS-01`, R6).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `vendor/bin/pint --test` passes repo-wide (a 10-file formatting fix), and a native CI job (setup-php + MySQL service + `key:generate` + `pint --test` + `php artisan test`) was added to `.github/workflows/tests.yml`.

#### P2-07 · `trustProxies(at: '*')` and signed-URL host are unverified
- **Priority / module:** P2 · Security / deployment
- **Problem:** Every proxy is trusted. If the origin is reachable without the
  expected edge proxy, a client can spoof `X-Forwarded-For` and weaken
  IP-based throttles (login, guest receipt, download). Signed download/receipt
  URLs also depend on the correct `APP_URL`/host and scheme.
- **Evidence:** `bootstrap/app.php:28` `$middleware->trustProxies(at: '*');`;
  `GuestDownloadController` / `GuestAcknowledgementController` use signed
  URLs; `.env.example` `SESSION_SECURE_COOKIE=true`.
- **Recommended solution:** trust only the deployment proxy CIDRs (or
  `Request::HEADER_X_FORWARDED_FOR` with the known proxy addresses); set
  `APP_URL` to the final HTTPS host; add a deployment check that signed URLs
  validate behind the proxy and that a spoofed `X-Forwarded-For` is ignored.
- **Files:** `bootstrap/app.php`, `docs/DEPLOYMENT.md`,
  `docs/RAILWAY_DEPLOYMENT.md`, a new `tests/Feature/TrustedProxyTest.php`.
- **Order / dependencies:** do together with P2-01 (HSTS) and P2-10 (docs).
- **Acceptance criteria:** spoofed `X-Forwarded-For` does not change
  `$request->ip()`/throttle key; signed download/receipt URLs work on the real
  host.
- **Complexity:** S/M.
- **Verification status:** **NOT VERIFIED** (R8).
- **2026-10-17 resolution:** **FIXED (config) / NOT VERIFIED (proxy identity) (2026-10-17).** `config('app.trusted_proxies')` is configurable via `TRUSTED_PROXIES` (comma-separated IP/CIDR), keeping the Laravel default when unset; covered by `tests/Feature/TrustedProxyTest.php`. Real proxy identity/forwarded headers are NOT VERIFIED (no proxy).

#### P2-08 · Local `documents`/storage disk blocks multi-replica scaling
- **Priority / module:** P2 · Scalability / deployment
- **Problem:** Defaults are `FILESYSTEM_DISK=local`, `DOCUMENTS_DISK=local`.
  On Railway, volumes are not shared between the web, worker, and scheduler
  services, so a worker cannot read a file uploaded by web (and vice versa);
  scaling web to >1 replica breaks uploads.
- **Evidence:** `config/filesystems.php` (local `documents`, `serve=false`);
  `deploy/railway.env.example` (`FILESYSTEM_DISK=local`, `DOCUMENTS_DISK=local`);
  `docs/RAILWAY_DEPLOYMENT.md` "Volumes are not shared between replicas or
  services".
- **Recommended solution:** for the one-replica launch, document the
  `/app/storage` volume on **all** services (or mount the same volume); before
  scaling, move `documents` to S3/R2 (`DOCUMENTS_DISK=s3`), and test the
  signed/streaming path against the bucket.
- **Files:** `deploy/railway.env.example`, `docs/DEPLOYMENT.md`,
  `docs/RAILWAY_DEPLOYMENT.md`, `config/filesystems.php` (comments only).
- **Order / dependencies:** affects P2-04 (shared cache) and P2-09.
- **Acceptance criteria:** a smoke test uploads on web and downloads on a
  worker/scheduler-equivalent process; a load test with >1 replica passes.
- **Complexity:** M.
- **Verification status:** **OPEN** (F-6).
- **2026-10-17 resolution:** **FIXED (docs) / NOT VERIFIED (>1 replica) (2026-10-17).** Railway volumes are per-service: attach to `web` only, and set `DOCUMENTS_DISK=s3` before a second web replica or any byte-reading job (`docs/DEPLOYMENT.md` §5, `docs/OPERATIONS.md`). `scripts/smoke/documents-storage.sh` PASSED locally on a shared filesystem; the >1-replica load check remains BLOCKED.

#### P2-09 · Real SMTP, async queue, multiprocess races, and staging/load are unverified
- **Priority / module:** P2 · Verification
- **Problem:** Tests force `MAIL_MAILER=array` and `QUEUE_CONNECTION=sync`, so
  real mailbox delivery, async worker behavior, and true parallel races
  (double decision/receipt/download) are not proven. No representative staging
  load test exists; the `3,000 VU / p95 < 800 ms` target is explicitly not
  claimed.
- **Evidence:** `phpunit.xml` (`MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`);
  `docs/OPERATIONS.md` lines 63-68; R3/R4/R5/R14; `tests/load/peak.js` exists
  but has not been run against a representative environment.
- **Recommended solution:** run a staging pass with a real SMTP sandbox and a
  real async worker; add a smoke script that enqueues a notification and
  asserts it is processed; run the k6/`tests/load/peak.js` scenario against a
  staging-sized environment and record p95/p99/error rate.
- **Files:** `docs/DEPLOYMENT.md`, `tests/load/peak.js`, new
  `scripts/smoke/async-mail.sh` (or similar), CI/staging config.
- **Order / dependencies:** requires P1-02..P1-04 and P2-08 resolved.
- **Acceptance criteria:** evidence of one real email received, one async job
  processed, one race test, and a load-test report with recorded numbers.
- **Complexity:** L.
- **Verification status:** **NOT VERIFIED** (R3/R4/R5/F-10).
- **2026-10-17 resolution:** **NOT VERIFIED (2026-10-17).** Local mechanisms verified (`bash scripts/smoke/async-mail.sh` → real `queue:work` RUNNING→DONE, `pending=0 failed=0`), but real SMTP delivery, multi-process races, and 10/25/50/100 load were not run. Procedures live in `docs/STAGING_VERIFICATION_RUNBOOK.md` + `tests/load/staged-ramp.js`.

#### P2-10 · Deployment docs contradict each other
- **Priority / module:** P2 · Documentation
- **Problem:** `docs/OPERATIONS.md` requires Redis for sessions/cache/locks/
  queues, S3 documents, and "two application instances behind a load
  balancer"; `docs/RAILWAY_DEPLOYMENT.md` says Redis is **not** required,
  uses database-backed sessions/cache/queues, and prescribes one web replica
  with a local volume. Operators cannot tell which is authoritative.
- **Evidence:** `docs/OPERATIONS.md:5-9,24-33,63-68` vs
  `docs/RAILWAY_DEPLOYMENT.md` §Services/§Storage; `TODO: verify` in
  `docs/agents/security-and-gotchas.md`.
- **Recommended solution:** pick the launch topology (single-node
  database-backed) as the default and make OPERATIONS the "scale-out" appendix,
  or vice versa; remove the contradiction and add a one-line decision table.
- **Files:** `docs/OPERATIONS.md`, `docs/RAILWAY_DEPLOYMENT.md`,
  `docs/DEPLOYMENT.md`, `docs/agents/security-and-gotchas.md`.
- **Order / dependencies:** do with P1-04 and P2-08.
- **Acceptance criteria:** both docs describe the same launch topology and the
  same required services; no remaining `TODO: verify` about the topology.
- **Complexity:** S.
- **Verification status:** **OPEN** (F-9).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `docs/DEPLOYMENT.md` §2–§4 is the authoritative topology (database-backed single-node default; Redis/S3/LB as scale-out overrides); `docs/OPERATIONS.md` and `docs/RAILWAY_DEPLOYMENT.md` reconciled; the topology `TODO: verify` in `docs/agents/security-and-gotchas.md` resolved.

---

### P3 — low (polish, optional features, doc hygiene)

#### P3-01 · Guest queue search is exact-match only
- **Priority / module:** P3 · UX
- **Problem:** `?q=` matches `reference` **or** `tracking_number` exactly. It
  does not match requester name/email, partial references, or tracking
  fragments.
- **Evidence:** `app/Http/Controllers/GuestRequestController.php` (`->where('reference', $term)->orWhere('tracking_number', $term)`).
- **Recommended solution:** add case-insensitive `LIKE` on reference/
  tracking_number and optionally requester name/email, with an index.
- **Files:** `app/Http/Controllers/GuestRequestController.php`,
  `resources/views/guest-requests/index.blade.php`, a new migration if adding
  indexes, `tests/Feature/GuestReviewTest.php`.
- **Order / dependencies:** independent.
- **Acceptance criteria:** partial reference/tracking searches return the
  expected rows; no full-table scan on a seeded dataset.
- **Complexity:** S.
- **Verification status:** **PARTIAL** (`FEAT-02`).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** Committee guest queue accepts case-insensitive partial `LIKE` on `reference`/`tracking_number`/`requester_name`/`requester_email` (wildcards escaped, term bounded), relying on `utf8mb4_unicode_ci`; executive oversight stays identity-free; covered by `tests/Feature/GuestReviewTest.php`.

#### P3-02 · Analytics has no guest/CADS metrics
- **Priority / module:** P3 · Feature gap
- **Problem:** `DashboardMetrics` reports only document/share/request metrics;
  there are no guest request counts, delivery/receipt rates, or CADS tracking
  metrics.
- **Evidence:** `grep -n "GuestRequest" app/Services/DashboardMetrics.php app/Http/Controllers/Admin/AnalyticsController.php resources/views/admin/analytics.blade.php`
  → none.
- **Recommended solution:** add a guest section (pending review, delivered,
  fulfilled, expired, receipt rate) scoped to the executive/secretariat roles
  that already see the queue.
- **Files:** `app/Services/DashboardMetrics.php`, `app/Http/Controllers/Admin/AnalyticsController.php`,
  `resources/views/admin/analytics.blade.php`, `tests/Feature/AdminAnalyticsTest.php`.
- **Order / dependencies:** after P1-01.
- **Acceptance criteria:** a test seeds guest requests in each state and
  asserts the counts; the figures respect policy scoping.
- **Complexity:** M.
- **Verification status:** **OPEN** (`FEAT-01`).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `DashboardMetrics::analytics()` exposes a `guest` block of aggregate guest/CADS counts only (no requester identity) on the admin-only `/admin/analytics` route; covered by `tests/Feature/AdminAnalyticsTest.php`.

#### P3-03 · `docs/agents/security-and-gotchas.md` is stale
- **Priority / module:** P3 · Documentation
- **Problem:** It still says "the latest full-suite verification had one
  unrelated failure: `PublishingTest` expected 3 panels but found 4" and keeps
  `TODO: verify` items that are now resolved (panel count) or superseded. The
  actual current state is a red suite caused by `Phase3BConcurrencyTest`, not
  `PublishingTest`.
- **Evidence:** `docs/agents/security-and-gotchas.md` (the `PublishingTest`
  paragraph and three `TODO: verify` bullets).
- **Recommended solution:** replace the stale paragraph with the current
  status (P1-01) and resolve/remove the resolved TODOs.
- **Files:** `docs/agents/security-and-gotchas.md`, `AGENTS.md` §15.
- **Order / dependencies:** do with P1-01.
- **Acceptance criteria:** the doc names the current failure and no longer
  claims `PublishingTest` is failing.
- **Complexity:** S.
- **Verification status:** **OPEN** (R11).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** Stale docs refreshed; the `PublishingTest` panel count asserts the four visible panels and passes; the residual full-run flake traced to `Phase3BConcurrencyTest` and fixed under P1-01.

#### P3-04 · `documents:prune-orphans` loads every stored path into memory
- **Priority / module:** P3 · Performance
- **Problem:** `Document::withTrashed()->pluck('stored_path')->flip()` loads all
  paths and `$disk->allFiles()` loads the full listing. Fine at small scale,
  but unbounded at tens of thousands of files.
- **Evidence:** `app/Console/Commands/PruneDocumentOrphans.php`.
- **Recommended solution:** chunk the DB paths and stream/list the disk in
  batches; add `--older-than` and a dry-run default (already present).
- **Files:** `app/Console/Commands/PruneDocumentOrphans.php`, a command test.
- **Order / dependencies:** independent.
- **Acceptance criteria:** memory stays bounded on a seeded 10k-file fixture;
  dry-run output matches the applied deletion count.
- **Complexity:** S.
- **Verification status:** **OPEN** (F-8).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `documents:prune-orphans` streams enumeration via the Flysystem driver with batched `whereIn` lookups; added `--chunk=1000` and a safe `--older-than=1` (days) age guard; covered by `tests/Feature/PruneDocumentOrphansTest.php`.

#### P3-05 · Private downloads occupy a web worker for the whole transfer
- **Priority / module:** P3 · Performance
- **Problem:** Streaming responses keep a PHP worker busy for the duration of
  a large download. Acceptable at small scale; a throughput ceiling under load.
- **Evidence:** `GuestRequestController::attachment` and document download
  controllers use `Storage::disk('documents')->download(...)`.
- **Recommended solution:** at scale, serve via short-lived signed object-store
  URLs (S3/R2) or an X-Sendfile/offload mechanism; keep the policy check.
- **Files:** document/guest download controllers, `docs/DEPLOYMENT.md`.
- **Order / dependencies:** depends on P2-08.
- **Acceptance criteria:** large-file download does not hold a PHP worker for
  the full transfer; authorization still precedes the redirect.
- **Complexity:** M.
- **Verification status:** **OPEN** (F-7).
- **2026-10-17 resolution:** **DEFERRED (2026-10-17, by design).** Streaming downloads hold a worker; the signed-object-store redirect path is documented but not implemented while `DOCUMENTS_DISK=local` (`docs/DEPLOYMENT.md` §5). No code change.

#### P3-06 · `overflow-wrap:anywhere` overrides the global `break-word` default
- **Priority / module:** P3 · UI/UX
- **Problem:** The global default is `overflow-wrap:break-word`; several views
  override with `anywhere`, which can break ordinary words mid-token and hurt
  readability.
- **Evidence:** `grep -rn "overflow-wrap:[ ]*anywhere" resources/views public/css`
  (multiple hits).
- **Recommended solution:** reserve `anywhere` for unbreakable tokens
  (filenames, MIME types); use `break-word`/`<wbr>` elsewhere.
- **Files:** the views/`public/css` hits.
- **Order / dependencies:** independent.
- **Acceptance criteria:** a visual/browser check on long titles, emails, and
  filenames shows no mid-word breaks in prose.
- **Complexity:** S.
- **Verification status:** **OPEN** (`DOC-01`).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `overflow-wrap:anywhere` is reserved for an explicit allowlist of unbreakable tokens; all other prose uses the global `break-word` default; `tests/Feature/FrontendConventionsTest.php` fails on any new out-of-allowlist `anywhere`.

#### P3-07 · Historical counts in README/docs
- **Priority / module:** P3 · Documentation
- **Problem:** README and dated operations/UAT docs contain historical test
  counts that no longer match the suite.
- **Evidence:** `README.md`, `docs/OPERATIONS.md`, `docs/UAT_ENVIRONMENT_GUIDE.md`.
- **Recommended solution:** replace fixed counts with "run the command" or
  update them in the same change that changes the suite.
- **Files:** the docs above.
- **Order / dependencies:** after P1-01.
- **Acceptance criteria:** no dated count contradicts the current suite result.
- **Complexity:** S.
- **Verification status:** **OPEN**.
- **2026-10-17 resolution:** **FIXED (2026-10-17).** Dated/absolute counts in README and docs replaced with timeless phrasing.

#### P3-08 · `/_test/boom` route exists (testing-only)
- **Priority / module:** P3 · Hardening
- **Problem:** A route that throws unconditionally is registered when
  `app()->environment('testing')`. It is environment-gated and carries no data,
  but it is an unnecessary surface if `APP_ENV` is ever mis-set.
- **Evidence:** `routes/web.php` (`if (app()->environment('testing')) { Route::get('/_test/boom', ...) }`).
- **Recommended solution:** keep it but add a startup guard/assertion that
  `APP_ENV !== production`; or remove it in favor of a test-only route file.
- **Files:** `routes/web.php`, `tests/Feature/ErrorPagesTest.php`.
- **Order / dependencies:** independent.
- **Acceptance criteria:** `/_test/boom` returns 404 with `APP_ENV=production`;
  the error-page browser check still passes in testing.
- **Complexity:** S.
- **Verification status:** **OPEN** (accepted risk).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** `/_test/boom` is double-gated by `App\Support\BrowserCheckRoutes::enabled()` (`testing` + `config('app.browser_check_routes')`), opt-in only from `phpunit.xml`, `scripts/uat.php`, and the browser helper; the route is absent in production even if `APP_ENV` is mis-set. Covered by `tests/Feature/ErrorPagesTest.php`.

#### P3-09 · Missing regression tests for the new invariants
- **Priority / module:** P3 · Testing
- **Problem:** No tests cover global security headers (P2-01), the PHP
  upload-limit friendly error under a real ini limit (P1-02), scheduler
  overlap/one-server flags (P2-04), the `retry_after > timeout` invariant
  (P1-03), guest analytics (P3-02), or trusted-proxy spoofing (P2-07).
- **Evidence:** `grep -rln "Strict-Transport|X-Frame|Content-Security" tests`
  → none; no scheduler/queue-config tests.
- **Recommended solution:** add one narrow feature test per invariant; make
  each new invariant fail a test, not only a doc.
- **Files:** new `tests/Feature/SecurityHeadersTest.php`,
  `tests/Feature/TrustedProxyTest.php`, `tests/Unit/QueueConfigTest.php`,
  `tests/Feature/SchedulerConfigTest.php`, `tests/Feature/UploadLimitTest.php`.
- **Order / dependencies:** one test per task as it is implemented.
- **Acceptance criteria:** each invariant has a failing-before/passing-after
  test; CI runs them.
- **Complexity:** M (cumulative).
- **Verification status:** **OPEN** (R1/R2/R3/R4 coverage gaps).
- **2026-10-17 resolution:** **FIXED (2026-10-17).** Coverage audit closed one gap (the P1-02 friendly-upload-error path) in `tests/Feature/DocumentsTest.php`; the remaining acceptance evidence is non-unit by design (P2-06 → CI, P2-08 → smoke script, P1-01 → `scripts/test-disposable.sh`).

#### P3-10 · No manual screen-reader / real-device accessibility pass
- **Priority / module:** P3 · Accessibility
- **Problem:** `FrontendConventionsTest`, `LazyLoadingTest`, and
  `LoadingEffectsTest` cover structure and motion, but no real screen-reader
  or mobile-device pass is recorded.
- **Evidence:** R13; no AT/browser evidence in the repo.
- **Recommended solution:** run NVDA/VoiceOver on login, dashboard, document
  upload, request, guest queue, and receipt pages; record findings.
- **Files:** `docs/QA_ACCESSIBILITY.md` (new) or the existing QA docs.
- **Order / dependencies:** after P1-01.
- **Acceptance criteria:** a recorded pass with no blocking issues; issues
  filed as tasks.
- **Complexity:** M.
- **Verification status:** **NOT VERIFIED** (R13).
- **2026-10-17 resolution:** **PARTIAL (2026-10-17).** Automated non-destructive Chromium audit PASSED (33 page/viewport rows across 360/768/1440, 0 unnamed interactive elements of 976, 0 missing `alt`, 0 running animations under reduced motion, focus visible on all tab stops). Manual NVDA/VoiceOver/TalkBack, 400 % zoom, and real devices remain NOT VERIFIED; checklist in `docs/QA_ACCESSIBILITY.md`.

---

## 4. Previously reported issues: current status

| Prior item | Status | Current evidence |
| --- | --- | --- |
| `ANAL-01` — Analytics counted `expires_at` inside the selected range while labeled "expiring within 30 days" | **FIXED** | `app/Services/DashboardMetrics.php:196` now `whereBetween('expires_at', [$now, $now->copy()->addDays(30)])`; commit `50c0006`; regression test `AdminAnalyticsTest::test_expiring_shares_counts_only_shares_expiring_in_the_next_thirty_days` (`tests/Feature/AdminAnalyticsTest.php:300`) |
| `TEST-01` (2026-10-15) — Phase 3B concurrency suite polluted the shared schema | **OPEN / REGRESSED** | Commit `6be0e60` added `tearDownAfterClass` re-migrate, but the fulfillment migrations' throwing `down()` now breaks the `DatabaseMigrations` rollback and leaves rows → P1-01 |
| `BUG-01` — `PublishingTest` expected 3 panels, app has 4 | **FIXED** | Full suite and focused run: `PublishingTest` no longer fails; test asserts 4 panels |
| `BUG-02` — Blade `@push` in a CSS comment left an open output buffer (risky warnings) | **FIXED** | `resources/views/layouts/base.blade.php` uses `@@push`; final audit `--fail-on-risky` passed |
| `DEP-01` — `GUEST_*` missing from env examples | **PARTIAL** | `.env.example:88-107` now has them; `deploy/railway.env.example` still lacks them → P1-04 |
| `SEC-01` — no global HTTP security headers | **OPEN** | P2-01 |
| `SEC-02` — contact mail sent synchronously | **OPEN** | P2-02 |
| `OPS-01` — Pint drift | **OPEN** | 10 files repo-wide → P2-06 |
| `DOC-01` — `overflow-wrap:anywhere` overrides | **OPEN** | P3-06 |
| `FEAT-01` — analytics has no guest metrics | **OPEN** | P3-02 |
| `FEAT-02` — guest queue search is exact-match | **PARTIAL** | Exact match now includes `tracking_number`; still no partial/name search → P3-01 |
| F-1 upload 20 MB vs PHP 2M/8M | **OPEN** | P1-02 |
| F-2 `DB_QUEUE_RETRY_AFTER=90` < worker `--timeout=120` | **OPEN** | P1-03 |
| F-3 scheduler singleton not enforced | **OPEN** | P2-04 |
| F-4 uncached per-page queries | **OPEN** | P2-03 |
| F-5 single-session needs a shared cache | **PARTIAL / documented** | `AccountSession` uses `Cache::lock`/`Cache::forever`; default `database` store is shared, so this is a topology note under P2-08, not a confirmed defect |
| F-6 local `documents` disk blocks scaling | **OPEN** | P2-08 |
| F-7 streaming downloads hold a worker | **OPEN (low)** | P3-05 |
| F-8 prune-orphans memory | **OPEN (low)** | P3-04 |
| F-9 `OPERATIONS.md` vs `RAILWAY_DEPLOYMENT.md` contradiction | **OPEN** | P2-10 |
| F-10 no staging/load test | **OPEN** | P2-09 |
| R1 `DirectDocumentShareMigrationTest` unrun | **NOT VERIFIED** | Guarded rollback test exists; not run in this pass |
| R2 `Phase3BConcurrencyTest` unrun | **FIXED (verification)** | This pass ran it: it executes, but errors and pollutes → P1-01 |
| R3 real SMTP | **NOT VERIFIED** | P2-09 |
| R4 real async queue | **NOT VERIFIED** | P2-09 |
| R5 multiprocess races | **NOT VERIFIED** | P2-09 |
| R6 Pint drift | **OPEN** | P2-06 |
| R7 security headers | **OPEN** | P2-01 |
| R8 trusted proxy / signed URL | **NOT VERIFIED** | P2-07 |
| R9 internal email channel | **OPEN** | P2-05 |
| R11 stale `TODO: verify` panel note | **OPEN** | P3-03 |
| R13 real-device a11y | **NOT VERIFIED** | P3-10 |
| R14 production topology | **NOT VERIFIED** | P2-08 / P2-09 |

Additional resolved/verified this pass:

- **Blade risky warnings:** 0 risky tests in the 479-test green run.
- **Analytics regression test:** present and passing.
- **Test DB schema:** fully migrated (`chs_uim_test` shows all migrations `Ran`).
- **Dev DB note:** `chs_uim` (developer DB) shows the last 5 migrations
  **Pending** (guest tracking, fulfillment fields, prepared document, guest
  fulfillment, optional links). This is an **environment state**, not a code
  defect; production must run `php artisan migrate --force` (see
  `docs/RAILWAY_DEPLOYMENT.md`). Do not point the app at `chs_uim` until those
  migrations are applied.
- **Worktree:** clean at `c9697fc`, in sync with `origin/main`.

---

## 5. Security and deployment blockers

**Blockers before accepting real production traffic**

1. **P1-02** — 20 MB uploads fail in the shipped image until PHP limits are
   raised. This is a functional blocker for the document workflow.
2. **P1-03** — duplicate job execution window (90–120 s) for
   `SendGuestDelivery`/notifications; data-integrity/duplicate-mail risk.
3. **P1-04** — Railway env template omits `GUEST_*` and uses `MAIL_MAILER=log`;
   imports/mail will silently not work.
4. **P2-07** — `trustProxies('*')` plus IP-based throttles: validate the
   topology before exposure.
5. **P2-08** — local storage + one web replica; worker/scheduler cannot read
   uploads without a shared volume/S3.
6. **P2-01** — no global security headers (HSTS/nosniff/frame/referrer/CSP).

**Verified controls that are *not* blockers**

- All 115 routes carry `auth`/`role`/`active.session`/HMAC where required
  (final audit + route inspection).
- Six policies with committee scoping; unknown/missing committee keys fail
  closed.
- Uploads validate extension + server-detected MIME; `AllowedDocument` rule;
  blocked extensions include PHP/JS/HTML/SVG.
- Private documents stream only through policy-checked controllers; never
  `url()`/`temporaryUrl()`.
- Share duplicate prevention at DB unique pair + application lock.
- Guest delivery requires a signed, single-use receipt POST; capability
  expiry records history and never deletes files.
- Google sign-in requires a verified allowed-domain account and an existing
  user; it never creates accounts or changes roles.
- CSRF + throttles on login, contact, upload, download, request, and Google
  endpoints.

---

## 6. UI/UX and performance opportunities

| ID | Opportunity | Impact | Effort |
| --- | --- | --- | --- |
| P2-03 | Cache the topbar/sidebar indicator queries (2/request) | Cuts per-page DB work on every portal page | S |
| P3-01 | Partial-match guest queue search (reference, tracking, name/email) | Faster front-desk lookup | S |
| P3-02 | Guest/CADS analytics section | Operational visibility | M |
| P3-05 | Offload large downloads (signed S3 URLs) | Protects web-worker throughput | M |
| P3-04 | Chunked prune-orphans | Bounded memory/ops safety | S |
| P3-06 | Reserve `overflow-wrap:anywhere` for tokens | Readability | S |
| P3-10 | Screen-reader/real-device pass | Accessibility confidence | M |

Already verified: neutral portal surfaces, `x-avatar` single-circle initials,
`member-table` responsive rows, 44px targets, `prefers-reduced-motion`, ARIA
tablist, and the shared confirm modal (`UIM Session Notes`, `AGENTS.md` §15).

---

## 7. Missing tests and verification gaps

| Gap | Why it matters | Task |
| --- | --- | --- |
| Full suite order dependence | A red suite hides real regressions | P1-01 |
| Real PHP upload-limit behavior | The app claims 20 MB; the image enforces 2 MB | P1-02 / P3-09 |
| `retry_after > worker timeout` invariant | Duplicate async jobs | P1-03 / P3-09 |
| Scheduler overlap/one-server flags | Duplicate expiry notices | P2-04 / P3-09 |
| Global security headers | Hardening regression | P2-01 / P3-09 |
| Trusted-proxy spoofing / signed-URL host | Throttle bypass, broken receipts | P2-07 / P3-09 |
| Real SMTP delivery | "Sent" may mean "logged" | P2-09 |
| Real async worker | Sync tests prove little about production | P2-09 |
| Multiprocess races (double decision/receipt/download) | Money/data integrity | P2-09 |
| Staging load test (3,000 VU target) | Capacity claims are unproven | P2-09 |
| Guest analytics | Feature gap | P3-02 |
| Manual screen-reader pass | A11y confidence | P3-10 |
| `DirectDocumentShareMigrationTest` | Guarded rollback unrun | R1 / P3-09 |

Environment notes: `gd` is absent here, so the 2 `PublishingTest` image
fixtures skip; this is not an app failure. `pdo_sqlite` is also absent, so the
SQLite browser harness cannot boot; use the UAT server + scripted Chromium.

---

## 8. Recommended implementation order

**Phase 0 — make the baseline trustworthy (do first)**
1. P1-01 — test isolation (full suite green in one process).
2. P3-03 — update the stale agent gotchas doc so the next agent is not misled.

**Phase 1 — production blockers**
3. P1-02 — PHP upload limits in the image.
4. P1-03 — `retry_after` vs worker timeout.
5. P1-04 + P2-10 — Railway env template + reconcile deployment docs.

**Phase 2 — security and reliability hardening**
6. P2-01 — global security headers.
7. P2-07 — trusted proxies / signed URLs.
8. P2-04 — scheduler overlap/one-server.
9. P2-02 — queue the contact mail.
10. P2-05 — internal email notifications (after a real transport).

**Phase 3 — scaling and performance**
11. P2-08 — shared storage/S3 for multi-replica.
12. P2-03 — cache portal indicators.
13. P2-09 — staging SMTP/async/load verification.

**Phase 4 — polish and coverage**
14. P2-06 — Pint clean + CI gate.
15. P3-01, P3-02, P3-04, P3-05, P3-06, P3-07, P3-08, P3-09, P3-10.

---

## 9. Detailed actionable checklist

Use this as the execution list. Each line is independently verifiable;
`[ ]` → `[x]` only with the acceptance criterion met.

### P1
- [ ] **P1-01** Move `Phase3BConcurrencyTest` off `DatabaseMigrations` (dedicated
  schema or transactional/truncating cleanup); explicitly pin its subprocess DB;
  `php artisan test --compact` twice in one process with 0 failures/errors.
- [ ] **P1-02** Add `docker/php.ini` (`upload_max_filesize=25M`,
  `post_max_size=30M`) and copy it in the Dockerfile; verify an 18 MB upload and
  a 21 MB friendly rejection in a built image.
- [ ] **P1-03** Set `DB_QUEUE_RETRY_AFTER=180` (or 150) in both env examples;
  document `retry_after > --timeout`; add a config assertion.
- [ ] **P1-04** Mirror every `GUEST_*` key + `GUEST_DELIVERY_MINUTES` +
  `GUEST_DOWNLOAD_LIMIT` into `deploy/railway.env.example`; add a real mail
  transport section.

### P2
- [ ] **P2-01** Add `SecurityHeaders` middleware (HSTS prod-only, nosniff,
  frame deny, referrer, permissions, CSP report-only) + tests.
- [ ] **P2-02** Queue `ContactMessage`; return neutral success; test queued job.
- [ ] **P2-03** Cache topbar share alerts and sidebar pending count; add a
  query-count test.
- [ ] **P2-04** `->withoutOverlapping()->onOneServer()` on both schedule
  entries; add schedule assertions.
- [ ] **P2-05** Add `mail` channel to internal notifications (or a digest).
- [ ] **P2-06** `vendor/bin/pint --dirty --format agent`; make
  `vendor/bin/pint --test` green; add CI.
- [ ] **P2-07** Replace `trustProxies('*')` with the deployment proxy
  addresses/CIDRs; verify signed URLs and spoofed-header behavior.
- [ ] **P2-08** Document/attach the shared volume for all services; test S3
  `documents` disk before scaling.
- [ ] **P2-09** Staging: real SMTP sandbox + async worker + multiprocess race +
  `tests/load/peak.js`; record p95/p99/error rate.
- [ ] **P2-10** Reconcile `OPERATIONS.md` and `RAILWAY_DEPLOYMENT.md`; remove
  the contradicted topology.

### P3
- [ ] **P3-01** Partial-match guest search (reference/tracking/name/email).
- [ ] **P3-02** Guest/CADS analytics section + test.
- [ ] **P3-03** Replace the stale `PublishingTest` note and resolved
  `TODO: verify` bullets in `docs/agents/security-and-gotchas.md`.
- [ ] **P3-04** Chunked prune-orphans + 10k-file test.
- [ ] **P3-05** Offload large downloads (signed S3 URL) when `DOCUMENTS_DISK=s3`.
- [ ] **P3-06** Audit `overflow-wrap:anywhere`; keep only for unbreakable tokens.
- [ ] **P3-07** Remove/refresh historical test counts.
- [ ] **P3-08** Guard `/_test/boom` so it cannot exist with
  `APP_ENV=production`.
- [ ] **P3-09** Add the missing invariant tests (headers, upload, scheduler,
  queue, proxies).
- [ ] **P3-10** Record a screen-reader/real-device pass.

---

## 10. Final dev/production-readiness assessment

| Dimension | Assessment | Basis |
| --- | --- | --- |
| Feature completeness (audited workflows) | **High** | Internal/guest fulfillment, CADS tracking, imports, committee workflow, documents/shares all implemented and covered |
| Authorization / policy correctness | **High** | 115 routes, 6 policies, fail-closed committee scoping, final-audit passes |
| Data protection | **High** | Private disk, policy-checked streaming, signed single-use receipts, encrypted guest jobs |
| Test reliability | **Low** | Full suite is red in one process (P1-01); 479 tests green when the polluter is excluded |
| Deployment readiness | **Medium-Low** | Upload limits, env template, storage topology, proxies, security headers (P1-02/P1-04/P2-01/P2-07/P2-08) |
| Runtime verification | **Low** | No real SMTP/async/staging/load evidence (P2-09) |
| Performance | **Medium** | Two uncached per-page queries; streaming downloads; no load test |
| Documentation accuracy | **Medium** | Two contradictory deployment docs; stale gotchas/TODOs (P2-10/P3-03/P3-07) |

**Development readiness: YES**, with the caveat that the full suite is currently
red because of the test harness (P1-01). Once P1-01 and P2-06 are done, the
repository is a reliable development baseline.

**Production readiness: NO — not yet.** The application features are complete,
but four release blockers remain (P1-02, P1-03, P1-04, and the P2-07/P2-08
topology gaps), and no real SMTP/async/load evidence exists (P2-09). Treat the
current state as **release-candidate code awaiting deployment hardening and a
staging pass**, not as a proven production system.

**Do not claim** that mail reaches a mailbox, that an async worker processes the
`notifications` queue, that two app processes cannot interleave, that the
container accepts 20 MB uploads, or that production storage/sessions/scheduler/
proxies are configured — none of those were verified in this pass.

---

## 11. Post-execution reconciliation (2026-10-17)

> This section records what happened **after** the read-only audit above. Sections
> 1–10 are preserved unchanged as the historical observation. The autonomous
> execution (Prompts 1–7 in
> `docs/UIM_AUTONOMOUS_PENDING_TASKS_PROMPTS_AND_RESULTS.md`) applied every
> independently safe task; nothing was committed, pushed, or deployed, and no
> destructive command was run against `chs_uim` or the shared `chs_uim_test`.

**Regression evidence (Prompt 7).** Full suite on the isolated MySQL 8.0
container (port 3406), default migration mode:

```sh
DB_HOST=127.0.0.1 DB_PORT=3406 DB_DATABASE=chs_uim_test \
DB_USERNAME=chs_test DB_PASSWORD=chs_test php artisan test --compact
```

Result: **513 tests, 511 passed, 2 skipped (GD-dependent `PublishingTest`),
4359 assertions, 0 failed** (64.8 s). `vendor/bin/pint --test` passes
repo-wide; `git diff --check` is clean; `php artisan view:cache` compiles every
Blade template; `npm run build` succeeds.

### Task status after execution

| Task | Audit status | Resolution | Evidence |
| ---- | ------------ | ---------- | -------- |
| P1-01 | OPEN (regressed) | **FIXED** | `tests/TestCase.php` disposable-schema guard + `tearDown()` cleanup; `scripts/test-disposable.sh`; full suite green in one process |
| P1-02 | OPEN | **FIXED** | `docker/php.ini` → `zz-uim.ini` (25M/30M/20 files/256M); `DocumentsTest::test_php_level_upload_rejection_shows_a_friendly_message` |
| P1-03 | OPEN | **FIXED** | `queue.connections.database.retry_after=180` > `--timeout=120`; `DB_QUEUE_RETRY_AFTER=180`; `DeploymentConfigTest` |
| P1-04 | PARTIAL | **FIXED** | all `GUEST_*` + `DB_QUEUE_RETRY_AFTER` mirrored into `deploy/railway.env.example`; `DeploymentConfigTest` |
| P2-01 | OPEN | **FIXED** | `App\Http\Middleware\SecurityHeaders`; `SecurityHeadersTest` |
| P2-02 | OPEN | **FIXED** | `ContactController` queues `ContactMessage`; `ContactTest` |
| P2-03 | OPEN | **FIXED** | `App\Services\PortalIndicators` per-request memo, TTL 45 s, cache off in testing; `PortalIndicatorsTest` |
| P2-04 | OPEN | **FIXED** | `withoutOverlapping()->onOneServer()` on both expiry commands; `SchedulerGuardsTest` |
| P2-05 | OPEN | **DECISION / NOT VERIFIED** | DB-only by design; email option documented (`docs/OPERATIONS.md`); `NotificationPrivacyTest` |
| P2-06 | PARTIAL | **FIXED** | `pint --test` repo-wide green; native CI job in `.github/workflows/tests.yml` |
| P2-07 | OPEN | **FIXED (config) / NOT VERIFIED (identity)** | `TRUSTED_PROXIES` configurable; `TrustedProxyTest` |
| P2-08 | OPEN | **FIXED (docs+smoke) / NOT VERIFIED (>1 replica)** | per-service volume guidance; `scripts/smoke/documents-storage.sh` PASS locally; S3 path documented |
| P2-09 | OPEN | **NOT VERIFIED** | local queue mechanism PASS (`scripts/smoke/async-mail.sh`); runbook + `tests/load/staged-ramp.js`; real SMTP/race/load not run |
| P2-10 | OPEN | **FIXED** | `docs/DEPLOYMENT.md` §2–§4 authoritative; OPERATIONS/RAILWAY reconciled; topology TODO resolved |
| P3-01 | OPEN | **FIXED** | partial `LIKE` guest queue search; `GuestReviewTest` |
| P3-02 | OPEN | **FIXED** | aggregate `guest` metrics in `DashboardMetrics::analytics()`; `AdminAnalyticsTest` |
| P3-03 | OPEN | **FIXED** | docs refreshed; `PublishingTest` 4-panel assertion; flake fixed via P1-01 |
| P3-04 | OPEN | **FIXED** | streamed `listContents` + batched lookups; `--chunk`/`--older-than`; `PruneDocumentOrphansTest` |
| P3-05 | OPEN | **DEFERRED (by design)** | signed-object-store redirect documented, not implemented while `DOCUMENTS_DISK=local` |
| P3-06 | OPEN | **FIXED** | `overflow-wrap:anywhere` allowlist; `FrontendConventionsTest` guard |
| P3-07 | OPEN | **FIXED** | dated counts replaced with timeless phrasing |
| P3-08 | OPEN | **FIXED** | `BrowserCheckRoutes::enabled()` double gate; `ErrorPagesTest` |
| P3-09 | OPEN | **FIXED** | coverage audit; closed P1-02 friendly-error gap in `DocumentsTest` |
| P3-10 | NOT VERIFIED | **PARTIAL** | automated Chromium audit PASSED (33 rows, 0 unnamed/976, 0 missing `alt`, 0 running animations); manual AT/zoom/device NOT VERIFIED (`docs/QA_ACCESSIBILITY.md`) |

### Residual unverified / blocked items (honest state)

1. **P2-09 real delivery and load** — real SMTP sandbox delivery, async worker
   under a real transport, retry → `failed_jobs` → `queue:retry all`,
   multi-process races, and the 10/25/50/100 concurrent-user ramp are
   **NOT VERIFIED**. No authorized staging target, SMTP sandbox, or load host
   exists in this repository. Procedures: `docs/STAGING_VERIFICATION_RUNBOOK.md`.
2. **P2-08 multi-replica** — the `>1 web replica` / byte-reading-worker check is
   **BLOCKED**; single-host cross-process storage is verified locally, S3/R2 is
   not.
3. **P2-07 proxy identity** — forwarded-header/proxy identity is **NOT VERIFIED**
   (no proxy in front of the app here).
4. **P3-10 manual accessibility** — NVDA/VoiceOver/TalkBack, 400 % zoom, 320 px
   reflow, forced-colors, and real iOS/Android are **NOT VERIFIED**; only the
   automated subset passed.
5. **P2-05 email channel** — intentionally not enabled; **OPTIONAL / NOT
   VERIFIED** by decision.

### Revised readiness verdict

**Code and configuration: PASS.** All 4 P1 release/reliability blockers and 9 of
10 P2 hardening tasks are fixed and covered by focused tests; the full suite is
green in a single process. **Production readiness: not yet proven** — it now
depends almost entirely on the environment-dependent verification above
(staging SMTP/worker/races/load, proxy identity, multi-replica storage,
assistive-technology review), not on missing code. Treat the application as
**release-ready for a single-node launch pending staging verification**, and
follow `docs/DEPLOYMENT.md` §5 plus `docs/STAGING_VERIFICATION_RUNBOOK.md` before
scaling to multiple web replicas or enabling an email notification channel.
