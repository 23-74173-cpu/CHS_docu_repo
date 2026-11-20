<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-uim-shell="{{ request()->routeIs('member.documents*', 'member.folders*', 'admin.documents*', 'admin.folders*') ? 'workspace' : 'portal' }}">
<head>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">try{if(localStorage.getItem('sidebar-collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed')}}catch(e){}</script>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">try{var u=new URL(window.location.href),v=u.searchParams.get('view');if(v!=='grid'&&v!=='list')v=localStorage.getItem('documents-view');document.documentElement.dataset.documentsView=v==='list'?'list':'grid'}catch(e){document.documentElement.dataset.documentsView='grid'}</script>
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
{{-- Async font CSS: the system stack paints immediately; Poppins and Onest swap in via display=swap. --}}
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" data-font-stylesheet />
<noscript><link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" /></noscript>
<link rel="stylesheet" href="{{ asset('css/ui.css') }}" />
<link rel="stylesheet" href="{{ asset('css/convenience.css') }}?v={{ filemtime(public_path('css/convenience.css')) }}">
<style>
:root{
 --paper:#F7F3EB;--paper-2:#EFE8D7;--card:#FFFDF7;--surface:#FFFDF7;--surface-raised:#FFFFFF;--card-solid:#fff;
--ink:#17211D;--ink-soft:#4C5752;
  --line:#7E8984;--line-soft:#7E8984;--line-strong:#66716C;
 --pine:#1E4E3C;--pine-hover:#163A2D;
  --lime-deep:#8FA01B;--danger:#B3261E;--warning:#7A5A00;--warning-bg:#FFF5D6;--success-bg:#E6F0E9;--danger-bg:#FDECEA;
  --status-pending-bg:#FEF3C7;--status-pending-text:#92400E;
  --status-info-bg:#E0F2FE;--status-info-text:#075985;
  --status-success-bg:#DCFCE7;--status-success-text:#166534;
  --status-danger-bg:#FEE2E2;--status-danger-text:#991B1B;
  --status-neutral-bg:#F1F5F9;--status-neutral-text:#475569;
  --fs-page-title:1.75rem;--leading-page-title:2.25rem;
  --fs-section-title:1.125rem;--leading-section-title:1.75rem;
 --radius-sm:8px;--radius-md:12px;--radius-lg:20px;--shadow-sm:0 1px 2px rgba(23,33,29,.06);--shadow-md:0 12px 30px rgba(23,33,29,.10);
  --sidebar-width:14.5rem;--sidebar-collapsed-width:4.25rem;--topbar-height:3.75rem;--ease-rail:cubic-bezier(.32,.72,0,1);--rail-duration:.34s;
  --font-display:"Poppins",system-ui,-apple-system,"Segoe UI",sans-serif;
--font-body:"Onest",system-ui,-apple-system,"Segoe UI",sans-serif;
  /* Shared component tokens: single source for card geometry, spacing, and form sizing. */
  --card-radius:12px;--card-border-color:var(--line);--card-bg:var(--surface);
  --card-padding:1.5rem;--card-padding-mobile:1rem;
  --card-gap:1.25rem;--card-gap-mobile:1rem;
  --grid-gap:.75rem;--grid-gap-mobile:.75rem;
  --form-gap:.75rem;
  --page-gutter:clamp(1rem,.55rem + 2.2vw,2rem);
  --btn-min-height:2.75rem;
  --input-min-height:2.75rem;
  --table-cell-x:.75rem;--table-cell-y:.7rem;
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
/* Scrollbars stay invisible until the pointer is over the scroll area, then
   fade in with a muted pine thumb. Keeps modals, drawers, and long lists calm
   without removing the affordance for mouse users. */
html,body{scrollbar-width:thin;scrollbar-color:transparent transparent}
*{scrollbar-width:thin;scrollbar-color:transparent transparent}
html.is-scrolling,body.is-scrolling,.is-scrolling{scrollbar-color:rgba(30,78,60,.46) transparent}
::-webkit-scrollbar{width:9px;height:9px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:transparent;border:2px solid transparent;background-clip:padding-box;border-radius:62.5rem;min-height:2.5rem}
.is-scrolling::-webkit-scrollbar-thumb{background:rgba(30,78,60,.42);background-clip:padding-box}
::-webkit-scrollbar-thumb:hover{background:var(--pine);background-clip:padding-box}
::-webkit-scrollbar-thumb:active{background:var(--pine-hover);background-clip:padding-box}
::-webkit-scrollbar-corner{background:transparent}
.wrap{max-width:var(--container-wide);margin:0 auto;padding:1.5rem var(--page-gutter) 3rem;width:100%}
.wrap-wide{max-width:var(--container-wide)}
h1{font-family:var(--font-display);font-weight:600;font-size:var(--fs-page-title);line-height:var(--leading-page-title);letter-spacing:-.01em}
h2{font-family:var(--font-display);font-weight:600;font-size:var(--fs-section-title);line-height:var(--leading-section-title);margin:2rem 0 1rem}
.muted{color:var(--ink-soft);font-size:.875rem}
.muted-zero{color:var(--ink-soft);font-weight:400}
.visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.skip-link{position:fixed;top:-64px;left:1rem;z-index:10000;display:inline-flex;align-items:center;min-height:44px;padding:.6rem 1rem;border-radius:8px;background:var(--ink);color:var(--paper);font-weight:600;text-decoration:none}
.skip-link:focus{top:.75rem;color:var(--paper)}
#main[tabindex="-1"]:focus{outline:none}
.muted a{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.card{background:var(--card-bg);border:1px solid var(--card-border-color);border-radius:var(--card-radius);padding:var(--card-padding);margin-top:0;box-shadow:var(--shadow-sm);min-width:0}
/* Solid-white card variant: same shape as .card, no cream texture. Opt-in per page. */
.card-solid{background:var(--card-solid);border:1px solid var(--line);border-radius:var(--card-radius);padding:var(--card-padding);margin-top:0;box-shadow:var(--shadow-sm);min-width:0}
/* Logged-in portal: neutral white surfaces instead of tan. body:has(.layout)
   matches admin/member shells only — the public site and login have no
   .layout and keep the warm palette. --card-bg is re-pinned explicitly: it
   is declared on :root as var(--surface), which resolves against the :root
   value and does NOT follow the body-level --surface override. Semantic
   tints (warning/danger/success) and pine accents are unchanged. */
body:has(.layout){--paper:#fff;--paper-2:#F1F2F1;--card:#fff;--surface:#fff;--card-bg:#fff}
html[data-uim-shell=portal] body:has(.layout){--paper:#f5f7f5;--paper-2:#edf3ef;--card:#fff;--surface:#fff;--card-bg:#fff;--line:var(--uim-v26-border);--line-soft:var(--uim-v26-divider);--line-strong:#a9bdb2;--card-border-color:var(--uim-v26-border);--pine:#205944;--pine-hover:#174331;--ink:#172822;--ink-soft:#52675c;--topbar-height:4.25rem}
body:has(.layout) .topbar-main{background:rgba(255,255,255,.96)}
/* Portal loading fills stay neutral; borders and loading backgrounds use
   separate tokens so the portal never picks up the public site's warm paper. */
body:has(.layout) .ui-skel,body:has(.layout) .ui-upload-track{background:var(--paper-2)}
/* Sidebar uses the neutral rail (no tan re-pin): separation comes from its
   border-right, the pine active/hover tints, and the white content area. */
@media(max-width:767px){.card{padding:var(--card-padding-mobile)}.card-solid{padding:var(--card-padding-mobile)}}
label{display:block;font-size:.82rem;font-weight:600;margin-bottom:.375rem}
input[type=text],input[type=email],input[type=password],input[type=number],input[type=search],input[type=date],input[type=url],select,textarea{background-color:#fff;border:1px solid var(--line);border-radius:3px;color:var(--ink);padding:.65rem .9rem;font:inherit;font-size:.9rem;width:100%}
input[type=text],input[type=email],input[type=password],input[type=number],input[type=search],input[type=date],input[type=url],select{min-height:var(--input-min-height)}
input:disabled,select:disabled,textarea:disabled{background:var(--paper-2);border-color:var(--line-strong);color:var(--ink-soft);opacity:1;cursor:not-allowed}
input:hover,select:hover,textarea:hover{border-color:var(--pine)}
input:focus-visible,select:focus-visible,textarea:focus-visible{border-color:var(--pine)}
::placeholder{color:var(--ink-soft);opacity:1}
select:not([multiple]){appearance:none;-webkit-appearance:none;cursor:pointer;padding-right:2.5rem;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231E4E3C' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right .9rem center;background-size:.85rem}
textarea{min-height:5rem;resize:vertical}
input[type=file]{font-size:.85rem;max-width:100%}
.field{margin-bottom:1rem;text-align:left}
.grid2{display:grid;gap:1rem;grid-template-columns:1fr}
@media(min-width:640px){.grid2{grid-template-columns:1fr 1fr}}
.btn{display:inline-flex;align-items:center;gap:.5rem;border-radius:3px;padding:.7rem 1.4rem;min-height:var(--btn-min-height);font-size:.875rem;font-weight:500;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .18s ease,color .18s ease,border-color .18s ease,box-shadow .18s ease,transform .12s ease;white-space:nowrap;-webkit-tap-highlight-color:transparent}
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
.btn-danger-text{border-color:transparent;color:var(--status-danger-text);background:transparent}
.btn-danger-text:hover{border-color:transparent;color:var(--status-danger-text);background:var(--status-danger-bg)}
.btn-danger-solid{background:var(--danger);color:#fff;border-color:var(--danger)}
.btn-danger-solid:hover{background:#8F1D17;color:#fff}
.btn[disabled]{opacity:1;border-color:var(--line-strong);background:var(--paper-2);color:var(--ink-soft);cursor:not-allowed}
.btn:not(:disabled):active,.icon-btn:active,.profile-chip:active,.menu-item:active,.filter-eye:active,.notify-close:active,.notify-action:active{transform:scale(.98)}
.btn:not(:disabled):active{box-shadow:inset 0 1px 2px rgba(23,33,29,.14)}
.icon-btn,.profile-chip,.menu-item,.filter-eye,.notify-close,.notify-action{transition:background-color .16s ease,border-color .16s ease,color .16s ease,transform .12s ease;-webkit-tap-highlight-color:transparent}
.btn:focus-visible,.icon-btn:focus-visible,.side-link:focus-visible,.profile-chip:focus-visible{outline-offset:3px}
.btn.is-loading{position:relative}
body.uim-locked{overflow:hidden}
html.uim-modal-open{scrollbar-gutter:stable}
/* Icons, avatars, page headers, toasts, badges (Phase 2 shared UI) */
.icon{width:1.15rem;height:1.15rem;flex:none}
.avatar{border-radius:50%;object-fit:cover;flex:none;border:1px solid var(--line);background:var(--paper-2)}
.avatar-sm{width:2rem;height:2rem;font-size:.7rem}
.avatar-md{width:2.75rem;height:2.75rem;font-size:.95rem}
.avatar-lg{width:5rem;height:5rem;font-size:1.6rem}
.avatar-fallback{display:inline-flex;align-items:center;justify-content:center;font-weight:600}
/* Single-circle photo avatar (x-avatar): initials render behind the photo,
   so both states share one circular element — no square box behind it. */
.avatar-photo{position:relative;display:inline-flex;overflow:hidden}
.avatar-photo .avatar-initials{position:absolute;inset:0;display:flex;align-items:center;justify-content:center}
.avatar-photo-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;border-radius:50%;opacity:0;transition:opacity .3s ease}
.avatar-photo-img.is-loaded{opacity:1}
@media(prefers-reduced-motion:reduce){.avatar-photo-img{transition:none}}
.page-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0;position:relative}
.page-title-row{display:flex;align-items:center;gap:.55rem;min-width:0}
.page-title-row .page-title{margin:0}
.ui-info-popover{position:relative;flex:0 0 auto;margin-left:auto}
.ui-info-button{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;padding:0;border:0;border-radius:50%;background:transparent;color:var(--ink-soft);cursor:pointer}
.ui-info-button:hover{background:var(--paper-2);color:var(--pine)}
.ui-info-button .icon{width:1.1rem;height:1.1rem}
.ui-info-panel{position:fixed;z-index:1250;width:min(28rem,calc(100vw - 1rem));max-height:min(20rem,calc(100dvh - 1rem));overflow:auto;padding:.85rem 1rem;background:var(--surface-raised);border:1px solid var(--line);border-radius:8px;box-shadow:var(--shadow-md);font-size:.84rem;line-height:1.55}
.ui-info-panel p{margin:0}
.ui-info-extra{margin-top:.65rem}
.ui-info-panel[hidden]{display:none}
.page-head-card{margin-top:0}
.page-head-plain,.page-head-card>.page-head{margin:0;padding:0 0 1rem;border-bottom:1px solid var(--line-strong)}
.page-title{margin:0}
.page-head-actions{flex:none}
.crumbs{font-size:.8rem;color:var(--ink-soft);margin-bottom:.35rem;display:flex;gap:.4rem;align-items:center}
.crumbs a{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.crumb-sep{opacity:.6}
.toast{display:flex;gap:12px;align-items:flex-start;border-radius:var(--radius-md);padding:1rem 1.25rem;margin-top:1.25rem;font-size:.9375rem;line-height:1.5}
.toast .icon{margin-top:.15rem}
.toast-ok{background:#E6F0E9;border:1px solid var(--pine);color:var(--pine-hover)}
.toast-err{background:#FDECEA;border:1px solid var(--danger);color:#7A1A14}
.toast-warning{background:var(--warning-bg,#fff8df);border:1px solid currentColor;color:#705000}
.toast>div,.toast>span{min-width:0;overflow-wrap:break-word}
.toast .errors a{display:block;min-height:44px;padding:.5rem 0;text-decoration:underline;text-underline-offset:.2em}
.toast-x{min-width:44px;min-height:44px;align-items:center;justify-content:center}
.field-error{color:var(--danger);font-size:.875rem;overflow-wrap:break-word}
.uim-confirm-message{white-space:pre-line;overflow-wrap:break-word}
input[aria-invalid="true"],select[aria-invalid="true"],textarea[aria-invalid="true"]{border-color:var(--danger)}
.toast-x{margin-left:auto;flex:none;color:inherit;opacity:.7;display:inline-flex;padding:.15rem}
.toast-x:hover{opacity:1}
.toast-x .icon{width:1rem;height:1rem}
/* Shared notification toasts: fixed top-right stack above modals and sticky
   footers. Container is pointer-events:none; each toast is interactive.
   Cream/white surface, 12px radius, 1px border, soft shadow, 4px accent bar. */
.notify-root{position:fixed;top:16px;right:16px;z-index:9999;display:flex;flex-direction:column;gap:12px;width:360px;max-width:calc(100vw - 32px);pointer-events:none;margin:0;padding:0}
.notify-toast{pointer-events:auto;position:relative;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.7rem;align-items:start;background:var(--surface-raised,#fff);border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow-md);padding:.8rem .9rem .9rem 1rem;min-width:0;overflow:hidden}
.notify-toast::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--pine)}
.notify-toast[data-variant=error]::before{background:var(--danger)}
.notify-toast[data-variant=warning]::before{background:#B98A00}
.notify-toast[data-variant=info]::before{background:var(--ink-soft)}
.notify-toast[data-variant=loading]::before{background:var(--pine)}
.notify-badge{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;flex:none;border-radius:50%;background:rgba(30,78,60,.1);color:var(--pine)}
.notify-toast[data-variant=error] .notify-badge{background:var(--danger-bg);color:var(--danger)}
.notify-toast[data-variant=warning] .notify-badge{background:var(--warning-bg);color:#7A5A00}
.notify-toast[data-variant=info] .notify-badge{background:var(--paper-2);color:var(--ink-soft)}
.notify-toast[data-variant=loading] .notify-badge{background:var(--paper-2);color:var(--pine)}
.notify-badge .icon{width:20px;height:20px}
.notify-body{min-width:0;display:grid;gap:.15rem;align-content:start}
.notify-title{font-size:14px;font-weight:600;line-height:1.35;color:var(--ink);margin:0;overflow-wrap:break-word}
.notify-message{font-size:13px;line-height:1.45;color:var(--ink-soft);margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:break-word}
.notify-action{font-size:13px;font-weight:600;color:var(--pine);background:none;border:0;padding:0;cursor:pointer;text-align:left;text-decoration:underline;text-underline-offset:3px;font-family:inherit}
.notify-close{flex:none;display:inline-flex;align-items:center;justify-content:center;width:1.75rem;height:1.75rem;border:0;border-radius:4px;background:transparent;color:var(--ink-soft);cursor:pointer}
.notify-close:hover{color:var(--ink);background:var(--paper-2)}
.notify-close .icon{width:1rem;height:1rem}
.notify-progress{position:absolute;left:0;bottom:0;height:2px;width:100%;transform-origin:left;background:currentColor;opacity:.35}
.notify-toast[data-variant=success]{color:var(--pine)}
.notify-toast[data-variant=error]{color:var(--danger)}
.notify-toast[data-variant=warning]{color:#B98A00}
.notify-toast[data-variant=info]{color:var(--ink-soft)}
.notify-toast[data-variant=loading]{color:var(--pine)}
.notify-toast[data-entering]{animation:notify-in .22s ease}
.notify-toast[data-leaving]{animation:notify-out .18s ease forwards}
@keyframes notify-in{from{transform:translateX(100%);opacity:0}to{transform:none;opacity:1}}
@keyframes notify-out{to{transform:translateX(30%);opacity:0}}
.notify-spinner{width:20px;height:20px;border-radius:50%;border:2px solid currentColor;border-top-color:transparent;animation:notify-spin .8s linear infinite}
@keyframes notify-spin{to{transform:rotate(360deg)}}
@media(max-width:639px){.notify-root{left:12px;right:12px;width:auto;max-width:none}}
/* Floating quick-action button (speed dial). Fixed bottom-right, above the
   sticky save bar when it is stuck (JS lifts via --qa-lift), below modals
   and toasts. Pages declare .qa-item actions via @@push('quick-actions'). */
.qa-root{position:fixed;right:16px;right:calc(16px + env(safe-area-inset-right));bottom:16px;bottom:calc(16px + env(safe-area-inset-bottom) + var(--qa-lift,0px));z-index:90;display:flex;flex-direction:column;align-items:flex-end;gap:.6rem;transition:opacity .3s ease}
.qa-root[hidden]{display:none}
.qa-root.qa-idle{opacity:.45}
.qa-root.qa-scrolling{opacity:.6}
html.qa-on .wrap{padding-bottom:calc(3rem + 4.5rem)}
html.qa-on .admin-wrap{padding-bottom:calc(2rem + 4.5rem)}
.qa-main{width:56px;height:56px;flex:none;border:0;border-radius:50%;background:var(--pine);color:#fff;box-shadow:var(--shadow-md);cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
 .qa-main:hover{background:var(--pine-hover)}
 .qa-main:focus-visible,.qa-item:focus-visible{outline:3px solid var(--pine);outline-offset:3px}
.qa-main .icon{width:1.5rem;height:1.5rem;transition:transform .18s ease}
.qa-root.is-open .qa-main .icon{transform:rotate(45deg)}
@media(max-width:767px){.qa-main{width:48px;height:48px}}
.qa-dial{display:flex;flex-direction:column;align-items:flex-end;gap:.5rem}
.qa-item{display:inline-flex;align-items:center;gap:.5rem;min-height:44px;background:var(--surface-raised);border:1px solid var(--line);border-radius:999px;padding:.45rem .95rem .45rem .5rem;font-family:inherit;font-size:.8rem;font-weight:600;color:var(--ink);cursor:pointer;text-decoration:none;white-space:nowrap;box-shadow:var(--shadow-sm);opacity:0;transform:translateY(8px);transition:opacity .18s ease,transform .18s ease,border-color .15s ease}
.qa-root.is-open .qa-item{opacity:1;transform:none}
.qa-root.is-open .qa-item:nth-child(2){transition-delay:.045s}
.qa-root.is-open .qa-item:nth-child(3){transition-delay:.09s}
.qa-root.is-open .qa-item:nth-child(4){transition-delay:.135s}
.qa-root.is-open .qa-item:nth-child(5){transition-delay:.18s}
.qa-item[hidden]{display:none}
.qa-item:hover{border-color:var(--pine)}
.qa-item .qa-ic{display:inline-flex;align-items:center;justify-content:center;flex:none;color:var(--pine)}
.qa-item .icon{width:1.15rem;height:1.15rem}
.qa-item .qa-label{white-space:nowrap}
@media(prefers-reduced-motion:reduce){
 .qa-root{transition:opacity .15s ease}
 .qa-main .icon{transition:none}
 .qa-root.is-open .qa-main .icon{transform:none}
 .qa-root.is-open .qa-item{transition:opacity .15s ease}
 .qa-root.is-open .qa-item:nth-child(n){transition-delay:0s}
}
@media(prefers-reduced-motion:reduce){
 .notify-toast[data-entering]{animation:notify-fade .15s ease}
 .notify-toast[data-leaving]{animation:notify-fade .15s ease forwards}
 .notify-spinner{animation-duration:1.6s}
}
@keyframes notify-fade{from{opacity:0}to{opacity:1}}
.badge{display:inline-block;font-size:.75rem;font-weight:600;border-radius:62.5rem;padding:.2rem .7rem;border:1px solid var(--pine);color:var(--pine);background:var(--card)}
.badge-muted{border-color:var(--line);color:var(--ink-soft)}
.sidebar nav.side-links{display:flex;gap:.15rem;flex:1 1 auto;min-height:0;flex-direction:column;align-items:stretch;overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;padding:.25rem .65rem .75rem;transition:padding var(--rail-duration) var(--ease-rail),gap var(--rail-duration) var(--ease-rail)}
.nav-section-label{color:#656f6a;font-size:.65rem;font-weight:700;letter-spacing:.11em;line-height:1;text-transform:uppercase;padding:.55rem .7rem .35rem}
.nav-section-label:first-child{padding-top:.45rem}
.sidebar .side-link{position:relative;display:flex;align-items:center;gap:.7rem;min-height:44px;padding:.45rem .7rem;border-radius:5px;color:#46534D;font-size:.84rem;font-weight:500;line-height:1.25;text-decoration:none;transition:width var(--rail-duration) var(--ease-rail),min-height var(--rail-duration) var(--ease-rail),padding var(--rail-duration) var(--ease-rail)}
.sidebar .side-link .icon{width:1.05rem;height:1.05rem;color:#65716B;transition:color .15s ease}
.sidebar .side-link:hover{background:rgba(30,78,60,.06);color:var(--pine)}
.sidebar .side-link:hover .icon{color:var(--pine)}
.sidebar .side-link.active{background:rgba(30,78,60,.09);color:var(--pine);font-weight:600}
.sidebar .side-link.active::before{content:"";position:absolute;left:0;top:.55rem;bottom:.55rem;width:2px;border-radius:2px;background:var(--pine)}
.sidebar .side-link.active .icon{color:var(--pine)}
.sidebar .side-label{display:block;white-space:nowrap;opacity:1;transform:translateX(0);transition:opacity .16s ease .1s,transform .18s cubic-bezier(.2,.8,.2,1) .1s,visibility 0s linear .1s}
.sidebar .brand-copy{opacity:1;transform:translateX(0);transition:opacity .16s ease .1s,transform .18s cubic-bezier(.2,.8,.2,1) .1s,visibility 0s linear .1s}
.sidebar .nav-section-label{opacity:1;transition:opacity .14s ease .1s,font-size .3s ease,padding var(--rail-duration) var(--ease-rail),margin var(--rail-duration) var(--ease-rail)}
.sidebar-foot{padding:.75rem .5rem 0;border-top:1px solid var(--line);display:flex;gap:.6rem;align-items:center}
.sidebar-bottom{flex:0 0 auto;padding:.65rem;border-top:1px solid rgba(185,173,149,.65);transition:padding var(--rail-duration) var(--ease-rail)}
.sidebar-bottom form{margin:0}
.sidebar-bottom .side-link{justify-content:flex-start;width:100%;background:transparent;border:0;font-family:inherit;cursor:pointer}
.sidebar-profile{display:flex;align-items:center;gap:.55rem;min-width:0;margin-bottom:.35rem;padding:.45rem .5rem;border:1px solid transparent;border-radius:5px}
.sidebar-profile-copy{display:grid;gap:.05rem;min-width:0}
.sidebar-profile-name{color:var(--ink);font-size:.8rem;font-weight:600;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sidebar-profile-role{color:var(--ink-soft);font-size:.66rem;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sidebar-profile-link{display:inline-flex;align-items:center;justify-content:center;flex:none;min-width:2.75rem;min-height:2.75rem;margin-left:auto;border-radius:4px;color:var(--ink-soft)}
.sidebar-profile-link:hover{background:rgba(30,78,60,.07);color:var(--pine)}
.sidebar-profile-link .icon{width:1rem;height:1rem}
html.sidebar-collapsed .sidebar .sidebar-profile{justify-content:center;padding:.35rem .2rem}
html.sidebar-collapsed .sidebar-profile-copy,html.sidebar-collapsed .sidebar-profile-link{display:none}
@media(max-width:1023px){.topbar-profile{display:none}}
@media(max-width:1023px){.sidebar-foot{display:none}}
/* Account top bar (bell + profile chip) */
.topbar-main{height:var(--topbar-height);display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(255,253,247,.96);border-bottom:1px solid var(--line);padding:0 1.15rem;position:sticky;top:0;z-index:50;backdrop-filter:blur(8px)}
.topbar-left,.topbar-right{display:flex;align-items:center;gap:.65rem;min-width:0}
.topbar-left{flex:0 0 auto}
.topbar-right{flex:1 1 auto;justify-content:flex-end}
.topbar-contextual{display:flex;align-items:center;justify-content:flex-end;gap:.45rem;min-width:0;flex:1 1 auto}
.topbar-contextual>.page-search-source{margin:0;padding:0;background:transparent;border:0;border-radius:0;flex:1 1 min(22rem,35vw);width:min(22rem,35vw);max-width:min(22rem,35vw)}
.topbar-contextual>.page-search-source .header-search{width:100%;min-width:0}
.topbar-contextual>.page-search-source input[type=search]{height:2.75rem;min-height:2.75rem;border-radius:999px;padding-left:2.35rem}
.topbar-contextual>.ui-filter-card{position:relative;flex:0 0 auto;padding:0;border:0;background:transparent}
.topbar-contextual>.ui-filter-card .filter-head{min-height:2.75rem}
.topbar-contextual>.ui-filter-card .filters-label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}
.topbar-contextual>.ui-filter-card .filter-eye{width:2.75rem;height:2.75rem;gap:0;padding:.3rem;border:0;border-radius:999px;background:transparent;font:inherit;font-size:.78rem;font-weight:600}
.topbar-contextual>.ui-filter-card .filter-eye:hover{border-color:transparent;background:var(--paper-2)}
.topbar-contextual>.ui-filter-card .filter-collapsible{position:absolute;right:0;top:calc(100% + .35rem);z-index:70;width:min(18rem,calc(100vw - 1rem));margin:0;padding:.55rem;background:var(--surface-raised);border:1px solid var(--line);border-radius:6px;box-shadow:0 6px 18px rgba(23,33,29,.1)}
.topbar-contextual>.ui-filter-card[data-collapsed] .filter-collapsible{display:none}
.topbar-contextual>.ui-filter-card .filter-collapsible-inner{padding:0}
.topbar-contextual>.ui-filter-card .filter-collapsible{grid-template-rows:1fr}
.topbar-contextual>.ui-filter-card .filter-collapsible-inner{overflow:visible}
.topbar-contextual>.ui-filter-card .filter-grid{grid-template-columns:minmax(0,1fr);gap:.45rem}
.topbar-contextual>.ui-filter-card .filter-grid .field label{display:block;margin-bottom:.18rem;color:var(--ink-soft);font-size:.68rem}
.topbar-contextual>.ui-filter-card .filter-grid input:not([type=checkbox]),.topbar-contextual>.ui-filter-card .filter-grid select{min-height:2.75rem;height:2.75rem;padding:.35rem .5rem;font-size:.75rem}
.topbar-contextual>.ui-filter-card .filter-actions{display:none}
.topbar-contextual>.ui-filter-card .topbar-sort-slot{display:block;border-top:1px solid var(--line-soft);margin-top:.55rem;padding-top:.45rem}
.topbar-contextual>.document-sort{flex:0 0 auto;white-space:nowrap}
.topbar-contextual .topbar-sort-menu{display:grid;gap:.25rem;min-width:0}
.topbar-contextual .topbar-sort-label{display:block;margin:0;padding:.2rem .35rem 0;color:var(--ink-soft);font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.topbar-contextual .topbar-sort-menu select{width:100%;min-height:2.75rem;margin:.1rem 0;padding:.3rem .45rem;border:1px solid var(--line);border-radius:4px;background:var(--paper);color:var(--ink);font:inherit;font-size:.75rem}
.topbar-left .icon-btn{width:44px;height:44px}
.topbar-brand{display:inline-flex;align-items:center;gap:.45rem;min-height:44px;color:var(--ink);text-decoration:none;font-size:.875rem;font-weight:700;white-space:nowrap}
.topbar-brand .brand-logo{flex:none}
.topbar-context{display:flex;align-items:baseline;gap:.45rem;min-width:0;padding-left:.1rem}
.topbar-section{color:var(--ink-soft);font-size:.72rem;font-weight:500;white-space:nowrap}
.topbar-section::after{content:"/";margin-left:.45rem;color:var(--line-strong)}
.topbar-title{font-size:.88rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.topbar-workspace{display:flex;align-items:center;border-right:1px solid var(--line);padding-right:.65rem}
.topbar-committee{display:flex;align-items:center;gap:.4rem;margin:0}
.topbar-committee label{margin:0;color:var(--ink-soft);font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em}
.topbar-committee select{width:auto;min-width:4.6rem;min-height:2.75rem;height:2.75rem;padding:.25rem 1.8rem .25rem .6rem;background-position:right .6rem center;background-size:.7rem;font-size:.76rem;border-radius:4px}
.icon-btn{width:44px;height:44px;border:1px solid transparent;border-radius:5px;display:inline-flex;align-items:center;justify-content:center;color:var(--ink-soft);background:transparent;cursor:pointer}
.icon-btn .icon{width:1.05rem;height:1.05rem}
.icon-btn:hover{border-color:var(--line);background:var(--paper);color:var(--pine)}
.profile-chip{display:inline-flex;align-items:center;justify-content:center;gap:.55rem;background:transparent;border:1px solid transparent;border-radius:5px;color:var(--ink);padding:3px 6px 3px 3px;min-height:44px;min-width:44px;cursor:pointer;font:inherit;text-decoration:none}
.profile-chip:hover{background:var(--paper);border-color:var(--line)}
.profile-chip .avatar{width:1.9rem;height:1.9rem;font-size:.66rem}
.profile-chip .who{line-height:1.25;text-align:left;min-width:0}
.profile-chip .who strong{display:block;font-size:.78rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:10rem}
.profile-chip .who span{display:block;font-size:.66rem;color:var(--ink-soft);text-transform:capitalize}
@media(max-width:639px){.profile-chip .who{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.profile-chip{padding:4px;gap:0}}
.notif-wrap{position:relative}
/* Keep bell/account wrappers at their 44px control width when a contextual
   filter also occupies the mobile topbar; shrinking lets the controls overlap. */
.topbar-right>.notif-wrap{flex:0 0 auto}
.notif-panel{position:absolute;right:0;top:calc(100% + .5rem);width:20rem;max-width:80vw;background:var(--card);border:1px solid var(--line);border-radius:6px;box-shadow:0 12px 32px rgba(23,33,29,.14);padding:1rem;z-index:60;opacity:1;transform:translateY(0);transition:opacity .14s ease,transform .14s ease}
.notif-panel[hidden]{display:none;opacity:0;transform:translateY(-3px)}
.notif-title{font-size:.86rem}
.notif-dot{position:absolute;top:-.18rem;right:-.18rem;min-width:1rem;height:1rem;border-radius:62.5rem;background:var(--danger);color:#fff;font-size:.58rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;padding:0 .2rem}
.notif-list{list-style:none;display:grid;margin-top:.6rem;border-top:1px solid var(--line-soft)}
.notif-list li{border-bottom:1px solid var(--line-soft)}
.notif-list a{display:block;padding:.55rem 0;text-decoration:none;font-size:.85rem}
.notif-list a:hover strong{text-decoration:underline;text-underline-offset:3px}
.notif-list .muted{display:block;font-size:.75rem;margin-top:.1rem}
.notification-read-form{margin-top:.25rem}
.notification-read-form .btn{padding:.15rem 0;min-height:44px;font-size:.72rem;text-decoration:underline}
.profile-menu{display:grid;gap:.25rem;min-width:12rem}
.menu-item{display:flex;align-items:center;gap:.6rem;width:100%;min-height:44px;text-align:left;padding:.55rem .6rem;border-radius:3px;font-size:.9rem;text-decoration:none;color:var(--ink);background:none;border:0;cursor:pointer;font-family:inherit}
.menu-item:hover{background:var(--paper-2);color:var(--pine)}
/* Dashboard greeting, stat tiles, notice banner */
.dash-greet{font-family:var(--font-display);font-weight:500;font-size:clamp(1.8rem,4vw,2.6rem);line-height:1.1;letter-spacing:-.01em;margin:0}
.dash-sub{margin-top:.3rem}
body .layout .ui-stat-grid{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(10.5rem,1fr);grid-template-columns:none;gap:.6rem;overflow-x:auto;overscroll-behavior-x:contain;overscroll-behavior-y:auto;min-width:0;max-width:100%;margin:0;padding:.2rem;scroll-padding-inline:.2rem}
.stat-tile{background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--card-radius);padding:1.1rem 1.25rem;text-decoration:none;color:var(--ink);box-shadow:var(--shadow-sm);min-width:0}
a.stat-tile:hover{border-color:var(--pine)}
.stat-tile strong{display:block;font-family:var(--font-display);font-size:clamp(1.5rem,1.2rem + 2vw,2rem);line-height:1;font-weight:500}
.stat-tile span{font-size:.85rem;color:var(--ink-soft)}
/* Shared KPI card: compact [icon][number] / [label] layout with a help
   control. One component drives every stat grid; the row stays single-line
   and scrolls horizontally when space is tight. Mobile hides only the icon. */
.stat-card{display:grid;grid-template-columns:minmax(0,1fr) 2.75rem;align-items:start;gap:.25rem;min-height:6rem;min-width:0;padding:.65rem .75rem;background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--card-radius);color:var(--ink);box-shadow:none}
.stat-card-content{display:grid;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;align-items:center;gap:.2rem .55rem;min-width:0;color:inherit;text-decoration:none}
a.stat-card-content:hover .stat-card-label{text-decoration:underline;text-underline-offset:3px}
.stat-card-icon{display:inline-flex;grid-column:1;grid-row:1;align-items:center;justify-content:center;width:1.9rem;height:1.9rem;flex:none;border-radius:7px;background:rgba(30,78,60,.08);color:var(--pine)}
.stat-card-icon .icon{width:17px;height:17px}
.stat-card-number{grid-column:2;grid-row:1;min-width:0;font-family:var(--font-display);font-size:1.35rem;font-weight:600;line-height:1.2;font-variant-numeric:tabular-nums;color:var(--ink);overflow-wrap:break-word}
.stat-card-label{grid-column:1/-1;min-width:0;font-size:.75rem;line-height:1.35;color:var(--ink-soft);overflow-wrap:break-word}
.stat-card>.ui-info-popover{align-self:start;margin:0}
@media(max-width:639px){.stat-card-icon{display:none}.stat-card-content{grid-template-columns:minmax(0,1fr)}.stat-card-number{grid-column:1;min-height:1.9rem;display:flex;align-items:center}}
.stat-card.is-zero .stat-card-icon{background:var(--paper-2);color:var(--ink-soft)}
.stat-card.is-zero .stat-card-number{color:var(--ink-soft)}
.stat-card--pending:not(.is-zero) .stat-card-icon{background:var(--warning-bg);color:var(--warning)}
.stat-card--pending:not(.is-zero) .stat-card-number{color:var(--warning)}
.stat-card--danger:not(.is-zero) .stat-card-icon{background:var(--danger-bg);color:var(--danger)}
.stat-card--danger:not(.is-zero) .stat-card-number{color:var(--danger)}
.portal-alert-stack{display:grid;gap:12px;margin-top:1.25rem;margin-bottom:24px}
.portal-alert-stack:empty{display:none}
.portal-alert-stack>.notice-banner,.portal-alert-stack>.notice-warning,.portal-alert-stack>.notice-bar{margin-top:0;margin-bottom:0}
.notice-banner,.notice-warning,.notice-bar{display:flex;gap:12px;align-items:flex-start;padding:16px 20px;border-radius:var(--radius-md)}
.notice-banner{background:#EAF2E9;border:1px solid var(--pine);color:var(--pine-hover);margin-top:1.25rem;margin-bottom:24px}
.notice-banner .icon,.notice-warning .icon,.notice-bar .icon{width:1.25rem;height:1.25rem;flex:none;margin-top:.15rem}
.notice-banner strong,.notice-warning strong{display:block;font-size:1rem;font-weight:600;line-height:1.4;margin:0 0 4px}
.notice-banner p,.notice-warning p{font-size:.9375rem;line-height:1.5;margin:0}
.quick-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem}
.dashboard-two-column{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--card-gap)}
.dashboard-two-column.is-single{grid-template-columns:minmax(0,1fr)}
.dashboard-two-column>.card{margin-top:0;min-width:0}
.dashboard-summary-strip{display:flex;flex-wrap:wrap;gap:.55rem 1.5rem;padding:.5rem 0;border-top:1px solid var(--line-soft);border-bottom:1px solid var(--line-soft);color:var(--ink-soft);font-size:.82rem}
.dashboard-summary-strip strong{margin-right:.2rem;color:var(--ink);font-variant-numeric:tabular-nums;font-size:.9rem}
.admin-pending-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:var(--grid-gap);margin-top:1rem}
.pending-tile{display:grid;gap:.35rem;padding:.9rem 1rem;border:1px solid var(--line);border-radius:var(--card-radius);color:var(--ink);text-decoration:none;background:var(--surface-raised)}
.pending-tile:hover{border-color:var(--pine)}
.pending-tile strong{font-family:var(--font-display);font-size:1.45rem;font-weight:500;line-height:1}
.pending-tile span{color:var(--ink-soft);font-size:.78rem;line-height:1.35}
.dashboard-queue,.dashboard-activity,.metric-list{list-style:none;display:grid;margin:.75rem 0 0;padding:0}
.dashboard-queue li,.dashboard-activity li,.metric-list li{display:flex;align-items:center;justify-content:space-between;gap:1rem;border-top:1px solid var(--line-soft);padding:.7rem 0}
.dashboard-queue li>div,.dashboard-activity li>div{min-width:0}
.dashboard-queue strong,.dashboard-activity strong{display:block;font-size:.88rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dashboard-queue .muted,.dashboard-activity span{display:block;font-size:.76rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dashboard-activity time,.dashboard-queue time{flex:none;color:var(--ink-soft);font-size:.72rem;white-space:nowrap}
.task-list-actions{display:flex;align-items:center;justify-content:flex-end;gap:.5rem;flex:none;flex-wrap:wrap}
.search-results-list .cr-card-title{display:flex;align-items:center;gap:.4rem;text-decoration:none}
.search-results-list .cr-card-title .icon{flex:none;width:1rem;height:1rem;color:var(--pine)}
.admin-queue{margin-top:1rem}
.dashboard-workload-legend{display:flex;flex-wrap:wrap;gap:.45rem 1rem;margin:.65rem 0 .8rem;color:var(--ink-soft);font-size:.72rem}
.dashboard-workload-legend span{display:inline-flex;align-items:center;gap:.35rem}
.dashboard-workload-legend i{display:inline-block;width:.6rem;height:.6rem;border-radius:2px;background:var(--status-pending-text)}
.dashboard-workload-legend i.is-overdue,.dashboard-workload-segment.is-overdue{background:var(--status-danger-text)}
.dashboard-workload-legend i.is-assigned,.dashboard-workload-segment.is-assigned{background:var(--status-info-text)}
.dashboard-workload-legend i.is-awaiting_completion,.dashboard-workload-segment.is-awaiting_completion{background:var(--status-success-text)}
.dashboard-workload-bars{display:grid;gap:.8rem;min-width:0}
.dashboard-workload-row{display:grid;grid-template-columns:3.5rem minmax(0,1fr);gap:.4rem .8rem;align-items:center;min-width:0}
.dashboard-workload-name{font-size:.78rem}
.dashboard-workload-stack{display:flex;width:100%;height:.65rem;overflow:hidden;border-radius:999px;background:var(--paper-2)}
.dashboard-workload-segment{display:block;min-width:2px;height:100%;background:var(--status-pending-text)}
.dashboard-workload-segment.is-pending{background:var(--status-pending-text)}
.dashboard-workload-values{grid-column:2;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.25rem .55rem;margin:0;padding:0;list-style:none}
.dashboard-workload-values li{display:flex;align-items:baseline;justify-content:space-between;gap:.25rem;min-width:0;color:var(--ink-soft);font-size:.66rem}
.dashboard-workload-values li strong{color:var(--ink);font-size:.72rem;font-variant-numeric:tabular-nums}
.dashboard-workload-disclosure{margin-top:.8rem;border-top:1px solid var(--line-soft);padding-top:.65rem}
.dashboard-workload-disclosure>summary{display:inline-flex;align-items:center;min-height:44px;color:var(--pine);font-size:.8rem;font-weight:600;cursor:pointer}
.dashboard-workload-disclosure>summary:focus-visible{outline:2px solid var(--pine);outline-offset:2px;border-radius:2px}
.dashboard-workload-disclosure .table-scroll{margin-top:.5rem}
.dashboard-workload-disclosure table{min-width:0}
.dashboard-activity-groups{display:grid;gap:.5rem}
.dashboard-activity-group h3{margin:0;color:var(--ink-soft);font-size:.7rem;font-weight:700;letter-spacing:.04em}
.dashboard-activity{margin:0}
.dashboard-activity li{display:grid;grid-template-columns:.55rem minmax(0,1fr) auto;align-items:center;gap:.65rem}
.dashboard-activity li p{min-width:0;margin:0;font-size:.78rem;line-height:1.45;overflow-wrap:break-word}
.dashboard-activity li p strong{display:inline;font-size:inherit;white-space:normal}
.dashboard-activity li p span{color:var(--ink-soft)}
.dashboard-activity-dot{width:.5rem;height:.5rem;border-radius:50%;background:var(--status-neutral-text)}
.dashboard-activity-dot.is-upload{background:var(--status-info-text)}
.dashboard-activity-dot.is-access{background:var(--status-success-text)}
.dashboard-activity-dot.is-decision{background:var(--status-pending-text)}
.dashboard-activity time{color:var(--ink-soft);font-size:.67rem;white-space:nowrap}
.metric-bars{display:grid;gap:.65rem;margin-top:.9rem}
.metric-bar-row{display:grid;grid-template-columns:5rem minmax(0,1fr) 2rem;gap:.6rem;align-items:center;font-size:.76rem}
.metric-bar-row>span{color:var(--ink-soft);white-space:nowrap}
.metric-bar-row strong{text-align:right;font-size:.8rem;font-weight:600}
.metric-bar-track{height:.5rem;background:var(--paper-2);border-radius:2px;overflow:hidden}
.metric-bar-track span{display:block;height:100%;background:var(--pine);border-radius:inherit}
.metric-list-inline{grid-template-columns:repeat(auto-fit,minmax(8rem,1fr));gap:0 1rem}
.metric-list-inline li{border-top:0;border-bottom:1px solid var(--line-soft)}
.metric-list strong{font-weight:600;color:var(--status-pending-text)}
.metric-summary{display:flex;flex-wrap:wrap;gap:.5rem 1.25rem;margin-top:.9rem;color:var(--ink-soft);font-size:.82rem}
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
.section-kicker{color:var(--ink-soft);font-size:.68rem;font-weight:500;letter-spacing:0;text-transform:none}
.card-header{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap}
.card-header h2{margin:0}
.card-header[data-card-help]{display:grid;grid-template-columns:minmax(0,1fr);gap:.5rem;align-items:start}
.card-header[data-card-help]>.card-header-copy{min-width:0}
.card-header-help{margin-top:.4rem;max-width:80ch;color:var(--ink-soft);font-size:.82rem;line-height:1.5}
.card-header-help>:first-child{margin-top:0}
.card-header-help>:last-child{margin-bottom:0}
.card-header[data-card-help]>.ui-toolbar{grid-column:1/-1}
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
.stack{display:grid;gap:var(--card-gap);align-content:start}
@media(max-width:767px){.stack{gap:var(--card-gap-mobile)}}
.stack>.card{margin-top:0}
.page-head-actions{align-self:center;display:flex;align-items:center;justify-content:flex-end;gap:.65rem;min-width:0;flex-wrap:wrap}
.filters-label{display:block;font-size:.75rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-soft);margin-bottom:.75rem}
.filter-head{display:flex;align-items:center;gap:.6rem}
.filter-head .filters-label{margin-bottom:0}
.filter-eye{display:inline-flex;align-items:center;justify-content:center;width:2.75rem;height:2.75rem;flex:none;margin-left:auto;border:1px solid transparent;border-radius:6px;background:transparent;color:var(--ink-soft);cursor:pointer}
.filter-eye:hover{border-color:var(--line);background:var(--paper-2);color:var(--pine)}
.filter-eye .icon{width:1.15rem;height:1.15rem}
.filter-count{display:inline-flex;align-items:center;justify-content:center;min-width:1.25rem;height:1.25rem;padding:0 .3rem;border-radius:999px;background:var(--pine);color:#fff;font-size:.68rem;font-weight:700}
.filter-count[hidden]{display:none}
.filter-reset-shortcut{display:inline-flex;align-items:center;justify-content:center;width:2.75rem;height:2.75rem;padding:0;border:0;border-radius:6px;background:transparent;color:var(--ink-soft);cursor:pointer}
.filter-reset-shortcut:hover:not(:disabled){background:var(--paper-2);color:var(--pine)}
.filter-reset-shortcut:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.filter-reset-shortcut:disabled{border:1px solid var(--line-strong);background:var(--paper-2);color:var(--ink-soft);opacity:1;cursor:not-allowed}
.filter-reset-shortcut .icon{width:1rem;height:1rem}
.filter-collapsible{display:grid;grid-template-rows:1fr;transition:grid-template-rows .22s ease;margin-top:.75rem}
.filter-collapsible-inner{overflow:hidden;min-width:0}
.ui-filter-card[data-collapsed] .filter-collapsible{grid-template-rows:0fr}
@media(max-width:767px){
  .filter-grid{gap:.65rem}
  .filter-grid .field{gap:.3rem}
 .filter-grid .field.span-2{grid-column:1/-1}
 .filter-check{justify-self:start}
  .check-field{min-height:2.75rem;margin:0}
}

@media(prefers-reduced-motion:reduce){
 .filter-collapsible{transition:none}
}
.filter-grid{--form-gap:.65rem;display:grid;gap:var(--form-gap);grid-template-columns:repeat(auto-fit,minmax(min(100%,12rem),1fr));align-items:end}
.filter-grid .field{margin-bottom:0;min-width:0;display:grid;gap:.375rem;align-content:end}
.filter-grid .field>label{margin:0 0 .1rem;font-size:.82rem;font-weight:500;line-height:1.25;color:var(--ink-soft)}
.filter-grid>*{min-width:0}
.filter-grid input,.filter-grid select,.filter-grid .search-wrap{min-width:0;max-width:100%}
.filter-grid input:not([type=checkbox]),.filter-grid select{min-height:2.75rem;height:2.75rem;padding:.55rem .8rem;font-size:.9rem;line-height:1.25}
.filter-grid input[type=date]{min-width:0;width:100%}
@media(min-width:768px){.filter-grid-3{grid-template-columns:repeat(auto-fit,minmax(min(100%,12rem),1fr))}.filter-grid .span-2{grid-column:span 2}}
.filter-check{align-self:end;display:flex;align-items:center;gap:.5rem;margin:0;min-height:2.65rem;color:var(--ink-soft);font-size:.82rem;font-weight:500;line-height:1.25}
.filter-check input[type=checkbox]{width:1rem;height:1rem;flex:none;margin:0;accent-color:var(--pine)}
body .filter-actions{display:flex;align-items:end;gap:.5rem;min-width:0;flex-wrap:nowrap}
body .filter-actions .btn{flex:0 0 auto;min-height:2.75rem;white-space:nowrap;overflow-wrap:normal}
@media(min-width:768px){.filter-grid .filter-actions{justify-self:start}}
@media(max-width:767px){body .filter-actions{width:100%;align-items:stretch}body .filter-actions .btn{flex:1 1 0}}
@media(max-width:767px){
  .dashboard-two-column{grid-template-columns:1fr;gap:0}
  .admin-pending-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .metric-bar-row{grid-template-columns:4.25rem minmax(0,1fr) 1.75rem}
  .dashboard-queue li,.dashboard-activity li{align-items:flex-start}
  .task-list li{flex-direction:column;align-items:flex-start}
  .task-list-actions{justify-content:flex-start;width:100%}
  .task-list-actions .btn{flex:1 1 auto;justify-content:center}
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
  .docs-table .row-actions{width:100%;flex-wrap:wrap;white-space:normal}
 .docs-table .row-actions .btn,.docs-table .row-actions form{flex:1}
 .docs-table .row-actions form .btn{width:100%}
 }
.search-wrap{position:relative}
.search-wrap .icon{position:absolute;left:.8rem;top:50%;transform:translateY(-50%);color:var(--ink-soft);pointer-events:none}
.search-wrap input{padding-left:2.4rem}
.header-search{width:min(100%,22rem);min-width:min(16rem,100%);margin:0}
.header-search .search-wrap{display:block;width:100%}
.header-search input[type=search]{min-width:0;min-height:2.75rem}
.header-search .search-wrap .icon{z-index:1}
.page-search-source{display:flex;align-items:center;justify-content:flex-end;min-width:0;margin:0 0 .75rem;padding:.45rem .55rem;background:var(--surface-raised);border:1px solid var(--line);border-radius:10px}
.page-search-source .header-search{width:min(100%,28rem);min-width:0}
@media(max-width:767px){.topbar-main{height:var(--topbar-height);min-height:var(--topbar-height);flex-wrap:nowrap;padding:.35rem .5rem;gap:.35rem}.topbar-left{flex:0 1 auto;min-width:0;gap:.25rem}.topbar-right{flex:1 1 auto;min-width:0;gap:.25rem}.topbar-contextual{display:flex;order:0;flex:1 1 auto;min-width:0;gap:.25rem}.topbar-contextual:empty{display:none}.topbar-contextual>.page-search-source{flex:1 1 auto;width:auto;min-width:0;max-width:none}.topbar-contextual>.page-search-source .header-search{width:100%;min-width:0}.topbar-workspace{order:1;flex:0 0 auto;border-right:0;padding:0}.topbar-main>.notif-wrap{order:2;margin-left:.1rem}.header-search input[type=search]{min-height:2.75rem;height:2.75rem;padding-right:.45rem}.topbar-section{display:none}.topbar-section::after{display:none}.topbar-context{display:none}.topbar-title{max-width:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}
.chips{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.9rem}
.chip{display:inline-flex;align-items:center;gap:.5rem;font-size:.8rem;border:1px solid var(--line);background:var(--card);border-radius:62.5rem;padding:.3rem .4rem .3rem .8rem;color:var(--ink-soft)}
.chip a{color:var(--pine);text-decoration:none;display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;border-radius:50%;padding:.15rem}
.chip a:hover{color:var(--danger)}
.chip a .icon{width:.9rem;height:.9rem}
.list-count{font-size:.85rem;color:var(--ink-soft);margin:1rem 0 0}
.table-scroll{overflow-x:auto;overflow-y:hidden;overscroll-behavior-x:contain;overscroll-behavior-y:auto;touch-action:pan-x pan-y}
.table-scroll table{min-width:56rem}
.docs-table tbody tr{transition:background .12s ease}
.docs-table tbody tr:hover{background:var(--paper-2)}
.doc-title{display:block;font-weight:600;line-height:1.35}
.sort-link{color:inherit;text-decoration:none;display:inline-flex;gap:.3rem;align-items:center}
.sort-link:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.row-actions{display:flex;gap:.4rem;align-items:center;flex-wrap:nowrap;white-space:nowrap}
.row-actions form{display:inline-flex;flex:0 0 auto;margin:0}
.row-actions .btn{flex:0 0 auto;white-space:nowrap}
.document-results{position:relative;min-width:0;container-type:inline-size}
.document-results:focus{outline:none}
.document-results:focus-visible{outline:2px solid var(--pine);outline-offset:4px}
.document-results-progress{height:2px;overflow:hidden;opacity:0;transition:opacity .15s ease}
.document-results-progress span{display:block;width:35%;height:100%;background:var(--pine);transform:translateX(-120%)}
.document-results.is-loading .document-results-progress{opacity:1}
.document-results.is-loading .document-results-progress span{animation:document-progress 1s ease-in-out infinite}
.document-results.is-loading .document-list-shell{opacity:.85}
@keyframes document-progress{to{transform:translateX(390%)}}
.document-results-error{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin:.75rem 0;padding:.7rem .8rem;border:1px solid rgba(171,45,37,.3);border-left:3px solid var(--danger);background:var(--danger-bg);color:#7A1A14;font-size:.78rem}
.document-filter-chips{margin-top:0}
/* Request lists (document access + committee submissions): same async shell,
   container-query grid, and card rhythm as documents. */
.request-results{position:relative;min-width:0;container-type:inline-size}
.request-results:focus{outline:none}
.request-results:focus-visible{outline:2px solid var(--pine);outline-offset:4px}
.request-results-progress{height:2px;overflow:hidden;opacity:0;transition:opacity .15s ease}
.request-results-progress span{display:block;width:35%;height:100%;background:var(--pine);transform:translateX(-120%)}
.request-results[aria-busy=true] .request-results-progress{opacity:1}
.request-results[aria-busy=true] .request-results-progress span{animation:document-progress 1s ease-in-out infinite}
.request-results[aria-busy=true] .document-list-shell{opacity:.62}
.request-results-error{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin:.75rem 0;padding:.7rem .8rem;border:1px solid rgba(171,45,37,.3);border-left:3px solid var(--danger);background:var(--danger-bg);color:#7A1A14;font-size:.78rem}
.request-filter-chips{margin-top:0}
.request-list{display:grid;grid-template-columns:minmax(0,1fr);gap:.5rem}
.document-card.request-card{grid-template-columns:minmax(0,1fr) auto;grid-template-rows:auto auto;gap:.55rem 1rem;align-items:center;height:auto;padding:.8rem 1rem}
.request-row-main{min-width:0}
.request-row-main .cr-reference{margin:0 0 .12rem}
.request-card-title,.cr-card-title{display:inline-flex;align-items:center;min-height:44px;max-width:100%;padding:0;border:0;background:transparent;color:var(--ink);font:inherit;font-weight:600;text-align:left;line-height:1.35;overflow-wrap:break-word;cursor:pointer}
.request-card-title:hover,.cr-card-title:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.request-card-title:focus-visible,.cr-card-title:focus-visible{outline:2px solid var(--pine);outline-offset:2px;border-radius:2px}
.request-row-labels{display:flex;align-items:center;gap:.35rem .55rem;flex-wrap:wrap;margin-top:.15rem}
.request-kind-label{color:var(--ink-soft);font-size:.72rem}
.request-row-state{display:flex;align-items:center;justify-content:flex-end;gap:.4rem;flex-wrap:wrap;min-width:0}
.request-card .status-badge{max-width:100%;align-self:center}
.request-row-meta{grid-template-columns:repeat(auto-fit,minmax(min(100%,9rem),1fr));gap:.5rem 1rem;margin:0;padding-top:.55rem}
.request-row-meta dt{font-size:.6rem}
.request-row-meta dd{font-size:.72rem}
.request-row-actions{justify-content:flex-end;margin:0}
.imported-submission-tag{display:inline-flex;align-items:center;padding:.1rem .4rem;border:1px solid var(--line);border-radius:999px;color:var(--ink-soft);font-size:.66rem}
.request-unassigned{display:inline-flex;align-items:center;gap:.25rem;min-height:1.8rem;padding:.15rem .5rem;border:1px solid var(--status-pending-text);border-radius:999px;background:var(--status-pending-bg);color:var(--status-pending-text);font-size:.72rem;font-weight:600}
.request-unassigned .icon{width:.9rem;height:.9rem}
/* Card/table switch shared by every portal list. Both representations are
   rendered server-side; the root class decides which one is visible. */
.list-view-toggle{display:inline-flex;flex:0 0 auto;border:1px solid var(--line);border-radius:6px;overflow:hidden;background:var(--paper)}
.list-view-toggle button{display:inline-flex;align-items:center;justify-content:center;width:2.75rem;height:2.75rem;padding:.3rem;border:0;background:transparent;color:var(--ink-soft);cursor:pointer}
.list-view-toggle button+button{border-left:1px solid var(--line)}
.list-view-toggle button:hover{background:var(--paper-2);color:var(--pine)}
.list-view-toggle button.is-active{background:var(--paper-2);color:var(--pine)}
.list-view-toggle button:focus-visible{outline:2px solid var(--pine);outline-offset:-2px}
.list-view-toggle .icon{width:1rem;height:1rem}
.document-list-tools{display:flex;align-items:center;justify-content:flex-end;gap:.55rem;min-width:0;flex-wrap:wrap}
.list-context{display:flex;flex-wrap:wrap;align-items:center;gap:.2rem .55rem;margin:.2rem 0 .7rem;color:var(--ink-soft);font-size:.76rem;line-height:1.45}
.list-context-label{font-size:.62rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-soft)}
.list-context-item{padding-left:.55rem;border-left:1px solid var(--line-soft)}
.list-context-item strong{color:var(--ink);font-weight:600}
[data-list-view] .list-table-wrap{display:none}
[data-list-view].is-table-view .list-table-wrap{display:block}
[data-list-view].is-table-view .request-list>.document-card,[data-list-view].is-table-view .document-list>.document-card{display:none}
.member-table-wrap,.roster-table-wrap{display:block}
.member-card-list,.roster-card-list{display:none}
[data-list-view].is-card-view .member-table-wrap,[data-list-view].is-card-view .roster-table-wrap{display:none}
[data-list-view].is-card-view .member-card-list,[data-list-view].is-card-view .roster-card-list{display:grid}
.list-table-wrap{min-width:0;overflow-x:clip}
.list-table{width:100%;border-collapse:collapse}
.list-table th,.list-table td{padding:.55rem .5rem;border-bottom:1px solid var(--line-soft);text-align:left;vertical-align:middle;font-size:.78rem;overflow-wrap:break-word}
.list-table th{color:var(--ink-soft);font-size:.62rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;white-space:nowrap}
.list-table tbody tr:hover{background:var(--paper-2)}
.list-table .list-table-ref{display:block;color:var(--ink-soft);font-size:.64rem;letter-spacing:.04em;text-transform:uppercase}
.list-table .list-table-title{font-weight:600;line-height:1.35}
.list-table .list-table-title button{display:inline;padding:0;border:0;background:transparent;color:var(--ink);font:inherit;font-weight:600;text-align:left;cursor:pointer}
.list-table .list-table-title button:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.list-table .list-table-actions{text-align:right;white-space:nowrap}
.list-table .status-badge,.list-table .document-committee,.list-table .roster-state{white-space:nowrap}
.member-card-list,.roster-card-list{gap:.55rem;margin-top:.75rem}
.document-card.member-card{display:grid;grid-template-columns:auto minmax(0,1fr) auto;grid-template-rows:auto;align-items:center;gap:.75rem;height:auto;padding:.8rem 1rem}
.member-card .avatar{width:2.2rem;height:2.2rem}
.member-card-body{display:grid;gap:.15rem;min-width:0}
.member-card-name{margin:0;font-family:var(--font-body);font-size:.92rem;font-weight:600;line-height:1.3;overflow-wrap:break-word}
.member-card-email{font-size:.72rem;color:var(--ink-soft);overflow-wrap:break-word}
.member-card .member-table-assignments{margin-top:.2rem}
.member-assignment-more{flex-basis:100%;font-size:.8rem}
.member-assignment-more>summary{display:flex;align-items:center;min-height:44px;cursor:pointer;color:var(--pine)}
.member-assignment-more ul{margin:.25rem 0;padding-left:1rem}
[data-dashboard-identity]{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:.75rem}
[data-dashboard-identity] .card-header{grid-column:2;grid-row:1;margin:0}
[data-dashboard-identity] .profile-hero{grid-column:1;grid-row:1;flex-direction:row;margin:0;gap:.75rem}
[data-dashboard-identity] h2{margin:0;font-size:1rem}
[data-dashboard-identity] .member-card-email{margin:.15rem 0 .5rem}
@media(max-width:639px){[data-dashboard-identity]{grid-template-columns:minmax(0,1fr)}[data-dashboard-identity] .card-header{grid-column:1;grid-row:2;justify-content:flex-end}[data-dashboard-identity] .profile-hero{align-items:flex-start}}
.document-card.roster-card{display:grid;grid-template-columns:minmax(0,1fr) auto;grid-template-rows:auto;align-items:center;gap:.75rem;height:auto;padding:.75rem 1rem}
.roster-card-body{display:grid;gap:.15rem;min-width:0}
.roster-card-name{margin:0;font-family:var(--font-body);font-size:.92rem;font-weight:600;line-height:1.3;overflow-wrap:break-word}
.roster-card-email{font-size:.72rem;color:var(--ink-soft);overflow-wrap:break-word}
.roster-card-meta{display:flex;align-items:center;flex-wrap:wrap;gap:.4rem;margin-top:.15rem}
/* Committee request card: the generic document grid reserved a 3.5rem file
   column, which squeezed titles. This layout gives the identity block the
   full first column and keeps status controls on the trailing edge. */
.document-card.cr-card{grid-template-columns:minmax(0,1fr) auto;grid-template-rows:auto auto auto;align-items:start;gap:.45rem .9rem;height:auto;padding:.85rem 1rem;border-left:3px solid var(--line-strong)}
.cr-card.is-pending{border-left-color:var(--status-pending-text)}
.cr-card.is-approved{border-left-color:var(--status-success-text)}
.cr-card.is-declined,.cr-card.is-cancelled{border-left-color:var(--status-danger-text)}
.cr-card .request-row-main{display:grid;gap:.1rem;min-width:0}
.cr-card-eyebrow{display:flex;align-items:center;flex-wrap:wrap;gap:.3rem .5rem}
.cr-card .cr-reference{margin:0;color:var(--ink-soft);font-size:.64rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase}
.cr-card .cr-card-title{display:block;min-height:auto;padding:0;font-family:var(--font-display);font-size:1.02rem;font-weight:600;line-height:1.3;white-space:normal;overflow:visible;text-overflow:clip}
.cr-card .request-row-state{align-self:start;justify-content:flex-end}
.cr-card .document-meta{grid-column:1/-1;grid-template-columns:repeat(3,minmax(0,1fr));margin-top:.15rem;padding-top:.5rem}
.cr-card-foot{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;gap:.55rem;padding-top:.5rem;border-top:1px solid var(--line-soft)}
.cr-card-foot-note{color:var(--ink-soft);font-size:.66rem}
.request-status{grid-column:3;grid-row:1;align-self:start;justify-self:end;display:inline-flex;align-items:center;gap:.4rem;margin:0;padding:.2rem .55rem;border:1px solid var(--status-neutral-text);border-radius:999px;background:var(--status-neutral-bg);color:var(--status-neutral-text);font-size:.68rem;font-weight:700;letter-spacing:.02em;white-space:nowrap}
.request-status::before{content:"";width:.5rem;height:.5rem;flex:none;border-radius:50%;background:currentColor}
.request-status.is-pending{border-color:var(--status-pending-text);background:var(--status-pending-bg);color:var(--status-pending-text)}
.request-status.is-pending::before{background:transparent;border:2px solid currentColor;width:.34rem;height:.34rem}
.request-status.is-approved{border-color:var(--status-success-text);background:var(--status-success-bg);color:var(--status-success-text)}
.request-status.is-declined{border-color:var(--status-danger-text);background:var(--status-danger-bg);color:var(--status-danger-text)}
.request-status.is-cancelled{border-color:var(--status-neutral-text);background:var(--status-neutral-bg);color:var(--status-neutral-text)}
.request-remarks-form{grid-column:1/-1;display:grid;gap:.4rem;margin:0;padding-top:.75rem;border-top:1px solid var(--line-soft)}
.request-remarks-form label{font-size:.72rem;font-weight:600;color:var(--ink-soft);margin:0}
 .request-remarks-form textarea{min-height:3.5rem;font-size:.8rem}
 .request-remarks-form .btn{justify-self:end}
 .check-field{display:flex;align-items:center;gap:.45rem;align-self:end;min-height:2.75rem;margin:0 0 1rem;color:var(--ink-soft);font-size:.82rem;font-weight:500}
 .check-field input{width:1rem;height:1rem;accent-color:var(--pine)}
  .request-overdue{display:inline-flex;align-items:center;min-height:1.45rem;padding:.12rem .45rem;border:1px solid var(--status-danger-text);border-radius:3px;background:var(--status-danger-bg);color:var(--status-danger-text);font-size:.66rem;font-weight:700;letter-spacing:.04em}
 .request-details{grid-column:1/-1;min-width:0}
 .request-details summary{display:inline-flex;cursor:pointer;list-style:none}
 .request-details summary::-webkit-details-marker{display:none}
 .request-details-body{display:grid;gap:.9rem;margin-top:.85rem;padding-top:.85rem;border-top:1px solid var(--line-soft)}
 .request-timeline{display:grid;gap:.75rem;list-style:none;margin:0;padding:0}
 .request-timeline li{padding-left:.75rem;border-left:2px solid var(--line-soft);font-size:.78rem}
 .request-timeline-head{display:flex;justify-content:space-between;gap:.75rem;align-items:baseline}
 .request-timeline-head strong{font-size:.78rem;font-weight:600}
 .request-timeline time{color:var(--ink-soft);font-size:.68rem;white-space:nowrap}
 .request-timeline p{margin-top:.25rem;line-height:1.45;overflow-wrap:break-word}
 .request-workflow-form{display:grid;gap:.4rem;padding-top:.75rem;border-top:1px solid var(--line-soft)}
 .request-workflow-form label{margin:0;color:var(--ink-soft);font-size:.72rem}
 .request-workflow-form textarea{min-height:3.5rem;font-size:.8rem}
 .request-workflow-form .btn{justify-self:end}
 .request-inline-form{display:flex;align-items:center;gap:.5rem}
 .request-inline-form select,.request-inline-form input{min-width:0;flex:1}
.document-list-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:.9rem}
 .document-list-shell{padding:var(--card-padding);background:var(--card-bg);border:1px solid var(--card-border-color);border-radius:var(--card-radius);box-shadow:var(--shadow-sm);transition:opacity .15s ease;min-width:0}
@media(max-width:767px){.document-list-shell{padding:var(--card-padding-mobile)}}
.document-list-head .list-count{margin:0}
.document-sort{display:flex;align-items:center;gap:.75rem;font-size:.75rem}
.document-sort span{color:var(--ink-soft);font-weight:600;text-transform:uppercase;letter-spacing:.06em}
.document-sort a{display:inline-flex;align-items:center;min-height:44px;color:var(--ink-soft);text-decoration:none;padding:.2rem .35rem;border-bottom:1px solid transparent}
.document-sort a:hover,.document-sort a[aria-current=true]{color:var(--pine);border-color:var(--pine)}
.document-list{display:grid;grid-template-columns:minmax(0,1fr);gap:.85rem}
@container (min-width:58rem){.document-list{grid-template-columns:repeat(2,minmax(0,1fr))}}
.document-card{display:grid;grid-template-columns:3.5rem minmax(0,1fr);grid-template-rows:auto auto 1fr auto;gap:.85rem 1rem;align-items:start;min-width:0;height:100%;background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--card-radius);padding:1rem;transition:border-color .15s ease,background-color .15s ease}
.document-card:hover{border-color:var(--line-strong);background:var(--card)}
.document-file{width:3.5rem;height:4rem;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.15rem;align-self:start;background:rgba(30,78,60,.07);border:1px solid rgba(30,78,60,.2);border-radius:5px;color:var(--pine)}
.document-file .icon{width:1.5rem;height:1.5rem}
.document-file span{font-size:.55rem;font-weight:600;letter-spacing:.05em;max-width:3rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.document-summary{min-width:0;align-self:start}
.document-title{margin:0;font-family:var(--font-body);font-size:.96rem;font-weight:600;line-height:1.35;overflow-wrap:break-word}
.document-description{color:var(--ink-soft);font-size:.78rem;line-height:1.45;margin-top:.25rem;max-width:68ch}
.document-labels{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;margin-top:.5rem}
.document-committee{display:inline-flex;align-items:center;min-height:1.45rem;padding:.12rem .45rem;border:1px solid rgba(30,78,60,.28);border-radius:3px;background:rgba(30,78,60,.05);color:var(--pine);font-size:.66rem;font-weight:700;letter-spacing:.04em}
.document-status{color:var(--ink-soft);font-size:.69rem;padding-left:.4rem;border-left:1px solid var(--line)}
.document-share-note{color:var(--ink-soft);font-size:.73rem;line-height:1.4;margin-top:.45rem}
.document-meta{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem;margin:0;padding-top:.75rem;border-top:1px solid var(--line-soft);min-width:0}
.document-meta>div{min-width:0}
.document-meta dt{color:#6A746F;font-size:.62rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;margin-bottom:.16rem}
.document-meta dd{color:var(--ink-soft);font-size:.74rem;line-height:1.35;margin:0;overflow-wrap:break-word}
.document-uploader dd{display:flex;align-items:center;gap:.4rem;color:var(--ink)}
.document-uploader .avatar{width:1.45rem;height:1.45rem;font-size:.55rem}
.document-actions{grid-column:1/-1;grid-row:4;display:flex;align-items:center;justify-content:flex-start;gap:.45rem;flex-wrap:wrap;padding-top:.75rem;border-top:1px solid var(--line-soft)}
.document-actions .btn{white-space:nowrap}
.folder-workspace .document-list-shell{padding:0;border:0;border-radius:0;background:transparent;box-shadow:none}
.folder-workspace .document-list-head{align-items:center;padding:.2rem 0 .55rem;margin-bottom:.55rem;border-bottom:1px solid var(--line-soft)}
.folder-workspace .document-list{grid-template-columns:repeat(auto-fill,minmax(8rem,1fr));gap:.2rem}
.folder-workspace .document-list-columns{display:none}
.folder-workspace .document-card{position:relative;display:grid;grid-template-columns:minmax(0,1fr);grid-template-rows:5rem auto;align-content:start;justify-items:center;gap:.15rem;min-height:0;height:auto;padding:.45rem .3rem .35rem;border:1px solid transparent;border-radius:5px;background:transparent;box-shadow:none;text-align:center;cursor:default}
.folder-workspace .document-card:hover,.folder-workspace .document-card:focus-visible{border-color:var(--line-soft);background:var(--paper-2)}
.folder-workspace .document-card:focus-visible{outline:2px solid var(--pine);outline-offset:1px}
.folder-workspace .document-card.is-selected{border-color:rgba(30,78,60,.28);background:rgba(30,78,60,.07)}
.folder-workspace .document-file{grid-column:1;grid-row:1;width:4.6rem;height:5rem;flex:none;gap:.12rem;margin:0 auto;border:0;border-radius:0;background:transparent;color:#5B6570}
.folder-workspace .document-file .icon{width:3.2rem;height:3.55rem;stroke-width:1.25}
.folder-workspace .document-file span{font-size:.63rem;font-weight:650;letter-spacing:.04em}
.folder-workspace .document-file-pdf{color:#A54136}
.folder-workspace .document-file-doc,.folder-workspace .document-file-docx{color:#315E91}
.folder-workspace .document-file-xls,.folder-workspace .document-file-xlsx,.folder-workspace .document-file-csv{color:#33704A}
.folder-workspace .document-file-png,.folder-workspace .document-file-jpg,.folder-workspace .document-file-jpeg,.folder-workspace .document-file-webp{color:#76528A}
.folder-workspace .document-summary{grid-column:1;grid-row:2;display:grid;justify-items:center;gap:.3rem;min-width:0;width:100%}
.folder-workspace .document-title{display:-webkit-box;min-height:0;max-width:100%;margin:0;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;font-size:.76rem;font-weight:450;line-height:1.3;overflow-wrap:break-word}
.folder-workspace .document-grid-type,.folder-workspace .document-list-type,.folder-workspace .document-list-size,.folder-workspace .document-list-modified{display:none}
.folder-workspace .document-description,.folder-workspace .document-labels,.folder-workspace .document-share-note,.folder-workspace .document-meta{display:none}
.folder-workspace .document-actions{position:absolute;top:.2rem;right:.2rem;display:block;padding:0;border:0;opacity:0;z-index:5}
.folder-workspace .document-card:hover .document-actions,.folder-workspace .document-card:focus-within .document-actions,.folder-workspace .document-card.is-selected .document-actions,.folder-workspace .document-actions:focus-within{opacity:1}
.folder-workspace .document-item-menu{position:relative}
.folder-workspace .document-item-menu>summary{display:flex;align-items:center;justify-content:center;width:44px;height:44px;list-style:none;border-radius:4px;color:var(--ink-soft);cursor:pointer}
.folder-workspace .document-item-menu>summary::-webkit-details-marker{display:none}
.folder-workspace .document-item-menu>summary:hover,.folder-workspace .document-item-menu[open]>summary{background:var(--paper);color:var(--pine)}
.folder-workspace .document-item-menu>summary .icon{width:1rem;height:1rem}
.folder-workspace .document-item-menu-popover{position:fixed;z-index:25;min-width:9.5rem;max-width:calc(100vw - 1rem);max-height:calc(100dvh - 1rem);overflow:auto;padding:.3rem;border:1px solid var(--line-soft);border-radius:5px;background:var(--paper);box-shadow:0 6px 18px rgba(20,35,28,.15)}
.folder-workspace .document-item-menu:not([open]) .document-item-menu-popover{display:none}
.folder-workspace .document-item-menu-popover a,.folder-workspace .document-item-menu-popover button{display:flex;align-items:center;gap:.5rem;width:100%;min-height:2.75rem;padding:.4rem .5rem;border:0;border-radius:3px;background:transparent;color:var(--ink);font:inherit;font-size:.78rem;text-align:left;text-decoration:none;cursor:pointer}
.folder-workspace .document-item-menu-popover a:hover,.folder-workspace .document-item-menu-popover button:hover,.folder-workspace .document-item-menu-popover a:focus-visible,.folder-workspace .document-item-menu-popover button:focus-visible{background:var(--paper-2);color:var(--pine);outline:none}
.folder-workspace .document-item-menu-popover form{margin:0}
.folder-workspace .document-item-menu-popover form button{color:var(--danger)}
.folder-workspace .document-item-menu-popover form button:hover,.folder-workspace .document-item-menu-popover form button:focus-visible{color:var(--danger);background:rgba(166,57,48,.08)}
.folder-workspace .document-item-menu-popover .icon{width:.95rem;height:.95rem}
.folder-workspace .document-share-action,.folder-workspace .document-actions form{display:none}
.folder-workspace .document-list[data-document-view=grid] .document-card,.folder-workspace .folder-card{border-color:transparent!important;border-radius:4px;background:transparent;box-shadow:none;transform:none}
.folder-workspace .document-list[data-document-view=grid] .document-card:hover,.folder-workspace .document-list[data-document-view=grid] .document-card:focus-visible,.folder-workspace .folder-card:hover{background:var(--paper-2)}
.folder-workspace .document-list[data-document-view=grid] .document-card.is-selected,.folder-workspace .folder-card.is-selected{background:rgba(30,78,60,.1);outline:1px solid rgba(30,78,60,.24)}
.folder-workspace .document-list[data-document-view=grid]{grid-template-columns:repeat(auto-fill,minmax(7.25rem,1fr));gap:.25rem}
.folder-workspace[data-icon-size=small] .document-list[data-document-view=grid],.folder-workspace[data-icon-size=small] .folder-grid{grid-template-columns:repeat(auto-fill,minmax(5.75rem,1fr))}
.folder-workspace[data-icon-size=large] .document-list[data-document-view=grid],.folder-workspace[data-icon-size=large] .folder-grid{grid-template-columns:repeat(auto-fill,minmax(9rem,1fr))}
.folder-workspace[data-icon-size=small] .document-list[data-document-view=grid] .document-file .icon{width:1.8rem;height:1.8rem}
.folder-workspace[data-icon-size=large] .document-list[data-document-view=grid] .document-file .icon{width:2.6rem;height:2.6rem}
.folder-workspace .document-list[data-document-view=grid] .document-card{grid-template-columns:minmax(0,1fr);grid-template-rows:5rem auto;min-height:8.8rem;padding:.45rem .3rem .35rem}
.folder-workspace .document-list[data-document-view=grid] .document-file{height:4.6rem;width:4.6rem;margin-inline:auto}
.folder-workspace .document-list[data-document-view=grid] .document-file .icon{width:3.2rem;height:3.55rem;stroke-width:1.25}
.folder-workspace .document-list[data-document-view=grid] .document-summary{grid-column:1;grid-row:2;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;gap:.15rem;text-align:center}
.folder-workspace .document-list[data-document-view=grid] .document-title{width:100%;font-size:.72rem;font-weight:550;text-align:center;-webkit-line-clamp:2}
.folder-workspace .document-list[data-document-view=grid] .document-actions{flex-wrap:initial}
.folder-workspace .document-list[data-document-view=grid] .document-actions{position:static;grid-column:1;grid-row:3;justify-self:end;display:block;opacity:1;width:auto}
.folder-workspace .document-item-menu-popover form{display:block}
.folder-workspace .document-file .icon,.folder-workspace .folder-card-icon .icon{flex-shrink:0;overflow:visible;max-width:100%}
.folder-workspace .folder-card{min-height:0;padding:.65rem .4rem .5rem}
.folder-workspace .folder-card-icon{width:3.45rem;height:3rem;border-radius:0;background:transparent}
.folder-workspace .folder-card-icon::before{display:none}
.folder-workspace .folder-card-icon .icon{width:3rem;height:2.65rem}
.folder-workspace .folder-card-meta{display:none}
.folder-workspace .folder-grid{grid-template-columns:repeat(auto-fill,minmax(7.25rem,1fr));gap:.25rem}
.folder-workspace .folder-card{min-height:7.8rem;align-content:start;gap:.35rem;padding:.55rem .35rem .4rem}
.folder-workspace .folder-card-icon{width:3.6rem;height:3.8rem;color:var(--pine)}
.folder-workspace .folder-card-icon .icon{width:4.6rem;height:3.7rem;stroke-width:1.35;fill:rgba(53,126,244,.72);color:#347df2}
.folder-workspace .folder-card-name{font-size:.72rem;font-weight:550}
.folder-workspace[data-icon-size=small] .folder-grid{grid-template-columns:repeat(auto-fill,minmax(5.75rem,1fr))}
.folder-workspace[data-icon-size=large] .folder-grid{grid-template-columns:repeat(auto-fill,minmax(9rem,1fr))}
.folder-workspace .explorer-menu{position:relative;flex:none}
.folder-workspace .explorer-view-menu{position:relative;flex:none}
.folder-workspace .explorer-view-menu>summary{list-style:none}
.folder-workspace .explorer-view-menu>summary::-webkit-details-marker{display:none}
.folder-workspace .explorer-menu>summary{list-style:none}
.folder-workspace .explorer-menu>summary::-webkit-details-marker{display:none}
.folder-workspace .explorer-menu-popover{position:absolute;z-index:20;top:calc(100% + .35rem);right:0;display:grid;gap:.25rem;min-width:11rem;padding:.45rem;border:1px solid var(--line-soft);border-radius:5px;background:var(--paper);box-shadow:0 5px 16px rgba(20,35,28,.1)}
.folder-workspace .explorer-menu:not([open]) .explorer-menu-popover{display:none}
.folder-workspace .explorer-view-menu[open] .explorer-menu-popover{display:grid}
.folder-workspace .explorer-view-menu:not([open]) .explorer-menu-popover{display:none}
.folder-workspace .explorer-view-popover{width:18rem;min-width:0}
.folder-workspace .explorer-toolbar-button{display:flex;align-items:center;gap:.35rem;min-height:2.75rem;padding:.35rem .55rem;border:0;border-radius:5px;background:transparent;color:var(--ink-soft);font-size:.76rem;cursor:pointer;list-style:none}
.folder-workspace .explorer-toolbar-button::-webkit-details-marker{display:none}
.folder-workspace .explorer-toolbar-button .icon{width:.95rem;height:.95rem}
.folder-workspace .explorer-menu-label{padding:.3rem .5rem 0;color:var(--ink-soft);font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.folder-workspace .explorer-view-popover>button[aria-pressed=true]{color:var(--pine);background:var(--paper-2)}
.folder-workspace .explorer-menu-popover>a,.folder-workspace .explorer-menu-popover>button{display:flex;align-items:center;gap:.5rem;min-height:2.75rem;padding:.4rem .5rem;border:0;border-radius:4px;background:transparent;color:var(--ink);font:inherit;font-size:.78rem;text-align:left;text-decoration:none;cursor:pointer}
.folder-workspace .explorer-menu-popover>a:hover,.folder-workspace .explorer-menu-popover>button:hover{background:var(--paper-2);color:var(--pine)}
.folder-workspace .explorer-menu-popover button{width:100%}
.folder-workspace .explorer-menu-popover .icon{width:1rem;height:1rem}
.folder-workspace .explorer-menu-popover>label{padding:.2rem .35rem 0;color:var(--ink-soft);font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.folder-workspace .explorer-menu-popover select{min-height:2.75rem;margin:0 0 .15rem;padding:.3rem .45rem;border:1px solid var(--line);border-radius:4px;background:var(--paper);color:var(--ink);font:inherit;font-size:.75rem}
.folder-workspace .explorer-view-popover select{margin-bottom:.2rem}
.folder-workspace .explorer-options-filters{display:block;margin-top:.35rem;padding-top:.55rem;border-top:1px solid var(--line-soft)}
.folder-workspace .explorer-options-filters .document-filter-fields{display:grid;grid-template-columns:1fr;gap:.45rem}
.folder-workspace .explorer-options-filters .document-filter-fields legend{position:static;width:auto;height:auto;margin:0 0 .1rem;overflow:visible;clip:auto;color:var(--ink-soft);font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.folder-workspace .explorer-options-filters .document-filter-fields .field{min-width:0}
.folder-workspace .explorer-options-filters .document-filter-fields label{display:block;margin-bottom:.18rem;color:var(--ink-soft);font-size:.68rem}
.folder-workspace .explorer-view-switch{display:none}
.folder-workspace .explorer-view-controls{display:flex;align-items:center;gap:.1rem;padding:.12rem;border:0;border-radius:5px;background:transparent}
.folder-workspace .explorer-view-toggle{display:inline-flex;align-items:center;justify-content:center;width:2rem;height:2rem;border:0;border-radius:4px;background:transparent;color:var(--ink-soft);cursor:pointer}
.folder-workspace .explorer-view-toggle .icon{width:.95rem;height:.95rem}
.folder-workspace .explorer-view-toggle:hover,.folder-workspace .explorer-view-toggle.is-active{background:var(--paper-2);color:var(--pine)}
.folder-workspace .explorer-view-toggle:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.folder-workspace .explorer-toolbar-button{white-space:nowrap}
.folder-workspace .explorer-toolbar-button:hover,.folder-workspace .explorer-icon-button:hover{background:var(--paper-2);color:var(--pine)}
.folder-workspace .explorer-search-button{gap:.35rem;width:auto;padding:0 .55rem}
.folder-workspace .explorer-address{border:0;min-height:2.7rem}
.folder-workspace .folder-sidebar,.folder-workspace-member .folder-sidebar{position:relative;height:100%;max-height:none}
.folder-workspace .document-path-search{display:flex;align-items:center;min-width:0;width:auto;flex:1 1 auto;gap:.15rem;margin:0}
.folder-workspace .document-path-search input[type=search]{min-width:0;width:100%}
.folder-workspace .explorer-status{margin-top:auto;justify-content:flex-end}
.folder-workspace .folder-workspace-label,.folder-workspace .folder-toolbar{display:none}
.folder-workspace .explorer-section-title{margin:.25rem 0 .2rem;font-size:.78rem;font-weight:600;color:var(--ink-soft)}
.folder-workspace .document-list-head{border:0;margin:0;padding:.15rem 0 .2rem}
.folder-workspace .document-empty-compact{padding:.3rem 0}
.folder-workspace .folder-empty-note{padding:0}
.folder-workspace .folder-grid,.folder-workspace .document-list[data-document-view=grid]{gap:.15rem}
.folder-workspace .folder-card,.folder-workspace .document-card{border-radius:4px}
.folder-workspace .folder-card:hover,.folder-workspace .document-card:hover{background:rgba(35,80,62,.055)}
.folder-workspace .folder-card:focus-visible,.folder-workspace .document-card:focus-visible{outline:2px solid var(--pine);outline-offset:1px}
.folder-workspace .document-card.is-selected,.folder-workspace .folder-card.is-selected{background:rgba(35,80,62,.12);outline:1px solid rgba(35,80,62,.28)}
.folder-workspace .explorer-icon-button .icon{pointer-events:none}
.folder-workspace .document-filter-popover,.folder-workspace .document-search-popover{position:relative;display:flex;align-items:flex-start;gap:.45rem;padding:.65rem;border:1px solid var(--line-soft);border-radius:6px;background:var(--paper);box-shadow:0 8px 24px rgba(20,35,28,.08)}
.folder-workspace .document-filter-popover[hidden],.folder-workspace .document-search-popover[hidden]{display:none}
.folder-workspace .document-filter-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:.55rem;flex:1;min-width:0}
.folder-workspace .document-filter-fields{display:flex;gap:.55rem;flex-wrap:wrap;min-width:0;margin:0;padding:0;border:0}
.folder-workspace .document-filter-fields legend{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.folder-workspace .document-filter-fields .field{min-width:9rem;margin:0;flex:1}
.folder-workspace .document-filter-form .filter-actions{display:flex;align-items:end;gap:.35rem}
.folder-workspace .document-search-popover .header-search{flex:1;min-width:0}
.folder-workspace .document-search-popover input[type=search]{width:100%}
.folder-workspace [data-folder-content][aria-busy=true]{cursor:progress}
.folder-workspace [data-document-results].is-loading>.document-list-shell{opacity:.9}
.folder-workspace .document-list-shell{transition:none}
.folder-workspace .document-list[data-document-view=list]{display:grid;grid-template-columns:minmax(0,1fr)}
.folder-workspace .document-list[data-document-view=list] .document-list-columns{display:grid;grid-template-columns:minmax(0,1fr) minmax(6.5rem,.28fr) minmax(6rem,.24fr) minmax(9rem,.36fr) 2.2rem;gap:.65rem;align-items:center;padding:.45rem .65rem;border-bottom:1px solid var(--line-soft);color:var(--ink-soft);font-size:.68rem;font-weight:650;text-transform:none;letter-spacing:0}
.folder-workspace .document-list[data-document-view=list] .document-list-columns{position:sticky;top:0;z-index:2;min-height:48px;box-sizing:border-box;background:var(--paper)}
.folder-workspace .document-list[data-document-view=list] .folder-card{display:grid;grid-template-columns:minmax(0,1fr) minmax(6.5rem,.28fr) minmax(6rem,.24fr) minmax(9rem,.36fr) 2.2rem;grid-template-rows:auto;align-items:center;justify-items:stretch;min-height:3rem;padding:.3rem .65rem;border:0;border-bottom:1px solid var(--line-soft);border-radius:0;text-align:left}
.folder-workspace .document-list[data-document-view=list] .folder-card-icon{display:inline-flex;width:1.15rem;height:1.15rem;flex:none}
.folder-workspace .document-list[data-document-view=list] .folder-card-copy{grid-column:1;display:flex;align-items:center;gap:.55rem;justify-items:start;min-width:0}
.folder-workspace .document-list[data-document-view=list] .folder-card-name{font-size:.78rem}
.folder-workspace .document-list[data-document-view=list] .document-card{display:grid;grid-template-columns:minmax(0,1fr) minmax(6.5rem,.28fr) minmax(6rem,.24fr) minmax(9rem,.36fr) 2.2rem;grid-template-rows:auto;align-items:center;justify-items:stretch;gap:.15rem .65rem;min-height:3rem;padding:.3rem .65rem;border-bottom:1px solid var(--line-soft);border-radius:0;text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-actions{position:relative;top:auto;right:auto;grid-column:5;grid-row:1;display:block;opacity:1;padding:0;align-self:center;justify-self:end}
.folder-workspace .document-list[data-document-view=list] .document-list-row-actions{grid-column:5;grid-row:1;justify-self:end}
.folder-workspace .document-list[data-document-view=list] .document-card{border-left:0;border-right:0;border-top:0;background:transparent;box-shadow:none;transform:none}
.folder-workspace .document-list[data-document-view=list] .document-file{display:flex;grid-column:1;grid-row:1;width:1.35rem;height:1.35rem;margin:0;border:0;background:transparent}
.folder-workspace .document-list[data-document-view=list] .document-file .icon{width:1.25rem;height:1.25rem}
.folder-workspace .document-list[data-document-view=list] .document-file span{display:none}
.folder-workspace .document-list[data-document-view=list] .document-summary{grid-column:1;grid-row:1;display:block;justify-items:start;gap:0;padding-left:2rem;text-align:left;min-width:0;width:auto}
.folder-workspace .document-list[data-document-view=list] .document-title{font-size:.78rem}
.folder-workspace .document-list[data-document-view=list] .document-grid-type{display:none}
.folder-workspace .document-list[data-document-view=list] .document-list-type,.folder-workspace .document-list[data-document-view=list] .document-list-size,.folder-workspace .document-list[data-document-view=list] .document-list-modified{display:block;color:var(--ink-soft);font-size:.75rem}
.folder-workspace .document-list[data-document-view=list] .document-list-type{grid-column:2;grid-row:1;text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-list-size{grid-column:3;grid-row:1;text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-list-modified{grid-column:4;grid-row:1;text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-item-menu-popover{top:100%;right:0}
.folder-workspace .document-list[data-document-view=list] .document-list-row,.folder-workspace .document-list[data-document-view=list] .document-card{min-height:48px;height:48px;box-sizing:border-box;width:100%}
.folder-workspace .document-results-progress{display:block;height:2px;overflow:hidden;opacity:0;transition:opacity .15s ease}
.folder-workspace [data-document-results][aria-busy=true] .document-results-progress{opacity:1}
.document-empty-compact{display:flex;align-items:center;gap:.7rem;min-width:0;padding:.65rem .15rem;color:var(--ink-soft)}
.document-empty-compact>.icon{flex:none;width:1.2rem;height:1.2rem;color:var(--pine)}
.document-empty-compact>div{display:grid;gap:.12rem;min-width:0}
.document-empty-compact strong{color:var(--ink);font-size:.8rem;font-weight:600}
.document-empty-compact p{margin:0;font-size:.74rem;line-height:1.4}
.document-empty-compact .btn{margin-left:auto;flex:none}
.folder-workspace .explorer-selection-bar{display:flex;align-items:center;gap:.65rem;min-height:2.25rem;padding:.25rem .45rem;border-bottom:1px solid var(--line-soft);font-size:.75rem}
.folder-workspace .explorer-selection-bar[hidden]{display:none}
.folder-workspace .explorer-selection-bar span{margin-right:auto;color:var(--ink-soft);font-weight:650}
.folder-workspace .explorer-selection-bar button{border:0;background:none;color:var(--pine);font:inherit;cursor:pointer}
.folder-workspace .explorer-properties{display:none!important}
.folder-workspace [data-document-results].is-loading .document-results-progress{opacity:1}
.folder-workspace [data-document-results].is-loading .document-results-progress span{display:block;width:35%;height:100%;background:var(--pine);animation:document-progress 1s ease-in-out infinite}
@media(prefers-reduced-motion:reduce){.folder-workspace [data-document-results].is-loading .document-results-progress span{animation:none;width:70%;transform:none}}
@media(prefers-reduced-motion:reduce){.folder-workspace .document-actions{transition:none}}
@media(max-width:900px){.folder-workspace .document-card{min-height:0}}
@media(max-width:767px){.folder-workspace .document-list[data-document-view=list] .document-list-columns{grid-template-columns:minmax(0,1fr) minmax(4.5rem,.35fr) minmax(4.5rem,.35fr) 2rem}.folder-workspace .document-list[data-document-view=list] .document-list-columns span:nth-child(4),.folder-workspace .document-list[data-document-view=list] .document-list-modified{display:none}.folder-workspace .document-list[data-document-view=list] .document-card{grid-template-columns:minmax(0,1fr) minmax(4.5rem,.35fr) minmax(4.5rem,.35fr) 2rem}.folder-workspace .document-list[data-document-view=list] .document-list-type{grid-column:2}.folder-workspace .document-list[data-document-view=list] .document-list-size{grid-column:3}.folder-workspace .document-list[data-document-view=list] .document-actions{grid-column:4;grid-row:1;justify-self:end}}
@media(max-width:767px){.folder-workspace .document-list[data-document-view=list] .folder-card{grid-template-columns:minmax(0,1fr) minmax(4.5rem,.35fr) minmax(4.5rem,.35fr) 2rem}.folder-workspace .document-list[data-document-view=list] .folder-card-meta{grid-column:2;display:block;color:var(--ink-soft);font-size:.72rem}}
@media(max-width:639px){.folder-workspace .document-list[data-document-view=list] .folder-card{grid-template-columns:minmax(0,1fr) 3.8rem 2rem;padding:.35rem .2rem;gap:.3rem}.folder-workspace .document-list[data-document-view=list] .folder-card-meta{grid-column:2;grid-row:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.folder-workspace .document-list[data-document-view=list] .folder-card form{grid-column:3;grid-row:1;justify-self:end}}
@media(max-width:639px){.folder-workspace .document-list{grid-template-columns:repeat(auto-fill,minmax(6.5rem,1fr))}.folder-workspace .document-list-head{align-items:center;flex-direction:row}.folder-workspace .explorer-address{flex-wrap:wrap}.folder-workspace .explorer-address>.folder-breadcrumbs{flex:1 1 calc(100% - 5rem);order:2}.folder-workspace .document-list[data-document-view=list] .document-list-columns{grid-template-columns:minmax(0,1fr) 3.8rem 3.8rem 2rem;padding:.35rem .2rem}.folder-workspace .document-list[data-document-view=list] .document-list-columns span:nth-child(4){display:none}.folder-workspace .document-list[data-document-view=list] .document-card{grid-template-columns:minmax(0,1fr) 3.8rem 3.8rem 2rem;padding:.35rem .2rem;gap:.3rem}.folder-workspace .document-list[data-document-view=list] .document-list-type{grid-column:2}.folder-workspace .document-list[data-document-view=list] .document-list-size{grid-column:3}.folder-workspace .document-list[data-document-view=list] .document-actions{grid-column:4;grid-row:1;justify-self:end}.folder-workspace .document-filter-fields .field{min-width:100%}}
.document-share-action{display:inline-flex;align-items:center;gap:.3rem;min-height:44px;border:0;background:transparent;color:var(--ink-soft);font:inherit;font-size:.76rem;padding:.4rem .2rem;cursor:pointer}
.document-share-action:hover{color:var(--pine)}
.document-share-action .icon{width:.9rem;height:.9rem}
.document-pagination{margin-top:1rem}
.document-empty{text-align:center}
.document-empty p+ p{margin-top:.75rem}
@media(max-width:699px){
 .document-list-head{align-items:flex-start;flex-direction:column}
 .document-sort{width:100%;justify-content:space-between;border-top:1px solid var(--line-soft);padding-top:.65rem}
 .document-card{grid-template-columns:3rem minmax(0,1fr);padding:.9rem}
   .document-card.request-card{grid-template-columns:minmax(0,1fr)}
  .document-file{width:3rem;height:3.5rem}
 .document-meta{grid-template-columns:repeat(2,minmax(0,1fr));padding-top:.7rem}
 .document-actions{padding-top:.7rem}
 .document-results-error,.request-results-error{align-items:flex-start;flex-direction:column}
}
@media(max-width:399px){.document-meta{grid-template-columns:1fr}.document-actions .btn{flex:1;justify-content:center}.document-share-action{width:100%;justify-content:center}}

/* Document dialog: compact summary, scoped tabs, and separated actions. */
.document-modal-panel{height:min(44rem,calc(100svh - 2rem));overflow:hidden;padding:0;display:flex;flex-direction:column}
.document-modal-head{display:flex;align-items:center;gap:.9rem;padding:1.15rem 1.25rem;background:var(--surface);border-bottom:1px solid var(--line)}
.document-modal-titles{flex:1;min-width:0;display:grid;gap:.25rem}
.document-modal-title{font-family:var(--font-display);font-weight:500;font-size:1.25rem;line-height:1.25;margin:0;overflow-wrap:break-word}
.document-modal-titles p{color:var(--ink-soft);font-size:.75rem;margin:0;overflow-wrap:break-word}
.document-modal-head-actions{display:flex;align-items:center;gap:.5rem;flex:none}
.document-modal-close{display:inline-flex;align-items:center;justify-content:center;width:2.75rem;height:2.75rem;flex:none;border:1px solid transparent;border-radius:5px;background:transparent;color:var(--ink-soft);cursor:pointer}
.document-modal-close:hover{border-color:var(--line);background:var(--paper-2);color:var(--ink)}
.document-modal-close:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.document-modal-close .icon{width:1.1rem;height:1.1rem}
.document-modal-panel>.uim-modal-head{padding:1rem 1.25rem;border-bottom:1px solid var(--line);align-items:center}
.document-modal-panel>.uim-modal-body{display:flex;min-height:0;overflow:hidden;margin:0;padding:0;flex:1 1 auto}
.document-modal{display:grid;grid-template-rows:auto auto minmax(0,1fr);width:100%;min-height:0}
.document-modal-summary{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.9rem;align-items:center;padding:1.15rem 1.25rem;background:var(--surface)}
.document-file-large{width:3.25rem;height:3.5rem;align-self:center}
.document-modal-summary h3{font-family:var(--font-display);font-size:1.25rem;font-weight:500;line-height:1.25;margin:0;overflow-wrap:break-word}
.document-modal-summary p{color:var(--ink-soft);font-size:.75rem;margin-top:.2rem;overflow-wrap:break-word}
.document-modal-tabs{display:flex;gap:.15rem;overflow-x:auto;overscroll-behavior-x:contain;overscroll-behavior-y:auto;scrollbar-width:none;padding:.55rem 1.25rem 0;background:transparent;border-top:1px solid var(--line-soft);border-bottom:1px solid var(--line-soft);touch-action:pan-x pan-y}
.document-modal-tabs::-webkit-scrollbar{display:none}
.document-modal-tabs button{position:relative;flex:0 0 auto;display:inline-flex;align-items:center;gap:.35rem;min-height:2.5rem;margin:0 0 -1px;padding:.5rem .85rem;border:1px solid transparent;border-bottom:0;border-radius:6px 6px 0 0;background:transparent;color:var(--ink-soft);font:inherit;font-size:.78rem;font-weight:600;cursor:pointer;white-space:nowrap}
.document-modal-tabs button:hover{color:var(--pine);background:rgba(30,78,60,.05)}
.document-modal-tabs button[aria-selected=true]{background:var(--card-bg);border-color:var(--line-soft);border-bottom:1px solid var(--card-bg);color:var(--pine)}
.document-modal-tabs button:focus-visible{outline:2px solid var(--pine);outline-offset:-2px}
.document-modal-tabs button span{font-size:.62rem;background:var(--paper-2);border-radius:10px;padding:.1rem .35rem}
.document-modal-panel-content{min-height:0;overflow-y:auto;overscroll-behavior-y:contain;overscroll-behavior-x:auto;scrollbar-gutter:stable;padding:1.25rem;flex:1 1 auto}
.document-modal-panel-content[hidden]{display:none}
.document-modal-panel-content+ .document-modal-panel-content:not([hidden]){border-top:1px solid var(--line)}
.document-section-head{display:flex;justify-content:space-between;align-items:end;gap:1rem;margin-bottom:1rem}
.document-section-head span{display:block;color:var(--pine);font-size:.63rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.document-section-head h4{font-family:var(--font-display);font-size:1.2rem;font-weight:500;margin:.1rem 0 0}
.document-section-head>p{color:var(--ink-soft);font-size:.76rem;max-width:26rem;text-align:right}
.document-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.9rem;padding:1rem;background:var(--paper);border:1px solid var(--line-soft);border-radius:5px}
.document-chip-jump{font:inherit;cursor:pointer}
.document-chip-jump:hover{border-color:var(--pine);color:var(--pine)}
.document-feedback-callout{display:flex;gap:.7rem;align-items:flex-start;margin-top:1rem;padding:.85rem 1rem;border:1px solid var(--line);border-left:3px solid var(--pine);border-radius:4px;background:var(--card)}
.document-feedback-callout .icon{flex:none;width:1.1rem;height:1.1rem;color:var(--pine);margin-top:.15rem}
.document-feedback-callout p{font-size:.82rem;line-height:1.55;margin:0}
.document-feedback-callout p+p{margin-top:.25rem}
.document-detail-grid dt{color:#6A746F;font-size:.63rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-bottom:.25rem}
.document-detail-grid dd{font-size:.79rem;line-height:1.4;margin:0;overflow-wrap:break-word}
.document-mime{overflow-wrap:anywhere}
.document-detail-user{display:flex;align-items:center;gap:.4rem}
.document-detail-user .avatar{width:1.5rem;height:1.5rem;font-size:.55rem}
.document-edit-form,.document-sharing-form{margin-top:1.1rem;padding-top:1.1rem;border-top:1px solid var(--line)}
.document-edit-form textarea{min-height:5.5rem}
.document-sharing-form h5{font-size:.84rem;margin:0 0 .85rem}
.document-form-actions{display:flex;justify-content:flex-end;margin-top:.8rem}
.document-check{display:flex;align-items:flex-start;gap:.55rem;margin:0;padding:.7rem .8rem;border:1px solid var(--line);border-radius:4px;background:var(--paper);font-weight:400}
.document-check input{margin-top:.2rem}
.document-check span{display:grid;gap:.08rem}
.document-check strong{font-size:.78rem}
.document-check small,.field-hint{color:var(--ink-soft);font-size:.7rem;line-height:1.4}
.field-label-with-info{display:flex;align-items:center;gap:.25rem;margin:0 0 .375rem}
.field-label-with-info label{margin:0}
.field-label-with-info .ui-info-popover{flex:none;margin-left:0}
.field-hint--warning{color:var(--status-pending-text)}
.ui-info-panel .field-hint--warning{margin-top:.5rem}
.document-check-compact{align-self:end;margin-bottom:1rem;min-height:2.75rem}
.document-description-block{margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line)}
.document-description-block>span{color:var(--ink-soft);font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.document-description-block p{font-size:.82rem;line-height:1.55;margin-top:.35rem}
.document-danger{margin-top:1.1rem;border-top:1px solid var(--line);padding-top:.9rem}
.document-danger summary{width:max-content;color:var(--danger);font-size:.75rem;font-weight:600;cursor:pointer}
.document-danger>div{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-top:.7rem;padding:.8rem;background:var(--danger-bg);border-left:3px solid var(--danger)}
.document-danger p{color:#7A1A14;font-size:.75rem;line-height:1.4}
.document-share-list{border:1px solid var(--line-soft);border-radius:5px;overflow:hidden}
.document-share-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.75rem .85rem;background:var(--surface)}
.document-share-row+.document-share-row{border-top:1px solid var(--line-soft)}
.document-share-row p{color:var(--ink-soft);font-size:.72rem;line-height:1.4;margin-top:.25rem}
.fulfillment-callout{display:grid;gap:.45rem;margin:0 0 .75rem;padding:.8rem .9rem;border:1px solid var(--line);border-left:3px solid var(--pine);border-radius:4px;background:var(--surface)}
.fulfillment-callout strong{font-size:.8rem}
.fulfillment-callout p{font-size:.76rem;line-height:1.45;color:var(--ink-soft)}
.fulfillment-upload{margin-top:.75rem;padding-top:.75rem}
.document-text-danger{border:0;background:transparent;color:var(--danger);font:inherit;font-size:.72rem;font-weight:600;cursor:pointer}
.document-share-card{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding:.85rem 1rem;background:var(--surface);border:1px solid var(--line-soft);border-radius:5px}
.document-share-card+.document-share-card{margin-top:.6rem}
.document-share-card.is-warning{border-color:#B98A00;background:var(--warning-bg)}
.document-share-card-main{min-width:0;display:grid;gap:.2rem}
.document-share-expiry{color:var(--ink-soft);font-size:.72rem;line-height:1.4;margin:0}
.document-committee-options label{min-height:2.75rem}
.document-form-actions.is-sticky{position:sticky;bottom:-1.25rem;background:var(--card);border-top:1px solid var(--line-soft);padding:.75rem 0;margin-top:.75rem}
.document-modal-panel .btn-small{min-height:2.75rem}
.document-modal-tabs button{min-height:2.75rem}
.document-empty-section{padding:1rem;color:var(--ink-soft);font-size:.78rem;text-align:center}
.document-committee-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem;margin-bottom:1rem}
.document-committee-options label{display:flex;align-items:center;gap:.45rem;margin:0;min-width:0;padding:.55rem .65rem;border:1px solid var(--line-soft);border-radius:4px;font-size:.76rem;font-weight:400}
.document-committee-options label>span{min-width:0;overflow-wrap:break-word}
.guest-request-modal{height:min(44rem,calc(100svh - 2rem));padding:0}
.guest-request-modal .uim-modal-body{display:flex;flex:1 1 auto;min-width:0;min-height:0;overflow:hidden;margin:0;padding:0}
/* Guest dialog tabs reuse the shared modal-tab machinery (compare
   documents/_detail-modal.blade.php) with guest-scoped class names so the two
   dialogs stay independent. Only the panel scrolls, and it scrolls vertically
   only, so the dialog never produces a horizontal scrollbar. Inactive panels
   are [hidden], so they never contribute layout. */
.guest-request-modal-shell{display:grid;grid-template-rows:auto minmax(0,1fr);flex:1 1 auto;width:100%;min-width:0;min-height:0}
.guest-request-modal-tabs{display:flex;gap:.15rem;overflow-x:auto;overscroll-behavior-x:contain;overscroll-behavior-y:auto;scrollbar-width:none;padding:.55rem 1.25rem 0;background:transparent;border-top:1px solid var(--line-soft);border-bottom:1px solid var(--line-soft);touch-action:pan-x pan-y}
.guest-request-modal-tabs::-webkit-scrollbar{display:none}
.guest-request-modal-tabs button{position:relative;flex:0 0 auto;display:inline-flex;align-items:center;gap:.35rem;min-height:2.75rem;margin:0 0 -1px;padding:.5rem .85rem;border:1px solid transparent;border-bottom:0;border-radius:6px 6px 0 0;background:transparent;color:var(--ink-soft);font:inherit;font-size:.78rem;font-weight:600;cursor:pointer;white-space:nowrap}
.guest-request-modal-tabs button:hover{color:var(--pine);background:rgba(30,78,60,.05)}
.guest-request-modal-tabs button[aria-selected=true]{background:var(--card-bg);border-color:var(--line-soft);border-bottom:1px solid var(--card-bg);color:var(--pine)}
.guest-request-modal-tabs button:focus-visible{outline:2px solid var(--pine);outline-offset:-2px}
.guest-request-modal-panel{display:block;flex:1 1 auto;min-width:0;min-height:0;overflow-y:auto;overflow-x:hidden;overscroll-behavior-y:contain;scrollbar-gutter:stable;padding:1.25rem}
.guest-request-modal-panel[hidden]{display:none}
.guest-detail-layout{display:grid;gap:.8rem;min-width:0}
.guest-detail-section{min-width:0;padding:.9rem 1rem;border:1px solid var(--line-soft);border-radius:5px;background:var(--card-bg)}
.guest-detail-section h3{font-family:var(--font-display);font-size:1rem;font-weight:500;line-height:1.25;margin:0 0 .7rem}
.guest-detail-section h4{font-size:.8rem;margin:.8rem 0 .4rem}
.guest-detail-section>p{font-size:.8rem;line-height:1.5;overflow-wrap:break-word}
.guest-detail-section>.document-detail-grid{margin:0;padding:.8rem}
.guest-summary{border-left:3px solid var(--pine)}
.guest-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.7rem}
.guest-summary-grid>div{display:grid;grid-template-columns:minmax(0,1fr);align-content:start;gap:.15rem;min-width:0}
.guest-summary-grid>div>span:first-child{color:var(--ink-soft);font-size:.62rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase}
.guest-summary-grid strong{font-size:.78rem;line-height:1.4;overflow-wrap:break-word}
.guest-summary-grid>div>*{min-width:0;overflow-wrap:break-word}
.guest-flow-note,.guest-receipt-note{margin-top:.65rem}
.guest-workflow-form{min-width:0;padding:.75rem 0;border-top:1px solid var(--line-soft)}
.guest-workflow-form:first-of-type{padding-top:0;border-top:0}
.guest-workflow-form .field{margin-bottom:.65rem}
.guest-workflow-form .btn{max-width:100%;white-space:normal}
.guest-detail-section .ui-history{margin-top:.2rem}
.roster-table-scroll{margin-top:.75rem}
.roster-table{width:100%;border-collapse:collapse}
.roster-table th,.roster-table td{padding:.7rem .75rem;border-bottom:1px solid var(--line-soft);text-align:left;vertical-align:middle;font-size:.82rem}
.roster-table th{color:var(--ink-soft);font-size:.66rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase}
.roster-state{display:inline-flex;align-items:center;border:1px solid var(--line-strong);border-radius:999px;padding:.2rem .55rem;font-size:.68rem;font-weight:700;line-height:1.25}
.roster-state.is-active{border-color:var(--pine);background:#E6F0E9;color:var(--pine)}
.roster-state.is-inactive{border-color:var(--line-strong);background:var(--paper-2);color:var(--ink-soft)}
@media(max-width:767px){.guest-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.roster-table thead{display:none}.roster-table,.roster-table tbody,.roster-table tr,.roster-table td{display:block;width:100%}.roster-table tr{padding:.45rem 0;border-bottom:1px solid var(--line-soft)}.roster-table td{display:grid;grid-template-columns:minmax(6rem,35%) minmax(0,1fr);gap:.6rem;padding:.3rem .15rem;border:0}.roster-table td::before{content:attr(data-label);color:var(--ink-soft);font-size:.64rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase}}
@media(max-width:420px){.guest-summary-grid{grid-template-columns:1fr}.guest-detail-section{padding:.75rem}}
@media(max-width:639px){.guest-request-modal{height:calc(100dvh - 1rem)}.guest-request-modal-tabs{gap:1rem;padding:0 1rem}.guest-request-modal-panel{padding:1rem}}
@media(max-width:399px){.guest-request-modal-tabs{gap:.8rem}.guest-request-modal-tabs button{font-size:.74rem}}
/* Workflow status badge: icon plus text, never color alone. */
.status-badge{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;min-width:0;max-width:100%;font-size:.72rem;font-weight:700;line-height:1.25;letter-spacing:.02em;border:1px solid var(--line-strong);border-radius:999px;padding:.25rem .65rem;background:var(--surface);color:var(--ink);white-space:normal;overflow-wrap:break-word}
.status-badge .icon{width:.9rem;height:.9rem;flex:0 0 .9rem}
.status-badge.is-pending,.status-badge.is-revision{border-color:var(--status-pending-text);color:var(--status-pending-text);background:var(--status-pending-bg)}
.status-badge.is-info{border-color:var(--status-info-text);color:var(--status-info-text);background:var(--status-info-bg)}
.status-badge.is-approved,.status-badge.is-success{border-color:var(--status-success-text);background:var(--status-success-bg);color:var(--status-success-text)}
.status-badge.is-rejected,.status-badge.is-danger{border-color:var(--status-danger-text);color:var(--status-danger-text);background:var(--status-danger-bg)}
.status-badge.is-draft,.status-badge.is-neutral{border-color:var(--status-neutral-text);color:var(--status-neutral-text);background:var(--status-neutral-bg)}
/* Workflow action stack inside the document detail modal. */
.document-workflow{margin-top:1.1rem;border-top:1px solid var(--line);padding-top:1rem;display:grid;gap:.8rem}
.document-workflow h5{font-size:.82rem;font-weight:700}
.document-workflow .field{margin-bottom:0}
.document-workflow-actions{display:flex;flex-wrap:wrap;gap:.5rem}
.document-workflow-note{font-size:.76rem;color:var(--ink-soft);line-height:1.5}
.document-share-state{font-size:.68rem;font-weight:700;letter-spacing:.03em}
.document-share-state.is-active{color:var(--pine)}
.document-share-state.is-expired{color:#7A5A00}
.document-share-state.is-available{color:var(--ink-soft)}
.document-committee-options label.is-disabled{border-color:var(--line-strong);color:var(--ink-soft);cursor:not-allowed;background:var(--paper-2)}
.document-override{margin-top:1rem;border:1px dashed var(--line-strong);border-radius:5px;padding:.8rem}
.document-override summary{font-size:.76rem;font-weight:700;cursor:pointer;color:var(--ink-soft)}
@media(max-width:639px){
 .uim-modal:has(.document-modal-panel){padding:.5rem}
 .document-modal-panel{height:calc(100dvh - 1rem)}
 .document-modal-summary{grid-template-columns:auto minmax(0,1fr);padding:1rem}
 .document-modal-summary>.btn{grid-column:1/-1;width:100%;justify-content:center}
.document-modal-tabs{gap:1rem;padding:0 1rem;overflow-x:auto;overscroll-behavior-x:contain;overscroll-behavior-y:auto;touch-action:pan-x pan-y}
 .document-modal-panel-content{padding:1rem}
 .document-section-head{align-items:flex-start;flex-direction:column}
  .document-section-head>p{text-align:left}
  .document-modal-head{padding:1rem;flex-wrap:wrap}
  .document-modal-head-actions{width:100%;justify-content:flex-end}
  .document-detail-grid{grid-template-columns:1fr}
  .document-form-actions.is-sticky{bottom:-1rem}
 .document-danger>div,.document-share-row{align-items:flex-start;flex-direction:column}
 .document-committee-options{grid-template-columns:1fr}
}
@media(max-width:399px){.document-modal-tabs{gap:.8rem}.document-modal-tabs button{font-size:.74rem}}
.btn-small{padding:.45rem .8rem;font-size:.8rem;min-height:var(--btn-min-height-small)}
 .section-card{background:var(--card-bg);border:1px solid var(--card-border-color);border-radius:var(--card-radius);box-shadow:var(--shadow-sm);padding:var(--card-padding);margin-top:0;min-width:0}
@media(max-width:767px){.section-card{padding:var(--card-padding-mobile)}}
.section-card h2{margin-top:0}
.section-sub{color:var(--ink-soft);font-size:.875rem;margin-top:.25rem;margin-bottom:1rem}
.actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem}
.committee-request-form{width:min(100%,50rem)}
.committee-request-form .card{padding:clamp(1rem,3vw,1.5rem)}
.committee-request-form textarea{min-height:8rem}
.committee-request-form .uim-modal-foot{gap:.75rem;flex-wrap:wrap}
@media(max-width:639px){.committee-request-form .uim-modal-foot{flex-direction:column-reverse;align-items:stretch}.committee-request-form .uim-modal-foot .btn{width:100%;flex:0 0 auto}}
.profile-hero{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:1.25rem;align-items:center}
.profile-hero .actions{margin:0 0 0 auto}
/* Profile photo editor: current photo beside the picker, stacked on mobile. */
.photo-editor{display:grid;gap:1.25rem;grid-template-columns:auto minmax(0,1fr);align-items:start}
.photo-editor>.avatar,.photo-editor>.ui-img{width:7.5rem;height:7.5rem}
.photo-editor>.avatar,.photo-editor>.ui-img .avatar{font-size:1.9rem}
.photo-editor>.ui-img .ui-img-el{width:100%;height:100%}
.photo-editor--single{display:block;min-width:0}
@media(max-width:639px){.photo-editor{grid-template-columns:1fr;justify-items:start}}
/* Themed file picker: preview beside controls, native input only until enhanced. */
.image-picker{display:grid;grid-template-columns:7.5rem minmax(0,1fr);gap:1rem;align-items:start;min-width:0}
.picker-preview{min-width:0}
.picker-preview .ui-img,.picker-preview .picker-empty,.picker-preview [data-picker-preview]{display:block;width:7.5rem;border:1px solid var(--line);border-radius:3px;background:var(--paper-2);overflow:hidden}
.image-picker-portrait .picker-preview .ui-img,.image-picker-portrait .picker-preview .picker-empty,.image-picker-portrait .picker-preview [data-picker-preview]{aspect-ratio:3/4}
.image-picker-logo .picker-preview .ui-img,.image-picker-logo .picker-preview .picker-empty,.image-picker-logo .picker-preview [data-picker-preview]{aspect-ratio:1/1}
.image-picker-wide .picker-preview{grid-column:1/-1}
.image-picker-wide .picker-preview .ui-img,.image-picker-wide .picker-preview .picker-empty,.image-picker-wide .picker-preview [data-picker-preview]{width:100%;aspect-ratio:16/10}
.picker-preview .ui-img-el,.picker-preview [data-picker-preview]{width:100%;height:100%;object-fit:cover;object-position:center top;display:block}
.picker-preview [data-picker-preview][hidden]{display:none}
.image-picker-logo .picker-preview .ui-img-el,.image-picker-logo .picker-preview [data-picker-preview]{object-fit:contain;background:var(--card)}
.picker-empty{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.4rem;margin:0;min-height:6rem;color:var(--ink-soft);font-size:.75rem}
.picker-empty .icon{width:1.4rem;height:1.4rem}
.picker-body{min-width:0;display:grid;gap:.6rem;align-content:start}
.picker-form{margin:0;display:grid;gap:.6rem;align-content:start}
.picker-field-label{display:block;font-size:.82rem;font-weight:600}
.picker-status{margin:0;font-size:.8rem;color:var(--ink-soft);overflow-wrap:break-word}
.picker-controls{display:flex;gap:.5rem;flex-wrap:wrap;align-items:center}
.picker-feedback{margin:0;font-size:.8rem;color:var(--pine)}
.picker-feedback.is-error{color:var(--danger)}
.picker-hint{margin:0}
.image-picker.is-enhanced .picker-native{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.picker-remove{margin:.25rem 0 0;padding-top:.6rem;border-top:1px solid var(--line-soft)}
.picker-remove .btn{flex:0 0 auto}
@media(max-width:639px){.image-picker{grid-template-columns:5.5rem minmax(0,1fr);gap:.8rem}.picker-preview .ui-img,.picker-preview .picker-empty,.picker-preview [data-picker-preview]{width:5.5rem}.image-picker-wide .picker-preview .ui-img,.image-picker-wide .picker-preview .picker-empty,.image-picker-wide .picker-preview [data-picker-preview]{width:100%}}
.image-picker-inline{margin:0}
/* Image tile (x-image-picker variant="tile"): aspect-correct previews —
   portraits 3:4 cover (face-centered), logos 1:1 contain on white, hero 16:9
   cover. The FRAME owns the ratio so no source can stretch or distort. */
.image-tile{display:grid;gap:.55rem;align-content:start;min-width:0;border:1px solid var(--line);border-radius:var(--radius-sm);background:var(--card-solid);padding:.75rem}
.tile-preview{position:relative;aspect-ratio:1/1;border:1px solid var(--line-soft);border-radius:6px;overflow:hidden;background:#fff}
.tile-preview-wide{aspect-ratio:16/9;background:var(--paper-2)}
.tile-preview-portrait{aspect-ratio:3/4;background:var(--paper-2)}
.tile-preview img,.tile-preview .ui-img{position:absolute;inset:0;width:100%;height:100%}
.tile-preview img{object-fit:contain;background:#fff}
.tile-preview-portrait img,.tile-preview-portrait .ui-img-el{object-fit:cover;object-position:center top}
.tile-preview-wide img,.tile-preview-wide .ui-img-el{object-fit:cover;object-position:center}
.tile-preview .ui-img{background:#fff}
.tile-preview-portrait .ui-img{background:var(--paper-2)}
.tile-preview-wide .ui-img{background:var(--paper-2)}
.tile-preview.dragover{outline:3px solid var(--pine);outline-offset:-3px}
.tile-fallback{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:1.4rem;color:var(--pine);background:var(--paper-2)}
.tile-fallback[hidden]{display:none}
.tile-chip{position:absolute;top:.4rem;right:.4rem;font-size:.68rem;font-weight:700;border-radius:999px;padding:.12rem .55rem;border:1px solid var(--line);background:#fff;color:var(--ink-soft)}
.tile-title{font-size:.9rem;font-weight:700;margin:0;overflow-wrap:break-word}
.tile-sub{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.4em;color:var(--ink-soft);font-size:.8rem;margin:0}
.tile-actions{display:flex;gap:.4rem;align-items:center;flex-wrap:wrap}
.tile-actions .btn{flex:0 0 auto;min-width:0}
/* Simple tile (compact profile/logo pickers): preview + actions only. No
   title, filename, chip, or hint lines — the card owns its labels, so the
   tile column never outgrows the form column beside it. */
.image-tile-simple{gap:.5rem;padding:.6rem;box-sizing:border-box;max-width:100%;min-width:0}
/* Portrait tiles stack Replace/Remove full-width so narrow cards never leak.
   Both buttons share one geometry (height/font/radius) via .btn-small; only
   the outline tone differs (Replace = primary, Remove = neutral/danger). */
.profile-card .image-tile-simple,.leader-card .image-tile-simple{display:flex;flex-direction:column;width:100%;box-sizing:border-box;overflow:hidden}
.profile-card .image-tile-simple .tile-actions,.leader-card .image-tile-simple .tile-actions{display:grid;grid-template-columns:1fr;gap:8px;width:100%;box-sizing:border-box;flex-wrap:nowrap}
.profile-card .image-tile-simple .tile-actions .btn,.leader-card .image-tile-simple .tile-actions .btn{min-width:0;width:100%;flex:1 1 auto;justify-content:center;align-items:center;min-height:var(--btn-min-height);font-size:.8rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding-left:.4rem;padding-right:.4rem;box-sizing:border-box}
.image-tile-simple .tile-text{display:grid;gap:.1rem;min-width:0;align-content:start}
.tile-progress{height:.4rem;border-radius:999px;background:var(--line-soft);overflow:hidden}
.tile-progress[hidden]{display:none}
.tile-progress>span{display:block;height:100%;width:35%;background:var(--pine)}
.tile-menu-wrap{position:relative;margin-left:auto}
.tile-menu{position:absolute;right:0;top:calc(100% + .25rem);z-index:10;min-width:9rem;background:#fff;border:1px solid var(--line);border-radius:6px;box-shadow:var(--shadow-sm);padding:.25rem}
.tile-menu[hidden]{display:none}
.tile-menu button{display:block;width:100%;text-align:left;background:none;border:0;font:inherit;font-size:.82rem;padding:.5rem .6rem;border-radius:4px;cursor:pointer;color:var(--danger)}
/* Native file input is always visually hidden (one Replace button only) —
   keyboard + no-JS users still reach it via the associated label. */
.image-tile .picker-native,.image-picker .picker-native{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
/* Logo grid: compact uniform cards, 2 per row on desktop, 1 on phones. */
.logo-grid{display:grid;gap:.85rem;grid-template-columns:minmax(0,1fr);align-items:start}
@media(min-width:768px){.logo-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tile-body{display:grid;gap:.35rem;min-width:0;align-content:start}
/* Compact logo tile: square preview + names on one row, Replace/Remove share
   a single action row below. Uniform height comes from content, never fixed. */
.image-tile.logo-compact{display:grid;grid-template-columns:4.5rem minmax(0,1fr);gap:.6rem .9rem;align-items:center}
.image-tile.logo-compact .tile-preview{width:4.5rem;height:4.5rem;flex:none;aspect-ratio:1/1;border-radius:6px}
.image-tile.logo-compact .tile-body,.image-tile.logo-compact .tile-text{min-width:0;align-self:center;display:grid;gap:.1rem;align-content:start}
.image-tile.logo-compact .tile-text:empty{display:none}
.image-tile.logo-compact .tile-title{font-size:.9rem}
.image-tile.logo-compact .tile-sub{min-height:0;-webkit-line-clamp:2;font-size:.78rem}
.image-tile.logo-compact .tile-actions{grid-column:1/-1;display:grid;grid-template-columns:1fr 1fr;gap:8px;justify-content:stretch;border-top:1px solid var(--line-soft);padding-top:.55rem;margin:0;box-sizing:border-box}
.image-tile.logo-compact .tile-actions .btn{min-width:0;width:100%;flex:1 1 auto;justify-content:center;align-items:center;min-height:var(--btn-min-height);font-size:.8rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;box-sizing:border-box}
@media(max-width:480px){.image-tile.logo-compact .tile-actions{grid-template-columns:1fr}}
/* Collapsed advanced row (optional hero background). */
details.advanced{border:1px solid var(--line);border-radius:var(--radius-sm);padding:.75rem 1rem;background:var(--card-solid)}
details.advanced summary{cursor:pointer;font-weight:700;font-size:.88rem}
.hero-row{display:grid;gap:.75rem;grid-template-columns:minmax(0,1fr);max-width:34rem}
.hero-preview{position:relative;aspect-ratio:16/9;border:1px solid var(--line-soft);border-radius:6px;overflow:hidden;background:var(--paper-2)}
.hero-preview img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center}
/* Profile grids (leadership + committee members): all cards visible at once —
   2 columns on desktop, 1 on mobile. Portrait left, editable fields right,
   top-aligned; cards size to content with no fixed heights. */
.profile-grid,.leader-grid-4{display:grid;gap:var(--card-gap);grid-template-columns:minmax(0,1fr);align-items:start}
@media(min-width:900px){.profile-grid,.leader-grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}}
.profile-card,.leader-card{display:grid;gap:16px;grid-template-columns:10rem minmax(0,1fr);align-items:start;background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--card-radius);padding:.9rem;min-width:0;max-width:100%;box-sizing:border-box;overflow:hidden}
.profile-card .image-tile,.leader-card .image-tile{padding:.55rem;box-sizing:border-box;max-width:100%;min-width:0}
.profile-card .tile-preview-portrait,.leader-card .tile-preview-portrait{width:100%;max-width:100%}
.profile-card-fields,.leader-card-fields{display:grid;gap:.7rem;min-width:0;align-content:start}
.profile-card-fields .field,.leader-card-fields .field{margin-bottom:0}
.profile-card-head{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.1rem}
.members-subhead{font-family:var(--font-display);font-size:1.02rem;font-weight:500;margin:1.1rem 0 -.2rem}
.member-order-help{margin:-.2rem 0 0;color:var(--ink-soft);font-size:.76rem;line-height:1.45}
@media(max-width:899px){.profile-grid,.leader-grid-4{grid-template-columns:minmax(0,1fr)}}
@media(max-width:480px){.profile-card,.leader-card{grid-template-columns:7rem minmax(0,1fr);gap:.75rem;padding:.75rem;box-sizing:border-box}}
/* Committee member cards: head is distinguished by badge, not a section. */
.member-grid{display:grid;gap:var(--card-gap);grid-template-columns:minmax(0,1fr);align-items:start;padding-bottom:1.5rem;box-sizing:border-box}
.member-grid [data-member-empty-state]{grid-column:1/-1}
.member-order-controls{display:flex;align-items:center;flex-wrap:wrap;gap:.35rem;min-width:0;margin-top:.15rem}
.member-order-position{margin-right:auto;color:var(--ink-soft);font-size:.72rem;font-weight:600;font-variant-numeric:tabular-nums}
.member-order-button{min-height:44px;white-space:nowrap}
.member-drag-handle{display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;padding:.3rem;border:1px solid var(--line);border-radius:var(--radius-sm);background:var(--surface-raised);color:var(--ink-soft);font-size:1.15rem;cursor:grab;touch-action:none}
.member-drag-handle:active{cursor:grabbing}
.member-drag-handle:focus-visible,.member-order-button:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.member-grid [data-member-card].is-dragging{opacity:.5;border-color:var(--pine)}
@media(min-width:900px){.member-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:899px){.member-grid{grid-template-columns:minmax(0,1fr)}}
.member-card-remove{display:flex;margin-top:.1rem}
.member-card-remove .btn{flex:0 0 auto}
/* Editor section header: title left, primary action right. */
.section-head-row{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap}
.section-head-row .btn{flex:none}
/* Sticky save bar: in-flow sticky footer with solid background + top border so
   member cards scroll beneath cleanly. Content gets bottom padding (see
   .member-grid padding-bottom) equal to footer height + spacing. */
.editor-savebar{position:sticky;bottom:0;z-index:20;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-top:1.25rem;padding:.75rem 0;background:var(--paper);border-top:1px solid var(--line);box-sizing:border-box}
.admin-committee-edit .ui-connected__panels{padding-bottom:calc(24px + 1.5rem)}
.savebar-status{margin:0;font-size:.8rem;font-weight:600;color:var(--pine)}
.savebar-copy{margin:0;color:var(--ink-soft);font-size:.72rem;line-height:1.4}
.savebar-status[hidden]{display:none}
.savebar-actions{display:flex;gap:.6rem;flex-wrap:wrap;margin-left:auto}
/* Partial-navigation swap state. */
.wrap.is-swapping{opacity:.55}
.wrap{transition:opacity .15s ease}
@media(prefers-reduced-motion:reduce){.wrap{transition:none}}
.member-form-section{border-top:1px solid var(--line-soft);padding-top:1.25rem;margin-top:1.25rem}
.member-form-section:first-of-type{border-top:0;padding-top:0;margin-top:0}
.member-form-section-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem}
.member-form-section-head h3{font-family:var(--font-display);font-size:1.05rem;font-weight:500;margin:.2rem 0 0}
.member-form-section-head .muted{max-width:18rem;text-align:right}
.member-assignment-row{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) auto;gap:.75rem;align-items:start;margin-top:.75rem;padding:.9rem;background:var(--surface);border:1px solid var(--line-soft);border-radius:var(--radius-sm)}
.member-assignment-row .field{margin:0}
.member-assignment-row .btn{align-self:end}
.member-assignment-row>[data-assignment-removal-status]{grid-column:1/-1;margin:0}
.member-assignment-row>[data-assignment-removal-status][hidden]{display:none}
#addMemberAssignment{margin-top:.75rem}
.position-other{display:grid;gap:.375rem;margin-top:.6rem}
.position-other[hidden]{display:none}
.member-photo-editor{display:grid;gap:.75rem}
.member-photo-remove{display:inline-flex;align-items:center;gap:.5rem;font-weight:400;margin:0}
.member-danger-section{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-top:1.5rem;padding:1rem 0 0;border-top:1px solid var(--danger);color:var(--danger)}
.member-danger-section h3{font-family:var(--font-display);font-size:1.05rem;font-weight:500;margin:.2rem 0}
.member-danger-section .muted{color:var(--ink-soft)}
.member-danger-section form{flex:none}
@media(max-width:639px){.member-form-section-head{display:block}.member-form-section-head .muted{text-align:left;margin-top:.35rem}.member-assignment-row{grid-template-columns:1fr}.member-assignment-row .btn{width:100%}.member-danger-section{display:block}.member-danger-section form{margin-top:.75rem}.member-danger-section .btn{width:100%}}
.branding-slide-list{list-style:none;display:grid;gap:.35rem;margin:.75rem 0 0;font-size:.85rem}
.branding-slide-list strong{color:var(--pine)}
.branding-slide-list code{font-size:.78rem}
/* CMS + editor tabs: legacy class names map to the connected strip so existing
   data-editor-tabs markup merges without a rewrite. New code uses
   .ui-connected__tabs/.ui-connected__tab directly (see x-ui.tabs/x-ui.tab). */
.cms-nav{display:flex;gap:.25rem;overflow-x:auto;overscroll-behavior-x:contain;overscroll-behavior-y:auto;scrollbar-width:none;margin:0;padding:.5rem .75rem 0;background:var(--paper-2);border-bottom:1px solid var(--line);touch-action:pan-x pan-y}
.cms-nav::-webkit-scrollbar{display:none}
.cms-nav-tab{flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;min-height:2.75rem;margin:0 0 -1px;padding:.6rem 1rem;border:1px solid transparent;border-bottom:0;border-radius:8px 8px 0 0;background:transparent;color:var(--ink-soft);font:inherit;font-size:.85rem;font-weight:600;cursor:pointer;white-space:nowrap}
.cms-nav-tab:hover{color:var(--pine);background:rgba(30,78,60,.06)}
.cms-nav-tab.is-active,.cms-nav-tab[aria-selected=true]{background:var(--card-bg);border-color:var(--line);border-bottom:1px solid var(--card-bg);color:var(--pine);font-weight:700}
.cms-nav-tab:focus-visible{outline:2px solid var(--pine);outline-offset:-2px}
[data-editor-panel][hidden]{display:none}
/* Root-cause guard: author display rules below must never override [hidden].
   #cms-panels>section{display:grid} (ID specificity) used to beat the UA
   [hidden]{display:none}, showing every section at once. */
#cms-panels [hidden],#committee-editor-panels [hidden]{display:none!important}
/* Unsaved-changes dot on tabs with edits (set by editor-tabs.js). */
.cms-nav-tab .dirty-dot,.ui-connected__tab .dirty-dot{display:none;color:var(--danger);margin-left:.35rem}
.cms-nav-tab.has-edits .dirty-dot,.ui-connected__tab.has-edits .dirty-dot{display:inline}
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
th{font-size:.75rem;color:var(--ink-soft);font-weight:600;text-align:left;padding:.6rem var(--table-cell-x);border-bottom:1px solid var(--ink)}
td{padding:var(--table-cell-y) var(--table-cell-x);border-top:1px solid var(--line);vertical-align:top;background:var(--card)}
tr:first-child td{border-top:0}
.pill{display:inline-block;font-size:.75rem;border-radius:62.5rem;padding:.2rem .7rem;border:1px solid var(--line);color:var(--ink-soft);background:var(--card)}
.pill-published{border-color:var(--status-success-text);color:var(--status-success-text);background:var(--status-success-bg)}
.pill-changed{border-color:var(--status-pending-text);color:var(--status-pending-text);background:var(--status-pending-bg)}
.pill-danger{border-color:var(--status-danger-text);color:var(--status-danger-text);background:var(--status-danger-bg)}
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
.sidebar{position:fixed;top:0;left:0;bottom:0;z-index:120;width:min(16rem,85vw);display:flex;flex-direction:column;align-items:stretch;overflow:hidden;background:var(--paper-2);border-right:1px solid var(--line);transform:translateX(-105%);transition:transform .2s ease}
html.sidebar-open .sidebar{transform:none}
.sidebar-backdrop{position:fixed;inset:0;z-index:110;background:rgba(18,31,26,.55);opacity:0;transition:opacity .2s ease}
html.sidebar-open .sidebar-backdrop{opacity:1}
.sidebar-backdrop[hidden]{display:none}
.sidebar-head{height:var(--topbar-height);flex:0 0 var(--topbar-height);display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(185,173,149,.65);padding:0 .8rem 0 1rem;transition:padding var(--rail-duration) var(--ease-rail)}
.sidebar .brand{position:relative;display:flex;align-items:center;gap:.65rem;min-width:0;font-weight:600}
.sidebar .brand .ui-img{width:2.25rem;height:2.25rem;flex:0 0 2.25rem;transition:width var(--rail-duration) var(--ease-rail),height var(--rail-duration) var(--ease-rail),flex-basis var(--rail-duration) var(--ease-rail)}
.sidebar .brand .ui-img-el{width:100%;height:100%;object-fit:contain}
.sidebar .brand-copy{display:block;min-width:0;line-height:1.15}
.sidebar .brand-full{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:.86rem;letter-spacing:.01em}
.sidebar .brand-role{display:block;color:var(--ink-soft);font-size:.65rem;font-weight:500;margin-top:.18rem;text-transform:uppercase;letter-spacing:.07em}
.sidebar-close{width:44px;height:44px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:0;border-radius:4px;background:transparent;color:var(--ink-soft);cursor:pointer}
.sidebar-close:hover{background:rgba(30,78,60,.07);color:var(--pine)}
.sidebar-close .icon{width:1rem;height:1rem}
.nav-badge{margin-left:auto;min-width:1.25rem;font-size:.64rem;font-weight:700;line-height:1;background:var(--danger);color:#fff;border-radius:62.5rem;padding:.23rem .4rem;text-align:center;transition:padding .3s ease,font-size .3s ease,margin .3s ease}
.sidebar .side-link.active .nav-badge{background:var(--pine);color:#fff}
.main{flex:1;min-width:0;min-height:100svh;overflow-x:clip}
/* Collapsible sidebar: icon-only rail on desktop, drawer on mobile (see public/js/sidebar.js) */
.rail-tip{position:fixed;z-index:200;background:var(--ink);color:var(--paper);font-size:.72rem;font-weight:500;line-height:1.4;padding:.32rem .55rem;border-radius:4px;white-space:nowrap;pointer-events:none;box-shadow:var(--shadow-sm)}
.rail-tip[hidden]{display:none}
@media(min-width:1024px){
 .layout{flex-direction:row;align-items:flex-start}
 .sidebar{position:sticky;top:0;height:100svh;min-height:100svh;transform:none;width:var(--sidebar-width);flex:none;transition:width var(--rail-duration) var(--ease-rail)}
 .sidebar-close{display:none}
 html.sidebar-collapsed .sidebar{width:var(--sidebar-collapsed-width);align-items:center}
 html.sidebar-collapsed .sidebar-head{width:100%;justify-content:center;padding:0}
 html.sidebar-collapsed .sidebar .side-label,html.sidebar-collapsed .sidebar .brand-copy{position:absolute;opacity:0;visibility:hidden;transform:translateX(-.35rem);transition-delay:0s}
 html.sidebar-collapsed .sidebar .brand{justify-content:center}
 html.sidebar-collapsed .sidebar .brand .ui-img{width:2rem;height:2rem;flex-basis:2rem}
 html.sidebar-collapsed .sidebar nav.side-links{width:100%;align-items:center;padding:.25rem .5rem .75rem;gap:.2rem}
 html.sidebar-collapsed .sidebar .nav-section-label{display:none}
 html.sidebar-collapsed .sidebar .side-link{width:44px;height:44px;min-height:44px;padding:0;justify-content:center;border-radius:5px}
 html.sidebar-collapsed .sidebar .side-link.active::before{left:0;top:.55rem;bottom:.55rem}
 html.sidebar-collapsed .sidebar .nav-badge{position:absolute;top:1px;right:1px;margin:0;font-size:.56rem;padding:.14rem .3rem;min-width:1rem}
 html.sidebar-collapsed .sidebar .sidebar-bottom{width:100%;padding:.55rem .5rem}
 html.sidebar-collapsed .sidebar .sidebar-bottom form{display:flex;justify-content:center}
 html.sidebar-collapsed .sidebar-bottom .side-link{width:2.65rem;margin:0 auto}
 html.sidebar-collapsed .sidebar-foot{display:none}
}
body.drawer-locked{overflow:hidden}
@media(min-width:1024px){.sidebar-backdrop{display:none}}
@media(prefers-reduced-motion:reduce){
 .btn,.icon-btn,.profile-chip,.menu-item,.filter-eye,.notify-close,.notify-action,.notif-panel,.sidebar-backdrop{transition:none!important}
 .btn:not(:disabled):active,.icon-btn:active,.profile-chip:active,.menu-item:active,.filter-eye:active,.notify-close:active,.notify-action:active{transform:none}
}
@media(max-width:767px){
 .topbar-main{padding:0 .65rem;gap:.5rem}
 .topbar-left,.topbar-right{gap:.35rem}
 .topbar-section,.topbar-committee label{display:none}
 .topbar-context{max-width:6.75rem}
 .topbar-workspace{padding-right:.4rem}
 .topbar-committee select{min-width:4rem;padding-left:.45rem}
}
@media(max-width:374px){.topbar-context{max-width:4.5rem}.topbar-workspace{border-right:0;padding-right:0}}
.member-row-form{display:grid;gap:.75rem;grid-template-columns:1fr;border-top:1px solid var(--line);padding:1rem 0;box-sizing:border-box;min-width:0;overflow:visible}
@media(min-width:768px){.member-row-form{grid-template-columns:2fr 2fr 1fr auto;align-items:end}}
/* Navigation rows use one shared header and aligned label, target, and action columns. */
.nav-grid-header{display:none}
@media(min-width:640px){.nav-grid-header{display:grid;grid-template-columns:1fr 1fr auto;gap:.75rem;color:var(--ink-soft);font-size:.7rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase}}
.member-row-form--nav{grid-template-columns:1fr;border-top:1px solid var(--line)}
@media(min-width:640px){.member-row-form--nav{grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto;align-items:center}}
.member-row-form--nav .field{min-width:0}
.member-row-form--nav [data-nav-custom-url][hidden]{display:none!important}
.nav-row-tools{display:flex;align-items:center;flex-wrap:wrap;gap:.25rem;min-width:0}
.nav-row-position{margin-right:auto;color:var(--ink-soft);font-size:.68rem;font-weight:600;white-space:nowrap}
.nav-order-button{min-height:44px;padding:.35rem .5rem;white-space:nowrap}
.nav-drag-handle{display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;padding:.3rem;border:1px solid var(--line);border-radius:var(--radius-sm);background:var(--surface-raised);color:var(--ink-soft);font-size:1.15rem;cursor:grab;touch-action:none}
.nav-drag-handle:active{cursor:grabbing}
.nav-drag-handle:focus-visible,.nav-order-button:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.member-row-form--nav.is-dragging{opacity:.5;border-color:var(--pine)}
@media(max-width:639px){.nav-row-tools{justify-content:flex-start}.nav-row-position{flex:1 0 100%}.member-row-form--nav .nav-row-remove{min-height:44px}}
.nav-add-row{display:flex;justify-content:flex-start;margin-top:.75rem}
img{max-width:100%}
/* Centered auth screen: one card holds all login content */
.auth-wrap{min-height:100svh;display:flex;flex-direction:column}
.auth-back-header{display:flex}
.auth-back{align-self:flex-start;margin:1rem 0 0 1rem;font-size:.875rem;color:var(--ink-soft);text-decoration:none}
.auth-back:hover{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.auth-page{flex:1;display:flex;align-items:center;justify-content:center;padding:1.5rem 1rem 2rem}
.auth-card{width:min(100%,27.5rem);background:var(--card);border:1px solid var(--line);border-radius:var(--radius-lg);padding:1.75rem 1.5rem;text-align:center}
@media(min-width:640px){.auth-page{padding:2rem 1.5rem 3rem}.auth-card{padding:2.25rem 2rem}}
.auth-brand{display:flex;flex-direction:column;align-items:center;gap:.6rem;font-weight:600;text-align:center}
.auth-brand .ui-img{width:112px;height:112px}
.auth-brand .ui-img-el{width:112px;height:112px;object-fit:contain}
.auth-brand-text{line-height:1.3}
@media(max-width:639px){.auth-brand .ui-img{width:96px;height:96px}.auth-brand .ui-img-el{width:96px;height:96px}}
.auth-brand-link{display:inline-block;text-decoration:none;color:inherit;border-radius:var(--radius-md)}
.auth-card h1{margin-top:1rem}
.auth-context{margin-top:.4rem;color:var(--ink-soft);font-size:.84rem;line-height:1.45}
.auth-card .muted{margin-top:.35rem}
.auth-card form{margin-top:1.25rem;text-align:left}
.auth-card input{border-radius:var(--radius-md)}
.auth-password-control{position:relative}
.auth-password-control input{padding-right:7rem}
.auth-password-toggle{position:absolute;top:50%;right:.5rem;transform:translateY(-50%);min-height:2.75rem;padding:.35rem .55rem;border:0;border-radius:var(--radius-sm);background:transparent;color:var(--pine);font:inherit;font-size:.8rem;font-weight:600;cursor:pointer}
.auth-password-toggle:hover{text-decoration:underline;text-underline-offset:3px}
.auth-password-toggle:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.auth-card .btn{border-radius:var(--radius-md)}
.auth-card input:focus-visible{border-radius:var(--radius-md)}
.auth-card .btn:focus-visible,.auth-brand-link:focus-visible{border-radius:var(--radius-md)}
.auth-stack{display:grid;gap:.75rem;margin-top:1.25rem}
.auth-stack .btn{width:100%;justify-content:center;box-sizing:border-box;min-height:3rem}
.auth-divider{display:flex;align-items:center;gap:.75rem;color:var(--ink-soft);font-size:.8rem;margin:1rem 0 0}
.auth-divider::before,.auth-divider::after{content:"";height:1px;background:var(--line);flex:1}
/* Local demo shortcuts: identifier-only one-click sign-in, never rendered
   unless the app runs locally with the explicit flag (see Blade gate). */
.demo-login{margin-top:1rem;text-align:left}
.demo-login-note{font-size:.78rem;color:var(--ink-soft);line-height:1.5;margin:0 0 .75rem}
.demo-login-group{font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-soft);margin:.9rem 0 .4rem}
.demo-login-list{list-style:none;margin:0;padding:0;display:grid;gap:.4rem}
.demo-login-user{display:flex;align-items:center;gap:.65rem;width:100%;padding:.5rem .6rem;background:var(--paper-2);border:1px solid var(--line);border-radius:var(--radius-md);font:inherit;color:inherit;cursor:pointer;text-align:left;min-height:44px}
.demo-login-user:hover{border-color:var(--pine)}
.demo-login-avatar{flex:none;display:inline-flex;align-items:center;justify-content:center;width:2rem;height:2rem;border-radius:50%;background:var(--pine);color:#fff;font-size:.72rem;font-weight:700;letter-spacing:.02em}
.demo-login-identity{display:grid;gap:.05rem;min-width:0}
.demo-login-identity strong{font-size:.82rem;line-height:1.3}
.demo-login-identity span{font-size:.72rem;color:var(--ink-soft);line-height:1.3}
@media(prefers-reduced-motion:reduce){
*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
.uim-modal-backdrop,.uim-modal-panel{transition:none!important}
.uim-modal-panel{transform:none!important}
.sidebar{transition:none!important}
}
/* Admin redesign: dense operations desk treatment. The existing tokens stay
   authoritative; these rules only change composition within redesigned pages. */
.admin-redesign{--admin-gap:1rem}
.admin-redesign .page-title{font-size:var(--fs-page-title);line-height:var(--leading-page-title);letter-spacing:-.02em}
.admin-redesign>.card,.admin-redesign .dashboard-work-card{border-radius:var(--radius-md);padding:1.1rem 1.2rem;box-shadow:0 1px 0 rgba(30,78,60,.04)}
.admin-redesign .card-header{padding-bottom:.75rem;border-bottom:1px solid var(--line-soft)}
.admin-redesign .card-header h2{font-size:var(--fs-section-title);line-height:var(--leading-section-title)}
.admin-redesign .empty{padding:1rem 1.1rem;border-radius:var(--card-radius);font-size:.82rem}
.admin-redesign .empty p:first-child{margin-bottom:.35rem}
.admin-redesign .empty .icon{width:1.2rem;height:1.2rem}
@media(max-width:1279px){.admin-pending-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.admin-dashboard .stat-tile{padding:.85rem 1rem;border-radius:var(--card-radius);box-shadow:none;background:var(--surface-raised)}
.admin-dashboard .stat-tile strong{font-size:1.65rem}
.admin-dashboard .stat-tile span{font-size:.76rem;line-height:1.3}
.admin-dashboard .dashboard-work-card{margin:0 0 1rem}
.admin-dashboard .dashboard-two-column{gap:1rem}
.admin-dashboard .dashboard-two-column>.card{margin:0}
.admin-dashboard .admin-pending-grid{margin-top:.8rem;gap:.875rem}
.admin-dashboard .pending-tile{padding:.75rem .85rem;border-radius:var(--card-radius);background:var(--paper-2)}
.admin-dashboard .pending-tile strong{font-size:1.3rem}
.admin-dashboard .dashboard-publishing .table-scroll{margin-top:.75rem}
.admin-dashboard .table-scroll table{min-width:0}
.admin-dashboard table th,.admin-dashboard table td{padding:.6rem .55rem}
.analytics-period-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.35rem 1rem;margin:-.25rem 0 .2rem}
.analytics-period{margin:0;color:var(--ink-soft);font-size:.82rem}
.analytics-period strong{color:var(--ink);font-weight:600}
.analytics-period-row .analytics-alert-chip{margin-left:auto;flex:0 0 auto}
.analytics-filter-form{margin:0}
.topbar-contextual>.analytics-topbar-filter .filter-grid{grid-template-columns:minmax(0,1fr)}
.analytics-period-presets{display:grid;grid-template-columns:repeat(3,max-content);align-items:center;gap:0 .6rem;margin-top:.55rem;padding-top:.45rem;border-top:1px solid var(--line-soft);color:var(--ink-soft);font-size:.7rem}
.analytics-period-presets span{grid-column:1/-1;font-weight:600}
.analytics-period-presets a{display:inline-flex;align-items:center;min-height:44px;padding:0 .1rem;color:var(--pine);font-size:.72rem;white-space:nowrap;text-underline-offset:3px}
.analytics-period-presets a:focus-visible{outline:2px solid var(--pine);outline-offset:2px;border-radius:2px}
.analytics-alert-chips{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.75rem}
.analytics-alert-chip{display:inline-flex;align-items:center;gap:.35rem;padding:.35rem .6rem;border:1px solid var(--line);border-radius:999px;background:var(--surface-raised);color:var(--ink);font-size:.74rem}
.analytics-alert-chip .icon{width:.9rem;height:.9rem}
.analytics-alert-chip.is-pending{border-color:var(--status-pending-text);background:var(--status-pending-bg);color:var(--status-pending-text)}
.analytics-alert-chip.is-info{border-color:var(--status-info-text);background:var(--status-info-bg);color:var(--status-info-text)}
.analytics-chart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--card-gap);min-width:0}
.analytics-chart-grid>.card{min-width:0;margin:0}
.ui-connected__panels #analytics-panels{min-width:0}
.ui-connected__panels [data-editor-panel="requests"],.ui-connected__panels [data-editor-panel="documents"],.ui-connected__panels [data-editor-panel="guest-cads"],.ui-connected__panels [data-editor-panel="access"]{display:grid;gap:var(--card-gap);align-content:start;min-width:0}
.admin-analytics .ui-connected__panels [data-editor-panel][hidden]{display:none!important}
.metric-chart{display:block;min-width:0;margin:.25rem 0 0}
.metric-chart-columns{display:grid;grid-template-columns:repeat(auto-fit,minmax(2.9rem,1fr));align-items:end;gap:.75rem .4rem;min-width:0;min-height:11rem;padding:.5rem .1rem .25rem}
.metric-chart-column{display:grid;grid-template-rows:auto 7.5rem auto;justify-items:center;align-items:end;gap:.3rem;min-width:0;text-align:center}
.metric-chart-column>strong{font-size:.7rem;font-variant-numeric:tabular-nums}
.metric-chart-column-track{display:flex;align-items:flex-end;width:min(100%,1.8rem);height:100%;overflow:hidden;border-radius:3px 3px 0 0;background:var(--paper-2)}
.metric-chart-column-track i{display:block;width:100%;min-height:2px;border-radius:3px 3px 0 0;background:var(--status-info-text)}
.metric-chart-label{max-width:100%;color:var(--ink-soft);font-size:.62rem;overflow-wrap:break-word}
.metric-chart-list{display:grid;gap:.55rem;margin:.2rem 0 0;padding:0;list-style:none}
.metric-chart-list li{display:grid;grid-template-columns:minmax(5rem,8rem) minmax(0,1fr) auto;gap:.5rem;align-items:center;min-width:0}
.metric-chart-row-label{min-width:0;color:var(--ink-soft);font-size:.74rem;overflow-wrap:break-word}
.metric-chart-track{display:block;height:.65rem;overflow:hidden;border-radius:999px;background:var(--paper-2)}
.metric-chart-track i{display:block;height:100%;min-width:2px;border-radius:inherit;background:var(--status-info-text)}
.metric-chart-track i.is-pending{background:var(--status-pending-text)}
.metric-chart-track i.is-success{background:var(--status-success-text)}
.metric-chart-track i.is-danger{background:var(--status-danger-text)}
.metric-chart-track i.is-neutral{background:var(--status-neutral-text)}
.metric-chart-list li>strong{display:flex;gap:.35rem;justify-content:flex-end;min-width:2.4rem;font-size:.76rem;font-variant-numeric:tabular-nums}
.metric-chart-percent{color:var(--ink-soft);font-size:.68rem;font-weight:500}
.metric-chart-list--steps{counter-reset:metric-step}
.metric-chart-list--steps li{grid-template-columns:1.6rem minmax(5rem,8rem) minmax(0,1fr) auto}
.metric-chart-step-number{display:grid;place-items:center;width:1.4rem;height:1.4rem;border:1px solid var(--line);border-radius:50%;color:var(--ink-soft);font-size:.66rem;font-variant-numeric:tabular-nums}
.metric-chart-stack{display:flex;width:100%;height:.85rem;overflow:hidden;border-radius:999px;background:var(--paper-2)}
.metric-chart-stack>span{display:block;min-width:2px;height:100%;background:var(--status-neutral-text)}
.metric-chart-stack .is-pending,.metric-chart-legend i.is-pending{background:var(--status-pending-text)}
.metric-chart-stack .is-info,.metric-chart-legend i.is-info{background:var(--status-info-text)}
.metric-chart-stack .is-success,.metric-chart-legend i.is-success{background:var(--status-success-text)}
.metric-chart-stack .is-danger,.metric-chart-legend i.is-danger{background:var(--status-danger-text)}
.metric-chart-stack .is-neutral,.metric-chart-legend i.is-neutral{background:var(--status-neutral-text)}
.metric-chart-legend{display:flex;flex-wrap:wrap;gap:.4rem .85rem;margin:.65rem 0 0;padding:0;list-style:none}
.metric-chart-legend li{display:flex;align-items:center;gap:.3rem;color:var(--ink-soft);font-size:.7rem}
.metric-chart-legend i{width:.55rem;height:.55rem;border-radius:2px;background:var(--status-neutral-text)}
.metric-chart-legend strong{color:var(--ink);font-variant-numeric:tabular-nums}
.metric-chart-stacked-rows{display:grid;gap:.85rem}
.metric-chart-row{display:grid;grid-template-columns:3rem minmax(0,1fr);gap:.35rem .65rem;align-items:center;min-width:0}
.metric-chart-row>.metric-chart-row-label{font-weight:600;color:var(--ink)}
.metric-chart-row-values{grid-column:2;display:flex;flex-wrap:wrap;gap:.15rem .6rem;color:var(--ink-soft);font-size:.65rem}
.metric-chart-stacked-rows--compact{gap:.35rem}
.analytics-workload-toggle{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-height:44px;width:max-content;padding:0 .65rem;border:1px solid var(--line);border-radius:5px;background:var(--paper);color:var(--pine);font:inherit;font-size:.78rem;font-weight:600;cursor:pointer}
.analytics-workload-toggle[aria-pressed="true"]{background:var(--paper-2)}
.analytics-workload-toggle:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.analytics-workload-toggle .icon{width:1rem;height:1rem}
.metric-chart-workload-empty{margin:.35rem 0;color:var(--ink-soft);font-size:.8rem}
.metric-chart-workload-list{display:grid;gap:.2rem;min-width:0}
.metric-chart-workload-row{display:grid;grid-template-columns:minmax(8rem,12rem) minmax(4rem,1fr) auto;gap:.5rem;align-items:center;min-width:0;min-height:40px}
.metric-chart-workload-row[hidden]{display:none!important}
.metric-chart-workload-name{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--ink);font-size:.78rem}
.metric-chart-workload-stack{display:flex;width:100%;height:.5rem;overflow:hidden;border-radius:999px;background:var(--paper-2)}
.metric-chart-workload-stack>span{display:block;min-width:2px;height:100%;background:var(--status-neutral-text)}
.metric-chart-workload-stack .is-pending,.metric-chart-workload-counts li.is-pending::before{background:var(--status-pending-text)}
.metric-chart-workload-stack .is-info,.metric-chart-workload-counts li.is-info::before{background:var(--status-info-text)}
.metric-chart-workload-stack .is-success,.metric-chart-workload-counts li.is-success::before{background:var(--status-success-text)}
.metric-chart-workload-stack .is-danger,.metric-chart-workload-counts li.is-danger::before{background:var(--status-danger-text)}
.metric-chart-workload-stack .is-neutral,.metric-chart-workload-counts li.is-neutral::before{background:var(--status-neutral-text)}
.metric-chart-workload-counts{display:flex;align-items:center;justify-content:flex-end;gap:.22rem;margin:0;padding:0;list-style:none}
.metric-chart-workload-counts li:not(.visually-hidden){display:inline-flex;align-items:center;gap:.2rem;padding:.15rem .3rem;border:1px solid var(--line-soft);border-radius:999px;background:var(--surface-raised);font-size:.65rem;font-variant-numeric:tabular-nums;white-space:nowrap}
.metric-chart-workload-counts li::before{width:.38rem;height:.38rem;flex:none;border-radius:50%;content:""}
.metric-chart-workload-row--inactive{grid-template-columns:minmax(8rem,12rem) 1fr;color:var(--ink-soft);font-size:.78rem}
@media(max-width:700px){.metric-chart-workload-row{grid-template-columns:minmax(5.5rem,7rem) minmax(2rem,.45fr) minmax(7rem,1fr);gap:.35rem}.metric-chart-workload-counts{gap:.12rem}.metric-chart-workload-counts li:not(.visually-hidden){gap:.12rem;padding:.13rem .2rem;font-size:.6rem}}
.metric-chart-table{margin-top:.75rem;border-top:1px solid var(--line-soft);padding-top:.5rem}
.metric-chart:has(>.metric-chart-table[open])>:not(.metric-chart-table){display:none}
.metric-chart-table .metric-chart-show-visual,.metric-chart-table[open] .metric-chart-show-table{display:none}
.metric-chart-table[open] .metric-chart-show-visual{display:inline}
.metric-chart-table>summary{display:inline-flex;align-items:center;min-height:44px;color:var(--pine);font-size:.78rem;font-weight:600;cursor:pointer}
.metric-chart-table>summary:focus-visible{outline:2px solid var(--pine);outline-offset:2px;border-radius:2px}
.metric-chart-table .table-scroll{margin-top:.25rem}
.metric-chart-table table{min-width:0}
.metric-chart-table th,.metric-chart-table td{font-size:.78rem}
.admin-analytics .table-scroll table{min-width:0}
.admin-documents .card:first-of-type,.admin-requests .card:first-of-type,.admin-submissions .card:first-of-type,.admin-members .card:first-of-type{background:var(--surface-raised);padding:1rem 1.1rem}
.admin-documents .document-results,.admin-requests .request-results,.admin-submissions .request-results{margin-top:.1rem}
.admin-documents .document-list-head,.admin-requests .document-list-head,.admin-submissions .document-list-head{padding:.2rem 0 .65rem;border-bottom:1px solid var(--line)}
.admin-documents .document-card,.admin-requests .document-card,.admin-submissions .document-card{border-radius:var(--radius-md);background:var(--surface-raised);padding:.9rem;box-shadow:0 1px 0 rgba(30,78,60,.04)}
.admin-documents .document-card:hover,.admin-requests .document-card:hover,.admin-submissions .document-card:hover{transform:translateY(-1px);box-shadow:0 5px 16px rgba(30,78,60,.08)}
.admin-documents .document-actions,.admin-requests .document-actions,.admin-submissions .document-actions{gap:.35rem}
.admin-documents .document-actions .btn,.admin-requests .document-actions .btn,.admin-submissions .document-actions .btn{min-height:var(--btn-min-height)}
.admin-requests .request-card{border-left:3px solid var(--pine)}
.committee-type-badge,.scope-badge{display:inline-flex;align-items:center;min-height:1.45rem;padding:.12rem .45rem;border-radius:999px;font-size:.64rem;font-weight:700;letter-spacing:.04em}
.scope-adviser{background:rgba(30,78,60,.1);color:var(--pine)}
.scope-legacy{background:var(--paper-2);color:var(--ink-soft)}
.admin-committees .committee-table-scroll{max-width:100%;overflow-x:hidden}
.admin-committees .committee-table{width:100%;min-width:0;table-layout:fixed;margin:0}
.admin-committees .committee-table th,.admin-committees .committee-table td{padding:.7rem .55rem}
.admin-committees .committee-table th:first-child{width:4rem}
.admin-committees .committee-table th:nth-child(2){width:7rem}
.admin-committees .committee-table th:nth-child(4){width:9rem}
.admin-committees .committee-table th:nth-child(5){width:6rem}
.admin-committees .committee-table th:nth-child(6){width:8rem}
.admin-committees .committee-table th:last-child{width:5.5rem}
.admin-committees .committee-table td{overflow-wrap:break-word}
.admin-committees .committee-table .ui-img{display:block;width:2.75rem;height:2.75rem}
.admin-committees .committee-table-logo{width:100%;height:100%;object-fit:contain}
.committee-logo-fallback{display:inline-flex;align-items:center;justify-content:center;width:2.75rem;height:2.75rem;border-radius:var(--radius-sm);background:var(--paper-2);color:var(--pine);font-size:.7rem;font-weight:700}
.committee-table-name,.committee-table-description{display:block}
.committee-table-description{margin-top:.2rem;color:var(--ink-soft);font-size:.82rem}
.committee-table .committee-type-badge{margin:.1rem .2rem .1rem 0;letter-spacing:0;text-transform:none}
.committee-status-operational{background:rgba(30,78,60,.1);color:var(--pine)}
.committee-status-directory{background:var(--paper-2);color:var(--ink-soft)}
.committee-provisional{display:inline-flex;align-items:center;margin-top:.2rem;padding:.12rem .45rem;border:1px solid var(--status-pending-text);border-radius:999px;background:var(--status-pending-bg);color:var(--status-pending-text);font-size:.72rem;font-weight:600}
.admin-committees .committee-table .btn{min-height:44px;white-space:nowrap}
@media(max-width:1023px){
 .admin-committees .committee-table{display:block}
 .admin-committees .committee-table thead{display:none}
 .admin-committees .committee-table tbody,.admin-committees .committee-table tr,.admin-committees .committee-table td{display:block;width:100%}
 .admin-committees .committee-table tr{padding:.75rem 0;border-top:1px solid var(--line-soft)}
 .admin-committees .committee-table tr:first-child{border-top:0}
 .admin-committees .committee-table td{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding:.3rem 0;border:0;background:transparent}
 .admin-committees .committee-table td::before{content:attr(data-label);flex:0 0 6.5rem;color:var(--ink-soft);font-size:.68rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
 .admin-committees .committee-table td[data-label="Full name"]{display:block}
 .admin-committees .committee-table td[data-label="Full name"]::before{display:block;margin-bottom:.2rem}
 .admin-committees .committee-table td[data-label="Action"]{justify-content:flex-start}
 .admin-committees .committee-table td[data-label="Action"] .btn{margin-left:6.5rem}
 .admin-committees .committee-table .ui-img{flex:0 0 2.75rem}
}
.committee-logo-editor{display:grid;grid-template-columns:minmax(0,1fr);gap:.55rem;max-width:28rem;padding-bottom:1rem;border-bottom:1px solid var(--line-soft)}
.committee-logo-editor h3{margin:0;font-size:.92rem;font-weight:600}
.committee-logo-editor .image-tile{max-width:21rem}
.admin-committee-edit .savebar-note{margin:0;color:var(--ink-soft);font-size:.8rem}
.scope-executive{background:rgba(139,119,84,.14);color:#6f5730}
/* Members directory table: avatar + identity in the first column, badges in
   the second, one ghost Edit per row right-aligned. Long emails wrap only
   after @/. via <wbr> (never mid-address); the full address stays in the
   title tooltip. */
.admin-members .member-table{min-width:0}
.admin-members .member-table-member{display:flex;align-items:center;gap:.75rem;min-width:0}
.admin-members .member-table-identity{display:grid;gap:.1rem;min-width:0}
.admin-members .member-table-name{display:block}
.admin-members .member-table-email{display:block}
.admin-members .member-table-assignments{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center}
.member-quick-filters{display:flex;align-items:center;flex-wrap:wrap;gap:.4rem .55rem;margin-top:-.15rem}
.member-quick-filters-label{color:var(--ink-soft);font-size:.72rem;font-weight:600}
.member-position-filter-chip{display:inline-flex;align-items:center;gap:.35rem;min-height:44px;padding:0 .65rem;border:1px solid var(--line);border-radius:999px;background:var(--surface-raised);color:var(--ink-soft);font-size:.74rem;text-decoration:none}
.member-position-filter-chip:hover,.member-position-filter-chip.is-active{border-color:var(--pine);color:var(--pine)}
.member-position-filter-chip:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.member-position-filter-chip span{font-variant-numeric:tabular-nums;font-weight:700}
.member-assignment{display:inline-grid;justify-items:start;gap:.1rem;min-width:0}
.member-assignment-badge{display:inline-flex;align-items:center;min-height:1.5rem;padding:.15rem .5rem;border:1px solid var(--line-strong);border-radius:999px;background:transparent;color:var(--ink-soft);font-size:.68rem;font-weight:600;line-height:1.2}
.member-assignment-badge.is-leadership{border-color:var(--pine);background:var(--pine);color:#fff}
.member-assignment-badge.is-member{border-color:var(--line-strong);background:transparent;color:var(--ink-soft)}
.member-assignment>small{padding-left:.15rem;color:var(--ink-soft);font-size:.62rem;line-height:1.2}
.member-unassigned-badge{display:inline-flex;align-items:center;gap:.3rem;min-height:1.6rem;padding:.15rem .5rem;border:1px solid var(--status-pending-text);border-radius:999px;background:var(--status-pending-bg);color:var(--status-pending-text);font-size:.7rem;font-weight:600}
.member-unassigned-badge .icon{width:.85rem;height:.85rem}
.member-profile-hero{display:flex;align-items:center;gap:1rem;min-width:0;padding:.75rem 0}
.member-profile-identity{display:grid;gap:.45rem;min-width:0}
.member-profile-identity h2{margin:0;font-size:1.2rem;font-weight:600;overflow-wrap:break-word}
.member-profile-role-chips{display:flex;flex-wrap:wrap;gap:.35rem}
.member-profile-role-chip{display:inline-flex;align-items:center;max-width:100%;min-height:1.65rem;padding:.15rem .55rem;border:1px solid var(--line);border-radius:999px;background:var(--surface-raised);color:var(--ink-soft);font-size:.7rem;font-weight:600;overflow-wrap:break-word}
.member-profile-role-chip.is-assignment{border-color:var(--status-info-text);background:var(--status-info-bg);color:var(--status-info-text)}
.member-profile-your-roles{display:grid;gap:.5rem;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line-soft)}
.member-profile-your-roles h3,.member-profile-photo h3{margin:0;font-size:.92rem;font-weight:600}
.member-profile-your-roles ul{display:flex;flex-wrap:wrap;gap:.4rem;margin:0;padding:0;list-style:none}
.member-profile-your-roles li{display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .55rem;border:1px solid var(--line);border-radius:var(--radius-sm);font-size:.75rem}
.member-profile-your-roles li span{color:var(--ink-soft);font-size:.68rem}
.member-profile-your-roles>p{margin:0;font-size:.74rem}
.member-profile-photo{display:grid;gap:.55rem;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line-soft)}
.member-profile-photo .field-hint{margin:0}
.password-help{margin:0 0 .5rem;color:var(--ink);font-size:.88rem}
.password-input-control{display:flex;align-items:stretch;gap:.35rem;min-width:0}
.password-input-control input{flex:1 1 auto;min-width:0}
.password-visibility-toggle{flex:none;min-width:4rem;min-height:44px}
.admin-members .member-table-actions{white-space:nowrap;text-align:right}
/* Plain ghost Edit: no outline, no fill — border-color stays transparent
   (keeps the 1px .btn box for size) in all states; only the text tints
   pine on hover. Focus-visible outline is untouched (global rule). */
.admin-members .member-table-edit{margin:0;min-height:44px;border-color:transparent;background:transparent;color:var(--ink-soft)}
.admin-members .member-table-edit:hover{border-color:transparent;color:var(--pine);background:transparent}
@media(max-width:767px){
 .admin-members .member-table{display:block;min-width:0}
 .admin-members .member-table thead{display:none}
 .admin-members .member-table tbody,.admin-members .member-table tr,.admin-members .member-table td{display:block}
 .admin-members .member-table tr{padding:1rem 0;border-top:1px solid var(--line-soft)}
 .admin-members .member-table tr:first-child{border-top:0}
 .admin-members .member-table td{padding:.3rem 0;border:0}
 .admin-members .member-table td::before{content:attr(data-label);display:block;color:var(--ink-soft);font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-bottom:.2rem}
 .admin-members .member-table td:first-child::before{display:none}
 .admin-members .member-table-actions{text-align:left}
 /* Full-width row action on phones (shared body .card .btn rule needs a flex
    parent to take effect; column keeps the data-label stacked above). */
 .admin-members .member-table td.member-table-actions{display:flex;flex-direction:column;align-items:stretch}
}
@media(max-width:480px){
 .document-card{padding:.75rem}
 .document-title{font-size:.88rem}
 .document-meta{grid-template-columns:minmax(0,1fr)}
 .document-actions{width:100%}
 .document-actions .btn{flex:1 1 auto;justify-content:center;white-space:normal}
 .document-card.member-card{grid-template-columns:auto minmax(0,1fr)}
 .member-card .member-card-action{grid-column:1/-1}
 .cr-card .document-meta{grid-template-columns:minmax(0,1fr)}
 .cr-card-foot{flex-direction:column;align-items:flex-start}
}
.admin-administrators .notice-banner{margin:0 0 1rem;padding:1rem 1.1rem}
.admin-administrators>.card{padding:1rem 1.2rem}
.admin-administrators table{min-width:0}
.admin-administrators .admin-scope-form{display:grid;grid-template-columns:minmax(10rem,1fr) minmax(10rem,1fr) auto;gap:.5rem;align-items:center}
.admin-administrators .admin-scope-form select{margin:0;min-width:0}
.admin-administrators table td:first-child strong,.admin-administrators table td:first-child .muted{display:block}
.admin-committee-edit>.page-head-card{margin-bottom:1rem}
.admin-committee-edit>[data-editor-panel]{min-width:0}
.member-editor-modal .uim-modal-body,.request-detail-modal .uim-modal-body{background:var(--surface)}
.member-editor-modal .member-form-section{padding:1rem;border:1px solid var(--line-soft);border-radius:var(--card-radius);background:var(--card)}
.member-editor-modal .member-form-section+.member-form-section{margin-top:.75rem}
.member-editor-modal .member-form-section-head{margin-bottom:.75rem}
.request-detail-modal .request-workflow-form,.request-detail-modal .request-remarks-form{padding:1rem;border:1px solid var(--line-soft);border-radius:var(--card-radius);background:var(--card)}
@media(max-width:767px){
  .analytics-chart-grid{grid-template-columns:minmax(0,1fr)}
  .document-list-head{flex-wrap:wrap;align-items:flex-start;gap:.5rem}
  .document-list-tools{width:100%;justify-content:flex-end}
  .list-context{font-size:.72rem}
  .list-table,.list-table tbody,.list-table tr,.list-table td{display:block;width:100%}
  .list-table thead{display:none}
  .list-table tr{padding:.55rem 0;border-bottom:1px solid var(--line-soft)}
  .list-table td{display:flex;justify-content:space-between;gap:1rem;padding:.16rem 0;border:0;text-align:right}
  .list-table td::before{content:attr(data-label);color:var(--ink-soft);font-size:.62rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;text-align:left}
  .list-table td:first-child{display:block;padding:.1rem 0 .35rem;text-align:left}
  .list-table td:first-child::before{display:none}
  .list-table .list-table-actions{justify-content:flex-start;padding-top:.35rem}
  .list-table .list-table-actions::before{display:none}
  .status-badge{font-size:.66rem;padding:.2rem .5rem}
  .document-committee,.request-unassigned,.imported-submission-tag,.roster-state{font-size:.62rem;padding:.1rem .4rem;min-height:0}
  .member-position-filter-chip{min-height:44px;font-size:.68rem;padding:0 .5rem}
  .member-quick-filters{flex-wrap:wrap;max-width:100%}
  .document-card.member-card,.document-card.roster-card{padding:.7rem .75rem}
  .document-card.cr-card{grid-template-columns:minmax(0,1fr);gap:.35rem;padding:.75rem}
  .cr-card .request-row-state{justify-content:flex-start}
  .cr-card .document-meta{grid-template-columns:repeat(2,minmax(0,1fr))}
  .document-card.request-card{grid-template-columns:minmax(0,1fr);gap:.4rem;padding:.75rem}
 .request-row-state{justify-content:flex-start}
 .request-row-meta{grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem .7rem}
 .request-row-actions{justify-content:flex-start}
 .admin-dashboard .admin-pending-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
 .admin-dashboard .table-scroll table{display:block;min-width:0}
 .admin-dashboard .table-scroll thead{display:none}
 .admin-dashboard .table-scroll tbody,.admin-dashboard .table-scroll tr,.admin-dashboard .table-scroll td{display:block}
 .admin-dashboard .table-scroll tr{padding:.65rem 0;border-top:1px solid var(--line-soft)}
 .admin-dashboard .table-scroll tr:first-child{border-top:0}
 .admin-dashboard .table-scroll td{display:flex;justify-content:space-between;padding:.18rem 0;border:0}
 .admin-dashboard .table-scroll td::before{content:attr(data-label);font-size:.68rem;color:var(--ink-soft);font-weight:700;text-transform:uppercase}
 .admin-dashboard .table-scroll td:first-child{display:block;padding-bottom:.35rem}
 .admin-dashboard .table-scroll td:first-child::before{display:none}
 .admin-administrators .admin-scope-form{grid-template-columns:1fr}
 .admin-administrators table{display:block}
 .admin-administrators thead{display:none}
 .admin-administrators tbody,.admin-administrators tr,.admin-administrators td{display:block}
 .admin-administrators tr{padding:1rem 0;border-top:1px solid var(--line-soft)}
 .admin-administrators tr:first-child{border-top:0}
 .admin-administrators td{padding:.3rem 0;border:0}
 .admin-administrators td::before{content:attr(data-label);display:block;color:var(--ink-soft);font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-bottom:.2rem}
  .admin-administrators td:first-child::before{display:none}
  .admin-committee-edit .editor-savebar{position:sticky;bottom:.5rem;z-index:10}
  .member-editor-modal .member-form-section{padding:.8rem}
  .admin-analytics .table-scroll table{display:block;min-width:0}
 .admin-analytics .table-scroll thead{display:none}
  .admin-analytics .table-scroll tbody,.admin-analytics .table-scroll tr,.admin-analytics .table-scroll td,.admin-analytics .table-scroll th{display:block}
 .admin-analytics .table-scroll tr{padding:.65rem 0;border-top:1px solid var(--line-soft)}
 .admin-analytics .table-scroll tr:first-child{border-top:0}
 .admin-analytics .table-scroll td{display:flex;justify-content:space-between;gap:1rem;padding:.18rem 0;border:0;text-align:right}
 .admin-analytics .table-scroll td::before{content:attr(data-label);color:var(--ink-soft);font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;text-align:left}
 .admin-analytics .table-scroll td:first-child{display:block;padding:.1rem 0 .4rem;text-align:left}
 .admin-analytics .table-scroll td:first-child::before{display:none}
 }
/* Dashboard stat grids collapse to one column on phones (after the 767px
   two-column rules above so this wins the cascade). */
 @media(max-width:399px){
   .admin-dashboard .pending-tile span{font-size:.7rem}
}
/* Shared workspace system: one card spec, one spacing scale, full-width canvas. */
.admin-wrap{max-width:none;width:100%;padding:1.5rem var(--page-gutter) 3rem}
/* Member portal uses the same full-width canvas as admin. Scoped to the app
   shell so the public site keeps its centered container. */
body:has(.layout) .wrap{max-width:none}
.admin-redesign .btn{white-space:nowrap;min-height:var(--btn-min-height)}
.admin-dashboard,.admin-analytics,.admin-content,.admin-committee-edit,.admin-documents,.admin-requests,.admin-submissions,.admin-committees,.admin-members,.admin-administrators{display:grid;gap:var(--card-gap);align-content:start}
@media(max-width:767px){.admin-dashboard,.admin-analytics,.admin-content,.admin-committee-edit,.admin-documents,.admin-requests,.admin-submissions,.admin-committees,.admin-members,.admin-administrators{gap:var(--card-gap-mobile)}}
.admin-dashboard .dashboard-work-card,.admin-analytics #analytics-panels .card,.admin-content .card,.admin-committee-edit>[data-editor-panel]>.card{border:1px solid var(--card-border-color);border-radius:var(--card-radius);background:var(--card-bg);box-shadow:var(--shadow-sm);padding:var(--card-padding);margin-top:0;min-width:0}
@media(max-width:767px){.admin-dashboard .dashboard-work-card,.admin-analytics #analytics-panels .card,.admin-content .card,.admin-committee-edit>[data-editor-panel]>.card{padding:var(--card-padding-mobile)}}
.admin-dashboard .dashboard-two-column{gap:var(--card-gap)}
@media(max-width:767px){.admin-dashboard .dashboard-two-column{gap:var(--card-gap-mobile)}}
.admin-dashboard .stat-grid{margin-top:0;margin-bottom:0}
.admin-dashboard .pending-tile{background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--card-radius)}
.admin-content .cms-publish-toolbar{position:sticky;top:var(--topbar-height);z-index:40;display:flex;align-items:center;justify-content:space-between;gap:var(--form-gap);padding:var(--card-padding);border:1px solid var(--card-border-color);border-radius:var(--card-radius);background:var(--card-bg);box-shadow:var(--shadow-sm);margin:0}
@media(max-width:767px){.admin-content .cms-publish-toolbar{padding:var(--card-padding-mobile)}}
.admin-content .cms-content-panels{padding-top:.75rem}
.cms-publish-status{display:grid;grid-template-columns:max-content minmax(0,1fr);align-items:baseline;gap:.15rem .65rem;min-width:0;color:var(--ink-soft);font-size:.78rem}
.cms-publish-status strong{color:var(--ink);font-size:.8rem}
.cms-publish-status>span{overflow-wrap:break-word}
.cms-publish-help{grid-column:1/-1;color:var(--ink-soft);font-size:.7rem;line-height:1.4}
.cms-review-banner{display:flex;align-items:center;gap:.65rem;min-width:0;padding:.75rem .9rem;border:1px solid var(--status-pending-text);border-radius:var(--radius-md);background:var(--status-pending-bg);color:var(--status-pending-text)}
.cms-review-banner-dot{flex:none;font-size:.8rem;line-height:1}
.cms-review-banner p{margin:0;font-size:.78rem;line-height:1.45;overflow-wrap:break-word}
.cms-review-banner strong{font-weight:700}
.cms-review-banner a{margin-left:.3rem;color:var(--status-pending-text);font-weight:700;text-underline-offset:2px}
.cms-changed-dot{display:inline-flex;align-items:center;margin-left:.3rem;color:var(--status-pending-text);font-size:.62rem;line-height:1}
.cms-review-list a{color:var(--pine);text-underline-offset:2px}
.cms-publish-actions{display:flex;align-items:center;gap:.45rem;flex:none}
.cms-publish-actions form{margin:0}
.editor-tab-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding-bottom:.75rem;border-bottom:1px solid var(--line-soft)}
.editor-tab-heading h2{font-size:1.5rem;line-height:1.25;font-weight:600;margin:0}
.editor-tab-heading-copy{flex:1 1 0;min-width:0}
.editor-tab-heading-help{max-width:78ch;margin:.35rem 0 0;color:var(--ink-soft);font-size:.84rem;line-height:1.5}
.editor-tab-heading-actions{display:flex;align-items:center;gap:.5rem}
.cms-tab-subsection{display:grid;gap:.9rem;min-width:0}
.cms-tab-subsection+.cms-tab-subsection{border-top:1px solid var(--line-soft);padding-top:1rem}
.cms-tab-subsection h3{font-family:var(--font-display);font-size:var(--fs-section-title);font-weight:600;line-height:var(--leading-section-title);margin:0}
.cms-review-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:2rem}
.cms-review-heading>p{max-width:62ch;margin:0}
.cms-review-meta{display:grid;gap:.15rem;flex:0 0 auto;min-width:0;padding-left:1rem;border-left:1px solid var(--line);font-size:.82rem;color:var(--ink-soft)}
.cms-review-meta time{font-size:.88rem;font-weight:600;color:var(--ink)}
.cms-review-meta-label{font-size:.74rem;color:var(--ink-soft)}
.cms-review-byline{font-size:.78rem;color:var(--ink-soft)}
.cms-review-list{margin:0;padding:0;list-style:none;border-top:1px solid var(--line-soft)}
.cms-review-list li{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:1rem;min-height:3.25rem;padding:.7rem .15rem;border-bottom:1px solid var(--line-soft)}
.cms-review-section-name{min-width:0;font-weight:500;color:var(--ink);overflow-wrap:break-word}
.cms-review-state{display:inline-flex;align-items:center;gap:.35rem;color:var(--status-pending-text);font-size:.78rem;font-weight:600;white-space:nowrap}
.cms-review-state .icon{width:.85rem;height:.85rem}
.cms-review-tab .tab-badge{border:1px solid var(--status-pending-text);border-radius:4px;background:var(--status-pending-bg);color:var(--status-pending-text)}
@media(max-width:767px){.cms-review-heading{align-items:stretch;flex-direction:column;gap:.75rem}.cms-review-meta{border-left:0;border-top:1px solid var(--line-soft);padding:.65rem 0 0}}
.admin-content .cms-nav{margin:0}
.admin-content #cms-branding-panel{padding:0 var(--card-padding) var(--card-padding)}
@media(max-width:767px){.admin-content #cms-branding-panel{padding:0 var(--card-padding-mobile) var(--card-padding-mobile)}}
.admin-content #cms-branding-panel h3{font-family:var(--font-display);font-size:var(--fs-section-title);font-weight:600;line-height:var(--leading-section-title);margin:0}
.cms-branding-section{display:grid;gap:.65rem;min-width:0}
.cms-branding-section--committees{margin-top:.25rem;padding-top:1.1rem;border-top:1px solid var(--line-soft)}
.admin-content #cms-branding-panel .cms-council-logo-grid{grid-template-columns:minmax(0,1fr);max-width:31rem}
.admin-content #cms-branding-panel .cms-committee-logo-grid{grid-template-columns:repeat(5,minmax(0,1fr));gap:.7rem}
.cms-committee-logo-tile{display:flex;flex-direction:column;align-items:center;gap:.45rem;min-width:0;padding:.65rem;border:1px solid var(--line-soft);border-radius:var(--radius-md);background:var(--surface-raised);text-align:center;text-decoration:none;color:var(--ink)}
.cms-committee-logo-tile:hover{border-color:var(--pine);color:var(--pine)}
.cms-committee-logo-tile:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.cms-committee-logo-tile .ui-img{width:3.5rem;height:3.5rem}
.cms-committee-logo-tile img{width:100%;height:100%;object-fit:contain}
.cms-committee-logo-fallback{display:grid;place-items:center;width:3.5rem;height:3.5rem;border-radius:var(--radius-sm);background:var(--paper-2);color:var(--pine);font-weight:700}
.cms-committee-logo-tile strong{font-size:.78rem}
.cms-committee-logo-tile span:last-child{color:var(--ink-soft);font-size:.68rem;text-decoration:underline;text-underline-offset:2px}
.admin-content #cms-leadership-panel .leader-card .picker-browse{border-color:transparent;background:transparent;color:var(--ink-soft)}
.admin-content #cms-leadership-panel .leader-card .picker-browse:hover{border-color:transparent;background:var(--paper-2);color:var(--pine)}
.admin-content #cms-leadership-panel .leader-card [type="submit"].btn-danger-text{font-size:.72rem}
@media(max-width:767px){.admin-content #cms-branding-panel .cms-committee-logo-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:480px){.admin-content #cms-branding-panel .cms-committee-logo-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
/* Connected tabs: ONE subtle spec for CMS, committee editors, listing pages,
   and document modals. The .ui-connected card holds BOTH the tab strip and
   its panels. The strip shares the card background (no beige band); inactive
   tabs are plain neutral text, and only the active tab carries the folder-tab
   border that bridges into the panel — one sheet, no separating line, and no
   layout shift on switch (all tabs share one box model and weight). */
.ui-connected{background:var(--card-bg);border:1px solid var(--card-border-color);border-radius:var(--card-radius);box-shadow:var(--shadow-sm);min-width:0}
.ui-connected__tabs{display:flex;gap:.15rem;overflow-x:auto;overscroll-behavior-x:contain;overscroll-behavior-y:auto;scrollbar-width:none;margin:0;padding:.55rem .9rem 0;background:transparent;border-bottom:1px solid var(--line-soft);border-radius:var(--card-radius) var(--card-radius) 0 0;touch-action:pan-x pan-y}
.ui-connected__tabs::-webkit-scrollbar{display:none}
.ui-connected__tab{position:relative;flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;min-height:2.75rem;margin:0 0 -1px;padding:.5rem .85rem;border:1px solid transparent;border-bottom:0;border-radius:6px 6px 0 0;background:transparent;color:var(--ink-soft);font:inherit;font-size:.85rem;font-weight:600;cursor:pointer;white-space:nowrap;text-decoration:none}
.ui-connected__tab:hover{color:var(--pine);background:rgba(30,78,60,.05)}
.ui-connected__tab.is-active,.ui-connected__tab[aria-selected=true],.ui-connected__tab[aria-current="page"]{background:var(--card-bg);border-color:var(--line-soft);border-bottom:1px solid var(--card-bg);color:var(--pine)}
.ui-connected__tab:focus-visible{outline:2px solid var(--pine);outline-offset:-2px;border-radius:6px 6px 0 0}
.tab-badge{display:inline-flex;align-items:center;justify-content:center;min-width:1.25rem;height:1.25rem;padding:0 .35rem;margin-left:.4rem;border-radius:999px;background:var(--pine);color:#fff;font-size:.68rem;font-weight:700;line-height:1;flex:none}
.tab-badge[hidden]{display:none}
@media(max-width:767px){
 .ui-tabs.ui-connected__tabs{-webkit-mask-image:linear-gradient(to right,#000 calc(100% - 2rem),transparent);mask-image:linear-gradient(to right,#000 calc(100% - 2rem),transparent)}
 .document-modal-tabs{-webkit-mask-image:linear-gradient(to right,#000 calc(100% - 2rem),transparent);mask-image:linear-gradient(to right,#000 calc(100% - 2rem),transparent)}
 .guest-request-modal-tabs{-webkit-mask-image:linear-gradient(to right,#000 calc(100% - 2rem),transparent);mask-image:linear-gradient(to right,#000 calc(100% - 2rem),transparent)}
}
.ui-connected__panels{display:grid;gap:var(--card-gap);align-content:start;padding:24px;background:var(--card-bg);border-radius:0 0 var(--card-radius) var(--card-radius);min-width:0;box-sizing:border-box;overflow:visible}
.ui-connected__panel{display:grid;gap:var(--card-gap);align-content:start;min-width:0;box-sizing:border-box;overflow:visible;padding-top:4px}
.ui-connected__panel[hidden]{display:none}
/* Borderless inner section: headings + fields sit directly on the panel
   (the .ui-connected card already provides the single outer border). */
.panel-block{display:grid;gap:.9rem;align-content:start;min-width:0}
.panel-block+.panel-block{border-top:1px solid var(--line-soft);padding-top:1.1rem}
.panel-block>h2{margin:0}
.panel-block>.muted{margin:-.4rem 0 0}
.panel-block .field:last-child{margin-bottom:0}
@media(max-width:767px){.ui-connected__panels{padding:var(--card-padding-mobile);gap:var(--card-gap-mobile)}.ui-connected__panel{gap:var(--card-gap-mobile)}.ui-connected__tabs{padding:.45rem .55rem 0}.ui-connected__tab{min-height:2.75rem;padding:.5rem .75rem;font-size:.82rem}}
/* Legacy class names reuse the same subtle strip spec. */
.ui-connected .cms-nav,.ui-connected .ui-tabs,.ui-connected .document-modal-tabs{margin:0;padding:.55rem .9rem 0;background:transparent;border:0;border-bottom:1px solid var(--line-soft);border-radius:var(--card-radius) var(--card-radius) 0 0;box-shadow:none}
.ui-connected .cms-nav-tab,.ui-connected .ui-tabs__tab,.ui-connected .document-modal-tabs button{margin:0 0 -1px;border:1px solid transparent;border-bottom:0;border-radius:6px 6px 0 0;background:transparent;font-weight:600}
.ui-connected .cms-nav-tab[aria-selected=true],.ui-connected .ui-tabs__tab[aria-current="page"],.ui-connected .ui-tabs__tab.is-active,.ui-connected .document-modal-tabs button[aria-selected=true]{background:var(--card-bg);border-color:var(--line-soft);border-bottom:1px solid var(--card-bg);color:var(--pine)}
.ui-connected .cms-nav-tab::after,.ui-connected .ui-tabs__tab::after,.ui-connected .document-modal-tabs button::after{display:none}
/* Standalone legacy bars (outside .ui-connected) keep the same subtle look. */
.cms-nav,.ui-tabs{display:flex;flex-wrap:nowrap;gap:.15rem;overflow-x:auto;overscroll-behavior-x:contain;overscroll-behavior-y:auto;scrollbar-width:none;margin:0;padding:.55rem .9rem 0;border:1px solid var(--card-border-color);border-bottom:0;border-radius:var(--card-radius) var(--card-radius) 0 0;background:var(--card-bg);box-shadow:var(--shadow-sm);touch-action:pan-x pan-y}
.cms-nav::-webkit-scrollbar,.ui-tabs::-webkit-scrollbar{display:none}
.cms-nav-tab,.ui-tabs__tab{position:relative;display:inline-flex;align-items:center;flex:0 0 auto;min-height:2.75rem;margin:0 0 -1px;padding:.5rem .85rem;border:1px solid transparent;border-bottom:0;border-radius:6px 6px 0 0;background:transparent;color:var(--ink-soft);font:inherit;font-size:.85rem;font-weight:600;cursor:pointer;white-space:nowrap;text-decoration:none}
.cms-nav-tab:hover,.ui-tabs__tab:hover{color:var(--pine);background:rgba(30,78,60,.05)}
.cms-nav-tab.is-active,.cms-nav-tab[aria-selected=true],.ui-tabs__tab.is-active,.ui-tabs__tab[aria-selected=true],.ui-tabs__tab[aria-current="page"]{background:var(--card-bg);border-color:var(--line-soft);border-bottom:1px solid var(--card-bg);color:var(--pine)}
.cms-nav-tab:focus-visible,.ui-tabs__tab:focus-visible{outline:2px solid var(--pine);outline-offset:-2px}
.admin-committee-edit .editor-savebar{margin-top:1rem;padding:.75rem 1rem;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--surface-raised)}
/* Shared utilities consumed by x-ui.* components. */
.ui-stack{display:grid;gap:var(--card-gap);align-content:start}
@media(max-width:767px){.ui-stack{gap:var(--card-gap-mobile)}}
.ui-card{background:var(--card-bg);border:1px solid var(--card-border-color);border-radius:var(--card-radius);box-shadow:var(--shadow-sm);padding:var(--card-padding);min-width:0}
@media(max-width:767px){.ui-card{padding:var(--card-padding-mobile)}}
.explorer-toolbar{background:var(--surface-raised);border:1px solid var(--line);border-radius:10px;box-shadow:none;min-width:0}
.ui-filter-card{padding:.45rem .65rem}
.ui-filter-card .filter-head{min-height:2.75rem}
.ui-filter-card .filters-label{font-size:.7rem;letter-spacing:.1em}
.ui-filter-card .filter-collapsible{margin-top:.45rem;padding-top:.45rem;border-top:1px solid var(--line-soft)}
.ui-filter-card .filter-collapsible-inner{padding:.1rem 0 .2rem}
.ui-filter-card .filter-actions{margin-top:.25rem}
.ui-filter-card .filter-actions .btn{min-height:var(--btn-min-height)}
.ui-filter-card .filter-grid{gap:.55rem}
.document-sort{padding:.2rem .35rem;background:var(--surface-raised);border:1px solid var(--line);border-radius:999px;gap:.55rem}
.document-sort a{padding:.3rem .5rem;border:0;border-radius:999px}
.document-sort a:hover,.document-sort a[aria-current=true]{background:var(--paper-2);border:0;text-decoration:none}
.topbar-contextual>.document-sort{padding:0;background:transparent;border:0;border-radius:0}
@media(max-width:767px){.ui-filter-card{padding:.35rem .45rem}.page-search-source{justify-content:stretch}.page-search-source .header-search{width:100%}}
.ui-stat{background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--card-radius);box-shadow:var(--shadow-sm);padding:1.1rem 1.25rem;min-width:0;text-decoration:none;color:var(--ink)}
.ui-stat strong{display:block;font-family:var(--font-display);font-size:clamp(1.5rem,1.2rem + 2vw,2rem);line-height:1;font-weight:500}
.ui-stat span{font-size:.85rem;color:var(--ink-soft)}
.ui-toolbar{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;margin:0}
.ui-toolbar .btn{flex:0 0 auto}
.ui-table-card{background:var(--card-bg);border:1px solid var(--card-border-color);border-radius:var(--card-radius);box-shadow:var(--shadow-sm);padding:var(--card-padding);min-width:0}
@media(max-width:767px){.ui-table-card{padding:var(--card-padding-mobile)}}
.ui-table-card .table-scroll{margin-top:.75rem}
/* Editor tab panels: the .ui-connected__panels element owns the 24px padding
   (top + horizontal) so headings never touch the tab bar or card edge. The
   wrapper stays a real box (never display:contents) to preserve that padding.
   The CMS form inside #cms-panels is display:contents so its sections become
   direct grid items with the shared gap. No negative margins, no overflow
   clipping on panels. */
#cms-panels,#committee-editor-panels{display:grid;gap:var(--card-gap);align-content:start;min-width:0;box-sizing:border-box}
#cms-panels>section:not([hidden]),#committee-editor-panels>section:not([hidden]){display:grid;gap:var(--card-gap);align-content:start;min-width:0;box-sizing:border-box}
.ui-connected #cms-panels,.ui-connected #committee-editor-panels{display:grid;gap:var(--card-gap);align-content:start;min-width:0}
.ui-connected #cms-panels>form{display:contents}
.ui-connected #cms-panels>section:not([hidden]),.ui-connected #committee-editor-panels>section:not([hidden]){display:grid;gap:var(--card-gap);align-content:start;min-width:0}
@media(max-width:767px){#cms-panels,#committee-editor-panels,#cms-panels>section:not([hidden]),#committee-editor-panels>section:not([hidden]){gap:var(--card-gap-mobile)}.ui-connected #cms-panels>section:not([hidden]),.ui-connected #committee-editor-panels>section:not([hidden]){gap:var(--card-gap-mobile)}}
/* Layout + scrolling root-cause fixes: no double 100svh (layout owns height,
   main just fills), tighter page bottom, lazy sections never reserve blank
   space after hydration, and tab panels size to content. */
.main{min-height:0}
.wrap{padding-bottom:2rem}
.admin-wrap{padding-bottom:2rem}
.ui-connected__panels>:last-child{margin-bottom:0}
.ui-connected__panel>:last-child{margin-bottom:0}
.ui-lazy.is-ready .ui-lazy-skel{display:none}
.ui-lazy-body{min-width:0}
.document-modal .ui-connected{border:0;border-radius:0;box-shadow:none}
.document-modal .ui-connected__tabs{border-radius:0}
.document-modal .ui-connected__panels{padding:0;background:transparent}
.document-modal-panel-content{min-height:0}
.ui-empty{display:grid;justify-items:center;gap:.2rem;min-width:0;border:1px dashed var(--line);border-radius:var(--card-radius);padding:1.5rem;text-align:center;color:var(--ink-soft);font-size:.9rem;background:var(--surface)}
.ui-empty__icon{display:inline-flex;align-items:center;justify-content:center;width:2.6rem;height:2.6rem;margin-bottom:.55rem;border-radius:50%;background:var(--card);border:1px solid var(--line);color:var(--ink-soft)}
.ui-empty__icon .icon{width:1.3rem;height:1.3rem}
.ui-empty__title{margin:0;font-weight:600;font-size:.95rem;color:var(--ink);overflow-wrap:break-word}
.ui-empty__text{margin:0;font-size:.88rem;line-height:1.5;color:var(--ink-soft);overflow-wrap:break-word}
.ui-empty__meta{margin-top:.7rem}
.ui-empty__action{margin-top:.85rem;display:flex;flex-wrap:wrap;gap:.5rem;justify-content:center}
.ui-empty__action p{margin:0}
.ui-empty--table{border:0;border-radius:0;background:transparent;padding:1.25rem 1rem}
.ui-empty--modal{border:0;border-radius:0;background:transparent;padding:1.1rem .9rem}
.ui-empty--sm{padding:1rem}
.ui-empty--sm .ui-empty__icon{width:2.1rem;height:2.1rem;margin-bottom:.4rem}
.ui-empty--sm .ui-empty__icon .icon{width:1.1rem;height:1.1rem}
.ui-empty--sm .ui-empty__title{font-size:.875rem}
.ui-empty--sm .ui-empty__text{font-size:.82rem}
.ui-empty--sm .ui-empty__action{margin-top:.6rem}
.ui-badge{display:inline-block;font-size:.75rem;font-weight:600;border-radius:62.5rem;padding:.2rem .7rem;border:1px solid var(--pine);color:var(--pine);background:var(--card)}
.ui-badge--muted{border-color:var(--line);color:var(--ink-soft)}
@media(max-width:767px){
 .admin-wrap{padding:1rem var(--page-gutter) 2rem}
 .admin-content .cms-publish-toolbar{align-items:flex-start;flex-direction:column}
 .cms-publish-actions{width:100%}
 .cms-publish-actions .btn,.cms-publish-actions form{flex:1}
 .cms-publish-actions form .btn{width:100%}
  .document-list-shell,.admin-dashboard .dashboard-work-card,.admin-analytics #analytics-panels .card,.admin-content .card,.admin-committee-edit>[data-editor-panel]>.card{padding:var(--card-padding-mobile)}
 }
.folder-workspace{
  min-height:calc(100vh - var(--topbar-height));
  padding:0;
  background:var(--paper);
  color:var(--ink);
}
.wrap:has(.folder-workspace){max-width:none;padding:0}
.ui-connected__panels:has(.folder-workspace){padding:0}
@media(min-width:901px){.folder-workspace{grid-template-columns:15.75rem minmax(0,1fr)}}
.folder-workspace .folder-locations{background:var(--paper);padding:0}
.folder-workspace .folder-sidebar{height:100%;box-sizing:border-box;padding:12px 12px;margin:0;border-right:1px solid var(--line-soft)}
.folder-workspace .folder-nav{gap:.15rem}
.folder-workspace .files-sidebar-title{display:flex;align-items:center;gap:.55rem;min-height:2.2rem;padding:.1rem .7rem .65rem;color:var(--ink);font-size:.92rem}
.folder-workspace .files-sidebar-title .icon{width:1.1rem;height:1.1rem}
.folder-workspace .files-sidebar-shortcuts{display:grid;gap:.1rem}
.folder-workspace .files-sidebar-link,.folder-workspace .folder-root-link,.folder-workspace .folder-tree-link{min-height:44px;padding:.35rem .7rem;border-radius:5px;color:var(--ink);font-size:.78rem}
.folder-workspace .files-sidebar-link{display:flex;align-items:center;gap:.55rem}
.folder-workspace .files-sidebar-link .icon,.folder-workspace .folder-root-link .icon,.folder-workspace .folder-tree-link .icon{width:1rem;height:1rem;color:var(--ink-soft)}
.folder-workspace .files-sidebar-link:hover,.folder-workspace .folder-root-link:hover,.folder-workspace .folder-tree-link:hover{background:var(--paper-2);color:var(--pine)}
.folder-workspace .folder-root-link.is-active,.folder-workspace .folder-tree-link.is-active{background:var(--pine);color:var(--paper)}
.folder-workspace .folder-root-link.is-active .icon,.folder-workspace .folder-tree-link.is-active .icon{color:currentColor}
.folder-workspace .files-sidebar-divider{height:1px;margin:.65rem .35rem;border-top:1px solid var(--line-soft)}
.folder-workspace .files-sidebar-divider + .folder-root-link{display:none}
.folder-workspace .pinned-folders{border-top-color:var(--line-soft)}
.folder-workspace .folder-tree-label{color:var(--ink-soft)}
.folder-workspace .folder-main{padding:0;background:var(--paper)}
.folder-workspace [data-explorer-folder-chrome]{display:contents}
.folder-workspace .explorer-address{background:var(--paper);border-bottom:1px solid var(--line-soft);border-radius:0}
.folder-workspace .explorer-path-bar{display:flex;align-items:center;box-sizing:border-box;flex:1 1 auto;gap:.2rem;width:100%;max-width:700px;height:44px;min-width:0;margin:0 auto;padding:4px 6px;border:1px solid var(--line-soft);border-radius:999px;background:var(--paper-2);cursor:text}
.folder-workspace .explorer-path-bar:focus-within{border-color:var(--pine);box-shadow:0 0 0 2px rgba(30,78,60,.12)}
.folder-workspace .explorer-path-bar .folder-breadcrumbs{padding:0 .55rem}
.folder-workspace .explorer-path-bar .document-path-search{padding:0 .35rem}
.folder-workspace .explorer-path-bar .document-path-search[hidden]{display:none}
.folder-workspace .explorer-path-bar .document-path-search input[type=search]{height:2.1rem;border:0;background:transparent;box-shadow:none;outline:0}
.folder-workspace .explorer-path-bar .document-path-search{display:flex;align-items:center;flex:1;min-width:0}
.folder-workspace .explorer-path-bar .document-path-search input[type=search]{flex:1;min-width:0;width:auto}
.folder-workspace .document-search-prefix{display:inline-flex;align-items:center;gap:.3rem;flex:none;padding:0 .35rem;color:var(--ink-soft);font-size:.76rem;white-space:nowrap}
.folder-workspace .document-search-prefix .icon{width:.9rem;height:.9rem}
.folder-workspace .explorer-path-bar .explorer-actions-menu{margin-left:auto;flex:none}
.folder-workspace .explorer-path-bar .explorer-actions-menu>summary{width:44px;height:44px;flex:0 0 44px}
.folder-workspace .files-sidebar-title .files-sidebar-search{margin-left:auto;width:44px;height:44px;flex:0 0 44px}
.folder-workspace .explorer-view-menu{flex:none}
.folder-workspace .explorer-view-menu .explorer-toolbar-button{width:44px;height:44px;justify-content:center;padding-inline:0}
.folder-workspace .explorer-address{justify-content:initial}
.folder-workspace .explorer-view-controls{gap:4px}
.folder-workspace .explorer-toolbar-actions{gap:4px}
.folder-workspace .explorer-icon-button,.folder-workspace .explorer-view-toggle,.folder-workspace .explorer-toolbar-button{width:44px;height:44px;min-width:44px;min-height:44px;flex:0 0 44px}
.folder-workspace .folder-breadcrumbs-list,.folder-workspace .folder-breadcrumbs-list a,.folder-workspace .folder-breadcrumbs-list [aria-current=page]{color:var(--ink)}
.folder-workspace .folder-breadcrumbs-list li+li::before{color:var(--line)}
.folder-workspace .explorer-view-controls,.folder-workspace .explorer-toolbar-button,.folder-workspace .explorer-icon-button{color:var(--ink-soft)}
.folder-workspace .explorer-view-toggle:hover,.folder-workspace .explorer-view-toggle.is-active,.folder-workspace .explorer-toolbar-button:hover,.folder-workspace .explorer-icon-button:hover{background:var(--paper-2);color:var(--pine)}
/* Keep the desktop Documents workspace within the viewport: the Locations
   rail and file pane scroll independently instead of growing with page content.
   Member Documents has a tab strip above the workspace; admin Documents does not. */
@media(min-width:901px){
  .folder-workspace{height:calc(100dvh - var(--topbar-height));min-height:20rem}
  .main:has(.folder-workspace-member) .folder-workspace{height:calc(100dvh - var(--topbar-height) - 3rem)}
  .folder-workspace .folder-locations{min-height:0;overflow-y:auto;overscroll-behavior:contain}
  .folder-workspace .folder-sidebar{position:static;height:auto;max-height:none;overflow:visible}
  .folder-workspace .folder-main{height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain}
}
@media(max-width:900px){
  .folder-workspace{height:auto;min-height:calc(100vh - var(--topbar-height))}
  .folder-workspace .folder-main{height:auto;overflow:visible}
}
.folder-workspace .document-list[data-document-view=grid] .document-card,.folder-workspace .folder-card{color:var(--ink)}
.folder-workspace .document-list[data-document-view=grid] .document-card:hover,.folder-workspace .folder-card:hover{background:var(--paper-2)}
.folder-workspace .document-title,.folder-workspace .folder-card-name{color:var(--ink)}
.folder-workspace .document-list-shell{background:transparent}
.folder-workspace .document-results:has(.document-empty-compact) .document-list-head,
.folder-workspace .document-results:has(.document-empty-compact) .document-list{display:none}
.folder-workspace .document-results:has(.document-empty-compact) .document-list-shell{display:flex;flex:1;flex-direction:column;min-height:0;overflow:hidden}
.folder-workspace .document-results:has(.document-empty-compact) .document-empty-compact{display:flex;flex:1;flex-direction:column;align-items:center;justify-content:center;gap:12px;min-height:280px;padding:24px;text-align:center}
.folder-workspace .document-results:has(.document-empty-compact) .document-empty-compact>.icon{width:96px;height:96px;color:var(--ink-soft);opacity:.5}
.folder-workspace .document-results:has(.document-empty-compact) .document-empty-compact>div{display:grid;gap:12px;justify-items:center}
.folder-workspace .document-results:has(.document-empty-compact) .document-empty-compact strong{font-size:20px;font-weight:600}
.folder-workspace .document-results:has(.document-empty-compact) .document-empty-compact p{max-width:420px;color:var(--ink-soft);font-size:14px}
.folder-workspace .document-list[data-document-view=list] .document-list-columns,
.folder-workspace .document-list[data-document-view=list] .document-card,
.folder-workspace .document-list[data-document-view=list] .folder-card{grid-template-columns:minmax(0,1fr) 120px 100px 160px 48px;column-gap:16px;width:100%;box-sizing:border-box;padding:0 16px;align-items:center}
.folder-workspace .document-list[data-document-view=list] .document-list-columns{height:40px;min-height:40px;padding-block:0;border-bottom:1px solid var(--line-soft);font-size:13px;font-weight:600}
.folder-workspace .document-list[data-document-view=list] .document-card,
.folder-workspace .document-list[data-document-view=list] .folder-card{height:56px;min-height:56px;border-bottom:1px solid var(--line-soft);line-height:1.4}
.folder-workspace .document-list[data-document-view=list] .folder-card-copy{display:flex;align-items:center;gap:12px;min-width:0;height:100%;padding:0}
.folder-workspace .document-list[data-document-view=list] .folder-card-icon{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;flex:none}
.folder-workspace .document-list[data-document-view=list] .folder-card-icon .icon{width:20px;height:20px}
.folder-workspace .document-list[data-document-view=list] .folder-card-name,.folder-workspace .document-list[data-document-view=list] .document-title{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:14px;line-height:1.4}
.folder-workspace .document-list[data-document-view=list] .document-file{display:flex;align-items:center;justify-content:center;grid-column:1;grid-row:1;width:20px;height:20px;margin:0}
.folder-workspace .document-list[data-document-view=list] .document-file .icon{width:20px;height:20px}
.folder-workspace .document-list[data-document-view=list] .document-file span{display:none}
.folder-workspace .document-list[data-document-view=list] .document-summary{grid-column:1;grid-row:1;display:block;min-width:0;width:auto;padding-left:32px;margin:0;line-height:1.4}
.folder-workspace .document-list[data-document-view=list] .document-list-type,.folder-workspace .document-list[data-document-view=list] .document-list-size,.folder-workspace .document-list[data-document-view=list] .document-list-modified{font-size:13px;line-height:1.4;color:var(--ink-soft)}
.folder-workspace .document-list[data-document-view=list] .document-item-menu>summary{width:32px;height:32px}
.folder-workspace .document-list[data-document-view=list] .document-list-row-actions{grid-column:5;grid-row:1;justify-self:center}
.folder-workspace .document-list[data-document-view=list]{border:0;outline:0;box-shadow:none}
.folder-workspace .document-results:focus,
.folder-workspace .document-results:focus-visible{outline:0;box-shadow:none}
.folder-workspace .document-list[data-document-view=list]:focus,
.folder-workspace .document-list[data-document-view=list]:focus-visible{border:0;outline:0;box-shadow:none}
.folder-workspace .document-list[data-document-view=list] .document-list-columns,
.folder-workspace .document-list[data-document-view=list] .document-card,
.folder-workspace .document-list[data-document-view=list] .folder-card{grid-template-columns:minmax(0,1fr) 120px 100px 160px 48px;column-gap:16px;width:100%;margin:0;padding:0 16px;box-sizing:border-box;align-items:center}
.folder-workspace .document-list[data-document-view=list] .document-card,
.folder-workspace .document-list[data-document-view=list] .folder-card{height:56px;min-height:56px;border-bottom:0!important}
.folder-workspace .document-list[data-document-view=list] .document-card,
.folder-workspace .document-list[data-document-view=list] .folder-card{justify-items:center;text-align:center}
.folder-workspace .document-list[data-document-view=list] .folder-card-copy{justify-content:center;text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-summary{text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-list-type,
.folder-workspace .document-list[data-document-view=list] .document-list-size,
.folder-workspace .document-list[data-document-view=list] .document-list-modified{text-align:center}
.folder-workspace .document-list[data-document-view=list] .document-card{position:relative}
.folder-workspace .document-list[data-document-view=list] .document-card .document-file{position:absolute;left:16px;top:50%;transform:translateY(-50%);z-index:1}
.folder-workspace .document-list[data-document-view=list] .document-card .document-summary{box-sizing:border-box;width:100%;padding-left:32px}
.folder-workspace .document-list[data-document-view=list]{row-gap:6px}
.folder-workspace .document-list[data-document-view=list] .document-card,
.folder-workspace .document-list[data-document-view=list] .folder-card{border-radius:6px;background:transparent;transition:background-color .15s ease}
.folder-workspace .document-list[data-document-view=list] .document-card:hover,
.folder-workspace .document-list[data-document-view=list] .folder-card:hover,
.folder-workspace .document-list[data-document-view=list] .document-card:focus-within,
.folder-workspace .document-list[data-document-view=list] .folder-card:focus-within{background:var(--paper-2)}
.folder-workspace .document-list[data-document-view=list] .document-list-columns{height:40px;min-height:40px;padding-block:0}
.folder-workspace .document-list[data-document-view=list] .folder-card-copy{height:56px;align-items:center;gap:12px}
.folder-workspace .document-list[data-document-view=list] .document-summary{padding-left:32px;margin:0;align-self:center;line-height:1.4}
.folder-workspace .document-list[data-document-view=list] .document-actions{align-self:center;justify-self:center}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell,
.folder-workspace .document-list[data-document-view=list] .folder-card-copy{display:flex;align-items:center;justify-content:flex-start;gap:12px;min-width:0;margin:0;padding:0;text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell{grid-column:1;grid-row:1}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell .document-file,
.folder-workspace .document-list[data-document-view=list] .folder-card-copy .folder-card-icon{position:static;display:flex;align-items:center;justify-content:center;flex:0 0 20px;width:20px;height:20px;margin:0;transform:none}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell .document-file .icon,
.folder-workspace .document-list[data-document-view=list] .folder-card-copy .folder-card-icon .icon{width:20px;height:20px}
.folder-workspace .document-list[data-document-view=list] .document-list-name,
.folder-workspace .document-list[data-document-view=list] .folder-card-name{flex:1 1 auto;min-width:0;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:left;font-size:14px;line-height:1.4}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell~.document-list-type,
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell~.document-list-size,
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell~.document-list-modified,
.folder-workspace .document-list[data-document-view=list] .document-list-type,
.folder-workspace .document-list[data-document-view=list] .document-list-size,
.folder-workspace .document-list[data-document-view=list] .document-list-modified{justify-self:start;align-self:center;margin:0;padding:0;text-align:left}
.folder-workspace .document-list[data-document-view=list] .document-list-actions{grid-column:5;grid-row:1;display:flex;align-items:center;justify-content:center;align-self:center;justify-self:center}
.folder-workspace .document-list[data-document-view=grid],.folder-workspace .folder-grid{grid-template-columns:repeat(auto-fill,minmax(140px,1fr))}
.folder-workspace .document-search-prefix{max-width:42%;overflow:hidden;text-overflow:ellipsis}
@media(max-width:900px){
  .folder-workspace .explorer-address{gap:8px;padding:8px 12px}
  .folder-workspace .explorer-view-controls,.folder-workspace .explorer-toolbar-actions{gap:2px}
  .folder-workspace .explorer-view-toggle,.folder-workspace .explorer-toolbar-button,.folder-workspace .explorer-toolbar-actions>.explorer-view-menu>summary{width:44px;height:44px;min-width:44px;min-height:44px;flex-basis:44px}
  .folder-workspace .explorer-view-toggle .icon,.folder-workspace .explorer-toolbar-button .icon{width:18px;height:18px}
}
@media(max-width:600px){
  .folder-workspace .explorer-history .explorer-icon-button[data-history-forward]{display:none}
  .folder-workspace .explorer-path-bar{max-width:none}
}
/* List view uses one five-cell row for every entry. */
.folder-workspace .document-list[data-document-view=list]{
  --border:var(--line);
  --document-list-columns:minmax(0,1fr) 120px 100px 160px 48px;
  container-type:inline-size;
  display:grid;
  grid-template-columns:minmax(0,1fr);
  row-gap:0;
  width:100%;
}
.folder-workspace .document-list[data-document-view=list] .document-list-columns,
.folder-workspace .document-list[data-document-view=list] .document-list-row{
  display:grid;
  grid-template-columns:var(--document-list-columns);
  align-items:center;
  justify-items:stretch;
  width:100%;
  min-width:0;
  box-sizing:border-box;
  padding-inline:24px;
  column-gap:16px;
  border-bottom:1px solid var(--border);
  border-top:0;
  text-align:left;
}
.folder-workspace .document-list[data-document-view=list] .document-list-columns{
  height:40px;
  min-height:40px;
  margin:0;
  padding-block:0;
  background:var(--paper);
  color:var(--ink-soft);
  font-size:13px;
  font-weight:600;
}
.folder-workspace .document-list[data-document-view=list] .document-list-row{
  height:56px;
  min-height:56px;
  margin:0;
  border-radius:0;
  background:transparent;
  text-align:left;
}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell{
  display:flex;
  align-items:center;
  justify-content:flex-start;
  gap:12px;
  min-width:0;
  overflow:hidden;
  margin:0;
  padding:0;
  text-align:left;
}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell .folder-card-icon,
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell .document-file{
  position:static;
  display:flex;
  align-items:center;
  justify-content:center;
  flex:0 0 20px;
  width:20px;
  height:20px;
  margin:0;
  transform:none;
}
.folder-workspace .document-list[data-document-view=list] .document-list-name-cell .icon{
  width:20px;
  height:20px;
}
.folder-workspace .document-list[data-document-view=list] .document-list-name{
  flex:1 1 auto;
  min-width:0;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
  text-align:left;
}
.folder-workspace .document-list[data-document-view=list] .document-list-type,
.folder-workspace .document-list[data-document-view=list] .document-list-size,
.folder-workspace .document-list[data-document-view=list] .document-list-modified{
  justify-self:start;
  min-width:0;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
  margin:0;
  padding:0;
  text-align:left;
}
.folder-workspace .document-list[data-document-view=list] .document-list-actions{
  display:flex;
  align-items:center;
  justify-content:center;
  min-width:0;
  margin:0;
  padding:0;
}
.folder-workspace .document-list[data-document-view=list] .document-list-actions .document-item-menu>summary{
  width:32px;
  height:32px;
}
.folder-workspace .document-list[data-document-view=list] .document-list-row:hover,
.folder-workspace .document-list[data-document-view=list] .document-list-row:focus-within{
  background:var(--paper-2);
}
@container (min-width:600px) and (max-width:899px){
  .folder-workspace .document-list[data-document-view=list]{
    --document-list-columns:minmax(0,1fr) 100px 140px 48px;
  }
  .folder-workspace .document-list[data-document-view=list] .document-list-columns span:nth-child(3),
  .folder-workspace .document-list[data-document-view=list] .document-list-size{display:none}
}
@container (max-width:599px){
  .folder-workspace .document-list[data-document-view=list]{
    --document-list-columns:minmax(0,1fr) 120px 48px;
  }
  .folder-workspace .document-list[data-document-view=list] .document-list-columns,
  .folder-workspace .document-list[data-document-view=list] .document-list-row{padding-inline:16px}
  .folder-workspace .document-list[data-document-view=list] .document-list-columns span:nth-child(2),
  .folder-workspace .document-list[data-document-view=list] .document-list-columns span:nth-child(3),
  .folder-workspace .document-list[data-document-view=list] .document-list-type,
  .folder-workspace .document-list[data-document-view=list] .document-list-size{display:none}
}
@container (max-width:419px){
  .folder-workspace .document-list[data-document-view=list]{
    --document-list-columns:minmax(0,1fr) 48px;
  }
  .folder-workspace .document-list[data-document-view=list] .document-list-columns span:nth-child(4),
  .folder-workspace .document-list[data-document-view=list] .document-list-modified{display:none}
}
/* The list view has its own namespace so grid-card rules cannot style it. */
.folder-workspace .docList{
  --docList__columns:minmax(0,1fr) 120px 100px 160px 48px;
  container-type:inline-size;
  display:grid;
  grid-template-columns:minmax(0,1fr);
  gap:0;
  width:100%;
}
.folder-workspace .docList__header,
.folder-workspace .docList__row{
  display:grid;
  grid-template-columns:var(--docList__columns);
  align-items:center;
  justify-items:stretch;
  width:100%;
  min-width:0;
  box-sizing:border-box;
  padding-inline:24px;
  column-gap:16px;
  border-bottom:1px solid var(--line);
  border-top:0;
  text-align:left;
}
.folder-workspace .docList__header{
  height:40px;
  min-height:40px;
  color:var(--ink-soft);
  font-size:13px;
  font-weight:600;
}
.folder-workspace .docList__row{
  height:56px;
  min-height:56px;
  margin:0;
  background:transparent;
}
.folder-workspace .docList__nameCell{
  display:flex;
  align-items:center;
  justify-content:flex-start;
  gap:12px;
  min-width:0;
  overflow:hidden;
  margin:0;
  padding:0;
  text-align:left;
}
.folder-workspace .docList__icon{
  display:flex;
  align-items:center;
  justify-content:center;
  flex:0 0 20px;
  width:20px;
  height:20px;
  margin:0;
  position:static;
}
.folder-workspace .docList__icon .icon{
  width:20px;
  height:20px;
}
.folder-workspace .docList__name{
  flex:1 1 auto;
  min-width:0;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
  text-align:left;
}
.folder-workspace .docList__type,
.folder-workspace .docList__size,
.folder-workspace .docList__modified{
  justify-self:start;
  min-width:0;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
  margin:0;
  padding:0;
  color:var(--ink-soft);
  font-size:13px;
  text-align:left;
}
.folder-workspace .docList__actions{
  display:flex;
  align-items:center;
  justify-content:center;
  min-width:0;
  margin:0;
  padding:0;
}
.folder-workspace .docList__row:hover,
.folder-workspace .docList__row:focus-within{background:var(--paper-2)}
@container (min-width:600px) and (max-width:899px){
  .folder-workspace .docList{--docList__columns:minmax(0,1fr) 100px 140px 48px}
  .folder-workspace .docList__header span:nth-child(3),
  .folder-workspace .docList__size{display:none}
}
@container (max-width:599px){
  .folder-workspace .docList{--docList__columns:minmax(0,1fr) 120px 48px}
  .folder-workspace .docList__header,
  .folder-workspace .docList__row{padding-inline:16px}
  .folder-workspace .docList__header span:nth-child(2),
  .folder-workspace .docList__header span:nth-child(3),
  .folder-workspace .docList__type,
  .folder-workspace .docList__size{display:none}
}
@container (max-width:419px){
  .folder-workspace .docList{--docList__columns:minmax(0,1fr) 48px}
  .folder-workspace .docList__header span:nth-child(4),
  .folder-workspace .docList__modified{display:none}
}
.folder-workspace .docGrid__card{position:relative}
.folder-workspace .docGrid__info-button{
  position:static;
  grid-row:3;
  justify-self:end;
  z-index:6;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:44px;
  height:44px;
  padding:0;
  border:0;
  border-radius:5px;
  background:rgba(255,255,255,.92);
  color:var(--ink-soft);
  opacity:1;
  pointer-events:auto;
  cursor:pointer;
  transition:opacity .15s ease,background-color .15s ease,color .15s ease;
}
.folder-workspace .docGrid__card:hover .docGrid__info-button,
.folder-workspace .docGrid__card:focus-within .docGrid__info-button,
.folder-workspace .docGrid__card.is-selected .docGrid__info-button{
  opacity:1;
  pointer-events:auto;
}
.folder-workspace .docGrid__info-button:hover{background:var(--paper-2);color:var(--pine);border:0}
.folder-workspace .docGrid__info-button:focus-visible{background:var(--paper-2);color:var(--pine);outline:2px solid var(--pine);outline-offset:2px}
.folder-workspace .docGrid__info-button .icon{width:16px;height:16px}
.folder-workspace .docList__actions .docGrid__info-button{
  position:static;
  opacity:1;
  pointer-events:auto;
  flex:none;
}
.folder-info-modal-panel{max-height:min(760px,calc(100vh - 2rem));overflow:hidden}
.folder-info-modal-body{padding:0;overflow:auto}
.folder-info-modal-head{display:flex;align-items:center;gap:12px;padding:20px 24px;border-bottom:1px solid var(--line)}
.folder-info-modal-icon{display:flex;align-items:center;justify-content:center;flex:none;width:40px;height:40px;color:var(--pine)}
.folder-info-modal-icon .icon{width:36px;height:36px}
.folder-info-modal-titles{min-width:0;flex:1}
.folder-info-modal-titles h2{margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:18px}
.folder-info-modal-titles p{margin:4px 0 0;color:var(--ink-soft);font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.folder-info-modal-content{display:grid;gap:20px;padding:20px 24px}
.folder-info-section{min-width:0}
.folder-info-section h3{margin:0 0 12px;font-size:13px;letter-spacing:.04em;text-transform:uppercase}
.folder-info-section-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
.folder-info-section-head h3{margin-bottom:12px}
.folder-info-section .document-detail-grid{margin:0}
.folder-info-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.folder-info-actions form{margin:0}
.folder-info-actions .btn-danger{color:var(--danger);border-color:var(--danger)}
@media(hover:none){
  .folder-workspace .docGrid__info-button{opacity:1;pointer-events:auto}
}
@media(max-width:600px){
  .folder-info-modal-panel{width:100%;max-height:calc(100vh - 1rem);margin-top:auto;border-radius:10px 10px 0 0}
  .folder-info-modal-head{padding:16px}
  .folder-info-modal-content{padding:16px}
}
.dashboard-workload-controls{display:flex;align-items:center;gap:.35rem}
.dashboard-workload-view-toggle{display:flex;align-items:center;border:1px solid var(--line);border-radius:6px;overflow:hidden}
.dashboard-workload-view-toggle button,.dashboard-workload-icon-button{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:.25rem;min-width:44px;min-height:44px;padding:.35rem;border:0;background:var(--paper);color:var(--ink-soft);cursor:pointer}
.dashboard-workload-view-toggle button+button{border-left:1px solid var(--line)}
.dashboard-workload-view-toggle button[aria-pressed="true"],.dashboard-workload-icon-button[aria-pressed="true"]{background:var(--paper-2);color:var(--pine)}
.dashboard-workload-view-toggle .icon,.dashboard-workload-icon-button>.icon{width:18px;height:18px}
.dashboard-workload-view-toggle button:focus-visible,.dashboard-workload-icon-button:focus-visible,.dashboard-workload-popover button:focus-visible,.dashboard-workload-popover input:focus-visible{outline:2px solid var(--pine);outline-offset:2px;z-index:1}
.topbar-contextual>.dashboard-workload-topbar-filter{position:relative;flex:0 0 auto}
.topbar-contextual>.dashboard-workload-topbar-filter>.filter-eye{width:2.75rem;height:2.75rem;margin:0;padding:.3rem;border:0;border-radius:999px;background:transparent;color:var(--ink-soft);list-style:none}
.topbar-contextual>.dashboard-workload-topbar-filter>.filter-eye::-webkit-details-marker{display:none}
.topbar-contextual>.dashboard-workload-topbar-filter>.filter-eye:hover{border-color:transparent;background:var(--paper-2);color:var(--pine)}
.topbar-contextual>.dashboard-workload-topbar-filter>.filter-eye:focus:not(:focus-visible){outline:none}
.dashboard-workload-menu .dashboard-workload-popover{position:absolute;z-index:70;top:calc(100% + .35rem);right:0;display:grid;width:min(18rem,calc(100vw - 1rem));min-width:0;gap:.55rem;padding:.55rem;border:1px solid var(--line);border-radius:6px;background:var(--surface-raised);box-shadow:0 6px 18px rgba(23,33,29,.1)}
.dashboard-workload-menu:not([open]) .dashboard-workload-popover{display:none}
.dashboard-workload-range-form{display:grid;gap:.35rem;margin:0;padding-bottom:.45rem;border-bottom:1px solid var(--line-soft)}
.dashboard-workload-date-range{display:grid;gap:.35rem}
.dashboard-workload-date-range .field{margin:0}
.dashboard-workload-date-range label{display:block;margin-bottom:.18rem;color:var(--ink-soft);font-size:.68rem}
.dashboard-workload-date-range input{width:100%;min-width:0;min-height:2.75rem;height:2.75rem;padding:.35rem .5rem;border:1px solid var(--line);border-radius:4px;background:var(--paper);color:var(--ink);font:inherit;font-size:.75rem}
.dashboard-workload-presets{display:grid;grid-template-columns:repeat(3,max-content);align-items:center;gap:0 .5rem;color:var(--ink-soft);font-size:.7rem}
.dashboard-workload-presets span{grid-column:1/-1;font-weight:600}
.dashboard-workload-presets a{display:inline-flex;align-items:center;min-height:44px;padding:0 .1rem;color:var(--pine);font-size:.7rem;white-space:nowrap;text-underline-offset:3px}
.dashboard-workload-presets a:focus-visible{outline:2px solid var(--pine);outline-offset:2px;border-radius:2px}
.dashboard-workload-hidden-count{position:absolute;right:-.15rem;top:-.15rem;min-width:1.1rem;padding:.05rem .22rem;border-radius:999px;background:var(--pine);color:#fff;font-size:.62rem;line-height:1.25;text-align:center;font-variant-numeric:tabular-nums}
.dashboard-workload-view-panel[hidden],.dashboard-workload-entry[hidden]{display:none!important}
.dashboard-workload-popover fieldset{display:grid;gap:.05rem;max-height:12rem;overflow:auto;margin:0;padding:0;border:0}
.dashboard-workload-popover legend{margin-bottom:.2rem;color:var(--ink-soft);font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.dashboard-workload-popover fieldset label{display:flex;align-items:center;gap:.45rem;min-height:44px;padding:.2rem .25rem;color:var(--ink);font-size:.74rem;cursor:pointer}
.dashboard-workload-popover fieldset input{width:1rem;height:1rem;flex:none}
.dashboard-workload-popover fieldset input[type=checkbox]{accent-color:var(--pine)}
.dashboard-workload-hidden-note,.dashboard-workload-empty{margin:.55rem 0;font-size:.8rem}
.dashboard-workload-view-panel{min-width:0}
.dashboard-workload-bars{display:grid;gap:.25rem;min-width:0}
.dashboard-workload-row{display:grid;grid-template-columns:minmax(8rem,12rem) minmax(4rem,1fr) auto;gap:.5rem;align-items:center;min-width:0;min-height:40px}
.dashboard-workload-name{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.78rem}
.dashboard-workload-stack{display:flex;width:100%;height:.5rem;overflow:hidden;border-radius:999px;background:var(--paper-2)}
.dashboard-workload-segment{display:block;min-width:2px;height:100%;background:var(--status-pending-text)}
.dashboard-workload-segment.is-pending,.dashboard-workload-values li.is-pending::before{background:var(--status-pending-text)}
.dashboard-workload-segment.is-overdue,.dashboard-workload-values li.is-overdue::before{background:var(--status-danger-text)}
.dashboard-workload-segment.is-assigned,.dashboard-workload-values li.is-assigned::before{background:var(--status-info-text)}
.dashboard-workload-segment.is-awaiting_completion,.dashboard-workload-values li.is-awaiting_completion::before{background:var(--status-success-text)}
.dashboard-workload-values{display:flex;align-items:center;justify-content:flex-end;gap:.25rem;margin:0;padding:0;list-style:none}
.dashboard-workload-values li:not(.visually-hidden){display:inline-flex;align-items:center;gap:.22rem;padding:.16rem .32rem;border:1px solid var(--line-soft);border-radius:999px;background:var(--surface-raised);color:var(--ink);font-size:.65rem;font-variant-numeric:tabular-nums;white-space:nowrap}
.dashboard-workload-values li::before{width:.38rem;height:.38rem;flex:none;border-radius:50%;content:""}
.dashboard-workload-inactive{grid-template-columns:minmax(8rem,12rem) 1fr;color:var(--ink-soft);font-size:.78rem}
.dashboard-workload-inactive[hidden]{display:none!important}
@media(max-width:700px){.dashboard-workload-row{grid-template-columns:minmax(5.5rem,7rem) minmax(2rem,.45fr) minmax(7rem,1fr);gap:.35rem}.dashboard-workload-values{gap:.15rem}.dashboard-workload-values li:not(.visually-hidden){gap:.15rem;padding:.14rem .22rem;font-size:.6rem}}
/* Shared request anatomy, scoped above generic document-file card layouts. */
.document-card.request-workspace-card{display:grid;grid-template-columns:minmax(0,1fr);grid-template-rows:none;align-content:start;align-items:start;gap:.5rem;height:auto;padding:.8rem 1rem;border-left:1px solid var(--line)}
.request-workspace-card .request-card-header{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:.5rem 1rem;min-width:0}
.request-workspace-card .request-card-header>h2{flex:1 1 16rem}
.request-workspace-card .cr-card-eyebrow{flex:1 1 16rem;min-width:0}
.request-workspace-card .request-row-state{flex:0 1 auto;max-width:100%}
.request-workspace-card .cr-reference{margin:0;font-size:.7rem;font-weight:600;color:var(--ink-soft)}
.request-workspace-card .request-row-main{display:block;min-width:0;width:100%}
.request-workspace-card .request-card-title,.request-workspace-card .cr-card-title{display:block;min-height:0;margin:0;padding:0;color:var(--ink);font-family:var(--font-body);font-size:1rem;font-weight:600;line-height:1.45;white-space:normal;overflow:visible;text-overflow:clip;overflow-wrap:break-word;cursor:inherit}
.request-workspace-card .document-description{max-width:none;margin:.3rem 0 0;overflow-wrap:break-word}
.request-workspace-card .document-title:hover{color:var(--ink);text-decoration:none}
.request-workspace-card .document-meta{grid-column:1/-1;grid-template-columns:repeat(auto-fit,minmax(min(100%,10rem),1fr));gap:.35rem 1rem;margin:0;padding-top:0;border-top:0}
.request-workspace-card .document-meta>div,.request-workspace-card .document-meta dd{min-width:0;overflow-wrap:break-word}
.request-workspace-card .request-card-footer{display:flex;grid-column:1/-1;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.25rem .75rem;padding-top:0;border-top:0;min-width:0}
.request-card-note{flex:1 1 14rem;min-width:0;color:var(--ink-soft);font-size:.7rem;overflow-wrap:break-word}
.request-workspace-card .request-card-detail{min-width:44px;min-height:44px;padding:.35rem .5rem;border:0;background:transparent;color:var(--pine);box-shadow:none}
.request-workspace-card .request-card-detail:hover{background:var(--paper-2);color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.request-workspace-card .request-card-detail:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
.request-workspace-card .request-card-detail .icon{width:.875rem;height:.875rem;flex:none}
.request-workspace-card .request-card-footer .btn,.request-results .list-table-actions .btn{min-height:44px;white-space:normal;text-align:left}
.request-workspace-card .status-badge,.request-results .list-table .status-badge{max-width:100%;white-space:normal;overflow-wrap:break-word}
.my-requests-workspace .list-table-title{overflow-wrap:break-word}
.my-requests-workspace .filter-actions{display:flex;align-items:end;gap:.5rem;flex-wrap:wrap}
@media(max-width:767px){
  .document-card.request-workspace-card{gap:.45rem;padding:.75rem}
  .request-workspace-card .request-card-header{display:grid;grid-template-columns:minmax(0,1fr);gap:.45rem}
  .request-workspace-card .request-row-state{justify-content:flex-start}
  .request-workspace-card .document-meta{grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem .75rem}
  .request-workspace-card .request-card-footer{align-items:flex-start}
}
@media(max-width:399px){.request-workspace-card .document-meta{grid-template-columns:minmax(0,1fr)}}
/* Approved original Design 2: type/reference header, bordered metadata grid. */
.document-card.request-workspace-card.request-structured-card{gap:0;padding:0;border:1px solid var(--line);border-radius:10px;background:var(--surface-raised);box-shadow:var(--shadow-sm);overflow:hidden}
.request-structured-card.request-workspace-card .request-card-header{display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;padding:.625rem 1rem;border-bottom:1px solid var(--line-soft);background:var(--paper-2)}
.request-structured-card .request-card-type{display:flex;align-items:center;gap:.55rem;min-width:0;color:var(--pine);font-size:.6875rem;font-weight:800;letter-spacing:.09em;line-height:1.3;text-transform:uppercase}
.request-structured-card .request-type-icon{display:inline-grid;place-items:center;flex:none;width:1.75rem;height:1.75rem;border:1px solid var(--line);border-radius:8px;background:var(--surface-raised)}
.request-structured-card .request-type-icon .icon{width:.9375rem;height:.9375rem}
.request-structured-card .request-row-state{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.request-structured-card.request-workspace-card .cr-reference{padding:.125rem .375rem;border:1px solid var(--line);border-radius:4px;background:var(--surface-raised);color:var(--ink-soft);font-family:monospace;font-size:.75rem;font-weight:600;line-height:1.4}
.request-structured-card.request-workspace-card .request-row-main{padding:1rem}
.request-structured-card.request-workspace-card .request-card-title,.request-structured-card.request-workspace-card .cr-card-title{min-height:0;font-size:1.125rem;font-weight:700;line-height:1.3;letter-spacing:-.01em}
.request-structured-card .request-card-description{display:grid;grid-template-columns:auto minmax(0,1fr);gap:.625rem;align-items:baseline;margin-top:.75rem;padding:.5625rem .6875rem;border-left:3px solid var(--line);border-radius:0 6px 6px 0;background:var(--paper)}
.request-structured-card .request-card-description>span{color:var(--ink-soft);font-size:.6875rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.request-structured-card.request-workspace-card .document-description{margin:0;color:var(--ink-soft);font-size:.8125rem;line-height:1.5}
.request-structured-card.request-workspace-card .document-meta{display:grid;gap:0;margin:.875rem 0 0;padding:0;border:1px solid var(--line-soft);border-radius:6px;overflow:hidden;background:var(--surface-raised)}
.request-structured-card-dr.request-workspace-card .document-meta{grid-template-columns:repeat(4,minmax(0,1fr))}
.request-structured-card-cr.request-workspace-card .document-meta,.request-structured-card-legacy.request-workspace-card .document-meta{grid-template-columns:repeat(3,minmax(0,1fr))}
.request-structured-card .document-meta>div{padding:.5625rem .6875rem;box-shadow:inset -1px 0 0 var(--line-soft),inset 0 -1px 0 var(--line-soft)}
.request-structured-card .document-meta dt{color:var(--ink-soft);font-size:.6875rem;font-weight:800;line-height:1.2;letter-spacing:.08em;text-transform:uppercase}
.request-structured-card .document-meta dd{margin:.1875rem 0 0;color:var(--ink);font-size:.8125rem;font-weight:600;line-height:1.4}
.request-structured-card.request-workspace-card .request-card-footer{align-items:center;gap:.75rem;padding:.6875rem 1rem;border-top:1px solid var(--line-soft);background:var(--paper)}
.request-structured-card .request-card-note{font-size:.75rem;line-height:1.4}
.request-structured-card.request-workspace-card .request-card-detail{justify-content:center;gap:.5rem;min-height:44px;padding:.5rem 1rem;border:1px solid var(--pine);border-radius:8px;background:var(--pine);color:#fff;font-size:.8125rem;font-weight:700;text-align:center}
.request-structured-card.request-workspace-card .request-card-detail:hover{background:var(--pine-hover);border-color:var(--pine-hover);color:#fff;text-decoration:none}
@media(max-width:760px){
  .request-structured-card.request-workspace-card .document-meta{grid-template-columns:repeat(2,minmax(0,1fr))}
  .request-structured-card.request-workspace-card .request-card-footer{flex-direction:column;align-items:stretch}
  .request-structured-card .request-card-note{flex-basis:auto}
  .request-structured-card.request-workspace-card .request-card-detail{width:100%}
  .request-structured-card .request-card-description{grid-template-columns:minmax(0,1fr);gap:.1875rem}
}
/* Phase 8: shared account toolbar and persistent notification history. */
.topbar-main .topbar-profile{display:block}
.topbar-main .topbar-left,.topbar-main .topbar-context{min-width:0}
.topbar-main .topbar-title{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.topbar-main .profile-chip .avatar{border-radius:50%;overflow:hidden}
.topbar-main .profile-chip .who strong{max-width:8rem}
.topbar-main .notif-panel{max-height:min(70dvh,32rem);overflow-y:auto;overscroll-behavior:contain}
.notification-history-link{display:flex;align-items:center;justify-content:space-between;gap:.5rem;min-height:44px;margin-top:.5rem;color:var(--pine);font-size:.8rem}
.notification-history-link .icon{width:1rem;height:1rem}
.notification-summary{display:grid;gap:.2rem}
.notification-history{list-style:none;margin:0;padding:0}
.notification-history-item{display:flex;align-items:flex-start;justify-content:space-between;gap:.8rem;padding:1rem 0;border-bottom:1px solid var(--line-soft)}
.notification-history-item>div{min-width:0}
.notification-history-item h2{font-size:.95rem;margin:.2rem 0;font-weight:600;overflow-wrap:break-word}
.notification-history-item p{font-size:.85rem;margin:.25rem 0;overflow-wrap:break-word}
.notification-history-item time,.notification-state{color:var(--ink-soft);font-size:.72rem}
.notification-history-item.is-unread .notification-state{color:var(--pine);font-weight:700}
.notification-history-actions{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.notification-history-actions .btn{min-height:44px}
.filter-count-summary{margin:0 0 .5rem;color:var(--ink-soft);font-size:.75rem}
/* Compact profile sections and request detail tabs reuse the existing engines. */
.profile-secondary-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--card-gap)}
.profile-secondary-grid>.card{min-width:0;margin:0}
.member-profile-page .member-profile-your-roles,.member-profile-page .member-profile-photo{margin:0;padding:0;border-top:0}
.member-profile-page .photo-editor{max-width:24rem}
.member-profile-page .member-profile-your-roles li{flex-wrap:wrap;min-width:0}
.member-profile-page .field input{max-width:100%}
.member-tasks-page .task-list>li{gap:.75rem;padding:.7rem 0}
.member-tasks-page .task-list-actions{flex-wrap:wrap;gap:.4rem}
.request-detail-tabs{min-width:0}
.request-detail-tabs>.document-modal-tabs{position:sticky;top:0;z-index:2;background:var(--surface-raised);margin:0 0 .75rem}
.request-detail-tabs>[data-doc-panel]{min-width:0;padding:.15rem 0;outline-offset:-2px}
.request-detail-tabs>[data-doc-panel][hidden]{display:none}
.request-detail-tabs .cr-section{padding:.65rem 0;border-top:0}
.request-detail-tabs .cr-section-heading{margin-bottom:.5rem}
.request-overview-groups{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,24rem),1fr));gap:.75rem;margin:.75rem 0}
.request-overview-groups>section{min-width:0;padding:.75rem;border:1px solid var(--line);border-radius:var(--radius-sm)}
.request-overview-groups h4{margin:0 0 .5rem;font-size:.875rem}
.request-overview-groups .cr-info-grid{grid-template-columns:minmax(0,1fr);margin:0}
.request-consent-evidence{margin:.5rem 0}
.request-consent-evidence>summary{min-height:44px;display:flex;align-items:center;color:var(--pine);cursor:pointer;font-size:.85rem}
.request-detail-tabs .cr-preview:has([data-file-content]:empty){height:auto;min-height:0;padding:.75rem}
.request-detail-tabs .cr-preview:has([data-file-content]:empty) [data-file-scroll]{display:none}
.document-modal .document-modal-head{padding:1rem;gap:.75rem;border-bottom:0}
.document-modal .document-modal-panel-content{padding:.85rem 1rem}
.document-modal .document-detail-grid{gap:.65rem 1rem}
.document-modal-simple{display:block;overflow-y:auto;overscroll-behavior:contain}
.document-modal-simple .document-modal-head{position:sticky;top:0;z-index:2;background:var(--card)}
.document-modal-simple .document-modal-panel-content{overflow:visible;scrollbar-gutter:auto}
.document-info-disclosure>summary{display:flex;align-items:center;min-height:44px;font-weight:700;cursor:pointer;list-style:revert}
.document-info-disclosure>summary::before{content:'+';margin-right:.5rem}
.document-info-disclosure[open]>summary::before{content:'−'}
.document-version-list .document-version-row{display:flex;flex-direction:row;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin:.65rem 0;padding:.75rem;border:1px solid var(--line);border-radius:var(--radius-sm)}
.document-version-row>div:first-child{flex:1 1 18rem;min-width:0}
.document-modal .document-sharing-form{margin-top:.75rem;padding-top:.75rem}
.uim-modal[id^="folder"] .uim-modal-head{border-bottom:0;padding:1rem 1rem .5rem}
.uim-modal[id^="folder"] .uim-modal-body{padding:.5rem 1rem}
.uim-modal[id^="folder"] .uim-modal-foot{border-top:0;padding:.5rem 1rem 1rem}
/* One existing Locations tree becomes the mobile drawer; no duplicate nav DOM. */
.folder-workspace .folder-drawer-open,.folder-workspace .folder-drawer-close,.folder-workspace .folder-mobile-search{display:none}
.folder-workspace .files-sidebar-link[aria-disabled=true]{color:var(--ink-soft);cursor:default}
.folder-workspace .files-sidebar-link[aria-disabled=true]:hover{background:transparent;color:var(--ink-soft)}
@media(max-width:899px){
  .folder-workspace .folder-mobile-search{display:inline-flex}
  .folder-workspace:has(.folder-locations.uim-modal) .folder-drawer-open{display:inline-flex}
  .folder-workspace .folder-locations.uim-modal{position:fixed;inset:0;z-index:1000;display:grid;grid-template-columns:minmax(0,1fr);justify-content:stretch;place-items:start;background:rgba(0,0,0,.35);padding:0;border:0;overflow:hidden;min-height:0}
  .folder-workspace .folder-locations.uim-modal[hidden]{display:none}
  .folder-workspace .folder-locations.uim-modal>.folder-locations-summary{display:none}
  .folder-workspace .folder-locations.uim-modal .folder-sidebar{position:relative;top:0;width:min(20rem,88vw);height:100dvh;max-height:100dvh;overflow-y:auto;overscroll-behavior:contain;margin:0;padding:.75rem;background:var(--surface-raised);border-radius:0;box-shadow:none}
  .folder-workspace .folder-locations.uim-modal .folder-drawer-close{position:sticky;top:0;z-index:1;display:flex;margin-left:auto;background:var(--surface-raised)}
  .folder-workspace .explorer-address{display:flex;flex-wrap:wrap;gap:.25rem;padding:.4rem}
  .folder-workspace .explorer-history{flex:none}
  .folder-workspace .explorer-path-bar{order:3;flex:1 1 100%;max-width:none;border-radius:4px}
  .folder-workspace .explorer-toolbar-actions{margin-left:auto}
  .folder-workspace .explorer-history [data-history-forward]{display:none}
  .folder-workspace .explorer-view-popover,.folder-workspace .explorer-menu-popover{max-width:calc(100vw - 1rem);max-height:65dvh;overflow:auto}
  .folder-workspace .document-search-prefix{display:none}
  .folder-workspace .document-list[data-document-view=list] .document-title,.folder-workspace .document-list[data-document-view=list] .folder-card-name{display:block;white-space:normal;overflow:visible;text-overflow:clip;-webkit-line-clamp:unset;overflow-wrap:break-word}
  .folder-workspace .document-list[data-document-view=grid] .document-title{display:block;overflow:visible;-webkit-line-clamp:unset;overflow-wrap:break-word}
}
@media(max-width:767px){
  .topbar-main{gap:.35rem;padding-inline:.5rem}
  .topbar-main .topbar-right{gap:.25rem;min-width:0}
  .topbar-main .topbar-context{max-width:8rem}
  .topbar-main .notif-panel{position:fixed;inset:calc(var(--topbar-height) + .25rem) .5rem auto .5rem;width:auto;max-width:none}
  .profile-secondary-grid{grid-template-columns:minmax(0,1fr)}
  .notification-history-item{flex-direction:column;gap:.5rem}
  .member-tasks-page .task-list>li{align-items:flex-start;flex-direction:column}
  .request-detail-tabs>.document-modal-tabs{gap:.15rem;flex-wrap:wrap;overflow:visible}
  .request-detail-tabs>.document-modal-tabs button{min-height:44px;padding:.4rem .6rem}
}
</style>
@unless(request()->routeIs('member.documents*', 'member.folders*', 'admin.documents*', 'admin.folders*'))
<link rel="stylesheet" href="{{ asset('css/v26.css') }}?v={{ filemtime(public_path('css/v26.css')) }}" />
@endunless
<link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v={{ filemtime(public_path('css/sidebar.css')) }}" />
<link rel="stylesheet" href="{{ asset('css/selected-reworks.css') }}?v={{ filemtime(public_path('css/selected-reworks.css')) }}" />
@if(request()->routeIs('member.documents*', 'member.folders*', 'admin.documents*', 'admin.folders*'))
<link rel="stylesheet" href="{{ asset('css/documents-workspace-v2.css') }}?v={{ filemtime(public_path('css/documents-workspace-v2.css')) }}" />
@endif
<link rel="stylesheet" href="{{ asset('css/workspace-reference.css') }}?v={{ filemtime(public_path('css/workspace-reference.css')) }}" />
<link rel="stylesheet" href="{{ asset('css/modal-reference.css') }}?v={{ filemtime(public_path('css/modal-reference.css')) }}" />
<link rel="stylesheet" href="{{ asset('css/mobile-bottom-sheets.css') }}?v={{ filemtime(public_path('css/mobile-bottom-sheets.css')) }}" />
<link rel="stylesheet" href="{{ asset('css/scroll-discovery.css') }}?v={{ filemtime(public_path('css/scroll-discovery.css')) }}" />
<noscript><style>.request-detail-tabs>[data-doc-panel][hidden]{display:block!important}.request-detail-tabs>.document-modal-tabs{display:none}</style></noscript>
</head>
<body>
@yield('body')
@auth
  <x-help-center />
@endauth
{{-- Mounted once here so admin, member, and auth views share one dialog + one notification stack. --}}
<x-confirm-modal />
<x-notifications />
<script src="{{ asset('js/uim-confirm.js') }}?v={{ filemtime(public_path('js/uim-confirm.js')) }}" defer></script>
<script src="{{ asset('js/sidebar.js') }}" defer></script>
<script src="{{ asset('js/portal-nav.js') }}" defer></script>
<script src="{{ asset('js/csp-dom.js') }}" defer></script>
<script type="module" src="{{ asset('js/ui.js') }}"></script>
</body>
</html>
