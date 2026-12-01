{{--
  Shared dashboard stat card: [icon tile] beside stacked [number][label].
  One component drives the KPI row and the Pending-work grid so they stay
  consistent. Props: value (int), label, icon, href (optional link wrapper),
  tone (neutral|pending|danger), soft (lighter chrome for nested cards).
  Zero values always render muted; pending/danger tones accent non-zero
  values with amber/red. Icons are aria-hidden via x-icon.
--}}
@props(['value', 'label', 'icon' => 'info', 'href' => null, 'tone' => 'neutral', 'soft' => false, 'description' => null, 'showInfo' => true])
@php
  $numeric = is_numeric($value) ? (int) $value : null;
  $displayValue = $numeric !== null ? number_format($numeric) : (string) $value;
  $tag = $href ? 'a' : 'div';
  $classes = 'stat-card stat-card--'.$tone.($numeric === 0 ? ' is-zero' : '').($soft ? ' stat-card--soft' : '');
@endphp
<div {{ $attributes->class([$classes]) }}>
  <{{ $tag }} @if($href) href="{{ $href }}" @endif class="stat-card-content">
    <span class="stat-card-icon" aria-hidden="true"><x-icon :name="$icon" /></span>
    <strong class="stat-card-number">{{ $displayValue }}</strong>
    <span class="stat-card-label">{{ $label }}</span>
  </{{ $tag }}>
  @if($showInfo)
    <x-ui.info-popover :label="'About '.$label"><p>{{ $description ?? $label }}</p></x-ui.info-popover>
  @endif
</div>
