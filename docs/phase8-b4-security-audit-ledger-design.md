# Phase 8 B4 — security audit ledger design

5 November 2026 · **Batch A foundation source implemented; migration/execution and B–D remain gated.**

**Current overlay:** the user approved only the final review's exact 13-file Batch A
manifest. Foundation migration/model/writer/DTO/policy/config and tests now exist;
no schema was applied, protected route wired, audit endpoint exposed or data changed.
See [current results](phase8-b4-implementation-results.md) for checked scope, exact
APIs and unexecuted MySQL tests. Older proposed/not-created wording below is design
history, superseded only for these files. Retention/grants/production and B–D remain
unapproved. Normal workflows, domain histories, Google sign-in and CMS are unchanged.

**Latest technical review:** [final architecture approval package](phase8-b4-audit-ledger-final-architecture-review.md).
It specifies the exact non-executed migration DDL, JSON bounds/index refinements,
connection/privilege matrix and A–D batch manifests. Its technical refinements
supersede earlier schema/file/batch recommendations below without changing approved
reader identity, append-only/atomic-success/minimization requirements or deferrals.
Batch A is ready to request source-only authorization, **not authorized or implemented**;
migration execution, privileged grant changes, guarded tests and deployment remain
separate gates. Reader population is already approved; no new endpoints in Batch A.

## 1. Executive summary

Propose a dedicated, append-only `security_audit_events` ledger in the **same MySQL
database and transaction connection** as protected mutations. A required successful
event and its database mutation commit together or neither commits. Keep existing
domain activity/history stores intact; the ledger records minimal security facts,
not copies of document/request content or authentication proofs.

Application-only immutability is insufficient: use restricted runtime database
privileges as well as a narrow append API and policy-controlled reads. Administrators
of the database remain a trust boundary; this proposal does not claim WORM storage
or cryptographic tamper resistance. Deployment grants and storage durability are
not verified by reading migrations.

Propose **12 calendar months of retention for institutional review**, not a deletion
schedule. No purge job, migration, runtime gate, new permission or deployment is
implemented or authorized by this document. Legal holds, privacy obligations,
retention approval and controlled disposal need institutional decisions first.

Primary support owner for Google-only accounts: **UIM Super Admin**. Escalation:
**college's authorized IT administrator**. Exact channel and verified recovery
procedure remain pending. No-usable-local-password actors must fail closed for
protected mutations; normal Google sign-in/N operations remain unchanged.

### Authority and contradictions resolved for this design

- Latest approved decisions are the overlay in [the B4 matrix](phase8-b4-action-matrix-proposal.md)
  and the later support-owner designation, not historical pending-policy wording.
  See also [Stage 2 plan](phase8-b4-stage2-implementation-plan.md),
  [scope history](phase8-destructive-password-scope.md), [B4 status](phase8-b4-implementation-results.md),
  [Phase 8 results](reports/PHASE8_IMPLEMENTATION_RESULTS.md) and
  [current handoff](phase8-ui-progress.md). Historical UI checks are not B4 acceptance.
- Earlier proposals allowed nullable live user FKs plus snapshots. **This design
  instead recommends no user/resource FKs on ledger rows**, because SET NULL rewrites
  immutable events and CASCADE destroys them. This refinement still needs approval.
- The Stage 2 plan says account provisioning/direct-share creation need extra scope
  confirmation. The current task explicitly requires **design coverage** of provisioning
  and grant changes: both are included below, not silently authorized for runtime gating.
- Existing typed authority/domain events can be reused for their domain purposes.
  This design recommends a separate correlated ledger summary for every protected
  operation, including P2; that is a proposed common contract, not an existing guarantee.
- Old support-pending wording is historical: ownership/escalation is settled, exact
  channel/recovery is not. An earlier UI sentence prohibiting a “named owner” should
  be read as prohibiting invented contacts, not contradicting the approved designation.
- CMS M2/C1/C2 and roster identity remapping remain deferred. N exclusions remain N.
  No assumption of comprehensive destructive-operation coverage or Phase 8 completion.

## 2. Existing audit infrastructure findings

### Source-backed inventory

All findings concern inspected source/migrations, **not live tables, deployed grants,
transaction engine configuration, or retained event data**. No database was queried.

| Store/path | Events already recorded | Transaction placement / deletion behavior | Reuse decision |
|---|---|---|---|
| DocumentActivity + DocumentStatusHistory | Upload/download/share, request lifecycle, workflow transitions/override, revisions, archive/restore/export | DocumentWorkflow::transition writes state/history/activity in one transaction; DocumentVersions::archive/restore writes activity and soft-delete/restore in one transaction. These paths have row locks. | Preserve workflow/history semantics; do not repurpose nullable document_id for account events. |
| Direct admin share revoke | DocumentActivity `unshared` | Admin DocumentController::revoke/revokeUser delete a share then insert activity **without an enclosing transaction**. Admin extend saves expiry with no explicit activity event. | Gap: future owning service must group required ledger + mutation + existing domain event transactionally; no historical rewrites. |
| Member request-grant management | DocumentActivity `unshared` / `share_extended`, request/share IDs and previous/new expiry | DocumentRequests::manageGrant locks request/document/share, reauthorizes and updates expiry/activity in one transaction; inactive revoke returns no-op. | Preserve; correlate the new ledger to the existing domain event ID. |
| FolderActivity | create/rename/move/archive/restore/delete/grant/revoke | FolderService archive/delete/grant/revoke write activity in their mutation transaction. Ordinary folder deletion sets activity folder FK null via migration. Account deletion **explicitly deletes personal-folder activities**, unlike ordinary folder deletion. | Keep separate; record stable security snapshots in ledger. Account deletion retention decision remains blocked. |
| GuestRequestActivity | Review/delivery workflow; explicit `delivery_revoked` with reason/grant ID | GuestDeliveries::revoke locks parent/grant, marks revoked, clears linked acknowledgement token hash and writes activity transactionally; repeated revoke no-ops. Guest request FK cascades on parent deletion; actor FK nulls. | Keep request history separate. Do not copy notes, requester email or token hashes into ledger. |
| CommitteeRequestActivity | Submission/review/decision/status/assignment/deadline/comments/fulfillment and remarks | Inspected cancel and other workflow paths use transactions; updateSecretariatRemarks updates the request then creates activity **without its own enclosing transaction**. Parent FK cascades; actor FK nulls. | Preserve; not every activity path is atomic. N workflow/remarks hardening is outside this ledger batch. |
| CommitteeWorkflowAuthorityEvent | Typed `activated`/`deactivated`, previous/new active, actor/target/committee/stage | CommitteeWorkflowAuthorities::configure writes deltas/events in one transaction. authority/actor/target FKs null on deletion; no immutable identity snapshot currently written by recordAuthorityEvent. | Reuse typed events for authority history; new ledger summary supplies independent stable attribution. |
| Member account paths | Assignment desired-state application log | store creates User/sync/photo without a whole-operation DB transaction. update has transaction for User+sync but deletes/replaces photo beforehand. destroy revokes session/deletes photo before its DB transaction, deletes personal-folder activities/grants/placements/folders, then User. No dedicated account-created/deleted/credential/email event. | Durable ledger gap; application log is not a transactional security event. No existing cleanup/retention changed now. |
| Administrator scope | Application log with actor/target and before/after role/position | updateScope saves fields, revokes session, then logs; no enclosing database transaction or durable typed security event. | Durable privilege/audit consistency gap. Preserve last-Adviser and unique-position guards. |
| Self profile/credential/media; council roster | No dedicated durable event in inspected handlers | ProfileController updates name/email/password or deletes/replaces photo; CouncilRosterController upserts name/active keyed by email+committee. No ledger transaction. | Identity/credential/media and R1 deactivation gaps; name-only/remapping policy not broadened. |
| Ordinary application logs | Operational info/warnings/errors | config/logging.php supports file/rotating/other channels; actual sink, log level, off-host retention/delivery are unverified. A log inside a DB transaction can survive its rollback. | Supplementary diagnostics only; never substitute for a required successful ledger write. |

### Evidence anchors

- [MemberAccountController](../app/Http/Controllers/Admin/MemberAccountController.php):94–130,
  141–223,264–282; [AdministratorController](../app/Http/Controllers/Admin/AdministratorController.php):31–79;
  [ProfileController](../app/Http/Controllers/Member/ProfileController.php):34–96;
  [CouncilRosterController](../app/Http/Controllers/CouncilRosterController.php):44–60.
- [DocumentVersions](../app/Services/DocumentVersions.php):269–318;
  [DocumentWorkflow](../app/Services/DocumentWorkflow.php):164–215;
  [Admin DocumentController](../app/Http/Controllers/Admin/DocumentController.php):363–459;
  [DocumentRequests](../app/Services/DocumentRequests.php):522–546.
- [FolderService](../app/Services/FolderService.php):205–304,516–591;
  [GuestDeliveries](../app/Services/GuestDeliveries.php):129–144;
  [CommitteeRequests](../app/Services/CommitteeRequests.php):396–439;
  [CommitteeWorkflowAuthorities](../app/Services/CommitteeWorkflowAuthorities.php):103–214.
- Schema sources: `2026_10_10_000005_create_document_activities_table.php`,
  `2026_10_10_000011_make_activity_document_nullable.php`,
  `2026_10_24_081702_allow_document_activity_export_rows_without_document.php`,
  `2026_10_24_010000_create_folders_table.php`,
  `2026_10_11_051153_create_committee_request_activities_table.php`,
  `2026_10_12_180213_create_committee_workflow_authority_events_table.php`,
  `2026_10_15_103641_create_guest_request_tables.php` under `database/migrations/`.
  Read later migrations, not just the original document cascade definition.
- Inspected models: DocumentActivity, FolderActivity, GuestRequestActivity,
  CommitteeWorkflowAuthorityEvent. Their mutable Eloquent APIs do not establish
  append-only protection. Existing reader uses live relations, e.g. actorName may
  become “Former member” after deletion. The new ledger must not rely on that relation.

### Graphify evidence and limitations

Queried the existing graph explicitly with `--graph graphify-analysis/graphify-out/graph.json`
for security audit, activity/event, member mutation, transaction and grant dependencies.
Graphify returned the relevant classes and service/handler candidates (3,011 nodes
in the current graph). Broad traversal was truncated; source inspection above,
not graph reachability, establishes transaction and deletion findings. Existing
17-self-loop diagnostic is historical, not freshly rerun here. No graph regeneration:
this design changes documentation only, which the code-only graph excludes.

## 3. Proposed ledger schema and indexes

### Table contract: `security_audit_events`

MySQL/InnoDB, UTF-8 for JSON, UTC microsecond timestamps. All types below are a
**design proposal**, not executable DDL. Use explicit enum/check validation in the
future migration plus application allowlists; confirm deployed MySQL capabilities
and actual storage engine during separately approved preflight.

| Column | Proposed type / constraint | Purpose |
|---|---|---|
| id | BIGINT UNSIGNED auto-increment primary key | Internal pagination/tie-breaker, not an authentication token or commit-order proof. |
| event_uuid | CHAR(36), ASCII binary collation, NOT NULL, UNIQUE | Server-generated UUIDv7 event ID; immutable and globally opaque, not a secret. |
| origin_uuid | CHAR(36), ASCII binary, NOT NULL | Nonsecret logical dataset/environment identity; distinguish copied/restored environments; never a session identifier. |
| operation_uuid | CHAR(36), ASCII binary, NOT NULL | Server logical command ID, stable over DB deadlock retries; distinct from HTTP request/credential proof. |
| event_ordinal | SMALLINT UNSIGNED, NOT NULL | Deterministic category ordinal within one operation; bounded by action registry. |
| request_uuid | CHAR(36), ASCII binary, NOT NULL | Server-generated request/worker invocation correlation, not copied from untrusted headers. |
| causation_event_uuid | CHAR(36), ASCII binary, nullable, no FK | Link a follow-up/annotation/effect result to an immutable earlier event. |
| actor_kind | VARCHAR(16), allowlist user/system/anonymous | Distinguish user, controlled worker and unauthenticated denial. |
| actor_key | VARCHAR(64), nullable | Stable account numeric-ID string or registered worker key; NULL for anonymous. No FK or email/name. |
| actor_scope | JSON nullable | Minimal event-time role/admin-role/admin-position codes; no display names or tokens; validated fixed keys. |
| action | VARCHAR(64), ASCII binary, NOT NULL | Versioned server-controlled taxonomy key; never arbitrary request text. |
| resource_type | VARCHAR(32), ASCII binary, NOT NULL | Allowlisted user/document/folder/share/folder_grant/guest_grant/authority_set/roster_entry/audit. |
| resource_key | VARCHAR(64), nullable | Stable ID string (including guest UUID) after authorized resolution; NULL for unresolved/denied target. No FK. |
| outcome | VARCHAR(8), NOT NULL, CHECK in success/denied/failure | State of this event's action, not a mutable operation status. |
| phase | VARCHAR(24), allowlist | database_commit, admission, external_effect, observation or audit_access. Avoid implying cleanup completed when only DB committed. |
| reason_code | VARCHAR(48), nullable allowlist | E.g. policy_denied, proof_invalid, proof_missing, local_proof_unavailable, throttled, conflict, mutation_failed, result_unknown. No exception strings. |
| verification | VARCHAR(16), allowlist | passed/failed/unavailable/not_attempted/not_required; server result, never raw proof. |
| verification_method | VARCHAR(24), allowlist | local_password/none; ordinary Google login is not a step-up method. |
| occurred_at | DATETIME(6), NOT NULL | Server-observed action/result time in UTC. Not arbitrary client time or a claimed exact MySQL commit timestamp. |
| recorded_at | DATETIME(6), NOT NULL | Insertion time; required for delayed effect reconciliation. |
| before_state | JSON nullable | Fixed per-action nonsecret fields from locked authoritative state. |
| after_state | JSON nullable | Actual post-mutation values; NULL for denials/pre-mutation failures, not unvalidated desired input. |
| context | JSON nullable | Fixed action-specific keys: typed related IDs, counts, domain-event references, effect code. No generic request dump. |
| schema_version | SMALLINT UNSIGNED, NOT NULL, initially 1 | Enables safe readers of future event shapes. |

**No updated_at, deleted_at, mutable status, live actor/resource FK or automatic
expiry column.** Semantic ID references intentionally outlive domain records.
They are not missing referential-integrity work: service authorization establishes
targets before insertion, and reads treat them as historical snapshots, not live
access grants. Cross-field constraints: authenticated user requires a numeric
actor_key; anonymous requires NULL; success/database_commit on protected operations
requires passed/local_password; denied events contain no before/after resource state.
Explicit registry exceptions cover controlled worker effects/audit access without
asserting that their authentication method was a fresh user password.

### Indexes and query patterns

- Primary `id`; unique `event_uuid`.
- Unique `(origin_uuid, operation_uuid, event_ordinal)` to catch duplicate inserts
  within one logical operation. This is **not** a universal mutation-idempotency key.
- `(occurred_at, id)` for bounded chronological review and future approved retention selection.
- `(origin_uuid, actor_key, occurred_at, id)` for restricted actor history.
- `(origin_uuid, resource_type, resource_key, occurred_at, id)` for target investigation.
- `(action, outcome, occurred_at, id)` for security review; `(request_uuid, id)` for correlation.
- `(causation_event_uuid, id)` for follow-up effects/corrections. Unique operation
  index also supports operation lookup by its leftmost prefix.

No full-text or JSON blanket indexes, email/hash indexes, partitioning or per-event
blob storage initially. Use bounded pagination and explicit column projection;
validate row size (proposed 16 KiB total JSON budget and max 20 normalized assignment
tuples, matching current member validation). Reject unknown/unbounded payloads,
never truncate an authoritative delta silently. Capacity/index tuning remains
TODO: verify on synthetic data under separately authorized testing.

Registry-assigned category ordinals are stable within a command/retry; they are
not supplied by the client. Follow-up workers, audit reads and reconciliation
observations receive their own operation UUID and link to an existing predecessor
by causation_event_uuid. If no predecessor row committed, use an allowlisted
`context.related_operation_uuid` instead of inventing a parent event. This prevents
a later failure/effect observation from colliding with an already committed success
ordinal. Request UUID groups observations from the same request where appropriate.

## 4. Event taxonomy and action coverage

For a mixed member save, emit one event per **actual changed security category**
inside the same transaction and operation ID, with stable ordinals. Do not emit
password/email events when only assignments changed. Multiple domain events may
be referenced via bounded `context.domain_events` entries of allowlisted store+ID.
Do not add ledger IDs to or rewrite old domain event rows.

| Matrix / routes | Ledger action and minimal delta | Existing relationship / scope |
|---|---|---|
| A1 `admin.members.destroy` | account.deleted; resource user ID, account role, counts of affected organizational rows, DB deletion result | New required event; do not copy deleted photo paths or erased folder activities. Account-history retention conflict blocks acceptance. |
| A5 `admin.members.store` | account.created plus membership.changed when initial access granted; role=member, created ID and normalized access facts | Provisioning now explicitly **covered by this design request**. No runtime expansion/approval inferred. Wrap account + initial assignments + ledger in one transaction, not current split sequence. |
| A2/A3 `admin.members.update` | membership.changed; changed tuples with committee/position codes, active and expiry before/after | Preserve existing sync/log; include activations, removals, committee/position swaps, expiry reset and legacy fallback, not just removed committee keys. |
| P1 `admin.administrators.scope.update` | administrator.scope_changed; old/new admin_role/admin_position codes | Existing ordinary scope log retained; ledger transaction required before session/cache effects. |
| P2 `admin.committee-workflow-authorities.update` | workflow_authority.changed; committee/stage, activated/deactivated target IDs | Existing typed authority events remain authoritative domain records; ledger summarizes exact deltas and references their IDs. No blanket snapshots of all people. |
| R1 `council-roster.store` true→false | roster.deactivated; roster ID and active before/after | No email/name in ledger. Identity-remapping remains deferred; unmatched upsert key is not inferred deletion. |
| F1/F2 `member./admin.folders.destroy`, `.archive` | folder.deleted / folder.archived; folder scope, archived flag, placement count, parent ID when relevant | Correlate FolderActivity deleted/archived. Personal-folder deletion may remove placement pointers, never underlying binaries; root/owner/committee checks unchanged. |
| D1 `member./admin.documents.destroy` | document.archived; archived=false→true, version count, reason code only | Correlate DocumentActivity archived. Preserve soft-delete, bytes/version/hash/shares/history; do not copy title or free-text archive reason. |
| G1 `admin.documents.shares.destroy`, `.shares.user.destroy` | document_grant.revoked; share ID, approved version ID, recipient type/key, prior expiry, grant removed | Correlate DocumentActivity unshared. One owning transaction needed; other valid grants can remain. |
| G2/G3 `member.requests.grants`, `admin.documents.shares.extend` | document_grant.revoked / document_grant.changed; active/expiry before/after, request/share IDs | Preserve expiry-based member revoke and share_extended domain event. Add a correlated new admin expiry-domain event only in later approved implementation, never retroactively. |
| G5/G4 `admin.folders.grants.store`, `.destroy` | folder_grant.changed / folder_grant.revoked; subject type/key, can_view/can_manage/expiry before/after | Keep FolderActivity granted/revoked; not document access. Cover increased, reduced and reactivated capability. |
| Direct creation `admin.documents.shares.store` | document_grant.created per newly granted share; related approved document/version and recipient type/key | Design coverage for new grant changes; current domain SHARED events inside send transaction remain. Ordinary workflow approval/N gates are not broadened by this design. |
| G6 `guest-requests.revoke` | guest_delivery.revoked; request/grant IDs, revoked=false→true, receipt_invalidated boolean | Correlate delivery_revoked; no guest email, URL, token/hash or reason text. Retry/expiry stays N. |
| I1 `admin.members.update`; I2 `member.profile.update`, `.password.update` | identity.email_changed / credential.password_changed; changed=true, target ID, credential kind=local only | No old/new email or password/hash. Retain current_password self-change rule; actor is admin for target resets, not the target. |
| M1 `member.profile.photo.update`, `.destroy`; mixed admin member update | profile_media.changed; removed/replaced booleans, cleanup pending flag | No photo path/name or bytes. DB pointer change is separate from later managed-file cleanup completion. CMS media remains deferred. |
| Explicit protected request rejected | Same attempted action with outcome denied, phase admission; policy/proof/throttle reason code | Separate short transaction; no domain success event, state snapshot or unresolved target lookup. |
| Known rolled-back failure / unknown result | Same attempted action with outcome failure, sanitized reason; phase observation | Distinguish known rollback from result_unknown; cannot claim rollback if COMMIT outcome is uncertain. |
| Follow-up effects/corrections/reads | effect.completed / effect.failed / effect.observed / audit.annotation / audit.read | Append new rows linking causation UUID; never modify original success/denial/failure. Read auditing must avoid recursive audit-of-audit loops. |

N operations keep their current domain history and policies; they do not acquire
new step-up requirements. This is **not** an event feed for every keystroke,
navigation, ordinary password login or Google login. CMS M2/C1/C2 remains a named
coverage gap. Future CMS/override/restore hardening requires separate scope approval.

## 5. Actor and target retention strategy

- Store actor_kind + stable key + origin_uuid and minimal event-time role codes.
  Capture these server-side before deleting a User, never a client actor_id.
  Resource type/key and safe state survive deleted/renamed targets. No live relation
  or FK is required for display; show “User #key (event-time role)” rather than
  resolving a current email/name and presenting it as historical identity.
- Do not reuse application IDs for different people. Isolated copies/restores need
  a new active origin UUID; copied historical rows keep their original origin.
  A post-restore branch/reconciliation plan must distinguish divergent histories.
- Stable numeric keys are **pseudonymous personal data**, not anonymization.
  The ledger proves account attribution, not full human identity after all identity
  records are erased. If law/institution requires later reidentification, approve
  a separate protected institutional mapping/retention process; do not silently
  retain email/name snapshots or recover identity from private backups here.
- Correct errors by a constrained appended audit.annotation referencing event UUID;
  do not edit old events or provide an arbitrary free-text annotation endpoint.
  Any legally required erasure/redaction needs reviewed controlled handling, not
  a hidden UPDATE permission or new purge command bundled with this migration.
- Account-delete code must never cascade/delete new ledger entries. Existing
  explicit personal-folder activity deletion is unchanged in this task and remains
  a release blocker pending the institution's retention decision. A new ledger
  summary cannot restore that detailed domain history or justify destroying it.

## 6. Access-control and append-only model

### Database and application controls (proposed)

1. Runtime app uses its **normal mutation connection** with ledger SELECT/INSERT
   only; no UPDATE/DELETE, DDL/TRUNCATE or grant privileges on this table. Same
   connection preserves atomicity; a separately privileged writer connection would
   not join the domain transaction and is rejected for required success events.
2. Table-specific restrictions do not override MySQL schema/global privileges.
   Verify and redesign excessive existing grants separately with owner approval;
   no GRANT/REVOKE statements or credential/config changes in this task. Do not claim
   append-only until raw SQL/bulk ORM tests and deployed-grant review prove it.
3. Narrow `SecurityAudit` API accepts typed allowlisted event data; no generic
   mass-assignment/create from request input. Model guard rails reject update,
   delete, increment, touch, upsert and soft-delete, including timestamp rewrites.
   Bulk query bypasses still need database enforcement; model hooks alone are insufficient.
4. Migration/maintenance identities separate from web runtime. Retention disposal
   is an exceptional separately approved operator process, not a web-admin action.
   Triggers are an optional additional control, not a substitute for removing DDL/
   update privileges; their deployment/maintenance implications require approval.

### Restricted reading — approved decision

**Approved:** ledger read access is restricted to the **UIM Super Admin and the
Adviser**. This approves the reader population, not a new endpoint or implementation.
Both are read-only through application functionality; neither may update, delete,
force-delete, restore or purge ledger entries. Internal controlled append by the
security writer is not a user-facing edit permission. Existing append-only database
controls, transactional success guarantee and data-minimization rules remain unchanged.

Source mapping, checked against `app/Models/User.php:19–78`,
`app/Policies/UserPolicy.php:15–22` and
`app/Http/Controllers/Admin/AdministratorController.php:31–63`:

- `isSuperAdmin()` currently means **role=admin AND admin_role=ADMIN_ROLE_ADVISER**
  (`adviser`). There is no distinct `isAdviser()` predicate or separate stored
  Super Admin code. The administration handler calls this the Adviser Super Admin,
  restricts it to one account and protects the last Adviser from demotion.
- Therefore the two approved labels currently resolve to the **same canonical
  stored account classification**. This is a repository fact, not a general rule
  that any person titled Adviser has Super Admin powers. Ledger approval grants
  no additional administration/workflow privileges and changes no role hierarchy.
- A display name, administrativeTitle(), descriptive member position, committee
  assignment or CMS title “Adviser” is not sufficient identity. Do not invent a
  second role check, use an email allowlist or grant every role=admin account access.
- `canManageSensitiveAdministration()` and `UserPolicy::manageMembers` are too broad:
  they also allow Legacy Admins. Do not reuse those abilities for audit reading.
- If the institution intends a **separate non-Super-Admin Adviser identity**, its
  authoritative stored mapping must be specified and approved first. Do not infer
  that identity from labels or give it unrelated Super Admin privileges. Until then,
  only the existing canonical classification is identifiable as an approved reader.

| Actual identity | Planned audit-read result |
|---|---|
| role=admin, admin_role=adviser | Allow as the current canonical UIM Super Admin / Adviser classification. |
| Legacy Admin (role=admin, admin_role=NULL) | Deny, despite manageMembers authorization. |
| Executive Admin / President / Vice President | Deny; ordinary admin access is insufficient. |
| Member or other account with descriptive position/name “Adviser” | Deny; not the canonical authorized classification. |
| Unknown/missing role, guest, IT escalation designation alone | Deny; support responsibility does not establish an application reader identity. |

- Use a **dedicated SecurityAuditPolicy** with viewAny, view and export abilities
  grounded in the approved canonical identity, not a generic admin middleware gate.
  Every future audit-list, detail, export and API endpoint must invoke its matching
  policy **server-side before querying or releasing ledger data**. Detail/item access
  must authorize the selected event; exports must authorize export and enforce the
  same allowed record scope. Recheck the current actor's persisted role rather than
  a stale client/URL/menu flag. Do not implement or rely on sidebar visibility.
- No application route, API action or user policy may authorize mutation/deletion
  of existing ledger rows for either reader role, including through bulk actions,
  mass assignment or export-related callbacks. No broad Super Admin bypass may
  override these prohibitions in the proposed ledger policy.
- College IT support escalation grants no application ledger-reading role. Any
  operational read-only access requires explicit institutional authorization and
  a separate least-privilege reader; no credential sharing or new runtime role here.
- Initial implementation can have no new browser/API export endpoint. A later
  approved read controller must authorize before query, enforce bounded filters/
  pagination/no-store responses, and record audit.read before releasing data.
  Failed required read-audit writes deny that application read; do not recurse
  when writing the audit.read record. No unreviewed CSV or public download URL.
- DB administrators can bypass application policy and potentially alter data with
  elevated privileges. Institutional separation of duties, protected backups and
  optional externally anchored digests/WORM are distinct trust controls, not solved
  by making a Super Admin UI read-only.

A compromised application with INSERT privileges could still append fabricated
events. Append-only limits rewriting/removal, not the truth of every new statement.
Typed server-side attribution, transaction tests and operational investigation
provide assurance within the application trust boundary; stronger independent
authenticity/custody needs separately approved infrastructure.

## 7. Transaction and failure semantics

### Protected database mutation

Authorize/scoped lookup → validate and compare persisted sensitive delta → shared
rate limit + fresh actor proof → owning transaction with locked actor/target and
rechecked authorization/delta → domain writes + existing domain events + required
ledger inserts → outermost commit → separately tracked post-commit effects.

- Writer refuses required success inserts outside the owning mutation transaction;
  services pass explicit allowlisted context, not the Request/password. Nested
  transactions/savepoints do not constitute a final commit. Use the same InnoDB
  connection, no implicit-commit DDL. Rollback removes both domain and success rows.
- Insert each success row before commit, with phase database_commit; outcome success
  means that **database fact** committed, not that external cleanup/delivery finished.
  Never create a success row in an after-commit callback or best-effort queue.
- Audit insert/validation/privilege/disk/database failure aborts the protected
  transaction. Return controlled failure/unavailable, not successful redirect or
  silent audit bypass. Required existing domain-event failure also rolls back.
  Strict durability depends on approved MySQL disk/flush/replication/backups,
  not merely DB::transaction; deployed durability remains TODO: verify.

### Denials and failed password verification

- Preserve policy-first 404/403 and CSRF/auth/active-session boundaries. A denial
  event records route-derived action, current actor key if authenticated and a
  bounded reason code. Do not fetch inaccessible targets just to fill audit data;
  resource_key/before/after are NULL for policy/scoped-lookup denial. No audit IDs
  or target-existence details need appear in the public response.
- Missing/wrong/unusable local password and shared limiter denials record denied,
  with verification failed/unavailable/not_attempted as appropriate. No mutation,
  session revoke, file operation or domain-success event. No raw failed proof or
  attacker-supplied reason/URL/header logged. Normal unprotected actions remain usable.
- Denial/failure events use a separate short transaction **after the owning mutation
  has rolled back**, not an inner savepoint doomed to rollback. Central handling is
  restricted to the B4 route/action allowlist; avoid duplicate service+handler events.
- If the ledger is unavailable, the protected mutation is still denied/aborted.
  Emit a bounded, redacted operational alarm with server correlation and action
  code only; no infinite audit recursion and no silent success. It is impossible
  to guarantee a durable denial in an unavailable sole store. Record this outage
  gap honestly, preserve original policy denial semantics, and require institutional
  acceptance or separately approved resilient secondary logging before rollout.
- Rate-limit requests **and** bound failure logging volume. Accepted denied attempts
  are individual events; excessive repeated throttle hits may need an approved
  sampled/aggregated alarm policy. Do not silently claim every rejected network
  request is durably recorded; volume/fidelity policy is an approval item.

### File deletion, uploads, session/cache and other external effects

Database transactions cannot atomically commit with Storage or cache/session stores.
Current pretransaction photo deletion/session revocation must not be represented
as safe rollback. For these integrations recommend an approved **durable effect
intent/outbox** in the same DB transaction, alongside the ledger database event:

1. After proof, stage validated new upload safely, without deleting old bytes.
   Do not claim account/media success for a failed upload. Clean abandoned staged
   objects only through a separately approved safe lifecycle; no broad storage scan.
2. Transaction commits desired DB state, required ledger and durable cleanup/effect
   intent. The private intent carries only a validated managed-file reference or
   target user key; paths are never copied to the ledger. No proof/token/session ID
   in intent/job payloads. Outbox is **separate mutable operational state**, not
   a mutable audit row; its schema/worker are not implicitly approved.
3. Only after commit may an authorized idempotent worker execute the intended effect.
   Append effect.completed/failed/observed with causation UUID and effect code;
   retry safely without rewriting the original event. A crash after deletion but
   before recording completion remains a window: reconciliation may establish
   “managed object observed absent,” not the exact deletion time/actor invocation.
4. If durable intent insertion or required success audit fails, do not commit or
   start destructive effects. If completion audit cannot be written, stop initiating
   further effects and alert; retain the intent for reconciliation. Do not report
   full physical erasure or deletion timestamp without evidence. If institution
   requires strict atomicity of effect+completion event, **block those operations**
   until an achievable approved protocol exists; this design cannot provide it.

Session revocation has a further source-specific blocker:
`AccountSession::revoke` writes User then evicts cache outside a common transaction;
`activeSessionId` can read cache; `EnsureActiveSession:22–25` currently permits a
NULL active session ID. Moving cache work after commit alone is **not proof** of
terminating a live session. Require separately reviewed/tested fail-closed revoked-
session semantics before scope/credential/account integration acceptance. This
document changes neither middleware policy nor session behavior. Never log session
IDs or work around this with an audit flag. Preserve one-browser-session invariant.

### Concurrency, retries and ambiguous results

- Fix lock ordering per owning service (actor, authoritative parent, child resources
  in stable ID order); lock before-state used for the event. Recheck scopes/expiry/
  credentials under those locks; preserve uniqueness, last-Adviser and eligibility
  constraints. Add missing-row uniqueness/race handling where grant/provisioning
  upserts can race; ledger uniqueness does not fix lost domain updates.
- Allocate logical operation/request/event identity outside retrying transaction
  closures; reuse event identity on rolled-back deadlock retries. Do not run file,
  notification or cache effects inside retried closures. Failed retry attempts do
  not create false success events; log final failure only after rollback is known.
- Duplicate HTTP submissions still undergo authorization and required fresh proof.
  Domain locks/unique keys/no-op/conflict responses prevent repeated state changes
  where supported. Event UUID uniqueness alone is not exactly-once processing;
  a client correlation ID is never an idempotency authority. New command-receipt
  machinery is separate scope if exact same-result retries are required.
- If COMMIT succeeds but response is lost, retain success; do not retry mutation
  blindly or assert failure. Look up server operation ID when the DB is available.
  Unknown commit results receive result_unknown observation/failure, not a claim
  of rollback; reconcile with a later appended event. No contradictory automatic
  failure event merely because a subsequent cache operation failed.

## 8. Sensitive-data minimization

**Never store** actor_password/current_password/new password/confirmation, password
hashes (even old or salted), OAuth/access/refresh/ID tokens, capability tokens or
their hashes, cookies/CSRF/session identifiers, raw authentication proofs, request
body/header/query dumps, exception traces/messages, file paths/bytes/names, guest
emails/names, document titles, unrestricted notes or arbitrary Model::toArray output.
Do not hash passwords/session IDs into “audit fingerprints” as an alternative.

Allow only action-specific IDs, role/committee codes, active flags, capability bits,
expiry timestamps, counts, and email/password/media changed booleans. Position input
supports custom text today: store approved position codes and `custom_position_changed`
for free-form changes, not potentially personal custom strings; if full descriptions
are institutionally required, approve their privacy treatment separately. Ledger
shape is a strict projection, not subtraction of a few known secrets from raw data.

No IP address, user-agent, raw Google subject or login email by default. If incident
response later needs network attribution, approve collection/pseudonymization/key
rotation/retention separately. IP-based throttle keys are not a license to persist
them in audit. Correlation UUID is server generated and contains no identity data.

Use actor_password no-flash/no-trim protection and existing current_password rules
from the shared B4 plan. Serialize sanitized DTOs only; test both normal and exception
paths for leakage. Rejection errors must not interpolate untrusted payloads. Protect
transport, backups and DB access; minimization does not make ledger rows public.

## 9. Retention and privacy decisions

**Initial proposal: retain security-ledger events for 12 calendar months from
occurred_at, for institutional review. This is NOT an approved purge schedule.**
The boundary should use UTC calendar-month arithmetic once approved, not assume
365 days. Delayed/reconciled events and related causation chains require a policy
for minimum investigative continuity; recorded_at does not silently reset retention.

Before implementation of retention or purging, institutional owner/privacy/legal
review must resolve:

- Applicable privacy, records-management, employment/student disciplinary, public
  records and breach-investigation obligations; jurisdiction-specific advice is
  **TODO: verify**, not supplied by this technical proposal. Confirm lawful purpose,
  data controller/custodian, notice and subject-access/rectification/erasure handling.
- Is 12 months appropriate for success, denied and failure events, read events and
  related effect histories? Different categories may need different approved periods.
  What warrants an investigation/legal hold and who may authorize/release it?
- Keep hold/disposition controls outside immutable event payloads, using a separately
  approved registry/process. Do not add an editable held flag to each event. No
  schema for holds or purging is created in this task.
- Who authorizes exceptional deletion, who executes it, and who independently reviews
  it? Append-only application behavior and approved eventual disposal are different
  controls; a restricted maintenance identity must never be available to web runtime.
- Backups, replicas, exports, off-host archives and restored snapshots need approved
  expiry/reapplication-of-disposition procedures. Deleting a primary row alone is
  not erasure everywhere; preserving snapshots indefinitely is not an approved default.
- Audit disposed ranges/counts/policy/authorization via a protected disposal manifest
  kept under its own approved retention, with no event payload exports by default.
  Protect held evidence, and never use ledger rollout to purge old domain history.

No automatic purge, scheduler, irreversible redaction, new export, “retain forever”
policy or restoration deletion is included. If retention is unresolved at intended
go-live, obtain explicit bounded collection approval or keep deployment blocked;
do not let a missing purge job become accidental indefinite retention.

## 10. Migration and rollback considerations

- After **separate explicit approval**, create an additive migration for the ledger
  and any separately approved effect-intent companion. Never edit applied domain
  migrations or backfill fabricated success/proof from ordinary historical logs.
- Ledger model/writer and approved least-privilege grants must be ready before
  enforcement activation. Verify all participating tables use the same transactional
  engine/connection; stop if not. Do not obtain atomicity by a second ledger connection.
- New reader policy/grants, application wiring and migration execution each require
  review; this document is not permission to run schema or grant commands. No new
  dependency or root directory is needed. Generate approved classes via Artisan later.
- MySQL DDL/privilege changes have their own operational semantics; do not claim
  DB::transaction rolls back schema/GRANT operations. Preflight on authorized isolated
  QA, backup/recovery and maintenance identity review precede deployment separately.
- Rollback application wiring narrowly without discarding pre-existing dirty work.
  Do not drop populated ledger/outbox tables or delete evidence as a code rollback.
  Any future down migration must refuse destructive rollback of populated evidence
  unless an independently approved controlled disposal process is followed.
- A rollback to unenforced routes is a security downgrade requiring owner approval,
  not an automatic availability fix. Keep affected protected operations unavailable
  if required audit/proof infrastructure is broken; N operations remain unaffected.
- Storage/session effects already completed cannot be undone by SQL rollback. Keep
  outstanding intents and append corrections/reconciliation; no false retroactive
  “success” or “failure” mass edits.

## 11. Integration with shared B4 verification

Proposed sequence after design approval:

1. Implement typed event registry/DTO and pure minimization tests. Establish
   transaction-aware append writer, immutable model controls and DB privilege gate.
2. Integrate ActorStepUp and SensitiveMutationDelta from the existing plan; ledger
   receives verification result/method only. No cached proof window; a passed event
   cannot serve as authorization for a later mutation.
3. Scope failure/denial capture to registered B4 actions after normal authorization;
   do not globally log every exception or mutate existing domain records.
4. Integrate locked database-only paths first (archive and grant mutations), then
   account/provisioning/identity/scope/roster and external effects only after their
   audit-retention, session consistency and effect-intent decisions are resolved.
5. Preserve current Google sign-in; no-usable-password denials use verification
   unavailable with a safe explanation. UIM Super Admin owns support, college IT
   receives unresolved cases; neither designation grants password-reset bypasses.
   Exact support contact/recovery remains pending and must not be invented in UI.
6. Obtain new exact isolated-runner/test/reset authorization, verify integration,
   then request separate Git/publication/deployment approvals. None granted here.

This design includes account.created and direct document_grant.created event
contracts because the current task asks for them. Explicitly confirm their runtime
step-up coverage when approving implementation; historical N workflow approvals do
not change merely because their effects can be represented in the ledger.

## 12. Exact proposed source files (none created now)

### Ledger foundation

| Proposed path | Responsibility |
|---|---|
| `database/migrations/<approved_timestamp>_create_security_audit_events_table.php` | Additive ledger DDL/constraints/indexes; timestamp chosen only after approval. No migration artifact now. |
| `app/Models/SecurityAuditEvent.php` | Immutable model/read projections; no mass-request creation, updates, touch or deletes. |
| `app/Enums/SecurityAuditAction.php` | Fixed taxonomy and per-action resource/phase contract. |
| `app/Enums/SecurityAuditOutcome.php` | success/denied/failure vocabulary. |
| `app/Support/SecurityAuditEventData.php` | Typed validated nonsecret payload with size/schema version rules. |
| `app/Services/SecurityAudit.php` | Append-only writer; success transaction assertion, same connection, event references and separate failure append. |
| `app/Services/SecurityAuditContext.php` | Request-scoped UUIDs/actor snapshots; never singleton credential/proof cache or raw Request serializer. |
| `app/Policies/SecurityAuditPolicy.php` | Enforce approved UIM Super Admin / Adviser read population using canonical User identity; viewAny/view/export checks on every future read endpoint; deny application ledger modification/deletion for both. Not manageMembers. |
| `app/Http/Middleware/SecurityAuditRequestContext.php` | Server correlation context and allowlisted denial integration; no automatic input logging. |
| `config/security-audit.php` | Nonsecret event bounds/registry settings and review metadata; no bypass/purge switch. No instantiated support contact. |
| `bootstrap/app.php` | Register scoped middleware/sanitized denial/failure handling; actor_password no-flash/no-trim; no public error disclosure. |

No browser audit UI/export/controller is required for the first writer batch.
Reader routes/exports and audit-access recording need a separate exact manifest
once the new access policy is approved. No retention command/scheduler in first batch.

### Existing mutation integration / new owning services

- `app/Http/Controllers/Admin/MemberAccountController.php` → proposed
  `app/Services/MemberAccountMutations.php` for provision/update/delete and required
  ledger atomicity, preserving validation, policies and existing sync semantics.
- `app/Http/Controllers/Admin/AdministratorController.php` → proposed
  `app/Services/AdministratorScopeMutations.php` for locked scope/event transaction.
- `app/Http/Controllers/Member/ProfileController.php` → proposed
  `app/Services/ProfileMutations.php` for identity/credential/media pointer/event handling.
- `app/Http/Controllers/CouncilRosterController.php` → proposed
  `app/Services/CouncilRosterMutations.php` for R1 only, no identity remapping.
- `app/Http/Controllers/Admin/DocumentController.php` → proposed
  `app/Services/DocumentShareMutations.php` for grant revoke/expiry/create boundaries;
  retain send's current approved-document/recipient rules.
- Modify `app/Services/DocumentVersions.php`, `app/Services/FolderService.php`,
  `app/Services/DocumentRequests.php`, `app/Services/GuestDeliveries.php`,
  `app/Services/CommitteeWorkflowAuthorities.php` to append summaries in owning
  transactions and obtain existing domain event IDs without rewriting event history.
- Proposed shared `app/Services/ActorStepUp.php`,
  `app/Services/SensitiveMutationDelta.php` and `config/actor-step-up.php` plus the
  **exact Form Request/native/modal consumer manifest already in Stage 2 §4** remain
  a separate coordinated B4 implementation slice, not a reason to edit UI here.
- `app/Services/AccountSession.php` and
  `app/Http/Middleware/EnsureActiveSession.php` need reviewed consistency tests/design
  before account/scope release. No session policy change authorized in this task.

### External effects — separate approval dependency

Proposed companion operational table `security_effect_intents` (UUID key, originating
operation/event, allowlisted effect type/target, minimal private managed reference,
pending/running/completed/failure state, retry/lease timestamps). Its mutable state
is not the audit record. Proposed files only if that protocol is approved:

- `database/migrations/<approved_timestamp>_create_security_effect_intents_table.php`
- `app/Models/SecurityEffectIntent.php`
- `app/Services/SecurityEffects.php`
- `app/Jobs/ProcessSecurityEffect.php`

No password, session ID or capability/token material in queued data. Worker grant,
retry/lease reconciliation, cleanup and observability need separate review. No
runtime database grants, deployment config or private storage edited by this design.

## 13. Security and regression test matrix (planned, NOT RUN)

| ID | Test / required result |
|---|---|
| L01 Schema | All required fields/unique IDs/checks/bounds; no user/resource cascade, updated_at or soft-delete columns. Invalid payloads rejected. |
| L02 Append-only | Model update/delete/touch/upsert rejected; raw SQL/bulk mutation denied using actual runtime grants. DDL/TRUNCATE denied. App hooks alone do not pass this gate. |
| L03 Atomic success | For every covered DB handler, force ledger/domain-event insert failure: mutation and success rows roll back together; no successful redirect or external effects. |
| L04 Failure recording | Wrong/missing proof, unavailable local credential, throttle, policy denial; minimal denied event after rollback, no sensitive/resource-state leak or duplicate catch-path events. |
| L05 Store outage | Protected mutation fails closed; bounded redacted alarm, no recursion; explicitly record inability to persist denial while sole store down. N operations not globally blocked. |
| L06 Attribution | Delete/rename actor/target, account cleanup, restore/copy environment: immutable keys/roles/origin stay byte-identical; no hidden FK rewrite/cascade; no old domain record change. |
| L07 Credentials | Actor vs target/new password; existing current_password semantics, whitespace, malformed/null hash, Google-only unavailable, dual-method local proof; no Google reauth/enrollment bypass. |
| L08 Payload privacy | Exact-key allowlist, unknown nested fields, secrets in notes/custom positions/exception strings, headers/URLs/tokens/password hashes/session IDs never serialized; failed validation/old input/log paths safe. |
| L09 Concurrency | Membership expiry/legacy fallback, scope last-Adviser/uniqueness, P2 eligibility, missing-grant/provision upsert races; before/after from locked authoritative state. |
| L10 Retries | DB deadlock retry uses same operation/event identity; no duplicate committed success; duplicate HTTP obeys domain no-op/conflict and fresh verification; no generic exactly-once claim. |
| L11 Unknown commit | Simulate response/commit acknowledgement loss, reconcile by operation; no blind re-execution/false rollback event. |
| L12 Effects | No old-file delete/cache effect before durable intent commit; failure/crash after effect preserves intent; append completed/failed/observed safely; no full-erasure success claim from pointer deletion alone. |
| L13 Sessions | Verify actual session revocation with cached and NULL active ID paths; single-session invariant remains, no proof/session identifier logged. Block dependent release if semantics cannot be established. |
| L14 Domain coexistence | Document soft-archive retains bytes/versions/shares/history; folder delete only permitted scopes, placement pointers distinguished; guest ack invalidation and other grants unaffected; domain event linkage accurate. |
| L15 Access | Approved canonical UIM Super Admin / Adviser read identity allowed; descriptive Adviser labels do not qualify. Legacy Admin/executive/member/guest/unknown denied on list/detail/export/API even with menu/URL tampering. Test each endpoint's server policy, persisted-role changes, export record scope and update/delete/bulk/force-delete denial for both approved reader personas. Reader aliases currently resolve to one stored classification; no fake second-role fixture. Read-audit failure prevents application read; no recursive write loop. |
| L16 Retention | No purge exists by default; after later approval test 12-calendar-month boundary, holds, category rules, backup/restore continuity and disposal authorization independently. |
| L17 Coverage | A1/A5/A2/A3/P1/P2/R1/F1/F2/D1/G1–G6/I1/I2/M1 plus explicitly approved grant creation; CMS/N/remapping and ordinary Google sign-in unchanged. |

Proposed test files: `tests/Unit/SecurityAuditEventDataTest.php`,
`tests/Feature/SecurityAuditTest.php`, `tests/Feature/SecurityAuditCoverageTest.php`,
`tests/Feature/SecurityEffectsTest.php` (effect protocol only), and
`tests/browser/security-audit-source.test.mjs` (architecture guard, not runtime proof).
Extend existing MemberAccountsTest, AdministratorSafeguardsTest, FolderDmsTest,
PersonalFolderTest, DocumentWorkflowTest, GuestDeliveryTest, ProfilePhotoTest and
GuestEligibilityTest under `tests/Feature/` without weakening earlier assertions.
UI/step-up tests remain as planned in Stage 2, with separate browser-write authority.

None run here. Database-backed tests require a new exact runner selection/reset
approval and fresh independent target/grants/configuration/isolation/flock preflight
from the current handoff. Runtime grant tests need distinct least-privilege writer,
reader and migration identities; do not use the QA schema owner's success as proof
of web-runtime restrictions. No direct PHPUnit/migrate shortcut or production probes.

## 14. Risks, alternatives and unresolved decisions

| Priority | Risk / decision needed |
|---|---|
| High | Missing durable account/credential/privilege events and pretransaction side effects remain source gaps; no enforcement or acceptance from this document. |
| High | Runtime schema/global UPDATE/DELETE/DDL grants can defeat append-only; deployed grants and MySQL durability unverified. Require approved operational preflight before rollout. |
| High | Existing account deletion destroys folder history; institution must decide retention-compatible behavior without silently changing existing audit retention. New summary alone cannot repair lost detail. |
| High | Session/cache revocation and external storage cannot share DB atomicity; reviewed fail-closed session design and effect-intent/reconciliation acceptance are release dependencies. |
| Medium | Stable IDs, roles and relationships are still personal/security-sensitive data. Restricted readers, minimization and institution-approved 12-month proposal/holds required. |
| Medium | Sole-store outage loses denial telemetry even while mutations fail closed; accepted loss/secondary sink and volume controls need approval. |
| Medium | Correlation/UUID uniqueness is not request idempotency or cryptographic tamper detection. Do not overclaim either. |
| Medium | Google-only privileged actors may have no protected mutation/recovery path; ownership/escalation set, channel/procedure pending. Do not introduce a bypass for availability. |
| Open | Account provisioning and direct grant creation included in design; confirm runtime step-up integration scope explicitly when approving implementation. |

Alternatives considered: reuse DocumentActivity (rejected for unrelated account
semantics/retention), ordinary file logs (rejected as required transactional audit),
separate database/connection (rejected for synchronous atomic success guarantee),
external SIEM/WORM/anchored hashes (optional defense/custody, not a replacement for
same-transaction durable intent/success; requires separately approved infrastructure).
Do not add a global serialized hash chain that creates a write bottleneck or claim
unanchored per-row hashes detect a privileged attacker rewriting the database.

## 15. Approval checklist and stop boundary

- [ ] Approve dedicated ledger schema, immutable **non-FK** attribution, minimal
  event shapes/taxonomy and same-connection atomic-success requirement.
- [ ] Approve prospective source/test manifest and covered operation groups,
  explicitly including account provisioning/direct grant creation if runtime gates
  are desired; retain CMS/remapping/N exclusions.
- [x] Reader population approved: **UIM Super Admin and Adviser**, read-only via
  server policy on every list/detail/export/API path. Current model maps both labels
  to admin + admin_role=adviser; no title-based or all-admin expansion, no ledger edits/deletes.
- [ ] Approve remaining database privilege enforcement/operator separation and
  durable failure/denial capture limits; verify policy implementation separately.
  If a distinct non-Super-Admin Adviser is intended, specify its trusted identity
  mapping before implementing that additional reader path.
- [ ] Review **12-month retention proposal** with institutional/privacy/legal owner;
  resolve holds, erasure/records obligations, read/export/backup handling and disposal.
  Approval of the ledger does not automatically approve any purge schedule.
- [ ] Resolve account-delete history retention and session-revocation consistency
  before those integrations; approve external-effect protocol or leave them blocked.
- [ ] Confirm exact support contact channel/verified recovery procedure separately;
  preserve approved UIM Super Admin → authorized college IT escalation and fail closed.
- [ ] Separately authorize migration creation/execution, DB grant changes, isolated
  exact-runner tests, Git publication and deployment when each is ready. None now.

**STOP: request explicit approval before implementing the ledger or B4 runtime
protection.** B3 persistence/B4 security acceptance and Phase 8 completion remain
ungranted. This task only creates this design and updates progress/status docs.

### Verification record for this design task

Source/migration/policy/transaction inspection and Graphify query only; no DB queries,
logs/credentials/private storage, app boot, browser actions, tests/build/Pint,
migrations/seeds/resets, domain record changes, staging/commit/push or deployment.
Documentation checks passed: 15 required numbered sections, whitespace and local
Markdown links across the four task files; scoped `git diff --check` also passed.
Scoped status/diff were inspected. All 16 pre-existing source/test/other-document
files in the preservation baseline remained byte-identical; the baseline is outside
the repository. No landing asset or generated graph output was edited by this task.
