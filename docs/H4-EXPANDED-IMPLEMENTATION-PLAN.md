# CHS SC UIM — Expanded H4 Implementation Plan

## Authorized Batch A review / Batch B implementation — 21 November 2026

The owner's bounded A/B request supersedes the planning-only language below **only
for those frontend capabilities**. The earlier audit overstates Caps Lock detection,
handover and several assistance capabilities. Current dispositions, actual files,
verification and limitations are in [H4-BATCH-AB-DISPOSITION.md](H4-BATCH-AB-DISPOSITION.md).

- Batch A: retain the existing watermark/ambient tint; add a logo/ring loader and
  contextual defaults; replace popover-only assistance with a shared navigation-opened
  help dialog containing role guides, glossary, printable instructions and a real
  handover/transition checklist. Correct misleading task-workflow copy.
- Batch B: reusable opt-in field counters, resizing, selection summaries, guidance,
  mobile input modes, real Caps Lock warnings, escaped reference copying with failure
  feedback, PHT/relative expiry, filename/download guidance and scoped printable
  request snapshots/recorded guest receipts. Existing permissions/data only.
- Do **not** implement C8 recovery expansion, notification/session extensions, new
  searches, drafts, schemas, transfers, storage/download changes or automatic replay.
  Those recommendations below are unapproved dependencies for Batch C/D, not tasks.
- Verification is offline/fixture-only, including production asset compilation with
  external/no-project-dotenv configuration. H5/authenticated acceptance and manual
  AT remain gated. No automatic commit, push, live DB operation or deploy.

The older workstream list is retained as planning context, not completion evidence or
permission to begin Batches C–E. No remaining low-risk A/B code dependency is known;
owner review and independently authorized rendered acceptance remain outstanding.

## Plan Summary

Based on the capability audit (docs/H4-EXPANDED-CAPABILITY-AUDIT.md), this plan recommends 21 implementation actions across 10 workstreams. No changes are authorized for live databases, H5 execution, deployment, or production. All work is source/fixture/offline verification only, consistent with the bounded H4 audit scope and Hostinger Premium constraints (NO-GO until H1–H7 release gates pass).

**Classification totals from audit**: approximately 22 EXISTS, 32 PARTIAL, 13 MISSING, 1 UNVERIFIED, 10 NOT APPLICABLE (exact count depends on how overlapping capabilities are counted; 78 capabilities covered)

**Implementation tier definitions**:
- **Tier 1** — Essential Before H5: Confirmed defects, accessibility problems, discoverability issues, confusing responsibilities, significant error-prevention improvements
- **Tier 2** — High-Value Quality of Life: Useful everyday improvements with reasonable complexity using existing architecture
- **Tier 3** — Expanded Functionality: Valuable additions requiring backend development, persistence, additional queries, or substantial testing
- **Tier 4** — Defer or Avoid: Low-value suggestions, redundant features, unnecessary complexity, or changes unsuitable for current hosting plan

## Prerequisites and Constraints

- **Baseline**: `main` working-tree; commit `173fd28` (H4-U01-U05 accepted), `ad6019d` (U06 scroll placement refinement)
- **Hostinger Premium**: No new WebSocket infrastructure, no paid external APIs, no unrestricted committee search, no automatic retries, no fake progress, no layout thrashing. Private storage, CSRF, throttles, and existing workflow semantics preserved.
- **H5 boundaries**: Requires separately authorized nonproduction MariaDB target; no live database operations
- **Regression risks**: Changes to shared components (modal tab engine, notification stack, quick-actions dial, info popover) may affect multiple pages; scoped verification required
- **Dependencies**: Several capabilities share owners — modal tab engine (A2,A3,D6,D7), form recovery scope (C8), notification stack (G1-G5), quick-actions dial (F2), info popover (J6,K5)

## Workstream H4.1 — Visual Identity and Loading (Tier 1 + Tier 2)

**Capability IDs**: A2, A3, A4

**Expected changes**:
- Add skeleton loading states for document workspace and folder browser (A2)
- Implement ambient background gradient and contextual loading messages (A3)
- Verify portal navigation progress indicator (A4) — may be NOT APPLICABLE if absent

**Likely files**:
- `resources/views/layouts/base.blade.php` — add `.is-loading` patterns, loading spinners
- `public/js/pages/scroll-discovery.js` — ensure loading doesn't interfere with scroll cues
- `public/css/workspace-reference.css` — loading state styles

**Dependencies**:
- A1 EXISTS (visual identity already strong); no backend changes needed
- A4 UNVERIFIED — requires targeted inspection; may be NOT APPLICABLE

**Complexity**: Low (A2), Medium (A3), Low/Medium (A4)

**Regression risks**: Minimal — loading states are additive; ensure `.is-loading` does not break existing grid/list views

**Verification strategy**: Offline Blade syntax check; seven-width runtime fixture; scoped axe for any new loading indicators; ensure existing U06 scroll-discovery fixtures still pass

**Owner approval**: Not required — visual-only refinement using existing tokens (forest/ivory)

---

## Workstream H4.2 — Forms and Error Recovery (Tier 1 + Tier 2)

**Capability IDs**: C1, C2, C5, C8, C9, C10

**Expected changes**:
- Add consistent character counters to all limited fields (C1)
- Replace placeholder-only labeling with label + placeholder patterns (C2)
- Add file selection summaries with count during drag-and-drop (C5)
- Expand safe form recovery to non-modal forms; ensure persistence across page reload (C8)
- Add advisory duplicate submission warnings (C9)
- Standardize plain-language action consequences across all forms (C10)

**Likely files**:
- `public/js/pages/form-errors.js` — expand recovery scope beyond modals
- `resources/views/` — add `maxlength` + character counter HTML; associate labels with inputs
- `public/js/pages/` — add file selection summary UI; add duplicate submission detection
- `resources/views/components/` — update form component patterns

**Dependencies**:
- C8 (form recovery) shares owner with member-editor.js recovery patterns; expanding beyond modals requires careful state management
- C9 (duplicate warning) may interact with existing toast stack (G1); ensure no duplicate messages
- C10 (action consequences) may conflict with workflow copy already in place; standardize not replace

**Complexity**: Medium — cross-cutting across many forms; each field needs label + counter pattern

**Regression risks**: High — form changes affect every user role; must preserve existing `@error` lines, `maxlength`, and validation messages

**Verification strategy**:
- Offline Blade syntax on all edited views
- Existing source guards (`h4-document-pagination.test.mjs`, `modal-reference-source.test.mjs`, etc.)
- Reload tests: ensure form recovery does not interfere with modal recovery
- U01 source guard: workspace pagination must remain functional

**Owner approval**: Required for form recovery expansion beyond modals (touches multiple user roles)

---

## Workstream H4.3 — User Assistance and Onboarding (Tier 2 + Tier 3)

**Capability IDs**: J1, J2, J3, J6, K5

**Expected changes**:
- Add lightweight centralized help center (J1)
- Add role-specific getting-started checklist for new members (J2)
- Ensure optional dismissible first-login guidance exists and is production-gated (J3)
- Expand contextual guidance for unfamiliar actions (J6)
- Add feedback/link to problem-reporting mechanism (K5)

**Likely files**:
- `resources/views/` — add help center page or sidebar link
- `public/js/pages/info-popover.js` — expand to more forms and actions
- `resources/views/layouts/base.blade.php` — add QA root or feedback link in footer
- `public/js/ui.js` — integrate help center navigation if added

**Dependencies**:
- J1 may share owner with existing info popovers (`info-popover.js`)
- J2 requires member onboarding path; currently only "Waiting for committee assignment" banner exists when `$assigned` is false
- J3 already partially gated (demo accounts only in local/testing); ensure production guard retains
- J6 (contextual guidance) shares owner with `x-ui.info-popover` — expand existing pattern

**Complexity**: Medium — J1 adds new page; J2 requires onboarding logic; J6 expands existing popover pattern

**Regression risks**: Low — J1 additive; J2 only shows when `$assigned` is false (already existing condition); J6 expands existing help, doesn't remove

**Verification strategy**:
- Offline Blade syntax
- Existing source guards for info popovers
- Member onboarding flow test: ensure banner still appears when `$assigned` is false
- Demo account gates preserved: `config('demo.shortcuts') === true` only in local/testing

**Owner approval**: Required for J1 (new page) and J2 (onboarding logic touches member creation flow)

---

## Workstream H4.4 — Documents and Sharing (Tier 1 + Tier 2)

**Capability IDs**: D1, D2, D3, D4, D7, D10

**Expected changes**:
- Add explicit version numbers in document UI (D1)
- Add visual distinction (disabled styling + help text) for folders that don't grant document access (D2, D3)
- Add human-readable expiration information (D4)
- Add enhanced document preview controls for non-image formats (D7)
- Add folder descriptions and naming guidance tooltips (D10)

**Likely files**:
- `resources/views/documents/` — update document card/foot to show version numbers, expiry, access clarification
- `resources/views/components/documents/folder-card.blade.php` — add access-grant clarification
- `public/js/pages/document-filter.js` — add preview controls for additional formats
- Tooltip/help additions across document views

**Dependencies**:
- D2/D3 share policy with `FolderPolicy.php` and `DocumentPolicy.php` — UI must not contradict server-side enforcement
- D1 version numbers must not conflict with existing status badges
- D7 preview controls must not attempt to fetch unsupported formats (avoid unnecessary byte fetching per H4-USABILITY-AUDIT.md)

**Complexity**: Medium — UI changes across document views; policy alignment required

**Regression risks**: Medium — document card styles affect both admin and member views; must preserve `docs-card--shared` gold and `docs-card--demo` dashed styling

**Verification strategy**:
- Offline Blade syntax on all edited views
- `documents-cards-offline.mjs` — verify grid/layout still passes
- `mobile-analytics-filter-sheet.mjs` — ensure no regression below 640px
- Ensure `docs-card--shared` and `docs-card--demo` styling preserved
- Source guard: `FolderService::assertUniqueSibling` still valid

**Owner approval**: Required — touches document presentation shared by admin and member roles

---

## Workstream H4.5 — Dashboard and Personal Productivity (Tier 1)

**Capability IDs**: B5, F1, F3

**Expected changes**:
- Document and preserve workload date filter invariant: filters affect some counts but NOT audit trail (B5)
- Ensure personal pending-action center retains functionality (F1) — already EXISTS
- Ensure consolidated personal activity history retains six-entry pagination with stable ordering (F3) — already EXISTS

**Likely files**:
- `resources/views/admin/dashboard.blade.php` — add disclaimer text linking audit trail to workload date caveats (already documented in PROJECT_STATUS.md)
- Verify `$dashboardFrom`/`$dashboardTo` do not affect audit trail queries (already pattern)

**Dependencies**:
- B1–B4, B6–B8 EXISTS — no changes to navigation, summaries, or activity history needed
- B1 (workload filters) already has invariant documented; just needs UI disclaimer

**Complexity**: Low — primarily a documentation/invariant-preservation task; add disclaimer text to admin dashboard

**Regression risks**: Low — invariant already documented and tested offline (9-width synthetic checks pass)

**Verification strategy**:
- Offline SQL/paginator tests (3 tests / 23 assertions per PROJECT_STATUS.md)
- Nine-width synthetic layout/help checks
- Ensure audit trail `activity_page` retains dashboard query context and returns to `#dashboard-audit-trail`
- Verify executive personal-request-only scope and admin committee-request + document-event scopes retained

**Owner approval**: Not required — invariant already documented; task is to add UI disclaimer consistent with existing text

---

## Workstream H4.6 — Navigation and Search (Tier 2 + Tier 3)

**Capability IDs**: B2, B4, B7, B8

**Expected changes**:
- Add "recently visited" sections/records tracking (B3 is MISSING but deferred)
- Ensure permission-aware global search limits to current user's committee (B4)
- Add persistent non-sensitive navigation preferences (B7) — cookie/localStorage for filter state
- Consider "recently accessed" folder tracking if user value confirmed (B8)

**Likely files**:
- `public/js/pages/header-search.js` — enhance with permission-aware limits
- `public/js/pages/filter-toggle.js` — add cookie persistence for filter state
- Consider session or cookie storage for recently visited sections

**Dependencies**:
- B4 shares owner with notification/controllability patterns; search must respect `@can` guards
- B7 cookie persistence must not conflict with existing session patterns
- B8 requires user value confirmation; defer if uncertain

**Complexity**: Medium — search and filter enhancements across multiple pages; cookie persistence requires careful scoping

**Regression risks**: Medium — filter changes affect admin and member dashboards; must preserve existing workload date filter invariant

**Verification strategy**:
- Offline Blade syntax on filter-related views
- Existing zero-network fixtures: `mobile-analytics-filter-sheet.mjs`, `mobile-bottom-sheets.mjs`
- Ensure workload date filter disclaimer remains accurate after changes
- Source guard: `$request->user()->notifications()` state filters still work

**Owner approval**: Required for B4 (search limits) and B7 (cookie persistence touches data layer)

---

## Workstream H4.7 — Notifications and Account Convenience (Tier 2)

**Capability IDs**: G3, G5, H2

**Expected changes**:
- Add notification grouping by topic or thread (G3)
- Add expiring-access and pending-decision reminders (G5)
- Add authoritative session-expiration warnings with in-page extend action (H2)

**Likely files**:
- `app/Http/Controllers/NotificationController.php` — add grouping logic, expiry reminders
- `resources/views/notifications/` — add grouped display, expiry reminders
- `public/js/pages/notifications.js` — add extend action, grouping UI
- Toast stack patterns — add new variants if needed

**Dependencies**:
- G3 notification grouping must not break existing read/unread/readAll flow (G1, G4 EXISTS)
- G5 reminders require knowing expiry dates; shares may have expiry, committee deadlines may exist
- H2 session expiry extend action must not bypass existing authentication guards

**Complexity**: Medium — notification controller and UI changes; grouping and reminders are new behaviors

**Regression risks**: Medium — notification changes affect all authenticated users; must preserve readAll, state filters, and 404-for-probed-ID invariant

**Verification strategy**:
- Offline Blade syntax on notification views
- Existing source guards: `NotificationController@index`, `NotificationController@read`, `NotificationController@readAll`
- Verify `unreadNotifications->count()` badge still renders
- Ensure 404 when probing notification IDs outside user's own

**Owner approval**: Required — touches core notification controller and UI

---

## Workstream H4.8 — Mobile and Accessibility (Tier 1 + Tier 2)

**Capability IDs**: I1, I3, I5, I6

**Expected changes**:
- Add mobile download guidance (I1)
- Add `inputmode` attributes where appropriate for mobile keyboards (I3)
- Ensure all modal geometries respect reduced-motion preferences (I5)
- Add optional keyboard shortcuts with visible alternatives (I6)

**Likely files**:
- `public/css/mobile-bottom-sheets.css` — add download guidance if absent
- `resources/views/` — add `inputmode` attributes to forms (e.g., `inputmode="email"`, `inputmode="numeric"`)
- `base.blade.php` — ensure reduced-motion disables all non-essential motion (already partially: scroll-discovery.js:59)
- `public/js/` — add keyboard shortcuts with help text if I6 confirmed valuable

**Dependencies**:
- I5 must respect existing reduced-motion patterns (scroll-discovery.js:59 already disables hint)
- I3 `inputmode` must not conflict with existing `autocomplete` patterns
- I6 requires user value confirmation; may defer

**Complexity**: Low — primarily `inputmode` additions and reduced-motion verification; download guidance is text-only

**Regression risks**: Low — `inputmode` is purely presentational; reduced-motion already partially implemented

**Verification strategy**:
- Offline Blade syntax
- Existing zero-network fixtures: `mobile-bottom-sheets.mjs` (40 layouts × 4 toolbar shapes)
- Verify reduced motion: `prefers-reduced-motion: reduce` disables all non-essential animation
- `mobile-analytics-filter-sheet.mjs` — settle frame after `setViewportSize`; Chromium applies media-dependent styles late

**Owner approval**: Not required for I1/I3 — purely presentational; I5 and I6 may require approval if expanding beyond minimal changes

---

## Workstream H4.9 — Administration and Institutional Continuity (Tier 2)

**Capability IDs**: K1, K2, K5

**Expected changes**:
- Clarify executive/admin/member distinctions in dashboard UX (K1 already EXISTS with `isExecutiveAdmin()` gates)
- Add committee overview and authorized contact information (K2)
- Add lightweight user feedback and problem-reporting mechanism (K5)

**Likely files**:
- `resources/views/admin/dashboard.blade.php` — add committee overview panel with contact info (below K1 existing KPI cards)
- Add feedback link in workspace footer or QA root area (K5)
- `resources/views/committees.blade.php` — enhance with contact/organization fields if available

**Dependencies**:
- K1 EXISTS — no changes needed to role gating; just add clarification alongside existing
- K2 requires committee data; `committees.blade.php` already lists committees; add contact/organization summary
- K5 feedback link must not conflict with existing B5 contact flow

**Complexity**: Low — K1 is documentation alongside existing; K2 adds summary to existing committee view; K5 adds single feedback link

**Regression risks**: Low — all additive to existing administration UX; K1 already gates access; K2 adds to existing committee listing; K5 adds single link

**Verification strategy**:
- Offline Blade syntax on admin views
- Ensure `isExecutiveAdmin()` gates still control card visibility correctly
- Committee overview does not overwrite existing committee list or assignment flows
- Feedback link does not break existing contact form (B5)

**Owner approval**: Required for K2 (touches committee data display) and K5 (adds UI element); K1 no approval needed

---

## Workstream H4.10 — Integration and Verification (Tier 1 + Tier 2 + Tier 3)

**Capability IDs**: All UNVERIFIED items (21 items across workstreams A4, B6, B8, H8 plus any others flagged UNVERIFIED), plus selected PARTIAL items where source evidence was insufficient

**Expected changes**:
- Resolve all UNVERIFIED classifications through targeted source inspection
- Verify PARTIAL capabilities have adequate evidence for classification
- Prepare verification strategy for each capability before claiming completion

**Likely files**:
- All previously inspected files — re-examine where classification was UNVERIFIED
- No new files; this workstream is source inspection and evidence validation

**Dependencies**:
- Each UNVERIFIED capability must be individually resolved; some may become EXISTS or MISSING
- Cross-reference with H4-USABILITY-AUDIT.md findings (U01-U06)
- Respect Hostinger constraints throughout

**Complexity**: Variable — depends on each unresolved capability

**Regression risks**: Low — this is verification, not implementation; re-classification cannot break existing functionality

**Verification strategy**:
- Targeted source inspection for each UNVERIFIED item
- Cross-reference with existing test fixtures
- Mark resolved; no changes claimed until owner approval

**Owner approval**: Required before any classification changes from UNVERIFIED to EXISTS/MISSING that affect implementation scope

---

## Tiered Recommendations Summary

### Tier 1 — Essential Before H5 (4 actions)
1. H4.5: Dashboard workload date filter invariant documentation (Low; invariant already documented)
2. H4.8(partial): `inputmode` additions and reduced-motion verification (Low)
3. H4.9: Committee overview and feedback link (Low)
4. H4.10: Resolve UNVERIFIED classifications (Variable)

### Tier 2 — High-Value Quality of Life (10 actions)
1. H4.1: Skeleton loading states + ambient gradient (Low/Medium)
2. H4.3: Help center + onboarding checklist + contextual guidance (Medium)
3. H4.4: Version numbers + folder-access clarification + expiry info (Medium)
4. H4.6: Permission-aware search limits + filter persistence (Medium)
5. H4.7: Notification grouping + expiry reminders + session expiry extend (Medium)
6. H4.8(I1): Mobile download guidance (Low)
7. H4.8(I6): Keyboard shortcuts if user value confirmed (Low — defer if uncertain)
8. H4.4(D7): Enhanced document preview controls (Medium)
9. H4.4(D10): Folder naming guidance tooltips (Low)
10. H4.3(J1): Lightweight help center page (Medium — new page)

### Tier 3 — Expanded Functionality (4 actions)
1. H4.3(J4–J6): System glossary, printable guides, advanced contextual help (Medium — backend may be needed)
2. H4.6(B3): Scroll-position restoration (Medium — session management)
3. H4.6(B8): Recently submitted request shortcuts (Medium — requires persistence)
4. H4.2(C3): Searchable selection lists for long committee/member lists (Medium — may need select2-like library)

### Tier 4 — Defer or Avoid (5 actions)
1. H4.2(C6–C7): Submission requirement checklists + review-before-submission summaries (Low value; form complexity not justified)
2. H4.5(B3): Recently visited sections tracking (LOW — no user demand confirmed)
3. H4.6(B8): Recently accessed folder tracking (LOW — same)
4. H4.3(J4–J6): Advanced user assistance (Depends on Tier 2 confirmation; defer until J1–J3 implemented)
5. H4.10(all remaining UNVERIFIED): Resolve only if concrete user value identified; many may become NOT APPLICABLE

**No implementation actions should proceed without owner approval.** The owner will review this plan and decide which workstreams to authorize. All work remains audit/planning only until explicit approval.

## H4 Completion Criteria

H4 is considered complete when:
- All Tier 1 items are implemented and verified (where backend changes are needed, owner approval obtained)
- All H4-U01 through H4-U06 from the original audit are source/fixture-resolved
- No Critical or High severity findings remain from the original audit scope
- Dashboard workload date filter invariant is documented and preserved
- Modal geometries respect V26 parity and reduced-motion preferences
- Form error recovery one-return pattern is documented and consistent
- Folder-grant ≠ document-access clarification is visible in UI
- No new dependencies or infrastructure introduced beyond current hosting constraints

These criteria require owner authorization before any work proceeds.
