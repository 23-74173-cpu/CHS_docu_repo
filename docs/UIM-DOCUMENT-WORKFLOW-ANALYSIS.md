# CHS SC · UIM — Document Workflow and Access Control Analysis

**Scope:** read-only source analysis of the implementation present in this checkout on 7 November 2026. No database/runtime behavior was exercised. Source code is authoritative; Graphify was used to find dependency paths, then checked against the source.

## Executive summary

The system already has a member-facing document access-request flow. An eligible member requests access from another committee; a member of that target committee chooses approved, non-restricted documents; approval creates a committee-scoped share that expires by default after seven days. The requester does not create the grant directly.

This is close to the proposed model, but not equivalent. The request form does not let a member discover or identify a private, unshared document: its optional specific-document selector is limited to documents already visible to the requester. Requests can instead describe a need and let the owner committee select the file(s). Also, any target-committee member can decide a request today; the Project Head / Facilitating Officer authorities are not used for this workflow.

The application also has a separate Adviser/legacy-admin **Admin Send** path that grants approved documents directly to committees or executive-admin users without recipient approval. It permits restricted documents and no-expiry grants. Members cannot directly share a document with another committee. Members can make a proactive one-document **offer**, which still requires recipient acceptance.

**Recommendation: retain both for distinct use cases.** Use access requests as the normal member-to-member route. Keep Admin Send as an explicitly governed administrative exception (including restricted-document and executive-user delivery) unless the owner decides to remove those use cases. Keep offers only if proactive, recipient-accepted sharing is desired. Before changing permissions, decide whether designated workflow authorities should replace the current “any target committee member” decision rule and whether discovery may expose private document metadata.

## 1. Current workflows

### 1.1 Document upload, review, approval, and availability

```mermaid
stateDiagram-v2
    [*] --> draft: upload bytes; create v1
    draft --> pending_review: uploader submits
    pending_review --> pending_approval: Project Head forwards
    pending_review --> revision_required: Project Head returns with feedback
    revision_required --> pending_review: uploader resubmits
    pending_approval --> approved: Facilitating Officer approves
    pending_approval --> pending_review: Facilitating Officer returns with feedback
    pending_approval --> rejected: Facilitating Officer rejects with feedback
    revision_required --> draft: uploader creates a controlled revision
    approved --> draft: controlled revision creates a new version
    rejected --> draft: controlled revision / fresh re-upload
    note right of approved: Approved bytes become eligible for external share/request approval
```

**Initiator and roles.** A member uploads into the acting committee selected by `CommitteeContext`; the committee key is not trusted from the form. The uploader submits their own draft. A configured Project Head member (not the uploader) reviews it and either forwards it or returns it for revision. A configured Facilitating Officer member (not the uploader) makes the final approve, return-to-review, or reject decision. Adviser/legacy admin accounts bypass committee scoping for ordinary transition checks; only the Adviser can use the separate emergency override, with a reason, on non-terminal documents. The service can route a stage to the Adviser when separation of duties leaves no eligible reviewer/approver.

**Availability and files.** Upload validation applies the configured extension/MIME/size rules and writes to private `documents` storage. The document row starts `draft`; version 1 is recorded separately. The owning committee can see and download its own documents at every status. External committee recipients can see a document only through an active share and can download only the approved version pinned to that grant. `DocumentWorkflow::approve` marks the current version approved. A later revision creates a new immutable version with no inherited approval; it resets the document to draft while existing external grants remain pinned to the older approved version.

**Records and notification.** Each state change writes `document_status_histories` and a `document_activities` event. `DocumentWorkflowUpdated` notifications go to the next-stage authorities or uploader as appropriate. Ownership (`committee_key`, uploader) is not changed by review.

**Primary implementation:** [`routes/web.php`](../routes/web.php) (`member.documents.*`, `admin.documents.*`); [`Member/DocumentController.php`](../app/Http/Controllers/Member/DocumentController.php), [`Admin/DocumentController.php`](../app/Http/Controllers/Admin/DocumentController.php); [`DocumentWorkflow.php`](../app/Services/DocumentWorkflow.php), [`DocumentVersions.php`](../app/Services/DocumentVersions.php), [`DocumentPolicy.php`](../app/Policies/DocumentPolicy.php), [`CommitteeWorkflowAuthorities.php`](../app/Services/CommitteeWorkflowAuthorities.php); [`Document.php`](../app/Models/Document.php), [`DocumentVersion.php`](../app/Models/DocumentVersion.php), [`DocumentStatusHistory.php`](../app/Models/DocumentStatusHistory.php), [`DocumentActivity.php`](../app/Models/DocumentActivity.php). Statuses are defined in [`DocumentStatus.php`](../app/Enums/DocumentStatus.php). Core tables originate in migrations [`create_documents_table`](../database/migrations/2026_10_10_000003_create_documents_table.php) and later workflow/version migrations.

### 1.2 Document management, ownership, folders, and versions

- A document belongs to one committee and has one uploader/owner identity. Metadata edits and deletes are limited to the uploader or scoped administrator; restore does not recreate grants.
- Revisions are new `document_versions` records with unique stored paths, hashes, uploader, and optional note. Prior bytes and approvals remain recorded. Downloads stream from private storage after policy checks; there are no public document URLs.
- Committee, personal, and shared folders organize files. Committee folder access follows active committee assignment. Personal folders are owner-only. Folders can nest to the configured depth and can be archived/restored. `folder_placements` provide personal “My folders” organization without changing document ownership.
- `documents.folder_id` is an organizational pointer. A folder grant is not a document grant, and a document share is not a folder grant. Folder/document authorization is evaluated separately by `FolderAccess` and `DocumentPolicy`.
- Same-scope folder moves preserve document owner, status, shares, bytes/hash, and version history; they update organization and write activity. Archived folder paths are not normal destinations.

**Primary implementation:** [`FolderController.php`](../app/Http/Controllers/FolderController.php), [`FolderService.php`](../app/Services/FolderService.php), [`FolderAccess.php`](../app/Services/FolderAccess.php), [`FolderPolicy.php`](../app/Policies/FolderPolicy.php), [`Folder.php`](../app/Models/Folder.php), [`FolderGrant.php`](../app/Models/FolderGrant.php), [`FolderPlacement.php`](../app/Models/FolderPlacement.php), [`FolderActivity.php`](../app/Models/FolderActivity.php). Tables are introduced by [`create_folders_table`](../database/migrations/2026_10_24_010000_create_folders_table.php) and [`personal_ownership_and_folder_placements`](../database/migrations/2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php).

### 1.3 Cross-committee document sharing

```mermaid
flowchart LR
    A[Adviser or legacy admin] -->|Admin Send: approved document; choose committees and/or executive users| B[DocumentShare grant]
    B --> C[Active recipient access]
    D[Member of source committee] -->|propose one approved, non-restricted document| E[Offer: pending]
    E -->|recipient committee accepts| B2[7-day committee grant]
    E -->|recipient declines| F[No grant]
    G[Member of requesting committee] -->|document access request| H[Target committee decides and selects files]
    H -->|approve| B3[7-day committee grant per selected file]
    H -->|decline| F
```

**Admin Send (direct grant).** The Admin documents routes expose send, committee revoke, executive-user revoke, and committee expiry-change endpoints. `DocumentPolicy::share` limits it to Adviser/legacy-admin bypass accounts and approved documents. The controller can grant to any configured committee except the owner committee, and to executive-admin users. Restricted documents are allowed on this path. Expiry is chosen by the sender; default is seven days, but `no_expiry` is supported. Active recipients are skipped, not refreshed. The recipient is notified. Share creation writes document activity; grant changes/revocation pass through protected-action handling and security-audit events. Direct user grants are for executive accounts, not arbitrary individual members.

**Member offers.** A member of the owning committee can offer an approved, non-restricted document to another committee. The recipient committee accepts or declines. Acceptance creates the same type of seven-day committee-level grant, tagged with offer provenance and request id. An offer is a proactive proposal for one known file; it is not an access request.

**Grant mechanics.** `document_shares` relates a document to either a committee (`committee_key`) or an executive recipient (`recipient_user_id`), with `shared_by`, source, optional request id, optional expiry, and pinned approved `document_version_id`. Active means no expiry or expiry in the future. The daily `shares:expire` job sends reminders, records expiry activity, and notifies relevant parties; authorization stops immediately when `expires_at` passes even before the job records it. Admin revocation deletes the grant row through the protected action path; request-grant revocation sets expiry to now. In either case the audit/activity record is retained. Expired committee grants can be re-granted.

**Primary implementation:** Admin routes in [`routes/web.php`](../routes/web.php); [`Admin/DocumentController.php`](../app/Http/Controllers/Admin/DocumentController.php); [`DocumentRequests.php`](../app/Services/DocumentRequests.php) (`shareToCommittees`, `shareToUsers`, `grantShare`); [`ProtectedDocumentShares.php`](../app/Services/ProtectedDocumentShares.php); [`DocumentPolicy.php`](../app/Policies/DocumentPolicy.php); [`DocumentShare.php`](../app/Models/DocumentShare.php); [`ExpireShares.php`](../app/Console/Commands/ExpireShares.php). Initial share schema: [`create_document_shares_table`](../database/migrations/2026_10_10_000004_create_document_shares_table.php), with expiry/source, recipient, and version-link migrations.

### 1.4 Document access requests

```mermaid
sequenceDiagram
    actor R as Requesting committee member
    participant S as UIM request service
    actor O as Target committee member
    participant G as DocumentShare
    R->>S: Submit target committee, subject, purpose, optional known document and due date
    S->>S: Store pending request; notify target committee
    O->>S: Approve with one or more own approved, non-restricted documents
    alt Request approved
        S->>G: Create committee grant(s), default 7-day expiry, request provenance
        S-->>R: Notify decision and document delivery
    else Declined or cancelled
        S->>S: Store terminal request status; create no new grant
        S-->>R: Notify decline (cancellation is recorded)
    end
    Note over R,G: Grant expiry/revocation is separate from request status; receipt confirmation is optional and separate.
```

**Initiation and discovery.** Any member with an active committee assignment may submit a request from Requests. The target must be a known committee other than the member’s own. The form supports general document access, published request types, an “Other” description, purpose, optional reference and due date. An optional `requested_document_id` must be an approved, non-restricted document already visible to the requester and already shared with the requester’s acting committee. Therefore it cannot identify an unseen private document. Without that, the request is descriptive; the target reviewer chooses the actual file(s).

**Approval boundary.** The request is visible to members of either involved committee and administrators. Any member of the target committee can approve or decline, except the creator cannot decide their own request. There is no Project Head/Facilitating Officer authority requirement for this workflow. On approval, the target-side reviewer chooses one or more approved, non-restricted files owned by the target committee; `DocumentRequests::approve` creates a committee-level share for the requester’s committee, tagged `committee_request`, pinned to the approved version, and expiring after configured `documents.share_expiry_days` (default behavior is seven days). Restricted files are not eligible. A selected file is checked against the target owning committee, but the current service does not require it to equal the optional `requested_document_id`.

**Statuses, fulfillment, and records.** Request/offer status is `pending → approved | declined | cancelled`. An optional `due_at` is a requested-by date; no automatic request-expiry transition was found. Request, approval, decline, and cancellation events write `DocumentActivity`; new requests notify the receiving committee and decisions notify the creator. The cancellation path has no separate recipient notification in the service. The approver’s note and delivered document ids/timestamps are stored. The receiving committee can separately confirm receipt; this records fulfillment and does not change the share expiry. If a request is linked to an upload as `fulfillment_request_id`, upload approval may auto-deliver it only after the document has fully passed document approval.

**Revocation/extension.** Request-created grants can be revoked or extended independently of the approved request. Extension is bounded to 1–30 days. Grant management is limited to the target/owning committee under the acting-committee context, or sensitive administrators. Expiry and reminders are handled by `shares:expire`; request status remains approved after its grant expires.

**Primary implementation:** Member/Admin request routes in [`routes/web.php`](../routes/web.php); [`Member/RequestController.php`](../app/Http/Controllers/Member/RequestController.php), [`Admin/RequestController.php`](../app/Http/Controllers/Admin/RequestController.php); [`StoreAccessRequest.php`](../app/Http/Requests/Request/StoreAccessRequest.php), [`DocumentRequests.php`](../app/Services/DocumentRequests.php); [`DocumentRequestPolicy.php`](../app/Policies/DocumentRequestPolicy.php); [`DocumentRequest.php`](../app/Models/DocumentRequest.php), [`DocumentShare.php`](../app/Models/DocumentShare.php). Schema: [`create_document_requests_table`](../database/migrations/2026_10_10_000007_create_document_requests_table.php) plus later requested-item, due/fulfillment, and version-link migrations.

### 1.5 Committee requests (operational submissions)

```mermaid
stateDiagram-v2
    [*] --> pending_submitted: member/admin submits
    pending_submitted --> pending_review: configured Project Head claims
    pending_review --> pending_approval: reviewer completes; assigns configured Facilitating Officer
    pending_approval --> approved: assigned Facilitating Officer approves
    pending_approval --> declined: assigned Facilitating Officer declines
    approved --> completed: authorized committee member records resolution
    pending_submitted --> cancelled: creator or Adviser cancels
    pending_review --> cancelled: creator or Adviser cancels
    pending_approval --> cancelled: creator or Adviser cancels
```

The status column is `pending`, `approved`, `declined`, or `cancelled`; `workflow_stage` carries `submitted`, `review`, or `approval` while pending. Members with a committee and admins may submit to a configured committee. The operational form can include a private attachment. Committee Requests can also be imported through the configured signed Google Forms integration (`pipeline=committee`); imported records have no UIM creator account but enter the same `pending/submitted` workflow. An active configured Project Head member claims and reviews; they cannot be the creator. On completion, they select a different active configured Facilitating Officer, and the system snapshots that assignment. The assigned FO makes the final decision; the creator/reviewer separation is enforced. Superadmin/Adviser can perform a reasoned emergency override and reassign workflow authorities. Approval does not itself complete fulfillment: an authorized committee member records `completed_at` and resolution notes later.

Clarification/comments and workflow assignment are activity-logged. Clarification during approval can return the item to review. `CommitteeRequestActivity` records transitions and notes; participants receive database notifications and the requester receives decision email. Optional links to a document request are metadata links only and do not themselves grant document access. This is a distinct operational workflow, not a document access request.

**Primary implementation:** `member.committee-requests.*` and `admin.committee-requests.*` in [`routes/web.php`](../routes/web.php); [`Member/CommitteeRequestController.php`](../app/Http/Controllers/Member/CommitteeRequestController.php), [`Admin/CommitteeRequestController.php`](../app/Http/Controllers/Admin/CommitteeRequestController.php); [`CommitteeRequests.php`](../app/Services/CommitteeRequests.php), [`CommitteeImports.php`](../app/Services/CommitteeImports.php), [`CommitteeWorkflowAuthorities.php`](../app/Services/CommitteeWorkflowAuthorities.php); [`CommitteeRequestPolicy.php`](../app/Policies/CommitteeRequestPolicy.php); [`CommitteeRequest.php`](../app/Models/CommitteeRequest.php), [`CommitteeRequestActivity.php`](../app/Models/CommitteeRequestActivity.php), [`CommitteeWorkflowAuthority.php`](../app/Models/CommitteeWorkflowAuthority.php), [`UserCommitteeAssignment.php`](../app/Models/UserCommitteeAssignment.php). Schema starts at [`create_committee_requests_table`](../database/migrations/2026_10_11_051133_create_committee_requests_table.php).

### 1.6 Guest document requests and delivery

```mermaid
sequenceDiagram
    participant F as Configured Google Form integration
    participant I as Signed import API
    participant Q as GuestRequest queue
    actor PH as Project Head reviewer
    actor FO as Assigned Facilitating Officer
    actor GS as Authorized delivery officer
    actor X as External requester
    F->>I: HMAC-signed response and attachments
    I->>Q: Create pending_review; import receipt prevents replay
    PH->>Q: Claim, verify/confirm email, forward or reject/request corrections
    PH->>FO: Assign configured FO on forward
    FO->>Q: Approve, reject, or request corrections
    GS->>Q: For approved request, queue approved non-restricted document
    Q-->>X: Email short-lived signed download link
    X->>Q: Download within expiry/count; optionally acknowledge receipt
```

Guest requests are not submitted through the member document-access request form. The actual import path is `POST /api/integrations/google-forms/import`, guarded by a per-form HMAC signature, timestamp tolerance, configured form identity, body-size limit and rate limit. `GuestImports` deduplicates form/response ids, checks replay receipts, imports identity/attachments, and starts at `pending_review`. The public `/request/{committee}` web redirect in this checkout points to the signed-in Committee Request creation route; it is not the GuestRequest import endpoint.

For non-CADS document delivery, a reviewer/FO (or sensitive administrator) may confirm the exact requester email with a recorded explanation. Otherwise the imported email must be Google-verified and match an active council-roster entry for that committee. Eligibility is checked again before delivery. Project Head claims and forwards to an active configured FO; FO approves/rejects or requests corrections, with separate actors. Approval and requester status emails are sent. `corrections_requested` exists, but no public/guest resubmission transition was found in this workflow; sensitive-admin recovery can reassign the review/approval stage.

After approval, an eligible approver or sensitive administrator chooses an approved, non-restricted document owned by the request’s committee. A grant pins the approved version and recipient email, hashes a random token, and has configured short expiry and download limit. Email carries a signed link; the public controller checks signature, token hash, grant expiry/revocation, count, approved request, email eligibility, ownership, file and version before incrementing count and streaming private bytes. Grant revocation invalidates an associated receipt token. Hourly expiry processing records expired grants/receipt links without deleting files or request history. An external requester may separately acknowledge receipt. CADS is a tracking-number path: an authorized Secretariat assigns the number and can invite a receipt; it is not document delivery.

Guest activities and delivery-attempt rows record imports, status changes, email confirmation, downloads, retries, revocation, expiry, and acknowledgement. Attachments are private and officer-only. Executive-admin oversight is identity-limited in the list view.

**Primary implementation:** [`routes/api.php`](../routes/api.php), [`routes/web.php`](../routes/web.php); [`AuthenticateGoogleFormImport.php`](../app/Http/Middleware/AuthenticateGoogleFormImport.php), [`GoogleFormImportController.php`](../app/Http/Controllers/GoogleFormImportController.php), [`GuestImports.php`](../app/Services/GuestImports.php), [`GuestRequestController.php`](../app/Http/Controllers/GuestRequestController.php); [`GuestRequests.php`](../app/Services/GuestRequests.php), [`GuestDeliveries.php`](../app/Services/GuestDeliveries.php), [`GuestRequestPolicy.php`](../app/Policies/GuestRequestPolicy.php); [`GuestRequest.php`](../app/Models/GuestRequest.php), [`GuestDeliveryGrant.php`](../app/Models/GuestDeliveryGrant.php), [`GuestDeliveryAttempt.php`](../app/Models/GuestDeliveryAttempt.php), [`GuestRequestActivity.php`](../app/Models/GuestRequestActivity.php); [`GuestDownloadController.php`](../app/Http/Controllers/GuestDownloadController.php), [`ExpireGuestDeliveries.php`](../app/Console/Commands/ExpireGuestDeliveries.php). Tables originate in [`create_guest_request_tables`](../database/migrations/2026_10_15_103641_create_guest_request_tables.php).

### 1.7 Council Shared

Council Shared is a shared **folder root**, separate from the `document_shares` mechanism. A sensitive administrator grants a known committee or user `can_view` and optionally `can_manage`, with optional expiry. Only sensitive administrators can create or revoke root grants. Grant checks happen when listing, viewing, managing, or accepting a destination; expired grants stop applying immediately. Grant/revoke writes `FolderActivity` and protected-action audit records.

This does **not** share every document stored or placed under the root. A folder grant only allows the corresponding folder operation; each document still needs to pass `DocumentPolicy` through own-committee visibility or its own active `DocumentShare`. Conversely, a document share does not expose its source folder. This separation is intentional and prevents a folder URL or membership from widening file access.

**Primary implementation:** [`FolderAccess.php`](../app/Services/FolderAccess.php), [`FolderService.php`](../app/Services/FolderService.php), [`FolderController.php`](../app/Http/Controllers/FolderController.php), [`FolderPolicy.php`](../app/Policies/FolderPolicy.php), [`FolderGrant.php`](../app/Models/FolderGrant.php), and [`DocumentPolicy.php`](../app/Policies/DocumentPolicy.php).

## 2. Role-by-role permission matrix

“Member” means an active committee member. Committee/workflow assignments are checked at action time. Admin rows distinguish actual `canBypassCommitteeScope()` (Adviser and legacy admin) from executive admin.

| Role | Upload / own files | Document workflow | Cross-committee access | Committee requests | Guest requests |
|---|---|---|---|---|---|
| Member/uploader | Upload into acting committee; submit own draft; manage own metadata/revisions | Cannot review/approve own file; may see/download own-committee documents | May submit access request; any member of target committee can decide. May offer own committee’s approved, non-restricted file. No direct share/revoke. | May submit for an assigned committee; creator cannot review/approve own request | No external submission role. Scoped committee members can access guest queue; authority-specific actions still required |
| Configured Project Head | Normal member document access | Review pending-review file; forward or return with feedback; not uploader | Same member request rights; **no special authority required** to decide access request | Claim/review, nominate a different configured FO; may request clarification | Claim/review/forward; may reject/request corrections; may confirm requester email if eligible reviewer |
| Configured Facilitating Officer | Normal member document access | Approve, return to review, or reject pending-approval file; not uploader | Same member request rights; **no special authority required** to decide access request | Assigned FO alone makes final approve/decline | Assigned FO decides; approved-request delivery allowed; may confirm email if eligible approver |
| Committee member with Secretariat position | Normal member document access | No special document approval solely from Secretariat title | Same member request rights | Normal committee member rights | CADS Secretariat can assign tracking number and invite receipt, subject to route policy |
| Adviser / legacy admin | Broad document/folder scope; may upload/manage | Bypasses ordinary committee workflow checks; only Adviser has explicit emergency document override | Can Admin Send approved files, including restricted ones, to committees or executive users; manage share expiry/revoke; request override/recovery | Adviser can override/reassign; admin can view/administer within route/policy limits | Sensitive administration can confirm identity, deliver/revoke, recover; Adviser/admin oversight is scoped by policy |
| Executive admin | Own-uploaded files and individually shared files; not blanket committee-wide document scope | Not a committee reviewer/approver unless separately a member (admin role itself is not member authority) | Can be recipient of an Admin Send direct user share; request visibility/oversight is broader, but does not itself grant decision authority | Visibility limited by `CommitteeRequest::visibleTo` (assigned/created/decided); not a configured FO by admin role alone | Identity-limited oversight list; no default request identity/details |
| External requester | No account/file-management access | None | Can receive a guest download only via valid, unexpired, count-limited grant | None | Submits through configured external form integration; may download/acknowledge via signed capabilities |

**Important boundary:** the proposed “designated authorized reviewer” is stricter than current document access-request approval. Current `DocumentRequestPolicy::decide` allows any member of the target committee (except the creator); it does not call `CommitteeWorkflowAuthorities`.

## 3. Comparison: direct sharing and access requests

| Capability | Admin Send | Member access request | Member offer |
|---|---|---|---|
| Initiator | Adviser/legacy admin | Requesting committee member | Owning-committee member |
| Recipient choice | One or more configured committees and/or executive-admin users | One target committee | One target committee |
| Recipient approval | None | Target committee member approves/declines | Recipient committee accepts/declines |
| File selection | Sender selects a known approved file | Target-side decider chooses one or more owned approved files; request may describe a need | Initiator selects one known file |
| Restricted file | Allowed | Disallowed | Disallowed |
| Grant subject | Committee or executive user | Requesting committee | Offer target committee |
| Expiry | Sender-selected; default seven days; may be none | Configured share duration, default seven days | Configured share duration, default seven days |
| Audit / provenance | Admin source and activity; protected audit on grant changes | Request id/source, activity, decision/notification | Offer request id/source, activity, decision/notification |

**Redundancy.** All three can result in a committee-level `DocumentShare` for an approved version. The access-request flow and Admin Send therefore overlap in their final grant effect and expiry/revocation behavior. They are not interchangeable: Admin Send has no recipient approval, allows restricted documents, can target executive users, can choose no expiry, and is an admin-governed push. Access requests are recipient-controlled pull requests; offers are recipient-accepted pushes initiated by members.

**What is already implemented from the proposal.** Committee ownership remains with the source; request approval grants only selected files to the requester’s committee; external access is time-limited by default; grant expiry/revocation is independent and auditable; document approval remains a separate prerequisite. Member direct sharing is already denied by `DocumentPolicy::share`.

**Gaps / conflicts with proposal.**

1. **Designated authority:** any target committee member may approve/decline access requests now. If decisions must be made by named authorities, add an explicit assignment/authority gate, separation-of-duties rules, and reassignment/recovery behavior. Reusing Project Head/FO is a policy choice, not current behavior.
2. **Private discovery:** members see their own committee files plus active shares. Search and `knownTargets()` do not expose an unshared file catalog. The optional document selector only shows files already shared with the requester’s committee. Revealing private titles/metadata to enable exact-file requests could itself disclose sensitive information.
3. **Requested-file semantics:** `requested_document_id` is optional and only points to an already-visible eligible document. Approval can select other file(s) from the target committee; code does not require the chosen set to match that id. Decide whether the model is “request a document” or “request access to this exact document.”
4. **Committee versus person:** requests grant to the source committee, so every current member assigned to that committee can use the grant, not only the requester. This aligns with committee ownership and shared work, but is broader than person-specific access. The schema supports direct user grants only for executive accounts through Admin Send.
5. **Folder semantics:** a committee grant does not provide Council Shared folder access. Council Shared grant does not grant documents. Combining these permissions would be a security change, not just a UI simplification.
6. **Request lifetime versus grant lifetime:** `due_at` is a requested-by date, not request expiration. Pending requests do not auto-expire. Once approved, the request remains approved after its share expires or is revoked. This is deliberate separation but can confuse status displays.
7. **Admin exception breadth:** Admin Send can create permanent grants and bypass the recipient committee’s approval; this may be wider than the proposed model. Restricted-document support is a distinct need but should be explicitly confirmed.
8. **Migration/legacy data:** existing `document_shares` rows may be Admin Send grants with no request id, request/offer grants with provenance, direct executive grants, or older records with null expiry/version. Removing a UI path does not revoke them. A replacement must preserve current active grants until explicit expiry/revocation or an owner-approved conversion; do not synthesize request approvals or silently narrow a live grant.

## 4. Recommended simplified workflow

1. Keep committee ownership, private storage, version pinning, and the separate document-approval workflow unchanged.
2. Make **member access requests** the normal route for a member who needs another committee’s document. Preserve descriptive requests where the requester cannot safely identify an unseen file; the owning committee chooses and approves eligible files.
3. Choose and enforce the decision authority: either retain any target-committee member, or require a configured role (and define how multiple authorities, reassignment, self-approval, and unavailable authorities work). The current code is the former.
4. Keep grants committee-scoped by default. Use individual grants only for a specifically approved executive/exception case; changing request grants to per-user would require a new identity and membership-revocation policy.
5. Keep Admin Send only for explicitly approved exceptions: restricted documents, urgent administrative distribution, and executive-user recipients. If those use cases are not wanted, remove the path only after deciding how to handle existing active grants and future restricted-file delivery.
6. Retain offers only if proactive one-file proposals are useful. Otherwise, incoming access requests already allow the target committee to choose the files to provide.
7. Keep Council Shared as an independent folder-navigation permission. Never let folder membership implicitly grant file access.
8. Keep request approval separate from document approval. A request cannot make a draft or pending revision available; the selected binary must first be approved. Access approval then grants a time-limited scope over that approved version.

This yields a simpler user default without conflating file approval, folder access, request decisions, and administrative exceptions.

## 5. Minimal implementation plan if approved

No implementation is authorized by this analysis. If the owner approves the recommendation:

1. Record decisions for authority, exact-file discoverability, committee/person scope, Admin Send exceptions, offers, expiry defaults, and current-grant treatment.
2. Update `DocumentRequestPolicy` and `DocumentRequests` to enforce the selected designated decision authority, assignment, independent approver, and target-file rules. Add auditable assignment/recovery paths if the authority can become unavailable.
3. Decide whether to keep the current no-catalog descriptive request, or add a carefully scoped metadata discovery mechanism. If exact-file identity is mandatory, do not broaden `Document::visibleTo` indiscriminately; introduce an owner-authorized requestable listing with a deliberate metadata policy.
4. Constrain/hide Admin Send by approved exception policy, retaining protected revocation/expiry and preserving restricted-file governance. Keep any approved executive-user path distinct.
5. Decide whether offers remain. If removed, preserve outstanding offer requests and their acceptance/decline paths through an explicit transition plan.
6. Define treatment for existing share rows: grandfather to their stored expiry, revoke by explicit owner decision, or convert provenance only where a real approval exists. Preserve audit history and version pins.
7. Update targeted policy/service tests and focused browser/source guards for allowed/denied roles, cross-committee isolation, expiration/revocation, folder/document independence, and notification/audit behavior. Runtime/database acceptance must follow the repository’s separate QA gates.

## 6. Decisions requiring owner approval

- Should document access decisions require a configured Project Head, Facilitating Officer, another named reviewer, or remain available to any target-committee member?
- Should a requester be able to identify a private unshared file? If yes, which metadata may be visible before access is approved?
- Should approval grant to the requester personally or to their whole committee? What should happen when the requester leaves or changes committees?
- Should an access request bind the decision to its optional `requested_document_id`, or may the owner committee select a substitute/multiple files?
- What is the required default grant duration? Should no-expiry grants remain possible for administrators?
- Which Admin Send use cases remain valid: restricted documents, urgent bulk committee distribution, executive-user access?
- Are proactive offers useful enough to retain alongside access requests?
- How should active legacy/Admin Send grants be treated if a path is removed: honor stored expiry, revoke after notice, or perform a documented conversion?
- Should request records remain approved after their grants expire/revoke, with separate access status shown, or should the UI present a derived access state?
- Is the CADS tracking-number exception intentionally assignable before approval? Current policy checks that the request is not rejected and has no number, but does not itself require `approved`.

## 7. Source and Graphify notes

Graphify’s existing code graph was queried for document upload/approval, shares/access requests/Council Shared, and committee/guest request dependencies. It surfaced the central paths through `DocumentWorkflow`, `DocumentVersions`, `DocumentRequests`, `ProtectedDocumentShares`, `FolderAccess`, `CommitteeRequests`, `GuestRequests`, and their policies/controllers. Graphify results were used as navigation only; the concrete behavior above was verified in current PHP source. No graph refresh or database query was performed.

### Final recommendation

**Retain both for distinct use cases:** make committee access requests the normal member flow, keep offers only if proactive sharing is wanted, and retain Admin Send only as an explicitly approved administrative exception. The existing access-request flow already provides committee-scoped, expiring, auditable grants; the main design gap is its decision authority and private-document discoverability, not the grant mechanism itself.
