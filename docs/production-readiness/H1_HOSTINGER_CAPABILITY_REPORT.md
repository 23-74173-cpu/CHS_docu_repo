# H1 — Hostinger Premium Capability Report

**Date:** 24 November 2026
**Scope:** H1 read-only capability verification for the intended Hostinger Premium shared-hosting environment.
**H1 verdict:** **BLOCKED** — account-level evidence and mandatory written permission are absent.
**Production:** **NO-GO.** H6 staging was not started; no deployment activity occurred.

---

## 1. Method and evidence limits

Read: `AGENTS.md`, `docs/HOSTINGER_IMPLEMENTATION_PLAN.md`, `docs/hostinger-premium-compatibility-audit.md`, `docs/H1-HOSTINGER-ACCOUNT-CHECKLIST.md`, `docs/production-readiness/`, and the P0-1 validation report.

Checked the local environment for a Hostinger account session, hPanel CLI, API token, saved configuration, or SSH entry. **None was available to this agent.** No hPanel, SSH, phpMyAdmin, SMTP, DNS, SSL, cron, or database connection was made. No account setting, file, database, cron job, user, or site was created or changed. No credentials were read.

Provider claims below come from official Hostinger support and legal pages fetched on **24 November 2026**. They are **not** account evidence and do not prove the purchased plan, region, version, or current usage.

### Evidence classes used

| Class | Meaning in this report |
|---|---|
| **VERIFIED** | Direct evidence from the actual hosting account (hPanel screenshot, SSH/phpMyAdmin output, support confirmation tied to the account). |
| **DOCUMENTED** | Official Hostinger documentation supports the capability; the account value is still not observed. |
| **UNVERIFIED** | Requires account-level confirmation; documentation is absent, ambiguous, or not plan-specific. |
| **UNSUPPORTED** | Documented as unavailable or incompatible for this plan type. |

**No row in this report is VERIFIED.** The matrix therefore cannot support an H1 PASS.

---

## 2. Executive result

- Official documentation indicates a **conditional technical fit** for a small, low-concurrency Laravel portal: PHP 8.5 is selectable, MariaDB/InnoDB and PDO/pdo_mysql are supported, SSH and cron exist, SMTP is available, and 20 GB disk / 400k inodes / 3 GB database are plausible for the stated scale.
- **Critical blocker:** the Hostinger hosting agreement prohibits using the service as a “repository or storage for files” and prohibits file dump/mirror scripts. CHS-SC UIM is a document-management system. It is not an anonymous file dump, but the broad storage clause requires **written provider permission** before the architecture can be accepted. None exists.
- **Security-control limitation:** Web/Cloud databases support **one user per database**, and hPanel permissions are **database-level**, not table-level. The planned ledger migration/runtime separation and table-restricted `SELECT, INSERT` grants cannot be implemented as designed. The accepted fallback is application-enforced append-only auditing; the owner must explicitly accept the reduced tamper resistance on this account.
- **Unresolved production guard value:** the production configuration guard requires explicit trusted proxies, but Hostinger does not publish edge proxy CIDRs. The account must confirm whether a proxy sets `X-Forwarded-*`, or the owner must approve a no-proxy sentinel value.
- **Other account-level gaps:** PHP 8.5 CLI binary, full extension list, MariaDB version/`sql_mode`, cron minimum interval and process limits, `flock`/`timeout`, SMTP quota, symlink enablement, private-path isolation, and staging slots.
- **H6 staging** is technically feasible as a **manual second website/subdomain + second database** on Premium (3 websites, 10 databases), but Premium has no managed staging feature and no separate resource pool. H6 must not start until H1 is resolved and separately authorized.

---

## 3. Capability matrix

`DOCUMENTED` means the provider documentation supports availability. It does **not** mean the purchased account has been observed.

### 3.1 Runtime and PHP

| ID | Requirement | Status | Evidence / documented value | Account gap / consequence |
|---|---|---|---|---|
| H1-01 | PHP 8.5 selectable for the website | **DOCUMENTED** | PHP versions page: selectable 8.2 up to **8.5**; new sites default to 8.3; patches applied automatically. | Confirm the purchased site is set to 8.5 via PHP Configuration / PHP Info. |
| H1-02 | PHP 8.5 for CLI, SSH, cron and queue | **UNVERIFIED** | Composer support page: SSH/Composer uses the **plan default** PHP, not the website-selected version; an explicit binary can be called as `/opt/alt/[php-version]/usr/bin/php`. The docs show `php84`, not `php85`. | Run `php -v` and `/opt/alt/php85/usr/bin/php -v`; pin the working 8.5 binary in every cron/queue command. |
| H1-03 | PDO and pdo_mysql | **DOCUMENTED** | Database support page: “both PDO and pdo_mysql are fully supported.” | Confirm with `php -m` / PHP Info. |
| H1-04 | gd, zip, fileinfo, mbstring, openssl, curl, dom/xml, tokenizer, ctype, session, iconv | **UNVERIFIED** | Hostinger says most extensions are enabled by default, but does not publish a complete plan-specific list. PHP Info shows active extensions. | Capture PHP Info > extensions; compare with `composer check-platform-reqs` in H6. |
| H1-05 | PHP web limits | **DOCUMENTED** | Web Premium v6: 1,536 MB memory / POST / upload; 360 s execution and input; 40 PHP workers; 196 MB OPcache. | Account usage and actual worker saturation are unverified. |
| H1-06 | PCNTL / POSIX | **UNVERIFIED** | Not documented; `proc_open` is disabled by default on Web/Cloud. Do not assume PCNTL or POSIX. | Verify `extension_loaded('pcntl'/'posix')`; design queue/cron without persistent daemons. |
| H1-07 | SSH / CLI access | **DOCUMENTED** | Premium and above can enable SSH; access is restricted to the home directory and below; Composer 2 is preinstalled. | Confirm SSH is enabled for the account; do not enable it during H1 without owner action. |
| H1-08 | `timeout`, `flock`, `zip`, `unzip`, `mysqldump`, `rsync` | **UNVERIFIED** | Common SSH commands page documents zip/unzip/mysqldump/rsync; `timeout` and `flock` are not listed. | Run `command -v timeout flock` and version checks. H3 queue/scheduler overlap guards depend on `flock`/`timeout`. |
| H1-09 | Composer 2 | **DOCUMENTED** | Preinstalled on Premium; build assets off-host is still preferred. | Not an H1 blocker. |

### 3.2 Database

| ID | Requirement | Status | Evidence / documented value | Account gap / consequence |
|---|---|---|---|---|
| H1-10 | MariaDB engine | **DOCUMENTED** | All Web/Cloud plans use **MariaDB**, not MySQL. | Confirm `DB_CONNECTION=mariadb` is used in production; MySQL remains QA-only. |
| H1-11 | MariaDB ≥ 10.6 | **UNVERIFIED** | Version-check article’s example is MariaDB **11.8.9**; this is documentation, not the account’s version. | Run `SELECT VERSION();`. |
| H1-12 | InnoDB | **DOCUMENTED** | InnoDB is supported; imported MyISAM tables are auto-converted. | Confirm `SHOW ENGINES` and default engine. |
| H1-13 | Strict SQL mode | **UNVERIFIED** | Laravel’s `mariadb` connection uses `strict => true`, which sets strict session modes; the ledger migration checks the session. Hostinger’s server default is not documented. | Confirm `@@SESSION.sql_mode` through the application connection; do not rely on the global default. |
| H1-14 | `utf8mb4`, `GET_LOCK`, JSON/`OCTET_LENGTH` | **UNVERIFIED** | MariaDB features, but not account-tested. | Verify charset/collation and an advisory lock probe. |
| H1-15 | Separate migration and runtime database users | **UNSUPPORTED** | “Each database supports one database user… If you require multiple users, consider a VPS plan.” | One credential must hold migration and runtime rights. Revoke DDL permissions after migrations if operationally acceptable, then re-grant for the next migration. |
| H1-16 | Table-level ledger grants (`SELECT, INSERT` only) | **UNSUPPORTED** | hPanel permissions are database-level checkboxes; no table-level grant control is documented. | Accept application-enforced append-only auditing, or change the architecture. `deployment_append_only` remains **NOT VERIFIED**. |
| H1-17 | Database limits | **DOCUMENTED** | Web Premium v6: 10 databases; 3 GB each; 50 connections/user; 16 MB packet; 300 s statement; 60 s query; 200 MB import. | Account usage and ledger growth are unverified. |
| H1-18 | Database backup/restore | **DOCUMENTED** | Provider backup restore covers databases; weekly/two-week retention, daily only if included in the purchased plan. | Confirm the account’s backup frequency and restore procedure; provider backup is not the off-host backup. |

### 3.3 Cron, queue and SMTP

| ID | Requirement | Status | Evidence / documented value | Account gap / consequence |
|---|---|---|---|---|
| H1-19 | Cron job count | **DOCUMENTED** | Premium and above: **unlimited** cron jobs (Single: 2); the hosting agreement’s fair-use paragraph mentions a 400-cron cap. | Confirm the plan is Premium and not a legacy/Single variant; the application needs only a few jobs. |
| H1-20 | Cron minimum interval | **UNVERIFIED** | Cron setup supports a custom cron schedule, expressed in UTC. No documented minimum interval. | Inspect the UI/support answer. If the minimum is above one minute, queue latency and scheduler cadence change. |
| H1-21 | Cron runtime and process limits | **UNVERIFIED** | Hostinger documents that cron/background tasks consume CPU/RAM and can be terminated from Resource Usage, but does not publish a PHP/custom-cron maximum runtime, concurrency, overlap or kill policy. | Ask support for max runtime, concurrency, overlap behaviour and kill policy. Wrap jobs in `timeout`. |
| H1-22 | Overlap protection (`flock`) | **UNVERIFIED** | Not documented. H3 scripts use `flock` and a bounded `timeout`. | Verify binaries; if absent, use a PHP/DB atomic lock and bounded execution. |
| H1-23 | Database queue drained by cron | **UNVERIFIED** | Platform primitives are documented (PHP CLI, MariaDB, cron), and a database queue plus `queue:work --once`/bounded worker is the intended architecture; Hostinger does not document Laravel queue behaviour. | H6 runtime. Confirm CLI PHP, DB, `timeout`, and cron interval first. |
| H1-24 | Scheduler mutual exclusion | **UNVERIFIED** | Database cache store plus `schedule:run` is the intended application design; MySQL event scheduler is unavailable, so cron is the only trigger. | Confirm `cache_locks` migration and DB cache store in the deployment. |
| H1-25 | Authenticated SMTP | **DOCUMENTED** | `smtp.hostinger.com`; port **465 SSL** or **587 TLS**; authentication uses the full mailbox address and mailbox password; port 25 is closed on Web/Cloud. | Confirm a mailbox exists and SMTP egress works; do not send during H1. |
| H1-26 | SMTP quota | **UNVERIFIED** | Included/free-trial mailbox: 100 messages/day; paid Business Email: 1,000/day; server PHP mail: 10/minute and 100/day. Exact purchased mailbox plan is unknown. | Capture hPanel mailbox limits; H6 sends a controlled test. |

### 3.4 Storage, files and documents

| ID | Requirement | Status | Evidence / documented value | Account gap / consequence |
|---|---|---|---|---|
| H1-27 | Disk and inode capacity | **DOCUMENTED** | Web Premium v6: **20 GB** disk, **400,000** inodes, 12,288 KB/s I/O, unlimited bandwidth. | Account usage/headroom is unverified. Documents and versions must stay within the stated budget. |
| H1-28 | Private storage outside the web root | **DOCUMENTED** | Home-directory hosting layout; SSH is restricted to the home directory; Hostinger applies `open_basedir` protection. | Confirm the exact document-root layout and `open_basedir` scope. A private directory outside `public_html` is required. |
| H1-29 | Symlink capability | **DOCUMENTED** | Symlinks are **disabled by default** on Web/Cloud; they can be enabled by removing `symlink` from disabled PHP functions; `ln -s` is available over SSH; Agency plans do not support symlinks. | `storage:link` will fail until `symlink` is enabled. Enabling it is an account security-setting change requiring owner approval. |
| H1-30 | Symlink currently enabled | **UNVERIFIED** | No account evidence. | Check `function_exists('symlink')` and `disable_functions`. |
| H1-31 | File permissions and ownership | **UNVERIFIED** | Standard Linux hosting; no account evidence of the actual owner/group or writable paths. | Run `ls -l`, `id`, and a writable-storage check; do not change permissions during H1. |
| H1-32 | Upload, download and ZIP limits | **DOCUMENTED** | PHP 1,536 MB upload/POST, 360 s execution, 40 workers; application limits are 20 MiB documents, 4 MiB profile photos, 5–10 MiB request attachments, and a bounded ZIP (500 MiB default). | H6 must prove real upload/ZIP timing under the 360 s and worker limits. |
| H1-33 | Private URL denial | **UNVERIFIED** | Requires a deployed private file and a negative HTTP request. | H6 acceptance; do not upload files during H1. |
| H1-34 | Provider permits document-management storage | **UNVERIFIED — CRITICAL** | Hosting agreement §§4–5: the service may not be used as a “repository or storage for files” or a place to store material downloadable through other websites; file dump/mirror scripts that allow anonymous upload/download are prohibited. The system is controlled/authenticated, not anonymous, but the broad storage clause still applies. | Obtain **written** provider confirmation for this exact use case. If refused, local document storage is blocked and an object-storage decision is required. |

### 3.5 HTTPS, proxies, staging, backup and egress

| ID | Requirement | Status | Evidence / documented value | Account gap / consequence |
|---|---|---|---|---|
| H1-35 | HTTPS / SSL | **DOCUMENTED** | Lifetime SSL is free and installs automatically for hosted domains/subdomains; HTTPS is forced by default once installed. | Confirm certificate status, forced HTTPS and renewal on the account. |
| H1-36 | Trusted proxies / edge CIDRs | **UNVERIFIED** | Hostinger CDN (Business+ only) sets `X-Forwarded-For`, `X-Real-IP` and `X-Forwarded-Proto`; PHP applications generally receive a corrected `REMOTE_ADDR`. Premium cannot enable Hostinger CDN, but a platform-level proxy may still exist. Exact proxy ranges are not published. | Resolve before production: confirm whether a proxy exists and obtain CIDRs, or approve a no-proxy sentinel. The production guard requires an explicit value and rejects `*`, `0.0.0.0/0`, and `::/0`. |
| H1-37 | Managed staging environment | **UNSUPPORTED** | Hostinger’s managed staging tool is WordPress-only and requires **Business** or higher; Premium has no managed staging for custom PHP. | Use manual staging or upgrade; do not claim one-click staging isolation. |
| H1-38 | Manual staging on the existing plan | **DOCUMENTED** | Premium supports **3 websites** and **10 databases**; a subdomain can be an independent custom PHP website with its own directory and database. | Confirm website/database slots and usage. Staging shares CPU, RAM, disk and account compromise risk. |
| H1-39 | Staging slots and headroom | **UNVERIFIED** | Account usage is unknown. | Capture hPanel website/database/plan usage before requesting H6. |
| H1-40 | Provider backups | **DOCUMENTED** | Automatic backups: weekly, two weeks retained; daily only if included in the plan; downloadable; symlinks are not recreated on restore. | Confirm the actual plan’s backup frequency; provider backup is not sufficient for the required off-host backup. |
| H1-41 | Off-host backup path | **UNVERIFIED** | SSH/SFTP/rsync and database export are documented; outbound connectivity and quotas are not account-tested. | H6 must prove an encrypted off-host backup and a restore drill; do not store backups on the account. |
| H1-42 | Outbound egress | **DOCUMENTED** | Port 25 is closed; SMTP 465/587, HTTPS for Google OAuth, SSH/SFTP for off-host backup are the intended paths. | Confirm account firewall/egress behaviour in H6. |

---

## 4. Documented values and observed gaps

### 4.1 Web Premium v6 plan limits (provider documentation, 24 November 2026)

| Parameter | Web Premium |
|---|---|
| Websites | 3 |
| CPU / RAM | 1 core / 2 GB |
| Disk / inodes | 20 GB / 400,000 |
| I/O / bandwidth | 12,288 KB/s / unlimited |
| Databases | 10, 3 GB each |
| DB connections per user | 50 |
| DB packet / import | 16 MB / 200 MB |
| DB statement / query time | 300 s / 60 s |
| PHP workers | 40 |
| PHP execution / input | 360 s / 360 s |
| PHP memory / POST / upload | 1,536 MB / 1,536 MB / 1,536 MB |
| Server PHP mail | 10/minute, 100/day |
| Included mailboxes | 2 per website (Business Email free trial) |

Source: [Parameters and limits of hosting plans](https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger) (modified 24 November 2026). These are **published plan limits**, not this account’s current usage.

### 4.2 PHP

- PHP **8.2–8.5** are selectable; **8.3 is the default** for new sites; patches are automatic. The selected version applies to all websites on the plan (except AI Builder sites).
- SSH/Composer uses the **plan default** CLI PHP, not the website-selected version. The documented workaround is an explicit `/opt/alt/[php-version]/usr/bin/php` binary. The exact 8.5 path is not documented; verify it.
- PHP Info exposes the active version, extensions, options, and limits. This is the correct account evidence source.
- PDO and pdo_mysql are explicitly supported. The remaining required extensions are not published as a complete list.

### 4.3 Database

- The engine is **MariaDB** on Web/Cloud. The version-check article’s example is 11.8.9; the account version must be queried.
- InnoDB is supported; MyISAM imports are converted. The event scheduler is unavailable; cron is the alternative.
- **One user per database.** hPanel permission changes are database-level. Separate migration/runtime users and table-level grants are not available.
- Laravel’s `mariadb` connection sets `strict => true`; the ledger migration checks the session mode. This reduces dependence on the server’s global `sql_mode`, but the session value must still be confirmed.

### 4.4 Cron, queue and SMTP

- Premium: **unlimited** cron jobs (fair-use cap 400); custom cron schedule; UTC. Minimum interval, max runtime, concurrency, and overlap behaviour are not documented.
- Database queue plus cron drain avoids persistent workers. The queue’s latency is bounded by the cron interval; the scheduler must use a database-backed mutex.
- SMTP: `smtp.hostinger.com:465` (SSL) or `:587` (TLS), authenticated with the mailbox address. Port 25 is closed. Included-mailbox quotas are 100/day (free trial) or 1,000/day (paid); server PHP mail is 10/minute and 100/day.

### 4.5 Storage, staging and backups

- Symlinks are disabled by default but can be enabled; `storage:link` therefore needs an account setting change. Agency plans are the exception where symlinks are unsupported.
- `open_basedir` protection exists; the exact allowed paths must be captured. SSH is restricted to the home directory.
- Premium has no managed staging. A second website/subdomain plus a second database is the documented manual equivalent, within 3 websites / 10 databases.
- Provider backups are weekly with two-week retention, daily only if the plan includes it; symlinks are not restored. Off-host backup is required.

### 4.6 Policy

The hosting agreement’s storage and file-sharing clauses are broader than the application’s controlled document workflow. The application is **not** an anonymous file dump, but it is a document repository. **Written permission is mandatory**; marketing pages and general “file sharing” statements are not sufficient.

---

## 5. Compatibility issues

### 5.1 Critical — written permission for document storage (blocker)

**Evidence:** Hosting agreement §§4–5 prohibit using the service as a “repository or storage for files” and prohibit storing material downloadable through other websites; file dump/mirror scripts allowing anonymous upload/download are prohibited.

**Impact:** CHS-SC UIM stores private committee documents, versions, and controlled guest-delivery links. That is a document repository, even though access is authenticated and policy-checked. The clause is broad enough that a provider could treat the use case as prohibited.

**Required action:** Obtain written provider confirmation for this exact use case (private institutional documents, no public file dump, no anonymous upload, controlled delivery, stated size limits). If refused, do not deploy local document storage; make a separate architecture decision (private object storage or another provider). Do not make documents public to fit a weaker interpretation.

### 5.2 High — ledger grant isolation unavailable

**Evidence:** One database user per database; permissions are database-level.

**Impact:** The planned migration/runtime user split and table-restricted `SELECT, INSERT` ledger grants cannot be implemented. A compromised application credential has broader database rights than designed. The application-enforced append-only audit path remains, but it is weaker than database-enforced append-only grants.

**Required action:** Owner must explicitly accept the fallback for this account, or change the architecture. `deployment_append_only` remains **NOT VERIFIED**. An operational mitigation is to revoke DDL permissions after each migration and re-grant only for the next migration; document the procedure and its risks.

### 5.3 High — trusted proxies unresolved

**Evidence:** Hostinger does not publish edge proxy CIDRs. Hostinger CDN is Business+ only, so Premium cannot enable that CDN path; a platform-level proxy may still exist. CDN documentation says forwarded headers may be present, and PHP applications generally receive a corrected `REMOTE_ADDR`, but this must be confirmed for the actual site and proxy path.

**Impact:** The production configuration guard requires an explicit `TRUSTED_PROXIES` value and rejects wildcard/`/0`. A wrong value can make secure-cookie detection, URL generation, IP throttling, or audit IP capture incorrect. Trusting too much allows header spoofing.

**Required action:** Ask the provider whether a reverse proxy/CDN sets `X-Forwarded-*` for this site and obtain the exact ranges. If there is no proxy, approve a loopback-only sentinel (for example `127.0.0.1/32`) and document why it is safe. Do not use `*` or a public `/0`.

### 5.4 Medium — CLI PHP is not the website-selected version

**Evidence:** SSH/Composer uses the plan default PHP; the website-selected PHP does not change it.

**Impact:** `php artisan` under SSH or cron may run an older PHP than the website and fail the `^8.4.1` floor or behave differently.

**Required action:** Verify `/opt/alt/php85/usr/bin/php` (or the actual 8.5 path), pin it in every cron/queue command, and record the path in the deployment configuration. Do not rely on bare `php`.

### 5.5 Medium — symlink disabled by default

**Evidence:** Symlink functionality is disabled by default on Web/Cloud and can be enabled by changing disabled PHP functions.

**Impact:** `php artisan storage:link` fails; the standard Laravel public-storage layout breaks. Private documents do not need a symlink, but public profile images may.

**Required action:** Enable `symlink` with owner approval, or adopt a reviewed public-only layout/configuration that does not require a symlink. Record which choice was made; do not silently enable a disabled function.

### 5.6 Medium — cron and CLI limits unknown

**Evidence:** Minimum interval, maximum runtime, concurrency, overlap policy, `flock`, and `timeout` are not documented for PHP/custom cron.

**Impact:** Queue drain latency, scheduler overlap, and bounded job execution cannot be assured. H3 scripts depend on `flock` and `timeout`.

**Required action:** Verify the binaries and ask support for the limits. If `flock`/`timeout` are absent, replace them with a reviewed PHP/DB lock and application-level deadline before H6.

### 5.7 Medium — no managed staging on Premium

**Evidence:** Hostinger’s staging tool is WordPress-only and Business+; Premium custom PHP has no managed staging.

**Impact:** H6 can use a manual subdomain + separate directory + separate database, but it shares CPU/RAM/disk and the account’s security boundary. It is not an isolated staging environment.

**Required action:** Approve the manual staging model for H6, or upgrade/choose a plan with managed staging. Do not describe the shared-account subdomain as isolated.

### 5.8 Medium — provider backup frequency and off-host requirement

**Evidence:** Weekly/two-week provider backups; daily only if included; symlinks are not restored.

**Impact:** The provider backup may not meet the required recovery point. A restore may not recreate symlinks.

**Required action:** Confirm the plan’s backup frequency and perform an encrypted off-host backup/restore drill in H6. Do not store backups on the account.

### 5.9 Low — persistent workers, Redis and root unavailable; PCNTL unverified

**Evidence:** Web/Cloud do not support Redis, persistent daemons, or root; the event scheduler is unavailable. PCNTL/POSIX are not documented and must be assumed unavailable until checked.

**Impact:** The architecture must use cron-driven, bounded, database-backed queue/scheduler work. This is already the plan; confirm the application does not require `pcntl` or a long-running worker.

**Required action:** Keep `queue:work --once` or a bounded worker under `timeout`; use the database cache/session/queue stores.

### 5.10 Low — plan capacity

**Evidence:** 20 GB disk, 400k inodes, 3 GB database, 16 MB packet, 40 PHP workers, 50 DB connections/user.

**Impact:** The stated document scale (under 2 GB and 50k files) fits, but staging, versions, logs, vendor files, and audit growth consume the same budget. Large ZIPs and concurrent uploads can hit worker/time limits.

**Required action:** Capture current usage, define quotas/alerts, keep documents off the database, and test ZIP/upload timing in H6.

---

## 6. Missing requirements and evidence gaps

| Gap | Why it matters | Evidence needed |
|---|---|---|
| Purchased plan identity/version/region and current usage | v6 vs legacy limits, slots, backup frequency, quotas | hPanel plan details and usage screenshots |
| PHP 8.5 CLI path | `php artisan`, cron, queue may run the wrong version | `php -v`, explicit 8.5 binary check |
| Full extension list | `gd`, `zip`, `fileinfo`, `mbstring`, `openssl`, `curl`, `dom/xml` may be missing | PHP Info / `php -m` output |
| MariaDB version and session `sql_mode` | Ledger migration requires ≥ 10.6 and strict session behaviour | `SELECT VERSION()`, `@@SESSION.sql_mode` |
| Effective grants | Confirms one-user/DB-level limitation and DDL rights | `SHOW GRANTS FOR CURRENT_USER()` |
| Cron minimum interval/runtime/overlap | Queue and scheduler design | hPanel UI + support answer |
| `flock`/`timeout` availability | H3 overlap/deadline guards | `command -v`, version output |
| SMTP mailbox and quota | Notifications and delivery | hPanel mailbox limits |
| Private path and `open_basedir` | Document isolation | `pwd`, `ls -l`, `ini_get('open_basedir')` |
| Symlink state | `storage:link` | `function_exists('symlink')`, `disable_functions` |
| Edge proxy CIDRs or no-proxy confirmation | Production guard and correct client IP/HTTPS | Support written answer; header/`REMOTE_ADDR` observation |
| Staging slots | H6 feasibility | hPanel website/database counts |
| **Written document-storage permission** | Legal/policy blocker | Written provider response |

---

## 7. Is H6 staging technically feasible?

**Yes, technically, as a manual staging site — not as a managed or isolated staging environment.**

- Premium supports 3 websites and 10 databases. A second custom PHP website on a subdomain, with a separate directory, `.env`, `APP_KEY`, `SECURITY_AUDIT_ORIGIN_UUID`, database, and synthetic data, is feasible within those slots.
- It uses the same PHP 8.5 plan, cron account, SMTP account, disk, inodes, CPU, RAM, and account security boundary. It is **not** resource-isolated and is not a one-click staging/publish/rollback tool.
- H6 still depends on H1 evidence: PHP 8.5 CLI, extensions, MariaDB version/session mode, private-path isolation, symlink decision, `flock`/`timeout`, SMTP, trusted-proxy decision, and the written storage permission.
- **H6 must not start** until H1 is resolved and a separate owner authorization is issued. This report performs no site, database, cron, DNS, SSL, or file creation.

---

## 8. Exact owner-operated verification checklist

This is the substitute for account access. It is deliberately read-only: no site, database, mailbox, cron job, DNS record, SSL setting, or file is created or changed. Run it only while signed in to the actual Hostinger account. Store screenshots/output in the private release evidence location; **redact account IDs, domains if sensitive, mailbox addresses, and all credentials**.

### 8.1 Plan, account and current usage

In hPanel:

1. **Websites → the hosting plan → Plan details / Details.** Capture the plan name, version (v6 or legacy), region, renewal/expiry, and whether it is Premium.
2. Capture **websites used / allowed** (Premium: 3), **databases used / allowed** (10), **disk used / 20 GB**, **inodes used / 400,000**, and any CPU/RAM/worker/connection warnings.
3. Capture **backup frequency/retention** and whether daily backups are included.
4. Capture **mailboxes used / allowed** (2 per website on v6 Premium) and the mailbox plan (free trial vs paid).

Acceptance: the purchased plan is Premium (or the owner accepts the differences), and at least one website slot plus one database slot are available for H6 staging.

### 8.2 PHP for the website

1. **PHP Configuration:** confirm **PHP 8.5** is selected and applied to the site.
2. **PHP Info:** capture the PHP version, `Loaded Configuration File`, `open_basedir`, `disable_functions`, `memory_limit`, `max_execution_time`, `max_input_time`, `upload_max_filesize`, `post_max_size`, and the **full extension list**.
3. Confirm at minimum: `pdo_mysql`, `gd`, `zip`, `fileinfo`, `mbstring`, `openssl`, `curl`, `dom`, `xml`, `tokenizer`, `ctype`, `session`, `json`, `iconv`.
4. Note whether `symlink`, `proc_open`, `exec`, `shell_exec`, `pcntl_*`, and `posix_*` are available.

Acceptance: PHP 8.5 is active, all required extensions are present, and the `disable_functions`/`open_basedir` values are recorded.

### 8.3 PHP for CLI, SSH, cron and queue

Use the hPanel **File Manager terminal** if SSH is not already enabled (do not enable SSH merely for H1 unless the owner approves that account change). Run:

```bash
php -v
command -v php
ls -d /opt/alt/php8*/usr/bin/php 2>/dev/null
ls -l /opt/alt/php85/usr/bin/php
/opt/alt/php85/usr/bin/php -v
/opt/alt/php85/usr/bin/php -m | sort
```

Then, with the explicit 8.5 binary:

```bash
/opt/alt/php85/usr/bin/php -r 'foreach (["pdo_mysql","gd","zip","fileinfo","mbstring","openssl","curl","dom","xml","tokenizer","ctype","session","json","iconv","pcntl","posix"] as $e) printf("%s=%s\n", $e, extension_loaded($e) ? "yes" : "no");'
/opt/alt/php85/usr/bin/php -r 'foreach (["symlink","proc_open","exec","shell_exec","pcntl_fork","posix_kill"] as $f) printf("%s=%s\n", $f, function_exists($f) ? "yes" : "no");'
/opt/alt/php85/usr/bin/php -r 'foreach (["open_basedir","disable_functions","memory_limit","max_execution_time","max_input_time","upload_max_filesize","post_max_size"] as $k) printf("%s=%s\n", $k, ini_get($k));'
command -v timeout flock zip unzip mysqldump rsync composer2
timeout --version | head -1
flock --version | head -1
```

Acceptance: an explicit PHP 8.5 binary exists and reports the required extensions; `timeout` and `flock` exist (or the fallback is approved); the plan-default `php` version is recorded.

### 8.4 MariaDB

In phpMyAdmin → SQL, run only read-only queries:

```sql
SELECT VERSION();
SELECT @@GLOBAL.sql_mode, @@SESSION.sql_mode;
SHOW ENGINES;
SHOW GRANTS FOR CURRENT_USER();
SELECT CURRENT_USER(), DATABASE();
SHOW VARIABLES LIKE 'max_allowed_packet';
SHOW VARIABLES LIKE 'innodb_lock_wait_timeout';
SELECT @@character_set_database, @@collation_database;
```

Also capture the hPanel database user/permission screen **without changing any checkbox**, to confirm the one-user and database-level permission limitation.

Acceptance: MariaDB ≥ 10.6, InnoDB available, `utf8mb4` default, and the effective grants are recorded. Confirm the session `sql_mode` through the application connection in H6; do not rely on the global value.

### 8.5 Cron and queue

1. Open **Cron Jobs** and capture the schedule editor’s minimum interval and options. **Do not create a job.**
2. Ask support (template below) for the minimum interval, maximum runtime, concurrency, overlap policy, kill policy, and whether `flock`/`timeout` are available in the cron environment.
3. Confirm whether the “PHP” cron type uses the plan-default PHP or the website-selected PHP, and whether a custom command can call `/opt/alt/php85/usr/bin/php`.
4. Confirm the database queue and `cache_locks` table are part of the deployment plan; H6 will run `queue:work --once` under `timeout`.

Acceptance: a one-minute-or-better cadence is available (or the owner accepts the latency), the PHP binary can be pinned, and `flock`/`timeout` or an approved fallback exists.

### 8.6 SMTP

1. hPanel → **Emails**: capture the mailbox count, mailbox plan, and sending limits.
2. Confirm `smtp.hostinger.com` on **465 (SSL)** or **587 (TLS)** is reachable:
   ```bash
   nc -vz smtp.hostinger.com 465
   nc -vz smtp.hostinger.com 587
   ```
3. Do **not** authenticate or send during H1. H6 performs one controlled delivery to an owner-controlled address.

Acceptance: a mailbox exists, the quota is recorded, and the SMTP ports are reachable.

### 8.7 Storage, permissions, symlinks and private isolation

```bash
pwd
id
ls -ld ~ ~/domains ~/domains/<domain> ~/domains/<domain>/public_html
df -h .
df -i .
/opt/alt/php85/usr/bin/php -r 'echo "symlink=", function_exists("symlink") ? "yes" : "no", PHP_EOL;'
/opt/alt/php85/usr/bin/php -r 'echo "open_basedir=", ini_get("open_basedir"), PHP_EOL;'
```

Do not create a symlink or test file during H1. Record whether `symlink` is enabled and whether the private storage path is outside `public_html`. Private URL denial is an H6 test with a deployed file.

Acceptance: the private storage path is outside the document root, the PHP process can write only the intended paths, and the symlink decision is recorded.

### 8.8 HTTPS and reverse proxy

```bash
curl -sS -D - -o /dev/null https://<domain>/ | sed -n '1,25p'
curl -sS -o /dev/null -w 'http=%{http_code} remote=%{remote_ip}\n' https://<domain>/
```

Capture `server`, `x-forwarded-for`, `x-forwarded-proto`, `x-real-ip`, and `strict-transport-security` headers. Ask support whether a reverse proxy/CDN is in front of the site and, if so, for the exact CIDRs. If there is no proxy, request written confirmation that `REMOTE_ADDR` and `HTTPS` are authoritative and approve the sentinel value for `TRUSTED_PROXIES`.

Acceptance: HTTPS is active, redirects are correct, and the trusted-proxy value is supported by evidence.

### 8.9 Staging slots

In hPanel, capture the website and database counts again. Confirm that a second custom PHP website on a subdomain and a second database can be added without exceeding 3 websites / 10 databases. Do **not** create them during H1.

Acceptance: H6 staging is technically available as a shared-account manual site, with owner acceptance that it is not resource-isolated.

### 8.10 Written document-storage permission

Send a separate policy request to Hostinger support (not just a sales chat) using the template below. Save the written response with the release evidence. A verbal “should be fine” is not sufficient.

Acceptance: written confirmation that private, authenticated institutional document storage with controlled guest delivery is permitted, or a clear refusal that triggers an architecture decision.

### 8.11 Support ticket templates

**Technical capability request**

> I am evaluating a Hostinger Web Premium (v6) plan for a small Laravel 13 application on PHP 8.5 and MariaDB. Please confirm, for the actual plan:
>
> 1. The PHP 8.5 CLI binary path and whether cron/SSH can call it explicitly; the plan-default CLI PHP version.
> 2. Whether these extensions are enabled: pdo_mysql, gd, zip, fileinfo, mbstring, openssl, curl, dom, xml, tokenizer, ctype, session, iconv. Whether `symlink`, `proc_open`, `exec`, `shell_exec`, `pcntl_*`, and `posix_*` are available or disabled.
> 3. The MariaDB version, default/session `sql_mode`, InnoDB availability, `max_allowed_packet`, and whether `GET_LOCK` is available.
> 4. Whether a database can have more than one user or table-level grants; if not, confirm that only one database-level user is possible.
> 5. Cron minimum interval, maximum runtime, concurrency, overlap policy, kill policy, and whether `timeout` and `flock` are available.
> 6. SMTP limits for an included mailbox, and whether 465/587 are the supported authenticated ports.
> 7. Whether a reverse proxy/CDN sets `X-Forwarded-For`/`X-Forwarded-Proto` and the exact CIDRs, or whether `REMOTE_ADDR`/`HTTPS` are authoritative.
> 8. Whether a second custom PHP website/subdomain and a second database can be used as staging on the same Premium plan, and whether that is supported.
> 9. Backup frequency/retention for this plan and whether off-host backups over SSH/SFTP are permitted.
>
> Please answer for the purchased plan, not general marketing specifications.

**Policy request**

> I intend to host a private institutional document-management portal for a small committee. Authenticated members upload private PDFs/images; authorized reviewers approve them; approved files can be delivered to named guests through expiring, capability-based links. There is no anonymous upload, no public file index, no file dump/mirror, and no public download directory. Documents are stored outside the web root and served only through policy-checked application responses. Expected scale is under 2 GB and 50,000 files, with off-host backups. Please confirm in writing whether this use is permitted under the Hosting Agreement, specifically the clauses about using the service as a repository or storage for files and the prohibition on file dump/mirror scripts. If it is not permitted, please state which clause applies.

### 8.12 Evidence handling

- Keep screenshots and command output in the private release evidence store, not in Git if they contain account IDs, domains, mailbox addresses, or usernames.
- Never paste mailbox passwords, database passwords, API tokens, or full `.env` contents into tickets, reports, or chat.
- Record the date, account/plan, and command/output for each item. A screenshot without the plan/site context is weak evidence.

---

## 9. H1 verdict and exit conditions

### Verdict: **BLOCKED**

H1 cannot be accepted:

- **No account-level evidence:** every matrix row is DOCUMENTED, UNVERIFIED, or UNSUPPORTED; none is VERIFIED.
- **Mandatory permission absent:** the hosting agreement’s storage/repository clause is unresolved; written permission is required.
- **Security controls unresolved:** one database user and database-level grants prevent the designed ledger isolation; trusted-proxy CIDRs are unpublished; CLI PHP 8.5, cron limits, `flock`/`timeout`, and symlink state are unconfirmed.

This is an **evidence and authorization block**, not a confirmed provider incompatibility. Official documentation indicates a conditional technical fit, but H1’s purpose is account verification, and that has not occurred.

### Conditions to move H1 to CONDITIONAL

1. Owner supplies the account evidence in §8 (plan, PHP Info, CLI, MariaDB, cron, SMTP, storage, proxy, staging slots).
2. Written document-storage permission is obtained, or the architecture is changed.
3. Owner explicitly accepts the one-user/database-level-grant fallback (or changes the architecture).
4. Trusted-proxy configuration is resolved with provider evidence or an approved no-proxy sentinel.
5. Symlink enablement or a reviewed public-only layout is approved.
6. `flock`/`timeout` or approved fallbacks are confirmed.

### Conditions to move H1 to PASS

Only after H6 runtime verification of the actual site: PHP 8.5 web/CLI, extensions, MariaDB session mode, private URL denial, upload/ZIP timing, cron/queue drain, SMTP delivery, OAuth callback, trusted-proxy/client-IP behavior, and backup/restore. A PASS for H1 does not close P0-1 or authorize production.

**Production remains NO-GO. H6 was not started. No deployment, database, cron, DNS, SSL, or account change was made.**

---

## 10. References

Official Hostinger pages checked **24 November 2026**:

- [Parameters and limits of hosting plans](https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger)
- [How to change the PHP version](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hostinger-hosting-plan)
- [How to check PHP information](https://www.hostinger.com/support/1583467-how-to-check-the-php-information-of-your-website-in-hostinger)
- [PHP extensions and configuration options](https://www.hostinger.com/support/which-php-extensions-and-configuration-options-are-supported-at-hostinger)
- [Databases and data tools](https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger)
- [Database management system](https://www.hostinger.com/support/1583226-which-database-management-system-is-used-at-hostinger)
- [Create a MySQL database (one user per database)](https://www.hostinger.com/support/1583542-how-to-create-a-new-mysql-database-in-hostinger)
- [Change database user permissions](https://www.hostinger.com/support/4564363-how-to-change-permissions-for-a-database-user-in-hostinger)
- [Check the database version](https://www.hostinger.com/support/how-to-check-your-database-version-in-phpmyadmin-at-hostinger)
- [Cron job count](https://www.hostinger.com/support/1583765-how-many-cron-jobs-can-you-set-up-in-hostinger)
- [Cron job setup](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger)
- [Server capabilities](https://www.hostinger.com/support/which-server-capabilities-are-supported-at-hostinger)
- [SSH access](https://www.hostinger.com/support/1583645-how-to-enable-ssh-access-in-hostinger)
- [Common SSH commands](https://www.hostinger.com/support/5822386-common-ssh-commands-at-hostinger)
- [Composer issues and CLI PHP](https://www.hostinger.com/support/5792082-how-to-solve-common-composer-issues-at-hostinger)
- [Create a symlink](https://www.hostinger.com/support/1583694-how-to-create-a-symlink-at-hostinger)
- [Enable disabled PHP functions](https://www.hostinger.com/support/3212034-how-to-enable-disabled-php-functions-in-hostinger)
- [SMTP settings](https://www.hostinger.com/support/1575756-how-to-configure-smtp-settings-in-hostinger)
- [SMTP sending errors / port 25](https://www.hostinger.com/support/how-to-fix-smtp-email-sending-errors-on-hostinger)
- [Hostinger Email limits](https://www.hostinger.com/support/4625828-parameters-and-limits-of-hostinger-email)
- [Restore backups](https://www.hostinger.com/support/4283700-how-to-restore-backups-at-hostinger)
- [Lifetime SSL](https://www.hostinger.com/support/1583258-how-to-install-lifetime-ssl-at-hostinger)
- [Force HTTPS](https://www.hostinger.com/support/1583201-how-to-enable-or-disable-https-for-your-website-at-hostinger)
- [WordPress staging (Business+)](https://www.hostinger.com/support/5720286-how-to-create-a-wordpress-staging-environment-in-hostinger)
- [Add a website (3 on Premium)](https://www.hostinger.com/support/1583214-how-to-add-a-website-in-hostinger)
- [Security measures / open_basedir](https://www.hostinger.com/support/1583287-what-security-measures-does-hostinger-use)
- [CDN visitor IP headers](https://www.hostinger.com/support/hostinger-cdn-visitor-ip-addresses-in-logs-and-analytics)
- [Hosting agreement](https://www.hostinger.com/legal/hosting-agreement)
- [Allowed content and websites](https://www.hostinger.com/support/which-types-of-content-and-websites-are-allowed-at-hostinger)

Internal references:

- `docs/HOSTINGER_IMPLEMENTATION_PLAN.md`
- `docs/hostinger-premium-compatibility-audit.md`
- `docs/H1-HOSTINGER-ACCOUNT-CHECKLIST.md`
- `docs/production-readiness/DEPLOYMENT_CHECKLIST.md`
- `docs/production-readiness/P0-1-VALIDATION-REPORT.md`
- `docs/production-readiness/REMEDIATION_PLAN.md`



