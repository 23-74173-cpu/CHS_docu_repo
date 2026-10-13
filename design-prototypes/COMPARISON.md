# CHS SC · UIM — Design Comparison

> Prototype-only exercise. No existing Blade templates, CSS, JS, routes, controllers,
> models, migrations, or auth logic were modified. All prototype people, files, and
> numbers are fictional. Per request, no browser screenshots were captured; this
> evaluation is based on direct inspection of `alternative-01.html`,
> `alternative-02.html`, and the current Blade layouts. Both prototype files were
> smoke-rendered headlessly (page load, no JS errors) before the screenshot step
> was waived.

Files under review:

- `design-prototypes/alternative-01.html` — Modern Institutional
- `design-prototypes/alternative-02.html` — Minimal Productivity Workspace
- Current UI — `resources/views/layouts/admin.blade.php`,
  `resources/views/layouts/member.blade.php`,
  `resources/views/components/app-shell.blade.php`, `public/css/ui.css`,
  plus the admin/member section templates

## 1. What each option is

### Current UI

Sidebar shell (`x-app-shell`) shared by both portals, single 1024px breakpoint,
fluid clamp() type scale, pine accent (`--pine`), paper tones. Admin nav groups:
Workspace (Dashboard, Analytics, Documents, Requests, Submissions), Publishing
(Site Content, Committees), People (Members, Administrator Access, plus Workflow
Authorities for Super Admin only). Member nav: Workspace (Dashboard, Documents,
Requests, Submissions) + Account (Profile, View public site), with a committee
context switcher for multi-assignment members. Components already exist for
page headers, stat grids, filter grids, scrollable tables, tabs, modals, and
toasts. Requests (document-access: incoming/outgoing/offers) and Submissions
(operational pipeline: Project Head review → destination-committee Facilitating
Officer final approval) are separate modules, matching the backend.

### Alternative 01 — Modern Institutional

Top pine-deep bar (brand, role switcher, user chip) + sticky left sidebar
(15.5rem, grouped nav with request-count badge). Cream background (`#f5f1e6`),
Georgia serif display headings, 14px card radius, soft shadow. Dashboard uses
stat tiles + pending-work tiles + workload table + activity. Details and forms
open in modals; lists use tab bars and filter grids. Hash routing (`#/documents`)
with `?role=`, `?tab=`, `?modal=` deep links.

### Alternative 02 — Minimal Productivity Workspace

Sidebar-first console (16.5rem): workspace identity header, workspace search,
nav with count badges, role switcher, and user card all in the rail — plus a
slim sticky context bar (breadcrumb + section actions) up top. White surfaces,
system sans at ~13–14px, 8px radius, hairline borders. Requests and Submissions
use **list-detail split panes** (select an item on the left, read/act on the
right) instead of modal-first reading; modals are reserved for forms. Segmented
tab controls and a compact toolbar replace the filter-grid cards.

## 2. Role and module coverage (both prototypes)

| Capability | Adviser (Super Admin) | President / VP Int / VP Ext | CFIM / CHEAR / CADS Member |
|---|---|---|---|
| Dashboard | Full ops overview | Scoped executive overview | Committee greeting + queue + files + roster |
| Analytics | Yes | No | No |
| Documents | Full register + restricted | Scoped | Committee + shared |
| Requests | Full queues | Scoped queues | Incoming / outgoing / offers |
| Submissions | Full pipeline | Council-wide pipeline | Committee pipeline + workspace |
| Site Content | Draft / preview / publish | No | No |
| Committees | Edit | Read-only cards | Via committee workspace |
| Members | CRUD directory | No | No |
| Administrator Access | Scope table | No | No |
| Workflow Authorities | Review/approval map | No | No |
| Committee Workspace | — | — | Queue + files + roster |
| Profile | Account + security | Account + security | Account + security |

This matches the real permission shape: Executive Admins deliberately get **no**
Analytics, Site Content, Members, Administrator Access, or Workflow Authorities,
and the prototypes state that in the "Viewing as" line. No new permissions or
functionality were invented; all demo buttons show a "not saved" toast.

## 3. Dimension-by-dimension evaluation

### Visual hierarchy

- **Current:** one container per concern, section kickers, stat tiles for totals.
  Hierarchy is carried mostly by type size; dense pages (analytics, submissions)
  can feel flat because cards share one radius/weight.
- **Alt-01:** strongest typographic hierarchy of the three — serif H1/H2, kicker
  labels, stat tiles with large numerals, pending tiles as a second level. The
  title card (title + scope line + actions) gives every section the same entry
  point. Risk: the serif + cream styling reads "official document," which suits
  admin publishing but slightly formalizes everyday member tasks.
- **Alt-02:** hierarchy is structural rather than typographic — context bar,
  toolbar, list-detail panes. Scannable for heavy users, but section titles are
  small (1.15rem) and the page can read as "all content, equal weight" on first
  visit. Best of the three for repeated daily triage; weakest for first-run
  orientation.

### Readability

- **Current:** fluid body type with 1.5 line-height; comfortable paragraphs.
- **Alt-01:** same body scale with serif headings; long-form content (submission
  bodies, CMS copy) reads well. Table density is moderate (0.87rem, generous
  padding).
- **Alt-02:** densest (0.79rem tables, mono sub-lines for IDs/filenames). Great
  for scanning queues; long prose is slightly less comfortable. Truncation is
  used in the context bar, which could hide long submission subjects on narrow
  screens (full text remains in the detail pane).

### Navigation clarity

- **Current:** grouped sidebar with section labels + badges; proven pattern.
- **Alt-01:** same mental model (grouped sidebar + badges), plus the role
  switcher and identity are always visible in the top bar — clearer during role
  comparison. Mobile uses an off-canvas drawer shared with the current pattern.
- **Alt-02:** most navigation per pixel — search, counts, role, and user live in
  the rail; the breadcrumb + contextual actions answer "where am I, what can I
  do" on every screen. Trade-off: the rail carries five jobs, so it is the
  tallest and busiest of the three; on mobile it is fully hidden behind the
  hamburger, one tap further than Alt-01's top-bar switcher.

### Card consistency

- **Current:** cards + section-cards + stat-tiles coexist with slightly different
  radii/padding across templates.
- **Alt-01:** most consistent — every section and every page title lives in a
  uniform 14px card with identical padding scale and spacing rhythm.
- **Alt-02:** consistent at 8px with hairlines, but intentionally mixes three
  container types (cards, list panes, detail panes). Consistent within its own
  system, less uniform than Alt-01 by design.

### Information density

- **Current:** medium; tables paginate at 10–15 rows with comfortable padding.
- **Alt-01:** medium; comparable row counts per viewport to today, slightly
  airier due to card padding. Dashboard shows fewer items above the fold than
  Alt-02.
- **Alt-02:** highest — roughly 30–40% more rows visible per viewport (compact
  rows, split panes keep list + detail on one screen). The best fit for
  high-volume triage (submission queues, access requests); the least forgiving
  for low-literacy or large-text users.

### Responsive behavior (from code inspection — no screenshots taken)

- **Current:** single 1024px breakpoint; tables scroll horizontally inside
  `.table-scroll`; phone rules stack filter grids and widen buttons.
- **Alt-01:** breakpoints at 1100px (grids 5→3 col), 1023px (drawer nav), 700px
  (filters full-width, stats 2-col, tables keep `min-width` + scroll). Overflow
  guards (`overflow-x:clip`, `min-width:0`, `overflow-wrap:anywhere`) mirror the
  current safeguards.
- **Alt-02:** breakpoints at 1150px, 1023px (drawer nav + scrim), 860px (split
  panes stack list-over-detail, grids collapse). Same overflow-guard approach.
  Watch item: the fixed `minmax(17rem,22rem)` list pane could squeeze the detail
  pane at ~1024–1150px widths; the 860px stacking rule resolves it below that.
- Neither prototype showed JS errors on headless load; layout verification
  beyond code reading was explicitly waived.

### Accessibility

- **Both prototypes:** real buttons/selects, labelled controls, `aria-selected`
  tabs, `aria-modal` dialogs, Esc-to-close, visible focus rings, and a
  `prefers-reduced-motion` rule (full in Alt-01; transitions-only in Alt-02).
- **Gaps to note:** Alt-02's control targets (~37px) are smaller than the 44px
  convention Alt-01 (~42px) and the current UI aim for; neither prototype traps
  dialog focus (focus moves to the dialog close button but Tab can leave the
  dialog — acceptable for a prototype, required work if adopted). Status is
  color + text in all three, which is good practice.
- **Current:** has the advantage of server-rendered landmarks, skip-friendly
  Blade structure, and tested zoom behavior via rem-based tokens.

### Ease of implementation in Laravel Blade

- **Alt-01: lowest effort.** It maps almost 1:1 onto existing pieces —
  `x-app-shell` + `x-page-header`, `.stat-grid`, `.filter-grid`,
  `.table-scroll`, `x-modal`, `x-toast`. Mostly a token/padding pass plus the
  role-aware title card.
- **Alt-02: highest effort.** The context bar, segmented tabs, count badges,
  and especially the list-detail split panes (selection state, deep-linkable
  selection, stacked mobile behavior) need new Blade components and controller
  query-string support. Estimates aside, it is a new layout system, not a
  restyle.
- **Current: zero effort**, plus it already handles async filters, fragments,
  skeletons, and lazy sections that neither prototype reimplements.

### Suitability for Admin vs Member workflows

- **Admin publishing (Site Content, Committees, Members, Access):** Alt-01's
  roomy tables and explicit action rows fit editing/admin review best. Alt-02
  handles the Members directory well but its density adds little to
  draft-and-publish flows.
- **Queue triage (Requests, Submissions):** Alt-02's split panes are the
  fastest for deciding item after item; Alt-01's modal-per-item is calmer but
  slower for bulk review. Current UI sits between them.
- **Member daily use:** Alt-01's greeting + responsibility cards are the most
  welcoming; Alt-02's "Today" view is the most efficient once learned. Either
  serves the committee workspace (queue + files + roster) adequately.

## 4. Summary matrix

| Dimension | Current UI | Alt-01 Institutional | Alt-02 Productivity |
|---|---|---|---|
| Hierarchy | Type-led, can flatten | Strongest, editorial | Structural, flat titles |
| Readability | Comfortable | Best for prose | Best for scanning |
| Navigation | Proven grouped rail | Same + visible role | Densest, busiest rail |
| Card consistency | Mixed radii | Most uniform | Systematic but mixed types |
| Density | Medium | Medium-airy | Highest |
| Responsive | Single breakpoint, tested | 3 breakpoints (unverified visually) | 3 breakpoints, pane stacking (unverified visually) |
| Accessibility | Best (tested tokens) | Good, larger targets | Good, smaller targets |
| Blade effort | None | Low (restyle) | High (new system) |
| Admin publishing fit | Good | Best | Adequate |
| Queue triage fit | Good | Calmer, slower | Fastest |
| Member daily fit | Good | Most welcoming | Most efficient when learned |

No winner is declared here — that decision is yours: adopt Alternative 01,
Alternative 02, or keep the existing design. If you choose a direction, the
natural next step is a scoped Blade implementation plan for that alternative
only; until then, the application remains untouched.
