# Documents workspace V2

**Current checkpoint:** the [shared-style audit](phase8-documents-style-audit.md)
supersedes the historical override-based geometry and fixture-only evidence below.
Documents now has isolated shell/card/content/list variants and no important
declarations in its stylesheet; live local route verification is recorded there.

## Subsequent reference-proportion correction

The user supplied the intended desktop appearance and requested a layout-only
correction. Updated `public/css/documents-workspace-v2.css` to use a centered
1450px-wide content container, auto-fill grid with 200px normal / 188px small /
240px large minimums, 12px gaps, uniform 132px folder / 212px document cards,
22px folder / 36px document icons, and two-line word-boundary name clamps. A long
unbroken token clips rather than fragmenting; full names remain in existing
accessible labels/tooltips/information dialogs. Removed forced narrow-phone
two-column layout, oversized icon backgrounds and unused menu padding on names.
Grid headings/counts now follow the reference (the redundant grid summary is
hidden, counts are aligned right). `_results.blade.php` adds readable count units.
Real approval, size, restriction and sharing metadata remains visible in compact
wrapping badges. No action, authorization, route, JS owner or backend was changed.

Verification: seven focused Documents source tests pass. Isolated SQL-blocked
Blade fixtures with 11 folders and 9 files pass ten grid widths
(320/390/600/768/899/900/901/1024/1440/2048) plus two list widths (390/1440).
Assertions cover row wrapping, card minimum widths/uniform heights, centered
container, two-line/non-fragmenting title CSS, badge bounds, menu keyboard focus
return and no page overflow/errors. The worst-case badge test includes Approved,
Restricted and Shared with 1256 together. Compared the rendered reference HTML
and corrected desktop/mobile screenshots. Evidence:
`/tmp/opencode/documents-card-proportions-results.json`,
`/tmp/opencode/documents-card-correction-*.png`, and
`/tmp/opencode/documents-reference-*.png`.
Live authenticated/database workflows were not rerun; these are presentation
fixtures, not security acceptance. No build, data mutation, migration/reset,
database-backed tests, commit, push or deployment for this correction.

## Scope and mapping

- Reference: `uim-documents-workspace-only.html` and
  `docs/archive/historical-docs/OPENCODE_UIM_DOCUMENTS_FULL_REDESIGN_V2.md`.
- Preserve the user's rollback edits and Blade compilation fix; V2 supersedes
  the earlier Quiet Elevation skin, not the document-management implementation.
- Global toolbar and separate shell: `layouts/base`, `components/topbar`,
  member/admin layouts. No portal V26, Quick Actions or introductory hero.
- Files rail/search and authorized roots/pins: `documents/_folder-nav`.
- Breadcrumb/path, attached location actions and far-right Grid/List/settings:
  `documents/_folder-browser`; real filters remain `documents/_filters`.
- Grid/list entries: `documents/_results`, `_card`, `_list-row`; reusable
  file-icon and folder-action components provide consistent shared presentation.
- Folder Information and Document Information keep separate existing dialogs;
  document tabs, versions, shares, activity and confirmation runtime stay intact.
- JS owner: `public/js/pages/document-filter.js` retains query/fragment refresh,
  selection, properties, move/pin, search, view preference and drawer hooks.

## Security/action inventory

`routes/web.php` separates authenticated member and admin route families.
Member listing uses committee context and `Document::visibleTo`; admin listing
requires `manageMembers`. Folder access is independently checked by `FolderAccess`
and folder policies: personal owner, known committee, or active Council Shared grant.
Folder access never grants document access. Downloads stream private versions via
`DocumentPolicy::download`/`viewVersion`; external recipients receive approved
versions only. No endpoint, database, storage, policy or controller changes planned.

Location commands retained: upload (existing upload modal/validated POST), refresh
(fragment GET), copy location (Clipboard API with honest failure), select all and
properties (current visible selection), export (admin CSV route), archived documents
(existing query route), plus permitted folder create/rename/move/archive/delete.
File menus retain policy-dependent download/details/versions/sharing/delete;
Folder Information retains authorized rename/move/share/delete via existing routes.
Upload/revision validation, CSRF, workflow transitions, restore, grants, version
pinning, personal placements and activity remain unchanged.

## Design

Neutral canvas #f6f8f6, white surfaces, forest #1d503c, ink #24372e,
muted #65736c, divider #dce5df. Existing local typography; no new fonts/CDNs.
250px rail, bounded breadcrumb pane and fixed-size right-side controls, compact
folder grid, file preview/icon area with title/type/size/status metadata. List
shares the same records/actions; long names wrap in cards and ellipsize with
accessible full names in rows. Mobile keeps the existing managed Locations drawer.
Menus fit the viewport; touch controls remain visible, focus restores on Escape.

## Progress

- [x] Inspect references, dirty worktree, routes/controllers/policies and UI owners.
- [x] Restructure cards/list/icons/menus while preserving authoritative data hooks.
- [x] Apply route-only V2 layout and dialog presentation.
- [x] Verify source, Blade/JS/build and non-mutating browser fixtures; record limits.

## Implemented files

- `public/css/documents-workspace-v2.css`: new dedicated V2 presentation, desktop
  rail/independent scrolling, compact grouped grid, exact list tracks, selection,
  empty state, existing dialogs, touch and focus styles. Does not load the older skin.
- `resources/views/layouts/base.blade.php`: versioned V2 asset on Documents/folder
  routes only, after shared styles; portal V26 remains excluded.
- `resources/views/member/documents.blade.php`: scoped member tab-strip wrapper.
- `resources/views/documents/_folder-browser.blade.php`: V2 marker and Grid label;
  retains toolbar placement and commands, existing filters in far-right settings.
- `resources/views/components/documents/{file-icon,folder-card,folder-menu}.blade.php`:
  reusable local stroke icons, grid folder cards and shared grid/list folder menus.
  Menu controls are no longer nested inside folder navigation anchors.
- `resources/views/documents/_results.blade.php`: live folder/document counts and
  compact grid section labels, shared folder cards and preserved restore forms;
  the prior inline/multiline PHP compilation fix remains intact.
- `resources/views/documents/_card.blade.php`: reusable file icon, visible type/size,
  full accessible title, vertical item ellipsis; existing details and action hooks.
- `resources/views/documents/_list-row.blade.php`: shared icon/folder-menu components,
  true folder navigation link for keyboard Enter, full-name tooltips and actual
  modified dates. List rows use the same server-scoped records as grid.
- `resources/views/documents/_detail-modal.blade.php`: same file icon in document
  header; all tabs, forms, CSRF, authorizations and routes retained.
- `public/js/pages/document-filter.js`: viewport-fitting for location/settings as
  well as item menus, mutually exclusive menus, location menu semantics, disabled
  item skipping, arrow/Home/End navigation, and Escape restoration to its trigger.
- `tests/browser/documents-workspace-source.test.mjs`: V2 asset scoping, exact
  header/action/permission hooks, one search/filter owner, reusable folder menus,
  responsive/focus contracts and retained explorer controls.
- `AGENTS.md`, `docs/agents/frontend.md`, `docs/phase8-ui-progress.md` and the earlier
  Documents report: current contract and explicit supersession of the rollback.

## Verification and limits

- 25 focused source tests pass (Documents, V26, selected-three reworks).
- 12 related Blade templates compile and PHP-parse in memory, including the
  previously broken results template and the three new components.
- Grid/list/empty/deep-path workspaces render through the real Blade partials using
  in-memory models, a deliberately deny-all presentation Gate and a SQL-throwing
  connection hook: **no SQL executed**. These fixture gates are outside the repo
  and do not modify application authorization.
- Chromium: 32 fixture combinations (4 states × 320/390/768/899/900/901/1024/1440),
  zero horizontal overflow/page errors; location/settings/item menu bounds,
  keyboard opening/Escape/focus return, mobile drawer and Document Information
  opening pass. Mobile list metadata is explicitly checked to stay in one row.
  Screenshots were inspected at 390 and 1440. Evidence is under
  `/tmp/opencode/documents-v2-*.png`, `documents-v2-browser-results.json`, and the
  external fixture scripts in the same directory.
- `node --check public/js/pages/document-filter.js`, `vendor/bin/pint --dirty`,
  and `npm run build` pass. Build warns only about optional `fontaine`.

**Not verified:** live authenticated role/committee matrix, downloads/CSV export,
clipboard permission on actual clients, uploads/revisions/transitions/shares,
archive/restore/moves/pins, real Folder Information fetch, async search/filter
responses, real member personal-root provisioning and screen-reader/device tests.
Backend controls were inspected and preserved; fixtures are not security acceptance.
No database-backed PHPUnit, migrations, seed/reset, storage operations, dependency
changes, commits, pushes or deployment. No real record was changed to test this UI.

## Differences from the prototype

- Required existing Files search, breadcrumb ellipsis and combined far-right
  settings/filters are retained instead of copying the prototype toolbar.
- Real authorized roots, personal/Unfiled/Pinned navigation and workflow tabs remain;
  no fake Recent/Starred/Network destinations or hardcoded sample records.
- Existing 899px drawer / 900px inline boundary is retained rather than the
  prototype's unmanaged 680px sheet. Deep paths scroll within the breadcrumb bar.
- No binary previews or external icon/font CDN. Metadata/statuses use existing data;
  full information, revisions, shares and activity remain in their distinct dialogs.
