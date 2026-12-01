# Hostinger Premium — H1 Account Capability Checklist

**20 November 2026 · Preparation only · No live operation authorized here.**

Consolidated owner checklist for **H1 — confirm host capabilities**. Items remain
pending the owner's account evidence. No account access, credential read, provisioning,
live operation, deployment, database creation, SMTP sending, recurring cron setup,
or live Artisan execution is performed during H1.

**Status (24 November 2026): H1 BLOCKED — no account access or account-level evidence; written document-storage permission absent. See [H1_HOSTINGER_CAPABILITY_REPORT.md](production-readiness/H1_HOSTINGER_CAPABILITY_REPORT.md). This checklist remains the preparation record; the report is the current assessment.**

## Required evidence and status

| ID | Capability to confirm | Status |
|---|---|---|
| H1-1 | Purchased-plan PHP version / CLI executable path / required extensions (8.5, PDO MySQL, fileinfo, mbstring, OpenSSL, tokenizer, ctype, DOM/XML, cURL, GD, ZIP) | **PENDING** |
| H1-2 | MariaDB version / InnoDB / storage engine support | **PENDING** |
| H1-3 | Effective grants for runtime accounts (separate migration/runtime users, table-restricted ledger grants if supported) | **PENDING** |
| H1-4 | hPanel cron process spawning model, process isolation, execution time limits | **PENDING** |
| H1-5 | CLI queue worker: explicit nonblocking lock support, bounded execution (--once, --timeout, --memory), process limits | **PENDING** |
| H1-6 | Private directory outside public_html, symlink support, open_basedir scope (account-specific, not tested via public endpoint) | **PENDING** |
| H1-7 | SMTP authenticated delivery capability and provider-confirmed sending quotas (per minute/hour/day) | **PENDING** |
| H1-8 | Written permission for DMS private local storage use (mandatory gate) | **PENDING** |
| H1-9 | Off-host backup capability: mysqldump/rsync over SSH/SFTP, provider RPO/RTO for account restore | **PENDING** |
| H1-10 | Process/PCNTL availability, CLI memory_limit, max concurrent processes, execution time limits | **PENDING** |

## Provider-level findings (Hostinger Premium — reference only, not account-specific runtime acceptance)

| Capability | Finding | Evidence basis |
|---|---|---|
| PHP 8.5 | Web support confirmed; CLI/cron parity pending | Published spec |
| MariaDB/InnoDB | Supported; exact database version pending | Published spec |
| Database grants | One user per database; table-specific grants not guaranteed | Published spec |
| Private storage | Supported in principle outside public_html | Published spec |
| Cron | Supported; process limits, PCNTL and POSIX unconfirmed | Published spec |
| SMTP | Authenticated delivery supported; quotas pending confirmation | Published spec |
| Backups | Downloadable backups supported; off-host restore pending confirmation | Published spec |
| Resources | 1 CPU, 2 GB RAM, 20 GB storage, 400,000 inodes | Published Premium plan table |

These are **provider-level findings** from published documentation. They establish what Hostinger *advertises*. Account-specific runtime evidence (H1-1, H1-2, H1-6, H1-8) and provider-confirmed capabilities (H1-3, H1-4, H1-5, H1-7, H1-9, H1-10) remain pending until the owner supplies screenshots/CLI output and written support responses per the pre-purchase inquiry above.

## Evidence categories

| Category | Description | H1 requirement |
|---|---|---|
| Published specifications | Hostinger public documentation, plan tables | Reference only; not account evidence |
| Provider-confirmed capabilities | Written support responses to pre-purchase inquiry | Required for H1-3, H1-4, H1-5, H1-7, H1-9, H1-10 |
| Account-specific evidence | Screenshots, CLI output from purchased account | Required for H1-1, H1-2, H1-6 |
| Tested runtime behavior | Live Artisan, queue, cron, SMTP, backup tests | **Deferred to H5/H6** — not H1 |

## Consolidated pre-purchase support inquiry

Submit **one** support ticket before or immediately after purchase with the following questions. Save the complete written response as evidence for the mapped H1 items.

> **Subject:** Pre-purchase capability confirmation for Laravel institutional portal on Premium plan
>
> **Body:**
> We are evaluating Hostinger Premium for a Laravel 13 / PHP 8.5 application (CHS-UIM) with the following requirements. Please confirm in writing for the Premium plan:
>
> 1. **Database privileges:** Can we create separate migration and runtime database users? Are table-level GRANT restrictions supported (e.g., SELECT/INSERT only on `security_audit_events`)? If not, what is the finest grant granularity?
> 2. **Cron execution model:** Does each scheduled cron job run in an isolated process? What are the hard limits: max execution time per cron, max concurrent cron processes, per-process memory limit?
> 3. **CLI queue workers:** Is `php artisan queue:work --once --queue=notifications,default --timeout=60 --memory=128` supported? Does the CLI environment provide explicit nonblocking locking (e.g., `flock`, `GET_LOCK`) for worker overlap prevention? What are the CLI process limits (concurrent processes, execution time, memory)?
> 4. **SMTP quotas:** What are the exact authenticated SMTP sending limits per minute, hour, and day for Premium? Is a dedicated IP available?
> 5. **Private document storage:** We store private committee documents (versioned PDFs, images, Office files; estimated <2 GB, <50,000 files) in `/home/username/storage/app/private/documents/` **outside public_html**. Downloads are policy-checked via PHP streams; guest delivery uses signed, expiring, single-use tokens. Is this use case permitted under the hosting agreement (§§4–5)? Will automated systems flag/delete these files as "file repository/archive"?
> 6. **Off-host backups:** Can we automate daily `mysqldump` + `rsync`/`scp` of database and private files to an external server via SSH/SFTP? What is the provider's RPO/RTO for full account restore from weekly backups?
> 7. **CLI environment:** Is the `pcntl` extension enabled? What is the exact PHP CLI binary path? What is the CLI `memory_limit`? Are `pcntl_fork`, `pcntl_signal`, `posix_kill` available?
>
> **Response required:** Written confirmation for each item above. This determines architecture feasibility before commitment.

Map responses to H1 items: 1→H1-3, 2→H1-4, 3→H1-5, 4→H1-7, 5→H1-8, 6→H1-9, 7→H1-10.

## Account-specific evidence collection (post-purchase, no live operation)

| H1 Item | Procedure | Evidence |
|---|---|---|
| H1-1 | hPanel → PHP Configuration → select 8.5; PHP Extensions page; SSH `php -v` and `php -m \| grep -E "pdo_mysql\|fileinfo\|mbstring\|openssl\|tokenizer\|ctype\|dom\|xml\|curl\|gd\|zip"`; `which php` for CLI path | Screenshots + CLI output |
| H1-2 | hPanel → Databases → phpMyAdmin → `SELECT VERSION(); SHOW ENGINES;` | Screenshots |
| H1-6 | SSH: `mkdir -p storage/app/private/documents`; `ln -s storage/app/public public_html/storage`; `ls -la`; create private PHP test script in non-web location, run via CLI only | Directory listing + CLI test output |
| H1-8 | **Mandatory:** Written support response to item 5 above | Full support response |

## Decision record

- If restrictive table grants are unavailable (H1-3), use **application-enforced append-only audit logging** and record the reduced tamper resistance explicitly (see [compatibility audit](hostinger-premium-compatibility-audit.md) §audit security simplification).
- If private local storage is refused (H1-8), stop the local-storage path and obtain a budget decision for private object storage. Do not reopen the Appwrite/VPS decision or make documents public.

## Next action

Owner supplies the account evidence above → H1 is resolved → proceed to H2 only with a separate scoped authorization. No live operation, deployment, database provisioning, SMTP sending, recurring cron setup, or Artisan execution from this checklist. Runtime acceptance (queue, cron, SMTP, backup, PCNTL) is deferred to **H5/H6** on a separately approved nonproduction Hostinger site/database with synthetic data.

---

**Scope boundary:** H1 confirms the host *can* support the application. H5/H6 verify it *does* under realistic workload with the actual codebase. Do not conflate the two stages.