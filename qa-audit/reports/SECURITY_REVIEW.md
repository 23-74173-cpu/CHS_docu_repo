# Security Review — CHS SC · UIM

Independent security assessment, 2026-10-17. Findings are limited to what was
reproduced against the running application and read in source. No
production/real data was accessed; the isolated `chs_uim_test` schema was used.
No secrets, tokens, or credentials appear in this report.

**Result: 0 Critical, 0 High, 0 Medium. 2 Low hardening items. No exploitable
vulnerability was found.**

## 1. Transport & browser hardening

| Control | Observed | Assessment |
|---------|----------|------------|
| `X-Content-Type-Options` | `nosniff` | present |
| `X-Frame-Options` | `DENY` | present |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | present |
| `Permissions-Policy` | present | present |
| `Content-Security-Policy` | **Report-Only**; `default-src 'self'`, `object-src 'none'`, `base-uri 'self'`, `frame-ancestors 'none'`, `form-action 'self'`, `script-src 'self' 'unsafe-inline'`, no `unsafe-eval` | strong directives, not enforcing (QA-002) |
| Cookies | `HttpOnly`/`Secure`/`SameSite` via framework defaults; single active session enforced | good |

Source: `app/Http/Middleware/SecurityHeaders.php:18,46-48,72`; independent
checks A2–A8.

## 2. Authentication & session

- **Login throttling** (`throttle:10,1`) plus **single active session per account**
  (verified: a second login signs the earlier session out — checks J1/J2).
- **Google SSO is takeover-resistant** (`app/Http/Controllers/Auth/GoogleController.php`):
  requires a Google-**verified** email, enforces the `hd` hosted-domain and an
  allow-list, and matches by `google_id` or verified email. It **never creates
  accounts** and **never changes `role`, `admin_role`, committee, or position**
  from the SSO payload. A verified-email match cannot be used to elevate.
- **Password change** requires `current_password` and `Password::min(8)`
  (`UpdateProfileRequest.php:20`, `ProfileController.php:82-83`). No breached-password
  rule and no admin MFA (QA-004).

## 3. Authorization (summary — full matrix in `RBAC_MATRIX.md`)

- All `/admin` routes behind `role:admin`; sensitive areas behind policies
  (`manageMembers`, `manage`, `manageWorkflowAuthorities`).
- `Document::visibleTo()` is fail-closed: unknown/null committee keys and
  expired/revoked shares grant nothing.
- Cross-committee document reads return **404**, not 403 (no existence
  disclosure).
- Workflow override is Adviser-only, requires a reason, is blocked on terminal
  states, and is audited.

## 4. Guest capability routes (identity-free)

- `GET /guest-delivery/{grant}` and `GET|POST /guest-receipt/{guestRequest}`
  require a valid signed URL (`hasValidSignature()`), compare a **sha256 token
  hash** in constant time, enforce **single-use** and **expiry**, and are
  rate-limited (`throttle:60,1` / `20,1` / `10,1`).
- Independent probes: unsigned and tampered-signature requests → **403**
  (checks C1–C4). Expiry records history but never deletes guest files.
- The guest receipt submission is a **POST** (not GET) and is protected by the
  signed URL + throttle.

## 5. Injection & output encoding

- **SQL**: Eloquent/parameter binding throughout; no raw interpolation of user
  input observed on hot paths.
- **XSS (CMS)**: `resources/views/uim-alternative.blade.php` escapes dynamic
  content with an `esc()` helper before any `innerHTML`, and embeds server data
  with `@json(...)` (Blade hex-escapes `<`, `>`, `'`, `&`, `"`), so a payload
  cannot break out of the script context.
- **Open redirect**: `GuestFormRedirectController` validates the destination with
  `GoogleFormUrl` before `redirect()->away()`; a non-allow-listed target is
  refused.
- **File uploads**: `ImageController`/`ProfileController` restrict MIME and size;
  document uploads validate extension, detected MIME and size, and land on the
  **private** `documents` disk with policy-checked streaming routes (never a
  public URL).

## 6. Secrets & dependencies

| Check | Result |
|-------|--------|
| Tracked secret scan | clean — only `.env.example` is tracked |
| `composer validate` | valid |
| `composer audit` | **0 advisories** |
| `npm audit` (incl. dev) | **0 vulnerabilities** |

## 7. Import integrity (Google Forms)

- Every configured form has a **unique HMAC key**; `AuthenticateGoogleFormImport`
  rejects requests that fail the signature. Apps Script pins the bound form via
  `UIM_GOOGLE_FORM_ID`. Backfill uses bounded offset batches and stops on error.
- Local/test-only `GUEST_*_FORM_URL_OVERRIDE` selects test destinations without
  publishing CMS changes; guarded to local/testing.

## 8. OWASP Top 10 (2021) mapping

| Risk | Status | Basis |
|------|:------:|-------|
| A01 Broken Access Control | **Pass** | RBAC matrix; 404 on foreign objects; fail-closed scoping; exec/adviser split enforced by policy |
| A02 Cryptographic Failures | **Pass (Low)** | Framework password hashing; sha256 constant-time token compare; no tracked secrets. Low: `min(8)` policy (QA-004) |
| A03 Injection | **Pass** | Eloquent binding; Blade escaping + `@json`; redirect allow-list; upload MIME/extension/size validation |
| A04 Insecure Design | **Pass** | Strict document state machine; separation of duties; single-use capability links; idempotency keys |
| A05 Security Misconfiguration | **Pass (Low)** | Strong header set; report-only CSP (QA-002). Debug/stack-trace exposure not observed |
| A06 Vulnerable & Outdated Components | **Pass** | `composer audit` 0, `npm audit` 0 |
| A07 Identification & Auth Failures | **Pass (Low)** | Throttle + single session + takeover-resistant SSO; Low: `min(8)`/no MFA (QA-004) |
| A08 Software & Data Integrity Failures | **Pass** | HMAC-signed form imports; no unsafe deserialization observed |
| A09 Security Logging & Monitoring | **Partial** | In-app activity log + status history exist; no external monitoring/alerting (ops, QA-006) |
| A10 Server-Side Request Forgery | **Pass / N-A** | No user-controlled outbound fetch; Google-Form redirect is allow-listed |

**ASVS touchpoints:** V2 (Authentication), V3 (Session), V4 (Access Control),
V5 (Validation/Encoding), V8 (Data Protection), V13 (API/Web Service — signed
import), V14 (Configuration) were all examined. This is a structured checklist,
**not** a certification.

## 9. Low-severity hardening items

- **QA-002 — CSP report-only + `unsafe-inline`.** No runtime XSS containment
  beyond correct escaping. Fix: nonce/hash the inline bootstraps, then enforce.
- **QA-004 — `min(8)` passwords, no admin MFA.** Add `uncompromised()` and
  consider TOTP for `role=admin`.

## 10. Governance observation (not a vulnerability)

- **QA-005 — `admin_role = NULL` legacy admin.** The most privileged state
  (`canManageSensitiveAdministration()` / `canBypassCommitteeScope()` true),
  writable via the admin scope editor (`AdministratorController.php:37,45-46`),
  and the "only one Adviser" guard counts explicit adviser rows only. Only an
  already-privileged actor can create one — **not an escalation** — but confirm
  production has zero null-role admins and retire the state.

## 11. Coverage limitations (unverified is not passed)

- No automated SAST/WCAG engine; no external penetration test, scanning, or DoS
  (prohibited by the audit's safety rules).
- No live Google OAuth round-trip (external provider); SSO assessed by source.
- No real malware/AV upload testing; no real email delivery.
- No live FrankenPHP/Docker runtime boot locally; CI Docker *build* + PHP-limits
  config inspected instead.
- Rate-limiting was verified structurally and with bounded, gentle probes only —
  no credential-abuse or load testing.

## 12. Security verdict

The application follows defence-in-depth for a Laravel council portal: layered
authorization, fail-closed scoping, signed single-use capability URLs, private
document storage, takeover-resistant SSO, validated redirects, and a clean
dependency picture. The two Low items are hardening, not defects. **No
vulnerability requiring action before release was identified.**
