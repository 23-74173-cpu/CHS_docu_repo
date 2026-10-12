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
])
<div class="image-picker image-picker-{{ $aspect }}{{ $inline ? ' image-picker-inline' : '' }}" data-image-picker @if($inline) data-inline-image-picker @endif data-max-kb="{{ $maxKb }}" id="{{ $pickerId }}">
  <div class="picker-preview" data-picker-preview-wrap>
    @if(!empty($current))
      <x-ui.img :src="$current" :alt="$currentAlt" :width="$aspect === 'wide' ? 320 : 300" :height="$aspect === 'wide' ? 176 : 400" class="picker-current" />
    @else
      <p class="picker-empty" data-picker-empty><x-icon :name="$icon" /><span>No image</span></p>
    @endif
    <img data-picker-preview hidden alt="" loading="lazy" width="300" height="400" />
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
        @if($imageSlot !== null)
          <input type="hidden" name="slot" value="{{ $imageSlot }}" />
        @endif
        <button class="btn btn-quiet btn-small" type="submit">{{ $removeLabel }}</button>
      </form>
    @endif
    @endif
  </div>
</div>
