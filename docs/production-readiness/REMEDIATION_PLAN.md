# Remediation Plan

Ordered by release impact. Each item has an exit criterion that produces evidence — not a statement of intent.

Effort is indicative for one developer familiar with the codebase; it excludes provider wait times.

---

## P0 — Blocks any deployment (do first)

### P0-1 · Correct the shipped configuration contract
- **Findings:** C-2 (`DB_CONNECTION=mysql` breaks MariaDB ledger migration), C-3 (`SECURITY_AUDIT_ORIGIN_UUID` missing), H-1 (`php ^8.3` vs Symfony ≥ 8.4.1), M-1 (`SESSION_SECURE_COOKIE` default null), H-2 (`TRUSTED_PROXIES` default `*`).
- **Change:** update `.env.example`, `deploy/railway.env.example` and `config/*` defaults; add a `config/platform`-style production guard test asserting: `DB_CONNECTION` is `mariadb` when MariaDB is detected, origin UUID is present when `APP_ENV=production`, secure cookie is true, trusted proxies are not `*`.
- **Exit:** `DeploymentConfigTest` (or a new guard) fails on the current example files and passes after the fix; checklist §1 is fillable without ambiguity.
- **Effort:** 0.5 day.
- **Status (24 November 2026): source remediation prepared, owner review pending.** `.env.example` ships `DB_CONNECTION=mariadb`; `SECURITY_AUDIT_ORIGIN_UUID`, `TRUSTED_PROXIES` and the secure-cookie contract are documented in both example files; the production boot guard refuses a non-mariadb driver, a missing origin UUID, an insecure cookie or unset/`*` proxies; PHP is declared `^8.4.1` with `config.platform.php=8.5.0`; offline guards are `tests/Unit/ProductionConfigurationTest.php` and the extended `DatabaseCompatibilityTest`. **Deliberate contract:** production is pinned to MariaDB, so a genuine MySQL 8 production would need a code change to the guard. No target, provider or staging verification was performed; C-1/C-2 runtime confirmation still requires H6. Validation record: [P0-1 validation report](P0-1-VALIDATION-REPORT.md) — source checks pass and the owner-authorized `TrustedProxyTest`/`DeploymentConfigTest` run passed (6 tests / 52 assertions); H1/H6 provider and staging evidence remain open, so P0-1 is **not closed**.

### P0-2 · Complete H1/H6 on the real plan
- **Findings:** C-1, H-6, M-6.
- **Change:** no code — capture account capabilities, deploy a staging instance, run the smoke set, record outputs.
- **Exit:** signed H1 capability sheet plus H6 staging report with command output, screenshots and timings.
- **Effort:** 2–4 days (includes provider coordination).
- **Status (24 November 2026): H1 BLOCKED — no account access or account-level evidence was available; the mandatory written document-storage permission is absent; one-user/database-level grants and trusted-proxy CIDRs remain unresolved. Official provider documentation indicates a conditional technical fit, not verified compatibility. H6 was not started. Report: [H1 capability report](H1_HOSTINGER_CAPABILITY_REPORT.md).**

### P0-3 · Rehearse backup and restore
- **Findings:** H-3.
- **Change:** automation (dump + documents archive + off-host copy), restore runbook, schedule.
- **Exit:** a restore into a clean schema with documents verified by hash; measured RPO/RTO; owner named.
- **Effort:** 1–2 days.

### P0-4 · Configure and verify mail + queue
- **Findings:** H-4.
- **Change:** SMTP settings, cron entries, failed-job alerting, idempotency check for notification mailables.
- **Exit:** guest delivery, status and receipt mails delivered to an external mailbox; queue drains within the agreed SLA; `failed_jobs` monitored.
- **Effort:** 1 day.

## P1 — Required before real users or real data

### P1-1 · Close the protected-action acceptance gap
- **Findings:** H-5, missing Admin evidence.
- **Change:** execute the gated Feature selection and Batch D under their existing approval/lock rules; run the authenticated workflow script on staging, including Admin.
- **Exit:** executed results with case IDs; no unresolved authorization, disclosure or replay finding.
- **Effort:** 2–3 days.

### P1-2 · Harden the lazy-section failure mode
- **Findings:** M-4.
- **Change:** time-based fallback that reveals server-rendered content if `IntersectionObserver` never fires or JS errors; keep the noscript path.
- **Exit:** content visible with JS disabled, with JS throwing, and after hydration; offline guard added.
- **Effort:** 0.5 day.

### P1-3 · Bound ZIP memory
- **Findings:** M-5.
- **Change:** use `addFile()` for local disk, cap concurrency or reduce defaults for the shared-host profile.
- **Exit:** peak memory measured for a maximum-size archive within the plan limit.
- **Effort:** 0.5 day.

### P1-4 · Landing content readiness
- **Findings:** M-3.
- **Change:** document the CMS publish step as a release prerequisite; add an empty-photo placeholder and an operator check.
- **Exit:** landing page with real content verified at desktop and mobile; no blank frames.
- **Effort:** 1 day (mostly content entry).

### P1-5 · Production logging and health probe
- **Findings:** M-2, L-2.
- **Change:** `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, retention; add/verify a health endpoint behind the existing middleware.
- **Exit:** rotation observed; probe returns 200 with DB reachable and 503 otherwise.
- **Effort:** 0.5 day.

## P2 — Follow-up hardening

- P2-1 · `EXPLAIN` review of dashboard/queue queries with realistic volume; add composite indexes if needed.
- P2-2 · Verify `deployment_append_only` ledger grants/triggers on MariaDB (currently NOT VERIFIED).
- P2-3 · Idempotency review for queued notifications (duplicate-send on retry).
- P2-4 · Correct the stale `bootstrap/app.php` comment ("report-only CSP" → enforcing CSP) (L-1).
- P2-5 · Decide archived-personal-folder restore policy (open client decision).
- P2-6 · Document the rollback path and release artefact retention for the shared host.

## Sequencing

```
P0-1 ─┬─> P0-2 ─> P1-1 ─> release candidate review
P0-3 ─┤
P0-4 ─┘
        P1-2 … P1-5 can run in parallel with P0-2
```

## Re-audit gate

After P0 and P1 close, re-run this audit with the target evidence attached. The verdict can move to **CONDITIONAL GO** only if every remaining limitation is explicitly accepted in writing by the owner (for example: single-node local storage, no Redis, provider-managed backups with a stated RPO). It cannot move to **GO** while Admin acceptance, protected-action execution or provider capability evidence is missing.
