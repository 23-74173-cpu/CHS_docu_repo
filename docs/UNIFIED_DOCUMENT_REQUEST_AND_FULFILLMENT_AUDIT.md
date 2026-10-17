# Unified Document Request & Fulfillment Audit

> Status: **audit only.** No application code, migration, policy, route, or
> asset was changed to produce this report.
> Author: senior Laravel architect / security auditor / UI-UX review.
> Date: 2026-10-17.
> Supersedes and reconciles `docs/DOCUMENT_SHARING_AND_FULFILLMENT_AUDIT.md`
> (this session's earlier internal-only audit) and the chat-only
> "Guest Document Fulfillment Audit".
> Method: read-only inspection of routes, controllers, services, policies,
> models, enums, migrations, Blade views, notifications, commands, config, and
> feature tests. Every claim is tied to a file path or a grep-verified symbol.
> Items that could not be confirmed from source are labeled `TODO: verify`.

---

## 1. Executive summary and verified findings

The application has a **security-first foundation** for both internal
cross-committee sharing and external guest delivery. The two systems are, and
should remain, **separate**. The gaps are almost entirely **lifecycle and
operational**, not foundational.

### 1.1 What is verified as already correct

- **Internal sharing is grant-based and narrow.** Members never push documents
  directly. They *request* access or *offer* a document; direct committee push
  is admin-only (`DocumentPolicy::share` requires `canBypassCommitteeScope()`,
  `app/Policies/DocumentPolicy.php`). Every grant is a `DocumentShare` row with
  `source` ∈ `admin|committee_request|committee_offer`, an `expires_at`, a
  `request_id`, and a duplicate guard
  (`app/Models/DocumentShare.php`, `app/Services/DocumentRequests.php`).
- **Approvals are transactional and defensive.** `DocumentRequests::approve`
  and `acceptOffer` lock the request and document rows, re-check pending state,
  ownership, `approved` status, and the `restricted` flag, and tolerate
  duplicates (`app/Services/DocumentRequests.php:104-236`).
- **Restricted documents never move through request/offer approval** — not even
  as an admin override (`DocumentRequests.php:118-126`, `:196-197`). This is a
  strength; it must be preserved.
- **Fail-closed scoping.** Null/unknown committee keys see nothing
  (`Document::scopeVisibleTo`, `DocumentRequest::scopeVisibleTo`,
  `GuestRequest::scopeVisibleTo`).
- **Guest delivery is a proper out-of-band pipeline.** Random 32-byte token
  (only its SHA-256 hash is stored), temporary signed URL, per-grant
  expiry (default 1440 minutes), download limit (default 3), and a download
  controller that re-validates signature + hash + revocation + expiry + count +
  eligibility + document state on every hit
  (`app/Services/GuestDeliveries.php`, `app/Jobs/SendGuestDelivery.php`,
  `app/Http/Controllers/GuestDownloadController.php`).
- **Guest import is signed and replay-guarded.** HMAC receipt with a unique
  `signature_hash`, plus a DB unique `(form_id, google_response_id)` guard
  (`app/Services/GuestImports.php`, migration
  `2026_10_15_103641_create_guest_request_tables.php`).
- **Both card UIs already use the Documents design system** after this
  session's redesign (`resources/views/guest-requests/_card.blade.php`,
  `resources/views/requests/_card.blade.php`).

### 1.2 The real gaps (verified)

1. **No completion state on `DocumentRequest`.** Statuses are only
   `pending|approved|declined|cancelled` (`app/Models/DocumentRequest.php:16-33`).
   A board cannot tell "approved but nothing received" from "done".
2. **No upload-and-fulfill.** `approve()` aborts unless the picked docs are
   already `Approved` (`DocumentRequests.php:125`), and `ownDocs` lists only
   approved files (`app/Http/Controllers/Member/RequestController.php`). A
   reviewer with no approved file must leave the request, run the whole
   document workflow, and return.
3. **No requester acknowledgement.** Nothing lets the requester confirm
   receipt, so `approved` never becomes `fulfilled`.
4. **Only admins can revoke/extend a share.**
   `DocumentPolicy::revoke` = `canBypassCommitteeScope()` only. The committee
   that granted access via a request cannot manage its own grant.
5. **Executive admins are nearly blind.** They see only documents they uploaded
   or were directly user-shared, and only requests they created/decided
   (`DocumentRequest::scopeVisibleTo`, `DocumentRequestPolicy::view`). They have
   **no** guest-request visibility at all (`GuestRequestPolicy::viewAny`).
6. **Two disconnected "request" systems.** `DocumentRequest` (access) and
   `CommitteeRequest` (funds/assistance/tracking) are separate tables/services
   with no link, despite overlapping intent. `CommitteeRequest` already has the
   richer lifecycle (`due_at`, `completed_at`, `resolution_notes`, admin
   `override`, approval reassignment) that `DocumentRequest` lacks.
7. **Guest requests have no `delivered`/`fulfilled`/`closed` state.** An
   `approved` guest request that has been emailed, downloaded, or never
   downloaded all look identical. CADS has *no* delivery and *no* completion —
   only a one-time tracking-number assignment.
8. **Notifications are database-only** (`via()` returns `['database']` on every
   notification class). Stalled work is only found by opening the bell.
9. **Guest governance gaps:** no member-facing grant revocation (only the
   retry path sets `revoked_at`), no expiry/cleanup command for
   `guest_delivery_grants`, no failure notification (only an activity row), and
   no admin override/reassign for a stalled guest workflow.

### 1.3 Top recommendation

Extend the **existing** lifecycles; do not build a subsystem. Add a completion
+ acknowledgement state to `DocumentRequest`, add an upload-and-fulfill path
that reuses `DocumentWorkflow`, mirror the `CommitteeRequest` operational
controls, and add an explicit delivery/fulfilled stage to `GuestRequest`. Give
executives a **read-only oversight** view. Keep the two systems separate.

### 1.4 Corrections to the earlier internal audit

- **Expiry reminders are not fully "silent" to the requester.** For a
  request-sourced share the grant's `committee_key` is the *requester*
  (`approve()` passes `$request->from_committee_key`), so
  `ExpireShares`'s `notifyCommittee($share->committee_key, …)` already reminds
  the requester committee. The real gaps are: (a) the *owning* committee is not
  reminded, and (b) there is **no explicit "lapsed/expired" notification** —
  only a `DocumentActivity::EXPIRED` row. The earlier "silent expiry"
  phrasing is hereby corrected.
- The "Admin Send all-or-nothing" finding is **confirmed and precise**: in
  `shareToCommittees` the loop grants non-duplicates, then throws when
  `$skipped !== []` (`DocumentRequests.php:341-344`) — the throw aborts the
  whole transaction, so **nothing** is granted. `shareToUsers` has the same
  shape (`:378-380`).

---

## 2. Complete role-based permissions matrix

Role helpers are on `app/Models/User.php`: `isAdmin`, `isSuperAdmin`
(admin + `admin_role = adviser`), `isLegacyAdmin` (admin + `admin_role = null`),
`isExecutiveAdmin` (admin + `admin_role = executive`),
`canManageSensitiveAdministration` (super or legacy),
`canBypassCommitteeScope` (= `canManageSensitiveAdministration`), `isMember`,
`committeeKeys()` (active assignments, union), `belongsToCommittee`,
`isSecretariat`. Higher Executives are `admin_role = executive` with positions
President / VP-Internal / VP-External.

| Capability | Adviser (super) | Legacy admin | Executive (Pres/VP) | Committee member | Multi-committee member | Unassigned member | Guest |
| --- | --- | --- | --- | --- | --- | --- | --- |
| See own-committee documents | all | all | no | yes | yes (each) | **no** | n/a |
| See other-committee documents | all | all | only direct user share | only active share | only active share | no | only delivered |
| See `restricted` documents | yes | yes | only if direct user share | only via Admin Send | only via Admin Send | no | no |
| Upload a document | any committee | any committee | **no** (`DocumentPolicy::upload`) | own committee only | own committees | no | no |
| Review / approve documents | yes (override) | yes (override) | no | eligible reviewer/approver for own committee | per committee | no | no |
| File an access request | yes | yes | **no** (not a member) | yes | yes | no | via Forms only |
| Offer a document | n/a | n/a | n/a | yes (own approved, non-restricted) | yes (per committee) | no | n/a |
| Decide a request | yes (override) | yes (override) | no (only own rows, read) | yes if in **target** committee, not creator | yes if target ∈ committees | no | n/a |
| Admin Send (push share) | yes | yes | **no** | no | no | no | n/a |
| Revoke / extend a share | yes | yes | no | **no** | no | no | n/a |
| See the full request board | yes | yes | **no** (only own rows) | scoped | scoped | no | n/a |
| Guest: view queue | yes | yes | **no** | yes, own committee | yes, own committees | no | n/a |
| Guest: claim/forward/approve | yes | yes | no | eligible reviewer/approver | per committee | no | n/a |
| Guest: confirm email | yes | yes | no | eligible reviewer/approver | per committee | no | n/a |
| Guest: deliver document | yes | yes | no | approved + assigned approver | per committee | no | n/a |
| Guest: assign tracking no. | yes | yes | no | **CADS secretariat only** | CADS secretariat | no | n/a |
| Download a delivered doc | yes | yes | no | n/a | n/a | n/a | via signed link |

Sources: `app/Policies/DocumentPolicy.php`, `DocumentRequestPolicy.php`,
`GuestRequestPolicy.php`, `CommitteeRequestPolicy.php`,
`app/Models/User.php`, `app/Models/Document.php::scopeVisibleTo`,
`app/Models/DocumentRequest.php::scopeVisibleTo`,
`app/Models/GuestRequest.php::scopeVisibleTo`.

**Product decisions already recorded for this workstream:**

- Executive admins get **read-only oversight** of cross-committee requests and
  active shares (no share/revoke/decide).
- `approved` is **not** done — the **requester acknowledges receipt** to move a
  request to `fulfilled`.
- Upload-and-fulfill keeps the **full document workflow**; the new document
  reaching `approved` **auto-advances the request to delivered** (access
  granted) — **not** to fulfilled (see §6).

---

## 3. Existing vs missing functionality

### 3.1 Existing (verified)

| Capability | Where |
| --- | --- |
| File access request (structured type + free text) | `DocumentRequests::createRequest`, `StoreAccessRequest` |
| Offer own approved doc | `DocumentRequests::createOffer`, `StoreOfferRequest`, `DocumentPolicy::offer` |
| Approve request with picked documents | `DocumentRequests::approve` |
| Accept an offer | `DocumentRequests::acceptOffer` |
| Decline with mandatory reason | `DocumentRequests::decline` |
| Cancel (creator/admin, pending) | `DocumentRequests::cancel` |
| Duplicate-grant protection | `hasActiveCommitteeShare`, `grantShare`, unique `(document_id, committee_key)` |
| 7-day default expiry + holder reminder + lapse activity | `config/documents.php`, `ExpireShares` |
| Admin Send to committees / executives | `AdminDocumentController::share`, `DocumentRequests::shareToCommittees` / `shareToUsers` |
| Admin revoke / revoke-user / extend | `AdminDocumentController::{revoke,revokeUser,extend}` |
| Activity log every action | `DocumentActivity` |
| Database notifications | `RequestReceived`, `RequestDecided`, `OfferReceived`, `AdminSendReceived`, `ShareExpiring` |
| Request tabs + filters + fragment reload | `Member\RequestController::index`, `resources/views/requests/*` |
| Operational requests: review→approval→complete, due dates, comments, override, reassign | `CommitteeRequests`, `Admin\CommitteeRequestController` |
| Guest import (signed, replay-guarded) | `GuestImports::import` |
| Guest review chain (claim→forward→approve) | `GuestRequests::transition`, `GuestRequestPolicy` |
| Guest email verification / roster eligibility | `GuestRequests::confirmEmail`, `GuestRequest::deliveryEligible` |
| Guest secure delivery (token, expiry, limit) + retry | `GuestDeliveries::queue`, `SendGuestDelivery`, `GuestDownloadController` |
| CADS tracking-number workflow | `GuestRequestPolicy::assignTrackingNumber`, `GuestTrackingNumberAssignedMail` |
| Documents-card UI on committee, request, and guest lists | `resources/views/{committee-requests,requests,guest-requests}/_card.blade.php` |

### 3.2 Missing (verified)

| Gap | Evidence | Impact |
| --- | --- | --- |
| No fulfillment/completion state on `DocumentRequest` | model constants only `pending/approved/declined/cancelled` | Board cannot distinguish fulfilled vs merely approved |
| No upload-and-fulfill | `approve()` line 125; `ownDocs` filter in `Member\RequestController` | Reviewer must abandon the request |
| No requester acknowledgement | no "received" action/field | `approved` never becomes `fulfilled` |
| Only admins can revoke/extend | `DocumentPolicy::revoke` = bypass | Granting committee cannot manage its grant |
| No "lapsed" notification to requester | `ExpireShares` writes only `EXPIRED` activity | Requester may not notice loss of access |
| Executive admins excluded from request board and guests | `DocumentRequest::scopeVisibleTo`, `GuestRequestPolicy::viewAny` | Governance blind spot |
| No `due_at` / SLA on `DocumentRequest` | model has no `due_at` | Cannot flag stalled requests |
| No comments/thread on `DocumentRequest` | only `DocumentActivity` | Coordination happens off-system |
| No admin override/reassign for `DocumentRequest` | contrast `committee-requests.override` / `approval-assignee.update` | Cannot unstick a deadlocked request |
| No link between `CommitteeRequest` and documents | separate tables/services | Two overlapping flows |
| No request-target document pick | `requested_item` is free text | Requester cannot point at a known doc |
| No `delivered/fulfilled/closed` on `GuestRequest` | model constants only review-chain states | Cannot tell delivered/received/done |
| No guest grant revocation or expiry cleanup | only retry path sets `revoked_at`; no command | Revoked/expired grants accumulate; no manual revoke |
| No guest failure notification | `SendGuestDelivery::failed` writes activity only | Silent delivery failures |
| No admin override/reassign for stalled guest requests | no such routes/policy | Guest request can deadlock |
| Database-only notifications | every `via()` returns `['database']` | Stalled work invisible unless the bell is opened |

---

## 4. Internal document-sharing workflow (CFIM ↔ CHEAR ↔ CADS)

### 4.1 Request path (CHEAR needs CFIM's financial statement)

1. **CHEAR files.** `POST member/requests` → `StoreAccessRequest` →
   `DocumentRequests::createRequest`: validates target ≠ own committee, type
   published for the target, no exact-duplicate open request; creates
   `kind=request`, `from=chear`, `to=cfim`, `status=pending`; writes
   `REQUESTED`; `notifyCommittee('cfim', RequestReceived)`.
2. **CFIM reviews.** `GET member/requests?tab=incoming`; `visibleTo` scopes to
   `to_committee_key ∈ keys`; `DocumentRequestPolicy::decide` allows any CFIM
   member **except the creator**.
3. **CFIM approves with documents.** `POST member/requests/{id}/decide` →
   `DecideAccessRequest` requires ≥1 `document_ids` for `approve` →
   `DocumentRequests::approve`: locks, re-checks pending, `belongsToCommittee`,
   each doc owned by CFIM, non-restricted, `approved`; sets
   `status=approved`, `decided_by/at`, `response_note`; per doc grants
   `DocumentShare(committee_key=chear, source=committee_request,
   request_id, expires_at=+7d)` or records `duplicate_skipped`; logs
   `SHARED`/`APPROVED`; notifies creator via `RequestDecided`.
4. **CHEAR downloads.** `Document::scopeVisibleTo` includes docs with an active
   share for `chear`; `member/documents/{id}/download` streams the private file.
5. **Expiry.** `shares:expire` (daily) reminds the holder committee one day
   before and records an `EXPIRED` activity when lapsed; the share stops
   granting access the instant `expires_at` passes (`DocumentShare::scopeActive`).

### 4.2 Offer path (CFIM → CHEAR, no request)

CFIM member offers an approved own doc (`POST member/documents/{document}/offers`)
→ `createOffer` (owns, non-restricted, approved, `offer` policy) creates
`kind=offer` with `document_id`; notifies CHEAR via `OfferReceived`. CHEAR
accepts → `acceptOffer` grants `source=committee_offer` (+7d).

### 4.3 Decline / cancel

Decline requires a reason and creates no share with a neutral
`RequestDecided(declined)` — nothing about document existence is revealed.
Cancel is creator (`cancel` policy) or admin, while pending.

### 4.4 Where it breaks today

- **Step 3 dead-ends if CFIM has no approved document yet** — no
  upload-and-fulfill; the reviewer must leave, upload, run the whole workflow,
  and return. The single largest friction point.
- **After step 4 nothing marks the request done** — it stays `approved` forever
  and expiry is invisible to CHEAR except the holder reminder.
- **Only an admin can extend/revoke** the CHEAR grant; CFIM cannot.
- **No SLA** — an ignored request surfaces only in the bell.

---

## 5. Guest document-fulfillment workflow

### 5.1 Entry and import

- Public entry: `/request/{committee}` →
  `GuestFormRedirectController` resolves the CMS-published responder URL (with
  a CMS-fallback `public_url` for CADS and a **local/testing-only**
  `url_override`), validates it with `GoogleFormUrl`, redirects away. Invalid
  config renders `guest-forms.unavailable`.
- Import: signed POST → `ImportGuestRequest` (prohibits client-supplied
  `committee`/`form_id`, caps payload/attachments) → `GuestImports::import`
  inside a transaction: dedupe by `(form_id, google_response_id)`, reject
  replayed `signature_hash`, resolve roster eligibility, store attachment bytes
  on the private `documents` disk after extension + real-MIME validation,
  write `GuestImportReceipt`, activity `imported`, notify the committee
  (`GuestRequestUpdated`). Failures delete stored files and rethrow.

### 5.2 Review chain (non-CADS and CADS share it)

`GuestRequests::transition` (transaction, request row lock, `Gate::authorize`
per action, activity row, recipient-safe status email):

- `claim` (eligible Project Head, only when `pending_review` and unclaimed)
  → `reviewer_id`, `review_claimed_at`.
- `forward` (claiming reviewer) → `pending_approval`, sets
  `approval_assignee_id` (must be a configured Facilitating Officer via
  `CommitteeWorkflowAuthorities::isEligibleApprover`), notifies approver.
- `approve` / `reject` / `corrections` (assigned approver) → set
  `decided_by/at`, `decision_note`; queue `GuestStatusMail` (reference +
  decision + officer notes only — recipient-safe).
- `assign_tracking_number` (**CADS secretariat only**, not rejected, no
  existing tracking number) → sets `tracking_number` (unique),
  `tracking_assigned_by/at`, note; queues `GuestTrackingNumberAssignedMail`.
  `QueryException 23000` is translated to a friendly "already assigned".

### 5.3 Eligibility and delivery

- **Eligibility.** `GuestRequest::deliveryEligible()` = officer-confirmed
  (`email_confirmed_by/at` set) **or** (`email_verified` **and** an active
  roster entry matching `email` + `committee_key`). `confirmEmail` requires the
  exact email (case-insensitive) plus a verification note.
- **Delivery (non-CADS only).** `GuestRequestPolicy::deliver` returns **false
  for CADS** and requires `status=approved`, committee scope, and either
  sensitive admin or the assigned approver. `GuestDeliveries::authorizeDocument`
  additionally requires `deliveryEligible()`, `document.isApproved()`,
  `!restricted`, same committee, the actor can `share`/`offer`, and the file
  exists. `queue()` creates a `GuestDeliveryGrant`
  (hashed token, 24h expiry, 3 downloads) + `GuestDeliveryAttempt(queued)` +
  activity, and dispatches `SendGuestDelivery` on the `notifications` queue.
- **Send job.** Claims `queued→sending`, re-validates everything, emails
  `GuestDeliveryMail` with a `temporarySignedRoute('guest-delivery.download')`,
  sets `sent`, activity `delivery_sent`; on failure sets `failed` + a generic
  error (never leaking credentials/URLs), activity `delivery_failed`.
- **Download.** `GuestDownloadController` re-validates signature, token hash,
  not revoked, not expired, `download_count < download_limit`,
  `deliveryEligible()`, document `approved`/non-restricted/same-committee,
  file exists; increments the count; logs `delivery_downloaded`; streams the
  private file with `nosniff`.

### 5.4 CADS — tracking, not delivery

CADS requests are completed by **assigning a tracking number**; document
delivery is structurally blocked (`deliver` returns false for CADS, and the
view hides the delivery form under `@if($guest->committee_key !== 'cads')`).
This is a deliberate second fulfillment mode and must be modeled as such, not
forced into the delivery path.

### 5.5 Where the guest workflow is incomplete

- **No `delivered` / `fulfilled` / `closed` states.** `approved` is terminal
  for visibility purposes; a request that was emailed, downloaded 3/3, or never
  emailed all render the same.
- **No requester acknowledgement and no closure**, so "fulfilled" is undefined.
- **No member-facing grant revocation** (only a retry revokes the prior grant)
  and **no scheduled cleanup** of expired/consumed grants.
- **No failure notification** and **no admin override/reassign** for a stalled
  workflow.

---

## 6. Recommended unified lifecycle and architecture

### 6.1 The governing principle

Internal and guest requests may share **vocabulary** but must keep **separate
code paths, tables, and delivery mechanics**. "Unify the lifecycle," not "merge
the systems." A single display vocabulary, applied to both, is the goal.

### 6.2 Canonical lifecycle and its two implementations

```
Submitted → Under Review → Approved → Preparing/Access → Delivered → Acknowledged/Fulfilled → Closed
                                    ↘ Declined  ↘ Cancelled  ↘ Expired/Lapsed  ↘ Failed
```

| Canonical state | Internal (`DocumentRequest`) | Guest (`GuestRequest`) |
| --- | --- | --- |
| Submitted | `pending` (no decided_at) | `pending_review` |
| Under Review | `pending` + claimed/reviewer | `pending_review` (claimed) |
| Approved (request) | `approved` | `approved` |
| Preparing / Access | share granted (or upload-and-fulfill in progress) | eligible + grant queued |
| Delivered | active `DocumentShare` for requester committee | `GuestDeliveryAttempt(sent)` / CADS tracking assigned |
| Acknowledged/Fulfilled | `fulfilled_at` set by requester | requester/officer confirms receipt/closure |
| Closed | (derived) or admin close | (derived) or admin close |
| Declined | `declined` | `rejected` |
| Cancelled | `cancelled` | (n/a) |
| Expired/Lapsed | share `expires_at` in the past | grant expired |
| Failed | (n/a) | `GuestDeliveryAttempt(failed)` |

### 6.3 The four distinctions the report must make explicit

1. **Request approval vs document approval.** Approving a *request* ≠ approving
   a *document*. Request approval today demands already-approved documents.
   Upload-and-fulfill keeps document approval in `DocumentWorkflow`; only when
   the document reaches `approved` does the request advance.
2. **Sharing vs delivery.** A `DocumentShare`/`GuestDeliveryGrant` is a
   *credential*, not proof of receipt. Sharing grants access; delivery is the
   act of sending; neither is fulfilment.
3. **Delivery vs acknowledgement.** Emailing a link (or an internal grant
   becoming active) is delivery. The requester acknowledging receipt is a
   separate, explicit event.
4. **Fulfilment vs closure.** `fulfilled` means the requester acknowledged.
   `closed` is an optional administrative finalisation (e.g., after a retention
   window or an audit).

### 6.4 Resolving the auto-fulfill vs acknowledgement contradiction (decided)

The earlier intent "auto-fulfill when the new document reaches `approved`" and
the requirement "requester acknowledgement before `fulfilled`" are reconciled by
**renaming the automatic step**:

- Auto-advance is **auto-*deliver***, not auto-fulfill. When the fulfillment
  document reaches `approved`, the system grants the share (or queues the guest
  grant) and sets the request's **delivered** marker. It never sets
  `fulfilled_at`.
- **`fulfilled` is set only by the requester acknowledging** (internal) or by
  the requester/officer acknowledgement step (guest). This preserves the
  acknowledgement gate everywhere.

### 6.5 Recommended state storage (minimal, additive)

Do **not** replace the `status` enums. Keep them and add nullable columns so
existing tests and scopes keep passing:

- `document_requests`: add `delivered_at`, `fulfilled_at`, `fulfilled_by`,
  `resolution_note`, `due_at`, and (for upload-and-fulfill) use the **existing**
  `document_id` column (it already links an offer to a document) or a small
  `document_request_documents` pivot if multiple fulfillment docs are needed.
- `guest_requests`: add `delivered_at`, `fulfilled_at`, `fulfilled_by`,
  `closed_at` (CADS uses the existing `tracking_*` columns as its delivered
  signal).
- Delivery/`lapsed` display state is **derived** from shares/grants
  (`shares active? expires_at past?`), so it cannot drift.

### 6.6 Guest grant revocation + cleanup

- Add a member-facing **revoke** ability for the owning committee (mirrors
  internal release) and a scheduled command to expire/clean stale
  `guest_delivery_grants` + attachments (mirrors `shares:expire`).

---

## 7. Security vulnerabilities and architectural conflicts

Ordered by severity. The foundation is sound; none of these are catastrophic.

### 7.1 Correctness / robustness

1. **Admin Send is all-or-nothing across recipients (confirmed).**
   `shareToCommittees` (`DocumentRequests.php:319-348`) grants non-duplicates,
   then throws `DocumentTransitionException` when `$skipped !== []`, which rolls
   back the whole transaction — so **nothing** is granted. `shareToUsers`
   (`:356-384`) is identical. Contrast `approve()`, which tolerates duplicates
   via `alreadySharedCount`. **Fix:** match `approve()`'s skip-and-report
   semantics (return `{granted, skipped}`), and surface the skipped list in the
   admin UI instead of an error.
2. **Restricted documents are protected in the request path but not by a
   DB constraint.** Protection is application-level only
   (`approve`/`acceptOffer` aborts). This is correct and intentional; keep it,
   and ensure any new upload-and-fulfill path routes through `approve()`/
   `grantShare()` so the guard is not bypassed.
3. **`grantShare`/`grantUserShare` refresh an existing expired/revoked row.**
   Good for history, but the old `expires_at`/`source`/`request_id` are
   overwritten — prior grant metadata is only in `DocumentActivity`. Acceptable;
   note for auditability.
4. **Unique index + nullable keys.** `document_shares` unique is
   `(document_id, committee_key)`; user shares set `committee_key = null`, and
   MySQL treats NULLs as distinct (multiple user shares allowed — intended).
   The concurrency guard is the row lock + `active()` check, applied only at the
   application level.
5. **Request duplicate guard is subject-exact** (`StoreAccessRequest`). Minor
   spam vector; mitigated by `throttle:10,1` on store.

### 7.2 Authorization / visibility

6. **Executive admins see almost nothing** (§2). Not a vulnerability, but a
   governance blind spot. Approved fix: read-only oversight.
7. **Executive admins cannot see guest requests at all**
   (`GuestRequestPolicy::viewAny` requires bypass or member). Confirm this is
   deliberate (`TODO: verify`); the oversight decision should state whether it
   extends to guests.
8. **Admin override does not bypass the restricted rule** — a strength; flag it
   so nobody "fixes" it accidentally.
9. **Direct user shares are restricted to executive accounts**
   (`grantUserShare` aborts unless `isExecutiveAdmin`). Consistent.
10. **`DocumentRequestPolicy::decide` blocks the creator even if committees
    changed underneath them** — correct and deliberate.
11. **No CSRF/throttle gaps observed.** Request store/decide, downloads, guest
    transitions/deliver, and the guest download route are throttled; admin
    share/revoke are admin-gated but unthrottled (`TODO: verify` whether to add
    defense-in-depth throttling).

### 7.3 Guest-specific

12. **No member-facing grant revoke; only the retry path revokes.** A mistakenly
    sent link cannot be pulled except by failing a retry. Add revoke.
13. **No expiry/cleanup command** for grants and their attachment rows; stale
    grants linger (they stop granting on their own, but remain in the table and
    keep files on disk).
14. **No failure notification** on `delivery_failed`; an officer must open the
    request to see it.
15. **CADS tracking number is unique and one-time** (`assignTrackingNumber`
    requires `tracking_number === null`), and `QueryException 23000` is
    handled. Good; preserve.
16. **Guest delivery is correctly blocked for `restricted` documents**
    (`GuestDeliveries::authorizeDocument`, `GuestDownloadController`). Preserve.

### 7.4 Conflicts / duplicated concepts

17. **Two "request" systems** (`DocumentRequest` vs `CommitteeRequest`) with
    overlapping purpose and no link. Naming collision in views
    (`requests/*` vs `committee-requests/*`) is a discoverability trap.
18. **`CommitteeRequest` has a richer lifecycle than `DocumentRequest`**; its
    `completed_at`/`resolution_notes`/`due_at`/override are exactly the missing
    pieces. Mirror, don't rebuild.
19. **Two guest fulfillment modes** (document delivery vs CADS tracking) must be
    modeled as two projections of one lifecycle, not one forced path.

---

## 8. UI/UX improvement recommendations

Visual reference: the **Documents card system**
(`resources/views/documents/_card.blade.php`: `.document-card`,
`.document-file`, `.document-summary`, `.document-labels`, `.document-meta`,
`.document-actions`; tokens in `public/css/ui.css`; portal re-pins in
`resources/views/layouts/base.blade.php`).

### 8.1 Consistent card treatment

- **`requests/_card.blade.php`** currently renders status as
  `<p class="request-status is-…">` rather than the shared
  `<x-ui.status-badge>`. Switch to the shared badge and add a derived
  **lifecycle chip** (Pending / Access live / Delivered / Fulfilled / Lapsed).
- **`guest-requests/_card.blade.php`** already uses `x-ui.status-badge`. Add a
  derived delivery/fulfillment chip and a compact delivery summary
  (`Sent · 2/3 downloads`, `Tracking assigned`, `Failed`).
- **`guest-requests/roster.blade.php`** is still a plain `x-ui.card` with a
  `document-share-row` list. Give it the Documents list treatment for
  consistency (it is the eligibility source of truth, so it is user-facing).

### 8.2 Request flow surfaces

- **Decide modal (`requests/_detail-modal.blade.php`):** add an
  **upload-and-fulfill** affordance beside the document picker (reusing the
  member upload form + `DocumentWorkflow`), with copy that the file still goes
  through Project Head review and Officer approval.
- **Acknowledge receipt:** add an explicit "Confirm receipt" action to the
  requester's own card/modal that sets `fulfilled_at`.
- **Grant management:** for a request-sourced share, show the owning committee a
  "Release access" / "Extend" control (admin retains global override).
- **Overdue:** show a `due_at`/overdue chip when `due_at` has passed, mirroring
  `CommitteeRequest`.

### 8.3 Guest surfaces

- **Delivery status block** in `guest-requests/_details.blade.php`: attempts,
  last sent/failed time (PHT), remaining downloads, a **Revoke** action, and a
  Retry that already exists.
- **CADS**: label tracking assignment as the completion step and surface the
  assigned/emailed state on the card.

### 8.4 Cross-cutting

- **Which request do I use?** Add a short helper (a one-line definition + link)
  distinguishing "Document access request" from "Committee request" and "Guest
  request".
- **Executive oversight view:** a read-only board (requests + active shares),
  no action buttons, reusing `_results`/`_card`.
- **Keep the existing constraints:** `overflow-wrap:break-word` default with
  `anywhere` only for unbreakable tokens; `<wbr>` in emails; targets ≥44px;
  honor `prefers-reduced-motion`; no brown/tan in authenticated portal surfaces.

---

## 9. Prioritized implementation roadmap

Sequencing (decided): **P0 first, then confirm before P1.** Each item lists the
narrowest verification.

### P0 — correctness & operational control (small, high leverage)

1. **Fix Admin Send all-or-nothing** (`DocumentRequests::shareToCommittees` and
   `shareToUsers`): return `{granted, skipped}` and stop throwing on partial
   duplicates; update `Admin\DocumentController::share` and the admin
   documents view to report skipped recipients.
   *Test:* extend `tests/Feature/RequestsTest.php`
   (`test_admin_send_skips_existing_and_reports`).
2. **Fulfillment completion state on `DocumentRequest`**: add
   `delivered_at`, `fulfilled_at`, `fulfilled_by`, `resolution_note` (additive
   migration), a `fulfill`/`acknowledge` service method, a policy ability, and a
   member route + card/modal action. Surfaced as a derived lifecycle chip.
   *Test:* new cases in `RequestsTest`.
3. **Requester "lapsed" notification + owning-committee expiry notice** in
   `ExpireShares`: add an explicit lapsed notification (not just an activity
   row) and notify the document-owning committee.
   *Test:* extend `test_expiry_command_reminds_once_and_access_lapses`.
4. **Request due date + overdue** mirroring `CommitteeRequest`:
   `due_at` column, `isOverdue()`, a filter, and an overdue chip.
   *Test:* new `RequestsTest` cases.
5. **Executive read-only oversight** of the internal request board (policy
   branch + scoped query in `Admin\RequestController::index`), no action
   buttons. Decide separately whether it extends to guests.
   *Test:* new `RequestsTest` visibility case.

### P1 — request-to-fulfillment experience

6. **Upload-and-fulfill** in the decide modal, reusing
   `Member\DocumentController::store` + `DocumentWorkflow`; link the new
   document to the request; **auto-deliver** (grant + `delivered_at`) when the
   document reaches `approved`. `fulfilled` still requires acknowledgement.
   *Files:* `Member\RequestController`, `DecideAccessRequest`, the decide
   modal, `DocumentRequests` (a `deliverFromDocument` method).
7. **Committee-controlled release/extend** for `source=committee_request`
   shares: new `DocumentPolicy`/`DocumentRequestPolicy` abilities reusing the
   admin logic in `DocumentRequests`; member routes + UI.
8. **Admin override/reassign + comments** for `DocumentRequest` mirroring
   `committee-requests.override` / `approval-assignee.update`.
9. **Guest lifecycle states + completion/closure**: add
   `delivered_at`/`fulfilled_at`/`fulfilled_by`/`closed_at`, a derived status,
   and a completion step per mode (delivery acknowledgement; CADS tracking
   acknowledgement).
10. **Guest grant revoke + cleanup command** (member-facing revoke + a
    `guest-deliveries:expire` command for stale grants/attachments).

### P2 — cohesion & polish

11. **Link `CommitteeRequest` ↔ document fulfillment** (optional FK or attach
    action) without merging the tables.
12. **Request-specific document targeting** (pick a known doc instead of free
    text).
13. **Email channel** for request/guest notifications (opt-in; classes already
    implement `ShouldQueue`). `TODO: verify` mail transport.
14. **Naming/unification pass** in docs/UI ("Requests" vs "Committee requests"
    vs "Guest requests") + the "which request do I use?" helper.
15. **Failure-path surfaces** (delivery-failure notice, download-failure
    feedback). `TODO: verify` scope.

---

## 10. Specific Laravel files, migrations, policies, and components

| Area | File(s) |
| --- | --- |
| Internal request lifecycle fields | new additive migration; `app/Models/DocumentRequest.php` |
| Share/grant engine | `app/Services/DocumentRequests.php` (`shareToCommittees`, `shareToUsers`, `approve`, new `deliverFromDocument`/`acknowledge`/`release`) |
| Member request UI | `app/Http/Controllers/Member/RequestController.php`; `resources/views/member/requests.blade.php`; `resources/views/requests/{_card,_detail-modal,_results}.blade.php` |
| Admin request UI | `app/Http/Controllers/Admin/RequestController.php`; `resources/views/admin/requests.blade.php` |
| Admin doc page (send/revoke/extend) | `app/Http/Controllers/Admin/DocumentController.php`; `resources/views/admin/documents.blade.php` |
| Members' doc page (offer, upload-and-fulfill source) | `app/Http/Controllers/Member/DocumentController.php`; `resources/views/member/documents.blade.php`; `resources/views/documents/_detail-modal.blade.php` |
| Policies | `app/Policies/DocumentPolicy.php` (`revoke` → add member `release`/`extend`), `DocumentRequestPolicy.php` (new `fulfill`/`acknowledge`/`override`) |
| Form requests | `app/Http/Requests/Request/{StoreAccessRequest,DecideAccessRequest,StoreOfferRequest}.php` + new upload/acknowledge requests |
| Expiry | `app/Console/Commands/ExpireShares.php`; `app/Notifications/ShareExpiring.php` (+ new lapse/owner notices) |
| Notifications | `app/Notifications/{RequestReceived,RequestDecided,OfferReceived}.php` |
| Guest lifecycle | new additive migration; `app/Models/GuestRequest.php`; `app/Services/GuestRequests.php`; `app/Services/GuestDeliveries.php`; `app/Jobs/SendGuestDelivery.php` |
| Guest revoke/cleanup | new command; `app/Services/GuestDeliveries.php`; `app/Policies/GuestRequestPolicy.php` |
| Guest UI | `resources/views/guest-requests/{_card,_details,_results,index,roster}.blade.php` |
| Guest download | `app/Http/Controllers/GuestDownloadController.php` |
| Operational bridge | `app/Services/CommitteeRequests.php`; `resources/views/committee-requests/_details.blade.php` (new optional link) |
| Design system | `public/css/ui.css`, `resources/views/layouts/base.blade.php`, `resources/views/documents/_card.blade.php` (reference) |
| Tests | `tests/Feature/{RequestsTest,GuestDeliveryTest,GuestReviewTest,GuestTrackingNumberTest,OperationalCommitteeTest,FrontendConventionsTest}.php` |
| Docs | this file; `docs/GUEST_REQUEST_WORKFLOW.md`; `docs/agents/roles-and-policies.md`; `docs/GUEST_REQUEST_WORKFLOW.md` cross-ref |

Migration rules: additive only, never edit an applied migration
(`AGENTS.md` §7).

---

## 11. Decisions requiring confirmation before implementation

Already decided for this workstream: executive read-only oversight; requester
acknowledgement sets `fulfilled`; upload-and-fulfill keeps the full document
workflow and auto-advances to **delivered** (not fulfilled); P0 before P1.
Still open:

1. **Executive oversight scope:** internal only, or also guest queues (read-only)?
2. **Internal "closed":** is `fulfilled` terminal, or is an explicit admin
   "close" step wanted (for audit/retention)?
3. **Owned-committee grant controls:** may the granting committee release/extend
   its own request-sourced share (proposed P1), or stay admin-only?
4. **`CommitteeRequest` bridge:** should operational requests be able to attach
   a document share (proposed P2)?
5. **Email channel:** is mail transport available/desired for any request/guest
   notification? (`TODO: verify`)
6. **Guest completion by mode:** for delivery, who acknowledges — the guest via
   a public link, or an officer on the guest's behalf? For CADS, is tracking
   assignment the terminal "fulfilled" event?
7. **Guest revoke:** member-facing (owning committee) plus admin override?
8. **Guest audit doc:** persist the earlier read-only guest-fulfillment audit as
   `docs/GUEST_DOCUMENT_FULFILLMENT_AUDIT.md`, or fold it into this file?
   (This consolidated report now contains the guest findings.)
9. **`guest-requests/roster.blade.php`:** apply the Documents card treatment
   (proposed P2)?
10. **Admin share/revoke throttling** for defense in depth? (`TODO: verify`)

---

## 12. Recommended testing and validation strategy

- **Narrow first, full suite last.** Run the focused suite per change, e.g.
  `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Feature/RequestsTest.php`,
  then `DocumentsTest`, `DocumentWorkflowTest`, `GuestDeliveryTest`,
  `GuestReviewTest`, `GuestTrackingNumberTest`, `OperationalCommitteeTest`,
  `FrontendConventionsTest`; run the full suite once at the end.
- **New coverage required:** Admin Send partial-duplicate skip; acknowledge
  → `fulfilled`; upload-and-fulfill auto-deliver on document approval; overdue
  chip/filter; executive read-only visibility (internal, and guest if approved);
  guest delivered/fulfilled/closed transitions; guest grant revoke; cleanup
  command idempotence.
- **Do not weaken** existing tests, policies, throttles, or the restricted
  invariant. Extend `RequestsTest`'s existing cases rather than editing them.
- **Browser checks:** the resetting harnesses
  (`tests/browser/guest-requests.mjs`, `committee-requests.mjs`) run
  `migrate:fresh` and must **not** be run under the current
  no-destructive-migrations restriction. Use `php scripts/uat.php
  check/seed/serve` (port 8001) and `tests/browser/google-forms-local-smoke.mjs`
  instead; screenshot to `/tmp`.
- **Formatting:** `vendor/bin/pint --dirty --format agent` after PHP changes.
- **Asset changes:** `npm run build` only if Vite assets change;
  `public/css/ui.css` is hand-maintained static (no build needed for CSS-only
  edits).
- **Invariant guards:** every new lifecycle rule needs a mechanism that fails
  when it breaks — a feature test, a policy assertion, or a migration guard
  (`AGENTS.md` §14). The restricted-document invariant in particular must keep a
  test that asserts it cannot be bypassed through any new path.
- **Known pre-existing noise:** full-suite `PublishingTest` panel-count mismatch
  (3 vs 4); `Phase3BConcurrencyTest` flakes against `RefreshDatabase` suites on
  the shared MySQL test DB (passes in isolation). Report these as unrelated;
  do not "fix" them inside this workstream.

---

## 13. Verification notes

- Verified against source at the time of writing; no tests were run for this
  audit (read-only).
- `TODO: verify` items: mail transport availability; admin-share throttling;
  reminder-audience intent; whether executive-admin exclusion from guests is
  deliberate; whether `guest-requests/roster.blade.php` should be card-styled.
- Reference files for implementation must be re-read before editing
  (`AGENTS.md` §3, §7); reuse the `DocumentShare` primitive and
  `DocumentWorkflow` rather than introducing parallel abstractions.
- This report reconciles the earlier
  `docs/DOCUMENT_SHARING_AND_FULFILLMENT_AUDIT.md` and the chat-only guest
  audit; both remain accurate except for the corrected expiry-reminder finding
  in §1.4.
