# Unified QA Environment Verification

**Date:** 2026-11-01
**Verdict:** READY for reusable isolated QA; Phase 4–6 browser technical
acceptance PASS in the disposable browser-write schema, with formal policy
sign-off still pending

## Scope

This verification covers the provisioned Docker server, schema/account
isolation, reusable scripts, browser harness guard, and the authorized
Phase 4–6 execution evidence.

## Findings

- New container: dedicated QA MySQL service
- New volume: dedicated QA MySQL data volume
- Image: `mysql:8.0.45`
- Binding: `loopback-only configured MySQL endpoint`
- Server UUID: verified; value redacted
- Schemas: `disposable PHPUnit schema`, `persistent browser schema`
- Disposable browser-write schema/account: verified against the scoped
  least-privilege account.
- Accounts: separate least-privilege PHPUnit, browser, and browser-write
  accounts; identifiers redacted.
- Private handoff: stored outside the repository with restrictive permissions.
- The historical Phase 2 container and volume were not reused or modified.
- Protected schemas remain rejected by the shell and database preflights.
- Exact server UUID, port, account identity, and MySQL version are required.
- Laravel cached configuration is rejected to prevent stale endpoint use.
- Unified browser boot is fail-closed and does not reset or seed the persistent
  browser schema.

## Verification results

| Check | Result |
|---|---|
| Container/volume/loopback binding | Passed |
| MySQL version and server UUID | Passed: MySQL 8.0.45; UUID verified and redacted |
| PHPUnit account/schema identity | Passed |
| Browser account/schema identity | Passed |
| Schema-scoped grants | Passed; each account has privileges only on its own schema |
| Cross-schema access denial | Passed |
| Protected-schema access denial | Passed |
| Browser-write cross-schema access denial | Passed |
| Wrong UUID/port/schema/cached-config preflight rejection | Passed |
| Secret directory/file permissions | Passed: `700` / `600` |

## Static verification

| Check | Result |
|---|---|
| Shell syntax for QA scripts | Passed |
| JavaScript syntax for browser boot helper | Passed |
| Protected Phase 2 browser branch preserved | Passed by inspection |
| Database preflight | Passed for all three isolated schemas |
| Authorized PHPUnit migration and focused suites | Passed: 10 tests, 109 assertions |
| Authorized browser schema migration and controlled UAT seed | Passed for persistent and disposable browser-write schemas |
| Persistent synthetic authentication | Passed: 10/10 read-only logins |
| Synthetic role/assignment audit | Passed: 10 approved identities, expected roles and assignments |
| Authenticated browser UAT | Passed in disposable browser-write schema: 261 checks |
| Document workflow browser suite | Passed: 40 checks |
| Portal navigation browser suite | Passed: 7 checks |
| PHPUnit | Passed: focused Phase 4–6 run |
| Playwright/browser | Passed: UAT roles 261, document workflow 40, portal navigation 7, focused Phase 4–6 10 |
| Docker provisioning | Passed without touching existing resources |

## UI/workflow preservation

- The shared navbar, page-header information popovers, and Documents Workspace
  redesign remain present in the preserved worktree.
- Existing member/admin route separation, authorization checks, document
  contextual actions, search/filter/sort query contracts, and browser
  navigation behavior were exercised by the passing role, workflow, and
  portal suites.
- No backend business logic, policy, schema, protected fixture, or Phase 2
  resource was changed as part of this final handoff audit.

## Phase 7 final verification update — 1 November 2026

The prior connection-refused QA preflight was resolved by restarting the
documented MySQL container. The current handoff owner/mode, endpoint,
schema/account, UUID/version, schema inventory, config-cache safeguard and
schema-scoped grant checks passed; the read-only preflight passed. The six
focused suites passed 81 tests/673 assertions, and the final full guarded
regression passed 636 tests (635 passed, one intentional skip, zero
failures/errors, 6,293 assertions). Master Phase 7 is **TECHNICAL PASS** for
the frozen technical criteria. See the synchronized Phase 7 security report
for the acceptance matrix and detailed run notes.

## Later closure safety note — 1 November 2026

A direct `php artisan test` run for the newly added closure suite was
subsequently reported as 3 tests/12 assertions. Its historical database
identity is unavailable. Because the suite uses `RefreshDatabase` and the
default `phpunit.xml` schema is `chs_uim_test`, the result is unverified and
this verification cannot certify that the direct invocation avoided the
protected schema.

The test harness was subsequently changed to require an explicit disposable
schema with no existing-schema exception. The historical guarded closure run
used `scripts/qa/test-phpunit.sh` after exact preflight and scoped grant checks,
targeting `disposable PHPUnit schema`. That run reset only that disposable schema.
It does not resolve the historical direct-run uncertainty.

## Current Phase 7 continuation — 1 November 2026

The latest full PHPUnit run, focused security closure, legacy compatibility
batch, and authenticated browser timing run used only their role-specific
guarded runners after exact disposable-target preflight. The PHPUnit runner
reset only `disposable PHPUnit schema`; browser timing used the disposable
`disposable browser-write schema` schema, and browser preparation ran migrations
only. The persistent browser schema, protected schemas, retained Phase 2
resources, and persistent document fixture storage were not targeted. Refer to
[`PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md)
for exact counts and measurement limitations.
