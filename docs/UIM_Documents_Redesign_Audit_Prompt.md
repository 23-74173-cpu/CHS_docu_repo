# CHS SC · UIM — Dedicated Documents Workspace
## Pre-Implementation Codebase, UX, Architecture & Security Audit (OpenCode)

> **Mode: READ-ONLY AUDIT. No implementation, edits, migrations, seeding, commits, pushes, or deployment.**
> **Client decision:** The Documents section will become a dedicated file-manager workspace, while remaining part of UIM—not a separate website or authorization system.

## Mission
Act as an independent senior Laravel architect, product/UX designer, accessibility specialist, security auditor, and Playwright QA officer representing the **client**, not the developer. Inspect the **actual current repository and rendered application**, identify what already exists versus what is only planned, and develop an evidence-backed implementation plan. Do **not** assume prior reports accurately describe the current worktree.

### Required experience (target design, not assumed current functionality)
- **Desktop:** Dedicated Documents workspace with compact top bar containing UIM navigation entry, active committee context, search, document actions; file-manager left navigation for pinned/favorite locations and folders; central file list/grid; optional contextual Properties/details panel. No permanently expanded global UIM sidebar inside the workspace, but all other modules remain easily reachable via a persistent, accessible UIM navigation control.
- **Tablet:** Adaptively collapsible file navigation and Properties drawer; touch and external-keyboard support.
- **Phone:** Native-style file-browser navigation with single-column items, location switching, search, selection mode, contextual bottom sheets/full-screen Properties. Do not squeeze desktop columns onto mobile.
- **Properties:** Every accessible document and folder has a permission-filtered details experience. Assess existing metadata, version/approval history, owner, committee, sharing/grants, timestamps, type/size, counts, activities, etc.; show only fields actually available and authorized. Do not expose physical paths, sensitive hashes, or private metadata to unauthorized users.
- **File-manager operations:** create/upload, rename, move, archive/restore, permitted deletion, folder nesting, navigation, search/filter, pin/unpin, favorites, multi-select, contextual menus, safe cut/copy/paste, optional drag-and-drop, and discoverable shortcuts. **All are candidates to audit, not presumed approved scope or implemented features.** Identify which exist, gaps, risks, and dependencies. Copying a document must not copy approval status or permissions implicitly.
- **Shortcuts:** Assess Ctrl/Cmd+A/C/X/V, F2, Delete, Enter, Escape, Shift+F10 and navigation shortcuts for browser/OS conflicts, focus management, editable field protection, screen readers, and security reauthorization at execution time. Do not intercept browser-global shortcuts.
- **Workflow continuity:** Ensure a user can switch to Requests/My Tasks/Dashboard/Admin, switch active committee, and return to the same permitted document location without being trapped or losing relevant state.
- **Design direction:** Minimal institutional white/off-white interface with restrained pine-green accents, consistent typography, subtle borders, no gratuitous animation. Treat Taste Skill / Emil design engineering as optional references if installed; do not install or execute them in this audit.

## Context that must be checked against code (not treated as proven)
- Phase 0–1 all-ten-committee demo/UAT flow was previously accepted with seven explicitly synthetic demo committee identities. These are **not official council rosters**.
- Phase 2–3 introduced virtual folder roots, independent folder/document authorization, nested folders, and safe movement.
- Phase 4–6 implementation was reported committed but lacked formal fresh acceptance; versioning, archive, search, My Tasks and CSV export may exist. An earlier test attempt failed to connect to disposable MySQL at `127.0.0.1:3406`.
- A prior status report noted uncommitted personal-folder migration/test work. **Inspect present Git state first; never discard or overwrite changes.**
- Existing documents must preserve owner, committee scope, approval, shares/grants, version bytes/checksums, history, and file privacy across any future UI work.

## Audit workflow — evidence required

### 0. Repository and safety baseline
1. Read `README.md`, `AGENTS.md`, relevant `docs/agents/`, `docs/ARCHITECTURE.md`, folder design documents, phase status and implementation acceptance reports. Locate any more recent documents; record provenance and dates.
2. Record branch, HEAD, untracked/modified paths and current dependencies. Distinguish committed features, dirty-worktree features, and documentation-only ideas. **Do not change files.**
3. Identify UAT/test database guard and current application launch process without printing secrets or reading private credential values. Do not start the app if doing so would modify real data. Prefer an already-running authorized local instance or safely launch against proven isolated fixtures.
4. Label each claim **Observed browser / Verified source / Existing test only / Not verified / Not implemented**.

### 1. Current Documents architecture inventory
Trace routes → middleware → controllers/Form Requests → policies/gates → services → models/migrations → storage → Blade/JS/CSS → tests for member/admin Documents, personal roots, committee roots, Council Shared, versions, archive, sharing, search, and request-linked documents. Cite exact files, methods and lines. Identify duplicate UI or divergent authorization pipelines. Note any gaps between published routes and actual visual controls.

### 2. Role and authorization matrix
Evaluate guest, unassigned, single-/multi-committee members, reviewer, approver, executive, adviser, and demo identities. Include folder listing, direct folder ID, breadcrumbs, counts, search suggestions, document previews/downloads, Properties, versions, pin/favorite, move source/destination, copy, delete/archive/restore, shared grants, active/revoked/expired assignments, and admin-only actions. Distinguish UI hiding from backend policy enforcement; inspect cross-user personal-folder isolation and all ten committee scopes. **Do not perform destructive or intrusive probes on real data.**

### 3. Existing UI/UX and navigation audit
Map every current Documents entry point and related views, layouts, sidebars, topbars, modals, responsive patterns, persisted preferences and browser history behavior. Evaluate two proposed choices: (A) collapsed global icon rail; (B) dedicated document workspace with persistent UIM menu. **The client prefers B**; identify its implementation impact, navigation traps, back/forward behavior, focus preservation, role-specific links, deep-link handling, and location restoration. Recommend a single reusable shell rather than separate applications.

### 4. File-manager feature feasibility matrix
For every candidate (folder tree, pinned shortcuts, starred items, Properties, list/grid, toolbar, per-item context menu, multi-select, cut/paste, safe copy, drag/drop, keyboard navigation, mobile selection/bottom sheet, history/undo), classify: Already works / Partial / Missing / Unsafe to add without design decision / Not recommended. Provide exact existing models/routes to reuse, schema needs, client decisions, complexity S/M/L, security concerns, and essential versus optional MVP scope. Never propose pinning as a share grant, or physical path-based authorization.

### 5. Responsive & accessibility assessment
If a safe browser harness is available, use Playwright at **320, 390, 768, 1024, 1440px**; include member, multi-committee user, adviser and unassigned/denied states. Check overflow, clipped controls, keyboard-only traversal, menu/dialog focus trap and restore, tab order, accessible names, touch target sizes, live validation messages, reduced motion, screen reader semantic structure, treeview patterns and content reflow. If no safe browser session, mark blocked and provide commands/reproduction plan. Avoid claiming WCAG certification from limited probes.

### 6. Security, integrity, performance and migration risk
Analyze folder IDOR, owner/committee cross-scope moves, TOCTOU between cut and paste, race/concurrent mutations, stale selection, duplicate names, folder cycles/depth, archiving/revocation, safe copy behavior, document version pinning, search/count/metadata leaks, unsafe previews, download headers, XSS in names, CSRF, mass assignment, audit trail. Assess query pagination/eager loading, large directory trees, recursive counts, index needs, N+1, UI virtualization only if justified, and preference storage. Document planned migrations/backfills with rollback and checksum reconciliation; **do not run migrations**.

### 7. Test coverage and release-gate audit
Catalog existing PHPUnit/Playwright cases for folder operations, versioning, requests, UI shell, policies and current personal-folder changes. Identify missing regression tests and controlled negative HTTP probes. Read logs if available. Run **read-only/static** checks if harmless; run browser/test actions only when proven isolated and non-destructive. Do not claim a passing suite without actually running it. Explicitly separate current evidence from historic test counts.

### 8. Design decisions and execution plan (NO IMPLEMENTATION)
Propose a staged implementation order with dependencies:
1. Source-of-truth permissions + Properties contract, route/navigation design.
2. Workspace shell, desktop file navigation, link to other UIM modules, tablet/phone adaptive layouts.
3. Pinned/favorite locations, selection, context menus, and basic actions using existing services.
4. Copy/cut/paste, drag/drop and keyboard shortcuts only after safe semantics are approved.
5. Broad regression + accessible real-device/browser testing, and formal acceptance.
Provide testable acceptance criteria for every stage and a clear list of client decisions, defaults and tradeoffs. Identify effects on unfinished Phase 4–6 acceptance and the planned Phase 7 prelaunch audit.

## Mandatory deliverables
Create **only audit artifacts** in `qa-audit/document-workspace-readiness/` (directory creation is permitted for report output, not application implementation):
1. `EXECUTIVE_SUMMARY.md` — client verdict; recommended approach B and implementation readiness; critical blockers.
2. `CURRENT_ARCHITECTURE.md` — complete data/route/policy/UI inventory with file:line references.
3. `FEATURE_GAP_MATRIX.md` — existing/partial/missing features, dependencies and priorities.
4. `WORKSPACE_NAVIGATION_UX.md` — desktop/tablet/mobile information architecture, module switching and return-state UX; annotated text wireframes acceptable.
5. `PROPERTIES_AND_ACTIONS_SPEC.md` — properties field visibility, context actions by object and role, consistent behavior across devices.
6. `SECURITY_RBAC_RISK_MATRIX.md` — positive and negative authorization scenarios, preservation invariants and threats.
7. `TEST_COVERAGE_AND_EVIDENCE.md` — commands, exact observed outcomes, skipped/blocked cases, screenshot/log paths and audit limitations.
8. `IMPLEMENTATION_ROADMAP.md` — staged milestones, file ownership, migration strategy, acceptance criteria, and safe rollback.
9. `OPEN_DECISIONS.md` — required council/client decisions versus safe proposed defaults.
10. `CLIENT_ACCEPTANCE_GATE.md` — pre-implementation readiness verdict and checklist.
Save optional screenshots/logs under `qa-audit/document-workspace-readiness/evidence/`. Never output credentials, actual private document contents, or tokens.

## Hard restrictions
- **Audit only. Do not edit application code, Blade, CSS, JS, migrations, seeders, tests, configurations, or existing documentation.** Do not perform cosmetic redesign now.
- Do not run `migrate:fresh`, database wipes, destructive or production operations. Do not commit/push/deploy.
- Preserve all dirty-worktree files, including in-progress personal-folder work; no reset, checkout, stash, cleanup, or overwrite.
- Never weaken policies or interpret an absent UI control as proof the action is prohibited server-side.
- No external emails, OAuth changes, real student accounts, or council permissions changes.
- Make no broad “secure/ready” claims unsupported by direct evidence. Label blockers accurately.

## Final OpenCode response format
Start with: **CURRENT VERDICT: READY TO DESIGN / READY WITH BLOCKERS / NOT READY**.
Then provide: what exists today; what would change for the dedicated workspace; top five risks; precise next implementation milestone; required client decisions; audit files created; which tests were actually run. Explicitly answer whether finishing the ongoing personal-folder work should happen before workspace UI implementation and whether Phase 4–6 verification must be rerun after changes.
