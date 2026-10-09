<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>@yield('title', 'Portal') — CHS SC · UIM</title>
<style>
:root{
--bg:#001a22;--bg-raised:#00262f;--surface:#003347;--brand:#004358;--brand-2:#1f8a70;
--accent:#bedb39;--accent-2:#ffe11b;--ink:#ede8d0;--ink-soft:rgba(237,232,208,.62);
--hairline:rgba(237,232,208,.14);--on-accent:#00262f;--danger:#e0685c;
}
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
body{background:var(--bg);color:var(--ink);font-family:"Onest",system-ui,sans-serif;font-size:1rem;line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:inherit}
:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.wrap{max-width:72rem;margin:0 auto;padding:1.5rem}
@media(min-width:640px){.wrap{padding:2.5rem}}
h1{font-size:1.75rem;font-weight:600;line-height:1.2}
h2{font-size:1.25rem;font-weight:600;margin:2rem 0 1rem}
.muted{color:var(--ink-soft);font-size:.875rem}
.card{background:var(--surface);border:1px solid var(--hairline);border-radius:.75rem;padding:1.5rem;margin-top:1.25rem}
label{display:block;font-size:.8rem;color:var(--ink-soft);margin-bottom:.375rem}
input[type=text],input[type=email],input[type=password],input[type=number],select,textarea{background:var(--bg-raised);border:1px solid var(--hairline);border-radius:.5rem;color:var(--ink);padding:.7rem .9rem;font:inherit;font-size:.9rem;width:100%}
textarea{min-height:5rem;resize:vertical}
input[type=file]{font-size:.85rem;max-width:100%}
.field{margin-bottom:1rem}
.grid2{display:grid;gap:1rem;grid-template-columns:1fr}
@media(min-width:768px){.grid2{grid-template-columns:1fr 1fr}}
.btn{display:inline-flex;align-items:center;gap:.5rem;border-radius:62.5rem;padding:.7rem 1.4rem;font-size:.875rem;font-weight:500;border:1px solid transparent;cursor:pointer;text-decoration:none}
.btn-primary{background:var(--accent);color:var(--on-accent)}
.btn-primary:hover{background:var(--accent-2)}
.btn-outline{border-color:var(--accent);color:var(--accent);background:none}
.btn-outline:hover{background:var(--accent);color:var(--on-accent)}
.btn-quiet{border-color:var(--hairline);color:var(--ink);background:none}
.btn-quiet:hover{border-color:var(--accent);color:var(--accent)}
.btn-danger{border-color:var(--danger);color:var(--danger);background:none}
.btn-danger:hover{background:var(--danger);color:var(--bg)}
.actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem}
.alert{border-radius:.5rem;padding:.8rem 1rem;margin-top:1.25rem;font-size:.9rem}
.alert-ok{background:rgba(31,138,112,.18);border:1px solid var(--brand-2)}
.alert-err{background:rgba(224,104,92,.12);border:1px solid var(--danger)}
ul.errors{list-style:none;display:grid;gap:.25rem}
table{width:100%;border-collapse:collapse;font-size:.9rem;margin-top:1rem}
th{font-size:.75rem;color:var(--ink-soft);font-weight:500;text-align:left;padding:.6rem .75rem;border-bottom:1px solid var(--hairline)}
td{padding:.7rem .75rem;border-top:1px solid var(--hairline);vertical-align:top}
tr:first-child td{border-top:0}
.pill{display:inline-block;font-size:.75rem;border-radius:62.5rem;padding:.2rem .7rem;border:1px solid var(--hairline);color:var(--ink-soft)}
.pill-published{border-color:var(--brand-2);color:var(--ink)}
.pill-changed{border-color:var(--accent-2);color:var(--accent-2)}
.thumb{width:5rem;height:5rem;object-fit:cover;border-radius:.5rem;border:1px solid var(--hairline);background:var(--bg-raised)}
.thumb-wide{width:10rem;height:5.5rem}
.inline-form{display:inline}
.topbar{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}
.topbar nav{display:flex;gap:1rem;font-size:.875rem;align-items:center}
.topbar nav a{opacity:.8;text-decoration:none}
.topbar nav a:hover,.topbar nav a.active{opacity:1;color:var(--accent)}
.layout{display:flex;min-height:100svh;flex-direction:column}
@media(min-width:1024px){.layout{flex-direction:row}}
.sidebar{background:var(--bg-raised);border-bottom:1px solid var(--hairline);padding:1.25rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center}
@media(min-width:1024px){.sidebar{flex-direction:column;align-items:stretch;width:15rem;flex:none;border-bottom:0;border-right:1px solid var(--hairline);padding:1.5rem 1rem;gap:.25rem}}
.sidebar .brand{font-weight:600;margin-bottom:.5rem;padding:0 .5rem}
@media(min-width:1024px){.sidebar .brand{margin-bottom:1.25rem}}
.sidebar a{padding:.55rem .75rem;border-radius:.5rem;text-decoration:none;font-size:.9rem;color:var(--ink-soft)}
.sidebar a:hover{color:var(--ink)}
.sidebar a.active{background:var(--surface);color:var(--accent)}
.main{flex:1;min-width:0}
.member-row-form{display:grid;gap:.75rem;grid-template-columns:1fr;border-top:1px solid var(--hairline);padding:1rem 0}
@media(min-width:768px){.member-row-form{grid-template-columns:2fr 2fr 1fr auto;align-items:end}}
img{max-width:100%}
</style>
</head>
<body>
@yield('body')
</body>
</html>
