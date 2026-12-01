# Phase 8.11 — Security and privacy requirements

**29 November 2026 · Audit and proposed controls only.**
This section records the audit baseline; subsequent source controls and EN-03/EN-10
corrections are detailed in [the implementation record](EMAIL_NOTIFICATION_IMPLEMENTATION.md).
Database/provider/runtime acceptance stays open; no existing gate is closed. No policy
weakening, credential operation or live migration occurred.
Read with the [audit](EMAIL_NOTIFICATION_AUDIT.md), [matrix](EMAIL_NOTIFICATION_MATRIX.md)
and [architecture](EMAIL_NOTIFICATION_ARCHITECTURE.md). Production **NO-GO**.

## 1. Trust-boundary review

Security Review Progress (source-only, notification scope; not a whole-system pentest):
- [x] Step 1: Map entry points and trust boundaries.
- [x] Step 2: Load relevant Laravel/OWASP guidance.
- [x] Step 3: Inspect notification, mail, recipient and transaction paths.
- [x] Step 4: Separate confirmed source gaps from unverified exploitation/runtime claims.
- [x] Step 5: Record findings and future enforcement requirements.

Entry points: authenticated member/admin form submissions; public contact POST;
HMAC-authenticated import API; public signed guest capability GET/POST; scheduler and
queue workers; provider responses. Existing route groups apply auth/role/active.session,
and owning policies/scopes/step-up protect business mutations. A worker is **not** a
logged-in officer. Provider transport, account address ownership and stale job payloads
are distinct trust boundaries. No exploit or actual disclosure was executed here.

## 2. Confirmed integration risks, not invented vulnerabilities

| ID | Finding and source | Consequence / proposed action |
|---|---|---|
| EN-01 | `routes/web.php:40–53`, `routes/api.php:7`, GoogleFormImportController:12–31 still expose old capability/import flows; signature/HMAC validation exists | Requirements mismatch, **not proof of an authentication vulnerability** under the old design. Retire under separate approved plan; do not reuse for member email. |
| EN-02 | `DocumentRequests::notifyCommittee():600–614` broadcasts to committee members; `CommitteeRequests::notifyUsersNow():838–851` falls back to whole committee when IDs are filtered empty | Adding mail mechanically would create unnecessary/off-policy recipients. Fail closed on empty named audience. Current database behavior is not changed in this audit. |
| EN-02a | Committee request helper queries requested IDs without policy recheck (`CommitteeRequests:851`); class constructors capture subject/detail; no app `shouldSend` found | Stale assignment/membership can leave queued content relevant to the past, not the present. Re-load/re-authorize before mail; do not serialize full resource/notes. Existing inbox privacy after revocation needs its own regression review, not a claim that it is already solved. |
| EN-03 | Notification constructors call afterCommit, but queue PHP default is sync and DB after_commit false (`config/queue.php:16–48`); CR callbacks at :818–831 have no containment | Configuration/dispatch reliability risk. Verify effective worker/database queue later; contain post-commit enqueue failures without rerunning business commands. |
| EN-03a | No durable internal email key/outcome/worker authorization found; ShareExpiring carries title only, AdminSendReceived count only | Those payloads cannot identify/recheck grant/resource on delivery. Add ID-based intent adapter, not title-driven permission checks or generic “delivered” audit entries. |
| EN-04 | Account mail quota/CLI bounds/lock binaries unverified; H1 report remains BLOCKED | Capacity and reliable operation cannot be accepted from source or provider marketing. Retain H1/H6 gates. |
| EN-05 | User.email validated unique/syntax; User does not implement MustVerifyEmail; no reset/verify/invite/suspend routes | Registered ≠ verified mailbox ownership or active membership. Approve address-verification policy before operational mail; do not invent suspension controls or weaken Google/local-proof restrictions. |
| EN-06 | NotificationPrivacyTest:60–69 pins database-only | Future mail contract must add preference/transport/authorization tests while retaining unrelated privacy assertions. No test weakening now. |
| EN-07 | `CommitteeRequests::notifyRequesterOfDecision():809–824` queues to stored requester_email and declined note; CommitteeImports:31–44 sets created_by null | Not an authenticated account recipient. Legacy send must be retired/gated by approved no-guests transition; no account match by address alone. |
| EN-08 | `failed_jobs.payload/exception` are longText (`0001_...create_jobs_table.php:37–44`); mail log transport exists | Privacy risk if new mail carries tokens/PII/provider errors; not evidence that secrets have leaked. Minimize payload, sanitize failures and restrict storage. Log mail is unsuitable for real reset tokens/PII. |
| EN-09 | `scripts/uat.php:55` forces array; UatEnvironment:20–46 checks DB/storage but not mail; ProductionConfiguration:30–51 has no nonproduction egress guard | Partial safe runner pattern, not universal no-send enforcement. Require independent application/worker transport deny control and network/recipient isolation before integration QA. |
| EN-10 | `DocumentVersions::createRevision():91–170` queues an afterCommit database notification and has an outer exception catch deleting newly stored revision bytes | Confirmed broad cleanup boundary; post-commit queue-insertion exception could enter it. Reproduction/actual data loss NOT VERIFIED. Require failure-injection review/approved correction before mail integration; no change made here. |

These findings remain **OPEN** for implementation/design disposition. None closes or
renumbers existing QA-8.9, B4, E2, H1–H7, manual or deployment findings.

## 3. Proposed recipient authorization contract

1. Capture **account IDs**, resource ID and immutable event/cycle from committed
   owning service, not request-supplied email, hidden form fields, free-text requester,
   entire committee membership or CMS contact directory. Existing contact is separate.
2. Intent capture requires current policy and event responsibility: DocumentPolicy,
   DocumentRequestPolicy, CommitteeRequestPolicy, FolderPolicy/FolderAccess, Registry
   and configured WorkflowAuthorities. Each grant separately binds resource, recipient,
   source request, approved version and expiry. Unknown/demo-disabled committee denies.
3. Worker re-loads persisted User and all relevant assignments/authority/grant data;
   never trusts serialized relation/cache, stale session freshness or legacy-null
   revocation markers. Deleted account, invalid/changed/unverified destination,
   inactive/expired assignment, changed reviewer/FO, expired/revoked grant, archived/
   missing resource, superseded action or declined permission ⇒ **suppressed**, with
   bounded reason code. No fallback to other committee members or administrators.
4. Resolve worker policy with explicit stored committee context. Existing
   `CommitteeContext::current(request(), $user)` checks are HTTP-session-oriented:
   do not fabricate a user session or silently bypass them in CLI. Design a narrow
   context-aware eligibility resolver shared with policy rules and test equivalence.
5. Check both resource **visibility** and stage **responsibility**. Review assigned to
   one Member cannot notify all Members/FOs; FO action uses named assignment for
   CommitteeRequest. Document workflow's eligible FO set differs and stays explicit.
6. Suppress actor for operational events except opted-in confirmation; mandatory
   security notices intentionally reach the affected account even when self-initiated.
7. Access-loss notices cannot meet resource view after revocation. Default suppress;
   if approved, permit only generic account-level text to previously bound recipient,
   with no resource reference/title/committee or inaccessible CTA. Deleted accounts
   still suppress. This exception must not become a resource authorization bypass.
8. Old-address security warning may use previously verified destination encrypted at
   transition; new-address ownership is not inferred. No other recipient or resource
   information in that message. Define retention and support escalation explicitly.

**Residual race:** authorization may be revoked after the final local check or while
the provider holds a message. No local policy can retract an accepted email. Keep
payload generic, avoid future-dated provider scheduling, use short relevance windows
and reauthorize CTA on every GET. Do not claim perfect revocation after transport.

## 4. Content, links and transport

- No private attachments, binaries, screenshots, storage paths/hashes, public/private
  download URL generation, signed guest capability, authentication proof, passwords,
  OAuth tokens, session/CSRF values or contact/recipient lists.
- Use current registered user's name only as needed; references/committee/status only
  if independently authorized. Purpose/rejection notes, comments, financial amounts,
  student details and private document titles stay inside authenticated portal.
- Link to the **existing** role-correct routes enumerated in the matrix, generated
  from a trusted HTTPS canonical application URL. No host-header/user-supplied links,
  magic login or permission grants. Re-check resource policy when clicked.
- Authentication reset/verification links are a separately approved exception to
  token-free operational URLs: use Laravel broker/verification mechanisms, short-lived
  tokens, throttle, trusted hosts, generic enumeration-safe responses and no logs.
  No custom recovery endpoints/tokens or password-delivery email under this proposal.
- One To per message; no CC/BCC committee mailing. Fixed sender and authorized Reply-To,
  no caller-provided transport/From; validate/escape all names/subject/template data.
- Authenticated TLS transport with certificate validation, finite connection/read
  deadlines, quota/rate controls and bounded retries. No SSL verification disable,
  unauthenticated sendmail fallback, unlimited bulk or automatic paid overage.
- Sender domain ownership, aligned SPF/DKIM and DMARC, provider contract/privacy terms,
  retention and data-region approval before production. Avoid open/click tracking
  pixels, URL rewriting and exporting council address lists to marketing contacts.
- Secrets provisioned only by owner via existing protected hosting configuration;
  no `.env`/API keys in Git, prompts, screenshots or diagnostic output. This phase did
  not inspect credentials or actual effective mail settings.

## 5. Abuse, operational status and retention

Limit events at existing authenticated mutation throttles plus per-account/category,
per-origin-event and global-provider budgets. Prevent repeated comments/reassignments
from becoming notification spam; coalesce optional low-priority reminders only where
legitimate action visibility remains intact. Preserve mandatory security alerts under
reasonable anti-abuse limits with explicit operator escalation, not silent dropping.

Use delivery IDs and bounded codes in logs; omit raw email bodies, addresses, tokens,
URLs/query strings, provider exception strings and full resource models. Required
security audit remains immutable and same-transaction; email attempts use separate
records with causation, never edit/delete business activity to hide failure. Failed-job
retention/private access and delivery-record cleanup require owner policy; neither
purging historical rows nor running current housekeeping is authorized here.

Only definite transport rejection/failure may retry automatically. Acceptance then
lost acknowledgement/worker kill is **uncertain**, needs reconciliation, and must not
produce a workflow error advising another submit. Operator recovery cannot re-run
DocumentRequests/CommitteeRequests/ProtectedCommand. Provider accepted ≠ delivered;
mail open ≠ receipt acknowledgement or completion. Fakes ≠ real transport acceptance.

## 6. Development/QA no-send boundary

Proposed mandatory controls before any mail integration run:

- Default development/QA to array or an **isolated non-relaying local capture**;
  deny external transports in web **and independent CLI workers**. Do not use log
  mail for real credentials/tokens or personal data.
- Use synthetic users/addresses and a new isolated QA queue/database; never drain old
  jobs (including guest jobs) with newly configured external SMTP credentials.
- Network/transport isolation and recipient allowlist are independent of env label
  and Mail::fake. Test attempted transport substitution, config cache and worker restart.
- Later H6 provider validation requires a separate one-shot approved staging scope,
  fixed owner-controlled test mailbox allowlist and capped sends. No mail to actual
  council members. Approval must explicitly reconcile that controlled transport test
  exception with ordinary QA's zero-external-send rule; it is **not authorized now**.
- No blanket `queue:retry all`, guest retries, scheduler starts, mail credentials,
  dependency installation or live connectivity probes under this audit authorization.

Enforcement and acceptance cases are specified in the
[test plan](EMAIL_NOTIFICATION_TEST_PLAN.md); they are **not implemented/passing**.
