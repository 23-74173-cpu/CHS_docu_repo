# Phase 7 Readiness Checklist

## Latest acceptance status

**Master Phase 7 — TECHNICAL PASS.** The restarted dedicated MySQL QA
environment was verified running (MySQL 8.0.45, loopback-only endpoint). In
one local shell, the private handoff owner/mode, disposable schema/account,
server UUID/version,
schema inventory, configuration-cache safeguard, and schema-scoped grants
were checked; `scripts/qa/preflight.sh` passed. The six affected focused
suites passed **81 tests and 673 assertions**. The full guarded PHPUnit
regression passed **636 tests: 635 passed, one intentional skip, zero
failures/errors, and 6,293 assertions**. The four finite closure categories
are verified. PHP syntax, Pint, and `git diff --check` passed. No application
defect was confirmed.

The previous connection-refused failure was caused by the QA endpoint being
unavailable; restarting the container resolved it. An initial full-suite
attempt omitted `UIM_UNIFIED_QA=1` and failed UAT fixture guard tests; the
correctly configured guarded rerun passed. The focused run also identified and
corrected a misplaced audit assertion, a supposedly-invalid `.txt` fixture
that is allowed by application policy, and a hard-coded missing temp directory.

The authenticated responsive browser acceptance remains prior evidence:
100 checks at 320, 390, 768, 1024 and 1440 pixels. Browser-facing application
code did not change.

- [x] Simultaneous duplicate and conflicting document decisions use separate
  MySQL workers and persist only one transition.
- [x] Controlled lock release/retry and exhausted timeout were observed:
  2 and 3 server-level InnoDB lock-wait increments; the exhausted case
  returned SQLSTATE `HY000`/driver code `1205` after 3.02 seconds and preserved
  document/history/activity state.
- [x] Authenticated Chromium timing evidence remains recorded historically:
  member/admin dashboard and Documents Workspace at 390px and 1440px, seven
  samples plus one warmup per route/viewport; 76 checks passed.
- [x] Functional responsive browser acceptance covers member/admin dashboard,
  Documents Workspace and search at 320/390/768/1024/1440px; keyboard
  sidebar/dialog checks, focus return and horizontal-overflow checks passed.
- [x] SQL profiling established repeat counts and source candidates for the
  132-query admin dashboard and 57-query member Documents Workspace. No
  optimization was applied.
- [x] Focused tests cover expired/revoked guest download grants, selected
  historical-version direct-ID/audit behavior, committee switching and
  assignment revocation, successful/denied export event behavior, and
  stale/replayed document decisions.
- [x] Follow-up audit assertions cover successful folder archive/restore/delete
  and rejected non-empty-folder deletion, request approval/decline/cancellation,
  denied request-decision side effects, committee-request replay preservation,
  and exactly one audit transition in the concurrent committee-request race.
- [x] Request offer/comment/grant extension/revocation, denied comment/grant
  state preservation, upload/revision events, and workflow return/reject event
  counts are now asserted in the final affected focused batch (65/566).
- [x] Committee-request success events and actor attribution, blocked delivery
  state/audit, cross-committee and revoked-assignment revision denials,
  invalid revision validation, exact metadata/version/activity/file
  preservation, and paired-account search/count/direct-ID/download isolation
  pass in the final guarded run.
- [ ] Council/client approval, retention/purge authority, severity thresholds,
  and performance SLO remain organizational decisions. The historical direct
  Artisan test (3 tests/12 assertions) remains unverified.

See the current closure section in
[`PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md).

**Latest assessment:** final guarded acceptance run
**Phase 7 status:** **TECHNICAL PASS** — mandatory frozen technical criteria
are supported by the 636-test regression and 81-test focused batch. Historical
direct Artisan execution remains unverified; council policy/sign-off and
operational performance thresholds remain pending organizational decisions.

## Historical guarded closure and performance snapshot (superseded)

The unchecked items in this historical snapshot describe the coverage state
at that earlier checkpoint only. They are superseded by the current TECHNICAL
PASS and completed closure checklist above.

- [x] Expanded closure suite included in the latest full regression:
  8 tests, 49 assertions.
- [x] Guarded full PHPUnit regression at that checkpoint: 622 tests, 621 passed,
  1 intentional skip, zero failures/errors, 6,059 assertions.
- [x] Synthetic performance test: 1 test, 55 assertions; 5,000 synthetic
  documents; six request routes with seven measured samples each; three
  5,000-row CSV exports; query counts, a live EXPLAIN plan, export bytes,
  elapsed time, and peak allocated-memory delta captured.
- [x] QA handoff permissions and exact disposable PHPUnit preflight passed;
  only the approved disposable PHPUnit schema was reset by the guarded runner.
- [ ] Complete cross-resource denied-write and sensitive-audit matrices,
  simultaneous document workflow race/replay checks, and lock-wait/retry/
  timeout measurements.
- [ ] Browser/mobile timing and supported performance thresholds remain
  unverified/unapproved.
- [ ] The historical direct `php artisan test` result (3 tests/12 assertions)
  remains unverified because its database identity was not recorded;
  `phpunit.xml` defaults to protected `chs_uim_test`.

See [`PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md)
for the exact classification and remaining blockers.

## Entry prerequisites

- [x] Phase 4–6 technical acceptance is recorded:
  10 PHPUnit tests, 109 assertions, and 318 browser checks.
- [x] All three unified QA schemas have current identity and isolation
  evidence:
  PHPUnit, persistent-browser, and disposable-browser-write schemas.
- [x] Protected schemas and retained Phase 2 resources remain outside the
  authorized targets.
- [x] Reusable synthetic account documentation exists in
  [`docs/QA_TEST_ACCOUNTS.md`](../docs/QA_TEST_ACCOUNTS.md).
- [x] Credentials remain outside the repository with restricted permissions.
- [x] The completed navbar, page-header, information-popover, and Documents
  Workspace UI changes remain in the preserved worktree.
- [ ] Council approves retention duration and purge authority.
- [ ] Council/client provides formal Phase 4–6 acceptance.
- [ ] A Phase 7 scope, owners, severity thresholds, and sign-off authority
  are approved.

The implementation scope was explicitly authorized by the project handoff.
Council/product decisions and formal sign-off authority remain open; this
prevents a final acceptance verdict but does not prevent the technical audit
from collecting isolated evidence.

## Proposed Phase 7 coverage

### Record-level authorization audit

Run MySQL-compatible, read-only and synthetic-fixture authorization probes for
every sensitive record family:

- documents, versions, shares, guest grants, folders, requests, workflow
  authorities, notifications, activities, and user/committee assignments;
- direct-ID access, cross-committee access, revoked/expired access, archived
  records, version-pinned access, and unassigned users;
- 403/404 behavior, query scoping before lookup, and absence of metadata
  leakage;
- query plans/index use for the highest-volume authorization paths.

The audit must use the disposable QA target and must not infer authorization
from sidebar visibility or UI reachability.

### Cross-user and security testing

- Member/admin privilege separation and role escalation attempts.
- Cross-committee and cross-account IDOR probes.
- Session identity, concurrent-session behavior, logout invalidation, and
  stale-link handling.
- Upload extension/MIME/size validation, private storage, download policy,
  signed/streamed delivery, and path traversal resistance.
- CSRF, throttling, validation, mass-assignment, formula-injection, and
  notification/link authorization checks.
- Audit-event completeness for sensitive reads, writes, exports, shares,
  grants, archive/restore, and workflow transitions.

### Agent-tool integration

Define a fail-closed integration boundary for approved agent tooling:

- tool identity and authorization are explicit and scoped to the current
  account/committee;
- database tools are read-only by default and cannot target protected schemas;
- destructive operations require a separate operator approval and exact
  disposable target;
- tool calls redact credentials and sensitive record contents from logs;
- failures are surfaced rather than converted to success-shaped fallbacks;
- every tool-assisted action has attributable audit evidence.

Current state: existing repository skills were inventoried. Context7, Chrome
DevTools MCP, REA, Agent Reach, and CLI-Anything were not installed or
invoked. See [`UIM_AGENT_TOOLING.md`](../docs/UIM_AGENT_TOOLING.md).

### Performance and reliability

- Baseline representative list, search, task, export, and document-download
  queries with query counts and latency thresholds.
- Verify indexes and query plans for committee, grant, version, folder, and
  activity scopes.
- Exercise pagination, large CSV exports, concurrent workflow transitions, and
  notification/task aggregation.
- Record memory, queue, timeout, retry, and lock behavior.
- Establish regression thresholds before optimization; do not trade away
  authorization or audit guarantees.

Current state: bounded synthetic request, query-count, query-plan, export,
and memory measurements have been captured; they are not browser or
production-capacity evidence. The measurement plan and six responsiveness
hypotheses are recorded in
[`UIM_PERFORMANCE_AUDIT.md`](../docs/UIM_PERFORMANCE_AUDIT.md).

## Execution controls

- Use `disposable PHPUnit schema` only through the guarded PHPUnit runner.
- Use `disposable browser-write schema` for resettable browser fixtures.
- Treat `persistent browser schema` as persistent and read-only unless separately
  authorized.
- Re-run exact UUID, port, account, schema, grant, and cached-config
  preflights before every database-dependent batch.
- Do not use the protected `chs_uim` or `chs_uim_test` schemas.
- Do not start Phase 7 implementation, deploy, commit, or push under this
  handoff.

## Risks and open decisions

| Risk / decision | Owner | Entry impact |
|---|---|---|
| Retention duration and purge authority | Council/client | Blocks formal Phase 4 policy sign-off |
| Version availability after revision | Council/product owner | Must be explicit before security assertions are finalized |
| Council Shared and real authority onboarding | Council/client | Blocks production-readiness claims |
| Agent-tool scope and audit policy | Project/security owner | Blocks agent integration testing |
| Performance thresholds and supported data volumes | Technical owner | Blocks objective performance verdicts |
| Phase 7 findings severity/remediation SLA | Project/security owner | Blocks final Phase 7 sign-off |
