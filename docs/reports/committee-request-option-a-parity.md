# Committee Request detail — Option A parity correction

## Unresolved / verification boundary

- **Rendered visual parity: NOT VERIFIED** for Member and Admin. No browser, login,
  database, Docker, commit or deployment was used for this correction.
- Historical Admin blocker: the authorized related-request form referenced
  `admin.committee-requests.fulfillment`, but `routes/web.php` registers only the
  Member fulfillment endpoint. `linkFulfillment` permits sensitive administrators;
  that branch can therefore fail during route generation. Route/controller changes
  are outside this visual-only scope; no alternate endpoint or policy bypass added.
  **Corrected 23 November** — see the follow-up section below.
- No Committee Request cancellation endpoint is registered for either portal.
  Existing cancelled-state display remains; no new cancellation workflow invented.
  **Correction 23 November:** cancellation already existed before this report through
  `POST {portal}/committee-requests/{id}/decide` with `status=cancelled` and
  `CommitteeRequestPolicy::cancel`; no endpoint was missing.
- The screenshots mentioned in the request were not available as attachments in
  this session. Direct comparison used Option A / `screenA` in the supplied original
  `chs-uim-committee-request-redesign (1).html`.

## Visual source corrections

- Centered 1340px maximum shell; 288px desktop sidebar and 20px column gap.
- Breadcrumb, workspace/category eyebrow, subject/status and creation metadata;
  back navigation aligned beside the header on desktop and stacked on mobile.
- Restored the stepper's card and the previously hidden Member Request Overview.
  Shared stepper grid/left-border styles are overridden, with done/current/declined
  classes supported consistently.
- Correct main-column section order. Overview retains grouped contact, dates,
  committee and decision information; fixed the unstyled custom-element artifact.
- Consistent 15px white cards, compact titles, padding, borders and spacing.
- Next Step, Responsible Officers and More Actions form the rail. Authorized forms
  are included exactly once inside Next Step, not in a legacy Review Actions block.
  Related-request controls remain in More Actions under their existing gate.
- Styled compact activity rows (no raw list numbering), mobile timestamps,
  labeled discussion composer and right-aligned desktop buttons.
- Removed duplicate hidden comment-form rendering on detail pages only. Clarification
  shortcuts focus the real clarification form without overwriting a comment body.
- Corrected conflicting responsive cascade; single-column workspace at 1023px and
  below, two-by-two progress below 620px, stacked mobile controls, 44px form targets.

## Workflow preservation

The shared partial retains submission, claim/start review, review completion,
approval/decline, officer assignment, deadlines, clarification, reassignment,
fulfillment completion, emergency override and secretariat remarks, with their
existing policies, CSRF, methods, required fields and confirmations. Comment posting
and authorized attachment controls remain. The visual correction itself changed no
controller, policy, workflow state or schema. Later route/controller work resolved
the Admin fulfillment route as documented in the follow-up. This remains source
preservation, **not runtime workflow acceptance**.

## Deliberate deviations

Existing portal fonts/navigation remain rather than importing the prototype's Google
fonts or replacing the application shell. Real role-dependent forms and historical
metadata make some cards taller than the static example. Grouped summary information
is retained beyond the prototype's minimal overview. Single-column mobile keeps the
main record order rather than lifting the rail above the record at tablet widths.

## Changed files

- `public/css/committee-request-workspace.css`
- `resources/views/member/committee-requests/show.blade.php`
- `resources/views/admin/committee-requests/show.blade.php`
- `resources/views/committee-requests/_actions.blade.php` (opt-in detail presentation)
- `tests/browser/committee-request-workspace-source.test.mjs`
- `docs/agents/frontend.md`
- This report.

## Offline verification

Final results: **30 Node checks PASS / 0 FAIL**, three compiled Blade/PHP syntax
checks PASS, PostCSS parsing PASS (153 top-level nodes), scoped tracked diff
whitespace check PASS. Inline JavaScript was parsed, not executed.

Focused Node source guards cover both portals, routes/action ownership, Option A
card order, responsive cascade, real clarification targeting, and inline JavaScript
syntax. Related workspace/modal and Blade-slot guards are included.

Vendor-autoload-only Blade compilation with component tags unexpanded, followed by
PHP `TOKEN_PARSE`, checks the two detail views and shared actions partial without
application boot, dotenv, sessions or database access. This does not render components.
Earlier in the session, `view:cache` and compiled-PHP lint passed, followed by
`view:clear`; final verification uses the narrower no-application path above.

No full suite, frontend build, database Feature tests or authenticated browser tests.

## Follow-up (23 November): admin fulfillment route resolved

The route-generation blocker above is fixed. `routes/web.php` now registers
`POST admin/committee-requests/{committeeRequest}/fulfillment`
(`admin.committee-requests.fulfillment`) to a new
`AdminCommitteeRequestController::linkFulfillment`, mirroring the existing Member
method. It reuses `LinkDocumentFulfillment` (which still refuses executive admins),
`CommitteeRequestPolicy::linkFulfillment` and `CommitteeRequests::linkDocumentFulfillment`,
so no permission, policy or validation rule changed. The Admin detail view keeps its
own route name; the Member view keeps the Member route.

Draft editing and withdrawal navigation now also have portal parity: both portals
register `committee-requests.edit` and `committee-requests.draft.update`, the shared
`committee-requests/edit.blade.php` selects its layout and routes from `$prefix`, and
`_management-actions` builds its links from the same variable.

Still NOT VERIFIED: any rendered or authenticated behaviour in either portal.
See `docs/reports/request-management-overview-draft-edit.md` for the current
verification boundary and the database-backed tests that remain.
