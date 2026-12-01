# Phase 8.11 — Notification event matrix

**29 November 2026 · Historical proposed requirements matrix; not current implementation status.**
The approved, narrower member-email implementation and its actual wired events are in
[the implementation record](EMAIL_NOTIFICATION_IMPLEMENTATION.md). Matrix rows marked
missing/unstarted below were an audit snapshot and are not authorization or a backlog
to implement wholesale. The global member-email flag remains false pending Hostinger
acceptance. New guest email integration is out of scope; legacy guest mail paths remain
active until the separately approved retirement plan is completed.

## Reading the matrix

- **Existing DB / missing email** means the trigger already emits an in-app notice,
  not that email exists. **Proposed** means email for an existing action; not a new
  workflow. **N/A** means unsupported/deferred functionality or intentional no-send.
- **M** = proposed mandatory security notice, cannot opt out; owner must approve the
  mandatory list. **O** = optional operational email, off until approved opt-in.
- **Q** = queued after owning commit, high/critical prioritized at next bounded drain;
  **never synchronous SMTP in a web/business transaction**. “Immediate” would mean
  immediately eligible for queueing, not guaranteed inbox delivery. Unsupported/N/A
  events have delivery **—**.
- **K** = unique committed activity/history/audit event ID + recipient key + mail +
  variant. **G** = K including grant generation or expiry cycle. **A** = stable
  account-change audit event + verified address version + variant. **S** = existing
  submission key reused only if it maps to a committed event. Each recipient has an
  independent delivery row; provider acceptance/uncertainty rules still apply.
- Exclude actor **X** by default for operational mail. Self confirmations and security
  alerts explicitly include the affected account even when it is the actor.
- Every recipient is intersected with current User existence, address eligibility,
  approved preference, resource visibility and event-specific responsibility **both
  when intent is captured and immediately before transport**. Current browser session
  is not a worker permission. Never broadcast merely because intended IDs are empty.
- **V** = appropriate resource policy `view` plus persisted assignment/committee/grant
  checks; **R** = responsibility for that stage (selected reviewer/FO or approved
  document-request contact), not all users with view access. Removed assignees get no
  operational detail unless independently still eligible. Failed resolution suppresses
  mail and records an operator-visible reason.
- **Minimal content** = escaped greeting, neutral event, authorized reference/status,
  committee abbreviation only if V; no purpose, notes, filenames, title, financial/
  student detail, attachment or recipient list. Subjects below are fixed proposed copy
  prefixed **[CHS SC · UIM]**; do not interpolate confidential titles.

### Source aliases (repository paths, methods and anchors)

| Alias | Exact source |
|---|---|
| MA | `app/Http/Controllers/Admin/MemberAccountController.php::store:92–128` |
| MC | `app/Services/MemberAccountChanges.php::update:31–117` |
| PP | `app/Services/ProtectedProfileChanges.php::update:19–31,password:34–52` |
| PA | `app/Services/ProtectedAdministration.php::deleteMember:20–61,scope:64–107` |
| AC | `app/Services/ProtectedAccessChanges.php::roster:21–41,folderGrant:44–65,authorities:69–100` |
| DW | `app/Services/DocumentWorkflow.php::uploadDraft:38 onward,transition:234–307,notifyForTransition:465–558` |
| DV | `app/Services/DocumentVersions.php::createRevision:86–171` (notification at line 156) |
| DR | `app/Services/DocumentRequests.php::createRequest:33,createOffer:83,approve:127,acceptOffer:212,decline:270,cancel:304,acknowledge:482,deliverPreparedDocument:506,manageGrant:522,comment:549,recover:560,notifyCommittee:600,notifyCreator:618` |
| AS | `app/Http/Controllers/Admin/DocumentController.php::share:345–416` |
| DS | `app/Services/ProtectedDocumentShares.php::revoke:20,changeExpiry:37,manageRequest:60` |
| ES | `app/Console/Commands/ExpireShares.php::handle:24–117` |
| FS | `app/Services/FolderService.php::grant:509–567,revokeGrant:570–591`; protected route owners `app/Http/Controllers/FolderController.php:254–293` |
| CR | `app/Services/CommitteeRequests.php::create:117,submitForReview:246,claimReview:291,completeReview:325,recordFinalDecision:389,reassignApprovalAuthority:430,emergencyOverride:479,cancel:521,updateSecretariatRemarks:555,assign:632,updateDeadline:684,addComment:717,complete:766,notifyParticipants:804,notifyRequesterOfDecision:809,notifyUsersNow:836` |

CTA aliases are **existing authenticated routes**, not new read/download capabilities:

| CTA | Destination and authorization |
|---|---|
| ACCOUNT | Existing `member.profile` for members or `admin.profile` for admins; profile update remains member-only. No proposed link changes privileges. |
| LOGIN | Existing `login`; normal login and subsequent policy checks, never auto-login/token. |
| DOCS | `member.documents` or `admin.documents` by current role; list scoped by visibility. No document show route is invented; never link the private storage URL. |
| DREQ | `member.requests.show` or `admin.requests.show`, docRequest ID; current visible scope and DocumentRequestPolicy. Request visibility does not grant binary access. |
| CREQ | `member.committee-requests.show` or `admin.committee-requests.show`, committeeRequest ID; scope + CommitteeRequestPolicy. |
| FOLDER | DOCS with existing folder ID query only while FolderPolicy allows; otherwise generic authorized dashboard/inbox, not an inaccessible folder. |
| INBOX | `notifications.index` or current role dashboard; generic account-level notice only, no lost-resource identifiers. |

## Account and security

| Event ID | Module | Trigger | Source | Actor | Recipient | Authorization | Email subject | Content | CTA | Priority | Delivery | Deduplication | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| A01 | Account | Registered member created successfully | MA store | Sensitive admin | Created account, verified address only | M/O welcome policy decision; manageMembers at mutation; affected account binding | Account created | Welcome, sign-in guidance, no password/assignments until verified | LOGIN | Medium | Q/O | S+K | Proposed; provisioning/A5 boundary unresolved |
| A02 | Security | Self password changed | PP password | Account owner | Affected account including actor | M; committed protected audit; registered verified destination | Password changed | Change time; contact approved support if unrecognized; no password/proof | ACCOUNT | Critical | Q/M | A | Missing email |
| A03 | Security | Admin replaces member password | MC update | Sensitive admin | Affected member | M; manageMembers/proof/audit; affected destination | Password changed by an administrator | Generic change time; no credentials | ACCOUNT | Critical | Q/M | A | Missing email |
| A04 | Security | Email identity changed | PP update; MC update | Self / sensitive admin | Previously verified old address; generic notice to new address only under approved verification policy | M; old-address binding exception, no operational resource disclosure; new ownership not assumed | Account email changed | Time, generic change notice; no full new/old address pair | LOGIN | Critical | Q/M | A with separate old/new variants | Missing; address verification policy required |
| A05 | Security | Membership/position/expiry tuple changed | MC update | Sensitive admin | Affected member; no committee audience | M; persisted membership audit; affected account binding even when membership lost | Committee access changed | Generic access-change notice; do not list removed confidential resources | INBOX | High | Q/M | A | Missing email; assignment changes are not account suspension |
| A06 | Security | Administrative scope actually changed | PA scope | Authorized sensitive admin | Affected admin; designated Adviser oversight only if separately approved | M; required audit, last-Adviser/uniqueness intact | Administrative access changed | Generic security notice/time, no private record details | ACCOUNT | Critical | Q/M | A | Missing; no-op session revocation sends no scope-change email |
| A07 | Security | Configured PH/FO authority set changes | AC authorities | Authorized authority admin | Named affected users only | M; actual authority delta, affected account binding; no committee broadcast | Workflow responsibility changed | Generic authority-change notice, committee only while authorized | INBOX | High | Q/M | A per authority-event chunk/user | Missing email |
| A08 | Account | Member deleted | PA deleteMember | Sensitive admin | None by default | No mail to deleted account; final notice/retained address needs approval | — | — | — | High | — | — | N/A default; no pre-delete SMTP |
| A09 | Account | Invitation / activation / registration | No routes in routes/web.php | — | — | Separate auth feature approval needed | — | — | — | Medium | — | — | N/A unsupported; not part of notification implementation |
| A10 | Security | Password-reset email | config/auth.php:95–101; users migration:24–28 only | — | — | No reset routes/controller found; future Laravel broker token flow only after auth approval | — | — | — | Critical | — | Future broker token lifecycle | N/A current workflow |
| A11 | Security | Email verification request | User.php:5–17; no verification routes | — | — | MustVerifyEmail not implemented; ownership solution requires approved auth scope | — | — | — | High | — | — | N/A current workflow; prerequisite decision, not assumed verification |
| A12 | Account | Account suspended/reactivated | No account-status transition found | — | — | Do not substitute roster/assignment active flags for account status | — | — | — | High | — | — | N/A unsupported |
| A13 | Legacy roster | Roster entry deactivated | AC roster | Sensitive admin | No automatic account email | Roster entry is not User; do not match by email | — | — | — | Low | — | — | N/A new email scope; guest dependency review |

## Documents, requests, offers and shares

| Event ID | Module | Trigger | Source | Actor | Recipient | Authorization | Email subject | Content | CTA | Priority | Delivery | Deduplication | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| D01 | Documents | Private draft uploaded | DW uploadDraft | Authorized uploader | None by default | Upload policy; draft is not review submission | — | — | — | Low | — | — | N/A email default; no raw-upload broadcast |
| D02 | Documents | Revision uploaded / draft copied from rejected source | DV createRevision; DW uploadDraft copy callback:90–99 | Authorized uploader | Uploader only for requested confirmation, including actor | O; V; legitimate version/copy history | Draft revision recorded | Minimal content; not approved/shareable yet | DOCS | Low | Q/O | K | Existing DB copy/revision signals; email optional/proposed |
| D03 | Documents | Draft or revised draft submitted to pending_review | DW transition, notifyForTransition | Eligible PH (legacy admin path preserved) | **Selected active Committee Member**; legacy eligible PH recipients only for legacy workflow | O; V+R via workflow metadata; X; separation from uploader/submitter | Document review requested | Minimal content, review status/reference | DOCS | High | Q/O | K history ID | Existing DB; missing email |
| D04 | Documents | Reviewer forwards pending_approval | DW transition/review_forwarded | Assigned reviewer / legacy eligible PH | Eligible configured FOs excluding prior actors; Adviser fallback only where existing routing allows | O; V+R; X; no invented single document approver | Document approval requested | Minimal content | DOCS | High | Q/O | K | Existing DB; missing email |
| D05 | Documents | Reviewer returns revision_required | DW transition/review_returned | Eligible reviewer | Current authorized uploader; X | O; V; not whole committee | Document revision needed | Minimal content, feedback only inside portal | DOCS | High | Q/O | K | Existing DB; missing email |
| D06 | Documents | FO returns pending_review | DW transition/approval_returned* | Eligible FO | Selected Member reviewer or legacy eligible PH; X | O; V+R; stage still requires action | Document review requested again | Minimal content | DOCS | High | Q/O | K | Existing DB; missing email |
| D07 | Documents | FO approves | DW transition/approved | Eligible FO | Uploader; X | O; V; not every committee member | Document approved | Minimal content; email is not a grant | DOCS | Medium | Q/O | K | Existing DB; missing email |
| D08 | Documents | FO rejects | DW transition/rejected | Eligible FO | Uploader; X | O; V; no rejection note in email | Document decision recorded | Minimal content; rejected status | DOCS | High | Q/O | K | Existing DB; missing email |
| D09 | Documents | Adviser overrides / next-stage routing blocked | DW override; routeToAdviserWhenSoleHolder:590–623 | Adviser / system-derived routing | Uploader for outcome; eligible Adviser for actionable blocked routing; X | O; V+R; preserve existing separation/fallback, do not broaden it | Document workflow update | Minimal content; no override reason | DOCS | High | Q/O | K, separate outcome/routing variants | Existing DB outcome/fallback routing; email proposed |
| R01 | Document request | New pending access request | DR createRequest | Authenticated member in acting committee | Owner-approved accountable **destination contact(s)** who can decide; X | O; V+R; no stored assignee exists, unresolved selection | Document request received | Minimal content; no purpose/target filename | DREQ | High | Q/O disabled until R chosen | K | Existing DB broadcasts; narrow email proposed |
| R02 | Document offer | New pending offer | DR createOffer | Authorized owning member | Owner-approved accountable receiving contact(s); X | O; V+R for offer metadata only; **no document title/access before acceptance** | Document offer received | Neutral offer notice, authorized committee/reference | DREQ | Medium | Q/O disabled until R chosen | K | Existing DB; missing safe atomic capture/audience decision |
| R03 | Document request | Request approved with granted documents | DR approve / deliverPreparedDocument | Authorized destination decider | Creator; named receiving responsible member only if approved, not all recipients | O; request V; each document still separately authorized; X | Document request approved | Minimal content, availability count only if safe | DREQ | High | Q/O | K | Existing DB; missing email |
| R04 | Document offer | Offer accepted | DR acceptOffer | Eligible receiving decider | Offer creator; receiving accountable contact if approved; X | O; request V, grant checks before mentioning availability | Document offer accepted | Minimal content | DREQ | Medium | Q/O | K | Existing DB to creator; missing email |
| R05 | Document request/offer | Declined | DR decline | Eligible destination decider | Creator; X | O; V; reveal neither document titles nor notes | Request decision recorded | Minimal content, declined | DREQ | Medium | Q/O | K | Existing DB; missing email |
| R06 | Document request/offer | Pending request cancelled | DR cancel | Creator / sensitive admin | Previously responsible contact(s) still authorized; X | O; V+R, no empty-audience broadcast | Request cancelled | Minimal content | DREQ | Medium | Q/O | K | Missing notification/email |
| R07 | Document request | Recipient confirms actual receipt | DR acknowledge | Authorized receiving member | Request creator / delivering accountable member; X | O; V; not a mail-open/download event | Request receipt confirmed | Minimal content, receipt-confirmed time | DREQ | Medium | Q/O | K | Activity exists; missing notification/email |
| R08 | Document request | Comment added | DR comment | Authorized non-executive participant | Other named responsible/creator participants; X | O; V, scoped discussion; no body in email | Request comment added | Minimal content | DREQ | Low | Q/O | K; bounded/coalescing policy | Activity exists; email proposed |
| R09 | Document request | Existing admin recovery to pending | DR recover | Sensitive admin | Creator + chosen responsible destination contact; X | O; V+R; existing recovery only, no new recovery endpoint | Request reopened for review | Minimal content | DREQ | High | Q/O | K | Activity exists; email proposed |
| R10 | Document request | Prepared delivery blocked after document approval | DR deliverPreparedDocument:510–515 | Approval actor / system | Named authorized responsible owning officer, no committee broadcast | O; V+R; document approval remains successful | Request delivery needs attention | Generic blocked state; details portal-only | DREQ | High | Q/O | K delivery_blocked activity | Activity exists; email proposed |
| S01 | Sharing | New Admin Send grant | AS share; DR shareToCommittees/shareToUsers | Authorized sensitive admin | Explicit executive recipient or approved accountable committee contact; X | O; current DocumentPolicy + actual active grant/version; committee selection ≠ all emails | Document access granted | Minimal content, expiry if permitted | DOCS | Medium | Q/O | G | Existing DB; narrow email proposed |
| S02 | Sharing | Access revoked | DS revoke/manageRequest | Authorized grant manager | Former holder only under approved **generic account-level** access-loss policy; otherwise suppress | O; prior bound recipient + current account; **no lost-resource details**, no expired-resource CTA | Access permissions changed | Generic notice, no title/reference/committee after loss | INBOX | High | Q/O | G captured before row deletion | Missing notification/email; loss-notice policy decision |
| S03 | Sharing | Expiry extended/changed | DS changeExpiry/manageRequest | Authorized grant manager | Direct holder / approved accountable contact; X | O; V, active grant/version; no mail for no-op | Document access updated | Minimal content, current expiry | DOCS or DREQ | Medium | Q/O | G | Audit/activity exists; missing email |
| S04 | Sharing | Share due within 24h | ES handle:29–72 | Scheduled system | Direct recipient / approved accountable holder, owner contact if request-sourced | O; V, exact active grant cycle still due; not title-only captured ShareExpiring payload | Access expiry reminder | Minimal content, expiry PHT | DOCS or DREQ | Medium | Q/O | G share_id + expires_at cycle | Existing DB; missing email |
| S05 | Sharing | Share has expired | ES handle:75–112 | Scheduled system | Approved generic former-holder notice; current owner responsible contact if still authorized | O; former-holder generic exception as S02; never mention expired document title | Access permissions changed | Generic loss notice; owner may see scoped request status | INBOX; DREQ only for current authorized owner | Medium | Q/O | G | Request-sourced lapse DB exists; email proposed |

## Folders

| Event ID | Module | Trigger | Source | Actor | Recipient | Authorization | Email subject | Content | CTA | Priority | Delivery | Deduplication | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F01 | Council Shared | New user/committee grant or actual grant delta | FS grant via AC folderGrant | Sensitive admin | Named granted user / approved accountable committee contact; X | O; FolderPolicy view + unexpired explicit grant; not document access | Shared folder access updated | Minimal folder-level notice, expiry/manage scope only while permitted | FOLDER | Medium | Q/O | G protected persisted delta (FolderActivity alone can repeat on no-op) | Missing notification/email |
| F02 | Council Shared | Explicit grant revoked | FS revokeGrant via protected controller | Sensitive admin | Approved generic former-holder account notice only | O; former binding captured before delete, generic loss exception; no folder/doc details | Access permissions changed | Generic notice | INBOX | High | Q/O | G | Missing notification/email |
| F03 | Council Shared | Grant reaches expires_at | FolderGrant.php::scopeActive:58,isActive:65 | Clock, no scheduled transition event today | No recipient until expiry sweep/cycle design approved | O; new notification sweep would observe existing expiry, not introduce grant state | Shared access expiry update | Generic lapse; no confidential folder/document info | INBOX | Medium | Q/O only after sweep approval | G grant generation/expiry | Proposed; expiry exists, notification trigger/job missing |
| F04 | Folder grants | Acceptance handshake | No route/method/state in FS | — | — | Grant is effective immediately, no invitation | — | — | — | Low | — | — | N/A unsupported |
| F05 | Private committee folder | Direct arbitrary cross-committee folder share | FolderAccess.php::canGrant:146–150 | — | — | Grantable only Council Shared root; document policy independent | — | — | — | High | — | — | N/A unsupported; do not broaden permission |

## Committee requests

| Event ID | Module | Trigger | Source | Actor | Recipient | Authorization | Email subject | Content | CTA | Priority | Delivery | Deduplication | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| C01 | Committee request | Internal draft created/edited | CR create; updateDraft:73–95 | Registered creator | None by default | Draft creation is not submission; creator-only edit | — | — | — | Low | — | S / no new intent | N/A email default; draft_updated activity exists |
| C02 | Committee request | PH submits draft → committee_review | CR submitForReview | Eligible PH | **Selected active Member reviewer**; creator confirmation optional, X | O; V+R, distinct requester/submitter/reviewer | Committee request review assigned | Minimal content | CREQ | High | Q/O | K ACTION_PROJECT_HEAD_SUBMITTED | Existing DB; missing email |
| C03 | Committee request | Legacy/admin-created submitted record claimed → review | CR claimReview | Eligible configured PH | Creator if registered and still authorized, X | O; legacy stage only; no external requester email | Request review started | Minimal content | CREQ | Medium | Q/O | K | Existing DB; missing member email; historical imported rows not linked automatically |
| C04 | Committee request | Review complete → approval | CR completeReview | Assigned eligible reviewer | **Named approval_assignee_id FO**, optional creator confirmation, X | O; V+R, active approval_assignment_id + separation | Committee request approval assigned | Minimal content, awaiting approval | CREQ | High | Q/O | K ACTION_REVIEW_COMPLETED | Existing DB; missing email |
| C05 | Committee request | FO approves | CR recordFinalDecision | Named eligible FO | Registered creator; reviewer if still participating; X | O; V; no whole committee | Committee request approved | Minimal content, approved not completed | CREQ | High | Q/O | K decision activity | Existing DB; existing legacy requester mail via CR:809, registered-user email missing |
| C06 | Committee request | FO declines (not status rejected) | CR recordFinalDecision | Named eligible FO | Registered creator; reviewer if still participating; X | O; V; notes/financial details remain portal-only | Committee request decision recorded | Minimal content, declined | CREQ | High | Q/O | K | Existing DB + legacy requester mail; safe member email missing |
| C07 | Committee request | Clarification requested during review/approval | CR addComment | Policy-authorized creator/reviewer/FO/Adviser | Assigned reviewer for returned review; creator; X | O; V+R; in approval clears FO assignment; do not keep stale FO action mail | Committee request clarification needed | Minimal content; no clarification text | CREQ | High | Q/O | K ACTION_CLARIFICATION_REQUESTED | Existing DB; missing email; no revision_required state |
| C08 | Committee request | Non-transition comment | CR addComment | Authorized participant | Other named current participants only; X | O; V; no all-viewers audience | Committee request comment added | Minimal content, no comment body | CREQ | Low | Q/O | K, quota/coalescing policy | Existing DB; missing email |
| C09 | Committee request | Reviewer reassigned/unassigned | CR assign | Adviser for new Member-review stage; existing policy for legacy stages | New selected reviewer; creator optional; old reviewer only if still independently authorized | O; V+R, stage eligibility, X; no-op no mail, no fallback broadcast | Committee request assignment updated | Minimal content | CREQ | High | Q/O | K ACTION_ASSIGNED | Existing DB includes old/new IDs; safe mail proposed |
| C10 | Committee request | Named FO reassigned | CR reassignApprovalAuthority | Adviser with reason | New eligible FO; old FO only if independently authorized | O; V+R; active configured assignment; X | Committee request approval assignment updated | Minimal content, no reason | CREQ | High | Q/O | K ACTION_APPROVAL_REASSIGNED | Existing DB; missing email |
| C11 | Committee request | Emergency decision override | CR emergencyOverride | Adviser, confirmation/reason | Registered creator/current reviewer; X; oversight recipient only by explicit approval | O; V; do not email imported requester | Committee request decision updated | Minimal content, current decision | CREQ | High | Q/O | K ACTION_APPROVAL_OVERRIDE | Existing DB + legacy requester mail; safe member email proposed |
| C12 | Committee request | Deadline changed/cleared | CR updateDeadline | Authorized workflow manager | Current named responsible reviewer/FO plus creator as approved; X | O; V+R; no-op no mail | Committee request deadline updated | Minimal content, deadline PHT | CREQ | Medium | Q/O | K ACTION_DEADLINE_UPDATED | Existing DB creator/reviewer only; expanded named FO audience needs review |
| C13 | Committee request | Pending request cancelled | CR cancel | Creator/Adviser | Current assigned reviewer/FO who remain authorized; X | O; V; cancellation not deletion | Committee request cancelled | Minimal content | CREQ | Medium | Q/O | K status activity | Missing notification/email |
| C14 | Committee request | Approved incomplete work completed | CR complete | Authorized committee member/workflow manager | Registered creator and named responsible participant(s); X | O; V; status stays approved, completed_at changes | Committee request completed | Minimal content, completion time | CREQ | Medium | Q/O | K ACTION_COMPLETED | Existing DB; missing email |
| C15 | Committee request | CADS Secretariat remarks / optional fulfillment association | CR updateSecretariatRemarks; linkDocumentFulfillment:98 | Existing authorized actor | None by default | No workflow state change; linked request requires separate visibility | — | — | — | Low | — | — | N/A email default; activity exists |
| C16 | Committee request | Permanent deletion / restore | CommitteeRequestPolicy.php:173–183; no delete route | — | — | forceDelete/restore denied; cancellation is only removal path | — | — | — | High | — | — | N/A unsupported |

## Explicit exclusions and separate existing mail

| Event ID | Module | Trigger | Source | Actor | Recipient | Authorization | Email subject | Content | CTA | Priority | Delivery | Deduplication | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| X01 | Legacy guest | Import/review/status/corrections/tracking/receipt/delivery/revoke/expiry | GuestImports, GuestRequests, GuestDeliveries, SendGuest* jobs; routes/web.php:40–53, api.php:7 | Legacy actors/import | **None in Phase 8.11** | No guest support in new requirement; retirement needs separate approval | — | — | — | High | — | Preserve existing history, do not dispatch new email | N/A proposed scope; existing active legacy sends conflict with requirement |
| X02 | Imported committee record | Decision to stored requester_email | CR notifyRequesterOfDecision:809–824 | FO/Adviser decision | Currently stored arbitrary requester_email, not an authenticated User | Existing legacy path, exclude from member integration; no auto account match | Existing: UIM request update + reference | Existing status/reference and declined note | Existing template has no authenticated CTA | High | Existing queue afterCommit | No internal delivery idempotency found | Existing mail; obsolete/dependent path needs retirement decision |
| X03 | Public contact | Public message to contactable council directory entry | ContactController.php:13–35; ContactMessage.php:29–44; routes/web.php:61 | Public visitor | CouncilContact, not necessarily User | Existing contactable check and throttle; public feature disposition requires owner decision | Existing public sender subject | Existing sender name/email/body; not a workflow notification | No operational CTA | Medium | Existing default queue | No durable dedupe found; preserve no-replay UI | Existing mail; separate from operational/guest-request notifications |

## Audience decisions still open

Document requests/offers and committee-subject folder grants have **no named email
responsible account in current models**. Until the owner approves a resolver (e.g.
configured accountable officer intersected with existing policy), R01/R02/F01 and
related reminders stay disabled. Selecting PH/FO solely because of role would invent
document-request responsibilities; granting a document/folder never grants a new role.

The matrix does not authorize new transitions, backfills, mass sends or automatic
history-to-account matching. Operational loss notices are intentionally generic and
require explicit approval of the account-level exception; otherwise suppress them.
Mandatory account-security alerts have their own affected-account/address binding,
not resource view checks that would incorrectly suppress all access-loss warnings.
