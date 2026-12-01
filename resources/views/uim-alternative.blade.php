{{-- CHS SC UIM — Live landing page (editorial concept).
     Served at `/` via LandingController; admin draft preview via PublishController.
     DATA CONTRACT: identical to uim.blade.php. Optional server `$uim` merged over FALLBACK_DATA.
     Only published, public data must be passed as `$uim`. Never pass drafts, member emails
     beyond `$showMemberEmails` policy, or private CMS fields. When `$uim` is absent,
     the bundled FALLBACK_DATA below is used (with provisional directory records).
     Forms use the same data-endpoint patterns as original:
       funds/assistance/tracking → /committees/{id}/requests, contact → /contact. --}}
@php
  $published = is_array($uim ?? null) ? $uim : [];
  $publishedCouncil = is_array($published['council'] ?? null) ? $published['council'] : [];
  $safePublicUrl = static function ($value): ?string {
      $value = is_string($value) ? trim($value) : '';
      if ($value === '') {
          return null;
      }
      if (str_starts_with($value, '#') || preg_match('#^/(?!/)#', $value) || preg_match('#^https?://#i', $value)) {
          return $value;
      }

      return null;
  };
  $navItems = collect($published['navigation'] ?? [])
      ->filter(fn ($item): bool => is_array($item) && filled($item['label'] ?? null) && $safePublicUrl($item['href'] ?? null) !== null)
      ->map(fn ($item): array => ['label' => (string) $item['label'], 'href' => (string) $safePublicUrl($item['href'])])
      ->values();
  if ($navItems->isEmpty()) {
      $navItems = collect([
          ['label' => 'Home', 'href' => '#top'],
          ['label' => 'About', 'href' => '#about'],
          ['label' => 'Committees', 'href' => config('landing.show_directory') ? '#committees' : '#mainPanels'],
          ['label' => 'Requests', 'href' => '#contact'],
          ['label' => 'Contact', 'href' => '#contact'],
      ]);
  }
  $councilLogo = $safePublicUrl($publishedCouncil['logo'] ?? null) ?? '/assets/logos/chs-sc-logo-128.png';
  $footerNote = is_array($published['footer'] ?? null) && is_string($published['footer']['note'] ?? null) && $published['footer']['note'] !== ''
      ? $published['footer']['note']
      : '© 2026 CHS Student Council · Unified Internal Mechanism. All rights reserved.';
  $heroWelcome = is_string($publishedCouncil['welcome'] ?? null) && $publishedCouncil['welcome'] !== ''
      ? $publishedCouncil['welcome']
      : 'Batangas State University · Nasugbu';
  $heroHeading = is_string($publishedCouncil['title'] ?? null) && $publishedCouncil['title'] !== ''
      ? $publishedCouncil['title']
      : 'Know who serves your college.';
@endphp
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
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Condensed:wght@500;600;700&family=Onest:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" data-font-stylesheet />
<noscript><link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Condensed:wght@500;600;700&family=Onest:wght@400;500;600;700&display=swap" rel="stylesheet" /></noscript>
<noscript><style>.burger,.nav-backdrop{display:none!important}.nav-drawer{position:static!important;transform:none!important;visibility:visible!important;width:auto!important;height:auto!important;border-bottom:1px solid var(--line);box-shadow:none!important}.drawer-nav a.menu-link{opacity:1!important;transform:none!important}</style></noscript>
<link rel="stylesheet" href="{{ asset('css/ui.css') }}" />
<link rel="stylesheet" href="{{ asset('css/convenience.css') }}?v={{ filemtime(public_path('css/convenience.css')) }}">
<style>
/* TODO: confirm web-font license */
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
  --font-display:"Poppins",system-ui,-apple-system,"Segoe UI",sans-serif;
  --font-body:"Onest",system-ui,-apple-system,"Segoe UI",sans-serif;
  --ease:cubic-bezier(.16,1,.3,1);
  --measure:68ch;
}
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
html{scroll-behavior:smooth;scrollbar-gutter:stable}
html.locked{position:relative;overflow:hidden;height:100%}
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
.skip-link{position:absolute;top:-48px;left:1rem;z-index:200;display:inline-flex;align-items:center;min-height:44px;background:var(--ink);color:var(--paper);padding:.6rem 1rem;font-size:.875rem;border-radius:var(--radius);transition:top .15s}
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
.brand{display:flex;align-items:center;gap:.75rem;min-width:0;min-height:44px}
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
.burger{display:inline-flex;flex:0 0 44px;flex-direction:column;justify-content:center;align-items:center;gap:5px;width:44px;height:44px;background:none;border:0}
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
.drawer-brand{display:flex;align-items:center;gap:.65rem;min-width:0;min-height:44px;text-decoration:none}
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
.drawer-meta a{display:inline-flex;align-items:center;min-height:44px;color:inherit;overflow-wrap:anywhere;text-decoration:none}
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
.logo-stage{aspect-ratio:1/1;display:flex;align-items:center;justify-content:center;background:transparent;border:0;border-radius:0;padding:0;overflow:hidden}
.logo-stage .ui-img{width:min(100%,18rem);aspect-ratio:1;border-radius:50%;background:transparent;overflow:hidden;display:flex;align-items:center;justify-content:center}
.logo-stage .ui-img-el{width:100%;height:100%;object-fit:contain}
.logo-seal{display:block;width:min(100%,12rem);color:var(--pine)}
.logo-seal svg{display:block;width:100%;height:auto}
.logo-seal text{font-family:var(--font-display);fill:currentColor}
.logo-name{margin:.75rem 0 0;min-height:1.4em;font-size:.85rem;color:var(--ink-soft);text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.logo-nav{display:flex;align-items:center;justify-content:flex-start;margin-top:.75rem}
.logo-dots{display:flex;align-items:center;gap:0;flex:1 1 0;min-width:0;max-width:100%;flex-wrap:nowrap;justify-content:flex-start;overflow:visible}
.logo-dot{position:relative;display:inline-grid;place-items:center;flex:none;width:36px;height:44px;padding:0;border:0;border-radius:50%;background:transparent;cursor:pointer}
.logo-dot::before{content:"";width:7px;height:7px;border:1px solid var(--pine);border-radius:50%;background:transparent}
.logo-dot[aria-current=true]::before{background:var(--pine)}
.logo-dot:focus-visible{outline:2px solid var(--pine);outline-offset:1px}
@media(max-width:899px){.logo-stage{width:100%;max-width:22rem;margin-inline:auto}}
@media(prefers-reduced-motion:reduce){.logo-slide,.logo-slide.is-active{transition:none}}
.hero-figure figcaption{margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--line);font-size:.82rem;color:var(--ink-soft);display:flex;justify-content:space-between;gap:1rem}
/* Sections */
.section{padding-block:var(--section-y)}
.directory-drawer{background:var(--paper);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.directory-toggle-wrap{display:flex;justify-content:center;padding-block:1.35rem}
.directory-toggle{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;gap:.35rem;min-width:12rem;padding:.35rem .75rem;color:var(--pine);font-size:clamp(.9rem, .8rem + .35vw, 1.1rem);font-weight:600;letter-spacing:.01em;text-align:center;text-decoration:none;background:transparent}
.directory-toggle:hover,.directory-toggle:focus-visible{text-decoration:none;background:transparent;color:var(--pine)}
.directory-toggle-arrow{display:inline-block;font-size:1.45rem;font-weight:400;line-height:1;opacity:.84;will-change:transform;animation:directory-toggle-arrow-float 2.8s cubic-bezier(.45,0,.55,1) infinite}
.directory-toggle:hover .directory-toggle-arrow,.directory-toggle:focus-visible .directory-toggle-arrow{opacity:1;animation-duration:2.1s}
.directory-toggle-label{order:1}
.directory-toggle[aria-expanded=true] .directory-toggle-arrow{order:1}
.directory-toggle[aria-expanded=true] .directory-toggle-label{order:2}
@keyframes directory-toggle-arrow-float{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(0,7px,0)}}
@media(prefers-reduced-motion:reduce){.directory-toggle-arrow,.directory-toggle:hover .directory-toggle-arrow,.directory-toggle:focus-visible .directory-toggle-arrow{animation:none;transform:none}}
.directory-drawer.is-transitioning .directory-toggle-arrow{animation-play-state:paused}
.directory-panel{height:0;overflow:hidden;transition:height .34s var(--ease)}
.directory-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;margin:0;padding-block:1rem 1.75rem;align-items:stretch}
.directory-card{display:grid;grid-template-rows:1fr auto;align-content:start;gap:1rem;min-width:0;min-height:10rem;height:100%;padding:1rem;background:#FFFDF7;border:1px solid var(--line);border-top:2px solid var(--pine)}
.directory-card[hidden]{display:none}
.directory-card-top{display:grid;gap:1rem;align-items:start}
.directory-card-top img{width:4rem;height:4rem;object-fit:contain;border:1px solid var(--line);padding:.35rem;background:var(--paper-2)}
.directory-mark{display:flex;align-items:center;justify-content:center;width:4rem;height:4rem;background:var(--paper-2);color:var(--pine);font-size:.7rem;font-weight:600;letter-spacing:.05em;text-align:center}
.directory-card h3{font-family:var(--font-display);font-size:1.25rem;font-weight:500;line-height:1.1;margin-top:.35rem;overflow-wrap:break-word}
.directory-card-copy>p{margin-top:.6rem;color:var(--ink-soft);font-size:.88rem}
.directory-empty{margin-top:.7rem;font-size:.78rem;color:var(--ink-soft)}
.directory-card-copy>.directory-empty{margin-top:.8rem}
.directory-meta{display:flex;flex-wrap:wrap;gap:.35rem .8rem;margin-top:.75rem;color:var(--ink-soft);font-size:.76rem}
.directory-card>.btn{justify-self:start}
.directory-roster{display:grid;gap:.6rem;border-top:1px solid var(--line);padding-top:.8rem}
.directory-person{display:grid;grid-template-columns:3rem minmax(0,1fr);gap:.65rem;align-items:center}
.directory-person-photo{width:3rem;font-size:.8rem}
.directory-person strong,.directory-person span{display:block;overflow-wrap:break-word}
.directory-person strong{font-size:.82rem}
.directory-person span{font-size:.74rem;color:var(--ink-soft);margin-top:.1rem}
.committee-panel{background:var(--paper);color:var(--ink)}
.committee-panel>.wrap{padding-block:var(--section-y);border-top:2px solid var(--ink)}
@media(min-width:900px){.directory-card-top{grid-template-columns:4rem minmax(0,1fr)}.directory-card h3{font-size:1.25rem}}
@media(max-width:899px){.directory-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:599px){.directory-cards{grid-template-columns:1fr}.directory-card-top{grid-template-columns:4rem minmax(0,1fr)}}
@media(prefers-reduced-motion:reduce){.directory-panel{transition:none!important}}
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
.directory-tools{display:none}
.search-field{display:grid;gap:.4rem;max-width:22rem;width:100%}
.search-field label{font-size:.82rem;font-weight:600}
.search-field input{border:1px solid var(--line);border-radius:3px;background:#fff;padding:.7rem .9rem;font:inherit;font-size:.95rem;width:100%;color:var(--ink)}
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
.dir-name{font-weight:500;line-height:1.45;min-width:0;overflow-wrap:break-word}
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
.comm-title-row{display:flex;align-items:center;gap:.9rem;margin-top:.7rem}
.comm-title-row h3{margin-top:0}
.comm-logo{width:3.25rem;height:3.25rem;flex:none;object-fit:contain}
.comm-grid{display:grid;gap:1.5rem;margin-top:1.5rem}
.comm-roster{display:grid;align-content:start;border-top:1px solid var(--line)}
.member-card{display:grid;grid-template-columns:5.5rem minmax(0,1fr) auto;gap:1.15rem;align-items:center;min-width:0;padding:1rem .25rem;border-bottom:1px solid var(--line);transition:background .18s ease}
.member-card:hover{background:#FFFDF7}
.member-card .member-photo{width:5.5rem;font-size:1.25rem}
.member-card .member-info{min-width:0}
.member-card .mn{font-weight:600;font-size:.92rem;line-height:1.35;overflow-wrap:break-word}
.member-card .mp{font-size:.8rem;line-height:1.35;color:var(--ink-soft);margin-top:.15rem;overflow-wrap:break-word}
.member-card .btn{justify-self:end;min-width:auto;white-space:nowrap;padding:.3rem .45rem;min-height:44px;border-color:transparent;color:var(--pine);background:transparent;font-size:.76rem;font-weight:600;letter-spacing:.01em;text-decoration:underline;text-decoration-color:transparent;text-underline-offset:3px}
.member-card .btn:hover{border-color:transparent;background:var(--paper-2);color:var(--pine-hover);text-decoration-color:currentColor}
.member-card a.btn[href^="mailto:"]{overflow-wrap:anywhere;font-size:.75rem}
.comm-side{display:contents}
.comm-head-card{order:1;background:var(--paper-2);border-left:3px solid var(--pine);padding:1rem;display:grid;gap:.9rem;align-content:start}
.comm-head-card .comm-head-photo{width:100%;max-width:19rem;margin-inline:auto;font-size:1.6rem}
.comm-head-card>div:last-child{min-width:0}
.comm-head-card .nm{font-weight:600;overflow-wrap:break-word}
.comm-head-card .ps{font-size:.83rem;color:var(--ink-soft);margin-top:.15rem}
.comm-head-card .btn{margin-top:.45rem;padding:.35rem .45rem;min-height:44px;border:0;background:transparent;color:var(--pine);font-size:.72rem;font-weight:600;letter-spacing:.02em;line-height:1.2}
.comm-head-card .btn:hover{border:0;background:transparent;color:var(--pine-hover);text-decoration:underline;text-underline-offset:3px}
@media(max-width:479px){.member-card{grid-template-columns:5rem minmax(0,1fr);gap:.9rem;padding:.9rem .25rem}.member-card .member-photo{width:5rem}.member-card .btn{grid-column:2;justify-self:start;margin-top:.35rem;min-height:44px}.comm-head-card{gap:.8rem;padding:.9rem}.comm-head-card .btn{width:auto;min-height:44px;padding:.35rem .45rem;justify-content:center}}
.request-strip{order:2}
.comm-roster{order:3}
@media(min-width:760px){
  .comm-grid{grid-template-columns:minmax(0,1.35fr) minmax(14rem,.85fr);gap:1.75rem;align-items:start}
  .comm-side{display:grid;gap:1.25rem;align-content:start;container:comm-side / inline-size}
}
@media(min-width:900px){
  .comm-grid{grid-template-columns:minmax(0,1fr) minmax(17rem,20rem);gap:2.5rem;align-items:start;container-type:inline-size}
  .comm-side{display:grid;gap:1.25rem;align-content:start;container:comm-side / inline-size}
  .comm-head-card{padding:1rem;gap:1rem}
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
.request-strip h4{font-size:.98rem;font-weight:600;overflow-wrap:break-word}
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
  .comm-head-card{gap:.85rem;padding:.9rem}
  .comm-head-card .comm-head-photo{max-width:16rem}
  .comm-head-card .nm{font-size:.85rem}
  .comm-head-card .ps{font-size:.72rem}
  .comm-head-card .btn{margin-top:.45rem;padding:.15rem 0;font-size:.72rem}
}
/* Leadership: white editorial cards with one featured adviser. */
.leader-grid{display:grid;gap:1.25rem;margin-top:2rem}
.leader-card{height:100%;background:#FFFDF7;border:1px solid var(--line);border-top:3px solid var(--pine);padding:1rem;min-width:0}
.leader-frame{width:100%;font-size:1.6rem}
.adviser figure{margin:0}
.adviser .leader-card{max-width:23rem;margin-inline:auto}
.adviser figcaption{margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line)}
.adviser .nm{font-weight:600;font-size:1.05rem}
.adviser .rl{font-size:.85rem;color:var(--ink-soft);margin-top:.15rem}
.exec-list{list-style:none;display:grid;gap:1rem;margin:0;padding:0;align-content:start}
@media(min-width:900px){.leader-grid{grid-template-columns:minmax(0,1.15fr) repeat(3,minmax(0,1fr));align-items:stretch}.exec-list{display:contents}.leader-note{grid-column:2/-1}}
@media(min-width:640px) and (max-width:899px){.leader-grid{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.adviser{grid-column:1/-1;max-width:22rem;width:100%;margin-inline:auto}.exec-list{grid-column:1/-1;grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:639px){.exec-list{grid-template-columns:repeat(2,minmax(0,1fr))}}
.exec-list .leader-card{display:flex;flex-direction:column;gap:.9rem}
.exec-list .leader-frame{width:100%}
.exec-list .leader-meta{display:flex;flex-direction:column;gap:.15rem;flex:1;min-width:0}
.exec-list .leader-meta [data-contact]{margin-top:auto;padding-top:.45rem;align-self:flex-start}
.exec-list .nm{font-weight:600;overflow-wrap:break-word}
.exec-list .rl{font-size:.83rem;color:var(--ink-soft);margin-top:.15rem}
.leader-card [data-contact]{width:auto;min-height:0;margin-top:.45rem;padding:.15rem 0;border:0;background:transparent;color:var(--pine);font-size:.72rem;font-weight:600;letter-spacing:.02em;line-height:1.2}
.leader-card [data-contact]:hover{border:0;background:transparent;color:var(--pine-hover);text-decoration:underline;text-underline-offset:3px}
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
/* Footer: single compact bar, copyright left, back-to-top right. */
.site-footer{border-top:1px solid var(--line);padding-block:1rem;font-size:.8rem;color:var(--ink-soft)}
.footer-bar{display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem 1rem}
.footer-bar>span{flex:1 1 auto;min-width:0}
.to-top{flex:none}
.to-top{display:inline-flex;align-items:center;gap:.35rem;color:var(--pine);font-weight:600;text-decoration:none;white-space:nowrap;min-height:44px}
.to-top:hover{text-decoration:underline;text-underline-offset:3px}
@media(max-width:639px){.site-footer{padding-block:.9rem;font-size:.75rem}.to-top{min-height:44px}}
/* Reveal is a structural hook retained for CMS-rendered content, not a scroll state. */
.reveal{opacity:1;transform:none}
/* Overlays */
.overlay{position:fixed;inset:0;z-index:100;display:none;align-items:center;justify-content:center;padding:1rem}
.overlay.open{display:flex}
.backdrop{position:absolute;inset:0;background:rgba(18,31,26,.66)}
.panel{position:relative;background:var(--paper);border:1px solid var(--line);border-radius:6px;max-width:32rem;width:100%;padding:1.75rem;max-height:90svh;overflow:auto;overscroll-behavior:contain}
@media(min-width:640px){.panel{padding:2.25rem}}
.panel h3{font-family:var(--font-display);font-size:1.45rem;font-weight:500;margin:.6rem 0 1.1rem;line-height:1.2}
.panel .btn{max-width:100%}
.field{display:grid;gap:.35rem;margin-bottom:1rem}
.field label{font-size:.82rem;font-weight:600}
.field input,.field select,.field textarea{background:#fff;border:1px solid var(--line);border-radius:3px;color:var(--ink);padding:.7rem .85rem;font:inherit;font-size:.9rem;width:100%}
.field textarea{min-height:6rem;resize:vertical}
.field input[readonly]{background:var(--paper-2);color:var(--ink-soft)}
.form-error{color:#9B2C2C;font-size:.85rem;margin:-.25rem 0 1rem}
.field-error{color:#9B2C2C;font-size:.82rem;margin:.1rem 0 0}
.btn:disabled{cursor:wait;opacity:.65}
.form-note{font-size:.78rem;color:var(--ink-soft);margin-top:.75rem}
.success{display:none;text-align:center;padding:1rem 0}
.success.show{display:block}
.success .check{width:3rem;height:3rem;border-radius:50%;background:var(--pine);color:var(--paper);display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 1rem}
/* Contact visual refresh: isolated from the dormant request overlay. */
#contactModal{display:flex;visibility:hidden;opacity:0;pointer-events:none;background:transparent;transition:opacity .18s ease,visibility .18s ease}
#contactModal.open{visibility:visible;opacity:1;pointer-events:auto}
#contactModal .backdrop{background:rgba(24,30,28,.68)}
#contactModal .contact-panel{max-width:58rem;max-height:calc(100dvh - 2rem);padding:2rem;border:1px solid #e3e8e2;border-radius:24px;background:#fbfcf8;box-shadow:0 24px 80px rgba(14,30,23,.25);transform:translateY(8px);transition:transform .18s ease;overflow-x:hidden;scroll-padding-block:1.5rem}
#contactModal.open .contact-panel{transform:translateY(0)}
#contactModal .contact-header{position:relative;isolation:isolate;min-height:10rem;padding:.5rem 13rem 1.75rem 1.25rem}
#contactModal .kicker{font-size:.8rem;letter-spacing:.15em}
#contactModal #contactTitle{font-size:clamp(1.65rem,3vw,2.2rem);font-weight:700;letter-spacing:-.035em;line-height:1.2;margin:.8rem 0 .6rem;color:#10231b}
#contactModal .contact-subtitle{font-size:1rem;line-height:1.5;color:var(--ink-soft)}
#contactModal .contact-illustration{position:absolute;z-index:-1;right:.75rem;bottom:-.5rem;width:17rem;height:11rem;pointer-events:none}
#contactModal .contact-fields{position:relative;padding:1.75rem;border:1px solid #e4e8e2;border-radius:20px;background:#fff;box-shadow:0 2px 14px rgba(25,53,39,.025)}
#contactModal .field{grid-template-columns:9rem minmax(0,1fr);align-items:start;gap:.5rem 1.25rem;margin-bottom:1.35rem;min-width:0}
#contactModal .field:last-child{margin-bottom:0}
#contactModal .field label{display:flex;align-items:center;gap:.8rem;min-height:3.1rem;font-size:.95rem;line-height:1.4;color:#122c21}
#contactModal .icon{width:1.35rem;height:1.35rem;flex:none;color:var(--pine)}
#contactModal .contact-required{color:#ae2929;margin-left:-.45rem}
#contactModal .contact-control{min-width:0}
#contactModal .field input,#contactModal .field textarea{min-height:3.1rem;border:1px solid #8b9f95;border-radius:12px;background:#fff;padding:.85rem 1rem;font-size:1rem;line-height:1.4;transition:border-color .15s ease,background-color .15s ease}
#contactModal .field input::placeholder,#contactModal .field textarea::placeholder{color:#66716b;opacity:1}
#contactModal .field input:focus-visible,#contactModal .field textarea:focus-visible{outline:2px solid var(--pine);outline-offset:3px;border-color:var(--pine)}
#contactModal .field input[readonly]{background:#eaf0eb;border-color:#cdd9d0;color:var(--pine);font-weight:600;padding-right:2.8rem}
#contactModal .contact-recipient{position:relative}
#contactModal .contact-recipient>.icon{position:absolute;right:1rem;top:.9rem;width:1.15rem;height:1.15rem;pointer-events:none}
#contactModal .field textarea{min-height:8rem;resize:vertical}
#contactModal .contact-message-meta{display:flex;justify-content:space-between;flex-wrap:wrap;gap:.25rem .75rem;margin-top:.5rem;color:var(--ink-soft);font-size:.78rem;font-variant-numeric:tabular-nums}
#contactModal .field>.field-error{grid-column:2;margin:0;overflow-wrap:break-word}
#contactModal [aria-invalid="true"]{border-color:#9b2c2c}
#contactModal .contact-delivery{display:flex;align-items:center;gap:1rem;margin-top:1rem;padding:1rem 1.4rem;border-radius:14px;background:#e9f1e9;color:var(--pine);font-size:.9rem;line-height:1.5}
#contactModal .contact-delivery>.icon{width:1.6rem;height:1.6rem}
#contactModal .contact-delivery strong{display:block;font-weight:600}
#contactModal .contact-delivery p{color:var(--ink-soft);margin-top:.1rem}
#contactModal .contact-actions{display:flex;justify-content:flex-end;gap:.75rem;margin-top:1.75rem}
#contactModal .btn{justify-content:center;min-height:3.25rem;border-radius:14px;font-size:1rem;font-weight:600;padding:.9rem 1.6rem}
#contactModal .btn-primary{min-width:12rem}
#contactModal .btn-primary .icon{color:inherit}
#contactModal .btn-secondary{border-color:#8b9f95;color:var(--pine);background:transparent}
#contactModal .btn-secondary:hover{background:#edf3ed;border-color:var(--pine)}
#contactModal .btn:focus-visible,#contactModal .contact-close:focus-visible{outline:2px solid var(--pine);outline-offset:3px}
#contactModal .contact-close{position:absolute;top:1rem;right:1rem;display:grid;place-items:center;width:44px;height:44px;border:1px solid #e0e6dd;border-radius:50%;background:#fff;box-shadow:0 2px 6px rgba(22,43,31,.08);transition:background-color .15s ease,border-color .15s ease}
#contactModal .contact-close:hover{background:#edf3ed;border-color:#8b9f95}
#contactModal .contact-close .icon{width:1.1rem;height:1.1rem;color:var(--ink)}
#contactModal .form-error{margin:1rem 0 0;overflow-wrap:break-word}
#contactModal .form-error a{text-decoration:underline;text-underline-offset:3px}
#contactModal .success{padding:3.5rem 1rem 2rem;max-width:36rem;margin:auto}
#contactModal .success h3{font-size:1.8rem;font-weight:700}
@media(max-width:767px){
  #contactModal .contact-panel{padding:1.5rem}
  #contactModal .contact-header{padding:.75rem 2.5rem 1.5rem .25rem;min-height:0}
  #contactModal .contact-illustration{display:none}
  #contactModal .contact-fields{padding:1.25rem}
  #contactModal .field{grid-template-columns:7.5rem minmax(0,1fr);column-gap:.75rem}
}
@media(max-width:539px){
  #contactModal{padding:.5rem}
  #contactModal .contact-panel{padding:1rem;border-radius:20px}
  #contactModal .contact-header{padding:.5rem 2.4rem 1.25rem .1rem}
  #contactModal .contact-subtitle{font-size:.9rem}
  #contactModal .contact-fields{padding:1rem;border-radius:16px}
  #contactModal .field{grid-template-columns:minmax(0,1fr);gap:.4rem;margin-bottom:1.1rem}
  #contactModal .field label{min-height:1.5rem;font-size:.9rem;gap:.6rem}
  #contactModal .field input,#contactModal .field textarea{font-size:1rem;padding:.75rem;min-height:3rem}
  #contactModal .field>.field-error{grid-column:1}
  #contactModal .contact-delivery{align-items:flex-start;gap:.7rem;padding:1rem;font-size:.82rem}
  #contactModal .contact-actions{flex-direction:column;gap:.6rem;margin-top:1.25rem}
  #contactModal .contact-actions .btn{width:100%;min-width:0;min-height:3rem}
  #contactModal .contact-close{top:.65rem;right:.65rem}
}
@media(prefers-reduced-motion:reduce){
  html{scroll-behavior:auto}
  *,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
  .reveal{opacity:1;transform:none}
  #contactModal{transition:opacity .1s ease,visibility .1s ease;transition-duration:.1s!important}
  #contactModal.open .contact-panel,#contactModal .contact-panel{transform:none;transition:none}
  #contactModal .btn,#contactModal .contact-close{transition:background-color .1s ease,border-color .1s ease;transition-duration:.1s!important}
}
</style>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
  (function () {
    function redirectMalformedLoginHash() {
      if (!/^#top\/login\/?$/i.test(window.location.hash)) return;
      window.location.replace(@json(route('login')));
    }

    redirectMalformedLoginHash();
    window.addEventListener('hashchange', redirectMalformedLoginHash);
  })();
</script>
<link rel="stylesheet" href="{{ asset('css/landing-reference.css') }}?v={{ filemtime(public_path('css/landing-reference.css')) }}" />
<link rel="stylesheet" href="{{ asset('css/modal-reference.css') }}?v={{ filemtime(public_path('css/modal-reference.css')) }}" />
<link rel="stylesheet" href="{{ asset('css/mobile-bottom-sheets.css') }}?v={{ filemtime(public_path('css/mobile-bottom-sheets.css')) }}" />
</head>
<body>
@if(($preview ?? false))
<div class="preview-bar" role="note">Draft preview — not yet published. <a href="{{ route('admin.content') }}">Back to editor</a></div>
@endif
<a class="skip-link" href="#main">Skip to main content</a>

<section class="utility" aria-label="University information">
  <div class="wrap">
    <span class="u-left">College of Health Sciences · Batangas State University, Nasugbu</span>
    <a id="utilityEmail" href="#">email</a>
  </div>
</section>

<header class="site-header">
  <div class="wrap">
    <a class="brand" href="#top">
      <x-brand-logo size="md" :src="$councilLogo" />
      <span class="brand-text"><strong>CHS SC · UIM</strong><span>College of Health Sciences Student Council</span></span>
    </a>
    <nav class="nav-desktop" aria-label="Primary">
      @foreach($navItems as $item)
        <a href="{{ $item['href'] }}">{{ $item['label'] }}</a>
      @endforeach
    </nav>
    <div class="header-actions">
      <button class="btn btn-primary header-contact" data-open-contact type="button"><x-icon name="send" /> Contact the Council</button>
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
      <x-brand-logo size="md" :src="$councilLogo" />
      <span class="brand-text"><strong>Student Council</strong><span>Unified Internal Mechanism</span></span>
    </a>
    <button class="drawer-close" id="drawerClose" type="button" aria-label="Close navigation"><x-icon name="x" /></button>
  </div>
  <nav class="drawer-nav" aria-label="Primary">
    @foreach($navItems as $item)
      <a class="menu-link" href="{{ $item['href'] }}">{{ $item['label'] }}<span class="chev" aria-hidden="true">›</span></a>
    @endforeach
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
  <div class="hero-pixel-atmosphere" aria-hidden="true">
    <img class="hero-pixel-still" src="{{ asset('assets/chs-pixelfx-contours-static.png') }}" width="320" height="180" alt="" decoding="async" fetchpriority="low" />
    <img class="hero-pixel-frame hero-pixel-frame--a" src="{{ asset('assets/chs-pixelfx-contour-a.png') }}" width="320" height="180" alt="" decoding="async" fetchpriority="low" />
    <img class="hero-pixel-frame hero-pixel-frame--b" src="{{ asset('assets/chs-pixelfx-contour-b.png') }}" width="320" height="180" alt="" decoding="async" fetchpriority="low" />
    <img class="hero-pixel-frame hero-pixel-frame--c" src="{{ asset('assets/chs-pixelfx-contour-c.png') }}" width="320" height="180" alt="" decoding="async" fetchpriority="low" />
    <img class="hero-pixel-frame hero-pixel-frame--d" src="{{ asset('assets/chs-pixelfx-contour-d.png') }}" width="320" height="180" alt="" decoding="async" fetchpriority="low" />
  </div>
  <div class="wrap hero-grid">
    <div>
       <p class="kicker" id="heroKicker">{{ $heroWelcome }}</p>
       <h1 id="heroTitle">{{ $heroHeading }}</h1>
       <p class="lede" id="heroLede"></p>
      <div class="hero-ctas">
        <button class="btn btn-primary" data-open-contact type="button"><x-icon name="send" /> Contact the Council</button>
        <a class="btn btn-secondary" href="#about">Learn More About UIM</a>
      </div>
       <p class="hero-motto" id="heroCaption">Ne Quis Post Tergum</p>
       <div class="hero-meta" aria-label="Council at a glance">
        <div><strong id="metaCommittees">3</strong><span>Committees</span></div>
        <div><strong id="metaLeaders">3</strong><span>Adviser and executives</span></div>
        <div><strong>1</strong><span>Student Council</span></div>
      </div>
    </div>
    <figure class="hero-figure">
      <x-logo-carousel :slides="$logoSlides ?? []" />
      <figcaption><span id="heroEmailCaption"></span></figcaption>
    </figure>
  </div>
</section>

<!-- About -->
<section class="section" id="about" aria-labelledby="aboutH">
  <div class="wrap">
    <div class="about-grid">
      <div class="about-prose reveal">
        <p class="kicker">About UIM</p><h2 id="aboutH">Find the committee for your request.</h2>
        <p id="aboutP1"></p>
        <p id="aboutP2"></p>
      </div>
      <div class="reveal">
        <ul class="purpose-list">
          <li><span class="n" aria-hidden="true"><x-icon name="members" /></span><div><h3>Student representation</h3><p>The CHS Student Council represents students across the College of Health Sciences.</p></div></li>
          <li><span class="n" aria-hidden="true"><x-icon name="documents" /></span><div><h3>Committee roles</h3><p>See who leads CFIM, CHEAR, and CADS, and what each committee handles.</p></div></li>
          <li><span class="n" aria-hidden="true"><x-icon name="send" /></span><div><h3>Requests to the right team</h3><p>Choose financial support, assistance, or document tracking and contact the responsible committee.</p></div></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- Leadership and operational committees remain in normal document flow. -->
<div id="mainFlow">
<section class="section" id="leadership" aria-labelledby="leadershipH" style="border-top:0">
  <div class="wrap">
  <x-ui.lazy-section label="Leadership" minHeight="20rem">
    <div class="section-head reveal">
      <div><p class="kicker">Leadership</p><h2 id="leadershipH">Advisers and<br />Higher Executives</h2></div>
      <p class="standfirst">The advisers and higher executives of CHS SC · UIM provide guidance, leadership, and overall direction for the council.</p>
    </div>
     <div class="leader-grid">
       <div class="adviser reveal" id="adviserBlock"></div>
       <ul class="exec-list" id="execList"></ul>
    </div>
  </x-ui.lazy-section>
  </div>
</section>
<div id="mainPanels" aria-live="polite"></div>
</div>

@if(config('landing.show_directory', false))
<!-- Inline council directory, between the operational committees and contact. -->
<section class="directory-drawer" id="committees" aria-label="Other council committees">
  <div class="wrap">
    <x-ui.lazy-section label="Committee directory" minHeight="10rem">
    <div class="directory-drawer-shell" id="directoryDrawer">
      <div class="directory-panel" id="directoryPanel" hidden aria-hidden="true" inert>
        <div class="directory-cards" id="directoryCards"></div>
      </div>
      <div class="directory-toggle-wrap" id="directoryToggleWrap">
        <button class="directory-toggle" id="directoryToggle" type="button" aria-expanded="false" aria-controls="directoryPanel">
          <span class="directory-toggle-arrow" aria-hidden="true">↓</span>
          <span class="directory-toggle-label">Discover other committees</span>
        </button>
      </div>
    </div>
    </x-ui.lazy-section>
  </div>
</section>
@endif

<!-- Requests + contact -->
<section class="section" id="contact" aria-labelledby="contactH">
  <div class="wrap">
  <x-ui.lazy-section label="Requests and contact" minHeight="18rem">
    <div class="section-head reveal">
      <div><p class="kicker">Get started</p><h2 id="contactH">Reach the<br />correct committee.</h2><p class="standfirst">Not sure where to go? Here are quick ways to get the support you need from CHS SC · UIM.</p></div>
      <div>
        <ol class="howto">
          <li><span class="n" aria-hidden="true">1</span><div><h3>Find your committee</h3><p>Explore the council’s committees and their areas of work above.</p></div></li>
          <li><span class="n" aria-hidden="true">2</span><div><h3>Open the matching request</h3><p>Funds, assistance, and document tracking each open a different form.</p></div></li>
          <li><span class="n" aria-hidden="true">3</span><div><h3>Know what to expect</h3><p>Each form explains its recipients and the next steps for your request.</p></div></li>
        </ol>
      </div>
    </div>
    <details class="request-options"><summary>Request forms <span aria-hidden="true">↗</span></summary><div class="request-rows reveal" id="requestRows"></div></details>
    <div class="contact-band reveal">
      <svg class="contact-band-art" aria-hidden="true" focusable="false" viewBox="0 0 300 195" fill="none">
        <path d="M6 185c21-32 8-81 48-106 53-34 86 30 133 20 45-10 75-39 113-12v108H6Z" fill="#dfebdd" fill-opacity=".55"/>
        <path d="m73 117 64-45 75 36-6 78H66Z" fill="#6b9c76"/>
        <g transform="rotate(12 144 127)"><rect x="100" y="69" width="107" height="113" rx="8" fill="#fbfdf9"/><path d="M117 92h33M117 106h71M117 119h71M117 132h48" stroke="#acb9ae" stroke-width="4" stroke-linecap="round"/></g>
        <path d="m73 117 65 45 74-54-6 78H66Z" fill="#538c65"/>
        <path d="m66 186 72-48 68 48" fill="#386c4d"/>
        <path d="M219 110c-10-28 2-53 30-58" stroke="#5b8568" stroke-width="2" stroke-linecap="round" stroke-dasharray="5 6"/>
        <path d="m238 41 54-13-33 40-4-18Z" fill="#689d77"/><path d="m255 50 37-22-32 30" fill="#3a7753"/>
      </svg>
      <div><p class="kicker">Contact</p><h3>Contact the Council</h3><p id="contactBandMail"></p></div>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <button class="btn btn-paper" data-open-contact type="button"><x-icon name="send" /> Send a Message</button>
      </div>
    </div>
  </x-ui.lazy-section>
  </div>
</section>

</main>

<footer class="site-footer" aria-label="Footer">
  <div class="wrap footer-bar">
    <span id="footerNote">{{ $footerNote }}</span>
    <a class="to-top" href="#top">Back to Top <span aria-hidden="true">↑</span></a>
  </div>
</footer>

<!-- Contact modal -->
<div class="overlay" id="contactModal" role="dialog" aria-modal="true" aria-labelledby="contactDialogLabel" aria-hidden="true" inert>
  <div class="backdrop" data-close></div>
  <div class="panel contact-panel">
    <span class="visually-hidden" id="contactDialogLabel">Contact the council</span>
    <div id="contactFormWrap">
      <div class="contact-header">
        <p class="kicker">Contact</p>
        <h3 id="contactTitle">Contact the Council</h3>
        <p class="contact-subtitle">Send a message to the CHS Student Council · UIM.</p>
        <svg class="contact-illustration" data-contact-illustration aria-hidden="true" focusable="false" viewBox="0 0 300 195" fill="none">
          <defs>
            <linearGradient id="contact-envelope-green" x1="78" y1="85" x2="220" y2="195" gradientUnits="userSpaceOnUse"><stop stop-color="#8cb78e"/><stop offset="1" stop-color="#31694e"/></linearGradient>
          </defs>
          <path d="M6 185c21-32 8-81 48-106 53-34 86 30 133 20 45-10 75-39 113-12v108H6Z" fill="#dfebdd"/>
          <path d="M37 182c-20-53 16-123 72-123 62 0 62 81 109 82 33 1 57-17 82-5v59H37Z" fill="#b6d1b6" fill-opacity=".65"/>
          <path d="m73 117 64-45 75 36-6 78H66Z" fill="#6b9c76"/>
          <g transform="rotate(12 144 127)"><rect x="100" y="69" width="107" height="113" rx="8" fill="#fbfdf9"/><path d="M117 92h33M117 106h71M117 119h71M117 132h48" stroke="#acb9ae" stroke-width="4" stroke-linecap="round"/></g>
          <path d="m73 117 65 45 74-54-6 78H66Z" fill="url(#contact-envelope-green)"/>
          <path d="m66 186 72-48 68 48" fill="#507f5f" fill-opacity=".5"/>
          <path d="M219 110c-10-28 2-53 30-58" stroke="#5b8568" stroke-width="2" stroke-linecap="round" stroke-dasharray="5 6"/>
          <path d="m238 41 54-13-33 40-4-18Z" fill="#689d77"/><path d="m255 50 37-22-32 30" fill="#3a7753"/>
        </svg>
      </div>
      <form data-endpoint="{{ route('contact.store') }}" data-form-type="contact" id="contactForm">
        <div class="contact-fields">
          <div class="field">
            <label for="cName"><x-icon name="members" />Full name <span class="contact-required" aria-hidden="true">*</span></label>
            <div class="contact-control"><input id="cName" name="name" type="text" autocomplete="name" placeholder="Enter your full name" required maxlength="120" /></div>
          </div>
          <div class="field">
            <label for="cEmail"><x-icon name="mail" />Email <span class="contact-required" aria-hidden="true">*</span></label>
            <div class="contact-control"><input id="cEmail" name="email" type="email" autocomplete="email" placeholder="Enter your email address" required maxlength="255" /></div>
          </div>
          <div class="field">
            <label for="cSubject"><x-icon name="tag" />Subject <span class="contact-required" aria-hidden="true">*</span></label>
            <div class="contact-control"><input id="cSubject" name="subject" type="text" placeholder="Enter a brief subject" required minlength="3" maxlength="160" /></div>
          </div>
          <div class="field">
            <label for="cTo"><x-icon name="committees" />To</label>
            <div class="contact-control contact-recipient">
              <input id="cTo" type="text" readonly value="CHS SC · UIM" /><x-icon name="info" />
              <input id="cRecipient" name="recipient_id" type="hidden" />
            </div>
          </div>
          <div class="field">
            <label for="cMsg"><x-icon name="message-square" />Message <span class="contact-required" aria-hidden="true">*</span></label>
            <div class="contact-control">
              <textarea id="cMsg" name="message" placeholder="Write your message here…" required minlength="10" maxlength="5000" aria-describedby="contactMessageLimit"></textarea>
              <p class="contact-message-meta"><span id="contactMessageLimit">10–5,000 characters.</span><span aria-hidden="true"><span id="contactMessageCount">0</span> / 5000</span></p>
            </div>
          </div>
        </div>
        <div class="contact-delivery"><x-icon name="info" /><div><strong>Your message will be queued for delivery.</strong><p>This does not mean it has already been answered.</p></div></div>
        <p class="form-error" id="contactError" role="alert" hidden></p>
        <p class="form-error" id="contactUnknown" role="alert" hidden>We couldn’t confirm whether your message was queued. <a href="">Reload this page</a> before sending it again.</p>
        <div class="contact-actions"><button class="btn btn-secondary" type="button" data-close>Cancel</button><button class="btn btn-primary" type="submit"><x-icon name="send" />Send message</button></div>
      </form>
    </div>
    <div class="success" id="contactSuccess" role="status">
      <div class="check" aria-hidden="true">✓</div>
      <h3 id="contactSuccessTitle" tabindex="-1">Message queued</h3>
      <p id="contactSuccessMsg">Your message is queued for delivery to the council. Queuing is not a guarantee of delivery or a reply.</p>
      <p style="margin-top:1rem"><button class="btn btn-secondary btn-small" data-close type="button">Done</button></p>
    </div>
    <button class="contact-close" type="button" data-close aria-label="Close contact dialog"><x-icon name="x" /></button>
  </div>
</div>

<!-- Request modal -->
<div class="overlay" id="requestModal" role="dialog" aria-modal="true" aria-labelledby="requestTitle" aria-hidden="true">
  <div class="backdrop" data-close></div>
  <div class="panel">
    <button type="button" class="request-close" data-close aria-label="Close request dialog"><x-icon name="x" /></button>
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

<x-confirm-modal />

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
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
const DIRECTORY_IDENTITIES = [
  { abbr: "CAMS", logo: "/assets/logos/cams.jpeg" },
  { abbr: "CARESS", logo: "/assets/logos/caress.jpeg" },
  { abbr: "CAST", logo: "/assets/logos/cast.jpeg" },
  { abbr: "CCAPE", logo: "/assets/logos/ccape.jpeg" },
  { abbr: "CDRRM", logo: "/assets/logos/cdrrm.jpeg" },
  { abbr: "CORE", logo: "/assets/logos/core.jpeg" },
  { abbr: "CSDG", logo: "/assets/logos/csdg.jpeg" },
];
const PROVISIONAL_DIRECTORY = Array.from({length: 7}, function(_, index){
  const suffix = String(index + 1).padStart(2, "0");
  const identity = DIRECTORY_IDENTITIES[index] || {};
  return { id: "directory-" + suffix, abbr: identity.abbr || ("Directory " + suffix), name: "Council Directory Committee " + suffix, logo: identity.logo || "",
    blurb: "", form: null, directory_only: true, provisional: true, display_order: index + 4, head: null, members: [] };
});
const DATA = SERVER_DATA ?? FALLBACK_DATA;
const knownCommitteeIds = new Set((DATA.committees || []).map(function(c){ return c.id; }));
PROVISIONAL_DIRECTORY.forEach(function(c){ if(!knownCommitteeIds.has(c.id)) DATA.committees.push(c); });
DATA.committees.sort(function(a, b){ return (a.display_order || 99) - (b.display_order || 99); });
const REQUEST_STORE_ROUTE_TEMPLATE = @json(route('member.committee-requests.store', ['committee' => '__COMMITTEE__']));
const REQUEST_CREATE_ROUTE_TEMPLATE = @json(route('member.committee-requests.create', ['committee' => '__COMMITTEE__'], false));
@php
  $internalRequestTargets = collect(['cfim', 'chear', 'cads'])->mapWithKeys(fn ($committee) => [$committee => route('member.committee-requests.create', ['committee' => $committee], false)]);
@endphp
const INTERNAL_REQUEST_TARGETS = @json($internalRequestTargets);
function internalRequestTarget(committeeId){
  return Object.prototype.hasOwnProperty.call(INTERNAL_REQUEST_TARGETS, committeeId) ? INTERNAL_REQUEST_TARGETS[committeeId] : LOGIN_ROUTE;
}
const LOGIN_ROUTE = @json(route('login'));
const IS_AUTHENTICATED = @json(auth()->check());
const CAN_CREATE_COMMITTEE_REQUEST = @json(auth()->user()?->can('create', \App\Models\CommitteeRequest::class) === true);
const CSRF_TOKEN = @json(csrf_token());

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
  person = person || {};
  const frameCls = "portrait-frame " + sizeCls + (dark ? " portrait-dark" : "");
  const fb = '<span class="portrait-fallback" aria-hidden="true">' + esc(initialsOf(person.name)) + "</span>";
  if(!person.photo){
    return '<span class="' + frameCls + '" aria-hidden="true">' + fb + "</span>";
  }
  const ss = portraitSrcset(person.photo);
   return '<span class="' + frameCls + '">' + String.fromCharCode(60) + 'img src="' + esc(person.photo) + '"' +
    (ss ? ' srcset="' + esc(ss) + '" sizes="(max-width:640px) 40vw, 160px"' : "") +
    ' alt="' + esc(person.name) + '" width="600" height="800" loading="lazy" decoding="async"' +
    ' data-portrait-fallback="' + esc(initialsOf(person.name)) + '" /></span>';
}
function photoOrInitial(person, cls){ return photoFrame(person, cls, false); }

/* Hero + about (verified copy only) */
(function(){
  const c = DATA.council;
  const heroKicker = document.getElementById("heroKicker"); if(heroKicker && c.welcome) heroKicker.textContent = c.welcome;
  const heroTitle = document.getElementById("heroTitle"); if(heroTitle && c.title) heroTitle.textContent = c.title;
  document.getElementById("heroLede").textContent = "Meet the College of Health Sciences Student Council, find the committee responsible for your request, and contact the people who serve CHS.";
  document.getElementById("heroCaption").textContent = c.tagline || "";
  const footerNote = document.getElementById("footerNote"); if(footerNote && DATA.footer && DATA.footer.note) footerNote.textContent = DATA.footer.note;
  document.getElementById("metaCommittees").textContent = DATA.committees.length;
  document.getElementById("metaLeaders").textContent = DATA.leaders.length;
  const util = document.getElementById("utilityEmail"); util.textContent = c.email; util.href = "mailto:"+c.email;
  const foot = document.getElementById("footerEmail"); if(foot){ foot.textContent = c.email; foot.href = "mailto:"+c.email; }
  const cap = document.getElementById("heroEmailCaption"); if(cap) cap.textContent = c.email;
  const band = document.getElementById("contactBandMail"); if(band) band.textContent = "Send a message to the CHS Student Council · UIM.";
  const dMail = document.getElementById("drawerEmail"); if(dMail){ dMail.textContent = c.email; dMail.href = "mailto:"+c.email; }
  const dAddr = document.getElementById("drawerAddress"); if(dAddr) dAddr.textContent = c.address || "Batangas State University, Nasugbu";
  document.getElementById("aboutP1").textContent = "Browse the committees and officers of the College of Health Sciences. Use their published roles to decide where a request belongs.";
  document.getElementById("aboutP2").textContent = "";
})();

/* Committee rendering: operational panels are separate from the directory. */
const mainPanelsEl = document.getElementById("mainPanels");
const directoryCardsEl = document.getElementById("directoryCards");
function formLabel(f){ return { funds: "Fund requests", assistance: "Assistance", tracking: "Doc. tracking" }[f] || "Info only"; }
function renderCommitteeArticle(c, i, isMain){
    const sec = document.createElement("article");
    sec.className = (isMain ? "committee-panel" : "committee-detail") + " reveal";
    sec.id = "committee-"+c.id;
    sec.setAttribute("aria-label", c.name);
    const sorted = (c.members||[]).slice().sort(function(a,b){ return (a.rank || 99) - (b.rank || 99); });
    const icon = function(name){
      const paths = {
        members: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',
        star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/>',
        shield: '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',
        file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h6"/>',
        arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
        crown: '<path d="m2 8 5 4 5-8 5 8 5-4-2 12H4L2 8z"/><path d="M4 20h16"/>'
      };
      return '<svg class="committee-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'+(paths[name] || paths.members)+'</svg>';
    };
    const cards = sorted.map(function(m){
      const position = String(m.position || 'Member');
      const roleIcon = /auditor/i.test(position) ? 'shield' : /officer|head/i.test(position) ? 'crown' : 'members';
      const contact = '<button class="btn btn-secondary committee-contact" type="button" data-contact data-recipient-id="'+esc(m.contact_id || '')+'" data-to="'+esc(c.abbr+": "+m.name+" ("+position+")")+'">'+icon('mail')+'<span>Contact</span>'+icon('arrow')+'</button>';
      return '<article class="member-card">'+photoOrInitial(m, "member-photo")+'<div class="member-info"><h5 class="mn">'+esc(m.name)+'</h5><span class="member-role">'+icon(roleIcon)+'<span>'+esc(position)+'</span></span>'+contact+'</div></article>';
    }).join("");
    const headCard = c.head
      ? '<div class="comm-head-card">'+photoOrInitial(c.head, "comm-head-photo")+'<div class="comm-head-info"><span class="committee-head-badge">'+icon('star')+'<span>Committee Head</span></span><h4 class="nm">'+esc(c.head.name)+'</h4><p class="ps">'+esc(c.head.position)+' · '+esc(c.abbr)+'</p><button class="btn btn-secondary committee-contact" type="button" data-contact data-recipient-id="'+esc(c.head.contact_id || '')+'" data-to="'+esc(c.abbr+": "+c.head.name+" ("+c.head.position+")")+'">'+icon('mail')+'<span>Contact</span>'+icon('arrow')+'</button></div></div>'
      : '<div class="comm-head-card comm-head-empty"><p class="muted">Committee head to be confirmed.</p></div>';
    const formBlock = (c.form && FORM_DEFS[c.form])
       ? '<div class="request-strip"><span class="committee-request-icon">'+icon('file')+'</span><div class="committee-request-copy"><h4>'+esc(FORM_DEFS[c.form].title)+'</h4><p>'+esc(FORM_DEFS[c.form].note)+'</p></div><div><a class="btn btn-primary" href="'+esc(internalRequestTarget(c.id))+'">'+(IS_AUTHENTICATED ? 'Open internal request' : 'Sign in to request')+' '+icon('arrow')+'</a></div></div>'
       : '<div class="request-strip"><span class="committee-request-icon">'+icon('file')+'</span><div class="committee-request-copy"><h4>Information only</h4><p>This committee has no request form. Use the general contact for this committee.</p></div>'+(c.head ? '<div><button class="btn btn-secondary committee-contact" type="button" data-contact data-recipient-id="'+esc(c.head.contact_id || '')+'" data-to="'+esc(c.abbr+": "+c.head.name)+'">'+icon('mail')+'<span>Contact</span>'+icon('arrow')+'</button></div>' : '')+'</div>';
    const memberTitle = sorted.length === 1 ? '1 member' : sorted.length+' members';
    sec.innerHTML = '<div class="wrap"><div class="committee-top"><div class="committee-overview">'+
      '<p class="kicker">'+esc(c.abbr)+'</p>'+
      '<div class="comm-head-block">'+(c.logo ? '<div class="comm-title-row"><img class="comm-logo" src="'+esc(c.logo)+'" alt="'+esc(c.abbr)+' logo" loading="lazy" /><h3>'+esc(c.name)+'</h3></div>' : '<h3>'+esc(c.name)+'</h3>')+
      (c.blurb ? '<p class="comm-blurb">'+esc(c.blurb)+'</p>' : "")+
      '<div class="comm-facts"><span>'+icon('members')+'<strong>'+memberTitle+'</strong></span><span>'+icon('file')+'<strong>'+esc(formLabel(c.form))+'</strong></span><span>'+icon(c.head ? 'star' : 'members')+'<strong>'+(c.head ? 'Head assigned' : 'Head to be confirmed')+'</strong></span></div></div>'+
       '</div>'+headCard+'<div class="committee-request-strip">'+formBlock+'</div></div>'+
       '<div class="committee-roster-heading"><div class="committee-roster-title"><span class="committee-roster-icon">'+icon('members')+'</span><div><h4>Committee Members</h4><p>All '+esc(String(sorted.length))+' members of '+esc(c.abbr)+'.</p></div><span class="committee-roster-rule" aria-hidden="true"></span></div></div>'+
      (sorted.length ? '<div class="comm-roster" aria-label="All members of '+esc(c.name)+'">'+cards+'</div>' : '<p class="committee-empty">Committee members will be listed here when confirmed.</p>')+
      '</div>';
    return sec;
}
function renderMainPanels(){
  mainPanelsEl.innerHTML = "";
  DATA.committees.filter(function(c){ return !c.directory_only && ["cfim", "chear", "cads"].includes(c.id); }).forEach(function(c, i){ mainPanelsEl.appendChild(renderCommitteeArticle(c, i, true)); });
}
function renderDirectory(filter){
  if(!directoryCardsEl) return;
  const q = (filter || "").trim().toLowerCase();
  const committees = DATA.committees.filter(function(c){ return c.directory_only; });
  directoryCardsEl.innerHTML = committees.map(function(c){
    const hay = (c.abbr+" "+c.name+" "+(c.blurb || "")).toLowerCase();
    const match = !q || hay.includes(q);
    const hasRoster = Boolean(c.head || (c.members || []).length);
    const abbreviation = c.abbr || "";
    const name = c.name || abbreviation;
    const repeatedPlaceholder = /^Directory\s+\d+$/i.test(abbreviation) && /^Council Directory Committee\s+\d+$/i.test(name);
    const showAbbreviation = abbreviation && !repeatedPlaceholder && abbreviation.toLowerCase() !== name.toLowerCase();
    const memberCount = (c.members || []).length;
    const hasDetails = Boolean(c.blurb || c.head || memberCount);
    const directoryMeta = (c.head ? '<span>Head: '+esc(c.head.name)+'</span>' : '')+(memberCount ? '<span>'+memberCount+' '+(memberCount === 1 ? 'member' : 'members')+'</span>' : '');
    const cardCopy = (showAbbreviation ? '<p class="kicker">'+esc(abbreviation)+'</p>' : '')+'<h3>'+esc(name)+'</h3>'+(c.blurb ? '<p>'+esc(c.blurb)+'</p>' : '')+(directoryMeta ? '<div class="directory-meta">'+directoryMeta+'</div>' : '')+(!hasDetails ? '<p class="directory-empty">Details to be announced</p>' : '');
    const action = hasRoster ? '<button class="btn btn-secondary btn-small" type="button" data-directory-members="'+esc(c.id)+'" aria-expanded="false" aria-controls="directory-roster-'+esc(c.id)+'">View Members <span aria-hidden="true">↓</span></button><div class="directory-roster" id="directory-roster-'+esc(c.id)+'" hidden>'+directoryRoster(c)+'</div>' : '';
    return '<article class="directory-card reveal" data-directory-card="'+esc(c.id)+'"'+(match ? '' : ' hidden')+'><div class="directory-card-top">'+(c.logo ? '<img src="'+esc(c.logo)+'" alt="'+esc(abbreviation || name)+' logo" loading="lazy" />' : '<span class="directory-mark" aria-label="'+esc(abbreviation || name)+'">'+esc(abbreviation || name)+'</span>')+'<div class="directory-card-copy">'+cardCopy+'</div></div>'+action+'</article>';
   }).join("");
}
function directoryRoster(c){
  const people = (c.head ? [c.head] : []).concat(c.members || []);
  return people.map(function(p){ return '<div class="directory-person">'+photoOrInitial(p, "directory-person-photo")+'<div><strong>'+esc(p.name)+'</strong><span>'+esc(p.position || "")+'</span></div></div>'; }).join("");
}
renderMainPanels();
renderDirectory("");

/* Inline directory drawer: the toggle stays in the DOM after the panel. */
(function(){
  const drawer = document.getElementById("directoryDrawer");
  const toggle = document.getElementById("directoryToggle");
  const directoryPanel = document.getElementById("directoryPanel");
  if(!drawer || !toggle || !directoryPanel) return;
  let busy = false;
  function setExpanded(expanded){
    toggle.setAttribute("aria-expanded", expanded ? "true" : "false");
    toggle.innerHTML = expanded
      ? '<span class="directory-toggle-arrow" aria-hidden="true">↑</span><span class="directory-toggle-label">Hide other committees</span>'
      : '<span class="directory-toggle-arrow" aria-hidden="true">↓</span><span class="directory-toggle-label">Discover other committees</span>';
  }
  function transitionEnd(handler){
    function onEnd(event){
      if(event.propertyName !== "height") return;
      directoryPanel.removeEventListener("transitionend", onEnd);
      handler();
    }
    directoryPanel.addEventListener("transitionend", onEnd);
  }
  function finishTransition(){
    drawer.classList.remove("is-transitioning");
    busy = false;
    toggle.focus({preventScroll:true});
  }
  function finishOpen(){
    directoryPanel.style.height = "auto";
    directoryPanel.style.overflow = "visible";
    directoryPanel.inert = false;
    directoryPanel.removeAttribute("aria-hidden");
    finishTransition();
  }
  function openDirectory(){
    if(busy || toggle.getAttribute("aria-expanded") === "true") return;
    busy = true;
    drawer.classList.add("is-transitioning");
    directoryPanel.hidden = false;
    directoryPanel.inert = false;
    directoryPanel.removeAttribute("aria-hidden");
    setExpanded(true);
    directoryPanel.style.height = "0px";
    directoryPanel.style.overflow = "hidden";
    void directoryPanel.offsetHeight;
    directoryPanel.style.height = directoryPanel.scrollHeight + "px";
    if(reduced){ finishOpen(); return; }
    transitionEnd(finishOpen);
  }
  function closeDirectory(){
    if(busy || toggle.getAttribute("aria-expanded") !== "true") return;
    busy = true;
    drawer.classList.add("is-transitioning");
    directoryPanel.inert = true;
    directoryPanel.setAttribute("aria-hidden", "true");
    directoryPanel.style.height = directoryPanel.scrollHeight + "px";
    directoryPanel.style.overflow = "hidden";
    setExpanded(false);
    void directoryPanel.offsetHeight;
    directoryPanel.style.height = "0px";
    function finishClose(){
      directoryPanel.hidden = true;
      directoryPanel.style.height = "";
      directoryPanel.style.overflow = "";
      finishTransition();
    }
    if(reduced){ finishClose(); return; }
    transitionEnd(finishClose);
  }
  toggle.addEventListener("click", function(){
    if(toggle.getAttribute("aria-expanded") === "true") closeDirectory(); else openDirectory();
  });
  document.addEventListener("click", function(e){
    const button = e.target.closest ? e.target.closest("[data-directory-members]") : null;
    if(!button) return;
    const roster = document.getElementById(button.getAttribute("aria-controls"));
    if(!roster) return;
    const expanded = button.getAttribute("aria-expanded") === "true";
    button.setAttribute("aria-expanded", expanded ? "false" : "true");
    button.innerHTML = expanded ? 'View Members <span aria-hidden="true">↓</span>' : 'Hide Members <span aria-hidden="true">↑</span>';
    roster.hidden = expanded;
  });
})();

/* Leadership: one featured adviser, then higher executives. */
(function(){
  const adv = document.getElementById("adviserBlock");
  const list = document.getElementById("execList");
  const leaders = DATA.leaders || [];
  const adviser = leaders.find(function(l){ return /adviser/i.test(l.role); }) || leaders[0];
  const rest = leaders.filter(function(l){ return l !== adviser; });
  function leaderPhoto(p, cls){
    return photoFrame(p, cls, false);
  }
  function roleIcon(role){
    let path = '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>';
    if(/president/i.test(role)) path = '<path d="m2 8 5 4 5-8 5 8 5-4-2 12H4L2 8z"/><path d="M4 20h16"/>';
    else if(/internal/i.test(role)) path = '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>';
    else if(/external/i.test(role)) path = '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>';
    return '<svg class="leader-role-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+path+'</svg>';
  }
  function contactButton(person, featured){
    return '<button class="btn '+(featured ? 'btn-primary' : 'btn-secondary')+' leader-contact" type="button" data-contact data-recipient-id="'+esc(person.contact_id || '')+'" data-to="'+esc(person.name+" ("+person.role+")")+'" aria-label="Contact '+esc(person.name)+'"><svg class="leader-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg><span>Contact</span><svg class="leader-contact-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>';
  }
  if(adviser){
    adv.innerHTML = '<figure class="leader-card leader-card--adviser"><div class="leader-photo-wrap">'+leaderPhoto(adviser,"leader-frame")+'<span class="leader-ribbon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M7 18c0-8 5-13 9-13s9 5 9 13M7 18l-3-2m3 2-1-4m19 4 3-2m-3 2 1-4M9 22l-3 2m3-2-1 4m15-4 3 2m-3-2 1 4M11 24l-2 3m2-3 1 4m9-4 2 3m-2-3-1 4M12 7l-2-3m2 3 1-4m7 4 2-3m-2 3-1-4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg></span></div><figcaption class="leader-meta"><h3 class="nm">'+esc(adviser.name)+'</h3><span class="leader-role">'+roleIcon(adviser.role)+'<span>'+esc(adviser.role)+'</span></span>'+contactButton(adviser,true)+'</figcaption></figure>';
  }
  list.innerHTML = rest.map(function(p){
    return '<li class="leader-card leader-card--executive"><div class="leader-photo-wrap">'+leaderPhoto(p,"leader-frame")+'</div><div class="leader-meta"><h3 class="nm">'+esc(p.name)+'</h3><span class="leader-role">'+roleIcon(p.role)+'<span>'+esc(p.role)+'</span></span>'+contactButton(p,false)+'</div></li>';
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
        '<div class="actions"><a class="btn btn-primary btn-small" href="'+esc(internalRequestTarget(owner?owner.id:owners[key].toLowerCase()))+'">'+(IS_AUTHENTICATED ? 'Open internal request' : 'Sign in to request')+' →</a></div></div>';
  }).join("");
})();


/* Drawer nav: right-side panel over dimmed page. Single 1024px breakpoint
   token shared with CSS (.nav-desktop / .burger). No URL/history change on
   open/close; in-page links close first, hydrate lazy sections (same as
   ui.js), then scroll. */
const burger = document.getElementById("burger");
const mobileMenu = document.getElementById("mobileMenu");
const navBackdrop = document.getElementById("navBackdrop");
const drawerClose = document.getElementById("drawerClose");
const pageBehind = Array.from(document.querySelectorAll(".site-header, #main, .site-footer, .utility"));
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
  if(drawerClose) drawerClose.focus({ preventScroll: true });
  else mobileMenu.focus({ preventScroll: true });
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
  const mobileNavigation = !desktopMQ.matches;
  if(target.scrollIntoView && mobileNavigation && !reduce){
    const previousBehavior = document.documentElement.style.scrollBehavior;
    document.documentElement.style.scrollBehavior = "auto";
    target.scrollIntoView({ behavior: "auto", block: "start" });
    window.scrollBy(0, -document.querySelector(".site-header").getBoundingClientRect().height);
    requestAnimationFrame(function(){ document.documentElement.style.scrollBehavior = previousBehavior; });
  } else if(target.scrollIntoView){
    target.scrollIntoView(reduce ? { behavior: "auto", block: "start" } : { behavior: "smooth", block: "start" });
  }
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
if(drawerClose) drawerClose.addEventListener("click", function(){ closeMenu(true); });
if(navBackdrop) navBackdrop.addEventListener("click", function(){ closeMenu(true); });
mobileMenu.addEventListener("click", function(e){
  const a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
  if(!a) return;
  const hash = a.getAttribute("href");
  if(!hash || hash.length < 2) return;
  e.preventDefault();
   closeMenu(false);
  requestAnimationFrame(function(){ requestAnimationFrame(function(){ goToHash(hash); }); });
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
function lockScroll(on){ document.documentElement.style.overflow = on ? "hidden" : ""; }
document.addEventListener("uim:modal-open", function(){ lockScroll(true); });
document.addEventListener("uim:modal-close", function(){
  if(!contactModal.classList.contains("open") && !requestModal.classList.contains("open") && !mobileMenu.classList.contains("open")) lockScroll(false);
});
/* B5-PUBLIC-FORMS-START */
/* Bounded public overlay ownership + one async contact owner. Extracted by
   tests/browser/b5-public-contact.mjs, so it must stay free of Blade syntax. */
(function(){
  "use strict";
  var inertState = [];

  function byId(id){ return document.getElementById(id); }
  function isVisible(el){
    return !!(el && el.isConnected && !el.disabled && el.getAttribute("aria-hidden") !== "true" && el.getClientRects().length);
  }
  function focusableIn(root){
    return Array.prototype.filter.call(
      root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
      isVisible
    );
  }
  function currentOverlay(){
    var open = document.querySelectorAll(".overlay.open");
    return open.length ? open[open.length - 1] : null;
  }
  function sharedModalOpen(){
    return Array.prototype.some.call(document.querySelectorAll(".uim-modal"), function(node){
      return node.getAttribute("aria-hidden") === "false";
    });
  }
  function inertBackground(active){
    inertState = [];
    Array.prototype.forEach.call(document.body.children, function(el){
      if(!el || el === active || !el.tagName) return;
      if(/^(SCRIPT|STYLE|LINK|META|TEMPLATE|NOSCRIPT)$/.test(el.tagName)) return;
      if(el.classList.contains("uim-modal") || el.classList.contains("ui-net-toast") || el.classList.contains("notify-root")) return;
      inertState.push({ element: el, inert: el.inert });
      el.inert = true;
    });
  }
  function restoreBackground(){
    inertState.forEach(function(record){ record.element.inert = record.inert; });
    inertState = [];
  }
  function fitPanel(){
    var overlay = currentOverlay();
    if(!overlay) return;
    var panel = overlay.querySelector(".panel");
    if(!panel) return;
    var viewport = window.visualViewport;
    var height = viewport && viewport.height ? viewport.height : window.innerHeight;
    if(height > 0){
      if(overlay.id === "contactModal"){
        overlay.style.top = (viewport && viewport.offsetTop ? viewport.offsetTop : 0) + "px";
        overlay.style.height = height + "px";
        overlay.style.bottom = "auto";
        panel.style.maxHeight = Math.max(0, height - 32) + "px";
      } else panel.style.maxHeight = Math.max(240, height - 32) + "px";
    }
  }
  function openOverlay(el, opener){
    if(!el) return;
    if(!el.classList.contains("open")){
      if(el.id === "contactModal") el.inert = false;
      el._b5Opener = opener || document.activeElement;
      el.classList.add("open");
      el.setAttribute("aria-hidden", "false");
      document.documentElement.style.overflow = "hidden";
      inertBackground(el);
      fitPanel();
    }
    var first = el.querySelector('input:not([readonly]):not([type="hidden"]), textarea, select, button');
    if(first) window.setTimeout(function(){
      if(el.classList.contains("open") && !el.contains(document.activeElement)) first.focus();
    }, 80);
  }
  function closeOverlay(el){
    if(!el || !el.classList.contains("open")) return;
    el.classList.remove("open");
    if(el.id === "contactModal") el.inert = true;
    el.setAttribute("aria-hidden", "true");
    restoreBackground();
    var panel = el.querySelector(".panel");
    if(panel) panel.style.maxHeight = "";
    if(el.id === "contactModal"){
      el.style.top = "";
      el.style.height = "";
      el.style.bottom = "";
    }
    if(!currentOverlay()){
      var menu = byId("mobileMenu");
      if(!menu || !menu.classList.contains("open")) document.documentElement.style.overflow = "";
    }
    var opener = el._b5Opener;
    el._b5Opener = null;
    if(opener && isVisible(opener)){ opener.focus(); return; }
    if(el.id === "contactModal"){
      var alternatives = document.querySelectorAll("[data-open-contact]");
      for(var i = 0; i < alternatives.length; i++){
        if(isVisible(alternatives[i])){ alternatives[i].focus(); return; }
      }
    }
  }
  function releaseForm(form, attempt){
    form.dispatchEvent(new CustomEvent("uim:submit-safe-to-retry", { bubbles: true, detail: { attempt: attempt } }));
    delete form.dataset.uiBusy;
    Array.prototype.forEach.call(form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]'), function(button){
      button.disabled = false;
      button.removeAttribute("aria-busy");
      button.classList.remove("is-loading");
    });
  }
  function clearFieldErrors(form){
    Array.prototype.forEach.call(form.querySelectorAll("[data-contact-error]"), function(node){ node.remove(); });
    Array.prototype.forEach.call(form.querySelectorAll('[aria-invalid="true"]'), function(field){
      field.removeAttribute("aria-invalid");
      var describedBy = (field.getAttribute("aria-describedby") || "").split(/\s+/).filter(function(id){ return id && id.indexOf("contact-error-") !== 0; }).join(" ");
      if(describedBy) field.setAttribute("aria-describedby", describedBy);
      else field.removeAttribute("aria-describedby");
    });
  }
  function showFieldErrors(form, errors){
    var first = null;
    Object.keys(errors || {}).forEach(function(name){
      var message = Array.isArray(errors[name]) ? errors[name][0] : errors[name];
      if(!message) return;
      var field = form.elements.namedItem(name);
      if(!field || field.type === "hidden") return;
      var id = "contact-error-" + name;
      var node = byId(id);
      if(!node){
        node = document.createElement("p");
        node.id = id;
        node.className = "field-error";
        node.setAttribute("data-contact-error", "");
      }
      node.textContent = message;
      var wrapper = field.closest(".field") || field.parentNode;
      if(node.parentNode !== wrapper) wrapper.appendChild(node);
      field.setAttribute("aria-invalid", "true");
      var describedBy = (field.getAttribute("aria-describedby") || "").split(/\s+/).filter(Boolean);
      if(describedBy.indexOf(id) === -1) describedBy.push(id);
      field.setAttribute("aria-describedby", describedBy.join(" "));
      if(!first) first = field;
    });
    if(first) first.focus();
  }
  function showError(message){
    var error = byId("contactError");
    var unknown = byId("contactUnknown");
    if(unknown) unknown.hidden = true;
    if(!error) return;
    error.textContent = message;
    error.hidden = false;
  }
  function showUnknown(form){
    form.dataset.b5Unknown = "1";
    var error = byId("contactError");
    var unknown = byId("contactUnknown");
    if(error) error.hidden = true;
    if(unknown){
      unknown.hidden = false;
      var reload = unknown.querySelector("a");
      if(reload) reload.focus();
    }
  }
  function showSuccess(form, message){
    var messageNode = byId("contactSuccessMsg");
    var title = byId("contactSuccessTitle");
    var wrap = byId("contactFormWrap");
    var success = byId("contactSuccess");
    if(messageNode) messageNode.textContent = message || "Your message is queued for delivery to the council. Queuing is not a guarantee of delivery or a reply.";
    clearFieldErrors(form);
    form.reset();
    delete form.dataset.b5Unknown;
    if(wrap) wrap.style.display = "none";
    if(success) success.classList.add("show");
    if(title) title.focus();
  }
  function initContact(){
    var form = byId("contactForm");
    if(!form || form.dataset.b5Ready) return;
    form.dataset.b5Ready = "1";
    var message = byId("cMsg");
    var counter = byId("contactMessageCount");
    function updateMessageCount(){
      if(message && counter) counter.textContent = String(Array.from(message.value).length);
    }
    if(message) message.addEventListener("input", updateMessageCount);
    form.addEventListener("reset", function(){ window.setTimeout(updateMessageCount, 0); });
    updateMessageCount();
    form.addEventListener("submit", function(event){
      if(event.defaultPrevented) return;
      event.preventDefault();
      if(form._b5Pending || form.dataset.b5Unknown === "1") return;
      form._b5Pending = true;
      var attempt = form._uimSubmitAttempt;
      form.setAttribute("aria-busy", "true");
      clearFieldErrors(form);
      var error = byId("contactError");
      var unknown = byId("contactUnknown");
      if(error) error.hidden = true;
      if(unknown) unknown.hidden = true;
      var csrfMeta = document.querySelector('meta[name="csrf-token"]');
      var headers = { "Accept": "application/json" };
      if(csrfMeta) headers["X-CSRF-TOKEN"] = csrfMeta.content;
      fetch(form.dataset.endpoint, {
        method: "POST",
        credentials: "same-origin",
        headers: headers,
        body: new FormData(form)
      }).then(function(response){
        return response.json().then(function(body){
          return { response: response, body: body, parsed: true };
        }).catch(function(){
          return { response: response, body: {}, parsed: false };
        });
      }).then(function(result){
        var response = result.response;
        var body = result.body;
        if(response.ok && result.parsed){
          showSuccess(form, body.message);
          releaseForm(form, attempt);
          return;
        }
        if(response.ok){
          showUnknown(form);
          return;
        }
        if(response.status >= 400 && response.status < 500){
          releaseForm(form, attempt);
          if(response.status === 422){
            showFieldErrors(form, body.errors || {});
            showError(body.message || "Nothing was sent. Check the highlighted fields.");
            return;
          }
          if(response.status === 419){
            showError("Your session expired. Reload this page, then send your message again.");
            return;
          }
          if(response.status === 429){
            showError("Too many messages were sent from this connection. Wait a moment, then try again.");
            return;
          }
          showError(body.message || "The message was not sent. Check your details and try again.");
          return;
        }
        showUnknown(form);
      }, function(){
        showUnknown(form);
      }).finally(function(){
        form._b5Pending = false;
        form.removeAttribute("aria-busy");
      });
    });
  }
  document.addEventListener("keydown", function(event){
    if(event.defaultPrevented) return;
    var overlay = currentOverlay();
    if(!overlay || sharedModalOpen()) return;
    if(event.key === "Escape"){
      event.preventDefault();
      closeOverlay(overlay);
      return;
    }
    if(event.key !== "Tab") return;
    var list = focusableIn(overlay);
    if(!list.length){ event.preventDefault(); return; }
    var first = list[0];
    var last = list[list.length - 1];
    if(!overlay.contains(document.activeElement)){ event.preventDefault(); first.focus(); return; }
    if(event.shiftKey && document.activeElement === first){ event.preventDefault(); last.focus(); }
    else if(!event.shiftKey && document.activeElement === last){ event.preventDefault(); first.focus(); }
  });
  if(window.visualViewport){
    window.visualViewport.addEventListener("resize", fitPanel);
    window.visualViewport.addEventListener("scroll", fitPanel);
  }
  window.addEventListener("resize", fitPanel);
  window.UIMPublicOverlay = { open: openOverlay, close: closeOverlay, release: releaseForm };
  initContact();
})();
/* B5-PUBLIC-FORMS-END */
 function openContact(recipientId, to, opener){
  const form = document.getElementById("contactForm");
  document.getElementById("contactFormWrap").style.display = "";
  document.getElementById("contactSuccess").classList.remove("show");
   document.getElementById("cRecipient").value = recipientId || DATA.council.contact_id || "";
   document.getElementById("cTo").value = to || DATA.council.shortName || "CHS Student Council";
   document.getElementById("contactError").hidden = true;
   if(form.dataset.b5Unknown === "1") document.getElementById("contactUnknown").hidden = false;
  closeMenu(); window.UIMPublicOverlay.open(contactModal, opener);
}
const FIELD_TPL = {
  text: function(f){ return '<div class="field"><label for="request-field-'+esc(f.name)+'">'+esc(f.label)+'</label><input id="request-field-'+esc(f.name)+'" name="'+esc(f.name)+'" type="text" '+(f.placeholder?'placeholder="'+esc(f.placeholder)+'" ':"")+(f.required?"required":"")+' /></div>'; },
  email: function(f){ return '<div class="field"><label for="request-field-'+esc(f.name)+'">'+esc(f.label)+'</label><input id="request-field-'+esc(f.name)+'" name="'+esc(f.name)+'" type="email" '+(f.required?"required":"")+' /></div>'; },
  number: function(f){ return '<div class="field" data-amount><label for="request-field-'+esc(f.name)+'">'+esc(f.label)+'</label><input id="request-field-'+esc(f.name)+'" name="'+esc(f.name)+'" type="number" min="0" step="0.01" /></div>'; },
  textarea: function(f){ return '<div class="field"><label for="request-field-'+esc(f.name)+'">'+esc(f.label)+'</label><textarea id="request-field-'+esc(f.name)+'" name="'+esc(f.name)+'" '+(f.required?"required":"")+'></textarea></div>'; },
  select: function(f){ return '<div class="field"><label for="request-field-'+esc(f.name)+'">'+esc(f.label)+'</label><select id="request-field-'+esc(f.name)+'" name="'+esc(f.name)+'" '+(f.required?"required":"") +'>'+f.options.map(function(o){ return '<option>'+esc(o)+'</option>'; }).join("")+'</select></div>'; },
 file: function(f){ return '<div class="field"><label for="request-field-'+esc(f.name)+'">'+esc(f.label)+'</label><input id="request-field-'+esc(f.name)+'" name="'+esc(f.name)+'" type="file" /></div>'; }
};
function requestCreateTarget(committeeId){
  return REQUEST_CREATE_ROUTE_TEMPLATE.replace('__COMMITTEE__', encodeURIComponent(committeeId));
}
function openRequest(type, committeeId, trigger){
  const def = FORM_DEFS[type]; if(!def) return;
  closeMenu();
  const formWrap = document.getElementById("requestFormWrap");
  if(!IS_AUTHENTICATED){
    if(window.UIMConfirm) window.UIMConfirm.openPreset("login-required", {
      trigger: trigger,
      redirect: requestCreateTarget(committeeId)
    });
    return;
  }
  if(!CAN_CREATE_COMMITTEE_REQUEST){
    if(window.UIMConfirm) window.UIMConfirm.openPreset("not-authorized", { trigger: trigger });
    return;
  }
  formWrap.hidden = false;
  requestModal.setAttribute("aria-labelledby", "requestTitle");
  formWrap.style.display = "";
  document.getElementById("requestSuccess").classList.remove("show");
  document.getElementById("requestTitle").textContent = def.title;
  document.getElementById("requestNote").textContent = def.note;
  const form = document.getElementById("requestForm");
  form.method = "post";
  form.action = REQUEST_STORE_ROUTE_TEMPLATE.replace('__COMMITTEE__', encodeURIComponent(committeeId));
  form.enctype = "multipart/form-data";
  form.dataset.formType = type; form.dataset.endpoint = form.action; form.dataset.committee = committeeId;
  const submissionKey = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now())+"-"+Math.random().toString(16).slice(2);
  form.innerHTML = '<input type="hidden" name="_token" value="'+esc(CSRF_TOKEN)+'" />'+
    '<input type="hidden" name="kind" value="'+esc(type)+'" />'+
    '<input type="hidden" name="submission_key" value="'+esc(submissionKey)+'" />'+
    '<div class="field"><label><input type="checkbox" name="consent" value="1" required /> I consent to CHS Student Council processing this request for committee operations.</label></div>'+
    def.fields.map(function(f){ return FIELD_TPL[f.type](f); }).join("") +
    '<p class="form-error" id="requestError" role="alert" hidden></p>'+
    '<button class="btn btn-primary" type="submit">Submit request →</button><p class="form-note">'+esc(def.note)+'</p>';
  const sel = form.querySelector('select[name="request_type"]'), amt = form.querySelector("[data-amount]");
  if(sel && amt){ const toggle = function(){ amt.style.display = sel.value === "Fund request" ? "" : "none"; }; sel.addEventListener("change", toggle); toggle(); }
  window.UIMPublicOverlay.open(requestModal, trigger);
}
document.addEventListener("click", function(e){
 if(e.target.closest("[data-open-contact]")){ openContact(DATA.council.contact_id, DATA.council.shortName, e.target.closest("[data-open-contact]")); return; }
  const dc = e.target.closest("[data-contact]");
 if(dc){ openContact(dc.dataset.recipientId, dc.dataset.to || "CHS Student Council", dc); return; }
    const rq = e.target.closest("[data-open-request]");
     if(rq){ openRequest(rq.dataset.openRequest, rq.dataset.committee, rq); return; }
   const ov = e.target.closest(".overlay");
   if(ov && (e.target === ov || e.target.classList.contains("backdrop") || e.target.closest("[data-close]"))){ window.UIMPublicOverlay.close(ov); return; }
});
document.addEventListener("keydown", function(e){ if(e.key === "Escape" && !e.defaultPrevented && mobileMenu.classList.contains("open") && !document.querySelector(".overlay.open")) closeMenu(true); });
  document.getElementById("requestForm").addEventListener("submit", async function(e){
    if(e.defaultPrevented) return;
    e.preventDefault();
    const form = this, error = form.querySelector("#requestError"), button = form.querySelector("button[type=submit]");
    if(form._b5Pending || form.dataset.b5Unknown === "1") return;
    if(!form.reportValidity() || !button) return;
    form._b5Pending = true;
    const attempt = form._uimSubmitAttempt;
    error.hidden = true; button.disabled = true;
    let unknown = false;
    try {
      const response = await fetch(form.action, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Accept": "application/json",
          "X-Requested-With": "XMLHttpRequest",
          "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
        },
        body: new FormData(form)
      });
      const body = await response.json().catch(() => ({}));
      const responsePath = response.url ? new URL(response.url, window.location.origin).pathname : "";
      const loginPath = new URL(LOGIN_ROUTE, window.location.origin).pathname;
      if(response.status === 401 || response.status === 419 || (response.redirected && responsePath === loginPath)){
        window.UIMPublicOverlay.release(form, attempt);
        window.UIMConfirm.openPreset("session-expired", {
          trigger: button,
          redirect: requestCreateTarget(form.dataset.committee)
        });
        return;
      }
      if(response.status === 403){
        window.UIMPublicOverlay.release(form, attempt);
        window.UIMConfirm.openPreset("not-authorized", { trigger: button });
        return;
      }
      if(!response.ok){
        if(response.status >= 400 && response.status < 500) window.UIMPublicOverlay.release(form, attempt);
        else unknown = true;
        error.textContent = body.message || Object.values(body.errors || {}).flat()[0] || (unknown ? "We couldn’t confirm whether your request was submitted. Check Committee Requests before submitting again." : "The request was not submitted. Check the highlighted fields and try again.");
        error.hidden = false;
        return;
      }
      window.UIMPublicOverlay.release(form, attempt);
      if(response.redirected){
        window.location.assign(response.url);
        return;
      }
      document.getElementById("requestFormWrap").style.display = "none";
      document.getElementById("requestSuccess").classList.add("show");
    } catch (err) {
      unknown = true;
      form.dataset.b5Unknown = "1";
      error.textContent = "We couldn’t confirm whether your request was submitted. Check Committee Requests before submitting again.";
      error.hidden = false;
    } finally {
      form._b5Pending = false;
      if(!unknown) button.disabled = false;
    }
  });
</script>
<script src="{{ asset('js/uim-confirm.js') }}" defer></script>
<script src="{{ asset('js/csp-dom.js') }}" defer></script>
<script type="module" src="{{ asset('js/ui.js') }}"></script>
</body>
</html>
