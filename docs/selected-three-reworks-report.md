# Selected three reworks

## Latest login reference — 6 November 2026

The newly supplied login image supersedes this report's original login-gallery
skin and pixel comparisons, not the header/logout references or auth safeguards.
See [current progress](uim-remaining-work-progress.md#login-image-reference-redesign--6-november-2026)
for scope and anonymous GET-only verification. The old authenticated audit remains gated.

## Subsequent client correction
- Removed the duplicate date-range pill from the dashboard Operations/Committee
  workload card at the client's request. The same selected period remains in the
  card help and the dashboard filters; no data or controls changed.
- Latest header/people correction: removed portal header breadcrumbs and
  bottom-right decorative icons, replacing the fixed-height stack with a compact
  title/subtitle/help card. Legacy props remain accepted; Documents stays unchanged.
- Workload view/all-committee controls are compact outlined controls, right-aligned
  on their existing toolbar row. No runtime, period, filters or help removed.
- Council roster and member cards now share framed header, avatar/identity and
  metadata/action footer styling. Card-view grids use two columns above 720px and
  one below; table view, status, assignment disclosure, pagination and edit routes
  remain unchanged. Files: `components/page-header.blade.php`,
  `admin/members.blade.php`, `guest-requests/roster.blade.php` and
  `public/css/selected-reworks.css` (views under `resources/views/`).
- Modal backdrops now use neutral charcoal instead of green.
- Login autofill is painted white (including Show/Hide); removed the green focus
  glow and forced autofocus, retaining a neutral keyboard-focus outline.
- Restored the existing CSRF-protected test-user buttons below the login columns,
  exclusively for local/testing with `demo.shortcuts === true`. No production UI
  or backend guard was changed. This supersedes the initial no-demo-UI decision.
- Updated source/presentation expectations and scoped browser token selectors to
  the credential form now that test forms are present. Earlier browser evidence
  below predates this correction; no browser or database-backed rerun performed.
- Correction checks: 18 source tests passed, Blade/JavaScript syntax checks,
  scoped Pint and `git diff --check` passed. Browser-managed autofill appearance
  still needs confirmation in the user's browser.

Scope: `uim-selected-three-reworks.html` and
`docs/archive/historical-docs/OPENCODE_UIM_THREE_SELECTED_REWORKS.md`. Preserve unrelated dirty work.
No backend, route, policy, database, configuration or dependency changes.

## Mapping and batches
- [x] A: `components/page-header.blade.php` → Editorial Stack; preserve the
  Documents branch, existing title/subtitle, breadcrumb/info and page actions.
- [x] B: `auth/login.blade.php` → Institutional; retain the actual login POST,
  CSRF, errors, Google destination and password toggle; remove demo shortcut UI.
- [x] C: `uim-confirm.js` / `components/topbar.blade.php` → logout-only Focused
  presentation using the existing confirmation form callback and modal runtime.
- [x] Focused safe verification and remaining discrepancies.

Shared styles: versioned `public/css/selected-reworks.css`, loaded after the
legacy inline/V26 layers. No page filters inside the header, Quick Actions,
prototype stubs or folder-workspace changes.

Auth boundary inspected: guest GET/POST `/login` and Google routes; authenticated
POST `/admin/logout` and `/member/logout`. Existing `LoginController` and
`AccountSession` remain unchanged. The shared confirmation holds submission until
confirmed, then resubmits the original CSRF-protected form.

Database-backed tests/reset remain unapproved. Browser checks must not invoke the
stock destructive browser harness or submit content-changing forms.

## Changed files — 4 November 2026

| File | This request's changes |
| --- | --- |
| `resources/views/components/page-header.blade.php` | Editorial Stack card. Props: title, subtitle, crumbs (label/url), icon; optional info/actions. Contextual Lucide defaults; actions outside card. Documents retains old branch. |
| `resources/views/auth/login.blade.php` | Institutional split screen, approved seal, real form first, mobile stacking, green illustration. Preserved POST/CSRF, old email, required fields, password toggle, Google and errors/other-device notices; associated errors with form. Removed demo picker in all environments. |
| `resources/views/components/topbar.blade.php` | Consistent “Log out” wording; same form, action, CSRF and menu hooks. |
| `public/js/uim-confirm.js` | Set/reset logout-only presentation; primary-first DOM/tab order for logout, original order restored for other states. Existing native submission callback, double-submit guard, focus/ESC/inert/scroll runtime retained. |
| `public/css/selected-reworks.css` (new) | Three selected designs only; late, scoped selectors, reference breakpoints. No dependencies/inline page-specific CSS. |
| `resources/views/layouts/base.blade.php` | Last-loaded versioned stylesheet and versioned confirmation runtime. |
| `tests/browser/selected-reworks-source.test.mjs` (new) | Four database-free source guards for scope, secure forms/no demo UI, logout skin and asset ordering. |
| `tests/browser/selected-reworks.mjs` (new) | Opt-in local audit against selected reference: styles, responsive layouts, keyboard, errors, filters and intercepted native logout POST. Never boots/resets/seeds. |
| `tests/browser/v26-visual-parity.mjs` | Heading comparison uses newly approved reference; existing comparisons retained. Test-session setup uses pre-existing gated local endpoint, not removed UI buttons. |
| `tests/browser/metrics-popovers.mjs` | Same test-session setup adjustment; existing roles/assertions/write guard retained. Syntax checked, not rerun. |
| `tests/Feature/DemoLoginTest.php` | Replace obsolete demo-picker expectation with no-picker assertions even when local endpoint flag is on. Password non-disclosure and all backend tests retained. Not executed: uses RefreshDatabase. |
| `AGENTS.md`, `docs/agents/frontend.md`, `docs/FRONTEND-CONVENTIONS.md`, `docs/phase8-ui-progress.md` | Record superseding header/login/logout visual contract and verification limits. |
| `docs/selected-three-reworks-report.md` (new) | Mapping, batch plan, evidence and limits. |

Whole-file Git diffs contain prior work; this table identifies only this request's
edits. No routes/controllers/policies/auth providers/session services/configuration
or Documents files were edited. The local-only demo endpoint was not introduced
or enabled; it remains an existing gated backend feature, not login UI.

## Verification

- The initial three source tests failed on the missing designs before implementation.
  Final `node --test tests/browser/selected-reworks-source.test.mjs
  tests/browser/v26-source-contracts.test.mjs`: **17 passed** (4 new + 13 existing).
- `UIM_SELECTED_BROWSER_APPROVED=1 node tests/browser/selected-reworks.mjs`:
  **28 login/role/page/width views, 380 selected property matches, 0 page errors**.
  Widths: 390/768/1024/1440. Adviser: dashboard, Analytics, Members. CFIM Member:
  dashboard, My Requests, Profile. Eight logout checks supplement these views.
  Desktop/mobile screenshots inspected against reference.
- Checked real login POST/CSRF/Google destination, no demo/FAB UI, Show/Hide/ARIA,
  empty-input server validation errors; header help keyboard/Escape/focus/bounds;
  top-navbar filter opening/Escape/bounds; no duplicate header/main filters or overflow.
- Logout: initial focus, primary→Cancel→close tab sequence/wrap, Escape/Cancel
  with **zero POSTs**, focus return, explicit confirmation producing **one POST
  to the existing role logout route with CSRF**. Final request intercepted with
  204 to avoid session termination. A later danger dialog restored default skin/order.
- `UIM_V26_BROWSER_APPROVED=1 node tests/browser/v26-visual-parity.mjs`:
  **434 properties, 0 mismatches/page errors**, seven widths
  (390/768/899/900/901/1024/1440). Existing KPI, requests, tabs, filters/help and
  sidebar assertions retained. First updated-reference run exposed a legacy extra
  heading font fallback; scoped CSS was corrected rather than relaxing assertions.
- `/tmp/opencode/selected-reworks-blade-check.php`: four changed Blade sources
  compiled in memory and PHP-parsed; no cache/reset command.
- Scoped `vendor/bin/pint --test` on those Blade sources and `DemoLoginTest.php`:
  passed. No broad formatting of unrelated dirty work.
- `node --check` on changed runtime and three relevant browser scripts,
  `php -l tests/Feature/DemoLoginTest.php`, `git diff --check`: passed.

Local ephemeral evidence (not committed):
`/tmp/opencode/selected-reworks-A3bkrI/report.json` with app/reference screenshots;
`/tmp/opencode/v26-parity-lYr1Qk/report.json` with related regression captures.

## Adaptations and remaining limits

- Approved seal and Lucide replace placeholder SC/glyphs. Existing titles/data and
  role-dependent controls remain. This is component-reference fidelity, not whole-page
  pixel equality. Login fills the real viewport rather than the preview frame.
- Retain 44px interactive targets, visible keyboard focus, stable scrollbar gutter,
  current navigation breakpoint. Info chrome is 32px within a 44px target.
- Documents keeps its workspace/navigation/folder sidebar and old header branch.
  Source guards passed; Documents was not navigated in this audit to avoid possible
  root provisioning writes. No Quick Actions/FAB or demo picker introduced.
- Google OAuth round-trip, real-password sign-in, actual logout/session invalidation,
  database-backed auth tests and the broader metrics harness were not rerun. The
  inspected controllers/routes are unchanged. Browser setup used previously approved
  existing fictional local accounts; no credentials were read/printed.
- Database PHPUnit requires separate exact-selection/reset approval. No resets,
  migrations, seeds, content writes, database suite, dependency install, build,
  commit, push or deployment. Direct public assets need no Vite bundle change.
- Screen-reader/zoom/forced-colors, physical devices and non-Chromium acceptance
  remain unverified; client visual sign-off and backend security acceptance are separate.
