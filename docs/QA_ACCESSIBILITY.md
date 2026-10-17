# Accessibility & Responsive QA (P3-10)

> Status split.
>
> - **Automated, non-destructive checks: PASSED** (2026-10-17) against an
>   isolated MySQL 8.0 container — see "Automated run".
> - **Manual assistive technology (NVDA / VoiceOver / TalkBack), 400 % zoom,
>   and real iOS/Android device results: NOT VERIFIED.** No screen reader,
>   physical device, or human tester was available in this environment. Use the
>   checklist in "Manual checklist" and record real observations before claiming
>   a pass.

## Automated run

`tests/browser/accessibility-responsive.mjs` boots one scratch app through the
shared Playwright helper, seeds one admin and one member, and walks
representative public, member, and admin pages at three viewports. It never
touches `chs_uim` or the shared `chs_uim_test`; run it against the isolated
container:

```bash
BROWSER_DB_HOST=127.0.0.1 BROWSER_DB_PORT=3406 \
BROWSER_DB_USERNAME=chs_test BROWSER_DB_PASSWORD=chs_test \
node tests/browser/accessibility-responsive.mjs
```

Surfaces walked at **360×800**, **768×1024**, and **1440×900**:

- public: `/`, `/login`
- member: `/member/dashboard`, `/member/documents`, `/member/requests`,
  `/member/guest-requests`
- admin: `/admin/dashboard`, `/admin/analytics`, `/admin/documents`,
  `/admin/requests`, `/admin/content`

Hard assertions (the run fails when violated):

| Invariant | Result |
| --------- | ------ |
| No horizontal overflow (`scrollWidth ≤ viewport + 1`) at all 3 viewports, 11 pages each | PASS (33/33 rows; worst case 10 px of slack) |
| Every visible interactive element has an accessible name | PASS (0 unnamed of 976 checked) |
| Every `<img>` declares an `alt` attribute | PASS (0 missing) |
| `prefers-reduced-motion: reduce` is reported and no animation runs | PASS (`mediaMatches=true`, `runningAnimations=0`) |
| Keyboard reaches focusable elements with a visible focus indicator (`/` and `/login`) | PASS (12/12 and 10/10 focus-visible) |

## Already automated in the PHP suite

These guard the same surface and run in the normal suite:

- `tests/Feature/FrontendConventionsTest.php` — image dimensions/lazy loading,
  one priority image per page, non-blocking fonts, lazy panels, portal palette
  scoping, `overflow-wrap` allow-list (P3-06).
- `tests/Feature/LoadingEffectsTest.php`
  (`test_reduced_motion_covers_new_effects`) — reduced-motion coverage for the
  shared effects.
- `tests/Feature/LazyLoadingTest.php` — lazy sections render skeletons and
  hydrate with `noscript`/`aria-busy`.

## Manual checklist (NOT VERIFIED here)

Run each item on a real desktop and a real phone and record the observation and
date. Do not mark an item passed from the automated run above.

### Screen reader

- [ ] Landmarks/regions are announced (`banner`, `navigation`, `main`).
- [ ] Heading order is logical (one `h1`, no skipped levels) on the landing,
      dashboard, documents, and guest queue.
- [ ] Every form field (login, contact, document request, guest action) is
      announced with its label and required state; errors are announced.
- [ ] The topbar bell count and toast messages are announced (live region).
- [ ] The confirm/dialog (`public/js/uim-confirm.js`) is announced as a dialog,
      focus moves inside, and is restored to the trigger on close.

### Keyboard only (no mouse)

- [ ] Complete login → open a modal → `Esc` closes → focus returns to the
      trigger.
- [ ] Tab order follows reading order; no focus traps outside modals.
- [ ] `ARIA` tablists (editor tabs) respond to arrow keys.
- [ ] Every icon-only control has a visible, discoverable focus ring.

### 400 % zoom / 320 px reflow (WCAG 1.4.10)

- [ ] At 400 % zoom and at 320 px width there is no horizontal scroll and no
      clipped or overlapping content; all controls remain operable.

### Assistive tech on real devices

- [ ] iOS VoiceOver and Android TalkBack: login, member documents, and guest
      receipt are usable end to end.

### Forced colors / contrast

- [ ] Pages render under forced-colors/high-contrast mode.
- [ ] Text and essential controls meet WCAG AA contrast (4.5:1 text, 3:1 UI).

### Forms

- [ ] Submitting the contact form and login with invalid/empty values shows
      inline errors tied to the fields, and focus moves to the first error.

## Recording template

| Item | Platform / AT | Date | Observation | Status |
| ---- | ------------- | ---- | ----------- | ------ |
| Keyboard modal trap/restore | — | — | _not run_ | NOT VERIFIED |
| NVDA / Firefox | — | — | _not run_ | NOT VERIFIED |
| VoiceOver / Safari (macOS) | — | — | _not run_ | NOT VERIFIED |
| VoiceOver / iOS | — | — | _not run_ | NOT VERIFIED |
| TalkBack / Android | — | — | _not run_ | NOT VERIFIED |
| 400 % zoom / 320 px reflow | — | — | _not run_ | NOT VERIFIED |
| Forced colors | — | — | _not run_ | NOT VERIFIED |
| Contact/login error announcement | — | — | _not run_ | NOT VERIFIED |
