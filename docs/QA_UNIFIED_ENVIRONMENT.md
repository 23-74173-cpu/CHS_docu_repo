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
  secret paths, creates only the named new container/volume/network and three distinct
  PHPUnit, persistent-browser, and disposable browser-write schemas/accounts,
  and writes credentials only to the private handoff directory. New MySQL
  containers are resource-capped at 768 MiB, one CPU, and 256 PIDs; swap is
  disabled for the container to avoid unbounded host memory pressure.
  It also requires:
  - `UIM_QA_IMAGE`: exactly `mysql:8.0.45@sha256:<64 lowercase hex>`. The
    script holds no digest; the owner supplies one verified against the registry.
  - `UIM_QA_NETWORK`: a new `uim-mysql-*-net` name. Create mode refuses an
    existing network, creates a dedicated non-internal local bridge, and
    attaches the container only to it.
  - A free port: every existing container, running or stopped, is checked for
    a configured or active reservation of the host port on any address, and
    every host TCP listener (`ss -Hltn`) is checked too. Any match, or any
    check that cannot be answered, refuses before the secret directory,
    volume, network or container is created. Publication stays
    `127.0.0.1:<port>` only.

  After `docker run` it verifies the container ID, the exact loopback
  publication, and that the container is the network's sole member, attached
  by network ID. Root database access reads the mounted secret inside the
  container (`MYSQL_PWD="$(cat /run/secrets/mysql_root_password)"`), so no
  password ever appears in Docker arguments or exec configuration.
  The separate `--resume` mode is for an explicitly authorized partial
  provision only: it requires the exact expected container ID, verifies the
  container/exact image reference/dedicated network/volume/secret
  mount/loopback port/resource limits and completed MySQL initialization,
  authenticates once through the mounted root secret, and refuses unexpected
  existing schemas/accounts or pending handoff files. It never resets,
  recreates, or deletes the container, volume or network.
  [`scripts/qa/test-provision.sh`](../scripts/qa/test-provision.sh) verifies
  this contract with a fake Docker and fake `ss` only.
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

### Phase 10A focused PHPUnit runner

`scripts/qa/run-phase-10a-focused.sh` is the only entry point for the bounded
Phase 10A selection. The owner supplies the exact approved 64-character source
identity as its first argument; it rejects missing, malformed, or mismatched
identities and prints both hashes on a mismatch. The approved identity is not
stored in the runner or repository. `scripts/qa/phase10a-source-identity.py`
vendors the source-inventory algorithm and inclusion rules: sorted
path/kind/status/content-hash records for first-party runtime, tests, config,
assets and workflows, excluding documentation, environment files, private
storage, dependencies and generated output. The current source identity is
recorded in [`QA_AUTHORIZATION_REQUEST.md`](./QA_AUTHORIZATION_REQUEST.md), but
recording it is not approval; the owner must explicitly approve that exact value
and pass it on the command line. Prior execution approvals do not transfer.

The runner starts in a clean environment and consumes only the documented
`$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/credentials.env` handoff.
Phase 10A reads only its documented fields and ignores everything else in the
shared handoff. The handoff can include browser-write overlay fields or the
optional UAT credentials written by other QA workflows; those fields are
unrelated to this focused PHPUnit run. The parser accepts ordinary `KEY=VALUE`
lines without sourcing the file, extracts only the required fields below, and
rejects malformed or missing consumed fields. It does not impose pair or
overlay completeness requirements on ignored fields.

The runner reads only these 14 handoff fields: `APP_ENV`, `DB_CONNECTION`,
`DB_HOST`, `DB_PORT`, `UIM_QA_EXPECTED_PORT`, `UIM_QA_CONTAINER`,
`UIM_QA_VOLUME`, `UIM_QA_NETWORK`, `UIM_QA_IMAGE`, `UIM_QA_SERVER_UUID`,
`UIM_QA_MYSQL_VERSION`, `UIM_QA_PHPUNIT_DB`, `UIM_QA_PHPUNIT_USERNAME`, and
`UIM_QA_PHPUNIT_PASSWORD`. It ignores every other field in the shared handoff,
including `UAT_PASSWORD`, `UIM_QA_SEED_PASSWORD`, `BROWSER_DB_*`, and
`UIM_QA_BROWSER_WRITE_*`; none of those values are sourced into the runner or
passed to children. A duplicate consumed field is accepted only when its value
is identical to its earlier value; a conflicting duplicate fails with a
field-name-only diagnostic. Duplicates of ignored fields are ignored.

The runner constructs explicit `env -i` environments for the canonical
preflight and guarded PHPUnit runner. Preflight receives only its fixed
database identity, schema, role, grant-check, URL-override, and cache-path
inputs. The PHPUnit runner receives that fixed set plus the generated app key
and its explicit migration/test, mail, synchronous queue, and notification
settings. `QUEUE_CONNECTION=sync` matches `phpunit.xml`; tests that exercise the
database queue configure it explicitly.
Nothing else from the parent shell or shared credential handoff is inherited.
The existing target, container, loopback, identity, schema, grants, and
disposable-database checks remain enforced. The private handoff's ownership
and mode checks remain (700/600); the file is parsed without sourcing. Errors
may name a missing or invalid consumed field but never disclose its value.

Before any database access it verifies the source manifest, the exact 20 test
files, and the expected local Docker container and dedicated network. It then
runs the canonical read-only `scripts/qa/preflight.sh`; any source, credential,
container, port, identity, schema, connection, or grant mismatch stops execution.
Only after preflight passes does it invoke
`scripts/qa/test-phpunit.sh` with the fixed 20-file list in
[`QA_AUTHORIZATION_REQUEST.md`](./QA_AUTHORIZATION_REQUEST.md), causing that
existing guarded runner's one authorized reset of
`test_uim_qa3316_phpunit`. It does not retry or continue to other test families.
The attempts for `478259a7…`, `69a1bf50…`, and `24b04162…` stopped before
preflight or database work. The parser and explicit child environments were
validated using synthetic fixtures and static checks only; this did not access
the real handoff, inspect Docker, run preflight, connect to MySQL, migrate/reset,
or execute PHPUnit. Another Phase 10A attempt requires fresh owner approval for
the corrected identity. Browser/UAT workflows retain their separate credential
requirements; Phase 10A ignores those fields.

The focused PHPUnit invocation captures complete combined stdout/stderr,
including assertion diagnostics and response-body output, in
`$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/phase10a-focused-phpunit.log`.
It also writes a JUnit report at the same private directory's
`phase10a-focused-phpunit.junit.xml` for per-file outcomes. Both files are
created exclusively with mode 600; an existing file prevents execution.
Credential-bearing `DB_USERNAME`, `DB_PASSWORD`, and the generated `APP_KEY` are
redacted from both outputs. Only the log path, not PHPUnit output, is printed to
the terminal.

This path does not authorize broad PHPUnit, browser testing, Batch D, H0
sanitization, live mail/queue/recovery testing, Hostinger, deployment, or
production operations.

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
the separate `UIM_UNIFIED_QA=1` branch. The legacy `chs_uim_test` destructive
path has been removed permanently: `bootApp()` refuses before any database work
unless Unified QA or the exact Phase 2 target is configured, and neither branch
resets the schema (both require an already-migrated target). Destructive artisan
commands are additionally limited to disposable `test_uim_*` schemas; supplying
credentials, ports, usernames or reset flags cannot re-enable `chs_uim` or
`chs_uim_test`. The unified branch requires the browser or browser-write role,
exact disposable-schema naming, loopback binding, a supplied server UUID, and an
explicit browser-reset flag. Persistent browser runs never reset the schema;
write-heavy runs use only the disposable browser-write account. Existing Phase
2 behavior remains unchanged.

The JavaScript `artisan()` helper refuses Unified QA schema resets even when
credentials and all QA flags are supplied manually. Use the existing
`prepare-browser-write.sh` authorization/lock/preflight path for separately
approved resets; `test-browser.sh` only serves prepared fixtures. Phase 2
commands retain their existing exact-target preflight. This is an offline source
correction, not permission to execute either runner.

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

## Fresh disposable instance on port 3316 — provisioned 11 November 2026

> **Status:** Phase 8.9 COMPLETE — QA ENVIRONMENT READY (owner decision, 11 November 2026).
> Provisioned and preflight PASS. The first guarded `PasswordPolicyTest` run executed:
> 54 migrations completed and PHPUnit returned FAIL (2 passed, 5 failed) from application/test-harness
> causes, not environment causes. Evidence and root causes are in the 11 November evidence entry of
> [`uim-remaining-work-progress.md`](uim-remaining-work-progress.md). The steps below are each
> single-use approvals that have now been used; another provisioning or run needs a new approval.

This is a separate, new QA server for running database-backed PHPUnit. It is
independent of the Option B container `uim-mysql-local-b4d-20261106` (port 3315),
which stays stopped and unchanged. Since the 11 November 2026 owner decision this is
the **active Phase 8.9 approach**. The Option B startup gates in
[`phase8-option-b-local-qa.md`](phase8-option-b-local-qa.md) and
[`phase8-9-pre-startup-procedures.md`](phase8-9-pre-startup-procedures.md) are superseded,
not satisfied or waived: they were never passed. Phase 8.9 is in progress, with the
acceptance criteria in [`uim-remaining-work-progress.md`](uim-remaining-work-progress.md).
Phase 8.10 is pending.

| Item | Value |
|---|---|
| Container | `uim-mysql-qa-3316-20261111` |
| Volume | `uim-mysql-qa-3316-20261111-data` (new; shared with nothing) |
| Network | `uim-mysql-qa-3316-20261111-net` (new dedicated local bridge, container is the sole member) |
| Image | `mysql:8.0.45@sha256:<owner-verified index digest>` |
| Publication | `127.0.0.1:3316 → 3306/tcp` only; 33060 not published; no restart policy |
| Schemas | `test_uim_qa3316_phpunit`, `test_uim_qa3316_browser`, `test_uim_qa3316_browser_write` |
| Accounts | `uim_qa_phpunit`, `uim_qa_browser`, `uim_qa_browser_write`, newly generated passwords, each granted only on its own schema on this server |
| Secrets | `$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111` (outside every checkout; directory `700`, files `600`) |

Port 3316 is in `Tests\TestCase::APPROVED_TEST_PORTS` for this instance only. The
Batch A helper allowlist (`scripts/qa/security-audit-console.php`) does not accept
it, and `tests/browser/security-audit-qa-source.test.mjs` asserts both facts. All
other guards apply unchanged: preflight identity/UUID/schema inventory, the
runner's flags, lock and temporary storage, and `TestCase`'s schema and grant
checks. Port 3311 is not available: it is reserved by the stopped container
`uim-mysql-personal-folder-fresh`.

Read-only checks on 11 November 2026 (repeat immediately before provisioning;
`provision.sh` repeats the port check itself):

- No host TCP listener on 3316.
- No container, running or stopped, reserves 3316 on any address. Ports
  3310–3315 are reserved by existing containers.
- No container, volume or network with the three names above exists.
- The publisher's registry (Docker Hub `library/mysql`) reports the
  `mysql:8.0.45` OCI image index digest
  `sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`. Two
  methods agreed: `docker buildx imagetools inspect`, and the registry API
  `Docker-Content-Digest` header, which equals the SHA-256 of the index body.
  The index contains the linux/amd64 manifest
  `sha256:bcfecfdd2f8c2988c0db7335dfeed0dc336defe7007e98c5308f58168d808a05`
  (annotation version `8.0.45`, base `oraclelinux:9-slim`). The host and daemon
  are linux/x86_64. The daemon is rootful without user-namespace remapping, so
  container root can read the mounted `600` root-secret file. The digest is the
  owner's to accept, not an approval.

### Workflow (each numbered step needs its own explicit owner approval)

1. **Provision.** Run from the repository root:

   ```bash
   UIM_QA_ALLOW_PROVISION=1 \
   UIM_QA_CONTAINER=uim-mysql-qa-3316-20261111 \
   UIM_QA_VOLUME=uim-mysql-qa-3316-20261111-data \
   UIM_QA_NETWORK=uim-mysql-qa-3316-20261111-net \
   UIM_QA_IMAGE='mysql:8.0.45@sha256:<OWNER_VERIFIED_DIGEST>' \
   UIM_QA_PORT=3316 \
   UIM_QA_PHPUNIT_DB=test_uim_qa3316_phpunit \
   UIM_QA_BROWSER_DB=test_uim_qa3316_browser \
   UIM_QA_BROWSER_WRITE_DB=test_uim_qa3316_browser_write \
   UIM_QA_SECRET_DIR="$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111" \
   scripts/qa/provision.sh create
   ```

2. **Preflight.** Run in a fresh subshell so credentials stay in the environment,
   never in arguments or history:

   ```bash
   (
   set -a; . "$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/credentials.env"; set +a
   export UIM_QA_ROLE=phpunit UIM_QA_PORT="$DB_PORT"
   export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
   export DB_DATABASE="$UIM_QA_PHPUNIT_DB" DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME" DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"
   export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
   scripts/qa/preflight.sh
   )
   ```

   It must print `UIM QA preflight passed (secrets omitted).`

3. **First targeted test.** Use the same subshell and exports, replacing the
   preflight line with the lines below. The worktree has no `.env`, so a
   throwaway test-only key is exported:

   ```bash
   export APP_KEY="base64:$(openssl rand -base64 32)"
   UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
     scripts/qa/test-phpunit.sh tests/Feature/PasswordPolicyTest.php
   ```

   The runner repeats preflight under its exclusive lock, relocates Laravel storage
   to a temporary `/tmp` tree, and resets only `test_uim_qa3316_phpunit`.

### Partial provisioning failure

If `provision.sh create` stops after creating anything, do not delete, recreate
or retry `create`. Record the refusal message only; do not read logs, environment
or secrets. Then get a separate approval for `--resume`:

```bash
UIM_QA_ALLOW_PROVISION=1 UIM_QA_ALLOW_RESUME=1 \
UIM_QA_EXPECTED_CONTAINER_ID='<exact 64-hex ID of uim-mysql-qa-3316-20261111>' \
UIM_QA_CONTAINER=uim-mysql-qa-3316-20261111 \
UIM_QA_VOLUME=uim-mysql-qa-3316-20261111-data \
UIM_QA_NETWORK=uim-mysql-qa-3316-20261111-net \
UIM_QA_IMAGE='mysql:8.0.45@sha256:<SAME_DIGEST>' \
UIM_QA_PORT=3316 \
UIM_QA_PHPUNIT_DB=test_uim_qa3316_phpunit \
UIM_QA_BROWSER_DB=test_uim_qa3316_browser \
UIM_QA_BROWSER_WRITE_DB=test_uim_qa3316_browser_write \
UIM_QA_SECRET_DIR="$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111" \
scripts/qa/provision.sh --resume
```

Resume requires the container running, and refuses any identity, image, network,
mount, port or resource mismatch. It also refuses unexpected schemas or accounts,
and pending handoff or SQL files. It never creates, resets or deletes resources.
If the container is not running, or resume refuses, stop for an owner decision.
Disposal (removing the container, volume, network and secret directory) is a
separate approved action.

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
