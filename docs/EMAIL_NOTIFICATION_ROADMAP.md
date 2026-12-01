# Phase 8.11 — Email notifications (consolidated plan)

**Historical planning snapshot · Superseded for current behavior by [EMAIL_NOTIFICATION_IMPLEMENTATION.md](EMAIL_NOTIFICATION_IMPLEMENTATION.md). Production remains NO-GO.**

The earlier multi-phase proposal is consolidated into four practical steps. The
implementation record is [EMAIL_NOTIFICATION_IMPLEMENTATION.md](EMAIL_NOTIFICATION_IMPLEMENTATION.md);
the event inventory and security requirements remain in
[EMAIL_NOTIFICATION_MATRIX.md](EMAIL_NOTIFICATION_MATRIX.md) and
[EMAIL_NOTIFICATION_SECURITY.md](EMAIL_NOTIFICATION_SECURITY.md).

Phase 8.11 is added after Phase 8.10. It does not renumber or accept earlier phases,
and H0–H7 remains the production roadmap in
[HOSTINGER_IMPLEMENTATION_PLAN.md](HOSTINGER_IMPLEMENTATION_PLAN.md). H1 is still
BLOCKED; H5/H6 evidence, `deployment_append_only` and other open findings are
unchanged. **Production NO-GO.**

## What already exists (source, disabled)

Native Laravel Notifications/Mail on the existing database `notifications` queue:
`MemberEmails::queue()` writes a deduplicated intent row inside the owning
transaction, and `SendMemberEmail` delivers after commit with bounded queue retries.
In-app notifications stay database-only. Global flag:
`UIM_EMAIL_NOTIFICATIONS_ENABLED` (default false).

## Current scope status

- Committee-request submit/review/approve/reject/complete, document submit/approve/
  reject, access-request submit/decision, and offer submit/decision producers are
  source-wired to existing authorized recipient selections. Copy is generic and
  contains no confidential document details or public/guest recipients.
- Admin-provisioned members can use Laravel's signed email verification from Profile;
  the global flag gates sending and email changes clear verification.
- The owner reports one Gmail SMTP test was accepted using the shared template. This
  does not establish Hostinger delivery or deployment acceptance.
- Focused QA database migrations and `MemberEmailWorkflowTest` passed (owner-verified:
  5 tests / 29 assertions).
- **Next:** Hostinger staging SMTP/cron validation. Keep the flag false until accepted;
  production activation remains a separate approval.

## Out of scope

Guest email, member preference screens, provider webhooks, Redis/Supervisor/external
services, and any change to existing security gates.
