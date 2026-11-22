# QA Workflows and Commands

Part of the [agent guide](../../AGENTS.md) (§9 QA Workflows, §10 Commands).
Read [AGENTS.md](../../AGENTS.md) first.

## QA workflows

H5 closeout (22 November): named automated U01–U18 acceptance CLOSED, 18 PASS /
0 FAIL; MariaDB batch 59 tests / 379 assertions PASS. Final U17 evidence remains
outside Git at `/tmp/opencode/h5-uat-contpijjatx0`; all consumed intents/resources
are retained. Source checks are offline only (`simple_mariadb_qa_test.py`,
`h5_browser_uat_test.py`, `h5-form-csrf.test.mjs`, failure-isolation/final-three/U17
source guards). H6 requires separate approval; manual/provider/deployment acceptance
remains open. See `h5-authenticated-uat-results.md` and `h5-git-closeout.md`.
The older preparation/OPEN records below are historical; no new live run is authorized.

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

- `phpunit.xml` declares `tests/Unit` and `tests/Feature` suites.
- Feature tests use MySQL `chs_uim_test` unless a browser helper creates its
  own environment.
- Start with `php artisan test --compact tests/Feature/<RelevantTest>.php`.
- If schema resets are prohibited, use `UIM_TEST_EXISTING_SCHEMA=1` against an
  already provisioned, empty `chs_uim_test` schema. `tests/TestCase.php` skips
  RefreshDatabase migrations and rejects migration/wipe commands in this mode;
  tests still use rollback transactions. Do not use DatabaseMigrations suites.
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

- `tests/browser/README.md` describes the loopback harness; the shared
  `bootApp()` targets MySQL `chs_uim_test` with a *destructive* `migrate:fresh`.
  Run it only against an **isolated** MySQL (the MySQL 8.0 container, overriding
  `BROWSER_DB_HOST`/`BROWSER_DB_PORT`/`BROWSER_DB_USERNAME`/`BROWSER_DB_PASSWORD`),
  never the shared `chs_uim_test` used by the PHP suite. It does not use `.env`.
- Host requirements are Node 18+ and Chromium (Playwright); `Dockerfile.browser`
  adds PHP 8.5, GD, MySQL, Node 25, and Chromium.
- Use `npm run test:browser`, `npm run test:responsive`, or an individual
  `node tests/browser/<name>.mjs`. Run `php artisan up` if maintenance is left on.
- Do not run the stock browser scripts when destructive migrations are
  prohibited. For Google Forms public navigation,
  `node tests/browser/google-forms-local-smoke.mjs` starts a read-only local
  HTTP smoke server, without migrations, seeds, or real Google submissions.
- `node tests/browser/all-committee-workflow.mjs` exercises all ten committees
  end-to-end and checks 320/390/768/1440 px plus admin readiness. Like the other
  bootApp scripts it **wipes** the guarded test database; reseed UAT afterward
  with `php scripts/uat.php seed`.
- `npm run test:browser:folders` (or `node tests/browser/folder-dms.mjs`) covers
  folder creation, breadcrumbs, upload-to-folder, document movement, shared
  grants, cross-committee invisibility, scroll-preserving folder history,
  admin All-documents filtering, and 320/390/768/1440 px. It also wipes the
  guarded test database; reseed UAT afterward.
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

Smoke scripts (non-destructive; refuse production):

```sh
bash scripts/smoke/documents-storage.sh          # cross-process documents disk
DOCUMENTS_DISK=s3 bash scripts/smoke/documents-storage.sh
bash scripts/smoke/async-mail.sh                 # enqueue -> real queue:work -> assert
```

`scripts/smoke/async-mail.sh` and `scripts/test-disposable.sh` create and drop an
allowlisted `test_uim_*` schema; they never touch `chs_uim` or `chs_uim_test`.
For real SMTP, worker, race, and concurrent-user verification, follow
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
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
php artisan route:list --except-vendor
php artisan config:show app.name
composer show --direct
```

Development/browser:

```sh
composer run dev
npm run dev
npm run test:browser
npm run test:responsive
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
