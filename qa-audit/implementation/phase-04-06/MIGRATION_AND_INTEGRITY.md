# Phase 4 Migration and Integrity Reconciliation

**Assessment date:** 2026-11-01  
**Verdict:** PASS for migration application, browser-write repeatability, and
schema isolation; PARTIAL for permanent retention-policy decisions.

## Relevant migrations identified

- `2026_10_24_075535_create_document_versions_table.php`
- `2026_10_24_075536_add_document_version_links_to_shares_and_guest_grants.php`
- `2026_10_24_075537_add_archive_fields_to_documents_table.php`
- `2026_10_24_081702_allow_document_activity_export_rows_without_document.php`

## Current reconciliation

- All three unified QA schemas report **52 applied migrations**.
- `disposable PHPUnit schema` contains no residual users/documents after the final
  individually rerun focused suite's migration/test lifecycle.
- `persistent browser schema` contains 15 synthetic users, 2 documents, 18 folders,
  2 document shares, 5 notifications, and 4 workflow authorities.
- `disposable browser-write schema` contains 11 synthetic/workflow-test users, 2
  seeded documents, and 11 folders after the final repeatable browser run.
- Browser-write reset and fixture preparation were guarded by the exact
  disposable schema, account, UUID, loopback endpoint, and explicit reset
  authorization.
- Browser audit tables are present and readable; current seeded counts include
  zero document versions, zero status histories, zero document activities, and
  zero workflow-authority events.
- Implementation hashes were recorded for the versioning, search, task,
  export, and document-policy code in the acceptance worklog.

## Required reconciliation not fully covered

The following require a disposable schema and were intentionally not queried or mutated:

- document/version row counts and current-version associations;
- stored paths, hashes, and binary existence;
- share and guest-grant version pins;
- archive fields, status history, and activity rows;
- foreign-key, unique-index, nullability, and migration state;
- migration/backfill behavior on representative legacy rows;
- rollback/forward recovery behavior;
- Browser-level CSV export and version/search/task interactions were exercised
  in the disposable browser-write run; persistent fixtures were not reset.

## Safety preflight result

- `phpunit.xml` targets MySQL schema `chs_uim_test`, which is protected.
- `tests/TestCase.php` uses `RefreshDatabase` and only permits destructive disposable mode for an allowlisted `test_uim_*` schema supplied through `UIM_TEST_DISPOSABLE_DB`.
- The unified preflight verified the dedicated server UUID, port, account,
  schema and grant boundaries before migration.
- No protected schema or retained Phase 2 resource was targeted.

Only the three explicitly authorized unified QA schemas were migrated/seeded;
the browser-write schema is disposable and isolated from the persistent browser
and PHPUnit accounts.
