# Frontend conventions

Latest client correction: portal page headers no longer show breadcrumbs or corner
icons; keep title/subtitle and accessible help in a compact card. Roster/member
card views share framed identity/footer styling, two columns above 720px and one
below. Workload controls align right without removing their existing behavior.

Current header/login/logout approval: [selected three reworks](selected-three-reworks-report.md).
Later client correction: neutral modal backdrops, white login autofill, and restored
test-user buttons only in local/testing with the existing demo flag; no production
shortcuts. This supersedes the initial blanket demo-UI exclusion below.

Portal headers use the shared Editorial Stack component (configurable crumbs/icon,
info, actions outside card); login uses Institutional without demo UI; logout only
uses Focused through the existing CSRF form/modal runtime. Documents keeps its
workspace/header branch; page filters stay in the top navbar. This supersedes
earlier header/confirmation presentation choices, not backend or accessibility rules.

Every new section/component inherits the lazy-loading convention. The guardrail
test (`tests/Feature/FrontendConventionsTest.php`) scans Blade sources and
fails the suite when these are skipped.

## 1. Images: always `<x-ui.img>`

Never write a raw `<img>`. The component enforces the rest:

```blade
<x-ui.img src="/storage/uim/photo.webp" alt="Council photo" :width="800" :height="600" />
```

- `loading="lazy"` + `decoding="async"` by default.
- `width`+`height` (or `ratio="16/9"`) are **required** — the box reserves
  space so late images never shift layout. The component throws in dev if
  neither is given.
- `priority` opts the **single** above-the-fold/LCP image per page into
  `loading="eager"` + `fetchpriority="high"`. Never mark more than one.
- `srcset`/`sizes` for responsive variants when you have them.
- Neutral placeholder background until load, short fade-in, neutral fallback
  block (never a broken-image icon) on error. Pass a `fallback` slot to
  replace the default block with a designed empty state.
- Avatars go through `<x-avatar>`, which renders `<x-ui.img>` with the exact
  pixel box of its CSS size (32/44/80).

## 2. Below-the-fold sections: `<x-ui.lazy-section>`

```blade
<x-ui.lazy-section label="Committee documents" minHeight="16rem">
  <x-slot:skeleton>
    <x-ui.skeleton variant="line" width="30%" />
    <x-ui.skeleton variant="table-row" />
  </x-slot:skeleton>
  ...fully server-rendered content (identical to a normal render)...
</x-ui.lazy-section>
```

- Content stays **fully server-rendered** (SEO + first paint intact); the
  section reveals with a short fade when it nears the viewport
  (IntersectionObserver, 200px root margin).
- `minHeight` reserves shadows/space so the swap does not shift layout.
- Always works without JS via the built-in `<noscript>` fallback, and with
  keyboards/screen readers (`aria-busy` while loading, focus never stolen).
- Fetch mode (`src="/partial"`) exists for same-origin HTML fragments and
  renders an inline "Couldn't load this section — Retry" state on failure
  instead of a full error page. Prefer pre-rendered hydration; do not move
  core data fetching (tables, pagination) to the client.
- Anchor links keep working: the runtime hydrates a lazy section before the
  browser scrolls to `#hash` targets inside it.
- Never wrap critical above-the-fold content or content inside hidden
  containers (modals, closed dropdowns) — observers never fire there.

## 3. Skeletons: `<x-ui.skeleton>`

Variants: `line` | `block` | `avatar` | `card` | `table-row`. Decorative only
(`aria-hidden`); loading status is announced by the owning section's
`aria-busy` / `role="status"`, never by the skeleton. Shimmer disables under
`prefers-reduced-motion`.

## 4. Scripts: `public/js/ui.js` + page modules

- `public/js/ui.js` (deferred module, loaded globally) owns image fade-in,
  lazy-section hydration, anchor handling, and dynamic `import()` of page
  modules. No heavy dependencies.
- Page-specific scripts live in `public/js/pages/*.js` and load **only** on
  pages with their marker (`[data-auto-submit]`, `#dropzone`,
  `#member-rows`). Keep page scripts free of Blade variables — pass config
  through `data-*` attributes instead.
- `defer` (or module, which defers by default) for the rest. No render-
  blocking scripts.

## 5. Fonts

`font-display: swap` everywhere. Google Fonts (Onest) loads **asynchronously**
(`media="print"` + `onload` swap, with a `<noscript>` fallback stylesheet) so
a slow fonts.googleapis.com can never hold first paint hostage — the system
stack in `--font-body` paints immediately and Onest swaps in when ready. Keep
third-party stylesheets off the render-blocking path by default. Do **not**
preload font files that are not shipped — `/assets/fonts/*` are currently
absent (all requests 404 and fall back to the serif/system stacks), so a
preload would only waste a request. Revisit when real font files ship.

## 6. Department logo

The mark lives in exactly one place: `<x-brand-logo>` (fixed sizes `sm`
28px, `md` 40px, `lg` 56px), backed by `public/images/chs-sc-logo-128.png`
(128px UI-chrome derivative of the 262px master
`public/images/chs-sc-logo.png`; the user-provided original
`public/CHS SC LOGO.png` stays untouched and uncommitted). Favicons and the
apple-touch icon are static derivatives (`public/favicon-32x32.png`,
transparent `public/apple-touch-icon.png`, `public/images/icon-192.png`); no
512px set exists because the source is only 262px wide — do not upscale.

```blade
<x-brand-logo size="md" />                  {{-- lazy default --}}
<x-brand-logo size="md" :priority="true" /> {{-- above the fold only --}}
```

The component renders through `<x-ui.img bare>`: fixed square
`width`/`height`, `alt="CHS Student Council logo"`, `object-fit: contain`,
transparent surround with no box, border, clipping, or fade — the circular
artwork sits directly on the surface. (`bare` exists for marks; photos keep
the placeholder behavior.) Keep any adjacent wordmark text ("CHS SC · UIM")
as is. Never redraw, recolor, or stretch the mark; adjust container
size/padding instead. Nothing in the app may render larger than ~87 CSS px
(262px source ÷ 3x density).

## 7. Loading states, progress, and connectivity

- Form submits are guarded globally (`ui.js`): the selected submitter remains
  enabled for native name/value serialization, receives `aria-busy="true"`
  and a spinner, and repeated submissions are blocked. Other enabled associated
  submit buttons are disabled, including controls outside the form.
  The confirm modal's held pass is skipped automatically. An owning handler may
  capture `form._uimSubmitAttempt` during the submit event and dispatch the bubbling
  `uim:submit-safe-to-retry` event on that form with `detail.attempt` set to that
  exact object only after establishing cancellation before dispatch or a definitive no-write failure;
  the guard restores only controls it changed. Unknown outcomes must not emit it.
  Referenced-form confirmations use the same attempt guard; an associated submit
  control remains the native submitter, while other triggers submit without one.
- A confirmation callback may return `local-complete` only after a synchronous,
  local-only operation is finished; this is not a server-success signal. Async
  owners must return their own completion promise instead.
- Uploads (`#dropzone` forms) submit via XHR with real percent progress in
  `#fileHint` plus the `#uploadTrack` progressbar. Success navigates to the
  redirect target. A 422 alone does not prove no write: treat it as an unknown
  outcome and ask the user to check Documents before retrying. A locally verified
  pre-dispatch setup failure restores controls; no uncertain result is replayed.
  Transfer completion is distinct from the server's response.
- B6 does not make creates generally idempotent: rejected-source checks and copy
  provenance now share the upload transaction, but commit/rollback uncertainty
  still requires checking Documents before retrying. Candidate cleanup is allowed
  only after confirmed rollback; copy notifications wait for the outermost commit.
  Account-create copy advises refreshing Members after a lost response because
  the account may already exist. A5 provisioning and DR/contact extensions remain
  deferred. `b6-effect-order-source.test.mjs` and pure `DocumentUploadFailureTest`
  enforce source/fault contracts, not live persistence or delivery acceptance.
- The slim green top progress bar appears for same-origin navigations,
  form submits, and lazy fetches; it is static (never animated) under
  `prefers-reduced-motion` and always hides within 10s.
- Server validation error summaries remain complete and visible until explicitly
  dismissed; notification migration must not flatten or time them out.
- B2 recovery uses `data-form-recovery-scope` on the existing dialog/page and
  `RestoreFormContext` on the web stack. The submitted presentation context must
  match the request path/method; the return must match exactly one rendered form
  by dialog, action, method, field names and nonsecret operation discriminators.
  `_uim_form_recovery` flashes only allowlisted nonsecret input for that return.
  Hidden persisted state, CSRF, passwords/proof and files are never restored.
  `form-errors.js` uses the existing modal/tab owners, moves the single complete
  summary inside the form, links field errors, retains inline descriptions after
  summary dismissal and focuses the first invalid field. It never submits,
  dispatches a safe-to-retry event or changes B1 pending guards.
- Owning controllers set `status_outcome=committed_pending` only from the protected
  service's pending-effects result. Render a persistent warning, not a generic
  Saved/error toast; preserve “Do not repeat this change.”
- 409/413 retain safe status-specific HTML/JSON copy and support references;
  unknown write-side 503 responses advise checking state, not replay. Preserve
  numeric `Retry-After` without using it as proof of safe replay. Documents keeps
  prior results with a persistent unavailable/stale alert on non-OK responses or
  missing fragments; only confirmed server fragments can replace the results.
- Offline (or a failed lazy fetch) raises the global `.ui-net-toast` with a
  Retry action; lazy fetches additionally keep their inline Retry buttons.
- Page-enter is an opacity-only 0.18s fade, disabled under reduced motion.
  Skeleton swaps reserve space (`minHeight`) so replacement never shifts
  layout.

### B3 navigation and action ownership

- Register page modules with both direct-entry loading and `UIMPage.init(scope)`;
  use marker-scoped, idempotent initializers. Member assignments, dashboard and
  analytics workload controls, and embedded request dossiers use this path.
  Parsed HTML scripts stay inert. Never eval or reinsert them to initialize a page.
- Before a portal replacement, `UIMPage.destroy(scope)` releases owned GETs,
  external listeners and preview blobs. The existing `uim:results-updated` event
  releases detached modal ownership. Keep full navigation across shell boundaries
  and preserve any field focus established by B2 recovery.
- Folder Information clears all metadata, links, proof and mutation targets before
  each GET, on failure and on close. Sequence and owner checks reject late or
  detached responses. Its deletion form is server-rendered with `x-actor-password`,
  CSRF and DELETE method; it stays hidden/disabled until the authorized response
  supplies the current target. Affordances mirror the existing `manage` authority
  and non-root service constraint; policies and protected transactions are unchanged.
  Clipboard denial/unavailability must have visible feedback, not an uncaught promise.
- Roster add/update uses the authorized page toolbar in both populated and empty
  states. Keep the existing email+committee upsert and status/deactivation flow;
  never restore a Quick Actions/FAB dependency.

### B4 confirmation risk policy

- Keep one risk policy: **N** navigation/read/metadata/draft/comment/date actions
  open no confirmation; **I** local removals use the existing before-Save Undo;
  **C** state/access/workflow changes name the target, selected action, permitted
  count and expiry; **H** permanent deletion and sensitive scope changes also warn
  about named consequences and start focus on Cancel. Existing proof stays
  independent and is never displayed in the review.
- Opt in with the existing `public/js/uim-confirm.js` attributes: `data-confirm`,
  `data-confirm-if-changed="member|email|restricted"` for delta-only review,
  `data-confirm-review="scope|authorities|member|grant|decision|restriction|roster|email|fields"`,
  `data-confirm-record`, `data-confirm-risk="high"`, `data-confirm-pending` and
  `data-confirm-default-expiry`. Put the record/review marker on the dialog
  ancestor when each inner form should inherit it.
- Review is presentation only. The server still authorizes, validates proof and
  compares persisted state. A changed payload is re-reviewed before dispatch; a
  stale/detached form cannot dispatch. Do not add typed-name/SMS/reauth challenges,
  do not advertise an Undo the server cannot perform, and do not re-enable
  personal-folder restoration (currently unavailable by policy).
- Document archive is named **Archive** wherever it appears. Keep the warning
  variant, history-retention copy and actor proof.
- Enforcement: `tests/browser/b4-confirm-review.mjs` (real Chromium, zero network)
  and `tests/browser/b4-copy-source.test.mjs`. B1's submitter/attempt guards and
  B2's recovery behavior still apply and must not be bypassed.

### B5 public form lifecycle

- Public overlays may keep their own presentation, but must own the same modal
  contract as the shared dialog: Tab/Shift+Tab stay inside the active panel, the
  background is inert, Escape closes only the top owner, focus returns to the
  actual opener, and scroll lock is restored. A shared confirmation opened above
  an overlay must not close the overlay on the same Escape.
- Async public forms have one request owner and one POST. Let the shared B1 guard
  set the busy state, return early when the submit event is already prevented,
  and release known no-write failures with `uim:submit-safe-to-retry`. Treat
  network/timeout/parse/5xx as uncertain: keep the guard closed, offer a reload
  and never resend automatically.
- 422 keeps typed values, links each field error with `aria-invalid` and
  `aria-describedby`, and focuses the first invalid field. Do not persist form
  values in browser storage. Copy may say queued, not delivered or answered.
- The approved contact visual refresh is isolated to `#contactModal`. Keep its
  5,000-character backend limit/counter, readonly dynamic recipient, linked help,
  icon labels and inline decorative SVG. Contact content is inert while closed
  or fading out; its scroller follows visualViewport height/offset without a
  minimum that can exceed a short keyboard viewport. Mobile labels/actions stack,
  and reduced motion removes translation. Do not restyle/revive the request overlay.
- Enforcement: `tests/browser/b5-public-contact.mjs` (extracted runtime block,
  zero network), `tests/browser/b5-public-contact-source.test.mjs` and
  `tests/browser/b5-contact-visual.mjs` (authored markup/CSS, synthetic data).

## 8. Error views: how to add one

Branded error pages live in `resources/views/errors/` on a standalone layout
(no database, session, cache, or composer calls — safe when stores are down):

1. Add `resources/views/errors/<code>.blade.php` containing only
   `@extends('errors.layout')` plus an optional `@section('extra')` for
   page-specific bits (the 429 countdown is the template to copy).
2. Register its title/explanation in the `$titles` map in `bootstrap/app.php`
   (`withExceptions` render closure). Unmapped codes automatically borrow the
   404 (4xx) or 500 (5xx) page **with their true status preserved**, so this
   step is only needed for bespoke copy.
3. Never put record details, stack traces, SQL, paths, or env values in the
   view. Role-aware links come from the handler as plain `$homeUrl` /
   `$primaryUrl` strings — views never call `auth()` themselves.
4. JSON callers automatically get `{message, ref}` with the same text.
5. Add cases to `tests/Feature/ErrorPagesTest.php`: branded title, role-aware
   primary action, ref format, no-leak (404), no-internals with
   `APP_DEBUG=false`.

Reference IDs: generated once per render (`ref`), shown on the page and —
for 5xx — logged server-side with the exception for support correlation.
The 419 view preserves GET targets via `url.intended` (session-backed, best
effort); sign-in then returns there with zero login-flow changes.

## 9. Lazy sections: how to add one

1. Wrap below-the-fold, non-interactive content (never forms, never the hero):
   `<x-ui.lazy-section label="..." minHeight="...">` with an optional
   `<x-slot:skeleton>` (defaults to three skeleton lines).
2. Keep the content fully server-rendered inside — SEO and first paint are
   unaffected; only the *reveal* defers to near-viewport (200px rootMargin).
3. Keep anchor targets working: landmarks (`id`s) stay *outside* the lazy
   wrapper; the runtime hydrates descendant sections before scrolling.
4. For same-origin HTML fragments, `src="/partial"` switches to fetch mode
   with an inline Retry state (announced via `role="status"`). Prefer
   hydration; never move core data fetching (tables, pagination) client-side.

## 10. Performance notes (measured, medians of 3, headless Chromium 1440px)

| Page | LCP before → after | CLS | Bytes before → after | Requests |
|---|---|---|---|---|
| Landing `/` | 416ms → 348ms (H1; font timing dominates) | 0 → 0 | 86,376 → 88,580 (+2.5%) | 7 → 7 |
| Member dashboard | 56ms → 72ms | 0 → 0 | 69,295 → 92,612 (+33%) | 8 → 11 |
| Member documents | 60ms → 72ms | 0 → 0 | 67,604 → 90,237 (+33%) | 8 → 12 |

Method: `node /tmp/perf-check.mjs` pattern (PerformanceObserver LCP +
layout-shift sum + transferSize totals) against `artisan serve` + scratch
sqlite, before (pre-change image) vs after (current code, same DB/seed).
LCP deltas sit inside run-to-run font-timing noise; CLS is 0 throughout.
The byte cost is the deferred, cacheable shared layer (`css/ui.css`,
`js/ui.js`, page modules) funding skeletons, progress, offline handling,
and upload percent — nothing added is render-blocking, and lazy bodies skip
render work until needed. Not preloaded: `/assets/fonts/*` don't ship (all
404), so a font preload would only waste a request — revisit if real font
files land.

## 11. Responsive tokens, breakpoints, and safeguards

Single source of truth: `:root` tokens in `public/css/ui.css` (loaded by
every layout, including the standalone error layout). Page `<style>` blocks
only *consume* these tokens — never re-declare competing scales.

| Token | Value | Use |
|---|---|---|
| `--fs-body` | `clamp(15px, …, 17px)` | default text |
| `--fs-small` | `clamp(13px, …, 14px)` | secondary text |
| `--fs-h1/--h2/--h3` | `clamp(28px→56px / 22px→40px / 18px→26px)` | headings, never fixed px |
| `--fs-eyebrow` | `clamp(11px→13px)` + letter-spacing | uppercase micro-labels only |
| `--leading-body / --leading-head` | `1.5 / 1.15` | line heights |
| `--space-1…16` | 4/8/12/16/24/32/48/64 | spacing scale |
| `--gutter` | `clamp(16px→40px)` | page side padding |
| `--section-y` | `clamp(40px→72px)` | vertical section rhythm |
| `--container / --wide` | `72rem / 80rem` | content max-widths |
| `--sat/--sab/--sal/--sar` | `env(safe-area-inset-*)` | notched phones |
| `--bp-nav: 64rem` | portal navigation boundary (1024px) | nav + sidebar; Documents Locations has a separate 900px boundary |

Global safeguards (also in `ui.css`): `text-size-adjust:100%`,
`overflow-x:clip` on `html`/`body` (clip, not hidden, so sticky keeps
working), `min-width:0` on flex/grid descendants, `overflow-wrap:break-word`
on text runs (reserve `overflow-wrap:anywhere` for unbreakable content — MIME
types, filenames, machine reference tokens, and mail/contact links;
`FrontendConventionsTest::test_overflow_wrap_anywhere_is_reserved_for_unbreakable_tokens`
enforces the allowlist), `max-width:100%;height:auto` on media,
`min-height:100dvh` (not `100vh`) for full-height layouts.

### How to build a responsive component

1. Size text with the `--fs-*` tokens and spacing with `--space-*`; use
   `rem`, never `px`, so 200% text zoom works.
2. Grids: `repeat(auto-fit, minmax(<card-min>, 1fr))` so columns reflow with
   no per-breakpoint hacks. Reuse the owning feature's documented breakpoint;
   portal navigation is 1024px, Documents Locations is 900px. Match CSS and JS.
3. Tap targets ≥ 44px; form fields `font-size ≥ 16px` on mobile (iOS zoom),
   `min-height 44px`, labels above inputs.
4. Tables: contained `overflow-x:auto` scroll region (never the page) or
   stacked label/value cards on small screens.
5. Modals: near-full-width bottom sheets on phones (`<640px`).
6. `ui.css` loads *before* page `<style>` blocks, so overrides of page rules
   must use higher specificity (e.g. a `body`-prefixed selector), never
   `!important`.

## Checklist for new UI work

- [ ] Every new image uses `<x-ui.img>` with dimensions; at most one
      `priority` image per page.
- [ ] Every new below-the-fold section uses `<x-ui.lazy-section>` (+ skeleton,
      `minHeight`, label) with an SSR/noscript fallback.
- [ ] New loading states reuse `<x-ui.skeleton>` variants.
- [ ] New page scripts go in `public/js/pages/` behind a marker, no Blade
      variables inside JS.
- [ ] New async actions reuse the submit guard / XHR-with-fallback pattern
      and surface progress + errors inline, never a full page for partial
       failures.

## 12. Shared Blade architecture and incremental migration

### Audit and implementation gate

Priority 1 passed its five separately authorized focused selections; subsequent
authenticated browser work and two Documents CSS corrections are recorded in the
[current Phase 8 handoff](phase8-ui-progress.md). That evidence is local and
scope-limited, not whole-release or CI acceptance. Priority 2 remains unapproved.

**3 November client correction addendum:** the subsequent client request authorized
scoped header/navigation, request presentation, Documents and profile corrections.
See [the correction report](phase8-client-corrections-report.md) and
[frontend rules](agents/frontend.md) for the superseding presentation contracts,
new `document-info-section` / `member-assignment-list` components and browser
review evidence. The Priority 1 inventory below is historical, not an assertion
that these later files are unchanged. Backend password enforcement and persisted
assignment removal are not covered by that authorization's browser-only evidence.

Keep existing names and asset locations. The target is a small presentation
interface at demonstrated reuse sites, not a parallel component tree. Components
must not query models, infer permissions, choose routes or change workflows.

### Current inventory and ownership

Counts below are static Blade tag sites before this batch, not rendered instance
counts; loops, includes and dynamic components can multiply or obscure consumers.
All components remain under `resources/views/components/` at their current paths.

| Existing component(s) | Principal consumers / owner | Decision |
| --- | --- | --- |
| `app-shell` (2 sites) | member/admin layouts; role-filtered sections and workspace flag | Retain name, slots and DOM IDs |
| `topbar` (1) | app-shell; account/bell controls and persistent menu wiring | Retain; only two native toggles adopt the new icon primitive |
| `page-header` (22) | member/admin collection, profile, task and notification pages | Retain title/subtitle/crumbs/actions/info interface |
| `avatar` (11), `brand-logo` (5) | shell, profile, roster, request/CMS/login/error views | Retain existing photo source and fallback behavior |
| `modal`, `confirm-modal` | document/account dialogs, shared request overviews, base/landing confirmation host | Retain sizing, slots, IDs and shared runtime; request overview stays read-only |
| `request.overview`, `request.progress` | Document Request/Offer, Guest Request, and Committee Request list/workspace presentation | Presentation-only inputs; callers supply authorized data, routes, labels, and family-specific steps |
| `icon` (197) | 55 templates, including actions, badges and navigation | Retain decorative inline SVG owner |
| `toast` (1), `notifications` (1) | app-shell/base flash and notify host | Retain; these are transient feedback, not notification history |
| `quick-actions` (not mounted) | legacy component/source stacks remain unused | V26 excludes launcher/FAB; retain natural page actions |
| `image-picker` (8) | CMS, member editor, profile | Retain field validation/upload/consent wiring |
| `logo-carousel` (1), `logo-placeholder` (2) | public landing/carousel | Retain public-specific presentation |
| `request-workflow-help` (6) | request queues | Retain workflow-specific guidance |
| `ui.card` (42) | 14 templates; cards/sections for all portal roles | Reuse, do not add another card |
| `ui.empty-state` (44) | 25 templates; lists, tables, dialogs | Reuse section/modal/table and sm/md contracts |
| `ui.status-badge` (21) | 13 document/request/guest/task templates | Reuse status mapping and caller-derived escaped label |
| `ui.badge` (3) | member dashboard | Retain; generic badge is not a workflow-status replacement |
| `ui.connected` (8), `ui.tabs` (8), `ui.tab` (20), `ui.tab-panels` (7), `ui.tab-panel` (10) | CMS, analytics, My Requests and document/file panels | Retain link-vs-panel semantics and tab engine markers; request workspaces use page sections |
| `ui.filter-card` (10), `ui.explorer-toolbar` (1) | portal filter forms; explorer-toolbar owned by filter-card | Retain single Options interaction and labelled filter count |
| `ui.list-context` (6), `ui.list-view-toggle` (6) | request/member/roster results | Retain stored view preference and fragment hooks; request lists mount the toggle in the search row via `controls`/`data-list-view-control` |
| `ui.history-entry` (8) | request, guest and document timelines | Retain authorized caller-supplied events |
| `ui.info-popover` (11) | headers, cards, KPI cards and CMS | Retain Escape/outside-click/focus behavior; card/stat consumers pass descriptions |
| `ui.img` (6), `ui.lazy-section` (9), `ui.skeleton` (3) | public/CMS/dashboard/document lists | Retain dimensions, reserved space and optional enhancement |
| `ui.metric-chart` (9) | admin analytics | Retain CSS chart plus accessible data-table presentation |
| `ui.stat-card`, `ui.stat-grid` | dashboards, Analytics, tasks and workflow authorities | V26 connected responsive grids with visible mobile icons (explicit user approval supersedes one-row standard); retain scoped counts/links and per-card help |
| `ui.table-card` (2), `ui.toolbar` (6) | administration, roster and member actions | Retain established wrappers |
| `ui.stat` (0 static sites) | No static tag consumer found | Kept as a thin alias of `ui.stat-card`; absence of static use is not deletion approval |
| `documents.document-grid-card`, `documents.document-grid-view` | Empty files, no static consumers found | Leave untouched; do not mistake these for functioning file-tile modules |

### Current-to-target migration map

| Current presentation | Target / this batch | Later work, separately approved |
| --- | --- | --- |
| Repeated `button.btn` with size/variant/native state | New `x-ui.button`; three request-card detail buttons migrated | Gradually migrate equivalent controls after checking submitter names/values |
| Repeated navigation `button.icon-btn` and decorative icon | New `x-ui.icon-button`; two topbar navigation toggles migrated | Adopt other native icon buttons without changing focus or menu ownership |
| Existing status badges, cards, empty states | Existing `x-ui.status-badge`, `x-ui.card`, `x-ui.empty-state` | Normalize attribute-bag contracts only with dedicated consumer coverage |
| Root shell/header/avatar/menu files | Keep existing paths/names; no `layout/*` duplicates | Priority 2 only after approval |
| Existing modal/confirm/tab owners | Keep existing paths/names; no `ui/modal` or `feedback/confirm-dialog` duplicate | Priority 3 only after approval |
| Raw form fields, filters, validation | Retain current feature views and existing filter-card | Priority 4: first design an explicit field/error interface |
| Committee/document/legacy cards and metadata | Keep feature-owned cards, detail bodies and actions; share only overview/progress presentation | Workflows, fields, routes and permissions stay family-specific; never merge business workflows |
| Document/folder tiles, action menus and navigation | Keep real `documents/_*.blade.php` owners | Priority 5 after private-file/folder scope and action interfaces are proven |

The earlier primitive extraction did not move files or change backend,
authentication, notification-state, storage, role or committee-policy logic.

### Request overview and workspace contract (23 November)

- Committee, Document Request/Offer and committee-scoped Guest Request lists mount
  one `x-request.overview` per visible record. The overview contains escaped summary
  facts and a plain “View full details” anchor; it contains no forms, workflow tabs,
  attachment previews or history.
- Cards use `data-request-card` plus one `data-open-modal` button. The marker-loaded
  `request-overview.js` delegates background clicks and ignores nested controls,
  modifiers, cancelled events and non-primary clicks. Anchors navigate directly.
- Dedicated show routes use the existing `visibleTo` scope and `view` ability. The
  generic overview/progress components receive caller-prepared values; they do not
  query models, select routes or decide permissions.
- Keep workflow forms and data feature-owned. Document Request/Offer actions remain
  under `DocumentRequestPolicy`; Guest Request review/delivery remains under
  `GuestRequestPolicy`; Committee Request uses its existing staged workflow. No new
  Edit/Cancel/Delete controls, policies, states or retention rules are implied.
- Guest executive oversight remains identity-free and has no full-detail link.
  Public intake, signed receipt and delivery-capability routes remain separate from
  the authenticated request workspaces.
- Source contract: `tests/browser/request-sections-unified-source.test.mjs`;
  zero-network overview runtime fixture: `tests/browser/request-overview-offline.mjs`.
  Neither establishes authenticated or rendered application acceptance.

### New primitive contracts

**`x-ui.button`** renders exactly one native `<button>`, no wrapper, link mode or
event listener. Props:

- `type`: `button` (default), `submit`, `reset`. Forms explicitly opt into submit.
- `variant`: `plain` (default), `primary`, `outline`, `quiet`, `ghost`, `danger`,
  `danger-solid`, mapped only to existing `.btn-*` classes.
- `size`: `md` (default) or `sm` (existing `.btn-small`); no new CSS scale.
- `disabled`, `loading`: bound booleans. Loading adds existing `is-loading`,
  `aria-busy=true`, and native disabled. The slot remains labelled; no automatic
  text replacement or new spinner/runtime. Existing form JS still owns live state.
- Default slot: caller-owned label and decorative icons. Escape dynamic text with
  `{{ }}`; never pass unsanitized raw HTML.
- Attribute bag: merges classes and forwards IDs, name/value, form attributes,
  ARIA and `data-*`. Type/disabled/busy are owned by their props.

**`x-ui.icon-button`** renders one native `.icon-btn` button and the existing
decorative `x-icon`. Required nonempty string props: `icon`, `label`. Optional
`type`, `disabled`, `loading` behave as above. `label` owns `aria-label`; an
optional `title` passes through when a tooltip is useful. No extra slot or link
mode. Existing 44px CSS/focus/reduced-motion rules remain authoritative.

Unknown variants/types/sizes and missing icon labels fail explicitly, not via
invented CSS or silent fallbacks. Neither primitive decides authorization; keep
`@can` and route selection at its feature caller. Native anchors remain anchors.

```blade
@can('view', $req)
  <x-ui.button size="sm" class="request-card-detail"
    data-open-modal="reqModal-{{ $req->id }}" aria-haspopup="dialog"
    aria-label="Open details for DR-{{ $req->id }}">
    Open details<x-icon name="chevron-right" />
  </x-ui.button>
@endcan

<x-ui.button type="submit" variant="primary" :disabled="$cannotSave">Save</x-ui.button>
<x-ui.icon-button icon="menu" label="Collapse sidebar" id="sidebarToggle"
  aria-expanded="true" aria-controls="appSidebar" />
```

### Shared interface conventions and remaining duplication

- Public Blade tags use existing kebab-case names; named props use Laravel's
  kebab-case attribute syntax. Use one multiline PHP initialization block before
  markup; mixing inline PHP directives before a later block caused the prior
  topbar initialization failure.
- Use slots for caller-owned content/actions; avoid booleans selecting unrelated
  workflows. Preserve existing component compatibility rather than adding aliases
  for the proposed folder taxonomy.
- New primitives use one merged class attribute. Existing `ui.card`, `ui.badge`
  and `ui.empty-state` mix fixed attributes with raw bags; `ui.status-badge` does
  not currently forward attributes. These differences are documented, not changed
  globally here. `ui.badge` currently implements muted/default only despite its
  older comment mentioning other tones; do not assume those variants exist.
- Request-card headers/metadata/footers, modal tab markup, field/error markup,
  document/folder actions and role-filtered layout arrays still repeat. They are
  deliberate deferred seams until their data and authorization inputs are explicit.
- CSS remains in `public/css/ui.css` plus the existing base-layout overrides.
  Tokens/scales overlap in these historical layers. Moving/consolidating them is
  not part of primitive extraction and requires visual comparison first.
- `public/js/ui.js` owns marker-based modules and `UIMPage.init(scope)` after swaps;
  module ready flags prevent duplicate binding. Request overview uses one
  marker-loaded delegated listener, not per-card handlers.
  `portal-nav.js` keeps the persistent shell and refreshes existing bell/menu DOM;
  full navigation is required across shell boundaries. `uim-confirm.js` owns all
  modal stacks/focus/inert/scroll cleanup; `editor-tabs.js` owns tab keyboard state;
  `document-filter.js` owns the one Locations navigation/drawer and file context.
  Layout is single-column through 900px and two-column from 901px; drawer CSS/JS
  activates through 899px, leaving inline Locations at exactly 900px. Desktop
  `.folder-locations` owns scrolling; its inner sidebar is not another scroller.
- Notification history/read-state invalidation remains in NotificationController
  and PortalIndicators, never in a notification-item primitive. Guest redirects
  remain `/login` for member/admin paths and `/` for other protected paths.

### Database-free verification for this batch

- Scoped Pint check and PHP syntax passed for `UiPrimitivesTest.php`.
- In-memory Blade compilation and compiled-PHP syntax passed for both new
  primitives and all four modified consumer templates. Compilation did not
  clear or rebuild the application's view cache.
- Isolated presentation renders checked native controls, forwarded submitter and
  navigation attributes, escaped labels, disabled/loading states and rejected
  invalid contracts, without application bootstrap, HTTP, database or PHPUnit.
- Exact consumer-diff inspection confirmed only five leaf controls changed;
  their original surrounding markup, authorization and initialization remain.
- Whitespace checks and duplicate primitive inspection passed. No CSS/JS files
  changed. The recorded worktree baseline confirmed the exact ten-file scope,
  unrelated-file preservation and an unchanged PHPUnit result-cache hash.
- These are static/presentation checks, not browser or application runtime
  acceptance. No existing knowledge graph was present to refresh.

### Regression selections — completed focused scope; reruns require approval

The new `UiPrimitivesTest` has **8 methods**, covering native type, attribute and
submitter forwarding, loading/disabled state, escaping, icon labels/navigation
hooks and invalid contracts. It inherits the existing guarded Feature test base.
Even these rendering tests require the disposable runner; do not run PHPUnit
directly or infer permission from their presentation-only contents.

The selections below passed in separate authorized successful runs (the My
Requests pair required a separately authorized rerun after a test-only fixture
length correction). Every future command requires a new approval and fresh
independent safety checks for **127.0.0.1:3313/test_uim_qa_phpunit**, the private
handoff, container/live identity, grants, uncached configuration and mandatory
nonblocking exclusive lock. Execute sequentially; stop on failure, no retries.

```bash
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/UiPrimitivesTest.php
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/Phase8WorkspaceUiTest.php
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/MyRequestsTest.php --filter '::(test_all_requests_contains_only_owned_visible_records_and_their_real_dialogs|test_cards_share_readable_structure_and_keep_existing_view_hooks)(\s|$)'
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/GuestReviewTest.php --filter '::test_index_filter_bar_and_scannable_cards(\s|$)'
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/DocumentsWorkspaceShellTest.php --filter '::test_workspace_shell_contract_keeps_navigation_bound_to_existing_sections(\s|$)'
```

Successful selections total **21 methods / 148 assertions**; see the handoff for
the assertion breakdown, failed fixture-run history and browser evidence/gaps.
`DocumentsWorkspaceShellTest`'s selected method checks source contracts, not
rendered responsiveness. Future browser/fixture/server/reset operations need
their own explicit authorization; existing demo-login approval is historical,
not standing permission to mutate data. Compilation never proves interaction.
