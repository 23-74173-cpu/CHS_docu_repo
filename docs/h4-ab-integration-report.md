# H4 A/B integration corrections

**21 November 2026 — bounded source and zero-network fixture review.** No live
database, authenticated UAT session, push, deploy, Batch C or Batch D operation was
performed.

## Failures and limitations first

- Authenticated administrator-role rendering, protected scope submission,
  current-password verification, session revocation, validation recovery and real
  slow-network behavior remain unverified.
- Manual NVDA/VoiceOver, real mobile keyboards, 200% zoom and full-page WCAG
  acceptance remain H5 requirements.
- The existing broader modal reference fixture retains an unrelated New Member
  title-size assertion failure; this task did not weaken or rewrite that test.

## Corrected

### Follow-up: committee directory layout correction

Root cause: the selector `.admin-committees>.card { width:min(100%,1280px);
margin-inline:auto; }` created a centered narrow island inside the already aligned
admin canvas. At wide desktop widths this left large empty margins and reduced the
usable table width.

The cap was removed. The directory card now fills the available content canvas;
desktop columns use a compact logo/abbreviation/count/action allocation and a flexible
full-name column. Ordinary values use 14px typography, logos remain 44px, and mobile
rows explicitly clear the action-label flex overflow. An authoritative committee count
and concise directory description were added to the card heading. No committee data,
classification, permission, route or edit behavior changed.

- **Administrator access:** replaced inline scope forms with compact shared
  `<x-modal>` dialogs. The existing `PUT` route, CSRF, `admin_role`,
  `admin_position`, actor-password field, confirmation review and server-side
  authorization/validation contract are preserved. The modal explains session
  revocation and keeps Cancel/Save visible.
- **Administrative identities table:** bounded desktop column proportions,
  compact actions, wrapping identity/position content, and existing stacked mobile
  presentation.
- **Committee directory:** bounded wide-screen content to 1280px while retaining
  readable full names, descriptions, statuses, counts, request-form labels and edit
  routes.
- **Async filtering:** added scoped lifecycle teardown for form, document and
  popstate listeners plus abort cleanup. Portal replacement can now destroy and
  reinitialize filters without accumulating owners or duplicate requests.

## Verified existing A/B behavior

- Branded lazy-section loader and contextual labels are actual `x-ui.lazy-section`
  and `ui.js` behavior, not only source components.
- Async request filtering uses real fetch, `aria-busy`, progress bars, stale-sequence
  protection and inline Retry; failed responses do not replay consequential actions.
- Portal navigation already owns `aria-busy`, cross-fade state and cleanup through
  `UIMPage.destroy/init`; no artificial delay or global request interceptor was added.
- Pre-rendered modal opens do not introduce fake loading; genuinely fetched modal
  previews retain their existing owner and stale-response guards.

## Evidence

- `h4-admin-access.mjs`: six viewport widths, table/modal overflow, shared modal
  open/close/focus behavior and scoped axe.
- `h4-async-filter-lifecycle.mjs`: destroy/re-init listener ownership and no
  duplicate fetch owner.
- `committee-workflow.mjs`, `results-panel.mjs`, `mobile-bottom-sheets.mjs`:
  affected responsive/modal regressions pass.
- `h4-ab-integration-source.test.mjs` and focused H4 source guards pass.
- Changed Blade syntax, JavaScript syntax, targeted Pint and `git diff --check` pass.
- `npm run build` passes with the existing optional `fontaine` warning.

## Deferred to H5 / later batches

Live role/permission matrices, protected form outcomes, session revocation, slow
network timing, real navigation failures, manual assistive technology, authenticated
rendering and production acceptance remain deferred. No schema, backend workflow,
authorization, storage, dependency, Batch C/D or deployment work was started.
