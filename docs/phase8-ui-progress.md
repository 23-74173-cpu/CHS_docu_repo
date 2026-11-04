# Phase 8 — current OpenCode session handoff

Updated 2026-11-05. Resume here before implementing or running QA. This document
supersedes earlier Phase 8 runtime-pending statements only for the named scope.

## Documents full redesign V2 — latest

Files sidebar restoration: Home, Recent, Starred, Network / Shared and Trash are
restored in that order above committee folders. Recent/Starred have no supporting
listing and remain clearly unavailable. Network reuses member Shared With Us or
the accessible admin Council Shared root; Trash reuses admin archived documents
(unavailable for members). Member Shared With Us now reuses the existing browser's
shared-results branch to retain Files/navigation. No backend/routes/policies changed.
See the newest section of the shared-style audit for scope and fresh verification.

Latest toolbar correction restores the bordered search/address bar, moves the
icon-only filter trigger beside the notification bell (same real View options/form),
and reduces document-icon strokes to 1.35px. Search/filter Escape behavior and menu
anchoring remain owned by document-filter.js. Portal styling stays unchanged.

Final narrow refinement: card padding is now 12px, folder/file minimum heights
118/172px with natural expansion for real metadata. Three-dot triggers share
Documents-only transparent/green/open/focus states with pointer-gated hover to
avoid sticky touch backgrounds. See the latest section of the shared-style audit
for reproduction, fresh checks and remaining verification limits.

The subsequent [shared-style audit](phase8-documents-style-audit.md) supersedes
fixture-only verification below. Documents now uses an explicit app-shell variant
and independent `docs-*` card/content/list classes, not shared portal card geometry.
The legacy CSS remains unchanged for other consumers. See that audit for actual
authenticated local admin/member/reference rendering and verification boundaries.
Latest checks: 27 source tests, 28 live Documents Grid/List views, four empty
Shared/Queue views and eight portal regression views. Populated Shared/Queue
menus, content-changing workflows and security acceptance remain unverified.

The user's full V2 brief supersedes the Quiet Elevation rollback below. Documents
now loads `public/css/documents-workspace-v2.css` only, preserves Files/search,
breadcrumb/location ellipsis and far-right Grid/List/settings, and uses shared
file-icon/folder-card/folder-menu components. Existing server authorization,
routes, record scopes, actions and distinct information dialogs remain authoritative.
25 source tests and 32 isolated Chromium fixture combinations pass; there was no
live authenticated/data-changing QA. See [the V2 report](phase8-documents-v2-report.md)
for files, action inventory, screenshots and remaining verification boundaries.

## Selected three reworks — current header/login/logout checkpoint

Editorial Stack portal headers, Institutional login without demo UI, and logout-only
Focused confirmation supersede earlier presentation choices for those three surfaces.
Documents' workspace/header, auth/routes/policies and navbar filter ownership remain
outside those three surfaces; the later Documents skin restyles only the workspace.
See [the scoped report](selected-three-reworks-report.md) for exact files, 17 source
tests, 28 responsive views/380 selected style matches and related 434-property V26
regression evidence. Real-password/Google authentication, server logout invalidation
and guarded PHPUnit remain unverified; no database reset or security acceptance.

## Documents workspace skin — 4 November 2026

**Superseded by the user's rollback:** Quiet Elevation is no longer loaded.
Documents uses the earlier explorer CSS, sidebar search and View options filters.
The Files brand tag, new captions, section headings and card type line were removed.
The separate workspace, routes, records, actions and the `_results.blade.php`
compilation fix remain. See the rollback note in the report below.

Documents now uses a dedicated, route-scoped `public/css/documents-workspace.css`
skin over the existing explorer controls, routes, policies and records. The Files
rail, toolbar, real search/filter disclosures, Folders/Documents sections and
responsive cards changed; V26 remains excluded from Documents. See
[the Documents report](phase8-documents-workspace-report.md) for files, preserved
data hooks and 23 passing source tests. Authenticated browser, database-backed
PHPUnit, build and device/screen-reader verification were not run.

## KPI, chart help and global dropdowns — 4 November 2026

**Superseding V26 fidelity approval:** the user explicitly chose V26 responsive
connected KPI grids with visible mobile icons instead of the earlier one-row
contract. Current source/cascade ownership and rendered comparison evidence are in
[the fidelity report](v26-visual-fidelity-report.md). Documents remains excluded;
no guarded database reset or security acceptance is implied.

Subsequent V26 adoption is recorded in [the scoped V26 report](v26-implementation-report.md).
The user's subsequent Documents rollback excludes Documents from V26; its original
workspace options, styles and behavior are retained. Elsewhere the report supersedes
earlier presentation rules for navbar-only filters, excluded Quick Actions/FAB and V26 neutral surfaces.
Workflows, KPI one-row contract and Documents architecture remain. No guarded
database test/reset or backend security acceptance is implied.

`x-ui.stat-grid` + `x-ui.stat-card` are now the one-row KPI standard across
member/admin dashboards, Analytics and Workflow Authorities; mobile hides only
the icon, and each card carries an info popover. Chart explanations moved into
`x-ui.card` info/help while legends, periods and data tables remain visible.
`public/js/ui.js` owns the shared outside-click/exclusive menu boundary across
full and partial navigation. Implementation, 11-role/82-page/seven-width
read-only Chromium evidence and limits are in
[the scoped progress note](phase8-kpi-dropdown-progress.md). A 320px spot check
also passed. B3/B4 remain separate pending requirements.

## Latest approved designs — 4 November 2026

Only original prototype Design 2 request cards and Concept 3 confirmation Action
Sheet were subsequently approved. Implementation map, fresh browser/static evidence
and limits are in [the scoped report](phase8-approved-designs-report.md). Previous
Phase 8 changes remain; no rejected V2/detail/showcase designs or backend changes
were made. B3/B4 remain separate pending requirements. No guarded reset authorized.

## Subsequent client correction round — 3 November 2026

The client subsequently authorized scoped visual corrections. Read
[the correction report](phase8-client-corrections-report.md) and
[execution notes](phase8-client-corrections-plan.md) before resuming. Headers,
request presentation, Documents drawers/details and member profile changes are
uncommitted with fresh local Chromium/static evidence. Assignment removal and
server-enforced destructive-password verification remain incomplete; no guarded
PHPUnit reset, migrations, fixture writes or deployment were performed. Historical
Priority 2 approval restrictions below are superseded only for the named client
correction scope. Overall Phase 8 and production acceptance remain ungranted.

## Current State Summary

- Branch `redesign`; HEAD `ff20852617d3955aa8100358fb6faf0767309da3`.
  Subsequent shared UI, request workspace, notification corrections and Documents
  CSS fixes remain uncommitted. Preserve all existing dirty/untracked work.
- Priority 1 is locally implemented and focused-verified. Priority 2–5 are not
  approved for implementation. This is Blade architecture refinement, not a
  framework rewrite; component contracts and migration map live in
  [FRONTEND-CONVENTIONS §12](FRONTEND-CONVENTIONS.md#12-shared-blade-architecture-and-incremental-migration).
- Overall Phase 8 is partial, not whole-release acceptance. Earlier 2 November
  broad local passes predate these edits. Production remains **NO-GO**, and
  Oracle staging remains **BLOCKED**; see the operational section below.
- This handoff refresh performed no PHPUnit, database, server, cache-clearing,
  Git publication or deployment operations. The 4 November UI round did run a
  local `npm run build` and read-only Chromium checks; see its scoped note.

## Important Context

### Decisions Made and Critical Files

- New `resources/views/components/ui/button.blade.php` and
  `resources/views/components/ui/icon-button.blade.php` preserve native controls,
  merged classes, names/values, ARIA/data hooks and existing CSS. Three request
  card leaf actions and two topbar navigation toggles consume them. Existing
  cards, status badges, empty states, shell, avatar, header, modal and tabs remain.
- Shared runtime owners stay in `public/js/`: `ui.js` initializes scoped modules;
  `portal-nav.js` preserves shell boundaries; `uim-confirm.js` owns modal focus,
  stacks and scroll lock; `public/js/pages/document-filter.js` owns Documents navigation;
  `public/js/pages/editor-tabs.js` owns tab interaction. Vite rebuilding is not required to
  publish changes to these direct public assets; unversioned-asset caching still
  merits separate release review.
- `resources/views/layouts/base.blade.php` now scopes the fixed two-column rule
  to **min-width:901px**; the existing `public/css/ui.css` single-column rule
  applies through **900px**. Drawer CSS and JS activate through **899px**;
  exactly **900px** retains inline Locations. These are distinct boundaries.
- The later desktop correction makes `.folder-locations` the only Locations
  scroll container (`min-height:0; overflow-y:auto; overscroll-behavior:contain`).
  Its `.folder-sidebar` is static, auto-height and overflow-visible. File-pane
  CSS and mobile rules did not change in that fix.
- Locations contains roots, personal locations and member pins, not an expanded
  recursive tree. `_folder-browser.blade.php` still supplies `folderTree => []`.
  Recursive-tree wiring is a separate feature decision. Member `shared`/`queue`
  tabs bypass the folder workspace; do not confuse them with missing UI assets.
- Preserve `PortalIndicators::forgetNotifications` user-specific memo/cache
  invalidation; guest `/notifications` redirects to `/`, member/admin protected
  paths to `/login`. My Requests combines owned AND visible committee/document
  requests, not guest-email identity or offers. Document receipts, committee
  acknowledgments and historical guest workflows remain distinct.

## Verified Targeted Regressions

These are five successful final selections, **not a claim that only five runner
invocations occurred historically**. Every invocation/reset had separate approval.

| Selection | Methods | Assertions | Result |
| --- | ---: | ---: | --- |
| `UiPrimitivesTest` | 8 | 32 | Pass |
| `Phase8WorkspaceUiTest` post-extraction | 9 | 66 | Pass |
| `MyRequestsTest` exact two-method filter in §12 | 2 | 20 | Pass after fixture correction |
| `GuestReviewTest::test_index_filter_bar_and_scannable_cards` | 1 | 23 | Pass |
| `DocumentsWorkspaceShellTest::test_workspace_shell_contract_keeps_navigation_bound_to_existing_sections` | 1 | 7 | Pass; source-contract assertions only |
| **Total** | **21** | **148** | **0 failures/skips in these successful selections; exit 0** |

Failure history: the earlier My Requests pair executed two methods, one passed
and one errored (9 assertions, exit 2) before rendering because a 190-character
fixture exceeded `subject` VARCHAR(160). Only the repeat count changed, yielding
150 characters; helper and assertions remained intact. A separately authorized
rerun then passed. Earlier Phase8WorkspaceUiTest failures exposed mixed Blade PHP
initialization, an incorrect guest redirect expectation, and notification memo
invalidation; their corrections passed before and after extraction. None of this
proves whole-suite or remote CI success.

## Authenticated Browser Evidence

- Existing `http://127.0.0.1:8000` served this checkout. Chromium 151, isolated
  contexts, existing local demo login buttons; only normal auth/session writes
  were approved. Existing personal roots were checked before member navigation.
  No accounts, documents, requests, approvals, shares or uploads were created.
- Member, Facilitating Officer, Adviser and Legacy Admin: **28 role/width
  combinations** at 390/768/899/900/901/1024/1440px passed column and Locations
  state checks without page horizontal overflow. President login succeeded but
  admin Documents returned policy-expected 403; that is not a UI regression.
- Drawer close/Escape/backdrop and focus/scroll cleanup passed after correcting
  an initial automation click outside the usable page. Resize 899→900→901
  released locks/overlays. Hidden action-menu locator failures were automation
  limitations; keyboard Enter subsequently opened existing document dialogs,
  and Escape restored focus for all four accessible roles.
- Search/menu toggling, workspace navigation dialog, bell preview/history
  filters, profile navigation and confirmation cancellation passed for those
  four roles. Member document/committee request dialogs and committee tabs passed.
  Repeated member status navigation preserved the page runtime and one workspace;
  exhaustive listener counting, focus cycling and interaction stress remain open.
- Desktop rail fix: Member and Legacy Admin passed 901/1024/1440×500 and
  390×844/900×700 regressions. Officer/Adviser spot-checks passed 901×500.
  Member Locations: clientHeight 392px, scrollHeight 558px, wheel scrollTop 166px.
  Admin: 440px / 843px / 403px. Lower locations became reachable; inner sidebar
  had no competing scroller. Old-rule browser-only replay reproduced the prior
  clipping. File dialogs remained operable; mobile close/focus/unlock and 900px
  disclosure collapse/expand passed. No application page exceptions were found.
- Evidence is external and ephemeral, not committed or reusable authentication:
  `/tmp/opencode/uim-auth-acceptance-gEu95D/`,
  `/tmp/opencode/uim-member-followup-6HSnw6/`,
  `/tmp/opencode/uim-role-followup-be2uCQ/`,
  `/tmp/opencode/uim-rail-fix-recheck-Ehr80d/`,
  `/tmp/opencode/uim-rail-mobile-recheck-PC7Ege/`.
  Verify availability before citing screenshots in another environment.

## Immediate Next Steps

1. Review the dirty/untracked inventory and propose a scoped Git cleanup/staging
   plan, without staging or committing. Preserve unrelated `GuestDeliveryTest`,
   agent/configuration and analysis work. Keep private evidence, credentials,
   Terraform state and generated runtime caches out of Git.
2. Seek separate approval for large-dataset file-pane scrolling, very long
   filenames (current measured names only reached 27 characters), exhaustive
   keyboard/focus/resize/partial-navigation tests, and remaining broader coverage
   in [the acceptance inventory](phase8-ui-acceptance.md). The local browser did
   not exercise Firefox/WebKit, physical devices, full screen-reader/zoom/forced
   colors or external font/provider acceptance.
3. Priority 2 may be proposed, not implemented: existing header/breadcrumb and
   account-menu presentation consistency, with a small reviewed consumer batch.
   Retain existing names/JS owners; do not build duplicate layout components.
4. Resolve unsupported Recent/Starred/Network/Trash contracts, admin self-edit,
   archived personal-folder restore and optional approval-to-folder automation
   only through separate decisions. Phase 1B retirement and CADS lifecycle work
   remain unapproved; preserve existing imported history and security controls.

## QA Safety and Approval Boundaries

- For any database-backed PHPUnit selection obtain new explicit approval for
  exactly one named invocation and its runner-level reset. Use only
  `scripts/qa/test-phpunit.sh` and the separately approved disposable target
  `127.0.0.1:3313/test_uim_qa_phpunit`; never direct `artisan test`/PHPUnit.
- Independently reverify container `uim-mysql-unified-qa`, expected image
  `mysql:8.0.45`, live UUID/account/schema, loopback binding, private handoff
  permissions, schema-only grants, uncached resolved Laravel configuration,
  absence of competing writers, and mandatory exclusive nonblocking flock with
  contention probe immediately before each invocation. The expected container ID
  from prior runs is `09cd26b629372803018bedb3d8788d574464fcba69e3e795618c0b256151eba7`;
  it is a check, not permission to substitute a replacement. Never expose secrets
  or the private handoff location. Stop on failure; no automatic retry or repair.
- Browser approval is separate: login changes account/session state, and opening
  member Documents may create a missing personal root. Revalidate fixtures and
  exact authorized writes before navigation. Historical development-login approval
  is not standing authorization for the next session. Do not invoke seed/reset
  harnesses or start servers without separate approval.

## CI, Oracle Staging and Production Blockers

- Latest local changes remain uncommitted and have no fresh remote CI result.
  The last audited GitHub runs had PHPUnit/Larastan/browser failures. Existing CI
  still used direct `artisan test` rather than the locked QA runner; provider
  trigger/approval/wait-for-CI and rollback wiring remain unverified. Do not merge
  or publish based on this focused local pass; do not change CI/providers here.
- Last recorded Oracle status: Singapore `VM.Standard.A1.Flex` provisioning
  failed for insufficient capacity; Resource Manager stack exists, staging VM
  `chs-uim-staging-01` absent. This task did not recheck OCI. Capacity, cost,
  region/shape alternatives and paid resources need the owner's decision.
- Manual operator workflow: confirm institutional owner, tenancy/compartment,
  quota, approved region/shape/image/storage/network and budget first; the owner
  reviews/provisions through OCI Console/Resource Manager only after explicit
  approval. Do not auto-retry, change shape/region, buy resources or infer that a
  stack means a running VM. Store keys, stack exports and identifiers privately.
- After the owner confirms an actual approved host, use the existing
  [Oracle staging checklist](../UIM_OPENCODE_OVERNIGHT_PHASE7_GATE_PHASE8_UIUX.md#oci-arm64-staging-handoff--only-after-chs-uim-staging-01-exists).
  It gates host identity/ARM64, runtime choice (Nginx/PHP-FPM versus existing
  FrankenPHP container), network/MySQL/private storage, approved release and
  additive migrations, workers/scheduler, HTTPS, sandbox OAuth/mail, monitoring,
  recovery and council/operations sign-off. This is preparation, not deployment.
- Staging and production must have separate approved identities/configuration,
  database/schema credentials, storage, session/queue/cache namespaces, keys and
  integration callbacks/sandbox delivery. Use synthetic staging data; no reuse of
  production secrets/data or development/retained QA targets. Shared capacity, if
  ever proposed, needs an explicit isolation/resource review rather than assumed
  safety. Production authorization is separate even after staging passes.
- Independent off-host backup/key custody, UIM-shaped restore, full writer
  quiescence, approved recovery objectives and release/rollback evidence remain
  blockers. See [the operational audit](hosting/UIM_MASTER_REPOSITORY_AUDIT_2026-11-01.md#superseding-phase-8-and-oracle-staging-status--2-november-2026)
  and [backup handoff](hosting/UIM_PHASE_7_6_4_HANDOFF.md). No live backup or
  production operation is authorized.

## Graphify Continuity

Use [the existing analysis](../graphify-analysis/ANALYSIS.md) and
`graphify-analysis/graphify-out/graph.json`, not a new root-level graph.
The 3 November code-only refresh and community-sidecar synchronization index
both primitives and current Documents files. AST relationships are incomplete
for component tags and CSS, so use the source-backed map in that analysis for
those seams. Documentation/test exclusions remain intentional; the graph does
not encode this handoff's QA evidence. Follow `AGENTS.md` for exact query/refresh
commands. No cloud/API extraction or API token cost was incurred.

## Historical Initial Implementation Log

The entries below describe the original implementation checkpoint, before the
subsequent authorized test runs and browser work above; their pending/not-run
wording is historical, not current status.

- Captured starting worktree status and file metadata outside private storage.
- No tests, browser, servers, database operations or publication performed.
- Source map recorded in findings.
- A implemented locally: persistent notification history; role-consistent account
  menu; live shell indicator replacement; compact confirmation styling/action
  icons; focus-entry comparison corrected; active-filter counter separated from
  sort/view defaults and labelled inside Options.
- B implemented locally: member profile sections; shared breadcrumbs; read-only
  admin self-profile; request tabs reuse the existing engine; private file viewer
  remains route-authorized and loads only when its tab is opened.
- C implemented locally: same Locations DOM reused in the existing modal runtime
  as a narrow-screen drawer; desktop rail unchanged; compact toolbars/dialogs;
  Home context preservation and honest unavailable shortcut labels.
- D: Recent/Starred/Network/Trash contracts remain blocked; source-backed
  acceptance inventory and exact proposed test selections are recorded in
  `phase8-ui-acceptance.md`.
- Patch-context attempt on committee details matched no lines and changed no
  file; reapplied using the exact header-slot boundary.
- Final static checks passed: scoped Pint; four PHP source syntax checks; five
  JavaScript syntax checks; 14 Blade templates compiled in memory and their
  compiled PHP syntax checked; same-origin-link helper cases; CSS/hidden-drawer/
  account/confirmation selector checks; `git diff --check`.
- File metadata reconciliation matched exactly the 28 documented task paths;
  unrelated starting files were unchanged. Earlier My Requests/cards, test
  corrections and other dirty/untracked work remain present.
- Proposed eight guarded selections statically reconciled to 30 method names,
  including nine new tests. None executed. No database environment revalidation,
  reset, migration, browser, server, transport, cache clearing or publication.
