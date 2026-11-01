# CHS SC · UIM — OCI Always Free Predeployment Audit & CI/CD Plan

**Type:** Ready-to-run OpenCode audit prompt  
**Project root:** `repository root`  
**Prepared:** November 1, 2026  
**Authorization:** READ-ONLY SOURCE AUDIT + MARKDOWN DOCUMENTATION. **No VM creation, no deployment, no infrastructure changes.**

## Master prompt for OpenCode

Act as a senior Laravel/PHP engineer, MySQL DBA, OCI Always Free cloud architect, Linux/DevOps engineer, CI/CD and security engineer. Audit the **actual current** CHS SC · UIM repository and produce a concrete plan that lets the operator choose the correct **truly Always Free** Oracle Cloud VM, configure it safely, and eventually deploy through GitHub Actions with a manual production gate. Cloudflare Free is a possible DNS/TLS/proxy layer, not a replacement for the PHP/MySQL host.

### Nonnegotiable safety and scope

1. Read `AGENTS.md`, current git status/HEAD, `composer.json`/lock, `package.json`/lock, `.env.example`, Laravel `config/`, migrations, models, document storage, queue/scheduler/mail configuration, Dockerfiles, deployment scripts, `.github/workflows`, guard scripts, and latest `qa-audit/`, `phase7-docs/` and relevant `docs/` reports.
2. Preserve **all modified/untracked files** and current Phase 7 work. Never reset, clean, stash, checkout, merge, commit, push or deploy.
3. No cloud provisioning, account sign-in, billing change, paid upgrade, domain/DNS edits, production secrets, VM/OS install, application configuration mutation, test database access, database migrations, seeders, or test execution. **Only read source and create reports/templates in `docs/hosting/`.**
4. Do not read or expose real secret values, `.env` passwords, private SSH keys, user data, database dumps or private uploaded documents. Redacted variable names and placeholders only.
5. Base findings on **actual repository evidence** and **current official documentation**. Give file paths/line ranges and official URLs with checked dates. Mark everything VERIFIED, PROPOSED, UNKNOWN, BLOCKED or NEEDS APPROVAL. If web access or tenancy visibility is missing, explicitly require manual verification; do not invent figures.
6. $0 ongoing hosting is the hard preference. Separate **Always Free / Free Trial only / potentially billable / unavailable / unknown**. A service advertised as free is not necessarily Always Free under this tenancy's quota.
7. Keep VM provisioning readiness distinct from deploying real student council accounts/documents; Phase 7 technical and organizational acceptance remains a separate release gate.
8. Design long-term ownership independently of the operator's student GitHub account. Repository ownership may transfer to a council organization later.

### A. Application and workload inventory

Inspect and document the actual PHP/Laravel, extensions, Composer, Node/Vite, native libraries and runtime requirements; whether target Ubuntu/Oracle Linux ARM64 can satisfy them. Check DB engine/version, connections/locks/migrations, session/cache/queue drivers, schedule, notifications, Google OAuth, mail and any long-running jobs. Identify whether Chromium/Playwright is CI-only or necessary on the VM. Inventory document storage: authorized downloads, private uploaded binaries, versioning, max upload size, file counts, retention, database-to-file consistency and backup requirements. Capture expected users, peak concurrency, estimated monthly requests, storage growth, email volume; explicitly ask for unknown inputs in the report without assuming answers. Identify latest verified Phase 7 status and technical deployment blockers. Output a requirements table: component / required or optional / resource needs / source / risk.

### B. Exact Oracle Always Free VM and cost selection

Verify current official OCI limits and the user's eventual account-specific limits: home region/availability domains; A1 ARM `VM.Standard.A1.Flex` OCPU-hours and GB-hours; eligible total RAM/OCPU for a full month; block volume/boot minimum and total quotas; public IPv4/VNIC, network egress, object storage, monitoring, backup and email eligibility. Include the x86 `VM.Standard.E2.1.Micro` alternative, and explain why 1 GB RAM may not satisfy Laravel + MySQL + worker. Evaluate A1 supply scarcity, region latency to the Philippines, selected OS image licensing, Free Trial expiry and idle reclamation. Check all billable traps: oversized volumes, paid images, extra public IPs, load balancers, storage, backups, databases, email, egress and account upgrades. Do not assume free inventory can actually be provisioned.

Produce three proposals: **(1) recommended single-VM Always Free UIM footprint**, **(2) smaller staging footprint if simultaneous quota supports it**, **(3) no-capacity fallback**. For each give specific shape, OCPU, RAM, OS image, disk, network, combined quota arithmetic, estimated monthly usage/cost, dependencies, capacity risk and why it is or is not suitable. Clearly label settings requiring OCI console verification before clicking Create.

### C. ARM64 dependency compatibility

For every actually required production dependency provide package, current repo version/constraint, ARM64 package/build availability, compatibility with the chosen OS/PHP version, verification command for a future disposable VM, and fallback. Include PHP-FPM, extensions (e.g. bcmath, gd, intl, zip, pdo_mysql only if required), Composer, Node/Vite build strategy, MySQL server/client, optional image/PDF processing, queue/systemd, backup tooling and SSH tools. Never silently select an OS PHP package that fails the composer platform requirement. Clearly separate build-on-CI from build-on-VM.

### D. Secure network, Cloudflare and domain

Define OCI VCN, public subnet/route/Internet Gateway, NSG/security lists, VM firewall, SSH and HTTPS, trusted proxy and TLS design. Use default-deny ingress; SSH limited to controlled IPs where practical; **never expose MySQL 3306, dev server, queues, internal metrics or admin-only ports**. Compare (a) Cloudflare proxied DNS to OCI public origin with secure origin TLS and (b) Cloudflare Tunnel with `cloudflared`; explain origin exposure, required domain/zone control and cost. Validate whether free third-party subdomain can actually be put behind Cloudflare. Do not assume a `.com` domain is free. Address DNS A/AAAA/CNAME, Cloudflare SSL strict mode, redirects, Laravel `APP_URL`, trusted proxies, cookies/session, CSRF, CSP, OAuth redirect URI, email SPF/DKIM/DMARC and institutional domain ownership. Produce a port matrix and DNS plan with placeholders only.

### E. Linux hosting architecture

Specify Nginx/PHP-FPM/Laravel/MySQL topology, worker/scheduler via systemd or a justified alternative, process memory/CPU budget, OPcache, persistence, disk partitioning, file permissions, least-privilege deployment account, SSH-key recovery, patching, log rotation, malware-safe uploads, rate limits and restart on boot. Ensure public web root is Laravel `public/`, private document storage is not served statically, `.env`/`.git`/backup files are inaccessible. Include production security settings, error monitoring, health checks, backup-safe migration practices and a compact future operator setup checklist **without executing it**.

### F. GitHub Actions CI/CD with future repo ownership transfer

Inspect existing `.github/workflows` and propose a zero-cost-conscious CI/CD system.

**Continuous Integration:** PR and push to approved branches; locked Composer/npm installs; PHP-version and extension parity; formatting/lint/static checks; Laravel tests with a CI-local disposable MySQL service plus fail-closed DB target guards; frontend build; security/dependency review; appropriate browser smoke if available. Distinguish GitHub-hosted x86 CI from ARM64 production; do not assume native dependencies are portable. Specify concurrency cancellation, action pinning, least-privilege `GITHUB_TOKEN`, dependency caching, timeouts, artifacts, PR fork trust boundaries and no secrets on untrusted code.

**Delivery (not activated):** prefer CI-built release artifacts and manual `workflow_dispatch` deployment after all tests and explicit human sign-off. Compare SSH/rsync deploy vs pull-based agent and potential alternatives. Specify non-root deploy identity, pinned SSH host key, restricted deploy secret, release directories, shared `.env`/private storage, reversible atomic release switch where safe, migration review, health check, queue restart, rollback and alerting. **No automatic production deployment from merge, pull request or fork.** If using GitHub Environments, verify exact free-plan and public/private repo restrictions: required reviewers and environment secrets may not be available for private repos on GitHub Free. Give a feasible manual approval alternative if unavailable. Consider repo transfer into council GitHub organization, DNS/OCI ownership independence, deployment key/secret rotation and protection-rule revalidation. Do not rely on the GitHub Student Developer Pack.

Deliver a pipeline table with trigger / jobs / target / secrets / approval / rollback / estimated free-tier limitations; and **non-executable sample YAML** under `docs/hosting/examples/` with placeholder secrets. Do not modify active workflows.

### G. Database, storage, backup and disaster recovery

Estimate VM disk space across OS, DB, indexes, app, uploads/document versions, logs, release artifacts, temp exports, swap, and local backup staging. Design MySQL loopback access with least privilege; persistent session/queue storage; database + file backups that are **consistent with each other**; encryption, checksums and off-instance **preferably off-provider/account** copies. Preserve Laravel `APP_KEY` recovery material securely outside Git. Document retention/restore checks, periodic disposable restore rehearsal, recovery from corrupted DB, VM/volume loss, OCI host scarcity, leaked secrets, account lock, disk full, domain loss and failed deployment. Include provisional RPO/RTO requiring council approval; no claim of guaranteed uptime. For idle reclamation, recommend monitoring and backups **not fake traffic or artificial utilization**.

### H. Governance, costs and operational ownership

Assess data privacy of student council documents/accounts, retention/purge approvals, who owns OCI tenancy, card/billing alerts, GitHub org/repo, DNS zone, OAuth credentials, email sender, backups and SSH recovery. Recommend two authorized maintainers/MFA when feasible and a turnover process after graduation. Explain Free Trial vs Always Free and whether an account card verification may be needed. Design budget alerts/quotas and a stop-if-cost-unknown gate. Map current technical Phase 7 issues to production no-go criteria without conflating them with empty-VM readiness.

### I. Mandatory deliverables (Markdown only)

Create or carefully reconcile these files under the repository; preserve existing authored work:

1. `docs/hosting/OCI_PREDEPLOYMENT_AUDIT.md` — findings, workload inventory, architecture and risk register.
2. `docs/hosting/OCI_ALWAYS_FREE_INSTANCE_SPEC.md` — exact VM spec, competing options, monthly free quota math, region/capacity risks, pricing traps.
3. `docs/hosting/OCI_ARM64_COMPATIBILITY_MATRIX.md` — production extensions/packages and verification plan.
4. `docs/hosting/OCI_NETWORK_CLOUDFLARE_AND_TLS.md` — network/port diagram, firewall, DNS, Tunnel vs origin.
5. `docs/hosting/OCI_GITHUB_ACTIONS_CICD_PLAN.md` — CI, release, security, manual approval, rollback and repo ownership handover.
6. `docs/hosting/examples/ci-proposed.yml` and `docs/hosting/examples/deploy-proposed.yml` — annotated **INACTIVE templates** only.
7. `docs/hosting/OCI_EMAIL_OAUTH_AND_DOMAIN.md` — Google login/email/DNS prerequisites and approvals.
8. `docs/hosting/OCI_BACKUP_DISASTER_RECOVERY.md` — DB/binary backup design, restoration and monitoring.
9. `docs/hosting/OCI_VM_CREATION_PREFLIGHT.md` — operator-ready OCI console choices, SSH-key preparation, networking, validation and checklist in sequence.
10. `docs/hosting/OCI_GO_NO_GO_AND_DECISIONS.md` — concise requirements matrix with PASS/PARTIAL/BLOCKED/UNKNOWN, evidence and responsible approver.

Use the previously prepared `UIM_ORACLE_HOSTING_PREPAREDNESS_AND_RECOVERY.md` if locally accessible as historical input, but **reverify** facts and do not assume past conclusions remain current. If the file is not present, proceed from source inspection; do not pretend it was read.

### J. Final OpenCode summary requirements

Report clearly:

1. **Recommended exact Oracle VM creation settings** (and monthly free resource arithmetic).
2. What the operator must prepare **before** OCI account and VM creation (home region, identity, payment verification, SSH key, public IP, VCN/subnet, budget alerts, eligible image).
3. ARM64 compatibility verdict with verified and unresolved dependencies.
4. CI/CD plan including GitHub Free/private repository limitations, safe approval and rollback.
5. DNS/Cloudflare and authentication/email readiness.
6. Disk/storage/backup/recovery plan, ownership and major risks.
7. Two **independent verdicts**: `VM PROVISIONING READY / BLOCKED` and `UIM APPLICATION DEPLOYMENT READY / BLOCKED`.
8. A finite ordered next-action list and explicitly named approvers/unknowns.

**Never create a VM, alter DNS, configure paid services, start the production deployment, commit, push, or deploy as part of this prompt. Stop after documentation.**

---

## Official verification links (recheck at execution time)

- Oracle Always Free resources: https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm
- Oracle Free Tier / trial behavior: https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier.htm
- GitHub Environments: https://docs.github.com/en/actions/reference/workflows-and-actions/deployments-and-environments
- GitHub environment limitations: https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments
- Cloudflare Tunnel setup: https://developers.cloudflare.com/tunnel/get-started/

**Baseline checked November 1, 2026:** OCI documents an aggregate Ampere A1 Always Free allowance of **1,500 OCPU-hours and 9,000 GB-hours per month** (equivalent to **2 OCPUs and 12 GB RAM** for an Always Free tenancy), and a **200 GB aggregate eligible block-volume allowance** with boot-volume minimums and other constraints. These are **not guarantees of VM availability**. Idle reclamation and region-specific scarcity remain risks. Verify all quotas in the actual account before provisioning.
