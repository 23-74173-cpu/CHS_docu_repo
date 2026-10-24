# Staging Readiness

## Verdict
**CONDITIONALLY READY FOR STAGING**. The approved local schema update, automated regression checks, cache fix, responsive/CSP verification, and client-observed normal-app navigation are complete. All 18 inventoried browser suites have final passing evidence. This is not production approval.

## Normal database migration and backup
- Normal DB identity: `chs_uim`, local MariaDB on `omarchy:3306`.
- Backup: `/tmp/opencode/chs-uim-backups/chs_uim-2026-10-17-pre-fulfillment.sql.gz`.
- Size: 17,748 bytes. SHA-256: `a48e13d4c693239f2aa9a2f07c0abd26113f57acd6a0fe41724b11ad02caca38`.
- Backup gzip CRC passed; SQL structure contained CREATE TABLE and migration INSERT statements. No restore was performed (no separate restore target was approved).
- Approved action: normal `php artisan migrate --force --no-interaction`; exit 0. Exactly the four pending migrations applied in batch 18: `2026_10_17_011008`, `011311`, `011603`, `012000`. No `migrate:fresh`, seed, rollback, or manual SQL patch.
- `php artisan migrate:status`: all 4 show Ran. `delivered_at`, fulfillment, prepared/requested document links, ack fields, new FKs, and `due_at` index exist.
- Pre/post row counts unchanged: guest_requests 4; guest_delivery_grants 1; guest_delivery_attempts 1; document_requests 1; committee_requests 2; users 18.

## Normal app and cache
- Client manually confirmed authenticated navigation on port 8000 was healthy after migration/cache recovery. This is explicitly **client-observed manual verification**, separate from automated checks.
- Exact poisoned file-cache entry for key `ui.share-alerts.38.18200751853c` removed; sessions/unrelated cache untouched. `PortalIndicators` now caches ordered share IDs and rehydrates current models. Focused tests 8/8 passed.
- Automated public health/login checks returned 200 after startup config was corrected. Port-8000 authenticated credential-based browser verification was not performed to avoid handling client credentials/session state.

## Staging-only / unverified
Live Google OAuth callback, SMTP delivery, background worker execution, FrankenPHP runtime, production CDN/font policy, backups/restores under operations procedure, and real recipient mail delivery remain **UNVERIFIED**. Validate them in authorized staging before release. No production secrets were accessed, and no deployment occurred.

## Revision / worktree
- Tested HEAD: `c9697fca5307e0e7ebf3c4b62c780bca22cc2117`.
- Tested worktree: **dirty**; extensive pre-existing and remediation modifications remain. Evidence applies to the working tree as tested, not HEAD alone.
- No commit, push, or deploy.
