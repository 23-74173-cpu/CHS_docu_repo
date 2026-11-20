# CHS SC · UIM — Oracle Cloud Hosting Preparedness and Disaster Recovery

**Status:** DEFERRED / FUTURE WORK — NOT AUTHORIZED TO EXECUTE NOW  
**Current priority:** Complete the ongoing UIM Documents backend blocker remediation, regression verification, and acceptance decisions.  
**Purpose:** Preserve one reusable OpenCode handoff covering OCI Always Free hosting readiness, secure deployment, email delivery, monitoring, backups, and disaster recovery.

> **Instruction to OpenCode:** Do not execute this document until the client explicitly authorizes the hosting-readiness phase. The existence of this file is not permission to deploy, create cloud resources, change infrastructure, or modify the ongoing Documents remediation work.

---

## Future OpenCode Master Prompt

### Role and objective

Act as a senior Laravel engineer, Linux/DevOps engineer, cloud security engineer, and site reliability engineer. Prepare the **College of Health Sciences Student Council — Unified Internal Mechanism (CHS SC · UIM)** for maintainable, cost-conscious hosting on **Oracle Cloud Infrastructure (OCI) Always Free**, with a practical recovery plan for a student-council system that may see low activity for weeks.

Target stack, subject to source inspection and actual OCI limits:

- Existing Laravel/Blade application, current supported PHP version and extensions
- Nginx + PHP-FPM on a compatible **ARM64** Linux VM
- MySQL-compatible database, using the application's current supported version
- Laravel scheduler and persistent queue workers
- Private uploaded-document storage with server-side authorization
- HTTPS/TLS, domain/DNS configuration, outbound transactional email
- GitHub Actions or existing CI/CD, with manual production approval
- Off-instance encrypted backups, monitoring, alerting, and a tested restore runbook

**Do not introduce a new application architecture, second document store, or second authorization system.** Do not assume that an Always Free VM can be provisioned or continuously retained.

### 0. Mandatory prerequisites and safety boundaries

1. Read `AGENTS.md`, repository deployment/QA instructions, the **latest** backend acceptance/remediation reports, and the current branch/HEAD/status. Resolve current project readiness from fresh evidence; do not rely on an old report's GO/NO-GO.
2. **Block hosting implementation if the Documents backend remediation or relevant security/data integrity gates remain open.** A plan/report may be drafted, but no deployment work follows until authorized.
3. Preserve all modified/untracked code and council data. Never reset, stash, overwrite, or discard work without explicit instructions.
4. This prompt initially authorizes **local inspection, design, documentation, and non-destructive checks only**. Do not create cloud resources, sign in to OCI, generate chargeable services, change DNS, configure real SMTP, modify production secrets, deploy, or push/merge commits without separately explicit client approval.
5. Do not touch `chs_uim_test`, production/staging databases, EHR containers, or other projects. Do not bypass the project's DB/test guards.
6. Never disclose passwords, SMTP credentials, API tokens, private keys, database dumps, or sensitive documents in reports or Git.
7. If current OCI specifications, quotas, pricing, email limits, or policies matter, verify them against **current official Oracle documentation and the actual tenancy**, noting the verification date. Do not hardcode legacy Ampere A1 figures, free-email quotas, or paid-upgrade assumptions.
8. Require institutional approval for council data governance, accounts, email sender domains, DNS changes, backup destinations, and infrastructure ownership.

### 1. Architecture and capacity assessment

Inspect the UIM application and identify actual infrastructure needs:

- PHP version/extensions and ARM64 availability; Composer/npm/build dependencies.
- Laravel session/cache/queue drivers; scheduler tasks and supervisor requirements.
- MySQL version, connection demands, migrations, indexes, transactional behavior.
- Document volumes, maximum file sizes, upload handling, private binary access, disk growth.
- Peak and low-traffic patterns, approval deadlines, email volume, storage retention.
- Network exposure, inbound/outbound ports, HTTPS certificate renewals, time synchronization.
- CI/CD, rollback mechanism, audit logging, log rotation, and permission model.

Propose a **minimal single-VM reference architecture** only if suitable; explain its single-point-of-failure risk. Compare using local VM storage and any qualifying OCI Object Storage allocation for encrypted backups, noting that backups must also exist **outside the VM and ideally outside the account/failure domain**. Do not assume object storage, email, backup, IP, or network egress is unlimited or free without verification.

Deliver a capacity estimate with explicit assumptions and a **free-tier budget/risk table**; include what would trigger costs or exceed quotas. Provide an ARM64 compatibility matrix and honest blockers.

### 2. Secure host and application deployment plan

Prepare a reproducible, documented procedure, not a live deployment:

1. OCI tenancy/region/identity and MFA plan, least-privilege IAM, budget controls, alerts, and access ownership/handover.
2. VM choice, boot volume, security lists/network security groups, loopback-bound MySQL, host firewall, secure SSH key handling, no public database port.
3. Operating system hardening, security updates, non-root service identity, file and directory ownership, SSH hygiene, and log retention.
4. Nginx, PHP-FPM and Laravel production settings (`APP_DEBUG=false`, valid `APP_KEY`, trusted proxies, rate limiting, request size limits, security headers).
5. Private document storage outside public web root, authenticated download routes, disk permissions, archive/version integrity, and no static public document URLs.
6. MySQL installation/configuration, restricted credentials, backup-consistent restore strategy; avoid committing or logging secrets.
7. Laravel queue worker supervised by systemd (or existing supervisor), scheduler via systemd timer/cron, idempotent scheduled work, clean restarts, and failed-job recovery.
8. HTTPS certificates and renewal monitoring, domain/DNS prerequisites, trusted redirects, safe downtime/error pages.
9. A **staging/validation-first** deployment plan with manual production approval, reversible application deploys, migration-review gates, and restoration steps rather than unsafe migration rollback assumptions.
10. GitHub Actions pipeline with ARM64-compatible build/deployment strategy, secrets isolation, test gates, optional artifact signing/checksums, and no unattended destructive migration or production release.

Provide sample configuration **templates with placeholders only** where useful. No real keys, user details, hostnames, domains, or IPs should be embedded.

### 3. OCI Email Delivery and Laravel notification readiness

Evaluate OCI Email Delivery as a transactional SMTP provider and compare it briefly to the existing/planned Gmail SMTP approach, focusing on setup cost, limits, deliverability, operational ownership, and portability.

Plan and verify:

- Current OCI Email Delivery availability, eligibility, charges, throughput/sending limits, and any approval restrictions for the selected region/tenancy.
- IAM policies and SMTP credentials (stored only in a secret manager or protected runtime environment), approved sender identity and domain ownership.
- Domain DNS controls, SPF, DKIM and DMARC, envelope sender/bounce handling, and proper alignment; use an institution-approved sender/domain.
- Laravel mailer SMTP settings with **placeholders**, `MAIL_FROM_*`, transport security, retry/backoff, queueing and safe failure behavior.
- Transactional notifications: request updates, document review/approval, sharing, expiring access and account recovery, subject to real authorization and privacy rules.
- Links to authenticated UIM pages instead of emailing sensitive attached documents.
- Recipient privacy, unsubscribe/applicable opt-out considerations for non-essential mail, message throttling, audit metadata, and suppression of redundant actor notifications.
- Controlled delivery tests to approved test addresses, bounced/rejected messages, mail queue failures, and rate-limit handling.

**Acceptance:** An approved real-world SMTP delivery test only after domain and sender authorization; before that, validate via fake/local mail transports. Never present an untested configuration as working.

### 4. Legitimate low-traffic reliability measures

Do **not** implement fake users, automated traffic generation, artificial CPU burn, continuous downloads, cryptocurrency workloads, or other techniques to evade Always Free idle-resource policies.

Instead prepare:

- Lightweight unauthenticated `/health` or `/up` endpoint without sensitive internal information.
- Authenticated/restricted deep-health checks for DB, storage, and queues, with strict timeouts and safe output.
- External uptime monitoring **outside OCI**, with email or other incident alerts.
- OCI-native metrics/alarms/notifications where eligible within verified cost allowances; monitor CPU, memory, volume capacity, network errors, process failures, queue delay, scheduled-task health, certificate expiration, and backup recency.
- Systemd restart-on-failure policies and boot-on-restart, plus clear limits to prevent crash loops.
- Routine maintenance: security patches, database integrity checks, log rotation, expired temporary data cleanup, and queue monitoring.

Clearly distinguish **prevention of application-process downtime**, **detection of VM/cloud failure**, and **recovery after instance reclamation**. State explicitly that none of these provides an exemption from OCI's idle-reclamation rules or guarantees Always Free capacity.

### 5. Backup and disaster recovery design

Treat UIM as a system of record for committee documents, request history, users, approvals, versions, and access grants. Design backups that preserve **both database state and corresponding uploaded binaries**.

Specify:

1. **Recovery objectives:** Propose provisional RPO/RTO targets for client approval; do not claim guaranteed recovery times, especially if Always Free VM capacity is unavailable.
2. **Database:** encrypted transactionally consistent MySQL backups (or validated physical backups), scheduled with retention policy and restore verification.
3. **Files:** encrypted private document storage backups, including immutable version binaries and supporting metadata; reconcile database-to-file references after restore.
4. **Secrets/config:** separately protected recovery of `APP_KEY`, SMTP credentials, DB secrets, encryption keys, DNS/TLS/deployment config; no secrets in Git or ordinary reports. Losing Laravel `APP_KEY` can invalidate encrypted application data.
5. **Offsite copies:** at least one backup outside the VM; prefer another account/provider/failure domain when feasible, subject to council authorization, cost and data-protection requirements.
6. **Integrity:** manifests, checksums, encryption, access controls, versioning, backup job outcome, alerts on missed/failed backup, and periodic sample restore exercises.
7. **Retention:** propose practical daily/weekly/monthly retention tiers and estimate storage/egress; do not silently delete council records or change document retention rules.
8. **Recovery workflow:** determine whether the VM still exists; recover service processes first if possible; otherwise provision approved replacement capacity or alternate host, restore OS/app, database, files, secrets and queues, verify domain/TLS and role-based downloads, and announce service restoration.
9. **Failure scenarios:** host crash, failed package upgrade, MySQL corruption, accidental document deletion, leaked secret, full disk, instance/volume loss, OCI account lock, regional capacity shortage, and email-provider outage.
10. **Testing:** execute restoration only in a separately authorized disposable environment with synthetic/test data; no production overwrite, no destructive restore rehearsal on the active DB.

Include a risk register that distinguishes single-VM hosting risks from OCI Always Free-specific reclamation/capacity risks, with mitigations and residual risk.

### 6. Incident response and ownership handoff

Document:

- Who owns the OCI tenancy, domain, GitHub repository, email sender domain, billing alerts, backup repository, and recovery credentials.
- At least two authorized maintainers where institutionally permissible; MFA and emergency access with audit trails.
- Incident severity, alert routing, escalation when student officers graduate, and an emergency read-only council announcement path outside the VM.
- Security-event response: temporarily stop sensitive access, rotate affected credentials, revoke sessions/tokens where appropriate, preserve logs, restore from trusted backups, and notify stakeholders under applicable rules.
- A succinct **operator runbook** for a future student council team with commands only where safe and fully verified.

### 7. Validation plan and approval gates

Work in stages, with a separate explicit client authorization before any live deployment:

**Gate A — Readiness-only:** inspect source, propose reference architecture, identify missing prerequisites, estimate costs, and prepare secure templates/runbooks. This is the initial permitted scope when this deferred prompt is eventually activated.

**Gate B — Disposable staging rehearsal:** only when explicitly approved, provision a clearly isolated test target; verify ARM64 compatibility, deployment, TLS, worker/scheduler operations, SMTP sandbox, monitoring, backup and restore with non-sensitive fixtures.

**Gate C — Production go-live:** only after backend acceptance, approved institutional governance, domain/email ownership, documented restore rehearsal, test evidence, backup coverage, budget approval, and explicit deployment authorization.

Do not auto-advance between gates. Stop on unexpected costs, unsafe migration steps, missing access, or insecure credentials.

### 8. Required output files (future run)

Create the following **only when the future task is authorized**, using actual source evidence and clearly marked assumptions:

- `docs/hosting/OCI_ALWAYS_FREE_READINESS_ASSESSMENT.md` — environment matrix, limits and billing risk, architectural choices, ARM64/dependency verification, blockers and GO/NO-GO.
- `docs/hosting/OCI_SECURE_DEPLOYMENT_RUNBOOK.md` — staged installation, Laravel/MySQL/Nginx/queue/scheduler, CI/CD, TLS and rollbacks, with placeholders.
- `docs/hosting/OCI_EMAIL_DELIVERY_SETUP.md` — SMTP/DNS/IAM/mail queue prerequisites, limits and controlled test plan.
- `docs/hosting/OCI_MONITORING_AND_LOW_TRAFFIC_OPERATIONS.md` — monitoring, alerts, legitimate maintenance, service supervision and Oracle reclamation caveats.
- `docs/hosting/UIM_BACKUP_AND_DISASTER_RECOVERY.md` — RPO/RTO proposals, encrypted offsite backup design, restoration and verification procedure.
- `docs/hosting/OCI_HOSTING_DECISIONS_AND_ACCEPTANCE.md` — approvals required, residual risks, ownership and handover, acceptance matrix.

Every report must distinguish **verified**, **source-reviewed**, **proposed**, **blocked**, and **requires client approval**. If a file already exists, inspect and extend it carefully rather than overwrite unrelated work. Include exact verification commands/results only when actually executed.

### 9. Final guardrails

- No change to the active Documents backend remediation task.
- No OCI provisioning, paid upgrade, resource purchase, domain/DNS action, email delivery activation, GitHub secret mutation, or server deployment without explicit approval.
- No commits, pushes, or releases unless separately instructed.
- No synthetic load intended to manipulate OCI idle-reclamation measurements.
- No claim of guaranteed 24/7 availability, guaranteed Always Free inventory, or zero cost without tenancy-specific verification.
- No data retention/account deletion policy changes without client decisions.
- No assumption that OCI-native backups in the same tenancy constitute sufficient independent disaster recovery.

**Future completion criterion:** Produce a reviewable, evidence-backed hosting-readiness and disaster-recovery package that an authorized maintainer can follow, and explicitly identify all prerequisites before exposing real student-council data.

---

## Current action

**Do nothing from this hosting prompt now.** Continue the existing `UIM_DOCUMENTS_BACKEND_BLOCKERS_RESOLUTION_RESULTS.md` workstream (request-download 403 errors, workflow view context, materialized folder-key constraints, legacy migration reconciliation, and regression tests). Revisit this document only after that workstream is resolved and the client explicitly chooses to begin OCI hosting preparation.
