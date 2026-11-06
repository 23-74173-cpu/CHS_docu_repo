# CHS SC · UIM — Complete Remaining Work: Isolated QA, Batch D, Portal Acceptance, Master Audit & Remediation

**OpenCode execution runbook | 2026-11-06 | Owner-directed, staged, evidence-driven**

> **Use:** Give OpenCode this entire file. This is an implementation and acceptance plan, **not blanket permission to execute live operations**. Continue from verified state; do not redo completed work. The original uploaded master audit is included **verbatim in Appendix A** and remains the authoritative audit checklist. Its *audit-first/read-only* requirement applies to the audit phase; subsequent fixes require a distinct owner approval. The audit's requested improvements should be implemented **only when applicable, evidenced, prioritized and approved**, not indiscriminately.

## 0. Mission and finish line

Complete the remaining CHS SC · UIM work in a single tracked program:

1. Restore safe local QA connectivity and finish MySQL Stage 2 acceptance.
2. Initialize the isolated schema and least-privilege accounts; execute the reviewed baseline and audit-ledger migrations.
3. Complete and run Batch D's 27 prepared Feature methods / 51 intended cases with independently verified case isolation.
4. Run Phase 8.10 rendered portal, role-based workflow, responsive and accessibility acceptance with synthetic accounts.
5. Conduct **the full independent master audit in Appendix A** against the *actual current source and permitted QA environment*, issuing one consolidated evidence-backed report before audit-driven fixes.
6. After **explicit approval of the audit findings/remediation plan**, implement justified security, integrity, accessibility, usability, reliability, governance and release-readiness improvements; retest and reconcile each finding.
7. Prepare a staging/production readiness handoff for Phase 9. **Do not deploy without separate approval and real infrastructure.**

**Definition of done:** Batch D results and Phase 8.10 browser evidence exist; audit A–K and the required 12/20/20 matrices are completed; all release-blocking confirmed findings are fixed and retested or explicitly owner-dispositioned; unresolved institutional/privacy and staging constraints are clearly labeled; owner acceptance is recorded. Do not equate this with production approval.

## 1. Verified handoff state — do not invent later progress

- Docker container `uim-mysql-local-b4d-20261106`, exact ID `264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd`, last reported **running**.
- Dedicated internal Docker network `uim-mysql-local-b4d-20261106-net` (`172.30.90.0/28`, container `172.30.90.2`) and volume `uim-mysql-local-b4d-20261106-data`.
- MySQL 8.0.45, UTC, InnoDB, six expected strict SQL modes, `partial_revokes=OFF`, `event_scheduler=OFF`, `local_infile=OFF` verified by **one authenticated read-only SELECT** through the container's local socket.
- Credentials stored outside repository under `/home/joed/.local/share/chs-uim-local-qa/option-b-20261106`; directory 0700, files 0600; never print, hash, copy to repo or transmit them.
- Docker configuration *requests* `127.0.0.1:3315 -> 3306/tcp`, but **runtime publication is absent** (`3306/tcp: null`, no host listener). The sole `--internal` bridge has no default gateway; this is the confirmed network blocker. Stage 2 is **PARTIAL/BLOCKED** until access method and isolation contract are approved and verified.
- `scripts/qa/local-qa.py` timestamp-offset compatibility fix passed focused source tests.
- Option B runner includes inspect/baseline/ledger/dispose; Batch D and portal harness remain unarmed. Original strict launcher and existing protected QA environments remain untouched.
- Baseline plan: exact reviewed **52 migrations**, separate audit-ledger migration, synthetic-contact provider. Confirm current manifest rather than assuming counts.
- Phase 8.7 public landing redesign remains **deferred**. A5 account provisioning and direct-admin document-share extension are **unapproved policy scope**, not implicit implementation requirements.
- Oracle Cloud Always Free staging/production are **planned only**; no active deployment or guaranteed ARM capacity.

## 2. Global execution contract

**Work autonomously** on read-only discovery, offline tests, source edits that are within already-approved implementation scope, documentation and non-live builds. Avoid repeated broad architecture loops and unnecessary status-only stops.

**Stop and request fresh, specific owner approval** before each new category of live mutation: Docker network/container change; opening any new port/relay; creation of schemas/users/grants; baseline migration; ledger migration; enabling database-writing Feature tests; launching browser server or write-capable browser UAT; data cleanup; external services; Git stage/commit/push; cloud actions or deployment. Earlier approvals do not transfer automatically to a different operation. A single approval can cover a precisely bounded batch with enumerated commands, identities and rollback limits; do not seek approval per individual safe test assertion.

For each stop supply: exact command/SQL; target IDs, network/host/schema and user; preflight; expected effects; secrets handling; rollback/partial-failure behavior; acceptance checks. Await the user's reply; **do not self-approve**. If running in a non-interactive OpenCode session, stop with a runnable handoff rather than bypassing the gate.

**Hard prohibitions:** No access to `chs_uim`, `chs_uim_test`, historical QA on 3313/3314, real council/student data, production/staging credentials, destructive resets, `migrate:fresh`, `db:wipe`, `docker compose down -v`, automatic volume deletion, public QA exposure, weakening RBAC/CSRF/audit or guarded test preboot, secret printing, or unauthorized Git/deploy. Preserve unrelated worktree changes. No artificial green tests or claims of legal compliance.

## 3. Stage N — Resolve the internal-network/host-access contradiction (FIRST)

The SQL configuration query **already passed**. Do not repeat it unless required by a justified later check. The missing host binding is a **real runtime failure**; don't mark Stage 2 complete based on Docker's `HostConfig.PortBindings` alone.

1. Read current `scripts/qa/local-qa.py`, `local-qa-database.php`, `local-qa-batch-d.php`, existing runner documentation and Docker inspect evidence. Identify **exactly which transport/port assumptions the guards and Laravel/PHP tests enforce**.
2. Compare minimally invasive options, **without executing any**: (a) host-to-container loopback-only supervised TCP relay while retaining internal bridge; (b) adding a carefully constrained gateway-capable network and keeping the internal network, with risk of egress and possible container restart; (c) running the QA app/test runner in a separate isolated container attached to the internal network, with no host port required; (d) Unix-socket/container-exec transport where compatible. Do not assume a relay works: host routing to the bridge IP, host firewall, daemon behavior and privilege requirements must be checked. Do not assume adding a gateway network preserves isolation.
3. Prefer the **least-privilege architecture that supports the existing harness and test workflows**, ideally without exposing MySQL beyond the intended host/test boundary. Do not relax a guard merely to make a connection succeed. If changing the guard contract is unavoidable, document the old/new invariants and add negative tests proving wrong hosts, ports, networks, users and schemas still fail closed.
4. Propose the selected option with exact commands, ownership/supervision/cleanup for any relay, verification of actual reachability and isolation, and safe failure handling. **STOP for networking approval.**
5. After approval, perform only the approved change and bounded verification; verify no unintended interface listener, exposure, container/network drift, unrelated DB access or DNS/egress expansion. If unresolved, report Stage 2 BLOCKED and stop DB progression.

## 4. Stage DB — Isolated schema, migrations, audit ledger

Only after Stage N passes:

1. **Schema/account design:** use `test_uim_local_b4d_20261106`, restricted QA identity `uim_local_b4d`, QA-only secrets and separate case-scoped schemas/accounts as necessary. Determine exact host grant entries and permissions from the real runner; do not grant `*.*` broadly. Keep root for tightly scoped initialization only. Draft SQL and **STOP for approval**.
2. After approval, verify target identity via server UUID + Docker ID + expected port/transport + empty schema + grant/privilege inventory. Create only authorized schema/users/grants. Verify no unintended grants. Preserve on partial failure.
3. **Baseline:** compare actual reviewed manifest to migration files, verify 52 expected migrations (or explicitly reconcile drift), reject schema dumps/unexpected migrations, confirm empty target, synthetic-contact behavior, and SQL compatibility. Show exact command and **STOP for approval**. Execute once, verify migration repository/tables/constraints and fictional contacts; no reset on failure.
4. **Ledger:** separately inspect reviewed Batch A ledger migration and append-only requirements. Show exact command and **STOP for approval**. Execute and verify safe schema, access and rollback/audit properties using approved synthetic cases; no real identities.
5. Record actual command exit codes, object counts, timings, schema/user identities and sanitized evidence. Mark each gate PASS/FAIL/BLOCKED, not inferred.

## 5. Stage D — Finish and execute Batch D protected-action Feature tests

1. Inspect the current 27 methods / 51 intended cases in `tests/Feature/BatchDProtectedActionsTest.php`; produce a method-to-case matrix, noting additions/removals only with evidence.
2. Implement reviewed case-schema isolation, restricted grants, Laravel bootstrap, synthetic fixture setup/teardown and storage isolation. Preserve unconditional preboot refusal until a replacement guard is source-reviewed and proves fail-closed behavior. Never use a generic `APP_ENV=testing` bypass.
3. Cover approved 22 protected routes and audit ledger, fresh actor-password checks, Google-only fail-closed, B3 pending-removal/Undo, policy denials, CSRF, session revocation, grants/expiry, transactional rollback, photo replacement/storage failures and concurrent/stale requests. Respect policy exclusions A5.
4. Run offline/unit/source checks and a **focused independent harness isolation review**; do not trigger another open-ended audit cycle. Provide exact DB-writing test command and **STOP for approval**.
5. After approval, run bounded synthetic Feature tests. Report PASS/FAIL/SKIP for each case and exact failures. Fix confirmed defects without weakening assertions, then rerun affected approved tests. Stop on evidence of cross-schema/credential/volume leakage.

## 6. Stage U — Phase 8.10 real portal acceptance and role-login buttons

1. Prepare a **local-only** Laravel/FrankenPHP (or approved existing) portal instance using synthetic users, separate QA app storage, queues/mail capture and database. Never reuse actual council accounts or public email delivery.
2. Inspect whether the existing **different-user login buttons** are implemented, intended for QA, and safely scoped. If absent, build **QA-only role-switch/login helpers** only after ensuring they cannot be enabled in production; do not bypass server-side authorization or let users select privileged identities outside the disposable QA environment. Prefer genuine sign-in with fictional seeded accounts and explicit role badges; ensure all QA helpers are excluded from production builds/routes.
3. Exercise Super Admin, Adviser, Project Head, Facilitating Officer, ordinary committee member and relevant guest flows, with multiple committee memberships, disabled/expired assignments, negative cross-committee access and session changes. Do not assume every named role has a standalone login or identical permissions; follow actual policies.
4. Browser test real dashboard, committee requests, DMS versions, folder hierarchy, approvals, expiring shares, guest tracking/receipts, public CMS visibility, uploads, user administration, audit ledger visibility (Super Admin and Adviser where approved), responsive layouts, keyboard/modal behavior, forms, error states and accessibility. Use actual rendered screenshots at relevant widths; compare to current accepted design, not rejected prototypes.
5. Preserve deferred Phase 8.7 public landing redesign. Do not turn unrelated design explorations into new requirements.
6. Present exact server/browser-writing actions and **STOP for approval** before execution. On approval, run bounded synthetic workflows, record failures, fix confirmed defects, rerun, and prepare owner UAT/sign-off checklist. No real-user notifications.

## 7. Stage A — Execute the FULL uploaded master audit (Appendix A)

**The user explicitly wants the original audit's requested improvements built as well.** Preserve the source audit's order and methodology: **independent read-only audit FIRST, one consolidated report, THEN owner-approved remediation**. Do not call audit suggestions pre-confirmed vulnerabilities. Read Appendix A in full, including tracks A–K, 12 API/security rules, 20 launch items, 20 UI/UX indicators, verification gates and report schema.

1. Audit current source/revision, latest tests, QA evidence, route/policy inventory, dependencies, DB schema and application workflows; reconcile prior reports and findings against current code, not stale assumptions.
2. Run only permitted non-destructive static and already-authorized isolated checks. If a check would write or launch a new service, request authorization or mark NOT VERIFIED.
3. Evaluate all **A–K tracks**: architecture; auth/RBAC/privacy; API security; uploads/integrations; DB integrity/performance; edge cases; browser/mobile/accessibility; 20 production-site basics; privacy/licensing/governance; post-launch observability/recovery; 20 design quality indicators. N/A must be justified for this council app.
4. Produce **one consolidated report** at `docs/audits/UIM_MASTER_SECURITY_AND_PRODUCTION_READINESS_AUDIT.md` (use a non-overwriting dated alternative if needed), with the original audit's evidence levels, finding template, 12/20/20 matrices, P0–P3 priorities, prior-findings reconciliation and four separate readiness verdicts. Clearly state unverified institutional/privacy decisions.
5. **STOP at the report and request approval for a prioritized remediation plan.** This is a deliberate, mandatory gate; do not blend independent audit findings with unreviewed self-remediation.

## 8. Stage R — Build justified findings and quality improvements AFTER approval

Once the owner approves the audit's prioritized findings and scope, implement in risk order. Do not implement an entire social-media checklist blindly:

- **P0/P1 security and integrity:** confirmed IDOR/BOLA, privilege escalation, unsafe sharing, session/auth/CSRF flaws, audit failures, file access, unsafe imports, destructive migration paths, broken privacy boundaries and recovery gaps.
- **Reliability/operations:** bounded queues, scheduler health, error handling, safe logs, backup/restore rehearsal on synthetic data, file/DB consistency, migration and rollback procedures, server hardening and monitoring proposals.
- **Browser and accessibility:** actual WCAG-relevant violations, keyboard/focus, mobile overflow, forms, loading/error states, correct semantic labels and responsive navigation. Maintain established design language.
- **Applicable site essentials:** branded errors, accurate titles, favicon, public-page metadata, public/private indexing separation, validated official contact information, privacy-notice draft pending institutional review. Add cookies/analytics/SEO only if justified by actual features and obligations.
- **Design-quality improvements:** fix evidenced clutter/inconsistency, not arbitrary badges/serifs/borders based on a video. No unauthorized Phase 8.7 landing redesign.
- **Governance decisions:** surface retention, DPA review, official email/domain, backups, council ownership, handover, A5 policy, recovery roles and sign-off as **owner/institution decisions**, not coding assumptions.

For each approved finding: implement minimal changes; add regression tests; run offline checks and permitted isolated tests; record before/after evidence; update finding status. If changes require new DB writes, browser mutations or external integration, obtain the corresponding separate operational approval. Produce a short release-blocker closure table; no fabricated GO verdict.

## 9. Stage F — Final verification and Phase 9 handoff

Run the approved focused suites, Batch D, role-based browser UAT, accessibility and production-build checks; check `git diff --check`, code formatting, static analysis and CI parity. Do not silently run destructive tests. Update the single audit report with a **dated remediation/retest addendum** while preserving original independent findings. Reconcile every P0/P1; list residual P2/P3, accepted risks and unresolved external approvals.

Deliver:

- Environment/SQL/network evidence and any residual isolation limitations.
- Baseline and ledger migration evidence; Batch D 27/51 inventory and exact case results.
- Phase 8.10 browser screenshots/test matrix and owner sign-off checklist.
- Consolidated A–K master audit with the 12 API, 20 launch and 20 design matrices; findings and retest ledger.
- Changed-file summary, exact tests/exit codes, known failures and explicit release gates.
- Staging readiness proposal: Oracle Always Free ARM capacity constraint, isolated staging vs production, TLS, secrets, persistent files, backups/restore, queues/scheduler, domain/email, privacy approval, ownership/handover. **No claim of existing staging or deployment.**
- Clear final verdicts: source/CI, isolated functional-security acceptance, staging/ARM64 readiness, production readiness. A Phase 8 acceptance recommendation requires **owner sign-off**; production release remains separately gated.

## 10. OpenCode execution instructions and response format

Begin with **Stage N** immediately. Do not ask the owner to repeat context or restart completed work. For each stage provide a compact status table: `PASS / PARTIAL / BLOCKED / NOT STARTED`, evidence, modifications, test counts, and **one** next bounded approval request. Keep a durable progress checklist in a single project-local handoff file without overwriting unrelated docs. Stop on any unapproved live operation; when the user authorizes it, resume from that exact checkpoint.

**Do not interpret this master prompt as authorization to perform every operation in one unattended run.** Its purpose is to prevent fragmented planning while retaining explicit consent for security-sensitive and destructive actions.

---

# Appendix A — Original user-supplied Master Security, Production Readiness & Design Quality Audit (verbatim)

# CHS SC · UIM — Master Security, Production Readiness & Design Quality Audit

**OpenCode master prompt · Consolidated and expanded from the earlier Facebook Reels/TikTok audit pack and the newly supplied screenshots**  
**Prepared:** 2026-11-05  
**Mode:** Independent audit first — **READ-ONLY / NO REMEDIATION WITHOUT CLIENT APPROVAL**  
**Target:** College of Health Sciences Student Council — Unified Internal Mechanism (CHS SC · UIM)

> **How to use:** Paste this complete file into OpenCode as your audit instruction, or tell OpenCode to read this file from the repository after you intentionally copy it there. This prompt is not a finding or a claim that UIM is insecure. The screenshots are *audit hypotheses*, not evidence that any issue exists.

## 0. Role and objective

Act as an **independent senior Laravel/PHP security auditor, application architect, MySQL data-integrity reviewer, QA automation engineer, accessibility specialist, privacy/governance readiness reviewer, SRE/DevOps engineer, and pragmatic product designer**.

Audit the **actual current source code and permitted non-production test environment** of CHS SC · UIM. Determine whether the project is secure, correct, maintainable, operable, and ready for a *separate, explicitly approved* staging or production release. Inspect and verify rather than applying generic social-media checklists indiscriminately. Keep the existing Laravel/Blade/MySQL architecture unless concrete evidence justifies changing it.

**Primary deliverable:** a single evidence-backed, prioritized assessment with traceable technical findings, tests performed, limitations, acceptance gates, and recommended fixes; **do not make fixes in this audit pass**.

### Project-specific baseline to verify, not assume

- Laravel 13 / Blade, PHP compatible with Composer constraint `^8.3`, MySQL, Vite, committee/member/admin authorization, request workflows, and private DMS with document versions and sharing.
- Faces: public, committee member, administrator; committee-scoped access; elevated executive/adviser permissions.
- Requests: submit → Project Head review → Facilitating Officer decision, plus supporting document permissions, guest/request delivery paths and audit trails where present.
- Docker/FrankenPHP image and draft `compose.production.yml`; database queue and scheduled expirations; private documents under `storage/app/private/documents` when the local driver is selected.
- Historical CI passed four jobs (PHPUnit, browser smoke, static analysis, Docker) on commit `2fe5ac6`, **but current Git status, tests, findings, later commits and acceptance must be verified anew**. Passing CI is not production approval.
- Oracle Cloud Always Free + Cloudflare are **future hosting candidates**, not proof of a live deployment. ARM64 image manifests have been observed, but full ARM64 application execution and production backups cannot be presumed.
- User may personally maintain services, but council ownership, recovery and handover still need decisions.
- Avoid regenerating or reusing rejected standalone dashboard/committee-request prototype visuals. Preserve current sidebar/top navbar if appropriate; previously preferred modal treatment is a reference, not a mandate.

## 1. Mandatory safety and execution rules

1. **Start in AUDIT-ONLY mode.** No application code edits, schema changes, migrations, seeders, package installs/upgrades, formatter writes, UI redesign, commits, pushes, deployment, cloud actions, DNS changes, or live email sending. Producing audit documentation is allowed only in the agreed report destination; do not overwrite existing reports.
2. **Never touch real or protected databases** (`chs_uim`, `chs_uim_test`, live/staging, other projects). Database-requiring tests may run **only** with a positively verified, purpose-built disposable schema and the project's existing fail-closed guards. When isolation or credentials are unclear, do not run tests: report BLOCKED and give terminal-only verification instructions.
3. Preserve working trees, local user data, mounted volumes, existing documents, `.env`, and credentials. No `migrate:fresh`, `db:wipe`, destructive seeders, `docker compose down -v`, blanket `rm -rf`, or resets on protected environments.
4. Use only **bounded, synthetic, non-destructive** security tests. Never perform credential stuffing, real-user impersonation, uncontrolled load/DoS, secret extraction, production penetration testing, or external service abuse.
5. Keep logs/reports sanitized: no passwords, API keys, session cookies, OAuth tokens, SMTP passwords, personal student records, private document bytes, SQL dumps, or individual identity disclosures.
6. Treat every screenshot recommendation as **conditional**. Payments, subscriptions, user cancellation, cookies, trackers, analytics, app-store behavior, API token lifetimes and advertising requirements may be NOT APPLICABLE to UIM. Verify real features and actual legal jurisdiction rather than invent them.
7. Do **not** claim SOC 2, GDPR, Philippine Data Privacy Act compliance, security certification, uptime SLA, or legal sufficiency without validated evidence/qualified review. This audit provides engineering findings, not a legal opinion.
8. Never weaken authentication, RBAC, committee isolation, filesystem protections, or QA guards merely to make tests pass. Never fake tests or report theoretical issues as confirmed exploits.
9. **Use terminal-only instructions** for the developer, with copy-pastable commands. Do not require IDE editing. Avoid expensive ARM64 emulation on the developer's resource-constrained laptop.
10. Stop at the audit report. The **client separately approves** any remediation, staged rehearsal, production deployment, commit or push.

## 2. Reconnaissance and evidence protocol

Before auditing, read `AGENTS.md`, `README.md`, `composer.json`, `package.json`, routes, middleware, policies, services, models, migrations, tests, deployment scripts, CI workflows and **latest** relevant reports. Review earlier audit materials if present, particularly:

- `00_MASTER_AUDIT_RUNBOOK.md`
- `01_SECURITY_AUTH_RBAC.md`
- `02_UPLOADS_API_ABUSE.md`
- `03_PRIVACY_LEGAL_GOVERNANCE.md`
- `04_LAUNCH_RELIABILITY_ACCESSIBILITY.md`
- `05_UI_UX_ANTI_GENERIC.md`
- `docs/UIM_INDEPENDENT_QA_SECURITY_AUDIT_OPENCODE.md`
- `docs/DEPLOYMENT.md`, `docs/QA_ACCESSIBILITY.md`, `docs/UAT_ENVIRONMENT_GUIDE.md`
- Oracle predeployment and backup/recovery documents, if present

If some files do not exist, mark them MISSING without assuming their contents. Determine current branch/commit/dirty state; inventory actors, route/API surface, permission boundaries, external integrations, persistent data stores, background jobs, and critical workflows. **Prefer current source evidence over stale reports.**

For each check, identify its evidence level: **code-reviewed**, **test-executed in isolated QA**, **browser-confirmed**, **configuration-observed**, **documentation-only**, or **not verified**. Every confirmed finding needs precise file/line location and a minimal safe reproduction or test reference.

---

## 3. Audit Track A — Architecture, maintainability and integration boundaries

*New screenshot: “1. The Architecture” — a polished demo is not proof of production architecture.*

Audit:

- Separation of routes/controllers, authorization, request validation, domain services, repositories/queries where applicable, jobs, notifications and Blade UI. Flag tight coupling only when it causes demonstrable risk or maintenance cost; **do not prescribe microservices or an unnecessary API layer**.
- Consistency of policy checks across public/member/admin faces and state-changing endpoints.
- Cross-module dependencies among DMS, folders, committee requests, guest delivery, account/session logic, analytics and importers; locate duplicated business rules and conflicting write paths.
- Transaction boundaries, row locks, retries, exception handling, side effects after commits, request approvals and file/database consistency.
- Dependency hygiene: Composer/npm lockfiles, supported runtime versions, package provenance, known vulnerability advisories where offline tooling permits, unused dependencies, credentials in build context.
- Deployment topology: FrankenPHP, MySQL, queue workers, scheduler, shared cache/locks, document storage. Assess whether configuration reflects actual processes and role-separated execution.
- Startup safety, graceful shutdown, single-scheduler behavior, health checks, resource limits, configuration cache, permissions and release rollback design.

**Deliver:** architecture dependency map, high-risk coupling points, prioritized low-risk refactors only where justified, and clear reasons not to over-engineer a small council app.

## 4. Audit Track B — Security, authentication, object-level authorization and privacy of data

*Earlier security pack + new screenshot “2. The Security” — login working is not proof of secure access.*

### Authentication and session security

- Password policy/storage, login throttling, account enumeration, brute-force protection, recovery and account lifecycle; Google OAuth state, callback, redirect URI, verified email/account linking and session regeneration.
- Session fixation, concurrent-session lock, remember-me/logout invalidation, cookie `Secure`, `HttpOnly`, `SameSite`, CSRF, authentication bypasses, signed URLs and expired grants.
- Default/debug/test flags in production: `APP_ENV`, `APP_DEBUG`, test-only routes, demo committees, UAT fixtures, developer tools, verbose exceptions, debug headers, public `.env` access.
- Secrets in URL parameters, referrers, application logs, JS payloads, build output and repository history; least-privilege service credentials and key rotation.

### Authorization and horizontal/vertical access

- **IDOR/BOLA**: modify document ID, folder ID, share ID, version ID, request ID, committee ID, user ID, guest receipt/token ID and nested resource relationships; verify server-side scope every request.
- Test anonymous/member/committee-head/executive/adviser/admin and users with multiple/expired assignments. Inspect role escalation, mass assignment, scoped search/export, counts, metadata, notification payloads and error messages.
- Share revocation, archived/restored/moved folders, version-specific grants, pending/unapproved documents, sensitive downloads, public receipts and time-bound access.
- Distinguish authentication failures (`401`/redirect), authorization failures (`403`), deliberate `404` indistinguishability, and leakage in error/redirect payloads.
- Verify audit logging for sensitive writes, decisions, role changes and denied access **without** logging private content or reusable credentials.

### Application security

- Request validation and encoding, SQL injection, XSS, unsafe HTML, CSRF, SSRF, path traversal, open redirect, command injection, insecure deserialization, unsafe file operations, CORS misconfiguration and CSP/HTTP headers.
- Check security-sensitive API/form responses for minimal necessary data, pagination limits and resource enumeration.
- Inspect dangerous dynamic configuration, privileged scheduled tasks and public file symlinks.

**Required negative-case matrix:** anonymous access; same-committee authorized member; different-committee member; lower-role escalation; revoked/expired access; guessed IDs; nested folder moves; stale tabs/concurrent updates; role change mid-session. Run only if isolated fixtures and guards are verified.

## 5. Audit Track C — Twelve API/security rules (screenshot checklist)

*Apply to actual API, AJAX, webhooks and state-changing routes—not only URLs beginning `/api`.*

1. **Authenticate every protected call**; document intentionally public exceptions.
2. **Check object-level access** for every resource and related nested object.
3. **Rate-limit abuse-prone operations** with suitable identity/IP considerations; verify safe handling rather than attempting uncontrolled brute force.
4. **Validate and normalize input** at trust boundaries; inspect file names, identifiers, JSON, forms and webhooks.
5. **HTTPS-only in deployment**; secure redirects/cookies/proxy trust; local HTTP allowed only in isolated testing.
6. **Short-lived tokens where applicable**; verify expiring signed links, revocation and rotation; mark bearer-token checks N/A if tokens aren't used.
7. **Least-privilege credentials** for database, OAuth, SMTP, backup and webhook services.
8. **No reusable secrets in URLs**; assess signed one-time links separately and their logging/referrer leakage.
9. **Record authentication failures** with safe privacy-preserving metadata and monitoring.
10. **Version public APIs when needed**; internal Laravel form routes don't automatically require `/v1`.
11. **Limit response data** to the caller's rights; avoid oversized or sensitive JSON and CSV exports.
12. **Inventory endpoints** with method, role, validation, rate limit and authorization owner; identify unused legacy or shadow routes.

Produce a 12-row PASS / FAIL / PARTIAL / N/A / NOT VERIFIED matrix with source references.

## 6. Audit Track D — File uploads, integrations and abuse prevention

*Earlier upload/API/abuse audit; focus on real UIM features.*

- Document file extensions, MIME/content checks, maximum size, filename normalization, storage path safety, decompression or parser hazards, file replacement/version immutability and virus-scan strategy where warranted.
- Verify that **private documents cannot be downloaded by static public URLs**; examine Laravel `public/storage` symlink versus private documents disk, CDN/proxy behavior and response headers.
- Test upload/approve/share/archive/restore/delete/move/copy flows, stale permissions and denied requests without modifying original council data.
- Assess imports and webhooks: signature/token verification, replay protection, bounded payloads, provenance, duplicate keys, queue retries, idempotency, secret/log handling and safe failures.
- External integrations: OAuth, email, Google Forms where enabled, third-party JS/fonts/images, and dependency licenses. Inventory only actual integrations.
- Appropriate rate limits on public contact requests, login, imports, invitations and heavy exports.

## 7. Audit Track E — Database structure, integrity, queries and growth

*New screenshot: “4. The Database.” The pictured 9.4s vs 0.02s is illustrative, not a UIM benchmark.*

- Inspect **actual 52+ migrations (count anew)**, schema, model casts and relationships; compare constraints to business rules for folders, memberships, requests, documents, versions, grants, activities and notifications.
- Validate foreign keys, nullability, unique indexes, case-normalized identity/sibling keys, archival/restore semantics, indexes on frequent authorization/lookup paths, and safe migrations against existing data.
- Find orphaned data, duplicate logical records, unconstrained JSON/text relationships and schema designs that hide queryability; do not demand normalization of legitimate metadata fields.
- Identify N+1 queries, slow patterns, missing composite indexes, unbounded queries, SQL query counts, page size, lock contention and deadlock/retry strategies. Use `EXPLAIN` only on *approved disposable/synthetic data* or read-only non-sensitive contexts explicitly allowed.
- Assess concurrent approval/review, two editors moving/renaming folders, duplicate submissions, idempotent imports, version integrity and database–file atomicity limitations.
- Use a realistic council-sized workload and small, bounded synthetic stress scenarios. **Do not fabricate 50,000-user measurements or run 50,000-user load tests on protected DBs.** Record actual timings, dataset size and environment.
- Migration safety: additive-first, backups before release, no automatic destructive schema updates and documented rollback/forward-fix strategies.

## 8. Audit Track F — Edge cases and graceful failure

*New screenshot: “3. The Edge Cases.” Apply examples to UIM, not to nonexistent payment carts.*

Check and where safely possible test:

- Disconnected/slow connection, server timeout, retry after submission, interrupted upload, duplicate clicks, lost browser session, expired CSRF token, app closed mid-flow and tab reopen.
- Invalid, malicious, missing, duplicate or unusually long form values; file larger than proxy/PHP business limit; concurrent object edits and stale tabs.
- Request creator changes committee; permission revoked during approval/download; file missing but DB row exists; archive/restore conflicts; disabled account with active session.
- Mail provider outage, queue failure, failed notification, webhook retry, scheduling delay, storage full/unavailable, MySQL failover or restart (simulated only).
- Check that errors are actionable, remain accessible, never leak secrets and do not create duplicate approvals, uploads, emails or unauthorized shares.
- If payments/subscriptions do not exist in UIM, mark payment-decline/idempotent-charge cases N/A rather than implementing payment infrastructure.

## 9. Audit Track G — Real-world browser testing, mobile and accessibility

*New screenshot: “5. The Real-World Testing” + earlier launch/accessibility pack.*

- Inventory browser suites and compare the **four-script CI smoke** against full functional UAT and accessibility scenarios; do not equate them.
- Test on permitted isolated test instances across common phone/tablet/desktop widths (e.g. 320, 360, 390, 768, 1024, 1440), reduced motion, dark/light themes if implemented, orientation and zoom.
- Evaluate viewport overflow, clipped forms/buttons, touch targets, keyboard focus, modal focus trapping/restoration, escape, tab order, responsive tables, cards, file-manager navigation and screen reader semantics.
- Simulate throttled networks, loading/empty/error states, interrupted requests, slow form submissions and accessibility of feedback. Clearly distinguish simulation from real-world device measurements.
- Cover public landing, member portal, admin portal, committee-scoped DMS, approval/request workflows, document actions, navigation and responsive Locations drawer.
- Validate WCAG 2.2 AA-relevant issues where practical; report actual violations separately from improvement suggestions.
- **Requires guarded browser server and fictional accounts.** If unavailable, list deferred tests rather than guessing or testing real accounts.

## 10. Audit Track H — Production-site basics (20-point screenshot)

*Screenshot: “Your vibe coded site is fake — missing 20 things.” Assess applicability, avoid blindly adding SaaS/marketing features.*

1. Branded custom 404 (and appropriate 403/419/429/500/503) without sensitive leakage.
2. Above-the-fold CTA on **public landing** only if it serves a real user task.
3. Unique, accurate page titles for public and relevant authenticated views.
4. Useful meta descriptions for publicly indexed pages; private pages must not be exposed for SEO.
5. Open Graph image/metadata for public shareable pages where justified.
6. Consistent favicon set.
7. `robots.txt` appropriate to public vs private content; no claim it enforces access control.
8. `sitemap.xml` only for intentional public/indexable routes.
9. Alt text for meaningful images; decorative assets use appropriate empty text.
10. Mobile breakpoints and responsive interaction tests.
11. Sticky mobile CTA only if it improves a real public conversion/task; otherwise N/A.
12. Loading states for async and long-running operations.
13. Accessible form validation/error states and success feedback.
14. Thank-you/confirmation state for public submissions where appropriate; not required as an extra page.
15. Accurate privacy notice/policy requiring institutional review.
16. Terms/use rules only as appropriate for a council internal service; legal review needed.
17. Cookie choice mechanism **only where nonessential cookies/trackers and applicable rules require it**; never add a fake banner.
18. Privacy-preserving analytics only if actually needed, authorized, and lawfully configured.
19. Correct, verified official contact channel; **do not publish the maintainer's personal home address**.
20. Repository/release provenance and deploy process; **do not use the screenshot's promotional `vayahq.com` service or create 20 artificial commits**.

For each item record Applicable? / Current evidence / Gap / Priority / Owner or approval requirement.

## 11. Audit Track I — Privacy, legal, licensing and governance

*Earlier privacy/governance audit + screenshot of legal/commercial cautions. Adapt to Philippine student-council context.*

- Data inventory: students, committee memberships, roles, documents, personal identifiers, requester contact details, audit trails, uploaded images and retention/deletion controls.
- Purpose, least-privilege access, privacy notices, institutional controller/processor roles, user requests (access/correction/export/deletion as applicable), secure disposal and breach-response workflow.
- Philippine Data Privacy Act and school policies: **flag for qualified institutional/legal review**; do not invent universal consent or deletion rights without checking legal basis and records retention obligations.
- Licensed fonts, stock images, logos, icons, component packages and other copyrighted assets. Obtain permissions where needed; avoid using unrelated organization logos without authorization.
- No unsubstantiated claims of SOC 2, ISO certification, SLA or legal compliance.
- Do not feed real council/student data to external AI tools or analytics without authorization and controls.
- List actual third-party processors/subprocessors and institutional data-sharing agreements only when applicable (e.g., a DPA is not automatically required solely because a Reel recommends it).
- Cookies/trackers: identify use and consent/notice obligations as applicable; prevent optional trackers from running prematurely where consent is required.
- Terms of service, subscription renewals, liability caps, online cancellation, payment receipts and commercial opt-in rules: **N/A unless such features/obligations genuinely apply**; do not invent subscriptions or guarantees.
- Email: distinguish transactional notices from promotional messages; unsubscribe is not automatically appropriate for essential approval/security notices.
- Council ownership, maintainer handover, MFA, approved domain/sender, emergency recovery, offsite backups, account access after graduation and documented approval authority.

## 12. Audit Track J — Post-launch reliability, observability and recovery

*New screenshot: “6. What Happens After Launch” + earlier launch/reliability audit.*

- Enumerate production failure modes and monitoring signals: HTTP 5xx, uncaught exceptions, login failure spikes, queue backlog/failures, scheduler freshness, storage growth, DB performance, TLS expiration, failed backups and unauthorized access attempts.
- Inspect error reference IDs, safe structured logs, redaction, trace/correlation IDs, rate limits and retention; no private document content in monitoring.
- Propose proportionate error tracking and privacy-preserving performance telemetry. Record provider choices as proposals, not installed services.
- Validate durable volumes for database and uploaded document binaries, `APP_KEY` recovery, secure secret backups, transactional MySQL dumps, encrypted versioned archives, off-instance storage, restore test and consistency across database/file snapshots.
- Distinguish **synthetic file encryption exercise** vs actual MySQL dump/restore vs end-to-end recovery. Check whether backups are runnable and observed, not merely documented.
- Evaluate zero/low-traffic behavior and OCI Always Free reclamation risk honestly; no artificial traffic or promises of nonstop availability.
- Assess startup/stop behavior, non-root web/worker execution, container storage-init ownership, secrets injection, health checks (DB authenticated `SELECT 1` where applicable), `restart` policy, TLS/reverse proxy and production approval gates.
- Plan responsible incident response, on-call contact, rollback/forward-fix, restoration validation, user communications and scheduled vulnerability reviews.

## 13. Audit Track K — UI/UX design quality and 20 AI-design indicators

*New screenshot: “20 AI Design Slop Indicators.” These are subjective heuristics, **not blanket prohibitions or accessibility rules**.*

Review the current UIM public site, member/admin views, DMS workspace and modals for inconsistent or gratuitous use of:

1. Tags and pills
2. Excessive italics
3. Instrument Serif or mismatched decorative serif usage
4. Excessive negative kerning
5. Overly detailed UI that obscures primary tasks
6. Unnecessary dividers
7. Too many close color shades/opacity treatments
8. Borders around every container
9. Decorative or overcomplicated diagrams
10. Verbose or redundant labels/help text
11. Breadcrumbs that look like code or are used unnecessarily
12. Gratuitous section numbering
13. Repetitive eyebrow labels above headings
14. Decorative dithering without purpose
15. ASCII art used as interface decoration
16. Excessive use of squircles or inconsistent radii
17. Overuse of monospace type where not meaningful
18. ALL-CAPS subtitles everywhere
19. Generic/overused gradient backgrounds
20. Periods in every heading/title without editorial reason

For each candidate, assess frequency, actual user impact, hierarchy, consistency, readability, visual density, responsiveness and task completion. **Do not remove useful breadcrumbs, section numbers, borders, badges, monospace technical values, radii or accessible contrast just because a video calls them “AI slop.”** Prioritize coherent typography (consistent heading style and sizing), accessible contrast, authentic visual identity, clear calls to action, high-quality modals, and uncluttered information density.

Respect existing client design constraints and identify opportunities with annotated page/component references. **No visual changes in this audit pass.** If screenshots are unavailable, list the exact safe browser capture procedure and mark visual conclusions NOT VERIFIED.

## 14. Audit verification plan and safe test gate

### Gate 0 — Establish safety

- Record repository revision, working tree, application environment, DB host/port/schema/account, guard variables, test runner and authorized UAT scope **without printing secrets**.
- Determine whether browser fixtures are fictional, whether storage is isolated, and whether the QA runner positively identifies a disposable DB. If any condition cannot be proven, **do not execute database-mutating tests**.
- Never run live attacks or external load tests; no automatic browser sign-in to real council accounts.

### Gate 1 — Static inspection

- Route/permission inventory, sources and migrations, security headers, configs, file storage, dependency reviews, Docker/Compose, CI jobs and existing reports.
- Check `APP_DEBUG`/demo/browser-check flags without reading or disclosing secret values.
- Report stale documentation and conflicts with actual source.

### Gate 2 — Isolated verification (only when permitted)

- Existing guarded PHPUnit suite, focused policy/IDOR regressions, approved browser smoke, role UAT and accessibility tests; bounded synthetic adversarial cases, with exact commands and exit codes.
- Tests may only touch a **verified disposable** MySQL schema/storage. Never infer safety from `APP_ENV=testing` alone.
- If CI has already passed, capture that evidence, but do not silently substitute its four-job smoke suite for full acceptance.

### Gate 3 — Staging/operations (proposal only in this audit)

- Document requirements for ARM64 actual runtime, TLS, domain/Cloudflare proxy settings, email sender, network firewall, persistent volume, authenticated health check, backups, queue/scheduler and institutional approval.
- No creation, provisioning, deployment or production validation without explicit later authorization.

## 15. Required report format and deliverables

Create or update **one self-contained consolidated report** at a safe, agreed documentation path, preferably:

`docs/audits/UIM_MASTER_SECURITY_AND_PRODUCTION_READINESS_AUDIT.md`

If that filename exists, do not overwrite without checking its contents; choose a distinct dated file instead. Include the following inside this **single report** (not five or ten disconnected reports):

1. **Executive summary** — current revision, environment, evidence scope, top risks, explicit audit/QA/production verdicts.
2. **Audit scope and applicability matrix** — each track A–K, all 12 API rules, 20 launch items and 20 UI signals; PASS / FAIL / PARTIAL / NOT APPLICABLE / NOT VERIFIED, with source references.
3. **System and trust-boundary inventory** — user roles, sensitive assets, modules, route groups, integrations, storage, queues and data flows.
4. **Findings register** — severity P0/P1/P2/P3 or CRITICAL/HIGH/MEDIUM/LOW/INFO; actual versus potential impacts; evidence, reproduction, affected roles and status.
5. **Safe verification log** — exact commands run, exit codes, conditions, pass/fail/skips, test datasets and evidence artifacts; no fabricated execution.
6. **Evidence index** — file paths and line ranges, CI job/run IDs, sanitized screenshot names, regression test IDs and dates.
7. **Prior-findings reconciliation** — earlier audit ID/status versus current code: FIXED / STILL OPEN / REGRESSED / SUPERSEDED / NOT VERIFIED. No assumptions based on old summaries.
8. **Remediation roadmap** — P0 release blockers, P1 before staging/go-live, P2 improvement backlog, P3 optional design refinements, ownership/effort/dependencies and safe retest criteria.
9. **Security and governance decisions needed** — institutional privacy review, retention, email sender/domain, backup destination, cloud ownership/handover, costs, availability expectations and real-client signoff.
10. **Final independent verdicts** — (a) code/CI readiness, (b) guarded functional/security UAT, (c) ARM64/staging readiness, (d) production/deployment readiness; use GO / CONDITIONAL GO / NO-GO / INSUFFICIENT EVIDENCE independently.

### Finding template (mandatory)

```text
ID:
Track / module / role:
Severity and priority:
Classification: CONFIRMED / POTENTIAL / NOT APPLICABLE / NOT VERIFIED
Evidence level:
Source file and line(s) / relevant route:
Preconditions and safe reproduction:
Expected behavior:
Observed behavior (actual evidence only):
Security, privacy, data integrity or user impact:
Recommended remediation (do not implement yet):
Regression test to add or run:
Owner / approval needed:
Disposition: OPEN / FIXED / DEFERRED / ACCEPTED RISK / BLOCKED
```

### Executive verdict discipline

- **PASS** means the relevant check was *actually verified* within scope.
- **PARTIAL** means some evidence or controls exist, but acceptance is incomplete.
- **NOT VERIFIED** is not a failure and is not a pass.
- **N/A** needs a concrete explanation based on UIM's real feature set.
- **NO-GO** requires identifying the specific release gate that remains blocked.
- Avoid arbitrary numerical scores unless a transparent weighted rubric and source evidence justify them.

## 16. Final OpenCode execution instruction

1. Read and understand all sections before taking action.
2. Inspect repo source and latest documents first; do not invent screenshots, routes, vulnerabilities or successful test results.
3. Execute safe read-only/static checks; run only explicitly guarded, isolated tests when every precondition is proven.
4. Produce the **single comprehensive Markdown audit report**, plus a short terminal summary with paths, key P0/P1 findings, verified checks and explicit readiness verdicts.
5. **STOP. Do not auto-remediate, change product code, modify production configs, commit, push or deploy.** Await the client's next instruction for a prioritized remediation phase.

---

## Screenshot-to-audit mapping (source-derived, not independent verification)

| Source screenshot theme | Incorporated into |
|---|---|
| 20 AI design slop indicators | Track K |
| 20 missing features of a “real” website | Track H |
| Production-ready app: architecture | Track A |
| Production-ready app: security | Tracks B–C |
| Production-ready app: edge cases | Track F |
| Production-ready app: database | Track E |
| Production-ready app: real-world testing | Track G |
| Production-ready app: after launch | Track J |
| 12 API security rules | Track C |
| Legal/privacy/licensing/SaaS checklist | Track I |
| Earlier five-part UIM audit pack | Tracks B, C, D, G, H, I, J, K and report protocol |

**Scope reminder:** UIM is a council document/request system, not a payment SaaS platform. Do not add payments, subscriptions, a cookie banner, analytics or a new API architecture simply to tick social-media checklist boxes.
