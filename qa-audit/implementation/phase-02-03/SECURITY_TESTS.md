# Security Tests — Phase 2–3 Secure Folder DMS

Date: 2026-10-24  
Environment: `APP_ENV=testing`, MySQL `chs_uim_test`.  
Feature suite: `tests/Feature/FolderDmsTest.php` — **24 tests, 208 assertions, 0 failures**.

## Automated feature coverage

| Area | Test method | Expected / observed |
| --- | --- | --- |
| Roots and idempotence | `test_all_configured_committee_roots_and_shared_root_exist_and_are_idempotent` | 11 guarded-testing roots; re-provision does not duplicate |
| Every committee root | `test_every_configured_committee_root_is_visible_to_its_member` | All ten configured keys visible to their own member |
| Nested create/breadcrumbs | `test_member_can_create_nested_folders_and_see_breadcrumbs` | Create, depth, activity, breadcrumb, activity panel |
| Duplicate names | `test_duplicate_names_are_case_insensitive_and_limited_to_siblings` | Case/space-normalized sibling conflict; same name allowed elsewhere |
| Depth/cycle | `test_depth_limit_and_cycle_prevention_are_enforced` | Five-level limit; descendant move rejected; parent unchanged |
| Archive/restore/delete | `test_archived_folders_disappear_and_can_be_restored_or_deleted_when_empty` | Hidden from member; restore; empty delete; archived rename/move rejected |
| Non-empty/archived destinations | `test_non_empty_folders_cannot_be_deleted_and_archived_destinations_reject_writes` | Non-empty delete rejected; create under archived parent forbidden |
| Cross-committee IDOR | `test_cross_committee_folder_idor_is_a_404_for_view_and_mutation` | Foreign view/create/rename/delete/move all 404; names unchanged |
| Revoked assignment | `test_revoked_assignment_removes_folder_access` | Access removed; member page still safe |
| Shared grants | `test_shared_area_requires_explicit_grant_and_manage_is_separate` | No grant = 404; view cannot create; manage can; revoke removes access |
| Expiry and user grants | `test_expired_shared_grant_and_user_grants_are_evaluated` | Expired committee grant denied; active user grant allowed; revoke denied |
| Unknown grant subject | `test_unknown_grant_subject_is_rejected` | Validation error; no grant |
| Document independence | `test_document_permissions_are_independent_from_folder_grants` | Shared view cannot read unshared document; explicit document share required |
| Folder grant does not open committee folder | `test_folder_grant_does_not_open_a_foreign_committee_folder` | Document share works; foreign committee folder still 404 |
| Move preservation | `test_document_move_changes_only_the_pointer_and_preserves_owner_status_shares_and_bytes` | `folder_id` + move audit only; owner/committee/status/path/hash/share unchanged; stale concurrent loser 409 |
| Move denials | `test_document_move_rejects_cross_committee_destinations_stale_tabs_and_cross_scope` | Foreign destination 404; stale source 409; committee↔shared move rejected |
| Upload tampering | `test_upload_destination_tampering_is_denied_and_admin_can_target_shared` | Foreign destination 404; unknown destination 404; admin shared upload keeps committee owner |
| Stale folder tab | `test_stale_folder_tab_is_rejected` | 409; no stale write |
| Root mutations | `test_root_folder_structural_mutations_are_refused_by_the_service` | Rename/archive/delete root rejected |
| Active committee switch | `test_active_committee_switch_cannot_show_stale_folder_data` | CFIM folder 404 under CHEAR context; each context shows only its folder |
| Shared/queue tab context | `test_shared_tab_does_not_render_a_stale_folder_context` | Cross-folder tabs do not keep a folder heading/activity context |
| Count leakage | `test_shared_folder_counts_do_not_leak_foreign_documents` | Foreign doc count empty; shared child page does not reveal title; activity is generic |
| Transaction rollback | `test_document_move_rolls_back_when_the_audit_write_fails` | Forced folder-audit failure rolls back pointer and both activity rows |
| Upload abuse / invalid input | `test_upload_abuse_and_invalid_folder_input_are_rejected` | Executable upload rejected; slash/overlong/empty names rejected; unknown parent 404 |

## Browser adversarial checks

`tests/browser/folder-dms.mjs` (32 checks, 0 failures) verifies:

- CFIM member sees only the private CFIM root.
- Ungranted CHEAR member cannot discover Council Shared or CFIM folders, but still
  sees its own root.
- Council Shared view-only grant cannot create folders.
- Council Shared manage grant can create a folder.
- Grant forms are limited to the sensitive-admin shared panel.
- Upload/move controls use stable folder IDs and show the destination context.

## Concurrency and transaction notes

- Structural writes use `DB::transaction(..., attempts: 3)` with `lockForUpdate`.
- Folder move locks the source, destination, and descendant rows; cycle and depth
  checks run inside the transaction.
- Document move locks the visible document and destination; a stale `from_folder_id`
  is rejected with 409. The preservation test also exercises the losing tab after a
  successful move.
- Upload re-reads the destination folder under a row lock before authorizing, so a
  concurrent direct-folder archive cannot turn a resolved destination into a hidden
  one.
- Rollback is proven by forcing the second audit write to fail and asserting the
  pointer and both activity rows are absent.
- No true multi-process lock-contention test was run. The above covers the
  transaction boundary and the stale-writer path, but not OS-level lock scheduling.

## Denial behavior

- Foreign or unknown folder IDs return 404 where possible; folder destination
  validation does not use `exists:folders,id`, avoiding a validation-error oracle.
- Unauthorized mutation routes use policy checks and return 404/403 without exposing
  folder names, counts, or document titles.
- Archived folders and archived ancestors are denied to members.
- Unknown/demo-disabled committee keys fail closed.

## Result

No security-test failures. Two PHPUnit skips are unrelated GD-dependent image
fixtures in `PublishingTest`; they are not folder tests.
