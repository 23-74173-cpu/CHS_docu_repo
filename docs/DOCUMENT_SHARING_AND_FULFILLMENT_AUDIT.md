# UIM Document Sharing and Request Fulfillment Audit

> Status: audit only. No application code was changed to produce this report.
> Author: senior Laravel architect / UI-UX review.
> Date: 2026-10-17.
> Method: read-only inspection of routes, controllers, services, policies,
> models, migrations, Blade views, notifications, commands, and feature tests.
> Every claim below is tied to a file path; items that could not be confirmed
> from source are labeled `TODO: verify`.

---

## 1. Executive summary

The application already has a **sound, security-first foundation** for
cross-committee document sharing. The design is deliberately narrow:

- Members **cannot** share documents directly. They either **request** access
  from another committee or **offer** one of their own committee's approved
  documents. Direct committee-to-committee push is reserved for the admin
  **Admin Send** action.
- Every grant is a first-class `DocumentShare` row with a **source**
  (`admin` / `committee_request` / `committee_offer`), an optional expiry
  (default 7 days), and a duplicate-grant guard.
- Approvals run in transactions with row locks and re-check document ownership,
  status, and the `restricted` flag. Expired shares grant nothing.
- Authorization is fail-closed: unknown/null committee keys see nothing.

The gaps are **operational and lifecycle**, not foundational:

1. **No fulfillment completion.** A `DocumentRequest` moves
   `pending -> approved` and stops. There is no "fulfilled", no completion
   timestamp, no delivery acknowledgement, so a request board cannot tell
   "approved but nothing received" from "done".
2. **No "upload-and-fulfill".** Approval can only pick from documents that are
   *already approved* in the target committee. Fulfilling a request with a
   brand-new file forces the reviewer out of the request, through the whole
   document workflow (draft -> review -> approval), then back. This is the
   single largest request-to-fulfillment friction point.
3. **Sharing is one-way to the requester.** Only admins can revoke or extend a
   share. The committee that filed the request cannot return access early, and
   the committee that granted it cannot manage its own grant.
4. **Two disconnected "request" systems with overlapping purpose.**
   `DocumentRequest` (document access) and `CommitteeRequest`
   (funds/assistance/tracking) are separate tables with separate UIs and no
   link. `CommitteeRequest` already has the richer lifecycle (review ->
   approval -> complete, due dates, comments, admin override + reassign) that
   `DocumentRequest` lacks. A request like "CHEAR asks CFIM for a financial
   statement" could legitimately be filed in either system, which is confusing.
5. **Higher executives are nearly blind.** Executive admins (President / VPs)
   see only documents they uploaded or that were directly shared to them, and
   only requests they personally created or decided. They cannot see the
   cross-committee request board or committee documents at all.
6. **Notifications are database-only.** No email channel on any request/share
   notification. A stalled request is only visible if someone opens the bell.
7. **Minor correctness/robustness issues** (batch share all-or-nothing,
   expiry reminder goes to the *holder*, silent expiry for the requester).

The guest (external) delivery pipeline is well-built and should be treated as a
**reference model** for lifecycle ideas (delivery attempts, expiry, explicit
grants) — but kept architecturally separate, as the brief requires.

**Top recommendation:** extend the existing `DocumentRequest` lifecycle with a
completion state + an upload-and-fulfill path, mirror the `CommitteeRequest`
operational controls (due dates, comments, admin override/reassign), and make
executive visibility explicit. Do **not** build a new subsystem.

---

## 2. Scope, method, and terminology

Three distinct systems are involved. Keeping them separate is a hard requirement.

| System | Table | Purpose | Audience |
| --- | --- | --- | --- |
| **Document access** | `document_requests` + `document_shares` | Cross-committee sharing of files | Internal members |
| **Operational requests** | `committee_requests` | Funds / assistance / tracking requests | Internal members + admins |
| **Guest requests** | `guest_requests` (+ deliveries) | External parties requesting docs | Public (email-verified) |

This audit focuses on the first two. The third is referenced only as a model.

Key source files inspected:

- `routes/web.php` (routes 34–42 guest, 88–117 member docs/requests/committee-requests, 145–171 admin)
- `app/Services/DocumentRequests.php` — cross-committee request/share/offer engine
- `app/Services/DocumentWorkflow.php` — internal document approval state machine
- `app/Services/CommitteeRequests.php`, `app/Services/CommitteeWorkflowAuthorities.php`
- `app/Services/CommitteeContext.php` — active-committee switching
- `app/Policies/DocumentPolicy.php`, `DocumentRequestPolicy.php`, `CommitteeRequestPolicy.php`
- `app/Models/Document.php`, `DocumentRequest.php`, `DocumentShare.php`, `DocumentActivity.php`, `CommitteeRequest.php`, `User.php`
- `app/Http/Controllers/Member/{DocumentController,RequestController,CommitteeRequestController}.php`
- `app/Http/Controllers/Admin/{DocumentController,RequestController,CommitteeRequestController}.php`
- `app/Http/Requests/Request/*`, `app/Http/Requests/Document/*`, `app/Http/Requests/CommitteeRequest/*`
- `app/Console/Commands/ExpireShares.php`, `app/Notifications/*`
- `resources/views/documents/*`, `resources/views/requests/*`, `resources/views/committee-requests/*`, `resources/views/member/*`, `resources/views/admin/*`
- `database/migrations/2026_10_10_000004_create_document_shares_table.php` and the `recipient_user_id` add-on
- `config/committees.php`, `config/documents.php`
- `tests/Feature/{RequestsTest,DocumentsTest,DocumentWorkflowTest,OperationalCommitteeTest,CommitteeRequestDetailsTest,DirectDocumentShareMigrationTest}.php`

---

## 3. System map

### 3.1 Document access flow (the subject of "sharing")

```
                       storeRequest (StoreAccessRequest)
   [MY COMMITTEE] ──────────────────────────────────────────▶ [TARGET COMMITTEE]
         │                                                          │
         │  storeOffer (StoreOfferRequest, own approved doc)        │  decide():
         │  ────────────────────────────────────────────────────────▶│   approve / accept / decline
         │                                                          │
         │                                          DocumentRequests::approve()
         │                                                          │   → grant Share(source=committee_request)
         │                                                          │   → 7-day expiry
         │                                                          │
         │                             OR acceptOffer()             │
         │  ◀───────────────────────────────────────────────────────│   → grant Share(source=committee_offer)
         │                                                          │
   admin only: Admin Send  ────────────────────────────────────────▶ grant Share(source=admin)
               revoke / extend (admin only)
```

### 3.2 Operational request flow (`CommitteeRequest`)

```
submitted ──▶ review (Project Head) ──▶ approval (Facilitating Officer) ──▶ approved
                                              │                                │
                                              └── declined                     └── complete (completed_at, resolution_notes)
admin: claim, override, reassign approval assignee, comment, set deadline
```

This system already has the fields a fulfillment lifecycle needs:
`due_at`, `completed_at`, `resolution_notes`, `secretariat_remarks`, activity
thread (`CommitteeRequestActivity`), admin `override`, and approval reassignment
(`routes/web.php:163-164`).

### 3.3 Where behavior lives

- **Request/share engine:** `app/Services/DocumentRequests.php`
- **Access rules:** `app/Policies/DocumentPolicy.php` (documents),
  `DocumentRequestPolicy.php` (requests/offers)
- **Visibility scoping:** `Document::scopeVisibleTo` (`app/Models/Document.php:84`),
  `DocumentRequest::visibleTo`, `CommitteeRequest::scopeVisibleTo`
- **Active committee context:** `app/Services/CommitteeContext.php`
- **Expiry:** `app/Console/Commands/ExpireShares.php` (`shares:expire`, daily)

---

## 4. Role capabilities

Roles come from `User` (`isAdmin`, `isSuperAdmin` = admin + adviser,
`isExecutiveAdmin`, `isLegacyAdmin`, `canBypassCommitteeScope`,
`committeeKeys()`, `belongsToCommittee()`).

| Actor | Can see | Can upload | Request docs | Decide requests | Offer docs | Admin Send | Revoke/extend |
| --- | --- | --- | --- | --- | --- | --- | --- |
| **Adviser / super admin** (`canBypassCommitteeScope`) | All documents, all requests | Yes, any committee | Yes (via a committee ctx) | Yes (override) | n/a (not a member) | Yes | Yes |
| **Legacy admin** (`admin_role = null`) | All | Yes | Yes | Yes (override) | n/a | Yes | Yes |
| **Executive admin** (President/VPs, `admin_role = executive`) | Only own uploads + direct user shares | **No** (`upload()` returns false) | **No** (not a member) | No (only own rows) | No | No (blocked as not super) | No |
| **Member of a committee** | Own committee docs + active shares to own committee | Own committee only | Yes | Yes if in **target** committee and not creator | Yes (own approved, non-restricted) | No | **No** |
| **Multi-committee member** | Union of all their committees + shares to any | Each committee they belong to | Yes | Yes if target ∈ their committees | Yes (for the owning committee) | No | No |
| **Unassigned member** (`committeeKeys() = []`) | **Nothing** (fail closed) | No | No | No | No | No | No |
| **Guest (external)** | Only what is delivered via the guest pipeline | n/a | Yes (via Forms) | n/a | n/a | n/a | n/a |

Sources: `app/Policies/DocumentPolicy.php`, `DocumentRequestPolicy.php`,
`CommitteeRequestPolicy.php`, `app/Models/User.php`, `Document::scopeVisibleTo`.

**Notable:** executive admins have **zero** upload, request, or decide
capability in the current design, and only see requests they personally
touched. This is consistent with the earlier guest-audit finding that
President/VPs have no guest access either. Confirm whether this is deliberate
policy (`TODO: verify`).

---

## 5. Cross-committee permission matrix

Who can *see* whose documents (the core security boundary):

| Requester \ Document owner | Own committee | Other committee, **active** share | Other committee, expired/no share | `restricted` doc |
| --- | --- | --- | --- | --- |
| Member | Yes | Yes | **No** (404 on download) | Only via Admin Send / if directly shared |
| Multi-committee member | Yes (each) | Yes (each) | No | Only via Admin Send |
| Executive admin | Own uploads only | Only direct **user** share (`recipient_user_id`) | No | No |
| Adviser / super admin | Yes | Yes (all) | Yes | Yes |
| Unassigned member | **No** | No | No | No |

Who can *create* a grant:

| Grant type | Source | Created by | Restricted allowed? |
| --- | --- | --- | --- |
| Admin Send to committee | `admin` | `canBypassCommitteeScope()` | **Yes** |
| Admin Send to executive user | `admin` | `canBypassCommitteeScope()` | Yes (exec user only) |
| Request approval | `committee_request` | Member of **target** committee, or admin | **No** (service aborts) |
| Offer acceptance | `committee_offer` | Member of **target** committee, or admin | **No** |
| Revoke / extend | — | `canBypassCommitteeScope()` only | n/a |

Who can *decide* a `DocumentRequest` (`DocumentRequestPolicy::decide`):

- Any member whose `committeeKeys()` includes `to_committee_key`, **except the
  creator**; or an admin (bypass).
- The creator can only **cancel** while pending.

---

## 6. Existing vs missing functionality

### 6.1 Existing (verified)

| Capability | Where |
| --- | --- |
| File an access request (free-text/typed) | `DocumentRequests::createRequest`, `StoreAccessRequest` |
| Offer an approved own-committee doc | `DocumentRequests::createOffer`, `StoreOfferRequest`, `DocumentPolicy::offer` |
| Approve request with picked documents | `DocumentRequests::approve` |
| Accept an offer | `DocumentRequests::acceptOffer` |
| Decline with mandatory reason | `DocumentRequests::decline` |
| Cancel (creator/admin, pending) | `DocumentRequests::cancel` |
| Duplicate-grant protection | `hasActiveCommitteeShare`, `grantShare`, unique `(document_id, committee_key)` |
| 7-day default expiry + expiry reminder + lapse record | `config('documents.share_expiry_days')`, `ExpireShares` |
| Admin Send to committees and executive users | `AdminDocumentController::share`, `AdminSendRequest` |
| Admin revoke / extend / revoke-user | `AdminDocumentController::{revoke,revokeUser,extend}` |
| Activity log for every action | `DocumentActivity` constants |
| Database notifications | `RequestReceived`, `RequestDecided`, `OfferReceived`, `AdminSendReceived`, `ShareExpiring` |
| Tabs: incoming / outgoing / offers + filters | `Member\RequestController::index`, `resources/views/requests/*` |
| Operational requests with review→approval→complete, due dates, comments, override, reassign | `app/Services/CommitteeRequests.php`, `Admin\CommitteeRequestController` |

### 6.2 Missing (verified gaps)

| Gap | Evidence | Impact |
| --- | --- | --- |
| **No fulfillment/completion state** on `DocumentRequest` | `DocumentRequest` constants only `pending/approved/declined/cancelled` | Board can't distinguish fulfilled vs merely approved |
| **No upload-and-fulfill** in the request flow | `approve()` aborts unless docs are already `Approved`; `ownDocs` lists only approved | Reviewer must leave request, run full doc workflow, return |
| **No requester-facing acknowledgement** | No "received" action/field | Grant may lapse unnoticed |
| **Only admins can revoke/extend** | `DocumentPolicy::revoke` = bypass only | Granting committee can't manage its own grant |
| **Silent expiry for the requester** | `ExpireShares` reminds the *holder* only; no "share expired" notice to requester | Requester loses access with no warning beyond holder-side |
| **Executive admins excluded** | `DocumentPolicy::view`, `DocumentRequestPolicy::view` | No oversight of cross-committee sharing |
| **No due dates / SLA** on `DocumentRequest` | Model has no `due_at` | Can't flag stalled requests |
| **No comments/thread** on `DocumentRequest` | Only `DocumentActivity` (no thread UI) | Coordination happens off-system |
| **No admin override/reassign** for `DocumentRequest` | Only decide/cancel; contrast `committee-requests.override` / `approval-assignee` | Can't unstick a deadlocked request |
| **No link between `CommitteeRequest` and `DocumentRequest`/shares** | Separate tables, services, views | Two overlapping flows; documents not attachable to operational fulfillment |
| **No request-specific target document pick** | `requested_item` is free text | Requester can't point at a known doc; reviewers guess |
| **Database-only notifications** | Every `via()` returns `['database']` | Stalled requests only found by opening the bell |
| **No guest-grant revocation/expiry cleanup** (guest pipeline, reference) | prior guest audit | Consistency gap if guest and internal converge later |

---

## 7. Recommended sharing architecture (internal)

Keep the current model; extend it. Concretely:

### 7.1 Preserve

- **Members never push directly.** Request/offer only; Admin Send stays
  admin-only. This is the correct security posture and should not change.
- **`DocumentShare` as the single grant primitive**, with `source`, `expires_at`,
  `request_id`, and the duplicate guard. Reuse it for any new path.
- **`restricted` stays admin-only** in request/offer flows (already enforced in
  `DocumentRequests::approve` and `acceptOffer`).
- **`CommitteeContext`** for the acting committee; uploads always land in the
  actor's own committee.

### 7.2 Add an explicit fulfillment lifecycle to `DocumentRequest`

Extend status (additive, non-breaking):

```
pending ──▶ approved ──▶ fulfilled ──▶ (closed)
             │
             └──▶ declined / cancelled
```

- Add `fulfilled_at`, `fulfilled_by` (nullable), and an optional
  `resolution_note` (mirrors `CommitteeRequest.completed_at` / `resolution_notes`).
- Add a `due_at` (nullable) + `isOverdue()` (mirrors `CommitteeRequest`).
- The reviewer's approve action can optionally mark `fulfilled` immediately when
  the share is granted (fast path), or leave it `approved` until the requester
  acknowledges receipt.
- Recompute read-only "delivery" status from active shares
  (`document_shares` where `request_id = X and active`), so the board shows
  whether access is currently live, expiring, or lapsed — no extra state to
  drift.

### 7.3 Add "upload and fulfill" inside the request

Two options, in order of preference:

1. **Attach-then-approve (recommended).** In the decide modal, allow the
   reviewer to add a brand-new file. Under the hood reuse
   `Member\DocumentController::store` + `DocumentWorkflow` so the file still
   passes Project Head review and Officer approval, then auto-approve/fulfill
   the request when the document reaches `approved`. Link via
   `document_requests.document_id` (single-doc) or a pivot for many.
2. **Fast-track grant for admins only.** Admins may grant a share from a
   non-approved doc, with the existing `restricted` restriction retained. Least
   preferred; weakens the workflow invariant.

### 7.4 Give the granting committee control of its own grant

Add a member-facing ability, scoped to the committee that granted via a request:

- `can('release', $share)` for members of `document.owner` whose share has
  `source = committee_request` and a matching `request_id`.
- Actions: **release now** (delete/deactivate share) and **extend** (mirrors
  admin extend). Admins keep global override.
- Reuse the existing admin routes' logic in `DocumentRequests` so there is one
  code path.

### 7.5 Make executive visibility explicit

Decide and document one of:

- **Oversight read model (recommended):** executive admins see the request board
  and a read-only list of active cross-committee shares, but cannot share,
  revoke, or decide. Implemented as a policy branch + a scoped query; no new
  tables.
- **Status quo:** keep them excluded; add it to the roles doc as intentional.

### 7.6 Notifications

- Add a **requester-side expiry notice** ("your access to X expires in 24h" and
  "expired") alongside the holder reminder in `ExpireShares`.
- Add **stalled-request nudge** to the target committee when `due_at` passes.
- Keep channels database-first; add email only if the team wants it (all
  notification classes already implement `ShouldQueue` on the
  `notifications` queue, so adding `mail` is low-risk). `TODO: verify` mail
  transport is configured for this environment.

### 7.7 Bridge to `CommitteeRequest` (no merge)

Do not merge the tables. Instead add an optional link:

- `committee_requests.document_request_id` **or** a lightweight
  "attach document share to this operational request" action.
- This lets an assistance/tracking request be fulfilled with an actual document
  grant while keeping the operational lifecycle intact.

---

## 8. End-to-end workflow: CHEAR → CFIM

Concrete walk-through with real code paths. Scenario: **CHEAR needs CFIM's
approved financial statement.**

### 8.1 Happy path (request → approve → grant → expire)

1. **CHEAR member files the request.** `POST /member/requests`
   (`routes/web.php:96`) → `StoreAccessRequest` validates: target is a known
   committee and **not CHEAR's own**, type is published for CFIM, no duplicate
   open request with the same target + subject.
   → `DocumentRequests::createRequest` (`app/Services/DocumentRequests.php:23`)
   creates `kind=request`, `from_committee_key=chear`, `to_committee_key=cfim`,
   `status=pending`; writes `DocumentActivity::REQUESTED`; notifies **all CFIM
   members** via `RequestReceived` (database only).

2. **CFIM member reviews.** `/member/requests?tab=incoming`; `visibleTo` scopes
   to `to_committee_key ∈ keys`. `DocumentRequestPolicy::decide` allows any CFIM
   member **except the creator**.

3. **CFIM member approves with documents.**
   `POST /member/requests/{id}/decide` (`routes/web.php:98`) →
   `DecideAccessRequest` requires `document_ids` ≥ 1 for `approve`.
   `DocumentRequests::approve` (`:112`):
   - locks the request (`lockForUpdate`), re-checks `pending`;
   - `abort_unless($decider->belongsToCommittee('cfim'))`;
   - for each picked doc: must be `committee_key === 'cfim'`, **not
     `restricted`**, and `isApproved()`;
   - sets `status=approved`, `decided_by/decided_at`, `response_note`;
   - per doc: if CFIM already has an active share to CHEAR →
     `alreadySharedCount++` and a `duplicate_skipped` activity, else
     `grantShare(..., source=committee_request, expires_at=now+7d)`;
   - logs `SHARED` + `APPROVED`; notifies the CHEAR creator via `RequestDecided`.

4. **CHEAR can now download.** `Document::scopeVisibleTo` includes documents
   with an **active** share for `chear`. `DocumentPolicy::view` returns true via
   `committeeCanSee`. Download route `routes/web.php:90` streams the private
   file.

5. **Expiry.** `php artisan shares:expire` (daily) reminds **holders** one day
   before (`ShareExpiring`) and records `EXPIRED` activities. The share itself
   stops granting access the moment `expires_at` passes (`DocumentShare::scopeActive`).

### 8.2 Offer path (CFIM → CHEAR, no request)

CFIM member offers an approved own doc
(`POST /member/documents/{document}/offers`, `routes/web.php:97`) →
`createOffer` validates ownership + non-restricted + approved + `offer` policy,
creates `kind=offer` with `document_id`, notifies CHEAR via `OfferReceived`.
CHEAR accepts → `acceptOffer` grants `source=committee_offer` (7 days).

### 8.3 Decline / cancel

- **Decline:** reason required (`DecideAccessRequest`), no share created,
  neutral `RequestDecided(declined)`; nothing about doc existence is revealed.
- **Cancel:** creator (`cancel` ability) or admin, while pending.

### 8.4 Where this workflow breaks today

- **Step 3 dead-ends if CFIM has no approved document yet.** There is no
  "upload and fulfill"; the reviewer must abandon the request, upload, run the
  full workflow, then return. → the biggest fix.
- **After step 4, nothing marks the request done.** It stays `approved`
  forever; expiry is invisible to CHEAR.
- **Only an admin can extend/revoke** the CHEAR grant; CFIM cannot.
- **No SLA:** if CFIM ignores the request, nothing surfaces it beyond the bell.

---

## 9. Security, correctness, and conflict findings

Ordered by severity. None of these are catastrophic on their own; the system is
already defensive.

### 9.1 Correctness / robustness

1. **Admin Send is all-or-nothing across recipients.**
   `DocumentRequests::shareToCommittees` (`:307`) throws
   `DocumentTransitionException` if **any** selected committee already has an
   active share, aborting the whole transaction. Contrast `approve()`, which
   tolerates duplicates via `alreadySharedCount`. Choosing CFIM+CHEAR when CHEAR
   already has access fails the entire send. **Recommended:** match `approve()`'s
   skip-with-report semantics.

2. **Expiry reminder targets the holder, not the requester.**
   `ExpireShares` notifies `share->recipient` (direct) or
   `notifyCommittee($share->committee_key, ...)` — i.e., the committee that
   *holds* the grant, which for a request is the **requester**. Verify intent:
   the reminder is about *losing* access, so notifying the requester is
   correct; the gap is the absence of an expiry notice to the *granting*
   committee and of a "lapsed" notice to the requester. `TODO: verify` product
   intent for reminder audience.

3. **Unique index + nullable keys.** `document_shares` unique is
   `(document_id, committee_key)`
   (`2026_10_10_000004_create_document_shares_table.php`). User shares set
   `committee_key = null`; MySQL treats NULLs as distinct, so multiple user
   shares per document are allowed — intended. The app relies on the row lock +
   `active()` check rather than a partial index (documented in the service
   comment). Acceptable, but it is an application-level guard only.

4. **`grantShare` reuses an expired/revoked row.** When re-granting, the
   existing row is refreshed rather than duplicated — good for history, but the
   row's old `expires_at`/`source`/`request_id` are overwritten, so prior
   grant metadata is only recoverable from `DocumentActivity`. Acceptable;
   worth noting for auditability.

5. **Request duplicate guard is subject-exact.** `StoreAccessRequest` only
   blocks a duplicate when `subject` matches exactly. Minor spam vector; low
   risk given throttle `throttle:10,1` on store.

### 9.2 Authorization / visibility

6. **Executive admins see almost nothing** (Section 4). Not a vulnerability, but
   a governance blind spot and a conflict with a plausible oversight mandate.

7. **Admin override of a request does not bypass the restricted rule.**
   `approve()` explicitly notes "Restricted documents move only through Admin
   Send, never through request approval — not even as an admin override."
   This is a *strength*; flag it so nobody "fixes" it accidentally.

8. **`AdminSendRequest` restricts direct user shares to executive accounts**
   (`User::ADMIN_ROLE_EXECUTIVE`). Consistent and intentional.

9. **No CSRF/throttle gaps observed**: request store/decide are throttled
   (`routes/web.php:96-99`), downloads throttled, admin shares unthrottled but
   admin-gated. `TODO: verify` whether admin share/revoke should also be
   throttled for defense in depth.

### 9.3 Conflicts / duplicated concepts

10. **Two "request" systems** (`DocumentRequest` vs `CommitteeRequest`) with
    overlapping purpose and no link. Naming collision in views/controllers
    (`requests/*` vs `committee-requests/*`). Not a bug, but a discoverability
    and routing trap for new contributors and a product-clarity issue.

11. **`CommitteeRequest` has richer lifecycle than `DocumentRequest`.** The
    operational flow's `completed_at`/`resolution_notes`/`due_at`/override are
    exactly the missing pieces for document fulfillment. Mirror, don't rebuild.

### 9.4 Guest pipeline (reference only, not to be merged)

12. Prior guest audit found: no admin override/reassign for stalled guest
    workflows; no grant revocation; no failure notification; no fulfillment
    completion state. If internal and guest fulfillment are ever unified in a
    dashboard, these should be reconciled — but keep the delivery code paths
    separate per the brief.

---

## 10. Prioritized roadmap

### P0 — correctness & operational control (small, high leverage)

1. **Fulfillment completion state** on `DocumentRequest`
   (`fulfilled_at`, `fulfilled_by`, `resolution_note`), surfaced as a status
   chip. Additive migration.
   *Files:* new migration, `app/Models/DocumentRequest.php`,
   `app/Services/DocumentRequests.php`, `resources/views/requests/*`.
2. **Fix Admin Send batch semantics** to skip-and-report duplicates instead of
   aborting (`app/Services/DocumentRequests.php::shareToCommittees`).
   *Test:* extend `tests/Feature/RequestsTest.php`.
3. **Requester-side expiry + lapsed notices** in `ExpireShares`; consider a
   "lapsed" activity/notification.
   *Files:* `app/Console/Commands/ExpireShares.php`,
   `app/Notifications/ShareExpiring.php` (or a new notice).
4. **Request due date + overdue** mirroring `CommitteeRequest`.
   *Files:* migration, model, `Member\RequestController::index` (filter),
   `resources/views/requests/*`.

### P1 — request-to-fulfillment experience

5. **Upload-and-fulfill** inside the decide modal, reusing
   `DocumentController::store` + `DocumentWorkflow`, with auto-fulfill on
   approval. *Files:* `app/Http/Controllers/Member/RequestController.php`,
   `app/Http/Requests/Request/DecideAccessRequest.php`, new upload form in
   `resources/views/requests/_detail-modal.blade.php`,
   `app/Services/DocumentRequests.php`.
6. **Committee-controlled release/extend** for `source=committee_request`
   shares. *Files:* `DocumentRequestPolicy`/`DocumentPolicy` (new abilities),
   `App\Services\DocumentRequests` (reuse admin logic), member routes + views.
7. **Admin override/reassign + comments** for `DocumentRequest` mirroring
   `committee-requests.override` / `approval-assignee.update`.
   *Files:* `Member`/`Admin\RequestController`, `DocumentRequest` model,
   activity rendering.
8. **Executive oversight read-only view** (or documented exclusion).
   *Files:* policies, `Admin\RequestController::index`,
   `resources/views/admin/requests.blade.php`.

### P2 — cohesion & polish

9. **Link `CommitteeRequest` ↔ document fulfillment** (optional FK or attach
   action). *Files:* migration, both services/controllers, both detail modals.
10. **Request-specific document targeting** (pick a known doc instead of free
    text). *Files:* `StoreAccessRequest`, `DocumentRequest`, request form.
11. **Email channel** for request notifications (opt-in).
    *Files:* `app/Notifications/*` `via()`.
12. **Unify naming** in docs/UI (`Requests` vs `Committee requests`) and add a
    short "which request do I use?" helper. *Files:* views + `docs/agents/`.
13. **Failure-path notifications** client-side, and reveal manual "download
    failed" feedback. `TODO: verify` scope.

---

## 11. Specific files / components to change

| Area | File(s) |
| --- | --- |
| Request lifecycle fields | new migration; `app/Models/DocumentRequest.php` |
| Share/grant engine | `app/Services/DocumentRequests.php` (`grantShare`, `shareToCommittees`, `approve`, new `fulfill`) |
| Member request UI | `app/Http/Controllers/Member/RequestController.php`; `resources/views/member/requests.blade.php`; `resources/views/requests/_detail-modal.blade.php`; `resources/views/requests/_card.blade.php`; `resources/views/requests/_results.blade.php` |
| Admin request UI | `app/Http/Controllers/Admin/RequestController.php`; `resources/views/admin/requests.blade.php` |
| Members' doc page (offer, shared tab) | `app/Http/Controllers/Member/DocumentController.php`; `resources/views/member/documents.blade.php`; `resources/views/documents/_detail-modal.blade.php` |
| Admin doc page (send/revoke/extend) | `app/Http/Controllers/Admin/DocumentController.php`; `resources/views/admin/documents.blade.php` |
| Policies | `app/Policies/DocumentPolicy.php` (`offer`, `revoke`, new `release`/`extend`), `DocumentRequestPolicy.php` (new `fulfill`, `override`) |
| Form requests | `app/Http/Requests/Request/{StoreAccessRequest,DecideAccessRequest,StoreOfferRequest}.php` |
| Expiry | `app/Console/Commands/ExpireShares.php`; `app/Notifications/ShareExpiring.php` |
| Notifications | `app/Notifications/{RequestReceived,RequestDecided,OfferReceived}.php` |
| Operational bridge | `app/Services/CommitteeRequests.php`; `resources/views/committee-requests/_details.blade.php`; new `document_request_id` link |
| Tests | `tests/Feature/{RequestsTest,DocumentsTest,DocumentWorkflowTest}.php` (+ new fulfillment tests) |
| Docs | `docs/GUEST_REQUEST_WORKFLOW.md` (cross-ref), this file, `docs/agents/roles-and-policies.md` |

---

## 11a. Decisions recorded (2026-10-17)

Resolved by product owner before implementation:

- **Executive admins:** add **read-only oversight** of cross-committee requests and
  active shares (no share/revoke/decide).
- **Fulfillment semantics:** `approved` is *not* done — the **requester
  acknowledges receipt**, which flips the request to `fulfilled`.
- **Upload-and-fulfill:** keep the **full document workflow**; the request
  **auto-fulfills when the new document reaches `approved`** (P1).
- **Sequencing:** implement **P0 first**, then confirm before starting P1.

## 12. Open product questions (need decisions before P1)

1. **Executive admins:** deliberate exclusion, or should President/VPs get
   read-only oversight of cross-committee requests and shares?
2. **Fulfillment semantics:** is `approved` == done, or should the requester
   explicitly acknowledge receipt (`fulfilled`)?
3. **Upload-and-fulfill:** may a reviewer fast-track a new file, or must it
   always pass Project Head → Officer review first?
4. **Grant ownership:** may the granting committee release/extend its own
   request-sourced share, or stay admin-only?
5. **`CommitteeRequest` bridge:** should operational requests be able to attach
   an actual document share?
6. **Email:** is mail transport available/desired for request notifications?
7. **Guest audit doc:** should the earlier read-only guest-fulfillment audit be
   persisted as `docs/GUEST_DOCUMENT_FULFILLMENT_AUDIT.md` for the record?
8. **Guest roster card:** should `resources/views/guest-requests/roster.blade.php`
   (still a plain `x-ui.card`) get the Documents card treatment for consistency?

---

## 13. Verification notes

- Verified against source at the time of writing; no tests were run for this
  audit (read-only). Before implementing, run the narrow suite:
  `UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Feature/RequestsTest.php`
  and `...DocumentsTest.php`, then the full suite once at the end.
- Do **not** run the resetting browser harnesses (`tests/browser/*.mjs`) under
  the current no-destructive-migrations restriction.
- Format PHP with `vendor/bin/pint --dirty --format agent` after changes.
- UI work must follow the Documents card system
  (`resources/views/documents/_card.blade.php`) per the project conventions.
- `TODO: verify` items: mail transport; admin-share throttling; reminder
  audience intent; executive-admin exclusion intent.
