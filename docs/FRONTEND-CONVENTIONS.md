# Frontend conventions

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

`font-display: swap` everywhere. Google Fonts (Onest) stays a render-blocking
stylesheet; local display faces load with swap. Do **not** preload font files
that are not shipped — `/assets/fonts/*` are currently absent (all requests
404 and fall back to the serif/system stacks), so a preload would only waste
a request. Revisit when real font files ship.

## 6. Loading states, progress, and connectivity

- Form submits are guarded globally (`ui.js`): the submitter disables,
  gets `aria-busy="true"` and a spinner, and double submits are blocked.
  The confirm modal's held pass is skipped automatically. Never re-enable
  buttons by hand except on XHR fallback paths (see uploader).
- Uploads (`#dropzone` forms) submit via XHR with real percent progress in
  `#fileHint` plus the `#uploadTrack` progressbar. Success navigates to the
  redirect target; 422 renders inline errors; anything else falls back to a
  normal submit so server flows stay canonical.
- The slim green top progress bar appears for same-origin navigations,
  form submits, and lazy fetches; it is static (never animated) under
  `prefers-reduced-motion` and always hides within 10s.
- Offline (or a failed lazy fetch) raises the global `.ui-net-toast` with a
  Retry action; lazy fetches additionally keep their inline Retry buttons.
- Page-enter is an opacity-only 0.18s fade, disabled under reduced motion.
  Skeleton swaps reserve space (`minHeight`) so replacement never shifts
  layout.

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
