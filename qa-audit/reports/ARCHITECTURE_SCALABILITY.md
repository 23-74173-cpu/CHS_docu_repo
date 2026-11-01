# Architecture, Performance & Scalability Review — CHS SC · UIM

Independent review, 2026-10-17. Based on source inspection, `php artisan
route:list`, `php artisan db:show`, read-only schema queries against the
isolated `chs_uim_test` schema, and a bounded loopback latency smoke
(`qa-audit/evidence/logs/perf-smoke.log`).

## 1. Technology & shape

| Layer | Technology (verified) |
|-------|-----------------------|
| Runtime | PHP 8.5.11 (composer permits `^8.3`) |
| Framework | Laravel 13.35.0 |
| Database | MySQL/MariaDB (default connection), **30 InnoDB tables** |
| Frontend | Blade + Tailwind CSS 4 + Vite 8; browser behaviour in static ES modules under `public/js/` |
| Auth | One `web` session guard (`App\Models\User`); Laravel Socialite 5.31 (Google) |
| Tests | PHPUnit 12 via Laravel's runner; Playwright 1.61 for browser suites |

115 routes across three surfaces: public CMS landing, member portal, admin
portal.

## 2. Separation of concerns

- **Controllers are orchestration-only** (28 controllers, split Member/Admin/
  Auth/Guest). Multi-write transitions live in services, not controllers.
- **Domain services** own the invariants: `DocumentWorkflow` (state machine),
  `DocumentRequests`, `CommitteeRequests`, `GuestRequests`, `GuestDeliveries`,
  `CommitteeWorkflowAuthorities`, `CommitteeRequestFiles`, `UimContent`,
  `CommitteeContext`.
- **6 policies** (`DocumentPolicy`, `CommitteeRequestPolicy`,
  `DocumentRequestPolicy`, `GuestRequestPolicy`, `UserPolicy`, `SiteContentPolicy`)
  are the authorization source of truth, consulted on the state-changing paths.
- **4 middleware** (`EnsureRole`, `EnsureActiveSession`, `SecurityHeaders`,
  `AuthenticateGoogleFormImport`) + Form Requests for validation.

Clean, conventional Laravel architecture with domain complexity deliberately
concentrated in services — easy to reason about and test.

## 3. Data model & integrity observations

- Document workflow is a **single strict state machine** (`DocumentWorkflow.php`);
  invalid transitions are refused and each transition writes status history +
  activity + notifications **inside a transaction**.
- **Concurrency**: `DB::transaction` + `lockForUpdate()` with `attempts: 3` on the
  write path; `Phase3BConcurrencyTest` exercises row-lock contention (runs on
  MySQL). This is the correct pattern for approval/decision races.
- **Idempotency**: committee-request submissions carry a unique `submission_key`
  (UUID), so a double-submit cannot duplicate a request.
- **Referential integrity**: foreign keys + cascades are present; document shares,
  assignments, and workflow authorities are separate rows with active/expiry
  state.
- **Separation of duties** is structural (uploader ≠ reviewer/approver).

Read-only inspection found deliberate **composite indexes on hot paths**, e.g.
`committee_requests (committee_key,status)`, `(reviewer_stage)`, `(approver_stage)`,
`(assignee,status)`, `(status,due_at)`; `document_shares (expires_at,document)`;
`users (role,committee_key)`; `user_committee_assignments (committee_key,active)`.

## 4. Measured performance (bounded, conditions stated)

`qa-audit/tests/perf-smoke.mjs` — 6 sequential loads per page, single local
`artisan serve`, MariaDB on the same host, **no warmup**:

| Page | Median | Min | Max (cold) |
|------|-------:|----:|-----------:|
| Public landing `/` | 50 ms | 44 ms | 791 ms |
| Login `/login` | 31 ms | 28 ms | 667 ms |
| Member dashboard | 61 ms | 54 ms | 69 ms |
| Member committee-requests | 72 ms | 60 ms | 74 ms |
| Admin dashboard | 67 ms | 57 ms | 70 ms |
| Admin committee-requests | 59 ms | 55 ms | 62 ms |

**Reading:** warm medians are ~30–72 ms on loopback; the 667–791 ms max values
are the *first* request per context (cold framework boot + asset compile), not a
steady-state cost. These are **local, single-user smoke figures — not capacity
claims.** No load test was run (prohibited by the audit's safety rules).

No obvious N+1 pattern was found: list controllers eager-load their relations
(creator, decider, assignee, reviewer, activities.user, scoped
documentFulfillment) and use pagination.

## 5. Storage, queues, caching — the single-node ceiling

- **Documents**: private `documents` disk, served only through policy-checked
  streaming routes (never public URLs). Correct and secure for one host.
- **Queue**: `sync`; notifications/email run in-request.
- **Sessions**: database. **Cache**: framework defaults. No external cache/CDN.
- These are appropriate for a single-college council but are the scale-out limit
  (QA-006): no horizontal web tier without shared/object storage, and no async
  workers for notification/email volume.

## 6. Technical debt

| Item | Kind | Severity |
|------|------|:--------:|
| Failing, ungated browser suites (QA-001) | Test debt | Low |
| Report-only CSP (QA-002) | Config debt | Low |
| No static analysis in CI (QA-007) | Quality-gate debt | Info |
| Legacy `admin_role = NULL` state (QA-005) | Identity/governance debt | Info |
| Local disk + `sync` queue (QA-006) | Operational ceiling | Info |

No dead code, tangled conditionals, or duplicated domain logic was found on the
reviewed paths. No TODO/FIXME cluster indicating unfinished core work.

## 7. Over-engineering vs under-engineering

- **Over-engineering:** none material. The abstraction level (services + policies)
  is proportionate; there are no premature microservices or speculative layers.
- **Under-engineering:** the only real gap is operational (no queue worker / no
  shared storage / no static analysis), all of which are *future* needs, not
  current defects.

## 8. Operational maturity

- **CI gate** (`.github/workflows/tests.yml`): Pint (`--test`) + `php artisan test`
  + Docker image build on MySQL 8.0 — reasonable. Missing: static analysis and the
  browser/a11y suites.
- **Safety tooling:** `scripts/test-disposable.sh` (guarded throwaway schema),
  `UIM_TEST_EXISTING_SCHEMA=1` (transaction-only), and the browser harness that
  **hard-refuses any DB other than `chs_uim_test`**. Strong test-safety posture
  for the reviewed 17 October snapshot.
- **UAT tooling:** `php scripts/uat.php check/seed/serve` — isolated, reseedable,
  dedicated port.
- **Gaps:** no monitoring/alerting/health-check endpoint confirmed, no documented
  backup/restore drill, no queue worker requirement (because `sync`), no
  `staging`-vs-`production` parity documentation verified.

### Later test-safety correction

The safety description above is historical. The Phase 7 follow-up removed
`UIM_TEST_EXISTING_SCHEMA` because transaction-only checks could not guarantee
that every test or spawned process avoided committed writes. Current Laravel
tests require an explicit disposable `UIM_TEST_DISPOSABLE_DB` and the unified
QA runner; do not use the historical `chs_uim_test` instructions for new
database-dependent tests. See
[`PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](../PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md).

## 9. Right-sized recommendations

1. Add Larastan + the green browser suites to CI (QA-001, QA-007) — small.
2. Keep backups covering `storage/app/private` until object storage is adopted.
3. When (and only when) the deployment grows beyond one host: move `documents`
   to S3/R2 (the `Storage` abstraction already permits it) and add a queue worker.
4. Optionally add a `/up` health endpoint and simple uptime alerting.

## 10. Verdict

**Sound and maintainable.** Layering (routes → controllers → services →
policies/models) is consistent, invariants are centralized and testable, and
concurrency/data-integrity are addressed deliberately. The architectural
constraint is deliberate single-node operation (local disk + `sync` queue),
revisit-only-when-needed. Score impact: **Performance/scalability/ops 8/10**.
