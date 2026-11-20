# CHS SC · UIM — Security, Agent Tooling & Performance Integration

## Superseding deployment/priority decision — 20 November 2026

Use [Hostinger implementation plan](HOSTINGER_IMPLEMENTATION_PLAN.md) H0–H7 for the
current production backlog and [master status](../qa-audit/PROJECT_PHASE_STATUS.md)
for dated evidence. Hostinger Premium/PHP 8.5/MariaDB is final; this is a plan, not a
database change or acceptance. Preserve Laravel policies and record-level isolation,
fresh proof, private streaming, session revocation and atomic audit writes. Restrictive
ledger grants are optional host hardening; app-enforced audit logging has explicitly
reduced tamper resistance. QA guards are not relaxed. Agent installations are optional
and no longer release prerequisites; Oracle/VPS/Appwrite and resident-container-service
production requirements are superseded. Earlier MySQL/Docker-only wording and phase
priorities below are historical; their scoped technical evidence remains intact.

## Objective
Integrate the screenshot-inspired security checklist, selected agentic developer tools, and evidence-based website performance improvements into the **remaining UIM work**, while preserving the existing Laravel/Blade/MySQL architecture, RBAC, approved Documents Workspace UI, and unified Docker QA environment.

**Repository:** current project repository
**Database:** MySQL 8.x (do **not** pretend it has PostgreSQL-native `CREATE POLICY` RLS)
**Current status:** Master Phases 4–6 have guarded technical acceptance for their stated scope. Master Phase 7 is **TECHNICAL PASS** for its frozen technical criteria: the final guarded PHPUnit regression passed 636 tests (635 passed, 1 intentional skip, 0 failures/errors, 6,293 assertions); the six affected focused suites passed 81 tests/673 assertions; and the prior responsive authenticated browser acceptance passed 100 checks across 320/390/768/1024/1440px. Committee-request audit events, blocked delivery, denied revision preservation, cross-account isolation, concurrency, and bounded performance evidence are recorded in the Phase 7 acceptance report. The historical direct 3-test run remains unverified. Council/client approval, retention/purge policy, severity/performance thresholds, and production deployment authorization remain separate unresolved organizational decisions. Agent-tool installations and Phases 8–9 remain deferred.
**Execution principle:** Audit first; integrate incrementally; measure and test; never weaken existing safeguards.

## A. Security requirement: MySQL-compatible row-level access control

The screenshot's three principles are accepted as requirements:

1. **RLS ON for every applicable data table:** On MySQL, implement and verify **equivalent record-level isolation**, not native PostgreSQL RLS. Inventory sensitive tables and document whether each requires committee scoping, ownership scoping, explicit share/grant checks, privileged oversight, or truly public access. Avoid indiscriminately adding `committee_id` where relationships already determine scope.
2. **Rules for reads AND writes:** Apply consistent server-side authorization and scoped queries to SELECT/list, search, count, export, retrieve/download, create, update, approve/reject, move, archive/restore, and delete. Scope by authenticated actor, active committee, assignment/authority, ownership, and effective non-expired grants; fail closed. Keep the existing distinction between executive oversight and actual file access. Use Laravel policies/gates, service-layer checks, constrained mutations and relational integrity; use transactions and row locks when warranted.
3. **Test as another user:** Add negative cross-role and cross-committee tests with independent authenticated sessions and direct-ID, changed-active-committee, revoked-grant and expired-grant scenarios. Check 403/404 responses, no record-count/name leaks, and no unauthorized mutation. Exercise admin/member/adviser/project-head/facilitating-officer users as authorized by existing policy.

### Security acceptance checklist

- Inventory every relevant table, route and controller: users/assignments, committees, documents/versions/folders, shares and guest grants, document/committee/guest requests, comments/activities/notifications, workflow authorities, search/task indexes, analytics/export, and any other scoped table found in code.
- For each: record principal, scope predicate, allowed read operations, allowed mutations, privileged exceptions, existing protections, and unresolved council policy.
- Verify **list and detail routes** and **counts/autocomplete/export** do not leak data across committees. Check IDOR, mass-assignment, stale tabs, malicious identifiers, forged committee parameters, cancelled requests, archived resources and race conditions.
- Verify DB constraints provide defense in depth (foreign keys, unique keys, valid associations); distinguish what MySQL does *not* enforce from Laravel enforcement.
- Add PHPUnit and authenticated browser tests demonstrating allowed and forbidden behavior. Record exact results and remaining gaps.
- Do **not** migrate to PostgreSQL or introduce database-specific `CREATE POLICY` SQL without a separately approved architecture change.

## B. Agentic tools shown in screenshots — verify, choose, install safely

The tools are **development assistants**, not libraries to bundle into the public UIM website. Inspect their current official README, compatibility, licenses, external dependencies, permissions and whether already installed; propose the smallest useful set. Install only after validating sources and keeping configuration backups. Avoid automatic downloads from lookalike or unverified repos.

| Tool | Verified official/source repository | Purpose | Priority |
|---|---|---|---|
| Matt Pocock Skills | https://github.com/mattpocock/skills | Existing engineering skills; inventory before duplicate install | High |
| Context7 | https://github.com/upstash/context7 | Current framework documentation via MCP | High |
| Chrome DevTools MCP | https://github.com/ChromeDevTools/chrome-devtools-mcp | Browser trace/network/performance and UI troubleshooting | High, alongside existing Playwright |
| REA — Reverse Engineer Anything | https://github.com/morluto/rea | Optional UI/behavior investigation on owned or authorized software | Optional; evaluate scope before install |
| Agent Reach | https://github.com/Panniantong/Agent-Reach | Optional research/retrieval agent | Optional; review permissions and network access |
| CLI-Anything | https://github.com/HKUDS/CLI-Anything | Optional external software CLI automation | Optional; not required for Laravel QA |
| Replica 11 (blurry screenshot) | **Not reliably identified** | Do not install or fabricate a repository | HOLD |

### Installation workflow

1. Inventory `.opencode/skills`, `.agents/skills`, `~/.config/opencode/skills`, OpenCode MCP config, and any previously installed `mattpocock/skills` to prevent duplicate agent registrations.
2. Validate exact upstream GitHub locations and official installation methods against current repository documentation; if ambiguous, mark HOLD.
3. Start with **Context7** and **Chrome DevTools MCP** only if useful and compatible. Keep browser debugging within local synthetic QA accounts and avoid submitting secrets or private data to untrusted providers.
4. For Matt Pocock Skills, if not already installed, documented install: `npx skills@latest add mattpocock/skills -a opencode`. Include `setup-matt-pocock-skills`. The setup command is interactive and may request issue tracker decisions; do not silently invent choices.
5. For REA, official source notes `npx rea-agents setup`; treat this as optional and require separate approval of added MCP permissions/native tools before enabling.
6. Agent Reach and CLI-Anything are optional; evaluate privilege, network, and third-party dependency impact before invoking installers. Never grant unrestricted shell/network privileges just for convenience.
7. Back up existing OpenCode configuration before edits, avoid duplicate MCP servers, validate registrations, and report exact installed versions and verification checks.
8. Do not copy arbitrary tools into Laravel `public/` or production dependencies. Keep developer tools in the development environment.

## C. Performance and UX checklist inspired by screenshot

Treat the six screenshot tips as **audit hypotheses**, not unmeasured promises:

1. **Fast initial feedback:** Identify slow initial navigation and interaction paths; reduce blocking assets, database work and scripts. Don't simulate readiness or hide errors.
2. **Skeleton screens:** Only for real asynchronous waits where a skeleton improves clarity; preserve accessibility and avoid layout shift.
3. **Smaller previews:** Optimize document/image previews and thumbnails; avoid decoding full-resolution media for small UI tiles; retain readable full previews when requested.
4. **Lightweight loading indicator:** Use consistent unobtrusive pending states and reduced-motion support, without fake progress.
5. **Early upload feedback:** Show upload started/progress/complete/error distinctly and truthfully, with server acknowledgment; no premature success messages.
6. **Responsive search:** Debounce where appropriate, avoid redundant requests, preserve scoped results and accessible keyboard behavior. Prefer optimizing search query/index and UI over arbitrary spinners.

Benchmark representative pages and workflows: member/admin dashboard, Documents Workspace (folders/files), requests, Unified Search, My Tasks, analytics, CSV export, and upload. Capture Chrome performance traces, key network timings, Core Web Vitals when meaningful, Laravel query counts/slow queries, accessibility checks, and 320/390/768/1024/1440 widths. Set baselines before changing code and rerun after each improvement. Preserve current title cards, single-row responsive navbar, permissions, and accessibility behavior.

## D. Integrate into remaining master roadmap

- **Phase 4–6:** Guarded technical acceptance is PASS for its documented scope. Preserve the existing 10 PHPUnit tests/109 assertions and focused browser evidence. Revision/history/share-pinning/archive/hash UI evidence and council retention/purge decisions remain separately documented limitations; do not promote them to broader acceptance.
- **Phase 7 (in progress under explicit authorization):** Continue the record-level access audit and cross-role negative matrix, review MySQL constraints, and close security/audit coverage gaps. Latest full guarded regression is 628 tests (627 passed, 1 intentional skip, zero failures/errors, 6,095 assertions); latest focused security closure is 11 tests/60 assertions. Document races, lock/retry/timeout observations, six-route query profiles, export/memory, and authenticated browser timing are measured. Remaining cross-resource denied writes, cross-user count/metadata/search/export leakage, guest/history/version/committee-switch direct IDs, and route-by-route sensitive audit coverage keep the verdict **PARTIAL**. Apply the three screenshot principles as record-level isolation requirements, not as a claim of native MySQL RLS.
- **Phase 8 (only once separately authorized):** Apply verified performance improvements and UI polishing consistent with accepted design. Preserve accessibility/responsiveness; validate with Chrome DevTools MCP and Playwright.
- **Phase 9 (only once separately authorized):** Staging safety, synthetic/authorized UAT, regression, performance budgets, backups/recovery and council/client sign-off.

**Do not silently advance phases.** Track this work as an additive requirement/plan in roadmap docs rather than marking phases started or completed.

## E. Deliverables

Create/update as relevant:

- `docs/UIM_RECORD_LEVEL_ACCESS_CONTROL_MATRIX.md` — per-table read/write/exception/negative-test matrix.
- `docs/UIM_AGENT_TOOLING.md` — official source, installed state/version, security review, configuration, usage and rollback.
- `docs/UIM_PERFORMANCE_AUDIT.md` — baseline, proposed targeted changes, measurable before/after results, accessibility impact.
- `qa-audit/PROJECT_PHASE_STATUS.md` — remaining-phase mapping, phase status unchanged absent evidence.
- Appropriate focused PHPUnit and Playwright tests **only when safely authorized**.

## F. Restrictions

- Preserve UIM MySQL/Laravel architecture; **do not claim native RLS exists in MySQL**.
- Protect `chs_uim`, `chs_uim_test`, retained Phase 1/2 fixtures and existing UAT/QA environments. Use approved, identity-checked, schema-scoped test runners only.
- No DB resets, destructive schema operations, unapproved fixture mutation, or real-user data in tools.
- No implicit installation of unverified repositories, native analysis engines, browser extensions, or all-access MCP servers.
- No credential/password printing, repository commits of secrets, or production dependency bloat.
- No commits, pushes, deployments, production changes, or automatic Phase 7–9 implementation.

## G. Execution instruction to OpenCode

Read this file and the current UIM phase/QA evidence. First do a read-only inventory of current data access protections, OpenCode tools, browser/performance baseline, and outstanding Phase 4–6 acceptance. Verify each upstream repository and assess compatibility. Produce the three planned documents and a prioritized implementation backlog showing which tasks belong to finishing 4–6 versus later Phase 7, 8 and 9. Install confirmed, non-duplicative developer skills/MCPs only after explicit per-tool approval. Implement no new data security rules, page optimizations, database changes or later phase work until the relevant test scope and authorization are confirmed. Report actionable blockers, risks and exact next approval required.
