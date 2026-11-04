# V26 UI adoption — scoped implementation report

4 November 2026. Existing dirty work was preserved and extended in place.
This is UI verification, not backend security acceptance or release approval.
Prototype/source mapping: [v26-findings.md](v26-findings.md).

**Current visual checkpoint:** [V26 fidelity correction](v26-visual-fidelity-report.md)
supersedes this earlier inspired-only implementation. The user explicitly approved
responsive connected KPIs with visible mobile icons. The prior one-row exceptions
and initial visual descriptions below are historical, not the current target.

## Superseding scope correction — Documents deferred

The user subsequently requested reversal of this task's Documents changes.
Documents options are restored to the original explorer toolbar, the task's
`document-filter.js` additions and shell mounting hooks are removed, and original
tile/menu styling is restored. V26 shared chrome, palette and dialog styles now
apply only to the portal shell, excluding Documents. Pre-existing dirty Documents
work is preserved. The Documents rows/change descriptions/browser evidence below
describe the earlier checkpoint, **not the current Documents implementation**.
No other V26 page changes were reverted. No database operations were performed.

## Task-specific changes

The worktree diff includes prior work; do not attribute its entire contents to V26.

| File | V26 change |
| --- | --- |
| `public/css/ui.css` | Border/divider tokens, white surfaces/green accents, header/help alignment, rounded controls, bounded navbar panels, responsive search, request/KPI surfaces, access disclosures, dialog polish and hover/focus/touch file actions |
| `resources/views/layouts/base.blade.php` | Portal-only palette consumes V26 tokens; white folder/file tiles replace transparent grid tiles; public/login palette unchanged |
| `resources/views/components/app-shell.blade.php` | Remove Quick Actions mount; retain workspace association when mounting the original Documents options in navbar |
| `resources/views/components/topbar.blade.php` | Explicit logo wrapper: desktop text-only brand, mobile logo + text |
| `resources/views/components/page-header.blade.php` | Flexible title-copy region keeps title/help aligned; actions can wrap independently |
| `resources/views/components/ui/filter-card.blade.php` | Shared panel heading and explicit accessible close control |
| `public/js/pages/filter-toggle.js` | Viewport-clamped positioning, bounded height, collapsed-panel inert state, close/focus return and resize handling |
| `resources/views/admin/dashboard.blade.php` | Dashboard title, close control, labelled hidden-committee count inside its existing single panel |
| `public/js/pages/dashboard-workload.js` | Bounded anchored panel; close/focus and resize behavior; labelled count; existing reporting/committee logic retained |
| `resources/views/admin/members.blade.php` | Move supported position filter/counts from below-heading chips into navbar form; keep committee/search and creation/editing |
| `resources/views/admin/administrators.blade.php` | Native keyboard-operable Details disclosure around unchanged scope/position form; session-revocation consequence visible |
| `resources/views/documents/_folder-browser.blade.php` | Mount original options menu in navbar, not a cloned panel; explicit close; existing real sort/icon-size/filter fields retained |
| `public/js/pages/document-filter.js` | Keep workspace/form association across navbar move; sorting, async filters, search, refresh, history and icon sizing retain their existing owner |
| `tests/browser/v26-source-contracts.test.mjs` | Six database-free source-contract tests for exclusions, filters, Documents association, member positions, access disclosure and notification tabs |
| `docs/agents/frontend.md`, `docs/FRONTEND-CONVENTIONS.md` | Record navbar Documents ownership and excluded launcher; prior unrelated documentation retained |
| `docs/v26-{task-plan,findings,progress}.md`, this report | Mapping, batch record, checks and limitations |

Existing request partials, analytics tabs/data tables, profile sections, notification
history and modal/focus runtime were reused rather than copied from the prototype.
No controller, policy, migration, seeder, validation or route was changed by this task.
No CDN, library or dependency was added. Inline `x-icon` Lucide-compatible SVGs remain.

## Navbar filter matrix

“Existing” means source-wired to the real route/query, not prototype data. Browser
smoke checks are narrower than exhaustive verification of every filter combination.
Search remains distinct. Active-filter summaries are not extra filter triggers.

| Page | Fields actually available | Functionality / discrepancy |
| --- | --- | --- |
| Admin Dashboard | From, To, 7/30/90-day ranges; visible committee checkboxes | Existing reporting GET query and client-only persisted workload visibility. Visibility does not change Needs your action totals. Panel bounds/close checked |
| Member Dashboard | No reporting filter | Existing responsibility-based dashboard has no reporting-range contract; no fake control added |
| Analytics | From, To, committee; 7/30/90-day ranges | Existing reporting GET query. **Single** committee selection, not mock multi-select. Panel exercised; exhaustive aggregates untested |
| Admin Documents workspace | Name/date sort, icon size, committee, file type, uploader, status | Existing queries and display state retained. File-type GET/async update and icon-size change checked against existing records. No mock file-type sort added |
| Member Documents folder workspace | Name/date/size sort, icon size, file type | Existing member scope retained; not given admin committee/uploader/status filters. File-type update/icon size checked. Shared/queue cross-folder lists retain their existing separate search behavior and do not acquire invented workspace capabilities |
| Admin Document requests | Status, kind, committee, submitted from/to, overdue; subject/date sort | Existing real request query and navbar sort slot retained; panel exercised |
| Member Document requests | Status, committee, submitted from/to, mine, overdue; subject/date sort | Existing tab-specific request/offer scope retained, not replaced with admin semantics |
| Admin Committee requests | Status, committee, submitted from/to; subject/date sort | Existing query preserved; panel exercised |
| Member Committee requests | Status, submitted from/to; subject/date sort | Active committee context remains authoritative; no cross-committee selector invented |
| Members | Committee (including Unassigned), position | Real supported position query moved to navbar and browser-smoked with Project Head. **No active/inactive status query exists here**; no dead status control added. Existing name ordering retained |
| Council roster | Committee, active/inactive status | Both existing supported filters retained, even though prototype table only calls for committee |
| Administrator access | None | No demonstrated filter need; no dead trigger |
| Site content | None | No unrelated reporting filter |
| Committees | None | No fabricated filter |
| Legacy requests | Status, submitted from/to | Existing real query retained. No sort control added without an existing contract |
| Notifications | None in navbar; All / Unread / Read content tabs | Existing authenticated notification history/read ownership unchanged |

## Verification performed

### Database-free/static/build

- `node --test tests/browser/v26-source-contracts.test.mjs`: **6 pass, 0 fail**.
  Initial checkpoint had 3 pass/3 expected failures before Documents/people changes;
  the first two checks were added after shell implementation, not a full TDD claim.
- `node --check public/js/pages/filter-toggle.js`
- `node --check public/js/pages/dashboard-workload.js`
- `node --check public/js/pages/document-filter.js`
  All three syntax checks exited 0.
- `php /tmp/opencode/v26-blade-check.php`: **9/9** changed Blade sources compiled
  in memory and compiled PHP parsed successfully. No view-cache rebuild or rendering
  was performed by this command.
- `vendor/bin/pint --test` with the nine changed Blade paths listed above: **passed**.
  Check mode/scoped paths avoid formatting unrelated dirty files. No broad `--dirty`
  formatter was run.
  Exact invocation:

  ```sh
  vendor/bin/pint --test resources/views/components/app-shell.blade.php resources/views/components/topbar.blade.php resources/views/components/page-header.blade.php resources/views/components/ui/filter-card.blade.php resources/views/admin/dashboard.blade.php resources/views/admin/members.blade.php resources/views/admin/administrators.blade.php resources/views/documents/_folder-browser.blade.php resources/views/layouts/base.blade.php
  ```
- `git diff --check`: exit 0 at verification checkpoint.
- `npm run build`: exit 0. Existing optional `fontaine` warning remains. Direct
  public CSS/JS does not rely on Vite output. No package installation.

### Browser checks

Existing `http://127.0.0.1:8000`, installed Chromium and local Playwright library.
No server started. User separately approved local demo login/session writes.
No request/document/member/scope/share/upload/content-changing submit was performed.
Member Documents navigation followed a read-only check confirming an existing
CFIM Member personal root. Cookies/localStorage only changed presentation preferences.

Commands/scripts (ephemeral scripts, not a seed/reset harness):

- `node /tmp/opencode/v26-browser.cjs A`: **21 page/width checks**, 0 final
  failures/page exceptions.
- `node /tmp/opencode/v26-browser.cjs B`: **35**, 0 final failures/page exceptions.
- `node /tmp/opencode/v26-browser.cjs C`: **35**, 0 final failures/page exceptions.
- `node /tmp/opencode/v26-browser.cjs D`: **14**, 0 final failures/page exceptions.
  These total **105 route/width combinations** for the Adviser. Checks include
  no page overflow, no mounted FAB, navbar panel placement/bounds, logo ownership,
  title/help alignment, explicit close/focus return and Escape where applicable.
- `node /tmp/opencode/v26-interactions.cjs`: **14 Adviser/CFIM Member Documents
  role/width combinations**, no page exceptions. Navbar-only menu, viewport bounds,
  icon sizing, close/focus and Escape; file-type query update at desktop; narrow
  Locations dismissal. Also dashboard drawer/rail controls, native access disclosure
  and member-position GET smoke check. No data-changing form submissions.
- `node /tmp/opencode/v26-dialogs.cjs`: **7 width groups**, 0 page exceptions.
  Member-creation dialog open/cancel; logout confirmation cancelled; folder overview
  separate from file tabs; file tabs selectable; narrow Guest & CADS chart columns.
  Card/table toggles exercised on **4** lists (committee/document requests, members,
  roster). This checks selected runtime classes, not every possible populated row.

Widths: **390, 768, 899, 900, 901, 1024, 1440px**. Representative viewport screenshots
were inspected; full-page screenshot capture distorted the sticky rail, so viewport
captures and bounding-box inspection were used instead. Initial browser probes also
caught the navbar blur containing-block offset; solid-white navbar correction passed.
Dialog harness initially assumed folder tiles were details menus and included hidden
analytics grids in its column check; selectors were corrected without altering app
behavior to satisfy automation.

Evidence (private/local/ephemeral): `/tmp/opencode/v26-{A,B,C,D}-results.json`,
`v26-interactions-results.json`, `v26-dialogs-results.json`, and screenshots including
`v26-admin-dashboard-1440.png`, `v26-C--admin-members-390.png`,
`v26-D--admin-documents-390.png`, `v26-folder-390.png`, `v26-file-390.png`,
`v26-logout-390.png`. These contain existing local records; do not commit them.

## Remaining discrepancies / approval gates

1. **No guarded PHPUnit/database test ran.** No reset, migration or seeding occurred.
   A future exact runner selection/reset needs separate explicit approval and fresh
   target/grant/configuration/flock preflight. Source/browser checks do not prove
   aggregate correctness, permission isolation or write-side validation.
2. V26 KPI wrapping was not copied: the application's enforced one-row horizontal
   KPI contract and per-metric help remain. Phone charts are single-column.
3. Ordinary members retain approved native file-information disclosures; operational
   reviewers/admins retain conditional tabs. Folder overview remains independent.
4. Unsupported prototype filter differences are explicit in the matrix. No schema,
   backend query contract or privilege semantics were invented to imitate mock UI.
5. Prior Phase 8 assignment-removal/password-enforcement gaps remain unresolved and
   out of scope. Presentation changes do not satisfy those security requirements.
6. Browser coverage is primarily Adviser plus CFIM Member, not every authorized role
   or data shape. Other roles inherit shared components but were not exhaustively
   reverified. Physical touch devices, Firefox/WebKit, screen readers, zoom/forced
   colors, exhaustive focus cycling and large-data stress remain unverified.
7. No production-like submission, persisted edit, grant/revocation, upload or password
   test was attempted. Existing permissions/workflows were not changed by this task.
8. No commit, push, deployment or remote CI verification. Existing Phase 8 production
   and staging blockers remain. Client visual acceptance is still required.
