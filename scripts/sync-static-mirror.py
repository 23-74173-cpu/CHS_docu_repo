#!/usr/bin/env python3
"""Single-source workflow: resources/views/uim.blade.php is canonical.

Regenerate the static mirror (index.html, repo root) from the Blade view:

    python3 scripts/sync-static-mirror.py

The script reverses the Blade-only wirings (locale, @json data merge) and
restores the static draft header. It then runs sanity checks (JS parses,
no Blade tags remain, key contracts intact) and only writes on success.
"""
import pathlib
import re
import subprocess
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
BLADE = ROOT / "resources" / "views" / "uim.blade.php"
STATIC = ROOT / "index.html"

STATIC_HEADER = """<!doctype html>
<!--
  CHS Student Council, Unified Internal Mechanism (Landing Page)
  Static mirror. Single source: resources/views/uim.blade.php.
  Regenerate with: python3 scripts/sync-static-mirror.py (do not hand-edit).
  (1) DATA: replace `const DATA = {...}` with fresh data. All
      committees / members / leaders render from DATA via JS.
      No hardcoded committee markup.
  (2) SHOW_MEMBER_EMAILS flag: if true, render `mailto:` links per member;
      if false, render a "Contact" button that opens the contact modal prefilled.
  (3) Form types + data-endpoint patterns (stubbed submit, no network):
        - funds      → data-endpoint="/committees/{id}/requests"  data-form-type="funds"
        - assistance → data-endpoint="/committees/{id}/requests"  data-form-type="assistance"
        - tracking   → data-endpoint="/committees/{id}/requests"  data-form-type="tracking"
      Contact form → data-endpoint="/contact" data-form-type="contact".
  (4) Font files expected in /assets/fonts/:
        - /assets/fonts/Batica.woff2      (Display, "Batica")
        - /assets/fonts/Mayonnaise.woff2  (Display fallback, "Mayonnaise")
      Body/UI uses Google Font "Onest" (400, 500, 600) via Google Fonts CDN.
-->"""

REPLACEMENTS = [
    ('<html lang="{{ str_replace(\'_\', \'-\', app()->getLocale()) }}">',
     '<html lang="en">'),
    ("const SHOW_MEMBER_EMAILS = @json(($showMemberEmails ?? false));",
     "const SHOW_MEMBER_EMAILS = false;"),
    ("const FALLBACK_DATA = {", "const DATA = {"),
    ("const SERVER_DATA = @json($uim ?? null);\nconst DATA = SERVER_DATA ?? FALLBACK_DATA;\n", ""),
    ("/* ============ DATA (server $uim merged over fallback) ============ */",
     "/* ============ DATA (replace with Laravel data in Blade) ============ */"),
    # Static mirror has no asset() helper: link the built CSS directly.
    ("""<link rel="stylesheet" href="{{ asset('css/ui.css') }}" />""",
     '<link rel="stylesheet" href="/css/ui.css" />'),
    # Static mirror has no asset() helper: favicons become root-relative.
    ("""<link rel="icon" href="{{ asset('favicon.ico') }}?v=fa5fdb58" sizes="16x16 32x32 48x48" />""",
     '<link rel="icon" href="/favicon.ico?v=fa5fdb58" sizes="16x16 32x32 48x48" />'),
    ("""<link rel="icon" href="{{ asset('favicon.svg') }}?v=e247216b" type="image/svg+xml" />""",
     '<link rel="icon" href="/favicon.svg?v=e247216b" type="image/svg+xml" />'),
    ("""<link rel="icon" href="{{ asset('favicon-32.png') }}?v=dca576b7" sizes="32x32" type="image/png" />""",
     '<link rel="icon" href="/favicon-32.png?v=dca576b7" sizes="32x32" type="image/png" />'),
    ("""<link rel="icon" href="{{ asset('favicon-192.png') }}?v=7cb18e36" sizes="192x192" type="image/png" />""",
     '<link rel="icon" href="/favicon-192.png?v=7cb18e36" sizes="192x192" type="image/png" />'),
    ("""<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=c4942cef" sizes="180x180" />""",
     '<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=c4942cef" sizes="180x180" />'),
    # Static mirror cannot render Blade components: expand the hero to the
    # equivalent eager <img> (keeps id="heroImg" for the slider script).
    ("""<x-ui.img id="heroImg" src="/assets/hero/hero-council.webp" alt="" :priority="true" :width="1600" :height="900" />""",
     '<img id="heroImg" src="/assets/hero/hero-council.webp" alt="" loading="eager" decoding="async" fetchpriority="high" width="1600" height="900" onerror="this.remove()" />'),
]


def main() -> int:
    src = BLADE.read_text()
    # Drop the leading {{-- Blade contract --}} block.
    src = re.sub(r"^\{\{--.*?--\}\}\n", "", src, count=1, flags=re.S)
    # The draft preview banner is server-rendered; the static mirror has no preview mode.
    src = re.sub(r"@if\(!empty\(\$preview\)\)\n.*?\n@endif\n", "", src, count=1, flags=re.S)
    # Swap the canonical HTML doc comment for the static-mirror header.
    src = re.sub(r"<!doctype html>\n<!--.*?-->", STATIC_HEADER, src, count=1, flags=re.S)
    for old, new in REPLACEMENTS:
        if old not in src:
            print(f"FAIL: pattern missing in Blade source: {old[:70]!r}")
            return 1
        src = src.replace(old, new, 1)
    leftovers = re.findall(r"\{\{|@json|@if\b|@endif|@csrf|@method|@foreach|@endforeach|@forelse|@empty|@endforelse|@php|@endphp", src)
    if leftovers:
        print(f"FAIL: Blade tags remain after sync: {sorted(set(leftovers))}")
        return 1
    m = re.search(r'<script type="module">(.*?)</script>', src, re.S)
    if not m:
        print("FAIL: module script not found")
        return 1
    tmp = pathlib.Path("/tmp/sync-check.mjs")
    tmp.write_text(m.group(1))
    r = subprocess.run(["node", "--check", str(tmp)], capture_output=True, text=True)
    if r.returncode != 0:
        print("FAIL: mirrored JS does not parse:\n" + r.stderr[:500])
        return 1
    for token in ["const DATA =", "data-endpoint", "new Lenis({ smoothWheel: true })",
                  "committees.length > 10 ? 6 : 5", "LOADER_MIN_MS=700"]:
        if token not in src:
            print(f"FAIL: contract token lost: {token!r}")
            return 1
    STATIC.write_text(src)
    print(f"OK: wrote {STATIC} ({len(src)} bytes), JS parses, contracts intact")
    return 0


if __name__ == "__main__":
    sys.exit(main())
