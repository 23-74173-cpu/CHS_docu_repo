# UIM Phase 3B Approval Workflow Design

## 1. Purpose and Scope

This document defines the implementation design for a configurable approval workflow for the three authenticated operational committees:

- CFIM
- CHEAR
- CADS

The workflow is:

```text
Submit -> Review -> Approve
```

Phase 3B is a design deliverable only. It does not implement routes, migrations, models, policies, views, or tests.

### In scope

- Explicit separation between submission, review, and final approval.
- Independently configurable reviewer and approver authority for each operational committee.
- Adviser-only authority configuration.
- Reviewer assignment and reassignment.
- Clarification, decline, cancellation, and completion behavior.
- Self-approval and cross-committee authorization rules.
- Activity history, notifications, and historical-row compatibility.
- Preservation of private document storage and existing document-sharing controls.
- A test plan for the implementation phase.

### Out of scope

- Public intake for the seven directory-only committees.
- New requester identity or affiliation workflows.
- Document versioning, retention policy, or archive semantics.
- A general-purpose workflow engine.
- Changes to the separate `document_requests` approval/release flow.

## 2. Repository Findings

### 2.1 Existing workflow model

Operational submissions use `committee_requests`. The current table stores the committee, kind, submitter, payload, generic status, assignee, decision actor, deadlines, completion data, and secretariat remarks. `committee_request_activities` stores an append-only event-like timeline.

The current status values are:

- `pending`
- `approved`
- `declined`
- `cancelled`

The current service has useful transactional behavior: status changes, assignments, deadlines, comments, clarifications, and completion are written through `CommitteeRequests` and guarded by row locks. That service should remain the workflow boundary.

### 2.2 Current authorization gap

`CommitteeRequestPolicy::decide()` currently permits:

- Adviser and legacy administrators through the global bypass.
- An Executive administrator only when assigned the request.
- Any member of the destination committee, except the submitter.

The policy does not distinguish review authority from final approval authority. A member can therefore make the final decision solely because they belong to the destination committee.

### 2.3 Current assignment semantics

`assigned_to` is an optional reviewer-like assignment. Eligible assignees are active members of the destination committee, with legacy `users.committee_key` fallback when no assignment rows exist. Executive administrators are also available as assignees.

Assignments are mutable while a request is open and are already logged with `from_user_id`, `to_user_id`, and the assignee name. Phase 3B should preserve this behavior but restrict who may review and approve based on explicit workflow authority.

The current `user_committee_assignments` model stores `position` per assignment row, not globally. `users.position` is retained only as a legacy fallback when a user has no assignment rows. Therefore, final approval eligibility must be evaluated against the active assignment for the request's destination committee. The position value must normalize exactly to `Facilitating Officer` for approval eligibility; membership, administrator status, or an unrelated assignment must not substitute for that requirement.

### 2.4 Current identity and scope model

Committee membership is represented by `user_committee_assignments`, with the legacy `users.committee_key` and `users.position` fields retained as a fallback. Positions are free text after preset normalization.

Administrator scope is explicit:

- Adviser: sensitive administration and committee-scope bypass.
- Executive: limited operational visibility and assignment-based access.
- Legacy administrator: current unrestricted transition behavior.

The existing administrator management screen is Adviser-only through `UserPolicy::manageMembers()`.

Account types remain unchanged throughout Phase 3B:

- Member: `role = member`.
- Super Admin / Adviser: `role = admin`, `admin_role = adviser`.
- Executive Admin: `role = admin`, `admin_role = executive`, with President, VP Internal, or VP External position.
- Legacy Admin: `role = admin`, `admin_role = null`.

Phase 3B must not add a top-level role or administrator subtype. Executive Admins do not receive final approval authority automatically, and Legacy Admins do not receive new approval privileges.

### 2.5 Separate document-access flow

`document_requests` is a different domain from `committee_requests`. Its approval service creates expiring `document_shares` in the same transaction and records `DocumentActivity`. Phase 3B must not merge these models or weaken their existing private-storage, restricted-document, scoped-query, or neutral-decline safeguards.

## 3. Design Decisions

### D1. Keep `committee_requests` as the aggregate root

Do not introduce a workflow engine or a second operational submission table. Extend `committee_requests` and its existing activity timeline, and keep `CommitteeRequests` as the only service that performs workflow transitions.

### D2. Separate workflow stage from outcome status

The existing `status` field expresses outcome and historical lifecycle. Add a separate stage field rather than changing the meaning of existing values:

| Stage | Meaning |
|---|---|
| `submitted` | The submission was accepted but has not entered active review. |
| `review` | A reviewer is assessing the submission or clarification is outstanding. |
| `approval` | Review is complete and the request is awaiting final approval. |

`workflow_stage` is nullable and is populated only while `status = pending`. Its allowed values are `submitted`, `review`, and `approval`. After approval, decline, cancellation, or completion, `workflow_stage` is set to null and `status` plus `completed_at` are authoritative. This avoids storing two competing terminal-state machines.

This additive model avoids rewriting historical decision data and prevents `approved` from being overloaded as both a decision and a workflow stage.

### D3. Configure authority by explicit user assignment with assignment-level approval validation

Create a committee workflow authority table with one row per committee, stage, and authorized user. The configuration supports multiple eligible reviewers and multiple eligible approvers without creating new roles or administrator subtypes. Each request still has exactly one reviewer assignment and exactly one approver snapshot; multiple approval votes are not part of Phase 3B.

For `stage = approval`, the configured user must be all of the following at configuration time and action time:

- A Member account, not an administrator account.
- Active on an assignment for the destination committee.
- Holding the normalized position `Facilitating Officer` on that active assignment.

Advisers may designate eligible Facilitating Officers as approvers, but the authority table is not itself an entitlement. A stale, inactive, cross-committee, non-member, or non-Facilitating-Officer row must be rejected by the service and policy checks. Position text is therefore an eligibility input from the existing assignment model, not a standalone permission.

### D4. Snapshot the final approver at approval entry

When a reviewer moves a request into `approval`, they must select exactly one active configured approver whose active destination-committee assignment still holds the Facilitating Officer position. The service stores the user identity, the specific assignment identity, and the position snapshot on the request. Later configuration, assignment, or position changes must not silently change the authority for an already-routed request.

If the selected approver, assignment, or Facilitating Officer position is deactivated or changed after routing, the request becomes an administrative exception requiring reassignment by an Adviser to another currently eligible Facilitating Officer. It must not fall back to an Executive Admin, Legacy Admin, or any committee member.

### D5. Preserve an explicit emergency path

Adviser bypass behavior is currently part of the authorization contract. The implementation should preserve historical access and provide an explicit emergency decision capability for Advisers, but every emergency decision must be recorded as an override with actor, reason, prior stage, and prior authority. Normal requests must still require configured authority.

Legacy administrators retain read and historical compatibility access during the existing transition period, but cannot use the new emergency approval action and cannot receive a compatibility exception that grants new final-approval authority. Existing historical outcomes remain valid; any post-rollout final decision must be made by an eligible Facilitating Officer or an Adviser emergency override. The transition end date remains a client policy decision.

## 4. Proposed Data Model

### 4.1 `committee_requests` additions

Add nullable columns so existing rows remain valid:

| Column | Type | Purpose |
|---|---|---|
| `workflow_stage` | nullable `varchar(20)` | `submitted`, `review`, or `approval` while the request is pending; null for terminal outcomes. |
| `reviewed_by` | nullable foreign key to `users` | User who completed the review handoff. Null for legacy/unreviewed rows. |
| `reviewed_at` | nullable timestamp | Time the request entered approval. |
| `review_note` | nullable text | Reviewer handoff note; never a substitute for the final decision note. |
| `approval_assignee_id` | nullable foreign key to `users` | The single approver snapshot selected from the committee's active approval authorities. |
| `approval_assignment_id` | nullable foreign key to `user_committee_assignments` | The specific destination-committee assignment that made the approver eligible. |
| `approval_position_snapshot` | nullable `varchar(120)` | The normalized position captured at approval routing; expected to be `Facilitating Officer`. |
| `approval_assigned_at` | nullable timestamp | Time the approver snapshot was created. |
| `approval_reassigned_by` | nullable foreign key to `users` | Adviser who reassigned an unavailable approver, if applicable. |
| `approval_reassignment_reason` | nullable text | Required reason for an approval-authority reassignment. |

Existing fields retain their meanings:

- `assigned_to`: active reviewer assignment.
- `decided_by`, `decided_at`, `response_note`: final outcome decision.
- `completed_at`, `resolution_notes`: post-approval completion.

Add indexes for `workflow_stage`, `approval_assignee_id`, and the existing committee/status combinations used by queue filters.

### 4.2 New `committee_workflow_authorities` table

Recommended columns:

| Column | Type | Purpose |
|---|---|---|
| `id` | bigint primary key | Row identity. |
| `committee_key` | varchar(60) | Operational committee key. |
| `stage` | varchar(20) | `review` or `approval`. |
| `user_id` | foreign key to `users` | Explicit authorized account. |
| `active` | boolean | Allows revocation without deleting history. |
| timestamps | timestamps | Configuration history metadata. |

Recommended constraints and indexes:

- Unique active authority identity per `committee_key`, `stage`, and `user_id` at the application boundary; preserve inactive rows for history.
- Foreign key to `users` with `cascadeOnDelete` only if account deletion is permitted; otherwise use `nullOnDelete` and retain an actor snapshot in activity metadata.
- Index `committee_key, stage, active`.
- Validate `committee_key` against operational committees only.
- For `stage = approval`, validate the user as a Member with an active assignment for `committee_key` whose position is `Facilitating Officer`.
- Advisers may create or change authority rows, but cannot create an approval row for an ineligible user.
- Executive Admin and Legacy Admin accounts cannot appear as normal approval authorities.

The table should not include the seven directory-only committee records until those committees receive an approved identity and operational model.

### 4.3 Authority configuration history

The authority table is current configuration, not an audit log. Every add, deactivate, or reactivate operation must write an activity/log record containing:

- Adviser actor.
- Committee and stage.
- User affected.
- Before and after active state.
- Reason, where supplied.

If compliance requires durable configuration history beyond application logs, add a dedicated configuration activity table in a later decision. Do not overload request activity rows with unrelated administrator changes.

### 4.4 Assignment and migration conclusion

No new position column is required on `users` or `user_committee_assignments`: the existing assignment model already stores `position` per committee assignment. The implementation must add only the Phase 3B request and authority data needed to reference and snapshot that assignment safely:

- Add the workflow-stage, review, and approval fields in Section 4.1.
- Add `approval_assignment_id` and `approval_position_snapshot` so a routed approval remains tied to the specific active destination-committee assignment and can detect stale position changes.
- Add the `committee_workflow_authorities` table in Section 4.2.
- Backfill historical pending rows to `submitted` without inventing approver or Facilitating Officer authority.
- Do not convert `users.position` into a new authority source; it remains a legacy fallback only when no assignment rows exist. A legacy fallback user without an assignment cannot satisfy final approval eligibility.
- Add foreign keys/indexes and enforce active-assignment/position validation in the service and policy, not only in the migration or UI.

## 5. State Machine

```text
                  +-------------------+
                  |    submitted      |
                  +---------+---------+
                            |
                            | reviewer starts review
                            v
                  +---------+---------+
                  |      review       |<----------------+
                  +----+---------+----+                 |
                       |         |                      |
       clarification --+         | reviewer completes   |
       requested /             | review                |
       response received       v                      |
                  +------------+------------+          |
                  |        approval        |          |
                  +------+-------------+---+          |
                         |             |              |
                approve  |             | decline      |
                         v             v              |
                  +------+----+   +----+---------+    |
                  | approved  |   | declined    |    |
                  +------+----+   +--------------+    |
                         |                              |
                         | complete                     |
                         v                              |
                  +------+----+                         |
                  | completed |                         |
                  +-----------+                         |

submitted/review/approval -- cancel --> cancelled
approval -- clarification --> review (clear approval snapshot; re-review required)
```

### Transition rules

| Transition | Actor | Preconditions | Effects |
|---|---|---|---|
| Submit -> `submitted` | Authenticated member | Member is assigned to an operational committee; valid form; consent. | Create request and `submitted` activity. |
| `submitted` -> `review` | Configured reviewer or Adviser override | Request is pending; actor is authorized; actor is not the submitter. | Set stage, optionally assign reviewer, record activity, notify participants. |
| `review` -> `review` | Reviewer or submitter response | Clarification or comment required. | Add clarification activity; remain pending; notify the relevant participant. |
| `review` -> `approval` | Configured reviewer or Adviser override | Required review fields complete; exactly one active Facilitating Officer approver is selected for the destination committee; no self-approval path. | Set `reviewed_by`, `reviewed_at`, reviewer note, snapshot the selected approver, assignment, and position, record activity, notify approver. |
| `approval` -> `review` | Snapshotted approver or Adviser override | Clarification is needed before a final decision. | Clear `reviewed_by`, `reviewed_at`, `approval_assignee_id`, `approval_assignment_id`, and `approval_position_snapshot`; record clarification activity; require a new review handoff. |
| `approval` -> `approved` | Snapshotted eligible Facilitating Officer or Adviser emergency override | Request is in approval; normal actor matches the snapshotted user and assignment remains active for the destination committee with position `Facilitating Officer`; actor is not submitter. | Set `decided_by`, `decided_at`, response note, record final decision. |
| `approval` -> `declined` | Snapshotted eligible Facilitating Officer or Adviser emergency override | Same as approval. | Set final decline fields; no document share is created by this workflow. |
| `approved` -> completed | Authorized reviewer/committee workflow actor | Approved and `completed_at` is null. | Set completion fields and record activity. |
| Any non-terminal stage -> `cancelled` | Submitter or authorized administrator | Request is not already terminal. | Set cancelled status and record activity. |

Clarification is an activity, not a separate status. A clarification requested during review keeps the request in `review`; a clarification requested during approval reopens `review`, clears the approval snapshot, and requires a fresh review handoff.

## 6. Permission Matrix

The matrix below describes normal authority. Adviser override is intentionally separate from normal permissions.

| Capability | Submitter | Reviewer | Approver | Executive | Adviser | Legacy admin |
|---|---|---|---|---|---|---|
| Submit operational request | Own eligible submission | Yes if also an eligible member | No by default | No by default | Existing admin route behavior | Historical compatibility only |
| View own request | Yes | Yes | Yes | Existing scoped visibility | Full | Full |
| View committee queue | No, except own rows | Assigned committee scope | Approval-stage committee scope | Existing scoped visibility | Full | Full |
| Start/review request | No | Yes for configured reviewer | Only if also configured reviewer | Only if explicitly configured | Override | Historical compatibility only; no new approval authority |
| Request clarification | Own response; no authority grant | Yes | Yes while assigned to approval, if configured by policy | Existing permitted scope | Override | Override |
| Move request to approval | No | Yes | No unless also configured reviewer | No by default | Override | No new approval authority |
| Final approve/decline | No | No unless also the snapshotted eligible Facilitating Officer | Yes only as the single snapshotted eligible Facilitating Officer authority | No automatic authority, even when assigned the request | Emergency override | No new approval authority |
| Assign/reassign reviewer | No | Committee workflow manager as retained by current policy | Committee workflow manager as retained by current policy | Existing permitted scope | Yes | Existing transition behavior |
| Reassign unavailable approver | No | No | No | No | Yes, reason required | No |
| Configure reviewer/approver authority | No | No | No | No | Yes; approval candidates must pass Facilitating Officer eligibility validation | No |
| Complete approved request | No | Authorized destination workflow actor | Authorized destination workflow actor | Existing permitted scope | Yes | Existing transition behavior |

### Important authorization rules

- Destination committee membership alone must not grant final approval.
- Final approval is restricted to a Member with an active `Facilitating Officer` assignment on the destination operational committee.
- An Adviser may configure eligible Facilitating Officers, but configuration cannot authorize a different position or account type.
- Executive Admins have no automatic final approval authority, including when assigned as reviewers or holding an executive position.
- Legacy Admins retain historical compatibility only and receive no new final approval privilege.
- Submitters cannot approve their own requests, even if configured as an approver.
- A user with multiple committee assignments is authorized only for the committee and stage represented by the active authority row and captured assignment snapshot.
- Inactive assignments and inactive authority rows are not valid for new actions.
- Route visibility and policy authorization must both remain enforced; IDs must not be trusted from the browser.
- The service must re-check authority inside the transaction after locking the request.

## 7. Configuration UI

### Location and audience

Add an Adviser-only section under the existing administrator area. It should be a focused configuration surface, not a second member-management system.

Suggested route names:

- `admin.committee-workflow-authorities`
- `admin.committee-workflow-authorities.update`

The exact URL may follow the existing administrator naming convention, but the route must use a dedicated policy ability or an Adviser-only check rather than relying only on the admin role middleware.

### Proposed interface

Show one card per operational committee with two clearly separated controls:

- Reviewers: multi-select of active accounts assigned to that committee.
- Final approvers: multi-select of active Member accounts with an active `Facilitating Officer` assignment for that committee. These are eligible candidates; each request selects one candidate at review handoff.

Each selected account should show name, position, and active committee assignment. The screen should show:

- Current active authorities.
- Inactive or missing authority warnings.
- The number of pending requests in review and approval.
- A warning before removing the last reviewer or last approver.
- A warning that changes affect new routing and do not rewrite completed decisions.

The UI must not offer raw position text as a free-form authority selector. For final approvers, it must display the existing assignment position and only present active Member assignments whose normalized position is `Facilitating Officer`.

### Configuration validation

- Only CFIM, CHEAR, and CADS are selectable.
- Reviewer candidate rules remain an unresolved client decision; the UI must not assume Project Head is the reviewer.
- Approval candidates must be active Member accounts assigned to the selected committee with the normalized position `Facilitating Officer`.
- Executive Admin and Legacy Admin accounts must be excluded from final-approver selectors, regardless of assignment or administrative position.
- Saving with no reviewer or no approver should be rejected for an operational committee, unless an Adviser deliberately puts the committee into a documented unavailable state.
- A candidate cannot be both submitter and approver for their own request; this is enforced at request time as well.
- Authority changes are transactional and idempotent.
- All changes invalidate cached authority data, if caching is introduced.

## 8. Service and Policy Boundaries

### `CommitteeRequests` service

Add focused operations rather than putting workflow logic in controllers:

- `startReview()`
- `completeReview()`
- `claimReview()` for an unassigned request, using an atomic null-to-user update.
- `reassignApprovalAuthority()`
- `recordFinalDecision()`
- `configureAuthorities()` or a separate `CommitteeWorkflowAuthorities` service

Every transition should:

1. Lock the request row.
2. Reload current authority and active assignment data.
3. Validate stage, status, actor, destination committee, active assignment, Facilitating Officer position, and self-approval constraints.
4. Update request fields and activity in one transaction.
5. Dispatch existing-style database notifications after state is valid.

An unassigned request may be claimed only by an active configured reviewer for the destination committee. The claim must be atomic so two reviewers cannot both start the same review. An already assigned request may be reassigned only through the existing workflow-management authority.

The current `recordStatusChange()` should not remain the bypass route for normal final decisions after Phase 3B. It should either become an internal final-decision method or reject decisions made before the request reaches `approval`.

### `CommitteeRequestPolicy`

Add separate abilities for:

- `startReview`
- `completeReview`
- `approve`
- `decline`
- `manageAuthorities`
- `reassignApproval`

Policy methods should call shared authority checks or a small authorization service so the controller and service cannot drift. The service must still enforce the same rules because policy checks alone do not protect non-controller callers.

`approve` and `decline` must require the snapshotted user to remain an active Member with the captured active assignment for the destination committee and normalized `Facilitating Officer` position.

### Controllers and routes

Keep the existing member/admin routes during migration. Add explicit route actions for review and approval rather than making a generic `decide` endpoint accept every transition. Preserve `Submissions` as the navigation label.

Keep the existing generic decision route as a compatibility adapter: it may normalize a legacy pending row to `submitted`, then return a conflict response explaining that review is required. It may not approve or decline unless the request is already in `approval` and the actor satisfies the new Facilitating Officer approval check. Existing forms must be updated to call the explicit actions, while old bookmarks fail safely rather than bypassing the workflow.

The existing member-prefixed committee-request routes are a compatibility concern, not a reason to rename routes in this phase. If neutral route names are later introduced, keep redirects and named-route compatibility.

## 9. Notifications and Activity History

Reuse database notifications and `CommitteeRequestActivity`.

Recommended new activity constants:

- `review_started`
- `review_completed`
- `approval_assigned`
- `approval_reassigned`
- `approval_override`
- `authority_configured`

Activity metadata should include stable IDs and safe labels, not confidential payload contents:

- `from_stage`, `to_stage`
- `from_user_id`, `to_user_id`
- `committee_key`
- `reason`
- `authority_source` (`configured`, `override`, or `migration`)

Notification recipients:

- Submitter: submission, clarification, approval, decline, cancellation, and completion changes.
- Assigned reviewer: review assignment and clarification response.
- Snapshotted approver: entry into approval and reassignment notices.
- Adviser: unavailable-authority and emergency-override notices.

Do not notify every committee member by default for confidential workflow events. Existing committee-wide notification behavior should be reviewed before changing it; Phase 3B should prefer named participants and authority holders.

Notifications contain only a generic event, safe subject, and authorized route. Opening a notification must re-run request visibility policy; an old notification does not preserve access after committee assignment or authority revocation changes. Deactivated users may retain an already-created generic notification record, but its request link must return the same authorization result as a direct request lookup.

## 10. Historical Compatibility and Migration

### Existing rows

No existing row should be deleted or have its final status rewritten.

Recommended backfill:

| Existing row | Backfilled stage |
|---|---|
| Any `status = pending` row | `submitted` |
| `status = approved` and `completed_at` is null | Derived approved state; no new approval stage required |
| `status = approved` and `completed_at` is not null | `completed` |
| `status = declined` | Terminal declined |
| `status = cancelled` | Terminal cancelled |

Backfill should not infer that `assigned_to` means review started; the assignment may have existed without a review handoff. Preserve `assigned_to`, set `workflow_stage = submitted`, and require the reviewer to start review explicitly. Do not invent `reviewed_by` or `approval_assignee_id` where historical evidence does not exist. Historical pending rows should use the new authority rules for their next transition. An Adviser may perform a documented migration/override for a row that cannot be safely routed.

### Existing code and data contracts

- Keep `assigned_to` as the reviewer assignment field.
- Keep `decided_by` as the final decision actor.
- Keep `response_note` as the final response note.
- Keep `completed_at` and `resolution_notes` unchanged.
- Keep `document_requests` and `document_shares` unchanged.
- Keep legacy committee membership fallback until a separate cleanup decision is approved.
- Keep legacy administrator access during the explicitly documented transition period.
- Keep the four existing account types and their current role fields unchanged; historical compatibility must not become a new Legacy Admin approval path.

## 11. Security and Confidentiality Controls

- Use private document storage and streamed downloads unchanged.
- Do not expose document titles or catalogue contents while selecting a requested form/category.
- Scope every queue query through `visibleTo()` or its Phase 3B equivalent before model lookup.
- Return not-found behavior for unauthorized IDs where current behavior does so, avoiding record enumeration.
- Revalidate committee assignment and authority at action time, not only when rendering controls.
- Lock the request row during stage and final decision transitions.
- Prevent self-approval using the immutable `created_by` identity.
- Require a reason for Adviser emergency overrides and approval-authority reassignments; Legacy Admins have no emergency override path.
- Record actor, target, previous value, new value, and reason for authority changes.
- Do not allow a stale browser form to approve a request after another actor has changed its stage or status.
- Preserve CSRF and existing throttling middleware.
- Ensure inactive/deleted users cannot be selected as authorities or receive new notifications.
- Do not grant access to the seven directory-only committees through the operational workflow.

## 12. Implementation Sequence

1. Confirm client policy decisions in Section 14 before coding.
2. Add model constants, casts, relationships, and schema migration.
3. Add authority query/service and Adviser-only policy/controller/UI.
4. Add additive stage transitions and service-level locks, including atomic reviewer claiming and explicit approval-stage clarification reopening.
5. Tighten policy abilities and replace generic final-decision paths.
6. Add migration backfill for historical rows.
7. Update request cards/forms and notifications.
8. Add feature tests, authorization tests, migration tests, and browser checks.
9. Run the narrowest affected tests, then the full suite and authenticated browser verification.
10. Perform supervised client UAT with one test request per operational committee.

## 13. Test Plan

### Authority configuration

- Adviser can view and update CFIM, CHEAR, and CADS authorities.
- Executive, member, and guest cannot update authority configuration.
- Invalid or inactive committee accounts cannot be selected.
- Last-reviewer and last-approver removal is blocked unless an explicit unavailable state is supported.
- Configuration changes are atomic and logged.
- Authority changes revoke cached configuration if caching exists.

### Submission and review

- Eligible members can submit only to supported operational committees.
- Unassigned members and public users cannot submit.
- A configured reviewer can claim an unassigned request atomically and start and complete review.
- An unconfigured committee member cannot move a request to approval.
- Clarification leaves the request in review and notifies the submitter.
- Reviewer reassignment logs the old and new identities.
- A request cannot skip review unless an Adviser override is explicitly used and logged.

### Final approval

- Only the snapshotted approver can approve or decline normally, and that actor must still be an active Member with the captured destination-committee assignment and `Facilitating Officer` position.
- A submitter cannot approve their own request.
- A reviewer who is not an approver cannot make the final decision.
- A member with Project Head, Secretariat, or any other non-Facilitating-Officer position cannot make the final decision.
- A configured approver for another committee is denied.
- An Executive Admin is denied final approval even when assigned the request or configured as a reviewer.
- A Legacy Admin is denied final approval and cannot use an emergency approval path.
- A stale or duplicate approval fails safely after the first transaction.
- Deactivated approvers require Adviser reassignment and cannot be bypassed by ordinary members.
- Adviser emergency approval requires a reason and activity record.
- Approval-stage clarification clears the approval snapshot and requires a fresh review handoff.

### Compatibility and confidentiality

- Existing approved, declined, cancelled, and completed rows render correctly.
- Historical pending rows can be routed without invented actor identities.
- Existing request visibility and ID non-enumeration remain intact.
- Restricted documents and document access requests retain current behavior.
- No Phase 3B path creates a document share automatically.
- Existing notifications continue to render and no actor receives duplicate notifications.

### Browser and accessibility

- Adviser-only configuration is unreachable through direct URLs for other roles.
- Configuration forms show committee, stage, selected users, validation errors, and success state clearly.
- Mobile configuration works without horizontal scrolling.
- Focus, labels, errors, and confirmation dialogs are keyboard and screen-reader usable.
- `Submissions` remains the visible navigation label.

## 14. Decisions Required Before Implementation

1. Must every operational committee have at least one reviewer and one final approver before submissions can be accepted?
2. Is the recommended model correct: multiple eligible users per stage, but exactly one reviewer assignment and one approver snapshot per request?
3. Should Executive administrators ever be normal reviewers, or should they remain outside normal reviewer authority? They must not receive final approval authority automatically or through the approval configuration.
4. When a configured approver leaves a committee, should an Adviser reassign existing approval-stage requests manually or should the system bulk-reassign them?
5. Is the recommended reviewer-claim model correct, or should all requests be explicitly assigned before review?
6. Who is eligible to review each committee's submissions? This remains unresolved; do not assume Project Head, Facilitating Officer, Secretariat, or any other position until the client confirms it.
7. Is the reviewer allowed to recommend approval/decline in a handoff note, or is the review strictly completeness/eligibility validation?
8. Is Adviser emergency override acceptable for normal operations, or only for migration and outage recovery?
9. What rollout timestamp and end date should bound legacy-admin historical compatibility decisions? This cannot grant new approval privileges.
10. Should the current `pending` status remain the public UI label while stage is shown separately, or should UI expose `In review` and `Awaiting approval` labels?
11. What audit retention period applies to authority configuration and approval decisions?

## 15. Summary Recommendation

Use a small, additive Laravel-native workflow extension:

- Keep `committee_requests` and `CommitteeRequests`.
- Add a stage field and review/approval actor fields.
- Add explicit per-committee authority rows for reviewer and approver users.
- Constrain final approval authority to an active Member with a destination-committee `Facilitating Officer` assignment.
- Snapshot approver user, assignment, and position when a request enters approval.
- Keep Executive Admins and Legacy Admins outside normal final approval authority.
- Keep Adviser-only configuration and explicit emergency overrides.
- Reuse activity records and database notifications.
- Preserve all existing document confidentiality and separate document-request semantics.

This provides the requested Submit -> Review -> Approve workflow without introducing an enterprise workflow engine or destabilizing the completed Phase 1, Phase 2, Phase 3, and Phase 3A work.
