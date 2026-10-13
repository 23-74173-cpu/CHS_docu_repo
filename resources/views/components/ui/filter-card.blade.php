{{--
  Shared filter panel: consistent card container for search/filter forms.
  Props: label, labelledby id. Slot: form content.
--}}
@props(['label' => 'Filters', 'labelId' => null])
@php($labelId = $labelId ?: 'filter-'.substr(md5($label.microtime()), 0, 8))
<section class="card ui-filter-card" {{ $attributes }}>
  <span class="filters-label" id="{{ $labelId }}">{{ $label }}</span>
  {{ $slot }}
</section>
