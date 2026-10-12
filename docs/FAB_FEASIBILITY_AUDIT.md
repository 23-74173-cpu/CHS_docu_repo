# CHS SC · UIM FAB Feasibility Audit

**Scope:** Existing CHS SC · UIM Laravel application

**Status:** Analysis only. No FAB implementation is included in this report.

**Evidence convention:**

- **Confirmed in codebase** means the action, route, handler, or permission was found in source.
- **Requires runtime verification** means the source indicates the behavior, but viewport behavior, loaded-fragment behavior, or live role data should still be checked in a browser.
- **Suggested improvement** means a UX recommendation, not an existing feature.

## 1. Executive Summary

The application has several strong FAB candidates, but a FAB should not become a second navigation system or a hiding place for important workflow controls.

### Highest-priority recommendations

1. **Highly Recommended:** Add a contextual FAB to the member Documents page for the existing `Upload document` modal.
2. **Highly Recommended:** Add a contextual FAB to the admin Documents page for the existing `Upload document` modal.
3. **Highly Recommended:** Add a contextual FAB to the member Requests page for the existing `New request` modal.
4. **Optional:** Group the three existing committee-submission entry points on the member Committee submissions page into a labeled FAB menu: CFIM request, CHEAR request, and CADS submission.
5. **Optional:** Group the existing `New member` action on the admin Members page if the page header and filters are visually crowded.
6. **Not Recommended:** Add a FAB to the public landing page, CMS editing pages, profile forms, request detail pages, or dashboard publishing controls.

The strongest candidates share three characteristics: they are page-level creation actions, they already open a modal or a dedicated form, and they can reuse existing routes and handlers without adding business logic.

The application has no generic FAB component today. It does have reusable modal and confirmation primitives:

- `resources/views/components/modal.blade.php:12-26`
- `resources/views/components/confirm-modal.blade.php:1-31`
- `frontend-preview/js/uim-confirm.js:67-107,181-215,247-271`
- `public/js/uim-confirm.js` mirrors the preview runtime

The application also has two role values, `admin` and `member`, rather than distinct authenticated roles for Adviser, President, Vice Presidents, CFIM, CHEAR, or CADS. Committee access comes from assignments on `User`, especially `committeeKeys()` and `belongsToCommittee()` in `app/Models/User.php:47-83`.

There is no analytics/reporting module in the inspected codebase. Dashboard statistics are operational counts, not analytics reports:

- Admin counts: `app/Http/Controllers/Admin/DashboardController.php:40-46`
- Member document statistics: `app/Http/Controllers/Member/DashboardController.php:32-54,69-84`

## 2. Inventory of Existing Pages and Actions

### Application shell and routing

**Confirmed in codebase:** `routes/web.php` contains 66 application routes. The primary page groups are:

| Area | Routes | Existing actions |
|---|---|---|
| Public landing | `GET /` | Browse sections, contact council, submit committee request entry points, login |
| Authentication | `GET/POST /login`, member/admin login, Google redirect/callback | Login, Google login, logout |
| Member dashboard | `member/dashboard` | Upload document, profile, document statistics, roster |
| Member documents | `member/documents` | Upload, search/filter, sort, download, details, share, edit, delete |
| Member document requests | `member/requests` | New request, filters, details, cancel, approve/decline, accept offers |
| Member committee submissions | `member/committee-requests` | CFIM request, CHEAR request, CADS submission, filters, decisions, remarks, attachments |
| Member profile | `member/profile` | Save personal information, change password, photo upload/remove |
| Admin dashboard | `admin/dashboard` | Preview draft, publish, links to CMS, committees, members, documents |
| Admin documents | `admin/documents` | Upload, filters, document actions, sharing, revocation |
| Admin requests | `admin/requests` | Filters, details, approve/decline/cancel/accept actions |
| Admin committee submissions | `admin/committee-requests` | Filters, approve/decline, remarks, attachments |
| Admin CMS content | `admin/content` | Save draft, image/portrait actions, preview |
| Admin committees | `admin/committees`, `admin/committees/{id}` | Open/edit committee, add/remove member rows, save draft, image actions |
| Admin members | `admin/members`, member create/edit | New member, search/filter, edit, create/save, delete, assignments |
| Notifications | `notifications/read`, `notifications/read-all` | Mark one/all notifications read |

**Confirmed in codebase:** Middleware and authorization are route/controller driven:

- Member routes: `routes/web.php:53-84`
- Admin routes: `routes/web.php:86-122`
- Role middleware alias: `bootstrap/app.php:21-36`
- Exact role enforcement: `app/Http/Middleware/EnsureRole.php:9-23`
- Active-session enforcement: `app/Http/Middleware/EnsureActiveSession.php:11-35`
- Document authorization: `app/Policies/DocumentPolicy.php:21-108`
- Document request authorization: `app/Policies/DocumentRequestPolicy.php:16-83`
- Committee request authorization: `app/Policies/CommitteeRequestPolicy.php:8-62`
- Member management authorization: `app/Policies/UserPolicy.php:7-18`
- CMS authorization: `app/Policies/SiteContentPolicy.php:8-13`

**Requires runtime verification:** The repository contains mirrored JavaScript under both `public/js/` and `frontend-preview/js/`. A FAB implementation would need to keep both deployed/static surfaces aligned, or establish which surface is authoritative before implementation.

### View and JavaScript architecture

**Confirmed in codebase:** Authenticated pages share:

- `resources/views/layouts/member.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/components/app-shell.blade.php`
- `resources/views/components/topbar.blade.php`
- `resources/views/layouts/base.blade.php`

The portal runtime uses vanilla JavaScript, not React or Vue:

- `public/js/ui.js` and `frontend-preview/js/ui.js`: shared initialization, loading states, lazy sections, fragment reinitialization
- `public/js/uim-confirm.js` and `frontend-preview/js/uim-confirm.js`: modal, confirmation, focus trap, Escape handling
- `public/js/portal-nav.js` and `frontend-preview/js/portal-nav.js`: same-origin GET interception and fragment swaps
- `public/js/sidebar.js` and `frontend-preview/js/sidebar.js`: responsive sidebar behavior
- Page modules under `public/js/pages/` and `frontend-preview/js/pages/`

**Confirmed in codebase:** `resources/js/app.js:1` is effectively empty, while the portal uses static JavaScript assets through `asset('js/...')` and `vite.config.js:8-10` builds the resource entry. A FAB should follow the existing static vanilla JavaScript pattern rather than introduce a new frontend framework.

## 3. Current Buttons and Their Functions

### Public landing page

View: `resources/views/uim-alternative.blade.php`

| Source | Existing action | Current behavior | FAB assessment |
|---|---|---|---|
| `uim-alternative.blade.php:450-489` | Home, Committees, Leadership, Contact, login, mobile menu | Navigation and public entry points | Keep visible; not FAB actions |
| `uim-alternative.blade.php:505-506` | Explore Committees, Contact the council | Anchor navigation and public contact modal | Keep visible; important orientation/CTA |
| `uim-alternative.blade.php:826` | Submit a committee request | Opens the public request/login modal flow | Optional only; a public page should not hide its main conversion action |
| `uim-alternative.blade.php:978` | Submit a committee request | Same request modal entry from request rows | Keep visible in the contextual row |
| `uim-alternative.blade.php:819,824,828,962` | Contact member/leader/committee | Opens the public contact modal | Keep visible where tied to a person; not a global FAB action |
| `uim-alternative.blade.php:572-573` | Discover other committees | Inline directory drawer toggle | Keep visible; it is section navigation, not an action menu |
| `uim-alternative.blade.php:623-641` | Send message, close/done | Contact modal workflow | Keep visible inside the modal |
| `uim-alternative.blade.php:650-656` | Log in to continue / request form | Request modal workflow | Keep visible inside the modal |

**Not Recommended:** A public landing FAB would compete with the existing centered CTAs, contact action, directory drawer, and committee-specific request controls. It would also make an institutional public page feel like an authenticated productivity tool.

### Member dashboard

View: `resources/views/member/dashboard.blade.php`

| Source | Existing action | FAB assessment |
|---|---|---|
| `member/dashboard.blade.php:55-56` | Upload document | Strong candidate, but only if the page-level quick action is replaced rather than duplicated |
| `member/dashboard.blade.php:57-58` | View documents / Edit profile | Keep as visible navigation/context actions |
| `member/dashboard.blade.php:79` | Upload document in empty state | Keep visible as an empty-state action; do not add a second FAB beside it |
| `member/dashboard.blade.php:110` | View full roster | Keep visible; it is contextual information access |
| `member/dashboard.blade.php:140-143` | Disabled Upload document | Keep the disabled explanation visible when the user has no committee assignment |

**Recommendation:** Optional. The dashboard already has a `quick-actions` area. A FAB only improves the page if the visible quick action is intentionally replaced on mobile. It should not coexist with both upload buttons.

### Member Documents

View: `resources/views/member/documents.blade.php` and `resources/views/documents/*`

| Source | Existing action | Required permission | FAB assessment |
|---|---|---|---|
| `member/documents.blade.php:19` | Upload document | `DocumentPolicy::upload`; active member committee assignment | **Highly Recommended** |
| `documents/_results.blade.php:47` | Upload document empty-state action | Same upload authorization | Keep as empty-state fallback; hide only when a FAB is visible and the empty state remains clear |
| `documents/_card.blade.php:46-50` | Download, Details, Share | Per-document policy | Keep row-specific and contextual |
| `documents/_detail-modal.blade.php:13-149` | Download, edit/save, delete, offer/send, revoke | Per-document policies and admin/member role | Keep inside detail modal; do not hide in a page-global FAB |
| `member/documents.blade.php:34-51` | Search, filters, reset | None beyond page access | Keep visible |
| `document-filter.js:18-200` | Filter, sort, pagination, history | Page access | Keep visible |

**Recommendation:** Highly Recommended. Upload is the single clear creation action, the page is action-dense, and an upload modal already exists. The FAB should invoke `data-open-modal="uploadModal"`; it should not recreate upload validation, progress, or XHR behavior.

### Member Requests

View: `resources/views/member/requests.blade.php` and `resources/views/requests/*`

| Source | Existing action | Required permission | FAB assessment |
|---|---|---|---|
| `member/requests.blade.php:24` | New request | `DocumentRequestPolicy::createRequest`; member with committee assignment | **Highly Recommended** |
| `requests/_results.blade.php:42` | New request empty-state action | Same policy | Keep as empty-state fallback or replace only when the FAB remains discoverable |
| `member/requests.blade.php:29-31` | Incoming, Outgoing, Offers tabs | Page context | Keep visible |
| `member/requests.blade.php:36-75` | Search/filter/reset | Page context | Keep visible |
| `requests/_card.blade.php:34-41` | Details, cancel | Per-request policy | Keep row-specific |
| `requests/_detail-modal.blade.php:61-89` | Approve/share, accept, decline, cancel | Per-request policy | Keep inside detail modal |

**Recommendation:** Highly Recommended. `New request` is a page-level creation action and already opens `newRequestModal`. The FAB can use the existing `data-open-modal` contract.

### Member Committee submissions

View: `resources/views/member/committee-requests.blade.php` and `resources/views/member/committee-request-form.blade.php`

| Source | Existing action | Required permission | FAB assessment |
|---|---|---|---|
| `member/committee-requests.blade.php:21-23` | CFIM request, CHEAR request, CADS submission | Authenticated member plus `CommitteeRequestPolicy::create`; assignment availability | Optional/high-value candidate |
| `member/committee-request-form.blade.php:19-47` | Submit request, upload attachment, cancel | Existing protected form route and FormRequest | Keep visible inside the form |
| `committee-requests/_card.blade.php:37` | Supporting document | Per-request access | Keep visible in the row/detail context |
| `committee-requests/_card.blade.php:40-68` | Approve/decline | Committee assignment or admin authorization | Keep visible in review context; never put in a generic FAB |
| `member/committee-requests.blade.php:28-44` | Search/filter/reset | Page access | Keep visible |

**Recommendation:** Optional. A labeled FAB with exactly three creation actions could reduce header clutter. It must not use a generic `+` alone because CFIM, CHEAR, and CADS have different forms and destinations.

### Member profile

View: `resources/views/member/profile.blade.php` and `resources/views/components/image-picker.blade.php`

Existing actions include save personal information, change password, browse/clear/upload photo, and remove photo:

- Personal information: `member/profile.blade.php:44-63`
- Password: `member/profile.blade.php:75-98`
- Image picker: `components/image-picker.blade.php:38-84`

**Not Recommended:** Save, cancel, password changes, and photo removal are form-local or destructive. A FAB would hide the actions users need while editing.

### Admin dashboard

View: `resources/views/admin/dashboard.blade.php`

| Source | Existing action | FAB assessment |
|---|---|---|
| `admin/dashboard.blade.php:18` | Preview draft | Keep visible in the dashboard action area |
| `admin/dashboard.blade.php:19-26` | Publish | Keep visible; it is high-impact and confirmation-protected |
| `admin/dashboard.blade.php:51,53,65-67` | Open CMS, committees, members, documents | Keep visible as dashboard navigation |

**Not Recommended:** Do not put Preview or Publish inside a FAB. Publish affects the public site and should remain immediately visible with its confirmation language.

### Admin Documents

View: `resources/views/admin/documents.blade.php` and `resources/views/documents/*`

| Source | Existing action | Required permission | FAB assessment |
|---|---|---|---|
| `admin/documents.blade.php:23` | Upload document | Admin route plus `DocumentPolicy::upload` | **Highly Recommended** |
| `documents/_upload-modal.blade.php:9-51` | Upload form and progress flow | Existing upload module | Reuse directly |
| `documents/_detail-modal.blade.php:104-149` | Revoke/send/share | Admin/document policies | Keep contextual |
| `admin/documents.blade.php:27-65` | Filters/search/reset | Page context | Keep visible |

**Recommendation:** Highly Recommended. This is the clearest admin FAB because Upload is the one global creation action and the existing upload modal already handles validation, confirmation, progress, and errors.

### Admin Requests

View: `resources/views/admin/requests.blade.php` and `resources/views/requests/*`

Existing actions are filtering, details, approve/share, accept, decline, and cancel:

- Filters: `admin/requests.blade.php:25-58`
- Details and row actions: `requests/_card.blade.php:33-46`
- Decision actions: `requests/_detail-modal.blade.php:45-90`

**Not Recommended:** There is no admin creation action. Review actions are row-specific and may be destructive or consequential. A FAB would reduce discoverability and weaken context.

### Admin Committee submissions

View: `resources/views/admin/committee-requests.blade.php` and `resources/views/committee-requests/*`

Existing actions are filters, attachments, approve/decline, and remarks:

- Filters: `admin/committee-requests.blade.php:24-49`
- Approve/decline: `committee-requests/_card.blade.php:40-58`
- Remarks: `committee-requests/_card.blade.php:62-67`

**Not Recommended:** No create action exists on this page. Review actions require row context and authorization.

### Admin CMS content

View: `resources/views/admin/content.blade.php`

Existing actions include preview, save draft, cancel/discard, and image picker actions:

- Preview: `admin/content.blade.php:8`
- Save draft: `admin/content.blade.php:18-25,131-132`
- Image actions: `components/image-picker.blade.php:38-84`

**Not Recommended:** Save, cancel, and image replacement are form-local. Preview and publish need immediate visibility. A FAB would make draft state harder to understand.

### Admin Committees and committee editor

Views:

- `resources/views/admin/committees.blade.php`
- `resources/views/admin/committee-edit.blade.php`

Existing actions include open/edit committee, add member row, remove member row, save draft, discard changes, and image picker actions:

- Open committee: `admin/committees.blade.php:41`
- Add member: `admin/committee-edit.blade.php:116`
- Remove member/row: `admin/committee-edit.blade.php:163,240`
- Save/discard: `admin/committee-edit.blade.php:18-22,200-205`

**Recommendation:** Not Recommended for the current implementation. `Add member` belongs beside the member repeater, and there is no confirmed route/action for creating a committee itself. A FAB would separate the action from the data it modifies.

### Admin Members

View: `resources/views/admin/members.blade.php` and `resources/views/admin/member-modal.blade.php`

| Source | Existing action | Required permission | FAB assessment |
|---|---|---|---|
| `admin/members.blade.php:9` | New member | `UserPolicy::manageMembers`; admin role | Optional to Highly Recommended |
| `admin/members.blade.php:15-32` | Search/filter/reset | Page context | Keep visible |
| `admin/members.blade.php:63` | Edit member | Row context | Keep visible |
| `admin/member-modal.blade.php:51` | Add assignment | Admin/member-management context | Keep inside member modal |
| `admin/member-modal.blade.php:78-92` | Cancel/save/delete | Form/destructive context | Keep visible inside modal |

**Recommendation:** Optional. `New member` is a clean page-level creation action and can reuse the existing `memberModal`. Do not put Edit, Add assignment, or Delete in the FAB; those require a selected member.

### Notifications, account, and navigation

Shared controls:

- Notifications: `resources/views/components/topbar.blade.php:40-73`
- Account/profile/sign out menu: `resources/views/components/topbar.blade.php:75-97`
- Sidebar navigation/logout: `resources/views/components/app-shell.blade.php:21-52`
- Menu handling: `resources/views/components/topbar.blade.php:101-149`, `public/js/sidebar.js`

**Not Recommended:** These are already contextual menus. Adding a second floating menu would duplicate navigation and account behavior.

## 4. Recommended FAB Locations

### A. Member Documents — Highly Recommended

- **Page/route:** `member.documents`, `GET /member/documents`
- **Existing action:** Upload document
- **Current location:** `resources/views/member/documents.blade.php:19`
- **Proposed FAB label:** `+` with accessible label `Document actions`
- **Expanded item:** Upload document
- **Required permission:** Authenticated member with an active committee assignment; server-side `DocumentPolicy::upload`
- **Existing handler:** `data-open-modal="uploadModal"`; upload module at `public/js/pages/upload.js`
- **Original button:** Replace the page-header button on mobile; retain the desktop header button or choose one responsive presentation, not both
- **Benefit:** Preserves search/filter space and gives the page one obvious creation action
- **Disadvantage:** A one-item FAB may add unnecessary interaction on desktop; use it primarily on mobile or when the header is crowded

### B. Admin Documents — Highly Recommended

- **Page/route:** `admin.documents`, `GET /admin/documents`
- **Existing action:** Upload document
- **Current location:** `resources/views/admin/documents.blade.php:23`
- **Proposed FAB label:** `+` with accessible label `Document actions`
- **Expanded item:** Upload document
- **Required permission:** Admin route middleware and `DocumentPolicy::upload`
- **Existing handler:** `data-open-modal="uploadModal"`; `public/js/pages/upload.js`
- **Original button:** Keep desktop header action or swap it only at mobile breakpoint
- **Benefit:** Same interaction model as member Documents, with minimal implementation duplication
- **Disadvantage:** The action may be too easy to miss if the FAB is the only desktop affordance

### C. Member Requests — Highly Recommended

- **Page/route:** `member.requests`, `GET /member/requests`
- **Existing action:** New request
- **Current location:** `resources/views/member/requests.blade.php:24`
- **Proposed FAB label:** `+` with accessible label `Request actions`
- **Expanded item:** New request
- **Required permission:** `DocumentRequestPolicy::createRequest`; member with committee assignment
- **Existing handler:** `data-open-modal="newRequestModal"`; shared `uim-confirm.js`
- **Original button:** Replace only on mobile if the desktop page header remains clear
- **Benefit:** Keeps Incoming/Outgoing/Offers tabs and filters visible while grouping one page-level creation action
- **Disadvantage:** A single-item menu can be over-designed; a visible page-header button may be better on desktop

### D. Member Committee submissions — Optional

- **Page/route:** `member.committee-requests`, `GET /member/committee-requests`
- **Existing actions:** CFIM request, CHEAR request, CADS submission
- **Current location:** `resources/views/member/committee-requests.blade.php:21-23`
- **Proposed FAB label:** `+` with accessible label `Submit a committee request`
- **Expanded items:** CFIM request, CHEAR request, CADS submission
- **Required permission:** Authenticated member with appropriate committee/request policy access; verify exact assignment behavior at runtime because route middleware and policy behavior differ
- **Existing handlers/routes:** `member.committee-requests.create`, `member.committee-requests.store`, `Member\CommitteeRequestController`
- **Original buttons:** Remove only if the three FAB items have clear text labels and remain visible on desktop; otherwise retain desktop buttons and use FAB on mobile only
- **Benefit:** Groups three related creation destinations without hiding filters or review actions
- **Disadvantage:** Three similarly weighted menu items can be slower than the current visible buttons; test with members who submit to multiple committees

### E. Admin Members — Optional

- **Page/route:** `admin.members`, `GET /admin/members`
- **Existing action:** New member
- **Current location:** `resources/views/admin/members.blade.php:9`
- **Proposed FAB label:** `+` with accessible label `Member actions`
- **Expanded item:** New member
- **Required permission:** `UserPolicy::manageMembers`; admin role
- **Existing handler:** Existing `memberModal` and `admin.members.store`
- **Original button:** Keep visible on desktop unless the header is intentionally simplified; mobile replacement is more justified
- **Benefit:** Leaves the member search/filter area focused on finding existing accounts
- **Disadvantage:** Admins may expect account creation beside the page title; hiding it can reduce discoverability

## 5. Proposed FAB Menu Items per Page

| Page or route | Existing action | Current button location | Proposed FAB label/menu | Required permission | Existing route or handler | Original button | Recommendation |
|---|---|---|---|---|---|---|---|
| `member.documents` | Upload document | `member/documents.blade.php:19` | `+` → Upload document | Member + assigned committee + `DocumentPolicy::upload` | `data-open-modal="uploadModal"`, `pages/upload.js` | Mobile replacement; desktop visible | Highly Recommended |
| `admin.documents` | Upload document | `admin/documents.blade.php:23` | `+` → Upload document | Admin + `DocumentPolicy::upload` | `data-open-modal="uploadModal"`, `pages/upload.js` | Mobile replacement; desktop visible | Highly Recommended |
| `member.requests` | New request | `member/requests.blade.php:24` | `+` → New request | `DocumentRequestPolicy::createRequest` | `data-open-modal="newRequestModal"`, `uim-confirm.js` | Mobile replacement; desktop visible | Highly Recommended |
| `member.committee-requests` | CFIM request, CHEAR request, CADS submission | `member/committee-requests.blade.php:21-23` | `+` → three labeled committee requests | Authenticated member and existing committee-request policy | `member.committee-requests.create` and controller | Mobile-first; retain desktop if clearer | Optional |
| `admin.members` | New member | `admin/members.blade.php:9` | `+` → New member | Admin + `UserPolicy::manageMembers` | `memberModal`, `admin.members.store` | Mobile replacement; desktop likely visible | Optional |

### Actions deliberately excluded from the table

- Search/filter/reset controls: users need them while scanning results.
- Sort, pagination, and tabs: they are navigation/state controls, not creation actions.
- Save, cancel, and submit buttons inside forms: they need to remain adjacent to the fields they affect.
- Publish: high-impact and must remain visible with its confirmation context.
- Approve, decline, accept, cancel, revoke, delete, and remove: destructive or row-specific.
- Contact, details, download, view members, and profile actions: contextual to a specific record/person.
- Primary navigation, notifications, account menu, logout, and back-to-top: already have established locations.

## 6. Role-Based Visibility and Permissions

### Role model found in code

**Confirmed in codebase:** `app/Models/User.php:19-33` defines `admin` and `member` role helpers. Adviser, President, Vice Presidents, CFIM members, CHEAR members, and CADS members are not separate authorization roles in the model.

### Adviser, President, and Vice Presidents

**Confirmed in codebase:** Leadership roles are content data on the public landing page, not authenticated permission roles. The landing view renders leadership contacts in `resources/views/uim-alternative.blade.php:947-963`.

**FAB conclusion:** Do not infer FAB permissions from leadership titles. If an individual has a member account, visibility must come from `isMember()` and committee assignments. If an individual has an admin account, admin policy/middleware applies.

### CFIM, CHEAR, and CADS members

**Confirmed in codebase:** Committee access comes from `User::committeeKeys()`, `belongsToCommittee()`, and related policy checks:

- `app/Models/User.php:47-83`
- `app/Policies/DocumentPolicy.php:46-108`
- `app/Policies/DocumentRequestPolicy.php:25-68`
- `app/Policies/CommitteeRequestPolicy.php:12-62`

**FAB conclusion:** A committee-specific FAB item must be rendered only when the existing authorization logic says the user can perform the action. The UI should not assume that every member can upload to or submit for every committee.

### Multi-committee users

**Confirmed in codebase:** The member layout exposes a committee context selector at `resources/views/layouts/member.blade.php:29-39`, and `CommitteeContext` validates selected committee membership at `app/Services/CommitteeContext.php:16-28`.

**FAB conclusion:** The FAB must respect both active context and multi-committee scope. For documents, the upload modal should continue receiving its server-provided committee options. For requests, the menu should either show only allowed destinations or make the destination explicit after opening. Never infer the target committee solely from the selected label in the DOM.

### Administrators

**Confirmed in codebase:** Admin routes use `auth`, `role:admin`, and `active.session` middleware in `routes/web.php:89-122`. Member management uses `UserPolicy::manageMembers` in `app/Http/Controllers/Admin/MemberAccountController.php:24,71,78,115,123,166`.

**FAB conclusion:** Admin FABs may expose Upload document and New member only on their respective pages. Do not expose Publish, Delete, Revoke, Approve, or Decline from a generic FAB. Those actions require high-context confirmation and often operate on a selected record.

### Authorization rule for any future FAB

The server must remain the source of truth. A FAB should be rendered from server-provided capabilities or from an already-authorized page action. Hiding a menu item is not authorization. Existing routes, FormRequests, policies, and middleware must continue to reject unauthorized requests.

## 7. Actions That Must Remain Visible

### Primary navigation and orientation

Keep sidebar navigation, section tabs, breadcrumbs, Contact, profile, notifications, logout, and back-to-top controls in their current locations:

- `resources/views/components/app-shell.blade.php:21-52`
- `resources/views/components/topbar.blade.php:40-97`
- `resources/views/layouts/member.blade.php:7-39`
- `resources/views/layouts/admin.blade.php:7-47`

These controls establish orientation and should not be hidden behind a second menu.

### Search, filters, sort, tabs, and pagination

Keep filters visible on document, request, committee-request, and member pages. The filter modules rely on visible form state and fragment replacement:

- `frontend-preview/js/pages/document-filter.js:18-200`
- `frontend-preview/js/pages/async-filter.js:17-200`
- `resources/views/member/documents.blade.php:32-53`
- `resources/views/member/requests.blade.php:36-75`
- `resources/views/member/committee-requests.blade.php:28-44`
- `resources/views/admin/members.blade.php:13-34`

Putting these in a FAB would slow repeated scanning and make active filters harder to understand.

### Save, cancel, submit, and discard controls

Keep form controls next to the form they operate on:

- Profile save/password forms: `resources/views/member/profile.blade.php:44-98`
- CMS save draft: `resources/views/admin/content.blade.php:18-25,131-132`
- Committee edit save/discard: `resources/views/admin/committee-edit.blade.php:18-22,200-205`
- Committee request submit: `resources/views/member/committee-request-form.blade.php:19-47`
- Member create/edit: `resources/views/admin/member-modal.blade.php:10-93`

### Destructive and consequential actions

Keep Delete, Remove, Revoke, Cancel, Decline, Approve, Accept, and Publish in their contextual surfaces. Their existing confirmation attributes provide important explanation:

- `data-confirm` handling: `frontend-preview/js/uim-confirm.js:159-215`
- Publish: `resources/views/admin/dashboard.blade.php:17-27`
- Member delete: `resources/views/admin/member-modal.blade.php:84-92`
- Document delete/revoke: `resources/views/documents/_detail-modal.blade.php:73-82,149`
- Request decisions: `resources/views/requests/_detail-modal.blade.php:45-90`

### Row-specific actions

Keep Details, Download, Share, Contact, View Members, and member/committee decisions beside the record they affect. A global FAB cannot carry enough context for these actions.

## 8. Desktop and Mobile Recommendations

### Desktop

- Keep the current page-header primary action visible for the strongest actions.
- Use a FAB only when the page has multiple related page-level creation actions or when the existing header becomes crowded.
- Do not show both a desktop FAB and an identical page-header button at the same time.
- Keep row actions and filters unchanged.

### Mobile

- Mobile is the strongest context for a FAB because page headers and filter controls are space-constrained.
- Replace, rather than duplicate, the page-header Upload/New request/New member button at the mobile breakpoint.
- Use text labels in the expanded menu; a bare plus icon is insufficient for CFIM/CHEAR/CADS request choices.
- Place the FAB above the mobile safe area and above any persistent bottom navigation if one is introduced later. No persistent bottom navigation currently exists in the inspected codebase.

### Pages that should not receive a FAB

- Public landing page: visible CTAs already express the primary actions.
- Profile and edit forms: actions belong beside fields.
- Admin CMS/content and committee editor: draft/publish and save/discard need immediate visibility.
- Request/document detail modals: actions depend on the selected record.
- Notifications and account menu: an established topbar menu already exists.

**Requires runtime verification:** Exact breakpoints, safe-area behavior, keyboard focus visibility, and overlap with mobile sidebars should be checked after a prototype. The source has responsive sidebar behavior, but no FAB-specific safe-area styles.

## 9. Suggested FAB Design and Interaction

### Visual direction

Use the existing UIM language rather than introducing a new component style:

- Pine-green primary button using the existing `--pine` token.
- Paper/off-white menu surface using existing `--paper` or `--paper-2` tokens.
- Existing `x-icon` component for Upload, Plus, and user-related actions.
- Square or lightly rounded shape consistent with existing portal controls; avoid a glossy circular treatment if it conflicts with the restrained institutional UI.
- Maximum of three expanded actions. Four should be a hard upper limit only when labels are short and the page context is strong.
- Each expanded item should include an icon and text label.

### Interaction requirements

**Suggested improvement:** A future FAB controller should provide:

- One semantic `button` with `aria-expanded` and `aria-controls`.
- A labeled action container with `role="menu"` only if true menu keyboard behavior is implemented; otherwise use a labeled group of buttons/links.
- Escape-key dismissal.
- Click-outside dismissal.
- Focus movement to the first expanded action and restoration to the FAB on close.
- Arrow-key behavior only if the component follows the menu pattern consistently.
- A visible focus ring matching existing `:focus-visible` styles.
- Reduced-motion handling using the existing motion conventions.
- No viewport-level transform, scroll locking, or fixed-height page panels.
- Collision protection near pagination, footer controls, modals, and mobile sidebar overlays.

### Better alternatives on some pages

- A normal page-header button is better than a one-item FAB on desktop Documents and Requests pages.
- A small action group is better than a FAB for the three committee request destinations if the page already has enough horizontal room.
- A contextual row menu is better than a FAB for document sharing/revocation and request decisions.
- The existing topbar profile and notification menus are better than consolidating them into a new FAB.

## 10. Technical Implementation Approach

### Recommended architecture

**Suggested improvement:** Build a reusable Blade component, for example `resources/views/components/contextual-fab.blade.php`, with page-specific action definitions passed by the page. Do not implement it as a new frontend framework.

The component should accept:

- An accessible FAB label.
- A stable control ID.
- A list of already-authorized action descriptors.
- Existing `href`, `data-open-modal`, or form attributes.
- Optional visibility metadata supplied by the controller/view model.

### Vanilla JavaScript controller

Add one shared controller to the existing static runtime, preferably initialized by the existing `ui.js` page-module lifecycle:

- Shared initialization pattern: `frontend-preview/js/ui.js:308-351`
- Existing modal contract: `frontend-preview/js/uim-confirm.js:181-215`
- Existing focus/keyboard reference: `resources/views/components/topbar.blade.php:101-149`

The controller should only manage FAB expansion, dismissal, focus, and animation. It should not submit requests, upload documents, publish content, or duplicate authorization logic.

### Reuse existing handlers

- Upload: use `data-open-modal="uploadModal"`; do not duplicate `upload.js`.
- New request: use `data-open-modal="newRequestModal"`; do not duplicate `uim-confirm.js`.
- New member: use the existing `memberModal` contract and `admin.members.store` form.
- Committee submissions: use existing named routes and create forms; do not post directly from the FAB.
- Destructive actions: keep the existing `data-confirm` form.

### Portal navigation and async fragments

`portal-nav.js` swaps `.main .wrap` after same-origin GET navigation:

- `frontend-preview/js/portal-nav.js:41-62,118-221`

The FAB should live in the stable page shell or page view outside asynchronously replaced result fragments. If page content is swapped, `ui.js` must initialize the FAB exactly once after each swap. Avoid global duplicate event listeners.

### Authorization and capability data

Render action descriptors only from page data that already reflects authorization, but continue relying on server middleware, FormRequests, and policies. A hidden FAB action is not a security control.

Recommended capability mapping:

- Upload document: `DocumentPolicy::upload`
- New document request: `DocumentRequestPolicy::createRequest`
- Committee submission: `CommitteeRequestPolicy::create`
- New member: `UserPolicy::manageMembers`

No new permission should be introduced solely to support a FAB.

### Static preview consideration

**Confirmed in codebase:** `frontend-preview/` contains mirrored static assets and an exporter. Any future FAB implementation must either update both `public/js` and `frontend-preview/js`, or change the build/source convention deliberately. The audit does not recommend changing that convention as part of FAB work.

## 11. Potential UX and Accessibility Problems

### Discoverability

A FAB can hide a primary action behind an icon. This is acceptable for Upload/New request only when the expanded menu has a visible label and the action remains discoverable on desktop.

### One-item FABs

A one-item menu may add friction instead of removing it. On desktop, retain the existing page-header button. A mobile-only FAB is more defensible for Documents and Requests.

### Authorization leaks

Do not render Admin member creation, Publish, or committee-specific actions for users without those capabilities. Do not rely on disabled buttons as the authorization mechanism.

### Row-context loss

Do not move Details, Share, Approve, Decline, Delete, or Revoke into a page-global FAB. Users need to know which record will be affected.

### Keyboard and screen readers

The component must expose an accessible name, preserve focus, support Escape, and avoid trapping focus in a non-modal menu. If `role="menu"` is used, implement the required keyboard behavior; otherwise use a labeled button group.

### Motion and reduced motion

Use a short opacity/transform transition only for the compact menu. Disable or reduce it under `prefers-reduced-motion: reduce`. Do not introduce GSAP or a new animation library.

### Mobile overlap

The fixed control must not obscure pagination, form submit controls, the footer, or the responsive sidebar. A bottom offset should account for `env(safe-area-inset-bottom)` if the FAB is fixed on mobile.

**Requires runtime verification:** These overlap and focus concerns cannot be proven from source alone. Verify at narrow mobile widths, with the sidebar open, with modal open, and near the bottom of long lists.

## 12. Prioritized Recommendations

| Priority | Page | Recommendation | Benefit | Complexity | Potential disadvantage |
|---|---|---|---|---|---|
| 1 | Member Documents | FAB/mobile action for Upload document | High; one clear creation action and existing modal | Low | Can be redundant on desktop if not responsive-only |
| 2 | Admin Documents | FAB/mobile action for Upload document | High; same proven upload flow | Low | Admins may prefer the visible header action |
| 3 | Member Requests | FAB/mobile action for New request | High; preserves tabs and filters | Low | One-item FAB may be unnecessary on desktop |
| 4 | Member Committee submissions | Labeled FAB with CFIM/CHEAR/CADS request choices | Medium-high; reduces three header buttons | Medium | Three destinations may be less discoverable than visible buttons |
| 5 | Admin Members | FAB/mobile action for New member | Medium; separates creation from filters | Low-medium | Creation is already easy to find in the page header |
| 6 | Member Dashboard | Replace mobile quick action with Upload FAB only if needed | Low-medium; reduces duplicated header/empty-state action | Low | Dashboard already has clear quick actions |
| 7 | Public landing | Do not add a FAB; retain visible request/contact CTAs | Low benefit, high discoverability risk | Low | No FAB visual consistency on public page |
| 8 | Admin dashboard/CMS | Do not add FAB for Preview, Publish, Save, or Discard | Protects high-impact workflow context | None | None; visible controls are preferable |
| 9 | Detail pages/modals | Do not add FAB for row decisions or destructive actions | Preserves record context and safety | None | None; existing contextual controls are correct |

## 13. Final Recommendation

Do not add one global FAB to UIM. Add a reusable contextual FAB component only where a page has one or more page-level creation actions that already exist and already have a modal or route:

1. Start with **mobile-only or mobile-first Upload document** on member and admin Documents pages.
2. Add **New request** to the member Requests page using the existing modal.
3. Consider a labeled three-item menu for **CFIM request, CHEAR request, and CADS submission** only after checking whether members find the current visible choices difficult to discover.
4. Consider **New member** on admin Members as a secondary rollout, not a global default.

Keep all filters, navigation, form submits, publish controls, destructive actions, and row-specific actions visible. Reuse existing `data-open-modal`, `data-confirm`, named routes, policies, and portal initialization. Do not introduce React, Vue, GSAP, a new permissions model, or duplicate business logic.

## Appendix: Evidence Summary

### Confirmed in codebase

- Current page and route inventory from `routes/web.php` and the Blade views under `resources/views/`.
- Existing upload, new-request, member-creation, committee-request, modal, confirmation, filtering, and navigation handlers.
- Existing authorization middleware, policies, FormRequests, and committee assignment methods.
- No generic FAB component.
- No analytics/reporting module beyond dashboard counts and document statistics.

### Requires runtime verification

- Exact desktop/mobile breakpoint at which a header button should be replaced by a FAB.
- FAB overlap with pagination, footers, mobile sidebar, and open modals.
- Portal fragment reinitialization behavior if the FAB is placed inside a swapped page region.
- Committee-specific request visibility for multi-committee members under real assignment data.
- Whether members prefer three visible committee request buttons or a labeled expanded menu.

### Suggested improvement

- Reusable Blade FAB component with page-provided, already-authorized actions.
- Shared vanilla controller initialized through the existing `ui.js` lifecycle.
- Responsive behavior that keeps desktop primary actions visible and uses the FAB selectively on mobile.
