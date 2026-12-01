# CHS SC · UIM Improvement Roadmap

## Additive Phase 8.11 proposal — 29 November 2026

**Subsequent owner-authorized continuation:** the 8.11 local implementation and focused
database acceptance passed using native Laravel Notifications/Mail and the database
queue. Production notifications remain disabled. Hostinger runtime validation and
activation are deployment-dependent; see the
[implementation record](EMAIL_NOTIFICATION_IMPLEMENTATION.md) and
[consolidated plan](EMAIL_NOTIFICATION_ROADMAP.md). The audit-only entry below is
preserved as the original authorization snapshot.

**Phase 8.11 — Email Notification Integration and Validation** is added as a
requested functional workstream; only **8.11.1 requirements/infrastructure audit**
was authorized and documented. [Audit](EMAIL_NOTIFICATION_AUDIT.md),
[event matrix](EMAIL_NOTIFICATION_MATRIX.md), and
[8.11.1–8.11.10 proposed roadmap](EMAIL_NOTIFICATION_ROADMAP.md) define scope,
dependencies, acceptance evidence and individual approval boundaries.
8.11.2–8.11.10 are **NOT STARTED / NOT AUTHORIZED**. New operations require registered
accounts/authentication; source still has legacy guest paths requiring separately
approved retirement. No guest email integration is proposed.

This addition does not restructure/close Phase 8.9/8.10, H0–H7 or prior findings.
H5's named historical acceptance is preserved; H1 remains blocked per the 24 November
capability report, H6/provider/manual/release gates remain open, and production stays
**NO-GO**. The dated roadmap/history below is retained, not re-verified by this audit.

## Current roadmap — 20 November 2026

**Hostinger Premium is final; production remains NO-GO.** The
[consolidated implementation plan](HOSTINGER_IMPLEMENTATION_PLAN.md) is authoritative
for remaining work: H0 source/E2 reconciliation → H1 host permission/capabilities →
H2 MariaDB → H3 cron/cache/session/queue deployment profile → H4 bounded storage/ZIP
and defect closure → H5 target-specific QA/UI acceptance → H6 Hostinger recovery/UAT
→ H7 separately approved release. No implementation or live QA started by this update.

Preserve compatible application security and business workflows; use application-enforced
audit logging when restrictive DB grants are unavailable, with the reduced guarantee
recorded. Remove Oracle/VPS/Appwrite/Docker service provisioning from the production
backlog, not from historical evidence or protected QA controls. E2 recovery is pending
in the other worktree; do not retry the pilot or infer its completion.

## Historical October status (not current remaining-phase priorities)

| Phase | Status | Scope |
|---|---|---|
| Phase 1 — Security and Reliability | Complete | Session rotation, request visibility, self-approval protection, decision locking, canonical assignment targeting |
| Phase 2 — Committee Request Workflow | Complete | Assignment, deadlines, overdue filtering, activity timeline, comments, clarifications, completion tracking, notifications |
| Phase 3 — Dashboards and Analytics | Complete | Member/admin dashboard attention queues, operational workload metrics, and secured filtered analytics are implemented; authenticated browser verification passed 2026-10-12 for all 10 fictional accounts |
| Phase 3A — Leadership Authorization | Complete | Explicit Adviser, Executive, and legacy-admin scopes; executive request visibility; administrator scope management with last-Adviser and session-revocation safeguards; and isolated UAT fixtures are implemented; automated (26 safeguard tests) and authenticated browser verification passed 2026-10-12 |
| Phase 4 — Academic-Year Management | Deferred | Requires a council-term and historical-content policy before schema work |
| Phase 5 — Document Management | Deferred | Versioning and archive semantics need a storage-retention decision |
| Phase 6 — Contextual FABs | Deferred | Reuse Phase 2 UI patterns after operational pages stabilize |
| Phase 7 — Accessibility Refinements | Deferred | Focused pass after the new workflow surfaces are exercised |

## Phase 2 Decisions

- Workflow authority follows the existing destination-committee decision policy: administrators and members assigned to the request's destination committee. Assignment does not grant additional permissions.
- Assignees must be active members of the destination operational committee. Existing legacy `users.committee_key` values remain a fallback only when no assignment rows exist.
- Due dates are optional and use the configured application timezone. No service-level deadline is implied.
- Comments and clarifications reuse `committee_request_activities` with distinct action values and escaped activity metadata instead of introducing a separate messaging subsystem.
- Completion is separate from the existing approved/declined/cancelled decision status. Only approved, incomplete requests can be completed.
- Notifications remain database notifications on the existing `notifications` queue and exclude the actor where applicable.

## Known Limitations

- Phase 2 has focused feature-test coverage and does not include a true multi-process concurrency test.
- The request card is the current request detail surface; no separate detail route was introduced.
- Notification delivery still depends on the application's configured queue worker in production.
- Phase 3 implementation, focused authorization/metric coverage, and authenticated browser checks for dashboards are complete: 2026-10-12 Chromium sessions on port 8001 verified login (~0.3s each), dashboards, and role boundaries for all ten fictional accounts.
- Leadership authorization currently preserves legacy admin access, gives Advisers full sensitive administration access, and limits Executives to assigned request records, uploader-owned documents, active direct document grants, and aggregate workload metrics. The administrative-scope and direct-recipient migrations are applied in isolated UAT only. Safeguards (bootstrap, scope assignment/removal, escalation denial, last-Adviser protection, session revocation, executive denial matrix, CSRF) are covered by `tests/Feature/AdministratorSafeguardsTest.php` (26 tests, all passing).
- UAT readiness: automated suite 250 tests / 248 passed / 2 pre-existing skips / 1,318 assertions, plus full browser, workflow, session, and responsive verification, all passing 2026-10-12. Remaining before sign-off: supervised client UAT, including a content-changing CMS publish walkthrough and real-user acceptance.
