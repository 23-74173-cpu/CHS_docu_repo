<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>@yield('title', 'Portal') — CHS SC · UIM</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&display=swap" rel="stylesheet" />
<style>
/* TODO: confirm web-font license */
@font-face{font-family:"Batica";src:url("/assets/fonts/Batica.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
@font-face{font-family:"Mayonnaise";src:url("/assets/fonts/Mayonnaise.woff2") format("woff2");font-display:swap;font-weight:400 700;font-style:normal}
:root{
--paper:#F7F3EB;--paper-2:#EFE8D7;--card:#FFFDF7;
--ink:#17211D;--ink-soft:#4C5752;
--line:#D9D0BC;--line-soft:#E4DCC9;
--pine:#1E4E3C;--pine-hover:#163A2D;
--lime-deep:#8FA01B;--danger:#B3261E;
--font-display:"Batica","Mayonnaise",Georgia,serif;
--font-body:"Onest",system-ui,-apple-system,"Segoe UI",sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
body{background:var(--paper);color:var(--ink);font-family:var(--font-body);font-size:1rem;line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:inherit}
:focus-visible{outline:2px solid var(--pine);outline-offset:2px;border-radius:2px}
.wrap{max-width:72rem;margin:0 auto;padding:1.5rem}
@media(min-width:640px){.wrap{padding:2.5rem}}
h1{font-family:var(--font-display);font-weight:500;font-size:1.9rem;line-height:1.15;letter-spacing:-.01em}
h2{font-family:var(--font-display);font-weight:500;font-size:1.4rem;line-height:1.2;margin:2rem 0 1rem}
.muted{color:var(--ink-soft);font-size:.875rem}
.muted a{color:var(--pine);text-decoration:underline;text-underline-offset:3px}
.card{background:var(--card);border:1px solid var(--line);border-radius:4px;padding:1.5rem;margin-top:1.25rem}
label{display:block;font-size:.82rem;font-weight:600;margin-bottom:.375rem}
input[type=text],input[type=email],input[type=password],input[type=number],select,textarea{background:var(--card);border:1px solid var(--line);border-radius:3px;color:var(--ink);padding:.7rem .9rem;font:inherit;font-size:.9rem;width:100%}
input:hover,select:hover,textarea:hover{border-color:var(--pine)}
textarea{min-height:5rem;resize:vertical}
input[type=file]{font-size:.85rem;max-width:100%}
.field{margin-bottom:1rem;text-align:left}
.grid2{display:grid;gap:1rem;grid-template-columns:1fr}
@media(min-width:768px){.grid2{grid-template-columns:1fr 1fr}}
.btn{display:inline-flex;align-items:center;gap:.5rem;border-radius:3px;padding:.7rem 1.4rem;font-size:.875rem;font-weight:500;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .18s,color .18s,border-color .18s}
.btn-primary{background:var(--pine);color:var(--paper)}
.btn-primary:hover{background:var(--pine-hover)}
.btn-outline{border-color:var(--pine);color:var(--pine);background:none}
.btn-outline:hover{background:var(--pine);color:var(--paper)}
.btn-quiet{border-color:var(--ink);color:var(--ink);background:none}
.btn-quiet:hover{background:var(--ink);color:var(--paper)}
.btn-danger{border-color:var(--danger);color:var(--danger);background:none}
.btn-danger:hover{background:var(--danger);color:#fff}
.actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem}
.alert{border-radius:4px;padding:.8rem 1rem;margin-top:1.25rem;font-size:.9rem}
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
@media(min-width:1024px){.layout{flex-direction:row}}
.sidebar{background:var(--paper-2);border-bottom:1px solid var(--line);padding:1.25rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center}
@media(min-width:1024px){.sidebar{flex-direction:column;align-items:stretch;width:15rem;flex:none;border-bottom:0;border-right:1px solid var(--line);padding:1.5rem 1rem;gap:.25rem}}
.sidebar .brand{font-weight:600;margin-bottom:.5rem;padding:0 .5rem}
@media(min-width:1024px){.sidebar .brand{margin-bottom:1.25rem}}
.sidebar a{padding:.55rem .75rem;border-radius:3px;text-decoration:none;font-size:.9rem;color:var(--ink-soft)}
.sidebar a:hover{color:var(--pine)}
.sidebar a.active{background:var(--pine);color:var(--paper)}
.main{flex:1;min-width:0}
.member-row-form{display:grid;gap:.75rem;grid-template-columns:1fr;border-top:1px solid var(--line);padding:1rem 0}
@media(min-width:768px){.member-row-form{grid-template-columns:2fr 2fr 1fr auto;align-items:end}}
img{max-width:100%}
/* Centered auth screens (login): card centered horizontally and vertically */
.auth-page{min-height:100svh;display:flex;align-items:center;justify-content:center;padding:1.5rem}
.auth-card{width:100%;max-width:26rem;text-align:center}
.auth-brand{display:inline-flex;align-items:center;gap:.6rem;font-weight:600}
.auth-mark{width:2.25rem;height:2.25rem;flex:none;background:var(--pine);color:var(--paper);display:inline-flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:.85rem;border-radius:3px}
.auth-card h1{margin-top:1rem}
.auth-card .muted{margin-top:.35rem}
.auth-card .actions{justify-content:center}
.auth-foot{margin-top:1rem}
@media(prefers-reduced-motion:reduce){
*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
}
</style>
</head>
<body>
@yield('body')
</body>
</html>
