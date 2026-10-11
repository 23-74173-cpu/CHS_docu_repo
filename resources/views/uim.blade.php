{{-- CHS SC UIM. Canonical Blade view served at `/` (routes/web.php).
     SINGLE SOURCE: edit this file, then run `python3 scripts/sync-static-mirror.py`
     to regenerate the static mirror at /index.html. Do not hand-edit index.html.
     Optional server data: view('uim', ['uim' => ['council'=>..., 'leaders'=>..., 'committees'=>...], 'showMemberEmails' => bool]).
     When absent, the bundled FALLBACK_DATA below is used. Forms are stubbed (no network). --}}
<!doctype html>
<!--
  CHS Student Council, Unified Internal Mechanism (Landing Page)
  Canonical copy: this Blade view. Static mirror: /index.html.
  (1) DATA: server `$uim` (JSON-encoded below) merged over FALLBACK_DATA. All
      committees / members / leaders render from DATA via JS.
      No hardcoded committee markup.
  (2) SHOW_MEMBER_EMAILS flag: server `$showMemberEmails` or false.
  (3) Form types + data-endpoint patterns (stubbed submit, no network):
        - funds      → data-endpoint="/committees/{id}/requests"  data-form-type="funds"
        - assistance → data-endpoint="/committees/{id}/requests"  data-form-type="assistance"
        - tracking   → data-endpoint="/committees/{id}/requests"  data-form-type="tracking"
      Contact form → data-endpoint="/contact" data-form-type="contact".
  (4) Font files expected in public/assets/fonts/:
        - /assets/fonts/Batica.woff2      (Display, "Batica")
        - /assets/fonts/Mayonnaise.woff2  (Display fallback, "Mayonnaise")
      Body/UI uses Google Font "Onest" (400, 500, 600) via Google Fonts CDN.
-->
<!-- TODO: confirm web-font license -->
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Welcome to the College of Health Sciences Student Council – Unified Internal Mechanism</title>
<meta name="description" content="Unified Internal Mechanism: internal document repository of the CHS Student Council (BatStateU Nasugbu)." />
<link rel="icon" href="{{ asset('favicon.ico') }}?v=fa5fdb58" sizes="16x16 32x32 48x48" />
<link rel="icon" href="{{ asset('favicon.svg') }}?v=e247216b" type="image/svg+xml" />
<link rel="icon" href="{{ asset('favicon-32.png') }}?v=dca576b7" sizes="32x32" type="image/png" />
<link rel="icon" href="{{ asset('favicon-192.png') }}?v=7cb18e36" sizes="192x192" type="image/png" />
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=c4942cef" sizes="180x180" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<!-- Async font CSS: keeps first paint off the third-party critical path. -->
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
<noscript><link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&display=swap" rel="stylesheet" /></noscript>
<link rel="stylesheet" href="{{ asset('css/ui.css') }}" />
<style>
/* TODO: confirm web-font license */
@font-face{font-family:"Batica";src:url("/assets/fonts/Batica.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
@font-face{font-family:"Mayonnaise";src:url("/assets/fonts/Mayonnaise.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
:root{
--bg:#001a22;
--bg-raised:#00262f;
--surface:#003347;
--brand:#004358;
--brand-2:#1f8a70;
--accent:#bedb39;
--accent-2:#ffe11b;
--ink:#ede8d0;
--ink-soft:rgba(237,232,208,.62);
--hairline:rgba(237,232,208,.14);
--on-accent:#00262f;
--radius-card:.75rem;--radius-card-lg:1rem;--radius-pill:62.5rem;
--font-display:"Batica","Mayonnaise",Georgia,serif;
--font-body:"Onest",system-ui,sans-serif;
--text-xs:.75rem;--text-sm:.875rem;--text-base:1rem;--text-md:1.125rem;
--ease-expo:cubic-bezier(.16,1,.3,1);
}
/* Reset */
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
html{font-size:16px;scroll-behavior:auto}
@media(max-width:1920px){html{font-size:.833333vw}}
@media(max-width:1440px){html{font-size:1.111111vw}}
@media(max-width:1024px){html{font-size:1.5625vw}}
@media(max-width:640px){html{font-size:4.444444vw}}
html.locked{position:relative;overflow:hidden;height:100%}
body{background:var(--bg);color:var(--ink);font-family:var(--font-body);font-size:1rem;line-height:1.6;-webkit-font-smoothing:antialiased;overflow-x:clip}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
button{cursor:pointer;font:inherit;color:inherit;background:none;border:0}
:focus-visible{outline:2px solid var(--accent);outline-offset:3px;border-radius:.25rem}
/* Themed scrollbar: raised track, teal thumb, lime hover (matches site palette) */
html{scrollbar-width:thin;scrollbar-color:var(--brand-2) var(--bg-raised)}
::-webkit-scrollbar{width:12px;height:12px}
::-webkit-scrollbar-track{background:var(--bg-raised)}
::-webkit-scrollbar-thumb{background:var(--brand-2);border:2px solid var(--bg-raised);border-radius:62.5rem;min-height:2.5rem}
::-webkit-scrollbar-thumb:hover{background:var(--accent)}
::-webkit-scrollbar-thumb:active{background:var(--accent-2)}
::-webkit-scrollbar-corner{background:var(--bg-raised)}
.panel,.menu{scrollbar-width:thin;scrollbar-color:var(--brand-2) var(--surface)}
.panel::-webkit-scrollbar,.menu::-webkit-scrollbar{width:8px;height:8px}
.panel::-webkit-scrollbar-track,.menu::-webkit-scrollbar-track{background:var(--surface)}
.panel::-webkit-scrollbar-thumb,.menu::-webkit-scrollbar-thumb{border-color:var(--surface)}
main{width:100%;overflow-x:clip;padding:.5rem}
@media(min-width:640px){main{padding:.75rem}}
section,footer{border-radius:var(--radius-card-lg)}
.font-display{font-family:var(--font-display)}
/* Section label: the only tracked-uppercase style on the page */
.eyebrow{display:inline-flex;align-items:center;gap:.5rem;font-size:.75rem;font-weight:500;text-transform:uppercase;letter-spacing:.18em;color:var(--ink-soft)}
.eyebrow::before{content:"";width:.375rem;height:.375rem;border-radius:50%;background:var(--accent);flex:none}
/* Buttons: true actions only, sentence case */
.btn{display:inline-flex;align-items:center;gap:.625rem;border-radius:var(--radius-pill);padding:.8rem 1.5rem;font-size:.875rem;font-weight:500;line-height:1;transition:background .2s,color .2s,border-color .2s}
.btn svg{width:1.125rem;height:1.125rem;flex:none}
.btn-accent{background:var(--accent);color:var(--on-accent)}
.btn-accent:hover{background:var(--accent-2)}
.btn-outline{border:1px solid var(--accent);color:var(--accent)}
.btn-outline:hover{background:var(--accent);color:var(--on-accent)}
.btn-ghost{border:1px solid var(--hairline);color:var(--ink)}
.btn-ghost:hover{border-color:var(--accent);color:var(--accent)}
.btn-sm{padding:.55rem 1rem;font-size:.8rem}
/* Header */
.site-header{position:absolute;top:0;left:0;right:0;z-index:40;display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1.5rem 1.5rem 0;font-size:.875rem;color:var(--ink)}
@media(min-width:640px){.site-header{padding:2rem 2.5rem 0}}
.nav-left,.nav-right{display:flex;align-items:center;gap:1.5rem}
.nav-left{display:none}
@media(min-width:1024px){.nav-left{display:flex}}
.nav-left a{opacity:.75}
.nav-left a:hover{color:var(--accent);opacity:1}
.brand-center{display:flex;align-items:center;gap:.625rem;font-size:1rem;font-weight:600;text-transform:uppercase;letter-spacing:.14em}
.brand-center svg{width:1.25rem;height:1.25rem}
.burger{width:2.5rem;height:2.5rem;border-radius:.5rem;background:var(--surface);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.375rem;border:1px solid var(--hairline)}
.burger span{display:block;width:1.125rem;height:1px;background:var(--ink)}
.burger:hover{border-color:var(--accent)}
.contact-text-btn{display:none}
@media(min-width:640px){.contact-text-btn{display:inline}}
.contact-text-btn:hover{color:var(--accent)}
/* Hero */
.hero{position:relative;min-height:32rem;height:calc(100svh - 1rem);border-radius:var(--radius-card-lg);background:var(--brand);overflow:hidden;display:flex;flex-direction:column;padding:5.75rem 1.5rem 1.5rem;isolation:isolate}
@media(min-width:640px){.hero{height:calc(100svh - 1.5rem);padding:6.5rem 2.5rem 2rem}}
.hero-bg{position:absolute;inset:0;z-index:-2;background:radial-gradient(60% 50% at 20% 20%,rgba(31,138,112,.5),transparent 70%),radial-gradient(50% 45% at 85% 75%,rgba(31,138,112,.35),transparent 70%),var(--brand)}
.hero-bg img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.hero-shade{position:absolute;inset:0;z-index:-1;background:linear-gradient(to bottom,rgba(0,26,34,.55),rgba(0,26,34,.35),rgba(0,26,34,.9))}
.hero h1{font-family:var(--font-display);font-weight:500;font-size:9vw;line-height:.95;letter-spacing:-.01em;margin-top:1.25rem;max-width:16ch}
.hero-bottom{margin-top:auto;display:flex;flex-direction:column;gap:1.25rem}
@media(min-width:640px){.hero-bottom{flex-direction:row;justify-content:space-between;align-items:flex-end}}
.tagline{font-family:var(--font-display);font-size:1.75rem;line-height:1.15;margin-top:1rem}
.hero-email{font-size:var(--text-sm);color:var(--ink-soft);overflow-wrap:anywhere;display:inline-block;margin-top:.4rem}
.hero-email:hover{color:var(--accent)}
.hero-right{display:flex;gap:1rem;align-items:stretch;flex-wrap:wrap}
.solid-card{background:var(--surface);border:1px solid var(--hairline);border-radius:var(--radius-card);padding:.75rem}
.leader-slider{display:none;width:16rem}
@media(min-width:768px){.leader-slider{display:block}}
.slider-top{display:flex;gap:.75rem;align-items:center}
.slider-top img,.slider-top .thumb-fallback{width:3.5rem;height:3.5rem;border-radius:.5rem;object-fit:cover;flex:none}
.thumb-fallback{background:var(--bg-raised);border:1px solid var(--hairline)}
.slider-role{font-size:.8rem;color:var(--ink-soft)}
.slider-name{font-size:.9rem;font-weight:500}
.slider-link{font-size:.8rem;margin-top:.25rem;display:inline-block;opacity:.8}
.slider-link:hover{color:var(--accent)}
.slider-nav{display:flex;align-items:center;gap:.5rem;margin-top:.625rem}
.slider-nav .dots{display:flex;gap:.375rem;margin:0;flex:1}
.dots button{height:.375rem;width:.375rem;border-radius:var(--radius-pill);background:rgba(237,232,208,.35)}
.dots button[aria-current="true"]{width:1.25rem;background:var(--accent)}
.step-btn{width:1.75rem;height:1.75rem;border-radius:.5rem;border:1px solid var(--hairline);display:flex;align-items:center;justify-content:center;font-size:.9rem;line-height:1}
.step-btn:hover{border-color:var(--accent);color:var(--accent)}
.council-card{width:100%;max-width:15rem}
@media(min-width:640px){.council-card{width:15rem}}
.council-num{font-family:var(--font-display);font-size:3rem;line-height:1}
.council-label{font-size:.875rem;font-weight:500;margin-top:.25rem}
.council-rule{height:1px;background:var(--hairline);margin:.625rem 0}
.council-cap{font-size:.75rem;color:var(--ink-soft)}
/* Generic section: content-driven heights, compact rhythm */
.section{padding:3.5rem 1.5rem}
@media(min-width:640px){.section{padding:4.25rem 2.5rem}}
.section-raised{background:var(--bg-raised)}
.section h2{font-family:var(--font-display);font-weight:500;font-size:2.25rem;line-height:1.05;margin-top:1rem;max-width:22ch}
@media(min-width:640px){.section h2{font-size:3rem}}
/* Committees grid */
.committee-grid{margin-top:2rem;display:grid;gap:1rem;grid-template-columns:repeat(2,1fr)}
@media(min-width:768px){.committee-grid{grid-template-columns:repeat(3,1fr)}}
@media(min-width:1024px){.committee-grid{grid-template-columns:repeat(var(--cols,5),1fr)}}
.comm-cell{background:var(--surface);border:1px solid var(--hairline);border-radius:var(--radius-card);padding:1rem;display:flex;flex-direction:column;align-items:center;text-align:center;gap:.5rem;transition:border-color .2s,transform .2s}
.comm-cell:hover{border-color:var(--brand-2);transform:translateY(-2px)}
.comm-logo{width:3.5rem;height:3.5rem;border-radius:.5rem;background:var(--brand);border:1px solid var(--brand-2);display:flex;align-items:center;justify-content:center;overflow:hidden;flex:none;font-weight:600}
.comm-logo img{width:100%;height:100%;object-fit:cover}
.comm-abbr{font-size:.75rem;color:var(--accent);font-weight:600}
.comm-name{font-size:.85rem;font-weight:500;line-height:1.45;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
/* Committee detail: one container, figure + rows */
.committee-detail{margin-top:.75rem;background:var(--bg)}
.committee-detail.alt{background:var(--bg-raised)}
.comm-head{display:flex;flex-direction:column;align-items:flex-start;gap:.875rem;margin-top:1.5rem}
@media(min-width:640px){.comm-head{flex-direction:row;align-items:center;gap:1rem}}
.comm-head .comm-logo{width:3.5rem;height:3.5rem}
.comm-head h2{margin:0}
.blurb{font-size:var(--text-sm);color:var(--ink-soft);max-width:34rem;margin-top:.75rem;line-height:1.65}
.comm-meta{font-size:.8rem;color:var(--ink-soft);margin-top:.75rem}
.comm-meta strong{color:var(--ink);font-weight:600}
.comm-grid12{margin-top:1.75rem;display:grid;gap:2rem;grid-template-columns:minmax(0,1fr)}
@media(min-width:1024px){.comm-grid12{grid-template-columns:repeat(12,minmax(0,1fr))}}
/* Alternate EO rail side per section for editorial variety (≥lg only) */
@media(min-width:1024px){.committee-detail.flip .eo-col{order:2}}
.eo-col,.members-col{grid-column:auto;min-width:0}
@media(min-width:1024px){.eo-col{grid-column:span 5}.members-col{grid-column:span 7}}
.eo-figure{max-width:13rem;margin:0}
.eo-photo{position:relative;aspect-ratio:3/4;border-radius:.5rem;overflow:hidden;background:var(--bg-raised);border:1px solid var(--hairline)}
.eo-photo img{width:100%;height:100%;object-fit:cover}
.photo-fallback{display:flex;align-items:center;justify-content:center;width:100%;height:100%;background:var(--bg-raised);color:var(--ink-soft);font-family:var(--font-display);font-size:2rem}
.eo-figure figcaption{margin-top:1rem;padding-top:1rem;border-top:1px solid var(--hairline)}
.eo-figure .nm{font-weight:600}
.eo-figure .ps{font-size:.8rem;color:var(--ink-soft);margin-top:.125rem}
.eo-figure .btn{margin-top:.75rem}
.roster-label{font-size:.8rem;color:var(--ink-soft);margin:0 0 .25rem}
.member-row{display:flex;justify-content:space-between;align-items:baseline;gap:1rem;padding:.625rem 0;border-top:1px solid var(--hairline)}
.member-row .mn{font-size:var(--text-base);font-weight:500;line-height:1.45}
.member-row .mp{font-size:.8rem;color:var(--ink-soft);margin-top:.125rem}
.member-contact{flex:none;font-size:.85rem;color:var(--accent);overflow-wrap:anywhere;text-align:right}
.member-contact:hover{color:var(--accent-2)}
button.member-contact:hover{text-decoration:underline}
/* Request panel: the single boxed CTA per section */
.request-panel{margin-top:2rem;background:var(--brand);border:1px solid var(--brand-2);border-radius:var(--radius-card);padding:1.5rem;display:flex;flex-direction:column;gap:1rem}
@media(min-width:640px){.request-panel{padding:1.75rem 2rem;flex-direction:row;align-items:center;justify-content:space-between}}
.request-panel h3{font-family:var(--font-display);font-size:1.5rem;font-weight:500;line-height:1.15}
.request-panel p{font-size:.875rem;color:var(--ink-soft);margin-top:.375rem}
/* Leadership */
.leader-row{margin-top:2rem;display:flex;flex-wrap:wrap;justify-content:center;gap:1.25rem}
.leader-card{width:16rem;background:var(--surface);border:1px solid var(--hairline);border-radius:var(--radius-card);overflow:hidden;transition:border-color .2s}
.leader-card:hover{border-color:var(--brand-2)}
.leader-card.featured{width:19rem}
.leader-photo{aspect-ratio:3/4;overflow:hidden;background:var(--surface)}
.leader-photo img{width:100%;height:100%;object-fit:cover}
.leader-cap{padding:1rem 1.25rem}
.leader-cap .nm{font-weight:600}
.leader-cap .rl{font-size:.75rem;color:var(--ink-soft);margin-top:.125rem}
/* Footer */
.site-footer{background:#00212b;margin-top:.75rem;padding:3.5rem 1.5rem}
@media(min-width:640px){.site-footer{padding:4rem 2.5rem}}
.cta-band{display:flex;flex-direction:column;gap:1.25rem;margin-bottom:2.25rem}
@media(min-width:768px){.cta-band{flex-direction:row;align-items:flex-end;justify-content:space-between}}
.cta-band p.cta-title{font-family:var(--font-display);font-size:2.5rem;line-height:1.05;margin-top:1rem}
.footer-cols{display:grid;gap:2rem;grid-template-columns:1fr}
@media(min-width:768px){.footer-cols{grid-template-columns:1.4fr 1fr 1fr}}
.footer-cols h4{font-size:.875rem;font-weight:600;margin-bottom:1rem}
.footer-cols ul{list-style:none;display:grid;gap:.5rem;font-size:.875rem}
.footer-cols a:hover{color:var(--accent)}
address{font-style:normal;font-size:.875rem;color:var(--ink-soft)}
address a{overflow-wrap:anywhere}
address a:hover{color:var(--accent)}
.bottom-bar{margin-top:2.25rem;padding-top:1.5rem;border-top:1px solid var(--hairline);display:flex;flex-direction:column;gap:.75rem;font-size:.75rem;color:var(--ink-soft)}
@media(min-width:640px){.bottom-bar{flex-direction:row;justify-content:space-between;align-items:center}}
/* Single reveal primitive: opacity + 12px rise, once */
.reveal{opacity:0;transform:translateY(12px)}
.reveal.is-visible{opacity:1;transform:none;transition:opacity .5s var(--ease-expo),transform .5s var(--ease-expo)}
#heroTitle{opacity:0;transform:translateY(12px)}
body.ready #heroTitle{opacity:1;transform:none;transition:opacity .6s var(--ease-expo),transform .6s var(--ease-expo)}
/* Overlays */
.overlay{position:fixed;inset:0;z-index:90;display:none;align-items:center;justify-content:center;padding:1rem}
.overlay.open{display:flex}
.backdrop{position:absolute;inset:0;background:rgba(0,10,14,.72)}
.panel{position:relative;background:var(--surface);border:1px solid var(--hairline);border-radius:var(--radius-card-lg);max-width:32rem;width:100%;padding:2rem;max-height:90svh;overflow:auto}
@media(min-width:640px){.panel{padding:2.5rem}}
.overlay.open .panel{animation:panel-in .2s var(--ease-expo)}
@keyframes panel-in{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}
.panel h3{font-family:var(--font-display);font-size:1.5rem;line-height:1.15;margin:.75rem 0 1.25rem}
.field{display:grid;gap:.375rem;margin-bottom:1rem}
.field label{font-size:.8rem;color:var(--ink-soft)}
.field input,.field select,.field textarea{background:var(--bg-raised);border:1px solid var(--hairline);border-radius:.5rem;color:var(--ink);padding:.8rem 1rem;font:inherit;font-size:.875rem;width:100%}
.field textarea{min-height:6rem;resize:vertical}
.field input[readonly]{opacity:.75}
.close-x{position:absolute;top:1rem;right:1rem;width:2.5rem;height:2.5rem;border-radius:.5rem;border:1px solid var(--hairline);display:flex;align-items:center;justify-content:center;font-size:1.1rem}
.close-x:hover{color:var(--accent);border-color:var(--accent)}
.form-note{font-size:.75rem;color:var(--ink-soft);margin-top:.75rem}
.success{display:none;text-align:center;padding:1rem 0}
.success.show{display:block}
.success .check{width:3.5rem;height:3.5rem;border-radius:50%;background:var(--accent);color:var(--on-accent);display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto 1rem}
/* Menu */
.menu{position:fixed;inset:0;z-index:70;background:var(--bg);display:none;flex-direction:column;padding:5.5rem 1.5rem 2rem;overflow:auto}
.menu.open{display:flex}
.menu a.big{font-family:var(--font-display);font-size:3rem;line-height:1.1;padding:.35rem 0}
@media(min-width:640px){.menu a.big{font-size:4.5rem}}
.menu a.big:hover{color:var(--accent)}
.menu .abbr-row{display:flex;flex-wrap:wrap;gap:.5rem;margin:1.5rem 0}
.menu .abbr-row a{font-size:.8rem;border:1px solid var(--hairline);border-radius:.5rem;padding:.5rem .9rem}
.menu .abbr-row a:hover{border-color:var(--accent);color:var(--accent)}
/* Loader: short, quiet */
.loader{position:fixed;inset:0;z-index:200;background:var(--bg);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.5rem;text-align:center;transition:opacity .3s ease}
.loader.done{opacity:0;pointer-events:none}
.loader .wordmark{font-size:1.5rem;text-transform:uppercase;letter-spacing:.14em;font-weight:600}
.loader .track{width:10rem;height:1px;background:rgba(237,232,208,.2)}
.loader .tag{font-size:.8rem;color:var(--ink-soft)}
.preview-bar{position:sticky;top:0;z-index:300;background:var(--accent-2);color:#00262f;font-size:.8rem;padding:.5rem 1rem;text-align:center}
.preview-bar a{font-weight:600;text-decoration:underline}
@media(prefers-reduced-motion:reduce){
*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
}
</style>
<script type="importmap">{"imports":{"lenis":"https://cdn.jsdelivr.net/npm/lenis@1.1.18/+esm"}}</script>
</head>
<body>
@if(!empty($preview))
<div class="preview-bar" role="status">Draft preview. This is not public. <a href="{{ route('admin.dashboard') }}">Back to admin</a></div>
@endif
<div class="loader" id="loader" role="status" aria-label="Loading">
  <div style="display:flex;align-items:center;gap:.75rem">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h18"/></svg>
    <span class="wordmark">CHS SC · UIM</span>
  </div>
  <div class="track" aria-hidden="true"></div>
  <div class="tag">Ne Quis Post Tergum</div>
</div>

<header class="site-header">
  <nav class="nav-left" aria-label="Primary" id="primaryNav"><a href="#committees">Committees</a><a href="#leadership">Leadership</a></nav>
  <a class="brand-center" href="#top" aria-label="CHS SC UIM home">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h18"/></svg>
    <span>CHS SC · UIM</span>
  </a>
  <div class="nav-right">
    <button class="contact-text-btn" data-open-contact type="button">Contact us</button>
    <button class="burger" id="burger" type="button" aria-label="Open menu" aria-expanded="false"><span></span><span></span></button>
  </div>
</header>

<main id="top">
  <!-- Hero -->
  <section class="hero" id="hero" aria-label="Welcome to the College of Health Sciences Student Council – Unified Internal Mechanism">
      <div class="hero-bg" aria-hidden="true"><x-ui.img id="heroImg" src="/assets/hero/hero-council.webp" alt="" :priority="true" :width="1600" :height="900" /></div>
    <div class="hero-shade" aria-hidden="true"></div>
    <p class="eyebrow" id="welcomeLine"></p>
    <h1 id="heroTitle" aria-label="Welcome to the College of Health Sciences Student Council – Unified Internal Mechanism"></h1>
    <div class="hero-bottom">
      <div>
        <p class="tagline" id="tagline"></p>
        <a class="hero-email" id="heroEmail" href="#">email</a>
      </div>
      <div class="hero-right">
        <div class="solid-card leader-slider" id="leaderSlider" aria-label="Leadership preview">
          <div class="slider-top" id="sliderCard"></div>
          <div class="slider-nav">
            <div class="dots" id="sliderDots" role="tablist" aria-label="Leadership slides"></div>
            <button class="step-btn" id="slidePrev" type="button" aria-label="Previous leader">‹</button>
            <button class="step-btn" id="slideNext" type="button" aria-label="Next leader">›</button>
          </div>
        </div>
        <div class="solid-card council-card reveal" id="councilCard"></div>
      </div>
    </div>
  </section>

  <!-- Committees grid -->
  <section class="section section-raised" id="committees" aria-labelledby="committeesH">
    <p class="eyebrow">The committees</p>
    <h2 id="committeesH">Browse the committees</h2>
    <div class="committee-grid reveal" id="committeeGrid"></div>
  </section>

  <!-- Committee sections injected here -->
  <div id="committeeSections"></div>

  <!-- Leadership -->
  <section class="section section-raised reveal" id="leadership" aria-labelledby="leadershipH" style="margin-top:.75rem">
    <p class="eyebrow">Leadership</p>
    <h2 id="leadershipH">Adviser and higher executives</h2>
    <div class="leader-row" id="leaderRow"></div>
  </section>

  <!-- Footer -->
  <footer class="site-footer" id="contact" aria-label="Contact">
    <div class="cta-band">
      <div><p class="eyebrow">Get in touch</p><p class="cta-title">Contact the council</p></div>
      <button class="btn btn-accent" data-open-contact type="button">Contact us <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
    </div>
    <div class="footer-cols">
      <div>
        <a class="brand-center" href="#top" style="justify-content:flex-start"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" width="20" height="20"><circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h18"/></svg><span>CHS SC · UIM</span></a>
        <address style="margin-top:1rem"><a id="footerEmail" href="#">email</a><br /><span id="footerAddress">BatStateU, Nasugbu</span></address>
      </div>
      <nav aria-label="Committees"><h4>Committees</h4><ul id="footerCommittees"></ul></nav>
      <nav aria-label="Council"><h4>Council</h4><ul id="footerCouncil"><li><a href="#committees">Committees</a></li><li><a href="#leadership">Leadership</a></li><li><a href="#contact">Contact</a></li></ul></nav>
    </div>
    <div class="bottom-bar"><span id="footerNote">© 2026 CHS Student Council, Unified Internal Mechanism. All rights reserved.</span><span><a href="#" aria-label="Privacy">Privacy</a> · <a href="#" aria-label="Terms">Terms</a></span></div>
  </footer>
</main>

<!-- Contact modal -->
<div class="overlay" id="contactModal" role="dialog" aria-modal="true" aria-labelledby="contactTitle" aria-hidden="true">
  <div class="backdrop" data-close></div>
  <div class="panel" data-panel>
    <button class="close-x" data-close type="button" aria-label="Close">✕</button>
    <div id="contactFormWrap">
      <p class="eyebrow">Contact</p>
      <h3 id="contactTitle">Contact the council</h3>
      <form data-endpoint="/contact" data-form-type="contact" id="contactForm" novalidate>
        <div class="field"><label for="cName">Full name</label><input id="cName" name="name" type="text" autocomplete="name" required /></div>
        <div class="field"><label for="cEmail">Email</label><input id="cEmail" name="email" type="email" autocomplete="email" required /></div>
        <div class="field"><label for="cTo">To</label><input id="cTo" name="to" type="text" readonly value="CHS Student Council" /></div>
        <div class="field"><label for="cMsg">Message</label><textarea id="cMsg" name="message" required></textarea></div>
        <button class="btn btn-accent" type="submit">Send message <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
      </form>
    </div>
    <div class="success" id="contactSuccess" role="status">
      <div class="check" aria-hidden="true">✓</div>
      <h3>Message sent</h3>
      <p id="contactSuccessMsg">Thanks. The council will be in touch.</p>
      <p style="margin-top:1rem"><button class="btn btn-ghost" data-close type="button">Done</button></p>
    </div>
  </div>
</div>

<!-- Request modal -->
<div class="overlay" id="requestModal" role="dialog" aria-modal="true" aria-labelledby="requestTitle" aria-hidden="true">
  <div class="backdrop" data-close></div>
  <div class="panel" data-panel>
    <button class="close-x" data-close type="button" aria-label="Close">✕</button>
    <div id="requestFormWrap">
      <p class="eyebrow">Request</p>
      <h3 id="requestTitle">Request</h3>
      <p class="form-note" id="requestNote"></p>
      <form id="requestForm" data-endpoint="/committees/unknown/requests" data-form-type="funds" novalidate style="margin-top:1rem"></form>
    </div>
    <div class="success" id="requestSuccess" role="status">
      <div class="check" aria-hidden="true">✓</div>
      <h3>Request received</h3>
      <p id="requestSuccessMsg">Thanks. The committee will be in touch.</p>
      <p style="margin-top:1rem"><button class="btn btn-ghost" data-close type="button">Done</button></p>
    </div>
  </div>
</div>

<!-- Menu -->
 <div class="menu" id="menu" aria-label="Site menu" aria-hidden="true" inert>
  <nav style="display:grid" id="menuLinks">
    <a class="big font-display" href="#committees">Committees</a>
    <a class="big font-display" href="#leadership">Leadership</a>
    <a class="big font-display" href="#contact">Contact</a>
  </nav>
  <div class="abbr-row" id="menuAbbr"></div>
  <div><button class="btn btn-accent" data-open-contact type="button">Contact us <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button></div>
</div>

<script type="module">
import Lenis from "lenis";

/* ============ DATA (server $uim merged over fallback) ============ */
const SHOW_MEMBER_EMAILS = @json(($showMemberEmails ?? false));

const ASSETS = {
  hero: "/assets/hero/hero-council.webp",
  fonts: ["/assets/fonts/Batica.woff2", "/assets/fonts/Mayonnaise.woff2"]
};

const FALLBACK_DATA = {
  council: {
    shortName: "CHS SC \u00B7 UIM",
    welcome: "Welcome to the College of Health Sciences Student Council",
    title: "Unified Internal Mechanism",
    tagline: "Ne Quis Post Tergum",
    email: "conahssc.nasugbu@g.batstate-u.edu.ph",
    address: "BatStateU, Nasugbu",
    heroBackground: ""
  },
  footer: {
    note: "© 2026 CHS Student Council, Unified Internal Mechanism. All rights reserved."
  },
  navigation: [
    { label: "Committees", href: "#committees" },
    { label: "Leadership", href: "#leadership" },
    { label: "Contact", href: "#contact" }
  ],
  leaders: [
    { role: "Adviser", name: "Adviser Name", photo: "/assets/people/adviser.webp" },
    { role: "Higher Executive", name: "Higher Executive Name", photo: "/assets/people/exec-1.webp" },
    { role: "Higher Executive", name: "Higher Executive Name", photo: "/assets/people/exec-2.webp" }
  ],
  committees: [
    { id: "cfim", abbr: "CFIM", name: "Committee on Financial Integrity and Management", logo: "/assets/logos/cfim.svg", blurb: "Fund requests and financial support documents.", form: "funds",
      head: { name: "Executive Officer Name", position: "Executive Officer", photo: "/assets/people/cfim-eo.webp", email: "eo.cfim@g.batstate-u.edu.ph" },
      members: [
        { name: "Deputy Name", position: "Deputy Officer", rank: 2, photo: "", email: "deputy.cfim@g.batstate-u.edu.ph" },
        { name: "Secretary Name", position: "Secretary", rank: 3, photo: "", email: "sec.cfim@g.batstate-u.edu.ph" },
        { name: "Treasurer Name", position: "Treasurer", rank: 4, photo: "", email: "treas.cfim@g.batstate-u.edu.ph" },
        { name: "Member One", position: "Member", rank: 5, photo: "", email: "m1.cfim@g.batstate-u.edu.ph" },
        { name: "Member Two", position: "Member", rank: 5, photo: "", email: "m2.cfim@g.batstate-u.edu.ph" }
      ] },
    { id: "chear", abbr: "CHEAR", name: "Committee on Honing and Enhancing Artistry and Representation", logo: "/assets/logos/chear.svg", blurb: "Assistance requests.", form: "assistance",
      head: { name: "Executive Officer Name", position: "Executive Officer", photo: "/assets/people/chear-eo.webp", email: "eo.chear@g.batstate-u.edu.ph" },
      members: [
        { name: "Deputy Name", position: "Deputy Officer", rank: 2, photo: "", email: "deputy.chear@g.batstate-u.edu.ph" },
        { name: "Secretary Name", position: "Secretary", rank: 3, photo: "", email: "sec.chear@g.batstate-u.edu.ph" },
        { name: "Member One", position: "Member", rank: 5, photo: "", email: "m1.chear@g.batstate-u.edu.ph" },
        { name: "Member Two", position: "Member", rank: 5, photo: "", email: "m2.chear@g.batstate-u.edu.ph" }
      ] },
    { id: "cads", abbr: "CADS", name: "Committee on Academic Documents and Support", logo: "/assets/logos/cads.svg", blurb: "Document tracking.", form: "tracking",
      head: { name: "Executive Officer Name", position: "Executive Officer", photo: "/assets/people/cads-eo.webp", email: "eo.cads@g.batstate-u.edu.ph" },
      members: [
        { name: "Deputy Name", position: "Deputy Officer", rank: 2, photo: "", email: "deputy.cads@g.batstate-u.edu.ph" },
        { name: "Secretary Name", position: "Secretary", rank: 3, photo: "", email: "sec.cads@g.batstate-u.edu.ph" },
        { name: "Archivist Name", position: "Archivist", rank: 4, photo: "", email: "arch.cads@g.batstate-u.edu.ph" },
        { name: "Member One", position: "Member", rank: 5, photo: "", email: "m1.cads@g.batstate-u.edu.ph" }
      ] },
    ...["Student Welfare", "Community Extension", "Public Relations", "Sports and Wellness", "Research and Innovation", "Discipline and Order", "Events and Logistics", "Faith and Formation", "Alumni Linkage"].map((n, i) => ({
      id: "com-" + String(i + 4).padStart(2, "0"), abbr: "COM-" + String(i + 4).padStart(2, "0"),
      name: "Committee on " + n, logo: "", blurb: "", form: null,
      head: { name: "Executive Officer Name", position: "Executive Officer", photo: "", email: "eo.com" + (i + 4) + "@g.batstate-u.edu.ph" },
      members: [
        { name: "Deputy Name", position: "Deputy Officer", rank: 2, photo: "", email: "d@g.batstate-u.edu.ph" },
        { name: "Secretary Name", position: "Secretary", rank: 3, photo: "", email: "s@g.batstate-u.edu.ph" },
        { name: "Treasurer Name", position: "Treasurer", rank: 4, photo: "", email: "t@g.batstate-u.edu.ph" },
        { name: "Member One", position: "Member", rank: 5, photo: "", email: "m1@g.batstate-u.edu.ph" },
        { name: "Member Two", position: "Member", rank: 5, photo: "", email: "m2@g.batstate-u.edu.ph" }
      ]
    }))
  ]
};
const SERVER_DATA = @json($uim ?? null);
const DATA = SERVER_DATA ?? FALLBACK_DATA;

const FORM_DEFS = {
  funds: { title: "Request Funds or Submit Financial Supporting Documents", note: "Sent directly to all CFIM members.",
    fields: [
      { name: "name", label: "Full name", type: "text", required: true },
      { name: "email", label: "Email", type: "email", required: true },
      { name: "org", label: "Organization/Department", type: "text", required: true },
      { name: "request_type", label: "Request type", type: "select", options: ["Fund request", "Supporting documents"], required: true },
      { name: "amount", label: "Amount", type: "number", showIf: { field: "request_type", value: "Fund request" } },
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

/* ============ Adaptive rem scale-up above 1920px ============ */
const FONT_BASE=16, BASE_W=1920, COEF=0.6666;
function fitRootFont() {
  const w = window.innerWidth;
  if (w > BASE_W) {
    const reduction = ((BASE_W - w) / BASE_W) * 100 * COEF;
    const size = FONT_BASE - (FONT_BASE * reduction) / 100;
    if (size > 16) { document.documentElement.style.fontSize = size + "px"; return; }
  }
  document.documentElement.style.removeProperty("font-size");
}
window.addEventListener("resize", fitRootFont); fitRootFont();

/* ============ Motion: one quiet reveal, manual slider ============ */
const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
const io = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (!e.isIntersecting) return;
    e.target.classList.add("is-visible");
    io.unobserve(e.target);
  });
}, { threshold: .12 });
function watchReveals(scope = document) {
  scope.querySelectorAll(".reveal").forEach(el => io.observe(el));
}

/* ============ Lenis smooth scroll + scroll locks ============ */
window.scrollTo(0, 0);
const lenis = new Lenis({ smoothWheel: true });
function raf(now) { lenis.raf(now); requestAnimationFrame(raf); }
requestAnimationFrame(raf);
function lockScroll(on) {
  if (on) { lenis.stop(); document.documentElement.classList.add("locked"); }
  else { lenis.start(); document.documentElement.classList.remove("locked"); }
}
function scrollToSel(sel) {
  const t = document.querySelector(sel);
  if (t) lenis.scrollTo(t, { offset: -8, duration: reduced ? 0 : 1.2 });
}
document.addEventListener("click", e => {
  const a = e.target.closest('a[href^="#"]');
  if (!a) return;
  const id = a.getAttribute("href");
  if (id.length > 1 && document.querySelector(id)) { e.preventDefault(); closeMenu(); scrollToSel(id); }
});

/* ============ Render helpers ============ */
function firstInitial(name) { return (name.trim()[0] || "?").toUpperCase(); }
function largePhotoOrFallback(person) {
  if (person.photo) {
    const img = document.createElement("img");
    img.src = person.photo; img.alt = person.name; img.loading = "lazy";
    img.onerror = () => {
      const d = document.createElement("span");
      d.className = "photo-fallback"; d.setAttribute("aria-hidden", "true");
      d.textContent = firstInitial(person.name);
      img.replaceWith(d);
    };
    return img;
  }
  const d = document.createElement("span");
  d.className = "photo-fallback"; d.setAttribute("aria-hidden", "true");
  d.textContent = firstInitial(person.name);
  return d;
}
const arrowSVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

/* ============ Render: hero ============ */
document.getElementById("welcomeLine").textContent = DATA.council.welcome;
document.getElementById("heroTitle").textContent = DATA.council.title;
document.getElementById("tagline").textContent = DATA.council.tagline;
if (DATA.council.heroBackground) {
  document.getElementById("heroImg").src = DATA.council.heroBackground;
}
const heroEmail = document.getElementById("heroEmail");
heroEmail.textContent = DATA.council.email; heroEmail.href = "mailto:" + DATA.council.email;
const footerEmail = document.getElementById("footerEmail");
footerEmail.textContent = DATA.council.email; footerEmail.href = "mailto:" + DATA.council.email;
if (DATA.council.address) document.getElementById("footerAddress").textContent = DATA.council.address;
if (DATA.footer && DATA.footer.note) document.getElementById("footerNote").textContent = DATA.footer.note;
/* Editable navigation (falls back to the hardcoded links when absent) */
(function renderNav() {
  const items = (DATA.navigation && DATA.navigation.length ? DATA.navigation : [
    { label: "Committees", href: "#committees" },
    { label: "Leadership", href: "#leadership" },
    { label: "Contact", href: "#contact" }
  ]).slice(0, 6);
  const primary = document.getElementById("primaryNav");
  primary.innerHTML = "";
  items.forEach(n => {
    const a = document.createElement("a"); a.href = n.href; a.textContent = n.label;
    primary.appendChild(a);
  });
  const menu = document.getElementById("menuLinks");
  menu.innerHTML = "";
  items.forEach(n => {
    const a = document.createElement("a"); a.href = n.href; a.className = "big font-display"; a.textContent = n.label;
    menu.appendChild(a);
  });
  const council = document.getElementById("footerCouncil");
  council.innerHTML = "";
  items.forEach(n => {
    const li = document.createElement("li"); const a = document.createElement("a");
    a.href = n.href; a.textContent = n.label; li.appendChild(a); council.appendChild(li);
  });
})();

/* Leadership preview: manual stepper, no autoplay */
const sliderCard = document.getElementById("sliderCard"), sliderDots = document.getElementById("sliderDots");
let slideIdx = 0;
function renderSlide(i) {
  const L = DATA.leaders[i]; if (!L) return;
  slideIdx = (i + DATA.leaders.length) % DATA.leaders.length;
  const person = DATA.leaders[slideIdx];
  sliderCard.innerHTML = "";
  if (person.photo) {
    const img = document.createElement("img");
    img.src = person.photo; img.alt = person.name; img.loading = "lazy";
    img.onerror = () => img.remove();
    sliderCard.appendChild(img);
  } else {
    const d = document.createElement("span");
    d.className = "thumb-fallback"; d.setAttribute("aria-hidden", "true");
    sliderCard.appendChild(d);
  }
  const tx = document.createElement("div");
  const role = document.createElement("div"); role.className = "slider-role"; role.textContent = person.role;
  const nm = document.createElement("div"); nm.className = "slider-name"; nm.textContent = person.name;
  const link = document.createElement("a"); link.className = "slider-link"; link.href = "#leadership"; link.textContent = "View leadership";
  tx.append(role, nm, link);
  sliderCard.appendChild(tx);
  [...sliderDots.children].forEach((d, k) => d.setAttribute("aria-current", k === slideIdx ? "true" : "false"));
}
DATA.leaders.forEach((_, i) => {
  const b = document.createElement("button"); b.type = "button"; b.setAttribute("aria-label", "Show leader " + (i + 1));
  b.setAttribute("aria-current", i === 0 ? "true" : "false");
  b.addEventListener("click", () => renderSlide(i));
  sliderDots.appendChild(b);
});
document.getElementById("slidePrev").addEventListener("click", () => renderSlide(slideIdx - 1));
document.getElementById("slideNext").addEventListener("click", () => renderSlide(slideIdx + 1));
renderSlide(0);
/* Council card: computed count, no decorative dots */
document.getElementById("councilCard").innerHTML =
  `<div class="council-num">${DATA.committees.length}</div><div class="council-label">Committees</div>
   <div class="council-rule" aria-hidden="true"></div>
   <div class="council-cap">Internal documents and requests</div>`;

/* ============ Render: committees grid ============ */
const columns = DATA.committees.length > 10 ? 6 : 5;
const grid = document.getElementById("committeeGrid");
grid.style.setProperty("--cols", columns);
DATA.committees.forEach(c => {
  const a = document.createElement("a");
  a.href = "#committee-" + c.id; a.className = "comm-cell";
  a.setAttribute("aria-label", c.name);
  const logo = document.createElement("span"); logo.className = "comm-logo";
  if (c.logo) {
    const im = document.createElement("img"); im.src = c.logo; im.alt = c.name + " logo"; im.loading = "lazy";
    im.onerror = () => { logo.textContent = c.abbr.slice(0, 2); };
    logo.appendChild(im);
  } else logo.textContent = c.abbr.slice(0, 2);
  const ab = document.createElement("span"); ab.className = "comm-abbr"; ab.textContent = c.abbr;
  const nm = document.createElement("span"); nm.className = "comm-name"; nm.textContent = c.name;
  a.append(logo, ab, nm);
  grid.appendChild(a);
});

/* ============ Render: committee sections (figure + rows) ============ */
const sectionsWrap = document.getElementById("committeeSections");
DATA.committees.forEach((c, si) => {
  const sec = document.createElement("section");
  sec.id = "committee-" + c.id; sec.className = "section committee-detail reveal" + (si % 2 ? " alt flip" : "");
  sec.setAttribute("aria-label", c.name);
  const sorted = [...c.members].sort((a, b) => a.rank - b.rank);
  const formShort = { funds: "Fund requests", assistance: "Assistance requests", tracking: "Document tracking" }[c.form] || "";
  const meta = `${sorted.length + 1} members${formShort ? " · " + formShort : ""}`;
  sec.innerHTML = `
    <p class="eyebrow">${c.abbr}</p>
    <div class="comm-head">
      <span class="comm-logo" data-logo></span>
      <h2>${c.name}</h2>
    </div>
    ${c.blurb ? `<p class="blurb">${c.blurb}</p>` : ""}
    <p class="comm-meta">${meta}</p>
    <div class="comm-grid12">
      <div class="eo-col"><figure class="eo-figure">
        <div class="eo-photo" data-eo-photo></div>
        <figcaption><div class="nm">${c.head.name}</div><div class="ps">${c.head.position}</div>
        <button class="btn btn-outline btn-sm" data-contact data-to="${c.abbr}: ${c.head.name} (${c.head.position})" type="button">Contact ${arrowSVG}</button></figcaption>
      </figure></div>
      <div class="members-col" data-members></div>
    </div>`;
  const logoBox = sec.querySelector("[data-logo]");
  if (c.logo) {
    const im = document.createElement("img"); im.src = c.logo; im.alt = c.name + " logo"; im.loading = "lazy";
    im.onerror = () => { logoBox.textContent = c.abbr.slice(0, 2); };
    logoBox.appendChild(im);
  } else logoBox.textContent = c.abbr.slice(0, 2);
  const eoPhoto = sec.querySelector("[data-eo-photo]");
  eoPhoto.appendChild(largePhotoOrFallback(c.head));
  const memCol = sec.querySelector("[data-members]");
  const rosterLabel = document.createElement("div");
  rosterLabel.className = "roster-label"; rosterLabel.textContent = "Members";
  memCol.appendChild(rosterLabel);
  sorted.forEach(m => {
    const row = document.createElement("div"); row.className = "member-row";
    const left = document.createElement("div");
    const nm = document.createElement("div"); nm.className = "mn"; nm.textContent = m.name;
    const ps = document.createElement("div"); ps.className = "mp"; ps.textContent = m.position;
    left.append(nm, ps);
    row.appendChild(left);
    if (SHOW_MEMBER_EMAILS && m.email) {
      const l = document.createElement("a"); l.className = "member-contact"; l.href = "mailto:" + m.email; l.textContent = m.email; row.appendChild(l);
    } else {
      const b = document.createElement("button"); b.type = "button"; b.className = "member-contact";
      b.setAttribute("data-contact", ""); b.dataset.to = `${c.abbr}: ${m.name} (${m.position})`;
      b.textContent = "Contact"; row.appendChild(b);
    }
    memCol.appendChild(row);
  });
  if (c.form && FORM_DEFS[c.form]) {
    const p = document.createElement("div"); p.className = "request-panel";
    const copy = document.createElement("div");
    const h = document.createElement("h3"); h.textContent = FORM_DEFS[c.form].title;
    const note = document.createElement("p"); note.textContent = FORM_DEFS[c.form].note;
    copy.append(h, note);
    const b = document.createElement("button"); b.type = "button"; b.className = "btn btn-accent";
    b.dataset.openRequest = c.form; b.dataset.committee = c.id;
    b.innerHTML = `Start request ${arrowSVG}`;
    p.append(copy, b); sec.appendChild(p);
  }
  sectionsWrap.appendChild(sec);
});

/* ============ Render: leadership ============ */
const leaderRow = document.getElementById("leaderRow");
DATA.leaders.forEach(L => {
  const card = document.createElement("div");
  card.className = "leader-card" + (L.role === "Adviser" ? " featured" : "");
  const ph = document.createElement("div"); ph.className = "leader-photo";
  ph.appendChild(largePhotoOrFallback(L));
  const cap = document.createElement("div"); cap.className = "leader-cap";
  const nm = document.createElement("div"); nm.className = "nm"; nm.textContent = L.name;
  const rl = document.createElement("div"); rl.className = "rl"; rl.textContent = L.role;
  cap.append(nm, rl);
  card.append(ph, cap);
  leaderRow.appendChild(card);
});

/* ============ Render: footer + menu committees ============ */
const footUl = document.getElementById("footerCommittees"), menuAbbr = document.getElementById("menuAbbr");
DATA.committees.forEach(c => {
  const li = document.createElement("li"); const a = document.createElement("a");
  a.href = "#committee-" + c.id; a.textContent = c.abbr + ": " + c.name; li.appendChild(a); footUl.appendChild(li);
  const m = document.createElement("a"); m.href = "#committee-" + c.id; m.textContent = c.abbr; menuAbbr.appendChild(m);
});

/* ============ Overlays: contact / request / menu ============ */
const contactModal = document.getElementById("contactModal"), requestModal = document.getElementById("requestModal"), menu = document.getElementById("menu");
const burger = document.getElementById("burger");
function openOverlay(el) {
  el.classList.add("open"); el.setAttribute("aria-hidden", "false"); lockScroll(true);
  const f = el.querySelector("input:not([readonly]),textarea,select");
  if (f) setTimeout(() => f.focus(), 120);
}
function closeOverlay(el) {
  el.classList.remove("open"); el.setAttribute("aria-hidden", "true"); lockScroll(false);
  setTimeout(() => { el.querySelectorAll("form").forEach(f => f.reset()); }, 350);
}
function openContact(to) {
  document.getElementById("contactFormWrap").style.display = "";
  document.getElementById("contactSuccess").classList.remove("show");
  document.getElementById("cTo").value = to || "CHS Student Council";
  closeMenu(); openOverlay(contactModal);
}
function openMenu() { menu.classList.add("open"); menu.inert=false; menu.setAttribute("aria-hidden", "false"); burger.setAttribute("aria-expanded", "true"); lockScroll(true); }
function closeMenu() { if (!menu.classList.contains("open")) return; menu.classList.remove("open"); menu.inert=true; menu.setAttribute("aria-hidden", "true"); burger.setAttribute("aria-expanded", "false"); if (!contactModal.classList.contains("open") && !requestModal.classList.contains("open")) lockScroll(false); }
document.addEventListener("click", e => {
  if (e.target.closest("[data-open-contact]")) { openContact(); return; }
  const dc = e.target.closest("[data-contact]");
  if (dc) { openContact(dc.dataset.to || "CHS Student Council"); return; }
  const rq = e.target.closest("[data-open-request]");
  if (rq) { openRequest(rq.dataset.openRequest, rq.dataset.committee); return; }
  if (e.target.closest("[data-close]")) {
    const ov = e.target.closest(".overlay"); if (ov) closeOverlay(ov); return;
  }
  if (e.target.closest("#menuLinks a, #menuAbbr a")) { closeMenu(); return; }
});
burger.addEventListener("click", () => menu.classList.contains("open") ? closeMenu() : openMenu());
document.addEventListener("keydown", e => { if (e.key === "Escape") { [contactModal, requestModal].forEach(o => o.classList.contains("open") && closeOverlay(o)); closeMenu(); } });

/* Request modal body generated from form type */
const FIELD_TPL = {
  text: f => `<div class="field"><label>${f.label}</label><input name="${f.name}" type="text" ${f.placeholder ? `placeholder="${f.placeholder}"` : ""} ${f.required ? "required" : ""} /></div>`,
  email: f => `<div class="field"><label>${f.label}</label><input name="${f.name}" type="email" ${f.required ? "required" : ""} /></div>`,
  number: f => `<div class="field" data-amount><label>${f.label}</label><input name="${f.name}" type="number" min="0" step="0.01" /></div>`,
  textarea: f => `<div class="field"><label>${f.label}</label><textarea name="${f.name}" ${f.required ? "required" : ""}></textarea></div>`,
  select: f => `<div class="field"><label>${f.label}</label><select name="${f.name}" ${f.required ? "required" : ""}>${f.options.map(o => `<option>${o}</option>`).join("")}</select></div>`,
  file: f => `<div class="field"><label>${f.label}</label><input name="${f.name}" type="file" /></div>`
};
function openRequest(type, committeeId) {
  const def = FORM_DEFS[type]; if (!def) return;
  closeMenu();
  document.getElementById("requestFormWrap").style.display = "";
  document.getElementById("requestSuccess").classList.remove("show");
  document.getElementById("requestTitle").textContent = def.title;
  document.getElementById("requestNote").textContent = def.note;
  const form = document.getElementById("requestForm");
  form.dataset.formType = type; form.dataset.endpoint = `/committees/${committeeId}/requests`;
  form.innerHTML = def.fields.map(f => FIELD_TPL[f.type](f)).join("") +
    `<button class="btn btn-accent" type="submit">Submit request ${arrowSVG}</button><p class="form-note">${def.note}</p>`;
  const sel = form.querySelector('select[name="request_type"]'), amt = form.querySelector("[data-amount]");
  if (sel && amt) {
    const toggle = () => { amt.style.display = sel.value === "Fund request" ? "" : "none"; };
    sel.addEventListener("change", toggle); toggle();
  }
  openOverlay(requestModal);
}
/* Stub submits (no network) */
document.getElementById("contactForm").addEventListener("submit", e => {
  e.preventDefault();
  const name = document.getElementById("cName").value.trim();
  const first = (name.split(" ")[0] || "").trim() || "there";
  document.getElementById("contactSuccessMsg").textContent = `Thanks, ${first}. The council will be in touch.`;
  document.getElementById("contactFormWrap").style.display = "none";
  document.getElementById("contactSuccess").classList.add("show");
});
document.getElementById("requestForm").addEventListener("submit", e => {
  e.preventDefault();
  document.getElementById("requestFormWrap").style.display = "none";
  document.getElementById("requestSuccess").classList.add("show");
});

watchReveals(document);

/* ============ Loader: short and quiet ============ */
const LOADER_MIN_MS=700, LOADER_MAX_MS=1500;
lockScroll(true);
const t0 = performance.now();
let loaderDone = false;
function finishLoader() {
  if (loaderDone) return; loaderDone = true;
  const elapsed = performance.now() - t0;
  const wait = Math.max(0, (reduced ? 100 : LOADER_MIN_MS) - elapsed);
  setTimeout(() => {
    document.body.classList.add("ready");
    lockScroll(false);
    const loader = document.getElementById("loader");
    loader.classList.add("done");
    setTimeout(() => loader.remove(), reduced ? 50 : 350);
  }, wait);
}
window.addEventListener("load", finishLoader);
setTimeout(finishLoader, LOADER_MAX_MS);
</script>
</body>
</html>
