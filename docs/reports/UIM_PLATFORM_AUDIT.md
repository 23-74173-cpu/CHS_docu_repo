# CHS SC - UIM Platform Audit

**Audit scope:** Current working tree at `/home/joed/docu_repo`  
**Audit type:** Read-only source, schema, route, configuration, and lightweight command inspection  
**Not performed:** Full PHPUnit suite, Playwright suite, dependency installation, database writes, migrations, UI changes, or destructive commands

## Evidence Labels

- **Confirmed:** Directly supported by source code or static configuration.
- **Needs Runtime Verification:** Source inspection alone cannot prove the behavior.
- **Suggestion:** Recommended improvement, not a confirmed defect.

## 1. Executive Summary

UIM is a functional Laravel-based internal council platform with four main capabilities:

1. Public council and committee directory.
2. Member document workspace with committee-scoped visibility.
3. Cross-committee document request and sharing workflows.
4. Administrative CMS, account, committee, document, and request management.

The platform has strong foundations for an internal MVP:

- Explicit server-side role middleware.
- Committee-scoped authorization.
- Multi-committee assignments.
- Directory-only committee protection.
- Private document storage.
- Upload validation and generated storage paths.
- Draft/published CMS separation.
- Database notifications.
- Document and committee-request activity records.
- Pagination and filtering on most operational lists.
- Targeted authorization and workflow tests.

The main limitation is that UIM is primarily a **document repository and request inbox**, not yet a complete internal operations system. Dashboards provide counts and shortcuts but little operational intelligence. Requests have statuses but lack deadlines, assignment, comments, structured resolution tracking, and service-level visibility. Analytics are minimal. The CMS is functional but stores complex roster content as JSON, which will become difficult to maintain over multiple academic years.

The most important concerns are:

1. Successful authentication does not explicitly regenerate the session ID.
2. Committee requests allow an assigned committee member to decide their own request.
3. Document request decisions can be processed concurrently because pending state is checked before the transaction without row locking.
4. Committee-request detail and attachment routes may disclose record existence through `403` responses.
5. Notification targeting still considers the legacy `users.committee_key` field even when canonical assignment rows exist.
6. The active public landing page and unused `uim.blade.php` implementation can drift.
7. Dashboards lack deadlines, overdue indicators, workflow summaries, and useful operational reporting.
8. There is no first-class academic-year/archive model or operational audit-log interface.

Overall assessment: **usable internal MVP, with solid access-control foundations but incomplete operational management, reporting, and governance features.**

## 2. System Architecture

### Technology Stack

| Area | Implementation |
|---|---|
| Backend | Laravel `13.35.0`, PHP `8.5` |
| Database | MySQL |
| Authentication | Laravel session authentication, password login, Google Socialite |
| Authorization | Role middleware plus Laravel policies and committee assignment checks |
| Frontend | Blade templates, custom CSS, standalone JavaScript |
| Styling/build | Tailwind CSS `4.3.3`, Vite `8.3.4` configured but apparently not used by rendered views |
| Storage | Public disk for CMS/profile images; private `documents` disk for documents and attachments |
| Queues | Database jobs schema exists; `.env.example` uses Redis |
| Notifications | Database notifications and queued notification classes |
| Testing | PHPUnit `12.5.38`, feature/unit tests, and Playwright browser scripts |
| Registered routes | 66 non-vendor routes |
| Applied migrations | All listed migrations through `2026_10_11_124459_normalize_uim_committee_metadata.php` |

### Main Modules

| Module | Main files |
|---|---|
| Public landing page | `app/Http/Controllers/LandingController.php`, `resources/views/uim-alternative.blade.php` |
| Authentication | `app/Http/Controllers/Auth/*`, `app/Services/AccountSession.php` |
| Member portal | `app/Http/Controllers/Member/*`, `resources/views/member/*` |
| Admin portal | `app/Http/Controllers/Admin/*`, `resources/views/admin/*` |
| Documents | `Document`, `DocumentShare`, `DocumentActivity`, document controllers and policies |
| Document access workflow | `DocumentRequest`, `DocumentRequests`, request controllers |
| Committee workflows | `CommitteeRequest`, `CommitteeRequestActivity`, `CommitteeRequests` |
| CMS | `SiteContent`, `UimContent`, content/image/publish controllers |
| Committee assignments | `UserCommitteeAssignment`, `CommitteeContext` |
| Notifications | `app/Notifications/*`, `NotificationController` |
| Public contacts | `CouncilContact`, `ContactDirectory`, `ContactController` |
| Maintenance | `ExpireShares`, `PruneDocumentOrphans`, `ImagesOptimize` |

### Architectural Observations

**Confirmed:** Committee identifiers are plain strings rather than foreign keys. Documents, shares, requests, assignments, and committee requests store `committee_key` directly.

Evidence:

- `database/migrations/2026_10_10_000003_create_documents_table.php:13-16`
- `database/migrations/2026_10_10_000004_create_document_shares_table.php:14-15`
- `database/migrations/2026_10_11_051133_create_committee_requests_table.php:13`

This is reasonable for a small fixed committee set, but database-level integrity is weaker than application-level validation.

**Confirmed:** Public CMS content is stored as JSON sections in `site_contents`, while operational committee identity is partly configuration-backed in `config/committees.php`.

**Confirmed:** The project contains a separate `frontend-preview` static surface with duplicated navigation and JavaScript. This creates synchronization risk with `public/js`.

## 3. User Roles and Permissions

### Actual Authorization Roles

The application only recognizes two roles:

| Role | Source |
|---|---|
| `admin` | `app/Models/User.php:19-29` |
| `member` | `app/Models/User.php:21-34` |

There are no separate authorization roles for Adviser, President, Vice President, CFIM Head, CHEAR Head, CADS Head, or Secretariat.

### Administrator

Administrators can access:

- `/admin/dashboard`
- CMS content and publishing
- Committee directory management
- Member accounts
- Documents and sharing
- Document access requests
- CFIM/CHEAR/CADS requests
- Notifications

Evidence:

- `routes/web.php:89-122`
- `app/Http/Middleware/EnsureRole.php:14-22`
- `app/Policies/DocumentPolicy.php:24-38,57-66`
- `app/Policies/UserPolicy.php`
- `app/Policies/SiteContentPolicy.php`

Admins bypass committee scoping and can manage all operational committees and documents.

### Member

Members can:

- View their member dashboard.
- Switch among active committee assignments.
- Upload documents into the selected committee.
- View documents owned by assigned committees.
- View documents actively shared with assigned committees.
- Update or delete their own uploaded document metadata.
- Submit document access requests.
- Offer eligible documents.
- Decide requests addressed to their committee.
- Submit CFIM, CHEAR, and CADS requests.
- Decide requests addressed to their committee.
- View eligible committee-request attachments.
- Update CADS secretariat remarks when their position qualifies.
- Update their own profile, password, and photo.

Evidence:

- `routes/web.php:53-84`
- `app/Policies/DocumentPolicy.php`
- `app/Policies/DocumentRequestPolicy.php`
- `app/Policies/CommitteeRequestPolicy.php`
- `app/Services/CommitteeContext.php`

### Adviser, President, and Vice Presidents

**Confirmed:** Adviser, President, and Vice President are represented as CMS leadership records, not distinct application roles.

Evidence:

- `app/Services/UimContent.php:93-98`
- `database/seeders/UatTestSeeder.php:44-45`

The UAT Adviser and Higher Executive fixtures both use `role = admin`. Therefore, an Adviser or executive account receives the same permissions as every other administrator.

**Risk:** The platform cannot express differentiated authority such as “President may approve but not edit CMS” or “Adviser may view reports but not delete accounts.”

### CFIM, CHEAR, and CADS Members

These are not roles. They are members with active committee assignments stored in `user_committee_assignments`.

Evidence:

- `app/Models/User.php:36-44`
- `database/migrations/2026_10_11_054847_create_user_committee_assignments_table.php:15-25`

### Secretariat

There is no `secretariat` role. Secretariat authority is inferred from the position string:

```php
str_contains($normalized, 'secretariat')
|| str_contains($normalized, 'secretary general')
```

Evidence:

- `app/Models/User.php:96-117`
- `app/Policies/CommitteeRequestPolicy.php:43-47`

This is fragile because changing a position label can change permissions.

### Multi-committee Users

**Confirmed:** Multi-committee membership is supported.

Evidence:

- `app/Models/User.php:36-44`
- `app/Services/CommitteeContext.php`
- `app/Http/Controllers/Admin/MemberAccountController.php:182-220`
- `database/seeders/UatTestSeeder.php:38-42`
- `tests/Feature/UatAuthorizationTest.php:66-78`

A multi-committee user can switch active committee context, upload into the selected committee, access documents from all assigned committees, act on requests addressed to assigned committees, and submit committee requests using the current context.

### Directory-only Committees

**Confirmed:** Seven additional committees are directory-only:

- `directory-01`
- `directory-02`
- `directory-03`
- `directory-04`
- `directory-05`
- `directory-06`
- `directory-07`

Evidence:

- `app/Services/UimContent.php:194-212`
- `app/Services/UimContent.php:59-76`
- `app/Http/Controllers/Admin/MemberAccountController.php:230-233`
- `database/migrations/2026_10_11_123037_merge_directory_committees_into_uim_content.php`
- `tests/Feature/PublishingTest.php:266-297`

They are not returned by `knownCommitteeIds()`, cannot be assigned to users, cannot own operational documents, and cannot receive operational request access.

### Role Findings

| Finding | Status | Evidence |
|---|---|---|
| Only `admin` and `member` exist | Confirmed | `app/Models/User.php:19-34` |
| Adviser and executives receive admin-level access | Confirmed | `database/seeders/UatTestSeeder.php:44-45` |
| Secretariat permission depends on free-text position | Confirmed | `app/Models/User.php:96-117` |
| Committee-request submitter may decide their own request | Confirmed | `app/Policies/CommitteeRequestPolicy.php:37-41` |
| Multi-committee scoping works | Confirmed | `User::committeeKeys()`, UAT tests |
| Directory-only committees cannot grant operational access | Confirmed | `UimContent::knownCommitteeIds()` |

## 4. Functionality Inventory

| Feature | Status | Assessment |
|---|---|---|
| Public landing page | Implemented | Active production view is `uim-alternative.blade.php` |
| Public committee directory | Implemented | Three operational committees plus seven directory-only records |
| Leadership directory | Implemented | CMS-managed |
| Public contact form | Implemented | Rate-limited, email-driven |
| Unified login | Implemented | Password and Google login |
| Google domain restriction | Implemented | Existing-account and allowed-domain checks |
| Single active session | Implemented | New login invalidates prior tracked session |
| Member dashboard | Implemented | Counts, recent documents, roster |
| Admin dashboard | Implemented | CMS publishing status and basic totals |
| Committee context switching | Implemented | Multi-committee support |
| Private document upload | Implemented | Allowlisted extensions/MIME types and size |
| Document search/filtering | Implemented | Paginated list with filters |
| Document metadata editing | Implemented | Uploader/admin |
| Document deletion | Implemented | Soft-delete model behavior |
| Document downloads | Implemented | Policy-checked streamed downloads |
| Cross-committee requests | Implemented | Request, offer, approve, decline, cancel |
| Restricted documents | Implemented | Admin-only direct sharing |
| Share expiry | Implemented | Default seven-day expiry |
| Share expiry reminders | Implemented | Scheduled command exists |
| Database notifications | Implemented | Request and sharing notifications |
| Document activity history | Implemented | No complete user-facing audit console |
| CFIM workflow | Implemented | Funds request |
| CHEAR workflow | Implemented | Assistance request |
| CADS workflow | Implemented | Document tracking request |
| Request comments/notes | Partial | Response notes exist, no threaded discussion |
| Request assignment | Missing | No individual owner/assignee |
| Request deadlines | Missing | No due date or overdue state |
| Document versioning | Missing | No version table or replacement history |
| Academic-year archiving | Missing | No academic-year entity or archive state |
| Exportable reporting | Missing | No CSV/PDF/report export routes |
| Internal messaging | Missing | Only notifications and email contact |
| CMS draft/publish | Implemented | JSON draft/published model |
| CMS preview | Implemented | Admin preview route |
| CMS image management | Implemented | Public-disk image upload/delete |
| CMS validation | Partial | Basic structure validation; deeper semantic validation is limited |

## 5. Dashboard Review

### Member Dashboard

Controller: `app/Http/Controllers/Member/DashboardController.php`  
View: `resources/views/member/dashboard.blade.php`

Current content:

- Greeting and identity.
- Active position and committee.
- Committee document count.
- Shared-document count.
- User upload count.
- Upload and document shortcuts.
- Recent documents.
- Shared documents.
- Committee roster.
- Unassigned-state banner.

#### Strengths

- Committee context is used when calculating document statistics.
- Unassigned members fail closed and see a clear explanation.
- Counts link to relevant document tabs.
- The dashboard includes practical shortcuts.
- Roster information is available without exposing member emails.

#### Confirmed Issues

1. **Recent documents are not actionable.** `resources/views/member/dashboard.blade.php:68-73` renders document titles as plain text. Users cannot open, preview, or download them directly.
2. **There is no request summary.** The dashboard does not show pending incoming requests, recent submissions, decisions, or expiring shares.
3. **There is no recent activity summary.** Activity records exist but are not surfaced.
4. **Statistics are narrow.** The dashboard reports counts for the active committee context but does not explain ownership, sharing state, pending work, or recent changes.

### Admin Dashboard

Controller: `app/Http/Controllers/Admin/DashboardController.php`  
View: `resources/views/admin/dashboard.blade.php`

Current content:

- Total document count.
- Member account count.
- Committee count.
- CMS publishing status per content section.
- Draft-change count.
- Preview and publish controls.
- Management shortcuts.

#### Strengths

- Publishing state is clear.
- Draft changes are visible.
- Publishing is explicit and confirmed.
- CMS status rows link to the correct editor.

#### Confirmed Limitations

The admin dashboard does not show pending document requests, pending CFIM/CHEAR/CADS requests, overdue items, recent uploads, activity by committee, expiring shares, failed notifications, account/assignment changes, processing time, storage consumption, or academic-year context.

### Dashboard Recommendation

A shared shell with role-specific data is more maintainable than entirely separate dashboard implementations.

- **Member dashboard:** current committee queue, recent documents, pending requests, and actions requiring attention.
- **Admin dashboard:** cross-system queue, overdue items, publishing state, assignment changes, activity, and storage summaries.

## 6. Analytics and Reporting Review

### Existing Analytics

| Metric | Source | Assessment |
|---|---|---|
| Total documents | `Document::count()` | Useful but basic |
| Member account count | `User::where('role', 'member')->count()` | Useful |
| CMS committee count | Draft committee JSON count | Includes directory-only records |
| Draft sections changed | `SiteContent` comparison | Useful for publishing |
| Member committee document count | `Member/DashboardController` | Committee-scoped |
| Member shared count | Active committee share query | Useful |
| Member upload count | Aggregated document query | Useful |
| Pending document request badge | `AppServiceProvider` | Useful |
| Activity history | `DocumentActivity`, `CommitteeRequestActivity` | Stored but not summarized |

### Metrics Available Without Schema Changes

- Documents by operational committee.
- Documents uploaded by month.
- Documents by file type.
- Documents by uploader.
- Pending/approved/declined/cancelled request counts.
- Committee-request counts by status and committee.
- Recent uploads.
- Recent request decisions.
- Share counts by committee.
- Expired and soon-to-expire shares.
- Activity counts by action.
- Average request processing time using `created_at` and `decided_at`.
- Member account counts by committee.
- Unassigned member count.
- Draft versus published CMS sections.

### Metrics Requiring Additional Data

| Metric | Missing prerequisite |
|---|---|
| Overdue requests | `due_at` or SLA policy |
| Processing time by assigned officer | Request assignment |
| Workload per officer | Assignee field |
| Academic-year summaries | Academic-year entity or field |
| Storage quota/usage | Explicit storage policy and aggregation |
| Resolution quality | Structured resolution/outcome field |
| Notification reliability | Delivery status or failed-job reporting |
| Document version activity | Version table and replacement workflow |

### Recommended Visualizations

- Monthly upload trend.
- Request status distribution.
- Pending queue by committee.
- Average processing time by committee.
- Expiring shares list.
- Recent activity feed.
- Documents by committee and file type.

Charts should be tied to an operational decision. Decorative dashboards are not recommended.

## 7. Document Management Review

### Existing Lifecycle

1. Member or admin uploads a document.
2. File is validated using `AllowedDocument`.
3. File is stored on the private `documents` disk.
4. A database document record is created.
5. Members see documents belonging to their committee.
6. Cross-committee access is granted through requests, offers, or admin sharing.
7. Shares may expire.
8. Downloads are streamed through authorized controllers.
9. Documents use soft deletion.
10. Activity records capture many document actions.

### Strengths

- Private document storage.
- Generated stored names.
- Extension and MIME allowlist.
- Maximum size configuration.
- Policy-protected downloads.
- Committee-scoped visibility.
- Restricted-document handling.
- Share expiration.
- Soft deletes.
- Activity records.
- Pagination and filters.

Relevant files:

- `config/documents.php`
- `app/Rules/AllowedDocument.php`
- `app/Models/Document.php`
- `app/Policies/DocumentPolicy.php`
- `app/Http/Controllers/Member/DocumentController.php`
- `app/Http/Controllers/Admin/DocumentController.php`

### Gaps and Concerns

| Finding | Status |
|---|---|
| No document version history | Confirmed |
| No tags or structured categories beyond committee/file kind | Confirmed |
| No bulk upload, bulk metadata edit, or bulk archive | Confirmed |
| No document preview pipeline | Confirmed |
| No retention/archive policy | Confirmed |
| Share expiry extension is not activity-logged | Confirmed |
| Orphan cleanup command is not scheduled | Confirmed |
| Notification share alerts do not apply `active()` | Confirmed |
| File/database failure can leave orphaned storage | Confirmed |
| Database has no committee foreign key | Confirmed |
| Direct public access is prevented by design | Confirmed |
| Runtime disk/web-server configuration | Needs Runtime Verification |

### Highest-value Improvements

1. Add metadata tags and optional document categories.
2. Add version history before adding complex approval workflows.
3. Add bulk operations for administrators.
4. Add a document activity drawer or audit view.
5. Add archive state and academic-year association.
6. Add previews for safe formats such as PDF and images.

## 8. Committee Workflow Review

### CFIM

Supported request type: funds request.

Fields:

- Organization.
- Request type.
- Amount.
- Description.
- Optional attachment.
- Consent.

Evidence: `app/Http/Requests/CommitteeRequest/StoreCommitteeRequest.php:32-36` and `app/Services/CommitteeRequests.php:66-68`.

### CHEAR

Supported request type: assistance request.

Fields:

- Organization.
- Assistance type.
- Event date.
- Details.
- Optional attachment.
- Consent.

Evidence: `StoreCommitteeRequest.php:33,37-39` and `CommitteeRequests.php:68`.

### CADS

Supported request type: document tracking.

Fields:

- Document type.
- Document link.
- Project title.
- Position category.
- Specified position.
- Finalization status.
- Optional attachment.
- Consent.

Evidence: `StoreCommitteeRequest.php:40-45` and `CommitteeRequests.php:69-76`.

### Workflow States

All committee requests use:

- `pending`
- `approved`
- `declined`
- `cancelled`

Evidence: `app/Models/CommitteeRequest.php:18-24`.

### Current Workflow

1. Member opens a committee-specific form.
2. The route determines the committee and request kind.
3. The form request validates fields.
4. The request is stored in `committee_requests`.
5. Submission activity is created.
6. The committee or an admin views the request.
7. An authorized user approves, declines, or cancels it.
8. Response note and decision metadata are stored.
9. Activity is recorded.
10. CADS secretariat may update remarks.

### Strengths

- Request kind is derived from the committee route rather than trusted arbitrary input.
- Fields are committee-specific.
- Attachments are stored on the private document disk.
- Activity history exists.
- Response notes exist.
- Requests are paginated and filterable.
- Committee assignment controls decisions.

### Confirmed Concerns

1. **Self-approval is possible.** `CommitteeRequestPolicy::decide()` checks committee membership but does not exclude `created_by` (`app/Policies/CommitteeRequestPolicy.php:37-41`).
2. **There is no assignment.** Requests are visible to every member of the target committee.
3. **There are no deadlines or overdue states.** The system cannot distinguish a new pending request from one pending for several weeks.
4. **There is no requester-facing progress timeline.** Activity records exist, but the workflow lacks a clear timeline or expected response time.
5. **There are no threaded comments.** `response_note` is a single field.
6. **There is no explicit completion/resolution data.** Approved/declined is insufficient for cases requiring follow-up or fulfillment.
7. **Attachment validation differs from document uploads.** Committee attachments use a separate `mimes` rule instead of `AllowedDocument`.

### Recommended Workflow Model

Do not add a full ticketing subsystem immediately. Add incrementally:

1. `due_at` and priority.
2. `assigned_to`.
3. Authorized request activity timeline.
4. Comment/clarification entries.
5. Optional `resolved_at` and `resolution_note`.
6. Notifications for assignment, status, comments, and deadlines.

## 9. CMS Review

### Current CMS

Managed sections:

- Council and hero.
- Leadership.
- Committees.
- Footer.
- Navigation.

Evidence: `app/Services/UimContent.php:20-42`.

Features:

- Draft editing.
- Preview.
- Publish.
- Image upload and deletion.
- Committee display ordering.
- Leadership editing.
- Committee heads and member rosters.
- Directory-only committee records.
- Placeholder-content detection.
- Public email stripping.

### Strengths

- Draft and published content are separated.
- Publishing is explicit.
- Preview exists.
- Public payload strips emails.
- Image slots are validated through `resolveSlot()`.
- Operational committee keys are separated from directory records.
- CMS tests cover directory-only behavior.

### Concerns

1. Complex roster data is stored as JSON, which is difficult to query, audit, compare, and migrate over time.
2. There is no academic-year model; publishing a new year overwrites the current roster.
3. `publishAll()` publishes every changed section rather than allowing granular publishing (`app/Services/UimContent.php:332-349`).
4. There is no CMS revision history or rollback.
5. Position names can influence permissions through secretariat detection.
6. There is no revision recovery beyond current draft/published values.
7. `resources/views/uim.blade.php` overlaps with the active `uim-alternative.blade.php` implementation.

### CMS Recommendations

- Add academic-year records before the next major roster turnover.
- Add revision snapshots and rollback.
- Add per-section publishing.
- Replace position-text capability inference with explicit assignment capabilities.
- Add semantic validation for committee IDs, operational/directory-only state, and duplicate member IDs.
- Remove or quarantine the unused landing implementation after confirming export/preview dependencies.

## 10. UI/UX Findings

### Confirmed Strengths

- Shared admin/member shell.
- Active navigation state with `aria-current`.
- Responsive sidebar and mobile drawer.
- Modal confirmation for destructive operations.
- Filtering, pagination, loading, retry, and empty states on many lists.
- Upload progress feedback.
- CMS preview and unsaved-change protection.
- Standalone error pages.
- Minimal institutional visual direction is generally preserved.

### Confirmed Findings

| Severity | Finding | Evidence |
|---|---|---|
| High | Portal content uses `<div class="main">` rather than semantic `<main>` | `resources/views/components/app-shell.blade.php:53` |
| High | Public modal focus is not trapped | `resources/views/uim-alternative.blade.php:1106-1116` |
| High | Public modal does not restore focus to the opener | `uim-alternative.blade.php:1108-1116` |
| High | Recent dashboard documents are plain text, not actionable | `member/dashboard.blade.php:68-73` |
| Medium | Active landing page lacks visible skip link while the unused page has one | `uim-alternative.blade.php:432-496`, `uim.blade.php:436` |
| Medium | Filters mix auto-submit and explicit Filter buttons | `public/js/pages/async-filter.js`, `document-filter.js`, admin views |
| Medium | Committee request cards show limited context before details are opened | `resources/views/committee-requests/_card.blade.php:16-33` |
| Medium | Admin account management is dense and modal-heavy | `resources/views/admin/member-modal.blade.php:6-95` |
| Medium | Inline styles are used in dashboard and CMS views | `member/dashboard.blade.php`, `admin/dashboard.blade.php`, `admin/content.blade.php` |
| Medium | Landing versions have inconsistent form structures | `uim-alternative.blade.php`, `uim.blade.php` |
| Low | Directory is initially hidden behind an extra interaction | `uim-alternative.blade.php:567-581` |
| Low | Copy refers to directory search without an obvious active search field | `uim-alternative.blade.php:590-594` |
| Low | Mobile drawer lacks a visible close button | `uim-alternative.blade.php:470-476` |

### Needs Runtime Verification

- Layout at 320px, 375px, tablet, 1024px, and large desktop.
- Actual contrast ratios.
- Focus behavior in screen readers and mobile Safari.
- Long filenames and long CMS names.
- Dynamic asset import failures.
- Browser support for `inert`, `:has()`, `svh/dvh`, and container queries.
- Upload behavior under real server size limits.
- Static `frontend-preview` parity with production.

## 11. Security and Reliability Findings

### High: Session ID Rotation Gap

**Status:** Confirmed code-level gap; exploitability needs runtime verification.

Locations:

- `app/Http/Controllers/Auth/LoginController.php:45`
- `app/Http/Controllers/Auth/GoogleController.php:113`
- `app/Services/AccountSession.php:21-25`

Successful authentication calls `Auth::login()` without explicitly regenerating the session ID. The active-session tracker is not a substitute for session ID rotation.

**Impact:** If session fixation is possible through deployment or a pre-auth session path, a fixed session ID could remain associated with an authenticated account.

**Recommendation:** Regenerate the session immediately after successful password and Google authentication, before persisting `active_session_id`. Add authentication regression tests.

### Medium: Committee-request Existence Disclosure

**Status:** Confirmed behavior from source.

Locations:

- `app/Http/Controllers/Member/CommitteeRequestController.php:86-128`
- `app/Policies/CommitteeRequestPolicy.php:15-20`

Implicit model binding is used before authorization. Unauthorized users may receive `403`, allowing request-ID existence probing.

**Recommendation:** Scope lookups through `CommitteeRequest::visibleTo($user)->findOrFail($id)` before authorization where concealment is desired.

### Medium: Self-approval of Committee Requests

**Status:** Confirmed.

Location: `app/Policies/CommitteeRequestPolicy.php:37-41`.

**Recommendation:** Exclude the creator or explicitly document and test self-approval as intentional.

### Medium: Concurrent Document-request Decisions

**Status:** Confirmed race window.

Locations:

- `app/Services/DocumentRequests.php:100-123`
- `app/Services/DocumentRequests.php:155-175`
- `app/Services/DocumentRequests.php:200-223`

`isPending()` is checked before entering the transaction. Two concurrent requests can pass the check and create duplicate or conflicting side effects.

**Recommendation:** Lock the request row with `lockForUpdate()` inside the transaction and re-check its status.

### Medium: Legacy Committee Field Can Misroute Notifications

**Status:** Confirmed inconsistency.

Locations:

- `app/Services/DocumentRequests.php:271-283`
- `app/Models/User.php:49-67`

Notification targeting uses both `users.committee_key` and active assignment rows, while `User::committeeKeys()` treats assignment rows as canonical when present.

**Recommendation:** Use one canonical assignment query for notifications and authorization.

### Medium: File/Database Consistency Gap

**Status:** Confirmed.

Locations:

- `app/Services/CommitteeRequests.php:31-39`
- `app/Http/Controllers/Member/DocumentController.php:78-91`
- `app/Http/Controllers/Admin/DocumentController.php:88-101`

Files are stored before database records are fully committed. Database failures can leave orphaned private files. The cleanup command exists but is not scheduled in `routes/console.php:7-11`.

**Recommendation:** Add after-commit cleanup handling or schedule and monitor orphan pruning.

### Medium: Expiry Command Scaling

**Status:** Confirmed.

Location: `app/Console/Commands/ExpireShares.php:28-75`.

The command uses unbounded `get()` calls and performs an activity existence query per share.

**Recommendation:** Use `chunkById()`, add suitable activity lookup/indexing, and use a durable unique marker for reminder/expiry events.

### Medium: Synchronous Public Mail Delivery

**Status:** Confirmed.

Locations:

- `app/Http/Controllers/ContactController.php:20-27`
- `app/Mail/ContactMessage.php:13-16`

Contact submissions use synchronous `Mail::send()`.

**Recommendation:** Queue the mailable and monitor failed jobs.

### Medium: Production Queue Fallback

**Status:** Confirmed configuration risk.

Location: `config/queue.php:16-17`.

A missing `QUEUE_CONNECTION` can silently change queueable notifications into synchronous work.

**Recommendation:** Make deployment validation fail when production queue configuration is missing or unsafe.

### Medium: Session Cookie Security Depends on Environment Setup

**Status:** Confirmed configuration risk.

Locations:

- `config/session.php:173`
- `.env.example:32-38`

`SESSION_SECURE_COOKIE` has no secure default in config.

**Recommendation:** Enforce secure cookies in production configuration and deployment checks.

### Positive Security Controls

- CSRF tokens are present on state-changing Blade forms.
- Google OAuth checks verified email, allowed domain, and existing account.
- Private document storage is used.
- Downloads pass through policy-checked controllers.
- File names are not used directly as storage paths.
- Upload types are allowlisted.
- Sort fields and directions are allowlisted.
- Notification reads are user-scoped.
- Composer and npm audit checks reported no advisories.

## 12. Performance and Maintainability

### Confirmed Concerns

| Finding | Evidence |
|---|---|
| Expiry command uses unbounded result sets | `ExpireShares.php:28-75` |
| Expiry command performs per-row existence queries | `ExpireShares.php:35-38,62-65` |
| Admin request document picker loads up to 500 records | `Admin/RequestController.php:59-61` |
| Member offer picker loads up to 200 documents | `Member/RequestController.php:74-75` |
| CMS publishing loops over all changed JSON sections | `UimContent.php:332-349` |
| Public and preview JavaScript are duplicated | `public/js/*`, `frontend-preview/js/*` |
| Active and unused landing views overlap | `uim.blade.php`, `uim-alternative.blade.php` |
| Vite/Tailwind dependencies appear disconnected from rendered layouts | `package.json`, `vite.config.js`, `resources/js/app.js`, `layouts/base.blade.php` |
| Unused `UpdateProfileRequest` duplicates validation | `app/Http/Requests/Member/UpdateProfileRequest.php`, `ProfileController.php` |
| Legacy `committee_key` and assignment table coexist | `User.php`, user migrations |

### Positive Performance Controls

- Most operational lists paginate.
- Peak-query indexes exist.
- Eager loading is used in request/document listings.
- Notification recipient processing uses `chunkById`.
- CMS payloads are cached.
- Query sort fields are allowlisted.

### Maintainability Recommendation

The highest-return maintainability work is consolidation, not a new framework:

1. Make committee assignments canonical.
2. Remove or quarantine duplicate landing-page implementations.
3. Consolidate frontend-preview assets.
4. Remove unused Form Requests.
5. Decide whether Vite/Tailwind is active; wire it in or remove the disconnected pipeline.
6. Extract repeated committee/status/filter definitions into shared configuration or small domain objects.

## 13. Tests and Verification Coverage

### Existing Coverage

The repository contains tests for unified login, Google authentication, single-session behavior, role portal access, committee scoping, multi-committee switching, documents, requests, committee requests, CMS publishing, member accounts, profile photos, notifications, error pages, landing-page visibility, loading, and frontend conventions.

Relevant examples:

- `tests/Feature/UatAuthorizationTest.php`
- `tests/Feature/DocumentsTest.php`
- `tests/Feature/RequestsTest.php`
- `tests/Feature/CommitteeRequestsTest.php`
- `tests/Feature/GoogleAuthTest.php`
- `tests/Feature/SingleSessionTest.php`
- `tests/Feature/PublishingTest.php`

### Coverage Gaps

No direct tests were found for:

- Session ID regeneration.
- Committee-request self-approval prevention.
- Cross-committee request detail returning `404`.
- Concurrent document-request decisions.
- Upload rollback and orphan cleanup.
- Queued contact mail.
- Failed notification handling.
- Image deletion authorization.
- Share expiry extension activity logging.
- Password update behavior.
- Full policy matrices across admin, member, unassigned, and multi-committee accounts.

## 14. Missing Features

| Feature | Problem solved | Beneficiaries | Complexity |
|---|---|---|---|
| Request assignment | Everyone in a committee shares the same queue | Admins, committee heads, secretariat | Medium |
| Deadlines and overdue states | Pending requests have no urgency or SLA visibility | All committees | Medium |
| Request timeline | Users cannot easily see what happened over time | Requesters, reviewers, admins | Medium |
| Comments/clarifications | A single response note is insufficient | Requesters and reviewers | Medium |
| Academic-year archive | Current JSON roster is not historical | Admins and future officers | High |
| Document version history | Replacements erase context | Committee members, CADS | Medium |
| Exportable reports | No formal reporting output | President, Adviser, admins | Medium |
| Audit-log viewer | Activity records exist but are not centrally reviewable | Admins, Adviser, President | Medium |
| Bulk document operations | Admin work becomes repetitive | Admins | Medium |
| Document categories/tags | Committee ownership alone is insufficient for retrieval | Members, CADS | Low/Medium |
| Deadline notifications | No reminder mechanism for due dates | Requesters, assignees | Medium |
| Profile and notification settings | Limited user control | Members and admins | Low/Medium |


### Simplify

1. Keep one authoritative landing-page implementation.
2. Avoid relying on position text for permissions; use explicit capabilities.
3. Consider section-level CMS publishing instead of publishing every changed section.
4. Choose either automatic filter application or an explicit Filter button consistently.
5. Move complex account editing from a dense modal to a dedicated page or step-based form.
6. Replace large fixed document selectors with searchable server-side selection.

### Remove or Quarantine

- `resources/views/uim.blade.php`, after confirming it is not an external deployment dependency.
- Unused `UpdateProfileRequest`.
- Disconnected Vite/Tailwind configuration if the application intentionally uses standalone public assets.
- Duplicated `frontend-preview` runtime code if it can be generated from production assets.

## 16. Prioritized Improvement Roadmap

### Priority 1 - Critical

| Issue | Current behavior | Proposed improvement | Affected areas | Difficulty | Dependencies |
|---|---|---|---|---|---|
| Rotate session ID after login | Authentication calls `Auth::login()` without explicit regeneration | Regenerate session after password and Google login before storing active session ID | Auth, sessions | Low | Add auth regression tests |
| Prevent committee-request self-approval | Any assigned member can decide a pending request, including potentially its creator | Exclude creator or enforce a two-person approval rule | Committee requests, policies | Low | Confirm council procedure |
| Consolidate authorization context | Notifications and authorization can use different committee sources | Treat active assignment rows as canonical everywhere | Users, notifications, policies | Medium | Migration/data cleanup |
| Protect request existence | Implicit binding can produce `403` for unauthorized request IDs | Scope request lookup through `visibleTo()` before authorization | Committee request controllers | Low | Add cross-committee tests |
| Prevent concurrent decisions | Pending check happens before transaction lock | Lock the request row and re-check state inside transaction | Document requests | Medium | Concurrency test |
| Validate production settings | Missing values can weaken reliability/security | Add deployment checks for queue and secure cookie configuration | Config/deployment | Low | Deployment process |

### Priority 2 - Important

| Issue | Current behavior | Proposed improvement | Affected areas | Difficulty | Dependencies |
|---|---|---|---|---|---|
| Add request assignment | Requests go to the entire committee | Add optional `assigned_to` and reassignment workflow | CFIM/CHEAR/CADS | Medium | User assignment model |
| Add request deadlines | No due dates or overdue indicators | Add `due_at`, priority, overdue filtering, and reminders | Requests, notifications | Medium | Scheduler/queue |
| Improve dashboards | Mostly counts, shortcuts, and CMS publishing state | Add actionable queues, recent activity, expiring shares, and overdue requests | Member/admin dashboards | Medium | Metrics queries |
| Add request timeline | Activity exists but is not prominently surfaced | Display chronological activity and decisions | Request views | Low/Medium | Existing activity tables |
| Add document version history | Replacements erase context | Add document versions and current-version pointer | Documents | Medium | Storage conventions |
| Add academic-year management | Roster/content is overwritten | Introduce academic-year snapshots and archive state | CMS, documents, reports | High | Product decision |
| Add audit-log interface | Activity records are not centrally searchable | Add admin activity viewer with filters | Auditability | Medium | Existing activity tables |
| Fix orphan cleanup operations | Cleanup command is not scheduled | Schedule and monitor orphan pruning | Storage maintenance | Low | Scheduler/operations |
| Queue contact mail | Public mail is synchronous | Queue `ContactMessage` and monitor failures | Public contact | Low | Queue worker |

### Priority 3 - Useful

| Issue | Current behavior | Proposed improvement | Affected areas | Difficulty | Dependencies |
|---|---|---|---|---|---|
| Document tags/categories | Retrieval depends mostly on committee and text search | Add controlled categories and tags | Documents | Medium | Taxonomy decision |
| Bulk document actions | Admin edits are individual | Add bulk archive, share, delete, and metadata updates | Admin documents | Medium | Authorization review |
| Exportable reports | No report export | Add CSV summaries and request reports | Admin/reporting | Medium | Metric definitions |
| Notification preferences | Notifications are automatic | Allow per-user notification preferences | Notifications | Medium | Preference model |
| CMS revision history | Only current draft/live state is visible | Add snapshots, diff, and rollback | CMS | Medium | Storage plan |
| Searchable selection controls | Document selectors have fixed caps | Add server-side search/autocomplete | Requests | Low/Medium | UI component |
| Committee announcements | No persistent internal announcements | Add a small committee-scoped announcement module | Member portal | Medium | Admin workflow |

### Priority 4 - Optional

| Issue | Current behavior | Proposed improvement | Affected areas | Difficulty | Dependencies |
|---|---|---|---|---|---|
| Recently viewed documents | No viewing history | Add a lightweight recent-items list | Member portal | Low | Privacy decision |
| Document templates | No reusable forms/templates | Add admin-managed template metadata | Documents/CMS | Medium | Template ownership |
| Storage dashboard | No usage reporting | Show total size by committee/file type | Admin dashboard | Low | Storage query strategy |
| Per-section publishing | All changed sections publish together | Publish individual CMS sections | CMS | Medium | Publishing semantics |
| Saved filters | Filters reset between visits | Store user filter preferences | Lists | Low | Preference storage |
| Accessibility polish | Portal shell and public modals have landmark/focus gaps | Add semantic landmarks, focus trapping, and focus restoration | Entire frontend | Low | Accessibility testing |

## 17. Recommended Product Direction

UIM should remain intentionally small and institutional. The next phase should not add generic social features or a large project-management subsystem.

The most valuable direction is:

1. Reliable committee document registry.
2. Traceable request handling.
3. Clear accountability and deadlines.
4. Academic-year continuity.
5. Small, decision-oriented dashboards.
6. Strong auditability without exposing unnecessary data.

Recommended sequence:

1. Fix authentication rotation, self-approval, request scoping, and concurrency.
2. Make committee assignments canonical.
3. Add deadlines, assignment, and request timelines.
4. Improve dashboards using existing data.
5. Add academic-year and CMS revision support.
6. Add document versions and bulk operations.
7. Consolidate duplicate frontend/build surfaces.

## Final Assessment

UIM is a **credible internal operational MVP** with strong committee-scoped access control and a good foundation for document exchange. It is not yet a full internal management system because accountability, deadlines, reporting, historical continuity, and workflow resolution are underdeveloped.

The most urgent work is security and consistency. The most valuable product work is request accountability and academic-year continuity. The most important maintainability work is reducing duplicated frontend/CMS surfaces and making active committee assignments the single source of truth.

No files or database records were modified during the audit.
