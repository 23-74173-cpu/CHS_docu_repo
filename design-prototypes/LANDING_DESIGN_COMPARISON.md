# CHS SC · UIM — Landing Design Comparison

> Prototype-only exercise. No Blade templates, application CSS/JS, controllers,
> routes, models, migrations, permissions, or data were modified. All prototype
> people, files, and figures are fictional (no names were taken from the landing
> page's fallback directory records). Screenshots in `screenshots/` are actual
> Playwright renders (`fullPage: true`) of the two prototype files and of the
> live landing page served locally via `php artisan serve`.

Files under review:

- `design-prototypes/landing-inspired-01.html` — Editorial Institutional
- `design-prototypes/landing-inspired-02.html` — Refined Operational Workspace
- Existing landing page — `resources/views/uim-alternative.blade.php` (reference)
- Existing Admin/Member UI — `layouts/admin.blade.php`, `layouts/member.blade.php`,
  `components/app-shell.blade.php`, section templates

## 1. Landing-page design language (extracted, not guessed)

Verbatim tokens from `uim-alternative.blade.php:31-51`:

| Token | Value | Used for |
|---|---|---|
| `--paper` | `#F7F3EB` | Page background |
| `--paper-2` | `#EFE8D7` | Head cards, request strips, hovers |
| `--ink` | `#17211D` | Text, 2px section rules |
| `--ink-soft` | `#4C5752` | Secondary text, kickers |
| `--line` / `--line-soft` | `#D9D0BC` / `#E4DCC9` | Hairline borders |
| `--pine` / `--pine-hover` / `--pine-deep` | `#1E4E3C` / `#163A2D` / `#121F1A` | Primary actions, card top-bars, bands |
| `--lime` / `--lime-deep` | `#B9C92A` / `#8FA01B` | Kicker squares, drawer underline, focus accents |
| Card surface | `#FFFDF7` | Leader/directory cards |
| `--radius` | `4px` | Base (buttons 3px, panels 6px, portraits 8px) |
| Display / body | Poppins 400–700 / Onest 400–600 | Headings / everything else |

Signature patterns carried into both prototypes: the uppercase kicker with a
lime square bullet; cards with a 2–3px pine top border; `request-strip` blocks
with a 4px pine left border; hairline roster rows with underline-on-hover
`Open →` link actions; hero-meta style stats (large numeral, small label);
the pine `contact-band`; the compact single-bar footer; one 1024px breakpoint;
drawer navigation sliding from the right with large Poppins links. Both
prototypes load the **actual font assets** (Poppins 400/500/600 static +
Onest variable, downloaded from Google Fonts into `design-prototypes/fonts/`
and declared via local `@font-face`), so headings and body match the landing
page even offline. No new font families were introduced anywhere.

## 2. What each alternative is

**Alternative 01 — Editorial Institutional.** The landing page extended inward:
utility bar + sticky header, a structured left sidebar styled as an editorial
index (2px ink top rule, kicker group labels, hairline rows, pine active bar),
page titles as section-head cards (kicker + Poppins H1 + standfirst + scope
line), content in pine-topped cards, request strips for calls to action, pine
attention bands for pending work, hairline tables, and modal-first detail
reading (request/submission/file/member/CMS dialogs). Statuses use square
markers in landing hues instead of pills.

**Alternative 02 — Refined Operational Workspace.** Same tokens and type, but a
productivity composition: slim single-line top bar, narrow dense rail (12.5rem)
with count chips, toolbar-first cards (segmented tabs + search + filters in one
row), dense sticky-header tables, and **inline-expandable rows** — submission,
request, file, and CMS detail opens inside the table instead of a modal
(modals are reserved for forms). Dashboards use a dark pine briefing band plus
KPI tiles. Statuses use the same square-marker language as 01.

## 3. Role coverage (verified against `app/` policies, not assumed)

| Module | Adviser (Super Admin) | Legacy Admin | President / VP Int / VP Ext | CFIM / CHEAR / CADS Member |
|---|---|---|---|---|
| Dashboard | Full | Full | Executive metrics | Committee home |
| Analytics | Full | Full | **Redacted** (pending queue + recent activity hidden, per `AnalyticsController`) | — |
| Documents | Full register + restricted | Full register + restricted | — (dashboard "Authorized Files" list only; index route 403s) | Committee + shared |
| Requests | Full + override | Full, no override | — (index route 403s) | Incoming / outgoing / offers |
| Submissions | Full + claim/review/decide/override/reassign | Full, **no override/reassign** (super-only policies) | Assigned/created/decided only; comment + complete; **no claim/review** (`startReview` is member-only) | Committee-scoped; review/approve only for eligible Project Head / Facilitating Officer |
| Site Content | Draft/preview/publish | Yes (`manage` covers legacy) | — | — |
| Committees | Edit | Edit | — | Via committee workspace |
| Members | CRUD | CRUD (`manageMembers` covers legacy) | — | — |
| Administrator Access | Scope table | Scope table | — | — |
| Workflow Authorities | Map (super-only) | — (super-only service) | — | — |
| Committee Workspace | — | — | — | Queue + files + roster |
| Profile | Yes | Yes | Yes | Yes |

Notes: the three executive positions have **identical route access** (no
`admin_position`-specific checks exist in code); their queues differ only by
assignment, which the prototypes state. Legacy Admin is included as the 8th
role. "Authorized Files" is intentionally not called "Documents" for
executives, since the register page is not theirs.

## 4. Dimension-by-dimension evaluation

### Brand consistency (with the landing page)

- **Alt-01: strongest.** Utility bar, sticky header, kickers, pine-topped
  cards, request strips, pine band, hairline tables, footer bar, right-side
  Poppins drawer — every signature pattern appears. Viewed without the logo,
  the type + paper + pine + lime-square combination still reads as the same
  product.
- **Alt-02: strong, quieter.** Identical tokens, kickers, bands, and footer,
  but compact spacing and segmented controls dilute the editorial voice
  slightly; it reads as "the same brand's power tool" rather than "the landing
  page continued." Still unmistakably UIM without the logo.
- **Existing Admin/Member UI:** shares the pine/paper direction and the 1024px
  breakpoint but predates several landing patterns (no kickers, tiled stats
  instead of hero-meta numerals, pill badges instead of marker statuses).

### Typography consistency

- Both alternatives use Poppins for all headings/nav/drawer links and Onest
  for body/labels/tables — the exact landing pairing, from the actual files.
  Kicker style (`.68–.78rem`, 600, uppercase, `.13–.14em` tracking, lime
  square) is reproduced in both. Alt-01 sets larger editorial headings
  (page H1 up to 2.5rem, mirroring section H2); Alt-02 caps titles at ~1.7rem
  for density. The existing workspace UI uses the same families where it loads
  them, but with less consistent heading scales across templates.

### Visual hierarchy

- **Landing page:** hero thesis → hairline sections → 2px ink committee rules.
- **Alt-01** mirrors this best: section-head title cards, kicker-led content
  cards, pine attention band as the single loud element per page. Calmest
  first-run reading of the three workspace options.
- **Alt-02** leads with the briefing band + KPI strip, then dense tables; the
  hierarchy is operational (what needs me → the queues), which rewards repeat
  users but orients newcomers more slowly.
- **Existing UI:** comparable card hierarchy to Alt-01 in places, but stat
  tiles and mixed radii flatten some pages (notably analytics).

### Navigation

- **Alt-01:** full editorial sidebar (15rem) + right-side mobile drawer with
  large Poppins links — closest to the landing's own drawer behavior, plus a
  persistent role switcher in the header.
- **Alt-02:** slim rail with count chips (every queue shows its depth at a
  glance) + the same drawer pattern on mobile. Fastest to scan; the rail's
  five jobs make it the busiest chrome.
- **Existing UI:** grouped sidebar with badges; proven, but executives see
  links to pages that 403 for them — both prototypes fix this by scoping nav
  to verified access.

### Information density

- **Alt-02 highest** (~30–40% more rows per viewport: sticky heads, compact
  rows, inline expansion keeps list + detail on one screen). Best for
  submission triage and access queues.
- **Alt-01 medium**, close to today's pagination rhythm (12/15 rows) with
  airier cards; long-form bodies (submission text, CMS copy) read best here.
- **Existing UI** sits between them.

### Card design

- Both alternatives: uniform card (`#FFFDF7`, 1px line, 2px pine top, 4px
  radius, consistent padding scale and gaps), titles/filters/stats/tables all
  inside cards, no nested-card stacks. Alt-01 uses larger padding and strips;
  Alt-02 uses tighter padding with toolbar cards and inline detail rows.
  Landing's own larger radii (panel 6px, portrait 8px) are reserved for
  dialogs and avatars in both. The existing UI mixes card/section-card/tile
  radii across templates — the least consistent of the four.

### Responsive behavior (verified in screenshots at 375/768/1440, plus 1920

for the landing page)

- Both alternatives: drawer nav below 1024px (same token as the landing
  page), full-width filter stacks and buttons at ≤639px, tables scroll inside
  `.tablewrap`, zero horizontal overflow detected programmatically across 8
  roles × 3 sections × 2 files, and confirmed visually in the 375px shots.
- Alt-02's expandable rows stack their detail grids to one column on phones;
  its rail is fully hidden behind the hamburger (one tap further than Alt-01's
  always-visible header switcher, which collapses to a compact select).
- The landing page's own 375px shot confirms the reference behavior both
  prototypes track (stacked CTAs, column utility bar).

### Accessibility

- Both: real controls, labelled inputs, `aria-selected` tabs, `aria-modal`
  dialogs, Esc handling, visible pine focus rings, `prefers-reduced-motion`
  support, status as color + text. Alt-01's targets (~44px buttons, larger
  link rows) are closer to the 44px convention than Alt-02's compact rows
  (~35–40px); Alt-02 compensates with full-row click targets on submissions.
  Neither prototype traps dialog focus (fine for prototypes; required if
  adopted). The landing page and existing UI share the same focus/reduced-
  motion foundations.

### Ease of implementation using Laravel Blade

- **Alt-01: lower effort.** It maps onto existing pieces (`app-shell`-style
  layout, page-header, filter grids, scrollable tables, modal + toast
  components) as a token/layout pass; the main new work is the kicker/title-
  card header and the pine band.
- **Alt-02: higher effort.** The slim rail with live counts, segmented
  toolbars, sticky table heads, and inline-expandable rows (selection state,
  deep-linkable expansion, stacked mobile detail) need new Blade components
  and query-string support in controllers — a new layout system, not a
  restyle.
- Both reuse the verified permission map above, so no authorization changes
  are needed either way. Keeping the current UI costs nothing and already
  handles async filters, fragments, skeletons, and lazy sections that neither
  prototype reimplements.

## 5. How each alternative carries the landing language inward

- **Alt-01** answers "the landing page naturally extends into a management
  workspace": same header rhythm, same section heads, same cards/strips/bands,
  same drawer — a member moving from the public directory to their workspace
  meets the same visual grammar, only denser. Choose it if continuity and
  institutional calm matter most.
- **Alt-02** answers "the same brand, tuned for daily operations": identical
  colors, fonts, kickers, and bands, but the layout budget goes to queues,
  counts, and inline decisions. Choose it if officers triage high submission
  and request volumes and every scroll counts.

No winner is declared here — adopt Alternative 01, Alternative 02, or keep
the existing design at your call. Either implementation should start from the
role matrix in §3, which was verified against the current policies and
controllers. The application itself remains unchanged.
