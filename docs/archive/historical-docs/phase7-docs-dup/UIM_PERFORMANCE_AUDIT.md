# UIM Performance Audit

## Final Phase 7 verification status — 1 November 2026

The final guarded PHPUnit regression passed **636 tests: 635 passed, one
intentional skip, zero failures/errors, and 6,293 assertions**. The six
security/audit-focused suites passed **81 tests and 673 assertions**. The
approved QA identity and schema-scoped grants passed read-only preflight
against the disposable PHPUnit schema. Only test and evidence documentation
changed in the closure; no application queries or page behavior changed.

Accordingly, the bounded performance and authenticated browser measurements
below remain applicable historical evidence for the unchanged application
source. They are synthetic measurements, not production SLO certification.
Performance budgets, severity thresholds, and production-volume targets
remain pending approval. Master Phase 7 is **TECHNICAL PASS** for its frozen
technical acceptance scope.

## Latest performance measurement (separate from latest regression)

The performance measurements below were captured during an earlier guarded
run; they are not results from the latest 636-test regression. That earlier
run passed 631 tests (630 passed, one intentional skip, zero failures/errors,
6,139 assertions). Its synthetic performance test used 5,000 `cfim` documents,
one member and one administrator, PHP 8.5.11, MySQL 8.0.45, and a 128 MiB
memory limit. Each Laravel test-client route had one warmup and seven measured
samples; the three export samples each contained 5,000 data rows. Nearest-rank
p95 equals the observed maximum at these sample sizes.

| Route | Median ms | p95 ms (n=7) | DB queries per sample |
|---|---:|---:|---:|
| Member dashboard | 45.33 | 51.55 | 31 |
| Member Documents Workspace | 42.99 | 57.17 | 57 |
| Member Unified Search | 28.64 | 32.45 | 18 |
| Member My Tasks | 18.42 | 21.41 | 23 |
| Admin dashboard | 68.13 | 74.76 | 132 |
| Admin Documents Workspace | 106.60 | 112.54 | 21 |

The `documents_committee_key_index` was selected by the representative
EXPLAIN (`ref`, estimated 5,000 rows, `Using where`); the single-committee
fixture does not show high selectivity. Three CSV exports each returned
5,000 rows/705,138 bytes and six queries. Median was 361.90 ms and nearest-rank
p95/max 374.82 ms. The largest peak allocated-memory delta was 12,582,912
bytes in the Laravel test process, including response buffering; it is not
production worker memory.

The authenticated responsive-browser acceptance separately passed 100
functional checks over member/admin dashboard, Documents Workspace and
search at 320/390/768/1024/1440px. It is not a timing/SLO run. The earlier
76-check browser timing evidence remains historical and is not added to the
100-check total. Query profiling again found 132 admin-dashboard queries,
mainly ten committee-key aggregate loops, and 57 member-workspace queries,
including 25 repeated assignment selects. No optimization was applied because
performance thresholds remain unapproved and authorization-safe behavior must
be preserved.

These are bounded local synthetic measurements, not production-capacity
claims, Core Web Vitals, or approved service-level thresholds. See the latest
Phase 7 security/performance verification for the complete acceptance matrix.

## Earlier measurement snapshot — superseded by the measurement above

**Assessment date:** 1 November 2026
**Phase:** 7 baseline and backlog

## Current evidence

The latest guarded full PHPUnit regression executed 628 tests: 627 passed,
one intentional skip, zero failures, zero errors, and 6,095 assertions. The
focused security closure passed 11 tests/60 assertions. The older 622-test,
613-test, and focused runs are preserved as historical evidence; they are not
added to current counts.

The new measurement used 5,000 synthetic `cfim` documents, one member, and
one administrator on PHP 8.5.11/MySQL 8.0.45 with a 128 MiB PHP memory limit.
After one warmup, it captured seven Laravel test-client samples each for six
member/admin routes and three 5,000-row CSV exports. Results:

| Route | Median ms | Nearest-rank p95 ms (n=7) | DB queries per sample |
|---|---:|---:|---:|
| Member dashboard | 48.65 | 64.82 | 31 |
| Member Documents Workspace | 42.69 | 56.24 | 57 |
| Member Unified Search | 26.42 | 33.61 | 18 |
| Member My Tasks | 21.59 | 26.25 | 23 |
| Admin dashboard | 75.68 | 80.67 | 132 |
| Admin Documents Workspace | 100.88 | 103.35 | 21 |

The p95 is the maximum observed value at this small sample size, not a stable
tail-latency estimate. The export generated 5,000 data rows/705,138 bytes;
three request-plus-stream captures took samples with a 357.53 ms median and
358.10 ms nearest-rank p95/max, with six database queries each. Peak
allocated-memory delta was 12,582,912 bytes in the largest sample. Memory
includes test-process response buffering and is not production worker memory.

A fresh synthetic-data `EXPLAIN` for documents filtered by committee/status
selected `documents_committee_key_index` (`ref`, estimated 5,000 rows,
`Using where`). The benchmark had all documents in one committee/status, so
the plan does not demonstrate high-selectivity behavior. Four earlier
disposable-schema EXPLAIN probes remain prior evidence.

The expanded concurrency suite raced competing document decisions through
separate MySQL workers: one transition succeeded and one was rejected, with
one status-history row and no duplicate transition audit row. In a controlled
row-lock test, releasing the lock allowed a retrying operation to succeed
after observed waits (about 1.42 seconds; global InnoDB lock counter delta 2).
With the lock held through retry exhaustion, the operation returned MySQL
`HY000`/1205 after about 3.02 seconds (counter delta 3) and preserved document
state. These global counters are server-level observations, not a workload
distribution.

Authenticated Chromium timing measured four routes (member/admin dashboards
and Documents Workspace) at 390px and 1440px, seven samples plus a warmup per
route/viewport. Load-event median/p95 ms: at 390px, 80.8/89.4, 128.3/142.7,
123.4/147.0, and 123.7/164.7; at 1440px, 81.2/92.7, 116.4/121.6,
115.8/120.6, and 111.9/124.4, respectively. All 76 checks passed, with no
HTTP failures, uncaught browser errors, or horizontal overflow in those cases.
These are local synthetic timings, not Core Web Vitals or production SLAs.
Performance thresholds and supported data volumes remain unapproved.

SQL fingerprints identified ten executions of per-committee aggregates in
`DashboardMetrics::admin()` (80 aggregate queries across ten committee keys)
within the 132-query admin dashboard profile. The 57-query member workspace
profile included 25 repeated assignment selects, six document-count
fingerprints, and two committee-root folder lookups. No optimization was
applied; no threshold is approved, and workspace attribution is at query
fingerprint level rather than complete call-stack tracing.

An earlier architecture report records six sequential no-warmup local page
loads against the protected `chs_uim_test` schema. Preserve those values as
historical exploratory measurements only; they are not current Phase 7
evidence from the disposable unified-QA dataset.

## Measurement plan

Extend the authenticated browser matrix to remaining modules and widths
(320px, 480px, 600px, 768px, and 1024px), additional browsers/devices, and
request/interaction traces using synthetic QA data only. Record request
latency, query count, slow-query samples, memory, export size, and lock/retry
behavior. Current browser samples cover 390px and 1440px only and do not
substitute for Core Web Vitals or production measurements.

## Six responsiveness hypotheses

1. Initial navigation: measure blocking assets and server work before changing
   them.
2. Skeletons: add only for genuine asynchronous waits and preserve semantics.
3. Previews: use appropriately sized thumbnails without changing full previews.
4. Loading states: show truthful pending/error states and honor reduced motion.
5. Uploads: distinguish started, progress, acknowledged, and failed states.
6. Search: debounce appropriate interactions and optimize scoped queries without
   weakening authorization or keyboard behavior.

No optimization is approved from a hypothesis alone. Query/index changes,
frontend changes, and thresholds require measured evidence and focused
regression coverage.

The detailed current evidence and limitations are recorded in
[`qa-audit/PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](../qa-audit/PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md).

## Deferred work

Performance optimization belongs to Phase 8 after the Phase 7 baseline and
severity decisions. Staging-scale load, production volume certification, and
formal performance budgets belong to Phase 9.
