<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<script>try{if(localStorage.getItem('sidebar-collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed')}}catch(e){}</script>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>@yield('title', 'Portal') — CHS SC · UIM</title>
<link rel="icon" href="{{ asset('favicon.ico') }}?v=fa5fdb58" sizes="16x16 32x32 48x48" />
<link rel="icon" href="{{ asset('favicon.svg') }}?v=e247216b" type="image/svg+xml" />
<link rel="icon" href="{{ asset('favicon-32.png') }}?v=dca576b7" sizes="32x32" type="image/png" />
<link rel="icon" href="{{ asset('favicon-192.png') }}?v=7cb18e36" sizes="192x192" type="image/png" />
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=c4942cef" sizes="180x180" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
{{-- Async font CSS: a render-blocking third-party stylesheet would hold first
  paint (white screen) whenever fonts.googleapis.com is slow. The system
  stack below paints immediately; Onest swaps in via display=swap. --}}
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
<noscript><link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&display=swap" rel="stylesheet" /></noscript>
<link rel="stylesheet" href="{{ asset('css/ui.css') }}" />
<style>
/* TODO: confirm web-font license */
@font-face{font-family:"Batica";src:url("/assets/fonts/Batica.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
@font-face{font-family:"Mayonnaise";src:url("/assets/fonts/Mayonnaise.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
:root{
 --paper:#F7F3EB;--paper-2:#EFE8D7;--card:#FFFDF7;--surface:#FFFDF7;--surface-raised:#FFFFFF;
--ink:#17211D;--ink-soft:#4C5752;
 --line:#D9D0BC;--line-soft:#E4DCC9;--line-strong:#B9AD95;
--pine:#1E4E3C;--pine-hover:#163A2D;
 --lime-deep:#8FA01B;--danger:#B3261E;--warning:#7A5A00;--warning-bg:#FFF5D6;--success-bg:#E6F0E9;--danger-bg:#FDECEA;
 --radius-sm:8px;--radius-md:12px;--radius-lg:20px;--shadow-sm:0 1px 2px rgba(23,33,29,.06);--shadow-md:0 12px 30px rgba(23,33,29,.10);
 --sidebar-width:15rem;--sidebar-collapsed-width:72px;
--font-display:"Batica","Mayonnaise",Georgia,serif;
--font-body:"Onest",system-ui,-apple-system,"Segoe UI",sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
/* Stable gutter: the vertical scrollbar space is always reserved, so the
   layout viewport width never depends on content height. Without this, a
   page near the 1024px sidebar breakpoint could flip between drawer and
   rail/expanded as fonts/images load (and scrollbars appear/disappear). */
html{scrollbar-gutter:stable}
body{background:var(--paper);color:var(--ink);font-family:var(--font-body);font-size:var(--fs-body);line-height:var(--leading-body);-webkit-font-smoothing:antialiased}
a{color:inherit}
:focus-visible{outline:2px solid var(--pine);outline-offset:2px;border-radius:2px}
/* Themed scrollbar: paper track, pine thumb (matches site palette) */
html{scrollbar-width:thin;scrollbar-color:var(--pine) var(--paper-2)}
::-webkit-scrollbar{width:12px;height:12px}
::-webkit-scrollbar-track{background:var(--paper-2)}
::-webkit-scrollbar-thumb{background:var(--pine);border:2px solid var(--paper-2);border-radius:62.5rem;min-height:2.5rem}
::-webkit-scrollbar-thumb:hover{background:var(--pine-hover)}
::-webkit-scrollbar-thumb:active{background:var(--pine-hover)}
::-webkit-scrollbar-corner{background:var(--paper-2)}
.table-scroll,.uim-modal-panel,.sidebar,.notif-panel{scrollbar-width:thin;scrollbar-color:var(--pine) var(--paper-2)}
.table-scroll::-webkit-scrollbar,.uim-modal-panel::-webkit-scrollbar,.sidebar::-webkit-scrollbar{width:8px;height:8px}
.wrap{max-width:var(--container);margin:0 auto;padding:var(--gutter)}
.wrap-wide{max-width:var(--container-wide)}
h1{font-family:var(--font-display);font-weight:500;font-size:clamp(1.5rem,1.25rem + 2vw,1.9rem);line-height:var(--leading-head);letter-spacing:-.01em}
h2{font-family:var(--font-display);font-weight:500;font-size:clamp(1.25rem,1.1rem + 1.2vw,1.4rem);line-height:1.2;margin:2rem 0 1rem}
.muted{color:var(--ink-soft);font-size:.875rem}
.visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.muted a{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius-md);padding:1.5rem;margin-top:1.25rem;box-shadow:var(--shadow-sm)}
label{display:block;font-size:.82rem;font-weight:600;margin-bottom:.375rem}
input[type=text],input[type=email],input[type=password],input[type=number],input[type=search],input[type=date],select,textarea{background-color:var(--card);border:1px solid var(--line);border-radius:3px;color:var(--ink);padding:.65rem .9rem;font:inherit;font-size:.9rem;width:100%}
input[type=text],input[type=email],input[type=password],input[type=number],input[type=search],input[type=date],select{min-height:2.75rem}
input:hover,select:hover,textarea:hover{border-color:var(--pine)}
input:focus-visible,select:focus-visible,textarea:focus-visible{border-color:var(--pine)}
::placeholder{color:#8A938E;opacity:1}
select:not([multiple]){appearance:none;-webkit-appearance:none;cursor:pointer;padding-right:2.5rem;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231E4E3C' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right .9rem center;background-size:.85rem}
textarea{min-height:5rem;resize:vertical}
input[type=file]{font-size:.85rem;max-width:100%}
.field{margin-bottom:1rem;text-align:left}
.grid2{display:grid;gap:1rem;grid-template-columns:1fr}
@media(min-width:640px){.grid2{grid-template-columns:1fr 1fr}}
.btn{display:inline-flex;align-items:center;gap:.5rem;border-radius:3px;padding:.7rem 1.4rem;min-height:2.75rem;font-size:.875rem;font-weight:500;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .18s,color .18s,border-color .18s}
.btn-primary{background:var(--pine);color:var(--paper)}
.btn-primary:hover{background:var(--pine-hover)}
.btn-outline{border-color:var(--pine);color:var(--pine);background:none}
.btn-outline:hover{background:var(--pine);color:var(--paper)}
.btn-quiet{border-color:var(--ink);color:var(--ink);background:none}
.btn-quiet:hover{background:var(--ink);color:var(--paper)}
.btn-ghost{border-color:transparent;color:var(--ink-soft);background:none}
.btn-ghost:hover{border-color:var(--line);color:var(--ink);background:var(--card)}
.btn-danger{border-color:var(--danger);color:var(--danger);background:none}
.btn-danger:hover{background:var(--danger);color:#fff}
.btn-danger-solid{background:var(--danger);color:#fff;border-color:var(--danger)}
.btn-danger-solid:hover{background:#8F1D17;color:#fff}
.btn[disabled]{opacity:.6;cursor:not-allowed}
.btn:focus-visible,.icon-btn:focus-visible,.side-link:focus-visible,.profile-chip:focus-visible{outline-offset:3px}
.btn.is-loading{position:relative}
body.uim-locked{overflow:hidden}
/* Shared modal system (x-modal / x-confirm-modal, see public/js/uim-confirm.js) */
.uim-modal{position:fixed;inset:0;z-index:120;display:flex;align-items:center;justify-content:center;padding:1rem}
.uim-modal[hidden]{display:none}
.uim-modal-backdrop{position:absolute;inset:0;background:rgba(18,31,26,.6);opacity:0;transition:opacity .18s ease}
.uim-modal-panel{position:relative;background:var(--card);border:1px solid var(--line);border-radius:6px;width:100%;max-width:32rem;max-height:90svh;overflow:auto;padding:1.5rem;opacity:0;transform:translateY(10px);transition:opacity .18s ease,transform .18s ease}
.uim-modal-wide{max-width:44rem}
.uim-modal-narrow{max-width:26rem}
.uim-modal.is-open .uim-modal-backdrop{opacity:1}
.uim-modal.is-open .uim-modal-panel{opacity:1;transform:none}
.uim-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem}
.uim-modal-title{font-family:var(--font-display);font-weight:500;font-size:1.3rem;line-height:1.25;margin:0}
.uim-modal-x{flex:none;width:2.25rem;height:2.25rem;border:1px solid var(--line);border-radius:3px;display:inline-flex;align-items:center;justify-content:center;color:var(--ink-soft)}
.uim-modal-x:hover{border-color:var(--pine);color:var(--pine)}
.uim-modal-body{margin-top:1rem}
.uim-modal-foot{display:flex;justify-content:flex-end;gap:.75rem;margin-top:1.5rem;flex-wrap:wrap}
.uim-modal-foot .btn{margin:0}
.uim-confirm-message{color:var(--ink-soft);font-size:.92rem}
/* Icons, avatars, page headers, toasts, badges (Phase 2 shared UI) */
.icon{width:1.15rem;height:1.15rem;flex:none}
.avatar{border-radius:50%;object-fit:cover;flex:none;border:1px solid var(--line);background:var(--paper-2)}
.avatar-sm{width:2rem;height:2rem;font-size:.7rem}
.avatar-md{width:2.75rem;height:2.75rem;font-size:.95rem}
.avatar-lg{width:5rem;height:5rem;font-size:1.6rem}
.avatar-fallback{display:inline-flex;align-items:center;justify-content:center;font-weight:600}
.page-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0}
.page-head-card{margin-top:0}
.page-title{margin:0}
.page-subtitle{margin-top:.3rem}
.page-head-actions{flex:none}
.crumbs{font-size:.8rem;color:var(--ink-soft);margin-bottom:.35rem;display:flex;gap:.4rem;align-items:center}
.crumbs a{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.crumb-sep{opacity:.6}
.toast{display:flex;gap:12px;align-items:flex-start;border-radius:var(--radius-md);padding:1rem 1.25rem;margin-top:1.25rem;font-size:.9375rem;line-height:1.5}
.toast .icon{margin-top:.15rem}
.toast-ok{background:#E6F0E9;border:1px solid var(--pine);color:var(--pine-hover)}
.toast-err{background:#FDECEA;border:1px solid var(--danger);color:#7A1A14}
.toast-x{margin-left:auto;flex:none;color:inherit;opacity:.7;display:inline-flex;padding:.15rem}
.toast-x:hover{opacity:1}
.toast-x .icon{width:1rem;height:1rem}
.badge{display:inline-block;font-size:.75rem;font-weight:600;border-radius:62.5rem;padding:.2rem .7rem;border:1px solid var(--pine);color:var(--pine);background:var(--card)}
.badge-muted{border-color:var(--line);color:var(--ink-soft)}
.sidebar nav.side-links{display:flex;gap:.25rem;flex-direction:column;align-items:stretch}
.nav-section-label{color:var(--ink-soft);font-size:var(--fs-eyebrow);font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:.8rem .75rem .3rem}
.nav-section-label:first-child{padding-top:.3rem}
.sidebar a.side-link{display:inline-flex;align-items:center;gap:.6rem}
.sidebar-foot{padding:.75rem .5rem 0;border-top:1px solid var(--line);display:flex;gap:.6rem;align-items:center}
.sidebar-bottom{margin-top:auto;display:flex;flex-direction:column;gap:.5rem}
@media(max-width:1023px){.sidebar-foot{display:none}}
/* Account top bar (bell + profile chip) */
.topbar-main{display:flex;align-items:center;justify-content:space-between;gap:.75rem;background:var(--card);border-bottom:1px solid var(--line);padding:.5rem 1rem .5rem .5rem;position:sticky;top:0;z-index:50}
.topbar-left,.topbar-right{display:flex;align-items:center;gap:.75rem;min-width:0}
.topbar-left .icon-btn{width:2rem;height:2rem}
.icon-btn{width:2.4rem;height:2.4rem;border:1px solid var(--line);border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:var(--ink-soft);background:var(--card)}
.icon-btn:hover{border-color:var(--pine);color:var(--pine)}
.profile-chip{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;background:transparent;border:1px solid transparent;border-radius:62.5rem;color:var(--ink);padding:4px 8px 4px 4px;min-height:44px;min-width:44px;cursor:pointer;font:inherit;text-decoration:none}
.profile-chip:hover{background:var(--paper-2);border-color:transparent}
.profile-chip .avatar{width:2rem;height:2rem;font-size:.7rem}
.profile-chip .who{line-height:1.25;text-align:left;min-width:0}
.profile-chip .who strong{display:block;font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:12rem}
.profile-chip .who span{display:block;font-size:.72rem;color:var(--ink-soft);text-transform:capitalize}
@media(max-width:639px){.profile-chip .who{display:none}.profile-chip{padding:4px;gap:0}}
.notif-wrap{position:relative}
.notif-panel{position:absolute;right:0;top:calc(100% + .5rem);width:20rem;max-width:80vw;background:var(--card);border:1px solid var(--line);border-radius:6px;box-shadow:0 12px 32px rgba(23,33,29,.14);padding:1rem;z-index:60}
.notif-panel[hidden]{display:none}
.notif-dot{position:absolute;top:-.3rem;right:-.3rem;min-width:1.2rem;height:1.2rem;border-radius:62.5rem;background:var(--danger);color:#fff;font-size:var(--fs-eyebrow);font-weight:600;display:inline-flex;align-items:center;justify-content:center;padding:0 .25rem}
.notif-list{list-style:none;display:grid;margin-top:.6rem;border-top:1px solid var(--line-soft)}
.notif-list li{border-bottom:1px solid var(--line-soft)}
.notif-list a{display:block;padding:.55rem 0;text-decoration:none;font-size:.85rem}
.notif-list a:hover strong{text-decoration:underline;text-underline-offset:3px}
.notif-list .muted{display:block;font-size:.75rem;margin-top:.1rem}
.notification-read-form{margin-top:.25rem}
.notification-read-form .btn{padding:.15rem 0;min-height:auto;font-size:.72rem;text-decoration:underline}
.profile-menu{display:grid;gap:.25rem;min-width:12rem}
.menu-item{display:flex;align-items:center;gap:.6rem;width:100%;text-align:left;padding:.55rem .6rem;border-radius:3px;font-size:.9rem;text-decoration:none;color:var(--ink);background:none;border:0;cursor:pointer;font-family:inherit}
.menu-item:hover{background:var(--paper-2);color:var(--pine)}
/* Dashboard greeting, stat tiles, notice banner */
.dash-greet{font-family:var(--font-display);font-weight:500;font-size:clamp(1.8rem,4vw,2.6rem);line-height:1.1;letter-spacing:-.01em;margin:0}
.dash-sub{margin-top:.3rem}
.stat-grid{display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,11rem),1fr));margin-top:1.25rem}
.stat-tile{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius-md);padding:1.1rem 1.25rem;text-decoration:none;color:var(--ink);box-shadow:var(--shadow-sm)}
a.stat-tile:hover{border-color:var(--pine)}
.stat-tile strong{display:block;font-family:var(--font-display);font-size:clamp(1.5rem,1.2rem + 2vw,2rem);line-height:1;font-weight:500}
.stat-tile span{font-size:.85rem;color:var(--ink-soft)}
.portal-alert-stack{display:grid;gap:12px;margin-top:1.25rem;margin-bottom:24px}
.portal-alert-stack:empty{display:none}
.portal-alert-stack>.notice-banner,.portal-alert-stack>.notice-warning,.portal-alert-stack>.notice-bar{margin-top:0;margin-bottom:0}
.notice-banner,.notice-warning,.notice-bar{display:flex;gap:12px;align-items:flex-start;padding:16px 20px;border-radius:var(--radius-md)}
.notice-banner{background:#EAF2E9;border:1px solid var(--pine);color:var(--pine-hover);margin-top:1.25rem;margin-bottom:24px}
.notice-banner .icon,.notice-warning .icon,.notice-bar .icon{width:1.25rem;height:1.25rem;flex:none;margin-top:.15rem}
.notice-banner strong,.notice-warning strong{display:block;font-size:1rem;font-weight:600;line-height:1.4;margin:0 0 4px}
.notice-banner p,.notice-warning p{font-size:.9375rem;line-height:1.5;margin:0}
.quick-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem}
.doc-list{list-style:none;display:grid;margin-top:.5rem}
.doc-list li{display:flex;justify-content:space-between;align-items:baseline;gap:1rem;padding:.6rem 0;border-top:1px solid var(--line-soft);font-size:.9rem}
.doc-list .muted{font-size:.8rem;white-space:nowrap}
.roster-list{list-style:none;display:grid;margin-top:.5rem}
.roster-list li{display:flex;gap:.7rem;align-items:center;padding:.55rem 0;border-top:1px solid var(--line-soft)}
.roster-list .who strong{display:block;font-size:.92rem;font-weight:500}
.roster-list .who span{font-size:.8rem;color:var(--ink-soft)}
.sidebar-foot .who{min-width:0}
.sidebar-foot .who strong{display:block;font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sidebar-foot .who span{font-size:.72rem;color:var(--ink-soft);text-transform:capitalize}
.empty{border:1px dashed var(--line);border-radius:var(--radius-md);padding:1.5rem;text-align:center;color:var(--ink-soft);font-size:.9rem;background:var(--surface)}
.section-kicker{color:var(--pine);font-size:.72rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
.card-header{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap}
.card-header h2{margin:0}
.notice-warning{background:var(--warning-bg);border:1px solid #B98A00;border-left-width:4px;color:#573F00;box-shadow:var(--shadow-sm)}
.notice-bar{align-items:center;background:var(--surface);border:1px solid var(--line-strong);color:var(--ink);box-shadow:none}
.notice-bar .icon{margin-top:0}
.notice-bar__text{display:flex;gap:.4rem;align-items:baseline;flex-wrap:wrap;min-width:0;margin:0}
.notice-bar__text strong{display:inline;font-size:1rem;font-weight:600;line-height:1.4;margin:0}
.notice-bar__text span{font-size:.9375rem;line-height:1.5}
.notice-bar__actions{margin-left:auto;display:flex;gap:.5rem;align-items:center;flex:none}
@media(max-width:767px){.notice-banner,.notice-warning,.notice-bar{padding:14px 16px}.notice-bar{flex-wrap:wrap}.notice-bar__actions{width:100%;margin-left:0;justify-content:flex-start;flex-wrap:wrap}}
.form-actions{display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;margin-top:1.25rem}
.toolbar{display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end;margin-top:1rem}
.toolbar .field{margin-bottom:0;min-width:12rem;flex:1 1 16rem}
.toolbar .field-fixed{flex:0 0 auto}
.stack{display:grid;gap:1rem;align-content:start}
.member-context-switcher{display:flex;align-items:center;gap:.75rem;max-width:32rem;margin-bottom:1rem;padding:.75rem 1rem;background:var(--surface);border:1px solid var(--line);border-radius:var(--radius-md)}
.member-context-switcher label{margin:0;white-space:nowrap}
.member-context-switcher select{max-width:24rem}
@media(max-width:639px){.member-context-switcher{align-items:flex-start;flex-direction:column}.member-context-switcher select{max-width:none}}
.stack>.card{margin-top:0}
.page-head-actions{align-self:center}
.filters-label{display:block;font-size:.75rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-soft);margin-bottom:.75rem}
.filter-grid{display:grid;gap:.75rem;grid-template-columns:1fr;align-items:end}
.filter-grid .field{margin-bottom:0;min-width:0}
@media(min-width:768px){.filter-grid{grid-template-columns:1fr 1fr}.filter-grid .span-2{grid-column:span 2}}
@media(min-width:1024px){.filter-grid{grid-template-columns:2fr 1fr 1fr 1fr auto}.filter-grid-3{grid-template-columns:2fr 1fr auto}.filter-grid .span-2{grid-column:auto}}
.filter-actions{display:flex;gap:.5rem}
@media(max-width:767px){.filter-actions .btn{flex:1}}
@media(max-width:767px){
 .profile-hero{grid-template-columns:auto minmax(0,1fr)}
 .profile-hero .actions{grid-column:1/-1;width:100%;margin:0}
 .profile-hero .actions .btn{flex:1;justify-content:center}
 .docs-table{display:block;min-width:0}
 .docs-table thead{display:none}
 .docs-table tbody,.docs-table tr,.docs-table td{display:block}
 .docs-table tr{padding:.85rem 0;border-top:1px solid var(--line)}
 .docs-table tr:first-child{border-top:0}
 .docs-table td{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;padding:.28rem 0;border:0;background:transparent}
 .docs-table td::before{content:attr(data-label);color:var(--ink-soft);font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;flex:none}
 .docs-table td:first-child{display:none}
 .docs-table td:last-child{display:flex;justify-content:flex-start;padding-top:.65rem}
 .docs-table td:last-child::before{display:none}
 .docs-table .row-actions{width:100%;flex-wrap:wrap}
 .docs-table .row-actions .btn,.docs-table .row-actions form{flex:1}
 .docs-table .row-actions form .btn{width:100%}
}
.search-wrap{position:relative}
.search-wrap .icon{position:absolute;left:.8rem;top:50%;transform:translateY(-50%);color:var(--ink-soft);pointer-events:none}
.search-wrap input{padding-left:2.4rem}
.chips{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.9rem}
.chip{display:inline-flex;align-items:center;gap:.5rem;font-size:.8rem;border:1px solid var(--line);background:var(--card);border-radius:62.5rem;padding:.3rem .4rem .3rem .8rem;color:var(--ink-soft)}
.chip a{color:var(--pine);text-decoration:none;display:inline-flex;border-radius:50%;padding:.15rem}
.chip a:hover{color:var(--danger)}
.chip a .icon{width:.9rem;height:.9rem}
.list-count{font-size:.85rem;color:var(--ink-soft);margin:1rem 0 0}
.table-scroll{overflow-x:auto}
.table-scroll table{min-width:56rem}
.docs-table tbody tr{transition:background .12s ease}
.docs-table tbody tr:hover{background:var(--paper-2)}
.doc-title{display:block;font-weight:600;line-height:1.35}
.sort-link{color:inherit;text-decoration:none;display:inline-flex;gap:.3rem;align-items:center}
.sort-link:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.row-actions{display:flex;gap:.4rem;align-items:center}
.btn-small{padding:.45rem .8rem;font-size:.8rem;min-height:2.25rem}
.section-card{background:var(--card);border:1px solid var(--line);border-radius:4px;padding:1.5rem;margin-top:1.25rem}
.section-card h2{margin-top:0}
.section-sub{color:var(--ink-soft);font-size:.875rem;margin-top:.25rem;margin-bottom:1rem}
.actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem}
.profile-hero{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:1.25rem;align-items:center}
.profile-hero .actions{margin:0 0 0 auto}
.document-meta{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.image-editor{display:grid;gap:.65rem;justify-items:start}
.alert{border-radius:var(--radius-md);padding:1rem 1.25rem;margin-top:1.25rem;font-size:.9375rem;line-height:1.5}
.alert-notice{display:flex;gap:12px;align-items:flex-start;background:var(--success-bg);border:1px solid var(--pine);color:var(--pine-hover)}
.alert-notice .icon{flex:none;margin-top:.15rem}
.alert-notice strong{display:block;font-size:1rem;font-weight:600;line-height:1.4;margin:0 0 4px}
.alert-notice p{font-size:.9375rem;line-height:1.5;margin:0}
@media(max-width:767px){.alert,.toast{padding:14px 16px}}
@media(max-width:479px){
 .profile-hero{grid-template-columns:1fr;align-items:start}
 .profile-hero .actions{grid-column:auto;width:100%;margin-top:.25rem}
 .profile-hero .actions .btn{width:100%}
}
.alert-ok{background:#E6F0E9;border:1px solid var(--pine);color:var(--pine-hover)}
.alert-err{background:#FDECEA;border:1px solid var(--danger);color:#7A1A14}
ul.errors{list-style:none;display:grid;gap:.25rem}
table{width:100%;border-collapse:collapse;font-size:.9rem;margin-top:1rem}
th{font-size:.75rem;color:var(--ink-soft);font-weight:600;text-align:left;padding:.6rem .75rem;border-bottom:1px solid var(--ink)}
td{padding:.7rem .75rem;border-top:1px solid var(--line);vertical-align:top;background:var(--card)}
tr:first-child td{border-top:0}
.pill{display:inline-block;font-size:.75rem;border-radius:62.5rem;padding:.2rem .7rem;border:1px solid var(--line);color:var(--ink-soft);background:var(--card)}
.pill-published{border-color:var(--pine);color:var(--pine)}
.pill-changed{border-color:var(--lime-deep);color:var(--lime-deep)}
.thumb{width:5rem;height:5rem;object-fit:cover;border-radius:3px;border:1px solid var(--line);background:var(--paper-2)}
.thumb-wide{width:10rem;height:5.5rem}
.inline-form{display:inline}
.topbar{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}
.topbar nav{display:flex;gap:1rem;font-size:.875rem;align-items:center}
.topbar nav a{opacity:.8;text-decoration:none}
.topbar nav a:hover,.topbar nav a.active{opacity:1;color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.layout{display:flex;min-height:100svh;flex-direction:column}
/* Sidebar shell: mobile-first drawer default. The min-width:1024px block
   below is the ONLY width breakpoint for the sidebar (the same token JS
   reads via matchMedia): narrower viewports get the off-canvas drawer,
   wider ones the static rail/expanded sidebar. */
.sidebar{position:fixed;top:0;left:0;bottom:0;z-index:120;width:17rem;max-width:85vw;display:flex;flex-direction:column;align-items:stretch;flex-wrap:nowrap;gap:.25rem;overflow-y:auto;overflow-x:hidden;background:var(--paper-2);border-right:1px solid var(--line);padding:1.5rem 1rem;transform:translateX(-105%);transition:transform .2s ease}
html.sidebar-open .sidebar{transform:none}
.sidebar-backdrop{position:fixed;inset:0;z-index:110;background:rgba(18,31,26,.55)}
.sidebar-backdrop[hidden]{display:none}
.sidebar .brand{font-weight:600;margin-bottom:.5rem;padding:0 .5rem;display:flex;align-items:center;gap:.6rem}
.sidebar .brand .ui-img{flex:0 0 auto}
.sidebar a{padding:.55rem .75rem;border-radius:3px;text-decoration:none;font-size:.9rem;color:var(--ink-soft)}
.sidebar a:hover{color:var(--pine)}
.sidebar a.active{background:var(--pine);color:var(--paper)}
.nav-badge{margin-left:auto;font-size:.7rem;font-weight:600;line-height:1;background:var(--danger);color:#fff;border-radius:62.5rem;padding:.25rem .5rem}
.sidebar a.active .nav-badge{background:#fff;color:var(--pine)}
.sidebar-bottom .side-link{width:100%;justify-content:center}
.main{flex:1;min-width:0;overflow-x:clip}
/* Collapsible sidebar: icon-only rail on desktop, drawer on mobile (see public/js/sidebar.js) */
.rail-tip{position:fixed;z-index:200;background:var(--ink);color:var(--paper);font-size:.75rem;font-weight:500;line-height:1.4;padding:.35rem .6rem;border-radius:6px;white-space:nowrap;pointer-events:none;box-shadow:var(--shadow-md)}
.rail-tip[hidden]{display:none}
@media(min-width:1024px){
.layout{flex-direction:row}
.sidebar{position:static;transform:none;width:var(--sidebar-width);flex:none;transition:width .2s ease}
.sidebar .brand{margin-bottom:1.25rem}
html.sidebar-collapsed .sidebar{width:var(--sidebar-collapsed-width);padding:1.25rem 0;gap:.375rem;overflow-x:hidden;overflow-y:auto;align-items:center}
html.sidebar-collapsed .sidebar .side-label{display:none}
html.sidebar-collapsed .sidebar .brand-full{display:none}
html.sidebar-collapsed .sidebar .brand{display:flex;align-items:center;justify-content:center;min-height:2.5rem;padding:0;margin-bottom:.75rem}
html.sidebar-collapsed .sidebar nav.side-links{align-items:center;gap:.375rem}
html.sidebar-collapsed .sidebar .nav-section-label{font-size:0;line-height:0;height:0;padding:0;margin:.5rem .75rem 0;border-top:1px solid var(--line);overflow:hidden}
html.sidebar-collapsed .sidebar nav.side-links>.nav-section-label:first-child{display:none}
html.sidebar-collapsed .sidebar .side-link{position:relative;width:48px;height:44px;min-height:44px;padding:0;margin:0 auto;justify-content:center;align-items:center;border-radius:var(--radius-md)}
html.sidebar-collapsed .sidebar .nav-badge{position:absolute;top:2px;right:2px;margin:0;font-size:.6rem;padding:.15rem .35rem}
html.sidebar-collapsed .sidebar .sidebar-bottom{align-items:center;width:100%}
html.sidebar-collapsed .sidebar .sidebar-bottom form{display:flex;justify-content:center}
html.sidebar-collapsed .sidebar-bottom .side-link{width:48px;margin:0 auto}
html.sidebar-collapsed .sidebar-foot{display:none}
}
.topbar-left .icon-btn{border-color:transparent}
.sidebar-bottom form .btn{border-color:transparent}
.sidebar-bottom form .btn:hover{border-color:transparent}
body.drawer-locked{overflow:hidden}
.member-row-form{display:grid;gap:.75rem;grid-template-columns:1fr;border-top:1px solid var(--line);padding:1rem 0}
@media(min-width:768px){.member-row-form{grid-template-columns:2fr 2fr 1fr auto;align-items:end}}
img{max-width:100%}
/* Centered auth screen: one card holds all login content */
.auth-wrap{min-height:100svh;display:flex;flex-direction:column}
.auth-back{align-self:flex-start;margin:1rem 0 0 1rem;font-size:.875rem;color:var(--ink-soft);text-decoration:none}
.auth-back:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.auth-page{flex:1;display:flex;align-items:center;justify-content:center;padding:1rem}
.auth-card{width:min(100%,27.5rem);background:var(--card);border:1px solid var(--line);border-radius:var(--radius-lg);padding:1.75rem 1.5rem;text-align:center}
@media(min-width:640px){.auth-card{padding:2.25rem 2rem}}
.auth-brand{display:flex;flex-direction:column;align-items:center;gap:.6rem;font-weight:600;text-align:center}
.auth-brand .ui-img{width:112px;height:112px}
.auth-brand .ui-img-el{width:112px;height:112px;object-fit:contain}
.auth-brand-text{line-height:1.3}
@media(max-width:639px){.auth-brand .ui-img{width:96px;height:96px}.auth-brand .ui-img-el{width:96px;height:96px}}
.auth-brand-link{display:inline-block;text-decoration:none;color:inherit;border-radius:var(--radius-md)}
.auth-card h1{margin-top:1rem}
.auth-card .muted{margin-top:.35rem}
.auth-card form{margin-top:1.25rem;text-align:left}
.auth-card input{border-radius:var(--radius-md)}
.auth-card .btn{border-radius:var(--radius-md)}
.auth-card input:focus-visible{border-radius:var(--radius-md)}
.auth-card .btn:focus-visible,.auth-brand-link:focus-visible{border-radius:var(--radius-md)}
.auth-stack{display:grid;gap:.75rem;margin-top:1.25rem}
.auth-stack .btn{width:100%;justify-content:center;box-sizing:border-box;min-height:3rem}
.auth-divider{display:flex;align-items:center;gap:.75rem;color:var(--ink-soft);font-size:.8rem;margin:1rem 0 0}
.auth-divider::before,.auth-divider::after{content:"";height:1px;background:var(--line);flex:1}
@media(prefers-reduced-motion:reduce){
*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
.uim-modal-backdrop,.uim-modal-panel{transition:none!important}
.uim-modal-panel{transform:none!important}
.sidebar{transition:none!important}
}
</style>
</head>
<body>
@yield('body')
{{-- Mounted once here so admin, member, and auth views share one dialog. --}}
<x-confirm-modal />
<script src="{{ asset('js/uim-confirm.js') }}" defer></script>
<script src="{{ asset('js/sidebar.js') }}" defer></script>
<script type="module" src="{{ asset('js/ui.js') }}"></script>
</body>
</html>
