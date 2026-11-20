# CHS SC · UIM — Three-Stage Workflow UAT Checklist

**Workflow under test:** Project Head submits → assigned Committee Member reviews → configured Facilitating Officer decides.

**Status:** Prepared; no manual case has been executed or passed.

**Scope:** Internal document approval and internal committee requests for CFIM, CHEAR, and CADS, plus focused regression checks for the explicitly excluded workflows.

## Safety gate

The repository's current QA handoff does not authorize live database, browser-runner, or UAT execution. The historical environment observations in [UAT Environment Guide](UAT_ENVIRONMENT_GUIDE.md) are not current execution approval. Do not sign in, create records, submit forms, or use shared/live data until the QA owner independently confirms an isolated, disposable target, accounts, storage, sessions, notifications, and safe fixtures.

Every case that writes or attempts a protected write is initially **BLOCKED**. After the owner confirms the environment, duplicate each applicable case for CFIM, CHEAR, and CADS, change its status to **NOT RUN**, then select exactly one result only after manual execution. Do not infer PASS from source review or automated tests. Use separate synthetic records for approval, rejection, return, and clarification branches. Do not use real member details or files. Never record passwords, session data, CSRF values, receipt capabilities, private URLs, or private storage paths.

Read-only cases are **NOT RUN** until an accepted environment and owner-supplied synthetic records are available. Do not change an existing pending or imported record to test it; use a prepared copy for any action test.

## Test accounts and fixtures

The authorized QA owner should supply disposable accounts and records; this checklist does not authorize creating them.

| Fixture | Required setup |
|---|---|
| Committee contexts | Active, known CFIM, CHEAR, and CADS assignments. Use the active committee selector for document cases. |
| Document actors | Per committee: uploader/member, authorized Project Head with active configured submission authority, selected active Committee Member, a different unassigned Committee Member, configured Facilitating Officer, and an unrelated-committee member. Keep submitter, reviewer, and FO distinct. |
| Committee-request actors | Per committee: requester, authorized Project Head, selected active Committee Member, different unassigned Committee Member, configured FO, and unrelated-committee member. Keep requester, submitter, reviewer, and FO distinct. |
| Records | Disposable synthetic documents and internal requests. Prepare separate records for approval, rejection, reviewer return, FO return, and request clarification. Include owner-provided legacy pending and imported examples for read-only checks. |
| Notifications | Use in-app notification records for the disposable actors. Email or external delivery is not proven by an in-app notification. |

Committee request forms differ by committee: CFIM uses the funds form, CHEAR the assistance form, and CADS the tracking form. Use fictional values and the fields actually displayed. Do not submit an external/public Google Form as part of this checklist.

## Status key

For every case, select exactly one status. Duplicate the status line per committee when a case says to repeat it.

`Status: [ ] PASS  [ ] FAIL  [ ] BLOCKED  [ ] NOT RUN`  
`Actual result / notes:`  
`Evidence reference:`

Capture screenshots with names and emails obscured. Record case ID, committee, role, browser, viewport, and date/time (PHT). Leave actual-result and evidence fields empty until execution.

## Document approval

Repeat D-01–D-06 separately for **CFIM, CHEAR, and CADS**. Use the owning committee context and records supplied for that committee.

### D-01 — Member uploads a draft

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Role:** Ordinary assigned Committee Member; not the Project Head for this case.
- **Browser steps:** 1. Sign in at `/login`. 2. Open `/member/documents?tab=draft` and select the target committee if prompted. 3. Click **Upload document**. 4. Enter a synthetic title/description and choose the owner-provided harmless PDF fixture. 5. Click **Upload** and confirm once.
- **Expected:** The record appears as a draft in that committee. Its owner, private storage, initial version, and draft status are retained. The uploader cannot submit it for review without Project Head authority.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### D-02 — Project Head submits and assigns the reviewer

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Uploader, authorized Project Head, selected Committee Member.
- **Browser steps:** 1. As the uploader, open the draft details and confirm there is no submit action. 2. Sign in as an ordinary non-Project-Head member of the same committee; confirm the submit action is absent. 3. Sign in as the authorized Project Head and open `/member/documents?tab=draft`. 4. Open the synthetic draft. 5. Confirm the reviewer selector lists active Committee Members for the document's owning committee; the uploader and current Project Head are not selectable. 6. Select the owner-designated reviewer and click **Submit to Committee Member review**. Confirm once.
- **Expected:** Status becomes `pending_review`; the modal shows **Committee Member review**, the assigned reviewer, and the next responsible role. The selected reviewer receives an in-app notification. No other Committee Member receives review authority for this record.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### D-03 — Assignment, committee scope, and separation of duties

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Assigned reviewer, unassigned same-committee member, uploader, submitter, FO, unrelated-committee member.
- **Browser steps:** 1. As the assigned reviewer, open `/member/documents?tab=queue`; confirm the document and assigned reviewer name are shown. 2. As the unassigned Committee Member, open the same queue; confirm this document is absent and no review action is offered. 3. As the Project Head submitter and uploader, inspect details; confirm neither has the assigned-review action. 4. As the unrelated-committee member, use normal navigation only; confirm no record is exposed. 5. If server-side denial must be checked beyond hidden UI actions, use only an owner-approved QA client and owner-supplied record; do not construct requests or enumerate IDs.
- **Expected:** Only the explicitly assigned, currently active Committee Member can review. Committee scoping and uploader/submitter/reviewer/FO separation hold. Any authorized denial probe leaves status, history, and assignment unchanged.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### D-04 — Reviewer returns for revision; uploader revises; Project Head resubmits

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Assigned Committee Member, uploader, Project Head.
- **Browser steps:** 1. As the assigned reviewer, open the document from `/member/documents?tab=queue`. 2. Enter concise synthetic feedback and click **Return for revision**; confirm once. 3. Verify the document shows `revision_required`. 4. As the uploader, open Details → **Versions** and upload the owner-provided replacement using **Upload revision**. 5. Verify a new version is current and the prior version remains in history. 6. As the Project Head, open `/member/documents?tab=draft`, select an active eligible reviewer, and click **Submit to Committee Member review**; confirm once.
- **Expected:** The reviewer return requires feedback. The replacement creates a new draft/version without carrying prior approval. Resubmission returns to `pending_review`, records the new Project Head action and selected reviewer, and notifies that reviewer. No automatic replay or duplicate transition occurs.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### D-05 — Committee Member forwards; Facilitating Officer approves or rejects

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Assigned Committee Member and configured FO; use separate synthetic documents for approval and rejection.
- **Browser steps:** 1. As the assigned reviewer, open the document in the queue and click **Forward for FO approval**; confirm once. 2. Verify status `pending_approval` and that the configured FO receives an in-app notification. 3. As the configured, distinct FO, open `/member/documents?tab=queue`; confirm the final actions are available. 4. On the approval fixture, click **Approve** and confirm. 5. On the separate rejection fixture, click **Reject**, enter a synthetic reason, and confirm.
- **Expected:** The assigned reviewer can forward but cannot make the final decision. The configured, distinct FO can approve or reject. Approval makes the document eligible for sharing; rejection is terminal. The uploader receives the outcome notification. No actor can approve a document they uploaded, submitted, or reviewed.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### D-06 — FO returns to reviewer; verify notifications and history

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** FO, assigned Committee Member, uploader, Project Head.
- **Browser steps:** 1. On a separate `pending_approval` fixture, as the FO enter feedback and click **Return to Committee Member review**; confirm once. 2. Verify `pending_review` and the same assigned reviewer. 3. As that reviewer, reopen the item and forward it again. 4. Check the in-app notification bell for the next actor after each handoff. 5. Open Details → **Activity** for the document and inspect the approval history.
- **Expected:** FO return preserves the assigned reviewer and sends the item back to that review stage. History shows each status transition, actor, and feedback; the details show the assigned reviewer. Notifications go to the next responsible actor and uploader outcomes as implemented. Do not treat notification display as proof of email delivery.
- **Audit visibility note:** The browser history displays status/actor/feedback and the current assigned reviewer. The selected reviewer ID is stored in status-history metadata; if the approved UAT evidence requires inspecting that raw metadata, use an owner-authorized audit export. Do not query the database as part of this checklist.
- **Actual result / notes:** ___
- **Evidence reference:** ___

## Internal committee requests

Repeat C-01–C-06 separately for **CFIM, CHEAR, and CADS**. Use the corresponding form type and distinct actors. Create separate synthetic requests for approval and decline.

### C-01 — Member saves an internal request draft

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Role:** Assigned committee member who is not the Project Head for this case.
- **Browser steps:** 1. Open `/member/committee-requests/{committee}/create` for the supplied committee key. 2. Fill only required fields with synthetic values; use `https://example.invalid/uat-document` for a URL field if displayed. 3. Check consent if the form requires it. 4. Click **Save request draft** and confirm once. 5. Open `/member/committee-requests` and open the new request.
- **Expected:** The request is saved at **Awaiting Project Head submission**. It is visible only in its permitted committee/requester scope; it has not entered Committee Member review and has no final decision.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### C-02 — Project Head submits and assigns a Committee Member

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Requester, authorized Project Head, selected Committee Member, unassigned Committee Member.
- **Browser steps:** 1. As the requester and as an ordinary non-Project-Head member, open the request details; confirm **Submit request for review** is absent. 2. As the authorized Project Head, open the request from `/member/committee-requests`. 3. In the workflow/actions panel, select an active Committee Member reviewer and click **Submit request for review**; confirm once. 4. Reopen the request details and inspect the Workflow and Activity panels.
- **Expected:** Stage becomes **Committee Member review**; assigned reviewer and next role are displayed. The audit history records the Project Head submitter and selected reviewer. Requester/submitter cannot be selected as reviewer. A wrong-committee or inactive reviewer cannot be assigned.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### C-03 — Assigned reviewer completes review and hands off to FO

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Assigned and unassigned Committee Members, Project Head, configured FO.
- **Browser steps:** 1. As the assigned reviewer, open `/member/committee-requests` and the request details. 2. Confirm the current stage, assigned reviewer, and **Complete review** action. 3. As a different Committee Member and as the Project Head submitter, confirm no review action is available. 4. As the assigned reviewer, select a configured FO distinct from requester, submitter, and reviewer; enter a synthetic review note and click **Complete review**; confirm once. 5. Reopen the request and inspect the Workflow and Activity panels.
- **Expected:** The request advances to Facilitating Officer approval. The chosen FO is shown as the responsible approver and receives an in-app notification. No unassigned member, requester, or Project Head submitter can complete review. The recommendation is non-binding; the reviewer cannot decide the outcome.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### C-04 — FO makes approval and decline decisions; approved work is completed separately

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Assigned FO, requester, Project Head, reviewer; use separate request records for approve and decline.
- **Browser steps:** 1. As the assigned FO, open the request in `/member/committee-requests`; verify **Facilitating Officer approval** and the assigned FO name. 2. On the approval fixture, select **Approve**, add a synthetic decision note, and click **Record final decision**; confirm once. 3. Verify the status is Approved and the request remains open for fulfillment. 4. Use **Mark completed** only on this disposable approval fixture, enter a synthetic resolution note, and confirm. 5. On the separate decline fixture, select **Decline**, enter a synthetic decision note, and confirm. 6. As requester, confirm neither a prior actor nor an unrelated committee member can decide the request.
- **Expected:** Only the assigned eligible FO, distinct from requester, Project Head submitter, and reviewer, can decide. Approval and decline are recorded; approval does not automatically complete the request. Completion records a separate event and does not rewrite the FO decision. Denials leave stage/status and history unchanged.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### C-05 — FO requests clarification; assigned reviewer reviews again

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Assigned FO and assigned Committee Member.
- **Browser steps:** 1. On a separate approval-stage request, as the FO use **Request clarification** and enter a synthetic clarification. 2. Confirm once. 3. Reopen the request and inspect the current stage, reviewer, and Activity panel. 4. As the same assigned Committee Member, complete review again with a new note and distinct configured FO. 5. Confirm the new FO assignment is shown.
- **Expected:** Clarification returns this internal request to Committee Member review, preserves the assigned reviewer, clears the prior final-approval assignment, and records an activity event. The assigned reviewer can hand it to a distinct configured FO again.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### C-06 — Request notifications, history, and audit details

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Requester, Project Head, assigned reviewer, assigned FO.
- **Browser steps:** 1. After C-02–C-05 on disposable records, check each actor's in-app notification bell. 2. Open request Details → **Activity** and review chronological entries for draft creation, Project Head submission, review completion, approval assignment, decision, clarification, and completion where applicable. 3. Compare actor names, assigned reviewer, final approver, notes, and timestamps with the actions taken.
- **Expected:** Notifications go to the request participants/next responsible actors as implemented. Activity history records the actor and workflow event, including reviewer assignment and final approval assignment. No email delivery is inferred from in-app notification state.
- **Actual result / notes:** ___
- **Evidence reference:** ___

## Retained behavior and regression boundaries

These cases must use owner-supplied synthetic fixtures. Do not alter original pending/imported records. For write branches, use a prepared copy and keep the status BLOCKED until the safety gate is accepted.

### R-01 — Existing pending documents and requests keep their recorded workflow

- **Status:** `[ ] PASS  [ ] FAIL  [ ] BLOCKED  [x] NOT RUN`
- **Browser steps:** 1. As the authorized Project Head, inspect the supplied existing `pending_review` document in `/member/documents?tab=queue`. 2. Confirm it displays its recorded legacy Project Head review step rather than an assigned Committee Member step. 3. Inspect the supplied existing pending committee request in `/member/committee-requests`; verify its existing stage, assignee, approval evidence, and history remain visible. 4. Inspect an owner-provided imported request and confirm its source/stage labels. 5. Do not submit, claim, forward, decide, reassign, or edit these original records.
- **Expected:** No old record is converted merely by opening it. Existing document/request history, approvals, actors, and imported-source details remain intact. Legacy actions match the record's existing stage.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### R-02 — Document access requests remain a separate workflow

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Requesting member, authorized receiving/owning-committee reviewer.
- **Browser steps:** 1. As the requester, open `/member/requests` and use the existing document-access request path for an owner-supplied approved synthetic document. 2. Submit once with a synthetic purpose. 3. As the authorized decision maker, inspect the request and use the existing approve/decline controls on separate fixtures. 4. As requester, verify approved access is limited to the requested document and active grant; verify denial grants no access. 5. Do not treat the internal committee-request workflow as a document-access decision.
- **Expected:** Access requests retain their current submitter, reviewer, decision, duration, notification, and grant/revocation behavior. No committee-request or document-approval transition is substituted for access approval.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### R-03 — Admin Send remains separate from member workflow

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Roles:** Adviser/admin and recipient-committee member.
- **Browser steps:** 1. In `/admin/documents`, open an owner-supplied approved synthetic document → **Sharing**. 2. Use the existing **Send document** control to grant the selected recipient committee access with the approved expiry. 3. As a recipient member, open/download while the grant is active. 4. As the Adviser, revoke the grant. 5. As the recipient, retry normal navigation and confirm access has ended.
- **Expected:** Admin Send still requires an approved document and creates/revokes its own explicit share grant. It does not change owner, approval status, or workflow history; folders do not grant document access. Expired/revoked access ends without deleting the file/history.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### R-04 — Guest request workflow remains separate

- **Status:** `[ ] PASS  [ ] FAIL  [ ] BLOCKED  [x] NOT RUN`
- **Roles:** Committee handler and Adviser; guest capability actions only on synthetic fixtures.
- **Browser steps:** 1. Open `/member/guest-requests` and inspect the owner-provided synthetic guest record, its current verification/status details, and allowed role-specific controls. 2. Confirm the guest record is not shown as an internal committee request or document approval. 3. Do not use a real public form, email, delivery grant, or receipt link. 4. If the owner later authorizes a guest-flow fixture, duplicate this case as a BLOCKED write case before testing review, delivery, revocation, or receipt confirmation.
- **Expected:** Guest identity/verification, review, tracking, delivery, and receipt remain on their existing guest workflow. No internal three-stage action is exposed or applied to a guest request. Do not infer delivery from a queued/in-app message.
- **Actual result / notes:** ___
- **Evidence reference:** ___

### R-05 — Administrative exceptions remain unchanged

- **Status:** `[ ] PASS  [ ] FAIL  [x] BLOCKED  [ ] NOT RUN`
- **Role:** Adviser (Super Admin); use a dedicated synthetic record.
- **Browser steps:** 1. As a non-Adviser, inspect an internal document/request and confirm no Adviser emergency override action is available. 2. As the Adviser, inspect the dedicated synthetic pending record and confirm the current exception/recovery control and required reason. 3. Do not execute an override or administrative bypass until the isolated QA gate is accepted. 4. After approval, execute at most one documented test override on the dedicated fixture and inspect the Activity/Audit history.
- **Expected:** Ordinary member, Project Head, Committee Member, and FO cannot use Adviser-only override. An authorized exception remains explicitly confirmed/reasoned and leaves a visible audit record; it does not erase prior history. Admin-created and imported paths are not automatically converted.
- **Actual result / notes:** ___
- **Evidence reference:** ___

## Known limitation

There is no dedicated document-reviewer reassignment action after a document has entered Committee Member review. If the assigned reviewer becomes inactive, the review can stall; do not attempt an improvised reassignment. Use only an existing authorized Adviser recovery path or restore the assignment through an independently approved process. Committee requests have an existing Adviser reviewer-reassignment control; verify it only on a synthetic request and under the same QA gate.

## Completion record

Record the accepted QA target reference from its owner without credentials, the owner who confirmed isolation, the three committee run dates, and any failed/blocked cases. Do not copy environment secrets into this file. A test is complete only when a human has followed its browser steps and recorded actual results and evidence.

## Source references

- [Manual UAT guide](UIM-MANUAL-UAT-TESTING-GUIDE.md) — safety, evidence handling, and role context.
- [UAT Environment Guide](UAT_ENVIRONMENT_GUIDE.md) — historical environment details; not current execution approval.
- [Roles and policies](agents/roles-and-policies.md) and [directory and behavior](agents/directory-and-behavior.md) — current authorization boundaries.
- Current implementation: `DocumentWorkflow`, `CommitteeRequests`, `CommitteeWorkflowAuthorities`, `DocumentPolicy`, `CommitteeRequestPolicy`, and the member/admin document and committee-request views.

This checklist supersedes only the document and internal committee-request actor sequence in older general E2E examples. It does not alter those workflows, guest requests, document access requests, Admin Send, or administrative exceptions.
