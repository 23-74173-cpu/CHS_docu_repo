{{--
  Shared dashboard stat card: horizontal [icon tile][number][label] row.
  One component drives the KPI row and the Pending-work grid so they stay
  consistent. Props: value (int), label, icon, href (optional link wrapper),
  tone (neutral|pending|danger), soft (lighter chrome for nested cards).
  Zero values always render muted; pending/danger tones accent non-zero
  values with amber/red. Icons are aria-hidden via x-icon.
--}}
@props(['value', 'label', 'icon' => 'info', 'href' => null, 'tone' => 'neutral', 'soft' => false])
@php
  $numeric = is_numeric($value) ? (int) $value : 0;
  $tag = $href ? 'a' : 'div';
  $classes = 'stat-card stat-card--'.$tone.($numeric === 0 ? ' is-zero' : '').($soft ? ' stat-card--soft' : '');
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="{{ $classes }}" {{ $attributes }}>
  <span class="stat-card-icon" aria-hidden="true"><x-icon :name="$icon" /></span><strong class="stat-card-number">{{ number_format($numeric) }}</strong><span class="stat-card-label" title="{{ $label }}">{{ $label }}</span>
</{{ $tag }}>
