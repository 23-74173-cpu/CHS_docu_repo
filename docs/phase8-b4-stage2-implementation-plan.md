# Phase 8 B4 — Stage 2 implementation plan

5 November 2026. **Batch A foundation source implemented; no protected-route enforcement.**

**Batch A authorization overlay:** user authorization covered only the final review's
13-file source manifest. Those files are implemented, with database-independent
tests/static checks; no migration executed or guarded database test run. No route,
UI, middleware/provider binding, recovery or actor_password behavior changed. B–D,
DB execution/grants, institutional retention and publication remain separately gated.
[B4 results](phase8-b4-implementation-results.md) is the current implementation record;
older design-only/pending-A statements below remain historical, not permission for B/C.

**Final architecture overlay:** the [A–D approval package](phase8-b4-audit-ledger-final-architecture-review.md)
now defines Batch A foundation, Batch B verification, Batch C route integration and
Batch D acceptance. That order replaces the older interleaved sequence below.
The exact Batch A manifest/DDL and non-destructive rollback contract are in the
final review; no middleware/route/UI/proof integration is part of Batch A. All
implementation awaits explicit Batch A approval, and migration execution/guarded
tests/grants/publication remain independently gated. Approved roles and exclusions
are unchanged; the older broad foundation manifest is not implicit scope authority.

### Confirmed institutional support responsibility

The **UIM Super Admin** is the institutional support owner for Google-only accounts.
Unresolved cases escalate to the **college's authorized IT administrator**, including
cases where the Super Admin cannot complete required verification. This is support
ownership, not a new UIM role, application permission, credential delegation or
recovery endpoint. IT escalation does not itself authorize database edits, password
resets, enrollment or bypassing step-up. The exact contact channel and verified
recovery procedure remain pending; protected mutations continue to fail closed.
Source of approved behavior: the user's seven decisions following
[the Stage 1 matrix](phase8-b4-action-matrix-proposal.md). The matrix's original
recommendations are historical; the recorded approvals/deferments take precedence.
Historical UI evidence is in [the Phase 8 report](reports/PHASE8_IMPLEMENTATION_RESULTS.md),
not evidence of server enforcement. Current status is tracked in
[the B4 implementation ledger](phase8-b4-implementation-results.md).

## 1. Approved scope and execution boundaries

**Subsequent approved audit-read decision:** restrict ledger reads to UIM Super
Admin and Adviser, with server policy checks on every list/detail/export/API path;
neither may modify/delete existing ledger rows. Current User::isSuperAdmin maps to
role=admin plus admin_role=adviser; no independent Adviser code/predicate exists.
This is a current storage alias, not permission to infer Super Admin powers from
a descriptive Adviser title. Legacy Admin/manageMembers is not an audit-read grant.
If a distinct read-only Adviser identity is intended, its trusted mapping is still
needed. See the [ledger design's access contract](phase8-b4-security-audit-ledger-design.md#6-access-control-and-append-only-model).
No runtime policy or endpoint is implemented by this decision record.

| Decision | Stage 2 treatment |
|---|---|
| A1–A2, F1–F2, D1, G1–G2, G4, G6 | Fresh actor verification for the named deletes/archives/revokes and conditional persisted-assignment removal. Document DELETE remains archive, not binary purge. |
| Assignment/access activation, increases/reductions, expiry; G3/G5; P1/P2 | Compare persisted and desired access/authority server-side; protect real deltas in either direction. Ordinary no-op/name-only edits remain unprotected unless another sensitive field changes. |
| R1 | Protect existing roster active→inactive; do not remap identities or infer removals by comparing unmatched email/committee keys. |
| I1–I2, M1 | Protect actual identity/credential and managed profile-binary removal/replacement effects. Preserve existing self-password checks and null-password self-change denial. |
| M2, C1–C2 | **Deferred** CMS image deletion/replacement, nested content removals and publishing. No landing/CMS changes in this batch; global destructive-operation coverage remains incomplete. |
| N exclusions | Preserve ordinary workflow decisions, placement/unpin, same-scope organization, restore/logout and controlled expiry/retry behavior, with existing policies/confirmations. |
| Google-only | Deny protected mutations safely; ordinary Google sign-in and authorized unprotected actions continue. No Google reauth bypass, dummy password, automatic enrollment or recovery endpoint. |
| Verification and audit | Per-submission actor_password, sensitive-delta comparison, shared throttling, secure secret handling approved. Durable audit **design proposal** required; no schema/retention changes authorized. |

This planning pass deliberately changes documentation only. Permission to implement
independent approved behavior is not a requirement to rush a partial gate into the
existing unverified mutation paths. Future batches must state their route coverage;
unimplemented or audit-blocked routes must never be called protected.

### Independent versus blocked work

- **Can proceed without support/schema decisions:** verifier/throttle/redaction
  components and safe tests; denied Google-only responses using neutral copy;
  document/folder archive/delete and grant gates backed by existing domain events,
  with narrow domain-event improvements; modal/progressive-enhancement scaffolding.
  These are planned, **not implemented** in this pass.
- **Block until durable audit design/sink is approved:** account deletion,
  membership/assignment changes, credential/email changes, administrator scope,
  roster deactivation, and any common-ledger wiring. Mixed member saves remain one
  blocked batch; do not split out a photo path that could bypass the blocked delta.
- **P2 special case:** authority activation/deactivation already has transactional
  durable events. A gate can use these without a new schema, but its event contract
  and stable actor/target metadata need review as part of the proposed audit design.
  Do not assume this authorizes changing event retention.
- **Support-dependent:** confirming the exact contact channel, verified recovery,
  last-Google-only-Adviser recovery, support links and enrollment remain blocked.
  Plain fail-closed denial does **not** depend on inventing those services.
- **Media:** standalone profile-photo proof can be implemented independently of
  recovery; if a new required success audit is chosen for it, gate that batch on
  the approved sink. Do not move media deletion ahead of proof or weaken file guards.

## 2. Shared security design

### Actor verification contract

Proposed `App\Services\ActorStepUp` verifies the current web actor for one incoming
protected submission. It must not accept another User as the credential subject,
mint an endpoint-independent session confirmation, or expose a client-controlled
verification flag. Use Laravel's supported current-password verification after
confirming project-version semantics; preserve password bytes (including whitespace).

Order for each integration:

1. Enforce existing authentication, active session, role and scoped lookup/policy.
   Keep current 404/403 semantics; correct credentials cannot bypass authorization.
2. Validate business input with its owning Form Request; normalize desired state.
3. Read authoritative before-state and determine the sensitive delta. UI flags
   only explain the form; they never decide whether proof is required.
4. If protected, enforce the shared attempt limits and verify actor_password.
   Missing/unusable local proof fails closed; use controlled errors, not raw hash
   exceptions. Reject before file deletion, cache/session revocation or writes.
5. Under the owning service's locks/transaction, re-read actor permissions and
   target state; compare again. If state/actor credentials changed, revalidate or
   reject for resubmission; never reuse proof for a different actor/intent.
6. Perform the existing mutation and required success audit atomically where both
   are database writes. Post-commit storage/session effects require explicit
   handling; transactions cannot undo a deleted file or revoked external session.
7. Return existing redirect/validation contracts, without retaining proof.

For `member.profile.password.update`, retain current_password and its existing
null-password rejection. Adapt that same submitted actor credential into the shared
verification/throttle path rather than asking for both current_password and
actor_password or replacing it with a weaker check. Other protected forms use
actor_password. Both fields remain secret and never enter mutation/audit DTOs.

### Throttling and secret handling

- Proposed configurable defaults: five failed proofs per actor per minute across
  all B4 operations, plus a conservative IP limit (proposed 30/minute) to bound
  distributed-account abuse. Campus/shared-IP impact must be reviewed before rollout.
  Count failed/missing/unusable proof attempts consistently; require an atomic
  cache-backed check/increment to avoid concurrent overshoot. Do not clear the actor
  failure history merely because another endpoint succeeds.
- Retain existing route throttles. The shared limiter must not depend on route name
  so swapping endpoints cannot bypass it. Keys contain no passwords; no raw session
  identifiers in audit. Respect trusted-proxy settings rather than arbitrary headers.
- In `bootstrap/app.php`, explicitly exclude actor_password from string trimming
  and validation flashing. Default password handling does not automatically cover
  this custom key. Never log Request::all(), full validated input, hashes or proofs.
- Expected proof failure is a controlled validation/denial/429 result; no sensitive
  exception text/context. Redact actor_password in any request-aware diagnostic
  path; inspect integrations before enabling tracing of these endpoints.
- No persisted successful-proof token/window. Each resubmission verifies again.
  Passwords are not single-use tokens: replay testing must establish re-verification
  and domain idempotency/conflict behavior, not falsely claim a known password can
  never be submitted twice. Retain CSRF, method spoofing and existing duplicate guards.

### Sensitive delta rules

- Assignments: compare normalized committee+position tuples, active state and expiry
  against locked persisted data; include effective legacy-only membership. Existing
  sync resets expiry to null, which is a real access-duration delta even if visible
  labels are unchanged. Protect additions/reactivation and removals. Never trust
  pending-removal CSS or client IDs. Keep tuple uniqueness and known-key validation.
- Identity: compare normalized email using the current sign-in semantics; any actual
  email change or submitted new password is protected. Name-only change is not.
  Do not silently relink Google subjects or broaden administrator self-edit routes.
- Grants: compare can_manage/can_view and normalized expiry, treating null as
  unbounded, not as zero. A route called extend can shorten/reactivate access.
  Lock the exact target grant and retain parent/request/recipient binding.
- Scope/authority: compare old and new role/position/authority sets; protect elevation,
  reduction and lateral reassignment. Preserve unique positions, last-Adviser and
  eligible-reviewer/approver guards. Keep current no-op side effects until specifically
  reviewed rather than changing session semantics incidentally.
- Roster: lock the existing row matching the submitted normalized email+committee;
  protect only true→false for this decision. Do not add target-ID remapping or turn
  unmatched keys into implicit old-row removal. Preserve the existing upsert contract.
- Media: determine from persisted managed path and validated upload/remove intent
  whether old managed bytes would actually be deleted; no proof for a truly empty
  slot-only first upload. Do not extend deletion to remote avatars/external paths.
- B3 round trips: preserve safe desired assignments and the pending/Undo view on
  failed proof/validation, including remove-all. Do not flash passwords or uploaded
  file bytes. Reconstruct persisted identity from server data; do not treat retry
  hidden flags as authority. Keep monotonic client indices.

### UI and Google-only denial

Extend the **existing** confirmation owner (`uim-confirm.js`) and opt-in Blade
components, not a parallel modal engine. A server decision remains authoritative
when JavaScript is absent or client delta detection is wrong. Render a native
password entry for relevant forms or a usable server retry form; do not require
JavaScript to satisfy a backend check. Opt-in by consumer; default shared components
must render unchanged so deferred CMS/public consumers gain no gate accidentally.

Neutral denial copy, without a fabricated contact:

> This action requires fresh verification using your UIM account password. This
> account cannot complete password verification, so no changes were made. An
> approved recovery process is not currently available in this application.

No mailto/support URL, named owner, invented recovery service or automatic enrollment.
Confirm final wording during UI review. Preserve normal Google callback/session
behavior. A Google-linked actor with a usable known local password can verify it;
google_id alone must not trigger a denial.

## 3. Audit infrastructure inspection and proposed durable design

### Source findings (not live schema verification)

| Existing mechanism | Evidence | Fit and limitation |
|---|---|---|
| DocumentActivity | `app/Models/DocumentActivity.php`; migrations `2026_10_10_000005_create_document_activities_table.php`, `2026_10_10_000011_make_activity_document_nullable.php`, `2026_10_24_081702_allow_document_activity_export_rows_without_document.php` | Durable document/request events; nullable document_id also supports export. Action column originally 20 chars. Nullable FK is **not** approval to store account/credential events here. Later migrations must be considered, not just original cascade. |
| FolderActivity | `app/Models/FolderActivity.php`; `2026_10_24_010000_create_folders_table.php:54–62`; FolderService | Transactional folder/grant events; folder/user FKs null on delete. MemberAccountController explicitly deletes personal-folder activities during account deletion. |
| GuestRequestActivity | `app/Models/GuestRequestActivity.php`; `app/Services/GuestDeliveries.php:129–144` | Explicit delivery revoke records reason and grant ID transactionally; request-domain store, not a general credential ledger. |
| CommitteeWorkflowAuthorityEvent | Model and `2026_10_12_180213_create_committee_workflow_authority_events_table.php`; CommitteeWorkflowAuthorities::configure/recordAuthorityEvent | Transactional activated/deactivated events, previous/new active values, meta; actor/target/authority FKs nullable with null-on-delete. Stable attribution after account deletion needs nonsecret snapshots if required. |
| Application logs | MemberAccountController::syncAssignments; AdministratorController::updateScope; `config/logging.php` | Assignment desired-state and scope before/after logs exist. Defaults include local files, optional rotating channels. Effective production sink/durability is **unverified**; no evidence of an approved append-only security ledger. Do not claim Log::info is sufficient durable auditing. |

Targeted model/service searches found no general SecurityAudit model/store. Domain
activities and ordinary logs have different retention/effect semantics. No private
logs, environment values, credentials, database rows or audit payloads were read.

### Recommended proposal: dedicated security ledger (blocked pending approval)

Do not overload DocumentActivity with unrelated account/credential events or extend
the workflow-authority table to fake unrelated committee events. Propose a dedicated
`security_audit_events` table and narrow `SecurityAudit` writer **only after separate
schema/design approval**. No migration file is created or scheduled by this plan.

Proposed event contract:

- Server-generated event UUID, UTC occurrence time, operation key, outcome and
  correlation/operation ID; local-password verification method, never the proof.
- Nullable actor/target live references **without cascading deletion of events**;
  stable numeric/string identity snapshots independent of FKs so deleting a User
  does not erase attribution. Target type is allowlisted, not an arbitrary class.
- Minimal allowlisted before/after: assignment tuples/active/expiry, admin scope,
  roster active state; credential event contains `password_changed=true` only.
  Email event uses changed=true and target ID unless separately approved PII is
  required. No raw email/name, password/hash, token, session ID, upload bytes,
  arbitrary request JSON or free-text form dumps by default.
- Events: `account.deleted`, `account.created` only if provisioning included,
  `identity.email_changed`, `credential.password_changed`, `membership.changed`,
  `administrator.scope_changed`, `roster.deactivated`; privilege/grant domain events
  may be correlated, not replaced. No account-created coverage implied by a delete gate.
- Write required successful security events inside the same database transaction
  as the account/credential/privilege mutation. If that required write fails, abort
  the mutation. Never label an attempted/rolled-back change successful.
- Verification denied/throttled attempts may have separate bounded minimal events,
  outside the rolled-back success transaction. Failure-recording policy/volume and
  retention require approval; logs are not a substitute for required success events.
- Append-only application API with no user-facing update/delete endpoint. This is
  **not** cryptographic tamper evidence/WORM storage; DB administrators still have
  power. Access controls, retention duration, backup/recovery and off-host custody
  must be approved separately; do not silently set indefinite retention or a purge job.

Alternative for owner review: an already approved external durable sink with
demonstrated delivery/retention/failure semantics. None was established by source
inspection. File logs or a best-effort queued write cannot replace transactionally
required success events without an explicitly approved consistency design.

### Existing-domain audit work needing no new table

- Preserve DocumentActivity archived/unshared and FolderActivity archive/delete/
  revoke/grant records. Move direct admin share deletion + its domain event into
  one owning service transaction; add existing-style share_extended activity for
  admin expiry mutation (fits the existing action length), with allowlisted expiry delta.
- Folder grant metadata can include safe previous/new capability and expiry in its
  existing JSON field; no retention/schema change. Guest revoke already records its
  reason and token invalidation transactionally; never add token values to meta.
- P2 retains its typed authority event rather than requiring a second table merely
  to record the same activation. Propose stable actor/target numeric snapshots in
  existing meta; review event contract before implementation, no retention rewrite.
- Preserve all existing audit records/semantics. A1's current explicit history
  deletion is an unresolved retention issue, **not** permission to delete more or
  stop deleting it silently. Block account-delete release acceptance until the
  owner decides how it fits the new durable account event and existing retention.

## 4. Exact planned implementation files

These paths are a prospective implementation manifest, **not files changed now or
approved Git scope**. Create Laravel classes later with `php artisan make:* --no-interaction`.
No new dependency or top-level directory is needed. Existing policies remain the
authorization source; no policy weakening or schema edits are planned.

### Foundation and progressive UI

| File | Planned change |
|---|---|
| `app/Services/ActorStepUp.php` (new) | Per-request actor proof, shared failure limiter, safe denial; no persistent proof or mutation ownership. |
| `app/Services/SensitiveMutationDelta.php` (new) | Pure, explicit comparison methods over normalized before/after arrays for assignment/scope/grant/roster/identity/media decisions; no DB access or hidden authorization. |
| `config/actor-step-up.php` (new) | Nonsecret limiter settings only; no bypass/disable flag or invented support contact. |
| `bootstrap/app.php` | actor_password no-flash/no-trim and controlled error handling; preserve all security/session middleware. |
| `resources/views/components/actor-password-field.blade.php` (new) | Reusable labeled native password/error field, no old value. |
| `resources/views/components/confirm-modal.blade.php` | Opt-in proof UI slot only; default unchanged for CMS/landing/logout. |
| `public/js/uim-confirm.js` | Existing focus/ESC/trap and native submit owner; opt-in field transfer, clear proof on cancellation/error, preserve submitter and CSRF. |
| `resources/views/components/image-picker.blade.php` | Backward-compatible explicit opt-in for profile upload/removal forms only; no automatic CMS protection. |

### Integrations and route coverage

`member./admin.` below expands to both existing named routes. URLs/methods/names,
role groups, policies and original route throttles remain unchanged; no recovery route.
`routes/web.php` is a **read-only coverage reference**, not a planned mutation unless
implementation review proves route wiring is necessary; shared verification is in services.

| Routes / matrix IDs | Exact backend files | Exact view files | Gate / dependency |
|---|---|---|---|
| `member./admin.documents.destroy` D1 | `app/Http/Controllers/Member/DocumentController.php`, `app/Http/Controllers/Admin/DocumentController.php`, `app/Services/DocumentVersions.php`; new `app/Http/Requests/Document/ArchiveDocumentRequest.php` | `resources/views/documents/_card.blade.php`, `_list-row.blade.php`, `_detail-modal.blade.php` | S, preserve soft archive; existing domain audit. |
| `member./admin.folders.destroy`, `.archive` F1/F2 | `app/Http/Controllers/FolderController.php`, `app/Services/FolderService.php`; new `app/Http/Requests/Folder/DestructiveFolderRequest.php` | `resources/views/documents/_folder-browser.blade.php` | S, keep scope/root/contents rules; no personal-restore workaround. |
| `admin.documents.shares.destroy`, `.shares.user.destroy`, `.shares.extend` G1/G3 | Admin DocumentController; new `app/Services/DocumentShareMutations.php`; new `app/Http/Requests/Document/ManageDocumentShareRequest.php` | `resources/views/documents/_detail-modal.blade.php` | S for revoke, C expiry; policy recheck + mutation/domain event transaction. Expiry endpoint remains protected even if not currently rendered. |
| `member.requests.grants` G2/G3 | `app/Http/Requests/Request/ManageRequestGrant.php`, `app/Http/Controllers/Member/RequestController.php`, `app/Services/DocumentRequests.php` | `resources/views/requests/_detail-modal.blade.php` | C from validated action/actual expiry; retain request/share binding. |
| `admin.folders.grants.destroy`, `.store` G4/G5 | FolderController, FolderService, `app/Http/Requests/Folder/GrantFolderRequest.php`; new `app/Http/Requests/Folder/RevokeFolderGrantRequest.php` | `_folder-browser.blade.php` | S revoke, C capability/expiry changes; existing grant audit extended safely. |
| `guest-requests.revoke` G6 | `app/Http/Requests/Guest/ManageGuestDelivery.php`, `app/Http/Controllers/GuestRequestController.php`, `app/Services/GuestDeliveries.php` | `resources/views/guest-requests/_details.blade.php` | S, only explicit revoke, not retry or scheduler. |
| `admin.members.update`, `.destroy` A1–A3/I1/M1 | `app/Http/Controllers/Admin/MemberAccountController.php`; new `app/Http/Requests/Admin/UpdateMemberAccountRequest.php`, `DeleteMemberAccountRequest.php`; new `app/Services/MemberAccountMutations.php` | `resources/views/admin/member-modal.blade.php`, `_assignment-row.blade.php` | C mixed save, S delete. Move existing normalization/multi-write behavior to service without changing semantics; **blocked on durable audit/retention decision**. |
| `member.profile.update`, `.password.update` I2 | `app/Http/Controllers/Member/ProfileController.php`; new `app/Http/Requests/Member/UpdateProfileIdentityRequest.php`, `ChangeProfilePasswordRequest.php`; new `app/Services/ProfileMutations.php` | `resources/views/member/profile.blade.php` | C actual email; retain current_password/null-password rule. **Blocked on identity/credential audit sink**. Do not wire unrelated legacy UpdateProfileRequest indiscriminately. |
| `member.profile.photo.update`, `.destroy` M1 | ProfileController/ProfileMutations; new `app/Http/Requests/Member/UpdateProfilePhotoRequest.php`, `RemoveProfilePhotoRequest.php` | `resources/views/member/profile.blade.php`, opt-in image-picker component | C actual managed old-byte removal; self policy unchanged. No CMS consumer opts in. |
| `admin.administrators.scope.update` P1 | `app/Http/Controllers/Admin/AdministratorController.php`; new `app/Http/Requests/Admin/UpdateAdministratorScopeRequest.php`; new `app/Services/AdministratorScopeMutations.php` | `resources/views/admin/administrators.blade.php` | C actual scope; **blocked on durable privilege audit sink**. Preserve target session revocation/last Adviser/uniqueness. |
| `admin.committee-workflow-authorities.update` P2 | `app/Http/Requests/CommitteeWorkflowAuthorityRequest.php`, `app/Http/Controllers/Admin/CommitteeWorkflowAuthorityController.php`, `app/Services/CommitteeWorkflowAuthorities.php` | `resources/views/admin/committee-workflow-authorities.blade.php` | C actual authority sets; typed domain event contract review, no new schema required for existing audit. |
| `council-roster.store` R1 | `app/Http/Requests/Guest/SaveRosterEntryRequest.php`, `app/Http/Controllers/CouncilRosterController.php`; new `app/Services/CouncilRosterMutations.php` | `resources/views/guest-requests/roster.blade.php` | C existing active→inactive only; **blocked on durable roster/privilege audit sink**. Identity remapping deferred. |

### Audit-dependent files — explicitly blocked, not created

- Proposed `app/Models/SecurityAuditEvent.php`, `app/Services/SecurityAudit.php` and
  `database/migrations/<separately-approved-timestamp>_create_security_audit_events_table.php`.
  The migration filename cannot be finalized before approval; **no executable
  migration is part of the current authorized file set**. Existing migrations stay untouched.
- `tests/Feature/SecurityAuditTest.php` after design approval; tests need separate run approval.
- Existing domain models generally need no schema/fillable changes for current meta
  fields. Do not change `config/logging.php`, pruning, backups or retention by implication.

### Coverage limits that remain explicit

- M2/C1/C2 and 8.7 are deferred. No CMS controller/view/image endpoint is changed.
- Roster identity remapping deferred; new email+committee keys retain current upsert
  semantics, not an implicit change to a different existing record.
- A5 account provisioning was not individually named in the user's core approval.
  Existing-assignment activation/increases are approved; protect new-account
  provisioning only after confirming this additional handler's inclusion and audit
  contract. Do not silently extend or claim coverage of `admin.members.store`.
- Admin direct-share **creation** (`admin.documents.shares.store`) and ordinary
  request approvals retain their current rules; matrix G1–G6 cover revocation,
  duration and Council Shared grants, not a newly proposed password gate on every
  sharing/approval flow. If all new direct-share grants are intended as privilege
  increases, confirm that extra route explicitly rather than claiming it is covered.
- Restore/logout, request decisions, automatic expiry, valid failed delivery retry
  and placement/unpin remain N. No new route family or public API is added.

## 5. Tests and verification plan

**All tests below are planned, not executed by this documentation pass.**

New safe isolated unit files: `tests/Unit/SensitiveMutationDeltaTest.php` and
`tests/Unit/ActorStepUpTest.php`. Keep these on plain PHPUnit TestCase with no
Laravel database boot/RefreshDatabase; inject hash/limiter/clock dependencies where
needed so null/malformed hashes, whitespace, limits and pure deltas are testable.
If they actually bootstrap database state, classify them as guarded instead.

New integration file: `tests/Feature/ActorStepUpTest.php`; extend relevant existing
files without deleting/weaking earlier assertions:

- `tests/Feature/MemberAccountsTest.php`, `AdministratorSafeguardsTest.php`
- `tests/Feature/FolderDmsTest.php`, `PersonalFolderTest.php`
- `tests/Feature/DocumentsTest.php`, `DocumentWorkflowTest.php`
- `tests/Feature/GuestDeliveryTest.php`, `GuestEligibilityTest.php`, `ProfilePhotoTest.php`

Proposed `tests/browser/actor-step-up-source.test.mjs` for no-flash/no-trim,
per-route integration, explicit exclusions, opt-in shared component behavior and
no recover/enroll endpoint. Source assertions are not security acceptance.
Proposed opt-in `tests/browser/actor-step-up.mjs` for local modal/no-JS/error-round-trip
tests only after browser/session/write approval. No reset/seed boot helper.

Required coverage:

1. Missing/wrong/correct actor proof, reject target/new password, policy denial with
   correct password, Google-only/unusable hash, dual-method account and normal Google
   sign-in unchanged. No protected success if audit sink unavailable.
2. Every route in the table, including POST grant revocation/expiry alternatives,
   admin endpoints with no visible form, and tampered client flags/no JavaScript.
3. Membership remove-last/all, same committee position loss, legacy fallback,
   activation/reactivation/expiry reset, normalization/no-op, pending Undo/add/remove/add,
   validation/failed-proof resubmission, concurrent before-state change and audit delta.
4. Admin scope/authority increases/reductions, eligibility/last Adviser, R1 true→false
   versus no-op/unmatched key; unchanged N operations receive no accidental gate.
5. Shared cross-route limiter/concurrent attempts, CSRF/active-session checks,
   password no-flash/no-log/no-URL including exception paths, password whitespace,
   fresh verification on repeated submissions, operation-specific duplicate guards.
6. No storage/session changes on denied proof; mixed-save transaction failures,
   document bytes/version/hash/share retention, personal-placement-only deletion,
   audit event identity after account deletion and atomic event failure rollback.
7. Modal focus/ESC/cancel/clear proof, existing submitter/method/CSRF, 390/768/1024/1440,
   reduced motion, native fallback; deferred CMS/login/logout remain unchanged.

Permitted implementation checks later: changed-file PHP/JS syntax and Blade parsing,
Pint per task tier, focused safe unit/source tests; build/browser per authorized
verification scope. No broad suite for convenience. The database-backed selection
must be separately approved **by exact runner invocation and disposable environment**,
with the current handoff's fresh target/grants/configuration/isolation/flock preflight.
Do not run direct artisan test/PHPUnit as a shortcut; no reset, migrate, seed now.

## 6. Ordered batches and rollback/release gates

1. Record approvals and audit inventory (**done in documentation only**).
2. Review the audit proposal, limit settings, additional-handler coverage and
   release dependency boundaries; keep blocked items blocked.
3. Implement foundation plus pure/source tests, then a small existing-audit slice
   (D1/F1/F2) and its opt-in native/modal inputs; don't publish a claim of full B4.
4. Implement G1–G6/P2 after their domain-event contracts are reviewed; no unrelated
   workflow/authorization changes. Verify route-by-route, not modal-by-modal.
5. After separate audit schema/design approval, implement the common ledger and
   blocked account/identity/roster/scope batches, preserving current audit history
   unless an explicit retention decision authorizes a change. Retest B3 persistence.
6. After separately authorized backend/browser verification, update results, refresh
   the existing Graphify output with backup/config preservation, review exact diff,
   and request explicit Git/release approval. No publication authority from this plan.

Rollback considerations:

- No schema or data has changed in this pass. Existing dirty UI work must not be
  discarded by a rollback of future B4 files. Use reviewed scoped changes/commits,
  never broad reset/checkout or automatic database restore.
- A partial backend gate and old forms can lock users out; stage backend plus native
  fields/error UI together. A UI-only password field must never imply protection.
  Keep readiness tracked per route until all dependencies and tests are satisfied.
- Do not introduce a production bypass toggle. If future enforcement breaks a route,
  stop that protected mutation/release, preserve safe denial and investigate;
  returning to an unenforced version is a security rollback requiring explicit approval.
- Database audit rows are not deleted to roll back application code. A future approved
  additive schema should be forward-compatible and left intact on code rollback;
  no down migration, audit purge or retention change without separate permission.
- Media deletion, account/session revocation and delivered information cannot be
  undone by a database rollback. Establish post-commit cleanup/failure/retry handling
  before acceptance; no successful audit for a failed mutation. Account-history
  deletion is a blocking retention question, not a cleanup to refactor casually.
- Existing Google-only actors can lose access to protected mutations intentionally.
  Normal sign-in/N actions stay available. Support owner/escalation are designated;
  the exact contact channel and recovery procedure remain pending;
  do not promise recovery or change last-Adviser rules to resolve this operational risk.

## 7. Open decisions and current status

1. **Durable audit approval:** approve/modify dedicated ledger versus an evidenced
   alternative, minimum fields, success/failure policy, reader enforcement/retention/custody and
   account-deletion history treatment. Any migration needs separate explicit authority.
2. **Institutional recovery:** owner is UIM Super Admin, escalation is the college's
   authorized IT administrator. Confirm the exact channel and verified procedure;
   currently no supported recovery endpoint/enrollment. Generic safe denial is
   independently possible; escalation grants no new application permissions.
3. **Coverage/config review:** confirm A5 provisioning and new direct admin-share
   creation inclusion; review proposed limiter defaults/shared-IP behavior. Approved
   existing-assignment/access deltas are not reopened by these extra-handler questions.

**Implemented now:** decision records and this plan/audit proposal only.
**Unverified:** all B4 runtime enforcement, B3 persistence, durable account audit and
new limiter/modal behavior. **Deferred:** CMS M2/C1/C2, roster identity remapping,
Google reauth/enrollment/recovery, 8.7. **Pending:** 8.10 sign-off.

Graphify was queried for audit candidates and findings checked against source;
no refresh for documentation-only edits (docs are excluded). No database/browser
checks or builds/tests were run. No migrations, seeds, resets, staging, commit,
push or deployment. Pre-existing dirty source/test files were left untouched.
