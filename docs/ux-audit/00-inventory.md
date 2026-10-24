# UI/UX Audit Inventory

Audit date: 2026-10-18  
Branch: `ux-audit/2026-10-18`

## Coverage and environment

- `php artisan route:list --except-vendor` was run. It reports 112 registered application routes, including one API import endpoint.
- `resources/views` contained 93 Blade files when enumerated. Page/layout/component/error/email views are enumerated below; fragments are grouped under their owning surface. The active worktree later gained UserGuide files; inventory reflects that view.
- Baseline PHP and Pint checks were attempted before any audit edits. Both fail on pre-existing worktree issues; see `01-findings.md` and `03-test-report.md`.
- No browser journey was executed during this inventory. Existing automated browser coverage and the expected UAT personas are recorded below; coverage is not represented as a full route-by-route pass.

## Route inventory by surface

Route names, HTTP methods, controllers and route middleware are defined in `routes/web.php`; authorization inside member/admin groups is additionally policy/authority-scoped. The following table groups every registered route by route family. Variable routes represent the listed path pattern, not a single record.

### Public and guest

| Method | Path | Route name | Purpose |
|---|---|---|---|
| GET | `/` | `home` | Published CMS landing page |
| POST | `/contact` | `contact.store` | Contact submission; throttled |
| GET | `/request/{committee}` | `guest-forms.redirect` | Published public form link/unavailable state |
| POST | `/api/integrations/google-forms/import` | `guest-forms.import` | Signed integration import; API surface |
| GET | `/guest-delivery/{grant}` | `guest-delivery.download` | Capability-checked guest download |
| GET | `/guest-receipt/{guestRequest}` | `guest-receipt.show` | Signed receipt confirmation page; non-mutating |
| POST | `/guest-receipt/{guestRequest}` | `guest-receipt.store` | Signed, CSRF-protected, single-use receipt |

### Authentication

| Method | Path | Route name | Purpose |
|---|---|---|---|
| GET | `/login` | `login` | Login page |
| POST | `/login` | `login.store` | Local/demo credentials login; throttled |
| POST | `/demo-login` | `demo.login` | Environment-gated demo login; throttled |
| GET/POST | `/member/login` | unnamed redirect | Legacy login URL redirects to `/login` |
| GET/POST | `/admin/login` | unnamed redirect | Legacy login URL redirects to `/login` |
| GET | `/auth/google/redirect` | `google.redirect` | Google OAuth start; throttled |
| GET | `/auth/google/callback` | `google.callback` | Google OAuth callback; throttled |
| POST | `/member/logout` | `member.logout` | Authenticated logout |
| POST | `/admin/logout` | `admin.logout` | Authenticated logout |

### Authenticated shared/system

| Method | Path | Route name | Purpose |
|---|---|---|---|
| GET | `/user-guide` | `user-guide.show` | Authenticated user guide (route was present in the active worktree during audit) |
| GET | `/member/guest-requests` | `guest-requests.index` | Committee guest request queue/oversight, further policy-scoped |
| POST | `/member/guest-requests/{guestRequest}/transition` | `guest-requests.transition` | Guest request workflow transition |
| GET | `/member/guest-requests/{guestRequest}/attachments/{attachment}` | `guest-requests.attachment` | Authorized private attachment stream |
| POST | `/member/guest-requests/{guestRequest}/confirm-email` | `guest-requests.confirm-email` | Eligibility confirmation |
| POST | `/member/guest-requests/{guestRequest}/deliver` | `guest-requests.deliver` | Guest document delivery |
| POST | `/member/guest-requests/{guestRequest}/grants/{grant}/revoke` | `guest-requests.revoke` | Revoke guest delivery |
| POST | `/member/guest-requests/{guestRequest}/receipt-invitation` | `guest-requests.invite-receipt` | Invite guest acknowledgement |
| POST | `/member/guest-requests/{guestRequest}/recover` | `guest-requests.recover` | Authorized recovery/retry |
| GET | `/admin/council-roster` | `council-roster.index` | Sensitive admin roster management |
| POST | `/admin/council-roster` | `council-roster.store` | Roster mutation |
| POST | `/notifications/read-all` | `notifications.read-all` | Mark all notifications read |
| POST | `/notifications/{id}/read` | `notifications.read` | Mark notification read |

### Member routes

All routes in this section use `auth`, `role:member`, and `active.session`, except committee-request routes use `auth` and `active.session` with policy checks determining the eligible role/action.

| Method | Path | Route name | Purpose |
|---|---|---|---|
| GET | `/member/dashboard` | `member.dashboard` | Member dashboard |
| POST | `/member/committee-context` | `member.committee-context.update` | Change active committee context |
| GET | `/member/profile` | `member.profile` | Profile |
| PUT | `/member/profile` | `member.profile.update` | Update profile |
| POST | `/member/profile/photo` | `member.profile.photo.update` | Update profile image |
| DELETE | `/member/profile/photo` | `member.profile.photo.destroy` | Remove profile image |
| PUT | `/member/profile/password` | `member.profile.password.update` | Update password |
| GET | `/member/documents` | `member.documents` | Owned/shared document lists |
| POST | `/member/documents` | `member.documents.store` | Upload; throttled |
| GET | `/member/documents/{document}/download` | `member.documents.download` | Policy-checked document stream; throttled |
| PUT | `/member/documents/{document}` | `member.documents.update` | Update document metadata |
| DELETE | `/member/documents/{document}` | `member.documents.destroy` | Delete owned document |
| POST | `/member/documents/{document}/transitions` | `member.documents.transitions` | Lifecycle transition; throttled |
| GET | `/member/requests` | `member.requests` | Access requests/offers |
| POST | `/member/requests` | `member.requests.store` | Create access request; throttled |
| POST | `/member/documents/{document}/offers` | `member.offers.store` | Offer document; throttled |
| POST | `/member/requests/{docRequest}/decide` | `member.requests.decide` | Decide request/offer |
| POST | `/member/requests/{docRequest}/cancel` | `member.requests.cancel` | Cancel request |
| POST | `/member/requests/{docRequest}/acknowledge` | `member.requests.acknowledge` | Acknowledge access grant; throttled |
| POST | `/member/requests/{docRequest}/grants/{share}` | `member.requests.grants` | Manage grant; throttled |
| POST | `/member/requests/{docRequest}/comments` | `member.requests.comments` | Add request comment; throttled |
| GET | `/member/committee-requests` | `member.committee-requests` | Committee requests list |
| GET | `/member/committee-requests/{committee}/create` | `member.committee-requests.create` | Create form |
| POST | `/member/committee-requests/{committee}` | `member.committee-requests.store` | Submit; throttled |
| POST | `/member/committee-requests/{committeeRequest}/claim` | `member.committee-requests.claim` | Claim review |
| POST | `/member/committee-requests/{committeeRequest}/review/complete` | `member.committee-requests.review.complete` | Complete review |
| POST | `/member/committee-requests/{committeeRequest}/decide` | `member.committee-requests.decide` | Decision |
| PUT | `/member/committee-requests/{committeeRequest}/assignment` | `member.committee-requests.assignment.update` | Reassign |
| PUT | `/member/committee-requests/{committeeRequest}/deadline` | `member.committee-requests.deadline.update` | Set deadline |
| POST | `/member/committee-requests/{committeeRequest}/comments` | `member.committee-requests.comments.store` | Comment |
| POST | `/member/committee-requests/{committeeRequest}/complete` | `member.committee-requests.complete` | Complete request |
| POST | `/member/committee-requests/{committeeRequest}/fulfillment` | `member.committee-requests.fulfillment` | Link fulfillment; throttled |
| GET | `/member/committee-requests/{committeeRequest}/attachment` | `member.committee-requests.attachment` | Authorized attachment stream |
| GET | `/member/committee-requests/{committeeRequest}/attachments/{attachment}` | `member.committee-requests.attachments.show` | Authorized attachment stream |
| PUT | `/member/committee-requests/{committeeRequest}/remarks` | `member.committee-requests.remarks.update` | Update remarks |

### Administrator routes

Routes use `auth`, `role:admin`, and `active.session`; policies and administrator scopes further constrain access.

| Method | Path | Route name | Purpose |
|---|---|---|---|
| GET | `/admin/dashboard` | `admin.dashboard` | Admin dashboard |
| GET | `/admin/analytics` | `admin.analytics` | Analytics |
| GET/PUT | `/admin/content` | `admin.content`, `admin.content.update` | CMS edit/save |
| GET | `/admin/committees` | `admin.committees` | Committee list |
| GET/PUT | `/admin/committees/{id}` | `admin.committees.edit`, `admin.committees.update` | Committee edit/save |
| POST/DELETE | `/admin/images` | `admin.images.store`, `admin.images.destroy` | CMS image upload/delete |
| GET | `/admin/preview` | `admin.preview` | Preview draft content |
| POST | `/admin/publish` | `admin.publish` | Publish/unpublish content |
| GET/POST | `/admin/members` | `admin.members`, `admin.members.store` | List/create members |
| GET | `/admin/members/create` | `admin.members.create` | New member form |
| GET/PUT/DELETE | `/admin/members/{member}/edit` or `/admin/members/{member}` | `admin.members.edit`, `admin.members.update`, `admin.members.destroy` | Edit/update/delete member |
| GET/PUT | `/admin/administrators`, `/admin/administrators/{administrator}/scope` | `admin.administrators`, `admin.administrators.scope.update` | Administrator scope management |
| GET/PUT | `/admin/committee-workflow-authorities` | `admin.committee-workflow-authorities`, `admin.committee-workflow-authorities.update` | Configure workflow authorities |
| GET/POST | `/admin/documents` | `admin.documents`, `admin.documents.store` | Document listing/upload |
| GET | `/admin/documents/{document}/download` | `admin.documents.download` | Policy-checked stream; throttled |
| PUT/DELETE | `/admin/documents/{document}` | `admin.documents.update`, `admin.documents.destroy` | Edit/delete |
| POST | `/admin/documents/{document}/transitions` | `admin.documents.transitions` | Lifecycle transition; throttled |
| POST | `/admin/documents/{document}/shares` | `admin.documents.shares.store` | Share approved document |
| DELETE | `/admin/documents/{document}/shares/{committee}` | `admin.documents.shares.destroy` | Revoke committee share |
| DELETE | `/admin/documents/{document}/shares/user/{user}` | `admin.documents.shares.user.destroy` | Revoke direct share |
| POST | `/admin/documents/{document}/shares/{committee}/extend` | `admin.documents.shares.extend` | Extend share |
| GET | `/admin/requests` | `admin.requests` | Access request queue |
| POST | `/admin/requests/{docRequest}/decide` | `admin.requests.decide` | Decide request |
| POST | `/admin/requests/{docRequest}/cancel` | `admin.requests.cancel` | Cancel request |
| POST | `/admin/requests/{docRequest}/recover` | `admin.requests.recover` | Recover request; throttled |
| GET | `/admin/committee-requests` | `admin.committee-requests` | Committee request oversight |
| POST | `/admin/committee-requests/{committeeRequest}/claim` | `admin.committee-requests.claim` | Claim review |
| POST | `/admin/committee-requests/{committeeRequest}/review/complete` | `admin.committee-requests.review.complete` | Complete review |
| POST | `/admin/committee-requests/{committeeRequest}/decide` | `admin.committee-requests.decide` | Decide request |
| POST | `/admin/committee-requests/{committeeRequest}/override` | `admin.committee-requests.override` | Authorized override |
| PUT | `/admin/committee-requests/{committeeRequest}/approval-assignee` | `admin.committee-requests.approval-assignee.update` | Reassign approval |
| PUT | `/admin/committee-requests/{committeeRequest}/assignment` | `admin.committee-requests.assignment.update` | Reassign request |
| PUT | `/admin/committee-requests/{committeeRequest}/deadline` | `admin.committee-requests.deadline.update` | Set deadline |
| POST | `/admin/committee-requests/{committeeRequest}/comments` | `admin.committee-requests.comments.store` | Comment |
| POST | `/admin/committee-requests/{committeeRequest}/complete` | `admin.committee-requests.complete` | Complete request |
| GET | `/admin/committee-requests/{committeeRequest}/attachment` | `admin.committee-requests.attachment` | Authorized attachment stream |
| GET | `/admin/committee-requests/{committeeRequest}/attachments/{attachment}` | `admin.committee-requests.attachments.show` | Authorized attachment stream |
| PUT | `/admin/committee-requests/{committeeRequest}/remarks` | `admin.committee-requests.remarks.update` | Update remarks |

## View inventory

The 93 Blade templates enumerated at the initial view-tree scan are organized by rendering surface. The primary route/view mapping is explicit; partials and components are pulled in by those page templates or shared layouts. Concurrent User Guide work later added `user-guide/show.blade.php`.

| View group | Blade templates | Routes/surfaces |
|---|---|---|
| Public | `uim-alternative.blade.php` | `/` |
| Auth | `auth/login.blade.php` | `/login` and OAuth/local login responses |
| Member pages | `member/dashboard`, `member/documents`, `member/requests`, `member/committee-requests`, `member/committee-request-form`, `member/profile` | `member.*` GET routes |
| Admin pages | `admin/dashboard`, `analytics`, `content`, `committees`, `committee-edit`, `members`, `administrators`, `committee-workflow-authorities`, `documents`, `requests`, `committee-requests` | `admin.*` GET routes |
| Guest workflow | `guest-forms/receipt`, `guest-forms/unavailable`, `guest-requests/index`, `oversight`, `roster` | signed guest receipt, public request redirect, guest queue/oversight routes |
| Shared list/detail fragments | `documents/{_card,_results,_detail-modal,_upload-modal}`, `requests/{_card,_results,_detail-modal}`, `committee-requests/{_actions,_card,_details,_files,_results}`, `guest-requests/{_card,_details,_results}` | included by their owning member/admin pages and/or fragment responses |
| Shared components | `components/*.blade.php` and `components/ui/*.blade.php` | portal shells, feedback, modal, nav, page and primitive components |
| Layouts | `layouts/{base,member,admin}.blade.php` | all public/auth/member/admin page renders as applicable |
| Errors | `errors/{layout,401,403,404,419,429,500,503}.blade.php` | framework exception responses |
| Emails | `emails/{committee-request-decision,contact-message,guest-acknowledgement,guest-delivery,guest-status,guest-tracking-number-assigned}.blade.php` | queued mail rendering, not browser routes |
| User guide | `user-guide/show.blade.php` | authenticated `/user-guide` (present in current worktree; its route/controller files were untracked before audit) |

## Personas and test states

| Persona/state | Applicable surfaces and key checks |
|---|---|
| Anonymous visitor | Landing, login visibility, contact, public form redirect, public errors; published content only |
| Guest requester | Signed receipt GET/POST, expiry/tampering, single-use replay; delivery link behavior; no identity or internal-data leak |
| Unassigned member | Login, dashboard assignment guidance, profile, no documents/actions outside allowed scope |
| Assigned committee member | Dashboard, profile, owned/shared documents, uploads, lifecycle, access requests, committee requests |
| Project Head | Eligible committee request review and guest request review actions only when currently configured |
| Facilitating Officer | Second-step approval and permitted fulfillment actions only when configured |
| Secretariat | CADS tracking assignment/receipt invitation constraints and no implicit document access |
| Administrator / Executive admin | Scope-dependent admin pages, document approvals/shares, CMS, people, authorities; executive guest oversight remains allowlisted |
| Non-allowed Google domain user | OAuth callback denial and safe user-facing error; no account creation/role escalation |

Document states to cover: `draft`, `pending_review`, `pending_approval`, `approved`, `revision_required`, `rejected`. These are workflow states, not a full persona matrix; legal transitions and action gating remain governed by existing tests/policies.

## Forms and mutating actions

- Authentication: local/demo login, Google redirect/callback, logout.
- Profile: profile update, photo upload/removal, password update.
- Documents: upload, edit, submit/review/approve/reject/request revision, download, delete; admin share/grant, extend, revoke; member access request/offer/decision/cancel/acknowledge/comment/manage grant.
- Committee requests: create/submit, claim, review complete, approve/decide, assign/reassign, deadline, comment, complete, remarks, attachment/fulfillment links, authorized override.
- CMS/people/admin: content save, preview, publish/unpublish, CMS image upload/delete, committee edits, member create/edit/delete, admin scope and workflow authority changes, council roster management.
- Guest: signed form import, review transitions, eligibility/email confirmation, tracking assignment, delivery, revocation, receipt invitation, recovery/retry, signed receipt acknowledgement.
- Notifications: read one/read all.

## Async/background work and user feedback points

- Queued database notifications and queued mail (contact, guest delivery/status/receipt and committee decisions) can be pending/failing; UI should distinguish queued/sent/failed/acknowledged facts without claiming completion prematurely.
- `SendGuestDelivery` and scheduled share/guest expiry tasks run outside the request; operational status is reflected in delivery attempts, grant state, request history, and notifications.
- Upload UI uses XMLHttpRequest progress and inline validation; page navigation/form loading and offline errors are handled globally by `public/js/ui.js`.
- Existing `docs/FRONTEND-CONVENTIONS.md`, `docs/QA_ACCESSIBILITY.md`, and browser scripts document representative automated UI checks.

## Existing automated browser coverage (not run in this audit)

Available scripts under `tests/browser/`: `accessibility-responsive.mjs`, `committee-request-details.mjs`, `committee-requests.mjs`, `contact-flow.mjs`, `document-workflow.mjs`, `fulfillment-ui.mjs`, `google-forms-local-smoke.mjs`, `google-forms-script.test.mjs`, `guest-requests.mjs`, `layout-audit.mjs`, `leadership-cards.mjs`, `loading-errors.mjs`, `navigation-behavior.mjs`, `portal-nav-smoke.mjs`, `responsive-layout.mjs`, `sidebar-breakpoint.mjs`, `system-wide-ui-review.mjs`, and `uat-roles.mjs`. Shared Playwright boot can migrate-fresh; use only the explicitly isolated database documented in `docs/agents/qa-and-commands.md`. UAT wrapper is the safe route for fictional accounts where applicable.
