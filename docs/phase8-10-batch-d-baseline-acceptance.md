# Batch D baseline acceptance checklist (R-E0-1)

| | |
|---|---|
| Date | 18 November 2026 (PHT) |
| Status | **OFFLINE VERIFICATION PASS — LIVE D-3 NOT EXECUTED** |
| Scope | D-3 per-case baseline acceptance for Batch D; no database or Docker operation |
| Manifest SHA-256 | `2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4` |
| Frozen migration paths | **52** (exact list below) |
| Ledger migration | `database/migrations/2026_11_05_230000_create_security_audit_events_table.php` |
| Ledger migration SHA-256 | `bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e` |
| Expected migration count after D-3 | **53** (52 frozen + the ledger migration) |
| Required tables | `users`, `migrations`, `security_audit_events`, `documents`, `folders` |
| Audit rows before the case | **0** |

This checklist compensates for review finding **R-E0-1**: the receipt contract
`Qa3316BatchDBaseline::assertMigrated()` checks `migrations > 0`, not exactly 53. The owner
must independently verify the count, every frozen path, the ledger migration and the reviewed
manifest SHA before accepting a D-3 receipt. Do not treat `> 0` as sufficient. The final E0
independent review passed this offline checklist on 19 November; live D-3 remains unexecuted.

## 1. Offline source verification (read-only)

Result on 18 November 2026: manifest 52 paths with SHA-256
`2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4`; frozen paths 52/52
match; ledger migration SHA-256 `bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e`.
Re-run these commands before any live D-3 window; the live checklist below remains
unexecuted.

Run from the repository root:

```bash
# 1. The reviewed manifest is exactly 52 sorted paths and hashes to the accepted value.
/usr/bin/php -n -r '
$m = json_decode(file_get_contents("scripts/qa/fresh-qa-baseline-manifest.json"), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($m) || count($m) !== 52) { fwrite(STDERR, "manifest count is not 52\n"); exit(1); }
$h = hash_init("sha256"); hash_update($h, "uim-b4a-baseline-manifest-v1\n");
foreach ($m as $p => $d) { hash_update($h, $p."\0".$d."\n"); }
$actual = hash_final($h);
if ($actual !== "2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4") { fwrite(STDERR, "manifest SHA mismatch: $actual\n"); exit(1); }
echo "manifest: 52 paths, SHA-256 $actual\n";
'

# 2. Every frozen path still has the manifest digest.
/usr/bin/php -n -r '
$m = json_decode(file_get_contents("scripts/qa/fresh-qa-baseline-manifest.json"), true, 512, JSON_THROW_ON_ERROR);
$bad = 0;
foreach ($m as $p => $d) { $a = hash_file("sha256", $p); if (!hash_equals($d, $a)) { fwrite(STDERR, "MISMATCH $p\n"); $bad++; } }
if ($bad) { exit(1); }
echo "frozen paths: 52/52 match\n";
'

# 3. The ledger migration is the reviewed file.
sha256sum database/migrations/2026_11_05_230000_create_security_audit_events_table.php
# expected: bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e
```

## 2. D-3 live acceptance (only inside an approved case window)

The owner must record the measured values, not the runner's summary. Use the private
bootstrap/admin session; do not put credentials in argv, environment dumps, reports or Git.

```sql
-- <CASE_SCHEMA> is the exact cNN or cNNrK schema for this case.
SELECT COUNT(*) AS migration_count FROM `<CASE_SCHEMA>`.migrations;          -- must be 53
SELECT migration FROM `<CASE_SCHEMA>`.migrations ORDER BY id;               -- compare with the 52 rows + ledger
SELECT TABLE_NAME FROM information_schema.TABLES
 WHERE TABLE_SCHEMA = '<CASE_SCHEMA>' ORDER BY TABLE_NAME;                   -- must include the five required tables
SELECT COUNT(*) AS audit_rows FROM `<CASE_SCHEMA>`.security_audit_events;   -- must be 0
```

Acceptance requires all of the following:

- [ ] The reviewed manifest SHA is exactly `2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4`.
- [ ] All 52 frozen paths below match their expected SHA-256.
- [ ] The ledger migration path and SHA-256 match the values above.
- [ ] The case schema reports exactly **53** migration rows, not merely `> 0`.
- [ ] The 52 frozen migration names plus the ledger migration are the rows present; no extra or missing migration.
- [ ] The five required tables exist: `users`, `migrations`, `security_audit_events`, `documents`, `folders`.
- [ ] `security_audit_events` contains **0** rows before the case.
- [ ] The D-3 receipt names the exact case, attempt, schema, source digest, approval ID, runner account and server UUID.
- [ ] The owner records the measured values and signs below; a receipt alone is not acceptance.

## 3. Frozen path checklist (52)

Each row is a path and its expected SHA-256 from
[`phase8-10-batch-d-baseline-manifest.tsv`](phase8-10-batch-d-baseline-manifest.tsv).

- [ ] `database/migrations/0001_01_01_000000_create_users_table.php` — `10d79883bc08ce46510f9ad8b1830b4d06d586dc56ae2c8bac3b3e491f69a90f`
- [ ] `database/migrations/0001_01_01_000001_create_cache_table.php` — `fbb4665e5a977e71df4e74ec75b3c06ca4f17ad0de7138fe9786639189978e77`
- [ ] `database/migrations/0001_01_01_000002_create_jobs_table.php` — `df4910687180313a14a3f96a8bddd808ae145ed1b107cd772caf865c0dc2b746`
- [ ] `database/migrations/2026_10_10_000001_add_role_fields_to_users_table.php` — `9f7867ed0fb56de8c10a641b270bcef6af886df184b21f33f46ba737a33b2666`
- [ ] `database/migrations/2026_10_10_000002_create_site_contents_table.php` — `c8b5e8a02401ded8135b38d0918420066934b4f3b1dfd27912c7588902af84eb`
- [ ] `database/migrations/2026_10_10_000003_create_documents_table.php` — `4df71da64d74bbc85ef7bc50d6d6dcc8102702c1a9642e8617d051d8a01a35c9`
- [ ] `database/migrations/2026_10_10_000004_create_document_shares_table.php` — `fcf89707748be47b5faf162e95a2ed595377db7e41c89d56824394f91c5b84b7`
- [ ] `database/migrations/2026_10_10_000005_create_document_activities_table.php` — `ec409863ed3a4331d45f5bf305e986a0c205e7c2c5427f5708ea8688d17dcecf`
- [ ] `database/migrations/2026_10_10_000006_add_google_fields_to_users_table.php` — `30cd19fe377b17d9c16b19c5d4c93e4b3304d25034f7ab6a1ec3b6eff5d0b316`
- [ ] `database/migrations/2026_10_10_000007_create_document_requests_table.php` — `04316d0b6432c95c65523537ecb2d6d6ffdeac75f7cc8ab9d62f0e1c7397edc0`
- [ ] `database/migrations/2026_10_10_000008_add_expiry_and_source_to_document_shares_table.php` — `702660b87825866d73ce42e991d032720f4ca7f0d5539d098569e08fcfe5491d`
- [ ] `database/migrations/2026_10_10_000009_create_notifications_table.php` — `8ed086ee6290efc9ca90b3d1297bc05bab7eee6242710e6f7787d8e993f4e1e4`
- [ ] `database/migrations/2026_10_10_000010_add_restricted_to_documents_table.php` — `de2c034a85e31ba232aab746b87f8197cb7dcd6ea549039e16ad439f33d6d169`
- [ ] `database/migrations/2026_10_10_000011_make_activity_document_nullable.php` — `1ffe4b9127a1b51c982c959770e05b399f8967e47637b9ffad515762c2821b3a`
- [ ] `database/migrations/2026_10_10_000012_add_active_session_id_to_users_table.php` — `8aef1d4960a4f67d1b5a9d8c7afd0d40a0a3d07a989eec4f69aa1d33053efd46`
- [ ] `database/migrations/2026_10_10_000013_add_peak_query_indexes.php` — `a33835449fccc1a69d619080a2dd71fd21eca2545c5952304f7018a5522affc4`
- [ ] `database/migrations/2026_10_11_035823_create_council_contacts_table.php` — `8002a5f4b465caff9da41446dba595a1e3a6a88b15e55d3c6de1ae7fdc177e19`
- [ ] `database/migrations/2026_10_11_040934_synchronize_council_contact_roles.php` — `37cde8c18c5ea56972ca70387c821fd519e27f686c1ea6329a8ad6c9658925f4`
- [ ] `database/migrations/2026_10_11_050444_backfill_uim_identity_keys.php` — `376fad8a8cfe3ea15c6ced87fafa10eae50cb65cdb55d775fcfc09726f83eca0`
- [ ] `database/migrations/2026_10_11_051133_create_committee_requests_table.php` — `10066c977e21fb3735966a200129e4b767b75f2c50f16b961136648a5578ee3d`
- [ ] `database/migrations/2026_10_11_051153_create_committee_request_activities_table.php` — `08148bb49aaf8ebb4e8a277d856586836313298e408833ff243b63a59e032ff1`
- [ ] `database/migrations/2026_10_11_054847_create_user_committee_assignments_table.php` — `53a19a1a4d4787a5e1c8f14f7ecfdbfd5c1af087194c2268fa823d7f61e4ad90`
- [ ] `database/migrations/2026_10_11_123037_merge_directory_committees_into_uim_content.php` — `c73b155ca314311b60e81f01cf56a1dfd4087d7d8f59d4c71cdec31b106ec47d`
- [ ] `database/migrations/2026_10_11_124459_normalize_uim_committee_metadata.php` — `3a3feca243f33cad1973b80ee628b561262fa990c0593834b3a5372cec5bfb92`
- [ ] `database/migrations/2026_10_11_142136_add_workflow_fields_to_committee_requests_table.php` — `eda4112a1fefb27e9e1f76152c80366e97b503795b6f6c8f18459da6323fe9fc`
- [ ] `database/migrations/2026_10_11_230450_add_administrative_scope_to_users_table.php` — `fa64454fd89cf5be24bb244ece58d6f4fc0effad4193906b4d6d7a0aeddd2a56`
- [ ] `database/migrations/2026_10_11_232220_add_recipient_user_to_document_shares_table.php` — `de31f307b847faf8d54fb3a60c5e093b73fe97a2fcb3a16e2c331a069138501f`
- [ ] `database/migrations/2026_10_12_170333_add_requested_item_to_document_requests_table.php` — `c87578d67f276145627a668e4043e04a5a351b1a29406b295d9373698430ef41`
- [ ] `database/migrations/2026_10_12_180044_add_phase3b_workflow_fields_to_committee_requests_table.php` — `2a147647cfa1bef4c8184c0d9460353860b52faa5ca2105bcc52e75bb4152394`
- [ ] `database/migrations/2026_10_12_180045_create_committee_workflow_authorities_table.php` — `e0cc81f4f8a0c5c1c591b504753af3549786289f684167f0129c11d51cd98855`
- [ ] `database/migrations/2026_10_12_180213_create_committee_workflow_authority_events_table.php` — `7d4135126f864ccbcecb74cc3c47dc040e343715d0951823cc0bac27e8a87f52`
- [ ] `database/migrations/2026_10_14_072426_create_document_status_histories_table.php` — `fa83a6bb99b74bc3ca8702696c0ef6b3e71a1fe32def7c9f6a6098d2bd29e71a`
- [ ] `database/migrations/2026_10_14_072427_add_workflow_status_to_documents_table.php` — `1c77af812c99ce7b3c74a84b91583ae6bff47648b81ff000df36112a178ac2aa`
- [ ] `database/migrations/2026_10_15_103641_create_guest_request_tables.php` — `3147c43848e76691cb074a5b4bd0457c5cf448214de7360565ce339fe2c00dfc`
- [ ] `database/migrations/2026_10_16_031440_add_import_columns_to_committee_requests_table.php` — `6c0469d83e0ba5f30c3bfe47387eb2903cc256874b2fd55211774f2b0741c541`
- [ ] `database/migrations/2026_10_16_031441_create_committee_import_receipts_table.php` — `8b83c4b3e127feb43a5e2a95ab8a17f820dbe05834391f111d5ed8691ea63edf`
- [ ] `database/migrations/2026_10_16_102724_add_tracking_fields_to_guest_requests_table.php` — `e599d105df721838a215ea10b781eacea20f1d99be0cb1eadb837be8cc5eb533`
- [ ] `database/migrations/2026_10_17_011008_add_fulfillment_fields_to_document_requests_table.php` — `a81ed7594f4c7bd09c40e9fa69d324c5cbacaac32481a54f6b04e98937cce14c`
- [ ] `database/migrations/2026_10_17_011311_add_prepared_document_to_document_requests_table.php` — `fa0318b35b620000050b73fccde1cd330f09d87c972f81d8c2ff455302b77e64`
- [ ] `database/migrations/2026_10_17_011603_add_guest_fulfillment_fields.php` — `5476b07f16985e61be7dd6df36ce45a6d0f0c94602b26ebd6a06c543fa26ba85`
- [ ] `database/migrations/2026_10_17_012000_add_optional_request_fulfillment_links.php` — `a274a55c0a98b844589a72498419bd9d83554eac38a243000906b1f13c16e3e0`
- [ ] `database/migrations/2026_10_24_000000_add_expires_at_to_user_committee_assignments_table.php` — `11fcf5deb35268181c088a1ea255054313e92ac329c8ab7df3f407b28f04a48c`
- [ ] `database/migrations/2026_10_24_010000_create_folders_table.php` — `fff720e7d2e3d0607294beeab6dd4381d302ad5bc8b711900ed82bd24e93cf59`
- [ ] `database/migrations/2026_10_24_010100_add_folder_id_to_documents_table.php` — `f20aadd041aad1eb10d9434fd27a4a58e1be57ea8ae4db5e1b2bbe1cbcb282f3`
- [ ] `database/migrations/2026_10_24_075535_create_document_versions_table.php` — `567eaa047a20daa2816ef45a15101b5aaf8912719883ab5dae55f935ccce8ff0`
- [ ] `database/migrations/2026_10_24_075536_add_document_version_links_to_shares_and_guest_grants.php` — `43eec11194d43915bea276bb42a07e4130a79203098c40054913b9623ed2375b`
- [ ] `database/migrations/2026_10_24_075537_add_archive_fields_to_documents_table.php` — `98bc80c24a44373cba40f694f9dc197974fc4dab78ddc71ec32f9329ff9f2b97`
- [ ] `database/migrations/2026_10_24_081702_allow_document_activity_export_rows_without_document.php` — `ace71c39ac0d1ab9935a45ec43c66e7d3afb8738eac550c8346dc6da5fd34171`
- [ ] `database/migrations/2026_10_30_000832_add_personal_ownership_to_folders_and_create_folder_placements_table.php` — `9fceafe6cc4e5430c91c33ef8e23b55952960697e2ad2541804b7694c9c71e10`
- [ ] `database/migrations/2026_10_30_000900_normalize_root_owner_key_column.php` — `86073f29d1c31a752b73a4b5125e6a0425abe72c28537e22cd80ceeb23ed5b7d`
- [ ] `database/migrations/2026_10_30_001000_enforce_folder_sibling_uniqueness.php` — `72d82b16bd016f2afddd5bab263a3ee4c820f3f7a6b9fdffc67a48aa5fbb8c9a`
- [ ] `database/migrations/2026_10_31_000001_create_user_pinned_folders_table.php` — `abe7ac38b6e37f93146345b720e24c4e8e646bdc003aad3008dfc09e8519a71f`

## 4. Owner sign-off

```text
Case: ____________________  Attempt: ____  Schema: ______________________________
Source SHA-256: ____________________________________________________________
D-3 approval ID: ______________________  Measured at (UTC): __________________
Manifest SHA verified: yes / no
Frozen paths 52/52 verified: yes / no
Ledger migration verified: yes / no
Migration count = 53: yes / no
Required tables present: yes / no
Audit rows = 0: yes / no
Owner name: __________________________  Date: ______________________________
Decision: ACCEPT / STOP
```

Any mismatch is a stop condition. Preserve the receipt and measured output; do not repair,
retry, reset or reuse the schema.
