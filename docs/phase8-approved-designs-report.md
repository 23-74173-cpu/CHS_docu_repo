# Approved request cards and confirmation action sheet

3–4 November 2026. Scope: two approved visual concepts only. B3 assignment removal
and B4 password enforcement remain separate pending requirements.

## References and implementation map

- Request cards: original `prototypes/request-card-redesigns.html#design-2`,
  “Structured Information Grid”, `.d2-card` / `.d2-head` / `.d2-body` /
  `.d2-grid` / `.d2-foot` (HTML 2051–2258; CSS 756–891, responsive 1548–1558).
- Confirmation: `#confirmation-redesign`, visible “Concept 3 · Action sheet”,
  `.cm-sample.cm-three` (2885), `.cm-three` styles and interactive
  `.cm-dialog.cm-three` (2944–2977). Centered icon/title/consequence; stacked
  full-width primary then Cancel. No demo actions, notes or password placeholders.
- Queried existing Graphify, then explained both card/shared-modal nodes and
  `public/js/uim-confirm.js`. DR/shared-modal nodes have degree zero; CR has one
  include edge to its existing details partial. Graph does not prove dynamic
  parent consumers. Verified those against actual source:
  `requests/_results`, `committee-requests/_results`, `member/my-requests` include
  their existing DR/CR partials; shared confirmation mounts once in `layouts/base`
  and `uim-alternative`, both loading `css/ui.css` and `js/uim-confirm.js`.
- The graph maps modal open/close, focus, background inertness, scroll lock,
  confirmation state and pending-action owners to the existing public runtime;
  source inspection confirmed those IDs and behavior. Pending-action dispatch and
  confirmation state logic remain unchanged; a focused return-focus fallback is
  documented below.
- No graph regeneration. Initial broad query was truncated; exact explain commands
  identified the relevant nodes. Ambiguous `uim-confirm.js` resolved to its full path.

## Changes

- DR/CR owning partials retain their model bindings, distinct fields/status
  derivation, routes, modal IDs, `@can` and leaf `x-ui.button`/status/avatar/icon
  components. Type/reference/status header, title/description body, bordered labeled
  grid and separate footer follow original Design 2. Four DR / three CR columns
  become two at 760px, with full-width mobile details action. Existing DR due/access
  note and reference are retained; CR assignment/category/source remain explicit.
- Shared confirmation retains IDs/ARIA/Cancel/confirm/X and existing JS behavior.
  Centered icon, title and message; stacked full-width action/Cancel; compact mobile
  sheet at 560px. Danger/warning styling still follows existing runtime variants.
  Eyebrow/context hooks remain nonvisual; no footer branding or password fields.
- Browser verification exposed a pre-existing pointer-dismissal focus issue: the
  account popover closes while Cancel is clicked, hiding the Sign out opener.
  The existing runtime now falls back to that hidden container's visible
  `aria-controls` controller when direct focus restoration fails. Nested-modal
  ownership restrictions remain. No confirmation callback or form behavior changed.
- Removed conflicting portal-only confirmation overrides; `public/css/ui.css`
  owns this shared presentation for portal and public consumers. DR/CR styling is
  scoped by `.request-structured-card`; legacy guest cards and details are untouched.

## Files modified

- `resources/views/requests/_card.blade.php`
- `resources/views/committee-requests/_card.blade.php`
- `resources/views/components/confirm-modal.blade.php`
- `resources/views/layouts/base.blade.php` (only scoped card styles and old confirm overrides)
- `public/css/ui.css` (shared confirmation styles)
- `public/js/uim-confirm.js` (hidden-opener focus restoration only)
- This report and relevant frontend/handoff documentation.

## Browser verification

Existing application at `http://127.0.0.1:8000`, existing `/usr/bin/chromium`,
Playwright CLI; no additional server or dependency installation. Widths:
**390, 768, 899, 900, 901, 1024, 1440px**.

| Role | Populated cards available | Coverage |
| --- | --- | --- |
| CFIM Member | 2 CR, no DR / My Requests | Seven-width queue rendering, grid columns, overflow, detail keyboard open/Escape/focus, confirmation geometry/cancellation |
| CFIM Facilitating Officer | 2 CR, no DR / My Requests | Same |
| President | 1 DR, no CR | Same, authorized pages only |
| Adviser | 1 DR, 2 CR | Same |
| Legacy Admin | 1 DR, 2 CR | Same; additional long-text and accessibility checks |

- 12 role/route combinations × seven widths; all existing visible structured cards
  had expected four DR / three CR desktop columns and two mobile columns, with
  44px detail controls and no page/card horizontal overflow. Seven populated
  role/queue combinations passed detail open/Escape/return focus. Empty states
  are not claimed as populated-card verification.
- 35 role/width confirmation checks passed centered hierarchy, primary-above-Cancel,
  equal-width 44px actions, full-viewport backdrop, focus containment and unlock.
- Default/warning/danger API-opened sheets: both portal and public × three variants
  × seven widths (42 checks). No pending callback supplied: no business action could
  run. Danger remains explicitly red; warning remains distinct. No password input.
- Long card title/unbroken requester probes passed all seven widths for DR and CR.
  These were temporary DOM edits, never stored. Long consequence sheets at 390×500
  scrolled internally without horizontal overflow and remained cancellable.
- Normal-motion Cancel/Escape/X/backdrop tests passed with focus restoration;
  reduced-motion checks passed in the primary matrix. Single-action authorization
  preset retained hidden primary and working Close for all five roles.
- axe WCAG 2 A/AA + 2.1 AA: long-text DR/CR card lists returned zero violations;
  settled, normally animated confirmation sheets returned zero for all five roles
  at 390px. One initial scan during the opacity transition reported contrast;
  reran after explicitly waiting for panel opacity=1, then passed. Axe injection
  used browser-only CSP bypass; functional matrices also ran under normal CSP.
- No page exceptions in the primary five-role matrix or normal-motion checks.
  The existing login inline-script CSP console report remains outside this scope.
  Full screen-reader, forced-colors and cross-browser conformance are not claimed.

### Evidence

Local/private, ephemeral screenshots (not committed):

- `/tmp/opencode/uim-approved-role-*-{requests,committee-requests}-{390,1440}.png`
- `/tmp/opencode/uim-approved-role-*-confirm-390.png`
- `/tmp/opencode/uim-approved-{portal,public}-{default,warning,danger}-{390,1440}.png`
- `/tmp/opencode/uim-approved-final-{requests,committee-requests}-390.png`

Screenshots may show existing application records; do not publish them. Prototype
and scoped pre-edit baseline hashes are retained externally for preservation checks.

## Static/build checks and remaining limits

- Scoped Pint check passed for the four changed Blade files.
- Four changed Blade files compiled and PHP-parsed in memory, without view-cache
  clearing/rebuilding. `node --check public/js/uim-confirm.js` passed.
- `npm run build` passed; optional `fontaine` warning remains, no dependency added.
- `git diff --check` passed at checkpoints. Prototype preservation is hash-checked.
- No database-backed PHPUnit or migrations executed: separate exact guarded-runner
  and reset authorization is still required. No database changes, seeds, content
  submissions, controller/policy/route edits, Git publication or deployment.
- Pending: populated member DR/My Requests and President CR coverage, absent in
  current authorized records. No fixtures were invented to bypass that limitation.
- **B3 assignment removal and B4 current-password enforcement remain separate,
  pending and unimplemented.** These visual sheets do not enforce passwords.
- No rejected V2 cards, detail redesigns, other confirmation concepts or system-wide
  showcase designs were implemented. Previous Phase 8 corrections were preserved.

## Subsequent approval — Legacy Request cards

The client subsequently requested the same card design for Legacy Requests.
`resources/views/guest-requests/_card.blade.php` now reuses the structured header,
body, metadata grid and footer. Its legacy reference/status, requester/email,
PHT submission date, committee, attachments, optional tracking number, eligibility
and Review details action remain intact. One shared CSS selector supplies three
desktop columns; the existing two-column mobile rule applies unchanged.
No workflow, permission, modal or backend changes. This small follow-up has not
been browser-tested; earlier DR/CR evidence does not verify populated legacy cards.
