# B4 Batch A — guarded non-reset QA proposal

5 November 2026 · **Original design record; source implementation now authorized and installed.**

The user subsequently authorized §5's exact six-file source manifest and related
documentation/static validation only. See [implementation results](phase8-b4-implementation-results.md)
for the installed path, checks, independent approval/digest fields and execution
limits. **No runner or DB operation was executed.** Conditional source readiness
does not certify a QA target or Batch A acceptance. Statements below that files
do not exist/source approval is pending describe the historical proposal only.

## 1. Decision and source findings

Recommend a **separate, explicit Batch A runner**, leaving the existing reset runner
and all current guard behavior unchanged. This is an approval package, not an
executable workaround. Current QA/database acceptance remains **BLOCKED**.

Source inspected:

- `scripts/qa/test-phpunit.sh:8–24`: flags and explicit disposable role/target checks;
  `:58–101`: protected lock path, ownership/modes, no-symlink handling, inherited FD
  and exclusive nonblocking flock. `:49` always runs migrate:fresh; `:50` always runs
  FolderProvisioner::ensureAll; only `:55` passes the test selection to PHPUnit.
  A two-file selection therefore restricts tests, **not reset/migration/setup**.
- `scripts/qa/preflight.sh:7–39,45–58`: environment and exact live database/account/
  MySQL-version/server-UUID/schema-visibility checks, but no Docker identity or grant
  review. Those additional handoff requirements must not be mistaken for checks this
  script already automates.
- `tests/TestCase.php:37–108`: live/config/grant checks; `:114–129` independently calls
  FolderProvisioner::ensureAll **before every test**. Changing only the shell command
  would still create missing committee and Council Shared roots.
- `app/Services/FolderProvisioner.php:18–79`: reads/creates roots in `folders`, not a
  harmless in-memory fixture. Both setup calls serve the general workspace suites,
  which normally start from a fresh application schema; neither is needed by the
  two ledger foundation test files. This explains the current implementation, not
  a claim that every test requires roots or a fresh schema.
- Both Batch A Feature files extend Tests\\TestCase and have **no RefreshDatabase,
  DatabaseMigrations or DatabaseTransactions trait**. Their commit/rollback tests
  deliberately own transactions, including transaction depth zero for observations.
  Wrapping the suite in an outer rollback transaction would invalidate acceptance.
- UserFactory creates only a User, with no afterCreating callback; inspected User has
  no creating/deleting observer hook. Test targets are synthetic Users, not existing
  institutional accounts. Actual schema/trigger behavior still needs preflight.
- Installed Laravel v13.37.0 `MigrateCommand:109–155` calls prepareDatabase before
  running the selected migration path: it may create `migrations` and load schema
  state on an uninitialized database. `Migrator:591–599` supports an exact PHP-file
  path. **A path option alone does not make an empty database safe.**

Alternatives: adding a generic --no-reset switch to the existing runner risks making
arbitrary suites unsafe; direct PHPUnit/manual migration bypasses the current
runner boundary. A dedicated allowlisted path costs a small amount of duplicated
lock orchestration, but keeps ordinary QA unchanged and makes writes reviewable.

## 2. Existing schema prerequisite — never bootstrap it here

Use only the already approved disposable **PHPUnit** target in the current handoff;
no new schema/account/container, alternate target, browser schema or ordinary .env
fallback. Its rows must be authorized synthetic QA data, not retained user evidence.
This requires operator provenance confirmation, not inference from email patterns.

Before any write, require an existing nonempty migration repository and the reviewed
current application baseline. Compare migration names with the repository: no pending
unrelated migrations, unexpected marker names or approved-file checksum mismatch.
Inspect required Users columns/defaults/indexes, transaction engines, FK/trigger
effects and model mappings. Do not repair a missing table/column or import schema.
If baseline prerequisites fail, **stop for separate setup authorization**.

For apply-and-test require both the ledger table and its migration marker absent.
If one exists without the other, stop for reviewed reconciliation; no DROP, marker
deletion, fake migration entry or re-execution. A future verify-existing mode requires
both present and exact schema validation; it never silently substitutes for apply.

Applying the sole migration creates `security_audit_events` and appends its one
normal migration-bookkeeping row. All unrelated schema objects and migration rows
must remain unchanged. MySQL DDL is not undone by ordinary transaction rollback.

## 3. Protected handoff and required fields

An operator supplies **UIM_QA_SECRET_DIR**, an absolute existing outside-repository
selector; do not search the machine or put its location in reports. Directory mode
700 and handoff file mode 600, current-owner, regular-file/no-symlink checks include
safe path traversal/TOCTOU handling. File is `credentials.env` relative to that
directory. Reject pending/partial handoff state. No root password is needed or read.

The future loader must parse the reviewed handoff format **as data**, import only
approved fields into the child process environment, reject duplicates/malformed
assignments, and never eval/source arbitrary shell text, echo secrets, enable xtrace,
pass passwords on command lines, or dump Docker environment/config. Preserve password
bytes. Validate handoff provenance against the independent approved operator record;
do not infer expected identity from the connection being tested.

| Origin | Required fields / behavior |
|---|---|
| Existing private handoff | APP_ENV=testing, DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT, UIM_QA_EXPECTED_PORT, UIM_QA_CONTAINER, UIM_QA_VOLUME, UIM_QA_SERVER_UUID, UIM_QA_MYSQL_VERSION, UIM_QA_PHPUNIT_DB, UIM_QA_PHPUNIT_USERNAME, UIM_QA_PHPUNIT_PASSWORD. |
| Browser exclusions (identifiers only) | UIM_QA_BROWSER_DB and UIM_QA_BROWSER_WRITE_DB must be distinct from PHPUnit; do not import their passwords or choose their accounts. Reject protected/retained schemas from current Tests\\TestCase as well. |
| Independent operator record | Exact expected container ID/image/binding/volume and CURRENT_USER value, approved endpoint/schema/account, baseline provenance and no competing writers. Expected image currently mysql:8.0.45; reconfirm rather than substitute a new service. Do not guess an account's host suffix. |
| Derived role binding | UIM_UNIFIED_QA=1; UIM_QA_ROLE=phpunit; DB_DATABASE=UIM_QA_PHPUNIT_DB; DB_USERNAME=UIM_QA_PHPUNIT_USERNAME; DB_PASSWORD from only the PHPUnit secret; UIM_QA_PORT=DB_PORT=UIM_QA_EXPECTED_PORT; UIM_TEST_DISPOSABLE_DB=DB_DATABASE. |
| Explicit operation authority (proposed) | UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 and UIM_QA_ALLOW_TESTS=1; UIM_QA_ALLOW_MIGRATIONS=1 additionally for apply-and-test. These are consent flags, **not proof of identity or a guard bypass**. |
| Process isolation | APP_CONFIG_CACHE points to a fresh nonexistent path in an owned mode-700 runtime directory; APP_SERVICES_CACHE/APP_PACKAGES_CACHE/APP_ROUTES_CACHE and compiled views/logs similarly isolated. No cached config, .env loading or credential defaults. DATABASE_URL/DB_URL/DB_SOCKET overrides rejected, not silently normalized after reading them. |

UIM_QA_SECRET_DIR, operation flags, exact expected CURRENT_USER and container ID are
not all exported by provision.sh's handoff template (`:210–229`). They need explicit
operator selection/independent evidence, not fabricated values. No secrets are
created/recovered by this proposal. Prior missing-field findings are not reverified
now; no handoff or environment credentials were inspected in this design pass.

## 4. Required non-reset runner contract

Proposed new `scripts/qa/test-security-audit.sh` accepts **exactly one** of
apply-and-test / verify-existing, no arbitrary migration path, filter, suite or extra
PHPUnit arguments. Default/missing/unrecognized mode fails. A helper
`scripts/qa/security-audit-console.php` implements constrained checks/application
boot; neither file exists or is applied by this document.

Every entry must perform, in order:

1. Validate private handoff metadata/provenance and role bindings without a connection.
   Reject inherited conflicting target/settings, retained targets, URLs/sockets and
   existing/symlinked cached-config paths. Establish isolated file/array cache/session,
   array mail and testing configuration; explicitly disable Pulse, Telescope,
   Nightwatch and browser-check routes before application boot. No UAT/demo seeder
   flags or private documents. Never load ordinary project .env files in console or
   PHPUnit children; the proposed TestCase boot branch is required for this too.
2. Use **the same lock namespace and hash** as test-phpunit.sh (`mysql`, loopback host,
   port, schema), not a separate audit lock. Reuse its no-follow directory/FD ownership,
   file mode/link-count checks; acquire exclusive nonblocking flock, fail on contention.
   Inherit the FD through all children and hold it across preflight, DDL, tests and
   evidence. Independently prove a fresh contender cannot acquire that same path;
   do not test by inheriting the owning open-file description. Never unlink the lock.
3. Read-only Docker metadata: exact approved ID/image/running state/loopback port/
   volume/resource limits. No Docker exec/root authentication or service mutation.
   Confirm no competing authorized writers; a cooperative flock alone cannot prove
   that another application ignores the lock.
4. Invoke existing preflight.sh **unchanged**, before any schema/write activity.
   Recheck exact live identity, strict mode/UTC interpretation, InnoDB, schema baseline
   and effective grants. Resolve Laravel config without printing credentials; match
   it against the same independent identity and role, then run the existing full
   Tests\\TestCase checks again in each test application.
5. Inspect SHOW GRANTS/CURRENT_ROLE using the QA account. Retain existing schema-only
   plus global-USAGE rule; unexpected/global/cross-schema/role-derived authority fails
   unless fully resolved and separately reviewed. No GRANT/REVOKE. Record per-operation
   capabilities without dumping machine-specific grant statements. Schema-scoped ALL
   may be legitimate for the QA schema owner but **does not prove append-only**.
6. Read-only baseline snapshot: schema definitions/indexes/FKs/triggers/migration rows
   and nonsecret table counts. No row-content dump. Enforce §2. For apply, run only
   the exact migration command in §6; afterwards verify the single-table/single-marker
   delta and unchanged unrelated schema/migration records. On partial DDL failure,
   stop and retain evidence; no automatic repair, down, retry or cleanup.
7. Run only the two patched foundation Feature files, without project phpunit.xml
   defaults, parallelization, trait-driven migration, seeding, request/browser actions
   or global FolderProvisioner. Preserve real commit boundaries. Scope all fixtures
   to new tracked IDs/run-unique synthetic email namespace; never select an existing
   account for mutation. Existing tests' explicit target User deletion may remove
   only their own fixture; no blanket table cleanup. Ledger evidence remains append-only.
8. Recheck connection identity and metadata/count deltas; only approved fixture rows
   and audit inserts may differ. Counts alone are not proof against same-count edits:
   inspect test/service write paths and, where needed, separately approved checksums
   or DML tracing restricted to synthetic QA data. No private-content hashing/scanning.
   Retain fixtures/evidence; no post-run reset or audit deletion. Report residue and
   auto-increment gaps honestly. A repeat run needs new exact authority/preflight.

Capture console/SQL failure streams privately (mode 600, no credential output),
emit only redacted counts/codes and protected evidence references. Never relay raw
exception bindings (synthetic credential hashes are still prohibited report data).
No secondary connection for required-success events and no outage simulation by
stopping MySQL. Read-only/lock steps are future execution, **not performed now**.

## 5. Proposed source patch scope — approval required

No active code changes in this pass. Proposed implementation manifest:

1. `scripts/qa/test-security-audit.sh` — explicit two-mode runner, safe handoff loader,
   unchanged-equivalent shared-lock protocol and fixed command allowlist.
2. `scripts/qa/security-audit-console.php` — read-only baseline/identity/grant checks,
   isolated application boot and exact migration dispatch. All subcommands validate
   the inherited lock and full context; invoking the helper directly cannot skip guards.
3. `tests/TestCase.php` — narrowly gated Batch A setup branch; **preserve every existing
   target/config/live identity/grant check and default reset-runner behavior**. For
   exactly the two approved classes under the new consent flag and validated inherited
   lock, suppress only FolderProvisioner and boot from the isolated runtime environment
   directory (no project .env file). Initialize Laravel's traitsUsedByTest as the
   installed framework does; forbid cached-config, reset, migration and outer-transaction
   traits on this branch. Unknown class/missing lock/context fails, not a generic skip.
4. `tests/Feature/SecurityAuditTest.php` — narrow missing coverage described in §7;
   no weakening of existing assertions or outer DatabaseTransactions wrapper.
5. `tests/Feature/SecurityAuditPolicyTest.php` — complete officer/member/guest matrix
   with only new fixtures; no endpoints.
6. `tests/browser/security-audit-qa-source.test.mjs` — no-DB guard regression checks:
   fixed path/test selection, shared lock, unchanged default setup, no fresh/wipe/seed/
   global fixtures, guard ordering, no project-env fallback and refusing down retained.

Also update QA/agent commands **only after** source approval and verification, to
authorize this exact alternative; current AGENTS requires the old runner and must
not be interpreted as already permitting a new path. Future documentation targets
are `AGENTS.md`, `docs/QA_UNIFIED_ENVIRONMENT.md`, `docs/agents/qa-and-commands.md`
and the three current B4/Phase 8 status documents. Do not change the ledger's
13-file architecture, preflight.sh, reset runner, migration down or phpunit.xml.
New guard helpers need dedicated no-DB positive/negative tests before DB authorization.

Proposed control-flow patch for the new runner's locked body (specification, **not a
complete runnable patch**; handoff/lock/helper implementations remain review gates):

```diff
+# Before this point: validated handoff, same safe lock namespace/FD,
+# explicit mode, exclusive lock and independent contention probe.
+"$ROOT/scripts/qa/preflight.sh"
+php "$ROOT/scripts/qa/security-audit-console.php" preflight "$mode"
+if [[ "$mode" == apply-and-test ]]; then
+    php "$ROOT/scripts/qa/security-audit-console.php" migrate \
+        --database=mysql --realpath \
+        --path="$ROOT/database/migrations/2026_11_05_230000_create_security_audit_events_table.php" \
+        --no-interaction
+fi
+php "$ROOT/scripts/qa/security-audit-console.php" verify-schema
+vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php \
+    --do-not-cache-result --colors=never \
+    tests/Feature/SecurityAuditTest.php tests/Feature/SecurityAuditPolicyTest.php
+php "$ROOT/scripts/qa/security-audit-console.php" postflight
```

The console helper's migrate dispatch uses installed Laravel migrate semantics with
these exact arguments; it rejects all other commands/options. This block assumes
private output capture/redacted reporting and `set -euo pipefail`; every helper
failure stops subsequent phases. It does not copy the reset runner's fresh/Tinker
or UAT fixture flags. No direct public command to execute down or dispose the table.

## 6. Exact proposed future operator invocation

**NOT RUNNABLE TODAY: files/guard changes above are not installed or authorized.**
After source approval, static/no-DB guard checks, operator-provided protected handoff,
and fresh approval for the exact target and this one invocation:

```sh
# UIM_QA_SECRET_DIR is provided privately by the operator, not pasted here.
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 \
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
bash scripts/qa/test-security-audit.sh apply-and-test
```

That **single locked operation** applies only the exact migration via the §5 helper
and then runs exactly both listed test files. No --force/--seed/--schema-path or
other migration paths. No creation of the database/migration repository or automatic
baseline import permitted. The standard raw Artisan equivalent is
`php artisan migrate --database=mysql --realpath --path=<that exact absolute PHP file>
--no-interaction`, but **must not be invoked standalone**: it lacks this runner's
scope/lock/context checks and may load ordinary project environment configuration.

If the operator later approves an already-applied matching ledger and baseline,
request a **separate** exact verification-only invocation:

```sh
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 UIM_QA_ALLOW_TESTS=1 \
bash scripts/qa/test-security-audit.sh verify-existing
```

This runs the same preflight/schema/test/postflight checks but no migration. Never
automatically rerun apply, switch modes or broaden the target after a failure.

## 7. Test safety and acceptance split

All eight existing SecurityAuditTest methods can run **after** the setup fix and
baseline gate, without clearing tables: synthetic mutation+commit; nested outer
rollback; duplicate event rollback; operation/ordinal uniqueness; independent denial;
own-fixture User deletion/retained audit attribution; JSON object/size CHECK failure;
InnoDB/no-FK metadata. The policy file's five identity data sets and stale-demotion/
guest test likewise touch only new Users. Retain their committed rows; lack of a
reset is not a reason to clear ledger or other application tables.

Still add narrowly scoped cases before full acceptance: two different events within
one operation/transaction and joint rollback; outside-transaction rejection against
real MySQL; failed domain write/audit insert/payload validation rollback; exact stored
JSON bounds and UTC/microsecond round trip; exact columns/unique/index definitions
and bounded EXPLAIN; full canonical/Legacy/executive/officer/member/guest matrix.
Concurrency requires separately approved worker counts, shared inherited lock,
exact connection/fixture ownership and bounded timeouts; otherwise mark NOT TESTED.
No process may terminate MySQL or alter shared services for failure injection.

| Acceptance | Required evidence / boundary |
|---|---|
| **Data transaction rollback** | DML mutation + required event commit together or both roll back. Test actual savepoints, duplicate insert, caller propagation and independent observations, with no outer test transaction hiding real commits. |
| **Schema rollback** | Migration down throws LogicException **before any schema SQL**. Test direct migration-instance down refusal and unchanged schema/bookkeeping/ledger evidence on the approved target. Do not run global migrate:rollback/reset; down is intentionally not a table-removal API. |
| **Disposal** | Not part of Batch A. Dropping even an empty ledger requires separate approved policy/operator scope. No architecture change or cleanup privilege is proposed. |
| **Append-only** | ORM immutability and QA effective grants are distinct. Provisioning source grants schema-scoped ALL, so expect QA owner modification capabilities; verify, do not assume deployed grants. Never change privileges or claim web-runtime SELECT/INSERT-only based on this QA identity. |
| **Secret rejection** | Closed DTO/enum payload validation before insert; raw SQL has no full action/secret-key allowlist. Test synthetic prohibited keys without echoing values; do not claim an INSERT-capable compromised writer cannot fabricate data. |

## 8. Approvals and readiness

- [x] Approve implementing/reviewing the exact §5 guard/test-source manifest; no DB
  permission bundled. New Tests\\TestCase branch must retain all safety checks and
  leave other suites unchanged. Reject any global skip/reset flag workaround.
- [ ] Supply protected handoff selector/provenance and independently confirm exact
  existing QA target/account/container/image/UUID/baseline and only synthetic data.
- [ ] Confirm baseline already provisioned; if not, authorize separate exact baseline
  setup or keep blocked. This path cannot manufacture the missing prerequisites.
- [ ] Approve one exact §6 mode/invocation, including only the ledger/migration-marker
  writes, new synthetic fixtures and retained audit evidence; no table clearing.
- [ ] Accept schema rollback as safe **refusal**, separately from DML rollback; no
  change to down required. No schema-removal/disposal execution authority.
- [ ] Fresh independent identity/grant/config/container/no-competing-writer/lock
  preflight immediately before that invocation; no historical acceptance substituted.

**Ready for source-implementation review, not execution.** Original environmental
and approval blockers remain until these gates are satisfied. No Batch B/C, credentials,
DB connection/query/reset/migration/seed, privilege change, commit/push or deployment.
Static checks validate this documentation/proposed shell grammar, not runnable helpers,
database compatibility or safety of a future implementation.

### Verification of this proposal only

Four documents/40 local link references, whitespace and full `git diff --check`
passed. `bash -n` passed for the proposed dispatch text and existing two QA scripts;
no command body executed. External 786-file preservation baseline confirms **783
files unchanged**; only the three status documents changed plus this new proposal.
All actual QA scripts, TestCase, foundation tests and migration remain byte-identical.
No PHPUnit/app/DB invocation, handoff access, private environment inspection, build,
source patch installation or graph regeneration in this pass.
