# Phase 8.11 — Proposed testing and acceptance plan

**29 November 2026 · Historical proposed plan; not current acceptance status.**
The plan below predates the approved implementation. The implementation record now
records owner-verified focused database acceptance (5 tests / 29 assertions) and one
owner-reported Gmail test. Hostinger SMTP/queue/cron behavior and production activation
remain unverified and gated; this plan does not authorize a broad test run.
Source baseline: [audit](EMAIL_NOTIFICATION_AUDIT.md). Requirements:
[matrix](EMAIL_NOTIFICATION_MATRIX.md), [security](EMAIL_NOTIFICATION_SECURITY.md).
Production remains **NO-GO**. No existing test/finding/acceptance result is replaced.

## 1. Test boundaries

- Pure tests may exercise isolated ID/key/payload/eligibility decisions with synthetic
  DTOs and vendor autoload/`--no-configuration`, no app boot. These are future tests,
  not new commands to run in this audit.
- Feature/HTTP/transaction tests require the existing **separately approved exact
  disposable DB target, grant/config/source preflight and exclusive lock**. No normal
  default-suite/RefreshDatabase invocation, UAT seed or SQLite substitution here.
- ProtectedCommand/ProtectedAction/MemberAccountChanges need a real top-level owning
  MySQL/MariaDB transaction, origin UUID and bound active_session_id. Do not weaken
  production guards or wrap the entire test in RefreshDatabase to force success.
  Existing Batch D preboot refusal and runner allowlists stay intact.
- Notification::fake tests routing/intent only; Queue::fake tests dispatch, not SMTP;
  Mail::fake tests Mailables, not necessarily Notification mail channels. Use targeted
  tests at each boundary. A fake does not prove after-commit timing, worker rechecks,
  physical delivery or rendering in Outlook. Do not fake the very path being asserted.
- Test commit behavior with real disposable transactions and a controlled local queue/
  capture transport, not an enclosing rollback-only test transaction. Explicitly test
  nested rollback and commit; no real member addresses/secret payloads.
- Use synthetic addresses/identities and non-relaying local capture. Independent CLI
  mail deny guard/recipient allowlist must work with and without test facade fakes.

## 2. Automated coverage matrix (all NOT IMPLEMENTED / NOT RUN by this phase)

| Case family | Required assertions and negative cases | Mechanism / evidence |
|---|---|---|
| NT-01 Event provenance | Every enabled matrix event arises once from an actual persisted transition; drafts/no-op/replayed submission keys/denied operations emit no mail intent | Focused service/Feature cases mapped to event IDs, activity/audit ID → intent → delivery trace |
| NT-02 Recipients | Selected Member only for new internal review; named FO for CommitteeRequest; eligible document FO set as coded; actor excluded except explicit confirmation/security; duplicate IDs collapse | Notification::fake plus intent assertions; exact recipient set, not just assertSentTo one user |
| NT-03 Denials/isolation | Wrong committee/role, unknown/demo-disabled key, expired assignment, inactive/replaced authority, requester/self-review/approval separation, disallowed executive action all exclude mail | Policy/HTTP cases and worker resolver tests for CFIM/CHEAR/CADS; no empty-audience committee fallback |
| NT-04 Transaction safety | Parent rollback, nested rollback, audit sink failure, deadlock attempt rolled back produce no visible intent/queue/mail; successful commit preserves history+intent | Isolated MariaDB transaction tests with fault injection; real after-commit boundary, no blanket fakes masking it |
| NT-05 Post-commit failures | Queue unavailable or wake-up exception cannot turn committed business result into failed save; sweep finds pending; no business replay/candidate cleanup | Stub queue failure after commit; response saved/pending, unchanged file/audit IDs; subsequent sweep capture only |
| NT-06 Dedupe/concurrency | Repeated POST/import key, repeated listener, two dispatchers, lease contention, duplicate queue delivery, same grant renewed/revoked/regranted, repeated scheduler window | DB unique-key race tests; K/G/A identity distinct for legitimate future cycle; one intent per recipient/variant; no-op no send |
| NT-07 Worker stale permission | Capture then revoke assignment/grant/FO or change role, committee, address, archive/delete resource or delete User before processing | Execute delivery with persisted fresh state; suppressed reason, no transport, no resource detail, unchanged business status |
| NT-08 Event relevance | Reviewer reassigned, request returned/cancelled/completed before old action mail, expiry reminder already lapsed or extended | Suppress old action/reminder; current-state notice wording truthful; no obsolete call to act |
| NT-09 Address eligibility | Empty/malformed/case/length edge email, unverified mailbox, changed destination version, deleted account; no account match to imported requester email | Unit + validation/Feature cases; bounded codes not addresses; old-address generic security exception tested separately |
| NT-10 Preferences/security | Operational default off, opt-in/out respected at capture and delivery, unauthorized preference edits fail; mandatory security remains enabled; self-change sends to affected verified account | Notification::fake/intent + worker tests; no preference endpoint assumed until approved |
| NT-11 Loss/security notices | Revocation/expiry generic notice has no lost-resource name/reference/committee or inaccessible CTA; prior-recipient binding required; password/email/admin changes never contain proof/new password | Both HTML/text payload inspection; recipients exact, old-address snapshot scope/retention; deletion suppression |
| NT-12 Retry taxonomy | Definite transient rejects use bounded backoff; invalid/permanent/auth/quota failures handled distinctly; Retry-After/reset respected; no retry storm/attempt multiplication | Fake transport deterministic status sequence + clock tests; attempt counts, next_attempt_at, max age, security quota reserve |
| NT-13 Uncertain send | Provider accepted then disconnect, kill after send/before ack, expired sending lease; no auto resend/failover; operator delivery-only reconciliation | Fault injection between checkpoints; uncertain status retained; business row never re-mutated; finite provider dedupe-window tests |
| NT-14 Queue bounds | notifications/default consumed, overlapping cron excluded, job/transport deadline < actual wall bound < retry_after; default queue not starved | Source/config tests then separately approved host runtime; missing flock/timeout/PHP refuses safely; no resident worker dependency |
| NT-15 Failure hygiene | Sanitized delivery failure, no raw provider exception/DSN/token/address/body in logs/failed payload; failure record outage does not cause replay | Provider exception fixtures containing synthetic secrets; restricted storage review; terminal failure and non-email operator signal |
| NT-16 Secure links | Existing named role-correct authenticated routes; canonical HTTPS host in CLI; no private URLs/signatures/tokens/query passwords; no automatic grant or mark-complete on GET | Render HTML/text then anonymous/wrong-user/cross-committee GET denial on approved isolated target; hostile Host header/request URL cases |
| NT-17 Template safety | Escaped subject/name/reference; no private titles/purposes/notes, CRLF/header injection, HTML/script; multipart HTML/text equivalent; no attachment/CC/BCC/external tracking | Mail::fake/assertQueued for mailables; Notification/mail-channel capture for Notifications; rendering assertions without real transport |
| NT-18 QA no-send | Misconfigured transport/env/config cache/CLI worker attempts external destination; old queued guest job cannot reach real transport | Fail-closed transport + network/allowlist tests without facade fakes; no actual external endpoint needed |
| NT-19 Host/proxy/DNS | Correct APP_URL and HTTPS behind actual approved proxy; From domain alignment; mailbox quota | Offline config tests plus separate H6 staged mailbox/header evidence; source assertion not runtime acceptance |
| NT-20 Legacy guest retirement | No new external operational intake, guest mail/tracking/registration/capability CTA; normal guest middleware/public content and retention unaffected | Only after cleanup approval: route/Feature negative cases and historical archive permissions; retain original QA evidence |
| NT-21 Folder boundary | Council Shared user grant only for target; committee contact unresolved disables mail; no grant acceptance; folder grant never grants binary | FolderDms/PersonalFolder regressions plus email recipient and link tests; real expiry clock tests |
| NT-22 Workflow regression | Document preparation/delivery/receipt and three-stage CommitteeRequest semantics unchanged; approved ≠ completed; legacy path not rewritten | Existing focused workflow suites plus matrix-event additions; linkFulfillment remains non-transition |
| NT-23 Abuse/capacity | Repeated comments/reassignments/requests can't create unrestricted fan-out; per-user/provider budgets; quota does not block mutation; backlog age observable | Synthetic load/bounded queue tests on separately approved target; volume model and thresholds accepted by owner |
| NT-24 Persistence failure | Required intent insert failure aborts local transaction atomically; SMTP failure never does; optional best-effort policy explicitly tested if approved | Fault injection with same connection/history/audit verification; no silent durable-delivery claim |

Do not test unsupported invitation/reset/activation/suspension as though implemented.
If separately approved, Laravel broker/verification expiry/throttle/single-use and
enumeration-safe responses need a **new auth test scope**, not guest mail reuse.

## 3. Existing regression owners to preserve

Source inspection identified these related files; no tests were executed:

- `tests/Feature/NotificationPrivacyTest.php`: database-only transport/preferences
  contract and payload minimization; update narrowly only with approved feature, keep
  no private URL/token/address assertions and add mail-specific denials.
- `NotificationBellTest.php`, `PortalIndicatorsTest.php`: history/read/unread/cache and
  auth ownership; email attempts must not duplicate DB notices or mark them read.
- `DocumentWorkflowTest.php`, `RequestsTest.php`, `DocumentFulfillmentTest.php`,
  `FulfillmentUiTest.php`, `AllCommitteeActivationTest.php`: transitions, shares,
  recipient boundaries and registered committee flows; confirm exact current test
  filenames/selections before requesting execution.
- `FolderDmsTest.php`, `PersonalFolderTest.php`: folder/document independence and grants.
- `CommitteeRequestManagementTest.php`, `CommitteeRequestDetailsTest.php`,
  `CommitteeRequestDraftTest.php`, `MyRequestsTest.php`: creator editing/cancel,
  fulfillment association, registered ownership and no historical-email matching.
- `PasswordPolicyTest.php`, `AdministratorSafeguardsTest.php`,
  `tests/Feature/BatchDProtectedActionsTest.php`: relevant protected-action invariants;
  Batch D remains unarmed, no permission to extend fixed Batch A runner.
- `DeploymentConfigTest.php`, `SchedulerGuardsTest.php`, `ProductionConfigurationTest.php`
  (Unit): config/cron safety; existing Docker-profile guards remain for local history,
  add Hostinger-specific assertions rather than replacing them blindly.
- Existing source/offline `b6-effect-order-source.test.mjs`, upload-no-replay,
  protected-actions and request-workspace guards: preserve uncertain outcomes,
  native submitter value, no proof restoration and existing modal ownership.

Historical guest suites stay preserved until a reviewed cleanup patch maps their
contracts to retention/retirement cases. `assertGuest`/unauthenticated route-denial
coverage is **not obsolete**. No skipped/failed test is relabelled passing here.

## 4. Isolated integration stages

### Local non-relaying capture (approval required to provision/run)

Propose Mailpit or equivalent isolated SMTP capture with external relay disabled,
bound to loopback/private test network. No dependency installed now. Use current
guarded DB target and synthetic User IDs/addresses, independent queue, array/fake by
default, explicit local-capture transport allowlist only for this selection. Exercise
web → committed intent → actual queued worker → capture → sanitized status. Assert
zero outbound Internet mail, zero private attachments, HTML/text/links, duplicates,
rollback and revoked access. Capture service is test infrastructure, **not a Docker
requirement for Hostinger production**.

### Host/provider validation (8.11.9 + separate H6 authority)

Ordinary dev/QA sends no real email. A controlled external validation would need a
new explicit owner authorization for a protected nonproduction Hostinger deployment,
dedicated queue, synthetic identities, owner-controlled allowlisted test mailboxes,
capped send count, sender domain/DNS and provider account. No real student council
recipient or live guest queue. Validate TLS, SPF/DKIM/DMARC Authentication-Results,
canonical HTTPS CTA, actual cron latency/limits, quota, bounce/rejection and outage
recovery. Save sanitized headers/provider IDs and client screenshots privately.
Never record transport credentials/reset tokens. Inbox observation ≠ all-client or
production approval; mark each recipient/client/case separately. No such exception
or validation execution is authorized by Phase 8.11.1.

## 5. Browser and manual UAT

Repeat with **CFIM funds, CHEAR assistance and CADS tracking** authenticated internal
request kinds (not guest tracking), each with distinct PH, selected Member, named FO,
creator as appropriate and outsider. Admin roles: Adviser, scoped Executive and
legacy admin only where currently supported. Use approved synthetic accounts, not
real rosters or real member emails.

1. Create draft: no review email; creator can revision-checked edit; other users denied.
2. PH submits: only selected Member receives action; creator confirmation optional;
   no actor/committee-wide/outsider mail. Reviewer and requester must be distinct.
3. Reviewer completes: only named eligible FO action; old reviewer cannot approve.
4. FO requests clarification: returns correct review stage; old approval email suppressed.
5. Approve/decline/Adviser override: minimal outcome, existing history/proof untouched.
6. Reviewer/FO reassignment while email pending: old action suppressed; new recipient
   receives once; revoked committee membership blocks resource detail and destination.
7. Cancel pending or complete approved: correct notice once, status semantics intact;
   no permanent-delete UI or invented Undo.
8. Upload draft → document review/return/approve/reject → access request/offer → grant
   → authenticated receipt → revoke/expire. Cross-committee and executive binary
   denials must remain; folder grant doesn't authorize download.
9. Password/email/member-scope change: proof never rendered/restored/emailed; failure
   cannot suggest replay; mandatory alert reaches only the bound affected account.
10. Mail/queue outage: business success remains success/pending; notification inbox
    remains usable; no UI claims delivered until evidence supports it.

Email manual checks: Gmail web and mobile, Outlook web and Windows desktop, narrow
phone and desktop widths, images disabled, long name/reference, keyboard links,
screen-reader reading order, 200% zoom and dark mode. Provider free branding is
explicitly reviewed. HTML/text content, official footer and authenticated CTA must
remain clear without a logo; no animation, private attachment or external tracking.

### Existing browser acceptance preservation

Preserve H5 U01–U18 **18 PASS/0 FAIL** and MariaDB **59 tests/379 assertions** exactly
as dated evidence; they do not validate new mail. Any future integration changes the
source and requires a new scoped regression record, not editing old PASS objects.
Map changed routes to existing `committee-requests.mjs`, `all-committee-workflow.mjs`,
`folder-dms.mjs`, `fulfillment-ui.mjs`, notification/auth/admin cases and H5 case IDs
from the accepted manifest **before** requesting runs. No blanket H5 rerun/new intent
or reuse of consumed approval. Source/fake/offline browser evidence is not authenticated
DB/provider/manual AT acceptance. UI unchanged in this audit, so no browser run needed.

## 6. Acceptance and evidence package

Required for later implementation acceptance:

- Approved event/audience/preferences/address policy and mapped negative cases.
- Exact reviewed commit/source diff, tests selected, target/approval references,
  expected effects, no-send/capture controls and result counts (including failures/skips).
- Per enabled event: actor, exact authorized synthetic recipients/excluded recipients,
  committed event → delivery key → attempt/outcome linkage, transport evidence category.
- Rollback, post-commit queue failure, duplicate, stale permission and uncertain-send
  evidence; no replay of successful business operations.
- Branded HTML/text and client matrix; actual hosting limits, quota/cron/HTTPS/DNS
  evidence, operator recovery/retention ownership and signed client decisions.
- All applicable security/workflow regression cases pass on approved target; unresolved
  risks remain explicit. Existing H1/H6/manual/release gates are not auto-closed.

**No tests, counts, delivery results or client acceptance are claimed in this plan.**
