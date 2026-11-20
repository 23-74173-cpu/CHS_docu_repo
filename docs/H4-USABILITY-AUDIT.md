# Final H4 usability and accessibility audit

**21 November 2026 — bounded H4 source/fixture audit implemented and reviewed.** H5, authenticated rendered acceptance, live databases, provider behavior and production remain unaccepted. Existing H4 evidence is historical unless explicitly rerun here. This is not a WCAG conformance certification or a claim that every authorized page/state was rendered.

## Plan and design

1. Inspect shared owners first, then representative public/member/admin forms and workflows.
2. Implement requested scroll discovery and confirmed low-risk presentation fixes, without changing authorization or submission ownership.
3. Exercise real JS/CSS in isolated Chromium at 320, 375, 390, 430, 768, 1024 and 1440px; build without project dotenv or generated repository assets.
4. Record evidence, unresolved findings and H5 boundaries; review and commit task files only.

Use current forest/ivory tokens and existing fonts. Prefer an in-flow labeled scroll rail over a floating overlay (which could cover actions) or blanket page chevrons (which add noise). Native button activation, a 44px target, one-shot transform motion, live reduced-motion preference and bounded observer teardown are required. No new styling system, dependency, permission or automatic retry.

## Findings register

Severity describes user impact before remediation; source-confirmed limitations are not live reproductions.

| ID | Page/component | Affected role | Observed problem / classification | Severity | Improvement and disposition | Complexity | Verification method |
|---|---|---|---|---|---|---|---|
| H4-U01 | Documents `_results.blade.php` | Member, admin | **Confirmed source defect:** workspace mode replaced pagination with “Showing the first … Refine search” whenever later pages existed. Users could not browse those pages through the interface. | High | **Fixed:** render the existing paginator in the workspace too. Preserve existing controller page sizes, permission-scoped queries and `withQueryString()` context. | Low | New pagination source guard; offline Blade syntax. Actual multi-page authorized GET/navigation remains H5 NOT EXECUTED. |
| H4-U02 | `filter-toggle.js`, mobile navbar filter sheet | Member, admin | **Confirmed interaction defect:** opening left keyboard focus on the background trigger; Tab could leave the sheet. | High | **Fixed:** focus the first visible sheet control; wrap forward/reverse Tab; preserve Escape return and unapplied values. Desktop popovers unchanged. | Low | New zero-network keyboard regression reproduced failure before fix; existing responsive filter/analytics fixture rerun. |
| H4-U03 | Document upload dropzone | Member, admin uploader | **Confirmed interaction defect:** the transparent native file input could receive focus without a visible dropzone outline; the wrapper-only `:focus-visible` rule missed it. | Medium | **Fixed:** visible `:focus-within` outline. File validation, chooser and XHR submission/replay owners unchanged. | Low | Authored markup/CSS browser regression failed before fix and passes after; upload-no-replay tests rerun. |
| H4-U04 | Long shared dialogs and active tab panels | All portal roles | **Requested enhancement:** transient scrollbars alone do not tell novice users that actionable content remains below. | Medium | **Implemented:** labeled, native-button chevron rail outside content; only meaningful vertical overflow, hide at bottom/when fitting, correct active scroller, restrained one-shot motion and live reduced-motion preference. | Medium | Seven-width real-runtime fixture, Enter/Space/click, fit/bottom/tab/lazy/resize, focus transfer, lifecycle teardown; ten dialog families at four phone widths; scoped axe. |
| H4-U05 | Dormant public request overlay | Public, if this legacy overlay is opened | **Optional consistency enhancement, not an active-route blocker:** this overlay lacked the upper-right close button already present on Contact. Existing public request links do not expose this dormant path. | Low | **Implemented:** named 44px close button through the existing `data-close` handler. No new opener, request type or submission path. | Low | Source guard; authored overlay and existing public dismissal runtime at seven widths with keyboard activation/focus return. |
| H4-U06 | Mobile filter sheet background exposure | Screen-reader users, member/admin | **Source-confirmed accessibility limitation:** unlike the shared modal owner, filter-sheet opening does not isolate the surrounding page from assistive technology. H4-U02 fixes keyboard containment, not virtual-cursor isolation. | Medium | **Deferred recommendation:** review shared overlay/inert ownership for filters, help sheets and stacked dialogs; preserve focus return, desktop behavior and other overlays' locks. Avoid a competing global inert implementation in this bounded patch. | Medium, cross-component | Source review confirmed missing isolation; manual AT impact NOT EXECUTED. Require synthetic stacked-overlay regression followed by separately authorized rendered keyboard/AT acceptance. |

No Critical finding was established in the inspected scope. This does not establish absence of critical defects in unexecuted workflows.

## Coverage and retained behavior

| Area | Inspected sources / assessment | Evidence boundary |
|---|---|---|
| Navigation and first-time discovery | `components/app-shell`, `sidebar-content`, public landing navigation, `portal-nav.js`, Documents folder browser. Visible labels, active `aria-current`, purpose titles, skip links, folder breadcrumbs and role-filtered destinations already exist. Preserve the approved breadcrumb-free portal headers. Public footer already has Back to Top; no duplicate floating control added. | Source review; offline sidebar Escape/focus and representative portal/Files layout checks. No live route/role-navigation acceptance. |
| Dialogs/drawers | Shared modal, `uim-confirm.js`, modal-reference/mobile-sheet styles and editor-tabs. Preserve existing sizing, safe Cancel focus, focus restoration, dirty confirmation, independent active-panel scrolling and tab value retention. New rail does not own open/close or form submission. | Ten-family phone fixture includes member create, document/request/committee/guest details, upload, roster, folder create/info; confirmation and workspace navigation remain excluded. |
| Forms | Login, member profile, admin members, shared upload and public Contact. Existing labels, optional-field wording, email types, password visibility/autocomplete and requirements, upload limits and progress are retained. `form-errors.js` provides linked errors/reveal and scoped nonsecret restoration; secret/file restoration remains excluded. No public registration route was found in `routes/web.php`; account-creation policy is not extended. | Source review; upload focus, public Contact validation/return/mocked success, source recovery guards. Real login, account creation, settings and upload outcomes NOT EXECUTED. |
| Actions/feedback | Shared icon-button requires an accessible label; empty-state uses real explanatory text; UI runtime guards submissions and dirty work. Existing pending/unknown copy does not infer a safe retry. No extra confirmations, unsupported Undo, automatic retries or disabled-action permission expansion. | Focused B2/B3/B5 and upload-no-replay guards; offline Contact/confirmation behavior. Real success/failure outcomes remain unaccepted. |
| Workflow guidance | Documents `_detail-modal`, committee-request `_details`, guest-request `_details`, document-request detail and request-workflow-help. Existing presentation names submitter, recorded stage/reviewer/approver, decision notes and next action; committee requests distinguish approval from completion and imported records retain their recorded path. Guest approval, queued mail, download and receipt are explicitly separate. | Current source review only for authoritative data and permission branches. No new data lookup, inferred assignment, transition or backend change. Role-specific end-to-end understanding remains H5/UAT. |
| Documents/attachments | Folder-card, list-row, results/filters, upload/detail and committee attachment viewer. Existing private route-based downloads, versions, expiry/revocation labels, file type/size, long names and visible Open/Download fallbacks remain. Unsupported preview formats avoid unnecessary byte fetching; image/load failures have explanatory fallback. | Source review and Files-card/long-name fixtures. Browser PDF-plugin failures, real authorization, missing binaries and expiry NOT EXECUTED. Pagination improvement does not alter data limits. |
| Search/tables/analytics | Header search, filter card/runtime, admin member list, results/filters, member/admin dashboards. Existing named search controls, active counts, Reset, sorting, result counts and no-results text are retained. Dashboard help distinguishes live totals from selected-period workload and overlapping signals. No decorative chart or new inferred metric added. | Source review plus responsive toolbar/filter/period/card fixtures; live result filtering and full tables across all roles NOT EXECUTED. |
| Responsive/accessibility | New guidance and public close run at **320, 375, 390, 430, 768, 1024, 1440px**. Additional existing fixtures cover portal/member layouts, Files cards, phone modals and simulated keyboard viewport. Reviewed new rail screenshots at 320/1440; it occupies its own row, not an overlay. | Synthetic HTML with actual production JS/CSS, not authenticated pages. Scoped automated axe checks cover the new scroll rail only. Manual NVDA/VoiceOver, high-contrast, true 200% zoom, all-screen contrast and usability sessions with novice council users NOT EXECUTED. |

## Scroll-discovery contract and placement assessment

- `public/js/pages/scroll-discovery.js` is lazy-loaded by the existing `ui.js` module registry; closed dialogs allocate no rail or observer until first opening. `init(scope)` is idempotent and `destroy(scope)` removes generated chrome, observers/listeners and temporary target attributes. Opening dynamically inserted dialogs initializes them too. Page hide suspends work; page show resumes visible roots. Detached roots are pruned on initialization.
- Shared modal bodies, active document/request/guest panels, folder-info content and simple document disclosures are candidates. Only visible CSS `auto`/`scroll` regions with at least 80px height and over 24px **natural** overflow qualify; the deepest candidate with remaining content is chosen. The 44px reserved row is excluded from natural-overflow calculations to prevent self-created overflow loops.
- The button scrolls about 70% of the owning viewport; no document-wide scroll or consequential request is dispatched. At the bottom the button hides while the reserved row stays stable. If it owned focus, focus moves to the scroller without a jump. A fitting panel has neither button nor reserved row.
- `ResizeObserver` tracks only changed observed targets; measurements are coalesced to animation frames. Scoped mutations, captured image loads, modal/tab/result events and window resizing cover content changes without polling or per-field handlers. Observers are disconnected while dialogs are closed.
- Apply automatically to shared long modals/bottom sheets, not confirmation dialogs, workspace/Locations navigation, every dashboard card or the ordinary page viewport. The Documents main pane already has its dedicated navigation/scroll geometry and now a paginator; no floating overlay is added there. Dashboard/workflow page sections use ordinary page flow, so no redundant cues are added.
- Custom bounded panels can opt in using a `[data-scroll-discovery]` host and `[data-scroll-region]` descendants, with a layout reserving the generated sibling row. This API is available but no blanket new page opt-ins are made. Public custom overlays retain B5 ownership; their content-driven layout is not reparented for this feature.
- Motion is a single 520ms, 3px transform hint per opening; no continuous bounce. Reduced motion disables the hint and uses immediate scrolling. Styling reuses existing forest/ivory tokens, with no library, network request, hosting infrastructure or dependency added.

## Verification

- Graph query attempted: configured graph JSON absent; no regeneration.
- **PASS — new browser regressions:** `h4-scroll-discovery.mjs`, `h4-filter-keyboard.mjs`, `h4-public-close.mjs`, `h4-upload-focus.mjs`. Scroll includes scoped axe WCAG A/AA checks (zero violations in the new rail), Enter/Space/click, dynamic content, reduced/normal motion, resize, UIMPage teardown/re-init and no unnecessary ordinary-page indicator.
- **PASS — existing zero-network/browser fixtures rerun:** `mobile-bottom-sheets.mjs` (expanded with real scroll guidance across 40 layouts), `mobile-analytics-filter-sheet.mjs`, `b5-public-contact.mjs`, `b5-contact-visual.mjs`, `documents-cards-offline.mjs`, `member-workspace-layout.mjs`, `workspace-reference-offline.mjs`. Public submissions are mocked, not sent.
- **PASS — 38 focused Node source/unit checks:** `h4-public-close.test.mjs`, `h4-document-pagination.test.mjs`, `modal-reference-source.test.mjs`, `b5-public-contact-source.test.mjs`, `b2-error-status-source.test.mjs`, `b3-source.test.mjs`, `upload-no-replay.test.mjs`, `blade-inline-slot-source.test.mjs`, `documents-workspace-source.test.mjs`.
- **PASS — syntax/quality:** standalone vendor-autoload Blade compilation with component tags disabled and PHP parsing for the four edited views, no app boot; Pint dirty check; whitespace check. Component-tag expansion and database-backed view rendering are not asserted by this syntax check.
- **PASS — production asset build:** `npm run build -- --config /tmp/opencode/h4-audit.vite.config.mjs`, importing the existing Vite config with `envDir` set to an external empty/nonexistent directory, `publicDir:false`, and external `outDir`. Output remains `/tmp/opencode/h4-audit-build`; no generated assets committed. Existing optional `fontaine` fallback warning remains; no package installed. Vite entries do not bundle the static public page modules, which are exercised directly by browser fixtures.
- Initial new regressions failed before their corresponding fixes. An extended axe attempt failed because the fixture used `browser.newPage()`; it was corrected to an explicit context and rerun successfully. No failed application operation was replayed.

## H5 handoff / unexecuted acceptance

### Dashboard screenshot follow-up (21 November)

On the owner's follow-up request, Committee workload's long subtitle/explanation/date
guidance moved into a named existing info-popover; the bars, zero-work rows and filter
owner remain unchanged. Admin attention KPIs now use three columns on ordinary desktops,
five at 1500px+, two below 1001px and one through 360px; phone labels span below their
icon/value to avoid breaking words. Other dashboard/metric explanations remain available.

Dashboard Audit trail now pages operational request/document events six at a time with
Previous/Next, not just the former six-per-source snapshot. A bounded UNION selects ids
before eager loading that page. Timestamp/source/id ordering is stable for equal times;
`activity_page` retains dashboard query context and returns to `#dashboard-audit-trail`.
Existing executive personal-request-only scope and admin request-registry/document-event
scope are retained. This is not a new security-ledger viewer, permission or retention rule.
Offset pagination is not a historical snapshot: concurrent new events may shift pages.

Focused SQL-pretend tests run without app boot or PDO; nine-width synthetic rendering
checks KPI label widths and info open/Escape. These are not MariaDB execution or
authenticated historical-feed acceptance. No live operation is implied.

Preserve the H5 matrix in `HOSTINGER_IMPLEMENTATION_PLAN.md`: fresh independently authorized synthetic MariaDB target, role/CSRF/session/proof and three-stage flows, version/grant/guest paths, audit/storage faults, bounded ZIPs, cron/queue/contention/SMTP/process behavior and backup recovery. None ran here.

On that approval, include actual multi-page Files browsing with search/filter/back history, active-record dialogs for each role, stacked overlays and manual AT isolation (H4-U06), real mobile keyboards, 200% zoom, full-page contrast and novice-user task completion/recovery. Fixtures and source checks cannot settle those gates. Production remains **NO-GO**; no live database operation, H5 run, infrastructure change, push, deploy or destructive housekeeping occurred.
