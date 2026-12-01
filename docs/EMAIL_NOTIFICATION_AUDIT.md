# Phase 8.11.1 — Email notification audit

**29 November 2026 · Phase 8.11.1 audit recorded; owner review pending.**
**Documentation only · No implementation acceptance · Production NO-GO.**

**Subsequent authorized source continuation:** 8.11.2 and prerequisite 8.11.7 foundations
are recorded in [EMAIL_NOTIFICATION_IMPLEMENTATION.md](EMAIL_NOTIFICATION_IMPLEMENTATION.md).
This audit remains a dated source snapshot, including original line anchors and gaps;
EN-03/EN-10 now have source corrections, not database/runtime acceptance. Earlier
audit-only authorization/stop statements below describe that original scope.

## Audit work plan

- [x] Inspect infrastructure, workflow owners, policy boundaries and legacy guest dependencies.
- [x] Verify provider documentation and distinguish published capabilities from account evidence.
- [x] Record event matrix, architecture, privacy controls, test strategy and proposed roadmap.
- [x] Review documentation changes and stop before Phase 8.11.2.

Only source/documentation discovery is authorized. No application boot, database access,
private configuration inspection, tests, migrations, mail, infrastructure or deployment.
Existing uncommitted work is preserved. The configured Graphify graph
`graphify-analysis/graphify-out/2026-11-11/graph.json` was absent; direct source inspection
is used instead, without regeneration. Existing `docs_dev/` planning files belong to
other work and are not overwritten; this document holds this audit's plan and findings.

## Findings log

- Existing status documents preserve H5 named automated acceptance; H6/provider/manual
  acceptance remains separately gated. Phase 8.11 must not supersede H0–H7 or Phase 8.10.
- Working tree contains extensive pre-existing changes, including workflow source and
  documentation; audit the current files, not just the committed baseline.

## 1. Executive assessment

**Blocking decisions and gaps come first:**

1. **EN-01 — Requirement/source conflict:** no-guests is the new requirement, not the
   current runtime behavior. Public capability downloads/receipts and a signed Google
   Forms import still exist. Cleanup needs a separate owner-approved transition and
   retention plan; no guest email integration is proposed. See [guest audit](LEGACY_GUEST_FUNCTIONALITY_AUDIT.md).
2. **EN-02 — Email audience is not yet safe to enable:** existing committee-wide
   database notification helpers must not simply acquire a mail channel. Committee
   requests fall back to broadcasting when their participant IDs reduce to empty;
   removed assignees are not re-authorized before notification. Account addresses are
   syntactically validated, but ownership verification is not generally enforced.
3. **EN-03 — Delivery reliability is incomplete:** after-commit dispatch exists, but
   no durable internal email intent/deduplication/delivery record, user preference
   model or worker-time resource authorization was found in the inspected source.
   Post-commit queue insertion failure can escape some existing workflow callbacks.
4. **EN-04 — Hosting is conditional:** published SMTP/cron support is not purchased-
   account acceptance. H1 remains BLOCKED in the 24 November capability report;
   SMTP quota, CLI limits/locks and written DMS storage permission remain open.
5. **EN-05 — Missing workflows are not permission to add them:** account invitation,
   activation, self-service reset, verification and account suspension/reactivation
   have no implemented routes here. Do not invent email triggers for them.
6. **EN-06 — Existing privacy contract:** `NotificationPrivacyTest.php:60–69` expressly
   pins internal notifications to database-only pending transport/preferences. Future
   implementation needs an approved contract change with stronger negative tests,
   not deletion of this safeguard. Nothing was changed or closed in this audit.

**Recommended fit:** extend Laravel Notifications and existing service-owned transition
points; retain the in-app inbox. Add a small same-database delivery-intent/outbox only
for email, with unique per-event/per-recipient keys, bounded cron processing and
delivery-time eligibility checks. No Redis, Supervisor, new service or VPS is needed.
SMTP is the lowest-dependency option; provider selection is not approved.

### Deliverables

- [Event matrix](EMAIL_NOTIFICATION_MATRIX.md): actual triggers versus proposed audiences.
- [Architecture and hosting/design assessment](EMAIL_NOTIFICATION_ARCHITECTURE.md).
- [Security and privacy](EMAIL_NOTIFICATION_SECURITY.md).
- [Testing and acceptance plan](EMAIL_NOTIFICATION_TEST_PLAN.md).
- [Proposed Phase 8.11 roadmap](EMAIL_NOTIFICATION_ROADMAP.md).
- [Legacy guest inventory and cleanup proposal](LEGACY_GUEST_FUNCTIONALITY_AUDIT.md).

## 2. Evidence method and limits

**Verified source facts** below mean current file contents, not observed runtime.
**Proposed** means design advice requiring approval. **TODO: verify** marks account,
mailbox, data-volume or runtime evidence unavailable in this read-only scope.
No `.env*`, credentials, private storage, runtime logs, DB data or UAT passwords were
read. Configuration references below are PHP source defaults, not effective settings.
`composer.lock` records Laravel **13.37.0**, Socialite **5.31.0**, Symfony Mailer
**8.1.7**, PHPUnit **12.5.38**; `composer.json:9–12` permits PHP ^8.4.1/Laravel ^13.17.
No optional Resend/Brevo/Postmark/Mailgun/AWS mail client package was found in the lock.
Version-specific Laravel 13 notification/queue/mail guidance was consulted through
Boost documentation search; no application-info, database or Artisan command was run.

Skills consulted: planning, Laravel best practices (events/notifications, queues,
mail), software architecture, Graphify, database design, OWASP security and testing
best practices, UI/UX Pro Max. Their relevant principles inform the proposals; no UI,
schema, mail template or application implementation was generated.

Discovery errors: initial guessed paths `app/Services/UatEnvironment.php`,
`ProtectedGrantChanges.php`, `PruneOrphanDocuments.php` and
`app/Http/Requests/Admin/UpdateMemberAccountRequest.php` did not exist. Targeted
lookups identified `app/Console/Commands/UatEnvironment.php`, `ProtectedAccessChanges`
and `PruneDocumentOrphans`, plus `app/Http/Requests/UpdateMemberAccountRequest.php`;
no failed operational command or retry occurred.

## 3. Infrastructure inventory

| Component | Verified current source | Reuse / gap |
|---|---|---|
| Notifiable account | `app/Models/User.php:15–34`, `activeCommitteeAssignments():106`, `committeeKeys():128` | Reuse account IDs and persisted assignment expiry. No global active/suspended account flag found in user model/migrations inspected. A roster `active` flag is not account status. |
| Internal queued notifications | `app/Notifications/{DocumentWorkflowUpdated,CommitteeRequestUpdated,RequestReceived,RequestDecided,OfferReceived,AdminSendReceived,ShareExpiring}.php` | Seven implement ShouldQueue, use queue `notifications` and afterCommit; all return database channel only. Backoff generally 5/30/120 seconds. |
| Synchronous notifications | `RequestShareStatus.php:7–20`, `GuestDeliveryFailed.php` | Database-only; RequestShareStatus has no ShouldQueue/afterCommit. Do not apply queued semantics to it by assumption. |
| Legacy guest notification | `GuestRequestUpdated.php` | Queued database channel; guest-only, exclude from new mail scope. Together with the two above, ten notification class files exist. |
| Mailables / templates | Six classes in `app/Mail/`, six matching Blade files in `resources/views/emails/` | ContactMessage, CommitteeRequestDecisionMail, GuestStatusMail, GuestTrackingNumberAssignedMail, GuestDeliveryMail, GuestAcknowledgementMail. Markdown views provide framework HTML/text rendering; no project-branded shared mail theme found. |
| Existing member-related email | `CommitteeRequests::notifyRequesterOfDecision():809–824`; `CommitteeRequestDecisionMail.php:13–46` | Queues after commit to stored `requester_email`, primarily imported rows; internal create does not populate that field. Not a registered-user recipient resolver. Reuses reference/status but includes declined notes. |
| Public contact | `ContactController::store():13–35`, `ContactMessage.php:14–44` | Queued to a contactable CouncilContact, not a User; public sender becomes Reply-To. Separate product decision under no-guests operational policy; not operational notification infrastructure. |
| Jobs | `app/Jobs/SendGuestDelivery.php:18–94`, `SendGuestAcknowledgement.php:17–64` | Only two app job files discovered; encrypted, after-commit, one attempt, 60-second timeout, sanitized failure activity. Guest capability semantics are NOT reusable for member links. |
| Events/listeners/observers | No app Events/Listeners/Observers files found; `AppServiceProvider.php:19–69`, `bootstrap/providers.php` | Services call notifications directly; activity/authority-event models are DB records, not dispatched Laravel domain events. Do not introduce blanket model observers. |
| Queue | `config/queue.php:16–48,127–130` | PHP fallback is **sync**, stale comment recommends Redis; intended Hostinger profile is database. Database `retry_after=180`, `after_commit=false`: explicit afterCommit matters. No effective settings inspected. |
| Failed jobs | `0001_01_01_000002_create_jobs_table.php:14–46` | Existing jobs/job_batches/failed_jobs, UUID failure driver. Generic payload/exception storage is not a sanitized delivery log. No internal-email failure handler or scheduled failed-job pruning found in routes/console. |
| Inbox / bell | `NotificationController.php:16–46`, `AppServiceProvider.php:37–53`, `PortalIndicators` | Owner-scoped read/read-all, history pagination, shared bell indicators; preserve read state. This does not establish present-day authorization of stale payloads. |
| Notification schema | `2026_10_10_000009_create_notifications_table.php`; owner/read index in `2026_10_10_000013_add_peak_query_indexes.php:27–28` | Reuse for in-app only; no email delivery status or preference schema found. |
| Scheduling | `routes/console.php:15–25` | Daily shares:expire, hourly guest-deliveries:expire, daily storage housekeeping/orphan pruning, dedicated scheduler cache. No folder-expiry notification schedule or email outbox sweep. |
| Shared-host worker | `scripts/hostinger/cron-queue-worker.sh:8–42`, `cron-scheduler.sh:8–25` | Reuse locked bounded database worker for notifications/default and bounded schedule:run. Binaries, signal behavior and actual cadence need H6 evidence. |
| Transport | `config/mail.php:17,40–49,73–98,113–116` | SMTP/log/array/configured vendor stubs exist; SMTP timeout is null, default From placeholder; failover smtp→log must not count as email delivered. No actual SMTP/API integration verified. |
| QA safety | `scripts/uat.php:55`, `UatEnvironment.php:20–46`, `NotificationPrivacyTest.php:60–101` | UAT wrapper selects array mailer; UatEnvironment has no independent mail safety check. Need a worker-level nonproduction transport/recipient deny boundary, not reliance on defaults. |

## 4. Actual account/security workflows

| Workflow | Verified owner and behavior | Email requirement / boundary |
|---|---|---|
| Create member | `Admin/MemberAccountController::store():92–128`; validate email unique, hash supplied password, create User, sync assignments, optional public portrait | Welcome-only proposal; never mail supplied password. Creation/assignment/photo is not one explicit encompassing transaction. A5 provisioning remains a separate unresolved policy/security gate. |
| Activate/invite/register | No corresponding route in `routes/web.php:63–81,179–188` | Not applicable; no pending-invitation/activation state or public registration. All members are pre-registered by requirement. |
| Google sign-in | `Auth/GoogleController::callback():76–115`, identity validation `:125–137` | Existing User only; verified hosted-domain Google claim, no auto-registration. Does not implement Laravel verification for all accounts. |
| Password reset | `config/auth.php:95–101`; token table in base users migration `:24–28`; no forgot/reset routes in web.php | Framework plumbing only; self-service reset absent. Adding reset requires explicit auth scope, not merely email configuration. |
| Password change / admin credential replacement | `ProfileController::updatePassword():69–77` → `ProtectedProfileChanges::password():34–52`; `MemberAccountChanges::update():65–104` | Proposed mandatory security alert after actual persisted change; existing actor proof/audit stays intact; no credential value. |
| Email change | `ProfileController::update():32–43` → `ProtectedProfileChanges::update():19–31`; admin update `MemberAccountChanges:65–104`; `UpdateMemberAccountRequest` | Syntax/uniqueness and proof, no email ownership challenge/reset of verification shown. Old-address security alert and new-address generic confirmation require policy approval. Ordinary operational sends to unverified new addresses must fail closed. |
| Suspension/reactivation | No user-level status/state routes found | Assignment deactivation/expiry removes committee eligibility, not login suspension. CouncilRosterEntry.active is a separate legacy/import eligibility record. No suspension emails or inferred active flag. |
| Membership / admin scope / authority changes | `MemberAccountChanges:60–104`; `ProtectedAdministration::scope():64–107`; `ProtectedAccessChanges::authorities():69–100` | Persisted-delta security alerts proposed. Scope update revokes session even on no-op; that is not a new scope-change email. |
| Delete member | `ProtectedAdministration::deleteMember():20–61` | Existing protected deletion with required audit and post-commit cleanup. Default proposal: no email to deleted account; any final notice requires approved minimal address retention and purpose. |

## 5. Actual document, folder and committee workflows

### Documents and access requests

- `DocumentWorkflow::uploadDraft` creates a private draft/version; copying from rejected
  source has transaction-bound provenance and contained after-commit notification
  (`:90–99`). Draft upload itself is not submission. `DocumentVersions::createRevision`
  and its notification at `:156` are separate from approval.
- `DocumentWorkflow::transition():234–307` locks/rechecks status, records history and
  activity, calls notification routing, then marks approved version/delivers prepared
  request documents. New member path: draft/revision_required → pending_review
  (selected Committee Member) → pending_approval (eligible configured FO) → approved.
  Reviewer can return revision_required; FO can return pending_review or reject.
  Adviser override has explicit checks (`:362–378`). Existing legacy paths stay intact.
- `notifyForTransition():465–558` selects assigned reviewer, eligible Project Heads/
  FOs or Adviser fallback, or uploader; it is narrower than a whole committee.
  Document approval has no single stored approval assignee like CommitteeRequest:
  use the currently eligible configured decision-makers, not an invented assignee.
- `DocumentRequests::createRequest():33–72`, approve/acceptOffer/decline/cancel
  (`:127–324`) implement **separate** cross-committee request/offer decisions, not
  CommitteeRequest's three-stage chain. `createOffer():83–117` has no enclosing
  transaction in that method; partial creation/activity/dispatch failures need review
  before durable email capture is added.
- Access approval immediately records delivered_at plus expiring version-bound grants;
  receipt acknowledgement is a separate authenticated action (`acknowledge():482–503`).
  Preparation may be delivered when document approval completes (`:506–519`).
- Admin Send `Admin/DocumentController::share():345–416` shares approved documents to
  selected committees/executives, skips already-active grants and database notifications
  for those skips. Revocation/expiry uses `ProtectedDocumentShares` and does not send
  a notification today. Requests' comments/recovery/grant updates retain domain activity.
- `ExpireShares::handle():29–112` uses a row lock and activity checks bound to
  share_id + expires_at cycle; reminder and request-lapse database notices already
  exist. `RequestShareStatus` is synchronous inside this transaction; queued mail
  cannot be bolted onto it without explicit commit handling.
- **EN-10 — revision notification failure boundary:**
  `DocumentVersions::createRevision():91–170` sends the queued database notification
  inside the transaction callback, while an outer catch unconditionally deletes the
  new stored file when transaction() throws. Because notification afterCommit queue
  insertion can itself fail after commit, that cleanup boundary needs focused
  failure-injection review before email integration. Source hazard verified; actual
  runtime occurrence/data loss **TODO: verify** on an approved isolated target. Do not
  claim the B6 uploadDraft containment automatically covers revision creation.

### Folders

`FolderController::grant/revokeGrant():254–293` wraps existing grant mutations in
ProtectedAccessChanges/ProtectedAction. `FolderService::grant():509–567` upserts a
user/committee grant with expiry and activity; revocation deletes the row with activity
(`:570–591`). **Only Council Shared root** is grantable
(`FolderAccess::canGrant():146–150`), not arbitrary private committee folders.
No acceptance handshake exists. `FolderGrant::active()/isActive():58–67` derives
expiration at read time; no folder-expiry job/notification exists. Cross-committee
access is via explicit Council Shared grants, not unrestricted committee-folder
sharing. Folder access never implies document access (`FolderAccess:9–14`).

### Committee requests

Source: `CommitteeRequests.php`, `CommitteeRequest.php:17–49`,
`CommitteeRequestPolicy.php:24–183`, member controller `:180–325`, admin routes.

| Transition/action | Actual implementation | Current notification |
|---|---|---|
| Create | `create():117–179`: member internal draft; scope-bypass admin starts submitted; status pending | No notification on create |
| Draft edit | `updateDraft():73–95`: creator-only, row-locked, revision-checked allowed field delta, draft_updated activity | None; no email recommended |
| PH submission | `submitForReview():246–288`: selects distinct active Member reviewer, committee_review | Creator + reviewer IDs excluding actor |
| Legacy/import claim | `claimReview():291–322`: submitted → review, eligible PH claims | Creator/assigned reviewer except actor |
| Review complete | `completeReview():325–386`: committee_review/review → approval; named eligible FO and assignment snapshot; actor separation | Creator + named FO except actor |
| Decision | `recordFinalDecision():389–427`: approved/**declined**, workflow_stage null | Creator + reviewer (not every participant); stored requester email if populated |
| Clarification | `addComment():717–763`: clarification during approval returns to committee_review for new internal chain, otherwise review; clears approval assignment/review fields | Creator + reviewer; no distinct revision_required state |
| Reviewer reassign | `assign():632–681`: Adviser-only for new Member-review stage, specific eligible reviewer, no-op returns | Creator + old/new assignee; fallback broadcast risk |
| FO reassign / override | `reassignApprovalAuthority():430–476`, `emergencyOverride():479–518`: Adviser, reason, explicit stage/separation checks | Old/new FO or creator/reviewer; external requester decision mail for override |
| Deadline/comment | `updateDeadline():684–714`, `addComment():717–763` | Creator + reviewer (FO is not generally included by notifyParticipants) |
| Cancel | `cancel():521–544`: pending → cancelled, creator or Adviser | None; not deletion |
| Complete | `complete():766–792`: only approved + completed_at null; sets completed_at, status stays approved | Creator + reviewer |
| Remarks/linked fulfillment | `updateSecretariatRemarks():555–564`, `linkDocumentFulfillment():98–114` | Activity only; linkage does not transition either request |

Thus the expected PH → Member → FO → completion is supported **for new internal
member requests**, not all imported/admin-created/historical rows. Rejection is called
`declined`. Completion is a timestamp, not a new status. Cancellation is not hard
deletion; restore/forceDelete remain denied. No new workflow states are proposed.

## 6. Prioritized reusable assets and missing pieces

Reuse service-owned transition/history IDs, policies/scopes, committee authority
helpers, account Notifiable, inbox/bell, Markdown mail pipeline, database jobs/failure
tables and Hostinger bounded-worker wrappers. Do not reuse guest capabilities/tokens
or guest mail destination snapshots for authenticated member notifications.

Missing: approved event/channel policy; narrow document-request/folder committee
responsibility selection (those models have no email-responsible officer field);
operational opt-in preferences; address ownership handling; durable per-recipient email
intents/outcome records; duplicate/ambiguous-send controls; sanitized failure recovery;
delivery-time eligibility; branding; external-egress guards in every QA worker; measured
host capacity and mailbox/DNS evidence. Proposed schema and trade-offs are in architecture.

## 7. Decisions and blockers for the next phase

- Approve matrix defaults and which alerts are mandatory security versus optional
  operational; approve optional-email consent/preference scope and address-verification policy.
- Choose a narrow accountable role/contact for unassigned document requests/offers and
  committee folder grants; if none is defined, leave email disabled, do not broadcast.
- Approve small durable outbox/unique constraints, retention and persistence-failure
  behavior; accept SMTP's unavoidable ambiguous-delivery boundary or a provider with
  bounded idempotency support. No claim of exactly-once delivery.
- Resolve legacy guest retirement: stop new intake and guest sends through a separately
  reviewed change, preserve history/capability disposition and queued messages. Do not
  associate historical imports to accounts by email alone.
- Confirm public contact disposition; no new guest-request/contact email expansion.
- Owner controls provider account/domain, quota/budget, privacy terms, mailbox and DNS;
  no paid service or signup is selected here. Supply H1 evidence, preserve H6 approval gate.
- Account invitation/reset/verification/suspension are separate feature decisions; no
  password email, activation link or authentication bypass is acceptable.

## 8. Files inspected and documentation changes

Direct reads/searches covered the source owners and line ranges cited above and in the
companion matrix/security/guest audit; configuration `mail`, `queue`, `auth`,
`committees`; `routes/{web,api,console}.php`; `composer.{json,lock}`;
`app/Providers/AppServiceProvider.php`; user/folder/request models and policies;
notification/mail/job files; users/jobs/notifications/guest/import/version migration
definitions; `NotificationPrivacyTest`, `DeploymentConfigTest` and targeted Feature
guest/import/workspace test references; `scripts/uat.php`; Hostinger cron wrappers;
public/login/portal branding sources cited in architecture. Searches, not execution,
identified regression owners. Framework `NotificationSender` and
`SendQueuedNotifications` source confirms shouldSend/viaQueues/afterCommit support.
No installed-runtime version or database-schema observation is claimed.

Project references: AGENTS.md; docs README/ARCHITECTURE/PROJECT_STATUS;
agents directory/roles/security/QA guides; phase8-ui-progress; UIM_IMPROVEMENT_ROADMAP;
HOSTINGER_IMPLEMENTATION_PLAN; E2_HOSTINGER_TRANSITION_REPORT;
H1 checklist and 24 November production-readiness capability report. Older architectural
claims (Laravel 13.35, all queues database by fallback, all notifications queued,
public guest forms, resident worker, no detail routes) do not override current source.

Documentation authored: the seven linked EMAIL_NOTIFICATION/LEGACY_GUEST files.
Navigation additions only: `docs/README.md`, `docs/UIM_IMPROVEMENT_ROADMAP.md`,
`docs/PROJECT_STATUS.md`. Existing status prose and unrelated uncommitted changes
are retained. No application/runtime invariant was changed; future enforcement is
specified in the test plan and remains an acceptance gate, not a passing test.

## 9. Completion record and mandatory stop

Audit deliverables are recorded for review; this does **not** accept email delivery,
guest retirement, any new schema or provider suitability on the purchased account.
No Pint, build, tests, browser, app boot, migration, SQL, mail or deployment was run
(documentation-only scope). Documentation paths/citations and authored changes were
reviewed from source. A read-only documentation consistency check confirmed seven
deliverables, **61 unique event IDs**, 14 fields per matrix row, valid local document
links and referenced focused Feature-test file paths. This is not an application test.
No previous finding or acceptance gate is closed by this work.
H5's historical named acceptance remains preserved; H1/H6 and release obligations
remain open. **Production stays NO-GO.**

**Exact next phase: 8.11.2 — Notification architecture and provider configuration, only
after explicit authorization naming source/configuration work versus any later live
provider operations. Stop here; no automatic implementation.**
