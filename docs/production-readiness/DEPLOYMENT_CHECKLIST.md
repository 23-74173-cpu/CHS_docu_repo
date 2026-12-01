# Deployment Checklist — Hostinger Premium

Derived from `docs/HOSTINGER_IMPLEMENTATION_PLAN.md` (H0–H7), `docs/DEPLOYMENT.md` and `docs/OPERATIONS.md`. **Nothing in this checklist has been executed against the target.** Checked items must be evidenced with command output or a screenshot stored with the release record.

Tier: initial single-site production release, one application instance, one MariaDB database, private local document storage, database sessions/queue, hPanel cron, authenticated SMTP.

---

## 0. Preconditions (must be true before starting)

- [ ] H1 capability capture complete: PHP 8.5 CLI + FPM path (≥ 8.4.1 hard minimum from `composer.lock`), extensions (`pdo_mysql`, `gd`, `zip`, `fileinfo`, `mbstring`, `openssl`, `curl`), MariaDB version and effective grants, cron model, SMTP quotas.
- [ ] `composer validate` passes and `composer.json` declares `php: ^8.4.1` with `config.platform.php: 8.5.0` (locked Symfony requires ≥ 8.4.1; audit H-1).
- [ ] H6 staging site on the real plan available with synthetic data.
- [ ] Written provider permission for document-management storage (or approved private object storage decision).
- [ ] Latest release artifact built off-host (`npm run build` output committed/uploaded; no Node on host).

## 1. Configuration

| Key | Required value | Note |
|-----|----------------|------|
| `APP_ENV` | `production` | disables demo committees, shortcuts |
| `APP_DEBUG` | `false` | `.env.example` ships `true` |
| `APP_URL` | `https://…` | drives signed URLs and OAuth redirect |
| `APP_KEY` | generated once, backed up | loss breaks sessions/encryption |
| `DB_CONNECTION` | `mariadb` | shipped example now `mariadb`; **`mysql` breaks the ledger migration on MariaDB and the production boot guard refuses it** (C-2) |
| `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` | provider values | least-privilege account |
| `SESSION_DRIVER` | `database` | sessions table exists |
| `SESSION_SECURE_COOKIE` | `true` | config defaults to true in production; boot refuses an explicit false (M-1) |
| `SESSION_SAME_SITE` | `lax` | keep unless cross-site needed |
| `CACHE_STORE` | `file` | scheduler uses its own DB store |
| `QUEUE_CONNECTION` | `database` | requires cron drain |
| `DB_QUEUE_RETRY_AFTER` | `180` | must exceed worker timeout |
| `MAIL_MAILER` | `smtp` | `log` loses guest mail |
| `MAIL_HOST/PORT/USERNAME/PASSWORD/ENCRYPTION/FROM` | provider values | verify sender domain |
| `SECURITY_AUDIT_ORIGIN_UUID` | fixed UUID generated once | **required in production; boot refuses missing/invalid** (C-3) |
| `TRUSTED_PROXIES` | platform edge IPs/CIDRs | **required in production; boot refuses unset, blank or `*`** (H-2) |
| `GOOGLE_CLIENT_ID/SECRET/REDIRECT_URI` | console values | redirect must match exactly |
| `UIM_ALLOW_DEMO_COMMITTEES` | `false` (unset) | never seed demo in production |
| `DEMO_LOGIN_SHORTCUTS` | `false` | |
| `LOG_CHANNEL` / `LOG_LEVEL` | `daily` / `warning` | avoid unbounded `single` log |
| `DOCUMENTS_DISK` | `local` (or `s3` with credentials) | keep private |
| `DOCUMENTS_MAX_ZIP_FILES/BYTES` | sized to plan memory | default may be high for shared host |
| `QUEUE_*`, `SCHEDULER_CACHE_*` | defaults | only change with a reason |

- [ ] `.env` created outside the web root; permissions 600; not committed.
- [ ] `APP_KEY` and `SECURITY_AUDIT_ORIGIN_UUID` recorded in the operator's secret store.
- [ ] Origin UUID generated once per dataset (`php -r 'require "vendor/autoload.php"; printf("%s\n", Illuminate\Support\Str::uuid());'`) and reused across releases; never regenerated per deploy.
- [ ] With the real production env, `php artisan config:cache` completes without `Unsafe production configuration` (the boot guard refuses a missing/invalid origin UUID, `APP_DEBUG=true`, insecure cookie, non-mariadb driver or unset/`*` proxies). If a cached config is ever unsafe, correct the env and delete `bootstrap/cache/config.php` before rebuilding; `config:clear` cannot boot.

## 2. Deploy and migrate

- [ ] Upload release (no `vendor/` rebuild on host unless Composer is available and approved).
- [ ] `composer install --no-dev --optimize-autoloader` (verify PHP ≥ 8.4.1 first).
- [ ] `php artisan migrate --force` on the staging copy first; confirm the MariaDB ledger migration creates `security_audit_events` and no MySQL branch executes.
- [ ] `php artisan config:cache`, `route:cache`, `view:cache` (and `optimize:clear` before rebuilding).
- [ ] `php artisan storage:link` (verify symlinks permitted).
- [ ] Writable directories: `storage/`, `bootstrap/cache/`, `storage/app/private/documents`.
- [ ] Verify `storage/app/private/documents` is **not** reachable by URL.

## 3. Scheduled work

- [ ] hPanel cron: `scripts/hostinger/cron-scheduler.sh` every minute.
- [ ] hPanel cron: `scripts/hostinger/cron-queue-worker.sh` every minute (nonblocking lock exits early when busy).
- [ ] Confirm `timeout` and `flock` exist in the cron sandbox.
- [ ] Confirm `system:verify-scheduler-cache` passes (cache/lock tables present).
- [ ] Observe one queued mail pass through the worker to delivery.

## 4. Data and content

- [ ] No demo or QA data seeded.
- [ ] Real committees, roster members and photos published through the CMS (empty content renders blank landing photos — M-3).
- [ ] First admin account created by an approved procedure (not by demo seeder).
- [ ] Public landing page checked at desktop and mobile widths.

## 5. Verification (blocking for release)

- [ ] Login, Google sign-in, logout, session expiry.
- [ ] Member dashboard roster visible after hydration.
- [ ] Upload → review → approve → revise → approve v2 → download both versions.
- [ ] Rejection path with reason.
- [ ] Committee request create → assign → clarify → decide → fulfilment link.
- [ ] Guest intake → review → deliver → signed download (limit) → receipt.
- [ ] Access request → offer → decision → share → revoke → denied.
- [ ] Admin: member, committee, content, analytics, oversight.
- [ ] Negative: non-committee access → 404; expired link → 403; POST without CSRF → 419.
- [ ] Security headers present on HTML and download responses.
- [ ] Private file URL direct request denied.
- [ ] Error pages 404/403/419/429/500 render correctly with `APP_DEBUG=false`.

## 6. Backup and recovery

- [ ] Nightly off-host database dump + documents archive; retention agreed.
- [ ] Restore drill into a clean schema; documents re-linked; hash spot-check.
- [ ] Record measured RPO/RTO and the responsible owner.
- [ ] Confirm the restore procedure does not require unavailable tooling on the plan.

## 7. Monitoring and operations

- [ ] Log destination and rotation verified; alert on `failed_jobs` growth and 5xx.
- [ ] Health probe (public `/up` or equivalent) configured — currently undocumented (L-2).
- [ ] Disk-usage alert at an agreed threshold.
- [ ] Named operational owner for cron/mail/database; escalation path recorded.

## 8. Rollback

- [ ] Previous release artefact retained.
- [ ] Rollback = restore previous code + `config/route/view:clear`, **not** a down-migration (migrations are additive; ledger `down()` refuses disposal).
- [ ] Documented decision point: if a release corrupts data, restore from backup instead of reverse-migrating.

## 9. Release gate

Release only when sections 0–8 are complete **and** an independent reviewer has signed the evidence record. Source inspection, local Docker runs and historical MySQL QA results are not release evidence for this platform.
