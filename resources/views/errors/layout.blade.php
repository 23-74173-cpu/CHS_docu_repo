{{--
  Standalone error layout. Deliberately NOT extending layouts.base: error
  pages must render even when the session/cache/database stores are down,
  so this layout makes zero database calls, uses no view composers, fetches
  no external assets, and reads auth only defensively (the handler resolves
  role-aware links with try/catch and passes plain strings in).
  Variables (all provided by the exception handler, never trusted input):
    $code, $title, $explanation, $ref, $primaryUrl, $primaryLabel.
  Optional section: 'extra' (page-specific actions such as retry countdowns).
--}}
@php
  $code = $code ?? 500;
  $title = $title ?? 'Something went wrong';
  $explanation = $explanation ?? 'Sorry — something broke on our side. Please try again.';
  $ref = $ref ?? null;
  $section = $section ?? null;
  $process = $process ?? null;
  $primaryUrl = $primaryUrl ?? '/';
  $primaryLabel = $primaryLabel ?? 'Back to home';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>{{ $title }} — CHS SC · UIM</title>
<link rel="icon" href="{{ asset('favicon.ico') }}?v=fa5fdb58" sizes="16x16 32x32 48x48" />
<link rel="icon" href="{{ asset('favicon.svg') }}?v=e247216b" type="image/svg+xml" />
<link rel="icon" href="{{ asset('favicon-32.png') }}?v=dca576b7" sizes="32x32" type="image/png" />
<link rel="icon" href="{{ asset('favicon-192.png') }}?v=7cb18e36" sizes="192x192" type="image/png" />
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=c4942cef" sizes="180x180" />
<link rel="stylesheet" href="{{ asset('css/ui.css') }}" />
<style>
:root{
  --paper:#F7F3EB;--paper-2:#EFE8D7;--card:#FFFDF7;
  --ink:#17211D;--ink-soft:#4C5752;
  --line:#D9D0BC;
  --pine:#1E4E3C;--pine-hover:#163A2D;
  --danger:#B3261E;
  --radius-md:12px;
  --font-display:"Poppins",system-ui,-apple-system,"Segoe UI",sans-serif;
  --font-body:"Onest",system-ui,-apple-system,"Segoe UI",sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
body{background:var(--paper);color:var(--ink);font-family:var(--font-body);font-size:var(--fs-body);line-height:var(--leading-body);-webkit-font-smoothing:antialiased}
:focus-visible{outline:2px solid var(--pine);outline-offset:3px;border-radius:2px}
.err-wrap{min-height:100svh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:2rem 1.5rem;gap:0}
.err-code{margin-top:1.25rem;font-size:.8rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--ink-soft)}
.err-wrap h1{font-family:var(--font-display);font-weight:500;font-size:clamp(1.75rem,1rem + 4.4vw,3rem);line-height:1.1;letter-spacing:-.01em;margin-top:.5rem;max-width:20ch;text-wrap:balance}
.err-explain{margin-top:.9rem;color:var(--ink-soft);max-width:52ch}
.err-ref{margin-top:1rem;font-size:.82rem;color:var(--ink-soft)}
 .err-ref code{font-family:ui-monospace,monospace;background:var(--paper-2);border:1px solid var(--line);border-radius:4px;padding:.1rem .45rem}
 .err-diagnostics{margin-top:1rem;display:grid;gap:.45rem;text-align:left;width:min(100%,38rem);padding:1rem;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--card)}
 .err-diagnostics p{font-size:.82rem;color:var(--ink-soft);overflow-wrap:anywhere}
 .err-diagnostics strong{color:var(--ink)}
 .err-diagnostics code{font-family:ui-monospace,monospace;overflow-wrap:anywhere}
.err-actions{margin-top:1.75rem;display:flex;gap:.75rem;flex-wrap:wrap;justify-content:center}
.err-btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;border-radius:3px;padding:.7rem 1.4rem;min-height:2.75rem;font-size:.875rem;font-weight:500;text-decoration:none;border:1px solid var(--pine);color:var(--pine);background:none;cursor:pointer}
.err-btn-primary{background:var(--pine);color:var(--paper)}
.err-btn-primary:hover{background:var(--pine-hover)}
.err-note{margin-top:1.25rem;font-size:.85rem;color:var(--ink-soft);max-width:52ch}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<main class="err-wrap">
  <x-brand-logo size="lg" />
  <p class="err-code">Error {{ $code }}</p>
  <h1>{{ $title }}</h1>
  <p class="err-explain">{{ $explanation }}</p>
  @if(!empty($ref))
    <p class="err-ref">Reference: <code>{{ $ref }}</code> — quote this if you contact support.</p>
  @endif
  @if(!empty($section) || !empty($process))
    <section class="err-diagnostics" aria-label="Error troubleshooting details">
      @if(!empty($section))<p><strong>Section:</strong> {{ $section }}</p>@endif
      @if(!empty($process))<p><strong>Process:</strong> <code>{{ $process }}</code></p>@endif
      @if(!empty($ref))<p><strong>Copyable report:</strong> <code>Reference {{ $ref }} · {{ $section }} · {{ $process }}</code></p>@endif
    </section>
  @endif
  <div class="err-actions">
    <a class="err-btn err-btn-primary" href="{{ $primaryUrl }}">{{ $primaryLabel }}</a>
    @yield('extra')
    <a class="err-btn" href="{{ $primaryUrl }}" data-history-back>Go back</a>
  </div>
</main>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(function () {
  var back = document.querySelector('[data-history-back]');
  if (!back) return;
  back.addEventListener('click', function (event) {
    if (window.history.length > 1) {
      event.preventDefault();
      window.history.back();
    }
  });
})();
</script>
</body>
</html>
