# CHS SC · UIM — Autonomous Admin UI/UX Fixes and Fulfillment Review

## Purpose

Run this task autonomously from the current verified codebase.

The goal is to fix the client-observed UI/UX issues below, investigate the post-approval document fulfillment flow, verify all affected behavior, and record **all findings, changes, test results, blockers, and final conclusions directly in this same Markdown file**.

Do not create a separate summary unless useful. Treat this file as the primary execution record.

Do not commit, push, or deploy.

---

# Operating Rules

- Preserve all existing RBAC, policies, committee isolation, workflow transitions, private document storage, CSP, and server-side authorization.
- Do not change business rules merely to make the UI easier.
- Do not weaken permissions or security.
- Do not redesign unrelated areas.
- Use the existing CHS SC · UIM visual language.
- Prefer compact, professional, institutional UI.
- Update stale browser tests only when current product behavior is correct.
- If a genuine workflow gap is found, document it before making a major workflow change.
- Continue autonomously through implementation and verification unless a change risks real data, requires unavailable credentials/services, or needs an explicit product decision.

---

# 1. Move Search to the Page Header

For sections that currently place search inside the Filters panel:

- move the primary search field into the page/header area;
- keep advanced filters inside the filter panel;
- make the search placeholder/context dynamic to the current section.

Examples:

- Search documents
- Search document requests
- Search guest requests
- Search members
- Search committee requests

Requirements:

- search remains scoped to the current section only;
- do not create a global cross-module search;
- preserve existing query/filter behavior;
- make the header search responsive and visually consistent.

---

# 2. Redesign Council Roster

The current Council Roster layout is too sparse and visually weak.

Redesign it into a useful, professional roster interface using existing data.

Prefer a compact responsive card/list or structured table showing relevant existing information such as:

- member name;
- email where appropriate;
- position;
- committee;
- active/inactive status;
- available authorized actions.

Requirements:

- do not expose information that current authorization does not permit;
- desktop, tablet, and mobile must all be usable;
- avoid oversized empty cards/rows;
- maintain visual consistency with the rest of the admin portal.

---

# 3. Fix Scroll Trapping Across the System

Audit the application for areas that prevent normal vertical scrolling when the mouse pointer is over them.

Pay particular attention to:

- tables;
- table wrappers;
- cards;
- filters;
- modals;
- list containers;
- horizontally scrollable elements.

Requirements:

- mouse wheel/touchpad should continue scrolling the page normally;
- horizontal table scrolling may remain where needed;
- horizontally scrollable components must not trap vertical wheel movement;
- modal internal scrolling should work naturally;
- test desktop, tablet, and mobile.

---

# 4. Fix Status Pills / Badges

Audit status pills across the system.

Known issue:

- labels such as `Declined` can extend outside the pill.

Normalize:

- padding;
- line height;
- icon spacing;
- flex alignment;
- min/max width;
- white-space behavior.

Apply consistently to:

- document requests;
- committee requests;
- guest requests;
- documents;
- other shared status components.

All text must remain inside the pill at supported widths.

---

# 5. Fix Sidebar/Layout Shift When Modals Open

Opening a modal currently causes the sidebar or page layout to adjust/shift.

Investigate:

- scrollbar compensation;
- body overflow;
- fixed/sticky positioning;
- modal padding;
- viewport width changes.

Fix so that:

- sidebar does not resize or jump;
- topbar does not move;
- main content does not shift horizontally;
- body scroll lock still works correctly while the modal is open.

---

# 6. Remove the Shortcuts Card

Remove the redundant dashboard/admin `SHORTCUTS / Manage` card containing items such as:

- Site content
- Committees
- Member accounts

Requirements:

- remove only the shortcut card;
- do not remove the actual destinations;
- retain sidebar/navigation access;
- remove now-unused markup/styles only if safe.

---

# 7. Normalize All Filter Layouts

Audit every filter panel across the admin/member system.

Known problems:

- excessive vertical padding;
- large unused blank areas;
- inconsistent field widths;
- uneven vertical alignment;
- checkboxes positioned awkwardly;
- Reset and Filter buttons misaligned;
- inconsistent wrapping.

Create a consistent responsive filter pattern.

Desired behavior:

- compact spacing;
- aligned labels and controls;
- sensible widths;
- dates/selects line up cleanly;
- checkboxes align naturally;
- Reset and Filter actions have consistent placement;
- tablet/mobile wrapping remains clean;
- no oversized empty regions.

Keep all existing filter functionality unchanged.

---

# 8. Redesign Guest Request Details Modal

The guest-request modal is currently too long, dense, and difficult to scan.

Redesign the presentation without changing workflow or authorization.

Suggested information hierarchy:

## Request Summary
- reference;
- status;
- committee;
- requester information only where authorized.

## Imported Request Information
- position category;
- specified position;
- document type(s);
- project title;
- finalization status;
- document link.

## Verification / Recipient Confirmation
Show only when relevant.

## Review / Approval
Show stage, configured officer, decision controls, notes, and related workflow information.

## Fulfillment / Delivery
Show only when relevant to the current state.

## Activity / History
Use a compact readable timeline.

Requirements:

- clear hierarchy;
- less unnecessary vertical space;
- sensible `max-height`;
- internal modal scrolling;
- accessible close action;
- responsive on mobile/tablet;
- opening the modal must not shift the sidebar/layout;
- preserve all guest identity/privacy rules.

---

# 9. Investigate Post-Approval Document Attachment / Fulfillment

Answer this client question:

> After the Facilitating Officer approves a document/request, where does the authorized user attach the final document that will be sent to the requester?

Before implementing anything, trace the actual codebase.

Inspect:

- routes;
- controllers;
- workflow services;
- policies;
- Blade views;
- migrations;
- models;
- private storage handling;
- document requests;
- prepared documents;
- guest requests;
- fulfillment fields;
- delivery grants;
- receipt/acknowledgement;
- existing tests.

Determine which situation is true.

## A. Functionality already exists

If an existing upload/attach/preparation flow already exists:

- identify who performs it;
- identify at what workflow state;
- identify the exact page/button/modal;
- verify the UI exposes it clearly.

If it exists but is hard to discover, improve the UI so the next action is obvious after approval.

## B. Backend support exists but UI is missing

Implement the smallest correct UI that exposes the existing secure capability.

Do not create a new business workflow if the backend already defines one.

## C. Functionality genuinely does not exist

Do not immediately add an arbitrary upload field.

First document:

- current workflow;
- missing capability;
- intended authorized role;
- appropriate stage for final-file attachment;
- storage/security implications;
- audit/history expectations;
- delivery behavior;
- receipt/acknowledgement behavior.

Then implement only if the correct solution is clear from existing architecture and does not require a new product-policy decision.

The final design must not expose private files through public storage URLs.

---

# 10. Responsive and UI Verification

After implementation, verify affected screens at minimum at:

- 390px
- 768px
- 1440px

Check:

- header search placement and section scope;
- filter layouts;
- Council Roster;
- tables/cards scrolling;
- status pills;
- modal open/close behavior;
- sidebar stability;
- Guest Request modal;
- dashboard after shortcuts removal;
- direct links/actions touched by changes.

Verify:

- no horizontal overflow;
- no trapped vertical scrolling;
- no console/runtime errors;
- no CSP violations;
- no accessibility regression;
- no RBAC regression.

---

# 11. Testing

Run the relevant existing test suites and focused checks for the files/features changed.

At minimum, where applicable:

- focused PHP/feature tests;
- affected browser suites;
- responsive/UI browser tests;
- accessibility/keyboard checks;
- Pint;
- JS syntax/build checks;
- `git diff --check`.

Do not rerun unrelated expensive suites unless changes reasonably affect them.

If a test fails:

1. determine whether it is a real product defect, stale assertion, timing issue, fixture problem, or environment blocker;
2. fix only the actual cause;
3. never alter correct product behavior just to make an obsolete selector pass.

---

# 12. Autonomous Execution Record

Record all work directly below as it happens.

## Initial Assessment

- Date/time: 2026-10-17 (session date; exact wall-clock time unavailable)
- Starting HEAD: `845cd330fdc0f006912c1baca23ece3e036620a8` (`feat: complete UIM remediation, QA hardening, and launch polish`)
- Worktree state: `main...origin/main [ahead 1]`; pre-existing modified/untracked `findings.md`, `progress.md`, `task_plan.md`, `artifacts/`, this review file, context/zip/patch artifacts, and `qa-audit/`. All treated as user work and preserved.
- Relevant pages/components inspected: `page-header`, shared filter-card and layout CSS, admin/member documents, requests, committee requests, guest requests/details/results, council roster, dashboard, member accounts, modal JS, routes, DocumentRequests/DocumentWorkflow/GuestDeliveries, policies/models/controllers.
- Initial risks/blockers: Default bootApp browser harness is destructive (`migrate:fresh`) and is not used. Used `UIM_TEST_EXISTING_SCHEMA=1` transaction-only PHPUnit fixture for rendered pages instead. No `.env`, credentials, production DB, or private files inspected.

Execution update: Discovery and implementation complete; final verification ongoing. Existing working-memory files `task_plan.md`, `findings.md`, and `progress.md` are also present from this session; this named document remains the required primary record.

## Findings

### Search/Header
- Findings: Search formerly sat inside filters across the target sections. `member/requests` has tab state in query; document list tabs carry `tab`; committee request pages preserve `overdue`. `header-search.js` now forwards the header term and any needed hidden context to the existing page-specific filter form, retaining its async fragment handling.
- Decision: Section-specific GET search controls in page-header actions; advanced controls stay in filters. Existing page form remains authoritative for route scope and query state; no global search.

### Council Roster
- Findings: `guest-requests/roster.blade.php` is the private admin-only roster page. It has one entry form and a sparse `document-share-row` list with name/email/committee/status; controller authorizes `manageMembers` and paginates 25 alphabetically. Roster entries are private guest-eligibility records, not public titles or member accounts.
- Decision: Preserve existing RBAC and private-data boundary. Redesign as a compact responsive table/list with name, email, committee, active status; keep save form and existing identity/committee uniqueness workflow. No new actions or data exposure.

### Scroll Behavior
- Findings: `html{scrollbar-gutter:stable}` and modal scroll lock already exist. `.table-scroll` is horizontally scrollable, so `overscroll-behavior:contain` blocked page-wheel bubbling; the external `public/css/ui.css` also overrides baseline shared styles. Modal panels need internal vertical scroll, but their containment should apply on y-axis only. Horizontal tabs/CMS nav likewise need x containment only.
- Decision: Changed both `public/css/ui.css` and `layouts/base.blade.php`: horizontal scrollers now explicitly set x containment/y auto and preserve touch panning; modal/preview vertical scrollers contain y only. Sidebar independent nav scroll is unchanged. Dedicated checks cover scroll declarations and browser page/modal behavior; actual physical mouse/touch device testing remains a manual item.

### Status Pills
- Findings: Shared `.status-badge` was non-wrapping and unconstrained; all document request/committee/guest/document badges use this shared component.
- Decision: Normalized in shared token CSS: inline flex center/gap, min/max width, line height, padding, wrapping, and fixed non-shrinking icon. Semantic status labels/colors remain untouched; regression test guards the contract and browser audit includes narrow cards.

### Modal / Sidebar Shift
- Findings: `uim-confirm.js` measured viewport delta, then padded body and fixed/sticky elements even when `scrollbar-gutter:stable` had already reserved the gutter. This duplicated padding on browsers honoring stable gutter.
- Decision: Runtime now checks computed `scrollbarGutter`; compensation is zero when stable gutter is present, and fallback compensation remains when not supported. `html.uim-modal-open` retains stable gutter; body padding-right is reset during lock so component inline padding cannot accumulate. Body scroll lock, focus/inert handling, nesting and restore continue unchanged. Playwright verified modal/sidebar geometry with no jump at target widths.

### Shortcuts Card
- Findings: Only matching “Shortcuts / Manage” card is `resources/views/admin/dashboard.blade.php` lines 102–110. Sidebar links and quick actions are separate.
- Decision: Remove only this card block; preserve all destinations/navigation and independent quick actions.

### Filter Layouts
- Findings: Search controls moved to header actions for eight scoped modules; the matching existing filter forms retain `q` hidden state and existing async/document filter modules. Responsive `.filter-grid` now uses auto-fit/minmax compact columns; actions wrap and stretch at mobile, span fields become full width on mobile, checkbox alignment is natural. Auto-submit committee selection remains active. Analytics/workflow-authority forms remain functionally unchanged; all existing filter-card uses inherit shared compact grid.
- Decision: Shared CSS-only normalization, no filtering business logic changes. Header search is page/section-specific and hands off to existing filter form JS, preserving tab/status/kind/committee/date/overdue query state. No global search.

### Guest Request Modal
- Findings: `guest-requests/_results.blade.php` renders one wide modal per visible guest request. `_details.blade.php` is a long, single stack mixing imported fields, approval actions, email verification, delivery attempts/grants, history and recovery. Status/role authorization is enforced via Blade `@can` and endpoint policy; CADS has tracking-only behavior, no document delivery.
- Decision: Reorganized `_details.blade.php` into request summary, imported information, files, review/approval, conditional verification, non-CADS fulfillment/delivery, and activity/history sections. Added bounded responsive modal, compact summary grid, sticky close footer, readable per-form separators, and responsive CSS. Every `@can`, action route, input, confirmation metadata, attachment controller route, private storage rule, guest privacy behavior, and CADS delivery exclusion is retained. Browser tests open the actual modal at widths and check close/focus/scroll.

### Post-Approval Fulfillment
- Existing workflow: Distinct workflows. For internal Document Requests, receiving committee may prepare an uploaded draft while request is pending using the request-detail modal; uploaded document follows the complete document workflow. When approved, `DocumentWorkflow` invokes `DocumentRequests::deliverPreparedDocument`, which shares the approved accessible document to requester committee and records delivery. Receiving side confirms receipt through a separate action. Regular requests may also be approved by directly sharing an existing approved, non-restricted document. For Guest Requests, request is reviewed and approved by configured officers; after email verification, authorized committee member picks an existing approved committee document in Guest Requests details and queues a private expiring link. Guest receives email link and separately confirms receipt via signed single-use receipt POST. CADS tracking does not deliver documents.
- Responsible role: Internal fulfillment preparation: active member of the request’s **target/owner committee** who has `prepare`/`decide` permission in the active committee context. (The request is `from_committee_key=requesting committee` → `to_committee_key=committee providing the file`; `prepare()` is gated against `to_committee_key`.) Guest delivery: authorized configured Facilitating Officer allowed by `GuestRequestPolicy::deliver`; not executive oversight. The configured FO approves the guest request itself, but does not necessarily upload a final file nor deliver internal request files.
- Stage: Internal attachment is created while request remains pending, in the request detail modal; after attachment it must pass draft → Project Head review → Facilitating Officer approval. The request is delivered only after document approval. Guest workflow queues delivery only once guest request is approved and requester email is verified.
- Existing upload/attach capability: Yes for internal document requests (`fulfillment_request_id` on secure document upload; private `documents` disk; policy `prepare`). Guest delivery selects an already approved document in Guest Requests detail; no arbitrary upload field is present there. Committee operational request attachments are submitted with request and are not equivalent to internal access-request fulfillment.
- Existing delivery mechanism: Internal access grant/share, with document available only through authenticated policy-checked routes; requesting committee separately confirms receipt. Guest delivery uses private signed, expiring, limited-use link; email receives link, then explicit signed one-time receipt confirmation.
- Gap found: Internal attachment exists but is offered while request is pending and described in generic text. After Facilitating Officer approves the document, request-detail copy is not an obvious “next step”; auto-delivery is implemented on document approval, conditional on request still pending, file availability, correct owner committee, non-restricted state, and actor permission. Guest UI is functionally there but its long modal makes sequencing/actions hard to discover. No backend business-rule gap identified; UI discoverability gap only.
- Decision / implementation: No new workflow/upload field and no server/business-rule changes. Existing preparation form now explicitly says upload a draft while request is pending, full document review/approval is required, and no public link should be sent. Existing prepared state instructs opening Documents → My Queue; when valid document approval completes the backend auto-shares it and requester committee separately acknowledges receipt. Guest detail now names the approved document selection, verified-email prerequisite, private expiring email link, and separate guest receipt. CADS stays tracking-only.

## Execution notes (2026-10-17)

- Targeted source discovery confirms all nine requested UI areas have existing source pages/components and reusable CSS primitives; no backend change currently indicated.
- Fulfillment trace source anchors: `routes/web.php` (guest delivery and member/admin request routes), `DocumentRequestPolicy::prepare`, `DocumentWorkflow::uploadDraft`, `DocumentWorkflow` approval transition, `DocumentRequests::deliverPreparedDocument`/`acknowledge`, `GuestRequestPolicy::deliver`, `GuestRequestController`, `GuestDeliveries`, and `guest-requests/_details.blade.php`.
- Finding: An initial PHP-only execution exposed a stale roster assertion expecting `field span-2` and a proposed Guest Review test that expected delivery UI before email verification; corrected tests to match current authorized behavior and new UI. The first standalone Browser UI audit exposed missing fixture data for the roster and CADS imported answers; added synthetic fixtures rather than weakening assertions.
- Finding: Existing build baseline emits a non-fatal Vite `fontaine` optional package warning (not introduced by this work). CSP/security route response tests remain enforced and pass.
- Final verification complete: safe focused PHP suites, synthetic snapshot Playwright, Pint/build/diff. No `bootApp`, destructive browser runner, UAT seed or UAT serve invoked.
- Safety note: `php scripts/uat.php check` returned “UAT verified” and implies `.env.testing` exists. Per repository security rule, this file was not read; no UAT seed/serve or private UAT credential access was done. `npm run test:responsive` was first invoked without opt-in and correctly refused; it was not rerun against an unverified database.

---

# 13. Changes Made

Record every meaningful modification.

| Area | File(s) Changed | What Changed | Reason |
|---|---|---|---|
| Header search | `resources/views/components/page-header.blade.php`, `resources/views/admin/{documents,requests,committee-requests,members}.blade.php`, `resources/views/member/{documents,requests,committee-requests}.blade.php`, `resources/views/guest-requests/index.blade.php`, `public/js/ui.js`, `public/js/pages/header-search.js` | Added responsive section-scoped search controls in header action region, routed Enter/submit into the existing advanced-filter form and async/fragment behavior, synced retained query values and tab/status/overdue state | Move primary search into header without cross-module/global search or losing current filter functionality |
| Council Roster | `resources/views/guest-requests/roster.blade.php`, `resources/views/layouts/base.blade.php` | Compact private roster table, responsive stacked mobile rows, explicit Active/Inactive state; kept existing upsert form and pagination | Improve scanability while preserving private roster/RBAC |
| Scroll/layout | `resources/views/layouts/base.blade.php`, `public/css/ui.css`, `public/js/uim-confirm.js` | Axis-specific overscroll rules for horizontal regions; stable-gutter-aware modal scrollbar compensation; preserve modal body scroll lock | Prevent vertical wheel trap and scrollbar-induced shell shift |
| Status/filter layouts | `resources/views/layouts/base.blade.php` | Shared badge wrapping/width/flex/icon rules; adaptive compact filter grids, mobile span/check/action alignment; header action sizing | Ensure pills and filters stay usable across supported widths |
| Dashboard | `resources/views/admin/dashboard.blade.php`, `resources/views/layouts/base.blade.php` | Removed only redundant “Shortcuts / Manage” card and unused rule; routes remain in sidebar/quick actions | Reduce duplicate destinations without removing navigation |
| Guest Request detail | `resources/views/guest-requests/_details.blade.php`, `_results.blade.php`, `resources/views/components/modal.blade.php`, `resources/views/layouts/base.blade.php`, `resources/views/guest-requests/index.blade.php` | Grouped details/actions/history into compact sections, summary/import grid, bounded modal/sticky footer; moved search to header; retained controls, policies and private attachment route | Improve request scanning and responsive flow without changing workflow/privacy |
| Fulfillment discovery | `resources/views/requests/_detail-modal.blade.php` | Clear wording for existing secure prep upload and subsequent approval/automatic eligible sharing; queue link | Make the actual existing internal next step discoverable; no new backend behavior |
| Regression coverage | `tests/Feature/{AdminAnalyticsTest,CommitteeRequestsTest,DocumentFulfillmentTest,DocumentsTest,FulfillmentUiTest,FrontendConventionsTest,GuestDeliveryTest,GuestEligibilityTest,GuestReviewTest,MemberAccountsTest,RequestsTest,SecurityHeadersTest,UatAuthorizationTest}.php`, `tests/browser/fulfillment-ui.mjs`, `tests/browser/responsive-layout.mjs` | Added narrow markup/workflow/security/scroll checks; synthetic guest review/delivery, CADS/member/roster snapshots; modal, filter bridge, keyboard/focus, responsive audit | Catch changed UI contracts and retain RBAC, query behavior, CSP and fulfillment invariants |

---

# 14. Test Results

| Check / Suite | Result | Details |
|---|---|---|
| Focused PHP tests | PASS | Final command: `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact` with 13 explicitly listed focused feature files: 190 passed, 2,733 assertions (includes document fulfillment, guest delivery/eligibility, authorization, CSP, UI contracts). No destructive migrations. |
| Browser/UI tests | PASS | `node tests/browser/fulfillment-ui.mjs`: 18 synthetic role/page fixtures × widths 360/768/1440; 845 checks, 0 findings. Transaction-only synthetic fixture rendering; no live data or service credentials. Covers guest review and approved+verified guest delivery, modal shell geometry, scroll chaining, and header search peer behavior. |
| Responsive checks | PASS / LIMITED | Responsive UI geometry/modal/roster/search verified at 360, 768, 1440 via synthetic browser; source responsive harness also includes 390. `npm run test:responsive` not run: requires UAT server on port 8001, and `scripts/uat.php` requires `.env.testing`/private UAT setup; no seed/serve or credential inspection performed. Public landing widths are unchanged. |
| Accessibility/keyboard | PASS / LIMITED | Synthetic browser validates accessible names/labels, keyboard tab focus, modal focus trap/restore, Escape close, modal bounds/internal scroll, and reduced-motion render. No full axe/screen-reader/AT or live-server audit because standard full browser harness uses destructive migrations; physical devices/zoom remain manual. |
| CSP/console | PASS / LIMITED | `SecurityHeadersTest` asserts enforcing nonce CSP on changed request page and nonce-bearing inline script. Synthetic Playwright records zero JS/runtime errors across 18 fixture pages. Live-browser CSP events were not observable without safe server harness. |
| Pint | PASS | Final `vendor/bin/pint --dirty --format agent` passed. |
| JS/build | PASS / LIMITED | `npm run build` passes; Vite emits nonfatal optional `fontaine`-package warning. `node --check` passes for modified JS/browser scripts; synthetic browser modules show no runtime errors. |
| git diff --check | PASS | `git diff --check` returned no output/errors after modifications. |

---

# 15. Final Results

Complete this section when finished.

## Follow-up UI restructuring (2026-10-18)

- Search moved from page-title action slots into the shared topbar-right slot for admin/member Documents, Document Requests, Members, Committee Requests and Guest Requests. Existing section GET actions, labels, hidden context, search peer targets and `header-search.js` Enter/filter synchronization remain unchanged; the source placeholder is removed after the form mounts in the topbar. Title cards now contain only title and description on these pages.
- Shared filter styling now uses medium-weight labels, consistent 2.65rem control/action heights, compact grid gaps, aligned checkbox rows and action controls. Document Requests overdue checkbox moved out of the action row (same for member requests) so Reset/Filter buttons align consistently. The shared filter card label renders uppercase.
- The existing request-card status-pill grid declarations were not changed in this follow-up; the previous Declined correction remains in place.
- Regression coverage in `FrontendConventionsTest` asserts the topbar mount, each scoped page search, section state and the existing status badge rules.
- Follow-up verification: `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Feature/FrontendConventionsTest.php` passed (16 tests, 107 assertions); `vendor/bin/pint --dirty --format agent`, `node --check public/js/pages/header-search.js`, `npm run build`, and `git diff --check` passed. The build emits the known nonfatal optional `fontaine` warning.
- Guarded live browser verification (2026-10-18): resumed the pre-existing `uim-mysql8` MySQL 8 container on `127.0.0.1:3406`; verified server identity `chs_uim_test` / MySQL 8.0.45 and `php scripts/uat.php check` before browser access. No schema reset or reseed was performed. Focused Playwright rendered checks passed at 390px, 768px and 1440px for admin Documents, Document Requests, Committee Requests and Members, and member Documents, Document Requests and Committee Requests: search mounted visibly in the topbar with the expected accessible name and section action; no search/profile overlap; title cards contain only title/description; no horizontal overflow; and no browser console/runtime or CSP violations. Keyboard Enter exercised all search forms: Documents and async request lists synced `q` into their filter forms and produced successful section-scoped fragment responses (200); member requests retained the `incoming` tab; Members used its normal scoped GET. The focused probe also measured filter field/action geometry at each viewport. Existing `accessibility-responsive.mjs` passed and `responsive-layout.mjs` passed its responsive suite against guarded UAT.
- Declined badge verification (2026-10-18): used a temporary feature-test fixture with a transaction-rolled-back `DocumentRequest` and rendered the existing `requests._card` within the real request-list page. A Chromium visual geometry probe then measured the badge/card at 390px, 768px and 1440px using the exact production `.icon`, `.status-badge`, request-card and document-card declarations from `resources/views/layouts/base.blade.php`; screenshots were saved only under `/tmp/opencode/`. At all three widths the “Declined” label is fully contained (badge scroll width does not exceed client width), icon/label centerlines match, badge height is 24.39px (single-line), it stays inside the card beside the summary, and neither card nor page has horizontal overflow. No UI or workflow code change was required. The transaction test used `chs_uim_test` in explicit existing-schema mode, and the browser screenshot probe used only an equivalent in-memory visual card; no shared UAT records were changed. The initially created disposable schema was dropped after use.

## Implementation Status

- Header section-scoped search: `PASS`
- Council Roster redesign: `PASS`
- Scroll trapping fixes: `PASS` (source rules + synthetic wheel/scroll behavior; physical devices not tested)
- Status pill fixes: `PASS`
- Modal/sidebar stability: `PASS` (stable-gutter logic + browser shell geometry at the target widths)
- Shortcuts card removal: `PASS`
- Filter normalization: `PASS`
- Guest Request modal redesign: `PASS`
- Post-approval fulfillment flow: `IMPROVED`

Evidence pointer: “PASS” statuses are supported by the named regression tests and `tests/browser/fulfillment-ui.mjs`; the workflow status is classified as IMPROVED because secure functionality existed and only its UI discoverability changed.

## Fulfillment Answer

Explicitly answer:

**After approval, who attaches the final document, where do they do it, and how does the requester receive it?**

Answer:

> For internal Document Requests, an active member of the **target/owner committee** authorized to decide/prepare the request attaches the new final-file draft **before request approval** in **Member portal → Document Requests → Details → Prepare a new document for this request → Upload draft for this request**. That document then completes its separate Project Head review and Facilitating Officer approval in **Member portal → Documents → My Queue**. When approved, it is automatically shared to the requesting committee if the file remains available, approved, non-restricted, belongs to the request’s target committee, and the actor remains authorized. The requester downloads it through **Member portal → Documents** using authenticated, policy-checked access and separately confirms receipt; no public storage URL is sent. If a suitable approved document already exists, the target committee officer may select/share it directly when deciding the request. For Guest Requests, after request approval and requester-email verification, the authorized configured approver selects an already-approved committee document in **Guest Requests → Review details and history → Fulfillment and delivery → Approved committee document → Queue delivery**. A private expiring download link is emailed to the guest, who confirms receipt via the separate signed receipt page. CADS remains tracking-only and does not deliver a document.

## Verification Summary

- Tests passed: 190 focused PHP tests / 2,733 assertions; 845 synthetic browser checks; build; JS syntax; Pint; diff check.
- Tests failed: Initial stale/too-specific new assertions and incomplete synthetic fixtures failed during development; corrected fixtures/assertions, all final focused suites pass. No unresolved product test failure.
- Tests passed: 190 focused PHP tests / 2,733 assertions; 845 synthetic browser checks; guarded live `accessibility-responsive.mjs`; guarded live `responsive-layout.mjs` at 9 public widths and authenticated route widths 390, 768, and 1440; build; JS syntax; Pint; diff check.
- Tests failed: The initial live accessibility traversal logged 41 assertion failures. All were classified and traced to stale selectors/expectations or runner sequencing/state assumptions; no product regression was confirmed. Corrected runner passes all checks. Initial responsive runs found a runner-only modal geometry assertion that compared sidebar widths while the sidebar's animated collapse transition continued; independent measurements after settled UI showed stable page geometry. Reframed the modal check to verify its viewport fit and unchanged sidebar preference.
- Tests blocked/incomplete: physical wheel/touch hardware, assistive technology/screen reader testing, and 200–400% zoom remain manual. No destructive browser helper was used.
- Browser widths verified: accessibility traversal at 360, 390, 768 and 1440; responsive public checks at 320, 375, 390, 430, 768, 1024, 1280, 1440 and 1920; authenticated admin/member checks at 390, 768 and 1440.
- CSP status: live traversal reported no browser CSP events and all observed inline scripts had nonces; enforcing CSP/security response tests and synthetic browser checks pass.
- Console/runtime status: 0 runtime errors in the synthetic 18-page Playwright matrix.
- RBAC/workflow status: No policy/routes/service/business-rule changes. Focused `UatAuthorizationTest`, `GuestDeliveryTest`, `DocumentFulfillmentTest`, and UI-render tests pass; UI retains existing `@can`, scoped routes, private files, signed link and receipt gates.
- Remaining UI issues: no unresolved live browser assertion or confirmed product regression. Physical wheel/touch hardware, AT/screen reader and 200–400% zoom remain manual.

## Live UAT Failure Classification (2026-10-18)

The original 41 accessibility-runner failures were reviewed by exact assertion family. They repeat across viewport loops; the run's output records 41 aggregate assertions, not 41 distinct product symptoms.

| Classification | Assertions / evidence |
| --- | --- |
| REAL PRODUCT DEFECT | 0 confirmed. Direct DOM inspection found no supported defect among the failing assertions. |
| STALE SELECTOR / TEST ASSUMPTION | Council Roster assertion expected `.roster-table` even when the seeded roster is empty. `/admin/council-roster` correctly renders “No council roster entries yet.” The current test accepts rows or that empty state. Search assertions were changed to verify the header's declared `data-sync-target` and the target form's query value rather than requiring a full-page URL query for an async-filter interaction. Status-pill scan now measures visible pills within document results rather than hidden modal-template badges. |
| FIXTURE / AUTHORIZATION SETUP ISSUE | 0 failures after correction. The adviser (`uat.adviser@example.test`) is authorized for the admin route set used by the runner; independent route probes returned 200. The external VP fixture receives expected 403s for Documents, Members, Council Roster, and Content, so it is not used as the all-admin traversal fixture. |
| TIMING / FOCUS / BROWSER HARNESS ISSUE | Upload modal focus/restore assertions sampled before the 30ms focus timer and modal transition settled. The runner now waits for focus containment and `hidden=true` before asserting restore. Guest modal similarly waits for focus and close. Responsive shell comparison raced the user's persisted sidebar-collapse animation; the modal assertion now verifies that the dialog is visible/fits the viewport and that the sidebar preference does not change, rather than comparing transient sidebar widths. |
| EXPECTED ACCESS DENIAL | 0 failures in final runner. A direct probe confirmed external VP denials are expected role restrictions, not adviser-route failures. No policy was changed. |
| INCONCLUSIVE / NEEDS REPRODUCTION | 0 among the 41 assertion failures after corrected live rerun. Physical input, screen-reader/AT and high zoom remain explicitly unverified manual work, not claimed as passing. |

The 41 failures comprise repeated upload modal initial-focus/restore checks, status-pill clipping checks against hidden/template nodes, section-search URL checks for async forms, member-route/search assumptions from earlier probes, Council Roster row-only expectation against valid empty state, and timing-dependent focus assertions. Corrected live `accessibility-responsive.mjs` completed with “All accessibility/responsive checks passed.” The separate responsive suite completed with “Responsive checks passed for 9 public viewports.” Both used the already-running guarded UAT server and isolated MySQL `chs_uim_test` on port 3406. Logs: `/tmp/opencode/uim-accessibility-final.log` and `/tmp/opencode/uim-responsive-final.log`.

## Files Changed

- `resources/views/components/page-header.blade.php`
- `resources/views/components/modal.blade.php`
- `resources/views/components/ui/filter-card.blade.php`
- `resources/views/admin/{committee-requests,dashboard,documents,members,requests}.blade.php`
- `resources/views/member/{committee-requests,documents,requests}.blade.php`
- `resources/views/guest-requests/{_details,_results,index,roster}.blade.php`
- `resources/views/requests/_detail-modal.blade.php`
- `resources/views/layouts/base.blade.php`
- `public/css/ui.css`, `public/js/ui.js`, `public/js/uim-confirm.js`, `public/js/pages/header-search.js`
- `docs/agents/frontend.md` (documented section-search, wheel overscroll, and guest-modal conventions)
- `tests/Feature/{AdminAnalyticsTest,CommitteeRequestsTest,DocumentFulfillmentTest,DocumentsTest,FrontendConventionsTest,FulfillmentUiTest,GuestDeliveryTest,GuestEligibilityTest,GuestReviewTest,MemberAccountsTest,RequestsTest,SecurityHeadersTest,UatAuthorizationTest}.php`
- `tests/browser/fulfillment-ui.mjs`, `tests/browser/responsive-layout.mjs`
- `tests/browser/accessibility-responsive.mjs` (live selector, fixture expectation and condition-based focus checks)

## Remaining Risks / Decisions Needed

- No unresolved live browser checks remain for the verified scope. Manual physical-input, assistive-technology and high-zoom accessibility checks are still required before claiming those dimensions.
- Vite’s `fontaine` optional dependency warning persists; it does not fail build.

## Final Verdict

`VERIFIED COMPLETE`

Explain briefly:

> The implementation and focused PHP/synthetic UI checks pass, and guarded live browser verification confirms the revised search, title and filter layouts at 390, 768 and 1440px, including scoped Enter behavior, keyboard focusability, no horizontal overflow, and no console/CSP events. The Declined status pill was rendered from a transaction-rolled-back synthetic request and checked at 390px, 768px and 1440px: text fully contained, icon and label vertically aligned, no clipping or wrapping, balanced card layout, and no horizontal overflow. Shared UAT data was not changed, and no code change was needed for the badge. Physical-device input, assistive-technology/screen-reader behavior, and 200–400% zoom remain manual. No commit, push, or deployment was performed.

---

# 16. Shared Portal Modal System Refactor (2026-10-18)

Scope: consolidate the portal dialogs onto the existing `x-modal` component and
`UIMModal` runtime (`public/js/uim-confirm.js`), remove modal-induced layout
shift, standardise modal histories, restore the intentional pre-refactor panel
widths, and verify representative modals responsively. No routes, policies,
workflow transitions, storage rules, CSP or keyboard behaviour were changed.
No commit, push or deploy was performed.

## Findings

- **Regression (fixed): modal footer escaped the panel.** The committee request
  details dialog (and its admin variant) rendered its footer as a flex sibling
  of the panel instead of inside it. A leftover `</div>` from the pre-`<x-modal>`
  hand-rolled markup closed `.uim-modal-body` early, so the footer became the
  second in-flow flex child of `.uim-modal`. Browser measurement at 768px showed
  the panel collapsed to 300.77px while `.uim-modal-foot` took 425.23px of the
  726px content row; at 360px the panel collapsed to 2px. `fulfillment-ui.mjs`
  flagged `committee`/`committee-admin` `modal overflow` and `clipped modal
  title` at 360px and `committee-admin` overflow at 768px.
- **Regression (fixed): intentional panel widths dropped.** The refactor had
  rendered the document detail and guest request dialogs at the 72rem
  `size="large"` default, losing their pre-refactor widths. The original
  `document-modal-panel` 54rem and `guest-request-modal` 58rem are now encoded as
  shared shell sizing in `public/css/ui.css`; the widths themselves are
  unchanged from HEAD.
- **Documented exception:** the public landing contact/request overlays
  (`resources/views/uim-alternative.blade.php`) remain an independently scripted
  modal implementation. Migrating them needs a separate compatibility refactor
  and was deliberately out of scope for this change.
- **Retained content-layout exceptions** (not conflicting with the size
  variants, which own width): `body .cr-modal .cr-modal-panel` height/max-height
  (full-height dossier) in `ui.css`, and the `.document-modal-panel` /
  `.guest-request-modal` padding and body rules in
  `resources/views/layouts/base.blade.php`. (The former guest sticky footer was
  removed in section 18.)

## Changes

- `resources/views/components/modal.blade.php`: added `size`
  (`small`/`default`/`large`, validated), custom `header`/`body`/`footer` slots,
  `labelledBy`, `panel-class`/`header-class`/`body-class`/`footer-class`, and a
  single shared close control; legacy `wide` maps to `large`.
- Migrated the document detail, committee request detail, guest request,
  request detail, member, upload and confirm dialogs to `x-modal`.
- Added `resources/views/components/ui/history-entry.blade.php`
  (props `title`, `time`, `datetime`, `actor`, `state`, `note`, `notes` slot);
  all four modal histories now use `<x-ui.history-entry>` and stack without a
  connecting rail.
- `public/css/ui.css`: shared panel geometry, size variants, and the
  `document-modal-panel` (54rem) and `guest-request-modal` (58rem) panel-class
  width rules plus the mobile guest max-height override.
- `resources/views/committee-requests/_details.blade.php`: removed the stray
  body-closing `</div>` that pushed the footer outside the panel.
- Guards: `FrontendConventionsTest` asserts the shared size variants, panel-class
  widths and wrapper migration; `CommitteeRequestDetailsTest::
  assertModalShellsNestPanelsAndFooters()` parses the rendered page and requires
  each dialog to expose exactly one direct panel child with any footer nested
  inside it.

## Evidence

- Focused PHP: `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact
  tests/Feature/FrontendConventionsTest.php
  tests/Feature/CommitteeRequestDetailsTest.php tests/Feature/GuestReviewTest.php
  tests/Feature/DocumentsTest.php tests/Feature/MemberAccountsTest.php
  tests/Feature/RequestsTest.php` → **113 passed, 819 assertions**.
- Snapshot generation: `UIM_TEST_EXISTING_SCHEMA=1 UIM_UI_SNAPSHOTS=1 php artisan
  test --compact tests/Feature/FulfillmentUiTest.php` → 1 passed, 1305 assertions.
- Synthetic browser: `node tests/browser/fulfillment-ui.mjs` → **836 checks,
  0 findings** at 360/768/1440 (before the footer fix the same suite reported 5
  findings on the committee dialogs).
- Committee request modal regression at the exact required widths
  (`[1440, 768, 390]`, temporary copy, run then deleted) → **303 checks passed**:
  open/close geometry, internal scroll, tab keyboard selection, Escape, focus
  restoration, no stale lock/inert background, async result replacement, failed
  preview recovery, and zero console/runtime errors.
- Red/green proof of the new guard: restoring the stray `</div>` makes
  `test_browser_fixture_pages_keep_real_blade_and_permission_gates` fail with
  “modal footer must stay nested inside the panel”; removing it passes
  (39 assertions).
- `vendor/bin/pint --dirty --format agent` → passed.

## Blocked / limitations

- `scripts/test-disposable.sh` fails before PHPUnit executes, so the isolated
  disposable-schema path was unavailable; existing-schema transaction mode
  (`UIM_TEST_EXISTING_SCHEMA=1`) was used for the PHP checks instead.
- `tests/browser/guest-requests.mjs` and `tests/browser/document-workflow.mjs`
  depend on the sqlite `bootApp` harness (`pdo_sqlite` is unavailable here), so
  the guest and document dialogs were verified non-destructively through the
  `fulfillment-ui.mjs` synthetic snapshots rather than those harnesses.

## Verdict

`VERIFIED COMPLETE` for the shared modal system scope.

> Representative portal dialogs (committee request, guest review/delivery,
> document detail) render as the single shared `x-modal` shell with correct
> panel geometry, internal scrolling, focus trapping, Escape and focus
> restoration at 360/390/768/1440px, with no horizontal overflow and no console
> or CSP events. The introduced footer-placement regression was found by browser
> verification, fixed, and is now guarded by a DOM structural test that fails if
> it recurs. The public landing overlays, the disposable test script and the
> sqlite browser harnesses remain explicit, documented limitations.

---

# 17. Final Instruction

Begin now.

Work autonomously through investigation, implementation, regression testing, and documentation.

Keep this Markdown file updated with all findings and results throughout execution.

Do not stop after planning.

Do not commit, push, or deploy.

---

# 18. Guest Request Modal: Tab Restructure and Horizontal-Overflow Fix (2026-10-18)

## Objective

Opening the Guest Requests "Review details and history" dialog must never shift,
resize, or clip the sidebar or page shell and must never produce horizontal
overflow, while preserving routes, workflows, permissions, business logic,
keyboard/screen-reader behavior, and CSP. The dialog was restructured into tabs
in the style of the Documents detail dialog, and the remaining bespoke dialogs
were re-audited.

## Verified state (before / after)

- Before: the guest dialog rendered one long scrolling body; at 390px the modal
  body measured `scrollWidth` 432 vs `clientWidth` 346 (horizontal overflow of
  both the dialog and the page).
- After: at 390px the modal body measures `scrollWidth` == `clientWidth` == 346
  and `documentElement.scrollWidth` is 380 <= `innerWidth` 390. The long-token
  probe reports no offenders at 768/1440 either.

## Findings

- **Root cause of the horizontal overflow (fixed):** `.guest-summary-grid > div`
  was a `display:grid` whose implicit column was `max-content`, so an
  unbreakable requester email or reference token sized the cell to the token and
  blew out the dialog. Fixed with `grid-template-columns:minmax(0,1fr)` plus
  `min-width:0;overflow-wrap:break-word` on the cell's direct children.
- **No layout-affecting scroll lock:** `.uim-modal` is a fixed viewport overlay
  (the probe shows computed `container-type`/`contain` is `none`; `position:fixed`
  resolves against the viewport) and the shared `UIMModal` runtime does not touch
  the app shell. The dialog now scrolls only inside
  `.guest-request-modal-panel`, so opening it cannot move the sidebar or page.
- **Sticky footer removed:** `.guest-request-modal-footer` used negative
  `-1.15rem` margins to fake edge-to-edge stickiness; the dialog now uses the
  shared `.uim-modal-foot`, already pinned in the panel's flex column, so an
  absolutely positioned footer can no longer detach from the panel.
- Disproved hypothesis: `container-type:inline-size` on `.request-results` is not
  the cause (computed `contain:none`).

## Changes

- `resources/views/guest-requests/_details.blade.php`: the existing sections are
  grouped into `data-doc-panel` tabs (summary, request, files, review, delivery,
  activity; review and delivery are conditional — see section 19) reusing the
  shared `[data-doc-tabs]` engine; every `@can`/`@if` guard, route, and section
  heading is unchanged. Inactive panels stay in the DOM (`hidden`) so typed form
  input survives tab switches.
- `resources/views/guest-requests/_results.blade.php`: dropped the obsolete
  `footer-class`; kept `panel-class="guest-request-modal"` and
  `data-close-modal>Close details`.
- `resources/views/layouts/base.blade.php`: `.guest-request-modal` fixed bounded
  height; `.guest-request-modal-shell` grid; `.guest-request-modal-tabs` /
  `.guest-request-modal-panel` (vertical-only scroller, `overflow-x:hidden`);
  summary-grid overflow fix; `<=639px`/`<=399px` mobile rules and a `<=767px`
  tab-strip mask; removed the sticky-footer rules.
- `tests/browser/fulfillment-ui.mjs`: the required-field probe clears the value
  directly (browser `fill` cannot reach a `[hidden]` tab panel) — same control,
  same `checkValidity()` assertion; the guest-delivery assertions now select the
  "Fulfillment & delivery" tab like an approver would, and two new checks assert
  the visible panel is the vertical-only scroller with no horizontal scrollbar.
- `docs/agents/frontend.md`: documented the tabbed guest dialog contract.
- `tests/Feature/FrontendConventionsTest.php`: the guest-dialog guard now also
  asserts the tabbed shell, the vertical-only scroller
  (`overflow-y:auto;overflow-x:hidden`), the `[hidden]` panel rule, and the
  `minmax(0,1fr)` summary-cell fix that removed the overflow root cause.

## Evidence

- `UIM_TEST_EXISTING_SCHEMA=1 UIM_UI_SNAPSHOTS=1 php artisan test --compact
  tests/Feature/FulfillmentUiTest.php` -> 1 passed, 1337 assertions.
- `node tests/browser/fulfillment-ui.mjs` -> 851 checks, 0 findings at
  360/768/1440 (before the harness was made tab-aware: 830 checks, 3 findings).
- `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact` over
  `FrontendConventionsTest`, `CommitteeRequestDetailsTest`, `FulfillmentUiTest`,
  `GuestTrackingNumberTest`, `GuestDeliveryTest`, `GuestReviewTest`,
  `GuestEligibilityTest`, `GuestImportTest`, `GuestFormRedirectTest`,
  `GuestRequestSchemaTest`, `DocumentFulfillmentTest`, `CommitteeRequestsTest`
  -> 192 passed / 2634 assertions.
- `node tests/browser/committee-request-details.mjs` -> 303 checks passed.
- Long-token probe (temporary, run then deleted): 390px body scroll == client and
  document 380 <= 390; no offenders at 768/1440.
- `vendor/bin/pint --dirty --format agent` -> passed; `npm run build` -> built.

## Blocked / limitations

- `scripts/test-disposable.sh` still fails before PHPUnit executes (disposable
  schema unavailable); `UIM_TEST_EXISTING_SCHEMA=1` was used instead.
- `tests/browser/guest-requests.mjs` still depends on the unavailable sqlite
  `bootApp` harness; the guest dialog is verified through the synthetic
  `fulfillment-ui.mjs` snapshots.
- The intentional horizontal tab strip (`.guest-request-modal-tabs`, matching
  `.document-modal-tabs`) is the only element that scrolls horizontally inside
  the dialog; it is clipped to the panel width and adds no page overflow.
- The public landing overlays in `resources/views/uim-alternative.blade.php`
  remain a separate, documented implementation.
- The fixed document-modal-family height leaves empty space on sparse tabs by
  design, trading that space for a dialog that never resizes when switching tabs.

## Verdict

`VERIFIED COMPLETE` for this scope.

# 19. Guest Request Modal: Empty "Review & approval" Tab (2026-10-18)

## Objective

A reviewer reported that the "Review & approval" tab is empty for an already
approved request (`UIM-01M52P6X0EAKG5E6AMZR36PQ30`). Confirm whether that is
expected, and remove empty tabs without weakening any `@can` guard, route, or
workflow.

## Verified state (before / after)

- Before: the review tab was always rendered. For a request that is already
  `approved` and email-verified, every transition ability
  (`claim`/`forward`/`approve`/`corrections`/`reject`) requires
  `pending_review`/`pending_approval`, `confirmEmail` is hidden by
  `@if(! $guest->deliveryEligible())`, and `assignTrackingNumber` needs a CADS
  secretariat — so the tab contained only its `<h3>`. The project's own
  `guest-delivery` snapshot (CHEAR, approved, verified) reproduced the blank
  panel exactly.
- After: `guest-delivery` renders `summary, request, files, delivery, activity`
  (no review tab); `guest-review` (pending review, eligible reviewer) still
  renders `summary, request, files, review, activity` with the claim form.

## Findings

- The empty tab was real and reproducible, not a rendering glitch. It was a
  faithful copy of the old always-rendered `guest-review` section, but grouping
  that section into a tab made the emptiness conspicuous.
- Verified against the live record (`php artisan tinker`, read-only, no PII):
  `UIM-01M52P6X0EAKG5E6AMZR36PQ30` is CADS / `approved` / tracking number
  `NULL` / `deliveryEligible=true`. Evaluating the review-panel abilities for
  all 18 accounts, the only grant anywhere is `confirmEmail` (5 accounts), which
  the panel masks behind `@if(! $guest->deliveryEligible())`. Nobody holds
  `claim`/`forward`/`approve`/`corrections`/`reject` (wrong status) or
  `assignTrackingNumber` (no active CADS secretariat, though two CADS members
  exist). So the tab was empty for every user, and the record's unassigned
  tracking number is currently assignable by no one — a staffing/data condition
  surfaced here, not changed by this UI fix.
- The sibling Documents dialog already omits tabs with nothing to show
  (`@if($showSharing)`, `@if($showActivity)`); the guest dialog was the
  outlier.

## Changes

- `resources/views/guest-requests/_details.blade.php`: added a `$canReview`
  guard computed from the same action list the panel renders
  (`collect(array_keys($reviewActions))` plus `assignTrackingNumber` and
  `confirmEmail && ! deliveryEligible()`), and wrapped the review tab button and
  its panel in `@if($canReview)`. Every inner `@can` guard is unchanged
  (defense in depth); hiding the tab only removes a region that provably had no
  action. `$reviewActions` is now shared by the guard and the `@foreach`.
- `tests/browser/fulfillment-ui.mjs`: asserts the exact tab set per snapshot —
  core tabs always present, `review` present iff the officer can act,
  `delivery` present iff the authorized approver, and exactly one panel visible.
  The `guest-delivery` label list no longer expects "Review and approval".
- `tests/Feature/FrontendConventionsTest.php`: the guest-dialog guard now asserts
  `$canReview` names every ability the panel renders, that the guard reuses
  `$reviewActions`, and that both the review tab and panel are inside
  `@if($canReview)` — so adding an action to the panel without extending the
  guard fails the suite.
- `docs/agents/frontend.md`: documented that guest tabs are conditional and a
  tab never opens empty.

## Evidence

- Read-only `php artisan tinker` probe on
  `UIM-01M52P6X0EAKG5E6AMZR36PQ30` over all 18 accounts: only `confirmEmail`
  grants (masked by `deliveryEligible=true`), no transition or tracking grants —
  the tab had no content for any viewer.
- `UIM_TEST_EXISTING_SCHEMA=1 UIM_UI_SNAPSHOTS=1 php artisan test --compact
  tests/Feature/FulfillmentUiTest.php` -> 1 passed, 1334 assertions; regenerated
  snapshots show `guest-delivery` without the review tab and `guest-review` with
  it.
- `node tests/browser/fulfillment-ui.mjs` -> 872 checks, 0 findings at
  360/768/1440.
- `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact` over
  `FrontendConventionsTest`, `FulfillmentUiTest`, `CommitteeRequestDetailsTest`,
  `GuestTrackingNumberTest`, `GuestDeliveryTest`, `GuestImportTest`,
  `GuestFormRedirectTest` -> 110 passed / 2093 assertions.
- `node tests/browser/committee-request-details.mjs` -> 303 checks passed.
- `vendor/bin/pint --dirty --format agent` -> passed; `npm run build` -> built.

## Blocked / limitations

- The `$canReview` guard enumerates the same abilities as the panel; a future
  action added to the panel must be added to the guard, which the
  `FrontendConventionsTest` guard and the inline comment enforce but cannot
  fully derive.
- The executive oversight (identity-free) queue and the public landing overlays
  are unchanged.

## Verdict

`VERIFIED COMPLETE` — the reported empty tab was correct (no account holds a
review action on that record), and the dialog no longer renders a blank tab.
