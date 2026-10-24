# Technical readiness

## Application baseline and scope

- **VERIFIED RUNTIME:** Laravel 13.37.0 and PHP 8.5.11 were reported in this audit context. MySQL-compatible deployment is expected; local setup documentation mentions MariaDB.
- **VERIFIED SOURCE:** current document model is committee-owned; document migrations index committee, uploader and hash. A peak-query migration adds indexes for shares, requests, activities and notification ownership/read status. No folder/version/year schema exists.
- **VERIFIED SOURCE:** workflow service uses transactions, row locks and retries for selected transitions/shares; current committee authority set is hard-coded to three keys.
- **NOT TESTED:** production database engine/version, production query plans/volume, restore, backup integrity, mail provider, queue worker/scheduler health, deployment configuration and operational SLOs.

## Data and query design

Existing document list pagination/filters and scoped queries are a suitable base, not proof of folder scalability. Folder work should add indexes for `(committee_key,parent_id,state/name)` or the selected workspace model, plus `documents.folder_id`; inspect actual query plans at realistic bounded synthetic counts. Avoid N+1 in folder/document row rendering by eager-loading only authorized summaries. Counts must be scope-filtered before aggregation. If nested tree fetches are used, cap depth and result size; do not introduce unbounded recursive queries for a college-scale MVP.

MySQL/MariaDB collation and unique sibling name semantics need an explicit decision/test. A `SELECT`/application uniqueness check alone races. Validate row locks, deadlock retry, cycle check and max-depth rules under concurrent move tests. Folder authorization must not be delegated only to parent navigation; direct document streams remain under `DocumentPolicy` and folder routes need their own policy.

## File integrity, storage and lifecycle

- **VERIFIED SOURCE:** dedicated `documents` disk defaults to local `storage/app/private/documents`, `serve=false`, private visibility, no URL; configured S3 path is also private. Download controllers perform authorization and stream objects.
- **VERIFIED SOURCE:** upload extension allowlist, server-detected MIME matching and configured size limit are enforced; no malware-scanning service was established in this audit.
- **VERIFIED SOURCE:** document metadata includes stored path, MIME, byte size and hash; immutable version rows are absent. Existing destroy paths delete object before soft delete, so soft deletion is not recoverable trash.
- **DOCUMENTED CLAIM:** `docs/OPERATIONS.md` requires private-volume backups, a queue worker and scheduler in default launch posture; scale-out posture offers shared storage/cache/queue. **NOT TESTED:** current deployed adherence or successful restore.
- Keep storage keys opaque and independent from folder names. Moving a database folder pointer should not move the binary. Versioning should use immutable per-version object keys and verify hash/size on write and restore.

## Queue, sessions and notifications

Source defaults include sync queue/file cache/file session, while operations documentation specifies database-backed session/queue and worker deployment posture. Guest mail and some notifications implement `ShouldQueue`, including after-commit behavior. Do not infer delivery reliability from class declarations. Verify deployed queue connection, worker queues (`notifications,default`), retries/failure handling, encryption requirements, scheduler uniqueness and monitoring. A missing worker can leave asynchronous messages unprocessed; this was not tested against deployment.

## Tests and CI

- Targeted PHP feature run from this audit: **150 tests, 1,154 assertions passed** (command in `TEST_LOG.md`).
- A further targeted run produced a large HTML-style output and did not provide a reliable concise test summary in the transcript; it is **not counted as a verified pass**.
- Existing repository log `qa-audit/evidence/logs/phpunit-full.log` records 513 tests, 511 passed, 2 skipped, 4,359 assertions, but is historical evidence and not a fresh full-suite run in this audit.
- CI source `.github/workflows/tests.yml` includes Pint, full PHP tests, a separate Larastan job, guarded browser-smoke job and Docker build. This is source inspection only; current remote CI status was not queried.
- Existing test suite uses isolated `chs_uim_test` via `phpunit.xml`; browser scratch helper refuses destructive setup unless `APP_ENV=testing`, database is `chs_uim_test` and test user config is present.
- Do not run unguarded browser tests: the shared helper calls `migrate:fresh`. The independent probe attempt without its required DB environment refused before destructive setup; this is a safe refusal, not a product failure.

## Scale and deployment posture

For one college council, a conventional Laravel app with relational database, private storage, bounded queues and a single scheduler is proportionate; microservices are not warranted by evidence. Before a 10-committee rollout, use representative synthetic data to measure list/search queries and storage growth, test concurrent workflow/move operations, and confirm backup/restore and worker behavior. Move to S3/shared storage or Redis only when availability, multi-node operation or measured volume requires it; the code/config supports options but actual deployment is unverified.

## Migration/release rules for folders

Use additive migrations; keep folder FK nullable during deployment and backfill; preserve owner/status/share/history/request links and file hashes. Deploy code that tolerates null folder, then backfill and reconcile counts before making folder navigation default. Test against CI MySQL and supported local MariaDB. Rollback must not silently orphan or delete binaries; retain a forward migration plan if folder usage begins. Run authorization and old-link regression tests before/after migration.
