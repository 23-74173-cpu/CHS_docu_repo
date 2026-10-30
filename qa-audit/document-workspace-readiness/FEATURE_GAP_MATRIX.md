# Workspace Feature Feasibility Matrix

**Status refers to source, not live runtime.** “Partial” means some building blocks exist but the proposed file-manager behavior is incomplete.

| Candidate | Status | Reuse / data | Need / decisions | Complexity | Risk / priority |
|---|---|---|---|---|---|
| Folder tree / locations | Partial | `Folder`, `FolderAccess`, `FolderService::tree`, `_folder-nav`, `_folder-tree-items`; personal folder work is dirty | Align workspace location IA; verify personal work first | M | Never broaden via folder grant; essential shell |
| Stable breadcrumbs and deep links | Already works in current source | `FolderAccess::path`; `folder` ID query; `_folder-browser`; `document-filter.js` | Preserve filters/committee and 404 on stale unauthorized IDs | S | Essential; do not use folder names as authorization |
| Pinned/favorite locations | Missing | Potential user preference model/storage, but dirty personal folders are not pins | Council: favorites locations only? shared? cross-device? DB vs local | S-M | P1; pin must not imply document or folder grant |
| Properties panel / drawer | Partial | Document modal contains metadata/version/shares/activity; folder browser shows counts/activity/grant controls | Define per-role field allowlist and responsive presentation | M | Essential contract before shell; metadata leakage risk |
| List/grid toggle | Partial | Cards and folder cards exist separately | Decide default view; accessible table/list semantics | M | P1; avoid duplicating separate render systems |
| Toolbar | Partial | page header actions, filter card, quick-actions, per-card actions | Context-aware enabled state with server reauthorization | M | P1; avoid permanent duplicate action controls |
| Per-item contextual menu | Missing | Existing modal/action forms and `UIMConfirm` | Menu semantic/keyboard contract; touch equivalent | M | P2; do not rely only on right-click |
| Multi-select | Missing | None found | Selection across pagination/filter? max count? partial failures? | L | P2; item-level policy per action mandatory |
| Cut/paste | Missing | Existing same-scope `FolderService::moveDocument`; stale source checks in service | Client clipboard token and paste semantics; reauthorize source/destination at mutation | L | Unsafe without design; TOCTOU/stale grants; defer |
| Copy document | Partial / unsafe | `copy_from` only creates a fresh draft from rejected doc with new bytes (`Member/DocumentController.php:271-285`) | Decide if copy may duplicate bytes; new owner/status/version/share/request semantics | L | Unsafe without decision; default not MVP |
| Drag/drop | Missing | Existing move service only | Must map to same validation and confirmation as explicit move; pointer/touch accessible fallback | M-L | Optional, defer until move semantics accepted |
| Keyboard navigation/shortcuts | Partial | Native links/forms/tabs; no manager shortcuts | Scoped key map; editable-field guard; never intercept browser-global keys | M | P2; WCAG/focus risk |
| Phone selection/bottom sheet | Missing | Existing modal runtime and responsive page controls | Single-column location-first UI; mobile details/action sheet | M-L | Essential responsive layout; no compressed desktop columns |
| Mutation history/undo | Partial | Activity rows and version/status history; no generic undo | Define compensating operation, permission and expiry for each action | L | Not recommended for MVP; audit correctness over fake undo |
| Folder create/rename/move/archive/restore/delete-empty | Already works in source | Folder routes + `FolderService`, guarded policies | Keep current constraints, test all surfaces | S-M | Essential reuse |
| Document move | Already works in source | `FolderController::moveDocument`, `FolderService::moveDocument` | Expose in new UI after role/context checks | S | Same-scope only; immutable state preservation |
| Archive/restore document | Already works in source | `DocumentVersions::archive/restore`; admin restore route; archive UI | Clarify whether permitted members archive; preserve revoked grants | S | Reuse; no permanent delete |
| Search/filter/sort | Partial | Member section search, admin filters, `UnifiedSearch` | Cross-module search must not be duplicated; preserve URL state | S-M | P1; query scoping and counts first |
| Request-linked auto-share | Already works in source | `DocumentRequests::approve`, `deliverPreparedDocument`, `DocumentWorkflow` | Workspace must deep-link to requests/tasks; no workflow rewrite | S reuse | Critical continuity invariant |
| Direct/committee permission display | Partial | Document detail displays active shares; admin direct shares; request grant controls | Only render authorized current/history fields; committee grant vs individual share clearly distinct | M | Essential; no “folder access = file access” wording |
| Folder grants | Already works in source | Council Shared root `FolderGrant`, admin grant UI | Policy remains provisional; changes require council decision | S reuse | Never imply document permission |
| Responsive shell | Partial | Global portal sidebar + folder CSS responsive | Dedicated workspace shell, tablet adaptive nav, phone location browsing | L | P1; current evidence does not include exact proposed experience |
| Browser location persistence across modules | Partial | URL query + browser history within Documents | Allowlisted return URL/state and reauthorization | M | P1; avoid open redirects/stale committee state |

## Essential MVP

1. Reuse current routes/services/policies; create a dedicated visual shell and module switcher.
2. Provide location navigation, breadcrumb, search/filter, file list, responsive details view, upload/create and existing contextual actions.
3. Preserve queue, request, committee context, approval, sharing, version and archive behavior.
4. Apply role-filtered Properties data and reauthorize every action server-side.
5. No bulk destructive operation, clipboard, drag/drop, arbitrary binary copy, or undo in initial scope.

## Overengineering to avoid

- New API/state-management layer for server-rendered paginated records.
- A second file/folder database model or physical directory hierarchy.
- Workflow builder, generic permissions engine, per-folder custom ACLs, or separate Documents app.
- Virtualized lists before measurement; directories and lists are currently paginated (12 items for document list).
- Client-only cached authority/selection that survives committee switch or grant expiry.
- General undo stack over workflow transitions, share changes, and archive actions without compensating audit semantics.
