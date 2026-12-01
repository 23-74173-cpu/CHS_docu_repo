# Phase 8.11.1 — Legacy guest functionality audit and cleanup proposal

**29 November 2026 · Read-only source inventory · Cleanup NOT AUTHORIZED.**
New requirement: registered accounts and authentication for operational workflows;
no guest registration, tracking or guest notification development. Public website may
remain. **Source still contains active legacy guest paths.** This document does not
delete records, invalidate capabilities, stop jobs or change existing policy/test gates.

## 1. Classification and evidence

“Obsolete” below is relative to the new requirement, not proof that code can be deleted
without effects. Safe removal requires dependency review, preservation and approved
test replacements. No populated database/history/queued jobs were inspected.

| ID | Source / residual behavior | Classification | Proposed disposition, not an action |
|---|---|---|---|
| LG-01 | `routes/web.php:66–72` Laravel `guest` middleware for login/demo; normal `assertGuest()` tests and unauthenticated denial matrix | **Active and required** | Preserve: means not signed in, not a guest account/request feature. Keep authentication middleware, login redirects, public landing, OAuth state and unauthenticated denial tests. |
| LG-02 | `routes/web.php:39` landing; public directory/brand in `uim-alternative.blade.php` | **Active and required** | Public content may stay; no member data or operations become public. Public branding is not guest registration. |
| LG-03 | `/request/{committee}`, `GuestFormRedirectController.php:9–14` | **Active and required compatibility path** | Despite name, redirects CFIM/CHEAR/CADS to authenticated internal create page. Retain redirect or rename only under approved compatibility change. It no longer sends visitors directly to Google Forms. |
| LG-04 | `routes/api.php:7–8`, `GoogleFormImportController.php:12–31`, `AuthenticateGoogleFormImport`, `Http/Requests/Guest/ImportGuestRequest`, `config/guest_forms.php` | **Obsolete but dependent on other components; requires owner approval** | HMAC sender auth is not logged-in requester auth. Controller branches guest vs committee pipeline; CFIM imported committee rows remain external requester records. Stop **new unauthenticated operational intake** through a separately approved change covering both branches/config/external Apps Script, not just names containing Guest. No guest-to-account auto-link. |
| LG-05 | `GuestImports.php:18–102`, `CommitteeImports.php:16–89`; imported requester_name/email, raw payload and attachments | **Obsolete but dependent; historical data requiring retention** | Retain imported references/provenance/receipt dedupe and private bytes; owner chooses treatment of open historical cases. Never infer an authenticated account from email equality or retroactively rewrite created_by. |
| LG-06 | Authenticated `/member/guest-requests` list/detail/transition/attachments/confirm-email/deliver/revoke/receipt-invitation/recover (`web.php:44–54`); GuestRequestController:30–88 | **Obsolete but dependent; requires owner approval** | Current officer workflows remain reachable behind policy. Plan removal of new actions; decide restricted archive/historical viewing with unchanged visibility/attachment protection. Sidebar hiding alone is not retirement. |
| LG-07 | Public `/guest-delivery/{grant}` and `/guest-receipt/{guestRequest}` GET/POST (`web.php:40–42`); GuestDownloadController:18–43; GuestAcknowledgementController:12–26 | **Obsolete but dependent; requires owner approval** | Signed/hashed, expiring/count-limited old capabilities, not ordinary public content. Decide revocation/expiry response (e.g. gone) and valid historical capability obligations; no removal/invalidating live links in this phase. Never reuse as member email CTA. |
| LG-08 | `GuestRequests.php:18–123`, GuestRequestPolicy, GuestDeliveries; review/reject/corrections, email confirmation, tracking number and grants | **Obsolete but dependent** | Separate retirement plan; preserve authorization and audit until decommissioning is accepted. Do not migrate guest corrections/tracking states into CommitteeRequest. |
| LG-09 | `app/Jobs/SendGuest{Delivery,Acknowledgement}.php`, `Guest{Status,TrackingNumberAssigned,Delivery,Acknowledgement}Mail`, `GuestRequestUpdated`, `GuestDeliveryFailed` | **Obsolete but dependent; requires owner approval** | Block new guest sends and disposition already queued/in-flight attempts before any SMTP rollout. Stop/drain/cancel under specific approval, not deleting all jobs or bulk retry. Retain attempt evidence; do not copy signed URLs/tokens. |
| LG-10 | The current worktree replaces historical `CommitteeRequests::notifyRequesterOfDecision()` / `CommitteeRequestDecisionMail` calls with registered User-ID email through `MemberEmails`; the Mailable/view are deleted there. `CommitteeRequest.requester_email` remains for imported/history and guest delivery paths. | **H0 release conflict: external status email vs registered-member email** | No automatic email-to-account matching, backfill, or field removal. The release candidate should retain the base external requester notification until the client confirms this behavior is part of retirement; keep member email to registered participants separate. Reconcile `CommitteeRequests`, its mail class/view, `CommitteeImportTest`, the member-email source guard, and implementation docs together. |
| LG-11 | `ExpireGuestDeliveries.php:18–39`, `routes/console.php:16` | **Obsolete but dependent; historical safety requirement until cutover** | Records expiry and clears expired acknowledgement token, no file deletion. Do not remove while valid guest grants remain without an approved retirement equivalent. No new guest expiry notification integration. |
| LG-12 | `guest_requests`, `guest_request_activities`, `guest_request_attachments`, `guest_import_receipts`, `guest_delivery_grants`, `guest_delivery_attempts`; six Guest* model files | **Historical data requiring retention** | No table/column/record/file deletion, no rollback migration. Retention/legal owner must decide archive access and eventual purge separately. Public exposure never follows from retention. |
| LG-13 | Migrations `2026_10_15_103641_create_guest_request_tables.php`; `2026_10_16_102724_add_tracking_fields_to_guest_requests_table.php`; `2026_10_17_011603_add_guest_fulfillment_fields.php`; `2026_10_24_075536_add_document_version_links_to_shares_and_guest_grants.php` | **Historical data requiring retention / shared dependency** | Preserve applied migration bytes. Receipt migration down() refuses history disposal. Version-link migration affects both **document shares and guest grants**; never remove the document-version protection as guest cleanup. |
| LG-14 | `CommitteeRequest.requester_name/requester_email/external_form_id/external_response_id` and `CommitteeImportReceipt`; import migration `2026_10_16_031440...` | **Historical data requiring retention** | Retain provenance, unlinked historical rows and duplicate-import protections; no schema drop or backfill implicit in mail implementation. |
| LG-15 | `CouncilRosterEntry`, CouncilRosterController, protected roster changes; GuestImports:31–42 and GuestRequest roster link | **Active directory / shared dependency** | Preserve the council roster as directed. If guest intake is retired, remove only its guest-eligibility lookup after confirming no other roster use; do not conflate roster entries with member accounts or authority. |
| LG-16 | `resources/views/guest-requests/`, `guest-forms/receipt.blade.php`, emails/guest-*.blade.php and guest-only UI hooks | **Obsolete but dependent** | Archive/remove presentation after routes/queued messages/capabilities are dispositioned; shared `x-request.overview`, request-workspace CSS, modal/focus/runtime owners are reused elsewhere and must remain. |
| LG-17 | Dormant `#requestModal/#requestForm` at `uim-alternative.blade.php:773–781`, old unsupported `/committees/unknown/requests` endpoint | **Obsolete and safe-to-remove candidate**, subject to approved dependency review | No matching route in current web.php and supported links target internal create (`:864,986–987`). Remove dead markup/JS only after verifying current references/source guards; no cleanup performed. Public contact is distinct. |
| LG-18 | `MyRequests.php:20–48`; internal request targets in public landing `:864`; no guest sidebar match in current sidebar-content source | **Active and required registered-only direction** | Preserve existing no-email-matching ownership view and authenticated request navigation. Does not prove backend guest retirement. |
| LG-19 | `tests/Feature/Guest{RequestSchema,Import,TrackingNumber,FormRedirect,Delivery,Eligibility,Review}Test.php`, CommitteeImportTest, RequestWorkspaceTest, MyRequestsTest; browser guest/receipt/source fixtures and UAT seeder references | **Historical evidence / obsolete but dependent tests** | Preserve prior passes and gate identities. Map guest feature tests to archive/explicit retirement negative tests later; **retain** guest middleware/unauthenticated denial cases. Never delete tests simply to make cleanup green. |
| LG-20 | AGENTS.md guest contracts; docs/GUEST_REQUEST_WORKFLOW.md, ARCHITECTURE.md guest diagrams, agents roles/directory/frontend/security, Google Forms integration docs and historical QA matrices | **Historical documentation; requires owner-approved current-scope clarification** | This audit records superseding requirement, not current runtime retirement. Later change adds clear current-vs-historical annotations and approved regression mapping; never rewrite accepted history as if guests never existed. |
| LG-21 | Public `/contact` → ContactController/ContactMessage and CouncilContact | **Active and explicitly preserved** | Public contact is not guest registration/tracking. Preserve its current throttle/validation/no-replay behavior; no new public email or recipient expansion. |

## 2. Dependency outline

`Google Forms → HMAC API → GuestImports / CommitteeImports → legacy tables/private
attachments → officer policies/actions → queued mail/capabilities → receipt/expiry`.

Shared edges requiring preservation: `User`, assignments/WorkflowAuthorities, Committee
Registry, DocumentVersions/DocumentShare, private documents disk, protected audit/
proof, public CMS, reusable request overview/modal components and QA runner gates.
Graphify was absent; dependencies above were checked by routes/direct imports/calls,
not graph inference. Dynamic external Forms/Apps Script deployment and queued/live
resource inventory are **TODO: verify** under separate authorization.

## 3. Separate cleanup proposal (not Phase 8.11.1 execution)

1. **Approve business/retention disposition:** no new guest or external anonymous
   operational intake; identify historical records, open cases, active capabilities
   and any in-flight email obligations without inspecting private data in this phase.
   Decide public contact and roster retention. No automatic account mapping.
2. **Prepare source-only decommission patch:** disable new import/create/transition/
   email paths with explicit safe responses, preserve internal authenticated paths and
   compatibility redirect, archive-only scope if approved. Review routes/config/JS/
   Apps Script/docs and queue consumers together. No deployment implied.
3. **Prepare queue/capability cutover:** separate exact-target approval to stop old
   producers/workers, reconcile queued/in-flight guest mail and expire/revoke as agreed.
   Keep receipt/expiry accounting until all active grants are dispositioned. Never
   enable SMTP against a backlog of old guest jobs.
4. **Add retirement acceptance:** no new unauthenticated operational writes or guest
   sends; old history privately retained; ordinary login guest middleware preserved;
   authenticated CFIM/CHEAR/CADS workflows and public content unaffected. Repeat mapped
   policy/receipt negative cases without invalidating previous evidence.
5. **Remove dead source only after acceptance:** dormant UI first, isolated guest
   handlers next if no historical view depends on them. Preserve shared primitives,
   applied migrations and records. Any future data purge is a new retention decision
   and separately authorized additive change, never a rollback/drop shortcut.

Each step needs scoped owner approval, review evidence and rollback/retention handling.
No step is executed or accepted by this document. This is not authority to close
guest-related historical QA findings or modify existing H5/E2 evidence.

## 4. Proposed policy and client decisions required before implementation

Retirement must separate unauthenticated intake from external delivery. “No guest
accounts” does not by itself answer whether the council still sends approved documents
to non-member recipients.

| Capability | Decision required | Safe default until confirmed |
|---|---|---|
| HMAC Google Forms intake and external Apps Script senders (LG-04) | Confirm owner/cutover date for stopping new unauthenticated intake and the sender-side change. | Proposed target is no new guest intake; keep handlers/config until explicit confirmation, then disable only intake with a safe response. HMAC does not equal member authentication. |
| Officer guest-request queue/actions (LG-06/LG-08) | Confirm which roles may use the restricted read-only history and when current review/decision actions stop. | Proposed target is archive-only viewing of existing records; do not hide routes as a substitute for backend denial. |
| External approved-document delivery/receipt links (LG-07/LG-09/LG-11) | Client must confirm whether new non-member delivery remains needed and how to treat active links, receipt capabilities, queued/in-flight mail, notice, and cutover timing. | Keep delivery, download, receipt, expiry, revocation, and mail workers intact until that decision. |
| Guest historical data, attachments, import receipts and audit history (LG-05/LG-12–14) | Confirm open-case archive audience and retention period; any purge is a separate future approval. | Preserve records/files/migrations and provenance; no backfill, delete, or destructive migration. |
| Public contact and roster (LG-15/LG-21) | None for guest retirement; the proposed policy is to preserve both independently. | Keep public contact and council roster; remove only a later-confirmed guest-specific eligibility dependency if it has no other consumer. |
| Authenticated member requests, compatibility redirect and login `guest` middleware (LG-01/LG-03/LG-18) | None for guest retirement; these are authenticated or authentication-boundary features. | Preserve internal `/member/requests`, `/member/committee-requests`, public content, login middleware, and `/request/{committee}` redirect. |

## 5. Minimal phased retirement (scope proposal only)

1. **Confirm target policy:** explicitly confirm guest intake retirement and restricted
   archive roles. Separately ask the client about future external delivery and active
   signed-link/queued-mail disposition; delivery remains enabled until answered.
2. **Cut off new intake only:** coordinate the external Apps Script/HMAC senders and
   disable new Google Forms/guest imports with a safe response. Preserve authenticated
   member requests, public contact, roster, and compatibility redirect.
3. **Preserve historical management access:** replace operational guest review actions
   with read-only, policy-scoped viewing only after the allowed archive audience is
   confirmed. Keep private attachment access and audit history.
4. **Retire delivery only if separately confirmed:** then stop new grant issuance, account
   for queued/in-flight guest mail, notify/disposition active links and receipt tokens,
   and retain expiry/revocation accounting through the approved cutover.
5. **Retain data:** keep guest tables, imported provenance, attachments, grant/attempt
   rows and applied migrations. Any later purge is a separate retention approval.

Acceptance must prove new intake/sends match the approved decisions, old records remain
private and intact, approved external delivery still works if retained, and authenticated
member request/committee workflows plus public content are unaffected. No phase is
authorized or performed by this report.
