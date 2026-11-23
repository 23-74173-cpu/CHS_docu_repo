# Shared modal redesign — Option A

23 November 2026. Visual-only shared CSS correction.

## Verification boundary

**Live Laravel rendering, authenticated interactions, screen-reader acceptance,
real-device keyboards and cross-browser acceptance: NOT VERIFIED.** Browser work
uses synthetic HTML, local authored styles and the existing runtime with all network
requests blocked. Blade checks compile PHP without expanding component tags or
booting Laravel. No database, migration, Docker, credential, commit, push or deployment
operation is part of this work. Existing unrelated worktree changes are preserved.

The previously reported missing Admin Committee Request fulfillment route was
outside this visual task. It was resolved later by the focused Committee Request
workspace work; this report does not claim runtime acceptance of that route.

## Skills applied

- `ui-ux-pro-max`: consistent scale, compact hierarchy, responsive sizing and 44px
  touch targets.
- `frontend-design`: follow the approved Option A direction rather than inventing
  another decorative identity.
- `brainstorming`: scoped the change to shared visual ownership, not workflow/DOM.
- `accessibility`: focus indicators, labels, hidden states, keyboard behavior,
  reduced motion and forced-colors fallback.
- `playwright`: offline browser inspection and interaction checks, using the
  repository's established zero-network fixtures.

## Actual ownership / decoration source

- `resources/views/components/modal.blade.php` is `<x-modal>`, the shared shell.
  There is no `x-ui.modal` or `x-uim-modal` component in this repository.
- `resources/views/components/confirm-modal.blade.php` is the single shared
  confirmation dialog. Both components and all consumer markup remain unchanged.
- `public/js/uim-confirm.js` owns modal stacking, inert background snapshots,
  scroll locks, focus trap/return, Escape/backdrop dismissal, dirty-form close
  confirmation, native submitter preservation and mobile grabbers/viewport fitting.
  `public/js/pages/editor-tabs.js` owns ARIA tabs. Both remain unchanged.
- **The waves were CSS backgrounds, not individual Blade decorations:** the old
  generic `.uim-modal-panel:not(.workspace-nav-panel)` rule and confirmation rule
  in `modal-reference.css` loaded `/assets/modal-corners.svg`. The create-only
  `#memberModal .member-create-reference` rule loaded `/assets/new-member-corners.svg`.
  Both SVGs contain curved green/sage paths and gold strokes. All active stylesheet
  references were removed, not covered with another layer. Asset files remain for
  historical references; they are no longer requested by this modal skin.
- `ui.css` provides fallback geometry; V26 also sizes the member panel and changes
  section heading layout. The new member selectors explicitly beat those rules.
- The old logout visual block in `selected-reworks.css` was removed so shared modal
  presentation has one owner. Logout-specific DOM order remains runtime-owned.
- `mobile-bottom-sheets.css` loads after the skin and retains sheet sizing,
  scroll ownership and grabber behavior; only modal surfaces/fade colors changed.

## Affected consumers

| Family | Blade consumer(s) |
|---|---|
| Confirmation, including public landing | `components/confirm-modal.blade.php` |
| Member create/edit and danger section | `admin/member-modal.blade.php` |
| Administrative scope | `admin/administrators.blade.php` |
| Committee information | `admin/committees.blade.php` |
| Document Request/Offer detail and workflow | `requests/_detail-modal.blade.php` |
| Request intake | `member/requests.blade.php`, `member/my-requests.blade.php` |
| Committee chooser | `member/committee-requests.blade.php`, `member/my-requests.blade.php` |
| Committee Request dossier | Historical `committee-requests/_details.blade.php`; active workspaces now use the portal show views |
| Document detail/upload | `documents/_detail-modal.blade.php`, `documents/_upload-modal.blade.php` |
| Folder create/rename/move/info | `documents/_folder-modals.blade.php`, `documents/_folder-info-modal.blade.php` |
| Legacy guest request detail/roster form | `guest-requests/_results.blade.php`, `guest-requests/roster.blade.php` |
| Help center | `components/help-center.blade.php` |

The affected-consumer table is a historical snapshot from before the request
workspace migration. It is not a claim that deleted legacy detail partials remain
active consumers.

Workspace navigation retains its dedicated geometry. Public contact/request overlays
are separate owners, not shared UIM modal consumers; they were not redesigned.
Committee logos, file/functional icons, password visibility icons, status colors,
mobile grip and overflow-discovery affordances are meaningful and retained.

## Before → after

- Corner SVGs, gradient buttons, 30–32px corners → solid white, flat forest-green
  controls, 16px panel corners and a subtle shadow.
- Oversized centered member hero and 26–30px titles → compact left-aligned 20px
  titles with 36px contextual icons; 16px section headings and 14px body text.
- Inconsistent 400–960px overrides → 440px small confirmations, 600px standard,
  840px detail/member dialogs; short intake/admin forms 560px and chooser 600px.
- Large footer/button dimensions → 12–20px chrome padding and readable 44px controls.
- Document Request's large summary cards → 10px-gap label/value cards with compact
  headings. Title and authoritative status remain visible. Purpose has no forced
  minimum height and retains/wraps its complete text.
- Existing mobile bottom sheets keep header/tab/content/footer ownership; no new
  nested scroller, new event listener or modal runtime was introduced.

## Changed files

Shared styling:

- `public/css/modal-reference.css`
- `public/css/ui.css`
- `public/css/selected-reworks.css`
- `public/css/mobile-bottom-sheets.css`

Guards/fixtures:

- `tests/browser/modal-reference-source.test.mjs`
- `tests/browser/modal-reference.mjs`
- `tests/browser/selected-reworks-source.test.mjs`
- `tests/browser/h4-modal-corrections-source.test.mjs`

Guidance: `AGENTS.md`, `docs/agents/frontend.md`, and this report. The new contract
explicitly supersedes the historical decorative/member dimensions in the guide.

## Offline verification

Final result: **24 source checks PASS, 0 FAIL**; all three synthetic browser
fixtures PASS; five compiled Blade/PHP syntax checks PASS; scoped Pint PASS;
four CSS and two JavaScript syntax checks PASS; `git diff --check` PASS.

- Source guards: modal-reference, selected-reworks, Blade inline slots, H4 modal
  corrections and B4 confirmation copy. Obsolete artwork/size assertions were
  replaced with clean-skin contracts; proof, hidden-state, print and workflow
  guards remain.
- `modal-reference.mjs`: create/edit Member, Document Request, Folder Information,
  Committee dossier, logout and high-risk confirmation at **320, 375, 390, 768,
  1024 and 1440px**. Includes no artwork/network, bounded panels, long Purpose,
  hidden controls, bidirectional focus wrapping, Escape focus return, tabs,
  password visibility and reachable danger controls. Screenshots under
  `/tmp/opencode/modal-reference-*.png`; selected screenshots inspected directly.
- `mobile-bottom-sheets.mjs`: 40 synthetic layouts at 320/375/390/430px, plus
  desktop centering; keyboard-shaped viewport, grabbers, sticky actions, tab
  state, dirty backdrop handling and focus return. Only intercepted synthetic
  form events, never HTTP submissions.
- `verify-modal-source.test.mjs` (despite its name, a synthetic browser fixture):
  long-title/close geometry and tab overflow checks at
  320/390/768/1024/1280/1440px.
- Five vendor-autoload-only Blade/PHP syntax checks: shared modal, confirmation,
  Document Request, Member editor and Folder Information.
- Scoped Pint `--test` passed for the three inspected shared/request Blade files.
  No backend PHP was changed and no unrelated dirty PHP was formatted.
- JavaScript syntax: `uim-confirm.js`, `pages/editor-tabs.js`; four stylesheets
  parsed with PostCSS. `git diff --check` is part of final verification.

Initial checks caught and corrected a V26 heading-specificity collision and the
Document Request close-button inset. Source assertions tied to old colors and
960px widths were updated to the requested visual contract.

## Remaining acceptance

Authenticated rendering with real role/state/data combinations; screen readers;
200% zoom; real iOS/Android keyboard and viewport handling; Safari/Firefox;
manual contrast and high-contrast review across every state; real file preview,
form validation, protected proof and submission outcomes. Offline fixture success
does not certify these or establish WCAG compliance.
