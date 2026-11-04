# V26 visual fidelity correction

4 November 2026. Supersedes the earlier V26-inspired-only checkpoint, not the
Documents exclusion. **Documents remains untouched by this correction.**

## Why the earlier pass was insufficient

Graphify query/path inspection identified the shared component files, but found
no directed path from `stat-grid.blade.php` to `base.blade.php`. The code-only
graph does not fully model Blade component tags or CSS cascade relationships.
Source inspection and Chromium comparison established the actual chain:

1. Admin/member pages render `x-ui.stat-grid` / `x-ui.stat-card`, the three
   request card partials, and `x-ui.connected` / `x-ui.tabs` / `x-ui.tab`.
2. `public/css/ui.css` loads **before** a large inline stylesheet in
   `resources/views/layouts/base.blade.php`. That stylesheet retains old metric,
   request, tab and dense-admin composition rules.
3. Earlier refinements mostly changed surfaces and borders, not component anatomy.
   KPIs still had small icons and a different number/label arrangement; request
   cards retained enlarged Design 2 typography; tabs lacked V26 top accents.
4. `public/css/v26.css` now loads **after** the inline styles and uses explicit
   portal selectors. The link is filemtime-versioned so a changed file gets a new
   URL. Documents/folders routes do not include this stylesheet.

No graph rebuild, dependency installation or framework replacement was performed.

## Explicit design approval

The user selected **Match V26** when asked about the conflict between the
prototype's wrapping/visible-icon KPIs and the previous non-wrapping/hidden-icon
contract. The guides and existing visual regression expectations now enforce
connected responsive groups, two columns on narrow dashboards and single-column
phone Analytics groups. Metric help, real counts and authorized links remain.

## Changes

| Files | Correction |
| --- | --- |
| `public/css/v26.css` | Final portal-only fidelity layer: reference font stack/type scale, spacing, white panels, header symbols/subtitles, connected KPI anatomy, colored docked tabs, compact request typography/metadata, view toggles, filter/sort panels, tables, profiles and dialog sizing |
| `resources/views/layouts/base.blade.php` | Load versioned V26 CSS after legacy inline rules, excluding Documents/folders |
| `resources/views/components/page-header.blade.php` | Reference symbol + title/subtitle, help on the same row; Documents markup branch is retained |
| `resources/views/admin/dashboard.blade.php` | Reference title/eyebrow/section kickers, icon choices, workload/activity columns, connected workload summary derived from existing values |
| `resources/views/components/ui/{stat-grid,stat-card}.blade.php` | Clarify shared anatomy/contract; existing data, links and per-card help stay |
| `resources/views/components/ui/filter-card.blade.php` | Reference horizontal Lucide sliders and Reset/Apply footer; real forms and sort slot retained |
| `public/js/pages/{filter-toggle,dashboard-workload}.js` | Reference bounded panel height; Apply invokes existing GET/async form submission without changing its scope |
| `resources/views/components/icon.blade.php` | Add horizontal-sliders SVG key; existing Documents sliders are not changed |
| `resources/views/admin/members.blade.php`, `components/member-assignment-list.blade.php` | Separate Committee/Role columns through the same assignment component; retain extra-assignment disclosure, email and authorized editing; Add member lives in list toolbar |
| `resources/views/admin/committees.blade.php` | Compact mobile summary/details dialog via existing modal runtime and edit route; status/provisional warnings remain visible; no persistence changes |
| `resources/views/member/profile.blade.php` | Restore prototype identity summary for both member/admin presentation; editable member/read-only admin boundaries unchanged |
| `tests/browser/v26-visual-parity.mjs` | Reproducible reference-vs-application computed-style and interaction checks, explicit local demo-session approval flag, no reset/seed or content-changing submits |
| `tests/browser/v26-source-contracts.test.mjs` | Ten source contracts, including late stylesheet ordering, cache versioning, Documents exclusion and new responsive presentation |
| `tests/browser/metrics-popovers.mjs` | Update only KPI layout/icon assertions to enforce the explicitly approved V26 layout; help, focus, accessible tables and all other assertions retained |

The three request partials and shared tabs are restyled at their actual shared
selectors, not replaced with mock content. The original native/async filter owners
and existing modal focus/stack/scroll-lock engine remain authoritative.

## Verification

- `UIM_V26_BROWSER_APPROVED=1 node tests/browser/v26-visual-parity.mjs`:
  **434 selected computed-style properties matched; 0 mismatches, 0 page errors.**
  Seven widths: **390, 768, 899, 900, 901, 1024, 1440px**.
  Reference/application title fonts, KPI group/value/icon geometry, active tab
  styling, request outlines/header/title, and filter panel/label/control styling
  were compared. Also checked KPI row counts, analytics panel exclusivity, all
  five analytics tabs, request card/table exclusivity, filter bounds/Escape/focus,
  no page overflow, no below-heading filter trigger and no FAB.
- `node /tmp/opencode/v26-remaining-review.cjs`: **126 read-only role/route/width
  checks**, no page errors. Adviser: dashboard, analytics, members, roster,
  administrator access, committees, site content, profile, committee requests,
  document requests, legacy requests and notifications. CFIM Member: dashboard,
  profile, My Requests, committee/document requests and notifications. All seven
  widths; no Documents navigation. Checked help/filter opening/closing and bounds;
  CMS tabs, member-creation cancellation, logout cancellation, mobile committee
  details/Edit destination and focus restoration. Filter Apply preserved its real
  status query; sort remained inside the single navbar panel.
- `node --test tests/browser/v26-source-contracts.test.mjs`: **10 pass, 0 fail**
  at the final source-contract checkpoint.
- `php /tmp/opencode/v26-blade-check.php`: **11 changed Blade sources** compiled
  in memory and PHP-parsed successfully. No view-cache command or rendering.
- `vendor/bin/pint --test resources/views/layouts/base.blade.php resources/views/components/page-header.blade.php resources/views/components/ui/filter-card.blade.php resources/views/admin/dashboard.blade.php resources/views/components/icon.blade.php resources/views/admin/members.blade.php resources/views/admin/committees.blade.php resources/views/member/profile.blade.php resources/views/components/member-assignment-list.blade.php resources/views/components/ui/stat-grid.blade.php resources/views/components/ui/stat-card.blade.php`:
  passed at scoped checkpoint; no broad formatting of unrelated dirty work.
- `node --check public/js/pages/filter-toggle.js`,
  `node --check public/js/pages/dashboard-workload.js`,
  `node --check tests/browser/metrics-popovers.mjs`: syntax checks passed.
- `git diff --check`: passed at checkpoint.
- `npm run build`: passed, existing optional `fontaine` warning only.

Initial checks correctly failed on the old one-row KPI design. Iterations exposed
a tablet icon-size mismatch and a specificity conflict in nested KPI groups; both
were corrected, not hidden by loosening comparison tolerances. An inline Blade
`@endif` in the new committee details initially failed PHP parsing/returned 500;
rewriting the directive on separate lines passed compilation and the fresh 126-check
browser run. Reference filter-harness selectors were corrected for the prototype's
actual controls (analytics has checkboxes, not a committee select).

Final evidence is private/local/ephemeral:
`/tmp/opencode/v26-parity-kahqPK/report.json` with paired reference/application
screenshots; broader captures/report at `/tmp/opencode/v26-review-UDJ6Xb/`.
The earlier baseline is `/tmp/opencode/v26-parity-baseline.json` and
`/tmp/opencode/v26-{ref,app-before}-*.png`. Do not commit existing local records
or session artifacts in screenshots.

## Boundaries and deliberate differences

- The measured component properties match; this is **not a claim that every pixel
  on every page is identical**. Real text, record counts, committee identities,
  user photos, permissions and workflow-specific controls legitimately differ.
- Keep **44px interaction targets**, the **1024px application navigation boundary**
  and stable scrollbar gutter even where the prototype uses smaller actions or a
  1000px sidebar breakpoint. These can change spacing/line breaks slightly.
- Per-metric help remains keyboard/touch-accessible; it is visually quiet on pointer
  devices rather than discarded to imitate the prototype's missing explanations.
- Real search stays in the navbar, separately from filters. Existing view toggles,
  reporting periods and audit grouping remain available. Mock counts, users,
  prototype notices, duplicate below-title filter triggers and Quick Actions are
  not copied.
- Analytics retains real single-committee filtering; no fake multi-select backend.
  Members retains existing committee/position filters, not an invented status query.
- Documents remains excluded from both the late stylesheet and this correction.
  No Documents source/runtime/style rework was made in this pass.
- Existing assignment-removal/password-enforcement issues are not solved by this
  presentation change. No policy/controller/route/schema or write validation changed.
- Guarded database-backed PHPUnit, persistence/write-side workflows, physical touch
  devices, full screen-reader/zoom/forced-colors acceptance and other browser engines
  remain unverified. The broader legacy metrics harness was syntax-checked, not run.
- No database reset, migrations, seeds, content-changing submits, dependency install,
  commit, push, deployment or remote CI operation. Client visual sign-off is separate.
