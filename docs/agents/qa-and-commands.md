# QA Workflows and Commands

Part of the [agent guide](../../AGENTS.md) (§9 QA Workflows, §10 Commands).
Read [AGENTS.md](../../AGENTS.md) first.

## QA workflows

### Supported test entry points

- `composer test` delegates the Unit and Feature suites (excluding the separately
  gated `batch-d-prepared` group) to `scripts/qa/test-phpunit.sh`. The runner
  requires the explicit disposable target, grant/identity preflight and locks;
  absent approval settings refuse before migration or tests.
- `npm run test:browser` runs offline/source/synthetic `*.test.mjs` checks only;
  it does not boot the app or touch a database.
- App-booting browser suites run one at a time through
  `scripts/qa/test-browser.sh tests/browser/<suite>.mjs` after the existing
  browser-write preparation and preflight. The runner refuses an empty selection.
- Phase 10A's fixed 20-file PHPUnit selection has the dedicated
  `scripts/qa/run-phase-10a-focused.sh` entry point. It accepts no arguments,
  verifies the approved 1,058-entry baseline plus the pinned runner and regression
  guard, validates the 20 required database/QA fields plus only the optional
  `UAT_PASSWORD`/`UIM_QA_SEED_PASSWORD` pair without printing values, unsets that
  out-of-scope pair before any child process, verifies the exact local QA
  container and target, and runs read-only preflight before dispatching the fixed selection to
  `scripts/qa/test-phpunit.sh`. The current identity is
  documented in [`QA_AUTHORIZATION_REQUEST.md`](../QA_AUTHORIZATION_REQUEST.md);
  the prior `69a1bf50…` execution approval no longer applies.
  Fresh owner review/authorization is required; this note and offline checks do not
  authorize a live run. See
  [`QA_AUTHORIZATION_REQUEST.md`](../QA_AUTHORIZATION_REQUEST.md).
  No broad PHPUnit, browser, Batch D, H0, mail/queue, deployment or production
  operation is included.
- `scripts/test-disposable.sh`, `scripts/smoke/async-mail.sh`, and direct browser
  scripts are deprecated. Do not use raw `php artisan test` or direct
  `node tests/browser/*.mjs` for DB-backed acceptance.

### Email notifications (8.11)

See [the implementation record](../EMAIL_NOTIFICATION_IMPLEMENTATION.md). Offline only:
`php vendor/bin/phpunit --no-configuration --do-not-cache-result --bootstrap vendor/autoload.php tests/Unit/MemberEmailTest.php`;
text-only guard: `node --test tests/browser/member-email-source.test.mjs`.
No migration, database-backed test, queue worker, scheduler or SMTP invocation is
authorized by these references; that needs a separate exact-target approval.

### QA database grant preflight

`scripts/qa/preflight.sh` now verifies, before a PHPUnit runner can migrate/reset,
that `SHOW GRANTS FOR CURRENT_USER()` contains exactly global `USAGE` and
`ALL PRIVILEGES` on the exact disposable schema; extra/global/schema-mismatched
grants refuse. This complements the TestCase connection guard and does not make
any run authorized. Offline guards: `QaPreflightGrantContractTest.php` and
`qa-preflight-grants.test.mjs`. The current grant state of retained QA resources
remains unverified until a fresh authorized preflight.

The current `scripts/qa/qa3316-batch-d-functional.py` intentionally has no H0
candidate launch mode. H0 triage must use the separately approved offline
sanitizer process in `docs/H0_FAILURE_TRIAGE.md`, never a candidate rerun or
reverification. Changes to the PHPUnit preflight invalidate old source-pinned
Batch D launcher approvals.

### Batch D functional acceptance (narrow owner-approved scope)

Run only this exact file through the locked PHPUnit runner; it resets only the
disposable `test_uim_qa3316_phpunit` schema and uses array mail. The runner sets its
functional marker only after preflight/locks/reset; do not set it yourself. This is
51-case application-functional acceptance, **not** legacy Batch D witness, grant-
revocation, custody or append-only acceptance.

```bash
(
  set -a; . "$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/credentials.env"; set +a
  export UIM_QA_ROLE=phpunit UIM_QA_PORT="$DB_PORT"
  export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
  export DB_DATABASE="$UIM_QA_PHPUNIT_DB" DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME" DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"
  export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
  export APP_KEY="base64:$(openssl rand -base64 32)"
  export MAIL_MAILER=array UIM_EMAIL_NOTIFICATIONS_ENABLED=false
  UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
    scripts/qa/test-phpunit.sh tests/Feature/BatchDProtectedActionsTest.php
)
```

For owner-controlled execution without sourcing credentials in the caller shell, the
owner must first review the launcher and its pinned runner/preflight sources, then run
this one-time interactive approval in a trusted terminal:

```bash
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py approve
```

After a launcher-source update, the recorded approval is stale. Review the new source,
remove only that old approval record, then repeat the interactive approval:

```bash
/usr/bin/rm -- "$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/batch-d-functional.approved"
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py approve
```

It records a source-pinned approval beside the private handoff and does not open the
credentials file. After approval, the launcher internally verifies the exact Docker
container/loopback binding, consumes the private handoff, and delegates to the same
locked runner. `context` performs preflight plus the no-reset environment diagnostic;
`session` resets only the disposable PHPUnit schema and runs the fixed two-test
authenticated/revoked-session selection; `functional` resets it and runs the exact
51-case file. Output redacts every handoff value. Do not use a mode before the owner
approval prompt succeeds.

```bash
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py context
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py session
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py functional
```

### Non-admin Playwright remediation rerun (prepared, not authorized)

The current source fixes are verified offline only. Do not run the commands below
until the owner provides fresh authorization naming the exact disposable
`test_uim_*` browser-write target, its server UUID/account, the private handoff,
fixture preparation, and the selected non-admin suites. Never substitute
`chs_uim`, `chs_uim_test`, the persistent browser schema, or an unverified target.

1. Prepare the exact disposable browser-write target through the existing guarded
   path (this is the only path permitted to migrate/reset/seed that target):

   ```sh
   scripts/qa/prepare-browser-write.sh
   ```

   For UAT fixture reconciliation, the owner must separately authorize the
   `UIM_QA_ALLOW_BROWSER_WRITE_SEED=1` path and its exact disposable target. The
   seeder reconciles only deterministic UAT rows; it does not authorize a general
   reset or cleanup.

2. Render fulfillment HTML snapshots with the existing approved Feature-test
   infrastructure into a private `/tmp/opencode/...` directory, then run the
   zero-network browser renderer against that same directory:

   ```sh
   mkdir -m 700 /tmp/opencode/uim-ui-<owner-run>
   UIM_UI_SNAPSHOT_DIR=/tmp/opencode/uim-ui-<owner-run> \
   UIM_UI_SNAPSHOTS=1 scripts/qa/test-phpunit.sh tests/Feature/FulfillmentUiTest.php
   UIM_UI_SNAPSHOT_DIR=/tmp/opencode/uim-ui-<owner-run> \
   UIM_UI_ARTIFACT_DIR=/tmp/opencode/uim-ui-artifacts-<owner-run> \
   node tests/browser/fulfillment-ui.mjs
   ```

   The Feature command requires the owner-approved disposable PHPUnit target and
   its runner flags; the browser script never creates, repairs, migrates or resets
   snapshots. The repository's `node_modules/playwright` is used; no `/tmp` package
   or alternate Playwright installation is valid.

3. Only after the exact browser-write authorization and fixture preflight, run the
   non-admin state-changing suites through the guarded runner, one selected suite
   at a time, preserving logs/evidence and stopping on the first unexpected result:

   ```sh
   scripts/qa/test-browser.sh tests/browser/committee-requests.mjs --a1-workspace-only
   ```

   `uat-roles.mjs` currently combines member and admin accounts and therefore is
   not an exact non-admin selection; do not run its combined script under this
   scope. Read-only/source/offline checks do not need live authorization. Admin
   workflows are excluded from this remediation scope.

H5 closeout (22 November): named automated U01–U18 acceptance CLOSED, 18 PASS /
0 FAIL; MariaDB batch 59 tests / 379 assertions PASS. Final U17 evidence remains
outside Git at `/tmp/opencode/h5-uat-contpijjatx0`; all consumed intents/resources
are retained. Source checks are offline only (`simple_mariadb_qa_test.py`,
`h5_browser_uat_test.py`, `h5-form-csrf.test.mjs`, failure-isolation/final-three/U17
source guards). H6 requires separate approval; manual/provider/deployment acceptance
remains open. See `h5-authenticated-uat-results.md` and `h5-git-closeout.md`.
The older preparation/OPEN records below are historical; no new live run is authorized.

Conventional H5 alternative: see [`h5-simple-mariadb-qa.md`](../h5-simple-mariadb-qa.md).
The scoped TestCase patch was approved/applied; the single authorized attempt failed
at the initial Laravel connection (QueryException 2002), before migrations/PHPUnit.
New container stopped; resources/evidence retained. No further live operation without
new approval. Offline:
`python3 -B -m unittest discover -s tests/Unit -p simple_mariadb_qa_test.py -v`.
Do not dispatch old H5 runners or broaden MySQL/Batch D selections.
Latest source-only transport fix removes the simplified runner's `--internal` network
flag and gates database effects on actual running loopback publication and host TCP.
Retained old resources must not be silently removed/reused. The linked report contains
the exact proposed ownership checks/removal procedure and pending one-attempt approval.
Subsequent approved replacement: 54 migrations PASS, 59 tests/378 assertions with one
CHECK-code assertion failure. Exact 3819/4025 correction is now source-prepared.
The report's **current** retained-only rerun supersedes its historical replacement
procedure: new approval must include synthetic PHPUnit-password rotation and scoped
fixture truncation; no migration, resource recreation/disposal or automatic execution.
Latest separately approved retained rerun PASS: 59 tests/379 assertions, 0 failures,
errors or skips; both JSON cases rejected with exact MariaDB 4025. Container stopped;
resources/evidence retained. No further operation authorized. The current H5 report
records the accepted three-file database scope and separate remaining H5/UAT gaps.
Authenticated H5 entry is separate (`h5-browser-uat.py` / `h5-browser-app.php`, native
`h5-authenticated-uat.mjs`; focused offline guard `h5_browser_uat_test.py`). Its one
approved attempt stopped at U04's harness CSRF-meta timeout after U01–U03 PASS.
Do not rerun it, clear its intent/account collision, repair-and-replay, or dispatch the
MySQL browser bootstrap. See `h5-authenticated-uat-results.md` for the retained state,
blocked groups and new approval boundary. Existing MariaDB acceptance is unchanged.

Latest (22 November): one separately approved exact U14/U15/U17 attempt is finished;
U14/U15 PASS, U17 partial (Cancel focus PASS, later stale mobile-filter locator timeout).
Combined retained U01–U18 matrix is 17 PASS/1 FAIL; H5 cannot close. Browser/app/container
stopped and resources/evidence retained at `/tmp/opencode/h5-uat-contpszd4k4m`.
Before any H5 continuation work, read the latest section of
[`h5-authenticated-uat-results.md`](../h5-authenticated-uat-results.md).
`--groups U14,U15,U17` preserves unselected PASS objects; the fixed create-only
final-three intent is consumed. Source guards: `h5-final-three-source.test.mjs` and
`h5_browser_uat_test.py`. New approval is required for correction/execution; preserve
the intent and all evidence. Historical `GET` step labels do not identify locator timeouts.
U17-only source preparation now uses the navbar's existing `[data-filter-toggle]`
hook and accepts exact `--groups U17` with all 17 other groups already PASS. It
authenticates only Admin/CFIM Project Head, preserves prior results and uses a
separate create-only intent; source guards include `h5-u17-source.test.mjs`.
This path has not executed and requires fresh approval; see the H5 report's
source-only correction section for the prepared command and setup scope.
Subsequent approved U17-only attempt PASS: 24 group assertions / 36 with setup,
one group/two actors. Retained/current U01–U18 matrix is 18 PASS; named automated
H5 acceptance can close, not manual/device/engine/deployment acceptance. See the
report's final verification section and `/tmp/opencode/h5-uat-contpijjatx0` evidence.
Browser/app/exact container stopped; prior evidence/resources retained unchanged.
The U17 intent is consumed; no further execution is authorized. Production stays NO-GO.

H5 MariaDB (22 November, Part 2): only the fixed synthetic `rehearse()` coordinator
is integrated. `main()` refuses all non-status commands; H5 preboot refusal and
MySQL/Batch D paths stay unchanged. Focused offline checks only:
`python3 -B -m unittest discover -s tests/Unit -p 'h5_*test.py' -q` and
`node --test tests/browser/h5-mariadb-wrapper-source.test.mjs` (no browser; disabled
wrapper subprocesses only). The coordinator visits private fixture paths, locks,
consumes test approvals, checks identities/grants and journals simulated steps;
it cannot execute Docker/SQL/PHPUnit. Do not substitute live observations, credentials
or private handoffs into fixtures, adopt their receipts as runtime evidence, or enable
an adapter. Trust/custody remains unresolved; see
[`phase8-h5-mariadb-preflight.md`](../phase8-h5-mariadb-preflight.md).

H5 post-review journals deliberately refuse disk-only terminal receipts: a successful
same-process file+directory-fsync acknowledgement is required. Restart/fork adoption
is disabled; there is no recovery-clear/replay path. Durable recovery remains OPEN.
`h5_post_review_test.py` adds deterministic journal-fault and attachment-NetworkID
regressions to the focused Python command above; no live adapter is authorized.

H5 Stage A adds `h5_trust_test.py` to that same focused selection. Its standalone
`h5_trust_contracts.py` module models v2 signatures, default-denied providers and
synthetic state/observation boundaries; every result denies execution authority.
It supplies no live issuer, durable independent store or provider installation path.
See the Stage A section of the H5 preparation document before v2/Stage B work.

Latest Option B transport contract: native Docker MySQL/X ports remain unbound;
the fixed UID-1000 `uim-option-b-3315.service` host relay owns the only
127.0.0.1:3315 listener, with fixed `.1 -> 172.30.90.2:3306` upstream. Private state
pins the invocation/PID/start ticks and `/usr/bin/socat1` canonical device/inode.
The 600-second, no-restart transient service must have >330 seconds left before a
300-second PHP child (including its owner prompt); rechecks refuse drift/loss, never
retry an ambiguous write. Native mappings, probe units, wildcard/extra listeners and
network/DNS/resource substitutions refuse. SQL/TTY/source/shared-lock/Feature gates
stay unchanged. This source amendment does not activate a service or authorize DB
access. See [the consolidated report](../uim-remaining-work-progress.md) for current
source review, offline verification and the next separate live approval packet.

Option B source preparation is separate from the externally authorized workflow:
[`phase8-option-b-local-qa.md`](../phase8-option-b-local-qa.md). The fixed local
`scripts/qa/local-qa.sh` runner requires real-terminal owner consent, the exact new
Option B schema/account/container/volume and loopback 3315, private inputs, source/
schema-load checks and the shared exclusive lock. Only source/offline verification
is authorized now. `batch-d`/`portal` remain refused; their finite case-schema/app
integration still needs implementation review. Do not replace the Feature gate or
reuse the strict-launcher token, Batch A runner, production inputs or historical QA.

Latest Batch D preparation: `tests/Feature/BatchDProtectedActionsTest.php` is **unarmed**
and not approved for execution. Its createApplication() always refuses before parent/
app boot; do not remove the gate or use an environment flag/default reset suite. The
Batch A non-reset runner still permits only its original two files. A new separately
authorized exact test-application/harness integration is needed later, not implemented
by this preparation. Only PHP -l/Pint and text-only `batch-d-preparation-source.test.mjs`
are permitted against that Feature file now. No PHPUnit Feature discovery/listing/run.
The [B4 results](../phase8-b4-implementation-results.md) include 27 methods/51 intended
cases, remaining coverage and the rendered-portal checklist; the
[Batch D operator handoff](../phase8-b4-batch-d-operator-handoff.md) records the
reviewer, target, provisioning, commands, effects and recovery placeholders. It is not
an approval. Pure/static/offline checks do not establish HTTP/CSRF/DB/storage/actual
portal acceptance; authenticated browser GETs may write sessions/personal roots and
need isolated-QA approval too.

Post-A-7 consolidation (18 November 2026): the A-7 `max_id=8` acceptance guard was
ephemeral (`/tmp/opencode/a7-live.sh`), not repository code. Repository witness and
recompute code already distinguish `max_id` (last id) from `count` (row count). The
offline regression is `Qa3316AuditWitnessTest::test_non_contiguous_ledger_ids_use_the_last_id_as_max_not_the_row_count`
(ids `1,3,5,7,8,9,10,14`; count 8, max 14; forged `max_id=count` refused). Batch D does
not need the Batch A `test_uim_qa3316_audit` schema or ledger before A-8; it creates its
own `test_uim_qa3316_batchd_cNN` schemas/accounts on the same isolated 3316 container.
A-8 and Batch D are independent; A-8 may be folded into the Batch D cleanup/disposal
window. See [post-A-7 consolidation](../phase8-10-post-a7-consolidation.md).

E0 Batch D offline preparation (18 November 2026): the 51-case manifest, per-case isolation,
grant lifecycle, retry rules, runner/witness split and unapplied arming patch were reviewed.
Final pre-arming source fingerprint is
`dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6`, measured after the
applied Q-9 instance-lock patch, the E0 witness/contract/preservation source changes, the
R-E0-6 event-contract correction and the 19 November custody/preservation apply-mode
dispatcher correction; it is not a replacement for accepted A-6/A-7 source-v5.
Q-6/Q-9/Q-10/Q-12/Q-14/Q-15 are owner accepted (18 November); the Q-9 patch is applied and
the 17 targeted lock tests pass. The final independent E0 review passed on 19 November after
correcting case 12/42 event contracts; case 43 was verified unchanged.
`scripts/qa/prepare-batch-d-custody.sh` is the dry-run-first root action for the separate
owner UID/directories; it was not applied because this host has no non-interactive root and
only the runner UID. Witness collection is prepared through `pdoQuery(PDO)` and the private
window procedure, but `connect()` still refuses. Durable witness-document preservation is
prepared in `scripts/qa/preserve-batch-d-witness.sh`; it is not applied. Event contracts are
prepared for the 21 positive-event cases; the other 30 are **NOT VERIFIED** for completeness.
The consolidated decision package, E1–E3 windows and exact authorization scope are in
[E0 readiness](../phase8-10-e0-readiness.md); the witness window is in
[witness window](../phase8-10-batch-d-witness-window.md). Batch D remains unarmed and no live
operation is authorized.

Phase 8.10 A-3 preparation: [A-3 execution readiness](../phase8-10-a3-execution-readiness.md)
is the single provisioning checklist (target, host/routing, lock, evidence, handoffs,
rollback, next live step). `scripts/qa/qa3316-a3-provision.php`
(`Qa3316A3Provision`) is a pure, non-executing contract module: no entry point (exit 2),
no PDO/Docker/`getenv()`/file writes. It asserts the inherited exclusive 3316 instance
lock identity, fresh-target and collision refusal, the profile-adopted account host,
the five exact stage-1 statements, two separate private handoff field contracts, the
empty exact post-state and a durable hash-bound evidence receipt with no cleanup.
Offline guard: `php vendor/bin/phpunit --no-configuration --do-not-cache-result
--bootstrap vendor/autoload.php tests/Unit/Qa3316A3ProvisionTest.php`. Always pass
`--do-not-cache-result`: `vendor/bin/.phpunit.result.cache` is inside the source-v3
manifest, and a cached run rewrites one measured hash. A-3 is not authorized; the
instance-lock integration patch is applied, but A-3 itself remains unauthorized and Batch D stays unarmed.
A-5 (unarmed, source only): `scripts/qa/qa3316-a5-baseline.php` (`Qa3316A5Baseline::ARMED = false`)
and `scripts/qa/qa3316-a5-launch.sh` (refuses first); arming only via
`docs/patches/phase8-10-a5-arming.patch` after review
([package](../phase8-10-a5-review-package.md)). Offline guards: `Qa3316A5BaselineTest.php`
(same PHPUnit flags) and `node --test tests/browser/a5-baseline-source.test.mjs`.
A-7 witness modes `witness-post-run`/`witness-post-verify` live in the same module; they were used by `UIM-QA-A7-20261118-01` and remain owner-gated for any future run.
The order for A-3 … A-8 is in [the Batch A execution plan](../phase8-10-batch-a-execution-plan.md).

Batch C completion adds pure Unit `ProfilePhotoChangeTest.php`, `BatchCStateTest.php`,
`AuthorityDeltaTest.php`, `ProtectedCommandLifecycleTest.php`, `ProtectedDenialTest.php`
(vendor autoload/--no-configuration only) and source-only
`tests/browser/b4c-completion-source.test.mjs`. Combined: 143 pure/802 assertions,
136 Node and 21 offline Chromium checks PASS. Fake PDO/query/storage boundaries create
no connection and do not prove transactional or rendered-portal acceptance. Existing
Feature success fixtures need gated adaptation/extension, not weakened assertions.
No migration/UAT/DB/HTTP runner permission is implied by these checks.

6 November source continuation: [B4 results](../phase8-b4-implementation-results.md)
record Batch B complete-source/C partial/B3 source-verified coverage. Focused pure
tests are `tests/Unit/ActorStepUpTest.php`, `ProtectedActionEventsTest.php`,
`MemberAssignmentDeltaTest.php`, `ProtectedGrantStateTest.php` (same Unit directory),
vendor autoload + --no-configuration only, no app boot. `node --test
tests/browser/protected-actions-source.test.mjs` is source-only;
`node tests/browser/protected-actions-ui.mjs` runs offline Chromium against synthetic
DOM/real editor JS and aborts all network requests. It never invokes bootApp/UAT/DB.
These are not database/HTTP/real portal acceptance. Do not run other browser harnesses
that provision/reset/connect to DB under the current source-only authorization.

Phase 8.9 owner decision selects [fresh QA preparation](../phase8-b4-fresh-qa-environment-plan.md).
Historical recovery/update/start packets are superseded, not approved operations;
leave all historical services/credentials/volumes and 3314 untouched. Exact 3315
support is implemented and independently source-reviewed PASS for that amendment.
The historical source-v3 digest is superseded by the 6 November scoped synthetic-provider/
direct-Migrator source; see [readiness evidence](../phase8-b4-fresh-qa-readiness-evidence.md).
All migration bytes/production initialization stay unchanged. The definitions-only
52-path/hash baseline library refuses schema dumps/loaders/path drift and uses a
minimal bare-container contact scope with no real fallback. It has no execution-token
issuer. The narrow `scripts/qa/fresh-qa-launch.sh`/`fresh-qa-launcher.py` entry is
source-check-only; `apply-baseline` refuses before source reads, locks, private inputs or
PDO because no external approval verifier/issuer exists. No source-only helper
invocation authorizes bootstrap.
Pure `tests/Unit/FreshQaBaselineSourceTest.php` and `tests/Unit/fresh_qa_launcher_test.py`
use vendor autoload/--no-configuration, never application boot/PDO. Independent review,
fresh source-v3/runtime attestation and reviewed target/grant/empty-schema/shared-lock/
approval launcher integration remain gates.
Confirmed launcher-defect correction requires isolated Laravel `strict=true`, no
`modes` key, exact six MySQL 8 session modes (including ONLY_FULL_GROUP_BY), explicit
`+00:00` session/global time-zone and utf8mb4/utf8mb4_unicode_ci. The library checks
effective session state and an empty schema before repository writes. Offline
observation comparisons also require event_scheduler OFF, local_infile 0 and separate
container/network/sole-loopback-publication evidence. Supplied envelopes are not
authenticated attestations; the external verifier/issuer remains absent. Constructor
visibility/reflection are not security boundaries. See the current
[focused correction](../phase8-b4-fresh-qa-readiness-evidence.md#6-november-2026--confirmed-launcher-defects-remediated-source-only)
for exact fields and remaining runtime acceptance gates. Production config/migrations
are unchanged; `apply-baseline` and Batch D remain unarmed.
Preparation and port support grant no service,
secret generation, bootstrap/baseline/migration or DB-test execution authority.

PHP tests:

- Current safety overlay: database-backed tests need fresh exact authorization,
  disposable-target identity/config/grant preflight and the shared exclusive lock.
  Default suites use `scripts/qa/test-phpunit.sh` (reset). Do not invoke older raw
  PHPUnit/existing-schema commands below as authority. The narrowly approved Batch A
  non-reset source path is `scripts/qa/test-security-audit.sh`; only the fixed ledger
  migration and two foundation files, no folder setup/cleanup. Current verified Batch A
  status (18 November 2026): fresh A-8 `UIM-QA-A8-20261118-01`, A-3
  `UIM-QA-A3-20261118-01`, A-4 `UIM-QA-A4-20261118-01`, A-5
  `UIM-QA-A5-20261118-01`, and A-6 `UIM-QA-A6-20261118-02` PASS on source-v5
  `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at commit `75e3926`
  with fresh baseline `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`.
  A-6 applied 53 migrations, 15 CHECK constraints, 8 ledger rows and 20 fixture users;
  22 tests / 115 assertions passed with 0 failures/errors/skips. Evidence:
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261118-02`. A-7 `UIM-QA-A7-20261118-01` PASS on
  the same source-v5: stage-2 runner grants `SELECT, INSERT, UPDATE, DELETE`; post-run
  digest `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e`; `verify-existing`
  22 tests / 115 assertions, 0 failures/errors/skips; post-verify 16 ledger rows with the
  earlier 8 unchanged (prefix), growth only; evidence
  `/home/joed/uim-qa-evidence/UIM-QA-A7-20261118-01`. Historical A-6 `-01` (feature-test
  qualified-update failure), `-02` (CHECK validation), `-03` (ledger already present),
  and `-04` (`_utf8mb4` CHECK validation) refusals remain preserved. Batch D remains
  unarmed; `deployment_append_only` remains **NOT VERIFIED**.
  Unsupported syntax still fails closed.
  **Credential boundary:** the agent may invoke an already-approved isolated runner
  that opens and consumes its own private handoff internally; do not read, copy, print,
  hash, grep, log or reproduce that handoff. Protected handoff, independent baseline/
  source/migration digests, current approval id/window and instance lock remain
  required. Details and future commands: [B4 report](../phase8-b4-implementation-results.md).
  Pure guards use `node --test tests/browser/security-audit-qa-source.test.mjs`; no app/DB boot.

- Batch A remediation supersedes bare bash/direct PHP examples: only
  `/bin/bash -p scripts/qa/test-security-audit.sh <separately-approved-mode>` from a
  trusted clean OS launcher is supported. The agent may invoke that runner under a
  current exact approval; the runner, not the agent, reads the private handoff.
  Isolated Python and the fixed no-ini PHP wrapper/bootstrap verify startup and the
  source inventory before autoload; actual partial_revokes semantics control
  escaped/literal grant interpretation. Handoff, fresh independent runtime/target/
  baseline/grants and exact invocation approval remain required. Neither mode is
  read-only; A-5 and A-6 were launched under their own approvals. The current A-6 `-02`
  run passed with the counts above; no new run is implied by this guide. A-7 completed
  as `UIM-QA-A7-20261118-01`; no further run is implied.

  The source fingerprint hashes all regular files in the approved roots, including the required
  extensionless `vendor/phpunit/phpunit/phpunit`. Its integrity-only dispatch checks
  startup/source before handoff access, without Composer/app/PDO. The shared lock
  still precedes live checks; full-map revalidation precedes migration and PHPUnit
  include. This dispatch is not an evidence collector or execution authorization.
  Source-v5 was accepted for A-6 and A-7; A-7's post-run digest was separately approved.

- `phpunit.xml` declares `tests/Unit` and `tests/Feature`. `composer test` runs
  both through the locked/preflighted disposable-target runner and excludes only
  the separately armed `batch-d-prepared` Batch D class.
- Pure Unit selections with no app boot/PDO may use the documented
  `--no-configuration --bootstrap vendor/autoload.php` command. Do not use raw
  `php artisan test` or `UIM_TEST_EXISTING_SCHEMA=1` as a shortcut.
- Authorization changes should include the policy, route boundary, and UAT
  fixture tests; `UatAuthorizationTest` is the role/scope matrix.
- `DocumentWorkflowTest` covers the approval workflow and sharing guards;
  `tests/browser/document-workflow.mjs` covers the rendered flow.
- `AllCommitteeActivationTest` covers all ten configured committee keys,
  Project Head submission → assigned Committee Member review → Facilitating
  Officer decision, isolation, separation of duties, expiry, demo guards, and
  admin readiness.
- `FolderDmsTest` covers private roots, shared grants, IDOR, cycles/depth,
  archived destinations, count leakage, upload abuse, stale tabs, move
  preservation, concurrent-move losers, and transaction rollback.
- `FrontendConventionsTest` guards Blade image, lazy-section, and font rules.

Browser tests:

- `tests/browser/documents-style-audit.mjs` is a separate opt-in existing-local-app
  check: `UIM_LOCAL_UI_CHECKS=1 UIM_CHROMIUM_PATH=/usr/bin/chromium node tests/browser/documents-style-audit.mjs`.
  It does not boot/reset/seed, blocks non-GET requests except normal demo login,
  and checks full Laravel layouts, cards, menus, filters and other portal pages.
  Default scope is the existing demo admin. Set `UIM_AUDIT_MEMBER_ROOT_CONFIRMED=1`
  only after a fresh read-only check confirms the demo CFIM member's personal root
  exists: member Documents GETs can provision a missing root. Evidence defaults
  to `/tmp/opencode/documents-live-style-*`. See the Documents shared-style audit.

- `tests/browser/README.md` describes the loopback harness. `bootApp()` has no
  legacy destructive path: it refuses unless `UIM_UNIFIED_QA=1` (guarded by
  `scripts/qa/test-browser.sh`) or the explicitly authorized Phase 2 target is
  exact, and it only serves an already-migrated target. Destructive artisan
  commands accept only a disposable `test_uim_*` schema; `chs_uim` and
  `chs_uim_test` stay protected regardless of credentials, ports or reset flags.
  It does not use `.env`.
  The JavaScript helper also refuses Unified QA resets with manually supplied
  flags; resets belong only to the separately authorized
  `scripts/qa/prepare-browser-write.sh` lock/preflight path. Offline regression:
  `node --test tests/browser/harness-safety-source.test.mjs`.
  Batch A1's proposed focused selection is
  `scripts/qa/test-browser.sh tests/browser/committee-requests.mjs --a1-workspace-only`
  on a separately approved `browser-write` target, never the persistent browser
  schema. It retains workflow writes and excludes the broader member-provisioning
  check; this is not an execution approval. Preparation/fixture blockers are in
  `docs/reports/batch-a1-qa-preparation.md`; the pure mocked navigation/source guard
  is `tests/browser/request-workspace-navigation.test.mjs`.
  A1 no-op migration reconciliation has a separate, source-prepared
  `prepare-browser-write.sh --a1-noop-migration` mode: exclusive instance lock,
  fixed target and source-pinned single migration, no reset/seeding or general
  migration fallback. The default preparation path remains shared. No live
  execution is authorized by these notes. Offline guards:
  `a1-noop-migration-source.test.mjs`, `browser-write-seed-source.test.mjs`,
  `qa-instance-lock.test.mjs`; details/limits are in the A1 preparation report.
- Host requirements are Node 18+ and Chromium (Playwright); `Dockerfile.browser`
  adds PHP 8.5, GD, MySQL, Node 25, and Chromium.
- `npm run test:browser` runs the offline/source/synthetic `*.test.mjs` checks;
  it never boots the app. For an app-booting script use the existing guarded
  entry point with one explicit selection:
  `scripts/qa/test-browser.sh tests/browser/<suite>.mjs`.
- The `npm run test:browser:full`, `test:browser:folders`, and `test:responsive`
  raw app-boot aliases are retired. `test-browser.sh` refuses empty selections.
  Run `php artisan up` if maintenance is left on.
- Do not run the stock browser scripts when destructive migrations are
  prohibited. For Google Forms public navigation,
  `node tests/browser/google-forms-local-smoke.mjs` starts a read-only local
  HTTP smoke server, without migrations, seeds, or real Google submissions.
- `node tests/browser/all-committee-workflow.mjs` exercises all ten committees
  end-to-end and checks 320/390/768/1440 px plus admin readiness. Through the
  guarded runner it requires an already-prepared disposable target; the harness
  never resets a schema. Prepare fixtures only through the authorized runner.
- The live folder coverage remains `tests/browser/folder-dms.mjs`; run it through
  `scripts/qa/test-browser.sh tests/browser/folder-dms.mjs` against the prepared
  disposable target. It covers folder creation, breadcrumbs, uploads, movement,
  grants, cross-committee invisibility, history, admin filters and responsive sizes.
- `tests/browser/accessibility-responsive.mjs` audits representative public,
  member, and admin pages at 360/768/1440 px, accessible names, image `alt`,
  keyboard focus visibility, and `prefers-reduced-motion`; see
  [QA_ACCESSIBILITY.md](../QA_ACCESSIBILITY.md) for the run command and the
  manual screen-reader/zoom checklist.
- `tests/browser/metrics-popovers.mjs` is an opt-in read-only audit against an
  already-running local app. Set `UIM_LOCAL_UI_CHECKS=1`; optional
  `UIM_BASE_URL` and `UIM_CHROMIUM_PATH` override the defaults. It does not boot,
  reset or seed, and blocks every non-GET request except demo login. It checks
  one-row KPI grids, info/help bounds, chart tables, and dropdown exclusion at
  390/768/899/900/901/1024/1440 px for the demo roles.

Offline storage smoke (does not connect to an application database):

```sh
bash scripts/smoke/documents-storage.sh          # cross-process documents disk
DOCUMENTS_DISK=s3 bash scripts/smoke/documents-storage.sh
```

The old standalone `async-mail.sh` and `test-disposable.sh` scripts now refuse
before database/mail effects. Contact mailable queueing and the database worker
are covered by `ContactTest` and `MemberEmailWorkflowTest` through `composer test`.
Those Feature cases still need protected runtime acceptance. For real SMTP, worker,
race, and concurrent-user verification, follow
[STAGING_VERIFICATION_RUNBOOK.md](../STAGING_VERIFICATION_RUNBOOK.md) (no
authorized staging target exists in this repository, so those remain NOT
VERIFIED).

UAT:

- Use `php scripts/uat.php check`, then `seed`, then `serve` (testing,
  `chs_uim_test`, isolated sessions/cache/storage, fictional seeder accounts).
- `seed` runs `UatTestSeeder` then `DemoCommitteeSeeder`. The demo seeder is
  guarded by testing + `chs_uim_test` + `committees.allow_demo` + a 16+
  character private UAT password, and is idempotent. It creates 33 demo users,
  32 assignments, and 20 demo authorities; it is never a production seeder.
- Never document the generated password. Reseed and clear sessions/cache afterward.

## Commands

Initial setup:

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
npm install
npm run build
```

Daily verification:

```sh
composer test
vendor/bin/pint --dirty --format agent
npm run test:browser       # offline/source/synthetic checks only
```

Development/browser:

```sh
composer run dev
npm run dev
scripts/qa/test-browser.sh tests/browser/<one-live-suite>.mjs
docker build -f Dockerfile.browser --tag docu-repo-browser .
docker run --rm docu-repo-browser
```

Verified custom commands:

```sh
php artisan google:check
php artisan admin:create <email> --name=<name> --admin-role=<adviser|executive> --admin-position=<president|vp_internal|vp_external>
php artisan documents:prune-orphans --dry-run
# Prune is batched (--chunk=1000) and only considers files last modified at
# least --older-than days ago (default 1); pass --older-than=0 to allow
# just-written files. Always dry-run first.
php artisan shares:expire
php artisan uat:check
php scripts/uat.php check
php scripts/uat.php seed
php scripts/uat.php serve
php artisan db:seed --class=DemoDataSeeder --no-interaction
php artisan demo:remove --force
```

Demo data is localhost-dev only: it needs `DEMO_PASSWORD` (min 8 chars) in
local `.env` (see `docs/demo/DEMO_WALKTHROUGH.md`), refuses other environments and
databases, never modifies existing rows, and tracks created rows in a
gitignored manifest for `demo:remove`.

Use `--help` before destructive or environment-specific commands. Never run
UAT seed/reset behavior against the development database.
