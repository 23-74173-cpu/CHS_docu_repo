# Security, Data Handling, and Gotchas

Part of the [agent guide](../../AGENTS.md) (§11 Security and Data Handling,
§12 Known Sharp Edges and Project-Specific Gotchas). Read
[AGENTS.md](../../AGENTS.md) first.

## Security and data handling

- Keep `.env`, `.env.testing`, `.env.uat`, OAuth secrets, DB passwords, UAT
  passwords, and private files out of Git, chat, logs, and documentation.
- Google sign-in requires a verified allowed-domain account and an existing UIM
  account (matched by subject or email); it never creates accounts or changes roles.
- Preserve route throttles and CSRF on login, contact, upload, download, request,
  and Google endpoints.
- Use `Storage::disk('documents')` and controller streaming. Never expose
  `stored_path`, call `url()`/`temporaryUrl()`, or link directly to private files.
- `config/documents.php` controls the default 20 MB limit, allowed MIME/extension
  pairs, and blocked extensions; PHP upload limits can reject files first.
- Shares grant access only when `expires_at` is null or future. Expiry reminders
  and expiry activities are idempotent.
- Direct shares are admin-created and limited to executive recipients through
  `DocumentRequests::grantUserShare()`.
- Folder authorization uses stable folder IDs, never names or storage paths.
  Committee roots are private to active members; Council Shared is
  deny-by-default with explicit unexpired grants. Folder grants do not grant
  document access, and moving a document must not alter owner, status, shares,
  binary path/hash, request links, or history.
- Document/workflow transitions must retain activity rows and notifications.
- Error views must not reveal records, SQL, stack traces, paths, env values,
  tokens, or secrets; `bootstrap/app.php` supplies safe references and links.
- `App\Http\Middleware\SecurityHeaders` sets nosniff, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy`, HSTS (production + HTTPS only), and a
  report-only CSP when a response declares none. It never overwrites a header a
  response already set.
- Contact mail is queued (`App\Mail\ContactMessage`); internal notifications stay
  database-only. Database `queue.connections.database.retry_after` (180 s) must
  stay greater than the worker `--timeout` (120 s); both are guarded by
  `DeploymentConfigTest` and `NotificationPrivacyTest`.
- `TRUSTED_PROXIES` (comma-separated IP/CIDR) configures proxy trust and keeps
  Laravel's default when unset; real forwarded-header identity is NOT VERIFIED
  without a proxy in front of the app (`TrustedProxyTest`).

## Known sharp edges and project-specific gotchas

- `composer.json` holds version ranges; `composer show` holds installed versions.
- Folder sibling uniqueness rides a **virtual** generated column
  (`folders.sibling_key`, migration `2026_10_30_001000`). On MySQL 8.0.45 a
  STORED generated column cannot coexist with the self-referencing
  `folders_parent_id_foreign` (errno 1215), and generated/functional index
  expressions cannot embed `archived_at` next to indexed parts. Keep the
  column virtual, keep `archived_at` out of the indexed expression, and do not
  fold `sibling_key` into a foreign key. Archived rows key as NULL by design
  (archived names are reusable); restoring against an active same-name sibling
  surfaces `ValidationException`, and two live same-name siblings stay
  impossible.
- PHPUnit uses MySQL `chs_uim_test`. The Playwright harness is **not** SQLite: its
  `bootApp()` targets MySQL `chs_uim_test` and runs a destructive `migrate:fresh`,
  so run browser scripts only against an isolated MySQL (the MySQL 8.0 container
  via `BROWSER_DB_*`), never the shared `chs_uim_test` used by the PHP suite.
- UAT safety depends on `scripts/uat.php`; `UatEnvironment` refuses unsafe DB,
  session, cache, storage, or credential settings.
- Demo committee keys (`demo-*`) are synthetic and load only when
  `committees.allow_demo` is true, which defaults off outside local/testing.
  `DemoCommitteeSeeder` additionally requires testing, `chs_uim_test`, and a
  16+ character private UAT password; never run it against staging or
  production. Unknown, malformed, disabled, and demo-disabled keys must fail
  closed.
- Legacy `committee_key`, `position`, and legacy-admin fallbacks are intentional
  compatibility behavior. Remove them only with a deliberate data transition.
- `config/services.php` must not call `route()` or `url()` because config can be
  cached before routes load.
- `UimContent::provisionalDirectoryCommittees()` contains provisional identities;
  do not present generated names as official council metadata without confirmation.
- The direct-recipient share migration has a guarded rollback. Read
  `DirectDocumentShareMigrationTest` before migrating or revoking that column.
- Blade quirk: an inline `@php(...)` earlier in a file leaves a later
  `@php...@endphp` block uncompiled (raw directives, stray `endif` at runtime).
  Use consecutive inline `@php(...)` statements instead.
- README and dated operations/UAT counts are historical; trust current commands
  and tests. The former `PublishingTest::test_content_page_renders_one_visible_panel_and_no_nested_forms`
  panel-count failure (3 vs 4) is fixed: the test now asserts the four visible
  panels (`hero`, `nav`, `leadership`, `branding`). The full run on MySQL
  (2026-10-24, phase-02-03 folder DMS work) reported **591 tests, 589 passed,
  2 skipped (both need the GD extension), 5652 assertions, 0 failed**. The two
  skipped `PublishingTest` image fixtures remain skipped by design when GD is
  unavailable; they are not failures.
- The production topology is decided: [docs/DEPLOYMENT.md](../DEPLOYMENT.md)
  §2–§4 is authoritative and records the default as the single-node,
  database-backed **Option A** posture; Redis, object storage, and the
  load-balanced topology are optional scale-out overrides. `docs/OPERATIONS.md`
  and `docs/RAILWAY_DEPLOYMENT.md` now agree with it, so the earlier
  Redis-vs-database contradiction is resolved.
- Private document storage: on a one-replica launch only the `web` process needs
  document bytes; `worker`/`scheduler` never read the `documents` disk. Move to
  `DOCUMENTS_DISK=s3` before a second web replica or any job that opens a
  document (`scripts/smoke/documents-storage.sh` proves the cross-process
  contract).
- `TODO: verify` (resolved 2026-10-17): the `PublishingTest` panel-count failure
  no longer reproduces. The residual full-suite instability was
  `Phase3BConcurrencyTest` versus the `RefreshDatabase` suites on the shared
  MySQL test database (mass missing-table errors mid-run); P1-01 addressed it by
  supporting a guarded disposable schema (`scripts/test-disposable.sh`,
  `UIM_TEST_DISPOSABLE_DB`) and a transaction-only `UIM_TEST_EXISTING_SCHEMA=1`
  mode, so the suite is deterministic again.
- Production storage, queue, session, and scheduler settings still need
  verification in the actual deployment environment; repository documents are
  configuration intent, not runtime proof.
- The harness-only `/_test/boom` 500 hook is double-gated by
  `App\Support\BrowserCheckRoutes` (testing environment **and** the explicit
  `UIM_BROWSER_CHECK_ROUTES` opt-in). Production carries neither, so the route is
  never registered even if `APP_ENV` is mis-set. Only `phpunit.xml`,
  `scripts/uat.php`, and the Playwright boot helper set the opt-in;
  `ErrorPagesTest` covers the gate.
