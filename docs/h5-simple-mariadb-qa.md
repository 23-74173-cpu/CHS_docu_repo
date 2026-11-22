# H5 conventional MariaDB QA — preparation

## Current: authorized retained MariaDB batch PASS (22 November 2026)

Subsequent authenticated browser UAT is now **CLOSED: U01–U18, 18 PASS / 0 FAIL**,
using retained results plus the final U17-only verification at
`/tmp/opencode/h5-uat-contpijjatx0`. See `h5-authenticated-uat-results.md`.
Manual/device/provider and Hostinger operational acceptance remain separate; no retry
or H6 execution is authorized by this report. Production remains NO-GO.

Owner explicitly approved the retained-only command and synthetic account-password
rotation/scoped fixture truncation. Executed exactly once:
`python3 -I -B scripts/qa/rerun-simple-mariadb-qa.py run --approved`.

**Actual results: 59 tests / 379 assertions / 0 failures / 0 errors / 0 skips, exit 0.**
SecurityAuditTest, FolderDmsTest and PersonalFolderTest all passed. The corrected JSON
rejection test completed **both exact-code assertions**: non-object `[]` rejected with
MariaDB CHECK code **4025**, then the oversize JSON object rejected with **4025**.
Its JUnit record independently confirms 2 assertions and no failures/errors/skips.
No database exceptions were broadly accepted and no cases were skipped.

The runner verified retained resource identities, started only container
`4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec`, passed actual running
loopback publication and host TCP checks, rotated only the synthetic PHPUnit account
password internally, and ran the fixed test batch against the existing migrated schema.
The PHP helper's live account/schema/version/grant and migration-list guards passed
before test effects. No migration command ran; the previously applied 54 migrations
were retained, not reapplied.

Independent final metadata: same container **exited**, exit 0; requested binding still
only `127.0.0.1:3317 -> 3306/tcp`. Conventional H5 bridge retained (`internal=false`,
0 active attachments); H5-labelled local volume retained. Both old evidence directories
remain present. No retry, disposal, browser, old H5 framework/MySQL QA/Batch D/production/
Hostinger access, commit, push or deployment occurred.

New evidence: `/tmp/opencode/h5-simple-k3mlyssc`.
Safe result: `sanitized-acceptance.json` (suite totals, target-test assertion count,
transport gate results and prior-evidence-presence checks). No passwords, raw SQL
bindings or private configuration were exposed.

**Acceptance scope:** the selected three-file MariaDB database compatibility batch is
PASS. Named H5 automated browser acceptance is separately closed above; manual checks,
Hostinger version parity and production append-only grants remain separate. No further
live operation is authorized; do not
reuse the one-shot intent or rerun automatically. Earlier sections below are history.

## Historical: exact CHECK-code assertion corrected; retained rerun awaiting approval

`tests/Feature/SecurityAuditTest.php::test_mysql_check_rejects_non_object_and_oversize_json`
now selects the exact expected driver error with a fail-closed match: MySQL **3819**,
MariaDB **4025**, unsupported drivers throw `LogicException`. Both original payloads
(`[]` and the 16,385-character synthetic padding object), actual database inserts,
failure-on-accepted-insert and strict error-code assertions remain. No early return,
break, broad exception acceptance, application/constraint/migration change or skip was
introduced. Once the first exact-code check passes, the loop reaches and validates the
oversize payload; its real database execution remains pending, not proven offline.

Focused verification: **9 offline guards PASS**, including two new checks first observed
failing; PHP syntax and targeted Pint PASS. No Docker command, database connection,
migration or Feature PHPUnit was executed during this correction/preparation.

### Proposed one retained-environment rerun — not yet authorized

Prepared entry (do not invoke before new approval):

```sh
python3 -I -B scripts/qa/rerun-simple-mariadb-qa.py run --approved
```

This small retained-only entry reuses the existing simplified helper/transport gate,
and never provisions, deletes or migrates. It is pinned to container
`4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec` and the original
replacement evidence/mount path `/tmp/opencode/h5-simple-g4fhy2al`. Before starting it,
verify stopped state, pinned image, exact loopback publication, sole network/expected
volume/credential-file mount metadata, conventional bridge ownership/identity and no
other consumers, then acquire the exclusive 3317 lock. A create-only rerun intent
prevents silent repeat execution. Neither an intent nor `--approved` grants permission.

After one start and a bounded single readiness check, require actual running loopback
publication and host TCP. **Credential boundary:** the old PHPUnit password was
memory-only and is unavailable after the previous run. The proposed operation consumes
the existing root-file credential only *inside this container*, generates a fresh
memory-only synthetic PHPUnit password and changes only
`uim_h5_simple_phpunit`@`%` through an internally streamed `ALTER USER`. It does not
change grants, schema, production credentials or the previous evidence files. This
account-credential change requires explicit approval; it has not been performed.

Invoke only the existing PHP helper's fixed **test** operation, which checks live
identity/grants and the complete persisted migration list before test effects. No
migrator credential or migration command is used. Run the three original files once:
SecurityAuditTest, FolderDmsTest and PersonalFolderTest. Existing folder-fixture traits
may truncate the dedicated synthetic tables, including ledger fixtures; this is
disposable functional QA, not production append-only privilege acceptance.

Write new mode-700 `/tmp/opencode/h5-simple-*` evidence without overwriting either
prior evidence directory. Emit only tests/assertions/failures/errors/skips/exit status.
Stop on any mismatch, readiness/TCP/credential/test failure or ambiguity; no repair or
retry. Verify and stop only this exact container in finalization. Retain its volume,
network, existing and new evidence; do not recreate or dispose of anything.

**Owner action requested:** approve one bounded **60-minute retained H5 PHPUnit rerun**,
including only the verified-container restart/readiness/TCP checks, internal rotation
of the synthetic PHPUnit account's password (no grant changes), one fixed three-file
batch with its scoped fixture truncations, sanitized evidence and final stop. No
migrations, seeding, provisioning/deletion, browser, existing MySQL QA/Batch D/old H5
framework/production/Hostinger access, commits, push or deployment. Approval is pending.

**Remaining acceptance blocker:** actual execution of both corrected rejection cases
and the full selected batch. No MariaDB database acceptance claim until that passes.
Role/committee/browser UAT and Hostinger compatibility/grant acceptance remain separate.
Older results and procedures below are historical, not authorization for another run.

## Previous authorized replacement run — migrations PASS, PHPUnit FAIL

Owner explicitly authorized one bounded 60-minute replacement-and-QA attempt. Exact
old container ownership/stopped-state/image/mounts/network identity, labels, consumer
absence, port availability and exclusive lock were verified before removal. Only the
old stopped container, internal network and synthetic volume were removed, without
force. Previous evidence `/tmp/opencode/h5-simple-syzhlfj4` was preserved.
Removal receipt: `/tmp/opencode/h5-approved-replacement-receipt.json`.

The corrected runner was invoked **once**. Results:

| Check | Actual result |
|---|---|
| MariaDB | **13.0.2**, confirmed by the successful Laravel version/identity guard; full version string was not emitted by this run |
| Running publication | Exact `127.0.0.1:3317 -> 3306/tcp` gate PASS |
| Host TCP | PASS before any database initialization/migrations |
| Network | Dedicated conventional bridge, independently inspected `internal=false` |
| Laravel migrations | **54 applied**, migration child exit **0** |
| Fixed PHPUnit batch | **59 tests / 378 assertions / 1 failure / 0 errors / 0 skips**; child exit **1** |
| Failure | `test_mysql_check_rejects_non_object_and_oversize_json`: actual MariaDB error **4025**, expected MySQL error **3819** |
| Overall runner | Exit **2**, stopped on failed PHPUnit batch; no retry |

The remaining failure is the known engine-specific **test assertion**, not evidence
that MariaDB accepted an invalid JSON payload. The database rejected the first invalid
payload; that assertion failure prevented the test's later oversize-payload check from
completing. Do not mark the complete constraint test or H5 acceptance as passed.

Replacement container ID:
`4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec`.
Independent post-run metadata confirms it is **exited**, exit code **0** after controlled
stop. Same-name H5 volume (local driver/H5 label) and bridge (0 active attachments)
remain retained; replacements were **not** disposed of. Pinned image reference and
requested loopback-only binding remain intact.

New private evidence: `/tmp/opencode/h5-simple-g4fhy2al`.
Safe result artifact: `sanitized-execution.json` (migration count, JUnit totals,
numeric actual/expected assertion values and transport gate results only). Raw logs,
credentials and SQL bindings were not exposed. No browser, automatic repair, retry,
old H5 framework/MySQL QA/Batch D/production/Hostinger access, commit, push or deployment.

**Next owner boundary:** authorize the minimal source-only driver-specific CHECK-code
assertion correction, preserving both invalid-payload rejection cases, then separately
approve a bounded QA rerun/resource/credential procedure. Role/committee/browser UAT,
Hostinger version/grants parity and final H5 acceptance remain open. Earlier preparation
and approvals below are historical; they do not authorize another operation.

## Historical: port-publication fix prepared, replacement not yet authorized

The separately authorized transport diagnostic established:
container readiness/local TCP passed, direct host-to-container TCP passed with server
greeting `13.0.2-MariaDB-ubu2604`, but host `127.0.0.1:3317` returned **ECONNREFUSED /
errno 111**. Running Docker ports showed `3306/tcp: null` despite the requested
loopback binding. The internal bridge did not yield effective host publication.
Evidence: `/tmp/opencode/h5-simple-syzhlfj4/transport-diagnosis.json`.
The container was stopped again; its resources and evidence remain retained.
This establishes transport/version greeting evidence, not successful Laravel SQL.

### Source change and focused verification

`simple-mariadb-qa.py` now creates an explicit conventional `bridge` without
`--internal`. Publication remains **only `127.0.0.1:3317:3306`**. After internal
readiness, the mandatory `transport_ready()` gate verifies the container is running,
requires its actual `NetworkSettings.Ports` to equal the exact loopback binding, and
makes one three-second host TCP connection. Missing/null/extra/wildcard mappings or
TCP failure stop before schema/account initialization and migrations. TCP errors retain
their OS errno/message without credentials. Successful gate evidence goes to the new
runtime's `transport.json`. No retry was added to the TCP gate.

Seven focused offline tests PASS (initial red: four new failures, three existing
passes). Coverage includes unsafe/absent bindings, stopped containers, TCP refusal/no
retry, successful gate, execution ordering and the fixed PHPUnit selection. No Docker
operation, connection probe, migration, PHPUnit or browser execution occurred in this
source-fix task. No PHP/application/TestCase/old H5 runner changes were needed.

### Exact proposed replacement procedure — approval required first

1. Obtain a new bounded approval explicitly including irreversible disposal of only
   the following old synthetic H5 resources. Keep all private evidence files untouched;
   do not inspect/copy credentials or take a database dump.
2. Before removal, inspect and verify **all** of these conditions, using only metadata:
   - Container ID exactly
     `1ecd05177d936c7f6c90f08b860480d99b70c40e58925aed71b97ed54dab81c0`, name
     `uim-h5-simple-20261122`, state `exited`, and label
     `org.uim.qa=h5-simple-20261122`.
   - Pinned image reference matches the script's `IMAGE`; requested publication is
     exactly `127.0.0.1:3317:3306`; no other network attachment.
   - Its only mounts are the named H5 volume at `/var/lib/mysql` and the original
     read-only `/tmp/opencode/h5-simple-syzhlfj4/root-password` bind at `/run/qa-root`.
     Verify mount metadata only, never read that file.
   - Network `uim-h5-simple-20261122-net` has that same H5 label, is an internal bridge,
     and its ID equals the retained container attachment's NetworkID. It has no active
     attached containers; no other stopped/running container references this network.
   - Volume `uim-h5-simple-20261122-data` has the H5 label, local driver, and no consumer
     except the exact old container. Inspect consumers with a filter on this exact
     volume; do not inspect other QA container configurations.
   - Acquire the runner's exclusive nonblocking
     `/tmp/opencode/uim-h5-simple-3317.lock` for the removal sequence. Refuse contention,
     identity drift, unexpected consumers or an occupied loopback port 3317.
3. Only after those checks, remove the stopped container **without force or `-v`**,
   then the verified empty network and synthetic volume, stopping on any failure:

   ```sh
   docker rm 1ecd05177d936c7f6c90f08b860480d99b70c40e58925aed71b97ed54dab81c0
   docker network rm uim-h5-simple-20261122-net
   docker volume rm uim-h5-simple-20261122-data
   ```

   Recheck the relevant ownership/no-consumer conditions immediately before each
   removal. No pruning, recursive host cleanup, dumps, forced deletion or removal of
   the evidence directory is included. If partial removal occurs, stop and report it;
   do not reconstruct or retry automatically.
4. Release the removal lock, then invoke exactly once (the runner reacquires the same
   lock and rechecks collisions/port availability; any collision stops the attempt):

   ```sh
   python3 -I -B scripts/qa/simple-mariadb-qa.py run --approved
   ```

   This creates **fresh** resources with the same names and new synthetic credentials,
   applies Laravel migrations once on the new empty schema, then runs only
   SecurityAuditTest, FolderDmsTest and PersonalFolderTest. The TestCase patch is already
   applied: do not apply it again. No reuse of the old schema/passwords is proposed.
5. On the first failure, stop and report; no repair/replay. The runner stops only its
   newly created container and retains the replacement volume/network/evidence,
   regardless of success or failure. Disposal approval covers the **old** resources
   only, not automatic disposal of the replacements.

### Consolidated owner approval requested

Approve **one 60-minute replacement-and-QA attempt**: verify the exact old H5 ownership
and consumers above; remove only that stopped container, network and disposable volume;
retain `/tmp/opencode/h5-simple-syzhlfj4`; provision fresh same-name resources using
the corrected bridge and pinned image; internally generate synthetic credentials;
require running loopback publication and host TCP readiness; apply Laravel migrations
and execute the three fixed PHPUnit files once; stop the new container and retain
sanitized results/resources. Stop on collisions, mismatches, ambiguity or first failure.
No existing MySQL QA, Batch D, production/Hostinger, browser, seeding, commits, push,
deployment or further disposal is included. **Approval is pending.**

The known MySQL-specific CHECK-code assertion in SecurityAuditTest remains unchanged;
this network fix does not claim the upcoming PHPUnit batch will pass. Historical first
attempt/preparation sections below are preserved, superseded by this current section.

## Authorized first attempt — FAILED, stopped (22 November 2026)

Owner authorized one bounded 60-minute attempt after scoped integration review.
Patch review found the alternate path restricted to three classes and a fixed isolated
MariaDB connection; existing MySQL checks and ordinary H5 refusal remain intact.
`git apply --check` passed; the TestCase patch was applied, followed by exactly one
`python3 -I -B scripts/qa/simple-mariadb-qa.py run --approved` invocation.

- **Failure:** migration child exit **2**; sanitized exception
  `Illuminate\Database\QueryException`, code **2002**, at the initial Laravel database
  connection boundary. No successful connection/version observation or completed
  Laravel migration count was emitted. Laravel migration execution was not reached;
  container-local schema/account initialization had succeeded before that child.
- **Actual server version: NOT VERIFIED.** The pinned 13.0.2 image was pulled and its
  platform/image identity checked; this is not a successful `SELECT VERSION()` result.
- **PHPUnit:** not started; **0 tests run**, pass/fail counts not available.
- **Container:** `uim-h5-simple-20261122`, ID
  `1ecd05177d936c7f6c90f08b860480d99b70c40e58925aed71b97ed54dab81c0`,
  independently observed `exited`, exit code 0 after the runner's controlled stop.
- **Publication:** exactly `127.0.0.1:3317 -> 3306/tcp` in retained HostConfig.
- **Retained:** named volume `uim-h5-simple-20261122-data` (local driver), internal
  network `uim-h5-simple-20261122-net` (0 active attachments after stop), and private
  evidence `/tmp/opencode/h5-simple-syzhlfj4`. No disposal occurred.

Only sanitized exception class/code was extracted from the migration log; raw bindings,
credentials and container logs were not exposed. Precise transport-error text was not
retained in the helper's sanitized exception output, so the specific cause is **NOT
VERIFIED**. Do not assert that internal-network publication, readiness or authentication
is the cause without further evidence. No restart, repair, rerun, browser test, existing
MySQL/Batch D/production access, commit, push or deployment followed the failure.

**Next boundary:** separately approve diagnosis of this new container's host-to-MariaDB
transport, then a specific repair/rerun if warranted. Existing resources collide with
the one-shot runner by design; do not blindly invoke it again. All H5 runtime acceptance
and Hostinger/version/grant milestones below remain open. Historical preparation and
the original approval package below are preserved; the patch is now applied, not pending.

## Status / bounded plan

- [x] Inspect database configuration, migrations and the three selected tests.
- [x] Prepare standalone provisioning/test commands and an unapplied TestCase integration.
- [x] Run syntax and targeted offline guards only.
- [ ] Owner approval, then provision, migrate and run the fixed PHPUnit selection once.
- [ ] Resolve actual failures; separately approve role/workflow/browser UAT.

No Docker or database operations authorized in Stage 1. Existing H5 runners remain
unchanged. The TestCase integration needs an explicit exception to the instruction
not to modify existing H5 security boundaries; it is not applied during preparation.

## Findings

`config/database.php` already has the native `mariadb` driver. The additive
`2026_11_05_220000` migration creates the MariaDB audit ledger; the following MySQL
migration skips MariaDB. No migration changes are required on source inspection.
`tests/TestCase.php` currently refuses MariaDB before boot. Folder tests use
`ProtectedActionFixtures` / `DatabaseTruncation`, not transaction wrapping.
Laravel's trait calls `migrate:fresh` initially and subsequently `TRUNCATE` (requires
DROP). The proposed harness marks the schema migrated only after checking Laravel's
migration repository against the actual migration files. PHPUnit receives schema-local
SELECT/INSERT/UPDATE/DELETE/DROP; the distinct migrator has schema-local ALL without
GRANT OPTION. This is disposable functional QA, **not append-only deployment-grant
acceptance**. SecurityAuditTest intentionally tests direct ledger mutation too.

Pinned image provenance is in `phase8-h5-mariadb-preflight.md` lines 104–125.
13.0.2 is provisional pending the actual Hostinger version.

## Execution log

Stage 1 only; no runtime results yet. A mistaken lookup of
`app/Services/IsolatedQaContactProvider.php` found no file; no application change made.
Initial documentation patch omitted its opening envelope; corrected without effects.

Final Stage 1 checks: **3/3 offline guards PASS**, PHP syntax PASS, targeted Pint
check PASS, unapplied patch `git apply --check` PASS, tracked task-file diff whitespace
check PASS. No application boot, Docker, database, Feature PHPUnit, browser or build.
Graphify's configured `2026-11-11/graph.json` exists (checked after owner feedback);
no query/regeneration performed. Direct inspection was broader than necessary.

## Implementation

- `scripts/qa/simple-mariadb-qa.py`: one-shot provisioning and fixed migration/test
  batch, collision checks, exclusive 3317 lock, pinned image, internal network,
  loopback publication, generated private credentials, sanitized PHPUnit counts.
- `scripts/qa/simple-mariadb-qa.php`: Laravel's actual `Migrator` and migration
  repository, reusing the existing bare-container synthetic contact provider.
  PHPUnit uses the normal application with isolated storage/environment/cache paths,
  array mail/session/cache, and only the MariaDB database connection configured.
- `scripts/qa/simple-mariadb-testcase.patch`: **unapplied** narrow integration for
  only the three selected classes. Ordinary H5 preboot refusal and every existing
  MySQL/Batch D path remain intact. No old runner is imported or armed.
- Three bounded offline preparation guards, not application acceptance tests.

No existing application, migration, Feature test or H5 framework file was changed.
Known first-run test portability issue: `SecurityAuditTest` asserts MySQL CHECK error
3819; MariaDB normally reports 4025. Confirm on the real run, then adapt the assertion
to the exact driver-specific code without removing constraint coverage. This is not
yet a demonstrated application defect. Further failures are unknown until execution.

## Exact first-run commands — only after approval

From `/home/joed/docu_repo`:

```sh
git apply --check scripts/qa/simple-mariadb-testcase.patch
git apply scripts/qa/simple-mariadb-testcase.patch
python3 -I -B scripts/qa/simple-mariadb-qa.py run --approved
```

The flag acknowledges operator intent; it does not mint authorization. The command
refuses before Docker if the integration has not been applied. There is no separate
direct PHP command to use as an alternative execution path.

The command creates only:

| Resource | Value |
|---|---|
| Container | `uim-h5-simple-20261122` |
| Volume | `uim-h5-simple-20261122-data` |
| Internal bridge | `uim-h5-simple-20261122-net` |
| TCP publication | `127.0.0.1:3317:3306` only |
| Schema | `test_uim_h5_simple_phpunit` |
| Accounts | `uim_h5_simple_migrator`, `uim_h5_simple_phpunit` |
| Private artifacts | new mode-700 `/tmp/opencode/h5-simple-*` directory |

Root is used only inside the new container to create the schema/accounts. Credentials
are generated/consumed internally, never echoed or passed in command arguments.
No `.env` is read. Do not inspect private artifacts or container logs with agent tools;
raw test output may contain bindings. The runner prints only safe counts/failed case
names; `summary.json` contains that same nonsecret summary. Runtime files are temporary
host evidence, not independently durable custody; preserve nonsecret results in this
report before host cleanup/reboot. No automatic replay, reset or disposal is provided.
The exact container is stopped on completion/failure once its identity is rechecked;
its volume/network remain for separate disposal approval. A pre-start failure may leave
partial stopped resources: stop and report, never remove/reuse them automatically.

## One owner approval request

Approve **one first-run attempt, bounded to 60 minutes from explicit approval**, for:

1. The narrow TestCase integration exception shown in the unapplied patch (not changes
   to any H5 runner, signatures, journals, wrappers, MySQL controls or Batch D).
2. Pulling the recorded pinned Linux/amd64 MariaDB 13.0.2 image; inspecting Docker
   metadata and port availability; creating only the exact dedicated resources above.
3. Internally generating/using disposable synthetic credentials, initializing the one
   schema and its separate schema-local migrator/test accounts; no existing handoffs.
4. Running the existing migration files once through Laravel's Migrator on the empty
   schema, then one fixed PHPUnit batch: SecurityAuditTest, FolderDmsTest,
   PersonalFolderTest. PHPUnit may truncate the disposable tables, including ledger
   fixtures; this does not test production append-only privileges.
5. Retaining sanitized results/private artifacts and stopping only the new container.

Stop on collisions, identity/grant mismatch, migration failure, test-batch failure,
unexpected targets or ambiguous effects. No rerun/reset, fixture seeder, browser/server,
resource deletion, existing MySQL/Batch D/production/Hostinger access, commits, push or
deployment is included. Approval is pending; no live operation has occurred.

## Remaining H5 milestones

1. Actual MariaDB migration and fixed PHPUnit results; diagnose real failures and
   distinguish engine/test assumptions from application defects. Approve any rerun.
2. Separately isolated browser schema/storage and synthetic role fixtures; preflight
   existing browser scripts rather than running MySQL/UAT seeders against their old targets.
3. Authenticated administrator/member/executive permissions and session revocation;
   CFIM/CHEAR/CADS Project Head → assigned active Member → Facilitating Officer workflows,
   including denial, expiry/revocation and document streaming/sharing boundaries.
4. Playwright role rendering, navigation, Files upload/no-replay, dialogs, responsive
   and keyboard checks. Manual assistive-technology/device checks remain separate.
5. Confirm Hostinger MariaDB version and deployment grants, assess version parity,
   obtain H5 acceptance and separately approve disposal/deployment. Production remains NO-GO.
