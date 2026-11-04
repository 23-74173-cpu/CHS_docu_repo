{{--
  Shared explorer-style filter toolbar: compact controls with an expandable
  panel for advanced filters.
  Props: label, labelledby id. Slot: form content.

  The header is the shared Options control for filters and sorting. The
  panel is mounted in the top navigation on collection pages.
  See public/js/pages/filter-toggle.js.
--}}
@props(['label' => 'Filters', 'labelId' => null])
@php($labelId = $labelId ?: 'filter-'.substr(md5($label.microtime()), 0, 8))
<x-ui.explorer-toolbar as="section" class="ui-filter-card" data-filter-panel {{ $attributes }}>
  <div class="filter-head">
    <span class="filters-label" id="{{ $labelId }}">{{ strtoupper($label) }}</span>
    <button type="button" class="filter-eye" data-filter-toggle aria-expanded="false" aria-controls="{{ $labelId }}-panel" aria-label="Show options" title="Options">
      <x-icon name="sliders-horizontal" />
    </button>
  </div>
  <div class="filter-collapsible" id="{{ $labelId }}-panel" data-filter-body>
    <div class="filter-collapsible-inner" data-filter-inner>
      <div class="filter-panel-heading">
        <strong>{{ $label }}</strong>
        <x-ui.icon-button icon="x" label="Close filters" data-filter-close />
      </div>
      <p class="filter-count-summary" data-filter-count hidden></p>
      {{ $slot }}
      <div class="topbar-sort-slot" data-topbar-sort-slot></div>
      <div class="filter-panel-footer">
        <a class="btn btn-outline" href="{{ request()->url() }}{{ count(request()->only(['q', 'tab', 'sort', 'dir'])) ? '?'.http_build_query(request()->only(['q', 'tab', 'sort', 'dir'])) : '' }}">Reset</a>
        <button type="button" class="btn btn-primary" data-filter-apply>Apply</button>
      </div>
    </div>
  </div>
</x-ui.explorer-toolbar>
