# Hostinger Premium — consolidated implementation plan

**20 November 2026 · Planning only · Production NO-GO until release gates pass.**

**22 November closeout:** named H5 automated acceptance is CLOSED: U01–U18
18 PASS / 0 FAIL and selected MariaDB batch 59 tests / 379 assertions PASS. See
[H5 results](h5-authenticated-uat-results.md) and [Git closeout](h5-git-closeout.md).
H6 Hostinger staging is next, requiring separate approval. This does not accept the
broader manual, provider, cron/queue, backup/restore or production obligations listed
below; those remain H6/release gates, not inferred passes.

Hostinger Premium is the final target. This plan supersedes Oracle/VPS/Appwrite
production prerequisites, not historical test results or authorization controls.
Basis: [compatibility audit](hostinger-premium-compatibility-audit.md),
[project status](PROJECT_STATUS.md),
[progress](uim-remaining-work-progress.md), and the [E2 transition report](E2_HOSTINGER_TRANSITION_REPORT.md).
This document does not itself authorize QA, provisioning or deployment. Current
release status belongs in `RELEASE_READINESS_CHECKLIST.md`; preserve the existing
target-specific approval and rollback boundaries below.

Current sign-off is organized into the three proposed gates in
[`RELEASE_READINESS_CHECKLIST.md`](RELEASE_READINESS_CHECKLIST.md): local functional
acceptance, Hostinger staging/operations acceptance, and production release/handover.
The H0–H7 identifiers below remain a detailed technical crosswalk, not seven separate
approval ceremonies or evidence that any gate has passed.

E2 Case 01 is **closed** (`failed-revoked`, `E2-RECOVERY-C01-20261120-01`); the original
E2 execution schedule is retired and its 51-case inventory feeds H5. H0 reconciliation
proposes `b80c5df64e55a0295b709b87a9d15a2ce4131243` as the integration anchor.

## 1. Architecture decisions

- One Laravel 13 application on managed PHP **8.5** (web, CLI and cron), one Hostinger
  **MariaDB/InnoDB** database using Laravel's native `mariadb` connection after remediation.
  Retain strict SQL, UTF-8, foreign keys, uniqueness and transactional row locks.
- Private local document storage outside the web root; only `public/` is served.
  Local storage is conditional on written Hostinger permission for this DMS use.
  If refused, stop the local-storage path and obtain a budget decision for private
  object storage; do not reopen the Appwrite/VPS decision or make documents public.
- **File cache** for application locks and rollback-independent proof counters;
  **database sessions and queues**; a separate database scheduler mutex store.
- hPanel cron: minute-based scheduler plus a separately locked, bounded queue drain
  for **`notifications,default`**. No resident daemon. Preserve per-job retry rules,
  after-commit dispatch and uncertain-delivery handling; do not switch everything to sync.
- Authenticated SMTP; off-host coordinated DB/file backups; rotating private logs.
  Build locked production Composer dependencies and Vite assets off-host, upload an
  artifact by SSH/SFTP, and retain writable storage across releases.

## 2. Security: simplify guarantees, not application access controls

| Disposition | Decision and acceptance mechanism |
|---|---|
| **Simplify audit tamper resistance** | Baseline is an **application-enforced append-only log**, not a database-immutable ledger. Retain required same-transaction success events, post-rollback observations, bounded attribution, unique IDs, model/bulk mutation guards and restricted audit access. Use ledger SELECT/INSERT-only grants and separate migration credentials if Hostinger supports them without extra infrastructure; their absence does not force a VPS. Record effective privileges and the accepted raw-SQL/credential/hosting-admin tampering risk before release. |
| **Simplify deployment isolation** | Managed hosting account replaces root-managed services, OS-user witness separation and production custody machinery. Restrict SSH/hPanel access and enable account MFA; back up off-host. This does not provide protection from a compromised hosting account or provider administrator. Review the public-only artifact and private-path denial. |
| **Adapt, not weaken, database checks** | Admit validated MariaDB/InnoDB in protected services, preserving exact owning connection, PDO transaction, persisted-delta and locked authorization checks. Replace MySQL binary JSON sizing with validated serialized-byte constraints. Test malformed/oversized JSON and audit-failure rollback; do not simply remove guards. |
| **Keep compatible safeguards** | RBAC/policies, committee/owner scoping, IDOR denial, assigned-reviewer/FO separation, last-Adviser checks, CSRF, throttles, fresh actor-password proof/no-flash, session rotation/revocation, MIME/extension/size validation, approved-only sharing, private streaming and guest expiry/revocation/count limits remain required. Keep staged-photo cleanup, no-replay and committed-pending warnings. Google-only accounts still cannot bypass unavailable local proof. |
| **Keep honest limits** | `deployment_append_only` remains **NOT VERIFIED**. All 30 previously uncovered Batch D event contracts are now source-prepared and owner-approved, but runtime completeness remains **NOT VERIFIED** until the separately gated run and review. Reduced tamper resistance is accepted in principle by the client's budget decision; do not relabel it verified. Event attribution, rollback safety and access control still need target-specific functional evidence. No trigger subsystem, native database RLS or additional audit UI is needed. |

## 3. Ordered implementation backlog (not started)

| Step | Work | Exit criterion / dependency |
|---|---|---|
| **H0 — reconcile and freeze source** | Inventory `/home/joed/docu_repo` versus `/home/joed/docu_repo_main`, preserve all user work and pending E2 diffs, and select one reviewed release baseline. Record change ownership; do not blindly merge/copy worktrees. Re-measure source acceptance when reviewed roots change. | Exact baseline and E2 disposition documented; no lost work or stale approval reused. Planning/account-documentation work can proceed independently. |
| **H1 — confirm host capabilities** | Obtain purchased-plan PHP/CLI/extensions, MariaDB version, effective grants, cron/process spawning model, CLI queue worker bounds/nonblocking-lock support, private-directory/symlink/open_basedir support, SMTP quotas and written DMS-storage permission. Confirm scheduler process spawning and queue bounds; published plan ceilings are not account evidence. Preliminary capability verification only: no deployment, database provisioning, SMTP sending, recurring cron setup, or live Artisan execution; no queue timeout, scheduler contention, SMTP delivery, PCNTL, or backup-restoration testing. Runtime acceptance of these behaviors is deferred to H5/H6. | Account capability checklist and modest workload/storage budget accepted. No paid fallback or live operation implied. |
| **H2 — implement MariaDB compatibility** | **IMPLEMENTED (offline, 20 November 2026).** `App\Support\DatabaseCompatibility` provides one narrow predicate replacing MySQL-only driver checks in `SecurityAudit`, `ProtectedCommand`, `ProtectedAction` and `MemberAccountChanges`. Separate MariaDB fresh-install migration (`2026_11_05_220000_create_security_audit_events_mariadb.php`) creates the ledger using `OCTET_LENGTH`, validates MariaDB 10.6+ and strict SQL mode. MySQL migration now skips gracefully on non-MySQL drivers; no manual migration-history inserts; genuine MySQL provenance and ledger constraints preserved. Focused unit tests pass (all 72 related tests, 340 assertions, 0 failures). | Focused pure/source tests pass. Separately authorized disposable MariaDB migration/constraint/transaction tests must still pass before H2 is accepted. No fake migration markers, blanket test weakening or `migrate:fresh` on retained data. |
| **H3 — adapt shared-host operations** | **IMPLEMENTED (offline, 20 November 2026).** `.env.example` now defaults to `CACHE_STORE=file`; added dedicated `scheduler` cache store for scheduler mutex isolation; `routes/console.php` uses `Schedule::useCache('scheduler')`. Added `system:storage-housekeeping` and `documents:prune-orphans` scheduled tasks; added `system:verify-scheduler-cache` for cache/lock table availability. Hostinger cron entry scripts added in `scripts/hostinger/` with configurable PHP paths, system `timeout`-based bounded execution (PCNTL-free), and flock-based nonblocking overlap prevention; Docker startup scripts preserved for local dev. Queue `retry_after` stays above worker `timeout`. Sessions use database driver; queues use database connection. **Carries forward (H1 findings):** do not assume PCNTL/POSIX availability or reliable queue timeout enforcement on the Hostinger Premium plan; CLI process limits remain unconfirmed and are to be confirmed during H5 runtime acceptance. | Reviewed configuration/deployment guards cover both queues, expiry commands, locks, private paths, secure cookies and disabled demos/debug; target cron/mail behavior remains gated for H5. Runtime shared-host behavior remains gated for H5/H6 on separately authorized target. |
| **H4 — bound resources and close product gaps** | **IMPLEMENTED (offline, 20 November 2026).** Replaced in-memory folder ZIP aggregation with disk-backed/streamed creation via `ZipService`, configurable file/byte bounds (`DOCUMENTS_MAX_ZIP_FILES/BYTES`), private temp cleanup; retain each file's authorization. Keep 20 MiB document and 10 MiB committee limits. Added log/job housekeeping, storage/DB/queue safeguards and orphan pruning. Triage current-source UI/QA findings below. | Unauthorized/oversized ZIP requests fail safely; interrupted cleanup preserves referenced bytes; focused regression evidence names source and target. Existing workflows remain intact. |
| **H5 — targeted acceptance / Phase 8.10** | On a newly approved synthetic MariaDB target, execute the policy/CSRF/session/proof matrix, document/request three-stage flows, version/grant/guest download paths, audit rollback, shared proof counters, media/storage faults, bounded ZIPs, **cron/queue worker bounded execution, nonblocking lock contention, SMTP delivery, PCNTL process behavior, off-host backup/restore drills**. Run authenticated responsive/accessibility/manual checks and real BFCache observation. | Traceable case-level evidence; no unresolved authorization, disclosure, data-loss, replay or critical workflow defect. Provider OAuth/SMTP acceptance is separate from fakes. Historical MySQL results alone cannot accept MariaDB. |
| **H6 — Hostinger readiness / Phase 9** | Prepare a protected, separately approved nonproduction Hostinger site/database with synthetic data, then verify real PHP paths, **CLI executable path, private-file denial, TLS/proxies, cron jobs, queue latency (bounded worker execution, nonblocking lock), SMTP (authenticated delivery, verified quotas), OAuth, backup restore (mysqldump/rsync over SSH/SFTP, measured RPO/RTO)** and representative small-load limits. Obtain client UAT and release checklist approval. | Restore demonstrated; actual quotas and operational owners recorded; remaining limitations explicitly signed off. Provisional planning target: daily off-host backups (RPO ≤24 h), recovery within one business day, subject to owner confirmation and rehearsal. |
| **H7 — release and handover** | After separate deployment approval, use the reviewed artifact/migration procedure, maintenance controls, smoke checks, rollback package and monitoring/backup ownership. | Named release sign-off; rollback restores compatible code/data/files without deleting audit history. No automatic rollback of uncertain committed writes. |

H0–H7 findings and exit criteria remain applicable through the three-gate map above.
Their historical names are retained for traceability; no earlier H5/Batch D result
automatically accepts the current source or Hostinger target.
Do not run live QA on production or adapt an old reset runner by overriding its gates.
Retain the existing 51-case Batch D inventory as a coverage input; map it to the new
MariaDB acceptance selection, preserving scenarios rather than requiring completion of
obsolete infrastructure as a release proxy. Any replacement harness needs review and
independent exact-target authorization before it executes.

## 4. E2 and unresolved QA: explicit dispositions

- **Separate worktree:** latest E2 report is
  `/home/joed/docu_repo_main/docs/phase8-10-e2-owner-helper-report.md` (20 November).
  The helper is absent in this checkout. The audit also examined `docu_repo_main`;
  its conclusions must be reconciled with the chosen H0 baseline before implementation.
- **Last documented E2 state, not freshly inspected:** Case 01 stopped at grant-text
  validation after `created`; ledger and journal agree at generation 1. The runtime
  and schema were empty. Source fixes include raw MySQL output, inspection/recovery,
  journal-tail resume, terminal token kinds and inherited descriptor validation.
  Reported offline passes are not a live recovery result.
- **Preserve/close, do not retry:** keep all source/runtime/journal/inbox/approval
  evidence. The owner must separately approve current-source acceptance and the
  supported recovery to `failed-revoked`, then stop. No `state-init`, Pilot 01–03,
  schema reuse, manual journal repair, E3, disposal or automatic retry. A later
  E2 continuation or retirement needs explicit owner disposition; this production
  replan grants neither. Do not alter E2 source while its recovery acceptance is pending.
- **Stale checks:** the E2 report identifies pre-arming expectations in
  `batch-d-runner-source.test.mjs`, `a1-preflight-source.test.mjs` and
  `Qa3316BatchDTest`. Reconcile them against approved gates with negative regression
  cases; do not delete assertions merely to obtain green results.
- **QA-CHECK-001:** the 7 November QA report lists five failing source files; the
  11 November progress entry documents three dispositions and a 241/241 source run.
  Preserve both dates; reconcile all five against the selected baseline rather than
  reporting the three as still broken or assuming the other two are explained.
- **Coverage gaps:** the manual checklist has 117 defined cases versus a claimed
  127. Use actual case IDs plus a route/workflow coverage map; list the missing ten
  as unrepresented until defined, never invent passes. Browser sandbox failures are
  environment blocks. BFCache was inconclusive; real portal/media-failure/manual AT,
  provider integrations and capacity remain pending.
- **Scope decisions:** A5/new direct-admin-share policy extensions, personal-folder
  restore, automatic retention/purge, extra governance features and developer-tool
  installations stay deferred. Keep existing supported paths and current deny rules;
  do not add new permissions to satisfy the roadmap. Confirm real rosters/authorities
  and public content during UAT; synthetic/demo acceptance does not approve them.

## 5. Phase reassessment

| Existing phase/work | New disposition |
|---|---|
| Master 0–7 and earlier workspace acceptance | Preserve dated technical/synthetic evidence, not production or MariaDB acceptance. No reimplementation of completed features. |
| Phase 8 UI, B1–B8 | Preserve source completion and scoped historical passes. Close only current regressions and missing rendered/manual acceptance through H4–H5. |
| Phase 8.9 infrastructure / Batch D | Stop expanding 3315/3316 setup for production readiness. Preserve its safety gates; E2 recovery is a separate closure obligation. MariaDB acceptance preparation replaces new MySQL QA infrastructure work, not its evidence history. |
| Phase 8.10 / E3 | Pending; use H5's reviewed target-specific functional/security/UI evidence. Existing E3 execution remains gated; no automatic resumption. |
| Phase 9 staging / recovery / UAT | Rebase to H6 on Premium, not OCI capacity, ARM64, Nginx provisioning or root services. Retain recovery, real integration and client approval gates. |
| Production release | H7, not authorized or completed. No new numbered feature phase required. |

**Remove from the active production backlog:** Oracle capacity/Terraform/VM work,
VPS hardening/provisioning, Docker/FrankenPHP/Caddy deployment, Redis services,
Supervisor/systemd daemons, custom ports/relays, MySQL root/global-grant administration,
production witness/custody infrastructure, Appwrite migration and optional agent tools.
Retain historical artifacts and tests; deleting resources or weakening QA protections
is not part of that removal. Shared-host access controls and real backup/restore remain.

**Planning result:** architecture and reduced guarantees decided; implementation and
all acceptance gates remain open. Host permission/quotas are operator evidence tasks,
not reasons to ask the client to choose a different architecture now. Escalate only a
confirmed storage-policy refusal requiring extra spend, an unresolvable security/workflow
conflict, or business-policy changes; ordinary technical choices are settled above.
