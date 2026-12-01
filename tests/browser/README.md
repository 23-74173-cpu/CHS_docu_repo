# Browser checks

Playwright checks that need a real rendering engine. Boot scripts use the shared
`bootApp()` helper only through the guarded Unified QA runner
(`scripts/qa/test-browser.sh`, `UIM_UNIFIED_QA=1`) or the explicitly authorized
Phase 2 target. The legacy direct `node tests/browser/<script>.mjs` path is
permanently refused before any database work; it must never reset `chs_uim_test`.
Read-only audits that never call `bootApp()` may still be run directly.

Unified QA resets are refused by the JavaScript helper even with manually
supplied flags; separately approved resets use `scripts/qa/prepare-browser-write.sh`
and its existing lock/preflight safeguards. Offline guard (no database/browser):
`node --test tests/browser/harness-safety-source.test.mjs`.

## sidebar-breakpoint.mjs

Guards sidebar/drawer breakpoint determinism: exactly one breakpoint token
(`min-width:1024px`, shared by the stylesheet and `sidebar.js` via
matchMedia) decides drawer vs rail/expanded, and
`html{scrollbar-gutter:stable}` keeps the layout viewport independent of
content height so pages near the boundary cannot flip modes as fonts/images
load.

- Widths 1023/1024/1025, 5 fresh runs each: identical layout every run, no
  first-paint-vs-settled flash, matchMedia agreeing with the rendered mode,
  drawer parked off-canvas when in drawer mode.
- 1023px is always drawer and 1280px (control) is always desktop rail on
  every platform; 1024/1025 are stability-only because overlay-scrollbar
  platforms resolve them to desktop while classic-scrollbar platforms (with
  the stable gutter) resolve them to drawer. Both outcomes are deterministic
  per machine, which is what the check pins.
- One collapsed-rail run asserts the 72px rail via the pre-paint
  localStorage preference path.

Prerequisites: PHP 8.5, a separately prepared and already-migrated MySQL 8.0
Unified QA target (loopback, private handoff), and node 18+. The scripts install
what's missing on first run — the `playwright` npm
package (pinned exact in `package.json`, never auto-saved elsewhere) and
then the chromium binaries — and reuse them afterwards, so a fresh machine
just works. To pre-install manually:

```sh
npm i --no-save playwright
npx playwright install chromium
# Boot scripts must then go through the guarded runner with a private Unified QA handoff:
scripts/qa/test-browser.sh tests/browser/<script>.mjs
```

The legacy `npm run test:browser*` scripts invoke boot scripts directly and now
refuse before any database work; use the guarded runner instead.

## folder-dms.mjs

Covers the Phase 2–3 secure folder workspace: private committee root
discovery, nested folder creation and breadcrumbs, upload into the current
folder, document movement between folders, explicit Council Shared grants
(view-only versus manage), cross-committee invisibility, and responsive
layouts at 320/390/768/1440 px. It writes evidence screenshots under
`qa-audit/implementation/phase-02-03/screenshots/`.

```sh
scripts/qa/test-browser.sh tests/browser/folder-dms.mjs
```

The script boots an already-migrated disposable Unified QA target. It never
resets a schema, and `chs_uim_test` is permanently protected.

## Running inside Docker

`Dockerfile.browser` bundles the PHP test env with
Node, Playwright, and Chromium, so the suite runs identically anywhere with
only Docker installed:

```sh
docker build -f Dockerfile.browser --tag docu-repo-browser .
docker run --rm docu-repo-browser
```

## loading-errors.mjs

Covers the lazy-loading, error-page, and motion contracts: server-rendered
first paint, single eager hero, lazy images/sections, anchor navigation,
~zero CLS, uploader page-module + end-to-end upload, branded error pages
(404/403/419/429/500, plus 503 maintenance toggled last and lifted in a
`finally`), and reduced-motion disabling animation. Shares the boot helper
in `lib/app-server.mjs` (also used by sidebar-breakpoint.mjs).

If the run is interrupted while the app is in maintenance mode (503 check),
lift it manually: `php artisan up`.

Notes on fidelity: browser `fetch()` always sends `Sec-Fetch-Site:
same-origin`, which the framework accepts in place of a CSRF token, so the
419 check uses the cookie-sharing context request API (no fetch metadata —
like curl/API clients). Live-429 is intentionally not asserted here: this
harness boots with the array cache, where every `serve` request starts
fresh and the throttle can never trip; throttle + countdown are covered by
`tests/Feature/ErrorPagesTest.php` against the real throttle middleware
instead. Browser hero assertions read server-rendered HTML because the demo
hero asset 404s by design (no `/assets` files ship) and the component
removes the broken `<img>` in favor of its fallback panel.
