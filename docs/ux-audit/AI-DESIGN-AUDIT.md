# AI-Generated Design Audit — CHS Student Council UIM + Laravel scaffold

- **Date:** 2026-10-09
- **Scope:** `/home/joed/docu_repo` — `index.html` (922 lines), `resources/views/welcome.blade.php` (223 lines), `resources/css/app.css`, `resources/js/app.js`, `routes/web.php`, `.env`
- **Mode:** Read-only audit. No files modified for this report.
- **Method:** Direct code inspection + regex counts (gradients, blur, radius, uppercase, animation, em-dashes), not assumptions.

## Summary

The repo contains **two visual identities**: stock Laravel welcome (light beige, Instrument Sans) served at `/`, and the custom dark editorial `index.html` draft served statically. The custom draft correctly avoids 9 of the 15 classic AI giveaways (no purple/blue gradients, no gradient text, no badges, no fake stats, no numbered labels, no pulsing dots, no side borders, no icon tiles, no glow). The remaining risk is concentrated: **frosted-glass overuse, identical-card repetition, nested containers, an over-applied radius + uppercase + motion system, and placeholder filler (monograms, dot-row, italic-serif tagline, em-dash copy).**

Priorities below are ordered P0 (fix first) → P2 (polish).

---

## Explicit passes (do not "fix")

| # | Pattern | Evidence |
|---|---------|----------|
| 1 | Purple/blue gradients | Only teal `radial-gradient` fallback `index.html:102` + dark legibility scrim `linear-gradient(...rgba(0,26,34,.55/.35/.9))` at `index.html:104`. On-palette, functional. |
| 2 | Inter everywhere | `index.html` uses intentional `Onest` body + `Batica/Mayonnaise→Georgia` display (`index.html:40-48`). `Instrument Sans` appears only in stock `welcome.blade.php:16` / `app.css:7` (Laravel default). |
| 3 | Gradient text | Zero `background-clip:text` hits in `index.html`. |
| 4 | Introducing/New badges | Zero hits for `Introducing` / `>New<`. |
| 5 (part) | Glow / halos / shadows | Zero `box-shadow` / `drop-shadow` in `index.html`. Welcome blade uses only 1px inset hairlines. |
| 7 | Generic icon tiles | None. One inline emblem SVG (circle + cross) reused in header/loader/footer. |
| 10 | Colored side borders | Zero `border-left` accent hits. |
| 11 | Oversized stats | Only real computed `DATA.committees.length` in council card. No `10M+` patterns. |
| 12 | Numbered 01/02/03 | Zero hits. |
| 13 | Pulsing green dots | Dots are static `.375rem` pills with `aria-current` (`index.html:125-129`). No pulse keyframes. |

---

## P0 — Must fix first

### P0-1. Frosted glass + blur applied to non-overlays
- **What:** `.glass` (`index.html:116`: `rgba(237,232,208,.08)` + `blur(14px)`), `.burger` (`:94`: `blur(12px)`), `.backdrop` (`:220`: `blur(8px)`). Used on `leader-slider` (`:297`), `council-card` (`:301`), EO caption (`:168`), both modal backdrops. Totals: 9× `backdrop`, 13× `blur`, 3× `glass`.
- **Why it weakens:** Three blur radii on one page flatten hierarchy, wash text over photos, cost mobile GPU, and are the most recognizable AI-template surface. A nav burger never needs glass.
- **Files:** `index.html:94,116,168,220,297,301,344,369`
- **Recommendation:** Keep exactly one overlay treatment (modal backdrop, blur ≤4px or none). Convert `.glass` cards and `.burger` to solid `var(--surface)` / `var(--bg-raised)` + 1px `var(--hairline)`. Remove `backdrop-filter` from `:94` and `:116`.

### P0-2. Two canonical homes
- **What:** `routes/web.php:5-6` serves light `welcome.blade.php:20` (`bg-[#FDFDFC]`, `rounded-sm`, `#F53003` links) at `/`; dark `index.html` lives outside Blade, previewed at `:8090`.
- **Why it weakens:** Users/evaluators see whichever loads first; beige-light vs. teal-black read as two products.
- **Files:** `routes/web.php`, `resources/views/welcome.blade.php`, `index.html`
- **Recommendation:** Pick one home now: port `index.html` into `resources/views/uim.blade.php` (DATA via `@json`), point `/` at it, and demote stock welcome to `/welcome` or delete. Do not restyle both in parallel.

### P0-3. Identical-card repetition at three levels
- **What:** 12× `.comm-cell` (`:147`: same surface/padding/logo-disc/abbr/name), ~60× `.member-card` (`:177`), 3× `.leader-card` (`:190`). JS renders all from `DATA` with identical structure.
- **Why it weakens:** Perfect uniformity reads as filler; rank (EO / deputy / member) should differ typographically, not as 60 equal pills.
- **Files:** `index.html:147,150,177,190` + JS `DATA.committees.forEach` / member-group render
- **Recommendation:** Keep the discovery grid, but in sections use `figure+figcaption` for the EO (no card), hairline rows for members (name — position — contact), photos only when real. Reserve boxed cards for the 3 request panels (`:184`).

## P1 — High-value cleanup

### P1-1. Nested containers (3–4 deep)
- **What:** EO photo card + caption card inside section card inside `main` card (`:166-168`); member card in group in 12-col grid in section (`:173-177`); request panel (`:184`); modal panel (`:221`).
- **Why it weakens:** Stacked radii compete; clickable vs. structural is unclear.
- **Recommendation:** One container per section. EO: unboxed photo + plain text caption. Members: rows, no per-person box. Request panel stays as the single CTA box.

### P1-2. Radius system over-applied
- **What:** 41× `radius` references / 24× `rounded`. `--radius-card:1.5rem`, `--radius-card-lg:2rem`, `--radius-pill:62.5rem` applied to everything: sections (`:70`), hero (`:100`), cells, photos, captions, panels, pills (`:76`).
- **Why it weakens:** Uniformly soft = playful, not editorial/confident; nothing has visual weight.
- **Recommendation:** Reduce scale: sections/cards `0.75rem`, photos `0.5rem`, pills only for true actions (Contact, Submit, menu). Burger/close-X become squares with 0.5rem radius. This alone removes the "template" feel.

### P1-3. Uppercase micro-label overload
- **What:** 25× `letter-spacing`/`uppercase`: `.eyebrow` (`:73`: `.22em`), nav (`:90`), brand (`:92`), hero eyebrow (`:105`), slider role (`:121`), council label (`:131`), `comm-abbr` (`:150`), member labels (`:173,181`), leader role (`:196`). 7× `.eyebrow` instances.
- **Why it weakens:** Every label shouting in tracked caps is the classic AI eyebrow pattern; scannability drops.
- **Recommendation:** Cap at two styles: section eyebrows (`.75rem`, `.18em`, soft color, keep dot) and inline metadata (sentence case, soft color, no tracking). Convert member positions, slider names, and card captions to sentence case.

### P1-4. Motion for its own sake
- **What:** 45× `animate|springTo|data-inview|mask`: loader curtain + wordmark + progress fill, hero word mask (`stagger 140ms`), stack reveals (`350/110/900`), per-card `data-inview` + `delayIn` (`(index%columns)*70`, `i*60`, `i*120`), hover springs (`tension 170-300`), slider crossfade + autoplay 3800ms, hero parallax `translateY(0%→12%)`, Lenis smooth wheel.
- **Why it weakens:** Everything moving = nothing emphasized; hurts focus, prefers-reduced-motion users, and low-end devices. Parallax + smooth-scroll + springs + staggered grids compound.
- **Recommendation:** Keep loader (shorten to ≤900ms), one hero entrance, and one `IntersectionObserver` fade-rise for sections. Delete parallax, slider autoplay (add prev/next + swipe, keep dots), and hover springs on cards (use instant `border-color` change). Motion budget: opacity + 12px translate, 500ms max, `easeOutExpo` once.

### P1-5. Beige-ink + italic-serif tagline cliché
- **What:** `--ink:#ede8d0` body text + `.tagline` (`:111`) and `.footer-tag` (`:208`): `Batica italic 2.4rem` + `--accent-2` underline.
- **Why it weakens:** Beige background + italic serif is checklist item 15 verbatim; even as foreground ink it triggers the association.
- **Recommendation:** Keep palette, drop the italic: tagline in roman display, sentence case, no underline — or replace underline with a hairline rule. Reserve italic for one Latin motto instance (hero only), remove from footer.

## P2 — Polish / voice

### P2-1. Placeholder graphics posing as design
- **What:** `mono` monograms (13 hits) for every missing photo/logo; `.dot-row` overlapping circles (`--brand-2/accent/accent-2/ink`) in council card as pure decoration.
- **Why it weakens:** Initials boxes + decorative dots signal unfinished assets while pretending to be finished.
- **Recommendation:** Until assets exist, use typographic rows (no boxes) for members and a hairline count (`12 committees · 3 leaders`) instead of dots. Monogram only for EO/adviser at large size, neutral `var(--surface)` with one letter, no ring.

### P2-2. Generic voice + em-dash habit
- **What:** 8× `—` (contact success `Thanks, {first} — the council will be in touch`, footer `BatStateU – Nasugbu`, `CHS SC · UIM` is fine); microcopy `Working as one council`, `Need help? / Reach out`, `Placeholder one-line description` ×12.
- **Why it weakens:** Em-dash clause + vague rallying copy is a known LLM fingerprint; placeholder blurbs shipped as content erode trust.
- **Recommendation:** Rewrite without em-dashes (periods/colons), name real outcomes (`Replies within 2 school days`, `Sent to all CFIM members`), and replace placeholder blurbs with one factual clause per committee or omit `blurb` until real.

### P2-3. Stock Laravel residue
- **What:** `welcome.blade.php` timeline dots, `Deploy now` CTA, Laracasts/docs links; `app.css` Tailwind v4 + `Instrument Sans`; `app.js` empty; `.env` drivers flipped to `file/sync` as a local workaround for missing `pdo_sqlite`.
- **Why it weakens:** Ships framework demo chrome alongside the council product; `.env` workaround masks the real missing `php-sqlite` dependency.
- **Recommendation:** After Blade port, remove demo links/CTAs, install `php-sqlite` + enable `bcmath/zip/pdo_sqlite` in `/etc/php/php.ini`, revert `.env` to database drivers, run `php artisan migrate`.

---

## Prioritized plan (do in this order)

- [ ] **P0:** Flatten glass (solid surfaces, single modal backdrop) — `index.html:94,116,220`
- [ ] **P0:** Unify home (Blade port, one route) — `routes/web.php`, `welcome.blade.php`
- [ ] **P0:** De-duplicate sections (figure + rows, cards only for requests)
- [ ] **P1:** Tighten radius scale (`0.75/0.5rem`, pills for actions only) — `:root:48`
- [ ] **P1:** Cut uppercase to 2 styles; sentence-case metadata
- [ ] **P1:** Motion budget (no parallax/autoplay/hover springs; one reveal)
- [ ] **P1:** De-italic tagline (keep one motto instance)
- [ ] **P2:** Replace monogram/dot filler with type rows + counts
- [ ] **P2:** Rewrite copy, zero em-dashes, real recipient notes
- [ ] **P2:** Remove stock residue, restore DB drivers, migrate

## Appendix — counts (actual code)

- `gradient`: 3 · `blur`: 13 · `glass`: 3 · `backdrop-filter`: 6 · `radius`: 41 · `tracking/letter-spacing`: 25 · `animate|springTo|data-inview|mask`: 45 · `mono`: 13 · `—`: 8 · `rounded`: 24 · `.eyebrow` instances: 7
- `welcome.blade.php` palette: `bg-[#FDFDFC]`, `bg-[#161615]`, `bg-[#fff2f2]`, `text-[#F53003]`, `rounded-sm/full`, inset hairline shadows — stock Laravel, coherent on its own, incoherent next to `index.html`.
