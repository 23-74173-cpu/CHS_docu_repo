# CHS SC · UIM Manual UAT Guide

**Status:** Prepared for owner-run browser testing. No test has been executed or passed.
**Scope:** Browser-visible functionality represented in the current routes and role policies.
**Safety:** The application’s Phase 8.9 fresh QA environment is not accepted. Phase 8.9 startup-safety verification is deferred and incomplete. Do not log in to, create records in, or submit forms to a live, shared, historical, or unverified environment. Database-backed and state-changing cases below are **BLOCKED** until an independently verified isolated QA environment and separate execution approval are available. This guide does not grant that approval.

## How to use this guide

Use only owner-provisioned disposable accounts and records in the approved isolated environment. Never use real member data, real contact details, private files, or valuable records. Follow the path labels in the current UI; labels may vary slightly by viewport. If a control or feature is absent, record the actual label and result rather than guessing a direct URL. Do not retry a document upload or other write after an uncertain result; capture the screen, reload only when the UI instructs, and report the outcome as blocked/uncertain.

For each case, check exactly one status. Leave Actual result and Evidence blank until you perform it. “Blocked” in the initial status field is prefilled where the case needs the gated environment; change it only after the gate is independently satisfied and you perform the test. A case marked NOT RUN is simply not yet attempted.

**Evidence rules:** use screenshots with secrets, emails, tokens, and personal data obscured. Reference evidence by a local UAT case label (for example `UAT- M-04 / screenshot 1`), not by private storage path. Never capture passwords, proof values, session cookies, or guest capability URLs/tokens. For denied access capture the visible denial and the account role/context, not sensitive response bodies. Record browser, viewport, date/time (PHT), account role and committee context.

## Roles and permission coverage

The application has two route-level account roles: `member` and `admin`. The following are meaningful account subtypes or scoped duties, not additional route-level roles.

| UAT persona | Actual account/context | Expected scope to check |
|---|---|---|
| Public visitor / guest | Signed out | Public landing, public contact and committee request forms; private receipt capability only for the matching request; no portal or document access. |
| Committee member | `member` with active known committee assignment | Member portal, own/committee-scoped work, eligible document workflow actions, requests, folders and notifications. Multiple assignments may be switched via committee context. |
| Project Head | `member` with active assignment and Project Head position/eligibility for that committee | Project Head document review step; confirm this is an assignment position/authority, not a separate login role. |
| Facilitating Officer | `member` with active assignment and configured workflow authority | Final document approval/decision step where configured; confirm authority is committee-specific. |
| Executive administrator | `admin`, `admin_role=executive`, position President, VP Internal, or VP External | Admin portal and assigned/scope-limited operations. Executive access does not imply unrestricted document binary access or sensitive administration. |
| UIM Super Admin / Adviser | `admin`, `admin_role=adviser` | Sensitive administration, committee-scope bypass, configured workflow oversight. Security audit surfaces are policy-restricted; do not assume a route exists from a sidebar label. |
| Legacy administrator | `admin`, `admin_role=null` | Transitional sensitive-admin behavior is implemented; include only if a disposable account is explicitly supplied and its intended status is confirmed. |

There is no standalone Project Head, Facilitating Officer, or generic Adviser `role` value in the route middleware. Adviser is the Super Admin subtype; workflow duties depend on assignment/authority and the policy. Unknown/demo-disabled committee keys fail closed. Demo accounts are only available when explicitly enabled in local/testing and are not a production UAT account source.

| Persona | Included cases |
|---|---|
| Guest | G-01–G-04 |
| Member | M-01–M-13; cross-role E2E |
| Project Head | PH-01; E2E-01 |
| Facilitating Officer | FO-01; E2E-01 |
| Executive administrator | EA-01–EA-04; selected workflow cases |
| Super Admin / Adviser | SA-01–SA-05 |
| Legacy administrator | SA-06 (conditional) |

## Readiness gate and prerequisites

Before any case is run, the owner must independently confirm that the exact isolated QA target has been accepted, that the browser points to it, that the signed-in identities are disposable, and that the records/committee assignments have been prepared through an authorized process. The current handoff says fresh provisioning, baseline, credentials, services and live runner execution are not authorized; no environment satisfies this guide’s gate by implication. Do not perform setup from this document.

Needed test fixtures, supplied by the authorized QA owner: member accounts in two committees; a Project Head and Facilitating Officer eligible in one committee; executive admin(s) with distinct positions/assignments; Super Admin; optionally legacy admin; approved and pending documents; folders and explicit Council Shared grant fixture; document and committee request fixtures; public request/receipt fixture; a second committee with a private document; disposable supported files. Keep records synthetic. Do not create these yourself.

## Test case worksheet

For every case, preserve the result block exactly and fill it in only after execution:

`Status: [ ] PASS  [ ] FAIL  [ ] BLOCKED  [ ] NOT RUN`  
`Actual result / notes:`  
`Evidence reference:`

### A. Public visitor and guest

#### G-01 — Public landing and responsive navigation

- **Role/account:** Guest; signed out.
- **Preconditions:** Approved isolated target; desktop and mobile browser sizes available.
- **Navigation:** Open the site root.
- **Steps:** 1. Inspect the landing page and featured committee panels. 2. Follow the visible committee request link. 3. Return and open the contact dialog/form. 4. Repeat at a narrow mobile viewport and keyboard-only.
- **Safe inputs:** No submission; use only visible links and controls.
- **Expected:** Public content renders; links target the expected committee; complete roster/request links remain usable; no portal-only controls appear; mobile content reflows without clipped controls; modal focus is usable and returns appropriately on close.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### G-02 — Contact form validation and uncertain outcome handling

- **Role/account:** Guest.
- **Preconditions:** Isolated target and approved synthetic mailbox; delivery is not assumed.
- **Navigation:** Landing page → Contact.
- **Steps:** 1. Submit empty/invalid fields and inspect linked errors. 2. Enter synthetic name, mailbox and a harmless message. 3. Submit once. 4. If outcome is unclear, do not resubmit; record the guard/reload-first message. 5. Check mobile keyboard/viewport behavior.
- **Safe inputs:** `UAT Visitor`, `uat-contact@example.invalid`, `UAT message; no personal details.`
- **Expected:** Validation preserves safe entered values and links errors to fields. Success may say queued, not delivered. A known validation response permits correction; unknown outcome remains guarded and does not silently replay.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### G-03 — Public committee request, receipt and status check

- **Role/account:** Guest; synthetic requester.
- **Preconditions:** Isolated environment, explicitly approved synthetic delivery channel and disposable request fixture. **Blocked until gate and delivery setup are independently accepted.**
- **Navigation:** Landing → relevant committee Request link / public committee request form.
- **Steps:** 1. Inspect required fields and validation. 2. Enter synthetic request details and submit once. 3. Record the confirmation shown without copying any capability token into evidence. 4. Use the receipt/status link only in the intended private browser context. 5. Confirm receipt/acknowledgement if offered; verify the requester-facing status.
- **Safe inputs:** `UAT Guest`, `uat-guest@example.invalid`, subject `UAT information request`, fictional non-sensitive description.
- **Expected:** A tracking/receipt path is provided according to the configured flow; only the capability holder can see/confirm their request; no login or document download is granted by a receipt link. Delivery is not assumed from queued UI.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### G-04 — Public and guest-link boundary

- **Role/account:** Guest, signed out.
- **Preconditions:** Isolated target; owner-provided expired/invalid synthetic receipt and delivery-link fixtures. **Blocked until safe fixtures exist.**
- **Navigation:** Open the site root, then use the supplied invalid/expired test links in the approved browser.
- **Steps:** 1. Try a portal navigation link while signed out. 2. Open the invalid/expired receipt fixture. 3. Open an invalid/expired guest delivery fixture. 4. Do not alter tokens or enumerate identifiers.
- **Safe inputs:** Owner-supplied synthetic links only; do not record full URLs.
- **Expected:** Portal requires sign-in; invalid/expired capability links fail safely without exposing another request or file. No guessing, enumeration, or privilege escalation.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

### B. Committee member

#### M-01 — Sign-in, portal routing and logout

- **Role/account:** Member with active assignment.
- **Preconditions:** Isolated target and owner-provided disposable credentials.
- **Navigation:** `/login`.
- **Steps:** 1. Inspect login on desktop/mobile. 2. Submit invalid credentials and inspect safe error. 3. Sign in with the supplied member account. 4. Confirm member dashboard routing. 5. Log out through the UI. 6. Use browser Back and refresh.
- **Safe inputs:** Supplied disposable account only; never put credentials in notes/screenshots.
- **Expected:** Single login routes to the correct portal; invalid login does not disclose account existence; logout invalidates access and browser Back does not restore authenticated content.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-02 — Dashboard, active committee context and tasks

- **Role/account:** Member with two active committee assignments where available.
- **Preconditions:** Synthetic scoped dashboard/task fixtures.
- **Navigation:** Member portal → Dashboard; committee context selector; Tasks.
- **Steps:** 1. Review cards, workload signals and date filters. 2. Inspect zero-work committees and accessible summaries. 3. Switch committee context. 4. Open Tasks and follow one listed item. 5. Return and switch back.
- **Safe inputs:** Date range covering supplied synthetic fixtures.
- **Expected:** Data respects permitted scope; workload includes every scoped committee including zero-work rows; no duplicate date control; selected context and task destination are coherent. No scope change grants extra access.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-03 — Search and navigation filters

- **Role/account:** Member.
- **Preconditions:** Fixtures across own committee and another committee.
- **Navigation:** Member navigation → Search; Documents.
- **Steps:** 1. Search for a known synthetic title. 2. Try a harmless no-match term. 3. Inspect filter popovers, dropdowns and date controls. 4. Clear filters. 5. Repeat at mobile width and with keyboard.
- **Safe inputs:** `UAT policy`, `no-match-uat-731`.
- **Expected:** Search results are scoped; no-match state is clear; popovers open/close and selection works; filters can be cleared; controls remain keyboard operable and fit viewport.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-04 — Documents workspace, view options and file navigation

- **Role/account:** Member.
- **Preconditions:** Approved synthetic document/folder fixtures; isolated target.
- **Navigation:** Member portal → Documents / Files.
- **Steps:** 1. Inspect Files sidebar order and search/address bar. 2. Navigate home and a permitted folder via breadcrumbs. 3. Open location ellipsis and filter trigger/view options. 4. Switch Grid/List. 5. Inspect Folder Information and Document Information separately. 6. Try Recent/Starred only as presented; do not infer availability.
- **Safe inputs:** Search `UAT`.
- **Expected:** Workspace shell and V2 layout are usable; breadcrumbs reflect location; filter trigger is next to notification bell; no Quick Actions/FAB or hero; unavailable Recent/Starred state is explicit; metadata cards are readable; no out-of-scope records appear.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-05 — Upload, submit and Project Head review handoff

- **Role/account:** Member who owns a disposable document; Project Head account follows in E2E-01.
- **Preconditions:** Isolated approved DB/storage target, disposable record and file; MIME/size accepted by the displayed validation. **Blocked pending independent environment acceptance.**
- **Navigation:** Documents → Upload/Add document.
- **Steps:** 1. Inspect required fields. 2. Submit invalid type/oversize fixture only if the owner prepared one. 3. Upload a harmless synthetic file once. 4. Verify draft/queued state. 5. Submit for review using the available action. 6. Record confirmation and stop if outcome is uncertain; do not replay.
- **Safe inputs:** Title `UAT Procedure 01`; description `Synthetic review fixture`; owner-provided text/PDF fixture with no private content.
- **Expected:** Validation is clear; document enters the configured initial state; submit advances to Project Head review; file remains private and is not exposed by a public URL. Uncertain outcome does not auto-replay.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-06 — Approved document access, version history and unauthorized boundary

- **Role/account:** Member in recipient committee; then member in unrelated committee.
- **Preconditions:** Owner-provided approved shared fixture, private other-committee fixture, and version fixture. **Blocked until isolated records exist.**
- **Navigation:** Documents → relevant folder/document → details/version history.
- **Steps:** 1. Open and download only the approved shared document. 2. Inspect available version history and download an authorized version. 3. As the unrelated-committee account, navigate normally to the private fixture location supplied by owner. 4. Observe denial without changing URLs/IDs or probing.
- **Safe inputs:** Read-only navigation only.
- **Expected:** Approved and explicitly shared content is accessible within grant/scope; version history matches the document; unrelated member cannot view/download private content; no public storage URL is displayed.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-07 — Revision and version history

- **Role/account:** Authorized member who owns a disposable approved document.
- **Preconditions:** Isolated target; disposable approved document and harmless replacement file. **Blocked pending gate.**
- **Navigation:** Documents → document details → Revise/Upload revision.
- **Steps:** 1. Note current version metadata. 2. Upload a distinct synthetic revision once. 3. Follow the configured review path. 4. After approval, inspect current version and history. 5. Download versions only if permitted.
- **Safe inputs:** `UAT Procedure 01 revision 2`; owner-provided synthetic file.
- **Expected:** Revision is a new version; prior history remains; approved current version is identifiable; no unauthorized version becomes downloadable. Do not claim approval before configured workflow completes.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-08 — Document request, decision and grant behavior

- **Role/account:** Requesting member; authorized recipient-side reviewer later.
- **Preconditions:** Isolated target; owner-provided approved document accessible to a different committee, disposable request and recipient reviewer. **Blocked pending gate.**
- **Navigation:** Member portal → Requests / document → Request access.
- **Steps:** 1. Submit a request for the synthetic document with a concise reason. 2. Check My Requests and notifications. 3. Reviewer processes it in E2E-03. 4. Return as requester; inspect outcome and permitted access. 5. Confirm denial does not expose the binary.
- **Safe inputs:** Reason `UAT access needed for synthetic review.`
- **Expected:** Request and decision are visible only to authorized parties; approved decision results in the explicitly scoped, time-bounded access; denial leaves file inaccessible; folder grant alone does not grant document access.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-09 — Committee request submission and requester updates

- **Role/account:** Member belonging to selected committee.
- **Preconditions:** Isolated target; disposable committee-request record. **Blocked pending gate.**
- **Navigation:** Member portal → Committee Requests → New request.
- **Steps:** 1. Inspect validation and attachment guidance. 2. Submit a synthetic request. 3. Open its detail page. 4. Add a safe comment/remark if offered. 5. Check status and notification after reviewer actions in E2E-02.
- **Safe inputs:** Subject `UAT committee request`; details `Synthetic request for workflow validation.`
- **Expected:** Request is scoped to its committee; status, comments and reviewer actions are presented; requester cannot self-approve or alter another committee’s record.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-10 — Personal folders, placements and boundary checks

- **Role/account:** Member.
- **Preconditions:** Isolated target and disposable personal/committee folder fixtures. **Blocked pending gate for writes.**
- **Navigation:** Documents → Files / folders.
- **Steps:** 1. Open personal root and permitted committee folders. 2. Create a synthetic personal folder if approved. 3. Place/move a disposable document only within permitted scope. 4. Inspect folder info. 5. Confirm Council Shared requires explicit unexpired grant and folder access does not imply document access.
- **Safe inputs:** Folder `UAT Working`; no sensitive names.
- **Expected:** Folder is virtual organizational structure; move changes placement only; scope and access rules are respected; no file owner/status/share/history changes are implied by moving it.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-11 — Profile, photo, password and visibility controls

- **Role/account:** Member.
- **Preconditions:** Disposable member account; approved synthetic photo; only if credential changes can be safely recovered by the QA owner. **Credential/photo writes blocked pending gate.**
- **Navigation:** Member portal → Profile.
- **Steps:** 1. Inspect profile fields and current photo. 2. Check validation with a harmless invalid field without saving. 3. If approved, update profile/photo using synthetic values. 4. Exercise password change only under owner-run recovery plan. 5. Verify visibility controls show/hide input without restoring a previous password value. 6. Confirm updated profile after reload.
- **Safe inputs:** Synthetic display name; owner-provided image. Never record password.
- **Expected:** Only allowed self fields change; validation is clear; photo replacement behaves safely; password field is never repopulated; current session behavior matches product design.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-12 — Notifications, acknowledgement and task links

- **Role/account:** Member with generated synthetic notifications.
- **Preconditions:** Owner-provided fixture notifications.
- **Navigation:** Bell → notifications; Dashboard → Tasks.
- **Steps:** 1. Open bell/dropdown. 2. Open one notification. 3. Mark one read and then all read if shown. 4. Follow a task link and return.
- **Safe inputs:** No writes beyond read status in isolated target.
- **Expected:** Only own notifications appear; read state updates; links point to accessible records; unrelated committee notification content is not exposed.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### M-13 — Keyboard, mobile and session timeout

- **Role/account:** Member.
- **Preconditions:** Isolated target; owner specifies supported session timeout procedure. Do not manipulate cookies/tokens.
- **Navigation:** Repeat login then dashboard, a modal and a form at desktop and mobile widths.
- **Steps:** 1. Tab through navigation, open/close modal with keyboard, inspect focus return and initial focus. 2. Check reduced-motion setting. 3. At mobile width, inspect menu, dialogs, form controls and scroll behavior. 4. Allow owner-configured idle expiry, then use a normal page link.
- **Safe inputs:** No sensitive form submission.
- **Expected:** Focus is visible and managed; Escape behavior respects shared confirmation; controls meet usable touch sizing; layout has no horizontal overflow; expired session returns to login and does not expose stale protected content.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

### C. Project Head and Facilitating Officer

#### PH-01 — Project Head review permissions

- **Role/account:** Member assigned as Project Head for the document’s committee.
- **Preconditions:** E2E-01 document at Project Head review; distinct submitter and approver. **Blocked pending gate.**
- **Navigation:** Dashboard/Tasks or Documents → pending review item.
- **Steps:** 1. Open assigned document. 2. Review metadata/file. 3. Return for revision with a concise reason or forward to Facilitating Officer, according to scenario branch. 4. Confirm status and audit/activity entry. 5. Verify unrelated committee item is absent/inaccessible.
- **Safe inputs:** `UAT review: please clarify section 2.`
- **Expected:** Project Head can perform only the review-stage action; cannot perform final approval unless separately configured; status, reason and actor are recorded.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### FO-01 — Facilitating Officer decision permissions

- **Role/account:** Member assigned/configured as Facilitating Officer for same committee.
- **Preconditions:** Document forwarded from Project Head; FO distinct from uploader/Project Head as required by workflow.
- **Navigation:** Dashboard/Tasks or Documents → pending approval.
- **Steps:** 1. Open review-complete document. 2. Approve or return/reject the disposable test branch as planned. 3. Inspect final status, actor and history. 4. Confirm only approved version is shareable/downloadable by recipients.
- **Safe inputs:** `UAT decision: approved for synthetic test.` (or return reason branch)
- **Expected:** Only configured authority can make the final decision; terminal result is recorded; non-approved document cannot be shared as approved content.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

### D. Executive administrator

#### EA-01 — Executive portal scope and committee isolation

- **Role/account:** Executive admin account, with known position and assigned scope.
- **Preconditions:** Approved account and synthetic records in assigned and unrelated committee.
- **Navigation:** `/login` → Admin Dashboard; Documents; Analytics.
- **Steps:** 1. Sign in. 2. Inspect dashboard and analytics filters. 3. Review document/request listings. 4. Switch available committee filter. 5. Attempt normal navigation to the owner-identified unrelated item without altering identifiers.
- **Safe inputs:** Search `UAT`.
- **Expected:** Executive access follows assignment and policy; visibility does not imply binary download or sensitive admin rights; unrelated records remain protected.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### EA-02 — Document review or assigned task

- **Role/account:** Executive admin only where explicitly configured as eligible authority/assignee.
- **Preconditions:** Owner-provided item assigned to this executive account.
- **Navigation:** Dashboard → Tasks / Documents → assigned item.
- **Steps:** 1. Open assigned item. 2. Confirm available actions match the exact assigned stage. 3. Perform only the planned synthetic action if approved. 4. Check audit/activity.
- **Safe inputs:** Concise synthetic review reason.
- **Expected:** Assignment/authority governs action; executive status alone grants no extra document workflow capability; action is recorded.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### EA-03 — Requests and committee-request oversight

- **Role/account:** Executive admin with relevant assigned scope.
- **Preconditions:** Synthetic request fixture assigned/visible by policy.
- **Navigation:** Admin → Requests and Committee Requests.
- **Steps:** 1. Inspect list scope. 2. Open an eligible request. 3. Check allowed comments/claim/review actions. 4. Confirm prohibited decision or recovery controls are unavailable unless explicitly authorized.
- **Safe inputs:** Read-only review; no state transition unless separately planned.
- **Expected:** Request metadata is scoped; executive oversight does not grant forbidden binary access or sensitive recovery/override rights; requester identity visibility follows the applicable policy.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### EA-04 — Council roster and directory surface

- **Role/account:** Admin; executive and Super Admin compare visibility if available.
- **Preconditions:** Synthetic roster fixture. Writes require gate.
- **Navigation:** Admin navigation → Council Roster.
- **Steps:** 1. Review roster entries and labels. 2. Inspect empty/error state. 3. Do not add/remove real people; if a disposable mutation is expressly in the approved plan, verify it in that isolated fixture only.
- **Safe inputs:** Read-only.
- **Expected:** Roster shows intended public/committee directory information only; no unauthorized management controls or private member details leak.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

### E. UIM Super Admin / Adviser and legacy admin

#### SA-01 — Member management and assignment lifecycle

- **Role/account:** Super Admin / Adviser.
- **Preconditions:** Isolated target and disposable member fixture. **Blocked pending independent gate.**
- **Navigation:** Admin → Members.
- **Steps:** 1. Inspect member list/search/filters. 2. Open create form and validation without submitting. 3. If approved, create or update only a supplied disposable member and assign a known committee/position/expiry. 4. Sign in as that supplied account. 5. Verify active scope, then verify expiry/deactivation behavior with owner-provided fixture (do not alter a real account).
- **Safe inputs:** Name `UAT Member 01`; mailbox `uat-member-01@example.invalid`; known committee key supplied by owner.
- **Expected:** Assignment controls map to valid known committees; active and unexpired assignments determine scope; committee isolation is enforced; member account outcome is communicated without exposing credentials in evidence.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### SA-02 — Administrator scope and workflow authority management

- **Role/account:** Super Admin / Adviser.
- **Preconditions:** Synthetic executive account and eligible reviewer fixtures; isolated target. **Blocked pending gate.**
- **Navigation:** Admin → Administrators; Committee Workflow Authorities.
- **Steps:** 1. Inspect current admin subtype, position and committee scope. 2. Review authority eligibility and validation. 3. If approved, adjust only the disposable fixture. 4. Sign in as affected account and verify route/action scope. 5. Confirm invalid/unknown committee/expired authority fails closed.
- **Safe inputs:** Owner-provided known committee and disposable accounts only.
- **Expected:** Adviser/Super Admin can manage sensitive scope/authorities; executive privileges remain scoped; configured reviewer/approver eligibility is committee-specific and expiration-aware.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### SA-03 — Public CMS preview and publish

- **Role/account:** Super Admin / Adviser.
- **Preconditions:** Isolated CMS fixture and disposable draft; approved synthetic images only. **Blocked pending gate.**
- **Navigation:** Admin → Content; Preview; Publish.
- **Steps:** 1. Inspect CMS sections and validation. 2. Preview a supplied draft. 3. If approved, make one bounded synthetic change and publish. 4. Check public landing in a signed-out window. 5. Restore/close only through the approved test fixture process.
- **Safe inputs:** `UAT headline`; harmless fictional copy; owner-supplied image.
- **Expected:** Preview reflects draft; only authorized sensitive admin can edit/publish; published public view reflects approved change; unrelated identities and contact/request owners remain intact.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### SA-04 — Analytics, filters and exports

- **Role/account:** Admin; compare Super Admin and executive scopes.
- **Preconditions:** Synthetic records; isolated target. Export only if explicitly included in approved plan.
- **Navigation:** Admin → Analytics; Documents → filters/export if shown.
- **Steps:** 1. Inspect metric cards and help explanations. 2. Use date range and filters. 3. Switch chart/table where offered. 4. Check zero-data state. 5. Inspect export controls; do not save/share exports containing personal data.
- **Safe inputs:** Date range covering test fixtures.
- **Expected:** Explanations remain available; chart/table respects filters; data is scoped; workload view is bars-only and includes all scoped committees including zero-work rows; export availability follows role/permission and output is protected.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### SA-05 — Document sharing, folder grants, audit and protected confirmations

- **Role/account:** Super Admin / Adviser.
- **Preconditions:** Isolated approved document, recipient committee, Council Shared folder and synthetic audit fixture. **Blocked pending gate.**
- **Navigation:** Admin → Documents / Files; open document/folder actions.
- **Steps:** 1. Inspect share controls on a non-approved fixture; verify no share action. 2. Inspect approved document share dialog and expiry/revoke details without submitting. 3. Inspect folder grant dialog; verify distinct Folder Information. 4. Inspect confirmation text, focus order and Cancel initial focus for high-risk actions. 5. In approved synthetic branch, create/revoke only the planned grant. 6. Check activity/audit evidence and recipient access.
- **Safe inputs:** Supplied synthetic recipient and short expiry in approved plan.
- **Expected:** Only approved documents can be shared; share is scoped and expiry-aware; folder grant does not imply document access; confirmation names target/action/consequence; proof is never rendered; audit records persisted action; cancellation causes no write.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### SA-06 — Legacy administrator compatibility (conditional)

- **Role/account:** Legacy `admin_role=null`, only if supplied as a disposable fixture.
- **Preconditions:** Owner confirms legacy account is intentional and included in acceptance scope; isolated target.
- **Navigation:** `/login` → Admin Dashboard, then Members/Content only if visible and authorized.
- **Steps:** 1. Sign in. 2. Inspect actual permissions against the transitional policy. 3. Verify cross-portal and committee boundaries. 4. Do not change role or promote account.
- **Safe inputs:** Read-only.
- **Expected:** Legacy-sensitive administration behavior matches the documented transition policy; unexpected access is reported, not “fixed” during UAT.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

### F. Cross-role end-to-end workflows

All E2E cases involve database/storage writes and are **BLOCKED** until the independent isolated-environment gate is satisfied. Do not combine them with production-like data.

#### E2E-01 — Member upload → Project Head review → Facilitating Officer approval → recipient access

- **Roles:** Member uploader; Project Head; Facilitating Officer; member in explicitly authorized recipient committee; unrelated member for boundary check.
- **Preconditions:** Distinct disposable accounts, valid committee authority, synthetic file, approved recipient share plan.
- **Navigation:** Member Documents → upload/submit; reviewer Dashboard/Tasks → document; Admin/authorized workflow surface → share; recipient Documents.
- **Steps:** 1. Member uploads and submits synthetic document. 2. Project Head reviews and forwards or returns according to planned branch. 3. If returned, uploader revises once and resubmits; otherwise continue. 4. Facilitating Officer approves. 5. Authorized administrator shares approved document with the intended committee under approved expiry. 6. Recipient member opens/downloads. 7. Unrelated member checks normal navigation and is denied.
- **Safe inputs:** `UAT Cross-role Procedure`; fictional content only.
- **Expected:** Correct sequential states and actor history; only approved version shareable; intended recipient can access while grant is active; unrelated member cannot; audit/activity and notifications align with events.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### E2E-02 — Committee request submission, review and outcome

- **Roles:** Requesting member; assigned reviewer/Project Head or eligible executive; final approver if configured; requester again.
- **Preconditions:** Distinct eligible accounts, committee fixture, no requester self-approval; synthetic request and attachment if applicable.
- **Navigation:** Member → Committee Requests; reviewer → assigned request; requester → detail/notifications.
- **Steps:** 1. Submit request. 2. Reviewer claims/starts review if the UI presents the action. 3. Add a safe comment or clarification request if in scope. 4. Complete review and route to eligible approver. 5. Approver decides using intended branch. 6. Requester checks status and notification; reviewer completes/links fulfillment only if that is the planned flow.
- **Safe inputs:** Subject `UAT room booking request`; details `Synthetic workflow validation, no real booking.`
- **Expected:** Committee scope, stage transitions and eligible distinct actors are enforced; comments/attachments remain scoped; requester sees outcome; no approval stage can be bypassed by ordinary member.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### E2E-03 — Member document-access request → authorized decision → scoped access/denial

- **Roles:** Requesting member; authorized reviewer/admin in owning recipient context; requester.
- **Preconditions:** Approved document, two committees, eligible reviewer, disposable request. Test separate approval and denial branches with separate fixtures.
- **Navigation:** Member → document/request access; reviewer → Requests; requester → My Requests/document.
- **Steps:** 1. Request access with reason. 2. Reviewer opens request and decides approved branch. 3. Confirm requester can access only under resulting grant and expiry. 4. Repeat on separate fixture with denial. 5. Confirm no file access after denial and no folder grant side effect.
- **Safe inputs:** `UAT access needed for cross-committee review.`
- **Expected:** Decision is authorized and audited; grant grants only defined document scope/time; denial grants nothing; request receipt/notifications are correct.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### E2E-04 — Admin creates member → first login → committee isolation

- **Roles:** Super Admin; newly supplied disposable member; unrelated member.
- **Preconditions:** Isolated target, credential delivery/recovery process approved, disposable committee.
- **Navigation:** Admin → Members → Create; `/login`; member Dashboard/Documents.
- **Steps:** 1. Admin creates synthetic member and active committee assignment. 2. Member signs in using owner-delivered credentials without recording them. 3. Member verifies assigned committee context and permitted fixture. 4. Unrelated member checks the new member’s private synthetic document through ordinary UI and is denied.
- **Safe inputs:** `UAT New Member`; `uat-new-member@example.invalid`.
- **Expected:** Member lands in member portal; active assignment defines scope; no unintended admin role; other committee data remains inaccessible; password/credential is not exposed in screenshots.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### E2E-05 — Guest request → private receipt → staff processing → guest confirmation

- **Roles:** Guest; eligible committee handler; guest.
- **Preconditions:** Approved synthetic delivery channel, isolated guest request and receipt capability. **Blocked until delivery and environment gate are accepted.**
- **Navigation:** Public committee request form; staff Guest Requests queue; private guest receipt page.
- **Steps:** 1. Guest submits synthetic request. 2. Handler views scoped queue and performs planned confirmation/review steps. 3. If eligible and in plan, staff sends receipt invitation or delivery. 4. Guest privately opens receipt link and acknowledges. 5. Confirm status on both sides. Do not expose/download real content.
- **Safe inputs:** `UAT Guest`; fictional inquiry; owner-approved test mailbox.
- **Expected:** Queue is scoped; guest receipt capability exposes only its request; confirmation is the guest action; queued message does not assert delivery; capability does not permit portal login or general downloads.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

#### E2E-06 — Document revision → review → approval → version history

- **Roles:** Owning member; Project Head; Facilitating Officer; authorized recipient member.
- **Preconditions:** Disposable approved document with initial version and synthetic revision file; distinct eligible reviewers.
- **Navigation:** Member Documents → Revise; reviewer Tasks → document; recipient Documents → history.
- **Steps:** 1. Owner submits revision. 2. Project Head reviews/returns or forwards. 3. Owner resubmits if returned. 4. Facilitating Officer approves revision. 5. Recipient verifies current approved version and historical prior version. 6. Confirm unauthorized member cannot download either version.
- **Safe inputs:** `UAT revision 2`, fictional content.
- **Expected:** Revision history is retained; only approved current version is shared as current; old version access follows policy; workflow and audit history identify correct actors and timestamps.
- **Result:** Status: [ ] PASS [ ] FAIL [ ] BLOCKED [ ] NOT RUN; Actual: ___; Evidence: ___

## Defect report template

```text
Defect ID:
UAT test ID:
Severity: Blocker / High / Medium / Low
Date/time (PHT):
Environment label (no credentials or private paths):
Browser and version:
Viewport/device:
Account persona and committee context (no name/email):
Preconditions/fixture label:
Steps to reproduce:
Expected result:
Actual result:
Frequency: Always / Intermittent / Once
Evidence references (redacted screenshots only):
Sensitive data present in evidence? No (remove/redact before attaching)
Workaround:
Related cases/workflows:
```

## UAT progress tracker

Do not mark anything passed before personal execution. Initial statuses below reflect the safety gate, not product results.

| Group | Cases | Initial status | Owner notes |
|---|---:|---|---|
| Guest | G-01–G-04 | NOT RUN; G-03/G-04 gated | ___ |
| Member | M-01–M-13 | NOT RUN; writes gated | ___ |
| Project Head | PH-01 | BLOCKED | ___ |
| Facilitating Officer | FO-01 | BLOCKED | ___ |
| Executive administrator | EA-01–EA-04 | NOT RUN; mutations gated | ___ |
| Super Admin / Adviser | SA-01–SA-05 | NOT RUN; mutations gated | ___ |
| Legacy administrator | SA-06 | BLOCKED / conditional | ___ |
| Cross-role E2E | E2E-01–E2E-06 | BLOCKED | ___ |

## Final acceptance checklist

- [ ] QA owner independently confirms isolated target acceptance and the separate execution approval; Phase 8.9 startup-safety is not presumed complete.
- [ ] Every required persona is represented by a disposable, correctly scoped account; all test data and files are synthetic.
- [ ] Guest, member, Project Head, Facilitating Officer, executive admin and Super Admin flows have recorded evidence; legacy admin is included only if in scope.
- [ ] Authentication, logout/session expiry, validation, keyboard behavior and desktop/mobile layouts have been personally exercised.
- [ ] Committee isolation and protected document/version/download boundaries are confirmed through normal UI navigation.
- [ ] Document, committee-request, access-request and guest receipt workflows complete with expected states, notifications and audit history.
- [ ] CMS, member/authority management, analytics, folders, sharing, profile and notifications are accepted or have linked defects.
- [ ] Every case has exactly one status, actual result, and evidence or a clear reason for BLOCKED/NOT RUN.
- [ ] No unresolved Blocker/High defects remain; accepted lower-severity defects have owner and disposition.
- [ ] Screenshots and notes contain no passwords, tokens, private URLs, real personal information or private storage paths.
- [ ] Product owner records acceptance decision and date: ____________________

