# Account recovery

## Self-service

- Laravel's `users` password broker accepts only existing member/admin accounts with a verified email. Account eligibility is the recognized `users.role` plus `email_verified_at`; there is no separate account-active column. Committee assignment activity is not account status.
- The database reset token expires in 30 minutes, is throttled by Laravel's broker and the HTTP endpoint, and is consumed inside the same transaction as the password update and required `credential.password_reset` audit event. The token row is locked during consumption to serialize concurrent submissions.
- Responses do not reveal whether an address exists, is unverified, or is throttled. The existing `PasswordPolicy` applies. The reset marks the existing active-session marker revoked and clears the remember token; a cache-cleanup failure cannot restore DB-revoked sessions.
- `UIM_PASSWORD_RECOVERY_ENABLED` defaults to `false`. Enable only after staging SMTP/queue checks and explicit production approval. Tests use fake notifications/mail; they must not send external email.

## Administrator-assisted recovery

Administrators with `manageMembers` may set a new local password only for a different, recognized account whose email is not verified. The recovery action requires the acting administrator's current password, writes the password-reset security audit event, and revokes the target session. The existing member editor's password change also revokes sessions and preserves its current-password proof/audit controls. Neither path verifies an email address or sends mail. Confirm the account holder out of band, provide a temporary password through an approved channel, and ask them to change it after sign-in. Do not put passwords in UIM notes, email, chat, or logs.

There is no account-level `active` flag: “active” means a persisted account with a supported login role. Unknown roles fail closed.

## Acceptance boundary

Owner-reported local runtime acceptance: **7 tests / 38 assertions, zero failures/errors**; the additive audit migration passed on **MySQL 8.0.45**. This session did not rerun that database-backed acceptance. Pure audit-shape/Blade tests and source guards are separately recorded in the current task report. MariaDB/Hostinger migration and SMTP acceptance remain open. Production recovery stays disabled until Hostinger SMTP validation and explicit approval; no Hostinger acceptance is implied.
