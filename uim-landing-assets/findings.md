# Discovery

Public GET http://127.0.0.1:8000/ supplied published, email-free public roster data.
Sources: LandingController; UimContent; uim-alternative.blade.php; config/landing.php;
routes/web.php; GuestFormRedirectController. Graphify queried existing graph read-only.

- Four leaders; CFIM head + six members, CHEAR head + four, CADS head + five.
- 22 role entries / 21 unique people; Villacrusis is both VP Internal and CHEAR officer.
- All 21 optimized portraits exist under public/assets/people. No missing photos.
- Existing hero is 11 logo slides, not event/group photographs. Preserve the seals
  separately and add an honest portrait carousel using actual council photographs.
- Seven directory committees have only confirmed abbreviations/seals; do not invent
  their names, rosters or request forms. Mark provisional explicitly.
- /request/cfim, /request/chear, /request/cads lead to authenticated internal forms.
  /login is the unified login; /contact is POST-only. Prototype contact must not POST.
- Council's public email is conahssc.nasugbu@g.batstate-u.edu.ph; address BatStateU, Nasugbu.

## Creative rationale

A: editorial collage / grid-breaker. Cobalt #183fce, midnight #102333, frost #f2f4f2,
salmon #f59a80, white #ffffff. Dramatic compressed sans, bookish italic interjections,
neutral sans text, mono captions. Portraits are the institution, not decoration.
Flow: immersive photographic cover → UIM purpose/request routing → leaders → complete
committee directory → contact closing. Signature: an oversize type/portrait triptych.

B: sidebar + exhibition rooms. Paper #f8f9f5, ink #252444, citron #eeef72,
lavender #e5e1f0, line #c4c4d1. Broad geometric display, precise sans, mono metadata.
Persistent institutional rail → gallery, people, committees, requests, contact rooms.
Signature: a framed contact-sheet exhibition; navigation changes rooms, not themes.

## Reference pull (content/structure inspected via web fetch)

RISD: community work as the entry point, imagery and institutional purpose interleaved.
RCA: image captions explicitly credit/identify subjects; practical gateways stay visible.
Design Museum: exhibition room organization and direct paths into collections.
It's Nice That: asymmetric photo hierarchy and categorized discovery.
Are.na: user-directed exploration and plainly labeled organizational context.
Only structural lessons reused; no source images or layouts copied. Fonts/palettes of
reference sites were not visually verified, so no claims about their exact type systems.

Skills actually read: brainstorming, frontend-design, premium-web-design,
ui-ux-pro-max (database search run), accessibility, accessible-animation,
60fps-animation, planning, playwright, graphify. Vanilla HTML/CSS/JS deliberately
overrides React/CDN recommendations to satisfy standalone offline prototype scope.
Real client photography takes precedence over unrelated Spline/stock 3D.
