{{--
  Skeleton primitives shared by every loading state.
  Variants: line | block | avatar | card | table-row. All decorative
  (aria-hidden): loading status is announced via aria-busy / role="status"
  on the owning section, never by the skeleton itself.
--}}
@props(['variant' => 'line', 'width' => null, 'height' => null, 'count' => 1])
@php
$allowed = ['line', 'block', 'avatar', 'card', 'table-row'];
if (!in_array($variant, $allowed, true)) {
    throw new InvalidArgumentException('Unknown x-ui.skeleton variant: '.$variant);
}
$count = max(1, min(6, (int) $count));
$style = '';
if ($width) $style .= 'width:'.$width.';';
if ($height) $style .= 'height:'.$height.';';
@endphp
@if($variant === 'table-row')
  <div class="ui-skel ui-skel-table-row" aria-hidden="true">
    @for($i = 0; $i < 3; $i++)
      <div class="ui-skel ui-skel-line"></div>
    @endfor
  </div>
@else
  @for($i = 0; $i < $count; $i++)
    <div class="ui-skel ui-skel-{{ $variant }}"@if($style) style="{{ $style }}"@endif aria-hidden="true"></div>
  @endfor
@endif
