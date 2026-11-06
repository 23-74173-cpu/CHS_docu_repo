# Phase 8.9 — fresh isolated MySQL QA preparation plan

5 November 2026. **Selected path: fresh dedicated QA. Preparation only; no resource,
credential, handoff, database, migration or test was created or executed.** The owner
has superseded historical recovery, not authorized provisioning. Preserve all historical
containers/volumes/accounts/handoffs, including 3313 and 3314. No historical credential,
volume, data export, network attachment or selector is reused.

## 1. Readiness and port amendment

### Latest — 6 November confirmed launcher-defect correction

[Readiness evidence](phase8-b4-fresh-qa-readiness-evidence.md#6-november-2026--confirmed-launcher-defects-remediated-source-only)
records focused SQL-mode, isolation-observation and pre-write empty-schema fixes.
Require Laravel `strict=true`, no `modes` key, `timezone=+00:00` and exact
utf8mb4/utf8mb4_unicode_ci config. Effective session modes are exactly
`ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`.
Verify the owning session after Laravel setup and before writes; global configuration
alone is insufficient. MySQL 8.0.45 compatibility of all 52 migrations remains a
runtime acceptance requirement, not established by source tests. Production config
and migration bytes remain untouched.

SQL evidence now includes event_scheduler OFF, local_infile 0, global/session literal
`+00:00`, exact schema defaults, all persistent-object counts, version/UUID/account,
strict modes and existing grants. Separately authenticated container/image/network
IDs, sole attachments/internal network and exact loopback published-port evidence
must be bound to the short-lived intent before connections; SQL cannot prove network
isolation. Data-shape comparison does not authenticate an attestation. Constructor
visibility/reflection are not authorization controls; independent source/runtime
integrity, target isolation and external authorization remain mandatory.

The library additionally asserts an empty schema before repository writes; exact
manifest/schema-loader guards remain. **No external verifier/issuer exists and
`apply-baseline` remains unconditionally refused**. No provisioning, connection,
credential, migration, Feature or runtime acceptance permission is added. Source-only
verification prepares these fixes for independent re-review, not execution.

### Latest — 6 November scoped baseline source remediation

[Readiness evidence](phase8-b4-fresh-qa-readiness-evidence.md) now records source-only
synthetic-provider and direct-Migrator components. All migrations/production default
records/upsert behavior remain unchanged. Minimal bare-container scope cannot select
real contacts; ordinary Application containers cannot select synthetic contacts.
Pinned 52-file manifest, dump/loader/source/selection guards and native direct Migrator
avoid MigrateCommand's schema-import path without relying on CLI options.

**No executable bootstrap/authorization issuer exists yet.** Independent remediation
review and trusted minimal launcher/lock/approval integration remain necessary. The
historical source-v3 measurement below is superseded by changed source/test bytes;
renewed measurement and external attestation are required. Migration-manifest digest
is unchanged but cannot attest provider behavior. Fresh tests: 90 pure PHPUnit / 533
assertions; 101 Node checks PASS. No app/DB/migration/runner/container/secret operations.
Provisioning remains BLOCKED; historical P4 STOP is not lifted by source implementation.

### Previous readiness review — source PASS, baseline FINDINGS

See [the non-secret review/digest/command record](phase8-b4-fresh-qa-readiness-evidence.md).
Independent source inspection confirms the exact two-line port amendment **PASS**;
source-v3 digest is generated and cross-checked, but external operator/reviewer
attestation remains **PENDING**. No source changed during that review.

All 52 non-ledger migrations have now been read. **Baseline FINDINGS:** the contact
creation migration unconditionally calls ContactDirectory::sync(), inserting real
directory/contact data even on a fresh schema. This conflicts with synthetic-only
acceptance. Do not execute/skip/edit the migration or fake markers. Separately review
a synthetic-provider/bootstrap correction preserving production behavior. Also require
explicit protection against Laravel's automatic schema-dump loading on an empty
repository; --path alone does not prevent that. Array cache/demo-off isolated boot
is mandatory. The linked record lists every reviewed file and conditional effects.

The ordered command manifest supplies exact proposed Docker/config/start/local-admin
invocations with safe placeholders and a mandatory **STOP before baseline**. Unknown
official image/platform/network-host facts and unimplemented/unreviewed baseline/
secret/bootstrap/collector tools block an executable full provisioning manifest.
Nothing below is permission to provision; historical resources remain untouched.

| Decision | Result |
|---|---|
| Fresh QA design | **FINDINGS**: image/network facts and synthetic-only baseline conflict unresolved |
| Current runner compatibility | **3315 PASS** source review; external digest/runtime approval pending, no live compatibility acceptance |
| Provisioning procedure | **BLOCKED for execution** pending baseline findings, concrete reviewed tools and staged approvals |
| Protected handoff design | **READY** as a specification, no live secrets generated |
| Database execution | **NOT AUTHORIZED** |

The exact-port amendment now has an independent source-review PASS and measured
source-v3 digest; independent external approval of the measured bytes is still required. A distinct
port **3315** is proposed. A previous read-only `ss -ltn` inspection
found no listener on 3315 during preparation. This is not a reservation, collision
check against stopped service definitions or isolation proof; recheck immediately
before approval/startup. Historical ports remain reserved, even for stopped services.

**Authorized amendment implemented, 5 November 2026:** the helper at
`scripts/qa/security-audit-console.php:112` and `tests/TestCase.php:32` now accept exactly
3306/3311/3312/3313/3314/**3315**. Only those two source lines changed. All prior ports,
loopback/independent identity/port/schema/account/UUID checks, protected handoff,
source-v3 inventory, grants, shared lock and fixed migration/test selection remain.
No arbitrary ports/ranges or defaults were introduced. The launcher's numeric bounds
and independently expected-port equality already support 3315; bootstrap has no port
list. Preflight and phpunit.xml remain unchanged (XML default stays 3306, while Batch A
uses --no-configuration). The shared lock's endpoint/schema hashing needs no change.

Six added synthetic Node regressions first reproduced both old finite-list rejections,
then passed: exact port parity via the helper's actual regex and reflected TestCase
constant, existing ports, malformed/unapproved ports, loopback-only binding, mismatched/
missing container identity and static independent target/handoff guards. Entire focused
selection: **101 Node checks pass** (95 preserved + six new). **63 pure PHPUnit tests /
316 assertions pass**: the existing 59 audit cases plus four DisposableDatabaseGuard
cases, no Laravel application/PDO boot. Ordering/handoff source assertions are not a
live full-chain test. Two PHP/four shell syntax checks, embedded-Python AST, scoped
Pint/Pint --test and git diff --check passed. No runner/preflight or service/DB operation.

Exact task file scope: the two PHP files above;
`tests/browser/security-audit-qa-source.test.mjs`; this plan;
`docs/phase8-b4-implementation-results.md`; `docs/phase8-ui-progress.md`;
`AGENTS.md`; `docs/agents/qa-and-commands.md`. That implementation task was **READY for
independent review**, now completed in the linked evidence record. It never authorized
provisioning. Older source-v3 approvals remain stale after those source/test edits.

## 2. Proposed fixed configuration — not yet allocated

| Resource | Proposed value / gate |
|---|---|
| Container name | `uim-mysql-b4a-fresh-20261105` |
| Data volume | `uim-mysql-b4a-fresh-20261105-data` |
| Dedicated network | `uim-mysql-b4a-fresh-20261105-net`, internal bridge, no other services attached |
| Network candidate | `172.30.89.0/28`, gateway `172.30.89.1`, DB `172.30.89.2`; independently check host/Docker/VPN route conflicts before allocation |
| Host publication | Only `127.0.0.1:3315:3306`; no 0.0.0.0, IPv6, alternate-port or MySQL X port publication |
| Image/version | `mysql:8.0.45`; platform `<APPROVED_PLATFORM>`; trusted digest `<VERIFIED_MYSQL_8_0_45_REPODIGEST>` and image ID `<VERIFIED_PLATFORM_IMAGE_ID>` required |
| Memory/swap | 768 MiB memory = 805306368; memory+swap total 768 MiB, no extra swap allowance |
| CPU/pids | 1 CPU = 1000000000 NanoCpus; PidsLimit 256 |
| Restart policy | `no`; no auto-start/restart loop |
| Server configuration | Global/session time-zone literal `+00:00`; exact six-mode set above (including ONLY_FULL_GROUP_BY), Laravel strict=true without modes override; `partial_revokes=OFF`; `event_scheduler=OFF`; `local_infile=OFF`; no init SQL/scripts; log credentials prohibited |
| QA schema | `test_uim_b4a_fresh_20261105`, utf8mb4/utf8mb4_unicode_ci; **only new non-system schema** |
| Runner account | `uim_b4a_fresh` (new password, exact approved host identity) |
| Read-only witness account | `uim_b4a_read` (different new password, exact approved host identity), SELECT only on the same schema |
| Bootstrap admin | Official image's local root via container-local socket only, distinct new root secret; no remote root grant/config |
| Private directory selector | `UIM_QA_SECRET_DIR=<NEW_OPERATOR_APPROVED_PRIVATE_DIRECTORY>` outside checkout and /tmp, safe ancestors; actual location never in Git/chat |
| Volume/ID evidence | `<NEW_CONTAINER_FULL_ID>` and actual volume/image/network/binding identity, collected after separately approved creation |

All names/subnet/port are **proposals**, not claims of uniqueness/availability. Before
creation: check exact names absent (including stopped resources), no network/subnet/
route/port conflict, and no private selector collision. Fail on collision; no automatic
overwrite, reuse, renaming or probing historical services. No service discovery was
performed in this preparation except the 3315 listener check.

Network isolation is a required acceptance test, not established by an unused port.
Use an internal bridge with no historical/app containers, no host network, Docker
socket, host DB socket, production/staging config or unrelated mount. The only mounts
are the new data volume and the new root secret read-only at
`/run/secrets/mysql_root_password`. Independently verify the chosen Docker version's
internal-network loopback-publication behavior and host source address; if inaccessible,
STOP rather than weaken publication or open external networking. Verify MySQL X is
disabled or unbound externally and any remaining exposed-port metadata has null host
bindings. No outgoing production/staging route or credentials may be available.

### Image pinning and Config.Image compatibility

The runner compares Config.Image to `mysql:` plus exact version; digest-only image
arguments would fail that textual check. Keep the exact version tag **and independently
pin the actual immutable bytes**: obtain official platform manifest/digest through an
approved registry operation, verify the local image ID/RepoDigest before creation,
create with `--pull=never` using the checked version tag, and compare the new container's
image ID again before startup. No mutable `latest`/`8.0` fallback or invented digest.
Tag replacement/concurrent image mutation must be excluded operationally. An image
digest cannot be filled from historical containers. Unknown platform/digest blocks
the exact create/start approval; no image pull occurred during preparation.

## 3. Reproducible secret and handoff procedure — future approval only

An operator-owned, reviewed provisioning tool must implement this specification;
neither existing provision.sh create/--resume nor an ad-hoc shell is approved.

1. After exact-target/runtime approval, create the **new** private directory exclusively
   with umask 077, mode 700/current owner and no-follow ancestor checks. Do not create
   it at an undocumented guessed location or reuse a historical directory.
2. Generate three independent CSPRNG credentials (root, runner, witness), each at least
   32 random bytes encoded as lowercase hex. This encoding fits the strict data-only
   handoff and SQL secret-binding format without shell interpolation. No live value
   is generated now. Never use passwords in argv, environment dumps, screenshots,
   reports, shell tracing/history or repository files.
3. Store root and witness credentials in separate mode-600 exclusive single-link
   files outside Git, with no symlinks; only root secret mounted read-only to DB.
   Do not set MYSQL_DATABASE/MYSQL_USER or auto-init SQL: bootstrap account/schema
   creation must remain an independently authorized stage. MYSQL_ROOT_PASSWORD_FILE
   names the root-secret mount; its actual bytes are not passed as container env.
4. Keep private pending state until creation and provisioning are independently
   verified. Never overwrite an existing handoff. Publish credentials.env atomically
   without clobber only once all required identity fields are available. Remove only
   this new tool's pending artifacts under the provisioning approval, never historical
   files; incomplete state blocks runner use. Final directory 700/file 600/current
   owner/one link/bounded <=65536; validate ancestors and stable no-follow read.
5. Create a canonical UTF-8 data file with exactly the following assignments, no shell
   quoting/expansion/duplicates/CR/NUL. Placeholders must be resolved privately:

```text
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3315
UIM_QA_EXPECTED_PORT=3315
UIM_QA_CONTAINER=uim-mysql-b4a-fresh-20261105
UIM_QA_VOLUME=uim-mysql-b4a-fresh-20261105-data
UIM_QA_SERVER_UUID=<VERIFIED_NEW_SERVER_UUID>
UIM_QA_MYSQL_VERSION=8.0.45
UIM_QA_PHPUNIT_DB=test_uim_b4a_fresh_20261105
UIM_QA_PHPUNIT_USERNAME=uim_b4a_fresh
UIM_QA_PHPUNIT_PASSWORD=<NEW_PRIVATE_RUNNER_PASSWORD>
UIM_QA_BROWSER_DB=test_uim_b4a_excluded_browser
UIM_QA_BROWSER_WRITE_DB=test_uim_b4a_excluded_browser_write
```

The last two names are **reserved non-existent exclusions**, not provisioned schemas,
accounts or dependencies. The parser requires distinct identifiers, not their creation.
Do not import browser usernames/passwords, witness/root credentials, UAT_PASSWORD,
UIM_QA_SEED_PASSWORD, URLs, DB_SOCKET, operation flags or extra approval keys into this
handoff. This avoids the historical resume-template mismatch without changing its parser.

6. After publication, an independently authorized private verifier compares the
   handoff hash/schema/provenance to the provisioning record. Record the digest and
   approved selector privately; no handoff contents/digest/location in Git/chat.
   `UIM_QA_SECRET_DIR` is a privately supplied selector, not written into the handoff.
   Current agent credential-read restrictions require operator tooling or separate
   narrowly scoped authorization; this plan is not that authority.
7. Independently capture new container ID/image ID/volume/network/host binding, local
   bootstrap VERSION/UUID and subsequently actual CURRENT_USER from the restricted
   connection. Distinguish initial observations from an independent reviewed operator
   approval; never silently approve values merely because a connection succeeds.

## 4. Separate schema/account bootstrap specification

**No bootstrap SQL was executed.** A later exact bootstrap needs a reviewed tool,
new-resource IDs, private secret authority, one-operation approval/time window and
independent no-existing-schema/account checks. Local root is permitted only for this
new instance's explicitly approved initialization; never for Batch A or the collector.

Only one new application schema is created, not a database import/clone. Proposed
nonsecret SQL shapes (password values bound privately by reviewed tooling):

```sql
CREATE DATABASE `test_uim_b4a_fresh_20261105`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'uim_b4a_fresh'@'<VERIFIED_HOST_SOURCE>' IDENTIFIED BY <PRIVATE_BOUND_SECRET>;
CREATE USER 'uim_b4a_read'@'<VERIFIED_HOST_SOURCE>' IDENTIFIED BY <DIFFERENT_PRIVATE_BOUND_SECRET>;
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
  CREATE TEMPORARY TABLES ON `test\_uim\_b4a\_fresh\_20261105`.*
  TO 'uim_b4a_fresh'@'<VERIFIED_HOST_SOURCE>';
GRANT SELECT ON `test\_uim\_b4a\_fresh\_20261105`.*
  TO 'uim_b4a_read'@'<VERIFIED_HOST_SOURCE>';
```

These placeholders are deliberately not directly runnable SQL. The reviewed tool
must safely construct the MySQL account statements; do not assume PDO can bind every
DDL position or concatenate unvalidated secrets. No CREATE USER IF NOT EXISTS or
GRANT OPTION/global FILE/SUPER/PROCESS/roles, cross-schema, browser, routine/event/
trigger grants. No role objects needed: direct dedicated accounts with CURRENT_ROLE
NONE satisfy the contract. Root's global authority is not a runner credential.

Choose a fixed approved host source, candidate internal bridge gateway 172.30.89.1,
only after independently establishing Docker host-NAT topology. Do not guess the
CURRENT_USER host suffix or retry with wildcard `%` if authentication fails. Root's
local evidence can establish the configured account; restricted-account identity is
confirmed later. If the host source cannot be established in advance, stop for an
explicit narrowly scoped topology/identity verification approval.

Pin partial_revokes OFF in this **new** server at startup and verify it before grants;
escape **every underscore** at database-grant scope as shown. Quoting alone does not
make a literal grant. Inspect the resulting SHOW GRANTS representation under the
actual server mode; unsupported rendering stops without broad-pattern fallback.
No FLUSH PRIVILEGES is required for CREATE USER/GRANT. The QA owner has schema DDL
because baseline/ledger creation require it; this is not deployment append-only proof.

### Baseline is a separate database-changing authorization

The runner baseline contract (`security-audit-console.php:502–513`) requires the exact
repository migration-name inventory, minus the ledger for apply-and-test. A minimal
users/migrations-only schema or handcrafted marker rows is insufficient.

At preparation the inventory has **52 non-ledger migration files**, sorted from
`0001_01_01_000000_create_users_table.php` through
`2026_10_31_000001_create_user_pinned_folders_table.php`. Its preparation-only manifest
SHA-256 is `2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4`:
SHA-256 over `uim-b4a-baseline-manifest-v1\n` then sorted relative path, NUL, content
SHA-256 and newline for every migration except the exact ledger file. This identifies
the proposed file set, **not approval or proof that each migration is safe to execute**.
Any inventory/byte drift requires a new manifest review; never use a future unreviewed glob.

Required baseline procedure, separately approved from account/schema bootstrap:

1. Export/review/freeze that complete 52-path/content manifest in an immutable source
   snapshot and inspect every up() path for new-instance compatibility, side effects,
   service/queue/storage dependencies and MySQL semantics. Current targeted source
   inspection finds legacy backfill DML, folder-root inserts and temporary-table DDL;
   they must be included in explicit baseline approval, not called pure schema-only.
   The subsequent complete source review in the linked evidence record found a
   synthetic-only blocker in ContactDirectory::sync(); do not proceed until separately
   remediated/reviewed. No server execution compatibility is claimed.
2. Use a reviewed isolated bootstrap driver against **only the new schema**, with no
   project .env, fixture flags, seeders, HTTP actions, queues, scheduler or default
   FolderProvisioner. Establish the same uid/host/port/schema exclusive shared-lock
   protocol before any schema operations; hold it for baseline and evidence.
3. For an empty newly approved schema, create Laravel's normal migration repository
   and apply only the frozen 52 absolute paths through normal migration bookkeeping.
   Separate per-path input/realpath/no-interaction allowlist, exact driver/tool digest,
   explicit mysql connection and isolated application/config paths are required.
   Do not call bare default `artisan migrate`, existing reset/provisioning runners,
   migrate:fresh, db:wipe or any command that can discover/apply the ledger implicitly.
4. Do not seed or import historical application data. Normal migration-created roots
   and bookkeeping are expected synthetic baseline effects requiring approval. Verify
   no triggers/events, only InnoDB base tables <=200, required User columns and exact
   normal migration records; no invented/fake marker rows. Ledger table **and** marker
   must both be absent. Preserve any partial failure; no automatic cleanup or retry.
5. Collect schema definitions/counts/normal migration rows using the read-only account,
   then independently review synthetic-only provenance and approve the canonical
   baseline digest using the runner's existing snapshot/fingerprint contract. Bootstrap
   must not self-approve the digest it just observed. Setup code is not the Batch A runner.

The disposable marker remains explicit process evidence: for future runner invocation,
derive UIM_TEST_DISPOSABLE_DB/DB_DATABASE/UIM_QA_PHPUNIT_DB/expected schema to this same
new name, bind the approved account/port and exclusions, and require operator provenance.
No extra marker table is invented; the environment is not disposable merely by naming.

## 5. Compatibility matrix

| Runner requirement | Fresh design / evidence | Status before provisioning |
|---|---|---|
| Exact port and target | New 3315, new schema/accounts/IDs, no historic reuse | Amendment source-review PASS; digest measured, external attestation and target evidence pending |
| Container/image/name | Names match runner regex; exact mysql:8.0.45 tag plus independently pinned image bytes | Design aligned; actual digest/platform/IDs pending |
| Resources | 805306368 memory / 1000000000 NanoCpus / 256 pids, swap ceiling | Aligned; verify cgroup/daemon support and actual metadata |
| Publication | Sole loopback 3315 binding on 3306/tcp, other exposed ports unbound | Aligned subject to internal-network/topology verification |
| Grants/roles | Literal escaped schema grants, partial_revokes OFF, no roles/global authority for runner | Aligned; actual effective grants/rendering/visibility unverified |
| Handoff | Exactly 14 required fields, no UAT/other secrets, protected new selector/digest | Aligned specification, no credentials/handoff yet |
| Browser exclusions | Two distinct reserved identifiers, not created | Aligned with source; no browser environment dependency |
| Shared lock | Existing uid-scoped namespace; SHA-256 of mysql/127.0.0.1/3315/new schema; no-follow single-link/exclusive nonblocking/inherited FD/contender | Aligned algorithm; must prove FD survival and competing-writer exclusion later |
| Baseline | Exact frozen 52 non-ledger paths, normal migrations table, approved snapshot | All 52 reviewed: FINDINGS (real-directory insertion); tool/schema-load guard pending, not initialized |
| Source-v3 | All regular approved-root bytes including extensionless PHPUnit, immutable runtime; new digest after any port/tool change | Existing review PASS is not approval of future edits |
| Isolated boot | Fresh runtime env/cache/storage/log paths, array infrastructure, no ordinary .env fallback | Preserve current runner checks; do not run them to bootstrap |
| Batch A selection | Sole ledger migration, exactly two existing foundation Feature files / 22 cases | Unchanged; later exact invocation approval only |

Do not use existing scripts/qa/provision.sh as-is: it creates three schemas and has
historical broad underscore grants/UAT resume keys. New bootstrap design resolves
these mismatches rather than relaxing accepted handoff/grant/resource checks.

## 6. Explicit verification/authorization stages

Each stage stops for results review before the next; approval is never implied by
this plan or a previous stage. No standing wildcard recovery authorization.

| Stage | Review and exact permitted scope | Required new approval / output |
|---|---|---|
| 0. Configuration/tool/source preparation | Port source review PASS/digest measured; resolve baseline findings and review tools/image/network | External digest/runtime attestation and any corrective source approvals still required, no containers/DB |
| 1. New private secrets | Only new exclusive private files, independent CSPRNG credentials, pending provenance, no historical reads | Separate secret-generation/private-file authorization; operator-owned verifier or explicit agent policy scope |
| 2a. Creation | After exact name/volume/network/port/route collision checks and verified image digest, create only approved new network/volume/container with fixed settings and root-secret mount | Explicit resource-creation approval; record full ID and immutable config; no start inferred |
| 2b. Startup | Start only the freshly created full ID once after config/resource comparison | Separate startup approval; engine initialization writes acknowledged, no auto restart/DB probing |
| 3. Schema/accounts | One local bootstrap-admin connection against exact new ID; create only specified schema and two restricted accounts/grants | Separate database-changing bootstrap approval, secret handling and exact reviewed SQL/tool digest |
| 4. Baseline | Only frozen 52 non-ledger migrations and normal migration repository under shared lock, no seed/reset | Separate baseline-migration approval including legacy backfill effects/tool/source manifest; retain partial DDL |
| 5a. Handoff | Publish only new exact-shape handoff after identity known; safe metadata/provenance/private hash/shape attestation | Explicit new handoff-publication/private verification approval; independent expected tuple not inferred from tests |
| 5b. Read-only evidence | Reviewed standalone collector on new endpoint, SELECT-only witness account, READ ONLY consistent snapshot; selected identity/grant/mode/schema/count/history/ledger/CHECK metadata | Separate exact connection/SQL/lock/evidence approval, no app/runner/preflight boot; adapt query literals explicitly from old evidence plan and independently review |
| 6. Batch A | Fresh locked identity/grants/config/digest/baseline/expiry checks, sole ledger migration then fixed two-file tests | Separate short-lived one-target apply-and-test approval; never run to repair/setup baseline |
| 7. Acceptance | Compare DDL/migration/fixture deltas; test actual commits/savepoints/rollback, JSON/CHECK/uniqueness, persisted policy and down refusal; record exclusions and residue | Review private evidence and approve result, not implied by exit code; Batch B/C/runtime append-only still separate |

Stage 5b identity evidence must also verify the runner account's grant semantics.
The witness's SHOW GRANTS describes only itself; do not infer runner privileges from
that. Obtain a separately approved runner-account **read-only** identity/grant-only
connection or a reviewed bootstrap-admin attestation of its effective grants. No
read-only collector gains root access or authority to change grants. Bound counts/
metadata queries to <=200 validated base tables and short deadlines; no row dumps,
user password hashes, SELECT *, routines or filesystem/log reads.

Operator record for each stage: exact resource IDs/endpoint/schema/account/source/
collector/bootstrap/migration manifests, approved expected CURRENT_USER/UUID/version,
provenance/handoff/source/migration/baseline digests, approval ID/operator/UTC window,
no-competing-writer confirmation and explicit permitted effects. Some fields cannot
exist until creation; keep `<PENDING_INDEPENDENT_VERIFICATION>` rather than inventing
them. Only stage-appropriate fields are required; Batch A consent flags never authorize
provisioning. Approval exports stay private, outside the handoff and Git.

For eventual Batch A, the independent export names remain exactly:

```text
UIM_QA_EXPECTED_CONTAINER_ID UIM_QA_EXPECTED_IMAGE UIM_QA_EXPECTED_VOLUME
UIM_QA_EXPECTED_CURRENT_USER UIM_QA_EXPECTED_PORT UIM_QA_EXPECTED_SERVER_UUID
UIM_QA_EXPECTED_MYSQL_VERSION UIM_QA_EXPECTED_PHPUNIT_DB
UIM_QA_EXPECTED_PHPUNIT_USERNAME UIM_QA_APPROVED_HANDOFF_SHA256
UIM_QA_APPROVED_BASELINE_SHA256 UIM_QA_APPROVED_MIGRATION_SHA256
UIM_QA_APPROVED_SOURCE_SHA256 UIM_QA_APPROVAL_ID UIM_QA_APPROVAL_EXPIRES_AT
UIM_QA_BASELINE_SYNTHETIC_ONLY UIM_QA_NO_COMPETING_WRITERS UIM_QA_SECRET_DIR
```

Only the separately approved final invocation may add
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1, UIM_QA_ALLOW_TESTS=1 and (for apply only)
UIM_QA_ALLOW_MIGRATIONS=1. Do not set them during provisioning or collection. Every
expected field refers to the **new** instance, not the superseded historical record.

## 7. Recovery, evidence and retention

- On any collision, missing independent input, bad network binding, wrong identity,
  unexpected grants/roles/schema objects, partial handoff or metadata mismatch: stop.
  Do not substitute historical QA/3314, expand grants, retry credentials or weaken guards.
- MySQL DDL/initialization are not transactionally undone. Preserve exact new resources,
  partial schemas/markers and private evidence after failure. No automatic recreate,
  DROP, migration rollback/down, container stop/removal, secret rotation or volume
  deletion. Any new-environment disposal/recovery needs exact separate authorization;
  historical resources are never cleanup targets. Ledger down always refuses disposal.
- Store bounded redacted evidence outside repo in owned 700/600 directories/files.
  Record safe identifiers, counts/stages/match booleans and approval references only
  in committed reports. No passwords/hashes/raw exceptions/credential env/private
  locations, SQL secret bindings, database dumps or historical data imports.
- Read-only evidence is not database acceptance. A successful 22-case run is not Batch
  B/C enforcement, deployment append-only grants, or final Phase 8 sign-off. Retain
  synthetic users/audit evidence and ID gaps; repeat runs require fresh approvals.

Preparation touched documentation only. No service start/stop/create/update, MySQL
connection/bootstrap/migration/seed/test, live credential generation/private handoff,
historical/3314 access, runner/preflight, code/config change, commit/push or deployment.
**Stop here: resolve the reviewed baseline findings and obtain independent digest/
runtime attestation and concrete tool/configuration approvals before provisioning.**
