# UIM Unified QA Environment

## Status

**PROVISIONED / OPERATIONAL.** A fresh isolated environment was provisioned on
1 November 2026. The PHPUnit schema, persistent UAT schema, and separately
scoped disposable browser-write schema have passed identity and isolation
preflight. Focused Phase 4–6 PHPUnit and browser suites have run only through
the guarded targets described below.

The retained Phase 2 resources and all unrelated Docker resources were not
modified.

## Isolation model

One loopback-only MySQL 8 server may host independent schemas:

| Purpose | Schema pattern | Account | Lifecycle |
|---|---|---|---|
| PHPUnit | disposable PHPUnit schema | least-privilege PHPUnit account | disposable; reset only through the PHPUnit runner |
| Playwright/UAT | persistent browser schema | least-privilege browser account | persistent fixtures; never reset by PHPUnit |
| Write-heavy Playwright | disposable browser-write schema | separate least-privilege browser-write account | disposable; reset only through the browser-write preparation runner |

Runtime identity (machine-specific values redacted):

- Container: dedicated QA MySQL service
- Volume: dedicated QA MySQL data volume
- Image: `mysql:8.0.45`
- Binding: loopback-only; port is maintained in the private QA handoff
- Server UUID: verified; value redacted
- Private handoff: stored outside the repository with restrictive permissions
- Secret directory mode: `700`; secret files mode: `600`

Each account receives privileges only on its own schema. The browser-write
account is distinct from both the persistent browser account and the PHPUnit
account. `chs_uim`,
`chs_uim_test`, retained Phase 1/2 schemas, and all unrelated Docker resources
are outside the target. Credentials belong in a mode-`600` file outside the
repository and must never be copied into reports.

The persistent browser schema is deliberately not reset by the browser runner.
Its fixtures must be established by a separately authorized, reviewed setup
operation. The disposable browser-write schema may be reset and seeded only
after its exact schema/account/UUID preflight succeeds.

## Guarded scripts

- [`scripts/qa/provision.sh`](../scripts/qa/provision.sh) requires explicit
  provisioning approval, rejects existing names/ports and repository-local
  secret paths, creates only the named new container/volume and three distinct
  PHPUnit, persistent-browser, and disposable browser-write schemas/accounts,
  and writes credentials only to the private handoff directory. New MySQL
  containers are resource-capped at 768 MiB, one CPU, and 256 PIDs; swap is
  disabled for the container to avoid unbounded host memory pressure.
  The separate `--resume` mode is for an explicitly authorized partial
  provision only: it requires the exact expected container ID, verifies the
  container/volume/secret mount/loopback port/resource limits and completed
  MySQL initialization, authenticates once through the mounted root secret,
  and refuses unexpected existing schemas/accounts or pending handoff files.
  It never resets, recreates, or deletes the container or volume.
- [`scripts/qa/preflight.sh`](../scripts/qa/preflight.sh) verifies testing
  mode, loopback endpoint, allowlisted schema, account identity, MySQL version,
  exact server UUID, schema inventory, and absence of cached Laravel config.
- [`scripts/qa/test-phpunit.sh`](../scripts/qa/test-phpunit.sh) requires
  explicit migration and test flags, runs preflight, then resets only the
  disposable PHPUnit schema. Every Laravel test process requires the explicit
  `UIM_TEST_DISPOSABLE_DB` setting; there is no existing-schema exception, and
  direct Artisan/PHPUnit invocations cannot fall back to `chs_uim_test`.
  Fixture-dependent tests use a mode-700 temporary UAT storage directory
  created by the runner and removed on exit; seeders also require the exact
  disposable target and runner authorization flags.
- [`scripts/qa/test-browser.sh`](../scripts/qa/test-browser.sh) requires the
  browser or browser-write role and explicit reset authorization, then
  delegates to the existing browser command. Persistent browser runs never
  reset fixtures.
- [`scripts/qa/prepare-browser-write.sh`](../scripts/qa/prepare-browser-write.sh)
  requires the browser-write role, explicit fixture authorization, and an
  explicit migration authorization. Only the disposable browser-write schema
  may be reset with `UIM_QA_ALLOW_BROWSER_WRITE_RESET=1`.

Every destructive or database-dependent command must be invoked with a private
environment handoff. Do not put passwords in shell history or command-line
arguments.

After sourcing the private handoff, select the PHPUnit role explicitly. Run
this only when migration and test execution have been authorized:

```bash
export UIM_UNIFIED_QA=1
export UIM_QA_ROLE=phpunit
export UIM_QA_PORT="$DB_PORT"
export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
export DB_DATABASE="$UIM_QA_PHPUNIT_DB"
export DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME"
export DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"
export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
  scripts/qa/test-phpunit.sh tests/Feature/Phase7ClosureSecurityTest.php
```

The private handoff supplies the exact schema and account identifiers. The
role-specific exports above bind the guarded runner to those values; do not
replace them with a protected, persistent-browser, or browser-write target.

## Browser harness boundary

`tests/browser/lib/app-server.mjs` retains the historical Phase 2 checks and
now has a separate `UIM_UNIFIED_QA=1` branch. The unified branch requires the browser or browser-write role, exact
disposable-schema naming, loopback binding, a supplied server UUID, and an
explicit browser-reset flag. Persistent browser runs never reset the schema;
write-heavy runs use only the disposable browser-write account. Existing Phase
2 behavior remains unchanged.

The current browser package still depends on the repository's existing browser
command and fixture setup. Browser-write preparation/reset is permitted only
through its role-specific guarded runner; authenticated timing measurements
use synthetic QA fixtures and do not establish production performance.

## Provisioning handoff

Before any provisioning, an operator must provide explicit authorization for:

1. A new Docker container and named volume (or a specifically identified,
   verified existing server).
2. A loopback host port not used by retained QA resources.
3. Creation of the schemas and least-privilege accounts.
4. Private credential storage and handoff.
5. Any browser fixture seeding and any PHPUnit migration/test execution.

The private preflight record must capture the service and volume identities,
port, MySQL version, server UUID, schemas, account identities, grants, and
isolation results without recording secrets. Published reports should omit
machine-specific values and use role-based schema/account descriptions.

## Current authorization boundary and safe next action

### Batch A non-reset exception — source only, never launched

The approved `scripts/qa/test-security-audit.sh` source provides only explicit
apply-and-test and verify-existing modes. It does not replace or weaken the default
reset runner/preflight. Its fixed scope is the sole audit-ledger migration and
`tests/Feature/SecurityAuditTest.php` plus `tests/Feature/SecurityAuditPolicyTest.php`.
No reset, seed, folder provisioning, unrelated fixture writes or automatic disposal.
The ledger down method still refuses; DML rollback and schema refusal are separate.

Fresh protected handoff/provenance, independently approved target/container/grants,
existing synthetic baseline/source/migration digests, shared lock and short-lived
exact invocation approval are required. Missing baseline means stop, not initialize.
See [the implementation report](phase8-b4-implementation-results.md) for all fields,
future commands, source checks and limitations. No handoff/actual environment was
verified during source implementation; historical environment readiness below is
not execution authority. End-to-end runner, MySQL tests and deployment-runtime
append-only restrictions remain unverified; source readiness is conditional only.

Synthetic account purposes are documented in
[`QA_TEST_ACCOUNTS.md`](QA_TEST_ACCOUNTS.md); passwords and database secrets
remain only in the private QA directory outside the repository with restricted
modes.
The environment is ready for repeatable isolated QA. Persistent-browser
fixture changes, browser-write resets, PHPUnit migrations, and focused suites
must use their corresponding guarded role and schema. No operation may target
protected schemas or retained Phase 2 assets.
