# Phase 8.11 email notifications — implementation record

**29 November 2026 · Local implementation and focused database acceptance PASS · Production NO-GO.**

This replaces the earlier 8.11.2/8.11.7 foundation stack with a minimal build on
native Laravel Notifications, Mail, the database queue and the existing Hostinger
cron queue worker. The owner reports one authorized Gmail SMTP test was accepted.
Focused QA database migration and Feature acceptance have passed; Hostinger deployment
validation and production activation remain deployment-dependent and open. The
owner-reported one-time Gmail SMTP acceptance is recorded below; it did not enable the
global flag or validate Hostinger delivery.

## Design

- **One entry point:** `App\Services\MemberEmails::queue($user, $event, $subject, $lines, $actionUrl, $actionLabel)`
  writes the dedupe intent in a short database transaction and registers its queue
  dispatch after that transaction commits. Calling it inside a business transaction
  nests the insert in that transaction, so its dispatch waits for the outer commit.
- **Duplicate prevention:** a `notification_emails` row with a unique `dedupe_key`
  (`sha256(event|user_id)`) is inserted atomically. The `$event` string must include
  the resource id (for example `committee_request.decided:42`) so a repeat of the
  same event for the same member is a no-op.
- **After commit only:** `SendMemberEmail` uses `afterCommit()`, so the job is pushed
  only if the owning transaction commits. A rolled-back change sends nothing.
- **Delivery:** `SendMemberEmail` runs on the existing `notifications` database queue
  (processed by `scripts/hostinger/cron-queue-worker.sh`) and sends
  `MemberEmailNotification` (mail channel only) synchronously inside the job. It is
  idempotent on `sent_at`, so a duplicate job cannot send twice.
- **Recipients:** registered members only. The account is re-read at send time; the
  current address must be valid and have a non-null `email_verified_at`, and the role
  must still be `member`. Google sign-in already validates Google's verified-email
  claim and exact current address; it refreshes that timestamp. Changing the address
  clears it. No guests, committee-wide fallback, email to the acting user, or stored
  address snapshot. Recipient authorization remains the event caller's responsibility:
  it must pass only the existing policy-authorized responsible member.
- **Retries:** the queue's own bounded retries — `tries = 3`, backoff 60s/300s.
  There is no separate lease, attempt ledger or recovery command.
- **Templates:** Laravel's built-in MailMessage markdown (greeting, lines, action,
  salutation). No custom mail views. The action link is dropped unless it starts with
  `app.url`.
- **Kill switch:** `config('email-notifications.enabled')` (env
  `UIM_EMAIL_NOTIFICATIONS_ENABLED`, default false). The job also refuses to relay
  through a live mailer outside production (array/log only).
- **In-app notifications are unchanged** and stay database-only; `via()` still
  returns `['database']` and `NotificationPrivacyTest` is untouched.

Known trade-offs: the job locks the one intent row while sending, preventing concurrent
duplicate jobs but holding a DB transaction across SMTP for at most the 30-second job
timeout. If SMTP accepts a message but the connection/DB then fails before `sent_at`
commits, the queue retries and the member may receive a duplicate. Bounded retries were
preferred over a lease/state machine/recovery sweep for this scope. If queue dispatch
fails after the intent commits, the contained post-commit effect logs it; without a
recovery sweep, that intent remains unsent and needs operational inspection.

There is no generic policy engine in the mail helper. Each future event producer must
select its recipient using the same existing policy/participant decision that controls
the corresponding in-app notification; no broadcast fallback is permitted.

## Schema (QA migration verified; production remains gated)

`notification_emails`: `id`, unique `dedupe_key` (char 64), `user_id` (FK, cascade),
nullable `sent_at`, timestamps. No address, subject, body, token or raw error is
stored. `down()` refuses disposal. The owner reports the focused QA migrations passed;
the migration was not applied to Hostinger/production.

## Approved event wiring (source only)

- Committee requests: submission for review, review start/completion, final approval
  or rejection (including override), and completion. Mail uses existing explicit
  creator/assignee/reviewer IDs and excludes the actor.
- Documents: submission/resubmission, approval and rejection. Mail uses the existing
  reviewer/uploader recipients selected by `DocumentWorkflow` authorization.
- Access requests and offers: submission uses the same committee-member audience as
  the existing in-app notification; decisions go only to the existing request creator.
- Committee final decisions no longer send to the free-form `requester_email` field;
  they use the registered member participant path above, so this integration does not
  add guest/arbitrary-address mail.
- Content is generic: event title plus short description, no document title, note,
  filename or contents. Links use existing authenticated member routes; their existing
  policies remain authoritative on click. In-app Notifications remain unchanged.

Admin-provisioned members can request Laravel's signed verification email from Profile
without Google OAuth. The throttled resend route refuses while the global flag is off;
successful verification sets `email_verified_at`, while any address change clears it.
Workflow mail uses the shared `MemberEmailNotification`; verification uses Laravel's
standard verification notification.

## Files

Added: `app/Services/MemberEmails.php`, `app/Jobs/SendMemberEmail.php`,
`app/Notifications/MemberEmailNotification.php`, `app/Support/CommittedEffect.php`,
`config/email-notifications.php`, the migration above,
`tests/Unit/MemberEmailTest.php`, `tests/browser/member-email-source.test.mjs`.

Modified: `app/Services/CommitteeRequests.php`, `app/Services/DocumentRequests.php`,
`app/Services/DocumentWorkflow.php`,
`app/Services/DocumentVersions.php` (post-commit effects via `CommittedEffect`; the
revision cleanup keeps its confirmed-rollback guard), `app/Services/MemberAccountChanges.php`
(clear verification on address change), `app/Services/ProtectedProfileChanges.php`,
`app/Http/Controllers/Auth/GoogleController.php` (record existing verified Google claim),
`app/Models/User.php`, `app/Http/Controllers/Member/EmailVerificationController.php`,
`routes/web.php`, `resources/views/member/profile.blade.php`, `.env.example` (flag false).
Removed the old free-form `requester_email` decision Mailable/view; imported requests
without a registered member owner no longer receive external email.

Removed: the custom event registry/handler/event classes, recipient trust and
eligibility layers, delivery state machine and lease/uncertain handling, outbox,
preferences service and tables, delivery-attempt table, destination filter,
restricted mail manager, dedicated SMTP mailer, service provider, recovery command,
scheduled recovery entry, and the three superseded test files.

## Validation

- `tests/Unit/MemberEmailTest.php` — 5 tests: deliverability (member only, valid
  current address, unsaved account denied), mail-only reusable notification, action
  handling, job queue/tries/backoff/after-commit, disabled flag sends nothing.
- `tests/browser/member-email-source.test.mjs` — 8 guards: flag default false and old
  stack removed, existing notifications database-only, unique key + after-commit +
  idempotent job, workflow effects post-commit.
- `php -l` on changed files, scoped Pint, `git diff --check`: clean.
- Owner-verified isolated QA result: all migrations passed;
  `MemberEmailWorkflowTest` passed **5/5 tests, 29 assertions** (55.630s, 58.50 MB).
- No personal SMTP credentials were stored; production email remains disabled.
- Owner-reported: one synchronous Gmail SMTP test to the authorized recipient was
  accepted using the shared notification template. No credentials were stored in
  the repository; the test did not validate Hostinger SMTP or cron delivery.

## Remaining deployment requirements

- Validate Hostinger SMTP, database queue processing, cron cadence, bounded worker
  timeout/lock behavior and mailbox quotas in staging.
- Keep `UIM_EMAIL_NOTIFICATIONS_ENABLED=false` in production until staging validation
  and separate explicit activation approval. H0–H7 and production NO-GO are unchanged.

## Remaining 8.11 plan (minimal)

1. Validate the prepared Hostinger SMTP, database queue and cron setup in the approved
   staging environment, including bounded worker/lock behavior.
2. Obtain separate explicit approval before enabling production notifications.

## Final functional acceptance continuation — 1 December 2026

Source-only continuity update (runtime acceptance remains pending):

- `SendMemberEmail` now releases a queued job while the kill switch is disabled instead of consuming it; the job still has bounded retries, so an exhausted release remains in `failed_jobs` with its intent unsent. A non-production live mailer throws visibly rather than marking the intent sent.
- SMTP mailer timeout is finite (`MAIL_TIMEOUT`, default 10 seconds). This is a transport bound, not proof of worker wall-clock/PCNTL behavior or exactly-once delivery.
- Offer-recipient email intents are inserted within the offer's owning transaction; only in-app delivery is deferred. Recipient intents continue to use the existing target committee audience and current verified member account.
- Expanded Feature tests are authored for actual `queue:work --once` through Laravel's database queue and `ArrayTransport`: success/dedup, disabled release then re-enable, changed/unverified address and a synthetic transport exception leaving `sent_at` null. Additional authored producer assertions cover PH→CM→FO→completion and approved document transitions across CFIM/CHEAR/CADS.
- **None of those Feature tests or an actual worker run has executed.** Current-source queue/DB/worker acceptance requires the exact isolated approval in `docs/QA_AUTHORIZATION_REQUEST.md`. Do not set the email flag in deployment or send real mail from these tests.

Remaining worker limitations are unchanged: SMTP acceptance followed by a DB failure can duplicate a real message; after-commit dispatch failure can strand an unsent intent; no lease, intent recovery sweep or operator replay mechanism is provided. These remain operational/reliability acceptance gaps, not promises this source correction solves.
