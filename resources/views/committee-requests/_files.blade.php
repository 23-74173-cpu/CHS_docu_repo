<section class="cr-section" aria-labelledby="{{ $modalId }}-files" data-request-viewer>
  <div class="cr-section-heading"><h3 id="{{ $modalId }}-files">Supporting documents</h3><p>Preview one file at a time using the tabs below.</p></div>
  @if(count($files))
    @if(collect($files)->contains('status', 'unavailable'))<p class="cr-file-warning">Some supporting files could not be imported. Request replacement files before making a decision.</p>@endif
    <div class="cr-file-tabs" role="tablist" aria-label="Supporting documents">
      @foreach($files as $index => $file)
        @php
          $filename = $file['name'] ?? 'Attachment '.($index + 1);
          $mime = $file['mime'] ?? '';
          $available = ($file['status'] ?? '') === 'available';
        @endphp
        <button type="button" role="tab" id="{{ $modalId }}-file-{{ $index }}" aria-controls="{{ $modalId }}-preview" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" tabindex="{{ $index === 0 ? '0' : '-1' }}" data-request-file-tab data-file-name="{{ $filename }}" data-file-mime="{{ $mime }}" data-file-size="{{ isset($file['size']) ? number_format($file['size'] / 1024, 1).' KB' : 'Size not recorded' }}" data-file-reference="{{ $file['drive_file_id'] ?? '' }}" @if($available) data-file-url="{{ route($prefix.'.committee-requests.attachments.show', [$req, $index]) }}" data-download-url="{{ route($prefix.'.committee-requests.attachments.show', [$req, $index, 'download' => 1]) }}" @endif title="{{ $filename }}">{{ \Illuminate\Support\Str::limit($filename, 36) }}@if(!$available) · Unavailable @endif</button>
      @endforeach
    </div>
    <p class="cr-file-caption" data-file-caption></p>
    <div class="cr-preview" id="{{ $modalId }}-preview" role="tabpanel" aria-labelledby="{{ $modalId }}-file-0" tabindex="0" data-scroll-discovery data-scroll-label="More preview below">
      <p class="cr-preview-message" data-file-message role="status">Select an attachment to preview.</p>
      <div class="cr-preview-scroll" data-file-scroll data-scroll-region><div class="cr-preview-content" data-file-content></div></div>
    </div>
    <noscript><ul>@foreach($files as $index => $file)<li>{{ $file['name'] ?? 'Attachment' }} @if(($file['status'] ?? '') === 'available')<a href="{{ route($prefix.'.committee-requests.attachments.show', [$req, $index]) }}">Open file</a> · <a href="{{ route($prefix.'.committee-requests.attachments.show', [$req, $index, 'download' => 1]) }}">Download</a>@else Unavailable · {{ $file['drive_file_id'] ?? 'No reference' }} @endif</li>@endforeach</ul></noscript>
  @else
    <x-ui.empty-state icon="file" title="No supporting documents were submitted." description="Files imported from the submission appear here." variant="modal" size="sm" />
  @endif
</section>
