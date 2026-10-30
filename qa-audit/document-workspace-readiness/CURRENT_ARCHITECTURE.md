# Current Documents Architecture Inventory

**Evidence labels:** **Verified source** = inspected current file contents; **Existing test only** = test/report present but not executed in this audit; **Documented claim** = report/docs statement not independently rerun; **Not verified** = requires runtime or dirty-worktree acceptance; **Not implemented** = not found in targeted inspected sources.

## Repository baseline and provenance

- Branch `main`; HEAD `a626047`; working tree is not clean. `git status --short` showed modified paths in controllers, models, services, policy, bootstrap, CSS/JS, Blade, routes, tests, docs, and screenshots, plus untracked `FolderPlacement`, migration `2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php`, `PersonalFolderTest.php`, the redesign prompt, and phase status report. No status entries were altered.
- The untracked prompt is `docs/UIM_Documents_Redesign_Audit_Prompt.md`; the user-specified `docs/UIM_DEDICATED_DOCUMENT_WORKSPACE_PREIMPLEMENTATION_AUDIT.md` does not exist.
- HEAD `a626047` is recorded in `qa-audit/PROJECT_PHASE_STATUS.md` as same as `origin/main`. The new personal-folder work is dirty/uncommitted relative to HEAD and is treated as unverified, not as accepted functionality.
- Project stack documented in `README.md:38-45`: Laravel 13/PHP 8.5, MySQL, Blade/Vite/Tailwind 4, PHPUnit and Playwright. No package commands were executed.
- Safety: no environment values, database, private storage, server, seeders, migrations, or destructive test harness were accessed.

## Route and request boundary

`routes/web.php:89-129` places member features behind `auth`, `role:member`, and `active.session`; documents, versions, revisions, transitions, moves, folder mutations, access requests, acknowledgement and request grant controls are separate named routes. Upload/download/workflow/folder/request actions carry throttles where configured. `routes/web.php:153-205` places admin documents/folders/requests behind `auth`, `role:admin`, `active.session`; admin listing, export, upload, download, versions, restore, shares, folder grant operations, requests, and committee workflows are distinct routes. **Verified source.**

`routes/web.php:98-100` also provides member unified search and My Tasks routes. No document preview route was found in `routes/web.php` (the only `/preview` match is CMS publishing at line 163). **Verified source;** preview behavior is not inferred from absence of a UI control.

## Documents data, storage, workflow

- `app/Models/Document.php:13-40,62-125` holds committee, folder pointer, uploader, metadata, storage path, MIME, size, hash, restriction, status, soft-delete/archive, shares, versions, and activities relationships. `scopeVisibleTo` at `133-161` grants bypass admins broad scope, executives only uploaded/directly shared docs, and members active-assignment committee docs or version-eligible active shares; unassigned members fail closed.
- `app/Services/DocumentWorkflow.php:164-216` performs locked transactional status changes, writes status history/activity, notifies, marks approved versions, and calls `DocumentRequests::deliverPreparedDocument` after approval.
- Private binaries are streamed via the `documents` disk: member `app/Http/Controllers/Member/DocumentController.php:341-425`; admin equivalent `app/Http/Controllers/Admin/DocumentController.php:139-157`. No public document URLs are present in these paths. Upload validation is delegated to `StoreDocumentRequest` and `DocumentWorkflow::uploadDraft`; **no runtime upload was tested**.
- `app/Services/DocumentVersions.php:20-28,31-79,81-189,191-265,268-280` implements immutable version records/paths, approved-version pinning for grants, controlled revision to a new draft, and recoverable archive. Version migration/backfill reconciliation and runtime integrity are **Not verified in this audit**.

## Request-linked auto-sharing and committee/individual permissions

- Access request approval in `app/Services/DocumentRequests.php:127-208` locks/rechecks request and documents; requires owned-by-target-committee, approved, non-restricted files and existing private bytes; records `delivered_at`/document IDs; grants an expiring `DocumentShare` to `from_committee_key` with source `committee_request` and request ID; records audit and notifies. Duplicate active grants are skipped and reported.
- Offer acceptance at `DocumentRequests.php:212-256` shares the offered approved non-restricted doc to the offer target and records delivery.
- Prepared request upload is exposed in `resources/views/requests/_detail-modal.blade.php:58-71`; it uploads as a draft associated to a pending request. On later approval, `DocumentWorkflow.php:209-213` invokes `deliverPreparedDocument`; service `DocumentRequests.php:506-520` rechecks eligibility, non-restricted, same committee, approved state, file availability, uploader committee membership and actor authority before sharing. **Important invariant:** no approval shortcut; request approval, document approval, delivery and requester receipt are distinct states.
- Request acknowledgement is separate: `DocumentRequests.php:482-503` locks, checks policy/current active share, approved pinned version, file existence and receiving committee, then records `fulfilled_at/by`. UI at `_detail-modal.blade.php:124-129` only shows receipt action when delivery remains accessible and actor can acknowledge.
- `DocumentShare` (`app/Models/DocumentShare.php:9-67`) records committee or recipient user, pinned version, source, requester linkage, expiry, and sharer. Admin user-level/direct sharing exists in admin document UI/controller; members do not push arbitrary committee grants. `DocumentPolicy.php:95-116` restricts direct sharing to bypass admins and member offers to approved, non-restricted, own-committee documents.
- `DocumentPolicy.php:28-73,100-116,194-232,268-313` enforces document-level visibility/download/workflow/share/archive controls; `DocumentRequestPolicy.php:21-37,50-83,97-125` enforces request visibility, acknowledgement, preparation, grant management, decide/cancel. Executive access to document metadata/requests does not itself grant document binary access.

## Folder directory and authorization

- Canonical model at HEAD is virtual `Folder` plus `documents.folder_id`; `docs/agents/directory-and-behavior.md:114-127` and `docs/UIM_PHASE_02_03_SECURE_FOLDER_DMS.md` describe this. `Folder` model source is modified in the dirty worktree and now includes personal scope/owner fields; verify exact committed migration contract only after review.
- `FolderAccess.php:18-80,83-151` scopes known committee roots, shared root, active members, explicit unexpired shared grants, and admins; personal folder access in current dirty source is owner-only. Folder permissions remain independent from document access.
- `FolderService.php:68-110,113-200,203-281,289-356,358-485,487-569,572-621` includes create/rename/move/archive/restore/delete-empty, same-scope document move preserving canonical document attributes, personal placement operations in dirty source, root-level shared grant management, bounded-depth tree and descendants. `FolderController.php:25-117,120-169,172-226` routes these through request validation, policy checks and service methods.
- Folder/document move is not sharing: service explicitly changes only `folder_id`, writes activity, and preserves owner/status/share/storage/history (`FolderService.php:285-355`). Personal placement is a separate per-user relation in the dirty worktree (`FolderPlacement.php`, migration, `FolderService.php:358-485`); do not conflate with canonical folder membership or grants.
- Folder IDs are stable URL state; direct access checked in `Member/DocumentController.php:428-475`, counts scoped in `FolderService.php:704-739`. Search folder names also policy filters results in `UnifiedSearch.php:112-139`.

## Views and frontend

- Member surface: `resources/views/member/documents.blade.php:35-160`; status tabs plus Cards/Folders toggle, search, type filter, folder browser, upload modal and quick actions. Shared and queue remain separate cross-folder views.
- Admin surface: `resources/views/admin/documents.blade.php:24-141`; global filters, archived switch, CSV, folder browser, upload modal. Admin is always folder-browser mode. Admin/member list query/control paths differ.
- Shared folder browser: `resources/views/documents/_folder-browser.blade.php:12-99,123-182,184-298,300-345`; nav/tree is `_folder-nav.blade.php` and `_folder-tree-items.blade.php`; breadcrumbs, folder cards, actions, history, grant controls, document results. Markup inspected is source evidence only; responsive screenshots are historical.
- Document row/card: `resources/views/documents/_results.blade.php:18-51,93-116`, `_card.blade.php:14-74`; detail dialog `_detail-modal.blade.php:20-80,92-205,208-280,303-365,365-460` includes metadata, workflow, version, sharing, activity, archive and permitted controls.
- Shell: `resources/views/components/app-shell.blade.php:13-74` shared shell with global side rail (collapsible at desktop; drawer on mobile per comments), topbar, quick actions; member and admin nav definitions differ (`layouts/member.blade.php:4-45`, `layouts/admin.blade.php:10-48`). `base.blade.php:4-17,225-240` has persisted sidebar-collapse preference and global style tokens. Committee context appears for multi-committee members in member topbar.
- `public/js/pages/document-filter.js:131-220` enhances filter/search/results and folder history/scroll; plain links are fallback. `public/js/pages/editor-tabs.js:1-14,46-85` supports modal tabs and link tabs. No global file-manager keyboard shortcuts, selection clipboard, native context menu, or Properties drawer found in targeted document components.
- CSS currently uses a 19rem sidebar + content grid at desktop, collapses to one column below 900px, and single-column folder cards below 640px (`public/css/ui.css:330-428`). This is a folder browser within portal page chrome, not the proposed full-screen workspace.

## Current workflow continuity

UIM global nav has Dashboard, My Tasks, Search, Documents, Guest Requests (policy-filtered), Requests and Committee Requests for members (`layouts/member.blade.php:7-16`); admin links likewise are role-filtered (`layouts/admin.blade.php:10-37`). Member committee selector only renders for multiple assignments (`layouts/member.blade.php:27-44`). Current folder query parameters and `document-filter.js` history/scroll behavior restore folder state within Documents. Cross-module return-to-exact-folder state is **not implemented/verified**: `folder` is not consistently carried to Requests/tasks/module routes. New design should preserve location in validated local return state without persisting stale or unauthorized folder IDs.

## Existing test and report evidence

- `tests/Feature/FolderDmsTest.php` covers roots, hierarchy, duplicate names, cycle/depth, archive, IDOR, revoked assignment, explicit shared grant, independent permissions, move preservation and concurrency/rollback (test names around lines 130-503). This audit did not run it.
- `tests/Feature/DocumentFulfillmentTest.php`, `RequestsTest.php`, `PhaseFourVersioningTest.php`, `PhaseFiveSearchTasksTest.php`, `PhaseSixExportTest.php`, `UatAuthorizationTest.php`, `AllCommitteeActivationTest.php` are present; tests themselves are not proof of current pass.
- Historical folder acceptance dated 2026-10-24 (`qa-audit/implementation/phase-02-03/CLIENT_ACCEPTANCE.md:3-21`) reports guarded UAT acceptance and excludes production onboarding. Historical UI results (`UI_PLAYWRIGHT_RESULTS.md:8-20,22-75`) report 926 checks and 0 failures at prior tree, with manual screen reader and two browser suites not run. Not current evidence.
- `qa-audit/PROJECT_PHASE_STATUS.md:10-25,36-44` says Phase 4–6 implemented but partial as a gate; focused execution failed before tests due to refused `127.0.0.1:3406`; current worktree changes were outside the assessment's committed Phase 4–6 baseline.

## Duplicate/divergent paths and gaps

1. Member and admin pages use distinct controllers, query semantics, layout contexts, filtering and controls; future workspace should share presentation components, not flatten permission pipelines.
2. Folder details/activity and document details are separate UI models; there is no unified permission-filtered Properties contract yet.
3. Committee request, access request and guest workflows are separate modules; workspace links to them, not merge them.
4. Current Documents card rows and folder cards are separate representations; list/grid mode, selection, file toolbar and contextual menu are absent.
5. Current search scopes documents in the page, while unified search includes documents/folders/requests (`UnifiedSearch.php:14-58`); do not replace section search with a duplicative new endpoint.
6. Personal-folder functionality exists only in dirty worktree; migration/data compatibility, admin behavior and acceptance are unresolved.
