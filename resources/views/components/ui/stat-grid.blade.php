{{--
  Shared KPI grid: consistent gaps for stat cards.
--}}
@props(['label' => 'Metrics'])
<div class="stat-grid ui-stat-grid" @if($label) aria-label="{{ $label }}" @endif {{ $attributes }}>
  {{ $slot }}
</div>
