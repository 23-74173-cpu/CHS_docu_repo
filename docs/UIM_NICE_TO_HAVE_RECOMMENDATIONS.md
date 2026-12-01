# CHS SC · UIM — Nice-to-Have Improvements Review

> **Scope:** read-only review of the current application for optional improvements. No code, test, schema, configuration, or UI changes are proposed here. The P1/P2 remediation is treated as complete; this is not a defect/remediation audit.
>
> **Review basis:** current routes, controllers, services, models, policies, Blade templates, JavaScript, tests, and the repository's agent, workflow, accessibility, operations, and deployment documentation. Recommendations below are tied to behavior that exists today. Production runtime, user-research findings, and actual council usage volumes were not independently verified.

## Executive Summary

The application already supports its core public CMS, member and administrator portals, committee workflows, document approval/sharing, guest request delivery and receipt, scoped notifications, audit history, analytics, and responsive/accessibility conventions. It also has meaningful route-level and policy-level authorization, search/filter/sort controls on major lists, workflow states, confirmation dialogs, and empty states.

Accordingly, the strongest future improvements are mostly about **reducing repeated admin effort and making existing information easier to act on**: persistent operational queues, richer exports, clearer longitudinal workflow history, better CMS publishing confidence, and more complete notification preferences/delivery only if the council's communications model supports it. Avoid broad new modules until real usage demonstrates a need.

## Must Fix

**No new Must Fix item is asserted in this optional-improvements review.** The current review did not establish a specific defect or serious risk that is appropriate to present as a newly discovered mandatory remediation. Deployment prerequisites and items marked NOT VERIFIED in operations documentation are not silently relabeled as nice-to-haves; they need their own deployment-readiness verification before a real launch.

## Recommended Nice-to-Have

| ID | Recommendation | Current Behavior | Proposed Improvement | Who Benefits | Benefit | Effort | Priority |
|---|---|---|---|---|---|---|---|
| RN-01 | Add first-class saved operational views | Document, request, member, and committee request lists support combinations of search, filters, sorting, and query-string pagination. Admins often need recurring views such as overdue, unassigned, pending approval, or a particular committee. | Add a small set of named, role-appropriate preset views (not a general-purpose query builder) for common operational queues. Each preset should link to the existing filtered list and remain subject to the same policies. | Admins, reviewers, approvers | High | Medium | Recommended Soon |
| RN-02 | Make queue rows directly actionable | Dashboards link to list pages and show short queues; request/document cards expose details and action modals. Some dashboard items link to the general list rather than the exact item. | Add contextual links from dashboard and notification entries to the authorized item/detail view, preserving scope and a useful return-to-queue path. Where safe, make the next permitted action discoverable without adding a new workflow. | Members, reviewers, administrators | High | Medium | Recommended Soon |
| RN-03 | Provide CSV exports for existing reports and filtered queues | Admin analytics presents filtered totals, monthly trends, committee workload, guest counts, and document-request outcomes. Main operational lists are searchable, filterable, sortable, and paginated, but no report/export controller or route was found. | Add explicit CSV export for selected analytics and filtered operational lists, reusing the validated date/committee/filter scope. Exclude private guest requester identity from executive/aggregate exports and apply authorization to every export. | Administrators, committee secretariats | High | Medium | Recommended Soon |
| RN-04 | Add dashboard prioritization by workflow stage and age | Admin/member dashboards show pending, overdue, assigned, awaiting completion, and recent activity. Committee workflows distinguish submitted, review, and approval stages; guest queues have review/approval statuses. | Surface a compact “oldest / waiting longest” or age-band summary and make each number a link to its corresponding queue. Keep existing official overdue rules distinct from age-based indicators. | Reviewers, approvers, administrators | High | Medium | Recommended Soon |
| RN-05 | Add a consolidated, human-readable request timeline | Committee requests and documents record activities; document detail includes status history/activity. Guest requests record activities and delivery attempts. Existing detail views expose parts of this history within separate domain interfaces. | Present a consistent chronological timeline for an individual request, with actor, timestamp, stage/status change, comment/decision, and relevant delivery/receipt event. Preserve each workflow's existing privacy boundary and avoid merging unrelated request types into one ambiguous history. | Members, committee officers, administrators | Medium | Medium | Recommended Soon |
| RN-06 | Improve recurring CMS publishing confidence | CMS edits public site content as drafts, offers preview, and requires explicit publish. Dashboard lists draft/published/changed section status; content editing spans multiple tabs and image slots. | Add a pre-publish checklist/diff summary identifying which public sections and images differ, plus a clear “last published by/when” overview. Keep the existing explicit publish confirmation and published-only public contract. | CMS editors, advisers | High | Medium | Recommended Soon |
| RN-07 | Make empty states role- and task-specific across the workflows | Several screens already have helpful empty states and reset actions. Some list empties use generic copy (for example, “No guest requests match these filters” even when no filter is active), while other screens explain the next step. | Standardize no-results vs genuinely-empty messages and offer only the next permitted action (clear filters, create request, configure an authority, or contact an administrator). | Members, officers, admins | Medium | Small | Recommended Soon |
| RN-08 | Add a requester's self-service status/receipt reference for internal requests | Internal document and committee requests are authenticated and notify involved users; guest delivery has explicit signed receipt confirmation and tracking identifiers. Internal requesters currently follow the portal and notifications for updates. | Improve the existing authenticated detail view with a clear reference, current stage, next expected action, and receipt/completion state. Do not introduce public bearer links or guest access to internal data. | Members, request creators | Medium | Small | Recommended Soon |
| RN-09 | Consider notification preferences only if council policy requires them | In-app notifications remain database-only. A separate member-email integration now uses existing authorized recipients and generic content, is disabled by default, and has no preference UI. Hostinger delivery is not yet validated. | Preferences are not a launch prerequisite for the approved disabled-by-default integration. Revisit opt-in/category controls only if the council requires them before enabling email; first complete Hostinger SMTP/queue acceptance and obtain activation approval. | Members, committee officers, admins | Medium | Medium | Future Enhancement |
| RN-10 | Add lightweight help for first-time users at existing workflow boundaries | The UI includes explanatory request workflow text, labels, hints, and a request form; there is no dedicated onboarding/help center in the inspected routes. | Add short, contextual “what happens next” guidance for document upload/approval, access requests, committee submission, and guest receipt. Link to existing workflow documentation for officers; avoid a new tutorial system. | New members, reviewers, approvers | Medium | Small | Recommended Soon |
| RN-11 | Add a compact account/assignment change history view for sensitive administrators | Membership and committee assignments are manageable in the admin portal; policy/RBAC tests and assignment-related domain records exist. A user-facing historical audit view for member account changes was not identified in the reviewed member admin page. | Let authorized sensitive administrators inspect a concise history of account creation, assignment activation/deactivation, role/scope changes, and session revocation, using existing/audited events where available. Do not claim complete history until the relevant events are actually persisted. | Advisers, authorized administrators | Medium | Medium | Future Enhancement |
| RN-12 | Make long-lived operational context easier to preserve across council terms | Public CMS has draft/published content; assignments and workflow-authority records have active/inactive or event semantics. Academic-year management is explicitly deferred pending a council-term and historical-content policy. | First agree a council-term and retention policy; later provide read-only prior-term views for content and operations, and a controlled handover/archive workflow. Avoid implementing annual resets or historical schema until policy is agreed. | Advisers, incoming/outgoing officers | Medium | Large | Future Enhancement |

## Optional / Future

| ID | Recommendation | Current Behavior | Proposed Improvement | Who Benefits | Benefit | Effort | Priority |
|---|---|---|---|---|---|---|---|
| OF-01 | Saved personal filters | Lists accept URL query parameters and preserve them through pagination; no saved-filter feature was found. | Allow users to bookmark or save a few personal list views only if repeated usage justifies the extra UI/state. | Frequent list users | Low | Medium | Optional |
| OF-02 | Bulk operations for routine administration | Member and document administration is primarily performed per record, with paginated lists and individual actions. Workflow state changes and sensitive actions are deliberately policy-checked and audited. | Consider carefully scoped bulk actions for low-risk tasks (for example, member assignment updates) only after role checks, per-row validation, confirmation, and audit behavior are designed. Do not bulk-approve documents or requests by default. | Administrators | Medium | Large | Future Enhancement |
| OF-03 | Rich charts and scheduled report delivery | Analytics includes tables, stat cards, and CSS metric bars; no scheduled report subscription/export was found. | Add scheduled summaries or richer visualizations only if council decisions require recurring reporting not met by current analytics and exports. | Advisers, committee leads | Low | Medium | Optional |
| OF-04 | Search across document contents | Document search currently targets title, description, and original filename; file types include common office formats, PDFs, images, text, and ZIP. No indexing/extraction pipeline was found. | Consider OCR/full-text indexing only if metadata search is proven insufficient and privacy, retention, and file-processing cost are resolved. | Members, administrators | Medium | Large | Future Enhancement |
| OF-05 | Formal self-service account recovery | Sign-in is one shared portal with Google sign-in and administrator-managed member accounts. The inspected routes contain no password reset or two-factor flow. | Decide account lifecycle, identity verification, and support ownership first. If justified, add a controlled recovery path or institutional identity provider policy; do not bolt on a second auth mechanism without that decision. | Members, support administrators | Medium | Large | Future Enhancement |
| OF-06 | Broader operational telemetry dashboard | The repository includes deployment/operations guidance, scheduled expiry commands, queues, and load-test assets. Runtime production monitoring and staging delivery are explicitly not verified by repository code alone. | Add deployment-specific queue depth, failed-job, mail delivery, storage capacity, and error-rate panels only after the production platform and telemetry owner are selected. | System operators, advisers | Medium | Medium | Future Enhancement |
| OF-07 | Fine-grained retention and archival tools | Document/activity/history records support auditability; guest fulfillment records preserve history and are not automatically deleted on receipt-capability expiry. No general-purpose retention UI was identified. | Define retention and legal/institutional requirements before adding archival or purge controls. Then automate only approved, auditable lifecycle actions. | Advisers, data stewards | Medium | Large | Future Enhancement |
| OF-08 | More automated support for multi-committee members | Member context selection and assignment-aware scopes exist; dashboard and document access are tied to an active committee context. | If multi-committee membership becomes common, make context switching more visible and provide a scoped cross-committee “my work” landing view without weakening the current committee boundaries. | Multi-committee members | Medium | Medium | Future Enhancement |

## Priority Notes

- “Recommended Soon” means a meaningful improvement to an already-used workflow, not a launch blocker.
- “Future Enhancement” means defer until policy, volume, or operational evidence supports it.
- “Optional” means low urgency or dependent on demonstrated user demand.
- Effort estimates are relative to this codebase and assume focused scope; they are not delivery estimates.
- No recommendation authorizes bypassing policies, committee scope, approval transitions, private storage, guest identity isolation, consent, or audit records.

## Best 10 Improvements

Ranked for the current system's workflow and likely council needs, not as a commitment or launch gate.

1. **RN-01 — Saved operational views.** Useful because staff repeatedly need focused overdue, unassigned, and stage-specific queues. Benefits administrators, reviewers, and approvers. **Moderate** effort. Recommend **after launch**, once common views are confirmed.
2. **RN-02 — Direct links to the exact actionable item.** Reduces clicks from dashboards and notification entries to the correct scoped record. Benefits members and officers. **Moderate** effort. Recommend **before launch if the current links are not sufficiently item-specific; otherwise after launch**.
3. **RN-03 — CSV exports.** Makes existing analytics and filtered queues usable in council reporting without manual copying. Benefits administrators and secretariats. **Moderate** effort. Recommend **after launch**, with privacy/scope tests and required export formats agreed first.
4. **RN-04 — Age/stage prioritization.** Helps identify work that is waiting even when it is not technically overdue. Benefits workflow officers and administrators. **Moderate** effort. Recommend **after launch**, with labels clearly distinguished from due-date policy.
5. **RN-06 — CMS pre-publish diff/checklist.** Lowers the chance of publishing an unintended multi-section change and makes the existing draft/preview/publish flow easier to review. Benefits CMS editors and advisers. **Moderate** effort. Recommend **before launch if content will be maintained by multiple editors; otherwise after launch**.
6. **RN-07 — Consistent empty-state guidance.** Helps users recover from filters and understand what action is possible. Benefits all portal users. **Easy** effort. Recommend **before launch** if included in launch polish; otherwise early after launch.
7. **RN-10 — Contextual workflow help.** Makes current multi-stage workflows easier for new members and officers to understand without adding a training subsystem. Benefits new members, reviewers, and approvers. **Easy** effort. Recommend **before launch** for first-time user clarity.
8. **RN-05 — Unified per-record timeline.** Reduces effort in reconstructing a request's path from separately rendered activity details. Benefits members, officers, and administrators. **Moderate** effort. Recommend **after launch**, validating each workflow's privacy rules.
9. **RN-08 — Clear internal requester status/receipt.** Reassures request creators and makes next steps visible while retaining authentication. Benefits members. **Easy** effort. Recommend **before launch if current detail pages do not already answer these questions; otherwise after launch**.
10. **RN-09 — Notification preferences and optional delivery.** Could improve timely action, but email is intentionally not enabled without consent and verified delivery. Benefits members and officers. **Moderate** effort. Recommend **only after launch and policy/transport verification**.

### Quick Wins

- **RN-07:** distinguish “no records” from “no matches” and provide the correct clear-filter or next action.
- **RN-10:** concise “what happens next” text beside existing submission and approval actions.
- **RN-08:** add clear reference/stage/next-action language to authenticated internal request details, if not already apparent there.
- Review dashboard and notification links as part of launch walkthroughs; where a direct record URL already exists, use it rather than adding new interaction patterns.

### Avoid For Now

- A broad custom workflow builder, generic role/permission editor, or cross-domain universal queue. The application has carefully scoped workflow and authorization rules; a generalized framework would add complexity without demonstrated need.
- Automated approval/auto-fulfillment, bulk approval, or rules that turn request submission into document delivery. Existing approval, acknowledgement, and receipt boundaries are deliberate.
- Emailing every internal notification by default. Current operations documentation requires verified mail delivery, opt-in preference/consent, payload review, and worker verification first.
- Full-text/OCR indexing, AI summaries, or document classification before usage demonstrates metadata search is insufficient and privacy/retention/cost are resolved.
- A large analytics/charting project before CSV/export needs and concrete council decisions are understood.
- A new onboarding platform or knowledge base when short workflow guidance and existing docs can address the immediate need.

### Future Growth

Consider these only when volume, policy, or operational load makes the need concrete:

- **When request volume grows:** saved queue views, age-based triage, batch-safe low-risk operations, and staff workload distribution.
- **When reporting becomes recurring:** CSV exports first, then scheduled summaries or richer analytics if a named audience needs them.
- **When documents become numerous:** full-text/OCR search, archive/retention controls, storage lifecycle reporting, and scalable object storage as deployment guidance requires.
- **When committee membership or turnover grows:** multi-committee personal work views, account/assignment history, and a formally approved council-term handover/archive model.
- **When notification volume or timeliness becomes an issue:** user-controlled categories, delivery preferences, and monitored email only after consent and production mail verification.
- **When production operations scale:** platform-backed error/queue/storage monitoring and additional capacity only from measured bottlenecks; follow `docs/OPERATIONS.md` and `docs/SCALABILITY_AND_PERFORMANCE_AUDIT.md` rather than preemptively introducing infrastructure.

## Codebase Areas Reviewed

- Routes and access boundaries: `routes/web.php`, `app/Policies/`, `app/Http/Middleware/`.
- Workflows and services: `DocumentWorkflow`, `DocumentRequests`, `CommitteeRequests`, `GuestRequests`, `GuestDeliveries`, `CommitteeWorkflowAuthorities`, `UimContent`, `DashboardMetrics`, `PortalIndicators`.
- Models: users/assignments, documents/shares/status history/activity, document requests, committee requests/activity/authority events, guest requests/delivery/attachments/activity, CMS content, and notifications.
- Main UI: admin/member dashboards and analytics, document lists/detail modals, request lists/details, committee request cards/details, guest queues/oversight, CMS editor/preview, member account management, notification bell, shared shell, and responsive UI components.
- Browser modules: shared UI, sidebar/navigation, notifications, upload, image picker, editor tabs, filters, async filtering, and document/committee row behavior.
- Tests/docs: feature coverage for authorization, workflows, publishing, analytics, guest import/delivery, notifications, UI conventions, and operations; `docs/agents/`, workflow docs, `docs/QA_ACCESSIBILITY.md`, `docs/OPERATIONS.md`, `docs/DEPLOYMENT.md`, and `docs/SCALABILITY_AND_PERFORMANCE_AUDIT.md`.

This document is an optional improvement backlog, not an assertion that any listed feature is missing in every detail. Before implementation, re-check the target screen and tests and confirm the user need with the relevant council role.
