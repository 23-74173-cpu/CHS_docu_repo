# Remediation Change Log

All listed paths reflect the current remediation tree; the repository was already substantially dirty before this work. Existing user changes were preserved. No commit, push, or deployment was made.

## Application/security
- `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php`: enforcing response CSP and security headers; CSP nonce is request-scoped.
- `resources/views/layouts/base.blade.php`, `resources/views/uim-alternative.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/components/app-shell.blade.php`, `resources/views/components/topbar.blade.php`, `resources/views/admin/member-modal.blade.php`, `resources/views/member/requests.blade.php`, `resources/views/errors/429.blade.php`, `resources/views/errors/layout.blade.php`, `resources/views/components/avatar.blade.php`, `resources/views/components/ui/img.blade.php`, `resources/views/layouts/member.blade.php`: nonced inline bootstraps, externalized browser event handling, and main landmarks.
- `public/js/csp-dom.js`: same-origin handlers replacing inline load/error/change/click handlers.
- `config/boost.php`: disable Boost browser-logger injection by default in testing only; config is safe during early configuration loading.
- `resources/views/uim-alternative.blade.php`: mobile hash navigation disables smooth behavior for the immediate jump, accounts for sticky header height, restores CSS behavior; desktop/tablet retain smooth behavior.
- `app/Support/PasswordPolicy.php`, `app/Providers/AppServiceProvider.php`, `config/app.php`, `app/Http/Controllers/Member/ProfileController.php`, `app/Http/Controllers/Admin/MemberAccountController.php`, `app/Http/Requests/Member/UpdateProfileRequest.php`, `app/Console/Commands/CreateAdmin.php`: central 12-character and compromised-password rule with bounded checker timeout.
- `app/Services/PortalIndicators.php`: share-alert cache stores primitive share IDs and rehydrates current models; invalid legacy values recompute safely.

## Tests and gates
- `tests/Feature/PasswordPolicyTest.php`, `tests/Feature/SecurityHeadersTest.php`, `tests/Feature/FrontendConventionsTest.php`, `tests/Feature/PortalIndicatorsTest.php`: password, CSP, font loader, and cache regression coverage.
- `tests/browser/lib/app-server.mjs`: isolated DB safety guard requires testing environment/schema/test account; supports deterministic committee workflow authorities.
- `tests/browser/uat-roles.mjs`, `committee-requests.mjs`, `navigation-behavior.mjs`, `layout-audit.mjs`, `sidebar-breakpoint.mjs`, `loading-errors.mjs`, `responsive-layout.mjs`, `contact-flow.mjs`: current semantics, accessibility/CSP checks, reviewer/approver flow, and responsive interaction assertions.
- `package.json`, `.github/workflows/tests.yml`: smoke/full browser scripts and CI gates for browser smoke/static analysis.
- `composer.json`, `composer.lock`, `phpstan.neon`, `phpstan-baseline.neon`: Larastan level 5 gate and explicit 195-diagnostic baseline.
- `qa-audit/remediation-2026-10-17/`: independent evidence and client reports; historical audit directory preserved.
