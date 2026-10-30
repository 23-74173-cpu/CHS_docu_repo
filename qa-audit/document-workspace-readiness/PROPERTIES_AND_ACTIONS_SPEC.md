# Permission-Filtered Properties and Actions Contract

This is a proposed presentation contract, not an authorization change. Existing policies/services remain authoritative. Every action must re-fetch and reauthorize at execution time; UI visibility is not permission.

## Document properties

| Field | Source | Member owner/committee | Shared recipient | Executive | Adviser/legacy admin |
|---|---|---|---|---|---|
| Title/description | `documents` | If document visible | If document visible | If visible under executive scope | If visible |
| Original filename, type, size | `documents` / `DocumentVersion` | Visible doc | Visible approved version only | Visible doc | Visible doc |
| Committee and current folder name | `committee_key`, `folder_id` | Committee identity; folder only if `FolderPolicy@view` | Same; inaccessible folder shown as neutral restricted/no location | Only metadata allowed by document view; no folder traversal | Broad admin access |
| Uploader/owner identity | `uploaded_by` | Existing detail renders uploader; confirm policy/committee expectation | Avoid disclosing personal fields beyond existing visible metadata | Only uploaded/direct-share documents | Admin |
| Status/current workflow step | `status`, history | Visible doc; actions only via workflow policy | Do not reveal pending revisions; downloads remain approved pinned version | Visible metadata under scope | Admin/override as authorized |
| Version count/history | `DocumentVersion`, status history | Owner/committee as existing `viewVersion` allows | Approved versions for active pinned share only; no draft history | Scope-limited | Admin |
| Active shares | `DocumentShare::active()` | For owning/authorized request context; request details manage request-sourced grant via `manageGrant` | Only own receiving context; do not enumerate unrelated committees/users | Direct personal shares only when independently authorized | Admin share panel |
| Revoked/expired grants | Share rows | Only grant-owning context authorized to manage request-source grant; avoid broad historical recipient list | Do not expose grant history | As authorized | Admin |
| Physical `stored_path`, SHA-256 hash | storage/version fields | Never show | Never show | Never show | No ordinary UI need; omit even for admins |
| Download/preview | private stream route | `DocumentPolicy@download` plus pinned version | Active share + approved pinned version | `download` check | Admin policy |
| Activity | `DocumentActivity` | Existing controller passes activity only to admin or owning committee (`_results` line 104) | Avoid foreign activity | Scope-filtered | Admin |

## Folder properties

Show name, authorized breadcrumb, direct visible document count, child count if already safely computed, creator/timestamps/activity where appropriate, scope label (committee / Council Shared / My folders), archive state, and grant level/expiry only to grant managers or authorized recipient context. Never show unauthorized descendants, document titles, hidden counts, grant subject details, or internal path. Folder grant is a navigation permission only and is not document authorization.

## Context action matrix

| Action | Document | Folder | Existing enforcement / UI recommendation |
|---|---|---|---|
| Open details | Visible document | Visible folder | Existing scope/policy lookups; Properties replaces or supplements modal consistently |
| Download | Visible approved/pinned version as relevant | n/a | `DocumentPolicy@download`, `viewVersion`, private stream |
| Upload/create | Upload to committee or authorized shared destination; personal placement does not change canonical document | Create under manageable active parent | `DocumentPolicy@upload`, `FolderPolicy@acceptDocument/createIn`; reuse current routes |
| Rename metadata | Uploader or authorized admin | Manage non-root folder | `DocumentPolicy@update`; `FolderPolicy@manage`; no rename-as-copy shortcut |
| Move | Same scope/committee only; source and destination live; stale source conflict | Same scope/owner; cycle/depth checks | `FolderService::moveDocument/moveFolder`; require reauthorization and current source on submit |
| Place in My folders | Per-user personal placement only (dirty worktree) | Manage own personal tree | Do not alter canonical folder, ownership, status, or shares; **not accepted yet** |
| Share/release/extend | Admin global share; committee request-source grant controls via request context | Council Shared root grant only by sensitive admin | Never infer from selection; request flow and document sharing remain distinct |
| Archive/restore | Existing archive/restore, no regrant on restore | Archive/restore non-root; only empty delete | Confirm dialog; preserve binaries/versions/history and revoked grants |
| Copy | No generic binary copy | Not applicable | Do not offer in MVP; rejected-document action creates fresh draft requiring bytes |
| Bulk | Not currently available | Not currently available | Defer; if approved, per-item authorization, explicit results and independent audit |

## UX consistency across devices

- Desktop: selected item Properties panel; action menu may supplement but never hide essential actions.
- Tablet: Properties drawer; keep originating selection and focus.
- Phone: single-column details sheet/full-screen dialog; actions in an explicit bottom sheet with labels and confirmations.
- Destructive/state-changing actions continue through `data-confirm` / `UIMConfirm` (`docs/agents/frontend.md:62-69`). No native confirm/alert.
- Validation errors must be associated with fields, preserve form values, and be announced. Do not put multiple simultaneous hidden detail modals into a screen-reader browse path without testing.

## Workflow continuity rules

1. “Approve request and share” creates a committee grant only after existing request policy/service validations.
2. “Prepare document” creates a draft linked to pending request; it still requires Project Head review and Facilitating Officer approval.
3. When document becomes approved, service rechecks requester eligibility and grants access, marking delivered; it does not mark fulfilled.
4. Requester confirmation remains a separate action that validates live access and pinned approved version.
5. Folder move, placement, pin/favorite, copy, archive, or restore must never silently create, renew, revoke, or widen a grant.
