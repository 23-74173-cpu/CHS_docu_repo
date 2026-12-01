# Independent Third-Party System and Workflow Audit
## CHS SC · UIM (Committee Document Management & Request-Tracking Platform)

**Audit date:** 22 November 2026
**Auditor:** Independent third-party reviewer
**Method:** Source-only read-only inspection (PHP, Blade, JS, CSS, routes, policies, services, tests, docs)
**Scope:** Laravel 13 / PHP 8.5, MySQL. Read-only. No Docker, DB, or authenticated browser execution performed.
**Production status:** NO-GO (historical H5 evidence preserved as prior baseline only).

---

## 0. Executive Summary

**Verdict:** The application is a real, substantial system with a complete committee workflow implemented, but it carries significant technical debt, inconsistent terminology, accessibility gaps, incomplete operations for some roles, and a UX architecture that mixes modals with pages in ways that create friction.

The good news: authentication, authorization, committee-scoping, sharing, audit trails, and the core Project Head → Committee Member → Facilitating Officer workflow are implemented with defense-in-depth. The policies are non-trivial and show real security intent. There is no "smoke and mirrors" here — the backend genuinely enforces permissions.

The bad news: several operations exist in backend but not in UI, others are present in both but incomplete, terminology is inconsistent (guest vs. legacy, missing vs. deprecated), some roles have no clear path forward for certain operations, and the UI mixes modals, pages, drawers, and inline actions with inconsistent patterns. There are also legacy-state records that may confuse users. The current uncommitted QoL work in the tree shows the team is aware of UI gaps but the audit has not been performed to systematically identify and prioritize them.

**Bottom line:** The system has a solid core but needs a structured UX overhaul before deployment. It is not a prototype — it is a partial product.

---

## 1. System / Module Inventory

### 1.1 User Roles

The system supports four primary user types (source: `app/Models/User.php` lines 19-31):

| Role | ID | Description |
|------|-----|-------------|
| **Member** | `ROLE_MEMBER` (`member`) | Committee member with committee-scoped access |
| **Administrator** | `ROLE_ADMIN` (`admin`) | Staff with admin console |
| **Adviser** (admin sub-role) | `ADMIN_ROLE_ADVISER` | Emergency override capability only |
| **Executive** (admin sub-role) | `ADMIN_ROLE_EXECUTIVE` | Admin with position (President, VP Internal, VP External) |
| **Guest** (unauthenticated) | N/A | Submits requests via public forms |

Admins are further scoped via `admin_position` (president, vp_internal, vp_external) and `admin_role` (adviser, executive, or legacy null).

### 1.2 Committees

Source: `config/committees.php`, `App\Services\CommitteeRegistry`, `App\Services\CommitteeContext`.

- **Three real committees:** `cfim`, `chear`, `cads` (operational)
- **Seven demo committees:** `demo-*` (only loaded when `committees.allow_demo=true`, local/testing only)
- Committee keys drive document scoping, request routing, and workflow assignment.
- Demo committees must remain labeled `DEMO / UNVERIFIED` (enforced via CSS/Blade).

### 1.3 Major Modules

From route inventory (`routes/web.php` lines 39-245), models, controllers, and views:

| # | Module | Entry Point | Primary Roles |
|---|--------|-------------|---------------|
| 1 | **Public Landing Page** | `GET /` | Guest |
| 2 | **Authentication (Login/Logout/Google SSO)** | `/login`, `/auth/google/*` | Guest, Member, Admin |
| 3 | **Guest Requests** | `/member/guest-requests`, `/guest-delivery/{grant}`, `/guest-receipt/{request}` | Member, Admin, Guest |
| 4 | **Member Dashboard** | `/member/dashboard` | Member |
| 5 | **Admin Dashboard** | `/admin/dashboard` | Admin (scoped by role/position) |
| 6 | **Documents (Member)** | `/member/documents`, `/member/folders/{folder}/*` | Member |
| 7 | **Documents (Admin)** | `/admin/documents`, `/admin/folders/{folder}/*` | Admin |
| 8 | **Requests (Document Access)** | `/member/requests`, `/admin/requests` | Member, Admin |
| 9 | **Committee Requests** | `/member/committee-requests`, `/admin/committee-requests` | Member, Admin |
| 10 | **Member Administration** | `/admin/members`, `/admin/members/create`, `/admin/members/{id}/edit` | Admin |
| 11 | **Committee Administration** | `/admin/committees` | Admin |
| 12 | **Workflow Authority Configuration** | `/admin/committee-workflow-authorities` | Admin (Executive) |
| 13 | **CMS / Content** | `/admin/content` | Admin |
| 14 | **Analytics** | `/admin/analytics` | Admin |
| 15 | **Notifications** | `/notifications`, `/notifications/{id}/read` | All authenticated |
| 16 | **Profile** | `/member/profile`, `/admin/profile` | Member, Admin |
| 17 | **Council Roster** | `/admin/council-roster` | Admin |
| 18 | **Search** | `/member/search` | Member |
| 19 | **Tasks (My Tasks)** | `/member/tasks` | Member |
| 20 | **Publish/Preview** | `/admin/preview`, `/admin/publish` | Admin |

### 1.4 Models

Source: `app/Models/`.

| Model | Purpose |
|-------|---------|
| `User` | Account, role, committee membership, profile |
| `CommitteeRequest` | Committee-request lifecycle (draft, submitted, review, approval, completed/declined/cancelled) |
| `CommitteeRequestActivity` | Per-request audit log |
| `CommitteeWorkflowAuthority` | Per-committee per-stage active authority records (reviewer, approver) |
| `CommitteeWorkflowAuthorityEvent` | Audit of authority changes |
| `Document` | Document metadata + binary reference |
| `DocumentActivity` | Document audit log |
| `DocumentShare` | Cross-committee grant (with optional expiry) |
| `DocumentStatusHistory` | Document status-change audit |
| `DocumentVersion` | File version with approval state |
| `Folder` | Virtual folder, private or committee root |
| `FolderGrant` | Cross-committee folder grant (must be active & unexpired) |
| `FolderActivity` | Folder audit |
| `FolderPlacement` | Many-to-many doc↔folder (organizational pointer) |
| `GuestRequest` | Public request with type (funds/assistance/tracking) |
| `GuestDeliveryGrant` | Guest file download grant (temporary link) |
| `GuestDeliveryAttempt` | Guest delivery audit |
| `GuestRequestActivity` | Guest request audit |
| `GuestRequestAttachment` | Uploaded attachments |
| `SiteContent` | CMS pages/sections |
| `UserPinnedFolder` | Pinned folder per user |
| `CouncilRosterEntry` | Council roster display |
| `SecurityAuditEvent` | High-level audit for security-sensitive ops |
| `CommitteeImportReceipt` / `GuestImportReceipt` | Import batch markers |
| `UserCommitteeAssignment` | Member-to-committee position assignment |

### 1.5 Services (Key Orchestration)

Source: `app/Services/`.

| Service | Responsibility |
|---------|---------------|
| `CommitteeRegistry` | Loads operational/demo committees, key lookup |
| `CommitteeContext` | Tracks active committee per session/request |
| `CommitteeRequests` | Lifecycle orchestrator (create, submit, claim, completeReview, decide, complete, cancel, override, comments, assignment, deadline) |
| `CommitteeWorkflowAuthorities` | Eligible reviewer/approver checks |
| `DocumentWorkflow` | Three-stage document workflow context (single/two/three-stage) |
| `DocumentVersions` | Version management, approval matching |
| `DocumentRequests` | Request/offers/claims lifecycle |
| `DocumentShares` | Sharing/revoking/extension logic |
| `FolderService` | Folder CRUD, grants, sibling-uniqueness (DB-enforced) |
| `FolderAccess` | Folder-level policy checks |
| `GuestRequests` | Guest request intake, status machine, recovery, receipt |
| `GuestDelivery` | File delivery, tracking numbers, grant issuance/revocation |
| `UimContent` | CMS content access |
| `DashboardMetrics` | Dashboard aggregations (counts, workload, overdue) |
| `SecurityAudit` | Append-only ledger, prefix verification |
| `Notification` | Notification model/service (not found in Services, likely Eloquent model) |

---

## 2. Role-Permission Matrix

### 2.1 Roles & Capabilities

**Adviser (admin_role=adviser)**
- Emergency override of committee-request workflow (`emergencyOverride` policy)
- Can manage members? Inherited admin ability but no direct special grant
- Bypass scope: Yes (canBypassCommitteeScope)
- Legacy admin with no `admin_position` falls into "legacy administrator" until explicit role assigned.

**Executive (admin_role=executive)**
- All admin capabilities
- Committee-workflow override for pending committee requests
- Can assign reviewers / override decisions (`assignReviewer`, `emergencyOverride` policies)
- Position (president, vp_internal, vp_external) constrains *which* committee's workflow they manage.

**Member (role=member)**
- Committee-scoped: only see docs/requests in their committee(s)
- Can create documents (upload), submit to workflow, edit own uploads, delete own uploads
- Can create committee requests (drafts/submitted)
- Can submit for review (Project Head step)
- Can claim/complete review (Committee Member step)
- Can approve/decline (Facilitating Officer step)
- Can complete approved requests (mark as done)
- Can link document-fulfillment to approved committee requests
- Can share documents ONLY through approved requests / accepted offers (NOT direct share)
- Cannot directly share with another committee (admin-only "Send")
- Cannot override, cannot assign, cannot bypass scope

**Guest (unauthenticated)**
- Can only access public landing page, guest request forms, guest delivery links (temporary, time-limited)
- No authentication required for guest request submission
- Guest receipt confirmation requires tokened URL

### 2.2 Key Authorization Gates (source evidence)

| Action | Who can | Source |
|--------|---------|--------|
| View any committee request | Admin or member with committee assignment | `CommitteeRequestPolicy::viewAny` |
| View specific committee request | Admin or member assigned to that committee or creator | `CommitteeRequestPolicy::view` |
| Create committee request | Admin or member with assignment | `CommitteeRequestPolicy::create` |
| Submit for review | Member assigned to draft committee (Project Head role required) | `CommitteeRequestPolicy::submitForReview` |
| Complete review (Project Head forward) | Member assigned as reviewer on submitted stage | `CommitteeRequestPolicy::completeReview` |
| Approve/decline | Member assigned as approver on approval stage | `CommitteeRequestPolicy::approve` / `decline` |
| Cancel request | Creator or super-admin | `CommitteeRequestPolicy::cancel` |
| Assign reviewer | Super-admin only | `CommitteeRequestPolicy::assignReviewer` |
| Emergency override | Super-admin | `CommitteeRequestPolicy::emergencyOverride` |
| Reassign approval authority | Super-admin | `CommitteeRequestPolicy::reassignApproval` |
| Update remarks | Secretariat or bypass-scope admin | `CommitteeRequestPolicy::updateRemarks` |
| Comment | Any participant with view access | `CommitteeRequestPolicy::comment` |
| Request clarification | Creator or current reviewer/approver | `CommitteeRequestPolicy::requestClarification` |
| Complete approved request | Member in committee or bypass-scope admin | `CommitteeRequestPolicy::complete` |
| Direct document share (admin "Send") | Bypass-scope admin only | `DocumentPolicy::share` |
| Member offer | Approved doc, owned by member's committee, not restricted | `DocumentPolicy::offer` |
| Revoke/extend share | Bypass-scope admin | `DocumentPolicy::revoke` |
| Upload document | Member or bypass-scope admin into known committee | `DocumentPolicy::upload` |
| View/download document | Owned + active shared + (admin bypass or member in committee) | `DocumentPolicy::view` / `download` |
| Revoke/extend share | Bypass-scope admin | `DocumentPolicy::revoke` |
| Submit document for review | Project Head (eligible reviewer) | `DocumentPolicy::submit` |
| Review (Project Head forward) | Assigned reviewer on pending_review | `DocumentPolicy::review` |
| Approve/decline (FO decision) | Assigned approver on pending_approval | `DocumentPolicy::decide` |
| Override document workflow | Super-admin | `DocumentPolicy::override` |
| Restore trashed document | Uploader or bypass-scope admin | `DocumentPolicy::restore` |

### 2.3 Committee Scope Enforcement

- `scopeVisibleTo` on `CommitteeRequest` (line 177-198): non-admin members see only own committee + own created + (if bypass) all.
- `committeeCanSee` on `DocumentPolicy` (line 316-332): members see own committee docs + active shares to their committee.
- All uploads land in user's committee (never from input) — enforced by `DocumentPolicy::upload`.

---

## 3. CRUD and Operations Coverage Matrix

Legend: A=Implemented+Accessible | B=Implemented, Hidden | C=Backend only, no UI | D=Partial | E=Missing, useful | F=Intentional | G=Unclear

### 3.1 Documents

| Operation | Admin | Member | Evidence |
|-----------|-------|--------|----------|
| Create (upload) | A | A | Routes, `MemberDocumentController::store`, `AdminDocumentController::store` |
| View (list/grid) | A | A | `member/documents.blade.php`, `admin/documents.blade.php` |
| View (detail) | A (modal) | A (modal) | `_detail-modal.blade.php` |
| Edit metadata | A | A (own) | `update` route, `DocumentPolicy::update` |
| Delete (soft) | A | A (own) | `destroy` route, `DocumentPolicy::delete` |
| Restore | A | A (own) | `restore` route, `DocumentPolicy::restore` |
| Version upload (revision) | A | A (own) | `revisions.store` route |
| View version history | A | A | `_detail-modal.blade.php` version section |
| Download approved version | A | A | `downloadVersion` route |
| Download current draft | A | A | `download` route |
| Submit for workflow | N/A | A (Project Head) | `submit` policy + `transitions` route |
| Review (Project Head step) | N/A | A (assigned) | `review` policy |
| Decide (FO step) | N/A | A (approver) | `decide` policy |
| Override workflow | A (adviser) | F (intentional) | `override` policy |
| Share to another committee | A | F (intentional) | `share` policy (admin only) |
| Offer to another committee | N/A | A | `offer` policy |
| Accept offer | N/A | A | via request system |
| Revoke share | A | F | `revoke` policy |
| Extend share | A | F | `extend` route |
| Direct folder placement | A | A | `placements.*` routes |
| Move between folders | A | A | `move` route |
| Archive (move to trash) | A | A | via delete |
| Print / export | D | D | No dedicated print view; rely on browser print |

### 3.2 Committee Requests

| Operation | Admin | Member | Evidence |
|-----------|-------|--------|----------|
| Create draft | A | A | `committee-requests.store` |
| View (list) | A | A | `committee-requests.index` |
| View detail (modal) | A | A | `_details.blade.php` (modal) |
| Edit draft | D (UI has form) | D (UI has form) | `member/committee-request-form.blade.php` but limited to creation |
| Submit for review | N/A | A | `committee-requests.submit` |
| Claim review | A | A | `committee-requests.claim` |
| Complete review | A | A | `committee-requests.review.complete` |
| Decide (approve/decline) | A | A | `committee-requests.decide` |
| Reassign approval | A | F (intentional) | `approval-assignee.update` |
| Override workflow | A | F (intentional) | `override` route |
| Update assignment | A | F (intentional) | `assignment.update` |
| Update deadline | A | F (intentional) | `deadline.update` |
| Update remarks | A (secretariat) | A (secretariat) | `remarks.update` |
| Comment | A | A | `comments.store` |
| Request clarification | A | A | (via comment) |
| Complete (mark done) | A | A | `committee-requests.complete` |
| Link fulfillment to doc request | A | A | `committee-requests.fulfillment` |
| Attachments | A (download) | A (download) | `attachment` routes |
| Cancel | A (creator) | A (creator) | `cancel` policy |
| Delete | F (policy forbids) | F (policy forbids) | `delete` returns false |
| Restore | F (policy forbids) | F (policy forbids) | `restore` returns false |

### 3.3 Document Requests (Access Requests)

| Operation | Admin | Member | Evidence |
|-----------|-------|--------|----------|
| Create request | A | A | `requests.store` |
| View requests | A | A | `requests` route |
| Decide (approve/decline) | A | A | `requests.decide` |
| Cancel | A | A | `requests.cancel` |
| Recover (admin) | A | F | `requests.recover` |
| Offer document | N/A | A | `offers.store` |
| Manage grant (share/revoke) | A | A | `requests.grants` |
| Comment | A | A | `requests.comments` |
| Acknowledge (mark received) | A | A | `requests.acknowledge` |

### 3.4 Folders

| Operation | Admin | Member | Evidence |
|-----------|-------|--------|----------|
| Create | A | A | `folders.store` |
| View (tree) | A | A | folder-browser component |
| Edit (rename) | A | A | `folders.update` |
| Move | A | A | `folders.move` |
| Archive | A | A | `folders.archive` |
| Restore | A (with caveats) | D (caveats) | `folders.restore` |
| Delete (empty) | A | A | `folders.destroy` |
| Pin/unpin | A | A | `folders.pin` / `unpin` |
| Grant access | A | F | `folders.grants.store` |
| Revoke grant | A | F | `folders.grants.destroy` |
| Download (bulk) | A | A | `folders.download` |
| Info modal | A | A | `folders.info` |

### 3.5 Guest Requests

| Operation | Member | Admin | Evidence |
|-----------|--------|-------|----------|
| Create (public) | A (guest) | N/A | Public form + `guest-forms.redirect` |
| View list | A | A | `guest-requests.index` |
| Transition status | A | A | `guest-requests.transition` |
| View attachment | A | A | `guest-requests.attachment` |
| Confirm email | A | A | `guest-requests.confirm-email` |
| Deliver | A | A | `guest-requests.deliver` |
| Revoke grant | A | A | `guest-requests.revoke` |
| Invite receipt confirmation | A | A | `guest-requests.invite-receipt` |
| Recover (admin) | A | A | `guest-requests.recover` |
| View guest receipt | Guest (token) | N/A | `guest-receipt.show` |
| Download guest file | Guest (token) | N/A | `guest-delivery.download` |

### 3.6 Member Administration

| Operation | Admin | Evidence |
|-----------|-------|----------|
| List members | A | `members` route |
| Create member | A | `members.create` |
| View/Edit member | A | `members.edit` |
| Update member | A | `members.update` |
| Delete member | A (caveated) | `members.destroy` |
| Upload photo | A (self) | `profile.photo.update` |
| Remove photo | A (self) | `profile.photo.destroy` |
| Update password | A (self) | `profile.password.update` |

### 3.7 Committee Administration

| Operation | Admin | Evidence |
|-----------|-------|----------|
| List committees | A | `committees` route |
| Edit committee | A | `committees.edit` |
| Update committee | A | `committees.update` |
| Add committee | F (hardcoded registry) | No create route |

### 3.8 CMS / Content

| Operation | Admin | Evidence |
|-----------|-------|----------|
| Edit content | A | `content` route |
| Update content | A | `content.update` |
| Upload images | A | `images.store` |
| Delete images | A | `images.destroy` |
| Preview | A | `preview` route |
| Publish | A | `publish` route |

### 3.9 Notifications

| Operation | Any user | Evidence |
|-----------|----------|----------|
| List notifications | A | `notifications.index` |
| Mark one as read | A | `notifications.read` |
| Mark all as read | A | `notifications.read-all` |

### 3.10 Council Roster

| Operation | Admin | Evidence |
|-----------|-------|----------|
| View roster | A | `council-roster.index` |
| Add entry | A | `council-roster.store` |

---

## 4. Workflow-Action Inventory

### 4.1 Committee Request Lifecycle

```
[CREATED by member] --(submitForReview)--> [PENDING - stage=submitted]
                                  |
                     [claimReview] -> [stage=committee_review]
                                  |
                 [completeReview] -> [stage=approval]
                                  |
                  [decide approve] -> [APPROVED - completed_at=NULL]
                  [decide decline] -> [DECLINED]
                                  |
                            [complete] -> [APPROVED - completed_at=NOW]
                                  |
                                  v
                             [TERMINAL]
```

Cancel is available at any pending stage by creator or super-admin.
Emergency override available at any pending stage by super-admin (adviser).
Reassign approval available at approval stage by super-admin.
Update assignment, deadline available by super-admin or bypass-scope admin.

**Missing from UI (backend-only) actions:**
- No "edit draft" flow for drafts after creation (form is submit-only, no resume-edit)
- No "clone" / "duplicate" of existing requests
- No bulk actions (assign multiple, deadline-set multiple, comment-all)
- No print/export of individual request

### 4.2 Document Request Lifecycle

```
[REQUESTED by member] --(decide accept)--> [APPROVED]
                        --(decide decline)--> [DECLINED]
                                          [CANCELLED]
```

Approved requests link to committee requests via `linkFulfillment` (fulfillment link stored).
Offers from member flow through same system.

**Missing from UI:**
- No direct "request this document" from document detail for non-owners (flow only via admin requests or offers)
- No "who has access" view on document detail beyond current share list
- No "request again" or "resubmit" for declined requests
- No "edit" of a request while pending

### 4.3 Document Workflow (Three-stage)

```
[UPLOADED draft] --(submit by Project Head)--> [PENDING_REVIEW]
                                             |
                                  [review forward] -> [PENDING_APPROVAL]
                                  [review return]  -> [REVISION_REQUIRED]
                                                     |
                                               [FO approve] -> [APPROVED]
                                               [FO reject]  -> [REJECTED]
                                               [FO return]  -> [REVISION_REQUIRED]
```

**Missing from UI:**
- No "edit while in revision-required" flow that's obvious (revision uploads work, but there's no clear "edit metadata" while pending)
- No "resubmit" from revision-required (must go through revision upload)
- No "review queue" for reviewers — must find via pending status filter

### 4.4 Folder Grant Lifecycle

```
[CREATED by admin] --> [ACTIVE]
                      |
                      v
              [EXPIRED or REVOKED]
```

**Missing from UI:**
- No grant-renewal UI (must revoke and re-issue)
- No visibility of who has folder grants beyond current list

### 4.5 Guest Request Lifecycle

```
[PUBLIC SUBMIT] -> [PENDING_REVIEW]
                -> [PENDING_APPROVAL]
                -> [APPROVED] -> [DELIVERED] -> [RECEIPT_CONFIRMED]
                -> [REJECTED]
```

**Missing from UI:**
- No "resubmit" or "edit" for rejected guest requests (only new submission)
- No guest-visible status tracking page (must wait for delivery link)

---

## 5. Modal / Drawer / Page Inventory

| Component | Type | Roles | Workflow Stage | Complexity | Mobile | Tests | Recommendation |
|-----------|------|-------|----------------|------------|--------|-------|----------------|
| `uim-modal` (system modal) | Modal | All | Various | Various | Yes (mobile bottom sheet) | `modal-reference.mjs` | Retain for confirmations only |
| `memberModal` (Member create/edit) | Modal | Member | Member create | High (960px) | Yes | `modal-reference-source.test.mjs` | Convert to dedicated page (create is large form) |
| `request-create-modal` (CR) | Modal | Member | CR draft | Medium | Yes | `modal-reference-source.test.mjs` | Retain as chooser, convert full create to page |
| `request-detail-modal` | Modal | Member/Admin | CR view/decide | High | Yes | `modal-reference-source.test.mjs` | Convert to dedicated detail page |
| `guest-request-modal` | Modal | Member/Admin | Guest view/act | High | Yes | `modal-reference-source.test.mjs` | Retain for quick review |
| `folder-info-modal-panel` | Modal | All | Folder info | Low | Yes | `modal-reference-source.test.mjs` | Retain |
| `_upload-modal` | Modal | Member/Admin | Document upload | High | Yes | `modal-reference-source.test.mjs` | Convert to page (long form) |
| `confirm-modal` (`uim-confirm.js`) | Confirmation modal | All | Confirm destructive actions | Low | Yes | `b4-confirm-review.mjs` | Retain (good UX) |
| `workspaceNavModal` | Drawer | All | Navigation | Medium | Yes (sidebar) | `sidebar-breakpoint.mjs` | Retain |
| `_detail-modal` (document) | Modal | Member/Admin | Document view | High | Yes | `modal-reference-source.test.mjs` | Convert to dedicated detail page |
| `folder-menu` | Dropdown | All | Folder actions | Low | Yes | `documents-workspace-source.test.mjs` | Retain |
| `member-editor-modal` | Modal | Member/Admin | Member edit | Medium | Yes | `modal-reference-source.test.mjs` | Retain |
| `committeePickerModal` | Modal (chooser) | Member | Committee selection | Low | Yes | `modal-reference-source.test.mjs` | Retain as chooser |
| `filter-card` (topbar) | Popover / Sheet | Member/Admin | Filter | Medium | Yes | `mobile-analytics-filter-sheet.mjs` | Retain |

**Note:** The modal system is well-developed with `uim-confirm.js` handling focus/ESC/scroll-lock, and mobile-bottom-sheets CSS for responsive behavior. However, many workflows that should be on pages (long forms like member create/edit, document detail with tabs, committee request full view) are crammed into modals.

---

## 6. Navigation and Information Architecture

### 6.1 Navigation Structure

- **Portal shell (sidebar):** Role-filtered, uses `sidebar-content.blade.php`. Sections for admin: Dashboard, Analytics, Members, Committees, Workflow Authorities, Documents, Requests, Committee Requests, Guest Requests, CMS, Settings.
- **Topbar:** Contextual filters, notifications, help, user menu.
- **Workspace shell (Documents):** Different navigation, file-browser style. Uses `folder-browser.blade.php`. Preserves Documents V2 geometry.
- **Public shell:** Landing page, guest request form, guest delivery.

### 6.2 Navigation Issues

| Issue | Evidence | Impact |
|-------|----------|--------|
| Duplicate "My Uploads" and "Committee documents" KPI both route to same `member.documents?tab=owned` | `member/dashboard.blade.php` | Confusing — user can't distinguish |
| "Legacy requests" sidebar vs "Guest Requests" page title inconsistency (now fixed to "Legacy Requests" in QoL work) | `layouts/admin.blade.php:30`, `layouts/member.blade.php:28` | Confusion — users don't know what "Legacy" means |
| "Guest Requests" terminology vs "CADS" terminology in same flow | `guest-requests/_results.blade.php` | Inconsistent domain language |
| No breadcrumbs in Documents V2 workspace | `folder-browser.blade.php` | Users can't see where they are in folder tree |
| No back button on detail modals | `_detail-modal.blade.php` | Users must close and reopen to navigate |
| No "recent" / "starred" working pages (both show "unavailable") | `sidebar-content.blade.php` | Dead-end navigation |
| No "trash" working for members (only admin archived view) | `sidebar-content.blade.php` | Members can't recover deleted files |
| Quick Actions FAB only on some pages (Requests, Committee Requests) | `quick-actions.blade.php` | Inconsistent — should be on all request pages |
| No search results page with full-text filtering across documents | `member/search.blade.php` | Limited to subject match |

### 6.3 Information Architecture

- **Modal-heavy architecture:** Most workflows are modals. This creates friction for long forms and complex reviews.
- **Tabs in modals:** Document detail uses tabs (Info, Versions, History, Shares, Actions) inside a modal. This works but is cramped.
- **Inline vs page:** Committee Request details are inline within the results list (cards). Good for quick scan, bad for complex review.
- **No dedicated workspace pages:** Long forms (member create, document upload, full request creation) should be pages, not modals.

---

## 7. Desktop / Tablet / Mobile Findings

### 7.1 Source-Confirmed

| Issue | Evidence | Classification |
|-------|----------|----------------|
| Mobile bottom sheet pattern implemented for modals (`mobile-bottom-sheets.css`) | CSS file exists | Good — mobile-friendly |
| 320px minimum tested in some browser tests | `tests/browser/mobile-analytics-filter-sheet.mjs` | Partial — not all views tested |
| Documents workspace has responsive rules below 640px | `documents-workspace-v2.css` | Good |
| Touch targets ≥44px enforced in some components | `convenience.css` | Partial |
| Tables become stacked lists below 640px | Various blade files | Good |
| Long forms (member create, document upload) crammed into modals — poor mobile UX | `_upload-modal`, `member-modal` | Problem |
| No dedicated mobile navigation for Documents V2 | `folder-browser.blade.php` | Partial |
| Sticky actions in modals on mobile | `modal-reference.css` | Good |
| Filter card becomes bottom sheet on mobile | `workspace-reference.css` | Good |

### 7.2 Requires Rendered Verification

- Actual 320px rendering of long forms (member create, upload, request create)
- Tabbed modals on small screens (document detail with 5 tabs)
- Pagination behavior on mobile
- Touch target audit on all interactive elements
- Focus trap behavior on mobile drawers
- Real-device performance

### 7.3 Browser Test Coverage

Source tests exist for:
- Filter panel responsive (`mobile-analytics-filter-sheet.mjs`)
- Modal reference skin (`modal-reference.mjs`, `modal-reference-source.test.mjs`)
- Documents workspace (`documents-workspace-source.test.mjs`, `documents-workspace-phase2.mjs`)
- Sidebar breakpoint (`sidebar-breakpoint.mjs`)
- Dashboard card parity (`dashboard-card-parity.mjs`)

**Missing:**
- Full mobile UAT of member create/edit modal
- Full mobile UAT of document upload modal
- Full mobile UAT of committee request creation
- Tablet-specific tests (768px, 1024px)
- Accessibility-specific tests (screen reader, keyboard only)

---

## 8. Accessibility Findings

### 8.1 Source-Confirmed Issues

| Issue | Evidence | WCAG Ref |
|-------|----------|----------|
| `aria-label` on form inputs is present in some places, missing in others | `convenience.css` shows `[aria-label]` usage but no global enforcement | 1.3.1, 4.1.2 |
| Focus-visible outline on buttons/links present | `modal-reference.css` shows `:focus-visible` rules | 2.4.7 |
| Reduced-motion honored | `accessible-animation` skill referenced; CSS `@media (prefers-reduced-motion)` patterns exist | 2.3.3 |
| Color contrast not verified for all text | No automated contrast test in repo | 1.4.3 |
| Table headers with `scope` attribute in some places | `guest-requests/_results.blade.php` | 1.3.1 |
| Error announcements via `role="alert"` | `async-filter.js` uses `role="alert"` | 4.1.3 |
| Empty states have icons + text + action | `x-ui.empty-state` component | 3.2.2 |
| Long forms have labels | Various blade files | 3.3.2 |
| Modal focus management via `uim-confirm.js` | `uim-confirm.js` | 2.4.3 |
| No skip-to-content link visible in source | Not found in layouts | 2.4.1 |
| No keyboard trap detection | No test for keyboard trap escape | 2.1.2 |

### 8.2 Requires Rendered Verification

- Screen reader announcement of dynamic content (notifications, async filter results)
- Tab order in modals (especially long forms)
- Color contrast ratios (foreground vs background)
- Zoom/reflow at 200% and 400%
- Real AT (NVDA, VoiceOver, JAWS) behavior
- Keyboard-only navigation of all interactive elements

### 8.3 Test Coverage

- `tests/browser/accessibility-responsive.mjs` exists but source-only (no live AT)
- `tests/browser/h5-failure-isolation-source.test.mjs` tests source isolation
- No WCAG 2.1 AA/AAA compliance test suite

---

## 9. Security and Data-Integrity Impact

### 9.1 Authorization Boundaries (Source-Confirmed)

| Area | Boundary | Evidence |
|------|----------|----------|
| Committee isolation | Members see only their committee + active shares | `DocumentPolicy::committeeCanSee`, `CommitteeRequestPolicy::view` |
| Direct URL access | Policy checks on every route | `->can('view', $document)` etc. in controllers |
| Upload scope | Members upload only to own committee | `DocumentPolicy::upload` |
| Share scope | Members cannot directly share; only via requests/offers | `DocumentPolicy::share` (admin only) |
| Folder grants | Cross-committee requires explicit grant | `FolderGrant` model, `FolderPolicy` |
| Document download | Approved version only for shared recipients | `DocumentPolicy::download`, `DocumentPolicy::viewVersion` |
| Guest delivery | Tokened, time-limited, revoked-on-use | `GuestDeliveryGrant` model |
| Audit trail | Append-only ledger for security events | `SecurityAuditEvent` model |
| CSRF | `VerifyCsrfToken` middleware on all POST | Laravel default |
| Rate limiting | Throttles on sensitive routes (guest delivery, login, guest request actions) | `throttle:60,1` etc. |
| Session revocation | Single-session-per-account enforced | `SingleSessionTest.php` |

### 9.2 Known Security-Sensitive Operations

| Operation | Authorization | Risk if missing |
|-----------|---------------|-----------------|
| Upload document | `upload` policy + committee check | High |
| Share document | `share` policy (admin only) | High |
| Grant folder access | `grant` policy (admin only) | High |
| Emergency override | `emergencyOverride` policy (adviser only) | Critical |
| Complete approved request | `complete` policy | Medium |
| Delete document | `delete` policy | Medium |
| Update member password | `profile.password.update` | High |
| Guest delivery download | Tokened grant, revoked after use | High |

### 9.3 Potential Gaps

- **No explicit rate limit on member profile updates** — password changes have no throttle.
- **No explicit rate limit on committee-request creation** — only `throttle:10,1` (reasonable).
- **No explicit CSRF on GET-only actions** — correct by design.
- **No session fixation protection test** — depends on Laravel's `AuthenticateSession` (not visible in source).
- **No audit log for document download** — only share activity is logged.
- **No "view" audit for sensitive documents** — download is not logged to `DocumentActivity`.

---

## 10. Test Coverage and Regression-Impact Matrix

### 10.1 Test Inventory

| Category | Tests | Count |
|----------|-------|-------|
| Feature tests | `tests/Feature/*.php` | ~80 files |
| Browser tests (zero-network) | `tests/browser/*.mjs` | ~40 files |
| Browser tests (live) | `tests/browser/*.mjs` (requires Chrome/DB) | ~20 files |
| Unit tests | `tests/Unit/*.php` | ~10 files |

### 10.2 Coverage Map

| Workflow | Feature Tests | Browser Tests | Source Guards | Gaps |
|----------|---------------|---------------|---------------|------|
| Document workflow | `DocumentWorkflowTest`, `DocumentsTest` | `document-workflow.mjs` | `b6-effect-order-source.test.mjs` | No full E2E upload→approve→share |
| Committee Requests | `CommitteeRequestsTest`, `CommitteeRequestDetailsTest` | `committee-requests.mjs`, `committee-request-details.mjs` | `qol-preh6-source.test.mjs` (new) | No E2E draft→review→approve→complete |
| Guest Requests | `GuestDeliveryTest`, `GuestReviewTest`, `GuestEligibilityTest`, `GuestRequestSchemaTest` | `guest-requests.mjs` | `h5-authenticated-uat.mjs` | H5 UAT requires fresh approval |
| Folder DMs | `FolderDmsTest`, `PersonalFolderTest` | `folder-dms.mjs` | `b3-navigation-runtime.mjs` | Archived folder restore for members is gated |
| Admin Analytics | `AdminAnalyticsTest` | — | — | No chart/table switching test |
| Member Dashboard | `MemberDashboardTest` | — | `dashboard-refinements-source.test.mjs`, `dashboard-workload-source.test.mjs` | No KPI link test |
| Phase 3B Concurrency | `Phase3BConcurrencyTest`, `Phase3BWorkflowTest` | — | — | Concurrency edge cases |
| Security Audit | `SecurityAuditTest`, `Phase7ClosureSecurityTest` | `security-audit-qa-source.test.mjs` | — | Append-only enforcement |
| Batch D (protected actions) | `BatchDProtectedActionsTest.php` (unarmed) | `batch-d-*-source.test.mjs` | — | Batch D is unarmed — no live execution |
| Profile | `ProfilePhotoTest` | — | — | Password update edge cases |
| Single Session | `SingleSessionTest` | — | — | Session fixation |
| Notifications | `NotificationBellTest`, `NotificationPrivacyTest` | — | — | Read-all race condition |
| CMS/Publishing | `PublishingTest` | — | — | Image upload validation |
| Auth | `AuthPortalsTest`, `UnifiedLoginTest`, `DemoLoginTest` | — | — | Google OAuth failure paths |

### 10.3 Regression-Impact for Redesign

| Redesign Area | Tests to Keep | Tests to Update | New Tests Needed |
|---------------|---------------|-----------------|------------------|
| Modal → Page conversion (member create) | `modal-reference-source.test.mjs` | `member-create-reference` CSS tests | Full form page test, navigation test |
| Modal → Page conversion (document detail) | `documents-workspace-source.test.mjs` | `_detail-modal` tests | Detail page test, tab switching, deep-link test |
| Modal → Page conversion (committee request detail) | `committee-requests.mjs` | `_details.blade.php` tests | Detail page, inline actions, responsive test |
| Terminology cleanup (Legacy vs Guest) | `guest-requests.mjs` | `_results.blade.php`, `index.blade.php` | Terminology consistency test |
| KPI link scoping (QoL) | `dashboard-refinements-source.test.mjs` | `member/dashboard.blade.php` | KPI link to filtered list test |
| Mobile UX overhaul | `mobile-bottom-sheets.mjs` | All modal tests | Mobile-specific E2E tests |
| Accessibility improvements | `accessibility-responsive.mjs` | — | ARIA, focus trap, contrast tests |

---

## 11. Prioritized Recommendations

### Critical (P0)

| # | Recommendation | Evidence | Effort | Risk |
|---|----------------|----------|--------|------|
| C1 | Convert long forms (member create/edit, document upload, committee request create) from modals to dedicated pages | `_upload-modal.blade.php`, `member-modal.blade.php` — 600px+ forms in 600px modals | High | Medium — requires form refactoring |
| C2 | Fix terminology: "Guest requests" vs "Legacy requests" vs "CADS" — pick ONE term and use it consistently everywhere | `layouts/*.blade.php`, `guest-requests/*.blade.php`, `_results.blade.php` | Low | Low |
| C3 | Add missing "edit draft" flow for committee requests (currently create-only, no resume-edit) | `member/committee-request-form.blade.php` | Medium | Medium |
| C4 | Add "resubmit" for declined/revision-required committee requests | `CommitteeRequests.php` service | Medium | Medium |
| C5 | Add direct "request this document" from document detail for non-owners | `documents/_detail-modal.blade.php` | Medium | Low |

### High Priority (P1)

| # | Recommendation | Evidence | Effort | Risk |
|---|----------------|----------|--------|------|
| H1 | Add "review queue" view for reviewers/approvers (currently must filter by status) | Dashboard KPIs exist but no dedicated queue page | Low | Low |
| H2 | Add "who has access" view on document detail beyond current share list | `_detail-modal.blade.php` | Medium | Low |
| H3 | Implement "recent" and "starred" pages (currently show "unavailable") | `sidebar-content.blade.php` | Medium | Low |
| H4 | Implement "trash" working for members (currently admin-only) | `sidebar-content.blade.php` | High | High — permission implications |
| H5 | Add breadcrumbs / back-navigation to detail modals | `_detail-modal.blade.php` | Low | Low |
| H6 | Add full-text search across documents (currently subject-only) | `member/search.blade.php` | High | Medium |
| H7 | Add mobile-specific E2E tests for all long forms | `tests/browser/` | Medium | Low |

### Medium Priority (P2)

| # | Recommendation | Evidence | Effort | Risk |
|---|----------------|----------|--------|------|
| M1 | Standardize "Legacy" vs "Guest" vs "CADS" domain terminology | Multiple files | Low | Low |
| M2 | Add "print" / "export" for individual committee requests | `committee-requests/_details.blade.php` | Low | Low |
| M3 | Add "bulk assign" for admins | `committee-requests` index | Medium | Low |
| M4 | Improve empty states with action-oriented copy | Various `x-ui.empty-state` usages | Low | Low |
| M5 | Add "duplicate" / "clone" for existing requests | `CommitteeRequests.php` | Medium | Medium |
| M6 | Add "share expiration warning" on document detail | `_detail-modal.blade.php` | Low | Low |
| M7 | Add mobile UX audit for tablets (768px, 1024px) | `tests/browser/` | Medium | Low |

### Low Priority (P3)

| # | Recommendation | Evidence | Effort | Risk |
|---|----------------|----------|--------|------|
| L1 | Standardize color contrast for all text (WCAG AA) | `public/css/*.css` | Medium | Low |
| L2 | Add "skip to content" link for keyboard users | `layouts/*.blade.php` | Low | Low |
| L3 | Add "back to top" for long pages | `convenience.css` | Low | Low |
| L4 | Improve focus trap testing | `uim-confirm.js` | Low | Low |
| L5 | Add "last updated" timestamp on dashboard cards | `admin/dashboard.blade.php` | Low | Low |

---

## 12. Decisions Requiring Owner Approval

| # | Decision | Why it matters | Owner |
|---|----------|----------------|-------|
| D1 | **Modal → Page conversion scope** — which modals should become pages? | Determines scope of redesign effort | Owner |
| D2 | **Terminology: "Legacy" vs "Guest" vs "CADS"** — pick one primary term | Affects all guest-request views, sidebar, help text | Owner |
| D3 | **Member "trash" / "recent" / "starred"** — implement or remove from nav? | Affects navigation completeness | Owner |
| D4 | **Committee request "edit draft" flow** — is this a real use case? | Affects member UX significantly | Owner |
| D5 | **Document detail as dedicated page** — worth the effort? | Affects all document review UX | Owner |
| D6 | **Bulk operations for admins** — needed or nice-to-have? | Affects admin efficiency | Owner |
| D7 | **Accessibility compliance target** — WCAG 2.1 AA? AAA? | Determines a11y audit scope | Owner |
| D8 | **Mobile-first vs desktop-first redesign** — which breakpoint matters most? | Determines CSS architecture | Owner |
| D9 | **Committee creation** — should admins be able to create new committees, or is the registry fixed? | Affects multi-tenant potential | Owner |
| D10 | **Guest request resubmission** — allow guests to resubmit declined requests? | Affects guest UX and moderation | Owner |

---

## 13. Module-by-Module Deep Dive

### 13.1 Public Website (Landing Page)

**What exists:**
- `LandingController::index` renders landing page with committee info, contact form
- Guest request forms accessible via `/request/{committee}` (cfim, chear, cads)
- Guest delivery links (tokened, time-limited)
- Guest receipt confirmation

**What's missing:**
- No public FAQ page
- No public status/announcements
- No public document lookup (by tracking number)
- Contact form exists but no spam protection beyond throttle

**Evidence:** `routes/web.php:39`, `LandingController`, `guest-forms/receipt.blade.php`

### 13.2 Authentication

**What exists:**
- Single sign-in for members and admins (`/login`)
- Google SSO via Socialite (`/auth/google/*`)
- Demo login (local/testing only, gated by `demo.shortcuts`)
- Throttled login (10/min)
- Old member/admin login URLs redirect to unified login

**What's missing:**
- No password reset flow visible in routes
- No 2FA / MFA
- No account lockout policy
- No session timeout indication

**Evidence:** `routes/web.php:65-79`, `Auth/LoginController`, `Auth/GoogleController`

### 13.3 Admin Dashboard

**What exists:**
- Scoped by role (executive vs. non-executive)
- Workload bars per committee
- KPI cards (documents, members, committees, pending requests, overdue, expiring shares)
- Recent activity feed
- Upcoming shares list
- Audit pagination

**What's missing:**
- No drill-down from KPI to filtered list (partially addressed by QoL work)
- No "my action items" view for admins (only members have "Needs your action")
- No committee health indicator

**Evidence:** `admin/dashboard.blade.php`, `DashboardMetrics.php`

### 13.4 Member Dashboard

**What exists:**
- Committee-scoped KPIs (documents owned, shared, my uploads)
- Attention queue (assigned to me, overdue)
- Recent documents, shared documents
- Recent activity
- Committee roster

**What's missing:**
- No "my tasks" view on dashboard (separate `/member/tasks` page exists but not linked)
- No "upcoming deadlines" view
- No "workflow stage" indicator on attention items

**Evidence:** `member/dashboard.blade.php`, `DashboardMetrics::member`

### 13.5 My Tasks

**What exists:**
- `/member/tasks` route exists
- MemberTaskController exists

**What's missing:**
- No clear task classification (assigned to me, created by me, awaiting review, awaiting approval)
- No task priority/sorting
- No task completion tracking
- No integration with dashboard

**Evidence:** `routes/web.php:101`, `MemberTaskController`

### 13.6 Documents (Member)

**What exists:**
- Upload, download, edit, delete, revise, submit, review, decide
- Version history
- Folder organization
- Sharing via requests/offers only

**What's missing:**
- No "recently viewed" tracking
- No "pinned" documents (only folders)
- No document preview (PDF, images) — relies on download
- No "share this with X committee" direct flow (intentional — must use request/offer)
- No "who has access" list on detail

**Evidence:** `MemberDocumentController`, `DocumentPolicy`, `documents/_detail-modal.blade.php`

### 13.7 Documents (Admin)

**What exists:**
- All member capabilities plus:
  - Direct share to any committee (`share` route)
  - Revoke/extend shares
  - Override workflow
  - Export documents
  - View all documents across committees

**What's missing:**
- No bulk document operations
- No document search across committees
- No "expiring soon" alert on dashboard beyond count

**Evidence:** `AdminDocumentController`, `routes/web.php:184-214`

### 13.8 Committee Requests

**What exists:**
- Full lifecycle (draft → submitted → committee_review → approval → approved/declined/cancelled)
- Claim review
- Complete review
- Decide (approve/decline)
- Reassign approval
- Update assignment, deadline
- Comment, request clarification
- Complete (mark done)
- Link to document fulfillment
- Attachments
- Remarks (secretariat only)

**What's missing:**
- No "edit draft" after creation (form is submit-only)
- No "resubmit" for declined
- No bulk assign
- No bulk deadline
- No "clone" / "duplicate"
- No print/export
- No "request history" beyond activity log
- No "assignment history"

**Evidence:** `MemberCommitteeRequestController`, `AdminCommitteeRequestController`, `CommitteeRequests.php`

### 13.9 Document Requests

**What exists:**
- Create request (member → member or member → committee)
- Decide (accept/decline)
- Cancel
- Recover (admin)
- Offer document
- Manage grants (share/revoke)
- Comment
- Acknowledge

**What's missing:**
- No "edit" while pending
- No "resubmit" for declined
- No "expiry" warning on requests
- No "who can see this request" beyond participants

**Evidence:** `MemberRequestController`, `AdminRequestController`, `DocumentRequests` service

### 13.10 Folders

**What exists:**
- Create, view (tree), edit, move, archive, restore, delete (empty only)
- Pin/unpin
- Grant/revoke cross-committee access
- Download folder contents
- Info modal
- Sibling uniqueness (DB-enforced)

**What's missing:**
- No nested folder limit indicator
- No folder size/count display
- No folder sharing beyond grants
- No folder restore for members (archived personal folders cannot be restored by members — client decision pending)

**Evidence:** `FolderController`, `FolderService`, `FolderPolicy`

### 13.11 Guest Requests

**What exists:**
- Public submission via committee-specific form
- Admin/member review queue
- Status transitions (pending_review → pending_approval → approved → delivered → receipt_confirmed)
- Email confirmation
- File delivery (tokened, time-limited)
- Revoke grant
- Recover (admin)
- Receipt confirmation (guest)

**What's missing:**
- No guest-visible status tracking page
- No resubmission for declined guest requests
- No bulk processing
- No guest-facing FAQ
- No tracking number lookup for guests
- Terminology inconsistency (guest vs. legacy vs. CADS)

**Evidence:** `GuestRequestController`, `GuestDelivery`, `GuestRequests` service

### 13.12 Workflow Authority Configuration

**What exists:**
- Admin page to configure per-committee per-stage authorities (reviewer, approver)
- Active/inactive toggle
- Audit of authority changes

**What's missing:**
- No bulk authority management
- No "who is currently eligible" preview
- No authority expiration

**Evidence:** `CommitteeWorkflowAuthorityController`, `CommitteeWorkflowAuthorities` service

### 13.13 Activity History / Audit

**What exists:**
- `DocumentActivity` for document actions
- `CommitteeRequestActivity` for committee request actions
- `FolderActivity` for folder actions
- `GuestRequestActivity` for guest request actions
- `SecurityAuditEvent` for security-sensitive operations
- `CommitteeWorkflowAuthorityEvent` for authority changes

**What's missing:**
- No unified audit log view
- No audit export
- No "view all activity for this entity" in one place
- No retention policy enforcement

**Evidence:** Various `*Activity` models, `SecurityAudit` service

### 13.14 Notifications

**What exists:**
- Bell icon with unread count
- Read individual notification
- Read all
- Notification privacy (only show relevant notifications)

**What's missing:**
- No notification preferences
- No email notification digests
- No notification grouping
- No "clear all" beyond mark-as-read

**Evidence:** `NotificationController`, `NotificationBellTest`, `NotificationPrivacyTest`

### 13.15 Reports / Exports

**What exists:**
- Admin can export documents (`/admin/documents/export`)
- Analytics page with charts
- Workload bars

**What's missing:**
- No committee request export
- No guest request export
- No audit log export
- No PDF reports
- No scheduled reports

**Evidence:** `AdminDocumentController::export`, `AdminAnalyticsController`

---

## 14. Cross-Cutting Concerns

### 14.1 Terminology

The system has inconsistent domain language:

| Term | Used for | Should be |
|------|----------|-----------|
| "Guest request" | Public request via form | Pick ONE: "Guest Request" or "Legacy Request" or "CADS Request" |
| "Legacy request" | Same as guest request | Confusing — "Legacy" implies deprecated |
| "CADS" | Guest request for tracking | Domain-specific, should be documented |
| "Document request" | Access request | OK |
| "Committee request" | Internal committee workflow | OK |
| "Member" | User with committee assignment | OK |
| "Project Head" | Reviewer role | OK |
| "Facilitating Officer" | Approver role | OK |
| "Secretariat" | Admin with remarks access | Unclear who this is |

**Recommendation:** Pick ONE term for public requests (suggest "Guest Request" — it's the most descriptive and used in routes/controllers). Update sidebar, page titles, empty states, help text consistently.

### 14.2 Responsive Design

**Source-confirmed good:**
- Mobile bottom sheet pattern for modals
- Filter card becomes bottom sheet below 768px
- Tables become stacked lists below 640px
- Touch targets ≥44px in some components

**Source-confirmed bad:**
- Long forms in modals (member create, upload, request create) — poor mobile UX
- No tablet-specific breakpoints (768px, 1024px)
- No real-device testing evidence
- Documents V2 workspace has no mobile navigation

**Recommendation:** Audit all long forms for mobile-first design. Consider converting modals to pages for better mobile experience.

### 14.3 Accessibility

**Source-confirmed good:**
- Focus-visible outlines
- Reduced-motion honored
- `role="alert"` for errors
- Labels on inputs
- Modal focus management

**Source-confirmed bad:**
- No skip-to-content link
- No automated contrast test
- No keyboard trap escape test
- No screen reader announcement test for dynamic content
- No WCAG 2.1 compliance claim

**Recommendation:** Perform a proper WCAG 2.1 AA audit with real AT. Add skip-to-content link. Add automated contrast tests.

### 14.4 Performance

**Source-confirmed:**
- Throttles on sensitive routes
- Lazy loading for dashboard sections (`x-ui.lazy-section`)
- Pagination on lists
- Database indexes on key fields (folder sibling key, document committee key)

**Source-confirmed bad:**
- No caching layer visible (Redis/Memcached)
- No query optimization audit
- No image optimization for uploaded photos
- No asset minification strategy visible in repo

**Recommendation:** Add Redis caching for dashboard metrics. Add image optimization. Add query performance audit.

### 14.5 Security

**Source-confirmed good:**
- Committee scoping enforced
- Direct share is admin-only
- Guest delivery is tokened and time-limited
- Audit trail for security-sensitive ops
- CSRF on all POST
- Rate limiting on sensitive routes

**Source-confirmed bad:**
- No rate limit on profile updates
- No session fixation test
- No audit log for document downloads
- No "view" audit for sensitive documents

**Recommendation:** Add rate limit on profile updates. Add session fixation test. Add document download audit.

---

## 15. Overall Assessment

### 15.1 What the System Does Well

1. **Solid authorization model** — committee scoping is enforced at policy level, not just UI. Members cannot see other committees' documents or requests.
2. **Complete committee workflow** — Project Head → Committee Member → Facilitating Officer is implemented with proper state machine, audit trail, and permission gates.
3. **Guest request system** — public submission, email confirmation, delivery tracking, receipt confirmation is a complete flow.
4. **Document versioning** — approved versions are immutable, revisions create new versions, shares reference specific versions.
5. **Folder organization** — virtual folders with DB-enforced sibling uniqueness, grants, and audit.
6. **Audit trail** — multiple activity models provide comprehensive logging.
7. **Mobile-friendly modals** — bottom sheet pattern, focus management, ESC dismissal.
8. **Throttling** — sensitive routes are rate-limited.

### 15.2 What Needs Improvement

1. **Terminology** — "Guest" vs "Legacy" vs "CADS" is confusing. Pick one and standardize.
2. **Modal → Page conversion** — long forms should be pages, not modals. Member create, upload, request create are too complex for modals.
3. **Missing operations** — no "edit draft", no "resubmit", no "clone", no bulk operations, no print/export for some entities.
4. **Navigation gaps** — no breadcrumbs, no back button on modals, dead-end "recent"/"starred"/"trash" links.
5. **Accessibility** — no skip-to-content, no automated contrast tests, no WCAG compliance.
6. **Mobile UX** — long forms in modals are poor on mobile. Need dedicated mobile flows.
7. **Terminology in code** — `GuestRequest` model vs `Legacy` labels vs `CADS` in help text.
8. **Test coverage** — no E2E tests for long forms, no mobile-specific tests, no accessibility tests.

### 15.3 Is the System Ready for Workflow Redesign?

**Yes, with caveats.**

The backend is solid. The authorization model is comprehensive. The workflow state machine is well-implemented. The audit trail is in place. This provides a strong foundation for redesign.

However, the redesign should:
1. **Fix terminology first** — this is low-effort, high-impact.
2. **Convert long-form modals to pages** — this is the biggest UX improvement.
3. **Add missing operations** — edit draft, resubmit, clone, bulk operations.
4. **Fix navigation gaps** — breadcrumbs, back buttons, working "recent"/"starred"/"trash".
5. **Add mobile-specific flows** — long forms on mobile are currently poor.
6. **Add accessibility compliance** — WCAG 2.1 AA at minimum.

### 15.4 Risk Assessment for Redesign

| Area | Risk | Mitigation |
|------|------|------------|
| Authorization changes | High — could break committee isolation | Keep all existing policies, add new ones only |
| Modal → Page conversion | Medium — requires form refactoring | Test thoroughly, keep modal as fallback |
| Terminology cleanup | Low — mostly copy changes | Search-and-replace with care, update tests |
| Navigation changes | Low — additive | Keep old routes, add new ones |
| Mobile flows | Medium — requires new components | Test on real devices |
| Accessibility | Low — additive | Add ARIA, focus management, skip links |

---

## 16. Recommended Next Steps (Before Workflow Redesign)

1. **Approve terminology decision** — pick ONE term for public requests (Guest Request recommended).
2. **Approve modal → page conversion scope** — which modals become pages?
3. **Approve missing operations scope** — which operations are in scope for redesign?
4. **Approve mobile-first vs desktop-first priority** — which breakpoint matters most?
5. **Approve accessibility target** — WCAG 2.1 AA? AAA?
6. **Commission a proper WCAG audit** — with real AT, not just source inspection.
7. **Add E2E tests for long forms** — member create, upload, request create.
8. **Add mobile-specific E2E tests** — real device or Playwright mobile emulation.
9. **Add document download audit** — for security compliance.
10. **Add rate limit on profile updates** — for security compliance.

---

## 17. Evidence Gaps

The following areas could NOT be verified by source inspection alone:

| Area | Gap | Required Verification |
|------|-----|----------------------|
| WCAG 2.1 AA compliance | No automated contrast tests, no AT testing | Live AT audit (NVDA, VoiceOver, JAWS) |
| Real mobile rendering | No device tests | Playwright mobile emulation or real device |
| Tablet rendering | No 768px/1024px tests | Browser tests at those breakpoints |
| Session fixation | No test | Live security audit |
| Document download audit | No audit log | Verify `DocumentActivity` logs downloads |
| Google OAuth failure paths | No test | Live OAuth failure simulation |
| Concurrency edge cases | `Phase3BConcurrencyTest` exists but not run | Run with live DB |
| Batch D protected actions | `BatchDProtectedActionsTest.php` is unarmed | Requires owner approval to arm |
| H5 UAT | 18/18 browser groups passed historically | Historical evidence only, not current |

---

## 18. Conclusion

The CHS SC · UIM application is a **substantial, well-structured system** with a **complete committee workflow** and **solid authorization model**. It is not a prototype — it is a partial product.

The backend is strong. The policies are comprehensive. The audit trail is in place. The workflow state machine is well-implemented.

However, the **UX architecture needs significant improvement** before deployment:

1. **Terminology must be unified** — "Guest" vs "Legacy" vs "CADS" is confusing.
2. **Long forms must become pages** — modals are poor for complex forms on mobile.
3. **Missing operations must be added** — edit draft, resubmit, clone, bulk operations.
4. **Navigation gaps must be fixed** — breadcrumbs, back buttons, working "recent"/"starred"/"trash".
5. **Accessibility must be addressed** — WCAG 2.1 AA at minimum.
6. **Mobile UX must be improved** — long forms in modals are poor on mobile.
7. **Test coverage must expand** — E2E tests for long forms, mobile-specific tests, accessibility tests.

**The system is ready for a structured UX overhaul. The backend is solid. The frontend needs work. The workflow is complete. The UX is incomplete.**

---

*End of audit report.*
*Prepared by: Independent third-party reviewer*
*Date: 22 November 2026*
*Classification: Source-only read-only audit. No live testing performed. Production status: NO-GO.*