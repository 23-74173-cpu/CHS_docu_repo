# Design Audit — AI-Generated Patterns & Visual Clutter

Date: 2026-10-11
Scope: `resources/views/`, `public/css/ui.css`, `public/js/` (read-only audit; no files modified)
Headline: most of the checklist is **clean**. This codebase does not have an
AI-slop problem; it has a handful of specific inconsistencies worth fixing.

## Verified clean (checked, not assumed)

- **No purple/blue gradients.** The only gradients in the repo live in the dead
  `uim.blade.php` (radial green washes + dark hero shade) — plus a white
  shimmer sweep on skeleton loaders, a justified loading affordance with
  reduced-motion handling (`public/css/ui.css:148`).
- **No Inter, no gradient text.** Typography is Onest body + Batica/Mayonnaise
  serif display, applied consistently.
- **No hype language.** Zero matches for seamless / cutting-edge / revolutionize /
  empower / unlock / supercharge / delve / elevate / game-changer / world-class /
  leverage across all views. Copy is specific
  ("Fund documents, assistance, and academic records each have a named owner").
- **No glow/halos/pulse, no glassmorphism.** One `backdrop-filter: blur(8px)`
  exists (`layouts/base.blade.php:153`) on the sticky topbar over near-opaque
  cream — functional, not frosted-glass decoration. Shadows are `--shadow-sm`
  (1px) except two overlays.
- **No italics, no oversized stats.** Stats are small factual counts
  (3 committees, document counts) that link somewhere real.

## P1 — Delete dead `uim.blade.php` (874 lines)

Contains every worst pattern on the list (gradient hero, glow washes, `panel-in`
keyframe) and is referenced nowhere — zero `view('uim')` calls; both controllers
render `uim-alternative`. Dead code that will mislead every future reader into
thinking gradients are an accepted pattern. Deletion, zero risk.

## P2 — Carousel placeholders use `01`–`11` numeric seals

`components/logo-placeholder.blade.php` (added 2026-10-11). Neutral and
temporary, but it matches the generic-numbered-labels pattern. Replace with
real seals on arrival; don't let numeric seals spread elsewhere.

## P3 — Kicker fatigue on the landing page

~10 `.kicker` eyebrows on one page (`uim-alternative.blade.php`: hero, about,
directory, leadership, contact + subsection labels). Eyebrows stop orienting
when everything wears one. Keep 4 (hero / directory / leadership / contact);
demote the rest to plain small headings.

## P4 — Two competing kicker systems

Landing `.kicker` (lime square, ink-soft, `.14em` tracking,
`uim-alternative.blade.php:139`) vs portal `.section-kicker` (pine, no square,
`.12em`, `layouts/base.blade.php:219`). Same job, two dialects. Unify into one
shared style.

## P5 — Three widths of pine left-border

`comm-head-card` 3px and `request-strip` 4px (`uim-alternative.blade.php:254,285`),
plus 3px danger boxes and a 4px amber `notice-warning`
(`layouts/base.blade.php:222,295,307,413`). Adopt a single 3px convention and
reserve color for severity (danger/amber) vs feature emphasis (pine) — not both.

## P6 — Three label dialects

Pill `.badge` (pine outline, `layouts/base.blade.php:132`), sharp
`.document-committee` (3px), pill `.chip`, plus `62.5rem` pills on dots and
nav-badges. Use the sharp 3px style for all metadata labels; pills only for
counts.

## P7 — Scroll-reveal on ~20 landing elements with no-JS fallback

`.reveal{opacity:0}` keeps content invisible if the observer fails, and
reduced-motion handling is split across two blocks
(`uim-alternative.blade.php:137,389`). Consolidate the media queries; consider
keeping reveal for imagery only.

## P8 — Drawer shadow is the heaviest in the system

`-24px 0 48px rgba(18,31,26,.22)` (`uim-alternative.blade.php:109`) — 2× the
notification panel. Soften to match.

## P9 — Radius sprawl

Portal scale runs 8/12/20px (`layouts/base.blade.php:31`) while landing uses
2–6px; the auth card at 20px is the roundest element anywhere. Cap at 6px and
delete unused steps.

## P10 — Dashboard stat-trio (mild)

Three near-identical linked tiles differing only by number
(`member/dashboard.blade.php:44-48`). They're real links with real counts, so
keeping them is defensible; optionally fold "My uploads" into the documents link.

## Suggested order

P1 (deletion, zero risk) → P5 + P6 + P4 (one small CSS pass, biggest coherence
win) → P3 (copy pass) → P9 + P8 (tokens) → P7 + P10 (judgment calls) → P2
(resolves itself when official logos arrive).
