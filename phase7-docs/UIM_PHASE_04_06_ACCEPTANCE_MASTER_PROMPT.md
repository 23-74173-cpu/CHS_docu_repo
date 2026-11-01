# CHS SC · UIM — Master Phases 4–6 Final Verification and Acceptance

## Role

Act as a senior Laravel engineer, database integrity auditor, security engineer, QA automation engineer, and technical documentation specialist.

**Project:** CHS SC · Unified Internal Mechanism (UIM)  
**Repository:** `repository root`  
**Objective:** Complete formal verification and acceptance of Master Phases 4, 5, and 6.

The recent UI/UX redesign has already undergone verification. Preserve that work and focus exclusively on the remaining Phase 4–6 acceptance requirements.

Work autonomously and sequentially wherever safe. Do not bypass environmental safeguards or claim successful verification without executable evidence.

---

## 1. Review the Existing Implementation

Before making changes, inspect:

- `qa-audit/PROJECT_PHASE_STATUS.md`
- `docs/UIM_PHASE_04_06_GOVERNANCE_PRODUCTIVITY.md`
- `docs/UIM_PHASE_02_03_SECURE_FOLDER_DMS.md`
- `UIM_DOCUMENTS_WORKSPACE_PHASE2_HANDOFF.md`
- `UIM_DOCUMENTS_WORKSPACE_PHASE2_QA_REPORT.md`
- Relevant migrations, models, services, policies, controllers, routes, tests, and previous acceptance reports.
- Current Git status, HEAD, and uncommitted changes.

Locate any newer UI/UX verification evidence and preserve its accepted scope.

Establish the exact existing functionality, implementation contracts, missing acceptance evidence, and dependencies for each phase.

**Do not rebuild features that already exist or expand the approved scope.**

## 2. Establish a Safe QA Environment

Before executing database-dependent tests:

1. Inspect the existing MySQL instances, Docker containers, database configurations, test runners, and environment guards.
2. Identify an **explicitly authorized disposable Phase 4–6 test database**.
3. Verify the server identity, schema name, username, permissions, port, and database ownership.
4. Confirm that Laravel `RefreshDatabase`, `DatabaseMigrations`, database transactions, subprocess tests, and migrations cannot affect other schemas.
5. Record baseline schema/table identity and migration state.
6. Run fail-closed environment preflight checks before any test.
7. Keep credentials outside the repository and exclude secrets from logs.

### Protected resources

Never reset, migrate, reseed, truncate, delete, or repurpose:

- `chs_uim`
- `chs_uim_test`
- Retained Phase 1 acceptance fixtures
- Documents Workspace Phase 2 browser fixture schema
- Documents Workspace Phase 2 PHPUnit schema
- Any other unidentified or non-disposable database

Existing disposable test infrastructure does not automatically grant permission to reuse it for Phase 4–6.

If no authorized Phase 4–6 schema exists, perform non-destructive source inspection, document the exact provisioning requirements, and stop before database writes.

Do not create a schema, change grants, rotate passwords, or alter Docker volumes without explicit authorization.

---

# PHASE 4 — Immutable Document Versioning, Retention and Archiving

## 3. Audit and Verify Version Management

Inspect the complete document version lifecycle.

### Functional verification

Verify:

- Uploading documents creates correct version records.
- Updating a document creates a new version without altering previous versions.
- Original file contents remain retrievable.
- Every version retains its correct document association.
- File hashes match the stored binary.
- Version metadata remains accurate.
- Version history is correctly ordered.
- Approval and reapproval rules remain intact.
- Previous versions cannot bypass current authorization.
- Invalid or missing versions fail safely.

### Security and authorization

Verify:

- Committee-scoped version access.
- Correct document ownership boundaries.
- Executive and adviser permissions.
- Unauthorized cross-committee access denial.
- Direct-ID and historical-version access restrictions.
- Share/grant authorization.
- Revoked and expired grant behavior.
- Existing share and guest grant version pinning.

Do not infer permission from visible UI elements alone. Validate server-side enforcement.

## 4. Verify Archiving and Retention

Inspect and test:

- Document archive behavior.
- Archive state persistence.
- Document restoration.
- Restoration of correct version references.
- Retention of original stored binaries.
- Share/grant behavior after archive and restore.
- Audit trail and status history.
- Idempotency and duplicate archive/restore requests.
- Invalid or unauthorized archive/restore attempts.
- Transaction rollback when an operation fails.

Review whether permanent deletion, retention duration, and purge rules are implemented or awaiting council approval.

**Do not introduce permanent deletion or invent a retention policy.**

## 5. Verify Database Migrations and Integrity

Identify all Phase 4 migrations and reconcile:

- Document rows and their version associations.
- Version history counts.
- Historical version backfills.
- Storage paths and hashes.
- Shares and guest grants pinned to versions.
- Archive status fields.
- Relevant audit and status-history rows.
- Foreign-key and unique constraints.
- Nullability and migration compatibility.

Test migration behavior only in the authorized disposable database.

If a migration fails, investigate the root cause before making changes. Never use destructive retries against retained data.

### Required tests

Run:

`tests/Feature/PhaseFourVersioningTest.php`

Run additional directly related existing tests as needed.

Record exact test counts, assertions, failures, skips, and error output.

---

# PHASE 5 — Permission-Aware Unified Search and My Tasks

## 6. Audit Unified Search

Inspect the existing `UnifiedSearch` implementation and related controllers, routes, policies, and views.

Verify:

- Search results are restricted to authorized records.
- Active committee context is respected.
- Search cannot disclose foreign-committee documents.
- Shared documents appear only with valid permissions.
- Revoked or expired grants are excluded appropriately.
- Unauthorized names, metadata, record counts, and identifiers are not leaked.
- Search handles empty results and invalid queries correctly.
- Search filters and pagination remain consistent.
- Search state is preserved through navigation where intended.
- Query performance avoids unnecessary repeated database requests.

Use representative synthetic users with distinct committee assignments and authorities.

Test authorization on the server, not only through UI visibility.

## 7. Audit My Tasks

Verify that the Action Center correctly represents the user's actionable work.

Check:

- Pending review tasks.
- Pending approval tasks.
- Assigned versus unassigned members.
- Committee-specific visibility.
- Facilitating officer and project-head responsibilities.
- Executive/adviser oversight rules.
- Task status transitions.
- Completed, cancelled, rejected, or otherwise ineligible tasks.
- Task counts versus actual query results.
- Direct navigation to task resources.
- Unauthorized direct-link access denial.

Preserve existing workflow semantics.

Do not change eligibility, approval routing, or authorization merely to make a test pass.

## 8. Browser and Responsive Verification

Where safely authorized, test member and admin interfaces.

Verify:

- Search input and result updates.
- Correct result scope.
- Search/filter reset behavior.
- My Tasks counts and navigation.
- Empty states.
- Loading states.
- Keyboard operation.
- Mobile responsiveness.
- Console errors and failed requests.

Test relevant viewport widths:

320px, 390px, 768px, 1024px, and 1440px.

Preserve the verified navbar redesign, information popovers, and Documents Workspace interface.

Do not reintroduce bulky filter cards or duplicate contextual toolbars.

### Required tests

Run:

`tests/Feature/PhaseFiveSearchTasksTest.php`

Run other directly relevant tests where necessary.

Record exact outcomes.

---

# PHASE 6 — Governance, Reporting and CSV Export

## 9. Audit Existing Governance Features

Inspect the Phase 6 implementation and distinguish:

- Features already implemented.
- Features implemented but not verified.
- Features explicitly deferred.
- Features requiring council approval.
- Features absent from the approved scope.

Do not automatically implement optional enhancements.

Templates, saved filters, ownership transfer, bulk operations, and other governance enhancements must remain pending unless supported by an approved requirement.

## 10. Verify CSV Export

Inspect and test:

- Role authorization.
- Committee-scoped data access.
- Filtered export results.
- Search-filter consistency.
- Correct CSV column headings.
- Correct values and record counts.
- Filename and content headers.
- Character encoding.
- Special-character escaping.
- Spreadsheet formula-injection protection.
- Empty-result exports.
- Invalid filter handling.
- Rate limiting.
- Export audit events.
- Unauthorized export denial.
- Sensitive data exposure.

Verify that a user cannot export records they are not permitted to view.

Ensure CSV injection defenses do not corrupt legitimate data unnecessarily.

### Required tests

Run:

`tests/Feature/PhaseSixExportTest.php`

Record exact test results and verify audit records using the authorized disposable environment.

---

# CROSS-PHASE REGRESSION AND REMEDIATION

## 11. Verify Integration with Existing Workflows

Check that Phases 4–6 remain compatible with:

- Committee-scoped authentication and RBAC.
- Document creation and upload.
- Folder organization and permissions.
- Council Shared access rules.
- Document request and approval workflows.
- Document sharing.
- Guest request and delivery workflows.
- Notifications.
- Document search and retrieval.
- Archived-document access restrictions.
- Existing member/admin navigation.

Use existing regression tests to verify affected behavior.

Do not conduct destructive browser actions against retained synthetic fixtures.

## 12. Investigate and Correct Confirmed Defects

For every failing test:

1. Capture the failure and reproduction conditions.
2. Determine whether it is an application defect, outdated test assertion, fixture issue, or environment problem.
3. Trace the root cause.
4. Make the smallest justified correction.
5. Preserve authorization, data integrity, and existing business rules.
6. Add or update regression coverage.
7. Rerun the failing test and affected related tests.
8. Record the before/after evidence.

Never delete tests, weaken authorization checks, or fabricate fixtures simply to obtain a passing result.

If a defect requires changing council policy or product scope, document it as a decision blocker rather than implementing an assumption.

## 13. Validate the Completed UI/UX Baseline

Ensure Phase 4–6 corrections do not regress the completed visual changes.

Preserve:

- Minimal single-row contextual navbar.
- Rounded search fields.
- Unified Sort/Filter Options dropdowns.
- Automatic filtering behavior where implemented.
- Compact page title cards.
- Icon-only information popovers.
- Responsive mobile navigation.
- Documents Workspace explorer interactions.

Run relevant non-destructive frontend tests.

Do not redesign the interface again as part of Phase 4–6 acceptance.

---

# FORMAL ACCEPTANCE AND DOCUMENTATION

## 14. Produce the Required Phase 4–6 Evidence Package

Create or complete:

`qa-audit/implementation/phase-04-06/`

Read `docs/UIM_PHASE_04_06_GOVERNANCE_PRODUCTIVITY.md` and use its exact required report structure and filenames.

Include the following evidence across the required reports:

- Implementation inventory and changes.
- Phase 4 version integrity and migration reconciliation.
- Phase 5 scoped search and task correctness.
- Phase 6 CSV export correctness and security.
- Role/permission and negative-test matrix.
- Exact PHPUnit and browser test results.
- Environment isolation proof.
- Defects, remediation, and remaining limitations.
- Council decisions and unresolved requirements.
- Client acceptance summary.

Preserve logs and screenshots only where appropriate and exclude all real credentials, private documents, and secrets.

## 15. Assign Individual Phase Verdicts

Use this acceptance classification:

| Verdict | Definition |
|---|---|
| PASS | Required implementation and verification evidence are complete for the stated scope |
| PARTIAL | Functionality exists but some requirements or evidence remain incomplete |
| FAIL | Confirmed defects prevent acceptance |
| BLOCKED | Required environment access, authorization, or council decisions prevent completion |

Report independently:

- Phase 4 verdict.
- Phase 5 verdict.
- Phase 6 verdict.
- Overall Phase 4–6 acceptance verdict.

Do not declare formal client acceptance without the required approval.

Distinguish technical verification from council/client sign-off.

## 16. Update Master Project Status

Update:

`qa-audit/PROJECT_PHASE_STATUS.md`

Include:

- Verified Phase 4–6 statuses.
- Actual test results.
- Defects corrected.
- Remaining blockers.
- Evidence paths.
- Outstanding council approvals.
- Whether Phase 7 prerequisites are met.

Do not mark Phase 7 as started.

---

# EXECUTION SAFEGUARDS

Strict restrictions:

- No protected-database changes.
- No unauthorized schema creation or fixture restoration.
- No resets, migrations, or reseeding against retained schemas.
- No credential exposure.
- No unrelated UI redesign.
- No new optional feature development.
- No commits.
- No pushes.
- No deployments.
- No Phase 7, 8, or 9 implementation.

Preserve the existing worktree, including all verified UI/UX changes.

Do not assume every existing schema named `test_*` is disposable.

Run database-dependent verification only after a successful identity and authorization preflight.

If a safe execution environment cannot be established, complete the source-grounded audit, document the blocker, and stop before writes.

---

# REQUIRED FINAL RESPONSE

Provide a comprehensive but readable summary containing:

1. **Phase 4:** PASS / PARTIAL / FAIL / BLOCKED — evidence and remaining issues.
2. **Phase 5:** PASS / PARTIAL / FAIL / BLOCKED — evidence and remaining issues.
3. **Phase 6:** PASS / PARTIAL / FAIL / BLOCKED — evidence and remaining issues.
4. Exact tests executed, assertions, failures and skips.
5. Database isolation verification.
6. Confirmed fixes and changed files.
7. Documentation and evidence created.
8. Outstanding council decisions.
9. Overall Phase 4–6 verdict.
10. Clear recommendation on whether Phase 7 can formally begin.

**Final success criterion:** Master Phases 4–6 have independently verifiable functional, security, migration, and regression evidence; confirmed defects are corrected; formal documentation is complete; and the roadmap accurately reflects acceptance readiness.

Proceed sequentially, prioritize correctness and safety, and do not overstate results.
