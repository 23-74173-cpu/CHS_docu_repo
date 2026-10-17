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
| `--bp-nav: 64rem` | **the only layout breakpoint** (1024px) | nav + sidebar, mirrored in JS `matchMedia("(min-width:1024px)")` |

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
   no per-breakpoint hacks. One-off switches use only the `--bp-nav`
   breakpoint (and match it in JS when behavior must follow).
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
