# CHS SC · UIM — Independent QA / Security Audit

Assessor: independent senior QA / security / architecture reviewer, acting for
the **client** (not the developer).
Date: **2026-10-17** · Revision reviewed: working tree at `c9697fc` (dirty).
Environment: PHP 8.5.11 · Laravel 13.35.0 · MariaDB · isolated `chs_uim_test`
schema only. Production/real data was never read or modified.

## Headline verdict

| | |
|---|---|
| **Overall rating** | **Good — 87.2 / 100** |
| **Release gate** | **ACCEPT** |
| **Critical / High / Medium** | **0 / 0 / 0** |
| **Low / Informational** | 4 / 3 |
| **RBAC enforced server-side** | **YES** |
| **Escalation or approval-bypass found** | **No** |
| **Automated tests** | 513 (511 pass, 2 env skips, 4359 assertions, exit 0) |

## Deliverables

| File | Contents |
|------|----------|
| [`EXECUTIVE_VERDICT.md`](EXECUTIVE_VERDICT.md) | Client verdict, weighted scorecard, top risks, release gate |
| [`FINDINGS.md`](FINDINGS.md) | Findings register with reproducible evidence |
| [`RBAC_MATRIX.md`](RBAC_MATRIX.md) | Role × route capability matrix (measured) |
| [`FUNCTIONAL_TEST_RESULTS.md`](FUNCTIONAL_TEST_RESULTS.md) | Functional verification results |
| [`SECURITY_REVIEW.md`](SECURITY_REVIEW.md) | Security assessment |
| [`UI_ACCESSIBILITY_REVIEW.md`](UI_ACCESSIBILITY_REVIEW.md) | Responsive / accessibility review |
| [`ARCHITECTURE_SCALABILITY.md`](ARCHITECTURE_SCALABILITY.md) | Architecture, performance, scalability |
| [`TEST_EXECUTION_LOG.md`](TEST_EXECUTION_LOG.md) | Every command run, with results |
| [`REMEDIATION_PLAN.md`](REMEDIATION_PLAN.md) | Prioritized follow-ups |

## Independent audit tests (`qa-audit/tests/`)

Run against the isolated app; each is self-booting.

| Script | Purpose |
|--------|---------|
| `independent-audit.mjs` | 45 security/RBAC/functional checks (all passed) |
| `rbac-probe.mjs` | Role × route HTTP-status matrix (7 identities) |
| `keyboard-audit.mjs` | Tab focus visibility, dialog trap, ESC, focus restore (10/10) |
| `responsive-audit.mjs` | Overflow / `main` landmark / console errors at 390/768/1440 |
| `perf-smoke.mjs` | Bounded loopback latency sample (medians 31–72 ms) |
| `repro-committee-create.mjs` | Proves the committee-request create flow works |
| `repro-native-submit.mjs` | Proves native form submit works at 320/1280 |
| `repro-portal-nav.mjs` | Classifies the portal-nav forward-active assertion as a race |

Example:

```bash
node qa-audit/tests/independent-audit.mjs
```

## Evidence (`qa-audit/evidence/`)

- `logs/` — PHPUnit summary/exit, independent campaigns, and the developer
  browser suites.
- `screenshots/` — 10 responsive captures (public/portal/login @ 390 px and
  portal/admin @ 390 px).

## Scope note

The audit verified behaviour by exercising the running application
(Playwright + HTTP) and reading source; it did not rely on the developer's tests
or documentation. Tests under `tests/browser/` that exist in the repository were
run for comparison and their failures were root-caused (see `FINDINGS.md` QA-001);
none proved to be a product defect.
