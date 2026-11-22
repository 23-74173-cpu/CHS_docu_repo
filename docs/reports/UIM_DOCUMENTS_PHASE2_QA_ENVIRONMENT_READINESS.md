# UIM Documents Workspace Phase 2 — QA Environment Readiness

**Assessment date:** 2026-10-31
**Initial verdict: APPROVAL REQUIRED. Current execution status: PARTIALLY PROVISIONED; acceptance remains BLOCKED/PARTIAL.**
**Boundary:** A subsequent explicit authorization permitted a new Phase 2-only Docker container/volume. The current execution created only those dedicated resources, the named Phase 2 schema, and its scoped account; migrations and synthetic fixture setup were attempted solely against that target. Existing 3311 resource and retained Phase 1 data were not reused or modified.

## 1. Existing infrastructure findings

- `AGENTS.md` prohibits writes to `chs_uim` / `chs_uim_test`, preserves retained QA fixtures, and requires fail-closed identity checks. `UIM_DOCUMENTS_WORKSPACE_PHASE2_QA_REPORT.md` records that the Phase 1 disposable schema is retained and must not be touched by rollback or mutation tests.
- The prior isolated MySQL installation is container `uim-mysql-personal-folder-fresh`, image `mysql:8.0.45`, previously bound only to loopback `127.0.0.1:3311`. It is currently stopped (Docker inspection); port 3311 is not available. Prior reports identify a schema-scoped `uim_verify@%` account and MySQL 8.0.45. The current container environment includes secrets, which were not disclosed or used.
- The Phase 1 retained schema is `test_uim_workspace_phase1_20261030`; it is explicitly excluded from Phase 2 provisioning/testing. The stopped container’s current server/schema state is **not currently verifiable** until separately authorized startup and read-only identity checks.
- `phpunit.xml` points at `chs_uim_test` by default. `tests/TestCase.php` rejects destructive-test database names outside `test_uim_*`, but does not require `UIM_TEST_DISPOSABLE_DB`; without that variable it falls back to `chs_uim_test` for non-destructive traits. Use the stricter `scripts/test-documents-disposable.sh` pattern, not direct `artisan test`.
- `scripts/test-documents-disposable.sh` already verifies explicit DB environment, PDO identity, Laravel resolved connection, server/schema/account/version, and protected names. However, it is pinned to the Phase 1 schema and port 3311, and its tests use transactions. Do not run it against the retained schema.
- `scripts/test-disposable.sh` creates/drops a schema through Laravel’s configured testing connection (`chs_uim_test`) and then migrates/tests a disposable name. It is not suitable for this task because even its administrative CREATE/DROP path touches the protected default database.
- `tests/browser/lib/app-server.mjs` defaults to `chs_uim_test`, requires that exact DB, and runs `migrate:fresh`. Its destructive guard also only allows `chs_uim_test` + `testing` + `chs_test`. It must not be run or bypassed for Phase 2.
- `UatTestSeeder` is hard-bound to `chs_uim_test`, with a live DB check. `DisposableWorkspaceQaSeeder` is hard-bound to the Phase 1 schema, requires explicit seed authorization, and checks the prior 51-migration baseline. Neither seeder is appropriate for the new schema without reviewed Phase 2-specific support.
- No Docker Compose file was found in the inspected project paths. Docker currently shows unrelated app/test containers; those are not authorized Phase 2 test targets.

### New independently authorized environment — 2026-10-31

- The user subsequently authorized a fresh container `uim-mysql-phase2-qa`, MySQL `8.0.45`, dedicated volume `uim-mysql-phase2-qa-data`, schema `test_uim_workspace_phase2_20261031`, schema-scoped QA user, and loopback endpoint `127.0.0.1:3312`; the existing port-3311 container was expressly excluded.
- Confirmed the exact name, volume name, and port were free before provisioning. Created the dedicated volume and container with `--restart=no`, only `127.0.0.1:3312:3306` exposure and a separate root secret file outside the repository (`/tmp/opencode/uim-phase2-root-secret`, mode 0600). The first startup attempt failed because a directory mount was missing; that failed container was removed and recreated on the same new volume after generating the secret file. No existing volume was removed or changed.
- Verified live server: container ID `293be97974205e3bf34fdb761578147c4f0eb941e46b8e056a87206bc34193f7`, image `mysql:8.0.45`, MySQL `8.0.45`, server UUID `d3a361cc-d514-11f1-a6fb-ca58c11b70b6`, host loopback `127.0.0.1:3312`, internal port `3306`, volume `uim-mysql-phase2-qa-data`. Initial schema inventory contained only MySQL system schemas.
- Created only `test_uim_workspace_phase2_20261031` and `uim_phase2_qa@%`; read-only grant inspection showed `USAGE ON *.*` plus `ALL PRIVILEGES` restricted to the named Phase 2 schema. The post-provision inventory contains system schemas plus only that Phase 2 schema. No protected, unrelated, or Phase 1 schemas exist on the new instance. Credentials are private files under `/tmp/opencode`, not repository files or report text.
- The prior-existing 3311 container was left untouched after the explicit move to a new instance; no further operations were sent to it.
- Added `scripts/test-documents-phase2-disposable.sh` (Phase 2-only target, explicit opt-in, direct PDO and Laravel bootstrap/live-identity checks, no DB create/drop; migrations require separate `UIM_ALLOW_PHASE2_MIGRATIONS=1` and `UIM_ALLOW_PHASE2_BROWSER_RESET=1`, seeding requires `UIM_ALLOW_PHASE2_SEED=1`) and `scripts/test-documents-phase2-safety-test.sh`. Its negative preflight checks reject 13 unsafe configurations before Artisan.
- Added `database/seeders/Phase2WorkspaceQaSeeder.php` for synthetic CFIM/CHEAR members, adviser admin, committee roots/nested/home folders, mixed-extension document fixtures, share and pin fixtures, with exact target/server/schema/storage checks. The seeder completed on the dedicated schema; read-only aggregation verified all three role/committee records, 52 migrations, five documents, and 15 folders. The focused PHPUnit run executed 108 tests / 802 assertions and reported 10 failures; this is an observed non-pass. See current audit report for failure details.
- Browser support was added as an explicit Phase 2 branch in the shared helper while leaving the existing `chs_uim_test` guard path present. Attempts uncovered two discrete preflight/setup issues: Laravel interprets an empty `APP_CONFIG_CACHE` override as the app base path, and the browser helper initially omitted the explicit seed opt-in required by the Phase 2 seeder. The helper now uses a scratch config-cache path and supplies the seed authorization only for the Phase 2 browser target. A later migration attempt reached the correct Phase 2 database and failed mid-migration; the latest retry after these corrections was still running at the last update. Review its result before reporting any browser outcome.
- Fresh screenshots are targeted to `/tmp/opencode/qa-audit/documents-workspace-phase2/` (outside the repository, mode restricted); screenshot files and an evidence manifest have not yet been confirmed.

### Authorized execution preflight — 2026-10-31

- Recorded worktree status before operations: only the two existing untracked reports `UIM_DOCUMENTS_PHASE2_QA_ENVIRONMENT_READINESS.md` and `UIM_DOCUMENTS_WORKSPACE_PHASE2_QA_REPORT.md`; preserved unchanged.
- Started only the authorized existing container `uim-mysql-personal-folder-fresh`. Verified container ID `dc17d3d1c1d4cce77ba44c413a27307891bc0330bc04e43388bf78d45dec474b`, image `mysql:8.0`, running, restart policy disabled, existing volume retained, and TCP binding exactly `127.0.0.1:3311`.
- Read-only root identity query returned MySQL `8.0.45`, internal port `3306`, server UUID `f3ffb8c5-d44e-11f1-85ee-1e3e9c99e301`. Schema inventory shows `test_uim_workspace_phase1_20261030` plus additional pre-existing schemas: `test_uim_folder_integrity_20261030`, `test_uim_personal_folder_fresh`, `test_uim_release_safety_20261030`, `test_uim_release_safety_fix_20261030`, `uim_folder_acceptance_20261030`, `uim_folder_legacy_pre_20261030`, `uim_folder_legacy_rehearsal_20261030`, and `uim_legacy_rehearsal_20261030`. The two protected names `chs_uim` and `chs_uim_test` are absent. The proposed Phase 2 schema is absent.
- Read-only `SHOW GRANTS` shows `uim_verify@%` has pre-existing schema-level grants on several existing schemas, including the retained Phase 1 schema; it has no grant for the proposed Phase 2 schema. No credentials were printed, read, changed, or supplied to a client.
- **STOP:** the approved plan preferred confirming the Phase 1/protected boundary and allowed co-resident data only with explicit approval. Because this MySQL instance also contains multiple acceptance, legacy, and rehearsal schemas not included in the authorization, their data classification is unknown. No table/row contents were queried, and no schema/account/grant/migration/seeder write was attempted. The added schemas may be unrelated retained QA or sensitive legacy data; absent names alone are not proof of disposable ownership.
- User clarification is required whether this existing instance is authorized for Phase 2 use despite those extra schemas, or whether a fresh MySQL container/volume is preferred. Safest option: approve a new isolated MySQL container/volume and least-privilege credential channel, then provision only the Phase 2 schema there. Alternatively provide written confirmation that every listed co-resident schema is disposable and explicitly authorize co-residency. Do not proceed on the current authorization alone.

## 2. Proposed Phase 2 database identity

Proposed schema name only (not created or authorized):

```text
schema: test_uim_workspace_phase2_20261031
engine: MySQL 8.0.45
host: 127.0.0.1
port: 3311 (proposed existing dedicated MySQL endpoint; currently stopped)
application DB account: uim_verify (schema-scoped least-privilege grant)
environment: APP_ENV=testing
```

This proposal is conditional: start/reuse the isolated MySQL container only after authorization; first verify its container ID/image/loopback-only binding and live `DATABASE()`, `CURRENT_USER()`, `VERSION()`, server UUID, grants, and `INFORMATION_SCHEMA.SCHEMATA`. Confirm neither protected schema nor the retained Phase 1 schema is available in the instance (preferred isolation), or get explicit approval for any co-resident schema before proceeding. Do not read credentials from container inspection output. Obtain DB credentials through the approved private secret channel.

## 3. Required code/configuration changes before testing

With approval, make a narrow Phase 2 test-infrastructure change (no app feature/UI changes):

1. Add a Phase 2-specific environment contract requiring all of `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, approved port, `DB_DATABASE=UIM_TEST_DISPOSABLE_DB=test_uim_workspace_phase2_20261031`, exact approved account, nonempty private password, and blank `DB_URL`/`DB_SOCKET`. Reject any absent/mismatched value before invoking artisan or PHPUnit.
2. Add a separate fail-closed test runner whose allowlist includes only the exact approved Phase 2 schema and endpoint/account, validates both direct PDO and Laravel resolved configuration/live identity, refuses protected schemas, and never supports schema creation/drop. PHPUnit migrations and `RefreshDatabase` may run only after this positive identity gate.
3. Extend the browser harness through an explicit new mode/helper that defaults to **no target** (never `chs_uim_test`), checks the exact approved Phase 2 target before each artisan command and inside the served Laravel app, then runs `migrate:fresh` only against that exact disposable Phase 2 schema. Keep the existing `chs_uim_test` behavior and guard intact for its existing workflow; do not remove or relax any guard.
4. Add a Phase 2-specific fixture seeder with a similarly exact target check and explicit `UIM_ALLOW_PHASE2_QA_SEED=1`. Do not invoke `UatTestSeeder` or `DisposableWorkspaceQaSeeder` until they have a reviewed, independently guarded target contract. Use separate role sessions and private local document storage.
5. Add negative tests proving missing target, `chs_uim`, `chs_uim_test`, Phase 1 schema, wrong host/port/account, DB URL/socket overrides, and Laravel/live-identity mismatch all stop before any destructive command.

## 4. Fail-closed safety requirements

- Never fallback to `.env`, `.env.testing`, `phpunit.xml`, default localhost DB, `chs_uim`, `chs_uim_test`, or Phase 1 schema. Missing configuration must exit before PHP artisan launches.
- Verify database identity both before and after Laravel bootstrap and again in the harness process immediately before every migration/seed step. Include schema, MySQL account, engine/version, endpoint, and dedicated instance identity in a non-secret evidence manifest.
- The test account must have only the privileges required on the Phase 2 schema; no grants or account changes without authorization. Do not expose passwords in shell history, logs, process output, reports, or screenshots.
- Any destructive browser command must require both the exact Phase 2 schema name and an explicit process opt-in. Keep destructive action centralized and reviewed; no command should create/drop schemas through the protected default connection.
- Bind the app server to loopback, set `APP_DEBUG=false`, isolated cookie session/cache/queue/storage, private test document storage, and no external mail/network side effects. Do not weaken CSP, middleware, authorization, throttles, or policies.
- Preserve the retained Phase 1 schema; do not stop/start/delete its volume or alter its fixture files as part of this proposal.

## 5. Fixture requirements

Create synthetic-only fixtures in the approved Phase 2 schema after approval:

- CFIM member, CHEAR member, and adviser admin in separate browser contexts; optionally a multi-committee member to test context switching.
- Committee roots plus nested and empty folders; one authorized and one private other-committee folder.
- Mixed file types and sizes, with safe synthetic content and valid document versions for approved downloads; drafts, pending-review, pending-approval, revision-required, approved, rejected, and shared-with-member cases where workflow factories/services permit.
- Active and stale pin cases; duplicate pin attempt, unpin, archive/stale pin checks.
- Source/destination folder fixtures for allowed file and folder moves, plus same-folder, descendant/self, duplicate-name, archived, cross-committee, and unauthorized targets. Capture initial records and expected audit entries.
- Explicit sharing fixture only where required; folder grants must not imply document access.
- Search terms, name/date/size sort variation, view preferences in URL/local storage/cookie, and results that verify committee filtering without exposing protected names.
- Keep browser fixture setup idempotent within the fresh disposable schema, but do not depend on cleanup or rollback to restore the Phase 1 fixture set.

## 6. Required authorization before provisioning

Approval is required for the following concrete operations:

1. **Docker startup:** start the already-existing container `uim-mysql-personal-folder-fresh` (MySQL 8.0.45) on its previously loopback-bound endpoint `127.0.0.1:3311`, without changing/removing its volume or its retained Phase 1 data. Starting it is a resource action; it is not performed here.
2. **Database provisioning:** create `test_uim_workspace_phase2_20261031` on that isolated instance and grant/create a schema-scoped least-privilege test account if needed. No user/grant modifications are included in the current request’s authorization; do not create them without explicit approval.
3. **Destructive setup:** run Laravel migrations (including `migrate:fresh`) and Phase 2-only fixture seeding against that exact new schema. Migrations and seeders are writes even though the schema is disposable.
4. **Source changes:** update/add the fail-closed PHPUnit/browser runner and Phase 2 fixture seeder plus negative guard tests. These must preserve current guards and the existing retained Phase 1/stock browser workflows.

Suggested approval wording: “I authorize starting `uim-mysql-personal-folder-fresh` on loopback 127.0.0.1:3311 without changing its volume; creating only `test_uim_workspace_phase2_20261031` with a schema-scoped test account; and running the reviewed Phase 2-specific migrations and synthetic seeder only against that database. Do not modify `chs_uim`, `chs_uim_test`, or `test_uim_workspace_phase1_20261030`. I authorize the accompanying fail-closed Phase 2 test-runner and fixture code changes.”

If preference is a **new MySQL container/volume** rather than reuse, that separately requires approval to create the container/volume, bind a loopback port, and create the test database/account. This is more isolated, but needs a credential provisioning channel and currently has no project-owned Compose specification.

## 7. Exact test sequence and commands after approval

Credentials are deliberately represented as an environment injection, not a literal. Do not paste a password into shell history or report output. These commands assume the Phase 2 fail-closed runner/helper from §3 has been added and approved; the existing runner/harness must not be substituted.

```sh
# Set these in a private process environment/secret manager (no shell tracing):
export APP_ENV=testing DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3311
export UIM_TEST_DISPOSABLE_DB=test_uim_workspace_phase2_20261031
export DB_DATABASE=test_uim_workspace_phase2_20261031 DB_USERNAME=uim_verify
export DB_PASSWORD="<injected privately>" DB_URL= DB_SOCKET=

# First run read-only identity/safety preflight only; require explicit authorized target.
bash scripts/test-documents-phase2-disposable.sh --preflight

# Focused server-side regressions, only after preflight passes.
bash scripts/test-documents-phase2-disposable.sh \
  tests/Feature/DocumentsWorkspaceShellTest.php \
  tests/Feature/FolderDmsTest.php \
  tests/Feature/PersonalFolderTest.php \
  tests/Feature/DocumentsTest.php \
  tests/Feature/DocumentWorkflowTest.php \
  tests/Feature/PhaseFourVersioningTest.php \
  tests/Feature/PhaseFiveSearchTasksTest.php

# Browser helper requires a second explicit opt-in and repeats identity check
# before migrate:fresh, seeding, and app startup.
UIM_ALLOW_PHASE2_BROWSER_RESET=1 \
  BROWSER_DB_HOST=127.0.0.1 BROWSER_DB_PORT=3311 \
  BROWSER_DB_DATABASE=test_uim_workspace_phase2_20261031 \
  BROWSER_DB_USERNAME=uim_verify BROWSER_DB_PASSWORD="<injected privately>" \
  UIM_TEST_DISPOSABLE_DB=test_uim_workspace_phase2_20261031 \
  node tests/browser/documents-workspace-phase2.mjs
```

The command names above are **proposed future interfaces**, not currently available commands. Do not run them until the runner/harness code is implemented and reviewed. After successful browser mutations, verify database document/folder pointers, immutable document fields, user pin rows, and document/folder activity records via read-only SQL or test assertions. Save fresh evidence in `qa-audit/documents-workspace-phase2/`; record actual browser errors, HTTP failures, PHPUnit totals, skips, and per-case status.

## 8. Remaining blockers

1. Authorization for Docker startup, new schema/account provisioning, and destructive migrations/seeding as enumerated above.
2. A live, positively identified isolated DB instance/target; the existing container is stopped.
3. Phase 2-specific fail-closed runner/harness and seeder updates; current scripts are hard-pinned to protected or retained databases.
4. Synthetic fixture implementation and test execution; there are no fresh test results for this proposal.
5. Confirm the database provider’s permissions and credential-delivery path without inspecting or disclosing current secrets.

## 9. Final verdict

**PARTIALLY PROVISIONED; test acceptance remains BLOCKED/PARTIAL.** Dedicated Phase 2 resources and schema are isolated and verified; the new fail-closed guard has 13 negative cases passing. Migrations/fixtures were exercised only on the new schema, but the focused PHPUnit command reports 10 failures, and the latest authenticated browser run is pending verification. Complete browser result triage, evidence capture, and database mutation/audit checks before considering acceptance. Phase 2 is not PASS.
