# Authenticated workspace reference implementation

7 November 2026 — frontend presentation only. Phase 8.9 verification status unchanged.

## Modal stacking regression correction

The viewport-fixed watermark introduced `isolation:isolate` on `.main`. Page dialogs
nested there could not paint over the sibling sidebar, despite their existing modal
z-index. Isolation now belongs to the **outer `.layout`**, containing both navigation
and page dialogs; `.main` remains positioned but does not create a stacking context.
No modal runtime, placement coordinates, proof fields, focus or authorization changed.

`workspace-modal-layering.mjs` first reproduced the sidebar-above-backdrop failure
with the actual shared modal runtime and stylesheet cascade. It checks full-viewport
coverage, panel centering/bounds, Escape and focus return in portal/Files shells at
1440/1224/768/390/320px. The probe temporarily removes sidebar inertness only while
measuring layer hit testing; otherwise inert could mask incorrect visual stacking.
All verification remains synthetic/offline, not authenticated modal acceptance.

Results: **10/10 nested modal viewport cases PASS**, **7/7 workspace source guards
PASS**, and existing **14 portal/Files layout cases PASS** with shared-header/scroll
checks. The additional modal-reference source selection passed four checks and failed
one pre-existing exact-copy assertion: it expects “Approved requests remain open until
the work is marked complete”, while the already-modified committee detail template
says “Approved work remains open until it is marked complete.” That unrelated workflow
template and guard are unchanged by this modal stacking correction.

## Latest shared-theme and scrolling-logo approval

Branding now belongs to `.layout > .main::before`, shared by every authenticated
portal section and Files, rather than a dashboard-only pseudo-element. It is fixed
to the viewport, stays subdued/noninteractive and follows the user's scroll without
JavaScript. Outer-shell isolation keeps the mark behind content; opaque panels protect
readability. The mobile reference still suppresses decorative branding through 720px.

All portal Editorial headers now share the reference's unboxed desktop title,
council eyebrow, gold rule and mobile card treatment. Cream/forest canvas, full
content width, connected surfaces, person cards, tabs, navigation and common cards
are shared rather than dashboard-specific. Files keeps its independent V2 geometry
and scrolling: only the outer canvas/main pane becomes transparent to reveal the
shared watermark; Locations, toolbars and cards retain opaque surfaces. No backend,
policy, status-tone, form handler, modal owner or public/login redesign is included.

Verification: **25 focused source checks PASS**, **14 portal/Files + 7 member offline
viewport layouts PASS**, with **8 generic section-header variants** and explicit
scrolled-state fixed-mark checks in both shells. These exercise authored CSS and
synthetic HTML, not live authenticated pages; real section-by-section acceptance
still needs authorized manual testing. Scrolled screenshots are external at
`/tmp/opencode/workspace-reference-{portal,workspace}-scrolled.png`.

## Latest screenshot refinement

User explicitly removed the member identity/profile strip and the redundant
Upload document / View documents / Edit profile toolbar. Both are now absent from
the dashboard, including the unassigned toolbar and dashboard speed-dial entries
that would point to removed controls. Profile remains available in the account menu;
Files workflows and the contextual empty-state upload action/modal are unchanged.
This supersedes the retained identity-row/toolbar descriptions below.

The shared desktop watermark now scales to a complete 460px square seal with a
contained background, instead of cutting it off at a fixed 220px height. Existing
9% opacity, grayscale, noninteractive state and mobile suppression remain.
Two new source checks first reproduced the redundant markup/cropped seal and now
guard their correction. The offline member fixture no longer includes the removed row.

## Subsequent screenshot correction (supersedes initial member-layout coverage)

The supplied screenshot revealed a real gap in the first fixture: it covered admin
activity only. Member rows had two children but inherited the three-column dot/copy/
time grid, placing activity text in an 8.8px column and producing an enormous page.
`member-workspace-layout.mjs` first reproduced this exact width using the member
template's own row source, before implementation, then passed after correction.

- `resources/views/member/dashboard.blade.php`: activity now uses the shared
  decorative-dot / paragraph / time anatomy in **both** loops. Existing text, scoped
  data and relative timestamps remain; machine-readable datetime is added.
- Member title is now **Member workspace**. Desktop headings for both dashboards
  have no background, border or shadow; mobile retains the supplied mobile header
  treatment. The member identity remains visible in an unboxed context row.
- Member totals (documents/shared/uploads) precede a separate Attention group
  (assigned/overdue) and the existing request queue/dialogs. Existing quick actions
  remain an unboxed toolbar; document panels and activity/roster pair on desktop and
  stack on narrower screens. No new data or admin-only workload metrics were added.
- Dashboard content uses the full main-pane width rather than the 1530px cap.
  Shared shell dimensions follow the reference's 236px rail and 64px navbar, retaining
  the existing navigation breakpoint and handlers. Desktop top spacing is tightened.
- Watermark uses the existing higher-resolution `chs-sc-logo.webp`, grayscale at 9%
  opacity, in a bounded heading region rather than an almost invisible 128px mark
  behind an opaque member header card. No new committee source or assets are invented.

Fresh correction evidence: **22 focused source checks PASS**, **14 portal/Files
offline layouts PASS**, **7 member source-derived layouts PASS** (1702, 1440, 1024,
768, 390, 375, 320px). Member checks assert text width >150px and activity row height
<160px, no overflow, unboxed desktop heading, watermark presence/opacity and full
content width. Screenshots: `/tmp/opencode/member-workspace-correction-{width}.png`.
Fixtures remain synthetic (with actual activity-row source), not authenticated
screenshots or a pixel-perfect live-data acceptance claim. No app/DB/live HTTP run.

## Files and scope

- `public/css/workspace-reference.css`: shared cream/forest tokens; neutral navbar,
  sidebar navigation states, consistent portal surfaces/headers, dashboard totals,
  individual attention tiles, workload summary/bars and readable activity.
  Documents V2 retains its independent layout and handlers; folder/file cards,
  metadata, badges, rail labels and wrapping list filenames share the new palette.
- `resources/views/layouts/base.blade.php`: one filemtime-versioned stylesheet,
  after Documents V2, before the existing modal skin. No application logic changes.
- `tests/browser/workspace-reference-source.test.mjs`: stylesheet load order,
  versioning, scoped branding and responsive source guards.
- `tests/browser/workspace-reference-offline.mjs`: synthetic portal/Files fixtures,
  authored stylesheet cascade and existing sidebar script; no server or Laravel boot.
- `AGENTS.md` and `docs/agents/frontend.md`: styling ownership and safe-check notes.

Existing worktree changes, routes, policies, queries, forms, event handlers, workflows,
private storage, schemas, infrastructure and deployment configuration were not modified
by this task. No demo documents, metrics or assignments were added to application views.

## Responsive treatment and reference differences

- Dashboard totals stack at phone widths (through 720px). Attention uses two columns
  with an odd last tile spanning the row, falling back to one column through 360px.
- Workload/activity become full-width below 1101px. Workload summary keeps three
  bounded cells; long labels and activity text wrap. All scoped committees remain.
- Existing 1024px portal drawer and 899/900/901px Files Locations ownership remain.
- Files grid keeps the approved auto-fill sizing; mobile list filenames wrap rather
  than extending the viewport. Search, breadcrumbs, Grid/List and menus stay intact.
- Existing system/Inter typography and actual server data are retained, not the
  reference image's sample values. Existing metric help buttons remain available.
- Council watermark is low-opacity, noninteractive and limited to desktop dashboard
  heading space. CHS SC fallback is used for members too: this pass does not introduce
  an authorized committee-logo source contract or expose draft committee assets.
- At 320px the brand text is hidden to retain room for the existing logo and controls;
  attention tiles stack for readability. No separate Files reference image was attached
  to this request, so the existing approved V2 composition is retained and refined.
- Exact live-data/pixel parity is not claimed. Offline screenshots use clearly synthetic
  content and simplified icon/header controls, not server-rendered account data.

## Verification performed

`node --test tests/browser/workspace-reference-source.test.mjs tests/browser/dashboard-workload-source.test.mjs tests/browser/documents-workspace-source.test.mjs tests/browser/selected-reworks-source.test.mjs`

**21/21 PASS.** New source assertions were first run before the layer existed and
failed as expected, then passed after implementation.

`node tests/browser/workspace-reference-offline.mjs`

**14 synthetic layouts PASS**: portal and Files at 1440, 1024, 900, 768, 390, 375 and
320px. Checks cover viewport overflow, phone totals/attention columns, existing portal
drawer open/Escape/focus restoration, and long filenames in Grid/List presentations.
Network requests are blocked; no app/DB/service is started. Screenshots are external:
`/tmp/opencode/workspace-reference-{portal,workspace}-{width}.png`.

The broader focused run including `v26-source-contracts.test.mjs` produced **33 PASS,
1 FAIL**: the pre-existing, already-dirty app shell mounts `<x-quick-actions />`,
contrary to its existing guard. That shell was inspected before implementation and
left unchanged; the test was not weakened. This conflict needs owner reconciliation.

No database-dependent tests, Docker, migrations, seeders, live login/HTTP, build,
privileged operations or changes to Phase 8.9 verification were performed.

## Remaining manual verification

- Authorized real admin/member pages with actual long names, large counts and all
  existing role variants; compare visual proportions with the supplied images.
- Real navbar filters, notifications/account menus, info-popover positioning, keyboard
  focus, portal partial navigation and Files Locations resize transitions.
- Existing Files search, breadcrumb links, Grid/List navigation, item menus,
  information dialogs and preview/download/upload/share flows on an approved target.
  Permission boundaries and mutations are not proven by presentation checks.
- Real devices/tablet, zoom, screen reader and browser variations; committee-specific
  branding requires confirming an existing authorized logo source before replacing
  the council fallback.
