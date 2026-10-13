{{--
  Shared KPI/stat card: one radius, border, padding spec.
  Props: value, label, href (optional link wrapper).
--}}
@props(['value', 'label', 'href' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="stat-tile ui-stat" {{ $attributes }}>
  <strong>{{ $value }}</strong><span>{{ $label }}</span>
</{{ $tag }}>
