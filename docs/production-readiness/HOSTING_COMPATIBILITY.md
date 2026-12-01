# Hosting Compatibility — Hostinger Premium

Target: Hostinger Premium shared hosting (managed PHP web server, MariaDB, hPanel cron, authenticated SMTP, no Docker, no persistent processes). Source of the intended architecture: `docs/HOSTINGER_IMPLEMENTATION_PLAN.md`, `docs/hostinger-premium-compatibility-audit.md`.

All statements below are source/config inspection unless marked as provider-verified. **No Hostinger account, panel, PHP binary or database was inspected during this audit.**

---

## 1. Runtime requirements derived from the lock file

| Requirement | Source | Actual | Note |
|-------------|--------|--------|------|
| PHP floor | `composer.json` `require.php` | `^8.3` **declared at audit time** | **H-1 (HIGH)**: wrong. **Remediated 24 Nov:** declared `^8.4.1` with `config.platform.php=8.5.0` and the lock hash refreshed. |
| PHP floor (real) | `composer.lock`: `symfony/console`, `symfony/http-foundation`, `symfony/routing` v8.1.9 | `>=8.4.1` | `composer install --no-dev` fails on PHP 8.3 |
| PHP used by the project | `Dockerfile` | `frankenphp:php8.5-bookworm` | Target must be 8.5 |
| Laravel | `composer.lock` | `v13.37.0` | PHP 8.5 supported |
| Node | build only (`Dockerfile` `node:22`) | — | Not needed on the host; build assets off-host |
| PHP extensions | `Dockerfile` `install-php-extensions gd pdo_mysql zip pcntl` | — | Host needs `gd`, `pdo_mysql`, `zip`, `fileinfo`, `mbstring`, `openssl`, `curl`; **`pcntl` is not required** by the cron scripts (they use `timeout` + `flock`) |

`composer.json` also omits `config.platform` at audit time, so dependency resolution silently depends on whichever PHP the operator runs. Pin it. **Remediated 24 Nov:** `config.platform.php` is `8.5.0`.

## 2. Architecture fit

| Component | Provided | Hostinger Premium | Fit |
|-----------|----------|-------------------|-----|
| Web server | FrankenPHP + Caddy (`docker/start-web.sh`) | LiteSpeed/Apache + PHP-FPM | **Not used.** Deploy `public/` as document root on the managed stack |
| Queue | `database` driver | Needs cron drain | OK via `scripts/hostinger/cron-queue-worker.sh` |
| Scheduler | `schedule:work` (container) / `schedule:run` (cron) | hPanel cron | OK via `scripts/hostinger/cron-scheduler.sh` |
| Cache | `file` default, `database` scheduler store | Local disk | OK |
| Sessions | `database` | Same DB | OK |
| Redis | Not required beyond optional store entries | Not available | OK — no dependency |
| Object storage | Optional S3 disk for `documents` | Local private disk by default | Conditional on written provider permission for DMS use (H1) |
| Node/Vite | Static assets committed under `public/css`, `public/js`, `public/build` | — | OK, but `npm run build` assets must be uploaded, not built on host |

## 3. Deployment blockers and risks

### C-2 (CRITICAL) — default DB driver breaks on MariaDB
`.env.example:28` ships `DB_CONNECTION=mysql`. `database/migrations/2026_11_05_230000_create_security_audit_events_table.php` inspects `SELECT VERSION()` and **throws `LogicException('Security audit requires compatible MySQL and strict SQL mode.')`** when the server reports MariaDB. On the Hostinger target the entire `php artisan migrate` run aborts at that migration.

Correct configuration: `DB_CONNECTION=mariadb` (connection defined in `config/database.php:55`), with the MariaDB variant `2026_11_05_220000_create_security_audit_events_mariadb.php` handling the ledger (`OCTET_LENGTH` instead of `JSON_STORAGE_SIZE`, MariaDB 10.6+ and strict-mode checks). This is implemented (`App\Support\DatabaseCompatibility`) but is **not reflected in `.env.example`** at audit time, so a literal copy of the example file fails on the target engine. **Remediated 24 Nov:** `.env.example` ships `DB_CONNECTION=mariadb`; the production boot guard refuses any other driver; `DatabaseCompatibility::driverMatchesServer()` rejects the mysql driver when VERSION() reports MariaDB.

### C-3 (CRITICAL) — required env key missing from the example file
`config/security-audit.php` reads `SECURITY_AUDIT_ORIGIN_UUID`; `SecurityAudit::insert()` throws when it is missing or mismatched. Not present in `.env.example`, `deploy/railway.env.example`, or the Hostinger checklist at audit time. Every protected mutation (upload, approval, revision, rejection, assignment, revocation, profile change, member edits) fails closed with a 500. **Remediated 24 Nov:** both example files and the checklist document the key; the production boot guard refuses a missing/invalid value before any request is served.

### H-2 (HIGH) — proxy trust
`bootstrap/app.php` keeps Laravel's `*` default when `TRUSTED_PROXIES` is unset, with an inline comment stating production should set platform CIDRs. On a shared host behind a provider proxy this must be set; otherwise IP throttles and `secure` cookie detection are spoofable if the origin is reachable directly. **Remediated 24 Nov:** the value is read from `config/app.php` after boot (so cached config and `.env` files work) and production refuses to boot when it is unset, blank or `*`.

### M-6 (MEDIUM) — public storage symlink
`docker/start-web.sh` runs `storage:link --force` and requires `public/storage`. Verify the shared host permits symlinks and `open_basedir` covering `storage/app/private`. If symlinks are refused, public assets referencing `public/storage` will 404.

### Hostinger-specific items with no evidence yet (H-6)

- CLI PHP binary path and whether it can run `artisan` long enough for `queue:work --timeout=120`.
- `flock` and `timeout` availability in the cron sandbox.
- Cron granularity (minute-level) and whether overlapping jobs are killed.
- SMTP sender domain, quotas, reputation and whether `MAIL_MAILER=smtp` can deliver to external recipients.
- MariaDB server version, `sql_mode` (strict required), InnoDB availability, grants (`CREATE`, `ALTER`, `INDEX`, plus `TRIGGER` if the ledger uses one).
- Private-directory denial over HTTP (`storage/app/private/documents` must not be reachable).
- PHP `upload_max_filesize`/`post_max_size` ≥ 25M/30M and `memory_limit` ≥ 256M.
- Maximum execution time for a 20 MiB upload plus ZIP generation.
- TLS termination and `X-Forwarded-Proto` handling (affects `secure` cookies and generated URLs).

## 4. Docker/container path

`Dockerfile`, `Dockerfile.browser`, `compose.production.yml`, `Procfile`, `railway.json` and `deploy/railway.env.example` describe container/Railway deployment. They are valid for local dev/CI but are **not the production target** and must not be presented as the Hostinger procedure. `.dockerignore` correctly excludes `.env`, `storage/`, `vendor`, `node_modules` and `public/build` — no secrets baked into images (Confirmed).

## 5. Required operator confirmations (exit criteria for H1/H6)

1. PHP 8.5 CLI + FPM, extensions `pdo_mysql`, `gd`, `zip`, `fileinfo`, `mbstring`, `openssl`, `curl`, `intl` (if used), `bcmath` (if used).
2. MariaDB ≥ 10.6 with InnoDB and strict SQL mode; effective grants recorded.
3. Cron minute-level jobs executing both hostinger scripts, nonblocking under contention.
4. SMTP delivery to an external mailbox; bounce/error path observed.
5. Private storage unreachable over HTTP; symlink and `open_basedir` behaviour confirmed.
6. Written provider permission for the document-management use of local storage, or an approved private object-storage decision.

Until 1–6 are recorded, hosting compatibility remains **CONDITIONAL / UNVERIFIED**, and the overall verdict stays NO-GO.

**H1 status (24 November 2026): BLOCKED.** No account access or account-level evidence was available, and the mandatory written document-storage permission is absent. Provider documentation indicates a conditional technical fit, but one-user/database-level grants, trusted-proxy CIDRs, PHP 8.5 CLI, cron limits, `flock`/`timeout` and symlink state remain unverified. See [H1_HOSTINGER_CAPABILITY_REPORT.md](H1_HOSTINGER_CAPABILITY_REPORT.md).
