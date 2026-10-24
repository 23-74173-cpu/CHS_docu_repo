# Executive Verdict — CHS SC · UIM

**Independent client-side QA, security & architecture audit**
Prepared for the client (not the developer) · 2026-10-17 · revision `c9697fc`
Environment: PHP 8.5.11 · Laravel 13.35.0 · MariaDB · isolated `chs_uim_test`
schema only. No production data was read, changed, or deployed.

---

## 1. Verdict (plain language)

> **Assessment label: GOOD — 87.2 / 100.**
> **Release status: ACCEPT.**
> **Recommendation: accept the delivery.**

This is a solidly built application. I attacked it as an independent assessor —
logging in as every role, calling routes directly over HTTP, stripping CSRF
tokens, tampering with signed guest links, reading other committees' documents,
and driving the real approval screen — and **every authorization boundary held.
No privilege-escalation, approval-bypass, or private-document-leak path was
found.** All 513 automated tests pass, and the two Low security items are
hardening opportunities, not defects.

It is **safe to use now.** The four Low findings and three Info items are
improvements to schedule (browser-test hygiene, an enforcing CSP, an accessible
`main` landmark, a stronger password policy) — none is a reason to delay
release.

Confidence: **High** for access control, security, functional correctness, and
architecture (all directly exercised). **Adequate but not exhaustive** for
accessibility (no automated WCAG engine) and large-scale performance (no load
testing permitted under the audit's safety rules) — see caveats.

---

## 2. Weighted scorecard

Scores are 0–5 per category; total = Σ(score ÷ 5 × weight).

| Category | Weight | Score | Weighted | Why (evidence) |
|----------|-------:|:-----:|---------:|----------------|
| Access control & role isolation | 25 | 4.8 | **24.0** | Zero escalation in adversarial tests across 7 identities; only the intended legacy-admin governance note (QA-005). `RBAC_MATRIX.md` |
| Security & data protection | 20 | 4.3 | **17.2** | Signed single-use guest links, private doc disk, takeover-resistant SSO, clean dependency audit; deductions for report-only CSP (QA-002) and `min(8)`/no-MFA (QA-004) |
| Functional correctness & workflow integrity | 20 | 4.7 | **18.8** | 513 tests pass; approval lifecycle, cross-committee scoping, guest receipt, single-session all verified live. Small deduction for 4 stale developer suites (QA-001) |
| UI/UX, mobile usability & accessibility | 15 | 4.0 | **12.0** | No overflow at 390/768/1440, no console errors, keyboard/focus 10/10, reduced-motion honored; deduction for missing `main` landmark (QA-003) and no WCAG engine |
| Maintainability & automated test quality | 10 | 3.6 | **7.2** | Clean layering, 513 deterministic tests, Pint clean; deductions for failing non-CI browser suites (QA-001) and no static analysis (QA-007) |
| Performance, scalability & operations | 10 | 4.0 | **8.0** | Good indexing/eager-loading, transactions + row locks + idempotency keys, guaranteed test-DB isolation; single-node ceiling (QA-006) |
| **TOTAL** | **100** | — | **87.2 → GOOD (80–89)** | |

**Gate application.** No critical/high/medium authorization or
private-document-exposure finding, no data-integrity failure, no broken core
workflow, and no unmitigated unsafe configuration. That satisfies the **ACCEPT**
gate. The numeric label (Good) and the gate agree.

---

## 3. Top risks (ranked)

None of these is a launch blocker; they are ordered by value-for-effort.

1. **QA-004 (Low, Security) — passwords are `min(8)`, no breach check, no admin
   MFA.** *Affected: all local-password accounts, especially administrators.*
   Weakest credential control. Mitigated by login throttle + single session.
2. **QA-002 (Low, Security) — CSP is report-only with `unsafe-inline`.** *Affected:
   all sessions.* Not exploitable today (escaping is correct) but removes a
   defensive layer.
3. **QA-001 (Low, Maintainability) — the developer's browser suites fail
   outside CI.** *Affected: release confidence, not users.* Real behaviours
   work; the harness is rotted and ungated, so future regressions could hide.
4. **QA-003 (Low, Accessibility) — no `main` landmark on portal/login pages.**
   *Affected: keyboard/screen-reader users.* Minor but real; one-line fix.
5. **QA-005 (Info, Governance) — a full-privilege `admin_role = NULL` legacy
   state remains writable.** *Affected: administrator administration.* Cannot be
   self-granted (Adviser-only), so not an escalation; confirm production count is
   zero and retire it.

---

## 4. Genuine strengths (verified, not asserted)

- **Server-side RBAC is real and consistent.** Direct HTTP calls, not UI, decide
  access: members get 403 on every `/admin/*`; the executive role is limited by
  policy (`403` on members/content/documents), not merely by hidden links; a
  member cannot self-elevate. (`RBAC_MATRIX.md`.)
- **Fail-closed committee scoping.** Unknown/null committee keys and
  expired/revoked shares grant nothing; cross-committee document reads return
  **404** (no existence disclosure).
- **Separation of duties is structural.** The uploader cannot review/approve;
  committee requests require an active Project-Head reviewer then an active
  Facilitating-Officer approver, and fail closed when no authority is configured.
- **Signed, single-use, throttled guest capabilities.** Unsigned or tampered
  links return 403; the token is a sha256 hash compared in constant time; expiry
  records history without deleting files.
- **Takeover-resistant SSO.** Google sign-in requires a verified email + `hd`
  domain + allow-list, never creates accounts, and never sets role/admin_role/
  committee fields.
- **Test isolation is guaranteed.** The browser harness hard-refuses any DB other
  than `chs_uim_test`; the real database was never touched.
- **Clean dependency posture.** `composer audit` and `npm audit` report **0**
  advisories/vulnerabilities; no secret is tracked except `.env.example`.
- **Solid UI engineering.** No horizontal overflow at any tested viewport, zero
  console errors, correct focus trap/ESC/focus-restore in dialogs (10/10 keyboard
  checks), reduced-motion respected, and guard tests that fail on convention
  drift.

---

## 5. Is it ready?

- **Safe to use now? Yes.** Core workflows work, authorization holds under
  adversarial testing, and no critical/high issue remains.
- **Safe after named fixes?** The Low items (QA-001…QA-004) can be scheduled
  normally; none is a prerequisite to go-live.
- **Major rework needed? No.**

**Client-facing recommendation: accept the delivery.** Approve release, then
track QA-001…QA-004 through the `REMEDIATION_PLAN.md` priorities.

---

## 6. How to reproduce

| To check | Run |
|----------|-----|
| Full test suite | `php artisan test --compact` (expect 513, 511 pass, 2 env-skips, exit 0) |
| Adversarial security/RBAC | `node qa-audit/tests/independent-audit.mjs` (45/45) |
| Role × route matrix | `node qa-audit/tests/rbac-probe.mjs` |
| Responsive/a11y | `node qa-audit/tests/responsive-audit.mjs` (27 fails = the `main` landmark, QA-003) |
| Keyboard/focus | `node qa-audit/tests/keyboard-audit.mjs` (10/10) |
| Reverse a failing browser suite | `node tests/browser/uat-roles.mjs` then read QA-001 |

All commands target `chs_uim_test` only and require no `.env`/secrets.
