{{--
  Neutral seal placeholder for the hero logo carousel. Temporary artwork
  until official logo files are supplied: a double-ring seal with the
  slide number, pine on cream. Replace the <svg> (or the whole partial)
  with real artwork without touching the carousel around it.
--}}
@props(['number' => 1])
<span class="logo-seal" aria-hidden="true">
  <svg viewBox="0 0 120 120" fill="none" stroke="currentColor" aria-hidden="true" focusable="false">
    <circle cx="60" cy="60" r="56" stroke-width="2"/>
    <circle cx="60" cy="60" r="47" stroke-width="1" opacity=".45"/>
    <text x="60" y="62" text-anchor="middle" dominant-baseline="central" stroke="none" font-size="30">{{ sprintf('%02d', $number) }}</text>
  </svg>
</span>
