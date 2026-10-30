{{--
  Connected tab container: one bordered card holds BOTH the tablist and its
  panels so the active tab visually merges with its content (no separating
  bottom border, no layout shift on switch). All cards, forms, buttons, and
  related components for a tab must live inside its panel — never outside or
  below this container.

  Usage:
    <x-ui.connected label="Content sections">
      <x-ui.tabs label="..." data-editor-tabs aria-controls="...">...</x-ui.tabs>
      <div class="ui-connected__panels" id="...">
        <section class="ui-connected__panel" ...>...</section>
      </div>
    </x-ui.connected>
--}}
@props(['label' => null])
<div {{ $attributes->class(['ui-connected']) }} @if($label) role="region" aria-label="{{ $label }}" @endif>
  {{ $slot }}
</div>
