# V26 adoption plan

Scope: adapt the root V26 prototype to existing Blade workflows. No schema,
policy, data, dependency, publication or deployment changes. Preserve pre-existing
dirty work. Local demo logins/session writes approved in this conversation;
database-backed tests/reset remain unapproved.

Subsequent scope correction: Documents is deferred. This task's Documents changes
were reversed, including shared V26 styling on the workspace shell; other batches remain.

## Visual fidelity correction (active)
The previous batch was only inspired by V26, not a completed visual match.
- [x] Render the reference and application at matching widths; trace component/cascade owners.
- [x] Match connected KPI grids, request cards, tabs, typography and filter/sort presentation.
- [x] Compare rendered component measurements and screenshots; check interactions.
- [x] Record actual parity and remaining content/workflow differences, without claiming pixel equality.

The user explicitly approved replacing the earlier non-wrapping/mobile-hidden-icon
KPI presentation with V26 responsive connected grids and visible mobile icons.
Update the existing visual regression expectations to enforce the new contract;
retain metric help, links, real counts and all other assertions. Documents stays excluded.

## Batches
- [x] Mapping: inspect source, actual filters, prototype and verification seams.
- [x] A: shell/headers, navbar-only filter contract, omit Quick Actions.
- [x] B: dashboard/analytics/request surface consistency.
- [x] C: people, administrator access and profile responsiveness.
- [x] D: notifications, Documents and dialog polish; final regression checked.
- [x] Report: exact checks, filter matrix and unresolved differences.

Use read-only Chromium checks at 390/768/899/900/901/1024/1440 where
applicable after each batch. No content-changing submits. Existing member
personal roots must be confirmed before Documents navigation. Use scoped static
checks; never run the guarded database runner without separate exact approval.

## Decisions
- Reuse existing public JS owners and Blade primitives; no replacement shell.
- Earlier one-row decision superseded by the user's explicit V26 KPI approval above.
- Keep real single-committee analytics semantics; no mock multi-select backend.
- Existing Documents workspace and role gates take precedence over mock markup.

## Errors/blockers
- Initial A browser failed: fixed-position panel inherited navbar blur containing
  block; remove unneeded blur on the solid-white portal navbar. Retest passed.
- Initial logo assertion used a nonexistent component class; add explicit wrapper
  to implement desktop/mobile ownership, then verify real visibility.
- Initial source contract run: 3 pass / 3 expected failures (Documents mount,
  member filter location, access disclosure). Implementation then passed 6/6.
- First personal-root SELECT used an incorrect column; read Folder model and
  reran using owner_id. Confirmed existing root for the tested member. No writes.
