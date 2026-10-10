# Browser checks

Playwright checks that need a real rendering engine. They boot their own
scratch environment (temporary sqlite database, seeded user, `artisan serve`
on a loopback port), so they never touch your dev database or `.env`.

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

Prerequisites: PHP 8.5 with pdo_sqlite, node 18+, a resolvable `playwright`
package and installed chromium browsers:

```sh
npm i --no-save playwright
npx playwright install chromium
npm run test:browser
```
