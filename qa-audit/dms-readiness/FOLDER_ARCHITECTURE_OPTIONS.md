# Folder architecture options

## Current baseline

**VERIFIED SOURCE:** Documents currently have a stable committee owner (`documents.committee_key`), uploader, metadata, private storage path/hash, status, soft deletion, share records, status history and activities. There is no folder model/table, `folder_id`, academic-year key or binary version table in the inspected schema. Existing authorization is document-level and committee/share aware; private physical paths are not a user-facing URL.

## Viable options

| Option | Model | Benefits | Costs / risks | Migration |
|---|---|---|---|---|
| **A — Scoped virtual hierarchy (recommended MVP)** | `folders`: stable ID, `committee_key`, nullable `parent_id`, display name, state, creator/audit timestamps; `documents.folder_id` nullable. Private roots per operational committee and a separately modeled Council Shared root/grant. Hierarchy is virtual; binaries remain on private storage. | Smallest conceptual change; committee ownership stays canonical; rename/move does not relocate private binaries; natural authorization and gradual rollout; can later add year metadata. | Need cycle/depth/parent checks, duplicate naming policy, hierarchy concurrency handling, folder-level ACL/visibility, and folder-root migration. | Additive migration; create one private root per operational committee; put current documents in that root by committee; leave historic document rows, hashes, status and share rows unchanged. Backfill transaction + counts/reconciliation. |
| **B — Workspace/year-scoped extensible hierarchy** | `workspaces` with committee, academic-year and lifecycle; `folders` reference workspace and parent; documents reference folder, while document owner remains immutable or explicitly represented. Explicit workspace memberships/grants. | Better for officer handover, archives, multiple years, future workspace types and governance metadata. | Larger model and authorization graph; duplicate membership/share semantics likely; migration and admin UX more expensive; risks overbuilding before ten committees are activated. | Add workspaces first, map each operational committee/current year, then folders/documents. Requires council decisions for year boundaries, continuity and archive access before useful migration. |

## Recommendation

Start with **Option A**, after committee rollout and share semantics are agreed. Use a nullable `folder_id` backfill and stable IDs. Do not put permission meaning into a path string or move binary objects as part of ordinary folder operations. Keep Council Shared distinct from “all committee roots”: it should be an explicitly granted shared workspace/root, not a virtual view that bypasses document policies.

## Authorization and data invariants

1. A folder has exactly one owning operational committee, or is marked as a dedicated shared-area folder with explicit, current grants. Unknown keys and missing parents fail closed.
2. A private child inherits its owner scope; the server validates parent ownership on create/move. Do not infer folder access from document share access or vice versa.
3. Every list, breadcrumb, count, search result, autocomplete, preview, download and API response scopes folders and documents before lookup. Return 404 for inaccessible IDs where consistent with current document behavior. Avoid leaking names/counts through parent aggregates.
4. A document keeps its canonical committee owner. Folder move does not change `committee_key`, uploader, workflow state, approval history, active share grants, expiry, request links, or physical object. It is an audited organization event only.
5. Cross-committee movement is not an ordinary folder move. First define a separately authorized ownership-transfer workflow; require a deliberate actor, source/destination authority, transactional metadata change, review of existing shares, request links, notifications and audit records. Never silently grant destination access.
6. Council Shared requires explicit access grants and revocation semantics. Do not treat an approved document as globally shared merely because it is placed beneath a shared folder. A move into Shared cannot publish, approve, or widen access.
7. Preserve private streaming and stored binary integrity. Folder names are display metadata only. Escape names; reject separators/control characters as policy requires; do not concatenate user paths into storage keys.

## CRUD, hierarchy and failure handling

- **Create/rename:** validate owner scope and sibling uniqueness in a transaction; normalize uniqueness consistently. Decide whether duplicate names are forbidden per parent (recommended) and case-fold behavior across MySQL/MariaDB.
- **Move folder:** lock the moved node and destination; reject self/descendant parents (cycle), cross-workspace/owner mismatch, archived destination, and depth beyond a configured conservative limit. Compute ancestry server-side; never trust a submitted path. Define behavior for concurrent moves and retry/deadlock handling.
- **Archive/restore:** archive subtree without altering documents' status/share grants. Restore only under an active parent and preserve authorization. Track actor/reason and timestamps.
- **Delete:** MVP should permit deletion only when empty; archive/restore first. No cascade-delete of documents or binaries. Bulk delete should not exist initially.
- **Bulk organize:** defer. If later added, authorize every item individually, record per-item outcome, use bounded transactions, and never report hidden foreign IDs in partial-failure messages.
- **Depth:** MVP recommendation: maximum 5 nested levels (including root policy explicitly); reject over-limit operations server-side. Confirm with council before UX commits.
- **Races:** use row locks for moves/updates; enforce a unique sibling-name constraint where DB collation semantics are validated. MySQL/MariaDB concurrency behavior needs tests. Avoid recursive unbounded SQL; fetch bounded ancestry or use a deliberate closure/path strategy only if measured.

## UX MVP

Private root → nested folder list with breadcrumbs, “up one level,” clear committee context, folders before files, type/status labels, sorting and filters. Offer list mode first; optional grid later. Keyboard-accessible links/buttons and focus restoration; mobile-friendly cards/actions; no hover-only controls. Empty, loading, permission-denied, archived and upload-error states must be designed. Upload target is always visible and validated server-side. Search initially stays within the current authorized workspace; unified search is a later slice.

## Migration and failure scenarios

1. Add folder table and nullable FK in additive migrations; do not edit applied migrations.
2. Create root records only for committees that are operational at migration time; leave directory-only committees unprovisioned until approved activation. Create the dedicated shared area only after grant policy is approved.
3. Backfill each existing document into its owner root without changing `stored_path`, hash, status, timestamps, shares, requests or workflow history. Reconcile counts/hash samples before/after. If a root cannot be created, leave folder null and continue using current safe document list behavior; never make documents public as fallback.
4. Test rollback strategy: forward-compatible schema rollback only after confirming no folder references; do not delete stored binaries or destroy organization metadata in schema `down()`.
5. Acceptance tests: foreign folder ID cannot reveal name/count/path; descendant cycles and over-depth rejected; access removed when grant revoked; folder move leaves approval/share/history unchanged; shared-root placement grants nobody; download still policy checked; archive/restore preserves existing access semantics; backfill preserves file hash and request associations.

## Explicit uncertainties

Council has not yet confirmed nested folder need, academic-year partitioning, whether Council Shared is a folder or workspace, who administers its grants, whether folder grants may include individuals, and desired archive/retention duration. Defaults are listed in [OPEN_QUESTIONS.md](OPEN_QUESTIONS.md).
