# UIM DMS readiness — executive summary

**Assessment date:** 24 October 2026  
**Repository revision:** `d01c4da4c5de0abe8f82420017e62731b2d67afa` (dirty worktree; pre-existing untracked user files preserved)  
**Verdict:** **Not ready for an all-10-committee operational rollout.** The present product has a substantial, working document and workflow foundation for CFIM, CHEAR and CADS. Seven other committee identities are explicitly provisional directory entries, without operational workspaces, real member assignments, request forms, or configurable authorities. This is a known scope gap rather than a defect in those directory records.

## What is supported today

- **VERIFIED SOURCE:** Individual user accounts and active committee assignments support a single account assigned to multiple committees; member pages offer an active-committee context selector for multi-assignment users.
- **OBSERVED RUNTIME / EXISTING TEST ONLY:** Private document upload, metadata, committee-scoped browse/search/filter, multi-stage review and approval, access requests/offers, controlled sharing, guest request delivery, and notification/activity flows exist. Targeted tests passed; the audit's independent synthetic browser probe demonstrated positive and negative access cases.
- **VERIFIED SOURCE:** The `documents` disk is private and has no public serving URL; authorized controllers stream downloads. Upload rules check extension and server-detected MIME. Approval history and activity records exist.
- **MISSING:** No folder model/table or document version model/table was found. The current document experience is status-tab based, not a folder directory.

## Rollout decision and next decision

Do not describe the application as ready for all ten committees until the council validates the seven provisional committee identities, membership/positions, operational needs, and review/approval authorities; engineering then implements and verifies a repeatable per-committee activation process. A common workflow with committee-specific configured authorities is feasible, but current operational authority/form rules are limited to three keys.

**Recommended next decision:** approve a discovery/configuration gate for the seven committees and decide the folder MVP semantics (private committee roots plus a distinct, explicitly granted Council Shared area; whether nested folders and academic-year workspaces are needed now). Start folder implementation only after target committee scoping and current share semantics are agreed.

## Highest-priority risks and gaps

1. **High / rollout gate — 7/10 committees are directory-only.** Public-facing committee cards are not evidence of operational readiness. [Capability matrix](CAPABILITY_MATRIX.md)
2. **High / feature gap — folders are absent.** Existing committee ownership and active shares are a useful base, but a folder requires its own authorization boundary, and a document must retain its approval/ownership semantics when organized.
3. **High / feature gap — immutable document versions are absent.** Current metadata edits do not preserve prior binaries; replacement/revision behavior needs an explicit version and reapproval policy before it is promised.
4. **Medium / operational dependency — private local storage and queue delivery require deployment discipline.** Operations docs call for private-volume backups and a queue worker/scheduler. Deployment evidence and restore drills were not independently verified here.
5. **Medium / verification limit — not all requested visual contexts were exercised in this run.** A stored prior accessibility/browser log and current targeted browser run offer useful evidence, but this audit did not establish full WCAG conformance, assistive-technology behavior, 320px coverage across all role pages, or the complete four-width × ten-committee matrix.

## Folder feasibility

Folders can be added **without replacing the existing document authorization model**, if folders are virtual database objects with stable IDs, committee ownership, and explicit shared-area grants. Keep the document's committee owner, status, share grants, binary path/hash and workflow history independent of its current folder. Scope folder lookup and every descendant/document result server-side; moving a file must never approve it or create a share. See [architecture options](FOLDER_ARCHITECTURE_OPTIONS.md).

## Recommended sequence

1. **First — all-committee operational discovery and activation foundation (must-have):** validate identities and roster data; define common request types, role positions, authorities, administration, onboarding, and negative-access acceptance tests for each committee.
2. **Second — folder MVP foundation (must-have for the proposed folder DMS):** schema, scoped folder policy, migration/backfill, private roots and a specifically permissioned Council Shared area; upload/browse/move controls with audit trail and no implicit publication.
3. **Later — version history/reapproval, action center, archive/retention, search expansion, templates, reporting, and bulk organization:** prioritize with council after the common workflow and folder security boundaries are stable.

The ten requested reports are in this directory. Reproducible commands and exact outcomes are in [TEST_LOG.md](TEST_LOG.md); open council decisions only are in [OPEN_QUESTIONS.md](OPEN_QUESTIONS.md).
