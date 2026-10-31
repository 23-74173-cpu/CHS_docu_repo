{{--
  Shared explorer-style filter toolbar: compact controls with an expandable
  panel for advanced filters.
  Props: label, labelledby id. Slot: form content.

  The header holds the label plus an eye-icon toggle in the corner that
  collapses/expands the panel on every viewport (expanded by default on
  desktop, collapsed by default below 768px). The toggle carries an active
  filter-count badge beside it and a Reset shortcut when filters are active.
  See public/js/pages/filter-toggle.js.
--}}
@props(['label' => 'Filters', 'labelId' => null])
@php($labelId = $labelId ?: 'filter-'.substr(md5($label.microtime()), 0, 8))
<x-ui.explorer-toolbar as="section" class="ui-filter-card" data-filter-panel {{ $attributes }}>
  <div class="filter-head">
   <span class="filters-label" id="{{ $labelId }}">{{ strtoupper($label) }}</span>
    <span class="filter-count" data-filter-count hidden></span>
    <a class="filter-reset-shortcut" data-filter-reset-shortcut hidden>Reset</a>
    <button type="button" class="filter-eye" data-filter-toggle aria-expanded="true" aria-controls="{{ $labelId }}-panel" aria-label="Hide filters">
      <span data-eye-open><x-icon name="filter" /></span>
      <span data-eye-closed hidden><x-icon name="filter" /></span>
    </button>
  </div>
  <div class="filter-collapsible" id="{{ $labelId }}-panel" data-filter-body>
    <div class="filter-collapsible-inner" data-filter-inner>
      {{ $slot }}
    </div>
  </div>
</x-ui.explorer-toolbar>
