# Documents shared-style audit

## Files navigation restoration — 5 November 2026

### Inspected support and restoration

Route/auth boundaries are unchanged: `member.documents` is under auth/member/
active.session; `admin.documents` requires its existing admin middleware plus
`manageMembers` authorization. Graphify was queried without regeneration, then
controller, model, policy, folder-access and Blade source were inspected directly.

- Home uses the existing Documents route: member committee Home / admin all folders.
  Default admin `/documents` is now correctly highlighted. Primary destinations
  clear unrelated filters; Home and committee navigation do not carry Trash mode.
- Recent: unavailable. `sortOrder()` supports creation/upload date, title and size,
  not accessed/modified history. Dashboard recent uploads do not implement this view.
- Starred: unavailable. `UserPinnedFolder` implements folder pinning, not document/
  folder favorites or a starred listing. Existing Pinned links and actions remain.
- Network / Shared: member `?tab=shared` reuses `Document::visibleTo` plus the existing
  active committee-share scope. Admin uses Council Shared only if already supplied
  in `FolderAccess::rootsFor`; no new query widens folder grants. Shared folders and
  document shares remain distinct permissions; granted roots also remain below.
- Trash: admin `?folder=all&archived=1` reuses `onlyTrashed()` and existing recovery
  actions. Member global Trash is unavailable; manager-scoped folder restoration
  remains where it already exists. No new permanent-delete or aggregate-trash API.

The five entries retain that exact order, Lucide icons, visible Unavailable labels
and `aria-disabled` for unsupported entries (no fake href or click handler). Primary
navigation has a subtle divider above unchanged committee/personal/pinned sections.
Active Home/Shared/Trash states are mutually exclusive. The existing shared-results
branch in `_folder-browser` is reused for member Shared With Us, rather than building
another list or dropping the Files sidebar. Queue remains unchanged. Cross-folder
Shared does not expose canonical-folder upload commands; server policies stay intact.

### Files changed for this restoration

- `resources/views/documents/_folder-nav.blade.php`: entries, destinations and state.
- `resources/views/member/documents.blade.php`: use the existing shared browser branch.
- `resources/views/documents/_folder-browser.blade.php`: Shared breadcrumb/context;
  no upload entry for cross-folder Shared/Queue.
- `resources/views/components/icon.blade.php`: additive house/history/trash-2 icons;
  existing icon definitions and portal consumers are unchanged.
- `public/css/documents-workspace-v2.css`: scoped divider and unavailable-row styling.
- `public/js/pages/document-filter.js`: respect sidebar-authored destinations instead
  of carrying stale Shared/Trash state; preserve their explicit active/link state
  when filter results refresh. A live Trash→Home regression exposed the old merge.
- `tests/browser/documents-workspace-source.test.mjs`, `documents-style-audit.mjs`:
  ordered navigation, honest availability, source contracts and live GET navigation.
- Agent/frontend guide and current progress handoff: updated contracts and limits.

### Fresh verification and limitations

- The new source regression first failed because all five entries were missing;
  29 related Documents/V26/selected-rework source checks now pass. Fifteen Blade
  files parse, including the icon registry; Pint, JS syntax and diff checks pass.
- Read-only authenticated local Chromium: 28 admin/member Grid/List renders across
  seven widths (320–2048px), plus Shared/Queue and eight portal regression renders.
  Asserted navigation order, unavailable labels/no fake links/no hover background,
  active destination, visible mobile entries, drawer Escape/focus and no page overflow.
- Clicked Home/Shared and admin Trash; back/forward and leaving Trash/Shared retain
  correct scopes. An additional final-code member Shared search→committee→Home
  read-only check passes. Committee and pinned links remain. No recovery, deletion,
  pinning, upload or sharing POST was submitted; only normal local demo authentication.
- Inspected actual desktop sidebar, mobile drawer, member Shared empty state and
  admin archive screenshots, plus a representative portal render. Evidence:
  `/tmp/opencode/documents-live-style-YHkiuT/` (results.json and screenshots).
  Member personal-root existence was freshly confirmed read-only before member GETs.
- Backend controllers, queries, routes, scopes, policies, grants and schema were not
  modified. Permission preservation is source-based, not a new backend security-test
  acceptance. Shared was empty; populated Shared and restore execution remain untested.
  Admin Trash intentionally opens the existing archive view (including its folder
  navigation), not a newly invented unified deleted-file/folder aggregate.
- No reset/seed, migrations, guarded PHPUnit, full suite/build, commits, pushes or
  deployment. Unrelated worktree changes were preserved.

Latest small visual correction: the search/address bar is capped at the legacy
700px and centered in the desktop toolbar with balanced side columns; Grid/List
stays right-aligned. The location ellipsis has no hover background/color change;
keyboard focus and intentional pressed/open states remain. Responsive narrow
layout and item-menu hover are unchanged. Source/live guards were updated, but no
checks or browser runs were performed for this CSS-only correction.

## Search / navbar filter follow-up — 5 November 2026

Restored the bordered 44px search/address bar with 9px corners and focus treatment.
The current breadcrumb/search switching, location ellipsis and Files search remain.
An icon-only Documents topbar button immediately before the bell opens the existing
View options/filter disclosure; its fallback summary has no visible label and is
hidden only after JS enhancement. The same form, sort controls and permission scope
remain inside the workspace. Menu fitting uses the navbar anchor, expanded state is
synchronized, and Escape returns focus to it. Closed search forms now explicitly
remain hidden so a later filter Escape cannot steal focus back into search.
The Documents-only SVG stroke is reduced from 1.8 to 1.35; folder/file geometry,
real metadata and all backend code remain unchanged. Below 480px only the Documents
brand wordmark is hidden to leave room for filter/bell/account controls; the logo
and accessible brand-link label remain.

Files: `components/topbar.blade.php`, `documents/_folder-browser.blade.php`,
`public/css/documents-workspace-v2.css`, `public/js/pages/document-filter.js`,
the two Documents source/live audit scripts, and the current guide/handoff notes.

Fresh verification: 28 related source checks, Blade parsing, JS syntax, Pint and
diff whitespace checks pass. The local read-only browser audit passes 14 admin
Grid/List renders across 320–2048px plus eight portal views. It checks icon-only
filter placement beside the bell, fitted menus, keyboard opening/Escape focus return,
visible mobile seal, search and real filter GETs. Desktop/mobile screenshots were
inspected; evidence is `/tmp/opencode/documents-live-style-Jxmfuh/`. Member routes,
content-changing workflows and physical-device testing were not rerun. No build,
database reset, migration, guarded PHPUnit, commit, push or deployment was performed.

## Final visual refinement — 5 November 2026

This narrow follow-up supersedes the card dimensions below; the isolated shell,
workspace structure, data hooks, permissions and workflows are unchanged.

### Reproduced cause

- Base inline `.folder-workspace .document-item-menu>summary:hover` uses
  `var(--paper)`, which resolves to the gray-green canvas `#fafbf9`, while V2
  previously specified only the open background. Card and list controls therefore
  fell back to legacy hover styling.
- The breadcrumb's `.explorer-icon-button:hover` uses a different shared token
  (`--paper-2`, `#edf3ee`; a lower-specificity ui.css fallback uses `--line-soft`).
  These ungated hover rules remain matched after a touch tap closes the disclosure.
  Actual Chromium touch emulation reproduced both persistent backgrounds.
- `document-filter.js` correctly toggles `open` / `aria-expanded` and restores
  focus; it does not apply a lingering background class. No Bootstrap asset was
  found. Graphify was queried without regeneration, then source and live matched
  rules were checked because the graph does not fully model CSS/Blade behavior.
- Current template consumers of these classes are Documents card/list/folder-menu
  and folder-browser/navigation partials. Shared base/ui.css rules remain untouched;
  the correction lives only in the Documents-only stylesheet loaded last.

### Scoped adjustments / files

- `public/css/documents-workspace-v2.css`: card padding 15→12px; folder link gap
  8→6px; icon region 54→44px; folder/file minimum heights 118/172px instead of
  fixed 124/190px. Auto height accommodates wrapped real badges without clipping.
  Retains 188px auto-fill minimum, 12px grid gaps, existing responsive boundaries,
  type sizes, two-line filename clamp and Lucide icons.
  One scoped state owner covers card/list/breadcrumb ellipses: transparent baseline,
  light-green active/open and fine-pointer hover, visible keyboard outline.
  The baseline defeats legacy sticky hover on touch; no `!important` or JS changes.
- `tests/browser/documents-workspace-source.test.mjs`: compact dimensions and
  unified pointer/keyboard/open-state source regression.
- `tests/browser/documents-style-audit.mjs`: updated geometry assertions, real badge
  containment, and live hover/pressed/open/closed/keyboard-focus checks.
- This report and `docs/phase8-ui-progress.md`: current checkpoint and limitations.

### Evidence

Before/after computed matched rules and desktop/touch state captures:
`/tmp/opencode/documents-refinement-{before,after}/states.json`.
The after directory also contains actual authenticated Grid screenshots at
390/768/1440px, visually inspected. Six folder/file/breadcrumb cases across desktop
and touch pass: hover/open light green, closed baseline transparent, keyboard focus
visible and no retained touch hover. Touch testing is Chromium emulation, not a
physical-device claim.

Fresh focused source checks: 28 pass (Documents/V26/selected reworks). The opt-in
live audit passes 14 admin Grid/List views at 320/390/768/900/901/1440/2048px,
including badge containment, real menus and keyboard states, navigation, filtering,
search, selection and separate information dialogs. Eight portal views pass
HTTP/layout/style-exclusion checks; representative Dashboard and workspace/reference
screenshots were inspected. Evidence: `/tmp/opencode/documents-live-style-yB8TeU/`.
No horizontal overflow was detected. The fixed 44px trigger hit areas do not resize
between states; this was not a comprehensive CLS performance measurement.

Remaining limits: member/Shared/Queue were not re-run for this CSS-only follow-up;
populated cross-folder menus, content-changing workflows, physical devices and
screen readers remain unverified. No database resets, migrations, guarded tests,
commits, pushes or deployment. Earlier audit results below are historical, not
additional fresh runs for this refinement.

## Diagnosis and scope

Trace: authenticated admin/member routes in `routes/web.php` → corresponding
DocumentController index → `admin/documents` / `member/documents` → admin/member
layout → `x-app-shell` → `layouts/base` → folder browser/results/card/list partials.
Admin scope requires manageMembers; member scopes use visibleTo/committee context.
No controller, policy, model, storage, database or route changes are authorized here.

Assets: `ui.css`, base inline styles, `sidebar.css`, `selected-reworks.css`, then
Documents V2. Portal V26 is excluded. No Bootstrap asset/utility is loaded on the
observed page. JS interaction owners remain document-filter.js and uim-confirm.js.

Live pre-change inspection: existing Demo Legacy Admin authenticated through the
normal local shortcut. Only GET/HEAD and that auth POST allowed; no content writes.
`/tmp/opencode/documents-live-before.json` records computed ancestors/matched rules;
`documents-live-before-1440.png` is the actual rendered Laravel page, not a fixture.

Root conflicts:
- Generic `.document-card` and `.document-list` apply request/card grid geometry.
  Base rules around 717–798 override them repeatedly, including transparent
  `!important` borders, 5rem icon rows and metadata hiding. Admin `.admin-documents`
  adds another card surface rule. V2 compensates using stronger selectors.
- `.explorer-entries` / `.document-list-shell` in ui.css apply flex:1 plus a nested
  overflow:auto pane. The live shell is 765px high while its grid is 985px high;
  this hides content behind an inner scrollbar rather than the main pane's scroll.
- Admin page still uses admin-redesign/ui-stack; shared app-shell assigns admin-wrap
  even to Documents, then :has() rules counteract its padding/container limits.
- Sidebar generic navigation has generous row padding and member link nesting
  changes desktop alignment. The toolbar combines old pill-path and current box
  styles. Card heights were explicitly 132/212px, not the reference's 117/150px.

## Work plan

- [x] Inspect hierarchy and reproduce in the live Laravel route.
- [x] Introduce explicit Documents shell/page and namespaced content/card styles.
- [x] Consolidate geometry instead of adding important overrides; preserve hooks.
- [x] Render live admin/member/reference at desktop/tablet/mobile; check other pages.
- [x] Record exact checks, evidence and remaining risks.

## Corrections and file map

- `components/app-shell.blade.php`: explicit `layout--workspace` / `workspace-wrap`
  variant instead of assigning admin-wrap and later cancelling it. Portal output
  still has the original layout/admin-wrap classes and existing navigation payload.
- `admin/documents.blade.php`, `member/documents.blade.php`: Documents page wrappers
  no longer carry admin-redesign/admin-documents or generic stack geometry.
- `documents/_results.blade.php`: `docs-results`, `docs-content`, `docs-grid`,
  `docs-list` and `docs-empty` isolate content/empty presentation. All IDs and
  selection/fragment/pagination/modal hooks remain. The Blade compilation fix stays.
- `documents/_card.blade.php`, `components/documents/folder-card.blade.php`:
  namespaced `docs-card` variants and subparts replace shared portal geometry.
  Real file/folder properties, menu actions, CSRF, policy checks and routes remain.
- `documents/_list-row.blade.php`: independent docs-list cell namespace, not the
  old docList container-query overrides that can hide mismatched columns.
- `documents/_folder-nav.blade.php`, `_folder-browser.blade.php`: compact Files
  rail/hierarchy captions and a visible desktop Filters label; same real controls.
- `public/css/documents-workspace-v2.css`: single presentation owner. No important
  declarations; no changes to portal/global legacy rules. One scroll owner in the
  folder pane; centered 1396px usable content (reference 1450px minus 54px gutters),
  188px auto-fill columns, 124px folder / 190px file cards, 12px spacing, 20/36px
  stroke icons and two-line names. Real status/size/restriction/share badges remain.
  Files are deliberately 40px taller than the mock's metadata-light 150px cards.
- `public/js/pages/document-filter.js`: empty-result fallback uses the matching
  namespace. Shared/Queue menus outside folder-workspace use the same fitting,
  dismissal and keyboard owner, without changing backend requests/workflows.
- `public/js/ui.js`: load that existing module on Documents results as well as
  filter forms, since Shared/Queue has no folder filter form. Portal marker unchanged.
- `tests/browser/documents-workspace-source.test.mjs`: failing isolation test now
  passes; checks namespace, zero important declarations, shell scope and live hooks.
- `tests/browser/documents-style-audit.mjs`: new opt-in existing-local-app audit,
  no startup/reset/seed. Blocks non-GET except normal demo auth. Member execution
  requires a separately confirmed existing personal root (preflight was performed).
- `tests/browser/documents-workspace-phase2.mjs`: presentation selectors replaced
  with stable data hooks/new list header. Its destructive runner was NOT run;
  no assertion, safety guard or workflow action was removed.

## Fresh verification

- Red/green source regression: isolation test first failed on the absent explicit
  shell variant, then passed after the refactor. 27 focused Node source checks
  pass (Documents, V26, selected reworks).
- 14 related Blade files compile and PHP-parse in memory. Pint, JS syntax,
  `git diff --check` and `npm run build` pass. Build retains only the optional
  `fontaine` warning. No database-backed PHPUnit was run.
- Actual Laravel app at loopback port 8000, existing local demo accounts: admin
  and CFIM member, 28 Grid/List cases across 320/390/768/900/901/1440/2048px.
  Assertions confirm a single selected representation, correct card proportions,
  zero page overflow, no legacy grid rows, no nested docs-content scroll and
  two-line/non-fragmenting names. Menus fit the viewport; Escape focus return and
  mobile Locations drawer pass. No page errors or blocked content writes.
- Clicked actual Grid/List controls, used a type-filter GET, performed a search,
  selected/cleared all visible items, navigated a real folder, fetched its info
  (HTTP 200), and opened the separate Document Information dialog. No form was
  submitted except the normal local demo-authentication form.
- Four Shared/Queue renders (390/1440px) passed empty-state and module-loading
  checks. Both queues were empty: populated cross-folder menus remain unverified.
- Eight non-Documents views (Dashboard/Analytics/Requests/Members × 390/1440px)
  returned HTTP 200 with no overflow, retained admin-wrap and did not load Documents
  CSS. Representative screenshots of each were inspected; this is not a full
  application regression or a before/after pixel-diff claim.
- Rendered the root reference HTML at 390/768/1440/2048px; inspected it alongside
  live desktop/tablet/mobile grids/lists and both information dialogs. At 2048px,
  11 folders wrap in seven columns, matching the reference column structure.
  Live files retain status, size and sharing metadata absent from the mock.
- Evidence: `/tmp/opencode/documents-live-style-snm1ZE/results.json` and images
  in that directory. Pre-change matched CSS/ancestor dump and screenshot remain
  `/tmp/opencode/documents-live-before.json` and `documents-live-before-1440.png`.

## Remaining discrepancies / risks

No controllers, policies, validations, storage paths, schema or real records were
edited. Browser checks permit normal authentication/session writes only. Download,
CSV export, upload/revision, archive/restore/move/pin/share and copy/clipboard success
were not submitted/executed. No guarded PHPUnit, migration, seed/reset or deployment.
Real-password/OAuth, all-role security acceptance and physical-device/screen-reader
testing remain outside scope. Existing legacy CSS remains for its other consumers;
it no longer matches Documents cards/content. Older external scripts that select
obsolete presentation classes must use the preserved data hooks instead.
