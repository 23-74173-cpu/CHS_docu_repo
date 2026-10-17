# CHS SC · UIM — Deployment

> Verified against commit `4bc2913` (2026-10-17). **Documentation only.** No
> server was provisioned, no dependency installed, no environment changed.
>
> Companion documents: [ARCHITECTURE.md](ARCHITECTURE.md) (what the system is)
> and
> [SCALABILITY_AND_PERFORMANCE_AUDIT.md](SCALABILITY_AND_PERFORMANCE_AUDIT.md)
> (concurrency, load testing, load-balancer decision, horizontal scaling).
> Platform-specific operator notes remain in
> [RAILWAY_DEPLOYMENT.md](RAILWAY_DEPLOYMENT.md) and
> [OPERATIONS.md](OPERATIONS.md).

## 1. Purpose

This is the deployment reference for the **recommended** hosting model for a
small student council, plus the prerequisites that must hold before any
release. It describes a single-VPS layout in detail because that is the
simplest cost-effective architecture that meets the observed need (see the
audit's load-balancer assessment). Railway remains a supported alternative and
is documented separately.

## 2. Topology options

| # | Option | Summary | When it fits |
| --- | --- | --- | --- |
| A | **Single VPS (monolith)** | One Nginx + PHP-FPM + MySQL box running web, one queue worker, one scheduler. Local private documents disk. | The default for this project. |
| B | **Single VPS, optimized** | Option A plus OPcache tuning, Redis (or tuned DB) for cache/session/queue, tuned PHP-FPM/MySQL, external uptime monitoring. | Growth in traffic on the same box, or DB-cache contention. |
| C | **Multiple app servers + load balancer** | N app replicas behind an LB, external managed DB, shared cache/session/queue, **shared object storage** for private documents. | Only when measured load or availability needs require it (§9). |

Option A and the optional Option B tuning are the recommendation. Option C is
documented so the decision is explicit and reversible, not as a default.

## 3. Recommended single-VPS reference configuration

Baseline sizing (acceptable for a council of hundreds of accounts with low
concurrency; see the audit for why load is naturally low):

| Resource | Minimum | Comfortable |
| --- | --- | --- |
| vCPU | 1 | 2 |
| RAM | 2 GB | 4 GB |
| Disk | 20 GB SSD | 40 GB SSD |
| OS | Ubuntu 24.04 LTS (or equivalent) | same |

Stack on the box:

- **Nginx** as TLS terminator and reverse proxy to PHP-FPM.
- **PHP-FPM 8.5** with `opcache`, `gd` (JPEG support, for portrait/`images:optimize`),
  `pdo_mysql`, `zip`. `intl`/`bcmath` only if a dependency requires them.
- **MySQL 8** (same host) with a dedicated database and least-privilege user.
- **one queue worker** and **exactly one scheduler** as systemd services.

> `gd` is required by `php artisan images:optimize` and by portrait cropping.
> Confirm it is installed on the host that runs that command
> (`php -m | grep -i gd`).

### 3.1 Application layout

```text
/var/www/uim/
  current -> releases/<timestamp>   # symlink swap for atomic releases
  releases/<timestamp>/
  shared/
    .env
    storage/            # LARAVEL_STORAGE_PATH target (persistent)
```

Keep `storage/` (private documents, logs, framework cache) **outside** the
release directory and point `LARAVEL_STORAGE_PATH` at it, so releases never
clobber uploads. This mirrors the Railway Volume guidance.

### 3.2 Build and release

```sh
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci && npm run build            # produces public/build
php artisan migrate --force        # additive only; never migrate:fresh
php artisan optimize               # config/route/view/event cache
php artisan storage:link --force
```

`npm run build` output (`public/build`) is committed to the release directory;
the app serves prebuilt assets and does not need Node at runtime.

### 3.3 PHP configuration (deployment prerequisites)

The shipped container and default PHP settings do **not** satisfy this
application's upload expectations. Set these on the host / in the image:

| Setting | Required value | Why |
| --- | --- | --- |
| `upload_max_filesize` | ≥ `DOCUMENTS_MAX_KB` (default 20 MB) | default is 2 MB; uploads over it are discarded before validation |
| `post_max_size` | ≥ `upload_max_filesize` + multipart overhead | default is 8 MB |
| `memory_limit` | 256 MB (128 MB is the current default) | uploads, GD image work, large admin pages |
| `opcache.enable` | On | immutable releases |
| `opcache.validate_timestamps` | `0` in production | avoid per-request stat calls |
| `opcache.memory_consumption` | 128–192 MB | enough for the framework + app |
| `realpath_cache_size` | ≥ 4096 K | many include paths |

`StoreDocumentRequest` already converts an over-limit upload into a friendly
error instead of a bare 413/required failure, but the file still never
arrives — so raising the limits is a **prerequisite**, not a nice-to-have.

The Google Forms import body limit (`config/guest_forms.php`
`max_body_bytes = 8 MB`) also equals the default `post_max_size`; raise
`post_max_size` so import webhooks with small attachments are not truncated at
the web server/PHP boundary.

### 3.4 PHP-FPM pool

```ini
pm = dynamic
pm.max_children = <sized to RAM / ~50 MB per worker>
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500
```

Size `pm.max_children` from available RAM divided by the observed per-request
RSS (typically ~40–80 MB for Laravel). Do not exceed MySQL + OS headroom; an
oversized FPM pool that starves MySQL is slower, not faster.

### 3.5 MySQL

```ini
innodb_buffer_pool_size = <~50–70% of RAM>
innodb_flush_log_at_trx_commit = 1     # durability for documents/shares
slow_query_log = 1
long_query_time = 1
```

Because sessions, cache, and jobs share this database by default, watch
connection count and the cache/jobs tables under load.

### 3.6 Nginx

- Terminate TLS (certbot/Let's Encrypt); redirect HTTP → HTTPS.
- `client_max_body_size` ≥ `post_max_size` (else uploads fail at Nginx first).
- Proxy `fastcgi` to the PHP-FPM socket; set
  `fastcgi_read_timeout`/`fastcgi_send_timeout` with headroom for large
  downloads and uploads.
- `root` = `public/`; deny `.env`, `storage/`, `vendor/`, `.git`.

### 3.7 systemd services

```ini
# uim-worker.service
ExecStart=/usr/bin/php /var/www/uim/current/artisan queue:work database \
  --queue=notifications,default --sleep=1 --tries=3 --backoff=5,30,120 \
  --timeout=120 --memory=128 --max-time=3600
Restart=always
```

```ini
# uim-scheduler.service
ExecStart=/usr/bin/php /var/www/uim/current/artisan schedule:work
Restart=always
```

**Exactly one scheduler.** `guest-deliveries:expire` uses
`withoutOverlapping()`, but a second concurrent scheduler is still a
correctness hazard for reminders and other tasks (see the audit's findings).

## 4. Configuration reconciliation: database vs Redis

**Decision: use the database drivers.** `.env.example`,
`deploy/railway.env.example`, this guide, [OPERATIONS.md](OPERATIONS.md), and
[RAILWAY_DEPLOYMENT.md](RAILWAY_DEPLOYMENT.md) now all use **database**
sessions, cache, and queue ("Redis is not required") as the default launch
posture. Redis is listed only as an optional scale-out override.

The database drivers are dependency-free, need no extra service to run, and are
already what the tests and Railway guide exercise. Treat Redis as an
**optional optimization (Option B)** to adopt only when the database
cache/session/queue tables become a measured bottleneck — not as a
prerequisite.

## 5. Private document storage

- Default (`DOCUMENTS_DISK=local`): `storage/app/private/documents`, served
  **only** through policy-checked controller streaming. Fine on a single box.
- Any multi-server or worker-needs-the-bytes topology requires
  `DOCUMENTS_DISK=s3` with an S3-compatible private bucket (Cloudflare R2
  supported via `DOCUMENTS_S3_ENDPOINT`). **Local volumes are not shared
  between replicas.**
- The shipped `worker` and `scheduler` flows never read document bytes — no
  `ShouldQueue` class references the `documents` disk, and guest-delivery mail
  carries signed URLs served by `web` — so on a one-web-replica launch only
  `web` needs the persistent path/volume. `scripts/smoke/documents-storage.sh`
  demonstrates the cross-process contract (shared path or bucket passes; two
  private filesystems fail).
- Never make the bucket public. Downloads stay behind the controller.
- Streaming cost: every download holds one PHP-FPM request process for the full
  transfer, so a few large concurrent downloads can saturate a small pool. That
  is acceptable for the current single-box launch. The deferred scale-out path
  is a short-lived signed object-store URL (S3/R2) that the controller issues
  **after** the policy check and then redirects to, so the bytes never occupy a
  web worker. It is intentionally not implemented while `DOCUMENTS_DISK=local`;
  keep the authorization step ahead of any such redirect when it is added.

## 6. Environment variables

Set in the environment (or `shared/.env`), never in Git. Use
`deploy/railway.env.example` as the checklist. Minimum:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<host>
APP_KEY=<existing key — do not regenerate>
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning        # use debug only as a diagnostic

DB_CONNECTION=mysql
DB_HOST=... DB_PORT=3306 DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
DOCUMENTS_DISK=local

MAIL_MAILER=<smtp|log>
GOOGLE_CLIENT_ID=... GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://<host>/auth/google/callback
GOOGLE_ALLOWED_DOMAINS=g.batstate-u.edu.ph
DOCUMENTS_MAX_KB=20480
DOCUMENTS_SHARE_EXPIRY_DAYS=7
```

**Preserve `APP_KEY`.** Guest-delivery jobs are `ShouldBeEncrypted`; rotating
the key makes those payloads unreadable. Never run `key:generate` in
production without explicit approval.

## 7. Database and migrations

- Migrations are additive and reversible; run `php artisan migrate --force`.
- Never run `migrate:fresh`, `db:wipe`, or destructive seeders in production.
- Take a backup **before** every migration (§8).
- Startup scripts intentionally do **not** run migrations automatically.

## 8. Backups

| Asset | Method | Frequency |
| --- | --- | --- |
| MySQL database | `mysqldump --single-transaction` (or managed snapshot), off-host | nightly + before each release |
| Private documents | `rsync`/snapshot of `storage/app/private/documents` (or rely on bucket versioning when S3) | daily |
| Public images | `storage/app/public` | daily |
| `.env` / secrets | external secret store, separate from the app backup | on change |

Store backups **off the application host**. A backup on the same VPS does not
survive host loss. Test a restore at least once; an untested backup is a
hypothesis. SQL dumps never contain file bytes — documents must be copied
separately.

## 9. Monitoring

| Signal | Source | Suggested action |
| --- | --- | --- |
| Liveness | `/up` health endpoint | external uptime check, alert on non-200 |
| Web errors | `storage/logs/laravel.log` (`LOG_LEVEL=warning`) | alert on 5xx rate; rotate logs |
| Queue health | `failed_jobs` table, worker liveness | alert on failed jobs / stopped worker |
| Scheduler | `schedule:work` service state | alert if down (expiry stops) |
| Host | CPU, RAM, disk, swap | alert on disk and memory pressure |
| Database | connections, slow query log, cache/jobs table size | investigate sustained saturation |
| Certificate | TLS expiry | renew via certbot |

## 10. Release checklist

1. Back up the database and documents.
2. Build the release (`composer install --no-dev`, `npm ci && npm run build`).
3. Swap the symlink atomically; ensure `shared/storage` is untouched.
4. `php artisan migrate --force`.
5. `php artisan optimize`; restart `uim-worker` (and confirm one scheduler).
6. Smoke test: `/up` = 200, landing page, a member login, a document
   download, a queued notification processed, and (if configured) a Google
   sign-in.
7. Watch logs and `failed_jobs` for one full queue cycle.

## 11. Rollback

- Keep the previous release directory; re-point the symlink to roll back code.
- Migrations here are additive, so a code rollback normally needs no schema
  rollback. If a migration must be reversed, run `migrate:rollback` **only**
  after confirming no new data depends on it, and only with a fresh backup.
- Restart the worker after any rollback so it stops running new-job code
  against an old schema.

## 12. Multi-server prerequisites (summary)

Do **not** add a load balancer or a second app server until the audit's
conditions are met. When they are, every one of these must be true first:

1. Private documents externalized to S3/R2 (`DOCUMENTS_DISK=s3`).
2. Sessions and cache on a **shared** store (database, already shared, or
   Redis) — never per-node file cache.
3. Queue on a shared store (database works cross-node; Redis optional).
4. Identical `APP_KEY` on all nodes (encrypted jobs/cookies).
5. Exactly one scheduler; mark tasks `onOneServer()` where applicable.
6. Managed/external database sized for N app nodes.
7. LB health checks against `/up`; TLS terminated at the LB or each node.

Details and the decision criteria are in
[SCALABILITY_AND_PERFORMANCE_AUDIT.md](SCALABILITY_AND_PERFORMANCE_AUDIT.md).

## 13. Unresolved risks / TODO: verify

- **Upload limits**: fixed in the shipped image — `docker/php.ini`
  (`upload_max_filesize=25M`, `post_max_size=30M`, `memory_limit=256M`) is
  copied to `zz-uim.ini` and guarded by
  `tests/Feature/DeploymentConfigTest.php`. Re-check per host when deploying
  outside the image; the PHP-FPM/GD values in §3.3 still apply.
- **`retry_after` vs worker timeout**: fixed — the database queue `retry_after`
  is `180`s (`DB_QUEUE_RETRY_AFTER`), greater than the worker `--timeout=120`s.
- **Real mail + async-queue behavior**: `ContactMessage` and the internal
  notification/guest-delivery mailers are queued, but they have not been
  verified against a live SMTP server (tests use `MAIL_MAILER=array` /
  `QUEUE_CONNECTION=sync`). `TODO: verify` in a staging environment (async
  smoke tracked as a follow-up).
- **Redis production profile** is documented as an optional scale-out override
  (§4) but is not exercised by this repository's tests.
- **Security headers / proxy trust**: addressed — the global
  `App\Http\Middleware\SecurityHeaders` ships the baseline headers (report-only
  CSP, production-only HSTS) and `TRUSTED_PROXIES` makes proxy trust
  configurable instead of the blanket default. Not a deployment blocker at this
  scale.
- No staging environment exists in this repository, so no load or failover
  behaviour has been measured end to end.
