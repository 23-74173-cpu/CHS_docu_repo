# Request Management: Overview Modal, Draft Editing and Withdrawal

Date: 23 November 2026
Scope: Committee Request cards on My Requests, Committee Request lists and both
detail workspaces. Source/offline work only.

## 1. Why a card click and "View details" behaved differently

`resources/views/committee-requests/_card.blade.php` marks the whole card with
`data-request-card="committee-request-{prefix}-{id}"`. `public/js/pages/committee-request-details.js`
delegates clicks on that container and opens the modal whose id matches the card:

```js
const card = event.target.closest('[data-request-card]');
if (card && !event.target.closest('button, a, input, select, textarea') && ...) {
  window.UIMModal.open(card.dataset.requestCard);
}
```

The footer link carries `href` to the authorized show route and is an `<a>`, so the
handler's exclusion list skipped it and the browser navigated. Two problems followed:

- The card opened `_details`, the legacy dossier modal with workflow tabs, approval
  and assignment forms, comments, attachment preview and the full activity list.
- Only one affordance ("Open details") was discoverable, and nothing indicated that
  editing or withdrawal existed for a creator.

## 2. Files changed

Runtime and server:

- `app/Models/CommitteeRequest.php` — `isEditableDraft()`.
- `app/Models/CommitteeRequestActivity.php` — `ACTION_DRAFT_UPDATED`.
- `app/Policies/CommitteeRequestPolicy.php` — `editDraft()`.
- `app/Http/Requests/CommitteeRequest/StoreCommitteeRequest.php` — extracted
  `originalFieldRules()` and `payloadFields()` so create and edit share one rule set.
- `app/Http/Requests/CommitteeRequest/UpdateCommitteeRequestDraft.php` — creator gate,
  revision field, prohibited-field list.
- `app/Services/CommitteeRequests.php` — `draftRevision()`, `draftChanges()`,
  `updateDraft()`; `create()` now reuses `payloadFields()`.
- `app/Http/Controllers/Member/CommitteeRequestController.php` — `edit()`,
  `updateDraft()`, stale-state redirect.
- `app/Http/Controllers/Admin/CommitteeRequestController.php` — `edit()`,
  `updateDraft()`, `linkFulfillment()` (portal parity; same policy).
- `routes/web.php` — `GET`/`PUT` draft routes in both portals plus
  `POST admin/committee-requests/{id}/fulfillment` (registered admin route that
  previously existed only as a view reference).

Views:

- `resources/views/committee-requests/_overview.blade.php` (new) — compact read-only
  overview modal.
- `resources/views/committee-requests/_management-actions.blade.php` (new) — Edit /
  Withdraw actions, each behind its own policy check.
- `resources/views/committee-requests/edit.blade.php` (new) — shared dedicated edit page;
  layout and route names come from `$prefix` so both portals keep their own chrome.
- `resources/views/committee-requests/_card.blade.php` — title becomes the overview
  trigger, footer keeps the workspace link, optional management actions.
- `resources/views/committee-requests/_results.blade.php`,
  `resources/views/member/dashboard.blade.php` — mount `_overview` instead of `_details`.
- `resources/views/member/my-requests.blade.php` — card management actions, table
  "View details" navigates for committee requests, management actions in the row.
- `resources/views/member/committee-requests/show.blade.php`,
  `resources/views/admin/committee-requests/show.blade.php` — management actions in
  the sidebar rail and a `draft_updated` activity line listing changed field labels.

Assets:

- `public/js/pages/committee-request-details.js` — nested-interaction exclusions,
  modifier/middle-click guard, `defaultPrevented` guard.
- `public/css/ui.css` — overview trigger, withdrawal form, draft editor form styles.
- `public/css/modal-reference.css` — overview modal facts/stage/summary.
- `public/css/mobile-bottom-sheets.css` — overview sheet is content-sized.

Tests and docs:

- `tests/Unit/CommitteeRequestDraftTest.php` (new).
- `tests/browser/request-management-source.test.mjs` (new).
- `tests/browser/request-overview-offline.mjs` (new).
- `docs/agents/frontend.md`, `docs/agents/roles-and-policies.md`, this report.

## 3. Overview modal redesign

The card title is now a real `<button data-open-modal>` (a focusable trigger with
`aria-haspopup="dialog"`); the card background click keeps working through the
existing delegated handler. Content is read-only:

- reference, subject, status badge, committee + kind, requester, draft-saved/submitted
  timestamp (Asia/Manila), a compact workflow stage row and a summary clamped to 240
  characters with Blade escaping;
- footer: Close and "View full details" (existing authorized show route, list query
  preserved).

Explicitly absent: `<form>`, approval/decline controls, reviewer assignment, workflow
override, comments, attachment preview, tabs and long history. The panel reuses the
shared 16px-radius white modal, is capped at 600px, and becomes a content-sized
bottom sheet below 640px.

"View details" navigates because it is a plain anchor outside the card trigger; the
handler now also bails on `defaultPrevented`, non-primary buttons, modifier keys and
nested `label/summary/form/[role=button]/[contenteditable]` targets, so a click never
opens the overview and navigates.

## 4. Draft editing and restrictions

`CommitteeRequestPolicy::editDraft` requires all of:

- the actor is a member or administrator and `created_by` matches the actor (no
  admin bypass for someone else's request);
- `source = internal`, `workflow_stage = draft`, status still `pending`;
- no assignee, reviewer, review timestamp, approval assignee/assignment, decision or
  completion recorded;
- the committee key is known, submission-enabled and its configured kind matches.

The dedicated page lists only that kind's original fields. Committee, kind, source,
creator, status, workflow stage, submission key, payload blob, attachments and
consent are `prohibited` inputs. The save path:

1. validates with the shared create rules for that kind;
2. re-locks actor and draft rows in the request's own connection/transaction;
3. re-authorizes `editDraft` against the locked row;
4. compares a SHA-256 revision of persisted editable content plus `updated_at`;
5. writes only `subject` and the allowed payload keys, leaves `status`/`workflow_stage`
   untouched (never submits), keeps attachment/consent/requester values byte-identical;
6. writes one `draft_updated` activity with the changed field names in the same
   transaction, and no-ops when nothing changed.

Stale content or a no-longer-editable record throws `ConflictHttpException`; the
controller redirects back to the edit page with a `draft_revision` error and no write.
No storage, notification or mail effects exist in this path.

## 5. Cancellation / withdrawal

No new endpoint was added. The existing `decide` route already accepts
`status=cancelled` and routes to `CommitteeRequestPolicy::cancel` (owner or super
admin, pending only) and then to `CommitteeRequests::cancel`, which locks the row,
requires `isPending()`, sets `status=cancelled`, clears the workflow stage and writes
a `status_changed` activity.

`_management-actions` surfaces that existing form behind `@can('cancel', $req)` with
`uim-confirm.js` attributes naming the record, the action and the fact that the
record and history are retained. It appears on My Requests cards/rows and in both
workspace sidebars. Labels read "Cancel draft" for drafts and "Withdraw request"
otherwise. Completed, declined, approved and already-cancelled requests show nothing.

## 6. Does draft deletion need a separate owner decision?

Yes — it was not implemented. There is a `forceDelete` policy denial and no delete
route, no `SoftDeletes`, no archive column and no retention setting for committee
requests. Removing a draft permanently would delete the `draft_created` audit trail
that the workflow relies on, so it needs an explicit owner decision covering retention,
audit and storage of any attachment. Until then, cancelling a draft is the supported
way to retire it.

## 7. Offline verification performed

- `vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Unit/CommitteeRequestDraftTest.php`
  — 8 tests / 64 assertions pass (pure models, policy, validation, revision, no DB).
- `node --test tests/browser/request-management-source.test.mjs` — 9/9 pass, including
  a check that every literal route name referenced by the request views is registered.
- `node tests/browser/request-overview-offline.mjs` — synthetic DOM at 320/375/390/768/1024/1440:
  card opens overview, nested links/forms/withdraw never open it, View details
  navigates, focus trap/Escape/Close return focus, panel ≤600px with no artwork,
  zero network requests, zero page errors.
- `node --test` on `request-workspace-navigation`, `committee-request-workspace-source`,
  `blade-inline-slot-source`, `modal-reference-source` — pass (47 tests total in the
  combined run).
- `vendor/bin/pint` on all changed PHP; `php -l`/Blade compile of every changed view;
  `git diff --check`.
- Isolated Vite build with `envDir`/`outDir` outside the worktree and network disabled.

## 8. Remaining authenticated verification

NOT VERIFIED (no authenticated browser or database execution was authorized):

- rendered overview modal in both portals, including the mobile sheet;
- card → overview, overview → workspace, and keyboard-only flows in a real session;
- a real draft edit round trip: save, stale-revision rejection, activity entry;
- withdrawal against a live pending record and its confirmation copy;
- an executive admin creator reaching `admin/committee-requests/{id}/edit` and an
  admin creator saving through `admin.committee-requests.draft.update`;
- the related-request form on the Admin detail page posting successfully now that
  `admin.committee-requests.fulfillment` exists (executive admins must still be
  refused by `LinkDocumentFulfillment`).

## 9. Database-backed tests required next

These need a separately authorized exact selection, migrated target and lock; none
has run. Suggested homes: extend `tests/Feature/CommitteeRequestsTest.php` and
`tests/Feature/CommitteeRequestDetailsTest.php`, or add
`tests/Feature/CommitteeRequestDraftEditTest.php`.

Draft editing (HTTP boundary):

1. Owner member edits an internal draft → 302, `subject`/allowed payload updated,
   `status=pending` and `workflow_stage=draft` unchanged.
2. Same for an executive admin creator through the `admin.` routes; layout selection
   matches the portal.
3. Non-owner member, non-creator admin and executive admin non-creator → 403.
4. Submitted, committee-review, review, approval, approved, declined, cancelled and
   completed records → 403/409 with no write.
5. Stale `draft_revision` (changed after load) → redirect back with a
   `draft_revision` error and an unchanged row/activity count.
6. Per-kind validation failures (funds/assistance/tracking required fields, amount
   bounds, tracking URL) → 422 with the field errors and no write.
7. Prohibited fields (`committee_key`, `kind`, `source`, `created_by`, `status`,
   `workflow_stage`, `submission_key`, `payload`, `attachment`, `consent`) → 422.
8. Attachment path, consent record and requester metadata identical before/after; no
   storage write or delete occurs.
9. Exactly one `draft_updated` activity with the changed field list, written in the
   same transaction; a no-op save writes none.
10. Concurrent edits: two saves with the same revision → one succeeds, one conflicts.

Withdrawal:

11. Owner withdraws a pending record at each pending stage → `cancelled`,
    `workflow_stage` null, one `status_changed` activity, row retained.
12. Withdrawal of approved/declined/cancelled/completed → refused, unchanged.
13. Non-owner withdrawal → 403; super admin withdrawal → allowed per existing policy.

Fulfillment route parity:

14. Sensitive admin posts to `admin.committee-requests.fulfillment` with a
    committee-involved document request → link saved, `fulfillment_linked` activity.
15. Executive admin → 403 from `LinkDocumentFulfillment`; member from a non-owning
    committee → 403; cross-committee document → 422.
16. Admin detail page renders for a sensitive admin without a route-generation error.

Presentation:

17. My Requests card and table render Edit/Withdraw only under their policies, and
    the overview modal contains no form, tab, preview or history markup.
18. `show` for both portals exposes the related-request form with the portal's own
    route name.

## 10. Final integration review (23 November)

Fulfillment route investigation result: the Admin detail view called
`route('admin.committee-requests.fulfillment')`, but only the Member endpoint was
registered, so a sensitive administrator opening the Admin detail page hit
`RouteNotFoundException` inside `@can('linkFulfillment')`. The intended endpoint was
the existing `MemberCommitteeRequestController::linkFulfillment` behaviour, guarded by
`LinkDocumentFulfillment` (refuses executive admins) and
`CommitteeRequestPolicy::linkFulfillment` (sensitive admin, or owning-context member).

Resolution: `AdminCommitteeRequestController::linkFulfillment` plus
`POST admin/committee-requests/{committeeRequest}/fulfillment`, using the same form
request, policy and `CommitteeRequests::linkDocumentFulfillment`. No policy, rule or
permission changed; the Admin view keeps its own route name and the Member view keeps
the Member route.

Parity corrections in this round:

- both portals register `committee-requests.edit` and `committee-requests.draft.update`;
- the edit page moved to `committee-requests/edit.blade.php` and derives its layout and
  route names from `$prefix`, so an executive admin creator stays in the Admin portal;
- `_management-actions` builds both Edit and Withdraw links from `$prefix`;
- `UpdateCommitteeRequestDraft::draft()` now resolves a bound model or a scalar route
  parameter (the Admin routes use route-model binding);
- both workspaces state that approved work stays open until completion.

Guards updated to the new contracts (intent preserved, not weakened):
`browser-server-lifecycle-source.test.mjs` (card heading now contains the overview
trigger; workspace includes `_actions` with `workspaceActions`) and
`phase8-completion-source.test.mjs` (lists mount `_overview`, and `_overview` must not
contain tabs or workflow actions). New guards in `request-management-source.test.mjs`
cover the fulfillment route, per-portal route prefixes, and a sweep asserting every
literal route name referenced by the request views is registered.

Final offline run: 8 Unit tests / 64 assertions; 76 Node source tests / 0 failures;
synthetic DOM fixture PASS; `php -l`, Blade compilation, `pint --test`, `git diff --check`
clean.

Known pre-existing, unrelated failure (not introduced here, not modified):
`tests/browser/h4-batch-ab-source.test.mjs` expects `data-open-modal="uimHelpCenter"`
in `resources/views/components/sidebar-content.blade.php`; uncommitted H4 work moved
that control to `resources/views/components/topbar.blade.php`.
