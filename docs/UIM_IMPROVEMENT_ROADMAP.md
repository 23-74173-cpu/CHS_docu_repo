# CHS SC · UIM Improvement Roadmap

## Status

| Phase | Status | Scope |
|---|---|---|
| Phase 1 — Security and Reliability | Complete | Session rotation, request visibility, self-approval protection, decision locking, canonical assignment targeting |
| Phase 2 — Committee Request Workflow | Complete | Assignment, deadlines, overdue filtering, activity timeline, comments, clarifications, completion tracking, notifications |
| Phase 3 — Dashboards and Analytics | In progress | Member/admin dashboard attention queues, operational workload metrics, and secured filtered analytics are implemented; authenticated browser verification remains pending |
| Phase 3A — Leadership Authorization | In progress | Explicit Adviser, Executive, and legacy-admin scopes; executive request visibility; administrator scope management; and isolated UAT fixtures are implemented; authenticated browser verification remains pending |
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
- Phase 3 implementation and focused authorization/metric coverage are complete; authenticated browser checks for dashboards remain pending and must be run against port 8001 after seeding the isolated UAT database.
- Leadership authorization currently preserves legacy admin access, gives Advisers full sensitive administration access, and limits Executives to assigned request records, uploader-owned documents, active direct document grants, and aggregate workload metrics. The administrative-scope and direct-recipient migrations are applied in isolated UAT only.
- UAT readiness is not complete until all ten fictional accounts pass real browser login, role-boundary, workflow, session, and responsive checks. See `docs/UAT_ENVIRONMENT_GUIDE.md` for safe setup and current limitations.
