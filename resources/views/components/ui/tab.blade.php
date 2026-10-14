{{--
  Shared connected tab item: works as a server-navigation link (href) or as
  a JS tab button (no href, role="tab" with aria-selected). The active tab
  merges with its .ui-connected container via CSS (matching background +
  transparent bottom border overlap). Min 44px target, keyboard-focusable,
  horizontally scrollable via the parent tablist. Optional count badge
  (hidden when zero) via the badge prop.
--}}
@props(['href' => null, 'active' => false, 'badge' => null])
@if($href)
<a href="{{ $href }}" class="ui-tabs__tab ui-connected__tab{{ $active ? ' is-active' : '' }}" @if($active) aria-current="page" @endif {{ $attributes }}>{{ $slot }}@if($badge)<span class="tab-badge">{{ $badge }}</span>@endif</a>
@else
<button type="button" class="ui-tabs__tab ui-connected__tab{{ $active ? ' is-active' : '' }}" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" @if(!$active) tabindex="-1" @endif {{ $attributes }}>{{ $slot }}@if($badge)<span class="tab-badge">{{ $badge }}</span>@endif</button>
@endif
