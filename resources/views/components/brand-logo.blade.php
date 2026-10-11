{{--
  The department mark, defined once. Fixed square sizes (the seal must never
  distort), object-fit contain, no clipping, shared alt text. Renders bare:
  transparent surround, no box, no fade — the circular artwork sits directly
  on whatever surface it is placed on.
--}}
@props(['size' => 'md', 'priority' => false])
@php($px = ['sm' => 28, 'md' => 40, 'lg' => 56, 'xl' => 112, 'ft' => 80][$size] ?? 40)
<x-ui.img src="/images/chs-sc-logo-128.png" alt="CHS Student Council logo" :width="$px" :height="$px" :priority="$priority" bare />
