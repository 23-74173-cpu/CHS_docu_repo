{{-- CHS SC UIM — Live landing page (editorial concept).
     Served at `/` via LandingController; admin draft preview via PublishController.
     DATA CONTRACT: identical to uim.blade.php. Optional server `$uim` merged over FALLBACK_DATA.
     Only published, public data must be passed as `$uim`. Never pass drafts, member emails
     beyond `$showMemberEmails` policy, or private CMS fields. When `$uim` is absent,
     the bundled FALLBACK_DATA below is used (same 12 committees as the original).
     Forms use the same data-endpoint patterns as original:
       funds/assistance/tracking → /committees/{id}/requests, contact → /contact. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
<title>CHS Student Council — Unified Internal Mechanism</title>
<link rel="icon" href="{{ asset('favicon.ico') }}?v=fa5fdb58" sizes="16x16 32x32 48x48" />
<link rel="icon" href="{{ asset('favicon.svg') }}?v=e247216b" type="image/svg+xml" />
<link rel="icon" href="{{ asset('favicon-32.png') }}?v=dca576b7" sizes="32x32" type="image/png" />
<link rel="icon" href="{{ asset('favicon-192.png') }}?v=7cb18e36" sizes="192x192" type="image/png" />
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=c4942cef" sizes="180x180" />
<meta name="description" content="Unified Internal Mechanism: the CHS Student Council internal platform for committee coordination, information access, and requests (BatStateU Nasugbu)." />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
{{-- Async font CSS: keeps first paint off the third-party critical path (see layouts.base). --}}
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
<noscript><link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&display=swap" rel="stylesheet" /></noscript>
<noscript><style>.burger,.nav-backdrop{display:none!important}.nav-drawer{position:static!important;transform:none!important;visibility:visible!important;width:auto!important;height:auto!important;border-bottom:1px solid var(--line);box-shadow:none!important}.drawer-nav a.menu-link{opacity:1!important;transform:none!important}</style></noscript>
<link rel="stylesheet" href="{{ asset('css/ui.css') }}" />
<style>
/* TODO: confirm web-font license */
@font-face{font-family:"Batica";src:url("/assets/fonts/Batica.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
@font-face{font-family:"Mayonnaise";src:url("/assets/fonts/Mayonnaise.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
:root{
  --paper:#F7F3EB;
  --paper-2:#EFE8D7;
  --ink:#17211D;
  --ink-soft:#4C5752;
  --line:#D9D0BC;
  --line-soft:#E4DCC9;
  --pine:#1E4E3C;
  --pine-hover:#163A2D;
  --pine-deep:#121F1A;
  --paper-on-dark:#F7F3EB;
  --muted-on-dark:rgba(247,243,235,.68);
  --hairline-dark:rgba(247,243,235,.16);
  --lime:#B9C92A;
  --lime-deep:#8FA01B;
  --radius:4px;
  --font-display:"Batica","Mayonnaise",Georgia,serif;
  --font-body:"Onest",system-ui,-apple-system,"Segoe UI",sans-serif;
  --ease:cubic-bezier(.16,1,.3,1);
  --measure:68ch;
}
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
html{scroll-behavior:smooth}
body{background:var(--paper);color:var(--ink);font-family:var(--font-body);font-size:var(--fs-body);line-height:var(--leading-body);-webkit-font-smoothing:antialiased;overflow-x:clip}
section[id],footer[id],#top{scroll-margin-top:6rem}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
button{font:inherit;color:inherit;background:none;border:0;cursor:pointer}
:focus-visible{outline:2px solid var(--pine);outline-offset:3px;border-radius:2px}
.dark :focus-visible{outline-color:var(--lime)}
/* Themed scrollbar: paper track, pine thumb (matches site palette) */
html{scrollbar-width:thin;scrollbar-color:var(--pine) var(--paper-2)}
::-webkit-scrollbar{width:12px;height:12px}
::-webkit-scrollbar-track{background:var(--paper-2)}
::-webkit-scrollbar-thumb{background:var(--pine);border:2px solid var(--paper-2);border-radius:62.5rem;min-height:2.5rem}
::-webkit-scrollbar-thumb:hover{background:var(--pine-hover)}
::-webkit-scrollbar-thumb:active{background:var(--pine-hover)}
::-webkit-scrollbar-corner{background:var(--paper-2)}
.panel{scrollbar-width:thin;scrollbar-color:var(--pine) var(--paper)}
.panel::-webkit-scrollbar{width:8px;height:8px}
.panel::-webkit-scrollbar-track{background:var(--paper)}
.panel::-webkit-scrollbar-thumb{border-color:var(--paper)}
.visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.skip-link{position:absolute;top:-48px;left:1rem;z-index:200;background:var(--ink);color:var(--paper);padding:.6rem 1rem;font-size:.875rem;border-radius:var(--radius);transition:top .15s}
.skip-link:focus{top:.75rem;color:var(--paper)}
.preview-bar{background:var(--pine);color:var(--paper);font-size:.82rem;text-align:center;padding:.55rem 1rem}
.preview-bar a{color:var(--paper);font-weight:600;text-decoration:underline;text-underline-offset:3px}
.wrap{max-width:76rem;margin-inline:auto;padding-inline:var(--gutter)}
/* Utility bar */
.utility{border-bottom:1px solid var(--line);font-size:.78rem;color:var(--ink-soft)}
.utility .wrap{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding-block:.5rem}
.utility a{overflow-wrap:anywhere;text-align:right}
@media(max-width:640px){.utility{font-size:.72rem}.utility .wrap{flex-direction:column;align-items:flex-start;gap:.15rem;padding-block:.5rem}.utility .u-left{white-space:normal;overflow:visible;text-overflow:clip}.utility a{white-space:normal;overflow-wrap:anywhere;max-width:100%}}
.utility a:hover{color:var(--pine);text-decoration:underline}
/* Header */
.site-header{position:sticky;top:0;z-index:60;background:var(--paper);border-bottom:1px solid var(--line)}
.site-header .wrap{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding-block:.8rem}
.brand{display:flex;align-items:center;gap:.75rem;min-width:0}
.brand-text{line-height:1.25;min-width:0}
.brand-text strong{display:block;font-size:.95rem;font-weight:600;letter-spacing:.01em}
.brand-text span{display:block;font-size:.78rem;color:var(--ink-soft)}
.nav-desktop{display:none;align-items:center;gap:1.5rem;font-size:.92rem;margin-left:auto}
@media(min-width:1024px){.nav-desktop{display:flex}}
.nav-desktop a{padding-block:.25rem;border-bottom:2px solid transparent}
.nav-desktop a:hover{color:var(--pine);border-bottom-color:var(--lime)}
.header-actions{display:flex;align-items:center;gap:.75rem}
.login-btn{display:none;padding-block:.25rem;border-bottom:2px solid transparent;font-size:.92rem}
@media(min-width:1024px){.login-btn{display:inline-flex}}
.login-btn:hover{color:var(--pine);border-bottom-color:var(--lime)}
.burger{display:inline-flex;flex-direction:column;justify-content:center;align-items:center;gap:5px;width:2.5rem;height:2.5rem;background:none;border:0}
@media(min-width:1024px){.burger{display:none}}
.burger span{display:block;width:1.1rem;height:2px;background:var(--ink)}
/* Landing drawer nav: right-side panel over dimmed page (below 1024px only) */
.nav-backdrop{position:fixed;inset:0;z-index:85;background:rgba(18,31,26,.45);opacity:0;visibility:hidden;transition:opacity .22s ease,visibility 0s linear .22s}
.nav-backdrop.open{opacity:1;visibility:visible;transition:opacity .22s ease}
.nav-drawer{position:fixed;top:0;right:0;bottom:0;z-index:90;width:min(85vw,360px);height:100dvh;display:flex;flex-direction:column;background:#FFFDF7;border-left:1px solid var(--line);box-shadow:-24px 0 48px rgba(18,31,26,.22);transform:translateX(103%);visibility:hidden;transition:transform .22s ease,visibility 0s linear .22s}
.nav-drawer.open{transform:none;visibility:visible;transition:transform .22s ease}
.nav-drawer:focus{outline:none}
@media(max-width:359px){.nav-drawer{width:100%}}
.drawer-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.25rem;border-bottom:1px solid var(--line)}
.drawer-brand{display:flex;align-items:center;gap:.65rem;min-width:0;text-decoration:none}
.drawer-brand .brand-text{line-height:1.25;min-width:0}
.drawer-brand .brand-text strong{display:block;font-size:.9rem;font-weight:600}
.drawer-brand .brand-text span{display:block;font-size:.75rem;color:var(--ink-soft)}
.drawer-nav{display:grid;padding:.5rem 1.25rem;overflow:auto}
.drawer-nav a.menu-link{position:relative;font-family:var(--font-display);font-size:1.5rem;line-height:1.2;display:flex;align-items:center;justify-content:space-between;gap:1rem;min-height:3rem;padding:.75rem 0 .75rem .75rem;border-bottom:1px solid var(--line-soft);opacity:0;transform:translateX(10px);transition:opacity .2s ease,transform .2s ease}
.drawer-nav a.menu-link:last-of-type{border-bottom:0}
.drawer-nav a.menu-link .chev{flex:none;color:var(--ink-soft);font-size:1.2rem;line-height:1}
.drawer-nav a.menu-link:hover{color:var(--pine)}
.drawer-nav a.menu-link.is-active{color:var(--pine)}
.drawer-nav a.menu-link.is-active::before{content:"";position:absolute;left:0;top:.6rem;bottom:.6rem;width:3px;border-radius:2px;background:var(--pine)}
.nav-drawer.open .drawer-nav a.menu-link{opacity:1;transform:none}
.nav-drawer.open .drawer-nav a.menu-link:nth-child(1){transition-delay:0ms}
.nav-drawer.open .drawer-nav a.menu-link:nth-child(2){transition-delay:30ms}
.nav-drawer.open .drawer-nav a.menu-link:nth-child(3){transition-delay:60ms}
.nav-drawer.open .drawer-nav a.menu-link:nth-child(4){transition-delay:90ms}
.drawer-foot{margin-top:auto;padding:1.25rem;border-top:1px solid var(--line);display:grid;gap:.6rem}
.drawer-foot .btn{width:100%;justify-content:center;min-height:3rem}
.drawer-contact-link{background:none;border:0;padding:0;color:var(--pine);text-decoration:underline;text-underline-offset:3px;font-size:.9rem;cursor:pointer;text-align:left;min-height:2.75rem;display:inline-flex;align-items:center}
.drawer-meta{font-size:.8rem;color:var(--ink-soft);display:grid;gap:.15rem}
.drawer-meta a{color:inherit;overflow-wrap:anywhere;text-decoration:none}
.drawer-meta a:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
@media(min-width:1024px){.nav-backdrop,.nav-drawer{display:none!important}}
@media(prefers-reduced-motion:reduce){.nav-backdrop,.nav-drawer,.drawer-nav a.menu-link{transition:none!important}.drawer-nav a.menu-link{opacity:1;transform:none}}
/* Kicker: one of two uppercase styles */
.kicker{display:flex;align-items:center;gap:.6rem;font-size:.78rem;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--ink-soft)}
.kicker::before{content:"";width:.55rem;height:.55rem;background:var(--lime-deep);flex:none}
.dark .kicker{color:var(--muted-on-dark)}
.dark .kicker::before{background:var(--lime)}
/* Buttons: sharp institutional, no pills */
.btn{display:inline-flex;align-items:center;gap:.6rem;border-radius:3px;padding:.85rem 1.4rem;min-height:2.75rem;font-size:.92rem;font-weight:500;line-height:1.2;border:1px solid transparent;transition:background .18s,color .18s,border-color .18s}
.btn svg{width:1.05rem;height:1.05rem;flex:none}
.btn-primary{background:var(--pine);color:var(--paper)}
.btn-primary:hover{background:var(--pine-hover)}
.btn-secondary{border-color:var(--ink);color:var(--ink);background:transparent}
.btn-secondary:hover{background:var(--ink);color:var(--paper)}
.dark .btn-secondary{border-color:var(--paper-on-dark);color:var(--paper-on-dark)}
.dark .btn-secondary:hover{background:var(--paper-on-dark);color:var(--pine-deep)}
.btn-small{padding:.55rem .95rem;font-size:.85rem}
/* Hero: asymmetric editorial grid */
.hero{border-bottom:1px solid var(--line);padding-block:2.5rem 3rem}
@media(min-width:900px){.hero{padding-block:3.5rem 4rem}}
.hero-grid{display:grid;gap:2.5rem}
@media(min-width:900px){.hero-grid{grid-template-columns:minmax(0,7fr) minmax(0,5fr);gap:3.5rem;align-items:start}}
.hero h1{font-family:var(--font-display);font-weight:500;font-size:clamp(1.75rem,1rem + 4.4vw,4.5rem);line-height:1.02;letter-spacing:-.02em;margin-top:1.25rem;max-width:12ch;text-wrap:balance}
.lede{font-size:1.12rem;line-height:1.65;color:var(--ink-soft);max-width:var(--measure);margin-top:1.25rem}
.lede strong{color:var(--ink);font-weight:600}
.hero-ctas{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.75rem}
@media(max-width:639px){.hero-ctas{flex-direction:column;align-items:stretch}.hero-ctas .btn{width:100%;justify-content:center}}
.hero-meta{display:flex;flex-wrap:wrap;gap:1.25rem;margin-top:2rem;padding-top:1.25rem;border-top:1px solid var(--line);font-size:.88rem;color:var(--ink-soft)}
@media(max-width:639px){.hero-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem}.hero-meta strong{font-size:1.1rem}}
.hero-meta strong{display:block;font-size:1.35rem;color:var(--ink);font-weight:600;line-height:1.1}
.hero-figure{margin:0;min-width:0}
/* Logo carousel: one seal per slide, stacked crossfade, fixed stage so
   slides never shift layout. Editorial, flat, pine on cream. */
.logo-carousel{min-width:0}
.logo-track{display:grid}
.logo-slide{grid-area:1/1;min-width:0;opacity:0;visibility:hidden;transition:opacity .45s ease,visibility 0s linear .45s}
.logo-slide.is-active{opacity:1;visibility:visible;transition:opacity .45s ease}
.logo-slide[hidden]{display:none}
.logo-stage{aspect-ratio:1/1;display:flex;align-items:center;justify-content:center;background:var(--paper-2);border:1px solid var(--line);border-radius:var(--radius);padding:clamp(1.5rem,4vw,2.5rem);overflow:hidden}
.logo-stage .ui-img{width:min(100%,15rem)}
.logo-stage .ui-img-el{width:100%;height:100%;object-fit:contain}
.logo-seal{display:block;width:min(100%,12rem);color:var(--pine)}
.logo-seal svg{display:block;width:100%;height:auto}
.logo-seal text{font-family:var(--font-display);fill:currentColor}
.logo-name{margin:.75rem 0 0;min-height:1.4em;font-size:.85rem;color:var(--ink-soft);text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.logo-nav{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-top:.75rem}
.logo-arrows{display:flex;gap:.5rem}
.logo-arrow{width:2.25rem;height:2.25rem;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:3px;background:transparent;color:var(--ink-soft);cursor:pointer}
.logo-arrow:hover{border-color:var(--pine);color:var(--pine)}
.logo-arrow svg{width:1rem;height:1rem}
.logo-dots{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;justify-content:flex-end}
.logo-dot{width:.55rem;height:.55rem;padding:0;border:1px solid var(--pine);border-radius:50%;background:transparent;cursor:pointer}
.logo-dot[aria-current=true]{background:var(--pine)}
@media(max-width:899px){.logo-stage{width:100%;max-width:22rem;margin-inline:auto}}
@media(prefers-reduced-motion:reduce){.logo-slide,.logo-slide.is-active{transition:none}}
.hero-figure figcaption{margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--line);font-size:.82rem;color:var(--ink-soft);display:flex;justify-content:space-between;gap:1rem}
/* Sections */
.section{padding-block:var(--section-y);content-visibility:auto;contain-intrinsic-size:1px 800px}
.section + .section{border-top:1px solid var(--line)}
.section-head{display:grid;gap:1rem;margin-bottom:2rem}
@media(min-width:900px){.section-head{grid-template-columns:minmax(0,4fr) minmax(0,8fr);gap:3rem;align-items:start}}
.section-head h2{font-family:var(--font-display);font-weight:500;font-size:clamp(1.375rem,1rem + 1.9vw,2.5rem);line-height:1.08;letter-spacing:-.01em;margin-top:.9rem;text-wrap:balance}
.section-head .standfirst{font-size:1.02rem;color:var(--ink-soft);max-width:var(--measure);margin-top:.9rem}
/* About: prose + hairline rows, no cards */
.about-grid{display:grid;gap:2rem}
@media(min-width:900px){.about-grid{grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:3.5rem}}
.about-prose p{color:var(--ink-soft);max-width:var(--measure)}
.about-prose p + p{margin-top:1rem}
.about-prose strong{color:var(--ink)}
.purpose-list{list-style:none;border-top:1px solid var(--line);margin-top:1.5rem}
.purpose-list li{display:grid;grid-template-columns:2.5rem 1fr;gap:1rem;padding:1.1rem 0;border-bottom:1px solid var(--line)}
.purpose-list .n{font-family:var(--font-display);font-size:1.1rem;color:var(--pine)}
.purpose-list h3{font-size:1rem;font-weight:600}
.purpose-list p{font-size:.92rem;color:var(--ink-soft);margin-top:.25rem}
/* Directory: editorial index, not cards */
.directory-tools{display:flex;flex-direction:column;gap:1rem;margin-bottom:.5rem}
@media(min-width:640px){.directory-tools{flex-direction:row;align-items:flex-end;justify-content:space-between}}
.search-field{display:grid;gap:.4rem;max-width:22rem;width:100%}
.search-field label{font-size:.82rem;font-weight:600}
.search-field input{border:1px solid var(--line);border-radius:3px;background:#FFFDF7;padding:.7rem .9rem;font:inherit;font-size:.95rem;width:100%;color:var(--ink)}
.search-field input::placeholder{color:#8A938E}
.search-field input:hover{border-color:var(--pine)}
.directory-count{font-size:.85rem;color:var(--ink-soft)}
.committee-index{list-style:none;border-top:1px solid var(--ink);margin-top:1rem}
.committee-index li{border-bottom:1px solid var(--line)}
.dir-row{display:grid;grid-template-columns:auto auto minmax(0,1fr) auto;gap:.5rem .75rem;align-items:center;padding:1.05rem .25rem;width:100%;text-align:left}
@media(min-width:640px){.dir-row{grid-template-columns:3rem 7rem minmax(0,1fr) auto 2rem}}
@media(max-width:399px){.dir-row{grid-template-columns:1.75rem auto minmax(0,1fr) 1.25rem;gap:.4rem .5rem}.dir-abbr{padding-inline:.35rem;font-size:.7rem}.dir-name{font-size:.9rem}.dir-name small{font-size:.75rem}}
.dir-num{font-size:.85rem;color:var(--ink-soft);font-variant-numeric:tabular-nums}
.dir-abbr{white-space:nowrap;flex:none;border:1px solid var(--line);border-radius:3px;padding:.15rem .5rem;font-size:.75rem;font-weight:600;letter-spacing:.06em;color:var(--pine);background:#FFFDF7}
.dir-name{font-weight:500;line-height:1.45;min-width:0;overflow-wrap:anywhere}
.dir-name small{display:block;font-weight:400;font-size:.83rem;color:var(--ink-soft);margin-top:.15rem}
.dir-meta{font-size:.8rem;color:var(--ink-soft);display:none}
@media(min-width:640px){.dir-meta{display:block;text-align:right}}
.dir-arrow{font-size:1.1rem;color:var(--ink-soft);transition:transform .18s,color .18s}
.dir-row:hover{background:#FFFDF7}
.dir-row:hover .dir-arrow{transform:translateX(4px);color:var(--pine)}
.dir-row:hover .dir-name{text-decoration:underline;text-decoration-color:var(--lime-deep);text-underline-offset:4px}
.no-results{display:none;padding:1.5rem .25rem;color:var(--ink-soft)}
.no-results.show{display:block}
 /* Committee detail: editorial member directory, side column (head + request).
    Mobile order is head, request, roster; desktop keeps head + request in a
    right rail while the main column reads like a compact staff directory. */
.committee-detail{border-top:2px solid var(--ink);padding-block:2.5rem;margin-top:2.5rem}
.committee-detail:first-of-type{margin-top:3rem}
.comm-head-block h3{font-family:var(--font-display);font-weight:500;font-size:clamp(1.125rem,1rem + 1.2vw,1.625rem);line-height:1.15;margin-top:.7rem;max-width:24ch}
.comm-grid{display:grid;gap:1.5rem;margin-top:1.5rem}
.comm-roster{display:grid;align-content:start;border-top:1px solid var(--line)}
.member-card{display:grid;grid-template-columns:5.5rem minmax(0,1fr) auto;gap:1.15rem;align-items:center;min-width:0;padding:1rem .25rem;border-bottom:1px solid var(--line);transition:background .18s ease}
.member-card:hover{background:#FFFDF7}
.member-card .member-photo{width:5.5rem;font-size:1.25rem}
.member-card .member-info{min-width:0}
.member-card .mn{font-weight:600;font-size:.92rem;line-height:1.35;overflow-wrap:anywhere}
.member-card .mp{font-size:.8rem;line-height:1.35;color:var(--ink-soft);margin-top:.15rem;overflow-wrap:anywhere}
.member-card .btn{justify-self:end;min-width:auto;white-space:nowrap;padding:.3rem .45rem;min-height:2rem;border-color:transparent;color:var(--pine);background:transparent;font-size:.76rem;font-weight:600;letter-spacing:.01em;text-decoration:underline;text-decoration-color:transparent;text-underline-offset:3px}
.member-card .btn:hover{border-color:transparent;background:var(--paper-2);color:var(--pine-hover);text-decoration-color:currentColor}
.member-card a.btn[href^="mailto:"]{overflow-wrap:anywhere;font-size:.75rem}
.comm-side{display:contents}
.comm-head-card{order:1;background:var(--paper-2);border-left:3px solid var(--pine);padding:1rem;display:grid;grid-template-columns:5.5rem minmax(0,1fr);gap:1.15rem;align-items:center}
.comm-head-card .comm-head-photo{width:100%;font-size:1.6rem}
.comm-head-card>div:last-child{min-width:0}
.comm-head-card .nm{font-weight:600;overflow-wrap:anywhere}
.comm-head-card .ps{font-size:.83rem;color:var(--ink-soft);margin-top:.15rem}
.comm-head-card .btn{margin-top:.45rem;padding:.15rem 0;min-height:0;border:0;background:transparent;color:var(--pine);font-size:.72rem;font-weight:600;letter-spacing:.02em;line-height:1.2}
.comm-head-card .btn:hover{border:0;background:transparent;color:var(--pine-hover);text-decoration:underline;text-underline-offset:3px}
@media(max-width:479px){.member-card{grid-template-columns:5rem minmax(0,1fr);gap:.9rem;padding:.9rem .25rem}.member-card .member-photo{width:5rem}.member-card .btn{grid-column:2;justify-self:start;margin-top:.35rem}.comm-head-card{grid-template-columns:5rem minmax(0,1fr);gap:.9rem;padding:.9rem}.comm-head-card .comm-head-photo{width:5rem}.comm-head-card .btn{width:auto;justify-content:center}}
.request-strip{order:2}
.comm-roster{order:3}
@media(min-width:900px){
  .comm-grid{grid-template-columns:minmax(0,1fr) minmax(17rem,20rem);gap:2.5rem;align-items:start;container-type:inline-size}
  .comm-side{display:grid;gap:1.25rem;align-content:start;container:comm-side / inline-size}
  .comm-head-card{grid-template-columns:5.5rem minmax(0,1fr);padding:1rem;gap:1.15rem}
  .comm-head-card .comm-head-photo{font-size:1.25rem}
  .comm-head-card .nm{font-size:.9rem;line-height:1.3}
  .comm-head-card .ps{font-size:.75rem}
  .comm-head-card,.request-strip,.comm-roster{order:0}
}
.comm-blurb{color:var(--ink-soft);margin-top:.75rem;max-width:var(--measure)}
.comm-facts{display:flex;flex-wrap:wrap;gap:.5rem 1.25rem;margin-top:1rem;font-size:.83rem;color:var(--ink-soft)}
.comm-facts strong{color:var(--ink);font-weight:600}
.comm-blurb{color:var(--ink-soft);margin-top:.75rem;max-width:var(--measure)}
/* Portraits: the FRAME owns the fixed 3:4 ratio — never the image element — so no
   source can stretch. Photos cover the frame with faces kept (center 20%).
   width/height attributes (600x800) match the ratio: no layout shift. */
.portrait-frame{position:relative;display:block;aspect-ratio:3/4;overflow:hidden;border-radius:8px;background:var(--paper-2);border:1px solid var(--line)}
.portrait-frame>img{width:100%;height:100%;object-fit:cover;object-position:center 20%;display:block}
.portrait-fallback{display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-family:var(--font-display);color:var(--pine)}
.portrait-frame.portrait-dark{background:#1B2F27;border-color:var(--hairline-dark);color:var(--paper-on-dark)}
.portrait-frame.portrait-dark .portrait-fallback{color:var(--paper-on-dark)}
.request-strip{margin-top:0;padding:1.1rem 1.25rem;background:var(--paper-2);border-left:4px solid var(--pine);display:flex;flex-direction:column;gap:.8rem}
@media(min-width:640px){.request-strip{flex-direction:row;align-items:center;justify-content:space-between}}
.request-strip h4{font-size:.98rem;font-weight:600;overflow-wrap:anywhere}
.request-strip p{font-size:.85rem;color:var(--ink-soft);margin-top:.2rem}
.request-strip>div:first-child{min-width:0}
.request-strip>div:last-child{flex:none}
.request-strip .btn{white-space:normal;justify-content:center}
@media(max-width:639px){.request-strip .btn{width:auto}}
@media(min-width:640px) and (max-width:799px){.request-strip{flex-direction:column;align-items:flex-start}.request-strip>div:last-child{width:auto}.request-strip .btn{width:auto}}
@container comm-side (max-width:24rem){
  .request-strip{flex-direction:column;align-items:flex-start;gap:.6rem;padding:.9rem 1rem}
  .request-strip>div:last-child{width:auto}
  .request-strip .btn{width:auto;align-self:flex-start;padding:.6rem .8rem;font-size:.8rem}
  .comm-head-card{grid-template-columns:5.5rem minmax(0,1fr);gap:1.15rem;padding:1rem}
  .comm-head-card .comm-head-photo{width:5.5rem}
  .comm-head-card .nm{font-size:.85rem}
  .comm-head-card .ps{font-size:.72rem}
  .comm-head-card .btn{margin-top:.45rem;padding:.15rem 0;font-size:.72rem}
}
/* Leadership: the one meaningful dark section */
.dark{background:var(--pine-deep);color:var(--paper-on-dark)}
.dark .section-head .standfirst,.dark .leader-role,.dark .leader-note{color:var(--muted-on-dark)}
.leader-grid{display:grid;gap:2rem;margin-top:2rem}
@media(min-width:900px){.leader-grid{grid-template-columns:minmax(0,13rem) minmax(0,1fr);gap:2.5rem;align-items:start}}
/* One card style for adviser + execs: lighter dark surface, 8px radius,
   thin light border. Adviser is the same card, larger but capped. */
.leader-card{background:#1B2F27;border:1px solid var(--hairline-dark);border-radius:8px;padding:1rem;min-width:0}
.leader-frame{width:100%;font-size:1.6rem}
.adviser figure{margin:0}
.adviser .leader-card{max-width:14rem;margin-inline:auto}
@media(min-width:900px){.adviser .leader-card{max-width:13rem;margin-inline:0}}
.adviser figcaption{margin-top:1rem;padding-top:1rem;border-top:1px solid var(--hairline-dark)}
.adviser .nm{font-weight:600;font-size:1.05rem}
.adviser .rl{font-size:.85rem;color:var(--muted-on-dark);margin-top:.15rem}
.exec-list{list-style:none;display:grid;gap:1rem;margin:0;padding:0;align-content:start}
@media(min-width:640px){.exec-list{grid-template-columns:repeat(auto-fill,minmax(15rem,1fr))}}
.exec-list .leader-card{display:grid;grid-template-columns:5.5rem minmax(0,1fr);gap:1rem;align-items:center}
@media(min-width:900px){.exec-list .leader-card{grid-template-columns:6rem minmax(0,1fr)}}
.exec-list .nm{font-weight:600;overflow-wrap:anywhere}
.exec-list .rl{font-size:.83rem;color:var(--muted-on-dark);margin-top:.15rem}
.dark .leader-card [data-contact]{width:auto;min-height:0;margin-top:.45rem;padding:.15rem 0;border:0;background:transparent;color:var(--lime);font-size:.72rem;font-weight:600;letter-spacing:.02em;line-height:1.2}
.dark .leader-card [data-contact]:hover{border:0;background:transparent;color:var(--paper-on-dark);text-decoration:underline;text-underline-offset:3px}
.leader-note{font-size:.88rem;margin-top:1.5rem;max-width:var(--measure)}
/* Requests + contact */
.howto{list-style:none;margin-top:1.5rem;border-top:1px solid var(--line)}
.howto li{padding:1rem 0;border-bottom:1px solid var(--line);display:grid;grid-template-columns:2.5rem 1fr;gap:1rem}
.howto .n{font-family:var(--font-display);color:var(--pine);font-size:1.1rem}
.howto h3{font-size:.98rem;font-weight:600}
.howto p{font-size:.9rem;color:var(--ink-soft);margin-top:.2rem}
.request-rows{border-top:1px solid var(--line);margin-top:1.5rem}
.request-row{display:flex;flex-direction:column;gap:.8rem;padding:1.25rem 0;border-bottom:1px solid var(--line)}
@media(min-width:640px){.request-row{flex-direction:row;align-items:center;justify-content:space-between}}
.request-row h3{font-size:1rem;font-weight:600}
.request-row p{font-size:.87rem;color:var(--ink-soft);margin-top:.2rem;max-width:52ch}
.request-row .actions{display:flex;gap:.6rem;flex:none;flex-wrap:wrap}
.contact-band{margin-top:2rem;background:var(--pine);color:var(--paper);border-radius:var(--radius);padding:1.75rem;display:flex;flex-direction:column;gap:1rem}
@media(min-width:768px){.contact-band{flex-direction:row;align-items:center;justify-content:space-between;padding:2rem 2.25rem}}
.contact-band h3{font-family:var(--font-display);font-weight:500;font-size:1.6rem;line-height:1.15}
.contact-band p{font-size:.9rem;opacity:.85;margin-top:.3rem}
.btn-paper{background:var(--paper);color:var(--pine)}
.btn-paper:hover{background:#fff}
/* Footer */
.site-footer{border-top:1px solid var(--line);padding-block:2.5rem 1.5rem;font-size:.9rem}
.footer-grid{display:grid;gap:2rem}
@media(min-width:768px){.footer-grid{grid-template-columns:1.4fr 1fr 1fr;gap:3rem}}
.footer-grid>*{min-width:0}
.footer-brand{display:flex;gap:.75rem;align-items:flex-start;min-width:0}
.footer-brand>div{min-width:0}
.footer-brand .ui-img{width:80px;height:80px;flex:none}
.footer-brand .ui-img-el{width:80px;height:80px;object-fit:contain}
@media(max-width:767px){.footer-brand .ui-img{width:64px;height:64px}.footer-brand .ui-img-el{width:64px;height:64px}}
.footer-brand p{font-size:.85rem;color:var(--ink-soft);margin-top:.5rem;max-width:34ch}
.site-footer h4{font-size:.8rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--ink-soft);margin-bottom:.8rem}
.site-footer ul{list-style:none;display:grid;gap:.45rem}
.site-footer a:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
address{font-style:normal;color:var(--ink-soft);font-size:.88rem;min-width:0;max-width:100%;overflow-wrap:anywhere;word-break:break-word}
address a{overflow-wrap:anywhere;word-break:break-word}
.bottom-bar{margin-top:2rem;padding-top:1.25rem;border-top:1px solid var(--line);display:flex;flex-direction:column;gap:.5rem;font-size:.8rem;color:var(--ink-soft)}
@media(min-width:640px){.bottom-bar{flex-direction:row;justify-content:space-between;align-items:center}}
.bottom-bar .admin-link{font-size:.8rem}
/* Reveal: single quiet primitive */
.reveal{opacity:0;transform:translateY(12px)}
.reveal.is-visible{opacity:1;transform:none;transition:opacity .5s var(--ease),transform .5s var(--ease)}
/* Overlays */
.overlay{position:fixed;inset:0;z-index:100;display:none;align-items:center;justify-content:center;padding:1rem}
.overlay.open{display:flex}
.backdrop{position:absolute;inset:0;background:rgba(18,31,26,.66)}
.panel{position:relative;background:var(--paper);border:1px solid var(--line);border-radius:6px;max-width:32rem;width:100%;padding:1.75rem;max-height:90svh;overflow:auto}
@media(min-width:640px){.panel{padding:2.25rem}}
.panel h3{font-family:var(--font-display);font-size:1.45rem;font-weight:500;margin:.6rem 0 1.1rem;line-height:1.2}
.panel .btn{max-width:100%}
.field{display:grid;gap:.35rem;margin-bottom:1rem}
.field label{font-size:.82rem;font-weight:600}
.field input,.field select,.field textarea{background:#FFFDF7;border:1px solid var(--line);border-radius:3px;color:var(--ink);padding:.7rem .85rem;font:inherit;font-size:.9rem;width:100%}
.field textarea{min-height:6rem;resize:vertical}
.field input[readonly]{background:var(--paper-2);color:var(--ink-soft)}
.form-error{color:#9B2C2C;font-size:.85rem;margin:-.25rem 0 1rem}
.btn:disabled{cursor:wait;opacity:.65}
.close-x{position:absolute;top:.8rem;right:.8rem;width:2.4rem;height:2.4rem;border:1px solid var(--line);border-radius:3px;font-size:1rem;line-height:1}
.close-x:hover{border-color:var(--pine);color:var(--pine)}
.form-note{font-size:.78rem;color:var(--ink-soft);margin-top:.75rem}
.success{display:none;text-align:center;padding:1rem 0}
.success.show{display:block}
.success .check{width:3rem;height:3rem;border-radius:50%;background:var(--pine);color:var(--paper);display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 1rem}
@media(prefers-reduced-motion:reduce){
  html{scroll-behavior:auto}
  *,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
  .reveal{opacity:1;transform:none}
}
</style>
<script>
  (function () {
    function redirectMalformedLoginHash() {
      if (!/^#top\/login\/?$/i.test(window.location.hash)) return;
      window.location.replace(@json(route('login')));
    }

    redirectMalformedLoginHash();
    window.addEventListener('hashchange', redirectMalformedLoginHash);
  })();
</script>
</head>
<body>
@if(($preview ?? false))
<div class="preview-bar" role="note">Draft preview — not yet published. <a href="{{ route('admin.content') }}">Back to editor</a></div>
@endif
<a class="skip-link" href="#main">Skip to main content</a>

<div class="utility" role="note" aria-label="University note">
  <div class="wrap">
    <span class="u-left">College of Health Sciences · Batangas State University, Nasugbu</span>
    <a id="utilityEmail" href="#">email</a>
  </div>
</div>

<header class="site-header">
  <div class="wrap">
    <a class="brand" href="#top" aria-label="CHS Student Council UIM home">
      <x-brand-logo size="md" />
      <span class="brand-text"><strong>Student Council</strong><span>Unified Internal Mechanism</span></span>
    </a>
    <nav class="nav-desktop" aria-label="Primary">
      <a href="#top">Home</a>
      <a href="#committees">Committees</a>
      <a href="#leadership">Leadership</a>
      <a href="#contact">Contact</a>
    </nav>
    <div class="header-actions">
      @if(config('site.show_login_link', false))
        @if(Route::has('login'))
          <a class="login-btn" href="{{ route('login') }}">Log in</a>
        @else
          <a class="login-btn" href="{{ url('/login') }}">Log in</a>
        @endif
      @endif
      <button class="burger" id="burger" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
<div class="nav-backdrop" id="navBackdrop"></div>
<aside class="nav-drawer" id="mobileMenu" role="dialog" aria-modal="true" aria-label="Site navigation" aria-hidden="true" tabindex="-1" inert>
  <div class="drawer-head">
    <a class="drawer-brand" href="#top" aria-label="CHS Student Council UIM home">
      <x-brand-logo size="md" />
      <span class="brand-text"><strong>Student Council</strong><span>Unified Internal Mechanism</span></span>
    </a>
  </div>
  <nav class="drawer-nav" aria-label="Primary">
    <a class="menu-link" href="#top">Home<span class="chev" aria-hidden="true">›</span></a>
    <a class="menu-link" href="#committees">Committees<span class="chev" aria-hidden="true">›</span></a>
    <a class="menu-link" href="#leadership">Leadership<span class="chev" aria-hidden="true">›</span></a>
    <a class="menu-link" href="#contact">Contact<span class="chev" aria-hidden="true">›</span></a>
  </nav>
  <div class="drawer-foot">
     @if(config('site.show_login_link', false))
       @if(Route::has('login'))
         <a class="btn btn-primary" href="{{ route('login') }}">Log in</a>
       @else
         <a class="btn btn-primary" href="{{ url('/login') }}">Log in</a>
       @endif
     @endif
    <button class="drawer-contact-link" data-open-contact type="button">Contact us</button>
    <p class="drawer-meta"><a id="drawerEmail" href="#">email</a><span id="drawerAddress"></span></p>
  </div>
</aside>

<main id="main">
<div id="top"></div>

<!-- Hero -->
<section class="hero" aria-labelledby="heroTitle">
  <div class="wrap hero-grid">
    <div>
      <p class="kicker" id="heroKicker">Student Council · Internal platform</p>
      <h1 id="heroTitle">Unified Internal Mechanism</h1>
      <p class="lede" id="heroLede"></p>
      <div class="hero-ctas">
        <a class="btn btn-primary" href="#committees">Explore Committees <span aria-hidden="true">→</span></a>
        <button class="btn btn-secondary" data-open-contact type="button">Contact the council</button>
      </div>
      <div class="hero-meta" aria-label="Council at a glance">
        <div><strong id="metaCommittees">3</strong><span>Committees</span></div>
        <div><strong id="metaLeaders">3</strong><span>Adviser and executives</span></div>
        <div><strong>BatStateU</strong><span>Nasugbu campus</span></div>
      </div>
    </div>
    <figure class="hero-figure">
      <x-logo-carousel :slides="$logoSlides ?? []" />
      <figcaption><span id="heroCaption">Ne Quis Post Tergum</span><span id="heroEmailCaption"></span></figcaption>
    </figure>
  </div>
</section>

<!-- About -->
<section class="section" id="about" aria-labelledby="aboutH">
  <div class="wrap">
    <div class="section-head reveal">
      <div><p class="kicker">About UIM</p><h2 id="aboutH">One place to find the right committee</h2></div>
      <p class="standfirst">The Unified Internal Mechanism is the CHS Student Council internal document repository. It brings committee information together so students can find who does what and send the right request the first time.</p>
    </div>
    <div class="about-grid">
      <div class="about-prose reveal">
        <p id="aboutP1"></p>
        <p id="aboutP2"></p>
      </div>
      <div class="reveal">
        <ul class="purpose-list">
          <li><span class="n" aria-hidden="true">a.</span><div><h3>Committee coordination</h3><p>Browse all committees, see each executive officer and roster, and open the committee responsible for your concern.</p></div></li>
          <li><span class="n" aria-hidden="true">b.</span><div><h3>Information access</h3><p>Read what each committee handles before you write. Fund documents, assistance, and academic records each have a named owner.</p></div></li>
          <li><span class="n" aria-hidden="true">c.</span><div><h3>Requests</h3><p>Send fund, assistance, or document-tracking requests through the matching form. Each form states who receives it.</p></div></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- Directory -->
<section class="section" id="committees" aria-labelledby="committeesH" style="background:#FFFDF7;border-top:1px solid var(--line);border-bottom:1px solid var(--line)">
  <div class="wrap">
  <x-ui.lazy-section label="Committee directory" minHeight="28rem">
    <div class="section-head reveal">
      <div><p class="kicker">Committee directory</p><h2 id="committeesH">Browse the committees</h2></div>
      <div>
        <p class="standfirst">Three committees. Start typing to narrow the list, then open a committee for its roster and request form.</p>
        <div class="directory-tools" style="margin-top:1.25rem">
          <div class="search-field">
            <label for="committeeSearch">Search committees</label>
            <input id="committeeSearch" type="search" placeholder="Try financial, artistry, academic" autocomplete="off" aria-describedby="directoryCount" />
          </div>
          <p class="directory-count" id="directoryCount" role="status" aria-live="polite"></p>
        </div>
      </div>
    </div>
    <ol class="committee-index reveal" id="committeeIndex"></ol>
    <p class="no-results" id="noResults">No committees match that search. Clear the search to see all three.</p>
    <div id="committeeDetails"></div>
  </x-ui.lazy-section>
  </div>
</section>

<!-- Leadership (dark, meaningful contrast) -->
<div class="dark">
<section class="section" id="leadership" aria-labelledby="leadershipH" style="border-top:0">
  <div class="wrap">
  <x-ui.lazy-section label="Leadership" minHeight="20rem">
    <div class="section-head reveal">
      <div><p class="kicker">Leadership</p><h2 id="leadershipH">Adviser and higher executives</h2></div>
      <p class="standfirst">The people accountable for the council.</p>
    </div>
    <div class="leader-grid">
      <div class="adviser reveal" id="adviserBlock"></div>
      <div class="reveal">
        <ul class="exec-list" id="execList"></ul>
        <p class="leader-note">For committee-level contacts, open the committee below. Member email addresses appear only when the council enables them. Otherwise use the Contact button on each roster row.</p>
      </div>
    </div>
  </x-ui.lazy-section>
  </div>
</section>
</div>

<!-- Requests + contact -->
<section class="section" id="contact" aria-labelledby="contactH">
  <div class="wrap">
  <x-ui.lazy-section label="Requests and contact" minHeight="18rem">
    <div class="section-head reveal">
      <div><p class="kicker">Requests and contact</p><h2 id="contactH">Reach the correct committee</h2></div>
      <div>
        <p class="standfirst">Three request types are currently supported. Each one names its recipients so you know where your message goes. For anything else, write to the council directly.</p>
        <ol class="howto">
          <li><span class="n" aria-hidden="true">1</span><div><h3>Find your committee</h3><p>Use the directory search above, then read the committee blurb and roster.</p></div></li>
          <li><span class="n" aria-hidden="true">2</span><div><h3>Open the matching request</h3><p>Funds, assistance, and document tracking each open a different form.</p></div></li>
          <li><span class="n" aria-hidden="true">3</span><div><h3>Send and wait for reply</h3><p>Forms state their recipients. The council replies by email.</p></div></li>
        </ol>
      </div>
    </div>
    <div class="request-rows reveal" id="requestRows"></div>
    <div class="contact-band reveal">
      <div><h3>Not sure where to start?</h3><p id="contactBandMail"></p></div>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <button class="btn btn-paper" data-open-contact type="button">Contact the council <span aria-hidden="true">→</span></button>
      </div>
    </div>
  </x-ui.lazy-section>
  </div>
</section>

</main>

<footer class="site-footer" aria-label="Footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <div class="footer-brand">
          <x-brand-logo size="ft" />
          <div><strong>CHS Student Council</strong><br /><span style="color:var(--ink-soft);font-size:.85rem">Unified Internal Mechanism</span></div>
        </div>
        <p>Internal document repository of the College of Health Sciences Student Council, Batangas State University, Nasugbu.</p>
      </div>
      <nav aria-label="Council"><h4>Council</h4><ul><li><a href="#top">Home</a></li><li><a href="#committees">Committees</a></li><li><a href="#leadership">Leadership</a></li><li><a href="#contact">Contact</a></li></ul></nav>
      <div>
        <h4>Contact</h4>
        <address><a id="footerEmail" href="#">email</a><br /><span>Batangas State University, Nasugbu</span></address>
        @if(config('site.show_login_link', false))
        <ul style="margin-top:1rem">
          <li>
            @if(Route::has('login'))
              <a href="{{ route('login') }}">Member Portal</a>
            @else
              <a href="{{ url('/login') }}">Member Portal</a>
            @endif
          </li>
        </ul>
        @endif
      </div>
    </div>
    <div class="bottom-bar">
      <span>© 2026 CHS Student Council, Unified Internal Mechanism. All rights reserved.</span>
      @if(config('site.show_login_link', false))
      <span class="admin-link">
        @if(Route::has('login'))
          <a href="{{ route('login') }}">Log in</a>
        @else
          <a href="{{ url('/login') }}">Log in</a>
        @endif
      </span>
      @endif
    </div>
  </div>
</footer>

<!-- Contact modal -->
<div class="overlay" id="contactModal" role="dialog" aria-modal="true" aria-labelledby="contactTitle" aria-hidden="true">
  <div class="backdrop" data-close></div>
  <div class="panel">
    <button class="close-x" data-close type="button" aria-label="Close">✕</button>
    <div id="contactFormWrap">
      <p class="kicker">Contact</p>
      <h3 id="contactTitle">Contact the council</h3>
        <form data-endpoint="{{ route('contact.store') }}" data-form-type="contact" id="contactForm" novalidate>
         <div class="field"><label for="cName">Full name</label><input id="cName" name="name" type="text" autocomplete="name" required /></div>
         <div class="field"><label for="cEmail">Email</label><input id="cEmail" name="email" type="email" autocomplete="email" required /></div>
         <div class="field"><label for="cSubject">Subject</label><input id="cSubject" name="subject" type="text" required maxlength="160" /></div>
         <div class="field"><label for="cTo">To</label><input id="cTo" type="text" readonly value="CHS Student Council" /><input id="cRecipient" name="recipient_id" type="hidden" /></div>
         <div class="field"><label for="cMsg">Message</label><textarea id="cMsg" name="message" required></textarea></div>
         <p class="form-error" id="contactError" role="alert" hidden></p>
         <button class="btn btn-primary" type="submit">Send message <span aria-hidden="true">→</span></button>
      </form>
    </div>
    <div class="success" id="contactSuccess" role="status">
      <div class="check" aria-hidden="true">✓</div>
      <h3>Message sent</h3>
      <p id="contactSuccessMsg">Thanks. The council will be in touch.</p>
      <p style="margin-top:1rem"><button class="btn btn-secondary btn-small" data-close type="button">Done</button></p>
    </div>
  </div>
</div>

<!-- Request modal -->
<div class="overlay" id="requestModal" role="dialog" aria-modal="true" aria-labelledby="requestTitle" aria-hidden="true">
  <div class="backdrop" data-close></div>
  <div class="panel">
    <button class="close-x" data-close type="button" aria-label="Close">✕</button>
    <div id="requestFormWrap">
      <p class="kicker">Request</p>
      <h3 id="requestTitle">Request</h3>
      <p class="form-note" id="requestNote"></p>
      <form id="requestForm" data-endpoint="/committees/unknown/requests" data-form-type="funds" novalidate style="margin-top:1rem"></form>
    </div>
    <div class="success" id="requestSuccess" role="status">
      <div class="check" aria-hidden="true">✓</div>
      <h3>Request received</h3>
      <p>Thanks. The committee will be in touch.</p>
      <p style="margin-top:1rem"><button class="btn btn-secondary btn-small" data-close type="button">Done</button></p>
    </div>
  </div>
</div>

<script>
/* DATA CONTRACT: identical to uim.blade.php (server $uim merged over fallback). */
const SHOW_MEMBER_EMAILS = @json(($showMemberEmails ?? false));
const FALLBACK_DATA = {
  council: {
    shortName: "CHS SC \u00B7 UIM",
    welcome: "Welcome to the College of Health Sciences Student Council",
    title: "Unified Internal Mechanism",
    tagline: "Ne Quis Post Tergum",
    email: "conahssc.nasugbu@g.batstate-u.edu.ph"
  },
  leaders: [
    { role: "Adviser", name: "Mr. Marwin Paul B. Balboa", photo: "/assets/people/balboa.webp" },
     { role: "President", name: "Pepino, Carl Steven, Tengco", photo: "/assets/people/pepino.webp" },
     { role: "VP Internal Affairs", name: "Villacrusis, JC Zylene, Castillo", photo: "/assets/people/villacrusis.webp" },
     { role: "VP External Affairs", name: "Falces, Robbie Andrei, Del Valle", photo: "/assets/people/falces.webp" }
  ],
  committees: [
    { id: "cfim", abbr: "CFIM", name: "Committee on Financial Integrity and Management", logo: "/assets/logos/cfim.webp", blurb: "Fund requests and financial support documents.", form: "funds",
      head: { name: "Panganiban, Reychelle Claire, Sobrevilla", position: "CFIM Head", photo: "/assets/people/panganiban-head.webp" },
      members: [
        { name: "De Ocampo, Alliah Jeanne, Espiritu", position: "Finance Officer", rank: 1, photo: "/assets/people/de-ocampo.webp" },
        { name: "Sanchez, Riane Myles, Vivas", position: "Deputy Finance Officer", rank: 1, photo: "/assets/people/sanchez.webp" },
        { name: "Binauhan, Lhenjamin, Pangindian", position: "Auditor", rank: 1, photo: "/assets/people/binauhan.webp" },
        { name: "Tabiolo, Jean Clouie, Mendoza", position: "CFIM Member", rank: 5, photo: "/assets/people/tabiolo.webp" },
        { name: "Macalalad, Sairylle, Pedraza", position: "CFIM Member", rank: 5, photo: "/assets/people/macalalad.webp" },
        { name: "Banaag, Precious, Macalindong", position: "CFIM Member", rank: 5, photo: "/assets/people/banaag.webp" }
      ] },
    { id: "chear", abbr: "CHEAR", name: "Committee on Honing and Enhancing Artistry and Representation", logo: "/assets/logos/chear.webp", blurb: "Assistance requests.", form: "assistance",
      head: { name: "Caponpon, Janher, Bartolome", position: "CHEAR Head", photo: "/assets/people/caponpon-head.webp" },
      members: [
        { name: "Villacrusis, JC Zylene, Castillo", position: "Facilitating Officer", rank: 1, photo: "/assets/people/villacrusis.webp" },
        { name: "Bachillar, Carl David, Magsino", position: "CHEAR Member", rank: 5, photo: "/assets/people/bachillar.webp" },
        { name: "Panaligan, Alliyah Carla, Busalla", position: "CHEAR Member", rank: 5, photo: "/assets/people/panaligan.webp" },
        { name: "Ellao, Florencio Cyner, Macalindong", position: "CHEAR Member", rank: 5, photo: "/assets/people/ellao.webp" }
      ] },
    { id: "cads", abbr: "CADS", name: "Committee on Academic Documents and Support", logo: "/assets/logos/cads.webp", blurb: "Document tracking.", form: "tracking",
      head: { name: "Griño, Alliah Mie, Abiado", position: "CADS Head", photo: "/assets/people/grino-head.webp" },
      members: [
        { name: "Balondo, Lance Josef, Carumba", position: "Secretary General", rank: 1, photo: "/assets/people/balondo.webp" },
        { name: "Emam, Rania, Maruhom", position: "Deputy Secretary", rank: 1, photo: "/assets/people/emam.webp" },
        { name: "Dabu, Latria-Nicole, Landicho", position: "CADS Member", rank: 5, photo: "/assets/people/dabu.webp" },
        { name: "Pantoja, Rhain Huone, Diaz", position: "CADS Member", rank: 5, photo: "/assets/people/pantoja.webp" },
        { name: "Mendoza, Krizel Ann, Miranda", position: "CADS Member", rank: 5, photo: "/assets/people/mendoza-cads.webp" }
      ] }
  ]
};
const SERVER_DATA = @json($uim ?? null);
const DATA = SERVER_DATA ?? FALLBACK_DATA;
const REQUEST_ROUTE_TEMPLATE = @json(route('member.committee-requests.create', ['committee' => '__COMMITTEE__']));

const FORM_DEFS = {
  funds: { title: "Request Funds or Submit Financial Supporting Documents", note: "Sent directly to all CFIM members.",
    fields: [
      { name: "name", label: "Full name", type: "text", required: true },
      { name: "email", label: "Email", type: "email", required: true },
      { name: "org", label: "Organization/Department", type: "text", required: true },
      { name: "request_type", label: "Request type", type: "select", options: ["Fund request", "Supporting documents"], required: true },
      { name: "amount", label: "Amount", type: "number" },
      { name: "description", label: "Description", type: "textarea", required: true },
      { name: "attachment", label: "Attachment", type: "file" }
    ] },
  assistance: { title: "Request for Assistance", note: "Sent directly to the CHEAR Head and all CHEAR members.",
    fields: [
      { name: "name", label: "Full name", type: "text", required: true },
      { name: "email", label: "Email", type: "email", required: true },
      { name: "org", label: "Organization/Department", type: "text", required: true },
      { name: "assistance_type", label: "Type of assistance", type: "text", required: true },
      { name: "event_date", label: "Event/date needed", type: "text", required: true },
      { name: "details", label: "Details", type: "textarea", required: true }
    ] },
  tracking: { title: "Document Tracking", note: "Sent directly to all CADS members.",
    fields: [
      { name: "name", label: "Full name", type: "text", required: true },
      { name: "email", label: "Email", type: "email", required: true },
      { name: "doc_title", label: "Document title", type: "text", required: true },
      { name: "tracking_no", label: "Document Tracking Number", type: "text", placeholder: "CADS-2026-0001", required: true },
      { name: "notes", label: "Notes", type: "textarea" }
    ] }
};

const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
function esc(s){ return String(s ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c])); }
/* Given + surname initials for no-photo tiles (e.g. "JCD" -> "JD"). */
function initialsOf(name){
  const t = String(name || "").trim().split(/\s+/).filter(Boolean);
  if(!t.length) return "?";
  const first = t[0][0] || "", last = t.length > 1 ? (t[t.length - 1][0] || "") : "";
  return (first + last).toUpperCase();
}
/* Cropped uploads follow the -portrait-600x800 naming: offer the 300px copy. */
function portraitSrcset(photo){
  if(/-portrait-600x800\.(webp|jpe?g)$/.test(photo)){
    return photo.replace(/-portrait-600x800(\.\w+)$/, "-portrait-300x400$1") + " 300w, " + photo + " 600w";
  }
  return "";
}
/* Portrait frame: ratio lives on the wrapper, img covers it — never stretched.
   dims (600x800) match the 3:4 frame so space is reserved (no CLS). */
function photoFrame(person, sizeCls, dark){
  const frameCls = "portrait-frame " + sizeCls + (dark ? " portrait-dark" : "");
  const fb = '<span class="portrait-fallback" aria-hidden="true">' + esc(initialsOf(person.name)) + "</span>";
  if(!person.photo){
    return '<span class="' + frameCls + '" aria-hidden="true">' + fb + "</span>";
  }
  const ss = portraitSrcset(person.photo);
   return '<span class="' + frameCls + '">' + String.fromCharCode(60) + 'img src="' + esc(person.photo) + '"' +
    (ss ? ' srcset="' + esc(ss) + '" sizes="(max-width:640px) 40vw, 160px"' : "") +
    ' alt="' + esc(person.name) + '" width="600" height="800" loading="lazy" decoding="async"' +
    ' onerror="this.outerHTML=\'<span class=&quot;portrait-fallback&quot; aria-hidden=&quot;true&quot;>' + esc(initialsOf(person.name)) + '</span>\'" /></span>';
}
function photoOrInitial(person, cls){ return photoFrame(person, cls, false); }

/* Hero + about (verified copy only) */
(function(){
  const c = DATA.council;
  document.getElementById("heroLede").innerHTML = "<strong>"+esc(c.welcome)+".</strong> "+esc("The "+c.title+" is its internal document repository: one directory for committees, leadership, and requests.");
  document.getElementById("heroCaption").textContent = c.tagline || "";
  document.getElementById("metaCommittees").textContent = DATA.committees.length;
  document.getElementById("metaLeaders").textContent = DATA.leaders.length;
  const util = document.getElementById("utilityEmail"); util.textContent = c.email; util.href = "mailto:"+c.email;
  const foot = document.getElementById("footerEmail"); foot.textContent = c.email; foot.href = "mailto:"+c.email;
  const cap = document.getElementById("heroEmailCaption"); if(cap) cap.textContent = c.email;
  const band = document.getElementById("contactBandMail"); if(band) band.textContent = "Write to "+c.email+" or open a request below.";
  const dMail = document.getElementById("drawerEmail"); if(dMail){ dMail.textContent = c.email; dMail.href = "mailto:"+c.email; }
  const dAddr = document.getElementById("drawerAddress"); if(dAddr) dAddr.textContent = c.address || "Batangas State University, Nasugbu";
  document.getElementById("aboutP1").textContent = c.welcome+" — the "+c.title+" keeps council work findable. Instead of asking around, students open the directory, read what each committee handles, and contact the right people.";
  document.getElementById("aboutP2").textContent = "It covers "+DATA.committees.length+" committees under one council account ("+c.email+").";
})();

/* Directory index + details (same 12 committees, anchor-linked) */
const indexEl = document.getElementById("committeeIndex");
const detailsEl = document.getElementById("committeeDetails");
const countEl = document.getElementById("directoryCount");
const searchEl = document.getElementById("committeeSearch");
function formLabel(f){ return { funds: "Fund requests", assistance: "Assistance", tracking: "Doc. tracking" }[f] || "Info only"; }
function renderDirectory(filter){
  const q = (filter||"").trim().toLowerCase();
  indexEl.innerHTML = "";
  let shown = 0;
  DATA.committees.forEach(function(c, i){
    const hay = (c.abbr+" "+c.name+" "+(c.blurb||"")).toLowerCase();
    const match = !q || hay.includes(q);
    const num = String(i+1).padStart(2,"0");
    const li = document.createElement("li");
    li.dataset.cid = c.id;
    if(!match) li.style.display = "none"; else shown++;
    const memberCount = (c.members?c.members.length:0)+1;
    li.innerHTML =
      '<a class="dir-row" href="#committee-'+esc(c.id)+'" aria-label="'+esc(c.name)+'">'+
      '<span class="dir-num">'+num+'</span>'+
      '<span class="dir-abbr">'+esc(c.abbr)+'</span>'+
      '<span class="dir-name">'+esc(c.name)+'<small>'+esc(c.blurb || formLabel(c.form)+" · "+memberCount+" members")+'</small></span>'+
      '<span class="dir-meta">'+esc(formLabel(c.form))+'</span>'+
      '<span class="dir-arrow" aria-hidden="true">→</span></a>';
    indexEl.appendChild(li);
  });
  countEl.textContent = "Showing "+shown+" of "+DATA.committees.length+" committees";
  document.getElementById("noResults").classList.toggle("show", shown===0);
  Array.prototype.forEach.call(detailsEl.children, function(sec){
    const c = DATA.committees.find(function(x){ return "committee-"+x.id === sec.id; });
    if(!c) return;
    const hay = (c.abbr+" "+c.name+" "+(c.blurb||"")).toLowerCase();
    sec.style.display = (!q || hay.includes(q)) ? "" : "none";
  });
}
function renderDetails(){
  detailsEl.innerHTML = "";
  DATA.committees.forEach(function(c, i){
    const sec = document.createElement("article");
    sec.className = "committee-detail reveal";
    sec.id = "committee-"+c.id;
    sec.setAttribute("aria-label", c.name);
    const num = String(i+1).padStart(2,"0");
    const sorted = (c.members||[]).slice().sort(function(a,b){ return a.rank-b.rank; });
    let cards = sorted.map(function(m){
       const contact = '<button class="btn btn-secondary" type="button" data-contact data-recipient-id="'+esc(m.contact_id || '')+'" data-to="'+esc(c.abbr+": "+m.name+" ("+m.position+")")+'">Contact →</button>';
      return '<div class="member-card">'+photoOrInitial(m, "member-photo")+'<div class="member-info"><div class="mn">'+esc(m.name)+'</div><div class="mp">'+esc(m.position)+'</div></div>'+contact+'</div>';
    }).join("");
     const headCard = '<div class="comm-head-card">'+photoOrInitial(c.head, "comm-head-photo")+'<div><div class="nm">'+esc(c.head.name)+'</div><div class="ps">'+esc(c.head.position)+' · '+esc(c.abbr)+'</div><button class="btn btn-secondary" type="button" data-contact data-recipient-id="'+esc(c.head.contact_id || '')+'" data-to="'+esc(c.abbr+": "+c.head.name+" ("+c.head.position+")")+'">Contact →</button></div></div>';
    const formBlock = (c.form && FORM_DEFS[c.form])
      ? '<div class="request-strip"><div><h4>'+esc(FORM_DEFS[c.form].title)+'</h4><p>'+esc(FORM_DEFS[c.form].note)+'</p></div><div><button class="btn btn-primary" type="button" data-open-request="'+esc(c.form)+'" data-committee="'+esc(c.id)+'">Start request →</button></div></div>'
       : '<div class="request-strip"><div><h4>Information only</h4><p>This committee has no request form. Use the general contact for this committee.</p></div><div><button class="btn btn-secondary" type="button" data-contact data-recipient-id="'+esc(c.head.contact_id || '')+'" data-to="'+esc(c.abbr+": "+c.head.name)+'">Contact →</button></div></div>';
    sec.innerHTML =
      '<p class="kicker">'+esc(c.abbr)+' · '+num+' / '+String(DATA.committees.length).padStart(2,"0")+'</p>'+
      '<div class="comm-head-block"><h3>'+esc(c.name)+'</h3>'+
      (c.blurb ? '<p class="comm-blurb">'+esc(c.blurb)+'</p>' : "")+
      '<div class="comm-facts"><span><strong>'+(sorted.length+1)+'</strong> members</span><span>'+esc(formLabel(c.form))+'</span></div></div>'+
      '<div class="comm-grid"><div class="comm-roster" aria-label="Roster for '+esc(c.name)+'">'+cards+'</div>'+
      '<div class="comm-side">'+headCard+formBlock+'</div></div>';
    detailsEl.appendChild(sec);
  });
}
renderDetails();
renderDirectory("");
searchEl.addEventListener("input", function(){ renderDirectory(searchEl.value); });

/* Leadership: adviser featured, execs as rows */
(function(){
  const adv = document.getElementById("adviserBlock");
  const list = document.getElementById("execList");
  const leaders = DATA.leaders || [];
  const adviser = leaders.find(function(l){ return /adviser/i.test(l.role); }) || leaders[0];
  const rest = leaders.filter(function(l){ return l !== adviser; });
  function darkPhoto(p, cls){
    return photoFrame(p, cls, true);
  }
  if(adviser){
     adv.innerHTML = '<figure class="leader-card"><div>'+darkPhoto(adviser,"leader-frame")+'</div><figcaption><div class="nm">'+esc(adviser.name)+'</div><div class="rl">'+esc(adviser.role)+'</div><button class="btn btn-secondary btn-small" type="button" data-contact data-recipient-id="'+esc(adviser.contact_id || '')+'" data-to="'+esc(adviser.name+" ("+adviser.role+")")+'">Contact</button></figcaption></figure>';
  }
  list.innerHTML = rest.map(function(p){
     return '<li class="leader-card"><div>'+darkPhoto(p,"leader-frame")+'</div><div><div class="nm">'+esc(p.name)+'</div><div class="rl">'+esc(p.role)+'</div><button class="btn btn-secondary btn-small" type="button" data-contact data-recipient-id="'+esc(p.contact_id || '')+'" data-to="'+esc(p.name+" ("+p.role+")")+'">Contact</button></div></li>';
  }).join("");
})();

/* Request rows (contact section): only supported forms, no invented features */
(function(){
  const host = document.getElementById("requestRows");
  const owners = { funds: "CFIM", assistance: "CHEAR", tracking: "CADS" };
  host.innerHTML = Object.keys(FORM_DEFS).map(function(key){
    const d = FORM_DEFS[key];
    const owner = DATA.committees.find(function(c){ return c.form === key; });
    const ownerAbbr = owner ? owner.abbr : owners[key];
    return '<div class="request-row"><div><h3>'+esc(d.title)+'</h3><p>'+esc(d.note)+' ('+esc(ownerAbbr)+')</p></div>'+
      '<div class="actions"><button class="btn btn-primary btn-small" type="button" data-open-request="'+esc(key)+'" data-committee="'+esc(owner?owner.id:owners[key].toLowerCase())+'">Start request →</button></div></div>';
  }).join("");
})();

/* Reveal: one quiet observer */
(function(){
  const els = document.querySelectorAll(".reveal");
  if(reduced || !("IntersectionObserver" in window)){ els.forEach(function(e){ e.classList.add("is-visible"); }); return; }
  const io = new IntersectionObserver(function(entries){
    entries.forEach(function(e){ if(e.isIntersecting){ e.target.classList.add("is-visible"); io.unobserve(e.target); } });
  }, { threshold: .12 });
  els.forEach(function(e){ io.observe(e); });
})();

/* Drawer nav: right-side panel over dimmed page. Single 1024px breakpoint
   token shared with CSS (.nav-desktop / .burger). No URL/history change on
   open/close; in-page links close first, hydrate lazy sections (same as
   ui.js), then scroll. */
const burger = document.getElementById("burger");
const mobileMenu = document.getElementById("mobileMenu");
const navBackdrop = document.getElementById("navBackdrop");
const pageBehind = Array.from(document.querySelectorAll("#main, .site-footer, .utility"));
function setPageInert(on){ pageBehind.forEach(function(el){ el.inert = on; }); }
function closeMenu(returnFocus){
  if(!mobileMenu.classList.contains("open")) return;
  mobileMenu.classList.remove("open");
  navBackdrop.classList.remove("open");
  mobileMenu.setAttribute("aria-hidden","true");
  mobileMenu.inert = true;
  burger.setAttribute("aria-expanded","false");
  burger.setAttribute("aria-label","Open menu");
  document.documentElement.style.overflow = "";
  setPageInert(false);
  if(returnFocus) burger.focus({ preventScroll: true });
}
function openMenu(){
  mobileMenu.classList.add("open");
  navBackdrop.classList.add("open");
  mobileMenu.setAttribute("aria-hidden","false");
  mobileMenu.inert = false;
  burger.setAttribute("aria-expanded","true");
  burger.setAttribute("aria-label","Close menu");
  document.documentElement.style.overflow = "hidden";
  setPageInert(true);
  mobileMenu.focus({ preventScroll: true });
}
function goToHash(hash){
  let target = null;
  try { target = document.querySelector(hash); } catch (err) { return; }
  if(!target) return;
  if(window.UIMLazy && window.UIMLazy.hydrate){
    const sec = target.closest ? target.closest("[data-lazy-section]") : null;
    if(sec) window.UIMLazy.hydrate(sec);
    if(target.querySelectorAll) target.querySelectorAll("[data-lazy-section]").forEach(function(s){ window.UIMLazy.hydrate(s); });
  }
  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  if(target.scrollIntoView) target.scrollIntoView(reduce ? { behavior: "auto", block: "start" } : { behavior: "smooth", block: "start" });
   if(window.location.hash !== hash){
     try { history.pushState(null, "", hash); } catch (err) {}
   }
}
document.addEventListener("click", function(e){
  if(e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
  const a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
  if(!a || a.closest("#mobileMenu")) return;
  const hash = a.getAttribute("href");
  if(!hash || hash.length < 2) return;
  e.preventDefault();
  goToHash(hash);
});
window.addEventListener("popstate", function(){
  if(window.location.hash) goToHash(window.location.hash);
});
burger.addEventListener("click", function(){
  if(mobileMenu.classList.contains("open")) closeMenu(true);
  else openMenu();
});
if(navBackdrop) navBackdrop.addEventListener("click", function(){ closeMenu(true); });
mobileMenu.addEventListener("click", function(e){
  const a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
  if(!a) return;
  const hash = a.getAttribute("href");
  if(!hash || hash.length < 2) return;
  e.preventDefault();
   closeMenu(true);
  setTimeout(function(){ goToHash(hash); }, 60);
});
mobileMenu.inert = true;
const desktopMQ = window.matchMedia("(min-width:1024px)");
function onDesktopChange(e){ if(e.matches) closeMenu(false); }
if(desktopMQ.addEventListener) desktopMQ.addEventListener("change", onDesktopChange);
else if(desktopMQ.addListener) desktopMQ.addListener(onDesktopChange);
/* Active-section indicator: same IntersectionObserver pattern as .reveal above */
(function(){
  const links = Array.from(mobileMenu.querySelectorAll(".drawer-nav a.menu-link"));
  if(!links.length || !("IntersectionObserver" in window)) return;
  const byHash = {};
  links.forEach(function(a){ byHash[a.getAttribute("href")] = a; });
  function setActive(hash){
    links.forEach(function(a){
      if(a.getAttribute("href") === hash){ a.classList.add("is-active"); a.setAttribute("aria-current", "true"); }
      else { a.classList.remove("is-active"); a.removeAttribute("aria-current"); }
    });
  }
  const targets = ["#top", "#committees", "#leadership", "#contact"]
    .map(function(h){ try { return document.querySelector(h); } catch (err) { return null; } })
    .filter(Boolean);
  if(!targets.length) return;
  const io = new IntersectionObserver(function(entries){
    entries.forEach(function(e){
      if(e.isIntersecting) setActive("#" + e.target.id);
    });
  }, { rootMargin: "-40% 0px -55% 0px", threshold: 0 });
  targets.forEach(function(t){ io.observe(t); });
})();
/* Swipe-right-to-close on touch (small threshold, passive listeners) */
(function(){
  let startX = null, startY = null;
  mobileMenu.addEventListener("touchstart", function(e){
    const t = e.touches[0];
    startX = t.clientX; startY = t.clientY;
  }, { passive: true });
  mobileMenu.addEventListener("touchend", function(e){
    if(startX === null) return;
    const t = e.changedTouches[0];
    const dx = t.clientX - startX, dy = t.clientY - startY;
    startX = startY = null;
    if(dx > 48 && Math.abs(dx) > Math.abs(dy)) closeMenu(false);
  }, { passive: true });
})();
document.addEventListener("keydown", function(e){
  if(!mobileMenu.classList.contains("open")) return;
  if(e.key === "Tab"){
    const items = Array.from(mobileMenu.querySelectorAll('a[href], button:not([disabled])')).filter(function(el){ return el.offsetParent !== null; });
    if(!items.length) return;
    const first = items[0], last = items[items.length - 1];
    if(e.shiftKey && document.activeElement === first){ e.preventDefault(); last.focus(); }
    else if(!e.shiftKey && document.activeElement === last){ e.preventDefault(); first.focus(); }
  }
});

const contactModal = document.getElementById("contactModal");
const requestModal = document.getElementById("requestModal");
function openOverlay(el){ el.classList.add("open"); el.setAttribute("aria-hidden","false"); document.documentElement.style.overflow="hidden"; const f = el.querySelector("input:not([readonly]),textarea,select"); if(f) setTimeout(function(){ f.focus(); }, 80); }
function closeOverlay(el){ el.classList.remove("open"); el.setAttribute("aria-hidden","true"); document.documentElement.style.overflow=""; }
 function openContact(recipientId, to){
  document.getElementById("contactFormWrap").style.display = "";
  document.getElementById("contactSuccess").classList.remove("show");
   document.getElementById("cRecipient").value = recipientId || DATA.council.contact_id || "";
   document.getElementById("cTo").value = to || DATA.council.shortName || "CHS Student Council";
   document.getElementById("contactError").hidden = true;
  closeMenu(); openOverlay(contactModal);
}
const FIELD_TPL = {
  text: function(f){ return '<div class="field"><label>'+esc(f.label)+'</label><input name="'+esc(f.name)+'" type="text" '+(f.placeholder?'placeholder="'+esc(f.placeholder)+'" ':"")+(f.required?"required":"")+' /></div>'; },
  email: function(f){ return '<div class="field"><label>'+esc(f.label)+'</label><input name="'+esc(f.name)+'" type="email" '+(f.required?"required":"")+' /></div>'; },
  number: function(f){ return '<div class="field" data-amount><label>'+esc(f.label)+'</label><input name="'+esc(f.name)+'" type="number" min="0" step="0.01" /></div>'; },
  textarea: function(f){ return '<div class="field"><label>'+esc(f.label)+'</label><textarea name="'+esc(f.name)+'" '+(f.required?"required":"")+'></textarea></div>'; },
  select: function(f){ return '<div class="field"><label>'+esc(f.label)+'</label><select name="'+esc(f.name)+'" '+(f.required?"required":"") +'>'+f.options.map(function(o){ return '<option>'+esc(o)+'</option>'; }).join("")+'</select></div>'; },
  file: function(f){ return '<div class="field"><label>'+esc(f.label)+'</label><input name="'+esc(f.name)+'" type="file" /></div>'; }
};
function openRequest(type, committeeId){
  const def = FORM_DEFS[type]; if(!def) return;
  closeMenu();
  document.getElementById("requestFormWrap").style.display = "";
  document.getElementById("requestSuccess").classList.remove("show");
  document.getElementById("requestTitle").textContent = def.title;
  document.getElementById("requestNote").textContent = def.note;
  const form = document.getElementById("requestForm");
  form.dataset.formType = type; form.dataset.endpoint = "/committees/"+committeeId+"/requests";
  form.innerHTML = def.fields.map(function(f){ return FIELD_TPL[f.type](f); }).join("") +
    '<button class="btn btn-primary" type="submit">Submit request →</button><p class="form-note">'+esc(def.note)+'</p>';
  const sel = form.querySelector('select[name="request_type"]'), amt = form.querySelector("[data-amount]");
  if(sel && amt){ const toggle = function(){ amt.style.display = sel.value === "Fund request" ? "" : "none"; }; sel.addEventListener("change", toggle); toggle(); }
  openOverlay(requestModal);
}
document.addEventListener("click", function(e){
 if(e.target.closest("[data-open-contact]")){ openContact(DATA.council.contact_id, DATA.council.shortName); return; }
  const dc = e.target.closest("[data-contact]");
 if(dc){ openContact(dc.dataset.recipientId, dc.dataset.to || "CHS Student Council"); return; }
   const rq = e.target.closest("[data-open-request]");
   if(rq){ window.location.href = REQUEST_ROUTE_TEMPLATE.replace('__COMMITTEE__', encodeURIComponent(rq.dataset.committee)); return; }
  if(e.target.closest("[data-close]")){ const ov = e.target.closest(".overlay"); if(ov) closeOverlay(ov); return; }
});
document.addEventListener("keydown", function(e){ if(e.key === "Escape"){ [contactModal, requestModal].forEach(function(o){ if(o.classList.contains("open")) closeOverlay(o); }); closeMenu(true); } });
 document.getElementById("contactForm").addEventListener("submit", async function(e){
   e.preventDefault();
   const form = this, error = document.getElementById("contactError"), button = form.querySelector("button[type=submit]");
   error.hidden = true; button.disabled = true;
   try {
     const response = await fetch(form.dataset.endpoint, { method: "POST", headers: { "Accept": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content }, body: new FormData(form) });
     const body = await response.json().catch(() => ({}));
     if (!response.ok) {
       error.textContent = body.message || Object.values(body.errors || {}).flat()[0] || "We could not send your message. Please try again.";
       error.hidden = false;
       return;
     }
     document.getElementById("contactSuccessMsg").textContent = body.message || "Your message was sent.";
     document.getElementById("contactFormWrap").style.display = "none";
     document.getElementById("contactSuccess").classList.add("show");
   } catch (err) {
     error.textContent = "We could not send your message. Please try again.";
     error.hidden = false;
   } finally { button.disabled = false; }
 });
</script>
<script type="module" src="{{ asset('js/ui.js') }}"></script>
</body>
</html>
