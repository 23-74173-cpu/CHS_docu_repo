# OpenCode Execution Prompt — UIM Phase 0–1: All-Ten-Committee Activation (Mock Data)

## Role and mandate
Act as senior Laravel engineer, security engineer, independent QA, and product implementation lead for CHS SC · UIM. This is a **real implementation task**, not a planning-only audit. The client has approved use of **synthetic/mock users, rosters, titles, and authorities** for the seven committees that currently have provisional directory entries. All ten committees share the **same request/review/approval workflow**. Do not invent or represent any mock identity as an actual student, officer, or council decision.

Read `README.md`, `AGENTS.md`, `docs/ARCHITECTURE.md`, the current `qa-audit/dms-readiness/EXECUTIVE_SUMMARY.md`, `IMPLEMENTATION_ROADMAP.md`, and relevant capability, security, and architecture reports. If paths vary, locate them first. Respect repository conventions.

## Non-negotiable controls
- **Never touch real or production data**: before ANY migrations, seeds, destructive commands, browser automation, or tests, prove `APP_ENV=testing` and `DB_DATABASE=chs_uim_test`, and prove the database user cannot write to the real schema. Abort destructive actions if guard cannot be proved. Do not print secrets, read real users, or change real `.env`.
- Do not commit, push, deploy, connect live OAuth, send real email, or call external integrations.
- Preserve existing CFIM, CHEAR, CADS stable keys, members, documents, request histories, workflows, and access controls. Existing provisional `directory-01..07` are NOT trusted as permanent operational IDs. Do not silently repurpose them; add a deliberate mapping layer/configuration and migration plan.
- Default to additive, reversible schema/config changes. No `migrate:fresh` on any non-test database.
- Use **one mock account per person** with active committee assignment(s), never a shared committee login. Mock addresses use `example.test`, recognizable names such as `Demo Committee 04 Reviewer`, and nonproduction fixtures with an explicit `is_demo`/fixture provenance marker where compatible. No hardcoded test password in production source or output.
- Keep all mock identities isolated in testing-only seeders/fixtures; public site must not publish them as authentic officers. Implement platform capability in real code, but do not deploy or activate unverified rosters in production.
- Preserve adviser vs executive privileges, committee membership and active assignment, separation of uploader/reviewer/approver, direct-route checks, scoped data access, and audit trail.

## Deliverables and work plan

### A. Discover the current shape
Map exact current operational keys, provisional directory records, committee configuration, `StoreCommitteeRequest` validation, `CommitteeWorkflowAuthorities`, request forms, member assignment UI, policies, seeders, and tests. Document hard-coded three-committee assumptions with file:line references.

### B. Design reusable configuration with safe placeholder mapping
Implement a canonical *operational* committee registry or equivalent that supports ten configured slots and separates stable IDs from presentation labels. Keep the three known keys unchanged. For the seven provisional slots, use explicitly labeled **DEMO / UNVERIFIED** operational mappings that are safe, deterministic, and replaceable through controlled future reconciliation; do not claim that their true names, identities, or keys have been validated. Public directory content stays clearly provisional. Ensure unknown, disabled, unconfigured, and stale keys fail closed.

### C. Make all ten workflows operable in the isolated test environment
Generalize committee request types/forms, committee-context selection, membership assignment, Project Head reviewer and Facilitating Officer approver selection/eligibility, activity history, and notifications so they operate identically for the seven demo committees and the three existing real-key committees. Add a guarded demo-seeder that creates mock individual members, reviewer and approver per committee (different people), including a multi-committee user and unassigned user. Make seeding deterministic and idempotent. Provide an admin readiness indicator covering active status, roster, reviewer, approver, and whether submission is enabled. No submissions without configured eligible authorities.

### D. End-to-end and adversarial verification
Create parameterized backend tests for all ten scope keys and browser workflows on representative roles and all ten committees: member submit → Project Head review → Facilitating Officer decision → creator sees outcome. Include cross-committee direct HTTP and object-ID probes, revoked/expired assignments, multi-committee switching, unknown/disabled keys, creator cannot approve their own request, separation of duties, reviewer/approver changes mid-flow, CSRF, and absence of private records from UI, list counts, search, attachment download, and notifications. Exercise member/admin mobile and desktop at 320, 390, 768, 1440 px; check keyboard navigation, forms, modals, responsive overflow, and console errors. Use Playwright + PHP tests and ensure current test suites still pass.

### E. Document, gate, hand off
Create `qa-audit/implementation/phase-01/` with `CHANGES.md`, `COMMITTEE_KEY_MAPPING.md`, `DEMO_FIXTURES.md`, `RBAC_MATRIX.md`, `TEST_RESULTS.md`, `KNOWN_LIMITATIONS.md`, and `CLIENT_ACCEPTANCE.md`. Record exact test commands, counts, failures, skipped cases, environment safeguards, and what has/has not been verified. Provide a clear production activation checklist: validated official names and roster + designated eligible authorities are **still required**, regardless of synthetic UAT success.

## Stop conditions and acceptance criteria
Do not call rollout complete merely because ten demo fixtures work. Final distinction must be **"platform supports ten committees in guarded demo/UAT"** versus **"real council rollout approved"**. Keep no mock account live. If actual implementation is blocked, complete safe portions and report concrete blockers; don't fake passes or alter tests to force green.

## Execution
Start now. Read, inspect, implement, test, fix within scope, and produce the documented evidence. Don't stop at a plan. Do not commit, push, or deploy.
