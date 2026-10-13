# UIM Workspace — Short Permissions Audit

Date: 2026-10-13. Scope: current working tree (including uncommitted edits).
Method (time-boxed): `routes/web.php`, middleware aliases, policies, layout nav,
test names. Not every controller was traced; anything not confirmed fast is
marked **unverified**. Fictional names only; no real people or secrets.

## Roles found

| Role | How it arises | Login | Lands after login |
| --- | --- | --- | --- |
| Guest / public | Signed out | — | `/` landing; single `/login` page (password) or Google button |
| Unassigned member | `role=member`, no effective committee keys (includes Google sign-ups) | Password or Google (`/auth/google/*`) | `member.dashboard` ("waiting for assignment") |
| Committee member | `role=member`, ≥1 active assignment; multi-committee users get a committee selector | Password or Google | `member.dashboard` (active-committee workspace) |
| Administrator (global) | `role=admin` + `admin_role=adviser`, or legacy `admin_role=null` | Same single login / Google | `admin.dashboard` |
| Executive admin (scoped) | `role=admin` + `admin_role=executive` | Same | `admin.dashboard`, but most admin routes deny |
| Submission authorities (project head, facilitating officer, CADS secretariat) | Per-submission config | Same | Queues filtered by authority — **deferred variant in mockups** |

## Entry points and gates

- One sign-in page for everyone; old `/member/login`, `/admin/login` redirect to
  `/login`. Google OAuth links or creates member accounts (wrong-domain,
  unverified, and unknown-user cases rejected; linking never escalates role —
  `tests/Feature/GoogleAuthTest.php`, names inspected, not run).
- Member routes: `auth` + `role:member` + `active.session`. Admin routes: `auth` +
  `role:admin` + `active.session`. Wrong role = 403; replaced session = login.
- Committee-submission routes use `auth` + `active.session` with policy checks
  instead of `role:member`, so admins can reach them in scoped ways.

## Navigation actually rendered (in order)

- Member shell: Dashboard, Documents, Requests (pending badge), Submissions;
  Profile, View public site; notification bell; Sign out. Items render
  unconditionally — **visible nav does not prove permission** (unassigned users
  see Submissions; policy denies).
- Admin shell: Workspace (Dashboard, Analytics, Documents, Requests,
  Submissions); Publishing (Site content, Committees); People (Members,
  Administrator access); Workflow authorities (adviser only). Account menu has
  **View published site + Sign out only — no Profile, no bell**.

## Core screens per preview role

- Unassigned member: waiting-for-assignment dashboard (upload disabled);
  Documents/Requests render empty states (no visibility, no create/decide);
  Profile fully available (name/email, photo JPG–PNG–WebP ≤4 MB, password form
  if password set, otherwise "Signed in with Google" notice).
- Committee member: dashboard with committee data; Documents = own active
  committee docs + active incoming shares (search, filters, detail + activity);
  Requests with Incoming / Outgoing / Offers tabs; Submissions (separate
  workflow, deferred in preview); Profile as above.
- Administrator (global): dashboard + analytics; global Documents (upload for any
  committee, edit/delete, restricted toggle, send/extend/revoke shares);
  All requests (decide/cancel pending, **no request-creation route**); Members
  (modal add/edit, committee assignment, delete, unassigned filter);
  committee-request Submissions queue; site content/committees publishing.

## Key restrictions (policy / test that enforces each)

- Unassigned members: no document access, upload, request, offer, or decision
  (`DocumentPolicy`, `DocumentRequestPolicy`; `DocumentsTest:
  test_member_with_no_committee_has_no_document_access`).
- Members cannot upload outside their active committee by tampering
  (`DocumentsTest: test_member_cannot_upload_into_another_committee_by_tampering`).
  Document destination comes from session/assignment, never form input.
- Only the uploader can edit/delete, and only while the doc stays visible;
  update changes title/description, not file replacement (`DocumentPolicy`).
- Offers: nonrestricted docs owned by the active committee only; received/shared
  docs cannot be re-offered, edited, or deleted (`RequestsTest:
  test_offer_accept_shares_and_decline_does_not`,
  `test_restricted_documents_need_admin_send`).
- Decisions: any member of the *target* committee, pending only, never the
  creator; approval needs ≥1 eligible nonrestricted doc owned by that committee
  and grants committee-level access, default 7-day expiry
  (`test_request_approve_grants_scoped_seven_day_access`,
  `test_only_target_committee_or_admin_can_decide`).
- Creator cancels own pending request/offer only. Inaccessible lookups return
  **404**, role mismatch returns **403**.
- Executive admins: Documents index/upload, request decisions, and member
  management **denied**; per-user active direct shares downloadable
  (`AdministratorSafeguardsTest: test_executive_is_denied_super_admin_*`).
- Admin request decisions require pending state; restricted docs are never
  granted through request approval — only Admin Send.

## Role × capability matrix (preview roles)

| Capability | Guest | Unassigned | Committee member | Admin (global) |
| --- | ---: | ---: | ---: | ---: |
| View landing / contact | ✓ | ✓ | ✓ | ✓ |
| Dashboard | — | Waiting banner | Committee workspace | Global + analytics |
| See documents | — | — | Own committee + active shares | All |
| Upload document | — | — | Active committee only | Any committee |
| Edit / delete | — | — | Own uploads only | Any (global) |
| Download | — | — | Visible + unexpired only | Any visible |
| Offer a document | — | — | Owned nonrestricted only | — (uses Send) |
| Request another committee | — | — | ✓ (recipient picks docs) | — (no create route) |
| Approve / decline incoming | — | — | Target-committee member, pending, non-creator | Pending only, global |
| Accept / decline offer | — | — | Same rule as approve | Pending only |
| Cancel own pending | — | — | ✓ (creator) | Cancel any pending |
| Send / extend / revoke share | — | — | — | ✓ |
| Restricted toggle | — | — | — | ✓ |
| Manage members | — | — | — | ✓ (add/edit modal, delete) |
| Profile page | — | ✓ | ✓ | — (no route) |
| Notifications bell | — | ✓ | ✓ | — (not in layout) |

## Gaps / inconsistencies found

1. Executives render admin nav links (Documents, Requests, Members) whose
   destinations deny them — nav ≠ capability; mockups hide these per role and
   note the mismatch.
2. Some policy/controller comments say "admins" loosely; executable checks allow
   only adviser/legacy scope bypass — the code's behavior is followed.
3. Unassigned members see Submissions nav but policy denies listing/creating.
4. "Requests" (document access) vs "Submissions" (committee workflow) are
   separate screens/models — easy to conflate; previews keep the names apart.
5. Executive dashboard/analytics scope is **unverified** (controllers call global
   metrics, then clear some collections) — executives deferred to README list.

## Deferred (see README "Planned" list)

Officer/executive variants, Submissions workflow, publishing (site content,
committees, preview/publish), analytics depth, administrator-access and
workflow-authority screens. Nothing deferred is marked as unbuilt in the app —
all are **built but out of preview scope**, labelled "Planned (in preview)".
