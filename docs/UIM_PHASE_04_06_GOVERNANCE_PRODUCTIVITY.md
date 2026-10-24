# OpenCode Execution Prompt — UIM Phase 4–6: Document Governance and Productivity

## Mandate
Extend CHS SC · UIM's document management features **only after** the ten-committee guarded-UAT workflow and secure folder MVP pass their release gates. The council uses one shared workflow for all committees, with mock users for seven provisional committees in TEST/UAT only. Preserve current Laravel services/policies and do not rebuild working features.

Read `README.md`, `AGENTS.md`, `qa-audit/dms-readiness/EXECUTIVE_SUMMARY.md`, `IMPLEMENTATION_ROADMAP.md`, and preceding implementation evidence. Identify which capabilities already exist before building anything. Keep proposal-specific unknown governance choices visible and fail closed.

## Guardrails
- Execute test fixtures, migration rehearsal, and Playwright only after proving `APP_ENV=testing` and `DB_DATABASE=chs_uim_test`, with safe credentials and no real data access. No commits, pushes, deployments, real email, or live OAuth.
- No silent file overwrite; never implicitly approve a new version. All legacy approvals, shares, audit history and downloaded records must remain correctly attributable.
- No unreviewed permanent delete/retention purge, automated disclosure, or newly broad access rules.
- Never publish mock roster/committee identities as official; the seven provisional committees stay synthetic until client verification.

## Phase 4 — Version and archival foundation (priority)
1. Map current document lifecycle, guest delivery, share/fulfillment references, attachments, audit and binary location.
2. Propose and document **explicit version/reapproval rules**. Safe default: binary revisions are immutable, new revision becomes draft/pending review, previously approved version remains available only to previously entitled viewers when explicitly safe, and recipients may download only the version their grant/fulfillment authorizes. Where ambiguous, gate release behind client decision rather than guessing.
3. Implement version model/storage with immutable blob key, checksum, actor, timestamp, optional revision note, linkage to document and approval state; never overwrite approved storage keys. Backfill legacy current versions additively with reconciliation of hashes/counts, rollback/forward recovery.
4. Implement version timeline, authorized retrieval, safe replacement/reapproval workflow, recoverable archive/trash/restore and audit events. No irrevocable purge feature until retention policy is approved.
5. Test unauthorized historical versions, guest signed delivery, expired/revoked grants, pending revisions, ownership boundaries, concurrency, data integrity and restoration without regranting revoked access.

## Phase 5 — Search and My Tasks (priority after version safety)
1. Audit current scoped document search, filters, notifications, assigned reviews and deadlines; reuse them.
2. Add permission-filtered unified search for documents/folders/requests where warranted. Scope **before** results, totals, snippets and autocomplete; reauthorize direct fetch. Add bounded queries, indices, and rate limits.
3. Add a personalized My Tasks/Action Center for items needing review, approval, assignment, clarifications and due dates. Correctly distinguish actionable, blocked, overdue and completed, and honor active committee context and multi-committee scope. No cross-committee metadata leakage.
4. Verify keyboard/mobile experience and secure negative searches for all committee contexts.

## Phase 6 — Council-requested governance (scoped, no feature bloat)
Implement only high-value, low-risk items explicitly approved in existing docs or confirmed by repo needs, such as scoped reports/exports, reusable request templates, ownership transfer and saved filters. **Do not autonomously add** real-time chat, AI summaries, bulk destructive operations, complex retention purge, workflow builders, or intrusive analytics. CSV exports must guard formula injection. Bulk actions require item-level policy and independent audit events.

## QA and deliverables
- Full PHPUnit + guarded Playwright, selected axe-core if available, keyboard/focus, and responsive checks at 320/390/768/1440 for admin, reviewer, approver, member, multi-committee, unassigned and guest where applicable.
- Recheck whole access model and current 3 committees as well as synthetic UAT for all 10, with rejection of unknown/inactive keys.
- Create `qa-audit/implementation/phase-04-06/`: `FEATURE_INVENTORY.md`, `VERSION_POLICY_AND_DECISIONS.md`, `MIGRATION_AND_INTEGRITY.md`, `SEARCH_SCOPE_SECURITY.md`, `TEST_RESULTS.md`, `DEFERRED_DECISIONS.md`, `CLIENT_ACCEPTANCE.md`, plus sanitized reproducible evidence.
- Final report states exactly what was built, not built, blocked, and unverified; distinguish test readiness from production readiness.

Proceed autonomously within these safe boundaries; if a governance decision is essential, implement independently safe portions and document blockers. Don't stop at a plan. No commits, pushes, or deployments.
