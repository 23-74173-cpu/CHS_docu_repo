# CHS SC · UIM — Documents Pre-Redesign Stabilization & Acceptance

> **Reusable OpenCode execution and reporting handoff**  
> **Client purpose:** Complete the prerequisites for the dedicated Documents Workspace redesign before implementing its UI.  
> **Execution scope:** (1) finish and validate existing personal-folder work; (2) verify Phases 4–6; (3) finalize the Properties, navigation and sharing-governance contracts.  
> **Not authorized:** dedicated workspace UI redesign, new custom sharing model, generic copy/cut/paste, drag/drop, production deployment, commits, pushes, or destructive operations on real data.

## How to use this file

1. Save this file inside the UIM repository at `docs/UIM_DOCUMENTS_PRE_REDESIGN_STABILIZATION_HANDOFF_TEMPLATE.md`.
2. Ask OpenCode to read this entire document, execute the permitted work, and **fill in every `[OPENCODE: ...]` reporting placeholder in this SAME Markdown file**. Keep this file's instructions and results together. Add links to detailed local evidence when needed.
3. After execution, **rename the completed file to** `UIM_DOCUMENTS_PRE_REDESIGN_STABILIZATION_RESULTS.md` (or make a copy with that name without deleting the source template).
4. Upload that **one completed Markdown file** back to ChatGPT for review. If evidence logs are too long, summarize them here and cite exact paths, commands, outcomes, and relevant excerpts; do not require additional uploads just to establish the verdict.
5. A `GO` verdict means ready to **begin the redesign implementation**, not ready to deploy to production.

## Role and non-negotiable operating rules

Act as an independent senior Laravel architect, security/RBAC auditor, MySQL migration reviewer, QA engineer, and client acceptance adviser. Favor demonstrable correctness over optimistic progress reports.

- Start by inspecting `AGENTS.md`, `README.md`, `qa-audit/PROJECT_PHASE_STATUS.md`, and every existing report under `qa-audit/document-workspace-readiness/`, especially `EXECUTIVE_SUMMARY.md`, `CURRENT_ARCHITECTURE.md`, `FEATURE_GAP_MATRIX.md`, `SECURITY_RBAC_RISK_MATRIX.md`, `PROPERTIES_AND_ACTIONS_SPEC.md`, `OPEN_DECISIONS.md`, `IMPLEMENTATION_ROADMAP.md`, `CLIENT_ACCEPTANCE_GATE.md`, and `REDESIGN_FEASIBILITY_REASSESSMENT.md`.
- Record `git status --porcelain=v1`, branch, HEAD, applicable diff and untracked files **before touching anything**. Historical audit reported 48 dirty/untracked entries at `a626047`, including personal-folder migration/model/tests; these are context, not a guaranteed current baseline. Never reset, clean, checkout over, stash, force-merge, or overwrite pre-existing user work.
- Do not assume an untracked file is disposable. Distinguish pre-existing changes from your own changes in every report.
- **Never use production or an unverified database for tests.** Before any migration/test/seeder/browser harness, independently prove the configured MySQL database is explicitly disposable/isolated, inspect harness side effects, and ensure the target is not real council data. If isolation cannot be verified, STOP the affected operation and report `BLOCKED`; continue safe source review instead. Do not print secret contents.
- Never run `migrate:fresh`, `db:wipe`, destructive seeding, `migrate:rollback`, or an equivalent against production, staging with real data, or an unknown database. A rollback rehearsal is permitted only in an explicitly verified disposable database with evidence of isolation and intentional seeded synthetic fixtures.
- Application changes are permitted **only as narrowly required to complete the pre-existing personal-folder feature and repair independently verified Phase 4–6 defects**, after documenting exact file ownership/overlap and why each change is necessary. Avoid broad refactors; changes to committed Phase 4–6 code must be minimal and covered by tests. Do not modify production records.
- Do not alter global layout, file-manager UI, new Properties endpoint, custom sharing policy, browser shortcuts, or unrelated product functionality in this task.
- Preserve document identity/ownership, committee scope, approved status, shares/grants, approved-version pinning, immutable version bytes/hashes, request association, activity/audit history and private storage on document/folder moves or personal placements.
- Maintain existing independent `FolderPolicy`/`FolderAccess`, `DocumentPolicy`/`Document::visibleTo`, document request policies, and member/admin role boundaries. Folder access alone never implies file access.
- Keep request approval, approved-document delivery/share, and requester acknowledgement as distinct transitions. Prepared documents require their own document review and approval before delivery. Do not add implicit fulfillment or widened shares.
- Do not commit, push, deploy, modify OCI/production infrastructure, or perform paid operations. Do not install unapproved system packages or modify server configuration.
- If a product decision cannot be reliably deduced, **recommend a default, mark it `CLIENT APPROVAL REQUIRED`, and do not silently implement a policy expansion**.
- Write evidence and related detailed reports to `qa-audit/document-workspace-stabilization/`; fill the handoff sections below. Any implementation code changes must be inventoried precisely.

## Stage 0 — Baseline and scope safety gate

1. Read the actual source and current tests for personal folders: migration `2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php`, `FolderPlacement`, `Folder`, `FolderAccess`, `FolderService`, `FolderController`, document controllers, routes, Policies, views, and `PersonalFolderTest`. Confirm whether names or paths changed.
2. Check committed vs dirty state and identify overlap with potential redesign touchpoints, user changes and test harness side effects. Record the configured *non-secret* DB host/schema identifier, guarded fixture strategy and proof of isolation only if safe to inspect.
3. Define measurable exit criteria and snapshot baseline for synthetic migrations (row counts, FK relationships, IDs, relevant document version hashes). Never copy or print sensitive real records.
4. Stop before writes if isolation, ownership of changed paths, or destructive test behavior is ambiguous. Report blockers and safe alternatives, without claiming completion.

## Stage 1 — Complete and accept personal folders

**Intent:** Finish the already-in-progress personal-folder feature; do not build a new or duplicate folder subsystem.

1. Audit the actual schema changes: owner-scoped personal roots, stored generated column and uniqueness semantics, self-referential FK deletion behavior, placement relation, indexing, compatibility with legacy committee/Council Shared folders and migration/down behavior.
2. Verify the product model: personal folders are owned by one user; `FolderPlacement` is a personal organizational reference to an already-authorized document, **not a copy**, change of canonical `documents.folder_id`, share grant, or approval transfer. Stale/expired/removed document access must disappear from placements safely. Document/folder lifecycle integrity must remain intact.
3. Find and fix only genuine implementation defects in the existing personal-folder work, with regression tests. Keep roles strictly scoped; verify cross-user isolation, admin limitations where policy requires, lost committee membership, unauthorized direct IDs, depth/cycle/duplicate naming, archived folders, stale request races, and cleanup.
4. On a **proven disposable MySQL database only**, rehearse migration up and down with synthetic legacy and new fixtures; verify row and FK integrity, generated-column compatibility, no unwanted cascades, and the behavior of dropping placement data during rollback. Explicitly document any irreversible data loss on down migration; do not call it safe merely because SQL runs.
5. Run focused tests (`PersonalFolderTest`, `FolderDmsTest`, and related document/folder access tests) and record commands and actual outcomes. If blockers remain, mark stage PARTIAL/BLOCKED and stop dependent implementation.
6. Record a client-acceptance recommendation: `ACCEPT`, `REVISE`, or `DEFER (preserve code)` and the evidence behind it. Do not unilaterally delete or abandon pre-existing user work.

## Stage 2 — Fresh Phase 4–6 verification and corrective stabilization

**Intent:** Establish current evidence for committed feature groups, not rely on historic test counts or report existence.

1. Verify and enumerate current Phase 4 immutable `DocumentVersions`/version pinning/revision/archive features, Phase 5 unified search and My Tasks, and Phase 6 permission-scoped CSV export. Check actual models, migrations, routes, policy boundaries and tests.
2. Validate document version migration and legacy backfill in synthetic/isolated MySQL: stable document ID, bytes/hash, pinned approved version, share expiry/revocation, no restored grants, no invented approved status. Check row-level integrity and rollback risks.
3. Test request-linked access approval, prepared-document upload -> separate approval -> automatic share/delivery -> separate requester acknowledgement. Include denied cases for restricted, foreign-committee, unapproved, expired, revoked, changed-role or inaccessible binaries.
4. Verify search/tasks counts and results respect active committee assignment, per-user personal placement, current document scope, executive/adviser constraints, revoked grants; check CSV authorization, formula injection defenses and audit trail.
5. Run focused feature tests first (`PhaseFourVersioningTest`, `PhaseFiveSearchTasksTest`, `PhaseSixExportTest`, `DocumentFulfillmentTest`, relevant `RequestsTest`, sharing/policy/folder tests), then appropriate broader PHPUnit suites **only on proven isolated DB**. Inspect test source for destructive operations before running. Run safe static checks (`git diff --check`, PHP syntax, appropriate lint/build if nondestructive). Use Playwright only if test setup and DB effects are proven isolated; otherwise mark it blocked. Preserve exact commands, counts, skips, errors and trace paths.
6. Fix only reproducible defects blocking the accepted existing behavior; add tests. Clearly distinguish environment errors (e.g., MySQL refused) from product failures; never claim a pass if tests did not execute.
7. Give Phase 4, 5 and 6 individual `PASS / PARTIAL / FAIL / BLOCKED` statuses and explain remaining gaps.

## Stage 3 — Finalize the Properties, navigation, and sharing contracts (no redesign code)

Write a precise, actionable, permission-aware design contract. Do not implement the new UI here.

### A. Information architecture

- Decide what labels mean, avoiding misleading ownership implications: **My Folders** (personal placement), **My Committee / Committee Files** (canonical committee documents), **Shared with Me** (existing authorized shares), **Council Shared** (independently granted folder navigation), **Recent**, **Archive/Trash** only where behavior exists. If `My Documents` is retained, formally define its exact query/ownership scope.
- Confirm dedicated Documents-only workspace shell (Option C): global UIM sidebar absent only inside Documents, **persistent accessible UIM menu/header** to role-authorized Dashboard, Requests, My Tasks, admin pages; do not create a second application/session or duplicate authentication.
- Specify desktop, tablet and phone navigation behavior; active committee label/switcher; search/filter; breadcrumbs; deep-link and browser Back/Forward; saved view preference; focus/scroll restoration; unavailable folder/expired share neutral fallback. On committee switch, clear or revalidate selection, pending actions and location IDs.

### B. Properties field/permission contract

Create a member/executive/adviser/unassigned/shared-recipient matrix for **both files and folders**, and a list of fields: name/type/size, authorized location, owner/uploader identity (privacy-filtered), committee, creation/modification times, approval/workflow, approved pinned version, allowed version history, current sharing/grants, expiry, audit/activity only when independently authorized, folder counts/child paths only when visible. Internal stored paths/checksums and unrelated recipient identities must not appear in ordinary UI. Distinguish current grants from historical/revoked grants. Map each field to an *existing* controller/service/policy and mark any unavoidable new API need as future work only.

### C. Sharing and workflow contract

- Preserve currently implemented access-request/offer and committee sharing; approval triggers the appropriate permission grant when all checks pass, not a physical file move/copy. Prepared documents do not share before approved. Receipt acknowledgement remains separate.
- Existing individual executive-recipient sharing is not evidence of arbitrary member-created individual or position-based grants. Propose future custom-recipient semantics only, explicitly mark policy expansion as `CLIENT APPROVAL REQUIRED`.
- Define a least-privilege default and treatment of recipients who lose assignment, role transfers, expiry/revocation, shared-version pinning, Council Shared folder grants vs document shares.
- Define action availability and Properties visibility independently from sidebar folder visibility; no implicit grant from personal placement, moving, pinning or breadcrumb navigation.

### D. MVP scope and overengineering control

Recommend first release: existing folder/file navigation, list, search, upload, existing authorized actions, Properties based on existing data, responsive layout. Put pins, bulk selection, context menus, shortcuts, clipboard, generic copy, drag/drop, advanced custom sharing and undo in later phases unless a source-grounded client need justifies them. Include a practical acceptance matrix for 320/390/768/1024/1440, multi-committee, admin, keyboard, touch, focus, no horizontal overflow, and request-to-document round trip.

## Stage 4 — Final verification and GO/NO-GO handoff

1. Cross-check all modifications against pre-task `git status` and document every newly changed path; never call any pre-existing dirty path your own without evidence.
2. Audit whether all stage requirements were truly met, backed by file paths, test outputs and synthetic DB reconciliation.
3. Give one verdict:
   - **GO:** personal-folder work accepted, Phase 4–6 verified, contracts finalized and remaining risks are safe for *beginning isolated UI implementation*.
   - **CONDITIONAL GO:** exact UI-only tasks may start but documented prerequisites remain; specify allowed/blocked tasks and gates.
   - **NO-GO:** unacceptable integrity/security/data-loss risks or inability to establish a safe baseline.
4. This verdict never certifies production readiness; full redesigned workspace regression, security and accessibility validation remains future work.
5. Do not claim client approval of decisions that the client has not explicitly approved. List them separately and choose a conditional verdict when they block relevant work.

---

# OPENCode RESULTS — FILL THESE SECTIONS IN THIS SAME FILE

> **Operator requirement:** Replace every `[OPENCODE: ...]` below with specific evidence and decisions; keep this document standalone and readable. `N/A` must explain why. Do not replace unknown with an invented result. Any detailed auxiliary report must be summarized here so uploading this one file suffices for an independent decision. Do not alter the instructions above; append evidence as necessary.

## R0. Run identity and safety baseline

- **Run date/time and timezone:** [OPENCODE: date and timezone]
- **Repository root:** [OPENCODE: path, no secrets]
- **Branch / HEAD before and after:** [OPENCODE: hashes]
- **Baseline dirty/untracked paths (summary and important paths):** [OPENCODE: count + relevant paths, include pre-existing ownership]
- **Database isolation proven?** [OPENCODE: YES/NO, safe evidence and disposable database identifier; do not reveal credentials]
- **Allowed writes / actual writes:** [OPENCODE: what was approved and changed]
- **Commands NOT run because unsafe:** [OPENCODE: exact commands and reason]
- **New or modified files attributable to this run:** [OPENCODE: paths and brief purpose]

## R1. Personal-folder completion and acceptance

- **Status (PASS / PARTIAL / FAIL / BLOCKED):** [OPENCODE: status]
- **Implementation completeness:** [OPENCODE: verified behaviors, defects and remedies]
- **Migration review and compatibility:** [OPENCODE: generated column, FK, unique rules, legacy records]
- **Isolated up/down rehearsal:** [OPENCODE: commands, synthetic fixtures, result; or blocker]
- **Data integrity reconciliation:** [OPENCODE: pre/post counts, stable document fields, hashes, FKs, placement and rollback caveats]
- **Permissions/negative cases:** [OPENCODE: tested cases and results]
- **Focused tests and actual totals:** [OPENCODE: commands, pass/fail/skip/errors, or blocked]
- **Decision recommendation (ACCEPT / REVISE / DEFER):** [OPENCODE: rationale and any CLIENT APPROVAL REQUIRED]
- **Evidence references:** [OPENCODE: file:line, log/report paths]

## R2. Phase 4 — document versioning and archive

- **Status (PASS / PARTIAL / FAIL / BLOCKED):** [OPENCODE: status]
- **Functional, migration and hash/version findings:** [OPENCODE: findings]
- **Approval/version pinning/restore negative checks:** [OPENCODE: checks]
- **Tests executed and results:** [OPENCODE: exact commands/results]
- **Defects/fixes, if any:** [OPENCODE: details]
- **Evidence references:** [OPENCODE: paths]

## R3. Phase 5 — unified search and My Tasks

- **Status (PASS / PARTIAL / FAIL / BLOCKED):** [OPENCODE: status]
- **Scoped search/tasks findings:** [OPENCODE: role and committee results]
- **Tests executed and results:** [OPENCODE: exact commands/results]
- **Defects/fixes, if any:** [OPENCODE: details]
- **Evidence references:** [OPENCODE: paths]

## R4. Phase 6 — CSV export

- **Status (PASS / PARTIAL / FAIL / BLOCKED):** [OPENCODE: status]
- **Authorization, CSV injection, audit findings:** [OPENCODE: checks]
- **Tests executed and results:** [OPENCODE: exact commands/results]
- **Defects/fixes, if any:** [OPENCODE: details]
- **Evidence references:** [OPENCODE: paths]

## R5. Request-linked document sharing regression

- **Status (PASS / PARTIAL / FAIL / BLOCKED):** [OPENCODE: status]
- **Request approval -> grant/delivery -> separate acknowledgement:** [OPENCODE: workflow evidence]
- **Prepared-document separate approval:** [OPENCODE: outcome]
- **Restricted/expired/revoked/foreign cases:** [OPENCODE: results]
- **Individual vs committee grant semantics:** [OPENCODE: observed current behavior, unverified future scope]
- **Tests and evidence:** [OPENCODE: commands, results and source references]

## R6. Client-facing design contracts (NO UI IMPLEMENTATION)

### R6A. Navigation / information architecture

- **Recommended labels and their exact dataset scope:** [OPENCODE: define locations and what they actually show]
- **Documents-only shell and UIM navigation specification:** [OPENCODE: menu, role links, component reuse]
- **Desktop / tablet / phone patterns:** [OPENCODE: interaction summary]
- **Browser history, return-to-folder and committee switch:** [OPENCODE: safe state and fallback rules]
- **Decisions needing client approval:** [OPENCODE: concise numbered decisions with recommended defaults]

### R6B. Properties data/permissions contract

- **File Properties fields and policy/source mappings:** [OPENCODE: markdown matrix]
- **Folder Properties fields and policy/source mappings:** [OPENCODE: markdown matrix]
- **Who can see active, expired, revoked or historic grants:** [OPENCODE: role matrix]
- **Data intentionally not exposed:** [OPENCODE: privacy and technical details]
- **New endpoints actually needed for future UI:** [OPENCODE: yes/no and why; do NOT implement]
- **Decisions needing client approval:** [OPENCODE: defaults and alternatives]

### R6C. Sharing / Council Shared governance contract

- **Existing sharing model and approval constraints:** [OPENCODE: precise current behavior]
- **Council Shared folder vs document access rules:** [OPENCODE: distinction]
- **Proposed custom member/position sharing (future only):** [OPENCODE: feasibility, risk, pending approval]
- **Decisions needing client approval:** [OPENCODE: defaults and alternatives]

### R6D. MVP scope and future phases

- **Must-have first-release features:** [OPENCODE: minimal scoped MVP]
- **Explicit deferrals:** [OPENCODE: optional features and rationale]
- **Test plan and acceptance criteria:** [OPENCODE: roles, breakpoints, access, keyboard, request round-trip]

## R7. QA evidence and limitations

| Verification / command | Environment and isolation | Outcome (PASS / FAIL / SKIP / BLOCKED) | Evidence location / details |
|---|---|---|---|
| [OPENCODE: test or static check] | [OPENCODE: environment] | [OPENCODE: result] | [OPENCODE: log / details] |

- **Total tests actually executed:** [OPENCODE: exact count and scope; no historic results combined]
- **Pass / fail / skip / error:** [OPENCODE: totals]
- **Browser/device observations:** [OPENCODE: actual tested roles/widths, or not run]
- **Unverified items:** [OPENCODE: specific limitations]
- **Production/staging untouched confirmation:** [OPENCODE: evidence-supported statement]

## R8. Final client decision brief

- **Verdict (GO / CONDITIONAL GO / NO-GO):** [OPENCODE: exactly one]
- **What can begin immediately:** [OPENCODE: explicit list of safe implementation work]
- **What cannot begin yet:** [OPENCODE: exact blocked scope]
- **Remaining blockers ranked Critical / High / Medium / Low:** [OPENCODE: actionable items]
- **Client approvals required (include recommended defaults):** [OPENCODE: short decisions the client can answer]
- **Next OpenCode implementation prompt recommended:** [OPENCODE: specific bounded next phase, no code here]
- **Executive summary in 5–8 sentences:** [OPENCODE: supported, client-readable summary]

## R9. File and evidence manifest

| File or directory | Pre-existing / changed / newly created | Why it matters | How reviewed or tested |
|---|---|---|---|
| [OPENCODE: path] | [OPENCODE: ownership] | [OPENCODE: purpose] | [OPENCODE: evidence] |

---

**Handoff completion check:** Before renaming, ensure all `OPENCODE` placeholders are replaced; all stages have honest outcomes; all new code modifications and commands are disclosed; all unresolved client approvals are prominent; evidence exists at the listed paths. Rename/copy to **`UIM_DOCUMENTS_PRE_REDESIGN_STABILIZATION_RESULTS.md`** and return that single completed Markdown file to the client for reupload.
