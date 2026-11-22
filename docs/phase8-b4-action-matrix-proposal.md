# Phase 8 B4 — action matrix and recovery policy proposal

## Latest — approved Batch C operation source integrations implemented

6 November 2026. [Current results](phase8-b4-implementation-results.md) supersede the
partial overlay: A1/P1/P2/R1/G5/I2/M1 join prior paths (22 existing routes). Media has
staged/post-commit handling and causal effect outcomes; allowlisted early policy/
validation admissions omit targets. **A5 provisioning and new direct-admin document
share creation still require explicit matrix extension decisions**. CMS, remapping,
recovery and landing stay excluded. No S/C/N/G policy change. Independent review,
database/HTTP/portal/operational reconciliation and owner acceptance remain pending.

## Previous implementation overlay

## 6 November implementation overlay — partial coverage, no new policy

The owner authorized Batch B/C development. [Current results](phase8-b4-implementation-results.md)
record reusable verification and source integration for A2/A3/I1 (member saves without
media), F1/F2/D1 and G1/G2/G3/G4/G6. These existing handlers now verify fresh actor proof
and require ledger success writes; there is no live security acceptance. A1/P1/P2/R1/
G5/I2/M1 work remains; mixed member-media saves refuse pending external-effect handling.
Initial policy denials lack complete admission audit coverage. A5/new direct-share
provisioning, CMS, roster identity remapping and recovery are not broadened. Historical
policy decisions below remain scope authority, not a claim every row is implemented.

5 November 2026. **Stage 1 only — awaiting explicit approval.**

**Subsequent Batch A source authorization:** the final architecture's exact 13-file
ledger foundation is now implemented. No matrix route is step-up protected by that
work, and no audit-read endpoint exists. Migration execution/DB grants/tests, B–D
and privacy/retention remain separate gates. See [current B4 results](phase8-b4-implementation-results.md).
This supersedes foundation-pending wording only; approved S/C/N/G decisions and
additional provisioning/direct-share confirmation boundaries remain unchanged.

## Decision overlay — user approvals for Stage 2 planning

The original Stage 1 wording below is preserved as history; its outstanding-policy
requests are superseded **only** as follows. Approval is not implemented protection.

- **Approved core:** A1–A2, F1–F2, D1, G1–G2, G4 and G6.
- **Approved actual privilege/access deltas:** assignment activation/increases/
  reductions/expiry, G3/G5, administrator scope and workflow authorities (P1/P2).
  R1 is protected for existing active→inactive; identity remapping remains deferred.
- **Approved identity/profile-media:** I1/I2/M1, preserving current self-password rules.
- **Deferred:** CMS M2/C1/C2; no public landing changes; comprehensive deletion
  coverage is not achieved by this batch.
- **Approved exclusions:** listed N operations and ordinary workflow confirmations/
  authorization remain unchanged.
- **Approved Google-only fail-closed:** preserve normal sign-in/N operations; no
  Google reauth bypass, dummy password, automatic enrollment or recovery endpoint.
  Support owner is the **UIM Super Admin**, with unresolved cases escalated to the
  **college's authorized IT administrator**. Exact channel and verified recovery
  procedure remain pending; historical proposed recovery below is not an available
  service or authority to bypass verification.
- **Approved gate model:** server sensitive-delta comparison, per-submission
  actor_password, shared throttling and secret handling. A durable account/credential/
  privilege audit design is required; migrations and retention changes remain
  separately gated. Existing database-domain events do not prove all audit needs met.
- **Approved ledger read population:** UIM Super Admin and Adviser only, through
  dedicated server-side policy on every list/detail/export/API endpoint. Neither
  may modify or delete ledger entries through application functionality. Current
  User model aliases both canonical labels to admin + admin_role=adviser; descriptive
  Adviser titles and general admin/manageMembers access do not qualify. A distinct
  non-Super-Admin Adviser mapping must be specified if intended. No role hierarchy
  or runtime permission changed; database enforcement and foundation approval remain pending.

See [the Stage 2 plan](phase8-b4-stage2-implementation-plan.md) for exact prospective
files, routes, audit alternatives and dependency blocks, and
[the implementation ledger](phase8-b4-implementation-results.md) for actual status.
This pass adds no runtime gate. A5 new-account provisioning and new direct admin-share
creation are called out for explicit scope confirmation, not silently included.

## Outcome and boundary

This is a source-backed proposal, not implemented enforcement or security acceptance.
Read together with [the completion results](reports/PHASE8_IMPLEMENTATION_RESULTS.md) and
[the earlier scope inventory](phase8-destructive-password-scope.md). Their historical
test results are not evidence that B4 works. B3 has local pending-removal/Undo UI;
persisted removal, validation round trips and fresh actor verification remain unverified.

Only this document was added in this Stage 1 task. The existing dirty application,
documentation and test changes were preserved. No application behavior, policy,
schema, route, permission, modal or public landing asset was changed. No database
connection, credential inspection, browser login, mutation, test suite, reset,
migration, seeding, staging, commit, push or deployment was performed.

## Proposed verification model (approval required)

- **S — fresh actor step-up:** require the signed-in actor's current local password
  on each protected submission, in addition to current authorization. Do not use
  the target member's password or a session-wide password-confirmed timestamp.
  Proposed Google-only behavior is **G**, below. No reusable freshness window is
  proposed for this release.
- **C — conditional S:** derive the sensitive delta on the server from persisted
  state and validated desired state, not HTTP verb, submitted removal flags, CSS
  state, or a hidden `requires_password` field. Protect the entire mixed submission
  before any write, file deletion, notification, session revocation or audit success.
- **N — no new B4 step-up:** preserve current authorization, CSRF, workflow checks
  and confirmations; this does not mean unauthenticated or unrestricted access.
- **G — fail closed:** an actor without usable local-password proof cannot perform
  an S/C-protected mutation. Explain the limitation and support path without
  inventing a recovery endpoint. A Google-linked account that can verify its own
  local password may use S; `google_id` alone does not identify a Google-only account.
  N operations retain normal signed-in Google-account behavior.
- Authorize/scoped-lookup first; verify actor before effects; recheck authorization
  and the sensitive delta under the existing mutation locks/transaction as needed.
  A correct password must never override a policy denial or an unknown committee key.
- Proposed field: `actor_password`, POST body only, `autocomplete="current-password"`.
  Add this exact non-default name to no-flash handling; never put it in old input,
  URLs, logs, audit metadata or error context. Clear modal state on cancel/error.
  Laravel credential verification must fail safely for null, empty or unsupported
  hashes; a hash's presence cannot establish that the actor knows its password.
- Preserve all existing throttles; add shared failed-verification throttling across
  protected actions (not just one endpoint). Exact limiter settings are an
  implementation-review item, not an existing guarantee. Do not rely on login's
  limiter to protect mutations. Reject repeated consumption of any future proof;
  existing endpoint idempotency/duplicate guards still apply.

## Authorization vocabulary

All listed browser mutation routes use the web middleware/CSRF boundary. Member and
admin route families use `auth`, `active.session` and their respective role middleware;
guest-request management and member committee-request routes use `auth` +
`active.session` with policy/service role checks. See `routes/web.php:44–53,91–155,160–231`.

- **Sensitive admin:** `UserPolicy::manageMembers` →
  `User::canManageSensitiveAdministration()` → Adviser Super Admin **or Legacy Admin**.
  An executive admin is not interchangeable with either.
- **Folder manage/grant:** scoped controller lookup plus `FolderPolicy` delegating
  to `FolderAccess`; personal folders are owner-only, known committee membership
  and shared-root grants remain distinct. `grant` is sensitive-admin-only on the
  Council Shared root. Granting a folder never grants its documents.
- **Document policy:** `delete` delegates to `update`; member uploader/visibility
  checks differ from sensitive-admin bypass. `revoke` is sensitive-admin bypass only.
  `restore` has its own policy, with an admin-only restore route currently exposed.
- Password verification is a second condition, not a replacement for any of these.

## Action matrix — core deletion, archive and access changes

`member./admin.` means the corresponding named routes in both families, not a new
route. Test codes are defined below. Audit column describes **existing** behavior;
missing durable audit is not silently filled in by this proposal.

| Operation | Route / handler | Effect | Reversible? | Authorization | Recommended step-up requirement | Rationale | Google-only behavior | Audit event | Tests needed |
|---|---|---|---|---|---|---|---|---|---|
| A1 Delete member account | `admin.members.destroy` → Admin MemberAccountController::destroy | Revoke session; delete stored profile photo; explicitly remove personal-folder activities/grants/placements/folders; hard-delete User and dependent assignment data | No application restore; referential constraints may reject deletion | Sensitive admin; target cannot be admin | **S** | Permanent identity/data loss and access removal | G | No explicit member-deleted event in handler; session revocation is not a deletion audit. Personal-folder activity history is explicitly deleted | BASE, ACCOUNT |
| A2 Remove/deactivate persisted assignment, remove all, change committee/position tuple | `admin.members.update` → validatedAssignments / syncAssignments | Deactivate omitted tuples; upsert desired tuples; mirror first assignment to legacy fields; affects membership and role eligibility | Can reassign, but not undo intervening access/workflow effects | Sensitive admin; non-admin target | **C** for any removed active persisted tuple; include effective legacy-field membership when no assignment rows exist | Removing a position can remove workflow authority even if a committee key remains | G when protected delta | Application log `Member committee assignments synchronized`, actor/member IDs and desired assignments; not a full before/after event ledger | BASE, ASSIGN |
| A3 Add/reactivate assignment, change position, reset an expiring assignment to unexpired | Same update/sync path | Grants committee access or eligibility; sync sets `expires_at=null` on selected tuples | Can deactivate later; exposure cannot be undone | Same as A2 | **C**, recommend also protecting actual access/eligibility increases, not only removals | Avoid a removal-only gate that allows equivalent privilege changes through additions/reactivation | G when protected delta | Same synchronization log; expiry/before-state detail currently absent | BASE, ASSIGN, PRIV |
| A4 Ordinary member edit; remove unsaved row; Undo; unchanged assignment resubmission | Same update path / local member editor | Ordinary metadata or local form state; no sensitive delta if credentials/email/media/access really unchanged | Local rows reversible before Save | Sensitive admin for server edit; UI does not authorize | **N**, unless another protected field changes; account provisioning covered separately by A5 | Do not require a password just because the editor was opened or Undo used | Normal current behavior | Existing update/sync log; no local-only persistence event | ASSIGN, NON |
| A5 Create member with initial credentials/assignments | `admin.members.store` → MemberAccountController::store / syncAssignments | Create role=member account and initial access tuples; optional photo; no admin creation/role promotion through this handler | Account deletion is not harmless undo of access exposure | Sensitive admin | Recommend **S** as an explicitly approved access-provisioning extension, not a deletion fix | New credentialed identity and initial committee access are sensitive too | G if extension approved | Existing assignment synchronization log; no dedicated account-created event in handler | BASE, ACCOUNT, ASSIGN |
| F1 Delete virtual folder | `member./admin.folders.destroy` → FolderController::destroy → FolderService::deleteEmpty | Hard-delete folder. Reject child folders and, for nonpersonal folders, documents including archived ones. Personal folders may contain placements: these pointers are deleted, not file bytes | No native folder restore after hard-delete; folder can be recreated without old identity | Folder manage; scoped/active committee lookup; root restrictions preserved (personal root exception exists) | **S** | Permanent organization loss; do not describe personal deletion as necessarily pointer-empty | G | FolderActivity `deleted`; migration makes deleted folder FK null, preserving this event. Account deletion separately removes such activities | BASE, FOLDER |
| F2 Archive folder | `member./admin.folders.archive` → FolderService::archive | Set archived_at/by on folder, hide subtree through ancestor checks; no recursive document/binary deletion | Conditional: nonpersonal restore path exists; archived personal folders fail current canManage, so owner restore is currently blocked | Folder manage; root rules unchanged | **S** recommended, despite reversible label | Hides others' work/access; personal archive is not currently user-reversible. Do not change restore policy as a B4 shortcut | G | FolderActivity `archived` | BASE, FOLDER |
| D1 Archive document through DELETE | `member./admin.documents.destroy` → DocumentVersions::archive | Set archive actor/reason, soft-delete Document; retain bytes, versions, shares and history | Admin restore route; does not resurrect revoked grants | DocumentPolicy::delete; member visibleTo lookup; service reauthorizes under lock | **S** | Availability/access loss, not permanent binary deletion | G | DocumentActivity `archived` | BASE, DOC |
| D2 Document workflow transition | `member./admin.documents.transitions` → DocumentWorkflow::transition | Changes approval state and status history; approved transition can deliver prepared documents. Enum contains no archived/deleted state | Workflow-dependent, not a general undo | Transition-specific policy/service; override restricted separately | **N** for ordinary transitions in B4; emergency override is a separate privilege policy decision, not deletion | Do not confuse rejection with deletion or invent an archive transition bypass | Normal current behavior | DocumentStatusHistory and DocumentActivity transition events | NON, DOC |
| G1 Revoke committee/direct-user document share | `admin.documents.shares.destroy`, `.shares.user.destroy` → revoke / revokeUser | Hard-delete selected DocumentShare row; remove that grant, not document | New authorized grant possible; no restore of old row; other valid access paths can remain | DocumentPolicy::revoke | **S** | Persistent grant removal | G | DocumentActivity `unshared`; delete/event currently separate statements | BASE, GRANT |
| G2 Revoke request-issued share | `member.requests.grants`, action=`revoke` → ManageRequestGrant → DocumentRequests::manageGrant | Expire selected request-linked share at now; preserve row/version/request lineage | Later authorized extension may reactivate; no global deny of other access paths | Member route + Form Request, request visibleTo, DocumentRequestPolicy::manageGrant rechecked under lock | **C** on revoke; apply expiry rule G3 to extend | Separate POST path must not bypass the revoke gate | G when protected | DocumentActivity `unshared`, previous/new expiry, request/share IDs | BASE, GRANT |
| G3 Shorten, remove expiry or extend a document share | `admin.documents.shares.extend`; member grants action=`extend` | Set expiry, potentially shorten a long/no-expiry share or reactivate/extend access; member days are 1–30 | Time-sensitive; can regrant but not undo disclosure | Admin revoke policy; member manageGrant policy | **C**, recommend all actual access-duration increases/reductions; unchanged effective state N | An endpoint called extend can reduce access; compare persisted state, not name | G when protected | Member emits `share_extended`; admin extend has no explicit activity event | BASE, GRANT, PRIV |
| G4 Revoke Council Shared grant | `admin.folders.grants.destroy` → FolderService::revokeGrant | Hard-delete scoped FolderGrant; no document grant is deleted | New grant possible, no row restore | FolderPolicy::grant, repeated under lock; grant must belong to folder | **S** | Removes view/manage capability | G | FolderActivity `revoked` with subject/grant metadata | BASE, GRANT |
| G5 Create/change Council Shared grant, management flag or expiry | `admin.folders.grants.store` → GrantFolderRequest → FolderService::grant | Upsert can_view, can_manage and expires_at; can elevate, reduce or reactivate existing access | Can edit again; prior exposure not reversible | FolderPolicy::grant / service reauthorization | **C**, recommend every actual grant/capability/duration delta | Protect the alternative permission-reduction/elevation path, not just DELETE | G when protected | FolderActivity `granted` with desired state; not full previous state | BASE, GRANT, PRIV |
| G6 Revoke guest delivery link | `guest-requests.revoke` → ManageGuestDelivery → GuestDeliveries::revoke | Set revoked_at; clear acknowledgement-token hash if linked; retain grant/request/attempt history | Old link not unrevoked by exposed handler; new delivery separately authorized | Request visibleTo + GuestRequestPolicy::revoke under lock; Form Request excludes executive admins | **S** | Invalidates a capability and possibly its receipt path | G | GuestRequestActivity `delivery_revoked`, reason/grant ID | BASE, GRANT |
| P1 Change administrator scope (elevation, reduction, reassignment) | `admin.administrators.scope.update` → AdministratorController::updateScope | Change admin_role/admin_position; revoke target session; retain top-level role=admin | Can change back subject to uniqueness/last-Adviser guards | Sensitive admin; admin target; retain last-Adviser and unique-position constraints | **C** for any actual scope change; no-op should not be used to bypass intended session behavior | Elevation and lateral reassignment are as sensitive as reduction; never weaken existing Legacy Admin policy here | G when protected | Log `Administrative scope changed` with actor, before/after; not durable domain event | BASE, PRIV |
| P2 Configure reviewer/approver authorities | `admin.committee-workflow-authorities.update` → CommitteeWorkflowAuthorityRequest → CommitteeWorkflowAuthorities::configure | Activate/create selected authorities; deactivate omitted authorities; keep at least one eligible reviewer and approver | Can reconfigure; effects on pending actions matter | Super Admin only; operational committee and active position eligibility checked | **C** for actual authority delta, both activation and deactivation | Real approval authority, unlike ordinary descriptive text | G when protected | CommitteeWorkflowAuthorityEvent `activated` / `deactivated` with previous/new state | BASE, PRIV |

## Action matrix — identity, media, content and explicit exclusions

These distinguish additional real sensitive effects from UI labels. Recommendations
are **not authorization to edit the public landing page or broaden B4 implementation**.

| Operation | Route / handler | Effect | Reversible? | Authorization | Recommended step-up requirement | Rationale | Google-only behavior | Audit event | Tests needed |
|---|---|---|---|---|---|---|---|---|---|
| I1 Change member login email or set/reset target password | `admin.members.update` → MemberAccountController::update | Change sign-in identity/local credential; no target-session revocation in this update handler | May be edited again; security impact not undone | Sensitive admin; non-admin target | **C** for actual email change or nonempty password replacement; actor proof, never target's new password | Otherwise a protected action could be reached after credential manipulation; include in approved scope | G when protected; do not convert Google-only actor through an unprotected credential edit | No dedicated credential-change event in this handler; sync log is not equivalent | BASE, IDENTITY |
| I2 Self-service email/name/password | `member.profile.update`, `.password.update` → ProfileController | Name/email save; password change already requires current_password; null-password actor is explicitly rejected by updatePassword | Email/name changeable; old password not recoverable | Authenticated member routes; self user; admin profile exposes GET only | Recommend **C** for email changes, N for name; retain existing password verification (not a new bypass) | Login identity is sensitive. Unused UpdateProfileRequest is not the routed handler's enforcement | G on protected email change; current null-password change remains denied | No dedicated mutation audit in these methods | BASE, IDENTITY, NON |
| M1 Remove/replace member profile photo | `member.profile.photo.destroy` / `.update`; `admin.members.update` remove_photo or replacement | Delete managed stored photo before clearing/replacing pointer; uploaded replacement can destroy old binary | No application photo restore | Self member or sensitive admin/non-admin target | **C** on actual old managed-binary removal/replacement; N when no old managed file is affected | Protect replacement too if deletion of existing bytes is in approved B4 policy | G when protected | No explicit photo-removal/replacement audit | BASE, MEDIA |
| M2 Remove/replace CMS image | `admin.images.destroy` / `.store` → ImageController → UimContent::writeSlotPath / deleteStoredFile | Update draft slot and physically delete eligible managed old upload; replacement also deletes old path | No general byte restore; portrait store saves an original separately, not a guaranteed restore path | SiteContentPolicy::manage (sensitive admin) | **C** on deletion/replacement of existing managed binary; needs explicit CMS-security scope approval | “Draft only” is misleading for bytes still referenced elsewhere/published | G when protected | SiteContent updated_by metadata, no dedicated deletion audit | BASE, MEDIA |
| C1 Remove persisted CMS nested entries | `admin.content.update`, `.committees.update` → ContentController / CommitteeController → saveDraft | Replace leaders/navigation arrays; rebuild committee members; can clear head. Removes JSON entries, not User/assignment rows; old images are not necessarily cleaned up here | Published snapshot may still contain old data until publish; no draft revision ledger/restore API identified | UpdateContent/UpdateCommittee Form Requests + SiteContent manage | **C** on removal of persisted draft entities; ordinary text N; recommend explicit deferral until CMS-security scope is approved | Compare actual persisted entries; array indices are not stable identity for all lists | G when protected | SiteContent updated_by only; no per-entry removal history | BASE, CONTENT |
| C2 Publish draft changes | `admin.publish` → UimContent::publishAll | Overwrite published JSON with draft in transaction; publishes removals too | No historical revision/rollback endpoint in reviewed path | SiteContent manage | **Defer** separate publication-step-up decision; if CMS removals are protected, cover published-vs-draft removals as well | Old saved removals must not evade a draft-save-only gate | G if later approved protected; no behavior changed now | published_by / published_at; not revision history | CONTENT |
| R1 Set roster entry inactive or change roster identity | `council-roster.store` → SaveRosterEntryRequest / updateOrCreate | Upsert roster by email+committee; changes name/active; does not delete login account or assignment | Can reactivate; not a login-role change | manageMembers via Form Request; admin route | Recommend **C** for active→inactive; identity change policy needs explicit approval; ordinary name N | Separate roster record, not B3 membership sync | G when protected | No dedicated roster audit in handler | BASE, PRIV |
| N1 Remove personal document placement | `member.documents.placements.destroy` → FolderService::removePlacement | Delete only actor's folder-placement row; keep document, owner/status, grants, bytes/history | Re-place if still authorized; no restore of old placement ID | Member route, document visibleTo, personal-folder ownership checked in service | **N** | Organizational pointer, not deletion or access revocation. Admin-named placement endpoints actually abort unless route is member.* | Normal current behavior | FolderActivity `deleted`, meta.kind=`document_placement` | NON, FOLDER |
| N2 Unpin folder | `member./admin.folders.unpin` → FolderController::unpin | Delete actor's pin preference only | Re-pin accessible folder | Auth/role/active-session; query scoped by user_id | **N** | Preference change; no document/folder removal | Normal current behavior | No explicit domain event in unpin handler | NON |
| N3 Cancel/decide request, rename/move, restore, sign out | Existing request cancel/decision, folder/document organization, admin document restore and logout routes | Workflow/organization/session changes, not permanent record/binary destruction; restore does not recreate revoked grants | Operation-specific; never promise universal undo | Retain each current policy/service/state guard, same-scope move rules and CSRF | **N** for this B4 release; separately approve stronger approval/override/restore policy if wanted | Do not password-gate sign-out or silently redesign operational workflows | Normal current behavior | E.g. DocumentActivity `cancelled`; folder renamed/moved/restored, document restored; logout session invalidation | NON, DOC, FOLDER |
| N4 Retry failed guest delivery / automatic expiry | `guest-requests.deliver` with retry_attempt_id → GuestDeliveries::queue; timed grant expiry | Retry revokes previous failed attempt grant while issuing new scoped delivery; expiry ends a previously approved interval | Old token not reactivated; new delivery separately checked | Existing deliver policy + eligible request/approved unrestricted same-committee document; failed-attempt binding | **N** for automatic lifecycle / authorized failed retry in B4; do not apply a password gate to every revoked_at/expiry write | Distinguish explicit human revoke from controlled token lifecycle | Normal current behavior | Existing delivery attempt/activity trail; not the explicit delivery_revoked path | NON, GRANT |

## Source evidence and important implementation constraints

These are source observations, not assertions about the live database schema/data:

1. `routes/web.php:173–182`, `app/Http/Controllers/Admin/MemberAccountController.php:141–282`,
   `app/Policies/UserPolicy.php:15–22`, `app/Models/User.php:36–64,128–176`,
   `app/Models/UserCommitteeAssignment.php:31–41` establish the membership/scope boundaries.
   syncAssignments deactivates **all** assignment rows then upserts desired tuples,
   resetting expiry. Compare normalized effective before/after including legacy
   fallback and expiry, not just committee-key lists. Position changes can alter
   Project Head/Facilitating Officer eligibility. A no-op test must distinguish
   actual expiry reset from apparently unchanged form fields.
2. `MemberAccountController::update` deletes/replaces photos **before** its database
   transaction; destroy revokes sessions/deletes photos before its delete transaction.
   Verification must precede those effects. Account deletion explicitly destroys
   personal-folder activity history; no new preservation/cleanup policy is approved.
   Migrations show null/cascade/restrict effects: e.g. uploaded_by nulls on User
   deletion, assignments cascade, direct share recipient uses restrictOnDelete.
   A database constraint failure may occur after out-of-transaction effects. Do not
   claim safe rollback or audit retention until isolated tests establish behavior.
3. `FolderController:134–155,230–298`, `FolderService:205–304,437–461,516–591`,
   `FolderAccess:113–150` prove archive/delete/placement/grant effects. Folder lacks
   SoftDeletes. `2026_10_24_010000_create_folders_table.php:54–62` uses nullOnDelete
   for folder activity references; member destroy explicitly deletes activities.
   Do not bypass archived-personal-folder management denial to make restore tests pass.
4. `DocumentVersions:269–318` and `Document`'s SoftDeletes trait establish document
   archive versus hard deletion. `DocumentPolicy:268–291` governs revoke/delete.
   `DocumentWorkflow:164–215`, `Enums/DocumentStatus`, and
   `Http/Requests/Document/TransitionDocumentRequest` have no archive transition;
   do not invent one. No permanent document/version deletion endpoint was found
   in the inspected web/API routes. Revision-upload failure cleanup is not a
   user-triggered delete-existing-version endpoint.
5. Admin `DocumentController:410–459` has hard-delete revoke and unlogged expiry
   edits; member `RequestController:184–190` plus
   `Http/Requests/Request/ManageRequestGrant`, `DocumentRequestPolicy:75–83` and
   `DocumentRequests:522–546` establish the separate expiry-based revocation path.
6. `GuestRequestController:132–146`, `Http/Requests/Guest/ManageGuestDelivery`,
   `GuestRequestPolicy:84–90`, `GuestDeliveries:29–47,129–144` establish explicit
   revoke versus failed-delivery token rotation. Neither is a request deletion.
7. `AdministratorController:31–79`, `CommitteeWorkflowAuthorityRequest`, and
   `CommitteeWorkflowAuthorities:103–165,198–214` show real privilege mutations
   and existing audit mechanisms. A submitted scope flag never establishes actor
   identity. Stage 2 must preserve uniqueness, last-Adviser and eligibility rules.
8. `ProfileController:34–96`, `ImageController:16–79`, `ContentController:41–80`,
   `CommitteeController:31–85`, `UimContent:357–389,501–516`, `SiteContent` and
   `SiteContentPolicy` were inspected for backend mutation classification only.
   No public landing view/prototype was changed or rendered. CMS gate implementation
   is a separate scope decision while Phase 8.7 remains excluded.
9. `resources/views/admin/member-modal.blade.php` / `_assignment-row.blade.php`
   provide UI pending-removal/Undo, not server proof. `components/confirm-modal.blade.php`
   contains no password field. `public/js/uim-confirm.js:409–451` resumes native form
   submission; it is presentation, not an authorization or step-up gate. Stage 2
   must preserve submitter/method spoofing, CSRF, cancel/focus behavior and ensure
   validation errors do not silently drop pending assignments or disclose passwords.
10. Existing limits: folder mutations 20/min, folder grants and guest revoke 10/min,
    request grants 20/min, Google endpoints 20/min, password login 10/min. Member
    update/delete, admin scope/configuration and direct admin share revokes lack
    explicit route throttles in `web.php`; password-attempt protection is not implied.
    API routes expose a separately authenticated form import, not these B4 operations.

## Google-only / no-usable-local-password policy

### What the repository supports now

- Migration `2026_10_10_000006_add_google_fields_to_users_table.php:11–14` makes
  password nullable and adds unique nullable google_id. `User` hides password and
  uses the hashed cast; there is no separate local-credential-enrolled flag.
- `GoogleController::redirect:24–38` and `callback:41–45` immediately redirect an
  already-authenticated actor. These are **not reauthentication endpoints**.
- Unauthenticated callback uses stateful Socialite `user()`, checks subject,
  verified email, allowed domain and hosted-domain correspondence, matches an
  existing user by subject/email, may link google_id, then establishes a session.
  It never creates an account or assigns a role. See `GoogleController:55–115,125–148`.
- Current application code does not validate an OIDC ID-token signature/issuer/
  audience/nonce/auth_time for step-up, record fresh authentication time, bind
  proof to a protected action, or consume a one-use action challenge. Existing
  OAuth state is not proof that the human freshly re-entered credentials.
- `AccountSession::establish:16–29` rotates remember/session state. Session creation
  time is not provider authentication freshness. A remembered login is not proof.
- `ProfileController::updatePassword:76–89` rejects null passwords and otherwise
  requires current_password. There is no reviewed routed self-enrollment or password
  reset/recovery flow; `UpdateProfileRequest` is not used by ProfileController::update.
  Admin member update can set a member password, but that is credential administration,
  not proof of the current actor's identity and must not become a step-up workaround.
- Google-linked plus usable known local password is a dual-method account, not
  necessarily Google-only. Null/empty/unverifiable local credentials must fail
  protected verification safely. No actual account passwords/hashes were queried.

### Recommendation G — approve fail closed for this release

Do **not** reuse google.redirect/callback or add `prompt=select_account` and call
it fresh verification. No secure Google step-up path is established by current
application code. For protected actions, show:

> This action requires fresh verification using your UIM account password. If your
> account has no usable local password, this action is unavailable. Contact your
> institutional UIM administrator through your established support channel.

Support path proposed for approval:

1. Keep ordinary authorized Google sign-in and N operations available. Deny only
   the approved protected mutation, with no side effects; do not require logout.
2. The institutional owner/support team verifies the requester's identity and
   authority through its approved out-of-band process. This repo has no recovery
   workflow to claim as implemented; owner/channel/service procedure must be supplied.
3. Where existing policy permits, a **different authorized administrator** can
   independently review and perform the requested task in their own session using
   their own fresh proof, with accurate actor audit attribution. This is not delegated
   proof for the requester; no session/credential sharing, target password, dummy
   password, automatic local-password creation or policy bypass.
4. If no appropriately authorized credentialed actor is available (especially the
   last Google-only Adviser), leave the mutation blocked and escalate to the
   institutional owner. Do not demote the last Adviser or use a backdoor. Approve
   and build a separate recovery/enrollment process before lifting this limitation.
5. Any future local-password enrollment or recovery needs its own verified identity,
   secure delivery, session invalidation and audit design; existing admin password
   edits are not to be used casually to convert Google-only accounts for B4.

### Optional future Google reauthentication — not supported/approved today

A future design needs provider-capability/documentation review and dedicated
authenticated challenge/callback, not the current sign-in early return. Minimum
acceptance: server-validated signed provider identity token and freshness evidence
(including auth_time where supported), issuer/audience/expiry/nonce validation,
exact immutable subject matching to the **current** actor (no email-based linking or
account switching), OAuth state and active-session binding, short-lived single-use
challenge bound to actor/session/operation/target/validated intent, and policy/delta
recheck before one protected mutation. Requests for account selection or consent
alone do not prove fresh authentication. Missing/old/unsupported freshness evidence
must fail closed. Provider availability, scopes, library support and exact freshness
bound are **TODO: verify**, not a reason to claim Socialite already supplies a B4 gate.

## Proposed tests — not run or authorized here

Every protected matrix row inherits **BASE**. These are cases for Stage 2/3, not
passing results. A separate exact isolated QA runner/reset approval is still required.

- **BASE:** unauthorized actor denied regardless of correct password; scoped 404/403
  preserved; CSRF; missing/wrong/correct **actor** password; reject target password;
  Google-only/empty/unusable hash; no mutation/audit-success/session/storage effects
  on failure; throttling shared across routes; password absent from old input/logs/
  URLs/errors/telemetry; duplicate submissions safe; JavaScript disabled or tampered
  client flags cannot bypass server checks; actor/session change during verification.
- **ASSIGN:** last/all removal; same committee with removed position; deactivate flag;
  committee swap; legacy-only membership; active-but-expired rows; reset expiry;
  add/reactivate eligibility; no-op normalization; unique indices; unsaved row local
  removal and Undo; mixed edits atomic; validation failure restores pending intent;
  concurrency between before-state check and sync; existing log retained.
- **ACCOUNT:** no session/photo effect before failed gate; referential restriction
  rollback; personal tree/placement/grant/assignment effects; document binaries
  preserved as intended; audit loss made explicit; no admin target deletion.
- **FOLDER:** root restrictions; personal ownership/archived-restore denial; shared/
  committee scope; children and archived-document guard; personal-placement deletion
  versus file retention; sibling conflicts on restore; FolderActivity retained.
- **DOC:** soft-delete only; bytes/hash/versions/shares/history unchanged; access
  denied while archived; authorized restore does not regrant revoked shares;
  transitions cannot sneak in archive/delete states or weaken approval gating.
- **GRANT:** every revoke path; exact request/folder/recipient binding; expiry
  reduction and reactivation; repeated revoke; other valid grants unaffected;
  immutable approved version/expiry retained; guest ack token invalidation and failed
  retry guards; event emitted once as existing semantics permit.
- **PRIV:** elevation/reduction/lateral changes; last Adviser and uniqueness; executive/
  Legacy Admin/Super Admin matrix; valid reviewer/approver eligibility; session
  revocation only after verified scope mutation; no-op versus real duration change.
- **IDENTITY:** email/password replacement is protected before assignments/photo
  writes; own password vs target new password; null-password self-enrollment remains
  denied; linked Google identity is not silently reassigned; session effects reviewed.
- **MEDIA/CONTENT:** old managed upload versus external/empty slot; replacement and
  remove; no pre-gate storage loss; published reference effects; nested persisted
  removal versus unsaved row; whole-save atomicity and publish-removal path if approved.
- **NON:** ordinary metadata, preferences, placement, workflow and sign-out stay
  usable with existing permission checks; no spurious step-up; no scope expansion.

## Graphify and verification status

Queried existing `graphify-analysis/graphify-out/graph.json` for member/administrator
and Google/password dependency surfaces; it returned controller/model candidates.
All effect/auth/audit statements above were checked against source, not inferred
from graph edges. The prior refresh has 3,011 nodes / 6,935 edges / 341 communities,
with the previously documented 17 self-loops. **No refresh in Stage 1:** this is a
documentation-only proposal and docs are excluded from the code-only graph. No
generated outputs were changed by this task and no graph security proof is claimed.

Only non-mutating source reads, targeted searches, Graphify query and Git status
were used. No new B3/B4 mutation or credential verification test was executed.
The existing report's UI checks remain historical, limited evidence. Stage 2/3
implementation/results and Graphify refresh are not being prematurely marked done.

## Decisions requested — stop here

Approve or amend these groups explicitly before Stage 2:

1. **Core S/C:** A1–A2, F1–F2, D1, G1–G2, G4, G6: permanent account/folder deletion,
   assignment removal and both archives plus explicit grant revocation; per-submission
   actor proof, including personal folders and every alternative revoke endpoint.
2. **Permission-change coverage:** A3, A5, G3, G5, P1–P2 and R1: include increases,
   reductions, expiry changes and approval-authority configuration, not deletion only.
   Roster identity changes need an explicit choice; recommend protect active→inactive
   now, defer identity-remapping policy rather than infer account deletion.
3. **Identity/media coverage:** I1–I2, M1: protect email/credential changes and actual
   photo deletion/replacement; ordinary name edits N; retain current self-password checks.
4. **CMS boundary:** M2, C1–C2: approve a later backend-only CMS-security batch (no
   landing redesign) or explicitly defer it while 8.7 remains excluded. Recommendation:
   **defer this batch**, record incomplete global deletion coverage, and do not call
   B4 comprehensive until those policy/retention questions are resolved.
5. **Exclusions N:** D2, N1–N4 and unchanged/local-only edits: retain current ordinary
   workflows, placement/unpin/restore/logout, automatic expiry and valid failed retry;
   no new ordinary transition password requirement. Emergency override hardening is
   a separate decision if desired.
6. **Google policy G:** fail closed for protected mutations now; approve the support/
   independent-admin procedure above and name the institutional support owner/channel.
   No new Google reauth or password enrollment until separately designed and approved.
7. **Gate/audit scope:** approve S/C server comparison model and secret-handling
   constraints. Existing missing/different audit mechanisms and account-history
   deletion remain explicit acceptance risks; do not authorize schema/audit-retention
   changes by implication. Decide whether durable new audit events are required before
   release (recommended for account/identity changes, with separate schema approval
   if needed).

**Stopped at Stage 1. Git publication remains blocked.** Matrix approval is not
authorization for guarded tests/resets, migrations, staging, commit, push or deployment.
