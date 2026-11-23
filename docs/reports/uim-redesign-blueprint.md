# CHS SC UIM — Implementation-Ready Redesign Blueprint (READ-ONLY)

**Date:** 2026-11-22
**Author:** Kilo (source-only analysis)
**Status:** READ-ONLY planning snapshot from 22 November 2026. It describes the
pre-implementation source state and made no route, policy, test, DB, Docker, browser
state, Git, or deployment changes itself.

> **Current-state correction (23 November 2026):** the Committee Request member and
> admin show routes, shared workspace views, request overview surface, Document
> Request/Offer show routes, committee-scoped Guest Request show route, and draft
> editing path now exist in the implementation worktree. The old
> `_details`/`_detail-modal` request consumers referenced below are historical
> source snapshots, not active current consumers. Database-backed and authenticated
> browser acceptance remain **NOT VERIFIED**.

---

## 1. Corrected Audit Assumptions

| Audit Assumption | Reality (Source) | Impact |
|------------------|------------------|--------|
| Committee request details are only in modals. | **False** – creation already uses a dedicated page (`/member/committee-requests/{committee}/create`). Details/show still rendered via modal partials (`_details.blade.php`, `_actions.blade.php`, `_files.blade.php`). | Must promote details/show to a full page while keeping the existing create page. |
| Document details are only in a modal. | **True** – `_detail-modal.blade.php` is a large tabbed modal used for view, transitions, offers, shares, history, approvals. | Document details must become a dedicated page (or pages) with tabs → sections. |
| Guest requests are called “Legacy requests” everywhere. | **Partially true** – sidebar label is “Legacy requests”, route group is `guest-requests.*`, policy uses `GuestRequest`. | Standardize public terminology to “Guest Requests” per approved direction; update labels, breadcrumbs, headings. |
| Committee request drafts cannot be edited by authorised users. | **False** – `committee-requests.remarks.update`, `committee-requests.assignment.update`, `committee-requests.deadline.update` exist and are callable when the request is in `draft` or `committee_review` status. | Blueprint must surface edit affordances on the detail page for authorised roles. |
| Recent and Trash are fully implemented features. | **Unverified** – routes exist for member documents (`documents` list with query filters) and admin documents (`documents.restore`). No explicit “Recent” or “Trash” pages in routes. | Treat as policy/data-model candidates; defer until verified. |
| All workflow actions are available via modals. | **False** – many actions (transition, claim, decide, override, reassign, comments, fulfillment) are POST routes; modals only render the UI, the form posts to the route. | Page-based UI must keep the same POST endpoints; no route changes. |
| Responsive parity exists across all portals. | **Partial** – member/admin layouts share `x-app-shell` with `workspace` flag for Documents/Folders; mobile bottom sheets, filter sheets, and quick-actions dial are implemented but not everywhere. | Blueprint must specify per-page breakpoint behaviour and which components need mobile adaptation. |

---

## 2. Operation/Workflow Coverage Matrix

| Domain | Workflow / Action | Current Route(s) | Current UI Entry | Auth Policy (Gate) | Modal → Page Target |
|--------|-------------------|------------------|------------------|--------------------|---------------------|
| **Committee Requests (Member)** | List | `member.committee-requests` | Page (index) | `viewAny` | — |
| | Create | `member.committee-requests.create` + `store` | Dedicated page | `create` | — |
| | View/Details | (modal partials via index) | Modal (`_details`, `_actions`, `_files`) | `view` | **New page**: `member.committee-requests.show` |
| | Submit for review | `member.committee-requests.submit` | Modal button | `submitForReview` (policy) | Page action |
| | Claim review | `member.committee-requests.claim` | Modal button | `claim` | Page action |
| | Complete review | `member.committee-requests.review.complete` | Modal button | `completeReview` | Page action |
| | Decide (approve/reject) | `member.committee-requests.decide` | Modal button | `decide` | Page action |
| | Update assignment | `member.committee-requests.assignment.update` | Modal field | `updateAssignment` | Page inline edit |
| | Update deadline | `member.committee-requests.deadline.update` | Modal field | `updateDeadline` | Page inline edit |
| | Add comment | `member.committee-requests.comments.store` | Modal form | `comment` | Page comments section |
| | Complete request | `member.committee-requests.complete` | Modal button | `complete` | Page action |
| | Link fulfillment | `member.committee-requests.fulfillment` | Modal button | `linkFulfillment` | Page action |
| | Download attachment | `member.committee-requests.attachment` | Modal link | `view` | Page link |
| | Update remarks (draft) | `member.committee-requests.remarks.update` | Modal field | `updateRemarks` | Page inline edit |
| **Committee Requests (Admin)** | List | `admin.committee-requests` | Page (index) | `viewAny` | — |
| | Claim | `admin.committee-requests.claim` | Modal/button | `claim` | Page action |
| | Complete review | `admin.committee-requests.review.complete` | Modal/button | `completeReview` | Page action |
| | Decide | `admin.committee-requests.decide` | Modal/button | `decide` | Page action |
| | Override | `admin.committee-requests.override` | Modal/button | `override` | Page action |
| | Reassign approval | `admin.committee-requests.approval-assignee.update` | Modal/button | `reassignApproval` | Page action |
| | Update assignment/deadline/remarks/comments/complete/fulfillment/attachment | Same as member + override | Modal/button | Respective policies | Page actions |
| **Document Requests (Member)** | List (incoming) | `member.requests` | Page (index) | `viewAny` | — |
| | My requests (outgoing) | `member.my-requests` | Page (index) | `viewAny` (scoped) | — |
| | Create request | `member.requests.store` | Page (modal trigger from index) | `create` | **Keep modal** (simple chooser) |
| | Offer document | `member.offers.store` | Modal/button | `offer` | Page action (on document detail) |
| | Decide request | `member.requests.decide` | Modal/button | `decide` | Page action |
| | Cancel request | `member.requests.cancel` | Modal/button | `cancel` | Page action |
| | Acknowledge | `member.requests.acknowledge` | Modal/button | `acknowledge` | Page action |
| | Manage grant | `member.requests.grants` | Modal/button | `manageGrant` | Page action |
| | Comment | `member.requests.comments` | Modal/form | `comment` | Page comments section |
| **Document Requests (Admin)** | List | `admin.requests` | Page (index) | `viewAny` | — |
| | Decide | `admin.requests.decide` | Modal/button | `decide` | Page action |
| | Cancel | `admin.requests.cancel` | Modal/button | `cancel` | Page action |
| | Recover | `admin.requests.recover` | Modal/button | `recover` | Page action |
| **Documents (Member)** | List / grid | `member.documents` | Page (workspace) | `viewAny` | — |
| | Upload | `member.documents.store` | Page (dropzone) | `create` | — |
| | Download | `member.documents.download` | Link | `download` | — |
| | Download version | `member.documents.versions.download` | Link | `download` | — |
| | New revision | `member.documents.revisions.store` | Modal/button | `revision` | Page action |
| | Update metadata | `member.documents.update` | Modal/form | `update` | Page inline edit |
| | Delete (archive) | `member.documents.destroy` | Modal/confirm | `delete` | Page confirm (keep) |
| | Transitions | `member.documents.transitions` | Modal/button | `transition` | Page action |
| | Move | `member.documents.move` | Modal/button | `move` | Page action |
| | Place / move / remove placement | `member.documents.placements.*` | Modal/button | `place` / `movePlacement` / `removePlacement` | Page actions |
| **Documents (Admin)** | All above + | `admin.documents.*` | Page (workspace) | `viewAny` / `manageMembers` | — |
| | Restore | `admin.documents.restore` | Modal/button | `restore` | Page action |
| | Share / revoke / extend | `admin.documents.shares.*` | Modal/button | `share` / `revoke` / `extend` | Page actions |
| **Folders (Member/Admin)** | Create | `folders.store` | Modal/button | `create` | Keep modal (simple) |
| | Pin / unpin | `folders.pin` / `unpin` | Button | `pin` / `unpin` | Page action |
| | Update | `folders.update` | Modal/form | `update` | Page inline edit |
| | Move | `folders.move` | Modal/button | `move` | Page action |
| | Archive / restore / destroy | `folders.archive` / `restore` / `destroy` | Modal/confirm | `archive` / `restore` / `destroy` | Page confirm (keep) |
| | Grants (admin) | `folders.grants.store` / `destroy` | Modal/button | `grant` / `revokeGrant` | Page actions |
| | Download | `folders.download` | Link | `download` | — |
| | Info | `folders.info` | Modal | `view` | **New page** (folder info) |
| **Guest Requests** | List (member oversight) | `guest-requests.index` | Page (index) | `viewAny` | — |
| | List (admin oversight) | same route (different view) | Page (oversight) | `viewAny` (exec admin) | — |
| | Transition (claim/forward/approve/reject/corrections/assign_tracking) | `guest-requests.transition` | Page (index row actions) | Respective policies | **Page actions** (no modal) |
| | Attachment download | `guest-requests.attachment` | Link | `view` | — |
| | Confirm email | `guest-requests.confirm-email` | Modal/form | `confirmEmail` | **Keep modal** (simple) |
| | Deliver document | `guest-requests.deliver` | Modal/button | `deliver` | Page action |
| | Revoke grant | `guest-requests.revoke` | Modal/button | `revoke` | Page action |
| | Invite receipt | `guest-requests.invite-receipt` | Modal/button | `inviteReceipt` | Page action |
| | Recover | `guest-requests.recover` | Modal/button | `recover` | Page action |
| **Public / Guest** | Guest form redirect | `/request/{committee}` | Page (public) | — | — |
| | Contact form | `contact.store` | Modal (public) | — | **Keep modal** (B5 contract) |
| | Guest delivery download | `guest-delivery.download` | Public link | Signed grant | — |
| | Guest receipt | `guest-receipt.show` / `store` | Public page | Signed grant | — |
| **Members / Roster / Admin** | Member CRUD | `admin.members.*` | Pages (index, create, edit) | `manageMembers` | — |
| | Council roster | `council-roster.*` | Page (index, store) | `manageMembers` | — |
| | Administrators | `admin.administrators.*` | Pages | `manageMembers` | — |
| | Workflow authorities | `admin.committee-workflow-authorities.*` | Page (index, update) | SuperAdmin | — |
| | Site content | `admin.content` / `update` | Page | `manage` SiteContent | — |
| | Committees | `admin.committees.*` | Pages | `manage` SiteContent | — |
| | Profile (member/admin) | `member.profile.*` / `admin.profile` | Pages | `update` / `view` | — |
| | Notifications | `notifications.*` | Dropdown / page | Authenticated | — |
| | Search | `member.search` | Page | Authenticated | — |
| | Tasks | `member.tasks` | Page | Authenticated | — |

---

## 3. Modal-to-Page Parity Matrix

| Current Modal / Partial | Target Page / Section | Retain as Modal? | Notes |
|-------------------------|-----------------------|------------------|-------|
| `committee-requests/_details.blade.php` | `member.committee-requests.show` — continuous sections: Request Info, Workflow Progress, Authorized Editing, Supporting Files, Comments, Activity Timeline | No | Centered max-width page, no tabs. Contextual action sidebar on desktop. |
| `committee-requests/_actions.blade.php` | Actions become header bar + contextual sidebar (desktop) / stacked secondary buttons (mobile). | No | Confirm dialogs via `uim-confirm.js` for consequential actions. |
| `committee-requests/_files.blade.php` | Supporting Files section on show page (download links + inline metadata). | No | Files displayed inline, not in a separate modal tab. |
| `committee-requests/_card.blade.php` | Index row component (reusable). | — | |
| `committee-requests/_results.blade.php` | Index results list (reusable). | — | |
| `documents/_detail-modal.blade.php` | `member.documents.show` (tabs: Overview, Versions, Shares, History, Approvals, Transitions) | No | Large workspace; keep file-manager chrome. |
| `guest-requests/_transition-modal.blade.php` (if exists) | Inline row actions on index (buttons/dropdown). | Yes (simple confirm) | Most transitions are single-click; confirm via `uim-confirm.js`. |
| `guest-requests/_confirm-email-modal.blade.php` | Keep modal (simple form). | Yes | B2 contract. |
| `guest-requests/_deliver-modal.blade.php` | Keep modal (document picker). | Yes | B2 contract. |
| `guest-requests/_revoke-modal.blade.php` | Keep modal (confirm). | Yes | B4 confirm contract. |
| `documents/_move-modal.blade.php` | Keep modal (folder picker). | Yes | B2 contract. |
| `documents/_share-modal.blade.php` | Keep modal (committee/user picker). | Yes | B2 contract. |
| `folders/_info-modal.blade.php` | `folders.info` page (member/admin). | No | Folder metadata, grants, breadcrumbs. |
| `folders/_create-modal.blade.php` | Keep modal (simple). | Yes | B2 contract. |
| `folders/_archive-confirm.blade.php` | Keep modal (destructive confirm). | Yes | B4 contract. |
| `requests/_create-modal.blade.php` | Keep modal (document + committee chooser). | Yes | Simple chooser per approved direction. |
| Public contact overlay | Keep modal (B5 contract). | Yes | Consumer is route/layout-specific; there is no single public contact-modal Blade file. |
| Public guest form | Public page (redirect target). | No | Already a page via `/request/{committee}`; no public guest-form source file exists. |
| `member/_profile-photo-modal.blade.php` | Keep modal (B2 contract). | Yes | |
| `member/_password-modal.blade.php` | Keep modal (B2 contract). | Yes | |

---

## 4. Proposed Routes & Layouts (No New Routes — Reuse Existing)

### 4.1 Member Portal

| Page | Route Name | Layout | Workspace Flag | Notes |
|------|------------|--------|----------------|-------|
| Dashboard | `member.dashboard` | `layouts.member` | false | |
| Tasks | `member.tasks` | `layouts.member` | false | |
| Search | `member.search` | `layouts.member` | false | |
| Documents (grid/list) | `member.documents` | `layouts.member` | **true** | Loads `public/css/documents-workspace-v2.css` |
| Document Detail | `member.documents.show` (NEW name, reuse `documents` controller `show` method) | `layouts.member` | **true** | Tabbed sections; URL `/member/documents/{document}` |
| Document Upload (dropzone) | same index | `layouts.member` | true | |
| My Requests | `member.my-requests` | `layouts.member` | false | |
| Document Requests (incoming) | `member.requests` | `layouts.member` | false | |
| Committee Requests Index | `member.committee-requests` | `layouts.member` | false | |
| Committee Request Create | `member.committee-requests.create` | `layouts.member` | false | Existing page. |
| Committee Request Detail | **NEW** `member.committee-requests.show` | `layouts.member` | false | Continuous sections: Request Info, Workflow Progress, Authorized Editing, Supporting Files, Comments, Activity, Contextual Actions. URL `/member/committee-requests/{committeeRequest}`. No tabs. |
| Guest Requests (member oversight) | `guest-requests.index` | `layouts.member` | false | |
| Profile | `member.profile` | `layouts.member` | false | |
| Notifications | `notifications.index` | `layouts.member` | false | |

### 4.2 Admin Portal

| Page | Route Name | Layout | Workspace Flag | Notes |
|------|------------|--------|----------------|-------|
| Dashboard | `admin.dashboard` | `layouts.admin` | false | |
| Analytics | `admin.analytics` | `layouts.admin` | false | |
| Documents | `admin.documents` | `layouts.admin` | **true** | Same workspace CSS. |
| Document Detail | `admin.documents.show` (NEW) | `layouts.admin` | **true** | |
| Folders | same index | `layouts.admin` | true | |
| Document Requests | `admin.requests` | `layouts.admin` | false | |
| Committee Requests | `admin.committee-requests` | `layouts.admin` | false | |
| Committee Request Detail | **NEW** `admin.committee-requests.show` | `layouts.admin` | false | Continuous sections: Request Info, Workflow Progress, Authorized Editing, Supporting Files, Comments, Activity, Contextual Actions. URL `/admin/committee-requests/{committeeRequest}`. No tabs. Admin adds Override + Reassign Approval in contextual sidebar. |
| Members | `admin.members` | `layouts.admin` | false | |
| Council Roster | `council-roster.index` | `layouts.admin` | false | |
| Administrators | `admin.administrators` | `layouts.admin` | false | |
| Workflow Authorities | `admin.committee-workflow-authorities` | `layouts.admin` | false | SuperAdmin only. |
| Site Content | `admin.content` | `layouts.admin` | false | |
| Committees | `admin.committees` | `layouts.admin` | false | |
| Guest Requests (admin oversight) | `guest-requests.index` | `layouts.admin` | false | Different view (oversight). |
| Profile | `admin.profile` | `layouts.admin` | false | |

### 4.3 Public / Guest

| Page | Route Name | Layout | Notes |
|------|------------|--------|-------|
| Landing | `home` | `layouts.base` (or `uim-alternative`) | Public CSS only. |
| Login | `login` | `layouts.base` | Selected reworks login skin. |
| Google OAuth | `google.redirect` / `callback` | — | |
| Guest Form | `/request/{committee}` | `layouts.base` | Redirects to external form; may show committee info. |
| Guest Delivery | `guest-delivery.download` | — | Signed grant, streamed. |
| Guest Receipt | `guest-receipt.show` / `store` | `layouts.base` | Public acknowledgement. |
| Contact Modal | `contact.store` | Modal on landing | B5 contract. |

---

## 5. Desktop / Mobile Navigation Specs

### 5.1 Breakpoints (from `workspace-reference.css` and `selected-reworks.css`)

| Breakpoint | Variable | Usage |
|------------|----------|-------|
| ≤ 640px | Mobile bottom sheets, stacked dashboard totals, filter sheet, quick-actions dial hidden. |
| 641–768px | Tablet: filter cards 40px controls, sort as field, grid 2-col where applicable. |
| 769–1024px | Desktop: full sidebar, filter panel in topbar, 3-col KPI grids. |
| > 1024px | Wide: 4-col KPI grids, expanded cards. |

### 5.2 Member Portal Navigation

- **Desktop (≥1024px)**: Left sidebar (collapsible via `portal-nav.js`), topbar with committee context selector (if multiple committees), filter panel in topbar-context (`.topbar-contextual > .ui-filter-card`), quick-actions dial (FAB) on request pages only.
- **Tablet (769–1023px)**: Sidebar off-canvas drawer (triggered by hamburger), filter panel becomes bottom sheet when opened (`html.uim-filter-sheet-open`), quick-actions dial hidden under filter/help sheets.
- **Mobile (≤640px)**: Sidebar drawer, filter panel = bottom sheet (grip handle, sticky header, sticky Reset/Apply), quick-actions dial hidden, dashboard totals stacked, metric charts horizontal list (≤3 items), committee workload bars-only.

### 5.3 Admin Portal Navigation

- Same breakpoint behaviour as member but sidebar items filtered by policy (`can` checks in `layouts/admin.blade.php`).
- Workflow Authorities only visible to SuperAdmin.
- No quick-actions dial.

### 5.4 Documents Workspace (Member & Admin)

- **Desktop**: Bordered search/address bar with real breadcrumbs, location ellipsis, far-right Grid/List toggle (`x-ui.list-view-toggle`), folder-browser sidebar (collapsible <900px), main pane scrolls.
- **Tablet**: Sidebar collapses <900px, filter trigger moves before topbar bell (icon-only), opens existing View options/filter form anchored to trigger.
- **Mobile**: Full-screen folder browser via bottom sheet, filter = bottom sheet, Grid/List toggle icon-only in toolbar (`document-list-head` flex wrap), toolbar wraps beneath toggle.

### 5.5 Public Landing

- No sidebar. Topbar only (brand + login). Mobile: stacked, no filter sheet.

### 5.6 Committee Request Workspace Navigation

- **Dashboard → Request List → Request Workspace → Edit/Action → Workspace**:
  - Dashboard → “My requests” / “Committee requests” (existing) → List row → Open dedicated workspace → Edit/Action → Return to list.
  - Browser Back/Forward: use normal link-driven navigation; no SPA route interception unless required for unsaved-change handling. Prefer native form/redirect flow over AJAX router.
  - Direct authorized URLs: route model binding + policy `view`; scoped queries (`CommitteeRequest::visibleTo`) enforce visibility.
  - Validation recovery: server-side validation errors via standard Laravel redirects with errors bag; form values re-populated on GET after validation failures where applicable; no client-only validation authority.
  - Unsaved-change handling: client-side dirty-state tracking on edit forms (remarks/assignment/deadline) with native form submission or explicit save/cancel; do not use client-side authority for policy.
  - Return to list: preserve query string (`withQueryString`) for filters/sort/pagination; if returning from edit, restore the original query where safe (e.g., via query param or session flash).

---

## 6. Missing Functionality — Explicit Decisions Required

| Feature | Current State | Decision Needed | Recommendation |
|---------|---------------|-----------------|----------------|
| **Recent documents page** | No dedicated route; only query filter on index. | Is Recent a separate page or a filter? | Defer — verify with product. If needed, add `member.documents.recent` route reusing index with `recent=1`. |
| **Trash / Archived documents** | Admin has `documents.restore`; member has `documents.destroy` (archives). No Trash list page. | Is Trash a page for members? | Defer — policy: members cannot restore (client decision pending). Admin Trash page candidate. |
| **Starred documents** | No routes, no model flag. | Add `starred` boolean + pages? | Defer — only if justified by user research. |
| **Bulk actions (documents, requests, committee requests)** | No bulk routes. | Add bulk endpoints? | Defer per approved direction (explicitly deferred). |
| **Clone committee request / document request** | No routes. | Add clone? | Deferred. |
| **Guest resubmission (after rejection/corrections)** | No route; guest would need new public form submission. | Allow resubmit via same reference? | Deferred. |
| **Document request “counter-offer” / negotiation** | Only offer + decide. | Add negotiation loop? | Out of scope. |
| **Committee request “return to draft” after submit** | No route; status machine doesn’t allow backward from `committee_review`. | Add transition? | Policy decision — current workflow is forward-only. |
| **Folder restore for members** | Route exists (`folders.restore`) but policy `FolderAccess::canManage` blocks. | Change policy? | Client decision pending — keep blocked. |
| **Public “Guest Requests” terminology** | Sidebar says “Legacy requests”. | Rename everywhere? | Yes — approved direction: “Guest Requests”. Update labels, breadcrumbs, headings, route names (keep route names for BC). |
| **Document detail “approvals” tab** | Exists in modal; needs page section. | Build page section. | Included in Batch C. |
| **Document detail “transitions” tab** | Exists in modal; needs page section. | Build page section. | Included in Batch C. |
| **Committee request “fulfillment” linking UI** | Modal button; needs page action. | Build page action. | Included in Batch A. |
| **Admin committee request “override”** | Route exists; modal button. | Page action with H4 confirm. | Included in Batch A. |
| **Admin committee request “reassign approval”** | Route exists; modal button. | Page action. | Included in Batch A. |

---

## 7. Test Migration Plan

| Existing Test | Affected By | Migration Action |
|---------------|-------------|------------------|
| `CommitteeRequestsTest.php` | Committee request detail page, modal removal | Update to hit new `show` route; assert tabs present; remove modal assertions. |
| `CommitteeRequestDetailsTest.php` | Same | Consolidate into `CommitteeRequestsTest` or keep as detail-focused. |
| `DocumentsTest.php` | Document detail page, workspace | Add `documents.show` tests; keep upload/list tests. |
| `DocumentsWorkspaceShellTest.php` | Workspace shell, sidebar, filter sheet | Extend to cover detail page shell. |
| `DocumentWorkflowTest.php` | Transitions, approvals, shares tabs | Add tab-specific assertions. |
| `GuestRequestSchemaTest.php` | No UI change (schema only) | No change. |
| `GuestReviewTest.php` | Transition actions on index | Update to use page actions (buttons) instead of modal. |
| `GuestTrackingNumberTest.php` | Assign tracking number | Update to page action. |
| `GuestDeliveryTest.php` | Deliver/revoke/invite receipt | Update to page actions. |
| `GuestImportTest.php` | No UI change | No change. |
| `AllCommitteeActivationTest.php` | Committee registry, demo keys | No change. |
| `FolderDmsTest.php` | Folder info page, move/archive/restore | Add folder info page tests. |
| `MemberDashboardTest.php` | Workload bars-only, mobile stacked | Update workload assertions. |
| `MemberAccountsTest.php` | No UI change | No change. |
| `AdminAnalyticsTest.php` | No UI change | No change. |
| `FrontendConventionsTest.php` | CSS/HTML conventions | Update for new page markup (overflow-wrap, anywhere tokens). |
| Browser tests (`committee-requests.mjs`, `committee-request-details.mjs`, `documents-workspace*.mjs`, `guest-requests.mjs`, `folder-dms.mjs`, `mobile-bottom-sheets.mjs`, `mobile-analytics-filter-sheet.mjs`, `selected-reworks.mjs`, `workspace-reference-offline.mjs`) | Page navigation, modals → pages, responsive sheets | Rewrite navigation flows to use new URLs; keep offline guards for components that remain (confirm modals, bottom sheets, filter sheets, quick-actions dial). |
| `phase8-completion-source.test.mjs`, `protected-actions-source.test.mjs`, `dashboard-workload-source.test.mjs`, `documents-cards-offline.mjs`, `b3-source.test.mjs`, `b4-confirm-review.mjs`, `modal-reference-source.test.mjs`, `selected-reworks-source.test.mjs`, `workspace-reference-source.test.mjs` | Source contracts | Update selectors / HTML snapshots to match new page markup. |

**Regression Strategy**: Run focused feature tests per batch (A–E). Do **not** rerun full H5 suite; H5 evidence (18/18 PASS) is preserved at `/tmp/opencode/h5-uat-contpijjatx0`. Add new feature tests for each new page; keep offline source guards unchanged.

---

## 8. Phased Delivery Roadmap

| Batch | Scope | Routes/Pages Added/Changed | Key Components | Owner Decisions Required |
|-------|-------|----------------------------|----------------|--------------------------|
| **A** | Committee Request Workspace (Member + Admin) | `member.committee-requests.show`, `admin.committee-requests.show` (reuse `show` method) | Continuous sections: Request Info, Workflow Progress, Request Information, Authorized Editing (draft/review), Supporting Files, Comments, Activity Timeline, Contextual Workflow Actions. No tabs. Confirm dialogs via `uim-confirm.js`. | Confirm section ordering; whether admin override/reassign appear in contextual sidebar; whether draft editing is full-edit page or inline fields only (requires implementation approval). |
| **B** | Document Request Workspace (Member + Admin) | No new routes (reuse `member.requests`, `admin.requests`, `member.my-requests`) | Index pages enhanced: inline row actions (decide, cancel, acknowledge, grant, comment) replacing modals; create request stays modal (chooser); my-requests gets same row actions. | Whether “offer document” moves to document detail page (Batch C) or stays on request index. |
| **C** | Document Detail / Approvals / Grants (Member + Admin) | `member.documents.show`, `admin.documents.show` | Tabbed page: Overview (metadata, download, versions), Versions (list + download), Shares (admin: committee/user grants, extend, revoke), History (activity + audit), Approvals (transition buttons per policy), Transitions (same). Folder info page `folders.info` (member/admin). | Tab ordering; whether “Move” and “Placements” live in Overview or separate tab. |
| **D** | Guest Requests & Public Workflows | No new routes | Guest requests index: replace transition modals with inline row buttons (claim, forward, approve, reject, corrections, assign tracking) + `uim-confirm.js` for destructive; confirm-email modal stays; deliver/revoke/invite-receipt modals stay; recover button inline. Public contact modal unchanged. Guest delivery/receipt pages unchanged. | Whether “assign tracking number” needs a modal (input) or inline prompt (recommend modal for input). |
| **E** | Responsive & Accessibility Polish | No new routes | Mobile bottom sheets for filter, folder browser, quick-actions dial; filter sheet grip/header/footer; dashboard stacked totals; metric charts horizontal list ≤3; committee workload bars-only; WCAG 2.2 AA checks (focus order, contrast, ARIA labels, reduced motion). | Final sign-off on mobile breakpoint behaviours; any remaining focus-trap issues in modals. |

**Batch Dependencies**: A → C (committee request fulfillment links documents), B independent, C after A (document detail shares committee request context), D independent, E after A–D (polish applies to all).

---

## 9. Corrections to Batch A Specification (Owner-Approved Direction)

### 9.1 Corrected Batch A Scope

Batch A now covers only:

1. **Member Committee Request Workspace**: `/member/committee-requests/{committeeRequest}` — continuous sections, no tabs.
2. **Admin Committee Request Workspace**: `/admin/committee-requests/{committeeRequest}` — continuous sections, no tabs, plus admin override/reassign in contextual sidebar.

It does **not** cover:
- Full draft editing (new functionality requiring implementation approval).
- Document request workspace pages (Batch B).
- Document detail pages (Batch C).

### 9.2 Verified Routes / Controllers / Policies

Verified source (no assumptions):

- **Member routes** (`routes/web.php`):
  - `GET /committee-requests` → `MemberCommitteeRequestController@index` — name `committee-requests`
  - `GET /committee-requests/{committee}/create` → `create` — name `committee-requests.create`
  - `POST /committee-requests/{committee}` → `store` — name `committee-requests.store`
  - `POST /committee-requests/{committeeRequest}/submit` → `submitForReview` — name `committee-requests.submit`
  - `POST /committee-requests/{committeeRequest}/claim` → `claim` — name `committee-requests.claim`
  - `POST /committee-requests/{committeeRequest}/review/complete` → `completeReview` — name `committee-requests.review.complete`
  - `POST /committee-requests/{committeeRequest}/decide` → `decide` — name `committee-requests.decide`
  - `PUT /committee-requests/{committeeRequest}/assignment` → `updateAssignment` — name `committee-requests.assignment.update`
  - `PUT /committee-requests/{committeeRequest}/deadline` → `updateDeadline` — name `committee-requests.deadline.update`
  - `POST /committee-requests/{committeeRequest}/comments` → `storeComment` — name `committee-requests.comments.store`
  - `POST /committee-requests/{committeeRequest}/complete` → `complete` — name `committee-requests.complete`
  - `POST /committee-requests/{committeeRequest}/fulfillment` → `linkFulfillment` — name `committee-requests.fulfillment`
  - `GET /committee-requests/{committeeRequest}/attachment` → `download` — name `committee-requests.attachment`
  - `GET /committee-requests/{committeeRequest}/attachments/{attachment}` → `attachment` — name `committee-requests.attachments.show`
- **Admin routes**:
  - Same set plus:
  - `POST /committee-requests/{committeeRequest}/override` → `override` — name `committee-requests.override`
  - `PUT /committee-requests/{committeeRequest}/approval-assignee` → `reassignApproval` — name `committee-requests.approval-assignee.update`

- **Snapshot fact (22 November)**: At that time there was **no** dedicated `GET .../committee-requests/{committeeRequest}` show route. The old workflow UI opened detail modals via the index using fragment or `open_committee_request` flash. The approved GET show routes were added afterward; see the current-state correction at the top of this document.

- **Verified policy abilities** (`app/Policies/CommitteeRequestPolicy.php`):
  - `view` — scoped visibility (executive admin created/assigned/decided or member creator/belongs-committee).
  - `submitForReview` — draft + internal + eligible reviewer + creator is requester.
  - `startReview` — submitted stage + eligible reviewer + not creator.
  - `completeReview` — assigned reviewer + eligible authority + not creator; handles `committee_review` or `review` stages.
  - `approve` / `decline` — approval stage + eligible approver + not reviewer/creator; admin override via `emergencyOverride` (SuperAdmin + pending + accepted confirm).
  - `cancel` — pending + creator or SuperAdmin.
  - `assignReviewer` — pending + SuperAdmin (currently surfaced as reassignment capability).
  - `manageWorkflow` — open for workflow + executive admin assigned / member belongs committee; used for assignment/deadline updates.
  - `updateRemarks` — `cads` + secretariat/bypass; used for secretariat remarks.
  - `comment` / `requestClarification` — open for workflow + view.

- **Verified service methods** (`app/Services/CommitteeRequests.php`):
  - `create`, `submitForReview`, `claimReview`, `completeReview`, `recordFinalDecision`, `recordStatusChange`, `reassignApprovalAuthority`, `emergencyOverride`, `cancel`, `assign`, `updateDeadline`, `addComment`, `complete`, `updateSecretariatRemarks`, `linkDocumentFulfillment`.

- **Snapshot fact (22 November)**: `StoreCommitteeRequest` was create-only and no full original-field edit path was wired at that time. The later draft-management implementation added a dedicated edit route, request, policy, revision check, and service update path; its runtime behavior remains **NOT VERIFIED**.

### 9.3 Request Workspace Layout

Proposed continuous sections, no tabs (confirmed direction):

1. **Page header** — breadcrumb: Home / Committee Requests / {Reference} / {Subject}; status badge; source badge (internal/imported); contextual actions (e.g., Submit for Review, Cancel).
2. **Workflow progress** — PH → CM → FO stages with current stage highlighted; uses `workflow_stage` (`draft`, `submitted`, `committee_review`, `review`, `approval`, `null` after decision) and status (`pending`, `approved`, `declined`, `cancelled`). Must not introduce new states.
3. **Request information** — read-only fields: committee, kind, source, subject, requester name/email, submitted/created metadata, payload fields, response/decision data.
4. **Authorized editing** — only where policy allows:
   - Render inline edit forms ONLY for fields the current policy allows at the current workflow stage, backed by existing endpoints (`updateAssignment`, `updateDeadline`, `updateRemarks`).
   - For draft stage, workflow-level assignment is permitted via `manageWorkflow` when open; comments/assignment semantics remain stage-aware (submit enforces valid reviewer).
5. **Supporting files** — from `supportingAttachments()` (legacy single-file payload/import references) + activity/file records; download links via existing `attachment`/`attachments.show` routes.
6. **Comments** — list + add (kind: comment/clarification) via `storeComment` / `requestClarification`.
7. **Activity timeline** — from `activities` relation (actor, action, from/to status, notes, meta).
8. **Contextual workflow actions** — sidebar (desktop) / stacked (mobile) containing only currently authorized actions:
   - Member/Project Head: Submit for Review, Claim Review, Complete Review, Decide (approve/decline/cancel), Complete (approved), Link Fulfillment, Update Assignment/Deadline/Remarks, Comment/Clarification.
   - Admin: Decide, Override (H4), Reassign Approval, Update Assignment/Deadline/Remarks, Complete.
9. **Administrative actions** — admin override + reassign approval in contextual sidebar with H4 confirms.

Placement of every existing action:
- Submit for Review → header primary action (or workflow progress CTA).
- Claim Review → contextual sidebar (member).
- Complete Review → contextual sidebar (member).
- Decide (approve/decline/cancel) → contextual sidebar (member/admin).
- Update Assignment → contextual sidebar (admin via `manageWorkflow`; member admin?).
- Update Deadline → contextual sidebar.
- Update Remarks → contextual sidebar (secretariat/cads).
- Add Comment/Clarification → comments section inline form.
- Complete → contextual sidebar (member when approved+incomplete).
- Link Fulfillment → contextual sidebar (member with `linkFulfillment`).
- Override → contextual sidebar (SuperAdmin, H4).
- Reassign Approval → contextual sidebar (SuperAdmin, H4).

### 9.4 Full Operation Parity Matrix (Batch A)

For every existing modal action, map to new page action. Include failure paths:

| Existing Modal Action | New Page Action | Endpoint / Method | Success | Validation Error | Unauthorized | Stale State |
|----------------------|------------------|-------------------|---------|------------------|---------------|--------------|
| Details view | Page sections | GET show (new) | 200 + data | N/A | 403 via policy | 404 via findOrFail |
| Files view | Supporting Files section | GET attachment / attachments.show | Streamed download | N/A | 403 | 404 |
| Submit for Review | CTA in workflow progress/header | POST submit | Redirect back | Redirect back with errors | 403 | 409 (not draft) / 403 / 422 |
| Claim Review | Sidebar button | POST claim | Redirect back | Redirect back with errors | 403 | 409 (not submitted) / 403 |
| Complete Review | Sidebar button | POST review/complete | Redirect back | Redirect back with errors | 403 | 409 (not in review) / 403 / 422 |
| Decide (approve/decline/cancel) | Sidebar button | POST decide | Redirect back | Redirect back with errors | 403 | 409 (not approval stage) / 403 |
| Update Assignment | Sidebar inline form | PUT assignment | Redirect back | Redirect back with errors | 403 | 409 (not open for workflow) / 422 |
| Update Deadline | Sidebar inline form | PUT deadline | Redirect back | Redirect back with errors | 403 | 409 (not open) / validation |
| Update Remarks | Sidebar inline form | PUT remarks | Redirect back | Redirect back with errors | 403 (secretariat) | N/A |
| Add Comment | Comments section | POST comments | Redirect back | Redirect back with errors | 403 | 409 (not open) / 403 |
| Complete | Sidebar button | POST complete | Redirect back | Redirect back with errors | 403 | 409 (not approved+incomplete) / 403 |
| Link Fulfillment | Sidebar button | POST fulfillment | Redirect back | Redirect back with errors | 403 | 422 (bad document request) / 403 |

All actions preserve server-side authorization, transactions, locked-model semantics, notifications, mail after commit.

### 9.5 Draft-Editing Gap Assessment (historical snapshot)

| Question | Answer / Finding | Required Action |
|----------|-------------------|-----------------|
| Can creator edit original request fields after saving draft? | **No.** No update route/controller/service exists; `StoreCommitteeRequest` is create-only; `CommitteeRequestPolicy::update` is unwired. | **New functionality** — requires implementation approval. Recommend dedicated edit page at `/committee-requests/{id}/edit` with `UpdateCommitteeRequest` form request, service `update`, refined policy (draft-only + source internal + creator/secretariat), activity logging, and audit. Classify as new functionality requiring implementation approval. |
| Can creator edit workflow-level fields (assignment/deadline/remarks) after draft save? | **Yes** via existing endpoints when policy permits (`manageWorkflow`, `updateRemarks`), though assignment semantics differ per stage. | Preserve via sidebar inline edit; do not conflate with full request editing. |

**Recommendation**: For Batch A, do **not** add full draft editing. Surface only existing workflow-level edits authorized by policy. Full draft editing deferred to a separate approved feature.

### 9.6 Responsive Behavior Specification (Batch A Pages)

Breakpoints to specify (per owner direction):

| Breakpoint | Layout | Max-width | Actions | Editing |
|-----------|--------|-----------|---------|---------|
| **320px** | Single column; max-width ~100%; sections stacked; no horizontal overflow. Action sidebar → stacked below content or full-width action area. |
| **375px / 390px** | Single column; max-width ~100%; comfortable touch targets ≥44px; action buttons full-width secondary stacked. No horizontal overflow. |
| **768px** | Single column; content max-width ~720px; action sidebar stacks below content. No horizontal overflow. |
| **1024px** | Centered max-width (e.g., 960–1080px) with primary content + contextual action sidebar (right rail). Sidebar stacks below content when narrow. |
| **1440px** | Centered max-width (e.g., 1200px) with primary content + context sidebar; wide layout allows two-column content within primary. No horizontal overflow. |

For **1024px and above**: centered max-width desktop layout with primary content and contextual workflow/action sidebar (right rail).

For **<1024px**: single-column layout; action sidebar moves below primary content (not floating overlay).

Mobile: single-column; all authorized operations available; action buttons ≥44px; logical focus order; no nested scrolling traps; reduced motion; WCAG 2.2 AA target.

### 9.7 Full Operation Parity Matrix — Complete Batch A Action Inventory

Combined with section 9.4 and full modal matrix. Every existing successful, validation-error, unauthorized, stale-state path must be preserved. No action removed until replacement passes parity tests.

### 9.8 Exact Files to Create / Modify (historical source-only plan) — BATCH A

| File | Action |
|------|--------|
| `routes/web.php` | **Add only** necessary GET show routes: `GET /committee-requests/{committeeRequest}` (member + admin) named `committee-requests.show` / `admin.committee-requests.show`. Do **not** add update/destroy. |
| `app/Http/Controllers/Member/CommitteeRequestController.php` | Add `show(CommitteeRequest $committeeRequest): View` — authorize `view`, load relationships (creator, assignee, reviewedBy, approvalAssignee, approvalAssignment, approvalReassignedBy, activities.user, documentFulfillment, supporting attachments), return `view('member.committee-requests.show', [...])`. |
| `app/Http/Controllers/Admin/CommitteeRequestController.php` | Add `show(CommitteeRequest $committeeRequest): View` — authorize `view`, same data, plus admin capability data (override allowed per policy, reassign approval). |
| `resources/views/member/committee-requests/show.blade.php` | New page — continuous sections, no tabs; uses `<x-page-header>`, `@section('content')`, sections: Request Info, Workflow Progress, Request Information, Authorized Editing, Supporting Files, Comments, Activity. Contextual action sidebar (desktop) / stacked (mobile) with existing POST/PUT forms using existing endpoints. |
| `resources/views/admin/committee-requests/show.blade.php` | New page — same sections + admin contextual actions (Override, Reassign Approval). |
| `public/js/pages/committee-request-details.js` | Current vanilla JS owner for Committee Request detail interactions; section presentation is server-rendered and confirmations remain owned by `uim-confirm.js`. |
| `public/css/committee-request-workspace.css` | Scoped styles: centered max-width desktop (primary + right sidebar), single-column mobile, section spacing, action sidebar sticky behavior, workflow progress indicators, responsive. Load after `workspace-reference.css` on committee request workspace pages. |
| `tests/Feature/CommitteeRequestsTest.php` | Add: show page renders, sections present, action visibility per policy, inline edit endpoints, comment add, fulfillment link. |
| `tests/browser/committee-request-workspace-source.test.mjs` | Current offline source guard for the workspace contract. Authenticated browser flow remains unexecuted. |
| `tests/browser/committee-request-workspace-source.test.mjs` | Offline source guard: no tabs; no new mutation endpoints for full edit in Batch A; confirm `uim-confirm.js`; section IDs. |

### 9.9 Focused Regression Test Plan (Batch A)

| Test File | Action |
|-----------|--------|
| `tests/Feature/CommitteeRequestsTest.php` | Update: detail page assertions, section presence, action buttons per policy, inline edit, comments, fulfillment. |
| `tests/Feature/CommitteeRequestDetailsTest.php` | Update/consolidate: detail-level view/authorization tests. |
| `tests/browser/committee-requests.mjs` | Update: open workspace page instead of modal. |
| `tests/browser/committee-request-details.mjs` | Update/repurpose: workspace sections. |
| `tests/browser/committee-workflow.mjs` | Update: action flows through workspace. |
| `tests/browser/fulfillment-ui.mjs` | Update: fulfillment from workspace. |
| `tests/browser/modal-dirty-close.test.mjs` | Keep: confirm modal dirty-close contract for consequential actions (override/reassign/decide). |
| `tests/browser/confirm-form-context.test.mjs` | Keep: confirm context. |
| `tests/browser/protected-actions-source.test.mjs` | Keep: source contract. |
| H4 confirmation source guards | Keep: H4 confirms for override/reassign. |

Preserve historical H5 evidence; do not rerun full H5 suite.

### 9.10 Acceptance Criteria (Batch A)

1. Member can visit `/member/committee-requests/{id}` and see continuous sections (Request Info, Workflow Progress, Request Information, Authorized Editing, Supporting Files, Comments, Activity) with correct data.
2. Admin can visit `/admin/committee-requests/{id}` with same sections plus Override + Reassign Approval in contextual sidebar.
3. No tabs. Continuous sections. Desktop ≥1024px: centered max-width with primary content + contextual action sidebar. <1024px: single column, sidebar below content. Mobile: single column.
4. All action buttons present only when policy allows; consequential actions open `uim-confirm.js` dialog (H4 for override/reassign, C for decide/complete).
5. Inline edit of assignment/deadline/remarks works via existing endpoints when policy allows; no new mutation endpoints for full edit in Batch A.
6. Comments load/add via existing endpoint; fulfillment link via existing endpoint.
7. Files section lists attachments with download links.
8. Activity timeline shows all activities.
9. Workflow progress reflects PH → CM → FO without new states.
10. No full draft editing added (new functionality requires approval).

### 9.11 Remaining Blockers Requiring Approval

1. **Full draft editing** — not approved; must be separately approved as new functionality.
2. **Admin override placement** — contextual sidebar (recommended) vs. separate modal; confirm.
3. **Admin reassign approval placement** — contextual sidebar (recommended) vs. separate modal; confirm.
4. **Section ordering** — confirm ordering of sections.
5. **Mobile action placement** — sidebar below content vs. fixed action bar; confirm.
6. **Workflow progress component design** — custom vs. existing shared component; confirm.
7. **WCAG 2.2 AA verification** — target only until verified; no conformance claim.

---

## Appendix A: Key Source References

- Audit: `docs/audits/independent-third-party-audit.md`
- Redesign Rules: `docs/UIM_Redesign_Rules.md`
- Redesign Prompts: `docs/UIM_Redesign_Prompts.md`
- Routes: `routes/web.php`
- Controllers: `app/Http/Controllers/Member/CommitteeRequestController.php`, `Member/DocumentController.php`, `GuestRequestController.php`, `Admin/*`
- Policies: `app/Policies/CommitteeRequestPolicy.php`, `DocumentPolicy.php`, `GuestRequestPolicy.php`
- Models: `app/Models/CommitteeRequest.php`, `GuestRequest.php`, `Document.php`, `Folder.php`
- Views: `resources/views/member/committee-request-form.blade.php`, `committee-requests/_details.blade.php`, `documents/_detail-modal.blade.php`, `layouts/member.blade.php`, `layouts/admin.blade.php`, `layouts/base.blade.php`
- CSS: `public/css/ui.css`, `public/css/workspace-reference.css`, `public/css/documents-workspace-v2.css`, `public/css/selected-reworks.css`, `public/css/modal-reference.css`
- Tests: `tests/Feature/*`, `tests/browser/*`

---

**End of Blueprint** — This document is READ-ONLY. No implementation changes have been made.
