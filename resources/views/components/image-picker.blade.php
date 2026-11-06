{{--
  Themed file picker with live preview and validation. One partial for CMS
  image slots, committee portraits, and the member profile photo.

  The native file input stays in the form (keyboard accessible, works with
  no JS). Progressive enhancement (public/js/pages/image-picker.js) hides
  the raw input, shows filename/size, previews the selection via an object
  URL, validates type + size client-side, and enables the submit only for
  a valid file. Server-side validation always applies.

  Uploads write to the DRAFT only (CMS) or apply immediately (profile) —
  see the confirm copy passed in by the caller.

  variant="tile": Documents-style tile for pages where the picker lives
  inside another <form> (nested forms are invalid HTML). The tile renders
  NO nested form: the file input and buttons join external forms via the
  form="..." attribute, and those forms are pushed to the `picker-forms`
  stack — render @stack('picker-forms') outside the wrapping form.
--}}
@props([
    'pickerId',
    'action',
    'field' => 'image',
    'imageSlot' => null,
    'current' => '',
    'currentAlt' => 'Current image',
    'label' => 'Image',
    'hint' => '',
    'browseLabel' => 'Browse files',
    'submitLabel' => 'Replace image',
    'aspect' => 'portrait',
    'accept' => '.jpg,.jpeg,.png,.webp',
    'maxKb' => 4096,
    'removeAction' => null,
    'removeLabel' => 'Remove image',
    'confirmTitle' => 'Upload image?',
    'confirmMessage' => 'The image applies to the draft immediately.',
    'confirmAction' => 'Upload image',
    'removeConfirmTitle' => 'Remove image?',
    'removeConfirmMessage' => 'The image is cleared from the draft immediately. A neutral placeholder is shown instead.',
    'removeConfirmAction' => 'Remove image',
    'icon' => 'file',
    'inline' => false,
    'variant' => 'classic',
    'title' => null,
    'subtitle' => null,
    'meta' => null,
    'chip' => null,
    'simple' => false,
    'actorVerification' => false,
])
@php
  // Aspect-correct dimensions: frame owns the ratio so sources never stretch.
  // Portraits 3:4 cover, logos 1:1 contain, hero 16:9 cover.
  $tilePreviewClass = $aspect === 'wide' ? ' tile-preview-wide' : ($aspect === 'portrait' ? ' tile-preview-portrait' : '');
  $tileImgW = $aspect === 'wide' ? 640 : 300;
  $tileImgH = $aspect === 'wide' ? 360 : ($aspect === 'portrait' ? 400 : 300);
  $tileCompact = $aspect === 'logo' ? ' logo-compact' : '';
@endphp
@if($variant === 'tile')
<article class="image-tile{{ $tileCompact }}{{ $simple ? ' image-tile-simple' : '' }}" data-image-picker data-tile data-max-kb="{{ $maxKb }}" id="{{ $pickerId }}" {{ $attributes }}>
  <div class="tile-preview{{ $tilePreviewClass }}" data-picker-preview-wrap data-drop>
    @if(!empty($current))
      <x-ui.img :src="$current" :alt="$currentAlt" :width="$tileImgW" :height="$tileImgH" class="picker-current" />
    @else
      @if($title !== null && $title !== '')
        <span class="tile-fallback" data-picker-fallback aria-hidden="true">{{ strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $title), 0, 2) ?: '–') }}</span>
      @else
        <p class="picker-empty" data-picker-empty><x-icon :name="$icon" /><span>No image</span></p>
      @endif
    @endif
    <img data-picker-preview hidden alt="" loading="lazy" width="{{ $tileImgW }}" height="{{ $tileImgH }}" />
    @if(!$simple && $chip !== null && $chip !== '')<span class="tile-chip">{{ $chip }}</span>@endif
  </div>
  @if($simple)
  @if($title !== null && $title !== '' || $subtitle !== null && $subtitle !== '')
  <div class="tile-text">
  @if($title !== null && $title !== '')<h4 class="tile-title">{{ $title }}</h4>@endif
  @if($subtitle !== null && $subtitle !== '')<p class="tile-sub">{{ $subtitle }}</p>@endif
  </div>
  @endif
  <p class="picker-status visually-hidden" data-picker-status role="status">{{ $meta ?? 'No file selected.' }}</p>
  <div class="tile-progress" data-picker-progress hidden aria-hidden="true"><span></span></div>
  <p class="picker-feedback" data-picker-feedback hidden></p>
  @else
  <div class="tile-body">
  @if($title !== null && $title !== '')<h4 class="tile-title">{{ $title }}</h4>@endif
  @if($subtitle !== null && $subtitle !== '')<p class="tile-sub">{{ $subtitle }}</p>@endif
  <p class="picker-status" data-picker-status role="status">{{ $meta ?? 'No file selected.' }}</p>
  <div class="tile-progress" data-picker-progress hidden aria-hidden="true"><span></span></div>
  <p class="picker-feedback" data-picker-feedback hidden></p>
  @if($hint !== '')
    <p class="muted picker-hint">{{ $hint }}</p>
  @endif
  </div>
  @endif
  <div class="tile-actions picker-controls">
    <label class="btn btn-outline btn-small picker-browse" for="{{ $pickerId }}-input">Replace</label>
    <input class="picker-native" id="{{ $pickerId }}-input" type="file" name="{{ $field }}" accept="{{ $accept }}" aria-label="{{ $label }}" form="{{ $pickerId }}-upload" />
    <button type="button" class="btn btn-quiet btn-small picker-clear" data-picker-clear hidden>Clear</button>
    <button class="btn btn-primary btn-small picker-submit" type="submit" form="{{ $pickerId }}-upload" data-picker-submit hidden>Upload</button>
    @if($removeAction !== null && !empty($current))
      <button type="submit" class="btn btn-danger-text btn-small" form="{{ $pickerId }}-remove">{{ $removeLabel }}</button>
    @endif
  </div>
  @push('picker-forms')
  <form id="{{ $pickerId }}-upload" method="POST" action="{{ $action }}" enctype="multipart/form-data"
    data-confirm
    data-confirm-title="{{ $confirmTitle }}"
    data-confirm-message="{{ $confirmMessage }}"
    data-confirm-action="{{ $confirmAction }}"
    data-confirm-variant="default">
    @csrf
    @if($actorVerification)<x-actor-password :required="false" />@endif
    @if($imageSlot !== null)
      <input type="hidden" name="slot" value="{{ $imageSlot }}" />
    @endif
  </form>
  @if($removeAction !== null && !empty($current))
  <form id="{{ $pickerId }}-remove" method="POST" action="{{ $removeAction }}"
    data-confirm
    data-confirm-title="{{ $removeConfirmTitle }}"
    data-confirm-message="{{ $removeConfirmMessage }}"
    data-confirm-action="{{ $removeConfirmAction }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    @if($actorVerification)<x-actor-password :required="false" />@endif
    @if($imageSlot !== null)
      <input type="hidden" name="slot" value="{{ $imageSlot }}" />
    @endif
  </form>
  @endif
  @endpush
</article>
@else
@php
  $classicW = $aspect === 'wide' ? 640 : 300;
  $classicH = $aspect === 'wide' ? 360 : ($aspect === 'portrait' ? 400 : 300);
@endphp
<div class="image-picker image-picker-{{ $aspect }}{{ $inline ? ' image-picker-inline' : '' }}" data-image-picker @if($inline) data-inline-image-picker @endif data-max-kb="{{ $maxKb }}" id="{{ $pickerId }}">
  <div class="picker-preview" data-picker-preview-wrap>
    @if(!empty($current))
      <x-ui.img :src="$current" :alt="$currentAlt" :width="$classicW" :height="$classicH" class="picker-current" />
    @else
      <p class="picker-empty" data-picker-empty><x-icon :name="$icon" /><span>No image</span></p>
    @endif
    <img data-picker-preview hidden alt="" loading="lazy" width="{{ $classicW }}" height="{{ $classicH }}" />
  </div>
  <div class="picker-body">
    @if($inline)
      <span class="picker-field-label" id="{{ $pickerId }}-label">{{ $label }}</span>
      <p class="picker-status" data-picker-status role="status">No file selected.</p>
      <div class="picker-controls">
        <label class="btn btn-outline btn-small picker-browse" for="{{ $pickerId }}-input">{{ $browseLabel }}</label>
        <input class="picker-native" id="{{ $pickerId }}-input" type="file" name="{{ $field }}" accept="{{ $accept }}" aria-labelledby="{{ $pickerId }}-label" />
        <button type="button" class="btn btn-quiet btn-small picker-clear" data-picker-clear hidden>Clear selection</button>
      </div>
      <p class="picker-feedback" data-picker-feedback hidden></p>
      @if($hint !== '')
        <p class="muted picker-hint">{{ $hint }}</p>
      @endif
    @else
    <form class="picker-form" method="POST" action="{{ $action }}" enctype="multipart/form-data"
      data-confirm
      data-confirm-title="{{ $confirmTitle }}"
      data-confirm-message="{{ $confirmMessage }}"
      data-confirm-action="{{ $confirmAction }}"
      data-confirm-variant="default">
      @csrf
      @if($actorVerification)<x-actor-password :required="false" />@endif
      @if($imageSlot !== null)
        <input type="hidden" name="slot" value="{{ $imageSlot }}" />
      @endif
      <span class="picker-field-label" id="{{ $pickerId }}-label">{{ $label }}</span>
      <p class="picker-status" data-picker-status role="status">No file selected.</p>
      <div class="picker-controls">
        <label class="btn btn-outline btn-small picker-browse" for="{{ $pickerId }}-input">{{ $browseLabel }}</label>
        <input class="picker-native" id="{{ $pickerId }}-input" type="file" name="{{ $field }}" accept="{{ $accept }}" aria-labelledby="{{ $pickerId }}-label" />
        <button type="button" class="btn btn-quiet btn-small picker-clear" data-picker-clear hidden>Clear</button>
        <button class="btn btn-primary btn-small picker-submit" type="submit" data-picker-submit>{{ $submitLabel }}</button>
      </div>
      <p class="picker-feedback" data-picker-feedback hidden></p>
      @if($hint !== '')
        <p class="muted picker-hint">{{ $hint }}</p>
      @endif
      </form>
    @if($removeAction !== null && !empty($current))
      <form class="picker-remove" method="POST" action="{{ $removeAction }}"
        data-confirm
        data-confirm-title="{{ $removeConfirmTitle }}"
        data-confirm-message="{{ $removeConfirmMessage }}"
        data-confirm-action="{{ $removeConfirmAction }}"
        data-confirm-variant="danger">
        @csrf
        @method('DELETE')
        @if($actorVerification)<x-actor-password :required="false" />@endif
        @if($imageSlot !== null)
          <input type="hidden" name="slot" value="{{ $imageSlot }}" />
        @endif
        <button class="btn btn-danger-text btn-small" type="submit">{{ $removeLabel }}</button>
      </form>
    @endif
    @endif
  </div>
</div>
@endif
