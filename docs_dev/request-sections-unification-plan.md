# Task: Unify request-section presentation

> **Status (23 November 2026): implementation complete for the approved
> presentation scope.** This plan began as a pre-implementation plan. Its original
> no-commit guardrail and unchecked boxes below are historical and are superseded
> by the committed request-list layout fix and the completed source/offline work.

## Scope
Apply the approved Option A presentation to applicable request sections while preserving each request family's own policies, fields, workflow, confirmation owners, attachment handling, and retention rules.

## Phases
- [x] Inventory request route families, current list/detail surfaces, and UI owners.
- [x] Map each family to applicable overview, full-detail, workflow, and management contracts.
- [x] Implement the smallest reusable presentation changes without changing backend behavior.
- [x] Update focused offline/source tests and run authorized offline verification.
- [x] Report changed sections, uncovered capabilities, and runtime gaps.

## Guardrails
- Preserve the dirty development worktree; do not touch unrelated H4 work.
- No policy/controller/service/schema changes unless a required UI contract cannot be met without one; if so, stop and report rather than invent workflow. This governed the original presentation scope; later Committee Request draft-management work is documented separately.
- No database, migrations, seed, Docker, or authenticated browser execution was
  performed. A focused local UI/layout commit was later authorized and created;
  push and deploy remain unauthorized.

## Current verification boundary

Source guards, synthetic/offline browser fixtures, Blade compilation, JavaScript
syntax checks, and scoped formatting checks cover the completed presentation work.
Database-backed Feature tests, authenticated browser acceptance, real-device
accessibility, deployment, and production acceptance remain **NOT VERIFIED**.

## Decisions
| Decision | Rationale | Status |
|---|---|---|
| Use one presentation-only compact overview primitive; keep family-specific cards, detail bodies, and action forms in feature-owned callers | Request models and policies differ; share the surface without encoding workflows in the component | Adopted |
| Keep public guest intake and token receipt/delivery routes outside the authenticated workspace migration | They are capability workflows, not queue-detail pages; preserve identity and token semantics | Adopted |
| Add GET detail entry points for Document Request/Offer and committee-scoped Guest Request only where the existing `view` ability and `visibleTo` scope already allow; preserve exec guest metadata-only oversight | A full-detail link otherwise needs an authorized destination; no new policy/ability is needed, but callers must apply existing scope before binding | Adopted, test first |

## Errors / blockers
| Finding | Resolution |
|---|---|
