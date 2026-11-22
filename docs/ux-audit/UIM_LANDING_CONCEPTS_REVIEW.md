# CHS SC · UIM — two independent landing-page concepts

**Design prototypes only. Neither concept is integrated into Laravel.**

## Open the experiences

| | Prototype | Creative direction |
|---|---|---|
| **A** | [uim-landing-concept-a.html](../../uim-landing-concept-a.html) | **Care, connected.** Cobalt editorial collage, oversized compressed/italic type, asymmetric portrait triptych, continuous scroll narrative. |
| **B** | [uim-landing-concept-b.html](../../uim-landing-concept-b.html) | **The Council, in full view.** Architectural exhibition, lavender institutional rail, citron specimen labels, outlined display type, five navigable rooms. |

Double-click either HTML file. No build, Laravel server, CDN, remote font or API is
needed for the prototype. Keep `uim-landing-assets/` and the existing `public/assets/`
beside the HTML files. They are independently runnable pages, not a theme toggle.

Optional restricted preview server:

```sh
python3 uim-landing-assets/preview.py
```

- A: http://127.0.0.1:8766/uim-landing-concept-a.html
- B: http://127.0.0.1:8766/uim-landing-concept-b.html

This localhost-only server exposes just the prototypes, their styles/scripts/fonts
and public images. It does not serve `.env`, private storage or application files.
Stop it with Ctrl+C. Member sign-in/request links open the existing application
at **http://127.0.0.1:8000**, which must run separately.

## The design decision

### A — editorial collage / grid-breaker

The council becomes a people-led publication rather than an institutional dashboard.
The first composition integrates enormous cobalt-ground typography, a salmon italic
counterpoint, and three staggered real photographs. The page moves through UIM’s
purpose and request routes, a dark leadership spread, the browsable roster, and a
salmon contact closing. Corner treatments are deliberate and sparse.

- Palette: cobalt `#183fce`, midnight `#102333`, frost `#f2f4f2`, salmon `#f59a80`.
- Type: Barlow Condensed 700 / Instrument Serif italic / DM Sans 400 and 600;
  utility captions use the system Courier New stack.
- Fluid display range: 49–190px by context and viewport. Body copy: 13–24px;
  descriptive copy is deliberately quieter than display type.
- Best fit: memorable first impression, public storytelling, natural scrolling.

### B — sidebar + exhibition rooms

A council directory presented as an approachable public collection. Instead of
another long landing page, visitors move between Overview, Leadership, Committees,
Requests and Contact rooms. The navigation occupies a permanent lavender desktop
rail and becomes a five-item mobile dock. Room links support hashes, direct opening,
browser history and keyboard focus transfer. The portrait stage is a contact-sheet
exhibit rather than A’s collage. Leadership uses horizontal specimen records.

- Palette: paper `#f8f9f5`, ink `#252444`, citron `#eeef72`, lavender `#e5e1f0`.
- Type: Syne 700 display / DM Sans / Instrument Serif italic for human moments;
  Courier New utility captions.
- Fluid display range: 39–112px. Clear frame lines, controlled radii and an outlined
  second headline line distinguish the design from A’s solid typography.
- Best fit: quick discovery, repeat visits, a radically different interaction model.

## Real content and exact asset mapping

Public content was read from the existing unauthenticated landing page on the local
application, and cross-checked against `UimContent`, `uim-alternative.blade.php`,
`config/landing.php`, and public route/controller definitions. `content.js` is a
frozen public snapshot, not a new database or live CMS integration. It includes no
private member emails, account records, credentials or UAT identities.

**21 unique people / 22 role entries.** Villacrusis has two actual roles, not two
invented identities. All existing optimized portrait files are represented:

| Group | People → `public/assets/people/` files |
|---|---|
| Leadership | Mr. Marwin Paul B. Balboa → `balboa.webp`; Pepino, Carl Steven, Tengco → `pepino.webp`; Villacrusis, JC Zylene, Castillo → `villacrusis.webp`; Falces, Robbie Andrei, Del Valle → `falces.webp` |
| CFIM | Panganiban → `panganiban-head.webp`; De Ocampo → `de-ocampo.webp`; Sanchez → `sanchez.webp`; Binauhan → `binauhan.webp`; Tabiolo → `tabiolo.webp`; Macalalad → `macalalad.webp`; Banaag → `banaag.webp` |
| CHEAR | Caponpon → `caponpon-head.webp`; Villacrusis → `villacrusis.webp` (Facilitating Officer); Bachillar → `bachillar.webp`; Panaligan → `panaligan.webp`; Ellao → `ellao.webp` |
| CADS | Griño → `grino-head.webp`; Balondo → `balondo.webp`; Emam → `emam.webp`; Dabu → `dabu.webp`; Pantoja → `pantoja.webp`; Mendoza → `mendoza-cads.webp` |

Full source spellings and role titles are retained in `uim-landing-assets/content.js`.
Four leadership portraits are visible in the leadership section/room. Committee
buttons expose the complete corresponding roster including its head (7 CFIM,
5 CHEAR, 6 CADS). No pagination or hidden subset omits anyone. Search is local to
the selected committee and resets on committee change.

### Important carousel-source clarification

The actual current Laravel hero uses **11 logo slides**, not event/group photographs.
No event photos were discovered in public assets. The prototypes therefore contain:

1. A new, working **four-slide real-portrait carousel** in each hero, using the
   supplied council/committee photographs and explicitly naming the subjects.
2. All **11 original official seals**, with a working seal carousel reached through
   “Browse all 11 official seals” in the wider-directory disclosure.

Seal order matches the original: CHS Student Council, CFIM, CHEAR, CADS, CAMS,
CARESS, CAST, CCAPE, CDRRM, CORE, CSDG. All are read-only references under
`public/assets/logos/`. The larger council seal appears in B’s Contact room.
No stock images, synthetic portraits, borrowed identities or fake event scenes.

Seven directory records have confirmed abbreviations/seals but unverified full
names, descriptions, officers and rosters. Each stays labeled **Provisional**;
opening one explains the missing data rather than inventing it. The three known
committee names/descriptions and their real request types are retained.

The public council email remains `conahssc.nasugbu@g.batstate-u.edu.ph`, and the
location remains BatStateU, Nasugbu. No personal contact details are fabricated.

## Functional interaction inventory

- Hero carousel: previous/next, four indicators, Arrow Left/Right, Home/End,
  horizontal touch gesture; individually accessible portrait-profile links.
- No autoplay: nothing needs pausing, and no timer competes with reading.
- All 21 unique people: profile dialogs with exact names, actual roles and photos.
- Committee selector: visible pressed state, complete officers/member roster,
  name/role search, count feedback and an explicit no-results state.
- Provisional directory: seven actual seals, explanatory dialogs and council contact.
- Original 11 seals: next/previous buttons, direct seal selectors and arrow keys.
- Request previews: explain responsibility, authentication and exact destinations
  `/request/cfim`, `/request/chear`, `/request/cads`. They open the existing local app
  only after a deliberate user action; no POST or request status is simulated.
- Member sign-in preview: opens the real `/login`; no password collection or demo buttons.
- Contact: editable subject/message and native required-field validation. “Prepare
  email” creates a `mailto:` link. It explicitly says **prepared, not sent**; no
  message is posted, stored, sent automatically or presented as delivered.
- A: mobile navigation disclosure, Escape/outside-click closing, in-page anchors.
- B: five exhibition rooms, active navigation, hash/deep links, browser history;
  desktop rail becomes a mobile dock without hiding destinations.
- Native modal dialogs: inert background, keyboard containment, Escape closing,
  close controls, background scroll lock and focus return.
- Missing-image handling: labeled “image unavailable”, never a substitute person.

## Motion and accessibility approach

User-triggered carousel crossfades preserve orientation. A’s entrance is a short
typographic settle; B’s is a short lateral composition reveal, with opacity-based
room changes. Photograph hover treatment uses transform, not animated geometry.
No scroll hijacking, autoplay, continuous marquee, custom cursor or background video.
Reduced motion removes entrance movement, photograph zoom/rotation and smooth
scroll; short fades and focus feedback remain. It responds to preference changes.
`?reduce=1` forces the reduced path; `?t=0`, `?t=0.4`, `?t=2` freeze entrance animation
frames for repeatable screenshots.

Semantic landmarks/headings, skip links, meaningful image descriptions, named SVG
controls, visible keyboard outlines, native buttons/dialogs, 44px primary targets,
responsive reflow and non-color-only selection cues are included. This is not a
claim of certified WCAG conformance; see verification limits below.

## Skills and tools actually used

Read/applied: `brainstorming`, `frontend-design`, `premium-web-design`, `ui-ux-pro-max`
(including a local design-system database query), `accessibility`,
`accessible-animation`, `60fps-animation`, `planning`, `playwright`,
`playwright-skill` browser guidance, and `graphify`. Relevant accessible/performance
rules were applied to native HTML/CSS/JS, not by adding React, GSAP or a CDN dependency.
**Emil Kowalski/Pockoc skills were not found** in the installed OpenCode skills or
the additional standard skill locations checked. No skill/package was installed.

Queried the existing Graphify graph without regeneration. Inspected five real
institutional/cultural reference sites (RISD, RCA, Design Museum, It’s Nice That,
Are.na) for structural lessons, not borrowed assets or a copied visual design.
The UI/UX database’s generic recommendations were treated as inputs rather than
overriding this brief’s two bespoke art directions.

Fonts are locally bundled Google Fonts downloads (Barlow Condensed, DM Sans,
Instrument Serif, Syne) with their SIL Open Font License files in the assets
directory. Iconography uses inline Lucide-style SVG geometry; no external runtime.

## Verification

- **8 responsive interaction runs:** A and B at 1440, 1024, 768 and 390px.
  Hero previous/next/indicators/arrow keys/Home/touch events, leadership profiles,
  all three complete rosters, search/no-results/reset, provisional entries, all
  eleven seals, request destinations, email preparation and member sign-in previews.
- Every run found **21 unique people**, zero broken images, zero JavaScript/console
  errors, no duplicate IDs and no horizontal page overflow. File-based tests block
  HTTP(S), proving the experiences do not depend on a remote runtime.
- **24 axe-core WCAG 2 A/AA + 2.1 AA state checks:** zero automated violations at
  1440, 390 and 320px. Coverage: A’s entry/full page and contact dialog; all five B
  rooms and contact dialog. Tab containment, focus return, B’s skip link/current-room
  preservation and history restoration also checked. This is not full WCAG certification.
- Screenshots inspected at all four requested widths, including committee views,
  leadership, contact dialogs and normal/reduced-motion hero paths. Mid-fade static
  captures were corrected by fast-forwarding finite transitions for settled evidence.
- Entrance screenshots captured at `?t=0`, `?t=0.4`, `?t=2`, plus reduced motion.
  CDP replay of each hero’s actual CSS entrance recorded **0 Layout / 0 Paint events
  during the 200–650ms steady animation window**, with transform/opacity keyframes.
  This is a narrow headless trace, not a hardware-wide 60fps guarantee.
- HTTP preview smoke check returned 200 for both HTML files, shared JS and a real
  portrait; a non-public application source path returned 404.
- Node syntax checks passed for the prototype runtime/data scripts.

Evidence is local under `uim-landing-assets/previews/`:

- [A desktop](../../uim-landing-assets/previews/concept-a-1440.png) · [A mobile](../../uim-landing-assets/previews/concept-a-390.png)
- [B desktop](../../uim-landing-assets/previews/concept-b-1440.png) · [B mobile](../../uim-landing-assets/previews/concept-b-390.png)
- [Responsive interaction results](../../uim-landing-assets/previews/validation.json)
- [Accessibility results](../../uim-landing-assets/previews/accessibility.json)
- [Motion trace summary](../../uim-landing-assets/previews/motion-profile.json)

To repeat the standalone checks with the repository’s installed Playwright:

```sh
node --check uim-landing-assets/content.js
node --check uim-landing-assets/interactions.js
node uim-landing-assets/check.mjs
# With preview.py running, using the already-installed axe-core package:
node uim-landing-assets/accessibility-check.mjs
```

No Laravel tests, migrations, seeders, database resets, authentication, production
builds, commits, pushes or deployments are part of this work.

### Known limitations

- Content is a frozen public snapshot, not live CMS data. Future publication changes
  require re-exporting the snapshot or the separately approved Laravel integration.
- The original asset set contains portraits and seals, not an event-photo carousel.
  The new photo carousels honestly reuse those supplied portraits.
- Seven committees cannot show unprovided people/roles. Their provisional status is
  intentional and visible, not an omitted verified roster.
- Request/sign-in destinations require the separate existing local app. Backend
  submission, authentication, mail delivery and tracking results were not exercised.
- A native mail client is needed to open a prepared email; the public council email
  is shown as a fallback. No email was sent during validation.
- Browser validation used Chromium, including synthetic touch-event coverage, not
  physical iOS/Android devices. Safari/Firefox, screen readers, forced-colors mode
  and a complete manual WCAG audit remain unverified.
- Local fonts/photos are adjacent-file dependencies. Moving only an HTML file
  without its referenced directories will break assets; original images were not
  overwritten or renamed.

## Selection gate

Choose **A** or **B** before any Laravel integration. Integration would be a separate
approved task, reconnecting the chosen presentation to the existing published CMS
payload, application routes and protected contact/request workflows.
