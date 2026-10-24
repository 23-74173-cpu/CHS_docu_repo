# Implementation roadmap

Effort: S/M/L are relative engineering estimates, not commitments. **Must-have before ten-committee rollout** items precede **should-have soon** and **nice-to-have**. No implementation was performed by this audit.

## Phase 0 — Council decisions and operational truth (must-have; M)

**Change:** Validate the seven provisional identities/full names, official directory data, committee membership rosters, active positions, request types, responsible owner, and current Google Forms boundary. Decide the same core workflow and review/approval role mapping for each committee.

**Likely areas:** `UimContent`, committee configuration, admin committee/member workflows, roster import, authority administration, request forms.

**Data safety:** Treat `directory-01..07` as placeholders; do not convert those keys into stable operational IDs without a reviewed mapping. Preserve three existing operational keys and historic records.

**RBAC acceptance:** Every validated committee can be assigned; unknown and inactive keys fail closed; one multi-committee person has one account; revoked assignment loses access; each committee has eligible reviewer and approver configured; executive/admin boundary preserved.

**Browser acceptance:** At 320/390/768/1440, member can identify active committee, see only enabled workflows, receive clear empty/unconfigured state, and switch contexts without stale content. Admin can inspect readiness for each committee.

**Tests:** Data mapping, assignment validation, 10-key matrix, positive/negative access probes, form kinds, reviewer/approver eligibility/separation, context switch. **Dependency:** client decisions. **Effort:** M.

## Phase 1 — Ten-committee operational vertical slices (must-have; L)

**Change:** Activate all approved committees on the common workflow, configure authorities, onboard validated members and test request/review/approval end-to-end committee by committee.

**Likely areas:** `config/committees.php`, `CommitteeWorkflowAuthorities`, `StoreCommitteeRequest`, `CommitteeRequests`, member/admin request views, member assignment options, seeders and Feature/Browser tests.

**Data safety:** Additive configuration/schema only; no rewrite of historic request committee keys. Keep unknown keys rejected. Ensure unconfigured committee cannot accept submissions.

**RBAC acceptance:** Tests for all ten scopes, active/inactive assignments, cross-committee access, authority separation, admin override and no public visibility of private records.

**Browser acceptance:** For each committee, member submit → reviewer claim/review → approver decision → creator sees outcome; denial and missing-authority states also checked at requested widths.

**Tests:** Existing targeted tests plus parameterized ten-committee tests; synthetic role/browser tests. **Dependency:** Phase 0. **Effort:** L.

## Phase 2 — Folder authorization and data foundation (must-have for folder DMS; L)

**Change:** Adopt Option A; add stable-ID folder table and nullable document folder FK, explicit folder policies, private committee roots, separately granted Council Shared area, audit events and migration/backfill.

**Likely areas:** new Folder model/policy/service, migrations, `Document` relations, scoped query services/controllers, policies, private document views, tests and migration verification.

**Data safety:** Preserve original binary path/hash, owner, status, share grants, approvals, request associations and history; backfill only organization pointer. Add reconciliation/rollback procedure and no-cascade behavior.

**RBAC acceptance:** Foreign folder/list/breadcrumb/search/count/preview/download 404 or safe denial; no share implies folder grant; shared-root placement grants nobody; moves do not modify document authority/status/shares; revocation immediately removes access.

**Browser acceptance:** Private root and explicitly granted shared area are visually distinct; accessible breadcrumbs and empty/denied states; mobile list usability; no overflow at 320/390/768/1440.

**Tests:** Migration/backfill hash comparison, owner/share/unknown-key matrix, cycle/depth/concurrent move, direct URL probes. **Dependency:** Phases 0–1 and shared-area decision. **Effort:** L.

## Phase 3 — Folder MVP browse and safe organization (must-have; M/L)

**Change:** Add create/rename, upload to current folder, move within same scope, empty-only delete or archive/restore, breadcrumbs, scoped filters/sort and audit history.

**Likely areas:** folder service/controllers/Form Requests/Blade templates/JS only where needed; file upload modal; activity log and focused browser tests.

**Data safety:** Transactions, stable IDs, normalized duplicate-name rule, bounded depth, no physical path from user input, no cross-owner transfer in ordinary move.

**RBAC acceptance:** Every operation authorized on source and target; archived target blocked; no implicit approval/share; item-level audit; no mass assignment of owner/grants.

**Browser acceptance:** Keyboard-only navigation, focus restore, explicit destination and confirmation, meaningful validation/failure, upload progress/error, 44px targets and narrow viewport checks.

**Tests:** CRUD validation, direct-IDOR, transaction rollback and concurrent moves, upload destination, accessible browser walkthrough. **Dependency:** Phase 2. **Effort:** M/L.

## Phase 4 — Retention and immutable document versions (must-have before broad records use; L)

**Change:** Decide archive/retention policy; add recoverable trash/restore and immutable version records; define reapproval and which version active shares/fulfillment references.

**Likely areas:** documents storage service, models/migrations, workflow transitions, request delivery/share details, activity/audit and admin UI.

**Data safety:** Never overwrite approved binary in place; immutable version object keys/checksums; staged migration of legacy files; delayed purge with explicit authorization.

**RBAC acceptance:** Version download obeys current document/folder access; replacing a file does not retain approval unless policy explicitly says so; recipients see only approved version; restore cannot resurrect revoked access.

**Browser acceptance:** Version timeline labels actor/date/status; clear current approved version; archive/restore confirms outcome and handles missing object safely.

**Tests:** hash/integrity, transition/reapproval, share and guest delivery reference, retention purge boundaries, restore and audit. **Dependency:** council retention and version policy. **Effort:** L.

## Phase 5 — Search and action center (should-have soon; M/L)

**Change:** Unified permission-filtered search and aggregated My Tasks for assigned review/approval/deadlines/requests.

**Likely areas:** scoped query services, indexes, member shell/search, action/dashboard metrics, notifications.

**Data safety:** Scope before count, serialization, pagination and autocomplete; limit query length/rate and result windows; no sensitive data in analytics.

**RBAC acceptance:** Search hit/count/autocomplete and task metadata follow same policies; direct fetch reauthorizes. Revoked assignment/share removes results.

**Browser acceptance:** Search is scoped visibly to committee/workspace; keyboard and mobile flow, no hidden count leakage; tasks link to actionable page and distinguish overdue/blocked.

**Tests:** cross-committee search IDs/counts, query performance on synthetic scale, stale authorization, task fanout. **Dependency:** Phase 2 folder policy. **Effort:** M/L.

## Phase 6 — Governance, reporting and optional enhancements (should-have/nice-to-have; S–L)

**Change:** Add report/export, templates, ownership transfer, saved views, quotas, bulk organization, comments/mentions only where measured value is established.

**RBAC acceptance:** exports are scoped and audited; CSV formula injection mitigated; template cannot vary core workflow; transfer keeps historical actor; bulk actions have item-level policy/audit and safe partial failure.

**Tests/UX:** focused abuse and responsive tests for each commissioned slice. **Dependency:** stable ten-committee workflow and folder permissions. Bulk actions, quotas, year workspaces and mentions are deferred by default.

## Release gates

1. Ten committee configurations and real roster mappings signed off; all-ten automated positive/negative tests green.
2. Folder policy and document policy independently tested; private storage and backup/restore drill evidenced.
3. Targeted backend tests, Pint, browser checks at 320/390/768/1440, selected axe checks, keyboard walkthrough and deployment worker/scheduler check.
4. Additive migration rehearsed with production-like synthetic volume; file hashes/counts reconciled; rollback/forward recovery documented.
