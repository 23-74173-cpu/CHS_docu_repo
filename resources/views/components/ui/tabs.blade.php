{{--
  Shared connected tab bar: one spec for listing-page link tabs and JS tab
  lists (CMS, committee editors, document modals). Must always live inside a
  .ui-connected wrapper together with its panels so the active tab visually
  merges with its content container (no separating bottom border).

  Slot: x-ui.tab items (links for server navigation, buttons for JS panels).
  Extra attributes (role, data-editor-tabs, data-member-tabs, aria-controls)
  pass through to the tablist element.
--}}
@props(['label' => 'Sections'])
<nav {{ $attributes->class(['ui-tabs', 'ui-connected__tabs']) }} aria-label="{{ $label }}">
  {{ $slot }}
</nav>
