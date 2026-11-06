# Phase 8.9 — existing isolated QA environment recovery and reconciliation

## Superseded path — historical environment must remain untouched

5 November 2026 owner decision selects [fresh QA preparation](phase8-b4-fresh-qa-environment-plan.md).
The discovery below is preserved as historical evidence, not the active recovery
workflow. Do not start/update historical containers, reuse credentials/volumes or
execute the earlier recovery packet. Fresh preparation authorizes no resource or
database operation; 3314 remains excluded. Earlier “no replacement approved” statements
below describe their original task boundary, not a prohibition on this approved plan.

5 November 2026. **Read-only discovery only. No service recovery action or database
operation was performed. Preserve the existing environment; no replacement approved.**

Refreshed after the final source-v3 independent review on the same date. The existing
report was reconciled in place rather than replaced. Fresh selected Docker/volume,
mount-derived handoff metadata, listener, process-name, configuration-file existence,
operator-field presence and lock-path checks agree with the findings below. No secret
contents/private source locations were printed. The retained Phase 2/older-container
observations below are historical from the first discovery, not repeated inspection.

## Decision

### Compatibility/approval follow-up — no repeat discovery

The [conditional read-only evidence plan](phase8-b4-readonly-environment-evidence-plan.md)
now specifies the exact historical container/volume/3313 target, independent-value
placeholders, resource/start opt-ins, fixed SQL/metadata allowlist, redaction and
separate handoff-validation authority. No earlier evidence plan was found at the
requested documentation pattern; this plan is new documentation, not collector code.

Fresh presence-only checks: UIM_QA_SECRET_DIR and approved handoff digest are absent.
**Handoff portion STOPPED**: no metadata walk/private access, mount-location reuse or
secret read. Operator must privately select the existing correct directory and supply
independent provenance/digest; authorize metadata validation and provide an operator-
owned redacted shape/integrity attestation (credential reads are not authorized by
this task/agent guide). Earlier final-component 700/600 metadata remains historical,
not full current verification. Actual missing/incompatible fields remain UNKNOWN.

Current handoff metadata **BLOCKED**, schema compatibility **UNKNOWN**, resource
compatibility **CHANGES REQUIRED**, collector **BLOCKED** pending private facts and
reviewed implementation. Source-v3 PASS is retained without repeat review. The plan
contains an approval packet, not authorization. No general discovery or Docker
inspection was repeated, no 3314 environment accessed, no configuration/code changed.

| Item | Result |
|---|---|
| Existing QA environment | **FOUND**, but stopped and not execution-ready |
| Existing protected handoff | **FOUND by metadata**, not selected/authenticated/content-validated |
| Historical database target | **IDENTIFIED** as a historical candidate; live DB identity **UNVERIFIED** |
| Old/new runner compatibility | **CHANGES REQUIRED**; confirmed container-limit mismatch, possible handoff-format/grant mismatches |
| Source-v3 independent review | **PASS** within the documented source/runtime boundary; final independent review completed |
| Ready for separate read-only DB verification | **NO**: service stopped, selector/identity evidence missing; an exact collector must first be approved |
| Guarded MySQL execution | **STILL NOT AUTHORIZED** |

## Discovery scope and evidence

Read AGENTS.md, the current B4 implementation/independent/architecture reports,
Phase 8 progress, PHASE8_IMPLEMENTATION_RESULTS.md, QA account guidance, non-reset
proposal, QA scripts, PHPUnit config, Laravel database/TestCase configuration and
the production Compose MySQL definition. Graphify returned generic configuration
relationships; direct source is authoritative for the newer runner.

Initial read-only Docker discovery was limited to names matching uim-mysql-*; detailed
metadata was limited to the historical unified target, its documented-version
alternative and retained Phase 2 target. No Config.Env, raw full inspect, logs,
container exec, volume contents, database files or credential contents were read.
No unrelated home/config directory search or shell-history inspection occurred.
The refresh inspected only the two already identified unified/nov2026-v2 containers
and their selected volumes/mount-derived handoff metadata; no broader search occurred.

### Historical target recovered in Docker metadata

| Attribute | Observed metadata |
|---|---|
| Container | `uim-mysql-unified-qa` |
| Full ID | `09cd26b629372803018bedb3d8788d574464fcba69e3e795618c0b256151eba7` |
| Historical match | Exact ID matches `docs/phase8-ui-progress.md`, QA Safety and Approval Boundaries |
| Image tag | `mysql:8.0.45` |
| Image ID | `sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff` |
| State | Exited, exit code 0; finished `2026-11-04T08:41:59.254677264Z` |
| Configured host binding | `127.0.0.1:3313` → `3306/tcp` (configuration, not a current listener) |
| Data volume | `uim-mysql-unified-qa-data`; exists, local driver, local scope |
| Resource limits | Memory 0; NanoCpus 0; PidsLimit null (no explicit limits reported) |
| Compose project label | Absent; consistent with scripted docker run, not proof of creator |
| Network check | `ss -ltn` for port 3313 reports no listener; no connection attempted |

The expected schema `test_uim_qa_phpunit` and account `uim_qa_phpunit` come from
historical documentation/provisioning source, **not a live query**. Server UUID,
CURRENT_USER, schema existence/data/engines/migrations and current effective grants
remain unknown. Image tags do not prove live server version or safe database contents.

The selected secret-mount destination `/run/secrets/mysql_root_password` yielded a
private parent directory reference internally. Only lstat metadata was checked for
that parent and its expected handoff/pending filenames. No private source location is
recorded here or printed. For the unified target: directory exists, owner matches
current uid, mode 700, not a symlink; credentials.env exists, regular, owner matches,
mode 600, one link, not a symlink. Pending credentials.env.pending and provision.sql
are absent. This does **not** verify ancestor traversal, provenance/digest, content,
readability through the guarded loader, account freshness or operator selection.
The root password file itself was not opened or read.

`UIM_QA_SECRET_DIR` and `UIM_QA_HANDOFF_FILE` are both absent from this agent process.
Thus a handoff can exist on disk while still being unavailable to the approved runner
contract. Operator must privately select the existing correct directory; do not infer
consent or populate the selector from Docker mount discovery.

### Other existing resources — not substitutes

- `uim-mysql-qa-nov2026-v2`, ID
  `7196b2bd7c98795b8c1a96091d4d0211118b1803689160659467dc60df747166`, is stopped,
  image mysql:8.0.45, configured loopback port **3314**, existing named volume
  `uim-mysql-qa-nov2026-v2-data`. Its 805306368-byte memory, 1000000000 NanoCpus
  and 256-pid limits match the new runner. Its mount-derived handoff metadata also
  exists with owner/700/600/single-link checks and no pending files. None of that
  authorizes switching from 3313 or selecting its credentials/baseline.
- `uim-mysql-phase2-qa` on configured loopback port 3312 is stopped and retains its
  data volume. It remains excluded; no volume contents/credentials were inspected.
- Name-only discovery also showed older stopped verification/folder containers.
  They were not investigated or selected as replacement targets.
- Process-name-only inspection found one mariadbd and two mysqld processes. No
  command lines/environments were read; these are not attributed to this stopped
  target and do not prove an idle host or absence of competing writers.

## Actual handoff specification and configuration contracts

Canonical source: `scripts/qa/test-security-audit.sh:77–162`, with design context in
`docs/phase8-b4-non-reset-qa-proposal.md` §3. Existing provisioning source is
`scripts/qa/provision.sh`, not a QA Compose file. `compose.production.yml` uses
production environment interpolation/mysql:8.0 and is **not** a recovery template.
Do not run docker compose config/up or provision.sh create/--resume to rediscover state.

The Batch A selector is **UIM_QA_SECRET_DIR**; the fixed basename is credentials.env.
The older `UIM_QA_HANDOFF_FILE` private-shell convenience in `docs/QA_TEST_ACCOUNTS.md`
does not override that basename. Historical instructions to source a handoff must
not replace Batch A's strict data-only parser.

Required handoff field names (no actual file contents were inspected):

```text
APP_ENV DB_CONNECTION DB_HOST DB_PORT UIM_QA_EXPECTED_PORT
UIM_QA_CONTAINER UIM_QA_VOLUME UIM_QA_SERVER_UUID UIM_QA_MYSQL_VERSION
UIM_QA_PHPUNIT_DB UIM_QA_PHPUNIT_USERNAME UIM_QA_PHPUNIT_PASSWORD
UIM_QA_BROWSER_DB UIM_QA_BROWSER_WRITE_DB
```

Only the four browser username/password fields are additionally tolerated and ignored:
UIM_QA_BROWSER_USERNAME, UIM_QA_BROWSER_WRITE_USERNAME, UIM_QA_BROWSER_PASSWORD,
UIM_QA_BROWSER_WRITE_PASSWORD. Unknown fields are rejected. **Compatibility caveat:**
provision.sh's --resume template also emits UAT_PASSWORD and UIM_QA_SEED_PASSWORD;
the current Batch A parser rejects both. The create template omits them. Actual
handoff field compatibility cannot be established without a separately reviewed
private validation method; do not read, strip, copy or rewrite the existing handoff now.

Independent operator fields, all freshly checked **absent in this process**:

```text
UIM_QA_EXPECTED_CONTAINER_ID UIM_QA_EXPECTED_IMAGE UIM_QA_EXPECTED_VOLUME
UIM_QA_EXPECTED_CURRENT_USER UIM_QA_EXPECTED_PORT UIM_QA_EXPECTED_SERVER_UUID
UIM_QA_EXPECTED_MYSQL_VERSION UIM_QA_EXPECTED_PHPUNIT_DB
UIM_QA_EXPECTED_PHPUNIT_USERNAME UIM_QA_APPROVED_HANDOFF_SHA256
UIM_QA_APPROVED_BASELINE_SHA256 UIM_QA_APPROVED_MIGRATION_SHA256
UIM_QA_APPROVED_SOURCE_SHA256 UIM_QA_APPROVAL_ID UIM_QA_APPROVAL_EXPIRES_AT
UIM_QA_SECRET_DIR UIM_QA_BASELINE_SYNTHETIC_ONLY UIM_QA_NO_COMPETING_WRITERS
```

These are independent approvals/evidence, not values to synthesize from a successful
connection. Explicit operation flags remain future authority, not part of discovery.
UIM_TEST_DISPOSABLE_DB is also absent; it is a process marker derived from the chosen
schema in Batch A, **not a persistent on-disk or in-DB disposable certificate**.

## Reset runner versus Batch A non-reset runner

| Boundary | Original `scripts/qa/test-phpunit.sh` | Batch A `scripts/qa/test-security-audit.sh` | Reconciliation |
|---|---|---|---|
| Credentials/handoff | Expects already exported role/DB settings; no protected parser | Protected fixed-basename, owner/mode/no-follow/stable bounded data read plus independent digest | Existing private handoff may be reusable; contents/provenance unverified |
| Identity | Preflight schema/CURRENT_USER/version/UUID + TestCase | Adds exact container ID/image/volume/resources, role NONE, strict SQL/UTC and independent expected fields | Historical 3313 container lacks required resources |
| Connection/marker | mysql, loopback, exact schema/account/port and disposable marker | Same derived binding; browser/retained exclusions, strict overrides and isolated boot | Compatible identifiers, not current DB acceptance |
| Grants | TestCase schema regex normalizes escaped underscores | Strict whole grant grammar with actual partial_revokes; QA CRUD, CREATE for apply | Provision source uses unescaped schema underscores; if partial_revokes OFF, actual equivalent grants would fail. No actual grants read |
| Lock | uid-scoped /tmp directory, SHA-256 of mysql/127.0.0.1/port/schema, no-follow mode 600 FD, flock | Same namespace/key plus independent contender and FD checks | Compatible mechanism; historical target directory/file currently absent; no lock created or acquired |
| Baseline | migrate:fresh + FolderProvisioner before tests | Requires approved existing nonempty migration/schema/count baseline, no automatic setup; refuses partial ledger state | Historical reset success cannot supply current baseline approval |
| Source trust | Inherited shell/PHP/config path; no approved source digest | Trusted privileged/no-ini startup, source-v3 full-root bytes and pre-migration revalidation | Independent source review PASS; fresh approved digest/immutable runtime evidence still required |
| Selection | Defaults Feature; accepts supplied PHPUnit paths; runner resets first | Exactly sole ledger migration and two SecurityAudit Feature files/22 cases, no project XML | Old runner is forbidden as recovery/preparation tool |
| Residue | Resets disposable DB and has temporary fixture cleanup | No reset, retains synthetic users/audit evidence; down refuses disposal | No mode is a read-only evidence collector |

`phpunit.xml` defaults to 127.0.0.1:3306/chs_uim_test/chs_test, not the historical
isolated target. Laravel config/database.php has ordinary env/default fallbacks;
do not boot Artisan to inspect them. A .env.testing file exists (metadata only,
unread); bootstrap/cache/config.php is absent. Batch A uses --no-configuration,
explicit environment, fresh runtime env/cache paths and its gated TestCase branch;
neither project defaults nor ordinary environment files authorize 3313.

## Missing prerequisites and safe disposition

| Category / required evidence | Expected source/location | Found or missing; verification | Operator action? | Safe next step |
|---|---|---|---|---|
| 1. Reusable container/volume | Historical unified Docker objects | FOUND, matching documented ID; stopped | Yes | Preserve objects; approve an exact existing-service start only after mismatch disposition; no recreation |
| 1. Existing handoff | Private mount-derived parent, fixed credentials.env | FOUND metadata only; selector absent | Yes | Privately identify/select existing directory; no location/contents in repo/chat |
| 1. Shared lock contract | Both QA runners | Matching namespace/hash; actual directory/file absent | Yes, later | Review future no-follow acquisition/FD/contention method; absence now is not failure requiring manual creation |
| 2. Resource isolation | validateContainer in security-audit-console.php | Confirmed mismatch: unlimited metadata vs 768 MiB/1 CPU/256 pids | Yes, separate change approval | Decide exact-target existing-container limit correction or separately reviewed runner-contract change; do neither now |
| 2. Handoff shape/provenance | Provision templates + strict Batch A parser | Unknown actual keys; known resume-template UAT-key incompatibility | Yes, separate method approval | Redacted private schema/metadata validation; review disposition if incompatible; never drop checks or overwrite file |
| 2. Trusted runtime/source | Source-v3 bootstrap/wrapper + immutable checkout/host | Independent source review PASS; no current operator-approved digest/runtime attestation | Yes | Pin reviewed immutable source-v3/runtime evidence; old digests invalid; repeat review if source changes |
| 3. Expected identity | Independent operator record | Container/volume/image metadata recovered; live UUID/account/schema not verified | Yes | Supply exact approved target tuple/current-user host suffix privately; no guess from usernames |
| 3. Approval fields | Listed process names above | All 18 absent; no current authority | Yes | Supply independent records only after review; short-lived execution consent comes last |
| 3. Handoff digest/ancestors | Protected operator record and safe metadata validator | Missing approval; final metadata alone insufficient | Yes | Independently verify provenance/no-follow ancestors/digest without disclosure |
| 4. Existing baseline | Approved snapshot/migration provenance | No current approved baseline digest/evidence located in inspected docs/process | Yes, separately authorized read-only DB method | Inspect only metadata/counts/history after exact-target availability/authority; no import/reset/seed |
| 4. Actual effective grants/mode | CURRENT_ROLE, SHOW GRANTS, partial_revokes | UNVERIFIED; provisioning source has wildcard risk | Yes, read-only DB approval | Validate exact scope/current mode; privilege changes need another approval if required |
| 4. Ledger state/rendering | Reviewed schema/marker/CHECK metadata | UNVERIFIED; no ledger migration run by this work | Yes, read-only DB approval | Reconcile table+marker presence; stop on partial state, no down/DROP/repair |
| 4. Synthetic-only/no competing writers | Operator provenance + process/lock evidence | Not established by process names, stopped service or flags | Yes | Confirm ownership, workload exclusion and recovery/residue plan |
| 5. Service start | Existing exact container | Not authorized; no 3313 listener | Yes, explicit operational approval | Start only selected existing service after preconditions, never substitute 3314 |
| 5. Evidence collector | Separately reviewed isolated read-only procedure | Not yet approved; neither QA runner is suitable | Yes | Approve exact no-write, no-secret-output queries/config checks and target before connecting |
| 5. Migration/Feature run | Fixed Batch A allowlists | NOT AUTHORIZED | Yes, fresh later approval | Only after all earlier gates; no automatic retries/cleanup |

Historical UI/preflight/test reports are in docs/phase8-ui-progress.md,
docs/phase8-ui-acceptance.md and PHASE8_IMPLEMENTATION_RESULTS.md. They do not
contain a currently independently approved Batch A baseline digest. No private
evidence directory, database dump, old runtime result or credential backup was searched.
Report this as **not located in inspected evidence**, not proof none exists elsewhere.

## Source-v3 status

Static inspection confirms the actual PHPUnit entry is now REQUIRED, all regular
source-root files are hashed, symlinks/special/missing files fail closed, and full-map
verification occurs before migration and PHPUnit include. The pure integrity-only
dispatch precedes handoff; lock precedes live target checks. This resolves the named
omission **in source**. Latest reported 95 Node/59 pure PHPUnit results were not rerun
during discovery and are not MySQL acceptance. The subsequent
[final independent source review](phase8-b4-qa-runner-independent-review.md) is now
**PASS** for startup, grants, source-v3 closure and runner source safety within its
declared OS/runtime/immutable-checkout boundary. It independently matched the current
10,898-file/28-required-path inventory and closed F1 in source. This refresh only
re-inspected the contract/status, not executed its integrity dispatch or tests.

The review's **READY FOR ENVIRONMENT VERIFICATION** means a read-only method may now
be proposed for separate approval. It does not mean the current stopped environment
is ready for connection: selector/provenance, resource limits, private handoff shape,
baseline/grants, service-start authority and exact collector approval remain missing.

## Exact safe recovery sequence — future approval gates

1. Preserve both existing services/volumes/handoffs. Do not create a replacement:
   the historical environment is conclusively present, not conclusively unavailable.
2. Operator privately confirms the 3313 target and selects its existing handoff;
   recover independent UUID/account/baseline provenance from authorized records.
   No shell sourcing, credential reads or file changes are approved by this report.
3. Retain the completed independent source-v3 PASS; re-review any subsequent source
   change. Reconcile resource-limit and handoff-key
   incompatibilities through separate narrow approval; do not weaken guards or switch
   to the more conveniently configured 3314 service.
4. Separately approve any required existing-container resource change and exact service
   start. Starting a stopped service can itself write engine/log/recovery state; it
   is not read-only discovery and was not performed here.
5. Approve an exact read-only isolated evidence collector, not the runner/preflight.
   Validate endpoint/container/image/volume/resources, server/schema/account/version/
   UUID/roles/grants/mode, uncached testing configuration, migration inventory/baseline,
   CHECK rendering and ledger absence/presence without row dumps or private contents.
   Authorize credential use privately, scope to the existing QA account and require
   lock/no-competing-writer procedures appropriate to that collector.
6. Independently approve source/migration/baseline/handoff digests and retained-evidence/
   recovery expectations. Only then consider separate one-mode, exact-target,
   short-lived guarded migration/test approval. No reset or schema-disposal authority.

Discovery changed only this report, docs/phase8-b4-implementation-results.md and
docs/phase8-ui-progress.md. QA/runtime scripts/config/tests remain unchanged. No
MySQL connection, preflight/runner/wrapper, application boot, migration/test/reset/
seed, service start/stop/update, credentials/grant operation, replacement environment,
Batch B/C, commit/push or deployment. **STOP after discovery and reconciliation.**

Refresh verification: all 16 snapshotted QA/config/TestCase/migration files remain
unchanged; three documentation files, local references, whitespace and git diff
--check are checked without builds, tests, application boot or a DB connection.
