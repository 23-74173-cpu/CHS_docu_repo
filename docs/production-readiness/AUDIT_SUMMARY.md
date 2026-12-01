# CHS-SC UIM — Production Readiness Audit Summary

**Date:** 24 November 2026
**Method:** Read-only source, configuration, migration and documentation inspection; local CLI version checks. No application boot beyond existing artefacts, no migrations, resets, seeders, authenticated browser sessions, Docker changes, commits or deployments.
**Scope:** Laravel 13.37.0 / PHP 8.5 codebase in `/home/joed/docu_repo`, target hosting Hostinger Premium (managed PHP/MariaDB, no Docker).

> Verification language used here: **Confirmed** = visible in source/config/migrations; **Documented** = stated in repository reports; **Unverified** = no runtime, provider or target-account evidence available during this audit.

---

## Verdict: **NO-GO**

The application has a coherent security model, private document storage, a transactional audit ledger and broad automated coverage. It is nevertheless **not deployable in its current state** for four independent reasons:

1. **No production target has been exercised.** Hostinger H1 (account capabilities) and H6 (staging on the real plan) are incomplete. Published plans/H5 QA results are not target evidence.
2. **Two configuration-level deployment blockers exist in the shipped configuration:** the default `DB_CONNECTION=mysql` cannot run the audit-ledger migration against MariaDB, and the required `SECURITY_AUDIT_ORIGIN_UUID` is absent from `.env.example` and fails every protected mutation when unset.
3. **Backup, restore, cron, queue and SMTP behaviour are documented but never rehearsed** on the intended platform. Those are the failure modes that cause data loss and silent loss of guest delivery e-mails.
4. **Required acceptance evidence is incomplete:** protected-action Feature tests are gated and partly unexecuted, Admin workflows have no browser evidence, and no authenticated acceptance has run against a Hostinger-like target.

GO cannot be inferred from source inspection or from the completed MySQL/MariaDB QA batches.

---

## Findings overview

| ID | Severity | Finding | Status |
|----|----------|---------|--------|
| C-1 | CRITICAL | No accepted deployment path: Hostinger H1/H6 unverified; production declared NO-GO by the project itself | Documented |
| C-2 | CRITICAL | `.env.example` ships `DB_CONNECTION=mysql`; the MySQL ledger migration throws on MariaDB servers → `migrate` fails on the target engine | Confirmed |
| C-3 | CRITICAL | `SECURITY_AUDIT_ORIGIN_UUID` missing from `.env.example`; `SecurityAudit::insert()` throws `LogicException` when unset → all protected mutations fail | Confirmed |
| H-1 | HIGH | `composer.json` declares `php: ^8.3` while locked Symfony 8.1 requires PHP ≥ 8.4.1 → install fails on a PHP 8.3 host | Confirmed |
| H-2 | HIGH | `TRUSTED_PROXIES` defaults to `*`; a directly reachable origin can spoof `X-Forwarded-For` and defeat IP throttles | Confirmed |
| H-3 | HIGH | Backup/restore exists only as prose (DEPLOYMENT §8); no rehearsal, no measured RPO/RTO, no off-host retention proof | Unverified |
| H-4 | HIGH | Guest delivery, status and receipt mail depend on `MAIL_MAILER` + database queue + cron; no target SMTP/queue acceptance | Unverified |
| H-5 | HIGH | Protected-action Feature coverage is gated; Batch D prepared but unarmed; Admin/Documents browser flows untested | Documented |
| H-6 | HIGH | No authenticated end-to-end run on a Hostinger-like environment (PHP 8.5 + MariaDB + cron + SMTP) | Unverified |
| M-1 | MEDIUM | `SESSION_SECURE_COOKIE` has no default; a missing env value yields a non-secure session cookie | Confirmed |
| M-2 | MEDIUM | `LOG_LEVEL=debug` and single-file logging defaults; no retention/rotation configured | Confirmed |
| M-3 | MEDIUM | Landing photos/logos are CMS content URLs; empty QA content renders blank photo boxes (not broken asset paths) | Confirmed |
| M-4 | MEDIUM | `x-ui.lazy-section` hides server-rendered roster until IntersectionObserver fires; a JS failure leaves it permanently hidden | Confirmed |
| M-5 | MEDIUM | Folder ZIP reads each file fully into memory before adding to the archive; 500 MB/500-file cap vs shared-host memory limits | Confirmed |
| M-6 | MEDIUM | `storage:link --force` required at boot; unverified on the shared host | Unverified |
| L-1 | LOW | `bootstrap/app.php` comment says "report-only CSP" while the middleware emits an enforcing CSP (stale comment) | Confirmed |
| L-2 | LOW | No health-check endpoint documented for the shared-host target | Confirmed |

Full detail, user impact and remediation for each item is in the sibling documents.

---

## What is solid (verified in source)

- **Authorization**: one `web` guard, role helpers, policies for documents, requests, guests and committee requests; `@can` in views; committee scope resolved through `CommitteeContext`; unknown/demo-disabled committee keys fail closed (`config/committees.php`).
- **Protected documents**: private disk `storage/app/private/documents`, `serve => false`, no public URL; downloads go through scoped `Document::visibleTo(...)->findOrFail(...)` + policy + streamed response; guest delivery uses signed URLs, throttles and lock-protected grant consumption.
- **Upload validation**: allow-list by extension, blocked executable/script extensions, server-detected MIME must match the extension (`App\Rules\AllowedDocument`), 20 MiB business cap with PHP transport limits deliberately set above it.
- **CSRF/XSS**: framework CSRF on all POST routes; Blade escaping; CSP with per-request nonce, `object-src 'none'`, `frame-ancestors 'none'`, plus `nosniff`, `X-Frame-Options`, referrer policy.
- **Rate limiting**: route-level throttles across login, Google OAuth, contact, guest receipt, guest delivery, document upload/download, guest-request transitions.
- **Audit ledger**: append-only `security_audit_events` with MySQL and MariaDB variants, origin UUID pinning, required-success append inside the owning transaction, schema constraints.
- **Migrations**: additive, 54 files, sessions/cache/jobs tables present, sibling-uniqueness enforced in the database, archive fields rather than destructive deletes.
- **Error handling**: custom 401/403/404/419/429/500/503 views; `dontFlash` for sensitive fields; JSON rendering only for API-ish requests.

---

## Five actions required before production release

1. **Fix the shipped configuration contract.** Set the documented engine explicitly (`DB_CONNECTION=mariadb` for the Hostinger plan), add `SECURITY_AUDIT_ORIGIN_UUID` to `.env.example` and to the operator runbook, correct the PHP floor to `>=8.4.1` (recommend `^8.5`), and require `TRUSTED_PROXIES` to be set to the platform edge.
2. **Prove the deployment on the real plan.** Complete H1 capability capture and H6 staging: real PHP binary/extensions, MariaDB version and grants, private-directory denial, cron and bounded queue, SMTP delivery, TLS/proxy headers, storage persistence across a release.
3. **Rehearse backup and restore.** Off-host dump + documents archive, restore into a clean schema, measured RPO/RTO, documented owner and schedule **before** any real data exists.
4. **Close the acceptance gaps that matter.** Run the gated protected-action Feature selection and an authenticated end-to-end pass (member upload → FO decision → version → guest delivery → receipt) on the staging target, including Admin.
5. **Re-audit after remediation.** Re-issue this verdict only with target evidence attached; source-level confirmation alone is insufficient.

---

## Assumptions and limits of this audit

- No `.env`, credentials, private storage or production database were read.
- The application was not booted, no HTTP request was made to a running instance, and no test suite was executed for this audit.
- Performance statements are static-analysis observations; **no benchmark results are claimed**.
- Findings marked *Unverified* require provider or runtime evidence and must not be treated as passing.
