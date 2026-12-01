# Security, Data Handling, and Gotchas

Part of the [agent guide](../../AGENTS.md) (§11 Security and Data Handling,
§12 Known Sharp Edges and Project-Specific Gotchas). Read
[AGENTS.md](../../AGENTS.md) first.

## Security and data handling

### Phase 2 — private storage, ZIPs and recovery diagnostics

- `documents:prune-orphans` and `system:storage-housekeeping` refuse apply with
  exit 1 before DB/storage access. `--dry-run` reports only: unreferenced does
  not prove orphanhood while another transaction or ambiguous write may own bytes.
  Age, empty reference results and operator flags never authorize deletion.
  Temporary-tree and log pruning are suspended; no global/private-tree sweep.
- `DocumentOrphanInspection` includes all current/archived document paths,
  versions, guest attachments and both single/multiple CR attachment payloads.
  Missing references/schema, malformed payloads and interrupted scans fail closed;
  unknown modification times are excluded. Shared paths are retained regardless
  of status, expiry or number of references. New private-file owners require
  matching scanner coverage before any future pruning can be considered.
- ZIP generation requires the actor's `download` policy and
  `DocumentVersions::downloadVersionFor()` per entry. Preserve the exact pinned
  version; current or newer-approved bytes are not a substitute. Folder grants
  still do not grant documents. Personal ZIP now adds only the owner's
  `folder_placements` set and deduplicates; HTTP/ZIP acceptance remains gated.
- `RecoveryDiagnostics` protects recovery routes before routing: suppress raw
  exception reporting, use allowlisted redacted metadata and nonverbose errors,
  and avoid token-bearing reload/intended URLs. Keep actual request proofs intact
  for the existing recovery flow; host access logs/APM remain separate concerns.
- Guards: `DocumentOrphanInspectionTest`, `StorageCleanupCommandTest`,
  `FolderZipAuthorizationTest`, `RecoveryExceptionRedactionTest` (pure Unit,
  vendor-autoload/`--no-configuration`) and `critical-storage-source.test.mjs`.
  DB/HTTP Feature acceptance is separately gated. Exact results/limitations:
  [Phase 2 report](../PHASE_2_CRITICAL_REMEDIATION_REPORT.md).

Member email changes must follow [the implementation record](../EMAIL_NOTIFICATION_IMPLEMENTATION.md).
`MemberEmails::queue()` writes a deduplicated intent row inside the owning transaction;
`SendMemberEmail` delivers only after commit on the database `notifications` queue, with
bounded queue retries and a `sent_at` idempotency check. The global flag is false by
default and the job refuses live mailers outside production. Existing notification
classes remain database-only; there are no guests and no preference screens. Revision
candidate cleanup still requires a confirmed same-PDO rollback; uncertain outcomes
preserve bytes. Source/pure guards do not close runtime or existing H0–H7 gates.

Production planning now targets Hostinger Premium; consult the
[consolidated plan](../HOSTINGER_IMPLEMENTATION_PLAN.md) before compatibility,
deployment or remaining-phase work. File-cache proof counters and existing policies,
private downloads, session revocation and transactional audit remain required.
MariaDB support and cron-based operation are pending changes, not current acceptance.
Application-only audit tamper resistance is the budget baseline when table grants are
unavailable; effective privileges and reduced guarantees need a recorded release review.
Historical MySQL/E2 runner gates remain unchanged. The plan's H0–H7 exit criteria are
review/acceptance gates, not execution permission or newly passing tests.

- B6 `DocumentWorkflow::uploadDraft` rechecks visible rejected-source eligibility
  under lock before storage and writes draft/version/upload/copy provenance in
  the same transaction. Cleanup requires the original callback failure, a closed
  transaction and the same inactive PDO; commit/rollback/inspection uncertainty
  preserves bytes. Partial storage candidates are remembered before writing.
  Nested rollback candidates need owner reconciliation; no crash/orphan-free or
  DB/filesystem atomicity guarantee. Copy notifications run on the outermost
  commit, with notification/report failures contained. Enforcement:
  `DocumentUploadFailureTest` (pure vendor-autoload/`--no-configuration`) and
  `b6-effect-order-source.test.mjs`; Feature/HTTP/storage acceptance is pending.
  A5 provisioning, DR/contact operation keys and migrations remain separately gated.

- Latest approved Batch C source covers 22 existing routes; [results](../phase8-b4-implementation-results.md)
  supersede historical partial/mixed-photo-blocked notes below. ProtectedCommand/Scope
  own DB-only writes and explicit one-shot post-commit effects. ProfilePhotoChange
  stages/verifies new bytes before pointer save; old files delete only after commit.
  Confirmed rollback cleans only the candidate; ambiguous results preserve both.
  Cleanup/log failures warn committed/pending, never claim DB/filesystem atomicity or
  advise replay. Crashes/orphans need operational reconciliation, not automatic deletion.
  Revocation uses non-null revoked markers and authoritative DB session reads, including
  missing-user denial. Allowlisted early policy/validation events have null targets/no
  bodies; clones share a duplicate receipt. Preserve 404/auth/CSRF semantics; complete
  pre-observer middleware coverage is not claimed. No A5/new direct-share/CMS/remapping/
  recovery classification is implied. Runtime security acceptance remains mandatory.

- B4 Batch B source and **partial** existing-handler integration now exist: see
  [current B4 results](../phase8-b4-implementation-results.md) for exact coverage/gaps.
  No ledger migration/guarded tests/grants or audit-read endpoint has run/been enabled.
  `SecurityAudit` uses a closed, bounded DTO, exact owning transaction
  and non-FK immutable attribution; observations cannot run in an active transaction.
  `SecurityAuditPolicy` binds explicitly through UsePolicy, rechecks persisted
  admin/adviser identity and denies app edits/deletes. Model/bulk guards do not
  prevent raw SQL bypass; DBA privilege separation remains unverified. Pure/source
  tests enforce the foundation contracts, not production atomicity/grant acceptance.
  Migration down always refuses disposal; no purge or recovery workflow is authorized.

- ActorStepUp checks the current Request actor's body proof every submission, never
  the target/new password or session freshness. CaptureActorPassword uses transient
  native SensitiveParameterValue; no-trim/no-flash, consumption and finally cleanup
  remain mandatory. Google-only/unusable local credentials refuse; no recovery bypass.
  Fixed IP→actor locks share 5/actor, 30/IP failure limits per minute. Exact file/Redis/
  Memcached stores only: database counters could roll back with the mutation; array/
  null/failover cannot coordinate safely. Deployed topology/proxy/concurrency remains
  unverified. Proof never overrides policies/session checks.
- MemberAccountChanges compares locked persisted tuples, legacy fallback and expiry
  reset, not client removal flags. Required audit shares the owning MySQL transaction;
  observations run after rollback only. Mixed member media saves refuse before effects
  pending cleanup integration; several matrix paths remain unfinished. Native password
  fields are opt-in and never render old input. Do not label all handlers protected.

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
  New internal document submissions keep the assigned reviewer and Project Head
  actor in status-history metadata; only that active same-committee reviewer may
  act, and FO actions exclude prior actors. Committee-request stage changes use
  activity rows and preserve existing pending/imported stages without conversion.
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
- `TRUSTED_PROXIES` (comma-separated IP/CIDR) configures proxy trust via
  `config/app.php` so cached configuration still sees it. Production refuses to
  boot when it is unset, blank or `*`; non-production keeps Laravel's permissive
  default. Real forwarded-header identity is NOT VERIFIED without a proxy in
  front of the app (`TrustedProxyTest`).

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
- PHPUnit uses MySQL `chs_uim_test`. The Playwright harness is **not** SQLite and
  has no legacy destructive path: `bootApp()` refuses unless the guarded Unified
  QA target (`UIM_UNIFIED_QA=1` via `scripts/qa/test-browser.sh`) or the exact
  authorized Phase 2 target is configured, and it only serves an already-migrated
  schema. Destructive artisan commands accept only disposable `test_uim_*`
  schemas; `chs_uim` and `chs_uim_test` stay protected regardless of credentials,
  ports or reset flags. Never point browser scripts at the shared `chs_uim_test`
  used by the PHP suite.
  Unified QA resets are never dispatched by the JavaScript helper, even with
  manually supplied flags; use only the separately authorized preparation runner.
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
