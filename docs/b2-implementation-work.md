# B2 implementation work

Scope: finish UXC-005/006/017 only. Preserve B1 guards; no B3 or live QA.

## Plan
- [x] Read owning error, tab, modal and protected-outcome contracts.
- [x] Status-specific HTML/JSON and unavailable Documents results.
- [x] Explicit persistent committed-pending warnings from owning controllers.
- [x] Record/form-scoped safe restoration and linked field errors/focus.
- [x] Offline behavioral/source regressions, scoped formatting/syntax, tracker.

## Findings and decisions
- The existing protected service reports `effects_pending` after commit. Use this
  boolean in the existing controllers; never infer commit status from text/errors.
- Validation uses redirect/session old input. Restoration must match rendered
  action, method, form identity and record/operation discriminators. Restore only
  allowlisted nonsecret fields; never serialize proof, files or CSRF for recovery.
- Modal focus belongs to UIMModal; tabs belong to editor-tabs. Reuse those owners.
- Documents currently maps 404/missing fragments to empty results; retain the
  previous view and announce unavailability instead.

## Evidence / errors
- Existing B2 persistence regression passes (historical).
- `b2-error-status-source.test.mjs` is red on missing 409 classification
  (historical, expected). Implement before rerunning.
- New recovery Unit/Chromium regressions failed before implementation and pass.
  The warning dismissal assertion exposed missing delegated dismissal; corrected.
- Documents source guard referenced the removed fabricated-empty geometry branch.
  Replaced that assertion with server-fragment-only/fail-closed assertions; the
  real-script unavailable-results fixture covers retained geometry at runtime.
- Database/authenticated acceptance remains separately gated, not an implementation
  blocker. This log grants no live QA, provisioning or database-runner permissions.

## Result

IMPLEMENTED — PENDING FULL SQA/UAT. See the latest B2 section in
`uim-remaining-work-progress.md` for exact evidence and acceptance limits. Existing
modal/tab transitions and reduced motion remain the presentation owners; B2 assigns
no new image assets. No B3 work.

## Files changed for this B2 continuation

- `app/Http/Middleware/RestoreFormContext.php` (new)
- `bootstrap/app.php`
- `app/Http/Controllers/Admin/AdministratorController.php`
- `app/Http/Controllers/Admin/MemberAccountController.php`
- `app/Http/Controllers/Member/ProfileController.php`
- `public/js/pages/form-errors.js` (new)
- `public/js/pages/document-filter.js`
- `public/js/pages/editor-tabs.js`
- `public/js/pages/notifications.js`
- `public/js/ui.js`
- `public/js/uim-confirm.js`
- `resources/views/components/toast.blade.php`
- `resources/views/layouts/base.blade.php`
- `resources/views/documents/_detail-modal.blade.php`
- `resources/views/documents/_folder-modals.blade.php`
- `resources/views/documents/_upload-modal.blade.php`
- `resources/views/requests/_detail-modal.blade.php`
- `resources/views/committee-requests/_details.blade.php`
- `resources/views/guest-requests/_details.blade.php`
- `resources/views/member/profile.blade.php`
- `resources/views/errors/503.blade.php`
- `tests/Unit/FormRecoveryTest.php` (new, pure vendor-autoload only)
- `tests/Feature/ErrorPagesTest.php` (prepared; not executed)
- `tests/browser/b2-form-recovery.mjs` (new)
- `tests/browser/b2-documents-unavailable.mjs` (new)
- `tests/browser/b2-error-status-source.test.mjs` (new)
- `tests/browser/b2-error-persistence.mjs`
- `tests/browser/documents-workspace-source.test.mjs`
- `AGENTS.md`
- `docs/agents/frontend.md`
- `docs/FRONTEND-CONVENTIONS.md`
- `docs/uim-remaining-work-progress.md`
- `docs/b2-implementation-work.md`

The pre-existing B1 changes and unrelated dirty/untracked files were preserved.
