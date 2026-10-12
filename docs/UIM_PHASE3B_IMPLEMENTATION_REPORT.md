# UIM Phase 3B Implementation Report

**Date:** 2026-10-13
**Scope:** Configurable committee submission workflow for CFIM, CHEAR, and CADS.

## Implemented Workflow

Operational submissions now use the following pending stages:

```text
Submitted -> Review -> Approval
```

- Review authority is configured per committee and stage.
- Final approval authority is restricted to active Member accounts holding an active `Facilitating Officer` assignment for the destination committee.
- The final approver and exact assignment are snapshotted when a request enters Approval.
- Stale or changed approval authority requires Adviser reassignment.
- Adviser emergency decisions remain available through an explicit audited override path.
- Executive and Legacy Admin accounts retain their existing visibility behavior but do not receive new normal approval authority.
- Reviewer and approver actions use locked transactions and conditional state checks.
- Notifications are dispatched after successful transaction commit.
- Existing document request, document sharing, and private-storage flows remain separate.

## Data Changes

Added the following additive migrations:

- `2026_10_12_180044_add_phase3b_workflow_fields_to_committee_requests_table.php`
- `2026_10_12_180045_create_committee_workflow_authorities_table.php`
- `2026_10_12_180213_create_committee_workflow_authority_events_table.php`

Historical pending committee requests are backfilled to `submitted`. No historical approver or reviewer authority is invented.

## Application Changes

- Added `CommitteeWorkflowAuthority` and `CommitteeWorkflowAuthorityEvent` models.
- Added Adviser-only authority configuration and audit logging.
- Added reviewer claiming, review handoff, approver selection, final decisions, clarification reopening, cancellation, reassignment, and emergency override actions.
- Added assignment and position snapshots for routed approvals.
- Added explicit workflow routes and authorization checks.
- Updated committee submission cards and stage labels.
- Added Phase 3B UAT fixtures for CADS review and approval authority.

## Verification

- Focused Phase 3B PHPUnit suite: 9 passed.
- Existing `CommitteeRequestsTest`: 19 passed.
- Full PHPUnit suite: 271 passed, 2 skipped.
- Laravel Pint: passed.
- `git diff --check`: passed.
- Vite production build: passed.
- Isolated UAT browser suite: passed across member, executive, Adviser, unassigned, multi-committee, and CADS approval scenarios.

The Vite build still reports the existing optional `fontaine` warning; it does not fail the build.

## Browser Harness Notes

The following pre-existing browser scripts are not valid Phase 3B completion gates without fixture or expectation maintenance:

- `tests/browser/responsive-layout.mjs` expects the optional `#committees` directory section even though `landing.show_directory` is currently disabled.
- `tests/browser/navigation-behavior.mjs` expects legacy sidebar seal dimensions, overflow styles, and a request-action control that are not present in the current rendered shell.

These failures were not used to justify changes outside the Phase 3B scope.

## Operational Notes

- New migrations were verified through the isolated test/UAT database harness; they were not applied to the normal development or production database.
- No destructive database command was run against the normal application database.
- No benchmark or production-capacity claim is made by this implementation.
