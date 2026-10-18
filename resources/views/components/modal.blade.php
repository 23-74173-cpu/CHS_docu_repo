@props(['id', 'title' => null, 'size' => null, 'wide' => false, 'panelClass' => null, 'footerClass' => null, 'headerClass' => null, 'bodyClass' => null, 'labelledBy' => null])
{{--
  Reusable dialog shell. Open/close via window.UIMModal (see public/js/uim-confirm.js):

    window.UIMModal.open('memberModal');
    window.UIMModal.close('memberModal');

  Or declaratively: <button type="button" data-open-modal="memberModal">…</button>
  Any element with [data-close-modal] inside the dialog closes it.
  Accessibility: role="dialog", aria-modal, labelledby the heading below.
--}}
@php
  $size = $size ?: ($wide ? 'large' : 'default');
  if (! in_array($size, ['small', 'default', 'large'], true)) {
      throw new \InvalidArgumentException('Invalid modal size.');
  }
  $hasCustomHeader = isset($header);
@endphp
<div {{ $attributes->merge(array_filter(['class' => 'uim-modal', 'id' => $id, 'role' => 'dialog', 'aria-modal' => 'true', 'aria-labelledby' => $labelledBy ?: ($title ? $id.'-title' : null)])) }} hidden>
  <div class="uim-modal-backdrop" data-close-modal></div>
  <div class="uim-modal-panel uim-modal-size-{{ $size }}{{ $panelClass ? ' '.$panelClass : '' }}" role="document">
    @if($hasCustomHeader)
      <header class="uim-modal-head{{ $headerClass ? ' '.$headerClass : '' }}">{{ $header }}</header>
    @elseif($title)
      <header class="uim-modal-head{{ $headerClass ? ' '.$headerClass : '' }}">
        <h2 class="uim-modal-title" id="{{ $id }}-title">{{ $title }}</h2>
        <button type="button" class="uim-modal-close" data-close-modal aria-label="Close dialog"><x-icon name="x" /></button>
      </header>
    @endif
    <div class="uim-modal-body{{ $bodyClass ? ' '.$bodyClass : '' }}">
      {{ $slot }}
    </div>
    @isset($footer)
      <div class="uim-modal-foot{{ $footerClass ? ' '.$footerClass : '' }}">
        {{ $footer }}
      </div>
    @endisset
  </div>
</div>
