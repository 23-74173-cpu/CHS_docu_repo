# CHS SC · UIM — Complete Manual Functional Acceptance Tests

**Document purpose:** client-executable staging UAT derived from the current repository implementation. This is a test design document only. Nothing here has been manually executed; automated test files cited below are traceability references, not client test results.

## 1. Purpose and scope

Follow the cases in order using a dedicated, non-production staging/UAT environment. Stage 1 protects sign-in, authorization, sensitive files, and core workflows; Stage 2 covers normal use; Stage 3 covers UI, validation, edge and operational readiness.

The implementation has two login route roles: `member` and `admin`. Project Head, Facilitating Officer, Secretariat, committee membership, and multi-committee membership are assignment/authority attributes, not independent login roles. Admin subtypes are Adviser (Super Admin), executive positions (President, VP Internal, VP External), and a retained legacy admin state. Policies, active assignments, committee context and configured workflow authority—not sidebar visibility—determine access.

Not in scope for client execution: penetration testing, load testing, direct database edits, real external form submissions, sending real public messages, production credentials, destructive infrastructure actions, restore/backup operations, queue worker commands, scheduler commands, migrations, seed/reset tools, or manipulating real retained documents. Cases involving modification/deletion use only clearly synthetic staging records. Do not download, upload, or share real confidential files.

## 2. Testing environment requirements

- A staging/UAT URL, build/version identifier, supported desktop browser, and at least one mobile browser/device. Confirm the environment owner has authorized the test window.
- Freshly provisioned **synthetic** accounts and synthetic request/document data. Never use production credentials or document content. The repository's UAT tooling creates fictional accounts, but this client plan intentionally contains no passwords. Ask the environment owner to supply credentials through a separate secure channel.
- Functional tests that queue mail require an environment owner to confirm queue delivery is operating. Use test inboxes only. Do not trigger external messages unless the staging owner confirms the mail sink/test recipient.
- Where a case requires approval, ensure active configured authorities exist for that committee: a Project Head reviewer and a separate Facilitating Officer approver. Assignment expiry/revocation can remove eligibility.
- Demo committee slots, when enabled, are explicitly **DEMO / UNVERIFIED**. Use only if the staging owner requests it; never treat those records as official council data.
- Record the environment/build, browser/device and test date in the execution log. Each test starts `NOT TESTED`; do not copy automated results into manual status.

## 3. Required test accounts and synthetic data

Request the following accounts from the staging owner; do not create or alter credentials as part of this test plan.

| Account label | Actual implementation meaning / required setup |
|---|---|
| Public visitor | Signed out; can view only published public landing/directory content and public forms. |
| Unauthenticated guest/request submitter | Public request controls route to Google Forms for CFIM, CHEAR and CADS. Actual guest rows are imported/created through the configured integration; there is no general guest login/dashboard. |
| Committee member | `role=member`, one current active committee assignment. |
| Project Head | Member assigned as eligible reviewer for a committee; reviewer authority is separately configured and current. |
| Facilitating Officer | Member assigned as eligible approver; must be distinct from submitter and reviewer for the same workflow. |
| Multi-committee member | Member with at least two active committee assignments; validate active context and per-committee scope. |
| Committee Secretariat | Member with a current committee assignment position containing Secretariat/Secretary General; some actions are explicitly CADS-only. |
| Higher Executives | Use the executive admin subtype; no one generic executive authority is implied. Provision President, VP Internal and VP External separately when validating identity-specific access. |
| President / VP Internal / VP External | Each is `role=admin`, executive subtype, with its matching `admin_position`. Executive access is narrower than Adviser/legacy sensitive administration. |
| Adviser | `role=admin`, Adviser/Super Admin subtype. Sensitive administration and committee-scope bypass; workflow-authority configuration is Super Admin only. |
| Administrator | Test separately as Adviser/Super Admin, executive admin, and (only if present) legacy admin. “Administrator” is not one uniform permission set. |
| Unassigned member | `role=member` with no active known committee assignment. Must fail closed for committee-scoped resources/actions. |

Prepare records only through ordinary staging UI and only if authorized: one synthetic request per relevant committee-request kind; a second independently submitted request for review; an approved, unapproved, restricted and shared synthetic document; a pending document request and offer; personal and committee folders; a Council Shared grant with a short future expiry; synthetic guest records (CFIM/CHEAR and CADS); test contact recipient/inbox. Keep a record of all synthetic IDs created. **Do not delete retained QA/UAT records or any real documents.** If suitable fixtures are unavailable, mark dependent cases `BLOCKED` rather than changing stored test data.

## 4. Role and permission matrix

Legend: **Yes** means the policy/route clearly permits the action subject to workflow state; **Scoped** means eligibility, ownership, active assignment/context, or current share is additionally required; **No** means implementation denies it; **N/A** means no signed-in account. This is a capability summary, not an entitlement to bypass an individual policy check.

| Account/persona | Public view / submit | Member portal | Committee request create / review / final decision | View documents / upload | Administer members/CMS | Direct share / folder grants | Notes |
|---|---|---|---|---|---|---|---|
| Public visitor | Yes / contact and public request links | No | No | No | No | No | Public page uses published content; emails are stripped from public CMS payload unless separately enabled by public policy. |
| Unauthenticated guest/request submitter | Yes / external form redirect; guest receipt capability only when issued | No | No | No; receipt is not login or file access | No | No | No public guest status dashboard. Only explicit receipt POST can acknowledge fulfillment. |
| Committee member | Yes / public links | Yes, own assigned committee context | Create if assigned; review/approve only if configured authority applies | Own committee and active authorized shares; upload own committee | No | No direct external share; no Council Shared grants | Can request/offer through separate document-request workflow; own submission cannot be decided by its creator. |
| Project Head | Yes | Yes, own committee | Scoped review; cannot perform final decision for same request | Same member document scope | No | No | Implemented as member assignment + eligible reviewer authority, not a separate role. |
| Facilitating Officer | Yes | Yes, own committee | Scoped final approval/rejection when assigned and eligible; cannot review/approve own submission | Same member document scope | No | No | Implemented as member assignment + eligible approver authority. |
| Multi-committee member | Yes | Yes; explicit active committee context | Scoped to the relevant committee and role/authority | Active assigned committees plus active authorized shares | No | No | Context must not leak records from another assignment; expiry removes membership. |
| Committee Secretariat | Yes | Yes, assigned committee | Only ordinary member actions plus explicit Secretariat-specific CADS tracking number/receipt tasks; not automatically Project Head/FO | Same member document scope | No | No | Position string and current assignment govern Secretariat detection; CADS-specific. |
| President / VP Internal / VP External | Yes | No member portal role; can use permitted `/member` committee-request routes where policy allows | Executive-scoped oversight; may view certain assigned/created/decided requests, not broad committee bypass or sensitive-admin actions | Limited to own uploaded/explicit recipient-shared docs; not general committee binaries | No sensitive member/CMS/authority management | No general direct share or folder-grant management | Each position is an executive admin subtype, not three wholly separate base roles. Guest oversight is identity-free. |
| Adviser / Super Admin | Yes | Admin portal; member-only portal routes reject admin role | Broad/sensitive administration, policy-limited recovery and authority controls | Admin document access and document workflow | Yes | Admin direct share/revoke/extend and Council Shared grant management | Workflow-authority configuration is Super Admin only. Restricted file sharing still follows specific rules. |
| Legacy admin (`admin_role=null`) | Yes | Admin portal | Sensitive-administration and scope bypass retained during transition | Admin document access | Yes | Admin direct share / folder grant management | Exists only if provisioned; confirm staging account and intended transition policy. |
| Unassigned member | Yes | Member shell may load; committee data/actions should fail closed or show empty state | Cannot create committee work without a known active assignment; no authority without eligible assignment | No committee docs/upload; no cross-scope access | No | No | Unknown/demo-disabled assignment keys must not confer access. |

Additional resource rules: Council Shared needs an explicit, unexpired folder grant; folder access never grants document content access. A document share does not grant folder visibility. Only approved documents can be shared/offered, and request-based sharing has expiry. Executive request metadata access does not imply document binary access. Unknown and demo-disabled committee keys fail closed.

## 5. Test case collection

For every case, fill in Actual Result, Status, Remarks and Evidence Reference during **manual** execution. Use exact synthetic data only. The default status in this document and the companion CSV is `NOT TESTED`.

### Stage 1 — Critical Functionality

#### Authentication and accounts (AUTH)

##### AUTH-001 — Valid password sign-in and role redirect
- **Test Case ID:** AUTH-001; **Test Scenario:** Valid password sign-in and role redirect
- **Module:** Authentication and Accounts; **Feature:** Unified login; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Synthetic active member account; signed out.
- **Test Data:** Staging member email and separately supplied password.
- **Step-by-Step Procedure:** 1. Open `/login`. 2. Enter the synthetic member email and password. 3. Click **Log in**.
- **Expected Result:** The user is authenticated and lands on the member dashboard; no admin page or credential is exposed.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### AUTH-002 — Admin sign-in and admin route redirect
- **Test Case ID:** AUTH-002; **Test Scenario:** Admin sign-in and admin route redirect
- **Module:** Authentication and Accounts; **Feature:** Admin login; **Applicable User Role:** Adviser / executive administrator; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Synthetic admin subtype account; signed out.
- **Test Data:** Authorized staging admin credentials.
- **Step-by-Step Procedure:** 1. Open `/login`. 2. Enter the admin email and password. 3. Click **Log in**.
- **Expected Result:** User is sent to `/admin/dashboard`; visible links match that subtype and do not imply broader powers than the policies grant.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### AUTH-003 — Invalid credentials and throttling response
- **Test Case ID:** AUTH-003; **Test Scenario:** Invalid credentials and throttling response
- **Module:** Authentication and Accounts; **Feature:** Rejected sign-in / throttling; **Applicable User Role:** Public visitor; **Priority:** High; **Test Type:** Negative / Boundary
- **Preconditions:** Signed out; test window authorized.
- **Test Data:** A real synthetic account email with an intentionally wrong password; do not repeatedly brute-force.
- **Step-by-Step Procedure:** 1. Open `/login`. 2. Enter the synthetic email and wrong password once; click **Log in**. 3. Confirm the error. 4. Only if the staging owner explicitly permits a throttle check, submit a small number of additional attempts until the visible limit response appears, then stop.
- **Expected Result:** Invalid credentials do not sign in; error is understandable and does not reveal whether other accounts exist. If throttled, a safe 429 response is shown. Do not attempt to calculate/exceed limits.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### AUTH-004 — Portal-crossing denial and direct URL boundary
- **Test Case ID:** AUTH-004; **Test Scenario:** Portal-crossing denial and direct URL boundary
- **Module:** Authentication and Accounts; **Feature:** Role boundary; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Member signed in; use a known non-sensitive admin route only.
- **Test Data:** `/admin/dashboard` and `/member/dashboard`.
- **Step-by-Step Procedure:** 1. While signed in as member, enter `/admin/dashboard` directly in the address bar. 2. Record response. 3. Open `/member/dashboard` to confirm the valid portal still works.
- **Expected Result:** Admin route returns forbidden (or equivalent denied page); member access remains available. Hiding a menu link alone is not sufficient.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### AUTH-005 — Single active session and stale-session invalidation
- **Test Case ID:** AUTH-005; **Test Scenario:** Single active session and stale-session invalidation
- **Module:** Authentication and Accounts; **Feature:** One active browser session; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Security / Positive
- **Preconditions:** Synthetic member, two separate browser profiles/devices, owner-approved test window.
- **Test Data:** Same synthetic member account.
- **Step-by-Step Procedure:** 1. Sign in to Browser A and open the dashboard. 2. Sign in to Browser B with the same account. 3. In Browser A, navigate to a new protected page or refresh. 4. Observe Browser B.
- **Expected Result:** Only the newest active session remains usable; the stale session is redirected to login with an explanatory message, and the active session continues. Do not use real user accounts.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### AUTH-006 — Logout and protected-page return
- **Test Case ID:** AUTH-006; **Test Scenario:** Logout and protected-page return
- **Module:** Authentication and Accounts; **Feature:** Logout; **Applicable User Role:** Committee member / administrator; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Signed in to the relevant synthetic account.
- **Test Data:** Protected dashboard URL.
- **Step-by-Step Procedure:** 1. Use the account menu and select the visible **Log out** action. 2. Re-enter the previously open protected URL in the address bar.
- **Expected Result:** Session ends; protected URL redirects to `/login` and private page content is not available from a fresh navigation.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### AUTH-007 — Google sign-in availability and callback
- **Test Case ID:** AUTH-007; **Test Scenario:** Google sign-in availability and callback
- **Module:** Authentication and Accounts; **Feature:** Google OAuth; **Applicable User Role:** Member with configured Google identity; **Priority:** High; **Test Type:** Positive / Boundary
- **Preconditions:** Staging OAuth is configured and owner-approved Google test identity is provisioned; no real account without approval.
- **Test Data:** Authorized synthetic Google identity.
- **Step-by-Step Procedure:** 1. Open `/login`. 2. Click **Continue with Google**. 3. Complete the staging OAuth flow using the approved test identity. 4. Return to the application.
- **Expected Result:** If OAuth is configured, callback follows the implemented account mapping and role redirect; if not configured, the limitation is clearly recorded as BLOCKED/configuration gap, not passed. No account should be silently assigned unintended permissions.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### Authorization / committee scope (SEC)

##### SEC-001 — Unassigned account fails closed
- **Test Case ID:** SEC-001; **Test Scenario:** Unassigned account fails closed
- **Module:** Security and Authorization; **Feature:** Missing committee assignment; **Applicable User Role:** Unassigned member; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Synthetic member with no active known assignment.
- **Test Data:** `/member/documents`, `/member/committee-requests`, and a known synthetic resource URL.
- **Step-by-Step Procedure:** 1. Sign in as the unassigned member. 2. Open each listed page directly. 3. If a synthetic record URL is available, open it directly.
- **Expected Result:** No other committee's documents or request data appears; create/review controls are absent or denied by the server. Empty/denied experience is acceptable; leaked data is a failure.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### SEC-002 — Cross-committee document URL and binary denial
- **Test Case ID:** SEC-002; **Test Scenario:** Cross-committee document URL and binary denial
- **Module:** Security and Authorization; **Feature:** Document IDOR/download protection; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Member A assigned only Committee A; synthetic Committee B document ID/path known from authorized test fixtures.
- **Test Data:** A Committee B private document URL, including version download route if available.
- **Step-by-Step Procedure:** 1. Sign in as Member A. 2. Paste the Committee B document detail/download URL into the address bar. 3. Try the version URL only if its synthetic ID is supplied.
- **Expected Result:** Unshared document metadata and binary are not disclosed; response denies or uses not-found behavior. No private storage URL is exposed.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### SEC-003 — Expired/revoked document share loses visibility
- **Test Case ID:** SEC-003; **Test Scenario:** Expired/revoked document share loses visibility
- **Module:** Security and Authorization; **Feature:** Active share enforcement; **Applicable User Role:** Receiving committee member; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Staging owner prepares an approved synthetic document with a share that is expired or revoked.
- **Test Data:** Shared doc ID and corresponding download URL.
- **Step-by-Step Procedure:** 1. Sign in as recipient committee member. 2. Search/list for the document. 3. Attempt its direct download URL.
- **Expected Result:** Inactive share grants no current document visibility or download. An unrelated active share remains unaffected.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### SEC-004 — Executive metadata scope does not imply binary access
- **Test Case ID:** SEC-004; **Test Scenario:** Executive metadata scope does not imply binary access
- **Module:** Security and Authorization; **Feature:** Executive access boundary; **Applicable User Role:** President / VP Internal / VP External; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Executive admin assigned/associated to a synthetic request but not the document owner or explicit recipient.
- **Test Data:** Linked request metadata and private document URL.
- **Step-by-Step Procedure:** 1. Sign in as the executive. 2. Open the permitted request/oversight view. 3. Attempt the private document download URL.
- **Expected Result:** Only allowed request/share metadata is visible; ungranted document binary remains unavailable. Executive status alone grants no broad document content access.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### SEC-005 — CSRF/session-expiry behavior on state-changing form
- **Test Case ID:** SEC-005; **Test Scenario:** CSRF/session-expiry behavior on state-changing form
- **Module:** Security and Authorization; **Feature:** CSRF and stale form; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** Security / Negative
- **Preconditions:** Synthetic staging account; use an ordinary harmless profile edit and do not submit an external request.
- **Test Data:** Synthetic display name; stale browser tab after signing out/session expiry.
- **Step-by-Step Procedure:** 1. Open Profile and change the synthetic display name without saving. 2. Sign out in another tab or allow the authorized test session to expire. 3. Return to the stale form and click **Save changes**.
- **Expected Result:** Stale or invalid CSRF/session submission is rejected (branded expired-session/419 or login flow); it does not silently apply the change. Re-sign in before continuing.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### SEC-006 — Invalid or foreign resource identifiers
- **Test Case ID:** SEC-006; **Test Scenario:** Invalid or foreign resource identifiers
- **Module:** Security and Authorization; **Feature:** Safe request/document ID handling; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** Security / Negative
- **Preconditions:** Signed in as member; use a harmless nonexistent ID and a foreign-scope synthetic ID.
- **Test Data:** `/member/committee-requests/999999999`, `/member/documents/999999999/download` (adjust only route ID format as shown by the application).
- **Step-by-Step Procedure:** 1. Paste each invalid URL in the address bar. 2. Record response and whether any record details are shown.
- **Expected Result:** A safe 404/403 response with no stack trace, data leakage, or unintended mutation.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### Committee requests (CREQ)

##### CREQ-001 — Submit funds request with required fields
- **Test Case ID:** CREQ-001; **Test Scenario:** Submit funds request with required fields
- **Module:** Committee Requests; **Feature:** New funds submission; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Active member assignment; target committee submission enabled and Project Head + Facilitating Officer configured.
- **Test Data:** Synthetic organization; request type **Fund request**; amount `125.50`; short purpose; consent checked; optional small benign PDF if needed.
- **Step-by-Step Procedure:** 1. Sign in and open **Committee requests**. 2. Click **Start a request**, choose the enabled committee. 3. Complete the funds fields and check data privacy consent. 4. Click **Submit request**, then confirm in the confirmation dialog.
- **Expected Result:** One pending/submitted record appears in the list with target committee and timeline entry; no duplicate is created by one submit; confirmation/success feedback appears.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### CREQ-002 — Request kind-specific fields and consent validation
- **Test Case ID:** CREQ-002; **Test Scenario:** Request kind-specific fields and consent validation
- **Module:** Committee Requests; **Feature:** Required fields; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** Negative / Boundary
- **Preconditions:** Same as CREQ-001; use synthetic data.
- **Test Data:** Missing consent; missing required request type/description; text at 5000-character boundary only if needed.
- **Step-by-Step Procedure:** 1. Open **Start a request** and select an enabled committee. 2. Leave consent unchecked and a required kind field empty. 3. Click **Submit request**. 4. Correct only one omission and submit again.
- **Expected Result:** Browser/server validation identifies missing values; invalid request is not stored; corrected valid input can proceed. Maximum lengths are enforced without truncating unrelated data.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### CREQ-003 — Project Head claims and completes review
- **Test Case ID:** CREQ-003; **Test Scenario:** Project Head claims and completes review
- **Module:** Committee Requests; **Feature:** Review stage; **Applicable User Role:** Project Head; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Pending submitted request by a different synthetic user; active reviewer authority for same committee.
- **Test Data:** Reviewer note and configured distinct Facilitating Officer.
- **Step-by-Step Procedure:** 1. Sign in as Project Head and open **Committee requests**. 2. Open the pending row. 3. Click **Claim** / **Claim review** if shown. 4. Complete review, enter a note/recommendation, select the separate Facilitating Officer and submit.
- **Expected Result:** Stage changes from submitted/review to awaiting approval; assigned reviewer and approver are recorded; activity/timeline and notifications update.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### CREQ-004 — Separation of duties blocks submitter/reviewer as approver
- **Test Case ID:** CREQ-004; **Test Scenario:** Separation of duties blocks submitter/reviewer as approver
- **Module:** Committee Requests; **Feature:** Independent final approval; **Applicable User Role:** Project Head; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** A synthetic request in review stage; submitter and reviewer IDs known; each account otherwise appropriately configured.
- **Test Data:** Try choosing the submitter, then the reviewer as final approver.
- **Step-by-Step Procedure:** 1. Complete review for the synthetic request. 2. In the Facilitating Officer picker, attempt to choose the submitter or reviewer if presented. 3. Submit.
- **Expected Result:** Invalid self/submitter approval assignment is unavailable or rejected with validation; request remains safely in review until a distinct eligible officer is assigned.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### CREQ-005 — Facilitating Officer approves or declines with decision note
- **Test Case ID:** CREQ-005; **Test Scenario:** Facilitating Officer approves or declines with decision note
- **Module:** Committee Requests; **Feature:** Final decision; **Applicable User Role:** Facilitating Officer; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Request at approval stage, assigned to this active eligible officer; reviewer and submitter are different users.
- **Test Data:** Synthetic decision note.
- **Step-by-Step Procedure:** 1. Sign in as assigned Facilitating Officer. 2. Open the approval item from **My Tasks** or **Committee requests**. 3. Choose **Approve**. 4. Repeat on a separate synthetic request with **Decline/Reject** if available.
- **Expected Result:** Each request reaches the corresponding terminal status; decision maker, timestamp, note, activity, and requester notification are recorded. The same person cannot decide outside the assignment.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### CREQ-006 — Non-authority member cannot claim, approve, or override
- **Test Case ID:** CREQ-006; **Test Scenario:** Non-authority member cannot claim, approve, or override
- **Module:** Committee Requests; **Feature:** Workflow role restriction; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Member belongs to same committee but is neither configured reviewer nor assigned approver; request in submitted/approval state.
- **Test Data:** Synthetic request direct URL.
- **Step-by-Step Procedure:** 1. Sign in as ordinary member. 2. Open request list and direct URL. 3. Attempt any visible claim/decision action. 4. Observe server result.
- **Expected Result:** Member may see only what committee policy permits; cannot claim/review/finalize without the required authority/assignment. Direct action is rejected server-side.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### CREQ-007 — Comment, due date, completion and history
- **Test Case ID:** CREQ-007; **Test Scenario:** Comment, due date, completion and history
- **Module:** Committee Requests; **Feature:** Operational lifecycle details; **Applicable User Role:** Committee member / assigned executive; **Priority:** High; **Test Type:** Positive
- **Preconditions:** Open synthetic request visible to acting member; at least one approved request for completion substep.
- **Test Data:** Short comment; near-future due date; completion note.
- **Step-by-Step Procedure:** 1. Open **Committee requests** and the synthetic detail. 2. Add a comment and save. 3. Set/change due date where the control is available. 4. For the approved request, use **Complete**. 5. Reopen details and inspect activity/history.
- **Expected Result:** Authorized actions save, due/overdue labels reflect the date, completion is recorded once, and chronological activity displays actors and transitions. Unavailable actions are recorded as N/A with reason.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### CREQ-008 — Multi-committee context and expired authority
- **Test Case ID:** CREQ-008; **Test Scenario:** Multi-committee context and expired authority
- **Module:** Committee Requests; **Feature:** Committee assignment/context isolation; **Applicable User Role:** Multi-committee member; **Priority:** Critical; **Test Type:** Security / Boundary
- **Preconditions:** Member has two active synthetic assignments and one authority that can be expired by staging owner between runs (do not edit account setup yourself).
- **Test Data:** One request per committee; active and owner-prepared expired authority cases.
- **Step-by-Step Procedure:** 1. Sign in and set active committee context to Committee A using the visible context selector. 2. Open request list and record visible scope. 3. Switch to Committee B and compare. 4. Ask owner to prepare an expired-authority variant, then repeat claim/approval attempt.
- **Expected Result:** Data/action eligibility follows the active assignment and request committee; expired assignment/authority is not eligible. No cross-committee record count or details leak.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### Document security and cross-committee requests (DREQ)

##### DREQ-001 — Create cross-committee access request
- **Test Case ID:** DREQ-001; **Test Scenario:** Create cross-committee access request
- **Module:** Document Requests; **Feature:** Submit access request; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Member has active committee context; another committee exists.
- **Test Data:** Target committee; synthetic subject/purpose; optional date/reference.
- **Step-by-Step Procedure:** 1. Open **Requests**. 2. Click **New request**. 3. Select target committee, **General document access**, enter subject and purpose, optionally choose a listed approved/non-restricted document or requested-by date. 4. Click **Send request** and confirm.
- **Expected Result:** Request appears under **My requests (Outgoing)** as pending; receiving committee is notified; due date is interpreted as PHT date. Listed document choices are only currently eligible known targets.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DREQ-002 — Receiving committee decides and grants expiring access
- **Test Case ID:** DREQ-002; **Test Scenario:** Receiving committee decides and grants expiring access
- **Module:** Document Requests; **Feature:** Request approval and share; **Applicable User Role:** Receiving committee member; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Pending synthetic request; receiving member active in target committee; owner supplies an approved, non-restricted synthetic target document.
- **Test Data:** Selected approved document; decision note.
- **Step-by-Step Procedure:** 1. Sign in as receiving committee member and open **Requests → Incoming**. 2. Open the request. 3. Approve and select the supplied document. 4. Sign in as requesting committee member and open **Documents → Shared**; download the shared document.
- **Expected Result:** Request transitions to approved, share is active and expiring per configured policy, notification is delivered in staging, and recipient can access only the granted approved document/version.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DREQ-003 — Restricted, unapproved or foreign-committee document rejected
- **Test Case ID:** DREQ-003; **Test Scenario:** Restricted, unapproved or foreign-committee document rejected
- **Module:** Document Requests; **Feature:** Approval eligibility; **Applicable User Role:** Receiving committee member / administrator; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Pending synthetic request; owner provides restricted and unapproved documents in destination committee and a foreign committee document.
- **Test Data:** Each ineligible document record.
- **Step-by-Step Procedure:** 1. Open incoming request and attempt to select an ineligible document if visible. 2. Submit approval. 3. Record validation/denial; do not try alternate API tooling.
- **Expected Result:** Approval cannot grant restricted, non-approved, missing-binary, or wrong-committee documents, including through administrator override on this request flow. Request is not falsely completed with access.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DREQ-004 — Creator cannot decide own request; can cancel while pending
- **Test Case ID:** DREQ-004; **Test Scenario:** Creator cannot decide own request; can cancel while pending
- **Module:** Document Requests; **Feature:** Ownership and cancellation; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** Negative / Positive
- **Preconditions:** A pending synthetic outgoing request created by this user.
- **Test Data:** Request ID.
- **Step-by-Step Procedure:** 1. Open **Requests → My requests (Outgoing)**. 2. Check that approve/decline is not offered to creator. 3. Use **Cancel** on this synthetic pending request and confirm if prompted. 4. Reopen the record.
- **Expected Result:** Creator cannot decide own request; creator can cancel while pending; status/history reflect cancellation. Do not cancel pre-existing QA or retained records.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DREQ-005 — Offer, accept, reject and receipt distinction
- **Test Case ID:** DREQ-005; **Test Scenario:** Offer, accept, reject and receipt distinction
- **Module:** Document Requests; **Feature:** Document offer and acknowledgement; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** Positive / Boundary
- **Preconditions:** Owner has an approved, non-restricted synthetic document; receiver is in target committee.
- **Test Data:** Offer note; target committee.
- **Step-by-Step Procedure:** 1. In Documents, open the approved document's action menu and select **Offer/Share** if available. 2. Submit an offer to the other committee. 3. Sign in as recipient committee and accept it. 4. Inspect the resulting request/status and any separate **Acknowledge receipt** control if shown.
- **Expected Result:** Offer is pending until target committee accepts; accepted offer grants the document under the request share rules. Receipt acknowledgement is a separate state and is not inferred from merely viewing/downloading.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### Document management security (DMS)

##### DMS-001 — Approved committee root visibility and isolation
- **Test Case ID:** DMS-001; **Test Scenario:** Approved committee root visibility and isolation
- **Module:** Documents Management System; **Feature:** Private committee roots; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Security / Positive
- **Preconditions:** Two synthetic committee members with separate assignments.
- **Test Data:** Each member's **Documents → Home**.
- **Step-by-Step Procedure:** 1. Sign in as Committee A member and open **Documents**. 2. Record visible committee root/folders. 3. Repeat as Committee B member.
- **Expected Result:** Each member sees only own committee root and separately authorized resources; no foreign folder names/counts or documents appear.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-002 — Upload valid synthetic document and verify metadata/status
- **Test Case ID:** DMS-002; **Test Scenario:** Upload valid synthetic document and verify metadata/status
- **Module:** Documents Management System; **Feature:** Private upload; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Active member assignment and writable own committee folder.
- **Test Data:** Harmless synthetic PDF; title `UAT sample only`; optional description.
- **Step-by-Step Procedure:** 1. Open **Documents** and navigate to own committee folder. 2. Open **Location actions → Upload document**. 3. Enter title, select the synthetic file, retain own committee destination. 4. Click **Upload**. 5. Open document **Details**.
- **Expected Result:** Upload is private, metadata/size/type and status display, initial version/history is present, and no public file URL is offered. Initial status follows the implemented workflow (normally draft).
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-003 — Reject unsupported or mismatched upload safely
- **Test Case ID:** DMS-003; **Test Scenario:** Reject unsupported or mismatched upload safely
- **Module:** Documents Management System; **Feature:** Upload validation; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Negative / Security
- **Preconditions:** Own committee Documents page; use disposable benign files only.
- **Test Data:** Harmless `.txt` file and a text file renamed with an allowed suffix; no malware or confidential content.
- **Step-by-Step Procedure:** 1. Open **Upload document**. 2. Select an unsupported file and submit. 3. Repeat with the benign extension/MIME mismatch if permitted. 4. Observe validation and resulting list.
- **Expected Result:** Invalid extension/detected MIME/size is rejected with a useful message; no inaccessible or partial document appears and no unsafe file is downloadable.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-004 — Submit document for review and test status transitions
- **Test Case ID:** DMS-004; **Test Scenario:** Submit document for review and test status transitions
- **Module:** Documents Management System; **Feature:** Draft → review → approval; **Applicable User Role:** Committee member / Project Head / Facilitating Officer; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Synthetic draft uploaded by member; active distinct reviewer and approver configured for same committee.
- **Test Data:** Synthetic draft title and decision notes.
- **Step-by-Step Procedure:** 1. As uploader, open document **Details** and click **Submit for review**. 2. As Project Head, open its review action and choose forward/approve-for-next-stage or return for revision. 3. If forwarded, as assigned Facilitating Officer, approve the synthetic document. 4. Reopen details after each transition.
- **Expected Result:** Only valid state transitions are offered; each change updates status/history/activity and notifications; document becomes share-eligible only after approved.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-005 — Uploader cannot review own document; ordinary member cannot approve
- **Test Case ID:** DMS-005; **Test Scenario:** Uploader cannot review own document; ordinary member cannot approve
- **Module:** Documents Management System; **Feature:** Separation of duties; **Applicable User Role:** Committee member; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Pending review and pending approval synthetic documents.
- **Test Data:** Uploader account and ordinary non-authority member.
- **Step-by-Step Procedure:** 1. As uploader, open pending review document. 2. Attempt to review it. 3. As ordinary member, open pending approval document and attempt final decision.
- **Expected Result:** Uploader cannot review own document; ordinary member without active configured authority cannot approve; actions are denied server-side if a direct link is available.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-006 — Revision creates a new version without overwriting approved binary
- **Test Case ID:** DMS-006; **Test Scenario:** Revision creates a new version without overwriting approved binary
- **Module:** Documents Management System; **Feature:** Versioning/revision; **Applicable User Role:** Document uploader; **Priority:** High; **Test Type:** Positive
- **Preconditions:** Uploader-owned synthetic document with an approved version; use a dummy file.
- **Test Data:** Second synthetic PDF, clearly labeled revision 2.
- **Step-by-Step Procedure:** 1. Open approved document details. 2. Select **Upload revision**. 3. Choose second dummy PDF and submit. 4. Inspect Versions/history and, as recipient, attempt to download while revision is pending.
- **Expected Result:** New version is recorded; approved binary/history is retained, not overwritten. A recipient cannot download a pending revision instead of the approved version.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-007 — Create, nest, rename and navigate a personal folder
- **Test Case ID:** DMS-007; **Test Scenario:** Create, nest, rename and navigate a personal folder
- **Module:** Documents Management System; **Feature:** Personal folders; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** Positive
- **Preconditions:** Member's own Documents workspace; synthetic empty personal folder area.
- **Test Data:** `UAT Personal A`, child `UAT Child`.
- **Step-by-Step Procedure:** 1. Open personal folders area and use **New folder**. 2. Create `UAT Personal A`; open it and create `UAT Child`. 3. Rename the child using **Rename folder**. 4. Follow breadcrumb/Home links back and reopen it.
- **Expected Result:** Folder hierarchy and names persist, breadcrumbs/navigation are correct, and personal folders do not become committee document-access grants.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-008 — Move/archive/restore/delete-empty folder using synthetic data
- **Test Case ID:** DMS-008; **Test Scenario:** Move/archive/restore/delete-empty folder using synthetic data
- **Module:** Documents Management System; **Feature:** Folder lifecycle; **Applicable User Role:** Folder owner/manager; **Priority:** High; **Test Type:** Positive / Boundary
- **Preconditions:** Synthetic empty nested folder; manager account. Do not use retained folders.
- **Test Data:** `UAT Lifecycle Folder`.
- **Step-by-Step Procedure:** 1. Open the synthetic folder. 2. Use **Move folder** to a permitted same-scope parent and save. 3. Use **Archive folder** and confirm. 4. Locate Archived folders and click **Restore**. 5. Only after confirming it is empty and synthetic, use **Delete empty folder** if offered.
- **Expected Result:** Move preserves scope; archive hides folder while retaining contents; restore returns it only if permitted and without adding grants; permanent deletion is offered only for eligible empty folder. If personal-folder restore is denied by current policy, record it as an implementation limitation, not a failure of an allowed action.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-009 — Move document between allowed folders preserves document identity/history
- **Test Case ID:** DMS-009; **Test Scenario:** Move document between allowed folders preserves document identity/history
- **Module:** Documents Management System; **Feature:** Document placement/move; **Applicable User Role:** Document owner; **Priority:** Critical; **Test Type:** Positive / Boundary
- **Preconditions:** Synthetic document and two same-scope committee folders; do not move retained records.
- **Test Data:** Capture document title/status/version/shares before move.
- **Step-by-Step Procedure:** 1. In Documents workspace, move the synthetic document to the second permitted folder using the row/card action or drag-and-drop. 2. Reopen details and compare recorded properties.
- **Expected Result:** Only organizational folder location changes; owner, status, shares, stored file/hash, versions and history remain unchanged. Cross-scope destination is unavailable/denied.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-010 — Council Shared requires explicit unexpired grant
- **Test Case ID:** DMS-010; **Test Scenario:** Council Shared requires explicit unexpired grant
- **Module:** Documents Management System; **Feature:** Council Shared access; **Applicable User Role:** Adviser / granted committee member; **Priority:** Critical; **Test Type:** Security / Positive
- **Preconditions:** Synthetic member with no grant and another with an explicit future grant; owner-prepared test setup.
- **Test Data:** Council Shared root; approved document separately shared only if testing document access.
- **Step-by-Step Procedure:** 1. As ungranted member, open Documents and try Council Shared stable URL. 2. As granted member, open Council Shared. 3. Try opening/downloading a document inside without a document grant. 4. Ask owner to revoke/expire the folder grant, then refresh.
- **Expected Result:** Ungranted user cannot view folder; explicit valid grant allows folder visibility only. Folder grant alone does not allow document binary access; revoke/expiry removes folder access.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-011 — Share/revoke/expiry and approved-only constraint
- **Test Case ID:** DMS-011; **Test Scenario:** Share/revoke/expiry and approved-only constraint
- **Module:** Documents Management System; **Feature:** Admin Send/direct share; **Applicable User Role:** Adviser / legacy administrator; **Priority:** Critical; **Test Type:** Positive / Security
- **Preconditions:** Synthetic approved and draft documents; Adviser or legacy sensitive admin; recipient committee synthetic account.
- **Test Data:** Approved document and short future expiry; draft as negative comparison.
- **Step-by-Step Procedure:** 1. As Adviser, open approved doc **Details → Sharing**. 2. Share to a test committee with expiry. 3. Verify recipient sees only approved content. 4. Attempt to share draft if the control is exposed. 5. Revoke the test share and retest recipient access.
- **Expected Result:** Only approved document can be shared; share is scoped/expiring; revoke removes access. Member cannot use direct admin share controls. No folder access is implied.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-012 — Search, filters, sort, pagination and empty state
- **Test Case ID:** DMS-012; **Test Scenario:** Search, filters, sort, pagination and empty state
- **Module:** Documents Management System; **Feature:** Find documents; **Applicable User Role:** Committee member / Adviser; **Priority:** Medium; **Test Type:** Positive / UI
- **Preconditions:** At least two synthetic authorized documents with distinct titles, status and type.
- **Test Data:** Search a unique title token; one status/type filter.
- **Step-by-Step Procedure:** 1. Open **Documents**. 2. Use **Search this location** for the unique token. 3. Open **View options** and filter by status/type; apply. 4. Change sort order if offered. 5. Search for a unique nonexistent token.
- **Expected Result:** Result set narrows only within authorized scope; active filter/sort state is clear; empty state appears for no match; reset returns the full authorized set. Pagination, if enough synthetic records exist, retains query/filter state.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-013 — Browser Back/Forward restores folder state
- **Test Case ID:** DMS-013; **Test Scenario:** Browser Back/Forward restores folder state
- **Module:** Documents Management System; **Feature:** Stable folder navigation; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** UI / Positive
- **Preconditions:** Two authorized nested folders.
- **Test Data:** Folder A and child B stable URLs.
- **Step-by-Step Procedure:** 1. Open Documents Home. 2. Open Folder A, then child B. 3. Use browser **Back**, then **Forward**. 4. Verify breadcrumb and visible contents each time.
- **Expected Result:** Browser history restores the corresponding folder and breadcrumb state; navigation remains within the authorized workspace.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-014 — Pin and unpin a member folder
- **Test Case ID:** DMS-014; **Test Scenario:** Pin and unpin a member folder
- **Module:** Documents Management System; **Feature:** Pinned folders; **Applicable User Role:** Committee member; **Priority:** Medium; **Test Type:** Positive / UI
- **Preconditions:** Member workspace and an authorized synthetic folder that can be pinned.
- **Test Data:** `UAT Pinned Folder`.
- **Step-by-Step Procedure:** 1. Open the folder's **Actions** menu or properties. 2. Choose **Pin folder**. 3. Confirm it appears in the pinned folder navigation. 4. Choose **Unpin** and verify it leaves the pinned list while the folder itself remains.
- **Expected Result:** Pin state persists for this user and does not change folder permissions, location, or other members' pin state.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### DMS-015 — Document properties, status history and activity
- **Test Case ID:** DMS-015; **Test Scenario:** Document properties, status history and activity
- **Module:** Documents Management System; **Feature:** Document detail/history; **Applicable User Role:** Document owner / authorized member; **Priority:** Medium; **Test Type:** Positive
- **Preconditions:** Authorized synthetic document with at least one workflow transition and revision/activity entry.
- **Test Data:** Synthetic document only.
- **Step-by-Step Procedure:** 1. Open Documents and open the row/card **Details** control. 2. Inspect properties, classification/type, versions and history/activity tabs if present. 3. Switch detail tabs and close the dialog. 4. Reopen it and check that stored entries remain.
- **Expected Result:** Metadata and available status/version history correspond to the synthetic record, inactive tabs do not show unrelated data, and no unauthorized storage path or private record is exposed. If a preview control is not visibly implemented, note preview as a verification gap rather than assuming it exists.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### Guest requests and receipts (GREQ)

##### GREQ-001 — Public operational request links route to correct form provider
- **Test Case ID:** GREQ-001; **Test Scenario:** Public operational request links route to correct form provider
- **Module:** Guest Requests; **Feature:** Public request routing; **Applicable User Role:** Unauthenticated guest/request submitter; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Staging external form URLs configured; do not submit externally.
- **Test Data:** CFIM, CHEAR and CADS operational route links.
- **Step-by-Step Procedure:** 1. Open public landing page signed out. 2. In **Requests and contact**, click each available request action for Funds, Assistance, and Document tracking. 3. Note destination URL/page, but do not send a real external form.
- **Expected Result:** Each configured public link redirects only to its mapped external request form; unsupported/disabled/unknown committee route fails safely. Mark incomplete configuration BLOCKED.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### GREQ-002 — Guest request appears in committee-scoped internal queue
- **Test Case ID:** GREQ-002; **Test Scenario:** Guest request appears in committee-scoped internal queue
- **Module:** Guest Requests; **Feature:** Imported guest request review; **Applicable User Role:** Committee member / Project Head; **Priority:** Critical; **Test Type:** Positive / Security
- **Preconditions:** Staging owner provides a synthetic imported guest row; member belongs to that committee.
- **Test Data:** Synthetic guest reference with no real personal data.
- **Step-by-Step Procedure:** 1. Sign in as committee member. 2. Open **Guest requests** from navigation. 3. Search/filter by synthetic reference and open **Review details and history**. 4. Repeat as a member of another committee.
- **Expected Result:** Correct committee user sees permitted row and history; other committee cannot see details/attachment. Executive oversight, if tested, shows identity-free metadata only.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### GREQ-003 — Guest review, forward, approval/rejection/corrections
- **Test Case ID:** GREQ-003; **Test Scenario:** Guest review, forward, approval/rejection/corrections
- **Module:** Guest Requests; **Feature:** Guest workflow; **Applicable User Role:** Project Head / Facilitating Officer; **Priority:** Critical; **Test Type:** Positive
- **Preconditions:** Separate synthetic non-CADS guest records at pending review; active reviewer and distinct assigned approver configured.
- **Test Data:** Review/decision notes and assigned FO.
- **Step-by-Step Procedure:** 1. As Project Head, open detail and click **Claim review**. 2. Enter notes and **Forward for approval**, selecting the FO. 3. As FO, open the assigned item and perform **Approve**. 4. On a separate synthetic item, try **Request corrections** or **Reject**.
- **Expected Result:** State advances only through valid stages; reviewer cannot be final approver; notes, activity and status notification are recorded. External mail is only considered delivered if queue/mail sink confirms it.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### GREQ-004 — CADS Secretariat tracking number; no document delivery
- **Test Case ID:** GREQ-004; **Test Scenario:** CADS Secretariat tracking number; no document delivery
- **Module:** Guest Requests; **Feature:** CADS tracking; **Applicable User Role:** CADS Secretariat; **Priority:** Critical; **Test Type:** Positive / Security
- **Preconditions:** Synthetic CADS guest record; active CADS Secretariat member.
- **Test Data:** Unique synthetic tracking number; short optional note.
- **Step-by-Step Procedure:** 1. Open CADS guest detail. 2. Enter a unique synthetic value in **Tracking number** and optional **Secretariat note**. 3. Click **Assign tracking number**. 4. Inspect activity/history and delivery controls.
- **Expected Result:** Tracking assignment is recorded with PHT presentation and notification is queued to test address; duplicate number is rejected. CADS has no guest document-delivery action or binary delivery.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### GREQ-005 — Guest email confirmation, delivery grant and revoke (non-CADS)
- **Test Case ID:** GREQ-005; **Test Scenario:** Guest email confirmation, delivery grant and revoke (non-CADS)
- **Module:** Guest Requests; **Feature:** Recipient verification and fulfillment; **Applicable User Role:** Assigned Facilitating Officer; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Synthetic approved CFIM/CHEAR guest request and synthetic approved committee document; staging mail sink enabled.
- **Test Data:** Exact synthetic requester email; verification note; delivery document.
- **Step-by-Step Procedure:** 1. Open guest details and use **Record confirmation** with exact requester email and how verified. 2. Use **Queue delivery** with approved document. 3. Confirm staging delivery attempt/history. 4. If a grant is present, revoke it with a synthetic reason and test the guest link again.
- **Expected Result:** Exact email and non-empty reason required; delivery is for approved non-CADS workflow only; link is controlled/revocable; queued/sent mail or GET alone does not mark fulfilled.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### GREQ-006 — Receipt GET does not fulfill; explicit receipt POST does
- **Test Case ID:** GREQ-006; **Test Scenario:** Receipt GET does not fulfill; explicit receipt POST does
- **Module:** Guest Requests; **Feature:** Guest receipt capability; **Applicable User Role:** Unauthenticated guest/request submitter; **Priority:** Critical; **Test Type:** Security / Positive
- **Preconditions:** Owner supplies synthetic issued receipt link/capability for a fulfilled non-CADS guest delivery; test recipient inbox.
- **Test Data:** Synthetic signed receipt link.
- **Step-by-Step Procedure:** 1. Open the receipt link with GET and inspect confirmation page. 2. Do not click confirmation and check record remains unacknowledged through authorized internal view. 3. Click the explicit confirmation button (POST) once. 4. Revisit link and observe duplicate behavior.
- **Expected Result:** GET is no-store/no-referrer confirmation only and does not fulfill; only explicit CSRF-protected POST consumes capability and records guest receipt. Email open/download alone never fulfills; replay is safely handled.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

### Stage 2 — Main System Functionality

#### Member portal (MEM)

##### MEM-001 — Dashboard loads committee-scoped summary and recent activity
- **Test Case ID:** MEM-001; **Test Scenario:** Dashboard loads committee-scoped summary and recent activity
- **Module:** Member Portal; **Feature:** Dashboard; **Applicable User Role:** Committee member; **Priority:** High; **Test Type:** Positive
- **Preconditions:** Synthetic member assignment; optional known synthetic activity.
- **Test Data:** Member dashboard.
- **Step-by-Step Procedure:** 1. Sign in as member. 2. Open **Dashboard**. 3. Note committee label, summary/queue, recent activity and empty-state panels. 4. Open an available request detail row.
- **Expected Result:** Dashboard names the active committee and shows only authorized summary/activity; row opens the corresponding authorized detail; absent records show helpful empty states, not errors.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### MEM-002 — Switch active committee context
- **Test Case ID:** MEM-002; **Test Scenario:** Switch active committee context
- **Module:** Member Portal; **Feature:** Committee context; **Applicable User Role:** Multi-committee member; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Two active synthetic committee assignments.
- **Test Data:** Committee A and B.
- **Step-by-Step Procedure:** 1. Open dashboard. 2. Use the committee context selector to choose A. 3. Note dashboard/tasks/documents. 4. Switch to B and reopen those pages.
- **Expected Result:** Page header and available work update to selected context; no inaccessible records from the other committee are included; invalid/unassigned selection is rejected and context remains valid.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### MEM-003 — Profile name/email update and password policy
- **Test Case ID:** MEM-003; **Test Scenario:** Profile name/email update and password policy
- **Module:** Member Portal; **Feature:** Profile and password; **Applicable User Role:** Committee member; **Priority:** Medium; **Test Type:** Positive / Negative
- **Preconditions:** Synthetic password-enabled member; use reversible synthetic name/email.
- **Test Data:** New display name/email; wrong current password and then correct current password with matching new password.
- **Step-by-Step Procedure:** 1. Open **Profile → Profile**. 2. Change synthetic display name/email and click **Save changes**. 3. Open **Password & security**. 4. Submit once with wrong current password, then with correct current password and matching policy-compliant new password. 5. Sign in with the new password only if authorized and reset by owner if needed.
- **Expected Result:** Self-profile update succeeds; assignments/positions are not editable here. Wrong current password or policy/confirmation mismatch is rejected; valid update succeeds. Avoid changing a shared UAT account password.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### MEM-004 — Profile photo validation/removal
- **Test Case ID:** MEM-004; **Test Scenario:** Profile photo validation/removal
- **Module:** Member Portal; **Feature:** Profile photo; **Applicable User Role:** Committee member; **Priority:** Medium; **Test Type:** Positive / Negative
- **Preconditions:** Synthetic profile; owner confirms profile photo may be changed.
- **Test Data:** Benign JPG/PNG/WebP under 4 MB and unsupported file.
- **Step-by-Step Procedure:** 1. Open **Profile → Photo**. 2. Choose valid synthetic image and click **Upload photo**. 3. Verify avatar updates. 4. Try unsupported/over-limit benign file if owner supplied. 5. Use **Remove photo** only on synthetic account and confirm.
- **Expected Result:** Supported image works; invalid type/size rejected; removal returns initials. Do not use real personal photos.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### MEM-005 — Search and My Tasks are scope-aware
- **Test Case ID:** MEM-005; **Test Scenario:** Search and My Tasks are scope-aware
- **Module:** Member Portal; **Feature:** Search and tasks; **Applicable User Role:** Committee member / multi-committee member; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Synthetic records with distinct searchable title in assigned and unassigned committees.
- **Test Data:** Unique title tokens.
- **Step-by-Step Procedure:** 1. Open **Search**, enter the assigned record token and submit. 2. Search for the unassigned record token. 3. Open **My Tasks**, inspect each queue and counts. 4. Switch committee context if available and repeat.
- **Expected Result:** Search and task counts include only authorized items/actions for active context; hidden/revoked documents do not appear; no results produces an empty state.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### MEM-006 — Notifications read and read-all actions
- **Test Case ID:** MEM-006; **Test Scenario:** Notifications read and read-all actions
- **Module:** Member Portal; **Feature:** Notifications; **Applicable User Role:** Committee member / administrator; **Priority:** Medium; **Test Type:** Positive
- **Preconditions:** At least one unread synthetic notification generated by a test workflow.
- **Test Data:** Synthetic notification only.
- **Step-by-Step Procedure:** 1. Open notification bell. 2. Open one notification and note read/unread indicator. 3. Reopen bell and choose **Mark all as read** if shown. 4. Refresh.
- **Expected Result:** Selected notification and read-all state persist; notification links lead only to authorized resource; no other user's notification details appear.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### Administration (ADM)

##### ADM-001 — Admin dashboard and analytics filters
- **Test Case ID:** ADM-001; **Test Scenario:** Admin dashboard and analytics filters
- **Module:** Administration; **Feature:** Dashboard/analytics; **Applicable User Role:** Adviser / executive administrator; **Priority:** High; **Test Type:** Positive
- **Preconditions:** Authorized admin subtype account; synthetic summary data.
- **Test Data:** Date range including synthetic records; one committee filter.
- **Step-by-Step Procedure:** 1. Open `/admin/dashboard` and inspect pending work and expiry summaries. 2. Open **Analytics**. 3. Set From/To dates and committee; click **Apply filters**. 4. Click reset if offered.
- **Expected Result:** Counts and tables render for the selected period/scope; empty period displays empty state. No records outside permitted admin scope are exposed to an executive. Numbers are informational, not modified by viewing.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-002 — Member search and filters
- **Test Case ID:** ADM-002; **Test Scenario:** Member search and filters
- **Module:** Administration; **Feature:** Member management list; **Applicable User Role:** Adviser / legacy administrator; **Priority:** High; **Test Type:** Positive
- **Preconditions:** Sensitive-admin account and at least two synthetic members.
- **Test Data:** Synthetic name/email token and committee filter.
- **Step-by-Step Procedure:** 1. Open **Members**. 2. Search token in **Search members**. 3. Apply a committee filter and click **Filter**. 4. Reset filters.
- **Expected Result:** Results and count match authorized search/filter; search values persist appropriately; filter does not expose hidden fields or allow unrelated users to administer themselves.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-003 — Create/edit a synthetic member and committee assignments
- **Test Case ID:** ADM-003; **Test Scenario:** Create/edit a synthetic member and committee assignments
- **Module:** Administration; **Feature:** Member account administration; **Applicable User Role:** Adviser / legacy administrator; **Priority:** Critical; **Test Type:** Positive / Boundary
- **Preconditions:** Synthetic member account setup authorized; no real person data.
- **Test Data:** Synthetic name/email, member role, one active known committee assignment and position.
- **Step-by-Step Procedure:** 1. Open **Members → Add member**. 2. Enter synthetic account details and assignment; save. 3. Reopen **Edit** and update only synthetic position/assignment. 4. Save and verify list/profile reflects it.
- **Expected Result:** Account and assignment save; active known committee/position displayed; invalid/unknown committee or invalid fields are rejected. Do not set or record credentials in this document.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-004 — Admin subtype and workflow authority restrictions
- **Test Case ID:** ADM-004; **Test Scenario:** Admin subtype and workflow authority restrictions
- **Module:** Administration; **Feature:** Administrator scope/authority configuration; **Applicable User Role:** Adviser / executive administrator; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** One Adviser and one executive admin; synthetic authority setup approved.
- **Test Data:** Workflow authorities for a test committee.
- **Step-by-Step Procedure:** 1. As Adviser, open **Committee workflow authorities**. 2. Set active reviewer and separate approver; save. 3. Verify readiness indicator. 4. Sign in as executive admin and try the same page/action by direct URL.
- **Expected Result:** Super Admin can configure valid eligible authorities; incomplete or duplicate/ineligible selection is blocked. Executive cannot administer workflow authorities. Never promote/demote actual admins during client UAT.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-005 — Council roster add/update
- **Test Case ID:** ADM-005; **Test Scenario:** Council roster add/update
- **Module:** Administration; **Feature:** Council roster; **Applicable User Role:** Administrator; **Priority:** Medium; **Test Type:** Positive / Negative
- **Preconditions:** Signed-in admin and synthetic roster record.
- **Test Data:** Synthetic name/email, operational committee, active/inactive state.
- **Step-by-Step Procedure:** 1. Open **Council roster**. 2. Add a synthetic entry and click **Save entry**. 3. Edit status or committee and save. 4. Confirm public visibility follows directory configuration.
- **Expected Result:** Valid entry persists; invalid email/unknown committee is rejected; inactive entry is not presented as active public contact. Public exposure must match configured behavior.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-006 — Public CMS draft, preview and publish
- **Test Case ID:** ADM-006; **Test Scenario:** Public CMS draft, preview and publish
- **Module:** Administration; **Feature:** Public content management; **Applicable User Role:** Adviser / legacy administrator; **Priority:** Critical; **Test Type:** Positive / Security
- **Preconditions:** Sensitive-admin access and a low-risk synthetic content change approved for staging.
- **Test Data:** Add `UAT preview only` to a non-sensitive draft field; no real email/phone or private detail.
- **Step-by-Step Procedure:** 1. Open **Content**. 2. Make the synthetic text change and click **Save draft**. 3. Use **Preview** and compare the preview marker/content. 4. Confirm public landing page still shows prior published content. 5. Publish only if staging owner expressly authorizes; otherwise stop after preview.
- **Expected Result:** Draft saves and preview reflects it; public visitor sees published content only until explicit publish. Public payload does not expose draft/private email fields. Publishing is a consequential state change requiring owner approval.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-007 — Executive admin cannot perform sensitive member/CMS administration
- **Test Case ID:** ADM-007; **Test Scenario:** Executive admin cannot perform sensitive member/CMS administration
- **Module:** Administration; **Feature:** Sensitive admin boundary; **Applicable User Role:** President / VP Internal / VP External; **Priority:** Critical; **Test Type:** Security / Negative
- **Preconditions:** Executive admin test account and known non-sensitive target URL.
- **Test Data:** `/admin/members/create`, `/admin/content`, and workflow authority URL.
- **Step-by-Step Procedure:** 1. Sign in as executive. 2. Attempt each page through navigation if visible, then enter the exact URL directly. 3. Do not save or alter anything.
- **Expected Result:** Sensitive management pages/actions deny access; visible read-only/oversight areas remain limited to implemented scope. URL denial must be server-side.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-008 — Admin document search/export and safe synthetic admin action
- **Test Case ID:** ADM-008; **Test Scenario:** Admin document search/export and safe synthetic admin action
- **Module:** Administration; **Feature:** Document administration; **Applicable User Role:** Adviser / legacy administrator; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Admin account; synthetic document fixtures; owner approves export of synthetic-only results.
- **Test Data:** Synthetic document title/committee/status filters.
- **Step-by-Step Procedure:** 1. Open **Admin → Documents**. 2. Filter by committee/status/uploader and inspect results. 3. Export CSV only if owner confirms filtered data contains synthetic records only. 4. Open a synthetic document's details; inspect restore/share/revision controls as applicable, without changing production-like records.
- **Expected Result:** Admin list/filter and authorized export work; private binary access stays policy-checked; archived docs are clearly labeled and retain history; never export personal/real document data.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-009 — Committee directory content editing stays draft until publication
- **Test Case ID:** ADM-009; **Test Scenario:** Committee directory content editing stays draft until publication
- **Module:** Administration; **Feature:** Committee management; **Applicable User Role:** Adviser / legacy administrator; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Sensitive-admin account; staging owner approves a reversible synthetic committee text edit.
- **Test Data:** Synthetic blurb suffix `UAT only` on a staging/demo committee only.
- **Step-by-Step Procedure:** 1. Open **Committees** and choose a staging/demo committee's **Edit** action. 2. Change only its synthetic blurb and click **Save draft**. 3. Preview the public page. 4. Confirm public landing page is unchanged until the content is explicitly published; do not publish absent owner approval.
- **Expected Result:** Committee draft is saved and previewed; public directory continues to show published data. Committee identity keys and official records are not replaced by demo entries.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-010 — Admin document-request queue filters and safe recovery boundary
- **Test Case ID:** ADM-010; **Test Scenario:** Admin document-request queue filters and safe recovery boundary
- **Module:** Administration; **Feature:** Document request administration; **Applicable User Role:** Adviser / executive administrator; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Synthetic pending document request; staging owner confirms the subtype's expected controls.
- **Test Data:** Synthetic request; status/kind/committee/date filters.
- **Step-by-Step Procedure:** 1. Open **Admin → Requests**. 2. Search the synthetic subject and apply status/kind/committee filters. 3. Open its details. 4. Inspect any decision/cancel/recovery actions, but perform recovery only on a synthetic stalled record and only as Adviser/legacy admin with owner approval.
- **Expected Result:** List filters preserve scope and detail; executive metadata visibility does not grant sensitive recovery. Recovery requires permitted state and reason; no document binary access is inferred from request administration.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### ADM-011 — Committee request administration and override reason
- **Test Case ID:** ADM-011; **Test Scenario:** Committee request administration and override reason
- **Module:** Administration; **Feature:** Workflow oversight/recovery; **Applicable User Role:** Adviser / Super Admin; **Priority:** High; **Test Type:** Positive / Security
- **Preconditions:** Synthetic pending/stalled committee request; active configured authorities; owner approval for a state-changing test.
- **Test Data:** Synthetic recovery reason and eligible replacement authority.
- **Step-by-Step Procedure:** 1. Open **Admin → Committee requests** and find the synthetic record. 2. Inspect assignment/deadline/override actions. 3. Only for a prepared stalled record, use the Adviser recovery/override action with a specific reason and eligible replacement if required. 4. Reopen history.
- **Expected Result:** Super Admin-only recovery records actor/reason and activity; invalid authority/separation-of-duties choice is rejected. Executive admin cannot use Adviser-only override; ordinary workflow is not bypassed casually.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

### Stage 3 — UI, Negative and Boundary Cases

#### Public website and contact (PUB)

##### PUB-001 — Landing page, navigation and published directory
- **Test Case ID:** PUB-001; **Test Scenario:** Landing page, navigation and published directory
- **Module:** Public Website; **Feature:** Landing page/navigation/directory; **Applicable User Role:** Public visitor; **Priority:** High; **Test Type:** Positive / UI
- **Preconditions:** Signed out; public content available.
- **Test Data:** `/` and visible navigation anchors.
- **Step-by-Step Procedure:** 1. Open `/`. 2. Use **Explore Committees**, directory search/toggle, and **Contact** navigation. 3. Open a committee detail and inspect name, blurb, roster and request action. 4. Use browser Back.
- **Expected Result:** Published landing content and configured committee directory render; links navigate to matching section; unavailable directory entries/forms are not invented; no private member details appear.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### PUB-002 — Contact form success and required-field validation
- **Test Case ID:** PUB-002; **Test Scenario:** Contact form success and required-field validation
- **Module:** Public Website; **Feature:** Contact the council; **Applicable User Role:** Public visitor; **Priority:** High; **Test Type:** Positive / Negative
- **Preconditions:** Staging contact recipient verified and test mail sink enabled; signed out.
- **Test Data:** Fictional sender name/email, benign subject/message, configured test recipient.
- **Step-by-Step Procedure:** 1. Click **Contact the council**. 2. Submit with required field(s) blank and observe validation. 3. Enter synthetic valid values and click the form submit button. 4. Observe success panel; confirm mail only in staging test inbox if available.
- **Expected Result:** Invalid form does not submit; valid form shows the implemented success message and queues mail to verified configured contact. No contact recipient verification error is hidden or misreported as successful delivery.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### PUB-003 — Public guest form redirect does not claim in-app submission
- **Test Case ID:** PUB-003; **Test Scenario:** Public guest form redirect does not claim in-app submission
- **Module:** Public Website; **Feature:** Request receipt/reference expectation; **Applicable User Role:** Unauthenticated guest/request submitter; **Priority:** High; **Test Type:** Boundary
- **Preconditions:** No external form submission intended.
- **Test Data:** Public CFIM/CHEAR/CADS request buttons.
- **Step-by-Step Procedure:** 1. Click one public request button. 2. Observe whether browser goes to configured external Google Form. 3. Return without submitting. 4. Open `/request/unknown` directly.
- **Expected Result:** Supported routes redirect to provider rather than create an in-app record; unsupported committee key is not accepted. Public page does not promise an in-app reference/status receipt. Actual external receipt behavior requires verification with form owner and is outside safe client UAT.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### PUB-004 — Public contact/request route input handling and throttling boundary
- **Test Case ID:** PUB-004; **Test Scenario:** Public contact/request route input handling and throttling boundary
- **Module:** Public Website; **Feature:** Invalid public submissions/rate limits; **Applicable User Role:** Public visitor; **Priority:** Medium; **Test Type:** Negative / Security
- **Preconditions:** Owner-approved staging; no repeated high-volume requests.
- **Test Data:** Invalid email, blank required fields, malformed URL, one additional contact attempt only if approved.
- **Step-by-Step Procedure:** 1. Open contact modal and submit one invalid email/blank-field case. 2. On committee request form redirect, do not submit external form; test unsupported route via `/request/unknown`. 3. If owner authorizes, make a small controlled number of contact submissions and stop at the first 429.
- **Expected Result:** Validation errors are clear, unknown key fails closed, and rate limiting returns a safe response. Do not attempt stress or brute-force testing.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### UI interactions and accessibility smoke checks (UI)

##### UI-001 — Mobile navigation open/close and route crossing
- **Test Case ID:** UI-001; **Test Scenario:** Mobile navigation open/close and route crossing
- **Module:** UI Functional Interactions; **Feature:** Responsive navigation; **Applicable User Role:** Public visitor / member; **Priority:** Medium; **Test Type:** UI
- **Preconditions:** Browser viewport/device at approximately 390px wide; public page and signed-in portal available.
- **Test Data:** Public navigation drawer and member portal navigation.
- **Step-by-Step Procedure:** 1. At mobile width, open landing page and tap menu button. 2. Choose **Committees** or **Contact**, then close/reopen drawer. 3. Sign in and open portal navigation, then cross into Documents workspace and back.
- **Expected Result:** Drawer opens/closes and links work; crossing workspace shell uses full navigation and does not leave a broken/duplicated sidebar. At desktop width, responsive sidebar state is appropriate.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### UI-002 — Modal escape, backdrop, focus and restoration
- **Test Case ID:** UI-002; **Test Scenario:** Modal escape, backdrop, focus and restoration
- **Module:** UI Functional Interactions; **Feature:** Modal keyboard interaction; **Applicable User Role:** Any relevant signed-in role; **Priority:** Medium; **Test Type:** UI / Accessibility
- **Preconditions:** A non-destructive modal available (e.g., New request, folder details, or profile tab); keyboard.
- **Test Data:** Do not submit form.
- **Step-by-Step Procedure:** 1. Focus the modal trigger and press Enter/Space. 2. Press Tab through controls and note focus stays in dialog. 3. Press Escape; reopen, then close with close button/backdrop if allowed. 4. Observe focus return to the trigger.
- **Expected Result:** Dialog has accessible name, focus is managed/restored, Escape/backdrop behavior is consistent with modal, background is not interactable while open, and no change is saved without submission.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### UI-003 — Tabs, dropdowns, confirmation dialogs and cancel behavior
- **Test Case ID:** UI-003; **Test Scenario:** Tabs, dropdowns, confirmation dialogs and cancel behavior
- **Module:** UI Functional Interactions; **Feature:** Common controls; **Applicable User Role:** Member / administrator; **Priority:** Medium; **Test Type:** UI
- **Preconditions:** Profile tabs and a harmless confirmation-gated synthetic action available.
- **Test Data:** Unsaved synthetic draft only.
- **Step-by-Step Procedure:** 1. Open Profile and switch **Profile**, **Photo**, **Password & security** tabs with keyboard and pointer. 2. Open/close topbar Options/notification dropdown. 3. Start a synthetic folder rename, type a temporary value, click **Cancel** in the dialog.
- **Expected Result:** Only active tab panel is exposed; dropdown opens/closes predictably; cancel leaves stored folder name unchanged; destructive/state-changing actions show branded confirmation rather than browser-native alert/confirm.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### UI-004 — Search/filter asynchronous and reset state
- **Test Case ID:** UI-004; **Test Scenario:** Search/filter asynchronous and reset state
- **Module:** UI Functional Interactions; **Feature:** Search, filters and loading feedback; **Applicable User Role:** Member / administrator; **Priority:** Medium; **Test Type:** UI / Boundary
- **Preconditions:** A list with at least two synthetic records (Requests or Committee requests).
- **Test Data:** Unique query, status filter, then no-match query.
- **Step-by-Step Procedure:** 1. Enter a unique query in the topbar/list search. 2. Apply a status filter. 3. Observe results/count/loading feedback. 4. Click **Reset**. 5. Use browser Back/Forward.
- **Expected Result:** Search forwards into the page's own filter scope; query/filter state and results stay synchronized; reset clears intended filters; empty/loading messages are understandable; browser history returns to corresponding list state where supported.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### UI-005 — Small viewport, focus visibility and reduced motion
- **Test Case ID:** UI-005; **Test Scenario:** Small viewport, focus visibility and reduced motion
- **Module:** UI Functional Interactions; **Feature:** Responsive/accessibility; **Applicable User Role:** Public visitor / member / administrator; **Priority:** Medium; **Test Type:** UI
- **Preconditions:** Browser responsive mode/device; ability to set OS/browser `prefers-reduced-motion`.
- **Test Data:** Widths 320px, 390px, 768px, 1024px and desktop; keyboard navigation.
- **Step-by-Step Procedure:** 1. Inspect public landing, Documents, and one admin table at each width. 2. Tab through controls and verify focus outline. 3. Enable reduced motion and reopen drawer/carousel/modal. 4. Zoom to 200% and inspect no essential control is hidden.
- **Expected Result:** No horizontal page overflow or clipped actions at narrow widths; tap targets remain usable; keyboard focus is visible; nonessential motion is reduced; layout adapts at workspace/sidebar breakpoints.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### UI-006 — Toast, loading, empty and error states
- **Test Case ID:** UI-006; **Test Scenario:** Toast, loading, empty and error states
- **Module:** UI Functional Interactions; **Feature:** Feedback states; **Applicable User Role:** Member / administrator; **Priority:** Low; **Test Type:** UI / Boundary
- **Preconditions:** Synthetic safe action (filter/reset or profile tab) and an authorized empty filter case.
- **Test Data:** No-match search and a harmless successful save only if pre-approved.
- **Step-by-Step Procedure:** 1. Apply no-match search and observe empty state. 2. Reset to data. 3. Perform an approved harmless synthetic save and observe toast/status. 4. If the staging owner has supplied a known safe error page URL, open it; do not deliberately crash a system.
- **Expected Result:** Loading/empty/success/error feedback is clear, readable and not duplicated; errors do not expose stack traces, credentials or storage paths. Record unavailable states as N/A with reason.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

#### Operational readiness (OPS) — owner-assisted / infrastructure-only

##### OPS-001 — Queue and notification delivery readiness (owner-assisted)
- **Test Case ID:** OPS-001; **Test Scenario:** Queue and notification delivery readiness (owner-assisted)
- **Module:** Operational Functions; **Feature:** Queue processing; **Applicable User Role:** Staging environment owner + test recipient; **Priority:** High; **Test Type:** Boundary
- **Preconditions:** Staging mail sink/test inbox and queue worker already configured by environment owner. Client does not start workers or run commands.
- **Test Data:** One synthetic notification/contact/guest workflow generated by an earlier case.
- **Step-by-Step Procedure:** 1. Ask owner to confirm queue worker is healthy. 2. Trigger only the approved synthetic workflow. 3. Check in-app notification and test inbox; ask owner for queue/failed-job outcome without requesting secrets.
- **Expected Result:** In-app notification appears when expected; queued email reaches only test inbox or failure is reported/observable to owner. Do not mark mail sent based only on UI queue confirmation.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### OPS-002 — Scheduled expiry behavior (owner-assisted, no manual trigger)
- **Test Case ID:** OPS-002; **Test Scenario:** Scheduled expiry behavior (owner-assisted, no manual trigger)
- **Module:** Operational Functions; **Feature:** Share/guest delivery expiry scheduler; **Applicable User Role:** Staging environment owner; **Priority:** Medium; **Test Type:** Boundary
- **Preconditions:** Owner-created short-lived synthetic share/grant; scheduler status can be confirmed by owner.
- **Test Data:** Synthetic expiring share/grant only.
- **Step-by-Step Procedure:** 1. Ask owner to confirm the scheduled `shares:expire` and guest delivery expiry tasks are registered and operational. 2. Observe the synthetic share/grant after its natural configured expiry via UI. 3. Do not run commands, change system clock, or force expiry.
- **Expected Result:** Expired access is no longer effective and any configured activity/notification is visible; owner confirms scheduler execution from approved logs. If no staging scheduler is available, mark BLOCKED.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

##### OPS-003 — Health, maintenance/error page and backup/restore readiness (owner-only)
- **Test Case ID:** OPS-003; **Test Scenario:** Health, maintenance/error page and backup/restore readiness (owner-only)
- **Module:** Operational Functions; **Feature:** Health/maintenance/backup readiness; **Applicable User Role:** Staging environment owner; **Priority:** High; **Test Type:** Boundary / Security
- **Preconditions:** Owner can provide non-sensitive operational evidence; client has no console/infrastructure access.
- **Test Data:** `GET /up` only if staging owner confirms the route is intended for client access; approved maintenance/error screenshot; backup/restore runbook evidence.
- **Step-by-Step Procedure:** 1. Ask owner whether `/up` is externally reachable and what its intended response is. 2. Review a pre-existing approved maintenance/error-page example, if available. 3. Ask owner to confirm backup/restore readiness and last successful restore drill; do not initiate restore, maintenance mode, or failure injection.
- **Expected Result:** Health response reveals no sensitive details; maintenance/error states are branded and non-leaking; owner provides evidence of backup and restore procedure. No destructive operational test is performed by client. Feature is otherwise unverified by this manual plan.
- **Actual Result:** __________ **Status:** NOT TESTED **Remarks:** __________ **Evidence/Screenshot Reference:** __________

## 6. Coverage matrix

`*` denotes applicable role variants are deliberately covered by shared cases where behavior is the same; execute separate account variants only where a case calls them out.

| Module → feature | Applicable user role(s) | Test case IDs | Source / traceability |
|---|---|---|---|
| Public landing, navigation, directory | Public visitor | PUB-001, UI-001, UI-005 | `LandingController`, `resources/views/uim-alternative.blade.php`, `UimContent` |
| Public contact, validation, rate limit | Public visitor | PUB-002, PUB-004 | `ContactController`, `ContactMessageRequest`, `/contact` throttle |
| Public external request routing / receipt expectations | Unauthenticated submitter | PUB-003, GREQ-001 | `GuestFormRedirectController`, `GuestAcknowledgementController`, `/request/{committee}` |
| Password login, invalid auth, role redirect | Member, Adviser, executive admin | AUTH-001–004 | `LoginController`, `EnsureRole`, `bootstrap/app.php`, `UnifiedLoginTest`, `AuthPortalsTest` |
| Google OAuth | Member with configured identity | AUTH-007 | `GoogleController`, `GoogleAuthTest`; provider config is environment-dependent |
| Logout, single session, stale session | Member / admin | AUTH-005–006, SEC-005 | `AccountSession`, `EnsureActiveSession`, `SingleSessionTest` |
| Role/assignment/scope access and invalid IDs | All signed-in roles | AUTH-004, SEC-001–006 | `User`, policies, `UatAuthorizationTest`, `Phase8 role matrix` browser coverage |
| Member dashboard/context/profile/photo/password/search/tasks | Member, multi-committee, unassigned | MEM-001–005, AUTH-006 | Member controllers, `CommitteeContext`, `UnifiedSearch`, `ActionCenter`, profile views |
| Notifications | Member/admin | MEM-006 | `NotificationController`, notification component; `NotificationPrivacyTest`, `NotificationBellTest` |
| Committee request create/validate/workflow/separation of duties | Member, Project Head, Facilitating Officer, multi-committee | CREQ-001–008 | `CommitteeRequestController`, `CommitteeRequests`, `CommitteeRequestPolicy`, `CommitteeWorkflowAuthorities`, `AllCommitteeActivationTest`, `CommitteeRequestsTest` |
| Document access request/offer/approve/cancel/share/receipt | Member, receiving committee, Adviser | DREQ-001–005 | `DocumentRequests`, `DocumentRequestPolicy`, `RequestsTest`, `DocumentWorkflowTest` |
| Private roots, upload, status, revisions, versions, properties/history | Member, Project Head, Facilitating Officer, admin | DMS-001–006, DMS-015 | `Member\DocumentController`, `DocumentWorkflow`, `DocumentVersions`, `DocumentPolicy`, `DocumentsTest`, `PhaseFourVersioningTest` |
| Folder/personal folder/move/archive/restore/delete/pin | Member/manager, admin | DMS-007–009, DMS-013–014 | `FolderController`, `FolderService`, `FolderAccess`, `FolderPolicy`, `UserPinnedFolder`, `FolderDmsTest`, `PersonalFolderTest` |
| Council Shared grants and doc/folder separation | Adviser, granted member, ungranted member | DMS-010, SEC-003 | `FolderPolicy`, `FolderAccess`, `FolderGrant`; `FolderDmsTest` |
| Direct share/revoke/expiry and search/export | Adviser/legacy admin, recipient member | DMS-011–012, ADM-008 | `Admin\DocumentController`, `DocumentPolicy`, `DocumentShare`, `Phase6ExportTest` |
| Guest internal review/approval/attachments/receipt/delivery | Project Head, FO, Secretariat, executive oversight, guest | GREQ-002–006 | `GuestRequestController`, `GuestRequests`, `GuestDeliveries`, `GuestRequestPolicy`, `GuestAcknowledgementController`; guest feature/browser suites |
| Admin dashboard/analytics/member/authority/roster | Adviser, executive, legacy admin | ADM-001–005, ADM-007 | Admin controllers/views, `UserPolicy`, `CommitteeWorkflowAuthorityController`, `CouncilRosterController`; admin feature suites |
| Committee directory editing and publication | Adviser / legacy admin; public visitor | ADM-006, ADM-009, PUB-001 | `CommitteeController`, `ContentController`, `PublishController`, `SiteContentPolicy`, `UimContent`, `PublishingTest` |
| Admin document/committee-request management | Adviser, executive | ADM-008, ADM-010–011 | Admin document/request controllers, `DocumentPolicy`, `DocumentRequestPolicy`, `CommitteeRequestPolicy` |
| UI modal/tab/filter/search/responsive/accessibility | Public/member/admin | UI-001–006 | `uim-confirm.js`, `sidebar.js`, `portal-nav.js`, page JS; browser accessibility/navigation/responsive scripts |
| Queue, scheduled expiry, health/error, backup readiness | Staging environment owner | OPS-001–003 | `routes/console.php`, `bootstrap/app.php`, `docs/agents/qa-and-commands.md`, `BackupMaintenanceGate` |

## 7. Permissions matrix (resource actions)

| Resource/action | Public / guest | Ordinary assigned member | Project Head / Facilitating Officer / Secretariat | Multi-committee member | Executive admin | Adviser / legacy admin | Unassigned member |
|---|---|---|---|---|---|---|---|
| View published website | Yes | Yes | Yes | Yes | Yes | Yes | Yes |
| Submit public contact / follow external form link | Yes | Yes | Yes | Yes | Yes | Yes | Yes |
| View member portal | No | Yes | Yes | Yes | No member role | No member role | Login allowed; scoped data empty/denied |
| Create committee request | No | Scoped: active known committee | Same, unless separate authority | Scoped to active selected committee | Not as member; signed-in committee-request route permits admin creation subject to policy | Same admin route/policy | No without assignment |
| Review committee request | No | No unless current eligible Project Head | Project Head only, assigned/eligible | Scoped per committee and active authority | Policy-limited; admin override only Adviser | Adviser recovery/override according to policy | No |
| Final approve/decline committee request | No | No unless assigned eligible FO | FO only, distinct from submitter/reviewer | Scoped per assigned request/context | No independent executive bypass | Adviser override/recovery subject to policy | No |
| View committee documents | No | Own committee + active share | Same member rules | Active assigned committees + share | Own upload or explicit recipient share only | Admin scope bypass | No |
| Upload document | No | Own active committee | Same | Own assigned active committee/context | No general member upload | Yes, within policy and known committee | No |
| Modify/delete own document metadata | No | Own visible document | Same | Own visible document | Narrow own/explicit scope | Yes | No |
| Approve/review document | No | No unless active eligible workflow authority | Project Head review / FO decision | Scoped to current committee authority | No blanket workflow authority | Yes, policy emergency/admin bypass where implemented | No |
| Request access / offer document | No | Yes if eligible; offer only own approved non-restricted doc | Same | Own committee/context | Not a member request flow by default | Admin can decide; direct sharing is separate | No |
| Direct share/revoke/extend document | No | No (offers/request workflow only) | No | No | No | Yes; approved-only for sharing | No |
| View Council Shared folder | No | Only explicit active grant | Same | Only explicit active grant | Not an automatic executive grant | Yes | No |
| Manage Council Shared grants | No | No | No | No | No | Yes | No |
| Guest queue details/attachment | No (public receipt is separate) | Own committee only | Authority-specific actions; committee scope | Assigned committee only | Identity-free oversight metadata; no attachment | Scoped/sensitive admin recovery | No |
| CADS tracking number | No | No except active CADS Secretariat | CADS Secretariat only | Only if active CADS Secretariat assignment | No | Policy recovery does not make general Secretariat role | No |
| Manage members/assignments/content | No | No | No | No | No sensitive administration | Yes; workflow authorities Adviser only | No |
| Export/administer all documents | No | No | No | No | Only if specific policy allows; do not assume | Admin controls subject to policy | No |

Specific `DocumentPolicy`, `FolderPolicy`, `DocumentRequestPolicy`, `GuestRequestPolicy`, `CommitteeRequestPolicy`, and `UserPolicy` decisions remain authoritative. Where this table says “Scoped,” use the test's exact assignment, resource owner, status, active context, share and authority preconditions.

## 8. Existing automated coverage and outstanding verification gaps

Automated suites are useful traceability only; none establish manual client acceptance. Relevant repository references include `UnifiedLoginTest`, `SingleSessionTest`, `UatAuthorizationTest`, `AllCommitteeActivationTest`, `CommitteeRequestsTest`, `DocumentWorkflowTest`, `RequestsTest`, `FolderDmsTest`, `PersonalFolderTest`, `GuestReviewTest`, `GuestDeliveryTest`, `GuestTrackingNumberTest`, `MemberAccountsTest`, `AdminAnalyticsTest`, `PublishingTest`, `NotificationPrivacyTest`, and browser scripts such as `all-committee-workflow.mjs`, `folder-dms.mjs`, `document-workflow.mjs`, `guest-requests.mjs`, `committee-requests.mjs`, `uat-roles.mjs`, `navigation-behavior.mjs`, `accessibility-responsive.mjs`, and `contact-flow.mjs`. **No automated suite was run for this task.**

Implementation limits/uncertainties to confirm with staging owner/product owner:

1. **Guest submission source:** public CFIM/CHEAR/CADS forms redirect to external Google Forms; internal guest records are imported through an authenticated integration. There is no general public guest portal/status search. External form content, live integration secrets, real submission receipt, and external provider behavior cannot be verified from client UAT without an approved safe test form.
2. **Guest reference/receipt issuance:** a receipt capability exists for approved workflow, but public external request submission does not necessarily produce a UIM reference receipt. Obtain a synthetic issued test receipt from owner; do not invent one.
3. **Google OAuth and outgoing email:** runtime provider configuration, verified contact addresses, actual queue workers, SMTP, and test inbox are environment-dependent. Mark BLOCKED until owner confirms staging configuration.
4. **Admin subtype differences:** Adviser and legacy admin have sensitive administration; executives have narrower oversight. Legacy admin is retained for transition and existence/policy expectations should be confirmed. Do not treat “Administrator” as one permission profile.
5. **Workflow assignments and expiry:** Project Head/FO eligibility depends on configured active committee assignments and authority records; client cannot safely force expired/revoked states. Owner must prepare fixtures or mark those cases BLOCKED.
6. **Folder UX labels:** Recent, Starred, Network and Trash appear as non-link labels in the folder navigation source; pin/unpin exists. No standalone recent/starred/trash workflow is represented as confirmed functionality by this plan. Verify product intent before acceptance criteria are added.
7. **Personal folder restore:** repository guidance notes archived personal folders may be non-restorable under current `FolderAccess::canManage` policy, pending client decision. DMS-008 calls this out; confirm intended behavior.
8. **Document preview:** routes clearly provide policy-checked downloads; a browser preview workflow is not established by route evidence. Treat preview as unverified unless a visible supported preview control is confirmed in staging.
9. **Session expiration duration, password-reset flow, and account suspension/lockout:** no dedicated public password reset route is present in `routes/web.php`; exact expiry duration/account restriction UX needs environment/product confirmation. Invalid login, throttling and active-session invalidation are covered.
10. **Operational backup/restore, maintenance toggling, queue/scheduler health:** infrastructure/owner checks only. Do not ask client to run commands, create failures, enter maintenance mode, or restore a database.
11. **API import and duplicate handling:** `/api/integrations/google-forms/import` is HMAC-authenticated and rate-limited. It is server integration, not an ordinary client UI. No manual client request should attempt signed/import payloads; owner verifies integration separately.
12. **Pagination/sorting across every list:** supported controls vary by page/data volume. Test only where control is visibly present and sufficient synthetic rows exist; do not infer unsupported controls.

Manual coverage not claimed as exhaustive for every code path: all malformed payload combinations, race/concurrency, queue failure/retry timing, every configured committee authority permutation, import signature/deduplication, storage outages, exact rate-limit thresholds, deep nested folder limits, and all browser/assistive-technology combinations. These require automated, owner-assisted or dedicated security/integration verification; they are outside ordinary client UAT.

## 9. Final acceptance checklist

- [ ] Staging URL/build, browser/device and approved test window recorded.
- [ ] Synthetic accounts are provisioned for each needed role/subtype; credentials were shared securely and not copied into this document.
- [ ] Required active committee assignments and separate eligible reviewer/approver authorities exist.
- [ ] Stage 1 tests executed first; no Critical security/workflow failure remains open.
- [ ] Cross-committee access, direct URLs, expired/revoked shares, folder grants and private downloads all behaved as expected.
- [ ] Committee, document and guest request state changes, notes, history and notifications were manually checked.
- [ ] Main portal/admin/CMS/document functionality and Stage 3 responsive/accessibility cases recorded.
- [ ] Blocked/N/A cases include a specific environment or implementation reason; no automation result was copied as manual PASS.
- [ ] No real documents, production credentials, real public submissions, retained QA records, or infrastructure were changed.
- [ ] Synthetic temporary records are handled by the staging owner under the approved retention policy; client did not delete real or retained QA/UAT data.
- [ ] Acceptance decision and unresolved gaps reviewed with product/staging owners.

## Technical traceability appendix

Primary route map: `routes/web.php` and `routes/api.php`; route/auth configuration: `bootstrap/app.php`. Core domain logic: `app/Services/CommitteeRequests.php`, `DocumentRequests.php`, `DocumentWorkflow.php`, `GuestRequests.php`, `GuestDeliveries.php`, `FolderService.php`, `FolderAccess.php`, `CommitteeWorkflowAuthorities.php`, `CommitteeRegistry.php`, `AccountSession.php`, `UnifiedSearch.php`, `ActionCenter.php`, `UimContent.php`. Authorization: `app/Policies/`. UI contracts: `resources/views/uim-alternative.blade.php`, `resources/views/member/`, `resources/views/admin/`, `resources/views/guest-requests/`, `resources/views/documents/`, `resources/views/components/`; browser behavior: `public/js/ui.js`, `uim-confirm.js`, `sidebar.js`, `portal-nav.js`, and `public/js/pages/`. Role, workflow, storage and frontend cautions: `AGENTS.md` and `docs/agents/{directory-and-behavior,roles-and-policies,frontend,qa-and-commands}.md`.

## Execution record

| Test Case ID | Actual Result | Status | Remarks | Evidence/Screenshot Reference | Tester | Date Tested |
|---|---|---|---|---|---|---|
| All IDs | Fill in during client UAT; no result is pre-populated. | NOT TESTED | — | — | — | — |
