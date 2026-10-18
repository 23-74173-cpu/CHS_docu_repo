@props(['id', 'title', 'wide' => false, 'panelClass' => null, 'footerClass' => null])
{{--
  Reusable dialog shell. Open/close via window.UIMModal (see public/js/uim-confirm.js):

    window.UIMModal.open('memberModal');
    window.UIMModal.close('memberModal');

  Or declaratively: <button type="button" data-open-modal="memberModal">…</button>
  Any element with [data-close-modal] inside the dialog closes it.
  Accessibility: role="dialog", aria-modal, labelledby the heading below.
--}}
<div {{ $attributes->merge(['class' => 'uim-modal', 'id' => $id, 'role' => 'dialog', 'aria-modal' => 'true', 'aria-labelledby' => $id.'-title']) }} hidden>
  <div class="uim-modal-backdrop" data-close-modal></div>
  <div class="uim-modal-panel{{ $wide ? ' uim-modal-wide' : '' }}{{ $panelClass ? ' '.$panelClass : '' }}" role="document">
    <div class="uim-modal-head">
      <h2 class="uim-modal-title" id="{{ $id }}-title">{{ $title }}</h2>
    </div>
    <div class="uim-modal-body">
      {{ $slot }}
    </div>
    @isset($footer)
      <div class="uim-modal-foot{{ $footerClass ? ' '.$footerClass : '' }}">
        {{ $footer }}
      </div>
    @endisset
  </div>
</div>
