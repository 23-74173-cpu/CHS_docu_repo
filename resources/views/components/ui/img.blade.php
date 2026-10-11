{{--
  Lazy image convention. Every <img> in the app goes through here.
  - loading="lazy" + decoding="async" by default; `priority` opts the single
    above-the-fold/LCP image per page into eager + fetchpriority="high".
  - width+height (or ratio) are REQUIRED so the box reserves space (no CLS).
  - Neutral placeholder background until load; fade-in on load; neutral
    fallback block (never a broken-image icon) on error. Pass a `fallback`
    slot to replace the default neutral block (e.g. a designed empty state).
  - `bare` opts out of all box styling for marks like the department logo:
    transparent background, no border/shadow/radius clipping, no fade (the
    image simply renders). Lazy/eager, dimensions, and the error fallback
    are unchanged. Photos keep the default placeholder behavior.
  - Pure server markup + inline handlers: works with no external JS.
--}}
@props([
    'src',
    'alt' => '',
    'width' => null,
    'height' => null,
    'ratio' => null,
    'priority' => false,
    'srcset' => null,
    'sizes' => null,
    'class' => '',
    'id' => null,
    'referrerpolicy' => null,
    'bare' => false,
])
@php
if ((!$width || !$height) && !$ratio) {
    throw new InvalidArgumentException('x-ui.img requires width+height or ratio to prevent layout shift.');
}
$loading = $priority ? 'eager' : 'lazy';
@endphp
<span class="ui-img{{ $ratio ? ' ui-img-ratio' : '' }}{{ $bare ? ' ui-img-bare' : '' }}"@if($ratio) style="--ui-ratio:{{ $ratio }}"@endif>
  <img class="ui-img-el{{ $class ? ' '.$class : '' }}"
    @if($id) id="{{ $id }}" @endif
    src="{{ $src }}" alt="{{ $alt }}"
    loading="{{ $loading }}" decoding="async"
    @if($priority) fetchpriority="high" @endif
    @if($width) width="{{ $width }}" @endif
    @if($height) height="{{ $height }}" @endif
    @if($srcset) srcset="{{ $srcset }}" @endif
    @if($sizes) sizes="{{ $sizes }}" @endif
    @if($referrerpolicy) referrerpolicy="{{ $referrerpolicy }}" @endif
    onload="this.closest('.ui-img').classList.add('is-loaded')"
    onerror="this.closest('.ui-img').classList.add('is-broken');this.remove()" />
  <span class="ui-img-fallback" aria-hidden="true">
    @if(isset($fallback))
      {{ $fallback }}
    @else
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/></svg>
      <span class="ui-visually-hidden">Image unavailable</span>
    @endif
  </span>
</span>
