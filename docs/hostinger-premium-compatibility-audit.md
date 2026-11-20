# Hostinger Premium compatibility audit — CHS-UIM

**20 November 2026 · Read-only assessment · Conditional fit, not deployable unchanged.**

Scope: current `/home/joed/docu_repo_main` source and public provider documentation. No
hosting account, credentials, private storage or database was inspected; no application
boot, tests, live QA or deployment ran. Existing E2 changes were left untouched. The
configured graph was absent in this checkout, so findings were checked against source.
Appwrite and VPS are excluded from the recommendation.

## Verdict and simplest architecture

Premium can plausibly support a **small, low-concurrency institutional portal**, after
MariaDB remediation and confirmation that its document-management use is permitted.
Neither capacity nor production security has been demonstrated on the target account.

Use **one Laravel installation on Hostinger's managed PHP web server, PHP 8.5, one
InnoDB MariaDB database, private local documents, file cache, database sessions,
database queues, hPanel cron and authenticated SMTP**. Build Vite assets off-host.
No Docker, FrankenPHP, Redis, Node server or always-running worker is necessary.

## Compatibility and required changes

| Area | Finding / required action |
|---|---|
| **PHP / Laravel** | `composer.lock` pins Laravel **13.37.0**. Although `composer.json` says PHP `^8.3`, locked Symfony 8.1 packages require **PHP ≥8.4.1**; `config/database.php` also uses `Pdo\Mysql` constants. Select **8.5 for web, SSH and cron**, matching the existing Docker target. Hostinger advertises 8.5 [1]; its older Laravel auto-installer examples are not a reason to downgrade this application. Confirm Composer platform requirements and PDO MySQL, fileinfo, mbstring, OpenSSL, tokenizer, ctype, DOM/XML, cURL, GD and ZIP in the actual account. |
| **BLOCKER: ledger migration** | `database/migrations/2026_11_05_230000_create_security_audit_events_table.php:11–20` explicitly requires the `mysql` driver and rejects any MariaDB server. Its CHECK constraint uses **`JSON_STORAGE_SIZE()`**, unavailable in MariaDB [8]. A normal fresh migration therefore fails. Commission a reviewed MariaDB schema/install path retaining ledger constraints, uniqueness and atomic writes. A later additive migration alone cannot repair an earlier migration that refuses. Preserve applied/historical migrations; do not silently skip the ledger or run `migrate:fresh`. **H2 implementation (20 November 2026):** `App\Support\DatabaseCompatibility` provides a single narrow predicate replacing MySQL-only driver checks in `SecurityAudit`, `ProtectedCommand`, `ProtectedAction` and `MemberAccountChanges`. A separate MariaDB fresh-install migration (`2026_11_05_220000_create_security_audit_events_mariadb.php`) uses `OCTET_LENGTH` instead of `JSON_STORAGE_SIZE`, validates MariaDB 10.6+ and strict SQL mode, and records the original migration as applied. The original MySQL migration is preserved untouched. |
| **BLOCKER with native MariaDB driver** | `SecurityAudit`, `ProtectedCommand`, `ProtectedAction` and `MemberAccountChanges` explicitly reject driver names other than `mysql`. Merely setting `DB_CONNECTION=mariadb` breaks protected workflows. A reviewed compatibility change must admit validated MariaDB/InnoDB while preserving exact-connection, row-lock and transaction checks. The MySQL connector can talk to MariaDB but does **not** remove the migration/version/function incompatibilities. |
| **Other schema / SQL** | Existing `utf8mb4_unicode_ci` is suitable. Verify foreign keys, JSON object/size checks, strict mode, indexed generated folder sibling keys (`2026_10_30_001000…`), root-owner normalization and `FolderService::personalRootFor()`'s `GET_LOCK`/`RELEASE_LOCK` on the supplied MariaDB version. Replace binary-JSON sizing with an explicitly reviewed MariaDB equivalent, e.g. serialized-byte limits using `OCTET_LENGTH`, not a claim of identical storage semantics. Application JSON limits already exist in `SecurityAuditEventData`. |
| **Privileges / triggers** | No trigger creation was found in application migrations; the ledger design explicitly excludes triggers. Trigger/SUPER/GRANT/global metadata privileges are **not normal application prerequisites**. Migrations need schema DDL; runtime needs domain/session/job CRUD and ledger SELECT/INSERT. Hostinger user/table-grant control is **TODO: verify**, not assumed available or impossible. Prefer separate migration/runtime users if supported. |
| **Cache** | Use **`CACHE_STORE=file`** on persistent, private, writable storage shared by web and cron. `ActorStepUp:45–59` accepts file/Redis/Memcached only; database cache makes proof-protected actions return unavailable because failure counters must survive rollbacks. Do **not** copy `CACHE_STORE=database` from `compose.production.yml`. Redis-default comments in config are recommendations, not runtime requirements. Verify file locks work across web/CLI; do not clear security counters during routine cache maintenance. |
| **Sessions** | **`SESSION_DRIVER=database`** works with existing session tables. Keep `AccountSession` locks and authoritative `users.active_session_id` revocation checks; neither Redis nor a separate session server is required. Preserve HTTPS-only, HttpOnly, SameSite cookies and stable `APP_KEY`. |
| **Queue** | Use **`QUEUE_CONNECTION=database`**, not Redis. Jobs/notifications use **`notifications`** as well as `default`; a default-only consumer leaves work stuck. Replace the persistent Docker worker with a non-overlapping, short-lived cron consumer of both queues. Bound jobs/time/memory to verified host CLI limits, with `retry_after` longer than the longest actual job/worker execution. `SendGuestDelivery` has a 60-second timeout and **one try**: preserve its failure/uncertain-outcome behavior; do not bulk-retry mail. Verify CLI process/PCNTL timeout support before choosing worker limits. Synchronous queues are simpler but change latency, failure and retry behavior, so are not the preferred workflow-preserving default. |
| **Scheduler** | `routes/console.php` expires shares daily and guest deliveries hourly. One minute-based hPanel `schedule:run` cron replaces the scheduler container. Preserve `withoutOverlapping`; select a **separate database scheduler mutex store** (e.g. reviewed `Schedule::useCache('database')`) for the existing `onOneServer` contract while leaving application proof counters on file cache. No database EVENT scheduler is needed; Hostinger does not provide it [3]. |

### Audit security simplification

Keep `SecurityAudit`'s required success insert **inside the owning business transaction**,
post-rollback observations, model mutation guards, policy checks, actor proof and the
operator-provisioned `SECURITY_AUDIT_ORIGIN_UUID`. Removing the ledger would break
protected operations, not merely reduce logging.

If table-restricted runtime grants cannot be provided, the simplest fallback is an
**application-enforced append-only audit log**, with restricted hosting-account access
and independent off-host backups. This needs a separately documented owner acceptance
of reduced database tamper resistance: model guards do not stop raw SQL, a compromised
database credential or a hosting administrator. Do not advertise immutability or replace
missing grant isolation with an untested trigger scheme. Existing
`deployment_append_only` and the 30 event-completeness cases remain **NOT VERIFIED**;
this report does not amend E2 evidence or approve weaker implementation/tests.

## Private documents and storage limits

- **Keep the existing design:** `config/filesystems.php:50–75` stores documents in
  `storage/app/private/documents`, without public serving. Member downloads scope the
  lookup and apply policy checks; guest downloads validate signature, token, approval,
  expiry, revocation and download count under locks. These standard PHP streams work
  without FrankenPHP, X-Sendfile or public document URLs.
- Serve **only `public/`**. Keep application source, configuration, logs and all private
  files outside `public_html`; link only `storage/app/public` for public media. Confirm
  document-root/symlink/open_basedir support. If a public-directory mapping is unavailable,
  use a reviewed public-only layout with adjusted entry-point/public-path configuration,
  never expose the whole project behind a root rewrite. Exclude authenticated pages,
  downloads and signed URLs from full-page/CDN caching and redact tokens from access logs.
- **Hosting-policy gate:** the support page allows modest file sharing [6], but the
  hosting agreement prohibits file repositories/archives, anonymous file dumps and
  off-site backups stored on the account [7]. Obtain **written confirmation** describing
  CHS-UIM's private committee documents, retained versions and controlled guest delivery.
  A disk quota alone does not establish permission. If refused, local document storage
  is blocked; private external object storage is a separate cost/dependency decision,
  not Appwrite or VPS. The configured S3 branch alone is insufficient: its Flysystem S3
  adapter is not installed in the current production lock.
- Existing document uploads default to **20 MiB**, committee attachments to 10 MiB.
  Align PHP POST/upload/temp-space limits and request file counts with these workflows;
  do not raise application limits to the advertised hosting maximum. Versions, public
  photos, temporary ZIPs, logs and cache all consume quota/inodes.
- **Required resource hardening:** `FolderController::download():39–59` loads the full
  result set and each file into memory to build a ZIP. Add reviewed aggregate file/count
  bounds and disk-backed/streamed archive generation with private temporary-file cleanup;
  preserve per-document authorization. Large folder downloads are unsafe to promise on
  shared hosting unchanged.

## Resource budget and operations

Hostinger's current **v6 Premium** table [2] lists **1 CPU, 2 GB account RAM, 20 GB disk,
400,000 inodes, 40 PHP workers, 50 DB connections/user and a 3 GB database limit**.
It also lists 12,288 KB/s I/O, 16 MB DB packets, 60-second query / 300-second statement
limits and a 200 MB database import limit. **TODO: verify the purchased plan's version,
region and hPanel limits**; these are published ceilings, not guaranteed throughput or
concurrent-user capacity. PHP per-process maxima are not extra account RAM.

Monitor database/ledger growth, disk/inodes, queue age/failures, cron success and 503s.
Use rotating `daily` logs, bounded job retention and an approved audit retention policy;
do not prune the ledger casually. Keep headroom for uploads/ZIPs and releases. Store
coordinated database + private-file backups **off-host**, protect `APP_KEY`, and plan a
restore check. Premium's weekly backups are not a sufficient sole recovery plan.
Use authenticated SMTP with verified sending limits/SPF/DKIM, not PHP mail (published
server-mail limit: 10/minute, 100/day). Preserve queued-versus-delivered semantics.

## Deployment without containers

Prepare a production artifact off-host using the locked Composer dependencies
(`--no-dev`) and Vite build; include `vendor` and `public/build`, not development tools,
QA scripts/evidence, `node_modules` or copied local configuration caches. Upload via
SFTP/SSH. Premium includes restricted SSH [4], not root access.

Before any separately authorized launch: configure production HTTPS/URL and Google OAuth
callback/domain restrictions, disable debug/demo shortcuts, protect stable secrets,
confirm writable storage/bootstrap cache and correct public paths, and configure trusted
proxies for the actual Hostinger edge (current bootstrap defaults to `*`). Rebuild
Laravel caches on the target using the selected PHP. Apply only the reviewed MariaDB
install/migration path with backup and maintenance controls; do not run the generic
Composer `setup` script blindly. Configure cron and SMTP before workflow acceptance.

**Unnecessary production requirements:** Docker/Compose volumes and ports, FrankenPHP/
Caddy, systemd/Supervisor services, Redis, a resident scheduler, MySQL root/server tuning,
OS-user witness separation and the 3316 E2 container/custody/runner machinery. The latter
remain valid isolated QA controls, **not** instructions to remove or bypass pending gates.
Appwrite migration and a VPS provisioning project are unnecessary.

**Release gates (future authorization only):** reviewed MariaDB changes and disposable
compatibility verification; confirmed storage-policy permission and account capabilities;
private-path/authorization checks; working bounded queue/expiry cron; SMTP, backups and
small representative load/ZIP checks. This audit authorizes none of those executions.

## Public references

Checked 20 November 2026; account-specific facts remain unverified.

1. [Hostinger PHP versions](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hostinger-hosting-plan)
2. [Hostinger plan limits](https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger)
3. [Database capabilities](https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger) / [MariaDB version identification](https://www.hostinger.com/support/how-to-check-your-database-version-in-phpmyadmin-at-hostinger)
4. [Premium SSH access](https://www.hostinger.com/support/1583645-how-to-enable-ssh-access-in-hostinger)
5. [Cron availability](https://www.hostinger.com/support/1583765-how-many-cron-jobs-can-you-set-up-in-hostinger) / [Background-process capabilities](https://www.hostinger.com/support/which-server-capabilities-are-supported-at-hostinger)
6. [File-sharing support](https://www.hostinger.com/support/which-media-compression-and-web-applications-are-supported-at-hostinger)
7. [Hosting agreement, §§4–5](https://www.hostinger.com/legal/hosting-agreement)
8. [MariaDB migration guide: JSON differences](https://mariadb.com/resources/white-papers/bridging-the-gap-mysql-to-mariadb-migration-guide)
