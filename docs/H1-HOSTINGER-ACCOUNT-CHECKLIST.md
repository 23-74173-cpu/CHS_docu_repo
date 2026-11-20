# Hostinger Premium — H1 Account Capability Checklist

**20 November 2026 · Preparation only · No live operation authorized here.**

Consolidated owner checklist for **H1 — confirm host capabilities**. Items remain
pending the owner's account evidence. No account access, credential read, provisioning,
live operation or deployment is performed by this document.

## Required evidence and status

| ID | Capability to confirm | Status |
|---|---|---|
| H1-1 | Purchased-plan PHP version / CLI / required extensions (8.5, PDO MySQL, fileinfo, mbstring, OpenSSL, tokenizer, ctype, DOM/XML, cURL, GD, ZIP) | **PENDING** |
| H1-2 | MariaDB version / InnoDB / storage engine support | **PENDING** |
| H1-3 | Effective grants for runtime accounts (separate migration/runtime users, table-restricted ledger grants if supported) | **PENDING** |
| H1-4 | hPanel cron process spawning, scheduler lock semantics | **PENDING** |
| H1-5 | Queue timeout enforcement / non-overlap bounded drain (`notifications,default`) | **PENDING** |
| H1-6 | Private directory / symlink / open_basedir support for local document storage | **PENDING** |
| H1-7 | SMTP quota / authenticated delivery | **PENDING** |
| H1-8 | Written permission for DMS private local storage use | **PENDING** |
| H1-9 | Off-host backup capability / RPO/RTO | **PENDING** |
| H1-10 | Process/PCNTL / memory limits for short-lived cron workers | **PENDING** |

## Decision record

- If restrictive table grants are unavailable, use **application-enforced append-only
  audit logging** and record the reduced tamper resistance explicitly (see
  [compatibility audit](hostinger-premium-compatibility-audit.md) §audit security
  simplification).
- If private local storage is refused, stop the local-storage path and obtain a
  budget decision for private object storage. Do not reopen the Appwrite/VPS decision
  or make documents public.

## Next action

Owner supplies the account evidence above → H1 is resolved → proceed to H2 only with a
separate scoped authorization. No live operation from this checklist.
