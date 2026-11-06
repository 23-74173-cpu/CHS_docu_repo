# Phase 8.9 — independent port review, integrity measurement and provisioning manifest

## 6 November 2026 — confirmed launcher defects remediated (source only)

This focused correction supersedes the SQL-mode/observation/token descriptions below
where they differ. It does not reopen synthetic-contact or Batch B/C/D implementation,
authorize provisioning, or supply an approval issuer. **`apply-baseline` still refuses
unconditionally before files, locks, credentials or PDO. Independent re-review is next;
no live execution readiness or acceptance is claimed.**

### 1. One effective SQL-mode contract

The isolated baseline configuration now requires Laravel **`strict=true`**, no `modes`
key at all (even null/empty/same-mode overrides refuse), `charset=utf8mb4`,
`collation=utf8mb4_unicode_ci`, and `timezone=+00:00`. `strict=false`, absent/non-boolean
strict, alternative time-zone/charset/collation and a conflicting version override
refuse without connecting. Production database configuration is unchanged.

The installed `MySqlConnector::getSqlMode()` selects exactly these modes for MySQL
8.0.45; Python, PHP and the proposed new-server command use the same set:

```text
ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION
```

Order is immaterial; missing, extra, duplicate or noncanonical modes refuse. The
separately authorized initialization path must check **effective `@@SESSION.sql_mode`
and `@@SESSION.time_zone` on the owning Laravel write connection after connector setup,
before any repository/migration write**. `FreshQaBaseline::assertSession()` implements
that check; configuration or a pre-Laravel/global observation is not its substitute.
No connection was made here. Pure tests call the installed connector's mode-selection
method with mock PDO only; they do not execute connector SQL.

The existing 52-file source review identifies the migration effects, not server
compatibility with these modes. **Runtime acceptance remains required** for every
unchanged baseline migration under this exact effective session set on MySQL 8.0.45,
including DDL/defaults, generated columns, self-FKs/index ordering and synthetic
inserts. Do not weaken modes, edit applied migrations or claim compatibility from
source inspection. Retain partial DDL on failure; no automatic retry/down/cleanup.

### 2. Exact SQL observations and separate isolation evidence

`validate_observations()` now requires the following complete SQL evidence (strict
types after a separately reviewed collector's normalization; missing/extra fields
refuse):

| Fields | Required observation / source |
|---|---|
| `database`, `server_uuid`, `version`, `current_user` | Exact approved schema, independently expected nonzero UUID, **8.0.45**, approved runner@host; `DATABASE()`, `@@server_uuid`, `VERSION()`, `CURRENT_USER()` |
| `current_role`, `partial_revokes` | `NONE`, integer **0**; `CURRENT_ROLE()`, `@@GLOBAL.partial_revokes` |
| `sql_mode` | Exact six-mode effective **`@@SESSION.sql_mode`**, after Laravel setup |
| `event_scheduler`, `local_infile` | **`OFF`**, integer **0**; `@@GLOBAL.event_scheduler`, `@@GLOBAL.local_infile`; `DISABLED` is not accepted as `OFF` |
| `global_time_zone`, `session_time_zone` | Both literal **`+00:00`**; `@@GLOBAL.time_zone`, `@@SESSION.time_zone`; `SYSTEM`, `UTC` or inferred host UTC do not qualify |
| `schema_charset`, `schema_collation` | **`utf8mb4` / `utf8mb4_unicode_ci`** from the exact schema's `information_schema.SCHEMATA` defaults, not server defaults |
| `table_count`, `routine_count`, `trigger_count`, `event_count` | Integer **0**, schema-scoped TABLES (including views), ROUTINES, TRIGGERS, EVENTS |
| `other_application_schema_count` | Integer **0**; independent full visibility must be established, not inferred from a restricted account's visible schemas |
| `grants` | Existing exact USAGE + literal escaped-schema privilege set, no roles/global privileges/grant option; actual partial_revokes semantics retained |

SQL observations **cannot establish container or network isolation**. A separate
`isolation` envelope is mandatory even for the data-only comparison. The intent now
binds independently approved full `container_id`, `image_id` (`sha256:` form),
`network_id`, fixed dedicated network name, and `isolation_attestation_reference`.
The envelope must match that reference, container name/full ID, `mysql:8.0.45` tag,
immutable image ID, volume, network name/full ID, server UUID and exact issued/expiry
window. It requires `running=true`, `network_internal=true`, sole `network_members`
containing that container ID and sole `container_networks` containing that network ID.
`published_ports` must be exactly `3306/tcp -> [{HostIp: 127.0.0.1, HostPort: "3315"}]`
and `33060/tcp -> null`; missing, extra, duplicate or broader bindings refuse.

**External authorization boundary:** a future independently reviewed verifier must
authenticate the attestation's issuer/provenance and bind the entire approved intent
before private credential access/connection, then enforce fresh SQL observations
under the held exclusive shared lock before writes. An envelope/reference is supplied
data, not a signature, proof of collection or permission. Its producer must separately
verify Docker/network/host metadata, official image/platform bytes, sole attachment,
routes/NAT/host source, mounts/resources, port publication and no competing writers.
`validate_isolation()` only compares supplied metadata; it does not implement that
verifier or prove unreachable production networks. No Docker/SQL observations were
collected, and synthetic fixtures are explicitly not runtime evidence.

### 3. Baseline defense in depth and token limitations

`initialize()` now calls an **in-library empty-schema assertion before repository
creation or migration writes**, independently of whether a `migrations` table exists.
It checks tables/views, routines, triggers and events through the owning write
connection; nonzero, missing/unreadable counts or query failures stop initialization.
Metadata visibility still requires independent acceptance; empty-looking restricted
metadata is not isolation proof. Keep the external exclusive lock/no-competing-writer
controls. Exact manifest/hash/selection, no-schema-loading and repository checks remain.

The final token's private constructor/no public issuer is an API convention only.
**PHP constructor visibility and reflection resistance are not security boundaries**:
reflection can create the token. Tests demonstrate that fact without DB access and
verify that forged-token initialization still refuses invalid wiring. Actual execution
controls are independently verified source/runtime integrity, target isolation and
external authorization, not possession of this object. No issuer/bypass was invented.

### Focused verification and remaining gates

Regression tests cover the three defects, exact connector-mode parity, missing/extra/
conflicting SQL and isolation fields, unchanged grant/loopback rules, pre-write guard
ordering and unconditional launcher refusal. Exact files changed in this correction:
`scripts/qa/fresh-qa-baseline.php`, `scripts/qa/fresh-qa-launcher.py`,
`tests/Unit/FreshQaBaselineSourceTest.php`, `tests/Unit/fresh_qa_launcher_test.py`,
`tests/browser/security-audit-qa-source.test.mjs`, this record,
`docs/phase8-b4-fresh-qa-environment-plan.md`, `docs/agents/qa-and-commands.md`.

Executed source-only verification (6 November 2026):

- `php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Unit/FreshQaBaselineSourceTest.php` — **33 tests / 356 assertions PASS**, no application boot or real PDO.
- `python3 -I -B tests/Unit/fresh_qa_launcher_test.py` — **14 offline tests PASS**; the expected live-mode refusal is exercised with process/file/lock traps.
- `node --test tests/browser/security-audit-qa-source.test.mjs tests/browser/security-audit-source.test.mjs tests/browser/batch-d-preparation-source.test.mjs` — **109 source/synthetic checks PASS**; no Feature execution or browser/server startup.
- PHP syntax and scoped Pint/Pint `--test` — **PASS** on the two changed PHP files.
- Python AST parsing — **PASS** on launcher and offline test; no bytecode written.
- `git diff --check`, plus explicit no-index whitespace checks for untracked task files — **PASS**.

Regressions first exposed the missing pre-write helpers/ordering, accepted non-strict
wiring and mismatched proposed server modes, then passed with the fixes. Wiring
negative assertions now sit outside the expected-exception catch so PHPUnit assertion
failures cannot be mistaken for refusals. **No remaining confirmed source defect in
these three findings; ready for independent re-review, not execution.** No new review
cycle was started.

Remaining external prerequisites: independent remediation re-review; renewed full
source-v3/bootstrap/launcher measurements and trusted immutable runtime attestation;
authenticated external authorization/isolation-verifier integration; reviewed
minimal bootstrap/collector/private-input tooling; actual image/network/target/grants/
metadata-visibility/lock evidence; staged owner approvals and exact-mode migration
runtime acceptance. Historical digests are superseded, not new approvals. Batch D is
unarmed and the fixed Batch A selection is unchanged. No MySQL, container, migration,
seed, credentials, guarded Feature, deployment or Git publication operation occurred.

## 6 November 2026 — scoped baseline remediation (source only)

**B1/B2/B3 source components IMPLEMENTED; independent review/integration PENDING. Fresh
QA provisioning is NOT ready for execution authorization.** This update supersedes
the earlier assertion that no synthetic-provider or direct-Migrator source exists,
not the outstanding target/runtime/provisioning gates or historical evidence below.

### B3: narrow launcher — source-check only, no execution issuer

`scripts/qa/fresh-qa-launch.sh` (bash `-p`, fixed two-mode allowlist) invokes
`scripts/qa/fresh-qa-launcher.py`. `source-check` validates the environment, the
bootstrap hash, the launcher trio hash and then runs `scripts/qa/fresh-qa-source-check.php`
under the existing no-ini `-n` module profile. The child calls the sealed
`SecurityAuditRuntime` startup/source gates, `FreshQaBaseline::review()` and a second
source verification; it does not boot the app, read credentials, open PDO or create a
lock.

`apply-baseline` calls `require_external_authorization()` **before** source reads, locks,
private inputs or PDO. That function always refuses in this revision because no external
approval verifier/issuer is registered. Valid-looking claims, environment flags,
self-computed digests and the shared flock cannot mint authority. The launcher therefore
has no live database path, and no provisioning/migration/seed execution is authorized.

Intent/observation validation helpers exist only for future integration: exact fixed
host/port/schema/user/container/volume/version and 52-file manifest digest; short-lived
issued/expiry claims; exact server UUID, account host, version, `CURRENT_USER`,
`CURRENT_ROLE=NONE`, `partial_revokes=0`, strict SQL mode, empty schema, no other
application schema and the exact two-grant shape with escaped schema name. Observations
are supplied evidence, not trusted collection. Locking uses the existing
`mysql\nhost\nport\ndatabase` identity under a private `0700` directory with
`O_NOFOLLOW`, non-blocking exclusive flock and no unlink of the shared inode.

**Still required before any live run:** an independently reviewed external approval
issuer/verifier and trusted launcher/runtime attestation; live target UUID/grant/mode
collection; fresh source-v3 digest approval; 52-migration baseline safety review;
provisioning/credentials/network/lock/transaction acceptance; exact owner authorization.
Offline launcher tests are not runtime acceptance.

Launcher task files: `scripts/qa/fresh-qa-launch.sh`,
`scripts/qa/fresh-qa-launcher.py`, `scripts/qa/fresh-qa-source-check.php`,
`tests/Unit/fresh_qa_launcher_test.py`. Existing
`scripts/qa/fresh-qa-baseline.php`, its manifest, `security-audit-bootstrap.php`,
`security-audit-console.php`, `test-security-audit.sh` and `security-audit-php.sh`
were not modified by that integration; the later confirmed-defect correction above
modifies the baseline library without enabling execution.

### B1: unchanged migration, scoped synthetic data source

The exact call is at
`database/migrations/2026_10_11_035823_create_council_contacts_table.php:23`
(the earlier :30 reference below was inaccurate). It creates the table/unique key,
then calls ContactDirectory::sync(); sync obtains rows from authoritative(). These
are initial **operational** contact records used for contact recipients, not schema
dependencies or merely demo content. QA needs valid recipients, not real identities.

All 53 migration files, including the 52-file baseline and excluded ledger, remain
byte-identical to the before-task snapshot. The original authoritative literal and
complete sync/upsert/cache-invalidation method are unchanged (digest regressions pin
both without exposing their contents). Only a guarded data-source branch was added
before the authoritative literal; production/staging retain the same records and
initialization path. No applied migration was edited/skipped, fake marker inserted,
or real rows inserted then deleted. No contact details were copied into evidence or
fixtures.

`app/Support/IsolatedQaContactProvider.php` provides four deterministic records:
Council fallback key plus synthetic keys for the three operational committees.
Names/notes explicitly identify synthetic QA; addresses use reserved example.invalid.
Unique keys, assignment JSON, verified/contactable status and timestamps preserve
the existing upsert/recipient shape. Existing table/recipient relationships and
constraints are unchanged; live FK/recipient acceptance is still unverified.

The source is selected by a process-local scope, not environment/config/provider
binding. Scope requires CLI, the **exact bare Illuminate Container** (no Application
subclasses), the same global container, testing environment, array cache and demo-off
config. Even a real Application type labelled testing cannot activate it. Context is
rechecked on every read; nested scopes and container changes refuse. finally clears
the active owner, while a process-lifetime isolated marker prevents subsequent real
directory fallback even after exceptions or replacement with an Application. A bare
isolated container without a scope also refuses instead of reading real records.
Do not reuse an isolated bootstrap process for production application work.

### B2: fixed manifest, no schema-loading command

`scripts/qa/fresh-qa-baseline.php` is a **definitions-only library**, not a launcher.
Its initialization source is the exact ordered 52-path/content-hash JSON manifest,
pinned to the existing baseline-manifest digest. It rejects changed/missing/extra/
symlinked migration paths, directory selections and already-included migration files.
There is no user path/schema-path/seed/reset option. Ledger is excluded by exact name,
never passed to the Migrator; source-v3 must independently protect the entire tree.

The installed framework's MigrateCommand can load schema state before --path applies.
This component instead constructs the native **direct Migrator** without an event
dispatcher and uses the normal migration repository plus every manifest path. Before
repository creation and again before run(), source/selection checks repeat. Expansion
must exactly match the manifest; returned migration list and recorded names must
exactly match afterwards. Non-empty global skip/cache/connection-hook state refuses.

Before any database-writing code, review rejects a schema directory symlink, any
non-directory schema path or **any entry** in database/schema (not just known dump
suffixes), without reading dump contents. Loaded migration-console commands,
SchemaState implementations and SchemaLoaded entry points also refuse. Thus safety
does not depend on --schema-path or another version-sensitive CLI option. There is
no command/schema-import call in the initialization path. The immutable-source/runtime
trust assumption remains necessary; these metadata checks are not a defense against
arbitrary malicious PHP or concurrent filesystem substitution.

Minimal wiring must align DB facade, Eloquent resolver and bare container with one
DatabaseManager and array-only cache; no Eloquent event dispatcher, existing opened
connections, alternate connection, URL/socket/read-write/PDO-option override. Fixed
source target is the proposed new 127.0.0.1:3315 schema/account only. These source
checks do **not** replace live identity/grant/empty-schema/lock/approval verification.

### No live activation path supplied

initialize() requires FreshQaBaselineAuthorization. Its constructor is private, it is
final and has no public factory/issuer; visibility is not a security boundary. No live launcher/CLI dispatch or permit issuance
exists in this revision. This is deliberate source-only staging, not an independent
authorization system or permission to instantiate a token through reflection or
serialization. Before any integration is made runnable, independently review a
trusted launcher that attests startup/full source-v3/exact target/empty schema/grants,
owns the shared exclusive nonblocking lock and enforces separate short-lived operator
approval. It must build only the reviewed minimal container/facades/services, never
bootstrap the application, read .env or load production providers/listeners.

### Source-only regression evidence

- Initial new selection: 13 failures for the missing provider, before implementation.
- Additional regressions reproduced real-fallback-after-scope and global migration
  skip-list acceptance; both now reject. Foreign wiring test first failed before its
  guard existed.
- **90 pure PHPUnit tests / 533 assertions PASS**, comprising 27 new baseline/provider
  cases / 217 assertions plus 63 existing audit/disposable cases / 316 assertions.
  Vendor autoload only, --no-configuration, no application boot or database connection.
- **101 existing Node source/synthetic checks PASS**; existing runner guards unchanged.
- Scoped Pint and PHP syntax checks apply only to the four task PHP files; baseline
  JSON, 53 unchanged migrations, unchanged production method hashes and local links
  checked. No full suite, browser, application build or guarded runner/preflight run.

Tests cover synthetic determinism and actual sync against an in-memory upsert sink;
recipient key/JSON/status shape; production literal/upsert preservation; actual
Application-type exclusion without application boot; missing/nested/exception/switch/
production/cache/demo scopes; actual native Migrator path expansion with no repository
or connection calls; changed/missing/extra/symlink sources; dumps/symlink schema paths;
loaded schema command/state; global skips; foreign wiring and target overrides; no
public authorization issuer. No migration PHP was required or executed by the tests.

### Current gates and integrity status

The source-v3 digest recorded below is **HISTORICAL / SUPERSEDED by these source/test
changes**, not approval of this revision. The unchanged 52-migration manifest digest
still identifies the same migration bytes, **not** their changed provider dependency.
New full source-v3 measurement and external reviewer/runtime attestation are required.
No newly measured or historical digest has been exported as execution approval.

Remaining: independent remediation review; reviewed minimal bootstrap/authorization
launcher, secret/bootstrap/collector tools; new source-v3 measurement/attestation;
official image/platform/network-host evidence; staged private-input/resource/start/
account/baseline/handoff/read-only approvals; then separately gated Batch A authority.
P4 in the historical command manifest below remains a mandatory STOP: direct-Migrator
source now exists, but there is still no approved executable baseline-driver command.
No containers, MySQL connections, credentials, migrations, seeds/resets, data changes,
guarded runner, commits, pushes or deployments occurred.

## Previous — 5 November review and conditional command manifest

5 November 2026. **Non-secret preparation evidence. No provisioning/DB authority.**
This record is authorized for documentation of measurements, not an independently
signed approval of a digest generated by the agent. Historical QA/3314 were not accessed.

## 1. Decisions

| Requested result | Verdict |
|---|---|
| Port amendment independent source review | **PASS** for the exact finite-list addition |
| Source-v3 digest | **GENERATED**, independently recomputed by two implementations |
| Independent source approval | **PENDING** external reviewer/operator attestation of exact bytes/digest/runtime |
| Fresh QA configuration | **FINDINGS**: image/platform/network/source-host facts unresolved; baseline conflict below |
| 52-file baseline review | **FINDINGS**: unconditional real-directory insertion conflicts with synthetic-only provenance |
| Provisioning command manifest | **BLOCKED for execution**; ordered commands below are conditional and baseline STOP is mandatory |

No implementation, tests or applied migrations were edited. Source-only tests pass
101 Node checks and 63 pure PHPUnit cases / 316 assertions. They do not validate a
live database or approve baseline data provenance.

## 2. Exact amendment and integrity evidence

Compared current files with the preserved pre-amendment source snapshot, not just
the implementation summary. `scripts/qa/security-audit-console.php:112` adds `|3315`
to its anchored finite regex. `tests/TestCase.php:32` adds the string '3315' to its
finite array. All original entries remain. There are exactly two source-line changes;
no added branch, default retargeting or wildcard/range.

Adjacent helper/TestCase source retains loopback-only MySQL, independently expected
port/schema/account/UUID/version, disposable marker/browser exclusions, no URL/socket
overrides, protected data-only handoff/digest, startup/source-v3 checks, inherited
exclusive shared lock, strict grant semantics and sole migration/two-file selection.
The launcher/bootstrap/preflight/phpunit.xml need no port amendment and remain unchanged.
The six new port regressions test the actual regex/reflected constant and synthetic
container identity/publication cases; endpoint/handoff control flow is source-guarded,
not established by executing a guarded context or reading a real handoff.

### Measured source-v3 record (NOT an approval export)

```text
contract: uim-qa-source-v3
source_sha256: 1abb16cbc8996c6f23fdd96e7a327eed6b27e35756d674a34dc97ba859781b70
inventory_files: 10898
required_files: 28
python_independent_inventory_and_digest_match: true
approval_status: PENDING
external_reviewer_identity: <INDEPENDENT_REVIEWER_OR_OPERATOR>
external_attestation_reference: <SIGNED_OR_RECORDED_ATTESTATION>
runtime_attestation: <TRUSTED_BINARY_MODULE_OS_AND_IMMUTABLE_SOURCE_REFERENCE>
```

| Required executable/source | Measured content SHA-256 |
|---|---|
| vendor/phpunit/phpunit/phpunit | `176d03fecbf202bcdbe1829ae64858446e39539ef77d8dbb0bbe2a78b35b6efc` |
| vendor/bin/phpunit | `1fb9d47c7f192da01d06d1574b85a7e1c02b959cc03a969df1a8c0422abfc574` |
| scripts/qa/security-audit-console.php | `d684ef92ba935cb1dc251af332677a36a3726b4c44fdc0336de6858ff244e343` |
| tests/TestCase.php | `0cb622ba63b40c8ef5a490663cc6c3b4cde21e92bc12390822bbe2d09c8e3766` |
| scripts/qa/security-audit-bootstrap.php | `b76a55773791e516e21c389b067a0acbfc02a2174d00fb87177dadc7de3d4fcd` |

Measurement procedure actually used: an absolute /usr/bin/php -n include-only process
with a clean PATH/LANG environment and the fixed five system-module/startup profile
validated assertStartup(), then included **definitions only** from the bootstrap,
enumerated sourceManifest and computed manifestFingerprint. No CLI dispatch, Composer,
Laravel, handoff, runner/preflight, lock, Docker or PDO path ran. Independent Python
enumeration/hashlib agreed on every relative path/content hash and on SHA-256 over
`uim-qa-source-v3\n` then bytewise sorted path, NUL, hex content digest, newline.

The full regular-file inventory covers the extensionless entry/proxy and all 28
required dependencies. Missing/symlink/special/private-input paths still refuse.
No environmental approval variable was populated with the measured digest. The
operator/reviewer must independently reproduce it from the approved immutable tree,
compare reviewed bytes including vendor/runtime evidence, and attest it **before**
assigning UIM_QA_APPROVED_SOURCE_SHA256 privately. Agent's PHP/Python agreement is
cross-implementation measurement evidence, not separation of human approval duties.
Any source/dependency/cache drift invalidates this record; future bootstrap/collector
code under hashed roots also requires a new measurement and independent review.

## 3. Complete non-ledger migration source review

All 52 files (2,306 bundled source lines, up/down and helper methods) were read in
order; direct dependencies ContactDirectory, SiteContent/CouncilContact and relevant
UimContent methods/config were inspected. No migration was required/executed. The
unchanged preparation manifest hash remains:
`2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4`, using the
`uim-b4a-baseline-manifest-v1\n` path/NUL/content-digest/newline contract. Ledger excluded.

### B1 — blocking synthetic-only conflict

`2026_10_11_035823_create_council_contacts_table.php:30` calls
`ContactDirectory::sync()` unconditionally after table creation. The service :18–46
contains authoritative real directory identities/contact addresses; :49–67 upserts
them even into an otherwise empty schema. No source PII is copied into this report.
It also calls Cache::forget through :192–199. Thus “fresh”, “no seed flag” and “no
historical data import” **do not establish synthetic-only contents**. Setting
UIM_QA_BASELINE_SYNTHETIC_ONLY=1 cannot make that true.

Required separate disposition: authorize a narrowly reviewed synthetic data provider/
QA bootstrap design that keeps normal migration execution/bookkeeping while preventing
real-directory insertion and preserves production behavior, followed by tests/new
source review/digest. No such implementation was authorized or made here. Do not edit
an applied migration, skip this migration, fake its marker, delete real rows afterwards,
disable tests, or accept a non-synthetic baseline by assertion. The current unmodified
52-path baseline is **not ready to execute** under synthetic-only acceptance.

### B2 — baseline driver must suppress automatic schema-dump loading

Installed Laravel MigrateCommand :140–155 calls loadSchemaState() for an empty
migration repository before processing explicit paths. :293–325 can delete/reload
the repository and dispatch SchemaLoaded. Therefore --path alone is not an import/
seed boundary. Default database/schema/mysql-schema.sql and mysql-schema.dump are
currently absent by existence-only checks; neither was read.

The future driver must pin `--schema-path=<FRESH_PRIVATE_RUNTIME>/absent-schema.sql`,
prove that path absent/non-symlink immediately before use and forbid generation there;
or use an independently reviewed direct Migrator/repository implementation with no
schema-load path. No ordinary project Artisan/.env, automatic schema import or seed
listeners. This is a required tool/design correction, not a claim of a live exploit.

### Remaining effects and fresh-schema suitability

- Create/alter tables and FK/index changes occur across the inventory. Up paths drop/
  replace foreign keys and uniqueness indexes at 000011, 000832 and 001000; these are
  intentional forward schema changes, not permission for general rollback/disposal.
- 000900 has a conditional DROP COLUMN/temporary-table conversion/backfill path for
  old generated root-owner state. With reviewed current 000832 on a genuinely fresh
  schema, root_owner_key is plain, so 000900 should take its inspected no-op branch;
  generated/marker state instead must stop for reconciliation, never run a repair.
- Document/assignment/share/CMS backfill updates operate on existing rows. Fresh
  users/documents/requests/CMS tables should be empty, so most loops do no work;
  this is a post-baseline expectation to verify, not permission for populated targets.
- 010000 inserts committee/shared roots using config. Pin UIM_ALLOW_DEMO_COMMITTEES=false
  in the baseline driver and verify three operational plus Council Shared roots;
  do not create demo roots or call a seeder/FolderProvisioner. Timestamps are fresh UTC.
- ContactDirectory::syncCmsRoles mutates CMS rows and invalidates caches; subsequent
  identity/normalization helpers may invoke model saves. Pin array cache/no shared
  infrastructure in the isolated driver. No HTTP/mail/queue/storage-delete call was
  found in the executed migration/helper paths; unrelated UimContent storage-delete
  methods are not called by these migrations. Source-only inspection is not a proof
  of arbitrary framework/provider listeners; exact driver boot must be reviewed.
- Historical down() methods contain data deletion, DROP TABLE/COLUMN and forward-only
  refusals. None are in the authorized future up-only baseline; do not use down as
  recovery. The security ledger's refusing down remains unchanged and excluded here.
- MySQL 8.0.45 parsing, generated-column/self-FK interactions, default InnoDB behavior
  and actual FK/index ordering are not server-tested here. Syntax review is not live
  migration compatibility. No migration is claimed applied or accepted.

### Ordered file manifest and per-file assessment

Paths below are relative to database/migrations/. DDL = fresh-table create/alter;
backfill = database mutation requiring explicit approval even when zero rows expected.

| # | File | Inspected forward effect / qualification |
|---|---|---|
| 01 | 0001_01_01_000000_create_users_table.php | DDL: users/reset tokens/sessions |
| 02 | 0001_01_01_000001_create_cache_table.php | DDL: cache/locks; not selected as runtime cache |
| 03 | 0001_01_01_000002_create_jobs_table.php | DDL: job tables; no worker/job execution |
| 04 | 2026_10_10_000001_add_role_fields_to_users_table.php | DDL: role/committee/profile columns |
| 05 | 2026_10_10_000002_create_site_contents_table.php | DDL: CMS table, no seed |
| 06 | 2026_10_10_000003_create_documents_table.php | DDL: documents/FKs |
| 07 | 2026_10_10_000004_create_document_shares_table.php | DDL: shares/uniqueness |
| 08 | 2026_10_10_000005_create_document_activities_table.php | DDL: activities |
| 09 | 2026_10_10_000006_add_google_fields_to_users_table.php | DDL: OAuth columns/password nullable, no OAuth call |
| 10 | 2026_10_10_000007_create_document_requests_table.php | DDL: requests |
| 11 | 2026_10_10_000008_add_expiry_and_source_to_document_shares_table.php | DDL: expiry/source/request FK |
| 12 | 2026_10_10_000009_create_notifications_table.php | DDL only, no notifications sent |
| 13 | 2026_10_10_000010_add_restricted_to_documents_table.php | DDL: restricted flag |
| 14 | 2026_10_10_000011_make_activity_document_nullable.php | Replace FK/nullability |
| 15 | 2026_10_10_000012_add_active_session_id_to_users_table.php | DDL: session pointer/index |
| 16 | 2026_10_10_000013_add_peak_query_indexes.php | DDL: five indexes |
| 17 | 2026_10_11_035823_create_council_contacts_table.php | **B1 blocker**: real-directory upsert/cache invalidation |
| 18 | 2026_10_11_040934_synchronize_council_contact_roles.php | CMS transaction/backfill/cache invalidation; empty CMS expected |
| 19 | 2026_10_11_050444_backfill_uim_identity_keys.php | Model-save identity backfill; empty CMS expected |
| 20 | 2026_10_11_051133_create_committee_requests_table.php | DDL: committee requests |
| 21 | 2026_10_11_051153_create_committee_request_activities_table.php | DDL: request activity |
| 22 | 2026_10_11_054847_create_user_committee_assignments_table.php | DDL + known-committee user assignment backfill |
| 23 | 2026_10_11_123037_merge_directory_committees_into_uim_content.php | Pure provisional metadata construction + existing CMS save |
| 24 | 2026_10_11_124459_normalize_uim_committee_metadata.php | Existing CMS normalization/save |
| 25 | 2026_10_11_142136_add_workflow_fields_to_committee_requests_table.php | DDL: workflow columns/FKs/indexes |
| 26 | 2026_10_11_230450_add_administrative_scope_to_users_table.php | DDL: admin scope |
| 27 | 2026_10_11_232220_add_recipient_user_to_document_shares_table.php | DDL: recipient restriction/nullable committee |
| 28 | 2026_10_12_170333_add_requested_item_to_document_requests_table.php | DDL: requested item |
| 29 | 2026_10_12_180044_add_phase3b_workflow_fields_to_committee_requests_table.php | DDL + pending-request stage backfill |
| 30 | 2026_10_12_180045_create_committee_workflow_authorities_table.php | DDL: authorities |
| 31 | 2026_10_12_180213_create_committee_workflow_authority_events_table.php | DDL: authority history |
| 32 | 2026_10_14_072426_create_document_status_histories_table.php | DDL: document history |
| 33 | 2026_10_14_072427_add_workflow_status_to_documents_table.php | DDL + status update/history inserts; empty docs expected |
| 34 | 2026_10_15_103641_create_guest_request_tables.php | DDL: seven guest/roster/grant tables, no external requests |
| 35 | 2026_10_16_031440_add_import_columns_to_committee_requests_table.php | DDL only, no import |
| 36 | 2026_10_16_031441_create_committee_import_receipts_table.php | DDL: import receipts |
| 37 | 2026_10_16_102724_add_tracking_fields_to_guest_requests_table.php | DDL: tracking |
| 38 | 2026_10_17_011008_add_fulfillment_fields_to_document_requests_table.php | DDL: fulfillment, down refuses |
| 39 | 2026_10_17_011311_add_prepared_document_to_document_requests_table.php | DDL: fulfillment FK, down refuses |
| 40 | 2026_10_17_011603_add_guest_fulfillment_fields.php | DDL: acknowledgement/expiry, down refuses |
| 41 | 2026_10_17_012000_add_optional_request_fulfillment_links.php | DDL: request links, down refuses |
| 42 | 2026_10_24_000000_add_expires_at_to_user_committee_assignments_table.php | DDL: assignment expiry |
| 43 | 2026_10_24_010000_create_folders_table.php | DDL + config-driven roots, demo explicitly disabled |
| 44 | 2026_10_24_010100_add_folder_id_to_documents_table.php | DDL + organizational-pointer backfill |
| 45 | 2026_10_24_075535_create_document_versions_table.php | DDL + DB metadata version backfill; no binary storage access |
| 46 | 2026_10_24_075536_add_document_version_links_to_shares_and_guest_grants.php | DDL + share/grant version-pointer backfill |
| 47 | 2026_10_24_075537_add_archive_fields_to_documents_table.php | DDL: archive attribution |
| 48 | 2026_10_24_081702_allow_document_activity_export_rows_without_document.php | DDL: nullable activity document; data deletion only in down |
| 49 | 2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php | Replace parent FK/uniqueness, root_owner_key=0 update, placement DDL |
| 50 | 2026_10_30_000900_normalize_root_owner_key_column.php | No-op for current fresh plain column; generated-column conversion is conditional/destructive |
| 51 | 2026_10_30_001000_enforce_folder_sibling_uniqueness.php | Virtual SHA-256 key/new unique index replaces prior index |
| 52 | 2026_10_31_000001_create_user_pinned_folders_table.php | DDL: pinned-folder table |

## 4. Ordered proposed command manifest — NOT EXECUTED

The following is the most specific safe manifest possible before independent image,
network/private-path facts and bootstrap tooling exist. Angle-bracket placeholders
are **non-runnable gates**, never approval to guess. Baseline is blocked by B1/B2.
Commands are for later operator approval; this record grants none of their effects.

### P0 — independent inputs and configuration checks

Operator privately supplies `<APPROVED_PLATFORM>`, `<OFFICIAL_REPODIGEST>`,
`<PLATFORM_IMAGE_ID>`, `<NEW_PRIVATE_DIR>`, approval windows, and reviewed secret/
bootstrap/collector/isolated-baseline tool paths+digests. Verify names absent including
stopped resources, route/subnet conflicts, unused/unreserved 3315 and cgroup support.
Do not inspect/reuse old handoffs, volumes or 3314. Root/runner/witness secrets are
generated only under a separate private-file approval, by the reviewed exclusive
no-follow CSPRNG procedure in the plan; no live generation command was run here.

Selected future read-only commands (each requires its later metadata/registry approval):

```sh
docker container inspect uim-mysql-b4a-fresh-20261105 --format '{{.Id}}'
docker volume inspect uim-mysql-b4a-fresh-20261105-data --format '{{.Name}}'
docker network inspect uim-mysql-b4a-fresh-20261105-net --format '{{.Id}}'
ss -ltn 'sport = :3315'
ip -j route show table all
docker image inspect mysql:8.0.45 --format '{{json .RepoDigests}} {{.Id}}'
```

Name-inspect must establish **not found**, not silently treat permissions/daemon failure
as absence. Also inspect other Docker network allocations/configured host bindings
through a redacted metadata validator to rule out stopped-resource reservations.
Full inspect environments/mount sources remain forbidden. No image digest/platform
was obtained or invented during this task. An approved registry pull, if needed:

```sh
docker pull --platform '<APPROVED_PLATFORM>' 'mysql:8.0.45@<OFFICIAL_REPODIGEST>'
```

The local literal tag must resolve to the independently verified `<PLATFORM_IMAGE_ID>`;
if digest pull did not supply that tag, stop for an explicit reviewed local-tag
operation, never a mutable-tag fallback. Runner expects Config.Image mysql:8.0.45.

### P1 — separately approve new network/volume/container creation

After P0 and private root-secret creation/validation, propose:

```sh
docker network create --driver bridge --internal \
  --subnet 172.30.89.0/28 --gateway 172.30.89.1 \
  uim-mysql-b4a-fresh-20261105-net
docker volume create uim-mysql-b4a-fresh-20261105-data
docker create --name uim-mysql-b4a-fresh-20261105 --pull=never \
  --platform '<APPROVED_PLATFORM>' --restart=no \
  --network uim-mysql-b4a-fresh-20261105-net --ip 172.30.89.2 \
  --publish 127.0.0.1:3315:3306 \
  --memory 768m --memory-swap 768m --cpus 1 --pids-limit 256 \
  --mount type=volume,src=uim-mysql-b4a-fresh-20261105-data,dst=/var/lib/mysql \
  --mount 'type=bind,src=<NEW_PRIVATE_DIR>/mysql-root-password,dst=/run/secrets/mysql_root_password,readonly' \
  --env MYSQL_ROOT_PASSWORD_FILE=/run/secrets/mysql_root_password \
  mysql:8.0.45 \
  --default-time-zone=+00:00 --default-storage-engine=InnoDB \
  --sql-mode=ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION \
  --partial-revokes=OFF --event-scheduler=OFF --local-infile=OFF --mysqlx=OFF
```

No MYSQL_DATABASE/MYSQL_USER/root-host override, extra binds, init scripts, Docker
socket, old data or production/staging settings. Record full IDs into the independently
reviewed operator envelope; container creation must not start it. Reinspect exact
image ID/config tag, network/volume/resources/sole binding via redacted validator.
Names/IDs gained at creation are observations until operator attested.

### P2 — separately approve startup of that new full ID

```sh
docker start '<NEW_FULL_CONTAINER_ID>'
docker inspect --format '{{.Id}} {{.State.Running}} {{.Image}} {{json .NetworkSettings.Ports}}' '<NEW_FULL_CONTAINER_ID>'
ss -ltn 'sport = :3315'
```

Engine initialization writes are explicitly part of startup approval. Do not auto
retry/restart/stop, dump logs containing temporary passwords, or connect to test
readiness. Internal-bridge loopback/NAT behavior and host source remain unverified;
failure requires reviewed topology disposition, not broader publication or wildcard
accounts. No service has been started by this record.

### P3 — separately approve new-instance local-admin identity and schema/accounts

Only a verified new full ID and approved private secret-use scope may enter this
stage. Proposed local socket invocation, with SQL read from an owned mode-600 private
file whose secret-free shape is independently approved:

```sh
docker exec --interactive '<NEW_FULL_CONTAINER_ID>' /bin/sh -ec \
  'set +x; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)"; export MYSQL_PWD; exec mysql --protocol=SOCKET --user=root --batch --raw --skip-column-names' \
  < '<PRIVATE_APPROVED_SQL_INPUT>'
```

This is **future bootstrap-only authority**, not allowed in the current task, collector
or runner. Password exists only inside this new container's local process environment;
no process/environment dump, argv password or raw failure output is permitted. Private
stdout/stderr must be bounded 600 evidence with redacted summaries. A tool that
generates/applies the private SQL is not yet implemented/reviewed: do not claim this
invocation alone is a safe automated bootstrap.

First private SQL input contains only these prechecks; stop for result comparison:

```sql
SELECT VERSION(), @@server_uuid, @@GLOBAL.partial_revokes, @@SESSION.sql_mode;
SELECT COUNT(*) FROM information_schema.SCHEMATA
 WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys');
SELECT COUNT(*) FROM mysql.user
 WHERE User NOT IN ('root','mysql.infoschema','mysql.session','mysql.sys');
```

Require exact expected server/new UUID evidence, partial_revokes=0, strict mode and
both counts zero. No authentication retry or account overwrite. Subsequently approve
a distinct private SQL input with exactly the one CREATE DATABASE, two CREATE USER
and literal escaped schema GRANT statements in plan §4. `<VERIFIED_HOST_SOURCE>` and
fresh secrets must be privately resolved by a reviewed generator, not shell eval,
guesswork or a replacement `%` host. Privileges in that plan are sufficient in design
for the reviewed DDL/temporary-table/CRUD effects; no role/global/grant-option expansion.
Actual grants/identity/visibility still need independent read-only verification.

### P4 — mandatory baseline STOP

**Do not run the 52 migrations yet.** Resolve B1 through separately approved source/
synthetic-provenance design, implement/review the isolated baseline driver with B2
schema-load protection, then regenerate source and migration dependency evidence.
There is no existing approved baseline-driver executable to honestly name here.

The future exact driver invocation must freeze all 52 manifest paths (not a directory
glob), use mysql/new schema, create normal migration repository, suppress schema dump
loading with a proven absent private schema path, set array cache and disable demo
committees, acquire the shared nonblocking uid/endpoint/schema lock, and reject all
ledger paths, seeds/resets/workers/HTTP/.env fallback. Its exact path/options/digest
are `<PENDING_REVIEWED_BASELINE_DRIVER_INVOCATION>`, **not an executable command**.
Do not replace this gate with bare artisan migrate, fake markers or an invented helper.

### P5 — separately approve handoff publication and read-only verification

After safe baseline provisioning and independent identity facts exist, publish the
plan's exact 14-field handoff with exclusive atomic no-clobber private tooling;
operator supplies the selector privately and attests metadata/provenance/digest.
No existing handoff/credential is reused. Neither helper flags nor baseline code
self-authorize the approvals they need.

The exact standalone collector remains `<PENDING_REVIEWED_COLLECTOR_INVOCATION>`.
Rebind the approved read-only SQL plan to the **new** schema/3315/account/IDs via
explicit review; no textual substitution of an approved historical target. Use witness
SELECT-only connection for metadata/counts and separately approved runner-account
read-only identity/grant attestation, under shared-lock/no-competing-writer evidence.
No bootstrap root in the collector. Bound outputs, redact values, no row dumps.

### P6 — later Batch A approval, not part of provisioning manifest

Only after independent baseline/source/handoff/migration approvals and live target/
mode/grant/lock/configuration/rendering evidence, request a new short-lived exact
apply-and-test approval for the single ledger migration and two fixed tests. No
runner/preflight invocation is authorized or included as a setup command here.

## 5. Outstanding operator decisions

1. Attest the measured port-amended source digest from an independently reviewed
   immutable checkout/runtime, with reviewer identity/reference/time; no self-approval.
2. Authorize a narrow B1 synthetic-only implementation/design, plus reviewed isolated
   baseline/secret/bootstrap/collector tools with B2 protection and source regressions.
3. Provide independent official platform/image digest/ID and network/NAT/host-source
   facts; approve exact private-directory/credential-generation procedure, never secrets
   in the repo/chat. Do not use historical/3314 inputs.
4. Approve new resource creation, startup, schema/account provisioning and baseline
   application **separately**, scoped to actual new IDs and exact commands/source.
5. Separately approve handoff/private attestations and read-only collection; approve
   observed baseline provenance/digest independently rather than adopting it blindly.
6. Only subsequently consider Batch A migration/test authority and retention/recovery
   expectations. Partial DDL is retained; no automatic down/DROP/recreate/cleanup.

No database acceptance, image/server compatibility or live readiness is claimed.
**Stop after this evidence and conditional manifest. All live execution remains unapproved.**
