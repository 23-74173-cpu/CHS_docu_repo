# CHS SC · UIM Client Requirements Audit

**Audit type:** Read-only architecture, security, QA, and UI/UX audit
**Audit date:** 2026-10-13
**Application:** Laravel 13.35.0, PHP 8.5.8, MySQL
**Inspected environment:** Local application environment, `APP_ENV=local`, debug enabled, default connection `mysql`
**Data safety:** No migrations, seeders, writes, account changes, uploads, approvals, or destructive commands were run.

## 1. Executive Summary

The codebase contains a working Laravel portal with two separate request concepts:

- `document_requests`: cross-committee requests and offers for access to documents.
- `committee_requests`: operational submissions for CFIM, CHEAR, and CADS, with assignment, review, decision, clarification, completion, notifications, and activity history.

The most important gap is structural: only three committees are configured as authenticated operational committees. The other seven are represented as provisional public directory records, but they are not valid committee identities for authenticated workspaces, document ownership, member assignments, or request targets. The current system therefore cannot support the clarified requirement that all ten committees request forms/documents from operational committees.

The reported document-request defects are mostly confirmed:

1. The current local request is from `cfim` to `chear`, while the inspected database has documents owned by `cfim` and no eligible `chear` documents. The member response view correctly scopes selectable documents to the responding committee, so it renders an empty eligible-document state.
2. The approval button remains enabled when the eligible-document list is empty. Submitting it reaches `DocumentRequests::approve()`, which throws HTTP 422 with `Choose at least one document.` The current non-AJAX form path surfaces that exception as an error page.
3. A submitted request is visible in the `Outgoing` tab, not the default `Incoming` tab. This is expected by the current query, but the UI does not make the distinction prominent enough for a submitter who expects a universal “my requests” list.
4. The request form has subject, purpose, and reference fields only. It has no requested-document/form selector and no `Other` branch.

Authorization is generally stronger than the UI currently communicates. Committee scope is enforced in policies and query scopes, private document storage is used, direct downloads are policy checked, restricted documents are excluded from member-mediated sharing, and UAT tests cover many important boundaries. The main security concerns are configuration/data-model gaps rather than an identified route bypass.

The practical recommendation is a restricted external requester portal: verified institutional identity plus a committee affiliation workflow, separate from internal operational workspaces. For this student-council context, this is preferable to creating full internal accounts for all seven committees. The exact identity mechanism requires client confirmation because Google domain verification alone proves institutional identity, not committee affiliation.

## 2. Current System Architecture

### Runtime and delivery

- Laravel application using server-rendered Blade views, session authentication, Eloquent models, Form Requests, policies, services, database notifications, and Vite/Tailwind dependencies.
- Active public route: `/` → `LandingController@index` → `resources/views/uim-alternative.blade.php` (`routes/web.php:27`; `app/Http/Controllers/LandingController.php:9-15`).
- Portal CSS is primarily loaded from `public/css/ui.css`, not `resources/css/app.css` (`resources/views/layouts/base.blade.php:20`; `resources/css/app.css`).
- Portal JavaScript is split between shared scripts and dynamically loaded page modules (`resources/views/layouts/base.blade.php:693-696`; `public/js/ui.js:314-350`).
- Member and admin shells share `layouts/base.blade.php` and `components/app-shell.blade.php` while using separate route prefixes and navigation definitions.

### Authentication and authorization

- One login accepts only `admin` and `member` roles and routes to the corresponding dashboard (`app/Http/Controllers/Auth/LoginController.php:29-47`).
- Google sign-in links only existing accounts by verified Google subject or verified email; it does not create accounts or change roles/assignments (`app/Http/Controllers/Auth/GoogleController.php:14-21,76-115`).
- Admin routes use `auth`, `role:admin`, and `active.session`; member routes use `auth`, `role:member`, and `active.session` (`routes/web.php:55-75,95-136`).
- Committee-request routes intentionally use `auth` and `active.session` without the member role middleware because administrators can access the queue; policies remain the assignment-level source of truth (`routes/web.php:77-90`).
- `EnsureActiveSession` supports one active session per account (`app/Http/Middleware/EnsureActiveSession.php:13-35`).

### Data and storage

- User role fields are stored on `users`; active multi-committee assignments are stored in `user_committee_assignments`.
- Documents are soft-deletable and stored on the private `documents` disk. Downloads stream through controller routes and policies (`app/Models/Document.php:51-79`; `app/Http/Controllers/Member/DocumentController.php:103-156`).
- Document visibility is based on owning committee or active committee/user shares. Restricted documents are not eligible for member-mediated request approval (`app/Policies/DocumentPolicy.php:23-113`; `app/Services/DocumentRequests.php:108-119`).
- Site content is draft-first and published through a separate action (`app/Services/UimContent.php:330-361`; `resources/views/admin/content.blade.php:18-23`).

## 3. Complete Module Inventory

| Module | Actual purpose | Main evidence | Assessment |
|---|---|---|---|
| Public landing/CMS | Public council site, leadership, committee directory, contact, and request entry points | `LandingController.php`; `uim-alternative.blade.php:547-670`; `admin/content.blade.php` | Implemented; seven directory records remain provisional |
| Authentication | Password login, Google linking, logout, intended redirects, session revocation | `LoginController.php`; `GoogleController.php`; `AccountSession.php` | Implemented for existing member/admin accounts |
| Member dashboard | Member-level summary and navigation | `Member/DashboardController.php`; `member/dashboard.blade.php` | Implemented |
| Documents | Upload, list, filter, download, edit, delete, shares, activity | `Member/DocumentController.php`; `Admin/DocumentController.php`; document views | Implemented with private storage and policy checks |
| Document Requests | Cross-committee document access requests and document offers | `DocumentRequest.php`; `DocumentRequests.php`; `member/requests.blade.php` | Implemented; requester UX has missing “my requests” clarity |
| Committee Submissions | Funds, assistance, and document-tracking operational submissions | `CommitteeRequest.php`; `CommitteeRequests.php`; committee request views | Implemented for three operational committees |
| Notifications | Database-backed notifications for request, share, assignment, comments, and decisions | notification classes; `NotificationController.php`; `notifications` migration | Implemented; no email delivery confirmed for portal events |
| Profile | Member name/email, photo, password, assignment display | `Member/ProfileController.php`; `member/profile.blade.php` | Implemented |
| Member administration | Create/edit/delete member accounts, multi-assignments, password and photo management | `Admin/MemberAccountController.php`; `admin/member-modal.blade.php` | Implemented; position is free text and assignments are operational-only |
| Administrator access | Adviser/legacy-admin versus executive scope management | `AdministratorController.php`; `User.php`; `UserPolicy.php` | Implemented and guarded by tests |
| Publishing | CMS draft preview and publish | `ContentController.php`; `PublishController.php`; `UimContent.php` | Implemented |
| Committee directory CMS | Edit names, blurbs, heads, members, logos, and forms in draft content | `CommitteeController.php`; `admin/committee-edit.blade.php` | Implemented as content management, not as an operational committee registry |
| Analytics | Administrative dashboard metrics | `Admin/AnalyticsController.php`; `admin/analytics.blade.php` | Implemented; scope and privacy should remain admin-reviewed |
| Contact | Public throttled contact message to directory recipients | `ContactController.php`; `ContactMessageRequest.php`; `ContactDirectory.php` | Implemented; not an authenticated request tracker |
| Image uploads | Shared image-picker for CMS and profile images | `components/image-picker.blade.php`; `image-picker.js`; `ImageController.php` | Implemented; admin member modal uses a separate native file control |

## 4. Existing Accounts and Roles

### Database schema

The current schema has:

- `users.role`: currently `admin` or `member` in application logic.
- `users.admin_role`: `adviser`, `executive`, or null for legacy admins.
- `users.admin_position`: currently president, VP internal, or VP external constants.
- Legacy single assignment fields: `users.committee_key`, `users.position`.
- Effective active assignment table: `user_committee_assignments(user_id, committee_key, position, active)`.

Evidence: `User.php:19-31,87-119`; role migration `2026_10_10_000001_add_role_fields_to_users_table.php`; assignment migration `2026_10_11_054847_create_user_committee_assignments_table.php`.

### Accounts in the inspected local database

The inspected local database contains three accounts:

- 1 `admin` account with null `admin_role`, therefore classified by code as a legacy admin with sensitive administration scope.
- 2 `member` accounts.
- 1 active assignment row, for `cfim`.
- One member is unassigned; the other has a `cfim` assignment and is linked to Google without a password.

Only counts and non-identifying role/assignment flags are recorded here. No names, email addresses, password hashes, tokens, or personal information are included.

This local database is not the UAT fixture. `UatTestSeeder` is explicitly guarded to `APP_ENV=testing`, MySQL database `chs_uim_test`, and isolated UAT storage (`database/seeders/UatTestSeeder.php:23-48`). The UAT fixture defines fictional adviser, three executive positions, five member variants including multi-committee and secretariat accounts, and an unassigned user (`UatTestSeeder.php:50-65`). It was not run during this audit.

### Account lifecycle

- Password accounts are created by the admin member controller or administrative command; password values are hashed through Laravel casting/Hash usage (`MemberAccountController.php:76-110`; `User.php:175-180`).
- Google sign-in does not provision accounts. An administrator must create/assign the account first (`GoogleController.php:96-115`).
- Member deletion revokes the active session and removes the account (`MemberAccountController.php:164-172`).
- Assignments are synchronized by deactivating previous rows, then upserting current active rows (`MemberAccountController.php:209-227`). Historical assignment rows remain.
- There is no separate `active` column on `users`; deactivation is account deletion or session/assignment state. Client confirmation is needed if “deactivated account” must be a reversible state.

## 5. Role and Permission Matrix

Status meanings: **VERIFIED** = directly established by route, policy, controller, schema, and/or tests; **PARTIAL** = implemented but incomplete or scope-limited; **MISSING** = no implementation found; **UNVERIFIED** = cannot safely establish from the inspected local data.

| Capability | Adviser / super admin | Legacy admin | President / VP executives | CFIM/CHEAR/CADS member | Seven directory-only committees |
|---|---|---|---|---|---|
| Login account type | VERIFIED: `admin` | VERIFIED: `admin` with null `admin_role` | VERIFIED: `admin` + executive scope | VERIFIED: `member` | MISSING: no operational account type |
| Admin dashboard | VERIFIED | VERIFIED | VERIFIED, scoped | MISSING | MISSING |
| Manage member accounts | VERIFIED | VERIFIED | MISSING | MISSING | MISSING |
| Manage administrator scope | VERIFIED | VERIFIED | MISSING | MISSING | MISSING |
| CMS content and publish | VERIFIED | VERIFIED | MISSING | MISSING | MISSING |
| Manage public committee directory | VERIFIED | VERIFIED | MISSING | MISSING | MISSING as authenticated role; content can represent them |
| Global document management | VERIFIED | VERIFIED | MISSING | MISSING | MISSING |
| Admin Send / direct share | VERIFIED | VERIFIED | MISSING | MISSING | MISSING |
| Member document access | PARTIAL: bypasses committee scope | PARTIAL: bypasses committee scope | PARTIAL: uploader/direct user grant and scoped dashboard | VERIFIED: own committee + active shares | MISSING |
| Create document access request | MISSING as admin workflow; admin can manage/override | VERIFIED through admin decision route | MISSING through member creation policy | VERIFIED if assigned to a known operational committee | MISSING |
| Decide document access request | VERIFIED | VERIFIED | MISSING through admin request UI | VERIFIED if target committee member and not creator | MISSING |
| Create committee submission | VERIFIED through shared route/policy | VERIFIED through shared route/policy | VERIFIED through shared route/policy | VERIFIED only when assigned to a known operational committee | MISSING |
| Review/assign committee submission | VERIFIED | VERIFIED | VERIFIED only when assigned/scoped | VERIFIED for destination committee | MISSING |
| Approve/decline committee submission | VERIFIED | VERIFIED | VERIFIED if assigned executive | VERIFIED for destination committee, excluding creator | MISSING |
| Secretariat-only remarks | VERIFIED for scope-bypassing admin | VERIFIED | MISSING unless scope bypass | PARTIAL: position text must contain `secretariat` or `secretary general` and request must be CADS | MISSING |
| Profile self-service | PARTIAL/not member profile route | PARTIAL/not member profile route | PARTIAL/not member profile route | VERIFIED | MISSING |
| Multi-committee assignments | Admin can manage; tests verify | Admin can manage | Executive assignments are not committee assignments | VERIFIED for members | MISSING |
| Server-side cross-role route protection | VERIFIED by middleware/policies | VERIFIED | VERIFIED | VERIFIED | NOT APPLICABLE |

### Authorization observations

- Direct admin request and document routes are guarded by `manageMembers` authorization, not merely hidden UI (`Admin/RequestController.php:23-25,65-69`; `Admin/DocumentController.php:30-33,78-87`).
- Member document/request lookup uses scoped queries before policy authorization in sensitive paths, reducing IDOR disclosure (`Member/DocumentController.php:103-109`; `Member/RequestController.php:110-115`).
- Committee submission lookup also scopes before route actions (`Member/CommitteeRequestController.php:190-193`).
- The main authorization gap is not an identified bypass; it is that seven committees have no authenticated identity or request mechanism to authorize.

## 6. Ten-Committee Access and Request Analysis

### Current representation

The public content layer contains three operational committees and seven provisional directory-only records. The provisional records are generated as `directory-01` through `directory-07`, with provisional names and no form (`UimContent.php:195-224`).

The operational configuration contains only:

- `cfim`
- `chear`
- `cads`

Evidence: `config/committees.php:4-17`; `UimContent.php:59-77,112-184`.

Operational validation uses `UimContent::knownCommitteeIds()`, so directory-only records cannot currently be selected as request targets, assigned to users, document owners, or active contexts (`UimContent.php:59-77`; `StoreAccessRequest.php:24-41`; `MemberAccountController.php:80-90`).

### Current request mechanisms

- Public landing “Submit a committee request” buttons expose only the three supported form definitions and their operational owners (`uim-alternative.blade.php:984-995`).
- Unauthenticated users receive an “Authorized account required” login prompt (`uim-alternative.blade.php:1145-1157`).
- Authenticated committee submissions require a `member` account, a known operational committee, and a consent checkbox (`StoreCommitteeRequest.php:11-15,22-48`).
- Cross-committee document requests require a member with a known committee assignment; targets are limited to configured operational committee options (`DocumentRequestPolicy.php:38-47`; `Member/RequestController.php:161-167`).

Therefore, the seven other committees currently have no authorized way to request forms/documents through UIM. Their public directory presence does not imply operational access.

### Approach comparison

| Approach | Benefits | Risks/constraints | Assessment |
|---|---|---|---|
| A. Full UIM accounts | Familiar portal, traceable users, supports future collaboration | Seven committees receive internal workspace concepts and potential data exposure; high provisioning/admin burden; easy to overgrant | Not recommended for phase 1 |
| B. Restricted requester-only accounts | Least privilege; can submit and track only own external requests; manageable audit trail | Requires account lifecycle and affiliation verification; separate UX from member workspace | Recommended baseline |
| C. Institutional Google sign-in with verified committee affiliation | Low password burden; verifies institutional domain; easy revocation through account linking | Domain proves institution, not committee; affiliation still needs admin approval or authoritative roster | Recommended identity layer for B, not sufficient alone |
| D. Public request form with identity verification and secure tracking | Lowest account friction; supports all seven committees quickly | Spam, impersonation, duplicate requests, confidential response leakage, token security, and tracking complexity | Viable only for low-sensitivity intake; not for document release without stronger verification |

### Recommendation

Use **B + C**: restricted requester accounts, optionally authenticated with institutional Google, with an explicit committee-affiliation record approved by an Adviser/authorized administrator. Give these accounts:

- request creation and status tracking;
- no internal document browsing;
- no internal committee workspace access;
- no ability to view other requesters’ records;
- no document download unless a separate, explicit share is granted;
- rate limits, duplicate detection, audit events, and notification preferences.

If a public intake is required, use D only for a non-confidential intake ticket. Do not deliver documents or sensitive responses solely through an emailed link without an approved threat model, expiry, one-time use, and identity binding.

## 7. Existing vs Proposed Request Workflow

### Existing `document_requests` workflow

| Concept | Existing implementation |
|---|---|
| Submit | Any member with an active known committee creates a request or offer (`DocumentRequestPolicy.php:38-47`; `DocumentRequests.php:25-90`) |
| Review | Any member of the target committee may decide; creator cannot decide own request (`DocumentRequestPolicy.php:51-74`) |
| Approve | Approval requires selected non-restricted documents and creates expiring shares (`DocumentRequests.php:93-155`) |
| Decline | Decline records status/note, creates no share, and notifies creator (`DocumentRequests.php:205-234`) |
| Clarification | Not implemented for `document_requests` |
| Cancel | Creator/admin can cancel while pending (`DocumentRequestPolicy.php:76-88`; `DocumentRequests.php:236-255`) |
| Release | For requests, approval and document share creation happen in one service transaction; no separate release state |
| Tracking | Requester sees outgoing rows and receives decision notification; tabs are direction-based (`Member/RequestController.php:20-37`) |
| History | Document activity records are created, but `document_requests` has no dedicated status-history table |
| Configurable approver | No committee-specific approver configuration; target membership grants decision capability |

### Existing `committee_requests` workflow

`committee_requests` has `pending`, `approved`, `declined`, and `cancelled` statuses, plus assignment, due date, completion, response, clarification/comment activity, and resolution notes (`CommitteeRequest.php:18-48,104-126`; `CommitteeRequests.php:102-333`).

It maps more closely to the client’s responsibility hierarchy:

- Project Head / requester: not a dedicated role; normally the creating member.
- Committee Member: destination committee member may decide and participate.
- Facilitating Officer: a free-text committee assignment position; exact authority is not consistently derived from that label.
- Review: assignment, comments, clarification, due date, and activity timeline exist.
- Approve: destination committee member, assigned executive, or scope-bypassing admin can decide.
- Complete: approved requests can be marked complete separately.

The system must not assume that these titles equal submit/review/approve. The current policy grants destination committee members broad decision ability regardless of position (`CommitteeRequestPolicy.php:40-75`).

### Recommended state machine

For the client’s operational submissions:

```text
Draft -> Submitted -> Under Review -> Clarification Requested -> Under Review
                               -> Approved -> Fulfilled/Released -> Completed
                               -> Declined
                               -> Cancelled
```

Recommended permission model:

- Submit: authenticated requester with verified committee affiliation.
- Review/assign/clarify: configured operational committee reviewer or facilitating officer.
- Approve/decline: explicit committee approver policy, not any member by default.
- Release: separate action when a document or confidential response is actually delivered.
- Complete: assigned responsible officer or configured committee manager.
- Cancel: requester while not yet approved, or authorized administrator.
- Every transition: append-only activity event with actor, timestamp, previous state, next state, reason, and affected resource.

## 8. Document Sharing and Request Bug Investigation

### Bug 1: Shareable documents do not appear when responding

**Status:** CONFIRMED empty eligible scope in the inspected database; no evidence of a generic query failure.

**Reproduction from current environment:**

1. Inspect the pending request: its source committee is `cfim`; target committee is `chear`.
2. Inspect non-deleted documents: all three are owned by `cfim`; all are non-restricted.
3. Open the request as a `chear` member.
4. The member controller supplies `ownDocs` filtered to documents visible to the user and owned by one of the user’s committees (`Member/RequestController.php:69-75`).
5. The modal renders `approveDocs`; if empty, it displays `No shareable documents in scope.` (`resources/views/requests/_detail-modal.blade.php:45-61`).

**Root cause:** The response picker is intentionally scoped to the responding/owning committee. The current local data has no eligible documents in that scope. This is a data/workflow expectation mismatch, not grounds to broaden visibility.

**Other contributing limitations:**

- Member documents must be visible to the approver and owned by the target committee; active shares from elsewhere do not make them approvable.
- Restricted documents are deliberately excluded from request/offer approval (`DocumentRequests.php:114-119`).
- Admins receive a broader list of non-restricted documents grouped by ownership (`Admin/RequestController.php:56-61`), but the service still rechecks committee ownership.

**Recommended fix:** Keep the security scope. Make the empty state explicit: disable approval, explain “The target committee has no eligible documents to share,” and provide a safe alternative such as decline/request clarification or Admin Send where policy allows.

**Regression tests:**

- Target committee with zero eligible documents: picker empty and approval disabled.
- Target committee with one non-restricted document: picker contains only that document.
- Restricted document: never eligible for request approval.
- Document owned by another committee: submitted ID is rejected server-side.
- Admin UI list cannot cause cross-committee sharing because service validation remains authoritative.

### Bug 2: Submitted requests do not appear for the submitter

**Status:** CONFIRMED direction-tab behavior; not confirmed as data loss.

**Evidence:** Member request index defaults to `incoming` (`Member/RequestController.php:20-37`). Outgoing requests are filtered by `from_committee_key` and `kind=request`; incoming requests are filtered by `to_committee_key`.

**Current reproduction:** A submitter must open `Requests → Outgoing`. The default `Incoming` tab can legitimately show zero rows even when the user has submitted a request.

**Recommended fix:** Add a prominent `My requests` view/filter or default members to a persisted last-used tab. Label tabs with counts and explanatory text. Preserve server-side direction filters.

**Regression tests:**

- Creator sees a new request in Outgoing.
- Creator does not need target-committee membership to see own outgoing request.
- Target committee sees it in Incoming.
- An unrelated committee sees neither row nor details.
- Offers remain in Offers and are not silently mixed into outgoing requests.

### Bug 3: Approving with no selected documents produces an exception page

**Status:** CONFIRMED.

**Evidence chain:**

- The modal renders an approval form even when `$approveDocs` is empty (`_detail-modal.blade.php:45-62`).
- The request validator permits nullable/absent `document_ids` (`DecideAccessRequest.php:18-25`).
- The member/admin controllers pass an empty array to the service (`Member/RequestController.php:119-122`; `Admin/RequestController.php:73-76`).
- The service explicitly calls `abort_if($documents->isEmpty(), 422, 'Choose at least one document.')` (`DocumentRequests.php:100-113`).
- The form is a normal POST with no inline 422 handling (`_detail-modal.blade.php:46-61`), so local debug mode exposes the exception page.

**Recommended fix:** Two layers are required:

1. UI: disable or omit “Approve and share” when there are no eligible documents.
2. Server: validate non-empty `document_ids` only for an `approve` request, keep the service guard, and return a normal session error/redirect or JSON error according to the request mode.

Do not remove the service guard. It protects direct requests that bypass the UI.

**Regression tests:** empty approve request returns a user-facing validation response and remains pending; valid selection approves; invalid/foreign/restricted IDs are rejected without status mutation; decline remains possible.

### Bug 4: Backend HTTP 422 “Choose at least one document”

**Status:** CONFIRMED and same root cause as Bug 3.

**Affected endpoint:** `POST /admin/requests/{docRequest}/decide` and member equivalent. The requested `/admin/requests/{id}/decide` path exists (`routes/web.php:125-127`).

**Recommended fix:** Same as Bug 3. Preserve HTTP 422 semantics for API/AJAX consumers if needed, but translate it into inline form feedback for browser navigation.

### Bug 5: Request form does not select the specific document/form needed

**Status:** CONFIRMED.

**Evidence:** `member/requests.blade.php:91-121` contains target committee, subject, purpose, and optional reference only. `StoreAccessRequest.php:28-41` validates the same fields. `DocumentRequest` stores an optional `document_id` only for offers, not incoming access requests (`DocumentRequest.php:24-38`; `DocumentRequests.php:25-41,58-76`).

**Impact:** A requester can describe a need in free text but cannot identify a specific known document, requested form type, date, or “any acceptable document” preference in structured data.

**Recommended fix:** Add an explicit request type/need selector only after confirming whether requesters are allowed to know document titles. Safer options are:

- “Specific document/form name” text, when the requester already knows the title;
- “Document category/form type” controlled options;
- “Other” with conditional text;
- Do not expose a catalogue of confidential documents to a requester who is not already authorized.

### Bug 6: Missing “Other” option with custom text

**Status:** CONFIRMED missing in the current document-request form; no `Other` branch was found in the relevant request validation/controller/view path.

**Recommended fix:** Implement a controlled option plus conditional field in the UI, and validate the custom field server-side only when `Other` is selected. Apply the same decision to funds/assistance/tracking forms if the requirement refers to operational submissions rather than document access.

## 9. Explanation of the Submissions Module

“Submissions” is the UI label for `committee_requests`, not a generic alias for `document_requests`.

### Intended purpose

It stores operational requests routed to one of the three operational committees:

- CFIM: `funds`
- CHEAR: `assistance`
- CADS: `tracking`

The create controller maps committee to kind (`Member/CommitteeRequestController.php:63-76`), and the Form Request enforces the mapping (`StoreCommitteeRequest.php:19-48`).

### Stored data

- destination `committee_key`;
- kind and unique `submission_key`;
- creator, assignee, decider;
- subject and JSON payload;
- status, decision note, due date, completion, resolution notes;
- secretariat-only remarks;
- separate activity rows for timeline/history.

Attachments are stored inside the private documents disk and exposed only through a visible/policy-checked route (`CommitteeRequests.php:35-43`; `Member/CommitteeRequestController.php:111-122`).

### Difference from Requests

| Module | `document_requests` / Requests | `committee_requests` / Submissions |
|---|---|---|
| Purpose | Request or offer access to an existing document | Submit an operational form/request to a committee |
| Main data | source/target committees, subject, purpose, optional offered document, decision | destination committee, kind-specific JSON payload, assignment, deadline, activity timeline |
| Release | Approval creates expiring document share | Approval is a workflow decision; completion is separate |
| Clarification | Missing | Implemented as activity/comment |
| Assignment | No dedicated assignee | Implemented |
| Forms | Generic subject/purpose | Three committee-specific forms |
| History | Document activity and notification, no dedicated status history | Dedicated `committee_request_activities` |

### Recommendation

Retain separate domain concepts, but rename navigation to make the distinction explicit:

- `Requests` → `Document access requests`
- `Committee submissions` → `Operational submissions`

Do not merge tables. Integration may be appropriate when an operational submission requests a document, but that should be a deliberate relation with separate authorization and release states.

## 10. Admin Member Editing UI/UX Audit

### Current behavior

- The edit form is a modal embedded in the members index (`admin/member-modal.blade.php:6-95`).
- Name and email use a two-column grid (`:21-32`).
- Committee assignments are repeatable rows containing a committee select, free-text position, and remove button (`admin/_assignment-row.blade.php:1-16`).
- Multiple assignments are supported in both backend and tests (`MemberAccountController.php:182-221`; `MemberAccountsTest.php:154-176`).
- Profile photo and password controls are separate fields; deletion is a separate destructive form (`member-modal.blade.php:53-94`).
- The position control is currently an unbounded text input. There is no dropdown or dynamic `Other` field (`admin/_assignment-row.blade.php:11-13`).

### Layout findings

- Inline styles in assignment rows make responsive behavior less maintainable and contribute to crowded controls (`admin/_assignment-row.blade.php:1,11`).
- The three-column assignment row can become cramped on small widths.
- Save/cancel actions are at the end of the primary form, while delete is separated below with a border; this is safer than colocating delete, but the destructive action should be visually and semantically isolated further.
- The member modal has no visible preview/validation enhancement for its native profile photo field, unlike the shared image picker.

### Recommended layout

Use a responsive fieldset/card per assignment:

- Name and email in a two-column grid that stacks below tablet width.
- “Committee assignments” fieldset with one row/card per assignment.
- Committee select full-width on narrow screens.
- Position select with controlled options and an `Other` option.
- Conditional “Custom position” input shown only for `Other`, preserving the actual stored label.
- Profile photo section with preview, replace, remove, file constraints, and server-side validation.
- Password management in a clearly separate security section.
- Primary Save and Cancel actions grouped together; Delete isolated in a danger zone.

### Position model recommendation

The codebase confirms the following position labels in fixtures/content: `Project Head` is not a defined constant, `Facilitating Officer` exists in UAT/content, `Secretary General / Facilitating Officer` exists, and generic member/officer labels exist. Administrative positions are separate constants and must not be inferred from a member assignment label (`User.php:27-31,67-79`).

Recommended dropdown baseline:

- Committee Member
- Project Head, only if the client confirms it is a recognized committee assignment
- Facilitating Officer
- Secretary General / Facilitating Officer, only if it should be selectable as one label
- Head
- Officer
- Other

Do not map a position label to `admin_role`, `admin_position`, or admin route access. Administrative privilege must remain controlled by the administrator scope workflow (`AdministratorController.php`; `User.php:41-70`).

## 11. Profile, Navigation, and Module Organization

### Current navigation

Member navigation contains Dashboard, Documents, Requests, Committee submissions, Profile, and View public site (`layouts/member.blade.php:7-22`). Admin navigation contains Dashboard, Analytics, Documents, Requests, Committee submissions, publishing, members, and administrator access (`layouts/admin.blade.php:8-29`).

This is broadly consistent with the client’s grouping requirements. Profile actions are contained under Profile; document actions are under Documents; request actions are under Requests.

### Findings

- The public-site link is intentionally present and clearly labeled, but it appears in both sidebar/topbar patterns. It should remain as an explicit external/public-site action, not a generic Home/Back control.
- No literal misleading “Back to Home” control was found in the active portal templates. The public landing uses an intentional `Home` anchor to `#top` (`uim-alternative.blade.php:453,479`), while portal logout returns to the public landing (`LoginController.php:51-59`).
- Committee request forms use `Cancel → member.committee-requests`, which is contextually correct (`member/committee-request-form.blade.php:47`).
- The admin committee-request page subtitle names only CFIM, CHEAR, and CADS (`admin/committee-requests.blade.php:20`), accurately reflecting current implementation but not the client’s desired ten-committee future.
- The same `committee-requests` endpoints live under the `member` URL prefix for both members and admins. This is intentional but confusing; route naming or a shared neutral prefix should be considered during implementation.

### Recommendation

- Preserve the current Profile/Documents/Requests grouping.
- Rename “Committee submissions” to “Operational submissions.”
- Add context-aware back links only where a detail or edit screen needs one.
- Keep “View public site” as the sole clearly labeled public-site link.
- Avoid changing the logout destination unless the client specifically wants post-logout return to the login page.
- Add mobile navigation tests for each role, active states, and public-site link behavior.

## 12. CMS Leadership and Image Upload Audit

### Current implementation

The reusable `x-image-picker` component is used for CMS leadership portraits, committee portraits/logos, hero images, and member profile photos (`components/image-picker.blade.php:1-12`; `admin/content.blade.php:59-104,136-176`; `admin/committee-edit.blade.php`). It provides current preview, file selection, client-side extension/size feedback, clear, upload, remove, and no-JavaScript fallback (`image-picker.blade.php:38-87`; `public/js/pages/image-picker.js:25-160`).

The admin member modal does not use that component. It has a separate native file input and optional “Remove current photo” checkbox (`admin/member-modal.blade.php:53-64`). This is the likely source of inconsistent upload controls and preview behavior between CMS/member management/profile.

### Duplicate/native control assessment

The shared picker intentionally contains both a styled browse label and a native file input. JavaScript hides the native input only after enhancement (`image-picker.blade.php:60-64`; `image-picker.js:42,148-150`). That is not itself a duplicate bug: it is progressive enhancement. A true duplicate appearance is more likely where the native member-modal input is rendered beside a separately styled control or where dynamic initialization fails.

### Confirmed UI consistency gaps

- CMS/profile use shared picker; admin member modal uses a separate upload pattern.
- Portrait dimensions are controlled by aspect classes in the base layout, but the member modal only shows a small avatar and no new-file preview (`layouts/base.blade.php:517-539`; `member-modal.blade.php:54-64`).
- Remove is a checkbox in member editing but a dedicated confirmed action in shared picker.
- Image picker modules are dynamically imported and failure is swallowed as an optional enhancement (`public/js/ui.js:325-339`), so there is no direct browser regression coverage for picker initialization.

### Recommendation

Use one accessible upload component with configuration for:

- aspect (`portrait`, `logo`, `wide`);
- immediate versus draft persistence;
- replace/remove labels;
- current preview and alt text;
- max size and accepted MIME/extensions;
- confirmation copy.

Keep server-side validation and storage cleanup authoritative. Add browser coverage for preview, invalid type, oversize, upload persistence, removal, keyboard operation, and CMS draft behavior.

## 13. Landing Page Changes

The active “Discover other committees” section is in `resources/views/uim-alternative.blade.php:567-584`. Its content is rendered from the public committee payload and provisional directory records (`UimContent.php:195-224`; `uim-alternative.blade.php:720-738`).

### Smallest reversible change

The safest temporary hide is a feature/configuration flag in the active landing view or landing configuration that suppresses only the section markup/rendering while leaving:

- CMS committee records;
- logos and image slots;
- content drafts;
- other committee sections;
- request form definitions;

unchanged. Do not delete records or remove provisional committee definitions. The exact flag location should be chosen during implementation after confirming whether the hide must be deploy-time or CMS-controlled.

### Important distinction

Hiding the public directory does not grant the seven committees UIM request access. It only changes public presentation.

## 14. Security and Data Integrity Risks

### High-priority risks/gaps

1. **Seven committees have no authorized request identity.** Public directory entries are not operational identities. Adding them to `config/committees.php` without a complete authorization/provisioning design could expose internal documents or workflows.
2. **Empty approval state reaches a 422 exception page.** This leaks implementation details in local debug mode and creates a poor failure mode. Production debug configuration must be verified separately; local inspection showed debug enabled.
3. **Legacy admins retain unrestricted sensitive scope.** `admin_role=null` is treated as a bypass role (`User.php:51-65`). This is intentional transitional behavior but should have a retirement plan and an explicit migration/account inventory before production use.
4. **Position text is used for secretariat authorization.** `User::isSecretariat()` uses string matching for “secretariat” or “secretary general” (`User.php:147-168`). This is flexible but susceptible to inconsistent labels and should not be reused as a general approval authority.

### Controls that should be preserved

- Private document storage and streamed downloads (`README.md:25-28`; `Member/DocumentController.php:139-156`).
- Policy and scoped-query checks before document/request access.
- Restricted document rules and neutral decline messaging.
- CSRF protection through normal web middleware; existing tests verify scope route CSRF coverage (`AdministratorSafeguardsTest.php:387-415`).
- Login/contact/download/request throttles (`routes/web.php:28,35,43-44,65-72,116-117`).
- Append-only-ish activity records for documents and committee submissions.
- UAT fixture isolation checks before seeding (`UatTestSeeder.php:28-48`).

### Data integrity observations

- Foreign keys generally preserve or null historical references; document shares cascade with documents and request links set null where appropriate (schema inspection).
- `committee_requests` has a unique submission key and idempotent creation (`CommitteeRequests.php:25-33`; schema unique index).
- `document_shares` has unique document/committee and document/user keys, and the service uses `firstOrNew` to avoid duplicate grants (`DocumentRequests.php:262-295`).
- No dedicated status-history table exists for `document_requests`, so audit reconstruction depends on document activity and notification data.

## 15. Comparison with Common Workflow System Practices

| Practice | Current state | Priority |
|---|---|---|
| Explicit request owner | Creator stored for both request types | Essential; retain |
| Destination ownership | Committee keys stored and policy-scoped | Essential; extend to all ten only with identity model |
| Separate review and approval | Committee submissions have assignment/workflow; document requests do not | Essential for operational workflow; optional for simple document access |
| Separate release from approval | Missing for document requests; shares are created during approval | Essential if approval and release have different authorities |
| Clarification loop | Implemented for committee submissions, missing for document requests | Essential for operational submissions; useful enhancement for document access |
| Request status history | Strong for committee submissions, weak for document requests | Essential for compliance/auditability |
| Notifications | Database notifications for key events | Essential; verify delivery/channel expectations |
| Search/filtering | Implemented for portal lists | Useful and mostly sufficient |
| Empty/loading/error states | Many UI states exist, but approval empty state is actionable and unsafe | Essential fix |
| Direct document authorization | Private disk, policy checks, restricted flag | Essential; preserve |
| External intake | Contact form exists, but no secure tracked committee request intake | Essential for seven committees |
| Mobile navigation | Shared responsive shell, focus trap, breakpoint tests | Preserve; add missing modal/upload coverage |
| Admin audit trail | Activity records and logs exist, but account changes are not a dedicated audit table | Medium; decide compliance need |
| Complexity | Current system is relatively small and Laravel-native | Avoid introducing enterprise workflow engine prematurely |

## 16. Prioritized Issue Register

| ID | Priority | Issue | Current behavior/evidence | Proposed solution | Complexity | Dependencies/security |
|---|---|---|---|---|---|---|
| I-01 | Critical | No safe intake identity for seven committees | Only three operational keys validate; seven are directory-only | Add restricted requester identity/affiliation model; no internal workspace access by default | High | Client identity decision; prevents impersonation/data exposure |
| I-02 | High | Approval enabled with no eligible documents | Empty picker still posts; service aborts 422 | Disable/replace approval control and return inline validation | Low-Medium | Preserve server guard; add feature tests |
| I-03 | High | Requester “missing” outgoing rows | Default tab is incoming; outgoing filter contains own rows | Add “My requests” clarity/counts and tab guidance | Low | No authorization relaxation |
| I-04 | High | Request cannot identify requested document/form | No structured requested item field; only subject/purpose | Add safe structured need selector plus `Other` conditional field | Medium | Must avoid exposing confidential catalogue |
| I-05 | High | No explicit project-head/facilitating-officer approval model | Any destination member can decide; positions are text | Confirm authority matrix, then configure reviewer/approver rules | High | Client confirmation; privilege-sensitive |
| I-06 | High | Approval/release conflated for document requests | Approval immediately grants expiring share | Decide whether release is separate; model transition if required | Medium-High | Document confidentiality and audit requirements |
| I-07 | Medium | Seven committee content records are provisional | `directory-01..07` names/metadata are provisional | Confirm official IDs/names and separate directory from operational registry | Medium | CMS/content migration decision |
| I-08 | Medium | Submission label is ambiguous | Navigation says Committee submissions; Requests means document access | Rename labels, retain separate domain models | Low | Copy/navigation only |
| I-09 | Medium | Member position is free text | Assignment row has text input | Controlled dropdown + `Other` custom input; do not map to admin role | Medium | Confirm official position vocabulary |
| I-10 | Medium | Member photo upload inconsistent | Native file control differs from shared image picker | Reuse configurable picker or align behavior | Medium | Add browser tests; preserve server validation |
| I-11 | Medium | Legacy admin bypass remains indefinite | Null admin role bypasses all committee scope | Inventory and define retirement/explicit legacy policy | Medium | Production account review required |
| I-12 | Medium | `document_requests` lacks dedicated history | Status/decision stored on row; activity is indirect | Add status transition history if audit requirement is confirmed | Medium | Schema change; client retention decision |
| I-13 | Low | Shared committee routes use `member` prefix for admin too | Admin accesses `/member/committee-requests` route names | Introduce neutral route naming only if navigation confusion persists | Low-Medium | Avoid breaking existing links without migration plan |
| I-14 | Low | No direct browser coverage for image picker/modal a11y | Dynamic enhancement and modal behavior not directly tested | Add Playwright coverage | Medium | Test harness isolation |
| I-15 | Low | Landing directory hide not feature-flagged | Section is always rendered from payload | Add reversible flag/config switch | Low | Confirm deploy versus CMS control |

## 17. Recommended Implementation Phases

### Phase 0: Client decisions and safety baseline

- Confirm all ten official committee IDs, names, affiliation rules, and operational committee boundaries.
- Confirm whether document access approval equals release.
- Confirm Project Head, Committee Member, Facilitating Officer, and approver authority.
- Inventory and explicitly classify legacy admin accounts.
- Confirm production `APP_DEBUG=false`, private storage, mail/notification expectations, and data retention.

### Phase 1: Correct existing request/document defects

- Fix empty approval UI and browser-facing 422 handling.
- Improve Outgoing/My Requests visibility.
- Add regression tests around scope, empty eligibility, invalid IDs, restricted files, and notifications.
- Keep document visibility rules unchanged.

### Phase 2: Clarify and harden workflow semantics

- Rename navigation to distinguish document access from operational submissions.
- Add structured requested item/form type and `Other` conditional input.
- Define explicit reviewer/approver/release permissions.
- Add clarification and status-history behavior to document access if required.

### Phase 3: Add secure seven-committee intake

- Add restricted requester accounts or an equivalent bounded identity model.
- Add committee affiliation approval and revocation.
- Add requester-only queue visibility and rate limits.
- Keep internal document/member/admin routes unavailable to requester accounts.
- Add secure tracking and notification behavior.

### Phase 4: UI consistency and public presentation

- Improve responsive member editor layout and position selector.
- Standardize image upload controls and previews.
- Add reversible landing-directory visibility flag.
- Add browser coverage for image pickers, modal validation, focus, mobile layouts, and navigation.

## 18. Client Questions Requiring Confirmation

1. What are the official names and stable identifiers for the seven directory-only committees?
2. Should all ten committees submit the same document-access request, or do some request specific operational forms?
3. Should the seven committees have accounts, requester-only accounts, Google sign-in, or public intake?
4. Does verified institutional Google identity prove committee affiliation, or must an Adviser approve affiliation separately?
5. Should a requester be allowed to name a specific document/form, or only select a category without seeing document titles?
6. What exactly should `Other` mean, and which forms need it?
7. Is Project Head a real authorization role, a requester title, or only a free-text organizational label?
8. Which positions may review, approve, decline, request clarification, release documents, and complete requests?
9. Can any member of an operational committee approve, or must approval be limited to Head/Facilitating Officer/Secretariat roles?
10. Is document approval also document release, or should release be a separate controlled action?
11. How long should document shares and requester tracking links remain valid?
12. Should a declined request expose the response note to the requester, as it does today?
13. Should `Submissions` be renamed to `Operational submissions` or another client term?
14. Which position values should be official dropdown choices?
15. Should legacy admins be converted to Adviser/Executive roles, or is unrestricted legacy behavior still required?
16. Should the Discover Other Committees section be hidden by deployment config, CMS setting, or a temporary code flag?
17. Are notifications portal-only, email, or both?
18. What audit-log retention period is required for requests, approvals, shares, account changes, and downloads?

## 19. Regression Test Plan

### Authentication and roles

- Password login routes members/admins correctly and rejects unknown roles.
- Google linking cannot create an account or change role/committee/position.
- Member cannot access admin routes directly.
- Executive cannot reach adviser-only administration or global documents.
- Legacy/admin scope transition cannot remove the last adviser.
- Deactivated/deleted accounts lose active sessions and access.

### Committees and external intake

- Seven directory-only committees cannot access internal routes.
- A verified requester can submit only to allowed operational committees.
- Requester cannot list another requester’s submissions.
- Affiliation approval/revocation changes authorization immediately.
- Rate limits, duplicate detection, expiry, and notification targeting work.

### Document requests

- Requester sees own request in Outgoing/My Requests.
- Target committee sees it in Incoming.
- Unrelated committee receives 404/403 without data disclosure.
- Empty eligible-document scope disables approval and returns inline validation.
- Valid document selection creates the correct expiring share.
- Restricted, deleted, expired, or foreign documents cannot be shared through request approval.
- Decline does not reveal document inventory.
- Offer acceptance remains separate from request approval.

### Operational submissions

- Each committee kind is enforced server-side.
- Submission is idempotent by submission key.
- Assignment is limited to active eligible users.
- Clarification, comments, deadline, approval, completion, and decline are correctly permissioned.
- Submitter receives status/clarification/completion notifications.
- Secretarial remarks remain private to authorized CADS secretariat/admin users.
- Attachment downloads are scoped and private.

### Admin member editing

- Multiple assignments persist, inactive assignments do not authorize access, and duplicates are rejected.
- Position dropdown and `Other` custom input validate consistently.
- Position labels cannot create admin privileges.
- Profile photo preview, invalid file, oversize file, replace, remove, and persistence work.
- Member accounts cannot edit/delete administrator accounts.
- Save/cancel/delete actions are keyboard accessible and responsive.

### Navigation and UI

- Member/admin active navigation and context-aware return links are correct.
- “View public site” is explicit and intentional.
- Mobile drawer, focus trap, Escape, backdrop, and touch behavior work at the existing 1024px breakpoint.
- Request/document modals show inline validation and retain context after errors.
- CMS leadership and member photo upload components have consistent previews and controls.
- Landing directory hide flag suppresses only the intended section and does not change CMS data.

### Test execution safety

The automated PHPUnit suite uses MySQL `chs_uim_test` and `RefreshDatabase`; UAT tests explicitly seed the same isolated test database. Browser helpers create temporary databases and seed accounts, while UAT browser checks invoke the UAT seeder. Running those checks would modify persistent test/UAT data and was therefore intentionally not done during this audit. The report records test inventory and expected coverage, not a fresh pass/fail result.

## 20. Files Likely to Require Changes

This is an implementation-impact inventory, not a change made during this audit.

### Request/document workflow

- `app/Services/DocumentRequests.php`
- `app/Http/Controllers/Member/RequestController.php`
- `app/Http/Controllers/Admin/RequestController.php`
- `app/Http/Requests/Request/DecideAccessRequest.php`
- `app/Http/Requests/Request/StoreAccessRequest.php`
- `app/Policies/DocumentRequestPolicy.php`
- `resources/views/member/requests.blade.php`
- `resources/views/requests/_detail-modal.blade.php`
- `resources/views/requests/_results.blade.php`
- `tests/Feature/RequestsTest.php`

### Ten-committee identity and external access

- `config/committees.php`
- `app/Services/UimContent.php`
- `app/Models/User.php`
- new/changed requester model, migration, policy, middleware, and tests after client approval
- `routes/web.php`
- public landing request JavaScript in `resources/views/uim-alternative.blade.php`

### Operational submissions

- `app/Models/CommitteeRequest.php`
- `app/Services/CommitteeRequests.php`
- `app/Policies/CommitteeRequestPolicy.php`
- `app/Http/Controllers/Member/CommitteeRequestController.php`
- `app/Http/Requests/CommitteeRequest/StoreCommitteeRequest.php`
- `resources/views/member/committee-request-form.blade.php`
- `resources/views/committee-requests/_card.blade.php`
- `resources/views/layouts/member.blade.php`
- `resources/views/layouts/admin.blade.php`

### Member editor and uploads

- `app/Http/Controllers/Admin/MemberAccountController.php`
- `resources/views/admin/member-modal.blade.php`
- `resources/views/admin/_assignment-row.blade.php`
- `resources/views/components/image-picker.blade.php`
- `public/js/pages/image-picker.js`
- `public/css/ui.css`
- `resources/views/layouts/base.blade.php`
- `tests/Feature/MemberAccountsTest.php`
- `tests/Feature/ProfilePhotoTest.php`

### Landing/CMS/navigation

- `resources/views/uim-alternative.blade.php`
- `resources/views/uim.blade.php` (legacy/parallel implementation review)
- `app/Services/UimContent.php`
- `config/landing.php` or a narrowly scoped landing visibility config
- `resources/views/admin/content.blade.php`
- `resources/views/admin/committee-edit.blade.php`
- browser tests under `tests/browser/`

## 21. Final Recommendations

1. Approve the security boundary first: seven committees should not receive internal operational workspace access by default.
2. Implement the empty-document approval fix before any workflow expansion. It is a confirmed broken path with a predictable 422 error page.
3. Make requester visibility explicit with a `My requests` concept rather than asking users to infer Incoming versus Outgoing.
4. Keep `document_requests` and `committee_requests` separate. Rename the UI, not the domain tables, unless a later domain review proves they should merge.
5. Define the authority matrix before turning position labels into controls. Never derive admin privilege from member position text.
6. Add all-ten-committee support only through a deliberate committee identity and affiliation model. Do not simply add seven IDs to operational configuration.
7. Preserve private storage, scoped queries, policies, restricted-document rules, neutral decline behavior, and service-layer validation.
8. Standardize image uploads around the existing shared picker pattern, then add browser coverage for all image contexts.
9. Hide the public directory through the smallest reversible feature/configuration switch, without deleting CMS content or records.
10. Before implementation, obtain answers to the client questions in Section 18 and authorize a phase-specific data/schema plan.
