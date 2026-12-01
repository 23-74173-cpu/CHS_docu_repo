# Frontend and Design-System Rules

## Expanded H4 A/B conveniences (21 November)

The single authenticated `x-help-center` is mounted in the base layout and opened
from the shared topbar profile dropdown (not the sidebar) through the existing modal owner; preserve compact geometry,
inert/focus/Escape, scroll rails and role-specific guidance. It is documentation,
not an assignment transfer or new permission. The topic directory uses progressive
disclosure: the grid is a labelled `role="group"` of native buttons (not
`role="list"`), and topic panels stay `hidden` until opened. `h4-help-center.mjs`
renders its Blade body with stub roles, not authenticated app data; its vendor-only
renderer supplies a minimal `ManagesLoops` view environment for `@foreach`.

`convenience.js` participates in `UIMPage.init/destroy`. Opt-in
`data-convenience-form` containers cover limited text fields/notes; explicit
`data-character-count` and `data-file-summary` cover standalone fields. Passwords
receive only a modifier-state Caps Lock hint, never a counter or persisted value.
Keep existing described-by/error links and upload/replay ownership. Print only
explicit curated `data-print-target` content, exclude forms/proofs and clipboard
status, clean the transient print root after printing, and never print signed links.
Use escaped `x-ui.copy-reference` with visible value/status, and `x-ui.expiry` for
PHT exact dates plus relative expiry without inferring active access from a date.
Guards: `h4-batch-ab-source.test.mjs`, `h4-convenience.mjs`,
`h4-upload-selection.mjs`, pure `H4ConvenienceBladeTest` (vendor-autoload /
`--no-configuration`, no app/DB). Static modules are exercised directly by fixtures;
Vite success does not validate them. Full evidence: `docs/H4-BATCH-AB-DISPOSITION.md`.

## H4 scroll discovery and keyboard refinements (21 November)

Latest owner correction consolidates **all admin-dashboard help** into one named header
info button (KPI definitions, workload/date caveats and operational audit pagination),
superseding the workload-only placement below. Admin dashboard stat cards opt out through
`showInfo=false`; the shared default stays true for every other page. Desktop workload
and audit cards use equal grid columns/stretch, with natural stacked mobile heights;
optional expiring-share content occupies its own full-width row. Guards:
`dashboard-card-parity.mjs` and `dashboard-refinements-source.test.mjs`.

The dashboard screenshot follow-up supersedes inline help **only for Committee workload**:
its existing info-popover contains explanation and selected period. Other card guidance
stays inline. Admin attention tiles reflow before labels become narrow; phone labels
span below icon/value. `dashboard-refinements.mjs` guards nine widths and help interaction.
The dashboard Audit trail is operational activity, not the security ledger: six-entry
server pages retain existing admin/executive scopes, use `activity_page` and preserve
query parameters plus the card anchor. `DashboardActivityPaginationTest` is pure
vendor-autoload/no-configuration SQL-pretend testing only, not database acceptance.

Shared long dialogs use the lazy `scroll-discovery.js` owner and `scroll-discovery.css`
reserved rail. Preserve its `UIMPage.init/destroy` lifecycle, actual active scroller,
overflow-only visibility, bottom focus transfer and one-shot/reduced-motion behavior.
Confirmation and navigation dialogs remain excluded. Placement and exact evidence are
in [the consolidated H4 audit](../H4-USABILITY-AUDIT.md#scroll-discovery-contract-and-placement-assessment).
`h4-scroll-discovery.mjs` and `mobile-bottom-sheets.mjs` exercise actual runtime behavior offline.
Mobile navbar filter sheets and mobile help adopt the existing `UIMModal` stack through
`adopt/release`: shared inert snapshots/lock and top-only keyboard ownership, while each
sheet keeps its own geometry/state. Preserve original inert values, nested ordering on
responsive changes and desktop release; `h4-overlay-isolation.mjs` guards this offline.
Manual AT acceptance is still H5, not established by synthetic tests. Filter fallback
keyboard handling is used only when the shared owner is unavailable.
Scroll guidance additionally opts in bounded workload help, workflow previews and desktop
Files, using content-specific labels and separate rows. `data-scroll-reserves-space`
means the rail reduces that scroller's viewport; omit it on unconstrained preview hosts.
Keep nested discovery owners independent and mobile Files ordinary-flow/no-cue behavior.
`h4-scroll-regions.mjs` and `h4-targeted-source.test.mjs` guard these placements.
Documents workspace retains its existing paginator, query limits and query-string context
(`h4-document-pagination.test.mjs`). Native transparent file-input focus must outline the
visible dropzone (`h4-upload-focus.mjs`). The dormant public request close button uses
the existing B5 owner, never a new public request opener (`h4-public-close.mjs`).

## Authenticated workspace reference (7 November)
`public/css/workspace-reference.css` loads after selected-reworks/Documents V2 and
before modal-reference, with filemtime versioning. It owns the approved cream/forest
workspace tokens and shared section styling; Documents retains its V2 architecture,
navigation, data hooks and scrolling. Dashboard totals stack through 720px; attention
uses two columns where space permits, one through 360px, with an odd final tile
spanning the row. The existing council mark is the safe watermark fallback; no
committee lookup, authorization or branding data is added.
Source guard: `workspace-reference-source.test.mjs`. Zero-network synthetic browser
fixture: `workspace-reference-offline.mjs` (not authenticated or runtime acceptance).
See [implementation and limits](../workspace-reference-implementation.md).

The subsequent screenshot correction applies the unboxed desktop heading to **both**
dashboards, uses the existing 262px WebP mark at 9% grayscale opacity, and lets dashboard
content fill the main pane. Member identity remains available as an unboxed context
row (superseded below); totals and attention use separate shared KPI groups, with paired document and
activity/roster panels on desktop. Every activity row must use the shared three-child
anatomy: decorative dot, readable `<p>` copy, `<time>`. A two-child member row otherwise
places its text in the 8px dot column. `member-workspace-layout.mjs` reads actual member
row source and checks readable widths/bounded heights, unboxed headings and branding
at seven widths without app/DB/network access; source guards enforce both activity loops.

Latest screenshot approval removes the member dashboard identity/profile strip and
the redundant Upload/View documents/Edit profile toolbar (including its unassigned
fallback and dashboard speed-dial entries). Account-menu Profile and Files workflows
stay unchanged; the contextual empty-state upload action still owns its existing modal.
The shared desktop watermark is now a full square seal up to 460px, not a fixed-height
220px crop; it stays subdued and noninteractive. The workspace source guard enforces
these removals and the uncropped seal geometry.

The latest reference approval moves branding to `.layout > .main::before` in **both**
portal and Files shells: `position:fixed` keeps it visible as content scrolls, with
9% opacity, no pointer events and mobile suppression through 720px. Isolate the outer
`.layout`, **not `.main`**: nested page dialogs must share the sidebar's stacking
context so their backdrops cover navigation. Do not transform the main pane or add
scroll listeners/per-page logo copies. `workspace-modal-layering.mjs` checks nested
modal coverage, viewport centering/bounds and Escape/focus return at five widths in
both shells without app/DB/HTTP. Its layer probe temporarily removes sidebar inertness
to detect actual stacking rather than inert's hit-test suppression.
Opaque cards preserve content contrast. Files' outer canvas/main pane are transparent
to show the shared branding, but cards, Locations and toolbar stay opaque; V2 still
owns its layout and scrollers. All portal Editorial headers now share the unboxed
desktop heading, council eyebrow/gold rule and boxed mobile treatment. Shared
surface/card/person-card/connected-panel/navigation tokens cover every section;
semantic status tones, modal skin, form controls and workflows remain independently
owned. The offline fixture checks eight generic section-header variants and scrolling
in both shells, not authenticated page acceptance.

## Public landing reference treatment
`resources/views/uim-alternative.blade.php` loads the page-only, filemtime-versioned
`public/css/landing-reference.css` after its original styles. The client reference
uses an asymmetric civic field-guide composition: compact display typography, a
council-seal hero, portrait-led adviser/executive hierarchy, alternating committee
chapters, and complete open rosters. Sparse pixel flecks belong only to the seal
composition; do not restore repeated dot grids or generic decorative gradients.
Published identities/photos and recipient hooks remain authoritative. Featured
panels show the complete roster and existing request action; do not hide the primary
roster in a disclosure or duplicate it as a preview. The separate committee directory
and Get started request disclosure retain their existing owners. Contact overlay
submission/focus/retry ownership is unchanged. Layout changes require local browser
checks at desktop, tablet, and phone widths, including reduced motion and overflow.

The 7 November screenshot-fidelity correction uses the shared local
`public/assets/committee-{canvas,portrait-frame,request-art}.svg` artwork for all
three featured committees: layered sage waves/campus foliage, framed portraits
and an illustrated document banner, not a bare wireframe building. Keep member
details in one explicit grid column and their Contact button in column 1 so the
legacy mobile button rule cannot create an implicit column. The focused
`committee-landing-source.test.mjs` and offline `committee-landing.mjs` enforce
artwork reuse, card-content bounds and responsive layout without app/DB access.
Leadership now shares the illustrated canvas and foliage/wave card frames, with
a featured ribboned adviser and compact mobile executive rows. Keep Contact
buttons in normal flow so legacy absolute positioning cannot obscure role badges.
The focused `leadership-landing-source.test.mjs` and offline
`leadership-landing.mjs` guard the artwork, responsive bounds and non-overlap;
they do not verify live published records or contact submissions.

## B5 public form lifecycle
When changing the public contact overlay, its submit lifecycle or the member
committee-request form, follow the B5 contract in
[FRONTEND-CONVENTIONS §7](../FRONTEND-CONVENTIONS.md#b5-public-form-lifecycle).
Keep the overlay's Tab trap/inert/return/scroll ownership, yield Escape to a
shared confirmation above it, and keep one async contact owner. Known 4xx
failures release the B1 guard; unknown outcomes stay guarded with reload-first
copy. Copy says queued, not delivered. Offline enforcement is
`b5-public-contact.mjs` and `b5-public-contact-source.test.mjs`; this is not
authenticated SQA/UAT or a real-write acknowledgement.

The approved contact visual refresh stays scoped to `#contactModal`, with a
5,000-character message counter (the backend limit), retained described-by help,
closed-state inertness, viewport-offset sizing and reduced-motion-safe transitions.
`b5-contact-visual.mjs` checks authored markup/CSS at 1280/768/375/320px without
network writes. Do not change recipient routing, async submission or request-overlay
presentation when editing this visual treatment.

## B4 confirmation risk policy
The shared modal redesign (23 November) supersedes the 7 November decorative
reference and the later oversized member composition below: no green/gold corner
art, waves, ornamental backgrounds or button gradients. Shared panels use white
surfaces, forest-green controls, 16px corners, 20px headings and compact 14px body
text. Size tiers are 440/600/840px; short intake/admin forms use 560px, committee
selection 600px, member create/edit 840px. Document Request keeps title/status,
compact summary cards and content-sized Purpose. `public/css/modal-reference.css`
owns the skin; `ui.css` provides matching size fallbacks. Workspace navigation and
public contact/request overlays retain their geometry/owners. Sheet structure,
functional password icons and file-tab scroll affordances remain intact.

The filemtime-versioned
`public/css/modal-reference.css` after shell/Document styles and on the public
landing page. This changes visual treatment, not the B4 risk policy: native
submission, proof, accurate outcome/
retry copy, H-risk Cancel-first focus/order and logout-only primary-first order
remain owned by the existing runtime. Do not convert toasts to success/error
dialogs or infer successful writes from the reference. Custom public contact/
request overlay owners remain unchanged. `modal-reference-source.test.mjs` and
`modal-reference.mjs` guard source contracts and offline dialog/tab/scroll/focus
presentation; rendered authenticated/security acceptance remains separate.
The current consumer inventory, offline results and remaining manual checks are in
`docs/reports/shared-modal-option-a-redesign.md`. Historical member dimensions and
artwork instructions below are references, not the current shared visual contract.

Mobile system dialogs use `public/css/mobile-bottom-sheets.css` below 640px:
90dvh capped by the visual viewport, a 44×28px grab-to-dismiss control with a
38×4px visible grip, fixed header/tab strips, independently scrolling active
content and sticky actions. The control also closes on tap and uses the shared
dirty-form confirmation path.
The shared runtime keeps position stable during tab changes and virtual-keyboard
resizing; confirmation prompts remain compact. Preserve modal focus, Escape,
background lock and form state. `tests/browser/mobile-bottom-sheets.mjs` covers
synthetic dialogs at 320/375/390/430px with zero app/HTTP/DB access; this is not
rendered authenticated-portal acceptance.

The navbar filter panel joins that sheet below 640px (10 November). It is not a
`.uim-modal`: `filter-toggle.js` keeps owning open/close, clears the popover's
inline `left/top/width/maxHeight` on sheet widths and toggles
`html.uim-filter-sheet-open`, which locks body scroll. The backdrop is
`.ui-filter-card:not([data-collapsed])::before`; a click on it targets the card
itself, which the panel's own click handler treats as dismissal. The grip is
`.filter-collapsible::before`; the `.filter-collapsible-inner` grid scrolls between
sticky heading cells and a sticky Reset/Apply footer. Closing never resets the form,
so no dirty-dismissal prompt is needed. Because these rules out-specify base,
`[data-collapsed] .filter-collapsible` and `.filter-count-summary[hidden]` are
re-declared `display:none` in the sheet block. Desktop (≥640px) keeps the anchored
popover and JS geometry. `tests/browser/mobile-analytics-filter-sheet.mjs` covers
the sheet, the grouped analytics period strip, compact 1/2/6-point column charts and
that pages without a dial reserve no FAB lane; it settles a frame after each `setViewportSize`
because Chromium applies media-dependent styles one frame late.

On the same phone breakpoint the portal result toolbar (`.document-list-head`)
is one wrapping flex line with `align-items:center` and `justify-content:flex-end`.
Request/member list pages now put Grid/List in the search row instead of this
toolbar: the toggle follows the `.header-search` form inside `.page-search-source`,
carries `data-list-view-control="<key>"` from the `controls` prop, and
`public/js/pages/list-view.js` resolves the matching `[data-list-view-key]` root at
click time (one delegated listener survives fragment swaps). The search field keeps
at least half the row on phones; the remaining count/sort stays in `.document-list-head`.
`.document-list-tools` is `display:contents`, so the count (`flex:1 1 auto`,
natural width) and the `x-ui.list-view-toggle` (`order:0`) are items of the same
line and centre on each other exactly; a sort select or primary action is
`order:1`, follows the toggle and wraps beneath it when the row is full. Do not
use `align-items:baseline`: the toggle's buttons are icon-only, their synthesised
baseline is the icon's bottom edge, and the toggle rendered 4px below the count's
centre. Centring the count against a wrapped two-row tools box was also wrong
(26px at 320px), which is why the wrapper has no box of its own. Never restore the
old column/wrapped-tools layout, which pushed the toggle below the count. The
offline guard's toggle fixture is icon-only `<svg class="icon">` buttons like the
real component, and asserts centre alignment (<2px), first-row placement and no
horizontal overflow for the roster, requests, members and my-requests shapes.

The 23 November request-section unification supersedes the request-detail modal
contracts below. Committee Request pages keep the approved Option A Command Center
reference in `chs-uim-committee-request-redesign (1).html`: 1340px centered shell,
288px desktop action rail, white cards, and Progress → Overview → Submitted details →
Supporting files → Discussion → Activity history. Member/Admin workflows remain in
their shared `_actions` partial, including the separate clarification form and every
existing policy/confirmation. Creator draft edit and cancellation retain their current
routes and gates; no request type gains delete or an unsupported state action.

Committee, Document Request/Offer, and committee-scoped Guest Request lists use the
presentation-only `x-request.overview` component. Its card click/title trigger opens a
compact, read-only modal; its plain “View full details” link navigates directly. The
overview never contains workflow forms, tabs, attachment preview, or history. The
shared `request-overview.js` owner ignores nested controls, modifiers and non-primary
clicks, then opens through `UIMModal`; keyboard users use the title button.

Document Request/Offer workspaces use `requests/show` and family-owned `_workspace-actions`.
The page preserves existing decision, receipt, cancellation, grant, preparation,
comment and administrator-recovery gates. Member My Requests remains owner-intersected;
it excludes offers and guest records. Guest Requests use a committee-scoped show route
and retain the existing review, verification, CADS tracking, private attachment,
delivery, revocation and recovery rules. Executive Guest Request oversight remains an
identity-free read-only list with no detail link. Public guest intake, signed receipt,
and private delivery URLs remain separate capability flows and were not restyled as
authenticated workspaces.

Shared primitives are presentation-only: `x-request.overview`, `x-request.progress`,
`x-ui.status-badge`, `x-ui.history-entry`, `x-modal`, and the existing confirmation
runtime. Feature callers still select routes, data, and `@can`/policy abilities; no
shared request component queries models or infers permissions. Source guard:
`request-sections-unified-source.test.mjs`; synthetic overview interaction:
`request-overview-offline.mjs`. These checks do not establish rendered/authenticated
acceptance. Committee-specific details and management evidence remains in
`docs/reports/committee-request-option-a-parity.md` and
`docs/reports/request-management-overview-draft-edit.md`.

Folder Information keeps its own dynamic `data-folder-info-*` owner but uses the shared
modal skin. Member visibility buttons reuse `profile-password.js`; never render or
restore password values.

The approved New-Member composition is a separate create-only layer: `panel-class`
adds `member-create-reference` in create mode only, with a 960px/32px-radius ivory
panel, `new-member-corners.svg`, 64px header icon, 38px title, 54px section icons,
rounded section cards, 44px controls, 148×134 photo preview and centered 158px/260px
footer actions. Required markers exist only on create. The repeated assignment group
label stays present for assistive tech but is visually hidden. Delete/undo removal
keeps a readable "Undo removal" label instead of the icon-only state. V26's
`#memberModal` overrides require the higher-specificity
`.uim-modal#memberModal .uim-modal-panel.member-create-reference` selector; keep
`modal-reference.css` loaded after V26. Edit mode keeps its portal width but now
shares the section rhythm: V26's stacked section heads are overridden with
`#memberModal`-scoped icon-beside-heading rules (56px desktop, 46px mobile), so
both member modes read as the same design.

Edit mode's `.member-danger-section` is a bounded two-column grid
(`minmax(0,1fr) minmax(0,340px)`) that stacks below 760px. It must not be a flex
row: the delete form contains the actor-password component whose percentage-width
input made the form's max-content width exceed the panel, squeezing the danger copy
to a 0px column (character-per-line text and a multi-thousand-pixel panel). Keep
the form `display:grid;min-width:0;max-width:100%` and the copy cell `min-width:0`;
the fixture renders the edit markup (including `<x-actor-password>` structure) and
asserts a readable copy column, bounded form and reachable delete action. All other
dialogs are unchanged.

When changing confirmation copy, risk treatment or modal review, follow the B4
contract in
[FRONTEND-CONVENTIONS §7](../FRONTEND-CONVENTIONS.md#b4-confirmation-risk-policy).
Keep N/I actions unobtrusive, name the target/action/count/expiry for C actions,
and give H actions named consequences with initial Cancel focus. Existing proof
and server authorization remain independent. Offline enforcement is
`b4-confirm-review.mjs` and `b4-copy-source.test.mjs`; this is not authenticated
rendering, real-write or BFCache acceptance.

## B3 page lifecycles and natural actions
When changing portal initialization, workloads, member assignment controls, request
previews, Folder Information or the roster opener, follow the B3 ownership rules in
[FRONTEND-CONVENTIONS §7](../FRONTEND-CONVENTIONS.md#b3-navigation-and-action-ownership).
The offline enforcement is `b3-navigation-runtime.mjs`, `b3-folder-info.mjs`,
`b3-dossier-lifecycle.mjs`, `b3-roster-opener.mjs` and `b3-source.test.mjs`.
Member-editor extraction changes initialization only; the existing assignment and
protected-action guards still apply. No parsed-script execution or new policy gate.

## B2 error recovery
When changing validation recovery, pending-effect warnings or HTTP error rendering,
follow [FRONTEND-CONVENTIONS §7](../FRONTEND-CONVENTIONS.md#7-loading-states-progress-and-connectivity).
The enforcement is `FormRecoveryTest` (vendor-autoload/no-configuration only),
`b2-form-recovery.mjs`, `b2-error-persistence.mjs`,
`b2-documents-unavailable.mjs` and `b2-error-status-source.test.mjs`.
These are offline checks, not authenticated HTTP/storage acceptance. Recovery
metadata is presentation only and does not authorize actions or settle B1 guards.
`ToastBladeTest` compiles/renders the toast offline with vendor autoload and
`--no-configuration`: keep its PHP initialization in one block before markup,
not an inline `@php(...)` followed by a later block.

## Selected three designs (current header/login/logout contract)
- Later client simplification removes portal-header breadcrumbs, decorative
  bottom-right icons and title-header info buttons. Use compact title/subtitle
  with optional guidance inline beneath; keep
  Documents on its own dedicated workspace header. Roster/member card views share framed identity/footer
  surfaces and two-column grids above 720px (one column below); table views and
  actions remain. Workload controls align right on their existing toolbar row; the
  duplicate date-range pill is gone, with the period still in the card help and
  dashboard filters.
- `uim-selected-three-reworks.html` supersedes previous portal header styling:
  `x-page-header` uses a white Editorial Stack card with title and subtitle.
  Page info slots render as inline guidance below the subtitle, without a title
  header button. `x-ui.card` help also renders inline below its section title.
  Props: `title`, `subtitle`, `crumbs` (label/url), `icon`; optional `info` and
  `actions`. Actions render outside the card; page filters remain in the navbar.
  Documents/folders keep the previous branch and workspace; the later
   full V2 redesign now owns Documents presentation without changing routes or policies.
- The latest login image supersedes the old Institutional skin: centered rounded
  ivory/green split card, icon inputs and a static CSS glass illustration, with
  the real form first, responsive stacking and approved logo. Anonymous GET-only
  `login-reference.mjs` and `selected-reworks-source.test.mjs` guard this treatment.
  The client's later correction restores test-account
  buttons only in local/testing when `demo.shortcuts === true`, never production.
  Autofill stays white; no forced autofocus or green focus glow. Neutral keyboard
  focus outlines remain. Modal backdrops are neutral charcoal, not green. Real auth
   fields, CSRF, errors, visibility toggle and Google route stay intact.
  The 7 November replacement reference supersedes the glass illustration: use an
  ivory split card with local `login-campus.svg` watermark and `login-waves.svg`
  green/gold framing. Below 800px, hide the decorative aside and retain the
  single-column form with bottom waves. The icon-only visibility button retains
  its changing accessible label and pressed state. `login-reference-offline.mjs`
  checks five widths, keyboard order, white inputs and visibility with no app/DB
  or live authentication requests; live login acceptance remains separate.
- Only logout uses Focused confirmation (`data-presentation=focused-logout`),
  primary-first DOM/visual order. Other confirmation states reset skin/order;
  shared native form callbacks and modal accessibility remain authoritative.
- `public/css/selected-reworks.css` loads last except for Documents V2 and is versioned, as is the updated
  confirmation runtime. Tests/evidence:
  [selected-three-reworks-report.md](../selected-three-reworks-report.md).

## Latest V26 corrections
- Documents app-navigation and the portal sidebar render `x-sidebar-content`
  with the existing authorized sections, brand, account and logout controls.
  `public/css/sidebar.css` is shared by both shells; Documents still does not
  load portal page styles. Modal focus/ESC remains owned by `uim-confirm.js`;
   folder navigation/content behaviour is preserved by the Documents V2 redesign.
- Request cards stretch within each grid row and pin their footer/action to the
  bottom/right regardless of body length. Due dates remain; the generic
  access/receipt sentence was removed from document-request card footers.
- Operations uses the reference label/bar/right-total layout. The right total is
    pending plus awaiting completion, never the sum of overlapping signals;
    signal detail remains available in help and each row's accessible summary.
    The 7 November client correction makes dashboard Committee Workload bars-only
    and always shows every committee in the existing dashboard scope, including
    zero-work rows. No table/show-all/committee-hiding controls or restoration of
    legacy localStorage visibility settings. Keep date filters and lifecycle
    teardown. `dashboard-workload-source.test.mjs` and `b3-navigation-runtime.mjs`
    guard these contracts offline; Analytics is unchanged.

Part of the [agent guide](../../AGENTS.md) (§8 Frontend and Design-System
Rules). Read [AGENTS.md](../../AGENTS.md) first.

- Keep important content/forms server-rendered. Do not move core fetching or
  pagination into a new client state layer.
- Shared primitive contracts and the current-to-target migration map are in
  [FRONTEND-CONVENTIONS §12](../FRONTEND-CONVENTIONS.md#12-shared-blade-architecture-and-incremental-migration).
  Reuse `x-ui.button` / `x-ui.icon-button` for equivalent native buttons; keep
  anchors, existing badges/cards/empty states and JS owners intact. This first
  batch adds no CSS, scripts, queries or permission logic. `UiPrimitivesTest` and
  the four other focused selections passed; see the [current handoff](../phase8-ui-progress.md)
  for dated browser/CSS evidence, remaining gaps and fresh QA approval requirements.
- Document requests render derived delivery/receipt labels and overdue chips
  using `x-ui.status-badge` (optional escaped `label`). `x-request-workflow-help`
  exposes access, operational and external request explanations as info actions
  in the floating Quick Actions dial; keep that workflow copy out of page headers.
  Executive guest oversight uses its own allowlisted metadata template, never
  private modals.
- Internal document details show the current stage, assigned Committee Member,
  and role-specific actions. New committee-request details show Project Head
  submission, the assigned reviewer, Facilitating Officer decision, next
  responsible role, and post-approval completion; imported and previously
  pending requests keep their recorded workflow labels.
- Guest receipt GET is a no-store/no-referrer confirmation page; only its
  CSRF-protected POST consumes the signed receipt capability. Email visits,
  queued/sent mail and downloads must never render as fulfilled.
- Guest Request submission, tracking assignment, delivery, and activity dates
  display in `Asia/Manila` with a `PHT` label; storage and the application
  timezone remain UTC. `GuestTrackingNumberTest` and `GuestDeliveryTest` guard
  the conversion, including next-day rollover.
- Vite inputs are `resources/css/app.css` and `resources/js/app.js`; Tailwind 4
  uses `@tailwindcss/vite`. The established shell stylesheet is `public/css/ui.css`.
- Every new server-rendered image uses `x-ui.img` with dimensions or a ratio;
  use at most one `priority` image per page and use `x-avatar` for avatars.
- Use `x-ui.lazy-section` for non-critical below-fold panels with a skeleton,
  reserved minimum height, SSR content, and a no-JS fallback.
- `public/js/ui.js` owns lazy sections, image settling, navigation progress,
  connectivity, form loading, dirty forms, and marker-based dynamic modules.
  Page modules live in `public/js/pages/*.js` and must follow the init pattern.
- Section search belongs in the shared topbar on collection/report pages with a
  section-specific label and placeholder; `header-search.js` forwards values
  into that page’s existing filter form so its scope, filters, query state, and
  fragment behavior stay authoritative. Never reuse it for cross-module
  search. The topbar's single Options popover owns page-specific filters and
   sorting. Documents remains excluded from V26 and keeps its independent explorer
   toolbar, Locations drawer, sidebar search, filter form and grid/list controls.
   V2 uses route-scoped `public/css/documents-workspace-v2.css` after shared styles;
   `public/css/documents-workspace.css` remains inactive. Keep Files/search, the real
   bordered search/address bar with breadcrumb path and its attached location ellipsis,
   and far-right Grid/List. The icon-only filter trigger sits immediately before the
   topbar bell and opens the existing View options/filter form; menu positioning and
   Escape focus restoration use that trigger. `x-documents.file-icon`, `folder-card` and
   `folder-menu` share grid/list presentation without substituting authorization.
   Fixed menus are viewport-fitted by `document-filter.js`; Escape restores focus.
   `x-app-shell` renders `layout--workspace` / `workspace-wrap` only for workspace
   mode. Use `documents-page`, `docs-results`, `docs-content`, `docs-grid`,
   `docs-card` and `docs-list` for Documents presentation: do not reintroduce the
   portal `admin-redesign`, `document-card`, `document-list`, `explorer-entries`
   or `document-list-shell` classes. Keep `data-*` hooks as the interaction contract.
   The main folder pane owns desktop scrolling; docs-content must not scroll or
    flex-shrink. Shared With Us reuses the existing folder-browser shared-results
    branch, keeping Files navigation and its location header visible; Queue retains
    the cross-folder layout and loads item menus without a filter form.
    Files primary navigation stays Home, Recent, Starred, Network / Shared, Trash.
    Recent and Starred are explicitly unavailable (pinning is not favorites).
    Network uses member Shared With Us or the accessible admin Council Shared root;
    admin Trash uses the existing archived-document view, while member Trash is
    unavailable. Do not invent aggregate/favorites/history routes for these entries.
   Folder Information and Document Information remain separate. Never clone
   controls or add a second below-heading filter trigger. Source guards are in
   `tests/browser/v26-source-contracts.test.mjs` and
   `tests/browser/documents-workspace-source.test.mjs` (Node, no database).
- Search and advanced filters on list/report pages use the shared
  `x-ui.explorer-toolbar` shell through `x-ui.filter-card`; preserve the
  existing filter-toggle hooks and form semantics when changing its appearance.
- List/report surfaces render both card and table representations. `x-ui.list-view-toggle`
  marks the root with `data-list-view`/`data-list-view-key`; `public/js/pages/list-view.js`
  remembers the choice per list and re-initializes after `uim:results-updated` fragment
  swaps. Pair it with `x-ui.list-context` so active filters, dates, and the current sort
  remain visible. Table alternatives must not force a `min-width` that creates horizontal
  scrolling at mobile widths. The toggle may live outside the root (request lists place it
  after the search field): pass the root key via `:controls` so the component emits
  `data-list-view-control`; never duplicate the control or bind it by DOM proximity. Lists
  that keep the toggle in `.document-list-head` still follow the count-line toolbar
  contract above; extra tools wrap beneath it.
- The topbar account chip remains available across member/admin and workspace
  shells, with a circular avatar, first name on desktop and a compact avatar on
  mobile. Its existing menu owns Profile/Sign out; the sidebar does not duplicate
  the Profile shortcut. Admin Profile is read-only (no new self-edit contract).
- Filter panels dismiss on outside clicks without clearing values. Topbar dropdown
  clicks must bubble so Notifications, Account and existing toolbar popovers close
  one another; keyboard opening uses the same click path. Keep Escape focus return.
  `public/js/ui.js` owns the shared outside-click boundary for filter panels,
  info popovers, topbar menus, explorer/document menus and quick actions so one
  open menu closes another across full loads and partial navigation. Content
   disclosures, chart tables and modal drawers are not transient menus.
   V26 panels have an explicit close control, viewport-clamped fixed positioning
   and a bounded scrolling body. The solid-white navbar must not reintroduce a
   backdrop-filter/transform containing block that offsets these fixed panels.
   Quick Actions/FAB is no longer mounted in the portal shell; keep authorized
   actions in their existing page toolbars and menus.
- KPI groups use `x-ui.stat-grid` + `x-ui.stat-card` everywhere, including member
   and admin dashboards, Analytics and Workflow Authorities. The user's V26
   fidelity approval supersedes the earlier one-row/hide-mobile-icons contract:
   use connected bordered cells, two columns through 900px, and single-column
   phone Analytics groups through 720px. Icons remain visible. Cards retain value,
   label, authorized links and keyboard/touch-accessible per-metric help. Use the
   shared components, not page-specific copied KPI markup.
- Chart and dense-section explanations belong in the `x-ui.card` `info` prop or
  `help` slot, not in always-visible subtitles. Keep legends, selected periods,
  actionable status text and the accessible data table visible.
- `notifications.index` is authenticated and paginated, with all/unread/read
  filters. Read actions only set read_at on the current user's rows; history is
  retained. NotificationLinks permits only same-origin destinations; target
  endpoints still authorize access. Portal partial navigation refreshes the
  existing bell/menu DOM instead of adding another menu. PortalIndicators retains
  its existing 45-second cache freshness contract, not push/live updates.
  Both read actions invalidate the current user's PortalIndicators memo and bell
  cache keys. Presentation components must never substitute or mutate this state.
- Filter counts exclude sort/dir/view selectors and render as labelled text
  inside Options, not unexplained numeric badges beside its icon.
- V26 portal page headers include the prototype's symbol and visible concise
  subtitle. Render optional page guidance inline below the subtitle; do not add
  info buttons to page or section title headers. Keep metric explanations in
  their info controls and chart/card help inline below section titles. Keep page titles, actionable
  status/warning text and imminent workflow restrictions visible. Documents
  keeps its own dedicated workspace presentation (see the Documents workspace
  rules below), not V26. Remaining info controls use Escape, outside-click, and
  focus restoration through `public/js/pages/info-popover.js`.
- `x-page-header` defaults to the plain, unboxed format across portal pages.
  The shared header owns its bottom divider and spacing for both layouts.
  Suppress redundant Dashboard-prefixed breadcrumbs; preserve useful edit paths
  and Documents folder paths. Keep page guidance inline and action slots in
  their established header position; metric explanations retain their info
  controls.
  opt into a card wrapper only for an explicitly approved exception.
- Horizontal scrollers (`.table-scroll`, tab strips, and file tabs) may contain
  horizontal overscroll only; set `overscroll-behavior-y:auto` so vertical page
  wheel/touch motion continues. Modal vertical panels retain their own scroll.
- Guest request review now uses `guest-requests.show` for a committee-scoped full
  workspace. Keep its activity, approval, recipient verification, CADS tracking,
  private attachment, delivery and receipt-capability actions behind their existing
  per-record policies. The compact overview contains none of those forms or files.
  `GuestRequest::oversightFor` remains identity-free and has no detail link; do not
  route executive oversight into the private show view. Public signed receipt and
  delivery URLs remain separate and unchanged.
- The committee picker uses `CommitteeRegistry` entries. Keep the
  `DEMO / UNVERIFIED` warning and badge on demo slots; never present a demo
  slot as an official committee. The member dashboard opens the existing
  authorized request-detail modal from its queue rows.
- Document folders use `resources/views/documents/_folder-browser.blade.php`,
  `_folder-nav.blade.php`, and `_folder-tree-items.blade.php`. Keep stable-ID
  URLs and server-rendered breadcrumbs/counts inside one `.folder-workspace`
  card. Both member and admin Documents use this workspace directly; do not
  render legacy Card/Folders view controls. Member workflow status tabs remain,
  and Shared/queue stay cross-folder lists outside the workspace. Folder
  links are ordinary same-origin navigations owned by
  `public/js/pages/document-filter.js`; they use stable folder IDs and
  server-rendered breadcrumbs, and browser Back/Forward returns to the matching
  folder state. The script handles selection and performs partial refreshes for
  search/filter results; folder navigation itself is a full page load. Folder
  cards and controls must stay at least 44px and must not overflow at 320px.
- Documents routes use the workspace shell flag from `layouts/base.blade.php`:
  only member/admin Documents (and folders) routes omit `#appSidebar` and render
  `#workspaceNavModal`. Its links reuse the role-filtered sections payload from
  the existing portal layouts. Keep `public/js/portal-nav.js` full-navigation
  fallback when crossing `data-uim-shell` boundaries; partial swaps cannot
   replace the persistent shell. The folder workspace stacks through 900px,
   separate from the portal sidebar's 1024px breakpoint; `document-filter.js`
   owns Locations state across responsive changes and partial folder refreshes.
   Exactly 900px uses the native inline `<details>` disclosure. Through 899px,
  document-filter.js reuses that same Locations DOM as a UIMModal drawer; the
  modal runtime owns focus, Escape, inert/scroll lock and focus restoration.
   Desktop (from 901px) restores the existing rail using immediate modal cleanup.
   `.folder-locations` owns desktop overflow; its auto-height inner sidebar stays
   overflow-visible to avoid clipped or competing scroll containers. Keep the
  server-rendered `open` details fallback for no-JS users. Recent/Starred/Network/
  Trash are explicitly unavailable until their data contracts are approved;
  existing pinned folders and archive actions are not substitutes for those APIs.
- Use `data-confirm` / `UIMConfirm` / `UIMModal` for destructive or state-changing
  actions. Never use native `confirm()` or `alert()`.
- `member.my-requests` is a member-only personal index: both request models must
  intersect `visibleTo($user)` with `created_by = $user->id`. Document offers and
  guest records are excluded; never infer ownership from requester email. The
  mixed SQL index is paginated before hydration and uses the existing authorized
  show pages. Operational committee/document queues remain separate.
  `MyRequestsTest` guards ownership, revoked visibility, tabs, filters, pagination,
  reference search, navigation gates and operational queue preservation.
- Document and committee cards share `.request-workspace-card` anatomy (header,
  full-width title/body, metadata, footer). Keep these selectors stronger than the
  generic `.document-card` file-icon layout and retain the 767px mobile override.
  Card and table views share one compact overview instance per record; full-detail
  links are plain anchors.
- Approved original prototype Design 2 adds `.request-structured-card` only to DR/CR
  cards (subsequently extended to Legacy Requests): type/reference/status header,
  bordered four-column DR / three-column CR and legacy metadata grid,
  two columns through 760px. Shared confirmations use Concept 3's centered action
  sheet with stacked primary/Cancel, owned by `public/css/ui.css` (not conflicting
  portal overrides). Hidden menu openers restore focus to their visible controller.
  Review evidence and limits: [approved designs](../phase8-approved-designs-report.md).
- Historical guest review is labelled `Legacy requests` under `Historical work`
  in both portal layouts, with the unchanged `GuestRequest::viewAny` visibility
  gate. Existing guest routes, per-record policies and executive metadata-only
  oversight remain authoritative; this navigation label does not retire intake.
- The shared modal runtime owns focus, Escape/backdrop, inert backgrounds,
  restoration, nesting, scroll lock, and reduced motion; do not duplicate it.
- Client correction contracts (3 November): topbar and sidebar brand links use the
  layout-provided dashboard URL, not inferred permissions. Workspace UIM navigation
  is a left-side drawer using the same role-filtered links; Locations is a separate
  labeled toolbar control below 900px. Open modals release the reserved scrollbar
  gutter to cover the entire viewport; the runtime compensates actual released
  width. Informational request dialogs retain X/Escape, not redundant footer Close
  buttons; confirmation Cancel remains and brand context defaults empty.
- Member document details use `x-document-info-section` native disclosures when
  the viewer has neither review nor decision authority. Operational reviewers and
  admins retain tabs. `editor-tabs.js` owns menu/chip jumps into either presentation.
  File menus remain visible on touch and keyboard, below tile content; the existing
  file module positions popovers within the viewport and owns menu arrow keys.
  Folder archive/delete controls moved into Location actions without changing gates.
- `x-member-assignment-list` shares member card/table presentation; extra assignments
  use a keyboard-operable disclosure rather than tooltip-only metadata. Member
   V26 fidelity restores the reference identity summary for member/admin profiles;
   member identity, committee membership, photo and security controls are retained,
   and admin profiles stay read-only. This presentation supersedes the earlier
   client-correction choice to omit the member hero.
- These presentation contracts have browser/static review evidence in
  [the client correction report](../phase8-client-corrections-report.md), not a
   fresh guarded PHPUnit result. The member editor now uses monotonic row indices
   and visible pending removal/Undo for persisted rows; this is presentation only,
   not password enforcement or persistence acceptance. See
   [Phase 8 implementation results](../reports/PHASE8_IMPLEMENTATION_RESULTS.md) for B3/B4 gates.
- Metric chart native table disclosures replace the sibling visual while open and
  restore it on closing; shared base rules own this state. Committee Request overview
  dialogs render once outside card-only/table-only wrappers so both representations
  can open them; standalone cards retain their overview by default. Source guards:
  `tests/browser/phase8-completion-source.test.mjs`; opt-in local browser checks:
  `tests/browser/phase8-completion.mjs` (no mutation acceptance).
- Request queue cards use the compact read-only `x-request.overview`; their full-
  details anchors navigate directly to policy-scoped show routes. Document Request/
  Offer and Guest Request show pages use family-specific fields/actions in the shared
  page rhythm, not detail tabs. Committee attachments keep the existing independently
  authorized viewer on the full workspace; missing previews stay compact. Imported
  answers/consent evidence remain escaped, and public guest receipt/download capability
  routes remain separate. Do not add guest Edit/Cancel/Delete controls or details links
  to executive identity-free oversight.
- `Phase8WorkspaceUiTest` covers notification ownership, retention, unsafe links,
   admin self-profile, member controls and request workspaces. The post-extraction run
   passed nine methods / 66 assertions; any future rerun needs new approval.
   The current handoff distinguishes completed local browser checks from remaining
   dataset, focus/stress and broader acceptance gaps; compilation alone is not proof.
- The sidebar boundary is 1024px in CSS and `public/js/sidebar.js`; do not add
  competing breakpoints without a concrete requirement.
- Preserve tap targets, labels, focus-visible outlines, keyboard paths, error
  text, and `prefers-reduced-motion`. Test mobile widths for layout/modal work.
- Keep public CMS data email-free through `UimContent` sanitization and its
  published/draft contract.
