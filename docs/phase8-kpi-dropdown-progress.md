# KPI, charts and global dropdown consistency — 4 November 2026

## Plan

- [x] Inventory KPI variants, charts and dropdown owners/consumers.
- [x] Standardize on compact dashboard KPI cards in one horizontally scrollable row;
  hide decorative icons on mobile, retain metric labels/values and authorized links.
- [x] Add accessible info controls to each metric/chart; move supporting explanations
  there without hiding essential statuses, legends, dates or accessible tables.
- [x] Apply outside-dismissal/exclusive dropdown behavior across shared owners and
  partial navigation, without treating content disclosures or dialogs as dropdowns.
- [x] Focused static checks and read-only Chromium checks, documenting gaps.

## Findings

- Existing worktree is extensively dirty/untracked; preserve all prior work.
- Shared `ui.stat-card` is used by member Dashboard, My Tasks, admin Dashboard and
  Analytics. Dashboard nested cards have a compact CSS variant; Analytics/member
  cards inherit a different wrapping layout. `ui.stat` is a separate older primitive.
- Admin dashboard also uses a raw `.admin-pending-grid`; its breakpoint rules and
  `.stat-grid`/`.ui-stat-grid` rules cause multi-row KPIs. Analytics has verbose
  period/status qualifiers in labels and supporting text surrounding charts.
- `ui.metric-chart` owns nine Analytics plots; dashboard workload is a separate
  authorized custom plot with its own view/filter controls. Keep accessible tables.
- `ui.info-popover` and its runtime already provide Escape/focus; current positioning
  is absolute and may be clipped inside a horizontally scrolling KPI row.
- Earlier outside-click fixes cover filter cards/topbar but not all custom popovers
  or keyboard/programmatic opening. Need shared coordination, not duplicate handlers.
- Existing Graphify queried without regeneration; Blade/CSS links checked in source.

## Implementation

- `x-ui.stat-grid` is the single KPI row contract: one row at every width,
  horizontal overflow inside the row, `tabindex="0"` for keyboard scrolling,
  and a labeled group. `x-ui.stat-card` is now the compact dashboard card used
  by member Dashboard/My Tasks, admin Dashboard, Analytics, and Workflow
  Authorities. The older `x-ui.stat` delegates to the same component. Mobile
  hides only the decorative icon; values, labels, links and help remain.
- Every stat card renders `x-ui.info-popover` with an explicit metric
  description. The admin dashboard's raw summary/pending grids were replaced;
  no counts, links, `@can` guards, or calculations changed.
- Chart/table explanations use `x-ui.card`'s new `info` prop and optional
  `help` slot. Essential legends, period labels, status chips and accessible
  data tables stay visible; Analytics subtitles/metric summaries moved into
  help. Dashboard workload keeps its controls and table alternative.
- `x-ui.info-popover` panels are fixed-position and viewport-fitted so a KPI
  row's horizontal scroll cannot clip them; the runtime refits on resize/scroll
  and closes panels whose trigger leaves the visible row.
- `public/js/ui.js` now owns one capture-phase outside-click boundary for filter
  panels, info popovers, Notifications/Account, explorer/document menus and the
  quick-action dial. Opening one closes the others; content disclosures and
  dialogs are excluded. Escape/focus return remain owned by each component.
- `public/js/pages/filter-toggle.js` exposes `close()` for the shared boundary;
  `quick-actions.js` exposes its close function. `info-popover.js` no longer
  stops propagation, so the shared boundary sees the click.
- Browser testing found the bell/account wrappers shrinking under a topbar
  filter control at 390px, allowing the account chip to intercept the bell.
  `.topbar-right>.notif-wrap{flex:0 0 auto}` keeps both 44px controls separate;
  the notification panel opens normally on the affected request pages.

## Verification / boundaries

Static: changed Blade templates compile/PHP-parse in memory; changed JS passes
`node --check`; focused Pint test passes; `npm run build` passes (optional
`fontaine` warning only).

Read-only Chromium pass: 11 demo roles, 82 pages, all seven requested widths
(390/768/899/900/901/1024/1440), 23 pages with KPI rows, maximum six cards in a
row, 68 mobile + 68 desktop menu checks, no page errors. Every KPI card had an
info control; every visible chart retained its accessible table. A separate
320px spot check found no page overflow and confirmed the bell/account controls
remain separate on member and admin request pages. A focused mobile check set a
date filter, dismissed the panel by outside click, reopened it and confirmed the
value was retained. Analytics at 1440px rendered 9 charts, 9 accessible tables
and 22 info triggers across the tabbed panels.
Evidence: `/tmp/opencode/uim-metrics-popovers-ZjePHN/results.json` and
`/tmp/opencode/uim-metrics-popovers-ZjePHN/*.png`.

The check authenticated with existing demo accounts and blocked every
non-GET request except `/demo-login`; it performed no content-changing
submission. The opt-in audit is `tests/browser/metrics-popovers.mjs` (see
[QA commands](../agents/qa-and-commands.md)). Existing port 8000 only, normal auth/session writes and read-only UI.
No content submissions, seeds, migration/reset, database-backed PHPUnit, policies,
routes, controller changes, Git publication or deployment. B3/B4 stay separate.
