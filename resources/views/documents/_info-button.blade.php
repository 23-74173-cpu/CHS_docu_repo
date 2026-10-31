<button
  type="button"
  class="docGrid__info-button"
  data-folder-info="{{ $folder ? 'true' : 'false' }}"
  @if($folder) data-info-url="{{ $infoUrl }}" @else data-info-modal="{{ $modalId }}" @endif
  aria-label="{{ $folder ? 'Folder info and actions' : 'Document info and actions' }}"
  title="{{ $folder ? 'Folder info and actions' : 'Document info and actions' }}"
>
  <x-icon name="more-vertical" />
</button>
