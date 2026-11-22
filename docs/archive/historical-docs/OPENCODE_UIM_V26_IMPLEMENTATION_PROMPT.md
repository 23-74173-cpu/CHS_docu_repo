# OpenCode implementation task — CHS SC · UIM V26 design adoption

You are working **inside the existing CHS SC · UIM Laravel application repository**. The project root contains **this Markdown instruction file** and an updated standalone HTML design prototype, expected to be named `uim-quiet-elevation-unified-v26.html` (locate the actual filename if different).

## Source of truth and scope

1. Read this entire Markdown file and inspect the root-level V26 HTML prototype **before editing application code**. Read relevant project instructions (`AGENTS.md`, frontend conventions, existing Phase 8 notes) and inspect the existing Blade/CSS/JS components, routes, policies, and tests.
2. Treat the HTML as a **visual and interaction reference**, **not** a replacement application or authoritative backend specification. Adapt the V26 styling and layout to existing Laravel/Blade components, server-rendered data, permissions, routes, accessibility, and real workflows. Never copy prototype mock data, fictional metrics, fake actions, or hardcoded demo users into the application.
3. **Use V26, not V27**, as the design baseline for this task. In particular, do not introduce a V27-only Documents workspace change unless the current application already uses that workspace. Preserve the current UIM Documents workspace architecture, folder sidebar, routes, access rules, and functioning features.
4. **Explicit exclusions:** DO NOT implement, copy, or expose the prototype's **Quick Actions** feature (including any floating action button/FAB, launcher, quick-action menu, or shortcut panel). DO NOT add a filter control beneath a page title or subtitle. The **single page-specific filter entry point belongs in the existing TOP NAVBAR**, using its existing filter/options button and Lucide-style sliders icon. Avoid duplicate filter triggers.

## Visual direction — system-wide, all authorized roles

- Adopt V26's cleaner white surfaces, consistent restrained green accents, stronger visible 1–1.5px borders/dividers, spacing, typography hierarchy, pill badges, coherent card padding, responsive grids, and accessible focus/hover states. Avoid gray-on-gray low-contrast cards, broken left borders, clipped icons, and uneven header alignments.
- Use **Lucide icons** consistently, through the application's existing icon mechanism or a locally bundled compatible approach; do not add a runtime CDN dependency or substitute emojis.
- Make page title, optional subtitle, and right-side information/help icon align on the same header row on mobile as well as desktop. Keep help controls accessible and keyboard operable. Do not add redundant breadcrumb labels or decorative duplicate controls.
- Preserve responsive UIM shell navigation. On desktop the council logo is in the sidebar, while the top navbar shows the **CHS SC · UIM** text label without a duplicate logo. On mobile, the logo appears in the top navbar. Keep a functional hamburger toggle to expand/collapse desktop sidebar and open/close the mobile drawer. The drawer should use the same sidebar visual language.
- Keep the account menu clean: **Profile** appears once; do not add a redundant **Administrator** menu item. Existing role/account identification in the navbar can remain where appropriate.
- Do not introduce fake buttons, nonworking links, or prototype-only content.

## Filters: use the TOP NAVBAR control only

Implement/adapt the existing top-navbar filter/options button as the **sole filter trigger** for the active page. Its popover/panel should anchor correctly to the button on desktop and mobile, stay within the viewport, have a bounded scrollable body for long committee lists, and close by Escape, outside click, and an explicit close control where needed. Preserve selected filters, validation, query strings, pagination reset behavior, and existing authorization. Use real existing filtering logic; do not silently remove backend-supported options. The following describes the V26 target per section:

| Section | Navbar filter content |
| --- | --- |
| Dashboard | **One** panel: From / To dates, quick ranges (7/30/90 days), visible committees (multi-select when supported) |
| Analytics | **One** panel: reporting date range and committee selection |
| Documents | **One** panel: sort by, icon size, committee, file type, uploader, status |
| Document requests | **One** panel: status, request kind, committee, from/to dates, overdue-only, sort |
| Committee requests | **One** panel: status, committee, submitted from/to dates, sort |
| Members | **One** panel: committee and status; extend with useful existing supported filters if warranted |
| Council roster | **One** panel: committee |
| Administrator access | No filter necessary; add one only if there is a demonstrable need and working underlying query |
| Site content | No filter necessary |
| Committees | No filter necessary |
| Legacy requests | **One** panel: status and submitted from/to dates |
| Notifications | **No misplaced Dashboard filter**; notification tabs All / Unread / Read are in the page content, not an unrelated filter popover |

If existing application semantics differ, retain correct behavior and document the discrepancy instead of inventing a backend contract. Keep search distinct from filters. Do not add a second filter row below the page heading. Hide or disable the navbar filter button on pages with no applicable filters, rather than showing a dead control.

## Screens and components to adapt from V26

1. **Dashboard and analytics:** white KPI panels with consistently visible borders; responsive KPI layout (two per row where readable, otherwise one). Analytics cards should become **single-column on narrow phones** rather than squeezed two-column charts. Preserve correct numbers, chart semantics, accessible data tables, and the existing analytics tabs (Overview, Requests, Documents, Guest & CADS, Access). Make Guest & CADS borders/dividers consistent with other cards.
2. **Requests:** use consistent **horizontal desktop-style request cards that gracefully stack on mobile** for committee requests, document requests, and legacy requests. Clear hierarchy: request type, ID, title, status, requester, date, committee, and appropriate actions. Keep each request type's own permissions, workflow, identity, and data; never mix CR, DR, and legacy records. Retain functional list/card view toggles where already supported; ensure only the selected view is displayed, never both.
3. **Members, roster, and committee management:** improve tables, badge wrapping, mobile alignment, and card/table toggle where supported by V26 and existing workflows. Use details actions for narrow rows to reveal authorized secondary information, not a wall of cramped action buttons. Preserve functioning member creation/editing and committee assignments.
4. **Administrator access:** preserve the existing scope/executive-position change workflow and authorization. Improve responsive presentation. Mobile rows should show a concise summary plus an accessible details control that exposes the existing authorized editing actions. No changes to privilege semantics or session-revocation behavior.
5. **Profile:** improve both editable member profile and read-only administrator profile without granting new editing permissions. Keep name/email, committee assignments, photo, and password sections only where supported.
6. **Notifications:** ensure notification bell and page navigation work. Present All, Unread, Read with appropriate empty states and consistent page/container styling. Preserve read/unread behavior; do not invent notification records.
7. **Documents:** respect the application's **existing separate file workspace** and its own folder/location sidebar. Adapt V26 visual styling to its grid/list controls, folder and document tiles, hover/focus-only ellipsis actions (also available via keyboard/touch), document upload dialog, folder overview dialog, and **separate tabbed file-information dialog** (Details, Properties, Versions, Sharing, Activity) where those capabilities exist. Do not collapse folder overview into the file tabs or replace real permissions, upload validation, revision workflow, or sharing logic. Preserve mobile folder drawer and app-navigation behavior; do not create competing overlays.
8. **Modals and popovers:** redesign logout confirmation, member creation, upload, folder overview, file details, and existing confirmation dialogs with consistent headers, action hierarchy, spacing, responsive max-height/scroll behavior, proper focus trapping/restoration, Escape handling, and complete backdrop coverage. Keep destructive confirmations and backend password verification requirements intact; do not weaken them.
9. **No Quick Actions/FAB:** remove or leave out any prototype-inspired floating plus button, quick-action launcher, or quick-action feature. Do not remove unrelated existing authorized actions; keep them in their natural page toolbars or menus.

## Implementation strategy

- First produce a concise **V26-to-application mapping**: prototype elements → existing source files/components → implementation changes; identify conflicts with current production behaviors and flag anything not actually present in the HTML.
- Prefer reusable Blade components, CSS tokens/utilities, and a shared navbar filter-popover contract over page-specific copied markup. Keep changes incremental and limited to this UI/UX task.
- Implement in reviewable batches: (A) shared shell, headers, navigation, filter infrastructure; (B) dashboard/analytics/request cards; (C) people/admin/profile; (D) notifications, documents, dialogs. After each batch, inspect actual rendered desktop and mobile layouts and fix regressions before proceeding.
- Check viewport widths **390, 768, 899, 900, 901, 1024, 1440px** where relevant. Verify navbar filter placement, mobile drawer, overlay stacking, keyboard operation, no horizontal overflow, title/help alignment, table/card exclusivity, document sidebar, and document/folder dialog differences. Use the existing local server and authorized development logins if available; do not perform real content-changing browser actions without permission.
- Add focused tests for the UI contract and backend-dependent filter behavior. Prefer existing guarded test infrastructure. **Do not run migrations, database resets, or the guarded PHPUnit runner without obtaining the user's separate explicit approval for that specific run.** Read-only checks, static linting, and safe browser navigation are fine.
- **Do not** alter database schema, seeders, production data, access policies, business workflow, or cloud deployment as a side effect. Do not install new dependencies unless essential and approved. Never expose secrets.
- The repository may contain unrelated dirty/untracked work. Inspect `git status` first; preserve it exactly. Do not run broad formatters or `git add .`; do not commit, push, merge, or deploy unless separately instructed.

## Deliverables and acceptance

1. Updated application source with V26-inspired system-wide UI improvements, **top-navbar-only** filters, and **no Quick Actions**.
2. A concise file-by-file change summary and a matrix showing each page's navbar filter fields and whether each is functional against real data.
3. Screenshots or a browser test report for representative desktop and mobile pages; disclose any viewport or interaction not verified.
4. Focused test/lint results with exact commands and pass/fail counts; identify any checks skipped due to required approval.
5. A list of remaining discrepancies, unsupported prototype behaviors, or blockers, with no invented success claims.

**Start by reading both root files, then inspect the current application and propose the mapping. Proceed with safe UI implementation within these constraints. Ask before any destructive, data-mutating, dependency-installing, or deployment step.**
