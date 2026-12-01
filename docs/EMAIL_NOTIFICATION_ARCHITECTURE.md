# Phase 8.11 — Proposed email architecture, hosting and design

**Historical proposal — superseded by the implementation record.** This document
retains the original options and trade-offs for context; its `notification_deliveries`,
attempt-ledger and preferences sections are not approved implementation scope. The
current design is native Laravel Notifications/Mail on the database queue as recorded
in [EMAIL_NOTIFICATION_IMPLEMENTATION.md](EMAIL_NOTIFICATION_IMPLEMENTATION.md).
No Hostinger delivery acceptance is claimed; operational email remains disabled.
Source findings: [audit](EMAIL_NOTIFICATION_AUDIT.md). Event scope:
[matrix](EMAIL_NOTIFICATION_MATRIX.md). Production remains **NO-GO**.

## 1. Recommended architecture

Retain **one Laravel application, existing service owners, Laravel Notifications,
Markdown mail and database queues**. Keep database notifications as the in-app source
of truth. Email is a supplemental delivery channel, not a workflow state or permission.

| Option | Assessment |
|---|---|
| Add mail to every existing via() | Reject: committee broadcast helpers, scalar title-only payloads, no preferences/delivery-time authorization or durable email dedupe. |
| Notifications + afterCommit only | Simple and reusable for best-effort mail; rollback-safe dispatch, but crash/queue-insertion gap after business commit and no durable delivery outcome. Insufficient for the proposed security reliability baseline alone. |
| Small transactional email outbox + Notifications | **Recommend**, subject to schema/persistence policy approval. Captures real event and recipient intent atomically, reconciles missed enqueue and suppresses duplicates without external broker. |
| New Mailables for every event | Unnecessary parallel hierarchy. Reuse Notifications for account recipients; Mailables remain appropriate for ContactMessage and any later approved framework-auth customization. |
| Domain event/listener for each service | Optional typed integration boundary, not a prerequisite. No app event/listener hierarchy found. Call one narrow email-intent service from existing owning transitions; introduce typed after-commit events only where they reduce coupling. |
| Model observers | Reject for workflow triggers: saves/no-ops/imports/retries are not always legitimate transitions and observers do not express actor/policy/transaction causation. |
| Redis/Horizon/Supervisor/resident worker | Not the Premium deployment design; not required. |

### Proposed flow (not implemented)

1. Existing policy/locked service mutation validates the actual transition and
   persists its existing history/activity/security event. Capture a **stable committed
   event identity**, not a fresh UUID on every retry or a timestamp-only dedupe key.
2. In that **exact owning database connection/transaction**, capture bounded email
   intents for authorized **named account recipients**. Unique key:
   `(origin_event_id, recipient_key, channel, notification_variant)`; include grant
   generation/expiry cycle when the event represents renewal. Recurring legitimate
   transitions use distinct activity/history IDs. No-op/duplicate request = no new intent.
3. An after-commit wake-up may enqueue intent IDs on the existing database queues.
   Catch enqueue failure outside the business transaction; committed data remains
   committed. A bounded periodic sweep recovers pending intents without replaying the
   business operation. It must not scan old activities to backfill unsolicited mail.
4. A bounded queued delivery job claims a due intent under a short row lock/lease,
   then releases the DB transaction. It re-loads account, verified destination,
   committee membership/expiry, workflow assignment and resource policy. Recheck
   preferences and event relevance. Deny missing/deleted/ineligible recipients.
5. Render only approved minimal fields. Send via the existing Laravel notification
   mail channel. The delivery job can use `Notification::sendNow(..., ['mail'])`
   **inside the already asynchronous job** to avoid recursively queuing a second
   mail notification. Existing database notifications keep their current path and
   are not recreated by email retries. A mail-only orchestration adapter around the
   existing classes is acceptable; a second notification business state machine is not.
6. Record sanitized attempt outcome separately. Transport acceptance is **accepted by
   provider**, not inbox delivery/read or workflow completion. Generic failed_jobs is
   a last-resort diagnostic, not the email delivery record.

`toMail`, channel-specific `shouldSend` and (where normal notification queuing is used)
`viaQueues` are supported by Laravel 13; source:
`vendor/laravel/framework/src/Illuminate/Notifications/NotificationSender.php:204–210,255–256`.
`afterCommit` is supported in `SendQueuedNotifications.php:106–108`. The exact
orchestration/API design must be settled and tested in 8.11.2/8.11.7, not enabled here.

### Transaction boundaries and compromises

- `DocumentWorkflow::transition():246–307` and most CommitteeRequests methods already
  own transactions with history/activity. Insert intents there, not in controllers
  after redirects. All nested writes must roll back together.
- `ProtectedCommand::run():29–81`, `ProtectedCommandScope::record/finish():66–153`,
  `MemberAccountChanges::update():36–117` and ProtectedAction require the exact owning
  connection, persisted delta, locked actor/session and mandatory success audit.
  Email must not wrap them in a new outer transaction, relax proof or reuse a session
  as worker authentication. Reuse **committed event causation**, not request proof data.
- Existing `DB::afterCommit` callbacks in `CommitteeRequests:818–831` have no local
  exception containment; notification enqueue can throw after commit. Correcting this
  in an approved integration must preserve saved/pending semantics, never suggest replay.
- `DocumentRequests::createOffer():83–117` and account creation
  `MemberAccountController::store():112–125` are not encompassing transactions. Decide
  the narrow safe owning transaction under their existing policy/A5 gates before adding
  durable intents. Do not claim afterCommit alone fixes partial business writes.
- `DocumentVersions::createRevision():91–170` has a broad cleanup catch around its
  transaction/after-commit notification path. Review enqueue-after-commit failure
  before integrating mail so committed revision bytes cannot be removed as rollback
  cleanup (audit EN-10). This is not covered merely by uploadDraft's contained callback.
- **Persistence-failure decision:** a required atomic security-email intent write that
  fails must abort its owning DB transaction; this is local intent persistence failure,
  not SMTP failure. Optional operational mail may be best-effort only if the owner
  accepts detectable loss. Do not silently swallow intent insert errors and claim
  durable reliability. Approve which events require atomic intent before implementation.
- SMTP/network failure occurs only in the worker and cannot undo successful business
  writes. Queue wake-up failure is recoverable from durable intent. Audit failure
  retains its existing rollback requirement; email must not weaken it.

## 2. Proposed data changes — not migrations

Reuse existing `notifications`, `jobs`, `failed_jobs`; do not rebuild them or put email
status in document/request rows or modify the append-only security ledger schema.

| Proposed additive storage | Minimum fields and constraints | Why / decisions |
|---|---|---|
| `notification_deliveries` (outbox and outcome) | ID, stable origin/event type, resource type/ID, recipient user ID + bounded recipient key, channel, variant/template version, committee context, status, attempts, next_attempt_at, claim/lease identity + expiry, provider ID, accepted_at, sanitized failure code, created/updated timestamps | Unique event+recipient+channel+variant; index status/next_attempt_at and lease expiry; FK/deletion behavior must suppress deleted users without deleting business history. Store IDs not serialized resources or content. No permanent recipient address for normal operational mail. |
| `notification_delivery_attempts` (if required) | delivery ID, ordinal, started/finished time, outcome code, provider ID | Unique delivery+ordinal; short bounded diagnostics, no raw provider exception or rendered mail. Could initially retain a bounded summary on deliveries if full attempt history isn't needed; owner decides. |
| `notification_preferences` | user ID, approved operational category, mail_enabled, changed_at | Unique user+category, default operational mail off until opt-in. Mandatory security policy cannot be disabled here. No new preference UI until scoped approval. |

Use MariaDB/InnoDB additive migrations later; test uniqueness and claim races on an
approved disposable MariaDB target. Event identity may reference existing document
history/activity or protected audit event IDs; keep reference semantics explicit even
when parents are archived/deleted. Grants may be updated in-place: share ID alone is
not a generation. Capture the relevant grant cycle/expiry or stable activity ID.
Do not add invitations, account-status fields or a guest-to-user FK in this scope.

Email-change alerts to a **previously verified old address** are the exceptional case:
minimal encrypted destination snapshot with bounded retention/old-address binding may
be needed, because current User.email has changed. This requires explicit privacy
approval. Normal operational delivery suppresses on destination-version drift, rather
than rerouting historical notifications to a new address. Verification tokens never
belong in outbox metadata or failed-job exception text.

## 3. Retries, duplicates and failure recovery

Proposed states: pending, sending, accepted, suppressed, failed, **uncertain**. These
are delivery-only states; do not reuse approved/declined/completed business status.

- Short claim transaction, nonblocking worker lock and per-delivery unique lease;
  network I/O **outside row locks**. One recipient per message. Claim uniqueness
  suppresses concurrent workers but does not solve remote SMTP idempotency.
- Suggested starting policy: at most 3 attempts with 1/5/15-minute backoff plus jitter,
  ≤24-hour relevance window, quota-aware next_attempt_at. Tune to actual mailbox limits
  and cron cadence; critical alert latency needs explicit owner acceptance. No arbitrary
  unlimited tries or nested HTTP retries multiplying sends.
- Retry definite pre-accept transient failures; permanent invalid address/auth/config
  failures stop and alert the operator through a non-email fallback. Handle quota/rate
  limits using provider Retry-After/reset windows and reserve capacity for security.
- **Ambiguous SMTP outcome:** send may be accepted before disconnect or worker death.
  A Message-ID/ShouldBeUnique/local outbox flag is not remote exactly-once delivery.
  Stale sending lease becomes uncertain, not automatically pending. Reconcile provider
  logs/IDs under approval; never retry the business submission. If provider idempotency
  is supported, retry the same immutable payload/key only within its documented window.
- Never auto-failover to another provider after ambiguous acceptance. The configured
  smtp→log fallback (`config/mail.php:82–88`) must not report delivered success.
- Failure recovery operates on the **delivery**, rechecks authorization and freshness,
  and cannot resend accepted/suppressed/uncertain mail blindly. No general queue:retry
  all procedure. Failed payloads may contain PII/secrets: private access, sanitized
  diagnostics and owner-approved retention/pruning are required. Current housekeeping
  code does not substantiate generic failed-job pruning despite its broad description.
- Track pending age, accepted/failed/suppressed/uncertain counts, last cron heartbeat,
  provider quota headroom and inbox/bounce evidence separately. No new audit dashboard
  is assumed. Provider webhooks are optional future scope requiring signed, deduped,
  rate-limited endpoint approval; they are not needed to claim provider acceptance.

## 4. Hostinger Premium assessment

**DOCUMENTED** below = official provider publication consulted 29 November 2026.
**TODO: verify** = not observed on the purchased account. No credentials, SMTP, DNS,
hosting session, port probes, cron setup or infrastructure changes were used.

| Concern | Published evidence / local source | Account acceptance still needed |
|---|---|---|
| SMTP | [H-SMTP] documents smtp.hostinger.com, authenticated mailbox, 465 implicit TLS or 587 STARTTLS; outgoing 25 closed on Web/Cloud | Exact mailbox/product, TLS/certificate validation and outbound reachability from approved staging. No arbitrary-port assumption. |
| Sending limits | [H-MAIL] trial/legacy 100/day; paid Starter 1,000/day, Standard/Premium **email** 3,000/day, per mailbox rolling 24h | Hosting Premium ≠ Business Premium Email. Included mailbox may be a time-limited trial, not permanent free sending; capture expiry, renewal and minute/hour quotas. |
| PHP mail/sendmail | [H-SMTP] 10/minute, 100/day unauthenticated | Not recommended: weak operational visibility/deliverability and low quota. |
| Cron/scheduler | [H-CRON] publishes every-minute syntax; [H-COUNT] Premium+ permits unlimited cron job count | Exact purchased-plan cadence, CPU/process lifetime/concurrency and kill policy. Minute syntax is not guaranteed minute completion or zero delay. Retain older H1 gaps until account evidence exists. |
| PHP web resources | [H-LIMITS] Premium v6: 1 CPU/2 GB plan RAM; 1,536 MB PHP memory, 360 s web execution | Do not equate web limits to CLI limits; pin PHP 8.5 executable/extensions and actual cron memory/time limits. Published plan versions differ. |
| Database queue | Existing database driver + two Hostinger wrappers | MariaDB DB access, `timeout` and `flock` binaries, signal/child-kill behavior, dedicated scheduler cache tables, bounded drain and overlap exclusion. No persistent worker, Supervisor, Redis, root or Docker dependency. |
| Queue fairness | Wrapper drains notifications,default in priority order, memory 128 MB, wall timeout 120 s; retry_after default 180 s | Measure backlog/default starvation. If security needs a separate queue, worker config and regression scope need approval; don't create an unconsumed queue. Transport deadlines must fit inside worker bound with margin. |
| Retry/failure handling | Laravel jobs/failed_jobs and proposed durable intents | Prove cron outage recovery, bounded provider retries, worker death and uncertain-send handling; establish operator and private log retention. |
| HTTPS/URLs | Existing authenticated route families; production proxy guard | Correct canonical HTTPS APP_URL for CLI-generated links, trusted host/proxy configuration, valid cert/renewal. H1 proxy evidence stays open. |
| DNS | [H-DNS] describes MX/SPF/DKIM/DMARC configuration | Owner control of sender domain/subdomain, one merged SPF record, provider DKIM, DMARC alignment and reports; no example records copied blindly or existing university MX replaced. |
| Overall H1/H6 | `production-readiness/H1_HOSTINGER_CAPABILITY_REPORT.md:5–38,74–85` | H1 remains BLOCKED; written DMS storage permission and runtime provider/manual/release gates are not closed by public documentation. |

### Practical provider choices — no selection/account/purchase

| Option | Published cost/limits as consulted | Fit and risks |
|---|---|---|
| Existing Hostinger mailbox SMTP | Trial/legacy 100/day; paid mailbox tiers above; actual cost/renewal **TODO: verify** | Lowest integration cost, built-in Laravel SMTP and no new dependency. Potentially enough for small scoped volume. Must budget contact traffic too; limited structured feedback and no documented SMTP idempotency guarantee. No uptime/inbox claim. |
| Resend SMTP or HTTPS API | [R-PRICE] free 3,000/month and 100/day; Pro starts USD20/month for 50,000. [R-IDEM] API and SMTP header idempotency retained **24h** | SMTP uses existing transport; API needs approved client/transport work (no optional client in lock). Domain verification, external processor review, quotas and egress required. Finite idempotency window is useful, not permanent exactly-once. Disable click/open tracking. |
| Brevo SMTP or HTTPS API | [B-FREE] free 300/day, no rollover, provider retry queue up to 1,000 beyond cap; free branding. [B-PRODUCT] paid Starter advertised USD9/month/5,000, API idempotency **30 min** | Larger free daily budget; SMTP avoids dependency. Account sending activation, branding acceptance, retention and API-specific idempotency verification required. Provider-held mail may outlive authorization: keep payload generic; do not submit past quota for uncontrolled delayed delivery. Paid terms vary; no purchase approved. |

No free-tier uptime guarantee or production deliverability is verified for any option.
Recommendation: first estimate **peak** sends from the approved matrix: transitions ×
specific recipients + retries + contact/security reserve; compare daily and monthly
limits and leave headroom. Prefer existing authenticated SMTP if the actual entitlement,
budget, failure semantics and volume fit; otherwise ask the owner to compare external
free transactional tiers. Do not create accounts or select a paid fallback automatically.
HTTPS APIs are conditionally compatible with PHP/cURL/OpenSSL on shared hosting;
actual port 443 egress/TLS/DNS resolution and package requirements remain unverified.

## 5. Unified email design proposal

### Verified branding sources

- Council mark default `/assets/logos/chs-sc-logo-128.png` in
  `resources/views/components/brand-logo.blade.php:7–9`; login brand at
  `resources/views/auth/login.blade.php:17`.
- Portal: `public/css/workspace-reference.css:4–16` uses forest **#123e30**, sage
  **#e5ecdf**, cream **#f5f4f0**, neutral ink **#182d28**. Public landing uses pine
  **#10583f**, ivory **#fbfaf7**, lime **#c1cf24** (`landing-reference.css:2`).
- Body/display fonts Onest/Poppins in `layouts/base.blade.php:37–38`; email should
  use system Arial/Helvetica/Segoe UI instead of loading external web fonts.
- Official committee keys/names/kinds in `config/committees.php:25–52`; use Registry,
  not duplicated labels. Demo slots remain DEMO / UNVERIFIED and never real recipients.
- Current `emails/committee-request-decision.blade.php:1–15` has reference/status
  but no authenticated CTA, personalized greeting or reusable branded footer; current
  declined notes must not be copied into future minimal operational mail.

### Proposed template contract (8.11.3; no template edited)

One responsive, roughly 600px-wide single-column email on neutral/white surfaces,
forest header/button, subtle sage dividers. Use Laravel Markdown components with a
reviewed local email theme or controlled table-based HTML plus explicit text view.
Do not import portal CSS: flex/grid/custom properties/JS/SVG illustrations will not
render consistently in Outlook.

Required order: text brand + optional 48–56px raster logo with fixed dimensions/alt →
short heading/preheader → escaped “Hello {first/display name}” (fallback “Hello”) →
one concise explanation → approved reference and status/committee metadata → one
authenticated CTA → readable fallback link → official system footer + automated-message
disclaimer and approved support destination. State timestamp in PHT when included,
store timestamps UTC. No dynamic confidential title/purpose in subject or preheader.

Example **proposed copy**:

> CHS SC · UIM — Review requested  
> Hello {name}, a request has been assigned to you for review.  
> Reference: {authorized reference} · Committee: {authorized abbreviation}  
> Status: Awaiting review  
> **Open request** — sign in with your registered account.  
> This automated notice does not grant access. Check UIM for the current status.

Use escaped template variables, real semantic headings, 16px body/comfortable line
height, ≥4.5:1 text contrast, underlined fallback links and ≥44px CTA height. Include
all meaningful content/CTA in multipart text/plain. Render with images blocked; logo
must be optional. Prefer owned HTTPS raster asset or reviewed embedded public logo,
never private attachments or remote third-party fonts/pixels. Keep HTML well below
Gmail clipping size (~102 KB); aim for <80 KB HTML and small logo.

Test Gmail web/mobile, Outlook desktop/web, phone widths and dark-mode inversion.
Explicit background/text colors help but dark mode cannot be guaranteed identical.
No JS, animations, forms, video, external CSS, personal portraits or committee roster
lists. Provider branding (e.g. Brevo free) needs client acceptance. Optional-mail
preference link must use an existing authenticated destination or an explicitly
approved future one; no fabricated unsubscribe route.

## 6. Public sources and evidence scope

All consulted **29 November 2026**; links are publications, not account acceptance.

- [H-MAIL](https://www.hostinger.com/support/4625828-parameters-and-limits-of-hostinger-email/) — directly fetched; mailbox tiers, trial entitlement and limits.
- [H-SMTP](https://www.hostinger.com/support/how-to-fix-smtp-email-sending-errors-on-hostinger/) — directly fetched; ports, authentication and sendmail distinction.
- [H-CRON](https://docs.hostinger.com/websites/cron-jobs) — directly fetched; minute syntax and shell/PHP tasks.
- [H-COUNT](https://www.hostinger.com/support/1583765-how-many-cron-jobs-can-you-set-up-in-hostinger/) — official indexed search excerpt; Premium+ job count, not account runtime evidence.
- [H-LIMITS](https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/) — official indexed search excerpt; versioned Premium limits, not CLI limits.
- [H-DNS](https://www.hostinger.com/support/8671319-set-up-a-domain-for-hostinger-email-manually/) — official indexed search excerpt; SPF/DKIM/DMARC; no DNS account inspected.
- [R-PRICE](https://resend.com/pricing) and [R-IDEM](https://resend.com/docs/dashboard/emails/idempotency-keys) — directly fetched; pricing and 24h bounded dedupe.
- [R-SMTP](https://resend.com/docs/send-with-smtp) — official indexed search excerpt; SMTP integration and idempotency header.
- [B-FREE](https://help.brevo.com/hc/en-us/articles/208580669-FAQs-What-are-the-limits-of-the-Free-plan) and [B-PRODUCT](https://www.brevo.com/products/transactional-email/) — directly fetched; limits, branding, SMTP/API, provider-held retry and advertised API dedupe window.
- [Laravel 13 Notifications](https://laravel.com/docs/13.x/notifications), [Queues](https://laravel.com/docs/13.x/queues), [Mail](https://laravel.com/docs/13.x/mail) — version-specific Boost results and local framework source.

Published pricing/features can change. Reconfirm at owner selection and hosting
validation; API idempotency edge cases, provider account activation and delivery SLA
remain **TODO: verify**. No email was sent to validate these claims.
