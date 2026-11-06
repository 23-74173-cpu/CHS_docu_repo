# UI/UX B4 work

Scope: updated plan UXC-008/009/010/012/027, not the separately gated backend
security/ledger work also historically called B4. No B5 or live QA.

Status: **B4 — IMPLEMENTED, PENDING FULL SQA/UAT.** Source/offline evidence only;
authenticated rendering, real writes and persisted BFCache remain gated.

## Decisions
- The user's B4 implementation request approves the documented frontend N/I/C/H
  mapping. Keep existing server proof, authorization and workflow behavior.
- Preserve/disclose no-op scope session revocation; do not change it.
- Preserve unavailable personal restore; warn about irreversible organization loss
  and personal-placement cleanup. Do not enable restoration or invent Undo.
- Extend the existing confirmation owner with safe current-choice review and
  re-review on payload change. Never display/copy password values or replay writes.
- No new image assets or decorative motion are assigned to this batch.

## Implemented
- Shared review layer in `public/js/uim-confirm.js`: escaped current target/record,
  selected action/destination/count and expiry; re-review when the payload changes;
  a stale/detached form cannot dispatch; `data-confirm-pending` labels; H-risk
  initial focus on Cancel while keeping native submitter, CSRF and proof fields.
  Secret/proof fields are never rendered.
- Sensitive administration: administrator scope (named prior/new scope plus the
  no-op session-revocation warning), workflow authorities (added/removed sets),
  member edit/create/delete (assignment delta, email, password/photo presence,
  personal-folder consequence) and roster add/update/deactivate.
- Document archive naming parity in card, list and detail (`Archive`, `warning`,
  warning retained); document share uses target/count/expiry; grants, restore and
  workflow transitions keep C/H confirmation; guest decisions/tracking/delivery
  state that approval, delivery and receipt are separate.
- Personal-folder archive/delete copy discloses personal placement removal and
  that restoration is unavailable; no restore or Undo was enabled.
- N/I: folder creation, personal rename, CMS draft save, metadata-only document
  edits (only a restriction change still confirms), comments/clarification, due
  date, secretariat remarks, member profile metadata and same-DOM tab switches no
  longer open a modal. Assignment removal remains local with before-Save Undo.
- Empty permitted-recipient selections hide the primary action rather than
  dispatching a certainly-invalid write.

## Files
- `public/js/uim-confirm.js`, `public/js/pages/member-editor.js`,
  `public/js/pages/document-filter.js`, `public/js/pages/editor-tabs.js`.
- `resources/views/admin/administrators.blade.php`,
  `admin/committee-workflow-authorities.blade.php`, `admin/member-modal.blade.php`,
  `admin/content.blade.php`, `member/profile.blade.php`,
  `guest-requests/roster.blade.php`, `guest-requests/_details.blade.php`,
  `committee-requests/_actions.blade.php`, `committee-requests/_details.blade.php`,
  `requests/_detail-modal.blade.php`, `documents/_card.blade.php`,
  `documents/_list-row.blade.php`, `documents/_detail-modal.blade.php`,
  `documents/_folder-browser.blade.php`, `documents/_folder-modals.blade.php`,
  `documents/_folder-info-modal.blade.php`,
  `components/documents/folder-menu.blade.php`, `layouts/base.blade.php`.
- `app/Http/Controllers/Member/DocumentController.php` (folder-info `personal` flag),
  `app/Http/Controllers/FolderController.php` (archive flash copy only).

## Verification (offline/source only)
- `b4-confirm-review.mjs` (real Chromium, synthetic forms, zero network): grant
  submitter-specific review, stale-choice reconfirmation, delta-only member save,
  local removal status before Save, named no-op scope warning, H Cancel focus,
  zero-recipient dispatch block, proof values never rendered.
- `b4-copy-source.test.mjs`: archive naming/proof, administration opt-ins, N
  actions, personal-folder copy, pending labels/decision targets.
- Re-ran all B1/B2/B3 offline fixtures, `protected-actions-ui.mjs`, the 204-test
  source suite, `FormRecoveryTest` (6 tests/17 assertions), JS/PHP syntax checks,
  Blade compile and scoped Pint. No database-backed Feature test was run.
