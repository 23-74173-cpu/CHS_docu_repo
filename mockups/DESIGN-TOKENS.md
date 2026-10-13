# CHS SC UIM: Draft Design Tokens

## Served Page
`GET /` (`home`): `routes/web.php:28` -> `app/Http/Controllers/LandingController.php:9-15` -> `resources/views/uim-alternative.blade.php` (L). Standalone HTML; does not extend `layouts/base.blade.php`. Route confirmed with Artisan; visual values below are source-derived, not browser-verified.

## Identity And Logo
- Organization: **College of Health Sciences Student Council**; institution: **Batangas State University, Nasugbu**; short identity: `CHS SC &middot; UIM`.
- Product/hero heading: **Unified Internal Mechanism**. Header wordmark: **Student Council** above **Unified Internal Mechanism**.
- Motto: **Ne Quis Post Tergum**, verbatim, in the small hero figure caption; not a replacement hero heading.
- Official mark: `/assets/logos/chs-sc-logo-128.png`, circular pine/gold/cream council seal, shield and medical motif. Use the raster, not a redrawn globe/cross. Header/drawer: 40x40px, contain, bare transparent surround, no box or distortion. Hero: square transparent stage, circular image wrapper `width:min(100%,18rem)`, contain. Embed the asset for offline drafts; label any substitute as a placeholder.

## Minimal CSS Kit
Original variable names/values retained; `--draft-*` aliases extract hardcoded values, not application variables.
```css
:root {
  --paper:#F7F3EB; --paper-2:#EFE8D7;
  --ink:#17211D; --ink-soft:#4C5752;
  --line:#D9D0BC; --line-soft:#E4DCC9;
  --pine:#1E4E3C; --pine-hover:#163A2D;
  --lime:#B9C92A; --lime-deep:#8FA01B;
  --font-display:"Poppins",system-ui,-apple-system,"Segoe UI",sans-serif;
  --font-body:"Onest",system-ui,-apple-system,"Segoe UI",sans-serif;
  --fs-body:clamp(.9375rem,.9rem + .35vw,1.0625rem); --leading-body:1.5;
  --space-1:.25rem; --space-2:.5rem; --space-3:.75rem; --space-4:1rem;
  --space-6:1.5rem; --space-8:2rem; --space-12:3rem; --space-16:4rem;
  --gutter:clamp(1rem,.55rem + 2.2vw,2.5rem);
  --section-y:clamp(2.5rem,1.6rem + 4.5vw,4.5rem); --measure:68ch;
  --radius:4px; --draft-control-radius:3px; --draft-portrait-radius:8px;
  --draft-card:#FFFDF7; --draft-container:76rem;
}
body { background:var(--paper); color:var(--ink); font-family:var(--font-body); font-size:var(--fs-body); line-height:var(--leading-body); }
.wrap { max-width:var(--draft-container); margin-inline:auto; padding-inline:var(--gutter); }
.btn { display:inline-flex; align-items:center; gap:.6rem; min-height:2.75rem; padding:.85rem 1.4rem; border:1px solid transparent; border-radius:3px; font-size:.92rem; font-weight:500; line-height:1.2; }
.btn-primary { background:var(--pine); color:var(--paper); }
.btn-primary:hover { background:var(--pine-hover); }
.btn-secondary { background:transparent; border-color:var(--ink); color:var(--ink); }
.btn-secondary:hover { background:var(--ink); color:var(--paper); }
.btn-paper { background:var(--paper); color:var(--pine); }
.btn-paper:hover { background:#FFFFFF; }
.btn-small { padding:.55rem .95rem; font-size:.85rem; }
.leader-card { background:var(--draft-card); border:1px solid var(--line); border-top:3px solid var(--pine); padding:1rem; border-radius:0; box-shadow:none; }
```
Fonts: Poppins headings (usually 500); Onest body (400), labels/names (600), including header wordmark. System fallback is acceptable offline but changes metrics. Hero: `clamp(1.75rem,1rem + 4.4vw,4.5rem)`, leading `1.02`, tracking `-.02em`; section h2: `clamp(1.375rem,1rem + 1.9vw,2.5rem)`, leading `1.08`. Shared spacing scale is a convenience; preserve literal component padding.

## Component Patterns
- Cards: square leadership frames, no shadows; portraits alone use 8px radius and 3:4 ratio. Committee/member content uses ruled rows, not floating cards. Contact band: pine/paper, 4px radius, padding 1.75rem (2rem 2.25rem at >=768px). No texture, gradient, glass, or photographic hero.
- Chips: **none active**. Do not import portal pills/badges. Unused `.dir-abbr`: near-white, pine text, line border, 3px radius, `.15rem .5rem` padding, `.75rem`/600.
- Header: cream utility strip with bottom rule; sticky cream navigation with bottom rule, `.8rem` vertical padding, `.75rem` brand gap. Desktop nav >=1024px, 1.5rem gap, pine hover/lime underline; below that, 40px burger and right drawer. Links: Home, Committees, Leadership, Contact; conditional Log in.
- Footer: single cream bar, top rule, 1rem vertical padding, `.8rem` soft-ink text; copyright left, pine/600 **Back to Top** right. Below 640px: `.9rem` padding, `.75rem` type. No repeated logo or multi-column footer.

## References And Variants
Sources: L:31-51 colors/fonts; L:79-150 header/buttons; L:156,172-189 hero/logo; L:259 chip; L:320,346,378-391 cards/footer; L:439,448,503,517,677-680 identity. Shared spacing/type: `public/css/ui.css:73-85`; logo: `components/brand-logo.blade.php:7-9`, `config/landing.php:24` (component path under `resources/views/`).
Comparison: `resources/views/layouts/base.blade.php:20-39,68,82` shares palette/fonts but uses 12px shadowed cards, 80rem wrap, and denser `.7rem 1.4rem` / `.875rem` buttons; these are portal patterns, not inherited landing styles.
Unused: `uim.blade.php` dark-teal variant, `.dark` styles/on-dark tokens, legacy index/search/chips; directory disabled by `config/landing.php:5`. Do not mix these into drafts of `/`.
