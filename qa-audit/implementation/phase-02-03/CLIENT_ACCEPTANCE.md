# Client Acceptance — Phase 2–3 Secure Folder DMS

Date: 2026-10-24  
Status: **ready for guarded UAT review, not production council onboarding**

## Acceptance summary

| Requirement | Status | Evidence |
| --- | --- | --- |
| Private committee roots for all ten guarded-UAT contexts | Met | 11 roots in testing; `FolderDmsTest`; `logs/folder-dms-phpunit.log` |
| Distinct Council Shared area | Met | Explicit-grant root; `FOLDER_PERMISSION_MATRIX.md` |
| Nested folders and breadcrumbs | Met | `test_member_can_create_nested_folders_and_see_breadcrumbs`; `folder-dms.mjs` |
| Safe create/rename/move/archive/restore/delete-empty | Met | `FolderService`, `FolderDmsTest`, `folder-dms.mjs` |
| Upload into selected folder | Met | `test_upload_destination_tampering...`; browser upload check |
| Document movement preserves ownership/status/shares/binary/history | Met | `test_document_move_changes_only_the_pointer...`; forced-rollback test |
| Folder permissions independent from document permissions | Met | `test_document_permissions_are_independent_from_folder_grants` |
| Cross-committee/IDOR/revocation/expiry/cycle/depth/archive/stale-tab denial | Met | `SECURITY_TESTS.md`; 24 feature tests |
| Responsive institutional UI at 320/390/768/1440 | Met | 32-check folder suite; six screenshots |
| Full PHP regression | Met | 591 tests, 589 passed, 2 unrelated skips, 5,652 assertions |
| Relevant Playwright regression | Met for listed suites | 926 checks, 0 failures |
| Evidence package | Met | This directory plus logs/screenshots |

## Security completion gate

- An unauthorized user cannot discover protected folder names, counts, or files:
  covered by cross-committee IDOR, count-leakage, ungranted shared-area, and browser
  non-discovery checks.
- Moving a document changes only its organizational pointer plus move audit:
  covered by the preservation test, including owner, committee, status, path, hash,
  shares, and activity assertions.
- A folder grant never grants document content: covered by shared view/manage tests.
- Placement in Council Shared does not grant document access: covered by the
  independent-permissions test.

## What is intentionally not accepted yet

- Final Council Shared membership and grant policy (council sign-off required).
- Child-level grants, bulk operations, notifications, audit export.
- Real committee onboarding or replacement of the synthetic demo roster.
- Production rollback or deployment.

## Test environment and data statement

All destructive work ran against MySQL `chs_uim_test` with `APP_ENV=testing`. No
production/staging data, real documents, credentials, or accounts were touched.
Nothing was committed, pushed, deployed, or emailed. UAT was reseeded afterward:
43 users, 39 assignments, 22 authorities, 1 document, 11 roots, 0 unfiled documents;
the UAT server returned HTTP 200.

## Verification caveats

- Two credential-dependent Playwright suites were not run because `UAT_PASSWORD` was
  unavailable without reading `.env.uat`.
- No true multi-process concurrency load test; transaction rollback and stale-writer
  paths are covered.
- Screen-reader manual audit remains recommended.

## Recommended next step

Review this package with the council, confirm the shared-area policy, then run the
two credential-dependent Playwright suites in the authorized UAT environment before
any production onboarding or deployment decision.
