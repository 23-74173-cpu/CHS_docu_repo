# Dedicated Documents Workspace — Executive Audit

**Audit date:** 2026-10-30  
**Repository:** branch `main`, HEAD `a626047`  
**Verdict:** **READY WITH BLOCKERS** for design specification only; **not ready to implement the full workspace yet**.

## Client assessment

The repository already contains a substantial document-management foundation: private streamed files, a reviewed/approved document lifecycle, committee and individual grants, request-linked auto-delivery after document approval, requester acknowledgement, nested virtual folders, independent folder/document authorization, archive/restore, immutable versions, search, My Tasks, and admin CSV export. The proposed experience is therefore principally a **workspace shell and interaction redesign**, not a new document system.

Approach **B** (a dedicated Documents workspace with persistent, accessible UIM navigation) is the recommended direction because it avoids putting document navigation inside the global portal sidebar while keeping Requests, My Tasks, Dashboard, and role-appropriate Admin surfaces reachable. Keep one Laravel application, existing route families, shared server-rendered components, and current policy/service boundaries. Do not create a separate app or authorization model.

Implementation readiness is blocked by two specific matters:

1. **Dirty personal-folder work is unaccepted.** Current worktree changes include a new migration, `FolderPlacement`, folder ownership changes, route/controller/service/UI changes, and `PersonalFolderTest`. This feature is not part of HEAD and has no fresh validation in this audit. Its behavior affects personal locations, document placement, admins, and route restoration. Complete/review and accept it before designing workspace state around it.
2. **Phase 4–6 lacks fresh acceptance.** Versioning, search/tasks, and CSV export are present in committed code, but `qa-audit/PROJECT_PHASE_STATUS.md` records the focused test attempt as blocked by unavailable disposable MySQL and Phase 4–6 acceptance reports as absent. Do not treat prior phase reports or test names as current verification.

The exact requested prompt filename was absent. The matching execution specification was found at `docs/UIM_Documents_Redesign_Audit_Prompt.md` and used as the audit scope.

## What exists today (source verified; runtime not observed)

- Member documents: status tabs, shared and queue views, per-section search/filter, upload, card/list, stable folder URLs, and folder browser. See `resources/views/member/documents.blade.php:35-147`, `app/Http/Controllers/Member/DocumentController.php:40-170`.
- Admin documents: global listing, filters, archives, export, upload for known committees, sharing and share management. See `resources/views/admin/documents.blade.php:24-141`, `app/Http/Controllers/Admin/DocumentController.php:40-100,103-184,263-280`.
- Shared detail dialog: Details, Versions, Sharing, Activity tabs (conditional); workflow and permitted operations. See `resources/views/documents/_detail-modal.blade.php:20-80,303-365,365-460`.
- Virtual folder roots, nested folders, breadcrumbs, folder activity, shared-root grants, archive/restore/delete-empty, same-scope document movement. See `app/Services/FolderService.php`, `app/Services/FolderAccess.php`, `app/Policies/FolderPolicy.php`, `resources/views/documents/_folder-browser.blade.php`.
- Request approval creates an expiring committee share to the requesting committee; prepared documents still go through the full document review and approval flow, then are automatically shared. Requester receipt acknowledgement is separate. See `app/Services/DocumentRequests.php:127-208,482-520`, `app/Services/DocumentWorkflow.php:164-216`, `resources/views/requests/_detail-modal.blade.php:16,58-71,124-129`.
- Current member shell includes global sidebar/topbar; member multi-committee context is in the topbar. Admin and member layouts are different configuration surfaces, but share `x-app-shell`. See `resources/views/components/app-shell.blade.php:13-74`, `resources/views/layouts/member.blade.php:4-45`, `resources/views/layouts/admin.blade.php:10-48`.

**Not present in inspected source:** a Properties side panel, starred/pinned location persistence, multi-select, bulk actions, right-click/context-menu actions, cut/copy/paste, undo/history for mutations, or a file list/grid switcher. Folder cards are separate from document cards; documents render card rows in `resources/views/documents/_results.blade.php:21-51`.

## Top five risks / blockers

1. **Authorization drift from duplicate pathways:** member `DocumentController` scopes query before lookup (`Document::visibleTo`, lines 341-359), while admin has a separate broader query and controller override (`Admin/DocumentController.php:139-157`). A new workspace endpoint/details fetch must preserve route-family policy checks and not infer rights from visible controls.
2. **Auto-share semantics are easy to break:** request approval is not document approval; prepared documents auto-deliver only after the independent document workflow approves them. Never auto-approve, implicitly fulfill, or replace grant/receipt checks with folder placement.
3. **Personal-folder implementation is dirty/unverified:** avoid building persistent location/pin semantics atop an unreviewed migration or confusing personal placement with canonical document folder ownership.
4. **Phase 4–6 release evidence is incomplete:** version pinning, archive/restore, search and tasks are source-present but not freshly accepted at current HEAD; workspace regression needs to be added to that acceptance.
5. **Responsive/accessibility evidence is historical and incomplete:** the cited 320/390/768/1440 Playwright reports are dated 2026-10-24, on prior revision and worktree. No current runtime, 1024px, 1440px post-change, screen-reader or real-device pass was performed.

## Proposed next milestone

**Milestone 0 — stabilize and accept the current tree before workspace implementation.** Review and formally accept or revise the dirty personal-folder work; run its focused tests only in the verified isolated test DB, perform migration/backfill/reconciliation review, and explicitly record scope. Separately complete fresh Phase 4–6 focused verification against the current committed baseline. Then approve the Properties data contract and module-navigation/state-restoration contract before shell work.

## Client decisions needed

- Whether personal folders and placements are an accepted product feature, and whether to finish/accept them before workspace UX. **Default: yes; finish and accept before shell implementation.**
- Which identity/role groups get a Properties view of active shares, historical/revoked grants, and folder grants; show only authorized fields.
- Whether favorites/pins are per-user locations only (never access grants), and whether persistence is browser-local or database-backed. **Default: location pins only after personal-folder decision; never file permission.**
- Whether desktop workspace suppresses global sidebar while a persistent UIM menu replaces it; define admin/member module links and focus/return behavior.
- Whether safe copy means “create a new draft from metadata and fresh bytes” (existing rejected-copy pattern) or duplicate an already-approved binary. **Default: no binary copy until semantics and reapproval/ownership rules are explicitly approved.**
- Council Shared membership/grant policy remains provisional, independent from document sharing.

## Test activity

**Tests run in this audit: none.** No application/server, browser, database, migrations, test suite, build, or linters were invoked. Historical Phase 2–3 browser and PHPUnit results are cited only as dated reports, not current results. Current Phase 4–6 test limitation is documented in `qa-audit/PROJECT_PHASE_STATUS.md`.

## Reports created

All requested reports are in `qa-audit/document-workspace-readiness/`: `CURRENT_ARCHITECTURE.md`, `FEATURE_GAP_MATRIX.md`, `WORKSPACE_NAVIGATION_UX.md`, `PROPERTIES_AND_ACTIONS_SPEC.md`, `SECURITY_RBAC_RISK_MATRIX.md`, `TEST_COVERAGE_AND_EVIDENCE.md`, `IMPLEMENTATION_ROADMAP.md`, `OPEN_DECISIONS.md`, and `CLIENT_ACCEPTANCE_GATE.md`.
