{{--
  Shared KPI group. V26 portal styles use connected responsive cells; the
  Documents workspace is excluded. Keep per-card help and authorized links.
--}}
@props(['label' => 'Metrics'])
<div {{ $attributes->class(['stat-grid', 'ui-stat-grid']) }} data-kpi-row role="group" tabindex="0" @if($label) aria-label="{{ $label }}" @endif>
  {{ $slot }}
</div>
