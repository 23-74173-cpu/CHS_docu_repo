# CHS SC · UIM — Visual Redesign Implementation Plan

This is a proposed plan only. No application work has started. Each phase is intended to be independently releasable, with existing routes, policy checks and data semantics preserved unless a separately approved behavior change is called out. Source references point to the current implementation; confirm them again before each phase because the repository may change.

## Design guardrails before Phase A

1. Preserve existing authorization boundaries and current request/document/guest state machines. A new page shell must not become a new policy boundary.
2. Keep current route names/URLs working during navigation redesign. New aggregate screens may be added as facades; do not silently replace a route handler with a different model or permission policy.
3. Treat `member`/`admin` as base roles. Project Head, Facilitating Officer, Secretariat, executive admin positions and committee assignments are attributes/authority scopes, not new base roles.
4. Keep draft-vs-published behavior explicit. Publishing currently publishes every changed SiteContent key atomically; image edits currently write to draft immediately while text requires Save draft.
5. Do not link directory roster members to account records or change status storage values without a product decision and a migration/data/backfill plan.
6. Preserve public and member-facing content privacy, guest identity-free executive oversight, document binary policy checks, and current notification triggers.

## Phase A — Foundation

**Goal:** improve hierarchy and consistency without changing business flows. Ship as one visual-only release. Existing reusable primitives should be improved, not duplicated: `x-page-header`, `x-ui.card`, `x-ui.status-badge`, `x-ui.empty-state`, `x-ui.stat-card`, `x-ui.table-card`, `x-ui.filter-card` already exist ([component inventory](UIM_Design_Audit.md#1-frontend-inventory)).

### Files to modify

- Tokens/semantic colors and shared type/button/card/header styles: `resources/views/layouts/base.blade.php`, `public/css/ui.css`. Keep public landing-specific tokens separate in `resources/views/uim-alternative.blade.php` unless the redesign explicitly includes the public site.
- Existing page header: `resources/views/components/page-header.blade.php` (it currently ignores the compatibility `plain` prop and always wraps the header in `.card`). Provide a safe opt-in/plain migration or change consumers in the same release; do not unexpectedly remove cards from all 20 callers.
- Existing status and empty-state components: `resources/views/components/ui/status-badge.blade.php`, `resources/views/components/ui/empty-state.blade.php`; add semantic tokens in the shared CSS layer. Keep `declined` and `rejected` as separate stored values unless product approves label-only normalization.
- Repeated page headings/cards and button hierarchy: `resources/views/admin/dashboard.blade.php`, `admin/analytics.blade.php`, `admin/requests.blade.php`, `admin/committee-requests.blade.php`, `admin/content.blade.php`, `admin/committees.blade.php`, `admin/committee-edit.blade.php`, `admin/members.blade.php`, `resources/views/member/profile.blade.php`.
- Contextual quick actions/fixed-position layout: `resources/views/components/quick-actions.blade.php`, `public/js/pages/quick-actions.js`, and shared CSS in `resources/views/layouts/base.blade.php`. Replace the floating plus only after defining an accessible equivalent for each action.

### Expected test changes

- Update literal markup/copy expectations in `tests/Feature/PublishingTest.php`, `AdminAnalyticsTest.php`, `MemberAccountsTest.php`, `SidebarShellTest.php`, `TopbarChipTest.php`, and `FulfillmentUiTest.php` only when the user-visible structure/copy intentionally changes.
- Add semantic checks for the shared header/status/empty-state variants, e.g. `tests/Feature/PageHeaderTest.php` and `tests/Feature/StatusBadgeTest.php` (new, if no existing equivalent is found at implementation time).
- Update browser assertions in `tests/browser/accessibility-responsive.mjs`, `system-wide-ui-review.mjs`, `layout-audit.mjs`, and `responsive-layout.mjs`; preserve keyboard, focus, contrast, reduced-motion and responsive assertions.

### Risks

- The shared page header change affects 20 call sites, including screens outside the review. Use staged opt-in or audit every caller.
- Replacing green status semantics may change both badges and generic `.badge` assignment chips. Separate workflow status from assignment/role chips.
- Moving/removing the Quick Actions dial can remove shortcuts used by existing pages. Build an action inventory first; do not turn a navigation shortcut into a privileged action.
- Rewording labels can break tests and user expectations even if routes remain unchanged.

### Verification checklist

- [ ] Token definitions have one clear source and portal/public palettes remain intentional.
- [ ] Every status retains text and icon semantics; colors are not sole signals.
- [ ] Exactly one primary action per page where appropriate; destructive actions remain confirmed.
- [ ] Page titles, breadcrumbs, actions and info popovers remain accessible and responsive.
- [ ] All Quick Actions still invoke the same authorized controls and do not cover sticky save bars.
- [ ] Focus/keyboard, 200% zoom, 320–390px widths, reduced motion and contrast are reviewed.
- [ ] Run focused PHPUnit tests and the relevant Playwright accessibility/responsive/navigation checks after implementation; do not infer success from source review.

## Phase B — Structure

**Goal:** make high-traffic lists and navigation scannable while preserving current endpoints and policies. Ship the navigation/list changes independently of chart and drag/drop work.

### B1. Navigation and request inbox framing

#### Files to create or modify

- Modify `resources/views/layouts/admin.blade.php` and `resources/views/layouts/member.blade.php` for sentence-case labels, clearer account/roster names, and group names. Keep role-filtered navigation as display only; policy/controller authorization remains authoritative.
- If an aggregate Requests landing page is approved, create `app/Http/Controllers/Admin/UnifiedRequestsController.php` and `resources/views/admin/unified-requests.blade.php`; add a route in `routes/web.php` without removing `admin.requests`, `admin.committee-requests`, or `guest-requests.index` routes. Reuse existing endpoints/policy per tab for decisions; do not invent a universal request policy.
- Modify `resources/views/admin/requests.blade.php`, `admin/committee-requests.blade.php`, `guest-requests/index.blade.php`, `requests/_results.blade.php`, `committee-requests/_results.blade.php`, and `guest-requests/_results.blade.php` for list/tab entry points. Reuse a shared list shell if appropriate; each tab must still scope before rendering.

#### Behavior/security checks

- Admin route group stays `auth + role:admin + active.session`; member document-request routes keep `role:member`; committee request routes remain `auth + active.session` with `CommitteeRequestPolicy`; guest routes retain `GuestRequestPolicy` and identity-safe executive view. The three existing policies have distinct actions and visibility rules ([audit risk table](UIM_Design_Audit.md#6-behavior-and-permission-risk)).
- Preserve notifications triggered by existing services on transition; aggregation/listing must not send duplicate notifications or change state.
- Decide whether an aggregate badge includes pending rows across all three types, and whether executive counts are identity-free and scoped. Current nav badge is not evidence for a cross-inbox count.

#### Expected test changes

- PHPUnit: `tests/Feature/SidebarShellTest.php`, `RequestsTest.php`, `CommitteeRequestsTest.php`, `GuestReviewTest.php`, `GuestEligibilityTest.php`, `NotificationBellTest.php`, `NotificationPrivacyTest.php`, and `AdministratorSafeguardsTest.php`.
- Playwright: `tests/browser/navigation-behavior.mjs`, `committee-requests.mjs`, `committee-request-details.mjs`, `guest-requests.mjs`, `uat-roles.mjs`, `phase8-role-matrix.mjs`.

#### B1 risks and checks

- [ ] A member sees only allowed inbox tabs; an unassigned member sees no committee-scoped records.
- [ ] Executive guest view stays identity-free; executive request metadata does not imply attachment or document binary access.
- [ ] Each approve/decline/reject action still calls the owning controller/service and exact existing policy.
- [ ] Legacy URLs and notification links continue to resolve.
- [ ] Tab counts are calculated after each model’s visibility scope; no cross-committee count leakage.

### B2. Lists and dashboard structure

#### Files to create or modify

- Create `resources/views/components/ui/data-table.blade.php` only if the existing `x-ui.table-card` cannot express the needed table/cell/empty-state contract. Reuse `x-ui.filter-card` rather than creating a duplicate filter framework.
- Convert admin Document requests and Committee requests list presentation: `resources/views/admin/requests.blade.php`, `admin/committee-requests.blade.php`, and their three list partial families; preserve row-level actions in existing detail dialogs or approved drawer design.
- Convert the Committees card grid to a table/list in `resources/views/admin/committees.blade.php`; retain statuses (Operational vs Directory only/Provisional) and route to the same edit endpoint.
- Keep Members as account table; improve its filters in a later Phase C task so structure can ship independently: `resources/views/admin/members.blade.php`.
- Rebuild Dashboard information hierarchy in `resources/views/admin/dashboard.blade.php`; retain role-specific metrics from `AdminDashboardController@index` and links to the existing filtered lists. Do not fabricate counts/charts in view markup.

#### Expected test changes

- PHPUnit: `AdminAnalyticsTest.php`, `MemberAccountsTest.php`, `PublishingTest.php`, `RequestsTest.php`, `CommitteeRequestsTest.php`, `GuestReviewTest.php`, `UatAuthorizationTest.php`.
- Playwright: `committee-requests.mjs`, `committee-request-details.mjs`, `navigation-behavior.mjs`, `responsive-layout.mjs`, `accessibility-responsive.mjs`, `phase8-role-matrix.mjs`.
- Update brittle `<table`/card selectors after the intended layout is agreed. Maintain data/authorization assertions and pagination/filter query contracts.

#### B2 risks and checks

- [ ] Member/admin role variants retain current allowed rows, actions and pagination.
- [ ] Search/status/committee/date/overdue filters keep state across reset, pagination and browser history.
- [ ] Entire row click must not mask independent action buttons or remove focus indication.
- [ ] Empty states appear in every list/tab, including active cross-committee shares.
- [ ] Dashboard “action” vs “information” tiles deep-link to authorized pages only.

## Phase C — High-value features

**Goal:** add genuinely new interaction only where product has approved behavior and design. Treat each item below as a separately gated feature; visual changes can ship without enabling all of them.

### C1. Analytics tabs/charts and visible date range

#### Files to create or modify

- Modify `resources/views/admin/analytics.blade.php` to expose date controls and committee filter visibly, add tab panels and accessible “View as table” alternatives.
- Current controller already accepts `from`, `to`, `committee`, and `range` with max 365 days and from≤to; change `app/Http/Controllers/Admin/AnalyticsController.php` only if new date presets or data are required. Reuse `App\Services\DashboardMetrics` rather than recomputing metrics in Blade.
- Create a small Blade chart component such as `resources/views/components/ui/metric-chart.blade.php` and a vanilla module such as `public/js/pages/analytics-tabs.js` only if progressive enhancement needs JS. Prefer inline SVG or CSS bars before adding a new chart dependency; package currently has no Chart.js.

#### Expected test changes / risk

- PHPUnit `tests/Feature/AdminAnalyticsTest.php`; browser `tests/browser/layout-audit.mjs`, `responsive-layout.mjs`, `accessibility-responsive.mjs`.
- Guard period boundaries, empty months, sparse data, committee filter, privacy note and executive view. Table alternative must contain equivalent values and labels.

#### Verification checklist

- [ ] Date inputs remain labeled and the selected period is clearly visible.
- [ ] Presets and custom range preserve current 365-day/max and from-before-to validation.
- [ ] Empty/sparse chart data has helpful empty state; chart is not just an inaccessible graphic.
- [ ] Executive page does not leak suppressed recent activity/request identities.

### C2. Site content preview and publish workflow

#### Files to create or modify

- Modify `resources/views/admin/content.blade.php` for the action bar, review summary, changed-tab links, and accessible live preview. Create `public/js/pages/cms-preview.js` only if client-side preview is needed; otherwise reuse `admin.preview` and existing draft-rendered page.
- Modify `app/Http/Controllers/Admin/ContentController.php` only if preview/diff metadata is extended; modify `resources/views/components/image-picker.blade.php` and `app/Http/Controllers/Admin/ImageController.php` only if product chooses a unified save model. Keep draft image cleanup/slot mapping safe.
- `Publish` already uses `data-confirm`; if the confirmation must enumerate changed sections, supply a server-rendered summary or safe page data rather than trusting client-only state. `PublishController@publish` remains the protected operation.

#### Expected test changes / risk

- PHPUnit `PublishingTest.php`, `AdminAnalyticsTest.php`, and image/CMS tests; browser `system-wide-ui-review.mjs`, `accessibility-responsive.mjs`, and a focused CMS workflow test if one exists/gets added.
- Publish currently applies all changed SiteContent keys, not a single tab. A changed-section dialog must accurately disclose this. Keep `SiteContentPolicy::manage` checks.

#### Verification checklist

- [ ] Draft preview differs from public published page only for expected keys.
- [ ] Images/text behavior is clearly explained and a text save never drops image slot values.
- [ ] Publish confirmation lists all affected sections and reflects zero-change state.
- [ ] Unauthorized executive role cannot modify CMS or publish.

### C3. Drag-and-drop ordering and Members filters

#### Files to create or modify

- Member/committee ordering: `resources/views/admin/committee-edit.blade.php`, `resources/views/admin/committees.blade.php`, `public/js/pages/committee-rows.js`, `public/js/pages/navigation-rows.js`, `app/Http/Requests/Admin/UpdateCommitteeRequest.php`, and `app/Http/Controllers/Admin/CommitteeController.php`. Decide whether numeric `display_order` and member `rank` both become drag order; persist a deterministic integer order to the same draft data.
- Navigation link ordering: `resources/views/admin/content.blade.php`, `public/js/pages/navigation-rows.js`, `app/Http/Requests/Admin/UpdateContentRequest.php`, and `app/Http/Controllers/Admin/ContentController.php` if sort semantics or validation change.
- Members filters: `resources/views/admin/members.blade.php`, `app/Http/Controllers/Admin/MemberAccountController.php`; add only filters backed by actual user/assignment data (e.g. unassigned/current committee/position). The visible list is currently `role=member` only.

#### Expected test changes / risk

- PHPUnit `PublishingTest.php`, `MemberAccountsTest.php`, `AllCommitteeActivationTest.php`, and `UatAuthorizationTest.php`.
- Browser `tests/browser/committee-requests.mjs` (admin create flow), `tests/browser/leadership-cards.mjs` only if public order changes, plus new focused committee-order browser coverage and `accessibility-responsive.mjs`.
- Keep stable committee IDs and member photo IDs; reordering must not change roles, authority records, member accounts or permission scope. Do not turn rank into a permission. Keyboard move controls and an equivalent non-drag method are required.

#### Verification checklist

- [ ] Save/validation persists a complete, deterministic order; reload yields the same sequence.
- [ ] Add, remove, reorder, and validation-error retry preserve the correct person/photo association.
- [ ] Member filters cannot include admin accounts or broaden committee visibility.
- [ ] Keyboard-accessible move controls exist; drag is not the only method.
- [ ] Existing CMS draft/publish boundary remains intact.

## Phase D — Polish and visual acceptance

**Goal:** responsive, accessible finish and representative synthetic data; this phase must not alter permissions or business state machines.

### Files to create or modify

- Responsive/accessibility adjustments: `resources/views/layouts/base.blade.php`, `public/css/ui.css`, the page views in Phases A–C, `resources/views/components/app-shell.blade.php`, `public/js/sidebar.js`, `public/js/uim-confirm.js`, and affected page JS modules. Keep breakpoints consistent with the current 1024px portal sidebar and narrower component breakpoints.
- Add screenshot baselines only after visual design is accepted: create `tests/browser/visual/` test(s) and baseline artifacts (exact route/capture file names to be selected at implementation time); use a fixed synthetic dataset and browser/viewport. Existing browser screenshots are artifacts, not golden snapshots.
- For realistic test/demo data, modify only the guarded synthetic seeder `database/seeders/DemoDataSeeder.php` and/or a dedicated guarded visual fixture seeder such as `database/seeders/VisualReviewSeeder.php` (new). Do not add real-person records or modify migrations. Ensure demos remain visibly marked and safe under existing environment guards.

### Expected test changes

- PHPUnit: `FrontendConventionsTest.php`, `LazyLoadingTest.php`, `LoadingEffectsTest.php`, `PublishingTest.php`, `AdminAnalyticsTest.php`, `MemberAccountsTest.php`, and all affected workflow/privacy tests.
- Playwright: `accessibility-responsive.mjs`, `responsive-layout.mjs`, `layout-audit.mjs`, `system-wide-ui-review.mjs`, `navigation-behavior.mjs`, plus visual snapshot suite. Cover 320/390/768/1024/1440 widths, keyboard, focus, reduced motion, zoom, long names, 40-row lists and three-digit counts.

### Verification checklist

- [ ] No horizontal overflow or clipped controls at minimum supported widths.
- [ ] Tabs, dialogs, tables, filters, drag alternatives and navigation work by keyboard; focus returns correctly.
- [ ] Contrast is checked for muted metadata, table headers, disabled buttons and placeholders; color is not the only status cue.
- [ ] Reduced-motion behavior remains respected.
- [ ] Visual baselines use synthetic data and approved browser/build, and are separate from behavioral assertions.
- [ ] Seed data stays fictional, idempotent, environment-guarded, and does not modify or remove preexisting rows/files.
- [ ] Run focused PHPUnit and browser checks phase-by-phase; run the full approved release suite only after staging readiness. Record environment/build and baseline review.

## Release gates and rollback

- Ship each phase behind normal release controls; do not combine a broad nav/data-model change with token-only changes in one hard-to-review deployment.
- Phase A rollback is visual only. Phase B must preserve old URLs and can roll back the nav facade without data migration. Phase C must preserve old numeric ordering values and existing publish/request routes; do not delete old fields or route handlers in the first release. Phase D seeders must be disposable and guard-protected.
- Any test failure in auth/policy, workflow transition, file visibility, or notification/privacy is a release blocker, not a selector update. Update snapshots only after design approval and inspect diffs manually.
