# Hostinger Premium Shared Hosting — Compatibility Audit

**Application:** CHS SC · UIM (Laravel 13.35.0, PHP 8.5, MySQL, Vite + Tailwind)
**Target hosting:** Hostinger Premium Web Hosting (shared, NOT VPS / NOT Cloud)
**Domain:** chsscuim.com
**Audit date:** 2026-10-13 (all Hostinger docs verified this date)
**Audit type:** Readiness assessment ONLY. No code, config, dependency, or database was modified.
No deployment was performed. Nothing was committed or pushed.

---

## 1. Executive summary

The application is a conventional, well-isolated Laravel 13 monolith: server-rendered
Blade views, MySQL via Eloquent, database-stored notifications, local private file
storage served through policy-checked controllers, Google OAuth via Socialite, and one
daily scheduled Artisan command. It uses **no** websockets/broadcasting, **no** incoming
webhooks, **no** shell execution, **no** Horizon, **no** Redis-only features (no cache
tags, no batches), and **nothing requiring root/sudo**.

Against Hostinger Premium shared hosting, there is **no absolute blocker**: every
requirement the app has can be satisfied on Premium either natively or with a safe,
documented configuration change. The three Premium gaps that matter — **no Redis**,
**no persistent queue workers / supervisor**, and **fixed `public_html` web root** —
all have workarounds that require **environment/config changes only, zero application
code changes**:

| # | Must-resolve condition | Change type |
|---|------------------------|-------------|
| C1 | Switch `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` from `redis` to `database` (or `file`/`sync`) | `.env` only |
| C2 | Replace persistent `queue:work` daemon with cron-driven `queue:work --stop-when-empty` (or use `sync` during the trial) | cron entry only |
| C3 | Replace persistent `schedule:work` daemon with one cron entry running `schedule:run` every minute | cron entry only |
| C4 | Bridge fixed `public_html` docroot to Laravel's `public/` via root `.htaccess` (plus `<Files .env>` deny) | deployment artifact only |
| C5 | Create `public/storage` link via SSH `ln -s` (or enable `symlink()` in PHP Configuration) | one-time server step |
| C6 | Configure production SMTP (Hostinger mailbox SMTP or external provider); do NOT ship `MAIL_MAILER=log` | `.env` only |
| C7 | Set production env hardening (`APP_DEBUG=false`, `APP_KEY`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL`, Google redirect URI for `https://chsscuim.com`) | `.env` + Google console step |

Because C1–C7 **must** be done before the app will run correctly, the verdict is
**CONDITIONALLY COMPATIBLE**. Skip any one of them and the trial will fail in
predictable ways (sessions broken without Redis, notifications never delivered without
a queue runner, assets 404 without the storage link).

**Should you spend the ~₱1,152.74 for one month?** Yes — provided you accept the
conditions above and treat the month as a *configuration shakedown* (proving the
database/file/queue/cron/HTTPS setup works), not as a final architecture. Details in
§12.

---

## 2. Actual application requirements (code evidence)

Stack facts (verified locally, 2026-10-13):

- `composer.json:9` — `"php": "^8.3"` (NOT pinned to 8.5; any 8.3+ satisfies it).
- `composer.json:10-12` — `laravel/framework ^13.17`, `laravel/socialite ^5.31`,
  `laravel/tinker ^3.0`. No `ext-*` requirements declared.
- Local runtime: PHP 8.5.8, Laravel 13.35.0 (`php artisan about`).
- `composer check-platform-reqs --no-dev` — **all pass** on PHP 8.5.8.
- `package.json` — Vite 8, Tailwind 4, `laravel-vite-plugin`; build/dev only.
  **No Node.js at runtime.** `npm run build` verified working (see §7).
- Routes: `routes/web.php` only (no `api.php`, no `channels.php`); health endpoint
  `/up` from `bootstrap/app.php:23`.
- Database: 31 migration files, ~20 tables (`users`, `documents`, `document_shares`,
  `document_requests`, `committee_requests`, `site_contents`, `notifications`,
  `jobs`/`job_batches`/`failed_jobs`, `cache`, `sessions`, etc.). Uses foreign keys
  and `json` columns only — no fulltext, enums, sets, spatial, or vector features.
- Queue: **six** notifications implement `ShouldQueue` + `onQueue('notifications')`
  with backoff `[5,30,120]` (`app/Notifications/*.php`); all delivered via the
  `database` channel only (`via => ['database']`). No `app/Jobs`, `app/Events`,
  or `app/Listeners` directories exist. One mail path (`ContactController.php:21`)
  sends **synchronously** via `Mail::send`.
- Schedule: exactly **one** business schedule —
  `routes/console.php:11` `Schedule::command('shares:expire')->daily()` (idempotent
  expiry reminders). No sub-5-minute needs. `Procfile` also declares `queue:work
  redis …` + `schedule:work`, but `docs/OPERATIONS.md:51` states the Procfile is
  reference-only.
- Storage: private committee documents live at `storage/app/private/documents`
  (`config/filesystems.php:69-76`, `serve: false`, no public URL) and are streamed
  only through policy-checked controllers (`Member/DocumentController.php:150-156`,
  `Admin/DocumentController.php`). Public uploads (profile photos, CMS images) use the
  `public` disk and **require the `storage:link` symlink**. No signed URLs /
  `temporaryUrl()` anywhere (expiry is DB-derived via `expires_at` + `ExpireShares`).
- Images: pure `ext-gd` processing (`app/Services/PortraitCrop.php:18-21,34-43`;
  re-encode to JPEG/WebP, drops EXIF). No Intervention/Imagick dependency.
- Auth: password login (`LoginRequest` with 5-attempt rate limiting) + Google OAuth
  via Socialite (`GoogleController.php`), single-domain `hd` enforcement, allowlist
  default `g.batstate-u.edu.ph` (`config/auth-google.php:16-19`). Single-session
  enforcement via `EnsureActiveSession` + `Cache::lock`/`Cache::forever`
  (`AccountSession.php:17-30`). Authorization is Policy-only (5 policies, zero
  `Gate::define`). Inline `throttle:` middleware on all sensitive POST routes.
- Infra assumptions in repo docs: `docs/OPERATIONS.md:5-9` requires MySQL 8+, Redis 6+,
  ≥1 queue worker, 1 scheduler, private S3/R2 for multi-node. These describe the
  **preferred** production topology, not hard code requirements — the code runs on
  `sync`/`database`/`file` drivers too (`phpunit.xml` and `scripts/uat.php` already
  run the full suite on `sync`+`array`/`file` drivers without Redis).

---

## 3. Hostinger Premium feature compatibility matrix

All Hostinger claims below are from **official Hostinger support/docs pages for Web
(shared) hosting**, verified 2026-10-13. Third-party blog claims are marked as such
and were NOT relied upon where they conflict with official docs.

| # | Capability | Status | Evidence (verified 2026-10-13) |
|---|------------|--------|--------------------------------|
| 1 | PHP 8.5 selectable | **Supported** | Selectable versions are 8.2 → 8.5, default 8.3. https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hostinger-hosting-plan/ |
| 2 | Laravel 13 runtime (PHP ^8.3) | **Supported** | Laravel runs on Web/Cloud plans (no root needed). https://www.hostinger.com/support/which-programming-languages-and-frameworks-are-supported-at-hostinger/ — NOTE: that page's Auto-Installer text mentions Laravel 12.x/PHP 8.2 and is stale; manual deployment (Git+SSH+Composer) is the supported path for Laravel 13. `composer check-platform-reqs` passes on PHP 8.5.8 locally. |
| 3 | Required PHP extensions (pdo_mysql, mbstring, openssl, curl, json, fileinfo, tokenizer, xml, ctype) | **Supported** | Core Laravel extensions enabled by default on Web/Cloud; OPcache/SOAP/SimpleXML/allow_url_fopen on by default. https://www.hostinger.com/support/which-php-extensions-and-configuration-options-are-supported-at-hostinger/ — `ext-gd` and `ext-zip` presence on the PHP 8.5 build is **not verified** in official docs: confirm on the account's PHP Info page before relying on `PortraitCrop` (§10 Q2). |
| 4 | Composer availability | **Supported** | Composer 1 + 2 pre-installed on Premium/Business/Cloud; use `composer2` on PHP 8+. https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/ |
| 5 | SSH access + restrictions | **Supported** | SSH on Premium and above, restricted to home directory and below; **no sudo** (VPS required for elevated commands). https://www.hostinger.com/support/1583645-how-to-enable-ssh-access-in-hostinger/ and https://www.hostinger.com/support/5634587-how-to-solve-the-most-common-errors-in-ssh-at-hostinger/ |
| 6 | Artisan via SSH | **Supported** | Follows from #5 (standard `php artisan …` over SSH; PHP binary selectable per version, e.g. `/opt/alt/phpXX/usr/bin/php`). Community Laravel-on-Hostinger guides corroborate; exact binary path must be confirmed on the account. |
| 7 | MySQL/MariaDB | **Supported** | Web/Cloud plans use **MariaDB** + phpMyAdmin, port 3306. https://www.hostinger.com/support/1583226-which-database-management-system-is-used-at-hostinger/ — exact server version is **not verified**; confirm ≥10.6 for JSON-column behavior (§10 Q1). |
| 8 | DB limits (Premium) | **Supported** | 10 databases, 3 GB each, 50 max connections/user, 200 MB import, 60 s max query time. https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/ — adequate for this app's ~20 small tables. |
| 9 | Storage (Premium) | **Supported** | 20 GB disk, 400k inodes, unlimited bandwidth, 1 CPU / 2 GB RAM. Same limits page as #8. |
| 10 | Memory/CPU/execution caps | **Supported** | PHP memory 1536 MB, max execution 360 s, max upload/POST 1536 MB (plan caps; set lower in PHP Configuration). Same limits page. App upload cap is 20 MB (`config/documents.php:17`), far below limits. |
| 11 | Cron jobs + minimum interval | **Supported** | Unlimited cron jobs on Premium; custom crontab-style schedules in hPanel (schedules run on UTC). https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/ and https://www.hostinger.com/support/1583765-how-many-cron-jobs-can-you-set-up-in-hostinger/ — 1-minute granularity is reported working by community guides, but one third-party guide claims a 5-minute floor; irrelevant here (the app's only schedule is **daily**), marked **not verified**, confirm if ever needed (§10 Q3). |
| 12 | Persistent queue worker (`queue:work` daemon / supervisor) | **Unsupported** | No supervisor/systemd on shared; background work is cron-shaped. https://www.hostinger.com/support/1583713-can-background-processes-be-executed-via-ssh-in-hostinger/ — **workaround required** (C2): cron-driven `queue:work --stop-when-empty` or `sync` driver. |
| 13 | Redis | **Unsupported** | Redis (like MongoDB/PostgreSQL) is **VPS-only**; unavailable on Web AND Cloud plans. https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/ — **workaround required** (C1): `database`/`file` drivers, fully supported by this codebase. |
| 14 | Persistent background processes / direct crontab editing | **Unsupported** | hPanel cron only; direct crontab editing is VPS-only. Same page as #12. No app impact (no daemons in code). |
| 15 | Node.js at runtime | **Not applicable** | Node.js web apps are NOT offered on Premium (only Business/Cloud+). https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/ (`Node.js websites: Not available` on Premium). The app needs no runtime Node (Vite output is static; build verified locally) — deploy `public/build` from local/CI. |
| 16 | Vite production assets | **Supported** | Static files under `public/build`; `npm run build` verified locally (§7). Build off-server, upload `public/build` (never upload `node_modules` — inode budget). |
| 17 | HTTPS / free SSL | **Supported** | Automatic free SSL on all shared plans. https://www.hostinger.com/web-hosting — app-side: set `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`; trusted-proxy behavior behind any TLS-terminating edge is **not verified** (C7/§10 Q5). |
| 18 | Subdomains / parked domains | **Supported** | Premium: 3 websites, 100 parked domains. Same limits page as #8. |
| 19 | Outbound SMTP + HTTPS (Google OAuth, external mail) | **Supported with setup** | `allow_url_fopen` on by default (Socialite HTTPS callbacks OK). Unauthenticated `mail()` is throttled; Hostinger mandates authenticated SMTP. https://www.hostinger.com/support/11393648-php-mail-limitation-explained-how-to-improve-email-delivery-with-smtp/ — server `sendmail` cap is 10/min, 100/day (limits page). Use Hostinger mailbox SMTP or an external provider (C6). |
| 20 | Backups | **Supported (weekly)** | Premium includes **free weekly** backups; daily restores are higher tiers. https://www.hostinger.com/web-hosting / pricing pages — **warning**: weekly RPO is thin for a document system; add app-level DB dumps via cron (§6). Exact retention for the PH Premium SKU is **not verified** (§10 Q6). |
| 21 | File permissions / private storage above web root | **Supported** | SSH is jailed to the home directory; app code + `storage/` live outside the served docroot while only `public/` is web-facing — the standard safe layout. Private disk (`serve:false`, no URL) never exposes files directly. |
| 22 | Symlinks (`storage:link`) | **Requires workaround** | Official file-access doc: symlinks need Premium+ (satisfied). https://www.hostinger.com/support/which-file-transfer-and-server-access-options-are-supported-at-hostinger/ — BUT `symlink()` is in the **disabled-by-default** function list (re-enableable in PHP Configuration). https://www.hostinger.com/support/3212034-how-to-enable-disabled-php-functions-in-hostinger/ — C5: either enable `symlink()` then `php artisan storage:link`, or create the link with `ln -s` over SSH (community-proven). |
| 23 | Docroot → Laravel `public/` | **Requires workaround** | Shared docroot is fixed (`public_html`); Hostinger offers no per-site docroot change on shared. Standard safe workaround (C4): keep the full app in one folder and rewrite to `public/` from a root `.htaccess` + deny `.env`. No code change. |
| 24 | Shell-exec PHP functions | **Requires workaround (none needed)** | `exec/system/shell_exec/passthru` disabled by default, re-enableable (same page as #22). The app calls none of them (verified by grep), so no action needed. |
| 25 | Git deployment integration | **Supported** | Git integration for PHP/HTML sites on Web/Cloud plans (GitHub/GitLab via hPanel). https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/ |

Shared-vs-VPS discipline kept throughout: Redis, supervisor/persistent workers, direct
crontab, `php.ini` access, and `sudo` are VPS-only and were **not** assumed available.

---

## 4. PHP 8.5 and Laravel 13 assessment

- **PHP 8.5: SUPPORTED.** Hostinger allows selecting up to PHP 8.5 (doc updated
  2026-09-15). The app requires `^8.3`, so it also runs on 8.3/8.4 — **no downgrade
  dilemma exists**: if PHP 8.5 on the account ever shows a missing extension, falling
  back to 8.4/8.3 remains dependency-compatible (verified via `composer.json:9`, no
  8.4/8.5-only syntax found in sampled `app/` code).
- **Laravel 13.35: COMPATIBLE with shared hosting.** Framework needs are
  PDO-MySQL + standard extensions (all default-on), a writable `storage/` +
  `bootstrap/cache`, and any cache/session/queue driver — the repo already supports
  `file`/`database`/`sync` (proven by `phpunit.xml` + `scripts/uat.php`, which run
  the suite without Redis).
- **OPcache:** pre-installed on Web plans, enabled per site; safe to enable after
  confirming `php artisan optimize` artifacts are rebuilt per release
  (`docs/OPERATIONS.md:49` flow, adapted: rebuild config/route/view caches after each
  `git pull`).
- **Local proof:** `composer check-platform-reqs --no-dev` passes on PHP 8.5.8;
  `php artisan route:list` renders the full route table; `npm run build` succeeds.

---

## 5. Module-by-module compatibility

**Public website** (landing `LandingController@index`, CMS `SiteContent`/draft-publish
flow, branding images on `public` disk, contact form `throttle:5,1
...[truncated 14068 chars]