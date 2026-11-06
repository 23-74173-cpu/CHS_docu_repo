# UI/UX B3 work

Scope: updated plan UXC-007/011/026. No B4, unrelated backend workflows or live QA.

## Plan
- [x] Scoped member editor, dashboard/analytics workloads and embedded dossiers.
- [x] Teardown before portal replacement; stale/detached fetch and blob cleanup.
- [x] Folder info resets target/actions, sequences/cancels reads, reports clipboard
  failure and uses a static shared actor-proof form with existing manage authority.
- [x] Normal authorized roster toolbar opener, including the empty state; no FAB.
- [x] Focused offline regressions, B1/B2 regressions, formatting/syntax and tracker.

## Decisions
- Keep the existing `UIMPage.init(scope)` registry and ready flags. Add a matching
  small destroy hook only for owned resources; never execute parsed scripts.
- Extract the approved member-editor module, preserving indices, removal/Undo,
  disabled controls and server-side persisted comparison exactly.
- Folder delete keeps the existing route, shared password component and native
  confirmation/submit lifecycle. Align presentation gates to existing `manage`
  plus the existing non-root deletion constraint; change no policies/services.
- Retain shell-boundary full navigation and existing reduced-motion presentation.
  The plan assigns no new image assets or decorative motion to B3.

## Verification
- New navigation, folder, dossier-detach and roster/source expectations were red
  before implementation. Available behavioral/source regressions now pass; see
  the latest B3 tracker section for counts and acceptance boundaries.
- Legacy editor assertions now inspect the extracted runtime; no guard was removed.
  The nonexistent folder `delete`-policy assertion was replaced with the actual
  controller's `manage` gate plus the service's non-root guard.
- Sixteen JavaScript syntax checks, the owning PHP controller syntax check and
  scoped tracked-file diff checks passed. Authenticated SQA/UAT, real proof/storage
  effects and actual persisted BFCache remain separately gated.
- **B3 — IMPLEMENTED, PENDING FULL SQA/UAT.** No identified implementation blocker.

## Files changed for B3

- `public/js/ui.js`
- `public/js/portal-nav.js`
- `public/js/pages/member-editor.js` (new)
- `public/js/pages/dashboard-workload.js`
- `public/js/pages/analytics-workload.js`
- `public/js/pages/committee-request-details.js`
- `public/js/pages/document-filter.js`
- `public/css/documents-workspace-v2.css`
- `resources/views/admin/member-modal.blade.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/analytics.blade.php`
- `resources/views/guest-requests/roster.blade.php`
- `resources/views/documents/_folder-info-modal.blade.php`
- `resources/views/components/documents/folder-menu.blade.php`
- `app/Http/Controllers/Member/DocumentController.php` (info-action presentation only)
- `tests/browser/b3-navigation-runtime.mjs` (new)
- `tests/browser/b3-folder-info.mjs` (new)
- `tests/browser/b3-dossier-lifecycle.mjs` (new)
- `tests/browser/b3-roster-opener.mjs` (new)
- `tests/browser/b3-source.test.mjs` (new)
- `tests/browser/phase8-completion-source.test.mjs`
- `tests/browser/protected-actions-source.test.mjs`
- `tests/browser/protected-actions-ui.mjs`
- `tests/browser/documents-workspace-source.test.mjs`
- `AGENTS.md`
- `docs/agents/frontend.md`
- `docs/FRONTEND-CONVENTIONS.md`
- `docs/uim-remaining-work-progress.md`
- `docs/b3-implementation-work.md` (new)

Pre-existing B1/B2 and unrelated worktree changes remain intact. No B4 work.
