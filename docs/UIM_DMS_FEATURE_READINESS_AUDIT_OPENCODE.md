# OpenCode Prompt — UIM DMS & All-Committee Readiness Audit

## Role and purpose

Act as an **independent senior QA engineer, Laravel architect, product UX auditor, and security reviewer working for the client, not the developer**. Audit the **actual current repository and running local application** for CHS SC · UIM (Unified Internal Mechanism). The goal is to establish which planned document-management features already exist, which need improvement, and which should not be built yet.

**AUDIT ONLY. Do not implement fixes, refactor code, migrate schemas, change UI, commit, push, or deploy.** You may create isolated audit scripts, fixtures, screenshots, and reports in `qa-audit/dms-readiness/`. Do not modify existing application or developer tests. If tests require seed data, use the explicitly isolated testing environment only.

## Approved product direction

- UIM is an internal **document and workflow management system** for the College of Health Sciences Student Council.
- **All 10 committees** will use it, not just the formerly active committees.
- **Every person has an individual account**; members assigned to multiple committees use a single account with multiple assignments.
- Committees will create requests, upload and share documents, and review/approve submissions **inside UIM**; external Google Forms will no longer be used for council operations.
- **All committees use the same core request/review/approval workflow**; permissions and configured workflow authorities may vary by committee.
- Maintain the current white/off-white institutional design with restrained pine-green accents. Prefer consistent typography, clear hierarchy, readable tables/lists, accessible controls, and minimal motion.
- Preserve secure private document storage, server-side authorization, separation of duties, and audit trails.

## Read these first

1. `README.md`, `AGENTS.md`, `docs/ARCHITECTURE.md`, `docs/OPERATIONS.md`, and relevant workflow/deployment docs.
2. Existing `qa-audit/` reports, especially `EXECUTIVE_VERDICT.md`, `FINDINGS.md`, `RBAC_MATRIX.md`, `REMEDIATION_PLAN.md`, and any **later** P1/P2 remediation outputs. The earlier audit reported 87.2/100; **do not assume that score or its findings still describe the current tree**.
3. Routes, models, migrations, policies, middleware, services, controllers, views, frontend JS, configuration, tests, and CI workflows directly relevant to the audit.
4. If available, inspect the installed `design-taste-frontend` and `emil-design-eng` skills for UI critique principles. Do not install dependencies or treat design skills as evidence of functionality.

Record the Git revision, working-tree state, installed tools, and every relevant environmental limitation. Treat documentation as a claim to verify, not proof.

## Safety and execution rules

- First establish the test DB isolation guard. Database writes, browser account creation, seeders, migration resets, and destructive commands are permitted **only** on `chs_uim_test` (or an equivalently explicitly disposable test schema whose identity and permissions are proven). Never run destructive operations on the real `chs_uim` database.
- Never print, read into reports, or expose secrets, personal documents, OAuth tokens, or `.env` values. Use synthetic test users and records. Do not send real email, submit external Google Forms, call live OAuth, or alter production integrations.
- Avoid load/DoS testing; bounded single-user performance probes and safe query inspection are allowed.
- If the environment cannot safely start the app, continue with static analysis and label runtime claims **NOT VERIFIED**.
- For each conclusion distinguish **OBSERVED RUNTIME**, **VERIFIED SOURCE**, **EXISTING TEST ONLY**, **DOCUMENTED CLAIM**, **NOT TESTED**, and **MISSING**. A route, migration, button, or test name alone never proves a complete feature.
- Do not classify a proposed feature as a current product defect merely because the council has not commissioned it yet. Distinguish **bug/regression**, **security risk**, **feature gap**, **UX improvement**, and **operational dependency**.

## Phase A — Current functionality inventory

Map existing functionality across public, member, admin, executive, adviser, reviewer, approver, Secretariat, unassigned, and multi-committee contexts. Inspect relevant pages at desktop and mobile widths with Playwright, if available.

Inventory:
- authentication, individual account provisioning, active/inactive memberships, committee switching/context;
- all 10 committees: whether each has real assigned users, working views, requests, sharing, configurable review/approval authorities, and admin management;
- document creation/upload, metadata, lifecycle, revisions, downloads, permissions and sharing;
- document-access requests/offers, operational committee requests, approval state machine, comments, assignments, deadlines and notification delivery;
- existing document browse/list/search/filter, previews, folders, archiving, audit logging, reporting and analytics;
- leftover Google Forms, guest receipt/delivery, import, form-link, scheduled job, or admin configuration dependencies. Distinguish internal council form reliance from potentially legitimate external guest workflows.

For each item produce a **capability matrix** with location (route/UI), responsible code paths, roles, proof type, completeness, and limitations.

## Phase B — Folder directory and document management design audit

Audit feasibility of **private committee root folders plus an explicitly controlled Council Shared area**, with optional nested folders and breadcrumbs. Recommend data model and UX only; do not implement.

Investigate:
1. Is there already a folder model/table or analogous grouping mechanism? How would folders relate to documents, committees, academic years, and active shares?
2. Proposed folder CRUD: create, rename, move, archive, restore, delete; hierarchy constraints, duplicate names, cycles, maximum depth, transactions, race conditions.
3. Upload into folder; move/copy document across folders and committees; effects on document ownership, current shares, approval state, version history, and audit logging.
4. **Authorization independently on folder and document**: prevent tree navigation, search, previews, downloads, and API responses from revealing unauthorized content. Moving a file must never implicitly publish or approve it.
5. Private physical storage: don't use publicly reachable filesystem paths or a folder name/path as the permission boundary. Consider stable folder IDs and virtual hierarchy; safely handle rename/moves.
6. Empty state, breadcrumbs, list/grid modes, sorting/filtering, file type icons, accessible keyboard navigation, bulk selection, upload progress, mobile usability.
7. Migration approach for existing documents without losing authorization, approval history, original file objects, or links.

Present at least **two viable architecture options** (e.g., minimal virtual folder model versus more extensible scoped hierarchy), trade-offs, security impact, migration complexity, and a recommended MVP.

## Phase C — Additional feature gap analysis

For each feature below identify **Already complete / Partial / Missing / Not justified yet**, target roles, business value, risks, likely dependencies, and suggested priority. Do not assume absence without checking.

### High-value candidates
- Document version history with immutable old binaries, version metadata, compare/review semantics, and reapproval rules.
- Unified permission-filtered search across files, folder names, requests and optionally people; safe result counts and autocomplete.
- My Tasks / Action Center for assigned reviews, approvals, due dates, and unresolved requests.
- In-app notifications, read/unread, event correctness, noise controls, and optional digest delivery.
- Safe PDF/image previews, suitable headers and private streaming; other formats may use download-only fallbacks.
- Request ↔ supporting/final document association and discoverability.
- Academic-year workspaces, continuity, archival access, and committee officer handover.
- Reusable request templates (same workflow; no workflow builder).
- Trash/restore, archive, retention policy, deletion safeguards.
- Bulk file organization with item-by-item policy checks, audit trail, and partial failure handling.
- Audit/activity views and exportable council reports.
- Committee-scoped account onboarding and administration at 10-committee scale.

### Lower-priority / optional candidates
- Comments and mentions on files/requests.
- Saved views and filters.
- Storage quotas and upload usage.
- Ownership transfer after officer turnover.
- Background queues / worker and object storage readiness when deployment grows.

Assess feature interactions so recommendations do not create conflicting access semantics or redundant UI.

## Phase D — Authorization and abuse-case review

Verify *real* server-side RBAC through policies and representative direct HTTP tests, not hidden buttons alone. Use synthetic users as applicable: guest, unassigned, single-committee, multi-committee, Project Head reviewer, Facilitating Officer approver, Secretariat, executive administrator, adviser, and legacy admin.

Check:
- access to another committee's document, folder, request, file attachment, search hit, preview, and activity metadata;
- authority to create folders, move files, share across committees, approve, override, and administer identities;
- separation of duties and request state transitions;
- inactive/revoked assignments, removed shares, unknown/null committee keys;
- stale or signed links, download expiry, upload MIME/size, CSRF, mass assignment and IDOR;
- whether committee changes or future academic-year transfers risk permission persistence or privilege escalation;
- regressions, if any, relative to earlier audit.

For planned-only capabilities, give **threat scenarios and required acceptance tests**, not fabricated exploitation results.

## Phase E — UI/UX design audit

Inspect the live public, member, admin, and shared workflows using Playwright at **320/390/768/1440px** when safe. Capture selected screenshots. Review representative empty/populated/error/permission-denied states and multi-committee contexts.

Evaluate:
- navigation and information architecture at 10-committee scale;
- distinction between **My Documents**, **Committee Documents**, **Shared with Me**, **Pending Review**, **Archives**;
- findability of upload, create folder, share, request, review/approve, and back navigation;
- document list density, folder browsing, detail panel, status and permission clarity;
- forms, confirmation dialogs, loading/validation/errors, keyboard order, focus restoration, labels, reduced-motion handling;
- whether UI language matches permissions and workflow states;
- visual consistency in type scale, spacing, color, border, iconography and component reuse.

Use Taste Skill for **overall hierarchy and usability critique** and Emil's guidance for **interaction polish** if present, while treating both as optional design references. Do not blindly redesign or add decorative motion. Separate **existing UI defects** from **recommended future design concepts**. If axe-core is available, run a bounded accessibility scan; otherwise report that WCAG conformance remains unverified.

## Phase F — Quality, architecture, scale and operations

- Check relevant existing tests, their stability, CI gating, coverage and fixture quality. Inspect outcomes of any prior P1/P2 remediation rather than assuming it completed.
- Assess database indexes, paginated directory queries, recursive folder listing approaches, N+1 risks, bulk operation transactions, optimistic/concurrent updates, deadlocks and storage consistency.
- Check private storage backup/restore, retention, queue delivery reliability, audit/event traceability, document integrity, and migration rollback strategy.
- Differentiate short-term needs for a single college council from optional multi-node scalability; do not prescribe unnecessary microservices or paid infrastructure.
- Run safe targeted test suites and bounded browser probes if feasible. Record exact commands, pass/fail/skip and limitations.

## Required deliverables

Create `qa-audit/dms-readiness/` with:

1. `EXECUTIVE_SUMMARY.md` — concise client-facing verdict: current suitability for all 10 committees, major unknowns and next decision.
2. `CAPABILITY_MATRIX.md` — existing, partial, missing, not-tested features, roles, routes, evidence.
3. `FOLDER_ARCHITECTURE_OPTIONS.md` — model choices, recommended MVP, permission and migration rules, failure scenarios.
4. `FEATURE_GAP_ANALYSIS.md` — ranked feature-by-feature assessment, impact/effort/dependencies.
5. `RBAC_AND_SECURITY_GAPS.md` — measured findings separated from hypothetical future threats; role × action matrix.
6. `UI_UX_AUDIT.md` — page-level findings, screenshots, mobile/accessibility evidence, design-system recommendations.
7. `TECHNICAL_READINESS.md` — database, performance, queue/storage, testing, CI and deployment considerations.
8. `IMPLEMENTATION_ROADMAP.md` — phased, dependency-aware plan with small vertical slices and acceptance criteria; prioritize foundational folder permissions and all-committee rollout before cosmetic changes.
9. `TEST_LOG.md` — reproducible commands, environment, outcomes, blockers, evidence filenames.
10. `OPEN_QUESTIONS.md` — **only** decisions requiring council/client input, with sensible default recommendations.

Include `evidence/logs/` and `evidence/screenshots/` only where meaningful. Do not write raw secrets, real account details, or real private document content into reports.

## Reporting standard

Each confirmed issue must include: ID, severity, category, affected users, expected vs observed, reproducible steps, relevant file/path/line or route, evidence, impact, and suggested correction. **Use Critical/High/Medium/Low/Info for bugs and security issues**; use P1/P2/P3 independently for feature priorities.

For the roadmap, provide: phase, change, reason, code areas likely affected, migration/data safety considerations, RBAC acceptance criteria, browser UX acceptance criteria, tests, dependency and relative effort (S/M/L). Identify **must have before 10-committee rollout**, **should have soon**, and **nice to have**.

Do not provide an arbitrary overall numeric score without an explicit weighting and evidence. Be honest about uncertainty; avoid phrases such as “fully secure,” “production ready,” or “all tests passed” when meaningful areas are untested.

## Final chat response

Once complete, give me:
1. A direct **client-facing assessment** of current readiness for all 10 committees.
2. Top 5 genuine existing defects/risks (if any) and top 5 highest-value feature gaps.
3. Whether folders can be introduced without reworking document authorization or breaking workflows.
4. What should be developed first, second, and later, with reasons.
5. A list of reports created and exact test outcomes/limitations.

**Complete the audit autonomously where safely possible. Do not implement any feature. Do not commit, push, or deploy.**
