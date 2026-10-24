# Phase 2–3 Design Decisions — Secure Folder DMS

Date: 2026-10-24  
Scope: guarded testing database `chs_uim_test` only. No production, staging, or real records were used.

## Decision 1 — Virtual folder hierarchy (Option A)

Folders are database rows, not filesystem directories and not URL slugs. A document's
organizational placement is `documents.folder_id`; the private binary remains at its
existing `stored_path` on the `documents` disk. Moving a document never moves or
rewrites the file.

Why:

- Existing private storage, checksums, approval states, shares, requests, and history
  remain authoritative.
- Authorization can use stable IDs and policy checks, not mutable names or paths.
- Rollback and reconciliation can preserve document bytes independently of folder
  metadata.

## Decision 2 — Roots and demo separation

`FolderProvisioner` creates one root per enabled committee plus one distinct
`Council Shared` root.

- Guarded testing/UAT: 11 roots (3 stable committees + 7 synthetic `demo-*` slots +
  Council Shared).
- Production intent: 4 roots (3 real committees + Council Shared) because
  `committees.allow_demo` is false outside local/testing.
- Demo roots are named with `DEMO / UNVERIFIED` and remain synthetic. They are not
  real council onboarding.

The migration provisions roots from current config. `FolderProvisioner::ensureAll()`
is idempotent and is used by the UAT seeder. A future committee-config change needs a
deliberate provisioning run; it is not created by a request-time side effect.

## Decision 3 — Folder permission boundary

Folder permission and document permission are separate:

- Committee folder: active membership in the folder's known committee. Any active
  member may organize that committee's folders; this is a deliberate shared-team
  model, not per-folder ownership.
- Council Shared: deny by default. Access requires an explicit, unexpired grant on
  the shared root. View and manage are separate.
- Grant management: sensitive administrators only (Super Admin or legacy admin).
  Grants can target a known committee or an existing user.
- Grants are implemented on the shared root only. A shared child inherits the root
  grant; there is no child-level grant UI.
- A folder grant never grants a document. Document access remains `DocumentPolicy` /
  `Document::visibleTo()` / active shares.

Unknown, malformed, disabled, or demo-disabled committee keys fail closed.

## Decision 4 — Same-scope moves only

Folder moves and document moves are same-scope only:

- Committee folder → same committee folder.
- Council Shared folder → Council Shared folder.
- Committee ↔ Council Shared moves are rejected.
- Moving a document to a folder does not change its owner committee, uploader,
  approval status, shares, binary path/hash, request links, or status history.
- A move writes `document_activities` (`moved`) and a destination
  `folder_activities` (`moved`) row in the same transaction.
- A document cannot be moved into Council Shared unless it already has a folder
  placement; unfiled legacy documents must enter a committee folder first.

This prevents a move from becoming an ownership transfer or an approval bypass.

## Decision 5 — Archive/restore/delete-empty, not recursive delete

- Root folders cannot be renamed, moved, archived, or deleted.
- Archive hides the folder and descendants from members; contents remain in place.
- Restore requires the parent chain to be active.
- Delete is allowed only when the folder has no children and no documents
  (including trashed documents).
- No cascade deletes document binaries. Folder deletion is restricted by foreign keys.

## Decision 6 — Scoped navigation and counts

- Folder lists, breadcrumbs, child cards, sidebar counts, search, filters, upload
  destinations, and move targets are resolved server-side.
- Counts use `Document::visibleTo()`, so a folder grant cannot leak another
  committee's document count.
- When no current folder is selected, the folder workspace is collapsed behind a
  native `<details>` “Browse folders” disclosure. This keeps results above the fold
  on member “All folders” and admin “All documents” views.
- Folder activity is shown as a collapsed “Recent folder activity” disclosure. It
  deliberately does not render document titles; a shared viewer must not learn the
  title of a document they cannot open.

## Decision 7 — Activity and audit

- `folder_activities` records create, rename, move, archive, restore, delete, grant,
  and revoke events.
- `document_activities` records the move with source/destination names for users who
  can already see the document.
- Folder activity UI shows only generic descriptions where metadata could leak
  protected names or document titles.
- Folder activity is retained when a folder is deleted (`folder_id` becomes null).

## Deferred policy questions

- Final Council Shared semantics require council sign-off. The implementation uses
  deny-by-default explicit grants as the safe provisional policy.
- Child-level grants, grant notifications, bulk operations, audit export, and
  per-folder ownership are not implemented.
- Production onboarding of real committees and real shared-area membership is
  outside this guarded UAT implementation.
