# UIM Phase 4 Public Document & Form Request Portal Design

**Status:** Proposed design; implementation not started

**Scope:** Public intake and controlled release for representatives of the seven directory-only Student Council committees.

**Repository baseline reviewed:** Laravel 13.35, PHP 8.5, MySQL, Blade/Tailwind-adjacent existing UI conventions, private local document storage, authenticated member/admin portals, and the completed Phase 3B workflow.

## 1. Design Goals and Non-Goals

Phase 4 adds a public request channel without creating UIM accounts for public requesters. A requester can identify an affiliated directory-only committee, ask for a published form or document type, explain the purpose, verify control of a contact address, and later track the request. An authorized internal officer decides whether to release specific documents.

The public channel is a separate bounded context. It must not turn a directory record into an operational committee, create a `User`, grant access to the member portal, or use the Phase 3B `committee_requests` state machine.

The design does not expose a public document inventory. It also does not make a submitted request an automatic entitlement to a file.

## 2. Existing System Findings

### 2.1 Document request workflow

Authenticated cross-committee requests use `document_requests` and the `DocumentRequests` service.

- Members submit from their current authenticated committee context.
- The request stores `kind`, `type`, `requested_item`, source and target committee keys, authenticated `created_by`, subject, purpose, optional reference number, status, decision actor, and response note.
- Pending requests can be approved, declined, cancelled, or accepted when they are offers.
- Approval accepts an explicit list of document IDs, verifies that every document belongs to the owning committee, rejects restricted documents, and creates expiring committee shares.
- The service locks the request row during decisions and records `DocumentActivity` rows.
- Existing notifications target authenticated `User` records.

This workflow cannot represent a public requester because `created_by` is a user foreign key and the notification/access model is account-based. It must remain unchanged for authenticated users.

### 2.2 Document approval and sharing

`DocumentRequests::approve()` creates or refreshes a `document_shares` row for each approved document and recipient committee. The current share identity is committee-based or executive-user-based. Shares have an optional expiry, a source, an optional request ID, and a sharing officer.

The existing `DocumentPolicy` and streamed download controllers assume an authenticated `User`. A public requester cannot safely be represented by `recipient_user_id`, and a directory-only committee is not a valid operational committee in `config/committees.php`. Reusing a normal committee share would grant access to every authenticated member of that committee and would not provide per-request revocation.

The existing admin send path can share restricted documents, while normal request approval explicitly cannot. Phase 4 needs an explicit public-release policy rather than inheriting either rule by accident.

### 2.3 Published CMS content

`SiteContent` stores draft and published JSON. `UimContent::publishedOf()` reads only the published value and caches it in non-testing environments. The public landing page consumes `UimContent::publishedPayload()`.

CMS committee records include:

- Operational records for `cfim`, `chear`, and `cads`, with forms such as `funds`, `assistance`, and `tracking`.
- Seven provisional directory-only records with stable IDs `directory-01` through `directory-07` and current abbreviations CAMS, CARESS, CAST, CCAPE, CDRRM, CORE, and CSDG.
- `directory_only = true`, no operational `form`, no head requirement, and no member workspace.

The CMS editor forces directory-only records to have no form value. The existing `requestTypeOptions()` method is designed for authenticated operational requests and currently derives a single committee form plus `Other`; it must not be used as the public catalog without an explicit public-catalog contract.

Phase 4 should add a dedicated CMS key, recommended as `public_request_catalog`, whose published payload contains only public-safe request categories. It must not be populated from `documents`, document titles, original filenames, restricted flags, or admin-only metadata.

### 2.4 Committee and directory records

There is no committee table. Operational committee identity is configuration/CMS-backed, and user membership is stored in `user_committee_assignments` with legacy fields on `users` retained as fallback. Directory-only committees are CMS records only.

The public form must validate the selected committee against the published CMS records where `directory_only` is true and where the stable ID is one of the seven approved IDs. It must not call `UimContent::knownCommitteeIds()` for this purpose because that method returns only the three operational config keys.

The committee ID and public label must be snapshotted onto the public request. A later CMS rename must not change historical audit meaning.

### 2.5 Authentication and authorization

The application has one `web` session guard backed by the `users` table. Account types are represented by `role`, `admin_role`, admin position, and committee assignments. Existing member/admin routes require `auth`; many admin capabilities additionally use policies or explicit administrative checks.

Phase 4 must not add a public user provider, guest `User` row, synthetic member, password, Google identity, session account, or committee assignment. Public request authorization is capability-based and request-scoped, not role-based.

### 2.6 Private storage and download controls

Documents are stored on the private `documents` disk under `storage/app/private/documents`. They are served through policy-checked streaming responses, not public URLs. Stored filenames are UUID-based, and uploads validate server-detected MIME type, extension, size, and hash.

This is a sound storage baseline. The public release endpoint must preserve private storage and stream only a document explicitly attached to an active public release grant.

### 2.7 Notifications

Request and Phase 3B notifications are database notifications delivered to authenticated users. Some notification classes are queued and use the `notifications` queue. Public requesters cannot receive database notifications because they have no `User` record.

Phase 4 should use email notifications or another configured contact channel for public request events. Public notification content must contain a safe reference and tracking link, not private document names or internal notes.

### 2.8 Public routes and landing page

The public home route renders `uim-alternative`. Its committee request controls currently render forms in JavaScript but are stubs: the request form endpoint is `/committees/unknown/requests`, and the script displays success without a live public submission route. The page already contains a CSRF meta tag and uses `fetch()` for the contact form.

Directory-only committees are rendered separately from the three operational panels and have no current request form. Phase 4 can add a distinct public portal link and a directory-only call to action without changing the existing operational form behavior.

Recommended public routes are named and separate:

```text
GET  /public/requests                         public.requests.create
POST /public/requests                         public.requests.store
GET  /public/requests/track                   public.requests.track.form
POST /public/requests/track                   public.requests.track.challenge
GET  /public/requests/{request}/status        public.requests.status
GET  /public/releases/{release}/download      public.releases.download
```

The status and download routes must use opaque capability tokens, not an integer request ID alone.

### 2.9 Phase 3B workflow and constraints

Phase 3B now uses `committee_requests` with pending stages `submitted`, `review`, and `approval`. Authority is configured per operational committee and stage. Final approval normally requires an active Member with an active `Facilitating Officer` assignment for the destination operational committee; Adviser override is explicit and audited.

Phase 3B deliberately excludes public intake and says the separate `document_requests` flow must remain separate. It also prefers named participants and authority holders over committee-wide notification fan-out.

Phase 4 must therefore:

- Use a new public-request workflow, not `committee_requests`.
- Not let directory-only committee membership or CMS presence satisfy operational assignment checks.
- Not assume that Phase 3B reviewer or Facilitating Officer rules are the right public-request approval rules.
- Define a separate public approval authority capability.
- Preserve all existing `committee_requests` routes, transitions, notifications, and data.

### 2.10 Baseline database observation

The repository migration history and `UIM_PHASE3B_IMPLEMENTATION_REPORT.md` describe the Phase 3B columns and authority tables. The live schema inspection performed during this design still showed the pre-Phase-3B shape for `committee_requests`. This indicates that the normal inspected database may not have all repository migrations applied; it is not a reason to alter existing tables in Phase 4. Phase 4 implementation must first verify migration state in each environment and must use additive migrations only.

## 3. Proposed Public Request Workflow

```text
Open public portal
  -> select directory-only committee
  -> select published request type or Other
  -> enter requester/contact/affiliation/purpose/consent
  -> submit with spam controls
  -> verify contact address
  -> request becomes verified and enters internal queue
  -> authorized officer reviews
  -> officer approves selected document(s), declines, or asks for clarification
  -> if approved, create scoped expiring public release grants
  -> requester receives a release link
  -> requester tracks status through a separate capability
```

### 3.1 Intake states

Use a public-specific state machine. Suggested states:

| State | Meaning |
|---|---|
| `pending_verification` | Intake passed validation but contact ownership is not verified. No internal review yet. |
| `verified` | Contact verification succeeded; eligible for internal review. |
| `in_review` | An authorized officer has claimed or opened the request. |
| `clarification_requested` | Internal review requires more information; no release exists. |
| `approved` | A decision approved one or more specific documents and release grants were created. |
| `declined` | Request was declined without revealing private inventory or reason details beyond the configured public message. |
| `expired` | Verification, tracking, or release capability expired, or the request passed its retention window. |
| `cancelled` | An authorized internal actor cancelled the request or the requester used a cancellation capability. |

The state transition service must lock the request row and use conditional updates. The public submission endpoint must not call `DocumentRequests::createRequest()`.

### 3.2 Intake fields

The form should collect:

- Requester full name.
- Email address as the primary verification channel.
- Optional mobile number, if the council elects to support SMS/manual callback.
- Affiliated directory-only committee, selected from a server-rendered allow-list.
- Affiliation description or role, such as representative, officer, or staff contact. This is free text and is not treated as authorization.
- Published request type/catalog entry.
- Required custom description when `Other` is selected.
- Purpose and minimum necessary context.
- Privacy consent checkbox with versioned consent text.
- Hidden honeypot and server-issued form nonce.

Do not request a student number or government ID by default. Such data increases privacy and breach impact without proving authority to receive a document.

### 3.3 Published public catalog

Recommended CMS payload:

```json
{
  "version": 1,
  "entries": [
    {
      "key": "directory-01.general-form",
      "label": "General committee form",
      "description": "Short public-safe description",
      "committee_ids": ["directory-01"],
      "active": true,
      "sort": 10
    },
    {
      "key": "other",
      "label": "Other",
      "description": "Describe the requested item",
      "committee_ids": ["*"],
      "active": true,
      "sort": 999
    }
  ]
}
```

The exact JSON shape can follow the existing `SiteContent` conventions, but the application must validate it before publication. The public form and POST validator must both resolve choices from `published` content at request time. Draft-only or deleted entries must be rejected even if a stale browser submits their key.

The stored request keeps the catalog key and label snapshot. If a catalog entry is later unpublished, existing requests remain auditable, but no new request may select it.

## 4. Database Schema and Relationships

### 4.1 `public_document_requests`

Create a new table rather than extending `document_requests`.

| Column | Type | Purpose |
|---|---|---|
| `id` | bigint primary key | Internal row identity; never public authentication. |
| `public_reference` | varchar(24), unique | Human-facing non-secret reference, generated with random bytes and collision checked. |
| `status` | varchar(32) | Public workflow state. |
| `requester_name` | varchar(160) | Submitted name. |
| `contact_email` | varchar(255) | Normalized delivery and verification address. |
| `contact_phone` | varchar(40), nullable | Optional contact number if enabled. |
| `committee_key` | varchar(60) | Snapshot of the seven directory-only CMS ID. |
| `committee_label_snapshot` | varchar(160) | Public label at submission time. |
| `affiliation` | varchar(160) | Requester's stated role/affiliation. |
| `catalog_key` | varchar(120) | Published public catalog entry key, or `other`. |
| `catalog_label_snapshot` | varchar(160) | Safe label at submission time. |
| `other_description` | text, nullable | Required only when catalog key is `other`. |
| `purpose` | text | Minimum necessary purpose. |
| `consent_version` | varchar(40) | Exact privacy notice/consent version accepted. |
| `consented_at` | timestamp | Consent time. |
| `verified_at` | timestamp, nullable | Contact verification time. |
| `claimed_by` | foreign key to `users`, nullable | Internal officer currently reviewing. |
| `claimed_at` | timestamp, nullable | Review claim time. |
| `decided_by` | foreign key to `users`, nullable | Internal decision actor. |
| `decided_at` | timestamp, nullable | Decision time. |
| `decision_note` | text, nullable | Internal note; never shown by default to requester. |
| `public_message` | text, nullable | Safe requester-facing message. |
| `expires_at` | timestamp, nullable | Retention/closure deadline, not a release expiry. |
| `created_at`, `updated_at` | timestamps | Standard timestamps. |

Suggested indexes:

- `public_reference` unique.
- `(status, created_at)` for internal queues.
- `(committee_key, status, created_at)` for committee filtering.
- `(contact_email, status, created_at)` only if duplicate detection needs it; protect access to this field.
- `expires_at` for pruning.

No foreign key should point from this table to `users` for the requester. `claimed_by` and `decided_by` are internal actors and may be nullable on delete.

### 4.2 `public_request_events`

Use an append-only event/audit table instead of placing the whole audit trail in JSON on the request.

| Column | Type | Purpose |
|---|---|---|
| `id` | bigint primary key | Event identity. |
| `public_document_request_id` | foreign key | Parent request. |
| `actor_user_id` | foreign key, nullable | Authenticated internal actor; null for system/requester events. |
| `event` | varchar(40) | `submitted`, `verification_sent`, `verified`, `claimed`, `clarification_requested`, `approved`, `declined`, `release_created`, `release_revoked`, etc. |
| `meta` | json/text | Safe IDs, status transitions, counts, and reason codes; no raw tokens or private document names. |
| `created_at` | timestamp | Event time. |

Index by `(public_document_request_id, created_at)` and `(actor_user_id, created_at)`.

### 4.3 `public_request_tokens`

Store capabilities as hashes, never plaintext tokens.

| Column | Type | Purpose |
|---|---|---|
| `id` | bigint primary key | Token row identity. |
| `public_document_request_id` | foreign key | Request scope. |
| `purpose` | varchar(32) | `verification`, `tracking`, or `cancellation`. |
| `token_hash` | char(64), unique | SHA-256 of a random 32-byte token. |
| `attempts` | unsigned integer | Verification attempt counter. |
| `expires_at` | timestamp | Short capability lifetime. |
| `used_at` | timestamp, nullable | For one-time verification tokens. |
| `revoked_at` | timestamp, nullable | Manual/system revocation. |
| `last_used_at` | timestamp, nullable | Audit/abuse detection. |
| timestamps | timestamps | Creation/update metadata. |

Use a random opaque token generated with `random_bytes(32)`. The reference may be shown alongside it but is never sufficient to query status or download a file.

### 4.4 `public_document_releases`

Each approved document receives a separate grant.

| Column | Type | Purpose |
|---|---|---|
| `id` | bigint primary key | Release identity. |
| `public_document_request_id` | foreign key | Parent approved request. |
| `document_id` | foreign key | Exactly one authorized private document. |
| `token_hash` | char(64), unique | Hash of the release capability token. |
| `download_name` | varchar(255) | Safe filename chosen at release time. |
| `expires_at` | timestamp | Short, explicit release lifetime. |
| `revoked_at` | timestamp, nullable | Immediate revocation marker. |
| `released_by` | foreign key to `users` | Internal approver/releaser. |
| `first_downloaded_at` | timestamp, nullable | Audit signal. |
| `download_count` | unsigned integer | Bounded usage counter. |
| timestamps | timestamps | Creation/update metadata. |

Add a unique constraint on `(public_document_request_id, document_id)` so the same decision cannot create duplicate active grants accidentally. If a new release is needed after revocation, create a new row or explicit version rather than silently broadening the old grant.

### 4.5 Relationships

```text
public_document_requests
  hasMany public_request_events
  hasMany public_request_tokens
  hasMany public_document_releases
  belongsTo users as claimed_by / decided_by (internal actors only)

public_document_releases
  belongsTo public_document_requests
  belongsTo documents
  belongsTo users as released_by

documents
  remains unchanged for internal ownership and private storage
```

Do not add a `public_requester_id` to `users`, `recipient_user_id` to represent a public person, or a `document_shares` row for the public release.

## 5. Identity Verification Strategy

### 5.1 Recommended baseline: email OTP plus opaque tracking capability

Use email verification as the default because it is inexpensive, works on a shared-host deployment, and proves control of the contact channel without creating an account.

1. The requester submits the form and accepts the privacy notice.
2. The server creates a `pending_verification` request and sends a short-lived one-time code or verification link to the normalized email address.
3. The email contains the human reference and a random capability token. The reference alone does nothing.
4. The requester enters the code or follows the link. The server verifies the hashed token, expiry, attempt limit, and request state, then marks the request `verified`.
5. The server sends a separate tracking link. That link contains another random capability token, not the verification token.
6. Every release notification contains a new or still-active tracking capability. Release download links use separate per-document release tokens.

Verification codes should be six digits generated with a cryptographically secure random source, expire in 10 minutes, allow at most five attempts, and invalidate after successful use. Links should use at least 32 random bytes and be stored hashed.

Email verification authenticates the contact address, not the requester's committee authority. Internal officers must still decide whether the requester is entitled to a document.

### 5.2 Optional manual verification

If the council cannot rely on email deliverability or needs stronger affiliation assurance, an authorized officer can mark a request verified after confirming the requester through an existing official committee contact. This action must require a reason and be recorded in `public_request_events`.

Do not automatically trust a sender address merely because it contains a school domain. Treat email domain matching as a signal for review, not as approval.

### 5.3 Options not recommended for the first release

| Option | Reason not chosen initially |
|---|---|
| Public requester accounts | Violates the no-account requirement and creates lifecycle/support burden. |
| Social login/Google login | Adds identity coupling and still does not prove committee authority. |
| SMS-only OTP | Costs money, introduces carrier delivery issues, and is unnecessary if official email is available. |
| Reference number plus surname | Guessable and unsuitable as authentication. |
| Uploading IDs | Excessive personal data and storage risk for this use case. |

## 6. Request Tracking Design

### 6.1 Reference and authentication separation

`public_reference` is for human support conversations and non-secret lookup display. It must be generated from cryptographically random bytes, formatted for readability, and never derived solely from an auto-increment ID or timestamp.

The tracking capability is the authentication factor. Store only its hash. A user who knows a reference but not the capability receives a neutral response and no status information.

### 6.2 Tracking access

The status page should show only:

- Reference number.
- Current high-level status.
- Submitted date and last updated date.
- Selected committee label snapshot.
- Selected request type label snapshot.
- Safe next step, such as “Check your email,” “Additional information is required,” or “A document is available.”
- Release links for active grants, without exposing unrelated documents.

Do not show internal actor names, internal notes, document titles before approval, other requester records, rejection rationale unless the council explicitly approves a safe message, or inventory counts.

For a tracking link, use a neutral 404/410 response for invalid, revoked, or expired capabilities. Do not distinguish “known request but wrong token” from “unknown request.” Rate-limit token attempts and record abuse signals without logging raw tokens.

### 6.3 Clarification loop

If an officer needs more information, the requester receives an email with the tracking capability and a narrowly scoped response form. The form may update purpose, affiliation explanation, or other description, but may not change the committee or catalog key after verification without creating an auditable re-verification event.

Clarification responses must be validated, length-limited, escaped in internal views, and included in the event history. No file release is possible while clarification is outstanding.

## 7. Approval and Document Release Design

### 7.1 Separate public approval authority

Create a dedicated authority boundary for this workflow. Recommended model:

- A new `public_request_authorities` table with `committee_key`, capability (`review` or `approve`), `user_id`, `active`, and timestamps; or a future generic authority table only if the client approves a broader authorization refactor.
- Only authenticated internal accounts can be configured.
- Authority is explicit and checked at action time.
- The request row is locked before claim, clarification, approval, decline, or release creation.
- A reviewer and final approver may be different people.
- Self-approval is prohibited when the internal actor's account or known contact is associated with the requester; the exact conflict rule requires client confirmation.

The application must not automatically grant public-request approval to all committee members, all Executive Admins, all Legacy Admins, or all Phase 3B reviewers. Advisers may be emergency overrides only if the client approves that policy, with reason and audit event.

### 7.2 Recommended approval sequence

1. A verified request appears in a dedicated internal public-requests queue.
2. An eligible reviewer claims it or an authorized officer is assigned.
3. The reviewer sees requester details, affiliation, purpose, safe catalog selection, and any clarification history. They do not get a public document inventory from the request itself.
4. The reviewer may request clarification, decline, or route the request to an authorized approver.
5. The approver sees a bounded picker of candidate documents they are authorized to release. The picker is an internal screen and is never sent to the requester.
6. The approver selects zero or more specific document IDs. The service reloads and locks the request, revalidates authority, confirms the request is still approvable, confirms each selected document exists and is not deleted, and applies the public-release policy to each document.
7. The service creates one `public_document_releases` row per selected document, each with its own expiry and token hash, records the decision and release events, and sends the requester a safe notification.
8. Revocation marks each release revoked and invalidates the capability. It must not depend on deleting or changing a `document_shares` row.

### 7.3 Restricted and confidential documents

The default policy should deny public release of `restricted = true` documents. If the council needs an exception, it must be an explicit Adviser-only release capability with a required reason, separate audit event, shorter expiry, and client-approved classification policy. Do not inherit the Admin Send exception silently.

No public request may release a document merely because the request is verified, approved in general, or associated with a committee. The release list is the authorization boundary.

### 7.4 External download endpoint

The endpoint should:

- Hash the presented token and find one active release by hash.
- Confirm `revoked_at` is null, `expires_at` is in the future, and the parent request is approved.
- Reload the document including soft-delete protection and confirm the stored file exists on the private disk.
- Stream the file through the existing private-disk pattern.
- Set `Content-Disposition` to the stored safe `download_name`, `X-Content-Type-Options: nosniff`, and no public cache for sensitive content.
- Increment bounded download audit fields without exposing the token.
- Return neutral not-found/expired behavior for invalid grants.

Do not use `Storage::url()`, a public disk, an unscoped document ID, or a direct file path from request input.

### 7.5 Reuse boundary

Reuse where safe:

- Existing `Document` model and private `documents` disk.
- Existing server-side MIME/storage assumptions.
- Existing `DocumentActivity` only if the activity model can represent a nullable authenticated actor and safe metadata without confusing internal and public release history; otherwise keep public events separate and add a linked safe activity.
- Existing notification queue/mail infrastructure.
- Existing policy/service style, row locking, route names, and Blade shell conventions.

Do not reuse directly:

- `DocumentRequests::createRequest()`.
- `DocumentRequest` for public intake.
- `document_shares` for external releases.
- Authenticated `DocumentPolicy::view()` as the only check for public downloads.
- Phase 3B `CommitteeRequest` transitions or authority configuration.

## 8. Authorization Matrix

| Capability | Public requester | Public reviewer | Public approver | Executive Admin | Adviser | Legacy Admin | Directory CMS editor |
|---|---|---|---|---|---|---|---|
| View public form | Yes | Yes | Yes | Yes | Yes | Yes | Yes |
| Submit request | Yes, guest only | No special bypass | No special bypass | No | No | No | No |
| Verify contact | Own request with valid capability | Manual verification if explicitly authorized | Manual verification if explicitly authorized | Client decision | Recommended override | No new authority | No |
| View public request details | Own request with valid tracking capability | Assigned/authorized queue scope | Assigned/authorized queue scope | Only if explicitly configured | Emergency/full scope if approved | No automatic new scope | No |
| Claim/review | No | Dedicated public-review authority | Only if also configured as reviewer | Only if configured | Emergency override if approved | No automatic authority | No |
| Request clarification | Respond to own request | Yes | Yes | If configured | Yes | No automatic authority | No |
| Approve/decline | No | No unless separately configured as approver | Yes, only when configured and request is in approvable state | Only if configured | Explicit override if approved | No automatic authority | No |
| Select release documents | No | No unless client explicitly permits | Yes, only through scoped picker | Only if configured | Explicit override if approved | No | No |
| Download released file | Own active release capability | No unless separately granted internal access | No unless separately granted internal access | No automatic public release access | No automatic public release access | No | No |
| Revoke/extend public release | No | No | Authorized release manager only | Explicitly configured | Yes if override policy permits | No automatic authority | No |
| Edit public catalog | No | No | No | Existing CMS authority | Existing CMS authority | Existing behavior only | Existing CMS authority |

**Unresolved client decision:** identify the exact internal officers who may review and approve public document requests. The recommended default is a dedicated Adviser-configured authority list per directory-only committee, with no automatic inheritance from Phase 3B. The client must decide whether these are Advisers, named Executive officers, named operational officers, or another group. Directory membership alone must not be treated as sufficient until an operational identity model exists.

## 9. UI and Page Structure

### 9.1 Public landing-page integration

Add one clearly labeled action in the existing public design system, preferably near the directory section and footer:

- “Request a form or document” for the public portal.
- “Track an existing request” as a secondary action.

Do not turn the seven directory cards into internal workspace links. The call to action should make the separation clear: “For representatives of directory committees; no UIM account required.”

### 9.2 Public request page

Recommended structure:

1. Header with CHS SC · UIM branding and a return-to-directory link.
2. Short explanation of what can be requested and that approval is not automatic.
3. Committee selector showing only the seven directory-only published records.
4. Request type selector populated after committee selection from the published catalog.
5. `Other` conditional description field.
6. Requester identity and contact fields.
7. Affiliation and purpose fields.
8. Privacy notice, consent version, and contact-verification explanation.
9. Honeypot and accessible spam challenge if used.
10. Submit button with disabled/loading state and server-error recovery.

Use server-rendered values for initial safety and progressively enhance the dependent catalog selector. The server remains authoritative.

### 9.3 Verification and success pages

The verification page should accept a code, show no sensitive request details until successful, and provide bounded retry/resend actions. The success page should show the reference and instruct the requester to use the emailed tracking link.

Never display a release token in browser history, analytics payloads, console logs, or a third-party URL.

### 9.4 Internal public-request queue

Add a separate internal navigation item such as “Public Requests.” It should include:

- Status and committee filters.
- Paginated queue.
- Safe reference, committee, request type, submitted/verified dates, and current owner.
- Claim/review actions based on policy.
- Request detail screen with requester data restricted to authorized actors.
- Bounded document picker that hides restricted documents unless an explicit policy permits them.
- Approval confirmation listing the exact documents selected.
- Release status, expiry, and revoke controls.

Do not merge this queue into the existing “Requests” page without a clearly separate tab and authorization path. Existing `/admin/requests` is the authenticated `document_requests` workflow and must retain its behavior.

### 9.5 Mobile and accessibility

Follow existing Blade shell, color tokens, typography, card, field, modal, and button conventions. On mobile:

- Use one-column fields and full-width actions.
- Keep error messages adjacent to fields and announced through `aria-describedby`/alert semantics.
- Avoid horizontal document pickers; use stacked rows with checkboxes.
- Keep tracking and download actions large enough for touch.
- Preserve focus management and reduced-motion behavior already used by the landing page.

## 10. Security and Privacy Controls

### 10.1 Input and request safety

- Use a dedicated Form Request with `authorize(): true` only because the route is public; all business authorization belongs in the service/policy.
- Allow-list the seven directory IDs and published catalog keys.
- Revalidate `directory_only`, publication state, active catalog state, and `Other` rules on POST.
- Normalize email for duplicate detection and verification, but preserve only the minimum necessary raw value.
- Enforce strict maximum lengths on every field and plain-text output.
- Escape requester content in internal Blade views and notification templates.
- Do not use request fields in SQL fragments, routes, storage paths, mail headers, or HTML without framework escaping/validation.
- Keep CSRF enabled for browser form POSTs.

### 10.2 Spam and abuse protection

- Add route throttles for page loads, submission, verification, resend, tracking challenge, and download attempts.
- Use layered limits: IP plus normalized email plus a form nonce, with conservative thresholds suitable for a small council site.
- Add a hidden honeypot field that must remain empty.
- Add a minimum form completion interval or signed nonce to reject scripted bursts, without blocking assistive technology users.
- Use a challenge such as Turnstile only if the spam volume warrants a third-party dependency and the client accepts the privacy trade-off.
- Queue email delivery and cap resend frequency.
- Detect repeated duplicate submissions and return a neutral message rather than revealing the existing request's status.

### 10.3 Duplicate safeguards

At the application boundary, reject or coalesce an unexpired open request when normalized contact, committee, catalog key, and a normalized purpose/request fingerprint match within a configurable period. Do not use name alone.

Recommended implementation:

- Store a keyed HMAC fingerprint, not a raw hash that allows offline guessing, using an environment secret.
- Include normalized contact email, committee ID, catalog key, and a normalized subject/purpose digest.
- Add a short-window uniqueness or lock strategy around creation to prevent concurrent duplicate inserts.
- Return a generic response: “A similar request is already being processed. Check your email or contact the council if you need help.”

### 10.4 Capability security

- Generate all verification, tracking, and release tokens with cryptographically secure random bytes.
- Store only hashes; never log raw token values.
- Separate token purposes and hashes so a tracking token cannot download a file.
- Expire and revoke tokens independently.
- Use single-use verification tokens and bounded verification attempts.
- Apply constant-time comparison where a direct comparison is needed.
- Avoid referrer leakage with same-origin pages, conservative `Referrer-Policy`, and no third-party analytics on token pages.
- Do not include token values in email subject lines, logs, activity metadata, or support exports.

### 10.5 Privacy and retention

Collect only the name, contact, affiliation, purpose, consent, and verification data needed for the workflow. Publish a short privacy notice that states:

- Why the council collects the information.
- Who can access it internally.
- How long open, declined, and completed requests are retained.
- How to request correction or deletion, subject to audit/legal needs.
- That document release is reviewed and not guaranteed.

Add scheduled pruning for expired tokens and requests past the approved retention period. Before deleting a request, revoke all releases and retain only the minimum audit record required by the client's retention policy.

### 10.6 Auditability

Record submission, verification, manual verification, claim, reassignment, clarification, approval, decline, each document release, download, revoke, expiry, and administrative override. Store actor IDs and stable document IDs internally, but never place private document names or raw capabilities in public messages or logs.

## 11. Performance and Hosting Considerations

The expected scale is small, so a Laravel-native design on inexpensive hosting is appropriate. Avoid introducing a separate service or workflow engine.

- Use pagination for the internal public queue and bounded document pickers.
- Select only fields needed for public pages and queue rows.
- Cache the published public catalog and seven committee allow-list with the existing CMS cache invalidation path.
- Invalidate the cache whenever CMS content is saved/published.
- Queue verification, decision, release, and revocation emails on the existing notifications/mail queue.
- Use `afterCommit()` for notifications so a failed transaction cannot send a false approval or release message.
- Add indexes described above and measure duplicate-fingerprint queries with `EXPLAIN`.
- Use database locks only around request creation/transition and release creation; do not hold a lock while sending email or streaming a file.
- Keep download streaming synchronous but make the database check small and indexed.
- Add a scheduler command for token pruning, expired release marking, and optional retention cleanup. Use overlap protection if the hosting scheduler can run concurrently.
- Verify a real queue worker and `schedule:run` process exist in the deployment environment. The Phase 3B report confirms code behavior but does not claim production capacity.

No VPS is required solely for Phase 4. Reconsider hosting only after measuring queue latency, PHP worker saturation, database contention, storage I/O, or email provider limits.

## 12. Migration and Compatibility Plan

1. Confirm the target environments have the existing repository migrations applied, including Phase 3B migrations, without changing historical data.
2. Add the dedicated published CMS key and validation rules in an additive content migration/seed path. Keep the catalog empty or disabled until the client publishes approved entries.
3. Add only new public tables and indexes. Do not alter existing `document_requests`, `committee_requests`, `documents`, `document_shares`, `users`, or `user_committee_assignments` semantics.
4. Add models, services, policies, controllers, routes, notifications, and views under separate public-request names.
5. Keep the existing authenticated member request routes and `DocumentRequests` service unchanged except for narrowly scoped shared infrastructure improvements that pass regression tests.
6. Keep the existing Phase 3B `committee_requests` routes, stage transitions, authority configuration, and `Submissions` navigation unchanged.
7. Add a separate internal public-request navigation and queue. Do not mix public rows into the existing authenticated request list by default.
8. Deploy the catalog disabled, verify migrations, then publish a small set of safe catalog entries.
9. Run supervised UAT with one request per directory-only committee, one `Other` request, one decline, one clarification, one partial approval, one revocation, and one expired link.
10. Enable the public call to action only after the email provider, queue, scheduler, release policy, retention period, and approving officers are confirmed.

Rollback is additive: disable the public route/call to action, revoke active public releases, stop public email jobs, and leave authenticated document and Phase 3B data untouched.

## 13. Implementation Sequence

1. Resolve client decisions in Section 15.
2. Define and validate the published public request catalog payload.
3. Add schema migrations for requests, events, capabilities, releases, and any dedicated authority rows.
4. Add model constants, casts, relationships, scopes, and factories.
5. Implement the public catalog/committee resolver with fail-closed validation and caching.
6. Implement public intake Form Request, duplicate lock/fingerprint service, and verification token service.
7. Add public routes, Blade pages, mobile states, and landing-page links.
8. Implement email verification and public tracking capabilities.
9. Implement internal public-request authorization and queue, keeping reviewer/approver decisions separate from Phase 3B.
10. Implement locked approval and per-document release creation.
11. Implement release download, expiry, revocation, audit events, and pruning command.
12. Add queued notifications with `afterCommit()` and failure handling.
13. Add regression tests for existing authenticated requests, shares, Phase 3B submissions, and private storage.
14. Run focused tests, full PHPUnit, Pint for any PHP changes, build verification, and authenticated/public browser checks.
15. Complete client UAT and enable the public landing-page call to action.

## 14. Testing Strategy

### 14.1 Public intake

- Guest can load the form.
- Only the seven published directory-only committees are selectable.
- Operational committees, unknown IDs, unpublished IDs, and changed draft-only records are rejected.
- Only active published catalog entries are accepted.
- `Other` requires a bounded custom description; non-`Other` requests reject unexpected custom descriptions.
- Required name, email, affiliation, purpose, and consent validation works.
- Invalid email, oversized input, malformed Unicode/control content, and missing CSRF fail safely.
- Honeypot, nonce, route throttles, and duplicate safeguards work.
- No `User` row, authenticated session, operational assignment, `document_request`, or `committee_request` is created.

### 14.2 Verification and tracking

- Correct OTP/capability verifies once and wrong/expired/reused tokens fail.
- Attempt limits and resend throttles work.
- Reference alone cannot reveal status.
- Tracking capability shows only the requester's own safe status.
- Invalid tokens return neutral not-found/expired behavior.
- Clarification responses do not change committee/catalog without explicit re-verification.
- Token values never appear in logs, database events, notifications, or analytics payloads.

### 14.3 Authorization

- Unconfigured authenticated users cannot view, claim, decide, release, or revoke public requests.
- Configured reviewers cannot approve unless also authorized for approval.
- Approvers cannot act on another committee's request unless explicitly scoped.
- Executive and Legacy Admin behavior matches the client-approved matrix; no implicit new privilege is created.
- Adviser override requires a reason and creates an audit event.
- A stale browser action fails after another actor changes the request state.
- Requester/account separation remains intact.

### 14.4 Document release

- Approval creates grants only for the exact selected document IDs.
- A restricted or deleted document is rejected according to the approved policy.
- A public release cannot create or overwrite a normal `document_shares` row.
- One release token cannot download a different document.
- Expiry and revocation immediately prevent download.
- Private disk files remain unreachable through public paths.
- Download response has safe filename and `nosniff` headers.
- Download events are recorded without token leakage.

### 14.5 Compatibility and regression

- Existing member request creation, approval, decline, cancellation, and notifications still pass.
- Existing `document_shares` expiry/revoke behavior still passes.
- Existing restricted-document rules remain unchanged.
- Phase 3B submit/review/approval/override behavior remains unchanged.
- Directory-only committees remain excluded from operational routes and authority configuration.
- CMS draft preview and publish behavior remain unchanged.
- Public pages remain responsive and keyboard/screen-reader usable.

### 14.6 Browser and operational verification

Test at mobile and desktop widths, including:

- Public form submission and validation errors.
- Email verification and status tracking.
- Clarification response.
- Internal review and exact-document approval.
- Release download, expiry, and revoke.
- Direct URL access by unauthenticated users and wrong capabilities.
- Existing authenticated member/admin flows after Phase 4 routes are enabled.

## 15. Decisions Requiring Client Confirmation

1. Which internal officers may review public requests for each of the seven directory-only committees?
2. Which internal officers may make the final approval decision and select documents for release?
3. Should those officers be configured per committee and capability by an Adviser, or should a fixed council-wide group approve all public requests?
4. Should public release of `restricted` documents always be prohibited, or is there an Adviser-only exception with a reason, shorter expiry, and explicit audit requirement?
5. What is the authoritative public catalog: one catalog shared by all seven committees, committee-specific entries, or both?
6. Are the current seven IDs and abbreviations confirmed, or should the portal use different stable IDs after client verification? Existing IDs should not be changed casually once requests exist.
7. Is email OTP sufficient, or must some requests require manual confirmation through an official council contact or SMS?
8. Should a requester be allowed to submit multiple concurrent requests for the same catalog item, and what duplicate window should apply?
9. Should requesters be allowed to cancel a verified request, and should cancellation be available after approval but before download?
10. What requester-facing message is allowed for declines: neutral “not approved,” a safe reason category, or no explanation beyond status?
11. What is the maximum release lifetime and maximum download count for public files?
12. Should a public release be one-time download, multi-download until expiry, or configurable per catalog entry/document class?
13. What privacy notice, consent wording, retention period, and deletion/correction process should be adopted?
14. Which email sender/provider and queue process are approved for inexpensive hosting?
15. Should public requests be visible to all configured reviewers for a committee or assigned to one named officer at a time?
16. Should internal officers see the requester's email and phone by default, or only after claiming the request?
17. Is a dedicated public-request queue acceptable, or must it appear as a distinct tab inside the existing admin Requests navigation while preserving separate authorization and data queries?

## 16. Summary Recommendation

Implement Phase 4 as a small, additive Laravel-native public-request subsystem:

- Keep public request rows separate from `document_requests` and `committee_requests`.
- Use published CMS catalog entries and the seven directory-only committee IDs as the only public choices.
- Verify contact ownership with short-lived email OTP/capabilities; never use a reference number as authentication.
- Configure explicit public review/approval authority rather than inheriting Phase 3B rules.
- Approve and release exact document IDs only after a locked, authorized decision.
- Use hashed, scoped, expiring, revocable per-document release capabilities instead of `document_shares`.
- Continue serving files from the private disk through a dedicated authorization check.
- Queue safe email notifications after commit, audit every security-relevant transition, and prune expired data according to client policy.
- Keep authenticated member document requests, document sharing, account authorization, and Phase 3B operational submissions unchanged.

This meets the public-access goal without creating UIM accounts, exposing internal inventories, granting directory committees internal workspaces, or weakening the existing document confidentiality model.
