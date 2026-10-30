{{--
  Connected tab panels container: lives directly under x-ui.tabs inside
  x-ui.connected. Wraps its content (no fixed heights, no nested scrolling)
  so panels size to their content and the page never gains blank scroll.
--}}
<div {{ $attributes->class(['ui-connected__panels']) }}>
  {{ $slot }}
</div>
