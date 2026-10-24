# OpenCode Execution Prompt — UIM Phase 2–3: Secure Folder Management

## Mandate
Implement the folder-directory MVP **after confirming the Phase 0–1 platform supports all ten committee slots in guarded UAT**. Read `README.md`, `AGENTS.md`, `qa-audit/dms-readiness/EXECUTIVE_SUMMARY.md`, `IMPLEMENTATION_ROADMAP.md`, and `FOLDER_ARCHITECTURE_OPTIONS.md` if present. Use the existing Laravel authorization, document policies, private disk, approval states, and activity trails. This is production-quality feature implementation, not a stand-alone fake UI.

The client wants a file-manager experience with private committee roots, explicit Council Shared area, nested folders, breadcrumbs, safe folder CRUD, uploads and document movement. For seven provisional committees use the isolated mock roster/authority setup from Phase 0–1, never fake public membership.

## Security and environment invariants
- Before migrations/tests/fixtures, prove test-only `APP_ENV=testing`, `DB_DATABASE=chs_uim_test` and write isolation. Never touch real DB or secrets. Do not commit, push, or deploy.
- **Folders are virtual database objects with stable IDs**; do not base file authorization on storage path, mutable names, or URL slugs. Existing files remain on the private document disk.
- A document's committee owner, binary path/hash, status, shares, approval history, request associations, and audit history **must not change from moving it**. A folder share is not an implicit document share. Placement in Council Shared never grants a new document permission.
- Scope every list, count, search, breadcrumb, child lookup, upload destination, move target, preview/download and direct-ID route server-side. Preserve policy checks, 404/safe denial for foreign IDs, and current download authorization.
- No recursive permanent deletion by default. Archive/restore or delete-empty only; no cascades deleting document binaries.

## Implementation
1. Inspect existing document schema, DocumentPolicy, `Document::visibleTo()`, shares, approval transitions, private storage and controllers. Map current legacy documents requiring null folder or backfill.
2. Implement additive migrations: `folders` with ID, parent ID, scope/committee association, archive state, creator, normalized name/order, timestamps; nullable `documents.folder_id` with appropriate FK and indexes. Use database constraints and application checks for cycles, depth, duplicate names within parent/scope, and cross-scope references. Preserve existing document rows and physical files. Add a tested backfill and reconciliation of counts/checksums with rollback/forward recovery steps.
3. Add FolderPolicy, Form Requests, scoped services/controllers, authoritative permission checks on folder and document operations, locking/transactions for concurrent moves. Block inactive/unknown committee, archived destination, moving folder into descendant, cross-owner transfer through move, mass-assignment of grants/owner, and unapproved-content leakage.
4. Add **private committee roots** for all ten operational contexts and a distinct **Council Shared** location requiring explicit grants and visibility controls. Define permissions narrowly; avoid automatic visibility for every council user. Ensure committee context switching cannot show stale data.
5. Implement folder create/rename/nest, accessible browse/navigation, breadcrumbs, scoped filter/sort, upload to selected folder, same-scope move, archive/restore or empty-only deletion, and detailed activity events. Make disabled/error states clear. Build UI consistent with existing institutional white/off-white/pine-green design: unified fonts, predictable cards/list rows, clear statuses, minimal motion, no gradients/glass, responsive at 320/390/768/1440. If Taste Skill/Emil skill is installed, use it as design guidance only; usability/accessibility take precedence.
6. Implement negative tests: source and destination authorization, unknown/foreign folder IDOR, descendant count leakage, unauthorized cross-committee moves, share revocation, missing permissions, concurrent moves, transaction rollback, cycle/depth collisions, archived destinations, upload abuse, stale tabs, and invalid input. Exercise positive UI flows as each representative role and all ten committee contexts. Run full PHP and Playwright regressions. Avoid changing tests merely to mask product defects.

## Evidence and output
Create `qa-audit/implementation/phase-02-03/`: `DESIGN_DECISIONS.md`, `SCHEMA_MIGRATION_RECONCILIATION.md`, `FOLDER_PERMISSION_MATRIX.md`, `SECURITY_TESTS.md`, `UI_PLAYWRIGHT_RESULTS.md`, `REGRESSION_RESULTS.md`, `KNOWN_LIMITATIONS.md`, `CLIENT_ACCEPTANCE.md` plus sanitized screenshots/logs. Report exact passes, failures, skips and untouched real data. If production shared-area semantics remain unspecified, use **deny-by-default explicit grants** and clearly flag that final policy requires council sign-off.

## Completion gate
Only report success if an unauthorized user cannot discover protected folder names/counts/files and moving a document changes **only its organizational pointer + move audit**, not owner/status/share/binary/history. Separately distinguish demo UAT readiness from actual council onboarding. No commits, pushes, deployment, live external emails, or alterations to real records.

Start with source inspection and implement iteratively; don't stop after planning.
