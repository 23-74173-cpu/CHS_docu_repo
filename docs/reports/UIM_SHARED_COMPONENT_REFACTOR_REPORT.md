# CHS SC · UIM Shared Component Refactor Report

System-wide component standardization and UI consistency refactor for the
authenticated Admin and Member workspaces. Public landing views
(`uim.blade.php`, `uim-alternative.blade.php`) are out of scope and untouched
by this pass.

## 1. Shared components created or reused

Created in `resources/views/components/ui/` (following the existing
`x-ui.img` / `x-ui.lazy-section` / `x-ui.skeleton` convention):

| Component | Purpose | Replaces |
|---|---|---|
| `x-ui.card` | Section card with optional kicker/title/subtitle/actions | Repeated `<div class="card">` + `card-header` markup |
| `x-ui.table-card` | Card + header + contained `.table-scroll` region | Repeated table-card markup on dashboard, analytics, members, administrators |
| `x-ui.filter-card` | Card container for search/filter forms | Repeated `<div class="card"><span class="filters-label">…` blocks across 6 listing pages |
| `x-ui.stat-grid` / `x-ui.stat` | KPI grid + individual stat card | Repeated `.stat-grid` / `.stat-tile` / `.analytics-kpis` markup |
| `x-ui.tabs` / `x-ui.tab` | Underline tab bar + tab item | Button-style tab links (`btn-primary`/`btn-quiet`) on member documents/requests |
| `x-ui.toolbar` | Single horizontal action-button group | Repeated `.actions` / `.form-actions` / `.filter-actions` divs |
| `x-ui.empty-state` | Dashed empty container | Repeated `.empty` blocks with inline styles |
| `x-ui.badge` | Status pill | Repeated `.badge` spans |

Reused without duplication (no copies made):

- `x-page-header` — now the single header spec (see §3).
- `x-modal` / `x-confirm-modal` — dialog shell already shared; left as is.
- `x-image-picker` — uploader already shared across CMS, committee, and
  profile flows; left as is.
- `x-avatar`, `x-icon`, `x-ui.lazy-section` — unchanged.

## 2. Duplicate code removed

- **Conflicting card CSS in `layouts/base.blade.php`.** Three competing
  systems existed: base `.card` (12px), the "dense operations desk" block
  (8px radii, mixed paddings), and a "quiet section rules" block that
  stripped borders/radius (`border:0`, `radius:0`, transparent backgrounds on
  analytics filters, KPI tiles, dashboard cards, CMS cards, committee-editor
  cards). The borderless overrides were replaced with one token-driven card
  spec; leftover 8px radii on stat tiles, pending tiles, empty states,
  duration panels, and modal form sections were unified to 12px.
- **`.card` vs `.section-card` split.** Both now consume the same
  `--card-bg` / `--card-border-color` / `--card-radius` / `--card-padding`
  tokens.
- **`.document-card` 4px radius** unified to the shared 12px radius.
- **Page-header `plain` variant.** `x-page-header` accepted `plain=true` to
  render titles outside any card on wide listing pages. The prop is still
  accepted for compatibility but no longer changes the wrapper: every title
  and subtitle renders inside the header card.
- **Repeated filter panels** on admin documents/requests/submissions/members
  and member documents/requests/submissions consolidated behind
  `x-ui.filter-card` (duplicate `filters-label` spans removed).
- **Repeated stat grids** on admin dashboard/analytics and member dashboard
  consolidated behind `x-ui.stat-grid` / `x-ui.stat`.
- **Button-style tabs** on member documents/requests replaced with the shared
  underline `x-ui.tabs` spec already used by CMS and committee editors.
- **Missing gaps inside tab panels.** `#cms-panels` / `#committee-editor-panels`
  sections holding several cards had no gap, so cards touched (0px). Both
  wrappers are now grids using the shared card gap.
- No role-specific component copies were merged: admin/member views share
  specs but keep their own authorization-gated content and routes.

## 3. Files modified

- `resources/views/layouts/base.blade.php` — tokens + unified card/spacing
  system + shared `ui-*` utilities; conflicting overrides replaced.
- `resources/views/components/page-header.blade.php` — single card spec.
- `resources/views/components/ui/card.blade.php` (new)
- `resources/views/components/ui/table-card.blade.php` (new)
- `resources/views/components/ui/filter-card.blade.php` (new)
- `resources/views/components/ui/stat-grid.blade.php` (new)
- `resources/views/components/ui/stat.blade.php` (new)
- `resources/views/components/ui/tabs.blade.php` (new)
- `resources/views/components/ui/tab.blade.php` (new)
- `resources/views/components/ui/toolbar.blade.php` (new)
- `resources/views/components/ui/empty-state.blade.php` (new)
- `resources/views/components/ui/badge.blade.php` (new)
- `resources/views/admin/analytics.blade.php` — reference implementation.
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/documents.blade.php`
- `resources/views/admin/requests.blade.php`
- `resources/views/admin/committee-requests.blade.php`
- `resources/views/admin/members.blade.php`
- `resources/views/admin/administrators.blade.php`
- `resources/views/admin/committees.blade.php`
- `resources/views/admin/committee-edit.blade.php` (stack gap)
- `resources/views/admin/content.blade.php` (stack gap)
- `resources/views/admin/committee-workflow-authorities.blade.php`
- `resources/views/member/dashboard.blade.php`
- `resources/views/member/documents.blade.php`
- `resources/views/member/requests.blade.php`
- `resources/views/member/committee-requests.blade.php`
- `resources/views/member/profile.blade.php`
- `resources/views/member/committee-request-form.blade.php` (stack gap)
- `resources/views/components/app-shell.blade.php` — pre-existing change,
  not part of this pass (member wrap widened to `container-wide` earlier).
- `tests/browser/system-wide-ui-review.mjs` — computed-style assertions
  (card radius, card spacing, overlap, table containment, stat radius) and
  extended screenshot index columns.
- Backend calculations untouched: `DashboardMetrics` still computes
  `average_decision_seconds` / `average_completion_seconds`; only the
  "Not enough data" placeholder columns were removed from the workload table.

## 4. CSS tokens established

In `:root` (`layouts/base.blade.php`), building on the existing palette,
type, and `--space-*` / `--gutter` scales (no new styling system):

| Token | Value | Use |
|---|---|---|
| `--card-radius` | `12px` | Every card, stat tile, filter panel, table container, empty state |
| `--card-bg` | `var(--surface)` | Card background |
| `--card-border-color` | `var(--line)` | Card border color |
| `--card-padding` | `1.5rem` (24px) | Card padding, desktop |
| `--card-padding-mobile` | `1rem` (16px) | Card padding ≤767px |
| `--card-gap` | `1.25rem` (20px) | Gap between cards, desktop |
| `--card-gap-mobile` | `1rem` (16px) | Gap between cards ≤767px |
| `--grid-gap` | `.75rem` (12px) | KPI/stat grids, internal grids |
| `--form-gap` | `.75rem` | Filter/action groups |
| `--page-gutter` | `clamp(16px→32px)` | Page horizontal padding |
| `--btn-min-height` | `2.75rem` (44px) | Button height |
| `--input-min-height` | `2.75rem` (44px) | Input height |
| `--table-cell-x` / `--table-cell-y` | `.75rem` / `.7rem` | Table spacing |

Workspace canvas: admin uses full width (`admin-wrap`, `max-width:none`);
member uses `container-wide` (80rem). Wide tables scroll inside their card
(`.table-scroll`, `overflow-x:auto`); the page never scrolls horizontally.
Single responsive breakpoint for cards: 767px padding/gap switch; sidebar
behavior unchanged (1024px rail/drawer contract preserved).

## 5. Account types and modules updated

Verified for Adviser, President, VP Internal, VP External, Legacy Admin,
CFIM, CHEAR, and CADS members. Only modules each account may access were
captured; authorized content and functionality differ per role by design.

| Module | Adviser / Legacy | President / VPs | CFIM / CHEAR / CADS |
|---|---|---|---|
| Dashboard | ✅ | ✅ | ✅ |
| Analytics | ✅ | ✅ | — (not authorized) |
| Documents | ✅ | — | ✅ owned + shared tabs |
| Requests | ✅ | — | ✅ incoming/outgoing/offers tabs |
| Submissions | ✅ | ✅ | ✅ + per-committee create forms |
| Site Content | ✅ | — | — |
| Committees | ✅ + editor | — | — |
| Members | ✅ | — | — |
| Administrator Access | ✅ | — | — |
| Workflow Authorities | ✅ Adviser only | — | — |
| Profile / Account | — | — | ✅ |

## 6. Before/after visual differences

- Analytics title/subtitle moved from outside any container into the shared
  page-header card; filters moved into a matching filter card.
- KPI metrics moved from a borderless strip into a titled card containing a
  consistent grid of bordered 12px stat cards.
- Pending Committee Requests / Documents by Committee, Requests Submitted /
  Request Distribution, Monthly Uploads / File Distribution now use the same
  `x-ui.table-card` / `x-ui.card` specs with identical radius, border,
  padding, and gaps.
- Workload and Service Levels table: Average Decision / Average Completion
  columns removed (placeholders only); 7 data columns remain fully contained
  in the card with internal horizontal scroll on narrow screens.
- Member dashboard greeting moved into the shared page-header card;
  section cards, stat grid, quick actions, roster, and activity share the
  admin card/toolbar/empty-state specs.
- Member Documents/Requests tabs changed from filled-button style to the
  shared underline tab bar.
- CMS publish toolbar is now a card matching filter cards; CMS/committee
  tab panels no longer let adjacent cards touch.

## 7. Playwright results

Suite: `tests/browser/system-wide-ui-review.mjs` against the isolated
`chs_uim_test` database with fictional UAT fixtures only. Viewports: 1440px
desktop, 768px tablet, 375px mobile. Full-page screenshots for every
authorized page and tab state; viewport screenshots for profile menus and
available upload / document-detail / new-request modals.

- **1407 checks passed, 0 failed — ALL SYSTEM-WIDE UI REVIEW CHECKS PASSED.**
- 405 screenshots in `artifacts/ui-ux-review/` (filenames encode
  account–viewport–route–state), manifest in
  `artifacts/ui-ux-review/screenshot-index.md`, archive at
  `artifacts/ui-ux-review.zip` (405 PNGs).
- Per-page computed-style assertions: HTTP 200, no horizontal overflow, no
  console/runtime errors, card containers present, uniform 12px card radius,
  ≥12px vertical card spacing (measured 20px desktop / 16px mobile),
  no overlapping cards, tables contained, uniform stat-card radius.
- Two genuine defects were found and fixed during the pass: an 8px stat-tile
  radius leftover on the admin dashboard, and 0px gaps between cards inside
  CMS/committee-editor tab panels.

## 8. Remaining issues

- `tests/browser/layout-audit.mjs` still visits `/admin/documents` as an
  executive account and then expects the mobile sidebar toggle on the
  resulting 403 page — a pre-existing test-harness assumption, not a UI
  regression from this pass. The system-wide review matrix visits only
  authorized routes and passes independently.
- `tests/browser/portal-nav-smoke.mjs` navigates to
  `/admin/committees/cfim/edit`, but the registered route is
  `/admin/committees/{id}` (edit), so the step times out on a 404 page
  waiting for `#name`. The file is unmodified by this pass (stale since the
  route change); the actual edit page at `/admin/committees/cfim` renders
  HTTP 200 with no errors in the system-wide run, and no navigation JS was
  touched here.
- Screenshot fixtures are intentionally minimal (one fictional document, a
  handful of requests), so production-volume tables and large-file upload
  states are not represented in the artifacts.
- `design-prototypes/` and `mockups/` untracked directories predate this
  pass and were left untouched.
