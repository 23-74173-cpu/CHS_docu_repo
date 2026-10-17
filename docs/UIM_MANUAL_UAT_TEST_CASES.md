# CHS SC · UIM — Manual UAT Test Cases

> **Purpose:** Client-side acceptance checklist for the current CHS SC · UIM implementation. These cases are derived from the current routes, middleware, policies, controllers, workflow services, views, migrations, automated tests, and project QA documentation.
>
> **Important:** Use an authorized staging/UAT environment and fictional accounts/data. Do not run destructive tests on production or normal `chs_uim`. Do not use real guest requests or real private documents. If an integration, account, or permission is unavailable, record **Blocked** rather than inventing a result.

## 1. Purpose and instructions

- Execute each case using the exact account/role named. For separation-of-duties checks, use distinct test users.
- For every case, the **How To Test** column gives the route and UI action. Record evidence and response in **Actual Result**; mark **Pass / Fail** and add notes.
- Test direct URLs and direct state-changing actions where specified. Sidebar visibility is not authorization.
- The supported top-level roles are `member` and `admin`. Project Head, Facilitating Officer, and Secretariat are committee-member assignments/positions, not separate top-level roles.
- Admin subtypes are Adviser (`admin_role=adviser`), Executive (`admin_role=executive` and a supported position), and Legacy Admin (`admin_role=null`, retained as a transitional state). The current helper grants Legacy Admin the sensitive-admin bypass; test this only if such a staging account exists.
- A member’s active known `user_committee_assignments` determine membership; legacy committee fields are a fallback. Unknown/inactive committee membership fails closed.
- Manual live OAuth, SMTP delivery, real worker processing, external signed URL host behavior, and backup restore require authorized staging services; record unavailable items as Blocked.

**Required case table columns:** Leave **Actual Result**, **Pass / Fail**, and **Notes** blank for the client.

## 2. Test environment prerequisites

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| ENV-001 | Tester / all | Staging identity | Owner supplies authorized staging base URL and release identity | Confirm target and tested revision | Visit the supplied URL and obtain the deployed commit/build SHA from the staging operator. Do not infer it from this repository’s dirty checkout. | Explicit staging host; release identity recorded before UAT begins. |  |  |  |
| ENV-002 | Tester / all | Account inventory | Owner provides fictional account list | Verify accounts and role assignments | Ask the authorized Adviser/operator to confirm each account’s role, active committee assignments, position, and configured workflow authority. Never record passwords here. | Accounts exist for each available role; reviewer and approver are different people for the test committee. |  |  |  |
| ENV-003 | Tester / all | Staging services | Sandbox mailbox, worker/runtime, and test restore target provided as needed | Confirm external test facilities | Ask operator for approved OAuth test identity, sandbox recipient, worker status, FrankenPHP endpoint, and isolated recovery DB target. | Only test identities and sandbox recipients are used; missing services are marked Blocked. |  |  |  |
| ENV-004 | Tester / all | Test data safety | Fictional data is loaded; no destructive test requested | Confirm data boundary | Verify staging label and ask the operator to confirm environment/database identity. Avoid commands that migrate/reset/seed databases. | No production data is used or modified by manual UAT. |  |  |  |

## 3. Test-account / role checklist

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| ROLE-001 | Guest | Account type | Signed out browser | Verify guest state | Open `/login` without signing in. | Guest has no authenticated member/admin permissions. |  |  |  |
| ROLE-002 | Unassigned member | Account type | `role=member`, no active known committee assignment | Verify unassigned behavior | Sign in; open `/member/dashboard`, `/member/documents`, `/member/committee-requests`, and `/member/committee-requests/cads/create`. | Member shell/general page may render; committee-specific requests/creation fail closed; no committee files become visible. |  |  |  |
| ROLE-003 | Committee member | Account type | Member with one active operational committee assignment | Verify committee identity | Sign in; open Profile and dashboard; note committee and position. | Access follows active assignment and current context, not user-supplied committee text. |  |  |  |
| ROLE-004 | Multi-committee member | Account type | Member with 2+ active known assignments | Verify committee switcher | Open dashboard and change the topbar committee selector between assigned committees. | Only active assigned committees appear; selected context is updated on server. |  |  |  |
| ROLE-005 | Project Head / Reviewer | Account type | Member assigned exact `Project Head` position and active review authority | Verify review eligibility | Open `/member/committee-requests`, choose an eligible pending request, inspect action controls. | Can start/complete review only when eligible, in correct stage, and not the creator. |  |  |  |
| ROLE-006 | Facilitating Officer / Approver | Account type | Member assigned exact `Facilitating Officer` position and active approval authority | Verify approval eligibility | Open an approval-stage request assigned to this account. | Can decide only when assigned/eligible, in approval stage, and not the request creator/reviewer. |  |  |  |
| ROLE-007 | Secretariat | Account type | Member with Secretariat/Secretary General assignment | Verify Secretariat-specific operations | Open CADS committee request details and inspect remarks/tracking controls. | Only specific policy-authorized Secretariat actions are present; this is not an admin role. |  |  |  |
| ROLE-008 | Executive Admin | Account type | `role=admin`, `admin_role=executive`, supported `admin_position` | Verify exact access | Open dashboard/analytics/committee-request oversight; try restricted admin routes directly. | Executive portal scope applies; Adviser-only sensitive routes remain denied. |  |  |  |
| ROLE-009 | Adviser / Super Admin | Account type | `role=admin`, `admin_role=adviser` | Verify sensitive administration | Visit CMS, members, committees, roster, administrators, authorities, documents, and request modules. | Sensitive-admin features authorized by policy are accessible; every write remains validated and audited. |  |  |  |
| ROLE-010 | Legacy Admin (if present) | Transitional role | `role=admin`, `admin_role=null`; owner confirms account is intentionally retained | Verify transitional policy | Visit sensitive admin routes with owner present; record exact outcomes. | Current model helper treats Legacy Admin as sensitive-admin bypass. Mark as transitional, not permanent. |  |  |  |

## 4. Guest / public tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| PUB-001 | Guest | Landing page | Public staging URL available | Load `/` | Check hero, committees, leadership, contact, footer, and published content. | Public page loads with published content; no draft/private member data leaks. |  |  |  |
| PUB-002 | Guest / Adviser | Published CMS content | Adviser has a harmless staging draft change | Compare public and preview | Adviser saves a draft at `/admin/content`; opens Preview; guest reloads `/`. Do not publish without explicit owner approval. | Preview is marked draft; public page remains published version until explicit Publish. |  |  |  |
| PUB-003 | Guest | Public navigation | Landing page loaded | Use Home, Committees, Leadership, Contact links | At desktop use `.nav-desktop`; on mobile open `#burger`, select each drawer link. | URL/hash is correct; target scrolls into view; mobile drawer closes. |  |  |  |
| PUB-004 | Guest | Keyboard/reduced motion | Browser keyboard and reduced-motion emulation available | Navigate public page without mouse | Tab/Shift+Tab/Enter/Space; open drawer and modal; press Escape; enable Reduce Motion. | Visible focus, logical tab order, drawer/modal close, reduced motion respected. |  |  |  |
| PUB-005 | Guest | Public form redirect | Published/configured committee URL exists | Open committee request CTA | From `#mainPanels`, click “Submit a committee request” for CFIM/CHEAR/CADS; confirm new-tab target. Optionally visit `/request/{committee}` in staging. | Link goes through the allowed committee redirect route; missing/invalid config shows unavailable page; no login prompt is fabricated for public form links. |  |  |  |
| PUB-006 | Guest | Invalid form slug | Public staging | Visit `/request/unknown` | Enter invalid slug manually. | Route rejects/404s and does not redirect to arbitrary URL. |  |  |  |
| PUB-007 | Guest | Contact modal open/close | Landing page loaded | Open Contact | Click “Contact the council” or a person Contact button; close using backdrop or “Done” when shown. | Modal opens, identifies recipient, and closes without stale overlay/scroll lock. |  |  |  |
| PUB-008 | Guest | Contact validation | Contact modal open | Submit missing/invalid values | Leave required fields blank or use invalid email; click “Send message”. | Native/server validation displays error; no success state or unintended send. |  |  |  |
| PUB-009 | Guest | Contact successful send | Approved sandbox mail recipient; correct staging queue/transport | Submit harmless message | Use fictional name/address and non-sensitive message; submit once; verify sandbox inbox only if approved. | Success UI matches server response; actual email receipt is recorded separately from UI success. |  |  |  |
| PUB-010 | Guest | Contact throttle | Approved test IP/window | Exceed allowed contact throttle gradually | Submit up to configured `throttle:5,10` limit, then one additional harmless request. | Rate-limited response is safe; no excessive messages sent. |  |  |  |
| PUB-011 | Guest | Guest request import | Signed synthetic webhook fixture and authorized test form available | Submit synthetic signed import / unsigned control | Follow staging webhook instructions; never use a real council form response. | Correct signature imports once and gives a reference; missing/wrong signature is denied; no duplicate row on replay. |  |  |  |
| PUB-012 | Guest | Guest receipt view | Approved synthetic guest request with a valid receipt invitation | Open signed receipt link | Open `/guest-receipt/{id}?token=...` using only supplied test capability. | Valid unexpired signature renders receipt prompt; GET does not fulfill/confirm receipt. |  |  |  |
| PUB-013 | Guest | Guest receipt confirmation | Guest confirms actual receipt of synthetic item | Click “Confirm receipt” once; then replay in an approved test | Submit signed receipt POST; reload/replay only synthetic token. | Explicit single-use POST records fulfillment once; replay/tampering/expiry denied. |  |  |  |
| PUB-014 | Guest | Guest download capability | Valid synthetic guest delivery grant | Download then test invalid cases | Open valid signed `/guest-delivery/{grant}` before expiry; test revoked/expired/limit-exhausted synthetic grants. | Valid limited grant streams authorized file; other cases denied; no public storage URL exposed; expired capability does not delete files/history. |  |  |  |
| PUB-015 | Guest | Invalid/tampered guest links | Synthetic capability available | Alter signature, token, or query; use expired link | Use a generated test token only. | Invalid capability returns safe 403/404; no request status change or private file disclosure. |  |  |  |

## 5. Authentication tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| AUTH-001 | Guest | Local login success | Valid staging member and admin accounts | Sign in | `/login` → enter test email/password → “Log in”. | Member routes to `/member/dashboard`; admin routes to `/admin/dashboard`. |  |  |  |
| AUTH-002 | Guest | Invalid login | Test account email known | Enter wrong password | Submit on `/login`. | Safe failure message; no credential or account-enumeration leak. |  |  |  |
| AUTH-003 | Guest | Login rate limit | Authorized staging test source | Trigger throttle carefully | More than configured `throttle:10,1` attempts with harmless bad credentials. | Additional request throttled; no account lockout beyond implemented policy. |  |  |  |
| AUTH-004 | Google test user | Google OAuth success | Authorized staging OAuth client and test Google account | Sign in through Google | Click “Continue with Google”; complete actual staging callback. | Allowed school-domain identity authenticates to the correct existing/provisioned account. |  |  |  |
| AUTH-005 | Google test user | Google domain rejection | Test identity in allowed and disallowed domains | Attempt both OAuth sign-ins | Use owner-approved test identities. | Disallowed domain rejected; OAuth profile cannot assign admin role or sensitive permissions. |  |  |  |
| AUTH-006 | Google test user | Unknown OAuth identity | Provisioning policy known to staging owner | Attempt sign-in with unprovisioned allowed-domain test identity | Observe callback outcome and authorized admin account list. | Behavior matches current GoogleController; no improper self-registration/admin escalation. |  |  |  |
| AUTH-007 | Signed-in member/admin | Logout | Authenticated session | Log out and use back/refresh | Use sidebar “Log out”, confirm dialog, then browser Back and protected URL. | Session ends; protected route redirects/rejects; prior private page is not served as valid authenticated state. |  |  |  |
| AUTH-008 | Same account / two browsers | Single active session | Two test browsers | Sign in A then B; retry protected page in A | Use only one test account. | Stale session is rejected/invalidated according to single-session middleware. |  |  |  |
| AUTH-009 | Guest | Protected URL | Signed out | Visit member/admin dashboards directly | Enter `/member/dashboard`, `/admin/dashboard`. | Guest redirected to `/login`; no protected content in response. |  |  |  |
| AUTH-010 | Member | Cross-role denial | Member signed in | Directly visit admin paths | Try `/admin/members`, `/admin/content`, `/admin/documents`. | Server-side 403/denial; sidebar absence alone is not accepted. |  |  |  |
| AUTH-011 | Guest | Retired login aliases | Signed out | Visit `/member/login` and `/admin/login` | Manually enter paths. | Both redirect to unified `/login`. |  |  |  |

## 6. Member portal tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| MEM-001 | Assigned member | Dashboard | Active known assignment | Open `/member/dashboard` | Inspect committee context, counts, documents, requests, activity. | Data scoped to current member/authorized committees; no cross-committee leakage. |  |  |  |
| MEM-002 | Multi-committee member | Context selector | Two or more active known assignments | Switch selector | Select each assigned committee and reload. | Only assigned keys selectable; context persists as implemented. |  |  |  |
| MEM-003 | Unassigned member | Fail-closed behavior | Member has no active known assignment | Open dashboard, documents, requests, committee requests and create route | Visit direct URLs; attempt committee request create. | General portal can render safely; committee workflow creation/index denied or empty as implemented; no unknown committee data. |  |  |  |
| MEM-004 | Committee member | Documents list | Test-owned and shared documents available | Open `/member/documents`; use Owned/Shared tabs, search, status filters | Inspect each tab and results. | Owned committee files and active shares only; revoked/expired share no longer shown. |  |  |  |
| MEM-005 | Member/uploader | Upload draft | Approved test PDF and invalid/oversize files | Click Upload document; submit valid; retry invalid formats/size | Use modal, title, description, and permitted file. | Valid upload stored privately as `draft`; rejected file yields validation feedback and does not become an accessible document. |  |  |  |
| MEM-006 | Member/uploader | Detail/edit/delete | Own test draft | Open Details; edit metadata; delete only a disposable staging test document | Use visible controls and confirmation dialogs. | Uploader/admin permission and status constraints enforced; delete affects only selected test document. |  |  |  |
| MEM-007 | Member | Download authorization | One accessible and one unshared foreign-committee document | Use visible download then try foreign URL | Copy routes only for synthetic document IDs. | Authorized stream succeeds; unauthorized/unknown file yields safe denial/404. |  |  |  |
| MEM-008 | Member | Access request | Assigned member and target committee test data | New request; enter purpose/target; submit and confirm | `/member/requests` → New request → complete fields → submit. | Pending request appears to requester and target committee only. |  |  |  |
| MEM-009 | Request creator | Cancel pending | Own request is pending | Open request details and cancel | Confirm cancel; retry after decision on separate test record. | Creator may cancel pending own request; cannot decide own request or cancel after terminal state. |  |  |  |
| MEM-010 | Receiving member | Decide request | Pending incoming request, target committee membership | Approve/decline with any required documents/note | Use Incoming tab and request detail controls. | Target committee member/admin permission applies; approved share only to selected permitted documents; creator cannot decide. |  |  |  |
| MEM-011 | Receiving member | Receipt acknowledgment | Approved request with delivered document list | Acknowledge receipt | Confirm only after reviewing all delivered files. | Correct receiving committee and active accessible files required; receipt status/history recorded. |  |  |  |
| MEM-012 | Member | Offer document | Own approved, non-restricted document | Offer to another committee; target accepts/declines | Use document Share/Offer controls and target Offers tab. | Member offer allowed only for eligible approved own-committee document; acceptance creates intended access only. |  |  |  |
| MEM-013 | Member | Notifications | Own unread test notification | Open bell and mark read/read-all | Use topbar notification dropdown. | Only own notices change; unread count updates. |  |  |  |
| MEM-014 | Member | Profile details/photo | Own test account and valid image | Update name/email; upload/remove photo | Profile forms; separately try invalid image. | Only own fields/photo change; validation and file limits hold. |  |  |  |
| MEM-015 | Local-password member | Password change | Local-password account | Change password | Profile → Security; enter current password and 12+ confirmed new passphrase. Also try under-12, compromised test value, wrong current password. | Strong accepted; prohibited values/wrong current rejected; existing hash is not changed on failure. |  |  |  |
| MEM-016 | Google-only member | Password behavior | Identity has no local password | Open Security/password controls | Attempt password update only if UI presents it. | No false local password is assumed; account remains able to use OAuth. |  |  |  |

## 7. Committee Member tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| CMT-001 | Committee member | Request queue | Active committee assignment | Open `/member/committee-requests` | Inspect cards, statuses, details and list filters. | Only visible created/committee-scoped requests appear. |  |  |  |
| CMT-002 | Assigned committee member | Create operational request | Known committee and configured reviewer/approver | Create request | “Start a request” → choose committee → fill required fields/consent → submit. | Request gets unique submission key/reference, starts in configured workflow, and records activity. |  |  |  |
| CMT-003 | Committee member | Duplicate submission | Test request just submitted | Use back/refresh or retry same synthetic submission | Avoid resubmitting real content. | Same submission is not duplicated; safe already-submitted feedback appears. |  |  |  |
| CMT-004 | Committee member | Comment/clarification | Visible request open for workflow | Add comment or clarification | Open “View details”; fill corresponding text field; submit. | Authorized comment/clarification activity appears; prohibited terminal-stage edits denied. |  |  |  |
| CMT-005 | Committee member | Attachment access | Synthetic request includes available/unavailable attachment | Open details; download available file; try other committee attachment ID | Use UI and known synthetic IDs only. | Only permitted attachment content streams; unavailable/foreign content denied safely. |  |  |  |

## 8. Project Head / Reviewer tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| REV-001 | Project Head reviewer | Claim review | Active Project Head assignment and review authority; request submitted; reviewer is not creator | Claim and start review | Queue → View details → “Claim and start review” → confirm. | Stage changes to review/in progress; reviewer is assigned; no approval occurs. |  |  |  |
| REV-002 | Assigned reviewer | Complete review | Request in review stage assigned to current reviewer; eligible approver configured | Forward for approval | Open details; select Final approver; enter handoff note; submit and confirm. | Moves to approval stage with selected Facilitating Officer; note/activity recorded, no final decision. |  |  |  |
| REV-003 | Project Head reviewer | Unauthorized attempt | Reviewer is not assigned, or is creator | Try claim/complete review by direct URL | Use synthetic request only. | Server-side denial; request stage/assignee/history unchanged. |  |  |  |

## 9. Facilitating Officer / Approver tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| APR-001 | Facilitating Officer | Approval-stage review | Request has completed Project Head review and is assigned to this eligible approver | Inspect review package | Open queue and request details. | Handoff note and relevant files/status visible; only assigned approval controls. |  |  |  |
| APR-002 | Assigned approver | Approve | Request in approval stage, approver not creator/reviewer | Record approval | Select Final decision=Approve; enter optional note; click Record final decision; confirm. | Status approved, decider/time/history recorded; notifications follow configured operation. |  |  |  |
| APR-003 | Assigned approver | Decline | Same as APR-002 with separate pending test request | Record decline | Select Decline and enter explanation. | Status declined and note/history recorded; no fulfillment grant is created. |  |  |  |
| APR-004 | Reviewer / creator / wrong committee officer | Separation of duties | Synthetic request with distinct creator, reviewer, approver | Attempt final decision directly | Submit only with staging synthetic request. | Denied if wrong role/stage/committee, if reviewer tries to approve, or creator tries self-approval; no state mutation. |  |  |  |
| APR-005 | Former authority | Revoked assignment | Test authority revoked by authorized Adviser | Try approval after revocation | Leave prior page open, then submit. | Current policy recheck denies stale authority. |  |  |  |

## 10. Secretariat tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| SEC-001 | CADS Secretariat | CADS queue visibility | Member assigned CADS and Secretariat/Secretary General position | Open committee requests/guest requests as applicable | Inspect allowed CADS items. | CADS scope only; no general admin bypass. |  |  |  |
| SEC-002 | CADS Secretariat | Secretarial remarks | Visible CADS committee request | Update remarks | Open request details → Secretariat-only remarks → save. | Remarks persist with audit activity and are limited to CADS/authorized viewers. |  |  |  |
| SEC-003 | Non-Secretariat member | Remarks denial | Same synthetic CADS request | Try remarks URL as non-secretariat member | Direct PUT with harmless text in staging. | Denied; remarks unchanged. |  |  |  |
| SEC-004 | Secretariat | Admin-route denial | Secretariat remains `role=member` | Directly open `/admin/members`, `/admin/content`, `/admin/documents`. | Enter URL manually. | Cross-role access denied. |  |  |  |

## 11. Executive Admin tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| EXE-001 | Executive Admin | Dashboard/analytics | Valid executive subtype and position | Open `/admin/dashboard` and `/admin/analytics` | Inspect own/authorized summaries. | Authorized oversight metadata only. |  |  |  |
| EXE-002 | Executive Admin | Committee request oversight | Request is assigned/visible under executive visibility policy | Open `/admin/committee-requests` | Inspect identity/privacy and visible actions. | Only permitted metadata/assigned items; no unauthorized guest identity/details or committee binaries. |  |  |  |
| EXE-003 | Executive Admin | Adviser-only route denial | Executive account | Direct GET `/admin/members`, `/admin/content`, `/admin/documents`, `/admin/committees`, `/admin/administrators`, `/admin/committee-workflow-authorities`; try harmless invalid writes if approved. | Address bar and safe invalid forms. | Denied by server policy (normally 403); no data changes. |  |  |  |
| EXE-004 | Executive Admin | Document binary isolation | No direct executive share for test file | Open known synthetic download route | Test member/admin download URL. | Oversight does not grant private document binary access; denied unless explicitly shared directly and policy permits. |  |  |  |

## 12. Adviser / Super Admin tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| ADV-001 | Adviser | CMS draft | Adviser and harmless staging text | Save draft | `/admin/content` → edit a field → Save draft. | Draft saved; public remains unchanged until Publish. |  |  |  |
| ADV-002 | Adviser / Guest | CMS preview/publish | Approved test text and owner approval | Preview, then publish only if approved | Preview button; check Draft preview banner; publish with explicit staging approval. | Preview is clearly draft; publication is explicit and reflected on public page. |  |  |  |
| ADV-003 | Adviser | Create/edit member | Fictional member details and strong password | Add a member and assign committee positions; edit the test account | `/admin/members` → Add member → fill name/email/password/confirmation → choose assignments/positions → submit confirmation. | Account is member, active assignments saved, password policy enforced, no unintended admin role. |  |  |  |
| ADV-004 | Adviser | Member form validation | Test email/committee data available | Try duplicate email, unknown committee, underlength/compromised password, invalid image | Repeat with non-sensitive synthetic values. | Errors shown; invalid account/change not persisted. |  |  |  |
| ADV-005 | Adviser | Committee metadata | Staging draft metadata | Edit committee page | `/admin/committees` → select committee → change harmless draft field → save. | Only authorized committee metadata changes; roles are not implicitly granted. |  |  |  |
| ADV-006 | Adviser | Council roster | Synthetic roster identity | Add/update roster row | `/admin/council-roster` → enter fictional name/email/committee → save. | Roster update validates and does not create or elevate a login account. |  |  |  |
| ADV-007 | Adviser | Administrator scopes | Separate test executive account | Change one executive scope/position | `/admin/administrators`; select the test account and permitted position. | Exactly one valid executive scope; sessions are revoked after scope changes as implemented; audit event recorded. |  |  |  |
| ADV-008 | Adviser | Workflow authorities | Active eligible Project Head and Facilitating Officer test members | Configure/revoke authorities | `/admin/committee-workflow-authorities`; select eligible users, keep separation of duties, save. | Only active eligible members can be assigned; review and approval stages remain distinct. |  |  |  |
| ADV-009 | Adviser | Document administration | Synthetic document | Upload, inspect, approve/reject/return, share/revoke/extend/delete as appropriate | `/admin/documents` and Details/Sharing tabs. | Server state machine and confirmations enforced; share only after `approved`; private streaming remains policy-checked. |  |  |  |
| ADV-010 | Adviser | Analytics | Known synthetic records and range | Open `/admin/analytics`; filter range/committee | Compare a known test record’s inclusion. | Metrics load and filter correctly; no 500. |  |  |  |
| ADV-011 | Adviser | Recovery/override | Synthetic stalled request/document and reason | Use explicit recover/override if displayed | Enter reason, select required outcome, confirm. | Adviser-only exceptional action is recorded; no history is erased or workflow silently bypassed. |  |  |  |

## 13. Legacy Admin tests (transitional)

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| LEG-001 | Legacy Admin (`admin_role=null`) | Transitional authorization | Account exists and is intentionally retained | Visit sensitive admin routes | Confirm identity/subtype with owner first; test only staging account. | Current helper grants Legacy Admin sensitive-admin bypass similar to Adviser; record actual transitions as legacy behavior. |  |  |  |
| LEG-002 | Adviser / owner | Legacy transition | Legacy account present | Confirm transition/retirement plan | Do not demote/delete as part of this UAT without approved separate procedure. | Legacy-null state is explicitly treated as transitional; P3 retirement is outside this checklist. |  |  |  |

## 14. Cross-role / RBAC negative tests

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| RBAC-001 | Member | Admin URLs | Member signed in | Directly open `/admin/dashboard`, `/admin/members`, `/admin/content`, `/admin/documents` | Enter routes manually. | 403/denial; no protected admin data. |  |  |  |
| RBAC-002 | Executive Admin | Sensitive admin URLs | Executive signed in | Directly open Adviser-only member/CMS/document/authority pages | Enter each path; harmless invalid write only if necessary. | Server denies regardless of visible UI. |  |  |  |
| RBAC-003 | Unassigned member | Committee workflow | No active known assignment | Directly open committee request list/create for CFIM/CHEAR/CADS | Test each route. | Committee workflow denies/empty fail-closed response; no request can be created. |  |  |  |
| RBAC-004 | Committee A member | Cross-committee document | Test document owned by Committee B and not shared | Open Details/download URL using synthetic ID | Use one ID supplied by Adviser. | No unauthorized details or bytes; safe 403/404. |  |  |  |
| RBAC-005 | Previously shared member | Revoked/expired share | Share created, then revoked/expired by authorized test admin | Retry access URL after revocation/expiry | Do not use real documents. | Access stops; file/history are retained. |  |  |  |
| RBAC-006 | Project Head reviewer | Approval-only endpoint | Request in approval stage | Directly POST final decision as reviewer | Use synthetic request. | Denied unless independently assigned eligible approver; state unchanged. |  |  |  |
| RBAC-007 | Request creator | Self-decision | Creator also has eligible role in test setup | Try approve own committee request | Use synthetic request. | Creator cannot decide own item even if committee roles overlap. |  |  |  |
| RBAC-008 | Wrong-committee approver | Committee isolation | Request for a different committee | Directly submit decision | Use synthetic request ID only. | Denied and no workflow change. |  |  |  |
| RBAC-009 | Any signed-in user | Invalid IDs | Test account signed in | Try nonexistent document/request/attachment IDs | Use one invalid ID; avoid enumeration. | Safe 404/403 with no stack trace/data leak. |  |  |  |
| RBAC-010 | Revoked member/authority | Revoked permission | Authority/assignment revoked by authorized Adviser | Keep page open and submit action afterward | Reuse test-only tab. | Server rechecks permission and denies stale access. |  |  |  |
| RBAC-011 | Any member | Duplicate submission | Synthetic form with stable submission key | Double-click submit or replay browser POST safely | Avoid multiple real messages. | No unintended duplicate action; safe duplicate feedback. |  |  |  |
| RBAC-012 | Any user | CSRF | Staging test session | Submit one harmless state change without token from approved test client | Do not attempt on production. | CSRF rejected; state unchanged. |  |  |  |
| RBAC-013 | Any signed-in user | Back/refresh after workflow/logout | After logout or state transition | Press Back then refresh protected page | Use separate test account. | Authorization/session enforced on fresh request; stale content does not grant actions. |  |  |  |

## 15. End-to-end workflow scenarios

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| E2E-001 | Uploader → Project Head → Facilitating Officer | Document review | Three eligible distinct staging accounts and a test PDF | Complete document state machine | Member uploads draft; Submit for review; Project Head forwards or returns; Approver approves, returns to Project Head, rejects, or sends for revision using supported controls. | Supported states are `draft → pending_review → pending_approval → approved`, with `revision_required` and `rejected` branches. Status/audit history and permissions match each transition. |  |  |  |
| E2E-002 | Adviser / Committee members | Share/revoke access | Approved non-restricted test document and recipient committee | Share then revoke | Adviser shares to committee; recipient downloads; Adviser revokes/expires share; recipient retries. | Only approved files share; access exists while active and ends after revoke/expiry; download remains protected. |  |  |  |
| E2E-003 | Requester → Project Head → Facilitating Officer | Operational committee request | Configured separate authorities | Create, review, approve/decline | Submit request; reviewer claims/completes; selected approver records decision. | Stage progression, assignee, notes, decision, notifications/activity are correct; no self-approval. |  |  |  |
| E2E-004 | Guest → committee reviewer/approver → guest | Guest request | Synthetic imported guest request and approved test capability | Review, decide, deliver/tracking, receipt | Use `/member/guest-requests`; if approved, queue eligible delivery or assign CADS tracking; invite receipt; guest confirms with signed POST. | Identity-free executive view and committee scoping hold; receipt is separate single-use POST; expiry does not delete files. |  |  |  |
| E2E-005 | Requesting committee → receiving committee | Document access request/offer | Approved files and correct active committee context | Request/offer, decide, deliver, acknowledge | Use `/member/requests`; receiving committee decides; use preparation/receipt controls where applicable. | Access request/offer remains distinct from operational committee request; prepared documents follow approval; acknowledgement requires active files and receiving context. |  |  |  |
| E2E-006 | Adviser / guest | CMS publish | Harmless approved staging content | Draft, preview, publish | Save draft, preview, publish with owner approval, reload public page. | Public page changes only after publish; draft preview is clearly labeled. |  |  |  |
| E2E-007 | Guest / sandbox mailbox | Contact mail | Approved staging SMTP sandbox and worker | Send one representative message | Use fictional sender/recipient and approved test transport; verify rendered UI and sandbox message headers. | Correct recipients/From/Reply-To/link; UI errors match server; receipt only reported if inbox confirms. |  |  |  |

## 16. Responsive / UI / accessibility manual checks

| Test Case ID | User / Role | Module / Feature | Preconditions | Action / Test | How To Test | Expected Result | Actual Result | Pass / Fail | Notes |
|---|---|---|---|---|---|---|---|---|---|
| UI-001 | Guest | Responsive landing | Staging page | Inspect at 320, 390, 768, 1280, 1440 | Check navigation, hero, panels, contact, footer, overflow. | No horizontal overflow; mobile drawer closes; `#mainPanels` link brings first committee content into viewport below sticky header. |  |  |  |
| UI-002 | Member | Responsive portal | Member account | Inspect dashboard/documents/requests/profile at phone/tablet/desktop | Use menu, tabs, filters, cards and tables. | No clipped controls/overlap; readable layout. |  |  |  |
| UI-003 | Adviser | Responsive admin | Adviser account | Inspect CMS/members/documents/administrators at same widths | Open tabs, filters, modals and confirmation controls. | Actions remain reachable, tab state and forms usable. |  |  |  |
| UI-004 | Any role | Keyboard/focus | Browser keyboard available | Tab/Shift+Tab/Enter/Space/Escape across public/login/portal | Check skip link, drawer, dialog, confirmation and focus restoration. | Visible focus, logical order, dialog trap, Escape behavior, restored focus. |  |  |  |
| UI-005 | Any role | Empty/loading/error states | Staging empty state or approved test route | Inspect skeleton/loading, empty lists, 403/404/419/429 and safe 500 test page if enabled | Use only permitted synthetic routes. | Clear actionable state; no secrets/stack traces; errors carry safe reference as implemented. |  |  |  |
| UI-006 | Any role | Confirmation/form behavior | Harmless state-changing staging form | Submit once; cancel once; retry correctly | Verify validation, confirm dialog, cancel preservation and single submission. | No accidental change on cancel; confirmation labels correct; no duplicate actions. |  |  |  |
| UI-007 | Any role | Reduced motion | Browser supports reduced motion | Enable “Reduce motion” then navigate/open modal | Inspect animation and scrolling. | Motion reduced while content and controls remain usable. |  |  |  |
| UI-008 | Any role | Broken image | Staging test page | Block one non-sensitive image request using devtools | Reload page. | Accessible fallback; no broken icon; appropriate alt; no JS/CSP error. |  |  |  |
| UI-009 | Any role | CSP/assets | Staging production build | Visit public/login/member/admin/form/modal flows; inspect console/network and CSP response | Use browser devtools. | Enforcing CSP, request nonces, no app CSP violations or blocked legitimate resources/runtime errors. |  |  |  |

## 17. Final acceptance summary

### Results

| Area | Total Cases | Passed | Failed | Blocked | Remarks |
|---|---:|---:|---:|---:|---|
| Guest/Public |  |  |  |  |  |
| Authentication |  |  |  |  |  |
| Member Portal |  |  |  |  |  |
| Committee Member |  |  |  |  |  |
| Project Head / Reviewer |  |  |  |  |  |
| Facilitating Officer / Approver |  |  |  |  |  |
| Secretariat |  |  |  |  |  |
| Executive Admin |  |  |  |  |  |
| Adviser / Super Admin |  |  |  |  |  |
| Legacy Admin |  |  |  |  |  |
| Cross-role / RBAC |  |  |  |  |  |
| End-to-end workflows |  |  |  |  |  |
| Responsive/UI/accessibility |  |  |  |  |  |
| Integrations / staging operations |  |  |  |  |  |
| **Total** |  |  |  |  |  |

- **Overall Manual UAT Result:** `PASS / CONDITIONAL PASS / FAIL`
- **Critical Issues Found:**
- **Major Issues Found:**
- **Minor Issues Found:**
- **Client Acceptance Notes:**
- **Tested Revision:**
- **Test Date:**
- **Tester:**
