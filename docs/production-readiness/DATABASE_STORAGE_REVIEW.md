# Database and Storage Review

Source inspection of `database/migrations`, `config/database.php`, `config/filesystems.php`, `config/documents.php`, storage services and download controllers. No migration was executed; no database was queried.

---

## 1. Schema inventory

- **54 migrations**, all additive in intent (`database/migrations`).
- Base tables: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (`0001_01_01_000000`–`0001_01_01_000002`).
- Domain tables: site contents, documents, document shares, document activities, document versions, folders, folder placements, pinned folders, document requests/offers, committee requests + activities, guest requests/grants/deliveries, notifications, security audit events.
- Archive/soft-state fields rather than destructive deletes (`add_archive_fields_to_documents_table`).
- Database-enforced sibling uniqueness: `folders_sibling_key_unique` on `folders.sibling_key` (SHA-256 of scope, committee, owner, parent, name; NULL for archived rows) — `2026_10_30_001000_enforce_folder_sibling_uniqueness.php`, mirrored by `FolderService::assertUniqueSibling`.

**Assessment:** schema evolution is additive and consistent with the AGENTS.md "never edit an applied migration" rule. No migration found that drops user data.

## 2. Engine compatibility

Two ledger migrations coexist:

| File | Runs when | Behaviour on mismatch |
|------|-----------|-----------------------|
| `2026_11_05_230000_create_security_audit_events_table.php` | driver `mysql` | **Throws** if version string contains `mariadb`, version `< 8.0.16`, or strict mode absent |
| `2026_11_05_220000_create_security_audit_events_mariadb.php` | driver `mariadb` | Validates MariaDB ≥ 10.6 + strict mode, uses `OCTET_LENGTH` |

Consequence (**C-2, CRITICAL**): the shipped `DB_CONNECTION=mysql` cannot be migrated against a MariaDB server. The target must use `DB_CONNECTION=mariadb`. `App\Support\DatabaseCompatibility` accepts `['mysql','mariadb']` for protected workflows with per-driver minimum versions, so application code is ready; configuration is not.

Strict mode is mandatory in both branches — a provider default of a non-strict `sql_mode` blocks migration, and relaxing it is not an acceptable workaround.

## 3. Indexing and query shape

Confirmed index-backed patterns:

- Scoping by `committee_key`, `folder_id`, `uploaded_by`, `assigned_to`, `created_by`, `status`, `due_at` in requests/documents.
- Unique keys on grant tokens/uuids and the ledger (`event_uuid`, `origin_uuid`+ordinal, request uuid).
- `Document::visibleTo()` composes committee + shares + ownership constraints; `shares` filtered by `active()` and version.

Not established in this audit: composite index coverage for the heaviest dashboard combinations (`committee_key` + `status` + `due_at` ordering) and for `document_activities` lookups by `document_id` + `created_at`. Recommend `EXPLAIN` on the dashboard and queue-listing queries with realistic row counts during staging.

## 4. Private document storage

| Aspect | Implementation | Status |
|--------|----------------|--------|
| Disk | `documents` → `storage_path('app/private/documents')`, `visibility=private`, `serve=false` | Confirmed |
| Optional S3 | `DOCUMENTS_DISK=s3` branch — private object storage possible | Confirmed |
| Public exposure | No `public/storage` route for documents; controllers stream bytes | Confirmed |
| Authorization | `visibleTo()` + policy + approved-version resolution before read | Confirmed |
| Guest access | Signed URL + throttled + transactional grant consumption with `lockForUpdate` and download caps | Confirmed |
| Version integrity | Versions stored separately; approved binary remains intact during revision; hash recorded | Confirmed at source |
| Orphans | `documents:prune-orphans` scheduled command | Confirmed existence; thresholds unverified |
| Persistence | `storage/` must survive releases; documented in DEPLOYMENT §5 | Confirmed as documentation; **no rehearsal** |

**Risk:** on shared hosting, a release deployed by copying files can wipe or shadow `storage/`. H6 must demonstrate a release that keeps `storage/app/private/documents` intact and readable.

## 5. ZIP generation

`App\Services\ZipService` creates the archive on disk (temp file) with configured file/byte caps (`DOCUMENTS_MAX_ZIP_FILES`, `DOCUMENTS_MAX_ZIP_BYTES`), per-file authorization retained, and cleanup of temp files.

**M-5 (MEDIUM):** each entry is read with `$disk->get($version->stored_path)` and added via `addFromString`, so a single file is fully materialised in memory. With a 20 MiB document cap and 256 MiB `memory_limit`, ordinary use is safe, but concurrent ZIP requests on a shared plan can exhaust memory. Consider `addFile()`/stream copy from a local path (already local on the default disk) and lower the default byte cap for the shared-host profile.

## 6. Backup, retention and growth

Documented (`docs/DEPLOYMENT.md` §8, `docs/OPERATIONS.md`): database dump + documents archive, off-host retention, restore procedure. **Not rehearsed** — no RPO/RTO measurement, no restore drill, no retention automation evidence (H-3, HIGH).

Growth drivers: document bytes (20 MiB each), `document_versions` (each revision is a full copy — no deduplication), `security_audit_events` (append-only, never pruned), `jobs`/`failed_jobs`, `sessions`, `cache`. Housekeeping exists for logs/jobs/orphans (`system:storage-housekeeping`), but the audit ledger is deliberately retention-free. Plan storage sizing and monitoring accordingly.

## 7. Failure modes to test before release

1. Migration on a clean MariaDB 10.6+ with strict mode and `DB_CONNECTION=mariadb`.
2. Missing document file on disk → graceful 404 and a logged warning, not a 500.
3. Read-only or full `storage/` → upload fails with a clear error, not a partial record.
4. Database connection loss mid-transaction → rollback and no partial ledger row.
5. Restore from backup into a clean schema with documents re-linked by `stored_path` and hash verification.
