# Documents Workspace Redesign — Feasibility Reassessment

**Audit date:** 2026-10-30  
**Scope:** Read-only source/Git review against the current worktree; no application, schema, test, or configuration changes. This report is an audit artifact only.

## 1. Executive verdict

**CONDITIONAL GO.** Safe to begin isolated, presentation-only UI development today, provided it does not depend on, accept, or modify the unfinished personal-folder work and keeps the existing member/admin controllers, policies, services, routes, and document detail actions intact. A static prototype or UI-only shell/component branch is also safe. Do **not** release the redesign, ship a new Properties data endpoint, expand sharing, or base persistent navigation on personal placements until the blockers below are closed.

The core DMS is substantial and its virtual folders, document results, dialogs and action endpoints are reusable. Option C is feasible inside the current Laravel/Blade application; it does not require a second app or authorization model. However, this exact tree is not acceptance-ready: there are 48 Git status entries (many concern the current folder/personal-folder implementation), a new untracked schema migration has not been rehearsed, Phase 4–6 has no current accepted evidence, and the current workspace has not been browser/accessibility verified. This reassessment executed **no tests or browser checks**; prior passes are not treated as current evidence.

## 2. Current codebase readiness

- **Operations:** Source contains folder create/rename/move/archive/restore/delete-empty and document move via `FolderController`/`FolderService`; member/admin document update, upload, workflow transitions, sharing, downloads, version download and archive recovery use separate role routes and existing policy/service checks. These are source-confirmed, not runtime-proven in this audit.
- **Personal folders:** Current worktree adds owner-scoped personal roots and a separate `FolderPlacement` relation; it is uncommitted. `PersonalFolderTest.php` covers schema, owner access, placements, visibility changes, route denial, cleanup and depth. Test presence is not a pass. The new migration changes the self-FK delete behavior and folder uniqueness and introduces a stored generated column. No migration/backfill/rollback rehearsal or acceptance is recorded. Treat feature behavior and schema contract as **unaccepted**, not complete.
- **Git conflicts:** `git status --short` reported 48 changed/untracked entries. Dirty files include `DocumentController`, `FolderController`, models, policies, `FolderAccess`, `FolderService`, routes, Blade, CSS/JS, tests and screenshots; untracked files include the personal-folder migration/model/test. Preserve all work; freeze/coordinate overlapping files before parallel redesign edits.
- **Phase 4–6:** Versioning, search/tasks and CSV export exist in committed source and tests. `qa-audit/PROJECT_PHASE_STATUS.md` records the prior attempt was blocked before tests by refused disposable MySQL, and formal acceptance artifacts are absent. That is an environment/acceptance blocker, not evidence of a code failure. No fresh Phase 4–6 test or integrity check was run here.
- **Migrations:** One new untracked migration exists: `database/migrations/2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php`. It is not applied or pending status-verified in this audit. No migration command or database query was run. Its rollback drops placement data and owner/generated-column metadata and reinstates prior FK/unique rules; validate forward and rollback against an explicitly disposable schema before accepting it. Production migration state is unknown.

## 3. Recommended design option

**Recommend Option C: Dedicated Documents Workspace with compact UIM navigation**, implemented as a view/layout composition inside the existing authenticated application—not a separate app. It directly addresses the file-location and cross-device requirements while preserving one session, route families and server authorization. Use a menu/drawer to retain authorized links to Dashboard, Requests, My Tasks and other modules. Use responsive location navigation and the existing paginated list; do not build a second data/query stack.

Option A is lowest-risk and can deliver incremental polish, but leaves the global portal shell competing with folder navigation. Option B retains a collapsed global rail plus file-manager navigation and risks duplicate navigation concepts and reduced 768/1024 content width. Option C best fits the requested phone/tablet experience, but costs more layout, history/focus and accessibility testing. If this project cannot fund those checks, Option A is the safer fallback.

## 4. Existing features to reuse

- `Folder`, `FolderAccess`, `FolderPolicy`, `FolderService`, `FolderController`: virtual hierarchy, stable folder IDs, access checks, CRUD, same-scope movement, archive and explicit Council Shared grants. Folder visibility is deliberately independent of document visibility.
- `Document::visibleTo`, `DocumentPolicy`, `DocumentWorkflow`, `DocumentVersions`, `DocumentRequests`: scoped document retrieval, approval/revision lifecycle, pinned-version access, archive/restore, request delivery and acknowledgement. Preserve these boundaries; UI affordances are not authorization.
- `resources/views/documents/_results.blade.php`, `_card.blade.php`, `_detail-modal.blade.php`, `_folder-browser.blade.php`, `_folder-nav.blade.php`, `_folder-tree-items.blade.php`, `_folder-modals.blade.php`, `_upload-modal.blade.php`: reusable result rows/cards, actions, folder locations, modals and metadata. Existing results paginate 12 documents and carry count, sorting, actions, filters and visibility-scoped query output.
- `public/js/pages/document-filter.js`, `editor-tabs.js`, `uim-confirm.js` and the modal runtime: existing progressive filtering/history, tab semantics, confirmations and focus behavior. Extend rather than duplicate. Current Documents code already includes folder URL/history enhancement in the dirty worktree; the earlier scroll-fix checks described in prior conversation are historical and not re-run in this audit.
- `layouts/member.blade.php`, `layouts/admin.blade.php`, `components/app-shell.blade.php`, `components/topbar.blade.php`: shared authenticated shell with role-filtered navigation and member committee context. These make a route-specific workspace shell feasible without rebuilding all modules.

## 5. Required code changes (likely touchpoints)

Exact scope depends on accepted design, but likely work is confined to:

1. `resources/views/member/documents.blade.php`, `resources/views/admin/documents.blade.php` and shared `resources/views/documents/*` for a workspace composition, responsive location navigation, toolbar/list and reuse of existing dialogs/actions.
2. `resources/views/layouts/member.blade.php`, `layouts/admin.blade.php`, `layouts/base.blade.php`, `components/app-shell.blade.php`, `components/topbar.blade.php`, and possibly a new Documents-only layout/component to suppress the normal sidebar **only on Documents routes** while providing accessible UIM navigation. Other module layouts must remain unchanged in behavior.
3. `public/css/ui.css` for desktop/tablet/phone layouts, drawers/sheets, focus, reduced motion and minimum target sizing; `public/js/pages/document-filter.js` or a dedicated Documents page script only for interactions not expressible server-side.
4. `tests/Feature/FrontendConventionsTest.php`, folder/document/request/version/search/export feature tests and `tests/browser/*` for UI state, regression, roles and viewport coverage. No tests were run or altered during this audit.
5. Backend changes should be unnecessary for the basic shell. A Properties endpoint/DTO may be needed only if existing authorized detail payloads do not supply the fields; prefer rendering existing scoped model data and policy-checked detail views. Do not create global ID lookup endpoints.

## 6. Security and workflow compatibility

Source confirms meaningful existing boundaries: member routes are behind member/session middleware; admin routes have a separate admin/session boundary and the Documents controller authorizes `manageMembers`; member document lists begin with `Document::visibleTo`; folder resolution checks `FolderAccess`; document moves scope the source document before lookup and call policy/service checks on the destination. Folder grants do **not** grant documents. Personal placements are a separate relationship and query current document visibility; they do not change `documents.folder_id`.

The redesign can preserve document/folder CRUD, committee scoping, personal privacy, Council Shared grants, workflow, immutable versions, current sharing, request-linked automatic sharing, acknowledgement, audit and notifications by reusing these paths. Important invariants:

- Request approval, prepared-document approval, delivery/share and requester acknowledgement remain separate; automatic delivery follows the existing approved-document workflow and is not fulfillment.
- A folder grant never authorizes file metadata/download; a document share does not grant folder traversal. Keep `Document::visibleTo` and `FolderAccess` checks separate, including counts and Properties fields.
- Preserve member/admin controller and route-family boundaries. Never infer action rights from hidden controls or selection state.
- Do not expose storage paths/hashes. Any new Properties endpoint must scope before lookup, apply field-level policy decisions, and test negative access for unassigned, foreign committee, executive, expired/revoked share and personal-folder owner cases.

Existing document details already supply filename/type/size, timestamps, uploader/committee, status, versions, sharing and activity conditionally. Folder views supply breadcrumbs, visible counts, children, activity and grant controls. That is a reasonable basis for a **presentation-level** Properties panel. A unified Properties payload is not an established contract: location, owner, version history, active/revoked grants and actor details need role allowlists. Reuse current authorized data and endpoints where possible; a new backend endpoint is not inherently required.

Individual shares currently coexist with committee sharing through admin executive-recipient paths and request-linked committee grants. Keep them visibly distinct and preserve current authorization. Supporting arbitrary/custom recipients is a policy expansion, not a UI-only enhancement, and must wait for a separate decision, threat review and tests.

## 7. Blockers and severity

Severity here is readiness severity, not a claim that an exploit or defect was reproduced.

| Severity | Classification | Finding and required action |
|---|---|---|
| **Critical** | None demonstrated | Source review found no confirmed critical defect that prevents isolated presentation-only work. This is not a penetration test or release clearance. |
| **High** | Unverified feature/schema + data safety | Personal-folder implementation and migration are uncommitted and unaccepted. Review migration semantics and existing folder data, rehearse up/down and reconciliation on an authorized disposable schema, execute focused `PersonalFolderTest`/`FolderDmsTest`, then record accept/defer decision. Do not discard or rewrite the work as part of workspace development. |
| **High** | Missing acceptance evidence | Phase 4–6 focused tests and version/share/backfill integrity checks have no fresh passing evidence; previous attempt could not connect. Run only in the verified disposable MySQL test schema and publish exact results before release. This does not block isolated shell/UI work that does not change those paths. |
| **High** | Missing design/security contract | Approve Properties role-field/history allowlist, “My Documents”/personal placement meaning, compact UIM navigation and validated return-state behavior, and Council Shared governance before implementing corresponding data surfaces or release. |
| **High** | Missing responsive/a11y verification | No current rendered/browser proof at 320, 390, 768, 1024 or 1440, no current keyboard/screen-reader/zoom/forced-colors review. Required before acceptance/release; not a blocker to isolated markup/CSS prototyping. |
| **Medium** | Worktree coordination | 48 status entries with overlapping dirty source files; establish file ownership/baseline and keep UI work scoped. Do not assume prior test results cover current tree. |
| **Medium** | Cross-module state gap | Existing folder URL/history does not establish safe return to a selected folder from Requests/Tasks/Dashboard or focus restoration. Define allowlisted route/query state and reauthorize folder/committee on return before implementing persistence. |
| **Medium** | Properties contract absent | Current detail modal is a source of fields, but not a signed unified responsive Properties contract. Test field privacy before moving details into a persistent side panel/sheet. |
| **Low / defer** | Future enhancement choices | Pins, multi-select, context menu, shortcuts, cut/copy/paste, drag/drop and custom individual/position shares are not needed to start the shell. Keep out of MVP unless separately approved. |

## 8. Defer to later releases

Defer pins/favorites until meaning and persistence (device-local vs cross-device) are decided; pins must never grant access. Defer multi-select and bulk mutations, context menus, keyboard shortcuts, cut/copy/paste, generic binary copy, drag/drop and undo. Existing “copy from rejected” is a new-draft path with fresh bytes, not generic file copy. Defer arbitrary individual/position sharing until the authorization model and recipient semantics are approved. None is required for a useful first workspace.

## 9. Recommended implementation sequence

1. **Start now, isolated:** agree a presentation-only baseline/ownership for the 48 dirty paths; create static wireframes or a UI-only prototype for Option C at 1440/1024/768/390/320. Keep current routes and component data, do not alter the personal-folder migration/model/service/policy/controller/tests, and do not add a Properties endpoint or new sharing semantics.
2. **Stabilize personal-folder work:** review migration SQL/constraints and existing data compatibility; rehearse forward/rollback on a verified disposable schema, reconcile rows/FKs, run focused personal-folder/folder tests, and record product acceptance or explicit deferral.
3. **Fresh Phase 4–6 acceptance:** validate pending version migrations/backfill/share pins, then run the focused versioning, search/tasks, export, request fulfillment and related policy suites against the exact selected tree in isolated MySQL. Record command, result, skips, schema/hash/count evidence.
4. **Resolve contracts:** approve role-specific Properties fields/actions, module links, committee-switch/deep-link behavior, location return-state/focus restoration, and Council Shared policy.
5. **Implement the thin workspace shell:** Documents-only layout and responsive navigation; keep server-rendered queries, list pagination and member/admin route/policy split; progressively enhance folder navigation and dialogs.
6. **Integrate Properties using allowlisted authorized data** and existing actions. Add a backend endpoint only if no existing authorized view/controller data can provide the contract.
7. **Release gate:** focused and integrated tests, migration evidence, browser checks at all five widths and representative member/admin roles, keyboard/screen-reader/reduced-motion/zoom review, security negative tests and client acceptance. No production release until Phase 4–6 and current-tree acceptance are complete.

## 10. Verification evidence and limitations

**Commands/tools executed for this reassessment:**

- Read the six specified prior reports plus `qa-audit/PROJECT_PHASE_STATUS.md`, `TEST_COVERAGE_AND_EVIDENCE.md`, `SECURITY_RBAC_RISK_MATRIX.md`, `PROPERTIES_AND_ACTIONS_SPEC.md` and `WORKSPACE_NAVIGATION_UX.md`.
- Read-only `git status --short`, `git diff --name-only`, `git diff --cached --name-only`, `git log -1 --format='%h %ad %s' --date=short`; observed HEAD `a626047` and dirty/untracked work. `git status --short | wc -l` returned 48 entries.
- Inspected route groups, member/admin layouts and controllers, app shell, folder/document models, policy/access/service paths, views, CSS, document JS, personal-folder migration/model/tests and browser harness.
- `git diff --check` returned no output (clean whitespace check for current diff).
- No PHPUnit/Pest tests, browser checks, server startup, build, linter, database connection/query, migration, seeding or data mutation was run. The browser harness is deliberately not run: it boots an application and may seed/modify UAT state; isolation and authorization were not freshly verified. No `.env`, credentials, private storage or database dumps were read.

**Limitations:** Source inspection establishes intended code paths, not runtime correctness, migration application state or rendered UX. Screenshots and earlier 2026-10-24 browser/test reports are historical and not evidence for this current tree. No current 1024px rendering, keyboard, screen-reader, 400% zoom, forced-colors, real-device, production schema or staging behavior is verified. The documented Phase 4–6 DB connection failure is historical and was not retried.

## Final verdict

**CONDITIONAL GO:** Safe to begin isolated, presentation-only Documents Workspace UI development and static responsive prototypes today, limited to a shell/component path that does not depend on or modify the unaccepted personal-folder implementation, change authorization/data behavior, add Properties data APIs, or expand sharing. The core DMS source offers substantial reusable functionality and no second application is needed.

**Wait before:** personal-folder-dependent workspace behavior until migration review/rehearsal and focused acceptance; any new Properties metadata contract or endpoint until role allowlists and negative tests are approved; custom recipient sharing until policy approval; production/release until Phase 4–6 and current-tree integration, migration, browser and accessibility gates pass. These conditions distinguish permission to start isolated UI work from production release readiness.
