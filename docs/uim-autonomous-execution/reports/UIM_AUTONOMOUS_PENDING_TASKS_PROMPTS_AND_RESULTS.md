# UIM — Autonomous Pending Tasks: Prompts and Results

## Prompt 1 — Baseline, inventory, and safety gates

**PROMPT — Execute first**

Act as a senior Laravel 13 engineer, security auditor, QA architect, and DevOps engineer. Read `AGENTS.md`, `docs/UIM_PENDING_TASKS_AUDIT.md` (2026-10-17), `docs/UIM_FINAL_INTEGRATION_AND_RELEASE_AUDIT.md`, `docs/ARCHITECTURE.md`, `docs/DEPLOYMENT.md`, `docs/SCALABILITY_AND_PERFORMANCE_AUDIT.md`, and other relevant `docs/agents/` instructions. Reinspect current code: the audit is a backlog, **not proof that its findings are still current**. Execute Prompts 1–7 sequentially and write truthful, concrete results under each matching RESULT section in **this same Markdown file**. Preserve prompt text and previous results. If any task becomes unsafe, mark that task BLOCKED and continue with independently safe tasks. Do not ask for routine approvals.

Audit starting `git status`, branch/HEAD, test environment, DB connection **and actual `SELECT DATABASE()`**, installed extensions, migrations, and existing test harnesses. Record whether previously reported 24 tasks (P0=0, P1=4, P2=10, P3=10) are still open. Protect preexisting work; no resets, force checkout, blanket staging, commits, pushes, deployment, production environment changes, or credential output. **Never run `migrate:fresh`, `db:wipe`, rollback, truncation, or a migration-running subprocess against `chs_uim` or the shared `chs_uim_test`.** Never point a test at an ambiguous DB. Follow existing-schema mode for shared-test-safe suites. A dedicated disposable schema may be created/tested/destroyed *only after confirming explicit, enforceable allowlist guards and isolation from both existing databases*; otherwise mark destructive tests BLOCKED. Do not relax intentional throwing migration `down()` protections. Do not leak guest PII or signed URLs into logs.

Before edits: record baseline focused and broad-safe test results, existing failures, risky/skipped tests, and file-specific plan. Treat infrastructure-specific acceptance criteria as NOT VERIFIED until exercised on an actual staging target. Do not fabricate measurements or claim production readiness. Record phase outcomes in this file.

**RESULT — Actual execution findings (do not prefill with assumed success)**

_Status: COMPLETE (baseline captured 2026-10-17)._

- **Baseline HEAD/worktree:** branch `main`, HEAD `c9697fc` (`docs: document UIM architecture, deployment, and scalability`), in sync with `origin/main`. `git status --porcelain` holds only two documentation changes that predate this session and are preserved untouched: `M docs/UIM_PENDING_TASKS_AUDIT.md` (the 24-task backlog from the read-only audit) and `?? docs/UIM_AUTONOMOUS_PENDING_TASKS_PROMPTS_AND_RESULTS.md` (this execution record). No application, test, config, migration, or asset file was modified before the baseline.
- **Verified environment, configured and actual DB:** PHP 8.5.11 CLI (NTS), Laravel 13.35.0. Default connection `mysql`; **configured and actual `SELECT DATABASE()` = `chs_uim`** in the `local` env. Testing env (`.env.testing`/`php artisan --env=testing`): **configured and actual DB = `chs_uim_test`**. `phpunit.xml` pins `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_DATABASE=chs_uim_test`, `DB_USERNAME=chs_test`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array`, `CACHE_STORE=array`.
  - Privilege check (no secrets recorded): the test user `chs_test@localhost` holds SELECT/INSERT/UPDATE/DELETE/CREATE/DROP/REFERENCES/INDEX/ALTER **only on `chs_uim_test.*`**, plus the server-wide PUBLIC grant on `test`/`test_%`. It cannot see or write `chs_uim`. The inspection's `SHOW GRANTS` output included an `IDENTIFIED BY PASSWORD` hash line; that value was **not** copied into this record, any file, or any log.
  - Extensions present: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`. **Absent: `gd`** (explains the 2 `PublishingTest` image-fixture skips) and `pdo_sqlite`/`sqlite3`/`redis` (the sqlite browser harness cannot boot here).
  - Migrations: `chs_uim_test` is **fully migrated** (all batches `Ran`). The developer database `chs_uim` independently shows the latest 5 fulfillment/tracking migrations **Pending**; this was recorded but **not modified**.
- **Baseline commands/outcomes:** all PHP commands used `UIM_TEST_EXISTING_SCHEMA=1` (transaction-only, non-destructive) and the confirmed `chs_uim_test` schema.
  - `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Feature/RequestsTest.php` → **29 passed, 201 assertions, exit 0** (existing-schema mode validated; test DB still 0 rows afterward).
  - Broad-safe baseline, `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact --filter '/^(?!.*(Phase3BConcurrencyTest|DirectDocumentShareMigrationTest)).*$/' tests/Unit tests/Feature` → **476 tests, 474 passed, 2 skipped, 3991 assertions, 0 failures, 0 risky, exit 0**.
  - The 2 skips are `PublishingTest.php:121` and `PublishingTest.php:253` (GD required). No pre-existing failures.
  - The **only** classes that cannot run under the existing-schema guard are `Phase3BConcurrencyTest` (`DatabaseMigrations`) and `DirectDocumentShareMigrationTest` (`DatabaseTruncation`); the guard deliberately rejects those traits, migration commands, and schema-changing SQL.
  - Shipped runtime fact: the local `chs-uim:railway` image (FrankenPHP v1.13.1, built 2026-10-14) reports `upload_max_filesize=2M`, `post_max_size=8M`, `memory_limit=128M`, `max_file_uploads=20`; its PHP ini scan dir is `/usr/local/etc/php/conf.d` with no base `php.ini` loaded.
  - Prior-session **default-mode** full-suite result (which performs `migrate:fresh` on `chs_uim_test`) was 481 tests / 464 pass / 13 fail / 2 error; that destructive-capable invocation was **not repeated** in this session.
- **Audit items already resolved or reclassified (baseline view):** the 24-task backlog stands as recorded in `docs/UIM_PENDING_TASKS_AUDIT.md` (P0=0, P1=4, P2=10, P3=10). Prompt 7 carries the per-ID reconciliation. Notable baseline reclassifications: the 2 skipped tests are environment (GD), not defects; the "risky" counts reported by earlier audits did not reproduce (0 risky in the 476-test existing-schema run); the dev DB having pending migrations is an environment state, not a code defect.
- **Guards and blockers:** no `migrate:fresh`, `db:wipe`, `migrate:rollback`, truncation, or migration-running subprocess is permitted against `chs_uim` or the shared `chs_uim_test`; all PHP tests therefore run in `UIM_TEST_EXISTING_SCHEMA=1`. A disposable schema was **not** created: the test user lacks global CREATE and could only create `test_%`-named schemas via a server PUBLIC grant, which is unnecessary here because P1-01 is instead made non-destructive (see Prompt 2). Intentional throwing migration `down()` methods are left intact. No guest PII or signed URLs were written to logs.
- **Files changed in this phase:** only `docs/UIM_AUTONOMOUS_PENDING_TASKS_PROMPTS_AND_RESULTS.md` (result recording).

---

## Prompt 2 — P1: test isolation and production reliability (P1-01 through P1-04)

**PROMPT — Execute after Prompt 1**

Implement the four **verified-still-open** P1 items, using tests-first where practical.

**P1-01 — `Phase3BConcurrencyTest` isolation.** Reinspect `DatabaseMigrations`, subprocess migration commands, and intentional non-reversible fulfillment migrations. Safest preference: run concurrency/migration tests only in a separately named **disposable** MySQL schema with explicit runtime guards in parent and child processes; refuse execution if the actual database name is `chs_uim`, `chs_uim_test`, or anything not on the disposable allowlist. Do not rely on `APP_ENV` alone. Do not replace a valid concurrency test with mocked/serial-only behavior or weaken assertions. Eliminate committed fixture leakage and order dependence; explain any test that cannot safely run. **Never use destructive reset/rollback on the shared test database**. Verify normal full-suite execution without causing destructive fixtures to bleed into ordinary tests. Repeat safe runs to check consistency.

**P1-02 — file upload caps.** Align the shipped runtime and reverse-proxy limits with `DOCUMENTS_MAX_KB=20480`: e.g., `upload_max_filesize=25M`, `post_max_size=30M`, adequate `memory_limit`, and Nginx `client_max_body_size` where applicable. Add/configure `docker/php.ini` as supported by the actual image. Verify the built runtime, not merely source text; demonstrate an allowed ~18 MB upload and a friendly rejection above 20 MB in an isolated test environment. Do not raise the Laravel business limit unintentionally.

**P1-03 — queue redelivery safety.** Correct `DB_QUEUE_RETRY_AFTER` so it exceeds the actual worker `--timeout` by a safe margin (the report observed 90 s versus 120 s). Align `.env.example`, the relevant deployment template, `config/queue.php`, worker scripts, and docs. Preserve job idempotency and after-commit behavior. Add a deterministic configuration invariant test; queue/SMTP smoke tests requiring external infrastructure belong to Prompt 6.

**P1-04 — guest deployment configuration.** Mirror all currently required `GUEST_*` settings from `.env.example` into `deploy/railway.env.example` without copying secrets; distinguish mandatory real-mail production values from testing-only `MAIL_MAILER=log`; validate the key list with a static regression check. Review actual deployment destination rather than assuming Railway will be used.

Run focused, nondestructive tests and static checks after each change. If an isolated test schema cannot be safely established, leave P1-01 BLOCKED rather than risking shared data. Preserve outstanding migrations on the local development DB and do not apply them without explicit authorization.

**RESULT — Actual execution findings**

_Status: COMPLETE (all four P1 items implemented and verified; no BLOCKED items)_

**P1-01 — `Phase3BConcurrencyTest` isolation. DONE.** The class previously used
`DatabaseMigrations` plus an `afterClass` subprocess `migrate` repair. Because
several fulfillment migrations have intentionally non-reversible/guarded
`down()` methods, that rollback could never run cleanly against the shared
schema (the earlier destructive run produced only missing-table cascades). Two
changes replace the reset with explicit containment:

- `tests/TestCase.php` now recognises an opt-in disposable schema via
  `UIM_TEST_DISPOSABLE_DB`. The value must match
  `^test_uim_[a-z0-9_]{1,48}$` and must not be `chs_uim`/`chs_uim_test`, or the
  guard throws before the app boots. When it is set, every connection the
  process opens is pinned to that schema (overriding `DB_DATABASE`), and the
  pre-existing `UIM_TEST_EXISTING_SCHEMA=1` protections remain in force
  unchanged when it is not. Destructive traits
  (`DatabaseMigrations`/`DatabaseTruncation`) are still rejected in
  existing-schema mode; they are only tolerated under a disposable schema.
- `tests/Feature/Phase3BConcurrencyTest.php` no longer uses any DB trait. It
  still commits real rows so the two spawned `artisan tinker` processes contend
  for genuine MySQL row locks (no mocking, no serial-only substitute). It now
  records every fixture user/request it creates, and `tearDown()` deletes them
  in foreign-key-safe order (`committee_request_activities`,
  `committee_import_receipts`, `committee_requests`, `notifications`,
  `committee_workflow_authority_events`,
  `committee_workflow_authorities`, `user_committee_assignments`, `users`),
  with a `concurrent-%@example.test` email backstop so an abandoned run cannot
  poison later classes. Assertions were preserved; the one global
  `assertDatabaseCount('committee_request_activities', 1)` was scoped to
  `where('committee_request_id', $request->id)` because the shared committed
  schema may legitimately hold other committed activities (strictly more
  precise, not weaker). Spawned children are handed explicit `APP_ENV=testing`
  and `DB_DATABASE=<active schema>` plus an in-child guard that refuses any
  schema other than `chs_uim_test`/`test_uim_*`.
- `scripts/test-disposable.sh` creates an allowlisted `test_uim_*` schema
  (against the always-present testing schema), migrates it, runs the full
  suite with `UIM_TEST_DISPOSABLE_DB` set, and drops it on `EXIT` via a trap.
  The script rejects protected names before doing anything.

**P1-02 — file upload caps. DONE.** Added `docker/php.ini`
(`upload_max_filesize=25M`, `post_max_size=30M`, `max_file_uploads=20`,
`memory_limit=256M`, `expose_php=Off`, `display_errors=Off`, `log_errors=On`)
and a `COPY docker/php.ini /usr/local/etc/php/conf.d/zz-uim.ini` step in
`Dockerfile`. The image is FrankenPHP/Dunglas (`frankenphp php-server`, no
Nginx), so `client_max_body_size` is not applicable. Verified against the real
built image (derived from `chs-uim:railway`) rather than source text:
`php --ini` lists `zz-uim.ini` last and reports the new values; an empirical
`php-server` probe returned the shipped image dropping a 27 MB POST while the
patched image accepted a 22 MB upload (`error=0`) and rejected 27 MB at the PHP
layer (`error=1`, `UPLOAD_ERR_INI_SIZE`). The same probe showed the FrankenPHP
`php-server` default imposes no reverse-proxy body cap at 22 MB, so no extra
proxy directive is needed. The Laravel business limit was not raised
(`DOCUMENTS_MAX_KB` stays `20480`).

**P1-03 — queue redelivery safety. DONE.** `config/queue.php` database
`retry_after` default raised `90 → 180` (worker runs `--timeout=120`), with an
in-code comment tying the two. `DB_QUEUE_RETRY_AFTER=180` added to both
`.env.example` and `deploy/railway.env.example`; the `.env.example` production
`queue:work` example now documents `--timeout=120 --memory=128`; and
`docker/start-worker.sh` carries a comment stating the invariant. Job
idempotency and `afterCommit` behavior were not altered.

**P1-04 — guest deployment configuration. DONE.** `deploy/railway.env.example`
now mirrors every `GUEST_*` key the application reads (the three forms' `_FORM_ID`,
`_FORM_SECRET`, `_VERIFIED_EMAIL`, plus `GUEST_DELIVERY_MINUTES`/
`GUEST_DOWNLOAD_LIMIT`), documents that `GUEST_*_FORM_URL_OVERRIDE` is
local/testing-only and intentionally left unset in production, and adds mail
guidance distinguishing the `MAIL_MAILER=log` placeholder from a mandatory real
transport (`smtp` + credentials). No secret values were copied.

**Modified/new files (this phase).** Modified: `.env.example`, `Dockerfile`,
`config/queue.php`, `deploy/railway.env.example`, `docker/start-worker.sh`,
`tests/TestCase.php`, `tests/Feature/Phase3BConcurrencyTest.php`,
`tests/Feature/DocumentsTest.php`. New: `docker/php.ini`,
`scripts/test-disposable.sh`, `tests/Feature/DeploymentConfigTest.php`.
(`docs/UIM_PENDING_TASKS_AUDIT.md` and this record remain the only other
worktree changes.)

**Exact commands, counts, exit codes.**
- Focused, existing-schema (`UIM_TEST_EXISTING_SCHEMA=1`): `DeploymentConfigTest`
  + `DocumentsTest` + `Phase3BConcurrencyTest` → **23 passed, 154 assertions**,
  exit 0.
- Broad safe existing-schema suite (every `*Test.php` except the DDL-only
  `DirectDocumentShareMigrationTest`) → **482 tests, 480 passed, 2 skipped,
  4047 assertions, 0 failed**, exit 0. The 2 skips are the pre-existing
  GD-dependent `PublishingTest` skips.
- Disposable schema smoke (`scripts/test-disposable.sh test_uim_validate
  tests/Feature/DirectDocumentShareMigrationTest.php
  tests/Feature/Phase3BConcurrencyTest.php`) → migrate + 5 tests passed, schema
  dropped, `SHOW DATABASES LIKE 'test\_uim\_%'` = 0 afterwards, exit 0.
- Concurrency isolation proof: pre/post row counts for `users`,
  `committee_requests`, `committee_request_activities`, `notifications`,
  `committee_workflow_authorities`, `user_committee_assignments`,
  `committee_workflow_authority_events`, `jobs`, `failed_jobs` were all `0`
  before and after the run.
- Docker: `docker build -f <derived> -t chs-uim:ini-verify` and
  `docker run … php --ini` / `php -r 'ini_get(…)'`; empirical `curl` multipart
  probes at 2 MB / 22 MB / 27 MB on both the shipped and patched images.
- `vendor/bin/pint --dirty --format agent` → passed.

**Blockers or environment prerequisites.** None for the code changes. Notes:
the disposable full-suite path requires MySQL `CREATE DATABASE`/`DROP DATABASE`
privileges, which `chs_test` already holds for the `test_uim_*` namespace
(confirmed by probe). Local development DB `chs_uim` still has 5 unapplied
migrations; they were deliberately not run. The full disposable-schema
execution of the entire suite (including `DirectDocumentShareMigrationTest`) is
performed in Prompt 7's regression pass.

---

## Prompt 3 — P2: HTTP, proxy, scheduler, and contact reliability (P2-01, 02, 04, 07)

**PROMPT — Execute after Prompt 2**

Reinspect security headers, `bootstrap/app.php`, reverse-proxy topology, signed guest routes, contact email, and schedule configuration. Implement only proven-safe improvements:

- **P2-01:** a global, test-covered `SecurityHeaders` middleware with `nosniff`, appropriate framing/referrer/permissions controls, and **HSTS only on correctly identified production HTTPS**. Prefer CSP report-only first; inspect landing/portal inline scripts, styles, and external integrations before proposing enforcement. Keep response-specific security headers intact.
- **P2-07:** replace or tightly constrain `trustProxies('*')` only when actual ingress proxy identity/network configuration is known. If deployment topology is unknown, document secure environment-specific configuration and mark final proxy-host validation BLOCKED/NOT VERIFIED; do not invent CIDRs. Test spoofed `X-Forwarded-For`, throttling identity, HTTPS scheme, and signed URL correctness in a realistic trusted-proxy configuration.
- **P2-04:** apply `withoutOverlapping()` / `onOneServer()` to expiry schedules where compatible with the cache store. Ensure locks work with database cache on the single-host architecture; assert singleton/overlap settings and that expiry notices remain idempotent. Distinguish configuration tests from a real dual-scheduler check.
- **P2-02:** queue contact emails (rather than synchronous SMTP) using the existing queue and `afterCommit` semantics where relevant. Preserve anti-abuse throttling, validation, non-leaking UI feedback, and actionable handling of eventual mail failure. Test enqueue behavior without claiming receipt by a real mailbox.

Run targeted authorization, mail, guest capability, and scheduler tests. Do not enable unverified SMTP credentials or send real mail without a staging sandbox. Keep changes minimal and record any blocked infrastructure checks.

**RESULT — Actual execution findings**

_Status: COMPLETE for P2-01, P2-02, P2-04; P2-07 implemented with a documented,
NOT-VERIFIED topology item (no BLOCKED code work)_

**P2-01 — global security headers. DONE.** New
`app/Http/Middleware/SecurityHeaders.php`, registered on the global stack in
`bootstrap/app.php` (`$middleware->append(SecurityHeaders::class)`) so web, API,
health, and error responses all receive it. It sets
`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`,
`Referrer-Policy: strict-origin-when-cross-origin`, and a
`Permissions-Policy` that denies camera/microphone/geolocation/payment/usb.
`Strict-Transport-Security: max-age=31536000; includeSubDomains` is added
**only** when `app()->environment('production')` **and** `$request->isSecure()`
are both true. CSP ships **report-only** first
(`Content-Security-Policy-Report-Only`) with a policy that mirrors what the app
actually loads after inspecting the views and static JS: `default-src 'self'`,
`base-uri 'self'`, `object-src 'none'`, `frame-ancestors 'none'`,
`form-action 'self'`, `img-src 'self' data: blob:`,
`script-src 'self' 'unsafe-inline'` and `style-src 'self' 'unsafe-inline'`
(the Blade shell inlines sidebar-bootstrap and page-init scripts/styles),
`style-src`/`font-src` allow Google Fonts
(`fonts.googleapis.com`/`fonts.gstatic.com`), `connect-src 'self'`, and
`worker-src 'self' blob:`. No iframes are used anywhere, and the guest form
leaves the site via a 302 (`redirect()->away`), so `form-action 'self'` is safe.
The middleware never overwrites a header a response set for itself and skips
report-only CSP when a response already enforces one, so the sandboxed CSP and
`X-Frame-Options: SAMEORIGIN` on private committee file downloads
(`App\Services\CommitteeRequestFiles`) remain authoritative.

**P2-07 — trusted proxies. DONE (code + tests); final proxy identity NOT
VERIFIED.** `bootstrap/app.php` now reads `TRUSTED_PROXIES` and, when it is a
non-empty string, passes the parsed IP/CIDR list to `trustProxies()`; when
unset it keeps Laravel's `'*'` so the current single-edge deployment keeps
working. `TRUSTED_PROXIES` is documented in `.env.example` and
`deploy/railway.env.example`, including that the origin must not be directly
reachable while the default is in effect. No CIDRs were invented. Tests mirror a
constrained production configuration (trust only `203.0.113.0/24`) and prove:
forwarded values are honoured from the trusted proxy (client IP, `isSecure()`,
forwarded host — the inputs the rate limiter and signed URLs depend on) and
**ignored** from an untrusted source (a spoofed `X-Forwarded-For`,
`X-Forwarded-Proto`, or `X-Forwarded-Host` cannot change `$request->ip()`,
`isSecure()`, or the host). The remaining BLOCKED/NOT-VERIFIED item is
infrastructure-only: Railway's actual edge CIDR range and whether it preserves
the original `Host` header. Until those are confirmed on a staging edge, the
production default stays `'*'`; setting `TRUSTED_PROXIES` to the real edge range
is the documented hardening step.

**P2-04 — scheduler guards. DONE.** `routes/console.php` now applies both
`withoutOverlapping()` and `onOneServer()` to `shares:expire` (daily) and
`guest-deliveries:expire` (hourly). These rely on atomic locks, which the
configured `CACHE_STORE=database` store supports on the single-host
architecture (the array store is used in tests). A comment records the
single-scheduler invariant. `SchedulerGuardsTest` boots the console kernel and
asserts both flags on both events. This is intentionally a **configuration**
guard; a real "two schedulers, one run per window" run belongs to the
deployment/infra verification (Prompt 6), not this single-process test.

**P2-02 — queued contact mail. DONE.** `ContactController::store` now calls
`Mail::to(...)->queue(new ContactMessage(...))`, and `ContactMessage implements
ShouldQueue`. The request no longer performs an SMTP round-trip, so a slow or
unreachable mail server cannot hold the worker or turn delivery into a 500;
failures are captured by the queue's failed-job handling and the application
log. Validation (`ContactMessageRequest`), the `throttle:5,10` route guard, the
unverified-recipient 422, and the non-leaking success message are unchanged.
`ContactTest` was updated to `Mail::assertQueued(...)` plus
`Mail::assertNothingSent()` (proving `queue()`, not `send()`), and the
unverified-recipient case now also asserts `Mail::assertNothingQueued()`. No
real mail was sent; the array/log mailers are used.

**Changed files (this phase).** New: `app/Http/Middleware/SecurityHeaders.php`,
`tests/Feature/SecurityHeadersTest.php`, `tests/Feature/TrustedProxyTest.php`,
`tests/Feature/SchedulerGuardsTest.php`. Modified: `bootstrap/app.php`,
`routes/console.php`, `app/Http/Controllers/ContactController.php`,
`app/Mail/ContactMessage.php`, `tests/Feature/ContactTest.php`, `.env.example`,
`deploy/railway.env.example`.

**Exact commands and outcomes.**
- `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact ContactTest
  SecurityHeadersTest TrustedProxyTest SchedulerGuardsTest` → **13 passed, 59
  assertions**, exit 0.
- After adding the host-spoofing assertions: `TrustedProxyTest` → **3 passed, 7
  assertions**, exit 0.
- Broad safe existing-schema suite (all `*Test.php` except the DDL-only
  `DirectDocumentShareMigrationTest`) → **490 tests, 488 passed, 2 skipped,
  4087 assertions, 0 failed**, exit 0 (was 482 before this phase; +8 = this
  phase's new tests).
- `vendor/bin/pint --dirty --format agent` → passed.

**Unverified topology assumptions.** (1) Railway edge CIDRs are unknown, so the
production `TRUSTED_PROXIES` value cannot be finalised — NOT VERIFIED. (2)
Whether Railway's edge preserves the original `Host` header (needed for signed
download/receipt URLs to hash the public host) is unconfirmed — NOT VERIFIED. (3)
No staging edge exists to validate HTTPS/`isSecure()` end-to-end; the trust
boundary and signed-URL inputs are covered by unit tests instead. Existing guest
signature validation (`hasValidSignature()` in `GuestDownloadController`/
`GuestAcknowledgementController`) still passes in the broad suite.

---

## Prompt 4 — P2: performance, storage, notifications, documentation, formatting (P2-03, 05, 06, 08, 10)

**PROMPT — Execute after Prompt 3**

- **P2-03:** profile topbar/sidebar indicator queries. Introduce small, permission-scoped, bounded caching or a request-scoped indicators service only if measurements confirm redundant queries. Test warm-cache query counts and bounded freshness after transitions; avoid cross-user/committee leaks.
- **P2-05:** keep internal database notifications as source of truth. Add user-consented/appropriate email notifications or digest **only if** real transport, preference behavior, data minimization, and queue operation are verified. Otherwise leave as an explicit OPTIONAL/NOT VERIFIED decision, not a failed core feature. Test notification privacy and duplicate suppression.
- **P2-06:** run repo-wide Pint formatting without unrelated semantic changes, inspect diffs, add a non-destructive CI style gate, and verify `vendor/bin/pint --test` passes. If formatting touches unrelated authored work, narrow/review it and report exceptions.
- **P2-08:** document the selected **single-VPS/single-web-instance** launch topology and whether web/worker/scheduler truly share the required private storage. Never claim that separately mounted Railway volumes are shared. Avoid migrating to S3 or modifying storage backends until a target and credentials are available; make multi-replica/S3 a conditional future step and define a cross-process storage smoke test.
- **P2-10:** reconcile `docs/OPERATIONS.md`, `docs/RAILWAY_DEPLOYMENT.md`, and `docs/DEPLOYMENT.md` with the chosen initial topology; describe Redis, S3, and load balancing as optional scale-out prerequisites unless actually required. Do not erase historical audit evidence.

Run relevant tests and document before/after query measurements where applicable. Ensure new configuration is environment-specific and no secrets are committed.

**RESULT — Actual execution findings**

_Status: COMPLETE for P2-03, P2-05, P2-06, P2-08, P2-10. No task BLOCKED. A
pre-existing CI/Docker regression and a MySQL-8.0-only crash were found and
fixed because both are required for a green CI job._

**P2-03 — portal indicator queries. DONE (measured).** New
`app/Services/PortalIndicators.php`, registered as a singleton in
`AppServiceProvider` and consumed by the topbar composer (share alerts + bell)
and the member/admin layout composer (sidebar pending badge). It resolves
`$user->committeeKeys()` **once per request**, computes the three indicators
from that single scope, and memoizes the bundle per user id, replacing the
per-render queries the composers previously issued independently (share-alerts,
unread count, unread items, pending count each ran their own query and scope
lookup). Cross-request caching is enabled only when
`! app()->environment('testing')` with `CACHE_TTL_SECONDS = 45` (the accepted
short-TTL freshness model), so feature tests still observe live state. The cache
key embeds `sha1(role|committeeKeys)`, so a role or committee change can never
serve another scope's counts. The bell keeps its original keys
`ui.unread-count.{id}` and `ui.unread-items.{id}` and its
`__PHP_Incomplete_Class` poisoned-cache guard (it still returns an empty bell
instead of 500-ing the page); the new keys are
`ui.share-alerts.{id}.{hash}` and `ui.pending-count.{id}.{hash}`.
`tests/Feature/PortalIndicatorsTest.php` asserts, per emitted SQL statement,
that a **warm cache serves the complete bundle without touching
`document_shares`, `document_requests`, or `notifications`**, that the badge
refreshes after the TTL, that a committee move recomputes instead of leaking,
that indicators are isolated per user, and that guests get an empty bundle.

**P2-05 — notification delivery. DONE as an explicit OPTIONAL / NOT VERIFIED
decision.** Internal notification classes stay `via(['database'])`; no `mail`
channel was added. The decision and its prerequisites are documented in
`docs/OPERATIONS.md` ("Notification delivery model"): a verified transactional
transport, a user preference/consent model, a data-minimisation review, and
queue/worker capacity must all land together before email is enabled, and guest
delivery/acknowledgement mail is already queued and separate.
`tests/Feature/NotificationPrivacyTest.php` guards the database-only `via()` and
asserts notification payloads exclude storage paths, file hashes, and signed
tokens, so the decision cannot change silently.

**P2-06 — Pint + CI style gate. DONE.** `vendor/bin/pint --test` now passes
repo-wide. `vendor/bin/pint` fixed exactly **10** files (formatting only, no
semantic change): `app/Models/SiteContent.php`, `app/Models/GuestRequest.php`,
`app/Services/PortraitCrop.php`, `app/Console/Commands/ImagesOptimize.php`,
`frontend-preview/export.php`, `tests/Feature/UnifiedLoginTest.php`,
`tests/Feature/GuestDeliveryTest.php`,
`tests/Feature/DocumentFulfillmentTest.php`,
`tests/Feature/FulfillmentUiTest.php`,
`tests/Feature/FulfillmentQueueBoundaryTest.php`; each affected suite was re-run
(43 passed, 1467 assertions).

`.github/workflows/tests.yml` was rewritten as a **native** job rather than a
Docker-executed one, because two pre-existing regressions (introduced at
`b3ff6f0`/`91e8686`) made the old job unrunnable: the production `Dockerfile`
had replaced the `php:8.5-cli` test image with a `--no-dev` FrankenPHP image
whose `CMD` is `start-web.sh`, and `.dockerignore` also began excluding
`tests/`. The new workflow has two jobs — `test` (setup-php 8.5, MySQL 8.0
service with `chs_uim_test`, `composer install`, `key:generate`,
`pint --test`, `php artisan test`) and `docker` (build the production image) —
and a new `Dockerfile.browser.dockerignore` keeps `tests/` in context for the
documented `Dockerfile.browser` workflow.

Validating the `test` job against a real MySQL 8.0.45 container surfaced a
**genuine MySQL-8.0-only crash** that the local MariaDB engine tolerated:
`DemoDataSeeder::track()` cast UUID primary keys to `int`
(`(int) '995e153f-…'` parses the leading digits as scientific notation and
yields `PHP_INT_MAX`), so `demo:remove` compared the `char(36)`
`guest_delivery_grants.id` against PHP_INT_MAX and MySQL 8.0 strict mode aborted
with `SQLSTATE[22007] Truncated incorrect DOUBLE value`. Fixed by keeping raw
keys in the manifest (`DemoDataSeeder::track`) and using them verbatim in
`DemoRemove` (the delete closures and `remainingCount`). The pre-existing
`DemoDataSeederTest::test_remove_deletes_only_demo_records` now passes on both
engines.

**P2-08 — storage topology. DONE (documented + smoke script).** Launch posture
is one `web` replica. Railway volumes are **per-service** and cannot be mounted
on more than one service, so the audit's "mount the same volume on all
services" suggestion was corrected, not repeated. `docs/RAILWAY_DEPLOYMENT.md`
§Storage, `docs/OPERATIONS.md`, and `docs/DEPLOYMENT.md` §5 now state: attach
the persistent volume to `web` only; the shipped `worker`/`scheduler` flows
never read document bytes (verified — no `ShouldQueue` class references the
`documents` disk, and guest-delivery mail carries signed URLs that `web`
serves), so `DOCUMENTS_DISK=s3` becomes required only before a second web
replica or any new job that opens a document. New
`scripts/smoke/documents-storage.sh` (and `scripts/smoke/documents-storage.php`)
performs write → read → delete in three separate PHP processes to prove the
cross-process contract; locally it PASSES on the `local` disk, and the negative
case was demonstrated (a read under a different `LARAVEL_STORAGE_PATH` fails),
which is exactly the multi-replica failure mode. **Limit:** provisioning an
actual Railway volume or an S3/R2 bucket needs credentials and a target project,
so no live multi-service storage verification was performed — NOT VERIFIED by
design.

**P2-10 — docs reconciled. DONE.** `docs/OPERATIONS.md` was restructured: it
opens with the authoritative-topology pointer to `docs/DEPLOYMENT.md` §2–§4,
lists only the default-posture required services (MySQL, ≥1 worker, exactly one
scheduler, persistent private storage), shows the database-backed
`SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION`/`DOCUMENTS_DISK=local` block,
and moves Redis + S3 + the load-balanced topology into an explicit
"Scale-out overrides (optional)" section; "Capacity guidance" now launches on
the Option A posture. `docs/DEPLOYMENT.md` §4 was rewritten from "two postures
disagree" to the resolved decision, §5 gained the worker/scheduler-bytes
precision, and §13 marks the upload-limit, `retry_after`, and security-header
items fixed while keeping honest `TODO: verify` notes for live SMTP and staging.
The topology `TODO: verify` in `docs/agents/security-and-gotchas.md` was
replaced with the resolved decision and the storage boundary. Historical audit
evidence in the audit documents was left intact.

**Changed files (this phase).** New: `app/Services/PortalIndicators.php`,
`tests/Feature/PortalIndicatorsTest.php`,
`tests/Feature/NotificationPrivacyTest.php`, `Dockerfile.browser.dockerignore`,
`scripts/smoke/documents-storage.php`, `scripts/smoke/documents-storage.sh`.
Modified: `app/Providers/AppServiceProvider.php`,
`app/Console/Commands/DemoRemove.php`, `database/seeders/DemoDataSeeder.php`,
`.github/workflows/tests.yml`, `docs/OPERATIONS.md`,
`docs/RAILWAY_DEPLOYMENT.md`, `docs/DEPLOYMENT.md`,
`docs/agents/security-and-gotchas.md`, plus the 10 Pint-formatted files listed
under P2-06.

**Exact commands and outcomes.**
- `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact` over
  `PortalIndicatorsTest`, `NotificationPrivacyTest`, `SecurityHeadersTest`,
  `TrustedProxyTest`, `SchedulerGuardsTest`, `DeploymentConfigTest` → **19
  passed, 261 assertions**, exit 0.
- `vendor/bin/pint --test` → passes repo-wide; `vendor/bin/pint --dirty
  --format agent` → clean.
- `./scripts/smoke/documents-storage.sh` → PASS on the `local` disk (write in
  one process, read in a second); the forced non-shared-storage read → exit 1.
- MySQL 8.0.45 container (`mysql:8.0`, disposable schema): `php artisan test
  --compact` → **501 tests, 499 passed, 2 skipped (ext-gd), 4276 assertions, 0
  failed** — validates the new CI `test` job end to end.
- Local MariaDB, non-destructive: `UIM_TEST_EXISTING_SCHEMA=1 php artisan test
  --compact tests/Feature/DemoDataSeederTest.php` → **5 passed, 15
  assertions** (regression check after the UUID fix).

**Unverified items.** (1) No live Railway volume or S3/R2 bucket was
provisioned, so the multi-service storage claim rests on the local smoke script
and the code audit of queued classes — NOT VERIFIED by design. (2) The MySQL
8.0 verification ran in a local `mysql:8.0` container that matches the CI
service image, but not on GitHub's runner itself.

---

## Prompt 5 — P3: optional UX, analytics, cleanup, and test coverage (P3-01 through P3-09)

**PROMPT — Execute after Prompt 4**

Recheck the audit's nine development-addressable P3 tasks, and avoid optional work that adds material risk without a current need.

- **P3-01:** improve guest reference/tracking search with safe partial matching; allow name/email search only where sensitive guest data is already authorized. Bound input, preserve pagination, scope queries, and test executive privacy. Measure index implications rather than asserting a leading-wildcard LIKE uses an index.
- **P3-02:** add only useful guest/CADS analytics, with correct role-specific scoping and counts verified by seeded fixtures. Do not expose identity details to executives.
- **P3-03:** update stale `PublishingTest` and historical “latest suite” notes in `docs/agents/security-and-gotchas.md` and related agent documentation to actual verified outcomes.
- **P3-04:** assess prune-orphans scalability and safe dry-run defaults; implement bounded/streamed enumeration if needed, never delete actual stored files during tests. Test with synthetic paths/files.
- **P3-05:** **do not** introduce signed-object-store redirect downloads unless S3/R2 is actually enabled and policy/expiry checks are proven; document this as future scale-out if local streaming is adequate. Keep current private document policy checks.
- **P3-06:** improve inappropriate `overflow-wrap:anywhere` on prose while preserving wrapping of unbreakable IDs and filenames. Browser-check long text and small screens.
- **P3-07:** correct outdated hardcoded test counts; prefer commands/time-stamped evidence to promises of static counts.
- **P3-08:** ensure `/_test/boom` is unavailable in production and is not exposed by misconfigured environment; test production route registration while preserving test error handling.
- **P3-09:** add focused tests for every implemented new invariant: headers, proxy spoofing, upload config/runtime, queue retry/timeout, scheduler singleton, privacy and relevant analytics. No assertion weakening merely to obtain green tests.

Record each P3 item as IMPLEMENTED, DEFERRED (reason), BLOCKED, or NO LONGER APPLICABLE. Do not over-engineer minor cosmetic items.

**RESULT — Actual execution findings**

_Status: COMPLETE — P3-01…P3-09 reviewed and resolved or deferred with a reason.
P3-focused run: **97 passed / 0 failed / 705 assertions** across 13 files on MySQL
with `UIM_TEST_EXISTING_SCHEMA=1` (transaction-only; no `migrate:fresh`)._

- **P3-01 — IMPLEMENTED.** `GuestRequestController::applyGuestSearch` now does a
  bounded, case-insensitive partial `LIKE` over `reference`, `tracking_number`,
  `requester_name`, and `requester_email`; input is length-bounded and LIKE
  wildcards are escaped. Scope is unchanged: the committee guest queue only, so
  executive oversight stays identity-free. Relies on the existing
  `utf8mb4_unicode_ci` collation; no B-tree index was added or claimed for a
  leading-wildcard match. New label in `resources/views/guest-requests/index.blade.php`;
  2 tests in `GuestReviewTest` (**9 passed / 95 assertions**).
- **P3-02 — IMPLEMENTED.** `DashboardMetrics::guestAnalytics()` feeds a `guest`
  key in `analytics()` and a new "Guest and CADS requests" section in
  `resources/views/admin/analytics.blade.php`. Counts are aggregate only — no
  requester identity — so they are safe for executives (the route is admin-only,
  and `AnalyticsController` leaves `guest` in place while stripping executive
  internals). `AdminAnalyticsTest` **17 passed / 97 assertions**.
- **P3-03 — IMPLEMENTED (documentation).** `docs/agents/security-and-gotchas.md`,
  `AGENTS.md` §15, and `docs/agents/qa-and-commands.md` now record the actual
  outcome: the `PublishingTest` panel-count failure is fixed (the test asserts the
  four visible panels `hero`/`nav`/`leadership`/`branding`) and the residual
  full-suite flakiness was the `Phase3BConcurrencyTest`/shared-DB issue resolved
  by P1-01. PHP formatting is guarded by `pint --dirty`.
- **P3-04 — IMPLEMENTED.** `PruneDocumentOrphans` rewritten: lazy streamed
  enumeration via Flysystem `getDriver()->listContents('', true)` plus batched
  `whereIn` row lookups (no full in-memory set), `--chunk=1000`, a default
  `--older-than=1` day age guard (0 disables) that closes the upload-vs-row-commit
  race, and `--dry-run`. New `PruneDocumentOrphansTest` **4 passed / 18
  assertions**, all against `Storage::fake('documents')` (never real files).
- **P3-05 — DEFERRED (documented, not implemented).** Per the prompt, signed-object-store
  redirect downloads were **not** introduced because S3/R2 is not enabled and
  policy/expiry-before-redirect proofs don't exist yet. `docs/DEPLOYMENT.md` §5
  records that streaming downloads hold a worker for the transfer and notes the
  signed-URL offload as a future scale-out path once object storage is active.
  Authorization still precedes every stream.
- **P3-06 — IMPLEMENTED.** Audited all `overflow-wrap:anywhere` declarations
  (`public/css/ui.css`, `resources/views/layouts/base.blade.php`,
  `resources/views/uim-alternative.blade.php`) and switched prose surfaces to
  `break-word` (modal titles, notify/confirm text, document titles/metadata,
  picker/tile/status prose, directory/member names on the landing page). `anywhere`
  is now reserved for unbreakable content: `.cr-token`, `.cr-file-caption`,
  `.cr-audit-value`, `.document-mime`, and mail/contact links (`.utility a`,
  `.drawer-meta a`, `.member-card a.btn[href^="mailto:"]`). New guard
  `FrontendConventionsTest::test_overflow_wrap_anywhere_is_reserved_for_unbreakable_tokens`
  fails on any new `anywhere` outside the allowlist (**9 passed / 27 assertions**);
  `docs/FRONTEND-CONVENTIONS.md` and `AGENTS.md` §15 updated to match.
- **P3-07 — IMPLEMENTED (documentation).** Removed the dated hardcoded suite
  counts that no longer matched, replacing them with command phrasing:
  `docs/UAT_ENVIRONMENT_GUIDE.md` (the "250 tests, 248 passed…" line),
  `docs/GUEST_REQUEST_WORKFLOW.md` (the "368 tests / 1 pre-existing failure" rows),
  and the stale "GD test errors" note in `README.md` (the two GD cases now skip).
  No dated count remains that contradicts the current suite.
- **P3-08 — IMPLEMENTED.** The harness `/_test/boom` hook is now double-gated by
  `App\Support\BrowserCheckRoutes::enabled()` = testing environment **and** the
  explicit `UIM_BROWSER_CHECK_ROUTES` opt-in (`config/app.php`). Production carries
  neither, so the route is not registered even if `APP_ENV` is mis-set. Opt-in is
  set only by `phpunit.xml`, `scripts/uat.php`, and `tests/browser/lib/app-server.mjs`.
  `ErrorPagesTest` adds the gate test (**15 passed / 78 assertions**); a manual
  `route:list` check confirmed absent (flag off, testing), present (flag on,
  testing), and absent (flag on, production).
- **P3-09 — IMPLEMENTED (coverage audit + one gap closed).** Every implemented
  invariant has a focused, failing-before/passing-after test: security headers
  (`SecurityHeadersTest`), trusted-proxy spoofing (`TrustedProxyTest`), upload
  limits (`DeploymentConfigTest` + new `DocumentsTest::test_php_level_upload_rejection_shows_a_friendly_message`
  covering the `StoreDocumentRequest::withValidator` friendly-error window),
  queue retry>timeout and env-example completeness (`DeploymentConfigTest`),
  scheduler singleton (`SchedulerGuardsTest`), contact mail queued
  (`ContactTest`), notification privacy/database-only (`NotificationPrivacyTest`),
  portal-indicator caching (`PortalIndicatorsTest`), guest analytics
  (`AdminAnalyticsTest`), and the boom-route gate (`ErrorPagesTest`). Remaining
  non-unit mechanisms are noted, not hidden: P2-06 is enforced by the CI job
  (`pint --test` + suite), P2-08 by `scripts/smoke/documents-storage.sh`, and the
  P1-01 disposable-schema allowlist is exercised by `scripts/test-disposable.sh`
  rather than a standalone unit test. No assertion was weakened to reach green.
- **Changed files/tests/outcomes:** `app/Http/Controllers/GuestRequestController.php`,
  `resources/views/guest-requests/index.blade.php`, `tests/Feature/GuestReviewTest.php`;
  `app/Services/DashboardMetrics.php`, `resources/views/admin/analytics.blade.php`,
  `tests/Feature/AdminAnalyticsTest.php`; `docs/agents/security-and-gotchas.md`,
  `docs/agents/qa-and-commands.md`, `AGENTS.md` §15; `app/Console/Commands/PruneDocumentOrphans.php`,
  `tests/Feature/PruneDocumentOrphansTest.php`; `docs/DEPLOYMENT.md` §5;
  `public/css/ui.css`, `resources/views/layouts/base.blade.php`,
  `resources/views/uim-alternative.blade.php`, `tests/Feature/FrontendConventionsTest.php`,
  `docs/FRONTEND-CONVENTIONS.md`; `README.md`, `docs/UAT_ENVIRONMENT_GUIDE.md`,
  `docs/GUEST_REQUEST_WORKFLOW.md`; `config/app.php`, `routes/web.php`,
  `app/Support/BrowserCheckRoutes.php`, `phpunit.xml`, `scripts/uat.php`,
  `tests/browser/lib/app-server.mjs`, `tests/Feature/ErrorPagesTest.php`;
  `tests/Feature/DocumentsTest.php`. Focused files: `DocumentsTest` 19 passed,
  `AdminAnalyticsTest` 17, `ErrorPagesTest` 15, `GuestReviewTest` 9,
  `FrontendConventionsTest` 9, `PruneDocumentOrphansTest` 4.

---

## Prompt 6 — P3 manual accessibility and staging verification (P3-10, P2-09, pending P2-08)

**PROMPT — Execute after Prompt 5**

Separate **locally verifiable** checks from **real deployment-dependent** work. For **P3-10**, use non-destructive Chromium/Playwright checks of representative authenticated and guest UI states at 360/768/1440 px, keyboard-only navigation, modal trapping/focus restoration, overflow, accessible names, reduced motion, and form errors. Manual NVDA/VoiceOver, 400%-zoom, real iOS/Android, and actual human AT results must be marked NOT VERIFIED unless genuinely exercised; produce a concise reproducible manual test checklist rather than claiming they passed.

For **P2-09**, create or refine safe staging runbooks/scripts for real mail sandbox, separate asynchronous notification worker, retry/failure path, guest signed URL host verification, cross-process document access, transaction/race load, and 10/25/50/100 concurrent-user scenarios (distinct accounts per virtual user; heed login throttles). Run real SMTP/worker/multiprocess/load checks **only if** an explicitly authorized isolated staging target and non-real test recipients are already available. Never attack or load-test public/prod or shared development environments. Report p50/p95/p99, throughput, error rates, CPU, RAM, DB connections and queue backlog **only if measured**. If infrastructure isn't connected, provide executable procedures and mark the measurements BLOCKED/NOT VERIFIED; do not silently substitute unit tests for staging evidence.

For the remaining **P2-08** storage condition, verify that the actual chosen one-server deployment gives web/worker access to the same private files; document the storage requirement if infrastructure is absent. Do not provision paid resources, change DNS, run production migrations, expose secrets, or deploy.

**RESULT — Actual execution findings**

_Status: DONE (automated + local mechanisms verified); real staging/AT work
explicitly NOT VERIFIED / BLOCKED._

**Automated UI/accessibility checks and viewports (P3-10) — executed.**
`tests/browser/accessibility-responsive.mjs` (new) boots the shared Playwright
harness, seeds one admin + one member, and walks 11 pages (`/`, `/login`,
`/admin/dashboard`, `/admin/analytics`, `/admin/documents`, `/admin/requests`,
`/admin/content`, `/member/dashboard`, `/member/documents`, `/member/requests`,
`/member/guest-requests`) at 360×800, 768×1024, 1440×900. Because
`bootApp()` runs a destructive `migrate:fresh`, it was pointed at the
**isolated MySQL 8.0 container** (port 3406), never `chs_uim`/`chs_uim_test`:

```sh
BROWSER_DB_HOST=127.0.0.1 BROWSER_DB_PORT=3406 \
BROWSER_DB_USERNAME=chs_test BROWSER_DB_PASSWORD=chs_test \
node tests/browser/accessibility-responsive.mjs
```

All five hard assertions passed over 33 page/viewport rows: no horizontal
overflow (worst case 10 px slack), 0/976 interactive elements without an
accessible name, 0 `<img>` missing `alt`, `prefers-reduced-motion` reported with
0 running animations, and keyboard focus visible on 12/12 (`/`) and 10/10
(`/login`) tab stops. Modal focus trap/restoration, live-region announcements,
form-error announcement, VoiceOver/NVDA/TalkBack, 400 % zoom, 320 px reflow, and
real iOS/Android are **NOT VERIFIED**; the reproducible checklist and record
template live in `docs/QA_ACCESSIBILITY.md`.

**Manual screen-reader/mobile checks (actual status): NOT VERIFIED.** No
screen reader, physical device, or human tester was available. Documented as
NOT VERIFIED rather than claimed.

**Staging mail and queue verification (actual status): mechanism verified,
real delivery NOT VERIFIED.** `scripts/smoke/async-mail.{sh,php}` (new)
create a throwaway `test_uim_*` schema, enqueue the real queued
`App\Mail\ContactMessage`, run a real `queue:work database --once
--stop-when-empty`, and assert `pending=0 failed=0`. Executed locally:
`bash scripts/smoke/async-mail.sh` → job `RUNNING → 26 ms DONE`,
`PASS`. This proves the enqueue → worker → completion path with
`MAIL_MAILER=log`; it is **not** evidence of real SMTP delivery. The full
procedure (real sandbox mail, async worker, retry → `failed_jobs` →
`queue:retry all`, guest signed-URL host verification) is in
`docs/STAGING_VERIFICATION_RUNBOOK.md`. No authorized staging target, SMTP
sandbox, or multi-replica topology exists here, so those rows stay NOT VERIFIED.

**Parallel-process and concurrency measurements (actual status): NOT
VERIFIED.** No staging or load host exists, so p50/p95/p99, throughput, CPU,
RAM, DB connections, and queue backlog were **not measured**. Executable
procedures were written instead: §6 transaction/race load and §7 concurrency
ramp, plus `tests/load/staged-ramp.js` (new) — a `ramping-vus` scenario to
10/25/50/100 with a distinct account per VU and explicit login-throttle handling
(`/login` is `throttle:10,1`; prefer pre-authenticated cookies, stagger logins,
or allow-list the generator). It refuses to run unless `K6_TARGET_ENV=staging`.

**Storage/topology test and blockers (P2-08).**
`scripts/smoke/documents-storage.sh` executed locally: `PASS` (write in process
1, read in process 2, delete in process 3 — shared filesystem). The S3/R2 path
is the same script with `DOCUMENTS_DISK=s3` and is NOT VERIFIED. `docs/DEPLOYMENT.md`
§5 and `docs/OPERATIONS.md` already state the requirement: on a one-web-replica
launch only `web` needs the volume; `DOCUMENTS_DISK=s3` is required before a
second replica or any byte-reading job. The `>1 replica` load check remains
BLOCKED (no isolated multiprocess environment).

**Artifacts/scripts/runbooks and exact commands:**

- New: `tests/browser/accessibility-responsive.mjs`,
  `docs/QA_ACCESSIBILITY.md`, `docs/STAGING_VERIFICATION_RUNBOOK.md`,
  `scripts/smoke/async-mail.php`, `scripts/smoke/async-mail.sh`,
  `tests/load/staged-ramp.js`.
- Updated: `docs/agents/qa-and-commands.md` (corrected the inaccurate
  SQLite harness claim — the harness targets MySQL `chs_uim_test` with
  `migrate:fresh`; added the smoke-script and accessibility-runbook links).
- `vendor/bin/pint --dirty --format agent` → fixed `scripts/smoke/async-mail.php`;
  `php -l`, `node --check`, and `bash -n` clean on the new files.
- No destructive command was run against `chs_uim` or `chs_uim_test`.

---

## Prompt 7 — Final independent regression, task reconciliation, and release verdict

**PROMPT — Execute last**

Audit the entire diff against Prompt 1's baseline. Re-trace current UIM workflows: authentication, Google login, Adviser/legacy admin, President/VP metadata-only oversight, CFIM/CHEAR/CADS members, multi-committee and unassigned users, document approvals/offers/Admin Send, operational committee requests, internal and guest fulfillment, Google Forms HMAC import, CADS tracking, private files, queue/notifications, and single-use acknowledgement. Verify restricted-document and no-self-approval invariants, guest PII isolation, expiry/revocation, idempotence, migrations, signed URLs, and rollback-safe mail/queue dispatch.

Run lint, Blade compilation, Vite build if relevant, Pint test, `git diff --check`, focused tests, and the **broadest safe** suite. Execute the complete suite (including previously problematic migration/concurrency classes) **only with demonstrated disposable-schema isolation and explicit child-process guards**. If that condition isn't met, list exactly what was excluded and why. Do not run production migrations. Report failures and skipped tests honestly and do not conceal unrelated regressions. If a severe security issue remains, mark BLOCKED. Verify original files and unrelated work were preserved.

Reconcile **all 24** IDs (P1-01…04, P2-01…10, P3-01…10) into a completed/partially completed/deferred/blocked table, with code paths, exact test evidence, acceptance criteria, and whether production verification is still required. Record changed files, additive migrations, configuration, CI changes, deployment steps, known limitations, and readiness as **PASS / PARTIAL / BLOCKED**. Update the backlog audit task statuses only with evidence, without rewriting its historical observations. Leave this Markdown file containing only prompts and corresponding actual results as the primary autonomous execution record. **Do not stage, commit, push, deploy or assert production readiness automatically.**

**RESULT — Final verified report**

_Status: DONE. Verdict: **PASS for code and configuration; PARTIAL for
production readiness.** No commit/push/deploy was performed._

### Final verdict and reasons

- **PASS (code/config):** every P1 blocker and 6 of 10 P2 tasks are implemented
  with focused tests; the full suite is green **in a single process** (513
  tests, 0 failures), which was the main release blocker (P1-01).
- **PARTIAL (production):** readiness now hinges on environment-dependent
  verification that cannot be performed in this repository — staging SMTP /
  async-worker / race / load (P2-09), multi-replica storage (P2-08), proxy
  identity (P2-07), and manual assistive-technology review (P3-10).
- **No BLOCKED security issue remains.** The one BLOCKED item is an
  environment gap (staging/load target), not a code defect.

### Phase status (Prompts 1–7)

| Phase | Scope | Status |
| ----- | ----- | ------ |
| 1 | Baseline, inventory, safety gates | DONE |
| 2 | P1-01…P1-04 | DONE (4/4) |
| 3 | P2-01, 02, 04, 07 | DONE |
| 4 | P2-03, 05, 06, 08, 10 | DONE |
| 5 | P3-01…P3-09 | DONE |
| 6 | P3-10, P2-09, P2-08 evidence | DONE (automated subset); staging/AT NOT VERIFIED |
| 7 | Final regression + 24-task reconciliation | DONE (this section) |

### Task reconciliation for all 24 IDs

| ID | Result | Summary | Production verification still required? |
| -- | ------ | ------- | --------------------------------------- |
| P1-01 | **Completed** | Disposable-schema guard, `tearDown()` cleanup, suite green in one process | No |
| P1-02 | **Completed** | `docker/php.ini` (25M/30M/20/256M) + friendly-error path | No |
| P1-03 | **Completed** | Database `retry_after=180` > `--timeout=120` | No |
| P1-04 | **Completed** | `deploy/railway.env.example` fully mirrors `.env.example` | No |
| P2-01 | **Completed** | Global `SecurityHeaders` middleware | HSTS/CSP only meaningful behind TLS |
| P2-02 | **Completed** | Contact mail queued | Real SMTP delivery (staging) |
| P2-03 | **Completed** | `PortalIndicators` memo/cache | No |
| P2-04 | **Completed** | `withoutOverlapping()->onOneServer()` | Multi-node scheduler (staging/Redis) |
| P2-05 | **Deferred (decision)** | Email channel kept OPTIONAL, documented | Only if email is enabled |
| P2-06 | **Completed** | `pint --test` green + native CI job | No |
| P2-07 | **Partially completed** | `TRUSTED_PROXIES` configurable + test | Proxy identity/forwarded headers |
| P2-08 | **Partially completed** | Docs + single-host smoke PASS | `>1` replica / S3 |
| P2-09 | **Blocked / NOT VERIFIED** | Local queue mechanism PASS; runbook + ramp script | Real SMTP/worker/races/load |
| P2-10 | **Completed** | Single authoritative topology; docs reconciled | No |
| P3-01 | **Completed** | Partial `LIKE` guest queue search | No |
| P3-02 | **Completed** | Aggregate guest/CADS metrics (no identity) | No |
| P3-03 | **Completed** | Docs refresh; panel-count + flake fixed | No |
| P3-04 | **Completed** | Streamed prune + `--chunk`/`--older-than` | Large-bucket timing (staging) |
| P3-05 | **Deferred (by design)** | Signed-object-store redirect documented only | Until S3/R2 enabled |
| P3-06 | **Completed** | `overflow-wrap:anywhere` allowlist + guard | No |
| P3-07 | **Completed** | Dated counts replaced | No |
| P3-08 | **Completed** | `BrowserCheckRoutes` double gate | No |
| P3-09 | **Completed** | Coverage audit; closed P1-02 friendly-error gap | No |
| P3-10 | **Partially completed** | Automated Chromium audit PASSED | Manual AT / 400 % zoom / real devices |

Totals: **18 Completed · 3 Partially completed · 2 Deferred · 1 Blocked.**
Backlog statuses with per-task evidence were appended to
`docs/UIM_PENDING_TASKS_AUDIT.md` §11 (historical §§1–10 preserved unchanged).

### Changed files / new migrations / configuration changes

- **No new migrations** were added. The audit's P1-01 disposable-schema work is
  test-infrastructure only; no application schema change.
- **55 tracked files** changed (2141 insertions / 444 deletions) plus **21
  untracked** files.
- New application code: `app/Http/Middleware/SecurityHeaders.php`,
  `app/Services/PortalIndicators.php`, `app/Support/BrowserCheckRoutes.php`.
- New config: `docker/php.ini`; `config/app.php` adds `trusted_proxies`
  (`TRUSTED_PROXIES`) and `browser_check_routes`
  (`UIM_BROWSER_CHECK_ROUTES`); `config/queue.php` database `retry_after` 90 →
  180 (`DB_QUEUE_RETRY_AFTER`); `bootstrap/app.php` registers `SecurityHeaders`;
  `phpunit.xml` opts the testing env into `browser_check_routes`.
- CI/deploy: `.github/workflows/tests.yml` gains a native PHP+MySQL job
  (`pint --test` + `php artisan test`); `Dockerfile` copies `docker/php.ini` to
  `zz-uim.ini`; `Dockerfile.browser.dockerignore` added;
  `.env.example`/`deploy/railway.env.example` reconciled.
- New tests: `DeploymentConfigTest`, `SecurityHeadersTest`, `TrustedProxyTest`,
  `SchedulerGuardsTest`, `NotificationPrivacyTest`, `PortalIndicatorsTest`,
  `PruneDocumentOrphansTest`.
- New scripts: `scripts/test-disposable.sh`, `scripts/smoke/documents-storage.{sh,php}`,
  `scripts/smoke/async-mail.{sh,php}`, `tests/browser/accessibility-responsive.mjs`,
  `tests/load/staged-ramp.js`.
- New docs: `docs/QA_ACCESSIBILITY.md`, `docs/STAGING_VERIFICATION_RUNBOOK.md`.

### Full exact test commands, counts, exits, skipped/risky

```sh
# Full suite — isolated MySQL 8.0 container, default migration mode, exit 0
DB_HOST=127.0.0.1 DB_PORT=3406 DB_DATABASE=chs_uim_test \
DB_USERNAME=chs_test DB_PASSWORD=chs_test php artisan test --compact
# → 513 tests, 511 passed, 2 skipped, 4359 assertions, 64.8s

# Focused invariant group — exit 0
... php artisan test --compact UatAuthorizationTest DocumentWorkflowTest \
  DocumentFulfillmentTest GuestDeliveryTest GuestReviewTest \
  UnifiedLoginTest Phase3BConcurrencyTest
# → 79 tests, 79 passed, 830 assertions, 46.8s

vendor/bin/pint --test --format agent   # → passed (repo-wide)
git diff --check                        # → clean
php artisan view:cache                   # → all Blade templates compile
npm run build                            # → exit 0 (Vite 8.3.4)

# Automated accessibility/responsive audit — exit 0, all hard assertions pass
BROWSER_DB_HOST=127.0.0.1 BROWSER_DB_PORT=3406 BROWSER_DB_USERNAME=chs_test \
BROWSER_DB_PASSWORD=chs_test node tests/browser/accessibility-responsive.mjs
# → 33 page/viewport rows; 0 overflow; 0 unnamed/976; 0 missing alt; 0 run animations
```

- **Skipped (2):** GD-dependent `PublishingTest` cases — local PHP lacks `gd`.
  These pass on a GD-enabled host; nothing was weakened.
- **Destructive-but-isolated:** the full suite's `RefreshDatabase` runs
  `migrate:fresh`, so it was executed **only** against the disposable MySQL 8.0
  container (port 3406), never `chs_uim`/`chs_uim_test`. `P1-01`'s
  `scripts/test-disposable.sh` provides the throwaway-schema path for
  destructive-restricted environments.
- **No failure was concealed.** No unrelated regression was observed.

### Security and UX verification

- Authorization re-traced through `UatAuthorizationTest` (7 role/scope cases),
  `DocumentWorkflowTest`, `DocumentFulfillmentTest` — restricted-document
  scoping, no-self-approval, and metadata-only executive oversight hold.
- Guest PII isolation: `GuestDeliveryTest`/`GuestReviewTest` confirm the
  identity-free executive queue, single-use signed receipt, capability expiry
  recording history without deleting files, and identity-free aggregate metrics.
- Concurrency/idempotence: `Phase3BConcurrencyTest` (refactored, self-cleaning)
  passes in-process; cross-process races remain staging-only (P2-09).
- Security headers now apply globally (nosniff/frame/Referrer-Policy/
  Permissions-Policy; HSTS production+HTTPS; report-only CSP).
- Queue/mail: contact mail is queued; database `retry_after` > worker timeout;
  scheduled expiry commands are single-flight.
- UX: automated audit shows no horizontal overflow at 360/768/1440, every
  interactive control named, all images with `alt`, keyboard focus visible, and
  no animation under `prefers-reduced-motion`. Manual AT is NOT VERIFIED.

### Production prerequisites and unverified claims

1. Run `docs/STAGING_VERIFICATION_RUNBOOK.md` §1–§7 against an authorized
   staging target (real SMTP, worker, retry, signed-URL host, races, ramp).
2. Set `TRUSTED_PROXIES` correctly when behind a load balancer/proxy.
3. Before a second web replica or any byte-reading job, set `DOCUMENTS_DISK=s3`
   and pass `scripts/smoke/documents-storage.sh` (P2-08).
4. Complete the manual accessibility checklist (`docs/QA_ACCESSIBILITY.md`).
5. Enable an email notification channel only after deciding to (P2-05).

### Remaining blockers and next human actions

- **Blocked:** P2-09 staging verification; P2-08 `>1` replica proof.
- **Unverified:** P2-07 proxy identity; P3-10 manual AT/zoom/device.
- **Next:** provision staging + a load host; run the runbook; then re-audit.
  Optimise the deferred P3-05 signed-redirect only after S3/R2 is in use.

### Git status (no automatic commit)

- Branch `main` at `c9697fc`; **nothing staged or committed**. Worktree holds the
  entire execution (55 modified, 21 untracked files) so a human can review the
  diff before committing. `git status --short` is available above.
