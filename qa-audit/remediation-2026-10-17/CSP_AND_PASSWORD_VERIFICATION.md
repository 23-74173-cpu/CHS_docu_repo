# CSP and Password Verification

## CSP
Enforcing header from `app/Http/Middleware/SecurityHeaders.php`:
- `default-src 'self'`
- `base-uri 'self'`
- `object-src 'none'`
- `frame-ancestors 'none'`
- `form-action 'self'`
- `img-src 'self' data: blob:`
- `script-src 'self' 'nonce-<request-random>'`
- `style-src 'self' 'unsafe-inline' https://fonts.googleapis.com`
- `font-src 'self' https://fonts.gstatic.com data:`
- `connect-src 'self'`
- `worker-src 'self' blob:`

There is no `unsafe-inline` or `unsafe-eval` in `script-src`. Inline app scripts carry request nonces. Browser responsive/accessibility verification recorded no app CSP violations. Boost’s browser logger injects an unnonced inline script in local mode; the responsive test server disables only that instrumentation via `BOOST_BROWSER_LOGS_WATCHER=false`/test default. Production CSP remains unchanged. The project’s existing inline style requirement remains `style-src 'unsafe-inline'`; it is not a script exception.

## Password policy
`App\Support\PasswordPolicy::rule()` centralizes minimum 12 characters and Laravel compromised-password k-anonymity check. Framework verifier uses `PASSWORD_BREACH_CHECK_TIMEOUT` (default 5 seconds); Laravel verifier treats upstream failure as no breach result (fail-open), so availability of the external checker is a residual risk. Only newly created/changed passwords are subject to this rule; existing hashes and Google-only identities are preserved. Tests fake HTTP and cover under-length, breached, strong, incorrect current password, admin creation, and account behavior.

## MFA
Admin MFA is **DEFERRED**. No partial TOTP flow was introduced. Follow-up requires enrollment, backup codes, recovery/admin reset, rate limiting, lockout prevention, and audit logging. Interim mitigation: strong password changes for local credentials, existing single-session enforcement, role/policy checks, throttles, and operational account provisioning. Residual risk: compromised administrator credentials lack a second factor.
