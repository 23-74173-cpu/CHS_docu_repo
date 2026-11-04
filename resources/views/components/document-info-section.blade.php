@props(['documentId', 'name', 'title', 'simple' => false, 'initiallyHidden' => false])
@if($simple && $name !== 'details')
  <details class="document-modal-panel-content document-info-disclosure" id="doc-{{ $documentId }}-{{ $name }}" data-doc-section="{{ $name }}">
    <summary>{{ $title }}</summary>
    {{ $slot }}
  </details>
@else
  <section class="document-modal-panel-content" id="doc-{{ $documentId }}-{{ $name }}"
    @if($simple) aria-label="{{ $title }}" data-doc-section="{{ $name }}"
    @else role="tabpanel" aria-labelledby="doc-{{ $documentId }}-tab-{{ $name }}" data-doc-panel="{{ $name }}" @if($initiallyHidden) hidden @endif
    @endif tabindex="0">
    {{ $slot }}
  </section>
@endif
