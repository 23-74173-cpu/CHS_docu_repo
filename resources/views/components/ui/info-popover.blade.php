@props(['label' => 'More information', 'id' => null])
@php($id = $id ?: 'info-'.substr(md5($label.microtime()), 0, 8))
<div class="ui-info-popover" data-info-popover>
  <button
    type="button"
    class="ui-info-button"
    data-info-trigger
    aria-label="{{ $label }}"
    title="{{ $label }}"
    aria-expanded="false"
    aria-controls="{{ $id }}"
  >
    <x-icon name="info" />
  </button>
  <div id="{{ $id }}" class="ui-info-panel" data-info-panel hidden tabindex="-1">
    {{ $slot }}
  </div>
</div>
