# Documents workspace redesign — scoped report

Updated 4 November 2026. This report covers the presentation layer only. Routes,
controllers, policies, validation, storage, database records and workflow
transitions were not changed.

**Current status:** the subsequent full V2 redesign supersedes both this original
skin and its rollback. See [the V2 report](phase8-documents-v2-report.md).

## Subsequent approved rollback

The user requested restoration of the appearance before Quiet Elevation.
The dedicated stylesheet is no longer loaded (the asset/reference files remain).
Removed the workspace Files brand tag, member skin wrapper, rail captions,
Folders/Documents section headers and added card type/size line. Restored sidebar
search and the real filters inside View options, removing the extra toolbar
search/filter triggers. Kept the separate workspace shell, navigation dialogs,
all routes, permission checks, data hooks and real filter form parameters.
The subsequent Blade compilation fix is retained: grid variables live in the
opening PHP block, not a multiline block after inline PHP directives.

Historical implementation/evidence below describes the now-inactive skin.

Rollback verification: 23 focused Node source tests pass (Documents, V26 and
selected reworks); all seven changed Blade templates compile/PHP-parse in memory;
`vendor/bin/pint --dirty` passes. No browser, build, database-backed tests,
migrations, seeds or content-changing actions were run for the rollback.

## Implemented

- Added `public/css/documents-workspace.css`, loaded only on
  `member.documents*`, `member.folders*`, `admin.documents*` and
  `admin.folders*`, after the shared selected-rework styles.
- Restyled the existing workspace top bar, Locations rail, breadcrumb toolbar,
  grid/list surfaces, empty state and member Documents tab strip as one quiet
  neutral workspace. The site-wide V26 stylesheet remains excluded from
  Documents.
- Added a Files tag in the workspace top bar and section captions in the
  Locations rail. Removed the duplicate Home entry while keeping the real
  committee, personal, Unfiled and Pinned links.
- Exposed one real search trigger and one real filter disclosure in the
  Documents toolbar. The filter disclosure owns the existing GET form, with its
  real `q`, `committee`, `type`, `uploader`, `status`, `sort`, `dir`, `view`,
  `folder` and `tab` parameters. Sort and icon size remain in the separate View
  options menu; both existing controls remain functional.
- Split the results area into visible Folders and Documents headings with live
  counts, without replacing the single `[data-document-grid]`,
  `[data-explorer-items]`, `[data-explorer-entry]`, selection, drag/drop,
  async-refresh, properties or pagination hooks.
- Added compact folder scope and document type/size lines to cards. Full
  metadata, descriptions, versions, sharing and actions remain available
  through the existing info dialogs and records.
- Kept 44px minimum targets, keyboard focus treatments, two-column mobile
  cards, the existing 900px Locations drawer and reduced-motion handling.

## Files

- `resources/views/layouts/base.blade.php` — route-scoped stylesheet link.
- `resources/views/components/topbar.blade.php` — workspace Files tag.
- `resources/views/member/documents.blade.php` — member workspace wrapper class.
- `resources/views/documents/_folder-browser.blade.php` — toolbar search/filter
  disclosures; existing View options, actions menu and data hooks retained.
- `resources/views/documents/_filters.blade.php` — new reusable real filter form.
- `resources/views/documents/_results.blade.php` — Folders/Documents sections,
  counts, folder scope text and preserved explorer structure.
- `resources/views/documents/_card.blade.php` — compact type/size line.
- `resources/views/documents/_folder-nav.blade.php` — captions, duplicate Home
  and unavailable placeholder entries removed; routes and active-state logic
  preserved.
- `public/css/documents-workspace.css` — new dedicated skin.
- `tests/browser/documents-workspace-source.test.mjs` — no-database source
  guards for asset scoping, single controls, sections and responsive contracts.
- `AGENTS.md`, `docs/agents/frontend.md`, `docs/phase8-ui-progress.md` — current
  frontend/Documents documentation.

## Verification

- `node --test tests/browser/documents-workspace-source.test.mjs tests/browser/v26-source-contracts.test.mjs tests/browser/selected-reworks-source.test.mjs`
  — 23 source tests pass.
- `php artisan view:cache` — all Blade templates compiled; `view:clear` run
  afterwards.
- `git diff --check` — clean.

Not run: authenticated browser checks (Documents navigation can provision
personal roots), PHPUnit/database-backed tests (require separately authorized
selection and reset), `npm run build` (no assets were rebuilt) and any
UAT seed/reset. Real-password, Google OAuth, server-side logout/session
invalidation and screen-reader/device acceptance remain outside this evidence.

## Remaining

- The opt-in `tests/browser/documents-workspace-phase2.mjs` was not run. It
  still contains pre-existing expectations for filters inside `[data-view-menu]`
  and a "Date modified" sort label; reconcile it before the next authorized
  browser pass.
- `tests/Feature/DocumentsWorkspaceShellTest.php` still asserts a `chevron-left`
  source string from before the approved removal of history arrow controls. It
  was not changed or run; this mismatch predates the skin.
- Authenticated visual checks remain the main gap. Navigating Documents can
  provision personal roots, so browser verification needs explicit approval.

No migration, seed, database reset, dependency change, commit, push or
deployment was performed.
