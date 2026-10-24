# Schema and Migration Reconciliation — Phase 2–3

Date: 2026-10-24  
Environment: `APP_ENV=testing`, MySQL `chs_uim_test` only. See
`logs/environment-proof.log` and `logs/migration-rehearsal.log`.

## Additive migrations

### `2026_10_24_010000_create_folders_table.php`

Creates:

- `folders`: `id`, `scope` (`committee|shared`), nullable `committee_key`,
  nullable `parent_id` (self FK, `restrictOnDelete`), `name`, `name_normalized`,
  `depth`, nullable `created_by`, nullable `archived_at`, nullable `archived_by`,
  timestamps.
- `folder_grants`: folder/user/committee subject, `can_view`, `can_manage`,
  nullable `expires_at`, `granted_by`, timestamps.
- `folder_activities`: folder, actor, action, JSON meta, timestamps.
- Indexes for scope/committee/archive, parent/archive, grant subject lookup,
  expiry, and folder activity history.
- A sibling unique index on `(parent_id, name_normalized)`. The parent fixes scope
  and committee, and this form also covers shared children whose `committee_key`
  is null (MySQL treats nullable composite keys as distinct).

The migration inserts roots for the currently enabled registry and the shared
root. In guarded testing this produced 11 roots; production config is intended to
produce 4.

### `2026_10_24_010100_add_folder_id_to_documents_table.php`

Adds nullable `documents.folder_id` with:

- foreign key to `folders` (`nullOnDelete`);
- an index supplied by the foreign key;
- no changes to any existing document column.

Backfill behavior:

- Every existing document with a known committee key is assigned that committee's
  root.
- Documents with an unknown/null committee key remain `folder_id = null` and fail
  closed for folder-scoped discovery.
- Binary path, hash, owner, status, shares, approval history, and request links are
  not touched.

Rollback drops the foreign key and column. The new migration does **not** attempt
to drop the foreign-key index separately; MySQL removes the implicit index with the
column. An earlier draft did so and was corrected before final verification.

## Rehearsal result

Fixture created after a fresh schema:

- 11 roots;
- 3 documents (CFIM, CHEAR, unknown committee);
- 2 document shares;
- CFIM/CHEAR documents filed under their roots; unknown document intentionally
  unfiled.

Recorded hash aggregate before rollback and after both forward paths:
`2827140f85700139c5c96782da8c5ab2916061ba928398ab8bceb26ecd0ec992`.

| Step | Result |
| --- | --- |
| Fresh schema + fixture | 11 roots, 3 docs, 2 shares |
| Roll back `folder_id` only | 3 docs, 2 shares, hashes unchanged; `folder_id` absent |
| Forward `folder_id` | 3 docs, 2 shares, hashes unchanged; known docs filed, unknown remains null |
| Roll back both folder migrations | folders tables absent; 3 docs, 2 shares, hash aggregate unchanged |
| Forward both | 11 roots; 3 docs, 2 shares; known docs filed; unknown remains null |

The documents and shares survived every rollback/forward cycle. Physical files were
not involved because the rehearsal did not move or delete binaries.

## Guarded UAT seed reconciliation

After the final browser runs, `php scripts/uat.php seed` was run against the isolated
UAT environment. Read-only counts:

- users: 43
- assignments: 39
- workflow authorities: 22
- documents: 1
- root folders: 11
- unfiled documents: 0

The UAT document is filed under the CFIM root. `UatEnvironmentTest` asserts this.

## Recovery notes

- Use rollback/forward only against an isolated, backed-up test database.
- Rolling back the folder migrations removes folder metadata and grants; document
  rows, binaries, statuses, and shares remain.
- Rolling forward recreates roots and re-files known-committee documents, but it
  cannot recreate custom folders, grants, or folder activity that were dropped by
  the rollback. Those are metadata, not document data.
- Production rollback requires an explicit maintenance decision; this evidence does
  not authorize one.
