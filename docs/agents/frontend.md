# Frontend and Design-System Rules

Part of the [agent guide](../../AGENTS.md) (§8 Frontend and Design-System
Rules). Read [AGENTS.md](../../AGENTS.md) first.

- Keep important content/forms server-rendered. Do not move core fetching or
  pagination into a new client state layer.
- Document requests render derived delivery/receipt labels and overdue chips
  using `x-ui.status-badge` (optional escaped `label`). `x-request-workflow-help`
  distinguishes access, operational and external requests. Executive guest
  oversight uses its own allowlisted metadata template, never private modals.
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
  sorting; Documents Workspace keeps its explorer toolbar independent.
- Search and advanced filters on list/report pages use the shared
  `x-ui.explorer-toolbar` shell through `x-ui.filter-card`; preserve the
  existing filter-toggle hooks and form semantics when changing its appearance.
- List/report surfaces render both card and table representations. `x-ui.list-view-toggle`
  marks the root with `data-list-view`/`data-list-view-key`; `public/js/pages/list-view.js`
  remembers the choice per list and re-initializes after `uim:results-updated` fragment
  swaps. Pair it with `x-ui.list-context` so active filters, dates, and the current sort
  remain visible. Table alternatives must not force a `min-width` that creates horizontal
  scrolling at mobile widths.
- Below 1024px the topbar profile chip is hidden; the persistent sidebar shows the
  signed-in identity above Log out, with the profile (or published-site) link. Workspace
  pages have no sidebar and therefore keep the topbar chip.
- Static page descriptions are rendered through the shared
  `x-ui.info-popover` inside `x-page-header`. Keep page titles, actionable
  status/warning text, and imminent workflow restrictions visible; move
  non-critical explanatory prose into the popover. The component owns Escape,
  outside-click, and focus restoration behavior through
  `public/js/pages/info-popover.js`.
- `x-page-header` defaults to the plain, unboxed format across portal pages.
  Keep breadcrumbs, info popovers, and action slots within the shared header;
  opt into a card wrapper only for an explicitly approved exception.
- Horizontal scrollers (`.table-scroll`, tab strips, and file tabs) may contain
  horizontal overscroll only; set `overscroll-behavior-y:auto` so vertical page
  wheel/touch motion continues. Modal vertical panels retain their own scroll.
- The guest-request detail modal is tabbed (`.guest-request-modal` panel +
  `.guest-request-modal-shell` grid, `data-doc-tabs`/`data-doc-tab`/
  `data-doc-panel` handled by `public/js/pages/editor-tabs.js`, the same
  contract as `documents/_detail-modal.blade.php`). Only
  `.guest-request-modal-panel` scrolls (vertical only, no horizontal bar);
  inactive panels are `[hidden]`, so the dialog never resizes or shifts the
  sidebar/page shell. Retain the labeled section headings, `@can` guards,
  private attachment routes, identity scope, and the CADS no-delivery rule.
  Tabs are conditional like the document dialog: `Fulfillment & delivery` only
  for the authorized non-CADS approver, `Review & approval` only when the
  viewer has a review action (`$canReview` mirrors the panel's `@can` guards) —
  a tab never opens empty. Do not move guest actions into the executive
  oversight view.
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
  replace the persistent shell. Folder Locations uses a native `<details>`
  disclosure below 900px (the folder grid stack breakpoint), separate from the
  portal sidebar's 1024px breakpoint; `document-filter.js` owns disclosure
  state across responsive changes and partial folder refreshes. Keep its
  server-rendered `open` fallback for no-JS users.
- Use `data-confirm` / `UIMConfirm` / `UIMModal` for destructive or state-changing
  actions. Never use native `confirm()` or `alert()`.
- The shared modal runtime owns focus, Escape/backdrop, inert backgrounds,
  restoration, nesting, scroll lock, and reduced motion; do not duplicate it.
- The sidebar boundary is 1024px in CSS and `public/js/sidebar.js`; do not add
  competing breakpoints without a concrete requirement.
- Preserve tap targets, labels, focus-visible outlines, keyboard paths, error
  text, and `prefers-reduced-motion`. Test mobile widths for layout/modal work.
- Keep public CMS data email-free through `UimContent` sanitization and its
  published/draft contract.
