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
- Document/workflow transitions must retain activity rows and notifications.
- Error views must not reveal records, SQL, stack traces, paths, env values,
  tokens, or secrets; `bootstrap/app.php` supplies safe references and links.

## Known sharp edges and project-specific gotchas

- `composer.json` holds version ranges; `composer show` holds installed versions.
- PHPUnit uses MySQL `chs_uim_test`, not SQLite. Browser SQLite is isolated and
  must not be used to infer production database behavior.
- UAT safety depends on `scripts/uat.php`; `UatEnvironment` refuses unsafe DB,
  session, cache, storage, or credential settings.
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
  and tests. The latest full-suite verification had one unrelated failure:
  `PublishingTest::test_content_page_renders_one_visible_panel_and_no_nested_forms`
  expected 3 visible panels but found 4.
- `docs/OPERATIONS.md` requires Redis for one production topology, while
  `docs/RAILWAY_DEPLOYMENT.md` describes database-backed sessions/cache/queues
  without Redis. Resolve the target topology before infrastructure changes.
- `TODO: verify` the authoritative deployment document and target topology.
- `TODO: verify` whether the panel-count failure remains after dirty changes are
  integrated.
- `TODO: verify` production storage, queue, session, and scheduler settings in
  the actual deployment environment; repository docs are not runtime proof.
