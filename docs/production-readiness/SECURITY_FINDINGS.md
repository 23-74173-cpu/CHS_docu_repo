# Security Findings

Read-only source audit. No authenticated browser workflows, Admin actions, credential use or live security testing were performed.

Legend: **Confirmed** (source-visible), **Unverified** (needs runtime/provider proof).

---

## 1. Authentication and sessions

| Item | Evidence | Assessment |
|------|----------|------------|
| Single guard | `config/auth.php` — one `web` guard, `App\Models\User` provider | Confirmed; no separate admin guard to drift |
| Login throttle | `routes/web.php:68` `throttle:10,1`; OAuth `throttle:20,1` | Confirmed |
| Session store | `SESSION_DRIVER=database` (`.env.example:37`), `sessions` table in `0001_01_01_000000_create_users_table.php` | Confirmed, single-browser-session model |
| Session encryption | `config/session.php:51` `SESSION_ENCRYPT=false` | Accepted default; no extra exposure beyond cookie protections |
| Cookie flags | `http_only` default true, `same_site=lax` | Confirmed |
| **Secure cookie** | `config/session.php:173` `env('SESSION_SECURE_COOKIE')` with **no default** | **M-1 (MEDIUM)**: if the operator omits the key, cookies are sent over HTTP. `.env.example` sets `true`, but the application does not enforce it. Recommend defaulting to `true` when `APP_ENV=production`. **Remediated 24 Nov:** config defaults to true in production and boot refuses an explicit false. |
| Session revocation | Non-null revoked markers, DB-authoritative checks (`EnsureActiveSession`) | Confirmed by source; runtime single-session behaviour unverified on target |
| Password reset | `config/auth.php:99-100` 60-minute expiry, 60-second throttle | Confirmed |

## 2. Authorization and role boundaries

| Item | Evidence | Assessment |
|------|----------|------------|
| Policies | `app/Policies/*` for documents, folders, requests, guest requests, committee requests | Confirmed; controllers call `authorize()`; views use `@can` |
| Committee isolation | `CommitteeContext::current()`, `User::committeeKeys()`, `belongsToCommittee()`; policies scope by committee key | Confirmed at source; cross-committee probing not runtime-tested here |
| Unknown committee keys | `config/committees.php` demo gate + `CommitteeRegistry` fail-closed | Confirmed |
| Admin boundaries | `isAdmin()` / `isExecutiveAdmin()` / `canManageSensitiveAdministration()` gates; admin routes under `role` middleware | Confirmed; **Admin browser workflows were not executed** (explicit restriction) |
| Project Head / CM / FO path | Submission → explicit committee-member review → facilitating-officer decision encoded in request policies and services | Confirmed at source; see WORKFLOW_VERIFICATION.md for evidence gaps |

**H-5 (HIGH, evidence gap):** protected-action Feature tests are gated behind a non-reset runner handshake and `BatchDProtectedActionsTest` refuses before boot. Security behaviour of forty-plus protected mutations therefore rests on source review plus offline guards, not executed Feature coverage.

## 3. Transport, headers and XSS

| Item | Evidence | Assessment |
|------|----------|------------|
| CSP | `App\Http\Middleware\SecurityHeaders` — emits `Content-Security-Policy` with `default-src 'self'`, `script-src 'self' 'nonce-…'`, `object-src 'none'`, `frame-ancestors 'none'`, `base-uri 'self'`, `form-action 'self'` | Confirmed enforcing. **L-1**: `bootstrap/app.php` comment still calls it "report-only CSP" (stale comment, no behaviour change) |
| Other headers | `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` | Confirmed |
| HSTS | Only when `APP_ENV=production` **and** `$request->isSecure()` | Confirmed; depends on correct proxy/proto handling (see H-2) |
| Blade escaping | Default escaped output; raw output confined to authored markup | Confirmed by convention (AGENTS.md) and views sampled |
| Download headers | Sandboxed CSP / `SAMEORIGIN` on private file responses preserved by `setIfAbsent` | Confirmed |
| **Proxy trust** | `bootstrap/app.php:44-50` — `TRUSTED_PROXIES` falls back to `*` | **H-2 (HIGH, config risk)**: with a directly reachable origin, `X-Forwarded-For` is attacker-controlled, weakening IP throttles and `secure` cookie detection. Set explicit edge CIDRs. **Remediated 24 Nov:** production refuses unset/blank/`*`; non-production keeps the permissive default. |

## 4. Upload and file handling

| Item | Evidence | Assessment |
|------|----------|------------|
| Extension allow-list | `config/documents.php:31-39` | Confirmed: pdf/doc(x)/xls(x)/ppt(x)/csv/txt/images/zip |
| Explicit denials | `blocked_extensions` includes `php`, `phtml`, `phar`, `svg`, `html`, `js`, `sh`, executables | Confirmed |
| Content sniffing | `App\Rules\AllowedDocument` — server-detected MIME must match extension | Confirmed |
| Size limits | 20 MiB business cap; `docker/php.ini` 25M/30M | Confirmed for the container path; **Hostinger PHP limits unverified** |
| Storage location | `documents` disk → `storage/app/private/documents`, `serve=false`, visibility private | Confirmed |
| Streaming | `streamVersion()` with policy-checked read | Confirmed |
| Filename handling | Stored with generated names; original kept for display | Confirmed |

Residual risk: the `zip` extension is required for `ZipArchive` (folder downloads). Missing `zip` on the host produces runtime failures, not silent corruption — verify during H1.

## 5. Audit logging and protected actions

| Item | Evidence | Assessment |
|------|----------|------------|
| Ledger | `security_audit_events` (MySQL 8.0.16+ and MariaDB 10.6+ variants) | Confirmed |
| Origin pinning | `SecurityAudit::insert()` requires a valid config UUID matching the event context | Confirmed |
| Missing origin | Throws `LogicException` → protected mutations fail closed | **C-3 (CRITICAL, deployment blocker)**: secure behaviour, but a production environment without `SECURITY_AUDIT_ORIGIN_UUID` cannot perform any protected action. Not in `.env.example` at audit time. **Remediated 24 Nov:** documented in both examples/checklist and refused at boot. |
| Append-only | Migration-level grants/triggers referenced in project docs | Documented; `deployment_append_only` remains **NOT VERIFIED** per `docs/phase8-b4-implementation-results.md` |
| Denial auditing | `AuditProtectedDenials` middleware, allowlisted non-secret fields | Confirmed by source |
| Sensitive fields | `trimStrings(except: [...])`, `dontFlash(['actor_password'])`, `CaptureActorPassword` | Confirmed |

## 6. Downloads, sharing and revocation

| Item | Evidence | Assessment |
|------|----------|------------|
| Scoped lookup | `Document::visibleTo($user)->findOrFail()` → 404 for non-visible documents | Confirmed |
| Policy before bytes | `$this->authorize('download'/'viewVersion', ...)` | Confirmed |
| Guest delivery | Signed URL, `throttle:60,1`, transactional grant consumption with `lockForUpdate`, download-count caps | Confirmed |
| Receipt route | Signed/scoped, `throttle:20,1` GET / `throttle:10,1` POST | Confirmed |
| Revocation | Non-null revoked markers; grants filtered on read | Confirmed at source; runtime revocation acceptance not repeated in this audit |
| Direct share | Policy + approved-version check (`approvedVersionForGrant`) | Confirmed |

## 7. Rate limiting summary

`login 10/min`, `demo-login 10/min`, OAuth 20/min, contact 5/10 min, guest receipt 20 GET & 10 POST/min, guest delivery 60/min, uploads 20/min, downloads 60/min, guest-request transitions 20/min, deliver/revoke/recover 10/min, receipt invitation 5/min. **Confirmed**; no global limiter found, which is acceptable for this scale but should be revisited if the site becomes public-facing under load.

## 8. Errors and information disclosure

- Custom error views for 401/403/404/419/429/500/503 — **Confirmed**.
- `display_errors=Off`, `expose_php=Off` in `docker/php.ini`; `APP_DEBUG` must be `false` in production (`.env.example` ships `true` for local).
- `dontFlash` prevents password echo on validation redirect — **Confirmed**.
- No stack traces in JSON unless `APP_DEBUG` is on — **Confirmed** by framework defaults; verify in staging.

---

## Prioritised security actions

1. Set and document `SECURITY_AUDIT_ORIGIN_UUID`; add it to `.env.example` and the release checklist (C-3).
2. Pin `TRUSTED_PROXIES` to the Hostinger edge; reject deployments that leave it at `*` (H-2).
3. Default `SESSION_SECURE_COOKIE=true` in production configuration (M-1).
4. Raise PHP requirement to the real floor and pin the runtime (H-1).
5. Execute the gated protected-action Feature selection plus an authenticated manual pass on staging (H-5).
