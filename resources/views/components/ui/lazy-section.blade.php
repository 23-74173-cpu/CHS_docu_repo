{{--
  Deferred below-the-fold section. Two modes:
  - Hydrate (default): the section HTML is FULLY SERVER-RENDERED inside the
    hidden body (SEO + first paint intact, zero client fetching). The section
    reveals with a short fade when it nears the viewport. Works with no JS
    via the noscript style override below.
  - Fetch (`src`): the body starts empty and is filled from a same-origin
    endpoint; failures render an inline "Couldn't load — Retry" state
    (keyboard-operable, announced via role="status"), never a full error page.
  Accessibility: aria-busy while loading, role="region" with a label, focus
  is never stolen. Anchor links to content inside are honored (ui.js hydrates
  the target section before the browser scrolls).
--}}
@props(['id' => null, 'label' => 'Content section', 'src' => null, 'minHeight' => null, 'loadingLabel' => null])
@php
  $id = $id ?: 'lz-'.\Illuminate\Support\Str::random(8);
  $loadingLabel = $loadingLabel ?: 'Preparing '.lcfirst($label);
@endphp
<div id="{{ $id }}" class="ui-lazy" role="region" aria-label="{{ $label }}"
  data-lazy-section @if($src) data-lazy-src="{{ $src }}" @endif aria-busy="true">
  <div class="ui-lazy-skel"@if($minHeight) style="min-height:{{ $minHeight }}"@endif aria-hidden="true">
    {{ $skeleton ?? '' }}
    @if(!isset($skeleton))
      {{-- Compact visible loading row; the status line below announces it. --}}
      <div class="ui-lazy-loading"><span class="chs-loader"><img src="{{ asset('assets/logos/chs-sc-logo.webp') }}" alt="" width="32" height="32" /></span><span>{{ $loadingLabel }}</span></div>
      <x-ui.skeleton variant="block" />
      <x-ui.skeleton variant="line" width="70%" />
    @endif
  </div>
  <div class="ui-lazy-body" hidden>
    {{ $slot }}
  </div>
  <p class="ui-lazy-status ui-visually-hidden" role="status">{{ $loadingLabel }}</p>
  <noscript><style>#{{ $id }} .ui-lazy-body{display:block!important}#{{ $id }} .ui-lazy-skel{display:none!important}</style></noscript>
</div>
