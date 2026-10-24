# Folder Permission Matrix — Phase 2–3

Folder permission is independent of document permission. “Manage folder” never
means “read every document in it.”

| Actor / context | Committee roots | Council Shared root | Shared grant management | Document boundary |
| --- | --- | --- | --- | --- |
| Active member of a committee | View/manage own committee root and descendants; create, rename, move, archive, restore, delete-empty | No access unless explicitly granted | No | `DocumentPolicy` / `Document::visibleTo()` still applies |
| Multi-committee member | Only the active committee context is visible; switching cannot leave stale folder data | Only if granted for that active context or as a user | No | Active committee plus active document shares |
| Member with shared **view** grant | Own committee roots only | View shared folders and folder activity; no create/rename/move/archive/delete/upload | No | Only documents the document policy already exposes |
| Member with shared **manage** grant | Own committee roots only | View/manage shared folders; create/rename/move/archive/restore/delete-empty; upload/move documents within shared scope | No | Document policy still decides document content |
| Unassigned member | No committee root | Only an explicit user grant | No | Fails closed; no committee documents |
| Super Admin / legacy admin (`canBypassCommitteeScope`) | Full view/manage | Full view/manage | Yes, grant/revoke shared root | Admin document policy; all documents |
| Executive admin | No folder bypass; admin documents route is not authorized by `manageMembers` | Only an explicit shared grant if one exists | No | Executive document policy remains narrower |
| Demo committee member | Demo root only when `committees.allow_demo`; labelled `DEMO / UNVERIFIED` | Only if explicitly granted | No | Demo records remain synthetic |
| Unknown / disabled committee key | Denied | Denied | Denied | Fails closed |

## Operation checks

| Operation | Required server-side checks |
| --- | --- |
| Browse folder | `FolderPolicy@view`; active committee context for committee folders; archived ancestors denied |
| Create child | `FolderPolicy@createIn`; parent active; depth ≤ 4; unique sibling name |
| Rename | `FolderPolicy@manage`; not root; active folder/ancestors; optimistic `updated_at` |
| Move folder | `manage` source, `createIn` destination; same scope/committee; no cycle; depth; unique sibling; stale `updated_at` |
| Archive / restore | `manage`; not root; restore requires active parent chain |
| Delete empty | `manage`; not root; no children and no documents (including trashed) |
| Upload to folder | `DocumentPolicy@upload` for owning committee; destination `view` + `acceptDocument`; active/known committee; same committee for committee folders |
| Move document | Document `visibleTo` + `update`; destination `view` + `acceptDocument`; same scope; source check; committee match; active destination; stale source rejected |
| Grant / revoke shared | Sensitive administrator + shared root only; known committee or existing user; expiry validation |
| Counts / child cards / breadcrumbs | Scoped by `FolderAccess` and `Document::visibleTo()`; no descendant count leakage |

## Shared-area provisional policy

Council Shared is deny-by-default. An unexpired grant on the shared root is required.
View and manage are separate; grant management is limited to sensitive
administrators. Final council policy still requires sign-off.

## Enforcement locations

- `app/Policies/FolderPolicy.php`
- `app/Services/FolderAccess.php`
- `app/Services/FolderService.php`
- `app/Http/Controllers/FolderController.php`
- `app/Http/Controllers/Member/DocumentController.php`
- `app/Http/Controllers/Admin/DocumentController.php`
- `tests/Feature/FolderDmsTest.php`
- `tests/browser/folder-dms.mjs`
