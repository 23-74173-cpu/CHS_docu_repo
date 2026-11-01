# Phase 7 Security and Performance Verification

## Final technical acceptance — 1 November 2026

**MASTER PHASE 7 — TECHNICAL PASS.** The previously refused MySQL endpoint
was unavailable when the first continuation attempted preflight. After the
QA container restart, the container/image, handoff ownership and restrictive
mode, loopback endpoint, exact disposable PHPUnit schema/account, MySQL
UUID/version, schema inventory, cached-config safeguard, and schema-scoped
grants were verified in the same local shell as the read-only
`scripts/qa/preflight.sh`; preflight passed. The six affected suites and full
guarded regression were then executed through `scripts/qa/test-phpunit.sh`.
The runner reset only `disposable PHPUnit schema`, with the user's explicit
authorization; no protected schema, persistent browser fixture, or retained
Phase 2 resource was targeted.

| # | Frozen technical acceptance requirement | Executable evidence | Result |
|---:|---|---|---|
| 1 | QA identity and guarded execution | Current read-only preflight verified target identity and grants; six focused suites passed 81 tests/673 assertions; full guarded regression passed 636 tests (635 passed, 1 intentional skip, 0 failures, 0 errors; 6,293 assertions). | PASS |
| 2 | Committee-request audit events, actor attribution, event counts, denial/replay behavior | `CommitteeRequestsTest`, `Phase3BWorkflowTest`, `CommitteeImportTest`, and `Phase3BConcurrencyTest` cover submission, review start/completion, assignment/reassignment, emergency override, remarks, decision/replay, and single-winner race activity. | PASS |
| 3 | Blocked document delivery preserves authorization and state | `DocumentFulfillmentTest::test_prepared_restricted_or_missing_document_never_delivers_and_stale_owners_cannot_extend` asserts `delivery_blocked` actor/request attribution, no successful share/approval events, unchanged document/request/share state, and binary preservation/continued absence for restricted, missing-file, and unauthorized actor cases. | PASS |
| 4 | Denied document revisions preserve metadata, versions, activity, and private files | `PhaseFourVersioningTest::test_member_cannot_retrieve_another_committees_document_version` snapshots document attributes, ordered version rows, activities, and all private file bytes around cross-committee, revoked-assignment/stale-session, and invalid blocked-file revision attempts. | PASS |
| 5 | Cross-account data isolation for search, counts, tasks, metadata, IDs, downloads, and exports | `PhaseFiveSearchTasksTest`, `Phase7ClosureSecurityTest`, and `PhaseSixExportTest` exercise independent committee users, scoped search/result counts and metadata, task visibility after switch/revocation, foreign direct document/version IDs and downloads, and member export denial. | PASS |
| 6 | Existing concurrency, replay, lock/retry/timeout evidence remains valid | Separate MySQL workers and prior controlled lock tests verify one winning transition, no duplicate audit/history, stale/replay rejection, observed waits/retries, timeout behavior, and preservation after failure. No workflow implementation changed. | PASS |
| 7 | Performance and authenticated browser evidence remains applicable | Existing bounded 5,000-document/export/query measurements and 100 responsive browser checks remain recorded; only tests/docs changed, so browser re-execution was not required. No SLO or production claim is made. | PASS for recorded synthetic scope |
| 8 | Governance, retention, operational thresholds, production readiness | Council/client acceptance, retention/purge authority, severity/performance thresholds, deployment authorization, and the historical direct Artisan database target are not test claims. | Separate pending decisions / historical limitation |

### Execution notes and root-cause findings

- The previous `Connection refused` was an unavailable MySQL endpoint; the
  documented QA container restart resolved it. Current exact identity and
  grants passed preflight.
- The focused run passed 81/81 tests with 673 assertions. The first focused
  attempt exposed a misplaced override assertion (moved to the override test),
  an invalid-file fixture that was actually allowed `.txt` (changed to blocked
  `.php`), and a test referencing a nonexistent temporary directory (changed
  to `sys_get_temp_dir()`). That initial focused run was 81 tests: 78 passed,
  2 failed, 1 errored, and 642 assertions. After these test-fixture/assertion
  corrections, the six focused suites passed 81/81 with 673 assertions.
- The first full-suite attempt omitted `UIM_UNIFIED_QA=1`: 636 tests, 615
  passed, 1 skipped, 8 failed, 12 errors, and 6,091 assertions; the failures
  were UAT/demo seeder authorization guards. With the documented flag set,
  the full suite passed: 636 tests, 635 passed, 1 intentional skip, no failures
  or errors, and 6,293 assertions. This was invocation configuration, not an
  application defect.
- PHP syntax, targeted Pint, and `git diff --check` passed. No application
  implementation or browser-facing code changed. No confirmed application
  defect remains in the frozen technical scope.
- Historical direct Artisan execution (3 tests/12 assertions) remains
  **UNVERIFIED** because its database target was never recorded; it does not
  supersede or invalidate the current guarded run.

Council/client sign-off, retention/purge policy, severity and performance
thresholds, and production deployment authorization remain open organizational
decisions. They do not alter this technical verdict.

## Historical blocked attempt — superseded by final acceptance

The following records the failed preflight state before the QA service was
restarted. Its `PARTIAL / BLOCKED`, `NOT VERIFIED`, and “resume” statements
apply only to that attempt. They are not current status: the current verdict
and completed verification are in the final acceptance section above.

The approved private handoff file's owner and restrictive permissions passed
local metadata checks. The local guarded shell selected the documented
disposable PHPUnit schema and its scoped account, with testing mode, the
expected loopback endpoint, explicit migration
and test flags, cleared URL/socket overrides, and a fresh QA-specific config
cache path. The read-only `scripts/qa/preflight.sh` attempt then failed with
`SQLSTATE[HY000] [2002] Connection refused`.

The connection failure occurred before database identity, schema inventory,
UUID, or grants could be verified. The separate grant-scope check and
`scripts/qa/test-phpunit.sh` were therefore not run; no migration or test
execution occurred. **This attempt verified 0 tests and 0 assertions.** No
protected, persistent, or disposable database was changed by this attempt.
The prior 635-test/6,227-assertion full regression, 65-test/566-assertion
focused run, 100 browser checks, and recorded concurrency/performance
measurements remain historical verified evidence only.

PHP syntax checks and targeted Pint formatting checks passed for the six
affected test files. The worktree contains additional committee-request event
and actor assertions, blocked-delivery state/audit assertions, denied revision
state snapshots (cross-committee, revoked assignment, and invalid upload),
and stronger cross-account search/count/direct-ID/download assertions. These
are **NOT VERIFIED** until the guarded focused suites and final regression
complete successfully. No application defect is confirmed from the blocked
run, and no technical acceptance upgrade is justified.

**Technical verdict: PARTIAL / BLOCKED on QA availability.** Resume only after
the approved endpoint is available and the exact identity and least-privilege
grant checks pass. Preserve the historical direct Artisan limitation below.

## Historical verified acceptance run — superseded

The latest guarded run supplements, but does not erase, the historical
checkpoints below. The private QA handoff was used only in local guarded
runner processes. Exact identity preflights passed for the
`disposable PHPUnit schema` and `disposable browser-write schema`.
The PHPUnit runner reset only its approved disposable schema. The
responsive browser script verified the already-migrated browser-write target,
seeded unique synthetic accounts, and removed those accounts; it did not run
a database reset or migration. Protected schemas, persistent browser
fixtures, retained Phase 2 resources, and repository private storage were
not targeted.

| Requirement | Evidence at that historical checkpoint | Historical result | Gap at that checkpoint |
|---|---|---|---|
| Focused affected suites | Guarded run after audit assertions: 65 tests, 65 passed, 566 assertions across `RequestsTest`, `DocumentsTest`, `DocumentWorkflowTest`, and `PhaseFourVersioningTest` | PASS | The previously verified 103-test/683-assertion batch remains historical focused evidence; neither batch is a complete route/action cross-product |
| Full PHP regression | Final guarded full suite: 635 tests, 634 passed, 1 intentional skip, 0 failures/errors, 6,227 assertions | PASS | Historical direct Artisan result remains unverified |
| Guest grant expiry/revocation | `guest-delivery.download`: denied expired/revoked links preserve grant download count and delivery activities; successful revocation records actor/reason | PASS for tested guest-grant paths | Other guest-request operations and all audit contracts are not exhaustively mapped |
| Historical version access/audit | Pinned-version direct-ID access succeeds only for the entitled recipient; unpinned newer version is forbidden without another event; cross-committee version ID is not found | PASS for these version paths | Other role, stale-grant, and history combinations remain |
| Committee switch and assignment revocation | Search results/counts follow active committee; after assignment revocation, inaccessible record direct ID is not found and persisted document state is unchanged | PASS for tested path | Cross-user disclosure across all record families/endpoints remains |
| Export audit behavior | Successful admin export records `EXPORTED` totals; forbidden member export adds no export event | PASS for tested export contract | Other export routes/denial modes are not exhaustively covered |
| Replay/race and lock behavior | Separate MySQL workers: duplicate decision had one accepted transition, one history row and one audit row; competing stale decision produced one winner; held-lock release observed 2 waits, exhausted retry observed 3 waits and MySQL 1205 after ~3.02 s with state preserved | PASS for controlled document cases | Does not establish system-wide lock distributions or cover every workflow family |
| Responsive authenticated browser | 100 checks across member/admin dashboard, Documents Workspace and search at 320, 390, 768, 1024 and 1440 px; keyboard sidebar/dialog checks, focus return, HTTP 200, visible main content, no horizontal overflow or uncaught page errors | PASS for tested routes/viewports | Other modules, browsers, assistive technologies, real devices and network conditions remain untested |
| Route/action audit completeness | New assertions cover request comments, grant extension/revocation, offer/request decisions, document upload/revision and workflow returns/rejection; earlier folder, guest, export, and race evidence is retained | PARTIAL | Committee-request `review_started`, `review_completed`, `approval_reassigned`, `approval_override`, `assigned`, and `remarks_updated` event contracts still lack direct assertions; `delivery_blocked` also lacks a direct event assertion |
| Denied-write persistence | State snapshots cover selected document/folder/request/authority/notification/grant routes, including the newly tested denied request comment/grant paths | PARTIAL | No complete actor-by-operation state-snapshot matrix for every sensitive record family; cross-account aggregate/count metadata isolation is not exhaustive |

### Numbered technical acceptance traceability

| # | Requirement | Verified evidence | Status |
|---:|---|---|---|
| 1 | Guarded regression and QA target isolation | Final guarded run: 635 tests, 634 passed, 1 intentional skip, 0 failures/errors, 6,227 assertions. Handoff mode/owner, disposable schema/account/endpoint/MySQL UUID/version, and schema-scoped grants passed preflight. Historical direct Artisan target remains unknown. | PASS for guarded run; historical invocation NOT VERIFIED |
| 2 | Record-level access control and denied-write persistence | Focused tests cover selected document, folder, request-comment/grant, authority, notification, guest-grant, and version paths with persisted-state checks. | PARTIAL; no complete actor-by-operation state-snapshot matrix across every sensitive record family |
| 3 | Revoked/expired grants, committee changes, stale permissions, and direct IDs | Guest-grant expiry/revocation, selected historical-version IDs, committee switching/revocation, and stale/replayed document decisions have focused evidence. | PASS for selected scenarios |
| 4 | Cross-user and cross-committee metadata/count/search/task/download/export isolation | Selected committee-scoped search/count, direct-ID, download, task, and export cases are covered, including committee switching and revoked assignment. | PARTIAL; aggregate/count and metadata isolation is not demonstrated across every record family and query surface |
| 5 | Successful and rejected sensitive-operation audit integrity | Focused assertions cover guest delivery/revocation, versions, exports, folder lifecycle, document upload/revision/transition, request/offer/comment/grant actions, committee-request replay, and selected denial side effects. | PARTIAL; direct assertions for the listed committee-request events and blocked-delivery event remain |
| 6 | Concurrent workflow decisions, replay, and failed-transaction state | Separate MySQL workers verify document and committee-request races, one winning transition/event, replay rejection, and state preservation; lock waits/retries/timeouts were measured. | PASS for tested workflow families |
| 7 | Responsive authenticated browser behavior and keyboard access | 100 checks at 320/390/768/1024/1440px cover selected member/admin dashboard, workspace, search, keyboard navigation, focus, and overflow. | PASS for tested routes/viewports; other modules/assistive technologies remain outside evidence |
| 8 | Query counts/plans, latency, memory, and large export baseline | 5,000 synthetic documents, seven samples per route, three 5,000-row exports, query counts, EXPLAIN, memory, and lock observations are documented. | PASS as bounded synthetic evidence; no production claim or approved threshold |
| 9 | Formal organizational acceptance and performance/severity policy | No council/client sign-off, retention/purge authority, severity thresholds, or performance SLO was supplied. | Organizational decision pending; separate from technical test evidence |

### Frozen route/action inventory

**Inventory freeze:** 1 November 2026, from `routes/web.php`,
`routes/api.php`, the registered `php artisan route:list --json` output,
controller authorization calls, policies/Form Requests, and event writers.
The inventory is limited to currently registered security-sensitive
operations; public brochure rendering and the opt-in test-only error route
are excluded. Routes are grouped only where they share the same controller
boundary and state/audit contract. No operation is marked uncovered solely
because its evidence lives in another test class.

| Resource family and registered route names | Authorization boundary | Success contract | Denial / no-event contract | Existing executable evidence | Frozen gap / disposition |
|---|---|---|---|---|---|
| Identity and public entry: `login`, `login.store`, `demo.login`, `google.redirect`, `google.callback`, `member.logout`, `admin.logout`, `contact.store`, `guest-forms.redirect`, `guest-forms.import` | Guest/auth middleware; demo-login environment gate; Google callback validation; signed/import authenticator and throttles; public request validation | Establish or end the appropriate session, accept only verified import payloads, validate contact submission | Invalid credentials/tokens, disabled demos, invalid signatures and throttled requests do not create an authenticated session or trusted import; no domain audit row is defined for login/contact/redirect | `AuthPortalsTest`, `GoogleAuthTest`, `DemoLoginTest`, `GuestImportTest`, `GuestEligibilityTest`, `ContactTest` | Covered by existing auth/import/security tests; no new domain audit contract introduced |
| Guest token delivery and receipts: `guest-delivery.download`, `guest-receipt.show`, `guest-receipt.store` | Opaque hashed token, recipient/eligibility, active unexpired grant, approved pinned version, file existence; receipt token is distinct | Deliver only authorized file bytes; valid receipt marks fulfillment | Invalid/expired/revoked/used/wrong-recipient links do not increment counts, mutate request/grant state, or create success activity | `GuestDeliveryTest` and `Phase7ClosureSecurityTest::test_expired_committee_share_denies_direct_download_without_audit_mutation`; guest receipt tests | Covered; no separate gap |
| Guest-request staff workflow and roster: `guest-requests.index`, `.transition`, `.attachment`, `.confirm-email`, `.deliver`, `.revoke`, `.invite-receipt`, `.recover`, `council-roster.index`, `.store` | Authenticated active session; `GuestRequestPolicy`, committee membership/current context, configured reviewer/approver/secretariat, or sensitive-admin authority; exact-email/roster verification | State-changing transitions write `guest_request_activities`; delivery/revoke/invitation/recovery also update grants, attempts, notifications or mail as defined by services | Cross-committee/unassigned/incorrect-stage writes are forbidden or 404; transaction side effects roll back; denial does not append a success activity or queue delivery | `GuestReviewTest`, `GuestDeliveryTest`, `GuestEligibilityTest`, `GuestRequestSchemaTest` | Covered for tested workflow and denial cases; event contract is the service-written guest activity, not a generalized denial log |
| Member documents: `member.documents`, `.store`, `.update`, `.destroy`, `.download`, `.versions.download`, `.revisions.store`, `.transitions`, `.move`, `.placements.store`, `.placements.update`, `.placements.destroy`; `member.folders.info`, `.download` | `role:member`, active session, `DocumentPolicy`, `FolderAccess`, active committee, ownership/authority/share and version pin; query scope before direct-ID lookup | Upload/revision/workflow/download/move produce their documented `DocumentActivity`; private placement actions write `FolderActivity`; reads/search metadata are scoped | Foreign committee/version/folder IDs are 404; denied owner/authority writes preserve record, share, history, file bytes and activity; ordinary listing/search does not create audit activity | `DocumentsTest`, `DocumentWorkflowTest`, `PhaseFourVersioningTest`, `FolderDmsTest`, `PersonalFolderTest`, `RequestsTest`, `Phase7ClosureSecurityTest` | Existing tests cover document mutations and direct IDs; focused test added for cross-account personal-placement routes and associated event/state contracts |
| Admin documents and sharing: `admin.documents`, `.store`, `.export`, `.update`, `.destroy`, `.download`, `.versions.download`, `.revisions.store`, `.restore`, `.transitions`, `.shares.store`, `.shares.destroy`, `.shares.user.destroy`, `.shares.extend`, `.move`, `.placements.store`, `.placements.update`, `.placements.destroy` | `role:admin`, active session; document visibility/operation gates still apply; approved-version and share/grant rules | Document activity records for successful document/share/export/download/version operations; CSV export is filtered and formula-safe | Member/foreign/ineligible operations cannot mutate document/share/file/history or append a successful event; admin personal-placement endpoints explicitly reject non-member route names | `DocumentsTest`, `DocumentWorkflowTest`, `PhaseFourVersioningTest`, `PhaseSixExportTest`, `RequestsTest`, `FolderDmsTest`, `AdministratorSafeguardsTest` | Covered for applicable admin actions; admin personal-placement route aliases are registered but intentionally fail the controller's member-only route guard (not an admin capability) |
| Committee and personal/shared folders: `member.folders.store`, `.update`, `.move`, `.archive`, `.restore`, `.destroy`, `.pin`, `.unpin`; `admin.folders.store`, `.update`, `.move`, `.archive`, `.restore`, `.destroy`, `.pin`, `.unpin`, `.grants.store`, `.grants.destroy`; member/admin info and download routes | Member/admin route role plus `FolderPolicy`/`FolderAccess`; owner-scoped personal trees; explicit shared grant; folder grant never grants document access | `FolderActivity` events for create/rename/move/archive/restore/delete/grant/revoke; document move also records document and destination-folder activities; pin state is user-scoped | Cross-committee, expired/revoked-grant, non-owner and view-only mutations are 404/403/validation errors with unchanged folder/grant/placement/activity state | `FolderDmsTest`, `PersonalFolderTest`, `DocumentsTest`, `Phase7ClosureSecurityTest` | Focused assertions added for rename/move, grant/revoke attribution, denied grant preservation, and personal placement events; member grant routes are not registered |
| Document access requests/offers: `member.requests`, `.store`, `.offers.store`, `.decide`, `.cancel`, `.acknowledge`, `.grants`, `.comments`; `admin.requests`, `.decide`, `.cancel`, `.recover` | `DocumentRequestPolicy`; requester, involved committees, receiving committee/current context, pending state, or authorized admin recovery | `DocumentActivity` request/share/approve/decline/cancel/comment/recovery events and intended notifications/shares | Stranger and wrong-committee IDs are hidden; unauthorized/stale decisions preserve request, share, notification and activity state; no generic denied-operation activity is expected | `RequestsTest`, `DocumentFulfillmentTest`, `Phase7ClosureSecurityTest`, `Phase3BConcurrencyTest` | Added direct success/denial assertions for member comments and grant extension/revocation; existing request/offer/acknowledge/recover paths also assert their contract |
| Committee requests: `member.committee-requests`, `.create`, `.store`, `.claim`, `.review.complete`, `.decide`, `.assignment.update`, `.deadline.update`, `.comments.store`, `.complete`, `.fulfillment`, `.attachment`, `.attachments.show`, `.remarks.update`; corresponding `admin.committee-requests.*` including `.override` and `.approval-assignee.update` | `CommitteeRequestPolicy`, committee assignment, stage, assigned actor/approval authority; admin role does not imply access to every attachment or workflow action | `CommitteeRequestActivity` records submission, claim/review/decision, assignment/deadline/comment/clarification/remarks/completion changes | Out-of-scope IDs and ineligible/stale/replayed transitions are denied without duplicate state, notification or activity; no generic denial event is specified | `CommitteeRequestsTest`, `CommitteeRequestDetailsTest`, `Phase3BWorkflowTest`, `Phase3BConcurrencyTest` | Covered for tested policy, state, audit and concurrent decision paths |
| Search, Action Center and notifications: `member.search`, `member.tasks`, `notifications.read`, `notifications.read-all` | Member active session and active committee; search uses `visibleTo`/folder access; tasks require active committee and configured authority; notifications are scoped by authenticated recipient | Search/tasks return only authorized records and post-scope counts; notification owner may mark their items read | Other committee/user metadata and counts are absent; foreign notification ID 404s and stays unread; read-only views do not emit domain audit events | `PhaseFiveSearchTasksTest`, `Phase7ClosureSecurityTest`, `NotificationPrivacyTest`, `NotificationBellTest` | Focused test added for task content/counts across committee switch and assignment revocation |
| Member profile and committee context: `member.profile`, `.profile.update`, `.profile.photo.update`, `.profile.photo.destroy`, `.profile.password.update`, `.committee-context.update` | Member role and authenticated self; photo/password validation; committee context must be an active assignment | Update only own profile, photo, password or active committee selection | Invalid/foreign assignment changes fail validation/403; no unrelated account mutation; no domain activity contract is implemented | `AuthPortalsTest`, `PasswordPolicyTest`, `UatAuthorizationTest`, `Phase7ClosureSecurityTest` | Covered for existing profile/session/committee behavior; no audit event requirement inferred |
| Admin governance, accounts and CMS: `admin.dashboard`, `.analytics`, `.administrators`, `.administrators.scope.update`, `.members`, `.members.create`, `.members.store`, `.members.edit`, `.members.update`, `.members.destroy`, `.committees`, `.committees.edit`, `.committees.update`, `.committee-workflow-authorities`, `.committee-workflow-authorities.update`, `.content`, `.content.update`, `.images.store`, `.images.destroy`, `.preview`, `.publish`, plus `council-roster.*` above | `role:admin`; `UserPolicy`/super-admin/administrator-scope/authority rules; validated committee keys and uploads; council roster uses sensitive-admin/committee eligibility | Account, authority, content, image and publication operations follow their existing service/controller contracts; workflow-authority changes append `committee_workflow_authority_events` | Insufficient roles/forged scope fail closed and preserve records/files/events; no domain audit event is defined in these controllers for ordinary profile/account/CMS/image changes | `AdministratorSafeguardsTest`, `MemberAccountsTest`, `Phase3BWorkflowTest`, `AllCommitteeActivationTest`, `PublishingTest`, `GuestEligibilityTest`, `Phase7ClosureSecurityTest`, `AdminAnalyticsTest` | Covered for role and state boundaries; successful authority event and denied authority state preservation are tested |

This table freezes the route/action scope. Read-only list/search/count/analytics
routes intentionally have no persistent success or denial audit event unless
the route streams a document/version or export whose code records one.
Administrative account/profile/content changes have no domain audit writer in
the current implementation; this inventory does not invent an event
requirement for them. The requirement for a new application-wide denied-request
log is **NOT APPLICABLE** to this existing contract.

### Route/action-to-audit evidence

| Route/action | Expected event or denial contract | Verified evidence | Status |
|---|---|---|---|
| `guest-delivery.download` | Successful delivery: `delivery_downloaded`; denied expired/revoked link does not increment the grant or add delivery activity | `GuestDeliveryTest::test_expired_and_revoked_guest_grants_reject_direct_download_without_audit_or_count_changes`; existing successful guest-delivery flow | PASS for these cases |
| `guest-requests.revoke` | Successful revoke: `delivery_revoked`, actor and reason retained; denial contract is not generalized | Same focused guest-delivery test verifies the successful event and denied-download state | PASS for tested revoke/download paths |
| `member.documents.versions.download` | Successful pinned version: `version_downloaded` with actor and version ID; forbidden newer/unshared version adds no event | `PhaseFourVersioningTest` pinned-share/version test; cross-committee version direct-ID test | PASS for tested cases |
| `admin.documents.export` | Successful export: `exported` activity with totals; forbidden member request creates no export event | `PhaseSixExportTest::test_admin_export_is_filtered_audited_and_guards_spreadsheet_formulas` and `test_member_cannot_download_admin_export` | PASS for tested cases |
| `member.documents.store`, `.transitions`, `.revisions.store`, and corresponding admin decision path | Successful upload/revision/transition events identify the actor and record; invalid feedback, stale, and replayed transitions do not add success events | `DocumentsTest::test_member_can_download_own_committee_document`, `PhaseFourVersioningTest::test_revision_creates_a_new_immutable_binary_and_requires_reapproval`, `DocumentWorkflowTest` success/return/reject paths, and separate-worker replay/race evidence | PASS for covered event paths |
| Folder archive/restore/delete | Successful archive, restore, and delete emit the expected activity; rejected non-empty-folder deletion emits no delete event | `FolderDmsTest` lifecycle assertions | PASS for covered folder cases |
| `member.requests.store`, `.offers.store`, `.decide`, `.cancel`, `.acknowledge`, `.comments`, `.grants`; `admin.requests.recover` | Successful request/share/decision/comment/grant/receipt/recovery events have the documented actor/request/share linkage; unauthorized comment/grant attempts do not change request, share expiry, or activity | `RequestsTest::test_request_approve_grants_scoped_seven_day_access`, `test_offer_accept_shares_and_decline_does_not`, and `test_request_comments_and_grant_management_are_scoped_and_audited`; `DocumentFulfillmentTest` receipt/recovery assertions | PASS for tested request event paths |
| Committee-request actions | Replayed final decision preserves request/activity/notification state; concurrent final decisions yield one status-change event; successful review, assignment/reassignment, override, and remarks events have direct actor/event assertions | `CommitteeRequestsTest`, `Phase3BWorkflowTest`, `CommitteeImportTest`, and `Phase3BConcurrencyTest` | PASS for frozen action/event set |
| Other sensitive routes/actions | Route inventory is frozen above; no generic audit event is required for a denied request unless a writer exists in the contract | Selected existing feature assertions; denied-operation snapshots do not assume a generic denial log | PARTIAL: explicit missing writer assertions are itemized below |

### Closed finite blockers and scope note

The four formerly open closure categories are closed by the current guarded
evidence in the final acceptance matrix above. This is a bounded acceptance
decision against the frozen Phase 7 scope, not a claim that every possible
role/action/filter permutation has an independent test. Denial paths are
expected to preserve state and omit success events unless the existing service
contract explicitly records a blocked/security event. Broader production
volume, external-browser/device, and organizational threshold decisions are
not promoted into new technical blockers.

No finding from this continuation confirms a production defect. This
test-only follow-up adds the audit assertions summarized above; no application
implementation change was required. The first
full-suite attempt omitted `UIM_UNIFIED_QA=1`, causing eight UAT fixture tests
to fail at the seeder's outer QA-environment guard. The suite was rerun with
the documented unified-QA flag and passed. This was invocation configuration,
not an application defect. An earlier focused committee-switch assertion
also incorrectly expected unfiled fixtures in the folder-scoped workspace;
the test was corrected to assert committee-scoped search/count and direct-ID
behavior instead.

### Latest bounded performance evidence

The successful full run's synthetic performance test used 5,000 `cfim`
documents, one member and one administrator, one warmup plus seven Laravel
test-client samples per route, and three 5,000-row export samples. Runtime
conditions: PHP 8.5.11, MySQL 8.0.45, `memory_limit=128M`.

| Route | Median ms | p95 ms (n=7) | Queries/request |
|---|---:|---:|---:|
| Member dashboard | 45.33 | 51.55 | 31 |
| Member Documents Workspace | 42.99 | 57.17 | 57 |
| Member search | 28.64 | 32.45 | 18 |
| Member tasks | 18.42 | 21.41 | 23 |
| Admin dashboard | 68.13 | 74.76 | 132 |
| Admin Documents Workspace | 106.60 | 112.54 | 21 |

The query profile again attributes the admin dashboard's 132 queries chiefly
to per-committee aggregates over ten configured keys. The member workspace
profile shows 25 repeated `user_committee_assignments` selects per request
and repeated document-count/root queries. No optimization was applied:
approved thresholds are absent, and authorization must not be weakened by
unsafe caching.

The representative EXPLAIN used `documents_committee_key_index` (`ref`,
estimated 5,000 rows, `Using where`). Three 5,000-row CSV exports each
produced 705,138 bytes and six queries; median 361.90 ms, nearest-rank
p95/max 374.82 ms. The largest measured peak allocated-memory delta was
12,582,912 bytes in the captured Laravel test process, not a production
worker. The timings are synthetic local measurements, not an SLO or
production-capacity claim.

**Current technical verdict: PARTIAL.** The final guarded regression passed
**635 tests: 634 passed, one intentional skip, zero failures/errors, and 6,227
assertions**. The latest affected focused batch passed **65 tests and 566
assertions**. Preflight verified the private handoff's restrictive
permissions, exact disposable PHPUnit schema/account/endpoint/MySQL identity,
and schema-scoped grants; only `disposable PHPUnit schema` was reset by its guarded
runner. Newly verified request comment/grant events and denial state, offer
audit linkage, document upload/revision, and workflow-return/rejection
contracts improve coverage. The finite technical blockers above remain:
committee-request event assertions, blocked-fulfillment audit, complete
denied-write snapshots, and cross-account aggregate isolation. Browser
acceptance remains 100 prior checks; no browser-facing source changed.
Performance thresholds, severity policy, retention/purge authority, and
formal council/client sign-off remain organizational decisions and are not
counted as passing technical checks. The historical direct
3-test/12-assertion run remains **UNVERIFIED**.

## Earlier continuation checkpoint — 1 November 2026 (historical snapshot)

This section supersedes earlier statements in this report that described
document-transition races, lock evidence, and browser/mobile timing as
unverified. Historical checkpoints below are retained and are not combined
with current counts.

The guarded PHPUnit target passed a fresh identity/grant/schema preflight.
Only `disposable PHPUnit schema` was reset. Browser timing ran through the guarded
browser-write role against `disposable browser-write schema`; preparation ran
migrations only (no reset). The persistent browser schema, protected schemas,
retained Phase 2 resources, and repository private storage were not targeted.
The PHPUnit runner now uses and removes a private-mode temporary UAT storage
directory for fixture tests.

| Requirement | Current executable evidence | Result | Remaining gap |
|---|---|---|---|
| Denied writes across sensitive record families | `Phase7ClosureSecurityTest`: before/after snapshots and response checks for selected document/folder/request/authority/notification operations | PARTIAL | Every applicable create/update/move/share/approve/archive/restore/delete action and resource family is not yet covered |
| Direct-ID and cross-scope isolation | Selected expired-share, expired-folder-grant, revoked-assignment and document access probes | PARTIAL | Cross-user count/metadata/search/export leakage, guest grants, committee switching, and historical-version direct IDs remain unverified |
| Revoked/expired access and stale session | Expired share/folder-grant direct-ID checks; revoked assignment visibility/direct download; stale-session sign-out and state checks | PARTIAL | Broader permission revocation, guest-grant, changed committee context, and version-pinned paths need direct-ID coverage |
| Simultaneous document decisions | Separate MySQL workers raced duplicate approvals and conflicting approve/reject submissions; exactly one transition persisted | PARTIAL | Tested document races pass; stale/replayed submissions and other workflow families do not have systematic coverage |
| Lock/retry/timeout behavior | Controlled held row lock; release case succeeded after observed waits; exhausted retries surfaced MySQL 1205 and preserved state | PASS for these controlled cases | Global InnoDB counters are server-level, not a workload-wide lock distribution |
| Sensitive audit integrity | Successful download actor/version and export assertions; race winner produced one history/audit record; denied snapshots unchanged | PARTIAL | No route/action-complete audit contract across every sensitive operation |
| Query count/latency/plan/export/memory | Performance feature test: 1 test/55 assertions; six Laravel routes, seven samples each; 5,000-row export, three samples; EXPLAIN and SQL fingerprints | PASS for bounded synthetic evidence | No approved thresholds, broad workload coverage, or production-volume claim |
| Authenticated browser timing | Four member/admin routes at 390px and 1440px; seven samples plus one warmup each; 76 checks passed | PASS for measured routes | Does not cover requested 320/480/600/768/1024 widths, all modules, browsers, or real-device/network conditions |
| Guarded QA execution and historical test safety | Exact-schema preflights and guarded runners passed for the current runs; refusal probes cover unsafe/missing targets | PASS for current execution path | Historical direct 3-test/12-assertion run has no recorded target and remains unverified |

### Exact checkpoint tests

- Full guarded PHPUnit: **628 tests; 627 passed; 1 intentional skip; 0
  failures; 0 errors; 6,095 assertions**.
- Focused security closure: **11 tests; 11 passed; 60 assertions**.
- Legacy seeder compatibility batch: **55 tests; 54 passed; 1 intentional
  skip; 656 assertions**.
- Full PHPUnit includes the new process-based document races and lock/retry
  test. The two competing-transition cases each produced one success and one
  rejection, one status-history row, and no duplicate approved/rejected audit
  transition.
- Earlier reported direct Artisan run (**3 tests/12 assertions**) remains
  **UNVERIFIED** because its database target was not recorded. It is not
  counted as current evidence.

### Performance results

Synthetic dataset: 5,000 `cfim` documents, one synthetic member, one synthetic
administrator; PHP 8.5.11; MySQL 8.0.45; PHP memory limit 128 MiB. Laravel
test-client routes had one warmup then seven measured samples. p95 uses
nearest-rank and equals the observed maximum at n=7.

| Route | Median ms | p95 ms (n=7) | Queries/sample |
|---|---:|---:|---:|
| Member dashboard | 48.65 | 64.82 | 31 |
| Member Documents Workspace | 42.69 | 56.24 | 57 |
| Member Unified Search | 26.42 | 33.61 | 18 |
| Member My Tasks | 21.59 | 26.25 | 23 |
| Admin dashboard | 75.68 | 80.67 | 132 |
| Admin Documents Workspace | 100.88 | 103.35 | 21 |

The admin dashboard profile confirms the query fan-out in
`DashboardMetrics::admin()`: it loops over all ten configured committee keys
and performs eight separate per-committee aggregates, including document and
request counts plus decision/completion averages (80 aggregate queries in
that loop). Each fingerprint for decision averages, completion averages,
document counts, pending counts, and assigned counts executed ten times per
request. This explains the measured 132 total; no optimization was applied.

The Documents Workspace profile recorded 25 repeated `user_committee_assignments`
selects per request, six executions of a status/folder document-count
fingerprint, and two committee-root folder lookups. The controller repeatedly
resolves committee keys while building visibility, queue, tab-count, and
folder data. This identifies the measured sources but does not prove a single
call-stack attribution for every repeated assignment query. No optimization
was applied because no acceptance threshold was approved and caching must not
weaken request-scoped authorization.

The representative EXPLAIN for documents filtered by committee/status used
`documents_committee_key_index` (`ref`, estimated 5,000 rows, `Using where`).
The one-committee/one-status dataset does not establish selectivity.

Three 5,000-row CSV export samples produced 5,000 data rows and 705,138 bytes.
Median was **357.53 ms**, nearest-rank p95/max **358.10 ms** (n=3), with six
queries per export. Peak allocated-memory delta was **12,582,912 bytes** in
the largest sample. The test captures the streamed response in the test
process, so this is not production worker memory.

Authenticated Playwright (Chromium 149.0.7827.55) results used `networkidle`,
enabled cache after one warmup, and seven samples per route/viewport. Values
below are `loadEventEnd` median/p95 milliseconds; the p95 is the max observed
at n=7. `responseStart` samples were also recorded. All 76 assertions passed,
all pages returned HTTP 200 with visible main content, no uncaught page errors
were reported, and no horizontal overflow was observed at these widths.

| Viewport | Member dashboard | Member Documents | Admin dashboard | Admin Documents |
|---|---:|---:|---:|---:|
| 390 × 844 | 80.8 / 89.4 | 128.3 / 142.7 | 123.4 / 147.0 | 123.7 / 164.7 |
| 1440 × 900 | 81.2 / 92.7 | 116.4 / 121.6 | 115.8 / 120.6 | 111.9 / 124.4 |

These are local loopback synthetic timings, not Core Web Vitals, production
latency, or a supported service-level objective.

### Query/defect interpretation and acceptance

No application security or correctness defect was confirmed in this
continuation. The first expanded full-suite run exposed test-environment
incompatibilities: legacy seeders did not recognize the guarded
`disposable PHPUnit schema` target, and UAT fixtures lacked explicit QA fixture
authorization and isolated storage. The guarded runner now enables those
fixtures only after preflight and removes their temporary storage on exit;
the seeders require exact disposable-schema and runner flags. Focused legacy
tests and the subsequent full suite passed. These were harness compatibility
failures, not application vulnerabilities.

**Technical verdict: PARTIAL.** Document and folder denied-write tests,
revocation/session checks, true simultaneous document races, actual lock
wait/retry/timeout observations, query profiling, and representative browser
timings now have executable evidence. Mandatory remaining coverage includes
guest-grant/revocation paths, historical-version and committee-switch direct
IDs, cross-user counts/metadata/search/export leakage, denied writes for every
resource family, and a route-by-route sensitive audit matrix. Performance
thresholds, supported volumes, severity policy, and council retention/purge
decisions remain unapproved. Phase 8/9 implementation and agent-tool
installation remain deferred.

**Assessment date:** 1 November 2026
**Environment:** Unified QA, MySQL 8.0.45, loopback endpoint on the verified
QA port
**Verified targets:** `disposable PHPUnit schema` and resettable
`disposable browser-write schema`. The separately reported direct Artisan run has
an unverified target; see the closure safety follow-up below.

## Earlier QA identity and isolation snapshot

The guarded preflight passed before each database-dependent batch. It verified
the expected server UUID, loopback endpoint, schema-specific account, MySQL
8.0 version, and absence of unexpected non-system schemas. The
`persistent browser schema` was not reset or written during this verification.
Protected schemas and retained Phase 2 resources were not targeted.

## Earlier security verification snapshot

The authorization-focused PHPUnit batch covered documents, versions, folders,
shares, requests, workflow authorities, notifications, activities, search,
tasks, exports, downloads, guest delivery, committee imports, and portal role
boundaries:

- **168 tests**
- **1,878 assertions**
- **168 passed**
- **0 failures/errors**

The disposable authenticated browser batch passed:

| Suite | Checks | Result |
|---|---:|---|
| UAT roles and cross-committee visibility | 261 | PASS |
| Document workflow and sharing states | 43 | PASS |
| Phase 4–6 search, tasks, version denial, and CSV checks | 10 | PASS |
| **Current browser total** | **314** | **PASS** |

The previously accepted portal-navigation run remains separate evidence with
7 checks. The browser suites exercised independent synthetic member,
multi-committee, executive, adviser, secretariat, and unassigned accounts,
including direct route denial and committee-context behavior.

No confirmed vulnerability was identified by the required read-only security
review. The review covered IDOR, cross-committee scoping, downloads, versions,
exports, shares, grants, folders, requests, notifications, activities, search,
tasks, audit attribution, and QA target restrictions.

### Coverage interpretation (superseded by current closure above)

The earlier results did not constitute a complete Phase 7 matrix. Current
coverage and gaps are summarized in the continuation closure at the top of
this report: document races and controlled lock observations are now tested,
while cross-resource denied writes, cross-user leakage probes, and complete
route/action audit verification remain open.

## Earlier performance verification snapshot

The existing synthetic browser-write baseline recorded one representative
navigation per route:

| Route | Approx. end-to-end |
|---|---:|
| Member dashboard | 624 ms |
| Member Documents Workspace | 753 ms |
| Member requests | 617 ms |
| Member search | 563 ms |
| Member My Tasks | 572 ms |
| Member document download | 94 ms |
| Admin dashboard | 630 ms |
| Admin Documents Workspace | 642 ms |
| Admin requests | 594 ms |
| Admin CSV export | 52 ms |

These are synthetic single-sample timings, not Core Web Vitals or production
budgets. No optimization was applied.

An older 17 October architecture report records six sequential, no-warmup
local page loads against `chs_uim_test`. Those figures are retained as
historical exploratory data, not accepted as Phase 7 performance evidence:
that schema is protected, the measurements predate the unified disposable QA
baseline, and they do not supply query counts, memory, export size, or
concurrency observations.

Representative MySQL `EXPLAIN` probes on the disposable PHPUnit schema used
the expected indexes:

| Scope | Index | Access type | Estimated rows |
|---|---|---|---:|
| Documents by committee and active state | `documents_committee_key_index` | `ref` | 1 |
| Versions by document/version | `document_versions_document_id_version_number_unique` | `ref` | 1 |
| Folders by committee and archive state | `folders_scope_committee_archive_index` | `ref` | 1 |
| Activities by document | `document_activities_document_id_index` | `ref` | 1 |

At the time this initial baseline was recorded, query counts, memory,
large-export behavior, and repeated latency samples had not been measured.
Those gaps are addressed by bounded current measurements in the continuation
closure above. Performance thresholds and production capacity remain
unapproved.

## Responsiveness roadmap evaluation

1. Initial navigation: baseline captured; optimization deferred.
2. Skeletons: no change justified by current evidence.
3. Previews: no representative thumbnail workload measured; deferred.
4. Loading states: existing behavior preserved; no performance claim.
5. Upload feedback: existing workflow preserved; broader timing evidence deferred.
6. Search: synthetic route timing and query counts are now captured; pagination,
   filter-distribution, and browser-interaction benchmarking remain deferred.

## Prior continuation verdict (superseded by latest acceptance run)

**Phase 7: PARTIAL.** The regression and current authorization-focused batches
are green, and no confirmed application security/correctness defect was found
in this continuation. Full technical acceptance remains blocked by
incomplete systematic negative-write/security and route-by-route audit
coverage, some cross-user disclosure and guest/version/committee-switch
scenarios, and unresolved performance/severity/council decisions. Document
race/lock evidence and representative browser timings are now available but
do not establish production capacity. Phase 8 implementation is not started.

## 1 November closure safety follow-up

### Historical direct invocation

A previous `php artisan test tests/Feature/Phase7ClosureSecurityTest.php`
invocation was reported as 3 tests and 12 assertions passed. Its database
identity cannot be established from the available execution record. The test
uses `RefreshDatabase`, while `phpunit.xml` defaults to `chs_uim_test`; the
prior test harness also permitted that default when no disposable-schema
override was supplied. Therefore, that result is **unverified**, and it is not
possible to confirm that the previous direct invocation avoided the protected
schema. Do not use its pass count as acceptance evidence or claim that the
protected schema was untouched by that invocation.

The test harness now rejects Laravel tests without an explicit
`UIM_TEST_DISPOSABLE_DB`; the existing-schema exception has been removed.
This closes the unsafe implicit fallback and prevents test traits from
starting against `chs_uim_test`.

### New guarded test evidence

The required preflight passed for the exact disposable PHPUnit schema and its
scoped account on the documented loopback QA server. Port, MySQL
version, server UUID, visible schema inventory, cached-config absence, and
schema-scoped grants were checked without printing credentials. The guarded
runner's immediate pre-reset preflight also passed. Only the disposable
PHPUnit schema was reset; the persistent browser schema was not targeted.

`tests/Feature/Phase7ClosureSecurityTest.php` now exercises:

| Requirement | Executable evidence | Result |
|---|---|---|
| Denied share write preserves protected state | Member request to admin share route; compares document, share, activity, and status-history state before/after | PASS |
| Expired share cannot be replayed through a direct document ID | Active share first downloads successfully; after expiry the same ID returns 404 and adds no activity row | PASS |
| Revoked committee assignment removes visibility | Inactive assignment; list omits the document and direct download returns 404 | PASS |
| Stale member session is invalidated | Request redirects to login with the existing session error; document and active-session marker remain unchanged | PASS |

Final guarded run: **4 tests, 18 assertions, 4 passed, 0 failures, 0 errors**.
The first guarded iteration had **4 tests, 1 passed, 3 assertion failures**:
two compared database attributes in a non-stable order, and one expected the
wrong existing download-audit action constant. Those were test defects, not
application failures; the assertions were corrected and the final run passed.

The focused suite does not complete the Phase 7 matrix. It does not cover
denied writes across every resource family, revoked/expired guest or folder
grants, concurrent workflow races/replays, audit completeness across all
sensitive actions, or objective query counts, memory, large-export, lock,
retry, and multi-sample latency measurements. Previously recorded full
PHPUnit, authorization batch, browser, and EXPLAIN results remain historical
evidence and were not rerun here.

No application authorization defect was confirmed in this follow-up. The
test-harness default-target guard is the confirmed safety correction. The
Phase 7 technical verdict remains **PARTIAL**.

## Pre-measurement worktree snapshot (superseded)

At that snapshot, the closure class contained **8 test methods**; four were added after
the previously guarded 4-test run. The focused test source was extended with
before/after state snapshots for
unauthorized document creation, metadata update, folder movement, workflow
transition, archive, and delete attempts; an unauthorized executive restore;
cross-committee folder create/update/move/archive/restore/delete attempts;
expired shared-folder grant access; and actor/version assertions for the
successful download audit event. Snapshots include document versions, shares,
status history, document activities and binary bytes, folder children, folder
activities, and folder grants. These are **new test cases present in the worktree, not
executed evidence**.

The QA private identity handoff was not available to the current process.
The read-only `scripts/qa/preflight.sh` therefore refused immediately because
`DB_CONNECTION` was absent. No credential file was opened, no connection or
database operation was attempted, and neither PHPUnit nor browser tests ran.
The additional cases must be run through the guarded PHPUnit runner only after
the exact QA identity preflight succeeds. The latest source changes have only
passed `php -l` for both modified PHP files, `bash -n` for all five QA scripts,
and non-database bootstrap probes:

| Safety probe | Result |
|---|---|
| Missing `UIM_TEST_DISPOSABLE_DB` | Refused before application bootstrap |
| Protected `chs_uim_test` target | Refused before application bootstrap |
| `persistent browser schema` target | Refused before application bootstrap |
| Browser-write-only `disposable browser-write schema` target | Refused before application bootstrap |
| Retained Phase 2 schema target | Refused before application bootstrap |

At this snapshot, no PHPUnit total, browser result, performance measurement,
or database integrity claim had been updated. The following coverage table is
historical and has been superseded by the guarded execution evidence below.
The historical unguarded 3-test/12-assertion result remains unverified.

| Requirement | Existing evidence | New source coverage | Current outcome | Blocker |
|---|---|---|---|---|
| Denied share mutation | Prior guarded 4/18 suite | Existing document/share/audit snapshot | Prior version passed | Re-run current suite |
| Denied document create/update/move/transition/archive/delete/restore | Existing owner and role feature coverage | Added state-preservation probes | Not executed | Guarded PHPUnit identity handoff |
| Denied folder create/update/move/archive/restore/delete | Existing cross-committee visibility checks | Added parent/child/activity/grant snapshots | Not executed | Guarded PHPUnit identity handoff |
| Expired document share and folder grant | Prior direct-download expiry check | Added folder direct-ID expiry check | Prior share test passed; new folder case not executed | Guarded PHPUnit identity handoff |
| Revoked assignment and stale session | Prior guarded 4/18 suite | Existing response and unchanged-state assertions | Prior version passed | Re-run current suite |
| Concurrent workflow race/replay | Existing request decision contention; document replay remained sequential | No new document process-race test at that snapshot | Partial | Add and run simultaneous document decision scenario |
| Sensitive audit completeness | Existing positive download and selected workflow assertions | Added download actor/version attribution assertions | New assertion not executed | Guarded PHPUnit identity handoff; audit matrix still incomplete |
| Query counts, repeated latency, memory, large export, locks/retries | Historic single-sample timings and four EXPLAIN probes | None | Incomplete | Isolated measurement run with authorized QA handoff |

## Historical guarded closure and performance snapshot (superseded)

The incomplete-coverage table immediately above and all figures in this
historical section describe an earlier checkpoint. Their blockers were
resolved for the frozen technical scope by the final guarded run documented
at the beginning of this report.

The private QA handoff passed owner/mode checks. Preflight verified the
documented disposable PHPUnit schema/account, server UUID, MySQL version,
port, visible schema inventory, grants, uncached Laravel configuration, and
absence of URL/socket overrides without printing credential values. The
guarded runner reset only `disposable PHPUnit schema`. The persistent browser schema
and protected/retained schemas were not targeted.

The full guarded PHPUnit run at that snapshot passed: **622 tests, 621 passed, 1
intentional skip, 0 failures, 0 errors, 6,059 assertions**. The expanded
closure class has **8 tests and 49 assertions**; it is included in this full
run. The standalone synthetic performance test passed **1 test and 55
assertions**. No application defect was confirmed by this measurement batch.
The previous corrected 635-test result and the earlier 4-test closure result
are historical runs and must not be combined with these counts.

The performance test inserted 5,000 synthetic `cfim` documents plus one
synthetic member and one synthetic administrator. It made one warmup request
per route, then recorded seven Laravel test-client samples per route; the
reported p95 is nearest-rank and therefore the maximum of these seven samples.
These are application request timings on the loopback MySQL QA host, not
browser rendering, network, production, or Core Web Vitals measurements.

| Synthetic route | Median ms | p95 ms (n=7) | DB queries per sample |
|---|---:|---:|---:|
| Member dashboard | 49.53 | 55.58 | 31 |
| Member Documents Workspace | 40.52 | 43.68 | 57 |
| Member Unified Search | 27.45 | 37.27 | 18 |
| Member My Tasks | 16.24 | 19.61 | 23 |
| Admin dashboard | 68.15 | 76.65 | 132 |
| Admin Documents Workspace | 102.54 | 105.43 | 21 |

CSV export was sampled three times on the same 5,000-document synthetic
dataset. Each export produced 5,000 data rows and 705,138 bytes, performed six
database queries, and took 365.10, 348.87, and 350.10 ms (median 350.10 ms;
nearest-rank p95/max 365.10 ms). Peak allocated-memory delta was 10 MiB on the
largest sample and 2 MiB on the other two. The runtime was PHP 8.5.11, MySQL
8.0.45, and `memory_limit=128M`. This test captures the streamed response in
the Laravel test process, so the memory value includes buffering and must not
be presented as production worker memory.

A fresh synthetic-data `EXPLAIN` for documents filtered by committee and
status reported access type `ref`, key `documents_committee_key_index`,
estimated rows 5,000, and `Using where`. All synthetic records shared one
committee and status, so this is evidence of index selection for this fixture,
not selectivity or scale certification. Four earlier disposable-schema
EXPLAIN probes remain separate prior evidence.

Existing simultaneous request claim/final-decision tests passed as part of
the full PHPUnit run. They verify one winner and persisted workflow state;
they do not record lock-wait duration, retries, or timeout distributions, and
they are not a simultaneous document-transition race. Browser suites were not
rerun for this continuation; the previously reported 314 browser checks and
separate 7 navigation checks remain prior evidence. No browser/mobile timing
was captured, and the persistent browser database was not used.

| Requirement | Evidence at that historical checkpoint | Historical outcome | Historical blocker |
|---|---|---|---|
| Denied document/folder mutations and before/after state | Expanded guarded closure suite, 8 tests/49 assertions | PASS for tested document/folder cases | Does not cover every resource family or every write verb |
| Revoked assignment, expired shares/grants, stale session | Closure suite plus prior authorization suites | PASS for covered scenarios | Guest grants, additional permission revocation paths, and committee-context changes need broader systematic coverage |
| Concurrent workflows and replay | Full PHPUnit includes two real concurrent committee-request claim/final-decision races; document replay tests remain sequential | PARTIAL | Simultaneous document decision, lock waits, retries, and timeout evidence |
| Sensitive audit integrity | Positive download attribution/version and export audit assertions; broader existing feature evidence | PARTIAL | Route/action-by-action audit completeness and denied-operation contract matrix |
| Query counts, query plan, latency, memory, large export | New synthetic performance test and measurements above | PARTIAL | Browser/mobile timings, lock metrics, broader list/pagination/download workloads, and approved thresholds |

**Historical technical verdict: PARTIAL.** At that checkpoint, mandatory
record-level security and concurrency scenarios remained incomplete.
Measurements were bounded synthetic QA evidence and did not establish
production capacity. The current technical verdict is **TECHNICAL PASS** for
the frozen scope; formal council/client acceptance, retention/purge authority,
severity/performance thresholds, and production deployment authorization
remain separate organizational decisions.
