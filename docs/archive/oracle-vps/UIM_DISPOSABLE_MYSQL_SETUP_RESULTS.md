# UIM — Disposable MySQL Test Environment Setup Results

**Date:** 2026-10-30  
**Scope:** Set up and validate an isolated local MySQL environment for future UIM tests. No application feature, personal-folder source, migration file, test, or shared database was modified.

## R0 — Repository Safety

- Repository: `/home/joed/docu_repo`; branch `main`; HEAD `a6260474b660dd3948809b3047f61b2c24732f91`.
- Baseline captured with `git status --porcelain=v1` before any environment changes: **53 entries** (42 modified/staged-status entries and 11 untracked paths). Includes pre-existing app, route, model, service, policy, view, CSS/JS, browser and feature-test changes plus personal-folder migration/model/test and audit files. The existing changes were preserved; no reset, stash, checkout, or commit was made.
- Environment setup added this report only in the repository. No personal-folder implementation files or `.env.testing`/`phpunit.xml` changes were made. External setup artifacts are described in R6.
- Read `UIM_DOCUMENTS_STABILIZATION_VERIFICATION_RESULTS.md`, `AGENTS.md`, `docs/agents/qa-and-commands.md`, `tests/TestCase.php`, `phpunit.xml`, `scripts/test-disposable.sh`, and `config/database.php`. Repo rules say the normal PHP suite targets protected `chs_uim_test`; disposable-schema tests must explicitly set `UIM_TEST_DISPOSABLE_DB` matching `^test_uim_[a-z0-9_]{1,48}$`.
- No production, staging, or shared `chs_uim_test` connection was made. No credentials were printed.

## R1 — MySQL Environment Discovery

- Existing containers were inspected read-only. `hilom-db-test` is MySQL 8.0.45, but labels identify its Compose project as `hilom_ehr` and its configured database as `hilom_ehr_test`; it shares `hilom_ehr_default` with the other EHR containers. It is not UIM-specific. It was not connected to, changed, stopped, or deleted.
- `hilom-db` is also EHR-owned and mounts `/home/joed/EHR/EHR/hilom_ehr/database/init.sql` plus the persistent volume `hilom_ehr_db_data`; it was not touched.
- Existing port listeners included 3306, 3307, and 3308. The UIM `.env.testing` / `phpunit.xml` target is 127.0.0.1:3306 and `chs_uim_test`; the observed EHR test container publishes 3308. No attempt was made to connect to port 3306 or the existing EHR instances.
- Docker context is local (`unix:///var/run/docker.sock`). A cached official `mysql:8.0` image was available, resolved to MySQL 8.0.45. Ports 3310, 3311 and 33306 were checked as available on loopback before setup; 3310 was selected.

## R2 — Disposable Database Setup

- Created a distinct container: `uim-mysql-verification`, image `mysql:8.0` / MySQL 8.0.45, container ID `540f5caa649071b6a64c81649f338b5695adb1690927888c89d2c2b0d0397f8e`.
- Host mapping is **127.0.0.1:3310 → container 3306** only; no `0.0.0.0` published port. It is on Docker's separate default `bridge`, not `hilom_ehr_default`. No host bind mounts or external project volumes are attached. Docker created an anonymous MySQL data volume for the container.
- Container was created with `--restart=no`. It was not removed after the migration failure; the dedicated schema is retained as diagnostic evidence. No other container was changed.
- New schema: `test_uim_documents_verification`, initialized empty before Laravel migrations. New DB user: `uim_verify`. A separately generated root and application password are stored only in `/tmp/opencode/uim-mysql-verification` (`root-password`, `app-password`, `container.env`), directory mode 700 and files mode 600. No password value is included here.
- No persistent Laravel config was changed. Process-level Laravel migration smoke used `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3310`, `DB_DATABASE=test_uim_documents_verification`, `DB_USERNAME=uim_verify`, process password read from the private file, and empty `DB_URL`.
- The newly created application user has `USAGE ON *.*` and `ALL PRIVILEGES` only on the escaped `test_uim_documents_verification` schema. It has no global schema privileges. Thus it can run the schema-changing tests against this one disposable schema but cannot create/drop arbitrary or unrelated schemas. Container root has administrative privilege only inside this separate MySQL instance.

## R3 — Isolation Verification

- `docker inspect` verified the container name/image/ID, loopback-only port binding, isolated `bridge` network, absence of bind mounts, and `restart=no`.
- Authenticated server query from inside the container returned hostname `540f5caa6490`, port `3306`, version `8.0.45`, and UUID `e61cdb65-d44c-11f1-b9eb-626d10b79f62`. The schema `test_uim_documents_verification` existed and had **0 tables** immediately before migrations.
- `SHOW GRANTS` for `uim_verify` showed only global `USAGE` and `ALL PRIVILEGES` on `test_uim_documents_verification` (escaped by MySQL). Connecting from the host bridge address was denied (`uim_verify`@`172.17.0.1`), confirming this test account is not accepted from that host origin. The app was subsequently run from the host through the published loopback port with its scoped test account.
- `tests/TestCase.php` accepts this schema name under the existing allowlist and sets the Laravel mysql connection to the explicit `UIM_TEST_DISPOSABLE_DB` schema for tests. The protected names remain hard-coded and rejected.
- **Isolation conclusion:** independently created MySQL instance and schema; no production/shared/EHR DB was accessed. Safe to perform schema changes inside this schema. The current migration failure leaves partial schema state; this database is no longer an empty/fresh test target. Do not rerun suites against it until the personal migration blocker is resolved or recreate a fresh disposable instance/schema under the same isolation controls.
- No assertion that the schema is “empty” after the failed migration: it now contains UIM migration-created schema objects. Approximate `information_schema` `TABLE_ROWS` counts show only known migration provisioned `folders` (11) and `council_contacts` (22); these counts are estimates, not row-level proof. There are no seeded UIM users or documents evidenced in the migration run. The app account cannot enumerate or alter unrelated schemas.

## R4 — Migration Smoke Test

- **Command:** `DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3310 DB_DATABASE=test_uim_documents_verification DB_USERNAME=uim_verify DB_PASSWORD="$MYSQL_PASSWORD" DB_URL='' php artisan migrate --force --no-interaction --env=testing` where `MYSQL_PASSWORD` was loaded from the mode-600 file outside the repository. Secret value omitted.
- Migrations through `2026_10_24_081702_allow_document_activity_export_rows_without_document` completed: **48 migrations recorded**. The current personal-folder migration `2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table` failed and remains Pending.
- Actual failure: MySQL `SQLSTATE[HY000] General error: 1215 Cannot add foreign key constraint`, during the `ALTER TABLE folders` callback at the line adding stored generated `root_owner_key` (`COALESCE(parent_id, owner_id, 0)`). The `folders` table is InnoDB; `parent_id`/`owner_id` are unsigned bigint and their foreign keys exist after the preceding statements. The exact root cause of MySQL's 1215 has not been established. Do not assume that the generated expression itself is unsupported based only on Laravel's wrapped error.
- A direct valid MySQL generated-column DDL probe in the isolated schema also returned 1215. An intentionally incomplete syntax probe without `GENERATED ALWAYS` returned syntax error 1064 and is not a compatibility result. No source migration was altered. This is a confirmed migration smoke failure requiring diagnosis in the personal-folder change owner’s scope.
- `php artisan migrate:status --env=testing` with the same process overrides confirmed 48 Ran and this migration Pending. Earlier migrations, indexes and `folders` remain in the disposable schema. No rollback was run because its behavior is data destructive and the schema now holds diagnostic state.

## R5 — PHPUnit Smoke Test

- **Attempted representative command:** `UIM_TEST_DISPOSABLE_DB=test_uim_documents_verification` plus the same process-level connection overrides, then `php artisan test --compact tests/Feature/PhaseSixExportTest.php --filter='member_cannot_download_admin_export'`.
- **Result:** PHPUnit reported **1 test, 0 passed, 0 assertions, 1 error** (exit 2). During Laravel `RefreshDatabase` setup, it retried the pending personal-folder migration and failed with the same MySQL 1215 before the test body. This is a setup/migration error, not a PhaseSix assertion failure.
- Minimal DB connectivity smoke **passed** from inside the isolated container using the scoped app user: returned host `540f5caa6490`, server port 3306, MySQL 8.0.45; `migrations` contained 48 rows, and pre-personal migration schema had 34 tables. A host client through TCP 127.0.0.1:3310 initially failed due to account host matching; Laravel subsequently connected over that same loopback mapping successfully during migration and PHPUnit bootstrap.
- No broader stabilization test suite was executed. No browser/UAT harness was run.

## R6 — Environment Changes

- **New repo file:** `UIM_DISPOSABLE_MYSQL_SETUP_RESULTS.md` (this report).
- **New external container:** `uim-mysql-verification`, local MySQL 8.0.45, loopback port 3310 only, separate bridge, restart disabled; retained for diagnosis.
- **New external DB schema:** `test_uim_documents_verification`; initially empty, now partially migrated with 48 recorded migrations and the personal-folder migration pending.
- **New local secret/config artifacts:** `/tmp/opencode/uim-mysql-verification/{root-password,app-password,container.env}`; directory 0700, files 0600; not in the repo and not displayed. These are needed to access/clean up the container later.
- **Unchanged:** `.env.testing`, `phpunit.xml`, scripts, tests, migration source, application files, pre-existing worktree files, EHR containers, `chs_uim_test`, production/staging, and all other databases.
- No commit, push, deployment, or destructive Git operation.

## R7 — Remaining Blockers

1. **Migration blocker:** personal-folder migration fails on MySQL 8.0.45 with error 1215 while applying the `folders` alteration; root cause remains to be diagnosed. PHPUnit suites using `RefreshDatabase` cannot pass setup until this is resolved or safely isolated by an approved test strategy. Do not edit/skip the migration or weaken guards to get tests running.
2. **Partial disposable schema:** `test_uim_documents_verification` is no longer fresh. It is isolated, but preserve it for diagnosis until the migration owner decides whether to inspect or discard it. Do not run the stock `scripts/test-disposable.sh` against it: that wrapper's create/drop commands use configured testing connection settings and this current DB account has no global CREATE/DROP DATABASE privilege. Do not point wrapper at shared port 3306.
3. **Dedicated container's credentials are private external state** at `/tmp/opencode/uim-mysql-verification`; future run needs to read these privately and must not print them. Host-side direct MySQL CLI attempt failed due to user-host matching, although Laravel's host process connected successfully with its process override. Keep all access on 127.0.0.1:3310.
4. Browser testing remains blocked until its independent destructive DB target and harness configuration are verified.
5. No client decision is represented as granted by this environment task. Personal-folder account-deletion and rollback retention decisions remain open from the prior stabilization report.

## R8 — Final Verdict

**PARTIALLY READY** — an independent loopback-only MySQL 8.0.45 instance, newly created test schema, scoped UIM test user and Laravel connectivity are verified. The environment is not yet ready to run the planned UIM suites successfully because the pending personal-folder migration reproducibly fails and the schema is left partially migrated. No production, staging, shared test database, or unrelated EHR DB was touched.

## R9 — Next Execution Instructions

1. Diagnose the current `1215` from the pending personal-folder migration without editing it until a reproducible root cause and approval are established. Use the existing isolated container on `127.0.0.1:3310`, schema `test_uim_documents_verification`, and private credentials under `/tmp/opencode/uim-mysql-verification`. Do not print credentials. The active test user is schema-scoped; it cannot drop/create schemas. If a clean schema is needed, provision a **new disposable container/schema** through a separately authorized bootstrap path rather than borrowing port 3306 or changing the account to global privileges.
2. After the migration works on a fresh isolated target and test schema setup is confirmed, a focused command can be run with process-level overrides and the existing test guard, for example:

   ```sh
   export MYSQL_PASSWORD="$(cat /tmp/opencode/uim-mysql-verification/app-password)"
   export UIM_TEST_DISPOSABLE_DB=test_uim_documents_verification
   export DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3310
   export DB_DATABASE=test_uim_documents_verification DB_USERNAME=uim_verify DB_PASSWORD="$MYSQL_PASSWORD" DB_URL=''
   php artisan test --compact tests/Feature/PersonalFolderTest.php
   ```

3. Run migration rehearsal/rollback and the remaining named suites only after the migration defect and any data-retention decision are addressed. For future account cleanup, remove the isolated container/schema and its private credential directory only after preserving any needed diagnostic evidence and confirming the target by exact container ID; do not use broad cleanup commands.

**Current answer:** the isolated MySQL service is available and connection-safe for the dedicated schema, but UIM's requested personal-folder/versioning/search/export/sharing suites are **not yet ready to execute to test bodies** because `RefreshDatabase` encounters the pending migration failure.
